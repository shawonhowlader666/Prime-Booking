<?php

namespace Tests\Concerns;

use App\Models\Hotel;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\PrimeBooking\HotelProvisioner;
use App\Services\PrimeBooking\RequestSigner;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/** Opens hotels and bookings the way the application does it, not with hand-made rows. */
trait OpensHotels
{
    protected const SECRET = 'test-secret-test-secret-test-secret-1234';

    private int $opened = 0;

    protected function openHotel(array $data = []): Hotel
    {
        $n = ++$this->opened;

        return app(HotelProvisioner::class)->create(array_replace_recursive([
            'code' => "HTL-{$n}", 'name' => "Hotel {$n}", 'star_rating' => 5, 'tax_percentage' => 0, 'service_charge_percentage' => 0,
            'subscription_plan' => 'Standard', 'subscription_status' => 'ACTIVE', 'monthly_fee' => 3000,
            'owner' => ['name' => "Owner {$n}", 'email' => "owner{$n}@example.test"],
        ], $data))['hotel']->refresh();
    }

    protected function owner(Hotel $hotel): User
    {
        return User::withoutGlobalScopes()->where('hotel_id', $hotel->id)->where('role', 'HOTEL_OWNER')->firstOrFail();
    }

    protected function staff(Hotel $hotel, string $role): User
    {
        return User::create(['hotel_id' => $hotel->id, 'name' => $role, 'email' => Str::random(8).'@example.test', 'role' => $role,
            'password' => 'secret-pass-1', 'is_active' => true]);
    }

    /** @return array{RoomType, list<Room>} */
    protected function rooms(Hotel $hotel, int $count = 2, float $price = 2000, array $type = []): array
    {
        $type = RoomType::create(['hotel_id' => $hotel->id, 'name' => 'Deluxe '.Str::random(4), 'code' => Str::random(8), 'base_price' => $price,
            'max_adults' => 2, 'max_children' => 1, 'is_active' => true, ...$type]);
        $start = Room::withoutGlobalScopes()->where('hotel_id', $hotel->id)->count() + 101;

        return [$type, array_map(fn (int $i) => Room::create(['hotel_id' => $hotel->id, 'room_type_id' => $type->id, 'room_number' => (string) ($start + $i),
            'floor' => '1', 'status' => 'AVAILABLE', 'cleanliness' => 'CLEAN', 'is_active' => true]), range(0, $count - 1))];
    }

    protected function bookingForm(RoomType $type, array $data = []): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(), 'room_type_id' => $type->id,
            'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDays(2)->toDateString(),
            'guest_first_name' => 'Rahim', 'guest_last_name' => 'Uddin', 'guest_phone' => '01711000000', 'adults' => 2, 'source' => 'DIRECT_WALKIN', ...$data,
        ];
    }

    /** Make a booking through the reception form. */
    protected function book(User $user, RoomType $type, array $data = []): Reservation
    {
        $this->actingAs($user)->post(route('reservations.store'), $this->bookingForm($type, $data))->assertSessionHasNoErrors()->assertRedirect();

        return Reservation::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    /** A request signed the way Prime Booking signs it. */
    protected function platform(string $method, string $path, array $body = [], array $headers = []): TestResponse
    {
        config(['pms.prime_booking.secret' => self::SECRET]);
        Auth::forgetGuards();
        $uri = '/api/v1/platform'.$path;
        $json = $body === [] ? '' : json_encode($body);
        [$time, $id] = [(string) ($headers['X-Prime-Timestamp'] ?? time()), $headers['X-Prime-Request-Id'] ?? (string) Str::uuid()];
        $signed = ['X-Prime-Timestamp' => $time, 'X-Prime-Request-Id' => $id,
            'X-Prime-Signature' => RequestSigner::sign(self::SECRET, $time, $id, $method, $uri, $json)];

        return $this->call($method, $uri, [], [], [], $this->transformHeadersToServerVars(
            ['Accept' => 'application/json', 'Content-Type' => 'application/json', ...$signed, ...$headers]), $json);
    }
}
