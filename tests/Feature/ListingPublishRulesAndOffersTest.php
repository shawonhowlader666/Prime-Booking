<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomRatePlan;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The publish rule (what a listing needs before it may go live), room offers
 * (rate plans), the hotel's own VAT / service charge and the new listing facts.
 */
class ListingPublishRulesAndOffersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $vendor;
    private string $in;
    private string $out;

    protected function setUp(): void
    {
        parent::setUp();
        $this->payAtHotelWithoutDeposit();
        Cache::flush();
        SiteSetting::set('dynamic_weekend_pricing_enabled', '0');
        SiteSetting::set('tax_rate', '10');

        $this->admin  = $this->user('admin');
        $this->vendor = $this->user('vendor');
        $this->in  = now()->addDays(20)->toDateString();
        $this->out = now()->addDays(22)->toDateString();
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role), 'email' => $role . '_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => 'active',
        ]);
    }

    /** A listing that passes the publish check, with one sellable room. */
    private function completeListing(array $overrides = []): Property
    {
        $property = Property::create($overrides + [
            'vendor_id' => $this->vendor->id, 'name' => 'Ready Hotel', 'slug' => 'ready-' . Str::random(6),
            'type' => 'hotel', 'city' => 'Dhaka', 'address' => 'Gulshan 2', 'price_per_night' => 5000,
            'commission_rate' => 10, 'status' => 'inactive', 'description' => 'A complete listing.',
            'contact_phone' => '+8801700000000', 'checkin_time' => '14:00', 'checkout_time' => '12:00',
            'primary_image' => 'https://cdn.example.com/cover.jpg',
            'images' => array_map(fn ($i) => ['url' => "https://cdn.example.com/p{$i}.jpg", 'category' => 'property_views', 'title' => 'Photo'], range(1, 5)),
        ]);
        Room::create([
            'property_id' => $property->id, 'name' => 'Deluxe', 'price_per_night' => 5000, 'total_rooms' => 3,
            'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'bed_type' => '1 King Bed',
            'images' => ['https://cdn.example.com/room.jpg'], 'status' => 'active',
        ]);

        return $property;
    }

    public function test_publish_check_lists_exactly_what_is_missing(): void
    {
        $property = $this->completeListing(['contact_phone' => null, 'primary_image' => null, 'images' => []]);

        $missing = $property->publishBlockers();
        $this->assertContains('Reservation phone', $missing);
        $this->assertContains('Cover photo', $missing);
        $this->assertContains('At least 5 photos (now 0)', $missing);
        $this->assertCount(3, $missing, 'A sellable room is present, so only the three gaps are listed.');

        $this->assertSame([], $this->completeListing()->publishBlockers());
    }

    public function test_admin_and_vendor_cannot_put_an_incomplete_listing_live(): void
    {
        $property = $this->completeListing(['contact_phone' => null]);

        $this->actingAs($this->admin)->post(route('admin.properties.toggle-status', $property->id))->assertSessionHas('error');
        $this->assertSame('inactive', $property->fresh()->status);

        $this->actingAs($this->vendor)->post(route('vendor.properties.toggle-status', $property->id))->assertSessionHas('error');
        $this->assertSame('inactive', $property->fresh()->status);

        $property->update(['contact_phone' => '+8801700000000']);
        $this->actingAs($this->vendor)->post(route('vendor.properties.toggle-status', $property->id))->assertSessionHas('success');
        $this->assertSame('active', $property->fresh()->status);
    }

    public function test_bulk_approve_skips_incomplete_listings(): void
    {
        $ready   = $this->completeListing(['status' => 'pending']);
        $missing = $this->completeListing(['status' => 'pending', 'checkin_time' => null]);

        $this->actingAs($this->admin)->post(route('admin.properties.bulk-action'), [
            'ids' => [$ready->id, $missing->id], 'bulk_action' => 'approve',
        ]);

        $this->assertSame('active', $ready->fresh()->status);
        $this->assertSame('pending', $missing->fresh()->status);
    }

    public function test_a_room_without_a_photo_is_saved_but_kept_offline_and_takes_an_empty_listing_offline(): void
    {
        $property = $this->completeListing(['status' => 'active']);
        $room = $property->rooms()->first();
        $room->update(['images' => []]);

        $this->actingAs($this->vendor)->put(route('vendor.rooms.update', [$property->id, $room->id]), [
            'name' => 'Deluxe', 'price_per_night' => 5200, 'max_adults' => 2, 'bed_type' => '1 King Bed', 'status' => 'active',
        ])->assertRedirect()->assertSessionHas('warning');

        $this->assertEquals(5200.0, (float) $room->fresh()->price_per_night, 'The edit itself is saved.');
        $this->assertSame('inactive', $room->fresh()->status);
        $this->assertSame('inactive', $property->fresh()->status, 'Nothing left to sell, so the listing goes offline.');
    }

    public function test_room_form_saves_description_and_offers_and_removes_dropped_offers(): void
    {
        $property = $this->completeListing();
        $room = $property->rooms()->first();

        $this->actingAs($this->vendor)->put(route('vendor.rooms.update', [$property->id, $room->id]), [
            '_full_form' => '1', 'name' => 'Deluxe', 'price_per_night' => 5000, 'max_adults' => 2, 'bed_type' => '1 King Bed',
            'description' => 'Corner room with a lake view.',
            'rate_plans' => [
                ['name' => 'Breakfast included', 'meal_plan' => 'breakfast', 'refundable' => '1', 'adjustment_type' => 'fixed', 'adjustment' => '800'],
                ['name' => 'Non-refundable saver', 'meal_plan' => 'room_only', 'refundable' => '0', 'adjustment_type' => 'percent', 'adjustment' => '-10'],
                ['name' => '', 'adjustment' => '5'],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $room->refresh();
        $this->assertSame('Corner room with a lake view.', $room->description);
        $plans = $room->ratePlans()->get();
        $this->assertSame(['Breakfast included', 'Non-refundable saver'], $plans->pluck('name')->all());
        $this->assertEquals(5800.0, $plans[0]->nightlyPrice(5000));
        $this->assertEquals(4500.0, $plans[1]->nightlyPrice(5000));

        // Posting only the first offer back deletes the second.
        $this->actingAs($this->vendor)->put(route('vendor.rooms.update', [$property->id, $room->id]), [
            '_full_form' => '1', 'name' => 'Deluxe', 'price_per_night' => 5000, 'max_adults' => 2, 'bed_type' => '1 King Bed',
            'rate_plans' => [['id' => $plans[0]->id, 'name' => 'Breakfast included', 'meal_plan' => 'breakfast', 'refundable' => '1', 'adjustment_type' => 'fixed', 'adjustment' => '900']],
        ])->assertRedirect();
        $this->assertSame(1, $room->ratePlans()->count());
        $this->assertEquals(900.0, (float) $room->ratePlans()->first()->adjustment);
    }

    public function test_booking_an_offer_charges_its_price_and_freezes_its_refund_terms(): void
    {
        $property = $this->completeListing(['status' => 'active']);
        $room = $property->rooms()->first();
        $plan = $room->ratePlans()->create([
            'name' => 'Non-refundable saver', 'meal_plan' => 'room_only', 'refundable' => false,
            'adjustment_type' => 'percent', 'adjustment' => -10, 'status' => 'active',
        ]);

        // The hotel page shows the offer as its own card, booking that offer.
        Cache::flush();
        $this->get("/hotels/{$property->id}")->assertOk()
            ->assertSee('Non-refundable saver')
            ->assertSee('rate_plan_id=' . $plan->id, false);

        // Room and property editors render the offer and the publish checklist.
        $this->actingAs($this->vendor)->get(route('vendor.rooms.edit', [$property->id, $room->id]))->assertOk()->assertSee('Non-refundable saver');
        $this->actingAs($this->admin)->get(route('admin.properties.edit', $property->id))->assertOk()->assertSee('Area / neighbourhood');

        $this->postJson(route('booking.store', $property->id), [
            'guest_name' => 'Guest', 'guest_email' => 'g@example.com', 'guest_phone' => '01711223344',
            'check_in' => $this->in, 'check_out' => $this->out, 'guests' => 2, 'rooms' => 1,
            'room_id' => $room->id, 'rate_plan_id' => $plan->id, 'payment_method' => 'pay_at_hotel',
        ])->assertOk();

        $booking = Booking::firstOrFail();
        $this->assertEquals(9000.0, (float) $booking->subtotal, '5000 - 10% = 4500 x 2 nights');
        $this->assertEquals(900.0, (float) $booking->tax_amount);
        $this->assertSame('Non-refundable saver', $booking->rate_plan_name);
        $this->assertFalse($booking->is_refundable);
        $this->assertFalse(app(\App\Services\Booking\BookingLifecycleService::class)->cancellationTerms($booking)['refundable']);
    }

    public function test_a_withdrawn_offer_is_never_silently_sold_at_another_price(): void
    {
        $property = $this->completeListing(['status' => 'active']);
        $room = $property->rooms()->first();
        $plan = $room->ratePlans()->create(['name' => 'Old offer', 'adjustment' => 0, 'status' => 'inactive']);

        $this->postJson(route('booking.store', $property->id), [
            'guest_name' => 'Guest', 'guest_email' => 'g@example.com', 'guest_phone' => '01711223344',
            'check_in' => $this->in, 'check_out' => $this->out, 'guests' => 2, 'rooms' => 1,
            'room_id' => $room->id, 'rate_plan_id' => $plan->id, 'payment_method' => 'pay_at_hotel',
        ])->assertStatus(422);

        $this->assertSame(0, Booking::count());
    }

    public function test_hotel_service_charge_and_vat_are_added_plus_plus(): void
    {
        $property = $this->completeListing(['status' => 'active', 'service_charge_percent' => 10, 'vat_percent' => 15]);
        $room = $property->rooms()->first();

        $quote = app(\App\Services\Booking\BookingPriceCalculator::class)->quote($property, $room, $this->in, $this->out);

        // 10,000 room + 10% service (1,000) + 15% VAT on 11,000 (1,650)
        $this->assertEquals(1000.0, $quote['service_charge_amount']);
        $this->assertEquals(1650.0, $quote['vat_amount']);
        $this->assertEquals(2650.0, $quote['tax_amount']);
        $this->assertEquals(12650.0, $quote['total']);
        $this->assertEquals(26.5, $quote['tax_rate']);
    }

    public function test_new_listing_facts_are_saved_and_shown_on_the_hotel_page(): void
    {
        $property = $this->completeListing(['status' => 'active']);

        $form = [
            'name' => 'Ready Hotel', 'type' => 'hotel', 'city' => 'Dhaka', 'star_rating' => 4, 'address' => 'Gulshan 2',
            'price_per_night' => 5000, 'checkin_time' => '14:00', 'checkout_time' => '12:00',
            'description' => 'A complete listing with every new fact entered.',
            'area' => 'Gulshan 2', 'couple_policy' => 'married_only', 'id_required' => '1',
            'vat_percent' => '15', 'service_charge_percent' => '10',
            'accessibility' => ['', 'Wheelchair-accessible lift'],
        ];
        $this->actingAs($this->vendor)->put(route('vendor.properties.update', $property->id), $form)->assertRedirect()->assertSessionHasNoErrors();

        $property->refresh();
        $this->assertSame('Gulshan 2', $property->area);
        $this->assertSame('married_only', $property->couple_policy);
        $this->assertTrue($property->id_required);
        $this->assertSame(['Wheelchair-accessible lift'], $property->accessibility);

        Cache::flush();
        $this->get("/hotels/{$property->id}")->assertOk()
            ->assertSee('Couples must show a marriage certificate')
            ->assertSee('Every adult shows NID or passport at check-in')
            ->assertSee('Wheelchair-accessible lift')
            ->assertSee('Room prices exclude 10% service charge and 15% VAT');
    }

    public function test_search_finds_a_hotel_by_its_area(): void
    {
        $property = $this->completeListing(['status' => 'active', 'area' => 'Kolatoli', 'city' => "Cox's Bazar", 'address' => 'Beach road']);

        $this->assertTrue(Property::keyword('Kolatoli')->whereKey($property->id)->exists());
    }
}
