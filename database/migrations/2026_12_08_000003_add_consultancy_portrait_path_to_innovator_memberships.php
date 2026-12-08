<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('innovator_memberships', function (Blueprint $table): void {
            $table->string('consultancy_portrait_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('innovator_memberships', function (Blueprint $table): void {
            $table->dropColumn('consultancy_portrait_path');
        });
    }
};
