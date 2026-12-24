@extends('admin.trips.layout')
@section('trip_title', 'Trip Board Dashboard')
@section('trip_bare', '1')

@php
    $can   = fn (string $route, string $method = 'GET') => \App\Services\Auth\AdminAccess::canRoute(auth()->user(), $route, $method);
    $taka  = fn ($n) => '৳' . number_format((float) $n);
    // A clean top for an axis: 1, 2, 4 or 5 times a power of ten.
    $axis  = function (float $peak) {
        $power = 10 ** floor(log10(max(1, $peak)));

        return collect([1, 2, 4, 5, 10])->map(fn ($n) => $n * $power)->first(fn ($n) => $n >= $peak);
    };
    $top   = $axis(max(array_column($days, 'sales')));
    $side  = $axis(max(array_column($days, 'commission')));
    $line  = collect($days)->map(fn ($d, $i) => round(($i + .5) / count($days) * 100, 2) . ',' . round(100 - $d['commission'] / $side * 100, 2))->implode(' ');
    $todo  = array_filter([
        ['Trips to approve', $counts['waiting'], 'admin.trips.list', ['tab' => 'waiting'], 'fa-hourglass-half', '#f59e0b'],
        ['Refunds to send', $money['refunds'], 'admin.trips.payments', ['status' => 'refund_due'], 'fa-rotate-left', '#f43f5e'],
        ['Withdrawals to pay', $money['payouts'], 'admin.trips.payouts', ['status' => 'pending'], 'fa-money-bill-transfer', '#8b5cf6'],
        ['Reports to read', $money['reports'], 'admin.trips.feedback', [], 'fa-flag', '#0284c7'],
    ], fn ($t) => $can($t[2]));
    // Every trip once: a boosted trip is also open or sold out, so it is not a slice of its own.
    $slices = ['open' => '#10b981', 'waiting' => '#f59e0b', 'sold_out' => '#6366f1', 'hidden' => '#94a3b8', 'completed' => '#3b82f6', 'rejected' => '#ef4444', 'cancelled' => '#b91c1c'];
    $all    = max(1, array_sum(array_intersect_key($counts, $slices)));
    $at     = 0;
    $ring   = collect($slices)->map(function ($colour, $key) use ($counts, $all, &$at) {
        $from = $at;
        $at  += $counts[$key] / $all * 100;

        return "{$colour} " . round($from, 2) . '% ' . round($at, 2) . '%';
    })->push('#e2e8f0 ' . round($at, 2) . '% 100%')->implode(', ');
    $fill   = $seats->total > 0 ? round($seats->booked / $seats->total * 100) : 0;
@endphp

@section('trip')
<div class="tbd-head">
    <div><h1>Welcome, {{ auth()->user()->name }} <span aria-hidden="true">👋</span></h1><p>Trip Board at a glance: boat trips, seat sales, commission and what needs doing today</p></div>
    <div class="tba-acts">
        <div class="dropdown">
            <button class="tbd-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-regular fa-calendar"></i> {{ $period['label'] }}</button>
            <ul class="dropdown-menu dropdown-menu-end">@foreach($periods as $key => $label)<li><a class="dropdown-item {{ $period['key'] === $key ? 'active' : '' }}" href="{{ route('admin.trips.index', $key === 'all' ? [] : ['period' => $key]) }}">{{ $label }}</a></li>@endforeach</ul>
        </div>
        <form class="tba-find pb-std-off" method="get"><input class="form-control" data-pb-enhanced="1" type="date" name="from" value="{{ $period['key'] === 'custom' ? request('from') : '' }}" aria-label="From"><input class="form-control" data-pb-enhanced="1" type="date" name="to" value="{{ $period['key'] === 'custom' ? request('to') : '' }}" aria-label="To"><button class="tbd-btn"><i class="fa-solid fa-filter"></i> Filter</button></form>
        <a class="tbd-btn" href="{{ request()->fullUrl() }}" title="Refresh" aria-label="Refresh"><i class="fa-solid fa-rotate"></i></a>
        <button class="tbd-btn" type="button" title="Full screen" aria-label="Full screen" onclick="document.fullscreenElement ? document.exitFullscreen() : document.getElementById('tbaPage').requestFullscreen()"><i class="fa-solid fa-expand"></i></button>
    </div>
