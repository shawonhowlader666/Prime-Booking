<x-layout title="Guests">
    <section class="card"><header><form class="filters"><x-field name="search" label="Search" :value="$search" placeholder="{{ __('Name, phone or email') }}" /><button class="btn">{{ __('Show') }}</button></form></header>
        <div class="scroll"><table class="table"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Email') }}</th><th class="num">{{ __('Bookings') }}</th><th>{{ __('Last arrival') }}</th></tr></thead><tbody>
            @forelse($guests as $g)<tr><td><a class="strong" href="{{ route('guests.show', $g) }}">{{ $g->full_name }}</a> @if($g->is_vip)<span class="tag info">VIP</span>@endif</td><td>{{ $g->phone ?? '—' }}</td><td>{{ $g->email ?? '—' }}</td><td class="num">{{ $g->reservations_count }}</td><td>{{ $g->reservations_max_check_in_date ? \Carbon\Carbon::parse($g->reservations_max_check_in_date)->translatedFormat('d M Y') : '—' }}</td></tr>
            @empty<tr><td colspan="5" class="none">{{ __('No guests found.') }}</td></tr>@endforelse
        </tbody></table></div><x-pager :of="$guests" /></section>
</x-layout>
