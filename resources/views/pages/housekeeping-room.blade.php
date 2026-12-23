<x-layout title="Room" :heading="__('Room').' '.$room->room_number">
    <x-slot:actions><x-status :value="$room->status" /></x-slot:actions>
    <div class="grid"><section class="card"><header><h2>{{ __('Task') }}</h2></header><div class="body">
        @if($task)<dl class="info"><dt>{{ __('Person') }}</dt><dd>{{ $task->assignedTo?->name ?? __('Nobody yet') }}</dd><dt>{{ __('Priority') }}</dt><dd><x-status :value="$task->priority" /></dd><dt>{{ __('Notes') }}</dt><dd>{{ $task->notes ?? '—' }}</dd></dl>
            @can('housekeeping.manage')<br><form method="POST" action="{{ route('housekeeping.complete', $task->id) }}">@csrf<button class="btn go">{{ __('Room is clean') }}</button></form>@endcan
        @else<p class="muted">{{ __('Nothing to clean here now.') }}</p>@endif</div></section>
    @if($checklist->isNotEmpty())<section class="card"><header><h2>{{ __('Checklist') }}</h2></header><div class="body checks">@foreach($checklist as $c)<label class="check"><input type="checkbox"> {{ $c->checkpoint }}</label>@endforeach</div></section>@endif</div>
</x-layout>
