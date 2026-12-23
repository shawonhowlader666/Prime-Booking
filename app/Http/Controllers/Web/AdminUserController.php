<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\HotelRole;
use App\Models\User;
use App\Services\AuditService;
use App\Support\AccessControl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Staff accounts and roles of one hotel. */
class AdminUserController extends Controller
{
    public function __construct(private readonly AccessControl $access) {}

    public function index(Request $request): View
    {
        return view('pages.staff', [
            'users' => User::orderByDesc('is_active')->orderBy('name')->get(),
            'roles' => $this->access->roles($this->hotelId()),
            'assignable' => $this->access->assignableRoles($request->user()),
            'access' => $this->access,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => ['required', $this->assignable($request)],
            'phone' => 'nullable|string|max:30',
            'password' => ['required', 'string', Password::defaults()],
        ]);

        $user = User::create([
            'hotel_id' => $this->hotelId(),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'is_active' => true,
        ]);
        AuditService::log($user->hotel_id, 'STAFF_CREATED', $user);

        return redirect()->route('admin.users')->with('success', __(':name added.', ['name' => $user->name]));
    }

    public function rolePermission(Request $request): View
    {
        $roles = $this->access->roles($this->hotelId());
        $key = (string) $request->query('role', 'MANAGER');

        return view('pages.role-permission', [
            'counts' => User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role'),
            'roles' => $roles,
            'current' => $roles[$key] ?? $roles['MANAGER'],
            'permissions' => collect(config('pms.permissions'))
                ->map(fn (array $p, string $name) => ['name' => $name, 'module' => config("pms.modules.{$p[0]}"), 'label' => $p[1]])
                ->groupBy('module'),
        ]);
    }

    public function saveRolePermission(Request $request): RedirectResponse
    {
        $roles = $this->access->roles($this->hotelId());
        $validated = $request->validate([
            'role' => ['required', Rule::in(array_diff(array_keys($roles), ['HOTEL_OWNER']))],
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::in(array_keys(config('pms.permissions')))],
        ], ['role.in' => 'The owner role always has full access.']);

        $role = $roles[$validated['role']];
        $this->assertMayGrant($request, $role, $validated['permissions'] ?? []);
        $this->saveRole($role['key'], $role['name'], $role['description'], $validated['permissions'] ?? []);

        return redirect()->route('admin.role.permission', ['role' => $role['key']])->with('success', __('Permissions of :name saved.', ['name' => $role['name']]));
    }

    public function createRole(Request $request): RedirectResponse
    {
        $validated = $request->validate(['name' => 'required|string|max:60', 'description' => 'nullable|string|max:255']);
        $key = substr(strtoupper(Str::slug($validated['name'], '_')), 0, 30);

        if ($key === '' || $key === 'SUPERADMIN' || isset($this->access->roles($this->hotelId())[$key])) {
            return back()->withErrors(['name' => 'A role with this name already exists or the name cannot be used.'])->withInput();
        }
        $this->saveRole($key, $validated['name'], $validated['description'] ?? null, ['dashboard.view']);

        return redirect()->route('admin.role.permission', ['role' => $key])->with('success', __('Role :name created. Now choose what it can do.', ['name' => $validated['name']]));
    }

    public function destroyRole(string $key): RedirectResponse
    {
        $role = HotelRole::where('key', $key)->firstOrFail();
        if (User::where('role', $key)->exists() && ! array_key_exists($key, config('pms.roles'))) {
            return back()->withErrors(['role' => __('Give the staff with the role :name another role first.', ['name' => $role->name])]);
        }
        $role->delete();
        $this->access->forget($this->hotelId());
        AuditService::log($this->hotelId(), 'ROLE_REMOVED', $role);

        return back()->with('success', __('Role :name removed.', ['name' => $role->name]));
    }

    public function saveRoleAssign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|tenant_exists:users',
            'role' => ['required', $this->assignable($request)],
        ]);
        $user = $this->manageable($request, (int) $validated['user_id']);
        $old = ['role' => $user->role];

        $this->keepOneOwner($user, $validated['role']);
        $user->update(['role' => $validated['role']]);
        AuditService::log($user->hotel_id, 'STAFF_ROLE_CHANGED', $user, $old, ['role' => $user->role]);

        return redirect()->back()->with('success', 'Saved.');
    }

    public function toggleStatus(int $id, Request $request): RedirectResponse
    {
        $user = $this->manageable($request, $id);
        if ($user->is_active) {
            $this->keepOneOwner($user);
            $this->signOutEverywhere($user);
        }
        $user->update(['is_active' => ! $user->is_active]);
        AuditService::log($user->hotel_id, $user->is_active ? 'STAFF_ENABLED' : 'STAFF_DISABLED', $user);

        return redirect()->back()->with('success', __(':name saved.', ['name' => $user->name]));
    }

    public function destroy(int $id, Request $request): RedirectResponse
    {
        $user = $this->manageable($request, $id);
        $this->keepOneOwner($user);
        AuditService::log($user->hotel_id, 'STAFF_REMOVED', $user);
        $this->signOutEverywhere($user);
        $user->delete();

        return redirect()->back()->with('success', __(':name removed.', ['name' => $user->name]));
    }

    private function assignable(Request $request): In
    {
        return Rule::in(array_keys($this->access->assignableRoles($request->user())));
    }

    private function manageable(Request $request, int $id): User
    {
        $user = User::findOrFail($id);
        abort_unless($this->access->canManage($request->user(), $user), 403, 'You cannot change this account.');

        return $user;
    }

    /** The hotel must always have an active owner, or nobody could manage it. */
    private function keepOneOwner(User $user, ?string $newRole = null): void
    {
        if ($user->role === 'HOTEL_OWNER' && $newRole !== 'HOTEL_OWNER') {
            abort_unless(User::where('role', 'HOTEL_OWNER')->where('is_active', true)->whereKeyNot($user->id)->exists(),
                422, 'The hotel needs at least one active owner.');
        }
    }

    private function assertMayGrant(Request $request, array $role, array $permissions): void
    {
        $actor = $request->user();
        $own = $this->access->permissionsFor($this->hotelId(), $actor->role);
        abort_if($actor->role !== 'HOTEL_OWNER' && ($role['key'] === $actor->role || array_diff([...$permissions, ...$role['permissions']], $own) !== []),
            403, 'You can only change roles that have less access than yours.');
    }

    private function saveRole(string $key, string $name, ?string $description, array $permissions): void
    {
        $old = $this->access->roles($this->hotelId())[$key]['permissions'] ?? [];
        $role = HotelRole::updateOrCreate(
            ['hotel_id' => $this->hotelId(), 'key' => $key],
            ['name' => $name, 'description' => $description, 'permissions' => array_values($permissions)],
        );
        $this->access->forget($this->hotelId());
        AuditService::log($this->hotelId(), 'ROLE_PERMISSIONS_SAVED', $role, ['permissions' => $old]);
    }

    private function signOutEverywhere(User $user): void
    {
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }
}
