@extends('layouts.admin')
@section('title', $hotel->name . ' PMS | PRIME BOOKING Admin')

@section('content')
@php $live = $hotel->remote; $isOpen = $hotel->state === 'open'; @endphp
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">{{ $hotel->name }} @include('admin.pms._status', ['hotel' => $hotel])</h1>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <a href="{{ route('admin.pms.edit', $hotel) }}" class="btn-table-action"><i class="fa-solid fa-pen"></i> Edit</a>
            <a href="{{ route('admin.pms.control.show', $hotel) }}" class="btn-table-action"><i class="fa-solid fa-user-shield"></i> Menus, roles &amp; users</a>
            @if($hotel->state === 'draft')
                <form action="{{ route('admin.pms.open', $hotel) }}" method="POST" class="m-0">@csrf
                    <button class="btn-table-action primary"><i class="fa-solid fa-rotate-right"></i> Open in the PMS now</button>
                </form>
            @elseif($isOpen)
                <button type="button" class="btn-table-action primary" data-bs-toggle="modal" data-bs-target="#supportModal"><i class="fa-solid fa-right-to-bracket"></i> Enter hotel PMS</button>
                <button type="button" class="btn-table-action success" data-bs-toggle="modal" data-bs-target="#paymentModal"><i class="fa-solid fa-money-bill"></i> Record payment</button>
                @include('admin.pms._extend_button')
                <form action="{{ route('admin.pms.password-link', $hotel) }}" method="POST" class="m-0">@csrf
                    <button class="btn-table-action"><i class="fa-solid fa-key"></i> New password link</button>
                </form>
                @php $stopped = $hotel->subscription_status === 'SUSPENDED'; @endphp
                <form action="{{ route('admin.pms.suspend', $hotel) }}" method="POST" class="m-0" @if(! $stopped) onsubmit="return confirm('Staff of this hotel will not be able to work in the PMS. Suspend it?');" @endif>@csrf
                    <input type="hidden" name="suspended" value="{{ $stopped ? 0 : 1 }}">
                    <button class="btn-table-action {{ $stopped ? 'success' : 'danger' }}"><i class="fa-solid {{ $stopped ? 'fa-play' : 'fa-pause' }}"></i> {{ $stopped ? 'Allow again' : 'Suspend' }}</button>
                </form>
                <form action="{{ route('admin.pms.close', $hotel) }}" method="POST" class="m-0" onsubmit="return confirm('Close this PMS account? Staff cannot sign in; bills and history are kept.');">@csrf
                    <button class="btn-table-action danger"><i class="fa-solid fa-box-archive"></i> Close account</button>
                </form>
            @else
                <form action="{{ route('admin.pms.reopen', $hotel) }}" method="POST" class="m-0">@csrf
                    <button class="btn-table-action success"><i class="fa-solid fa-box-open"></i> Open again</button>
                </form>
            @endif
        </div>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ route('admin.pms.index') }}">Hotel PMS</a>
        <span class="sep">-</span><strong style="color:#333;">{{ $hotel->code }}</strong>
    </div>
</div>

