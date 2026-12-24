<x-layout title="Employees">
    <x-slot:actions>@can('hrms.manage')<a class="btn go" href="{{ route('hrms.employees.add') }}">{{ __('Add employee') }}</a>@endcan</x-slot:actions>
    <section class="card"><header><form class="filters"><x-field name="search" label="Search" :value="request('search')" /><x-field name="department_id" label="Department" type="select" :value="request('department_id')" :options="['' => 'All'] + $departments->pluck('name', 'id')->all()" /><button class="btn">{{ __('Show') }}</button></form></header></section>
    <div class="people">
        @forelse($employees as $e)
            <section class="card person"><x-face :name="$e->name" class="xl" />
                <div><h2>{{ $e->name }} @unless($e->is_active)<span class="tag bad">{{ __('Off') }}</span>@endunless</h2>
                    <div class="muted small">{{ collect([$e->designation, $e->department?->name])->filter()->implode(' - ') ?: '—' }}</div>
                    <p>{{ collect([$e->email, $e->phone])->filter()->implode(' | ') }}</p>
                    <div class="muted small mb-3">{{ __('Joined') }}: {{ $e->joining_date?->translatedFormat('d M Y') ?? '—' }}@can('payroll.manage') · {{ __('Salary') }}: @taka($e->salary)@endcan</div>
                    @can('hrms.manage')<a class="btn sm" href="{{ route('hrms.employees.edit', $e->id) }}">{{ __('Change') }}</a>@endcan</div></section>
        @empty<div class="card none">{{ __('No employees found.') }}</div>@endforelse
    </div><br><x-pager :of="$employees" />
</x-layout>
