<?php

namespace App\Services\Ugvos;

use App\Exceptions\UgvosApiException;
use App\Models\AdmissionMatchReview;
use App\Models\AffiliateLead;
use App\Models\PrAdmissionMapping;
use App\Models\UgvosAdmissionRecord as Record;
use App\Models\UgvosSyncItem as Item;
use App\Models\UgvosSyncLog;
use App\Support\BangladeshPhone;
use DomainException;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Throwable;

/**
 * Finds the admissions of RICH's own leads, one lead at a time, the earliest
 * first: UGVOS is asked for the admissions with the lead's phone number, those
 * are saved, and the matching rules compare the other details. At the end the
 * admissions linked earlier are read again by their ids. No queue is needed:
 * the open page, or the ugvos:sync command, calls work() until it is finished.
 * Safe to stop and repeat: a lead without a result is simply looked up again.
 */
class AdmissionSync
{
    /** Eligible admissions change little: they are read again once a day, the other linked ones every run. */
    private const RECHECK_HOURS = 24;

    /** A scheduled run leaves a lead alone that was looked up this recently: hours for new leads, and for older ones. */
    private const RESTS = ['new' => 1, 'older' => 24];

    private const NEW_DAYS = 14;

    /** Results of single leads are kept this many days, failed ones longer; the runs themselves stay. */
    private const KEEP_DAYS = 7;

    private const KEEP_FAILED_DAYS = 90;

    /** Linked admissions read again in one request. */
    private const LINKED_PER_REQUEST = 50;

    /** After a temporary problem: seconds to wait, and how often to try before the run ends. */
    private const WAIT_SECONDS = 15;

    private const TRIES = 5;

    /** UGVOS allows 120 requests a minute. */
    private const MILLISECONDS_BETWEEN_REQUESTS = 550;

    private float $lastRequest = 0;

    public function __construct(private UgvosClient $client, private AdmissionMatcher $matcher) {}

    /** The unfinished run, or a new one. */
    public function open(string $type, ?int $userId = null): UgvosSyncLog
    {
        return $this->alone(function () use ($type, $userId): UgvosSyncLog {
            if ($active = UgvosSyncLog::active()->latest('id')->first()) {
                return $active;
            }

            return UgvosSyncLog::create(['sync_type' => $type, 'status' => UgvosSyncLog::PENDING, 'user_id' => $userId])->refresh();
        });
    }

    /**
     * Makes a finished run active again: a failed one goes on where it stopped,
     * and leads that failed are looked up again.
     *
     * @throws DomainException
     */
    public function retry(UgvosSyncLog $log): void
    {
        $this->alone(function () use ($log): void {
            if (UgvosSyncLog::active()->exists()) {
                throw new DomainException('Another synchronization is running. Try again when it is finished.');
            }
            if (! $log->refresh()->canBeRetried()) {
                throw new DomainException('This synchronization has nothing to try again.');
            }

            DB::transaction(function () use ($log): void {
                $log->retryableItems()->update(['status' => Item::WAITING, 'message' => null, 'attempts' => DB::raw('attempts + 1')]);
                $log->fill(['started_at' => now(), 'completed_at' => null, 'error_summary' => null]);
                $this->enter($log, $log->total_records === null ? UgvosSyncLog::PENDING : UgvosSyncLog::FETCHING);
            });
        });
    }

    /**
     * Goes on with the unfinished run for some seconds, unless someone else is
     * doing so or UGVOS had a problem just now. A problem is noted on the run.
     */
    public function work(int $seconds = 2): void
    {
        $lock = Cache::lock('ugvos-admission-sync', $seconds + 60);
        if (Cache::has('ugvos-sync-wait') || ! $lock->get()) {
            return;
        }

        try {
            if ($log = UgvosSyncLog::active()->latest('id')->first()) {
                $this->advance($log, $seconds);
                Cache::forget('ugvos-sync-tries');
            }
        } catch (UgvosApiException $error) {
            $tries = (int) Cache::get('ugvos-sync-tries') + 1;
            if ($error->temporary && $tries < self::TRIES) {
                Cache::put('ugvos-sync-tries', $tries, now()->addHour());
                Cache::put('ugvos-sync-wait', true, now()->addSeconds(self::WAIT_SECONDS));
                $log->update(['error_summary' => $error->getMessage()]);
            } else {
                $this->fail($log, $error->getMessage());
            }
        } catch (Throwable $error) {
            $this->report('UGVOS synchronization stopped', null, $error);
            $this->fail($log, 'The run stopped with an error ('.class_basename($error).'). See the application log.');
        } finally {
            $lock->release();
        }
    }

