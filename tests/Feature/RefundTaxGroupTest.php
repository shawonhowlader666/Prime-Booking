<?php

namespace Tests\Feature;

use App\Models\FolioItem;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\FinancialLedgerService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

class RefundTaxGroupTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    private function giveBack(Reservation $r, float $amount, ?string $key = null)
    {
        return $this->post(route('reservations.refund', $r), ['amount' => $amount, 'payment_method' => 'CASH', 'idempotency_key' => $key ?? (string) Str::uuid()]);
    }

    public function test_an_advance_can_be_given_back_once_after_cancelling(): void
    {
        $hotel = $this->openHotel();
        [$type] = $this->rooms($hotel, 1, 1000);
        $owner = $this->owner($hotel);
        $r = $this->book($owner, $type, ['paid_amount' => 1500]);

        $this->giveBack($r, 100)->assertSessionHasErrors(); // the guest still owes money
        $this->post(route('reservations.cancel', $r), ['reason' => 'Ill', 'fee' => 500])->assertSessionHasNoErrors();
        $this->assertEquals(-1000, $r->refresh()->balance_amount);
        $this->get(route('reservations.show', $r))->assertOk()->assertSee('id="refund"', false);

        $this->giveBack($r, 1000.01)->assertSessionHasErrors();
        $this->actingAs($this->staff($hotel, 'RECEPTIONIST'));
        $this->giveBack($r, 1000)->assertForbidden();

        $this->actingAs($owner);
        $key = (string) Str::uuid();
        $this->giveBack($r, 1000, $key)->assertSessionHasNoErrors();
        $this->giveBack($r, 1000, $key)->assertSessionHasNoErrors();
        $this->assertSame(1, Payment::where('amount', '<', 0)->count());
        $this->assertEquals([500, 0], [$r->refresh()->paid_amount, $r->balance_amount]);
        $this->assertSame('SETTLED', $r->folio->status);
        $this->get(route('folio.invoice', $r->folio))->assertOk()->assertSee('Refund');

        $sheet = app(FinancialLedgerService::class)->collectedOn($hotel->id, CarbonImmutable::today());
        $this->assertEquals(500, $sheet[$owner->name]['CASH']);
        $this->get(route('transactions'))->assertOk()->assertSee('Collected in one day');
    }

    public function test_another_hotel_cannot_refund(): void
    {
        [$a, $b] = [$this->openHotel(), $this->openHotel()];
        [$type] = $this->rooms($a);
        $r = $this->book($this->owner($a), $type, ['paid_amount' => 100]);
        $this->actingAs($this->owner($b));
        $this->giveBack($r, 50)->assertNotFound();
    }

    public function test_paying_a_due_after_check_out_closes_the_bill(): void
    {
        $hotel = $this->openHotel();
        [$type] = $this->rooms($hotel, 1, 1000);
        $r = $this->book($this->owner($hotel), $type, ['check_in_now' => 1]);
        $this->post(route('reservations.checkout', $r), ['allow_due' => 1])->assertSessionHasNoErrors();
        $this->assertSame('OPEN', $r->refresh()->folio->status);
        $this->post(route('reservations.pay', $r), ['amount' => 2000, 'payment_method' => 'CASH', 'idempotency_key' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $this->assertSame('SETTLED', $r->folio->refresh()->status);
    }

    public function test_the_bill_shows_vat_and_service_charge_without_changing_the_total(): void
    {
        $hotel = $this->openHotel(['tax_percentage' => 15, 'service_charge_percentage' => 10]);
        [$type] = $this->rooms($hotel, 2, 1000);
        $r = $this->book($this->owner($hotel), $type);
        $this->assertEquals(2500, $r->total_amount);
        $this->assertEquals(['service' => 200, 'tax' => 300], $r->folio->taxTotals());
        $this->get(route('folio.invoice', $r->folio))->assertOk()->assertSee('The total includes');

        $this->post(route('reservations.cancel', $r), ['reason' => 'x', 'fee' => 1250])->assertSessionHasNoErrors();
        $this->assertEquals(['service' => 100, 'tax' => 150], $r->folio->refresh()->taxTotals());

        $all = $this->book($this->owner($hotel), $type);
        $this->post(route('reservations.cancel', $all), ['reason' => 'x'])->assertSessionHasNoErrors();
        $this->assertEquals(['service' => 0, 'tax' => 0], $all->folio->refresh()->taxTotals());
    }

    public function test_a_group_is_booked_whole_or_not_at_all(): void
    {
        $hotel = $this->openHotel();
        [$type] = $this->rooms($hotel, 3, 1000);
        $this->actingAs($this->owner($hotel));

        $this->post(route('reservations.store'), $this->bookingForm($type, ['rooms_count' => 4]))->assertSessionHasErrors();
        $this->assertSame(0, Reservation::count());

        $form = $this->bookingForm($type, ['rooms_count' => 3, 'total_amount' => 5000, 'paid_amount' => 1000, 'check_in_now' => 1]);
        $this->post(route('reservations.store'), $form)->assertSessionHasNoErrors();
        $this->post(route('reservations.store'), $form)->assertSessionHasNoErrors();
        $all = Reservation::all();
        $this->assertCount(3, $all);
        $this->assertSame([1, 1, 3], [$all->unique('group_code')->count(), $all->unique('guest_id')->count(), $all->unique('room_id')->count()]);
        $this->assertSame([5000.0, 1000.0], [round($all->sum('total_amount'), 2), round($all->sum('paid_amount'), 2)]);
        $this->assertSame(5000.0, round((float) FolioItem::sum('total_amount'), 2));
        $this->get(route('reservations.show', $all->first()))->assertOk()->assertSee($all->last()->reservation_code);
        $this->getJson(route('reservations.quote', ['room_type_id' => $type->id, 'check_in_date' => today()->addDays(5)->toDateString(), 'check_out_date' => today()->addDays(6)->toDateString(), 'rooms_count' => 2]))->assertJsonPath('grand_total', 2000);
    }

    public function test_backup_is_complete_or_reported_as_failed(): void
    {
        $folder = storage_path('framework/testing/backup-'.Str::random(6));
        config(['pms.backup_path' => $folder]);
        if (DB::getDriverName() === 'sqlite') {
            $this->artisan('pms:backup')->assertFailed();

            return;
        }
        try {
            $this->artisan('pms:backup')->assertSuccessful();
            $files = File::files($folder);
            $this->assertCount(1, $files);
            $sql = implode('', gzfile($files[0]->getPathname()));
            $this->assertStringContainsString('CREATE TABLE `reservations`', $sql);
            $this->assertStringEndsWith("-- End of backup\n", $sql);
        } finally {
            File::deleteDirectory($folder);
        }
    }
}
