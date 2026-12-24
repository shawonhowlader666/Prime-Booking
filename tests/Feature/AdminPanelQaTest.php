<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AccountingLedger;
use App\Models\Booking;
use App\Models\PaymentGateway;
use App\Models\Property;
use App\Models\Room;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Rules found missing while the admin panel was tested by hand in a browser.
 * Each test fails on the code as it was before the fix.
 */
class AdminPanelQaTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $vendor;
    private Property $property;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Mail::fake();
        Http::fake();

        $this->super  = $this->user('super_admin');
        $this->vendor = $this->user('vendor');

        $this->property = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => 'QA Hotel', 'slug' => 'qa-hotel', 'type' => 'hotel', 'city' => 'Dhaka',
            'address' => 'Gulshan', 'price_per_night' => 5000, 'commission_rate' => 10, 'status' => 'active',
            'description' => 'A real test property description.',
        ]);
        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Deluxe', 'price_per_night' => 5000,
            'total_rooms' => 3, 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'status' => 'active',
        ]);
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' User', 'email' => $role . '_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => 'active',
        ]);
    }

    private function booking(string $status, string $payment, array $extra = []): Booking
    {
        return Booking::create(array_merge([
            'booking_reference' => 'QA-' . Str::upper(Str::random(8)), 'property_id' => $this->property->id, 'room_id' => $this->room->id,
            'guest_name' => 'Guest', 'guest_email' => 'guest@example.com', 'guest_phone' => '01700000000',
            'check_in' => now()->addDays(10)->toDateString(), 'check_out' => now()->addDays(12)->toDateString(),
            'guests' => 2, 'nights' => 2, 'total_price' => 10000, 'total_amount' => 10000, 'currency' => 'BDT',
            'payment_method' => 'pay_at_hotel', 'payment_status' => $payment, 'status' => $status,
        ], $extra));
    }

    public function test_a_cancelled_booking_cannot_be_brought_back_and_a_future_stay_cannot_be_completed(): void
    {
        $cancelled = $this->booking('cancelled', 'pending');
        $this->actingAs($this->super)->post("/admin/bookings/{$cancelled->id}/status", ['status' => 'confirmed'])->assertSessionHas('error');
        $this->assertSame('cancelled', $cancelled->fresh()->status);

        $confirmed = $this->booking('confirmed', 'pending');
        $this->actingAs($this->super)->post("/admin/bookings/{$confirmed->id}/status", ['status' => 'completed'])->assertSessionHas('error');
        $this->assertSame('confirmed', $confirmed->fresh()->status);
    }

    public function test_booking_export_keeps_the_page_filter_and_neutralises_spreadsheet_formulas(): void
    {
        $this->booking('confirmed', 'pending', ['guest_name' => '=HYPERLINK("http://evil.test","x")']);
        $other = $this->booking('cancelled', 'pending', ['guest_name' => 'Hidden Guest']);

        $csv = $this->actingAs($this->super)->get('/admin/bookings/export/csv?status=confirmed')->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString($other->booking_reference, $csv);
    }

    public function test_a_payout_needs_a_payee_and_cannot_exceed_what_the_vendor_has_earned(): void
    {
        $base = ['amount' => 5000, 'payment_method' => 'bank', 'account_details' => 'AC 123'];

        $this->actingAs($this->super)->post('/admin/payouts/store', $base)->assertSessionHasErrors('vendor_id');

        $this->actingAs($this->super)->post('/admin/payouts/store', $base + ['vendor_id' => $this->vendor->id])->assertSessionHas('error');
        $this->assertDatabaseCount('payouts', 0);
    }

    public function test_a_hotel_or_room_with_a_booking_cannot_be_deleted(): void
    {
        $this->booking('completed', 'paid');

        $this->actingAs($this->super)->delete("/admin/properties/{$this->property->id}")->assertSessionHas('error');
        $this->assertNotNull(Property::find($this->property->id));
        $this->assertNotNull($this->room->deletionBlocker());
    }

    public function test_gateway_secrets_are_not_printed_and_a_blank_box_keeps_the_saved_value(): void
    {
        $gateway = PaymentGateway::create([
            'gateway_code' => 'sslcommerz', 'name' => 'SSLCommerz', 'is_active' => true, 'is_sandbox' => true,
            'api_key' => 'store-id-secret-111', 'api_secret' => 'store-pass-secret-222',
        ]);

        $html = $this->actingAs($this->super)->get('/admin/payment-gateways')->assertOk()->getContent();
        $this->assertStringNotContainsString('store-id-secret-111', $html);
        $this->assertStringNotContainsString('store-pass-secret-222', $html);

        $this->actingAs($this->super)->put("/admin/payment-gateways/{$gateway->id}", [
            'name' => 'SSLCommerz Live', 'api_key' => '', 'api_secret' => '', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $gateway->refresh();
        $this->assertSame('SSLCommerz Live', $gateway->name);
        $this->assertSame('store-pass-secret-222', $gateway->api_secret);
        $this->assertFalse($gateway->is_sandbox);
    }

    public function test_settings_hide_saved_secrets_keep_them_on_a_blank_save_and_control_the_weekend_price(): void
    {
        SiteSetting::set('mail_password', 'smtp-secret-999');

        $html = $this->actingAs($this->super)->get('/admin/settings')->assertOk()->getContent();
        $this->assertStringNotContainsString('smtp-secret-999', $html);
        $this->assertStringContainsString('name="weekend_surge_percent"', $html);

        $this->actingAs($this->super)->post('/admin/settings', [
            'mail_password' => '', 'weekend_surge_percent' => '20', 'dynamic_weekend_pricing_enabled' => 'on',
        ])->assertSessionHasNoErrors();

        $this->assertSame('smtp-secret-999', SiteSetting::get('mail_password'));
        $this->assertSame('1', SiteSetting::get('dynamic_weekend_pricing_enabled'));
        $this->assertEqualsWithDelta(1.20, (float) SiteSetting::get('dynamic_weekend_multiplier'), 0.0001);

        $this->actingAs($this->super)->post('/admin/settings', ['weekend_surge_percent' => '20'])->assertSessionHasNoErrors();
        $this->assertSame('0', SiteSetting::get('dynamic_weekend_pricing_enabled'));

        $this->actingAs($this->super)->post('/admin/settings', ['weekend_surge_percent' => '900'])->assertSessionHasErrors('weekend_surge_percent');
    }

    public function test_the_last_super_admin_cannot_be_demoted(): void
    {
        $this->actingAs($this->super)->put("/admin/users/{$this->super->id}", [
            'name' => $this->super->name, 'email' => $this->super->email, 'role' => 'customer', 'status' => 'active',
        ]);

        $this->assertSame('super_admin', $this->super->fresh()->role);
    }

    public function test_an_admin_limited_to_other_sections_cannot_use_the_finance_api(): void
    {
        $limited = $this->user('admin');
        $limited->forceFill(['admin_sections' => json_encode(['content'])])->save();

        $this->actingAs($limited->fresh(), 'sanctum')->getJson('/api/v1/accounts/ledger')->assertForbidden();
        $this->actingAs($limited->fresh(), 'sanctum')->getJson('/api/v1/accounts/vendor/statement?vendor_id=' . $this->vendor->id)->assertForbidden();

        $this->actingAs($this->user('admin'), 'sanctum')->getJson('/api/v1/accounts/ledger')->assertOk();
    }

    public function test_the_ledger_filters_on_one_date_and_bad_dates_do_not_crash(): void
    {
        $old = AccountingLedger::create(['txn_reference' => 'TXN-OLD-1', 'type' => 'credit', 'category' => 'manual', 'gross_amount' => 100, 'net_amount' => 100, 'description' => 'old row']);
        $old->forceFill(['created_at' => now()->subYear()])->save();
        AccountingLedger::create(['txn_reference' => 'TXN-NEW-1', 'type' => 'credit', 'category' => 'manual', 'gross_amount' => 100, 'net_amount' => 100, 'description' => 'new row']);

        $from = now()->subDay()->toDateString();
        $this->actingAs($this->super)->get("/admin/accounts/ledger?start_date={$from}")
            ->assertOk()->assertSee('TXN-NEW-1')->assertDontSee('TXN-OLD-1');

        $csv = $this->actingAs($this->super)->get('/admin/accounts/ledger/export?search=TXN-OLD')->assertOk()->streamedContent();
        $this->assertStringContainsString('TXN-OLD-1', $csv);
        $this->assertStringNotContainsString('TXN-NEW-1', $csv);

        $this->actingAs($this->super)->get('/admin/accounts/ledger?start_date=not-a-date')->assertOk();
        $this->actingAs($this->super)->get('/admin/transactions?from=not-a-date')->assertOk();
    }

    public function test_reviews_show_no_invented_average_and_the_placeholder_destinations_page_is_gone(): void
    {
        $this->actingAs($this->super)->get('/admin/reviews')->assertOk()->assertSee('No reviews yet')->assertDontSee('4.8 / 5.0');
        $this->actingAs($this->super)->get('/admin/content/destinations')->assertRedirect(route('admin.destinations.index'));
    }

    public function test_maintenance_mode_closes_the_public_site_but_not_the_admin_panel(): void
    {
        SiteSetting::set('maintenance_mode', '1');
        Cache::flush();

        $this->get('/')->assertStatus(503);
        $this->get('/' . trim((string) config('app.admin_login_slug'), '/'))->assertOk();
        $this->actingAs($this->vendor)->get('/vendor/dashboard')->assertStatus(503);
        $this->actingAs($this->super)->get('/admin/dashboard')->assertOk();

        SiteSetting::set('maintenance_mode', '0');
        Cache::flush();
        auth()->logout();
        $this->get('/')->assertOk();
    }

    public function test_closed_registrations_refuse_new_accounts(): void
    {
        SiteSetting::set('new_registrations', '0');
        Cache::flush();

        $this->post('/register', [
            'name' => 'New Guest', 'email' => 'new.guest@example.com', 'password' => 'Secret123!', 'password_confirmation' => 'Secret123!',
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['email' => 'new.guest@example.com']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'New Guest', 'email' => 'new.api@example.com', 'password' => 'Secret123!', 'password_confirmation' => 'Secret123!',
        ])->assertForbidden();
    }

    public function test_only_a_super_admin_changes_another_accounts_email_or_password(): void
    {
        $admin = $this->user('admin');
        $base  = ['name' => $this->vendor->name, 'role' => 'vendor', 'status' => 'active'];

        $this->actingAs($admin)->put("/admin/users/{$this->vendor->id}", $base + ['email' => 'taken.over@example.com'])->assertSessionHas('error');
        $this->actingAs($admin)->put("/admin/users/{$this->vendor->id}", $base + ['email' => $this->vendor->email, 'password' => 'NewSecret123!'])->assertSessionHas('error');
        $this->assertSame($this->vendor->email, $this->vendor->fresh()->email);
        $this->assertSame($this->vendor->password, $this->vendor->fresh()->password);

        $this->actingAs($admin)->put("/admin/users/{$this->vendor->id}", ['name' => 'Renamed Vendor', 'email' => $this->vendor->email] + $base)->assertSessionHasNoErrors();
        $this->assertSame('Renamed Vendor', $this->vendor->fresh()->name);

        $this->actingAs($this->super)->put("/admin/users/{$this->vendor->id}", $base + ['email' => 'moved@example.com'])->assertSessionHasNoErrors();
        $this->assertSame('moved@example.com', $this->vendor->fresh()->email);
    }

    public function test_bkash_username_and_password_are_saved_and_the_password_is_encrypted(): void
    {
        $gateway = PaymentGateway::create(['gateway_code' => 'bkash', 'name' => 'bKash', 'is_active' => true, 'is_sandbox' => false]);

        $this->actingAs($this->super)->put("/admin/payment-gateways/{$gateway->id}", [
            'name' => 'bKash', 'bkash_username' => 'merchant-user', 'bkash_password' => 'merchant-pass-777',
        ])->assertSessionHasNoErrors();

        $gateway->refresh();
        $this->assertSame('merchant-user', $gateway->settings['username']);
        $this->assertStringNotContainsString('merchant-pass-777', (string) json_encode($gateway->settings));
        $this->assertSame('merchant-pass-777', $gateway->secretSetting('password'));

        $this->actingAs($this->super)->put("/admin/payment-gateways/{$gateway->id}", ['name' => 'bKash', 'bkash_username' => 'merchant-user', 'bkash_password' => '']);
        $this->assertSame('merchant-pass-777', $gateway->fresh()->secretSetting('password'));
        $this->assertStringNotContainsString('merchant-pass-777', $this->actingAs($this->super)->get('/admin/payment-gateways')->getContent());
    }

    public function test_settings_save_the_timezone_and_refuse_a_malformed_tracking_id(): void
    {
        $this->actingAs($this->super)->post('/admin/settings', ['timezone' => 'Asia/Dubai', 'google_analytics_id' => 'G-ABC123XYZ9'])->assertSessionHasNoErrors();
        $this->assertSame('Asia/Dubai', SiteSetting::get('timezone'));

        Cache::flush();
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('gtag/js?id=G-ABC123XYZ9', false);

        $this->actingAs($this->super)->post('/admin/settings', ['google_analytics_id' => "G-1');alert(1);//"])->assertSessionHasErrors('google_analytics_id');
        $this->actingAs($this->super)->post('/admin/settings', ['timezone' => 'Mars/Olympus'])->assertSessionHasErrors('timezone');
    }

    public function test_system_health_reports_what_blocks_a_launch(): void
    {
        $html = $this->actingAs($this->super)->get('/admin/system/health')->assertOk()->getContent();
        $this->assertStringContainsString('The scheduler has never run here', $html);
        $this->assertStringContainsString('SSLCommerz', $html);

        \Illuminate\Support\Facades\Cache::store('durable')->forever(\App\Services\System\LaunchReadiness::HEARTBEAT_KEY, time());
        $checks = app(\App\Services\System\LaunchReadiness::class)->checks();
        $cron   = collect($checks)->firstWhere('label', 'Cron job');
        $this->assertSame('ok', $cron['status']);
        \Illuminate\Support\Facades\Cache::store('durable')->forget(\App\Services\System\LaunchReadiness::HEARTBEAT_KEY);

        $this->actingAs($this->super)->getJson('/admin/system/health?format=json')->assertOk()->assertJsonStructure(['status', 'readiness']);
        $this->actingAs($this->vendor)->get('/admin/system/health')->assertNotFound();
    }

    public function test_the_home_page_hero_shows_the_slides_and_heading_saved_in_admin(): void
    {
        $this->get('/')->assertOk()->assertDontSee('qa-hero-one.jpg');

        $this->actingAs($this->super)->post('/admin/content/hero/slides', ['title' => 'Winter in Sylhet', 'badge_text' => 'Up to 20% off', 'image_url' => 'https://cdn.example.com/qa-hero-two.jpg', 'sort_order' => 2])->assertSessionHasNoErrors();
        $this->actingAs($this->super)->post('/admin/content/hero/slides', ['title' => 'Sea view stays', 'image_url' => 'https://cdn.example.com/qa-hero-one.jpg', 'sort_order' => 1])->assertSessionHasNoErrors();
        auth()->logout();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('qa-hero-one.jpg', $html);
        $this->assertLessThan(strpos($html, 'qa-hero-two.jpg'), strpos($html, 'qa-hero-one.jpg'), 'slides follow the admin order');
        $this->assertStringContainsString('Winter in Sylhet \u2014 Up to 20% off', $html);
        $this->assertStringNotContainsString('bd_hero_slide1.png', $html);

        $slide = \App\Models\HeroSlide::where('title', 'Sea view stays')->firstOrFail();
        $this->actingAs($this->super)->post("/admin/content/hero/slides/{$slide->id}/toggle")->assertSessionHasNoErrors();
        $this->actingAs($this->super)->post('/admin/content/hero', ['hero_title' => 'Book your stay in Bangladesh'])->assertSessionHasNoErrors();
        auth()->logout();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('qa-hero-one.jpg', $html);
        $this->assertStringContainsString('Book your stay in Bangladesh', $html);
    }

    public function test_the_top_bar_headline_lists_stored_activity_with_details_and_only_what_the_admin_may_open(): void
    {
        $booking = $this->booking('confirmed', 'paid', ['guest_name' => '<b>Rahim</b>']);
        \App\Models\ActivityLog::create([
            'user_id' => $this->vendor->id, 'user_name' => $this->vendor->name, 'action' => 'login', 'description' => 'Signed in',
            'ip_address' => '203.0.113.9', 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Chrome/120.0 Safari/537.36',
        ]);

        $ticker = collect($this->actingAs($this->super)->getJson('/admin/api/live-alerts')->assertOk()->json('ticker'));

        $line = $ticker->firstWhere('who', '<b>Rahim</b>');
        $this->assertNotNull($line, 'The new booking is missing from the headline.');
        $this->assertStringContainsString('QA Hotel', $line['text']);
        $this->assertStringContainsString($booking->booking_reference, $line['detail']);
        $this->assertStringContainsString('payment paid', $line['detail']);
        $this->assertStringEndsWith('/admin/bookings/' . $booking->id, $line['url']);

        $login = $ticker->firstWhere('text', 'signed in');
        $this->assertNotNull($login, 'The sign-in is missing from the headline.');
        $this->assertStringContainsString('IP 203.0.113.9', $login['detail']);
        $this->assertStringContainsString('Chrome on Windows', $login['detail']);

        // Not an admin: no headline data at all.
        $this->actingAs($this->vendor)->get('/admin/api/live-alerts')->assertNotFound();
        $this->assertSame([], \App\Services\Admin\ActivityTicker::for($this->vendor));
        $this->assertSame([], \App\Services\Admin\ActivityTicker::for(null));
    }
}
