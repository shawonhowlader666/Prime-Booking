@extends('layouts.admin')
@section('title', 'Hotel PMS Overview | PRIME BOOKING Admin')

@section('content')
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">Hotel PMS Overview</h1>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <form action="{{ route('admin.pms.refresh') }}" method="POST" class="m-0">@csrf
                <button type="submit" class="btn-tbl-copy" @disabled(! $configured)><i class="fa-solid fa-rotate"></i> Read live status</button>
            </form>
            <a href="{{ route('admin.pms.create') }}" class="btn-add-primary" style="font-size:13px; height:36px; padding:0 16px; border-radius:4px; display:inline-flex; align-items:center; gap:8px; text-decoration:none;"><i class="fa-solid fa-plus"></i> <span>Open new account</span></a>
        </div>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a>
        <span class="sep">-</span><strong style="color:#333;">Hotel PMS</strong>
    </div>
</div>

<div class="page-content-area">
    @include('admin.pms._messages')

    <div class="row g-3 mb-3">
        @foreach([
            ['HOTELS WORKING', number_format($totals['working']) . ' of ' . number_format($totals['open']), '#28c76f', route('admin.pms.index', ['state' => 'open'])],
            ['LOCKED OR SUSPENDED', number_format($totals['locked']), '#ea5455', route('admin.pms.index', ['state' => 'locked'])],
            ['MONTHLY FEES EXPECTED', '৳' . number_format($totals['monthly']), '#7367f0', route('admin.pms.index')],
            ['RECEIVED THIS MONTH', '৳' . number_format($totals['received']), '#28c76f', route('admin.pms.payments')],
            ['USERS IN HOTELS', number_format($totals['users']), '#00a5bb', null],
            ['BOOKINGS THIS MONTH', number_format($totals['bookings']), '#00a5bb', null],
            ['DATA KEPT', number_format($totals['records']) . ' records', '#ff9f43', null],
            ['PHOTOS', \App\Models\PmsHotel::fileSize($totals['photos']), '#ff9f43', null],
        ] as [$label, $value, $color, $link])
            <div class="col-6 col-lg-3">
                <{{ $link ? 'a' : 'div' }} @if($link) href="{{ $link }}" @endif class="kpi-card h-100" style="padding:16px 20px; display:block; text-decoration:none;">
                    <p class="kpi-label mb-1" style="color:{{ $color }}; font-size:10.5px; font-weight:700;">{{ $label }}</p>
                    <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0; overflow-wrap:anywhere;">{{ $value }}</p>
                    <div class="kpi-accent-bar" style="background:{{ $color }};"></div>
                </{{ $link ? 'a' : 'div' }}>
            </div>
        @endforeach
    </div>
    <p style="font-size:12px; color:#64748b;">Users, bookings, data and photos are read from the PMS every hour.{{ $readAt ? ' Oldest reading: ' . $readAt->diffForHumans() . '.' : '' }}</p>

    <div class="data-table-card p-0 mb-3" style="border-radius:4px; border:1px solid #e2e8f0; background:#fff;">
        <div style="padding:14px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; gap:10px;"><h6 class="mb-0 fw-bold" style="font-size:14px;"><i class="fa-solid fa-hourglass-half text-warning me-1"></i> Ending in 7 days or locked</h6></div>
        <div class="table-responsive pb-table-scroll"><table class="table table-stockifly mb-0 align-middle">
            <thead><tr><th>Hotel</th><th>Owner</th><th>Package</th><th>Time left</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
            @forelse($attention as $hotel)
                <tr>
                    <td><a href="{{ route('admin.pms.show', $hotel) }}" style="font-weight:700; color:#0f172a; text-decoration:none;">{{ $hotel->name }}</a></td>
                    <td>{{ $hotel->owner_name }}<span style="font-size:11.5px; color:#64748b; display:block;">{{ $hotel->owner_phone ?: '—' }}</span></td>
                    <td>{{ $hotel->plan }}<span style="font-size:11.5px; color:#64748b; display:block;">৳{{ number_format((float) $hotel->monthly_fee) }}/month</span></td>
                    <td>@include('admin.pms._days')</td>
                    <td>@include('admin.pms._status')</td>
                    <td style="text-align:right; white-space:nowrap;">@include('admin.pms._extend_button') <a href="{{ route('admin.pms.show', $hotel) }}" class="btn-table-action primary"><i class="fa-solid fa-sliders"></i> Manage</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center py-4" style="font-size:13px; color:#64748b;">No hotel ends in the next 7 days and none is locked.</td></tr>
            @endforelse
            </tbody></table></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6"><div class="data-table-card p-0 h-100" style="border-radius:4px; border:1px solid #e2e8f0; background:#fff;">
            <div style="padding:14px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; gap:10px;"><h6 class="mb-0 fw-bold" style="font-size:14px;"><i class="fa-solid fa-layer-group text-primary me-1"></i> Packages in use</h6></div>
            <div class="table-responsive pb-table-scroll"><table class="table table-stockifly mb-0 align-middle">
                <thead><tr><th>Package</th><th>Hotels</th><th>Fees a month</th></tr></thead>
                <tbody>@forelse($plans as $plan => $row)<tr><td>{{ $plan }}</td><td>{{ $row['hotels'] }}</td><td>৳{{ number_format($row['fee']) }}</td></tr>@empty <tr><td colspan="3" class="text-center py-4" style="font-size:13px; color:#64748b;">No hotel has a PMS account yet.</td></tr> @endforelse</tbody></table></div>
        </div></div>
        <div class="col-lg-6"><div class="data-table-card p-0 h-100" style="border-radius:4px; border:1px solid #e2e8f0; background:#fff;">
            <div style="padding:14px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; gap:10px;"><h6 class="mb-0 fw-bold" style="font-size:14px;"><i class="fa-solid fa-moon text-secondary me-1"></i> Not used for 7 days</h6></div>
            <div class="table-responsive pb-table-scroll"><table class="table table-stockifly mb-0 align-middle">
                <thead><tr><th>Hotel</th><th>Owner</th><th>Last used</th></tr></thead>
                <tbody>@forelse($quiet as $hotel)<tr><td><a href="{{ route('admin.pms.show', $hotel) }}">{{ $hotel->name }}</a></td><td>{{ $hotel->owner_phone ?: $hotel->owner_email }}</td><td>{{ $hotel->usage('last_seen_at') ? \Illuminate\Support\Carbon::parse($hotel->usage('last_seen_at'))->diffForHumans() : 'Never' }}</td></tr>@empty <tr><td colspan="3" class="text-center py-4" style="font-size:13px; color:#64748b;">Every working hotel used the PMS in the last 7 days.</td></tr> @endforelse</tbody></table></div>
        </div></div>
        <div class="col-12"><div class="data-table-card p-0" style="border-radius:4px; border:1px solid #e2e8f0; background:#fff;">
            <div style="padding:14px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; gap:10px;"><h6 class="mb-0 fw-bold" style="font-size:14px;"><i class="fa-solid fa-money-bill text-success me-1"></i> Latest payments</h6><a href="{{ route('admin.pms.payments') }}" style="font-size:12.5px;">All payments</a></div>
            <div class="table-responsive pb-table-scroll"><table class="table table-stockifly mb-0 align-middle">
                <thead><tr><th>Date</th><th>Hotel</th><th>Amount</th><th>Method</th><th>Paid until</th><th>Recorded by</th></tr></thead>
                <tbody>@forelse($payments as $payment) @include('admin.pms._payment_row', ['reference' => false]) @empty <tr><td colspan="6" class="text-center py-4" style="font-size:13px; color:#64748b;">No payment recorded yet.</td></tr> @endforelse</tbody></table></div>
        </div></div>
    </div>
</div>
@include('admin.pms._add_time')
@include('admin.pms._extend')
@endsection
