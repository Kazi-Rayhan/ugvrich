<?php

namespace App\Services\Ugvos;

use App\Exceptions\UgvosApiException;
use App\Models\AffiliateLead;
use App\Models\UgvosAdmissionRecord as Record;
use App\Models\UgvosSyncLog;
use App\Support\BangladeshPhone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Copies new and changed admissions from UGVOS and matches them. Safe to
 * repeat: every record is stored by its application ID, and each page is
 * noted, so a run that stops goes on where it was.
 */
class AdmissionSync
{
    /** Changes from just before the last run are read again, in case they were still being saved. */
    private const OVERLAP_MINUTES = 10;

    /** A linked admission not heard of for this long is asked for by itself, to notice deletions. */
    private const RECHECK_HOURS = 24;

    private const RECHECK_LIMIT = 20;

    public function __construct(private UgvosClient $client, private AdmissionMatcher $matcher) {}

    /** The unfinished run, or a new one. */
    public function open(string $type, ?int $userId = null): UgvosSyncLog
    {
        if ($running = UgvosSyncLog::where('status', UgvosSyncLog::RUNNING)->latest('id')->first()) {
            return $running;
        }

        $last = UgvosSyncLog::lastSuccess()?->synced_to;

        return UgvosSyncLog::create([
            'sync_type' => $type,
            'status' => UgvosSyncLog::RUNNING,
            'user_id' => $userId,
            'updated_since' => $last ? Carbon::parse($last)->subMinutes(self::OVERLAP_MINUTES)->toIso8601String() : null,
            'submitted_since' => $this->firstDay(),
            'started_at' => now(),
        ]);
    }

    /** Reads pages until the run is complete or the time is up. Returns whether it is complete. */
    public function advance(UgvosSyncLog $log, int $seconds = 35): bool
    {
        $stopAt = microtime(true) + $seconds;
        $this->matcher->forgetLeads();

        do {
            $page = $this->client->admissions([
                'updated_since' => $log->updated_since,
                'submitted_since' => $log->submitted_since,
                'per_page' => config('ugvos.sync.per_page'),
                'cursor' => $log->cursor,
            ]);

            foreach ($page['data'] as $row) {
                $this->take($log, $row);
            }

            $more = (bool) ($page['meta']['has_more'] ?? false);
            if ($more && $page['meta']['next_cursor'] === $log->cursor) {
                throw new UgvosApiException('UGVOS sent the same page twice.');
            }
            $log->fill([
                'cursor' => $page['meta']['next_cursor'] ?? null,
                'synced_to' => $page['meta']['last_synced_at'],
                'error_summary' => null,
            ])->save();
        } while ($more && microtime(true) < $stopAt);

        if ($more) {
            return false;
        }

        $this->recheckLinked($stopAt + 10);
        $this->rematchChangedLeads($log);
        $log->update(['status' => UgvosSyncLog::SUCCESS, 'completed_at' => now()]);

        return true;
    }

    /** Matches every unlinked admission again, after the rules or many leads have changed. */
    public function rematchAll(): int
    {
        $this->matcher->forgetLeads();
        $count = 0;
        Record::where('match_status', '!=', Record::MATCHED)->eachById(function (Record $record) use (&$count): void {
            $this->rematch($record);
            $count++;
        });

        return $count;
    }

    private function take(UgvosSyncLog $log, mixed $row): void
    {
        $log->records_fetched++;

        try {
            $values = $this->read($row);
            if ($values === null) {
                $log->records_invalid++;

                return;
            }

            $record = Record::firstOrNew(['ugvos_application_id' => $values['ugvos_application_id']]);
            $isNew = ! $record->exists;
            // An older copy, from a repeated page, must not replace a newer one.
            if (! $isNew && $record->source_updated_at && $values['source_updated_at']?->lt($record->source_updated_at)) {
                return;
            }

            $record->fill($values);
            $changed = $isNew || $record->isDirty();
            $record->fill(['last_synced_at' => now()])->save();
            if (! $changed) {
                return;
            }

            $log->{$isNew ? 'records_created' : 'records_updated'}++;
            $count = match ($this->matcher->match($record)) {
                Record::MATCHED => 'records_matched',
                Record::PENDING => 'records_pending',
                Record::CONFLICT => 'records_conflicted',
                default => 'records_unmatched',
            };
            $log->{$count}++;
        } catch (Throwable $error) {
            // One bad record must not stop the rest. The ID is enough to find it; no personal data is logged.
            $log->records_invalid++;
            Log::error('UGVOS admission could not be processed', [
                'application_id' => is_array($row) && is_scalar($row['application_id'] ?? null) ? $row['application_id'] : null,
                'error' => $error::class, 'at' => basename($error->getFile()).':'.$error->getLine(),
            ]);
            if (isset($record) && $record->exists) {
                Record::whereKey($record->id)->update(['failed_at' => now()]);
            }
        }
    }

