<?php

namespace App\Filament\Resources\CourseBatches\Pages;

use App\Filament\Resources\CourseBatches\CourseBatchResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCourseBatches extends ManageRecords
{
    protected static string $resource = CourseBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
