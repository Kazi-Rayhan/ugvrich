<?php

namespace App\Filament\Resources\InnovatorMemberships;

use App\Filament\Resources\InnovatorMemberships\Pages\ListInnovatorMemberships;
use App\Models\InnovatorMembership;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InnovatorMembershipResource extends Resource
{
    protected static ?string $model = InnovatorMembership::class;

    protected static ?string $slug = 'innovator-members';

    protected static ?string $modelLabel = 'Innovator Member';

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('member_code')->label('Member code')->searchable(),
                TextColumn::make('user.name')->label('Name')->searchable()
                    ->description(fn (InnovatorMembership $record) => $record->user?->email),
                TextColumn::make('member_type')->label('Member type')->formatStateUsing(fn (string $state) => __("innovator.membership.$state")),
                TextColumn::make('team_role')->formatStateUsing(fn (string $state) => __("innovator.membership.roles.$state")),
                TextColumn::make('affiliation'),
                TextColumn::make('created_at')->label('Registered')->date()->sortable(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('user'));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListInnovatorMemberships::route('/')];
    }
}
