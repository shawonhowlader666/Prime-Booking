<x-layout title="Room QR codes">
    <x-slot:actions><button class="btn go" data-print>{{ __('Print') }}</button></x-slot:actions>
    <p class="muted noprint">{{ __('Put the code on the room door. Staff scan it to see the task and mark the room clean.') }}</p>
    <section class="card"><div class="body rooms">@foreach($rooms as $room)<div class="room" style="align-items:center">{!! \App\Support\QrCode::svg(route('housekeeping.room', $room)) !!}<b>{{ $room->room_number }}</b></div>@endforeach</div></section>
</x-layout>
