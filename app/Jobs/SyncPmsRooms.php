<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\PmsHotel;
use App\Services\Pms\HotelAccounts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Sends a hotel's room types to its PMS. Retries are kept in the database, see pms:deliver. */
class SyncPmsRooms implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $pmsHotelId)
    {
    }

    public function handle(HotelAccounts $accounts): void
    {
        $hotel = PmsHotel::find($this->pmsHotelId);
        if ($hotel?->rooms_pending) {
            $accounts->sendRooms($hotel);
        }
    }
}
