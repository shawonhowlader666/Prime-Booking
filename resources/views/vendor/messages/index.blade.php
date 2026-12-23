@extends('layouts.vendor')
@section('title', 'Guest Messages | Vendor Partner Portal')

@section('content')
<div class="page-header-card">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h1 class="page-title m-0">
            <i class="fa-solid fa-comment-dots text-primary me-2"></i> Guest Messages
        </h1>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('vendor.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><strong style="color:#333;">Guest Messages</strong>
    </div>
</div>

<div class="page-content-area">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert" style="border-radius:4px;">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert" style="border-radius:4px;">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="d-flex flex-column gap-3">
        @forelse($messages as $msg)
        @php
            $guestName = $msg->sender->name ?? 'Guest';
            $thread    = ($replies[$msg->sender_id . ':' . $msg->property_id] ?? collect())->filter(fn ($r) => $r->created_at >= $msg->created_at);
        @endphp
        <div class="card p-3 bg-white" style="border: 1px solid #e2e8f0; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div style="width: 38px; height: 38px; background: #e0edff; color: #1890ff; border-radius: 4px; font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: 15px;">
                        {{ mb_strtoupper(mb_substr($guestName, 0, 1)) }}
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 13.5px;">{{ $guestName }}</h6>
                        <small class="text-secondary" style="font-size: 11.5px;">
                            {{ $msg->property->name ?? '—' }}
                            @if($msg->booking) &bull; Booking #{{ $msg->booking->booking_reference }} @endif
                            &bull; {{ $msg->created_at->timezone(site_tz())->format('d M Y, h:i A') }}
                        </small>
                    </div>
                </div>
                @if(! $msg->is_read)
                <span class="badge text-white fw-bold px-2 py-1" style="font-size: 11px; background-color: #1890ff; border-radius: 4px;">New</span>
                @endif
            </div>

            <div class="fw-bold text-dark mb-1" style="font-size: 13px;">{{ $msg->subject }}</div>
            <p class="text-dark mb-2" style="font-size: 13px; line-height: 1.5; white-space: pre-line;">{{ $msg->message }}</p>

            @foreach($thread as $reply)
            <div class="p-2 bg-light border-start border-4 border-primary mb-2" style="border-radius: 0 4px 4px 0;">
                <small class="fw-bold text-primary d-block mb-1" style="font-size: 11.5px;"><i class="fa-solid fa-reply me-1"></i> Your reply &bull; {{ $reply->created_at->timezone(site_tz())->format('d M Y, h:i A') }}</small>
                <p class="text-secondary mb-0" style="font-size: 12px; white-space: pre-line;">{{ $reply->message }}</p>
            </div>
            @endforeach

            <form action="{{ route('vendor.messages.reply', $msg->id) }}" method="POST" class="mt-1" onsubmit="this.querySelector('button').disabled = true;">
                @csrf
                <div class="input-group">
                    <input type="text" name="reply" class="form-control form-control-sm" placeholder="Write a reply to this guest..." required minlength="2" maxlength="2000" style="border-radius: 4px 0 0 4px; font-size: 12.5px;">
                    <button type="submit" class="btn btn-sm text-white fw-bold px-3" style="background-color: #1890ff; border-radius: 0 4px 4px 0; font-size: 12px;">
                        <i class="fa-solid fa-paper-plane me-1"></i> Send Reply
                    </button>
                </div>
            </form>
        </div>
        @empty
        <div class="card p-5 text-center bg-white" style="border: 1px solid #e2e8f0; border-radius: 4px;">
            <i class="fa-solid fa-comment-dots text-secondary fs-1 mb-2"></i>
            <h6 class="fw-bold text-dark" style="font-size: 14px;">No guest messages yet</h6>
            <p class="text-muted small m-0">When a guest with a booking writes to one of your properties, the message appears here.</p>
        </div>
        @endforelse
    </div>

    @if($messages->hasPages())
    <div class="mt-3">{{ $messages->links() }}</div>
    @endif
</div>
@endsection
