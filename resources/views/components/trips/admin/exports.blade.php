{{-- Excel, PDF and Print of a list. $for is the id of one table; without it, the list on screen, all its pages. --}}
@props(['for' => ''])
<div class="tba-xs" role="group" aria-label="Export" data-for="{{ $for }}">
    @foreach(['excel' => ['Excel', 'fa-file-excel'], 'pdf' => ['PDF', 'fa-file-pdf'], 'print' => ['Print', 'fa-print']] as $kind => [$label, $icon])
        <button type="button" class="tba-x is-{{ $kind }}" data-tba-export="{{ $kind }}" title="{{ $label }}" aria-label="{{ $label }}"><i class="fa-solid {{ $icon }}"></i><span>{{ $label }}</span></button>
    @endforeach
</div>
