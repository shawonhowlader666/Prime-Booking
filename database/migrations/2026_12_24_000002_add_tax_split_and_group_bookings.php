<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Room prices include VAT and service charge. These columns say how much of the line each one is.
        Schema::table('folio_items', function (Blueprint $table) {
            $table->decimal('service_charge_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
        });

        // Rooms booked together share one code. Each room keeps its own booking and bill.
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('group_code', 40)->nullable();
            $table->index(['hotel_id', 'group_code'], 'idx_reservation_group');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex('idx_reservation_group');
            $table->dropColumn('group_code');
        });
        Schema::table('folio_items', fn (Blueprint $table) => $table->dropColumn(['service_charge_amount', 'tax_amount']));
    }
};
