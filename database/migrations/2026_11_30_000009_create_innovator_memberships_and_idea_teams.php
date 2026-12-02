<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('innovator_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('member_code', 30)->unique();
            $table->string('member_type', 12);
            $table->string('affiliation', 12);
            $table->string('team_role', 12);
            $table->string('student_id', 60)->nullable();
            $table->string('designation', 150)->nullable();
            $table->timestamps();
        });
        Schema::create('idea_team_memberships', function (Blueprint $table) {
            $table->foreignId('idea_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('team_role', 12);
            $table->timestamps();
            $table->primary(['idea_submission_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idea_team_memberships');
        Schema::dropIfExists('innovator_memberships');
    }
};
