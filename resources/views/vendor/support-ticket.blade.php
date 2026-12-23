@extends('layouts.vendor')
@section('title', 'Ticket #' . $ticket->ticket_number . ' | Support | Vendor Portal')
@section('content')
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0"><i class="fa-solid fa-ticket me-2 text-primary"></i>Ticket #{{ $ticket->ticket_number }}</h1>
        <a href="{{ route('vendor.support') }}" class="btn btn-light border btn-sm fw-bold" style="font-size:12px; height:34px; border-radius:4px; display:inline-flex; align-items:center;">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Support
        </a>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('vendor.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ route('vendor.support') }}">Support</a>
        <span class="sep">-</span><strong>{{ $ticket->ticket_number }}</strong>
    </div>
</div>

<div class="page-content-area">
    @if(session('success'))
        <div class="admin-alert success mb-3"><i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            {{-- The original request --}}
            <div class="stockifly-card p-0 mb-3" style="border:1px solid #e2e8f0; border-radius:4px;">
                <div class="p-3" style="border-bottom:1px solid #e2e8f0;">
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <span class="badge {{ $ticket->statusBadgeClass() }}" style="font-size:10.5px; padding:3px 9px; border-radius:4px; font-weight:700;">
                            {{ ucwords(str_replace('_', ' ', $ticket->status)) }}
                        </span>
                        @php $pc = $ticket->priorityColor(); @endphp
                        <span class="badge" style="background:{{ $pc }}15; color:{{ $pc }}; border:1px solid {{ $pc }}40; font-size:10.5px; padding:3px 9px; border-radius:20px; font-weight:700;">
                            {{ ucfirst($ticket->priority) }} Priority
                        </span>
                    </div>
                    <h5 style="font-size:15px; font-weight:700; color:#1e293b; margin:0 0 4px;">{{ $ticket->subject }}</h5>
                    <span style="font-size:11.5px; color:#64748b;">
                        @if($ticket->category)<i class="fa-regular fa-folder me-1"></i>{{ $ticket->category }}<span class="mx-2">·</span>@endif
                        <i class="fa-regular fa-clock me-1"></i>{{ $ticket->created_at?->timezone(site_tz())->format('d M Y, H:i') }}
                    </span>
                </div>
                <div class="p-3" style="background:#f8fafc;">
                    <div style="font-size:12.5px; color:#475569; white-space:pre-wrap; line-height:1.7;">{{ $ticket->message }}</div>
                </div>
            </div>

            {{-- Conversation --}}
            @forelse($ticket->replies as $reply)
                <div class="stockifly-card p-3 mb-2" style="border:1px solid {{ $reply->is_admin_reply ? '#e0f0ff' : '#e2e8f0' }}; background:{{ $reply->is_admin_reply ? '#f0f7ff' : '#fff' }}; border-radius:4px;">
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <i class="fa-solid {{ $reply->is_admin_reply ? 'fa-shield-halved text-primary' : 'fa-user text-secondary' }}"></i>
                        <strong style="font-size:12.5px; color:#0f172a;">
                            {{ $reply->is_admin_reply ? 'Prime Booking Support' : ($reply->user->name ?? 'You') }}
                        </strong>
                        <span style="font-size:11px; color:#94a3b8; margin-left:auto;">{{ $reply->created_at?->timezone(site_tz())->format('d M Y, H:i') }}</span>
                    </div>
                    <div style="font-size:12.5px; color:#334155; white-space:pre-wrap; line-height:1.7;">{{ $reply->message }}</div>
                </div>
            @empty
                <div class="stockifly-card p-3 mb-2" style="font-size:12.5px; color:#64748b;">
                    <i class="fa-regular fa-hourglass-half me-1"></i> No reply yet. Our team will answer here.
                </div>
            @endforelse

            {{-- Reply (a reply re-opens a resolved or closed ticket) --}}
            <div class="stockifly-card p-3 mt-2">
                <div class="fw-bold mb-2" style="font-size:13px; color:var(--primary);"><i class="fa-solid fa-reply me-1"></i> Add a Reply</div>
                <form action="{{ route('vendor.support.reply', $ticket->id) }}" method="POST">
                    @csrf
                    <textarea name="message" class="form-control mb-2" rows="4" required maxlength="5000" style="font-size:12.5px; border-radius:4px; border:1px solid #cbd5e1; padding:8px 10px;" placeholder="Write your message...">{{ old('message') }}</textarea>
                    @error('message') <div class="text-danger mb-2" style="font-size:12px;">{{ $message }}</div> @enderror
                    @if(in_array($ticket->status, ['resolved', 'closed'], true))
                        <div class="mb-2" style="font-size:11.5px; color:#94a3b8;">This ticket is {{ $ticket->status }}. Replying will re-open it.</div>
                    @endif
                    <button type="submit" class="btn-add-primary" style="height:36px; display:inline-flex; align-items:center; gap:8px; font-size:13px;">
                        <i class="fa-solid fa-paper-plane"></i> Send Reply
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="stockifly-card p-3">
                <div class="fw-bold mb-3 pb-2 border-bottom" style="font-size:13px; color:var(--primary); text-transform:uppercase; letter-spacing:.5px;"><i class="fa-solid fa-circle-info me-1"></i> Ticket Info</div>
                <div style="font-size:12.5px; display:flex; flex-direction:column; gap:8px;">
                    <div class="d-flex justify-content-between"><span style="color:#64748b;">Ticket #</span><code style="font-size:11.5px;">{{ $ticket->ticket_number }}</code></div>
                    <div class="d-flex justify-content-between"><span style="color:#64748b;">Status</span><strong>{{ ucwords(str_replace('_', ' ', $ticket->status)) }}</strong></div>
                    <div class="d-flex justify-content-between"><span style="color:#64748b;">Replies</span><strong>{{ $ticket->replies->count() }}</strong></div>
                    <div class="d-flex justify-content-between"><span style="color:#64748b;">Opened</span><strong>{{ $ticket->created_at?->timezone(site_tz())->format('d M Y') }}</strong></div>
                    @if($ticket->resolved_at)
                        <div class="d-flex justify-content-between"><span style="color:#64748b;">Resolved</span><strong>{{ $ticket->resolved_at->timezone(site_tz())->format('d M Y') }}</strong></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
