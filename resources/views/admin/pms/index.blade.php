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
                </select>
                <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" aria-label="Search hotels" placeholder="Name, code, city, phone, owner" style="width:240px; font-size:12.5px; border-radius:4px; height:34px; padding:0 12px;">
            </div>
        </form>

        <div class="table-responsive pb-table-scroll">
            <table class="table table-stockifly mb-0 align-middle" id="pmsHotelsTable">
                <thead>
                    <tr>
                        <th data-split="Hotel|Details">Hotel</th><th data-split="Owner|Phone">Owner</th><th data-split="Package|Fee &amp; Period">Package</th><th data-split="Status|Papers">Status</th><th>Use</th><th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($hotels as $hotel)
                    @php $missing = $hotel->missingDocuments(); $pending = $hotel->documents->where('status', 'pending')->count(); @endphp
                    <tr>
                        <td>
                            <a href="{{ route('admin.pms.show', $hotel) }}" style="font-size:13.5px; color:#0f172a; font-weight:700; text-decoration:none;">{{ $hotel->name }}</a>
                            <span style="font-size:11px; color:#64748b; display:block;">{{ $hotel->code }} · {{ $hotel->star_rating }}★ · {{ $hotel->city ?: '—' }}{{ $hotel->property ? ' · on Prime Booking' : '' }}</span>
                        </td>
                        <td>
                            <span style="font-size:13px; color:#334155; display:block;">{{ $hotel->owner_name }}</span>
                            <span style="font-size:11.5px; color:#64748b;">{{ $hotel->owner_phone ?: '—' }}</span>
                        </td>
                        <td>
                            <span style="font-size:13px; display:block;">{{ $hotel->plan }}</span>
                            <span style="font-size:11.5px; color:#64748b;">৳{{ number_format((float) $hotel->monthly_fee) }}/month{{ $hotel->expires_on ? ' · until ' . $hotel->expires_on->format('d M Y') : '' }}</span>
                        </td>
                        <td>
                            @include('admin.pms._status', ['hotel' => $hotel])
                            @if($hotel->state === 'open')<div class="mt-1">@include('admin.pms._days')</div>@endif
                            @if($pending)<span style="font-size:11.5px; color:#d97706; display:block; margin-top:3px;">{{ $pending }} {{ Str::plural('paper', $pending) }} to check</span>
                            @elseif($missing)<span style="font-size:11.5px; color:#ea5455; display:block; margin-top:3px;" title="{{ implode(', ', $missing) }}">{{ count($missing) }} {{ Str::plural('paper', count($missing)) }} missing</span>@endif
                            @if($hotel->unsent_count)<span style="font-size:11px; color:#ea5455; display:block; margin-top:3px;">{{ $hotel->unsent_count }} booking(s) not sent</span>@endif
                        </td>
                        <td>@include('admin.pms._use')</td>
                        <td style="text-align:right; white-space:nowrap;">
                            @include('admin.pms._support_button')
                            @include('admin.pms._extend_button')
                            <a href="{{ route('admin.pms.show', $hotel) }}" class="btn-table-action primary"><i class="fa-solid fa-sliders"></i> Manage</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5" style="font-size:13px; color:#64748b;">
                        {{ $search !== '' || $state || $ending || $locked ? 'No hotel matches this search.' : 'No hotel has a PMS account yet.' }}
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
@endsection
