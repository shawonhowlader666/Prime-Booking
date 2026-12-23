<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Payout;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Booking;
use App\Models\Property;
use App\Models\ActivityLog;
use App\Services\User\AccountModerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    public function __construct(private readonly AccountModerationService $moderation) {}

    // ─── List Users ───────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = User::with(['bookings:id,user_id,total_price', 'socialAccounts'])->withCount(['bookings','properties'])->latest();

        if ($role = $request->role and $role !== 'all') {
            // "Admins" lists every staff account, the same accounts its counter card counts.
            $role === 'admin'
                ? $query->whereIn('role', ['admin', 'super_admin'])
                : $query->where('role', $role);
        }
        if ($status = $request->status and $status !== 'all') {
            match ($status) {
                'archived'  => $query->onlyTrashed(),
                'suspended' => $query->where('suspended_until', '>', now()),
                default     => $query->where('status', $status),
            };
        }
        if ($search = $request->search) {
            $query->where(fn($q) => $q
                ->where('name',  'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
            );
        }

        $users = $query->paginate(per_page(25))->withQueryString();

        $stats = [
            'total'     => User::count(),
            'admins'    => User::whereIn('role', ['admin','super_admin'])->count(),
            'vendors'   => User::where('role', 'vendor')->count(),
            'customers' => User::where('role', 'customer')->count(),
            'banned'    => User::where('status', 'banned')->count(),
            'suspended' => User::where('suspended_until', '>', now())->count(),
            'archived'  => User::onlyTrashed()->count(),
        ];

        return view('admin.users.index', compact('users', 'stats'));
    }

    // ─── User Detail ─────────────────────────────────────────────────────

    public function show($id)
    {
        $user     = User::withTrashed()->withCount(['bookings','properties'])->findOrFail($id);
        $bookings = Booking::with('property:id,name,city,primary_image')
            ->where('user_id', $id)
            ->latest()
            ->paginate(per_page(10))->withQueryString();
        $properties = Property::where('vendor_id', $id)->withCount('rooms')->latest()->get();
        $vendor360  = $user->isVendor() || $properties->isNotEmpty() ? $this->vendorOverview($user) : null;

        $wallet = \App\Models\UserReward::where('user_id', $user->id)->first();
        $rewards = [
            'balance'  => (int) ($wallet->points_balance ?? 0),
            'earned'   => (int) ($wallet->total_earned_points ?? 0),
            'redeemed' => (int) ($wallet->total_redeemed_points ?? 0),
            'pending'  => (int) \App\Models\RewardPointLot::where('user_id', $user->id)->where('status', \App\Models\RewardPointLot::PENDING)->sum('points'),
            'value'    => (float) app(\App\Services\RewardPointService::class)->getPointValueInBdt(),
            'history'  => \App\Models\RewardTransaction::where('user_id', $user->id)->latest('id')->limit(15)->get(),
        ];
        $vip = app(\App\Services\VIPLoyaltyService::class)->getUserTier($user);

        return view('admin.users.show', compact('user', 'bookings', 'properties', 'vendor360', 'rewards', 'vip'));
    }

    // ─── Create User ─────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role'     => 'required|in:customer,vendor,admin,super_admin',
            'phone'    => 'nullable|string|max:20',
        ]);

        $role = $request->role;
        if (in_array($role, ['admin', 'super_admin']) && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Only Super Admin can create administrative accounts.');
        }

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $role,
            'phone'    => $request->phone,
            'status'   => 'active',
        ]);

        $this->log('created', $user, "Created user account: {$user->email} (role: {$user->role})");

        return back()->with('success', "User \"{$user->name}\" created successfully.");
    }

    // ─── Ban User ─────────────────────────────────────────────────────────

    public function ban($id)
    {
        $user   = User::findOrFail($id);
        $reason = request()->validate(['reason' => 'nullable|string|max:500'])['reason'] ?? null;

        if (! $this->moderation->canModerate(auth()->user(), $user)) {
            return back()->with('error', 'Unauthorized to suspend this account.');
        }

        // Status, API tokens, every open web session, IP firewall and (for a vendor) public listings.
        $this->moderation->ban($user, auth()->user(), request()->ip(), $reason);
        $this->log('banned', $user, "BANNED user account: {$user->name} ({$user->email})" . ($reason ? " — Reason: {$reason}" : ''));

        return back()->with('success', "User \"{$user->name}\" has been banned successfully.");
    }

    // ─── Unban / Activate ─────────────────────────────────────────────────

    public function activate($id)
    {
        $user = User::findOrFail($id);

        if (! $this->moderation->canModerate(auth()->user(), $user)) {
            return back()->with('error', 'Unauthorized to modify this account.');
        }

        $this->moderation->activate($user);

        $this->log('activated', $user, "Activated user: {$user->email}");
        return back()->with('success', "User \"{$user->name}\" is now active.");
    }

    public function updateRole(Request $request, $id)
    {
        $request->validate([
            'role' => 'required|in:customer,vendor,admin,super_admin',
        ]);
        $targetRole = $request->input('role');
        $user = User::findOrFail($id);

        // Modifying or assigning admin/super_admin roles requires super_admin
        if (($targetRole === 'admin' || $targetRole === 'super_admin' || $user->isAdmin()) && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Only Super Admin can assign or alter administrative roles.');
        }

        // Prevent self-demotion if caller is super_admin
        if ($user->id === auth()->id() && $user->role === 'super_admin' && $targetRole !== 'super_admin') {
            return back()->with('error', 'Cannot demote the active Super Admin account.');
        }

        if ($user->isVendor() && $targetRole !== 'vendor' && $this->moderation->vendorHasUpcomingStays($user)) {
            return back()->with('error', "\"{$user->name}\" still has upcoming guest stays. Settle or reassign them before removing the vendor role.");
        }

        $this->moderation->changeRole($user, $targetRole);
        $this->log('updated_role', $user, "Changed role of {$user->email} to {$targetRole}");
        return back()->with('success', "User role updated to {$targetRole} successfully.");
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);
        if ($user->status === 'banned') {
            return $this->activate($id);
        } else {
            return $this->ban($id);
        }
    }

    // ─── Promote to Vendor ────────────────────────────────────────────────

    public function promoteVendor($id)
    {
        $user = User::findOrFail($id);
        if (! $this->moderation->canModerate(auth()->user(), $user)) {
            return back()->with('error', 'Only Super Admin can alter administrative accounts.');
        }
        $old  = $user->role;
        $this->moderation->changeRole($user, 'vendor');
        $this->log('promoted', $user, "Promoted {$user->email} from {$old} → vendor");
        return back()->with('success', "\"{$user->name}\" is now a Vendor.");
    }

    // ─── Demote to Customer ───────────────────────────────────────────────

    public function demote($id)
    {
        $user = User::findOrFail($id);

        if ($user->isAdmin()) {
            return back()->with('error', 'Cannot demote an admin to customer from here. Use Settings.');
        }
        if (! $this->moderation->canModerate(auth()->user(), $user)) {
            return back()->with('error', 'You are not allowed to change this account.');
        }
        if ($user->isVendor() && $this->moderation->vendorHasUpcomingStays($user)) {
            return back()->with('error', "\"{$user->name}\" still has upcoming guest stays. Settle or reassign them before demoting.");
        }

        // Their listings leave the public site automatically (Property::scopeActive).
        $this->moderation->changeRole($user, 'customer');
        $this->log('demoted', $user, "Demoted {$user->email} → customer");
        return back()->with('success', "\"{$user->name}\" is now a Customer.");
    }

    // ─── Update User ──────────────────────────────────────────────────────

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Security check: Only Super Admin can edit Super Admin or other Admin profiles
        if (($user->isSuperAdmin() || $user->role === 'admin') && !auth()->user()->isSuperAdmin() && auth()->id() !== $user->id) {
            return back()->with('error', 'Only Super Admin can update administrative profiles.');
        }

        $request->validate([
            'name'   => 'required|string|max:100',
            'email'  => 'required|email|unique:users,email,' . $id,
            'phone'  => 'nullable|string|max:20',
            'role'   => 'required|in:customer,vendor,admin,super_admin',
            'status'   => 'required|in:active,inactive,banned',
            'password' => ['nullable', 'string', Password::defaults()],
        ]);

        // A new e-mail or password hands the account to whoever sets it. That is the same power as
        // "sign in as this user", which only a super admin has, so it follows the same rule.
        $takesOverLogin = $request->filled('password') || strcasecmp((string) $request->input('email'), (string) $user->email) !== 0;
        if ($takesOverLogin && ! auth()->user()->isSuperAdmin() && auth()->id() !== $user->id) {
            return back()->withInput($request->except('password'))->with('error', 'Only a Super Admin can change another account\'s e-mail or password. Ask the user to use "Forgot password", or ask a Super Admin.');
        }

        $statusChanges = $request->input('status') !== $user->status;
        if ($statusChanges && ! $this->moderation->canModerate(auth()->user(), $user)) {
            return back()->withInput()->with('error', 'You are not allowed to change the status of this account.');
        }

        $roleToSet = $request->role;
        // Non-super-admins cannot elevate anyone to admin/super_admin
        if (in_array($roleToSet, ['admin', 'super_admin']) && !auth()->user()->isSuperAdmin()) {
            $roleToSet = $user->role;
        }

        if ($user->isVendor() && $roleToSet !== 'vendor' && $this->moderation->vendorHasUpcomingStays($user)) {
            return back()->withInput()->with('error', "\"{$user->name}\" still has upcoming guest stays. Settle or reassign them before removing the vendor role.");
        }
        $roleChanged = $roleToSet !== $user->role;

        // The same rules as the "Update User Role" button: nobody takes their own super-admin
        // role away, and the panel is never left without a super admin.
        if ($roleChanged && $user->isSuperAdmin()) {
            if ($user->id === auth()->id()) {
                return back()->withInput()->with('error', 'You cannot remove your own Super Admin role. Another Super Admin has to do it.');
            }
            if (! User::where('role', 'super_admin')->whereKeyNot($user->id)->where('status', 'active')->exists()) {
                return back()->withInput()->with('error', 'This is the only active Super Admin. Make another account Super Admin first.');
            }
        }

        $oldEmail        = $user->email;
        $passwordChanged = $request->filled('password');

        DB::transaction(function () use ($request, $user, $roleToSet, $passwordChanged): void {
            $user->update($request->only(['name', 'email', 'phone']) + ['role' => $roleToSet]);

            if ($passwordChanged) {
                $user->update(['password' => Hash::make($request->password)]);
            }
        });

        if ($roleChanged) {
            $this->moderation->refreshPublicListings();
        }

        // A move into or out of "banned" also ends sessions, revokes tokens and hides/restores listings.
        if ($statusChanges) {
            $this->moderation->applyStatus($user, $request->input('status'), auth()->user(), $request->ip());
        }

        // What was changed is written down: a new sign-in e-mail or password set by staff
        // gives access to the account, so the log must show who did it.
        $changes = array_filter([
            $user->email !== $oldEmail ? "sign-in e-mail {$oldEmail} → {$user->email}" : null,
            $passwordChanged ? 'password reset by staff' : null,
            $roleChanged ? "role → {$roleToSet}" : null,
            $statusChanges ? 'status → ' . $request->input('status') : null,
        ]);
        $this->log('updated', $user, "Updated user profile: {$user->email}" . ($changes ? ' (' . implode('; ', $changes) . ')' : ''));

        return back()->with('success', "User \"{$user->name}\" updated successfully.");
    }

    // ─── Delete User ─────────────────────────────────────────────────────

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own active administrator account.');
        }

        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Cannot delete Super Admin account.');
        }

        if ($user->isAdmin() && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Only Super Admin can delete admin accounts.');
        }

        // Security Guard: Prevent deleting vendors with active or upcoming reservations
        if ($user->isVendor()) {
            if ($this->moderation->vendorHasUpcomingStays($user)) {
                return back()->with('error', "Cannot delete vendor \"{$user->name}\" because their properties have active or upcoming guest reservations.");
            }
        }

        // Archived (soft deleted): bookings, ledger lines and payouts keep their owner; restorable.
        $name = $user->name;
        $this->moderation->archive($user);

        $this->log('deleted', $user, "Archived user: {$name} (ID: {$id})");

        return redirect()->route('admin.users.index')->with('success', "User \"{$name}\" archived. It can be restored from the Archived filter.");
    }

    // ─── Bulk Actions ─────────────────────────────────────────────────────

    public function bulkAction(Request $request)
    {
        $action  = $request->input('action');
        $userIds = $request->input('user_ids', []);

        if (empty($userIds) || !is_array($userIds)) {
            return back()->with('error', 'Please select at least one user to perform bulk action.');
        }

        $actor = auth()->user();

        // The same rule as the single-user actions: never yourself, never a Super Admin,
        // an Admin only by a Super Admin. Role changes and deletes never touch staff accounts
        // at all; those go through the dedicated role screen.
        $staffSafeAction = in_array($action, ['make_vendor', 'make_customer', 'delete'], true);
        $targetUsers = User::whereIn('id', array_map('intval', $userIds))->get()
            ->filter(fn (User $user) => $this->moderation->canModerate($actor, $user))
            ->reject(fn (User $user) => $staffSafeAction && $user->isAdmin())
            ->values();

        $count = $targetUsers->count();

        if ($count === 0) {
            return back()->with('error', 'No eligible users found for bulk action (your own account and administrative accounts are protected).');
        }

        switch ($action) {
            case 'ban':
                foreach ($targetUsers as $user) {
                    $this->moderation->ban($user, $actor, $request->ip());
                }
                $this->log('bulk_banned', null, "Bulk banned {$count} users");
                return back()->with('success', "{$count} users have been banned and blocked successfully.");

            case 'activate':
                foreach ($targetUsers as $user) {
                    $this->moderation->activate($user);
                }
                $this->log('bulk_activated', null, "Bulk activated {$count} users");
                return back()->with('success', "{$count} users have been activated successfully.");

            case 'make_vendor':
                $targetUsers->each(fn (User $user) => $user->forceFill(['role' => 'vendor'])->save());
                $this->moderation->refreshPublicListings();
                $this->log('bulk_promoted_vendor', null, "Bulk promoted {$count} users to Vendor");
                return back()->with('success', "{$count} users have been promoted to Vendor role.");

            case 'make_customer':
                [$protected, $movable] = $targetUsers->partition(fn (User $user) => $user->isVendor() && $this->moderation->vendorHasUpcomingStays($user));
                $movable->each(fn (User $user) => $user->forceFill(['role' => 'customer'])->save());
                $this->moderation->refreshPublicListings();
                $moved = $movable->count();
                $this->log('bulk_demoted_customer', null, "Bulk changed {$moved} users to Customer");
                if ($protected->isNotEmpty()) {
                    return back()->with('warning', "Changed {$moved} users. Vendors with upcoming guest stays were kept: " . $protected->pluck('name')->implode(', '));
                }
                return back()->with('success', "{$moved} users have been set to Customer role.");

            case 'delete':
                $deletedCount = 0;
                $blockedVendors = [];

                foreach ($targetUsers as $user) {
                    if ($user->isVendor()) {
                        if ($this->moderation->vendorHasUpcomingStays($user)) {
                            $blockedVendors[] = $user->name;
                            continue;
                        }
                    }

                    $this->moderation->archive($user);
                    $deletedCount++;
                }

                $this->log('bulk_deleted', null, "Bulk deleted {$deletedCount} user accounts");

                if (!empty($blockedVendors)) {
                    return back()->with('warning', "Deleted {$deletedCount} users. The following vendors were protected due to active reservations: " . implode(', ', $blockedVendors));
                }

                return back()->with('success', "{$deletedCount} user accounts deleted successfully.");

            default:
                return back()->with('error', 'Invalid bulk action specified.');
        }
    }

    // ─── Suspend (time-boxed) ─────────────────────────────────────────────

    public function suspend(Request $request, $id)
    {
        $data = $request->validate([
            'until'  => 'required|date|after:now|before:+2 years',
            'reason' => 'required|string|min:5|max:500',
        ]);
        $user = User::findOrFail($id);

        if (! $this->moderation->canModerate(auth()->user(), $user)) {
            return back()->with('error', 'Unauthorized to suspend this account.');
        }

        $until = Carbon::parse($data['until']);
        $this->moderation->suspend($user, $until, $data['reason']);
        $this->log('suspended', $user, "Suspended {$user->email} until {$until->toDayDateTimeString()} — Reason: {$data['reason']}");

        return back()->with('success', "\"{$user->name}\" is suspended until {$until->format('d M Y, h:i A')}.");
    }

    public function liftSuspension($id)
    {
        $user = User::findOrFail($id);
        if (! $this->moderation->canModerate(auth()->user(), $user)) {
            return back()->with('error', 'Unauthorized to modify this account.');
        }

        $this->moderation->liftSuspension($user);
        $this->log('suspension_lifted', $user, "Lifted suspension of {$user->email}");

        return back()->with('success', "Suspension of \"{$user->name}\" lifted.");
    }

    // ─── Restore an archived account ──────────────────────────────────────

    public function restore($id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        if ($user->isAdmin() && ! auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Only Super Admin can restore admin accounts.');
        }

        $user->restore();
        $this->moderation->refreshPublicListings();
        $this->log('restored', $user, "Restored archived user: {$user->email}");

        return back()->with('success', "\"{$user->name}\" restored.");
    }

    // ─── Sign in as user (support) ────────────────────────────────────────

    /**
     * Super Admin only: open the vendor or customer panel as that person, to see exactly
     * what they see. Never for staff or blocked accounts. Logged when it starts and ends.
     */
    public function impersonate(Request $request, $id)
    {
        $admin  = auth()->user();
        $target = User::findOrFail($id);

        if (! $admin->isSuperAdmin()) {
            return back()->with('error', 'Only Super Admin can sign in as another user.');
        }
        if ($target->isAdmin() || $target->is($admin)) {
            return back()->with('error', 'Staff accounts cannot be impersonated.');
        }
        if ($target->isBlocked()) {
            return back()->with('error', 'Lift the ban or suspension before signing in as this user.');
        }

        $this->log('impersonation_started', $target, "Signed in as {$target->email}");

        Auth::guard('web')->login($target);
        $request->session()->regenerate();
        $request->session()->put('impersonator_id', $admin->id);
        // Keep the user's own last-login record untouched by this support session.
        $request->session()->put('last_login_tracked_' . $target->id, true);

        return redirect($target->isVendor() ? route('vendor.dashboard') : url('/'));
    }

    // ─── Vendor 360 overview ──────────────────────────────────────────────

    private function vendorOverview(User $vendor): array
    {
        $bookings = Booking::whereHas('property', fn ($q) => $q->where('vendor_id', $vendor->id));

        // The same figures as the vendor's own statement.
        $finance = app(\App\Services\AccountingService::class)->getSingleVendorAccounting((int) $vendor->id);

        return [
            'properties'     => Property::where('vendor_id', $vendor->id)->count(),
            'live'           => Property::where('vendor_id', $vendor->id)->active()->count(),
            'bookings'       => (clone $bookings)->count(),
            'upcoming'       => $this->moderation->vendorHasUpcomingStays($vendor),
            'gross'          => $finance['gross_revenue'],
            'commission'     => $finance['commission_paid'],
            'earned'         => $finance['net_earnings'],
            'paid'           => $finance['payouts_paid'],
            'pending'        => $finance['payouts_pending'],
            'balance'        => $finance['withdrawable_balance'],
            'recentBookings' => (clone $bookings)->with('property:id,name')->latest()->limit(10)->get(),
            'recentPayouts'  => Payout::where('vendor_id', $vendor->id)->latest()->limit(5)->get(),
        ];
    }

    // ─── Audit Helper ─────────────────────────────────────────────────────

    /**
     * Super admin: limit an admin account to some panel sections, or give it the whole panel.
     * An empty selection with "limit" on leaves the account with the dashboard only.
     */
    public function updateSections(Request $request, $id)
    {
        $keys = array_keys(\App\Services\Auth\AdminAccess::sections());

        $validated = $request->validate([
            'limit'      => 'required|boolean',
            'sections'   => 'nullable|array',
            'sections.*' => ['string', \Illuminate\Validation\Rule::in($keys)],
        ]);

        $user = User::findOrFail($id);

        if ($user->role !== 'admin') {
            return back()->with('error', 'Section access applies to admin accounts only. A super admin always has the whole panel.');
        }

        $sections = $validated['limit'] ? array_values(array_unique($validated['sections'] ?? [])) : null;

        $user->forceFill(['admin_sections' => $sections === null ? null : json_encode($sections)])->save();

        $this->log('updated_admin_sections', $user, $sections === null
            ? "Gave {$user->email} access to the whole admin panel"
            : "Limited {$user->email} to admin sections: " . (implode(', ', $sections) ?: 'dashboard only'));

        return back()->with('success', $sections === null
            ? "{$user->name} can open the whole admin panel."
            : "{$user->name} is limited to " . count($sections) . ' section(s).');
    }

    private function log(string $action, ?User $target, string $description): void
    {
        try {
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'user_name'   => auth()->user()?->name ?? 'Admin',
                'action'      => $action,
                'model_type'  => 'User',
                'model_id'    => $target?->id,
                'description' => $description,
                'ip_address'  => request()->ip(),
            ]);
        } catch (\Exception $e) {}
    }
}
