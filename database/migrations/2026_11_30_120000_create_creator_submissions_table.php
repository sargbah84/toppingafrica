<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Free articles / press releases submitted by creators who own a
        // live creator page. Always reviewed by an editor before publishing.
        Schema::create('creator_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->default('article'); // article, press_release
            $table->string('title', 200);
            $table->longText('body');
            $table->json('links')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending, approved, declined
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_notified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        // Creator-submitted posts: outbound links get rel="ugc nofollow".
        Schema::table('posts', function (Blueprint $table) {
            $table->boolean('is_contributed')->default(false)->after('is_sponsored');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('is_contributed');
        });

        Schema::dropIfExists('creator_submissions');
    }
};
