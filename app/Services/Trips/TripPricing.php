<?php

declare(strict_types=1);

namespace App\Services\Trips;

use App\Models\TripPost;

/**
 * The price of seats and how it is split.
 *
 * The organizer's own discount lowers the sale. The platform's discount is paid out of the
 * platform's commission, so the organizer earns the same with or without it.
 *   total = organizer_amount + commission_amount   (always, to the paisa)
 */
class TripPricing
{
    /** The trip's own rate, else the organizer's, else the platform default. */
    public static function commissionRate(TripPost $trip): float
    {
        return (float) ($trip->commission_rate ?? $trip->organizer?->commission_rate ?? TripSettings::commission());
    }

    /**
     * @return array{seats:int, price_per_seat:float, list_total:float, discount_amount:float, platform_discount_amount:float,
     *               total_amount:float, commission_rate:float, commission_amount:float, organizer_amount:float}
     */
    public static function quote(TripPost $trip, int $seats = 1): array
    {
        $rate     = self::commissionRate($trip);
        $list     = round($trip->price_per_seat * $seats, 2);
        $discount = round($list * $trip->discount_percent / 100, 2);
        $sale     = round($list - $discount, 2);

        $organizer = round($sale - round($sale * $rate / 100, 2), 2);
        $platform  = min(round($sale * $trip->platform_discount_percent / 100, 2), round($sale - $organizer, 2));
        $total     = round($sale - $platform, 2);

        return [
            'seats'                    => $seats,
            'price_per_seat'           => $trip->price_per_seat,
            'list_total'               => $list,
            'discount_amount'          => $discount,
            'platform_discount_amount' => $platform,
            'total_amount'             => $total,
            'commission_rate'          => $rate,
            'commission_amount'        => round($total - $organizer, 2),
            'organizer_amount'         => $organizer,
        ];
    }
}
