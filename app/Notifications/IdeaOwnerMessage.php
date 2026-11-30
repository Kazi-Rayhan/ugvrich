<?php

namespace App\Notifications;

use App\Models\IdeaSubmission;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IdeaOwnerMessage extends Notification
{
    public function __construct(private IdeaSubmission $idea, private string $subject, private string $body) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->subject)->greeting('UGV RICH Innovation Wing')
            ->line($this->idea->reference.' · '.$this->idea->title);

        foreach (preg_split('/\R/', $this->body, -1, PREG_SPLIT_NO_EMPTY) as $line) {
            $mail->line($line);
        }

        if ($this->idea->user_id) {
            $mail->action('Open My Ideas', route('innovator.ideas.show', $this->idea));
        }

        return $mail;
    }
}
