<x-layout title="Dashboard">
    <x-slot:actions>@can('reservations.manage')<a class="btn go" href="{{ route('reservations.create') }}">{{ __('New booking') }}</a>@endcan</x-slot:actions>

    @if($kpis['total_rooms'] === 0 && auth()->user()->can('rooms.setup'))
        <div class="note warn">{{ __('Start here:') }} <a href="{{ route('room-types') }}">{{ __('add room types and prices') }}</a>, {{ __('then') }} <a href="{{ route('floors') }}">{{ __('add floors and rooms') }}</a>.</div>
    @endif
    @if($kpis['overbooked'] > 0)
        <div class="note bad" role="alert">{{ $kpis['overbooked'] }} {{ __('online bookings have no free room. Open Bookings and give each one a room.') }}</div>
    @endif

    <div class="stats">
        @can('reservations.view')<x-stat label="Today Booking" :now="$kpis['today_bookings']" :before="$kpis['yesterday_bookings']" since="From yesterday">{{ $kpis['today_bookings'] }}</x-stat>@endcan
        @can('billing.view')
            <x-stat label="Received today" :now="$kpis['today_revenue']" :before="$kpis['yesterday_revenue']" since="From yesterday">@taka($kpis['today_revenue'])</x-stat>
            <x-stat label="Received this month" :now="$kpis['month_revenue']" :before="$kpis['last_month_revenue']" since="From the same days last month">@taka($kpis['month_revenue'])</x-stat>
            <x-stat label="Unpaid bills">@taka($kpis['unpaid'])</x-stat>
        @endcan
        <x-stat label="Rooms in use">{{ $kpis['occupied_rooms'] }} / {{ $kpis['total_rooms'] }} <span class="badge bg-primary">{{ $kpis['occupancy_rate'] }}%</span></x-stat>
        <x-stat label="Ready rooms">{{ $kpis['available_rooms'] }}</x-stat>
        <x-stat label="To clean">{{ $kpis['dirty_rooms'] }}</x-stat>
        <x-stat label="Out of service">{{ $kpis['maintenance_rooms'] }}</x-stat>
        @can('settings.manage')<x-stat label="Plan days left">{{ auth()->user()->hotel->daysUntilExpiry() ?? __('No end date') }}</x-stat>@endcan
    </div>

    @if($bookings || $revenue)
        <section class="card"><header><h2>{{ __('Reservations') }}, {{ __('last 14 days') }}</h2></header>
            <div class="body"><div class="chart" data-chart="{{ json_encode(['kind' => 'days', 'labels' => array_map(fn ($i) => today()->subDays(13 - $i)->translatedFormat('d M'), range(0, 13)),
                'bars' => $bookings ? ['name' => __('New bookings'), 'data' => $bookings] : null, 'line' => $revenue ? ['name' => __('Payments received'), 'data' => array_column($revenue, 'amount')] : null]) }}"></div></div></section>
    @endif

    @if($myTasks->isNotEmpty())
        <section class="card"><header><h2>{{ __('My cleaning tasks') }}</h2></header>
            <div class="scroll"><table class="table"><tbody>@foreach($myTasks as $task)<tr><td class="strong"><a href="{{ route('housekeeping.room', $task->room) }}">{{ __('Room') }} {{ $task->room->room_number }}</a></td><td>{{ $task->notes }}</td><td><x-status :value="$task->priority" /></td><td><x-status :value="$task->status" /></td></tr>@endforeach</tbody></table></div></section>
    @endif

    @can('reservations.view')
        @foreach([['Arriving', $arrivals, $kpis['today_check_ins']], ['Leaving', $departures, $kpis['today_check_outs']]] as [$name, $list, $count])
            <section class="card"><header><h2>{{ __($name) }} ({{ $count }})</h2>@if(auth()->user()->hotel->hasMenu('desk'))<a href="{{ route('desk') }}">{{ __('Open front desk') }}</a>@endif</header>
                <div class="scroll"><table class="table"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Room type') }}</th><th>{{ __('Room') }}</th><th>{{ __('Check-in') }}</th><th>{{ __('Check-out') }}</th><th class="num">{{ __('Total') }}</th><th class="num">{{ __('Due') }}</th></tr></thead><tbody>
                    @forelse($list as $r)
                        <tr><td><a class="strong" href="{{ route('reservations.show', $r) }}">{{ $r->guest->full_name }}</a></td><td>{{ $r->roomType->name }}</td><td>{{ $r->room?->room_number ?? '—' }}</td><td class="nowrap">{{ $r->check_in_date->translatedFormat('d M Y') }}</td><td class="nowrap">{{ $r->check_out_date->translatedFormat('d M Y') }}</td><td class="num">@taka($r->total_amount)</td><td class="num">@taka($r->balance_amount)</td></tr>
                    @empty<tr><td colspan="7" class="none">{{ __('Nobody today.') }}</td></tr>@endforelse
                </tbody></table></div></section>
        @endforeach
    @endcan
    <x-slot:scripts><x-chart-files /></x-slot:scripts>
</x-layout>
