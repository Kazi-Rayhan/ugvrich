<?php

namespace App\Filament\Resources\InnovationExpertPolicies;

use App\Filament\Resources\InnovationExpertPolicies\Pages\ManageInnovationExpertPolicies;
use App\Models\InnovationExpertPolicy;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InnovationExpertPolicyResource extends Resource
{
    protected static ?string $model = InnovationExpertPolicy::class;

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Policy title (English)')->required()->maxLength(150),
            TextInput::make('title_bn')->label('Policy title (বাংলা)')->maxLength(150),
            Repeater::make('sections')->label('Agreement sections')->required()->minItems(1)->maxItems(20)
                ->columns(2)->columnSpanFull()->collapsible()->schema([
                    TextInput::make('title')->label('Section title (English)')->required()->maxLength(150),
                    TextInput::make('title_bn')->label('Section title (বাংলা)')->maxLength(150),
                    Textarea::make('description')->label('Section text (English)')->required()->rows(5)->maxLength(6000),
                    Textarea::make('description_bn')->label('Section text (বাংলা)')->rows(5)->maxLength(6000),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->searchable(),
            TextColumn::make('updated_at')->label('Last updated')->dateTime()->sortable(),
        ])->defaultSort('updated_at', 'desc')->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageInnovationExpertPolicies::route('/')];
    }
}
