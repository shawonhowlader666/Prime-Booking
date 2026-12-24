<x-layout title="Shifts">
    <x-slot:actions>@can('hrms.manage')<button class="btn go" data-open="add">{{ __('Add shift') }}</button>@endcan</x-slot:actions>
    <section class="card"><div class="scroll"><table class="table"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th></tr></thead><tbody>@forelse($shifts as $s)<tr><td class="strong">{{ $s->name }}</td><td>{{ substr($s->start_time, 0, 5) }}</td><td>{{ substr($s->end_time, 0, 5) }}</td></tr>@empty<tr><td colspan="3" class="none">{{ __('No shifts yet.') }}</td></tr>@endforelse</tbody></table></div></section>
    @can('hrms.manage')<x-modal id="add" title="Add shift" :action="route('hrms.shifts.store')"><div class="fields"><x-field name="name" label="Name" required /><x-field name="start_time" label="From" type="time" required /><x-field name="end_time" label="To" type="time" required /></div></x-modal>@endcan
</x-layout>
