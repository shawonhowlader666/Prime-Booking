@extends('admin.trips.layout')
@section('trip_title', 'Trip Settings')

@section('trip')
<form method="post" action="{{ route('admin.trips.settings.save') }}">@csrf
    @php
        $switch = fn ($key, $label, $hint) => [$key, $label, $hint];
        $groups = [
            'Board' => [
                'switches' => [$switch('trips_enabled', 'Trip Board is open', 'Off: the page and menu disappear for everyone but admins.'), $switch('trips_require_approval', 'Check trips before they go live', 'Off: every new trip goes live at once.')],
                'selects'  => [['trips_order', 'Order after pinned and boosted trips', \App\Services\Trips\TripSettings::ORDERS], ['trips_beam', 'Running light on cards', \App\Services\Trips\TripSettings::BEAMS]],
                'numbers'  => [],
            ],
            'Commission and money' => [
                'switches' => [$switch('trips_allow_pay_organizer', 'Passengers may pay the organizer directly', 'The organizer then owes us the commission.')],
                'selects'  => [],
                'numbers'  => [['trips_commission', 'Default commission (%)', '0.01'], ['trips_max_due', 'Commission an organizer may owe before posting stops (৳)', '1'], ['trips_min_payout', 'Smallest withdrawal (৳)', '1'], ['trips_hold_minutes', 'Minutes a seat is held for online payment', '1'], ['trips_free_cancel_hours', 'Passenger can cancel a paid seat until (hours before)', '1']],
            ],
            'Boost (pay to show first)' => [
                'switches' => [$switch('trips_boost_enabled', 'Sell boosts', 'Organizers pay per day to show above other trips.')],
                'selects'  => [],
                'numbers'  => [['trips_boost_price', 'Price per day (৳)', '1'], ['trips_boost_max_days', 'Most days in one purchase', '1']],
            ],
            'Messages' => [
                'switches' => [$switch('trips_sms', 'Text messages', $smsReady ? 'Confirmed, cancelled, changed and refunded bookings, and new requests for the organizer.' : 'The SMS gateway is not set up yet (Settings, SMS Gateway). Messages start by themselves once its API key is saved.'), $switch('trips_reminder', 'Reminder before the trip', 'In the last 24 hours before departure, between 9 am and 9 pm: passengers get their ticket again, the organizer gets the check-in list.')],
                'selects'  => [],
                'numbers'  => [],
            ],
        ];
    @endphp
    @php $icons = ['Board' => 'fa-sailboat', 'Commission and money' => 'fa-bangladeshi-taka-sign', 'Boost (pay to show first)' => 'fa-rocket', 'Messages' => 'fa-comment-sms']; @endphp
    <div class="tbd-row is-even" style="align-items:start;">
    @foreach($groups as $title => $group)
        <div class="tba-card"><h3><i class="fa-solid {{ $icons[$title] }}"></i> {{ $title }}</h3><div class="tba-pad"><div class="row g-3">
            @foreach($group['switches'] as [$key, $label, $hint])<div class="col-12"><label class="tba-check"><input type="checkbox" name="{{ $key }}" value="1" @checked($s[$key] === '1')><span><strong>{{ $label }}</strong><br><small class="text-muted">{{ $hint }}</small></span></label></div>@endforeach
            @foreach($group['selects'] as [$key, $label, $options])<div class="col-md-6"><label class="form-label" for="{{ $key }}">{{ $label }}</label><select class="form-select" id="{{ $key }}" name="{{ $key }}">@foreach($options as $value => $text)<option value="{{ $value }}" @selected(old($key, $s[$key]) === $value)>{{ $text }}</option>@endforeach</select></div>@endforeach
            @foreach($group['numbers'] as [$key, $label, $step])<div class="col-md-6"><label class="form-label" for="{{ $key }}">{{ $label }}</label><input class="form-control" id="{{ $key }}" type="number" min="0" step="{{ $step }}" name="{{ $key }}" value="{{ old($key, $s[$key]) }}" required></div>@endforeach
        </div></div></div>
    @endforeach
    </div>
    <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save settings</button>
</form>
@if($messages->isNotEmpty())
<div class="tba-card" style="margin-top:16px;"><h3><i class="fa-solid fa-comment-sms"></i> Last text messages</h3><div class="table-responsive"><table class="tba-table">
    <thead><tr><th data-k="time">Time</th><th data-k="to">To</th><th data-k="message">Message</th><th data-k="status">Status</th></tr></thead>
    <tbody>@foreach($messages as $m)<tr><td style="white-space:nowrap;">{{ $m->created_at->timezone(site_tz())->format('d M, h:i A') }}</td><td>{{ $m->phone }}</td><td><span class="tba-wrap" style="max-width:640px;">{{ $m->message }}</span></td>
        <td>{{ ucfirst($m->status) }}@if($m->status !== 'sent' && $m->answer)<small>{{ $m->answer }}</small>@endif</td></tr>@endforeach</tbody>
</table></div></div>
@endif
@endsection
