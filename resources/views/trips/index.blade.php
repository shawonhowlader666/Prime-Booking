@extends('trips.layout')

@section('title', __('Trip Board: find a trip, share a trip') . ' | Prime Booking')
@section('meta_description', __('Open trips across Bangladesh with seats left, price per seat and departure time. Book a seat or post your own trip.'))
@section('canonical_url', route('trip-board.index'))

@section('trip_hero')
<header class="tb-hero">
    <div class="tb-wrap tb-hero-row">
        <div>
            <h1>{{ __('Trip Board') }}</h1>
            <p>{{ __('See which trips still have seats, listen to the organizer, and book. Going somewhere with empty seats? Post your trip.') }}</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            @auth<a class="tb-btn tb-btn-line" href="{{ route('trip-board.mine') }}">{{ __('My trips') }}</a>@endauth
            <a class="tb-btn tb-btn-gold" href="{{ route('trip-board.create') }}"><i class="fa-solid fa-plus"></i> {{ __('Post a trip') }}</a>
        </div>
    </div>
</header>
<div class="tb-wrap">
    <form class="tb-filter" method="get" action="{{ route('trip-board.index') }}">
        <div><label for="q">{{ __('Going to') }}</label><input class="tb-input" id="q" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Sajek, Cox\'s Bazar...') }}"></div>
        <div><label for="from">{{ __('Leaving from') }}</label><input class="tb-input" id="from" name="from" value="{{ $filters['from'] }}" placeholder="{{ __('Dhaka') }}"></div>
        <div><label for="date">{{ __('Date') }}</label><input class="tb-input" id="date" type="date" name="date" value="{{ $filters['date'] }}"></div>
        <div><label for="sort">{{ __('Sort by') }}</label>
            <select class="tb-input" id="sort" name="sort">
                <option value="">{{ __('Recommended') }}</option>
                @foreach(['departure' => __('Leaving soonest'), 'price_low' => __('Lowest price'), 'price_high' => __('Highest price'), 'newest' => __('Newest')] as $key => $label)
                    <option value="{{ $key }}" @selected($filters['sort'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="seats">{{ __('Seats') }}</label><input class="tb-input" id="seats" type="number" min="1" max="50" name="seats" value="{{ $filters['seats'] ?: '' }}" placeholder="1"></div>
        @if($filters['type'])<input type="hidden" name="type" value="{{ $filters['type'] }}">@endif
        <button class="tb-btn tb-btn-main go"><i class="fa-solid fa-magnifying-glass"></i> {{ __('Search') }}</button>
    </form>
</div>
@endsection

@section('trip')
    <div class="tb-bar">
        <h2>{{ __(':count open trips', ['count' => $trips->total()]) }}</h2>
        <div class="tb-chips">
            <a class="tb-chip {{ $filters['type'] === '' ? 'on' : '' }}" href="{{ route('trip-board.index', request()->except(['type', 'page'])) }}">{{ __('All') }}</a>
            @foreach(\App\Models\TripPost::TYPES as $key => $type)
                <a class="tb-chip {{ $filters['type'] === $key ? 'on' : '' }}" href="{{ route('trip-board.index', ['type' => $key] + request()->except(['type', 'page'])) }}"><i class="fa-solid {{ $type['icon'] }}"></i> {{ __($type['label']) }}</a>
            @endforeach
        </div>
    </div>

    @forelse($trips as $trip)
        <x-trips.card :trip="$trip" />
    @empty
        <div class="tb-empty">
            <i class="fa-solid fa-route"></i>
            <h3>{{ __('No open trip matches this') }}</h3>
            <p>{{ __('Try another place or date, or be the first to post one.') }}</p>
            <a class="tb-btn tb-btn-line" href="{{ route('trip-board.index') }}">{{ __('Show all trips') }}</a>
            <a class="tb-btn tb-btn-main" href="{{ route('trip-board.create') }}">{{ __('Post a trip') }}</a>
        </div>
    @endforelse
    <div class="d-flex justify-content-center mt-4">{{ $trips->links('pagination::bootstrap-5') }}</div>
@endsection
