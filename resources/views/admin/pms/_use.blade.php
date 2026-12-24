{{-- Use of the PMS as last read from it --}}
@if($hotel->remote)<span style="font-size:13px; display:block;">{{ $hotel->remote['rooms']['occupied'] }} of {{ $hotel->remote['rooms']['total'] }} rooms in use</span>@endif
@if($hotel->usage('users') === null)<span style="color:#94a3b8;">—</span>
@else
    <span style="font-size:13px; display:block;">{{ number_format($hotel->usage('users_active')) }} {{ Str::plural('user', $hotel->usage('users_active')) }} · {{ number_format($hotel->usage('bookings_this_month')) }} {{ Str::plural('booking', $hotel->usage('bookings_this_month')) }} this month</span>
    <span style="font-size:11.5px; color:#64748b; display:block;">{{ number_format($hotel->usage('records')) }} records{{ $hotel->usage('photo_bytes') ? ' · ' . \App\Models\PmsHotel::fileSize($hotel->usage('photo_bytes')) . ' photos' : '' }}</span>
    <span style="font-size:11.5px; color:#64748b;">{{ $hotel->usage('last_seen_at') ? 'Used ' . \Illuminate\Support\Carbon::parse($hotel->usage('last_seen_at'))->diffForHumans() : 'Not used yet' }}</span>
@endif
