<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A guest rating published on another booking site, shown with its source name and link
 * (e.g. "7.8 Very good · 434 reviews on Agoda") until the listing has reviews of its own.
 * Only numbers and the source's own label are stored; review texts are never copied.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (!Schema::hasColumn('properties', 'external_rating_source')) {
                $table->string('external_rating_source', 60)->nullable()->after('location_score');
                $table->decimal('external_rating_score', 3, 1)->nullable()->after('external_rating_source');
                $table->string('external_rating_label', 40)->nullable()->after('external_rating_score');
                $table->unsignedInteger('external_rating_count')->nullable()->after('external_rating_label');
                $table->string('external_rating_url', 500)->nullable()->after('external_rating_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            foreach (['external_rating_source', 'external_rating_score', 'external_rating_label', 'external_rating_count', 'external_rating_url'] as $col) {
                if (Schema::hasColumn('properties', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
