<x-layout title="Room types & prices">
    <x-slot:actions><button class="btn" data-open="rate" @disabled($roomTypes->isEmpty())>{{ __('Add season price') }}</button><button class="btn go" data-open="add">{{ __('Add room type') }}</button></x-slot:actions>
    <section class="card"><div class="scroll"><table class="table"><thead><tr><th>{{ __('Room type') }}</th><th class="num">{{ __('Price per night') }}</th><th>{{ __('Sleeps') }}</th><th class="num">{{ __('Rooms') }}</th><th>{{ __('Season prices') }}</th><th></th></tr></thead><tbody>
        @forelse($roomTypes as $t)<tr><td><span class="strong">{{ $t->name }}</span> <span class="muted small">{{ $t->code }}</span> @unless($t->is_active)<span class="tag">{{ __('Off') }}</span>@endunless @if($t->prime_booking_room_id)<span class="tag info">Prime Booking</span>@endif
                <div class="muted small">{{ collect([$t->bedType?->name, $t->roomSize?->title, ...($t->amenities ?? [])])->filter()->implode(', ') }}</div></td>
            <td class="num">@taka($t->base_price)</td><td>{{ $t->max_adults }} + {{ $t->max_children }}</td><td class="num">{{ $t->rooms_count }}</td>
            <td>@foreach($t->ratePlans as $rate)<form method="POST" action="{{ route('rates.destroy', $rate) }}" data-sure="{{ __('Remove this price?') }}" class="line small">@csrf @method('DELETE'){{ $rate->title }}, {{ $rate->start_date->translatedFormat('d M') }} – {{ $rate->end_date->translatedFormat('d M Y') }}: @taka($rate->price_per_night) <button class="link danger">{{ __('Remove') }}</button></form>@endforeach</td>
            <td class="right"><button class="btn sm" data-open="edit" data-fill="{{ json_encode(['_action' => route('room-types.update', $t), 'name' => $t->name, 'code' => $t->code, 'base_price' => $t->base_price, 'max_adults' => $t->max_adults, 'max_children' => $t->max_children, 'bed_type_id' => $t->bed_type_id, 'room_size_id' => $t->room_size_id, 'amenities' => $t->amenities ?? [], 'description' => $t->description, 'is_active' => $t->is_active]) }}">{{ __('Change') }}</button></td></tr>
        @empty<tr><td colspan="6" class="none">{{ __('No room types yet. Example: Single, Double, Deluxe, Suite.') }}</td></tr>@endforelse
    </tbody></table></div></section>
    @if($roomTypes->contains(fn ($t) => $t->prime_booking_room_id))<p class="muted small">{{ __('These prices are for walk-in and phone bookings. Online prices are set on Prime Booking.') }}</p>@endif
    @foreach([['add', 'Add room type', route('room-types.store'), 'POST'], ['edit', 'Change room type', '', 'PUT']] as [$id, $title, $action, $method])
        <x-modal :id="$id" :title="$title" :action="$action" :method="$method"><div class="fields">
            <x-field name="name" label="Name" required :form-id="$id" /><x-field name="code" label="Short code" required hint="Example: DLX" :form-id="$id" /><x-field name="base_price" label="Price per night" type="number" min="0" required hint="Before VAT and service charge" :form-id="$id" />
            <x-field name="max_adults" label="Adults" type="number" step="1" min="1" value="2" required :form-id="$id" /><x-field name="max_children" label="Children" type="number" step="1" min="0" value="1" required :form-id="$id" />
            <x-field name="bed_type_id" label="Bed" type="select" :options="['' => '—'] + $beds->pluck('name', 'id')->all()" :form-id="$id" /><x-field name="room_size_id" label="Size" type="select" :options="['' => '—'] + $sizes->pluck('title', 'id')->all()" :form-id="$id" />
            <x-field name="description" label="Details" type="textarea" :form-id="$id" />
            @if($facilities->isNotEmpty())<fieldset class="field wide"><legend>{{ __('Facilities') }}</legend><div class="checks">@foreach($facilities as $name)<label class="check"><input type="checkbox" name="amenities[]" value="{{ $name }}"> {{ $name }}</label>@endforeach</div></fieldset>@endif
            @if($id === 'edit')<label class="check wide"><input type="checkbox" name="is_active" value="1"> {{ __('On sale') }}</label>@endif</div></x-modal>
    @endforeach
    <x-modal id="rate" title="Add season price" :action="route('rates.store')"><div class="fields">
        <x-field name="room_type_id" label="Room type" type="select" :options="$roomTypes->pluck('name', 'id')->all()" form-id="rate" /><x-field name="title" label="Name" required hint="Example: Eid, winter, weekend" form-id="rate" />
        <x-field name="start_date" label="From" type="date" required form-id="rate" /><x-field name="end_date" label="To" type="date" required form-id="rate" /><x-field name="price_per_night" label="Price per night" type="number" min="0" required form-id="rate" /></div></x-modal>
</x-layout>
