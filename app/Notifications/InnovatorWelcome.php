<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InnovatorWelcome extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('innovator.registration_welcome.subject'))
            ->greeting(__('innovator.registration_welcome.greeting', ['name' => $notifiable->name]))
            ->line(__('innovator.registration_welcome.confirmation'))
            ->line(__('innovator.registration_welcome.next_steps'))
            ->action(__('innovator.registration_welcome.dashboard'), route('innovator.dashboard'))
            ->salutation("Regards,  \nDeputy Director(Innovation Wing)  \nUGV RICH");
    }
}
