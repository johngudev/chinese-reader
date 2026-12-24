<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The intro email sent once, when a user registers.
 * The copy is in resources/views/emails/welcome*.blade.php.
 */
class WelcomeEmail extends Notification
{
    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->from(config('mail.from.address'), "Let's Read Chinese")
            ->subject("Welcome to Let's Read Chinese")
            ->view(['emails.welcome', 'emails.welcome-text']);
    }
}
