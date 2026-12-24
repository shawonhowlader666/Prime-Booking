@extends('admin.trips.layout')
@section('trip_title', 'Trips')
@section('trip_total', number_format($counts['all']) . ' trips')

@php
    $can    = fn (string $route, string $method = 'POST') => \App\Services\Auth\AdminAccess::canRoute(auth()->user(), $route, $method);
    $may    = ['approve' => $can('admin.trips.approve'), 'edit' => $can('admin.trips.edit', 'GET'), 'delete' => $can('admin.trips.destroy', 'DELETE')];
    $dates  = $period['key'] === 'custom' ? ['from' => request('from'), 'to' => request('to')] : ['period' => $period['key'] === 'all' ? '' : $period['key']];
    $to     = fn (array $change) => route('admin.trips.list', array_filter($change + ['tab' => $tab, 'search' => $search] + $dates, fn ($v) => (string) $v !== ''));
    $taka   = fn ($n) => '৳' . number_format((float) $n);
@endphp

@section('trip_actions')
<div class="tba-toggle" role="group" aria-label="View">
    <a class="{{ $mode === 'cards' ? 'on' : '' }}" href="{{ $to(['view' => 'cards']) }}"><i class="fa-solid fa-table-cells-large"></i> Cards</a>
    <a class="{{ $mode === 'table' ? 'on' : '' }}" href="{{ $to(['view' => 'table']) }}"><i class="fa-solid fa-table"></i> Table</a>
</div>
<a class="btn btn-primary" href="{{ route('trip-board.create') }}"><i class="fa-solid fa-plus"></i> Add New Trip</a>
@endsection

@section('trip_export', '1')

@section('trip')
<div class="tba-bar">
    <div class="tba-bar-l">
        <span class="tba-bar-t"><i class="fa-regular fa-calendar"></i> Departure:</span>
        <div class="tba-presets">@foreach(['this_month', 'last_month', 'this_year', 'all'] as $key)<a class="{{ $period['key'] === $key ? 'on' : '' }}" href="{{ route('admin.trips.list', array_filter(['tab' => $tab, 'search' => $search, 'period' => $key])) }}">{{ $periods[$key] }}</a>@endforeach</div>
    </div>
    <div class="tba-bar-r">
        <x-trips.admin.search :value="$search" hint="Title, trip ID, place, phone, organizer" :keep="['tab' => $tab, 'period' => $dates['period'] ?? '']">
            <input class="form-control" data-pb-enhanced="1" type="date" name="from" value="{{ $dates['from'] ?? '' }}" aria-label="Departure from"><input class="form-control" data-pb-enhanced="1" type="date" name="to" value="{{ $dates['to'] ?? '' }}" aria-label="Departure to">
        </x-trips.admin.search>
    </div>
</div>

@if($summary)
<x-trips.admin.stats :cards="[
    ['Total Trips', number_format($counts['all']), 'fa-sailboat', '#0284c7', $counts['completed'] . ' done, ' . $counts['open'] . ' open'],
    ['Seat Sales', $taka($summary['sales']), 'fa-arrow-trend-up', '#10b981', 'Paid by passengers'],
    ['Seats Sold', number_format($summary['seats']), 'fa-chair', '#f59e0b', 'Confirmed bookings'],
    ['Organizer Share', $taka($summary['organizer']), 'fa-user-tie', '#8b5cf6', 'Goes to organizers'],
    ['Boost Income', $taka($summary['boosts']), 'fa-rocket', '#f43f5e', 'Paid to show first'],
    ['Our Income', $taka($summary['commission'] + $summary['boosts']), 'fa-bangladeshi-taka-sign', '#0d9488', 'Commission + boosts'],
]" />
@endif

<nav class="tba-pills" aria-label="Trips by status">
    @foreach($tabs as $key => $label)<a class="{{ $tab === $key ? 'on' : '' }}" @if($tab === $key) aria-current="page" @endif href="{{ $to(['tab' => $key]) }}">@if($key !== 'all')<span class="tba-dot dot-{{ $key }}"></span>@endif{{ $label }} <b>{{ $counts[$key] }}</b></a>@endforeach
</nav>

@if($may['approve'] && $trips->isNotEmpty())
<form class="tba-bulk" method="post" action="{{ route('admin.trips.bulk') }}" id="tbaBulk">@csrf
    <label><input type="checkbox" data-tba-all> Tick all on this page</label>
    <select class="form-select" data-pb-enhanced="1" name="do" aria-label="Action for ticked trips"><option value="approve">Approve</option><option value="hide">Hide</option><option value="show">Show again</option></select>
    <button class="fc-btn" data-tba-apply disabled>Apply to <span data-tba-count>0</span> ticked</button>
</form>
@endif

@if($mode === 'cards')
    @if($trips->isEmpty())
        <div class="fc-empty"><i class="fa-solid fa-sailboat"></i>No trips here.@if($period['key'] !== 'all' || $search !== '' || $tab !== 'all') <a href="{{ route('admin.trips.list') }}">Show all trips</a>@endif</div>
    @else
        <div class="fc-grid" data-tba-list data-total="{{ $trips->total() }}">@foreach($trips as $trip)<x-trips.admin.card :trip="$trip" :may="$may" />@endforeach</div>
        <div class="fc-pages"><x-trips.admin.pager :items="$trips" /></div>
    @endif
