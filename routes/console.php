<?php

use App\Models\UgvosSyncLog;
use App\Services\Ugvos\AdmissionSync;
use App\Services\Ugvos\LeadTimeReport;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Sleep;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// UGVOS admissions, matched to PR leads.
Schedule::command('ugvos:sync --scheduled')
    ->cron('*/'.config('ugvos.sync.interval').' * * * *')
    ->when(fn () => config('ugvos.sync.enabled'))
    ->withoutOverlapping(15)
    ->runInBackground();

Artisan::command('ugvos:sync {--scheduled}', function (AdmissionSync $sync) {
    $run = $sync->open($this->option('scheduled') ? UgvosSyncLog::SCHEDULED : UgvosSyncLog::MANUAL);
    $stopAt = now()->addMinutes(10);
    while ($run->isActive() && now()->lt($stopAt)) {
        $sync->work(20);
        if ($run->refresh()->isActive()) {
            Sleep::for(1)->second();
        }
    }
    $this->info($run->reference().': '.($run->error_summary ?? $run->status).", {$run->records_processed} of {$run->total_records} leads, {$run->records_matched} matched.");
})->purpose('Look up the open PR leads in UGVOS; what is left after 10 minutes goes on next time');

Artisan::command('ugvos:lead-times {--utc-before= : When RICH went over from UTC to Bangladesh time on this server, in Bangladesh time, such as "2026-12-26 18:30"}', function (LeadTimeReport $report) {
    $before = $this->option('utc-before');
    if ($before !== null && ! ($before = rescue(fn () => Carbon::parse($before), null, false))) {
        $this->error('Not a date and time: '.$this->option('utc-before'));

        return 1;
    }
    $data = $report->make($before);

    $this->info('Dry run: nothing is changed.');
    if (! $before) {
        $this->warn('Without --utc-before, stored lead times are taken as correct.');
    }
    $this->line("\nLeads saved before the change: ".count($data['leads']));
    $this->table(['Lead', 'Stored time', 'Expected Bangladesh time', 'Status', 'Linked to'], $data['leads']);
    $this->line("\nAdmissions not linked: {$data['checked']}. A rematch would change these:");
    $this->table(['Application', 'Applied', 'Now', 'Rematch, stored times', 'Rematch, expected times', 'Leads'], $data['admissions']);
    $this->line("\nLinked admissions whose lead misses the 24 hours (they stay linked):");
    $this->table(['Application', 'Applied', 'Lead', 'With stored time', 'With expected time'], $data['linked']);

    return 0;
})->purpose('Show what the 24-hour rule and old lead times mean for admissions; changes nothing');

Artisan::command('ugvos:rematch', function (AdmissionSync $sync) {
    $this->info('Matched again: '.$sync->rematchAll().' unlinked admissions.');
})->purpose('Match every unlinked UGVOS admission again, after the matching rules change');
