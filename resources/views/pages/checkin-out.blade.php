<x-layout title="Arrivals & departures">
    <x-slot:actions>@can('reservations.manage')<a class="btn go" href="{{ route('reservations.create') }}">{{ __('New booking') }}</a>@endcan</x-slot:actions>
    @foreach([['Arriving', $arrivals, 'checkin', 'Check in'], ['Leaving', $departures, 'checkout', 'Check out'], ['Staying', $inHouse, null, null]] as [$name, $list, $act, $button])
        <section class="card"><header><h2>{{ __($name) }} ({{ $list->count() }})</h2></header>
            <div class="scroll"><table class="table">
                <thead><tr><th>{{ __('Guest') }}</th><th>{{ __('Room') }}</th><th>{{ __('Stay') }}</th><th class="num">{{ __('Due') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($list as $r)
                    <tr><td><a class="strong" href="{{ route('reservations.show', $r) }}">{{ $r->guest->full_name }}</a><div class="muted small">{{ $r->guest->phone }}</div></td>
                        <td>{{ $r->room?->room_number ?? __('Not given') }}<div class="muted small">{{ $r->roomType->name }}</div></td>
                        <td class="nowrap">{{ $r->check_in_date->translatedFormat('d M') }} – {{ $r->check_out_date->translatedFormat('d M') }}
                            @if($act === 'checkin' && $r->check_in_date->lt(today())) <span class="tag warn">{{ __('Late') }}</span>@endif
                            @if($act === 'checkout' && $r->check_out_date->lt(today())) <span class="tag bad">{{ __('Overdue') }}</span>@endif</td>
                        <td class="num">@taka($r->balance_amount)</td>
                        <td class="right">
                            @can('reservations.manage')
                                @if($act === 'checkin' || ($act === 'checkout' && $r->balance_amount <= 0))
                                    <form method="POST" action="{{ route('reservations.'.$act, $r) }}">@csrf<button class="btn sm go">{{ __($button) }}</button></form>
                                @elseif($act === 'checkout')<a class="btn sm" href="{{ route('reservations.show', $r) }}">{{ __('Take payment') }}</a>@endif
                            @endcan</td></tr>
                @empty<tr><td colspan="5" class="none">{{ __('Nobody.') }}</td></tr>@endforelse
                </tbody></table></div></section>
    @endforeach
</x-layout>
