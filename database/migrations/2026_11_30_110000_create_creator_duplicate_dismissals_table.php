<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pairs an editor marked "Not duplicates" on the Possible Duplicates
        // tab, so they're never suggested again. Stored with the lower ID
        // first so (a, b) and (b, a) are the same row.
        Schema::create('creator_duplicate_dismissals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_a_id')->constrained('creators')->cascadeOnDelete();
            $table->foreignId('creator_b_id')->constrained('creators')->cascadeOnDelete();
            $table->foreignId('dismissed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['creator_a_id', 'creator_b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_duplicate_dismissals');
    }
};
