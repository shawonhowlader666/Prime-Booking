<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Booking;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * PrimeVIP tiers: the one place that decides a member's tier and discount.
 *
 * A tier is earned by completed stays only. A stay counts when
 *   - the booking is confirmed or completed and its check-out day has come,
 *   - the money arrived or the property checked the guest in,
 *   - it was not a no-show and was not refunded,
 *   - it happened in the last two years.
 * Bookings that were never paid, were cancelled, expired or are still in the
 * future never count, so nobody can raise a tier without staying.
 *
 * The rules (stays, spend in BDT, discount %) come from Admin → VIP & Loyalty.
 * A spend amount of 0 switches the spend rule off for that tier.
 */
class VIPLoyaltyService
{
    public const TIERS = ['Bronze', 'Silver', 'Gold', 'Platinum', 'Diamond'];

    /** Bookings in these states are stays that took place (or are taking place). */
    public const STAY_STATUSES = ['confirmed', 'completed', 'checked_in', 'checked_out'];

    private const WINDOW_YEARS = 2;

    private const BADGE_COLORS = [
        'Bronze'   => '#ba6d4a',
        'Silver'   => '#475569',
        'Gold'     => '#d97706',
        'Platinum' => '#64748b',
        'Diamond'  => '#9333ea',
    ];

    /** Used only until the admin saves the rule. */
    private const DEFAULT_STAYS    = ['Silver' => 2, 'Gold' => 5, 'Platinum' => 10, 'Diamond' => 15];
    private const DEFAULT_DISCOUNT = ['Bronze' => 0, 'Silver' => 5, 'Gold' => 8, 'Platinum' => 12, 'Diamond' => 18];

    /**
     * The admin's tier rules.
     *
     * @return array{stays: array<string,int>, spend: array<string,float>, discount: array<string,float>}
     */
    public function rules(): array
    {
        $stays = $spend = $discount = [];
        foreach (self::TIERS as $tier) {
            $key = strtolower($tier);
            $discount[$tier] = max(0.0, min(100.0, (float) SiteSetting::get("vip_{$key}_discount", (string) self::DEFAULT_DISCOUNT[$tier])));
            if ($tier === 'Bronze') {
                continue;
            }
            $stays[$tier] = max(1, (int) SiteSetting::get("vip_{$key}_threshold", (string) self::DEFAULT_STAYS[$tier]));
            $spend[$tier] = $tier === 'Silver' ? 0.0 : max(0.0, (float) SiteSetting::get("vip_{$key}_spend", '0'));
        }

        return ['stays' => $stays, 'spend' => $spend, 'discount' => $discount];
    }

    /** The rules as the flat setting keys the admin form uses. */
    public function settings(): array
    {
        $rules = $this->rules();
        $out = [];
        foreach (self::TIERS as $tier) {
            $key = strtolower($tier);
            $out["vip_{$key}_discount"] = $rules['discount'][$tier];
            if ($tier !== 'Bronze') {
                $out["vip_{$key}_threshold"] = $rules['stays'][$tier];
            }
            if (isset($rules['spend'][$tier]) && $tier !== 'Silver') {
                $out["vip_{$key}_spend"] = $rules['spend'][$tier];
            }
        }

        return $out;
    }

    /** Limit a booking query to stays that count towards a tier. */
    public static function qualifying(Builder $query): Builder
    {
        return $query
            ->whereIn('status', self::STAY_STATUSES)
            ->whereNull('no_show_at')
            ->whereNotIn('payment_status', ['refunded', 'refund_pending', 'failed', 'cancelled', 'expired'])
            ->where(fn (Builder $q) => $q->where('payment_status', 'paid')->orWhereNotNull('checked_in_at'))
            ->whereDate('check_out', '<=', site_today())
            ->whereDate('check_out', '>=', now()->subYears(self::WINDOW_YEARS)->toDateString());
    }

    /** The tier earned by this many completed stays and this much spend (BDT). */
    public function tierFor(int $stays, float $spend): string
    {
        $rules = $this->rules();
        $bySpend = fn (string $tier): bool => $rules['spend'][$tier] > 0 && $spend >= $rules['spend'][$tier];

        // Diamond needs the stays and, when the admin set one, the spend as well.
        if ($stays >= $rules['stays']['Diamond'] && ($rules['spend']['Diamond'] <= 0 || $spend >= $rules['spend']['Diamond'])) {
            return 'Diamond';
        }
        if ($stays >= $rules['stays']['Platinum'] || $bySpend('Platinum')) {
            return 'Platinum';
        }
        if ($stays >= $rules['stays']['Gold'] || $bySpend('Gold')) {
            return 'Gold';
        }
        if ($stays >= $rules['stays']['Silver']) {
            return 'Silver';
        }

        return 'Bronze';
    }

    /**
     * Everything the site shows about a member's tier.
     *
     * @return array{tier:string,tier_name_full:string,badge_color:string,discount_percent:float,bookings_count:int,total_spend:float,next_tier:?string,bookings_needed:int,spend_needed:float}
     */
    public function describe(int $stays, float $spend): array
    {
        $rules = $this->rules();
        $tier  = $this->tierFor($stays, $spend);
        $index = (int) array_search($tier, self::TIERS, true);
        $next  = self::TIERS[$index + 1] ?? null;

        return [
            'tier'             => $tier,
            'tier_name_full'   => 'PrimeVIP ' . $tier,
            'badge_color'      => self::BADGE_COLORS[$tier],
            'discount_percent' => $rules['discount'][$tier],
            'bookings_count'   => $stays,
            'total_spend'      => $spend,
            'next_tier'        => $next,
            'bookings_needed'  => $next ? max(0, $rules['stays'][$next] - $stays) : 0,
            'spend_needed'     => $next ? max(0.0, $rules['spend'][$next] - $spend) : 0.0,
        ];
    }

    public function getUserVIPStats(?User $user): array
    {
        return $this->getUserTier($user);
    }

    public function getUserTier(?User $user): array
    {
        if (!$user) {
            return $this->describe(0, 0.0);
        }

        // The key carries the rules, so a rule change in admin shows at once.
        $key = "user_vip_stats_{$user->id}";
        $version = md5(json_encode($this->rules()) . site_today());
        $cached = Cache::get($key);
        if (is_array($cached) && ($cached['_v'] ?? null) === $version) {
            return $cached['stats'];
        }

        $totals = $this->statsForUsers([(int) $user->id])->get((int) $user->id);
        $stats  = $this->describe((int) ($totals['stays'] ?? 0), (float) ($totals['spend'] ?? 0));
        Cache::put($key, ['_v' => $version, 'stats' => $stats], 600);

        return $stats;
    }

    /**
     * Completed stays and spend for many members in one query (admin lists).
     *
     * @param  array<int,int> $userIds
     * @return Collection<int, array{stays:int, spend:float}>
     */
    public function statsForUsers(array $userIds): Collection
    {
        if ($userIds === []) {
            return collect();
        }

        return self::qualifying(Booking::query()->whereIn('user_id', $userIds))
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as stays, COALESCE(SUM(COALESCE(total_price, total_amount, 0)), 0) as spend')
            ->get()
            ->mapWithKeys(fn ($row) => [(int) $row->user_id => ['stays' => (int) $row->stays, 'spend' => (float) $row->spend]]);
    }

    public function clearUserCache(int $userId): void
    {
        Cache::forget("user_vip_stats_{$userId}");
    }
}
