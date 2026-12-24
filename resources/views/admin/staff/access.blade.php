@extends('layouts.admin')
@section('title', 'Role & access of ' . $member->name . ' | PRIME BOOKING Admin')
@section('content')
@component('admin.staff._head', ['title' => 'Role & access: ' . $member->name, 'crumb' => 'Role & access'])
    @slot('actions')<a href="{{ route('admin.staff.show', $member->id) }}" class="btn-tbl-copy">Back to profile</a>@endslot
@endcomponent
@php $login = $member->hasLogin(); $super = $login && $member->user->isSuperAdmin(); @endphp
<div class="page-content-area" style="padding-top:16px;">
@if($super)
    <div class="st-card"><div class="st-body">A Super Admin always has the whole panel. There is nothing to tick.</div></div>
@else
@unless($mayManage)<div class="st-card" style="border-color:#ffd591;"><div class="st-body" style="font-size:13px;">You can look, but not change this: it is your own access, the person can do more than you, or your role does not allow it.</div></div>@endunless
<div class="row g-3">
    <div class="col-lg-8 order-2 order-lg-1">
        @if($login)
        <form method="POST" action="{{ route('admin.staff.access.update', $member->id) }}">
            @csrf @method('PUT')
            <section class="st-card"><div class="st-body d-flex flex-wrap align-items-end gap-3">
                <div style="flex:1 1 200px;"><label class="st-label" for="stRole">Role</label>
                    <select id="stRole" name="staff_role_id" class="form-select" {{ $mayManage ? '' : 'disabled' }}>@foreach($roles as $r)<option value="{{ $r->id }}" @selected($r->id === $member->staff_role_id)>{{ $r->name }}</option>@endforeach</select></div>
                <div style="flex:1 1 130px;" class="st-muted" id="stDiff" aria-live="polite"></div>
                @if($mayManage)<button type="button" class="btn-tbl-copy" id="stBack" style="height:38px;">Back to role default</button><button class="btn-add-primary" style="height:38px;">Save access</button>@endif
            </div></section>
            @include('admin.staff._ticks', ['disabled' => ! $mayManage])
            @if($mayManage)<button class="btn-add-primary" style="height:38px;">Save access</button>@endif
        </form>
        <script>
        (function () {
            const roles = @json($roles->mapWithKeys(fn ($r) => [$r->id => $r->permissionList()]));
            const select = document.getElementById('stRole'), diff = document.getElementById('stDiff');
            const show = function () {
                const base = new Set(roles[select.value] || []), now = new Set(window.stGetTicks());
                const more = [...now].filter(p => !base.has(p)).length, less = [...base].filter(p => !now.has(p)).length;
                diff.textContent = more || less ? 'Different from the role for this person: ' + more + ' extra, ' + less + ' taken away.' : 'Exactly what the role gives.';
            };
            document.getElementById('stTicks').addEventListener('ticks-changed', show);
            select.addEventListener('change', () => window.stSetTicks(roles[select.value] || []));
            document.getElementById('stBack')?.addEventListener('click', () => window.stSetTicks(roles[select.value] || []));
            show();
        })();
        </script>
        @elseif($mayManage)
        <form method="POST" action="{{ route('admin.staff.access.give', $member->id) }}" class="st-card">
            @csrf
            <h2>Give {{ $member->name }} a panel login</h2>
            <div class="st-body row g-3">
                <div class="col-md-4"><label class="st-label" for="gr">Role</label><select id="gr" name="staff_role_id" class="form-select" required><option value="">Choose a role</option>@foreach($roles as $r)<option value="{{ $r->id }}" @selected((int) old('staff_role_id', $member->staff_role_id) === $r->id)>{{ $r->name }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="st-label" for="ge">Sign-in e-mail</label><input id="ge" type="email" name="login_email" value="{{ old('login_email', $member->user?->email ?? $member->email) }}" class="form-control @error('login_email') is-invalid @enderror" required>@error('login_email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-4">@include('admin.staff._password')</div>
                <div class="col-12"><button class="btn-add-primary" style="height:38px;">Give login</button></div>
            </div>
        </form>
        @else
        <div class="st-card"><div class="st-body">This person has no panel login.</div></div>
        @endif
    </div>
    @if($login)
    <div class="col-lg-4 order-1 order-lg-2">
        <section class="st-card"><h2>Login</h2><div class="st-body">
            <dl class="st-dl mb-3">
                <dt>E-mail</dt><dd>{{ $member->user->email }}</dd>
                <dt>Last sign-in</dt><dd>{{ $member->user->last_login_at?->diffForHumans() ?? 'Never' }}</dd>
                <dt>Two-step sign-in</dt><dd>{{ $twoFactor ? 'On' : 'Off' }}</dd>
                <dt>Password</dt><dd>{{ $member->user->must_change_password ? 'Must be changed at next sign-in' : 'Set by the person' }}</dd>
            </dl>
            @if($mayManage)
            <form method="POST" action="{{ route('admin.staff.access.password', $member->id) }}" class="mb-3">@csrf @include('admin.staff._password')<button class="btn-tbl-copy mt-2">Set new password</button></form>
            <div class="d-flex flex-wrap gap-2">
                @if($twoFactor)<form method="POST" action="{{ route('admin.staff.access.two-factor', $member->id) }}" onsubmit="return confirm('Turn off two-step sign-in, for example after a lost phone?');">@csrf<button class="btn-tbl-copy">Reset two-step sign-in</button></form>@endif
                <form method="POST" action="{{ route('admin.staff.access.sign-out', $member->id) }}">@csrf<button class="btn-tbl-copy">Sign out everywhere</button></form>
                <form method="POST" action="{{ route('admin.staff.access.take', $member->id) }}" onsubmit="return confirm('Turn this login off? The person is signed out at once.');">@csrf<button class="btn-tbl-copy" style="color:#b42323;">Turn login off</button></form>
            </div>
            @endif
        </div></section>
    </div>
    @endif
</div>
@endif
</div>
@endsection
