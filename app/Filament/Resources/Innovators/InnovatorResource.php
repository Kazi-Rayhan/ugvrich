<?php

namespace App\Filament\Resources\Innovators;

use App\Filament\Resources\Innovators\Pages\ListInnovators;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InnovatorResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'innovators';

    protected static ?string $pluralModelLabel = 'Innovator';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('viewAnyInnovator', User::class) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('innovatorMembership');
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table, innovatorsOnly: true);
    }

    public static function getPages(): array
    {
        return ['index' => ListInnovators::route('/')];
    }
}
