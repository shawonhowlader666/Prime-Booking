@extends('layouts.admin')
@section('title', 'Guest Price Alerts — PRIME BOOKING Admin')

@section('content')

<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">Guest Price Alerts</h1>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn-export-csv" onclick="exportTableCSV('priceAlertsTable', 'price-alerts')" title="Export CSV"><i class="fa-solid fa-file-csv"></i> CSV</button>
            <button type="button" class="btn-tbl-print" onclick="printTable('priceAlertsTable')" title="Print Table"><i class="fa-solid fa-print"></i> Print</button>
        </div>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><span>Marketing</span>
        <span class="sep">-</span><strong style="color:#333;">Guest Price Alerts</strong>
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
                        <p class="kpi-label mb-1" style="color:#1890ff; font-size:10.5px; font-weight:700;">TOTAL ALERTS</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ number_format($stats['total']) }}</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#1890ff; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#1890ff;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#28c76f; font-size:10.5px; font-weight:700;">WATCHING NOW</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ number_format($stats['active']) }} Active</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#28c76f; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-eye"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#28c76f;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#ff9f43; font-size:10.5px; font-weight:700;">GUESTS NOTIFIED</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ number_format($stats['notified']) }}</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#ff9f43; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-paper-plane"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#ff9f43;"></div>
            </div>
        </div>
    </div>

    <div class="page-filters-bar mb-3">
        <form method="GET" action="{{ route('admin.price-alerts.index') }}">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;">Status</label>
                    <select name="status" class="form-select form-select-sm" style="height:32px; font-size:12px;" onchange="this.form.submit()">
                        @foreach(['all' => 'All', 'active' => 'Active', 'notified' => 'Notified', 'cancelled' => 'Cancelled'] as $value => $label)
                            <option value="{{ $value }}" {{ request('status', 'all') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Guest e-mail or property name" style="height:32px; font-size:12px;">
                </div>
                <div class="col-12 col-md-1 d-flex gap-1">
                    <button type="submit" class="btn-add-primary flex-grow-1" style="height:32px; font-size:12px; justify-content:center;" title="Apply Filter"><i class="fa-solid fa-filter"></i></button>
                </div>
            </div>
        </form>
    </div>

    <div class="data-table-card p-0">
        <div class="table-responsive">
            <table class="table table-stockifly mb-0" id="priceAlertsTable">
                <thead>
                    <tr>
                        <th data-split="Guest|E-mail">Guest</th>
                        <th>Property</th>
                        <th>Price When Set</th>
                        <th>Target Price</th>
                        <th>Status</th>
                        <th>Last Notified</th>
                        <th>Created</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($alerts as $a)
                    <tr>
                        <td>
                            <strong style="font-size:12.5px; color:#1e293b; display:block;">{{ $a->email }}</strong>
                            <span style="font-size:11px; color:#64748b;">{{ $a->user?->name ?? 'Guest (not signed in)' }}</span>
                        </td>
                        <td style="font-size:12.5px;">{{ $a->property?->name ?? 'Removed property' }} <span style="font-size:11px; color:#64748b; display:block;">{{ $a->property?->city }}</span></td>
                        <td style="font-size:12.5px;">৳ {{ number_format((float) $a->current_price_at_alert) }}</td>
                        <td style="font-size:12.5px; font-weight:700;">{{ $a->target_price ? '৳ ' . number_format((float) $a->target_price) : 'Any drop' }}</td>
                        <td><span class="badge bg-light text-{{ $a->status === 'active' ? 'success' : 'secondary' }} border" style="font-weight:700; font-size:11px;">{{ ucfirst((string) $a->status) }}</span></td>
                        <td style="font-size:11.5px; color:#8c8c8c;">{{ $a->last_notified_at ? \Illuminate\Support\Carbon::parse($a->last_notified_at)->format('M d, Y') : 'Never' }}</td>
                        <td style="font-size:11.5px; color:#8c8c8c;">{{ $a->created_at?->timezone(site_tz())->format('M d, Y') }}</td>
                        <td style="text-align:right;">
                            <form action="{{ route('admin.price-alerts.destroy', $a->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Remove this price alert?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-light border btn-sm text-danger" title="Remove"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5" style="background:#ffffff;">
                            <h6 style="font-weight:700; color:#1e293b; margin-bottom:4px; font-size:14px;">No Price Alerts</h6>
                            <p style="font-size:12px; color:#64748b; margin:0;">No guest has asked to be told about a price drop yet.</p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-table-footer :items="$alerts" :perPage="25" />
    </div>

</div>
@endsection
