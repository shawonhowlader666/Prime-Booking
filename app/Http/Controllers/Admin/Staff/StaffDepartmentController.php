<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffDepartment;
use App\Services\Staff\StaffAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffDepartmentController extends Controller
{
    public function __construct(private readonly StaffAccounts $accounts)
    {
    }

    public function index(): View
    {
        return view('admin.staff.departments', [
            'departments' => StaffDepartment::withCount(['members' => fn ($q) => $q->where('status', 'active')])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $department = StaffDepartment::create($this->validated($request));
        $this->accounts->log('staff_department_created', null, "Created department {$department->name}");

        return back()->with('success', "Department {$department->name} added.");
    }

    public function update(Request $request, int $department): RedirectResponse
    {
        $department = StaffDepartment::findOrFail($department);
        $department->update($this->validated($request, $department));
        $this->accounts->log('staff_department_updated', null, "Changed department {$department->name}");

        return back()->with('success', "Department {$department->name} saved.");
    }

    public function destroy(int $department): RedirectResponse
    {
        $department = StaffDepartment::findOrFail($department);
        if ($count = $department->members()->withTrashed()->count()) {
            return back()->with('error', "{$count} staff record(s) belong to {$department->name}. Move them first.");
        }
        $department->delete();
        $this->accounts->log('staff_department_deleted', null, "Deleted department {$department->name}");

        return back()->with('success', "Department {$department->name} deleted.");
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?StaffDepartment $department = null): array
    {
        return $request->validate([
            'name'        => ['required', 'string', 'max:80', Rule::unique('staff_departments')->ignore($department?->id)],
            'description' => 'nullable|string|max:255',
        ]);
    }
}
