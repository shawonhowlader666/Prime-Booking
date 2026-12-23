<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trip Board: trips that any signed-in member posts, the seats other members book on them,
 * paid boosts, gateway payments and organizer payouts. Kept apart from the hotel tables so
 * hotel settlement and its trial balance are not affected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_organizers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->text('about')->nullable();
            $table->string('banner')->nullable();
            // null = the platform default rate applies
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('auto_approve')->default(false);
            $table->boolean('is_blocked')->default(false);
            $table->timestamps();
        });

        Schema::create('trip_posts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20)->default('tour');
            $table->string('title', 150);
            $table->string('slug', 190)->unique();
            $table->string('from_place', 100);
            $table->string('destination', 100)->index();
            $table->string('meeting_point', 200)->nullable();
            $table->dateTime('departs_at');
            $table->dateTime('returns_at')->nullable();
            $table->text('description');
            $table->json('inclusions')->nullable();
            $table->string('contact_phone', 25);
            $table->unsignedSmallInteger('seats_total');
            $table->unsignedSmallInteger('seats_booked')->default(0);
            $table->decimal('price_per_seat', 10, 2);
            $table->decimal('discount_percent', 5, 2)->default(0);           // given by the organizer
            $table->decimal('platform_discount_percent', 5, 2)->default(0);  // given by the platform, out of its commission
            $table->decimal('commission_rate', 5, 2)->nullable();            // null = organizer or default rate
            $table->string('banner')->nullable();
            $table->string('video_url')->nullable();
            $table->string('status', 20)->default('pending');
            $table->boolean('hidden_by_admin')->default(false);
            $table->string('admin_note', 500)->nullable();
            $table->unsignedSmallInteger('admin_priority')->default(0);
            $table->dateTime('boosted_until')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();

            $table->index(['status', 'departs_at']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('trip_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_post_id')->constrained('trip_posts')->cascadeOnDelete();
            $table->string('kind', 10); // image | video | voice
            $table->string('path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('trip_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('trip_post_id')->constrained('trip_posts')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('organizer_id')->constrained('users')->restrictOnDelete();
            $table->string('passenger_name', 100);
            $table->string('passenger_phone', 25);
            $table->string('note', 500)->nullable();
            $table->unsignedSmallInteger('seats');
            // The price and split as they were when the seat was booked; never re-derived.
            $table->decimal('price_per_seat', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('platform_discount_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->decimal('commission_rate', 5, 2);
            $table->decimal('commission_amount', 10, 2);
            $table->decimal('organizer_amount', 10, 2);
            $table->string('payment_method', 20); // online | pay_organizer
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('status', 20);
            $table->string('cancel_reason', 300)->nullable();
            $table->dateTime('hold_expires_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['trip_post_id', 'status']);
            $table->index(['organizer_id', 'status']);
            $table->index(['status', 'hold_expires_at']);
        });

        Schema::create('trip_payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('purpose', 20); // booking | boost | commission
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('trip_post_id')->nullable()->constrained('trip_posts')->nullOnDelete();
            $table->foreignId('trip_booking_id')->nullable()->constrained('trip_bookings')->nullOnDelete();
            $table->unsignedSmallInteger('boost_days')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('gateway', 20);
            $table->string('gateway_payment_id', 100)->nullable()->index();
            $table->string('txn_id', 100)->nullable()->index();
            $table->string('status', 20)->default('initiated');
            $table->string('note', 300)->nullable();
            $table->string('refund_reference', 100)->nullable();
            $table->json('gateway_response')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['purpose', 'status']);
        });

        Schema::create('trip_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('method', 20);
            $table->string('account_details', 200);
            $table->string('status', 20)->default('pending');
            $table->string('reference_number', 100)->nullable();
            $table->string('note', 300)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        // One review per booking, only from someone who travelled.
        Schema::create('trip_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_booking_id')->unique()->constrained('trip_bookings')->cascadeOnDelete();
            $table->foreignId('trip_post_id')->constrained('trip_posts')->cascadeOnDelete();
            $table->foreignId('organizer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 1000)->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();

            $table->index(['organizer_id', 'is_hidden']);
        });

        Schema::create('trip_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_post_id')->constrained('trip_posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 30);
            $table->string('details', 500)->nullable();
            $table->string('status', 20)->default('open'); // open | closed
            $table->timestamps();

            $table->unique(['trip_post_id', 'user_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        foreach (['trip_reports', 'trip_reviews', 'trip_payouts', 'trip_payments', 'trip_bookings', 'trip_media', 'trip_posts', 'trip_organizers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
