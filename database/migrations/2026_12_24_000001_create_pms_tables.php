<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A hotel's account in the PMS. The hotel does not have to be listed on Prime Booking.
        Schema::create('pms_hotels', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('property_id')->nullable()->unique()->constrained('properties')->nullOnDelete();
            $table->string('state', 10)->default('draft')->index(); // draft, open, closed
            $table->string('name');
            $table->unsignedTinyInteger('star_rating')->default(0);
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('owner_name');
            $table->string('owner_email');
            $table->string('owner_phone', 30)->nullable();
            $table->string('plan', 50);
            $table->string('subscription_status', 20)->default('ACTIVE');
            $table->decimal('monthly_fee', 12, 2)->default(0);
            $table->date('expires_on')->nullable();
            $table->json('modules');
            $table->decimal('tax_percentage', 5, 2)->default(0);
            $table->decimal('service_charge_percentage', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->text('last_error')->nullable();
            $table->json('remote')->nullable(); // last status the PMS reported
            $table->timestamp('remote_checked_at')->nullable();
            $table->boolean('rooms_pending')->default(false)->index(); // room types still have to be sent
            $table->unsignedBigInteger('availability_version')->default(0); // the PMS clock, in milliseconds
            $table->timestamp('availability_received_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pms_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pms_hotel_id')->constrained('pms_hotels')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('number', 100)->nullable();
            $table->date('expires_on')->nullable();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->string('status', 10)->default('pending')->index(); // pending, approved, rejected
            $table->string('review_note', 500)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        // Subscription money received from the hotel.
        Schema::create('pms_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pms_hotel_id')->constrained('pms_hotels')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 50);
            $table->string('reference', 100)->nullable();
            $table->date('paid_until')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Rooms the hotel can still sell online per night, as last reported by its PMS.
        Schema::create('pms_availability', function (Blueprint $table) {
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedSmallInteger('available_qty');
            $table->primary(['room_id', 'date']);
        });

        // One row per booking of a connected hotel: which version of it the PMS has.
        // Written in the same transaction as the booking, so no change is ever lost.
        Schema::create('pms_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('pms_hotel_id')->constrained('pms_hotels')->cascadeOnDelete();
            $table->string('state', 10); // waiting (unpaid), due, sent, refused
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('sent_version')->default(0);
            $table->string('hold_token', 64)->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->json('units')->nullable(); // unit number => what the hotel reported
            $table->boolean('overbooked')->default(false);
            $table->timestamps();
            $table->index(['state', 'next_attempt_at']);
        });
    }

    public function down(): void
    {
        foreach (['pms_bookings', 'pms_availability', 'pms_payments', 'pms_documents', 'pms_hotels'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
