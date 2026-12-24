<x-layout title="Rooms">
    <x-slot:actions><a class="btn" href="{{ route('floors') }}">{{ __('Add many rooms') }}</a><button class="btn go" data-open="add">{{ __('Add room') }}</button></x-slot:actions>
    <section class="card"><header><form class="filters"><x-field name="search" label="Search" :value="$search" placeholder="{{ __('Room or type') }}" /><button class="btn">{{ __('Show') }}</button></form></header>
        <div class="scroll"><table class="table"><thead><tr><th>{{ __('Room') }}</th><th>{{ __('Room type') }}</th><th>{{ __('Floor') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead><tbody>
        @forelse($rooms as $room)<tr><td class="strong">{{ $room->room_number }} @unless($room->is_active)<span class="tag">{{ __('Off') }}</span>@endunless</td><td>{{ $room->roomType->name }}</td><td>{{ $room->floor }}</td><td><x-status :value="$room->status" /></td>
            <td class="right"><button class="btn sm" data-open="edit" data-fill="{{ json_encode(['_action' => route('rooms.update', $room), 'room_number' => $room->room_number, 'room_type_id' => $room->room_type_id, 'floor' => $room->floor, 'is_active' => $room->is_active]) }}">{{ __('Change') }}</button></td></tr>
        @empty<tr><td colspan="5" class="none">{{ __('No rooms yet.') }}</td></tr>@endforelse
        </tbody></table></div><x-pager :of="$rooms" /></section>
    @foreach([['add', 'Add room', route('rooms.store'), 'POST'], ['edit', 'Change room', '', 'PUT']] as [$id, $title, $action, $method])
        <x-modal :id="$id" :title="$title" :action="$action" :method="$method"><div class="fields">
            <x-field name="room_number" label="Room number" required :form-id="$id" /><x-field name="room_type_id" label="Room type" type="select" required :options="$roomTypes->pluck('name', 'id')->all()" :form-id="$id" /><x-field name="floor" label="Floor" value="1" required :form-id="$id" />
            @if($id === 'edit')<label class="check wide"><input type="checkbox" name="is_active" value="1"> {{ __('Room is in use') }}</label>@endif</div></x-modal>
    @endforeach
</x-layout>
