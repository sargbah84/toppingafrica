<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\DiscoverPostCreatorsJob;
use App\Jobs\EnrichCreatorJob;
use App\Models\Creator;
use App\Models\CreatorCandidate;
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
    /**
     * @param  array<int, string>  $webDomains  sites whose results mention each searched name
     * @param  bool  $withContext  whether those results also mention the known_for context
     */
    private function fakeOpenAi(array $mentioned, array $webDomains = ['instagram.com'], bool $withContext = true): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [['message' => ['content' => json_encode(['mentioned_creators' => $mentioned])]]],
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
            ]),
            'google.serper.dev/*' => function ($request) use ($webDomains, $withContext) {
                preg_match('/^"([^"]+)"\s*(.*)$/', $request['q'], $m);

                return Http::response(['organic' => array_map(fn ($d) => [
                    'title' => ($m[1] ?? '').' - profile',
                    'link' => "https://{$d}/page",
                    'snippet' => $withContext ? ($m[2] ?? '') : 'Accountant in Accra.',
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
            ['name' => 'Iyinoluwa Aboyeji', 'category' => 'tech', 'country' => 'Nigeria', 'known_for' => 'co-founder of Flutterwave'],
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

        $this->fakeOpenAi([['name' => 'Khaby Lame', 'known_for' => 'TikTok comedian']]);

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

        // Real strangers share the name, but nothing ties it to "TrailFreight" —
        // fictional example person.
        $this->fakeOpenAi(
            [['name' => 'Emeka Osei', 'known_for' => 'founder of TrailFreight'], ['name' => 'Burna Boy']],
            ['linkedin.com', 'facebook.com', 'bbc.com'],
            withContext: false,
        );

        app()->call([new DiscoverPostCreatorsJob($post->id), 'handle']);

        $this->assertFalse(Creator::where('slug', 'emeka-osei')->exists());
        // Not dropped: parked for an editor to decide.
        $candidate = CreatorCandidate::where('slug', 'emeka-osei')->sole();
        $this->assertSame([$post->id], $candidate->post_ids);
        $this->assertSame('founder of TrailFreight', $candidate->known_for);
        // Existing creators still attach without needing web proof.
        $this->assertSame([$existing->id], $post->creators()->pluck('creators.id')->all());
    }

    public function test_verifier_accepts_low_profile_person_with_one_social_page(): void
    {
        Http::fake(['google.serper.dev/*' => Http::response(['organic' => [
            ['title' => 'Kat Lincoln (@katlincoln) • Instagram', 'link' => 'https://www.instagram.com/katlincoln', 'snippet' => 'Singer. New single out now.'],
        ]])]);

        $this->assertTrue(app(CreatorWebVerifier::class)->verify('Kat Lincoln', 'South African singer'));
    }

    public function test_verifier_ignores_echoes_of_the_article_itself(): void
    {
        Http::fake(['google.serper.dev/*' => Http::response(['organic' => [
            ['title' => 'Emeka Osei of TrailFreight', 'link' => 'https://toppingafrica.com/x', 'snippet' => 'TrailFreight'],
            ['title' => 'Emeka Osei of TrailFreight', 'link' => 'https://seojama.com/x', 'snippet' => 'TrailFreight'],
        ]])]);

        $this->assertFalse(app(CreatorWebVerifier::class)->verify('Emeka Osei', 'founder of TrailFreight'));
    }

    public function test_distinctive_terms_drop_generic_words(): void
    {
        $this->assertSame(['trailfreight'], CreatorWebVerifier::distinctiveTerms('founder of TrailFreight'));
        $this->assertSame(['musician'], CreatorWebVerifier::distinctiveTerms('Ghanaian musician'));
    }

    public function test_brand_terms_are_whole_phrases(): void
    {
        $this->assertSame(['trailfreight'], CreatorWebVerifier::brandTerms('founder of TrailFreight'));
        $this->assertSame(['bantu wax'], CreatorWebVerifier::brandTerms('Founder of Bantu Wax'));
        $this->assertSame(['diaspora goods'], CreatorWebVerifier::brandTerms('founder of African Diaspora Goods'));
        $this->assertSame(['nollywood'], CreatorWebVerifier::brandTerms('Nollywood actress'));
        $this->assertSame(['ledgerpro'], CreatorWebVerifier::brandTerms('founder of LedgerPro app'));
        // Title Case: capitals mean nothing, so no brand is inferred.
        $this->assertSame([], CreatorWebVerifier::brandTerms('Senegalese Founder Connecting Brands'));
    }

    public function test_coincidental_single_word_match_is_rejected(): void
    {
        // Real stranger with the same name whose page happens to mention "fund".
        Http::fake(['google.serper.dev/*' => Http::response(['organic' => [
            ['title' => 'Naledi Dlamini - LinkedIn', 'link' => 'https://za.linkedin.com/in/x', 'snippet' => 'Fund accountant'],
        ]])]);

        $this->assertFalse(app(CreatorWebVerifier::class)->verify('Naledi Dlamini', 'South African Creator Fund Manager'));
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
