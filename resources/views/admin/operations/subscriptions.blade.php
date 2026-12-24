@extends('layouts.admin')
@section('title', 'Partner Plan Requests — PRIME BOOKING Admin')

@section('content')

<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">Partner Plan Requests</h1>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn-export-csv" onclick="exportTableCSV('subscriptionsTable', 'partner-plans')" title="Export CSV"><i class="fa-solid fa-file-csv"></i> CSV</button>
            <button type="button" class="btn-tbl-print" onclick="printTable('subscriptionsTable')" title="Print Table"><i class="fa-solid fa-print"></i> Print</button>
        </div>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><span>Users &amp; Vendors</span>
        <span class="sep">-</span><strong style="color:#333;">Partner Plan Requests</strong>
    </div>
</div>

<div class="page-content-area">

    @if(session('success'))
        <div class="admin-alert success mb-3">
            <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#ff9f43; font-size:10.5px; font-weight:700;">AWAITING ACTIVATION</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ $stats['pending'] }} Pending</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#ff9f43; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#ff9f43;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#28c76f; font-size:10.5px; font-weight:700;">ACTIVE PLANS</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ $stats['active'] }} Active</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#28c76f; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#28c76f;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#8c8c8c; font-size:10.5px; font-weight:700;">CLOSED</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ $stats['cancelled'] }} Cancelled</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#8c8c8c; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-ban"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#8c8c8c;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#1890ff; font-size:10.5px; font-weight:700;">ACTIVE PLAN FEES</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">৳ {{ number_format($stats['revenue']) }}</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#1890ff; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#1890ff;"></div>
            </div>
        </div>
    </div>

    <div class="page-filters-bar mb-3">
        <form method="GET" action="{{ route('admin.subscriptions.index') }}">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;">Status</label>
                    <select name="status" class="form-select form-select-sm" style="height:32px; font-size:12px;" onchange="this.form.submit()">
                        @foreach(['all' => 'All', 'pending' => 'Pending', 'active' => 'Active', 'cancelled' => 'Cancelled', 'expired' => 'Expired'] as $value => $label)
                            <option value="{{ $value }}" {{ request('status', 'all') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>
    </div>

    <div class="data-table-card p-0">
        <div class="table-responsive">
            <table class="table table-stockifly mb-0" id="subscriptionsTable">
                <thead>
                    <tr>
                        <th data-split="Partner|E-mail|Phone">Partner</th>
                        <th>Plan</th>
                        <th>Fee</th>
                        <th>Billing</th>
                        <th>Period</th>
                        <th>Status</th>
                        <th>Requested</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($subscriptions as $s)
                    <tr>
                        <td>
                            <strong style="font-size:13px; color:#1e293b; display:block;">{{ $s->vendor?->name ?? 'Deleted partner #' . $s->vendor_id }}</strong>
                            <span style="font-size:11px; color:#64748b;">{{ $s->vendor?->email }} @if($s->vendor?->phone)| {{ $s->vendor->phone }}@endif</span>
                        </td>
                        <td style="font-weight:700; font-size:12.5px;">{{ $s->plan_name }}</td>
                        <td style="font-size:12.5px;">৳ {{ number_format((float) $s->price) }}</td>
                        <td style="font-size:12px;">{{ ucfirst((string) $s->billing_cycle) }}</td>
                        <td style="font-size:12px; color:#595959;">{{ $s->starts_at?->format('d M Y') ?? '—' }} → {{ $s->ends_at?->format('d M Y') ?? '—' }}</td>
                        <td>
                            @php $tone = ['pending' => 'warning', 'active' => 'success'][$s->status] ?? 'secondary'; @endphp
                            <span class="badge bg-light text-{{ $tone }} border" style="font-weight:700; font-size:11px;">{{ ucfirst((string) $s->status) }}</span>
                        </td>
                        <td style="font-size:11.5px; color:#8c8c8c;">{{ $s->created_at?->timezone(site_tz())->format('M d, Y, h:i A') }}</td>
                        <td style="text-align:right; white-space:nowrap;">
                            @if($s->status === 'pending')
                                <form action="{{ route('admin.subscriptions.approve', $s->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Activate this plan? Do this only after the plan fee has been received.')">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm fw-bold" style="font-size:11.5px;"><i class="fa-solid fa-check me-1"></i> Activate</button>
                                </form>
                            @endif
                            @if(in_array($s->status, ['pending', 'active'], true))
                                <form action="{{ route('admin.subscriptions.reject', $s->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('{{ $s->status === 'pending' ? 'Decline this plan request?' : 'Cancel this active plan?' }}')">
                                    @csrf
                                    <button type="submit" class="btn btn-light border btn-sm fw-bold text-danger" style="font-size:11.5px;"><i class="fa-solid fa-xmark me-1"></i> {{ $s->status === 'pending' ? 'Decline' : 'Cancel' }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5" style="background:#ffffff;">
                            <h6 style="font-weight:700; color:#1e293b; margin-bottom:4px; font-size:14px;">No Plan Requests</h6>
                            <p style="font-size:12px; color:#64748b; margin:0;">No partner has requested a plan matching this filter.</p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-table-footer :items="$subscriptions" :perPage="20" />
    </div>

</div>
@endsection
