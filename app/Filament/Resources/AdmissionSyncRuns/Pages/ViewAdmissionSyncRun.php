<?php

namespace App\Filament\Resources\AdmissionSyncRuns\Pages;

use App\Filament\Resources\AdmissionIntegration\Widgets\SyncProgress;
use App\Filament\Resources\AdmissionSyncRuns\AdmissionSyncRunResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Livewire\Attributes\On;

/** One run: its progress or summary, and the result of each admission in it. */
class ViewAdmissionSyncRun extends ViewRecord
{
    protected static string $resource = AdmissionSyncRunResource::class;

    public function getTitle(): string
    {
        return 'Synchronization '.$this->getRecord()->reference();
    }

    #[On('admissions-synced')]
    public function synced(): void
    {
        $this->getRecord()->refresh();
    }

    /** The progress panel above the results says everything there is about the run. */
    public function infolist(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    protected function getHeaderActions(): array
    {
        return [AdmissionSyncRunResource::retryAction()
            ->after(fn () => $this->redirect(AdmissionSyncRunResource::getUrl('view', ['record' => $this->getRecord()])))];
    }

    protected function getHeaderWidgets(): array
    {
        return [SyncProgress::class];
    }
}
