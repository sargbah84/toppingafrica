<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Creator;
use App\Models\Post;
use App\Models\User;
use App\Models\View;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CreatorPerksTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::factory()->create();
        $user->syncRoles([$role]);

        return $user;
    }

    private function creatorPage(User $user, string $status): Creator
    {
        return Creator::create([
            'name' => 'Ada Beats',
            'user_id' => $user->id,
            'status' => $status,
            'bio' => 'Producer.',
            'country' => 'Ghana',
            'category' => 'Music',
        ]);
    }

    public function test_creator_sees_perks_and_the_sidebar_links_to_them(): void
    {
        config(['creator-submissions.monthly_limit' => 2]);
        $user = $this->userWithRole('creator');
        $creator = $this->creatorPage($user, 'published');

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee(route('dashboard.perks'));

        $this->actingAs($user)->get('/dashboard/perks')
            ->assertOk()
            ->assertSee('https://postigniter.com/partners')
            ->assertSee('You have 2 left this month')
            ->assertSee(route('creators.show', $creator->slug).'#qr-card')
            ->assertSee('have the same owner');
    }

    public function test_dashboard_cards_show_the_creators_own_numbers(): void
    {
        $user = $this->userWithRole('creator');
        $creator = $this->creatorPage($user, 'published');
        $creator->followers()->attach(User::factory()->create()->id);
        $post = Post::factory()->create(['title' => 'Ada on tour', 'status' => 'published', 'published_at' => now()->subDay()]);
        $creator->posts()->attach($post->id);
        foreach ([1, 2, 3, 40] as $daysAgo) {
            View::create([
                'viewable_type' => $creator->getMorphClass(),
                'viewable_id' => $creator->id,
                'ip_hash' => 'x',
                'device_type' => 'desktop',
                'viewed_at' => now()->subDays($daysAgo),
            ]);
        }

        $overview = $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Ada on tour')
            ->assertSee('Finish your page')
            ->assertDontSee('Boost a release')
            ->viewData('overview');

        $this->assertSame([3, 1, 1, 1], [$overview['views'], $overview['previousViews'], $overview['followers'], $overview['storyCount']]);
    }

    public function test_creators_are_not_offered_sponsored_articles_or_the_contributor_program(): void
    {
        $creator = $this->userWithRole('creator');
        $regular = $this->userWithRole('regular');

        $this->actingAs($creator)->get('/dashboard')
            ->assertDontSee(route('dashboard.sponsored'))->assertDontSee(route('contributor.apply'));
        $this->actingAs($regular)->get('/dashboard')
            ->assertSee(route('dashboard.sponsored'))->assertSee(route('contributor.apply'));
    }

    public function test_perks_that_need_a_live_page_are_not_offered_without_one(): void
    {
        $user = $this->userWithRole('creator');
        $this->creatorPage($user, 'pending');

        $this->actingAs($user)->get('/dashboard/perks')
            ->assertOk()
            ->assertSee('Once your creator page is live')
            ->assertDontSee('#qr-card')
            ->assertDontSee(route('creator-submissions.create'));
    }

    public function test_only_creators_can_open_perks(): void
    {
        $this->get('/dashboard/perks')->assertRedirect(route('login'));
        $this->actingAs($this->userWithRole('regular'))->get('/dashboard/perks')->assertRedirect(route('dashboard'));
    }
}
