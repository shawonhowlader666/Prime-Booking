<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a guest gets with a room offer besides the bed (e.g. Parking, Welcome drink, Express check-in).
 * rooms.rate_inclusions belongs to the room's base rate; room_rate_plans.inclusions to each extra offer.
 * Both hold labels from the "Rate inclusions" option list.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('rooms', 'rate_inclusions')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->json('rate_inclusions')->nullable()->after('breakfast_included');
            });
        }
        if (!Schema::hasColumn('room_rate_plans', 'inclusions')) {
            Schema::table('room_rate_plans', function (Blueprint $table) {
                $table->json('inclusions')->nullable()->after('meal_plan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('room_rate_plans', 'inclusions')) {
            Schema::table('room_rate_plans', fn (Blueprint $table) => $table->dropColumn('inclusions'));
        }
        if (Schema::hasColumn('rooms', 'rate_inclusions')) {
            Schema::table('rooms', fn (Blueprint $table) => $table->dropColumn('rate_inclusions'));
        }
    }
};
