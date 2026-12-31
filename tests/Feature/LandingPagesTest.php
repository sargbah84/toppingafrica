<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LandingPagesTest extends TestCase
{
    use RefreshDatabase;

    public static function slugs(): array
    {
        return [['creator-profile'], ['free-press-release'], ['write-for-us']];
    }

    #[DataProvider('slugs')]
    public function test_landing_page_renders_with_seo_markup(string $slug): void
    {
        $response = $this->get('/'.$slug);

        $response->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('landing.'.$slug).'">', false)
            ->assertSee('"@type": "FAQPage"', false)
            ->assertSee(config("landing-pages.{$slug}.nav_label"));

        // Placeholders are always replaced with live config values.
        $response->assertDontSee(':limit')->assertDontSee(':max_words');
    }

    public function test_placeholders_use_free_submission_config(): void
    {
        config(['creator-submissions.monthly_limit' => 5]);

        $this->get('/free-press-release')->assertSee('publish 5 press releases');
    }

    public function test_creator_profile_page_covers_the_dashboard_and_discloses_postigniter(): void
    {
        $this->get('/creator-profile')
            ->assertSee('Opportunities to apply for')
            ->assertSee('Stats that tell you something')
            ->assertSee('which has the same owner as Topping Africa');
    }

    public function test_sitemap_lists_landing_pages(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(route('landing.creator-profile'))
            ->assertSee(route('landing.free-press-release'))
            ->assertSee(route('landing.write-for-us'));
    }

    public function test_sitemap_lists_cms_pages_once(): void
    {
        Page::create(['title' => 'Terms', 'slug' => 'terms', 'status' => 'published', 'template' => 'default']);
        Page::create(['title' => 'Draft', 'slug' => 'draft-page', 'status' => 'draft', 'template' => 'default']);
        Page::create(['title' => 'Contributors', 'slug' => 'contributors', 'status' => 'published', 'template' => 'default']);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString(url('/terms'), $xml);
        $this->assertStringNotContainsString(url('/draft-page'), $xml);
        $this->assertSame(1, substr_count($xml, '<loc>'.url('/contributors').'</loc>'));
    }

    public function test_footer_shows_configured_social_icons_only(): void
    {
        Setting::set('social_instagram', 'https://instagram.com/toppingafrica');

        $this->get('/write-for-us')
            ->assertSee('href="https://instagram.com/toppingafrica"', false)
            ->assertSee('aria-label="Instagram"', false)
            ->assertDontSee('aria-label="LinkedIn"', false);
    }

    public function test_footer_shows_tiktok_icon(): void
    {
        Setting::set('social_tiktok', 'https://tiktok.com/@toppingafrica');

        $this->get('/write-for-us')
            ->assertSee('href="https://tiktok.com/@toppingafrica"', false)
            ->assertSee('aria-label="TikTok"', false);
    }
}
