{{-- Under every admin and vendor list, as in SaaS Management: "1–12 of 340" and rows per page on the left, page numbers on the right. --}}
@php $total = $paginator->total(); $first = $paginator->firstItem() ?? 0; @endphp
<div class="tba-pager" data-total="{{ $total }}" data-first="{{ $first ?: 1 }}" data-page="{{ $paginator->getPageName() }}">
    <span class="tba-range">{{ $total ? $first . '–' . $paginator->lastItem() . ' of ' . number_format($total) : '0 of 0' }}</span>
    <select class="form-select" data-pb-enhanced="1" data-tba-rows aria-label="Rows per page">@foreach(panel_rows() as $size)<option value="{{ $size }}" @selected($paginator->perPage() === $size)>{{ $size }} / page</option>@endforeach</select>
    <nav aria-label="Pages">
        @foreach($paginator->onEachSide(1)->linkCollection() as $link)
            @php
                $side = $loop->first ? 'left' : ($loop->last ? 'right' : null);
                $name = $side ? ($side === 'left' ? 'Previous page' : 'Next page') : 'Page ' . $link['label'];
            @endphp
            @if($link['url'] && ! $link['active'])<a href="{{ $link['url'] }}" aria-label="{{ $name }}">@if($side)<i class="fa-solid fa-chevron-{{ $side }}"></i>@else{{ $link['label'] }}@endif</a>
            @elseif($link['active'])<span class="on" aria-current="page">{{ $link['label'] }}</span>
            @else<span class="off" aria-hidden="true">@if($side)<i class="fa-solid fa-chevron-{{ $side }}"></i>@else•••@endif</span>@endif
        @endforeach
    </nav>
</div>
