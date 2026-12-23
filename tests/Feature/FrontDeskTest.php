<?php

namespace Tests\Feature;

use App\Models\FolioItem;
use App\Models\HousekeepingTask;
use App\Models\Payment;
use App\Models\Promocode;
use App\Models\RatePlan;
use App\Models\Reservation;
use App\Services\NightAuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

class FrontDeskTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    public function test_a_whole_stay_from_walk_in_to_clean_room(): void
    {
        $hotel = $this->openHotel(['tax_percentage' => 15, 'service_charge_percentage' => 10]);
        [$type, [$room]] = $this->rooms($hotel, 1, 1999.99);
        $desk = $this->staff($hotel, 'RECEPTIONIST');

        $booking = $this->book($desk, $type, ['room_id' => $room->id, 'check_in_now' => 1, 'paid_amount' => 1000, 'payment_method' => 'BKASH', 'payment_reference' => 'TX1']);
        $this->assertSame('CHECKED_IN', $booking->status);
        $this->assertSame('OCCUPIED', $room->refresh()->status);
        $quote = $this->actingAs($desk)->getJson(route('reservations.quote', ['room_type_id' => $type->id,
            'check_in_date' => today()->addDays(9)->toDateString(), 'check_out_date' => today()->addDays(11)->toDateString()]))->assertOk()->json();
        $this->assertEquals($quote['grand_total'], $booking->total_amount);

        $this->post(route('reservations.charge', $booking), ['item_type' => 'FOOD_BEVERAGE', 'description' => 'Dinner', 'unit_price' => 350.50, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->post(route('reservations.charge', $booking), ['item_type' => 'DISCOUNT', 'description' => 'Regular guest', 'unit_price' => 101, 'quantity' => 1])->assertSessionHasNoErrors();
        $due = round($quote['grand_total'] + 701 - 101 - 1000, 2);
        $this->assertEquals($due, $booking->refresh()->balance_amount);

        $this->post(route('reservations.checkout', $booking))->assertSessionHasErrors();
        // A receptionist cannot let the guest go with a due by adding the field by hand.
        $this->post(route('reservations.checkout', $booking), ['allow_due' => 1])->assertSessionHasErrors();
        $this->assertSame('CHECKED_IN', $booking->refresh()->status);

        $pay = ['payment_method' => 'CASH', 'amount' => $due, 'idempotency_key' => (string) Str::uuid()];
        $this->post(route('reservations.pay', $booking), $pay)->assertSessionHasNoErrors();
        $this->post(route('reservations.pay', $booking), $pay); // double click
        $this->assertSame(2, Payment::count());

        $this->post(route('reservations.checkout', $booking))->assertSessionHasNoErrors();
        $this->assertSame('CHECKED_OUT', $booking->refresh()->status);
        $this->assertSame('SETTLED', $booking->folio->status);
        $this->assertSame('DIRTY', $room->refresh()->status);
        $this->get(route('folio.invoice', $booking->folio->id))->assertOk()->assertSee('Dinner');

        $task = HousekeepingTask::sole();
        $this->actingAs($this->staff($hotel, 'HOUSEKEEPER'))->post(route('housekeeping.complete', $task->id))->assertSessionHasNoErrors();
        $this->assertSame('AVAILABLE', $room->refresh()->status);
    }

    public function test_a_guest_with_an_email_hears_about_the_booking_and_the_final_bill(): void
    {
        $hotel = $this->openHotel(['tax_percentage' => 0, 'service_charge_percentage' => 0]);
        [$type, [$room]] = $this->rooms($hotel, 1, 1000);
        $desk = $this->staff($hotel, 'RECEPTIONIST');
        $sent = fn () => app('mailer')->getSymfonyTransport()->messages()
            ->map(fn ($m) => [$m->getOriginalMessage()->getSubject(), $m->getOriginalMessage()->getTextBody()])->all();

        $booking = $this->book($desk, $type, ['room_id' => $room->id, 'guest_email' => 'guest@example.com', 'check_in_date' => today()->toDateString(), 'check_out_date' => today()->addDay()->toDateString()]);
        $this->assertSame(['Booking confirmed - '.$hotel->name], array_column($sent(), 0));

        $this->post(route('reservations.checkin', $booking))->assertSessionHasNoErrors();
        $this->post(route('reservations.charge', $booking), ['item_type' => 'FOOD_BEVERAGE', 'description' => 'Dinner', 'unit_price' => 250, 'quantity' => 1])->assertSessionHasNoErrors();
        $this->post(route('reservations.pay', $booking), ['payment_method' => 'CASH', 'amount' => 1250, 'idempotency_key' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $this->post(route('reservations.checkout', $booking))->assertSessionHasNoErrors();
        $this->assertCount(2, $sent());
        $this->assertStringContainsString('Total: ৳1,250.00', $sent()[1][1]);
        $this->assertStringContainsString('Paid: ৳1,250.00', $sent()[1][1]);
    }

    public function test_a_room_or_type_is_never_sold_twice(): void
    {
        $hotel = $this->openHotel();
        [$type, [$first, $second]] = $this->rooms($hotel, 2);
        $owner = $this->owner($hotel);
        $this->book($owner, $type, ['room_id' => $first->id]);
        $this->post(route('reservations.store'), $this->bookingForm($type, ['room_id' => $first->id]))->assertSessionHasErrors();
        $this->book($owner, $type); // no room chosen: the second one is now promised
        $this->post(route('reservations.store'), $this->bookingForm($type, ['room_id' => $second->id]))->assertSessionHasErrors();
        $this->assertSame(2, Reservation::count());

        // The day of departure is free for the next guest.
        $this->book($owner, $type, ['room_id' => $first->id, 'check_in_date' => today()->addDays(2)->toDateString(), 'check_out_date' => today()->addDays(3)->toDateString()]);
    }

    public function test_the_same_form_sent_twice_makes_one_booking(): void
    {
        $hotel = $this->openHotel();
        [$type] = $this->rooms($hotel, 5);
        $form = $this->bookingForm($type);
        $this->actingAs($this->owner($hotel));
        $this->post(route('reservations.store'), $form)->assertRedirect();
        $this->post(route('reservations.store'), $form)->assertRedirect();
        $this->assertSame(1, Reservation::count());
    }

    public function test_change_move_cancel_and_no_show(): void
    {
        $hotel = $this->openHotel();
        [$type, [$a, $b]] = $this->rooms($hotel, 2, 1000);
        [$suite, [$c]] = $this->rooms($hotel, 1, 3000);
        $owner = $this->owner($hotel);
        $stay = $this->book($owner, $type, ['room_id' => $a->id, 'check_in_now' => 1]);

        $longer = ['check_in_date' => $stay->check_in_date->toDateString(), 'check_out_date' => today()->addDays(3)->toDateString(), 'room_type_id' => $type->id, 'adults' => 2];
        $this->put(route('reservations.update', $stay), $longer)->assertSessionHasNoErrors();
        $this->assertEquals(3000, $stay->refresh()->total_amount);

        $this->post(route('reservations.room', $stay), ['room_id' => $c->id])->assertSessionHasNoErrors();
        $this->assertSame(['DIRTY', 'OCCUPIED'], [$a->refresh()->status, $c->refresh()->status]);
        $this->assertEquals(3000, $stay->refresh()->total_amount);

        $other = $this->book($owner, $type, ['room_id' => $b->id, 'paid_amount' => 500]);
        $this->post(route('reservations.cancel', $other), ['reason' => 'Plan changed', 'fee' => 500])->assertSessionHasNoErrors();
        $this->assertSame(['CANCELLED', 'SETTLED'], [$other->refresh()->status, $other->folio->status]);
        $this->assertEquals([500, 0], [$other->total_amount, $other->balance_amount]);

        $late = $this->book($owner, $type, ['room_id' => $b->id]);
        $this->post(route('reservations.noshow', $late))->assertSessionHasNoErrors();
        $this->assertSame(['NO_SHOW', 'VOID'], [$late->refresh()->status, $late->folio->status]);
        $this->post(route('reservations.checkin', $late))->assertSessionHasErrors();
    }

    public function test_season_price_and_offer_code(): void
    {
        $hotel = $this->openHotel();
        [$type] = $this->rooms($hotel, 1, 1000);
        RatePlan::create(['hotel_id' => $hotel->id, 'room_type_id' => $type->id, 'title' => 'Eid', 'start_date' => today()->addDay(), 'end_date' => today()->addDay(), 'price_per_night' => 2500, 'is_active' => true]);
        Promocode::create(['hotel_id' => $hotel->id, 'code' => 'SAVE10', 'discount_type' => 'PERCENT', 'discount_value' => 10, 'status' => 'ACTIVE', 'is_active' => true]);
        $booking = $this->book($this->owner($hotel), $type, ['promo_code' => 'SAVE10']);
        $this->assertEquals([3150, 350], [$booking->total_amount, $booking->discount_amount]);
        $this->assertSame(2, FolioItem::where('item_type', 'ROOM_CHARGE')->count());
        $this->post(route('reservations.store'), $this->bookingForm($type, ['promo_code' => 'NOPE']))->assertSessionHasErrors();
    }

    public function test_night_audit_charges_an_overstay_once(): void
    {
        $hotel = $this->openHotel(['tax_percentage' => 10]);
        [$type] = $this->rooms($hotel, 1, 1000);
        $stay = $this->book($this->owner($hotel), $type, ['check_in_now' => 1]);
        $this->assertEquals(2200, $stay->total_amount);
        foreach ([0, 1, 1] as $day) {
            app(NightAuditService::class)->runAudit($hotel, today()->addDays($day)->toDateString());
        }
        $this->assertEquals(2200, $stay->refresh()->total_amount);
    }

    public function test_guest_id_number_is_encrypted(): void
    {
        $hotel = $this->openHotel();
        [$type] = $this->rooms($hotel);
        $booking = $this->book($this->owner($hotel), $type, ['guest_id_type' => 'NID', 'guest_id_number' => '19901234567890']);
        $this->assertStringNotContainsString('19901234567890', (string) $booking->guest->getRawOriginal('id_number_encrypted'));
        $this->assertDatabaseMissing('audit_logs', ['new_values' => '19901234567890']);
        $this->assertSame('19901234567890', $booking->guest->id_number_encrypted);
    }
}
