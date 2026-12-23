<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffAttendance;
use App\Models\StaffDepartment;
use App\Models\StaffMember;
use App\Services\Staff\AttendanceBook;
use App\Services\Staff\StaffAccounts;
use App\Services\Staff\WorkCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffAttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceBook $book,
        private readonly WorkCalendar $calendar,
        private readonly StaffAccounts $accounts,
    ) {
    }

    /** One day, everybody. */
    public function index(Request $request): View
    {
        $today = $this->calendar->today()->toDateString();
        $asked = (string) $request->query('date');
        $date  = \Illuminate\Support\Carbon::hasFormat($asked, 'Y-m-d') ? min($asked, $today) : $today;
        $staff = $this->staffOn($request, $date, $date);
        $day   = CarbonImmutable::parse($date);

        return view('admin.staff.attendance.index', [
            'date' => $date, 'today' => $today, 'staff' => $staff, 'zone' => $this->calendar->zone(),
            'marks' => StaffAttendance::whereDate('work_date', $date)->whereIn('staff_member_id', $staff->pluck('id'))->get()->keyBy('staff_member_id'),
            'off'   => $staff->mapWithKeys(fn ($m) => [$m->id => $this->calendar->dayOff($m, $day)]),
            'departments' => StaffDepartment::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date'             => ['required', 'date_format:Y-m-d', 'before_or_equal:' . $this->calendar->today()->toDateString()],
            'rows'             => 'required|array|max:500',
            'rows.*.status'    => ['nullable', Rule::in(array_keys(StaffAttendance::STATUSES))],
            'rows.*.check_in'  => 'nullable|date_format:H:i',
            'rows.*.check_out' => 'nullable|date_format:H:i',
            'rows.*.note'      => 'nullable|string|max:255',
        ]);
        $actor = $request->user();
        $zone  = $this->calendar->zone();
        $staff = StaffMember::whereIn('id', array_keys($data['rows']))->whereDate('joined_on', '<=', $data['date'])->get()->keyBy('id');
        $saved = 0;

        DB::transaction(function () use ($data, $staff, $actor, $zone, &$saved): void {
            foreach ($data['rows'] as $id => $row) {
                $member = $staff->get($id);
                if (! $member || empty($row['status']) || ($member->user_id === $actor->id && ! $actor->isSuperAdmin())) {
                    continue; // Nobody writes their own attendance by hand.
                }
                $row += ['check_in' => null, 'check_out' => null, 'note' => null];
                $old = $member->attendances()->whereDate('work_date', $data['date'])->first();
                $same = $old && $old->status === $row['status'] && $old->note === $row['note']
                    && $old->check_in?->setTimezone($zone)->format('H:i') === $row['check_in'] && $old->check_out?->setTimezone($zone)->format('H:i') === $row['check_out'];
                if (! $same) {
                    $this->book->mark($member, $data['date'], $row, $actor->id);
                    $saved++;
                }
            }
        });
        if ($saved > 0) {
            $this->accounts->log('staff_attendance_marked', null, "Marked attendance of {$saved} staff for {$data['date']}");
        }

        return back()->with('success', $saved > 0 ? "Attendance of {$saved} staff saved." : 'Nothing was changed.');
    }

    /** One month, everybody, one letter per day. */
    public function month(Request $request): View
    {
        return view('admin.staff.attendance.month', $this->monthSheet($request) + ['departments' => StaffDepartment::orderBy('name')->get(['id', 'name'])]);
    }

    public function export(Request $request): StreamedResponse
    {
        $sheet = $this->monthSheet($request);

        return response()->streamDownload(function () use ($sheet): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Code', 'Name', ...array_map(fn ($d) => $d->format('d'), $sheet['days']), 'Present', 'Late', 'Half day', 'Absent', 'Leave', 'Hours']);
            foreach ($sheet['rows'] as $row) {
                fputcsv($out, csv_row([$row['member']->employee_code, $row['member']->name, ...array_column($row['cells'], 'letter'),
                    $row['totals']['present'], $row['totals']['late'], $row['totals']['half_day'], $row['totals']['absent'], $row['totals']['leave'], round($row['minutes'] / 60, 1)]));
            }
            fclose($out);
        }, "attendance-{$sheet['month']}.csv", ['Content-Type' => 'text/csv']);
    }

    /** @return array<string,mixed> */
    private function monthSheet(Request $request): array
    {
        $today = $this->calendar->today();
        $month = (string) $request->query('month');
        if (! preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $month) || $month > $today->format('Y-m')) {
            $month = $today->format('Y-m');
        }
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);
        $days  = array_map(fn ($i) => $start->addDays($i), range(0, $start->daysInMonth - 1));
        $end   = $days[count($days) - 1]->toDateString();

        $staff = $this->staffOn($request, $start->toDateString(), $end);
        $marks = StaffAttendance::whereIn('staff_member_id', $staff->pluck('id'))->whereDate('work_date', '>=', $start->toDateString())->whereDate('work_date', '<=', $end)
            ->get()->groupBy('staff_member_id')->map(fn (Collection $c) => $c->keyBy(fn ($a) => $a->work_date->toDateString()));
        $letters = ['present' => 'P', 'late' => 'L', 'half_day' => 'H', 'absent' => 'A', 'leave' => 'V'];

        $rows = $staff->map(function (StaffMember $member) use ($days, $marks, $letters, $today) {
            $own = $marks->get($member->id, collect());
            $cells = array_map(function (CarbonImmutable $day) use ($member, $own, $letters, $today) {
                $date = $day->toDateString();
                if ($mark = $own->get($date)) {
                    return ['letter' => $letters[$mark->status], 'status' => $mark->status];
                }
                $employed = $date >= $member->joined_on->toDateString() && (! $member->left_on || $date <= $member->left_on->toDateString());
                if ($employed && $this->calendar->dayOff($member, $day)) {
                    return ['letter' => 'O', 'status' => 'off'];
                }

                return ['letter' => $employed && $date < $today->toDateString() ? '?' : '', 'status' => 'none'];
            }, $days);

            return ['member' => $member, 'cells' => $cells, 'minutes' => (int) $own->sum('worked_minutes'),
                'totals' => array_map(fn ($s) => $own->where('status', $s)->count(), array_combine(array_keys($letters), array_keys($letters)))];
        });

        return ['month' => $month, 'days' => $days, 'rows' => $rows, 'thisMonth' => $today->format('Y-m')];
    }

    private function staffOn(Request $request, string $from, string $to): Collection
    {
        return StaffMember::with('department')->whereDate('joined_on', '<=', $to)
            ->where(fn ($q) => $q->where('status', 'active')->orWhereDate('left_on', '>=', $from))
            ->when($request->integer('department'), fn ($q, $id) => $q->where('department_id', $id))
            ->orderBy('name')->get();
    }
}
