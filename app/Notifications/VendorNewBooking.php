<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail to the property's vendor when a guest books one of their rooms. */
class VendorNewBooking extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Booking $booking)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b      = $this->booking->loadMissing(['property', 'room']);
        $nights = (int) $b->nights;

        return (new MailMessage())
            ->subject('New booking ' . $b->booking_reference . ' — ' . ($b->property?->name ?? 'your property'))
            ->greeting('New booking received')
            ->line('Property: ' . ($b->property?->name ?? '—'))
            ->line('Room: ' . ($b->room?->name ?? '—') . ' × ' . max(1, (int) ($b->rooms_count ?? 1)))
            ->line('Guest: ' . $b->guest_name . ($b->guest_phone ? ' (' . $b->guest_phone . ')' : ''))
            ->line('Stay: ' . booking_date($b->check_in) . ' → ' . booking_date($b->check_out) . ' (' . $nights . ' ' . ($nights === 1 ? 'night' : 'nights') . ')')
            ->line('Total: ' . ($b->currency ?: 'BDT') . ' ' . number_format((float) ($b->total_amount ?: $b->total_price), 2))
            ->line('Payment: ' . str_replace('_', ' ', (string) $b->payment_method) . ', ' . str_replace('_', ' ', (string) $b->payment_status))
            ->action('Open the booking', route('vendor.bookings.show', $b->booking_reference));
    }
}
