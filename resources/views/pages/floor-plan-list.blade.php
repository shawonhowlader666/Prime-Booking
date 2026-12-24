<x-layout title="Floors">
    <div class="split">
        <section class="card"><div class="scroll"><table class="table"><thead><tr><th>{{ __('Floor') }}</th><th>{{ __('Name') }}</th><th class="num">{{ __('Rooms') }}</th></tr></thead><tbody>
            @forelse($floors as $f)<tr><td>{{ $f->floor_number }}</td><td>{{ $f->floor_name }}</td><td class="num">{{ $roomCounts[$f->floor_number] ?? 0 }}</td></tr>
            @empty<tr><td colspan="3" class="none">{{ __('No floors yet.') }}</td></tr>@endforelse</tbody></table></div></section>
        <section class="card"><header><h2>{{ __('Add floor and rooms') }}</h2></header><form class="body" method="POST" action="{{ route('floors.store') }}">@csrf<div class="fields">
            <x-field name="floor_number" label="Floor number" type="number" step="1" required /><x-field name="floor_name" label="Name" required />
            <x-field name="room_type_id" label="Add rooms of type" type="select" :options="['' => 'No rooms now'] + $roomTypes->pluck('name', 'id')->all()" /><x-field name="number_of_rooms" label="How many rooms" type="number" step="1" min="0" max="200" />
            <x-field name="start_room_number" label="First room number" type="number" step="1" min="1" hint="201 with 10 rooms makes 201 to 210. Numbers in use are skipped." /></div><br><button class="btn go">{{ __('Save') }}</button></form></section>
    </div>
</x-layout>
