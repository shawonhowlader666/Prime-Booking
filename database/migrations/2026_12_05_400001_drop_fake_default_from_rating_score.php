<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * rating_score used to default to 8.5, so a new listing with no review carried an
 * "8.5" that the search suggestions and the map API showed as a guest score.
 * A listing now starts at 0 and gets its score from approved reviews
 * (Review::syncPropertyRating). Rows that have no review are set to 0 as well.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('properties', 'rating_score')) {
            return;
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('rating_score', 3, 1)->default(0)->change();
        });

        if (Schema::hasColumn('properties', 'total_reviews')) {
            DB::table('properties')
                ->where(fn ($q) => $q->whereNull('total_reviews')->orWhere('total_reviews', 0))
                ->where('rating_score', '!=', 0)
                ->update(['rating_score' => 0]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('properties', 'rating_score')) {
            return;
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('rating_score', 3, 1)->default(8.5)->change();
        });
    }
};
