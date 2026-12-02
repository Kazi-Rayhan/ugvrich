<?php

namespace App\Notifications;

use App\Models\IdeaSubmission;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InnovatorIdeaAssigned extends Notification
{
    public function __construct(private IdeaSubmission $idea, private string $teamRole) {}

    public function via(object $notifiable): array
    {
        return $notifiable->email_notifications ? ['database', 'mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['idea_id' => $this->idea->id, 'role' => $this->teamRole, 'title' => $this->idea->title];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('innovator.membership.assigned_subject'))
            ->line(__('innovator.membership.assigned_notice', [
                'title' => $this->idea->title,
                'role' => __('innovator.membership.roles.'.$this->teamRole),
            ]))
            ->action(__('innovator.thanks.dashboard'), route('innovator.ideas.show', $this->idea));
    }
}
