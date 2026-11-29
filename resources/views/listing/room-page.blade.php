{{-- Add / edit a room type, in the admin panel or the vendor extranet ($mode). --}}
@extends($mode === 'admin' ? 'layouts.admin' : 'layouts.vendor')

@section('title', ($room->exists ? 'Edit ' . $room->name : 'Add a room') . ' — ' . $property->name . ' | Prime Booking')

@include('listing.partials.assets')

@section('content')
<div class="lf px-3 px-md-4 py-4">
    <div class="lf-head">
        <div>
            <h1>{{ $room->exists ? $room->name : 'Add a room type' }}</h1>
            <div class="lf-sub">{{ $property->name }} · {{ $property->city }}</div>
        </div>
        <a href="{{ $cancelUrl }}" class="btn btn-light border btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> All rooms</a>
    </div>

    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

    @include('listing.room-form')
</div>
@endsection
