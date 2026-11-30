<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\CatalogOption;
use App\Services\Catalog\CatalogService;
use Illuminate\Console\Command;

/**
 * Removes listing options nobody uses: not chosen on any hotel or room, and not one of
 * the standard choices in config/catalog-defaults.php. Property types and the built-in
 * photo tabs are never touched. Shows what it would remove unless --force is given.
 */
class PruneCatalogOptions extends Command
{
    protected $signature = 'catalog:prune {--force : Delete instead of only listing}';

    protected $description = 'Remove listing options that no hotel or room uses and that are not standard choices';

    /** Lists whose options are kept whatever their use (search tabs, gallery keys). */
    private const PROTECTED_GROUPS = [CatalogOption::PROPERTY_TYPE, CatalogOption::GALLERY_CATEGORY];

    public function handle(CatalogService $catalog): int
    {
        $removed = 0;
        foreach (array_keys(CatalogOption::GROUPS) as $group) {
            if (in_array($group, self::PROTECTED_GROUPS, true)) {
                continue;
            }

            $usage = $catalog->usage($group);
            foreach ($catalog->all($group) as $option) {
                if (($usage[$option->id] ?? 0) > 0 || $catalog->isStandard($group, $option->slug)) {
                    continue;
                }

                $this->line("  {$group}: {$option->label}");
                if ($this->option('force')) {
                    $option->delete();
                }
                $removed++;
            }
        }

        $catalog->flush();
        $this->info(($this->option('force') ? 'Removed' : 'Would remove') . " {$removed} unused option(s)." . ($this->option('force') ? '' : ' Run with --force to delete.'));

        return self::SUCCESS;
    }
}
