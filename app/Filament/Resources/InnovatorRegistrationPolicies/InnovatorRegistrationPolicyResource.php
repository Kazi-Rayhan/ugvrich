<?php

namespace App\Filament\Resources\InnovatorRegistrationPolicies;

use App\Filament\Resources\InnovatorRegistrationPolicies\Pages\ListInnovatorRegistrationPolicies;
use App\Models\InnovatorRegistrationPolicy;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InnovatorRegistrationPolicyResource extends Resource
{
    protected static ?string $model = InnovatorRegistrationPolicy::class;

    protected static ?string $slug = 'innovator-policies';

    protected static ?string $modelLabel = 'Innovator Policy';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(200)->columnSpanFull(),
            Textarea::make('description')->required()->maxLength(10000)->rows(8)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('description')->limit(120)->wrap(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListInnovatorRegistrationPolicies::route('/')];
    }
}
