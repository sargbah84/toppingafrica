<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\DiscoverPostCreatorsJob;
use App\Jobs\EnrichCreatorJob;
use App\Models\Creator;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Services\Blog\CreatorWebVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExternalPostCreatorDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.blog_api.token' => 'test-token',
            'services.blog_api.author_email' => 'api@example.com',
            'services.blog_api.author_name' => 'API',
            'blog.ai.providers.openai.api_key' => 'sk-test',
            'services.serper.api_key' => 'serper-test',
        ]);
    }

    /**
     * @param  array<int, string>  $webDomains  sites whose results mention each searched name
     */
    private function fakeOpenAi(array $mentioned, array $webDomains = ['wikipedia.org', 'bbc.com']): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [['message' => ['content' => json_encode(['mentioned_creators' => $mentioned])]]],
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
            ]),
            'google.serper.dev/*' => function ($request) use ($webDomains) {
                preg_match('/"([^"]+)"/', $request['q'], $m);

                return Http::response(['organic' => array_map(fn ($d) => [
                    'title' => ($m[1] ?? '').' - profile',
                    'link' => "https://{$d}/page",
                    'snippet' => '',
                ], $webDomains)]);
            },
        ]);
    }

    private function makePost(string $content): Post
    {
        return Post::create([
            'title' => 'Tech founders to watch',
            'slug' => 'tech-founders-to-watch',
            'content' => $content,
            'status' => 'draft',
            'author_id' => User::factory()->create()->id,
        ]);
    }

    public function test_api_store_dispatches_discovery_job(): void
    {
        Bus::fake([DiscoverPostCreatorsJob::class]);

        $this->withToken('test-token')->postJson('/api/posts', [
            'title' => 'Hello',
            'content' => '<p>Body</p>',
        ])->assertCreated();

        $post = Post::where('title', 'Hello')->firstOrFail();
        Bus::assertDispatched(DiscoverPostCreatorsJob::class, fn ($job) => $job->postId === $post->id);
    }

    public function test_api_update_dispatches_only_when_text_changes(): void
    {
        Bus::fake([DiscoverPostCreatorsJob::class]);
        $post = $this->makePost('<p>Original</p>');

        $this->withToken('test-token')->patchJson("/api/posts/{$post->slug}", ['meta_title' => 'New meta'])->assertOk();
        Bus::assertNotDispatched(DiscoverPostCreatorsJob::class);

        $this->withToken('test-token')->patchJson("/api/posts/{$post->slug}", ['content' => '<p>Changed</p>'])->assertOk();
        Bus::assertDispatched(DiscoverPostCreatorsJob::class, fn ($job) => $job->postId === $post->id);
    }

    public function test_job_creates_new_creators_and_attaches_existing_ones(): void
    {
        Bus::fake([EnrichCreatorJob::class]);

        $existing = Creator::create([
            'name' => 'Burna Boy', 'status' => 'published', 'bio' => 'Bio', 'country' => 'Nigeria', 'category' => 'music',
        ]);
        $post = $this->makePost('<p>Iyinoluwa Aboyeji and Burna Boy spoke at the summit.</p>');

        $this->fakeOpenAi([
            ['name' => 'Iyinoluwa Aboyeji', 'category' => 'tech', 'country' => 'Nigeria'],
            ['name' => 'Burna Boy', 'category' => 'music', 'country' => 'Nigeria'],
        ]);

        app()->call([new DiscoverPostCreatorsJob($post->id), 'handle']);

        $created = Creator::where('slug', 'iyinoluwa-aboyeji')->first();
        $this->assertNotNull($created);
        $this->assertSame('pending', $created->status);
        $this->assertEqualsCanonicalizing(
            [$existing->id, $created->id],
            $post->creators()->pluck('creators.id')->all(),
        );
        Bus::assertDispatched(EnrichCreatorJob::class, fn ($job) => $job->creatorId === $created->id);
    }

    public function test_job_keeps_manually_attached_creators(): void
    {
        Bus::fake([EnrichCreatorJob::class]);

        $manual = Creator::create([
            'name' => 'Manual Pick', 'status' => 'published', 'bio' => 'Bio', 'country' => 'Ghana', 'category' => 'other',
        ]);
        $post = $this->makePost('<p>Khaby Lame trended again.</p>');
        $post->creators()->attach($manual->id);

        $this->fakeOpenAi([['name' => 'Khaby Lame']]);

        app()->call([new DiscoverPostCreatorsJob($post->id), 'handle']);

        $ids = $post->creators()->pluck('creators.id')->all();
        $this->assertContains($manual->id, $ids);
        $this->assertCount(2, $ids);
    }

    public function test_job_skips_names_without_independent_web_presence(): void
    {
        Bus::fake([EnrichCreatorJob::class]);
        $existing = Creator::create([
            'name' => 'Burna Boy', 'status' => 'published', 'bio' => 'Bio', 'country' => 'Nigeria', 'category' => 'music',
        ]);
        $post = $this->makePost('<p>The founder: Emeka Osei of TrailFreight. Burna Boy performed.</p>');

        // Only our own site and SEOJama "know" the name — fictional example person.
        $this->fakeOpenAi(
            [['name' => 'Emeka Osei', 'known_for' => 'founder of TrailFreight'], ['name' => 'Burna Boy']],
            ['toppingafrica.com', 'seojama.com', 'linkedin.com'],
        );

        app()->call([new DiscoverPostCreatorsJob($post->id), 'handle']);

        $this->assertFalse(Creator::where('slug', 'emeka-osei')->exists());
        // Existing creators still attach without needing web proof.
        $this->assertSame([$existing->id], $post->creators()->pluck('creators.id')->all());
    }

    public function test_verifier_accepts_knowledge_panel_and_fails_closed_without_key(): void
    {
        $verifier = app(CreatorWebVerifier::class);

        Http::fake(['google.serper.dev/*' => Http::response([
            'knowledgeGraph' => ['title' => 'Funke Akindele'],
            'organic' => [],
        ])]);
        $this->assertTrue($verifier->verify('Funke Akindele', 'Nollywood actress'));
        $this->assertTrue($verifier->verify('Dr. Funke Akindele (Jenifa)', 'Nollywood actress'));

        config(['services.serper.api_key' => null]);
        $this->assertFalse($verifier->verify('Someone Uncached', 'anything'));
    }

    public function test_backfill_command_queues_only_external_posts_when_applied(): void
    {
        Bus::fake([DiscoverPostCreatorsJob::class]);

        $apiUser = User::factory()->create(['email' => 'api@example.com']);
        $external = Post::create([
            'title' => 'From SEOJama', 'slug' => 'from-seojama', 'content' => '<p>x</p>',
            'status' => 'published', 'author_id' => $apiUser->id,
        ]);
        $this->makePost('<p>internal</p>');

        $this->artisan('creators:discover-external')->assertSuccessful();
        Bus::assertNotDispatched(DiscoverPostCreatorsJob::class);

        $this->artisan('creators:discover-external', ['--apply' => true])->assertSuccessful();
        Bus::assertDispatchedTimes(DiscoverPostCreatorsJob::class, 1);
        Bus::assertDispatched(DiscoverPostCreatorsJob::class, fn ($job) => $job->postId === $external->id);
    }

    public function test_job_skips_ai_call_when_discovery_disabled(): void
    {
        Http::fake();
        Setting::set('creator_discovery_enabled', false);
        $post = $this->makePost('<p>Khaby Lame trended again.</p>');

        app()->call([new DiscoverPostCreatorsJob($post->id), 'handle']);

        Http::assertNothingSent();
        $this->assertSame(0, $post->creators()->count());
    }
}
