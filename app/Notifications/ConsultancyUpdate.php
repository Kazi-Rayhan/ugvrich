<?php

namespace App\Notifications;

use Filament\Notifications\Notification as PanelNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConsultancyUpdate extends Notification implements ShouldQueue, ShouldBeEncrypted
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $message,
        public ?string $url = null,
        public ?string $action = null,
        public bool $staff = false,
        public ?string $salutation = null,
        public ?string $greeting = null,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return $this->staff ? ['database', 'mail'] : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title)
            ->lines(explode("\n\n", $this->message));

        if (isset($this->action, $this->url)) {
            $mail->action($this->action, $this->url);
        }

        if (isset($this->salutation)) {
            $mail->salutation($this->salutation);
        }

        if (isset($this->greeting)) {
            $mail->greeting($this->greeting);
        }

        return $mail;
    }

    public function toDatabase(object $notifiable): array
    {
        return PanelNotification::make()->title($this->title)->body($this->message)->getDatabaseMessage();
    }
}
