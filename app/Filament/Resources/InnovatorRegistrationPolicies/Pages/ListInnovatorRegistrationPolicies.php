<?php

namespace App\Filament\Resources\InnovatorRegistrationPolicies\Pages;

use App\Filament\Resources\InnovatorRegistrationPolicies\InnovatorRegistrationPolicyResource;
use App\Models\InnovatorRegistrationPolicy;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Repeater;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\DB;

class ListInnovatorRegistrationPolicies extends ListRecords
{
    protected static string $resource = InnovatorRegistrationPolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add policy')
                ->schema([
                    Repeater::make('policies')
                        ->label('Policy items')
                        ->schema(InnovatorRegistrationPolicyResource::policyFields())
                        ->columns(2)
                        ->defaultItems(1)
                        ->minItems(1)
                        ->addActionLabel('Add another policy item')
                        ->columnSpanFull(),
                ])
                ->using(fn (array $data): InnovatorRegistrationPolicy => DB::transaction(function () use ($data) {
                    $record = null;
                    foreach ($data['policies'] as $policy) {
                        $record = InnovatorRegistrationPolicy::create($policy);
                    }

                    return $record;
                })),
        ];
    }
}
