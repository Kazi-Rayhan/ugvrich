<?php

namespace App\Filament\Resources\AdmissionIntegration\Pages;

use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Filament\Resources\AdmissionIntegration\Widgets\AdmissionFigures;
use App\Jobs\SyncUgvosAdmissions;
use App\Models\PrAdmissionMapping;
use App\Models\UgvosAdmissionRecord as Record;
use App\Models\UgvosSyncLog;
use App\Services\Ugvos\UgvosClient;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListAdmissions extends ListRecords
{
    protected static string $resource = AdmissionIntegrationResource::class;

    /** Where the synchronization stands, under the page title. */
    public function getSubheading(): ?string
    {
        if (! app(UgvosClient::class)->isConfigured()) {
            return 'UGVOS is not connected yet: UGVOS_API_BASE_URL and UGVOS_API_TOKEN are empty.';
        }

        $last = UgvosSyncLog::latest('id')->first();
        $when = fn (UgvosSyncLog $log) => ($log->completed_at ?? $log->started_at)->timezone('Asia/Dhaka')->format('j M, g:i a');
        $schedule = config('ugvos.sync.enabled') ? '' : ' Scheduled synchronization is off.';

        return match ($last?->status) {
            null => 'Not synchronized yet.',
            UgvosSyncLog::RUNNING => 'Synchronizing since '.$when($last).'.'.($last->error_summary ? ' '.$last->error_summary.' It will be tried again.' : ''),
            UgvosSyncLog::FAILED => 'The last synchronization failed on '.$when($last).': '.$last->error_summary,
            default => 'Last synchronized on '.$when($last).': '.$last->records_created.' new, '.$last->records_updated.' updated'
                .($last->records_invalid ? ', '.$last->records_invalid.' could not be read' : '').'.',
        }.$schedule;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')->label('Sync now')->icon(Heroicon::OutlinedArrowPath)
                ->authorize(fn () => (bool) auth()->user()?->allowedTo('sync', Record::class))
                ->disabled(fn () => ! app(UgvosClient::class)->isConfigured())
                ->action(function (): void {
                    SyncUgvosAdmissions::dispatch(UgvosSyncLog::MANUAL, auth()->id());
                    Notification::make()->success()->title('Synchronization queued')
                        ->body('It runs in the background. Reload this page to see the result.')->send();
                }),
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
