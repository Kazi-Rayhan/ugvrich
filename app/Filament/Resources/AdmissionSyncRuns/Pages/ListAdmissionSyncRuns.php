<?php

namespace App\Filament\Resources\AdmissionSyncRuns\Pages;

use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Filament\Resources\AdmissionSyncRuns\AdmissionSyncRunResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListAdmissionSyncRuns extends ListRecords
{
    protected static string $resource = AdmissionSyncRunResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('admissions')->label('Admission Integration')->color('gray')->url(AdmissionIntegrationResource::getUrl())];
    }
}
