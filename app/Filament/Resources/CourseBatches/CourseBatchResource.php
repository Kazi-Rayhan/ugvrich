<?php

namespace App\Filament\Resources\CourseBatches;

use App\Filament\Resources\CourseBatches\Pages\ManageCourseBatches;
use App\Models\CourseBatch;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CourseBatchResource extends Resource
{
    protected static ?string $model = CourseBatch::class;

    protected static ?string $slug = 'batches';

    protected static ?string $modelLabel = 'Batch';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(100)->unique(ignoreRecord: true)
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                    if ($operation === 'create') {
                        $set('slug', Str::slug($state ?? ''));
                    }
                }),
            TextInput::make('slug')->required()->maxLength(150)->rule('alpha_dash:ascii')->unique(ignoreRecord: true),
            TextInput::make('teacher_name')->required()->maxLength(150),
            Textarea::make('other_information')->rows(4)->maxLength(10000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->searchable(),
                TextColumn::make('teacher_name')->searchable()->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCourseBatches::route('/')];
    }
}
