<?php

namespace App\Filament\Resources\InnovatorRegistrationPolicies\Pages;

use App\Filament\Resources\InnovatorRegistrationPolicies\InnovatorRegistrationPolicyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInnovatorRegistrationPolicies extends ListRecords
{
    protected static string $resource = InnovatorRegistrationPolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add policy')];
    }
}
