@props(['of'])
@if($of->hasPages())
    <div class="pager">
        <span class="muted">@if(method_exists($of, 'lastPage')){{ __('Showing :from to :to of :total entries', ['from' => $of->firstItem(), 'to' => $of->lastItem(), 'total' => $of->total()]) }}@else{{ __('Page') }} {{ $of->currentPage() }}@endif</span>
        <nav aria-label="{{ __('Pages') }}"><ul class="pagination">
            <li @class(['page-item', 'disabled' => ! $of->previousPageUrl()])><a class="page-link" @if($of->previousPageUrl()) href="{{ $of->previousPageUrl() }}" rel="prev" @endif>{{ __('Previous') }}</a></li>
            @if(method_exists($of, 'lastPage'))
                @foreach(range(max(1, min($of->currentPage(), $of->lastPage()) - 2), min($of->lastPage(), $of->currentPage() + 2)) as $n)<li @class(['page-item', 'active' => $n === $of->currentPage()])><a class="page-link" href="{{ $of->url($n) }}" @if($n === $of->currentPage()) aria-current="page" @endif>{{ $n }}</a></li>@endforeach
            @endif
            <li @class(['page-item', 'disabled' => ! $of->nextPageUrl()])><a class="page-link" @if($of->nextPageUrl()) href="{{ $of->nextPageUrl() }}" rel="next" @endif>{{ __('Next') }}</a></li>
        </ul></nav>
    </div>
@endif
