<?php

namespace App\Filament\Resources\AdmissionSyncRuns\RelationManagers;

use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Filament\Resources\AffiliateLeads\AffiliateLeadResource;
use App\Models\UgvosAdmissionRecord;
use App\Models\UgvosSyncItem;
use App\Support\BangladeshPhone;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

/** What was found for each lead in a run. Phones stay masked, as in the other lists. */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Leads';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return AdmissionIntegrationResource::canAccess();
    }

    #[On('admissions-synced')]
    public function synced(): void {}

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('lead.affiliate.user'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('lead.name')->label('Lead')->weight('semibold')->searchable()->wrap()
                    ->description(fn (UgvosSyncItem $record) => $record->lead?->reference),
                TextColumn::make('lead.phone')->label('Phone')->fontFamily('mono')->placeholder('Not valid')
                    ->state(fn (UgvosSyncItem $record) => BangladeshPhone::mask(BangladeshPhone::normalize($record->lead?->phone))),
                TextColumn::make('lead.affiliate.user.name')->label('PR')->placeholder('—')->wrap(),
                TextColumn::make('lead_date')->label('Lead date')->date('j M Y')->sortable(),
                TextColumn::make('status')->label('Result')->badge()
                    ->formatStateUsing(fn (string $state) => UgvosSyncItem::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => $state === UgvosSyncItem::FAILED ? 'danger' : AdmissionIntegrationResource::statusColor($state)),
                TextColumn::make('candidates')->label('Candidates')->alignEnd(),
                TextColumn::make('message')->label('Details')->wrap()->placeholder('—'),
            ])
            ->filters([SelectFilter::make('status')->label('Result')->options(UgvosSyncItem::STATUSES)])
            ->recordActions([
                Action::make('admission')->label('Open admission')->button()->size('sm')->color('gray')
                    ->visible(fn (UgvosSyncItem $record) => $record->candidates > 0 && $record->status !== UgvosSyncItem::FAILED)
                    ->action(function (UgvosSyncItem $record): void {
                        $phone = BangladeshPhone::normalize($record->lead?->phone);
                        // The application the result is about, or else the latest one with the number.
                        preg_match('/^Application (\S+)/', (string) $record->message, $found);
                        $admission = UgvosAdmissionRecord::where('ugvos_application_id', $found[1] ?? null)->first()
                            ?? ($phone ? UgvosAdmissionRecord::where('normalized_phone', $phone)->latest('submitted_at')->first() : null);
                        $admission
                            ? $this->redirect(AdmissionIntegrationResource::getUrl('view', ['record' => $admission]))
                            : Notification::make()->warning()->title('This admission is no longer in RICH')->send();
                    }),
            ])
            ->recordUrl(fn (UgvosSyncItem $record): ?string => AffiliateLeadResource::canAccess()
                ? AffiliateLeadResource::getUrl('edit', ['record' => $record->affiliate_lead_id]) : null)
            ->emptyStateHeading('No leads to show')
            ->emptyStateDescription('No lead was due, or the results are older than 7 days. Failed ones are kept for 90 days.');
    }
}
