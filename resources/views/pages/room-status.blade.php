<x-layout title="Room status">
    @forelse($floors as $floor => $rooms)
        <section class="card"><header><h2>{{ __('Floor') }} {{ $floor }}</h2><span class="muted small">{{ $rooms->where('status', 'AVAILABLE')->count() }} / {{ $rooms->count() }} {{ __('ready') }}</span></header><div class="body rooms">
            @foreach($rooms as $room)
                <div class="room {{ $room->status }}"><b>{{ $room->room_number }}</b><span class="small">{{ $room->roomType->name }}</span>
                    @if($room->currentReservation)<a class="small" href="{{ route('reservations.show', $room->currentReservation) }}">{{ $room->currentReservation->guest->full_name }}</a><span class="small muted">{{ __('until :date', ['date' => $room->currentReservation->check_out_date->translatedFormat('d M')]) }}</span>
                    @elsecan('rooms.status')<form method="POST" action="{{ route('rooms.set-status', $room) }}">@csrf<select name="status" data-auto aria-label="{{ __('Status') }} {{ $room->room_number }}">@foreach(collect(\App\Http\Controllers\Web\RoomController::STATUSES)->except('OCCUPIED') as $key => $text)<option value="{{ $key }}" @selected($room->status === $key)>{{ __($text) }}</option>@endforeach</select></form>
                    @else<x-status :value="$room->status" />@endif</div>
            @endforeach
        </div></section>
    @empty<div class="card none">{{ __('No rooms yet.') }}</div>@endforelse
</x-layout>
