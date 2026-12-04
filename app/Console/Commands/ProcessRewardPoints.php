<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\RewardPointsExpiring;
use App\Services\RewardPointService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Daily reward-points housekeeping, in this order:
 *  1. release points from finished, paid (or checked-in) stays;
 *  2. warn guests whose points expire within the admin's notice window;
 *  3. expire points past their date;
 *  4. check that every wallet equals the sum of its usable lots.
 */
class ProcessRewardPoints extends Command
{
    protected $signature = 'rewards:process';

    protected $description = 'Release earned reward points after the stay, warn about and expire due points, and check wallets';

    public function handle(RewardPointService $rewards): int
    {
        $released = $rewards->releaseDuePoints();

        $warned = $rewards->warnExpiringPoints(function (User $user, int $points, Carbon $expiresAt) use ($rewards): bool {
            if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                return true; // nothing to send; do not look at these points again every day
            }
            $user->notify(new RewardPointsExpiring($points, $expiresAt, $rewards->convertPointsToBdt($points)));

            return true;
        });

        $expired = $rewards->expireDuePoints();

        $mismatches = $rewards->findWalletMismatches();
        if ($mismatches !== []) {
            Log::critical('Reward wallets out of step with their point lots', ['wallets' => array_slice($mismatches, 0, 50)]);
            $this->error(count($mismatches) . ' wallet(s) do not match their point lots. See the log.');
        }

        $this->info("Released {$released['points']} points on {$released['released']} stays. "
            . "Warned {$warned} guests. Expired {$expired['points']} points in {$expired['lots']} lots.");

        return $mismatches === [] ? self::SUCCESS : self::FAILURE;
    }
}
