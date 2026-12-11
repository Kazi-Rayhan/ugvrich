<?php

namespace App\Filament\Resources\AffiliateLeads\Pages;

use App\Filament\Resources\AffiliateLeads\AffiliateLeadResource;
use App\Models\AffiliateLead;
use Filament\Resources\Pages\EditRecord;

class EditAffiliateLead extends EditRecord
{
    protected static string $resource = AffiliateLeadResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // A reason only belongs to a lead that was turned down.
        if (($data['status'] ?? null) !== AffiliateLead::NOT_CONFIRMED) {
            $data['reason'] = null;
        }
        // So does a confirmation date to a confirmed or paid one.
        if (! in_array($data['status'] ?? null, [AffiliateLead::CONFIRMED, AffiliateLead::PAID], true)) {
            $data['confirmed_on'] = null;
        }

        return $data;
    }
}
