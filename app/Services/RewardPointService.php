<?php

namespace App\Services;

use App\Models\User;
use App\Models\Booking;
use App\Models\UserReward;
use App\Models\RewardPointLot;
use App\Models\RewardTransaction;
use App\Models\RewardPayoutRequest;
use App\Models\SiteSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The reward points programme.
 *
 * Every rule comes from Admin → Rewards → Configure Reward Rules.
 *
 * Money safety:
 * - Points earned on a booking stay pending until the stay is over and the booking is paid
 *   or the guest checked in. Nobody can book, cash out and then cancel.
 * - Points live in lots (RewardPointLot). Spending takes from the lot that expires first;
 *   a lot that reaches its expiry date with points left is expired by `rewards:process`.
 * - Every wallet change locks the wallet row first, so two requests cannot spend the same points.
 */
class RewardPointService
{
    /** Booking states in which points earned on it may be released. */
    private const RELEASABLE_STATUSES = ['confirmed', 'completed', 'checked_out', 'checked_in'];

    // ─── Rules (admin settings) ─────────────────────────────────────────

    /** Taka spent for 1 point. */
    public function getSpendPerPoint(): float
    {
        return (float) SiteSetting::get('reward_spend_per_point', 1000);
    }

    /** Taka value of 1 point. */
    public function getPointValueInBdt(): float
    {
        return (float) SiteSetting::get('reward_point_value_bdt', 10);
    }

    /** Fewest points that can be redeemed or cashed out at once. */
    public function getMinRedemptionPoints(): int
    {
        return (int) SiteSetting::get('reward_min_redemption_points', 100);
    }

    /** Months a point stays usable after it becomes available. 0 = points never expire. */
    public function getValidityMonths(): int
    {
        return max(0, (int) SiteSetting::get('reward_points_validity_months', 0));
    }

    /** Days after check-out before points earned on a stay can be used. */
    public function getReleaseDays(): int
    {
        return max(0, (int) SiteSetting::get('reward_release_days', 1));
    }

    /** Highest share (%) of a booking's room price that points may pay. */
    public function getMaxRedeemPercent(): float
    {
        $percent = (float) SiteSetting::get('reward_max_redeem_percent', 100);

        return min(100.0, max(0.0, $percent));
    }

    /** Days before expiry that the guest is warned. 0 = no warning. */
    public function getExpiryNoticeDays(): int
    {
        return max(0, (int) SiteSetting::get('reward_expiry_notice_days', 30));
    }

    /** Every way a guest can be paid out, with the name shown to guests. */
    public const PAYOUT_GATEWAYS = [
        'bkash'  => 'bKash',
        'nagad'  => 'Nagad',
        'rocket' => 'Rocket',
        'bank'   => 'Bank',
    ];

    /** Switched on until the admin saves a choice. */
    public const DEFAULT_PAYOUT_GATEWAYS = 'bkash,nagad,bank';

    /**
     * Payout methods the admin has switched on (Admin → Rewards → Configure Reward Rules).
     *
     * @return array<string,string> code => label
     */
    public function getPayoutGateways(): array
    {
        $saved = SiteSetting::get('reward_payout_gateways');

        // Until the admin chooses, the methods the programme has always offered.
        if ($saved === null || $saved === '') {
            $saved = self::DEFAULT_PAYOUT_GATEWAYS;
        }

        $codes = array_filter(array_map('trim', explode(',', (string) $saved)));

        return array_intersect_key(self::PAYOUT_GATEWAYS, array_flip($codes));
    }