<div class="page-content-area">
    @include('admin.pms._messages')

    @if(session('password_link'))
        <div class="admin-alert info mb-3" style="display:block;">
            <strong>Owner's password link.</strong> It works once and is shown only now. Give it only to {{ $hotel->owner_name }}.
            <div class="d-flex gap-2 mt-2">
                <input id="passwordLink" readonly class="form-control form-control-sm" value="{{ session('password_link') }}" onclick="this.select()" aria-label="Password link">
                <button type="button" class="btn-table-action primary" onclick="const i = document.getElementById('passwordLink'); i.select(); navigator.clipboard ? navigator.clipboard.writeText(i.value) : document.execCommand('copy'); this.textContent = 'Copied';">Copy</button>
            </div>
        </div>
    @endif
    @if($hotel->last_error)
        <div class="admin-alert error mb-3"><i class="fa-solid fa-circle-exclamation me-1"></i> {{ $hotel->last_error }}</div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="form-card h-100">
                <div class="form-section-title"><i class="fa-solid fa-hotel me-1"></i> Hotel and plan</div>
                <table class="table table-sm mb-0" style="font-size:13px;">
                    @foreach([
                        'Hotel'         => $hotel->star_rating . '★ · ' . ($hotel->address ?: '—') . ', ' . ($hotel->city ?: '—'),
                        'Contact'       => ($hotel->phone ?: '—') . ' · ' . ($hotel->email ?: '—'),
                        'Owner'         => $hotel->owner_name . ' · ' . ($hotel->owner_phone ?: '—') . ' · ' . $hotel->owner_email,
                        'Web address'   => $hotel->domain ? $hotel->domain . (! $isOpen ? '' : (($live['domain_ready'] ?? false) && ($live['domain'] ?? null) === $hotel->domain ? ' · works' : ' · not connected yet')) : 'Shared address',
                        'Prime Booking' => $hotel->property?->name ?? 'Not linked',
                        'Plan'          => $hotel->plan . ' · ৳' . number_format((float) $hotel->monthly_fee, 2) . '/month',
                        'Valid until'   => ($hotel->expires_on?->format('d M Y') ?? 'No end date') . ($hotel->daysLeft() === null ? '' : ($hotel->daysLeft() < 0 ? ' (locked)' : ' (' . $hotel->daysLeft() . ' days left)')),
                        'VAT / service' => (float) $hotel->tax_percentage . '% / ' . (float) $hotel->service_charge_percentage . '%',
                        'Modules'       => collect($hotel->modules)->map(fn ($m) => config("pms.modules.$m", $m))->implode(', '),
                        'Menus off'     => collect(config('pms.menus'))->collapse()->only($hotel->menus_off ?? [])->implode(', ') ?: 'None',
                        'Opened'        => $hotel->opened_at?->timezone('Asia/Dhaka')->format('d M Y, h:i A') ?? '—',
                        'Note'          => $hotel->notes ?: '—',
                    ] as $label => $value)
                        <tr><td style="color:#8c8c8c; width:120px;">{{ $label }}</td><td style="color:#1e293b; overflow-wrap:anywhere;">{{ $value }}</td></tr>
                    @endforeach
                </table>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="form-card h-100">
                <div class="form-section-title d-flex justify-content-between align-items-center">
                    <span><i class="fa-solid fa-signal me-1"></i> Live status</span>
                    @if($isOpen && $hotel->property_id)
                        <form action="{{ route('admin.pms.resend', $hotel) }}" method="POST" class="m-0">@csrf<button class="btn-table-action"><i class="fa-solid fa-paper-plane"></i> Send rooms and bookings again</button></form>
                    @endif
                </div>
                <table class="table table-sm mb-0" style="font-size:13px;">
                    @php $ago = fn ($time) => $time ? \Illuminate\Support\Carbon::parse($time)->diffForHumans() : '—'; @endphp
                    @foreach([
                        'Rooms'                 => $live ? "{$live['rooms']['total']} total · {$live['rooms']['occupied']} in use · {$live['rooms']['available']} ready" : '—',
                        'Users'                 => $hotel->usage('users') === null ? '—' : $hotel->usage('users_active') . ' can sign in · ' . ($hotel->usage('users') - $hotel->usage('users_active')) . ' off',
                        'Last used by the hotel' => $hotel->usage('users') === null ? '—' : ($hotel->usage('last_seen_at') ? $ago($hotel->usage('last_seen_at')) : 'Not yet'),
                        'Bookings this month'   => $hotel->usage('bookings_this_month') ?? '—',
                        'Data kept'             => $hotel->usage('records') === null ? '—' : number_format($hotel->usage('records')) . ' records · ' . \App\Models\PmsHotel::fileSize($hotel->usage('photo_bytes')) . ' photos',
                        'Active bookings'       => $live['active_bookings'] ?? '—',
                        'Over-booked now'       => $live['overbooked'] ?? '—',
                        'Failed messages (24h)' => $live['failed_messages_24h'] ?? '—',
                        'Status read'           => $ago($hotel->remote_checked_at),
                        'Room numbers received' => $hotel->property_id ? $ago($hotel->availability_received_at) : 'Not linked',
                        'Room types'            => ! $hotel->property_id ? 'Not linked' : ($hotel->rooms_pending ? 'Waiting to be sent' : 'Sent'),
                        'Bookings sent'         => $sent,
                    ] as $label => $value)
                        <tr><td style="color:#8c8c8c; width:170px;">{{ $label }}</td><td style="color:#1e293b;">{{ $value }}</td></tr>
                    @endforeach
                </table>
            </div>
        </div>
    </div>

    @if($problems->isNotEmpty())
        <div class="data-table-card p-0 mb-3" style="border-radius:4px; border:1px solid #e2e8f0; background:#fff;">
            <div style="padding:14px 20px; border-bottom:1px solid #e2e8f0;"><h6 class="mb-0 fw-bold" style="font-size:14px;"><i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> Bookings that need attention</h6></div>
            <div class="table-responsive pb-table-scroll">
                <table class="table table-stockifly mb-0 align-middle">
                    <thead><tr><th>Booking</th><th>Guest</th><th>Stay</th><th>Problem</th></tr></thead>
                    <tbody>
                    @foreach($problems as $problem)
                        <tr>
                            <td><a href="{{ route('admin.bookings.show', $problem->booking_id) }}">{{ $problem->booking?->booking_reference ?? '—' }}</a></td>
                            <td>{{ $problem->booking?->guest_name ?? '—' }}</td>
                            <td>{{ $problem->booking?->check_in?->format('d M') }} – {{ $problem->booking?->check_out?->format('d M Y') }}</td>
                            <td>
                                @if($problem->state === 'refused')<span class="badge-status cancelled">Refused</span> {{ $problem->last_error }}
                                @elseif($problem->state === 'due')<span class="badge-status pending">Waiting</span> {{ $problem->last_error ?: 'Will be sent in a moment.' }}
                                @else<span class="badge-status cancelled">Over-booked</span> The hotel has fewer free rooms than this booking needs.@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="data-table-card p-0 mb-3" style="border-radius:4px; border:1px solid #e2e8f0; background:#fff;">
        <div style="padding:14px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
            <h6 class="mb-0 fw-bold" style="font-size:14px;"><i class="fa-solid fa-folder-open text-primary me-1"></i> Papers</h6>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if($missing = $hotel->missingDocuments())<span style="font-size:12px; color:#ea5455;">Missing: {{ implode(', ', $missing) }}</span>@endif
                <button type="button" class="btn-table-action primary" data-bs-toggle="modal" data-bs-target="#documentModal"><i class="fa-solid fa-upload"></i> Add paper</button>
            </div>
        </div>
        <div class="table-responsive pb-table-scroll">
            <table class="table table-stockifly mb-0 align-middle">
                <thead><tr><th data-split="Paper|Uploaded">Paper</th><th>Number</th><th>Valid until</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                @forelse($hotel->documents as $document)
                    <tr>
                        <td><strong style="font-size:13px;">{{ $document->label }}</strong><span style="font-size:11px; color:#64748b; display:block;">{{ $document->created_at->timezone('Asia/Dhaka')->format('d M Y') }} · {{ number_format(ceil($document->size / 1024)) }} KB</span></td>
                        <td>{{ $document->number ?: '—' }}</td>
                        <td>{{ $document->expires_on?->format('d M Y') ?? '—' }}@if($document->expires_on && $document->expires_on->toDateString() < site_today()) <span class="badge-status cancelled">Expired</span>@endif</td>
                        <td>
                            <span class="badge-status {{ ['approved' => 'confirmed', 'rejected' => 'cancelled'][$document->status] ?? 'pending' }}">{{ ['approved' => 'Approved', 'rejected' => 'Rejected'][$document->status] ?? 'To check' }}</span>
                            @if($document->reviewed_at)<span style="font-size:11px; color:#64748b; display:block;">{{ $document->reviewer?->name }}{{ $document->review_note ? ': ' . $document->review_note : '' }}</span>@endif
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <a href="{{ route('admin.pms.documents.show', $document) }}" target="_blank" rel="noopener" class="btn-table-action"><i class="fa-solid fa-eye"></i> View</a>
                            @if($document->status !== 'approved')
                                <form action="{{ route('admin.pms.documents.review', $document) }}" method="POST" class="d-inline m-0">@csrf<input type="hidden" name="status" value="approved"><button class="btn-table-action success" title="Approve" aria-label="Approve {{ $document->label }}"><i class="fa-solid fa-check"></i> Approve</button></form>
                            @endif
                            @if($document->status !== 'rejected')
                                <button type="button" class="btn-table-action danger" data-bs-toggle="modal" data-bs-target="#rejectModal" data-action="{{ route('admin.pms.documents.review', $document) }}" data-label="{{ $document->label }}"><i class="fa-solid fa-xmark"></i> Reject</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-4" style="font-size:13px; color:#64748b;">No papers yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="data-table-card p-0" style="border-radius:4px; border:1px solid #e2e8f0; background:#fff;">
        <div style="padding:14px 20px; border-bottom:1px solid #e2e8f0;"><h6 class="mb-0 fw-bold" style="font-size:14px;"><i class="fa-solid fa-money-bill text-success me-1"></i> Subscription payments</h6></div>
        <div class="table-responsive pb-table-scroll">
            <table class="table table-stockifly mb-0 align-middle">
                <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>Paid until</th><th>Recorded by</th></tr></thead>
                <tbody>
                @forelse($hotel->payments as $payment)
                    <tr>
                        <td>{{ $payment->created_at->timezone('Asia/Dhaka')->format('d M Y') }}</td><td><strong>৳{{ number_format((float) $payment->amount, 2) }}</strong></td><td>{{ $payment->method }}</td>
                        <td>{{ $payment->reference ?: '—' }}</td><td>{{ $payment->paid_until?->format('d M Y') ?? '—' }}</td><td>{{ $payment->recorder?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4" style="font-size:13px; color:#64748b;">No payment recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach(array_filter([
    'documentModal' => ['Add paper', route('admin.pms.documents.store', $hotel)],
    'rejectModal'   => ['Reject paper', '#'],
    'paymentModal'  => $isOpen ? ['Record payment', route('admin.pms.payment', $hotel)] : null,
    'supportModal'  => $isOpen ? ['Enter hotel PMS', route('admin.pms.support-login', $hotel)] : null,
]) as $id => [$title, $action])
    <div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content form-card p-0" style="border-radius:4px;" method="POST" action="{{ $action }}" @if($id === 'documentModal') enctype="multipart/form-data" @endif @if($id === 'supportModal') target="_blank" @endif>
                @csrf
                <div class="modal-header" style="padding:14px 20px;"><h6 class="modal-title fw-bold" id="{{ $id }}Title">{{ $title }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body row g-3" style="padding:8px 20px 20px;">
                    @if($id === 'documentModal')
                        <div class="col-12"><label class="form-label" for="type">Paper *</label>
                            <select id="type" name="type" class="form-select" required>@foreach(config('pms.documents') as $type => $document)<option value="{{ $type }}">{{ $document['label'] }}</option>@endforeach</select></div>
                        <div class="col-12"><label class="form-label" for="file">File (PDF or photo, at most 5 MB) *</label><input id="file" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control" required></div>
                        <x-pms-field name="number" label="Number" class="col-6" maxlength="100" />
                        <x-pms-field name="expires_on" label="Valid until" type="date" class="col-6" />
                    @elseif($id === 'rejectModal')
                        <input type="hidden" name="status" value="rejected">
                        <x-pms-field name="review_note" label="Why is it rejected?" required class="col-12" />
                    @elseif($id === 'paymentModal')
                        <x-pms-field name="amount" label="Amount (BDT)" type="number" min="1" step="0.01" :value="(float) $hotel->monthly_fee ?: null" required class="col-6" />
                        <div class="col-6"><label class="form-label" for="method">Method *</label>
                            <select id="method" name="method" class="form-select" required>@foreach(['Cash', 'bKash', 'Nagad', 'Rocket', 'Bank transfer', 'Card', 'Cheque'] as $method)<option>{{ $method }}</option>@endforeach</select></div>
                        <x-pms-field name="reference" label="Reference" class="col-6" maxlength="100" />
                        <x-pms-field name="paid_until" label="Paid until (the hotel is locked after this day)" type="date" :value="\Illuminate\Support\Carbon::parse(max(site_today(), $hotel->expires_on?->toDateString() ?? ''))->addMonthNoOverflow()->toDateString()" required class="col-6" />
                    @else
                        <p class="mb-0" style="font-size:13px; color:#64748b;">The hotel sees your name and this reason in its activity log.</p>
                        <x-pms-field name="reason" label="Reason" required class="col-12" minlength="5" />
                    @endif
                </div>
                <div class="modal-footer" style="padding:12px 20px;"><button type="submit" class="btn-add-primary" style="font-size:13px; height:36px; padding:0 18px; border-radius:4px;">{{ $title }}</button></div>
            </form>
        </div>
    </div>
@endforeach

@include('admin.pms._add_time')
@include('admin.pms._extend')
<script>
    if (new URLSearchParams(location.search).get('do') === 'payment') window.addEventListener('load', () => { const m = document.getElementById('paymentModal'); if (m) bootstrap.Modal.getOrCreateInstance(m).show(); });
    document.getElementById('rejectModal').addEventListener('show.bs.modal', function (event) {
        this.querySelector('form').action = event.relatedTarget.dataset.action;
        this.querySelector('.modal-title').textContent = 'Reject: ' + event.relatedTarget.dataset.label;
    });
</script>
@endsection
