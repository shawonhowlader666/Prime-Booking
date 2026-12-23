@extends('admin.trips.layout')
@section('trip_title', 'Trip Board Dashboard')

@php
    $peak  = max(1, max(array_column($days, 'sales')));
    // A clean top for the axis: 1, 2 or 5 times a power of ten.
    $power = 10 ** floor(log10($peak));
    $top   = collect([1, 2, 5, 10])->map(fn ($n) => $n * $power)->first(fn ($n) => $n >= $peak);
    $todo  = [
        ['Trips to approve', $counts['waiting'], route('admin.trips.list', ['tab' => 'waiting']), 'fa-hourglass-half'],
        ['Refunds to send', $money['refunds'], route('admin.trips.payments', ['status' => 'refund_due']), 'fa-rotate-left'],
        ['Withdrawals to pay', $money['payouts'], route('admin.trips.payouts'), 'fa-money-bill-transfer'],
        ['Reports to read', $money['reports'], route('admin.trips.feedback'), 'fa-flag'],
    ];
@endphp

@section('trip')
<style>
    .tbd-todo { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:16px; }
    .tbd-todo a { display:flex; align-items:center; gap:12px; background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:14px 16px; color:#334155; font-size:13px; font-weight:600; text-decoration:none; }
    .tbd-todo a:hover { border-color:#94a3b8; }
    .tbd-todo a.due { background:#fffbeb; border-color:#fcd34d; color:#78350f; }
    .tbd-todo strong { font-size:22px; font-variant-numeric:tabular-nums; margin-left:auto; }
    .tbd-wait { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:14px; }
    .tbd-item { position:relative; border-radius:16px; padding:3px; overflow:hidden; isolation:isolate; background:#e2e8f0; }
    .tbd-item::before { content:''; position:absolute; z-index:-1; width:900px; height:900px; top:50%; left:50%; margin:-450px 0 0 -450px; background:conic-gradient(transparent 0 200deg, rgba(16,185,129,.65) 275deg, #059669 325deg, #f59e0b 345deg, #fcd34d 353deg, #10b981); animation:tba-run 4s linear infinite; }
    .tbd-in { background:#fdfbe9; border-radius:13px; padding:14px; height:100%; display:flex; flex-direction:column; gap:12px; }
    .tbd-in h4 { font-size:14.5px; font-weight:700; margin:0 0 3px; color:#0f172a; overflow-wrap:anywhere; }
    .tbd-in small { color:#5b6472; font-size:12.5px; display:block; }
    .tbd-chart { position:relative; display:flex; align-items:flex-end; gap:2px; height:190px; margin:8px 0 0 52px; border-bottom:1px solid #cbd5e1; background:linear-gradient(#edf2f7,#edf2f7) 0 0/100% 1px no-repeat, linear-gradient(#edf2f7,#edf2f7) 0 50%/100% 1px no-repeat; }
    .tbd-chart .y { position:absolute; right:100%; margin-right:8px; font-size:11.5px; color:#64748b; transform:translateY(-50%); white-space:nowrap; }
    .tbd-col { flex:1 1 0; height:100%; display:flex; align-items:flex-end; justify-content:center; border:0; padding:0; background:none; position:relative; }
    .tbd-col span.bar { width:100%; max-width:24px; background:#2563eb; border-radius:4px 4px 0 0; }
    .tbd-col:hover, .tbd-col:focus-visible { background:#f1f5f9; outline:none; }
    .tbd-tip { display:none; position:absolute; z-index:5; bottom:calc(100% - 40px); left:50%; transform:translateX(-50%); background:#0f172a; color:#fff; font-size:12px; line-height:1.5; border-radius:6px; padding:7px 10px; white-space:nowrap; text-align:left; pointer-events:none; }
    .tbd-col:nth-of-type(-n+6) .tbd-tip { left:0; transform:none; } .tbd-col:nth-last-of-type(-n+6) .tbd-tip { left:auto; right:0; transform:none; }
    .tbd-col:hover .tbd-tip, .tbd-col:focus-visible .tbd-tip { display:block; }
    .tbd-x { display:flex; justify-content:space-between; margin:6px 0 0 52px; font-size:11.5px; color:#64748b; }
    @media (max-width:900px) { .tbd-todo { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (prefers-reduced-motion:reduce) { .tbd-item::before { animation:none; } }
</style>

<div class="tbd-todo">
    @foreach($todo as [$label, $count, $url, $icon])
        <a class="{{ $count ? 'due' : '' }}" href="{{ $url }}"><i class="fa-solid {{ $icon }}"></i> {{ $label }} <strong>{{ $count }}</strong></a>
    @endforeach
</div>

<div class="tba-stats">
    <div><strong>৳{{ number_format($money['sales']) }}</strong>seat sales</div>
    <div><strong>৳{{ number_format($money['commission']) }}</strong>our commission</div>
    <div><strong>৳{{ number_format($money['boosts']) }}</strong>boost income</div>
    <div><strong>{{ number_format($money['seats']) }}</strong>seats sold</div>
</div>

<nav class="tba-tabs" aria-label="Trips by status">
    @foreach($tabs as $key => $label)<a href="{{ route('admin.trips.list', ['tab' => $key]) }}">{{ $label }} <b>({{ $counts[$key] }})</b></a>@endforeach
</nav>

@if($waiting->isNotEmpty())
<div class="tba-card"><h3>Waiting for your approval</h3><div class="tba-pad tbd-wait">
    @foreach($waiting as $trip)
        <article class="tbd-item"><div class="tbd-in">
            <div style="display:flex; gap:12px;">
                @if($trip->bannerUrl())<img class="tba-thumb" style="flex:0 0 auto;" src="{{ $trip->bannerUrl() }}" alt="">@else<span class="tba-thumb" style="flex:0 0 auto;"><i class="fa-solid {{ $trip->typeIcon() }}"></i></span>@endif
                <div style="min-width:0;"><h4>{{ $trip->title }}</h4><small>{{ $trip->from_place }} → {{ $trip->destination }}</small><small>{{ $trip->departs_at->timezone(site_tz())->format('d M Y, h:i A') }}</small></div>
            </div>
            <small>{{ $trip->seats_total }} seats, ৳{{ number_format($trip->price_per_seat) }} each, by {{ $trip->user?->name }}</small>
            @if($trip->mentionsContact())<div><span class="tba-tag red"><i class="fa-solid fa-triangle-exclamation"></i> Phone or link in text</span></div>@endif
            <div style="display:flex; gap:8px; margin-top:auto;">
                <form method="post" action="{{ route('admin.trips.approve', $trip->id) }}" style="flex:1;">@csrf<button class="btn btn-success btn-sm w-100">Approve</button></form>
                <a class="btn btn-light border btn-sm" href="{{ route('admin.trips.edit', $trip->id) }}">Edit</a>
                <a class="btn btn-primary btn-sm" href="{{ route('admin.trips.show', $trip->id) }}">Check</a>
            </div>
        </div></article>
    @endforeach
</div></div>
@endif

<div class="tba-card"><h3>Seat sales per day, last 30 days (৳)</h3><div class="tba-pad">
    <div class="tbd-chart">
        <span class="y" style="top:0;">{{ number_format($top) }}</span><span class="y" style="top:50%;">{{ number_format($top / 2) }}</span><span class="y" style="top:100%;">0</span>
        @foreach($days as $d)
            <button type="button" class="tbd-col" aria-label="{{ $d['day']->format('d M') }}: ৳{{ number_format($d['sales']) }}, {{ $d['seats'] }} seats">
                <span class="bar" style="height:{{ round($d['sales'] / $top * 100, 2) }}%;"></span>
                <span class="tbd-tip"><b>{{ $d['day']->format('D, d M') }}</b><br>Sales ৳{{ number_format($d['sales']) }}<br>Commission ৳{{ number_format($d['commission']) }}<br>{{ $d['seats'] }} seats</span>
            </button>
        @endforeach
    </div>
    <div class="tbd-x"><span>{{ $days[0]['day']->format('d M') }}</span><span>{{ $days[15]['day']->format('d M') }}</span><span>{{ $days[29]['day']->format('d M') }}</span></div>
    <details class="mt-3"><summary style="font-size:13px; cursor:pointer;">Show as a table</summary>
        <table class="tba-table mt-2"><thead><tr><th>Day</th><th>Sales</th><th>Commission</th><th>Seats</th></tr></thead><tbody>
            @foreach(array_reverse($days) as $d)@if($d['seats'])<tr><td>{{ $d['day']->format('d M Y') }}</td><td>৳{{ number_format($d['sales'], 2) }}</td><td>৳{{ number_format($d['commission'], 2) }}</td><td>{{ $d['seats'] }}</td></tr>@endif @endforeach
        </tbody></table><p class="text-muted mt-2 mb-0" style="font-size:12.5px;">Days without a sale are left out.</p></details>
</div></div>

<div class="row g-3">
    <div class="col-xl-8"><div class="tba-card"><h3>Latest seat bookings</h3><div class="table-responsive"><table class="tba-table"><tbody>
        @forelse($recent as $b)<tr>
            <td>{{ $b->reference }}<small>{{ $b->created_at->timezone(site_tz())->format('d M, h:i A') }}</small></td>
            <td><a href="{{ route('admin.trips.show', $b->trip_post_id) }}">{{ $b->trip->title }}</a><small>{{ $b->passenger_name }}, {{ $b->seats }} seat(s)</small></td>
            <td>৳{{ number_format($b->total_amount, 2) }}</td><td><x-trips.admin-tag :status="$b->status" /></td>
        </tr>@empty<tr><td class="text-center text-muted py-4">No bookings yet.</td></tr>@endforelse
    </tbody></table></div></div></div>
    <div class="col-xl-4">
        <div class="tba-card"><h3>Leaving next</h3><div class="table-responsive"><table class="tba-table"><tbody>
            @forelse($leaving as $trip)<tr><td><a href="{{ route('admin.trips.show', $trip->id) }}">{{ $trip->title }}</a><small>{{ $trip->departs_at->timezone(site_tz())->format('d M, h:i A') }}</small></td><td style="white-space:nowrap;">{{ $trip->seats_booked }}/{{ $trip->seats_total }}</td></tr>@empty<tr><td class="text-center text-muted py-4">No live trips.</td></tr>@endforelse
        </tbody></table></div></div>
        <div class="tba-card"><h3>Top organizers</h3><div class="table-responsive"><table class="tba-table"><tbody>
            @forelse($top_organizers as $o)<tr><td><a href="{{ route('admin.trips.organizers', ['search' => $o->organizer?->email]) }}">{{ $o->organizer?->name }}</a><small>{{ $o->seats }} seats</small></td><td>৳{{ number_format((float) $o->sales) }}<small>commission ৳{{ number_format((float) $o->commission) }}</small></td></tr>@empty<tr><td class="text-center text-muted py-4">No sales yet.</td></tr>@endforelse
        </tbody></table></div></div>
    </div>
</div>
@endsection
