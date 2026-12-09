<?php

namespace App\Filament\Resources\IdeaSubmissions\Pages;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Filament\Support\PdfExport;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListIdeaSubmissions extends ListRecords
{
    protected static string $resource = IdeaSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        // Exports what the table shows: its filters, search and sort.
        return [
            Action::make('create')
                ->label('Create Idea Submission')
                ->icon('heroicon-o-plus')
                ->url(route('filament.admin.resources.idea-submissions.create.team'))
                ->visible(fn () => IdeaSubmissionResource::canCreate()),
            PdfExport::headerAction('exports.idea-submissions'),
        ];
    }
}
