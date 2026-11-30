<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('innovation_expert_policies')) {
            Schema::create('innovation_expert_policies', function (Blueprint $table) {
                $table->id();
                $table->string('title', 150);
                $table->string('title_bn', 150)->nullable();
                $table->json('sections');
                $table->timestamps();
            });
        }

        $name = 'innovation_expert_engagements';
        if (! Schema::hasTable($name)) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('innovation_expert_application_id');
                $table->foreignId('assigned_by')->nullable();
                $table->ulid('version');
                $table->json('terms');
                $table->timestamp('signed_at')->nullable();
                $table->foreignId('signed_by')->nullable();
                $table->string('signature_name', 150)->nullable();
                $table->string('signature_path')->nullable();
                $table->timestamps();
            });
        }

        $indexes = array_column(Schema::getIndexes($name), 'name');
        $foreign = array_column(Schema::getForeignKeys($name), 'name');
        Schema::table($name, function (Blueprint $table) use ($indexes, $foreign) {
            if (! in_array('ix_eng_application_unique', $indexes, true)) {
                $table->unique('innovation_expert_application_id', 'ix_eng_application_unique');
            }
            if (! in_array('ix_eng_version_unique', $indexes, true)) {
                $table->unique('version', 'ix_eng_version_unique');
            }
            if (! in_array('ix_eng_application_fk', $foreign, true)) {
                $table->foreign('innovation_expert_application_id', 'ix_eng_application_fk')
                    ->references('id')->on('innovation_expert_applications')->cascadeOnDelete();
            }
            if (! in_array('ix_eng_assigner_fk', $foreign, true)) {
                $table->foreign('assigned_by', 'ix_eng_assigner_fk')->references('id')->on('users')->nullOnDelete();
            }
            if (! in_array('ix_eng_signer_fk', $foreign, true)) {
                $table->foreign('signed_by', 'ix_eng_signer_fk')->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('innovation_expert_engagements');
        Schema::dropIfExists('innovation_expert_policies');
    }
};
