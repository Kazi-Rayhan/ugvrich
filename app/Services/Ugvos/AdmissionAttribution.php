<?php

namespace App\Services\Ugvos;

use App\Models\AdmissionMatchEvent as Event;
use App\Models\AdmissionMatchReview as Review;
use App\Models\AffiliateLead;
use App\Models\PrAdmissionMapping as Mapping;
use App\Models\UgvosAdmissionRecord as Record;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Links admissions to PR leads and follows them until the lead can be
 * rewarded. The reward itself stays where it was: someone marks the lead
 * verified under PR leads. Nothing here adds money to a wallet.
 */
class AdmissionAttribution
{
    public const TOO_LATE = 'This lead was not registered at least '.AffiliateLead::HOURS_BEFORE_APPLICATION.' hours before the application, so it cannot be credited.';

    /** Returns false when either side has been linked meanwhile. */
    public function linkAutomatically(Record $record, AffiliateLead $lead): bool
    {
        try {
            $this->link($record, $lead, null, null);

            return true;
        } catch (DomainException) {
            return false;
        }
    }

    /** @throws DomainException */
    public function confirm(Record $record, AffiliateLead $lead, User $user, string $remarks): Mapping
    {
        $this->authorize($user);

        return $this->link($record, $lead, $user, $remarks);
    }

    /**
     * A person agrees with a link the rules made. The PR and the lead stay as they are.
     *
     * @throws DomainException
     */
    public function verify(Record $record, User $user, string $remarks): void
    {
        $this->authorize($user);

        DB::transaction(function () use ($record, $user, $remarks): void {
            $record = Record::lockForUpdate()->findOrFail($record->id);
            $mapping = Mapping::with('lead')->where('ugvos_application_id', $record->ugvos_application_id)->lockForUpdate()->first()
                ?? throw new DomainException('This admission is not linked.');
            if ($mapping->verification_status === Mapping::VERIFIED) {
                throw new DomainException('This match has already been confirmed.');
            }
            if ($record->isStopped()) {
                throw new DomainException('This application was rejected, cancelled or removed in UGVOS.');
            }
            if (AdmissionMatcher::timing($record, $mapping->lead) === 'late') {
                throw new DomainException(self::TOO_LATE);
            }

            $mapping->update(['verification_status' => Mapping::VERIFIED, 'verified_by' => $user->id, 'verified_at' => now()]);
            Event::record($record->ugvos_application_id, 'linked_manually', $mapping->affiliate_lead_id, $user, $remarks);
        });
    }

    /** Takes one lead off the list for this admission, for good. */
    public function reject(Record $record, AffiliateLead $lead, User $user, string $remarks): void
    {
        $this->authorize($user);

        DB::transaction(function () use ($record, $lead, $user, $remarks): void {
            Record::lockForUpdate()->findOrFail($record->id);
            if ($record->mapping()->exists()) {
                throw new DomainException('This admission is already linked. Remove the link instead.');
            }
            $this->exclude($record, $lead, $user, $remarks);
            Event::record($record->ugvos_application_id, 'candidate_rejected', $lead->id, $user, $remarks);
        });
    }

    /** Undoes a wrong link, unless the lead's reward has been decided. */
    public function unlink(Record $record, User $user, string $remarks): void
    {
        $this->authorize($user);

        DB::transaction(function () use ($record, $user, $remarks): void {
            Record::lockForUpdate()->findOrFail($record->id);
            $mapping = Mapping::where('ugvos_application_id', $record->ugvos_application_id)->lockForUpdate()->first()
                ?? throw new DomainException('This admission is not linked.');
            $lead = AffiliateLead::lockForUpdate()->findOrFail($mapping->affiliate_lead_id);
            if (in_array($lead->status, [AffiliateLead::CONFIRMED, AffiliateLead::PAID], true)) {
                throw new DomainException('This lead has been verified for its reward. Cancel the admission under PR leads first.');
            }

            $this->takeBackAdmission($lead);
            $mapping->delete();
            $this->exclude($record, $lead, $user, $remarks);
            $record->update(['match_status' => Record::UNMATCHED, 'match_note' => null]);
            Event::record($record->ugvos_application_id, 'unlinked', $lead->id, $user, $remarks);
        });
    }

    public function remark(Record $record, User $user, string $remarks): void
    {
        $this->authorize($user);
        Event::record($record->ugvos_application_id, 'remark', $record->mapping()->value('affiliate_lead_id'), $user, $remarks);
    }

