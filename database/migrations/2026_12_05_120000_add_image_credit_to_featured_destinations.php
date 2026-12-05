<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Credit for a destination photo taken from a free-licence source (e.g. Wikimedia Commons):
 * {author, license, license_url, source, title}. Shown on the public "Photo credits" page,
 * as the licence requires. Empty for photos the site owns.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('featured_destinations', 'image_credit')) {
            Schema::table('featured_destinations', function (Blueprint $table) {
                $table->json('image_credit')->nullable()->after('image_url');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('featured_destinations', 'image_credit')) {
            Schema::table('featured_destinations', function (Blueprint $table) {
                $table->dropColumn('image_credit');
            });
        }
    }
};
