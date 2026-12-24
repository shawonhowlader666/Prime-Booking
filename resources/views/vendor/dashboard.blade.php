@extends('layouts.vendor')
@section('title', 'Vendor Partner Dashboard | PRIME BOOKING')

@php
    $taka  = fn ($n) => '৳' . number_format((float) $n);
    $live  = \App\Models\Property::LIVE_STATUSES;
    $tones = ['pending' => 'gold', 'cancelled' => 'red', 'no_show' => 'red', 'refunded' => 'red', 'failed' => 'red', 'completed' => 'blue'];
@endphp

@section('content')
<div class="page-content-area tba" id="tbaPage" style="padding-top:12px;">
<div class="tbd-head">
    <div><h1>Welcome, {{ auth()->user()->name }} <span aria-hidden="true">👋</span></h1><p>Your hotels, guests and earnings at a glance</p></div>
    <div class="tba-acts">
        <a class="tbd-btn" href="{{ request()->fullUrl() }}" title="Refresh" aria-label="Refresh"><i class="fa-solid fa-rotate"></i></a>
        <button class="tbd-btn" type="button" title="Full screen" aria-label="Full screen" onclick="document.fullscreenElement ? document.exitFullscreen() : document.getElementById('tbaPage').requestFullscreen()"><i class="fa-solid fa-expand"></i></button>
    </div>
</div>

@if(session('success'))<div class="admin-alert success mb-3"><i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}</div>@endif

<div class="tbd-quick">
    <div class="tba-acts"><b>Quick actions</b>
        <a class="tbd-btn is-main" href="{{ route('vendor.property.create') }}"><i class="fa-solid fa-plus"></i> Add Property</a>
        @foreach([['vendor.bookings.index', 'Bookings', 'fa-calendar-check', '#059669'], ['vendor.availability.index', 'Rates & Availability', 'fa-calendar-days', '#0284c7'], ['vendor.payouts.index', 'Payouts', 'fa-wallet', '#d97706'], ['vendor.reports', 'Reports', 'fa-chart-line', '#7c3aed']] as [$route, $label, $icon, $colour])
            <a class="tbd-btn" href="{{ route($route) }}"><i class="fa-solid {{ $icon }}" style="color:{{ $colour }};"></i> {{ $label }}</a>
        @endforeach
    </div>
    <div class="tba-acts"><x-trips.admin.exports /></div>
</div>

<x-trips.admin.stats :cards="[
    ['Total Revenue Earned', $taka($vendorStats['total_earnings']), 'fa-bangladeshi-taka-sign', '#7367f0', 'After commission', route('vendor.earnings')],
    ['Pending Payout', $taka($vendorStats['pending_payout']), 'fa-hand-holding-dollar', '#ff9f43', 'Still to be paid to you', route('vendor.payouts.index')],
    ['Active Guest Bookings', number_format($vendorStats['active_bookings']), 'fa-bed', '#28c76f', 'Confirmed stays', route('vendor.bookings.index', ['status' => 'confirmed'])],
    ['Listed Properties', number_format($vendorStats['total_properties']), 'fa-building', '#00a3b8', $properties->whereIn('status', $live)->count() . ' live on the site', route('vendor.properties.index')],
]" />

<div class="tba-card"><h3><i class="fa-solid fa-calendar-check"></i> Recent Guest Bookings <a class="tba-more-link" href="{{ route('vendor.bookings.index') }}">All bookings →</a></h3><div class="table-responsive">
    <table class="tba-table tba-one" id="vendorDashboardBookingsTable" data-tba-list data-title="Recent Guest Bookings" data-total="{{ $recentBookings->count() }}"><thead><tr><th data-k="ref">Reference</th><th data-k="booked">Booked On</th><th data-k="guest">Guest</th><th data-k="phone">Phone</th><th data-k="property">Property</th><th data-k="in">Check-in</th><th data-k="out">Check-out</th><th data-k="amount" data-num="money" data-sum>Amount</th><th data-k="status">Status</th><th data-k="action">Action</th></tr></thead><tbody>
    @forelse($recentBookings as $b)
        <tr data-id="{{ $b->id }}">
            <td><a href="{{ route('vendor.bookings.show', $b->booking_reference) }}">{{ $b->booking_reference }}</a></td>
            <td data-sort="{{ $b->created_at->timestamp }}">{{ $b->created_at->timezone(site_tz())->format('d M Y, h:i A') }}</td>
            <td>{{ $b->guest_name }}</td><td>{{ $b->guest_phone ?: '—' }}</td>
            <td><span class="tba-clip" title="{{ $b->property?->name }}">{{ $b->property?->name ?? '—' }}</span></td>
            @foreach([$b->check_in, $b->check_out] as $day)<td data-sort="{{ $day ? \Carbon\Carbon::parse($day)->timestamp : '' }}">{{ $day ? \Carbon\Carbon::parse($day)->format('d M Y') : '—' }}</td>@endforeach
            <td>{{ $taka($b->total_price ?: $b->total_amount) }}</td>
            <td><span class="tba-tag {{ $tones[$b->effective_status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $b->effective_status)) }}</span></td>
            <td><div class="tba-row-acts"><a class="tba-act" href="{{ route('vendor.bookings.show', $b->booking_reference) }}"><i class="fa-solid fa-eye"></i> View booking</a></div></td>
        </tr>
    @empty<tr><td colspan="10" class="text-center text-muted py-4">No bookings yet for your properties.</td></tr>@endforelse
    </tbody></table>
</div></div>

<div class="tba-card"><h3><i class="fa-solid fa-hotel"></i> Your Properties <span class="tba-total">{{ $properties->count() }}</span><a class="tba-more-link" href="{{ route('vendor.properties.index') }}">All properties →</a></h3><div class="tba-pad">
    @if($properties->isEmpty())
        <div class="text-center py-4"><p class="text-muted">Start by adding your first hotel, ship or cottage.</p><a class="tbd-btn is-main" href="{{ route('vendor.property.create') }}"><i class="fa-solid fa-plus"></i> Add Your First Property</a></div>
    @else
        <div class="tbd-hotels">@foreach($properties->take(8) as $p)
            <article>
                <img src="{{ media_url($p->primary_image, asset('images/placeholder-hotel.svg')) }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder-hotel.svg') }}';" alt="" loading="lazy">
                <div><h4 title="{{ $p->name }}">{{ $p->name }}</h4><small><i class="fa-solid fa-location-dot"></i> {{ $p->city ?: 'City not set' }}</small>
                    <p><strong>{{ $taka($p->price_per_night) }}</strong> <small>/ night</small><span class="tba-tag {{ in_array($p->status, $live, true) ? '' : 'gold' }}">{{ ucfirst($p->status) }}</span></p>
                    <footer><a href="{{ route('vendor.rooms.index', $p->id) }}"><i class="fa-solid fa-bed"></i> Rooms</a><a href="{{ route('hotels.show', $p->id) }}" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> View live</a></footer>
                </div>
            </article>
        @endforeach</div>
    @endif
</div></div>
</div>
@endsection
