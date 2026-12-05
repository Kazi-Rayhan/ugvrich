<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Models\IdeaSubmission;
use App\Notifications\IdeaOwnerMessage;
use App\Notifications\IdeaOwnerPortalMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SendIdeaOwnerMessageController
{
    public function __invoke(Request $request, IdeaSubmission $idea): RedirectResponse
    {
        Gate::authorize('update', $idea);
        $url = IdeaSubmissionResource::getUrl('view', ['record' => $idea]).'#contact-owner';
        $owner = $idea->user;
        $email = $owner?->email ?: $idea->email;
        $channels = array_filter([
            filter_var($email, FILTER_VALIDATE_EMAIL) ? 'email' : null,
            $owner?->isInnovator() ? 'portal' : null,
        ]);

        try {
            $data = $request->validate([
                'subject' => ['required', 'string', 'max:200'],
                'message' => ['required', 'string', 'max:3000'],
                'channel' => ['required', Rule::in($channels)],
                'meetingDate' => ['nullable', 'date_format:Y-m-d', 'required_with:meetingTime,meetingPlace'],
                'meetingTime' => ['nullable', 'date_format:H:i', 'required_with:meetingDate,meetingPlace'],
                'meetingPlace' => ['nullable', 'string', 'max:200', 'required_with:meetingDate,meetingTime'],
            ], ['channel.in' => 'Select a contact method available for this owner.']);
        } catch (ValidationException $exception) {
            return redirect($url)->withErrors($exception->errors(), 'ownerContact')->withInput();
        }

        $body = $data['message'];
        if (! empty($data['meetingDate'])) {
            $body .= "\n\nMeeting: {$data['meetingDate']} at {$data['meetingTime']} (Dhaka time)\nWhere: {$data['meetingPlace']}";
        }

        $entry = [
            'body' => $body,
            'subject' => $data['subject'],
            'kind' => 'message',
            'from_team' => true,
            'channel' => $data['channel'],
        ];

        if ($data['channel'] === 'portal') {
            DB::transaction(function () use ($idea, $owner, $entry) {
                $idea->messages()->create($entry);
                $owner->notifyNow(new IdeaOwnerPortalMessage($idea, $entry['subject']));
            });

            return redirect($url)->with('owner_contact_status', 'Message sent to the owner’s My Ideas inbox.');
        }

        $message = $idea->messages()->create($entry);
        try {
            Notification::route('mail', $email)->notifyNow(new IdeaOwnerMessage($idea, $entry['subject'], $body));
        } catch (Throwable $exception) {
            report($exception);
            $message->update(['channel' => 'email_failed']);

            return redirect($url)->with('owner_contact_error', 'The message was saved in History, but email delivery failed.');
        }

        return redirect($url)->with('owner_contact_status', 'Email submitted for delivery.');
    }
}
