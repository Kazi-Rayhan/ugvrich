<?php

namespace App\Filament\Resources\AdmissionSyncRuns\Pages;

use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Filament\Resources\AdmissionIntegration\Widgets\SyncProgress;
use App\Filament\Resources\AdmissionSyncRuns\AdmissionSyncRunResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Livewire\Attributes\On;

class ListAdmissionSyncRuns extends ListRecords
{
    protected static string $resource = AdmissionSyncRunResource::class;

    #[On('admissions-synced')]
    public function synced(): void {}

    /** The latest run, above the list of all. */
    protected function getHeaderWidgets(): array
    {
        return [SyncProgress::class];
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('admissions')->label('Admission Integration')->color('gray')->url(AdmissionIntegrationResource::getUrl())];
    }
}
