{{-- Tab card, as on the Customer Bills page. $tabs: [key => [label, count|null]]; $param is the filter in the address; $keep are the other filters. The slot is the search on the right. --}}
@props(['tabs', 'on', 'route', 'param' => 'status', 'keep' => []])
<div class="tba-tabs">
    <nav aria-label="Filter">
        @foreach($tabs as $key => [$label, $count])
            <a class="{{ (string) $on === (string) $key ? 'on' : '' }}" @if((string) $on === (string) $key) aria-current="page" @endif href="{{ route($route, array_filter([$param => $key] + $keep, fn ($v) => (string) $v !== '')) }}">{{ $label }}@if($count !== null) ({{ number_format($count) }})@endif</a>
        @endforeach
    </nav>
    {{ $slot }}
</div>
