{{-- Under a list, as in SaaS Management: "1–12 of 340" and rows per page on the left, page numbers on the right. --}}
@props(['items'])
@php $total = $items->total(); $sizes = \App\Http\Controllers\Admin\TripBoardController::ROWS; @endphp
<div class="tba-pager">
    <span class="tba-range">{{ $total ? $items->firstItem() . '–' . $items->lastItem() . ' of ' . number_format($total) : '0 of 0' }}</span>
    <select class="form-select" data-pb-enhanced="1" data-tba-rows aria-label="Rows per page">@foreach($sizes as $size)<option value="{{ $size }}" @selected($items->perPage() === $size)>{{ $size }} / page</option>@endforeach</select>
    <nav aria-label="Pages">
        @foreach($items->onEachSide(1)->linkCollection() as $link)
            @php
                $side  = $loop->first ? 'left' : ($loop->last ? 'right' : null);
                $name  = $side ? ($side === 'left' ? 'Previous page' : 'Next page') : 'Page ' . $link['label'];
            @endphp
            @if($link['url'] && ! $link['active'])<a href="{{ $link['url'] }}" aria-label="{{ $name }}">@if($side)<i class="fa-solid fa-chevron-{{ $side }}"></i>@else{{ $link['label'] }}@endif</a>
            @elseif($link['active'])<span class="on" aria-current="page">{{ $link['label'] }}</span>
            @else<span class="off" aria-hidden="true">@if($side)<i class="fa-solid fa-chevron-{{ $side }}"></i>@else•••@endif</span>@endif
        @endforeach
    </nav>
</div>
