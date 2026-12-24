{{-- Summary cards, the KPI card of the SaaS dashboard. $cards: [label, value, Font Awesome icon, colour, note?, link?][] --}}
@props(['cards'])
<div class="tba-sum is-{{ count($cards) }}">
    @foreach($cards as $card)
        @php [$label, $value, $icon, $colour] = $card; $value = preg_replace('/\bBDT\s*(?=[\d,.])/', '৳', (string) $value); $note = $card[4] ?? null; $link = $card[5] ?? null; @endphp
        <{{ $link ? 'a' : 'div' }} class="tba-w" style="--acc:{{ $colour }};" @if($link) href="{{ $link }}" @endif><div><span>{{ $label }}</span><strong>{{ $value }}</strong>@if($note)<small>{{ $note }}</small>@endif</div><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></{{ $link ? 'a' : 'div' }}>
    @endforeach
</div>
