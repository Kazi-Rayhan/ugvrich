<?php

namespace App\Filament\Resources\Services\RelationManagers;

use App\Filament\Resources\Services\ServiceResource;
use App\Models\Service;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The services listed under this one, such as the trainings of Skill Training.
 *
 * Each is a full service, opened on its own edit page, so a training has every
 * field a course has: "Course with admissions", its signature and its price.
 */
class ChildrenRelationManager extends RelationManager
{
    protected static string $relationship = 'children';

    protected static ?string $title = 'Listed under this service';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Service && $ownerRecord->children()->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->recordUrl(fn (Service $record) => ServiceResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->weight('semibold')
                    ->description(fn ($record) => Str::limit($record->description, 90)),

                IconColumn::make('course_type')->label('Course with admissions')->boolean(),

                IconColumn::make('is_active')->label('Visible')->boolean(),
            ])
            ->headerActions([
                Action::make('add')
                    ->label('Add one under this')
                    ->icon('heroicon-o-plus')
                    ->url(fn () => ServiceResource::getUrl('create', ['parent' => $this->getOwnerRecord()->getKey()])),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (Service $record) => ServiceResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
