<x-layout title="Guest" :heading="$guest->full_name">
    <div class="split">
        <section class="card"><header><h2>{{ __('Bookings') }}</h2></header><div class="scroll"><table class="table"><tbody>
            @forelse($reservations as $r)<tr><td><a href="{{ route('reservations.show', $r) }}">{{ $r->reservation_code }}</a></td><td>{{ $r->room?->room_number ?? $r->roomType->name }}</td><td class="nowrap">{{ $r->check_in_date->translatedFormat('d M Y') }} – {{ $r->check_out_date->translatedFormat('d M Y') }}</td><td class="num">@taka($r->total_amount)</td><td><x-status :value="$r->status" /></td></tr>
            @empty<tr><td class="none">{{ __('No bookings found.') }}</td></tr>@endforelse
        </tbody></table></div><x-pager :of="$reservations" /></section>
        <section class="card"><header><h2>{{ __('Details') }}</h2></header><form class="body" method="POST" action="{{ route('guests.update', $guest) }}">@csrf @method('PUT')
            <fieldset style="border:0;padding:0;margin:0" @cannot('reservations.manage') disabled @endcannot><div class="fields">
            <x-field name="first_name" label="First name" :value="$guest->first_name" required /><x-field name="last_name" label="Last name" :value="$guest->last_name" />
            <x-field name="phone" label="Phone" type="tel" :value="$guest->phone" /><x-field name="email" label="Email" type="email" :value="$guest->email" />
            <x-field name="id_type" label="ID type" type="select" :value="$guest->id_type" :options="['NID' => 'NID', 'PASSPORT' => 'Passport', 'DRIVING_LICENSE' => 'Driving licence']" />
            <x-field name="id_number" label="ID number" :hint="$guest->id_number_encrypted ? 'Saved. Type a new number to replace it.' : null" autocomplete="off" />
            @if($guest->id_number_encrypted)<div class="field"><label>{{ __('Saved ID') }}</label>{{ str_repeat('•', 6).substr($guest->id_number_encrypted, -4) }}</div>@endif
            <x-field name="address" label="Address" :value="$guest->address" wide /><x-field name="notes" label="Notes" type="textarea" :value="$guest->notes" />
            <label class="check wide"><input type="checkbox" name="is_vip" value="1" @checked($guest->is_vip)> VIP</label></div>
            @can('reservations.manage')<br><button class="btn go">{{ __('Save') }}</button>@endcan</fieldset></form></section>
    </div>
</x-layout>
