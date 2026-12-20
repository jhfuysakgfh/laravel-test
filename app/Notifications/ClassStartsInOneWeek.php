<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClassStartsInOneWeek extends Notification
{
    public function __construct(public readonly string $message) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your classes start in one week')
            ->view(['mail.class-start-html', 'mail.class-start'], [
                'message' => $this->message,
                'dashboardUrl' => route('student.dashboard'),
            ]);
    }
}
