<?php

use App\Services\Booking\VendorSettlement;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every booking now stores its own hotel / platform split (see VendorSettlement):
     * commission on the room price only, taxes passed to the hotel, platform promotions
     * paid by the platform, the hotel's own coupon paid by the hotel.
     *
     *  - vendor_discount_amount: the part of the discount the hotel itself paid for.
     *  - Existing bookings are settled once with the same rule. A booking that already had
     *    a commission keeps the rate it was made at; the others take their listing's rate
     *    as it is today, and keep it from now on.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'vendor_discount_amount')) {
                $table->decimal('vendor_discount_amount', 12, 2)->default(0)->after('vendor_payout_amount');
            }
        });

        VendorSettlement::backfill();

        Cache::forget('finance_kpis_all_all');
        Cache::forget('finance_pnl_chart_' . date('Y'));
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'vendor_discount_amount')) {
                $table->dropColumn('vendor_discount_amount');
            }
        });
    }
};
