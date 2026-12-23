<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `bookings.status` and `bookings.booking_status` are twins. The model keeps them equal on
 * every save, but older rows were written before that and differ (for example status
 * "completed" or "pending" with booking_status "confirmed"). Lists, counters, the
 * sidebar badge and the calendar feed that read the twin showed those bookings in the
 * wrong state.
 *
 * `status` is the one availability, cancellation and accounting use, so the twin follows it.
 * Running this again changes nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('bookings', 'booking_status') || ! Schema::hasColumn('bookings', 'status')) {
            return;
        }

        DB::table('bookings')
            ->whereNotNull('status')
            ->where(function ($q) {
                $q->whereNull('booking_status')->orWhereColumn('booking_status', '<>', 'status');
            })
            ->update(['booking_status' => DB::raw('status')]);
    }

    public function down(): void
    {
        // The previous, inconsistent values are not kept.
    }
};
