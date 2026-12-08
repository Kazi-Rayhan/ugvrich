<?php

namespace App\Filament\Resources\Experts\Pages;

use App\Filament\Resources\Experts\ExpertResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExperts extends ListRecords
{
    protected static string $resource = ExpertResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publicDirectory')
                ->label('Public directory')
                ->icon('heroicon-o-globe-alt')
                ->url(fn () => ExpertResource::getUrl('index', ['filters' => [
                    'type' => ['value' => 'expert'],
                    'is_active' => ['value' => '1'],
                    'signed_agreement' => ['isActive' => true],
                ]])),
            Action::make('signedAgreements')
                ->label('Signed agreements')
                ->icon('heroicon-o-document-check')
                ->url(fn () => ExpertResource::getUrl('index', ['filters' => [
                    'type' => ['value' => 'expert'],
                    'signed_agreement' => ['isActive' => true],
                ]])),
            CreateAction::make(),
        ];
    }
}
