<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Property types carry their search settings: which search-bar tabs list them and whether
 * they count as an "entire home". Until now both lived in a fixed list in PropertyRepository,
 * so a type an admin added could never be found through a tab or the "Entire homes" box.
 *
 * The nine types the hotel form already offered get exactly the grouping the code used,
 * so search results do not change until an admin edits a type
 * (Admin → CMS → Listing options → Property types).
 */
return new class extends Migration
{
    /** Grouping the old PropertyRepository::resolveTypeAliases() / entire_home filter applied. */
    private const CURRENT = [
        'apartment'  => ['search_tabs' => ['homes'], 'entire_home' => true],
        'villa'      => ['search_tabs' => ['homes'], 'entire_home' => true],
        'homestay'   => ['search_tabs' => ['homes', 'homestay'], 'entire_home' => true],
        'guesthouse' => ['search_tabs' => ['homestay'], 'entire_home' => false],
        'cottage'    => ['search_tabs' => ['homestay'], 'entire_home' => false],
        'houseboat'  => ['search_tabs' => ['tanguar_houseboat'], 'entire_home' => false],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('catalog_options')) {
            return;
        }

        if (! Schema::hasColumn('catalog_options', 'meta')) {
            Schema::table('catalog_options', function (Blueprint $table) {
                $table->json('meta')->nullable()->after('icon');
            });
        }

        foreach (self::CURRENT as $key => $meta) {
            DB::table('catalog_options')
                ->where('group', 'property_type')
                ->where('slug', $key)
                ->whereNull('meta')
                ->update(['meta' => json_encode($meta)]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('catalog_options') && Schema::hasColumn('catalog_options', 'meta')) {
            Schema::table('catalog_options', function (Blueprint $table) {
                $table->dropColumn('meta');
            });
        }
    }
};
