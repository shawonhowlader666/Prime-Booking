<?php

declare(strict_types=1);

namespace App\Services\Staff;

use App\Models\ActivityLog;
use App\Models\StaffMember;
use App\Models\StaffRole;
use App\Models\User;
use App\Services\Auth\AdminAccess;
use App\Services\Auth\TwoFactorService;
use App\Services\User\AccountModerationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The login side of a staff member: who may give it, change it and take it away.
 *
 * Taking a login away turns the account back into an ordinary customer account and ends
 * its sessions, so every existing "is this an admin?" check in the site refuses it at once.
 */
class StaffAccounts
{
    public function __construct(
        private readonly AccountModerationService $moderation,
        private readonly TwoFactorService $twoFactor,
    ) {
    }

    /**
     * May $actor change the login of this person (role, password, on/off)? Never your own,
     * never a Super Admin's, and never someone who can do more than you.
     */
    public function mayManage(User $actor, StaffMember $member): bool
    {
        if ($member->user_id !== null && ($member->user_id === $actor->id || $member->user?->isSuperAdmin())) {
            return false;
        }
        if ($actor->isSuperAdmin()) {
            return true;
        }

        return AdminAccess::can($actor, 'staff-access.edit')
            && ! $member->role?->full_access
            && AdminAccess::covers($actor, $member->permissions());
    }

    public function mayGiveRole(User $actor, StaffRole $role): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        return AdminAccess::can($actor, 'staff-access.edit') && ! $role->full_access && AdminAccess::covers($actor, $role->permissionList());
    }

    /**
     * Give a login: a new account, or an existing administrator account without a staff record.
     *
     * @param array{email:string,password:?string,user_id:?int} $login
     */
    public function giveLogin(StaffMember $member, StaffRole $role, array $login, User $actor): User
    {
        return DB::transaction(function () use ($member, $role, $login, $actor): User {
            if ($member->user_id !== null) {
                $user = $member->user;
                if ($user === null) {
                    throw ValidationException::withMessages(['email' => 'The old account of this person no longer exists.']);
                }
                // Coming back after the login was taken away: same account, new password.
                $user->restore();
                $user->forceFill(['email' => $login['email'], 'role' => 'admin', 'status' => 'active', 'suspended_until' => null]);
                if ($login['password']) {
                    $user->forceFill(['password' => $login['password'], 'must_change_password' => true]);
                }
                $user->save();
            } elseif ($login['user_id']) {
                $user = User::whereKey($login['user_id'])->where('role', 'admin')->whereDoesntHave('staffMember')->lockForUpdate()->first();
                if (! $user || ! $actor->isSuperAdmin() || $user->is($actor)) {
                    throw ValidationException::withMessages(['user_id' => 'That administrator account cannot be linked.']);
                }
            } else {
                $user = new User(['name' => $member->name, 'email' => $login['email'], 'phone' => $member->phone, 'status' => 'active']);
                $user->forceFill([
                    'role' => 'admin', 'password' => $login['password'], 'must_change_password' => true, 'email_verified_at' => now(),
                ])->save();
            }

            $member->forceFill(['user_id' => $user->id, 'staff_role_id' => $role->id, 'email' => $user->email])->save();
            $member->setRelation('user', $user);

            $this->log('staff_login_given', $member, "Gave {$member->name} ({$user->email}) a panel login as {$role->name}");

            return $user;
        });
    }

    /** @param list<string> $permissions the ticks this person should end up with */
    public function setRole(StaffMember $member, StaffRole $role, array $permissions, User $actor): void
    {
        $wanted = AdminAccess::clean($permissions);
        $base   = $role->permissionList();
        $before = $member->permissions();

        // Only what the actor holds may be added; removing is always allowed.
        if (! $actor->isSuperAdmin() && ! AdminAccess::covers($actor, array_values(array_diff($wanted, $base)))) {
            throw ValidationException::withMessages(['permissions' => 'You cannot give a permission you do not have yourself.']);
        }

        $member->forceFill([
            'staff_role_id'     => $role->id,
            'permission_grants' => array_values(array_diff($wanted, $base)) ?: null,
            'permission_denies' => array_values(array_diff($base, $wanted)) ?: null,
        ])->save();

        $added   = array_diff($wanted, $before);
        $removed = array_diff($before, $wanted);
        $this->log('staff_access_changed', $member, "Access of {$member->name}: role {$role->name}"
            . ($added ? '; added ' . implode(', ', $added) : '') . ($removed ? '; removed ' . implode(', ', $removed) : ''));
    }

    public function resetPassword(StaffMember $member, string $password): void
    {
        $member->user->forceFill(['password' => $password, 'must_change_password' => true])->save();
        $this->moderation->signOutEverywhere($member->user);
        $this->log('staff_password_reset', $member, "Reset the password of {$member->name} ({$member->user->email})");
    }

    public function resetTwoFactor(StaffMember $member): void
    {
        $this->twoFactor->disable($member->user);
        $this->moderation->signOutEverywhere($member->user);
        $this->log('staff_2fa_reset', $member, "Turned off two-step sign-in of {$member->name} ({$member->user->email})");
    }

    public function signOut(StaffMember $member): void
    {
        $this->moderation->signOutEverywhere($member->user);
        $this->log('staff_signed_out', $member, "Signed {$member->name} out of every device");
    }

    public function takeLogin(StaffMember $member, string $why = 'login turned off'): void
    {
        if (! $member->hasLogin()) {
            return;
        }
        DB::transaction(function () use ($member, $why): void {
            $member->user->forceFill(['role' => 'customer'])->save();
            $this->moderation->signOutEverywhere($member->user);
            $this->log('staff_login_taken', $member, "Took the panel login of {$member->name} ({$member->user->email}) away: {$why}");
        });
    }

    public function log(string $action, ?StaffMember $member, string $description): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(), 'user_name' => auth()->user()?->name ?? 'System', 'action' => $action,
            'model_type' => 'StaffMember', 'model_id' => $member?->id, 'description' => $description, 'ip_address' => request()->ip(),
        ]);
    }
}
