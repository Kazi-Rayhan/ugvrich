<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Models\IdeaSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateIdeaOwnerShareController
{
    public function __invoke(Request $request, IdeaSubmission $idea): RedirectResponse
    {
        Gate::authorize('update', $idea);
        $url = IdeaSubmissionResource::getUrl('view', ['record' => $idea]).'#owner-share';

        try {
            $data = $request->validate([
                'owner_share' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            ], ['owner_share.*' => 'Enter a percentage from 0 to 100 with up to two decimal places.']);
        } catch (ValidationException $exception) {
            return redirect($url)->withErrors($exception->errors(), 'ownerShare')->withInput();
        }

        $share = number_format((float) $data['owner_share'], 2, '.', '');
        DB::transaction(function () use ($idea, $share) {
            $locked = IdeaSubmission::lockForUpdate()->findOrFail($idea->id);
            if ($locked->ownerSharePercentage() === $share) {
                return;
            }
            $locked->update(['details' => array_replace($locked->details ?? [], ['owner_share_percentage' => $share])]);
            $locked->messages()->create([
                'body' => 'Idea owner profit share set to '.$share.'%.',
                'kind' => 'note',
                'from_team' => true,
            ]);
        });

        return redirect($url)->with('owner_share_status', 'Owner profit share saved.');
    }
}
