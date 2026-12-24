<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Pay at the hotel" is chosen hotel by hotel (off until switched on), and the guest secures
 * such a booking with a deposit paid online. The rest is paid at the hotel.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('properties', 'pay_at_hotel')) {
            Schema::table('properties', fn (Blueprint $table) => $table->boolean('pay_at_hotel')->default(false));
        }
        if (! Schema::hasColumn('bookings', 'deposit_amount')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->decimal('deposit_amount', 12, 2)->default(0);
                $table->timestamp('deposit_paid_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['deposit_amount', 'deposit_paid_at']));
        Schema::table('properties', fn (Blueprint $table) => $table->dropColumn('pay_at_hotel'));
    }
};
