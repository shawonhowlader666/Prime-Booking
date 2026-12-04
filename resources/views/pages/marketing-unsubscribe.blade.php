@extends('layouts.main')

@section('title', 'E-mail Preferences | Prime Booking')

@section('content')
<div style="background-color: #f8fafc; min-height: 60vh; padding: 60px 16px;">
    <div class="bg-white border rounded-4 shadow-sm p-4 p-md-5 text-center" style="max-width: 520px; margin: 0 auto;">
        @if($done)
            <i class="fa-solid fa-circle-check text-success mb-3" style="font-size: 44px;"></i>
            <h4 class="fw-bold text-dark mb-2">You are unsubscribed</h4>
            <p class="text-secondary mb-4">You will no longer receive {{ $topicLabel }}. Booking confirmations and account notices still reach you.</p>
        @else
            <i class="fa-solid fa-envelope-open-text text-primary mb-3" style="font-size: 44px;"></i>
            <h4 class="fw-bold text-dark mb-2">Unsubscribe?</h4>
            <p class="text-secondary mb-4">Stop receiving {{ $topicLabel }}. Booking confirmations and account notices are not affected.</p>
            <form method="POST" action="{{ $actionUrl }}" class="mb-3">
                <button type="submit" class="btn text-white fw-bold px-4 rounded-pill" style="background-color: #2067e1;">Unsubscribe</button>
            </form>
        @endif
        <a href="{{ route('subscriptions') }}" class="small fw-semibold text-decoration-none">Manage all e-mail preferences</a>
    </div>
</div>
@endsection
