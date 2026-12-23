@extends('layouts.admin')
@section('title', 'Change password | PRIME BOOKING Admin')
@section('content')
@include('admin.staff._head', ['title' => $forced ? 'Set your own password' : 'Change password'])
<div class="page-content-area" style="padding-top:16px; max-width:480px;">
<form method="POST" action="{{ route('admin.my.password.update') }}" class="st-card">@csrf @method('PUT')<div class="st-body">
    @if($forced)<p style="font-size:13px;">Your password was set by someone else. Choose your own to continue.</p>@endif
    @foreach(['current_password' => ['Current password', 'current-password'], 'password' => ['New password', 'new-password'], 'password_confirmation' => ['New password again', 'new-password']] as $f => [$l, $ac])
    <div class="mb-3"><label class="st-label" for="{{ $f }}">{{ $l }}</label><input id="{{ $f }}" type="password" name="{{ $f }}" autocomplete="{{ $ac }}" class="form-control @error($f) is-invalid @enderror" required>@error($f)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    @endforeach
    <p class="st-muted">8 or more characters with letters and numbers.</p>
    <button class="btn-add-primary" style="height:38px;">Save password</button>
</div></form></div>
@endsection
