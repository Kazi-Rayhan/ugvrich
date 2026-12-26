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
    public const TOO_LATE = 'This lead was not registered at least 24 hours before the application, so it cannot be credited.';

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
                // Once eligible, a later fee on the ledger does not undo it.
                $before === Mapping::ELIGIBLE => Mapping::ELIGIBLE,
                default => Mapping::ATTRIBUTED,
            };
            $mapping->save();

            if ($mapping->attribution_status === Mapping::ELIGIBLE && in_array($lead->status, [AffiliateLead::PENDING, AffiliateLead::REVIEW], true)
                && $this->missingConditions($record, $lead) === []) {
                // The step the Admission Office takes by hand under Admission matching.
                $lead->update([
                    'status' => AffiliateLead::ADMITTED,
                    'confirmed_on' => $record->admitted_on->toDateString(),
                    'admitted_at' => now(),
                    'admitted_by' => null,
                ]);
            }
            if ($mapping->attribution_status === Mapping::ATTENTION) {
                $this->takeBackAdmission($lead);
            }

            if ($mapping->attribution_status !== $before && $mapping->attribution_status !== Mapping::ATTRIBUTED) {
                Event::record($record->ugvos_application_id, $mapping->attribution_status === Mapping::ELIGIBLE ? 'eligible' : 'reversed', $lead->id);
            }
        });
    }

    /**
     * What a linked lead still waits for, in words.
     *
     * @return list<string>
     */
    public function missingConditions(Record $record, AffiliateLead $lead): array
    {
        $rules = config('ugvos.eligibility');
        $day = $record->admitted_on?->toDateString();
        $ends = $lead->programmeRecord?->ends_on?->toDateString();

        return array_keys(array_filter([
            'The admission is not approved in UGVOS.' => ! in_array($record->application_status, $rules['application_status'], true),
            'The admission fee is not fully paid.' => ! in_array($record->payment_status, $rules['payment_status'], true),
            'Nothing has been paid towards the first instalment.' => $rules['first_installment'] && ! $record->first_installment_paid,
            'UGVOS has no admission date yet.' => $day === null || $day > now()->addDay()->toDateString(),
            'The lead was not registered at least '.AffiliateLead::DAYS_BEFORE_ADMISSION.' day before the admission.' => $day !== null && $day < $lead->earliestAdmissionOn()->toDateString(),
            'The admission is after the programme ended.' => $day !== null && $ends !== null && $day > $ends,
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
