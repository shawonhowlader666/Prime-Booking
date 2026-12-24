<?php

namespace App\Console\Commands;

use App\Models\SmsMessage;
use App\Services\Trips\TripBookingService;
use Illuminate\Console\Command;

class ProcessTrips extends Command
{
    protected $signature = 'trips:process';

    protected $description = 'Trip Board: release seats not paid or answered in time, close departed trips, send reminders and waiting text messages';

    public function handle(TripBookingService $trips): int
    {
        $done = $trips->process();
        $this->info("Released {$done['released']} booking(s), closed {$done['closed']} trip(s), reminded {$done['reminded']} passenger(s), sent " . SmsMessage::deliverWaiting() . ' waiting text message(s).');

        return self::SUCCESS;
    }
}
