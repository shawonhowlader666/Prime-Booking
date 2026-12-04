<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** E-mail to a property's vendor when a guest writes to the property. */
class GuestMessageReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Message $guestMessage)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return filter_var($notifiable->email ?? null, FILTER_VALIDATE_EMAIL) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = $this->guestMessage->loadMissing(['sender:id,name', 'property:id,name']);

        return (new MailMessage())
            ->subject('New guest message — ' . ($m->property?->name ?? 'your property'))
            ->greeting('A guest wrote to you')
            ->line('Property: ' . ($m->property?->name ?? '—'))
            ->line('From: ' . ($m->sender?->name ?? 'Guest'))
            ->line('Subject: ' . $m->subject)
            ->line('"' . Str::limit((string) $m->message, 300) . '"')
            ->action('Reply to the guest', route('vendor.messages.index'))
            ->line('Please reply from your vendor panel. Guests see your answer in their account.');
    }
}