    /** A UGVOS record in this table's terms, or null when it cannot be used. */
    private function read(mixed $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $valid = validator($row, [
            'application_id' => ['required', 'string', 'max:40'],
            'application_status' => ['required', 'in:'.implode(',', Record::APPLICATION_STATUSES)],
            'payment_status' => ['nullable', 'in:paid,partial,unpaid'],
            'first_installment_paid' => ['nullable', 'boolean'],
            'submitted_at' => ['nullable', 'date'],
            'admitted_on' => ['nullable', 'date'],
            'updated_at' => ['nullable', 'date'],
        ])->passes();
        if (! $valid) {
            return null;
        }

        $text = fn (string $key, int $max = 255) => is_scalar($row[$key] ?? null) && trim((string) $row[$key]) !== ''
            ? Str::limit(trim((string) $row[$key]), $max, '') : null;
        $time = fn (string $key) => filled($row[$key] ?? null) ? Carbon::parse($row[$key])->setTimezone(config('app.timezone')) : null;

        return [
            'ugvos_application_id' => $row['application_id'],
            'application_code' => $text('application_code', 60),
            'applicant_name' => $text('applicant_name'),
            'normalized_phone' => BangladeshPhone::normalize($text('phone')),
            'father_name' => $text('father_name'),
            'department' => $text('department'),
            'program' => $text('program'),
            'application_status' => $row['application_status'],
            'payment_status' => $row['payment_status'] ?? null,
            'first_installment_paid' => $row['first_installment_paid'] ?? null,
            'ugvos_student_id' => $text('student_id', 60),
            'submitted_at' => $time('submitted_at'),
            'admitted_on' => filled($row['admitted_on'] ?? null) ? Carbon::parse($row['admitted_on'])->toDateString() : null,
            'source_updated_at' => $time('updated_at'),
            'missing_at' => null,
        ];
    }

    private function rematch(Record $record): void
    {
        try {
            $this->matcher->match($record);
            if ($record->failed_at) {
                $record->update(['failed_at' => null]);
            }
        } catch (Throwable $error) {
            Log::error('UGVOS admission could not be matched', [
                'application_id' => $record->ugvos_application_id, 'error' => $error::class,
                'at' => basename($error->getFile()).':'.$error->getLine(),
            ]);
            Record::whereKey($record->id)->update(['failed_at' => now()]);
        }
    }

    private function recheckLinked(float $stopAt): void
    {
        Record::whereHas('mapping')->whereNull('missing_at')
            ->where('last_synced_at', '<', now()->subHours(self::RECHECK_HOURS))
            ->oldest('last_synced_at')->limit(self::RECHECK_LIMIT)->get()
            ->each(function (Record $record) use ($stopAt): ?bool {
                if (microtime(true) >= $stopAt) {
                    return false;
                }
                $row = $this->client->admission($record->ugvos_application_id);
                $values = $row === null ? ['missing_at' => now()] : ($this->read($row) ?? []);
                $record->fill($values + ['last_synced_at' => now()])->save();
                $this->rematch($record);

                return null;
            });
    }

    /** Leads sent or edited since the last run may settle admissions that were already here. */
    private function rematchChangedLeads(UgvosSyncLog $log): void
    {
        $since = UgvosSyncLog::lastSuccess()?->started_at;
        $phones = AffiliateLead::whereIn('programme', config('ugvos.programmes'))
            ->when($since, fn ($query) => $query->where('updated_at', '>=', $since))
            ->pluck('phone')->map(BangladeshPhone::normalize(...))->filter()->unique();

        $this->matcher->forgetLeads();
        foreach ($phones->chunk(500) as $chunk) {
            Record::whereIn('normalized_phone', $chunk)->where('match_status', '!=', Record::MATCHED)
                ->get()->each($this->rematch(...));
        }

        // A lead deleted elsewhere takes its link with it; a failed record is tried again.
        Record::where(fn ($query) => $query->where('match_status', Record::MATCHED)->whereDoesntHave('mapping'))
            ->orWhereNotNull('failed_at')->limit(200)->get()->each($this->rematch(...));
    }

    private function firstDay(): string
    {
        $day = config('ugvos.sync.from')
            ?: AffiliateLead::whereIn('programme', config('ugvos.programmes'))->min('created_at')
            ?: now()->subDays(30);

        return Carbon::parse($day)->startOfDay()->toIso8601String();
    }
}
