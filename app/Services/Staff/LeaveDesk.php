<?php

declare(strict_types=1);

namespace App\Services\Staff;

use App\Models\StaffAttendance;
use App\Models\StaffLeaveRequest;
use App\Models\StaffLeaveType;
use App\Models\StaffMember;
use App\Models\StaffPayslip;
use App\Models\User;
use App\Notifications\StaffLeaveDecided;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/** Asking for leave, deciding on it, and what is left of each kind. */
class LeaveDesk
{
    public function __construct(private readonly WorkCalendar $calendar)
    {
    }

    /** @param array{leave_type_id:int,from_date:string,to_date:string,half_day:bool,reason:string} $data */
    public function request(StaffMember $member, array $data): StaffLeaveRequest
    {
        return DB::transaction(function () use ($member, $data): StaffLeaveRequest {
            StaffMember::whereKey($member->id)->lockForUpdate()->first();

            [$from, $to] = [CarbonImmutable::parse($data['from_date']), CarbonImmutable::parse($data['to_date'])];
            if ($from->year !== $to->year) {
                $this->fail('to_date', 'Leave is counted per year. Send one request up to 31 December and another from 1 January.');
            }
            if ($from->lessThan($member->joined_on)) {
                $this->fail('from_date', 'Leave cannot start before the joining date.');
            }
            if ($data['half_day'] && ! $from->equalTo($to)) {
                $this->fail('to_date', 'A half day is for one date only.');
            }

            $days = count($this->calendar->workingDays($member, $from->toDateString(), $to->toDateString()));
            if ($days === 0) {
                $this->fail('from_date', 'These dates are already weekly off or holidays.');
            }
            $days = $data['half_day'] ? 0.5 : (float) $days;

            $overlap = $member->leaveRequests()->whereIn('status', ['pending', 'approved'])
                ->whereDate('from_date', '<=', $to->toDateString())->whereDate('to_date', '>=', $from->toDateString())->exists();
            if ($overlap) {
                $this->fail('from_date', 'There is already a leave request for these dates.');
            }

            $type = StaffLeaveType::where('is_active', true)->findOrFail($data['leave_type_id']);
            $this->checkBalance($member, $type, $from->year, $days);

            return $member->leaveRequests()->create([
                'leave_type_id' => $type->id, 'from_date' => $from->toDateString(), 'to_date' => $to->toDateString(),
                'days' => $days, 'half_day' => $data['half_day'], 'reason' => $data['reason'], 'status' => 'pending',
            ]);
        });
    }

    public function decide(StaffLeaveRequest $request, bool $approve, User $by, ?string $note): void
    {
        DB::transaction(function () use ($request, $approve, $by, $note): void {
            $request = StaffLeaveRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($request->status !== 'pending') {
                $this->fail('leave', 'This request was already decided.');
            }
            if ($request->member->user_id === $by->id && ! $by->isSuperAdmin()) {
                $this->fail('leave', 'You cannot decide on your own leave.');
            }

            if ($approve) {
                $this->checkMonthsOpen($request);
                foreach ($this->calendar->workingDays($request->member, $request->from_date->toDateString(), $request->to_date->toDateString()) as $date) {
                    $day = StaffAttendance::where('staff_member_id', $request->staff_member_id)->whereDate('work_date', $date)->first()
                        ?? new StaffAttendance(['staff_member_id' => $request->staff_member_id, 'work_date' => $date]);
                    if ($day->check_in) {
                        continue; // The person did come to work that day; the clock wins.
                    }
                    $day->forceFill(['status' => $request->half_day ? 'half_day' : 'leave', 'leave_request_id' => $request->id, 'marked_by' => $by->id])->save();
                }
            }

            $request->forceFill([
                'status' => $approve ? 'approved' : 'rejected', 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note,
            ])->save();
        });
        $this->tell($request->refresh());
    }

    /** Mail the person what the office decided. A mail problem never undoes the decision. */
    public function tell(StaffLeaveRequest $request): void
    {
        $email = $request->member?->user?->email ?: $request->member?->email;
        if (! $email) {
            return;
        }
        try {
            Notification::route('mail', $email)->notify(new StaffLeaveDecided($request, $request->status));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** The person withdraws a request, or HR cancels an approved one; its days are open again. */
    public function cancel(StaffLeaveRequest $request): void
    {
        DB::transaction(function () use ($request): void {
            $request = StaffLeaveRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if (! in_array($request->status, ['pending', 'approved'], true)) {
                $this->fail('leave', 'This request is already closed.');
            }
            if ($request->status === 'approved') {
                $this->checkMonthsOpen($request);
                StaffAttendance::where('leave_request_id', $request->id)->whereNull('check_in')->delete();
            }
            $request->forceFill(['status' => 'cancelled'])->save();
        });
    }

    /** @return list<array{type:StaffLeaveType,used:float,pending:float,left:?float}> */
    public function balances(StaffMember $member, int $year): array
    {
        $rows = $member->leaveRequests()->whereYear('from_date', $year)->whereIn('status', ['pending', 'approved'])->get();

        return StaffLeaveType::where('is_active', true)->orderBy('id')->get()->map(function (StaffLeaveType $type) use ($rows) {
            $used    = (float) $rows->where('leave_type_id', $type->id)->where('status', 'approved')->sum('days');
            $pending = (float) $rows->where('leave_type_id', $type->id)->where('status', 'pending')->sum('days');

            return ['type' => $type, 'used' => $used, 'pending' => $pending, 'left' => $type->days_per_year === null ? null : max(0.0, $type->days_per_year - $used - $pending)];
        })->all();
    }

    private function checkBalance(StaffMember $member, StaffLeaveType $type, int $year, float $days): void
    {
        if ($type->days_per_year === null) {
            return;
        }
        $taken = (float) $member->leaveRequests()->where('leave_type_id', $type->id)->whereYear('from_date', $year)->whereIn('status', ['pending', 'approved'])->sum('days');
        if ($taken + $days > $type->days_per_year) {
            $this->fail('leave_type_id', sprintf('Only %s day(s) of %s left this year; this request needs %s.', max(0, $type->days_per_year - $taken), $type->name, $days));
        }
    }

    /** Days of a month whose salary was approved or paid no longer change. */
    private function checkMonthsOpen(StaffLeaveRequest $request): void
    {
        $closed = StaffPayslip::where('staff_member_id', $request->staff_member_id)->whereIn('status', ['approved', 'paid'])
            ->whereBetween('month', [$request->from_date->format('Y-m'), $request->to_date->format('Y-m')])->value('month');
        if ($closed) {
            $this->fail('leave', "The salary of {$closed} is already approved, so its days cannot change. Correct it on the next payslip.");
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