    private function fail(UgvosSyncLog $log, string $reason): void
    {
        Cache::forget('ugvos-sync-tries');
        $log->update(['status' => UgvosSyncLog::FAILED, 'completed_at' => now(), 'error_summary' => $reason]);
    }

    /** Works on the run until it is complete or the time is up. Returns whether it is complete. */
    public function advance(UgvosSyncLog $log, int $seconds = 35): bool
    {
        $stopAt = microtime(true) + $seconds;
        $this->matcher->forgetLeads();

        if ($log->status === UgvosSyncLog::PENDING) {
            $this->begin($log);
        }

        do {
            $date = $log->items()->toBase()->where('status', Item::WAITING)->min('lead_date');
            match (true) {
                $date !== null => $this->lookUpLead($log, $date),
                $this->refreshLinked($log) => null,
                default => $this->finish($log),
            };
        } while ($log->isActive() && microtime(true) < $stopAt);

        return ! $log->isActive();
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

    /** One request at a time may start or restart a run, so two clicks cannot make two. */
    private function alone(callable $work): mixed
    {
        return Cache::lock('ugvos-sync-open', 10)->block(5, $work);
    }

    private function enter(UgvosSyncLog $log, string $stage): void
    {
        $log->fill(['status' => $stage, 'stage' => $stage]);
        $this->count($log);
    }

    /** Counts the run's figures from its items, so a repeated or interrupted job cannot count twice. */
    private function count(UgvosSyncLog $log): void
    {
        $by = $log->items()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $dates = $log->items()->toBase()->selectRaw('lead_date, count(*) as leads, sum(case when status = ? then 1 else 0 end) as waiting', [Item::WAITING])
            ->groupBy('lead_date')->get()->keyBy(fn (object $row) => substr($row->lead_date, 0, 10));
        $current = $dates[$log->current_lead_date?->toDateString()] ?? null;

        $log->fill([
            'total_records' => $log->status === UgvosSyncLog::PENDING ? null : $by->sum(),
            'records_processed' => $by->sum() - ($by[Item::WAITING] ?? 0),
            'records_matched' => $by[Record::MATCHED] ?? 0,
            'records_unmatched' => $by[Record::UNMATCHED] ?? 0,
            'records_pending' => $by[Record::PENDING] ?? 0,
            'records_conflicted' => $by[Record::CONFLICT] ?? 0,
            'records_skipped' => $by[Item::SKIPPED] ?? 0,
            'records_failed' => $by[Item::FAILED] ?? 0,
            'lead_dates' => $dates->count(),
            'lead_dates_left' => $dates->where('waiting', '>', 0)->count(),
            'current_date_leads' => $current->leads ?? 0,
            'current_date_processed' => $current ? $current->leads - $current->waiting : 0,
            'updated_at' => now(),
        ])->save();
    }

    /** Notes the leads this run is about, inside the database: none are loaded here. */
    private function begin(UgvosSyncLog $log): void
    {
        DB::transaction(function () use ($log): void {
            $leads = AffiliateLead::query()->toBase()
                ->whereIn('programme', config('ugvos.programmes'))
                ->whereIn('status', AffiliateLead::OPEN)
                ->where('affiliate_leads.created_at', '>=', now()->subDays(config('ugvos.sync.lead_days'))->startOfDay())
                // No application can be a day younger than a lead this new; it is looked up tomorrow.
                ->where('affiliate_leads.created_at', '<=', now()->subHours(24 * AffiliateLead::DAYS_BEFORE_ADMISSION))
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('pr_admission_mappings')
                    ->whereColumn('pr_admission_mappings.affiliate_lead_id', 'affiliate_leads.id'))
                ->when($log->sync_type === UgvosSyncLog::SCHEDULED, fn ($query) => $query->whereNotExists($this->lookedUpLately(...)))
                ->orderBy('affiliate_leads.created_at')->orderBy('affiliate_leads.id')
                ->selectRaw('?, affiliate_leads.id, date(affiliate_leads.created_at), ?, ?, ?', [$log->id, Item::WAITING, now(), now()]);

            DB::table('ugvos_sync_items')->insertOrIgnoreUsing(
                ['ugvos_sync_log_id', 'affiliate_lead_id', 'lead_date', 'status', 'created_at', 'updated_at'], $leads);
            $log->started_at = now();
            $this->enter($log, UgvosSyncLog::FETCHING);
        });
    }

