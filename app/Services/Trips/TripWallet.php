<?php

declare(strict_types=1);

namespace App\Services\Trips;

use App\Models\TripBooking;
use App\Models\TripPayment;
use App\Models\TripPayout;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * What an organizer has earned and owes on the Trip Board.
 * Money counts once the trip has departed; until then a cancellation can still refund it.
 */
class TripWallet
{
    /** @return array{upcoming:float, earned:float, commission_due:float, paid_out:float, pending_payout:float, balance:float, available:float, owes:float} */
    public static function of(int $userId): array
    {
        $sums = DB::table('trip_bookings as b')
            ->join('trip_posts as t', 't.id', '=', 'b.trip_post_id')
            ->where('b.organizer_id', $userId)
            ->whereIn('b.status', [TripBooking::CONFIRMED, TripBooking::COMPLETED])
            ->selectRaw(
                "SUM(CASE WHEN b.payment_method = 'online' AND b.payment_status = 'paid' AND t.departs_at > ? THEN b.organizer_amount ELSE 0 END) AS upcoming,
                 SUM(CASE WHEN b.payment_method = 'online' AND b.payment_status = 'paid' AND t.departs_at <= ? THEN b.organizer_amount ELSE 0 END) AS earned,
                 SUM(CASE WHEN b.payment_method = 'pay_organizer' AND t.departs_at <= ? THEN b.commission_amount ELSE 0 END) AS commission",
                array_fill(0, 3, now()->toDateTimeString())
            )->first();

        $settled = (float) TripPayment::where('user_id', $userId)->where('purpose', 'commission')->where('status', TripPayment::PAID)->sum('amount');
        $paidOut = (float) TripPayout::where('user_id', $userId)->where('status', 'paid')->sum('amount');
        $pending = (float) TripPayout::where('user_id', $userId)->where('status', 'pending')->sum('amount');

        $earned     = round((float) $sums->earned, 2);
        $commission = round((float) $sums->commission - $settled, 2);
        $balance    = round($earned - $commission - $paidOut - $pending, 2);

        return [
            'upcoming'       => round((float) $sums->upcoming, 2),
            'earned'         => $earned,
            'commission_due' => $commission,
            'paid_out'       => $paidOut,
            'pending_payout' => $pending,
            'balance'        => $balance,
            'available'      => max(0.0, $balance),
            'owes'           => max(0.0, -$balance),
        ];
    }

    public static function requestPayout(User $user, float $amount, string $method, string $account): TripPayout
    {
        return DB::transaction(function () use ($user, $amount, $method, $account) {
            // Requests of one organizer queue here, so the same money is never requested twice.
            User::whereKey($user->id)->lockForUpdate()->first();

            $available = self::of($user->id)['available'];
            if (round($amount, 2) > $available) {
                throw new TripActionException(__('You can withdraw at most ৳:amount now.', ['amount' => number_format($available, 2)]));
            }

            return TripPayout::create([
                'user_id' => $user->id, 'amount' => round($amount, 2), 'method' => $method, 'account_details' => $account, 'status' => 'pending',
            ]);
        });
    }
}
