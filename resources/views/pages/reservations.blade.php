<x-layout title="Bookings">
    <x-slot:actions>@can('reservations.manage')<a class="btn go" href="{{ route('reservations.create') }}">{{ __('New booking') }}</a>@endcan</x-slot:actions>
    <section class="card">
        <header><form class="filters">
            <x-field name="search" label="Search" :value="$filters['search'] ?? ''" placeholder="{{ __('No, name or phone') }}" />
            <x-field name="status" label="Status" type="select" :value="$filters['status'] ?? ''" :options="['' => 'All', 'CONFIRMED' => 'Confirmed', 'CHECKED_IN' => 'Checked in', 'CHECKED_OUT' => 'Checked out', 'CANCELLED' => 'Cancelled', 'NO_SHOW' => 'No show']" />
            <x-field name="source" label="Source" type="select" :value="$filters['source'] ?? ''" :options="['' => 'All'] + \App\Http\Controllers\Web\ReservationController::SOURCES" />
            <x-field name="from" label="Arrival from" type="date" :value="$filters['from'] ?? ''" />
            <x-field name="to" label="Arrival to" type="date" :value="$filters['to'] ?? ''" />
            <button class="btn">{{ __('Show') }}</button>
        </form></header>
        <div class="scroll"><table class="table">
            <thead><tr><th>{{ __('Booking') }}</th><th>{{ __('Guest') }}</th><th>{{ __('Room') }}</th><th>{{ __('Stay') }}</th><th class="num">{{ __('Total') }}</th><th class="num">{{ __('Due') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>
            @forelse($reservations as $r)
                <tr><td><a class="strong" href="{{ route('reservations.show', $r) }}">{{ $r->reservation_code }}</a><div class="muted small">{{ __(\App\Http\Controllers\Web\ReservationController::SOURCES[$r->source] ?? $r->source) }}</div></td>
                    <td>{{ $r->guest->full_name }}<div class="muted small">{{ $r->guest->phone }}</div></td>
                    <td>{{ $r->room?->room_number ?? '—' }}<div class="muted small">{{ $r->roomType->name }}</div></td>
                    <td class="nowrap">{{ $r->check_in_date->translatedFormat('d M') }} – {{ $r->check_out_date->translatedFormat('d M Y') }}</td>
                    <td class="num">@taka($r->total_amount)</td><td class="num">@taka($r->balance_amount)</td>
                    <td><x-status :value="$r->status" />@if($r->is_overbooked) <span class="tag bad">{{ __('No room') }}</span>@endif</td></tr>
            @empty<tr><td colspan="7" class="none">{{ __('No bookings found.') }}</td></tr>@endforelse
            </tbody></table></div>
        <x-pager :of="$reservations" />
    </section>
</x-layout>
