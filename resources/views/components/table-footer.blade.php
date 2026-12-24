{{-- Range, rows per page and page numbers under a panel list. --}}
@props(['items', 'perPage' => null])
@if($items instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
    @include('vendor.pagination.panel', ['paginator' => $items])
@endif
