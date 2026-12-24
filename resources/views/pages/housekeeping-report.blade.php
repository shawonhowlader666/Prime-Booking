<x-layout title="Cleaning report">
    <section class="card"><header><form class="filters"><x-field name="from" label="From" type="date" :value="$from" /><x-field name="to" label="To" type="date" :value="$to" /><button class="btn">{{ __('Show') }}</button></form></header>
        <div class="scroll"><table class="table"><thead><tr><th>{{ __('Person') }}</th><th class="num">{{ __('Completed') }}</th><th class="num">{{ __('In progress') }}</th><th class="num">{{ __('Total') }}</th></tr></thead><tbody>
        @forelse($reports as $r)<tr><td>{{ $r->name }}</td><td class="num">{{ $r->completed }}</td><td class="num">{{ $r->in_progress + $r->pending }}</td><td class="num">{{ $r->total }}</td></tr>@empty<tr><td colspan="4" class="none">{{ __('No cleaning work in these days.') }}</td></tr>@endforelse</tbody></table></div></section>
</x-layout>
