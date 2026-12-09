<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Editor's note to the buyer of a sponsored article (sent with "request
     * changes" or "decline"), and when it was last reviewed. admin_notes stays
     * internal.
     */
    public function up(): void
    {
        Schema::table('promotion_requests', function (Blueprint $table) {
            $table->text('review_note')->nullable()->after('admin_notes');
            $table->timestamp('reviewed_at')->nullable()->after('review_note');
        });
    }

    public function down(): void
    {
        Schema::table('promotion_requests', function (Blueprint $table) {
            $table->dropColumn(['review_note', 'reviewed_at']);
        });
    }
};
