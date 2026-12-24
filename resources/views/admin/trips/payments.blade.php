@extends('admin.trips.layout')
@section('trip_title', 'Payments & Refunds')

@section('trip')
@if($todo)<div class="alert alert-warning">{{ $todo }} payment(s) need a refund or a check. Use "Refund via SSLCommerz", or send the money back in the gateway's panel and write its reference here.</div>@endif
<nav class="tba-tabs">@foreach(['' => 'All', 'refund_due' => 'Refund due', 'review' => 'Check amount', 'paid' => 'Paid', 'refunded' => 'Refunded', 'failed' => 'Failed'] as $key => $label)<a class="{{ $status === $key ? 'on' : '' }}" href="{{ route('admin.trips.payments', array_filter(['status' => $key, 'purpose' => $purpose])) }}">{{ $label }}</a>@endforeach</nav>
<nav class="tba-tabs" aria-label="Payment for">@foreach(['' => 'Everything', 'booking' => 'Seats', 'boost' => 'Boosts', 'commission' => 'Commission'] as $key => $label)<a class="{{ $purpose === $key ? 'on' : '' }}" href="{{ route('admin.trips.payments', array_filter(['status' => $status, 'purpose' => $key])) }}">{{ $label }}</a>@endforeach</nav>
<div class="tba-card"><div class="table-responsive"><table class="tba-table">
    <thead><tr><th>Payment</th><th>For</th><th>Payer</th><th>Amount</th><th>Gateway</th><th>Status</th><th>Refund</th></tr></thead>
    <tbody>@forelse($payments as $p)<tr>
        <td>{{ $p->reference }}<small>{{ $p->created_at->timezone(site_tz())->format('d M Y, h:i A') }}</small></td>
        <td>{{ $p->purposeLabel() }}<small>{{ $p->trip?->title }} {{ $p->booking?->reference }}</small></td>
        <td>{{ $p->user?->name }}<small>{{ $p->booking?->passenger_phone ?? $p->user?->phone }}</small></td>
        <td>৳{{ number_format($p->amount, 2) }}</td><td>{{ $p->gateway }}<small>{{ $p->txn_id }}</small></td>
        <td><x-trips.admin-tag :status="$p->status" />@if($p->note)<small>{{ $p->note }}</small>@endif</td>
        <td>@if($p->status === 'refund_due' && $p->gateway === 'sslcommerz' && \App\Services\Auth\AdminAccess::canRoute(auth()->user(), 'admin.trips.payments.refund', 'POST'))<form style="width:140px; margin-bottom:8px;" method="post" action="{{ route('admin.trips.payments.refund', $p->id) }}" onsubmit="return confirm(@js('Send ৳' . number_format($p->amount, 2) . ' back to the payer now?'))">@csrf<button class="btn btn-success btn-sm w-100">Refund via SSLCommerz</button></form>@endif
            @if(in_array($p->status, ['refund_due', 'review'], true))<form style="width:140px;" method="post" action="{{ route('admin.trips.payments.refunded', $p->id) }}">@csrf<input class="form-control form-control-sm" name="refund_reference" placeholder="Refund reference" aria-label="Refund reference" minlength="4" maxlength="100" required><button class="btn btn-primary btn-sm w-100 mt-1">Refund sent</button></form>@else{{ $p->refund_reference }}@endif</td>
    </tr>@empty<tr><td colspan="7" class="text-center text-muted py-5">No payments.</td></tr>@endforelse</tbody>
</table></div><x-table-footer :items="$payments" :perPage="20" /></div>
@endsection
