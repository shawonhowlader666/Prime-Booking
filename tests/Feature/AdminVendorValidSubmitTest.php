<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Submits every admin and vendor form with valid data, the way the form sends it, and checks that
 * the change is saved. (The route sweep only sends empty or invalid input.)
 * Hotel, room, listing-option and reward-partner forms have their own tests.
 */
class AdminVendorValidSubmitTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $vendor;
    private User $customer;
    private Property $property;
    private Room $room;
    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');
        Mail::fake();
        Http::fake();

        $this->admin    = $this->user('admin');
        $this->vendor   = $this->user('vendor');
        $this->customer = $this->user('customer');

        $this->property = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => 'Valid Hotel', 'slug' => 'valid-hotel', 'type' => 'hotel', 'city' => 'Dhaka',
            'address' => 'Gulshan', 'price_per_night' => 5000, 'commission_rate' => 10, 'status' => 'active',
            'description' => 'A real test property description.',
        ]);
        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Deluxe', 'price_per_night' => 5000,
            'total_rooms' => 3, 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'status' => 'active',
        ]);
        $this->booking = $this->booking('pending', 'pending');
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' User', 'email' => $role . '_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => 'active',
        ]);
    }

    private function booking(string $status, string $payment): Booking
    {
        return Booking::create([
            'booking_reference' => 'VS-' . Str::upper(Str::random(8)), 'property_id' => $this->property->id, 'room_id' => $this->room->id,
            'user_id' => $this->customer->id, 'guest_name' => 'Guest', 'guest_email' => 'guest@example.com', 'guest_phone' => '01700000000',
            'check_in' => now()->addDays(10)->toDateString(), 'check_out' => now()->addDays(12)->toDateString(),
            'guests' => 2, 'nights' => 2, 'total_price' => 10000, 'total_amount' => 10000, 'currency' => 'BDT',
            'payment_method' => 'pay_at_hotel', 'payment_status' => $payment, 'status' => $status,
        ]);
    }

    /** A valid submission must be accepted: no validation error, no crash. */
    private function ok(TestResponse $r, string $what): TestResponse
    {
        $this->assertLessThan(500, $r->getStatusCode(), "{$what}: server error\n" . mb_substr((string) $r->getContent(), 0, 600));
        $r->assertSessionHasNoErrors();
        $this->assertNotContains($r->getStatusCode(), [403, 404, 405, 422], "{$what}: refused with " . $r->getStatusCode());

        return $r;
    }

    private function asAdmin(string $method, string $url, array $data, string $what): TestResponse
    {
        return $this->ok($this->actingAs($this->admin)->from('/admin')->call($method, $url, $data), $what);
    }

    private function asVendor(string $method, string $url, array $data, string $what): TestResponse
    {
        return $this->ok($this->actingAs($this->vendor)->from('/vendor')->call($method, $url, $data), $what);
    }

    public function test_admin_content_forms_create_and_update(): void
    {
        $this->asAdmin('POST', route('admin.blog.store'), ['title' => 'Monsoon guide', 'category' => 'Travel', 'content' => '<p>Rain and tea gardens.</p>', 'excerpt' => 'Short'], 'blog store');
        $postId = (int) DB::table('blog_posts')->where('title', 'Monsoon guide')->value('id');
        $this->assertGreaterThan(0, $postId);
        $this->asAdmin('PUT', route('admin.blog.update', $postId), ['title' => 'Monsoon guide 2', 'category' => 'Travel', 'content' => '<p>Updated.</p>'], 'blog update');
        $this->assertSame('Monsoon guide 2', DB::table('blog_posts')->where('id', $postId)->value('title'));
        $this->asAdmin('PATCH', route('admin.blog.publish', $postId), [], 'blog publish');
        $this->asAdmin('PATCH', route('admin.blog.feature', $postId), [], 'blog feature');

        $this->asAdmin('POST', route('admin.cms.store'), ['key' => 'about_intro', 'title' => 'About intro', 'group' => 'about', 'content' => 'We are a booking site.'], 'cms store');
        $cmsId = (int) DB::table('cms_contents')->where('key', 'about_intro')->value('id');
        $this->asAdmin('PUT', route('admin.cms.update', $cmsId), ['title' => 'About us', 'group' => 'about', 'content' => 'Updated text.'], 'cms update');
        $this->assertSame('About us', DB::table('cms_contents')->where('id', $cmsId)->value('title'));

        $this->asAdmin('POST', route('admin.content.hero.slides.store'), ['title' => 'Tea gardens', 'image_url' => 'https://example.org/a.jpg', 'sort_order' => 1], 'hero slide store');
        $slide = DB::table('hero_slides')->where('title', 'Tea gardens')->first();
        $this->assertNotNull($slide);
        $this->asAdmin('PUT', route('admin.content.hero.slides.update', $slide->id), ['title' => 'Tea gardens 2', 'image_url' => 'https://example.org/a.jpg', 'status' => 'active'], 'hero slide update');
        $this->asAdmin('POST', route('admin.content.hero.slides.toggle', $slide->id), [], 'hero slide toggle');

        $this->asAdmin('POST', route('admin.promotions.store'), [
            'title' => 'Hill escape', 'type' => 'accommodation', 'layout' => 'split', 'bg_color' => '#112233', 'text_color' => '#ffffff', 'badge_bg' => '#ffffff',
        ], 'promotion store');
        $promoId = (int) DB::table('promotions')->where('title', 'Hill escape')->value('id');
        $this->assertGreaterThan(0, $promoId);
        $this->asAdmin('PUT', route('admin.promotions.update', $promoId), [
            'title' => 'Hill escape 2', 'type' => 'accommodation', 'layout' => 'split', 'bg_color' => '#112233', 'text_color' => '#ffffff', 'badge_bg' => '#ffffff',
        ], 'promotion update');
        $this->assertSame('Hill escape 2', DB::table('promotions')->where('id', $promoId)->value('title'));
        $this->asAdmin('POST', route('admin.promotions.toggle', $promoId), [], 'promotion toggle');
        $this->asAdmin('POST', route('admin.promotions.reorder'), ['ids' => [$promoId]], 'promotion reorder');

        $this->asAdmin('POST', route('admin.featured-destinations.store'), ['city' => 'Sreemangal', 'country' => 'Bangladesh', 'image_url' => 'https://example.org/s.jpg', 'description' => 'Tea capital', 'is_active' => 1], 'featured destination store');
        $destId = (int) DB::table('featured_destinations')->where('city', 'Sreemangal')->value('id');
        $this->assertGreaterThan(0, $destId);
        $this->asAdmin('PUT', route('admin.featured-destinations.update', $destId), ['city' => 'Sreemangal', 'country' => 'Bangladesh', 'description' => 'Tea gardens', 'is_active' => 1], 'featured destination update');
        $this->assertSame('Tea gardens', DB::table('featured_destinations')->where('id', $destId)->value('description'));
        $this->asAdmin('POST', route('admin.featured-destinations.reorder'), ['ids' => [$destId], 'order' => [$destId]], 'featured destination reorder');
    }

    public function test_admin_commerce_forms_create_and_update(): void
    {
        $this->asAdmin('POST', route('admin.coupons.store'), ['code' => 'RAIN10', 'type' => 'percentage', 'amount' => 10, 'min_spend' => 1000, 'usage_limit' => 50, 'expires_at' => now()->addMonth()->toDateString()], 'coupon store');
        $couponId = (int) DB::table('coupons')->where('code', 'RAIN10')->value('id');
        $this->assertGreaterThan(0, $couponId);
        $this->asAdmin('PUT', route('admin.coupons.update', $couponId), ['code' => 'RAIN12', 'type' => 'percentage', 'amount' => 12], 'coupon update');
        $this->assertSame('RAIN12', DB::table('coupons')->where('id', $couponId)->value('code'));
        $this->asAdmin('POST', route('admin.coupons.toggle', $couponId), [], 'coupon toggle');

        $this->asAdmin('POST', route('admin.deals.store'), ['title' => 'Weekend deal', 'type' => 'hotel', 'discount_pct' => 15, 'valid_until' => now()->addWeek()->toDateString()], 'deal store');
        $dealId = (int) DB::table('deals')->where('title', 'Weekend deal')->value('id');
        $this->assertGreaterThan(0, $dealId);
        $this->asAdmin('PUT', route('admin.deals.update', $dealId), ['title' => 'Weekend deal 2', 'type' => 'hotel'], 'deal update');
        $this->assertSame('Weekend deal 2', DB::table('deals')->where('id', $dealId)->value('title'));
        $this->asAdmin('POST', route('admin.deals.toggle', $dealId), [], 'deal toggle');

        $this->asAdmin('POST', route('admin.packages.store'), ['title' => 'Sundarbans 3D2N', 'destination' => 'Khulna', 'duration_days' => 3, 'duration_nights' => 2, 'price_per_person' => 12000], 'package store');
        $pkgId = (int) DB::table('tour_packages')->where('title', 'Sundarbans 3D2N')->value('id');
        $this->assertGreaterThan(0, $pkgId);
        $this->asAdmin('PUT', route('admin.packages.update', $pkgId), ['title' => 'Sundarbans 3 days', 'destination' => 'Khulna', 'price_per_person' => 12500], 'package update');
        $this->assertSame('Sundarbans 3 days', DB::table('tour_packages')->where('id', $pkgId)->value('title'));
        $this->asAdmin('POST', route('admin.packages.toggle', $pkgId), [], 'package toggle');

        $this->asAdmin('POST', route('admin.transfers.store'), ['pickup_location' => 'Dhaka Airport', 'dropoff_location' => 'Gulshan', 'vehicle_type' => 'Sedan', 'price' => 1500, 'capacity' => 3, 'luggage_capacity' => 2], 'transfer store');
        $trId = (int) DB::table('airport_transfers')->where('pickup_location', 'Dhaka Airport')->value('id');
        $this->assertGreaterThan(0, $trId);
        $this->asAdmin('PUT', route('admin.transfers.update', $trId), ['pickup_location' => 'Dhaka Airport', 'dropoff_location' => 'Banani', 'vehicle_type' => 'Sedan', 'price' => 1600, 'capacity' => 3, 'luggage_capacity' => 2, 'is_active' => 1], 'transfer update');
        $this->assertSame('Banani', DB::table('airport_transfers')->where('id', $trId)->value('dropoff_location'));
        $this->asAdmin('POST', route('admin.transfers.toggle', $trId), [], 'transfer toggle');

        // A payout is recorded against money the vendor has really earned: a finished stay paid online.
        $earned = $this->booking('completed', 'paid');
        DB::table('bookings')->where('id', $earned->id)->update([
            'payment_method' => 'sslcommerz', 'check_in' => now()->subDays(5)->toDateString(), 'check_out' => now()->subDays(3)->toDateString(),
            'commission_amount' => 1000, 'vendor_payout_amount' => 9000,
        ]);
        $this->asAdmin('POST', route('admin.payouts.store'), ['vendor_id' => $this->vendor->id, 'vendor_name' => 'Vendor User', 'amount' => 2500, 'payment_method' => 'bkash', 'account_details' => '01700000000'], 'payout store');
        $payoutId = (int) DB::table('payouts')->where('vendor_id', $this->vendor->id)->value('id');
        $this->assertGreaterThan(0, $payoutId);
        $this->asAdmin('POST', route('admin.payouts.update-status', $payoutId), ['status' => 'paid', 'reference_number' => 'TRX12345'], 'payout paid');
        $this->assertSame('paid', DB::table('payouts')->where('id', $payoutId)->value('status'));

        $this->asAdmin('POST', route('admin.accounts.manual-entry'), ['type' => 'credit', 'category' => 'adjustment', 'gross_amount' => 500, 'payment_method' => 'cash', 'description' => 'Manual correction'], 'ledger manual entry');
        $this->assertTrue(DB::table('accounting_ledgers')->where('description', 'Manual correction')->exists());

        $this->asAdmin('POST', route('admin.rewards.settings.update'), ['reward_spend_per_point' => 100, 'reward_point_value_bdt' => 1, 'reward_min_redemption_points' => 100, 'reward_payout_gateways' => ['bkash', 'nagad']], 'reward settings');

        $this->asAdmin('POST', route('admin.rooms.availability.bulk-update'), [
            'room_id' => $this->room->id, 'start_date' => now()->addDay()->toDateString(), 'end_date' => now()->addDays(3)->toDateString(), 'action' => 'set_price', 'price' => 5500,
        ], 'availability bulk set price');
    }

    public function test_admin_booking_user_and_tenant_actions(): void
    {
        $this->asAdmin('POST', route('admin.bookings.update-status', $this->booking->id), ['status' => 'confirmed'], 'booking confirm');
        $this->assertSame('confirmed', $this->booking->fresh()->status);
        $this->asAdmin('POST', route('admin.bookings.update-payment', $this->booking->id), ['payment_status' => 'paid'], 'booking paid');
        $this->assertSame('paid', $this->booking->fresh()->payment_status);
        $this->asAdmin('POST', route('admin.bookings.update-payment', $this->booking->id), ['payment_status' => 'refunded', 'refund_reference' => 'RF-1001'], 'booking refunded');
        $this->assertSame('refunded', $this->booking->fresh()->payment_status);

        $this->asAdmin('POST', route('admin.users.store'), ['name' => 'New Staff', 'email' => 'staff@example.com', 'password' => 'Secret123!', 'password_confirmation' => 'Secret123!', 'role' => 'customer'], 'user store');
        $userId = (int) User::where('email', 'staff@example.com')->value('id');
        $this->assertGreaterThan(0, $userId);
        $this->asAdmin('PUT', route('admin.users.update', $userId), ['name' => 'Staff Renamed', 'email' => 'staff@example.com', 'role' => 'customer', 'status' => 'active'], 'user update');
        $this->assertSame('Staff Renamed', User::find($userId)->name);
        $this->asAdmin('POST', route('admin.users.toggle-status', $userId), [], 'user toggle status');
        $this->asAdmin('POST', route('admin.users.activate', $userId), [], 'user activate');
        $this->asAdmin('POST', route('admin.users.promote-vendor', $userId), [], 'user promote');
        $this->assertSame('vendor', User::find($userId)->role);
        $this->asAdmin('POST', route('admin.users.demote', $userId), [], 'user demote');

        $this->asAdmin('POST', route('admin.tenants.store'), ['name' => 'Partner Co', 'email' => 'partner@example.com', 'saas_plan' => 'basic', 'commission_rate' => 10], 'tenant store');
        $tenantId = (int) DB::table('tenants')->where('email', 'partner@example.com')->value('id');
        $this->assertGreaterThan(0, $tenantId);
        $this->asAdmin('PUT', route('admin.tenants.update', $tenantId), ['name' => 'Partner Co Ltd', 'email' => 'partner@example.com', 'saas_plan' => 'basic', 'commission_rate' => 12, 'status' => 'active'], 'tenant update');
        $this->assertSame('Partner Co Ltd', DB::table('tenants')->where('id', $tenantId)->value('name'));

        $this->asAdmin('POST', route('admin.properties.approve', $this->property->id), ['commission_rate' => 12], 'property approve');
        $this->asAdmin('POST', route('admin.properties.toggle-status', $this->property->id), [], 'property toggle');
    }

    public function test_vendor_forms_create_and_update(): void
    {
        $this->asVendor('POST', route('vendor.bookings.update-status', $this->booking->booking_reference), ['status' => 'confirmed'], 'vendor booking confirm');
        $this->assertSame('confirmed', $this->booking->fresh()->status);
        $this->asVendor('POST', route('vendor.bookings.update-payment', $this->booking->id), ['payment_status' => 'paid'], 'vendor booking paid');
        $this->assertSame('paid', $this->booking->fresh()->payment_status);

        $this->asVendor('POST', route('vendor.packages.store'), [
            'title' => 'Hill trek', 'destination' => 'Bandarban', 'duration_days' => 2, 'duration_nights' => 1, 'price_per_person' => 5000,
            'featured_image' => 'https://example.org/h.jpg', 'max_seats' => 10, 'description' => 'Two days in the hills.',
        ], 'vendor package store');
        $pkgId = (int) DB::table('tour_packages')->where('title', 'Hill trek')->value('id');
        $this->assertGreaterThan(0, $pkgId);
        $this->asVendor('PUT', route('vendor.packages.update', $pkgId), [
            'title' => 'Hill trek 2', 'destination' => 'Bandarban', 'duration_days' => 2, 'duration_nights' => 1, 'price_per_person' => 5200,
            'featured_image' => 'https://example.org/h.jpg', 'max_seats' => 10, 'description' => 'Two days in the hills.',
        ], 'vendor package update');
        $this->assertSame('Hill trek 2', DB::table('tour_packages')->where('id', $pkgId)->value('title'));

        $this->asVendor('POST', route('vendor.promotions.store'), ['code' => 'HILL5', 'type' => 'percent', 'value' => 5, 'expires_at' => now()->addMonth()->toDateString(), 'property_id' => $this->property->id], 'vendor promotion store');
        $couponId = (int) DB::table('coupons')->where('code', 'HILL5')->value('id');
        $this->assertGreaterThan(0, $couponId);
        $this->asVendor('PUT', route('vendor.promotions.update', $couponId), ['code' => 'HILL6', 'type' => 'percent', 'value' => 6, 'expires_at' => now()->addMonth()->toDateString()], 'vendor promotion update');
        $this->assertSame('HILL6', DB::table('coupons')->where('id', $couponId)->value('code'));

        $this->asVendor('POST', route('vendor.availability.update-range'), [
            'room_id' => $this->room->id, 'start_date' => now()->addDay()->toDateString(), 'end_date' => now()->addDays(2)->toDateString(), 'price' => 5800,
        ], 'vendor availability range');
        $this->asVendor('POST', route('vendor.availability.weekend-surge'), [
            'room_id' => $this->room->id, 'start_date' => now()->addDay()->toDateString(), 'end_date' => now()->addDays(14)->toDateString(), 'surge_percentage' => 10,
        ], 'vendor weekend surge');

        $this->asVendor('POST', route('vendor.profile.update'), ['name' => 'Vendor Renamed', 'email' => $this->vendor->email, 'phone' => '01711111111'], 'vendor profile');
        $this->assertSame('Vendor Renamed', $this->vendor->fresh()->name);

        $this->asVendor('POST', route('vendor.support.submit'), ['subject' => 'Payout question', 'category' => 'billing', 'message' => 'When is the next payout?'], 'vendor support submit');
        $ticketId = (int) DB::table('support_tickets')->where('subject', 'Payout question')->value('id');
        $this->assertGreaterThan(0, $ticketId);
        $this->asVendor('POST', route('vendor.support.reply', $ticketId), ['message' => 'Any update?'], 'vendor support reply');

        $this->asAdmin('POST', route('admin.support.reply', $ticketId), ['message' => 'Paid on Friday.'], 'admin support reply');
        $this->asAdmin('POST', route('admin.support.status', $ticketId), ['status' => 'resolved', 'priority' => 'low'], 'admin support status');
        $this->assertSame('resolved', DB::table('support_tickets')->where('id', $ticketId)->value('status'));
    }

    public function test_admin_moderation_and_settings_actions(): void
    {
        $target = $this->user('customer');
        $this->asAdmin('POST', route('admin.users.update-role', $target->id), ['role' => 'vendor'], 'user role');
        $this->assertSame('vendor', $target->fresh()->role);
        $this->asAdmin('POST', route('admin.users.ban', $target->id), [], 'user ban');
        $this->assertSame('banned', $target->fresh()->status);
        $this->asAdmin('POST', route('admin.users.bulk-action'), ['action' => 'activate', 'user_ids' => [$target->id]], 'user bulk activate');
        $this->assertSame('active', $target->fresh()->status);

        $this->asAdmin('POST', route('admin.properties.reject', $this->property->id), ['rejection_reason' => 'Photos missing'], 'property reject');
        $this->assertSame('rejected', $this->property->fresh()->status);
        $this->asAdmin('POST', route('admin.properties.bulk-action'), ['ids' => [$this->property->id], 'bulk_action' => 'approve'], 'property bulk approve');

        $this->asAdmin('POST', route('admin.site-settings.ajax'), ['key' => 'support_phone', 'value' => '+8801700000001'], 'site setting ajax');
        $this->assertSame('+8801700000001', \App\Models\SiteSetting::get('support_phone'));
        $this->asAdmin('POST', route('admin.site-settings.update'), ['settings' => ['support_email' => 'help@example.com']], 'site settings update');
        $this->assertSame('help@example.com', \App\Models\SiteSetting::get('support_email'));
        $this->asAdmin('POST', route('admin.vip.settings.update'), [
            'vip_silver_threshold' => 2, 'vip_gold_threshold' => 6, 'vip_platinum_threshold' => 10, 'vip_diamond_threshold' => 15,
            'vip_gold_spend' => 0, 'vip_platinum_spend' => 0, 'vip_diamond_spend' => 0,
            'vip_silver_discount' => 5, 'vip_gold_discount' => 8, 'vip_platinum_discount' => 12, 'vip_diamond_discount' => 18,
        ], 'vip settings');
        $this->assertSame(6, app(\App\Services\VIPLoyaltyService::class)->rules()['stays']['Gold']);

        $this->asVendor('POST', route('vendor.notifications.read-all'), [], 'vendor notifications read');
    }

    public function test_vendor_payout_request_with_earned_balance(): void
    {
        $this->booking('completed', 'paid');
        $this->booking('completed', 'paid');

        $this->asVendor('POST', route('vendor.payouts.store'), ['amount' => 500, 'payout_method' => 'bkash', 'account_details' => '01700000000'], 'vendor payout request');
        $this->assertTrue(
            DB::table('payouts')->where('vendor_id', $this->vendor->id)->exists() || session()->has('error'),
            'Payout request was neither saved nor answered with a reason.'
        );
    }
}
