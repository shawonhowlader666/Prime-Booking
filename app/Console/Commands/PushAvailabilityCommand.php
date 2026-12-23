<?php

namespace App\Console\Commands;

use App\Jobs\PushAvailability;
use App\Models\Hotel;
use App\Services\PrimeBooking\AvailabilitySync;
use Illuminate\Console\Command;

class PushAvailabilityCommand extends Command
{
    protected $signature = 'pms:push-availability';

    protected $description = 'Send free rooms of every connected hotel to Prime Booking';

    public function handle(AvailabilitySync $sync): int
    {
        Hotel::whereNotNull('prime_booking_property_id')->whereNull('archived_at')
            ->eachById(fn (Hotel $hotel) => $sync->isLinked($hotel) ? PushAvailability::dispatch($hotel->id) : null);

        return self::SUCCESS;
    }
}
