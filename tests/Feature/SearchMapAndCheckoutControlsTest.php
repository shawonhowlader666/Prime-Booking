<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Map search (GET /search?map=1), the checkout's sign-in / autofill and marketing
 * consent, and the safe return address of the sign-in page.
 */
class SearchMapAndCheckoutControlsTest extends TestCase
{
    use RefreshDatabase;

    private User $vendor;
    private string $in;
    private string $out;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->vendor = User::create([
            'name' => 'Vendor', 'email' => 'v_' . Str::random(6) . '@example.com',
            'password' => bcrypt('Secret123!'), 'role' => 'vendor', 'status' => 'active',
        ]);
        SiteSetting::set('dynamic_weekend_pricing_enabled', '0');

        $this->in  = now()->addDays(20)->toDateString();
        $this->out = now()->addDays(22)->toDateString();
    }

    private function hotel(string $name, float $price, ?float $lat, ?float $lng, array $extra = []): Property
    {
        $property = Property::create($extra + [
            'vendor_id' => $this->vendor->id, 'name' => $name, 'slug' => Str::slug($name) . '-' . Str::random(4),
            'type' => 'hotel', 'city' => 'Sylhet', 'address' => 'Zindabazar', 'price_per_night' => $price,
            'latitude' => $lat, 'longitude' => $lng, 'commission_rate' => 10, 'status' => 'active',
        ]);
        Room::create([
            'property_id' => $property->id, 'name' => 'Deluxe', 'price_per_night' => $price,
            'total_rooms' => 3, 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'status' => 'active',
        ]);

        return $property;
    }

    public function test_map_returns_every_matching_hotel_with_real_values_only(): void
    {
        $a = $this->hotel('Map Hotel A', 4000, 24.8949, 91.8687);
        $this->hotel('Map Hotel B', 9000, 24.9000, 91.8700);
        $this->hotel('Map Hotel No Pin', 5000, null, null);

        $res = $this->getJson('/search?map=1&destination=Sylhet&check_in=' . $this->in . '&check_out=' . $this->out . '&max_price=6000')
            ->assertOk()
            ->json();

        // The price filter applies, the hotel without coordinates is counted but not drawn.
        $this->assertSame(['Map Hotel A'], array_column($res['hotels'], 'name'));
        $this->assertSame(1, $res['without_location']);
        $this->assertSame(2, $res['total']);

        $pin = $res['hotels'][0];
        $this->assertSame($a->id, $pin['id']);
        $this->assertNull($pin['score'], 'A hotel without reviews has no score on the map.');
        $this->assertSame(0, $pin['reviews']);
        $this->assertStringContainsString('check_in=' . $this->in, $pin['url']);
    }

    public function test_new_listing_has_no_invented_guest_score(): void
    {
        $p = $this->hotel('Fresh Hotel', 3000, 24.89, 91.86);

        $this->assertSame(0.0, (float) $p->fresh()->rating_score);

        $suggest = $this->getJson('/api/search/autocomplete?q=Fresh')->assertOk()->json('data.properties.0');
        $this->assertNull($suggest['badge'] ?? null);
        $this->assertNull($this->getJson('/api/search/autocomplete?q=Sylhet')->json('data.insight'));
    }

    public function test_place_suggestions_list_only_places_with_hotels_and_the_same_count_as_the_results(): void
    {
        $this->hotel('Sylhet Hotel One', 4000, 24.8949, 91.8687);
        $this->hotel('Sylhet Hotel Two', 5000, 24.9000, 91.8700);
        $this->hotel('Hidden Sylhet Hotel', 5000, null, null, ['status' => 'inactive']);

        $places = $this->getJson('/api/search/autocomplete?q=Syl')->assertOk()->json('data.locations');

        // Sylhet division districts with no hotel (Moulvibazar, Sunamganj…) are not offered.
        $this->assertSame(['Sylhet'], array_column($places, 'city'));
        $this->assertSame(2, $places[0]['property_count']);

        $found = $this->getJson('/search?map=1&destination=Sylhet&check_in=' . $this->in . '&check_out=' . $this->out)->json('hotels');
        $this->assertCount($places[0]['property_count'], $found);

        // A place with no hotel at all gives an empty list, not a dead end.
        $this->assertSame([], $this->getJson('/api/search/autocomplete?q=Sunamganj')->json('data.locations'));
    }

    public function test_sign_in_returns_to_checkout_and_rejects_foreign_addresses(): void
    {
        $this->get('/login?redirect=' . urlencode('/book/5?room_id=9'))->assertOk();
        $this->assertSame(url('/book/5?room_id=9'), session('url.intended'));

        session()->forget('url.intended');
        foreach (['https://evil.example/x', '//evil.example/x', '/\\evil.example', '/admin/users'] as $bad) {
            $this->get('/login?redirect=' . urlencode($bad))->assertOk();
            $this->assertNull(session('url.intended'), $bad);
        }

        $user = User::create([
            'name' => 'Guest One', 'email' => 'g1@example.com', 'password' => bcrypt('Secret123!'),
            'role' => 'customer', 'status' => 'active',
        ]);
        $this->actingAs($user)->get('/login?redirect=' . urlencode('/book/5'))->assertRedirect('/book/5');
    }

    public function test_checkout_shows_the_signed_in_guest_and_the_real_hold_time(): void
    {
        $p = $this->hotel('Checkout Hotel', 5000, 24.89, 91.86);
        $room = $p->rooms()->first();
        $user = User::create([
            'name' => 'Karim Ahmed', 'email' => 'karim@example.com', 'password' => bcrypt('Secret123!'),
            'role' => 'customer', 'status' => 'active', 'phone' => '+8801711000000',
        ]);

        $url = route('booking.form', $p->id) . "?room_id={$room->id}&check_in={$this->in}&check_out={$this->out}";

        $this->get($url)->assertOk()->assertSee('Sign in to autofill')->assertDontSee('00:04:07')->assertDontSee('00:02:56');

        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('Signed in: Karim')
            ->assertSee('karim@example.com', false);
    }

    public function test_marketing_opt_in_is_saved_only_when_ticked(): void
    {
        $p = $this->hotel('Consent Hotel', 5000, 24.89, 91.86);
        $room = $p->rooms()->first();
        SiteSetting::set('pay_at_hotel_enabled', '1');
        $user = User::create([
            'name' => 'Guest Two', 'email' => 'g2@example.com', 'password' => bcrypt('Secret123!'),
            'role' => 'customer', 'status' => 'active',
        ]);

        $payload = [
            'guest_name' => 'Guest Two', 'guest_email' => 'g2@example.com', 'guest_phone' => '01711223344',
            'check_in' => $this->in, 'check_out' => $this->out, 'guests' => 2, 'rooms' => 1,
            'room_id' => $room->id, 'payment_method' => 'sslcommerz',
        ];

        $this->actingAs($user)->postJson(route('booking.store', $p->id), $payload)->assertOk();
        $this->assertFalse($user->fresh()->acceptsMarketing('promo_emails'));

        Booking::query()->delete();
        Cache::flush();
        $this->actingAs($user)->postJson(route('booking.store', $p->id), $payload + ['marketing_opt_in' => true, 'idempotency_token' => Str::random(40)])->assertOk();
        $this->assertTrue($user->fresh()->acceptsMarketing('promo_emails'));
        $this->assertTrue($user->fresh()->acceptsMarketing('trip_offers'));
    }
}
