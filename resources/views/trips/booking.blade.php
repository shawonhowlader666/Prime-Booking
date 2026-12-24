@extends('trips.layout')

@section('title', $booking->reference . ' | Prime Booking')

@php $trip = $booking->trip; $mine = auth()->id() === $booking->user_id; @endphp

@section('trip')
<div style="padding-top:26px; max-width:760px; margin:0 auto;">
    <p><a href="{{ route('trip-board.mine', ['tab' => $mine ? 'bookings' : 'passengers']) }}" style="color:#047857; font-weight:600;"><i class="fa-solid fa-arrow-left"></i> {{ __('My trips') }}</a></p>
    <section class="tb-panel cream">
        <div class="tb-tags"><x-trips.status :status="$booking->status" /><x-trips.status :status="$booking->payment_status" /></div>
        <h1 style="font-size:24px; margin:10px 0 6px; overflow-wrap:anywhere;">{{ $trip->title }}</h1>
        <div class="tb-route">{{ $trip->from_place }} <i class="fa-solid fa-arrow-right"></i> {{ $trip->destination }}</div>
        <ul class="tb-facts">
            <li><b><i class="fa-solid fa-ticket"></i> {{ __('Booking no.') }}</b>:<span>{{ $booking->reference }}</span></li>
            <li><b><i class="fa-solid fa-calendar-day"></i> {{ __('Departure') }}</b>:<span>{{ $trip->departs_at->timezone(site_tz())->format('d M Y, h:i A') }}</span></li>
            <li><b><i class="fa-solid fa-user"></i> {{ __('Passenger') }}</b>:<span>{{ $booking->passenger_name }}</span></li>
            <li><b><i class="fa-solid fa-chair"></i> {{ __('Seats') }}</b>:<span>{{ $booking->seats }}</span></li>
            @if($trip->meeting_point)<li class="wide"><b><i class="fa-solid fa-location-dot"></i> {{ __('Meet at') }}</b>:<span>{{ $trip->meeting_point }}</span></li>@endif
            @if($booking->isConfirmed())<li class="wide"><b><i class="fa-solid fa-phone"></i> {{ $mine ? __('Organizer') : __('Phone') }}</b>:<span>@if($mine){{ $trip->user->name }}, <a href="{{ tel_href($trip->contact_phone) }}" style="color:#047857;">{{ $trip->contact_phone }}</a>@else<a href="{{ tel_href($booking->passenger_phone) }}" style="color:#047857;">{{ $booking->passenger_phone }}</a>@endif</span></li>@endif
        </ul>
        @if($booking->isConfirmed())<a class="tb-btn tb-btn-main" style="margin-top:16px;" href="{{ $booking->ticketUrl() }}"><i class="fa-solid fa-qrcode"></i> {{ __('Open ticket') }}</a>@endif
    </section>
    <section class="tb-panel">
        <div class="tb-sum"><span>{{ __(':count seats', ['count' => $booking->seats]) }} × ৳{{ number_format($booking->price_per_seat, 2) }}</span><span>৳{{ number_format($booking->price_per_seat * $booking->seats, 2) }}</span></div>
        @if($booking->discount_amount + $booking->platform_discount_amount > 0)<div class="tb-sum"><span>{{ __('Discount') }}</span><span>-৳{{ number_format($booking->discount_amount + $booking->platform_discount_amount, 2) }}</span></div>@endif
        <div class="tb-sum total"><span>{{ __('Total') }}</span><span>৳{{ number_format($booking->total_amount, 2) }}</span></div>
        @if($booking->cancel_reason)<div class="tb-note bad" style="margin:14px 0 0;">{{ $booking->cancel_reason }}</div>@endif
        @if($booking->status === 'requested')<div class="tb-note" style="margin:14px 0 0;">{{ __('The organizer has until :time to confirm. Pay nothing before that.', ['time' => $booking->hold_expires_at->timezone(site_tz())->format('d M, h:i A')]) }}</div>@endif

        @if($mine && $booking->status === 'awaiting_payment')
            <div class="tb-note" style="margin:14px 0;">{{ __('Your seats are held until :time.', ['time' => $booking->hold_expires_at->timezone(site_tz())->format('h:i A')]) }}</div>
            <form method="post" action="{{ route('trip-board.booking.pay', $booking->reference) }}">@csrf
                @foreach($gateways as $key => $label)<label class="tb-opt"><input type="radio" name="gateway" value="{{ $key }}" @checked($loop->first)><span>{{ $label }}</span></label>@endforeach
                <button class="tb-btn tb-btn-main w-100">{{ __('Pay now') }}</button></form>
        @endif
        @if($mine && $booking->isCancellable())
            <form method="post" action="{{ route('trip-board.booking.cancel', $booking->reference) }}" style="margin-top:14px;" onsubmit="return confirm(@js(__('Cancel these seats?')))">@csrf
                <button class="tb-btn tb-btn-red tb-btn-sm">{{ __('Cancel booking') }}</button>
                @if($booking->payment_status === 'paid')<p class="tb-help">{{ __('Free until :hours hours before departure.', ['hours' => \App\Services\Trips\TripSettings::freeCancelHours()]) }}</p>@endif</form>
        @endif
    </section>
    @if($mine && $booking->status === 'completed')
        <section class="tb-panel"><h2>{{ __('How was the trip?') }}</h2>
            <form method="post" action="{{ route('trip-board.booking.review', $booking->reference) }}">@csrf
                <label for="rating">{{ __('Rating') }}</label>
                <select class="tb-input" id="rating" name="rating" required>@foreach([5, 4, 3, 2, 1] as $n)<option value="{{ $n }}" @selected((int) old('rating', $booking->review?->rating ?? 5) === $n)>{{ str_repeat('★', $n) }} ({{ $n }}/5)</option>@endforeach</select>
                <label for="comment" style="margin-top:12px;">{{ __('Your words (optional)') }}</label><textarea class="tb-input" id="comment" name="comment" maxlength="1000">{{ old('comment', $booking->review?->comment) }}</textarea>
                <button class="tb-btn tb-btn-main" style="margin-top:12px;">{{ $booking->review ? __('Update review') : __('Send review') }}</button></form>
        </section>
    @endif
</div>
@endsection
