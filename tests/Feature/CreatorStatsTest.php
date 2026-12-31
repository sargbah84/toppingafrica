<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Creator;
use App\Models\Post;
use App\Models\User;
use App\Models\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CreatorStatsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-14 12:00:00');
        config(['app.url' => 'https://toppingafrica.com']);
        Role::findOrCreate('creator', 'web');
        Role::findOrCreate('regular', 'web');
        $this->user = User::factory()->create();
        $this->user->syncRoles(['creator']);
    }

    private function creatorPage(string $name, ?User $owner = null): Creator
    {
        return Creator::create([
            'name' => $name,
            'user_id' => ($owner ?? $this->user)->id,
            'status' => 'published',
            'bio' => 'Producer.',
            'country' => 'Ghana',
            'category' => 'Music',
        ]);
    }

    private function recordView(Model $subject, string $at, string $ip = 'a', ?string $referer = null, string $device = 'mobile'): void
    {
        View::create([
            'viewable_type' => $subject->getMorphClass(),
            'viewable_id' => $subject->getKey(),
            'ip_hash' => $ip,
            'device_type' => $device,
            'referer' => $referer,
            'viewed_at' => $at,
        ]);
    }

    public function test_stats_count_only_the_creators_own_pages_in_the_period(): void
    {
        $ada = $this->creatorPage('Ada Beats');
        $second = $this->creatorPage('Ada Films');
        $other = $this->creatorPage('Someone Else', User::factory()->create());
        $post = Post::factory()->create(['title' => 'Ada on tour', 'status' => 'published', 'published_at' => now()->subMonth()]);
        $ada->posts()->attach($post->id);
        $second->posts()->attach($post->id);

        $this->recordView($ada, '2026-10-14 08:00:00', 'a', 'https://www.google.com.gh/search');
        $this->recordView($ada, '2026-10-08 00:00:00', 'a', 'https://l.instagram.com/');
        $this->recordView($second, '2026-10-10 08:00:00', 'b', 'https://www.toppingafrica.com/creators', 'desktop');
        $this->recordView($second, '2026-10-10 09:00:00', 'c');
        $this->recordView($ada, '2026-10-07 23:59:59');
        $this->recordView($other, '2026-10-14 08:00:00');
        $this->recordView($post, '2026-10-13 08:00:00');

        $response = $this->actingAs($this->user)->get('/dashboard/stats?days=7')->assertOk()->assertSee('Ada on tour');
        $report = $response->viewData('report');

        $this->assertSame([4, 1, 3, 1], [$report['views'], $report['previousViews'], $report['visitors'], $report['storyReads']]);
        $this->assertCount(7, $report['chart']['bars']);
        $this->assertSame([1, 0, 2, 0, 0, 0, 1], array_column($report['chart']['bars'], 'views'));
        $this->assertEqualsCanonicalizing(
            ['Google', 'Instagram', 'Topping Africa', 'Direct or unknown'],
            array_column($report['sources'], 'label'),
        );
        $this->assertSame(['Phone', 3, 75], array_values($report['devices'][0]));
    }

    public function test_long_period_is_grouped_by_week_without_losing_views(): void
    {
        $ada = $this->creatorPage('Ada Beats');
        foreach (range(0, 83) as $daysAgo) {
            $this->recordView($ada, now()->subDays($daysAgo)->toDateTimeString());
        }

        $chart = $this->actingAs($this->user)->get('/dashboard/stats?days=84')->viewData('report')['chart'];

        $this->assertSame(array_fill(0, 12, 7), array_column($chart['bars'], 'views'));
        $this->assertSame(10, $chart['max']);
    }

    public function test_an_unknown_period_falls_back_and_an_empty_page_still_works(): void
    {
        $this->creatorPage('Ada Beats');

        $this->actingAs($this->user)->get('/dashboard/stats?days=9999')
            ->assertOk()->assertViewHas('days', 30)->assertSee('No page views in this period yet');
    }

    public function test_my_page_opens_the_edit_form_inside_the_dashboard(): void
    {
        $ada = $this->creatorPage('Ada Beats');
        $second = $this->creatorPage('Ada Films');

        $this->actingAs($this->user)->get('/dashboard/my-page')
            ->assertRedirect(route('creators.claim.edit-as-owner', $ada->id));

        $this->get(route('creators.claim.edit-as-owner', $ada->id))
            ->assertOk()
            ->assertSee('My page')
            ->assertSee(route('dashboard.stats'))
            ->assertSee(route('creators.claim.edit-as-owner', $second->id))
            ->assertDontSee('Claim Your Profile');
    }

    public function test_stats_and_my_page_are_for_creators_with_a_page(): void
    {
        $regular = User::factory()->create();
        $regular->syncRoles(['regular']);

        foreach (['/dashboard/stats', '/dashboard/my-page'] as $url) {
            $this->actingAs($regular)->get($url)->assertRedirect(route('dashboard'));
            $this->actingAs($this->user)->get($url)->assertRedirect(route('dashboard'));
        }
    }
}
