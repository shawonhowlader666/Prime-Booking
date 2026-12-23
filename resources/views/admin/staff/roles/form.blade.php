@extends('layouts.admin')
@section('title', ($role->exists ? $role->name : 'New Role') . ' | PRIME BOOKING Admin')
@section('content')
@include('admin.staff._head', ['title' => $role->exists ? 'Role: ' . $role->name : 'New Role', 'crumb' => 'Roles & Permissions'])
<div class="page-content-area" style="padding-top:16px; max-width:1100px;">
@if($role->full_access)<div class="st-card"><div class="st-body" style="font-size:13px;">The full administrator has every permission, also those added later. Copy the role to make a smaller one.</div></div>
@elseif($locked)<div class="st-card"><div class="st-body" style="font-size:13px;">You can look, but not change this role: it is your own, or it can do more than your account.</div></div>@endif
<form method="POST" action="{{ $role->exists ? route('admin.staff-roles.update', $role->id) : route('admin.staff-roles.store') }}">
    @csrf @if($role->exists) @method('PUT') @endif
    <section class="st-card"><div class="st-body row g-3">
        <div class="col-md-4"><label class="st-label" for="rn">Role name</label><input id="rn" name="name" value="{{ old('name', $role->name) }}" class="form-control @error('name') is-invalid @enderror" maxlength="80" required {{ $locked ? 'disabled' : '' }}>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="st-label" for="rd">What this job does</label><input id="rd" name="description" value="{{ old('description', $role->description) }}" class="form-control" maxlength="255" {{ $locked ? 'disabled' : '' }}></div>
        <div class="col-md-2"><label class="st-label" for="rc">Colour</label><input id="rc" type="color" name="color" value="{{ old('color', $role->color) }}" class="form-control form-control-color w-100" {{ $locked ? 'disabled' : '' }}></div>
    </div></section>
    @include('admin.staff._ticks', ['held' => old('permissions', $held), 'disabled' => $locked])
    <div class="d-flex gap-2">@unless($locked)<button class="btn-add-primary" style="height:38px; padding:0 20px;">Save role</button>@endunless<a href="{{ route('admin.staff-roles.index') }}" class="btn-tbl-copy" style="height:38px;">{{ $locked ? 'Back' : 'Cancel' }}</a></div>
</form>
</div>
@endsection
