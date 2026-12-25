<?php

namespace App\Filament\Resources\Services\Pages;

use App\Filament\Resources\Services\ServiceResource;
use App\Models\Service;
use Filament\Resources\Pages\CreateRecord;

class CreateService extends CreateRecord
{
    protected static string $resource = ServiceResource::class;

    /** Opened from "Add one under this": start in the parent's area, listed under it, as a course. */
    protected function afterFill(): void
    {
        $parent = Service::main()->find(request()->integer('parent'));

        if ($parent) {
            $this->data['service_category_id'] = $parent->service_category_id;
            $this->data['parent_id'] = $parent->id;
            $this->data['department'] = $parent->department;
            $this->data['course_type'] = true;
        }
    }
}
