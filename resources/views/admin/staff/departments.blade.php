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
                <td><strong>{{ $d->name }}</strong></td>
                <td style="white-space:normal; color:#475569;">{{ $d->description ?: '—' }}</td>
                <td><a href="{{ route('admin.staff.index', ['department' => $d->id]) }}">{{ $d->members_count }}</a></td>
                <td style="text-align:right; white-space:nowrap;">
                    @if($can('staff-departments.edit'))<button type="button" class="btn-tbl-copy" data-bs-toggle="modal" data-bs-target="#depEdit" data-action="{{ route('admin.staff-departments.update', $d->id) }}" data-name="{{ $d->name }}" data-description="{{ $d->description }}">Edit</button>@endif
                    @if($can('staff-departments.delete'))<form method="POST" action="{{ route('admin.staff-departments.destroy', $d->id) }}" class="d-inline" onsubmit="return confirm({{ Js::from("Delete {$d->name}?") }});">@csrf @method('DELETE')<button class="btn-tbl-copy" style="color:#b42323;">Delete</button></form>@endif
                </td>
            </tr>
        @empty<tr><td colspan="4" class="text-center py-4 st-muted">No departments yet.</td></tr>@endforelse</tbody>
    </table></div></div>
</div>

@if($can('staff-departments.edit'))
<div class="modal fade" id="depEdit" tabindex="-1" aria-labelledby="depEditTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" class="modal-content">@csrf @method('PUT')
            <div class="modal-header">
                <h2 class="modal-title" id="depEditTitle" style="font-size:16px; font-weight:700;">Edit department</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="st-label" for="den">Name</label><input id="den" name="name" class="form-control mb-3" maxlength="80" required>
                <label class="st-label" for="ded">Description</label><input id="ded" name="description" class="form-control" maxlength="255">
            </div>
            <div class="modal-footer"><button type="button" class="btn-tbl-copy" data-bs-dismiss="modal">Cancel</button><button class="btn-add-primary">Save</button></div>
        </form>
    </div>
</div>
<script>
document.getElementById('depEdit').addEventListener('show.bs.modal', function (e) {
    const d = e.relatedTarget.dataset;
    this.querySelector('form').action = d.action;
    this.querySelector('[name=name]').value = d.name;
    this.querySelector('[name=description]').value = d.description;
});
</script>
@endif
@endsection
