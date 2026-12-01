<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Creator press releases are filed here automatically on approval.
    public function up(): void
    {
        if (DB::table('categories')->where('slug', 'press-releases')->exists()) {
            return;
        }

        DB::table('categories')->insert([
            'name' => 'Press Releases',
            'slug' => 'press-releases',
            'description' => 'Announcements from African creators, brands and startups.',
            'color' => '#6B7280',
            'is_active' => true,
            'order' => (int) DB::table('categories')->max('order') + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $id = DB::table('categories')->where('slug', 'press-releases')->value('id');

        // Leave it if posts are filed under it.
        if ($id && ! DB::table('category_post')->where('category_id', $id)->exists()) {
            DB::table('categories')->where('id', $id)->delete();
        }
    }
};
