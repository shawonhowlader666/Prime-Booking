@extends('admin.trips.layout')
@section('trip_title', $trip->code)

@section('trip_actions')
<x-trips.admin.exports for="showBookings" />
@endsection

@section('trip')
@php $sold = $trip->bookings->filter(fn ($b) => in_array($b->status, ['confirmed', 'completed'], true)); @endphp
<x-trips.admin.stats :cards="[['Seats Booked', $trip->seats_booked . ' / ' . $trip->seats_total, 'fa-chair', '#7367F0'], ['Seat Sales', '৳' . number_format($sold->sum('total_amount')), 'fa-file-invoice', '#00CFE8'], ['Organizer Share', '৳' . number_format($sold->sum('organizer_amount')), 'fa-user-tie', '#28C76F'], ['Our Commission', '৳' . number_format($sold->sum('commission_amount')), 'fa-bangladeshi-taka-sign', '#FF9F43'], ['Views', number_format($trip->views), 'fa-eye', '#EA5455']]" />
<div class="row g-3">
    <div class="col-lg-8">
        <div class="tba-card"><h3>{{ $trip->title }} <x-trips.admin-tag :status="$trip->status" />@if($trip->is_demo) <span class="fc-chip is-accent">Demo, cannot be booked</span>@endif</h3><div class="tba-pad">
            @if($trip->mentionsContact())<div class="alert alert-danger py-2">The public text has a phone number, e-mail or link. People could book outside the site.</div>@endif
            @if($trip->admin_note)<div class="alert alert-warning py-2">{{ $trip->admin_note }}</div>@endif
            @if($trip->banner)<img src="{{ media_url($trip->banner) }}" alt="" style="width:100%; max-height:280px; object-fit:cover; border-radius:8px; margin-bottom:14px;">@endif
            <p><strong>{{ $trip->from_place }} → {{ $trip->destination }}</strong> · {{ $trip->typeLabel() }} · {{ $trip->views }} views<br>
                Departure {{ $trip->departs_at->timezone(site_tz())->format('d M Y, h:i A') }}@if($trip->returns_at), return {{ $trip->returns_at->timezone(site_tz())->format('d M Y, h:i A') }}@endif<br>
                @if($trip->meeting_point)Meet at {{ $trip->meeting_point }}<br>@endif
                Seats {{ $trip->seats_booked }}/{{ $trip->seats_total }} booked, ৳{{ number_format($trip->price_per_seat, 2) }} each</p>
            <p style="white-space:pre-line; overflow-wrap:anywhere;">{{ $trip->description }}</p>
            @if($trip->inclusions)<p>Included: {{ implode(', ', $trip->inclusions) }}</p>@endif
            <div style="display:flex; gap:8px; flex-wrap:wrap;">@foreach($trip->media->where('kind', 'image') as $m)<a href="{{ $m->url }}" target="_blank"><img src="{{ $m->url }}" alt="" style="width:130px; height:92px; object-fit:cover; border-radius:6px;"></a>@endforeach</div>
            @foreach($trip->media->where('kind', 'voice') as $m)<p class="mt-3 mb-1"><strong>Voice</strong></p><audio controls preload="none" src="{{ $m->url }}" style="width:100%;"></audio>@endforeach
            @foreach($trip->media->where('kind', 'video') as $m)<p class="mt-3 mb-1"><strong>Video</strong></p><video controls preload="metadata" src="{{ $m->url }}" style="width:100%; max-height:360px; background:#000; border-radius:8px;"></video>@endforeach
            @if($trip->videoEmbedUrl())<p class="mt-3 mb-0"><a href="{{ $trip->video_url }}" target="_blank" rel="noopener">YouTube video</a></p>@endif
        </div></div>
        <div class="tba-card"><h3><i class="fa-solid fa-ticket"></i> Seat bookings ({{ $trip->bookings->count() }})</h3><div class="table-responsive"><table class="tba-table" id="showBookings" data-title="Seat Bookings {{ $trip->code }}">
            <thead><tr><th data-k="booking">Booking</th><th data-k="booked_on">Booked on</th><th data-k="passenger">Passenger</th><th data-k="phone">Phone</th><th data-k="seats" data-num="int" data-sum>Seats</th><th data-k="total" data-num="money" data-sum>Total</th><th data-k="commission" data-num="money" data-sum>Commission</th><th data-k="payment">Payment</th><th data-k="status">Status</th></tr></thead>
            <tbody>@forelse($trip->bookings->sortByDesc('id') as $b)<tr><td>{{ $b->reference }}</td><td data-sort="{{ $b->created_at->timestamp }}">{{ $b->created_at->timezone(site_tz())->format('d M Y, h:i A') }}</td><td>{{ $b->passenger_name }}</td><td><a href="tel:{{ $b->passenger_phone }}">{{ $b->passenger_phone }}</a></td><td>{{ $b->seats }}</td><td>৳{{ number_format($b->total_amount, 2) }}</td><td class="{{ $b->commission_amount > 0 ? 'm-paid' : '' }}" title="{{ $b->commission_rate }}%">৳{{ number_format($b->commission_amount, 2) }}</td><td><x-trips.admin-tag :status="$b->payment_status" /></td><td><x-trips.admin-tag :status="$b->status" /></td></tr>@empty<tr><td colspan="9" class="text-center text-muted py-4">No bookings yet.</td></tr>@endforelse</tbody>
        </table></div></div>
        @if($payments->isNotEmpty())<div class="tba-card"><h3><i class="fa-solid fa-wallet"></i> Payments</h3><div class="table-responsive"><table class="tba-table"><thead><tr><th data-k="payment">Payment</th><th data-k="for">For</th><th data-k="payer">Payer</th><th data-k="amount" data-num="money">Amount</th><th data-k="gateway">Gateway</th><th data-k="transaction">Transaction</th><th data-k="status">Status</th></tr></thead><tbody>
            @foreach($payments as $p)<tr><td>{{ $p->reference }}</td><td>{{ $p->purposeLabel() }}</td><td>{{ $p->user?->name }}</td><td>৳{{ number_format($p->amount, 2) }}</td><td>{{ $p->gateway }}</td><td>{{ $p->txn_id }}</td><td><x-trips.admin-tag :status="$p->status" /></td></tr>@endforeach
        </tbody></table></div></div>@endif
    </div>
    <div class="col-lg-4">
        <div class="tba-card"><h3><i class="fa-solid fa-gavel"></i> Decision</h3><div class="tba-pad" style="display:grid; gap:12px;">
            @if(in_array($trip->status, ['pending', 'rejected'], true) && ! $trip->hasDeparted())<form method="post" action="{{ route('admin.trips.approve', $trip->id) }}">@csrf<button class="btn btn-success w-100">Approve and put on board</button></form>@endif
            @if($trip->status === 'pending')<form method="post" action="{{ route('admin.trips.reject', $trip->id) }}">@csrf<label class="form-label" for="rj">Why not?</label><input class="form-control mb-2" id="rj" name="reason" minlength="3" maxlength="400" required><button class="btn btn-outline-danger w-100">Reject</button></form>@endif
            @if(in_array($trip->status, ['approved', 'hidden'], true))<form method="post" action="{{ route('admin.trips.visibility', $trip->id) }}">@csrf<button class="btn btn-light border w-100">{{ $trip->status === 'hidden' ? 'Show on board' : 'Hide from board' }}</button></form>@endif
            @if(in_array($trip->status, ['pending', 'approved', 'hidden'], true) && ! $trip->hasDeparted())<form method="post" action="{{ route('admin.trips.cancel', $trip->id) }}" onsubmit="return confirm('Cancel this trip and all its bookings? This cannot be undone.')">@csrf<label class="form-label" for="cn">Cancel reason</label><input class="form-control mb-2" id="cn" name="reason" minlength="3" maxlength="250" required><button class="btn btn-outline-danger w-100">Cancel trip</button></form>@endif
            @if($trip->isEditable())<a class="btn btn-primary w-100" href="{{ route('admin.trips.edit', $trip->id) }}">Edit everything</a>@endif
            @if($trip->bookings->isEmpty() && \App\Services\Auth\AdminAccess::canRoute(auth()->user(), 'admin.trips.destroy', 'DELETE'))<form method="post" action="{{ route('admin.trips.destroy', $trip->id) }}" onsubmit="return confirm('Delete this trip and its files? This cannot be undone.')">@csrf @method('DELETE')<button class="btn btn-outline-danger w-100">Delete for good</button></form>@endif
            <a href="{{ route('trip-board.show', $trip->slug) }}" target="_blank">See the public page</a>
        </div></div>
        <div class="tba-card"><h3><i class="fa-solid fa-sliders"></i> Position, commission and discount</h3><div class="tba-pad"><form method="post" action="{{ route('admin.trips.controls', $trip->id) }}">@csrf
            <label class="form-label" for="ap">Pin (0 = none, higher shows first)</label><input class="form-control mb-3" id="ap" type="number" name="admin_priority" min="0" max="999" value="{{ $trip->admin_priority }}" required>
            <label class="form-label" for="bu">Boosted until</label><input class="form-control mb-3" id="bu" type="date" name="boosted_until" value="{{ $trip->isBoosted() ? $trip->boosted_until->timezone(site_tz())->format('Y-m-d') : '' }}">
            <label class="form-label" for="cr">Commission % for this trip</label><input class="form-control mb-1" id="cr" type="number" step="0.01" min="0" max="100" name="commission_rate" value="{{ $trip->commission_rate }}" placeholder="{{ $trip->organizer?->commission_rate ?? \App\Services\Trips\TripSettings::commission() }}"><small class="text-muted d-block mb-3">Empty: the organizer's rate, else the default.</small>
            <label class="form-label" for="pd">Discount % from us</label><input class="form-control mb-1" id="pd" type="number" step="0.01" min="0" max="100" name="platform_discount_percent" value="{{ $trip->platform_discount_percent }}" required><small class="text-muted d-block mb-3">Paid out of our commission, so it stops at the commission. The organizer earns the same.</small>
            <button class="btn btn-primary w-100">Save</button></form></div></div>
        <div class="tba-card"><h3><i class="fa-solid fa-user-tie"></i> Organizer</h3><div class="tba-pad"><strong>{{ $trip->user?->name }}</strong><br>{{ $trip->user?->email }}<br>{{ $trip->contact_phone }}<br><a href="{{ route('admin.trips.organizers', ['search' => $trip->user?->email]) }}">Commission and access</a></div></div>
    </div>
</div>
@endsection
