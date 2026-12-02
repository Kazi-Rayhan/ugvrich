<?php

namespace App\Filament\Resources\IdeaSubmissions\Pages;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Services\IdeaApproval;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditIdeaSubmission extends EditRecord
{
    protected static string $resource = IdeaSubmissionResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['stage'] = $this->record->boardStage();
        $data['status'] = $data['status'] === 'accepted' ? 'primary_selected' : $data['status'];

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['status'] ?? null) === 'final_selected'
            && ! in_array($this->record->fresh()->status, ['primary_selected', 'final_selected'])) {
            throw ValidationException::withMessages([
                'data.status' => 'Approve this idea before final selection.',
            ]);
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (($data['status'] ?? null) === 'primary_selected') {
            app(IdeaApproval::class)->approve($record, $data);

            return $record->refresh();
        }

        return parent::handleRecordUpdate($record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
