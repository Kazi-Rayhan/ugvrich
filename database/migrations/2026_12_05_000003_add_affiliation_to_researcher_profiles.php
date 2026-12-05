<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('researcher_profiles', function (Blueprint $table) {
            $table->string('affiliation', 20)->nullable();
            $table->string('member_type', 20)->nullable();
            $table->string('student_id', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('researcher_profiles', fn (Blueprint $table) => $table->dropColumn(['affiliation', 'member_type', 'student_id']));
    }
};
