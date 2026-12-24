<x-layout :title="$config['title']">
    @if($canEdit)<x-slot:actions><button class="btn go" data-open="add">{{ __('Add') }}</button></x-slot:actions>
    @endif
    <section class="card"><div class="scroll"><table class="table"><thead><tr>@foreach($config['fields'] as $f)<th>{{ __($f['label']) }}</th>@endforeach<th></th></tr></thead><tbody>
        @forelse($rows as $row)<tr>
            @foreach($config['fields'] as $name => $f)<td>@if($f['type'] === 'select'){{ __($f['options'][$row->$name ?? ''] ?? '—') }}@elseif($f['type'] === 'date'){{ $row->$name?->translatedFormat('d M Y') ?? '—' }}@elseif($f['type'] === 'number'){{ 0 + $row->$name }}@else{{ $row->$name ?? '—' }}@endif</td>@endforeach
            <td class="right">@if($canEdit)<div class="line" style="justify-content:flex-end"><button class="btn sm" data-open="edit" data-fill="{{ json_encode(['_action' => route('lists.update', [$list, $row->id])] + collect($config['fields'])->map(fn ($f, $name) => $f['type'] === 'date' ? $row->$name?->toDateString() : $row->$name)->all()) }}">{{ __('Change') }}</button>
                <form method="POST" action="{{ route('lists.destroy', [$list, $row->id]) }}" data-sure="{{ __('Remove this?') }}">@csrf @method('DELETE')<button class="btn sm stop">{{ __('Remove') }}</button></form></div>@endif</td></tr>
        @empty<tr><td colspan="{{ count($config['fields']) + 1 }}" class="none">{{ __('Nothing here yet.') }}</td></tr>@endforelse
    </tbody></table></div><x-pager :of="$rows" /></section>
    @if($canEdit)@foreach([['add', 'Add', route('lists.store', $list), 'POST'], ['edit', 'Change', '', 'PUT']] as [$id, $title, $action, $method])
        <x-modal :id="$id" :title="$title" :action="$action" :method="$method"><div class="fields">@foreach($config['fields'] as $name => $f)<x-field :name="$name" :label="$f['label']" :type="$f['type']" :options="$f['options']" :required="str_starts_with($f['rules'], 'required') ? true : null" :form-id="$id" />@endforeach</div></x-modal>
    @endforeach @endif
</x-layout>
