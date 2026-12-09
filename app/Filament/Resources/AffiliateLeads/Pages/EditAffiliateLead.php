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

        return $data;
    }
}
