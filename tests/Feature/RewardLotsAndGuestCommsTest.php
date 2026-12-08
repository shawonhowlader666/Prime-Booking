<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\FlightRequest;
use App\Models\Message;
use App\Models\Property;
use App\Models\RewardPayoutRequest;
use App\Models\RewardPointLot;
use App\Models\RewardTransaction;
use App\Models\Room;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\UserReward;
use App\Notifications\GuestMessageReceived;
use App\Notifications\RewardPointsExpiring;
use App\Services\RewardPointService;
use App\Services\SidebarBadgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Reward points as lots (pending until the stay is over, expiry, redeem cap),
 * marketing consent, saved flight requests and vendor alerts for guest messages.
 */
class RewardLotsAndGuestCommsTest extends TestCase
{
    use RefreshDatabase;

    private User $guest;
    private User $vendor;
    private Property $property;
    private Room $room;
    private RewardPointService $rewards;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guest  = $this->user('customer', 'guest@lots.test');
        $this->vendor = $this->user('vendor', 'vendor@lots.test');

        $this->property = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => 'Lots Test Hotel', 'slug' => 'lots-test-hotel', 'type' => 'hotel',
            'city' => 'Sylhet', 'address' => 'Zindabazar', 'price_per_night' => 5000, 'star_rating' => 3, 'status' => 'active',
            'description' => 'Listing for the reward lot tests.', 'free_cancellation' => true,
        ]);
        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Standard', 'price_per_night' => 5000, 'total_rooms' => 4,
            'max_adults' => 2, 'max_children' => 1, 'max_guests' => 3, 'status' => 'active', 'free_cancellation' => true,
        ]);

        $this->rewards = app(RewardPointService::class);
    }

    private function user(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Person', 'email' => $email, 'password' => bcrypt('Secret123!'),
            'role' => $role, 'status' => 'active', 'email_verified_at' => now(),
        ]);
    }

    private function booking(array $extra = []): Booking
    {
        static $n = 0;
        $n++;

        return Booking::create($extra + [
            'booking_reference' => 'LOT-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT),
            'property_id' => $this->property->id, 'room_id' => $this->room->id, 'user_id' => $this->guest->id,
            'guest_name' => $this->guest->name, 'guest_email' => $this->guest->email, 'guest_phone' => '01700000001',
            'check_in' => now()->addDays(3)->toDateString(), 'check_out' => now()->addDays(5)->toDateString(),
            'guests' => 2, 'rooms_count' => 1, 'nights' => 2, 'price_per_night' => 50000, 'subtotal' => 100000, 'tax_amount' => 0,
            'total_price' => 100000, 'total_amount' => 100000, 'payment_method' => 'bkash', 'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
    }

    private function balance(): int
    {
        return (int) UserReward::where('user_id', $this->guest->id)->value('points_balance');
    }

    private function grant(int $points): void
    {
        // A finished, paid stay: the simplest real way to get usable points.
        $booking = $this->booking([
            'check_in' => now()->subDays(4)->toDateString(), 'check_out' => now()->subDays(2)->toDateString(),
            'total_price' => $points * 1000, 'total_amount' => $points * 1000,
        ]);
        $this->rewards->creditBookingPoints($booking);
        $this->rewards->releaseDuePoints();
    }

    // ── Earning ──────────────────────────────────────────────────────────

    #[Test]
    public function points_from_a_booking_stay_pending_until_the_stay_is_over(): void
    {
        $booking = $this->booking();

        $this->assertSame(100, $this->rewards->creditBookingPoints($booking));
        $this->assertSame(0, $this->balance());
        $this->assertSame(100, $this->rewards->getUserRewardSummary($this->guest)['pending_points']);

        // Before check-out nothing is released, and nothing can be cashed out.
        $this->rewards->releaseDuePoints();
        $this->assertSame(0, $this->balance());
        $this->assertFalse($this->rewards->requestPayout($this->guest, 100, 'bkash', '01711111111')['success']);

        // The day after check-out the points become usable.
        $this->travelTo(now()->addDays(6));
        $this->assertSame(['released' => 1, 'points' => 100], $this->rewards->releaseDuePoints());
        $this->assertSame(100, $this->balance());
        $this->assertSame('completed', RewardTransaction::where('type', 'earned')->value('status'));
    }

    #[Test]
    public function the_same_booking_never_earns_twice(): void
    {
        $booking = $this->booking();

        $this->rewards->creditBookingPoints($booking);
        $this->assertSame(0, $this->rewards->creditBookingPoints($booking));
        $this->assertSame(1, RewardPointLot::count());
    }

    #[Test]
    public function an_unpaid_pay_at_hotel_stay_without_check_in_keeps_its_points_pending(): void
    {
        $booking = $this->booking(['payment_method' => 'pay_at_hotel', 'payment_status' => 'unpaid']);
        $this->rewards->creditBookingPoints($booking);

        $this->travelTo(now()->addDays(10));
        $this->rewards->releaseDuePoints();
        $this->assertSame(0, $this->balance());

        // The property records the check-in: now the stay counts.
        $booking->forceFill(['checked_in_at' => now()])->save();
        $this->rewards->releaseDuePoints();
        $this->assertSame(100, $this->balance());
    }

    #[Test]
    public function a_cancelled_booking_cancels_its_pending_points_without_touching_the_wallet(): void
    {
        $this->grant(30);
        $booking = $this->booking();
        $this->rewards->creditBookingPoints($booking);

        $booking->update(['status' => 'cancelled']);
        $this->assertSame(0, $this->rewards->reverseEarnedPoints($booking));

        $this->assertSame(30, $this->balance());
        $this->assertSame(RewardPointLot::CANCELLED, RewardPointLot::where('booking_id', $booking->id)->value('status'));
        $this->assertSame('cancelled', RewardTransaction::where('booking_id', $booking->id)->where('type', 'earned')->value('status'));

        $this->travelTo(now()->addDays(10));
        $this->rewards->releaseDuePoints();
        $this->assertSame(30, $this->balance());
    }

    // ── Spending and expiry ──────────────────────────────────────────────

    #[Test]
    public function spending_takes_the_points_that_expire_first_and_expiry_removes_the_rest(): void
    {
        SiteSetting::set('reward_points_validity_months', 12);

        $this->grant(100);                       // expires in 12 months
        $this->travelTo(now()->addMonths(3));
        $this->grant(100);                       // expires in 15 months from the start

        $booking = $this->booking();
        \DB::transaction(fn () => $this->rewards->redeemForBooking($booking, 150));
        $this->assertSame(50, $this->balance());

        $lots = RewardPointLot::where('status', '!=', RewardPointLot::PENDING)->orderBy('id')->get();
        $this->assertSame(0, $lots[0]->remaining);   // the older lot went first
        $this->assertSame(50, $lots[1]->remaining);

        $this->travelTo(now()->addMonths(13));
        $result = $this->rewards->expireDuePoints();
        $this->assertSame(50, $result['points']);
        $this->assertSame(0, $this->balance());
        $this->assertSame(-50, (int) RewardTransaction::where('type', 'expired')->value('points'));
        $this->assertSame([], $this->rewards->findWalletMismatches());
    }

    #[Test]
    public function switching_expiry_on_gives_existing_points_the_full_period_and_off_removes_it(): void
    {
        $this->grant(100);
        $this->assertNull(RewardPointLot::where('status', 'available')->value('expires_at'));

        $this->rewards->applyValidityToOpenLots(); // no-op while off
        SiteSetting::set('reward_points_validity_months', 6);
        $this->rewards->applyValidityToOpenLots();
        $expires = RewardPointLot::where('status', 'available')->value('expires_at');
        $this->assertNotNull($expires);
        $this->assertTrue(\Illuminate\Support\Carbon::parse($expires)->isSameDay(now()->addMonthsNoOverflow(6)));

        SiteSetting::set('reward_points_validity_months', 0);
        $this->rewards->applyValidityToOpenLots();
        $this->assertNull(RewardPointLot::where('status', 'available')->value('expires_at'));
    }

    #[Test]
    public function guests_are_warned_once_before_points_expire(): void
    {
        Notification::fake();
        SiteSetting::set('reward_points_validity_months', 1);
        SiteSetting::set('reward_expiry_notice_days', 45);
        $this->grant(100);

        $this->artisan('rewards:process')->assertSuccessful();
        $this->artisan('rewards:process')->assertSuccessful();

        Notification::assertSentToTimes($this->guest, RewardPointsExpiring::class, 1);
    }

    #[Test]
    public function the_admin_sets_every_rule_and_the_rewards_page_follows(): void
    {
        $this->grant(100);
        $admin = $this->user('admin', 'admin@lots.test');

        $this->actingAs($admin)->get(route('admin.rewards.index'))->assertOk()->assertSee('Points Expire After');

        $this->actingAs($admin)->post(route('admin.rewards.settings.update'), [
            'reward_spend_per_point' => 500, 'reward_point_value_bdt' => 5, 'reward_min_redemption_points' => 50,
            'reward_payout_gateways' => ['bkash', 'bank'], 'reward_points_validity_months' => 12,
            'reward_release_days' => 3, 'reward_max_redeem_percent' => 40, 'reward_expiry_notice_days' => 15,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $rules = $this->rewards->rules();
        $this->assertSame('12 months', $rules['validity_text']);
        $this->assertSame('3 days after check-out', $rules['release_text']);
        $this->assertSame('40%', $rules['max_redeem_text']);
        $this->assertNotNull(RewardPointLot::where('status', 'available')->value('expires_at'));

        $this->actingAs($this->guest)->get(route('cashback'))->assertOk()
            ->assertSee('Points expire 12 months after they become usable')
            ->assertSee('bKash / Bank');

        // Out-of-range values are refused.
        $this->actingAs($admin)->post(route('admin.rewards.settings.update'), [
            'reward_spend_per_point' => 500, 'reward_point_value_bdt' => 5, 'reward_min_redemption_points' => 50,
            'reward_payout_gateways' => ['bkash'], 'reward_points_validity_months' => 500,
            'reward_release_days' => 3, 'reward_max_redeem_percent' => 0, 'reward_expiry_notice_days' => 15,
        ])->assertSessionHasErrors(['reward_points_validity_months', 'reward_max_redeem_percent']);
    }

    #[Test]
    public function points_can_pay_only_the_admin_share_of_the_room_price(): void
    {
        SiteSetting::set('reward_max_redeem_percent', 50);

        // ৳10,000 room, 50% = ৳5,000 = 500 points at ৳10 each.
        $this->assertSame(500, $this->rewards->maxRedeemablePoints(10000));

        SiteSetting::set('reward_max_redeem_percent', 100);
        $this->assertSame(1000, $this->rewards->maxRedeemablePoints(10000));
    }

    #[Test]
    public function payouts_use_only_enabled_methods_and_a_rejection_returns_the_points(): void
    {
        $this->grant(200);
        SiteSetting::set('reward_payout_gateways', 'nagad');

        $this->assertFalse($this->rewards->requestPayout($this->guest, 100, 'bkash', '01711111111')['success']);

        $result = $this->rewards->requestPayout($this->guest, 100, 'nagad', '01711111111');
        $this->assertTrue($result['success']);
        $this->assertSame(100, $this->balance());

        $this->rewards->rejectPayout(RewardPayoutRequest::first(), 'Wrong number');
        $this->assertSame(200, $this->balance());
        $this->assertSame('cancelled', RewardTransaction::where('type', 'payout')->value('status'));
        $this->assertSame([], $this->rewards->findWalletMismatches());
    }

    // ── Marketing consent ────────────────────────────────────────────────

    #[Test]
    public function marketing_needs_an_explicit_opt_in_and_the_signed_link_withdraws_it(): void
    {
        $this->assertFalse($this->guest->acceptsMarketing('promo_emails'));

        $this->guest->update(['preferences' => ['promo_emails' => true]]);
        $this->assertTrue($this->guest->fresh()->acceptsMarketing('promo_emails'));

        $url = URL::signedRoute('marketing.unsubscribe', ['user' => $this->guest->id, 'topic' => 'promo_emails']);

        // Opening the link only asks; a scanner following it changes nothing.
        $this->get($url)->assertOk()->assertSee('Unsubscribe?');
        $this->assertTrue($this->guest->fresh()->acceptsMarketing('promo_emails'));

        $this->post($url)->assertOk()->assertSee('You are unsubscribed');
        $this->assertFalse($this->guest->fresh()->acceptsMarketing('promo_emails'));

        // A tampered link is refused.
        $this->post(str_replace('promo_emails', 'trip_offers', $url))->assertForbidden();
    }

    // ── Flights ──────────────────────────────────────────────────────────

    #[Test]
    public function a_flight_request_is_saved_listed_and_its_voucher_is_private(): void
    {
        $this->actingAs($this->guest);
        $this->post(route('flights.book'), [
            'flight_number' => 'BS-141', 'airline_name' => 'Test Air', 'origin' => 'Dhaka', 'destination' => 'Sylhet',
            'departure_time' => '07:30 AM', 'flight_date' => now()->addDays(5)->toDateString(),
            'passenger_name' => 'Guest Person', 'passenger_phone' => '01711111111', 'passenger_email' => 'guest@lots.test',
            'amount' => 4800,
        ])->assertRedirect();

        $flight = FlightRequest::firstOrFail();
        $this->assertSame($this->guest->id, $flight->user_id);
        $this->assertNotNull($flight->inquiry_id);

        $this->get(route('flights.voucher', $flight->reference))->assertOk()->assertSee($flight->reference);
        $this->get(route('booking.history'))->assertOk()->assertSee($flight->reference);

        // Someone else, in another browser, cannot open it.
        auth()->logout();
        $this->flushSession();
        $this->actingAs($this->user('customer', 'other@lots.test'));
        $this->get(route('flights.voucher', $flight->reference))->assertNotFound();
    }

    // ── Vendor alerts for guest messages ─────────────────────────────────

    #[Test]
    public function a_guest_message_alerts_the_vendor_once_per_burst_and_shows_a_badge(): void
    {
        Notification::fake();
        $this->booking();
        $this->actingAs($this->guest);

        $send = fn () => $this->post(route('messages.store'), [
            'property_id' => $this->property->id, 'subject' => 'Late arrival', 'message' => 'We will arrive at midnight.',
        ]);
        $send()->assertRedirect();
        $send()->assertRedirect();

        $this->assertSame(2, Message::count());
        Notification::assertSentToTimes($this->vendor, GuestMessageReceived::class, 1);
        $this->assertSame(2, SidebarBadgeService::getVendorCounts($this->vendor->id, true)['messages']);

        // Replying clears the badge.
        $this->actingAs($this->vendor);
        $this->post(route('vendor.messages.reply', Message::first()->id), ['reply' => 'Noted, see you then.'])->assertRedirect();
        $this->assertSame(0, SidebarBadgeService::getVendorCounts($this->vendor->id, true)['messages']);
    }
    #[\PHPUnit\Framework\Attributes\Test]
    public function the_admin_sees_every_members_points_and_their_history(): void
    {
        $this->grant(40);
        $pending = $this->booking();   // a future paid stay: its points wait
        $this->rewards->creditBookingPoints($pending);
        $idle  = $this->user('customer', 'idle@lots.test');
        $admin = $this->user('super_admin', 'admin@lots.test');

        $page = $this->actingAs($admin)->get(route('admin.rewards.index'))->assertOk()->assertSee('Member points');
        $rows = $page->viewData('members')->getCollection()->keyBy('id');
        $this->assertSame($this->balance(), (int) $rows[$this->guest->id]->points_balance);
        $this->assertGreaterThan(0, (int) $rows[$this->guest->id]->pending_points);
        $this->assertSame(0, (int) $rows[$idle->id]->points_balance, 'A member without points is listed with 0.');

        $found = $this->actingAs($admin)->get(route('admin.rewards.index', ['member' => 'idle@lots']))->assertOk()->viewData('members');
        $this->assertSame([$idle->id], $found->getCollection()->pluck('id')->all());

        $this->actingAs($admin)->get(route('admin.users.show', $this->guest->id))->assertOk()
            ->assertSee('Reward points')
            ->assertSee('Usable points')
            ->assertSee(number_format($this->balance()));
    }
}
