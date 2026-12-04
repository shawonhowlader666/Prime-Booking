<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Account notice (not marketing): some of the guest's reward points lapse soon.
 * Sent once per lot, so the guest is never told twice about the same points.
 */
class RewardPointsExpiring extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $points,
        public readonly Carbon $expiresAt,
        public readonly float $value,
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
        $points = number_format($this->points);

        return (new MailMessage())
            ->subject("{$points} reward points expire on " . $this->expiresAt->format('d M Y'))
            ->greeting('Your reward points are about to expire')
            ->line("{$points} of your points (worth ৳" . number_format($this->value, 2) . ') expire on ' . $this->expiresAt->format('d M Y') . '.')
            ->line('Use them on a hotel booking, or request a cash payout, before that date.')
            ->action('See my rewards', route('cashback'));
    }
}
