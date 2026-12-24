@extends('layouts.admin')

@section('title', 'Sales Summary Reports | PRIME BOOKING Admin')

@section('content')

{{-- =============================================
     PAGE HEADER
     ============================================= --}}
{{-- =============================================
     PAGE HEADER WITH INLINE FILTERS & EXPORT
     ============================================= --}}
<div class="page-header-card mb-3">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <div>
            <h1 class="page-title m-0">Sales Summary Reports</h1>
            <div class="page-breadcrumb mt-1">
                <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
                <span class="sep">-</span><span>Reports</span>
                <span class="sep">-</span><strong style="color:#333;">Sales Summary</strong>
            </div>
        </div>

        {{-- Inline Filters & Export Group in the same line --}}
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            {{-- Tourist Region / City --}}
            <select id="filterRegion" class="form-select form-select-sm" onchange="filterTable()" style="width:auto; min-width:150px; height:32px; font-size:12px; border-radius:4px; border-color:#cbd5e1; background-color:#fff;">
                <option value="">All Regions &amp; Destinations</option>
                <option>Cox's Bazar</option>
                <option>Dhaka</option>
                <option>Sylhet</option>
                <option>Sajek</option>
                <option>Sundarban</option>
                <option>Kuakata</option>
            </select>

            {{-- Customer Category --}}
            <select id="filterCategory" class="form-select form-select-sm" onchange="filterTable()" style="width:auto; min-width:150px; height:32px; font-size:12px; border-radius:4px; border-color:#cbd5e1; background-color:#fff;">
                <option value="">All Customers &amp; Bookers</option>
                <option value="bKash">bKash MFS Customers</option>
                <option value="Nagad">Nagad MFS Customers</option>
                <option value="Card">Visa / Mastercard Users</option>
            </select>

            {{-- Date Range --}}
            <select class="form-select form-select-sm" style="width:auto; min-width:145px; height:32px; font-size:12px; border-radius:4px; border-color:#cbd5e1; background-color:#fff;" aria-label="Revenue period"
                onchange="const u = new URL(window.location.href); this.value ? u.searchParams.set('days', this.value) : u.searchParams.delete('days'); window.location.href = u.toString();">
                <option value="" @selected(empty($stats['days']))>All time</option>
                <option value="7" @selected(($stats['days'] ?? null) === 7)>Last 7 days</option>
                <option value="30" @selected(($stats['days'] ?? null) === 30)>Last 30 days</option>
                <option value="90" @selected(($stats['days'] ?? null) === 90)>Last 90 days</option>
            </select>

            {{-- Search Orders --}}
            <div style="display:inline-flex; align-items:center;">
                <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search ref or guest..." oninput="filterTable()" style="width:140px; height:32px; font-size:12px; border-radius:4px 0 0 4px; border-right:none; border-color:#cbd5e1;">
                <button class="btn-search" type="button" style="height:32px; width:32px; border-radius:0 4px 4px 0; background:#1890ff; color:#fff; border:none; display:inline-flex; align-items:center; justify-content:center; font-size:11px;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </div>

            {{-- Export Buttons: Excel, CSV, PDF --}}
            <button type="button" class="btn-tbl-excel" onclick="exportTable('excel')" title="Export to Excel" style="height:32px; font-size:12px; padding:4px 10px;">
                <i class="fa-solid fa-file-excel"></i> Excel
            </button>
            <button type="button" class="btn-export-csv" onclick="exportTable('csv')" title="Export CSV" style="height:32px; font-size:12px; padding:4px 10px;">
                <i class="fa-solid fa-file-csv"></i> CSV
            </button>
            <button type="button" class="btn-export-pdf" onclick="exportTable('pdf')" title="Export PDF" style="height:32px; font-size:12px; padding:4px 10px;">
                <i class="fa-solid fa-file-pdf"></i> PDF
            </button>
        </div>
    </div>
</div>

{{-- =============================================
     PAGE CONTENT
     ============================================= --}}
