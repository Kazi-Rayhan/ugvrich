<?php

namespace App\Filament\Resources\AdmissionSyncRuns;

use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Filament\Resources\AdmissionSyncRuns\Pages\ListAdmissionSyncRuns;
use App\Filament\Resources\AdmissionSyncRuns\Pages\ViewAdmissionSyncRun;
use App\Filament\Resources\AdmissionSyncRuns\RelationManagers\ItemsRelationManager;
use App\Jobs\SyncUgvosAdmissions;
use App\Models\UgvosAdmissionRecord;
use App\Models\UgvosSyncLog;
use App\Services\Ugvos\AdmissionSync;
use App\Services\Ugvos\UgvosClient;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Every synchronization with UGVOS, opened from Admission Integration and under the same permissions. */
class AdmissionSyncRunResource extends Resource
{
    protected static ?string $model = UgvosSyncLog::class;

    protected static ?string $slug = 'admission-sync-history';

    protected static ?string $modelLabel = 'synchronization';

    protected static ?string $pluralModelLabel = 'Synchronization history';

    protected static bool $shouldRegisterNavigation = false;

    protected static bool $isGloballySearchable = false;

    public static function canAccess(): bool
    {
        return AdmissionIntegrationResource::canAccess();
    }

    public static function canView(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $count = fn (string $name, string $label) => TextColumn::make($name)->label($label)->numeric()->alignEnd();

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('id', 'desc')
            ->poll(fn () => UgvosSyncLog::active()->exists() ? '5s' : null)
            ->columns([
                TextColumn::make('id')->label('Sync ID')->fontFamily('mono')->sortable()
                    ->formatStateUsing(fn (UgvosSyncLog $record) => $record->reference())
                    ->description(fn (UgvosSyncLog $record) => ucfirst($record->sync_type).($record->user ? ' by '.$record->user->name : '')),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => UgvosSyncLog::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        UgvosSyncLog::COMPLETED => 'success',
                        UgvosSyncLog::FAILED => 'danger',
                        UgvosSyncLog::PENDING => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('progress')->state(fn (UgvosSyncLog $record) => $record->percent().'%')->alignEnd(),
                $count('total_records', 'Leads')->placeholder('—')
                    ->description(fn (UgvosSyncLog $record) => $record->lead_dates ? $record->lead_dates.' '.str('date')->plural($record->lead_dates) : null),
                $count('records_fetched', 'Candidates'),
                $count('records_matched', 'Matched'),
                TextColumn::make('review')->label('Needs review')->state(fn (UgvosSyncLog $record) => $record->needReview())->alignEnd(),
                $count('records_unmatched', 'Unmatched'),
                $count('records_failed', 'Failed')->color(fn (int $state) => $state ? 'danger' : null),
                $count('records_skipped', 'Skipped'),
                TextColumn::make('started_at')->label('Started')->dateTime('j M Y, g:i a', 'Asia/Dhaka')->placeholder('Not yet')
                    ->description(fn (UgvosSyncLog $record) => $record->duration()),
            ])
            ->filters([SelectFilter::make('status')->options(UgvosSyncLog::STATUSES)])
            ->recordUrl(fn (UgvosSyncLog $record) => static::getUrl('view', ['record' => $record]))
            ->recordActions([static::retryAction()->button()->size('sm'), ViewAction::make()->button()->size('sm')])
            ->emptyStateHeading('No synchronization yet')
            ->emptyStateDescription('Start one with "Sync now" under Admission Integration.');
    }

    /** Takes up a failed run where it stopped, or looks up the leads that failed again. */
    public static function retryAction(): Action
    {
        return Action::make('retry')->icon(Heroicon::OutlinedArrowPath)
            ->label(fn (UgvosSyncLog $record) => $record->status === UgvosSyncLog::FAILED ? 'Retry' : 'Retry failed leads')
            ->authorize(fn () => (bool) auth()->user()?->allowedTo('sync', UgvosAdmissionRecord::class))
            ->visible(fn (UgvosSyncLog $record) => $record->canBeRetried() && app(UgvosClient::class)->isConfigured())
            ->requiresConfirmation()
            ->modalDescription('Leads that are done stay as they are. Nothing is added twice.')
            ->action(function (UgvosSyncLog $record): void {
                try {
                    app(AdmissionSync::class)->retry($record);
                } catch (DomainException $error) {
                    Notification::make()->danger()->title($error->getMessage())->send();

                    return;
                }
                SyncUgvosAdmissions::dispatch($record->sync_type, $record->user_id, $record->id);
                Notification::make()->success()->title($record->reference().' is queued again')->send();
            });
    }

    public static function getRelations(): array
    {
        return [ItemsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdmissionSyncRuns::route('/'),
            'view' => ViewAdmissionSyncRun::route('/{record}'),
        ];
    }
}
