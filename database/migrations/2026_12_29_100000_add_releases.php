<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Press releases become "Releases": a creator announcing new work, with
     * its type, date and link. The public Trending page becomes Releases.
     */
    public function up(): void
    {
        Schema::table('creator_submissions', function (Blueprint $table) {
            $table->string('release_type', 20)->nullable()->after('kind');
            $table->date('release_date')->nullable()->after('release_type');
            $table->string('release_url', 500)->nullable()->after('release_date');
        });

        DB::table('creator_submissions')->where('kind', 'press_release')->update(['kind' => 'release']);

        // The slug stays, so links to /category/press-releases keep working.
        DB::table('categories')->where('slug', 'press-releases')->where('name', 'Press Releases')->update([
            'name' => 'Releases',
            'description' => 'New work from African creators, brands and startups.',
            'updated_at' => now(),
        ]);

        // Same row, so the page keeps its place in any menu it was added to.
        $page = DB::table('pages')->where('template', 'trending')->orderBy('id')->first();
        $values = [
            'template' => 'releases',
            'title' => 'Releases',
            'slug' => $this->freeSlug($page?->id),
            'content' => '',
            'meta_title' => 'New Releases from African Creators',
            'meta_description' => 'New music, films, products, books and events from African creators, announced by the people who made them.',
            'updated_at' => now(),
        ];

        if ($page) {
            DB::table('pages')->where('id', $page->id)->update($values);
        } else {
            DB::table('pages')->insert($values + ['status' => 'published', 'order' => 0, 'created_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('pages')->where('template', 'releases')->update([
            'template' => 'trending',
            'title' => 'Trending',
            'slug' => 'trending',
            'meta_title' => 'Trending Across Africa Today',
            'meta_description' => 'Discover what\'s trending across Africa right now.',
        ]);
        DB::table('categories')->where('slug', 'press-releases')->where('name', 'Releases')->update([
            'name' => 'Press Releases',
            'description' => 'Announcements from African creators, brands and startups.',
        ]);
        DB::table('creator_submissions')->where('kind', 'release')->update(['kind' => 'press_release']);

        Schema::table('creator_submissions', function (Blueprint $table) {
            $table->dropColumn(['release_type', 'release_date', 'release_url']);
        });
    }

    private function freeSlug(?int $pageId): string
    {
        $slug = 'releases';
        $suffix = 1;
        while (DB::table('pages')->where('slug', $slug)->when($pageId, fn ($q) => $q->where('id', '!=', $pageId))->exists()
            || DB::table('posts')->where('slug', $slug)->exists()) {
            $slug = 'releases-'.(++$suffix);
        }

        return $slug;
    }
};
