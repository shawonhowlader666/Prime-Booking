<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Payout;
use App\Models\User;
use App\Notifications\PayoutStatusChanged;
use Illuminate\Support\Facades\Log;

/** Tells the vendor when a payout is paid or rejected. */
class PayoutObserver
{
    public function updated(Payout $payout): void
    {
        if (!$payout->wasChanged('status') || !in_array($payout->status, ['paid', 'rejected'], true)) {
            return;
        }

        try {
            $vendor = $payout->vendor_id ? User::find($payout->vendor_id) : null;
            if ($vendor && filter_var($vendor->email, FILTER_VALIDATE_EMAIL)) {
                $vendor->notify(new PayoutStatusChanged($payout));
            }
        } catch (\Throwable $e) {
            Log::warning("Payout e-mail failed for payout {$payout->id}: " . $e->getMessage());
        }
    }
}
