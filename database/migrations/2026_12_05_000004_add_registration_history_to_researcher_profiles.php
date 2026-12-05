<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('researcher_profiles', function (Blueprint $table) {
            $table->json('education')->nullable();
            $table->json('occupations')->nullable();
            $table->json('experience')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('researcher_profiles', fn (Blueprint $table) => $table->dropColumn(['education', 'occupations', 'experience']));
    }
};
