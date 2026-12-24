<x-layout title="HR Dashboard">
    <x-slot:actions>@can('hrms.manage')<a class="btn go" href="{{ route('hrms.employees.add') }}">{{ __('Add employee') }}</a>@endcan</x-slot:actions>
    <div class="stats"><x-stat label="Employees">{{ $staff }}</x-stat>
        @if($attendance !== null)<x-stat label="Present today">{{ ($attendance['PRESENT'] ?? 0) + ($attendance['LATE'] ?? 0) + ($attendance['HALF_DAY'] ?? 0) }}</x-stat><x-stat label="Late today">{{ $attendance['LATE'] ?? 0 }}</x-stat><x-stat label="Absent today">{{ $attendance['ABSENT'] ?? 0 }}</x-stat><x-stat label="Not marked yet">{{ max(0, $staff - $attendance->sum()) }}</x-stat>@endif</div>
    <div class="grid">
        <section class="card"><header><h2>{{ __('People by department') }}</h2></header><div class="body">
            @if($departments->sum('employees_count') > 0)<div class="chart" data-chart="{{ json_encode(['kind' => 'share', 'labels' => $departments->where('employees_count', '>', 0)->pluck('name')->values(), 'values' => $departments->where('employees_count', '>', 0)->pluck('employees_count')->values()]) }}"></div>
            @else<p class="none">{{ __('Nothing here yet.') }}</p>@endif</div></section>
        <section class="card"><header><h2>{{ __('Newest people') }}</h2></header><div class="body">
            @forelse($newest as $e)<div class="d-flex align-items-center gap-3 mb-3"><x-face :name="$e->name" /><div><div class="strong">{{ $e->name }}</div><div class="muted small">{{ collect([$e->designation, $e->department?->name])->filter()->implode(', ') }}</div><div class="small">{{ __('Joined') }}: {{ $e->joining_date->translatedFormat('d M Y') }}</div></div></div>
            @empty<p class="none">{{ __('Nothing here yet.') }}</p>@endforelse</div></section>
    </div><br>
    @if($leaves !== null)
        <section class="card"><header><h2>{{ __('Leave now and next') }}</h2><a href="{{ route('hrms.leaves') }}">{{ __('Leave') }}</a></header><div class="scroll"><table class="table"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Department') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th><th>{{ __('Status') }}</th></tr></thead><tbody>
            @forelse($leaves as $l)<tr><td class="strong">{{ $l->employee?->name }}</td><td>{{ $l->employee?->department?->name ?? '—' }}</td><td>{{ $l->start_date->translatedFormat('d M Y') }}</td><td>{{ $l->end_date->translatedFormat('d M Y') }}</td><td><x-status :value="$l->status" /></td></tr>
            @empty<tr><td colspan="5" class="none">{{ __('Nobody is on leave.') }}</td></tr>@endforelse</tbody></table></div></section>
    @endif
    <x-slot:scripts><x-chart-files /></x-slot:scripts>
</x-layout>
