@extends('layouts.admin')
@section('title', 'Leave & Holidays | PRIME BOOKING Admin')
@section('content')
@php $can = fn ($p) => \App\Services\Auth\AdminAccess::can(auth()->user(), "staff-leave.{$p}"); $css = ['pending' => 'st-amber', 'approved' => 'st-green', 'rejected' => 'st-red', 'cancelled' => 'st-grey']; @endphp
@include('admin.staff._head', ['title' => 'Leave & Holidays'])
<div class="page-content-area" style="padding-top:16px;">
    <div class="d-flex flex-wrap gap-2 mb-3">@foreach(['pending' => "Waiting ({$pending})", 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', 'all' => 'All'] as $k => $l)<a href="{{ route('admin.staff-leave.index', ['status' => $k]) }}" class="{{ $status === $k ? 'btn-add-primary' : 'btn-tbl-copy' }}">{{ $l }}</a>@endforeach</div>
    <div class="data-table-card p-0 mb-3"><div class="table-responsive"><table class="table table-stockifly mb-0 align-middle">
        <thead><tr><th data-split="Staff|Department">Staff</th><th data-split="Kind|Pay">Kind</th><th>Dates</th><th>Days</th><th>Reason</th><th data-split="Status|Answer">Status</th><th style="text-align:right;">Action</th></tr></thead>
        <tbody>@forelse($requests as $r)
            <tr>
                <td><a href="{{ route('admin.staff.show', $r->staff_member_id) }}"><strong>{{ $r->member->name }}</strong></a><div class="st-muted">{{ $r->member->department?->name }}</div></td>
                <td>{{ $r->type->name }}<div class="st-muted">{{ $r->type->is_paid ? 'Paid' : 'Unpaid' }}</div></td>
                <td>{{ $r->period() }}</td><td>{{ $r->days }}</td><td style="white-space:normal; max-width:260px;">{{ $r->reason }}</td>
                <td><span class="st-pill {{ $css[$r->status] }}">{{ $r->status === 'pending' ? 'Waiting' : ucfirst($r->status) }}</span>@if($r->decider)<div class="st-muted" style="white-space:normal; min-width:170px;">{{ $r->decider->name }}{{ $r->decision_note ? ': ' . $r->decision_note : '' }}</div>@endif</td>
                <td style="text-align:right;">
                    @if($r->status === 'pending' && $can('approve'))
                    <form method="POST" action="{{ route('admin.staff-leave.decide', $r->id) }}" class="d-inline-flex gap-1 align-items-center">@csrf<input name="decision_note" class="form-control form-control-sm" placeholder="Note (needed to refuse)" aria-label="Note" maxlength="500" style="width:170px;"><button name="decision" value="approve" class="btn-add-primary">Approve</button><button name="decision" value="reject" class="btn-tbl-copy" style="color:#b42323;">Reject</button></form>
                    @elseif($r->status === 'approved' && $can('approve'))
                    <form method="POST" action="{{ route('admin.staff-leave.cancel', $r->id) }}" onsubmit="return confirm('Cancel this approved leave?');">@csrf<button class="btn-tbl-copy">Cancel leave</button></form>
                    @endif
                </td>
            </tr>
        @empty<tr><td colspan="7" class="text-center py-5 st-muted">No leave requests here.</td></tr>@endforelse</tbody>
    </table></div><x-table-footer :items="$requests" :perPage="25" /></div>

    @if($can('create'))
    <form method="POST" action="{{ route('admin.staff-leave.store') }}" class="st-card">@csrf<h2>Enter leave for someone</h2><div class="st-body row g-3">
        <div class="col-12 col-md-3"><label class="st-label" for="ls">Staff</label><select id="ls" name="staff_member_id" class="form-select" required><option value="">Choose</option>@foreach($staff as $s)<option value="{{ $s->id }}" @selected((int) old('staff_member_id') === $s->id)>{{ $s->name }} ({{ $s->employee_code }})</option>@endforeach</select></div>
        @include('admin.staff._leave_fields', ['types' => $types->where('is_active', true)])
        <div class="col-12"><button class="btn-add-primary" style="height:38px;">Enter leave</button></div>
    </div></form>
    @endif

    <div class="row g-3">
        <div class="col-lg-7"><section class="st-card"><h2>Kinds of leave</h2><div class="st-body">
            @foreach($types->push(new \App\Models\StaffLeaveType(['is_paid' => true, 'is_active' => true])) as $t)
            @if($t->exists || $can('edit'))
            <form method="POST" action="{{ $t->exists ? route('admin.staff-leave.types.update', $t->id) : route('admin.staff-leave.types.store') }}" class="d-flex flex-wrap gap-2 align-items-center mb-2">@csrf @if($t->exists) @method('PUT') @endif
                <input name="name" value="{{ $t->name }}" class="form-control" placeholder="New kind" aria-label="Name" data-pb-enhanced="1" maxlength="60" required style="flex:1 1 150px;" {{ $can('edit') ? '' : 'disabled' }}>
                <input name="days_per_year" type="number" min="0" max="366" step="0.5" value="{{ $t->days_per_year }}" class="form-control" placeholder="No limit" aria-label="Days per year" style="width:110px;" {{ $can('edit') ? '' : 'disabled' }}><span class="st-muted">days/year</span>
                <label style="font-size:12.5px;"><input type="checkbox" class="form-check-input" name="is_paid" value="1" @checked($t->is_paid) {{ $can('edit') ? '' : 'disabled' }}> Paid</label>
                <label style="font-size:12.5px;"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($t->is_active) {{ $can('edit') ? '' : 'disabled' }}> In use</label>
                @if($can('edit'))<button class="btn-tbl-copy">{{ $t->exists ? 'Save' : 'Add' }}</button>@endif
            </form>
            @endif
            @endforeach
        </div></section></div>
        <div class="col-lg-5"><section class="st-card"><h2>Holidays</h2><div class="st-body">
            @if($can('edit'))<form method="POST" action="{{ route('admin.staff-leave.holidays.store') }}" class="d-flex flex-wrap gap-2 mb-3">@csrf<input type="date" name="holiday_date" data-pb-enhanced="1" class="form-control" aria-label="Date" required style="width:150px;"><input name="name" class="form-control" placeholder="e.g. Victory Day" aria-label="Name" data-pb-enhanced="1" maxlength="100" required style="flex:1 1 130px;"><button class="btn-tbl-copy">Add</button></form>@endif
            @forelse($holidays as $h)<div class="d-flex justify-content-between align-items-center py-1" style="font-size:13px; border-bottom:1px solid #f5f5f5;"><span>{{ $h->holiday_date->format('d M Y, D') }}: <strong>{{ $h->name }}</strong></span>@if($can('edit'))<form method="POST" action="{{ route('admin.staff-leave.holidays.destroy', $h->id) }}">@csrf @method('DELETE')<button class="btn btn-sm text-danger" aria-label="Remove {{ $h->name }}"><i class="fa-solid fa-xmark"></i></button></form>@endif</div>
            @empty<p class="st-muted m-0">No holidays entered. Leave and attendance then count every working weekday.</p>@endforelse
        </div></section></div>
    </div>
</div>
@endsection
