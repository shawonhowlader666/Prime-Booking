<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BannedIp;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Models\PackageBooking;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomAvailability;
use App\Models\TourPackage;
use App\Models\User;
use App\Models\VendorSubscription;
use App\Notifications\InquiryReplied;
use App\Services\ICalSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Platform operations: partner plan approval, operational registers, inquiry replies,
 * front-desk check-in / no-show, IP blocking and the saved external calendar sync.
 */
class PlatformOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $admin;
    private User $vendor;
    private User $otherVendor;
    private User $customer;
    private Property $property;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Mail::fake();
        Notification::fake();

        $this->superAdmin  = $this->user('super_admin');
        $this->admin       = $this->user('admin');
        $this->vendor      = $this->user('vendor');
        $this->otherVendor = $this->user('vendor');
        $this->customer    = $this->user('customer');
        $this->property    = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => 'Ops Hotel', 'slug' => 'ops-hotel', 'type' => 'hotel', 'city' => 'Dhaka',
            'address' => 'Gulshan', 'price_per_night' => 5000, 'commission_rate' => 10, 'status' => 'active',
            'description' => 'Ops.',
            'contact_phone' => '+8801700000000', 'checkin_time' => '14:00', 'checkout_time' => '12:00',
            'primary_image' => 'https://cdn.example.com/cover.jpg',
            'images' => array_map(fn ($i) => ['url' => "https://cdn.example.com/p{$i}.jpg", 'category' => 'property_views', 'title' => 'Photo'], range(1, 5)),
        ]);
        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Deluxe', 'price_per_night' => 5000,
            'total_rooms' => 3, 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'status' => 'active',
            'bed_type' => '1 King Bed', 'images' => ['https://cdn.example.com/room.jpg'],
        ]);
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' User', 'email' => $role . '_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => 'active',
        ]);
    }

    private function booking(array $overrides = []): Booking
    {
        return Booking::create($overrides + [
            'booking_reference' => 'OP-' . Str::upper(Str::random(8)), 'property_id' => $this->property->id, 'room_id' => $this->room->id,
            'user_id' => $this->customer->id, 'guest_name' => 'Guest', 'guest_email' => 'guest@example.com', 'guest_phone' => '01700000000',
            'check_in' => now()->toDateString(), 'check_out' => now()->addDays(2)->toDateString(),
            'guests' => 2, 'nights' => 2, 'total_price' => 10000, 'total_amount' => 10000, 'currency' => 'BDT',
            'payment_method' => 'pay_at_hotel', 'payment_status' => 'unpaid', 'status' => 'confirmed',
        ]);
    }

    // ── Operational registers ────────────────────────────────────────────

    public function test_admin_registers_render(): void
    {
        foreach (['admin.subscriptions.index', 'admin.transactions.index', 'admin.price-alerts.index', 'admin.search-insights.index'] as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }

        $this->actingAs($this->superAdmin)->get(route('admin.banned-ips.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.banned-ips.index'))->assertNotFound();
        $this->actingAs($this->vendor)->get(route('admin.transactions.index'))->assertNotFound();
    }

    // ── Partner plans ────────────────────────────────────────────────────

    public function test_admin_activates_a_pending_plan_and_retires_the_old_one(): void
    {
        $old = VendorSubscription::create(['vendor_id' => $this->vendor->id, 'plan_name' => 'Starter Partner', 'price' => 0,
            'billing_cycle' => 'monthly', 'starts_at' => now()->subMonth(), 'ends_at' => now()->addMonth(), 'status' => 'active']);
        $requested = VendorSubscription::create(['vendor_id' => $this->vendor->id, 'plan_name' => 'Pro Partner', 'price' => 2500,
            'billing_cycle' => 'monthly', 'starts_at' => now()->subDays(5), 'ends_at' => now()->addDays(25), 'status' => 'pending']);

        $this->actingAs($this->admin)->post(route('admin.subscriptions.approve', $requested->id))->assertRedirect()->assertSessionHas('success');

        $this->assertSame('active', $requested->fresh()->status);
        $this->assertSame('cancelled', $old->fresh()->status);
        $this->assertTrue($requested->fresh()->starts_at->isToday());

        // A plan that is not pending cannot be activated again.
        $this->actingAs($this->admin)->post(route('admin.subscriptions.approve', $old->id))->assertSessionHas('error');
        $this->assertSame('cancelled', $old->fresh()->status);
    }

    public function test_admin_declines_a_plan_request(): void
    {
        $requested = VendorSubscription::create(['vendor_id' => $this->vendor->id, 'plan_name' => 'Pro Partner', 'price' => 2500,
            'billing_cycle' => 'monthly', 'starts_at' => now(), 'ends_at' => now()->addMonth(), 'status' => 'pending']);

        $this->actingAs($this->admin)->post(route('admin.subscriptions.reject', $requested->id))->assertSessionHas('success');
        $this->assertSame('cancelled', $requested->fresh()->status);
    }

    // ── Inquiries ────────────────────────────────────────────────────────

    public function test_admin_reply_is_saved_and_emailed_to_the_guest(): void
    {
        $inquiry = Inquiry::create(['name' => 'Rahim', 'phone' => '01711111111', 'email' => 'rahim@example.com',
            'message' => 'Is breakfast included?', 'status' => 'pending', 'property_id' => $this->property->id]);

        $this->actingAs($this->admin)->post(route('admin.inquiries.reply', $inquiry->id), ['reply' => 'Yes, for two guests.'])
            ->assertRedirect()->assertSessionHas('success');

        $inquiry->refresh();
        $this->assertSame('Yes, for two guests.', $inquiry->reply);
        $this->assertSame('answered', $inquiry->status);
        $this->assertSame($this->admin->id, (int) $inquiry->replied_by);
        Notification::assertSentOnDemand(InquiryReplied::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'rahim@example.com');
    }

    public function test_reply_without_guest_email_is_saved_but_not_mailed(): void
    {
        $inquiry = Inquiry::create(['name' => 'Karim', 'phone' => '01722222222', 'message' => 'Parking?', 'status' => 'pending',
            'property_id' => $this->property->id, 'vendor_id' => $this->vendor->id]);

        $this->actingAs($this->vendor)->post(route('vendor.inquiries.reply', $inquiry->id), ['reply' => 'Free parking.'])->assertSessionHas('success');

        $this->assertSame('Free parking.', $inquiry->fresh()->reply);
        Notification::assertNothingSent();
    }

    public function test_inquiry_list_shows_real_rows_only(): void
    {
        $this->actingAs($this->admin)->get(route('admin.inquiries.index'))->assertOk()->assertDontSee('Kamrul Islam')->assertSee('No Inquiries Found');
    }

    // ── Front desk ───────────────────────────────────────────────────────

    public function test_vendor_checks_a_guest_in_once(): void
    {
        $booking = $this->booking();

        $this->actingAs($this->vendor)->post(route('vendor.bookings.front-desk', $booking->booking_reference), ['action' => 'check_in'])->assertSessionHas('success');
        $this->assertNotNull($booking->fresh()->checked_in_at);
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->actingAs($this->vendor)->post(route('vendor.bookings.front-desk', $booking->booking_reference), ['action' => 'check_in'])->assertSessionHas('error');
        $this->actingAs($this->vendor)->post(route('vendor.bookings.front-desk', $booking->booking_reference), ['action' => 'no_show'])->assertSessionHas('error');
        $this->assertNull($booking->fresh()->no_show_at);
    }

    public function test_check_in_is_refused_before_the_arrival_date(): void
    {
        $booking = $this->booking(['check_in' => now()->addDays(3)->toDateString(), 'check_out' => now()->addDays(5)->toDateString()]);

        $this->actingAs($this->vendor)->post(route('vendor.bookings.front-desk', $booking->booking_reference), ['action' => 'check_in'])->assertSessionHas('error');
        $this->actingAs($this->vendor)->post(route('vendor.bookings.front-desk', $booking->booking_reference), ['action' => 'no_show'])->assertSessionHas('error');

        $this->assertNull($booking->fresh()->checked_in_at);
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_no_show_cancels_the_stay_and_keeps_money_already_paid(): void
    {
        $booking = $this->booking(['payment_method' => 'sslcommerz', 'payment_status' => 'paid']);

        $this->actingAs($this->admin)->post(route('admin.bookings.front-desk', $booking->id), ['action' => 'no_show'])->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame('paid', $booking->payment_status);
        $this->assertNotNull($booking->no_show_at);
    }

    public function test_another_vendor_cannot_use_the_front_desk(): void
    {
        $booking = $this->booking();

        $this->actingAs($this->otherVendor)->post(route('vendor.bookings.front-desk', $booking->booking_reference), ['action' => 'check_in'])->assertNotFound();
        $this->assertNull($booking->fresh()->checked_in_at);
    }

    // ── Package reservations ─────────────────────────────────────────────

    public function test_vendor_sees_and_updates_only_their_own_package_reservations(): void
    {
        $mine   = TourPackage::create(['vendor_id' => $this->vendor->id, 'title' => 'Sundarbans Tour', 'slug' => 'sundarbans-tour', 'destination' => 'Khulna',
            'duration_days' => 3, 'duration_nights' => 2, 'price_per_person' => 9000, 'status' => 'active', 'is_active' => true]);
        $theirs = TourPackage::create(['vendor_id' => $this->otherVendor->id, 'title' => 'Sylhet Tour', 'slug' => 'sylhet-tour', 'destination' => 'Sylhet',
            'duration_days' => 2, 'duration_nights' => 1, 'price_per_person' => 6000, 'status' => 'active', 'is_active' => true]);

        $row = fn (TourPackage $p, string $ref) => PackageBooking::create(['booking_reference' => $ref, 'package_id' => $p->id, 'guest_name' => 'Guest ' . $ref,
            'guest_phone' => '01700000000', 'guest_email' => 'pkg@example.com', 'travel_date' => now()->addDays(10)->toDateString(), 'guests' => 2, 'total_amount' => 18000,
            'payment_method' => 'pay_at_hotel', 'payment_status' => 'pending', 'status' => 'pending']);
        $own   = $row($mine, 'PKG-MINE');
        $other = $row($theirs, 'PKG-THEIRS');

        $this->actingAs($this->vendor)->get(route('vendor.packages.bookings'))->assertOk()->assertSee('PKG-MINE')->assertDontSee('PKG-THEIRS');

        $this->actingAs($this->vendor)->post(route('vendor.packages.bookings.status', $own->id), ['status' => 'confirmed'])->assertSessionHas('success');
        $this->assertSame('confirmed', $own->fresh()->status);

        $this->actingAs($this->vendor)->post(route('vendor.packages.bookings.status', $other->id), ['status' => 'cancelled'])->assertNotFound();
        $this->assertSame('pending', $other->fresh()->status);
    }

    // ── IP blocking ──────────────────────────────────────────────────────

    public function test_blocked_address_cannot_open_the_website(): void
    {
        $this->actingAs($this->superAdmin)->post(route('admin.banned-ips.store'), ['ip_address' => '203.0.113.9', 'reason' => 'Fraud'])->assertSessionHas('success');
        $this->assertDatabaseHas('banned_ips', ['ip_address' => '203.0.113.9', 'banned_by' => $this->superAdmin->id]);

        auth()->logout();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/robots.txt')->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->get('/robots.txt')->assertOk();

        $this->actingAs($this->superAdmin)->delete(route('admin.banned-ips.destroy', BannedIp::first()->id))->assertSessionHas('success');
        auth()->logout();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/robots.txt')->assertOk();
    }

    public function test_admin_cannot_block_their_own_address(): void
    {
        $this->actingAs($this->superAdmin)->post(route('admin.banned-ips.store'), ['ip_address' => '127.0.0.1'])->assertSessionHas('error');
        $this->assertDatabaseCount('banned_ips', 0);
    }

    public function test_banning_and_reinstating_an_account_manages_its_address_block(): void
    {
        \App\Models\ActivityLog::create(['user_id' => $this->customer->id, 'user_name' => 'Customer', 'action' => 'login',
            'description' => 'Signed in', 'ip_address' => '198.51.100.7']);

        $this->actingAs($this->admin)->post(route('admin.users.ban', $this->customer->id))->assertRedirect();
        $this->assertDatabaseHas('banned_ips', ['ip_address' => '198.51.100.7', 'user_id' => $this->customer->id, 'banned_by' => $this->admin->id]);

        $this->actingAs($this->admin)->post(route('admin.users.activate', $this->customer->id))->assertRedirect();
        $this->assertDatabaseMissing('banned_ips', ['ip_address' => '198.51.100.7']);
    }

    // ── External calendar sync ───────────────────────────────────────────

    private function feed(array $events): string
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0'];
        foreach ($events as [$start, $end]) {
            array_push($lines, 'BEGIN:VEVENT', "DTSTART;VALUE=DATE:{$start}", "DTEND;VALUE=DATE:{$end}", 'SUMMARY:Reserved', 'END:VEVENT');
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines);
    }

    public function test_saved_calendar_closes_reserved_nights_and_reopens_released_ones(): void
    {
        $d = fn (int $days) => now()->addDays($days)->format('Ymd');
        $day = fn (int $days) => now()->addDays($days)->toDateString();

        // A night the property closed by hand must survive every sync.
        RoomAvailability::create(['room_id' => $this->room->id, 'date' => $day(20), 'is_blocked' => true, 'available_qty' => 0]);

        Http::fake(['8.8.8.8/*' => Http::sequence()
            ->push($this->feed([[$d(5), $d(7)], [$d(20), $d(21)]]))
            ->push($this->feed([[$d(6), $d(7)]]))]);

        $service = app(ICalSyncService::class);
        $url = 'https://8.8.8.8/calendar.ics';

        $this->assertTrue($service->importExternalIcs($this->room, $url)['success']);
        $this->assertSame($url, $this->room->fresh()->ical_import_url);
        $this->assertNotNull($this->room->fresh()->ical_synced_at);

        $blocked = fn (int $days) => (bool) RoomAvailability::where('room_id', $this->room->id)->whereDate('date', $day($days))->value('is_blocked');
        $this->assertTrue($blocked(5));
        $this->assertTrue($blocked(6));
        $this->assertFalse($blocked(7), 'The check-out day stays sellable.');

        // The scheduler repeats the import: night 5 was released on the other site.
        $this->artisan('ical:sync')->assertSuccessful();
        $this->assertFalse($blocked(5));
        $this->assertTrue($blocked(6));
        $this->assertTrue($blocked(20), 'A manual block is never opened by the feed.');

        $service->disconnect($this->room->fresh());
        $this->assertFalse($blocked(6));
        $this->assertTrue($blocked(20));
        $this->assertNull($this->room->fresh()->ical_import_url);
    }

    public function test_private_network_calendar_addresses_are_refused(): void
    {
        Http::fake();
        $service = app(ICalSyncService::class);

        foreach (['https://127.0.0.1/cal.ics', 'https://10.0.0.5/cal.ics', 'https://192.168.1.1/cal.ics', 'http://8.8.8.8/cal.ics'] as $url) {
            $this->assertFalse($service->importExternalIcs($this->room, $url)['success'], $url);
        }

        Http::assertNothingSent();
        $this->assertNull($this->room->fresh()->ical_import_url);
    }

    public function test_vendor_cannot_sync_a_room_of_another_vendor(): void
    {
        Http::fake();
        $this->actingAs($this->otherVendor)->post(route('vendor.rooms.ical.import', $this->room->id), ['ics_url' => 'https://8.8.8.8/cal.ics'])->assertForbidden();
        $this->actingAs($this->otherVendor)->post(route('vendor.rooms.ical.disconnect', $this->room->id))->assertForbidden();
        Http::assertNothingSent();
    }

    // ── Staff-entered reservations ───────────────────────────────────────

    private function manual(array $overrides = []): array
    {
        return $overrides + [
            'property_id' => $this->property->id, 'room_id' => $this->room->id,
            'check_in' => now()->addDays(3)->toDateString(), 'check_out' => now()->addDays(5)->toDateString(),
            'rooms' => 1, 'guests' => 2, 'guest_name' => 'Walk In Guest', 'guest_phone' => '01733333333',
        ];
    }

    public function test_vendor_takes_a_walk_in_reservation_without_an_email(): void
    {
        $this->actingAs($this->vendor)->get(route('vendor.bookings.create', ['property_id' => $this->property->id]))->assertOk()->assertSee('Deluxe');

        $this->actingAs($this->vendor)->post(route('vendor.bookings.quote-manual'), $this->manual())
            ->assertOk()->assertJson(['ok' => true, 'nights' => 2]);

        $this->actingAs($this->vendor)->post(route('vendor.bookings.store-manual'), $this->manual())->assertRedirect()->assertSessionHas('success');

        $booking = Booking::where('guest_phone', '01733333333')->firstOrFail();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('cash', $booking->payment_method);
        $this->assertSame('unpaid', $booking->payment_status);
        $this->assertNull($booking->guest_email);
        $this->assertNull($booking->user_id);
        $this->assertSame(2, (int) $booking->nights);
        $this->assertGreaterThan(0, (float) $booking->total_price);
        $this->assertStringStartsWith('PRM-', $booking->booking_reference);
    }

    public function test_manual_reservation_paid_in_cash_reaches_the_ledger(): void
    {
        $this->actingAs($this->admin)->post(route('admin.bookings.store-manual'), $this->manual(['payment_received' => 1, 'guest_email' => 'walkin@example.com']))
            ->assertRedirect()->assertSessionHas('success');

        $booking = Booking::where('guest_email', 'walkin@example.com')->firstOrFail();
        $this->assertSame('paid', $booking->payment_status);
        $this->assertDatabaseHas('accounting_ledgers', ['booking_id' => $booking->id, 'type' => 'credit']);
    }

    public function test_manual_reservation_cannot_oversell_the_room(): void
    {
        // Three identical rooms: the first reservation takes them all.
        $this->actingAs($this->vendor)->post(route('vendor.bookings.store-manual'), $this->manual(['rooms' => 3, 'guests' => 6]))->assertSessionHas('success');

        $this->actingAs($this->vendor)->post(route('vendor.bookings.store-manual'), $this->manual(['guest_phone' => '01744444444']))->assertSessionHas('error');
        $this->actingAs($this->vendor)->post(route('vendor.bookings.quote-manual'), $this->manual())->assertStatus(422)->assertJson(['ok' => false]);

        $this->assertSame(1, Booking::count());
    }

    public function test_vendor_cannot_take_a_reservation_for_another_vendors_property(): void
    {
        $this->actingAs($this->otherVendor)->post(route('vendor.bookings.store-manual'), $this->manual())->assertNotFound();
        $this->actingAs($this->otherVendor)->get(route('vendor.bookings.create', ['property_id' => $this->property->id]))->assertOk()->assertDontSee('Deluxe');
        $this->assertSame(0, Booking::count());
    }

    public function test_manual_reservation_rejects_a_past_check_in(): void
    {
        $this->actingAs($this->vendor)->post(route('vendor.bookings.store-manual'), $this->manual(['check_in' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('check_in');
        $this->assertSame(0, Booking::count());
    }

    // ── Gateway refund ───────────────────────────────────────────────────

    private function paidOnline(): Booking
    {
        config(['services.sslcommerz.store_id' => 'teststore', 'services.sslcommerz.store_password' => 'testpass', 'services.sslcommerz.is_sandbox' => true]);

        $booking = $this->booking(['payment_method' => 'sslcommerz', 'payment_status' => 'paid',
            'check_in' => now()->addDays(9)->toDateString(), 'check_out' => now()->addDays(11)->toDateString()]);

        \App\Models\PaymentTransaction::create(['booking_id' => $booking->id, 'gateway_code' => 'sslcommerz', 'txn_id' => 'TXN-' . $booking->id,
            'amount' => 10000, 'currency' => 'BDT', 'status' => 'verified', 'gateway_response' => ['bank_tran_id' => 'BANK123'], 'verified_at' => now()]);

        return $booking;
    }

    public function test_gateway_refund_is_recorded_only_when_the_gateway_confirms_it(): void
    {
        $booking = $this->paidOnline();
        Http::fake(['*merchantTransIDvalidationAPI.php*' => Http::response(['APIConnect' => 'DONE', 'bank_tran_id' => 'BANK123',
            'refund_ref_id' => 'REF-777', 'status' => 'success', 'errorReason' => ''])]);

        $this->actingAs($this->admin)->post(route('admin.bookings.gateway-refund', $booking->id))->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('refunded', $booking->payment_status);
        $this->assertSame('REF-777', $booking->refund_reference);
        $this->assertNotNull($booking->refunded_at);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'bank_tran_id=BANK123') && str_contains($request->url(), 'refund_amount=10000.00'));

        // Already refunded: the gateway is not asked a second time.
        Http::fake();
        $this->actingAs($this->admin)->post(route('admin.bookings.gateway-refund', $booking->id))->assertSessionHas('error');
        Http::assertNothingSent();
    }

    public function test_refused_gateway_refund_leaves_the_payment_untouched(): void
    {
        $booking = $this->paidOnline();
        Http::fake(['*merchantTransIDvalidationAPI.php*' => Http::response(['APIConnect' => 'DONE', 'status' => 'failed', 'errorReason' => 'Insufficient balance'])]);

        $this->actingAs($this->admin)->post(route('admin.bookings.gateway-refund', $booking->id))
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'Insufficient balance'));

        $this->assertSame('paid', $booking->fresh()->payment_status);
        $this->assertNull($booking->fresh()->refund_reference);
    }

    public function test_gateway_refund_is_not_offered_for_other_payment_methods(): void
    {
        Http::fake();
        $booking = $this->booking(['payment_method' => 'bkash', 'payment_status' => 'paid']);

        $this->actingAs($this->admin)->post(route('admin.bookings.gateway-refund', $booking->id))->assertSessionHas('error');
        Http::assertNothingSent();
        $this->assertSame('paid', $booking->fresh()->payment_status);
    }

    // ── Admin section access ─────────────────────────────────────────────

    public function test_limited_admin_opens_only_the_granted_sections(): void
    {
        $this->actingAs($this->superAdmin)->post(route('admin.users.sections', $this->admin->id), ['limit' => 1, 'sections' => ['support', 'content']])
            ->assertSessionHas('success');

        $admin = $this->admin->fresh();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.support.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.inquiries.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.blog.index'))->assertOk();

        foreach (['admin.bookings.index', 'admin.accounts.index', 'admin.users.index', 'admin.settings.index', 'admin.transactions.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertRedirect(route('admin.dashboard'));
        }

        // A write to a closed section is refused too, not only its pages.
        $this->actingAs($admin)->post(route('admin.users.ban', $this->customer->id))->assertRedirect(route('admin.dashboard'));
        $this->assertSame('active', $this->customer->fresh()->status);
    }

    public function test_unlimited_admin_and_super_admin_keep_the_whole_panel(): void
    {
        $this->actingAs($this->admin)->get(route('admin.accounts.index'))->assertOk();

        $this->actingAs($this->superAdmin)->post(route('admin.users.sections', $this->admin->id), ['limit' => 1, 'sections' => []])->assertSessionHas('success');
        $this->actingAs($this->admin->fresh())->get(route('admin.accounts.index'))->assertRedirect(route('admin.dashboard'));

        $this->actingAs($this->superAdmin)->post(route('admin.users.sections', $this->admin->id), ['limit' => 0])->assertSessionHas('success');
        $this->assertNull($this->admin->fresh()->getAttributes()['admin_sections']);
        $this->actingAs($this->admin->fresh())->get(route('admin.accounts.index'))->assertOk();
    }

    public function test_only_a_super_admin_sets_section_access_and_only_for_admins(): void
    {
        $other = $this->user('admin');

        $this->actingAs($this->admin)->post(route('admin.users.sections', $other->id), ['limit' => 1, 'sections' => ['support']])->assertNotFound();
        $this->assertNull($other->fresh()->getAttributes()['admin_sections']);

        $this->actingAs($this->superAdmin)->post(route('admin.users.sections', $this->vendor->id), ['limit' => 1, 'sections' => ['support']])->assertSessionHas('error');
        $this->actingAs($this->superAdmin)->post(route('admin.users.sections', $other->id), ['limit' => 1, 'sections' => ['not-a-section']])->assertSessionHasErrors('sections.0');
    }

    public function test_every_admin_page_belongs_to_a_section(): void
    {
        $known = array_merge(['dashboard', 'api', 'my', 'payment-gateways', 'banned-ips'], ...array_values(array_map(fn ($s) => $s['paths'], config('admin-sections'))));

        $unmapped = [];
        foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
            $parts = explode('/', trim($route->uri(), '/'));
            // Only pages behind the admin sign-in; the public sign-in decoys are not panel pages.
            if (in_array('admin.section', $route->gatherMiddleware(), true) && isset($parts[1]) && ! in_array($parts[1], $known, true)) {
                $unmapped[] = $route->uri();
            }
        }

        $this->assertSame([], $unmapped, 'Admin URLs without a section in config/admin-sections.php');
    }
}
