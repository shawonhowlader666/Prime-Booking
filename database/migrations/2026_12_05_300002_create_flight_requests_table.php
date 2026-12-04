<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A guest's flight ticket request. The ticketing desk confirms fare and seat with the
 * airline (handled through the linked inquiry); this record is what the guest sees in
 * "My Bookings" and what the voucher page reads, so nothing depends on the session.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('flight_requests')) {
            return;
        }

        Schema::create('flight_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('inquiry_id')->nullable()->constrained('inquiries')->nullOnDelete();
            $table->string('airline_name', 100);
            $table->string('flight_number', 20);
            $table->string('origin', 100);
            $table->string('destination', 100);
            $table->date('flight_date');
            $table->string('departure_time', 30);
            $table->unsignedSmallInteger('passengers')->default(1);
            $table->string('passenger_name', 100);
            $table->string('passenger_phone', 20);
            $table->string('passenger_email', 150);
            $table->decimal('quoted_amount', 12, 2)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('passenger_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_requests');
    }
};
