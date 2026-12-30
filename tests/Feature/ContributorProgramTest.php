<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\ContributorApplications;
use App\Livewire\Admin\CreatorSubmissions;
use App\Mail\ContributorApplicationMail;
use App\Models\ContributorApplication;
use App\Models\CreatorSubmission;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContributorProgramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('creator', 'web');
        Role::findOrCreate('regular', 'web');
        config(['promotions.notify_email' => 'team@example.com']);
    }

    private function application(array $overrides = []): array
    {
        return $overrides + [
            'bio' => str_repeat('I write about African tech startups and creators. ', 3),
            'topics' => ['tech', 'creators'],
            'writing_samples' => ['https://medium.com/@kofi/my-article', '', ''],
            'country' => 'Ghana',
            'pitch' => str_repeat('A profile of a Lagos startup building payments for creators across West Africa. ', 2),
            'guidelines_accepted' => '1',
        ];
    }

    private function approvedContributor(?int $limit = null): User
    {
        $user = User::factory()->create(['email' => 'kofi@example.com', 'name' => 'Kofi Mensah']);
        ContributorApplication::create([
            'user_id' => $user->id,
            'status' => 'approved',
            'bio' => 'Writer.',
            'topics' => ['tech'],
            'writing_samples' => ['https://example.com/a'],
            'pitch' => 'Pitch.',
            'monthly_limit' => $limit,
        ]);

        return $user;
    }

    private function article(array $overrides = []): array
    {
        return $overrides + [
            'kind' => 'article',
            'title' => 'How Lagos startups are paying creators',
            'body' => "Creators across Lagos are getting paid faster.\n\n".trim(str_repeat('word ', 200)),
            'links' => [['url' => 'https://example.com', 'label' => 'Source']],
            'rights_confirmed' => '1',
        ];
    }

    public function test_ai_review_screens_an_application_and_drafts_a_decline_note(): void
    {
        config(['services.anthropic.key' => 'test-key']);
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'tool_use', 'name' => 'submit_review', 'input' => [
                'verdict' => 'decline', 'summary' => 'Looks like a link-selling agency.', 'issues' => [], 'note' => 'Share samples of your own writing.',
            ]]],
            'usage' => ['input_tokens' => 100, 'output_tokens' => 50],
        ])]);
        $user = User::factory()->create(['name' => 'Kofi Mensah']);
        $this->actingAs($user)->post('/dashboard/contributor', $this->application());

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(ContributorApplications::class)
            ->call('open', ContributorApplication::sole()->reference)
            ->call('runAiReview')
            ->assertSet('reviewNote', 'Share samples of your own writing.')
            ->assertSee('Looks like a link-selling agency.');

        Http::assertSent(fn ($request) => $request['tools'][0]['input_schema']['properties']['verdict']['enum'] === ['approve', 'decline']
            && str_contains($request['system'], '/promote#sponsored')
            && str_contains(json_encode($request['messages']), '@kofi'));
    }

    public function test_ai_review_is_kept_and_shown_again_after_leaving_the_page(): void
    {
        config(['services.anthropic.key' => 'test-key']);
        Http::fakeSequence('api.anthropic.com/*')
            ->push(['content' => [['type' => 'tool_use', 'name' => 'submit_review', 'input' => [
                'verdict' => 'decline', 'summary' => 'Promotes a company.', 'issues' => [], 'note' => 'Suggested note.',
            ]]], 'usage' => ['input_tokens' => 1, 'output_tokens' => 1]])
            ->push(['error' => 'overloaded'], 529);
        $this->actingAs(User::factory()->create())->post('/dashboard/contributor', $this->application());
        $application = ContributorApplication::sole();
        $staff = User::factory()->create(['is_staff' => true, 'name' => 'Edna Editor']);

        Livewire::actingAs($staff)->test(ContributorApplications::class)
            ->call('open', $application->reference)
            ->call('runAiReview')
            ->call('close')
            ->assertSet('aiReview', [])
            ->call('open', $application->reference)
            ->assertSee('Promotes a company.');

        // A fresh page load through the ?open= link, then a failed re-run, both keep the old review.
        Livewire::actingAs($staff)->withQueryParams(['open' => $application->reference])
            ->test(ContributorApplications::class)
            ->assertSee('Promotes a company.')
            ->assertSee('by Edna Editor')
            ->assertSee('Review again')
            ->assertSet('reviewNote', 'Suggested note.')
            ->assertDontSee('This was edited after the review')
            ->call('runAiReview')
            ->assertSee('AI review failed')
            ->assertSee('Promotes a company.');

        Http::assertSentCount(2);
        $this->assertDatabaseCount('ai_reviews', 1);
    }

    public function test_applicant_cannot_submit_articles_until_approved(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'kofi@example.com']);

        $this->actingAs($user)->post('/dashboard/contributor', $this->application())
            ->assertRedirect(route('contributor.apply'));

        $application = ContributorApplication::sole();
        $this->assertSame('pending', $application->status);
        $this->assertSame(['https://medium.com/@kofi/my-article'], $application->writing_samples);

        Mail::assertSent(ContributorApplicationMail::class, fn ($m) => $m->type === 'received' && $m->hasTo('kofi@example.com'));
        Mail::assertSent(ContributorApplicationMail::class, fn ($m) => $m->type === 'admin' && $m->hasTo('team@example.com'));

        // Still pending: no submissions allowed, and no second application.
        $this->actingAs($user)->post('/dashboard/articles', $this->article())->assertRedirect(route('creator-submissions.create'));
        $this->assertSame(0, CreatorSubmission::count());

        $this->actingAs($user)->post('/dashboard/contributor', $this->application());
        $this->assertSame(1, ContributorApplication::count());
    }

    public function test_application_needs_a_writing_sample(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/dashboard/contributor', $this->application(['writing_samples' => ['', '', '']]))
            ->assertSessionHasErrors('writing_samples');

        $this->assertSame(0, ContributorApplication::count());
    }

    public function test_admin_approval_unlocks_default_allowance_and_byline(): void
    {
        Mail::fake();
        $user = User::factory()->create(['name' => 'Kofi Mensah']);
        $this->actingAs($user)->post('/dashboard/contributor', $this->application());
        $application = ContributorApplication::sole();

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(ContributorApplications::class)
            ->call('open', $application->reference)
            ->call('approve');

        $this->assertSame('approved', $application->fresh()->status);
        $this->assertNotNull($user->fresh()->bio, 'application bio seeds the author bio');
        Mail::assertSent(ContributorApplicationMail::class, fn ($m) => $m->type === 'approved');

        $this->assertSame(4, CreatorSubmission::monthlyLimit($user->fresh()));

        $this->actingAs($user)->get('/dashboard/articles/new')->assertOk()->assertSee('4 of 4 submissions left');
        $this->actingAs($user)->post('/dashboard/articles', $this->article())->assertRedirect(route('dashboard.articles'));

        $submission = CreatorSubmission::sole();
        $this->assertNull($submission->creator_id);

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(CreatorSubmissions::class)
            ->call('open', $submission->reference)
            ->call('approve');

        $post = Post::sole();
        $this->assertSame($user->id, $post->author_id, 'contributor gets the byline');
        $this->assertTrue($post->is_contributed);
        $this->assertSame(0, $post->creators()->count());
        $this->assertGreaterThan(0, $post->reading_time, 'no "0 min read" on the draft');
    }

    public function test_approving_opens_the_editor_showing_the_contributor_byline(): void
    {
        Mail::fake();
        $user = $this->approvedContributor();
        $this->actingAs($user)->post('/dashboard/articles', $this->article());
        $staff = User::factory()->create(['is_staff' => true]);

        $component = Livewire::actingAs($staff)
            ->test(CreatorSubmissions::class)
            ->call('open', CreatorSubmission::sole()->reference)
            ->call('approve');

        $editUrl = route('admin.blog.posts.edit', Post::sole()->id);
        $component->assertRedirect($editUrl);

        $this->actingAs($staff)->get($editUrl)->assertOk()
            ->assertSee('Byline:')
            ->assertSee('Kofi Mensah')
            ->assertSee('href="'.$user->contributorProfileUrl().'"', false);
    }

    public function test_apply_link_only_shows_to_writers_who_can_apply(): void
    {
        $fresh = User::factory()->create();
        $this->actingAs($fresh)->get('/dashboard/articles/new')->assertSee('Apply to be a contributor');

        $revoked = User::factory()->create();
        ContributorApplication::create([
            'user_id' => $revoked->id, 'status' => 'revoked', 'bio' => 'x', 'topics' => ['tech'],
            'writing_samples' => ['https://example.com'], 'pitch' => 'x',
        ]);
        $this->actingAs($revoked)->get('/dashboard/articles/new')->assertDontSee('Apply to be a contributor')->assertDontSee('application status');
        $this->actingAs($revoked)->get('/dashboard/articles')->assertDontSee('Apply to be a contributor');

        $declined = User::factory()->create();
        ContributorApplication::create([
            'user_id' => $declined->id, 'status' => 'declined', 'bio' => 'x', 'topics' => ['tech'],
            'writing_samples' => ['https://example.com'], 'pitch' => 'x', 'reviewed_at' => now(),
        ]);
        $this->actingAs($declined)->get('/dashboard/articles/new')
            ->assertDontSee('Apply to be a contributor')
            ->assertSee('Contributor application status');
    }

    public function test_posts_without_a_stored_reading_time_never_show_zero(): void
    {
        $this->assertSame('1 min read', (new Post(['reading_time' => 0]))->formatted_reading_time);
    }

    public function test_contributors_cannot_submit_releases_under_their_own_byline(): void
    {
        Mail::fake();
        $user = $this->approvedContributor();

        $this->actingAs($user)->get('/dashboard/articles/new')->assertOk()
            ->assertDontSee('value="release"', false)
            ->assertSee("kind: 'article'", false);

        $this->actingAs($user)->post('/dashboard/articles', $this->article(['kind' => 'release', 'release_type' => 'music', 'release_date' => now()->toDateString()]))
            ->assertSessionHasErrors(['kind' => 'Contributors can submit articles only. Releases are for creator pages.']);

        $this->assertSame(0, CreatorSubmission::count());
    }

    public function test_site_default_and_per_contributor_override(): void
    {
        Setting::set('contributor_monthly_limit', '6');
        $default = $this->approvedContributor();
        $this->assertSame(6, CreatorSubmission::monthlyLimit($default));

        $custom = User::factory()->create();
        ContributorApplication::create([
            'user_id' => $custom->id, 'status' => 'approved', 'bio' => 'x', 'topics' => ['tech'],
            'writing_samples' => ['https://example.com'], 'pitch' => 'x',
        ]);

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(ContributorApplications::class)
            ->call('open', $custom->approvedContributorApplication()->reference)
            ->set('monthlyLimit', '10')
            ->call('saveLimit');

        $this->assertSame(10, CreatorSubmission::monthlyLimit($custom));
    }

    public function test_contributor_is_capped_at_their_allowance(): void
    {
        Mail::fake();
        $user = $this->approvedContributor(limit: 1);

        $this->actingAs($user)->post('/dashboard/articles', $this->article());
        $this->actingAs($user)->post('/dashboard/articles', $this->article(['title' => 'Second']))
            ->assertSessionHas('error');

        $this->assertSame(1, CreatorSubmission::count());
    }

    public function test_revoked_contributor_loses_access_and_cannot_reapply(): void
    {
        $user = $this->approvedContributor();
        $application = $user->approvedContributorApplication();

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(ContributorApplications::class)
            ->call('open', $application->reference)
            ->call('revoke');

        $this->assertFalse(CreatorSubmission::canSubmit($user));

        $this->actingAs($user)->post('/dashboard/contributor', $this->application());
        $this->assertSame(1, ContributorApplication::count());
    }

    public function test_declined_applicant_must_wait_before_reapplying(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->actingAs($user)->post('/dashboard/contributor', $this->application());

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))
            ->test(ContributorApplications::class)
            ->call('open', ContributorApplication::sole()->reference)
            ->set('reviewNote', 'Please share more published samples.')
            ->call('decline');

        $this->actingAs($user)->get('/dashboard/contributor')->assertSee('You can apply again from');
        $this->actingAs($user)->post('/dashboard/contributor', $this->application());
        $this->assertSame(1, ContributorApplication::count());

        $this->travel(31)->days();
        $this->actingAs($user)->post('/dashboard/contributor', $this->application());
        $this->assertSame(2, ContributorApplication::count());
    }

    public function test_guests_are_sent_to_sign_up_and_returned_to_the_form(): void
    {
        $this->get('/dashboard/contributor')->assertRedirect(route('register'));
        $this->assertSame(route('contributor.apply'), session('url.intended'));
    }

    public function test_unverified_applicant_returns_to_form_after_verifying(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/dashboard/contributor')->assertOk()->assertSee('verify your email');
        $this->assertSame(route('contributor.apply'), session('url.intended'));
    }

    public function test_guests_creating_a_creator_profile_are_sent_to_sign_up(): void
    {
        $this->get('/creator/submit')->assertRedirect(route('register'));
        $this->assertSame(route('creators.submit'), session('url.intended'));
    }

    public function test_contributor_bio_page_lists_their_articles_and_bylines_link_to_it(): void
    {
        $user = $this->approvedContributor();
        $user->update(['bio' => 'Tech writer covering Lagos startups.']);
        $post = Post::create([
            'author_id' => $user->id, 'title' => 'Lagos fintech pays creators', 'content' => '<p>Body</p>',
            'post_type' => 'article', 'status' => 'published', 'published_at' => now()->subHour(), 'is_contributed' => true,
        ]);

        $url = $user->contributorProfileUrl();
        $this->assertSame(route('contributors.show', 'kofi-mensah'), $url);

        $this->get($url)->assertOk()
            ->assertSee('Kofi Mensah')
            ->assertSee('Tech writer covering Lagos startups.')
            ->assertSee('Lagos fintech pays creators')
            ->assertSee('"@type":"ProfilePage"', false);

        $this->get('/'.$post->slug)->assertOk()->assertSee('href="'.$url.'"', false);
        $this->get('/sitemap.xml')->assertSee($url);
    }

    public function test_user_can_upload_and_remove_a_profile_photo(): void
    {
        Storage::fake('public');
        config(['media-library.disk_name' => 'public']);

        $user = $this->approvedContributor();
        $png = 'data:image/png;base64,'.base64_encode(self::pngBytes());

        Volt::actingAs($user)
            ->test('profile.update-profile-information-form')
            ->set('photoData', $png)
            ->set('photoName', 'me.png')
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertNotNull($user->getFirstMedia('avatar'));
        $this->assertStringContainsString('avatar-', $user->avatar_url);
        $this->get($user->contributorProfileUrl())->assertSee($user->avatar_url, false);

        Volt::actingAs($user)
            ->test('profile.update-profile-information-form')
            ->call('removePhoto');

        $this->assertNull($user->fresh()->getFirstMedia('avatar'));
        $this->assertStringContainsString('ui-avatars.com', $user->fresh()->avatar_url);
    }

    public function test_profile_photo_rejects_non_images(): void
    {
        $user = User::factory()->create();

        Volt::actingAs($user)
            ->test('profile.update-profile-information-form')
            ->set('photoData', 'data:image/png;base64,'.base64_encode('not an image'))
            ->call('updateProfileInformation')
            ->assertHasErrors('photoData');
    }

    public function test_non_contributors_have_no_bio_page(): void
    {
        $staff = User::factory()->create(['is_staff' => true, 'username' => 'editor']);
        $pending = User::factory()->create(['username' => 'pending-writer']);
        ContributorApplication::create([
            'user_id' => $pending->id, 'status' => 'pending', 'bio' => 'x', 'topics' => ['tech'],
            'writing_samples' => ['https://example.com'], 'pitch' => 'x',
        ]);

        $this->get('/contributors/editor')->assertNotFound();
        $this->get('/contributors/pending-writer')->assertNotFound();
        $this->assertNull($staff->contributorProfileUrl());
    }

    public function test_contributors_landing_page_renders(): void
    {
        $this->get('/contributors')->assertOk()
            ->assertSee('Become a Topping Africa contributor')
            ->assertSee('up to 4 articles a month')
            ->assertDontSee(':contributor_limit');
    }

    public function test_contributors_page_lists_approved_contributors_only(): void
    {
        $this->get('/contributors')->assertOk()->assertDontSee('Our contributors');

        $approved = $this->approvedContributor();
        $pending = User::factory()->create(['name' => 'Pending Person']);
        ContributorApplication::create([
            'user_id' => $pending->id, 'status' => 'pending', 'bio' => 'x', 'topics' => ['tech'],
            'writing_samples' => ['https://example.com'], 'pitch' => 'x',
        ]);

        $this->get('/contributors')->assertOk()
            ->assertSee('Our contributors')
            ->assertSee('Kofi Mensah')
            ->assertSee('href="'.route('contributors.show', 'kofi-mensah').'"', false)
            ->assertSee('0 articles')
            ->assertDontSee('Pending Person');

        $this->assertSame('kofi-mensah', $approved->fresh()->username);
    }

    /** A valid 1x1 PNG. */
    private static function pngBytes(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFBQIAX8jx0gAAAABJRU5ErkJggg==');
    }
}
