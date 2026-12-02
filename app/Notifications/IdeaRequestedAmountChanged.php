<?php

namespace App\Notifications;

use App\Models\IdeaSubmission;
use Illuminate\Notifications\Notification;

class IdeaRequestedAmountChanged extends Notification
{
    public function __construct(private IdeaSubmission $idea, private ?int $previous, private int $amount, private ?string $item = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'idea_id' => $this->idea->id,
            'title' => $this->idea->title,
            'previous_paisa' => $this->previous,
            'amount_paisa' => $this->amount,
            'item' => $this->item,
        ];
    }
}
