@extends('layouts.admin')

@section('title', 'Dashboard | PRIME BOOKING Admin')

@php
    $can   = fn (string $route, string $method = 'GET') => \App\Services\Auth\AdminAccess::canRoute(auth()->user(), $route, $method);
    $link  = fn (string $route, array $query = []) => $can($route) ? route($route, $query) : null;
    $taka  = fn ($n) => '৳' . number_format((float) $n);
    $periods = ['' => 'All time', 7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'];
    $todo  = array_filter([
        ['Bookings to confirm', $stats['pending_bookings'], 'admin.bookings.index', ['status' => 'pending'], 'fa-calendar-check', '#f59e0b'],
        ['Payouts to pay', $stats['pending_payouts'], 'admin.payouts.index', [], 'fa-money-bill-transfer', '#8b5cf6'],
        ['Listings to approve', $stats['pending_properties'], 'admin.properties.index', ['status' => 'pending'], 'fa-building', '#0284c7'],
        ['Inquiries to answer', $stats['open_inquiries'], 'admin.inquiries.index', [], 'fa-envelope', '#f43f5e'],
    ], fn ($t) => $can($t[2]));
    $tones = ['pending' => 'gold', 'cancelled' => 'red', 'refunded' => 'red', 'failed' => 'red', 'completed' => 'blue'];
@endphp

@section('content')
<div class="page-content-area tba" id="tbaPage" style="padding-top:12px;">
<div class="tbd-head">
    <div><h1>Welcome, {{ auth()->user()->name }} <span aria-hidden="true">👋</span></h1><p>Sales, bookings and listings at a glance, and what needs doing today</p></div>
    <div class="tba-acts">
        <div class="dropdown">
            <button class="tbd-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-regular fa-calendar"></i> {{ $periods[$stats['days'] ?? ''] }}</button>
            <ul class="dropdown-menu dropdown-menu-end">@foreach($periods as $days => $label)<li><a class="dropdown-item {{ (string) $stats['days'] === (string) $days ? 'active' : '' }}" href="{{ route('admin.dashboard', $days ? ['days' => $days] : []) }}">{{ $label }}</a></li>@endforeach</ul>
        </div>
        <a class="tbd-btn" href="{{ request()->fullUrl() }}" title="Refresh" aria-label="Refresh"><i class="fa-solid fa-rotate"></i></a>
        <button class="tbd-btn" type="button" title="Full screen" aria-label="Full screen" onclick="document.fullscreenElement ? document.exitFullscreen() : document.getElementById('tbaPage').requestFullscreen()"><i class="fa-solid fa-expand"></i></button>
    </div>
</div>

@if(session('success'))<div class="admin-alert success mb-3" id="adminWelcomeAlert" style="transition:opacity .5s ease, transform .5s ease;"><i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}</div>@endif

<div class="tbd-quick">
    <div class="tba-acts"><b>Quick actions</b>
        @if($can('admin.properties.create'))<a class="tbd-btn is-main" href="{{ route('admin.properties.create') }}"><i class="fa-solid fa-plus"></i> Add Property</a>@endif
        @foreach([['admin.bookings.index', 'Bookings', 'fa-calendar-check', '#059669'], ['admin.users.index', 'Users', 'fa-users', '#d97706'], ['admin.coupons.index', 'Coupons', 'fa-ticket', '#e11d48'], ['admin.reviews.index', 'Reviews', 'fa-star', '#7c3aed'], ['admin.content.hero', 'Hero Slider', 'fa-image', '#0284c7']] as [$route, $label, $icon, $colour])
            @if($can($route))<a class="tbd-btn" href="{{ route($route) }}"><i class="fa-solid {{ $icon }}" style="color:{{ $colour }};"></i> {{ $label }}</a>@endif
        @endforeach
    </div>
    <div class="tba-acts"><x-trips.admin.exports /></div>
</div>

<x-trips.admin.stats :cards="[
    ['Total Sales Volume', $taka($stats['total_revenue']), 'fa-chart-line', '#7367f0', ($stats['mom_growth'] >= 0 ? '+' : '') . $stats['mom_growth'] . '% vs last month', $link('admin.bookings.index')],
    ['Platform Commission', $taka($stats['commission']), 'fa-percent', '#28c76f', 'Rate ' . \App\Services\AccountingService::effectiveRateLabel((float) $stats['commission'], (float) $stats['total_revenue']) . ' · Vendors get ' . $taka($stats['vendor_payout']), $link('admin.accounts.index')],
    ['Total Bookings', number_format($stats['total_bookings']), 'fa-cart-shopping', '#00a3b8', $stats['pending_bookings'] . ' pending · Today ' . $stats['today_bookings'], $link('admin.bookings.index')],
    ['Today\'s Revenue', $taka($stats['today_revenue']), 'fa-bolt', '#ff9f43', $stats['today_bookings'] . ' bookings today', null],
]" />
<x-trips.admin.stats :cards="[
    ['Total Properties', number_format($stats['total_db_inventory']), 'fa-building', '#1890ff', number_format($stats['active_properties']) . ' live now', $link('admin.properties.index')],
    ['Rooms', number_format($stats['total_rooms']), 'fa-bed', '#fa8c16', 'All room categories', null],
    ['Cities & Regions', number_format($stats['covered_cities']), 'fa-location-dot', '#0d9488', 'With at least one listing', $link('admin.destinations.index')],
    ['Users', number_format($stats['active_users']), 'fa-users', '#e11d48', number_format($stats['total_vendors']) . ' hotel partners', $link('admin.users.index')],
]" />