    /** A result this recent, for a lead not edited since. */
    private function lookedUpLately(QueryBuilder $query): void
    {
        $query->selectRaw('1')->from('ugvos_sync_items')
            ->whereColumn('ugvos_sync_items.affiliate_lead_id', 'affiliate_leads.id')
            ->whereNotIn('ugvos_sync_items.status', [Item::WAITING, Item::FAILED])
            ->whereColumn('ugvos_sync_items.updated_at', '>', 'affiliate_leads.updated_at')
            ->where(fn ($query) => $query
                ->where('ugvos_sync_items.updated_at', '>', now()->subHours(self::RESTS['new']))
                ->orWhere(fn ($query) => $query
                    ->where('ugvos_sync_items.updated_at', '>', now()->subHours(self::RESTS['older']))
                    ->where('affiliate_leads.created_at', '<', now()->subDays(self::NEW_DAYS))));
    }

    /** The next lead of the date: its phone number asked for, the admissions saved and matched, and the result noted. */
    private function lookUpLead(UgvosSyncLog $log, string $date): void
    {
        $items = $log->items()->where('status', Item::WAITING)->where('lead_date', $date)
            ->with('lead:id,phone,updated_at')->orderBy('id')->limit(1)->get();
        $phones = $items->mapWithKeys(fn (Item $item) => [$item->id => BangladeshPhone::normalize($item->lead?->phone)]);

        $log->current_lead_date = $date;
        $this->enter($log, UgvosSyncLog::FETCHING);
        $rows = $this->ask('phones', $phones->filter()->unique()->values()->all());

        $found = collect($rows)->countBy(fn (mixed $row) => $this->phone($row));
        $log->records_fetched += count($rows);
        $this->enter($log, UgvosSyncLog::PROCESSING);
        [$saved, $problems] = $this->save($log, $rows);

        $this->enter($log, UgvosSyncLog::MATCHING);
        $byPhone = $saved->groupBy(fn (array $row) => $row['record']->normalized_phone);
        $edited = $items->groupBy(fn (Item $item) => $phones[$item->id] ?? '')->map(fn ($group) => $group->max('lead.updated_at'));
        foreach ($byPhone as $phone => $group) {
            // Another application or an edited lead can change the answer for every admission with the number.
            $due = $group->contains(fn (array $row) => $row['changed'] || $row['record']->failed_at || $row['seen'] === null
                || ($edited[$phone] ?? null)?->gte($row['seen']));
            foreach ($due ? $group : [] as $row) {
                if ($error = $this->rematch($row['record'])) {
                    $problems[$phone] = $error;
                }
            }
        }

        $this->settle($items, $phones, $byPhone, $found, $problems);
        $log->refresh()->error_summary = null;
        $this->count($log);
    }

    /**
     * Every page UGVOS has for the identifiers.
     *
     * @param  'phones'|'application_ids'  $by
     * @param  list<string>  $values
     * @return list<mixed>
     */
    private function ask(string $by, array $values): array
    {
        $rows = [];
        $after = null;

        while ($values !== []) {
            $wait = self::MILLISECONDS_BETWEEN_REQUESTS - (int) ((microtime(true) - $this->lastRequest) * 1000);
            if ($wait > 0) {
                Sleep::for($wait)->milliseconds();
            }
            $this->lastRequest = microtime(true);

            $page = $this->client->lookup($by, $values, $after);
            array_push($rows, ...$page['data']);
            if (! $page['meta']['has_more']) {
                break;
            }
            if ($page['meta']['next_after'] <= (int) $after) {
                throw new UgvosApiException('UGVOS sent the same page twice.');
            }
            $after = $page['meta']['next_after'];
        }

        return $rows;
    }

