<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The hotel owner's link to choose a password for the hotel's software. Encrypted in the queue: the link is a key. */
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
            ->from(config('mail.from.address'), $this->hotel)
            ->subject("{$this->hotel}: your hotel management account")
            // Its own page, because the shared mail layout carries the Prime Booking name.
            ->view('emails.pms-account', ['hotel' => $this->hotel, 'owner' => $this->owner, 'link' => $this->link]);
    }
}
