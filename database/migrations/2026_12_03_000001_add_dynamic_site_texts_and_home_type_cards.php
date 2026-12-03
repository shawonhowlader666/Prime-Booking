<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moves the last fixed texts into admin settings with the values the site shows today,
 * so nothing changes on screen but everything can be edited:
 *  - support hours ("24/7"), transfer hours ("24/7"),
 *  - the footer developer credit (name, title, phone given by the owner, 2026-12-03),
 *  - the six home "Browse by Property Type" cards (label, picture, order) as
 *    property-type meta in Listing options.
 *
 * Existing values are never overwritten; re-running is a no-op.
 */
return new class extends Migration
{
    private const SETTINGS = [
        'support_hours'   => ['24/7', 'Support hours (e.g. 24/7 or 9 AM–10 PM)'],
        'transfer_hours'  => ['24/7', 'Airport transfer service hours'],
        'developer_name'  => ['Shawon Howlader', 'Footer credit: developer name'],
        'developer_title' => ['Software Engineer', 'Footer credit: developer title'],
        'developer_phone' => ['+8801606352642', 'Footer credit: developer phone'],
    ];

    /** Home cards as they were hard-coded in home.blade.php. */
    private const HOME_CARDS = [
        'hotel'     => ['Hotels', 1],
        'resort'    => ['Resorts', 2],
        'houseboat' => ['Ships & Houseboats', 3],
        'homestay'  => ['Cottages & Homestays', 4],
        'apartment' => ['Apartments', 5],
        'villa'     => ['Villas', 6],
    ];

    public function up(): void
    {
        if (Schema::hasTable('site_settings')) {
            foreach (self::SETTINGS as $key => [$value, $label]) {
                if (! DB::table('site_settings')->where('key', $key)->exists()) {
                    DB::table('site_settings')->insert([
                        'key' => $key, 'group' => 'company', 'value' => $value, 'type' => 'text',
                        'label' => $label, 'is_public' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        if (Schema::hasTable('catalog_options') && Schema::hasColumn('catalog_options', 'meta')) {
            foreach (self::HOME_CARDS as $slug => [$label, $order]) {
                $row = DB::table('catalog_options')->where('group', 'property_type')->where('slug', $slug)->first();
                if (! $row) {
                    continue;
                }
                $meta = json_decode((string) $row->meta, true) ?: [];
                if (array_key_exists('home_card', $meta)) {
                    continue;
                }
                $meta += [
                    'home_card'  => true,
                    'home_label' => $label,
                    'home_order' => $order,
                    'home_image' => '/images/pb/property-types/' . $slug . '.jpg',
                ];
                DB::table('catalog_options')->where('id', $row->id)->update(['meta' => json_encode($meta)]);
            }
        }
    }

    public function down(): void
    {
        // Settings and card meta are admin data from now on; nothing to undo.
    }
};
