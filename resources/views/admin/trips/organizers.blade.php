@extends('admin.trips.layout')
@section('trip_title', 'Organizers & Commission')
@section('trip_total', number_format($counts['']) . ' organizers')

@section('trip_export', '1')

@section('trip')
<x-trips.admin.stats :cards="[['Organizers', $counts[''], 'fa-users', '#7367F0'], ['Verified', $counts['verified'], 'fa-circle-check', '#28C76F'], ['Skip Approval', $counts['auto'], 'fa-forward', '#00CFE8'], ['Blocked', $counts['blocked'], 'fa-ban', '#EA5455'], ['Default Commission', \App\Services\Trips\TripSettings::commission() . '%', 'fa-percent', '#FF9F43']]" />
<x-trips.admin.tabs route="admin.trips.organizers" param="show" :on="$show" :keep="['search' => $search]" :tabs="['' => ['All', $counts['']], 'verified' => ['Verified', $counts['verified']], 'auto' => ['Skip approval', $counts['auto']], 'blocked' => ['Blocked', $counts['blocked']]]">
    <x-trips.admin.search :value="$search" hint="Name, e-mail or phone" :keep="['show' => $show]" />
</x-trips.admin.tabs>
<div class="alert alert-info">Leave commission empty to use the default ({{ \App\Services\Trips\TripSettings::commission() }}%). A rate set on a single trip wins over the organizer's rate. Seats already booked keep their old rate.</div>
<div class="tba-card">
    <div class="table-responsive"><table class="tba-table" id="organizerList" data-tba-list data-total="{{ $organizers->total() }}" data-first="{{ $organizers->firstItem() ?? 1 }}">
        <thead><tr><th data-k="organizer">Organizer</th><th data-k="e_mail">E-mail</th><th data-k="phone">Phone</th><th data-k="trips" data-num="int" data-sum>Trips</th><th data-k="earned" data-num="money" data-sum>Earned</th><th data-k="owes_us" data-num="money" data-sum>Owes us</th><th data-k="commission">Commission</th><th data-k="approval">Approval</th><th data-k="status">Status</th><th data-k="action">Action</th></tr></thead>
        <tbody>@forelse($organizers as $o)@php $w = $wallets[$o->user_id]; $rate = $o->commission_rate ?? \App\Services\Trips\TripSettings::commission(); @endphp<tr data-id="{{ $o->id }}">
            <td><a class="tba-clip" href="{{ route('trip-board.organizer', $o->user_id) }}" target="_blank" title="{{ $o->user->name }}">{{ $o->user->name }}</a></td><td><span class="tba-clip" title="{{ $o->user->email }}">{{ $o->user->email }}</span></td><td>@if($o->user->phone)<a href="tel:{{ $o->user->phone }}">{{ $o->user->phone }}</a>@endif</td>
            <td>{{ $tripCounts[$o->user_id] ?? 0 }}</td><td class="{{ $w['earned'] > 0 ? 'm-paid' : '' }}">৳{{ number_format($w['earned'], 2) }}</td><td class="{{ $w['owes'] > 0 ? 'm-due' : '' }}">৳{{ number_format($w['owes'], 2) }}</td>
            <td data-sort="{{ $rate }}">{{ $rate + 0 }}%{{ $o->commission_rate === null ? ' (default)' : '' }}</td><td>{{ $o->auto_approve ? 'Skips approval' : 'Checked first' }}</td>
            <td><span class="tba-tag {{ $o->is_blocked ? 'red' : ($o->is_verified ? '' : 'gray') }}">{{ $o->is_blocked ? 'Blocked' : ($o->is_verified ? 'Verified' : 'Member') }}</span></td>
            <td><div class="tba-row-acts">
                <a class="tba-act" href="{{ route('trip-board.organizer', $o->user_id) }}" target="_blank"><i class="fa-solid fa-eye"></i> Public profile</a>
                <form class="tba-actf" method="post" action="{{ route('admin.trips.organizers.update', $o->id) }}">@csrf
                    <label class="tba-actl">Commission %<input class="form-control" data-pb-enhanced="1" type="number" step="0.01" min="0" max="100" name="commission_rate" value="{{ $o->commission_rate }}" placeholder="{{ \App\Services\Trips\TripSettings::commission() }}"></label>
                    @foreach(['is_verified' => 'Verified', 'auto_approve' => 'Skip approval', 'is_blocked' => 'Blocked'] as $key => $label)<label class="tba-actc"><input type="checkbox" name="{{ $key }}" value="1" @checked($o->$key)> {{ $label }}</label>@endforeach
                    <button class="tba-act is-main"><i class="fa-solid fa-floppy-disk"></i> Save</button></form>
            </div></td>
        </tr>@empty<tr><td colspan="10" class="text-center text-muted py-5">No organizers here. A member appears after posting a first trip.</td></tr>@endforelse</tbody>
    </table></div>
    <x-trips.admin.pager :items="$organizers" />
</div>
@endsection
