<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\Property;
use App\Models\SiteSetting;

/**
 * The rules of "Pay at the hotel".
 *
 * A hotel offers it only when the site allows it and the hotel's own switch is on. The guest
 * pays a deposit online, which confirms the booking, and the rest at the hotel. An unpaid
 * deposit is an unpaid online booking: it expires and the room goes back on sale.
 */
final class HotelPayment
{
    public const DEFAULT_DEPOSIT_PERCENT = 20.0;

    public static function allowedOnSite(): bool
    {
        return (string) SiteSetting::get('allow_pay_at_hotel', '1') !== '0';
    }

    public static function offeredBy(?Property $property): bool
    {
        return $property !== null && (bool) $property->pay_at_hotel && self::allowedOnSite();
    }

    /** 0 means no deposit. The settings page does not accept less than 10. */
    public static function depositPercent(): float
    {
        $value = SiteSetting::get('pay_at_hotel_deposit_percent', (string) self::DEFAULT_DEPOSIT_PERCENT);

        return is_numeric($value) ? max(0.0, min(100.0, (float) $value)) : self::DEFAULT_DEPOSIT_PERCENT;
    }

    /** Whole taka, never less than the platform's commission and never more than the total. */
    public static function deposit(float $total, float $commission): float
    {
        $percent = self::depositPercent();
        if ($percent <= 0 || $total <= 0) {
            return 0.0;
        }

        return (float) min($total, ceil(round(max($total * $percent / 100, $commission), 2)));
    }
}
