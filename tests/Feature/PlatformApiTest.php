<?php

namespace Tests\Feature;

use App\Jobs\PushAvailability;
use App\Models\Hotel;
use App\Models\Reservation;
use App\Models\RoomHold;
use App\Models\RoomType;
use App\Models\SyncEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

/** Everything Prime Booking can ask for, signed as it signs. */
class PlatformApiTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    private Hotel $hotel;

    private RoomType $type;

    private function linkedHotel(int $rooms = 2): void
    {
        $this->hotel = $this->openHotel(['prime_booking_property_id' => '77']);
        [$this->type] = $this->rooms($this->hotel, $rooms, 1000, ['prime_booking_room_id' => 501]);
    }

    private function booking(array $data = []): array
    {
        return ['version' => 1, 'status' => 'confirmed', 'room_id' => 501, 'units' => 1, 'check_in' => today()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(),
            'adults' => 2, 'guest' => ['name' => 'Online Guest', 'phone' => '01800000000'], 'total' => 2500, 'paid' => 2500, ...$data];
    }

    public function test_only_a_fresh_correct_signature_is_accepted(): void
    {
        $this->platform('GET', '/hotels')->assertOk();
        $this->platform('GET', '/hotels', headers: ['X-Prime-Signature' => str_repeat('0', 64)])->assertUnauthorized();
        $this->platform('GET', '/hotels', headers: ['X-Prime-Timestamp' => (string) (time() - 400)])->assertUnauthorized();
        $this->getJson('/api/v1/platform/hotels')->assertUnauthorized();
        config(['pms.prime_booking.secret' => 'short']);
        $this->getJson('/api/v1/platform/hotels')->assertStatus(503);
    }

    public function test_use_of_the_system_is_counted_for_each_hotel_apart(): void
    {
        $this->linkedHotel();
        $other = $this->openHotel();
        $usage = fn (Hotel $hotel) => $this->platform('GET', "/hotels/{$hotel->code}")->assertOk()->json('data.usage');
        $this->assertNull($usage($this->hotel)['last_seen_at']);

        $before = $usage($this->hotel);
        $owner = $this->owner($this->hotel);
        $this->staff($this->hotel, 'RECEPTIONIST')->update(['is_active' => false]);
        $this->book($owner, $this->type);
        $now = $usage($this->hotel);
        $this->assertSame([2, 1, 1], [$now['users'], $now['users_active'], $now['bookings_this_month']]);
        $this->assertNotNull($now['last_seen_at']);
        $this->assertGreaterThan($before['records'], $now['records']);

        $this->assertSame([1, 0, null], [$usage($other)['users'], $usage($other)['bookings_this_month'], $usage($other)['last_seen_at']]);
        $this->assertCount(2, array_filter(array_column($this->platform('GET', '/hotels')->json('data'), 'usage')));
    }

    public function test_a_support_visit_does_not_count_as_use_by_the_hotel(): void
    {
        $hotel = $this->openHotel();
        $this->actingAs($this->owner($hotel))->withSession(['support_actor' => 'Support'])->get(route('dashboard'))->assertOk();
        $this->assertNull($this->owner($hotel)->last_seen_at);
    }

    public function test_open_a_hotel_and_let_the_owner_in(): void
    {
        $body = ['code' => 'SEA-1', 'name' => 'Sea View', 'star_rating' => 2, 'subscription_plan' => 'Small', 'subscription_status' => 'ACTIVE', 'monthly_fee' => 1500,
            'owner' => ['name' => 'Karim', 'email' => 'karim@sea.test']];
        $id = ['X-Prime-Request-Id' => 'open-sea-view-0001'];
        $first = $this->platform('POST', '/hotels', $body, $id)->assertCreated();
        // The network dropped and Prime Booking asks again: same answer, no second hotel.
        $again = $this->platform('POST', '/hotels', $body, $id)->assertCreated();
        $this->assertSame($first->json('password_link'), $again->json('password_link'));
        $this->assertSame(1, Hotel::count());
        $this->platform('POST', '/hotels', [...$body, 'name' => 'Other'], $id)->assertConflict();
        $this->platform('POST', '/hotels', [...$body, 'code' => 'SEA-2'])->assertUnprocessable()->assertJsonValidationErrors('owner.email');

        $this->assertSame(['core', 'housekeeping'], $first->json('data.modules'));
        $this->get($first->json('password_link'))->assertOk();

        $this->platform('PATCH', '/hotels/SEA-1', ['subscription_status' => 'SUSPENDED'])->assertOk()->assertJsonPath('data.can_work', false);
        $this->platform('PATCH', '/hotels/SEA-1', ['subscription_status' => 'ACTIVE', 'modules' => ['core', 'hrms']])->assertOk()->assertJsonPath('data.can_work', true);
        $this->platform('POST', '/hotels/SEA-1/archive')->assertOk();
        $this->actingAs(User::sole())->get('/')->assertRedirect('/login');
        $this->platform('POST', '/hotels/SEA-1/restore')->assertOk();
    }

    public function test_support_login_works_once_and_is_logged(): void
    {
        $hotel = $this->openHotel();
        $url = $this->platform('POST', "/hotels/{$hotel->code}/support-login", ['actor' => 'Admin Rina', 'reason' => 'Setup'])->assertOk()->json('url');
        \Auth::forgetGuards();
        $this->get($url)->assertOk();
        $this->assertGuest();
        $this->post($url)->assertRedirect('/');
        $this->assertAuthenticatedAs($this->owner($hotel));
        $this->get('/')->assertSee('Admin Rina');
        $this->post('/logout');
        $this->post($url)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['hotel_id' => $hotel->id, 'action' => 'SUPPORT_LOGIN']);
    }

    public function test_holds_and_bookings_cannot_oversell(): void
    {
        $this->linkedHotel(2);
        $code = $this->hotel->code;
        $hold = ['token' => 'h1', 'room_id' => 501, 'check_in' => today()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(), 'units' => 2];
        $this->platform('POST', "/hotels/{$code}/holds", $hold)->assertCreated();
        $this->platform('POST', "/hotels/{$code}/holds", $hold)->assertCreated();
        $this->platform('POST', "/hotels/{$code}/holds", [...$hold, 'token' => 'h2', 'units' => 1])->assertConflict()->assertJsonPath('reason', 'sold_out');
        // Without any room the type is not set up yet, which is not the same as full.
        $empty = RoomType::withoutGlobalScopes()->where('prime_booking_room_id', 501)->firstOrFail()->replicate(['slug', 'uuid']);
        $empty->forceFill(['prime_booking_room_id' => 599, 'code' => 'EMPTY', 'name' => 'Empty type'])->save();
        $this->platform('POST', "/hotels/{$code}/holds", [...$hold, 'token' => 'h3', 'room_id' => 599, 'units' => 1])->assertConflict()->assertJsonPath('reason', 'not_set_up');
        // Reception sees the hold too.
        $this->actingAs($this->owner($this->hotel))->post(route('reservations.store'), $this->bookingForm($this->type))->assertSessionHasErrors();

        $this->platform('PUT', "/hotels/{$code}/bookings/PB-1", $this->booking(['units' => 2, 'hold_token' => 'h1', 'total' => 5000.01, 'paid' => 5000.01]))->assertOk()->assertJsonCount(2, 'reservations')->assertJsonPath('reservations.0.overbooked', false);
        $this->assertSame(0, RoomHold::count());
        $this->assertEquals(5000.01, round(Reservation::sum('total_amount'), 2));
        // Already sold and paid at Prime Booking: kept, but flagged for the hotel.
        $this->platform('PUT', "/hotels/{$code}/bookings/PB-2", $this->booking())->assertOk()->assertJsonPath('reservations.0.overbooked', true);
        $this->platform('DELETE', "/hotels/{$code}/holds/h9")->assertOk();
    }

    public function test_booking_versions_change_cancel_and_refund(): void
    {
        $this->linkedHotel(3);
        $url = "/hotels/{$this->hotel->code}/bookings/PB-9";
        $this->platform('PUT', $url, $this->booking())->assertOk();
        $this->platform('PUT', $url, $this->booking())->assertJsonPath('result', 'already_applied');
        $this->platform('PUT', $url, $this->booking(['version' => 3, 'units' => 2, 'check_out' => today()->addDays(3)->toDateString(), 'total' => 7000, 'paid' => 3000]))->assertJsonPath('result', 'applied');
        $this->platform('PUT', $url, $this->booking(['version' => 2, 'status' => 'cancelled']))->assertJsonPath('result', 'already_applied');
        $this->assertEquals([7000, 3000], [Reservation::sum('total_amount'), Reservation::sum('paid_amount')]);

        $first = Reservation::orderBy('id')->first();
        $this->actingAs($this->owner($this->hotel))->post(route('reservations.cancel', $first), ['reason' => 'x'])->assertSessionHasErrors();

        $this->platform('PUT', $url, $this->booking(['version' => 4, 'units' => 2, 'status' => 'cancelled', 'total' => 7000, 'paid' => 500, 'fee' => 500]))->assertOk();
        $this->assertSame(2, Reservation::where('status', 'CANCELLED')->count());
        $this->assertEquals([500, 500, 0], [Reservation::sum('total_amount'), Reservation::sum('paid_amount'), Reservation::sum('balance_amount')]);
    }

    public function test_free_rooms_are_sent_without_prime_bookings_own_sales(): void
    {
        config(['pms.prime_booking.url' => 'https://pb.test', 'pms.prime_booking.secret' => self::SECRET]);
        Http::fake(['pb.test/*' => Http::response(['success' => true])]);
        $this->linkedHotel(3);
        $this->platform('PUT', "/hotels/{$this->hotel->code}/bookings/PB-5", $this->booking())->assertOk();
        $this->book($this->owner($this->hotel), $this->type);
        PushAvailability::dispatchSync($this->hotel->id);

        Http::assertSent(function ($request) {
            $nights = $request['room_types'][0]['nights'] ?? [];

            return str_ends_with($request->url(), '/api/v1/pms/availability') && $request->hasHeader('X-Prime-Signature')
                && ($nights[today()->toDateString()] ?? null) === 2 && $nights[today()->addDays(2)->toDateString()] === 3;
        });
        $this->assertTrue(SyncEvent::where('status', 'SUCCESS')->exists());
        $guest = Reservation::whereNotNull('ota_reference')->sole();
        $this->post(route('reservations.checkin', $guest))->assertSessionHasNoErrors();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/booking-status') && $r['status'] === 'checked_in' && $r['reference'] === 'PB-5');
    }

    public function test_room_types_follow_prime_booking(): void
    {
        $this->linkedHotel();
        $url = "/hotels/{$this->hotel->code}/room-types";
        $this->platform('PUT', $url, ['rooms' => [['room_id' => 501, 'name' => 'Renamed', 'base_price' => 9], ['room_id' => 502, 'name' => 'New', 'base_price' => 800]]])->assertOk();
        $this->assertEquals(['Renamed', 1000], [$this->type->refresh()->name, $this->type->base_price]);
        $this->platform('PUT', $url, ['rooms' => []])->assertOk();
        $this->assertSame([2, 0], [RoomType::count(), RoomType::whereNotNull('prime_booking_room_id')->count()]);
    }
}
