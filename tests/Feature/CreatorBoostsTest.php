<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PromotionRequest;
use App\Models\User;
use App\Models\View;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CreatorBoostsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('creator', 'web');
        Role::findOrCreate('regular', 'web');
        config(['promotions.online_payments' => false]);
        $this->user = User::factory()->create(['email' => 'ada@example.com']);
        $this->user->syncRoles(['creator']);
    }

    private function order(array $attributes = []): PromotionRequest
    {
        return PromotionRequest::create($attributes + [
            'user_id' => $this->user->id,
            'package' => 'boost',
            'addons' => [],
            'amount' => 12500,
            'currency' => 'usd',
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'promo_type' => 'music',
            'subject_name' => 'Ada',
            'title' => 'New Single',
            'description' => str_repeat('Great song. ', 5),
            'primary_url' => 'https://example.com/song',
            'rights_confirmed' => true,
            'status' => 'inquiry',
        ]);
    }

    public function test_creator_sees_their_own_boosts_but_not_sponsored_articles_or_other_peoples(): void
    {
        $this->order(['title' => 'My single', 'addons' => ['rush']]);
        $this->order(['title' => 'Ordered logged out', 'user_id' => null]);
        $this->order(['title' => 'My sponsored article', 'promo_type' => PromotionRequest::SPONSORED_ARTICLE, 'package' => 'sponsored_article']);
        $other = User::factory()->create();
        $this->order(['title' => 'Someone elses', 'user_id' => $other->id]);
        $this->order(['title' => 'Another guest', 'user_id' => null, 'email' => 'guest@example.com']);

        $this->actingAs($this->user)->get('/dashboard/boosts')
            ->assertOk()
            ->assertSee('My single')
            ->assertSee('Social Boost + Rush Delivery')
            ->assertSee('In review')
            ->assertSee('Ordered logged out')
            ->assertDontSee('My sponsored article')
            ->assertDontSee('Someone elses')
            ->assertDontSee('Another guest');
    }

    public function test_logged_out_orders_need_a_verified_email(): void
    {
        $this->order(['title' => 'Ordered logged out', 'user_id' => null]);
        $this->user->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->user)->get('/dashboard/boosts')->assertOk()->assertDontSee('Ordered logged out');
    }

    public function test_results_and_links_show_once_the_boost_is_live(): void
    {
        $post = Post::factory()->create(['status' => 'published', 'published_at' => now()->subDay()]);
        View::create(['viewable_type' => $post->getMorphClass(), 'viewable_id' => $post->id, 'ip_hash' => 'x', 'device_type' => 'mobile', 'viewed_at' => now()]);
        $order = $this->order([
            'status' => 'in_production',
            'post_id' => $post->id,
            'deliverables' => ['facebook_post' => 'https://facebook.com/ta/1'],
            'metrics' => ['facebook_reach' => 4321.0],
            'admin_notes' => 'Private staff note',
        ]);

        $this->actingAs($this->user)->get('/dashboard/boosts')->assertDontSee('4,321')->assertDontSee('https://facebook.com/ta/1');

        $order->update(['status' => 'live']);

        $this->get('/dashboard/boosts')
            ->assertSee('Article views')
            ->assertSee('4,321')
            ->assertSee('https://facebook.com/ta/1')
            ->assertSee(route('blog.show', $post->slug))
            ->assertDontSee('Private staff note');
    }

    public function test_unpaid_boost_can_be_paid_when_online_payments_are_on(): void
    {
        $this->order(['status' => 'invoiced']);

        $this->actingAs($this->user)->get('/dashboard/boosts')->assertSee('emailed your invoice')->assertDontSee('Pay $125');

        config(['promotions.online_payments' => true, 'services.stripe.secret' => 'sk_test_x', 'services.stripe.webhook_secret' => 'whsec_test']);

        $this->get('/dashboard/boosts')->assertSee('Pay $125')->assertDontSee('emailed your invoice');
    }

    public function test_empty_state_and_access(): void
    {
        $this->get('/dashboard/boosts')->assertRedirect(route('login'));
        $this->actingAs($this->user)->get('/dashboard/boosts')->assertOk()->assertSee('Prices start at $20');

        $regular = User::factory()->create();
        $regular->syncRoles(['regular']);
        $this->actingAs($regular)->get('/dashboard/boosts')->assertRedirect(route('dashboard'));
    }
}
