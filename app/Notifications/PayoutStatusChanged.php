<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Payout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a vendor that a payout was paid or rejected. */
class PayoutStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Payout $payout)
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
        $p      = $this->payout;
        $paid   = $p->status === 'paid';
        $amount = 'BDT ' . number_format((float) $p->amount, 2);

        $mail = (new MailMessage())
            ->subject('Payout ' . $p->status . ' — ' . $amount)
            ->line('Your payout of ' . $amount . ' is now ' . $p->status . '.')
            ->line('Method: ' . $p->payment_method . ($p->account_details ? ' (' . $p->account_details . ')' : ''));

        if ($paid && $p->reference_number) {
            $mail->line('Transfer reference: ' . $p->reference_number);
        }
        if (!$paid && $p->notes) {
            $mail->line('Note: ' . $p->notes);
        }

        return $mail->action('Open payouts', route('vendor.payouts.index'));
    }
}
