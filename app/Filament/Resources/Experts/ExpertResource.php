<?php

namespace App\Filament\Resources\Experts;

use App\Filament\Resources\Experts\Pages\CreateExpert;
use App\Filament\Resources\Experts\Pages\EditExpert;
use App\Filament\Resources\Experts\Pages\ListExperts;
use App\Filament\Resources\Experts\Pages\ViewExpert;
use App\Filament\Resources\Experts\Schemas\ExpertForm;
use App\Filament\Resources\Experts\Tables\ExpertsTable;
use App\Models\ConsultancyApplication;
use App\Models\Expert;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ExpertResource extends Resource
{
    protected static ?string $model = Expert::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'People & Partners';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Expert';

    public static function form(Schema $schema): Schema
    {
        return ExpertForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExpertsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('name'),
            TextEntry::make('designation')->placeholder('—'),
            TextEntry::make('department')->placeholder('—'),
            TextEntry::make('category.name')->label('Area of consultancy')->placeholder('—'),
            TextEntry::make('email')->placeholder('—'),
            TextEntry::make('phone')->placeholder('—'),
            TextEntry::make('expertise')->badge()->placeholder('—')->columnSpanFull(),
            TextEntry::make('bio')->label('Biography')->placeholder('—')->columnSpanFull(),
        ]);
    }

    public static function agreementAction(): Action
    {
        return Action::make('agreement')
            ->label('View agreement')
            ->icon(Heroicon::OutlinedDocumentText)
            ->authorize(fn (Expert $record): bool => static::canView($record)
                && auth()->user()->can('viewEngagement', ConsultancyApplication::class))
            ->visible(fn (Expert $record): bool => $record->type === 'expert'
                && $record->consultancyApplication?->signed_at !== null)
            ->url(fn (Expert $record): string => route('admin.experts.agreement', $record->getKey()));
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExperts::route('/'),
            'create' => CreateExpert::route('/create'),
            'view' => ViewExpert::route('/{record}'),
            'edit' => EditExpert::route('/{record}/edit'),
        ];
    }
}
