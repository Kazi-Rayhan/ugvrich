<?php

namespace App\Notifications;

use App\Models\IdeaSubmission;
use Illuminate\Notifications\Notification;

class IdeaApproved extends Notification
{
    public function __construct(private IdeaSubmission $idea, private bool $agreementSigned = false) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['idea_id' => $this->idea->id, 'title' => $this->idea->title, 'agreement_signed' => $this->agreementSigned];
    }
}
