<x-layout title="Assign rooms">
    <form method="POST" action="{{ route('housekeeping.assign.store') }}" class="split">@csrf
        <section class="card"><header><h2>{{ __('Rooms') }}</h2></header><div class="body checks">
            @forelse($rooms as $room)<label class="check"><input type="checkbox" name="room_ids[]" value="{{ $room->id }}" @checked(in_array($room->id, old('room_ids', [])))><span><span class="strong">{{ $room->room_number }}</span> <x-status :value="$room->cleanliness" /><br><span class="muted small">{{ $room->roomType->name }}@if($room->status === 'OCCUPIED'), {{ __('guest inside') }}@endif</span></span></label>
            @empty<span class="muted">{{ __('No rooms yet.') }}</span>@endforelse</div></section>
        <section class="card"><header><h2>{{ __('Person') }}</h2></header><div class="body fields"><x-field name="assigned_to_user_id" label="Person" type="select" required :options="$housekeepers->pluck('name', 'id')->all()" /><x-field name="priority" label="Priority" type="select" value="MEDIUM" :options="['LOW' => 'Low', 'MEDIUM' => 'Medium', 'HIGH' => 'High', 'URGENT' => 'Urgent']" /><button class="btn go wide">{{ __('Assign') }}</button></div></section>
    </form>
</x-layout>
