<?php

namespace App\Filament\Resources\AdmissionIntegration\Pages;

use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Filament\Resources\AdmissionIntegration\Widgets\AdmissionFigures;
use App\Filament\Resources\AdmissionSyncRuns\AdmissionSyncRunResource;
use App\Models\PrAdmissionMapping;
use App\Models\UgvosAdmissionRecord as Record;
use App\Models\UgvosSyncLog;
use App\Services\Ugvos\AdmissionAttribution;
use App\Services\Ugvos\AdmissionSync;
use App\Services\Ugvos\UgvosClient;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListAdmissions extends ListRecords
{
    protected static string $resource = AdmissionIntegrationResource::class;

    public function mount(): void
    {
        parent::mount();
        app(AdmissionAttribution::class)->catchUp();
    }

    /** Where the synchronization stands, under the page title. */
    public function getSubheading(): ?string
    {
        if (! app(UgvosClient::class)->isConfigured()) {
            return 'UGVOS is not connected yet: UGVOS_API_BASE_URL and UGVOS_API_TOKEN are empty.';
        }

        if ($active = $this->activeRun()) {
            return $active->reference().' is not finished yet ('.$active->percent().'%).';
        }
        $last = UgvosSyncLog::lastSuccess();

        return ($last ? 'Last synchronized on '.$last->completed_at?->timezone('Asia/Dhaka')->format('j M, g:i a').'.' : 'Not synchronized yet.')
            .(config('ugvos.sync.enabled') ? '' : ' Scheduled synchronization is off.');
    }

    private function activeRun(): ?UgvosSyncLog
    {
        return UgvosSyncLog::active()->latest('id')->first();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')->label(fn () => $this->activeRun() ? 'Continue sync' : 'Sync now')->icon(Heroicon::OutlinedArrowPath)
                ->authorize(fn () => (bool) auth()->user()?->can('sync', Record::class))
                ->disabled(fn () => ! app(UgvosClient::class)->isConfigured())
                ->action(function (AdmissionSync $sync): void {
                    // Only the run is noted here; the progress panel on its page does the work.
                    $run = $sync->open(UgvosSyncLog::MANUAL, auth()->id());
                    $this->redirect(AdmissionSyncRunResource::getUrl('view', ['record' => $run]));
                }),
            Action::make('history')->label('Sync history')->icon(Heroicon::OutlinedClock)->color('gray')
                ->url(AdmissionSyncRunResource::getUrl()),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [AdmissionFigures::class];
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
