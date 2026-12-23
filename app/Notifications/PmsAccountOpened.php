<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The hotel owner's link to choose a password for Prime PMS. Encrypted in the queue: the link is a key. */
class PmsAccountOpened extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $hotel,
        private readonly string $owner,
        private readonly string $link,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject("Prime PMS account for {$this->hotel}")
            ->greeting("Hello {$this->owner},")
            ->line("The hotel management account of {$this->hotel} is ready.")
            ->line('Choose your password to sign in. The link works once and for a short time.')
            ->action('Choose password', $this->link)
            ->line('If the link has expired, use "Forgot password" on the sign-in page with this e-mail address.');
    }
}