@else
<div class="tba-card">
    <div class="table-responsive"><table class="tba-table" id="tripList" data-tba-list data-total="{{ $trips->total() }}" data-first="{{ $trips->firstItem() ?? 1 }}">
        <thead><tr><th data-k="photo" data-skip class="no-sort">Photo</th><th data-k="trip">Trip</th><th data-k="trip_id">Trip ID</th><th data-k="status">Status</th><th data-k="from">From</th><th data-k="to">To</th><th data-k="departure">Departure</th><th data-k="organizer">Organizer</th><th data-k="phone">Phone</th><th data-k="seats_left" data-num="int">Seats left</th><th data-k="booked" data-num="int">Booked</th><th data-k="seats" data-num="int">Seats</th><th data-k="price" data-num="money">Price</th><th data-k="discount">Discount</th><th data-k="sales" data-num="money" data-sum>Sales</th><th data-k="commission" data-num="money" data-sum>Commission</th><th data-k="action">Action</th></tr></thead>
        <tbody>
        @forelse($trips as $trip)
            @php $off = $trip->discount_percent + $trip->platform_discount_percent; @endphp
            <tr data-id="{{ $trip->id }}">
                <td>@if($trip->bannerUrl())<img class="tba-thumb" src="{{ $trip->bannerUrl() }}" alt="" loading="lazy">@else<span class="tba-thumb"><i class="fa-solid {{ $trip->typeIcon() }}"></i></span>@endif</td>
                <td data-x="{{ $trip->title }}"><a class="tba-clip" href="{{ route('admin.trips.show', $trip->id) }}" title="{{ $trip->title }}">{{ $trip->title }}</a>@if($trip->is_demo)<span class="fc-chip is-accent">Demo</span>@endif @if($trip->isBoosted())<span class="fc-chip is-warn">Boosted</span>@endif @if($trip->admin_priority)<span class="fc-chip is-accent">Pin {{ $trip->admin_priority }}</span>@endif @if($trip->mentionsContact())<span class="fc-chip is-bad" title="The public text has a phone number, e-mail or link">Phone or link in text</span>@endif</td>
                <td>{{ $trip->code }}</td><td><x-trips.admin-tag :status="$trip->status" /></td><td>{{ $trip->from_place }}</td><td>{{ $trip->destination }}</td>
                <td data-sort="{{ $trip->departs_at->timestamp }}">{{ $trip->departs_at->timezone(site_tz())->format('d M Y, h:i A') }}</td>
                <td>{{ $trip->user?->name }}</td><td>@if($trip->contact_phone)<a href="tel:{{ $trip->contact_phone }}">{{ $trip->contact_phone }}</a>@endif</td>
                <td>{{ $trip->seatsLeft() }}</td><td>{{ $trip->seats_booked }}</td><td>{{ $trip->seats_total }}</td>
                <td>৳{{ number_format($trip->price_per_seat) }}</td>
                <td data-sort="{{ $off }}" @if($off > 0) title="Organizer {{ $trip->discount_percent + 0 }}%, from us {{ $trip->platform_discount_percent + 0 }}%" @endif>{{ $off > 0 ? $off . '%' : '-' }}</td>
                <td>{{ $taka($trip->sold_total) }}</td>
                <td class="{{ $trip->sold_commission > 0 ? 'm-paid' : '' }}" title="{{ \App\Services\Trips\TripPricing::commissionRate($trip) }}%">{{ $taka($trip->sold_commission) }}</td>

                <td><div class="tba-row-acts">
                    <a class="tba-act" href="{{ route('admin.trips.show', $trip->id) }}"><i class="fa-solid fa-eye"></i> View details</a>
                    @if($may['approve'] && $trip->status === 'pending' && ! $trip->hasDeparted())<form method="post" action="{{ route('admin.trips.approve', $trip->id) }}">@csrf<button class="tba-act"><i class="fa-solid fa-check"></i> Approve</button></form>@endif
                    @if($may['edit'] && $trip->isEditable())<a class="tba-act" href="{{ route('admin.trips.edit', $trip->id) }}"><i class="fa-solid fa-pen"></i> Edit</a>@endif
                    @if($may['approve'] && in_array($trip->status, ['approved', 'hidden'], true))<form method="post" action="{{ route('admin.trips.visibility', $trip->id) }}">@csrf<button class="tba-act"><i class="fa-solid {{ $trip->status === 'hidden' ? 'fa-eye' : 'fa-eye-slash' }}"></i> {{ $trip->status === 'hidden' ? 'Show on board' : 'Hide from board' }}</button></form>@endif
                    <a class="tba-act" href="{{ route('trip-board.show', $trip->slug) }}" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> Public page</a>
                    @if($may['delete'] && ! $trip->bookings_count)<form method="post" action="{{ route('admin.trips.destroy', $trip->id) }}" onsubmit="return confirm('Delete this trip and its files? This cannot be undone.')">@csrf @method('DELETE')<button class="tba-act is-bad"><i class="fa-solid fa-trash"></i> Delete</button></form>@endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="17" class="text-center text-muted py-5">No trips here.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-trips.admin.pager :items="$trips" />
</div>
@endif
@endsection