    /** Brings a link up to date with its admission: the student ID, and whether the lead is ready to verify. */
    public function refresh(Mapping $mapping, Record $record): void
    {
        DB::transaction(function () use ($mapping, $record): void {
            $mapping = Mapping::lockForUpdate()->find($mapping->id);
            if (! $mapping) {
                return;
            }
            $lead = AffiliateLead::with('programmeRecord')->lockForUpdate()->findOrFail($mapping->affiliate_lead_id);

            if (filled($record->ugvos_student_id) && $mapping->ugvos_student_id !== $record->ugvos_student_id) {
                $mapping->ugvos_student_id = $record->ugvos_student_id;
                Event::record($record->ugvos_application_id, 'student_id', $lead->id, remarks: $record->ugvos_student_id);
            }

            $before = $mapping->attribution_status;
            $mapping->attribution_status = match (true) {
                $record->isStopped(), $before !== Mapping::ATTRIBUTED && $record->application_status === 'pending' => Mapping::ATTENTION,
                $this->missingConditions($record, $lead) === [] => Mapping::ELIGIBLE,
                // A reward already given is not looked at again.
                $before === Mapping::ELIGIBLE && in_array($lead->status, [AffiliateLead::CONFIRMED, AffiliateLead::PAID], true) => Mapping::ELIGIBLE,
                default => Mapping::ATTRIBUTED,
            };
            $mapping->save();

            if ($mapping->attribution_status === Mapping::ELIGIBLE && in_array($lead->status, [AffiliateLead::PENDING, AffiliateLead::REVIEW], true)) {
                // The step the Admission Office takes by hand under Admission matching.
                $lead->update([
                    'status' => AffiliateLead::ADMITTED,
                    'confirmed_on' => $record->admitted_on->toDateString(),
                    'admitted_at' => now(),
                    'admitted_by' => null,
                ]);
            }
            if ($mapping->attribution_status !== Mapping::ELIGIBLE) {
                $this->takeBackAdmission($lead);
            }

            $event = $mapping->attribution_status === $before ? null : match ($mapping->attribution_status) {
                Mapping::ELIGIBLE => 'eligible',
                Mapping::ATTENTION => 'reversed',
                default => $before === Mapping::ELIGIBLE ? 'not_eligible' : null,
            };
            if ($event) {
                Event::record($record->ugvos_application_id, $event, $lead->id);
            }
        });
    }

    /**
     * Works the saved statuses out again from what RICH already knows, so the
     * pages do not have to wait for a synchronization after the rules or a
     * programme have changed. Asks UGVOS nothing and pays nothing.
     */
    public function catchUp(): void
    {
        Mapping::with(['record', 'lead.programmeRecord'])
            ->whereHas('lead', fn ($lead) => $lead->whereIn('status', AffiliateLead::OPEN))
            ->eachById(function (Mapping $mapping): void {
                $eligible = $mapping->record && $this->missingConditions($mapping->record, $mapping->lead) === [];
                if ($mapping->record && $eligible !== ($mapping->attribution_status === Mapping::ELIGIBLE)) {
                    $this->refresh($mapping, $mapping->record);
                }
            });
    }

    /**
     * Notes in the audit log that a lead's reward went to the wallet. Call it in the transaction that pays.
     *
     * @param  ?string  $force  why a person verified it although a condition was missing
     */
    public function rewarded(AffiliateLead $lead, User $user, ?string $force = null): void
    {
        $amount = 'BDT '.number_format($lead->reward_minor / 100, 2);
        if ($force !== null) {
            // A lead that is not matched has no application; its own page shows the entry.
            Event::record((string) Mapping::where('affiliate_lead_id', $lead->id)->value('ugvos_application_id'), 'forced', $lead->id, $user,
                $amount.'. '.$force.' (Missing: '.implode(' ', $this->rewardProblems($lead)).')');

            return;
        }
        if ($application = Mapping::where('affiliate_lead_id', $lead->id)->value('ugvos_application_id')) {
            Event::record($application, 'rewarded', $lead->id, $user, $amount);
        }
    }

    /**
     * Why a lead's reward cannot be given yet; empty when it can. Every way of
     * paying a reward asks this; only "Mark verified" lets a person overrule it. Leads of programmes that are not in UGVOS have
     * nothing to check here.
     *
     * @return list<string>
     */
    public function rewardProblems(AffiliateLead $lead): array
    {
        if (! $lead->isFromUgvos()) {
            return [];
        }
        $record = Mapping::with('record')->where('affiliate_lead_id', $lead->id)->first()?->record;

        return $record ? $this->missingConditions($record, $lead)
            : ['The lead is not matched with an admission in UGVOS. Match it under Admission Integration first.'];
    }

    /**
     * What a linked lead still waits for, in words. Eligible when empty.
     *
     * @return list<string>
     */
    public function missingConditions(Record $record, AffiliateLead $lead): array
    {
        return array_values(array_filter(array_column(array_filter(
            $this->conditions($record, $lead), fn (array $condition) => $condition['met'] !== true), 'missing')));
    }

