<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('researcher_enrolled')->default(false);
        });
        Schema::table('innovator_memberships', function (Blueprint $table) {
            $table->boolean('can_supervise')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('innovator_memberships', function (Blueprint $table) {
            $table->dropColumn('can_supervise');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('researcher_enrolled');
        });
    }
};
