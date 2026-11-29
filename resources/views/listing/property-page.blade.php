{{-- Add / edit a property, in the admin panel or the vendor extranet ($mode). --}}
@extends($mode === 'admin' ? 'layouts.admin' : 'layouts.vendor')

@section('title', ($property->exists ? 'Edit ' . $property->name : 'Add a property') . ' | Prime Booking')

@include('listing.partials.assets')

@section('content')
<div class="lf px-3 px-md-4 py-4">
    <div class="lf-head">
        <div>
            <h1>{{ $property->exists ? $property->name : 'Add a property' }}</h1>
            <div class="lf-sub">
                @if($property->exists)
                    #{{ $property->id }} · {{ $property->city }} · status: <strong>{{ ucfirst($property->status) }}</strong>
                    @if($property->status === 'rejected' && $property->rejection_reason)
                        <span class="text-danger">— {{ $property->rejection_reason }}</span>
                    @endif
                @elseif($mode === 'vendor')
                    Your listing is reviewed by Prime Booking before it goes live.
                @else
                    Fill in the property, then add its rooms.
                @endif
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if($property->exists)
                <a href="{{ $roomsUrl }}" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-bed me-1"></i> Rooms ({{ $property->rooms()->count() }})</a>
                <a href="{{ route('hotels.preview', $property->id) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-eye me-1"></i> Preview</a>
            @endif
            <a href="{{ $cancelUrl }}" class="btn btn-light border btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif

    @include('listing.property-form')
</div>
@endsection
