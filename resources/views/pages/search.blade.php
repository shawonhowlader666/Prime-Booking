<x-layout title="Search">
    @if(mb_strlen($query) < 2)<p class="muted">{{ __('Type at least 2 letters or numbers in the search box.') }}</p>
    @elseif(collect($results)->every->isEmpty())<div class="card none">{{ __('Nothing found for') }} “{{ $query }}”.</div>@endif
    @if($results['reservations']->isNotEmpty())
        <section class="card"><header><h2>{{ __('Bookings') }}</h2></header><div class="scroll"><table class="table"><tbody>@foreach($results['reservations'] as $r)<tr><td><a href="{{ route('reservations.show', $r) }}">{{ $r->reservation_code }}</a></td><td>{{ $r->guest->full_name }}</td><td>{{ $r->room?->room_number }}</td><td class="nowrap">{{ $r->check_in_date->translatedFormat('d M Y') }}</td><td><x-status :value="$r->status" /></td></tr>@endforeach</tbody></table></div></section>
    @endif
    @if($results['guests']->isNotEmpty())
        <section class="card"><header><h2>{{ __('Guests') }}</h2></header><div class="scroll"><table class="table"><tbody>@foreach($results['guests'] as $g)<tr><td><a href="{{ route('guests.show', $g) }}">{{ $g->full_name }}</a></td><td>{{ $g->phone }}</td><td>{{ $g->email }}</td></tr>@endforeach</tbody></table></div></section>
    @endif
    @if($results['rooms']->isNotEmpty())
        <section class="card"><header><h2>{{ __('Rooms') }}</h2></header><div class="scroll"><table class="table"><tbody>@foreach($results['rooms'] as $room)<tr><td class="strong">{{ $room->room_number }}</td><td>{{ $room->roomType->name }}</td><td><x-status :value="$room->status" /></td></tr>@endforeach</tbody></table></div></section>
    @endif
</x-layout>
