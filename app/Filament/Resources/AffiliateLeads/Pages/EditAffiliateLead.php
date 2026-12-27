<?php

namespace App\Filament\Resources\AffiliateLeads\Pages;

use App\Filament\Resources\AffiliateLeads\AffiliateLeadResource;
use App\Models\AffiliateLead;
use App\Services\Ugvos\AdmissionAttribution;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditAffiliateLead extends EditRecord
{
    protected static string $resource = AffiliateLeadResource::class;

    protected function getHeaderActions(): array
    {
        return array_map(fn ($action) => $action->record(fn () => $this->getRecord()), AffiliateLeadResource::stageActions());
    }

    /** Setting the status here sends the reward too, so it asks and does the same as "Confirm to verify", all or nothing. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $lead = AffiliateLead::with('affiliate')->lockForUpdate()->findOrFail($record->getKey());
            $refuse = fn (string $why) => throw ValidationException::withMessages(['data.status' => $why]);
            $new = $data['status'] ?? $lead->status;
            $pays = $new === AffiliateLead::PAID && $lead->status !== AffiliateLead::PAID;

            if ($lead->status === AffiliateLead::PAID && ! in_array($new, [AffiliateLead::PAID, AffiliateLead::CANCELLED], true)) {
                $refuse('The reward has been sent. It can only be cancelled.');
            }
            if ($pays && ! $lead->affiliate->isVerified()) {
                $refuse('Verify the PR first, under PR partners.');
            }
            if (($pays || ($new === AffiliateLead::CONFIRMED && $lead->status !== $new)) && $problems = app(AdmissionAttribution::class)->rewardProblems($lead)) {
                $refuse(implode(' ', $problems));
            }

            $record = parent::handleRecordUpdate($record, $data + ($pays ? ['verified_by' => auth()->id()] : []));
            if ($pays) {
                app(AdmissionAttribution::class)->rewarded($record, auth()->user());
            }

            return $record;
        });
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // A reason only belongs to a lead that was turned down or cancelled.
        if (! in_array($data['status'] ?? null, [AffiliateLead::NOT_CONFIRMED, AffiliateLead::CANCELLED], true)) {
            $data['reason'] = null;
        }
        // And a confirmation date to one that got that far.
        if (! in_array($data['status'] ?? null, AffiliateLead::DATED, true)) {
            $data['confirmed_on'] = null;
        }
        if (($data['status'] ?? null) === AffiliateLead::CANCELLED) {
            $data['cancelled_at'] = $this->getRecord()->cancelled_at ?? now();
        }

        return $data;
    }
}
