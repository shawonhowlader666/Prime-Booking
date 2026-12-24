@extends('admin.trips.layout')
@section('trip_title', 'Organizer Payouts')
@section('trip_total', number_format($sums->sum('n')) . ' requests')

@section('trip_export', '1')

@section('trip')
@php
    $n         = fn (string $key) => (int) ($sums[$key]->n ?? 0);
    $taka      = fn (string $key) => '৳' . number_format((float) ($sums[$key]->total ?? 0));
    $maySettle = \App\Services\Auth\AdminAccess::canRoute(auth()->user(), 'admin.trips.payouts.settle', 'POST');
@endphp
<x-trips.admin.stats :cards="[['Requests Waiting', $n('pending'), 'fa-hourglass-half', '#FF9F43'], ['Amount Waiting', $taka('pending'), 'fa-clock-rotate-left', '#EA5455'], ['Paid Out', $taka('paid'), 'fa-wallet', '#28C76F'], ['Rejected', $n('rejected'), 'fa-ban', '#7367F0']]" />
<x-trips.admin.tabs route="admin.trips.payouts" :on="$status" :keep="['search' => $search]" :tabs="['' => ['All', $sums->sum('n')], 'pending' => ['Waiting', $n('pending')], 'paid' => ['Paid', $n('paid')], 'rejected' => ['Rejected', $n('rejected')]]">
    <x-trips.admin.search :value="$search" hint="Name, phone, reference" :keep="['status' => $status]" />
</x-trips.admin.tabs>
<div class="tba-card"><div class="table-responsive"><table class="tba-table" id="payoutList" data-tba-list data-total="{{ $payouts->total() }}" data-first="{{ $payouts->firstItem() ?? 1 }}">
    <thead><tr><th data-k="organizer">Organizer</th><th data-k="status">Status</th><th data-k="e_mail">E-mail</th><th data-k="asked_on">Asked on</th><th data-k="amount" data-num="money" data-sum>Amount</th><th data-k="send_by">Send by</th><th data-k="account">Account</th><th data-k="earned" data-num="money">Earned</th><th data-k="paid_out" data-num="money">Paid out</th><th data-k="commission_due" data-num="money">Commission due</th><th data-k="reference">Reference</th><th data-k="note">Note</th><th data-k="action">Action</th></tr></thead>
    <tbody>@forelse($payouts as $p)@php $w = $wallets[$p->user_id]; @endphp<tr data-id="{{ $p->id }}">
        <td>{{ $p->user?->name }}</td><td><x-trips.admin-tag :status="$p->status" /></td><td><span class="tba-clip" title="{{ $p->user?->email }}">{{ $p->user?->email }}</span></td><td data-sort="{{ $p->created_at->timestamp }}">{{ $p->created_at->timezone(site_tz())->format('d M Y') }}</td>
        <td><strong>৳{{ number_format($p->amount, 2) }}</strong></td><td>{{ \App\Models\TripPayout::METHODS[$p->method] ?? $p->method }}</td><td>{{ $p->account_details }}</td>
        <td class="{{ $w['earned'] > 0 ? 'm-paid' : '' }}">৳{{ number_format($w['earned'], 2) }}</td><td>৳{{ number_format($w['paid_out'], 2) }}</td><td class="{{ $w['commission_due'] > 0 ? 'm-due' : '' }}">৳{{ number_format($w['commission_due'], 2) }}</td>
        <td>{{ $p->reference_number }}</td><td>@if($p->note)<span class="tba-clip" title="{{ $p->note }}">{{ $p->note }}</span>@endif</td>
        <td>@if($maySettle && $p->status === 'pending')<div class="tba-row-acts">
            <form class="tba-actf" method="post" action="{{ route('admin.trips.payouts.settle', $p->id) }}">@csrf<input type="hidden" name="status" value="paid"><input class="form-control" data-pb-enhanced="1" name="reference_number" placeholder="Transfer reference" aria-label="Transfer reference" minlength="4" required><button class="tba-act"><i class="fa-solid fa-check"></i> Mark as paid</button></form>
            <form class="tba-actf" method="post" action="{{ route('admin.trips.payouts.settle', $p->id) }}">@csrf<input type="hidden" name="status" value="rejected"><input class="form-control" data-pb-enhanced="1" name="note" placeholder="Why reject?" aria-label="Reject reason" required><button class="tba-act is-bad"><i class="fa-solid fa-ban"></i> Reject</button></form>
        </div>@endif</td>
    </tr>@empty<tr><td colspan="13" class="text-center text-muted py-5">No withdrawal requests.</td></tr>@endforelse</tbody>
</table></div><x-trips.admin.pager :items="$payouts" /></div>
@endsection
