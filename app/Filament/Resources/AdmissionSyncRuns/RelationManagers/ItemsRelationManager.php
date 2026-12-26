<?php

namespace App\Filament\Resources\AdmissionSyncRuns\RelationManagers;

use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Filament\Resources\AffiliateLeads\AffiliateLeadResource;
use App\Models\UgvosSyncItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

/** What was found for each lead in a run. References only; the person is on the lead's own page. */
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with('lead:id,reference'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('lead.reference')->label('Lead ID')->fontFamily('mono')->searchable(),
                TextColumn::make('lead_date')->label('Lead date')->date('j M Y')->sortable(),
                TextColumn::make('status')->label('Result')->badge()
                    ->formatStateUsing(fn (string $state) => UgvosSyncItem::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => $state === UgvosSyncItem::FAILED ? 'danger' : AdmissionIntegrationResource::statusColor($state)),
                TextColumn::make('candidates')->label('Candidates')->alignEnd(),
                TextColumn::make('message')->label('Details')->wrap()->placeholder('—'),
                TextColumn::make('attempts')->label('Tries')->alignEnd(),
                TextColumn::make('updated_at')->label('Updated')->dateTime('j M Y, g:i a', 'Asia/Dhaka'),
            ])
            ->filters([SelectFilter::make('status')->label('Result')->options(UgvosSyncItem::STATUSES)])
            ->recordUrl(fn (UgvosSyncItem $record): ?string => AffiliateLeadResource::canAccess()
                ? AffiliateLeadResource::getUrl('edit', ['record' => $record->affiliate_lead_id]) : null)
            ->emptyStateHeading('No leads to show')
            ->emptyStateDescription('No lead was due, or the results are older than 7 days. Failed ones are kept for 90 days.');
    }
}
