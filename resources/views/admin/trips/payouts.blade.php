@extends('admin.trips.layout')
@section('trip_title', 'Organizer Payouts')

@section('trip')
<div class="tba-card"><div class="table-responsive"><table class="tba-table">
    <thead><tr><th>Organizer</th><th>Amount</th><th>Send to</th><th>Wallet</th><th>Status</th><th></th></tr></thead>
    <tbody>@forelse($payouts as $p)@php $w = $wallets[$p->user_id]; @endphp<tr>
        <td>{{ $p->user?->name }}<small>{{ $p->user?->email }}</small></td><td><strong>৳{{ number_format($p->amount, 2) }}</strong><small>{{ $p->created_at->timezone(site_tz())->format('d M Y') }}</small></td>
        <td>{{ \App\Models\TripPayout::METHODS[$p->method] ?? $p->method }}<small>{{ $p->account_details }}</small></td>
        <td>Earned ৳{{ number_format($w['earned'], 2) }}<small>Paid ৳{{ number_format($w['paid_out'], 2) }}, commission due ৳{{ number_format($w['commission_due'], 2) }}</small></td>
        <td><x-trips.admin-tag :status="$p->status" /><small>{{ $p->reference_number }} {{ $p->note }}</small></td>
        <td>@if($p->status === 'pending')
            <form class="tba-form mb-2" style="flex-wrap:nowrap;" method="post" action="{{ route('admin.trips.payouts.settle', $p->id) }}">@csrf<input type="hidden" name="status" value="paid"><input class="form-control form-control-sm" name="reference_number" placeholder="Transfer reference" aria-label="Transfer reference" minlength="4" required><button class="btn btn-success btn-sm">Paid</button></form>
            <form class="tba-form" style="flex-wrap:nowrap;" method="post" action="{{ route('admin.trips.payouts.settle', $p->id) }}">@csrf<input type="hidden" name="status" value="rejected"><input class="form-control form-control-sm" name="note" placeholder="Reason" aria-label="Reject reason" required><button class="btn btn-outline-danger btn-sm">Reject</button></form>
        @endif</td>
    </tr>@empty<tr><td colspan="6" class="text-center text-muted py-5">No withdrawal requests.</td></tr>@endforelse</tbody>
</table></div><x-table-footer :items="$payouts" :perPage="20" /></div>
@endsection
