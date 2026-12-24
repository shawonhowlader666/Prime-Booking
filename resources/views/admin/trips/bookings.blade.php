@extends('admin.trips.layout')
@section('trip_title', 'Seat Bookings')

@section('trip')
<div class="tba-card">
    <div class="tba-pad" style="border-bottom:1px solid #edf2f7;"><form class="tba-form" method="get">
        <input class="form-control" style="min-width:240px;" name="search" value="{{ $search }}" placeholder="Reference, passenger, phone" aria-label="Search bookings">
        <select class="form-select" name="status" aria-label="Status"><option value="">All statuses</option>@foreach(['awaiting_payment' => 'Awaiting payment', 'requested' => 'Requested', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'expired' => 'Expired'] as $key => $label)<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach</select>
        <button class="btn btn-primary btn-sm" style="height:38px;">Filter</button></form></div>
    <div class="table-responsive"><table class="tba-table">
        <thead><tr><th>Booking</th><th>Trip</th><th>Passenger</th><th>Seats</th><th>Total</th><th>Split</th><th>Status</th><th></th></tr></thead>
        <tbody>@forelse($bookings as $b)<tr>
            <td>{{ $b->reference }}<small>{{ $b->created_at->timezone(site_tz())->format('d M Y, h:i A') }}</small></td>
            <td><a href="{{ route('admin.trips.show', $b->trip_post_id) }}">{{ $b->trip->title }}</a><small>{{ $b->organizer?->name }}</small></td>
            <td>{{ $b->passenger_name }}<small>{{ $b->passenger_phone }}</small></td><td>{{ $b->seats }}</td>
            <td>৳{{ number_format($b->total_amount, 2) }}<small>{{ $b->payment_method === 'online' ? 'Online' : 'Pays organizer' }}</small></td>
            <td style="white-space:nowrap;">৳{{ number_format($b->commission_amount, 2) }} us ({{ $b->commission_rate }}%)<small>৳{{ number_format($b->organizer_amount, 2) }} organizer</small></td>
            <td><x-trips.admin-tag :status="$b->status" /> <x-trips.admin-tag :status="$b->payment_status" />@if($b->isConfirmed())<small><a href="{{ $b->ticketUrl() }}">Ticket</a>{{ $b->checked_in_at ? ', on board ' . $b->checked_in_at->timezone(site_tz())->format('d M, h:i A') : '' }}</small>@endif @if($b->cancel_reason)<small>{{ $b->cancel_reason }}</small>@endif</td>
            <td>@if($b->isCancellable())<details class="tba-more"><summary>Cancel</summary><form method="post" action="{{ route('admin.trips.bookings.cancel', $b->id) }}">@csrf<input class="form-control form-control-sm" name="reason" placeholder="Reason" aria-label="Cancel reason" minlength="3" maxlength="200" required><button class="btn btn-outline-danger btn-sm w-100 mt-1">Cancel these seats</button></form></details>@endif</td>
        </tr>@empty<tr><td colspan="8" class="text-center text-muted py-5">No bookings.</td></tr>@endforelse</tbody>
    </table></div>
    <x-table-footer :items="$bookings" :perPage="20" />
</div>
@endsection
