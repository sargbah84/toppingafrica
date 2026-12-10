<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Editor's note to the owner of a user-submitted profile (sent with
     * "request changes"), and when it was last reviewed.
     */
    public function up(): void
    {
        Schema::table('creators', function (Blueprint $table) {
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('creators', function (Blueprint $table) {
            $table->dropColumn(['review_note', 'reviewed_at']);
        });
    }
};
