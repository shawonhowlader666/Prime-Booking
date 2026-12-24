<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\User\AccountModerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** The vendors: who they are, whether they can sign in, and which menus their panel has. */
class TenantManagementController extends Controller
{
    public const PLANS = ['Starter', 'Pro Partner', 'Enterprise'];

    public function __construct(private readonly AccountModerationService $moderation)
    {
    }

    public function index(Request $request)
    {
        $state   = (string) $request->string('status');
        $banned  = fn ($u) => $u->where(fn ($q) => $q->where('status', 'banned')->orWhere('suspended_until', '>', now()));
        $working = fn ($u) => $u->where('status', '!=', 'banned')->where(fn ($q) => $q->whereNull('suspended_until')->orWhere('suspended_until', '<=', now()));

        $query = $state === 'deleted'
            ? Tenant::withTrashed()->where(fn ($q) => $q->whereNotNull('deleted_at')->orWhereHas('user', fn ($u) => $u->onlyTrashed()))
            : Tenant::listed();
        match ($state) {
            'working'  => $query->whereHas('user', $working),
            'banned'   => $query->whereHas('user', $banned),
            'no-login' => $query->whereNull('user_id'),
            default    => null,
        };

        $tenants = panel_search($query->with('user'), ['name', 'owner_name', 'email', 'phone'])
            ->withCount(['properties', 'rooms'])->withAvg('properties', 'commission_rate')
            ->latest()->paginate(per_page())->withQueryString();

        $stats = [
            'total'    => Tenant::listed()->count(),
            'working'  => Tenant::listed()->whereHas('user', $working)->count(),
            'banned'   => Tenant::listed()->whereHas('user', $banned)->count(),
            'no_login' => Tenant::listed()->whereNull('user_id')->count(),
        ];
        $defaultRate = AccountingService::defaultCommissionRate();

        return view('admin.tenants.index', compact('tenants', 'stats', 'state', 'defaultRate'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'email'    => ['required', 'email', 'max:255', 'unique:tenants,email', ...($request->filled('password') ? ['unique:users,email'] : [])],
            'password' => ['nullable', 'string', Password::defaults()],
        ]);

        $tenant = DB::transaction(function () use ($data) {
            $tenant = Tenant::create(collect($data)->except('password')->all() + ['status' => 'active']);
            if (! empty($data['password'])) {
                $this->makeLogin($tenant, $data['password']);
            }

            return $tenant;
        });
        $this->log('created', $tenant, "Vendor {$tenant->email} added" . (empty($data['password']) ? ' without a login' : ' with a login'));

        return back()->with('success', empty($data['password'])
            ? "{$tenant->name} added. Use \"Create login\" in its menu when they should sign in."
            : "{$tenant->name} added. They can sign in now with {$tenant->email}.");
    }

    public function update(Request $request, $id)
    {
        $tenant = Tenant::with('user')->findOrFail($id);
        $user   = $tenant->user;
        $data   = $request->validate($this->rules() + [
            'email'     => ['required', 'email', 'max:255', Rule::unique('tenants', 'email')->ignore($tenant->id), ...($user ? [Rule::unique('users', 'email')->ignore($user->id)] : [])],
            'apply_all' => 'nullable|boolean',
        ]);

        // A new e-mail hands the login to whoever sets it: the same rule as in the user directory.
        if ($user && strcasecmp($data['email'], (string) $user->email) !== 0 && ! $request->user()->isSuperAdmin()) {
            return back()->withInput()->with('error', 'Only a Super Admin can change the sign-in e-mail of a vendor.');
        }

        $old = $user?->email;
        DB::transaction(function () use ($tenant, $user, $data) {
            $tenant->update(collect($data)->except('apply_all')->all());
            $user?->update(['name' => $data['owner_name'] ?? null ?: $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null]);
            if (! empty($data['apply_all']) && $user) {
                $tenant->properties()->update(['commission_rate' => $data['commission_rate']]);
            }
        });
        $this->log('updated', $tenant, "Vendor {$tenant->email} changed"
            . ($user && $old !== $user->email ? " (sign-in e-mail {$old} → {$user->email})" : '')
            . (! empty($data['apply_all']) ? " ({$data['commission_rate']}% set on all hotels)" : ''));

        return back()->with('success', 'Vendor saved.');
    }

    /** Super admin: a new password for the vendor, or the first one when there is no login yet. */
    public function password(Request $request, $id)
    {
        $tenant = Tenant::with('user')->findOrFail($id);
        $data   = $request->validate(['password' => ['required', 'string', Password::defaults()]]);

        if ($tenant->user === null) {
            if (User::withTrashed()->where('email', $tenant->email)->exists()) {
                return back()->with('error', "{$tenant->email} already belongs to another account. Make that account a vendor in the User Directory, or use another e-mail here.");
            }
            DB::transaction(fn () => $this->makeLogin($tenant, $data['password']));
            $this->log('created', $tenant, "Login made for vendor {$tenant->email}");

            return back()->with('success', "{$tenant->name} can sign in now with {$tenant->email}.");
        }

        abort_unless($tenant->user->isVendor() && ! $tenant->user->trashed(), 404);
        $tenant->user->update(['password' => Hash::make($data['password'])]);
        $this->moderation->signOutEverywhere($tenant->user);
        $this->log('updated', $tenant, "New password set for vendor {$tenant->user->email} by staff");

        return back()->with('success', 'The new password works now; older sign-ins are closed.');
    }

