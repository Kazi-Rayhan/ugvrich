<?php

namespace App\Filament\Resources\AffiliateProgrammes\Pages;

use App\Filament\Resources\AffiliateProgrammes\AffiliateProgrammeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAffiliateProgrammes extends ListRecords
{
    protected static string $resource = AffiliateProgrammeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
