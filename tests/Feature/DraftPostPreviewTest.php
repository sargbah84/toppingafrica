<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DraftPostPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_get_404_for_a_draft(): void
    {
        $post = Post::factory()->create();

        $this->get(route('blog.show', $post->slug))->assertNotFound();
    }

    public function test_other_signed_in_users_get_404_for_a_draft(): void
    {
        $post = Post::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('blog.show', $post->slug))
            ->assertNotFound();
    }

    public function test_the_author_sees_a_preview(): void
    {
        $post = Post::factory()->create(['title' => 'Rich editor QA']);

        $this->actingAs($post->author)
            ->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('Rich editor QA')
            ->assertSee("This article isn't published yet", false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_staff_see_a_preview(): void
    {
        $post = Post::factory()->create();
        $staff = User::factory()->create(['is_staff' => true]);

        $this->actingAs($staff)
            ->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('Preview.');
    }

    public function test_a_scheduled_post_is_a_preview_for_the_author(): void
    {
        $post = Post::factory()->create(['status' => 'published', 'published_at' => now()->addDay()]);

        $this->get(route('blog.show', $post->slug))->assertNotFound();

        $this->actingAs($post->author)
            ->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('scheduled for');
    }

    public function test_previews_are_not_counted_as_views(): void
    {
        $post = Post::factory()->create();

        $this->actingAs($post->author)->get(route('blog.show', $post->slug))->assertOk();

        $this->assertSame(0, $post->views()->count());
    }

    public function test_published_posts_show_no_preview_banner(): void
    {
        $post = Post::factory()->published()->create(['published_at' => now()->subMinute()]);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertDontSee('Preview.')
            ->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_view_count_is_singular_for_one_view(): void
    {
        $post = Post::factory()->published()->create(['published_at' => now()->subMinute()]);
        $post->views()->create(['ip_hash' => 'test', 'viewed_at' => now()->subHour()]);

        $this->get(route('blog.show', $post->slug))
            ->assertOk()
            ->assertSee('<span>1 view</span>', false);
    }
}
