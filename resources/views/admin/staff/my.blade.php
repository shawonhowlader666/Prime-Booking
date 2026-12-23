@extends('layouts.admin')
@section('title', 'My Workspace | PRIME BOOKING Admin')
@section('content')
@include('admin.staff._head', ['title' => $member ? 'Hello, ' . $member->name : 'My Workspace', 'crumb' => 'My Workspace'])
<div class="page-content-area" style="padding-top:16px;">
@if(! $member)
    <div class="st-card"><div class="st-body">Your account has no staff record, so there is no attendance, leave or salary to show.</div></div>
@else
@php
    $css = ['present' => 'st-green', 'late' => 'st-amber', 'half_day' => 'st-amber', 'absent' => 'st-red', 'leave' => 'st-blue', 'pending' => 'st-amber', 'approved' => 'st-green', 'rejected' => 'st-red', 'cancelled' => 'st-grey'];
    $time = fn ($t) => $t?->setTimezone($zone)->format('h:i A') ?? '—';
@endphp
<div class="row g-3">
    <div class="col-lg-4">
        <section class="st-card"><h2>Today, {{ $today->format('l d M') }}</h2><div class="st-body">
            @if($dayOff)<p class="st-muted">{{ $dayOff }}</p>@endif
            @if($open)
                <p style="font-size:14px;">Checked in at <strong>{{ $time($open->check_in) }}</strong>{{ $open->status === 'late' ? ' (late)' : '' }}</p>
                <form method="POST" action="{{ route('admin.my.check-out') }}">@csrf<button class="btn-add-primary" style="height:42px; padding:0 24px;">Check out</button></form>
            @elseif($mark?->check_in)
                <p class="m-0" style="font-size:14px;">{{ $time($mark->check_in) }} – {{ $time($mark->check_out) }}, worked <strong>{{ $mark->workedLabel() }}</strong></p>
            @elseif($mark?->status === 'leave')
                <p class="m-0">You are on approved leave.</p>
            @else
                <p class="st-muted">Shift {{ $member->shift_start }}–{{ $member->shift_end }}</p>
                <form method="POST" action="{{ route('admin.my.check-in') }}">@csrf<button class="btn-add-primary" style="height:42px; padding:0 24px;">Check in</button></form>
            @endif
        </div></section>
        <section class="st-card"><h2>My job</h2><div class="st-body"><dl class="st-dl"><dt>Code</dt><dd>{{ $member->employee_code }}</dd><dt>Designation</dt><dd>{{ $member->designation ?: '—' }}</dd><dt>Department</dt><dd>{{ $member->department?->name ?? '—' }}</dd><dt>Reports to</dt><dd>{{ $member->manager?->name ?? '—' }}</dd><dt>Role</dt><dd>{{ $member->role?->name ?? 'None yet' }}</dd></dl>
            <div class="d-flex flex-wrap gap-2 mt-3"><a href="{{ route('admin.my.password') }}" class="btn-tbl-copy">Change password</a><a href="{{ route('two-factor.settings') }}" class="btn-tbl-copy">Two-step sign-in</a></div></div></section>
    </div>
    <div class="col-lg-8">
        <section class="st-card"><h2>This month</h2><div class="st-body">
            <p style="font-size:13px;">Present {{ $summary['present'] }}, late {{ $summary['late'] }}, half day {{ $summary['half_day'] }}, absent {{ $summary['absent'] }}, leave {{ $summary['leave'] }}. Worked {{ round($summary['minutes'] / 60, 1) }} hours.</p>
            <div class="table-responsive"><table class="table table-stockifly mb-0"><thead><tr><th>Date</th><th>Status</th><th>In</th><th>Out</th><th>Worked</th></tr></thead><tbody>@forelse($recent as $a)<tr><td>{{ $a->work_date->format('D d M') }}</td><td><span class="st-pill {{ $css[$a->status] }}">{{ \App\Models\StaffAttendance::STATUSES[$a->status] }}</span></td><td>{{ $time($a->check_in) }}</td><td>{{ $time($a->check_out) }}</td><td>{{ $a->workedLabel() }}</td></tr>@empty<tr><td colspan="5" class="st-muted text-center py-3">No attendance yet.</td></tr>@endforelse</tbody></table></div>
        </div></section>
        <section class="st-card"><h2>My leave</h2><div class="st-body">
            <div class="d-flex flex-wrap gap-2 mb-3">@foreach($balances as $b)<span class="st-pill st-blue">{{ $b['type']->name }}: {{ $b['left'] === null ? 'no limit' : $b['left'] . ' left' }}</span>@endforeach</div>
            <form method="POST" action="{{ route('admin.my.leave.store') }}" class="row g-3 mb-3">@csrf @include('admin.staff._leave_fields', ['types' => collect($balances)->pluck('type')])<div class="col-12 col-md-3 d-flex align-items-end"><button class="btn-add-primary" style="height:38px;">Ask for leave</button></div></form>
            @foreach($leaves as $l)<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2" style="font-size:13px;border-top:1px solid #f0f0f0;"><span>{{ $l->type->name }}, {{ $l->period() }} ({{ $l->days }} day)@if($l->decision_note)<span class="st-muted d-block">{{ $l->decision_note }}</span>@endif</span><span class="d-inline-flex gap-2 align-items-center"><span class="st-pill {{ $css[$l->status] }}">{{ $l->status === 'pending' ? 'Waiting' : ucfirst($l->status) }}</span>@if($l->status === 'pending')<form method="POST" action="{{ route('admin.my.leave.cancel', $l->id) }}">@csrf<button class="btn-tbl-copy">Withdraw</button></form>@endif</span></div>@endforeach
        </div></section>
        <section class="st-card"><h2>My payslips</h2><div class="st-body">@forelse($payslips as $p)<a href="{{ route('admin.my.payslip', $p->id) }}" class="btn-tbl-copy me-1 mb-1">{{ $p->monthLabel() }}: ৳{{ number_format((float) $p->net) }}</a>@empty<p class="st-muted m-0">No paid salary yet.</p>@endforelse</div></section>
    </div>
</div>
@endif
</div>
@endsection
