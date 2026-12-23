<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Models\ActivityLog;
use App\Models\BannedIp;
use App\Models\Booking;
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

    public function ban(User $target, User $actor, ?string $actorIp = null, ?string $reason = null): void
    {
        $alreadyBanned = $target->isBanned();

        DB::transaction(function () use ($target, $actor, $actorIp, $reason): void {
            $target->forceFill(['status' => 'banned', 'moderation_reason' => $reason ?? $target->moderation_reason])->save();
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
            $target->forceFill(['status' => 'active', 'suspended_until' => null, 'moderation_reason' => null])->save();
            BannedIp::where('user_id', $target->id)->delete();
        });
        \Illuminate\Support\Facades\Cache::forget('pb_banned_ips');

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

    /**
     * Suspend an account until a date: it is signed out everywhere, cannot sign back in,
     * and (for a vendor) its listings leave the public site until the date passes.
     */
    public function suspend(User $target, \DateTimeInterface $until, string $reason): void
    {
        DB::transaction(function () use ($target, $until, $reason): void {
            $target->forceFill(['suspended_until' => $until, 'moderation_reason' => $reason])->save();
            $target->tokens()->delete();
            $this->endWebSessions($target);
        });

        if ($target->isVendor()) {
            $this->refreshPublicListings();
        }
    }

    public function liftSuspension(User $target): void
    {
        $target->forceFill(['suspended_until' => null, 'moderation_reason' => null])->save();

        if ($target->isVendor()) {
            $this->refreshPublicListings();
        }
    }

    /**
     * True when guests hold a confirmed or pending stay at one of the vendor's hotels that
     * has not ended yet. Such a vendor may not be demoted or archived: someone must honour it.
     */
    public function vendorHasUpcomingStays(User $vendor): bool
    {
        return Booking::whereHas('property', fn ($q) => $q->where('vendor_id', $vendor->id))
            ->whereIn('status', ['confirmed', 'pending'])
            ->where('check_out', '>=', now()->toDateString())
            ->exists();
    }

    /**
     * Change a role. Leaving the vendor role takes the vendor's listings off the site
     * (Property::scopeActive hides listings of a customer-owned account).
     */
    public function changeRole(User $target, string $role): void
    {
        $wasVendor = $target->isVendor();
        $target->forceFill(['role' => $role])->save();

        if ($wasVendor !== $target->isVendor()) {
            $this->refreshPublicListings();
        }
    }

    /**
     * Archive (soft delete) an account. Bookings, ledger lines and payouts keep their owner;
     * the person is signed out everywhere and their listings leave the site.
     */
    public function archive(User $target): void
    {
        DB::transaction(function () use ($target): void {
            $target->tokens()->delete();
            $this->endWebSessions($target);
            $target->delete();
        });

        $this->refreshPublicListings();
    }

    /** End every web session, "remember me" cookie and API token of the account. */
    public function signOutEverywhere(User $target): void
    {
        $target->tokens()->delete();
        $target->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)])->save();
        $this->endWebSessions($target);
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
            ['user_id' => $target->id, 'reason' => 'User Account Banned', 'banned_by' => $actor->id]
        );
        \Illuminate\Support\Facades\Cache::forget('pb_banned_ips');
    }

    /** Listing pages and counts are cached; a vendor's ban changes what guests may see. */
    public function refreshPublicListings(): void
    {
        Cache::flush();
    }
}
