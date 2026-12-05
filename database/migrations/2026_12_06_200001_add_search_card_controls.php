<?php

use App\Services\Catalog\CatalogService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Search result card controls, set in the property form by admin or vendor.
 * - properties.card_hidden: keys of card parts the listing does not show (see Property::CARD_PARTS). Null = show all.
 * - properties.card_deal_badge: deal label at the foot of the card (e.g. "VIP Deals"), from the "Deal badges" list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (!Schema::hasColumn('properties', 'card_hidden')) {
                $table->json('card_hidden')->nullable()->after('ribbon_badge');
            }
            if (!Schema::hasColumn('properties', 'card_deal_badge')) {
                $table->string('card_deal_badge', 60)->nullable()->after('ribbon_badge');
            }
        });

        if (Schema::hasTable('catalog_options')) {
            app(CatalogService::class)->loadDefaults();
        }
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            foreach (['card_hidden', 'card_deal_badge'] as $col) {
                if (Schema::hasColumn('properties', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
