<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Review;
use App\Notifications\ReviewRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * E-mails "how was your stay" once to guests who checked out in the last two weeks, held an
 * account (reviews need a signed-in stay), were not cancelled or refunded and have not
 * reviewed the property yet.
 */
class RequestReviews extends Command
{
    protected $signature = 'bookings:request-reviews {--days=14 : Only stays that ended within this many days}';

    protected $description = 'E-mail a review request to guests after check-out (once per booking)';

    public function handle(): int
    {
        $sent = 0;

        Booking::query()
            ->whereNull('review_requested_at')
            ->whereNotNull('user_id')
            ->whereIn('status', ['confirmed', 'completed', 'checked_out'])
            ->whereNotIn('payment_status', ['refunded', 'refund_pending'])
            ->whereDate('check_out', '<=', now()->toDateString())
            ->whereDate('check_out', '>=', now()->subDays(max(1, (int) $this->option('days')))->toDateString())
            ->with('property')
            ->chunkById(100, function ($bookings) use (&$sent) {
                foreach ($bookings as $booking) {
                    $reviewed = Review::where('property_id', $booking->property_id)->where('user_id', $booking->user_id)->exists();
                    if (!$reviewed && filter_var($booking->guest_email, FILTER_VALIDATE_EMAIL)) {
                        Notification::route('mail', $booking->guest_email)->notify(new ReviewRequest($booking));
                        $sent++;
                    }
                    // Marked either way: a guest who already reviewed is never asked later.
                    $booking->forceFill(['review_requested_at' => now()])->saveQuietly();
                }
            });

        $this->info("Review requests sent: {$sent}");

        return self::SUCCESS;
    }
}
