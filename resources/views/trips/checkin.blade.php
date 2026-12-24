@extends('trips.layout')

@section('title', __('Check tickets') . ' | Prime Booking')
@section('robots', 'noindex, nofollow')

@php $seats = $rows->sum('seats'); $on = $rows->whereNotNull('checked_in_at')->sum('seats'); @endphp

@section('trip')
<div class="ck" id="ck" data-url="{{ route('trip-board.checkin.save', $trip->id) }}" data-token="{{ csrf_token() }}" data-jsqr="{{ asset('js/vendor/jsqr-1.4.0.min.js') }}"
     data-nocam="{{ __('The camera could not be opened. Allow it for this site, or type the booking number.') }}" data-neterr="{{ __('No answer from the site. Check the internet and try again.') }}">
    <p><a href="{{ route('trip-board.mine') }}" style="color:#047857; font-weight:600;"><i class="fa-solid fa-arrow-left"></i> {{ __('My trips') }}</a></p>
    <h1>{{ __('Check tickets') }}</h1>
    <p class="ck-trip">{{ $trip->title }}, {{ $trip->departs_at->timezone(site_tz())->format('d M Y, h:i A') }}</p>

    <section class="tb-panel">
        <div class="ck-count"><strong><span id="ckOn">{{ $on }}</span> / {{ $seats }}</strong> {{ __('seats on board') }}</div>
        <div class="tb-meter" aria-hidden="true"><span id="ckBar" data-all="{{ $seats }}" style="width:{{ $seats ? round($on / $seats * 100) : 0 }}%"></span></div>
        <div id="ckCam" hidden><video id="ckVideo" playsinline muted></video><span aria-hidden="true"></span></div>
        <button type="button" class="tb-btn tb-btn-main w-100" id="ckScan" data-stop="{{ __('Stop camera') }}"><i class="fa-solid fa-qrcode"></i> <span>{{ __('Scan a ticket') }}</span></button>
        <form id="ckForm" method="post" action="{{ route('trip-board.checkin.save', $trip->id) }}">@csrf
            <input class="tb-input" name="code" maxlength="300" required autocomplete="off" autocapitalize="characters" placeholder="TRB..." aria-label="{{ __('Booking no.') }}"><button class="tb-btn tb-btn-dark">{{ __('Check') }}</button></form>
        <div id="ckMsg" role="status" aria-live="assertive"></div>
    </section>

    <section class="tb-panel">
        @forelse($rows as $b)
            <div class="tb-row" data-row="{{ $b->id }}" data-seats="{{ $b->seats }}">
                <div><strong>{{ $b->passenger_name }}</strong> <span class="tb-tag gray">{{ __(':count seats', ['count' => $b->seats]) }}</span>
                    @if($b->payment_method === 'pay_organizer')<span class="tb-tag gold">{{ __('Collect') }} ৳{{ number_format($b->total_amount) }}</span>@endif
                    <p><a href="{{ tel_href($b->passenger_phone) }}" style="color:#047857;">{{ $b->passenger_phone }}</a> · {{ $b->reference }}</p>@if($b->note)<p>{{ __('Note') }}: {{ $b->note }}</p>@endif</div>
                <form method="post" action="{{ route('trip-board.checkin.save', $trip->id) }}">@csrf<input type="hidden" name="code" value="{{ $b->ticket_code }}">
                    @if($b->checked_in_at)<input type="hidden" name="undo" value="1"><span class="tb-tag"><i class="fa-solid fa-check"></i> {{ $b->checked_in_at->timezone(site_tz())->format('h:i A') }}</span> <button class="ck-undo">{{ __('Undo') }}</button>
                    @else<button class="tb-btn tb-btn-line tb-btn-sm">{{ __('Check in') }}</button>@endif</form>
            </div>
        @empty
            <p style="margin:0;">{{ __('No confirmed passengers yet.') }}</p>
        @endforelse
    </section>
</div>
<script src="{{ asset('js/ticket-scan.js') }}?v={{ @filemtime(public_path('js/ticket-scan.js')) }}" defer></script>
@endsection
