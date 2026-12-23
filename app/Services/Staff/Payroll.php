<?php

declare(strict_types=1);

namespace App\Services\Staff;

use App\Models\StaffAdvance;
use App\Models\StaffAttendance;
use App\Models\StaffLeaveRequest;
use App\Models\StaffMember;
use App\Models\StaffPayslip;
use App\Models\User;
use App\Services\AccountingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Monthly salary: draft → approved → paid.
 *
 *   earned = (basic + allowances) × days employed ÷ days in the month
 *   net    = earned + bonus − unpaid days − other deduction − advance recovery, never below zero
 *
 * Unpaid days are days marked absent plus approved unpaid leave, each worth one calendar
 * day of the full salary. Days nobody marked are NOT treated as absent. Paying writes one
 * debit line in the general ledger; its unique reference makes a second payment impossible.
 */
class Payroll
{
    public function __construct(private readonly AccountingService $accounting, private readonly WorkCalendar $calendar)
    {
    }

    /** @return array{made:int,kept:int} made = drafts written, kept = already approved or paid */
    public function prepare(string $month): array
    {
        [$start, $end] = $this->range($month);
        if ($start->toDateString() > $this->calendar->today()->toDateString()) {
            throw ValidationException::withMessages(['month' => 'That month has not started yet.']);
        }

        $people = StaffMember::withTrashed()
            ->whereDate('joined_on', '<=', $end->toDateString())
            ->where(fn ($q) => $q->where(fn ($w) => $w->where('status', 'active')->whereNull('deleted_at'))->orWhereDate('left_on', '>=', $start->toDateString()))
            ->get()->filter(fn (StaffMember $m) => $m->monthlySalary() > 0);

        $result = ['made' => 0, 'kept' => 0];
        foreach ($people as $member) {
            DB::transaction(function () use ($member, $month, &$result): void {
                StaffMember::withTrashed()->whereKey($member->id)->lockForUpdate()->first();
                $slip = StaffPayslip::where('staff_member_id', $member->id)->where('month', $month)->first()
                    ?? new StaffPayslip(['staff_member_id' => $member->id, 'month' => $month, 'bonus' => 0, 'other_deduction' => 0, 'status' => 'draft']);
                if ($slip->exists && $slip->status !== 'draft') {
                    $result['kept']++;

                    return;
                }
                $this->fill($slip, $member);
                $result['made']++;
            });
        }

        return $result;
    }

    public function adjust(StaffPayslip $slip, float $bonus, float $deduction, ?string $note): void
    {
        DB::transaction(function () use ($slip, $bonus, $deduction, $note): void {
            $slip = $this->lock($slip, 'draft');
            $slip->forceFill(['bonus' => $bonus, 'other_deduction' => $deduction, 'note' => $note]);
            $this->fill($slip, $slip->member);
        });
    }

    public function approve(StaffPayslip $slip, User $by): void
    {
        DB::transaction(function () use ($slip, $by): void {
            $slip = $this->lock($slip, 'draft');
            $this->notOwn($slip, $by);
            // Attendance or leave may have changed since the draft was written.
            $this->fill($slip, $slip->member);
            $slip->forceFill(['status' => 'approved', 'approved_by' => $by->id, 'approved_at' => now()])->save();
        });
    }

    /** Take the approval back, as long as nothing was paid. */
    public function reopen(StaffPayslip $slip): void
    {
        DB::transaction(function () use ($slip): void {
            $this->lock($slip, 'approved')->forceFill(['status' => 'draft', 'approved_by' => null, 'approved_at' => null])->save();
        });
    }

    public function pay(StaffPayslip $slip, User $by, string $method, ?string $reference): void
    {
        DB::transaction(function () use ($slip, $by, $method, $reference): void {
            $slip = $this->lock($slip, 'approved');
            $this->notOwn($slip, $by);
            $this->recover($slip);

            $ledgerReference = null;
            if ((float) $slip->net > 0) {
                $ledgerReference = "SAL-{$slip->month}-{$slip->id}";
                $this->accounting->recordManualEntry([
                    'txn_reference' => $ledgerReference, 'type' => 'debit', 'category' => 'staff_salary', 'gross_amount' => $slip->net,
                    'payment_method' => $method, 'user_id' => $by->id, 'notes' => $reference,
                    'description' => "Salary {$slip->monthLabel()}: {$slip->member->name} ({$slip->member->employee_code})",
                ]);
            }

            $slip->forceFill([
                'status' => 'paid', 'paid_by' => $by->id, 'paid_at' => now(), 'payment_method' => $method,
                'payment_reference' => $reference, 'ledger_reference' => $ledgerReference,
            ])->save();
        });
    }

