@extends('layouts.main', ['activePage' => 'trip-board'])

@push('styles')
<link rel="stylesheet" href="{{ asset('css/trip-board.css') }}?v={{ @filemtime(public_path('css/trip-board.css')) }}">
@endpush

@section('content')
<div class="tb">
    @yield('trip_hero')
    <div class="tb-wrap">
        @if(session('error'))<div class="tb-note bad" style="margin-top:18px;" role="alert">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="tb-note bad" style="margin-top:18px;" role="alert">{{ __('Please check these:') }} {{ implode(' ', array_unique($errors->all())) }}</div>@endif
        @yield('trip')
    </div>
</div>
<script src="{{ asset('js/place-suggest.js') }}?v={{ @filemtime(public_path('js/place-suggest.js')) }}" defer></script>
<script src="{{ asset('js/voice-clips.js') }}?v={{ @filemtime(public_path('js/voice-clips.js')) }}" defer></script>
@endsection
