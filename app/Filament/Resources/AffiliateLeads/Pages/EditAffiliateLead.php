<?php

namespace App\Filament\Resources\AffiliateLeads\Pages;

use App\Filament\Resources\AffiliateLeads\AffiliateLeadResource;
use App\Models\AffiliateLead;
use App\Services\Ugvos\AdmissionAttribution;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditAffiliateLead extends EditRecord
{
    protected static string $resource = AffiliateLeadResource::class;

    protected function getHeaderActions(): array
    {
        return array_map(fn ($action) => $action->record(fn () => $this->getRecord()), AffiliateLeadResource::stageActions());
    }

    /** Setting the status here gives the reward too, so it asks the same as "Mark verified". */
    protected function beforeSave(): void
    {
        $lead = $this->getRecord()->fresh();
        $rewards = in_array($this->data['status'] ?? null, [AffiliateLead::CONFIRMED, AffiliateLead::PAID], true);

        if ($rewards && $lead->status !== AffiliateLead::PAID && $problems = app(AdmissionAttribution::class)->rewardProblems($lead)) {
            throw ValidationException::withMessages(['data.status' => implode(' ', $problems)]);
        }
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
