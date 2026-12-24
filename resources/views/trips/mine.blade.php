@extends('trips.layout')

@section('title', __('My trips') . ' | Prime Booking')

@php $boost = \App\Services\Trips\TripSettings::boostEnabled() && $gateways; @endphp

@section('trip')
<div style="padding-top:26px;">
    <div class="tb-bar" style="margin-top:0;">
        <h1 style="font-size:27px; margin:0;">{{ __('My trips') }}</h1>
        <div style="display:flex; gap:8px;"><a class="tb-btn tb-btn-line" href="{{ route('trip-board.index') }}">{{ __('Trip Board') }}</a><a class="tb-btn tb-btn-main" href="{{ route('trip-board.create') }}"><i class="fa-solid fa-plus"></i> {{ __('Post a trip') }}</a></div>
    </div>
    <nav class="tb-chips" style="margin-bottom:22px;">
        @foreach(['trips' => __('Trips I posted'), 'passengers' => __('My passengers'), 'bookings' => __('Seats I booked'), 'wallet' => __('Earnings'), 'profile' => __('Public profile')] as $key => $label)
            <a class="tb-chip {{ $tab === $key ? 'on' : '' }}" href="{{ route('trip-board.mine', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}@if(! empty($counts[$key])) ({{ $counts[$key] }})@endif</a>
        @endforeach
    </nav>
    @if($wallet['owes'] > 0)
        <div class="tb-note">{{ __('You owe ৳:amount commission for seats paid to you directly.', ['amount' => number_format($wallet['owes'], 2)]) }} <a href="{{ route('trip-board.mine', ['tab' => 'wallet']) }}" style="color:#78350f; text-decoration:underline;">{{ __('Pay it') }}</a></div>
    @endif

    @if($tab === 'trips')
        @forelse($rows as $trip)
            <x-trips.card :trip="$trip" :manage="true">
                @if($trip->admin_note)<div class="tb-note bad" style="margin:14px 0 0;">{{ $trip->admin_note }}</div>@endif
                <div class="tb-manage">
                    <a class="tb-btn tb-btn-line tb-btn-sm" href="{{ route('trip-board.create', ['copy' => $trip->id]) }}"><i class="fa-regular fa-copy"></i> {{ __('Post again') }}</a>
                    @if($trip->seats_booked > 0)<a class="tb-btn tb-btn-line tb-btn-sm" href="{{ route('trip-board.passengers', $trip->id) }}"><i class="fa-solid fa-file-csv"></i> {{ __('Passenger list') }}</a><a class="tb-btn tb-btn-line tb-btn-sm" href="{{ route('trip-board.checkin', $trip->id) }}"><i class="fa-solid fa-qrcode"></i> {{ __('Check tickets') }}</a>@endif
                    @if(in_array($trip->status, ['approved', 'hidden'], true) && ! $trip->hasDeparted() && ! $trip->hidden_by_admin)
                        <form method="post" action="{{ route('trip-board.visibility', $trip->id) }}">@csrf<button class="tb-btn tb-btn-line tb-btn-sm"><i class="fa-solid {{ $trip->status === 'hidden' ? 'fa-eye' : 'fa-eye-slash' }}"></i> {{ $trip->status === 'hidden' ? __('Show on board') : __('Hide from board') }}</button></form>
                    @endif
                    @if($trip->isEditable())
                        <details><summary class="tb-btn tb-btn-line tb-btn-sm"><i class="fa-solid fa-chair"></i> {{ __('Change seats') }}</summary>
                            <form class="tb-pop" method="post" action="{{ route('trip-board.seats', $trip->id) }}">@csrf
                                <div><label for="s{{ $trip->id }}">{{ __('Total seats for sale') }}</label><input class="tb-input" id="s{{ $trip->id }}" type="number" name="seats_total" min="{{ max(1, $trip->seats_booked) }}" max="500" value="{{ $trip->seats_total }}" required></div>
                                <button class="tb-btn tb-btn-main">{{ __('Save') }}</button>
                                <p class="tb-help" style="flex-basis:100%; margin:0;">{{ __('Sold a seat outside the site? Lower the total here.') }}</p>
                            </form>
                        </details>
                        @if($boost && $trip->acceptsBookings())
                            <details><summary class="tb-btn tb-btn-gold tb-btn-sm"><i class="fa-solid fa-bolt"></i> {{ $trip->isBoosted() ? __('Boosted until :date', ['date' => $trip->boosted_until->timezone(site_tz())->format('d M, h:i A')]) : __('Show first') }}</summary>
                                <form class="tb-pop" method="post" action="{{ route('trip-board.boost', $trip->id) }}">@csrf
                                    <div><label for="d{{ $trip->id }}">{{ __('Days (৳:price a day)', ['price' => number_format(\App\Services\Trips\TripSettings::boostPrice())]) }}</label><input class="tb-input" id="d{{ $trip->id }}" type="number" name="days" min="1" max="{{ \App\Services\Trips\TripSettings::boostMaxDays() }}" value="3" required></div>
                                    <div><label for="g{{ $trip->id }}">{{ __('Pay with') }}</label><select class="tb-input" id="g{{ $trip->id }}" name="gateway">@foreach($gateways as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
                                    <button class="tb-btn tb-btn-main">{{ __('Pay and boost') }}</button>
                                </form>
                            </details>
                        @endif
                        <details><summary class="tb-btn tb-btn-red tb-btn-sm">{{ __('Cancel trip') }}</summary>
                            <form class="tb-pop" method="post" action="{{ route('trip-board.cancel', $trip->id) }}">@csrf
                                <div><label for="c{{ $trip->id }}">{{ __('Reason (passengers will see it)') }}</label><input class="tb-input" id="c{{ $trip->id }}" name="reason" minlength="3" maxlength="250" required></div>
                                <button class="tb-btn tb-btn-red">{{ __('Cancel trip') }}</button>
                                <p class="tb-help" style="flex-basis:100%; margin:0;">{{ __('All bookings are cancelled and paid seats are refunded. This cannot be undone.') }}</p>
                            </form>
                        </details>
                    @endif
                </div>
            </x-trips.card>
        @empty
            <div class="tb-empty"><i class="fa-solid fa-sailboat"></i><h3>{{ __('You have not posted a trip yet') }}</h3><p>{{ __('Add the route, seats and price. Passengers book from the board.') }}</p><a class="tb-btn tb-btn-main" href="{{ route('trip-board.create') }}">{{ __('Post a trip') }}</a></div>
        @endforelse

    @elseif($tab === 'passengers')
        <section class="tb-panel">
            @forelse($rows as $b)
                <div class="tb-row">
                    <div>
                        <strong>{{ $b->passenger_name }}</strong> <x-trips.status :status="$b->status" /> <span class="tb-tag gray">{{ $b->payment_method === 'online' ? __('Paid online') : __('Pays you') }}</span>@if($b->checked_in_at) <span class="tb-tag blue">{{ __('On board') }}</span>@endif
                        <p>{{ $b->trip->title }}, {{ $b->trip->departs_at->timezone(site_tz())->format('d M Y') }}</p>
                        <p>{{ __(':count seats', ['count' => $b->seats]) }}, ৳{{ number_format($b->total_amount, 2) }} ({{ __('you keep') }} ৳{{ number_format($b->organizer_amount, 2) }}) · {{ $b->reference }}@if($b->isConfirmed()) · <a href="{{ tel_href($b->passenger_phone) }}" style="color:#047857;">{{ $b->passenger_phone }}</a>@endif</p>
                        @if($b->note)<p>{{ __('Note') }}: {{ $b->note }}</p>@endif
                        @if($b->review)<p style="color:#b45309;">{{ str_repeat('★', $b->review->rating) }} {{ $b->review->comment }}</p>@endif
                    </div>
                    <div class="tb-actions">
                        @if($b->status === 'requested')
                            <form method="post" action="{{ route('trip-board.booking.accept', $b->reference) }}">@csrf<button class="tb-btn tb-btn-main tb-btn-sm">{{ __('Accept') }}</button></form>
                        @endif
                        @if($b->isCancellable())
                            <form method="post" action="{{ route('trip-board.booking.decline', $b->reference) }}" onsubmit="return confirm(@js(__('Cancel this passenger\'s seats?')))">@csrf<button class="tb-btn tb-btn-red tb-btn-sm">{{ $b->status === 'requested' ? __('Decline') : __('Cancel seats') }}</button></form>
                        @endif
                    </div>
                </div>
            @empty
                <p style="margin:0;">{{ __('Nobody has booked your trips yet.') }}</p>
            @endforelse
        </section>

    @elseif($tab === 'bookings')
        <section class="tb-panel">
            @forelse($rows as $b)
                <div class="tb-row">
                    <div><strong>{{ $b->trip->title }}</strong> <x-trips.status :status="$b->status" /> @if(in_array($b->payment_status, ['refund_due', 'refunded'], true))<x-trips.status :status="$b->payment_status" />@endif
                        <p>{{ $b->trip->from_place }} → {{ $b->trip->destination }}, {{ $b->trip->departs_at->timezone(site_tz())->format('d M Y, h:i A') }}</p>
                        <p>{{ __(':count seats', ['count' => $b->seats]) }}, ৳{{ number_format($b->total_amount, 2) }} · {{ $b->reference }}</p></div>
                    @if($b->status === 'confirmed')<a class="tb-btn tb-btn-main tb-btn-sm" href="{{ $b->ticketUrl() }}"><i class="fa-solid fa-qrcode"></i> {{ __('Ticket') }}</a>@endif
                    <a class="tb-btn tb-btn-line tb-btn-sm" href="{{ route('trip-board.booking', $b->reference) }}">{{ $b->status === 'awaiting_payment' ? __('Pay now') : __('Open') }}</a>
                </div>
            @empty
                <p style="margin:0;">{{ __('You have not booked a seat yet.') }} <a href="{{ route('trip-board.index') }}" style="color:#047857; text-decoration:underline;">{{ __('See open trips') }}</a></p>
            @endforelse
        </section>

    @elseif($tab === 'wallet')
        <section class="tb-panel cream"><div class="tb-stats">
            <div><strong>৳{{ number_format($wallet['available'], 2) }}</strong>{{ __('can be withdrawn') }}</div>
            <div><strong>৳{{ number_format($wallet['upcoming'], 2) }}</strong>{{ __('from trips not departed yet') }}</div>
            <div><strong>৳{{ number_format($wallet['paid_out'], 2) }}</strong>{{ __('already paid to you') }}</div>
            <div><strong>৳{{ number_format($wallet['pending_payout'], 2) }}</strong>{{ __('withdrawal in progress') }}</div>
        </div></section>
        @if($wallet['owes'] > 0)
            <section class="tb-panel"><h2>{{ __('Pay commission') }}: ৳{{ number_format($wallet['owes'], 2) }}</h2>
                @if($gateways)
                <form method="post" action="{{ route('trip-board.commission') }}" style="display:flex; gap:10px; flex-wrap:wrap;">@csrf
                    <select class="tb-input" name="gateway" aria-label="{{ __('Pay with') }}" style="width:auto;">@foreach($gateways as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
                    <button class="tb-btn tb-btn-main">{{ __('Pay now') }}</button></form>
                @else<p style="margin:0;">{{ __('Online payment is not available right now.') }}</p>@endif
            </section>
        @endif
        @php $min = \App\Services\Trips\TripSettings::minPayout(); @endphp
        <section class="tb-panel"><h2>{{ __('Withdraw') }}</h2>
            @if($wallet['available'] >= $min)
                <form method="post" action="{{ route('trip-board.payout') }}" class="tb-grid">@csrf
                    <div><label for="wa">{{ __('Amount (৳)') }}</label><input class="tb-input" id="wa" type="number" step="0.01" name="amount" min="{{ $min }}" max="{{ $wallet['available'] }}" value="{{ old('amount', $wallet['available']) }}" required></div>
                    <div><label for="wm">{{ __('Send to') }}</label><select class="tb-input" id="wm" name="method">@foreach(\App\Models\TripPayout::METHODS as $key => $label)<option value="{{ $key }}" @selected(old('method') === $key)>{{ $label }}</option>@endforeach</select></div>
                    <div class="full"><label for="wd">{{ __('Account number and name') }}</label><input class="tb-input" id="wd" name="account_details" minlength="6" maxlength="200" value="{{ old('account_details') }}" required></div>
                    <div><button class="tb-btn tb-btn-main">{{ __('Request withdrawal') }}</button></div>
                </form>
            @else<p style="margin:0;">{{ __('You can withdraw from ৳:amount. Money is ready after the trip departs.', ['amount' => number_format($min)]) }}</p>@endif
        </section>
        @if($rows->isNotEmpty())
            <section class="tb-panel"><h2>{{ __('Withdrawals') }}</h2>
                @foreach($rows as $p)<div class="tb-row"><div><strong>৳{{ number_format($p->amount, 2) }}</strong> <span class="tb-tag {{ ['paid' => '', 'rejected' => 'red'][$p->status] ?? 'gold' }}">{{ __(['paid' => 'Paid', 'rejected' => 'Rejected'][$p->status] ?? 'In progress') }}</span><p>{{ \App\Models\TripPayout::METHODS[$p->method] ?? $p->method }}, {{ $p->account_details }}, {{ $p->created_at->timezone(site_tz())->format('d M Y') }}{{ $p->reference_number ? ' · ' . $p->reference_number : '' }}{{ $p->note ? ' · ' . $p->note : '' }}</p></div></div>@endforeach
            </section>
        @endif

    @else
        <section class="tb-panel"><h2>{{ __('What passengers see') }}</h2>
            <form method="post" enctype="multipart/form-data" action="{{ route('trip-board.profile') }}">@csrf
                <label for="about">{{ __('About you') }}</label><textarea class="tb-input" id="about" name="about" maxlength="1500" rows="5" placeholder="{{ __('How long you have run trips, where you go, how you travel') }}">{{ old('about', $organizer?->about) }}</textarea>
                <label for="pb" style="margin-top:14px;">{{ __('Banner image') }}</label><input class="tb-input" id="pb" type="file" name="banner" accept="image/jpeg,image/png,image/webp">
                @if($organizer?->banner)<img class="tb-banner" src="{{ media_url($organizer->banner) }}" alt="" style="margin-top:12px;">@endif
                <p class="tb-help">{{ __('Your name and photo come from your account.') }} <a href="{{ route('profile') }}" style="color:#047857; text-decoration:underline;">{{ __('Change them') }}</a></p>
                <div style="display:flex; gap:8px; margin-top:14px;"><button class="tb-btn tb-btn-main">{{ __('Save') }}</button>@if($organizer)<a class="tb-btn tb-btn-line" href="{{ route('trip-board.organizer', auth()->id()) }}">{{ __('View profile') }}</a>@endif</div>
            </form>
        </section>
    @endif

    @if($rows)<div class="d-flex justify-content-center mt-4">{{ $rows->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
