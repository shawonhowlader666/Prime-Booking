<x-layout title="Booking board">
    @php($start = \Carbon\CarbonImmutable::parse($board['dates'][0]))
    <x-slot:actions>
        <a class="btn" href="{{ route('matrix', ['start_date' => $start->subDays($days)->toDateString(), 'days' => $days, 'room_type_id' => $roomTypeId]) }}">{{ __('Previous') }}</a>
        <a class="btn" href="{{ route('matrix', ['days' => $days, 'room_type_id' => $roomTypeId]) }}">{{ __('Today') }}</a>
        <a class="btn" href="{{ route('matrix', ['start_date' => $start->addDays($days)->toDateString(), 'days' => $days, 'room_type_id' => $roomTypeId]) }}">{{ __('Next') }}</a>
    </x-slot:actions>
    @if($board['unassigned']->isNotEmpty())
        <div class="note warn">{{ __('No room given yet:') }} @foreach($board['unassigned'] as $r)<a href="{{ route('reservations.show', $r) }}">{{ $r->guest->full_name }} ({{ $r->check_in_date->translatedFormat('d M') }}, {{ $r->roomType->name }})</a>@unless($loop->last), @endunless @endforeach</div>
    @endif
    <section class="card">
        <header><form class="filters">
            <x-field name="start_date" label="From" type="date" :value="$start->toDateString()" />
            <x-field name="days" label="Days" type="select" :value="$days" :options="[7 => 7, 14 => 14, 31 => 31]" />
            <x-field name="room_type_id" label="Room type" type="select" :value="$roomTypeId" :options="['' => 'All'] + $roomTypes->pluck('name', 'id')->all()" />
            <button class="btn">{{ __('Show') }}</button></form></header>
        <div class="scroll"><table class="board">
            <thead><tr><th>{{ __('Room') }}</th>@foreach($board['dates'] as $date)@php($d = \Carbon\CarbonImmutable::parse($date))<th @class(['today' => $d->isToday()])>{{ $d->format('D') }}<br>{{ $d->translatedFormat('d M') }}<br><span class="muted">{{ $board['total_rooms'] - $board['daily'][$date] }}</span></th>@endforeach</tr></thead>
            <tbody>
            @forelse($board['rows'] as $row)
                @php($off = in_array($row['room']->status, \App\Services\AvailabilityService::NOT_SELLABLE, true))
                <tr><td><b>{{ $row['room']->room_number }}</b> <span class="muted small">{{ $row['room']->roomType->name }}</span></td>
                    @foreach($board['dates'] as $date)
                        @php($slot = $row['nights'][$date] ?? null)
                        <td @class(['off' => $off && ! $slot])>
                            @if($slot)<a @class(['slot', 'in' => $slot['booking']->status === 'CHECKED_IN']) href="{{ route('reservations.show', $slot['booking']) }}" title="{{ $slot['booking']->guest->full_name }}, {{ $slot['booking']->check_in_date->translatedFormat('d M') }} – {{ $slot['booking']->check_out_date->translatedFormat('d M') }}">{{ $slot['first'] ? $slot['booking']->guest->first_name : '·' }}</a>
                            @elseif(! $off && $date >= today()->toDateString() && auth()->user()->can('reservations.manage'))<a class="free" href="{{ route('reservations.create', ['room_type_id' => $row['room']->room_type_id, 'room_id' => $row['room']->id, 'check_in_date' => $date]) }}" aria-label="{{ __('New booking') }} {{ $row['room']->room_number }} {{ $date }}">+</a>@endif
                        </td>
                    @endforeach</tr>
            @empty<tr><td colspan="{{ count($board['dates']) + 1 }}" class="none">{{ __('No rooms yet.') }}</td></tr>@endforelse
            </tbody></table></div>
        <div class="body small muted">{{ __('The number under each date is free rooms. Blue: booked. Green: guest is in the room. Striped: out of service.') }}</div>
    </section>
</x-layout>
