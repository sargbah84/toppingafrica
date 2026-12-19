<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\CheckTechProductJob;
use App\Jobs\FetchTechProductImagesJob;
use App\Jobs\FindTechProductsJob;
use App\Livewire\Admin\ManageTechProducts;
use App\Models\TechProduct;
use App\Models\User;
use App\Services\TechProductDiscovery;
use App\Services\TechProductImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TechProductDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private const CANDIDATE = ['name' => 'FarmLink', 'website_url' => 'https://farmlink.example', 'country' => 'Kenya', 'founders' => ''];

    private int $iconSize = 180;

    private bool $captureReady = true;

    private static function image(int $width, ?int $height = null): string
    {
        ob_start();
        imagepng(imagecreatetruecolor(max(1, $width), $height ?? max(1, $width)));

        return (string) ob_get_clean();
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('media-library.disk_name'));

        config(['services.perplexity.key' => 'test', 'services.serper.api_key' => 'test']);
    }

    /** @param  array<string, mixed>  $listing */
    private function fakeWeb(array $listing = [], array $suggestions = [], int $siteStatus = 200): void
    {
        $listing += [
            'qualifies' => true,
            'reason' => 'Built in Nairobi.',
            'tagline' => 'Connects farmers with buyers.',
            'description' => "First paragraph.\n\nSecond paragraph.",
            'type' => 'App',
            'category' => 'Agriculture',
            'country' => 'kenya',
            'africa_connection' => 'african_built',
            'founders' => ['Amina Otieno', 'Invented Person'],
            'launched_year' => 2021,
            'verdict' => 'good',
        ];

        Http::preventStrayRequests();
        Http::fake([
            'scrape.serper.dev*' => Http::response(['markdown' => 'FarmLink, launched 2021. [Get it](https://play.google.com/store/apps/details?id=ke.farmlink)'], $siteStatus),
            'google.serper.dev/*' => Http::response(['organic' => [['title' => 'FarmLink', 'link' => 'https://news.example', 'snippet' => 'FarmLink was founded by Amina Otieno in Nairobi.']]]),
            't1.gstatic.com/*' => fn () => Http::response(self::image($this->iconSize), $this->iconSize ? 200 : 404),
            's.wordpress.com/*' => fn () => $this->captureReady ? Http::response(self::image(1280, 800)) : Http::response('', 307, ['Location' => 'https://s0.wp.com/mshots/v1/default']),
            'api.perplexity.ai/*' => fn (Request $request) => Http::response(['choices' => [['message' => ['content' => json_encode(
                $request['disable_search'] ? $listing : ['products' => $suggestions],
            )]]]]),
        ]);
    }

    private function product(array $attributes = []): TechProduct
    {
        return TechProduct::create($attributes + [
            'name' => 'FarmLink', 'tagline' => 'A tagline.', 'description' => 'Text.', 'type' => 'app', 'category' => 'Agriculture',
            'country' => 'Kenya', 'africa_connection' => 'african_built', 'founders' => 'Amina Otieno',
            'website_url' => 'https://farmlink.example', 'status' => 'pending', 'site_read_at' => now(),
        ]);
    }

    public function test_a_good_product_is_saved_for_review_with_only_confirmed_facts(): void
    {
        $this->fakeWeb();

        $product = app(TechProductDiscovery::class)->check(self::CANDIDATE, 'Fintech');

        $this->assertSame('pending', $product->status);
        $this->assertSame('Amina Otieno', $product->founders);
        $this->assertSame(['Kenya', 'app', 'Agriculture', 2021], [$product->country, $product->type, $product->category, $product->launched_year]);
        $this->assertSame('https://play.google.com/store/apps/details?id=ke.farmlink', $product->play_store_url);
        $this->assertNull($product->published_at);
        $this->assertTrue(TechProduct::readyToPublish()->whereKey($product->id)->exists());
    }

    public function test_unsuitable_or_unconfirmed_products_are_dismissed_with_a_reason(): void
    {
        $this->fakeWeb(['qualifies' => false, 'reason' => 'Based in India.']);
        $foreign = app(TechProductDiscovery::class)->check(self::CANDIDATE, 'Fintech');
        $this->assertSame(['dismissed', 'Based in India.'], [$foreign->status, $foreign->discovery_note]);

        // Dismissed products aren't checked again.
        $this->assertNull(app(TechProductDiscovery::class)->check(self::CANDIDATE, 'Fintech'));
        $this->assertDatabaseCount('tech_products', 1);
    }

    public function test_a_founder_missing_from_the_evidence_means_dismissed(): void
    {
        $this->fakeWeb(['founders' => ['Invented Person'], 'launched_year' => 1999]);
        $product = app(TechProductDiscovery::class)->check(self::CANDIDATE, 'Fintech');

        $this->assertSame('dismissed', $product->status);
        $this->assertStringContainsString('No founder', $product->discovery_note);
        $this->assertNull($product->launched_year);
    }

    public function test_an_unreadable_website_keeps_a_product_out_of_the_ready_list(): void
    {
        $this->fakeWeb([], [], 400);
        $product = app(TechProductDiscovery::class)->check(self::CANDIDATE, 'Fintech');

        $this->assertSame('pending', $product->status);
        $this->assertSame(0, TechProduct::readyToPublish()->count());
    }

    public function test_suggestions_are_cleaned_and_existing_products_skipped(): void
    {
        $this->product(['name' => 'Thrive Agric', 'website_url' => 'https://www.thriveagric.example/home']);
        $this->fakeWeb([], [
            ['name' => 'SeerBit — payment gateway; founded by Someone', 'website_url' => 'https://seerbit.example', 'country' => 'Nigeria', 'founders' => ''],
            ['name' => 'ThriveAgric', 'website_url' => 'https://other.example', 'country' => 'Nigeria', 'founders' => ''],
            ['name' => 'Renamed', 'website_url' => 'http://thriveagric.example', 'country' => 'Nigeria', 'founders' => ''],
            ['name' => 'No Site', 'website_url' => '', 'country' => 'Ghana', 'founders' => ''],
            ['name' => 'Store Only', 'website_url' => 'https://play.google.com/store/apps/details?id=x', 'country' => 'Ghana', 'founders' => ''],
        ]);

        $this->assertSame(['SeerBit'], array_column(app(TechProductDiscovery::class)->suggest('Fintech'), 'name'));
    }

    public function test_the_admin_search_runs_end_to_end(): void
    {
        $this->fakeWeb([], [self::CANDIDATE]);

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))->test(ManageTechProducts::class)
            ->call('openFinder')
            ->set('findCategories', [])->call('startFinding')->assertHasErrors('findCategories')
            ->set('findCategories', ['Agriculture'])->call('startFinding')->assertHasNoErrors()
            ->assertSet('filter', 'pending')
            ->assertSee('FarmLink');

        $product = TechProduct::firstOrFail();
        $this->assertSame('pending', $product->status);
        $this->assertCount(1, $product->getMedia('logo'));
        $this->assertCount(1, $product->getMedia('screenshots'));
        $this->assertStringContainsString('own website', $product->image_source);
    }

    public function test_searches_are_spread_out_and_only_one_runs_at_a_time(): void
    {
        Bus::fake();
        Livewire::actingAs(User::factory()->create(['is_staff' => true]))->test(ManageTechProducts::class)
            ->set('findCategories', ['Health', 'Games'])->set('findCountry', 'Ghana')
            ->call('startFinding')
            ->call('startFinding')->assertHasErrors('findCategories');

        Bus::assertBatchCount(1);
        Bus::assertBatched(fn ($batch) => $batch->jobs->count() === 2
            && $batch->jobs[1] instanceof FindTechProductsJob
            && $batch->jobs[1]->country === 'Ghana'
            && $batch->jobs[1]->delay->gt($batch->jobs[0]->delay));
    }

    public function test_a_failed_request_is_retried_not_treated_as_no_results(): void
    {
        Http::fake(['*' => Http::response('busy', 429)]);

        $this->expectException(\RuntimeException::class);
        app(TechProductDiscovery::class)->suggest('Health');
    }

    public function test_editors_publish_dismiss_and_restore_finds_in_bulk(): void
    {
        $ready = $this->product();
        $unread = $this->product(['name' => 'Unread', 'website_url' => 'https://unread.example', 'site_read_at' => null]);
        $incomplete = $this->product(['name' => 'Incomplete', 'website_url' => 'https://inc.example', 'founders' => '']);

        $admin = Livewire::actingAs(User::factory()->create(['is_staff' => true]))->test(ManageTechProducts::class, ['filter' => 'pending'])
            ->call('selectReady')->assertSet('selected', [$ready->id])
            ->set('selected', [$ready->id, $incomplete->id])->call('publishSelected');
        $this->assertTrue($ready->fresh()->isPublished());
        $this->assertNotNull($ready->fresh()->published_at);
        $this->assertSame('pending', $incomplete->fresh()->status);

        $admin->call('togglePublished', $incomplete->id);
        $this->assertSame('pending', $incomplete->fresh()->status);

        $admin->set('selected', [$unread->id, $ready->id])->call('dismissSelected');
        $this->assertSame('dismissed', $unread->fresh()->status);
        $this->assertTrue($ready->fresh()->isPublished());

        $admin->call('restore', $unread->id);
        $this->assertSame('pending', $unread->fresh()->status);
    }

    private function fetchImages(TechProduct $product): TechProduct
    {
        FetchTechProductImagesJob::dispatchSync($product->id);

        return $product->fresh();
    }

    public function test_small_icons_and_covered_homepages_are_not_used(): void
    {
        $this->iconSize = 32;
        $this->fakeWeb(['verdict' => 'blocked']);
        $product = $this->fetchImages($this->product());

        $this->assertCount(0, $product->getMedia());
        $this->assertNull($product->image_source);
        $this->assertNotNull($product->site_read_at);
    }

    public function test_a_broken_homepage_takes_a_find_off_the_ready_list(): void
    {
        $this->fakeWeb(['verdict' => 'broken']);

        $this->assertNull($this->fetchImages($this->product())->site_read_at);
        $this->assertSame(0, TechProduct::readyToPublish()->count());
    }

    public function test_images_from_editors_and_owners_are_left_alone(): void
    {
        Http::preventStrayRequests();
        $owned = $this->product(['user_id' => User::factory()->create()->id]);
        $this->assertCount(0, $this->fetchImages($owned)->getMedia());

        $this->fakeWeb();
        $edited = $this->product(['name' => 'Edited', 'website_url' => 'https://edited.example', 'image_source' => 'From the founder.']);
        $edited->addImageFromBase64('data:image/png;base64,'.base64_encode(self::image(64)), 'logo');
        $logoId = $edited->getFirstMedia('logo')->id;

        $edited = $this->fetchImages($edited);
        $this->assertSame($logoId, $edited->getFirstMedia('logo')->id);
        $this->assertCount(1, $edited->getMedia('screenshots'));
        $this->assertStringStartsWith('From the founder. Screenshot:', $edited->image_source);
    }

    public function test_a_screenshot_still_being_made_is_waited_for(): void
    {
        $this->captureReady = false;
        $this->fakeWeb();
        $job = (new FetchTechProductImagesJob($this->product()->id))->withFakeQueueInteractions();
        $job->handle(app(TechProductImages::class));

        $job->assertReleased(20);
    }

    public function test_editors_can_mass_publish_and_fetch_missing_images(): void
    {
        $ready = $this->product();
        $other = $this->product(['name' => 'Other', 'website_url' => 'https://other.example']);
        $unread = $this->product(['name' => 'Unread', 'website_url' => 'https://unread.example', 'site_read_at' => null]);
        $draft = $this->product(['name' => 'A draft', 'website_url' => 'https://draft.example', 'status' => 'draft']);
        $gone = $this->product(['name' => 'Gone', 'website_url' => 'https://gone.example', 'status' => 'dismissed']);
        Queue::fake();

        $admin = Livewire::actingAs(User::factory()->create(['is_staff' => true]))->test(ManageTechProducts::class)
            ->assertSee('Publish all 2 ready')
            ->call('fetchImages')
            ->call('publishAllReady');
        Queue::assertPushed(FetchTechProductImagesJob::class, 4);
        $this->assertTrue($ready->fresh()->isPublished() && $other->fresh()->isPublished());
        $this->assertSame(['pending', 'draft', 'dismissed'], [$unread->fresh()->status, $draft->fresh()->status, $gone->fresh()->status]);

        $ids = [$ready->id, $draft->id];
        $admin->call('toggleSelection', $ids)->assertSet('selected', $ids)->call('publishSelected');
        $this->assertTrue($draft->fresh()->isPublished());

        $admin->call('toggleSelection', $ids)->call('toggleSelection', $ids)->assertSet('selected', [])
            ->call('toggleSelection', $ids)->call('unpublishSelected');
        $this->assertSame(['draft', 'draft'], [$ready->fresh()->status, $draft->fresh()->status]);
        $this->assertTrue($other->fresh()->isPublished());
    }

    public function test_cancelled_searches_stop(): void
    {
        $this->fakeWeb();
        [$job, $batch] = (new CheckTechProductJob(self::CANDIDATE, 'Fintech'))->withFakeBatch();
        $batch->cancel();
        $job->handle(app(TechProductDiscovery::class));

        $this->assertDatabaseCount('tech_products', 0);
    }
}