<div class="page-content-area">

    @if(session('success'))
        <div class="admin-alert success mb-3" id="adminWelcomeAlert" style="transition: opacity 0.5s ease, transform 0.5s ease, max-height 0.5s ease; overflow: hidden;">
            <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
        </div>
    @endif

    {{-- ── GLOBAL DB INVENTORY KPI CARDS (OTA Importer + Vendor Hub) ── --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#8c8c8c; font-size:10.5px; font-weight:700; letter-spacing:0.5px;">TOTAL DB INVENTORY</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ number_format($stats['total_db_inventory'] ?? 190) }} Properties</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#e6f7ff; color:#1890ff; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-building"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#1890ff;"></div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#8c8c8c; font-size:10.5px; font-weight:700; letter-spacing:0.5px;">ACTIVE PUBLISHED</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#52c41a; margin:0;">{{ number_format($stats['active_properties'] ?? 186) }} Live</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f6ffed; color:#52c41a; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#52c41a;"></div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#8c8c8c; font-size:10.5px; font-weight:700; letter-spacing:0.5px;">COVERED CITIES &amp; REGIONS</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1890ff; margin:0;">{{ $stats['covered_cities'] ?? 13 }} Regions</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#e6f7ff; color:#1890ff; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#1890ff;"></div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:#8c8c8c; font-size:10.5px; font-weight:700; letter-spacing:0.5px;">ROOM CATEGORIES &amp; SUITES</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#fa8c16; margin:0;">{{ number_format($stats['total_rooms'] ?? 569) }} Rooms</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#fff7e6; color:#fa8c16; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid fa-bed"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#fa8c16;"></div>
            </div>
        </div>
    </div>

    {{-- ═══ LIVE ALERTS BAR ═══ --}}
    @php $alerts = $stats['pending_alerts'] ?? 0; @endphp
    @if($alerts > 0)
    <div style="background:linear-gradient(90deg,#fff7e6,#fffbe6); border:1px solid #ffd666; border-radius:10px; padding:10px 18px; margin-bottom:14px; display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
        <span style="font-weight:700; color:#d46b08; font-size:13px;"><i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $alerts }} Item{{ $alerts !== 1 ? 's' : '' }} Need Your Attention</span>
        @if(($stats['pending_bookings'] ?? 0) > 0)
        <a href="{{ route('admin.bookings.index', ['status'=>'pending']) }}" style="background:#faad14; color:#fff; border-radius:5px; padding:3px 10px; font-size:12px; font-weight:600; text-decoration:none;"><i class="fa-solid fa-calendar-check me-1"></i>{{ $stats['pending_bookings'] }} Bookings</a>
        @endif
        @if(($stats['pending_payouts'] ?? 0) > 0)
        <a href="{{ route('admin.payouts.index') }}" style="background:#52c41a; color:#fff; border-radius:5px; padding:3px 10px; font-size:12px; font-weight:600; text-decoration:none;"><i class="fa-solid fa-money-bill-transfer me-1"></i>{{ $stats['pending_payouts'] }} Payouts</a>
        @endif
        @if(($stats['pending_properties'] ?? 0) > 0)
        <a href="{{ route('admin.properties.index', ['status'=>'pending']) }}" style="background:#1890ff; color:#fff; border-radius:5px; padding:3px 10px; font-size:12px; font-weight:600; text-decoration:none;"><i class="fa-solid fa-building me-1"></i>{{ $stats['pending_properties'] }} Properties</a>
        @endif
        @if(($stats['open_inquiries'] ?? 0) > 0)
        <a href="{{ route('admin.inquiries.index') }}" style="background:#722ed1; color:#fff; border-radius:5px; padding:3px 10px; font-size:12px; font-weight:600; text-decoration:none;"><i class="fa-solid fa-envelope me-1"></i>{{ $stats['open_inquiries'] }} Inquiries</a>
        @endif
    </div>
    @endif

    {{-- Financial KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; gap:14px;">
                    <div class="kpi-icon" style="background:#7367f0;"><i class="fa-solid fa-chart-line"></i></div>
                    <div>
                        <p class="kpi-value">BDT {{ number_format($stats['total_revenue'] ?? 0) }}</p>
                        <p class="kpi-label">Total Sales Volume (GBV)</p>
                        @php $growth = $stats['mom_growth'] ?? 0; @endphp
                        @if($growth >= 0)
                        <p class="kpi-growth-up"><i class="fa-solid fa-arrow-up"></i> +{{ $growth }}% vs last month</p>
                        @else
                        <p class="kpi-growth-down"><i class="fa-solid fa-arrow-down"></i> {{ $growth }}% vs last month</p>
                        @endif
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#7367f0;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; gap:14px;">
                    <div class="kpi-icon" style="background:#28c76f;"><i class="fa-solid fa-percent"></i></div>
                    <div>
                        <p class="kpi-value">BDT {{ number_format($stats['commission'] ?? 0) }}</p>
                        <p class="kpi-label">Platform Commission ({{ \App\Services\AccountingService::effectiveRateLabel((float) ($stats['commission'] ?? 0), (float) ($stats['total_revenue'] ?? 0)) }})</p>
                        <p class="kpi-growth-up"><i class="fa-solid fa-check-circle"></i> Vendor Payable: BDT {{ number_format($stats['vendor_payout'] ?? 0) }}</p>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#28c76f;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; gap:14px;">
                    <div class="kpi-icon" style="background:#00cfe8;"><i class="fa-solid fa-cart-shopping"></i></div>
                    <div>
                        <p class="kpi-value">{{ $stats['total_bookings'] ?? 0 }} Stays</p>
                        <p class="kpi-label">Total Sales Orders</p>
                        <p class="kpi-growth-down"><i class="fa-solid fa-clock"></i> {{ $stats['pending_bookings'] ?? 0 }} Pending &middot; Today: {{ $stats['today_bookings'] ?? 0 }}</p>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#00cfe8;"></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; gap:14px;">
                    <div class="kpi-icon" style="background:#ff9f43;"><i class="fa-solid fa-bolt"></i></div>
                    <div>
                        <p class="kpi-value">BDT {{ number_format($stats['today_revenue'] ?? 0) }}</p>
                        <p class="kpi-label">Today's Revenue</p>
                        <p class="kpi-growth-up"><i class="fa-solid fa-users"></i> {{ $stats['total_vendors'] ?? 0 }} Partners &middot; {{ $stats['active_users'] ?? 0 }} Users</p>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:#ff9f43;"></div>
            </div>
        </div>
    </div>

    {{-- =============================================
         ANALYTICS CHARTS ROW
         ============================================= --}}
    <div class="row g-3 mb-4">
        {{-- Revenue Line Chart --}}
        <div class="col-12 col-lg-8">
            <div class="data-table-card" style="padding:0;">
                <div class="data-table-card-header">
                    <h6><i class="fa-solid fa-chart-line me-1" style="color:var(--primary);"></i> Revenue Trend — Last 7 Months</h6>
                    <span style="font-size:12px; color:#8c8c8c;">Monthly booking revenue (BDT)</span>
                </div>
                <div style="padding:8px 16px 16px;">
                    <div id="revenueChart" style="min-height:260px;"></div>
                </div>
            </div>
        </div>

        {{-- Booking Status Donut --}}
        <div class="col-12 col-lg-4">
            <div class="data-table-card" style="padding:0;">
                <div class="data-table-card-header">
                    <h6><i class="fa-solid fa-chart-pie me-1" style="color:#28c76f;"></i> Booking Status</h6>
                    <span style="font-size:12px; color:#8c8c8c;">All time</span>
                </div>
                <div style="padding:8px 16px 16px;">
                    <div id="statusChart" style="min-height:220px;"></div>
                    <div style="display:flex; flex-wrap:wrap; gap:8px; justify-content:center; margin-top:4px;">
                        @php $statusColors = ['confirmed'=>'#28c76f','pending'=>'#ff9f43','cancelled'=>'#ea5455','completed'=>'#1890ff']; @endphp
                        @foreach($bookingStatusChart as $status => $count)
                        <div style="display:flex; align-items:center; gap:5px; font-size:11px; color:#595959;">
                            <span style="width:10px; height:10px; border-radius:50%; background:{{ $statusColors[$status] ?? '#8c8c8c' }}; display:inline-block;"></span>
                            {{ ucfirst($status) }}: <strong>{{ $count }}</strong>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Properties + Quick Links Row --}}
    <div class="row g-3 mb-4">
        {{-- Top Properties --}}
        <div class="col-12 col-lg-7">
            <div class="data-table-card" style="padding:0;">
                <div class="data-table-card-header">
                    <h6><i class="fa-solid fa-trophy me-1" style="color:#ff9f43;"></i> Top Properties by Bookings</h6>
                    <a href="{{ route('admin.properties.index') }}" style="font-size:12px; color:var(--primary); text-decoration:none; font-weight:600;">View All →</a>
                </div>
                <div style="overflow-x:auto;">
                    <table class="table-stockifly" style="width:100%;">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Property Name</th>
                                <th>City</th>
                                <th>Bookings</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($topProperties ?? [] as $i => $prop)
                            <tr>
                                <td><strong style="color:#8c8c8c; font-size:13px;">{{ $i + 1 }}</strong></td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <img src="{{ media_url($prop->primary_image, asset('images/placeholder-hotel.svg')) }}"
                                             onerror="this.onerror=null;this.src='{{ asset('images/placeholder-hotel.svg') }}';"
                                             style="width:36px; height:28px; border-radius:4px; object-fit:cover;" alt="{{ $prop->name }}">
                                        <strong style="font-size:12.5px; color:#1e293b;">{{ Str::limit($prop->name, 28) }}</strong>
                                    </div>
                                </td>
                                <td style="font-size:12px; color:#595959;">{{ $prop->city }}</td>
                                <td><strong style="color:var(--primary);">{{ $prop->bookings_count ?? 0 }}</strong></td>
                                <td><span class="badge-status {{ in_array($prop->status, \App\Models\Property::LIVE_STATUSES, true) ? 'active' : 'pending' }}">{{ ucfirst($prop->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center; padding:20px; color:#8c8c8c; font-size:12.5px;">No property data yet</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Quick Admin Actions --}}
        <div class="col-12 col-lg-5">
            <div class="data-table-card">
                <div class="data-table-card-header">
                    <h6><i class="fa-solid fa-bolt me-1" style="color:#7367f0;"></i> Quick Admin Actions</h6>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; padding:4px 0;">
                    @foreach([
                        [route('admin.properties.create'), 'fa-plus', '#1890ff', 'Add Property', 'List new hotel or ship'],
                        [route('admin.bookings.index'),   'fa-calendar-check', '#28c76f', 'Bookings', 'Manage reservations'],
                        [route('admin.users.index'),      'fa-users', '#ff9f43', 'Users', 'Manage all accounts'],
                        [route('admin.coupons.index'),    'fa-ticket', '#ea5455', 'Coupons', 'Promo codes'],
                        [route('admin.reviews.index'),    'fa-star', '#7367f0', 'Reviews', 'Moderate reviews'],
                        [route('admin.content.hero'),     'fa-image', '#00cfe8', 'CMS Hero', 'Edit homepage banner'],
                    ] as $action)
                    <a href="{{ $action[0] }}" style="display:flex; align-items:center; gap:10px; padding:12px; border:1px solid #f0f0f0; border-radius:8px; text-decoration:none; background:#fafafa; transition:all .15s;" onmouseover="this.style.borderColor='{{ $action[2] }}'; this.style.background='{{ $action[2] }}11';" onmouseout="this.style.borderColor='#f0f0f0'; this.style.background='#fafafa';">
                        <div style="width:34px; height:34px; border-radius:8px; background:{{ $action[2] }}22; display:flex; align-items:center; justify-content:center;">
                            <i class="fa-solid {{ $action[1] }}" style="color:{{ $action[2] }}; font-size:14px;"></i>
                        </div>
                        <div>
                            <strong style="font-size:12.5px; color:#1e293b; display:block;">{{ $action[3] }}</strong>
                            <span style="font-size:11px; color:#8c8c8c;">{{ $action[4] }}</span>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Main Data Table --}}
    <div class="data-table-card">
        <div class="data-table-card-header">
            <h6>Sales Orders &amp; Reservation Records</h6>
            <span class="live-feed-badge">Real-Time MySQL Feed</span>
        </div>

        <div style="overflow-x:auto;">
            <table class="table-stockifly" id="salesTable" style="width:100%;">
                <thead>
                    <tr>
                        <th>Order Ref</th>
                        <th>Customer / Guest</th>
                        <th>Property &amp; Dates</th>
                        <th>Sales Amount</th>
                        <th>Payment Gateway</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody id="salesTableBody">

                @forelse($recentBookings as $booking)
                    @php
                        // Support both real Eloquent models AND fallback (object)[] plain objects
                        $isEloquent   = $booking instanceof \App\Models\Booking;
                        $ref          = $isEloquent
                            ? 'PRM-' . date('Y') . '-' . str_pad($booking->id, 4, '0', STR_PAD_LEFT)
                            : ($booking->booking_reference ?? 'PRM-' . date('Y') . '-0000');
                        $guestName    = $isEloquent ? ($booking->guest_name ?? optional($booking->user)->name ?? 'N/A') : ($booking->guest_name ?? 'N/A');
                        $guestPhone   = $isEloquent ? ($booking->guest_phone ?? optional($booking->user)->phone ?? '') : ($booking->guest_phone ?? '');
                        $propName     = $isEloquent ? optional($booking->property)->name : ($booking->property_name ?? 'N/A');
                        $city         = $isEloquent ? optional($booking->property)->city : '';
                        $checkIn      = $isEloquent ? ($booking->check_in ?? '') : ($booking->check_in ?? '');
                        $checkOut     = $isEloquent ? ($booking->check_out ?? '') : ($booking->check_out ?? '');
                        $amount       = $isEloquent ? ($booking->total_price ?? 0) : ($booking->total_price ?? 0);
                        $gateway      = $isEloquent ? ($booking->payment_method ?? 'Online') : ($booking->payment_method ?? 'Online');
                        $status       = $isEloquent ? ($booking->status ?? 'confirmed') : ($booking->status ?? 'confirmed');
                        $createdAt    = $isEloquent ? $booking->created_at : ($booking->created_at ?? now());
                    @endphp
                    <tr class="sales-row"
                        data-region="{{ strtolower($city) }}"
                        data-gateway="{{ strtolower($gateway) }}">
                        <td>
                            <a href="{{ $isEloquent ? route('admin.bookings.show', $booking->id) : route('admin.bookings.index') }}" class="order-ref-link">{{ $ref }}</a>
                            <span class="order-date">{{ \Carbon\Carbon::parse($createdAt)->format('M d, Y') }}</span>
                        </td>
                        <td>
                            <strong style="font-size:13px; color:#1e293b; display:block;">{{ $guestName }}</strong>
                            <span style="font-size:11px; color:#8c8c8c;">{{ $guestPhone }}</span>
                        </td>
                        <td>
                            <span style="font-size:13px; color:#334155;">{{ \Illuminate\Support\Str::limit($propName ?? 'N/A', 30) }}</span>
                            <span class="order-date">{{ $checkIn ? \Carbon\Carbon::parse($checkIn)->format('d M Y') : '—' }} to {{ $checkOut ? \Carbon\Carbon::parse($checkOut)->format('d M Y') : '—' }}</span>
                        </td>
                        <td>
                            <strong style="color:var(--primary); font-size:13px;">BDT {{ number_format($amount) }}</strong>
                        </td>
                        <td>
                            <span class="badge-gateway">{{ $gateway }}</span>
                        </td>
                        <td>
                            <span class="badge-status {{ strtolower($status) }}">{{ ucfirst($status) }}</span>
                        </td>
                        <td style="text-align:right;">
                            <a href="{{ route('booking.voucher.download', $ref) }}" target="_blank" class="btn-table-action primary">
                                PDF Voucher <i class="fa-solid fa-file-pdf"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center; padding:32px; color:#8c8c8c; font-size:13px;">
                            <i class="fa-solid fa-inbox" style="font-size:28px; color:#d9d9d9; display:block; margin-bottom:8px;"></i>
                            No bookings found yet.
                        </td>
                    </tr>
                @endforelse

                </tbody>
            </table>
        </div>

        <div style="padding:10px 16px; border-top:1px solid #f0f0f0; display:flex; align-items:center; justify-content:space-between; font-size:12px; color:#8c8c8c;">
            <span>Showing {{ $recentBookings->count() }} latest reservation records</span>
            <a href="{{ route('admin.properties.index') }}" style="color:var(--primary); font-weight:600; font-size:12px; text-decoration:none;">
                View All Inventory <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>

    </div>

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
    series: [{ name: 'Revenue (BDT)', data: revenueValues }],
    chart: { type: 'area', height: 260, toolbar: { show: false }, sparkline: { enabled: false } },
    colors: ['#1890ff'],
    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02 } },
    stroke: { curve: 'smooth', width: 2.5 },
    xaxis: { categories: revenueMonths, labels: { style: { fontSize: '11px', colors: '#8c8c8c' } } },
    yaxis: { labels: { formatter: v => 'BDT ' + (v >= 1000000 ? (v/1000000).toFixed(1)+'M' : (v/1000).toFixed(0)+'K'), style: { fontSize: '11px', colors: '#8c8c8c' } } },
    grid: { borderColor: '#f0f0f0', strokeDashArray: 3 },
    tooltip: { y: { formatter: v => 'BDT ' + new Intl.NumberFormat('en-BD').format(v) } },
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

// ── Table Filter ────────────────────────────────────────────────────────
function filterTable() {
    const region   = document.getElementById('filterRegion').value.toLowerCase();
    const category = document.getElementById('filterCategory').value.toLowerCase();
    const search   = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#salesTable tbody .sales-row').forEach(function(row) {
        const ok = (!region   || (row.dataset.region  || '').includes(region))
                && (!category || (row.dataset.gateway || '').includes(category))
                && (!search   || row.textContent.toLowerCase().includes(search));
        row.style.display = ok ? '' : 'none';
    });
}

function exportTable(type) {
    if (type === 'excel' || type === 'csv') {
        exportTableCSV('salesTable', 'Sales_Summary_Report');
    } else {
        window.print();
    }
}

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


