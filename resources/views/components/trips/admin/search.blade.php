{{-- Search box of a list, with the button on its right. $keep are the filters that stay as they are. The slot takes more fields. --}}
@props(['value' => '', 'hint', 'keep' => []])
<form class="tba-find pb-std-off" method="get">
    @foreach($keep as $name => $kept)@if((string) $kept !== '')<input type="hidden" name="{{ $name }}" value="{{ $kept }}">@endif @endforeach
    {{ $slot }}
    <div class="tba-q"><input class="form-control" data-pb-enhanced="1" type="search" name="search" value="{{ $value }}" placeholder="{{ $hint }}" aria-label="{{ $hint }}"><button title="Search" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button></div>
</form>
