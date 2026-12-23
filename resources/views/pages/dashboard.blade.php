<x-layout title="Dashboard">
    <x-slot:actions>@can('reservations.manage')<a class="btn go" href="{{ route('reservations.create') }}">{{ __('New booking') }}</a>@endcan</x-slot:actions>

    @if($kpis['total_rooms'] === 0 && auth()->user()->can('rooms.setup'))
        <div class="note warn">{{ __('Start here:') }} <a href="{{ route('room-types') }}">{{ __('add room types and prices') }}</a>, {{ __('then') }} <a href="{{ route('floors') }}">{{ __('add floors and rooms') }}</a>.</div>
    @endif
    @if($kpis['overbooked'] > 0)
        <div class="note bad" role="alert">{{ $kpis['overbooked'] }} {{ __('online bookings have no free room. Open Bookings and give each one a room.') }}</div>
    @endif

    <div class="stats">
        <x-stat label="Rooms in use">{{ $kpis['occupied_rooms'] }} / {{ $kpis['total_rooms'] }}</x-stat>
        <x-stat label="Occupancy">{{ $kpis['occupancy_rate'] }}%</x-stat>
        <x-stat label="Ready rooms">{{ $kpis['available_rooms'] }}</x-stat>
        <x-stat label="To clean">{{ $kpis['dirty_rooms'] }}</x-stat>
        <x-stat label="Out of service">{{ $kpis['maintenance_rooms'] }}</x-stat>
        @can('settings.manage')<x-stat label="Plan days left">{{ auth()->user()->hotel->daysUntilExpiry() ?? __('No end date') }}</x-stat>@endcan
        @can('billing.view')
            <x-stat label="Received today">@taka($kpis['today_revenue'])</x-stat>
            <x-stat label="Received this month">@taka($kpis['month_revenue'])</x-stat>
            <x-stat label="Unpaid bills">@taka($kpis['unpaid'])</x-stat>
        @endcan
    </div>

    @if($myTasks->isNotEmpty())
        <section class="card"><header><h2>{{ __('My cleaning tasks') }}</h2></header>
            <div class="scroll"><table><tbody>@foreach($myTasks as $task)<tr><td class="strong"><a href="{{ route('housekeeping.room', $task->room) }}">{{ __('Room') }} {{ $task->room->room_number }}</a></td><td>{{ $task->notes }}</td><td><x-status :value="$task->priority" /></td><td><x-status :value="$task->status" /></td></tr>@endforeach</tbody></table></div></section>
    @endif

    @can('reservations.view')
        <div class="grid">
            @foreach([['Arriving', $arrivals, $kpis['today_check_ins'], 'check_in_date'], ['Leaving', $departures, $kpis['today_check_outs'], 'check_out_date']] as [$name, $list, $count, $date])
                <section class="card"><header><h2>{{ __($name) }} ({{ $count }})</h2><a href="{{ route('desk') }}">{{ __('Open front desk') }}</a></header>
                    <div class="scroll"><table><tbody>
                        @forelse($list as $r)
                            <tr><td><a class="strong" href="{{ route('reservations.show', $r) }}">{{ $r->guest->full_name }}</a><div class="muted small">{{ $r->roomType->name }}</div></td><td>{{ $r->room?->room_number ?? '—' }}</td><td class="nowrap">{{ $r->$date->translatedFormat('d M') }}</td></tr>
                        @empty<tr><td class="none">{{ __('Nobody today.') }}</td></tr>@endforelse
                    </tbody></table></div></section>
            @endforeach
        </div><br>
    @endcan

    @if($revenue)
        @php($top = max(1, max(array_column($revenue, 'amount'))))
        <section class="card"><header><h2>{{ __('Payments received, last 14 days') }}</h2></header>
            <div class="body"><div class="bars">@foreach($revenue as $day)<div title="{{ $day['label'] }}: {{ \App\Support\Money::format($day['amount']) }}"><i style="height:{{ round($day['amount'] / $top * 80, 1) }}%"></i><span>{{ $day['label'] }}</span></div>@endforeach</div></div></section>
    @endif
</x-layout>
