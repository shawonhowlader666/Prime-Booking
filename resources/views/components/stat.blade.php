@props(['label', 'href' => null, 'now' => null, 'before' => null, 'since' => null])
@if($href)<a href="{{ $href }}">@else<div>@endif
    <div class="k">{{ __($label) }}</div><div class="v">{{ $slot }}</div>
    {{-- A percentage only when there is something real to compare with. --}}
    @php($change = $before > 0 ? (int) round(($now - $before) / $before * 100) : null)
    @if($change !== null && $change < 1000)<div class="mt-2"><span class="badge {{ $change < 0 ? 'bg-danger' : 'bg-success' }}">{{ $change >= 0 ? '+' : '' }}{{ $change }}%</span> <span class="muted small">{{ __($since) }}</span></div>@endif
@if($href)</a>@else</div>@endif
