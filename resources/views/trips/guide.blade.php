@extends('trips.layout')

@php
    use App\Services\Trips\TripGuides;
    $lang  = app()->getLocale() === 'bn' ? 'bn' : 'en';
    $here  = TripGuides::url($slug, $lang);
    $photo = $trips->map->bannerUrl()->filter()->first();
@endphp

@section('title', $guide['title'] . ' | Prime Booking')
@section('meta_description', $guide['intro'])
@section('meta_keywords', $guide['name'] . ', ' . $other['name'] . ', ' . $guide['title'] . ', ' . $other['title'])
@section('canonical_url', $here)
@section('og_title', $guide['title'])
@section('og_description', $guide['intro'])
@if($photo) @section('og_image', $photo) @endif
@section('extra_meta')
<x-trips.languages :en="TripGuides::url($slug, 'en')" :bn="TripGuides::url($slug, 'bn')" />
@endsection
@section('schema')
<script type="application/ld+json">
{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Prime Booking', 'item' => url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => __('Trip Board'), 'item' => TripGuides::boardUrl($lang)],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $guide['name'], 'item' => $here],
]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
</script>
@endsection

@section('trip')
<div style="padding-top:22px;">
    <p style="margin-bottom:14px;"><a href="{{ TripGuides::boardUrl($lang) }}" style="color:#047857; font-weight:600;"><i class="fa-solid fa-arrow-left"></i> {{ __('Trip Board') }}</a></p>
    <h1 class="tb-guide-h1">{{ $guide['title'] }}</h1>
    <p class="tb-guide-intro">{{ $guide['intro'] }}</p>

    <div class="tb-bar"><h2>{{ __('Open trips to :place', ['place' => $guide['name']]) }}</h2></div>
    @forelse($trips as $trip)
        <x-trips.card :trip="$trip" />
    @empty
        <div class="tb-empty">
            <i class="fa-solid fa-sailboat"></i>
            <h3>{{ __('No open trip to :place right now', ['place' => $guide['name']]) }}</h3>
            <p>{{ __('New trips are added by boat owners and tour groups. Going there yourself? Post your boat and fill the empty seats.') }}</p>
            <a class="tb-btn tb-btn-line" href="{{ TripGuides::boardUrl($lang) }}">{{ __('Show all trips') }}</a>
            <a class="tb-btn tb-btn-main" href="{{ route('trip-board.create') }}">{{ __('Post a trip') }}</a>
        </div>
    @endforelse

    <section class="tb-panel tb-guide">
        <h2>{{ __('Where the boats leave from') }}</h2><p>{{ $guide['from'] }}</p>
        <h2>{{ __('Best time to go') }}</h2><p>{{ $guide['when'] }}</p>
        <h2>{{ __('Before you book') }}</h2><p>{{ $guide['check'] }}</p>
    </section>
    <x-trips.guides :except="$slug" />
</div>
@endsection
