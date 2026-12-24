@extends('admin.trips.layout')
@section('trip_title', 'Reports & Reviews')

@section('trip_export', '1')

@section('trip')
@php $first = request()->has('reviews_page') ? 'reviews' : 'reports'; @endphp
<x-trips.admin.stats :cards="[['Reports to Read', $open, 'fa-flag', '#EA5455'], ['All Reports', $reports->total(), 'fa-file-lines', '#7367F0'], ['Reviews', $reviews->total(), 'fa-comment', '#00CFE8'], ['Average Rating', $average > 0 ? number_format($average, 1) . ' / 5' : 'None yet', 'fa-star', '#FF9F43'], ['Hidden Reviews', $hidden, 'fa-eye-slash', '#64748b']]" />
<div class="tba-tabs"><nav role="tablist" aria-label="Reports and reviews">
    @foreach(['reports' => 'Reports from members (' . $reports->total() . ')', 'reviews' => 'Reviews from passengers (' . $reviews->total() . ')'] as $key => $label)<button type="button" role="tab" id="tab-{{ $key }}" aria-controls="pane-{{ $key }}" aria-selected="{{ $first === $key ? 'true' : 'false' }}" class="{{ $first === $key ? 'on' : '' }}" data-pane="{{ $key }}">{{ $label }}</button>@endforeach
</nav></div>
<div class="tba-card" id="pane-reports" role="tabpanel" aria-labelledby="tab-reports" @if($first !== 'reports') hidden @endif><div class="table-responsive"><table class="tba-table" id="reportList" data-tba-list data-total="{{ $reports->total() }}" data-first="{{ $reports->firstItem() ?? 1 }}"><thead><tr><th data-k="trip">Trip</th><th data-k="organizer">Organizer</th><th data-k="reason">Reason</th><th data-k="details">Details</th><th data-k="reported_by">Reported by</th><th data-k="date">Date</th><th data-k="status">Status</th><th data-k="action">Action</th></tr></thead><tbody>
    @forelse($reports as $r)<tr data-id="{{ $r->id }}"><td><a class="tba-clip" href="{{ route('admin.trips.show', $r->trip_post_id) }}" title="{{ $r->trip->title }}">{{ $r->trip->title }}</a></td><td>{{ $r->trip->user?->name }}</td><td>{{ \App\Models\TripReport::REASONS[$r->reason] ?? $r->reason }}</td><td><span class="tba-clip is-long" title="{{ $r->details }}">{{ $r->details }}</span></td><td>{{ $r->user?->name }}</td><td data-sort="{{ $r->updated_at->timestamp }}">{{ $r->updated_at->timezone(site_tz())->format('d M Y') }}</td><td><x-trips.admin-tag :status="$r->status" /></td><td><div class="tba-row-acts"><a class="tba-act" href="{{ route('admin.trips.show', $r->trip_post_id) }}"><i class="fa-solid fa-eye"></i> Check the trip</a>@if($r->status === 'open')<form method="post" action="{{ route('admin.trips.reports.close', $r->id) }}">@csrf<button class="tba-act"><i class="fa-solid fa-check"></i> Close report</button></form>@endif</div></td></tr>
    @empty<tr><td colspan="8" class="text-center text-muted py-5">No reports.</td></tr>@endforelse
</tbody></table></div><x-trips.admin.pager :items="$reports" /></div>
<div class="tba-card" id="pane-reviews" role="tabpanel" aria-labelledby="tab-reviews" @if($first !== 'reviews') hidden @endif><div class="table-responsive"><table class="tba-table" id="reviewList" data-page="reviews_page" data-tba-list data-total="{{ $reviews->total() }}" data-first="{{ $reviews->firstItem() ?? 1 }}"><thead><tr><th data-k="organizer">Organizer</th><th data-k="trip">Trip</th><th data-k="rating">Rating</th><th data-k="review">Review</th><th data-k="passenger">Passenger</th><th data-k="date">Date</th><th data-k="status">Status</th><th data-k="action">Action</th></tr></thead><tbody>
    @forelse($reviews as $r)<tr data-id="{{ $r->id }}"><td>{{ $r->organizer?->name }}</td><td><span class="tba-clip" title="{{ $r->trip->title }}">{{ $r->trip->title }}</span></td><td data-sort="{{ $r->rating }}" data-x="{{ $r->rating }} / 5"><span class="tba-stars" aria-label="{{ $r->rating }} of 5">{{ str_repeat('★', $r->rating) }}</span></td><td><span class="tba-clip is-long" title="{{ $r->comment }}">{{ $r->comment }}</span></td><td>{{ $r->user?->name }}</td><td data-sort="{{ $r->created_at->timestamp }}">{{ $r->created_at->timezone(site_tz())->format('d M Y') }}</td><td><span class="tba-tag {{ $r->is_hidden ? 'gray' : '' }}">{{ $r->is_hidden ? 'Hidden' : 'Shown' }}</span></td><td><div class="tba-row-acts"><form method="post" action="{{ route('admin.trips.reviews.toggle', $r->id) }}">@csrf<button class="tba-act"><i class="fa-solid {{ $r->is_hidden ? 'fa-eye' : 'fa-eye-slash' }}"></i> {{ $r->is_hidden ? 'Show review' : 'Hide review' }}</button></form></div></td></tr>
    @empty<tr><td colspan="8" class="text-center text-muted py-5">No reviews yet.</td></tr>@endforelse
</tbody></table></div><x-trips.admin.pager :items="$reviews" /></div>
<script>
document.querySelectorAll('[data-pane]').forEach((tab) => tab.addEventListener('click', () => {
    document.querySelectorAll('[data-pane]').forEach((t) => {
        const on = t === tab;
        t.classList.toggle('on', on);
        t.setAttribute('aria-selected', on);
        document.getElementById('pane-' + t.dataset.pane).hidden = !on;
    });
}));
</script>
@endsection
