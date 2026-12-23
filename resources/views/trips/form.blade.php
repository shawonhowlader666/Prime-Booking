@extends('trips.layout')

@php $editing = $trip->exists; @endphp

@section('title', ($editing ? __('Edit trip') : __('Post a trip')) . ' | Prime Booking')

@section('trip')
<div style="padding-top:26px; max-width:820px; margin:0 auto;">
    <h1 style="font-size:27px; margin-bottom:6px;">{{ $editing ? __('Edit trip') : __('Post a trip') }}</h1>
    <p class="tb-help" style="font-size:14.5px; margin-bottom:20px;">
        {{ \App\Services\Trips\TripSettings::requireApproval() ? __('An admin checks each trip before it goes live.') : __('Your trip goes live at once.') }}
        {{ __('The platform keeps :rate% of each seat sold.', ['rate' => \App\Services\Trips\TripPricing::commissionRate($editing ? $trip : new \App\Models\TripPost(['user_id' => auth()->id()]))]) }}
    </p>

    @include('trips._form', ['action' => $editing ? route('trip-board.update', $trip->id) : route('trip-board.store'), 'back' => route('trip-board.mine')])
</div>
@endsection
