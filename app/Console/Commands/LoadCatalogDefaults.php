<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Catalog\CatalogService;
use Illuminate\Console\Command;

/**
 * Adds the standard choices of config/catalog-defaults.php that are missing from the lists.
 * Never edits, hides or removes an option, so it is safe to run at any time.
 */
class LoadCatalogDefaults extends Command
{
    protected $signature = 'catalog:defaults';

    protected $description = 'Add the standard listing-form choices that are missing from the lists';

    public function handle(CatalogService $catalog): int
    {
        $this->info('Standard options added: ' . $catalog->loadDefaults());

        return self::SUCCESS;
    }
}
