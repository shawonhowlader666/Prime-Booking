<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Models\ActivityLog;
use App\Models\BannedIp;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The one place that decides who may moderate whom, and what banning or
 * re-activating an account actually does. Every admin entry point (single
 * ban, toggle, profile edit, bulk action) goes through here, so the rules
 * cannot drift apart again.
 *
 * Banning an account:
 *  - sets status = banned,
 *  - revokes every API token,
 *  - deletes every stored web session, so the user is signed out everywhere at once
 *    (EnsureAccountIsActive also signs out any session that is still in flight),
 *  - firewalls the user's last known IP (never a loopback or the acting admin's IP),
 *  - for a vendor: takes their listings off the public site (Property::scopeActive
 *    hides listings of banned vendors), so the page caches are flushed.
 */
class AccountModerationService
{
    /**
     * Whether $actor may ban, activate or change the role of $target.
     * Nobody moderates themselves or a Super Admin; only a Super Admin moderates an Admin.
     */
    public function canModerate(User $actor, User $target): bool
    {
        if ($actor->is($target) || $target->isSuperAdmin()) {
            return false;
        }

        return $target->role !== 'admin' || $actor->isSuperAdmin();
    }

    public function ban(User $target, User $actor, ?string $actorIp = null): void
    {
        $alreadyBanned = $target->isBanned();

        DB::transaction(function () use ($target, $actor, $actorIp): void {
            $target->forceFill(['status' => 'banned'])->save();
            $target->tokens()->delete();
            $this->endWebSessions($target);
            $this->firewallLastKnownIp($target, $actor, $actorIp);
        });

        if (! $alreadyBanned && $target->isVendor()) {
            $this->refreshPublicListings();
        }
    }

    public function activate(User $target): void
    {
        $wasBanned = $target->isBanned();

        DB::transaction(function () use ($target): void {
            $target->forceFill(['status' => 'active'])->save();
            BannedIp::where('user_id', $target->id)->delete();
        });

        if ($wasBanned && $target->isVendor()) {
            $this->refreshPublicListings();
        }
    }

    /**
     * Apply a status chosen in the admin edit form. Moving into or out of "banned"
     * runs the full ban / activate side effects; other changes are a plain update.
     */
    public function applyStatus(User $target, string $status, User $actor, ?string $actorIp = null): void
    {
        if ($status === $target->status) {
            return;
        }

        if ($status === 'banned') {
            $this->ban($target, $actor, $actorIp);
            return;
        }

        if ($target->isBanned()) {
            $this->activate($target);
        }

        $target->forceFill(['status' => $status])->save();
    }

    /** Remove every stored session of the user (database session driver only). */
    private function endWebSessions(User $target): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $target->id)
            ->delete();
    }

    private function firewallLastKnownIp(User $target, User $actor, ?string $actorIp): void
    {
        $targetIp = ActivityLog::where('user_id', $target->id)
            ->whereNotNull('ip_address')
            ->latest()
            ->value('ip_address');

        if (! $targetIp || in_array($targetIp, ['127.0.0.1', '::1', $actorIp], true)) {
            return;
        }

        BannedIp::firstOrCreate(
            ['ip_address' => $targetIp],
            ['user_id' => $target->id, 'reason' => 'User Account Banned', 'banned_by' => $actor->name]
        );
    }

    /** Listing pages and counts are cached; a vendor's ban changes what guests may see. */
    private function refreshPublicListings(): void
    {
        Cache::flush();
    }
}
