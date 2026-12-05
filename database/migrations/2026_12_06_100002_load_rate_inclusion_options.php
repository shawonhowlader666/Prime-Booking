<?php

use App\Services\Catalog\CatalogService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Loads the new "Rate inclusions" choices from config/catalog-defaults.php.
 * Only missing labels are added, so admin edits are never overwritten.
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
