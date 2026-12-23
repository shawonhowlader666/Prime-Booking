@extends('admin.trips.layout')
@section('trip_title', 'Organizers & Commission')

@section('trip')
<div class="alert alert-info">Leave commission empty to use the default ({{ \App\Services\Trips\TripSettings::commission() }}%). A rate set on a single trip wins over the organizer's rate. Seats already booked keep their old rate.</div>
<div class="tba-card">
    <div class="tba-pad" style="border-bottom:1px solid #edf2f7;"><form class="tba-form" method="get"><input class="form-control" style="min-width:260px;" name="search" value="{{ $search }}" placeholder="Name, e-mail or phone" aria-label="Search organizers"><button class="btn btn-primary btn-sm" style="height:38px;">Search</button></form></div>
    <div class="table-responsive"><table class="tba-table">
        <thead><tr><th>Organizer</th><th>Trips</th><th>Earned</th><th>Owes us</th><th>Commission and access</th></tr></thead>
        <tbody>@forelse($organizers as $o)@php $w = $wallets[$o->user_id]; @endphp<tr>
            <td><a href="{{ route('trip-board.organizer', $o->user_id) }}" target="_blank">{{ $o->user->name }}</a> @if($o->is_blocked)<span class="tba-tag red">Blocked</span>@endif<small>{{ $o->user->email }} {{ $o->user->phone }}</small></td>
            <td>{{ $tripCounts[$o->user_id] ?? 0 }}</td><td>৳{{ number_format($w['earned'], 2) }}</td><td>৳{{ number_format($w['owes'], 2) }}</td>
            <td><form class="tba-form" style="align-items:center;" method="post" action="{{ route('admin.trips.organizers.update', $o->id) }}">@csrf
                <input class="form-control form-control-sm" style="width:95px;" type="number" step="0.01" min="0" max="100" name="commission_rate" value="{{ $o->commission_rate }}" placeholder="{{ \App\Services\Trips\TripSettings::commission() }}" aria-label="Commission percent"> %
                @foreach(['is_verified' => 'Verified', 'auto_approve' => 'Skip approval', 'is_blocked' => 'Blocked'] as $key => $label)<label style="display:flex; gap:5px; align-items:center; margin:0;"><input type="checkbox" name="{{ $key }}" value="1" @checked($o->$key)> {{ $label }}</label>@endforeach
                <button class="btn btn-primary btn-sm">Save</button></form></td>
        </tr>@empty<tr><td colspan="5" class="text-center text-muted py-5">No organizers yet. A member appears here after posting a first trip.</td></tr>@endforelse</tbody>
    </table></div>
    <x-table-footer :items="$organizers" :perPage="20" />
</div>
@endsection