</div>

<div class="tbd-quick">
    <div class="tba-acts"><b>Quick actions</b>
        <a class="tbd-btn is-main" href="{{ route('trip-board.create') }}"><i class="fa-solid fa-plus"></i> New Trip</a>
        @foreach([['admin.trips.list', 'All Trips', 'fa-sailboat', '#059669'], ['admin.trips.bookings', 'Seat Bookings', 'fa-ticket', '#0284c7'], ['admin.trips.organizers', 'Commission', 'fa-percent', '#d97706'], ['admin.trips.slides', 'Slides', 'fa-images', '#9333ea']] as [$route, $label, $icon, $colour])
            @if($can($route))<a class="tbd-btn" href="{{ route($route) }}"><i class="fa-solid {{ $icon }}" style="color:{{ $colour }};"></i> {{ $label }}</a>@endif
        @endforeach
    </div>
    <div class="tba-acts">
        <x-trips.admin.exports for="tbdDays" />
        <a class="tbd-btn" href="{{ route('trip-board.index') }}" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> Open Trip Board</a>
    </div>
</div>

<x-trips.admin.stats :cards="collect([
    ['Seat Sales', $taka($money['sales']), 'fa-chart-line', '#0d9488', number_format($money['seats']) . ' seats sold', 'admin.trips.bookings'],
    ['Our Commission', $taka($money['commission']), 'fa-bangladeshi-taka-sign', '#10b981', ($money['sales'] > 0 ? round($money['commission'] / $money['sales'] * 100, 1) : 0) . '% of sales', 'admin.trips.organizers'],
    ['Boost Income', $taka($money['boosts']), 'fa-rocket', '#ef4444', 'Paid to show first', 'admin.trips.payments'],
    ['Total Trips', number_format($counts['all']), 'fa-sailboat', '#f97316', 'Open ' . $counts['open'] . ', waiting ' . $counts['waiting'], 'admin.trips.list'],
    ['Seats Filled', $fill . '%', 'fa-chair', '#f59e0b', 'Live trips: ' . $seats->booked . ' / ' . $seats->total, 'admin.trips.list'],
])->map(fn ($c) => array_replace($c, [5 => $can($c[5]) ? route($c[5]) : null]))->all()" />

@if($todo)
<div class="tbd-strip is-{{ count($todo) }}">
    @foreach($todo as [$label, $count, $route, $query, $icon, $colour])
        <a class="tba-w {{ $count ? 'is-due' : '' }}" style="--acc:{{ $colour }};" href="{{ route($route, $query) }}"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i><div><span>{{ $label }}</span><strong>{{ $count }}</strong><small>{{ $count ? 'Needs you' : 'Nothing waiting' }}</small></div></a>
    @endforeach
</div>
@endif

@if($waiting->isNotEmpty())
<div class="tba-card"><h3><i class="fa-solid fa-hourglass-half"></i> Waiting for your approval</h3><div class="tba-pad tbd-wait">
    @foreach($waiting as $trip)
        <article class="tbd-item"><div class="tbd-in">
            <div style="display:flex; gap:12px;">
                @if($trip->bannerUrl())<img class="fc-img" src="{{ $trip->bannerUrl() }}" alt="">@else<span class="fc-img"><i class="fa-solid {{ $trip->typeIcon() }}"></i></span>@endif
                <div style="min-width:0;"><h4>{{ $trip->title }}</h4><small>{{ $trip->from_place }} → {{ $trip->destination }}</small><small>{{ $trip->departs_at->timezone(site_tz())->format('d M Y, h:i A') }}</small></div>
            </div>
            <small>{{ $trip->seats_total }} seats, {{ $taka($trip->price_per_seat) }} each, by {{ $trip->user?->name }}</small>
            @if($trip->mentionsContact())<div class="fc-alert"><i class="fa-solid fa-triangle-exclamation"></i> Phone or link in text</div>@endif
            <div style="display:flex; gap:8px; margin-top:auto;">
                @if($can('admin.trips.approve', 'POST'))<form method="post" action="{{ route('admin.trips.approve', $trip->id) }}" style="flex:1;">@csrf<button class="fc-btn is-go w-100"><i class="fa-solid fa-check"></i> Approve</button></form>@endif
                @if($can('admin.trips.edit'))<a class="fc-btn" href="{{ route('admin.trips.edit', $trip->id) }}">Edit</a>@endif
                @if($can('admin.trips.show'))<a class="fc-btn" href="{{ route('admin.trips.show', $trip->id) }}">Check</a>@endif
            </div>
        </div></article>
    @endforeach
