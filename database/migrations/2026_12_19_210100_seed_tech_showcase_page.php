<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\SettingController;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Creates the showcase page as a draft, so /tech stays hidden until an
     * editor publishes it. Its menu entry is added now: the header only
     * shows published pages, so it appears on its own at launch.
     */
    public function up(): void
    {
        if (Page::withTrashed()->where('template', 'tech')->exists()) {
            return;
        }

        $slug = 'tech';
        $suffix = 1;
        while (Page::withTrashed()->where('slug', $slug)->exists()) {
            $slug = 'tech-'.(++$suffix);
        }

        $page = Page::create([
            'title' => 'African Tech Showcase',
            'slug' => $slug,
            'content' => '',
            'template' => 'tech',
            'status' => 'draft',
            'order' => 0,
            'meta_title' => 'African Tech Showcase',
            'meta_description' => 'Discover apps, platforms and hardware built by African and diaspora teams, or made for people in Africa.',
        ]);

        $header = SettingController::normaliseSavedHeaderPages(json_decode(Setting::get('header_pages', '[]'), true) ?: []);
        $header[] = ['id' => $page->id, 'label' => 'Tech', 'badge' => null];
        Setting::set('header_pages', json_encode($header));
    }

    public function down(): void
    {
        // Intentionally non-destructive, like the other built-in pages: an editor may have changed it.
    }
};
