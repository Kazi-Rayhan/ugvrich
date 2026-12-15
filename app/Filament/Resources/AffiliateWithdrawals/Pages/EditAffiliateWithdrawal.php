<?php

namespace App\Filament\Resources\AffiliateWithdrawals\Pages;

use App\Filament\Resources\AffiliateWithdrawals\AffiliateWithdrawalResource;
use App\Models\AffiliateWithdrawal;
use Filament\Resources\Pages\EditRecord;

class EditAffiliateWithdrawal extends EditRecord
{
    protected static string $resource = AffiliateWithdrawalResource::class;

    protected function getHeaderActions(): array
    {
        return [AffiliateWithdrawalResource::certifyAction()->record(fn () => $this->getRecord())];
    }

    /** Remember who paid it, for the records (proposal 6.4). */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['status'] ?? null) === AffiliateWithdrawal::PAID && $this->getRecord()->status !== AffiliateWithdrawal::PAID) {
            $data['paid_by'] = auth()->id();
        }

        return $data;
    }
}