    /** "1,000" or "12.5": an amount without needless decimals. */
    public static function plainAmount(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2), '0'), '.');
    }

    /**
     * The programme's rules as the admin has set them, ready to print.
     * Every page that explains the programme reads from here.
     */
    public function rules(): array
    {
        $min      = $this->getMinRedemptionPoints();
        $gateways = $this->getPayoutGateways();
        $months   = $this->getValidityMonths();
        $release  = $this->getReleaseDays();

        return [
            'spend_per_point'    => $this->getSpendPerPoint(),
            'spend_text'         => self::plainAmount($this->getSpendPerPoint()),
            'point_value'        => $this->getPointValueInBdt(),
            'point_value_text'   => self::plainAmount($this->getPointValueInBdt()),
            'min_points'         => $min,
            'min_points_text'    => number_format($min),
            'min_bdt_text'       => self::plainAmount($this->convertPointsToBdt($min)),
            'gateways'           => $gateways,
            'gateways_text'      => implode(' / ', $gateways),
            'validity_months'    => $months,
            'validity_text'      => $months > 0 ? $months . ' ' . ($months === 1 ? 'month' : 'months') : null,
            'release_days'       => $release,
            'release_text'       => $release === 0 ? 'on your check-out day' : $release . ' ' . ($release === 1 ? 'day' : 'days') . ' after check-out',
            'max_redeem_percent' => $this->getMaxRedeemPercent(),
            'max_redeem_text'    => self::plainAmount($this->getMaxRedeemPercent()) . '%',
        ];
    }

    /** Points earned for an amount spent. */
    public function calculatePoints(float $amount): int
    {
        $spendRate = max(1, $this->getSpendPerPoint());
        return (int) floor($amount / $spendRate);
    }

    /** Taka value of a number of points. */
    public function convertPointsToBdt(int $points): float
    {
        return round($points * $this->getPointValueInBdt(), 2);
    }

    /** Most points that may pay for a room price, under the admin's percentage cap. */
    public function maxRedeemablePoints(float $roomPrice): int
    {
        $pointValue = $this->getPointValueInBdt();
        if ($pointValue <= 0 || $roomPrice <= 0) {
            return 0;
        }

        return (int) floor(($roomPrice * $this->getMaxRedeemPercent() / 100) / $pointValue);
    }

    // ─── Wallet summary ─────────────────────────────────────────────────

    /** The guest's wallet, ready for the Rewards page and the API. */
    public function getUserRewardSummary(?User $user): array
    {
        $minThreshold = $this->getMinRedemptionPoints();

        if (!$user) {
            return [
                'points_balance'         => 0,
                'bdt_value'              => 0.00,
                'pending_points'         => 0,
                'next_expiry_points'     => 0,
                'next_expiry_at'         => null,
                'min_threshold'          => $minThreshold,
                'min_threshold_bdt'      => $this->convertPointsToBdt($minThreshold),
                'can_withdraw'           => false,
                'progress_percent'       => 0,
                'total_earned_points'    => 0,
                'total_redeemed_points'  => 0,
                'spend_rate'             => $this->getSpendPerPoint(),
                'point_value'            => $this->getPointValueInBdt(),
            ];
        }

        $wallet = $this->wallet($user->id);

        $balance  = (int) $wallet->points_balance;
        $progress = min(100, round(($balance / max(1, $minThreshold)) * 100));

        $pending = (int) RewardPointLot::where('user_id', $user->id)
            ->where('status', RewardPointLot::PENDING)
            ->sum('points');

        $nextExpiry = RewardPointLot::where('user_id', $user->id)
            ->where('status', RewardPointLot::AVAILABLE)
            ->where('remaining', '>', 0)
            ->whereNotNull('expires_at')
            ->orderBy('expires_at')
            ->first(['expires_at']);

        $nextExpiryPoints = $nextExpiry
            ? (int) RewardPointLot::where('user_id', $user->id)
                ->where('status', RewardPointLot::AVAILABLE)
                ->whereDate('expires_at', $nextExpiry->expires_at->toDateString())
                ->sum('remaining')
            : 0;

        return [
            'points_balance'         => $balance,
            'bdt_value'              => $this->convertPointsToBdt($balance),
            'pending_points'         => $pending,
            'next_expiry_points'     => $nextExpiryPoints,
            'next_expiry_at'         => $nextExpiry?->expires_at?->toDateString(),
            'min_threshold'          => $minThreshold,
            'min_threshold_bdt'      => $this->convertPointsToBdt($minThreshold),
            'can_withdraw'           => ($balance >= $minThreshold),
            'progress_percent'       => $progress,
            'total_earned_points'    => (int) $wallet->total_earned_points,
            'total_redeemed_points'  => (int) $wallet->total_redeemed_points,
            'spend_rate'             => $this->getSpendPerPoint(),
            'point_value'            => $this->getPointValueInBdt(),
        ];
    }

    // ─── Earning ────────────────────────────────────────────────────────

    /**
     * Record the points a confirmed booking earns. They stay pending until the stay is over
     * (see releaseDuePoints). Idempotent: a booking earns once.
     */
    public function creditBookingPoints(Booking $booking): ?int
    {
        if (!$booking->user_id) {
            return null;
        }

        $paidAmount   = (float) ($booking->total_price ?? $booking->total_amount ?? $booking->amount ?? 0);
        $earnedPoints = $this->calculatePoints($paidAmount);

        if ($earnedPoints <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($booking, $earnedPoints) {
            $this->lockWallet((int) $booking->user_id);

            $existing = RewardTransaction::where('user_id', $booking->user_id)
                ->where('booking_id', $booking->id)
                ->where('type', 'earned')
                ->exists();
            if ($existing) {
                return 0;
            }

            $transaction = RewardTransaction::create([
                'user_id'      => $booking->user_id,
                'booking_id'   => $booking->id,
                'type'         => 'earned',
                'points'       => $earnedPoints,
                'amount_value' => $this->convertPointsToBdt($earnedPoints),
                'description'  => "Earned +{$earnedPoints} points for Booking #{$booking->booking_reference} (usable after your stay)",
                'status'       => 'pending',
            ]);

            RewardPointLot::create([
                'user_id'               => $booking->user_id,
                'booking_id'            => $booking->id,
                'reward_transaction_id' => $transaction->id,
                'source'                => 'booking',
                'points'                => $earnedPoints,
                'remaining'             => 0,
                'status'                => RewardPointLot::PENDING,
                'release_at'            => $this->releaseDateFor($booking),
            ]);

            return $earnedPoints;
        });
    }

    /** When points earned on a booking may become usable: after check-out plus the admin's waiting days. */
    public function releaseDateFor(Booking $booking): Carbon
    {
        $checkOut = $booking->check_out ? Carbon::parse($booking->check_out) : now();

        return $checkOut->copy()->startOfDay()->addDays($this->getReleaseDays());
    }

    /** May the points earned on this booking be released now? */
    private function bookingEarnsRelease(?Booking $booking): bool
    {
        if (!$booking || $booking->no_show_at) {
            return false;
        }

        if (!in_array($booking->status, self::RELEASABLE_STATUSES, true)) {
            return false;
        }

        if (in_array($booking->payment_status, ['refunded', 'refund_pending', 'failed'], true)) {
            return false;
        }

        // The money arrived, or the property saw the guest.
        return $booking->payment_status === 'paid' || $booking->checked_in_at !== null;
    }

    /**
     * Release pending points whose stay is over. A booking that is not yet paid and has no
     * check-in stays pending; one that was cancelled has its lot cancelled.
     *
     * @return array{released:int,points:int}
     */
    public function releaseDuePoints(?Carbon $now = null): array
    {
        $now      = $now ?? now();
        $released = 0;
        $points   = 0;

        RewardPointLot::where('status', RewardPointLot::PENDING)
            ->where('release_at', '<=', $now)
            ->orderBy('id')
            ->chunkById(200, function ($lots) use (&$released, &$points, $now) {
                foreach ($lots as $lot) {
                    $booking = $lot->booking_id ? Booking::find($lot->booking_id) : null;

                    if ($lot->booking_id && (!$booking || in_array($booking->status, ['cancelled', 'expired'], true) || $booking->no_show_at)) {
                        $this->cancelPendingLot($lot, 'booking cancelled');
                        continue;
                    }

                    if ($lot->booking_id && !$this->bookingEarnsRelease($booking)) {
                        continue;
                    }

                    $done = DB::transaction(function () use ($lot, $now) {
                        $wallet = $this->lockWallet((int) $lot->user_id);
                        $lot    = RewardPointLot::whereKey($lot->id)->lockForUpdate()->first();
                        if (!$lot || $lot->status !== RewardPointLot::PENDING) {
                            return 0;
                        }

                        $lot->update([
                            'status'     => RewardPointLot::AVAILABLE,
                            'remaining'  => $lot->points,
                            'expires_at' => $this->expiryFrom($now),
                        ]);

                        $wallet->increment('points_balance', $lot->points);
                        $wallet->increment('total_earned_points', $lot->points);

                        if ($lot->reward_transaction_id) {
                            RewardTransaction::whereKey($lot->reward_transaction_id)->update(['status' => 'completed']);
                        }

                        return (int) $lot->points;
                    });

                    if ($done > 0) {
                        $released++;
                        $points += $done;
                    }
                }
            });

        return ['released' => $released, 'points' => $points];
    }

    // ─── Expiry ─────────────────────────────────────────────────────────

    /**
     * Remove points left in lots past their expiry date.
     *
     * @return array{lots:int,points:int}
     */
    public function expireDuePoints(?Carbon $now = null): array
    {
        $now    = $now ?? now();
        $count  = 0;
        $points = 0;

        RewardPointLot::where('status', RewardPointLot::AVAILABLE)
            ->where('remaining', '>', 0)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->orderBy('id')
            ->chunkById(200, function ($lots) use (&$count, &$points) {
                foreach ($lots as $lot) {
                    $taken = DB::transaction(function () use ($lot) {
                        $wallet = $this->lockWallet((int) $lot->user_id);
                        $lot    = RewardPointLot::whereKey($lot->id)->lockForUpdate()->first();
                        if (!$lot || $lot->status !== RewardPointLot::AVAILABLE || $lot->remaining <= 0) {
                            return 0;
                        }

                        $take = min((int) $lot->remaining, (int) $wallet->points_balance);
                        $lot->update(['remaining' => 0, 'status' => RewardPointLot::EXPIRED]);

                        if ($take <= 0) {
                            return 0;
                        }

                        $wallet->decrement('points_balance', $take);

                        RewardTransaction::create([
                            'user_id'      => $lot->user_id,
                            'booking_id'   => $lot->booking_id,
                            'type'         => 'expired',
                            'points'       => -$take,
                            'amount_value' => $this->convertPointsToBdt($take),
                            'description'  => "{$take} points expired (valid until " . $lot->expires_at->format('d M Y') . ')',
                            'status'       => 'completed',
                        ]);

                        return $take;
                    });

                    if ($taken > 0) {
                        $count++;
                        $points += $taken;
                    }
                }
            });

        return ['lots' => $count, 'points' => $points];
    }

    /**
     * Points that will expire within the notice window and whose owner was not yet warned,
     * grouped by guest. Marks them as warned once the callback returns true.
     *
     * @param callable(User $user, int $points, Carbon $expiresAt): bool $notify
     */
    public function warnExpiringPoints(callable $notify, ?Carbon $now = null): int
    {
        $days = $this->getExpiryNoticeDays();
        if ($days <= 0) {
            return 0;
        }

        $now  = $now ?? now();
        $sent = 0;

        $userIds = RewardPointLot::where('status', RewardPointLot::AVAILABLE)
            ->where('remaining', '>', 0)
            ->whereNull('expiry_notified_at')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [$now, $now->copy()->addDays($days)])
            ->distinct()
            ->pluck('user_id');

        foreach ($userIds as $userId) {
            $lots = RewardPointLot::where('user_id', $userId)
                ->where('status', RewardPointLot::AVAILABLE)
                ->where('remaining', '>', 0)
                ->whereNull('expiry_notified_at')
                ->whereBetween('expires_at', [$now, $now->copy()->addDays($days)])
                ->get();

            $user = User::find($userId);
            if (!$user || $lots->isEmpty()) {
                continue;
            }

            try {
                $ok = $notify($user, (int) $lots->sum('remaining'), $lots->min('expires_at'));
            } catch (\Throwable $e) {
                Log::warning("Points expiry notice failed for user {$userId}: " . $e->getMessage());
                $ok = false;
            }

            if ($ok) {
                RewardPointLot::whereIn('id', $lots->pluck('id'))->update(['expiry_notified_at' => $now]);
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * After the admin switches expiry on (or changes the period), give every usable lot that has
     * no expiry date the full period from today. Dates already set are never shortened, so no
     * guest loses points to a rule that did not exist when they were earned.
     */
    public function applyValidityToOpenLots(): int
    {
        $expiresAt = $this->expiryFrom(now());

        // Expiry switched off: nothing usable expires any more.
        if ($expiresAt === null) {
            return RewardPointLot::where('status', RewardPointLot::AVAILABLE)
                ->whereNotNull('expires_at')
                ->update(['expires_at' => null, 'expiry_notified_at' => null]);
        }

        return RewardPointLot::where('status', RewardPointLot::AVAILABLE)
            ->where('remaining', '>', 0)
            ->whereNull('expires_at')
            ->update(['expires_at' => $expiresAt]);
    }

    /**
     * Wallets whose balance is not the sum of their available lots. Should always be empty.
     *
     * @return array<int,array{user_id:int,balance:int,lots:int}>
     */
    public function findWalletMismatches(): array
    {
        $lotSums = RewardPointLot::where('status', RewardPointLot::AVAILABLE)
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(remaining) AS total')
            ->pluck('total', 'user_id');

        $mismatches = [];
        UserReward::query()->orderBy('id')->each(function (UserReward $wallet) use ($lotSums, &$mismatches) {
            $lots = (int) ($lotSums[$wallet->user_id] ?? 0);
            if ($lots !== (int) $wallet->points_balance) {
                $mismatches[] = ['user_id' => (int) $wallet->user_id, 'balance' => (int) $wallet->points_balance, 'lots' => $lots];
            }
        });

        return $mismatches;
    }

    // ─── Spending ───────────────────────────────────────────────────────

    /** Redeem points outside a booking (kept for API callers). */
    public function redeemPointsAtCheckout(User $user, int $pointsToRedeem, ?int $bookingId = null): array
    {
        $minThreshold = $this->getMinRedemptionPoints();

        if ($pointsToRedeem < $minThreshold) {
            return [
                'success' => false,
                'message' => "Minimum {$minThreshold} Points required to redeem.",
                'discount' => 0,
            ];
        }

        $discountBdt    = $this->convertPointsToBdt($pointsToRedeem);
        $validBookingId = ($bookingId && Booking::where('id', $bookingId)->exists()) ? $bookingId : null;

        return DB::transaction(function () use ($user, $pointsToRedeem, $discountBdt, $validBookingId) {
            $wallet = $this->lockWallet((int) $user->id);
            if ((int) $wallet->points_balance < $pointsToRedeem) {
                return [
                    'success'  => false,
                    'message'  => 'Insufficient points balance (Available: ' . (int) $wallet->points_balance . ' Points).',
                    'discount' => 0,
                ];
            }

            $this->spend($wallet, $pointsToRedeem);

            RewardTransaction::create([
                'user_id'      => $user->id,
                'booking_id'   => $validBookingId,
                'type'         => 'redeemed',
                'points'       => -$pointsToRedeem,
                'amount_value' => $discountBdt,
                'description'  => "Redeemed -{$pointsToRedeem} Points (-৳{$discountBdt}) at Checkout",
                'status'       => 'completed',
            ]);

            return [
                'success'  => true,
                'message'  => "Successfully redeemed {$pointsToRedeem} Points (-৳{$discountBdt})!",
                'discount' => $discountBdt,
                'points'   => $pointsToRedeem,
            ];
        });
    }

    /**
     * Spend points against a booking. Must run inside the booking's DB transaction:
     * the wallet row is locked, so two checkouts cannot spend the same points.
     *
     * @throws \RuntimeException when the balance is no longer sufficient.
     */
    public function redeemForBooking(Booking $booking, int $points): float
    {
        if ($points <= 0 || !$booking->user_id) {
            return 0.0;
        }

        $wallet = $this->lockWallet((int) $booking->user_id);
        if ((int) $wallet->points_balance < $points) {
            throw new \RuntimeException('Your reward points balance changed. Please review your booking and try again.');
        }

        $this->spend($wallet, $points);

        $value = $this->convertPointsToBdt($points);

        RewardTransaction::create([
            'user_id'      => $booking->user_id,
            'booking_id'   => $booking->id,
            'type'         => 'redeemed',
            'points'       => -$points,
            'amount_value' => $value,
            'description'  => "Redeemed {$points} points on Booking #{$booking->booking_reference}",
            'status'       => 'completed',
        ]);

        return $value;
    }

    /** Return points that were spent on a booking which is now cancelled or expired. Idempotent. */
    public function refundRedeemedPoints(Booking $booking): int
    {
        $points = (int) ($booking->points_redeemed ?? 0);
        if ($points <= 0 || !$booking->user_id) {
            return 0;
        }

        return DB::transaction(function () use ($booking, $points) {
            $wallet = $this->lockWallet((int) $booking->user_id);

            $alreadyRefunded = RewardTransaction::where('booking_id', $booking->id)
                ->where('type', 'redeem_refund')
                ->exists();
            if ($alreadyRefunded) {
                return 0;
            }

            $wallet->update(['total_redeemed_points' => max(0, (int) $wallet->total_redeemed_points - $points)]);

            $transaction = RewardTransaction::create([
                'user_id'      => $booking->user_id,
                'booking_id'   => $booking->id,
                'type'         => 'redeem_refund',
                'points'       => $points,
                'amount_value' => $this->convertPointsToBdt($points),
                'description'  => "Returned {$points} points from cancelled Booking #{$booking->booking_reference}",
                'status'       => 'completed',
            ]);

            $this->addAvailableLot($wallet, $points, 'redeem_refund', $transaction->id, $booking->id);

            return $points;
        });
    }

    /**
     * Take back points earned from a booking that is now cancelled. Idempotent.
     * Pending points are simply cancelled; released ones are taken back from the wallet,
     * never driving it below zero.
     */
    public function reverseEarnedPoints(Booking $booking): int
    {
        if (!$booking->user_id) {
            return 0;
        }

        return DB::transaction(function () use ($booking) {
            $wallet = $this->lockWallet((int) $booking->user_id);

            $earnedTx = RewardTransaction::where('booking_id', $booking->id)
                ->where('user_id', $booking->user_id)
                ->where('type', 'earned')
                ->first();

            if (!$earnedTx || in_array($earnedTx->status, ['cancelled'], true)
                || RewardTransaction::where('booking_id', $booking->id)->where('type', 'earn_reversal')->exists()) {
                return 0;
            }

            $lot = RewardPointLot::where('booking_id', $booking->id)
                ->where('user_id', $booking->user_id)
                ->where('source', 'booking')
                ->lockForUpdate()
                ->first();

            // Not yet released: nothing reached the wallet.
            if ($lot && $lot->status === RewardPointLot::PENDING) {
                $lot->update(['status' => RewardPointLot::CANCELLED]);
                $earnedTx->update([
                    'status'      => 'cancelled',
                    'description' => mb_substr($earnedTx->description . ' — cancelled with the booking', 0, 255),
                ]);

                return 0;
            }

            $earned = (int) $earnedTx->points;
            $take   = min($earned, (int) $wallet->points_balance);

            if ($take > 0) {
                // The booking's own lot goes first, then the lots that expire soonest.
                $fromLot = 0;
                if ($lot && $lot->status === RewardPointLot::AVAILABLE && $lot->remaining > 0) {
                    $fromLot = min($take, (int) $lot->remaining);
                    $remaining = (int) $lot->remaining - $fromLot;
                    $lot->update([
                        'remaining' => $remaining,
                        'status'    => $remaining > 0 ? RewardPointLot::AVAILABLE : RewardPointLot::CANCELLED,
                    ]);
                    $wallet->decrement('points_balance', $fromLot);
                }

                if ($take - $fromLot > 0) {
                    $this->spend($wallet, $take - $fromLot);
                }
            }

            $wallet->update(['total_earned_points' => max(0, (int) $wallet->total_earned_points - $earned)]);

            RewardTransaction::create([
                'user_id'      => $booking->user_id,
                'booking_id'   => $booking->id,
                'type'         => 'earn_reversal',
                'points'       => -$take,
                'amount_value' => $this->convertPointsToBdt($take),
                'description'  => "Reversed points from cancelled Booking #{$booking->booking_reference}",
                'status'       => 'completed',
            ]);

            return $take;
        });
    }

    // ─── Cash payouts ───────────────────────────────────────────────────

    /** Guest asks to cash out points to a payout method the admin has switched on. */
    public function requestPayout(User $user, int $points, string $gateway, string $accountNumber, ?string $accountName = null): array
    {
        $gateways     = $this->getPayoutGateways();
        $minThreshold = $this->getMinRedemptionPoints();

        if (!isset($gateways[$gateway])) {
            return ['success' => false, 'message' => 'This payout method is not available.'];
        }

        if ($points < $minThreshold) {
            return [
                'success' => false,
                'message' => "Minimum withdrawal threshold is {$minThreshold} Points (= ৳" . self::plainAmount($this->convertPointsToBdt($minThreshold)) . ').',
            ];
        }

        $payoutAmount = $this->convertPointsToBdt($points);
        $label        = $gateways[$gateway];

        return DB::transaction(function () use ($user, $points, $payoutAmount, $gateway, $label, $accountNumber, $accountName) {
            // Lock the wallet and re-check: two simultaneous requests must not both pass the balance test.
            $wallet = $this->lockWallet((int) $user->id);
            if ((int) $wallet->points_balance < $points) {
                return [
                    'success' => false,
                    'message' => "Requested points ({$points}) exceed your current balance (" . (int) $wallet->points_balance . ' Points).',
                ];
            }

            $this->spend($wallet, $points);

            $payout = RewardPayoutRequest::create([
                'user_id'         => $user->id,
                'points'          => $points,
                'amount'          => $payoutAmount,
                'payment_gateway' => $gateway,
                'account_number'  => $accountNumber,
                'account_name'    => $accountName,
                'status'          => 'pending',
            ]);

            RewardTransaction::create([
                'user_id'      => $user->id,
                'type'         => 'payout',
                'points'       => -$points,
                'amount_value' => $payoutAmount,
                'description'  => "Requested Payout #{$payout->id} to {$label} ({$accountNumber})",
                'status'       => 'pending',
            ]);

            return [
                'success' => true,
                'message' => "Payout request for ৳" . self::plainAmount($payoutAmount) . " ({$points} Points) submitted successfully! Admin will process via {$label}.",
                'payout'  => $payout,
            ];
        });
    }

    /** Admin: approve a payout request. */
    public function approvePayout(RewardPayoutRequest $payout, ?string $adminNote = null): bool
    {
        return DB::transaction(function () use ($payout, $adminNote) {
            $payout = RewardPayoutRequest::whereKey($payout->id)->lockForUpdate()->first();
            if (!$payout || $payout->status !== 'pending') {
                return false;
            }

            $payout->update([
                'status'       => 'approved',
                'admin_note'   => $adminNote ?: 'Approved & Dispatched by Admin',
                'processed_at' => now(),
            ]);

            $this->payoutTransaction($payout)?->update(['status' => 'completed']);

            return true;
        });
    }

    /** Admin: reject a payout request and give the points back. */
    public function rejectPayout(RewardPayoutRequest $payout, string $reason): bool
    {
        return DB::transaction(function () use ($payout, $reason) {
            $payout = RewardPayoutRequest::whereKey($payout->id)->lockForUpdate()->first();
            if (!$payout || $payout->status !== 'pending') {
                return false;
            }

            $payout->update([
                'status'       => 'rejected',
                'admin_note'   => $reason,
                'processed_at' => now(),
            ]);

            $this->payoutTransaction($payout)?->update(['status' => 'cancelled']);

            $wallet = $this->lockWallet((int) $payout->user_id);
            $wallet->update(['total_redeemed_points' => max(0, (int) $wallet->total_redeemed_points - (int) $payout->points)]);

            $transaction = RewardTransaction::create([
                'user_id'      => $payout->user_id,
                'type'         => 'admin_adjustment',
                'points'       => $payout->points,
                'amount_value' => $payout->amount,
                'description'  => "Refunded Payout #{$payout->id} ({$reason})",
                'status'       => 'completed',
            ]);

            $this->addAvailableLot($wallet, (int) $payout->points, 'payout_refund', $transaction->id);

            return true;
        });
    }

    // ─── Internals ──────────────────────────────────────────────────────

    /** The guest's wallet, created empty when missing. */
    private function wallet(int $userId): UserReward
    {
        return UserReward::firstOrCreate(
            ['user_id' => $userId],
            ['points_balance' => 0, 'total_earned_points' => 0, 'total_redeemed_points' => 0]
        );
    }

    /** The guest's wallet row, locked for this transaction. */
    private function lockWallet(int $userId): UserReward
    {
        $this->wallet($userId);

        return UserReward::where('user_id', $userId)->lockForUpdate()->first();
    }

    /** Expiry date for a lot that becomes usable at $from, or null when points never expire. */
    private function expiryFrom(Carbon $from): ?Carbon
    {
        $months = $this->getValidityMonths();

        return $months > 0 ? $from->copy()->addMonthsNoOverflow($months)->endOfDay() : null;
    }

    /** Credit usable points as a new lot. The wallet must already be locked. */
    private function addAvailableLot(UserReward $wallet, int $points, string $source, ?int $transactionId = null, ?int $bookingId = null): void
    {
        if ($points <= 0) {
            return;
        }

        RewardPointLot::create([
            'user_id'               => $wallet->user_id,
            'booking_id'            => $bookingId,
            'reward_transaction_id' => $transactionId,
            'source'                => $source,
            'points'                => $points,
            'remaining'             => $points,
            'status'                => RewardPointLot::AVAILABLE,
            'expires_at'            => $this->expiryFrom(now()),
        ]);

        $wallet->increment('points_balance', $points);
    }

    /**
     * Take points from the wallet, from the lots that expire first. The wallet must already be
     * locked and hold enough points. Points the lots do not cover (a wallet older than the lots)
     * come from the balance alone.
     */
    private function spend(UserReward $wallet, int $points): void
    {
        $left = $points;

        $lots = RewardPointLot::where('user_id', $wallet->user_id)->spendable()->lockForUpdate()->get();
        foreach ($lots as $lot) {
            if ($left <= 0) {
                break;
            }
            $take      = min($left, (int) $lot->remaining);
            $remaining = (int) $lot->remaining - $take;
            $lot->update([
                'remaining' => $remaining,
                'status'    => $remaining > 0 ? RewardPointLot::AVAILABLE : RewardPointLot::SPENT,
            ]);
            $left -= $take;
        }

        if ($left > 0) {
            Log::warning("Reward wallet {$wallet->user_id} spent {$left} points not covered by any lot.");
        }

        $wallet->decrement('points_balance', $points);
        $wallet->increment('total_redeemed_points', $points);
    }

    /** Pending booking points that will never be released. */
    private function cancelPendingLot(RewardPointLot $lot, string $why): void
    {
        DB::transaction(function () use ($lot, $why) {
            $lot = RewardPointLot::whereKey($lot->id)->lockForUpdate()->first();
            if (!$lot || $lot->status !== RewardPointLot::PENDING) {
                return;
            }
            $lot->update(['status' => RewardPointLot::CANCELLED]);
            if ($lot->reward_transaction_id) {
                $tx = RewardTransaction::find($lot->reward_transaction_id);
                $tx?->update([
                    'status'      => 'cancelled',
                    'description' => mb_substr($tx->description . " — {$why}", 0, 255),
                ]);
            }
        });
    }

    /** The ledger line written when the payout was requested. */
    private function payoutTransaction(RewardPayoutRequest $payout): ?RewardTransaction
    {
        return RewardTransaction::where('user_id', $payout->user_id)
            ->where('type', 'payout')
            ->where('status', 'pending')
            ->where('description', 'like', "Requested Payout #{$payout->id} %")
            ->first();
    }
}
