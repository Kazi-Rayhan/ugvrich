<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A consultant's programme goes to staff for review before it is live.
 * submitted_at records when it was sent; review_note is what staff say when
 * they send it back, shown to the consultant until it is sent again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('affiliate_programmes', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('published_at');
            $table->string('review_note', 1000)->nullable()->after('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('affiliate_programmes', function (Blueprint $table) {
            $table->dropColumn(['submitted_at', 'review_note']);
        });
    }
};
