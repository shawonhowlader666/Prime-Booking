<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Home page promotion cards are managed from Admin → Promotions.
 *
 * New fields:
 *  - layout          card design: split | brand | cover | deal
 *  - highlight       offer line; [text] is emphasised; live tokens {min_price}, {max_discount}, {package_count}
 *  - fine_print      small print at the bottom ("T&Cs apply")
 *  - icon_secondary  Font Awesome icon inside the badge pill
 *  - extra           JSON with per-card styling details
 *
 * When the table is empty, the six cards the home page used to hard-code are
 * inserted as editable rows. Offer numbers that had nothing behind them are not
 * copied: prices and discounts are now computed live from listings, and the
 * flight and third-party brand cards point at what the site really sells.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            if (!Schema::hasColumn('promotions', 'layout')) {
                $table->string('layout', 20)->default('split')->after('type');
            }
            if (!Schema::hasColumn('promotions', 'highlight')) {
                $table->string('highlight', 120)->nullable()->after('subtitle');
            }
            if (!Schema::hasColumn('promotions', 'fine_print')) {
                $table->string('fine_print', 80)->nullable()->after('highlight');
            }
            if (!Schema::hasColumn('promotions', 'icon_secondary')) {
                $table->string('icon_secondary', 60)->nullable()->after('icon');
            }
            if (!Schema::hasColumn('promotions', 'extra')) {
                $table->json('extra')->nullable()->after('badge_bg');
            }
        });

        // Font Awesome class names do not fit the old 10-character emoji column.
        Schema::table('promotions', function (Blueprint $table) {
            $table->string('icon', 60)->nullable()->change();
        });

        if (DB::table('promotions')->count() > 0) {
            return;
        }

        $now = now();
        $rows = [
            // Flights & Activities Promotions
            [
                'type' => 'general', 'layout' => 'split', 'sort_order' => 1,
                'title' => 'Ready, Set, Go!', 'badge_text' => 'Worldwide', 'icon' => 'fa-solid fa-plane', 'icon_secondary' => 'fa-solid fa-globe',
                'highlight' => 'Airport [transfers]', 'subtitle' => "Prices That'll Surprise You!", 'fine_print' => 'T&Cs apply',
                'cta_link' => '/transfers', 'image_url' => 'https://images.unsplash.com/photo-1488646953014-85cb44e25828?auto=format&fit=crop&w=400&q=80',
                'bg_color' => '#7c3aed', 'bg_color_end' => '#6366f1', 'badge_bg' => '#e02474', 'text_color' => '#ffffff',
                'extra' => ['icon_rotate' => -45, 'image_filter' => 'brightness(1.05)', 'image_overlay' => 'linear-gradient(90deg, rgba(255,255,255,0) 60%, rgba(124, 58, 237, 0.4) 100%)', 'highlight_size' => 17, 'highlight_line_height' => 1.2, 'left_bg' => '#cce7ff', 'icon_shadow' => 'rgba(224, 36, 116, 0.4)'],
            ],
            [
                'type' => 'general', 'layout' => 'split', 'sort_order' => 2, 'target_city' => "Cox's Bazar",
                'title' => "Cox's Bazar Stays", 'badge_text' => 'Top Destination', 'icon' => 'fa-solid fa-plane-departure', 'icon_secondary' => 'fa-solid fa-tag',
                'highlight' => 'From [{min_price}]', 'subtitle' => 'Beach resorts & hotels', 'fine_print' => 'T&Cs apply',
                'cta_link' => "/search?destination=Cox%27s+Bazar", 'image_url' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=400&q=80',
                'bg_color' => '#0284c7', 'bg_color_end' => '#0369a1', 'badge_bg' => '#0284c7', 'text_color' => '#ffffff',
                'extra' => ['highlight_size' => 16, 'icon_shadow' => 'rgba(2, 132, 199, 0.4)'],
            ],
            [
                'type' => 'activities', 'layout' => 'split', 'sort_order' => 3,
                'title' => 'Sajek & Sylhet Tours', 'badge_text' => 'Activities', 'icon' => 'fa-solid fa-compass', 'icon_secondary' => 'fa-solid fa-mountain',
                'highlight' => '[{package_count}] tour packages', 'subtitle' => 'Guided Scenic Trips', 'fine_print' => 'T&Cs apply',
                'cta_link' => '/tour-packages', 'image_url' => 'https://images.unsplash.com/photo-1552733407-5d5c46c3bb3b?auto=format&fit=crop&w=400&q=80',
                'bg_color' => '#059669', 'bg_color_end' => '#047857', 'badge_bg' => '#059669', 'text_color' => '#ffffff',
                'extra' => ['highlight_size' => 16, 'icon_shadow' => 'rgba(5, 150, 105, 0.4)'],
            ],
            // Properties we think you'll like
            [
                'type' => 'accommodation', 'layout' => 'brand', 'sort_order' => 1,
                'title' => 'Discover Top Hotels', 'badge_text' => 'Flagship Store', 'icon' => 'fa-solid fa-store', 'cta_text' => 'PRIME',
                'subtitle' => 'Explore Deals Across Bangladesh', 'fine_print' => 'T&Cs apply',
                'cta_link' => '/search', 'image_url' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=400&q=80',
                'bg_color' => '#242c38', 'bg_color_end' => null, 'badge_bg' => '#fef08a', 'text_color' => '#ffffff',
                'extra' => ['badge_color' => '#854d0e', 'brand_suffix' => 'Hotels'],
            ],
            [
                'type' => 'accommodation', 'layout' => 'cover', 'sort_order' => 2,
                'title' => "Prime's Top Stays!", 'badge_text' => 'Flagship Deals', 'fine_print' => 'T&Cs apply',
                'cta_link' => '/search', 'image_url' => 'https://images.unsplash.com/photo-1519501025264-65ba15a82390?auto=format&fit=crop&w=600&q=80',
                'bg_color' => '#0f172a', 'bg_color_end' => null, 'badge_bg' => '#fde047', 'text_color' => '#ffffff',
                'extra' => null,
            ],
            [
                'type' => 'accommodation', 'layout' => 'deal', 'sort_order' => 3,
                'title' => 'Last Minute Deals', 'badge_text' => 'Secret Deals', 'icon' => 'fa-solid fa-fire',
                'highlight' => 'Up to {max_discount} OFF', 'subtitle' => "Book Tonight's Best", 'fine_print' => 'T&Cs apply',
                'cta_link' => '/deals', 'image_url' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=400&q=80',
                'bg_color' => '#b91c1c', 'bg_color_end' => '#7f1d1d', 'badge_bg' => '#fee2e2', 'text_color' => '#ffffff',
                'extra' => ['badge_color' => '#991b1b', 'highlight_fallback' => "Today's best prices"],
            ],
        ];

        foreach ($rows as $row) {
            $row['extra'] = $row['extra'] === null ? null : json_encode($row['extra']);
            DB::table('promotions')->insert($row + [
                'is_active' => true, 'is_featured' => false, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table) {
            foreach (['layout', 'highlight', 'fine_print', 'icon_secondary', 'extra'] as $col) {
                if (Schema::hasColumn('promotions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
