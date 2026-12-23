<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Pms\BookingSync;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Sends one booking to the hotel's PMS. Retries are kept in the database, see pms:deliver. */
class DeliverPmsBooking implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $bookingId)
    {
    }

    public function handle(BookingSync $sync): void
    {
        $sync->deliver($this->bookingId);
    }
}
