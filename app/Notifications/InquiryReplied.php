<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sends the property's or the support team's answer to the guest who asked. */
class InquiryReplied extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Inquiry $inquiry)
    {
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inquiry = $this->inquiry->loadMissing('property');
        $about   = $inquiry->property?->name ?: ($inquiry->subject ?: ($inquiry->service_type ?: 'your enquiry'));

        return (new MailMessage())
            ->subject('Reply to your enquiry — ' . $about)
            ->greeting('Hello ' . $inquiry->name)
            ->line('You asked:')
            ->line('"' . trim((string) $inquiry->message) . '"')
            ->line('Our reply:')
            ->line(trim((string) $inquiry->reply));
    }

    /** Record the answer and e-mail it to the guest when an address is known. */
    public static function answer(Inquiry $inquiry, string $reply, ?int $repliedBy): bool
    {
        $inquiry->update([
            'reply'      => $reply,
            'status'     => 'answered',
            'replied_at' => now(),
            'replied_by' => $repliedBy,
        ]);

        if (! filter_var((string) $inquiry->email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            \Illuminate\Support\Facades\Notification::route('mail', $inquiry->email)->notify(new self($inquiry));

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Inquiry reply e-mail failed for inquiry {$inquiry->id}: " . $e->getMessage());

            return false;
        }
    }
}
