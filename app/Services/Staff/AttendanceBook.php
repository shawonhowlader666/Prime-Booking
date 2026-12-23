<?php

declare(strict_types=1);

namespace App\Services\Staff;

use App\Models\StaffAttendance;
use App\Models\StaffMember;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Clocking in and out, and correcting a day by hand. */
class AttendanceBook
{
    /** Minutes after the shift starts that still count as on time. */
    public const GRACE_MINUTES = 15;

    /** An open check-in older than this was forgotten, not a long shift. */
    private const LONGEST_SHIFT_HOURS = 16;

    public function __construct(private readonly WorkCalendar $calendar)
    {
    }

    /** The check-in still waiting for its check-out (it may have started before midnight). */
    public function openDay(StaffMember $member): ?StaffAttendance
    {
        return $member->attendances()->whereNotNull('check_in')->whereNull('check_out')
            ->where('check_in', '>=', now()->subHours(self::LONGEST_SHIFT_HOURS))->latest('check_in')->first();
    }

    public function checkIn(StaffMember $member, ?string $ip): StaffAttendance
    {
        return DB::transaction(function () use ($member, $ip): StaffAttendance {
            StaffMember::whereKey($member->id)->lockForUpdate()->first();

            if ($this->openDay($member)) {
                throw ValidationException::withMessages(['attendance' => 'You are already checked in.']);
            }

            $now  = $this->calendar->now();
            $date = $now->toDateString();
            $day  = $member->attendances()->whereDate('work_date', $date)->first();
            if ($day && ($day->check_in || $day->status === 'leave')) {
                throw ValidationException::withMessages(['attendance' => $day->status === 'leave'
                    ? 'You are on approved leave today. Ask HR to correct the day if you are working.'
                    : 'Your attendance for today is already complete.']);
            }

            $late = $this->calendar->dayOff($member, $now->startOfDay()) === null
                && $now->greaterThan($this->calendar->at($date, $member->shift_start)->addMinutes(self::GRACE_MINUTES));

            $day ??= new StaffAttendance(['staff_member_id' => $member->id, 'work_date' => $date]);
            $day->forceFill(['status' => $late ? 'late' : 'present', 'check_in' => now(), 'check_in_ip' => $ip, 'marked_by' => null])->save();

            return $day;
        });
    }

    public function checkOut(StaffMember $member): StaffAttendance
    {
        return DB::transaction(function () use ($member): StaffAttendance {
            StaffMember::whereKey($member->id)->lockForUpdate()->first();
            $day = $this->openDay($member);
            if (! $day) {
                throw ValidationException::withMessages(['attendance' => 'You have not checked in.']);
            }
            $day->forceFill(['check_out' => now(), 'worked_minutes' => (int) $day->check_in->diffInMinutes(now())])->save();

            return $day;
        });
    }

    /**
     * HR sets a day by hand. A check-out earlier than the check-in means the shift ran past midnight.
     *
     * @param array{status:string,check_in:?string,check_out:?string,note:?string} $data
     */
    public function mark(StaffMember $member, string $date, array $data, int $by): StaffAttendance
    {
        $works = in_array($data['status'], ['present', 'late', 'half_day'], true);
        $in    = $works && $data['check_in'] ? $this->calendar->at($date, $data['check_in']) : null;
        $out   = $in && $data['check_out'] ? $this->calendar->at($date, $data['check_out']) : null;
        if ($out && $out->lessThanOrEqualTo($in)) {
            $out = $out->addDay();
        }

        $day = $member->attendances()->whereDate('work_date', $date)->first()
            ?? new StaffAttendance(['staff_member_id' => $member->id, 'work_date' => $date]);
        $day->forceFill([
            'status'           => $data['status'],
            'check_in'         => $in?->utc(),
            'check_out'        => $out?->utc(),
            'worked_minutes'   => $in && $out ? (int) $in->diffInMinutes($out) : 0,
            'note'             => $data['note'],
            'leave_request_id' => $data['status'] === 'leave' ? $day->leave_request_id : null,
            'marked_by'        => $by,
        ])->save();

        return $day;
    }

    /** @return array{present:int,late:int,half_day:int,absent:int,leave:int,minutes:int} */
    public function monthSummary(StaffMember $member, string $month): array
    {
        $from = CarbonImmutable::createFromFormat('!Y-m', $month);
        $rows = $member->attendances()->whereDate('work_date', '>=', $from->toDateString())->whereDate('work_date', '<=', $from->endOfMonth()->toDateString())->get();
        $summary = ['minutes' => (int) $rows->sum('worked_minutes')];
        foreach (array_keys(StaffAttendance::STATUSES) as $status) {
            $summary[$status] = $rows->where('status', $status)->count();
        }

        return $summary;
    }
}