    /** @param array{amount:float,monthly_recovery:float,given_on:string,payment_method:string,reason:?string} $data */
    public function giveAdvance(StaffMember $member, array $data, User $by): StaffAdvance
    {
        return DB::transaction(function () use ($member, $data, $by): StaffAdvance {
            if ($member->user_id === $by->id && ! $by->isSuperAdmin()) {
                throw ValidationException::withMessages(['staff_member_id' => 'You cannot give an advance to yourself.']);
            }
            $advance = $member->advances()->create($data + ['given_by' => $by->id]);
            $reference = "ADV-{$advance->id}";
            $this->accounting->recordManualEntry([
                'txn_reference' => $reference, 'type' => 'debit', 'category' => 'staff_advance', 'gross_amount' => $data['amount'],
                'payment_method' => $data['payment_method'], 'user_id' => $by->id, 'notes' => $data['reason'],
                'description' => "Salary advance: {$member->name} ({$member->employee_code})",
            ]);
            $advance->forceFill(['ledger_reference' => $reference])->save();

            return $advance;
        });
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    public function range(string $month): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);

        return [$start, $start->endOfMonth()->startOfDay()];
    }

    /** Work out every figure of a draft again from the staff record, attendance and advances. */
    private function fill(StaffPayslip $slip, StaffMember $member): void
    {
        [$start, $end] = $this->range($slip->month);
        $first = max($start->toDateString(), $member->joined_on->toDateString());
        $last  = min($end->toDateString(), $member->left_on?->toDateString() ?? $end->toDateString());

        $slip->basic         = $member->basic_salary;
        $slip->allowances    = $member->monthlyAllowances();
        $slip->month_days    = $start->daysInMonth;
        $slip->employed_days = $first > $last ? 0 : (int) CarbonImmutable::parse($first)->diffInDays(CarbonImmutable::parse($last)) + 1;

        $earned = $slip->earned();
        $slip->unpaid_days      = $this->unpaidDays($member, $first, $last);
        $slip->unpaid_deduction = min($earned, round($member->monthlySalary() / $slip->month_days * $slip->unpaid_days, 2));

        $available = max(0, round($earned + (float) $slip->bonus - (float) $slip->unpaid_deduction - (float) $slip->other_deduction, 2));
        $due       = $member->advances()->whereDate('given_on', '<=', $end->toDateString())->get()
            ->sum(fn (StaffAdvance $a) => min((float) $a->monthly_recovery, $a->outstanding()));

        $slip->advance_deduction = min($available, round((float) $due, 2));
        $slip->net = round($available - (float) $slip->advance_deduction, 2);
        $slip->save();
    }

    private function unpaidDays(StaffMember $member, string $from, string $to): float
    {
        $rows = StaffAttendance::where('staff_member_id', $member->id)->whereDate('work_date', '>=', $from)->whereDate('work_date', '<=', $to)
            ->whereIn('status', ['absent', 'leave', 'half_day'])->get();
        $unpaidLeave = StaffLeaveRequest::whereIn('id', $rows->pluck('leave_request_id')->filter())
            ->whereHas('type', fn ($q) => $q->where('is_paid', false))->pluck('id')->flip();

        return (float) $rows->sum(fn (StaffAttendance $day) => match (true) {
            $day->status === 'absent' => 1,
            $day->leave_request_id !== null && $unpaidLeave->has($day->leave_request_id) => $day->status === 'half_day' ? 0.5 : 1,
            default => 0,
        });
    }

    /** Book the advance recovery of a payslip on the oldest advances first. */
    private function recover(StaffPayslip $slip): void
    {
        $left = (float) $slip->advance_deduction;
        foreach (StaffAdvance::where('staff_member_id', $slip->staff_member_id)->orderBy('given_on')->orderBy('id')->lockForUpdate()->get() as $advance) {
            $part = min($left, $advance->outstanding());
            if ($part > 0) {
                $advance->forceFill(['recovered' => round((float) $advance->recovered + $part, 2)])->save();
                $left = round($left - $part, 2);
            }
        }
        if ($left > 0) {
            throw ValidationException::withMessages(['payslip' => 'The advance was already recovered on another payslip. Reopen this one and approve it again.']);
        }
    }

    private function lock(StaffPayslip $slip, string $status): StaffPayslip
    {
        $slip = StaffPayslip::whereKey($slip->id)->lockForUpdate()->firstOrFail();
        if ($slip->status !== $status) {
            throw ValidationException::withMessages(['payslip' => "This payslip is \"{$slip->status}\", so that is not possible any more."]);
        }

        return $slip;
    }

    private function notOwn(StaffPayslip $slip, User $by): void
    {
        if ($slip->member->user_id === $by->id && ! $by->isSuperAdmin()) {
            throw ValidationException::withMessages(['payslip' => 'You cannot approve or pay your own salary.']);
        }
    }
}
