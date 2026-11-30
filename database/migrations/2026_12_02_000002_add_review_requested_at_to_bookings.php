<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the "how was your stay" e-mail went out, so each booking gets it once. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings') && ! Schema::hasColumn('bookings', 'review_requested_at')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->timestamp('review_requested_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'review_requested_at')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropColumn('review_requested_at');
            });
        }
    }
};
