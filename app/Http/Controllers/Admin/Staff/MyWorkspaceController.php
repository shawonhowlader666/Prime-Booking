<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffMember;
use App\Services\Staff\AttendanceBook;
use App\Services\Staff\LeaveDesk;
use App\Services\Staff\StaffAccounts;
use App\Services\Staff\WorkCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** What every staff member may do for themselves: clock, leave, payslips, password. */
class MyWorkspaceController extends Controller
{
    public function __construct(private readonly AttendanceBook $book, private readonly LeaveDesk $desk, private readonly StaffAccounts $accounts)
    {
    }

    public function index(Request $request, WorkCalendar $calendar): View
    {
        $member = $request->user()->staffMember?->load(['role', 'department', 'manager']);
        if (! $member || ! $member->isWorking()) {
            return view('admin.staff.my', ['member' => null]);
        }
        $today = $calendar->today();

        return view('admin.staff.my', [
            'member'   => $member, 'today' => $today, 'zone' => $calendar->zone(), 'month' => $today->format('Y-m'),
            'dayOff'   => $calendar->dayOff($member, $today),
            'open'     => $this->book->openDay($member),
            'mark'     => $member->attendances()->whereDate('work_date', $today->toDateString())->first(),
            'summary'  => $this->book->monthSummary($member, $today->format('Y-m')),
            'recent'   => $member->attendances()->whereDate('work_date', '>=', $today->startOfMonth()->toDateString())->whereDate('work_date', '<=', $today->toDateString())->latest('work_date')->get(),
            'balances' => $this->desk->balances($member, $today->year),
            'leaves'   => $member->leaveRequests()->with('type')->latest('id')->limit(10)->get(),
            'payslips' => $member->payslips()->where('status', 'paid')->latest('month')->limit(12)->get(),
        ]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $day = $this->book->checkIn($this->self($request), $request->ip());

        return back()->with('success', $day->status === 'late' ? 'Checked in, marked late.' : 'Checked in. Have a good day.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        return back()->with('success', 'Checked out. Worked ' . $this->book->checkOut($this->self($request))->workedLabel() . '.');
    }

    public function requestLeave(Request $request): RedirectResponse
    {
        $member = $this->self($request);
        $data   = $request->validate(StaffLeaveController::REQUEST_RULES);
        $leave  = $this->desk->request($member, ['half_day' => $request->boolean('half_day')] + $data);
        $this->accounts->log('staff_leave_requested', $member, "Asked for leave: {$leave->period()}");

        return back()->with('success', "Leave request sent: {$leave->days} day(s).");
    }

    public function cancelLeave(Request $request, int $leave): RedirectResponse
    {
        $member = $this->self($request);
        $leave  = $member->leaveRequests()->findOrFail($leave);
        if ($leave->status !== 'pending') {
            return back()->with('error', 'Only a waiting request can be withdrawn. Ask HR to cancel an approved leave.');
        }
        $this->desk->cancel($leave);

        return back()->with('success', 'Leave request withdrawn.');
    }

    public function payslip(Request $request, int $payslip): View
    {
        $member = $request->user()->staffMember;
        abort_unless($member?->isWorking(), 404);

        return view('admin.staff.payroll.payslip', ['slip' => $member->payslips()->where('status', 'paid')->with(['member.department', 'payer'])->findOrFail($payslip)]);
    }

    public function password(Request $request): View
    {
        return view('admin.staff.password', ['forced' => (bool) $request->user()->must_change_password]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        abort_if($request->session()->has('impersonator_id'), 403, 'Only the person themselves can change this password.');
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password'         => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $this->accounts->log('password_changed', $user->staffMember, 'Changed their own password');

        return redirect()->route('admin.my.index')->with('success', 'Password changed.');
    }

    /** The clock and leave belong to the person: "login as" may look, not act. */
    private function self(Request $request): StaffMember
    {
        abort_if($request->session()->has('impersonator_id'), 403, 'Only the person themselves can do this.');
        $member = $request->user()->staffMember;
        abort_unless($member?->isWorking(), 403, 'Your account has no staff record.');

        return $member;
    }
}
