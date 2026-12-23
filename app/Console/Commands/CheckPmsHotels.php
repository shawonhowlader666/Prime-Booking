<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PmsHotel;
use App\Services\Pms\HotelAccounts;
use App\Services\Pms\PmsClient;
use Illuminate\Console\Command;

class CheckPmsHotels extends Command
{
    protected $signature = 'pms:check';

    protected $description = 'Read the live status of every hotel from the PMS';

    public function handle(PmsClient $client, HotelAccounts $accounts): int
    {
        if (! $client->isConfigured() || ! PmsHotel::where('state', '!=', PmsHotel::DRAFT)->exists()) {
            return self::SUCCESS;
        }

        try {
            $this->info($accounts->refreshAll() . ' hotels updated.');
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
