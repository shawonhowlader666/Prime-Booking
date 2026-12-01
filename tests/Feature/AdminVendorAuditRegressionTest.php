<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Promotion;
use App\Models\Property;
use App\Models\Room;
use App\Models\SupportTicket;
use App\Models\TourPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Regression tests for the admin / vendor panel audit (12 findings).
 * Each test names the finding it protects.
 */
class AdminVendorAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $vendor;
    private User $customer;
    private Property $property;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Mail::fake();
        Http::fake();

        $this->superAdmin = $this->user('super_admin');
        $this->vendor     = $this->user('vendor');
        $this->customer   = $this->user('customer');
        $this->property   = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => 'Audit Hotel', 'slug' => 'audit-hotel', 'type' => 'hotel', 'city' => 'Dhaka',
            'address' => 'Gulshan', 'price_per_night' => 5000, 'commission_rate' => 10, 'status' => 'active',
            'description' => 'Audit.',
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

    private function user(string $role, string $status = 'active'): User
    {
        return User::create([
            'name' => ucfirst($role) . ' User', 'email' => $role . '_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => $status,
        ]);
    }

    private function booking(array $overrides = []): Booking
    {
        return Booking::create($overrides + [
            'booking_reference' => 'AU-' . Str::upper(Str::random(8)), 'property_id' => $this->property->id, 'room_id' => $this->room->id,
            'user_id' => $this->customer->id, 'guest_name' => 'Guest', 'guest_email' => 'guest@example.com', 'guest_phone' => '01700000000',
            'check_in' => now()->subDays(12)->toDateString(), 'check_out' => now()->subDays(10)->toDateString(),
            'guests' => 2, 'nights' => 2, 'total_price' => 10000, 'total_amount' => 10000, 'currency' => 'BDT',
            'payment_method' => 'sslcommerz', 'payment_status' => 'paid', 'status' => 'completed',
        ]);
    }

    // ── 1. Banned vendor's listings leave the public site ────────────────────

    public function test_banning_a_vendor_takes_their_hotels_off_the_public_site_and_unbanning_restores_them(): void
    {
        $this->get(route('hotel.show', $this->property->slug))->assertOk();

        $this->actingAs($this->superAdmin)->post(route('admin.users.ban', $this->vendor->id))->assertRedirect();
        $this->assertTrue($this->vendor->fresh()->isBanned());
        $this->assertSame('active', $this->property->fresh()->status, 'the listing status itself is untouched');

        auth()->logout();
        $this->get(route('hotel.show', $this->property->slug))->assertNotFound();
        $this->assertFalse(Property::active()->whereKey($this->property->id)->exists());

        $this->actingAs($this->superAdmin)->post(route('admin.users.activate', $this->vendor->id))->assertRedirect();
        auth()->logout();
        $this->get(route('hotel.show', $this->property->slug))->assertOk();
    }

    public function test_platform_owned_listings_without_a_vendor_stay_live(): void
    {
        $this->property->update(['vendor_id' => null]);

        $this->assertTrue(Property::active()->whereKey($this->property->id)->exists());
    }

    // ── 2. A banned customer's open session ends ─────────────────────────────

    public function test_banned_customer_is_signed_out_on_the_next_request(): void
    {
        $this->actingAs($this->customer);
        $this->customer->update(['status' => 'banned']);

        $this->get(route('profile'))->assertRedirect(route('signin'));
        $this->assertGuest();
    }

    public function test_banning_deletes_the_users_stored_sessions_and_api_tokens(): void
    {
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            'id' => Str::random(40), 'user_id' => $this->customer->id, 'ip_address' => '10.0.0.1',
            'user_agent' => 'test', 'payload' => base64_encode('x'), 'last_activity' => time(),
        ]);
        $this->customer->createToken('mobile');

        $this->actingAs($this->superAdmin)->post(route('admin.users.ban', $this->customer->id))->assertRedirect();

        $this->assertSame(0, DB::table('sessions')->where('user_id', $this->customer->id)->count());
        $this->assertSame(0, $this->customer->tokens()->count());
    }

    // ── 3. Vendor support ticket page renders ────────────────────────────────

    public function test_vendor_can_open_own_support_ticket_and_not_someone_elses(): void
    {
        $own = SupportTicket::create(['ticket_number' => 'TK-AUDIT1', 'user_id' => $this->vendor->id, 'subject' => 'Payout question', 'message' => 'Body', 'status' => 'open', 'priority' => 'medium']);
        $other = SupportTicket::create(['ticket_number' => 'TK-AUDIT2', 'user_id' => $this->user('vendor')->id, 'subject' => 'Not yours', 'message' => 'Body', 'status' => 'open', 'priority' => 'medium']);

        $this->actingAs($this->vendor)->get(route('vendor.support.ticket', $own->id))
            ->assertOk()->assertSee('Payout question')->assertSee('TK-AUDIT1');
        $this->actingAs($this->vendor)->get(route('vendor.support.ticket', $other->id))->assertNotFound();
    }

    public function test_vendor_support_page_lists_own_tickets_and_a_new_ticket_opens_its_page(): void
    {
        SupportTicket::create(['ticket_number' => 'TK-LIST1', 'user_id' => $this->vendor->id, 'subject' => 'Calendar sync', 'message' => 'Body', 'status' => 'open', 'priority' => 'medium']);
        SupportTicket::create(['ticket_number' => 'TK-LIST2', 'user_id' => $this->user('vendor')->id, 'subject' => 'Someone else', 'message' => 'Body', 'status' => 'open', 'priority' => 'medium']);

        $this->actingAs($this->vendor)->get(route('vendor.support'))
            ->assertOk()->assertSee('Calendar sync')->assertDontSee('Someone else');

        $response = $this->actingAs($this->vendor)->post(route('vendor.support.submit'), [
            'subject' => 'Payout delay', 'category' => 'Payout / Payment Problem', 'message' => 'Where is my payout?',
        ]);
        $ticket = SupportTicket::where('subject', 'Payout delay')->firstOrFail();
        $response->assertRedirect(route('vendor.support.ticket', $ticket->id));
    }

    // ── 4. Bulk actions respect the admin hierarchy ──────────────────────────

    public function test_plain_admin_cannot_bulk_ban_or_change_role_of_admins_or_super_admins(): void
    {
        $admin      = $this->user('admin');
        $otherAdmin = $this->user('admin');

        foreach (['ban', 'make_vendor', 'make_customer', 'delete'] as $action) {
            $this->actingAs($admin)->post(route('admin.users.bulk-action'), [
                'action' => $action, 'user_ids' => [$otherAdmin->id, $this->superAdmin->id, $admin->id],
            ])->assertRedirect();
        }

        foreach ([$otherAdmin, $this->superAdmin, $admin] as $staff) {
            $fresh = $staff->fresh();
            $this->assertNotNull($fresh, "{$staff->role} was deleted");
            $this->assertSame('active', $fresh->status);
            $this->assertSame($staff->role, $fresh->role);
        }
    }

    public function test_bulk_ban_still_works_on_customers_and_signs_them_out(): void
    {
        $admin = $this->user('admin');
        $this->customer->createToken('mobile');

        $this->actingAs($admin)->post(route('admin.users.bulk-action'), [
            'action' => 'ban', 'user_ids' => [$this->customer->id],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertTrue($this->customer->fresh()->isBanned());
        $this->assertSame(0, $this->customer->tokens()->count());
    }

    // ── 5. Vendor cannot override an admin deactivation ──────────────────────

    public function test_vendor_cannot_reactivate_a_listing_an_admin_took_offline(): void
    {
        $this->actingAs($this->superAdmin)->post(route('admin.properties.toggle-status', $this->property->id))->assertRedirect();
        $this->assertSame('inactive', $this->property->fresh()->status);
        $this->assertTrue($this->property->fresh()->isSuspendedByAdmin());

        $this->actingAs($this->vendor)->post(route('vendor.properties.toggle-status', $this->property->id))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame('inactive', $this->property->fresh()->status);

        // The admin turns it back on: the lock is lifted and the vendor regains control.
        $this->actingAs($this->superAdmin)->post(route('admin.properties.toggle-status', $this->property->id));
        $this->assertFalse($this->property->fresh()->isSuspendedByAdmin());
        $this->actingAs($this->vendor)->post(route('vendor.properties.toggle-status', $this->property->id))->assertSessionHas('success');
        $this->assertSame('inactive', $this->property->fresh()->status);
        $this->actingAs($this->vendor)->post(route('vendor.properties.toggle-status', $this->property->id))->assertSessionHas('success');
        $this->assertSame('active', $this->property->fresh()->status);
    }

    public function test_admin_bulk_deactivate_also_locks_the_listing(): void
    {
        $this->actingAs($this->superAdmin)->post(route('admin.properties.bulk-action'), [
            'ids' => [$this->property->id], 'bulk_action' => 'deactivate',
        ])->assertRedirect();

        $this->assertTrue($this->property->fresh()->isSuspendedByAdmin());
        $this->assertTrue(
            \App\Models\ActivityLog::where('model_type', 'Property')->where('model_id', $this->property->id)->where('action', 'updated')->exists(),
            'bulk changes are audit-logged like single ones'
        );
    }

    // ── 6. Earnings count only money actually earned, at the real rate ───────

    public function test_vendor_earnings_ignore_unpaid_and_cancelled_bookings_and_use_the_property_rate(): void
    {
        $this->booking();                                                                   // counts: 10,000 at 10%
        $this->booking(['payment_status' => 'pending', 'status' => 'pending']);             // unpaid online
        $this->booking(['payment_status' => 'paid', 'status' => 'cancelled']);              // cancelled
        $this->booking(['payment_status' => 'failed', 'status' => 'confirmed']);            // payment failed

        $response = $this->actingAs($this->vendor)->get(route('vendor.earnings'))->assertOk();
        $earnings = $response->viewData('earnings');

        $this->assertEquals(10000.0, $earnings['gross']);
        $this->assertEquals(1000.0, $earnings['commission']);
        $this->assertEquals(9000.0, $earnings['net']);
        $response->assertSee('Platform Commission 10%')->assertDontSee('12%');

        $dashboard = $this->actingAs($this->vendor)->get(route('vendor.dashboard'))->assertOk();
        $this->assertEquals(9000.0, $dashboard->viewData('vendorStats')['total_earnings']);
    }

    // ── 7. Promotion filters and search ───────────────────────────────────────

    public function test_promotion_all_statuses_shows_everything_and_search_filters(): void
    {
        Promotion::create(['title' => 'Qzx Summer Sale', 'type' => 'accommodation', 'is_active' => true]);
        Promotion::create(['title' => 'Qzx Winter Deal', 'type' => 'accommodation', 'is_active' => false]);

        $all = $this->actingAs($this->superAdmin)->get(route('admin.promotions.index', ['status' => '', 'search' => '']))->assertOk();
        $this->assertSame(Promotion::count(), $all->viewData('promotions')->total());

        $active = $this->actingAs($this->superAdmin)->get(route('admin.promotions.index', ['status' => '1', 'search' => 'qzx']));
        $this->assertSame(['Qzx Summer Sale'], $active->viewData('promotions')->pluck('title')->all());

        $inactive = $this->actingAs($this->superAdmin)->get(route('admin.promotions.index', ['status' => '0', 'search' => 'qzx']));
        $this->assertSame(['Qzx Winter Deal'], $inactive->viewData('promotions')->pluck('title')->all());

        $search = $this->actingAs($this->superAdmin)->get(route('admin.promotions.index', ['search' => 'qzx winter']));
        $this->assertSame(['Qzx Winter Deal'], $search->viewData('promotions')->pluck('title')->all());
    }

    // ── 8. Tour package can be switched off from the edit form ────────────────

    public function test_unticking_active_on_the_package_edit_form_deactivates_it(): void
    {
        $package = TourPackage::create([
            'vendor_id' => $this->superAdmin->id, 'title' => 'Sundarbans 3D', 'slug' => 'sundarbans-3d-' . Str::random(4),
            'destination' => 'Khulna', 'price' => 9000, 'price_per_person' => 9000, 'is_active' => true, 'status' => 'active',
        ]);

        $this->actingAs($this->superAdmin)
            ->put(route('admin.packages.update', $package->id), ['title' => 'Sundarbans 3D'])   // checkbox unticked = absent
            ->assertRedirect();

        $this->assertFalse($package->fresh()->is_active);
        $this->assertSame('inactive', $package->fresh()->status);
    }

    // ── 9. Pagination keeps filters ───────────────────────────────────────────

    public function test_every_paginator_keeps_the_current_filters_in_its_page_links(): void
    {
        $this->app->instance('request', Request::create('/admin/activity-log', 'GET', ['search' => 'login', 'action' => 'banned']));

        $url = User::query()->paginate(1)->url(2);

        $this->assertStringContainsString('search=login', $url);
        $this->assertStringContainsString('action=banned', $url);
        $this->assertStringContainsString('page=2', $url);
    }

    // ── 10. Vendor date filters work ──────────────────────────────────────────

    public function test_vendor_booking_and_earnings_date_filters_are_applied(): void
    {
        $old = $this->booking();
        $old->forceFill(['created_at' => now()->subMonths(3)])->save();
        $recent = $this->booking(['booking_reference' => 'AU-RECENT01']);

        $range = ['start_date' => now()->subDays(7)->toDateString(), 'end_date' => now()->toDateString()];

        $bookings = $this->actingAs($this->vendor)->get(route('vendor.bookings.index', $range))->assertOk();
        $this->assertSame([$recent->id], $bookings->viewData('bookings')->pluck('id')->all());

        $earnings = $this->actingAs($this->vendor)->get(route('vendor.earnings', $range))->assertOk();
        $this->assertEquals(10000.0, $earnings->viewData('earnings')['gross']);
    }

    // ── 11. Password length and token revocation on edit ──────────────────────

    public function test_admin_user_edit_rejects_short_passwords_and_banning_via_edit_revokes_tokens(): void
    {
        $payload = ['name' => 'Customer User', 'email' => $this->customer->email, 'role' => 'customer', 'status' => 'active'];

        $this->actingAs($this->superAdmin)->put(route('admin.users.update', $this->customer->id), $payload + ['password' => 'x'])
            ->assertSessionHasErrors('password');

        $this->customer->createToken('mobile');
        $this->actingAs($this->superAdmin)->put(route('admin.users.update', $this->customer->id), ['status' => 'banned'] + $payload)
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->customer->fresh()->isBanned());
        $this->assertSame(0, $this->customer->tokens()->count());
    }

    public function test_plain_admin_cannot_change_another_admins_status_via_edit(): void
    {
        $admin      = $this->user('admin');
        $otherAdmin = $this->user('admin');

        $this->actingAs($admin)->put(route('admin.users.update', $otherAdmin->id), [
            'name' => 'X', 'email' => $otherAdmin->email, 'role' => 'admin', 'status' => 'banned',
        ]);

        $this->assertSame('active', $otherAdmin->fresh()->status);
    }

    // ── 12. Property type filter lists the whole catalog ──────────────────────

    public function test_admin_property_type_filter_lists_every_catalog_type(): void
    {
        $types = app(\App\Services\Catalog\CatalogService::class)->all(\App\Models\CatalogOption::PROPERTY_TYPE);
        $this->assertGreaterThan(3, $types->count(), 'catalog seeded with the property types');

        $response = $this->actingAs($this->superAdmin)->get(route('admin.properties.index'))->assertOk();
        foreach ($types as $type) {
            $response->assertSee('value="' . $type->slug . '"', false);
        }
    }

    // ── Kept from the original probe: deleting a vendor never breaks admin pages ──

    public function test_admin_pages_survive_deleted_vendor_with_past_bookings(): void
    {
        $b = $this->booking();
        $this->actingAs($this->superAdmin)->delete(route('admin.users.destroy', $this->vendor->id))->assertRedirect();
        $this->assertNull(User::find($this->vendor->id), 'vendor delete refused');

        foreach ([
            route('admin.dashboard'), route('admin.bookings.index'), route('admin.bookings.show', $b->id),
            route('admin.accounts.index'), route('admin.accounts.ledger'), route('admin.accounts.vendor-statements'),
            route('admin.users.show', $this->customer->id), route('admin.payouts.index'), route('admin.reviews.index'),
            route('admin.bookings.export'),
        ] as $url) {
            $r = $this->actingAs($this->superAdmin)->get($url);
            $this->assertLessThan(500, $r->getStatusCode(), "$url crashed: " . mb_substr(strip_tags((string) $r->getContent()), 0, 400));
        }
        foreach ([route('booking.history'), route('account.bookings'), route('profile')] as $url) {
            $this->assertLessThan(500, $this->actingAs($this->customer)->get($url)->getStatusCode(), "$url crashed for customer");
        }
    }
}
