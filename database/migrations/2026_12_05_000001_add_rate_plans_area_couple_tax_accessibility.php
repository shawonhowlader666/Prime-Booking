<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The listing facts still missing for a full OTA-grade listing:
 *
 *  properties  area (neighbourhood, searchable), couple policy and photo-ID rule,
 *              the hotel's own VAT and service charge ("++" pricing; blank = platform
 *              tax rate) and accessibility features.
 *  rooms       a written description.
 *  room_rate_plans  extra offers of one room type (breakfast included, non-refundable
 *              saver ...), priced as an adjustment on the room's own nightly rate so the
 *              availability calendar keeps driving every offer.
 *  bookings    which offer was booked, whether it was refundable, and the service charge,
 *              frozen at booking time so later edits never change a past booking.
 *
 * Every new fact is nullable with no default: not entered = not stated.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->addColumns('properties', [
            'area'                   => fn (Blueprint $t) => $t->string('area', 120)->nullable()->index(),
            'couple_policy'          => fn (Blueprint $t) => $t->string('couple_policy', 20)->nullable(),
            'id_required'            => fn (Blueprint $t) => $t->boolean('id_required')->nullable(),
            'vat_percent'            => fn (Blueprint $t) => $t->decimal('vat_percent', 5, 2)->nullable(),
            'service_charge_percent' => fn (Blueprint $t) => $t->decimal('service_charge_percent', 5, 2)->nullable(),
            'accessibility'          => fn (Blueprint $t) => $t->json('accessibility')->nullable(),
        ]);

        $this->addColumns('rooms', [
            'description' => fn (Blueprint $t) => $t->text('description')->nullable(),
        ]);

        $this->addColumns('bookings', [
            'rate_plan_id'          => fn (Blueprint $t) => $t->unsignedBigInteger('rate_plan_id')->nullable(),
            'rate_plan_name'        => fn (Blueprint $t) => $t->string('rate_plan_name', 120)->nullable(),
            'is_refundable'         => fn (Blueprint $t) => $t->boolean('is_refundable')->nullable(),
            'service_charge_amount' => fn (Blueprint $t) => $t->decimal('service_charge_amount', 12, 2)->nullable(),
        ]);

        if (!Schema::hasTable('room_rate_plans')) {
            Schema::create('room_rate_plans', function (Blueprint $t) {
                $t->id();
                $t->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
                $t->string('name', 120);
                $t->string('meal_plan', 20)->default('room_only');
                $t->boolean('refundable')->default(true);
                $t->string('cancellation_policy', 2000)->nullable();
                $t->string('adjustment_type', 10)->default('fixed');   // fixed ৳ per room-night | percent
                $t->decimal('adjustment', 10, 2)->default(0);           // may be negative (a discount)
                $t->string('status', 10)->default('active');
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->timestamps();
                $t->index(['room_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('room_rate_plans');
        $this->dropColumns('bookings', ['rate_plan_id', 'rate_plan_name', 'is_refundable', 'service_charge_amount']);
        $this->dropColumns('rooms', ['description']);
        if (Schema::hasColumn('properties', 'area')) {
            Schema::table('properties', fn (Blueprint $t) => $t->dropIndex(['area']));
        }
        $this->dropColumns('properties', ['area', 'couple_policy', 'id_required', 'vat_percent', 'service_charge_percent', 'accessibility']);
    }

    /** @param array<string, \Closure(Blueprint): void> $columns */
    private function addColumns(string $table, array $columns): void
    {
        $missing = array_filter($columns, fn ($c) => !Schema::hasColumn($table, $c), ARRAY_FILTER_USE_KEY);
        if ($missing === []) {
            return;
        }
        Schema::table($table, function (Blueprint $t) use ($missing) {
            foreach ($missing as $add) {
                $add($t);
            }
        });
    }

    /** @param list<string> $columns */
    private function dropColumns(string $table, array $columns): void
    {
        $present = array_values(array_filter($columns, fn ($c) => Schema::hasColumn($table, $c)));
        if ($present !== []) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn($present));
        }
    }
};
