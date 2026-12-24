<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AccountingLedger;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\Booking\BookingLifecycleService;
use App\Services\Booking\HotelPayment;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** "Pay at the hotel": offered hotel by hotel, confirmed by a deposit, the rest paid at the desk. */
class PayAtHotelDepositTest extends TestCase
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
        Cache::flush();
        $this->vendor = User::create(['name' => 'V', 'email' => 'v@example.com', 'password' => bcrypt('Secret123!'), 'role' => 'vendor', 'status' => 'active']);
        $this->property = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => 'Deposit Hotel', 'slug' => 'deposit-hotel', 'type' => 'hotel', 'city' => 'Dhaka',
            'address' => 'Gulshan', 'price_per_night' => 5000, 'commission_rate' => 10, 'status' => 'active', 'pay_at_hotel' => true,
        ]);
        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Deluxe', 'price_per_night' => 5000, 'total_rooms' => 1,
            'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'status' => 'active', 'free_cancellation' => true,
        ]);
        SiteSetting::set('dynamic_weekend_pricing_enabled', '0');
        SiteSetting::set('tax_rate', '10');
        $this->in  = now()->addDays(20)->toDateString();
        $this->out = now()->addDays(22)->toDateString();
    }

    private function book(array $with = [])
    {
        return $this->postJson(route('booking.store', $this->property->id), $with + [
            'guest_name' => 'Guest', 'guest_email' => 'guest@example.com', 'guest_phone' => '01711223344', 'check_in' => $this->in,
            'check_out' => $this->out, 'guests' => 2, 'rooms' => 1, 'room_id' => $this->room->id, 'payment_method' => 'pay_at_hotel',
        ]);
    }

    private function paidBooking(): Booking
    {
        $this->book()->assertOk();
        $booking = Booking::firstOrFail();
        $this->assertSame(BookingLifecycleService::PAID, $this->life()->confirmPayment($booking, 'sslcommerz', 'BANK1', 2200.0, ['bank_tran_id' => 'BANK1']));

        return $booking->fresh();
    }

    private function life(): BookingLifecycleService
    {
        return app(BookingLifecycleService::class);
    }

    private function free(): bool
    {
        return app(InventoryService::class)->checkAvailability($this->room->id, $this->in, $this->out, 1)['is_available'];
    }

    public function test_only_a_hotel_that_switched_it_on_offers_or_accepts_it(): void
    {
        $url = route('booking.form', $this->property->id) . "?room_id={$this->room->id}&check_in={$this->in}&check_out={$this->out}";
        // 5,000 x 2 nights + 10% tax = 11,000; 20% deposit = 2,200.
        $this->get($url)->assertOk()->assertSee('payment-category-selection-4"', false)->assertSee('2,200')->assertSee('8,800');
        $this->get('/hotel/deposit-hotel')->assertOk()->assertSee('pay=hotel', false);

        $this->property->update(['pay_at_hotel' => false]);
        $this->get($url)->assertOk()->assertDontSee('hotelPaymentCategoryContent" style', false);
        $this->get('/hotel/deposit-hotel')->assertOk()->assertDontSee('pay=hotel', false);
        $this->book()->assertStatus(422)->assertJsonValidationErrors('payment_method');

        $this->property->update(['pay_at_hotel' => true]);
        SiteSetting::set('allow_pay_at_hotel', '0');
        $this->book()->assertStatus(422);
        $this->assertSame(0, Booking::count());
    }

    public function test_a_room_with_its_own_offers_shows_pay_at_the_hotel_as_well(): void
    {
        $plan = $this->room->ratePlans()->create(['name' => 'Breakfast included', 'meal_plan' => 'breakfast', 'adjustment_type' => 'percent', 'adjustment' => 10, 'status' => 'active']);
        $html = $this->get('/hotel/deposit-hotel')->assertOk()->assertSee('rate_plan_id=' . $plan->id, false)->getContent();
        $this->assertSame(1, substr_count($html, 'pay=hotel'));
    }

    public function test_the_deposit_is_never_less_than_the_commission_nor_more_than_the_total(): void
    {
        $this->assertSame(2200.0, HotelPayment::deposit(11000, 1000));
        $this->assertSame(3000.0, HotelPayment::deposit(11000, 3000));
        $this->assertSame(500.0, HotelPayment::deposit(500, 900));
        $this->assertSame(201.0, HotelPayment::deposit(1001, 0));
    }

    public function test_nothing_is_confirmed_until_the_deposit_is_paid_and_then_only_once(): void
    {
        $answer = $this->book()->assertOk()->json();
        $this->assertStringContainsString('/payment/ssl/', $answer['redirect_url']);
        $booking = Booking::firstOrFail();
        $this->assertSame(['pending', 'pending', true], [$booking->status, $booking->payment_status, $booking->isAwaitingPayment()]);
        $this->assertNotNull($booking->payment_expires_at);
        $this->assertSame(0, AccountingLedger::count());

        // Neither the hotel nor an admin can confirm it without the money.
        $this->actingAs($this->vendor)->post(route('vendor.bookings.update-status', $booking->booking_reference), ['status' => 'confirmed']);
        $this->assertSame('pending', $booking->fresh()->status);

        $this->assertSame(BookingLifecycleService::AMOUNT_MISMATCH, $this->life()->confirmPayment($booking, 'sslcommerz', 'X', 100.0));
        $this->assertSame('pending', $booking->fresh()->status);

        $this->assertSame(BookingLifecycleService::PAID, $this->life()->confirmPayment($booking, 'sslcommerz', 'B1', 2200.0));
        $this->assertSame(BookingLifecycleService::ALREADY_PAID, $this->life()->confirmPayment($booking, 'sslcommerz', 'B1', 2200.0));
        $booking->refresh();
        $this->assertSame(['confirmed', 'unpaid', 'pay_at_hotel'], [$booking->status, $booking->payment_status, $booking->payment_method]);
        $this->assertSame(8800.0, $booking->balanceAtHotel());
        $this->assertSame([2200.0], AccountingLedger::pluck('gross_amount')->map(fn ($v) => (float) $v)->all());
    }

    public function test_the_gateway_is_asked_for_the_deposit_only(): void
    {
        Http::fake(['*' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://pay.example/x'])]);
        config(['services.sslcommerz.store_id' => 'realstore', 'services.sslcommerz.store_password' => 'realpass']);
        $this->book()->assertOk();
        $this->get(route('payment.ssl.sandbox-redirect', Booking::value('booking_reference')))->assertRedirect('https://pay.example/x');
        Http::assertSent(fn ($r) => ($r['total_amount'] ?? null) === '2200.00');
    }

    public function test_an_unpaid_deposit_expires_and_frees_the_room(): void
    {
        $this->book()->assertOk();
        $this->assertFalse($this->free());
        $this->assertSame(0, $this->life()->expireUnpaid());
        Booking::query()->update(['payment_expires_at' => now()->subMinute()]);
        $this->assertSame(1, $this->life()->expireUnpaid());
        $this->assertSame('cancelled', Booking::value('status'));
        $this->assertTrue($this->free());

        // A confirmed one never expires.
        Booking::query()->delete();
        $this->paidBooking();
        $this->travel(2)->days();
        $this->assertSame(0, $this->life()->expireUnpaid());
    }

    public function test_cancelling_returns_the_deposit_only_when_the_rate_is_refundable(): void
    {
        $booking = $this->paidBooking();
        $this->assertTrue($booking->is_refundable);
        $this->assertTrue($this->life()->cancel($booking, 'Cancelled by guest'));
        $booking->refresh();
        $this->assertSame('refund_pending', $booking->payment_status);
        $refund = AccountingLedger::where('type', 'refund')->firstOrFail();
        $this->assertSame([2200.0, 0.0, 0.0], [(float) $refund->gross_amount, (float) $refund->commission_amount, (float) $refund->net_amount]);
        $this->assertTrue($this->free());
        // The late duplicate of the gateway's message must not bring it back.
        $this->assertSame(BookingLifecycleService::ALREADY_PAID, $this->life()->confirmPayment($booking, 'sslcommerz', 'BANK1', 2200.0));
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_a_non_refundable_cancellation_and_a_no_show_keep_the_deposit(): void
    {
        $booking = $this->paidBooking();
        $booking->update(['is_refundable' => false]);
        $this->life()->cancel($booking, 'Cancelled by guest');
        $this->assertSame('unpaid', $booking->fresh()->payment_status);
        $this->assertSame(0, AccountingLedger::where('type', 'refund')->count());

        Booking::query()->delete();
        $late = $this->paidBooking();
        $this->travelTo(now()->addDays(20)->setTime(20, 0));
        $this->assertTrue($this->life()->markNoShow($late)['ok']);
        $this->assertSame(['cancelled', 'unpaid'], [$late->fresh()->status, $late->fresh()->payment_status]);
        $this->assertSame(0, AccountingLedger::where('type', 'refund')->count());
    }

    public function test_the_gateway_refund_sends_back_the_deposit_and_not_the_total(): void
    {
        $booking = $this->paidBooking();
        $this->life()->cancel($booking, 'x');
        $sent = null;
        $this->mock(\App\Services\Payment\SSLCommerzPaymentService::class, function ($m) use (&$sent) {
            $m->shouldReceive('refund')->once()->andReturnUsing(function ($tran, $amount) use (&$sent) {
                $sent = [$tran, $amount];
                return ['ok' => true, 'state' => 'success', 'reference' => 'RF1', 'message' => 'ok'];
            });
        });
        $admin = User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('Secret123!'), 'role' => 'super_admin', 'status' => 'active']);
        $this->actingAs($admin)->post(route('admin.bookings.gateway-refund', $booking->id));
        $this->assertSame(['BANK1', 2200.0], $sent);
        $this->assertSame('refunded', $booking->fresh()->payment_status);
        $this->assertSame(1, AccountingLedger::where('type', 'refund')->count());
    }

    public function test_hotel_and_platform_each_end_with_their_share(): void
    {
        $booking = $this->paidBooking();
        // Commission 10% of 10,000 = 1,000. The platform holds 2,200, so 1,200 is the hotel's.
        $acc = fn () => app(AccountingService::class)->getSingleVendorAccounting($this->vendor->id);
        $this->assertSame([1200.0, 0.0, 0.0], [$acc()['escrow_future_balance'], $acc()['withdrawable_balance'], $acc()['commission_due_at_hotel']]);

        $this->actingAs($this->vendor)->post(route('vendor.bookings.update-payment', $booking->id), ['payment_status' => 'paid']);
        DB::table('bookings')->update(['check_in' => now()->subDays(3)->toDateString(), 'check_out' => now()->subDay()->toDateString(), 'status' => 'completed']);
        $this->assertSame([0.0, 1200.0, 0.0], [$acc()['escrow_future_balance'], $acc()['withdrawable_balance'], $acc()['commission_due_at_hotel']]);
        $row = app(AccountingService::class)->getVendorStatements($this->vendor->id)->first()->finance_stats;
        $this->assertSame(1200.0, $row->available_balance);
        // The two payments add up to the guest's total, commission counted once.
        $this->assertEquals(11000.0, (float) AccountingLedger::sum('gross_amount'));
        $this->assertEquals(1000.0, (float) AccountingLedger::sum('commission_amount'));

        // A deposit smaller than the platform's share leaves the hotel owing the difference.
        DB::table('bookings')->update(['deposit_amount' => 400]);
        $this->assertSame([0.0, 600.0], [$acc()['withdrawable_balance'], $acc()['commission_due_at_hotel']]);
    }

    public function test_a_kept_deposit_pays_the_commission_and_the_rest_goes_to_the_hotel(): void
    {
        $booking = $this->paidBooking();
        $this->travelTo(now()->addDays(20)->setTime(20, 0));
        $this->assertTrue($this->life()->markNoShow($booking)['ok']);

        $service = app(AccountingService::class);
        $acc = fn () => $service->getSingleVendorAccounting($this->vendor->id);
        // Deposit 2,200, commission 1,000: the hotel gets 1,200, once the booked stay is over.
        $this->assertSame([1200.0, 0.0, 0.0], [$acc()['escrow_future_balance'], $acc()['withdrawable_balance'], $acc()['commission_due_at_hotel']]);
        $this->travelTo(now()->addDays(3));
        $this->assertSame([0.0, 1200.0, 1000.0, 2200.0], [$acc()['escrow_future_balance'], $acc()['withdrawable_balance'], $acc()['commission_paid'], $acc()['gross_revenue']]);
        $this->assertSame(1200.0, $service->getVendorStatements($this->vendor->id)->first()->finance_stats->available_balance);
        $earned = $service->vendorEarnings($this->vendor->id);
        $this->assertSame([2200.0, 1000.0, 1200.0], [$earned['gross'], $earned['commission'], $earned['net']]);

        Cache::flush();
        $kpi = $service->getOverviewKPIs();
        $this->assertSame([2200.0, 1000.0, 1200.0, 0.0], [$kpi['gross_booking_value'], $kpi['platform_commission'], $kpi['vendor_payable'], $kpi['platform_promo_cost']]);
        $this->assertTrue($service->auditTrialBalanceIntegrity()['is_balanced']);
        $this->assertSame([2200.0, 1000.0, 1200.0], array_map(fn ($c) => (float) AccountingLedger::sum($c), ['gross_amount', 'commission_amount', 'net_amount']));

        // Returned after all: nobody keeps a share.
        DB::table('bookings')->update(['payment_status' => 'refunded']);
        $this->assertSame([0.0, 0.0], [$acc()['withdrawable_balance'], $acc()['commission_paid']]);
    }

    public function test_every_page_that_shows_the_booking_tells_the_deposit_and_the_rest(): void
    {
        $guest = User::create(['name' => 'G', 'email' => 'guest@example.com', 'password' => bcrypt('Secret123!'), 'role' => 'customer', 'status' => 'active']);
        $this->actingAs($guest);
        $this->book()->assertOk();
        $booking = Booking::firstOrFail();
        $this->get(route('payment.pending', $booking->booking_reference))->assertOk()->assertSee('Deposit due')->assertSee('2,200')->assertDontSee('11,000');
        $this->life()->confirmPayment($booking, 'sslcommerz', 'BANK1', 2200.0);
        foreach (['/booking/confirmation/', '/booking/invoice/', '/booking/voucher/'] as $page) {
            $this->get($page . $booking->booking_reference)->assertOk()->assertSee('8,800');
        }
        $this->get('/my-bookings')->assertOk()->assertSee('8,800');
        $this->assertStringContainsString('8,800', (new \App\Mail\BookingConfirmationMail($booking->fresh(), $this->property, $this->room))->render());
        $this->actingAs($this->vendor)->get(route('vendor.bookings.show', $booking->id))->assertOk()->assertSee('8,800');
        $admin = User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('Secret123!'), 'role' => 'super_admin', 'status' => 'active']);
        $this->actingAs($admin)->get(route('admin.bookings.show', $booking->id))->assertOk()->assertSee('8,800');
    }

    public function test_check_in_times_read_the_same_whatever_form_they_were_saved_in(): void
    {
        foreach (["2:00\u{202f}PM" => '14:00', '12:00 PM' => '12:00', '12:15 AM' => '00:15', '14:00:00' => '14:00', '14:00' => '14:00'] as $saved => $shown) {
            $this->assertSame($shown, Property::clock($saved));
        }
    }
}
