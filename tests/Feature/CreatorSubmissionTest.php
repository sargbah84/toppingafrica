<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\CreatorSubmissions;
use App\Mail\CreatorSubmissionMail;
use App\Models\Category;
use App\Models\Creator;
use App\Models\CreatorSubmission;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CreatorSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('creator', 'web');
        Role::findOrCreate('regular', 'web');
        config(['promotions.notify_email' => 'team@example.com', 'creator-submissions.monthly_limit' => 2]);
    }

    private function creatorUser(string $status = 'published'): array
    {
        $user = User::factory()->create(['email' => 'ada@example.com']);
        $user->syncRoles(['creator']);

        $creator = Creator::create([
            'name' => 'Ada Beats',
            'user_id' => $user->id,
            'status' => $status,
            'bio' => 'Producer.',
            'country' => 'Ghana',
            'category' => 'Music',
        ]);

        return [$user, $creator];
    }

    private function payload(Creator $creator, array $overrides = []): array
    {
        return $overrides + [
            'creator_id' => $creator->id,
            'kind' => 'release',
            'release_type' => 'music',
            'release_date' => now()->subDay()->toDateString(),
            'release_url' => 'https://open.spotify.com/album/ep',
            'title' => 'Ada Beats drops new Afrobeats EP',
            'body' => "Accra producer Ada Beats released a new EP today.\n\n".trim(str_repeat('word ', 200)),
            'links' => [
                ['url' => 'https://open.spotify.com/album/x', 'label' => 'Listen on Spotify'],
                ['url' => '', 'label' => ''],
            ],
            'rights_confirmed' => '1',
        ];
    }

    public function test_creator_with_live_page_can_submit_for_free(): void
    {
        Mail::fake();
        [$user, $creator] = $this->creatorUser();

        $this->actingAs($user)->get('/dashboard/articles/new')->assertOk()->assertSee('2 of 2 submissions left');

        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator))
            ->assertRedirect(route('dashboard.articles'));

        $submission = CreatorSubmission::sole();
        $this->assertSame('pending', $submission->status);
        $this->assertSame($creator->id, $submission->creator_id);
        $this->assertSame([['url' => 'https://open.spotify.com/album/x', 'label' => 'Listen on Spotify']], $submission->links);

        Mail::assertSent(CreatorSubmissionMail::class, fn ($m) => $m->type === 'received' && $m->hasTo('ada@example.com'));
        Mail::assertSent(CreatorSubmissionMail::class, fn ($m) => $m->type === 'admin' && $m->hasTo('team@example.com'));

        $this->actingAs($user)->get('/dashboard/articles')
            ->assertOk()
            ->assertSee('Ada Beats drops new Afrobeats EP')
            ->assertSee('In review')
            ->assertSee('1 of 2 free submissions left');
    }

    public function test_users_without_a_live_creator_page_cannot_submit(): void
    {
        [$user, $creator] = $this->creatorUser('pending');

        $this->actingAs($user)->get('/dashboard/articles/new')->assertOk()->assertSee('Set up your creator page');
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator))->assertRedirect();

        $other = User::factory()->create();
        $this->actingAs($other)->post('/dashboard/articles', $this->payload($creator))->assertRedirect();

        $this->assertDatabaseCount('creator_submissions', 0);
    }

    public function test_cannot_submit_for_someone_elses_creator_page(): void
    {
        [$user] = $this->creatorUser();
        $foreign = Creator::create(['name' => 'Someone Else', 'status' => 'published', 'bio' => 'x', 'country' => 'Kenya', 'category' => 'Tech']);

        $this->actingAs($user)->post('/dashboard/articles', $this->payload($foreign))->assertSessionHasErrors('creator_id');
        $this->assertDatabaseCount('creator_submissions', 0);
    }

    public function test_link_limit_is_enforced(): void
    {
        [$user, $creator] = $this->creatorUser();

        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator, ['links' => [
            ['url' => 'https://a.example'], ['url' => 'https://b.example'], ['url' => 'https://c.example'],
        ]]))->assertSessionHasErrors('links');
    }

    public function test_web_addresses_in_the_text_are_rejected(): void
    {
        [$user, $creator] = $this->creatorUser();

        foreach (['Stream it at https://spam.example/now today.', 'Visit www.spam.example for more.'] as $sentence) {
            $this->actingAs($user)
                ->post('/dashboard/articles', $this->payload($creator, ['body' => $sentence."\n\n".trim(str_repeat('word ', 200))]))
                ->assertSessionHasErrors(['body' => 'Please remove web addresses from the text and add them in the Links fields instead.']);
        }

        $this->assertDatabaseCount('creator_submissions', 0);
    }

    public function test_script_contents_are_removed_not_just_the_tags(): void
    {
        Mail::fake();
        [$user, $creator] = $this->creatorUser();

        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator, [
            'title' => 'New EP<script>alert("t")</script>',
            'body' => "Intro.<script>alert('xss')</script><style>p{}</style>\n\n".trim(str_repeat('word ', 200)),
            'notes' => 'Hi <script>steal()',
        ]))->assertSessionHasNoErrors();

        $submission = CreatorSubmission::sole();
        $this->assertSame('New EP', $submission->title);
        $this->assertStringStartsWith('<p>Intro.</p>', $submission->body);
        $this->assertStringNotContainsString('alert', $submission->body);
        $this->assertStringNotContainsString('p{}', $submission->body);
        $this->assertSame('Hi', $submission->notes);
    }

    public function test_rich_text_is_kept_but_sanitized(): void
    {
        Mail::fake();
        [$user, $creator] = $this->creatorUser();
        $words = trim(str_repeat('word ', 200));

        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator, [
            'body' => '<h2 style="color:red">The EP</h2><p onclick="steal()">It is <b>bold</b> and <i>fresh</i>.</p>'
                .'<ul><li>Track one</li></ul><blockquote>A quote</blockquote><p><a href="https://x.test">x</a>'
                ."<img src=x onerror=alert(1)><script>alert(2)</script>{$words}</p>",
        ]))->assertSessionHasNoErrors();

        $body = CreatorSubmission::sole()->body;
        $this->assertSame(
            "<h2>The EP</h2><p>It is <strong>bold</strong> and <em>fresh</em>.</p><ul><li>Track one</li></ul><blockquote>A quote</blockquote><p>x{$words}</p>",
            $body
        );
    }

    public function test_word_count_does_not_merge_words_across_tags(): void
    {
        $this->assertSame(4, CreatorSubmission::wordCount('<p>One two</p><p>three&nbsp;four</p>'));
    }

    public function test_web_addresses_split_across_tags_are_still_caught(): void
    {
        [$user, $creator] = $this->creatorUser();

        $this->actingAs($user)
            ->post('/dashboard/articles', $this->payload($creator, ['body' => '<p>Go to <strong>www.spam.example</strong></p><p>'.trim(str_repeat('word ', 200)).'</p>']))
            ->assertSessionHasErrors('body');
    }

    public function test_older_plain_text_bodies_still_render_as_paragraphs(): void
    {
        $submission = new CreatorSubmission(['body' => "First <para>.\n\nSecond", 'links' => []]);

        $this->assertSame('<p>First &lt;para&gt;.</p><p>Second</p>', $submission->bodyHtml());
    }

    public function test_errors_use_readable_field_names(): void
    {
        [$user, $creator] = $this->creatorUser();

        $this->actingAs($user)
            ->post('/dashboard/articles', $this->payload($creator, ['links' => [['url' => 'not a url']]]))
            ->assertSessionHasErrors(['links.0.url' => 'The link 1 field must be a valid URL.']);
    }

    public function test_every_account_sees_my_articles_in_the_sidebar(): void
    {
        $regular = User::factory()->create();
        $regular->syncRoles(['regular']);

        $this->actingAs($regular)->get('/dashboard/articles')
            ->assertOk()
            ->assertSee(route('dashboard.articles'), false)
            ->assertSee('My articles')
            ->assertSee('Set up your creator page');
    }

    public function test_monthly_limit_points_to_sponsored_articles(): void
    {
        Mail::fake();
        [$user, $creator] = $this->creatorUser();

        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator));
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator));
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator))
            ->assertRedirect(route('creator-submissions.create'));

        $this->assertDatabaseCount('creator_submissions', 2);

        $this->actingAs($user)->get('/dashboard/articles/new')
            ->assertOk()
            ->assertSee('Submit a sponsored article')
            ->assertSee(route('sponsored.create'), false);

        // Allowance resets next month.
        $this->travelTo(now()->addMonthNoOverflow()->startOfMonth()->addDay());
        $this->assertSame(2, CreatorSubmission::remainingThisMonth($user));
    }

    public function test_approving_creates_contributed_draft_and_publishing_emails_creator(): void
    {
        Mail::fake();
        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator));
        $submission = CreatorSubmission::sole();

        $staff = User::factory()->create(['is_staff' => true]);

        Livewire::actingAs($staff)
            ->test(CreatorSubmissions::class)
            ->call('open', $submission->reference)
            ->call('approve')
            ->assertRedirect();

        $submission->refresh();
        $post = Post::sole();
        $this->assertSame('approved', $submission->status);
        $this->assertSame($post->id, $submission->post_id);
        $this->assertTrue($post->is_contributed);
        $this->assertFalse($post->is_sponsored);
        $this->assertSame('draft', $post->status);
        $this->assertTrue($post->creators->contains($creator));
        // The payload is a release, so it's filed under Releases.
        $this->assertSame(['press-releases'], $post->categories->pluck('slug')->all());

        // Outbound links are ugc/nofollow.
        $this->assertStringContainsString('rel="ugc nofollow noopener"', $post->rendered_content);

        $post->publish();
        $post->publish(); // second save mustn't re-send

        Mail::assertSent(CreatorSubmissionMail::class, fn ($m) => $m->type === 'published' && $m->hasTo('ada@example.com'));
        Mail::assertSent(CreatorSubmissionMail::class, fn ($m) => $m->type === 'published', 1);
        $this->assertNotNull($submission->fresh()->published_notified_at);

        $this->actingAs($user)->get('/dashboard/articles')->assertSee('Published')->assertSee('Boost it');
    }

    public function test_approve_and_publish_puts_the_post_live_and_emails_creator(): void
    {
        Mail::fake();
        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator, ['kind' => 'article']));
        $submission = CreatorSubmission::sole();
        $category = Category::create(['name' => 'Beauty', 'is_active' => true]);

        $component = Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(CreatorSubmissions::class)
            ->call('open', $submission->reference)
            ->assertSee('Approve & publish')
            // Articles have no default category, so one must be chosen.
            ->call('approveAndPublish')
            ->assertHasErrors('categoryId');
        $this->assertSame(0, Post::count());

        $component->set('categoryId', (string) $category->id)
            ->call('approveAndPublish')
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSet('openReference', '')
            ->assertSee('View post');

        $post = Post::sole();
        $this->assertTrue($post->isPublished());
        $this->assertNotEmpty($post->meta_description);
        $this->assertTrue($post->creators->contains($creator));
        $this->assertSame([$category->id], $post->categories->pluck('id')->all());
        $this->assertSame('approved', $submission->fresh()->status);
        Mail::assertSent(CreatorSubmissionMail::class, fn ($m) => $m->type === 'published' && $m->hasTo('ada@example.com'));

        $this->get('/'.$post->slug)->assertOk();
    }

    public function test_failed_image_copy_leaves_a_draft_instead_of_publishing(): void
    {
        Mail::fake();
        Storage::fake(config('media-library.disk_name'));
        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator));
        $submission = CreatorSubmission::sole();
        $submission->addMediaFromString('x')->usingFileName('cover.txt')->toMediaCollection('images');
        Storage::disk(config('media-library.disk_name'))->delete($submission->getFirstMedia('images')->getPathRelativeToRoot());

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(CreatorSubmissions::class)
            ->call('open', $submission->reference)
            ->call('approveAndPublish')
            ->assertRedirect(route('admin.blog.posts.edit', Post::sole()->id));

        $this->assertSame('draft', Post::sole()->status);
        Mail::assertNotSent(CreatorSubmissionMail::class, fn ($m) => $m->type === 'published');
    }

    public function test_declining_emails_the_note(): void
    {
        Mail::fake();
        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator));
        $submission = CreatorSubmission::sole();

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(CreatorSubmissions::class)
            ->call('open', $submission->reference)
            ->set('reviewNote', 'Reads like an advert.')
            ->call('decline');

        $this->assertSame('declined', $submission->fresh()->status);
        $this->assertSame('Reads like an advert.', $submission->fresh()->review_note);
        Mail::assertSent(CreatorSubmissionMail::class, fn ($m) => $m->type === 'declined' && $m->hasTo('ada@example.com'));
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_request_changes_then_creator_resubmits_without_using_a_slot(): void
    {
        Mail::fake();
        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator));
        $submission = CreatorSubmission::sole();
        $editor = User::factory()->create(['is_staff' => true]);

        Livewire::actingAs($editor)
            ->test(CreatorSubmissions::class)
            ->call('open', $submission->reference)
            ->call('requestChanges')
            ->assertHasErrors('reviewNote')
            ->set('reviewNote', 'Please remove the request for votes.')
            ->call('requestChanges');

        $this->assertSame('changes_requested', $submission->fresh()->status);
        Mail::assertSent(CreatorSubmissionMail::class, fn ($m) => $m->type === 'changes'
            && $m->hasTo('ada@example.com')
            && str_contains($m->render(), 'Please remove the request for votes.')
            && str_contains($m->render(), route('creator-submissions.edit', $submission)));

        $this->actingAs($user)->get('/dashboard/articles')->assertSee('Edit and resubmit');
        $this->actingAs($user)->get(route('creator-submissions.edit', $submission))
            ->assertOk()->assertSee('Please remove the request for votes.')->assertSee('Ada Beats drops new Afrobeats EP');

        $this->actingAs($user)
            ->put(route('creator-submissions.update', $submission), $this->payload($creator, ['title' => 'Ada Beats drops new EP']))
            ->assertRedirect(route('dashboard.articles'));

        $submission->refresh();
        $this->assertSame('pending', $submission->status);
        $this->assertSame('Ada Beats drops new EP', $submission->title);
        $this->assertTrue($submission->isResubmission());
        $this->assertDatabaseCount('creator_submissions', 1);
        $this->assertSame(1, CreatorSubmission::remainingThisMonth($user));
        Mail::assertSent(CreatorSubmissionMail::class, fn ($m) => $m->type === 'resubmitted' && $m->hasTo('team@example.com'));

        Livewire::actingAs($editor)
            ->test(CreatorSubmissions::class)
            ->call('open', $submission->reference)
            ->assertSee('Resubmitted after changes');

        // Once back in review it can't be edited again.
        $this->actingAs($user)->get(route('creator-submissions.edit', $submission))->assertNotFound();
    }

    public function test_stored_ai_review_is_marked_outdated_only_when_the_content_changes(): void
    {
        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator));
        $submission = CreatorSubmission::sole();
        $submission->aiReview()->create([
            'result' => ['verdict' => 'request_changes', 'summary' => 'Stored summary.', 'issues' => [], 'note' => 'Stored note.'],
            'fingerprint' => $submission->aiReviewFingerprint(),
            'reviewed_at' => now(),
        ]);
        $panel = fn () => Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(CreatorSubmissions::class)->call('open', $submission->reference);

        $submission->forceFill(['status' => 'changes_requested'])->save();
        $panel()->assertSee('Stored summary.')->assertDontSee('This was edited after the review');

        $submission->update(['title' => 'A new headline']);
        $panel()->assertSee('Stored summary.')->assertSee('This was edited after the review')->assertSet('reviewNote', '');
    }

    public function test_only_the_owner_can_edit_a_submission_sent_back(): void
    {
        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator));
        $submission = CreatorSubmission::sole();
        $submission->forceFill(['status' => 'changes_requested'])->save();

        $other = User::factory()->create();
        $this->actingAs($other)->get(route('creator-submissions.edit', $submission))->assertNotFound();
        $this->actingAs($other)->put(route('creator-submissions.update', $submission), $this->payload($creator))->assertNotFound();
        $this->assertSame('changes_requested', $submission->fresh()->status);
    }

    public function test_ai_review_shows_issues_and_drafts_the_note(): void
    {
        config(['services.anthropic.key' => 'test-key']);
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'tool_use', 'name' => 'submit_review', 'input' => [
                'verdict' => 'request_changes',
                'summary' => 'Ends with a call to vote.',
                'issues' => [['rule' => 'not_an_advert', 'severity' => 'blocker', 'detail' => 'Asks readers to vote.']],
                'note' => 'Please remove the request for votes.',
            ]]],
            'usage' => ['input_tokens' => 100, 'output_tokens' => 50],
        ])]);

        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator));
        $submission = CreatorSubmission::sole();

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(CreatorSubmissions::class)
            ->call('open', $submission->reference)
            ->call('runAiReview')
            ->assertSet('reviewNote', 'Please remove the request for votes.')
            ->assertSee('Needs changes from the submitter')
            ->assertSee('Asks readers to vote.');

        Http::assertSent(fn ($request) => str_contains($request['system'], 'not_an_advert')
            && str_contains(json_encode($request['messages']), 'Ada Beats drops new Afrobeats EP')
            && $request['tool_choice']['name'] === 'submit_review');
        $this->assertSame('pending', $submission->fresh()->status);
    }

    public function test_editor_can_switch_an_article_to_a_release_and_back(): void
    {
        Mail::fake();
        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator, ['kind' => 'article']));
        $submission = CreatorSubmission::sole();
        $releases = (string) Category::where('slug', 'press-releases')->value('id');

        $panel = Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(CreatorSubmissions::class)
            ->call('open', $submission->reference)
            ->set('kind', 'release')
            ->assertSet('categoryId', $releases)
            ->call('saveType')
            ->assertHasErrors(['releaseType', 'releaseDate']);
        $this->assertSame('article', $submission->fresh()->kind);

        $panel->set('releaseType', 'music')->set('releaseDate', '2026-01-05')
            ->call('saveType')->assertHasNoErrors()->assertSee('Saved.');
        $this->assertSame('music', $submission->fresh()->release_type);

        $panel->set('kind', 'article')->assertSet('categoryId', '')->call('saveType');
        $this->assertSame('article', $submission->fresh()->kind);
        $this->assertNull($submission->fresh()->release_type);

        // Unsaved edits aren't lost when publishing, and details stay editable afterwards.
        $panel->set('kind', 'release')->set('releaseType', 'book')->call('approveAndPublish')->assertHasNoErrors();
        $this->assertSame('book', $submission->fresh()->release_type);
        $this->get('/releases')->assertSee($submission->title);

        $panel->call('open', $submission->reference)->set('releaseType', 'event')->call('saveType')->assertHasNoErrors();
        $this->assertSame('event', $submission->fresh()->release_type);
    }

    public function test_contributor_piece_cannot_become_a_release(): void
    {
        $submission = CreatorSubmission::create([
            'user_id' => User::factory()->create()->id, 'kind' => 'article', 'title' => 'Essay', 'body' => 'Text.', 'status' => 'pending',
        ]);

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(CreatorSubmissions::class)
            ->call('open', $submission->reference)
            ->assertDontSee('Save type')
            ->set('kind', 'release')->set('releaseType', 'music')->set('releaseDate', '2026-01-05')
            ->call('saveType')->assertHasErrors('kind');
        $this->assertSame('article', $submission->fresh()->kind);
    }

    public function test_ai_review_picks_the_category_for_articles(): void
    {
        Mail::fake();
        config(['services.anthropic.key' => 'test-key']);
        $music = Category::create(['name' => 'Afro Sounds', 'is_active' => true]);
        $food = Category::create(['name' => 'Street Food', 'is_active' => true]);
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'tool_use', 'name' => 'submit_review', 'input' => [
                'verdict' => 'approve', 'summary' => 'Fine.', 'issues' => [], 'note' => '', 'category' => 'Afro Sounds',
            ]]],
            'usage' => ['input_tokens' => 100, 'output_tokens' => 50],
        ])]);

        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator, ['kind' => 'article']));
        $submission = CreatorSubmission::sole();
        $releases = (string) Category::where('slug', Category::RELEASES_SLUG)->value('id');
        $open = fn () => Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(CreatorSubmissions::class)->call('open', $submission->reference);

        // The editor's own choice wins.
        $open()->set('categoryId', (string) $food->id)->call('runAiReview')->assertSet('categoryId', (string) $food->id);

        $open()->assertSet('categoryId', (string) $music->id) // remembered from the stored review
            ->assertSee('AI review picked: Afro Sounds')
            ->set('kind', 'release')->assertSet('categoryId', $releases)
            ->set('kind', 'article')->assertSet('categoryId', (string) $music->id)
            ->call('approveAndPublish')->assertHasNoErrors();
        $this->assertSame([$music->id], Post::sole()->categories->pluck('id')->all());

        Http::assertSent(fn ($request) => ! in_array('Releases', $request['tools'][0]['input_schema']['properties']['category']['enum'], true));
    }

    public function test_ai_review_failure_is_shown_in_the_panel(): void
    {
        config(['services.anthropic.key' => 'test-key']);
        Http::fake(['api.anthropic.com/*' => Http::response(['error' => 'overloaded'], 529)]);

        [$user, $creator] = $this->creatorUser();
        $this->actingAs($user)->post('/dashboard/articles', $this->payload($creator));

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(CreatorSubmissions::class)
            ->call('open', CreatorSubmission::sole()->reference)
            ->set('reviewNote', 'My own note')
            ->call('runAiReview')
            ->assertSee('AI review failed')
            ->assertSet('reviewNote', 'My own note');
    }
}
