<?php

namespace App\Notifications;

use App\Models\IdeaSubmission;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IdeaStageAdvanced extends Notification
{
    public function __construct(private IdeaSubmission $idea) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('UGV RICH idea update · '.$this->idea->reference)
            ->greeting('Hello '.$this->idea->name.',')
            ->line('Your idea “'.$this->idea->title.'” moved to '.$this->idea->stage_label.'.')
            ->action('Open Innovator Portal', route('innovator.dashboard'));
    }
}