</div></div>
@endif

<div class="tbd-row">
    <div class="tba-card"><h3><i class="fa-solid fa-chart-column"></i> Daily Seat Sales (last 30 days)<span class="tbd-legend"><span><i style="background:var(--primary);"></i> Sales</span><span><i style="background:#f59e0b;"></i> Commission</span></span></h3><div class="tba-pad">
        <div class="tbd-chart">
            <span class="y l" style="top:0;">{{ number_format($top) }}</span><span class="y l" style="top:50%;">{{ number_format($top / 2) }}</span><span class="y l" style="top:100%;">0</span>
            <span class="y r" style="top:0;">{{ number_format($side) }}</span><span class="y r" style="top:50%;">{{ number_format($side / 2) }}</span><span class="y r" style="top:100%;">0</span>
            <div class="tbd-cols">
            @foreach($days as $d)
                <button type="button" class="tbd-col" aria-label="{{ $d['day']->format('d M') }}: sales {{ $taka($d['sales']) }}, commission {{ $taka($d['commission']) }}, {{ $d['seats'] }} seats">
                    <span class="bar" style="height:{{ round($d['sales'] / $top * 100, 2) }}%;"></span>
                    <span class="tbd-tip"><b>{{ $d['day']->format('D, d M') }}</b><br>Sales {{ $taka($d['sales']) }}<br>Commission {{ $taka($d['commission']) }}<br>{{ $d['seats'] }} seats</span>
                </button>
            @endforeach
            </div>
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><polyline points="{{ $line }}" fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-linejoin="round" vector-effect="non-scaling-stroke"/></svg>
        </div>
        <div class="tbd-x"><span>{{ $days[0]['day']->format('d M') }}</span><span>{{ $days[15]['day']->format('d M') }}</span><span>{{ $days[29]['day']->format('d M') }}</span></div>
        <details class="mt-3"><summary style="font-size:12.5px; cursor:pointer;">Show as a table</summary>
            <div class="pb-std-off"><table class="tba-table mt-2" id="tbdDays" data-title="Daily Seat Sales"><thead><tr><th data-k="day">Day</th><th data-k="sales" data-num="money" data-sum>Sales</th><th data-k="commission" data-num="money" data-sum>Commission</th><th data-k="seats" data-num="int" data-sum>Seats</th></tr></thead><tbody>
                @foreach(array_reverse($days) as $d)@if($d['seats'])<tr><td>{{ $d['day']->format('d M Y') }}</td><td>৳{{ number_format($d['sales'], 2) }}</td><td>৳{{ number_format($d['commission'], 2) }}</td><td>{{ $d['seats'] }}</td></tr>@endif @endforeach
            </tbody></table></div><p class="text-muted mt-2 mb-0" style="font-size:12px;">Days without a sale are left out.</p></details>
    </div></div>
    <div class="tba-card"><h3><i class="fa-solid fa-chart-pie"></i> Trips by Status<span class="tba-total ms-auto">{{ number_format($counts['all']) }} trips</span></h3><div class="tba-pad tbd-donut">
        <div class="tbd-ring" style="background:conic-gradient({{ $ring }});"><div><strong>{{ $counts['open'] }}</strong><span>Open</span></div></div>
        <div class="tbd-legs">@foreach(array_keys($slices + ['boosted' => 1]) as $key)<a @if($can('admin.trips.list')) href="{{ route('admin.trips.list', ['tab' => $key]) }}" @endif><span class="tba-dot dot-{{ $key }}"></span>{{ $tabs[$key] }}<b>{{ $counts[$key] }}</b></a>@endforeach</div>
    </div></div>
