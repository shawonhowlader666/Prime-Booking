<?php

namespace App\Services;

use App\Models\FolioItem;
use App\Models\Hotel;
use App\Models\Reservation;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Closes a business day: makes sure every guest who slept in the hotel has a room charge for
 * that night, and lists what the front desk must follow up. Safe to run again for the same day.
 */
class NightAuditService
{
    public function __construct(
        private readonly FolioBillingService $billing,
        private readonly TenantContext $tenant,
    ) {}

    public function runAudit(Hotel $hotel, ?string $businessDate = null): array
    {
        $date = ($businessDate ? CarbonImmutable::parse($businessDate) : CarbonImmutable::yesterday())->toDateString();

        return $this->tenant->runFor($hotel, function () use ($hotel, $date) {
            $posted = ['room' => 0, 'tax' => 0.0, 'service' => 0.0];

            $inHouse = Reservation::where('status', 'CHECKED_IN')
                ->where('check_in_date', '<=', $date)
                ->where('check_out_date', '>', $date);
            $inHouseCount = (clone $inHouse)->count();

            (clone $inHouse)->with(['roomType', 'room'])->chunkById(200, function ($reservations) use ($hotel, $date, &$posted) {
                foreach ($reservations as $reservation) {
                    // One guest per transaction, so a problem with one bill does not undo the others.
                    $added = DB::transaction(fn () => $this->chargeNight($hotel, $reservation, $date));
                    $posted['room'] += $added['room'];
                    $posted['tax'] += $added['tax'];
                    $posted['service'] += $added['service'];
                }
            });

            $summary = [
                'audit_date' => $date,
                'in_house_count' => $inHouseCount,
                'room_charges_posted' => $posted['room'],
                'total_tax_posted' => round($posted['tax'], 2),
                'total_service_charge_posted' => round($posted['service'], 2),
                'overdue_reservations' => Reservation::where('status', 'CHECKED_IN')->where('check_out_date', '<=', $date)->count(),
                'missed_arrivals' => Reservation::where('status', 'CONFIRMED')->where('check_in_date', '<=', $date)->count(),
                'room_revenue' => round((float) FolioItem::where('item_type', 'ROOM_CHARGE')->where('service_date', $date)
                    ->whereHas('folio.reservation', fn ($q) => $q->whereIn('status', ['CHECKED_IN', 'CHECKED_OUT']))
                    ->sum('total_amount'), 2),
                'completed_at' => now()->toIso8601String(),
            ];

            AuditService::log($hotel->id, 'NIGHT_AUDIT_EXECUTED', $hotel, newValues: $summary);

            return $summary;
        });
    }

    /** @return array{room: int, tax: float, service: float} what was added for this night */
    private function chargeNight(Hotel $hotel, Reservation $reservation, string $date): array
    {
        $nothing = ['room' => 0, 'tax' => 0.0, 'service' => 0.0];
        $folio = $this->billing->openFolio($reservation);
        $roomCharges = $folio->items()->where('item_type', 'ROOM_CHARGE');

        // Already charged for this night, or an older booking whose whole stay is one line.
        if ($folio->status !== 'OPEN'
            || (clone $roomCharges)->where('service_date', $date)->exists()
            || (clone $roomCharges)->whereNull('service_date')->where('description', 'like', 'Room Tariff for %')->exists()) {
            return $nothing;
        }

        $rate = (float) $reservation->roomType->base_price;
        $service = round($rate * (float) $hotel->service_charge_percentage / 100, 2);
        $tax = round($rate * (float) $hotel->tax_percentage / 100, 2);
        $night = CarbonImmutable::parse($date)->format('d M Y');

        foreach ([
            ['ROOM_CHARGE', "Room {$reservation->room?->room_number}, night of {$night}", $rate],
            ['SERVICE_CHARGE', "Service charge {$hotel->service_charge_percentage}%, {$night}", $service],
            ['TAX', "VAT {$hotel->tax_percentage}%, {$night}", $tax],
        ] as [$type, $description, $amount]) {
            if ($amount > 0) {
                $this->billing->addItem($folio, [
                    'item_type' => $type,
                    'description' => $description,
                    'unit_price' => $amount,
                    'service_date' => $date,
                ]);
            }
        }

        return ['room' => 1, 'tax' => $tax, 'service' => $service];
    }
}
