<?php

namespace App\Console\Commands;

use App\Services\Trips\TripBookingService;
use Illuminate\Console\Command;

class ProcessTrips extends Command
{
    protected $signature = 'trips:process';

    protected $description = 'Trip Board: release seats not paid or answered in time, and close departed trips';

    public function handle(TripBookingService $trips): int
    {
        $done = $trips->process();
        $this->info("Released {$done['released']} booking(s), closed {$done['closed']} trip(s).");

        return self::SUCCESS;
    }
}
