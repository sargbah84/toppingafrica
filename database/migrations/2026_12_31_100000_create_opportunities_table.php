<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opportunities', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->string('organizer', 160);
            $table->string('type', 20)->index();
            $table->text('summary');
            // What the creator gets, e.g. "$5,000 grant".
            $table->string('reward', 160)->nullable();
            // Empty means open to all African countries / every kind of creator.
            $table->json('countries')->nullable();
            $table->json('categories')->nullable();
            $table->date('deadline')->nullable()->index();
            $table->string('apply_url', 500);
            // From the AI search: why it was suggested or dismissed, for editors only.
            $table->string('discovery_note', 700)->nullable();
            // draft, pending (suggested by AI), published or dismissed
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunities');
    }
};
