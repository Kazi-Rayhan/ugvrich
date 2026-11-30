<?php

namespace App\Filament\Resources\IdeaSubmissions\Pages;

use App\Filament\Pages\AssignInnovationExperts;
use App\Filament\Pages\EditInnovationExpertAssignment;
use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Models\IdeaSubmission;
use App\Notifications\IdeaOwnerMessage;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification as MailNotification;
use Throwable;

/** One idea, laid out to be read; handling it (stage, status, notes) is on Edit. */
class ViewIdeaSubmission extends ViewRecord
{
    protected static string $resource = IdeaSubmissionResource::class;

    protected string $view = 'filament.pages.idea-submission-detail';

    public string $note = '';

    public string $subject = '';

    public string $message = '';

    public string $channel = 'email';

    public ?string $meetingDate = null;

    public ?string $meetingTime = null;

    public ?string $meetingPlace = null;

    public function getHeading(): string
    {
        return $this->getRecord()->title;
    }

    public function getSubheading(): string
    {
        $idea = $this->getRecord();

        return $idea->reference.' · Sent '.$idea->created_at->timezone('Asia/Dhaka')->format('j M Y');
    }

    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    public function saveNote(string $kind = 'note'): void
    {
        Gate::authorize('update', $this->getRecord());
        abort_unless(in_array($kind, ['note', 'call'], true), 422);
        $this->validate(['note' => ['required', 'string', 'max:3000']]);
        $this->getRecord()->messages()->create(['body' => $this->note, 'from_team' => true, 'kind' => $kind]);
        $this->reset('note');
        Notification::make()->success()->title('Internal activity saved')->send();
    }

    public function sendOwnerMessage(): void
    {
        $idea = $this->getRecord();
        Gate::authorize('update', $idea);
        $this->validate([
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:3000'],
            'channel' => ['required', 'in:email,portal'],
            'meetingDate' => ['nullable', 'date_format:Y-m-d', 'required_with:meetingTime,meetingPlace'],
            'meetingTime' => ['nullable', 'date_format:H:i', 'required_with:meetingDate,meetingPlace'],
            'meetingPlace' => ['nullable', 'string', 'max:200', 'required_with:meetingDate,meetingTime'],
        ]);
        abort_if($this->channel === 'portal' && ! $idea->user_id, 422);
        $body = $this->message;
        if ($this->meetingDate) {
            $body .= "\n\nMeeting: {$this->meetingDate} at {$this->meetingTime} (Dhaka time)\nWhere: {$this->meetingPlace}";
        }

        $entry = $idea->messages()->create(['body' => $body, 'subject' => $this->subject, 'from_team' => true, 'channel' => $this->channel]);
        if ($this->channel === 'email') {
            try {
                MailNotification::route('mail', $idea->email)->notifyNow(new IdeaOwnerMessage($idea, $this->subject, $body));
            } catch (Throwable $exception) {
                report($exception);
                $entry->update(['channel' => 'email_failed']);
                Notification::make()->warning()->title('Message saved, but email delivery failed')->send();
                $this->reset('subject', 'message', 'meetingDate', 'meetingTime', 'meetingPlace');

                return;
            }
        }
        $this->reset('subject', 'message', 'meetingDate', 'meetingTime', 'meetingPlace');
        Notification::make()->success()->title('Message sent')->send();
    }

    private function recordDecision(string $status): void
    {
        Gate::authorize('update', $this->getRecord());
        DB::transaction(function () use ($status) {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($this->getRecord()->getKey());
            if ($idea->status === $status || ($status === 'primary_selected' && in_array($idea->status, ['final_selected', 'accepted'], true))) {
                return;
            }
            $idea->update(['status' => $status, 'reviewed_at' => now()]);
            $idea->messages()->create([
                'body' => $status === 'declined' ? 'Marked not selected.' : 'Shortlisted for expert review.',
                'kind' => 'decision',
                'from_team' => true,
            ]);
        });
        $this->getRecord()->refresh();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('notSelected')->label('Not selected')->color('gray')->requiresConfirmation()
                ->authorize(fn () => auth()->user()->can('update', $this->getRecord()))
                ->action(fn () => $this->recordDecision('declined')),
            Action::make('askMore')->label('Ask for more info')->color('gray')
                ->authorize(fn () => auth()->user()->can('update', $this->getRecord()))
                ->action(fn () => $this->dispatch('idea-contact-template', template: 'more')),
            Action::make('shortlist')->label('Shortlist & assign experts')->requiresConfirmation()
                ->authorize(fn () => AssignInnovationExperts::canAccess() && auth()->user()->can('update', $this->getRecord()))
                ->action(function () {
                    $this->recordDecision('primary_selected');
                    $idea = $this->getRecord();
                    $this->redirect($idea->innovationExperts()->exists()
                        ? EditInnovationExpertAssignment::getUrl(['idea' => $idea->getKey()])
                        : AssignInnovationExperts::getUrl(['idea' => $idea->getKey()]));
                }),
            ActionGroup::make([
                Action::make('assignExperts')
                    ->label('Assign experts')
                    ->visible(fn () => AssignInnovationExperts::canAccess() && auth()->user()->can('update', $this->getRecord()))
                    ->url(fn () => $this->getRecord()->innovationExperts()->exists()
                        ? EditInnovationExpertAssignment::getUrl(['idea' => $this->getRecord()->getKey()])
                        : AssignInnovationExperts::getUrl(['idea' => $this->getRecord()->getKey()])),
                Action::make('reply')
                    ->label('Send message')
                    ->visible(fn () => $this->getRecord()->user_id && auth()->user()->can('update', $this->getRecord()))
                    ->authorize(fn () => auth()->user()->can('update', $this->getRecord()))
                    ->schema([Textarea::make('body')->label('Message to innovator')->required()->maxLength(3000)])
                    ->action(function (array $data) {
                        $this->getRecord()->messages()->create($data + ['from_team' => true]);
                    })
                    ->successNotificationTitle('Message sent'),
                EditAction::make()->label('Handle'),
                DeleteAction::make(),
            ])->label('More')->color('gray')->button(),
        ];
    }
}
