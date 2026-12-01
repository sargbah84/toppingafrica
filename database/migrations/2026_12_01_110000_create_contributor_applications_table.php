<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Writers apply to become contributors; an editor screens every
        // application. Approved contributors submit articles through the
        // same editor-reviewed queue as creators (creator_submissions).
        Schema::create('contributor_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->text('bio');
            $table->json('topics');
            $table->json('writing_samples');
            $table->string('website_url', 500)->nullable();
            $table->string('social_url', 500)->nullable();
            $table->string('country', 80)->nullable();
            $table->text('pitch');
            // Per-contributor override; null = the site-wide default setting.
            $table->unsignedSmallInteger('monthly_limit')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        // Contributor pieces aren't tied to a creator page.
        Schema::table('creator_submissions', function (Blueprint $table) {
            $table->foreignId('creator_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contributor_applications');
    }
};
