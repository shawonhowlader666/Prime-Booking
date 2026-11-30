<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payout;
use App\Models\Property;
use App\Models\Review;
use App\Models\Room;
use App\Models\User;
use App\Notifications\PaymentReceipt;
use App\Notifications\PayoutStatusChanged;
use App\Notifications\ReviewRequest;
use App\Notifications\VendorNewBooking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Vendor new-booking, guest payment receipt, payout status and review request e-mails. */
class BookingNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $vendor;
    private User $guest;
    private Property $property;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->vendor = User::create(['name' => 'Vendor', 'email' => 'vendor@example.com', 'password' => bcrypt('Secret123!'), 'role' => 'vendor', 'status' => 'active']);
        $this->guest  = User::create(['name' => 'Guest', 'email' => 'guest@example.com', 'password' => bcrypt('Secret123!'), 'role' => 'customer', 'status' => 'active']);
        $this->property = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => 'Notify Hotel', 'slug' => 'notify-hotel', 'type' => 'hotel', 'city' => 'Dhaka',
            'address' => 'Gulshan', 'price_per_night' => 5000, 'status' => 'active', 'description' => 'Hotel for notification tests.',
        ]);
        $this->room = Room::create(['property_id' => $this->property->id, 'name' => 'Deluxe', 'price_per_night' => 5000, 'total_rooms' => 2, 'max_adults' => 2, 'max_guests' => 2, 'status' => 'active']);
    }

    private function booking(array $attrs = []): Booking
    {
        return Booking::create($attrs + [
            'booking_reference' => 'NT-' . Str::upper(Str::random(8)), 'property_id' => $this->property->id, 'room_id' => $this->room->id,
            'user_id' => $this->guest->id, 'guest_name' => 'Guest', 'guest_email' => 'guest@example.com', 'guest_phone' => '01700000000',
            'check_in' => now()->addDays(5)->toDateString(), 'check_out' => now()->addDays(7)->toDateString(),
            'guests' => 2, 'nights' => 2, 'total_price' => 10000, 'total_amount' => 10000, 'currency' => 'BDT',
            'payment_method' => 'bkash', 'payment_status' => 'pending', 'status' => 'pending',
        ]);
    }

    public function test_vendor_hears_about_a_new_booking_and_guest_gets_a_receipt_once_paid(): void
    {
        $booking = $this->booking();
        Notification::assertSentTo($this->vendor, VendorNewBooking::class, function (VendorNewBooking $n) use ($booking) {
            $mail = $n->toMail($this->vendor);
            return $n->booking->is($booking) && str_contains($mail->subject, $booking->booking_reference)
                && in_array('Guest: Guest (01700000000)', $mail->introLines, true);
        });
        Notification::assertNotSentTo(new AnonymousNotifiable(), PaymentReceipt::class);

        $booking->update(['status' => 'confirmed']);
        Notification::assertCount(1);

        $booking->update(['payment_status' => 'paid']);
        Notification::assertSentOnDemand(PaymentReceipt::class, function (PaymentReceipt $n, array $channels, AnonymousNotifiable $to) {
            $lines = implode("\n", $n->toMail($to)->introLines);
            return $to->routes['mail'] === 'guest@example.com' && str_contains($lines, 'BDT 10,000.00');
        });

        $booking->update(['guest_phone' => '01711111111']);   // still paid: no second receipt
        Notification::assertSentOnDemandTimes(PaymentReceipt::class, 1);
    }

    public function test_vendor_hears_when_a_payout_is_paid_or_rejected(): void
    {
        $payout = Payout::create(['vendor_id' => $this->vendor->id, 'vendor_name' => 'Vendor', 'amount' => 2500, 'payment_method' => 'bkash', 'account_details' => '01700000000', 'status' => 'pending']);
        Notification::assertNothingSentTo($this->vendor);

        $payout->update(['status' => 'paid', 'reference_number' => 'TRX99881']);
        Notification::assertSentTo($this->vendor, PayoutStatusChanged::class, fn ($n) => in_array('Transfer reference: TRX99881', $n->toMail($this->vendor)->introLines, true));
    }

    public function test_review_request_goes_once_to_guests_who_checked_out_and_have_not_reviewed(): void
    {
        $past = ['check_in' => now()->subDays(3)->toDateString(), 'check_out' => now()->subDay()->toDateString(), 'status' => 'completed', 'payment_status' => 'paid'];
        $due       = $this->booking($past);
        $cancelled = $this->booking(['status' => 'cancelled'] + $past);
        $noAccount = $this->booking(['user_id' => null] + $past);
        $future    = $this->booking();

        $this->artisan('bookings:request-reviews')->assertSuccessful();
        Notification::assertSentOnDemandTimes(ReviewRequest::class, 1);
        Notification::assertSentOnDemand(ReviewRequest::class, fn (ReviewRequest $n) => $n->booking->is($due)
            && str_contains($n->toMail(new AnonymousNotifiable())->actionUrl, route('hotel.show', 'notify-hotel')));
        $this->assertNotNull($due->fresh()->review_requested_at);
        $this->assertNull($cancelled->fresh()->review_requested_at);
        $this->assertNull($noAccount->fresh()->review_requested_at);
        $this->assertNull($future->fresh()->review_requested_at);

        $this->artisan('bookings:request-reviews')->assertSuccessful();
        Notification::assertSentOnDemandTimes(ReviewRequest::class, 1);

        // A guest who already reviewed is not asked.
        Review::create(['property_id' => $this->property->id, 'user_id' => $this->guest->id, 'rating' => 9, 'comment' => 'Lovely stay, clean rooms.', 'status' => 'approved']);
        $this->booking($past);
        $this->artisan('bookings:request-reviews')->assertSuccessful();
        Notification::assertSentOnDemandTimes(ReviewRequest::class, 1);
    }
}
