<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PmsAvailability;
use App\Models\PmsBooking;
use App\Models\PmsHotel;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Services\Booking\BookingLifecycleService;
use App\Services\InventoryService;
use App\Services\Pms\RequestSigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as Sent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** A hotel that uses the PMS: its room numbers limit sales here, and every booking reaches it. */
class PmsConnectionTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-secret-test-secret-test-secret-1';

    private Property $property;
    private Room $room;
    private PmsHotel $hotel;
    private string $in;
    private string $out;

    /** What the fake PMS answers: method and last part of the path => [status, body]. */
    private array $answers = [];
    private bool $down = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->payAtHotelWithoutDeposit();
        Cache::flush();
        Mail::fake();
        config(['pms.url' => 'http://pms.test/base', 'pms.secret' => self::SECRET]);
        Http::preventStrayRequests();
        Http::fake(function (Sent $request) {
            if ($this->down) {
                return Http::failedConnection();
            }
            [$status, $body] = $this->answers[$this->kind($request)] ?? [200, ['success' => true]];

            return Http::response($body, $status);
        });

        $vendor = User::create(['name' => 'Vendor', 'email' => 'vendor@example.com', 'password' => 'Secret123!', 'role' => 'vendor', 'status' => 'active']);
        $this->property = Property::create([
            'vendor_id' => $vendor->id, 'name' => 'Desk Hotel', 'slug' => 'desk-hotel', 'type' => 'hotel', 'city' => 'Dhaka',
            'address' => 'Gulshan', 'price_per_night' => 5000, 'commission_rate' => 10, 'status' => 'active',
        ]);
        $this->room = Room::create([
            'property_id' => $this->property->id, 'name' => 'Deluxe', 'price_per_night' => 5000,
            'total_rooms' => 5, 'max_adults' => 2, 'max_children' => 0, 'max_guests' => 2, 'status' => 'active',
        ]);
        $this->hotel = PmsHotel::create([
            'code' => 'PB-TEST01', 'property_id' => $this->property->id, 'state' => 'open', 'name' => 'Desk Hotel',
            'owner_name' => 'Owner', 'owner_email' => 'owner@example.com', 'plan' => 'Basic', 'modules' => ['core'],
        ]);
        $this->in  = now()->addDays(20)->toDateString();
        $this->out = now()->addDays(22)->toDateString();
    }

    private function kind(Sent $request): string
    {
        $path = parse_url($request->url(), PHP_URL_PATH);

        return $request->method() . ' ' . match (true) {
            str_contains($path, '/holds')      => 'holds',
            str_contains($path, '/bookings/')  => 'bookings',
            str_contains($path, '/room-types') => 'room-types',
            default                            => basename($path),
        };
    }

    /** @return list<Sent> */
    private function sent(string $kind): array
    {
        return Http::recorded(fn (Sent $r) => $this->kind($r) === $kind)->map(fn ($pair) => $pair[0])->values()->all();
    }

    private function fromPms(string $path, array $body, ?string $secret = self::SECRET, ?int $time = null): TestResponse
    {
        $path = "/api/v1/pms/{$path}";
        $json = json_encode($body);
        $time = (string) ($time ?? time());
        $id   = (string) Str::uuid();

        return $this->call('POST', $path, [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_PRIME_TIMESTAMP' => $time, 'HTTP_X_PRIME_REQUEST_ID' => $id,
            'HTTP_X_PRIME_SIGNATURE' => RequestSigner::sign($secret, $time, $id, 'POST', $path, $json),
        ], $json);
    }

    private function numbers(int $free, int $version = 1000, int $total = 5): TestResponse
    {
        $nights = [];
        for ($day = 0; $day < 40; $day++) {
            $nights[now()->addDays($day)->toDateString()] = $free;
        }

        return $this->fromPms('availability', [
            'hotel_code' => 'PB-TEST01', 'generated_at' => $version,
            'room_types' => [['room_id' => $this->room->id, 'total' => $total, 'nights' => $nights]],
        ]);
    }

    private function free(): int
    {
        return app(InventoryService::class)->checkAvailability($this->room->id, $this->in, $this->out)['min_available'];
    }

    private function book(array $overrides = []): TestResponse
    {
        return $this->postJson(route('booking.store', $this->property->id), $overrides + [
            'guest_name' => 'Test Guest', 'guest_email' => 'guest@example.com', 'guest_phone' => '01711223344',
            'check_in' => $this->in, 'check_out' => $this->out, 'guests' => 2, 'rooms' => 1,
            'room_id' => $this->room->id, 'payment_method' => 'pay_at_hotel',
        ]);
    }

    private function row(): PmsBooking
    {
        return PmsBooking::firstOrFail();
    }

    public function test_messages_without_a_valid_recent_signature_are_refused(): void
    {
        $body = ['hotel_code' => 'PB-TEST01', 'generated_at' => 1, 'room_types' => []];

        $this->postJson('/api/v1/pms/availability', $body)->assertStatus(401);
        $this->fromPms('availability', $body, 'another-secret-another-secret-another')->assertStatus(401);
        $this->fromPms('availability', $body, time: time() - 301)->assertStatus(401);
        $this->fromPms('availability', $body)->assertOk();

        config(['pms.secret' => 'new-secret-new-secret-new-secret-new-1', 'pms.previous_secret' => self::SECRET]);
        $this->fromPms('availability', ['generated_at' => 2] + $body)->assertOk();

        config(['pms.secret' => null]);
        $this->fromPms('availability', $body)->assertStatus(503);
    }

    public function test_the_desk_limits_what_is_sold_here_and_old_news_is_ignored(): void
    {
        $this->assertSame(5, $this->free());

        $this->numbers(2, 2000)->assertOk()->assertJson(['result' => 'stored']);
        $this->assertSame(2, $this->free());
        $this->assertSame([$this->room->id => 2], app(InventoryService::class)->minFreeUnitsForRooms([$this->room], now()->addDays(20)->startOfDay(), now()->addDays(22)->startOfDay()));

        $this->numbers(4, 1999)->assertOk()->assertJson(['result' => 'older_than_known']);
        $this->assertSame(2, $this->free());

        // Bookings made here are not in the desk's number, so they are taken off once.
        $this->book()->assertOk();
        $this->assertSame(1, $this->free());

        // The desk can never raise the number above what is offered here.
        $this->numbers(50, 3000)->assertOk();
        $this->assertSame(4, $this->free());
    }

    public function test_a_room_type_without_rooms_in_the_pms_does_not_close_the_hotel_online(): void
    {
        $this->numbers(0, 1000, total: 0)->assertOk();
        $this->assertSame(5, $this->free());

        $this->numbers(0, 2000)->assertOk();
        $this->assertSame(0, $this->free());

        $this->numbers(0, 3000, total: 0)->assertOk();
        $this->assertSame(5, $this->free());
    }

    public function test_a_hotel_cannot_change_the_rooms_of_another_hotel_or_send_bad_numbers(): void
    {
        $other = Room::create(['property_id' => Property::create([
            'vendor_id' => $this->property->vendor_id, 'name' => 'Other', 'slug' => 'other', 'type' => 'hotel', 'city' => 'Dhaka', 'address' => 'x',
            'price_per_night' => 1, 'commission_rate' => 10, 'status' => 'active',
        ])->id, 'name' => 'Room', 'price_per_night' => 1, 'total_rooms' => 3, 'status' => 'active']);

        $this->fromPms('availability', ['hotel_code' => 'PB-TEST01', 'generated_at' => 1, 'room_types' => [
            ['room_id' => $other->id, 'total' => 1, 'nights' => [$this->in => 0]],
        ]])->assertOk();
        $this->assertSame(0, PmsAvailability::count());

        foreach ([[$this->in => -1], [$this->in => '1 OR 1'], ['tomorrow' => 1], [3]] as $nights) {
            $this->fromPms('availability', ['hotel_code' => 'PB-TEST01', 'generated_at' => 5, 'room_types' => [['room_id' => $this->room->id, 'nights' => $nights]]])->assertStatus(422);
        }
        $this->fromPms('availability', ['hotel_code' => 'NOBODY', 'generated_at' => 5, 'room_types' => []])->assertNotFound();
    }

    public function test_checkout_keeps_the_room_aside_at_the_desk_and_then_sends_the_booking(): void
    {
        $this->numbers(1);
        $this->book()->assertOk();

        [$hold] = $this->sent('POST holds');
        [$put]  = $this->sent('PUT bookings');
        $booking = Booking::firstOrFail();
        $this->assertSame(['room_id' => $this->room->id, 'check_in' => $this->in, 'check_out' => $this->out, 'units' => 1], collect($hold->data())->except('token')->all());
        $this->assertSame($hold['token'], $put['hold_token']);
        $this->assertStringEndsWith("/base/api/v1/platform/hotels/PB-TEST01/bookings/{$booking->booking_reference}", $put->url());
        $this->assertSame('confirmed', $put['status']);
        $this->assertEquals([(float) $booking->total_price, 0, 0], [$put['total'], $put['paid'], $put['fee']]);
        $this->assertSame('Test Guest', $put['guest']['name']);

        // Signed over the path the PMS sees, including the folder it is installed in.
        $this->assertTrue(RequestSigner::verify([self::SECRET], $put->header('X-Prime-Signature')[0], $put->header('X-Prime-Timestamp')[0],
            $put->header('X-Prime-Request-Id')[0], 'PUT', parse_url($put->url(), PHP_URL_PATH), $put->body()));

        $this->assertSame(['sent', $this->row()->version], [$this->row()->state, $this->row()->sent_version]);
    }

    public function test_a_room_the_desk_just_sold_cannot_be_booked(): void
    {
        $this->numbers(1);
        $this->answers['POST holds'] = [409, ['success' => false, 'reason' => 'sold_out', 'message' => 'Full']];

        $this->book()->assertStatus(422)->assertJsonFragment(['success' => false]);
        $this->assertSame(0, Booking::count());
        $this->assertSame(0, PmsBooking::count());
    }

    public function test_the_desk_is_asked_before_its_first_numbers_arrive(): void
    {
        $this->answers['POST holds'] = [409, ['success' => false, 'reason' => 'sold_out', 'message' => 'Full']];
        $this->book()->assertStatus(422);
        $this->assertSame(0, Booking::count());

        // A hotel that has not set up this room type yet keeps selling online.
        $this->answers['POST holds'] = [409, ['success' => false, 'reason' => 'not_set_up', 'message' => 'Full']];
        $this->book()->assertOk();
        $this->assertSame(1, Booking::count());
    }

    public function test_the_hold_is_given_back_when_the_booking_fails(): void
    {
        $this->numbers(3);
        Booking::creating(fn () => throw new \RuntimeException('Disk full'));

        try {
            $this->book()->assertStatus(422);
        } finally {
            Booking::flushEventListeners();
        }
        $this->assertStringEndsWith($this->sent('POST holds')[0]['token'], $this->sent('DELETE holds')[0]->url());
    }

    public function test_bookings_go_on_while_the_pms_is_down_and_arrive_later(): void
    {
        $this->numbers(2);
        $this->down = true;
        $this->book()->assertOk();
        $this->assertSame('due', $this->row()->state);
        $this->assertSame(1, $this->row()->attempts);
        $this->assertNotNull($this->row()->next_attempt_at);

        // The next guest does not wait for a server that is known to be down.
        $this->book(['guest_email' => 'second@example.com'])->assertOk();
        $this->assertCount(1, $this->sent('POST holds'));

        $this->down = false;
        $this->travel(5)->minutes();
        $this->artisan('pms:deliver')->assertSuccessful();
        $this->assertSame(2, PmsBooking::where('state', 'sent')->count());
    }

    public function test_an_unpaid_online_booking_waits_and_is_sent_once_paid(): void
    {
        $this->numbers(2);
        $this->book(['payment_method' => 'sslcommerz'])->assertOk();
        $this->assertSame('waiting', $this->row()->state);
        $this->assertSame([], $this->sent('PUT bookings'));

        $booking = Booking::firstOrFail();
        app(BookingLifecycleService::class)->confirmPayment($booking, 'sslcommerz', 'T1', (float) $booking->total_price);
        [$put] = $this->sent('PUT bookings');
        $this->assertSame('confirmed', $put['status']);
        $this->assertEquals((float) $booking->total_price, $put['paid']);
        $this->assertSame($this->sent('POST holds')[0]['token'], $put['hold_token']);
    }

    public function test_an_unpaid_booking_that_expires_frees_the_hold_at_the_desk(): void
    {
        $this->numbers(2);
        $this->book(['payment_method' => 'sslcommerz'])->assertOk();
        app(BookingLifecycleService::class)->failPayment(Booking::firstOrFail());

        [$put] = $this->sent('PUT bookings');
        $this->assertSame('cancelled', $put['status']);
        $this->assertNotNull($put['hold_token']);
    }

    public function test_cancellation_and_no_show_carry_the_money_that_was_kept(): void
    {
        $lifecycle = app(BookingLifecycleService::class);
        $make = function (array $data) use ($lifecycle) {
            $this->book(['payment_method' => 'sslcommerz'] + $data)->assertOk();
            $booking = Booking::latest('id')->firstOrFail();
            $lifecycle->confirmPayment($booking, 'sslcommerz', 'T' . $booking->id, (float) $booking->total_price);

            return $booking->refresh();
        };
        $last = fn () => collect($this->sent('PUT bookings'))->last();

        $lifecycle->cancel($make([]), 'Changed plans', refund: true);
        $this->assertEquals(['cancelled', 0, 0], [$last()['status'], $last()['paid'], $last()['fee']]);

        $kept = $make([]);
        $lifecycle->cancel($kept, 'Too late', refund: false);
        $this->assertEquals(['cancelled', $kept->total_price, $kept->total_price], [$last()['status'], $last()['paid'], $last()['fee']]);

        $absent = $make(['check_in' => site_today(), 'check_out' => site_today(1)]);
        $before = count($this->sent('PUT bookings'));
        $this->assertTrue($lifecycle->markNoShow($absent)['ok']);
        // One message: the hotel never sees the no-show as an ordinary cancellation first.
        $this->assertSame(['no_show'], collect($this->sent('PUT bookings'))->slice($before)->map(fn ($r) => $r['status'])->unique()->values()->all());
        $versions = collect($this->sent('PUT bookings'))->filter(fn ($r) => str_ends_with($r->url(), $absent->booking_reference))->map(fn ($r) => $r['version'])->all();
        $this->assertSame(array_values(array_unique($versions)), array_values($versions));
    }

    public function test_a_refused_booking_is_kept_for_the_admin_and_not_repeated(): void
    {
        $this->answers['PUT bookings'] = [422, ['success' => false, 'message' => 'The guest is already in the hotel.']];
        $this->book()->assertOk();
        $this->assertSame(['refused', 'The guest is already in the hotel.'], [$this->row()->state, $this->row()->last_error]);

        $this->travel(2)->hours();
        $this->artisan('pms:deliver')->assertSuccessful();
        $this->assertCount(1, $this->sent('PUT bookings'));
    }

    public function test_an_overbooked_answer_is_marked(): void
    {
        $this->answers['PUT bookings'] = [200, ['success' => true, 'result' => 'applied', 'reservations' => [['unit' => 1, 'overbooked' => true]]]];
        $this->book()->assertOk();
        $this->assertTrue($this->row()->overbooked);
    }

    public function test_hotels_without_the_pms_send_nothing(): void
    {
        $this->hotel->update(['state' => 'closed']);
        $this->book()->assertOk();
        $this->assertSame(0, PmsBooking::count());
        Http::assertNothingSent();
    }

    public function test_arrival_reported_by_the_desk_is_shown_here_and_can_be_repeated(): void
    {
        $this->book()->assertOk();
        $booking = Booking::firstOrFail();
        $report  = ['hotel_code' => 'PB-TEST01', 'reference' => $booking->booking_reference, 'unit' => 1, 'status' => 'checked_in', 'at' => '2026-12-24T14:00:00+06:00'];

        $this->fromPms('booking-status', $report)->assertOk();
        $this->fromPms('booking-status', $report)->assertOk();
        $this->assertSame('2026-12-24 08:00:00', $booking->refresh()->checked_in_at->utc()->toDateTimeString());
        $this->assertSame('checked_in', $this->row()->units[1]['status']);
        $this->assertSame('sent', $this->row()->state);

        $this->fromPms('booking-status', ['reference' => 'PRM-NOPE'] + $report)->assertNotFound();
        app(BookingLifecycleService::class)->cancel($booking, 'Left', false);
        $this->fromPms('booking-status', ['status' => 'checked_out'] + $report)->assertStatus(409);
    }

    public function test_a_group_is_a_no_show_only_when_nobody_came(): void
    {
        $this->book(['rooms' => 2, 'guests' => 4, 'check_in' => site_today(), 'check_out' => site_today(1)])->assertOk();
        $booking = Booking::firstOrFail();
        $report  = fn (int $unit) => $this->fromPms('booking-status', ['hotel_code' => 'PB-TEST01', 'reference' => $booking->booking_reference, 'unit' => $unit, 'status' => 'no_show', 'at' => now()->toIso8601String()]);

        $report(1)->assertOk();
        $this->assertSame('confirmed', $booking->refresh()->status);
        $report(2)->assertOk();
        $this->assertSame('cancelled', $booking->refresh()->status);
        $this->assertNotNull($booking->no_show_at);
        $report(2)->assertOk();
    }

    public function test_room_changes_are_sent_before_bookings_that_need_them(): void
    {
        $this->down = true;
        $suite = Room::create(['property_id' => $this->property->id, 'name' => 'Suite', 'price_per_night' => 9000, 'total_rooms' => 1, 'max_guests' => 2, 'max_adults' => 2, 'status' => 'active']);
        $this->assertTrue($this->hotel->refresh()->rooms_pending);
        $this->book(['room_id' => $suite->id])->assertOk();
        $this->assertSame([], $this->sent('PUT bookings'));

        $this->down = false;
        $this->travel(5)->minutes();
        $this->artisan('pms:deliver')->assertSuccessful();
        $rooms = collect($this->sent('PUT room-types'))->last();
        $this->assertSame(['Deluxe', 'Suite'], array_column($rooms['rooms'], 'name'));
        $this->assertFalse($this->hotel->refresh()->rooms_pending);
        $this->assertSame('sent', $this->row()->state);
    }
}
