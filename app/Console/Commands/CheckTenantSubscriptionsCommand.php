<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Services\AuditService;
use Illuminate\Console\Command;

class CheckTenantSubscriptionsCommand extends Command
{
    protected $signature = 'pms:check-subscriptions';

    protected $description = 'Mark hotels whose subscription has ended as expired';

    public function handle(): int
    {
        $expired = 0;
        Hotel::whereIn('subscription_status', ['ACTIVE', 'TRIAL'])->whereNull('archived_at')
            ->where('subscription_expires_at', '<', now())->eachById(function (Hotel $hotel) use (&$expired) {
                $old = $hotel->only('subscription_status');
                $hotel->update(['subscription_status' => 'EXPIRED']);
                AuditService::log($hotel->id, 'SUBSCRIPTION_EXPIRED', $hotel, $old, $hotel->only('subscription_status'));
                $this->warn("Expired: {$hotel->name} [{$hotel->code}]");
                $expired++;
            });
        $soon = Hotel::whereIn('subscription_status', ['ACTIVE', 'TRIAL'])->whereNull('archived_at')
            ->whereBetween('subscription_expires_at', [now(), now()->addDays(7)])->count();
        $this->info("Newly expired: {$expired}. Ending within 7 days: {$soon}.");

        return self::SUCCESS;
    }
}
