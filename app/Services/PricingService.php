<?php

namespace App\Services;

use App\Exceptions\ActionNotAllowed;
use App\Models\Hotel;
use App\Models\Promocode;
use App\Models\RatePlan;
use App\Models\RoomType;
use Carbon\CarbonImmutable;

/** Walk-in prices: season rate or base price for each night, plus service charge and VAT. */
class PricingService
{
    public function calculateStayPrice(Hotel $hotel, RoomType $roomType, string $checkInDate, string $checkOutDate, int $roomsCount = 1): array
    {
        $checkIn = CarbonImmutable::parse($checkInDate)->startOfDay();
        $checkOut = CarbonImmutable::parse($checkOutDate)->startOfDay();
        // The newest season price wins when two overlap.
        $plans = RatePlan::where('hotel_id', $hotel->id)->where('room_type_id', $roomType->id)->where('is_active', true)
            ->where('start_date', '<', $checkOut->toDateString())->where('end_date', '>=', $checkIn->toDateString())
            ->latest('id')->get();

        $nights = [];
        $subtotal = 0.0;
        for ($day = $checkIn; $day->lt($checkOut); $day = $day->addDay()) {
            $date = $day->toDateString();
            $plan = $plans->first(fn (RatePlan $p) => $p->start_date->toDateString() <= $date && $p->end_date->toDateString() >= $date);
            $rate = (float) ($plan?->price_per_night ?? $roomType->base_price);
            $nights[] = [
                'date' => $date,
                'rate_plan' => $plan?->title,
                'price_per_room' => $rate,
                'rooms_count' => $roomsCount,
                'total' => $rate * $roomsCount,
            ];
            $subtotal += $rate * $roomsCount;
        }

        $serviceCharge = round($subtotal * (float) $hotel->service_charge_percentage / 100, 2);
        $tax = round($subtotal * (float) $hotel->tax_percentage / 100, 2);

        return [
            'hotel_id' => $hotel->id,
            'room_type_id' => $roomType->id,
            'room_type_name' => $roomType->name,
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkOut->toDateString(),
            'nights' => count($nights),
            'rooms_count' => $roomsCount,
            'daily_breakdown' => $nights,
            'subtotal' => round($subtotal, 2),
            'service_charge_percentage' => (float) $hotel->service_charge_percentage,
            'service_charge_amount' => $serviceCharge,
            'tax_percentage' => (float) $hotel->tax_percentage,
            'tax_amount' => $tax,
            'grand_total' => round($subtotal + $serviceCharge + $tax, 2),
        ];
    }

    /**
     * How much of a price that already includes them is service charge and VAT.
     * Both are a percentage of the room rent, the same as in calculateStayPrice().
     *
     * @return array{service: float, tax: float}
     */
    public static function taxInside(Hotel $hotel, float $price): array
    {
        [$service, $tax] = [(float) $hotel->service_charge_percentage, (float) $hotel->tax_percentage];
        $rent = $price * 100 / (100 + $service + $tax);

        return ['service' => round($rent * $service / 100, 2), 'tax' => round($rent * $tax / 100, 2)];
    }

    /** Amount a promo code takes off the price. Refuses a code that is not valid for this stay. */
    public function promoDiscount(int $hotelId, string $code, int $roomTypeId, float $price): float
    {
        $today = CarbonImmutable::today()->toDateString();
        $promo = Promocode::where('hotel_id', $hotelId)->where('code', $code)->where('is_active', true)->where('status', 'ACTIVE')
            ->where(fn ($q) => $q->whereNull('room_type_id')->orWhere('room_type_id', $roomTypeId))
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $today))
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $today))
            ->first() ?? throw new ActionNotAllowed(__('The offer code :code is not valid for this booking.', ['code' => $code]));

        $discount = $promo->discount_type === 'PERCENT' ? $price * (float) $promo->discount_value / 100 : (float) $promo->discount_value;

        return round(min($price, $discount), 2);
    }
}
