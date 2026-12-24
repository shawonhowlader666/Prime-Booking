<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Hotel;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

/** Odd web addresses, long lists and files for Excel. */
class LargeHotelTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    private Hotel $hotel;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hotel = $this->openHotel();
        $this->actingAs($this->owner($this->hotel));
    }

    private function bookings(int $count, string $firstName): void
    {
        [, [$room]] = $this->rooms($this->hotel, 1);
        $guest = (new Guest)->forceFill(['hotel_id' => $this->hotel->id, 'first_name' => $firstName, 'last_name' => 'Khan', 'phone' => '01700000000']);
        $guest->save();
        $code = $this->hotel->id.'-LONG';
        $rows = array_map(fn (int $i) => [
            'hotel_id' => $this->hotel->id, 'reservation_code' => "{$code}-{$i}", 'guest_id' => $guest->id, 'room_id' => $room->id, 'room_type_id' => $room->room_type_id,
            'check_in_date' => '2026-01-01', 'check_out_date' => '2026-01-02', 'status' => 'CHECKED_OUT', 'source' => 'DIRECT_WALKIN', 'total_amount' => 100, 'created_at' => now(), 'updated_at' => now(),
        ], range(1, $count));
        foreach (array_chunk($rows, 1000) as $part) {
            Reservation::withoutGlobalScopes()->insert($part);
        }
    }

    public function test_an_odd_web_address_opens_the_page_without_the_filter(): void
    {
        $odd = [
            ['search' => ['a' => ['b' => 'c']], 'from' => ['x'], 'category' => ['x'], 'page' => ['x']],
            ['from' => 'abc', 'to' => '2026-99-99', 'day' => '0000-00-00', 'month' => '2026-13', 'check_in_date' => "\xff", 'q' => "\xff", 'search' => "\xff"],
            ['page' => '999999'], ['page' => '99999999999999999999'], ['page' => '-1'],
        ];
        foreach (['dashboard', 'search', 'reservations', 'reservations.create', 'matrix', 'guests', 'transactions', 'reports.booking', 'housekeeping.cleaning', 'housekeeping.report', 'amenities', 'cabs.index', 'cabs.bookings', 'inventory.items', 'hrms.employees', 'admin.role.permission'] as $name) {
            foreach ($odd as $query) {
                $this->assertSame(200, $this->get(route($name, $query))->getStatusCode(), $name.' '.json_encode($query, JSON_INVALID_UTF8_SUBSTITUTE));
            }
        }
    }

    public function test_a_number_too_large_to_keep_is_refused_and_nothing_is_saved(): void
    {
        [$type] = $this->rooms($this->hotel, 1);
        $booking = $this->book($this->owner($this->hotel), $type);
        $before = $booking->only(['paid_amount', 'balance_amount']);
        $this->from(route('reservations.show', $booking))->post(route('reservations.pay', $booking), ['amount' => '99999999999999999999', 'payment_method' => 'CASH', 'idempotency_key' => (string) Str::uuid()])
            ->assertRedirect()->assertSessionHasErrors();
        $this->from(route('cabs.index'))->post(route('cabs.store'), ['car_name' => 'Car', 'car_number' => 'D-1', 'car_type' => 'SEDAN', 'fuel_type' => 'PETROL', 'seat_capacity' => 4, 'base_fare' => '99999999999999999999'])
            ->assertRedirect()->assertSessionHasErrors();
        $this->assertEquals($before, $booking->refresh()->only(['paid_amount', 'balance_amount']));
    }

    public function test_a_guest_is_found_by_the_whole_name_on_every_search(): void
    {
        [$type] = $this->rooms($this->hotel, 2);
        $owner = $this->owner($this->hotel);
        $booking = $this->book($owner, $type, ['guest_first_name' => 'Rahim', 'guest_last_name' => 'Uddin', 'guest_phone' => '01711000001']);
        $this->book($owner, $type, ['guest_first_name' => 'Rahim', 'guest_last_name' => 'Mia', 'guest_phone' => '01711000002']);
        $this->post(route('reservations.pay', $booking), ['amount' => 500, 'payment_method' => 'CASH', 'idempotency_key' => (string) Str::uuid()])->assertSessionHasNoErrors();

        foreach ([['reservations', 'search'], ['guests', 'search'], ['search', 'q'], ['transactions', 'search']] as [$page, $key]) {
            $this->get(route($page, [$key => 'rahim  uddin']))->assertOk()->assertSee('Rahim Uddin')->assertDontSee('Rahim Mia');
        }
    }

    public function test_a_page_number_past_the_end_still_shows_a_pager(): void
    {
        $this->bookings(45, 'Karim');
        $this->get(route('reservations', ['page' => 900000]))->assertOk()->assertSee('page=3', false);
    }

    public function test_the_booking_file_holds_every_booking_of_this_hotel_only(): void
    {
        $this->bookings(5100, 'করিম');
        $other = $this->hotel;
        $this->hotel = $this->openHotel();
        $this->bookings(1, 'Stranger');
        Reservation::withoutGlobalScopes()->where('hotel_id', $this->hotel->id)->update(['reservation_code' => 'OTHER-1']);
        $this->hotel = $other;

        $file = $this->get(route('reports.booking', ['export' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $file);
        $this->assertSame(5101, substr_count($file, "\n"));
        $this->assertStringContainsString('করিম Khan', $file);
        $this->assertStringNotContainsString('OTHER-1', $file);
    }

    public function test_a_name_that_looks_like_a_formula_stays_text_in_the_file(): void
    {
        $this->bookings(1, '=HYPERLINK("http://x.test")');
        $file = $this->get(route('reports.booking', ['export' => 'csv']))->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $file);
        $this->assertStringNotContainsString(',"=HYPERLINK', $file);
    }

    public function test_every_room_door_gets_its_own_code_also_after_a_new_room(): void
    {
        $page = fn () => substr_count($this->get(route('housekeeping.qrlist'))->assertOk()->getContent(), '<svg xmlns');
        $before = $page();
        $this->rooms($this->hotel, 1);
        $this->assertSame($before + 1, $page());
    }
}
