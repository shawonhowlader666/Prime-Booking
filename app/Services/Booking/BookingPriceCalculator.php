<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\Property;
use App\Models\Room;
use App\Models\RoomRatePlan;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\UserReward;
use App\Services\CouponService;
use App\Services\DynamicPricingService;
use App\Services\RewardPointService;
use App\Services\VIPLoyaltyService;
use Carbon\Carbon;

/**
 * The single source of truth for what a stay costs.
 *
 * The checkout page, the live quote endpoint and the booking write all call
 * quote() with the same inputs, so the amount a guest sees is always the
 * amount that is charged. Nothing in here trusts a price sent by the browser.
 *
 * Order of operations:
 *   subtotal        = nightly rates x rooms (dynamic pricing engine), each night
 *                     adjusted by the chosen offer (rate plan) when there is one
 *   - coupon        (a valid coupon replaces the VIP discount; they do not stack)
 *   - VIP discount  (only when no coupon is applied)
 *   - points        (reward points, capped so the stay never goes below zero)
 *   + add-ons
 *   + service charge (the hotel's own %, when it sets one)
 *   + VAT           (the hotel's own %, else the admin "tax_rate" setting) on the
 *                   amount after discounts plus service charge. Both are returned
 *                   together as tax_amount ("Taxes & fees").
 *
 * How that total is shared between the hotel and the platform is VendorSettlement's job.
 */
class BookingPriceCalculator
{
    public const MAX_ROOMS_PER_BOOKING = 10;

    public function __construct(
        private readonly DynamicPricingService $pricing,
        private readonly CouponService $coupons,
        private readonly VIPLoyaltyService $vip,
        private readonly RewardPointService $rewards,
    ) {}

    /**
     * Add-ons a guest can attach at checkout, priced server-side from the listing's own facts:
     * an airport transfer only when the hotel sells one (its one-way fee), breakfast only when the
     * hotel sells it and the chosen room does not already include it (price per guest per night).
     * A hotel that states nothing offers no add-on.
     *
     * @return array<string, array{key: string, name: string, price: float}>
     */
    public function availableAddons(Property $property, ?Room $room, int $guests, int $nights, ?RoomRatePlan $plan = null): array
    {
        $addons = [];

        $transferFee = (float) ($property->airport_transfer_fee ?? 0);
        if ($property->airport_transfer === 'paid' && $transferFee > 0) {
            $addons['airport_transfer'] = ['key' => 'airport_transfer', 'name' => 'Airport transfer (one way)', 'price' => round($transferFee, 2)];
        }

        $breakfastPrice = (float) ($property->breakfast_charge ?? 0);
        $breakfastIncluded = $plan ? $plan->includesBreakfast() : (bool) $room?->breakfast_included;
        if ($property->breakfast === 'paid' && $breakfastPrice > 0 && !$breakfastIncluded) {
            $guests = max(1, $guests);
            $nights = max(1, $nights);
            $addons['daily_breakfast'] = [
                'key'   => 'daily_breakfast',
                'name'  => 'Breakfast for ' . $guests . ' ' . ($guests === 1 ? 'guest' : 'guests') . ', ' . $nights . ' ' . ($nights === 1 ? 'night' : 'nights'),
                'price' => round($breakfastPrice * $guests * $nights, 2),
            ];
        }

        return $addons;
    }

    public function taxRatePercent(): float
    {
        $rate = (float) SiteSetting::get('tax_rate', 7.5);
        return ($rate < 0 || $rate > 100) ? 7.5 : $rate;
    }

    /**
     * The hotel's service charge and VAT in percent. A hotel that states no VAT uses the
     * platform rate; a hotel that states no service charge has none.
     *
     * @return array{service: float, vat: float}
     */
    public function propertyTaxRates(Property $property): array
    {
        $clamp = fn ($v) => max(0.0, min(50.0, (float) $v));

        return [
            'service' => $property->service_charge_percent !== null ? $clamp($property->service_charge_percent) : 0.0,
            'vat'     => $property->vat_percent !== null ? $clamp($property->vat_percent) : $this->taxRatePercent(),
        ];
    }

