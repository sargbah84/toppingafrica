<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Creator;
use App\Models\CreatorSubmission;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReleasesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Creator $creator;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Role::findOrCreate('creator', 'web');
        $this->user = User::factory()->create();
        $this->user->syncRoles(['creator']);
        $this->creator = Creator::create([
            'name' => 'Ada Beats', 'user_id' => $this->user->id, 'status' => 'published',
            'bio' => 'Producer.', 'country' => 'Ghana', 'category' => 'Music',
        ]);
    }

    private function release(string $title, array $attributes = [], array $post = []): CreatorSubmission
    {
        $post = Post::create($post + [
            'author_id' => $this->user->id, 'title' => $title, 'content' => '<p>News.</p>', 'post_type' => 'article',
            'status' => 'published', 'published_at' => now()->subHour(), 'is_contributed' => true,
        ]);
        $post->creators()->sync([$this->creator->id]);

        return CreatorSubmission::create($attributes + [
            'user_id' => $this->user->id, 'creator_id' => $this->creator->id, 'kind' => 'release',
            'release_type' => 'music', 'release_date' => now()->subDay(), 'release_url' => 'https://example.com/listen',
            'title' => $title, 'body' => 'News.', 'status' => 'approved', 'post_id' => $post->id,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'creator_id' => $this->creator->id, 'kind' => 'release', 'title' => 'New EP',
            'release_type' => 'music', 'release_date' => now()->toDateString(), 'release_url' => 'https://example.com/ep',
            'body' => trim(str_repeat('word ', 200)), 'rights_confirmed' => '1',
        ];
    }

    public function test_releases_page_exists_and_trending_goes_to_explore(): void
    {
        $this->assertSame('releases', Page::byTemplate('releases')->slug);
        $this->assertSame('Releases', Category::where('slug', 'press-releases')->value('name'));
        $this->get('/trending')->assertStatus(301)->assertRedirect(url('/explore'));
        $this->get('/releases')->assertOk()->assertSee('No releases yet');
    }

    public function test_page_lists_only_live_releases_newest_first_and_filters_by_type(): void
    {
        $this->release('Older song', post: ['published_at' => now()->subWeek()]);
        $this->release('Newer book', ['release_type' => 'book']);
        $this->release('Untyped legacy', ['release_type' => null, 'release_date' => null, 'release_url' => null], ['published_at' => now()->subMonth()]);
        $this->release('Hidden draft', post: ['status' => 'draft', 'published_at' => null]);
        $this->release('Plain article', ['kind' => 'article']);

        $this->get('/releases')->assertOk()
            ->assertSeeInOrder(['Newer book', 'Older song', 'Untyped legacy'])
            ->assertSee('rel="ugc nofollow noopener"', false)
            ->assertDontSee('Hidden draft')
            ->assertDontSee('Plain article');

        $this->get('/releases?type=book')->assertSee('Newer book')->assertDontSee('Older song');
        $this->get('/releases?type=nonsense')->assertOk()->assertSee('Older song');
        $this->get('/releases?type[]=book')->assertOk();
    }

    public function test_releases_of_an_unpublished_creator_are_hidden(): void
    {
        $this->release('My song');
        $this->creator->update(['status' => 'pending']);

        $this->get('/releases')->assertDontSee('My song');
    }

    public function test_profile_shows_releases_once_and_post_shows_details(): void
    {
        $release = $this->release('My song', ['release_date' => now()->addWeek()]);

        $response = $this->get('/creators/'.$this->creator->slug)->assertOk()->assertSee('Listen');
        $this->assertCount(1, $response->viewData('releases'));
        $this->assertCount(0, $response->viewData('featuredPosts'));

        $this->get('/'.$release->post->slug)->assertOk()
            ->assertSee('Out '.now()->addWeek()->format('M j, Y'))
            ->assertSee('https://example.com/listen');
    }

    public function test_creator_is_shown_as_author_instead_of_staff(): void
    {
        $staff = User::factory()->create(['name' => 'Eddie Editor', 'is_staff' => true, 'avatar' => 'https://example.com/eddie.jpg']);
        $post = $this->release('My song', post: ['author_id' => $staff->id])->post;

        $this->get('/'.$post->slug)->assertOk()
            ->assertSee('Creator submission')
            ->assertSee('<a href="'.route('creators.show', $this->creator->slug).'" rel="author"', false)
            ->assertSee('Producer.')
            ->assertDontSee('Staff')
            ->assertDontSee('Eddie Editor');
        $this->getJson('/search/suggest?q=song')->assertJsonPath('posts.0.author', 'Ada Beats');
        $this->get('/feed')->assertOk()
            ->assertSee('<dc:creator>Ada Beats</dc:creator>', false)
            ->assertDontSee($staff->email);

        // Editorial posts keep the Staff byline, without the editor's photo.
        $own = Post::create(['author_id' => $staff->id, 'title' => 'Editorial', 'content' => 'x', 'post_type' => 'article', 'status' => 'published', 'published_at' => now()->subHour()]);
        $this->assertSame('Staff', $own->byline['name']);
        $this->get('/'.$own->slug)->assertOk()->assertSee('name=Staff', false)->assertDontSee('eddie.jpg')->assertDontSee('Eddie Editor');
    }

    public function test_release_details_are_required_and_saved(): void
    {
        $this->actingAs($this->user);

        $this->post('/dashboard/articles', $this->payload(['release_type' => '', 'release_date' => '']))
            ->assertSessionHasErrors(['release_type', 'release_date']);
        $this->post('/dashboard/articles', $this->payload(['release_date' => now()->addYears(2)->toDateString()]))
            ->assertSessionHasErrors('release_date');

        $this->post('/dashboard/articles', $this->payload())->assertSessionHasNoErrors();
        $release = CreatorSubmission::sole();
        $this->assertSame('music', $release->release_type);
        $this->assertSame(now()->toDateString(), $release->release_date->toDateString());

        // Articles never keep release details.
        $this->post('/dashboard/articles', $this->payload(['kind' => 'article']))->assertSessionHasNoErrors();
        $this->assertNull(CreatorSubmission::where('kind', 'article')->sole()->release_type);
    }

    public function test_add_your_release_opens_the_form_on_release(): void
    {
        $this->actingAs($this->user)->get('/dashboard/articles/new?kind=release')->assertOk()
            ->assertSee("kind: 'release'", false)
            ->assertSee('What are you releasing?');

        // Creators start on Release anyway.
        $this->get('/dashboard/articles/new')->assertOk()->assertSee("kind: 'release'", false);
    }
}
