<?php

namespace App\Services;

use App\Exceptions\ActionNotAllowed;
use App\Models\EmployeeLeave;
use App\Models\Payroll;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Monthly salary sheet: made as a draft, checked by a person, then marked paid. */
class PayrollService
{
    public function __construct(private readonly LoanService $loans) {}

    /**
     * Draft the month from each person's salary. Unpaid leave is deducted at salary / 30 a day,
     * then the monthly part of a loan.
     * Rows that already exist are left as they are.
     *
     * @return array{created: int, without_salary: list<string>}
     */
    public function draft(int $hotelId, string $month): array
    {
        return DB::transaction(function () use ($hotelId, $month) {
            $first = CarbonImmutable::parse($month.'-01');
            $existing = Payroll::where('hotel_id', $hotelId)->where('month_year', $month)->pluck('user_id');
            $staff = User::where('hotel_id', $hotelId)->where('is_active', true)->whereNotIn('id', $existing)
                ->where(fn ($q) => $q->whereNull('joining_date')->orWhere('joining_date', '<=', $first->endOfMonth()->toDateString()))->get();
            $created = 0;

            foreach ($staff->where('salary', '>', 0) as $person) {
                $base = (float) $person->salary;
                $unpaid = min(30, $this->unpaidLeaveDays($person, $first));
                $deduction = round($base / 30 * $unpaid, 2);
                $loan = $this->loans->monthly($person->id, $base - $deduction);
                Payroll::create([
                    'hotel_id' => $hotelId,
                    'user_id' => $person->id,
                    'month_year' => $month,
                    'base_salary' => $base,
                    'deductions' => $deduction,
                    'loan_deduction' => $loan,
                    'net_salary' => round($base - $deduction - $loan, 2),
                    'status' => 'PENDING',
                ]);
                $created++;
            }

            return ['created' => $created, 'without_salary' => $staff->where('salary', '<=', 0)->pluck('name')->values()->all()];
        });
    }

    public function adjust(Payroll $payroll, float $allowances, float $overtime, float $deductions, ?float $loan = null): Payroll
    {
        return DB::transaction(function () use ($payroll, $allowances, $overtime, $deductions, $loan) {
            // Read again under a lock: someone may be paying this salary right now.
            $payroll = Payroll::whereKey($payroll->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($payroll);
            $loan = round($loan ?? min((float) $payroll->loan_deduction, $this->loans->owed($payroll->user_id)), 2);
            if ($loan > $this->loans->owed($payroll->user_id)) {
                throw new ActionNotAllowed('This is more than the person still owes.');
            }
            $net = round((float) $payroll->base_salary + $allowances + $overtime - $deductions - $loan, 2);
            if ($net < 0) {
                throw new ActionNotAllowed('Deductions cannot be more than the salary.');
            }
            $old = $payroll->toArray();
            $payroll->update(['allowances' => $allowances, 'overtime_amount' => $overtime, 'deductions' => $deductions, 'loan_deduction' => $loan, 'net_salary' => $net]);
            AuditService::log($payroll->hotel_id, 'PAYROLL_CHANGED', $payroll, $old);

            return $payroll;
        });
    }

    public function markPaid(Payroll $payroll, string $method, ?string $reference): Payroll
    {
        return DB::transaction(function () use ($payroll, $method, $reference) {
            $payroll = Payroll::whereKey($payroll->id)->lockForUpdate()->firstOrFail();
            $this->assertPending($payroll);
            $payroll->update(['status' => 'PAID', 'paid_at' => now(), 'payment_method' => $method, 'transaction_reference' => $reference]);
            $this->loans->repayFromSalary($payroll);
            AuditService::log($payroll->hotel_id, 'PAYROLL_PAID', $payroll);

            return $payroll;
        });
    }

    private function unpaidLeaveDays(User $person, CarbonImmutable $first): int
    {
        $last = $first->endOfMonth()->startOfDay();

        return (int) EmployeeLeave::where('user_id', $person->id)->where('leave_type', 'UNPAID')->where('status', 'APPROVED')
            ->where('start_date', '<=', $last->toDateString())->where('end_date', '>=', $first->toDateString())->get()
            ->sum(fn (EmployeeLeave $leave) => $first->max($leave->start_date)->diffInDays($last->min($leave->end_date)) + 1);
    }

    private function assertPending(Payroll $payroll): void
    {
        if ($payroll->status === 'PAID') {
            throw new ActionNotAllowed('This salary is already paid.');
        }
    }
}
