<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * New hotels and rooms no longer get details the admin or vendor never entered:
 * check-in 14:00 / check-out 12:00, "Pets Not Allowed", "1 King Bed", "City View",
 * "Private Balcony", "Non-Smoking", one bathroom, one child. The forms ask for them.
 * Existing rows keep their values.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('checkin_time', 20)->nullable()->default(null)->change();
            $table->string('checkout_time', 20)->nullable()->default(null)->change();
            $table->string('pets_policy', 100)->nullable()->default(null)->change();
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->string('bed_type', 255)->nullable()->default(null)->change();
            $table->string('view_type', 100)->nullable()->default(null)->change();
            $table->string('balcony_type', 100)->nullable()->default(null)->change();
            $table->string('smoking_policy', 50)->nullable()->default(null)->change();
            $table->integer('bathroom_count')->nullable()->default(null)->change();
            $table->integer('max_children')->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('checkin_time', 20)->default('14:00')->change();
            $table->string('checkout_time', 20)->default('12:00')->change();
            $table->string('pets_policy', 100)->nullable()->default('Pets Not Allowed')->change();
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->string('bed_type', 255)->default('1 King Bed')->change();
            $table->string('view_type', 100)->nullable()->default('City View')->change();
            $table->string('balcony_type', 100)->nullable()->default('Private Balcony')->change();
            $table->string('smoking_policy', 50)->default('Non-Smoking')->change();
            $table->integer('bathroom_count')->default(1)->change();
            $table->integer('max_children')->default(1)->change();
        });
    }
};
