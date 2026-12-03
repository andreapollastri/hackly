<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

class EmailAuthenticationCode extends Notification
{
    use Queueable;

    public function __construct(
        #[SensitiveParameter] public readonly string $code,
        public readonly int $minutes,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Hackly sign-in code')
            ->greeting('Your sign-in code')
            ->line('Enter this code to finish signing in to Hackly:')
            ->line('**'.$this->code.'**')
            ->line("It expires in {$this->minutes} minutes and works once.")
            ->line('If you did not try to sign in, change your password: someone knows it.');
    }
}
