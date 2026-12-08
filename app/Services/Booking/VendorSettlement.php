<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\Property;
use App\Services\AccountingService;
use Illuminate\Support\Facades\DB;

/**
 * The single rule for how one booking's money is split between the hotel and the platform.
 * Checkout, staff bookings, the statements and the back-fill of old bookings all use it.
 *
 *   hotel price   = room subtotal - the hotel's own coupon            (commission is charged on this)
 *   hotel taxes   = service charge + VAT on (hotel price + add-ons)   (the hotel's, in full)
 *   commission    = hotel price x the rate in force when the booking was made
 *   hotel payout  = hotel price + add-ons + hotel taxes - commission
 *
 * A platform coupon, the VIP discount and reward points are the platform's own promotions:
 * the guest pays less, the hotel is paid as if they did not exist. Gateway fees are the
 * platform's cost too. So for every booking:
 *
 *   guest total + platform promotion cost = hotel payout + commission
 *
 * The result is stored on the booking (commission_rate, commission_amount,
 * vendor_payout_amount, vendor_discount_amount) and never recalculated from the
 * listing afterwards, so a later change of rate cannot rewrite history.
 */
final class VendorSettlement
{
    /**
     * @return array{
     *     vendor_discount: float, platform_discount: float, commissionable: float,
     *     hotel_tax: float, commission_rate: float, commission_amount: float,
     *     vendor_payout: float, platform_promo_cost: float
     * }
     */
    public static function compute(
        float $subtotal,
        float $couponDiscount,
        bool $couponPaidByVendor,
        float $vipDiscount,
        float $pointsDiscount,
        float $addonsTotal,
        float $serviceRate,
        float $vatRate,
        float $commissionRate,
        float $guestTotal,
    ): array {
        $subtotal        = max(0.0, $subtotal);
        $vendorDiscount  = $couponPaidByVendor ? min($subtotal, max(0.0, $couponDiscount)) : 0.0;
        $platformCoupon  = $couponPaidByVendor ? 0.0 : max(0.0, $couponDiscount);
        $platformDiscount = round($platformCoupon + max(0.0, $vipDiscount) + max(0.0, $pointsDiscount), 2);

        $commissionable = round($subtotal - $vendorDiscount, 2);
        $hotelTaxable   = round($commissionable + max(0.0, $addonsTotal), 2);

        // Same rounding as the guest's own "Taxes & fees" line (whole taka).
        $service  = round($hotelTaxable * $serviceRate / 100);
        $vat      = round(($hotelTaxable + $service) * $vatRate / 100);
        $hotelTax = $service + $vat;

        $commissionRate = max(0.0, min(100.0, $commissionRate));
        $commission     = round($commissionable * $commissionRate / 100, 2);
        $payout         = round($hotelTaxable + $hotelTax - $commission, 2);

        return [
            'vendor_discount'     => round($vendorDiscount, 2),
            'platform_discount'   => $platformDiscount,
            'commissionable'      => $commissionable,
            'hotel_tax'           => round($hotelTax, 2),
            'commission_rate'     => $commissionRate,
            'commission_amount'   => $commission,
            'vendor_payout'       => $payout,
            // What the promotion cost the platform, taxes on the discounted part included.
            'platform_promo_cost' => round(max(0.0, $payout + $commission - $guestTotal), 2),
        ];
    }

