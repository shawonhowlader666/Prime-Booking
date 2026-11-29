<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Catalog\CatalogService;
use Illuminate\Console\Command;

/**
 * Registers every option value existing listings already use.
 * Never edits or removes an option, so it is safe to run at any time.
 */
class SyncCatalogOptions extends Command
{
    protected $signature = 'catalog:sync';

    protected $description = 'Register the option values existing hotels and rooms already use';

    public function handle(CatalogService $catalog): int
    {
        $added = $catalog->sync();
        $this->info("Catalog options added: {$added}");

        return self::SUCCESS;
    }
}
