<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The listing facts a guest checks before booking (the same set Agoda's content
 * guideline asks a property for): check-in/out windows, children and extra-bed
 * policy, getting around, breakfast, parking, internet, payments and building
 * facts, plus the platform's "Prime Booking Preferred" flag.
 *
 * Every column is nullable with no default: a fact nobody entered stays blank and
 * the website shows "—". The only default is is_preferred = false, a platform
 * decision that starts as "not preferred".
 */
return new class extends Migration
{
    /** @var array<string, \Closure(Blueprint): void> */
    private function propertyColumns(): array
    {
        return [
            // Check-in / check-out window
            'checkin_until'           => fn (Blueprint $t) => $t->string('checkin_until', 5)->nullable(),
            'checkout_from'           => fn (Blueprint $t) => $t->string('checkout_from', 5)->nullable(),
            // House rules
            'smoking_policy'          => fn (Blueprint $t) => $t->string('smoking_policy', 50)->nullable(),
            'payment_methods'         => fn (Blueprint $t) => $t->json('payment_methods')->nullable(),
            'deposit_policy'          => fn (Blueprint $t) => $t->string('deposit_policy', 500)->nullable(),
            // Children and extra beds
            'children_allowed'        => fn (Blueprint $t) => $t->boolean('children_allowed')->nullable(),
            'infants_allowed'         => fn (Blueprint $t) => $t->boolean('infants_allowed')->nullable(),
            'min_guest_age'           => fn (Blueprint $t) => $t->unsignedTinyInteger('min_guest_age')->nullable(),
            'infant_age_until'        => fn (Blueprint $t) => $t->unsignedTinyInteger('infant_age_until')->nullable(),
            'child_age_until'         => fn (Blueprint $t) => $t->unsignedTinyInteger('child_age_until')->nullable(),
            'child_price_rules'       => fn (Blueprint $t) => $t->json('child_price_rules')->nullable(),
            'extra_bed_price'         => fn (Blueprint $t) => $t->decimal('extra_bed_price', 10, 2)->nullable(),
            'baby_cot_price'          => fn (Blueprint $t) => $t->decimal('baby_cot_price', 10, 2)->nullable(),
            // Getting around
            'city_center_distance_km' => fn (Blueprint $t) => $t->decimal('city_center_distance_km', 8, 2)->nullable(),
            'nearest_airport'         => fn (Blueprint $t) => $t->string('nearest_airport', 150)->nullable(),
            'airport_distance_km'     => fn (Blueprint $t) => $t->decimal('airport_distance_km', 8, 2)->nullable(),
            'airport_travel_minutes'  => fn (Blueprint $t) => $t->unsignedSmallInteger('airport_travel_minutes')->nullable(),
            'airport_transfer'        => fn (Blueprint $t) => $t->string('airport_transfer', 10)->nullable(),
            'airport_transfer_fee'    => fn (Blueprint $t) => $t->decimal('airport_transfer_fee', 10, 2)->nullable(),
            // Food
            'breakfast'               => fn (Blueprint $t) => $t->string('breakfast', 10)->nullable(),
            'breakfast_charge'        => fn (Blueprint $t) => $t->decimal('breakfast_charge', 10, 2)->nullable(),
            'breakfast_types'         => fn (Blueprint $t) => $t->json('breakfast_types')->nullable(),
            'breakfast_from'          => fn (Blueprint $t) => $t->string('breakfast_from', 5)->nullable(),
            'breakfast_until'         => fn (Blueprint $t) => $t->string('breakfast_until', 5)->nullable(),
            'restaurants_count'       => fn (Blueprint $t) => $t->unsignedSmallInteger('restaurants_count')->nullable(),
            'bars_count'              => fn (Blueprint $t) => $t->unsignedSmallInteger('bars_count')->nullable(),
            // Parking and internet
            'parking'                 => fn (Blueprint $t) => $t->string('parking', 10)->nullable(),
            'parking_location'        => fn (Blueprint $t) => $t->string('parking_location', 10)->nullable(),
            'parking_fee'             => fn (Blueprint $t) => $t->decimal('parking_fee', 10, 2)->nullable(),
            'internet'                => fn (Blueprint $t) => $t->string('internet', 20)->nullable(),
            // Building
            'year_renovated'          => fn (Blueprint $t) => $t->unsignedSmallInteger('year_renovated')->nullable(),
            'room_voltage'            => fn (Blueprint $t) => $t->unsignedSmallInteger('room_voltage')->nullable(),
            // Platform
            'is_preferred'            => fn (Blueprint $t) => $t->boolean('is_preferred')->default(false)->index(),
        ];
    }

    /** @var array<string, \Closure(Blueprint): void> */
    private function roomColumns(): array
    {
        return [
            'max_extra_beds' => fn (Blueprint $t) => $t->unsignedTinyInteger('max_extra_beds')->nullable(),
            'max_baby_cots'  => fn (Blueprint $t) => $t->unsignedTinyInteger('max_baby_cots')->nullable(),
        ];
    }

    public function up(): void
    {
        foreach (['properties' => $this->propertyColumns(), 'rooms' => $this->roomColumns()] as $table => $columns) {
            $missing = array_filter($columns, fn ($c) => !Schema::hasColumn($table, $c), ARRAY_FILTER_USE_KEY);
            if ($missing === []) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) use ($missing) {
                foreach ($missing as $add) {
                    $add($t);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['properties' => $this->propertyColumns(), 'rooms' => $this->roomColumns()] as $table => $columns) {
            $present = array_values(array_filter(array_keys($columns), fn ($c) => Schema::hasColumn($table, $c)));
            if ($present === []) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) use ($table, $present) {
                if ($table === 'properties' && in_array('is_preferred', $present, true)) {
                    $t->dropIndex(['is_preferred']);
                }
                $t->dropColumn($present);
            });
        }
    }
};
