<?php

use App\Services\Catalog\CatalogService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the choices appended to config/catalog-defaults.php after the first load
 * (rooftop / infinity pool, tennis court, twin-bed layouts, jacuzzi ...).
 * Only missing labels are added.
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
