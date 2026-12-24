<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Property;
use App\Models\Room;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\Booking\VendorSettlement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * How one booking's money is shared between the hotel and the platform:
 * commission on the room price only, taxes to the hotel, platform promotions paid by
 * the platform, the hotel's own coupon paid by the hotel, and a rate that never
 * changes after the booking is made.
 */
class VendorSettlementTest extends TestCase
{
    use RefreshDatabase;

    private User $vendor;
    private Property $property;
    private Room $room;
    private string $in;
    private string $out;

    protected function setUp(): void
    {
        parent::setUp();
        $this->payAtHotelWithoutDeposit();
        Cache::flush();

        $this->vendor = User::create([
            'name' => 'Vendor', 'email' => 'v_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => 'vendor', 'status' => 'active',
        ]);

        $this->property = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => 'Settlement Hotel', 'slug' => 'settle-' . Str::random(6),
            'type' => 'hotel', 'city' => 'Dhaka', 'address' => 'Gulshan', 'price_per_night' => 5000,
            'commission_rate' => 10, 'status' => 'active',
        ]);

        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Deluxe', 'price_per_night' => 5000,
            'total_rooms' => 5, 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'status' => 'active',
        ]);

        SiteSetting::set('dynamic_weekend_pricing_enabled', '0');
        SiteSetting::set('tax_rate', '10');

        $this->in  = now()->addDays(20)->toDateString();
        $this->out = now()->addDays(22)->toDateString();
    }

    private function book(array $overrides = []): Booking
    {
        $email = 'g_' . Str::lower(Str::random(8)) . '@example.com';
        $this->postJson(route('booking.store', $this->property->id), $overrides + [
            'guest_name' => 'Test Guest', 'guest_email' => $email, 'guest_phone' => '01711223344',
            'check_in' => $this->in, 'check_out' => $this->out, 'guests' => 2, 'rooms' => 1,
            'room_id' => $this->room->id, 'payment_method' => 'pay_at_hotel',
        ])->assertSuccessful();

        return Booking::where('guest_email', $email)->firstOrFail();
    }

    private function coupon(string $code, ?int $vendorId = null): Coupon
    {
        return Coupon::create([
            'code' => $code, 'type' => 'percent', 'amount' => 10, 'min_spend' => 0,
            'status' => 'active', 'used_count' => 0, 'vendor_id' => $vendorId,
        ]);
    }

    public function test_commission_is_on_the_room_price_and_the_taxes_go_to_the_hotel(): void
    {
        // 5,000 x 2 nights = 10,000 room, 10% tax = 1,000, guest pays 11,000.
        $booking = $this->book();

        $this->assertEquals(11000.0, (float) $booking->total_price);
        $this->assertEquals(10.0, (float) $booking->commission_rate);
        $this->assertEquals(1000.0, (float) $booking->commission_amount);          // 10% of 10,000, not of 11,000
        $this->assertEquals(10000.0, (float) $booking->vendor_payout_amount);      // 9,000 + 1,000 tax
        $this->assertEquals(
            (float) $booking->total_price,
            (float) $booking->vendor_payout_amount + (float) $booking->commission_amount
        );
    }

    public function test_a_platform_coupon_is_paid_by_the_platform(): void
    {
        $this->coupon('PLATFORM10');
        $booking = $this->book(['coupon_code' => 'PLATFORM10']);

        // Guest: 10,000 - 1,000 = 9,000 + 10% tax = 9,900.
        $this->assertEquals(9900.0, (float) $booking->total_price);
        $this->assertEquals(1000.0, (float) $booking->discount_amount);
        $this->assertEquals(0.0, (float) $booking->vendor_discount_amount);

        // Hotel: exactly what it gets with no coupon at all.
        $this->assertEquals(1000.0, (float) $booking->commission_amount);
        $this->assertEquals(10000.0, (float) $booking->vendor_payout_amount);
    }

    public function test_a_hotels_own_coupon_is_paid_by_the_hotel(): void
    {
        $this->coupon('HOTEL10', $this->vendor->id);
        $booking = $this->book(['coupon_code' => 'HOTEL10']);

        $this->assertEquals(9900.0, (float) $booking->total_price);
        $this->assertEquals(1000.0, (float) $booking->vendor_discount_amount);

        // Commission follows the price the hotel chose to sell at: 10% of 9,000.
        $this->assertEquals(900.0, (float) $booking->commission_amount);
        $this->assertEquals(9000.0, (float) $booking->vendor_payout_amount);       // 8,100 + 900 tax
        $this->assertEquals(
            (float) $booking->total_price,
            (float) $booking->vendor_payout_amount + (float) $booking->commission_amount
        );
    }

    public function test_changing_the_listing_rate_does_not_touch_an_existing_booking(): void
    {
        $booking = $this->book();
        $booking->update(['payment_status' => 'paid', 'payment_method' => 'bkash', 'status' => 'completed',
            'check_in' => now()->subDays(3)->toDateString(), 'check_out' => now()->subDay()->toDateString()]);

        $before = app(AccountingService::class)->getSingleVendorAccounting($this->vendor->id);

        $this->property->update(['commission_rate' => 30]);
        Cache::flush();

        $after = app(AccountingService::class)->getSingleVendorAccounting($this->vendor->id);

        $this->assertEquals(1000.0, $before['commission_paid']);
        $this->assertEquals($before, $after);
        $this->assertEquals(10000.0, $after['withdrawable_balance']);

        // A booking made after the change uses the new rate.
        $this->assertEquals(3000.0, (float) $this->book()->commission_amount);
    }

    public function test_every_statement_shows_the_same_figures(): void
    {
        $this->coupon('PLATFORM10');
        $booking = $this->book(['coupon_code' => 'PLATFORM10']);
        $booking->update(['payment_status' => 'paid', 'payment_method' => 'bkash', 'status' => 'completed',
            'check_in' => now()->subDays(3)->toDateString(), 'check_out' => now()->subDay()->toDateString()]);

        $accounting = app(AccountingService::class);
        $single     = $accounting->getSingleVendorAccounting($this->vendor->id);
        $earnings   = $accounting->vendorEarnings($this->vendor->id);
        $statement  = $accounting->getVendorStatements($this->vendor->id)->first()->finance_stats;
        $kpis       = $accounting->getOverviewKPIs();

        foreach ([$single['commission_paid'], $earnings['commission'], $statement->commission_deducted, $kpis['platform_commission']] as $commission) {
            $this->assertEquals(1000.0, $commission);
        }
        foreach ([$single['net_earnings'], $earnings['net'], $statement->net_payable, $kpis['vendor_payable']] as $net) {
            $this->assertEquals(10000.0, $net);
        }

        // The guest paid 9,900; the platform put in the other 1,100 (the discount and its tax).
        $this->assertEquals(9900.0, $kpis['gross_booking_value']);
        $this->assertEquals(1100.0, $kpis['platform_promo_cost']);
        $this->assertTrue($accounting->auditTrialBalanceIntegrity()['is_balanced']);

        // The gateway fee (1.5% of 9,900) is the platform's cost, not the hotel's.
        $this->assertEquals(148.5, $kpis['gateway_fees']);
        $this->assertEquals(10000.0, $single['withdrawable_balance']);
    }

    public function test_a_stay_paid_at_the_hotel_leaves_the_hotel_owing_only_the_platforms_share(): void
    {
        $this->coupon('PLATFORM10');
        $booking = $this->book(['coupon_code' => 'PLATFORM10']);
        $booking->update(['status' => 'completed',
            'check_in' => now()->subDays(3)->toDateString(), 'check_out' => now()->subDay()->toDateString()]);

        $single = app(AccountingService::class)->getSingleVendorAccounting($this->vendor->id);

        // The hotel took 9,900 at the desk and is due 10,000: the platform owes it 100.
        $this->assertEquals(-100.0, $single['commission_due_at_hotel']);
        $this->assertEquals(100.0, $single['withdrawable_balance']);
    }

    public function test_old_bookings_are_settled_by_the_same_rule(): void
    {
        $id = DB::table('bookings')->insertGetId([
            'booking_reference' => 'OLD-' . Str::upper(Str::random(6)), 'property_id' => $this->property->id,
            'guest_name' => 'Old Guest', 'guest_email' => 'old@example.com', 'guest_phone' => '01700000000',
            'check_in' => $this->in, 'check_out' => $this->out, 'guests' => 2, 'nights' => 2,
            'subtotal' => 10000, 'tax_amount' => 1000, 'total_price' => 11000, 'total_amount' => 11000,
            'payment_method' => 'bkash', 'payment_status' => 'paid', 'status' => 'confirmed', 'booking_status' => 'confirmed',
            'commission_amount' => 0, 'vendor_payout_amount' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assertSame(1, VendorSettlement::backfill());

        $row = DB::table('bookings')->where('id', $id)->first();
        $this->assertEquals(10.0, (float) $row->commission_rate);
        $this->assertEquals(1000.0, (float) $row->commission_amount);
        $this->assertEquals(10000.0, (float) $row->vendor_payout_amount);

        // Once settled, the booking keeps its rate even if the listing's rate changes.
        $this->property->update(['commission_rate' => 25]);
        VendorSettlement::backfill();
        $this->assertEquals(1000.0, (float) DB::table('bookings')->where('id', $id)->value('commission_amount'));
    }
}
