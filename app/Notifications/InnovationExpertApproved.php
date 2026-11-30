<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InnovationExpertApproved extends Notification
{
    public function __construct(
        private string $reference,
        private ?string $setupUrl,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your UGV RICH Innovation Expert application was approved')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your application '.$this->reference.' was approved.')
            ->line('Sign-in email: '.$notifiable->email)
            ->line($this->setupUrl ? 'Set your password using the secure link below.' : 'Use your existing UGV RICH password.')
            ->action($this->setupUrl ? 'Set your password' : 'Open Innovation Expert dashboard', $this->setupUrl ?? route('innovation.experts.dashboard'))
            ->line('Sign in at '.route('login').'.');
    }
}
