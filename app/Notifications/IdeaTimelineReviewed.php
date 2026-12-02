<?php

namespace App\Notifications;

use App\Models\IdeaSubmission;
use Illuminate\Notifications\Notification;

class IdeaTimelineReviewed extends Notification
{
    public function __construct(private IdeaSubmission $idea, private bool $verified = false) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['idea_id' => $this->idea->id, 'title' => $this->idea->title, 'verified' => $this->verified];
    }
}
