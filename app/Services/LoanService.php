<?php

namespace App\Services;

use App\Exceptions\ActionNotAllowed;
use App\Models\EmployeeLoan;
use App\Models\LoanRepayment;
use App\Models\Payroll;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Money lent to staff. It comes back from the monthly salary or by hand. */
class LoanService
{
    public function give(User $person, array $data, ?int $byUserId): EmployeeLoan
    {
        $loan = EmployeeLoan::create([...$data, 'hotel_id' => $person->hotel_id, 'user_id' => $person->id, 'created_by_user_id' => $byUserId]);
        AuditService::log($loan->hotel_id, 'LOAN_GIVEN', $loan);

        return $loan;
    }

    /** What the next salary should take back, never more than $limit. */
    public function monthly(int $userId, float $limit): float
    {
        $sum = EmployeeLoan::where('user_id', $userId)->open()->get()->sum(fn (EmployeeLoan $loan) => min((float) $loan->installment, $loan->due()));

        return round(max(0, min($sum, $limit)), 2);
    }

    public function owed(int $userId): float
    {
        return round((float) EmployeeLoan::where('user_id', $userId)->open()->get()->sum(fn (EmployeeLoan $loan) => $loan->due()), 2);
    }

    public function repayByHand(EmployeeLoan $loan, float $amount): void
    {
        DB::transaction(function () use ($loan, $amount) {
            $loan = EmployeeLoan::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            if ($amount > $loan->due()) {
                throw new ActionNotAllowed('This is more than the person still owes.');
            }
            $this->book($loan, $amount, null);
            AuditService::log($loan->hotel_id, 'LOAN_REPAID', $loan);
        });
    }

    /** Call inside the transaction that marks the salary paid. Oldest loan first. */
    public function repayFromSalary(Payroll $payroll): void
    {
        $left = round((float) $payroll->loan_deduction, 2);
        if ($left <= 0) {
            return;
        }
        $loans = EmployeeLoan::where('user_id', $payroll->user_id)->open()->orderBy('given_on')->orderBy('id')->lockForUpdate()->get();
        if (round($loans->sum(fn (EmployeeLoan $loan) => $loan->due()), 2) < $left) {
            throw new ActionNotAllowed('The loan changed after this salary sheet was made. Press Change, save it again, then pay.');
        }
        // The agreed monthly part of every loan first, then any extra from the oldest.
        foreach ([true, false] as $byPart) {
            foreach ($loans as $loan) {
                $part = round(min($left, $loan->due(), $byPart ? (float) $loan->installment : $left), 2);
                if ($part > 0) {
                    $this->book($loan, $part, $payroll->id);
                    $left = round($left - $part, 2);
                }
            }
        }
    }

    private function book(EmployeeLoan $loan, float $amount, ?int $payrollId): void
    {
        LoanRepayment::create(['hotel_id' => $loan->hotel_id, 'employee_loan_id' => $loan->id, 'payroll_id' => $payrollId, 'amount' => $amount, 'paid_on' => today()->toDateString()]);
        $loan->forceFill(['repaid' => round((float) $loan->repaid + $amount, 2)])->save();
    }
}
