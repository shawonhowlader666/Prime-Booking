@props(['except' => null])
{{-- Links to the destination pages, in the language of this page. --}}
@php $bn = app()->getLocale() === 'bn'; @endphp
<nav class="tb-guides" aria-label="{{ __('Popular boat trips') }}">
    <h2>{{ __('Popular boat trips') }}</h2>
    <div class="tb-chips">
        @foreach(\App\Services\Trips\TripGuides::all() as $slug => $guide)
            @continue($slug === $except)
            <a class="tb-chip" href="{{ \App\Services\Trips\TripGuides::url($slug, $bn ? 'bn' : 'en') }}">{{ $guide[$bn ? 'bn' : 'en']['name'] }}</a>
        @endforeach
    </div>
</nav>
