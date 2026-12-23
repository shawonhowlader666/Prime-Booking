<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffAdvance;
use App\Models\StaffMember;
use App\Models\StaffPayslip;
use App\Services\Staff\Payroll;
use App\Services\Staff\StaffAccounts;
use App\Services\Staff\WorkCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffPayrollController extends Controller
{
    public function __construct(
        private readonly Payroll $payroll,
        private readonly WorkCalendar $calendar,
        private readonly StaffAccounts $accounts,
    ) {
    }

    public function index(Request $request): View
    {
        $month = $this->month($request);
        $slips = StaffPayslip::with('member.department')->where('month', $month)->get()->sortBy('member.name');
        $have  = $slips->pluck('staff_member_id');

        return view('admin.staff.payroll.index', [
            'month' => $month, 'slips' => $slips, 'thisMonth' => $this->calendar->today()->format('Y-m'),
            'totals' => ['net' => $slips->sum('net'), 'paid' => $slips->where('status', 'paid')->sum('net'), 'due' => $slips->where('status', '!=', 'paid')->sum('net')],
            'withoutSalary' => StaffMember::working()->whereRaw('basic_salary + house_allowance + medical_allowance + transport_allowance = 0')->orderBy('name')->get(['id', 'name']),
            'advances' => StaffAdvance::with('member')->whereColumn('recovered', '<', 'amount')->latest('given_on')->get(),
            'staff'    => StaffMember::working()->orderBy('name')->get(['id', 'name', 'employee_code']),
            'today'    => $this->calendar->today()->toDateString(),
            'missing'  => $have->isEmpty() ? 0 : StaffMember::working()->whereNotIn('id', $have)->whereRaw('basic_salary + house_allowance + medical_allowance + transport_allowance > 0')
                ->whereDate('joined_on', '<=', $this->payroll->range($month)[1]->toDateString())->count(),
        ]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $month  = $request->validate(['month' => ['required', 'regex:/^20\d\d-(0[1-9]|1[0-2])$/']])['month'];
        $result = $this->payroll->prepare($month);
        $this->accounts->log('staff_payroll_prepared', null, "Prepared payroll {$month}: {$result['made']} drafts");

        return redirect()->route('admin.staff-payroll.index', ['month' => $month])->with(
            $result['made'] + $result['kept'] > 0 ? 'success' : 'error',
            $result['made'] + $result['kept'] > 0
                ? "{$result['made']} draft payslip(s) calculated." . ($result['kept'] ? " {$result['kept']} approved or paid payslip(s) left as they are." : '')
                : 'Nobody has a salary set for that month. Set salaries on the staff records first.'
        );
    }

    public function show(int $payslip): View
    {
        return view('admin.staff.payroll.payslip', ['slip' => StaffPayslip::with(['member.department', 'payer'])->findOrFail($payslip)]);
    }

    public function update(Request $request, int $payslip): RedirectResponse
    {
        $slip = StaffPayslip::with('member')->findOrFail($payslip);
        $data = $request->validate(['bonus' => 'nullable|numeric|min:0|max:9999999', 'other_deduction' => 'nullable|numeric|min:0|max:9999999', 'note' => 'nullable|string|max:500']);
        if ($slip->member->user_id === $request->user()->id && ! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'You cannot change your own payslip.');
        }
        $this->payroll->adjust($slip, (float) ($data['bonus'] ?? 0), (float) ($data['other_deduction'] ?? 0), $data['note'] ?? null);
        $this->accounts->log('staff_payslip_adjusted', $slip->member, "Adjusted payslip {$slip->month} of {$slip->member->name}");

        return back()->with('success', "Payslip of {$slip->member->name} recalculated.");
    }

    public function approve(Request $request, int $payslip): RedirectResponse
    {
        $slip = StaffPayslip::with('member')->findOrFail($payslip);
        $this->payroll->approve($slip, $request->user());
        $this->accounts->log('staff_payslip_approved', $slip->member, "Approved payslip {$slip->month} of {$slip->member->name}");

        return back()->with('success', "Payslip of {$slip->member->name} approved.");
    }

    public function reopen(int $payslip): RedirectResponse
    {
        $slip = StaffPayslip::with('member')->findOrFail($payslip);
        $this->payroll->reopen($slip);
        $this->accounts->log('staff_payslip_reopened', $slip->member, "Reopened payslip {$slip->month} of {$slip->member->name}");

        return back()->with('success', "Payslip of {$slip->member->name} is a draft again.");
    }

    // Amounts stay out of the activity log: its readers may not have the salary tick.
    public function pay(Request $request, int $payslip): RedirectResponse
    {
        $slip = StaffPayslip::with('member')->findOrFail($payslip);
        $data = $request->validate(['payment_method' => ['required', Rule::in(array_keys(StaffMember::PAY_METHODS))], 'payment_reference' => 'nullable|string|max:100']);
        $this->payroll->pay($slip, $request->user(), $data['payment_method'], $data['payment_reference'] ?? null);
        $this->accounts->log('staff_salary_paid', $slip->member, "Paid salary {$slip->month} to {$slip->member->name} by {$data['payment_method']}");

        return back()->with('success', "Salary of {$slip->member->name} paid and written in the general ledger.");
    }

    public function storeAdvance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_member_id'  => ['required', Rule::exists('staff_members', 'id')->where('status', 'active')->whereNull('deleted_at')],
            'amount'           => 'required|numeric|min:1|max:9999999',
            'monthly_recovery' => 'required|numeric|min:1|lte:amount',
            'given_on'         => ['required', 'date_format:Y-m-d', 'before_or_equal:' . $this->calendar->today()->toDateString()],
            'payment_method'   => ['required', Rule::in(array_keys(StaffMember::PAY_METHODS))],
            'reason'           => 'nullable|string|max:255',
        ]);
        $member = StaffMember::findOrFail($data['staff_member_id']);
        unset($data['staff_member_id']);
        $this->payroll->giveAdvance($member, $data + ['reason' => null], $request->user());
        $this->accounts->log('staff_advance_given', $member, "Gave {$member->name} a salary advance");

        return back()->with('success', "Advance to {$member->name} recorded and written in the general ledger.");
    }

    public function export(Request $request): StreamedResponse
    {
        $month = $this->month($request);
        $slips = StaffPayslip::with('member')->where('month', $month)->get()->sortBy('member.name');
        $this->accounts->log('staff_payroll_exported', null, "Exported payroll {$month}");

        return response()->streamDownload(function () use ($slips): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Code', 'Name', 'Basic', 'Allowances', 'Days', 'Earned', 'Bonus', 'Unpaid days', 'Unpaid deduction', 'Other deduction', 'Advance recovery', 'Net', 'Status', 'Pay by', 'Account', 'Paid at']);
            foreach ($slips as $s) {
                fputcsv($out, csv_row([$s->member->employee_code, $s->member->name, $s->basic, $s->allowances, "{$s->employed_days} of {$s->month_days}", $s->earned(), $s->bonus, $s->unpaid_days,
                    $s->unpaid_deduction, $s->other_deduction, $s->advance_deduction, $s->net, $s->status, $s->payment_method ?? $s->member->salary_method, $s->member->salary_account, $s->paid_at?->toDateString()]));
            }
            fclose($out);
        }, "payroll-{$month}.csv", ['Content-Type' => 'text/csv']);
    }

    private function month(Request $request): string
    {
        $month = (string) $request->query('month');

        return preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $month) ? $month : $this->calendar->today()->format('Y-m');
    }
}
