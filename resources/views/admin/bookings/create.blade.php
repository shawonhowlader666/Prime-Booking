@extends('layouts.admin')
@section('title', 'New Reservation — PRIME BOOKING Admin')

@section('content')

<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">New Reservation (Phone / Walk-in)</h1>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ route('admin.bookings.index') }}">All Bookings</a>
        <span class="sep">-</span><strong style="color:#333;">New Reservation</strong>
    </div>
</div>

<div class="page-content-area">
    @include('partials.manual-booking-form')
</div>
@endsection
