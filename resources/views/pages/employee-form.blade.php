@php($self = $employee->is(auth()->user()))
<x-layout :title="$employee->exists ? 'Change employee' : 'Add employee'">
    <form class="card" method="POST" action="{{ $employee->exists ? route('hrms.employees.update', $employee->id) : route('hrms.employees.store') }}">@csrf @if($employee->exists) @method('PUT') @endif
        <div class="body fields">
            <x-field name="name" label="Name" :value="$employee->name" required /><x-field name="email" label="Email" type="email" :value="$employee->email" required /><x-field name="phone" label="Phone" type="tel" :value="$employee->phone" />
            @if($self)<input type="hidden" name="role" value="{{ $employee->role }}">@else<x-field name="role" label="Role in the software" type="select" :value="$employee->role ?? 'RECEPTIONIST'" :options="array_map(fn ($r) => $r['name'], $roles)" />@endif
            <x-field name="department_id" label="Department" type="select" :value="$employee->department_id" :options="['' => '—'] + $departments->pluck('name', 'id')->all()" /><x-field name="designation" label="Job" :value="$employee->designation" />
            @can('payroll.manage')@unless($self)<x-field name="salary" label="Monthly salary" type="number" min="0" :value="$employee->salary" />@endunless @endcan
            <x-field name="joining_date" label="Joined" type="date" :value="$employee->joining_date?->toDateString()" />
            <x-field name="password" label="Password" type="password" autocomplete="new-password" :hint="$employee->exists ? 'Leave empty to keep the old one.' : 'Leave empty to get a link the person uses to choose one.'" />
        </div><div class="body"><button class="btn go">{{ __('Save') }}</button> <a class="btn" href="{{ route('hrms.employees') }}">{{ __('Back') }}</a></div></form>
</x-layout>
