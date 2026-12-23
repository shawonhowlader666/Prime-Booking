<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\StaffLeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a staff member that their leave was approved, rejected or cancelled by the office. */
class StaffLeaveDecided extends Notification implements ShouldQueue
{
    use Queueable;

    // The status is copied: the request may change again before the queue sends this mail.
    public function __construct(public readonly StaffLeaveRequest $leave, public readonly string $status)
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
        $leave = $this->leave;
        $mail  = (new MailMessage())
            ->subject("Leave {$this->status}: {$leave->period()}")
            ->greeting("Hello {$leave->member->name},")
            ->line("Your {$leave->type->name} for {$leave->period()} ({$leave->days} day(s)) is {$this->status}.");

        if ($this->status === 'rejected' && $leave->decision_note) {
            $mail->line('Reason: ' . $leave->decision_note);
        }

        return $leave->member->user?->isAdmin() ? $mail->action('Open My Workspace', route('admin.my.index')) : $mail;
    }
}
