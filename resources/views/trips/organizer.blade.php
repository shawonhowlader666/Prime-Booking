@extends('trips.layout')

@section('title', $member->name . ' | ' . __('Trip organizer') . ' | Prime Booking')

@section('trip')
<div style="padding-top:22px;">
    @if($organizer->banner)<img class="tb-banner" src="{{ media_url($organizer->banner) }}" alt="" style="margin-bottom:18px;">@endif
    <section class="tb-prof">
        <div class="tb-prof-who">
            <div class="tb-prof-pic"><img src="{{ $member->avatar_url }}" alt="">@if($organizer->is_verified)<i class="fa-solid fa-circle-check" aria-hidden="true"></i>@endif</div>
            <div style="min-width:0;">
                <h1>{{ $member->name }}</h1>
                <p>{{ $organizer->is_verified ? __('Verified organizer') : __('Trip organizer') }} · {{ __('Member since') }} {{ $member->created_at?->format('M Y') }}</p>
            </div>
        </div>
        <div class="tb-stats">
            @if($stats['reviews'])<div><strong><i class="fa-solid fa-star" style="color:#f59e0b; font-size:14px;" aria-hidden="true"></i> {{ number_format($stats['rating'], 1) }}</strong>{{ __(':count reviews', ['count' => $stats['reviews']]) }}</div>@endif
            <div><strong>{{ $stats['open'] }}</strong>{{ __('open trips') }}</div>
            <div><strong>{{ $stats['completed'] }}</strong>{{ __('trips completed') }}</div>
            <div><strong>{{ $stats['passengers'] }}</strong>{{ __('seats booked') }}</div>
        </div>
        @if($organizer->about)<div class="tb-text tb-prof-about">{{ $organizer->about }}</div>@endif
    </section>

    <div class="tb-bar"><h2>{{ __('Open trips') }}</h2></div>
    @forelse($trips as $trip)<x-trips.card :trip="$trip" />@empty
        <div class="tb-empty"><p style="margin:0;">{{ __('No open trip right now.') }}</p></div>
    @endforelse
    <div class="d-flex justify-content-center mt-4">{{ $trips->links('pagination::bootstrap-5') }}</div>

    @if($reviews->isNotEmpty())
        <section class="tb-panel" style="margin-top:26px;"><h2>{{ __('What passengers say') }}</h2>
            @foreach($reviews as $review)
                <div class="tb-row"><div><strong>{{ $review->user->name }}</strong> <span style="color:#b45309;" aria-label="{{ $review->rating }}/5">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                    @if($review->comment)<div class="tb-text" style="font-size:14px;">{{ $review->comment }}</div>@endif
                    <p>{{ $review->trip->title }}, {{ $review->created_at->timezone(site_tz())->format('d M Y') }}</p></div></div>
            @endforeach
        </section>
    @endif

    @if($past->isNotEmpty())
        <section class="tb-panel" style="margin-top:26px;"><h2>{{ __('Completed trips') }}</h2>
            @foreach($past as $trip)
                <div class="tb-row"><div><strong>{{ $trip->title }}</strong><p>{{ $trip->from_place }} → {{ $trip->destination }}, {{ $trip->departs_at->timezone(site_tz())->format('d M Y') }}</p></div><a class="tb-btn tb-btn-line tb-btn-sm" href="{{ route('trip-board.show', $trip->slug) }}">{{ __('View trip') }}</a></div>
            @endforeach
        </section>
    @endif
</div>
@endsection
