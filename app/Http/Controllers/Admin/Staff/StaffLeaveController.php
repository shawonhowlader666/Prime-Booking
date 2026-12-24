<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffHoliday;
use App\Models\StaffLeaveRequest;
use App\Models\StaffLeaveType;
use App\Models\StaffMember;
use App\Services\Staff\LeaveDesk;
use App\Services\Staff\StaffAccounts;
use App\Services\Staff\WorkCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffLeaveController extends Controller
{
    public const REQUEST_RULES = [
        'leave_type_id' => 'required|exists:staff_leave_types,id',
        'from_date'     => 'required|date_format:Y-m-d|after:-1 year|before:+1 year',
        'to_date'       => 'required|date_format:Y-m-d|after_or_equal:from_date|before:+18 months',
        'half_day'      => 'nullable|boolean',
        'reason'        => 'required|string|min:3|max:500',
    ];

    public function __construct(private readonly LeaveDesk $desk, private readonly StaffAccounts $accounts)
    {
    }

    public function index(Request $request, WorkCalendar $calendar): View
    {
        $status = $request->query('status', 'pending');

        return view('admin.staff.leave', [
            'status'   => $status,
            'requests' => panel_search(StaffLeaveRequest::with(['member.department', 'type', 'decider']), ['reason', 'member.name', 'member.employee_code'])
                ->when(in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true), fn ($q) => $q->where('status', $status))
                ->latest('from_date')->paginate(per_page())->withQueryString(),
            'pending'  => StaffLeaveRequest::where('status', 'pending')->count(),
            'types'    => StaffLeaveType::orderBy('id')->get(),
            'holidays' => StaffHoliday::whereDate('holiday_date', '>=', $calendar->today()->startOfYear()->toDateString())->orderBy('holiday_date')->get(),
            'staff'    => StaffMember::working()->orderBy('name')->get(['id', 'name', 'employee_code']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['staff_member_id' => ['required', Rule::exists('staff_members', 'id')->where('status', 'active')->whereNull('deleted_at')]] + self::REQUEST_RULES);
        $member = StaffMember::findOrFail($data['staff_member_id']);
        $leave  = $this->desk->request($member, ['half_day' => $request->boolean('half_day')] + $data);
        $this->accounts->log('staff_leave_requested', $member, "Entered leave for {$member->name}: {$leave->period()}");

        return back()->with('success', "Leave of {$member->name} entered: {$leave->days} day(s). It still needs approval.");
    }

    public function decide(Request $request, int $leave): RedirectResponse
    {
        $data  = $request->validate(['decision' => 'required|in:approve,reject', 'decision_note' => 'nullable|required_if:decision,reject|string|max:500'], ['decision_note.required_if' => 'Write why the leave is refused.']);
        $leave = StaffLeaveRequest::with('member')->findOrFail($leave);
        $ok    = $data['decision'] === 'approve';
        $this->desk->decide($leave, $ok, $request->user(), $data['decision_note'] ?? null);
        $this->accounts->log($ok ? 'staff_leave_approved' : 'staff_leave_rejected', $leave->member, ($ok ? 'Approved' : 'Rejected') . " leave of {$leave->member->name}: {$leave->period()}");

        return back()->with('success', 'Leave of ' . $leave->member->name . ($ok ? ' approved.' : ' rejected.'));
    }

    public function cancel(int $leave): RedirectResponse
    {
        $leave = StaffLeaveRequest::with('member')->findOrFail($leave);
        $this->desk->cancel($leave);
        $this->desk->tell($leave->refresh());
        $this->accounts->log('staff_leave_cancelled', $leave->member, "Cancelled leave of {$leave->member->name}: {$leave->period()}");

        return back()->with('success', 'Leave cancelled. Its days are open again.');
    }

    public function saveType(Request $request, ?int $type = null): RedirectResponse
    {
        $model = $type ? StaffLeaveType::findOrFail($type) : new StaffLeaveType();
        $data  = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('staff_leave_types')->ignore($type)],
            'days_per_year' => 'nullable|numeric|min:0|max:366',
        ]);
        $model->fill($data + ['days_per_year' => null, 'is_paid' => $request->boolean('is_paid'), 'is_active' => $request->boolean('is_active')])->save();
        $this->accounts->log('staff_leave_type_saved', null, "Saved leave type {$model->name}");

        return back()->with('success', "Leave type {$model->name} saved.");
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'holiday_date' => ['required', 'date_format:Y-m-d', 'after:-1 year', 'before:+2 years', Rule::unique('staff_holidays')],
            'name'         => 'required|string|max:100',
        ], ['holiday_date.unique' => 'That date is already a holiday.']);
        StaffHoliday::create($data);
        $this->accounts->log('staff_holiday_added', null, "Added holiday {$data['name']} on {$data['holiday_date']}");

        return back()->with('success', "{$data['name']} added.");
    }

    public function destroyHoliday(int $holiday): RedirectResponse
    {
        $holiday = StaffHoliday::findOrFail($holiday);
        $holiday->delete();
        $this->accounts->log('staff_holiday_removed', null, "Removed holiday {$holiday->name}");

        return back()->with('success', "{$holiday->name} removed.");
    }
}
