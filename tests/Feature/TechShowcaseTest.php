<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\ManageTechProducts;
use App\Models\Page;
use App\Models\Setting;
use App\Models\TechProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TechShowcaseTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private function staff(): User
    {
        return User::factory()->create(['is_staff' => true]);
    }

    private function product(array $attributes = []): TechProduct
    {
        return TechProduct::create($attributes + [
            'name' => 'FarmLink',
            'tagline' => 'Connects farmers with buyers.',
            'description' => 'FarmLink helps farmers sell their harvest.',
            'type' => 'app',
            'category' => 'Agriculture',
            'country' => 'Kenya',
            'africa_connection' => 'african_built',
            'founders' => 'Amina Otieno',
            'website_url' => 'https://farmlink.example',
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    private function openShowcase(): void
    {
        Page::where('template', 'tech')->firstOrFail()->update(['status' => 'published']);
    }

    private function form(array $changes = []): array
    {
        return $changes + [
            'name' => 'FarmLink',
            'tagline' => 'Connects farmers with buyers.',
            'description' => 'FarmLink helps farmers sell their harvest.',
            'type' => 'app',
            'category' => 'Agriculture',
            'country' => 'Kenya',
            'africa_connection' => 'african_built',
            'founders' => 'Amina Otieno',
            'launched_year' => '2024',
            'website_url' => 'https://farmlink.example',
            'app_store_url' => '',
            'play_store_url' => '',
            'image_source' => '',
        ];
    }

    public function test_showcase_is_hidden_until_its_page_is_published_but_staff_can_preview(): void
    {
        $product = $this->product();

        $this->get('/tech')->assertNotFound();
        $this->get(route('tech.show', $product->slug))->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/tech');
        $this->get('/')->assertOk()->assertDontSee(url('/tech').'"', false);

        $this->actingAs(User::factory()->create())->get('/tech')->assertNotFound();

        $this->actingAs($this->staff());
        $this->get('/tech?category=Agriculture')->assertOk()->assertSee('FarmLink')->assertSee('noindex', false);
        $this->get(route('tech.show', $product->slug))->assertOk()->assertSee('noindex', false);
        $this->assertSame(0, $product->views()->count());
    }

    public function test_published_showcase_is_public_and_in_the_menu_and_sitemap(): void
    {
        $product = $this->product();
        $draft = $this->product(['name' => 'Hidden App', 'status' => 'draft', 'published_at' => null]);
        $this->openShowcase();

        $this->get('/tech')->assertOk()->assertSee('FarmLink')->assertDontSee('Hidden App')->assertDontSee('noindex', false);
        $this->get(route('tech.show', $product->slug))
            ->assertOk()
            ->assertSee('Amina Otieno')
            ->assertSee('href="https://farmlink.example" target="_blank" rel="nofollow noopener"', false);
        $this->assertSame(1, $product->views()->count());
        $this->get(route('tech.show', $draft->slug))->assertNotFound();

        $this->get('/')->assertOk()->assertSee(url('/tech').'"', false);
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee(url('/tech').'<', false)
            ->assertSee(route('tech.show', $product->slug))
            ->assertDontSee('hidden-app');
    }

    public function test_search_and_filters_narrow_the_list(): void
    {
        $this->product();
        $this->product(['name' => 'SolarBox', 'type' => 'hardware', 'category' => 'Climate & Energy', 'country' => 'Ghana', 'founders' => 'Kofi Mensah']);
        $this->openShowcase();

        foreach (['category=Climate+%26+Energy', 'country=Ghana', 'type=hardware', 'search=mensah', 'search=ghana&type=hardware'] as $query) {
            $this->get('/tech?'.$query)->assertOk()->assertSee('SolarBox')->assertDontSee('FarmLink');
        }

        $this->get('/tech?search=nothing-here')->assertOk()->assertSee('No products match your search.');
        $this->get('/tech?category[]=x')->assertOk()->assertSee('FarmLink');
    }

    public function test_featured_products_come_first(): void
    {
        $this->product(['name' => 'Older Featured', 'is_featured' => true, 'published_at' => now()->subMonth()]);
        $this->product(['name' => 'Newer Product']);
        $this->openShowcase();

        $this->get('/tech')->assertSeeInOrder(['Older Featured', 'Newer Product']);
    }

    public function test_product_text_is_escaped(): void
    {
        $product = $this->product(['name' => '</script><script>alert(1)</script>', 'description' => '<img src=x onerror=alert(2)>']);
        $this->openShowcase();

        $this->get(route('tech.show', $product->slug))
            ->assertOk()
            ->assertDontSee('<script>alert(1)', false)
            ->assertDontSee('<img src=x', false);
    }

    public function test_only_staff_can_open_the_admin_screen(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.tech-products.index'))->assertForbidden();
        $this->actingAs($this->staff())->get(route('admin.tech-products.index'))
            ->assertOk()
            ->assertSee('The showcase is hidden from visitors.');
    }

    public function test_staff_can_add_edit_publish_feature_and_delete_a_product(): void
    {
        Storage::fake(config('media-library.disk_name'));

        $admin = Livewire::actingAs($this->staff())->test(ManageTechProducts::class)
            ->call('create')
            ->set('form', $this->form(['image_source' => 'Sent by the founder']))
            ->call('save', false, self::PNG, [self::PNG, self::PNG])
            ->assertHasNoErrors()
            ->assertSet('showForm', false);

        $product = TechProduct::firstOrFail();
        $this->assertSame('farmlink', $product->slug);
        $this->assertSame('draft', $product->status);
        $this->assertNull($product->app_store_url);
        $this->assertCount(1, $product->getMedia('logo'));
        $this->assertCount(2, $product->getMedia('screenshots'));

        $admin->call('edit', $product->id)
            ->assertSet('form.launched_year', '2024')
            ->set('form.tagline', 'A better summary.')
            ->call('deleteScreenshot', $product->getFirstMedia('screenshots')->id)
            ->call('save', true)
            ->assertHasNoErrors();

        $product = $product->fresh();
        $this->assertTrue($product->isPublished());
        $this->assertNotNull($product->published_at);
        $this->assertSame('A better summary.', $product->tagline);
        $this->assertCount(1, $product->getMedia('screenshots'));

        $admin->call('toggleFeatured', $product->id)->call('togglePublished', $product->id);
        $this->assertTrue($product->fresh()->is_featured);
        $this->assertFalse($product->fresh()->isPublished());

        $admin->call('delete', $product->id);
        $this->assertDatabaseCount('tech_products', 0);
        $this->assertDatabaseCount('media', 0);
    }

    public function test_incomplete_or_unsafe_products_are_not_saved(): void
    {
        $this->product(['name' => 'Taken']);
        $admin = Livewire::actingAs($this->staff())->test(ManageTechProducts::class)->call('create');

        $cases = [
            'form.name' => ['name' => 'Taken'],
            'form.website_url' => ['website_url' => ''],
            'form.play_store_url' => ['play_store_url' => 'javascript:alert(1)'],
            'form.country' => ['country' => 'India'],
            'form.founders' => ['founders' => ''],
        ];
        foreach ($cases as $field => $changes) {
            $admin->set('form', $this->form($changes))->call('save')->assertHasErrors($field);
        }

        // Images need a recorded source, must be real images, and are limited in number.
        $admin->set('form', $this->form())->call('save', false, self::PNG)->assertHasErrors('form.image_source');
        $admin->set('form', $this->form(['image_source' => 'Founder']))
            ->call('save', false, 'data:image/png;base64,'.base64_encode('<svg/>'))->assertHasErrors('logo')
            ->call('save', false, null, array_fill(0, 6, self::PNG))->assertHasErrors('screenshots');

        $this->assertDatabaseCount('tech_products', 1);
    }

    public function test_showcase_page_is_added_to_the_header_without_losing_existing_entries(): void
    {
        $header = collect(json_decode(Setting::get('header_pages', '[]'), true));
        $tech = Page::where('template', 'tech')->firstOrFail();

        $this->assertSame('draft', $tech->status);
        $this->assertSame('Tech', $header->firstWhere('id', $tech->id)['label']);
        $this->assertTrue($header->contains('id', Page::where('template', 'creators')->value('id')));
    }
}
