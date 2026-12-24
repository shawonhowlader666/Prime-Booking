@extends('trips.layout')

@section('title', __('Boat trips in Bangladesh: book seats on a launch, ship or houseboat') . ' | Prime Booking')
@section('meta_description', __('Boat trips across Bangladesh with seats left: nouka, trawler, speedboat, houseboat, launch and ship. Book a seat or post your own trip.'))
@section('canonical_url', \App\Services\Trips\TripGuides::boardUrl(request()->routeIs('trip-board.bn.*') ? 'bn' : 'en'))
@section('og_title', __('Boat trips in Bangladesh: book seats on a launch, ship or houseboat'))
@section('og_description', __('Boat trips across Bangladesh with seats left: nouka, trawler, speedboat, houseboat, launch and ship. Book a seat or post your own trip.'))
@if($slides->isNotEmpty()) @section('og_image', $slides->first()->url) @endif
@section('extra_meta')
<x-trips.languages :en="\App\Services\Trips\TripGuides::boardUrl('en')" :bn="\App\Services\Trips\TripGuides::boardUrl('bn')" />
@endsection

@section('trip_hero')
<header class="tb-hero {{ $slides->isNotEmpty() ? 'has-slides' : '' }}" @if($slides->count() > 1) id="tbSlides" @endif>
    @foreach($slides as $slide)
        <div class="tb-slide {{ $loop->first ? 'on' : '' }}">
            <img @if($loop->first) src="{{ $slide->url }}" fetchpriority="high" @else data-src="{{ $slide->url }}" @endif alt="{{ $slide->title }}">
            @if($slide->title)
                <div class="tb-wrap tb-slide-name">
                    @if($slide->link)<a href="{{ $slide->link }}"><i class="fa-solid fa-location-dot"></i> {{ $slide->title }}</a>@else<span><i class="fa-solid fa-location-dot"></i> {{ $slide->title }}</span>@endif
                </div>
            @endif
        </div>
    @endforeach
    <div class="tb-wrap tb-hero-row">
        <div>
            <h1>{{ __('Trip Board') }}</h1>
            <p>{{ __('See which nouka, trawler, speedboat, launch or ship still has seats, and book. Leaving with empty seats? Post your boat trip.') }}</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            @auth<a class="tb-btn tb-btn-line" href="{{ route('trip-board.mine') }}">{{ __('My trips') }}</a>@endauth
            <a class="tb-btn tb-btn-gold" href="{{ route('trip-board.create') }}"><i class="fa-solid fa-plus"></i> {{ __('Post a trip') }}</a>
        </div>
    </div>
    @if($slides->count() > 1)
        <div class="tb-wrap tb-dots">
            <button type="button" class="tb-play" aria-label="{{ __('Pause slides') }}" data-play="{{ __('Play slides') }}" data-pause="{{ __('Pause slides') }}"><i class="fa-solid fa-pause" aria-hidden="true"></i></button>
            @foreach($slides as $slide)<button type="button" class="tb-dot" aria-label="{{ __('Slide :n', ['n' => $loop->iteration]) }}{{ $slide->title ? ': ' . $slide->title : '' }}" @if($loop->first) aria-current="true" @endif></button>@endforeach
        </div>
        <script>
        (function () {
            const hero = document.getElementById('tbSlides'), slides = [...hero.querySelectorAll('.tb-slide')], dots = [...hero.querySelectorAll('.tb-dot')], play = hero.querySelector('.tb-play');
            let now = 0, timer = null, paused = matchMedia('(prefers-reduced-motion: reduce)').matches, held = false;
            const load = i => { const img = slides[i].querySelector('img'); if (img.dataset.src) { img.src = img.dataset.src; delete img.dataset.src; } };
            const show = i => {
                now = (i + slides.length) % slides.length; load(now); load((now + 1) % slides.length);
                slides.forEach((s, k) => s.classList.toggle('on', k === now));
                dots.forEach((d, k) => k === now ? d.setAttribute('aria-current', 'true') : d.removeAttribute('aria-current'));
            };
            const run = () => {
                clearInterval(timer);
                if (!paused && !held && !document.hidden) timer = setInterval(() => show(now + 1), 5500);
                play.firstElementChild.className = 'fa-solid fa-' + (paused ? 'play' : 'pause');
                play.setAttribute('aria-label', paused ? play.dataset.play : play.dataset.pause);
            };
            const hold = on => () => { held = on; run(); };
            dots.forEach((d, i) => d.addEventListener('click', () => { show(i); run(); }));
            play.addEventListener('click', () => { paused = !paused; run(); });
            hero.addEventListener('mouseenter', hold(true)); hero.addEventListener('mouseleave', hold(false));
            hero.addEventListener('focusin', e => { if (e.target.matches(':focus-visible')) hold(true)(); }); hero.addEventListener('focusout', hold(false));
            let x = null;
            hero.addEventListener('touchstart', e => { x = e.touches[0].clientX; }, {passive: true});
            hero.addEventListener('touchend', e => { const d = e.changedTouches[0].clientX - x; if (Math.abs(d) > 45) { show(now + (d < 0 ? 1 : -1)); run(); } }, {passive: true});
            document.addEventListener('visibilitychange', run);
            addEventListener('load', () => load(1)); run();
        })();
        </script>
    @endif
</header>
<div class="tb-wrap">
    <form class="tb-filter" method="get" action="{{ route('trip-board.index') }}">
        <div><label for="q">{{ __('Going to') }}</label><input class="tb-input" id="q" name="q" maxlength="100" data-places="{{ route('geo.places') }}" data-popular="to" value="{{ $filters['q'] }}" placeholder="{{ __('Sundarbans, Tanguar Haor...') }}"></div>
        <div><label for="from">{{ __('Leaving from') }}</label><input class="tb-input" id="from" name="from" maxlength="100" data-places="{{ route('geo.places') }}" data-popular="from" value="{{ $filters['from'] }}" placeholder="{{ __('Dhaka') }}"></div>
        <div><label for="date">{{ __('Date') }}</label><input class="tb-input" id="date" type="date" name="date" value="{{ $filters['date'] }}"></div>
        <div class="f-sort"><label for="sort">{{ __('Sort by') }}</label>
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
            <i class="fa-solid fa-sailboat"></i>
            <h3>{{ __('No open trip matches this') }}</h3>
            <p>{{ __('Try another place or date, or be the first to post one.') }}</p>
            <a class="tb-btn tb-btn-line" href="{{ route('trip-board.index') }}">{{ __('Show all trips') }}</a>
            <a class="tb-btn tb-btn-main" href="{{ route('trip-board.create') }}">{{ __('Post a trip') }}</a>
        </div>
    @endforelse
    <div class="d-flex justify-content-center mt-4">{{ $trips->links('pagination::bootstrap-5') }}</div>
    <x-trips.guides />
@endsection