    /** Ban or allow again. The real account is stopped, not only this row. */
    public function toggleStatus(Request $request, $id)
    {
        $tenant = Tenant::with('user')->findOrFail($id);
        $user   = $tenant->user;
        if ($user === null) {
            return back()->with('error', 'This vendor has no login yet, so there is nothing to ban.');
        }
        if (! $user->isVendor() || ! $this->moderation->canModerate($request->user(), $user)) {
            return back()->with('error', 'You are not allowed to change this account.');
        }

        $blocked = $user->isBlocked();
        $blocked ? $this->moderation->activate($user) : $this->moderation->ban($user, $request->user(), $request->ip());
        $tenant->update(['status' => $blocked ? 'active' : 'suspended']);
        $this->log($blocked ? 'activated' : 'banned', $tenant, ($blocked ? 'Ban removed: ' : 'Banned: ') . "vendor {$user->email}");

        return back()->with('success', $blocked ? "{$tenant->name} can sign in again." : "{$tenant->name} is signed out and banned. Their hotels are off the site.");
    }

    public function menus($id)
    {
        $tenant = Tenant::with('user')->findOrFail($id);
        $groups = collect(config('vendor-menus'))->groupBy('group', true);

        return view('admin.tenants.menus', compact('tenant', 'groups'));
    }

    public function saveMenus(Request $request, $id)
    {
        $tenant = Tenant::findOrFail($id);
        $all    = array_keys(config('vendor-menus'));
        $data   = $request->validate(['menus' => 'nullable|array', 'menus.*' => ['string', Rule::in($all)]]);
        $off    = array_values(array_diff($all, $data['menus'] ?? []));

        $tenant->forceFill(['menus_off' => $off ?: null])->save();
        $this->log('updated', $tenant, "Menus of vendor {$tenant->email}: " . ($off ? 'off ' . implode(', ', $off) : 'all on'));

        return back()->with('success', 'Menus saved. The vendor sees the change on the next page.');
    }

    /** Leaves the list; bookings, ledger and payouts are kept and the vendor can be put back. */
    public function destroy($id)
    {
        $tenant = Tenant::with('user')->findOrFail($id);
        $user   = $tenant->user;
        if ($user && ! $user->trashed()) {
            if (! $user->isVendor() || ! $this->moderation->canModerate(auth()->user(), $user)) {
                return back()->with('error', 'You are not allowed to delete this account.');
            }
            if ($this->moderation->vendorHasUpcomingStays($user)) {
                return back()->with('error', "{$tenant->name} still has guests who will stay. Settle those bookings first, or ban the vendor.");
            }
            $this->moderation->archive($user);
        }
        $tenant->delete();
        $this->log('deleted', $tenant, "Vendor {$tenant->email} deleted (can be put back)");

        return back()->with('success', "{$tenant->name} deleted. You can put it back from \"Deleted\".");
    }

    public function restore($id)
    {
        $tenant = Tenant::withTrashed()->with('user')->findOrFail($id);
        $tenant->restore();
        if ($tenant->user?->trashed()) {
            $tenant->user->restore();
            $this->moderation->refreshPublicListings();
        }
        $this->log('restored', $tenant, "Vendor {$tenant->email} put back");

        return back()->with('success', "{$tenant->name} is back.");
    }

    private function rules(): array
    {
        return [
            'name'            => 'required|string|max:100',
            'owner_name'      => 'nullable|string|max:100',
            'phone'           => 'nullable|string|max:20',
            'saas_plan'       => 'required|string|max:100',
            'commission_rate' => 'required|numeric|min:0|max:100',
            'notes'           => 'nullable|string|max:5000',
        ];
    }

    /** User::saved links the new account to this row by its e-mail. */
    private function makeLogin(Tenant $tenant, string $password): void
    {
        User::create(['name' => $tenant->owner_name ?: $tenant->name, 'email' => $tenant->email, 'phone' => $tenant->phone, 'password' => Hash::make($password), 'role' => 'vendor', 'status' => 'active']);
    }

    private function log(string $action, Tenant $tenant, string $description): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(), 'user_name' => auth()->user()?->name ?? 'Admin', 'action' => $action,
            'model_type' => 'Tenant', 'model_id' => $tenant->id, 'description' => $description, 'ip_address' => request()->ip(),
        ]);
    }
}
