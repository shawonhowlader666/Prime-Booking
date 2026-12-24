@extends('layouts.admin')
@section('title', 'Hotel PMS Accounts | PRIME BOOKING Admin')

@section('content')
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">Hotel PMS Accounts</h1>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <form action="{{ route('admin.pms.refresh') }}" method="POST" class="m-0">@csrf
                <button type="submit" class="btn-tbl-copy" @disabled(! $configured)><i class="fa-solid fa-rotate"></i> Read live status</button>
            </form>
            <a href="{{ route('admin.pms.settings') }}" class="btn-tbl-copy" style="text-decoration:none;"><i class="fa-solid fa-gear"></i> Settings &amp; packages</a>
            <a href="{{ route('admin.pms.create') }}" class="btn-add-primary" style="font-size:13px; height:36px; padding:0 16px; border-radius:4px; display:inline-flex; align-items:center; gap:8px; text-decoration:none;">
                <i class="fa-solid fa-plus"></i> <span>Open new account</span>
            </a>
        </div>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ route('admin.pms.overview') }}">Hotel PMS</a>
        <span class="sep">-</span><strong style="color:#333;">Accounts</strong>
    </div>
</div>

<div class="page-content-area">
    @include('admin.pms._messages')

    <div class="row g-3 mb-4">
        @foreach([
            ['OPEN ACCOUNTS', $totals['open'], '#28c76f'],
            ['SUSPENDED OR EXPIRED', $totals['stopped'], '#ea5455'],
            ['ENDING IN 7 DAYS', $totals['ending'], '#ff9f43'],
            ['PAPERS TO CHECK', $totals['papers'], '#ff9f43'],
            ['BOOKINGS NOT IN PMS YET', $totals['unsent'], '#7367f0'],
        ] as [$label, $value, $color])
            <div class="col-6 col-md">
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
            <h6 class="mb-0 fw-bold text-dark" style="font-size:14px;"><i class="fa-solid fa-hotel me-2 text-primary"></i> Hotels ({{ number_format($hotels->total()) }})</h6>
            <div class="d-flex gap-2 flex-wrap">
                <select name="state" class="form-select form-select-sm" aria-label="Account state" onchange="this.form.submit()" style="width:140px; font-size:12.5px; border-radius:4px; height:34px;">
                    <option value="">All</option>
                    @foreach(['open' => 'Open', 'draft' => 'Not opened yet', 'closed' => 'Closed'] as $value => $label)
                        <option value="{{ $value }}" @selected($state === $value)>{{ $label }}</option>
                    @endforeach
                    <option value="ending" @selected($ending)>Ending in 7 days or locked</option>
                    <option value="locked" @selected($locked)>Locked or suspended</option>
                    <option value="deleted" @selected($deleted)>Deleted</option>
                </select>
                <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" aria-label="Search hotels" placeholder="Name, code, city, phone, owner" style="width:240px; font-size:12.5px; border-radius:4px; height:34px; padding:0 12px;">
            </div>
        </form>

        <div class="table-responsive pb-table-scroll">
            <table class="table table-stockifly tba-one mb-0 align-middle" id="pmsHotelsTable">
                <thead>
                    <tr>
                        <th>Hotel</th><th>Code</th><th>Star</th><th>City</th><th>Owner</th><th>Phone</th><th>Package</th><th>Monthly Fee</th><th>Valid Until</th><th>Time Left</th><th>Status</th><th>Papers</th><th>Rooms in Use</th><th>Users</th><th>Bookings</th><th>Last Used</th><th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($hotels as $hotel)
                    @php
                        $missing = $hotel->missingDocuments();
                        $pending = $hotel->documents->where('status', 'pending')->count();
                        $seen    = $hotel->usage('last_seen_at');
                        $known   = $hotel->usage('users') !== null;
                    @endphp
                    <tr>
                        <td>@if($deleted){{ $hotel->name }}@else<a href="{{ route('admin.pms.show', $hotel) }}">{{ $hotel->name }}</a>@endif</td>
                        <td>{{ $hotel->code }}</td>
                        <td>{{ $hotel->star_rating }}★</td>
                        <td>{{ $hotel->city ?: '—' }}</td>
                        <td title="{{ $hotel->owner_name }} · {{ $hotel->owner_email }}">{{ $hotel->owner_name }}</td>
                        <td>{{ $hotel->owner_phone ?: ($hotel->phone ?: '—') }}</td>
                        <td>{{ $hotel->plan }}</td>
                        <td>৳{{ number_format((float) $hotel->monthly_fee) }}</td>
                        <td>{{ $hotel->expires_on?->format('d M Y') ?? '—' }}</td>
                        <td>@include('admin.pms._days')</td>
                        <td title="{{ $hotel->unsent_count ? $hotel->unsent_count . ' booking(s) not sent' : '' }}">@include('admin.pms._status', ['hotel' => $hotel])</td>
                        <td title="{{ $missing ? 'Missing: ' . implode(', ', $missing) : '' }}">@if($pending){{ $pending }} {{ Str::plural('paper', $pending) }} to check @elseif($missing){{ count($missing) }} missing @else Complete @endif</td>
                        <td>{{ $hotel->remote ? $hotel->remote['rooms']['occupied'] . ' / ' . $hotel->remote['rooms']['total'] : '—' }}</td>
                        <td>{{ $known ? number_format($hotel->usage('users_active')) . ' users' : '—' }}</td>
                        <td title="{{ $known ? number_format($hotel->usage('records')) . ' records kept' : '' }}">{{ $known ? number_format($hotel->usage('bookings_this_month')) . ' this month' : '—' }}</td>
                        <td>{{ $seen ? \Illuminate\Support\Carbon::parse($seen)->diffForHumans(short: true) : ($known ? 'Not yet' : '—') }}</td>
                        <td style="text-align:right; white-space:nowrap;">@include('admin.pms._actions')</td>
                    </tr>
                @empty
                    <tr><td colspan="17" class="text-center py-5" style="font-size:13px; color:#64748b;">
                        {{ $search !== '' || $state || $ending || $locked || $deleted ? 'No hotel matches this search.' : 'No hotel has a PMS account yet.' }}
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-table-footer :items="$hotels" :perPage="15" />
    </div>
</div>
@include('admin.pms._add_time')
@include('admin.pms._extend')
@include('admin.pms._support')
@include('admin.pms._delete')
@endsection
