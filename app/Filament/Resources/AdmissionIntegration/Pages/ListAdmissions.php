<?php

namespace App\Filament\Resources\AdmissionIntegration\Pages;

use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Filament\Resources\AdmissionIntegration\Widgets\AdmissionFigures;
use App\Filament\Resources\AdmissionIntegration\Widgets\SyncProgress;
use App\Filament\Resources\AdmissionSyncRuns\AdmissionSyncRunResource;
use App\Jobs\SyncUgvosAdmissions;
use App\Models\PrAdmissionMapping;
use App\Models\UgvosAdmissionRecord as Record;
use App\Models\UgvosSyncLog;
use App\Services\Ugvos\AdmissionSync;
use App\Services\Ugvos\UgvosClient;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class ListAdmissions extends ListRecords
{
    protected static string $resource = AdmissionIntegrationResource::class;

    /** Where the synchronization stands, under the page title. */
    public function getSubheading(): ?string
    {
        if (! app(UgvosClient::class)->isConfigured()) {
            return 'UGVOS is not connected yet: UGVOS_API_BASE_URL and UGVOS_API_TOKEN are empty.';
        }

        // The panel below follows the latest run; this line says how fresh the list is.
        $last = UgvosSyncLog::lastSuccess();

        return ($last ? 'Last synchronized on '.$last->completed_at?->timezone('Asia/Dhaka')->format('j M, g:i a').'.' : 'Not synchronized yet.')
            .(config('ugvos.sync.enabled') ? '' : ' Scheduled synchronization is off.');
    }

    /** A run has just finished: show the new admissions. */
    #[On('admissions-synced')]
    public function synced(): void
    {
        $this->resetTable();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')->label('Sync now')->icon(Heroicon::OutlinedArrowPath)
                ->authorize(fn () => (bool) auth()->user()?->allowedTo('sync', Record::class))
                ->disabled(function (): bool {
                    $active = UgvosSyncLog::active()->latest('id')->first();

                    return ! app(UgvosClient::class)->isConfigured() || ($active && ! $active->isStalled());
                })
                ->action(function (AdmissionSync $sync): void {
                    // Only the run is noted here; the queue does the work.
                    $run = $sync->open(UgvosSyncLog::MANUAL, auth()->id());
                    SyncUgvosAdmissions::dispatch(UgvosSyncLog::MANUAL, auth()->id(), $run->id);
                    Notification::make()->success()->title('Synchronization queued')
                        ->body($run->reference().' runs in the background. Its progress shows on this page.')->send();
                    $this->redirect(static::getUrl());
                }),
            Action::make('history')->label('Sync history')->icon(Heroicon::OutlinedClock)->color('gray')
                ->url(AdmissionSyncRunResource::getUrl()),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [SyncProgress::class, AdmissionFigures::class];
    }

    public function getTabs(): array
    {
        $tab = fn (string $label, \Closure $scope) => Tab::make($label)
            ->badge(($count = $scope(Record::query())->count()) ? (string) $count : null)
            ->modifyQueryUsing($scope);

        return [
            'all' => Tab::make('All Admissions'),
            'automatic' => $tab('Automatically Matched', fn (Builder $query) => $query
                ->whereHas('mapping', fn (Builder $mapping) => $mapping->where('verification_status', PrAdmissionMapping::AUTOMATIC))),
            'pending' => $tab('Pending Verification', fn (Builder $query) => $query->where('match_status', Record::PENDING)),
            'unmatched' => $tab('Unmatched', fn (Builder $query) => $query->where('match_status', Record::UNMATCHED)),
            'conflicts' => $tab('Conflicts', fn (Builder $query) => $query->where('match_status', Record::CONFLICT)),
        ];
    }
}
