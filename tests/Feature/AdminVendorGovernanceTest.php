<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payout;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Admin vendor governance: demote, suspend, archive, sign-in-as, vendor overview, payout guard. */
class AdminVendorGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $admin;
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
        $this->admin      = $this->user('admin');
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
            'booking_reference' => 'GV-' . Str::upper(Str::random(8)), 'property_id' => $this->property->id, 'room_id' => $this->room->id,
            'user_id' => $this->customer->id, 'guest_name' => 'Guest', 'guest_email' => 'guest@example.com', 'guest_phone' => '01700000000',
            'check_in' => now()->subDays(12)->toDateString(), 'check_out' => now()->subDays(10)->toDateString(),
            'guests' => 2, 'nights' => 2, 'total_price' => 10000, 'total_amount' => 10000, 'currency' => 'BDT',
            'payment_method' => 'sslcommerz', 'payment_status' => 'paid', 'status' => 'completed',
        ]);
    }

    private function isLive(): bool
    {
        return Property::active()->whereKey($this->property->id)->exists();
    }

    public function test_demoting_a_vendor_takes_their_hotels_offline(): void
    {
        $this->assertTrue($this->isLive());
        $this->actingAs($this->admin)->post(route('admin.users.demote', $this->vendor->id))->assertRedirect();

        $this->assertSame('customer', $this->vendor->fresh()->role);
        $this->assertFalse($this->isLive());
    }

    public function test_vendor_with_upcoming_stays_cannot_be_demoted_by_any_path(): void
    {
        $this->booking(['status' => 'confirmed', 'check_in' => now()->addDays(5)->toDateString(), 'check_out' => now()->addDays(7)->toDateString()]);

        $this->actingAs($this->admin)->post(route('admin.users.demote', $this->vendor->id))->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.users.update-role', $this->vendor->id), ['role' => 'customer'])->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.users.bulk-action'), ['action' => 'make_customer', 'user_ids' => [$this->vendor->id]])->assertSessionHas('warning');

        $this->assertSame('vendor', $this->vendor->fresh()->role);
    }

    public function test_delete_archives_keeps_history_and_can_be_restored(): void
    {
        $booking = $this->booking();
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->vendor->id))->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $this->vendor->id]);
        $this->assertNotNull($booking->fresh()->property->vendor, 'the booking still knows its vendor');
        $this->assertFalse($this->isLive());

        $this->actingAs($this->admin)->get(route('admin.users.index', ['status' => 'archived']))->assertOk()->assertSee($this->vendor->email);
        $this->actingAs($this->admin)->get(route('admin.users.show', $this->vendor->id))->assertOk();

        $this->actingAs($this->admin)->post(route('admin.users.restore', $this->vendor->id))->assertRedirect();
        $this->assertFalse($this->vendor->fresh()->trashed());
        $this->assertTrue($this->isLive());
    }

    public function test_suspension_blocks_sign_in_hides_hotels_and_lifts_itself(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.suspend', $this->vendor->id), ['until' => now()->addDays(3)->toDateTimeString()])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->admin)->post(route('admin.users.suspend', $this->vendor->id), [
            'until' => now()->addDays(3)->toDateTimeString(), 'reason' => 'Fake photos reported',
        ])->assertSessionHas('success');

        $this->assertTrue($this->vendor->fresh()->isSuspended());
        $this->assertFalse($this->isLive());
        $this->actingAs($this->vendor->fresh())->get(route('vendor.dashboard'))->assertRedirect(route('signin'));

        $this->travel(4)->days();
        $this->assertFalse($this->vendor->fresh()->isSuspended());
        $this->assertTrue($this->isLive());
    }

    public function test_ban_reason_is_kept_and_cleared_on_activation(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.ban', $this->vendor->id), ['reason' => 'Fraud'])->assertRedirect();
        $this->assertSame('Fraud', $this->vendor->fresh()->moderation_reason);

        $this->actingAs($this->admin)->post(route('admin.users.activate', $this->vendor->id));
        $this->assertNull($this->vendor->fresh()->moderation_reason);
    }

    public function test_only_super_admin_can_sign_in_as_a_vendor_and_return(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.impersonate', $this->vendor->id))->assertSessionHas('error');
        $this->assertAuthenticatedAs($this->admin);

        $this->actingAs($this->superAdmin)->post(route('admin.users.impersonate', $this->admin->id))->assertSessionHas('error');

        $this->actingAs($this->superAdmin)->post(route('admin.users.impersonate', $this->vendor->id))->assertRedirect(route('vendor.dashboard'));
        $this->assertAuthenticatedAs($this->vendor);
        $this->get(route('vendor.dashboard'))->assertOk()->assertSee('Return to admin');
        $this->get(route('admin.dashboard'))->assertNotFound();

        $this->post(route('impersonation.leave'))->assertRedirect(route('admin.users.show', $this->vendor->id));
        $this->assertAuthenticatedAs($this->superAdmin);
    }

    public function test_leave_without_a_real_impersonator_just_signs_out(): void
    {
        $this->actingAs($this->vendor)->withSession(['impersonator_id' => $this->admin->id])
            ->post(route('impersonation.leave'))->assertRedirect(route('signin'));
        $this->assertGuest();
    }

    public function test_support_session_cannot_change_vendor_profile(): void
    {
        $this->actingAs($this->vendor)->withSession(['impersonator_id' => $this->superAdmin->id])
            ->post(route('vendor.profile.update'), ['name' => 'Hijack', 'email' => $this->vendor->email])->assertSessionHas('error');
        $this->assertNotSame('Hijack', $this->vendor->fresh()->name);
    }

    public function test_vendor_profile_shows_the_vendor_overview(): void
    {
        $this->booking();
        $this->actingAs($this->admin)->get(route('admin.users.show', $this->vendor->id))
            ->assertOk()->assertSee('Vendor Overview')->assertSee('Audit Hotel')->assertSee('Balance owed');
    }

    public function test_large_payout_needs_super_admin(): void
    {
        $payout = Payout::create(['vendor_id' => $this->vendor->id, 'vendor_name' => 'V', 'amount' => 500000, 'payment_method' => 'bank', 'account_details' => 'x', 'status' => 'pending']);

        $this->actingAs($this->admin)->post(route('admin.payouts.update-status', $payout->id), ['status' => 'paid', 'reference_number' => 'TRX12345'])->assertSessionHas('error');
        $this->assertSame('pending', $payout->fresh()->status);

        $this->actingAs($this->superAdmin)->post(route('admin.payouts.update-status', $payout->id), ['status' => 'paid', 'reference_number' => 'TRX12345']);
        $this->assertSame('paid', $payout->fresh()->status);
    }
}
