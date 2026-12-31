<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\CheckOpportunityJob;
use App\Jobs\FindOpportunitiesJob;
use App\Livewire\Admin\ManageOpportunities;
use App\Models\Creator;
use App\Models\Opportunity;
use App\Models\Setting;
use App\Models\User;
use App\Services\OpportunityDiscovery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OpportunitiesTest extends TestCase
{
    use RefreshDatabase;

    private const CANDIDATE = ['title' => 'Film Fund 2027', 'organizer' => 'Accra Film Trust', 'apply_url' => 'https://filmtrust.example/fund'];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-01-10 12:00:00');
        Role::findOrCreate('creator', 'web');
        Role::findOrCreate('regular', 'web');
        config(['services.perplexity.key' => 'test', 'services.serper.api_key' => 'test']);
    }

    private function fakeWeb(array $listing = [], array $suggestions = [], string $page = 'Apply by the 1st of March, 2027 for a grant of $5,000.', int $status = 200): void
    {
        $listing += [
            'qualifies' => true, 'asks_for_payment' => false, 'reason' => 'Looks real.', 'title' => 'Film Fund 2027', 'organizer' => 'Accra Film Trust',
            'type' => 'funding', 'summary' => 'A grant for filmmakers.', 'reward' => '$5,000 grant', 'organisers_own_page' => true, 'opens_later' => false, 'africans_can_apply' => 'yes', 'open_to_all_africa' => false,
            'countries' => ['ghana', 'France'], 'categories' => ['art', 'Nonsense'], 'deadline' => '2027-03-01',
        ];

        Http::preventStrayRequests();
        Http::fake([
            'scrape.serper.dev*' => Http::response(['markdown' => $page], $status),
            'google.serper.dev/*' => Http::response(['organic' => []]),
            'api.perplexity.ai/*' => fn (Request $request) => Http::response(['choices' => [['message' => ['content' => json_encode(
                $request['disable_search'] ? $listing : ['opportunities' => $suggestions],
            )]]]]),
        ]);
    }

    private function opportunity(array $attributes = []): Opportunity
    {
        return Opportunity::create($attributes + [
            'title' => 'Film Fund', 'organizer' => 'Trust', 'type' => 'funding', 'summary' => 'A grant.', 'countries' => [], 'categories' => [],
            'deadline' => '2027-02-01', 'apply_url' => 'https://trust.example/fund', 'status' => 'published', 'published_at' => now(),
        ]);
    }

    private function creator(string $country = 'Ghana', string $category = 'Music'): User
    {
        $user = User::factory()->create();
        $user->syncRoles(['creator']);
        Creator::create(['name' => 'Ada', 'user_id' => $user->id, 'status' => 'published', 'bio' => 'Bio.', 'country' => $country, 'category' => $category]);

        return $user;
    }

    private function staff(): User
    {
        return User::factory()->create(['is_staff' => true]);
    }

    public function test_a_good_suggestion_waits_for_an_editor_with_confirmed_facts_only(): void
    {
        $this->fakeWeb();

        $found = app(OpportunityDiscovery::class)->check(self::CANDIDATE, 'program');

        $this->assertSame(['pending', 'funding', '$5,000 grant', ['Ghana'], ['Art'], '2027-03-01'], [
            $found->status, $found->type, $found->reward, $found->countries, $found->categories, $found->deadline->toDateString(),
        ]);
        $this->assertNull($found->published_at);
        $this->assertSame(0, Opportunity::live()->count());
    }

    public function test_a_deadline_or_reward_missing_from_the_page_is_not_kept(): void
    {
        $this->fakeWeb(page: 'Apply by 11 March 2027.');

        $found = app(OpportunityDiscovery::class)->check(self::CANDIDATE, 'funding');

        $this->assertSame(['pending', null, null], [$found->status, $found->deadline, $found->reward]);
        $this->assertStringContainsString('Check the deadline', $found->discovery_note);
    }

    public static function unsuitable(): array
    {
        return [
            'asks for money' => [['asks_for_payment' => true], 'asks applicants for money'],
            'breaks our rules' => [['qualifies' => false], 'does not fit'],
            'not open to Africa' => [['africans_can_apply' => 'no'], 'People in Africa'],
            'closed' => [['deadline' => '2027-01-05'], 'deadline has passed'],
        ];
    }

    #[DataProvider('unsuitable')]
    public function test_unsuitable_ones_are_dismissed_with_the_reason(array $listing, string $reason): void
    {
        $this->fakeWeb($listing, page: 'Apply by January 5 or March 1.');

        $found = app(OpportunityDiscovery::class)->check(self::CANDIDATE, 'funding');

        $this->assertSame('dismissed', $found->status);
        $this->assertStringContainsString($reason, $found->discovery_note);
        $this->assertNull(app(OpportunityDiscovery::class)->check(self::CANDIDATE, 'funding'));
    }

    public function test_unclear_countries_are_left_for_the_editor_to_check(): void
    {
        $this->fakeWeb(['africans_can_apply' => 'unclear', 'countries' => [], 'organisers_own_page' => false]);

        $found = app(OpportunityDiscovery::class)->check(self::CANDIDATE, 'funding');

        $this->assertSame('pending', $found->status);
        $this->assertStringContainsString('Check which countries can apply', $found->discovery_note);
        $this->assertStringContainsString('Replace the link', $found->discovery_note);
    }

    public function test_one_that_opens_later_can_be_found_again(): void
    {
        $this->fakeWeb(['opens_later' => true, 'qualifies' => false]);

        $this->assertNull(app(OpportunityDiscovery::class)->check(self::CANDIDATE, 'funding'));
        $this->assertDatabaseCount('opportunities', 0);
    }

    public function test_an_unreadable_page_is_never_suggested(): void
    {
        $this->fakeWeb(status: 500);

        $this->assertNull(app(OpportunityDiscovery::class)->check(self::CANDIDATE, 'funding'));
        $this->assertDatabaseCount('opportunities', 0);
    }

    public function test_search_drops_known_repeated_and_unsafe_links(): void
    {
        $this->opportunity(['title' => 'Known', 'apply_url' => 'https://www.known.example/a/']);
        // Last year's edition doesn't block this year's.
        $this->opportunity(['title' => 'Yearly Prize', 'apply_url' => 'https://prize.example', 'deadline' => '2026-02-01'])
            ->forceFill(['created_at' => '2025-12-01'])->save();
        $row = fn (string $title, string $url) => ['title' => $title, 'organizer' => 'Org', 'apply_url' => $url];
        $this->fakeWeb(suggestions: [
            $row('Other name', 'https://known.example/a?utm_source=x'),
            $row('Yearly Prize', 'https://prize.example'),
            $row('New', 'https://new.example/call?id=1'),
            $row('New again', 'https://new.example/call?id=1&utm_medium=y'),
            $row('Another', 'https://new.example/call?id=2'),
            $row('Chat', 'https://t.me/easy-money'),
            $row('Script', 'javascript:alert(1)'),
        ]);

        $this->assertSame(['Yearly Prize', 'New', 'Another'], array_column(app(OpportunityDiscovery::class)->suggest('funding'), 'title'));
    }

    public function test_find_job_queues_a_check_for_each_suggestion(): void
    {
        $this->fakeWeb(suggestions: [self::CANDIDATE]);
        [$job, $batch] = (new FindOpportunitiesJob('funding'))->withFakeBatch();

        $job->handle(app(OpportunityDiscovery::class));

        $this->assertCount(1, $batch->added);
        $this->assertInstanceOf(CheckOpportunityJob::class, $batch->added[0]);
    }

    public function test_creators_see_live_listings_with_their_matches_first(): void
    {
        Setting::set(Opportunity::OPEN_SETTING, '1');
        Setting::set('contact_email', 'hello@topping.example');
        $this->opportunity(['title' => 'Ghana music', 'countries' => ['Ghana'], 'categories' => ['Music'], 'deadline' => '2027-03-01']);
        $this->opportunity(['title' => 'Everyone today', 'deadline' => '2027-01-10', 'type' => 'event']);
        $this->opportunity(['title' => 'Kenya only', 'countries' => ['Kenya']]);
        $this->opportunity(['title' => 'Closed yesterday', 'deadline' => '2027-01-09']);
        $this->opportunity(['title' => 'Old rolling', 'deadline' => null, 'published_at' => now()->subDays(61)]);
        $this->opportunity(['title' => 'Only suggested', 'status' => 'pending', 'discovery_note' => 'Editor note']);

        $user = $this->creator();
        $response = $this->actingAs($user)->get('/dashboard/opportunities')->assertOk()->assertSee('Closes today')->assertSee('mailto:hello@topping.example');
        $this->assertSame(['Everyone today', 'Ghana music'], $response->viewData('matches')->pluck('title')->all());
        $this->assertSame(['Kenya only'], $response->viewData('others')->pluck('title')->all());

        $this->get('/dashboard/opportunities?type=event')->assertSee('Everyone today')->assertDontSee('Ghana music');
        $this->get('/dashboard')->assertSee('There are 2 open opportunities that fit your page.');
    }

    public function test_page_stays_hidden_until_staff_open_it(): void
    {
        $this->opportunity();
        $creator = $this->creator();

        $this->actingAs($creator)->get('/dashboard/opportunities')->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertDontSee(route('dashboard.opportunities'));

        $staff = $this->staff();
        $this->actingAs($staff)->get('/dashboard/opportunities')->assertOk()->assertSee('Preview for staff');
        Livewire::actingAs($staff)->test(ManageOpportunities::class)->call('setOpen', true);

        $this->actingAs($creator)->get('/dashboard')->assertSee(route('dashboard.opportunities'));
        $this->get('/dashboard/opportunities')->assertOk()->assertDontSee('Preview for staff');

        $regular = User::factory()->create();
        $regular->syncRoles(['regular']);
        $this->actingAs($regular)->get('/dashboard/opportunities')->assertRedirect(route('dashboard'));
    }

    public function test_editor_reviews_edits_and_publishes(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.opportunities.index'))->assertForbidden();
        $this->actingAs($this->staff())->get(route('admin.opportunities.index'))->assertOk();

        $suggested = $this->opportunity(['status' => 'pending', 'published_at' => null, 'discovery_note' => 'Check the deadline.']);
        $ended = $this->opportunity(['title' => 'Ended one', 'deadline' => '2027-01-01']);

        $admin = Livewire::test(ManageOpportunities::class)
            ->assertSee('Check the deadline.')
            ->call('edit', $suggested->id)
            ->set('form.deadline', '2027-01-01')
            ->call('save', true)->assertHasErrors('form.deadline')
            ->set('form.deadline', '')
            ->set('form.countries', ['Atlantis'])
            ->call('save', true)->assertHasErrors('form.countries.0')
            ->set('form.countries', ['Ghana'])
            ->call('save', true)->assertHasNoErrors();

        $suggested->refresh();
        $this->assertSame(['published', null, ['Ghana']], [$suggested->status, $suggested->deadline, $suggested->countries]);
        $this->assertTrue(Opportunity::live()->whereKey($suggested->id)->exists());

        $admin->call('publish', $ended->id);
        $this->assertFalse(Opportunity::live()->whereKey($ended->id)->exists());

        $admin->call('dismiss', $ended->id);
        $this->assertSame('dismissed', $ended->fresh()->status);
    }

    public function test_only_one_search_runs_at_a_time(): void
    {
        Bus::fake();

        Livewire::actingAs($this->staff())->test(ManageOpportunities::class)
            ->call('openFinder')
            ->set('findTypes', [])->call('startFinding')->assertHasErrors('findTypes')
            ->set('findTypes', ['funding', 'event'])->call('startFinding')->assertHasNoErrors()
            ->call('openFinder')->call('startFinding')->assertHasErrors('findTypes');

        Bus::assertBatchCount(1);
    }
}
