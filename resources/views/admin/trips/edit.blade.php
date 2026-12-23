@extends('admin.trips.layout')
@section('trip_title', 'Edit ' . $trip->code)

@section('trip')
<link rel="stylesheet" href="{{ asset('css/trip-board.css') }}?v={{ @filemtime(public_path('css/trip-board.css')) }}">
<div class="tb" style="max-width:900px; background:none; padding-bottom:24px;">
    <p class="tb-help" style="font-size:14px; margin-bottom:16px;">Organizer: {{ $trip->user?->name }}. The trip keeps its status. The organizer gets an e-mail about the edit.
        @if($trip->seats_booked > 0)<strong>{{ $trip->seats_booked }} seat(s) are booked: passengers are told if you change the route or the time.</strong> Seats already booked keep their price.@endif</p>
    @include('trips._form', ['action' => route('admin.trips.update', $trip->id), 'back' => route('admin.trips.show', $trip->id)])
</div>
<script src="{{ asset('js/place-suggest.js') }}?v={{ @filemtime(public_path('js/place-suggest.js')) }}" defer></script>
<script src="{{ asset('js/voice-clips.js') }}?v={{ @filemtime(public_path('js/voice-clips.js')) }}" defer></script>
@endsection
