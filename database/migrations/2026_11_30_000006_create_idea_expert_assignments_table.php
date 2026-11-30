<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idea_expert_assignments', function (Blueprint $table) {
            $table->foreignId('idea_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('innovation_expert_application_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['idea_submission_id', 'innovation_expert_application_id'], 'idea_expert_assignments_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idea_expert_assignments');
    }
};
