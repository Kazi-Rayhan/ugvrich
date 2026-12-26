<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Lets a UGVOS run say how far it is, and what it found for each PR lead. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ugvos_sync_logs', function (Blueprint $table) {
            $table->renameColumn('records_invalid', 'records_failed');
        });
        Schema::table('ugvos_sync_logs', function (Blueprint $table) {
            // The last stage reached; it stays when the run fails, so a retry goes on from there.
            $table->string('stage', 20)->nullable()->after('status');
            // PR leads in the run.
            $table->unsignedInteger('total_records')->nullable()->after('synced_to');
            $table->unsignedInteger('records_processed')->default(0)->after('records_fetched');
            $table->unsignedInteger('records_skipped')->default(0)->after('records_failed');
            // Leads are taken one registration date at a time, the earliest first.
            $table->date('current_lead_date')->nullable()->after('total_records');
            foreach (['current_date_leads', 'current_date_processed', 'lead_dates', 'lead_dates_left'] as $count) {
                $table->unsignedInteger($count)->default(0)->after('current_lead_date');
            }
        });
        DB::table('ugvos_sync_logs')->where('status', 'success')->update(['status' => 'completed']);
        DB::table('ugvos_sync_logs')->where('status', 'running')->update([
            'status' => 'failed', 'error_summary' => 'Stopped by an update of the synchronization. Start a new one.',
        ]);

        Schema::create('ugvos_sync_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ugvos_sync_log_id')->constrained()->cascadeOnDelete();
            $table->foreignId('affiliate_lead_id')->constrained()->cascadeOnDelete();
            $table->date('lead_date');
            $table->string('status', 20);
            // Admissions UGVOS returned for the lead's phone number.
            $table->unsignedInteger('candidates')->default(0);
            $table->string('message')->nullable();
            $table->unsignedSmallInteger('attempts')->default(1);
            $table->timestamps();
            $table->unique(['ugvos_sync_log_id', 'affiliate_lead_id']);
            $table->index(['ugvos_sync_log_id', 'status', 'lead_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ugvos_sync_items');
        DB::table('ugvos_sync_logs')->where('status', 'completed')->update(['status' => 'success']);
        DB::table('ugvos_sync_logs')->whereIn('status', ['pending', 'fetching', 'processing', 'matching'])->update(['status' => 'failed']);
        Schema::table('ugvos_sync_logs', function (Blueprint $table) {
            $table->dropColumn([
                'stage', 'total_records', 'records_processed', 'records_skipped', 'current_lead_date',
                'current_date_leads', 'current_date_processed', 'lead_dates', 'lead_dates_left',
            ]);
        });
        Schema::table('ugvos_sync_logs', function (Blueprint $table) {
            $table->renameColumn('records_failed', 'records_invalid');
        });
    }
};
