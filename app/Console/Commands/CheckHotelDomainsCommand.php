<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Support\HotelDomain;
use Illuminate\Console\Command;

class CheckHotelDomainsCommand extends Command
{
    protected $signature = 'pms:check-domains';

    protected $description = 'See which hotels can be reached on their own web address';

    public function handle(): int
    {
        Hotel::whereNotNull('domain')->whereNull('archived_at')
            ->eachById(fn (Hotel $hotel) => $this->line($hotel->domain.': '.(HotelDomain::check($hotel) ? 'works' : 'does not work')));

        return self::SUCCESS;
    }
}
