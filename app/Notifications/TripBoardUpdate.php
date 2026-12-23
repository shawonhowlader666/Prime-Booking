<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** One Trip Board e-mail: what happened, and where to look. */
class TripBoardUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $subject, public readonly string $line, public readonly string $url)
    {
        $this->afterCommit();
    }

    /** A mail problem must never undo or hide a booking that was already saved. */
    public static function send(?User $user, string $subject, string $line, string $url): void
    {
        if (! $user || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        try {
            $user->notify(new self($subject, $line, $url));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())->subject($this->subject . ' | Prime Booking')->line($this->line)->action('Open Trip Board', $this->url);
    }
}
