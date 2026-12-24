<?php

declare(strict_types=1);

namespace App\Services\Trips;

use App\Models\SiteSetting;

/** Trip Board rules the admin edits in Admin → Trip Board → Settings. */
class TripSettings
{
    public const DEFAULTS = [
        'trips_enabled'             => '1',
        'trips_commission'          => '10',
        'trips_require_approval'    => '1',
        'trips_order'               => 'newest',
        'trips_beam'                => 'all',
        'trips_allow_pay_organizer' => '1',
        'trips_hold_minutes'        => '20',
        'trips_free_cancel_hours'   => '24',
        'trips_max_due'             => '2000',
        'trips_min_payout'          => '500',
        'trips_boost_enabled'       => '1',
        'trips_boost_price'         => '100',
        'trips_boost_max_days'      => '30',
        'trips_sms'                 => '1',
        'trips_reminder'            => '1',
    ];

    public const ORDERS = ['newest' => 'Newest first', 'departure' => 'Leaving soonest first', 'price' => 'Lowest price first'];

    public const BEAMS = ['all' => 'Every open trip', 'boosted' => 'Boosted and pinned trips only', 'off' => 'Off'];

    public static function raw(string $key): string
    {
        $value = SiteSetting::get($key);

        return $value === null || $value === '' ? self::DEFAULTS[$key] : (string) $value;
    }

    /** @return array<string, string> */
    public static function all(): array
    {
        return array_combine(array_keys(self::DEFAULTS), array_map(self::raw(...), array_keys(self::DEFAULTS)));
    }

    public static function enabled(): bool
    {
        return self::raw('trips_enabled') === '1';
    }

    public static function requireApproval(): bool
    {
        return self::raw('trips_require_approval') === '1';
    }

    public static function allowPayOrganizer(): bool
    {
        return self::raw('trips_allow_pay_organizer') === '1';
    }

    public static function sms(): bool
    {
        return self::raw('trips_sms') === '1';
    }

    public static function reminder(): bool
    {
        return self::raw('trips_reminder') === '1';
    }

    public static function boostEnabled(): bool
    {
        return self::raw('trips_boost_enabled') === '1' && self::boostPrice() > 0;
    }

    public static function commission(): float
    {
        return min(100.0, max(0.0, (float) self::raw('trips_commission')));
    }

    public static function boostPrice(): float
    {
        return max(0.0, (float) self::raw('trips_boost_price'));
    }

    public static function boostMaxDays(): int
    {
        return max(1, (int) self::raw('trips_boost_max_days'));
    }

    public static function holdMinutes(): int
    {
        return max(5, (int) self::raw('trips_hold_minutes'));
    }

    public static function freeCancelHours(): int
    {
        return max(0, (int) self::raw('trips_free_cancel_hours'));
    }

    public static function maxDue(): float
    {
        return max(0.0, (float) self::raw('trips_max_due'));
    }

    public static function minPayout(): float
    {
        return max(1.0, (float) self::raw('trips_min_payout'));
    }

    public static function order(): string
    {
        $order = self::raw('trips_order');

        return isset(self::ORDERS[$order]) ? $order : 'newest';
    }

    public static function beam(): string
    {
        $beam = self::raw('trips_beam');

        return isset(self::BEAMS[$beam]) ? $beam : 'all';
    }
}
