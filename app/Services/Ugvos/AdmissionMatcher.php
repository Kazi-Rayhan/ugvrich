<?php

namespace App\Services\Ugvos;

use App\Models\AdmissionMatchReview;
use App\Models\AffiliateLead;
use App\Models\PrAdmissionMapping;
use App\Models\UgvosAdmissionRecord as Record;
use App\Support\BangladeshPhone;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Decides which PR lead an admission came from (rules in config/ugvos.php).
 *
 * An admission is linked by itself only when one lead, and no other, has the
 * same phone, full name and father's name and was registered at least 12 hours
 * before the application (AffiliateLead::HOURS_BEFORE_APPLICATION). Everything less certain goes to a person; an existing link is
 * never changed here.
 */
class AdmissionMatcher
{
    /** Leads of the matched programmes, by phone and by name, kept for one run. */
    private ?array $leads = null;

    public function __construct(private AdmissionAttribution $attribution) {}

    /** Read the leads again, after they may have changed. */
    public function forgetLeads(): void
    {
        $this->leads = null;
    }

    /**
     * Matches one admission and returns its match status. With $automatic off,
     * even a certain match waits for a person: someone is deciding right now.
     */
    public function match(Record $record, bool $automatic = true): string
    {
        if ($mapping = $record->mapping()->first()) {
            $this->attribution->refresh($mapping, $record);
            $this->settle($record, Record::MATCHED);

            return Record::MATCHED;
        }

        $decision = $this->decide($record, $automatic);
        if ($decision['status'] === Record::UNMATCHED) {
            return $this->settle($record, Record::UNMATCHED, $decision['reason']);
        }
        if ($decision['status'] !== Record::MATCHED) {
            return $this->askForReview($record, $decision['status'], $decision['reason'], $decision['candidates']);
        }

        // Checked again under a lock; if someone linked either side meanwhile, a person decides.
        if (! $this->attribution->linkAutomatically($record, $decision['candidates']->first()['lead'])) {
            return $this->askForReview($record, Record::CONFLICT, 'lead_taken', $decision['candidates']);
        }

        return Record::MATCHED;
    }

    /**
     * What the rules say about an admission that is not linked. Changes nothing.
     *
     * @return array{status: string, reason: ?string, candidates: Collection}
     */
    public function decide(Record $record, bool $automatic = true): array
    {
        $answer = fn (string $status, ?string $reason, ?Collection $candidates = null) => ['status' => $status, 'reason' => $reason, 'candidates' => $candidates ?? collect()];

        if ($record->isStopped()) {
            return $answer(Record::UNMATCHED, 'The application was rejected, cancelled or removed.');
        }

        $all = $this->candidates($record);
        // A lead registered after the application, or hardly before it, did not bring the applicant.
        $candidates = $all->where('timing', '!=', 'late')->values();

        if ($candidates->isEmpty()) {
            return $answer(Record::UNMATCHED, $all->isEmpty() ? null : 'A PR lead matches, but it was not registered at least '.AffiliateLead::HOURS_BEFORE_APPLICATION.' hours before the application.');
        }

        // A name and programme alone say little once a better match is there.
        if ($candidates->contains(fn (array $c) => $c['rule'] !== 'name_and_program')) {
            $candidates = $candidates->where('rule', '!=', 'name_and_program')->values();
        }

        $best = $candidates->first();
        $conflict = match (true) {
            $candidates->count() > 1 => 'several_leads',
            $best['taken'] => 'lead_taken',
            $this->hasTwin($record) => 'duplicate_application',
            default => null,
        };
        if ($conflict) {
            return $answer(Record::CONFLICT, $conflict, $candidates);
        }

        $reason = match (true) {
            $best['timing'] === 'unknown' => 'no_submission_date',
            $best['confidence'] !== 'high' => $best['confidence'] === 'medium' ? 'medium' : 'low',
            // Never on less than an exact phone and full name, whatever the rules say.
            $best['compared']['phone'] !== 'exact' || $best['compared']['name'] !== 'exact' => 'low',
            $best['lead']->affiliate->isBlocked() => 'pr_blocked',
            // Once a person has rejected a lead here, a person chooses the next one too.
            ! $automatic || filled($record->review()->first()?->rejected_lead_ids) => 'after_rejection',
            default => null,
        };

        return $answer($reason ? Record::PENDING : Record::MATCHED, $reason, $candidates);
    }

    /**
     * A matcher that supposes other registration times, for a dry run: use only
     * its decide(). The leads are changed in memory and must not be saved.
     *
     * @param  callable(AffiliateLead): void  $change
     */
    public function supposing(callable $change): self
    {
        $matcher = new self($this->attribution);
        $matcher->leads = $matcher->loadLeads();
        collect($matcher->leads)->flatten(2)->unique(fn (AffiliateLead $lead) => spl_object_id($lead))->each($change);

        return $matcher;
    }

