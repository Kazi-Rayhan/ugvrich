<?php

namespace App\Filament\Resources\AdmissionSyncRuns\Pages;

use App\Filament\Resources\AdmissionIntegration\Widgets\SyncProgress;
use App\Filament\Resources\AdmissionSyncRuns\AdmissionSyncRunResource;
use App\Models\UgvosSyncLog;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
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

    /** The progress panel above has the figures; this says who and when. */
    public function infolist(Schema $schema): Schema
    {
        $time = fn (string $name, string $label) => TextEntry::make($name)->label($label)->dateTime('j M Y, g:i:s a', 'Asia/Dhaka')->placeholder('Not yet');

        return $schema->components([
            Section::make('Run information')->columns(['default' => 2, 'lg' => 5])->columnSpanFull()->schema([
                TextEntry::make('sync_type')->label('Type')->formatStateUsing(fn (string $state) => ucfirst($state)),
                TextEntry::make('user.name')->label('Started by')->placeholder('The schedule'),
                $time('started_at', 'Started'),
                $time('completed_at', 'Finished'),
                TextEntry::make('time_taken')->label('Time taken')->state(fn (UgvosSyncLog $record) => $record->duration())->placeholder('—'),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            AdmissionSyncRunResource::retryAction(),
            Action::make('history')->label('Sync history')->icon(Heroicon::OutlinedClock)->color('gray')->url(AdmissionSyncRunResource::getUrl()),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [SyncProgress::class];
    }
}
