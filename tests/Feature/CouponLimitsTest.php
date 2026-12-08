<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Services\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Promo code limits: uses per customer, the cap on a percentage code, and the admin form rules.
 */
class CouponLimitsTest extends TestCase
{
    use RefreshDatabase;

    private User $guest;
    private Property $property;
    private Room $room;
    private CouponService $coupons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guest = $this->user('customer', 'guest@coupon.test');
        $this->property = Property::create([
            'vendor_id' => $this->user('vendor', 'vendor@coupon.test')->id, 'name' => 'Coupon Hotel', 'slug' => 'coupon-hotel', 'type' => 'hotel',
            'city' => 'Sylhet', 'address' => 'Zindabazar', 'price_per_night' => 5000, 'star_rating' => 3, 'status' => 'active',
            'description' => 'Listing for the coupon tests.',
        ]);
        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Standard', 'price_per_night' => 5000, 'total_rooms' => 20,
            'max_adults' => 2, 'max_guests' => 2, 'status' => 'active',
        ]);
        $this->coupons = app(CouponService::class);
    }

    private function user(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Person', 'email' => $email, 'password' => bcrypt('Secret123!'),
            'role' => $role, 'status' => 'active', 'email_verified_at' => now(),
        ]);
    }

    private function bookingWith(string $code, string $status = 'confirmed'): Booking
    {
        static $n = 0;
        $n++;

        return Booking::create([
            'booking_reference' => 'CPN-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'property_id' => $this->property->id, 'room_id' => $this->room->id, 'user_id' => $this->guest->id,
            'guest_name' => $this->guest->name, 'guest_email' => $this->guest->email, 'guest_phone' => '01700000001',
            'check_in' => now()->addDays(3)->toDateString(), 'check_out' => now()->addDays(5)->toDateString(),
            'guests' => 2, 'rooms_count' => 1, 'nights' => 2, 'price_per_night' => 5000, 'subtotal' => 10000, 'tax_amount' => 0,
            'total_price' => 10000, 'total_amount' => 10000, 'payment_method' => 'bkash',
            'payment_status' => $status === 'confirmed' ? 'paid' : 'cancelled', 'status' => $status, 'coupon_code' => $code,
        ]);
    }

    #[Test]
    public function a_customer_can_use_a_code_only_as_often_as_the_admin_allows(): void
    {
        Coupon::create(['code' => 'ONCE10', 'type' => 'percentage', 'amount' => 10, 'status' => 'active', 'per_user_limit' => 1]);

        // A guest who is not signed in cannot be counted, so the code asks for a sign-in.
        $this->assertFalse($this->coupons->validateCoupon('ONCE10', 10000, $this->property->id, null)['valid']);
        $this->assertTrue($this->coupons->validateCoupon('once10', 10000, $this->property->id, $this->guest->id)['valid']);

        // A cancelled booking gives the use back; a live one keeps it.
        $this->bookingWith('ONCE10', 'cancelled');
        $this->assertTrue($this->coupons->validateCoupon('ONCE10', 10000, $this->property->id, $this->guest->id)['valid']);

        $this->bookingWith('ONCE10');
        $second = $this->coupons->validateCoupon('ONCE10', 10000, $this->property->id, $this->guest->id);
        $this->assertFalse($second['valid']);
        $this->assertSame('You have already used this coupon.', $second['message']);

        // Another customer is not affected, and a code without the limit works every time.
        $other = $this->user('customer', 'other@coupon.test');
        $this->assertTrue($this->coupons->validateCoupon('ONCE10', 10000, $this->property->id, $other->id)['valid']);

        Coupon::create(['code' => 'ALWAYS5', 'type' => 'percentage', 'amount' => 5, 'status' => 'active']);
        $this->bookingWith('ALWAYS5');
        $this->assertTrue($this->coupons->validateCoupon('ALWAYS5', 10000, $this->property->id, $this->guest->id)['valid']);
        $this->assertTrue($this->coupons->validateCoupon('ALWAYS5', 10000, $this->property->id, null)['valid']);
    }

    #[Test]
    public function a_percentage_code_never_takes_off_more_than_its_cap(): void
    {
        Coupon::create(['code' => 'CAP20', 'type' => 'percentage', 'amount' => 20, 'status' => 'active', 'max_discount' => 1500]);

        $this->assertSame(1000.0, (float) $this->coupons->validateCoupon('CAP20', 5000, $this->property->id)['discount']);
        $this->assertSame(1500.0, (float) $this->coupons->validateCoupon('CAP20', 50000, $this->property->id)['discount']);
    }

    #[Test]
    public function the_admin_form_refuses_values_that_would_give_rooms_away(): void
    {
        $admin = $this->user('super_admin', 'admin@coupon.test');

        $this->actingAs($admin)->post(route('admin.coupons.store'), [
            'code' => 'summer 15', 'type' => 'percentage', 'amount' => 15,
        ])->assertSessionHasErrors('code');

        $this->actingAs($admin)->post(route('admin.coupons.store'), [
            'code' => 'summer15', 'type' => 'percentage', 'amount' => 15, 'per_user_limit' => 1, 'max_discount' => 2000, 'usage_limit' => 100,
        ])->assertSessionHasNoErrors();
        $coupon = Coupon::where('code', 'SUMMER15')->firstOrFail();
        $this->assertSame(1, $coupon->per_user_limit);
        $this->assertSame(2000.0, (float) $coupon->max_discount);

        // Editing used to accept any percentage; 500% made every room free.
        $this->actingAs($admin)->put(route('admin.coupons.update', $coupon->id), [
            'code' => 'SUMMER15', 'type' => 'percentage', 'amount' => 500,
        ])->assertSessionHasErrors('amount');
        $this->assertSame(15.0, (float) $coupon->fresh()->amount);

        // A fixed-amount code keeps no percentage cap.
        $this->actingAs($admin)->put(route('admin.coupons.update', $coupon->id), [
            'code' => 'SUMMER15', 'type' => 'fixed', 'amount' => 700, 'max_discount' => 2000,
        ])->assertSessionHasNoErrors();
        $this->assertNull($coupon->fresh()->max_discount);

        $this->actingAs($admin)->get(route('admin.coupons.index'))->assertOk()->assertSee('Uses per customer');
    }
}
