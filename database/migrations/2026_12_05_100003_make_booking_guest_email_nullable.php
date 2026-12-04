<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A reservation taken at the front desk or by phone often has no e-mail address.
 * Such a guest is reached by phone; no placeholder address is ever stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('guest_email')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Left nullable: restoring NOT NULL would fail for bookings saved without an address.
    }
};