    /**
     * Saves the admissions UGVOS returned. One bad record does not stop the rest.
     *
     * @param  list<mixed>  $rows
     * @return array{0: Collection<int, array{record: Record, changed: bool, seen: ?Carbon}>, 1: array<string, string>} the records, and problems by phone
     */
    private function save(UgvosSyncLog $log, array $rows): array
    {
        $rows = collect($rows)->filter(fn (mixed $row) => is_array($row));
        $known = Record::whereIn('ugvos_application_id', $rows->pluck('application_id')->filter(fn ($id) => is_scalar($id))->map(strval(...)))
            ->get()->keyBy('ugvos_application_id');
        $saved = collect();
        $problems = [];
        $counts = ['records_created' => 0, 'records_updated' => 0];

        foreach ($rows as $row) {
            $id = is_scalar($row['application_id'] ?? null) ? (string) $row['application_id'] : null;
            $phone = $this->phone($row);
            if ($problem = $this->problem($row)) {
                Log::warning('UGVOS admission could not be read', ['application_id' => $id, 'problem' => $problem]);
                $problems[$phone] = Str::limit('Application '.($id ?? 'without an ID').': '.$problem, 250);
                // Counted as read, or a linked one would be asked for without end.
                Record::where('ugvos_application_id', $id)->update(['last_synced_at' => now()]);

                continue;
            }

            try {
                $values = $this->read($row);
                $record = $known[$values['ugvos_application_id']] ?? new Record(['ugvos_application_id' => $values['ugvos_application_id']]);
                $isNew = ! $record->exists;
                $seen = $record->last_synced_at;
                // An older copy must not replace a newer one.
                $isOld = $record->source_updated_at && $values['source_updated_at']?->lt($record->source_updated_at);
                $record->fill($isOld ? [] : $values);
                $changed = $isNew || $record->isDirty();
                $record->fill(['last_synced_at' => now()])->save();
                if ($changed) {
                    $counts[$isNew ? 'records_created' : 'records_updated']++;
                }
                $saved->push(['record' => $isNew ? $record->refresh() : $record, 'changed' => $changed, 'seen' => $seen]);
            } catch (Throwable $error) {
                $this->report('UGVOS admission could not be saved', $id, $error);
                $problems[$phone] = 'Application '.$id.' could not be saved ('.class_basename($error).'). See the application log.';
                Record::where('ugvos_application_id', $id)->update(['last_synced_at' => now()]);
            }
        }
        UgvosSyncLog::whereKey($log->id)->incrementEach($counts);

        return [$saved, $problems];
    }

    /**
     * Writes what each lead came to, read back from the links and reviews the matcher left.
     *
     * @param  Collection<int, Item>  $items
     * @param  Collection<int, ?string>  $phones  by item id
     * @param  Collection<string, Collection<int, array{record: Record, changed: bool, seen: ?Carbon}>>  $byPhone
     * @param  Collection<string, int>  $found  admissions UGVOS returned, by phone
     * @param  array<string, string>  $problems  by phone
     */
    private function settle(Collection $items, Collection $phones, Collection $byPhone, Collection $found, array $problems): void
    {
        $linked = PrAdmissionMapping::whereIn('affiliate_lead_id', $items->pluck('affiliate_lead_id'))->pluck('ugvos_application_id', 'affiliate_lead_id');
        $reviews = AdmissionMatchReview::where('status', AdmissionMatchReview::PENDING)
            ->whereIn('ugvos_application_id', $byPhone->flatten(1)->map(fn (array $row) => $row['record']->ugvos_application_id))
            ->pluck('candidate_lead_ids', 'ugvos_application_id');

        DB::transaction(function () use ($items, $phones, $byPhone, $found, $problems, $linked, $reviews): void {
            foreach ($items as $item) {
                $phone = $phones[$item->id];
                $records = ($byPhone[$phone ?? ''] ?? collect())->pluck('record');
                $waiting = $records->first(fn (Record $record) => in_array($item->affiliate_lead_id, $reviews[$record->ugvos_application_id] ?? []));
                [$status, $message] = match (true) {
                    isset($linked[$item->affiliate_lead_id]) => [Record::MATCHED, 'Application '.$linked[$item->affiliate_lead_id]],
                    $phone === null => [Item::SKIPPED, 'The lead has no valid mobile number to look for.'],
                    isset($problems[$phone]) => [Item::FAILED, $problems[$phone]],
                    $waiting !== null => [$waiting->match_status, 'Application '.$waiting->ugvos_application_id.' waits for a person to decide.'],
                    $records->isEmpty() => [Record::UNMATCHED, 'No admission has this phone number yet.'],
                    default => [Record::UNMATCHED, $records->firstWhere('match_note', '!=', null)?->match_note ?? 'An admission has this phone number, but it does not match this lead.'],
                };
                $item->update(['status' => $status, 'message' => $message, 'candidates' => $found[$phone ?? ''] ?? 0]);
            }
        });
    }

