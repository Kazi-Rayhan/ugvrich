<?php

namespace App\Filament\Resources\AffiliateProgrammes\Pages;

use App\Filament\Resources\AffiliateProgrammes\AffiliateProgrammeResource;
use Filament\Resources\Pages\EditRecord;

class EditAffiliateProgramme extends EditRecord
{
    protected static string $resource = AffiliateProgrammeResource::class;

    protected function getHeaderActions(): array
    {
        return array_map(
            fn ($action) => $action->record(fn () => $this->getRecord())->after(fn () => $this->refreshFormData(['status', 'review_note'])),
            AffiliateProgrammeResource::reviewActions(),
        );
    }

    /**
     * The launch programmes' pictures ship in public/media rather than on the
     * upload disk, so the upload field cannot show them. Keep one until a new
     * picture is uploaded.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $current = (string) $this->record->thumbnail;
        if (blank($data['thumbnail'] ?? null) && str_starts_with($current, 'media/')) {
            $data['thumbnail'] = $current;
        }

        return $data;
    }
}
