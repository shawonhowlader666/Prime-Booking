<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Staff;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\StaffAttendance;
use App\Models\StaffDepartment;
use App\Models\StaffLeaveRequest;
use App\Models\StaffMember;
use App\Models\StaffRole;
use App\Models\User;
use App\Services\Auth\AdminAccess;
use App\Services\Staff\AttendanceBook;
use App\Services\Staff\LeaveDesk;
use App\Services\Staff\StaffAccounts;
use App\Services\Staff\WorkCalendar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Employee records: list, profile, joining, leaving. Login and ticks: StaffAccessController. */
class StaffController extends Controller
{
    public function __construct(private readonly StaffAccounts $accounts, private readonly WorkCalendar $calendar)
    {
    }

    public function index(Request $request): View
    {
        $staff = $this->filtered($request)->with(['role', 'department', 'user', 'manager:id,name'])->orderBy('name')->paginate(per_page(25))->withQueryString();
        $today = $this->calendar->today()->toDateString();

        $marks = StaffAttendance::whereDate('work_date', $today)->whereHas('member', fn ($q) => $q->working()->whereNull('deleted_at'))->pluck('status', 'staff_member_id');
        $stats = [
            'working' => StaffMember::working()->count(),
            'logins'  => StaffMember::working()->whereHas('user', fn ($q) => $q->where('role', 'admin')->whereNull('deleted_at'))->count(),
            'in'      => $marks->filter(fn ($s) => in_array($s, ['present', 'late', 'half_day'], true))->count(),
            'leave'   => $marks->filter(fn ($s) => $s === 'leave')->count(),
            'pending' => StaffLeaveRequest::where('status', 'pending')->count(),
        ];

        // Administrator accounts from before staff records existed still hold the whole panel.
        $unlinked = $request->user()->isSuperAdmin()
            ? User::where('role', 'admin')->whereDoesntHave('staffMember')->orderBy('name')->get(['id', 'name', 'email', 'role'])
            : collect();

        return view('admin.staff.index', [
            'staff' => $staff, 'stats' => $stats, 'marks' => $marks, 'unlinked' => $unlinked,
            'roles' => StaffRole::orderBy('name')->get(['id', 'name']), 'departments' => StaffDepartment::orderBy('name')->get(['id', 'name']),
            'accounts' => $this->accounts,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with(['role', 'department', 'user'])->orderBy('id');
        $this->accounts->log('staff_exported', null, 'Exported the staff list');

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Code', 'Name', 'Designation', 'Department', 'Role', 'Phone', 'E-mail', 'Type', 'Status', 'Joined', 'Left', 'Panel login', 'Last login']);
            foreach ($query->lazy(200) as $m) {
                fputcsv($out, csv_row([
                    $m->employee_code, $m->name, $m->designation, $m->department?->name, $m->role?->name, $m->phone, $m->email,
                    StaffMember::EMPLOYMENT_TYPES[$m->employment_type] ?? $m->employment_type, StaffMember::STATUSES[$m->status] ?? $m->status,
                    $m->joined_on->toDateString(), $m->left_on?->toDateString(), $m->hasLogin() ? 'Yes' : 'No', $m->user?->last_login_at?->toDateTimeString(),
                ]));
            }
            fclose($out);
        }, 'staff-' . $this->calendar->today()->toDateString() . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function create(Request $request): View
    {
        $member = new StaffMember(['joined_on' => $this->calendar->today()->toDateString(), 'weekly_off' => [5], 'shift_start' => '09:00', 'shift_end' => '18:00', 'employment_type' => 'full_time', 'salary_method' => 'cash']);

        $link = $request->user()->isSuperAdmin() && $request->integer('user')
            ? User::where('role', 'admin')->whereDoesntHave('staffMember')->find($request->integer('user'))
            : null;
        if ($link) {
            $member->forceFill(['name' => $link->name, 'email' => $link->email, 'phone' => $link->phone]);
        }

        return $this->form($request, $member, $link);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor  = $request->user();
        $data   = $this->validated($request);
        $member = new StaffMember($data);

        $wantsLogin = $request->boolean('give_login') && AdminAccess::can($actor, 'staff-access.edit');
        $login = $role = null;
        if ($wantsLogin) {
            $linking = $request->filled('link_user_id');
            $login = $request->validate([
                'staff_role_id' => 'required|exists:staff_roles,id',
                'link_user_id'  => 'nullable|integer',
                'login_email'   => [$linking ? 'nullable' : 'required', 'email', 'max:255', $linking ? 'string' : Rule::unique('users', 'email')],
                'password'      => [$linking ? 'nullable' : 'required', Password::min(8)->letters()->numbers()],
            ], ['login_email.unique' => 'This e-mail already has an account on the site. Use another e-mail for the staff login.']);
            $role = StaffRole::findOrFail($login['staff_role_id']);
            if (! $this->accounts->mayGiveRole($actor, $role)) {
                return back()->withInput($request->except('password'))->with('error', "You cannot give the role {$role->name}: it can do more than your own account.");
            }
        }

        DB::transaction(function () use ($member, $login, $role, $actor): void {
            // Codes are handed out one at a time.
            StaffDepartment::query()->orderBy('id')->lockForUpdate()->first();
            $member->employee_code ??= StaffMember::nextCode();
            $member->created_by = $actor->id;
            $member->status = 'active';
            $member->save();
            $this->accounts->log('staff_created', $member, "Added staff member {$member->name} ({$member->employee_code})");

            if ($login) {
                $this->accounts->giveLogin($member, $role, [
                    'email' => strtolower((string) ($login['login_email'] ?? '')), 'password' => $login['password'] ?? null,
                    'user_id' => isset($login['link_user_id']) ? (int) $login['link_user_id'] : null,
                ], $actor);
            }
        });

        $to = redirect()->route('admin.staff.show', $member->id)->with('success', "{$member->name} added as {$member->employee_code}.");

        return $login && ($login['password'] ?? null) && empty($login['link_user_id'])
            ? $to->with('credentials', ['email' => $member->email, 'password' => $login['password']])
            : $to;
    }

    public function show(Request $request, int $member, AttendanceBook $book, LeaveDesk $leave): View
    {
        $member = StaffMember::withTrashed()->with(['role', 'department', 'manager', 'user'])->findOrFail($member);
        $user   = $request->user();
        $month  = $this->calendar->today()->format('Y-m');

        $see = fn (string $permission) => AdminAccess::can($user, $permission);

        return view('admin.staff.show', [
            'member'     => $member,
            'mayManage'  => $this->accounts->mayManage($user, $member),
            'month'      => $month,
            'summary'    => $see('staff-attendance.view') ? $book->monthSummary($member, $month) : null,
            'attendance' => $see('staff-attendance.view') ? $member->attendances()->latest('work_date')->limit(31)->get() : null,
            'balances'   => $see('staff-leave.view') ? $leave->balances($member, $this->calendar->today()->year) : null,
            'leaves'     => $see('staff-leave.view') ? $member->leaveRequests()->with('type')->latest('from_date')->limit(20)->get() : null,
            'payslips'   => $see('staff-payroll.view') ? $member->payslips()->latest('month')->limit(24)->get() : null,
            'advances'   => $see('staff-payroll.view') ? $member->advances()->latest('given_on')->get() : null,
            'documents'  => $see('staff-documents.view') ? $member->documents()->latest()->get() : null,
            // What the person did, and what was done to their record.
            'activity'   => $see('activity-log.view') || $see('staff-access.view')
                ? ActivityLog::where(fn ($q) => $q->where(fn ($w) => $w->where('model_type', 'StaffMember')->where('model_id', $member->id))
                    ->when($member->user_id, fn ($w) => $w->orWhere('user_id', $member->user_id)))->latest('id')->limit(50)->get()
                : null,
            'zone'       => $this->calendar->zone(),
        ]);
    }

    public function edit(Request $request, int $member): View
    {
        return $this->form($request, StaffMember::with('user')->findOrFail($member));
    }

    public function update(Request $request, int $member): RedirectResponse
    {
        $member = StaffMember::with('user')->findOrFail($member);
        $data   = $this->validated($request, $member);

        // Somebody's own record: they may not raise their own salary or move themselves.
        if ($member->user_id === $request->user()->id && ! $request->user()->isSuperAdmin()) {
            $data = array_intersect_key($data, array_flip(['phone', 'address', 'emergency_name', 'emergency_phone', 'blood_group']));
        }

        // The sign-in address belongs to the login, not to the HR record.
        $emailChanges = $member->user_id !== null && array_key_exists('email', $data) && strtolower((string) $data['email']) !== strtolower((string) $member->user->email);
        if ($emailChanges) {
            if (! $this->accounts->mayManage($request->user(), $member)) {
                return back()->withInput()->with('error', 'You cannot change the sign-in e-mail of this person.');
            }
            $request->validate(['email' => ['required', 'email', Rule::unique('users', 'email')->ignore($member->user_id)]]);
        }

        DB::transaction(function () use ($member, $data): void {
            $member->fill($data);
            $changed = array_keys($member->getDirty());
            $member->save();
            if ($member->user_id !== null) {
                $member->user->forceFill(array_filter([
                    'name' => $member->name, 'phone' => $member->phone, 'email' => isset($data['email']) ? strtolower($data['email']) : null,
                ]))->save();
            }
            if ($changed !== []) {
                $this->accounts->log('staff_updated', $member, "Updated {$member->name}: " . implode(', ', $changed));
            }
        });

        return redirect()->route('admin.staff.show', $member->id)->with('success', "{$member->name} updated.");
    }

    public function offboard(Request $request, int $member): RedirectResponse
    {
        $member = StaffMember::with('user')->findOrFail($member);
        $data = $request->validate([
            'status'         => 'required|in:resigned,terminated',
            'left_on'        => ['required', 'date', 'after_or_equal:' . $member->joined_on->toDateString(), 'before_or_equal:' . $this->calendar->today()->toDateString()],
            'leaving_reason' => 'nullable|string|max:500',
        ], ['left_on.before_or_equal' => 'The last working day cannot be in the future: the login ends as soon as you save.']);
        if ($refused = $this->refuseRemoval($request, $member)) {
            return $refused;
        }

        DB::transaction(function () use ($member, $data): void {
            $member->forceFill($data)->save();
            $member->leaveRequests()->where('status', 'pending')->update(['status' => 'cancelled']);
            StaffMember::where('manager_id', $member->id)->update(['manager_id' => null]);
            $this->accounts->log('staff_left', $member, "{$member->name} left ({$data['status']}) on {$data['left_on']}");
            $this->accounts->takeLogin($member, 'left the company');
        });

        $owed = $member->advances->sum(fn ($a) => $a->outstanding());

        return back()->with('success', "{$member->name} is marked as {$data['status']} and can no longer sign in."
            . ($owed > 0 ? ' Salary advance still to recover: ৳' . number_format($owed, 2) . '.' : ''));
    }

    public function rejoin(Request $request, int $member): RedirectResponse
    {
        $member = StaffMember::findOrFail($member);
        if ($member->isWorking()) {
            return back()->with('error', 'This person is already working.');
        }
        $data = $request->validate(['joined_on' => ['required', 'date', 'after:' . ($member->left_on ?? $member->joined_on)->toDateString()]]);

        $member->forceFill($data + ['status' => 'active', 'left_on' => null, 'leaving_reason' => null])->save();
        $this->accounts->log('staff_rejoined', $member, "{$member->name} rejoined on {$data['joined_on']}");

        return back()->with('success', "{$member->name} is working again. Give the panel login back from \"Role & access\" if it is needed.");
    }

    public function destroy(Request $request, int $member): RedirectResponse
    {
        $member = StaffMember::with('user')->findOrFail($member);
        if ($member->isWorking()) {
            return back()->with('error', 'Mark the person as resigned or terminated first. Then the record can be archived.');
        }
        if ($refused = $this->refuseRemoval($request, $member)) {
            return $refused;
        }
        $member->delete();
        $this->accounts->log('staff_archived', $member, "Archived the record of {$member->name} ({$member->employee_code})");

        return redirect()->route('admin.staff.index')->with('success', "{$member->name} archived. Attendance and salary history are kept.");
    }

    public function restore(int $member): RedirectResponse
    {
        $member = StaffMember::onlyTrashed()->findOrFail($member);
        $member->restore();
        $this->accounts->log('staff_restored', $member, "Restored the record of {$member->name}");

        return redirect()->route('admin.staff.show', $member->id)->with('success', "{$member->name} restored.");
    }

    /** Super Admin only: see the panel exactly as this person sees it. Logged at start and end. */
    public function loginAs(Request $request, int $member): RedirectResponse
    {
        $admin  = $request->user();
        $member = StaffMember::with('user')->findOrFail($member);
        abort_unless($admin->isSuperAdmin(), 403);

        if (! $member->isWorking() || ! $member->hasLogin() || $member->user->isSuperAdmin()) {
            return back()->with('error', 'This person has no panel login to open.');
        }
        if ($member->user->isBlocked()) {
            return back()->with('error', 'Lift the ban or suspension before signing in as this person.');
        }

        $this->accounts->log('impersonation_started', $member, "Signed in as {$member->name} ({$member->user->email})");

        Auth::guard('web')->login($member->user);
        $request->session()->regenerate();
        $request->session()->put('impersonator_id', $admin->id);
        $request->session()->put('last_login_tracked_' . $member->user_id, true);

        return redirect()->route('admin.dashboard');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function filtered(Request $request): Builder
    {
        $status = $request->query('status', 'active');
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        return StaffMember::query()
            ->when($status === 'archived', fn ($q) => $q->onlyTrashed())
            ->when(isset(StaffMember::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->when($request->integer('role'), fn ($q, $id) => $q->where('staff_role_id', $id))
            ->when($request->integer('department'), fn ($q, $id) => $q->where('department_id', $id))
            ->when($request->query('login') === 'yes', fn ($q) => $q->whereHas('user', fn ($u) => $u->whereIn('role', ['admin', 'super_admin'])->whereNull('deleted_at')))
            ->when($request->query('login') === 'no', fn ($q) => $q->whereDoesntHave('user', fn ($u) => $u->whereIn('role', ['admin', 'super_admin'])->whereNull('deleted_at')))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('employee_code', 'like', $like)->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)->orWhere('designation', 'like', $like));
            });
    }

    private function form(Request $request, StaffMember $member, ?User $link = null): View
    {
        $user = $request->user();

        return view('admin.staff.form', [
            'member' => $member, 'link' => $link,
            'departments' => StaffDepartment::orderBy('name')->get(),
            'managers'    => StaffMember::working()->when($member->exists, fn ($q) => $q->whereKeyNot($member->id))->orderBy('name')->get(['id', 'name', 'employee_code']),
            'roles'       => StaffRole::orderBy('name')->get()->filter(fn ($role) => $this->accounts->mayGiveRole($user, $role)),
            'maySalary'   => AdminAccess::can($user, $member->exists ? 'staff-payroll.edit' : 'staff-payroll.create'),
            'mayAccess'   => AdminAccess::can($user, 'staff-access.edit'),
            'seePapers'   => AdminAccess::can($user, 'staff-documents.view'),
        ]);
    }

    /** @return array<string,mixed> only the fields this actor may write */
    private function validated(Request $request, ?StaffMember $member = null): array
    {
        $rules = [
            'employee_code'     => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('staff_members')->ignore($member?->id)],
            'name'              => 'required|string|max:100',
            'email'             => 'nullable|email|max:255',
            'phone'             => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'designation'       => 'nullable|string|max:100',
            'department_id'     => 'nullable|exists:staff_departments,id',
            'manager_id'        => ['nullable', Rule::exists('staff_members', 'id')->where('status', 'active')->whereNull('deleted_at'), Rule::notIn([$member?->id ?? 0])],
            'employment_type'   => ['required', Rule::in(array_keys(StaffMember::EMPLOYMENT_TYPES))],
            'joined_on'         => 'required|date|after:1990-01-01|before:+1 year',
            'probation_ends_on' => 'nullable|date|after_or_equal:joined_on',
            'shift_start'       => 'required|date_format:H:i',
            'shift_end'         => 'required|date_format:H:i|different:shift_start',
            'weekly_off'        => 'nullable|array|max:6',
            'weekly_off.*'      => 'integer|between:1,7|distinct',
            'date_of_birth'     => 'nullable|date|before:-14 years|after:1920-01-01',
            'gender'            => 'nullable|in:male,female,other',
            'blood_group'       => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'address'           => 'nullable|string|max:500',
            'emergency_name'    => 'nullable|string|max:100',
            'emergency_phone'   => 'nullable|string|max:20',
            'notes'             => 'nullable|string|max:2000',
        ];
        if (AdminAccess::can($request->user(), $member ? 'staff-payroll.edit' : 'staff-payroll.create')) {
            foreach (['basic_salary', 'house_allowance', 'medical_allowance', 'transport_allowance'] as $field) {
                $rules[$field] = 'nullable|numeric|min:0|max:9999999';
            }
            $rules['salary_method']  = ['required', Rule::in(array_keys(StaffMember::PAY_METHODS))];
            $rules['salary_account'] = 'nullable|string|max:200';
        }
        if (AdminAccess::can($request->user(), 'staff-documents.view')) {
            $rules['nid_number'] = ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\- ]+$/'];
        }

        $data = $request->validate($rules);
        $data['weekly_off'] = array_map('intval', array_values($data['weekly_off'] ?? []));
        foreach (['basic_salary', 'house_allowance', 'medical_allowance', 'transport_allowance'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = $data[$field] ?? 0;
            }
        }
        if (empty($data['employee_code'])) {
            unset($data['employee_code']);
        }

        return $data;
    }

    private function refuseRemoval(Request $request, StaffMember $member): ?RedirectResponse
    {
        if ($member->user_id !== null && $member->user_id === $request->user()->id) {
            return back()->with('error', 'You cannot do this to your own record.');
        }
        // HR may let ordinary staff go; someone with more power than the actor only by a Super Admin.
        if (! $request->user()->isSuperAdmin() && ($member->user?->isSuperAdmin() || $member->role?->full_access)) {
            return back()->with('error', 'Only a Super Admin can do this for a full administrator.');
        }

        return null;
    }
}