@if($todo)
<div class="tbd-strip is-{{ count($todo) }}">
    @foreach($todo as [$label, $count, $route, $query, $icon, $colour])
        <a class="tba-w {{ $count ? 'is-due' : '' }}" style="--acc:{{ $colour }};" href="{{ route($route, $query) }}"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i><div><span>{{ $label }}</span><strong>{{ number_format($count) }}</strong><small>{{ $count ? 'Open the list' : 'Nothing waiting' }}</small></div></a>
    @endforeach
</div>
@endif

<div class="tbd-row">
    <div class="tba-card"><h3><i class="fa-solid fa-chart-line"></i> Monthly Revenue (last 7 months)<span class="tba-total ms-auto">{{ $taka($stats['monthly_revenue']) }} this month</span></h3><div class="tba-pad"><div id="revenueChart" style="min-height:260px;"></div></div></div>
    <div class="tba-card"><h3><i class="fa-solid fa-chart-pie"></i> Bookings by Status<span class="tba-total ms-auto">{{ number_format(array_sum($bookingStatusChart)) }} bookings</span></h3><div class="tba-pad">
        <div id="statusChart" style="min-height:220px;"></div>
        @php $statusColors = ['confirmed' => '#28c76f', 'pending' => '#ff9f43', 'cancelled' => '#ea5455', 'completed' => '#1890ff']; @endphp
        <div style="display:flex; flex-wrap:wrap; gap:8px 14px; justify-content:center; font-size:12px;">@foreach($bookingStatusChart as $status => $count)<span><i style="width:9px; height:9px; border-radius:50%; background:{{ $statusColors[$status] ?? '#8c8c8c' }}; display:inline-block; margin-right:5px;"></i>{{ ucfirst($status) }}: <strong>{{ $count }}</strong></span>@endforeach</div>
    </div></div>
</div>

<div class="tba-card"><h3><i class="fa-solid fa-calendar-check"></i> Latest Bookings @if($can('admin.bookings.index'))<a class="tba-more-link" href="{{ route('admin.bookings.index') }}">All bookings →</a>@endif</h3><div class="table-responsive">
    <table class="tba-table" id="salesTable" data-tba-list data-title="Latest Bookings" data-total="{{ $recentBookings->count() }}"><thead><tr><th data-k="ref">Reference</th><th data-k="booked">Booked On</th><th data-k="guest">Guest</th><th data-k="phone">Phone</th><th data-k="property">Property</th><th data-k="in">Check-in</th><th data-k="out">Check-out</th><th data-k="amount" data-num="money" data-sum>Amount</th><th data-k="gateway">Payment</th><th data-k="status">Status</th><th data-k="action">Action</th></tr></thead><tbody>
    @forelse($recentBookings as $b)
        <tr data-id="{{ $b->id }}">
            <td>@if($can('admin.bookings.show'))<a href="{{ route('admin.bookings.show', $b->id) }}">{{ $b->booking_reference }}</a>@else{{ $b->booking_reference }}@endif</td>
            <td data-sort="{{ $b->created_at->timestamp }}">{{ $b->created_at->timezone(site_tz())->format('d M Y, h:i A') }}</td>
            <td>{{ $b->guest_name ?? $b->user?->name ?? '—' }}</td><td>{{ $b->guest_phone ?: '—' }}</td>
            <td><span class="tba-clip" title="{{ $b->property?->name }}">{{ $b->property?->name ?? '—' }}</span></td>
            @foreach([$b->check_in, $b->check_out] as $day)<td data-sort="{{ $day ? \Carbon\Carbon::parse($day)->timestamp : '' }}">{{ $day ? \Carbon\Carbon::parse($day)->format('d M Y') : '—' }}</td>@endforeach
            <td>{{ $taka($b->total_price) }}</td><td>{{ ucwords(str_replace('_', ' ', $b->payment_method ?? 'Online')) }}</td>
            <td><span class="tba-tag {{ $tones[$b->status] ?? '' }}">{{ ucfirst($b->status) }}</span></td>
            <td><div class="tba-row-acts">@if($can('admin.bookings.show'))<a class="tba-act" href="{{ route('admin.bookings.show', $b->id) }}"><i class="fa-solid fa-eye"></i> View booking</a>@endif<a class="tba-act" href="{{ route('booking.voucher.download', $b->booking_reference) }}" target="_blank"><i class="fa-solid fa-file-pdf"></i> PDF voucher</a></div></td>
        </tr>
    @empty<tr><td colspan="11" class="text-center text-muted py-4">No bookings yet.</td></tr>@endforelse
    </tbody></table>
