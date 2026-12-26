<?php

namespace App\Jobs;

use App\Exceptions\UgvosApiException;
use App\Models\UgvosSyncLog;
use App\Services\Ugvos\AdmissionSync;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Reads admissions from UGVOS. Each job works for under a minute (well inside
 * the queue's 90-second retry_after) and queues the next one if there is more.
 */
class SyncUgvosAdmissions implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 85;

    public int $uniqueFor = 1800;

    /** The run this job was queued for. A default, so jobs queued before it existed still load. */
    public ?int $logId = null;

    public function __construct(public string $type = UgvosSyncLog::SCHEDULED, public ?int $userId = null, ?int $logId = null)
    {
        $this->logId = $logId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(AdmissionSync $sync): void
    {
        $lock = Cache::lock('ugvos-admission-sync', $this->timeout + 5);
        if (! $lock->get()) {
            return;
        }

        $log = null;
        try {
            $log = UgvosSyncLog::active()->latest('id')->first();
            if ($log === null && $this->logId !== null) {
                return; // Its run has been finished by another job.
            }
            $log ??= $sync->open($this->type, $this->userId);
            $complete = $sync->advance($log);
        } catch (UgvosApiException $error) {
            $log?->update(['error_summary' => $error->getMessage()]);
            if ($error->temporary) {
                throw $error;
            }
            $this->fail($error);

            return;
        } finally {
            $lock->release();
        }

        if (! $complete) {
            static::dispatch($this->type, $this->userId, $log->id);
        }
    }

    public function failed(?Throwable $error): void
    {
        UgvosSyncLog::active()->get()->each->update([
            'status' => UgvosSyncLog::FAILED,
            'completed_at' => now(),
            'error_summary' => $error instanceof UgvosApiException ? $error->getMessage() : 'The run stopped with an error ('.class_basename($error ?? 'unknown').'). See the application log.',
        ]);
    }
}
