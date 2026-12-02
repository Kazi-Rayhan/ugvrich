<?php

namespace App\Filament\Resources\IdeaSubmissions\Pages;

use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Models\IdeaSubmission;
use App\Notifications\IdeaOwnerMessage;
use App\Services\IdeaBudget;
use App\Services\IdeaApproval;
use App\Support\Money;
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
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Throwable;

/** One idea, laid out to be read; handling it (stage, status, notes) is on Edit. */
class ViewIdeaSubmission extends ViewRecord
{
    protected static string $resource = IdeaSubmissionResource::class;

    protected string $view = 'filament.pages.idea-submission-detail';

    public bool $editingRequestedAmount = false;

    public string $requestedAmount = '';

    #[Url(as: 'edit_budget_row', except: -1)]
    public int $editingBudgetRow = -1;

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

    public function editRequestedAmount(): void
    {
        Gate::authorize('update', $this->getRecord());
        $this->getRecord()->refresh();
        $amount = $this->getRecord()->requestedAmountInPaisa();
        $this->requestedAmount = $amount === null ? '' : Money::fromMinor($amount);
        $this->editingRequestedAmount = true;
    }

    public function cancelRequestedAmount(): void
    {
        $this->reset('editingRequestedAmount', 'requestedAmount');
        $this->resetValidation('requestedAmount');
    }

    public function saveRequestedAmount(): void
    {
        Gate::authorize('update', $this->getRecord());
        $this->requestedAmount = trim($this->requestedAmount);
        $data = $this->validate(
            ['requestedAmount' => ['required', 'regex:/\A[0-9]{1,16}(?:\.[0-9]{1,2})?\z/']],
            ['requestedAmount.regex' => 'Enter an amount in taka with up to two decimal places.'],
        );
        $amount = Money::toMinor($data['requestedAmount']);

        $changed = DB::transaction(function () use ($amount): bool {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($this->getRecord()->getKey());
            $previous = $idea->requestedAmountInPaisa();
            if ($previous === $amount) {
                return false;
            }

            $idea->update(['details' => array_replace($idea->details ?? [], ['requested_amount_paisa' => $amount])]);
            app(IdeaBudget::class)->recordChange($idea, $previous, $amount, auth()->user());

            return true;
        });

        $this->getRecord()->refresh();
        $this->cancelRequestedAmount();
        Notification::make()->success()->title($changed ? 'Money asked updated' : 'Money asked is unchanged')->send();
    }

    public function saveBudgetRow(array $row): void
    {
        $idea = $this->getRecord();
        Gate::authorize('update', $idea);
        $this->resetValidation('budgetRow.*');

        try {
            $data = Validator::make($row, IdeaBudget::ROW_RULES)->validate();
            $changed = app(IdeaBudget::class)->updateRow($idea, auth()->user(), $this->editingBudgetRow, $data, $data['version']);
        } catch (ValidationException $exception) {
            $idea->refresh();
            foreach ($exception->errors() as $field => $messages) {
                $this->addError('budgetRow.'.$field, $messages[0]);
            }

            return;
        }

        $idea->refresh();
        $this->editingBudgetRow = -1;
        Notification::make()->success()->title($changed ? 'Budget row updated' : 'Budget row is unchanged')->send();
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

    private function declineIdea(): void
    {
        Gate::authorize('update', $this->getRecord());
        DB::transaction(function () {
            $idea = IdeaSubmission::lockForUpdate()->findOrFail($this->getRecord()->getKey());
            if ($idea->status === 'declined') {
                return;
            }
            $idea->update(['status' => 'declined', 'reviewed_at' => now()]);
            $idea->messages()->create([
                'body' => 'Marked not selected.',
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
                ->action(fn () => $this->declineIdea()),
            Action::make('askMore')->label('Ask for more info')->color('gray')
                ->authorize(fn () => auth()->user()->can('update', $this->getRecord()))
                ->action(fn () => $this->dispatch('idea-contact-template', template: 'more')),
            Action::make('approve')->label('Approve')->color('success')->requiresConfirmation()
                ->authorize(fn () => auth()->user()->can('update', $this->getRecord()))
                ->visible(fn () => $this->getRecord()->canBeApproved())
                ->modalDescription('Approve this idea and move it to agreement signing.')
                ->action(function () {
                    app(IdeaApproval::class)->approve($this->getRecord());
                    $this->getRecord()->refresh();
                }),
            ActionGroup::make([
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
