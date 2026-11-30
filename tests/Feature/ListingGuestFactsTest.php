<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CatalogOption;
use App\Models\Property;
use App\Models\Room;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Booking\BookingPriceCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The guest facts of a listing (check-in window, children and extra beds, getting around,
 * breakfast, parking, internet, payments), the "Prime Booking Preferred" flag, and every
 * place they are used: the hotel form, the hotel page, search, checkout add-ons and the API.
 */
class ListingGuestFactsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');
        SiteSetting::set('dynamic_weekend_pricing_enabled', '0');

        $this->admin  = $this->user('admin');
        $this->vendor = $this->user('vendor');
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' ' . Str::random(4), 'email' => $role . '_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => 'active',
        ]);
    }

    private function hotelForm(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Facts Hotel ' . Str::random(4), 'type' => 'hotel', 'city' => 'Dhaka', 'star_rating' => 4,
            'address' => 'Gulshan 2', 'price_per_night' => 6000, 'checkin_time' => '14:00', 'checkout_time' => '12:00',
            'description' => 'A business hotel in Gulshan with a rooftop restaurant.',
            'free_cancellation' => '0', 'no_credit_card_required' => '0', 'is_sold_out' => '0',
        ];
    }

    private function listing(array $attrs = [], array $room = []): Property
    {
        $property = Property::create($attrs + [
            'vendor_id' => $this->vendor->id, 'name' => 'Listed ' . Str::random(5), 'slug' => 'listed-' . Str::random(6),
            'type' => 'hotel', 'city' => 'Dhaka', 'address' => 'Banani', 'price_per_night' => 5000, 'star_rating' => 4,
            'status' => 'active', 'rating_score' => 0, 'total_reviews' => 0, 'commission_rate' => 10,
            'checkin_time' => '14:00', 'checkout_time' => '12:00', 'description' => 'A listing used by the guest-facts tests.',
        ]);
        Room::create($room + [
            'property_id' => $property->id, 'name' => 'Deluxe', 'price_per_night' => 5000, 'total_rooms' => 3,
            'max_adults' => 2, 'max_children' => 1, 'max_guests' => 3, 'status' => 'active',
        ]);

        return $property->fresh();
    }

    // ── Saving ───────────────────────────────────────────────────────────

    public function test_admin_saves_every_guest_fact_exactly_as_entered(): void
    {
        $this->actingAs($this->admin)->post(route('admin.properties.store'), $this->hotelForm([
            'name' => 'Facts Hotel', 'checkin_until' => '23:00', 'checkout_from' => '06:00',
            'smoking_policy' => 'Smoke-free property', 'payment_methods' => ['', 'bKash', 'Visa'], 'deposit_policy' => 'Tk 2,000 cash deposit',
            'children_allowed' => '1', 'infants_allowed' => '1', 'infant_age_until' => '2', 'child_age_until' => '11',
            'child_price_rules' => [
                ['from' => '6', 'to' => '11', 'price' => '800', 'note' => 'Includes breakfast'],
                ['from' => '0', 'to' => '5', 'price' => '', 'note' => ''],
            ],
            'extra_bed_price' => '1500', 'baby_cot_price' => '0',
            'city_center_distance_km' => '2.5', 'nearest_airport' => 'Hazrat Shahjalal (DAC)', 'airport_distance_km' => '9',
            'airport_travel_minutes' => '30', 'airport_transfer' => 'paid', 'airport_transfer_fee' => '1800',
            'breakfast' => 'paid', 'breakfast_charge' => '650', 'breakfast_types' => ['Buffet'], 'breakfast_from' => '07:00', 'breakfast_until' => '10:30',
            'restaurants_count' => '2', 'bars_count' => '0',
            'parking' => 'free', 'parking_location' => 'on_site', 'internet' => 'free_all',
            'year_built' => '2015', 'year_renovated' => '2023', 'room_voltage' => '220', 'is_preferred' => '1',
        ]))->assertSessionHasNoErrors();

        $p = Property::where('name', 'Facts Hotel')->firstOrFail();
        $this->assertSame('23:00', $p->checkin_until);
        $this->assertSame('06:00', $p->checkout_from);
        $this->assertSame(['bKash', 'Visa'], $p->payment_methods);
        $this->assertTrue($p->children_allowed);
        $this->assertSame(11, $p->child_age_until);
        // Sorted by age; blank price = free.
        $this->assertSame([0, 6], array_column($p->child_price_list, 'from'));
        $this->assertNull($p->child_price_list[0]['price']);
        $this->assertSame(800.0, $p->child_price_list[1]['price']);
        $this->assertEquals(1800, (float) $p->airport_transfer_fee);
        $this->assertEquals(650, (float) $p->breakfast_charge);
        $this->assertSame(['Buffet'], $p->breakfast_types);
        $this->assertSame('free_all', $p->internet);
        $this->assertSame(0, $p->bars_count);
        $this->assertTrue($p->is_preferred);
        // A smoking value typed on a hotel joins the shared smoking list.
        $this->assertNotNull(app(\App\Services\Catalog\CatalogService::class)->find(CatalogOption::SMOKING_POLICY, 'Smoke-free property'));
    }

    public function test_a_fee_is_kept_only_for_a_paid_service_and_no_breakfast_clears_its_details(): void
    {
        $p = $this->listing(['airport_transfer' => 'paid', 'airport_transfer_fee' => 1500, 'breakfast' => 'paid', 'breakfast_charge' => 500,
            'breakfast_types' => ['Buffet'], 'breakfast_from' => '07:00', 'parking' => 'paid', 'parking_fee' => 200, 'parking_location' => 'nearby']);

        $this->actingAs($this->admin)->put(route('admin.properties.update', $p->id), $this->hotelForm([
            'name' => $p->name, 'airport_transfer' => 'free', 'airport_transfer_fee' => '1500',
            'breakfast' => 'none', 'breakfast_charge' => '500', 'breakfast_types' => ['Buffet'], 'breakfast_from' => '07:00',
            'parking' => 'none', 'parking_fee' => '200', 'parking_location' => 'nearby',
        ]))->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertNull($p->airport_transfer_fee);
        $this->assertNull($p->breakfast_charge);
        $this->assertSame([], $p->breakfast_types);
        $this->assertNull($p->breakfast_from);
        $this->assertNull($p->parking_fee);
        $this->assertNull($p->parking_location);
    }

    public function test_a_paid_service_needs_a_fee_and_ages_must_make_sense(): void
    {
        $this->actingAs($this->admin)->post(route('admin.properties.store'), $this->hotelForm([
            'airport_transfer' => 'paid', 'airport_transfer_fee' => '',
            'breakfast' => 'paid', 'breakfast_charge' => '0',
            'infant_age_until' => '3', 'child_age_until' => '2',
            'child_price_rules' => [['from' => '8', 'to' => '4', 'price' => '']],
            'parking' => 'sometimes',
        ]))->assertSessionHasErrors(['airport_transfer_fee', 'breakfast_charge', 'child_age_until', 'child_price_rules.0.to', 'parking']);
    }

    public function test_blank_facts_stay_blank_and_unticking_every_option_clears_a_list(): void
    {
        $p = $this->listing(['languages_spoken' => ['English'], 'payment_methods' => ['bKash'], 'children_allowed' => true]);

        // The chips post a hidden empty value, so "nothing ticked" reaches the server.
        $this->actingAs($this->admin)->put(route('admin.properties.update', $p->id), $this->hotelForm([
            'name' => $p->name, 'languages_spoken' => [''], 'payment_methods' => [''], 'children_allowed' => '',
        ]))->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame([], $p->languages_spoken);
        $this->assertSame([], $p->payment_methods);
        $this->assertNull($p->children_allowed);
        $this->assertNull($p->breakfast);
        $this->assertNull($p->extra_bed_price);
    }

    public function test_a_vendor_cannot_mark_a_listing_preferred(): void
    {
        $this->actingAs($this->vendor)->post(route('vendor.properties.store'), $this->hotelForm([
            'name' => 'Vendor Hotel', 'is_preferred' => '1',
        ]));

        $this->assertFalse((bool) Property::where('name', 'Vendor Hotel')->value('is_preferred'));
    }

    public function test_room_extra_beds_and_cots_are_saved_and_set_the_extra_bed_flag(): void
    {
        $p = $this->listing();

        $this->actingAs($this->admin)->post(route('admin.rooms.store', $p->id), [
            'name' => 'Family Suite', 'bed_type' => '1 king bed', 'price_per_night' => 9000, 'max_adults' => 2, 'max_children' => 2,
            'total_rooms' => 2, 'max_extra_beds' => '1', 'max_baby_cots' => '1', '_full_form' => '1',
        ])->assertSessionHasNoErrors();

        $room = Room::where('name', 'Family Suite')->firstOrFail();
        $this->assertSame(1, $room->max_extra_beds);
        $this->assertSame(1, $room->max_baby_cots);
        $this->assertTrue($room->extra_bed_allowed);
    }

    public function test_hotel_and_room_forms_render_the_new_fields_with_saved_values(): void
    {
        $p = $this->listing([
            'airport_transfer' => 'paid', 'airport_transfer_fee' => 1800, 'children_allowed' => false,
            'child_price_rules' => [['from' => 0, 'to' => 5, 'price' => null, 'note' => 'Free on existing bed']],
            'payment_methods' => ['bKash'],
        ]);

        $create = $this->actingAs($this->admin)->get(route('admin.properties.create'))->assertOk()->getContent();
        foreach (['name="checkin_until"', 'name="children_allowed"', 'name="child_price_rules[0][from]"', 'name="airport_transfer"',
                  'name="breakfast"', 'name="parking"', 'name="internet"', 'name="payment_methods[]"', 'name="is_preferred"', 'name="room_voltage"'] as $field) {
            $this->assertStringContainsString($field, $create, "Create form misses {$field}");
        }

        $edit = $this->actingAs($this->admin)->get(route('admin.properties.edit', $p->id))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option value="paid"\s+selected/', $edit);
        $this->assertStringContainsString('value="1800"', $edit);
        $this->assertMatchesRegularExpression('/<option value="0"\s+selected>No — adults only/', $edit);
        $this->assertStringContainsString('Free on existing bed', $edit);

        $vendorForm = $this->actingAs($this->vendor)->get(route('vendor.properties.create'))->assertOk()->getContent();
        $this->assertStringNotContainsString('name="is_preferred"', $vendorForm, 'Preferred is an admin decision.');
        $this->assertStringContainsString('name="children_allowed"', $vendorForm);

        $room = $this->actingAs($this->admin)->get(route('admin.rooms.create', $p->id))->assertOk()->getContent();
        $this->assertStringContainsString('name="max_extra_beds"', $room);
        $this->assertStringContainsString('name="max_baby_cots"', $room);
    }

    // ── Showing ──────────────────────────────────────────────────────────

    public function test_hotel_page_shows_stated_facts_and_a_dash_for_the_rest(): void
    {
        $p = $this->listing([
            'checkin_until' => '23:00', 'airport_transfer' => 'paid', 'airport_transfer_fee' => 1800,
            'parking' => 'free', 'parking_location' => 'on_site', 'children_allowed' => false, 'min_guest_age' => 18,
            'is_preferred' => true, 'payment_methods' => ['bKash'],
        ]);

        $html = $this->get(route('hotel.show', $p->slug))->assertOk()->getContent();

        $this->assertStringContainsString('From 14:00 until 23:00', $html);
        $this->assertStringContainsString('Free parking on site', $html);
        $this->assertStringContainsString('Adults only (18+)', $html);
        $this->assertStringContainsString('Prime Booking Preferred', $html);
        $this->assertStringContainsString('Breakfast: —', $html);
        // None of the old invented fallbacks.
        $this->assertStringNotContainsString('Airport travel time: ~20', $html);
        $this->assertStringNotContainsString('Valid Govt ID required', $html);
        $this->assertStringNotContainsString('Free Daily Breakfast', $html);
    }

    public function test_search_card_shows_the_preferred_badge_only_for_preferred_listings(): void
    {
        $this->listing(['name' => 'Preferred Inn', 'city' => 'Sylhet', 'is_preferred' => true]);
        $this->listing(['name' => 'Plain Inn', 'city' => 'Sylhet']);

        $html = $this->get(route('search.index', ['destination' => 'Sylhet']))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'class="pb-preferred-badge'));
    }

    public function test_families_do_not_find_adults_only_properties(): void
    {
        $this->listing(['name' => 'Adults Retreat', 'city' => 'Rajshahi', 'children_allowed' => false]);
        $this->listing(['name' => 'Family Lodge', 'city' => 'Rajshahi', 'children_allowed' => true]);
        $this->listing(['name' => 'Silent Lodge', 'city' => 'Rajshahi']);

        $withKids = $this->get(route('search.index', ['destination' => 'Rajshahi', 'guests' => 3, 'children' => 1]))->getContent();
        $this->assertStringNotContainsString('Adults Retreat', $withKids);
        $this->assertStringContainsString('Family Lodge', $withKids);
        $this->assertStringContainsString('Silent Lodge', $withKids);

        $adults = $this->get(route('search.index', ['destination' => 'Rajshahi', 'guests' => 2]))->getContent();
        $this->assertStringContainsString('Adults Retreat', $adults);
    }

    // ── Checkout add-ons ─────────────────────────────────────────────────

    public function test_checkout_offers_only_the_add_ons_the_hotel_sells_at_its_own_price(): void
    {
        $calc = app(BookingPriceCalculator::class);

        $silent = $this->listing();
        $this->assertSame([], $calc->availableAddons($silent, $silent->rooms->first(), 2, 2));

        $selling = $this->listing(['airport_transfer' => 'paid', 'airport_transfer_fee' => 1800, 'breakfast' => 'paid', 'breakfast_charge' => 600]);
        $addons = $calc->availableAddons($selling, $selling->rooms->first(), 2, 3);
        $this->assertEquals(1800, $addons['airport_transfer']['price']);
        $this->assertEquals(600 * 2 * 3, $addons['daily_breakfast']['price']);

        // A room that already includes breakfast is not sold breakfast again; a free transfer is not charged.
        $included = $this->listing(['airport_transfer' => 'free', 'breakfast' => 'paid', 'breakfast_charge' => 600], ['breakfast_included' => true]);
        $this->assertSame([], $calc->availableAddons($included, $included->rooms->first(), 2, 2));
    }

    public function test_api_returns_facts_without_invented_defaults(): void
    {
        $p = $this->listing(['airport_transfer' => 'paid', 'airport_transfer_fee' => 1800]);
        $data = (new \App\Http\Resources\PropertyResource($p->load('rooms')))->toArray(request());

        $this->assertNull($data['pets_policy']);
        $this->assertSame('paid', $data['getting_around']['airport_transfer']);
        $this->assertSame(1800.0, $data['getting_around']['airport_transfer_fee']);
        $this->assertFalse($data['is_preferred']);
    }

    public function test_default_option_lists_are_loaded_without_selecting_anything(): void
    {
        $catalog = app(\App\Services\Catalog\CatalogService::class);
        foreach (['property_amenity', 'room_facility', 'bed_type', 'view_type', 'language', 'payment_method', 'breakfast_type', 'smoking_policy', 'pets_policy'] as $group) {
            $this->assertNotEmpty($catalog->options($group), "No default options for {$group}");
        }

        $p = $this->listing();
        $this->assertSame([], (array) $p->amenities);
        $this->assertNull($p->smoking_policy);
    }
}
