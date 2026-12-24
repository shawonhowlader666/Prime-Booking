<x-layout title="Appraisal">
    <x-slot:actions><button class="btn go" data-open="add" @disabled($employees->isEmpty())>{{ __('Add appraisal') }}</button></x-slot:actions>
    @forelse($appraisals as $a)
        <section class="card review">
            <div class="d-flex align-items-center gap-3"><x-face :name="$a->employee->name" class="lg" /><div><h2>{{ $a->employee->name }}</h2><span class="muted small">{{ collect([$a->employee->designation, $a->employee->department?->name])->filter()->implode(', ') }}</span></div></div>
            <div><h3>{{ __('Rating') }}</h3><span class="stars" role="img" aria-label="{{ $a->rating }} / 5">@foreach(range(1, 5) as $n)@if($n <= $a->rating)&#9733;@else<i>&#9733;</i>@endif @endforeach</span></div>
            <div><h3>{{ __('Comment') }}</h3><span class="muted small">{{ $a->comment ?: '—' }}</span></div>
            <div><h3>{{ __('Reviewer') }}</h3><span class="muted small">{{ $a->reviewer?->name ?? '—' }}</span></div>
            <div><h3>{{ __('Date') }}</h3><span class="muted small nowrap">{{ $a->reviewed_on->translatedFormat('d M Y') }}</span></div>
        </section>
    @empty<div class="card none">{{ __('Nothing here yet.') }}</div>@endforelse
    <x-pager :of="$appraisals" />
    <x-modal id="add" title="Add appraisal" :action="route('hrms.appraisals.store')"><div class="fields"><x-field name="user_id" label="Person" type="select" :options="$employees->all()" required /><x-field name="rating" label="Rating" type="select" value="4" :options="[5 => '5 · Excellent', 4 => '4 · Good', 3 => '3 · Fair', 2 => '2 · Weak', 1 => '1 · Poor']" /><x-field name="reviewed_on" label="Date" type="date" :value="today()->toDateString()" max="{{ today()->toDateString() }}" required /><x-field name="comment" label="Comment" type="textarea" maxlength="2000" /></div></x-modal>
</x-layout>
