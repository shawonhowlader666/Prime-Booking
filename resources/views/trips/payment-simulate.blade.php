@extends('trips.layout')

@section('title', 'Test payment')

@section('trip')
<div class="tb-panel" style="max-width:460px; margin:48px auto;">
    <div class="tb-note">Test payment. No real money. This page does not exist in production.</div>
    <div class="tb-sum total" style="border:0;"><span>{{ $payment->purposeLabel() }}</span><span>৳{{ number_format($payment->amount, 2) }}</span></div>
    <form method="post">@csrf<button class="tb-btn tb-btn-main w-100">Pay (test)</button></form>
</div>
@endsection
