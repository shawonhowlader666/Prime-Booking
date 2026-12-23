<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffRole;
use App\Services\Auth\AdminAccess;
use App\Services\Staff\StaffAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Roles and their tick boxes. A change applies to everyone with the role at their next click. */
class StaffRoleController extends Controller
{
    public function __construct(private readonly StaffAccounts $accounts)
    {
    }

    public function index(): View
    {
        return view('admin.staff.roles.index', [
            'roles' => StaffRole::withCount(['members' => fn ($q) => $q->where('status', 'active')])->orderByDesc('full_access')->orderBy('name')->get(),
            'total' => count(AdminAccess::all()), 'groups' => AdminAccess::groups(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new StaffRole(['color' => '#1890ff', 'permissions' => []]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $role = StaffRole::create($data + ['slug' => $this->slug($data['name'])]);
        $this->accounts->log('staff_role_created', null, "Created role {$role->name} with " . count($role->permissionList()) . ' permissions');

        return redirect()->route('admin.staff-roles.index')->with('success', "Role {$role->name} created.");
    }

    public function edit(Request $request, int $role): View
    {
        return $this->form($request, StaffRole::withCount('members')->findOrFail($role));
    }

    public function update(Request $request, int $role): RedirectResponse
    {
        $role = $this->changeable($request, $role);
        $before = $role->permissionList();
        $role->update($this->validated($request, $role));
        $after = $role->permissionList();

        $this->accounts->log('staff_role_updated', null, "Changed role {$role->name}"
            . (($added = array_diff($after, $before)) ? '; added ' . implode(', ', $added) : '')
            . (($removed = array_diff($before, $after)) ? '; removed ' . implode(', ', $removed) : ''));

        return redirect()->route('admin.staff-roles.index')->with('success', "Role {$role->name} saved. It applies from everyone's next click.");
    }

    public function duplicate(int $role): RedirectResponse
    {
        $source = StaffRole::findOrFail($role);
        if (! AdminAccess::covers(auth()->user(), $source->permissionList())) {
            return back()->with('error', 'This role can do more than your own account.');
        }
        $name = $source->name . ' copy';
        for ($i = 2; StaffRole::where('name', $name)->exists(); $i++) {
            $name = "{$source->name} copy {$i}";
        }
        // A copy of the full administrator is an ordinary role with every box ticked.
        $copy = StaffRole::create([
            'name' => $name, 'slug' => $this->slug($name), 'description' => $source->description, 'color' => $source->color, 'permissions' => $source->permissionList(),
        ]);
        $this->accounts->log('staff_role_created', null, "Copied role {$source->name} as {$copy->name}");

        return redirect()->route('admin.staff-roles.edit', $copy->id)->with('success', 'Copy created. Rename it and change the ticks.');
    }

    public function reset(Request $request, int $role): RedirectResponse
    {
        $role = $this->changeable($request, $role);
        abort_unless($role->is_system && config("staff-roles.{$role->slug}"), 404);
        $defaults = StaffRole::defaultPermissions($role->slug);
        if (! AdminAccess::covers($request->user(), $defaults)) {
            return back()->with('error', 'The default of this role can do more than your own account.');
        }
        $role->update(['permissions' => $defaults]);
        $this->accounts->log('staff_role_updated', null, "Reset role {$role->name} to its default permissions");

        return back()->with('success', "Role {$role->name} is back to its default permissions.");
    }

    public function destroy(Request $request, int $role): RedirectResponse
    {
        $role = $this->changeable($request, $role);
        if ($role->is_system) {
            return back()->with('error', 'Ready-made roles cannot be deleted.');
        }
        if ($count = $role->members()->withTrashed()->count()) {
            return back()->with('error', "{$count} staff record(s) use this role. Give them another role first.");
        }
        $role->delete();
        $this->accounts->log('staff_role_deleted', null, "Deleted role {$role->name}");

        return redirect()->route('admin.staff-roles.index')->with('success', "Role {$role->name} deleted.");
    }

    private function form(Request $request, StaffRole $role): View
    {
        return view('admin.staff.roles.form', [
            'role' => $role, 'groups' => AdminAccess::groups(), 'held' => $role->permissionList(),
            'grantable' => array_values(array_filter(AdminAccess::all(), fn ($p) => AdminAccess::can($request->user(), $p))),
            'locked' => $role->full_access || ($role->exists && ! $this->mayChange($request, $role)),
        ]);
    }

    /** Never the full administrator, never your own role, never a role stronger than you. */
    private function mayChange(Request $request, StaffRole $role): bool
    {
        $actor = $request->user();
        if ($role->full_access) {
            return false;
        }

        return $actor->isSuperAdmin()
            || (AdminAccess::staffOf($actor)?->staff_role_id !== $role->id && AdminAccess::covers($actor, $role->permissionList()));
    }

    private function changeable(Request $request, int $id): StaffRole
    {
        $role = StaffRole::findOrFail($id);
        abort_unless($this->mayChange($request, $role), 403, 'You cannot change this role.');

        return $role;
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?StaffRole $role = null): array
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:80', Rule::unique('staff_roles')->ignore($role?->id)],
            'description'   => 'nullable|string|max:255',
            'color'         => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'permissions'   => 'required|array|min:1',
            'permissions.*' => 'string|max:80',
        ], ['permissions.required' => 'Tick at least one permission.']);

        $data['permissions'] = AdminAccess::clean($data['permissions']);
        if (! AdminAccess::covers($request->user(), $data['permissions'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['permissions' => 'You cannot give a permission you do not have yourself.']);
        }

        return $data;
    }

    private function slug(string $name): string
    {
        $base = $slug = Str::slug($name) ?: 'role';
        for ($i = 2; StaffRole::where('slug', $slug)->exists() || config("staff-roles.{$slug}"); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
