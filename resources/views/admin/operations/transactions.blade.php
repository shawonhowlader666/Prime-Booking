@extends('layouts.admin')
@section('title', 'Payment Transactions — PRIME BOOKING Admin')

@section('content')

<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">Payment Transactions</h1>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn-export-csv" onclick="exportTableCSV('transactionsTable', 'payment-transactions')" title="Export CSV"><i class="fa-solid fa-file-csv"></i> CSV</button>
            <button type="button" class="btn-tbl-print" onclick="printTable('transactionsTable')" title="Print Table"><i class="fa-solid fa-print"></i> Print</button>
        </div>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><span>Accounts &amp; Finance</span>
        <span class="sep">-</span><strong style="color:#333;">Payment Transactions</strong>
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
                        <p class="kpi-label mb-1" style="color:#28c76f; font-size:10.5px; font-weight:700;">VERIFIED COLLECTED</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">৳ {{ number_format($stats['verified_amount'], 2) }}</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#28c76f; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-coins"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#28c76f;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#1890ff; font-size:10.5px; font-weight:700;">VERIFIED PAYMENTS</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ number_format($stats['verified']) }}</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#1890ff; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#1890ff;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#ea5455; font-size:10.5px; font-weight:700;">FAILED / CANCELLED</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ number_format($stats['failed']) }}</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#ea5455; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#ea5455;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#ff9f43; font-size:10.5px; font-weight:700;">STARTED, NOT FINISHED</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ number_format($stats['initiated']) }}</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:#ff9f43; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#ff9f43;"></div>
            </div>
        </div>
    </div>

    <div class="page-filters-bar mb-3">
        <form method="GET" action="{{ route('admin.transactions.index') }}">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;">Status</label>
                    <select name="status" class="form-select form-select-sm" style="height:32px; font-size:12px;" onchange="this.form.submit()">
                        @foreach(['all' => 'All', 'verified' => 'Verified', 'initiated' => 'Initiated', 'failed' => 'Failed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'] as $value => $label)
                            <option value="{{ $value }}" {{ request('status', 'all') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;">Gateway</label>
                    <select name="gateway" class="form-select form-select-sm" style="height:32px; font-size:12px;" onchange="this.form.submit()">
                        <option value="all">All</option>
                        @foreach($gateways as $gateway)
                            <option value="{{ $gateway }}" {{ request('gateway') === $gateway ? 'selected' : '' }}>{{ strtoupper($gateway) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;">From</label>
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm" style="height:32px; font-size:12px;">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;">To</label>
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm" style="height:32px; font-size:12px;">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Transaction id, booking reference or guest" style="height:32px; font-size:12px;">
                </div>
                <div class="col-12 col-md-1 d-flex gap-1 justify-content-end">
                    <button type="submit" class="btn-add-primary flex-grow-1" style="height:32px; font-size:12px; justify-content:center;" title="Apply Filter"><i class="fa-solid fa-filter"></i></button>
                    <a href="{{ route('admin.transactions.index') }}" class="btn-tbl-copy" style="height:32px; font-size:12px; display:inline-flex; align-items:center; justify-content:center; padding:0 10px;" title="Reset Filters"><i class="fa-solid fa-rotate-left"></i></a>
                </div>
            </div>
        </form>
    </div>

    <div class="data-table-card p-0">
        <div class="table-responsive">
            <table class="table table-stockifly mb-0" id="transactionsTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th data-split="Booking|Guest">Booking</th>
                        <th>Gateway</th>
                        <th>Transaction ID</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Verified</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($transactions as $t)
                    <tr>
                        <td style="font-size:11.5px; color:#595959;">{{ $t->created_at?->timezone(site_tz())->format('M d, Y, h:i A') }}</td>
                        <td>
                            @if($t->booking)
                                <a href="{{ route('admin.bookings.show', $t->booking->id) }}" style="font-weight:700; font-size:12.5px;">#{{ $t->booking->booking_reference }}</a>
                                <span style="font-size:11px; color:#64748b; display:block;">{{ $t->booking->guest_name }}</span>
                            @else
                                <span style="font-size:12px; color:#8c8c8c;">—</span>
                            @endif
                        </td>
                        <td style="font-size:12px; font-weight:700;">{{ strtoupper((string) $t->gateway_code) }}</td>
                        <td style="font-size:12px; font-family:monospace;">{{ $t->txn_id ?: '—' }}</td>
                        <td style="font-size:12.5px; font-weight:700;">{{ $t->currency }} {{ number_format((float) $t->amount, 2) }}</td>
                        <td>
                            @php $tone = ['verified' => 'success', 'initiated' => 'warning', 'failed' => 'danger', 'cancelled' => 'danger', 'refunded' => 'info'][$t->status] ?? 'secondary'; @endphp
                            <span class="badge bg-light text-{{ $tone }} border" style="font-weight:700; font-size:11px;">{{ ucfirst((string) $t->status) }}</span>
                        </td>
                        <td style="font-size:11.5px; color:#8c8c8c;">{{ $t->verified_at ? \Illuminate\Support\Carbon::parse($t->verified_at)->format('M d, Y, h:i A') : '—' }}</td>
                        <td style="font-size:11.5px; color:#8c8c8c;">{{ $t->ip_address ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5" style="background:#ffffff;">
                            <h6 style="font-weight:700; color:#1e293b; margin-bottom:4px; font-size:14px;">No Payment Transactions</h6>
                            <p style="font-size:12px; color:#64748b; margin:0;">No gateway payment attempt matches this filter.</p>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-table-footer :items="$transactions" :perPage="25" />
    </div>

</div>
@endsection