    /**
     * @param array<int,string> $addonKeys
     */
    public function quote(
        Property $property,
        ?Room $room,
        string $checkIn,
        string $checkOut,
        int $rooms = 1,
        int $guests = 1,
        ?string $couponCode = null,
        ?User $user = null,
        array $addonKeys = [],
        int $redeemPoints = 0,
        ?RoomRatePlan $plan = null,
    ): array {
        // An offer counts only for the room it belongs to and only while it is on sale.
        if ($plan && (!$room || (int) $plan->room_id !== (int) $room->id || $plan->status !== 'active')) {
            $plan = null;
        }
        $start  = Carbon::parse($checkIn)->startOfDay();
        $end    = Carbon::parse($checkOut)->startOfDay();
        $nights = max(1, (int) $start->diffInDays($end));
        $rooms  = min(self::MAX_ROOMS_PER_BOOKING, max(1, $rooms));
        $guests = max(1, $guests);

        // ── Room charges ────────────────────────────────────────────────
        $breakdown = [];
        if ($room) {
            $stay          = $this->pricing->calculateStayPrice($room, $start->toDateString(), $end->toDateString(), $rooms);
            $subtotal      = (float) $stay['final_price'];
            $pricePerNight = (float) $stay['avg_nightly_rate'];
            $breakdown     = $stay['nightly_breakdown'] ?? [];

            if ($plan) {
                if ($breakdown !== []) {
                    $perRoom = 0.0;
                    foreach ($breakdown as &$night) {
                        $night['effective_rate'] = $plan->nightlyPrice((float) $night['effective_rate']);
                        $night['pricing_note']   = trim(($night['pricing_note'] ?? '') . ' · ' . $plan->name, ' ·');
                        $perRoom += $night['effective_rate'];
                    }
                    unset($night);
                    $subtotal      = $perRoom * $rooms;
                    $pricePerNight = round($perRoom / max(1, count($breakdown)), 2);
                } else {
                    $subtotal      = $plan->applyTo($subtotal, $nights * $rooms);
                    $pricePerNight = round($subtotal / max(1, $nights * $rooms), 2);
                }
            }
        } else {
            $pricePerNight = (float) ($property->price_per_night ?? 0);
            $subtotal      = $pricePerNight * $nights * $rooms;
        }
        $subtotal = round($subtotal, 2);

        // ── Coupon ──────────────────────────────────────────────────────
        $coupon = ['code' => null, 'valid' => false, 'discount' => 0.0, 'message' => null];
        $couponCode = $couponCode !== null ? trim($couponCode) : '';
        if ($couponCode !== '') {
            $check = $this->coupons->validateCoupon($couponCode, $subtotal, (int) $property->id, $user?->id);
            $coupon = [
                'code'     => $check['valid'] ? $check['code'] : strtoupper($couponCode),
                'valid'    => (bool) $check['valid'],
                'discount' => $check['valid'] ? round(min($subtotal, (float) $check['discount']), 2) : 0.0,
                'message'  => $check['message'] ?? null,
            ];
        }

        // ── VIP tier discount (never stacked on a coupon) ───────────────
        $vipStats    = $this->vip->getUserTier($user);
        $vipPercent  = (float) ($vipStats['discount_percent'] ?? 0);
        $vipDiscount = 0.0;
        if ($user && $vipPercent > 0 && !$coupon['valid']) {
            $vipDiscount = round(min($subtotal, $subtotal * $vipPercent / 100), 2);
        }

        $afterDiscounts = round(max(0, $subtotal - $coupon['discount'] - $vipDiscount), 2);

        // ── Reward points ───────────────────────────────────────────────
        $points = $this->resolvePointsRedemption($user, $redeemPoints, $afterDiscounts);

        // ── Add-ons ─────────────────────────────────────────────────────
        $catalog     = $this->availableAddons($property, $room, $guests, $nights, $plan);
        $addons      = [];
        $addonsTotal = 0.0;
        foreach (array_unique(array_map('strval', $addonKeys)) as $key) {
            if (isset($catalog[$key])) {
                $addons[]     = $catalog[$key];
                $addonsTotal += $catalog[$key]['price'];
            }
        }

        // ── Tax and total ───────────────────────────────────────────────
        $roomNet   = round(max(0, $afterDiscounts - $points['discount']), 2);
        $taxable   = round($roomNet + $addonsTotal, 2);
        $rates         = $this->propertyTaxRates($property);
        $serviceCharge = round($taxable * $rates['service'] / 100);
        $vatAmount     = round(($taxable + $serviceCharge) * $rates['vat'] / 100);
        $taxAmount     = $serviceCharge + $vatAmount;
        // One combined rate for "Taxes & fees (x%)": 10% service + 15% VAT = 26.5%.
        $taxRate       = round(((1 + $rates['service'] / 100) * (1 + $rates['vat'] / 100) - 1) * 100, 2);
        $total         = round($taxable + $taxAmount, 2);

        // ── Hotel / platform split: one rule, see VendorSettlement ──────
        $settlement = VendorSettlement::compute(
            $subtotal,
            (float) $coupon['discount'],
            $coupon['valid'] && VendorSettlement::couponPaidByVendor($coupon['code']),
            $vipDiscount,
            (float) $points['discount'],
            $addonsTotal,
            $rates['service'],
            $rates['vat'],
            (float) ($property->commission_rate ?? \App\Services\AccountingService::defaultCommissionRate()),
            $total,
        );

        return [
            'nights'             => $nights,
            'rooms'              => $rooms,
            'guests'             => $guests,
            'price_per_night'    => $pricePerNight,
            'subtotal'           => $subtotal,
            'nightly_breakdown'  => $breakdown,
            'coupon'             => $coupon,
            'vip'                => [
                'tier'     => $vipStats['tier'] ?? 'Bronze',
                'percent'  => $vipDiscount > 0 ? $vipPercent : 0.0,
                'discount' => $vipDiscount,
            ],
            'points'             => $points,
            'addons'             => $addons,
            'addons_total'       => round($addonsTotal, 2),
            'discount_total'     => round($coupon['discount'] + $vipDiscount + $points['discount'], 2),
            'taxable'            => $taxable,
            'tax_rate'           => $taxRate,
            'tax_amount'         => $taxAmount,
            'service_charge_rate'   => $rates['service'],
            'service_charge_amount' => $serviceCharge,
            'vat_rate'           => $rates['vat'],
            'vat_amount'         => $vatAmount,
            'rate_plan'          => $plan ? [
                'id'         => $plan->id,
                'name'       => $plan->name,
                'meal_plan'  => $plan->mealLabel(),
                'refundable' => (bool) $plan->refundable,
            ] : null,
            'is_refundable'      => $plan ? (bool) $plan->refundable : (bool) ($room?->free_cancellation ?? $property->free_cancellation ?? false),
            'total'              => $total,
            'currency'           => 'BDT',
            'commission_rate'    => $settlement['commission_rate'],
            'commission_amount'  => $settlement['commission_amount'],
            'vendor_payout'      => $settlement['vendor_payout'],
            'vendor_discount'    => $settlement['vendor_discount'],
            'earnable_points'    => $user ? $this->rewards->calculatePoints($total) : 0,
        ];
    }

