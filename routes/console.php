<?php

use App\Models\UgvosSyncLog;
use App\Services\Ugvos\AdmissionSync;
use Illuminate\Foundation\Inspiring;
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

Artisan::command('ugvos:rematch', function (AdmissionSync $sync) {
    $this->info('Matched again: '.$sync->rematchAll().' unlinked admissions.');
})->purpose('Match every unlinked UGVOS admission again, after the matching rules change');
