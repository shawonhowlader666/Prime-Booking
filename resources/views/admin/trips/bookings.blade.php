@extends('admin.trips.layout')
@section('trip_title', 'Seat Bookings')
@section('trip_total', number_format($counts->sum()) . ' bookings')

@section('trip_export', '1')

@section('trip')
@php
    $n     = fn (string $key) => (int) ($counts[$key] ?? 0);
    $cards = $sold
        ? [['Seat Sales', '৳' . number_format((float) $sold->sales), 'fa-file-invoice', '#7367F0'], ['Our Commission', '৳' . number_format((float) $sold->commission), 'fa-bangladeshi-taka-sign', '#00CFE8'], ['Seats Sold', number_format((int) $sold->seats), 'fa-chair', '#28C76F'], ['Waiting', $n('awaiting_payment') + $n('requested'), 'fa-clock-rotate-left', '#FF9F43'], ['Cancelled', $n('cancelled'), 'fa-ban', '#EA5455']]
        : [['Confirmed', $n('confirmed'), 'fa-circle-check', '#28C76F'], ['Completed', $n('completed'), 'fa-flag-checkered', '#7367F0'], ['Waiting', $n('awaiting_payment') + $n('requested'), 'fa-clock-rotate-left', '#FF9F43'], ['Cancelled', $n('cancelled'), 'fa-ban', '#EA5455']];
    $mayCancel = \App\Services\Auth\AdminAccess::canRoute(auth()->user(), 'admin.trips.bookings.cancel', 'POST');
@endphp
<x-trips.admin.stats :cards="$cards" />
<x-trips.admin.tabs route="admin.trips.bookings" :on="$status" :keep="['search' => $search, 'pay' => $pay]" :tabs="['' => ['All', $counts->sum()], 'confirmed' => ['Confirmed', $n('confirmed')], 'awaiting_payment' => ['Awaiting payment', $n('awaiting_payment')], 'requested' => ['Requested', $n('requested')], 'completed' => ['Completed', $n('completed')], 'cancelled' => ['Cancelled', $n('cancelled')], 'expired' => ['Expired', $n('expired')]]">
    <x-trips.admin.search :value="$search" hint="Reference, passenger, phone" :keep="['status' => $status]">
        <select class="form-select" data-pb-enhanced="1" name="pay" aria-label="Paid how" onchange="this.form.submit()">@foreach(['' => 'All payments', 'online' => 'Online', 'organizer' => 'Pays organizer'] as $key => $label)<option value="{{ $key }}" @selected($pay === $key)>{{ $label }}</option>@endforeach</select>
    </x-trips.admin.search>
</x-trips.admin.tabs>
<div class="tba-card">
    <div class="table-responsive"><table class="tba-table" id="bookingList" data-tba-list data-total="{{ $bookings->total() }}" data-first="{{ $bookings->firstItem() ?? 1 }}">
        <thead><tr><th data-k="booking">Booking</th><th data-k="status">Status</th><th data-k="payment">Payment</th><th data-k="booked_on">Booked on</th><th data-k="trip">Trip</th><th data-k="organizer">Organizer</th><th data-k="passenger">Passenger</th><th data-k="phone">Phone</th><th data-k="seats" data-num="int" data-sum>Seats</th><th data-k="total" data-num="money" data-sum>Total</th><th data-k="commission" data-num="money" data-sum>Commission</th><th data-k="organizer_gets" data-num="money" data-sum>Organizer gets</th><th data-k="paid_how">Paid how</th><th data-k="note">Note</th><th data-k="action">Action</th></tr></thead>
        <tbody>@forelse($bookings as $b)<tr data-id="{{ $b->id }}">
            <td>{{ $b->reference }}</td><td><x-trips.admin-tag :status="$b->status" /></td><td><x-trips.admin-tag :status="$b->payment_status" /></td><td data-sort="{{ $b->created_at->timestamp }}">{{ $b->created_at->timezone(site_tz())->format('d M Y, h:i A') }}</td>
            <td><a class="tba-clip" href="{{ route('admin.trips.show', $b->trip_post_id) }}" title="{{ $b->trip->title }}">{{ $b->trip->title }}</a></td><td>{{ $b->organizer?->name }}</td>
            <td>{{ $b->passenger_name }}</td><td><a href="tel:{{ $b->passenger_phone }}">{{ $b->passenger_phone }}</a></td><td>{{ $b->seats }}</td>
            <td>৳{{ number_format($b->total_amount, 2) }}</td><td class="{{ $b->commission_amount > 0 ? 'm-paid' : '' }}" title="{{ $b->commission_rate }}%">৳{{ number_format($b->commission_amount, 2) }}</td><td>৳{{ number_format($b->organizer_amount, 2) }}</td>
            <td>{{ $b->payment_method === 'online' ? 'Online' : 'Pays organizer' }}</td>
            <td>@if($b->checked_in_at)On board {{ $b->checked_in_at->timezone(site_tz())->format('d M, h:i A') }}@endif @if($b->cancel_reason)<span class="tba-clip" title="{{ $b->cancel_reason }}">{{ $b->cancel_reason }}</span>@endif</td>
            <td><div class="tba-row-acts">
                <a class="tba-act" href="{{ route('admin.trips.show', $b->trip_post_id) }}"><i class="fa-solid fa-sailboat"></i> View trip</a>
                @if($b->isConfirmed())<a class="tba-act" href="{{ $b->ticketUrl() }}"><i class="fa-solid fa-ticket"></i> Ticket</a>@endif
                @if($mayCancel && $b->isCancellable())<form class="tba-actf" method="post" action="{{ route('admin.trips.bookings.cancel', $b->id) }}" onsubmit="return confirm('Cancel these seats?')">@csrf<input class="form-control" data-pb-enhanced="1" name="reason" placeholder="Why cancel?" aria-label="Cancel reason" minlength="3" maxlength="200" required><button class="tba-act is-bad"><i class="fa-solid fa-ban"></i> Cancel these seats</button></form>@endif
            </div></td>
        </tr>@empty<tr><td colspan="15" class="text-center text-muted py-5">No bookings.</td></tr>@endforelse</tbody>
    </table></div>
    <x-trips.admin.pager :items="$bookings" />
</div>
@endsection
