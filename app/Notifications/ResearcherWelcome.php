<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResearcherWelcome extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('researcher.registration_welcome.subject'))
            ->greeting(__('researcher.registration_welcome.greeting', ['name' => $notifiable->name]))
            ->line(__('researcher.registration_welcome.confirmation'))
            ->line(__('researcher.registration_welcome.next_steps'))
            ->action(__('researcher.registration_welcome.open_portal'), route('researcher.dashboard'));
    }
}
