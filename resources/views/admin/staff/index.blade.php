@extends('layouts.admin')
@section('title', 'All Staff | PRIME BOOKING Admin')
@section('content')
@php
    $me = auth()->user();
    $can = fn ($p) => \App\Services\Auth\AdminAccess::can($me, $p);
@endphp
@component('admin.staff._head', ['title' => 'All Staff'])
    @slot('actions')
        @if($can('staff.export'))<a href="{{ route('admin.staff.export', request()->query()) }}" class="btn-export-csv"><i class="fa-solid fa-file-csv"></i> CSV</a>@endif
        @if($can('staff-roles.view'))<a href="{{ route('admin.staff-roles.index') }}" class="btn-tbl-copy"><i class="fa-solid fa-user-shield"></i> Roles &amp; Permissions</a>@endif
        @if($can('staff.create'))<a href="{{ route('admin.staff.create') }}" class="btn-add-primary" style="height:36px;"><i class="fa-solid fa-plus"></i> Add Staff</a>@endif
    @endslot
@endcomponent

<div class="page-content-area" style="padding-top:16px;">
    @if($unlinked->isNotEmpty())
    <div class="st-card d-flex flex-wrap align-items-center gap-3 px-3 py-2">
        <span class="st-pill st-amber" aria-hidden="true"><i class="fa-solid fa-user-shield"></i></span>
        <span style="flex:1 1 220px; font-size:13px; color:#1e293b;"><b>{{ $unlinked->count() }}</b> <span>admin accounts without a role</span></span>
        <button type="button" class="btn-tbl-copy" data-bs-toggle="modal" data-bs-target="#unlinkedModal">Review</button>
    </div>
    @endif

    <div class="row g-3 mb-3">
        @foreach([['Working staff', $stats['working']], ['With panel login', $stats['logins']], ['Came in today', $stats['in']], ['On leave today', $stats['leave']], ['Leave requests waiting', $stats['pending']]] as [$label, $value])
        <div class="col-6 col-md"><div class="kpi-card" style="padding:14px 18px;"><p class="mb-1" style="font-size:12px; color:#64748b; font-weight:600;">{{ $label }}</p><p class="m-0" style="font-size:20px; font-weight:800; color:#1e293b;">{{ number_format($value) }}</p></div></div>
        @endforeach
    </div>

    <div class="st-card">
        <form method="GET" class="st-body d-flex flex-wrap gap-2 align-items-end">
            <div style="flex:1 1 200px;"><label class="st-label" for="fq">Search</label><input id="fq" type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" class="form-control" placeholder="Name, code, phone, e-mail"></div>
            <div><label class="st-label" for="fr">Role</label><select id="fr" name="role" class="form-select"><option value="">All roles</option>@foreach($roles as $r)<option value="{{ $r->id }}" @selected(request()->integer('role') === $r->id)>{{ $r->name }}</option>@endforeach</select></div>
            <div><label class="st-label" for="fd">Department</label><select id="fd" name="department" class="form-select"><option value="">All departments</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request()->integer('department') === $d->id)>{{ $d->name }}</option>@endforeach</select></div>
            <div><label class="st-label" for="fl">Panel login</label><select id="fl" name="login" class="form-select"><option value="">Any</option><option value="yes" @selected(request('login') === 'yes')>Has login</option><option value="no" @selected(request('login') === 'no')>No login</option></select></div>
            <div><label class="st-label" for="fs">Status</label><select id="fs" name="status" class="form-select">@foreach(\App\Models\StaffMember::STATUSES + ['archived' => 'Archived', 'all' => 'All'] as $k => $l)<option value="{{ $k }}" @selected(request('status', 'active') === $k)>{{ $l }}</option>@endforeach</select></div>
            <button class="btn-add-primary" style="height:38px;">Filter</button>
            <a href="{{ route('admin.staff.index') }}" class="btn-tbl-copy" style="height:38px;">Reset</a>
        </form>
    </div>

    <div class="data-table-card p-0">
        <div class="table-responsive pb-table-scroll" style="min-height:300px;">
            <table class="table table-stockifly mb-0 align-middle" id="staffTable">
                <thead><tr><th data-split="Staff|Staff ID">Staff</th><th data-split="Job|Department">Job</th><th>Role</th><th data-split="Phone|E-mail">Contact</th><th>Today</th><th data-split="Panel Login|Last Sign-in">Panel login</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                @forelse($staff as $m)
                    @php
                        $login = $m->hasLogin(); $manage = $accounts->mayManage($me, $m); $mark = $marks[$m->id] ?? null;
                        $markStyle = ['present' => 'st-green', 'late' => 'st-amber', 'half_day' => 'st-amber', 'absent' => 'st-red', 'leave' => 'st-blue'];
                    @endphp
                    <tr>
                        <td><a href="{{ route('admin.staff.show', $m->id) }}" style="font-weight:700; color:#0f172a; text-decoration:none;">{{ $m->name }}</a><div class="st-muted">{{ $m->employee_code }}</div></td>
                        <td>{{ $m->designation ?: '—' }}<div class="st-muted">{{ $m->department?->name ?? 'No department' }}</div></td>
                        <td>@if($m->role)<span class="st-pill" style="background:{{ $m->role->color }}1a; color:#1e293b; border-left:3px solid {{ $m->role->color }};">{{ $m->role->name }}</span>@if($m->permission_grants || $m->permission_denies)<div class="st-muted">Personal ticks</div>@endif @else <span class="st-muted">None</span>@endif</td>
                        <td>{{ $m->phone }}<div class="st-muted">{{ $m->email }}</div></td>
                        <td>@if($mark)<span class="st-pill {{ $markStyle[$mark] ?? 'st-grey' }}">{{ \App\Models\StaffAttendance::STATUSES[$mark] ?? $mark }}</span>@else<span class="st-muted">Not marked</span>@endif</td>
                        <td>@if($login)<span class="st-pill {{ $m->user->isBlocked() ? 'st-red' : 'st-green' }}">{{ $m->user->isBlocked() ? 'Blocked' : 'On' }}</span><div class="st-muted">{{ $m->user->last_login_at ? $m->user->last_login_at->diffForHumans() : 'Never signed in' }}</div>@else<span class="st-pill st-grey">Off</span>@endif</td>
                        <td><span class="st-pill {{ $m->isWorking() ? 'st-green' : 'st-grey' }}">{{ $m->trashed() ? 'Archived' : \App\Models\StaffMember::STATUSES[$m->status] }}</span></td>
                        <td style="text-align:right;">
                            <div class="dropdown d-inline-block">
                                <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions for {{ $m->name }}" style="width:32px; height:32px; padding:0;"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size:12.5px;">
                                    <li><a class="dropdown-item py-2" href="{{ route('admin.staff.show', $m->id) }}"><i class="fa-solid fa-id-card me-2 text-primary"></i>Profile</a></li>
                                    @if($me->isSuperAdmin() && $login && $m->isWorking() && ! $m->user->isSuperAdmin() && ! $m->user->isBlocked())
                                    <li><form method="POST" action="{{ route('admin.staff.login-as', $m->id) }}" class="m-0" onsubmit="return confirm({{ Js::from("Sign in as {$m->name}? Every action is logged. Use \"Return to admin\" to come back.") }});">@csrf<button class="dropdown-item py-2"><i class="fa-solid fa-right-to-bracket me-2 text-success"></i>Login as {{ $m->name }}</button></form></li>
                                    @endif
                                    @if($m->isWorking())
                                        @if($can('staff-access.view'))<li><a class="dropdown-item py-2" href="{{ route('admin.staff.access.show', $m->id) }}"><i class="fa-solid fa-key me-2 text-warning"></i>Role &amp; access</a></li>@endif
                                        @if($can('staff.edit'))<li><a class="dropdown-item py-2" href="{{ route('admin.staff.edit', $m->id) }}"><i class="fa-solid fa-pen me-2 text-info"></i>Edit</a></li>@endif
                                        @if($login && $manage)
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li><form method="POST" action="{{ route('admin.staff.access.sign-out', $m->id) }}" class="m-0">@csrf<button class="dropdown-item py-2"><i class="fa-solid fa-right-from-bracket me-2"></i>Sign out everywhere</button></form></li>
                                        <li><form method="POST" action="{{ route('admin.staff.access.take', $m->id) }}" class="m-0" onsubmit="return confirm({{ Js::from("Turn off the panel login of {$m->name}? They are signed out at once.") }});">@csrf<button class="dropdown-item py-2 text-danger"><i class="fa-solid fa-lock me-2"></i>Turn login off</button></form></li>
                                        @endif
                                    @elseif($m->trashed() && $can('staff.delete'))
                                        <li><form method="POST" action="{{ route('admin.staff.restore', $m->id) }}" class="m-0">@csrf<button class="dropdown-item py-2"><i class="fa-solid fa-rotate-left me-2"></i>Restore</button></form></li>
                                    @elseif($can('staff.delete'))
                                        <li><form method="POST" action="{{ route('admin.staff.destroy', $m->id) }}" class="m-0" onsubmit="return confirm({{ Js::from("Archive the record of {$m->name}?") }});">@csrf @method('DELETE')<button class="dropdown-item py-2 text-danger"><i class="fa-solid fa-box-archive me-2"></i>Archive</button></form></li>
                                    @endif
                                </ul>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-5 st-muted">No staff found. @if($can('staff.create'))<a href="{{ route('admin.staff.create') }}">Add the first staff member</a>@endif</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-table-footer :items="$staff" :perPage="25" />
    </div>
</div>

@if($unlinked->isNotEmpty())
<div class="modal fade" id="unlinkedModal" tabindex="-1" aria-labelledby="unlinkedTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="unlinkedTitle" style="font-size:16px; font-weight:700;">Admin accounts without a role</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <p class="st-muted m-0 px-3 py-3">Until they have a role, these accounts can open almost the whole panel.</p>
                @foreach($unlinked as $u)
                <div class="d-flex align-items-center gap-3 px-3 py-2" style="border-top:1px solid #eef2f6;">
                    <div style="flex:1; min-width:0;">
                        <div class="text-truncate" translate="no" style="font-size:13px; font-weight:600; color:#0f172a;">{{ $u->name }}</div>
                        <div class="st-muted text-truncate" translate="no">{{ $u->email }}</div>
                    </div>
                    <a href="{{ route('admin.staff.create', ['user' => $u->id]) }}" class="btn-tbl-copy flex-shrink-0">Assign role</a>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif
@endsection