</div></div>

<div class="tba-card"><h3><i class="fa-solid fa-trophy"></i> Top Properties by Bookings @if($can('admin.properties.index'))<a class="tba-more-link" href="{{ route('admin.properties.index') }}">All properties →</a>@endif</h3><div class="table-responsive">
    <table class="tba-table" id="topProperties" data-title="Top Properties by Bookings"><thead><tr><th data-k="property">Property</th><th data-k="city">City</th><th data-k="price" data-num="money">Price / Night</th><th data-k="bookings" data-num="int">Bookings</th><th data-k="status">Status</th></tr></thead><tbody>
    @forelse($topProperties as $p)
        <tr><td><span class="tba-pic"><img src="{{ media_url($p->primary_image, asset('images/placeholder-hotel.svg')) }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder-hotel.svg') }}';" alt="">@if($can('admin.properties.edit'))<a href="{{ route('admin.properties.edit', $p->id) }}">{{ $p->name }}</a>@else{{ $p->name }}@endif</span></td>
            <td>{{ $p->city ?: '—' }}</td><td>{{ $taka($p->price_per_night) }}</td><td>{{ $p->bookings_count }}</td>
            <td><span class="tba-tag {{ in_array($p->status, \App\Models\Property::LIVE_STATUSES, true) ? '' : 'gold' }}">{{ ucfirst($p->status) }}</span></td></tr>
    @empty<tr><td colspan="5" class="text-center text-muted py-4">No property data yet.</td></tr>@endforelse
    </tbody></table>
</div></div>
</div>
@endsection

@section('scripts')
{{-- ApexCharts CDN --}}
<script src="https://cdn.jsdelivr.net/npm/apexcharts@8.9.2/dist/apexcharts.min.js" integrity="sha384-1v4xXtpMbDo/LD47RwodSf1Q3Pyq7Gll1/7BQKm6MHGkz3pwSlWH/FSI9EXI1KUq" crossorigin="anonymous"></script>
<script>
// ── Revenue Area Chart ──────────────────────────────────────────────────
const revenueMonths  = @json($revenueChart['months']);
const revenueValues  = @json($revenueChart['revenue']);

new ApexCharts(document.getElementById('revenueChart'), {
    series: [{ name: 'Revenue', data: revenueValues }],
    chart: { type: 'area', height: 260, toolbar: { show: false }, sparkline: { enabled: false } },
    colors: ['#1890ff'],
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02 } },
    stroke: { curve: 'smooth', width: 2.5 },
    xaxis: { categories: revenueMonths, labels: { style: { fontSize: '11px', colors: '#8c8c8c' } } },
    yaxis: { labels: { formatter: v => '৳' + (v >= 1000000 ? (v/1000000).toFixed(1)+'M' : (v/1000).toFixed(0)+'K'), style: { fontSize: '11px', colors: '#8c8c8c' } } },
    grid: { borderColor: '#f0f0f0', strokeDashArray: 3 },
    tooltip: { y: { formatter: v => '৳' + new Intl.NumberFormat('en-BD').format(v) } },
    markers: { size: 4, colors: ['#1890ff'], strokeColors: '#fff', strokeWidth: 2 },
    dataLabels: { enabled: false },
}).render();

// ── Booking Status Donut Chart ───────────────────────────────────────────
const statusData   = @json(array_values($bookingStatusChart));
const statusLabels = @json(array_map('ucfirst', array_keys($bookingStatusChart)));
const statusColors = { 'Confirmed':'#28c76f', 'Pending':'#ff9f43', 'Cancelled':'#ea5455', 'Completed':'#1890ff' };
const chartColors  = statusLabels.map(l => statusColors[l] || '#8c8c8c');

new ApexCharts(document.getElementById('statusChart'), {
    series: statusData,
    labels: statusLabels,
    chart: { type: 'donut', height: 220, toolbar: { show: false } },
    colors: chartColors,
    plotOptions: { pie: { donut: { size: '68%', labels: { show: true, total: { show: true, label: 'Total', fontSize: '12px', color: '#8c8c8c', formatter: w => w.globals.seriesTotals.reduce((a,b) => a+b, 0) } } } } },
    legend: { show: false },
    dataLabels: { enabled: false },
    stroke: { width: 2 },
    tooltip: { y: { formatter: v => v + ' bookings' } },
}).render();

// ── Auto-dismiss Welcome alert after 3 seconds ──────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    const welcomeAlert = document.getElementById('adminWelcomeAlert');
    if (welcomeAlert) {
        setTimeout(function() {
            welcomeAlert.style.opacity = '0';
            welcomeAlert.style.transform = 'translateY(-10px)';
            setTimeout(function() {
                welcomeAlert.style.display = 'none';
            }, 500);
        }, 3000);
    }
});
</script>
@endsection


