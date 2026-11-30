<?php

namespace App\Filament\Pages;

class EditInnovationExpertAssignment extends AssignInnovationExperts
{
    protected static ?string $title = 'Edit expert assignment';

    protected static ?string $slug = 'assign-innovation-experts/{idea}/edit';

    protected function editing(): bool
    {
        return true;
    }
}
