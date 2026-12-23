@extends('admin.trips.layout')
@section('trip_title', 'Reports & Reviews')

@section('trip')
<div class="tba-card"><h3>Reports from members</h3><div class="table-responsive"><table class="tba-table"><tbody>
    @forelse($reports as $r)<tr><td><a href="{{ route('admin.trips.show', $r->trip_post_id) }}">{{ $r->trip->title }}</a><small>by {{ $r->trip->user?->name }}</small></td><td><strong>{{ \App\Models\TripReport::REASONS[$r->reason] ?? $r->reason }}</strong><small>{{ $r->details }}</small></td><td>{{ $r->user?->name }}<small>{{ $r->updated_at->timezone(site_tz())->format('d M Y') }}</small></td><td><x-trips.admin-tag :status="$r->status" /></td><td class="text-end">@if($r->status === 'open')<form method="post" action="{{ route('admin.trips.reports.close', $r->id) }}">@csrf<button class="btn btn-light border btn-sm">Close</button></form>@endif</td></tr>
    @empty<tr><td class="text-center text-muted py-4">No reports.</td></tr>@endforelse
</tbody></table></div><x-table-footer :items="$reports" :perPage="20" /></div>
<div class="tba-card"><h3>Reviews from passengers</h3><div class="table-responsive"><table class="tba-table"><tbody>
    @forelse($reviews as $r)<tr><td>{{ $r->organizer?->name }}<small>{{ $r->trip->title }}</small></td><td><span style="color:#b45309;">{{ str_repeat('★', $r->rating) }}</span><small>{{ $r->comment }}</small></td><td>{{ $r->user?->name }}</td><td class="text-end"><form method="post" action="{{ route('admin.trips.reviews.toggle', $r->id) }}">@csrf<button class="btn btn-light border btn-sm">{{ $r->is_hidden ? 'Show' : 'Hide' }}</button></form></td></tr>
    @empty<tr><td class="text-center text-muted py-4">No reviews yet.</td></tr>@endforelse
</tbody></table></div><div class="tba-pad">{{ $reviews->links('pagination::bootstrap-5') }}</div></div>
@endsection
