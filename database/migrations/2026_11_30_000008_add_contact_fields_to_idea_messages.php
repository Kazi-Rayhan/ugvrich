<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('idea_submission_messages', function (Blueprint $table) {
            $table->string('kind', 24)->default('message');
            $table->string('subject', 200)->nullable();
            $table->string('channel', 24)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('idea_submission_messages', function (Blueprint $table) {
            $table->dropColumn(['kind', 'subject', 'channel']);
        });
    }
};
