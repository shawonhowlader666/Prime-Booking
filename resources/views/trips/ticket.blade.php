@extends('trips.layout')

@section('title', __('Ticket') . ' ' . $booking->reference . ' | Prime Booking')
@section('robots', 'noindex, nofollow')

@php
    $valid = $booking->isConfirmed();
    $due   = $booking->payment_method === \App\Models\TripBooking::PAY_ORGANIZER;
    $leave = $trip->departs_at->timezone(site_tz());
@endphp

@section('trip')
<div class="tk-page">
    <article class="tk {{ $valid ? '' : 'off' }}">
        <header>
            <div><small>{{ __('Boat ticket') }}</small><h1>{{ $trip->title }}</h1></div>
            <span class="tk-state {{ $valid ? ($booking->checked_in_at ? 'used' : '') : 'bad' }}">{{ $valid ? ($booking->checked_in_at ? __('On board') : __('Valid')) : __('Not valid') }}</span>
        </header>
        <div class="tk-route"><div><small>{{ __('From') }}</small><strong>{{ $trip->from_place }}</strong></div><i class="fa-solid fa-ship" aria-hidden="true"></i><div><small>{{ __('To') }}</small><strong>{{ $trip->destination }}</strong></div></div>
        <dl>
            <div><dt>{{ __('Date') }}</dt><dd>{{ $leave->format('D, d M Y') }}</dd></div>
            <div><dt>{{ __('Time') }}</dt><dd>{{ $leave->format('h:i A') }}</dd></div>
            <div><dt>{{ __('Passenger') }}</dt><dd>{{ $booking->passenger_name }}</dd></div>
            <div><dt>{{ __('Seats') }}</dt><dd>{{ $booking->seats }}</dd></div>
            @if($trip->meeting_point)<div class="wide"><dt>{{ __('Meet at') }}</dt><dd>{{ $trip->meeting_point }}</dd></div>@endif
            <div><dt>{{ __('Organizer') }}</dt><dd>{{ $trip->user?->name }}@if($valid)<br><a href="{{ tel_href($trip->contact_phone) }}">{{ $trip->contact_phone }}</a>@endif</dd></div>
            <div><dt>{{ $due ? __('Pay the organizer') : __('Paid online') }}</dt><dd>৳{{ number_format($booking->total_amount, 2) }}</dd></div>
        </dl>
        <div class="tk-code">
            @if($valid)
                <div id="tkQr" data-text="{{ $booking->ticketUrl() }}" role="img" aria-label="{{ __('QR code of this ticket') }}"></div>
                <strong>{{ $booking->reference }}</strong>
                <p>{{ $booking->checked_in_at ? __('Checked in at :time.', ['time' => $booking->checked_in_at->timezone(site_tz())->format('d M, h:i A')]) : __('Show this code to the organizer when you board.') }}</p>
            @else
                <strong>{{ $booking->reference }}</strong>
                <p>{{ in_array($booking->status, ['awaiting_payment', 'requested'], true) ? __('The booking is not confirmed yet. The code appears here once it is.') : __('This booking was cancelled or has expired.') }}</p>
            @endif
        </div>
    </article>

    @if($mayCheck)
        <div class="tk-actions">
            @if($valid)<form method="post" action="{{ route('trip-board.checkin.save', $trip->id) }}">@csrf<input type="hidden" name="code" value="{{ $booking->ticket_code }}">
                @if($booking->checked_in_at)<input type="hidden" name="undo" value="1"><button class="tb-btn tb-btn-line w-100">{{ __('Undo check-in') }}</button>
                @else<button class="tb-btn tb-btn-main w-100"><i class="fa-solid fa-check"></i> {{ __('Check in :count seat(s)', ['count' => $booking->seats]) }}</button>@endif</form>@endif
            <a class="tb-btn tb-btn-line" href="{{ route('trip-board.checkin', $trip->id) }}">{{ __('Passenger list') }}</a>
        </div>
    @elseif($valid)
        <div class="tk-actions">
            <button type="button" class="tb-btn tb-btn-main" onclick="window.print()"><i class="fa-solid fa-download"></i> {{ __('Print or save as PDF') }}</button>
            <a class="tb-btn tb-btn-line" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode($trip->title . ', ' . $leave->format('d M Y, h:i A') . "\n" . $booking->ticketUrl()) }}"><i class="fa-brands fa-whatsapp"></i> {{ __('Send to the traveller') }}</a>
        </div>
    @endif
</div>
@if($valid)
<script src="{{ asset('js/vendor/qrcode-generator-1.4.4.min.js') }}"></script>
<script>
(function () {
    const box = document.getElementById('tkQr'), qr = qrcode(0, 'M');
    qr.addData(box.dataset.text); qr.make();
    box.innerHTML = qr.createSvgTag({cellSize: 6, margin: 0, scalable: true});
})();
</script>
@endif
@endsection
