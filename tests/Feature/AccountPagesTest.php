<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Message;
use App\Models\Property;
use App\Models\Review;
use App\Models\RewardPartner;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The guest account area: trips, bookings, messages, reviews, profile,
 * PointsMAX and subscriptions. Every page shows the signed-in guest's own
 * data, and every control saves what it says it saves.
 */
class AccountPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $guest;
    private User $vendor;
    private Property $property;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guest  = $this->user('customer', 'guest@account.test');
        $this->vendor = $this->user('vendor', 'vendor@account.test');

        $this->property = Property::create([
            'vendor_id' => $this->vendor->id, 'name' => 'Account Test Hotel', 'slug' => 'account-test-hotel', 'type' => 'hotel',
            'city' => 'Sylhet', 'address' => 'Zindabazar', 'price_per_night' => 4000, 'star_rating' => 3, 'status' => 'active',
            'description' => 'Listing for the account area tests.', 'free_cancellation' => true,
        ]);

        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Standard', 'price_per_night' => 4000, 'total_rooms' => 4,
            'max_adults' => 2, 'max_children' => 1, 'max_guests' => 3, 'status' => 'active', 'free_cancellation' => true,
        ]);
    }

    private function user(string $role, string $email, array $extra = []): User
    {
        return User::create($extra + [
            'name' => ucfirst($role) . ' Person', 'email' => $email, 'password' => bcrypt('Secret123!'),
            'role' => $role, 'status' => 'active', 'email_verified_at' => now(),
        ]);
    }

    private function booking(array $extra = []): Booking
    {
        static $n = 0;
        $n++;

        return Booking::create($extra + [
            'booking_reference' => 'ACC-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT),
            'property_id' => $this->property->id, 'room_id' => $this->room->id, 'user_id' => $this->guest->id,
            'guest_name' => $this->guest->name, 'guest_email' => $this->guest->email, 'guest_phone' => '01700000001',
            'check_in' => now()->addDays(10)->toDateString(), 'check_out' => now()->addDays(12)->toDateString(),
            'guests' => 2, 'rooms_count' => 1, 'nights' => 2, 'price_per_night' => 4000, 'subtotal' => 8000, 'tax_amount' => 0,
            'total_price' => 8000, 'total_amount' => 8000, 'payment_method' => 'pay_at_hotel', 'payment_status' => 'pending',
            'status' => 'confirmed',
        ]);
    }

    // ── Access ───────────────────────────────────────────────────────────

    #[Test]
    public function personal_pages_send_a_visitor_to_sign_in(): void
    {
        foreach (['/trips', '/profile', '/messages', '/reviews', '/account/subscription'] as $path) {
            $this->get($path)->assertRedirectContains('/signin');
        }
    }

    #[Test]
    public function every_account_page_renders_for_a_signed_in_guest(): void
    {
        $this->booking();

        foreach (['/trips', '/my-bookings', '/my-bookings?tab=packages', '/my-account/bookings', '/messages', '/reviews', '/vip', '/rewards', '/pointsmax', '/profile', '/account/subscription'] as $path) {
            $this->actingAs($this->guest)->get($path)->assertOk();
        }
    }

    // ── Trips ────────────────────────────────────────────────────────────

    #[Test]
    public function trips_lists_only_the_guests_own_upcoming_stays(): void
    {
        $upcoming  = $this->booking();
        $past      = $this->booking(['check_in' => now()->subDays(9)->toDateString(), 'check_out' => now()->subDays(7)->toDateString(), 'status' => 'completed']);
        $cancelled = $this->booking(['status' => 'cancelled']);
        $stranger  = $this->booking(['user_id' => $this->user('customer', 'other@account.test')->id, 'guest_email' => 'other@account.test']);

        $this->actingAs($this->guest)->get('/trips')
            ->assertOk()
            ->assertSee($upcoming->booking_reference)
            ->assertDontSee($past->booking_reference)
            ->assertDontSee($cancelled->booking_reference)
            ->assertDontSee($stranger->booking_reference)
            ->assertDontSee('unsplash.com');
    }

    // ── Bookings: ownership and cancellation ─────────────────────────────

    #[Test]
    public function an_unverified_email_address_does_not_claim_someone_elses_guest_booking(): void
    {
        $guestBooking = $this->booking(['user_id' => null, 'guest_email' => 'victim@account.test']);
        $impostor     = $this->user('customer', 'victim@account.test', ['email_verified_at' => null]);

        $this->actingAs($impostor)->get('/my-account/bookings')->assertOk()->assertDontSee($guestBooking->booking_reference);

        $this->actingAs($impostor)
            ->post(route('user.bookings.cancel', $guestBooking->booking_reference))
            ->assertForbidden();

        $this->assertSame('confirmed', $guestBooking->fresh()->status);
    }

    #[Test]
    public function cancelling_a_paid_refundable_booking_starts_a_refund(): void
    {
        $booking = $this->booking(['payment_method' => 'sslcommerz', 'payment_status' => 'paid', 'is_refundable' => true]);

        $this->actingAs($this->guest)
            ->post(route('user.bookings.cancel', $booking->booking_reference), ['cancellation_reason' => 'Change of plans'])
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame('refund_pending', $booking->payment_status);
    }

    #[Test]
    public function a_stay_that_has_started_cannot_be_cancelled_from_the_account(): void
    {
        $booking = $this->booking(['check_in' => now()->toDateString(), 'check_out' => now()->addDays(2)->toDateString()]);

        $this->actingAs($this->guest)
            ->post(route('user.bookings.cancel', $booking->booking_reference))
            ->assertSessionHas('error');

        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    // ── Property messages ────────────────────────────────────────────────

    #[Test]
    public function a_guest_writes_to_a_booked_property_and_the_vendor_replies(): void
    {
        $booking = $this->booking();

        $this->actingAs($this->guest)
            ->post(route('messages.store'), [
                'property_id' => $this->property->id,
                'subject'     => 'Early check-in',
                'message'     => 'Can we arrive at <b>10 am</b>?',
            ])
            ->assertRedirect(route('messages'))
            ->assertSessionHas('success');

        $message = Message::firstOrFail();
        $this->assertSame($this->vendor->id, $message->receiver_id);
        $this->assertSame($booking->id, $message->booking_id);
        $this->assertSame('Can we arrive at 10 am?', $message->message);

        // The vendor sees it and answers.
        $this->actingAs($this->vendor)->get(route('vendor.messages.index'))->assertOk()->assertSee('Early check-in');
        $this->actingAs($this->vendor)
            ->post(route('vendor.messages.reply', $message->id), ['reply' => 'Yes, the room will be ready.'])
            ->assertSessionHas('success');

        $reply = Message::where('sender_id', $this->vendor->id)->firstOrFail();
        $this->assertSame($this->guest->id, $reply->receiver_id);
        $this->assertFalse($reply->is_read);

        // The guest reads the answer; opening the inbox marks it read.
        $this->actingAs($this->guest)->get('/messages')->assertOk()->assertSee('Yes, the room will be ready.');
        $this->assertTrue($reply->fresh()->is_read);
    }

    #[Test]
    public function a_guest_cannot_message_a_property_they_never_booked(): void
    {
        $this->actingAs($this->guest)
            ->post(route('messages.store'), ['property_id' => $this->property->id, 'subject' => 'Hello there', 'message' => 'Is the pool open?'])
            ->assertSessionHas('error');

        $this->assertSame(0, Message::count());
    }

    #[Test]
    public function a_vendor_cannot_reply_to_another_vendors_guest_message(): void
    {
        $this->booking();
        $message = Message::create([
            'sender_id' => $this->guest->id, 'receiver_id' => $this->vendor->id, 'property_id' => $this->property->id,
            'subject' => 'Question', 'message' => 'Late check-out?',
        ]);

        $this->actingAs($this->user('vendor', 'rival@account.test'))
            ->post(route('vendor.messages.reply', $message->id), ['reply' => 'Hijacked'])
            ->assertNotFound();

        $this->assertSame(1, Message::count());
    }

    // ── Reviews ──────────────────────────────────────────────────────────

    #[Test]
    public function a_first_review_can_be_written_from_the_reviews_page(): void
    {
        $this->booking(['check_in' => now()->subDays(5)->toDateString(), 'check_out' => now()->subDays(3)->toDateString(), 'status' => 'completed']);
        $this->booking(); // a future stay is not reviewable yet

        $this->actingAs($this->guest)->get('/reviews')
            ->assertOk()
            ->assertSee('Rate Your Recent Stays')
            ->assertSee($this->property->name)
            ->assertDontSee('Nothing to review yet');

        $this->actingAs($this->guest)
            ->post(route('hotels.review.store', $this->property->id), ['rating' => 4, 'comment' => 'Clean rooms and kind staff.'])
            ->assertSessionHas('success');

        $this->assertSame(1, Review::where('user_id', $this->guest->id)->count());

        // Reviewed once: the property leaves the "to review" list.
        $this->actingAs($this->guest)->get('/reviews')->assertOk()->assertDontSee('Rate Your Recent Stays');
    }

    #[Test]
    public function the_reviews_page_shows_the_empty_state_only_with_nothing_to_review(): void
    {
        $this->actingAs($this->guest)->get('/reviews')->assertOk()->assertSee('Nothing to review yet');
    }

    // ── Profile ──────────────────────────────────────────────────────────

    #[Test]
    public function the_profile_shows_real_account_facts(): void
    {
        $unverified = $this->user('customer', 'new@account.test', ['email_verified_at' => null]);

        $this->actingAs($unverified)->get('/profile')
            ->assertOk()
            ->assertSee('Verify')
            ->assertDontSee('fa-circle-check me-1"></i> Verified', false)
            ->assertDontSee('fa-circle-check me-1"></i> Connected', false);
    }

    #[Test]
    public function saving_the_profile_stores_what_was_entered_and_clears_blank_fields(): void
    {
        $this->guest->update(['phone' => '+8801711111111', 'gender' => 'Male', 'country' => 'BD', 'passport_number' => 'A1234567']);

        $this->actingAs($this->guest)
            ->post(route('profile.update'), ['first_name' => 'Rahim', 'last_name' => 'Uddin', 'phone' => '+880 1722-222222', 'gender' => '', 'country' => '', 'passport_number' => ''])
            ->assertSessionHas('success');

        $this->guest->refresh();
        $this->assertSame('Rahim Uddin', $this->guest->name);
        $this->assertSame('+880 1722-222222', $this->guest->phone);
        $this->assertNull($this->guest->gender);
        $this->assertNull($this->guest->country);
        $this->assertNull($this->guest->passport_number);
    }

    #[Test]
    public function the_profile_rejects_impossible_values(): void
    {
        $this->actingAs($this->guest)
            ->post(route('profile.update'), [
                'first_name' => 'Rahim', 'phone' => 'call me', 'dob' => now()->addYear()->toDateString(),
                'gender' => 'Robot', 'country' => 'Bangladesh', 'passport_expiry' => now()->subYear()->toDateString(),
            ])
            ->assertSessionHasErrors(['phone', 'dob', 'gender', 'country', 'passport_expiry']);
    }

    #[Test]
    public function a_profile_photo_can_be_uploaded_and_replaces_the_old_one(): void
    {
        Storage::fake('public');

        $this->actingAs($this->guest)
            ->post(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('me.jpg', 300, 300)])
            ->assertSessionHas('success');

        $first = $this->guest->fresh()->avatar;
        Storage::disk('public')->assertExists($first);

        $this->actingAs($this->guest)
            ->post(route('profile.avatar'), ['avatar' => UploadedFile::fake()->image('me2.png', 300, 300)])
            ->assertSessionHas('success');

        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($this->guest->fresh()->avatar);

        $this->actingAs($this->guest)
            ->post(route('profile.avatar'), ['avatar' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')])
            ->assertSessionHasErrors('avatar');
    }

    // ── Subscriptions ────────────────────────────────────────────────────

    #[Test]
    public function subscription_choices_are_saved_on_the_account_and_shown_again(): void
    {
        // Nothing is opted in until the guest says so.
        $this->assertSame(User::SUBSCRIPTION_DEFAULTS, $this->guest->subscriptionPreferences());

        $this->actingAs($this->guest)->postJson(route('api.user.subscription.update'), ['key' => 'promo_emails', 'value' => 1])->assertOk()->assertJson(['success' => true, 'value' => true]);
        $this->actingAs($this->guest)->postJson(route('api.user.subscription.update'), ['key' => 'newsletter_frequency', 'value' => 'weekly'])->assertOk();

        $prefs = $this->guest->fresh()->subscriptionPreferences();
        $this->assertTrue($prefs['promo_emails']);
        $this->assertSame('weekly', $prefs['newsletter_frequency']);
        $this->assertFalse($prefs['trip_offers']);

        // A new session (another device) still shows the saved choice.
        $this->flushSession();
        $this->actingAs($this->guest->fresh())->get('/account/subscription')
            ->assertOk()
            ->assertSee('value="weekly" class="subscription-radio" checked', false);
    }

    #[Test]
    public function unknown_or_invalid_subscription_values_are_refused(): void
    {
        $this->postJson(route('api.user.subscription.update'), ['key' => 'promo_emails', 'value' => 1])->assertUnauthorized();

        $this->actingAs($this->guest)->postJson(route('api.user.subscription.update'), ['key' => 'role', 'value' => 'admin'])->assertStatus(422);
        $this->actingAs($this->guest)->postJson(route('api.user.subscription.update'), ['key' => 'newsletter_frequency', 'value' => 'hourly'])->assertStatus(422);
        $this->actingAs($this->guest)->postJson(route('api.user.subscription.update'), ['key' => 'promo_emails', 'value' => 'maybe'])->assertStatus(422);

        $this->assertNull($this->guest->fresh()->preferences);
    }

    // ── Rewards: rules come from admin settings ──────────────────────────

    #[Test]
    public function the_rewards_page_prints_the_rules_the_admin_set(): void
    {
        $admin = $this->user('admin', 'admin@account.test');

        $this->actingAs($admin)->post(route('admin.rewards.settings.update'), [
            'reward_spend_per_point'       => 500,
            'reward_point_value_bdt'       => 7.5,
            'reward_min_redemption_points' => 40,
            'reward_payout_gateways'       => ['nagad', 'bank'],
        ])->assertSessionHas('success');

        $service = app(\App\Services\RewardPointService::class);
        $this->assertSame(4, $service->calculatePoints(2000));
        $this->assertSame(300.0, $service->convertPointsToBdt(40));

        $this->actingAs($this->guest)->get('/rewards')
            ->assertOk()
            ->assertSee('For every <strong>৳500</strong>', false)
            ->assertSee('1 Pt = ৳7.5 Value')
            ->assertSee('40 Points (৳300)')
            ->assertSee('Nagad / Bank')
            ->assertSee('Withdraw (Req: 40 Pts)')
            ->assertDontSee('৳1,000')
            ->assertDontSee('value="bkash"', false)
            ->assertDontSee('bKash / Nagad')
            ->assertDontSee('value="rocket"', false);
    }

    #[Test]
    public function a_payout_uses_only_a_method_the_admin_switched_on(): void
    {
        \App\Models\SiteSetting::set('reward_min_redemption_points', 10);
        \App\Models\SiteSetting::set('reward_point_value_bdt', 5);
        \App\Models\SiteSetting::set('reward_payout_gateways', 'nagad');
        \App\Models\UserReward::create(['user_id' => $this->guest->id, 'points_balance' => 50, 'total_earned_points' => 50, 'total_redeemed_points' => 0]);

        $this->actingAs($this->guest)
            ->post(route('rewards.payout.submit'), ['points' => 20, 'payment_gateway' => 'bkash', 'account_number' => '01712345678'])
            ->assertSessionHasErrors('payment_gateway');

        $this->actingAs($this->guest)
            ->post(route('rewards.payout.submit'), ['points' => 20, 'payment_gateway' => 'nagad', 'account_number' => '01712345678'])
            ->assertSessionHas('success');

        $payout = \App\Models\RewardPayoutRequest::firstOrFail();
        $this->assertSame(100.0, (float) $payout->amount);
        $this->assertSame(30, (int) \App\Models\UserReward::where('user_id', $this->guest->id)->value('points_balance'));
    }

    #[Test]
    public function the_admin_must_keep_one_payout_method(): void
    {
        $this->actingAs($this->user('admin', 'admin2@account.test'))->post(route('admin.rewards.settings.update'), [
            'reward_spend_per_point' => 500, 'reward_point_value_bdt' => 5, 'reward_min_redemption_points' => 40,
        ])->assertSessionHasErrors('reward_payout_gateways');
    }

    // ── PointsMAX ────────────────────────────────────────────────────────

    #[Test]
    public function pointsmax_programmes_are_kept_on_the_account_with_one_primary(): void
    {
        RewardPartner::create(['name' => 'Biman Loyalty Club', 'code' => 'biman_loyalty_club', 'category' => 'airline', 'is_active' => true]);
        RewardPartner::create(['name' => 'bKash Rewards', 'code' => 'bkash_rewards', 'category' => 'mfs', 'is_active' => true]);

        $first  = $this->actingAs($this->guest)->postJson(route('pointsmax.link'), ['code' => 'biman_loyalty_club', 'membership_id' => 'BG-991203'])->assertOk()->json('program');
        $second = $this->actingAs($this->guest)->postJson(route('pointsmax.link'), ['code' => 'bkash_rewards', 'membership_id' => '01712345678'])->assertOk()->json('program');

        // The first programme is primary; a later one is not unless asked.
        $this->assertTrue($first['is_primary']);
        $this->assertFalse($second['is_primary']);

        // Linking the same programme again updates the card instead of adding one.
        $this->actingAs($this->guest)->postJson(route('pointsmax.link'), ['code' => 'bkash_rewards', 'membership_id' => '01799999999'])->assertOk();
        $programs = $this->guest->fresh()->pointsmax_programs;
        $this->assertCount(2, $programs);
        $this->assertSame('01799999999', $programs[1]['membership_id']);

        $this->actingAs($this->guest->fresh())->get('/pointsmax')->assertOk()->assertSee('Biman Loyalty Club')->assertSee('01799999999');

        // Removing the primary hands the role to the one that is left.
        $this->actingAs($this->guest->fresh())->deleteJson(route('pointsmax.unlink', $first['id']))->assertOk();
        $programs = $this->guest->fresh()->pointsmax_programs;
        $this->assertCount(1, $programs);
        $this->assertTrue($programs[0]['is_primary']);

        $this->actingAs($this->guest->fresh())->deleteJson(route('pointsmax.unlink', 'no-such-id'))->assertNotFound();
    }

    #[Test]
    public function a_markup_membership_number_is_refused(): void
    {
        RewardPartner::create(['name' => 'bKash Rewards', 'code' => 'bkash_rewards', 'category' => 'mfs', 'is_active' => true]);

        $this->actingAs($this->guest)
            ->postJson(route('pointsmax.link'), ['code' => 'bkash_rewards', 'membership_id' => '<script>alert(1)</script>'])
            ->assertStatus(422);
    }
}
