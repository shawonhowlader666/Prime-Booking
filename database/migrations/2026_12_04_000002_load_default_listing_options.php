<?php

use App\Services\Catalog\CatalogService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Loads the starting choices of the listing-form lists (config/catalog-defaults.php).
 * Only labels missing from a list are added; options admins renamed, hid or created
 * stay as they are. Nothing is selected on any listing. Re-run any time with
 * `php artisan catalog:defaults`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('catalog_options')) {
            app(CatalogService::class)->loadDefaults();
        }
    }

    public function down(): void
    {
        // Options may already be chosen on listings; they are kept.
    }
};
