<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Models\IdeaSubmission;
use App\Services\IdeaBudget;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateIdeaBudgetRowController
{
    public function __invoke(Request $request, IdeaSubmission $idea, int $index, IdeaBudget $budget): RedirectResponse
    {
        Gate::authorize('update', $idea);
        $editUrl = IdeaSubmissionResource::getUrl('view', ['record' => $idea, 'edit_budget_row' => $index]).'#money-asked';

        try {
            $values = $request->validate(IdeaBudget::ROW_RULES);
        } catch (ValidationException $exception) {
            return redirect($editUrl)->withErrors($exception->errors(), 'budgetRow')->withInput();
        }

        try {
            $changed = $budget->updateRow($idea, $request->user(), $index, $values, $values['version']);
        } catch (ValidationException $exception) {
            return redirect($editUrl)->withErrors($exception->errors(), 'budgetRow');
        }

        Notification::make()->success()->title($changed ? 'Budget row updated' : 'Budget row is unchanged')->send();

        return redirect(IdeaSubmissionResource::getUrl('view', ['record' => $idea]).'#money-asked');
    }
}