    /**
     * The leads that satisfy a rule for this admission, best first.
     *
     * @return Collection<int, array{lead: AffiliateLead, rule: string, confidence: string, compared: array<string, string>, timing: string, taken: bool}>
     */
    public function candidates(Record $record): Collection
    {
        $leads = $this->leads ??= $this->loadLeads();
        $rejected = $record->review()->first()?->rejected_lead_ids ?? [];

        $found = collect($record->normalized_phone ? ($leads['phone'][$record->normalized_phone] ?? []) : [])
            ->merge(($name = self::name($record->applicant_name)) === '' ? [] : ($leads['name'][$name] ?? []))
            ->unique('id')
            ->reject(fn (AffiliateLead $lead) => in_array($lead->id, $rejected))
            ->map(function (AffiliateLead $lead) use ($record): ?array {
                $compared = $this->compare($record, $lead);
                $rule = $this->ruleFor($compared);

                return $rule === null ? null : [
                    'lead' => $lead,
                    'rule' => $rule,
                    'confidence' => config("ugvos.matching.rules.{$rule}.confidence"),
                    'compared' => $compared,
                    'timing' => self::timing($record, $lead),
                ];
            })->filter()->values();

        $taken = PrAdmissionMapping::whereIn('affiliate_lead_id', $found->pluck('lead.id'))
            ->where('ugvos_application_id', '!=', $record->ugvos_application_id)->pluck('affiliate_lead_id')->all();
        $order = array_flip(array_keys(config('ugvos.matching.rules')));

        return $found->map(fn (array $c) => $c + ['taken' => in_array($c['lead']->id, $taken)])
            ->sortBy(fn (array $c) => $order[$c['rule']])->values();
    }

    /** Whether the lead was registered long enough before the application: "before", "late" or "unknown". */
    public static function timing(Record $record, AffiliateLead $lead): string
    {
        return match (true) {
            $record->submitted_at === null || $lead->created_at === null => 'unknown',
            $lead->isInTimeFor($record->submitted_at) => 'before',
            default => 'late',
        };
    }

    /** @return array{phone: string, name: string, father: string, program: string} */
    public function compare(Record $record, AffiliateLead $lead): array
    {
        $phone = BangladeshPhone::normalize($lead->phone);
        $programs = array_map(self::name(...), [$record->program, $lead->interest]);

        return [
            'phone' => match (true) {
                $phone === null || $record->normalized_phone === null => 'missing',
                default => $phone === $record->normalized_phone ? 'exact' : 'different',
            },
            'name' => $this->compareNames($record->applicant_name, $lead->name),
            'father' => $this->compareNames($record->father_name, self::fatherName($lead)),
            'program' => match (true) {
                in_array('', $programs, true) => 'missing',
                default => self::alike(...$programs) >= 85 ? 'same' : 'different',
            },
        ];
    }

    /** The father's name a PR gave, if the programme's lead form asks for it. */
    public static function fatherName(AffiliateLead $lead): ?string
    {
        $labels = array_map(self::name(...), config('ugvos.matching.father_name_labels'));

        foreach ($lead->answers ?? [] as $answer) {
            if (is_string($answer['value'] ?? null) && array_intersect($labels, [self::name($answer['label'] ?? null), self::name($answer['label_bn'] ?? null)])) {
                return $answer['value'];
            }
        }

        return null;
    }

    private function compareNames(?string $one, ?string $other): string
    {
        [$one, $other] = [self::name($one), self::name($other)];

        return match (true) {
            $one === '' || $other === '' => 'missing',
            $one === $other => 'exact',
            self::alike($one, $other) >= config('ugvos.matching.near_name_percent') => 'near',
            default => 'different',
        };
    }

    /** Lower case, "&" as "and", no punctuation or extra spaces; "Md." and "Mohammad" stay different words. */
    private static function name(?string $text): string
    {
        $text = str_replace(['&', "'", '’'], [' and ', '', ''], Str::lower((string) $text));

        return trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $text) ?? '');
    }

    private static function alike(string $one, string $other): float
    {
        similar_text(str_replace(' ', '', $one), str_replace(' ', '', $other), $percent);

        return $percent;
    }

    private function ruleFor(array $compared): ?string
    {
        foreach (config('ugvos.matching.rules') as $name => $rule) {
            foreach ($compared as $field => $result) {
                if (isset($rule[$field]) && ! in_array($result, $rule[$field], true)) {
                    continue 2;
                }
            }

            return $name;
        }

        return null;
    }

    /** @return array{phone: array<string, list<AffiliateLead>>, name: array<string, list<AffiliateLead>>} */
    private function loadLeads(): array
    {
        $leads = ['phone' => [], 'name' => []];

        AffiliateLead::with('affiliate')
            ->whereIn('programme', config('ugvos.programmes'))
            ->whereNotIn('status', [AffiliateLead::NOT_CONFIRMED, AffiliateLead::CANCELLED])
            ->orderBy('id')
            ->each(function (AffiliateLead $lead) use (&$leads): void {
                if ($phone = BangladeshPhone::normalize($lead->phone)) {
                    $leads['phone'][$phone][] = $lead;
                }
                if (($name = self::name($lead->name)) !== '') {
                    $leads['name'][$name][] = $lead;
                }
            });

        return $leads;
    }

    /** Whether another live application has the same phone and name. */
    private function hasTwin(Record $record): bool
    {
        return $record->normalized_phone !== null && Record::where('normalized_phone', $record->normalized_phone)
            ->whereKeyNot($record->id)->get()
            ->contains(fn (Record $other) => ! $other->isStopped() && self::name($other->applicant_name) === self::name($record->applicant_name));
    }

    private function askForReview(Record $record, string $status, string $reason, Collection $candidates): string
    {
        AdmissionMatchReview::updateOrCreate(['ugvos_application_id' => $record->ugvos_application_id], [
            'status' => AdmissionMatchReview::PENDING,
            'review_reason' => $reason,
            'candidate_lead_ids' => $candidates->pluck('lead.id')->all(),
        ]);
        $record->update(['match_status' => $status, 'match_note' => null]);

        return $status;
    }

    private function settle(Record $record, string $status, ?string $note = null): string
    {
        $record->update(['match_status' => $status, 'match_note' => $note]);
        $record->review()->where('status', AdmissionMatchReview::PENDING)
            ->update(['status' => $status === Record::MATCHED ? AdmissionMatchReview::RESOLVED : AdmissionMatchReview::CLOSED]);

        return $status;
    }
}
