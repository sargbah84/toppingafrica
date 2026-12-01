<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Names from external (SEOJama) posts that failed web verification.
        // A failed check isn't proof someone is fake (low-profile founders and
        // musicians often fail), so they wait here for an editor to add or
        // dismiss instead of being silently dropped.
        Schema::create('creator_candidates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('known_for', 120)->nullable();
            $table->json('post_ids')->nullable();
            $table->unsignedInteger('mention_count')->default(1);
            $table->string('status', 20)->default('pending')->index(); // pending | dismissed
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_candidates');
    }
};
