<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tech_products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline', 160);
            $table->text('description');
            $table->string('type', 20);
            $table->string('category', 60)->index();
            $table->string('country', 60)->index();
            $table->string('africa_connection', 30);
            $table->string('founders');
            $table->unsignedSmallInteger('launched_year')->nullable();
            $table->string('website_url')->nullable();
            $table->string('app_store_url')->nullable();
            $table->string('play_store_url')->nullable();
            // Where the logo and screenshots came from, and who allowed their use.
            $table->string('image_source', 500)->nullable();
            // Set when an owner's claim is approved; they can then edit the listing.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('owner_edited_at')->nullable();
            // From automatic discovery: why it was picked or dismissed, and whether its website could be read.
            $table->string('discovery_note', 500)->nullable();
            $table->timestamp('site_read_at')->nullable();
            $table->boolean('is_featured')->default(false);
            // draft, pending (found automatically), published or dismissed
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tech_product_claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tech_product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 120);
            $table->text('proof');
            $table->string('status', 20)->default('pending')->index();
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tech_product_claims');
        Schema::dropIfExists('tech_products');
    }
};