    /**
     * Everything needed before the lead can be verified, and what UGVOS says
     * now. Payments are not among it. "met" is null while it cannot be told.
     *
     * @return list<array{need: string, now: string, met: ?bool, missing: ?string}>
     */
    public function conditions(Record $record, AffiliateLead $lead): array
    {
        $day = $record->admitted_on?->toDateString();
        $ends = $lead->programmeRecord?->ends_on;
        $timing = AdmissionMatcher::timing($record, $lead);
        $applied = $record->submitted_at?->format($record->submitted_at->isStartOfDay() ? 'j M Y' : 'j M Y, g:i a') ?? 'not known';
        $condition = fn (string $need, string $now, ?bool $met, ?string $missing) => compact('need', 'now', 'met', 'missing');

        return array_values(array_filter([
            $condition('Admission approved', $record->missing_at ? 'No longer in UGVOS' : ucfirst($record->application_status),
                ! $record->isStopped() && in_array($record->application_status, config('ugvos.eligibility.application_status'), true),
                'The admission is not approved in UGVOS.'),
            $condition('Admission date', $record->admitted_on?->format('j M Y') ?? 'Not set yet',
                $day !== null && $day <= now()->addDay()->toDateString(), 'UGVOS has no valid admission date yet.'),
            $condition('Lead registered at least '.AffiliateLead::HOURS_BEFORE_APPLICATION.' hours before the application',
                'Registered '.$lead->created_at->format('j M Y, g:i a').'; applied '.$applied,
                $timing === 'unknown' ? null : $timing === 'before',
                $timing === 'unknown' ? 'UGVOS has no application date, so the '.AffiliateLead::HOURS_BEFORE_APPLICATION.' hours cannot be checked.' : 'The lead was not registered at least '.AffiliateLead::HOURS_BEFORE_APPLICATION.' hours before the application.'),
            $ends ? $condition('Admission before the programme ends', 'Ends on '.$ends->format('j M Y'),
                $day === null ? null : $day <= $ends->toDateString(), $day === null ? null : 'The admission is after the programme ended.') : null,
        ]));
    }

    private function link(Record $record, AffiliateLead $lead, ?User $user, ?string $remarks): Mapping
    {
        return DB::transaction(function () use ($record, $lead, $user, $remarks): Mapping {
            $record = Record::lockForUpdate()->findOrFail($record->id);
            $lead = AffiliateLead::lockForUpdate()->findOrFail($lead->id);

            if (Mapping::where('ugvos_application_id', $record->ugvos_application_id)->exists()) {
                throw new DomainException('This admission is already credited to a PR.');
            }
            if (Mapping::where('affiliate_lead_id', $lead->id)->exists()) {
                throw new DomainException('This lead is already linked to another admission.');
            }
            if ($record->isStopped()) {
                throw new DomainException('This application was rejected, cancelled or removed in UGVOS.');
            }
            if (! in_array($lead->programme, config('ugvos.programmes'), true)
                || in_array($lead->status, [AffiliateLead::NOT_CONFIRMED, AffiliateLead::CANCELLED], true)) {
                throw new DomainException('This lead cannot be linked: it is closed or belongs to another programme.');
            }
            if (AdmissionMatcher::timing($record, $lead) === 'late') {
                throw new DomainException(self::TOO_LATE);
            }

            $mapping = Mapping::create([
                'affiliate_lead_id' => $lead->id,
                'ugvos_application_id' => $record->ugvos_application_id,
                'ugvos_student_id' => $record->ugvos_student_id,
                'match_method' => $user ? Mapping::MANUAL : Mapping::EXACT,
                'match_confidence' => $user ? 'manual' : 'high',
                'verification_status' => $user ? Mapping::VERIFIED : Mapping::AUTOMATIC,
                'attribution_status' => Mapping::ATTRIBUTED,
                'verified_by' => $user?->id,
                'verified_at' => $user ? now() : null,
            ]);
            $record->update(['match_status' => Record::MATCHED, 'match_note' => null]);
            Review::where('ugvos_application_id', $record->ugvos_application_id)->update([
                'status' => Review::RESOLVED, 'reviewed_by' => $user?->id, 'reviewed_at' => now(), 'remarks' => $remarks,
            ]);
            Event::record($record->ugvos_application_id, $user ? 'linked_manually' : 'linked_automatically', $lead->id, $user, $remarks);
            $this->refresh($mapping, $record);

            return $mapping;
        });
    }

    /** Only undoes a confirmation this integration made; the Admission Office's own stands. */
    private function takeBackAdmission(AffiliateLead $lead): void
    {
        if ($lead->status === AffiliateLead::ADMITTED && $lead->admitted_by === null) {
            $lead->update(['status' => AffiliateLead::PENDING, 'confirmed_on' => null, 'admitted_at' => null]);
        }
    }

    private function exclude(Record $record, AffiliateLead $lead, User $user, string $remarks): void
    {
        $review = Review::firstOrNew(['ugvos_application_id' => $record->ugvos_application_id], ['review_reason' => 'unlinked']);
        $left = array_values(array_diff($review->candidate_lead_ids ?? [], [$lead->id]));
        $review->fill([
            'status' => $left === [] ? Review::CLOSED : Review::PENDING,
            'candidate_lead_ids' => $left,
            'rejected_lead_ids' => array_values(array_unique([...($review->rejected_lead_ids ?? []), $lead->id])),
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'remarks' => $remarks,
        ])->save();
    }

    private function authorize(User $user): void
    {
        abort_unless($user->allowedTo('update', Record::class), 403);
    }
}
