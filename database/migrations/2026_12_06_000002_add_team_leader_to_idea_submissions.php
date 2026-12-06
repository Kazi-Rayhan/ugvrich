<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('idea_submissions', function (Blueprint $table) {
            $table->foreignId('team_leader_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('idea_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_leader_id');
        });
    }
};
