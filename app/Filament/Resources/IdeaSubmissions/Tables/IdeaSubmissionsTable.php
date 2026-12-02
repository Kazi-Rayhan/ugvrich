<?php

namespace App\Filament\Resources\IdeaSubmissions\Tables;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Filament\Support\PdfExport;
use App\Models\IdeaSubmission;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class IdeaSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        $hasIntl = extension_loaded('intl');

        return $table
            // Filament formats numbered pages and bulk-selection counts through ext-intl.
            ->paginationMode($hasIntl ? PaginationMode::Default : PaginationMode::Simple)
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Received')
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('j F Y, g:i A'))
                    ->sortable(),

                TextColumn::make('title')
                    ->searchable()
                    ->weight('semibold')
                    ->limit(45)
                    ->description(fn ($record) => $record->name),

                TextColumn::make('category')
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn (?string $state) => config('rich.idea_categories.'.$state, $state))
                    ->placeholder('—'),

                TextColumn::make('role')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state) => config('rich.idea_roles.'.$state, $state)),

                TextColumn::make('department')
                    ->badge()
                    ->color('gray')
                    ->placeholder('--')
                    ->tooltip(fn ($record) => $record->department_name),

                TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-m-envelope')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('stage')
                    ->label('Journey stage')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (IdeaSubmission $record) => $record->stage_label),

            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'new' => 'New',
                    'in_review' => 'In review',
                    'primary_selected' => 'Approved',
                    'final_selected' => 'Final selected',
                    'accepted' => 'Accepted (legacy)',
                    'on_hold' => 'On hold',
                    'declined' => 'Declined',
                ]),

                SelectFilter::make('stage')->label('Journey stage')->options(config('rich.idea_stages'))
                    ->query(fn ($query, array $data) => $query->when(filled($data['value'] ?? null), fn ($query) =>
                        $query->inJourneyStage($data['value']))),

                SelectFilter::make('category')->options(config('rich.idea_categories')),
                SelectFilter::make('role')->options(config('rich.idea_roles')),

                SelectFilter::make('department')->options(config('rich.departments')),
            ])
            ->recordUrl(fn ($record) => IdeaSubmissionResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions($hasIntl ? [
                BulkActionGroup::make([
                    PdfExport::bulkAction('exports.idea-submissions'),
                    DeleteBulkAction::make(),
                ]),
            ] : []);
    }
}
