@extends('layouts.admin')
@section('title', 'Vendor Tenants | PRIME BOOKING Admin')

@section('content')
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">Vendor Tenants</h1>
        <button type="button" class="btn-add-primary" data-bs-toggle="modal" data-bs-target="#vendorModal" data-action="{{ route('admin.tenants.store') }}" style="font-size:13px; height:36px; padding:0 16px; border-radius:4px; display:inline-flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-plus"></i> <span>Add vendor</span>
        </button>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a>
        <span class="sep">-</span><span>Users &amp; Vendors</span>
        <span class="sep">-</span><strong style="color:#333;">Vendor Tenants</strong>
    </div>
</div>

<div class="page-content-area">
    @include('admin.pms._messages', ['configured' => true])

    <div class="row g-3 mb-4">
        @foreach([
            ['VENDORS', $stats['total'], '#7367f0'],
            ['WORKING', $stats['working'], '#28c76f'],
            ['BANNED OR SUSPENDED', $stats['banned'], '#ea5455'],
            ['NO LOGIN YET', $stats['no_login'], '#ff9f43'],
        ] as [$label, $value, $color])
            <div class="col-6 col-md-3">
                <div class="kpi-card" style="padding:16px 20px;">
                    <p class="kpi-label mb-1" style="color:{{ $color }}; font-size:10.5px; font-weight:700;">{{ $label }}</p>
                    <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ number_format($value) }}</p>
                    <div class="kpi-accent-bar" style="background:{{ $color }};"></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="data-table-card p-0" style="border-radius:4px; border:1px solid #e2e8f0; background:#ffffff;">
        <form method="GET" class="saas-table-toolbar" style="padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <h6 class="mb-0 fw-bold text-dark" style="font-size:14px;"><i class="fa-solid fa-users-gear me-2 text-primary"></i> Vendors ({{ number_format($tenants->total()) }})</h6>
            <div class="d-flex gap-2 flex-wrap">
                <select name="status" class="form-select form-select-sm" aria-label="Vendor status" onchange="this.form.submit()" style="width:150px; font-size:12.5px; border-radius:4px; height:34px;">
                    <option value="">All</option>
                    @foreach(['working' => 'Working', 'banned' => 'Banned or suspended', 'no-login' => 'No login yet', 'deleted' => 'Deleted'] as $value => $label)
                        <option value="{{ $value }}" @selected($state === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <input type="search" name="search" value="{{ is_string(request('search')) ? request('search') : '' }}" class="form-control form-control-sm" aria-label="Search vendors" placeholder="Name, owner, e-mail, phone" style="width:240px; font-size:12.5px; border-radius:4px; height:34px; padding:0 12px;">
            </div>
        </form>

        <div class="table-responsive pb-table-scroll">
            <table class="table table-stockifly tba-one mb-0 align-middle" id="tenantsTable">
                <thead>
                    <tr><th>Vendor</th><th>Status</th><th>Owner</th><th>E-mail</th><th>Phone</th><th>Plan</th><th>Commission</th><th>Hotels</th><th>Rooms</th><th>Menus</th><th>Last Login</th><th style="text-align:right;">Actions</th></tr>
                </thead>
                <tbody>
                @forelse($tenants as $tenant)
                    @php [$label, $badge] = $tenant->state(); $off = count($tenant->menus_off ?? []); @endphp
                    <tr>
                        <td>{{ $tenant->name }}</td>
                        <td><span class="badge-status {{ $badge }}">{{ $label }}</span></td>
                        <td>{{ $tenant->owner_name ?: '—' }}</td>
                        <td>{{ $tenant->email }}</td>
                        <td>{{ $tenant->phone ?: '—' }}</td>
                        <td>{{ $tenant->saas_plan }}</td>
                        {{-- What their bookings are really charged: the hotels' own rate, or the platform's. --}}
                        <td title="{{ $tenant->properties_avg_commission_rate === null ? 'The rate of the platform' : 'Average of their hotels' }}">{{ round((float) ($tenant->properties_avg_commission_rate ?? $defaultRate), 1) }}%</td>
                        <td>{{ number_format($tenant->properties_count) }}</td>
                        <td>{{ number_format($tenant->rooms_count) }}</td>
                        <td>{{ $off ? $off . ' off' : 'All on' }}</td>
                        <td>{{ $tenant->user?->last_login_at ? \Illuminate\Support\Carbon::parse($tenant->user->last_login_at)->diffForHumans(short: true) : 'Not yet' }}</td>
                        <td style="text-align:right; white-space:nowrap;">@include('admin.tenants._actions')</td>
                    </tr>
                @empty
                    <tr><td colspan="12" class="text-center py-5" style="font-size:13px; color:#64748b;">{{ $state !== '' || request('search') ? 'No vendor matches this search.' : 'No vendor yet.' }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-table-footer :items="$tenants" :perPage="15" />
    </div>
</div>

<div class="modal fade" id="vendorModal" tabindex="-1" aria-labelledby="vendorModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content form-card p-0" style="border-radius:4px;" method="POST" action="#" autocomplete="off">
            @csrf<input type="hidden" name="_method" value="POST">
            <div class="modal-header" style="padding:14px 20px;"><h6 class="modal-title fw-bold" id="vendorModalTitle">Add vendor</h6><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body row g-3" style="padding:8px 20px 20px;">
                <div class="col-md-6"><label class="form-label" for="vName">Business name *</label><input id="vName" name="name" required maxlength="100" class="form-control"></div>
                <div class="col-md-6"><label class="form-label" for="vOwner">Owner name</label><input id="vOwner" name="owner_name" maxlength="100" class="form-control"></div>
                <div class="col-md-6"><label class="form-label" for="vEmail">E-mail (used to sign in) *</label><input id="vEmail" type="email" name="email" required maxlength="255" class="form-control"></div>
                <div class="col-md-6"><label class="form-label" for="vPhone">Phone</label><input id="vPhone" name="phone" maxlength="20" class="form-control"></div>
                <div class="col-md-6"><label class="form-label" for="vPlan">Plan *</label><select id="vPlan" name="saas_plan" required class="form-select">@foreach(\App\Http\Controllers\Admin\TenantManagementController::PLANS as $plan)<option>{{ $plan }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label" for="vRate">Commission % *</label><input id="vRate" type="number" step="0.1" min="0" max="100" name="commission_rate" required class="form-control"></div>
                <div class="col-12" data-edit><label class="d-flex align-items-center gap-2" style="font-size:13px;"><input type="checkbox" name="apply_all" value="1"> Charge this % on all hotels of this vendor from the next booking</label></div>
                <div class="col-12" data-add><label class="form-label" for="vPassword">Password (empty = no login yet)</label>
                    <div class="d-flex gap-2"><input id="vPassword" name="password" maxlength="100" autocomplete="new-password" spellcheck="false" class="form-control"><button type="button" data-make="vPassword" class="btn-table-action" style="white-space:nowrap;">Make one</button></div></div>
                <div class="col-12"><label class="form-label" for="vNotes">Notes (only staff see this)</label><textarea id="vNotes" name="notes" rows="2" maxlength="5000" class="form-control"></textarea></div>
            </div>
            <div class="modal-footer" style="padding:12px 20px;"><button type="submit" class="btn-add-primary" style="font-size:13px; height:36px; padding:0 18px; border-radius:4px;">Save</button></div>
        </form>
    </div>
</div>
<div class="modal fade" id="passwordModal" tabindex="-1" aria-labelledby="passwordModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content form-card p-0" style="border-radius:4px;" method="POST" action="#" autocomplete="off">
            @csrf @method('PUT')
            <div class="modal-header" style="padding:14px 20px;"><h6 class="modal-title fw-bold" id="passwordModalTitle">New password</h6><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body" style="padding:8px 20px 20px;">
                <p style="font-size:13px; color:#64748b;">Signs in with <strong id="passwordEmail"></strong>. Copy the password before you save: it is not shown again.</p>
                <label class="form-label" for="pNew">Password *</label>
                <div class="d-flex gap-2"><input id="pNew" name="password" required maxlength="100" autocomplete="new-password" spellcheck="false" class="form-control"><button type="button" data-make="pNew" class="btn-table-action" style="white-space:nowrap;">Make one</button></div>
            </div>
            <div class="modal-footer" style="padding:12px 20px;"><button type="submit" class="btn-add-primary" style="font-size:13px; height:36px; padding:0 18px; border-radius:4px;">Save</button></div>
        </form>
    </div>
</div>
<script>
    (() => {
        const box = document.getElementById('vendorModal'), pass = document.getElementById('passwordModal');
        box.addEventListener('show.bs.modal', (event) => {
            const d = event.relatedTarget.dataset, edit = 'values' in d, form = box.querySelector('form');
            const v = edit ? JSON.parse(d.values) : { saas_plan: 'Starter', commission_rate: @json($defaultRate) };
            form.action = d.action;
            form.elements._method.value = edit ? 'PUT' : 'POST';
            box.querySelector('.modal-title').textContent = edit ? 'Edit: ' + v.name : 'Add vendor';
            ['name', 'owner_name', 'email', 'phone', 'commission_rate', 'notes'].forEach((k) => { form.elements[k].value = v[k] ?? ''; });
            const plan = form.elements.saas_plan;
            if (![...plan.options].some((o) => o.value === v.saas_plan)) plan.add(new Option(v.saas_plan, v.saas_plan));
            plan.value = v.saas_plan;
            plan.dispatchEvent(new Event('change', { bubbles: true }));
            form.elements.apply_all.checked = false;
            form.elements.password.value = '';
            box.querySelectorAll('[data-edit]').forEach((el) => { el.hidden = !edit; });
            box.querySelectorAll('[data-add]').forEach((el) => { el.hidden = edit; });
        });
        pass.addEventListener('show.bs.modal', (event) => {
            const d = event.relatedTarget.dataset;
            pass.querySelector('form').action = d.action;
            pass.querySelector('.modal-title').textContent = d.title;
            document.getElementById('passwordEmail').textContent = d.email;
            document.getElementById('pNew').value = '';
        });
        document.querySelectorAll('[data-make]').forEach((b) => b.addEventListener('click', () => {
            const pick = (set, n) => [...crypto.getRandomValues(new Uint32Array(n))].map((x) => set[x % set.length]).join('');
            document.getElementById(b.dataset.make).value = [pick('ABCDEFGHJKLMNPQRSTUVWXYZ', 4), pick('abcdefghijkmnpqrstuvwxyz', 4), pick('23456789', 4)].join('-');
        }));
    })();
</script>
@endsection