    /**
     * Reads one request's worth of linked admissions again, so that payments,
     * approvals and cancellations reach their leads. Returns false when none are left.
     */
    private function refreshLinked(UgvosSyncLog $log): bool
    {
        $records = Record::whereHas('mapping', fn ($query) => $query
            ->where('attribution_status', '!=', PrAdmissionMapping::ELIGIBLE)
            ->orWhere('ugvos_admission_records.last_synced_at', '<', now()->subHours(self::RECHECK_HOURS)))
            ->whereNull('missing_at')
            ->where(fn ($query) => $query->whereNull('last_synced_at')->orWhere('last_synced_at', '<', $log->started_at))
            ->orderBy('id')->limit(self::LINKED_PER_REQUEST)->get();
        if ($records->isEmpty()) {
            return false;
        }

        $log->fill(['status' => UgvosSyncLog::MATCHING, 'stage' => UgvosSyncLog::LINKED]);
        $this->count($log);

        $rows = $this->ask('application_ids', $records->pluck('ugvos_application_id')->all());
        [$saved] = $this->save($log, $rows);
        // Also the unchanged ones: the rules or the programme may have changed.
        $saved->each(fn (array $row) => $this->rematch($row['record']));

        // UGVOS answered, and no longer has these.
        $there = collect($rows)->pluck('application_id')->map(fn ($id) => (string) $id);
        foreach ($records->whereNotIn('ugvos_application_id', $there) as $record) {
            $record->update(['missing_at' => now(), 'last_synced_at' => now()]);
            $this->rematch($record);
        }
        $log->refresh();

        return true;
    }

    private function finish(UgvosSyncLog $log): void
    {
        // A lead deleted elsewhere takes its link with it.
        Record::where('match_status', Record::MATCHED)->whereDoesntHave('mapping')->limit(200)->get()->each($this->rematch(...));

        $old = fn (int $days) => UgvosSyncLog::where('created_at', '<', now()->subDays($days))->select('id');
        Item::where('status', '!=', Item::FAILED)->whereIn('ugvos_sync_log_id', $old(self::KEEP_DAYS))->delete();
        Item::whereIn('ugvos_sync_log_id', $old(self::KEEP_FAILED_DAYS))->delete();

        $log->update(['status' => UgvosSyncLog::COMPLETED, 'completed_at' => now(), 'error_summary' => null]);
    }

    /** The ID is enough to find the record; no personal data is logged. */
    private function report(string $message, ?string $applicationId, Throwable $error): void
    {
        Log::error($message, [
            'application_id' => $applicationId,
            'error' => $error::class, 'at' => basename($error->getFile()).':'.$error->getLine(),
        ]);
    }

    /** The mobile number of a UGVOS record in its normal form, '' when it has none. */
    private function phone(mixed $row): string
    {
        $phone = is_array($row) ? ($row['phone'] ?? null) : null;

        return is_scalar($phone) ? (string) BangladeshPhone::normalize((string) $phone) : '';
    }

    /** Why a UGVOS record cannot be used, or null when it can. */
    private function problem(array $row): ?string
    {
        return validator($row, [
            'application_id' => ['required', 'string', 'max:40'],
            'application_status' => ['required', 'in:'.implode(',', Record::APPLICATION_STATUSES)],
            'payment_status' => ['nullable', 'in:paid,partial,unpaid'],
            'first_installment_paid' => ['nullable', 'boolean'],
            'submitted_at' => ['nullable', 'date'],
            'admitted_on' => ['nullable', 'date'],
            'updated_at' => ['nullable', 'date'],
        ])->errors()->first() ?: null;
    }

    /** A UGVOS record in this table's terms. */
    private function read(array $row): array
    {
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

    /** Matches one admission by the existing rules. Returns what went wrong, or null. */
    private function rematch(Record $record): ?string
    {
        try {
            DB::transaction(function () use ($record): void {
                $this->matcher->match($record);
                if ($record->failed_at) {
                    $record->update(['failed_at' => null]);
                }
            });

            return null;
        } catch (Throwable $error) {
            $this->report('UGVOS admission could not be matched', $record->ugvos_application_id, $error);
            Record::whereKey($record->id)->update(['failed_at' => now()]);

            return 'Application '.$record->ugvos_application_id.' could not be matched ('.class_basename($error).'). See the application log.';
        }
    }
}
