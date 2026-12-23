@extends('admin.trips.layout')
@section('trip_title', $tab === 'all' ? 'All trips' : $tabs[$tab])

@section('trip')
@php $mayDelete = \App\Services\Auth\AdminAccess::canRoute(auth()->user(), 'admin.trips.destroy', 'DELETE'); @endphp
<nav class="tba-tabs">
    @foreach($tabs as $key => $label)<a class="{{ $tab === $key ? 'on' : '' }}" href="{{ route('admin.trips.list', ['tab' => $key]) }}">{{ $label }} <b>({{ $counts[$key] }})</b></a>@endforeach
</nav>
<form class="tba-form tba-bulk" method="post" action="{{ route('admin.trips.bulk') }}" id="tbaBulk">@csrf<select class="form-select" name="do" aria-label="Action for ticked trips"><option value="approve">Approve</option><option value="hide">Hide</option><option value="show">Show again</option></select><button class="btn btn-light border btn-sm">Apply to ticked trips</button></form>
<div class="tba-card">
    <div class="tba-pad" style="border-bottom:1px solid #edf2f7;">
        <form class="tba-form" method="get"><input type="hidden" name="tab" value="{{ $tab }}"><input class="form-control" style="min-width:260px;" name="search" value="{{ $search }}" placeholder="Title, trip ID, place, phone, organizer" aria-label="Search trips"><button class="btn btn-primary btn-sm" style="height:38px;">Search</button></form>
    </div>
    <div class="table-responsive"><table class="tba-table">
        <thead><tr><th><input type="checkbox" aria-label="Tick all" onclick="document.querySelectorAll('.tba-tick').forEach(t => t.checked = this.checked)"></th><th></th><th>Trip</th><th>Organizer</th><th>Departure</th><th>Seats</th><th>Price</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($trips as $trip)
            <tr>
                <td><input class="tba-tick" type="checkbox" name="ids[]" value="{{ $trip->id }}" form="tbaBulk" aria-label="Tick {{ $trip->code }}"></td>
                <td>
                    <span class="{{ $trip->status === 'pending' ? 'tba-wait' : '' }}">@if($trip->bannerUrl())<img class="tba-thumb" src="{{ $trip->bannerUrl() }}" alt="">@else<span class="tba-thumb"><i class="fa-solid {{ $trip->typeIcon() }}"></i></span>@endif</span>
                </td>
                <td style="min-width:200px;"><a href="{{ route('admin.trips.show', $trip->id) }}"><strong>{{ $trip->title }}</strong></a><small>{{ $trip->code }} · {{ $trip->from_place }} → {{ $trip->destination }}</small>
                    @if($trip->mentionsContact())<span class="tba-tag red"><i class="fa-solid fa-triangle-exclamation"></i> Phone or link in text</span>@endif</td>
                <td>{{ $trip->user?->name }}<small>{{ $trip->contact_phone }}</small></td>
                <td style="white-space:nowrap;">{{ $trip->departs_at->timezone(site_tz())->format('d M Y') }}<small>{{ $trip->departs_at->timezone(site_tz())->format('h:i A') }}</small></td>
                <td><strong>{{ $trip->seatsLeft() }}</strong> left<small>{{ $trip->seats_booked }}/{{ $trip->seats_total }} booked</small></td>
                <td>৳{{ number_format($trip->price_per_seat) }}<small>{{ \App\Services\Trips\TripPricing::commissionRate($trip) }}% commission</small>@if($trip->discount_percent + $trip->platform_discount_percent > 0)<small>off: -{{ $trip->discount_percent + 0 }}% / -{{ $trip->platform_discount_percent + 0 }}%</small>@endif</td>
                <td><div class="tba-acts" style="width:auto; justify-items:start;"><x-trips.admin-tag :status="$trip->status" />@if($trip->is_demo) <span class="tba-tag blue">Demo</span>@endif @if($trip->isBoosted()) <span class="tba-tag gold">Boosted</span>@endif @if($trip->admin_priority) <span class="tba-tag blue">Pin {{ $trip->admin_priority }}</span>@endif</div></td>
                <td><div class="tba-acts">
                    @if($trip->status === 'pending' && ! $trip->hasDeparted())<form method="post" action="{{ route('admin.trips.approve', $trip->id) }}" >@csrf<button class="btn btn-success btn-sm">Approve</button></form>@endif
                    @if(in_array($trip->status, ['approved', 'hidden'], true))<form method="post" action="{{ route('admin.trips.visibility', $trip->id) }}" >@csrf<button class="btn btn-light border btn-sm">{{ $trip->status === 'hidden' ? 'Show' : 'Hide' }}</button></form>@endif
                    @if($trip->isEditable())<a class="btn btn-light border btn-sm" href="{{ route('admin.trips.edit', $trip->id) }}">Edit</a>@endif
                    @if($mayDelete && ! $trip->bookings_count)<form method="post" action="{{ route('admin.trips.destroy', $trip->id) }}"  onsubmit="return confirm('Delete this trip and its files? This cannot be undone.')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Delete</button></form>@endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-5">No trips here.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <x-table-footer :items="$trips" />
</div>
@endsection
