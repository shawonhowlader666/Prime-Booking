<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\PayrollService;
use App\Support\AccessControl;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\DutyRoster;
use App\Models\EmployeeLeave;
use App\Models\Hotel;
use App\Models\Payroll;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class HrmsController extends Controller
{
    // 1. Employee Directory
    public function employees(Request $request): View
    {
        $hotel = $this->hotel();
        $departments = Department::where('is_active', true)->get();

        $employees = User::with('department')
            ->where('hotel_id', $hotel->id)
            ->when($request->filled('department_id'), fn($q) => $q->where('department_id', $request->department_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(fn($sub) => $sub->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
            })
            ->latest()
            ->paginate(12);

        return view('pages.employees-all', compact('hotel', 'employees', 'departments'));
    }

    public function createEmployee(Request $request, AccessControl $access): View
    {
        return $this->employeeForm($request, $access, new User(['joining_date' => today()->toDateString(), 'is_active' => true]));
    }

    public function editEmployee(Request $request, AccessControl $access, int $id): View
    {
        return $this->employeeForm($request, $access, User::findOrFail($id));
    }

    public function storeEmployee(Request $request, AccessControl $access): RedirectResponse
    {
        $data = $this->employeeData($request, $access);
        // Without a password the person gets a private link to choose one.
        $user = User::create([...$data, 'hotel_id' => $this->hotelId(), 'is_active' => true, 'password' => $data['password'] ?? Str::random(64)]);
        AuditService::log($user->hotel_id, 'STAFF_CREATED', $user);

        return redirect()->route('hrms.employees')->with('success', __(':name added.', ['name' => $user->name]))
            ->with('password_link', filled($data['password'] ?? null) ? null
                : $user->hotel->link('password.reset', ['token' => Password::broker()->createToken($user), 'email' => $user->email]));
    }

    public function updateEmployee(Request $request, AccessControl $access, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        // Someone with more power than the editor, or the editor's own pay, is out of reach.
        abort_unless($access->canManage($request->user(), $user) || $user->is($request->user()), 403);
        $data = $this->employeeData($request, $access, $user);
        if ($user->is($request->user())) {
            unset($data['role'], $data['salary']);
        }
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        if ($user->role === 'HOTEL_OWNER' && ($data['role'] ?? 'HOTEL_OWNER') !== 'HOTEL_OWNER'
            && ! User::where('role', 'HOTEL_OWNER')->where('is_active', true)->whereKeyNot($user->id)->exists()) {
            return back()->withErrors(['role' => 'The hotel needs at least one active owner.']);
        }
        $old = $user->toArray();
        $user->update($data);
        AuditService::log($user->hotel_id, 'STAFF_CHANGED', $user, $old);

        return redirect()->route('hrms.employees')->with('success', __(':name saved.', ['name' => $user->name]));
    }

    private function employeeForm(Request $request, AccessControl $access, User $employee): View
    {
        return view('pages.employee-form', [
            'employee' => $employee,
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'roles' => $access->assignableRoles($request->user()),
        ]);
    }

    private function employeeData(Request $request, AccessControl $access, ?User $user = null): array
    {
        $roles = array_keys($access->assignableRoles($request->user()));
        if ($user?->is($request->user())) {
            $roles[] = $user->role;
        }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => 'nullable|string|max:30',
            'role' => ['required', Rule::in($roles)],
            'department_id' => 'nullable|tenant_exists:departments',
            'designation' => 'nullable|string|max:100',
            'salary' => 'nullable|numeric|min:0|max:99999999',
            'joining_date' => 'nullable|date',
            'password' => ['nullable', 'string', PasswordRule::defaults()],
        ]);
        if (! $request->user()->can('payroll.manage') || ! isset($data['salary'])) {
            unset($data['salary']);
        }

        return $data;
    }

    // 2. Departments Management
    public function departments(Request $request): View
    {
        $hotel = $this->hotel();
        $departments = Department::withCount('employees')->with('head')->latest()->get();
        $staff = User::where('hotel_id', $hotel->id)->get();

        return view('pages.employees-departments', compact('hotel', 'departments', 'staff'));
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'head_user_id' => 'nullable|tenant_exists:users',
        ]);

        Department::create([
            'hotel_id' => $hotel->id,
            'name' => $validated['name'],
            'code' => $validated['code'] ?? strtoupper(substr($validated['name'], 0, 3)),
            'description' => $validated['description'] ?? null,
            'head_user_id' => $validated['head_user_id'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('hrms.departments')->with('success', 'Saved.');
    }

    // 3. Attendance Tracking
    public function attendance(Request $request): View
    {
        $hotel = $this->hotel();
        $date = $this->day($request);

        $attendances = Attendance::with('employee.department')
            ->where('hotel_id', $hotel->id)
            ->where('date', $date)
            ->get();

        $employees = User::where('hotel_id', $hotel->id)->where('is_active', true)->get();

        return view('pages.employees-attendance', compact('hotel', 'attendances', 'employees', 'date'));
    }

    public function recordAttendance(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'user_id' => 'required|tenant_exists:users',
            'date' => 'required|date',
            'clock_in' => 'nullable|date_format:H:i',
            'clock_out' => 'nullable|date_format:H:i',
            'status' => 'required|string|in:PRESENT,LATE,HALF_DAY,ABSENT,ON_LEAVE',
            'overtime_hours' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        Attendance::updateOrCreate(
            ['hotel_id' => $hotel->id, 'user_id' => $validated['user_id'], 'date' => $validated['date']],
            [
                'clock_in' => $validated['clock_in'] ?? null,
                'clock_out' => $validated['clock_out'] ?? null,
                'status' => $validated['status'],
                'overtime_hours' => $validated['overtime_hours'] ?? 0.00,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()->back()->with('success', 'Saved.');
    }

    // 4. Shifts & Duty Rostering
    public function shifts(Request $request): View
    {
        $hotel = $this->hotel();
        $shifts = Shift::withCount('rosters')->latest()->get();

        return view('pages.duty-shift-list', compact('hotel', 'shifts'));
    }

    public function storeShift(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|different:start_time',
        ]);

        Shift::create([
            'hotel_id' => $hotel->id,
            'name' => $validated['name'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'is_active' => true,
        ]);

        return redirect()->route('hrms.shifts')->with('success', 'Saved.');
    }

    public function roster(Request $request): View
    {
        $hotel = $this->hotel();
        $date = $this->day($request);

        $rosters = DutyRoster::with(['employee.department', 'shift'])
            ->where('hotel_id', $hotel->id)
            ->where('duty_date', $date)
            ->get();

        $employees = User::where('hotel_id', $hotel->id)->where('is_active', true)->get();
        $shifts = Shift::where('is_active', true)->get();

        return view('pages.duty-roster-list', compact('hotel', 'rosters', 'employees', 'shifts', 'date'));
    }

    public function assignRoster(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'user_id' => 'required|tenant_exists:users',
            'shift_id' => 'required|tenant_exists:shifts',
            'duty_date' => 'required|date',
            'status' => 'nullable|string|in:SCHEDULED,COMPLETED,SWAPPED,OFF',
            'notes' => 'nullable|string',
        ]);

        DutyRoster::updateOrCreate(
            ['hotel_id' => $hotel->id, 'user_id' => $validated['user_id'], 'duty_date' => $validated['duty_date']],
            [
                'shift_id' => $validated['shift_id'],
                'status' => $validated['status'] ?? 'SCHEDULED',
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()->back()->with('success', 'Saved.');
    }

    // 5. Leave Management
    public function leaves(Request $request): View
    {
        $hotel = $this->hotel();

        $leaves = EmployeeLeave::with(['employee.department', 'approvedBy'])
            ->where('hotel_id', $hotel->id)
            ->latest()
            ->paginate(15);

        $employees = User::where('hotel_id', $hotel->id)->where('is_active', true)->get();

        return view('pages.employees-leave', compact('hotel', 'leaves', 'employees'));
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'user_id' => 'required|tenant_exists:users',
            'leave_type' => 'required|string|in:CASUAL,SICK,ANNUAL,MATERNITY,UNPAID',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string',
        ]);

        $d1 = \Carbon\Carbon::parse($validated['start_date']);
        $d2 = \Carbon\Carbon::parse($validated['end_date']);
        $totalDays = $d1->diffInDays($d2) + 1;

        EmployeeLeave::create([
            'hotel_id' => $hotel->id,
            'user_id' => $validated['user_id'],
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_days' => $totalDays,
            'reason' => $validated['reason'] ?? null,
            'status' => 'PENDING',
        ]);

        return redirect()->route('hrms.leaves')->with('success', 'Saved.');
    }

    public function updateLeaveStatus(int $id, Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $leave = EmployeeLeave::where('hotel_id', $hotel->id)->where('id', $id)->firstOrFail();

        $validated = $request->validate([
            'status' => 'required|in:APPROVED,REJECTED',
        ]);

        abort_if($leave->user_id === $request->user()->id && $request->user()->role !== 'HOTEL_OWNER', 403, 'Someone else must decide on your leave.');

        $leave->status = $validated['status'];
        $leave->approved_by_user_id = $request->user()->id ?? null;
        $leave->save();

        return redirect()->back()->with('success', $validated['status'] === 'APPROVED' ? 'Leave approved.' : 'Leave rejected.');
    }

    // 6. Payroll & Payslips
    public function payrolls(Request $request): View
    {
        $request->validate(['month' => 'nullable|date_format:Y-m']);
        $month = $request->query('month', now()->format('Y-m'));

        return view('pages.payroll', [
            'month' => $month,
            'payrolls' => Payroll::with('employee.department')->where('month_year', $month)->get()->sortBy('employee.name'),
            'staffCount' => User::where('is_active', true)->count(),
        ]);
    }

    public function generatePayroll(Request $request, PayrollService $payroll): RedirectResponse
    {
        $data = $request->validate(['month_year' => 'required|date_format:Y-m|before_or_equal:'.now()->format('Y-m')]);
        $result = $payroll->draft($this->hotelId(), $data['month_year']);

        return redirect()->route('hrms.payroll', ['month' => $data['month_year']])
            ->with('success', __(':created salary rows made. Check them, then mark them paid.', ['created' => $result['created']]))
            ->with('warning', $result['without_salary'] ? __('No salary is set for: :names', ['names' => implode(', ', $result['without_salary'])]) : null);
    }

    public function updatePayroll(Request $request, PayrollService $service, Payroll $payroll): RedirectResponse
    {
        $data = $request->validate([
            'allowances' => 'required|numeric|min:0', 'overtime_amount' => 'required|numeric|min:0', 'deductions' => 'required|numeric|min:0',
            'loan_deduction' => 'nullable|numeric|min:0',
        ]);
        $service->adjust($payroll, (float) $data['allowances'], (float) $data['overtime_amount'], (float) $data['deductions'],
            isset($data['loan_deduction']) ? (float) $data['loan_deduction'] : null);

        return back()->with('success', 'Salary changed.');
    }

    public function payPayroll(Request $request, PayrollService $service, Payroll $payroll): RedirectResponse
    {
        $data = $request->validate(['payment_method' => 'required|in:CASH,BANK_TRANSFER,BKASH,NAGAD', 'transaction_reference' => 'nullable|string|max:100']);
        $service->markPaid($payroll, $data['payment_method'], $data['transaction_reference'] ?? null);

        return back()->with('success', 'Marked as paid.');
    }

    public function payrollReport(Request $request): View
    {
        $year = (int) ($request->validate(['year' => 'nullable|integer|between:2000,2100'])['year'] ?? now()->year);

        return view('pages.payroll-report', [
            'year' => $year,
            'months' => Payroll::where('month_year', 'like', $year.'-%')->groupBy('month_year')->orderBy('month_year')->toBase()
                ->selectRaw("month_year, COUNT(*) as people, SUM(base_salary) as base, SUM(allowances + overtime_amount) as extra, SUM(deductions) as cut, SUM(loan_deduction) as loan, SUM(net_salary) as net, SUM(CASE WHEN status = 'PAID' THEN net_salary ELSE 0 END) as paid")->get(),
        ]);
    }

    public function payslip(int $id, Request $request): View
    {
        $hotel = $this->hotel();
        $payroll = Payroll::with(['employee.department'])->where('hotel_id', $hotel->id)->where('id', $id)->firstOrFail();

        return view('pages.payroll-payslip', compact('hotel', 'payroll'));
    }

    private function day(Request $request): string
    {
        return $request->validate(['date' => 'nullable|date_format:Y-m-d'])['date'] ?? today()->toDateString();
    }
}
