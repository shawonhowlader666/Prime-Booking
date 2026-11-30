<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Asks a guest who has checked out to review the property (reviews need a signed-in stay). */
class ReviewRequest extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Booking $booking)
    {
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b   = $this->booking->loadMissing('property');
        $p   = $b->property;
        $url = $p && $p->slug ? route('hotel.show', $p->slug) : route('hotels.show', $b->property_id);

        return (new MailMessage())
            ->subject('How was your stay at ' . ($p?->name ?? 'your hotel') . '?')
            ->greeting('Hello ' . $b->guest_name)
            ->line('You stayed at ' . ($p?->name ?? 'the property') . ' from ' . booking_date($b->check_in) . ' to ' . booking_date($b->check_out) . '.')
            ->line('A short review helps other travellers choose. Sign in with this e-mail address to write it.')
            ->action('Write a review', $url . '#reviews');
    }
}