    /**
     * Decide how many points can actually be redeemed for this stay.
     *
     * @return array{requested:int,redeemed:int,discount:float,balance:int,min:int,point_value:float,message:?string}
     */
    private function resolvePointsRedemption(?User $user, int $requested, float $payable): array
    {
        $pointValue = max(0.0, $this->rewards->getPointValueInBdt());
        $min        = $this->rewards->getMinRedemptionPoints();
        $balance    = $user ? (int) (UserReward::where('user_id', $user->id)->value('points_balance') ?? 0) : 0;

        $result = [
            'requested'   => max(0, $requested),
            'redeemed'    => 0,
            'discount'    => 0.0,
            'balance'     => $balance,
            'min'         => $min,
            'point_value' => $pointValue,
            'message'     => null,
        ];

        if (!$user || $requested <= 0 || $pointValue <= 0) {
            return $result;
        }

        if ($balance < $min) {
            $result['message'] = "You need at least {$min} points to redeem.";
            return $result;
        }

        // Points may pay only the admin's share of the room price (Admin → Rewards → Configure Reward Rules).
        $capText    = \App\Services\RewardPointService::plainAmount($this->rewards->getMaxRedeemPercent()) . '%';
        $maxByPrice = min((int) floor($payable / $pointValue), $this->rewards->maxRedeemablePoints($payable));
        $redeem     = min($requested, $balance, $maxByPrice);

        if ($redeem < $min) {
            $result['message'] = $maxByPrice < $min
                ? "Points can pay up to {$capText} of the room price; this stay is too small for the {$min}-point minimum."
                : "Minimum {$min} points per redemption.";
            return $result;
        }

        if ($requested > $redeem && $redeem === $maxByPrice && $balance > $redeem) {
            $result['message'] = "Applied {$redeem} points — points can pay up to {$capText} of the room price.";
        }

        $result['redeemed'] = $redeem;
        $result['discount'] = round($redeem * $pointValue, 2);

        return $result;
    }
}
