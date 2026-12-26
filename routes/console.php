<?php

use App\Jobs\SyncUgvosAdmissions;
use App\Models\UgvosSyncLog;
use App\Services\Ugvos\AdmissionSync;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// UGVOS admissions, matched to PR leads in the background.
Schedule::job(new SyncUgvosAdmissions)
    ->cron('*/'.config('ugvos.sync.interval').' * * * *')
    ->when(fn () => config('ugvos.sync.enabled'))
    ->name('ugvos-admission-sync');

Artisan::command('ugvos:sync', function () {
    SyncUgvosAdmissions::dispatch(UgvosSyncLog::MANUAL);
    $this->info('Queued. The result appears under Admission Integration.');
})->purpose('Queue a synchronization with UGVOS admissions');

Artisan::command('ugvos:rematch', function (AdmissionSync $sync) {
    $this->info('Matched again: '.$sync->rematchAll().' unlinked admissions.');
})->purpose('Match every unlinked UGVOS admission again, after the matching rules change');
