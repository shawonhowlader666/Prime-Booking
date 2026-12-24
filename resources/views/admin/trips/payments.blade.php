@extends('admin.trips.layout')
@section('trip_title', 'Payments & Refunds')
@section('trip_total', number_format($sums->sum('n')) . ' payments')

@section('trip_export', '1')

@section('trip')
@php
    $n     = fn (string $key) => (int) ($sums[$key]->n ?? 0);
    $taka  = fn (string $key) => '৳' . number_format((float) ($sums[$key]->total ?? 0));
    $may   = fn (string $route) => \App\Services\Auth\AdminAccess::canRoute(auth()->user(), $route, 'POST');
    $money = [$may('admin.trips.payments.refund'), $may('admin.trips.payments.refunded')];
@endphp
@if($todo)<div class="alert alert-warning">{{ $todo }} payment(s) need a refund or a check. Use "Refund via SSLCommerz", or send the money back in the gateway's panel and write its reference here.</div>@endif
<x-trips.admin.stats :cards="[['Received', $taka('paid'), 'fa-wallet', '#28C76F'], ['Refund Due', $taka('refund_due'), 'fa-clock-rotate-left', '#FF9F43'], ['Check Amount', $n('review'), 'fa-triangle-exclamation', '#EA5455'], ['Refunded', $taka('refunded'), 'fa-rotate-left', '#7367F0'], ['Failed', $n('failed'), 'fa-circle-xmark', '#64748b']]" />
<x-trips.admin.tabs route="admin.trips.payments" :on="$status" :keep="['purpose' => $purpose, 'search' => $search]" :tabs="['' => ['All', $sums->sum('n')], 'refund_due' => ['Refund due', $n('refund_due')], 'review' => ['Check amount', $n('review')], 'paid' => ['Paid', $n('paid')], 'refunded' => ['Refunded', $n('refunded')], 'initiated' => ['Not finished', $n('initiated')], 'failed' => ['Failed', $n('failed')]]">
    <x-trips.admin.search :value="$search" hint="Reference, payer, phone" :keep="['status' => $status]">
        <select class="form-select" data-pb-enhanced="1" style="width:130px;" name="purpose" aria-label="Payment for" onchange="this.form.submit()">@foreach(['' => 'Everything', 'booking' => 'Seats', 'boost' => 'Boosts', 'commission' => 'Commission'] as $key => $label)<option value="{{ $key }}" @selected($purpose === $key)>{{ $label }}</option>@endforeach</select>
    </x-trips.admin.search>
</x-trips.admin.tabs>
<div class="tba-card"><div class="table-responsive"><table class="tba-table" id="paymentList" data-tba-list data-total="{{ $payments->total() }}" data-first="{{ $payments->firstItem() ?? 1 }}">
    <thead><tr><th data-k="payment">Payment</th><th data-k="status">Status</th><th data-k="date">Date</th><th data-k="for">For</th><th data-k="trip">Trip</th><th data-k="booking">Booking</th><th data-k="payer">Payer</th><th data-k="phone">Phone</th><th data-k="amount" data-num="money" data-sum>Amount</th><th data-k="gateway">Gateway</th><th data-k="transaction">Transaction</th><th data-k="refund_ref_">Refund ref.</th><th data-k="note">Note</th><th data-k="action">Action</th></tr></thead>
    <tbody>@forelse($payments as $p)@php $phone = $p->booking?->passenger_phone ?? $p->user?->phone; @endphp<tr data-id="{{ $p->id }}">
        <td>{{ $p->reference }}</td><td><x-trips.admin-tag :status="$p->status" /></td><td data-sort="{{ $p->created_at->timestamp }}">{{ $p->created_at->timezone(site_tz())->format('d M Y, h:i A') }}</td>
        <td>{{ $p->purposeLabel() }}</td><td>@if($p->trip)<span class="tba-clip" title="{{ $p->trip->title }}">{{ $p->trip->title }}</span>@endif</td><td>{{ $p->booking?->reference }}</td>
        <td>{{ $p->user?->name }}</td><td>@if($phone)<a href="tel:{{ $phone }}">{{ $phone }}</a>@endif</td>
        <td class="{{ ['paid' => 'm-paid', 'refund_due' => 'm-due', 'review' => 'm-due'][$p->status] ?? '' }}">৳{{ number_format($p->amount, 2) }}</td><td>{{ $p->gateway }}</td><td>{{ $p->txn_id }}</td>
        <td>{{ $p->refund_reference }}</td><td>@if($p->note)<span class="tba-clip" title="{{ $p->note }}">{{ $p->note }}</span>@endif</td>
        <td><div class="tba-row-acts">
            @if($p->trip)<a class="tba-act" href="{{ route('admin.trips.show', $p->trip_post_id) }}"><i class="fa-solid fa-sailboat"></i> View trip</a>@endif
            @if($money[0] && $p->status === 'refund_due' && $p->gateway === 'sslcommerz')<form method="post" action="{{ route('admin.trips.payments.refund', $p->id) }}" onsubmit="return confirm(@js('Send ৳' . number_format($p->amount, 2) . ' back to the payer now?'))">@csrf<button class="tba-act"><i class="fa-solid fa-rotate-left"></i> Refund via SSLCommerz</button></form>@endif
            @if($money[1] && in_array($p->status, ['refund_due', 'review'], true))<form class="tba-actf" method="post" action="{{ route('admin.trips.payments.refunded', $p->id) }}">@csrf<input class="form-control" data-pb-enhanced="1" name="refund_reference" placeholder="Refund reference" aria-label="Refund reference" minlength="4" maxlength="100" required><button class="tba-act"><i class="fa-solid fa-check"></i> Refund sent</button></form>@endif
        </div></td>
    </tr>@empty<tr><td colspan="14" class="text-center text-muted py-5">No payments.</td></tr>@endforelse</tbody>
</table></div><x-trips.admin.pager :items="$payments" /></div>
@endsection
