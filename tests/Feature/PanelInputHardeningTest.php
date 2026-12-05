<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\RewardPayoutRequest;
use App\Models\Room;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Regressions found by a full admin/vendor sweep against MySQL with real rows:
 * crafted array filters, a vendor finance page that crashed with ledger rows,
 * admin reopening cancelled bookings and repeat payout decisions.
 */
class PanelInputHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $vendor;
    private Property $property;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $make = fn (string $role) => User::create([
            'name' => ucfirst($role), 'email' => $role . Str::random(5) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => $role, 'status' => 'active',
        ]);
        $this->admin = $make('super_admin');
        $this->vendor = $make('vendor');
        $this->property = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => 'Hardening Hotel', 'slug' => 'hardening-' . Str::random(4),
            'type' => 'hotel', 'city' => 'Dhaka', 'address' => 'Gulshan', 'price_per_night' => 5000,
            'commission_rate' => 10, 'status' => 'active', 'description' => 'A real test property description.',
        ]);
        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Deluxe', 'price_per_night' => 5000,
            'total_rooms' => 3, 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'status' => 'active',
        ]);
    }

    private function booking(string $status): Booking
    {
        return Booking::create([
            'booking_reference' => 'HD-' . Str::upper(Str::random(8)), 'property_id' => $this->property->id, 'room_id' => $this->room->id,
            'guest_name' => 'Guest', 'guest_email' => 'guest@example.com', 'guest_phone' => '01700000000',
            'check_in' => now()->addDays(10)->toDateString(), 'check_out' => now()->addDays(12)->toDateString(),
            'guests' => 2, 'nights' => 2, 'total_price' => 10000, 'total_amount' => 10000, 'currency' => 'BDT',
            'payment_method' => 'pay_at_hotel', 'payment_status' => 'pending', 'status' => $status,
        ]);
    }

    public function test_array_filters_in_the_query_never_crash_a_list(): void
    {
        foreach (['/admin/bookings', '/admin/users', '/admin/properties', '/admin/reviews', '/admin/support', '/admin/activity-log'] as $url) {
            $this->actingAs($this->admin)->get($url . '?search[]=x&status[]=y')->assertOk();
        }
        $this->actingAs($this->vendor)->get('/vendor/bookings?search[]=x')->assertOk();
        $this->actingAs($this->admin)->get('/admin/rooms/availability?start_date=garbage')->assertOk();
    }

    public function test_vendor_finance_page_opens_with_ledger_rows(): void
    {
        $this->actingAs($this->vendor);
        foreach ([1, 2] as $i) {
            app(AccountingService::class)->recordManualEntry([
                'vendor_id' => $this->vendor->id, 'property_id' => $this->property->id, 'gross_amount' => 1000 * $i,
            ]);
        }

        $this->get('/vendor/accounts')->assertOk()->assertSee('Hardening Hotel');
    }

    public function test_admin_cannot_reopen_a_cancelled_booking(): void
    {
        $booking = $this->booking('cancelled');

        $this->actingAs($this->admin)->post("/admin/bookings/{$booking->id}/status", ['status' => 'confirmed'])
            ->assertSessionHas('error');
        $this->assertSame('cancelled', $booking->fresh()->status);
    }

    public function test_admin_cannot_complete_a_future_stay(): void
    {
        $booking = $this->booking('confirmed');

        $this->actingAs($this->admin)->post("/admin/bookings/{$booking->id}/status", ['status' => 'completed'])
            ->assertSessionHas('error');
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_a_processed_reward_payout_is_not_reported_as_done_again(): void
    {
        $payout = RewardPayoutRequest::create([
            'user_id' => $this->vendor->id, 'points' => 100, 'amount' => 100, 'payment_gateway' => 'bkash',
            'account_number' => '01700000000', 'account_name' => 'X', 'status' => 'rejected',
        ]);

        $this->actingAs($this->admin)->post("/admin/rewards/{$payout->id}/reject")->assertSessionHas('error');
        $this->actingAs($this->admin)->post("/admin/rewards/{$payout->id}/approve", ['admin_note' => ['x']])
            ->assertSessionHasErrors('admin_note');
        $this->assertSame('rejected', $payout->fresh()->status);
    }

    public function test_array_names_on_listing_forms_are_validation_errors(): void
    {
        $this->actingAs($this->vendor)->post('/vendor/properties', ['name' => ['x'], 'city' => ['y']])
            ->assertSessionHasErrors('name');
        $this->actingAs($this->vendor)->post("/vendor/properties/{$this->property->id}/rooms", ['name' => ['x']])
            ->assertSessionHasErrors('name');
    }
}
