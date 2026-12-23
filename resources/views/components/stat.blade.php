@props(['label', 'href' => null])
@if($href)<a href="{{ $href }}">@else<div>@endif
    <div class="k">{{ __($label) }}</div><div class="v">{{ $slot }}</div>
@if($href)</a>@else</div>@endif
