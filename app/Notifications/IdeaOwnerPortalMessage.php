<?php

namespace App\Notifications;

use App\Models\IdeaSubmission;
use Illuminate\Notifications\Notification;

class IdeaOwnerPortalMessage extends Notification
{
    public function __construct(private IdeaSubmission $idea, private string $subject) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'idea_id' => $this->idea->id,
            'title' => $this->idea->title,
            'subject' => $this->subject,
        ];
    }
}
