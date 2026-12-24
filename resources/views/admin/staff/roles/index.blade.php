@extends('layouts.admin')
@section('title', 'Roles & Permissions | PRIME BOOKING Admin')
@section('content')
@php $can = fn ($p) => \App\Services\Auth\AdminAccess::can(auth()->user(), $p); @endphp
@component('admin.staff._head', ['title' => 'Roles & Permissions'])
    @slot('actions')@if($can('staff-roles.create'))<a href="{{ route('admin.staff-roles.create') }}" class="btn-add-primary" style="height:36px;"><i class="fa-solid fa-plus"></i> New Role</a>@endif @endslot
@endcomponent
<div class="page-content-area" style="padding-top:16px;">
<div class="data-table-card p-0"><div class="table-responsive pb-table-scroll" style="min-height:260px;">
<table class="table table-stockifly mb-0 align-middle">
    <thead><tr><th data-split="Role|About">Role</th><th>Menus it opens</th><th>Permissions</th><th>Staff</th><th style="text-align:right;">Actions</th></tr></thead>
    <tbody>
    @foreach($roles as $role)
        @php $list = $role->permissionList(); $menus = collect($groups)->filter(fn ($g) => collect($g['items'])->keys()->contains(fn ($k) => in_array("{$k}.view", $list, true)))->pluck('label'); @endphp
        <tr>
            <td style="min-width:220px;"><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:{{ $role->color }};margin-right:6px;"></span><strong>{{ $role->name }}</strong><div class="st-muted" style="white-space:normal;">{{ $role->description }}</div></td>
            <td style="white-space:normal; min-width:240px;">{{ $role->full_access ? 'Everything' : $menus->join(', ') }}</td>
            <td>{{ count($list) }} of {{ $total }}</td>
            <td><a href="{{ route('admin.staff.index', ['role' => $role->id]) }}">{{ $role->members_count }}</a></td>
            <td style="text-align:right;">
                <div class="dropdown d-inline-block"><button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions for {{ $role->name }}" style="width:32px;height:32px;padding:0;"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size:12.5px;">
                        <li><a class="dropdown-item py-2" href="{{ route('admin.staff-roles.edit', $role->id) }}"><i class="fa-solid fa-square-check me-2 text-primary"></i>{{ $role->full_access || ! $can('staff-roles.edit') ? 'See ticks' : 'Edit ticks' }}</a></li>
                        @if($can('staff-roles.create'))<li><form method="POST" action="{{ route('admin.staff-roles.duplicate', $role->id) }}" class="m-0">@csrf<button class="dropdown-item py-2"><i class="fa-solid fa-copy me-2"></i>Copy</button></form></li>@endif
                        @if($role->is_system && ! $role->full_access && $can('staff-roles.edit'))<li><form method="POST" action="{{ route('admin.staff-roles.reset', $role->id) }}" class="m-0" onsubmit="return confirm('Put the default ticks of this role back?');">@csrf<button class="dropdown-item py-2"><i class="fa-solid fa-rotate-left me-2"></i>Reset to default</button></form></li>@endif
                        @if(! $role->is_system && $can('staff-roles.delete'))<li><form method="POST" action="{{ route('admin.staff-roles.destroy', $role->id) }}" class="m-0" onsubmit="return confirm({{ Js::from("Delete role {$role->name}?") }});">@csrf @method('DELETE')<button class="dropdown-item py-2 text-danger"><i class="fa-solid fa-trash me-2"></i>Delete</button></form></li>@endif
                    </ul></div>
            </td>
        </tr>
    @endforeach
    </tbody>
</table></div></div>
</div>
@endsection
