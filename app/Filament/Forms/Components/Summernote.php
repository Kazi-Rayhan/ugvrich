<?php

namespace App\Filament\Forms\Components;

use App\Support\SpecificationDescription;
use Filament\Forms\Components\Field;

class Summernote extends Field
{
    protected string $view = 'filament.forms.components.summernote';

    protected function setUp(): void
    {
        parent::setUp();

        $this->formatStateUsing(fn (?string $state): ?string => SpecificationDescription::toHtml($state));
        $this->dehydrateStateUsing(fn (?string $state): ?string => SpecificationDescription::sanitize($state));
    }
}
