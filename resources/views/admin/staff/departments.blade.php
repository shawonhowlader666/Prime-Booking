@extends('layouts.admin')
@section('title', 'Departments | PRIME BOOKING Admin')
@section('content')
@php $can = fn ($p) => \App\Services\Auth\AdminAccess::can(auth()->user(), $p); @endphp
@include('admin.staff._head', ['title' => 'Departments'])
<div class="page-content-area" style="padding-top:16px;">
    @if($can('staff-departments.create'))
    <form method="POST" action="{{ route('admin.staff-departments.store') }}" class="st-card"><h2>Add department</h2><div class="st-body d-flex flex-wrap gap-2 align-items-end">@csrf
        <div style="flex:1 1 200px;"><label class="st-label" for="dn">Name</label><input id="dn" name="name" class="form-control" maxlength="80" required></div>
        <div style="flex:2 1 260px;"><label class="st-label" for="dd">Description</label><input id="dd" name="description" class="form-control" maxlength="255"></div>
        <button class="btn-add-primary" style="height:38px;">Add</button>
    </div></form>
    @endif
    <div class="data-table-card p-0"><div class="table-responsive"><table class="table table-stockifly mb-0 align-middle">
        <thead><tr><th>Department</th><th>Description</th><th>Working staff</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>@forelse($departments as $d)
            <tr>
                <td><input form="dep{{ $d->id }}" name="name" value="{{ $d->name }}" class="form-control form-control-sm" aria-label="Name" maxlength="80" required {{ $can('staff-departments.edit') ? '' : 'disabled' }}></td>
                <td><input form="dep{{ $d->id }}" name="description" value="{{ $d->description }}" class="form-control form-control-sm" aria-label="Description" maxlength="255" {{ $can('staff-departments.edit') ? '' : 'disabled' }}></td>
                <td><a href="{{ route('admin.staff.index', ['department' => $d->id]) }}">{{ $d->members_count }}</a></td>
                <td style="text-align:right; white-space:nowrap;">
                    @if($can('staff-departments.edit'))<form id="dep{{ $d->id }}" method="POST" action="{{ route('admin.staff-departments.update', $d->id) }}" class="d-inline">@csrf @method('PUT')<button class="btn-tbl-copy">Save</button></form>@endif
                    @if($can('staff-departments.delete'))<form method="POST" action="{{ route('admin.staff-departments.destroy', $d->id) }}" class="d-inline" onsubmit="return confirm({{ Js::from("Delete {$d->name}?") }});">@csrf @method('DELETE')<button class="btn-tbl-copy" style="color:#b42323;">Delete</button></form>@endif
                </td>
            </tr>
        @empty<tr><td colspan="4" class="text-center py-4 st-muted">No departments yet.</td></tr>@endforelse</tbody>
    </table></div></div>
</div>
@endsection
