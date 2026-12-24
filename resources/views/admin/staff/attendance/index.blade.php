@extends('layouts.admin')
@section('title', 'Attendance | PRIME BOOKING Admin')
@section('content')
@php $edit = \App\Services\Auth\AdminAccess::can(auth()->user(), 'staff-attendance.edit'); $d = \Carbon\CarbonImmutable::parse($date); @endphp
@component('admin.staff._head', ['title' => 'Attendance: ' . $d->format('l, d M Y'), 'crumb' => 'Attendance'])
    @slot('actions')<a href="{{ route('admin.staff-attendance.month', ['month' => $d->format('Y-m')]) }}" class="btn-tbl-copy"><i class="fa-solid fa-table"></i> Month sheet</a>@endslot
@endcomponent
<div class="page-content-area" style="padding-top:16px;">
    <form method="GET"><div class="d-flex flex-wrap gap-2 align-items-end">
        <a class="btn-tbl-copy" style="height:38px;" href="{{ route('admin.staff-attendance.index', ['date' => $d->subDay()->toDateString(), 'department' => request('department')]) }}" aria-label="Previous day"><i class="fa-solid fa-chevron-left"></i></a>
        <div><label class="st-label" for="ad">Date</label><input id="ad" type="date" name="date" value="{{ $date }}" max="{{ $today }}" class="form-control"></div>
        <div><label class="st-label" for="ap">Department</label><select id="ap" name="department" class="form-select"><option value="">All</option>@foreach($departments as $dep)<option value="{{ $dep->id }}" @selected(request()->integer('department') === $dep->id)>{{ $dep->name }}</option>@endforeach</select></div>
        <button class="btn-add-primary" style="height:38px;">Show</button>
        @if($date < $today)<a class="btn-tbl-copy" style="height:38px;" href="{{ route('admin.staff-attendance.index', ['date' => $d->addDay()->toDateString(), 'department' => request('department')]) }}" aria-label="Next day"><i class="fa-solid fa-chevron-right"></i></a>@endif
        @if($edit)<button type="button" class="btn-tbl-copy ms-auto" style="height:38px;" onclick="document.querySelectorAll('select[data-empty]').forEach(s=>{if(!s.value)s.value='present'})">Mark the rest present</button>@endif
    </div></form>
    <form method="POST" action="{{ route('admin.staff-attendance.save') }}">@csrf<input type="hidden" name="date" value="{{ $date }}">
    <div class="data-table-card p-0"><div class="table-responsive"><table class="table table-stockifly mb-0 align-middle">
        <thead><tr><th data-split="Staff|Staff ID|Department">Staff</th><th data-split="Shift|Entered By">Shift</th><th>Status</th><th>In</th><th>Out</th><th>Worked</th><th>Note</th></tr></thead>
        <tbody>@forelse($staff as $m)
            @php $a = $marks[$m->id] ?? null; $n = "rows[{$m->id}]"; $lock = ! $edit || ($m->user_id === auth()->id() && ! auth()->user()->isSuperAdmin()); @endphp
            <tr>
                <td><strong>{{ $m->name }}</strong><div class="st-muted">{{ $m->employee_code }}{{ $m->department ? ' · ' . $m->department->name : '' }}</div></td>
                <td>{{ $m->shift_start }}–{{ $m->shift_end }}@if($off[$m->id])<div class="st-muted">{{ $off[$m->id] }}</div>@endif</td>
                <td><select name="{{ $n }}[status]" class="form-select form-select-sm" aria-label="Status of {{ $m->name }}" style="min-width:120px;" {{ $lock ? 'disabled' : '' }} {{ ! $a && ! $off[$m->id] && ! $lock ? 'data-empty' : '' }}><option value="">{{ $off[$m->id] ? 'Day off' : 'Not marked' }}</option>@foreach(\App\Models\StaffAttendance::STATUSES as $k => $l)<option value="{{ $k }}" @selected($a?->status === $k)>{{ $l }}</option>@endforeach</select></td>
                <td><input type="time" name="{{ $n }}[check_in]" value="{{ $a?->check_in?->setTimezone($zone)->format('H:i') }}" class="form-control form-control-sm" aria-label="In" {{ $lock ? 'disabled' : '' }}></td>
                <td><input type="time" name="{{ $n }}[check_out]" value="{{ $a?->check_out?->setTimezone($zone)->format('H:i') }}" class="form-control form-control-sm" aria-label="Out" {{ $lock ? 'disabled' : '' }}></td>
                <td>{{ $a?->workedLabel() ?? '—' }}</td>
                <td><input name="{{ $n }}[note]" value="{{ $a?->note }}" maxlength="255" class="form-control form-control-sm" aria-label="Note" style="min-width:140px;" {{ $lock ? 'disabled' : '' }}></td>
            </tr>
        @empty<tr><td colspan="7" class="text-center py-5 st-muted">Nobody was employed on this day.</td></tr>@endforelse</tbody>
    </table></div></div>
    @if($edit && $staff->isNotEmpty())<button class="btn-add-primary mt-3" style="height:38px; padding:0 20px;">Save attendance</button>@endif
    </form>
</div>
@endsection
