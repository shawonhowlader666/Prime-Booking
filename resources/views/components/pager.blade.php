@props(['of'])
@if($of->hasPages())
    <div class="pager">
        <span class="muted small">{{ __('Page') }} {{ $of->currentPage() }}@if(method_exists($of, 'lastPage')) / {{ $of->lastPage() }} · {{ $of->total() }} {{ __('in total') }}@endif</span>
        <span class="row">
            @if($of->previousPageUrl())<a class="btn sm" href="{{ $of->previousPageUrl() }}" rel="prev">{{ __('Previous') }}</a>@endif
            @if($of->nextPageUrl())<a class="btn sm" href="{{ $of->nextPageUrl() }}" rel="next">{{ __('Next') }}</a>@endif
        </span>
    </div>
@endif
