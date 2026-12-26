<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Admissions read from UGVOS, their link to a PR lead, what needs a person, and what was done. */
return new class extends Migration
{
    public function up(): void
    {
        // The latest copy of each application, only the fields matching needs.
        Schema::create('ugvos_admission_records', function (Blueprint $table) {
            $table->id();
            $table->string('ugvos_application_id', 40)->unique();
            $table->string('application_code', 60)->nullable();
            $table->string('applicant_name')->nullable();
            $table->string('normalized_phone', 11)->nullable()->index();
            $table->string('father_name')->nullable();
            $table->string('department')->nullable();
            $table->string('program')->nullable();
            $table->string('application_status', 20);
            $table->string('payment_status', 20)->nullable();
            $table->boolean('first_installment_paid')->nullable();
            $table->string('ugvos_student_id', 60)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->date('admitted_on')->nullable();
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            // Set when UGVOS no longer has the application.
            $table->timestamp('missing_at')->nullable();
            // Set when matching stopped with an error; the next run tries again.
            $table->timestamp('failed_at')->nullable();
            $table->string('match_status', 20)->default('unmatched')->index();
            $table->string('match_note')->nullable();
            $table->timestamps();
        });

        // One application belongs to one lead, and one lead to one application.
        Schema::create('pr_admission_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_lead_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('ugvos_application_id', 40)->unique();
            $table->string('ugvos_student_id', 60)->nullable();
            $table->string('match_method', 20);
            $table->string('match_confidence', 20);
            $table->string('verification_status', 20);
            $table->string('attribution_status', 20)->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('admission_match_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('ugvos_application_id', 40)->unique();
            $table->string('status', 20)->index();
            $table->string('review_reason', 40);
            $table->json('candidate_lead_ids')->nullable();
            $table->json('rejected_lead_ids')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        // The audit log: rows are added, never changed.
        Schema::create('admission_match_events', function (Blueprint $table) {
            $table->id();
            $table->string('ugvos_application_id', 40)->index();
            $table->unsignedBigInteger('affiliate_lead_id')->nullable()->index();
            $table->string('action', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('ugvos_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('sync_type', 20);
            $table->string('status', 20)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('updated_since', 40)->nullable();
            $table->string('submitted_since', 40)->nullable();
            $table->string('cursor')->nullable();
            // The UGVOS time this run is complete up to; the next run starts here.
            $table->string('synced_to', 40)->nullable();
            foreach (['fetched', 'created', 'updated', 'invalid', 'matched', 'unmatched', 'pending', 'conflicted'] as $count) {
                $table->unsignedInteger('records_'.$count)->default(0);
            }
            $table->text('error_summary')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ugvos_sync_logs', 'admission_match_events', 'admission_match_reviews', 'pr_admission_mappings', 'ugvos_admission_records'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
