<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Services\AI\OpenAIBlogService;
use App\Services\AI\PerplexityBlogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class OldAddressesTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $name, string $slug): Category
    {
        return Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
    }

    public function test_old_category_addresses_redirect_to_the_real_one(): void
    {
        $this->category('Technology & Innovation', 'technology-innovation');

        $this->get('/category/technology')->assertStatus(301)->assertRedirect(route('blog.category', 'technology-innovation'));
        $this->get('/category/technology-innovation')->assertOk();
        $this->get('/category/never-existed')->assertNotFound();

        // A real category always wins over the redirect.
        $this->category('Technology', 'technology');
        $this->get('/category/technology')->assertOk();
    }

    public function test_contact_and_about_redirect_until_a_page_exists(): void
    {
        Page::where('slug', 'about-us')->delete();
        $this->get('/contact')->assertNotFound();

        Page::create(['title' => 'About Us', 'slug' => 'about-us', 'status' => 'published', 'template' => 'default']);
        $this->get('/contact')->assertStatus(301)->assertRedirect(url('/about-us'));
        $this->get('/about')->assertRedirect(url('/about-us'));

        Page::create(['title' => 'Contact', 'slug' => 'contact', 'status' => 'published', 'template' => 'default']);
        $this->get('/contact')->assertOk();
        $this->get('/contact-us')->assertStatus(301)->assertRedirect(url('/contact'));
    }

    public function test_ai_writers_are_only_given_real_category_links(): void
    {
        config(['services.openai.api_key' => 'test', 'services.openai.key' => 'test', 'services.perplexity.key' => 'test']);
        $category = $this->category('Technology & Innovation', 'technology-innovation');
        $post = Post::create(['title' => 'A', 'slug' => 'a', 'content' => 'x', 'status' => 'published', 'published_at' => now()->subDay(), 'author_id' => User::factory()->create()->id]);
        $post->categories()->attach($category);

        foreach ([OpenAIBlogService::class, PerplexityBlogService::class] as $service) {
            $prompt = (new ReflectionMethod($service, 'getSystemPrompt'))->invoke(app($service));

            $this->assertStringContainsString(route('blog.category', 'technology-innovation'), $prompt);
            $this->assertStringNotContainsString('/category/africa-news', $prompt);
        }
    }
}
