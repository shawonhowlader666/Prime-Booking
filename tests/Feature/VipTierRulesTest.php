<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Booking\BookingPriceCalculator;
use App\Services\VIPLoyaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A PrimeVIP tier is earned by completed stays only, and every page reads the same rule.
 */
class VipTierRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $guest;
    private Property $property;
    private Room $room;
    private VIPLoyaltyService $vip;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guest = $this->user('customer', 'guest@vip.test');
        $vendor      = $this->user('vendor', 'vendor@vip.test');

        $this->property = Property::create([
            'vendor_id' => $vendor->id, 'name' => 'VIP Rule Hotel', 'slug' => 'vip-rule-hotel', 'type' => 'hotel',
            'city' => 'Sylhet', 'address' => 'Zindabazar', 'price_per_night' => 5000, 'star_rating' => 3, 'status' => 'active',
            'description' => 'Listing for the VIP tier tests.', 'free_cancellation' => true,
        ]);
        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Standard', 'price_per_night' => 5000, 'total_rooms' => 20,
            'max_adults' => 2, 'max_children' => 1, 'max_guests' => 3, 'status' => 'active', 'free_cancellation' => true,
        ]);

        $this->vip = app(VIPLoyaltyService::class);
    }

    private function user(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Person', 'email' => $email, 'password' => bcrypt('Secret123!'),
            'role' => $role, 'status' => 'active', 'email_verified_at' => now(),
        ]);
    }

    /** A paid stay that ended two days ago, unless $extra says otherwise. */
    private function stay(array $extra = [], ?User $user = null): Booking
    {
        static $n = 0;
        $n++;
        $user ??= $this->guest;

        return Booking::create($extra + [
            'booking_reference' => 'VIP-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'property_id' => $this->property->id, 'room_id' => $this->room->id, 'user_id' => $user->id,
            'guest_name' => $user->name, 'guest_email' => $user->email, 'guest_phone' => '01700000001',
            'check_in' => now()->subDays(4)->toDateString(), 'check_out' => now()->subDays(2)->toDateString(),
            'guests' => 2, 'rooms_count' => 1, 'nights' => 2, 'price_per_night' => 5000, 'subtotal' => 10000, 'tax_amount' => 0,
            'total_price' => 10000, 'total_amount' => 10000, 'payment_method' => 'bkash', 'payment_status' => 'paid',
            'status' => 'confirmed',
        ]);
    }

    private function tier(?User $user = null): array
    {
        $user ??= $this->guest;
        Cache::forget("user_vip_stats_{$user->id}");

        return $this->vip->getUserTier($user);
    }

    #[Test]
    public function bookings_that_were_never_stayed_do_not_raise_the_tier(): void
    {
        // Twenty bookings, none of them a completed paid stay.
        for ($i = 0; $i < 4; $i++) {
            $this->stay(['status' => 'pending', 'payment_status' => 'pending']);                          // never paid
            $this->stay(['status' => 'cancelled', 'payment_status' => 'cancelled']);                      // expired / cancelled
            $this->stay(['status' => 'cancelled', 'payment_status' => 'refund_pending']);                 // paid, then cancelled
            $this->stay(['check_in' => now()->addDays(5)->toDateString(), 'check_out' => now()->addDays(7)->toDateString()]); // future
            $this->stay(['payment_method' => 'pay_at_hotel', 'payment_status' => 'pending']);             // pay at hotel, never arrived
        }
        $this->stay(['no_show_at' => now()->subDays(3)]);
        $this->stay(['check_in' => now()->subYears(3)->toDateString(), 'check_out' => now()->subYears(3)->addDays(2)->toDateString()]); // too old

        $stats = $this->tier();

        $this->assertSame('Bronze', $stats['tier']);
        $this->assertSame(0, $stats['bookings_count']);
        $this->assertSame(0.0, $stats['discount_percent']);
        $this->assertSame(0.0, $stats['total_spend']);
    }

    #[Test]
    public function completed_stays_raise_the_tier_by_the_admins_rules(): void
    {
        $this->stay();
        $this->assertSame('Bronze', $this->tier()['tier'], 'One paid stay is not a tier: there is no hidden spend rule.');

        $this->stay(['payment_method' => 'pay_at_hotel', 'payment_status' => 'pending', 'checked_in_at' => now()->subDays(4)]); // seen by the hotel
        $silver = $this->tier();
        $this->assertSame('Silver', $silver['tier']);
        $this->assertSame(2, $silver['bookings_count']);
        $this->assertSame(5.0, $silver['discount_percent']);
        $this->assertSame('Gold', $silver['next_tier']);
        $this->assertSame(3, $silver['bookings_needed']);

        // The admin changes the rule: it applies at once, without waiting for the cache.
        SiteSetting::set('vip_silver_threshold', '3');
        $this->assertSame('Bronze', $this->vip->getUserTier($this->guest)['tier']);

        SiteSetting::set('vip_silver_threshold', '2');
        SiteSetting::set('vip_silver_discount', '7.5');
        $this->assertSame(7.5, $this->vip->getUserTier($this->guest)['discount_percent']);
    }

    #[Test]
    public function the_spend_rule_is_in_taka_and_off_until_the_admin_sets_it(): void
    {
        $this->stay(['total_price' => 90000, 'total_amount' => 90000]);
        $this->assertSame('Bronze', $this->tier()['tier']);

        SiteSetting::set('vip_gold_spend', '80000');
        $gold = $this->tier();
        $this->assertSame('Gold', $gold['tier']);
        $this->assertSame(90000.0, $gold['total_spend']);

        // Diamond needs the stays and the spend together.
        SiteSetting::set('vip_diamond_spend', '500000');
        for ($i = 0; $i < 14; $i++) {
            $this->stay();
        }
        $this->assertSame('Platinum', $this->tier()['tier']);   // 15 stays, spend 230,000 < 500,000
        SiteSetting::set('vip_diamond_spend', '200000');
        $this->assertSame('Diamond', $this->tier()['tier']);
    }

    #[Test]
    public function checkout_gives_the_tier_discount_only_to_a_member_who_earned_it(): void
    {
        $calculator = app(BookingPriceCalculator::class);
        $in  = now()->addDays(10)->toDateString();
        $out = now()->addDays(12)->toDateString();

        // Unpaid bookings: full price.
        $this->stay(['status' => 'pending', 'payment_status' => 'pending']);
        $this->stay(['status' => 'pending', 'payment_status' => 'pending']);
        Cache::forget("user_vip_stats_{$this->guest->id}");
        $quote = $calculator->quote($this->property, $this->room, $in, $out, 1, 2, null, $this->guest);
        $this->assertSame(0.0, (float) $quote['vip']['discount']);

        // Two completed stays: Silver, 5% of the room price.
        $this->stay();
        $this->stay();
        Cache::forget("user_vip_stats_{$this->guest->id}");
        $quote = $calculator->quote($this->property, $this->room, $in, $out, 1, 2, null, $this->guest);
        $this->assertSame('Silver', $quote['vip']['tier']);
        $this->assertEqualsWithDelta($quote['subtotal'] * 0.05, $quote['vip']['discount'], 0.01);
    }

    #[Test]
    public function home_vip_page_api_and_admin_roster_show_the_same_tier(): void
    {
        $this->stay();
        $this->stay();
        $this->stay(['status' => 'pending', 'payment_status' => 'pending']);
        $other = $this->user('customer', 'nobody@vip.test');
        $this->stay(['status' => 'pending', 'payment_status' => 'pending'], $other);
        Cache::flush();

        $this->actingAs($this->guest)->get('/vip')->assertOk()
            ->assertSee('PrimeVIP Silver')
            ->assertSee('2/15 stays completed')
            ->assertSee('At least 5% off the room price')
            ->assertDontSee('$200 spent')
            ->assertDontSee('Free breakfast');

        $this->actingAs($this->guest)->get('/')->assertOk()->assertSee('VIP Silver');

        $this->actingAs($this->guest)->getJson('/api/v1/vip/status')->assertOk()
            ->assertJsonPath('vip.tier', 'Silver')
            ->assertJsonPath('vip.bookings_count', 2);

        $this->getJson('/api/v1/vip/tiers')->assertOk()
            ->assertJsonPath('tiers.Silver.min_bookings', 2)
            ->assertJsonPath('tiers.Gold.min_spend', 0)
            ->assertJsonPath('tiers.Diamond.discount', 18);

        $admin = $this->user('super_admin', 'admin@vip.test');
        $roster = $this->actingAs($admin)->get(route('admin.vip.members'))->assertOk();
        $rows = $roster->viewData('users')->getCollection()->keyBy('id');
        $this->assertSame('Silver', $rows[$this->guest->id]->vip['tier']);
        $this->assertSame('Bronze', $rows[$other->id]->vip['tier']);

        // The tier filter really filters.
        $silverOnly = $this->actingAs($admin)->get(route('admin.vip.members', ['tier' => 'Silver']))->assertOk()->viewData('users');
        $this->assertSame([$this->guest->id], $silverOnly->getCollection()->pluck('id')->all());
        $bronzeOnly = $this->actingAs($admin)->get(route('admin.vip.members', ['tier' => 'Bronze']))->assertOk()->viewData('users');
        $this->assertSame([$other->id], $bronzeOnly->getCollection()->pluck('id')->all());
    }

    #[Test]
    public function admin_cannot_save_rules_that_make_no_sense(): void
    {
        $admin = $this->user('super_admin', 'admin2@vip.test');
        $valid = [
            'vip_silver_threshold' => 2, 'vip_gold_threshold' => 5, 'vip_platinum_threshold' => 10, 'vip_diamond_threshold' => 15,
            'vip_gold_spend' => 0, 'vip_platinum_spend' => 0, 'vip_diamond_spend' => 0,
            'vip_silver_discount' => 5, 'vip_gold_discount' => 8, 'vip_platinum_discount' => 12, 'vip_diamond_discount' => 18,
        ];

        $this->actingAs($admin)->post(route('admin.vip.settings.update'), ['vip_silver_discount' => 150] + $valid)
            ->assertSessionHasErrors('vip_silver_discount');
        $this->actingAs($admin)->post(route('admin.vip.settings.update'), ['vip_gold_threshold' => 2] + $valid)
            ->assertSessionHasErrors('vip_gold_threshold');
        $this->assertNull(SiteSetting::where('key', 'vip_silver_discount')->value('value'));

        $this->actingAs($admin)->post(route('admin.vip.settings.update'), ['vip_gold_discount' => 9.5] + $valid)
            ->assertSessionHasNoErrors();
        $this->assertSame(9.5, $this->vip->rules()['discount']['Gold']);
    }
}
