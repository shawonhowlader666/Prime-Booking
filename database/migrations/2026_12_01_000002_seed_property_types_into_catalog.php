<?php

use App\Services\Property\PropertyFormService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Property types become an admin list (Admin → CMS → Listing options → Property types).
 * It starts with exactly the types the hotel form already offered, under the same keys
 * listings store and search filters read, so nothing changes until an admin edits it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('catalog_options')) {
            return;
        }

        $sort = 0;
        foreach (PropertyFormService::LEGACY_TYPES as $key => $label) {
            $sort += 10;
            $exists = DB::table('catalog_options')->where('group', 'property_type')->where('slug', $key)->exists();
            if (! $exists) {
                DB::table('catalog_options')->insert([
                    'group' => 'property_type', 'label' => $label, 'slug' => $key, 'icon' => null,
                    'sort_order' => $sort, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Admin edits to the list are kept.
    }
};
