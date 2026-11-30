<?php

namespace App\Filament\Resources\InnovationExpertPolicies\Pages;

use App\Filament\Resources\InnovationExpertPolicies\InnovationExpertPolicyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageInnovationExpertPolicies extends ManageRecords
{
    protected static string $resource = InnovationExpertPolicyResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Create policy')];
    }
}
