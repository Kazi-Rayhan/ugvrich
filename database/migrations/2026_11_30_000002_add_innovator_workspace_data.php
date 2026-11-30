<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('researcher_profiles', function (Blueprint $table) {
            $table->text('extracurricular_activities')->nullable();
        });

        Schema::create('idea_submission_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idea_submission_id')->constrained()->cascadeOnDelete();
            $table->boolean('from_team');
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idea_submission_messages');
        Schema::table('researcher_profiles', function (Blueprint $table) {
            $table->dropColumn('extracurricular_activities');
        });
    }
};