</div>

<div class="tba-card"><h3><i class="fa-solid fa-compass"></i> Leaving Next <span class="tbd-pill"><span class="tba-dot dot-open"></span> {{ $leaving->count() }} shown</span>@if($can('admin.trips.list'))<a class="tba-more-link" href="{{ route('admin.trips.list', ['tab' => 'open']) }}">All open trips →</a>@endif</h3><div class="tba-pad">
    @if($leaving->isEmpty())<p class="text-center text-muted m-0 py-3">No live trips.</p>@else
    <div class="tbd-live">@foreach($leaving as $trip)<a @if($can('admin.trips.show')) href="{{ route('admin.trips.show', $trip->id) }}" @endif><div><strong>{{ $trip->title }}</strong><small>{{ $trip->from_place }} → {{ $trip->destination }}</small><small>{{ $trip->user?->name }}</small></div><div><strong>{{ $trip->seats_booked }}/{{ $trip->seats_total }}</strong><small>{{ $trip->departs_at->timezone(site_tz())->format('d M, h:i A') }}</small></div></a>@endforeach</div>@endif
</div></div>

<div class="tbd-row">
    <div class="tba-card"><h3><i class="fa-solid fa-ticket"></i> Latest Seat Bookings @if($can('admin.trips.bookings'))<a class="tba-more-link" href="{{ route('admin.trips.bookings') }}">All bookings →</a>@endif</h3><div class="table-responsive"><table class="tba-table"><thead><tr><th data-k="booking">Booking</th><th data-k="date">Date</th><th data-k="trip">Trip</th><th data-k="passenger">Passenger</th><th data-k="seats" data-num="int">Seats</th><th data-k="total" data-num="money">Total</th><th data-k="status">Status</th></tr></thead><tbody>
        @forelse($recent as $b)<tr>
            <td>{{ $b->reference }}</td><td data-sort="{{ $b->created_at->timestamp }}">{{ $b->created_at->timezone(site_tz())->format('d M, h:i A') }}</td>
            <td><a class="tba-clip" href="{{ route('admin.trips.show', $b->trip_post_id) }}" title="{{ $b->trip->title }}">{{ $b->trip->title }}</a></td><td>{{ $b->passenger_name }}</td><td>{{ $b->seats }}</td>
            <td>৳{{ number_format($b->total_amount, 2) }}</td><td><x-trips.admin-tag :status="$b->status" /></td>
        </tr>@empty<tr><td colspan="7" class="text-center text-muted py-4">No bookings yet.</td></tr>@endforelse
    </tbody></table></div></div>
    <div class="tba-card"><h3><i class="fa-solid fa-trophy"></i> Top Organizers @if($can('admin.trips.organizers'))<a class="tba-more-link" href="{{ route('admin.trips.organizers') }}">All organizers →</a>@endif</h3><div class="table-responsive"><table class="tba-table"><thead><tr><th data-k="organizer">Organizer</th><th data-k="seats" data-num="int">Seats</th><th data-k="sales" data-num="money">Sales</th><th data-k="commission" data-num="money">Commission</th></tr></thead><tbody>
        @forelse($top_organizers as $o)<tr><td><a href="{{ route('admin.trips.organizers', ['search' => $o->organizer?->email]) }}">{{ $o->organizer?->name }}</a></td><td>{{ $o->seats }}</td><td>{{ $taka($o->sales) }}</td><td class="m-paid">{{ $taka($o->commission) }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-4">No sales yet.</td></tr>@endforelse
    </tbody></table></div></div>
</div>
@endsection
