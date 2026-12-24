@extends('layouts.admin')
@section('title', 'Control ' . $hotel->name . ' | PRIME BOOKING Admin')

@section('content')
@php $open = $hotel->state === 'open'; @endphp
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">{{ $hotel->name }}</h1>
        <div class="d-flex gap-2 flex-wrap">
            @include('admin.pms._support_button')
            <a href="{{ route('admin.pms.show', $hotel) }}" class="btn-table-action"><i class="fa-solid fa-eye"></i> View details</a>
        </div>
    </div>
    <div class="page-breadcrumb mt-2"><a href="{{ route('admin.pms.index') }}">Hotel PMS</a><span class="sep">-</span><strong style="color:#333;">{{ $hotel->code }}</strong></div>
</div>
<div class="page-content-area">
    @include('admin.pms._messages')
    @if($failed)<div class="admin-alert error mb-3"><i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $failed }}</div>@endif
    @if($errors->staff->any())<div class="admin-alert error mb-3"><i class="fa-solid fa-triangle-exclamation me-1"></i> {{ implode(' ', $errors->staff->all()) }}</div>@endif
    @if(session('password_link'))
        <div class="admin-alert info mb-3" style="display:block;"><strong>Password link.</strong> It works once and is shown only now.
            <input readonly class="form-control form-control-sm mt-2" value="{{ session('password_link') }}" onclick="this.select()" aria-label="Password link"></div>
    @endif

    <ul class="nav nav-tabs mb-3">
        @foreach(['menus' => 'Menus & submenus'] + ($open ? ['roles' => 'Roles & permissions', 'staff' => 'Users & passwords'] : []) as $key => $label)
            <li class="nav-item"><a class="nav-link {{ $tab === $key ? 'active' : '' }}" style="font-size:13px;" href="{{ route('admin.pms.control.show', [$hotel, 'tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a></li>
        @endforeach
    </ul>

    @if($tab === 'menus')
        <form method="POST" action="{{ route('admin.pms.control.menus', $hotel) }}" class="form-card">
            @csrf @method('PUT')
            <p style="font-size:13px; color:#64748b;">Ticked menus are shown in this hotel's PMS. The others disappear and cannot be opened, for the owner too.</p>
            @include('admin.pms._menus', ['modules' => $hotel->modules ?? ['core'], 'off' => $hotel->menus_off ?? []])
            <button type="submit" class="btn-add-primary mt-3" style="font-size:13px; height:38px; padding:0 20px; border-radius:4px;">Save menus</button>
        </form>
    @elseif($tab === 'roles' && $role)
        <div class="row g-3">
            <div class="col-lg-3">
                <div class="form-card">
                    <div class="form-section-title">Roles</div>
                    <div class="d-grid gap-1 mb-3">
                        @foreach($roles as $key => $item)
                            @if($key === 'HOTEL_OWNER')<span style="font-size:13px; padding:7px 10px; color:#64748b;">{{ $item['name'] }} ({{ $item['staff'] }}) · everything</span>
                            @else<a href="{{ route('admin.pms.control.show', [$hotel, 'tab' => 'roles', 'role' => $key]) }}" @if($role['key'] === $key) aria-current="true" @endif
                                style="font-size:13px; padding:7px 10px; border-radius:4px; text-decoration:none; {{ $role['key'] === $key ? 'background:#e6f7f4; color:#0f766e; font-weight:700;' : 'color:#334155;' }}">{{ $item['name'] }} ({{ $item['staff'] }})</a>@endif
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('admin.pms.control.roles.save', $hotel) }}">@csrf @method('PUT')
                        <label class="form-label" for="newRole">New role</label>
                        <input id="newRole" name="name" required maxlength="60" class="form-control mb-2" placeholder="Example: Night desk">
                        <button class="btn-table-action primary"><i class="fa-solid fa-plus"></i> Add role</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-9">
                <form method="POST" action="{{ route('admin.pms.control.roles.save', $hotel) }}" class="form-card" id="roleForm">
                    @csrf @method('PUT')
                    <input type="hidden" name="key" value="{{ $role['key'] }}">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div class="form-section-title m-0">What "{{ $role['name'] }}" may do</div>
                        <label class="d-flex align-items-center gap-2" style="font-size:13px;"><input type="checkbox" id="roleAll"> Everything</label>
                    </div>
                    <div class="row g-3">
                        @foreach($permissions as $module => $list)
                            <div class="col-md-6" role="group" aria-label="{{ config("pms.modules.$module", $module) }}">
                                <div style="border:1px solid #e2e8f0; border-radius:4px; padding:12px 14px; height:100%;">
                                    <div class="fw-bold mb-1" style="font-size:13px; color:#0f172a;">{{ config("pms.modules.$module", $module) }}@unless(in_array($module, $hotel->modules ?? [], true))<span style="font-weight:400; color:#b45309;"> · menu is off</span>@endunless</div>
                                    @foreach($list as $permission)
                                        <label class="d-flex align-items-center gap-2" style="font-size:12.5px; color:#334155; min-height:28px;"><input type="checkbox" name="permissions[]" value="{{ $permission['key'] }}" @checked(in_array($permission['key'], $role['permissions'], true))> {{ $permission['label'] }}</label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn-add-primary mt-3" style="font-size:13px; height:38px; padding:0 20px; border-radius:4px;">Save permissions</button>
                </form>
                @if($role['changed'])
                    <form method="POST" action="{{ route('admin.pms.control.roles.destroy', [$hotel, $role['key']]) }}" class="mt-2" onsubmit="return confirm('{{ $role['builtin'] ? 'Put this role back as it was at the start?' : 'Remove this role?' }}');">@csrf @method('DELETE')
                        <button class="btn-table-action danger"><i class="fa-solid {{ $role['builtin'] ? 'fa-rotate-left' : 'fa-trash' }}"></i> {{ $role['builtin'] ? 'Back to the standard permissions' : 'Remove this role' }}</button></form>
                @endif
            </div>
        </div>
        <script>
            (() => {
                const all = document.getElementById('roleAll'), boxes = [...document.querySelectorAll('#roleForm [name="permissions[]"]')];
                const show = () => { const n = boxes.filter((b) => b.checked).length; all.checked = n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; };
                all.addEventListener('change', () => boxes.forEach((b) => { b.checked = all.checked; }));
                boxes.forEach((b) => b.addEventListener('change', show));
                show();
            })();
        </script>
    @elseif($tab === 'staff' && ! $failed)
        <div class="data-table-card p-0" style="border-radius:4px; border:1px solid #e2e8f0; background:#fff;">
            <div class="saas-table-toolbar" style="padding:12px 20px; display:flex; justify-content:space-between; align-items:center; gap:10px;">
                <h6 class="mb-0 fw-bold" style="font-size:14px;">Users</h6>
                <button type="button" class="btn-table-action primary" data-bs-toggle="modal" data-bs-target="#staffModal" data-action="{{ route('admin.pms.control.staff.store', $hotel) }}"><i class="fa-solid fa-user-plus"></i> Add user</button>
            </div>
            <div class="table-responsive pb-table-scroll">
                <table class="table table-stockifly tba-one mb-0 align-middle" data-local>
                    <thead><tr><th>Name</th><th>E-mail</th><th>Phone</th><th>Role</th><th>Status</th><th>Last Used</th><th style="text-align:right;">Actions</th></tr></thead>
                    <tbody>
                    @foreach($staff as $person)
                        <tr>
                            <td>{{ $person['name'] }}</td><td>{{ $person['email'] }}</td><td>{{ $person['phone'] ?: '—' }}</td>
                            <td>{{ $roles[$person['role']]['name'] ?? $person['role'] }}</td>
                            <td><span class="badge-status {{ $person['is_active'] ? 'confirmed' : 'cancelled' }}">{{ $person['is_active'] ? 'Working' : 'Banned' }}</span></td>
                            <td>{{ $person['last_seen_at'] ? \Illuminate\Support\Carbon::parse($person['last_seen_at'])->diffForHumans() : 'Not yet' }}</td>
                            <td style="text-align:right; white-space:nowrap;">
                                <button type="button" class="btn-table-action primary" data-bs-toggle="modal" data-bs-target="#staffModal" data-action="{{ route('admin.pms.control.staff.update', [$hotel, $person['id']]) }}" data-name="{{ $person['name'] }}" data-email="{{ $person['email'] }}" data-phone="{{ $person['phone'] }}" data-role="{{ $person['role'] }}"><i class="fa-solid fa-pen"></i> Edit &amp; password</button>
                                @if($person['is_active'])<form action="{{ route('admin.pms.control.staff.link', [$hotel, $person['id']]) }}" method="POST" class="d-inline m-0">@csrf<button class="btn-table-action"><i class="fa-solid fa-key"></i> Password link</button></form>@endif
                                <form action="{{ route('admin.pms.control.staff.update', [$hotel, $person['id']]) }}" method="POST" class="d-inline m-0" @if($person['is_active']) onsubmit="return confirm('This person is signed out and cannot sign in. Ban?');" @endif>@csrf @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $person['is_active'] ? 0 : 1 }}"><button class="btn-table-action {{ $person['is_active'] ? 'danger' : 'success' }}"><i class="fa-solid {{ $person['is_active'] ? 'fa-ban' : 'fa-play' }}"></i> {{ $person['is_active'] ? 'Ban user' : 'Remove ban' }}</button></form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="modal fade" id="staffModal" tabindex="-1" aria-labelledby="staffModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content form-card p-0" style="border-radius:4px;" method="POST" action="#" autocomplete="off">
                    @csrf<input type="hidden" name="_method" value="POST">
                    <div class="modal-header" style="padding:14px 20px;"><h6 class="modal-title fw-bold" id="staffModalTitle">Add user</h6><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body row g-3" style="padding:8px 20px 20px;">
                        <div class="col-md-6"><label class="form-label" for="staffName">Name *</label><input id="staffName" name="name" required maxlength="100" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label" for="staffPhone">Phone</label><input id="staffPhone" name="phone" maxlength="30" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label" for="staffEmail">E-mail (used to sign in) *</label><input id="staffEmail" type="email" name="email" required maxlength="255" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label" for="staffRole">Role *</label><select id="staffRole" name="role" required class="form-select">@foreach($roles as $key => $item)<option value="{{ $key }}">{{ $item['name'] }}</option>@endforeach</select></div>
                        <div class="col-12"><label class="form-label" for="staffPassword">New password <span id="staffPasswordHint"></span></label>
                            <div class="d-flex gap-2"><input id="staffPassword" name="password" minlength="8" maxlength="100" autocomplete="new-password" spellcheck="false" class="form-control"><button type="button" id="staffMake" class="btn-table-action" style="white-space:nowrap;">Make one</button></div></div>
                    </div>
                    <div class="modal-footer" style="padding:12px 20px;"><button type="submit" class="btn-add-primary" style="font-size:13px; height:36px; padding:0 18px; border-radius:4px;">Save</button></div>
                </form>
            </div>
        </div>
        <script>
            (() => {
                const box = document.getElementById('staffModal'), at = (id) => document.getElementById('staff' + id);
                box.addEventListener('show.bs.modal', (event) => {
                    const d = event.relatedTarget.dataset, edit = 'email' in d;
                    box.querySelector('form').action = d.action;
                    box.querySelector('[name=_method]').value = edit ? 'PATCH' : 'POST';
                    box.querySelector('.modal-title').textContent = edit ? 'Edit: ' + d.name : 'Add user';
                    at('Name').value = d.name || ''; at('Email').value = d.email || ''; at('Phone').value = d.phone || ''; at('Role').value = d.role || 'RECEPTIONIST';
                    at('Role').dispatchEvent(new Event('change', { bubbles: true }));
                    at('Password').value = ''; at('Password').required = !edit;
                    at('PasswordHint').textContent = edit ? '(leave empty to keep the old one)' : '*';
                });
                at('Make').addEventListener('click', () => {
                    const pick = (set, n) => [...crypto.getRandomValues(new Uint32Array(n))].map((x) => set[x % set.length]).join('');
                    // Letters of both sizes and numbers, every time: the PMS asks for all of them.
                    at('Password').value = [pick('ABCDEFGHJKLMNPQRSTUVWXYZ', 4), pick('abcdefghijkmnpqrstuvwxyz', 4), pick('23456789', 4)].join('-');
                });
            })();
        </script>
    @endif
</div>
@include('admin.pms._support')
@endsection
