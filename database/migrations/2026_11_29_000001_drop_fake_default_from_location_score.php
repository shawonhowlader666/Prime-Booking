<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * location_score used to default to 8.8, so every new listing showed an
 * "8.8 Location score" nobody had entered. New listings now start with no
 * score until the admin or vendor sets one. Existing values are left alone:
 * a real 8.8 cannot be told apart from the old default here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('properties', 'location_score')) {
            return;
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('location_score', 3, 1)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('properties', 'location_score')) {
            return;
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->decimal('location_score', 3, 1)->default(8.8)->change();
        });
    }
};
