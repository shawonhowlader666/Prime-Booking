@extends('layouts.admin')
@section('title', 'Attendance month sheet | PRIME BOOKING Admin')
@section('content')
@component('admin.staff._head', ['title' => 'Attendance: ' . $days[0]->format('F Y'), 'crumb' => 'Attendance'])
    @slot('actions')@if(\App\Services\Auth\AdminAccess::can(auth()->user(), 'staff-attendance.export'))<a href="{{ route('admin.staff-attendance.export', ['month' => $month, 'department' => request('department')]) }}" class="btn-export-csv"><i class="fa-solid fa-file-csv"></i> CSV</a>@endif <a href="{{ route('admin.staff-attendance.index') }}" class="btn-tbl-copy">Day view</a>@endslot
@endcomponent
@php $css = ['present' => 'st-green', 'late' => 'st-amber', 'half_day' => 'st-amber', 'absent' => 'st-red', 'leave' => 'st-blue', 'off' => 'st-grey', 'none' => '']; @endphp
<div class="page-content-area" style="padding-top:16px;">
    <form method="GET"><div class="d-flex flex-wrap gap-2 align-items-end">
        <div><label class="st-label" for="mm">Month</label><input id="mm" type="month" name="month" value="{{ $month }}" max="{{ $thisMonth }}" class="form-control"></div>
        <div><label class="st-label" for="mp">Department</label><select id="mp" name="department" class="form-select"><option value="">All</option>@foreach($departments as $dep)<option value="{{ $dep->id }}" @selected(request()->integer('department') === $dep->id)>{{ $dep->name }}</option>@endforeach</select></div>
        <button class="btn-add-primary" style="height:38px;">Show</button>
        <span class="st-muted ms-auto">P present, L late, H half day, A absent, V leave, O day off, ? not marked</span>
    </div></form>
    <div class="data-table-card p-0"><div class="table-responsive"><table class="table mb-0" style="font-size:12px;">
        <thead><tr><th style="position:sticky;left:0;background:#fff;z-index:1;min-width:150px;">Staff</th>@foreach($days as $day)<th class="text-center" style="padding:6px 4px;">{{ $day->format('j') }}<div class="st-muted" style="font-size:10px;">{{ $day->format('D')[0] }}</div></th>@endforeach<th>P</th><th>L</th><th>H</th><th>A</th><th>V</th><th>Hours</th></tr></thead>
        <tbody>@forelse($rows as $row)
            <tr><td style="position:sticky;left:0;background:#fff;"><a href="{{ route('admin.staff.show', $row['member']->id) }}">{{ $row['member']->name }}</a></td>
            @foreach($row['cells'] as $c)<td class="text-center {{ $css[$c['status']] }}" style="padding:6px 4px; font-weight:700;">{{ $c['letter'] }}</td>@endforeach
            @foreach($row['totals'] as $t)<td><strong>{{ $t }}</strong></td>@endforeach<td>{{ round($row['minutes'] / 60, 1) }}</td></tr>
        @empty<tr><td colspan="{{ count($days) + 7 }}" class="text-center py-5 st-muted">Nobody was employed in this month.</td></tr>@endforelse</tbody>
    </table></div></div>
</div>
@endsection
