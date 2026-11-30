<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Receipt e-mailed to the guest once a booking's payment is recorded as paid. */
class PaymentReceipt extends Notification implements ShouldQueue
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
        $b   = $this->booking->loadMissing('property');
        $txn = PaymentTransaction::where('booking_id', $b->id)->latest('id')->value('txn_id');

        $mail = (new MailMessage())
            ->subject('Payment receipt — booking ' . $b->booking_reference)
            ->greeting('Thank you, ' . $b->guest_name)
            ->line('We received your payment for booking ' . $b->booking_reference . '.')
            ->line('Property: ' . ($b->property?->name ?? '—'))
            ->line('Stay: ' . booking_date($b->check_in) . ' → ' . booking_date($b->check_out))
            ->line('Amount paid: ' . ($b->currency ?: 'BDT') . ' ' . number_format((float) ($b->total_amount ?: $b->total_price), 2))
            ->line('Payment method: ' . str_replace('_', ' ', (string) $b->payment_method));

        if ($txn && !str_starts_with((string) $txn, 'NOID-')) {
            $mail->line('Transaction ID: ' . $txn);
        }

        $phone = support_phone();

        return $mail->line('Keep this e-mail as your receipt.' . ($phone !== '' ? ' Questions: ' . $phone . '.' : ''));
    }
}