    /** A coupon created by a hotel is paid for by that hotel; every other coupon by the platform. */
    public static function couponPaidByVendor(?string $code): bool
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return false;
        }

        return Coupon::where('code', $code)->whereNotNull('vendor_id')->exists();
    }

    /**
     * The split for a booking that was saved without one (old rows, imports), worked out
     * from the amounts stored on the booking itself.
     *
     * @return array{commission_rate: float, commission_amount: float, vendor_payout_amount: float, vendor_discount_amount: float}
     */
    public static function forStoredBooking(object $booking, ?float $propertyRate, ?float $propertyService = null, ?float $propertyVat = null): array
    {
        $total    = (float) ($booking->total_price ?? $booking->total_amount ?? 0);
        $tax      = max(0.0, (float) ($booking->tax_amount ?? 0));
        $service  = max(0.0, min($tax, (float) ($booking->service_charge_amount ?? 0)));
        $addons   = max(0.0, (float) ($booking->addons_total ?? 0));
        $coupon   = max(0.0, (float) ($booking->discount_amount ?? 0));
        $vip      = max(0.0, (float) ($booking->vip_discount_amount ?? 0));
        $points   = max(0.0, (float) ($booking->points_discount_amount ?? 0));
        $subtotal = (float) ($booking->subtotal ?? 0);

        // A rate was frozen at checkout only when a commission was stored with it.
        $rate = (float) ($booking->commission_amount ?? 0) > 0 && $booking->commission_rate !== null
            ? (float) $booking->commission_rate
            : (float) ($propertyRate ?? AccountingService::defaultCommissionRate());

        $guestTaxable = round($total - $tax, 2);

        // Very old rows carry only a total: the room price is what is left after taxes and add-ons.
        if ($subtotal <= 0) {
            $subtotal = max(0.0, $guestTaxable - $addons);
            $coupon = $vip = $points = 0.0;
        }

        // The tax rates the guest was actually charged, read back from the stored amounts.
        if ($guestTaxable > 0) {
            $serviceRate = $service / $guestTaxable * 100;
            $vatRate     = ($tax - $service) / ($guestTaxable + $service) * 100;
        } else {
            $serviceRate = (float) ($propertyService ?? 0);
            $vatRate     = (float) ($propertyVat ?? 0);
        }

        $paidByVendor = $coupon > 0 && self::couponPaidByVendor($booking->coupon_code ?? null);
        $split = self::compute($subtotal, $coupon, $paidByVendor, $vip, $points, $addons, $serviceRate, $vatRate, $rate, $total);

        // With no platform promotion the hotel's taxes are exactly the taxes the guest paid.
        if ($split['platform_discount'] <= 0) {
            $split['vendor_payout'] = round(max(0.0, $total - $split['commission_amount']), 2);
        }

        return [
            'commission_rate'        => $split['commission_rate'],
            'commission_amount'      => $split['commission_amount'],
            'vendor_payout_amount'   => $split['vendor_payout'],
            'vendor_discount_amount' => $split['vendor_discount'],
        ];
    }

    /** True when the booking carries no hotel payout yet. */
    public static function isMissing(object $booking): bool
    {
        return (float) ($booking->vendor_payout_amount ?? 0) <= 0
            && ((float) ($booking->total_price ?? $booking->total_amount ?? 0) > 0 || (float) ($booking->subtotal ?? 0) > 0);
    }

    /** Fill the split on a booking model that is about to be saved without one. */
    public static function fillMissing(Booking $booking): void
    {
        if (! self::isMissing($booking) || ! $booking->property_id) {
            return;
        }

        $property = Property::query()->whereKey($booking->property_id)
            ->first(['id', 'commission_rate', 'service_charge_percent', 'vat_percent']);

        foreach (self::forStoredBooking(
            $booking,
            $property?->commission_rate !== null ? (float) $property->commission_rate : null,
            $property?->service_charge_percent !== null ? (float) $property->service_charge_percent : null,
            $property?->vat_percent !== null ? (float) $property->vat_percent : null,
        ) as $column => $value) {
            $booking->{$column} = $value;
        }
    }

    /**
     * Re-settle stored bookings with the rule above. $onlyMissing leaves bookings that
     * already carry a split untouched.
     *
     * @return int bookings updated
     */
    public static function backfill(bool $onlyMissing = false): int
    {
        $updated = 0;

        DB::table('bookings as b')
            ->leftJoin('properties as p', 'p.id', '=', 'b.property_id')
            ->orderBy('b.id')
            ->select([
                'b.id', 'b.subtotal', 'b.tax_amount', 'b.service_charge_amount', 'b.total_price', 'b.total_amount',
                'b.addons_total', 'b.coupon_code', 'b.discount_amount', 'b.vip_discount_amount', 'b.points_discount_amount',
                'b.commission_rate', 'b.commission_amount', 'b.vendor_payout_amount',
                'p.commission_rate as property_rate', 'p.service_charge_percent as property_service', 'p.vat_percent as property_vat',
            ])
            ->chunkById(500, function ($rows) use (&$updated, $onlyMissing) {
                foreach ($rows as $row) {
                    if ($onlyMissing && ! self::isMissing($row)) {
                        continue;
                    }
                    if ((float) ($row->total_price ?? $row->total_amount ?? 0) <= 0 && (float) ($row->subtotal ?? 0) <= 0) {
                        continue;
                    }

                    DB::table('bookings')->where('id', $row->id)->update(self::forStoredBooking(
                        $row,
                        $row->property_rate !== null ? (float) $row->property_rate : null,
                        $row->property_service !== null ? (float) $row->property_service : null,
                        $row->property_vat !== null ? (float) $row->property_vat : null,
                    ));
                    $updated++;
                }
            }, 'b.id', 'id');

        return $updated;
    }
}
