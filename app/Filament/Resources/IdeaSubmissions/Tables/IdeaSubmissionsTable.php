<?php

namespace App\Filament\Resources\IdeaSubmissions\Tables;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Filament\Support\PdfExport;
use App\Models\IdeaSubmission;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class IdeaSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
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

                TextColumn::make('selection_notice_sent_at')
                    ->label('Selection notice emailed')
                    ->dateTime('j M Y, g:i A')
                    ->placeholder('Not sent')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => str($state)->replace('_', ' ')->title())
                    ->color(fn (string $state) => match ($state) {
                        'new' => 'warning',
                        'in_review' => 'info',
                        'primary_selected' => 'primary',
                        'final_selected' => 'success',
                        'accepted' => 'success',
                        'declined' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'new' => 'New',
                    'in_review' => 'In review',
                    'primary_selected' => 'Primary selected',
                    'final_selected' => 'Final selected',
                    'accepted' => 'Accepted',
                    'on_hold' => 'On hold',
                    'declined' => 'Declined',
                ]),

                SelectFilter::make('stage')->label('Journey stage')->options(config('rich.idea_stages'))
                    ->query(fn ($query, array $data) => $query->when(filled($data['value'] ?? null), fn ($query) =>
                        $query->whereIn('stage', [$data['value'], ...array_keys(IdeaSubmission::LEGACY_STAGES, $data['value'], true)]))),

                SelectFilter::make('category')->options(config('rich.idea_categories')),
                SelectFilter::make('role')->options(config('rich.idea_roles')),

                SelectFilter::make('department')->options(config('rich.departments')),
            ])
            ->recordUrl(fn ($record) => IdeaSubmissionResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                Action::make('primarySelect')
                    ->authorize(fn (IdeaSubmission $record) => IdeaSubmissionResource::canEdit($record))
                    ->label('Primary select')
                    ->icon('heroicon-o-check-circle')
                    ->color('primary')
                    ->visible(fn (IdeaSubmission $record) => in_array($record->status, ['new', 'in_review', 'on_hold']))
                    ->action(fn (IdeaSubmission $record) => $record->update(['status' => 'primary_selected', 'reviewed_at' => now()])),
                Action::make('finalSelect')
                    ->authorize(fn (IdeaSubmission $record) => IdeaSubmissionResource::canEdit($record))
                    ->label('Final select')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (IdeaSubmission $record) => $record->status === 'primary_selected')
                    ->action(fn (IdeaSubmission $record) => IdeaSubmission::whereKey($record->id)
                        ->where('status', 'primary_selected')
                        ->update(['status' => 'final_selected', 'reviewed_at' => now()])),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    PdfExport::bulkAction('exports.idea-submissions'),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
