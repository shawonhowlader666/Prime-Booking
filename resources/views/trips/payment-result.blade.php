@extends('trips.layout')

@section('title', __('Payment status') . ' | Prime Booking')
@section('extra_meta')<meta name="robots" content="noindex">@endsection

@section('trip')
@php
    [$icon, $tone, $title, $text] = match ($payment->status) {
        'paid'       => ['fa-circle-check', '#047857', __('Payment received'), ['booking' => __('Your seats are confirmed.'), 'boost' => __('Your trip is now shown first.'), 'commission' => __('Your commission is paid.')][$payment->purpose] ?? ''],
        'refund_due' => ['fa-rotate-left', '#b45309', __('Payment received, refund on the way'), __('The seats or trip were no longer available. Your money will be sent back.')],
        'refunded'   => ['fa-rotate-left', '#1d4ed8', __('Refunded'), ''],
        'review'     => ['fa-clock', '#b45309', __('We are checking your payment'), __('The amount did not match. Our team will contact you. Please do not pay again.')],
        default      => ['fa-circle-xmark', '#b91c1c', __('Payment not completed'), __('No money was taken for this order. You can try again.')],
    };
    $next = $payment->booking ? route('trip-board.booking', $payment->booking->reference) : route('trip-board.mine', ['tab' => $payment->purpose === 'commission' ? 'wallet' : 'trips']);
@endphp
<div class="tb-panel" style="max-width:520px; margin:48px auto; text-align:center; padding:36px 24px;">
    <i class="fa-solid {{ $icon }}" style="font-size:46px; color:{{ $tone }};"></i>
    <h1 style="font-size:24px; margin:16px 0 6px;">{{ $title }}</h1>
    <p>{{ $text }}</p>
    <p style="color:#5b6472;">৳{{ number_format($payment->amount, 2) }} · {{ $payment->reference }}</p>
    <a class="tb-btn tb-btn-main" href="{{ $next }}">{{ __('Continue') }}</a>
</div>
@endsection
