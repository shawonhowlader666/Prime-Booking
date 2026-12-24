@extends('layouts.admin')
@section('title', 'Reward partners | PRIME BOOKING Admin')

@section('head')
    <link rel="stylesheet" href="{{ asset('css/listing-form.css') }}?v={{ @filemtime(public_path('css/listing-form.css')) }}">
@endsection

@section('content')
<div class="page-header-card">
    <div class="tba-head"><h1 class="page-title m-0">Reward partners</h1></div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><span>VIP &amp; Loyalty</span>
        <span class="sep">-</span><strong style="color:#333;">Reward partners</strong>
    </div>
</div>
<div class="page-content-area lf">
    <p class="tba-note">Loyalty programmes guests can link in "Select your rewards program". Prime Rewards is always listed first; its point value is set in Rewards Engine.</p>

    @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger py-2"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <section class="lf-card">
        <h2><i class="fa-solid fa-plus"></i> Add a partner</h2>
        <p class="lf-card-help">Add only programmes Prime Booking has an agreement with, and write the earn rate exactly as agreed.</p>
        <form method="POST" action="{{ route('admin.reward-partners.store') }}" enctype="multipart/form-data" class="row g-3">
            @csrf
            @include('admin.rewards.partials.partner-fields', ['p' => null, 'prefix' => 'new'])
            <div class="col-12 d-flex justify-content-end">
                <button type="submit" class="btn btn-primary px-4 fw-semibold">Add partner</button>
            </div>
        </form>
    </section>

    <section class="lf-card">
        <h2><i class="fa-solid fa-list"></i> Partners <span class="text-muted fw-normal">({{ $partners->count() }})</span></h2>
        @if($partners->isEmpty())
            <p class="lf-card-help mb-0">No partners yet. Guests see only Prime Rewards.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:56px">Logo</th>
                            <th data-split="Programme|Note">Programme</th>
                            <th>Category</th>
                            <th>Earn rate</th>
                            <th class="text-center">Order</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($partners as $p)
                            <tr>
                                <td>
                                    @if($p->logo_path)
                                        <img src="{{ media_url($p->logo_path) }}" alt="{{ $p->name }} logo" width="36" height="36" style="object-fit:contain;border-radius:6px">
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td><strong>{{ $p->name }}</strong>@if($p->subtitle)<div class="small text-muted">{{ $p->subtitle }}</div>@endif</td>
                                <td>{{ $p->category_label }}</td>
                                <td>{{ $p->rate_text ?: '—' }}</td>
                                <td class="text-center">{{ $p->sort_order }}</td>
                                <td class="text-center">
                                    <span class="badge {{ $p->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $p->is_active ? 'Active' : 'Hidden' }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#edit-partner-{{ $p->id }}" aria-expanded="false" aria-controls="edit-partner-{{ $p->id }}">Edit</button>
                                    <form method="POST" action="{{ route('admin.reward-partners.destroy', $p) }}" class="d-inline" onsubmit="return confirm({{ Js::from('Remove ' . $p->name . ' from the rewards list?') }})">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <tr class="collapse {{ $errors->any() && old('_partner') == $p->id ? 'show' : '' }}" id="edit-partner-{{ $p->id }}">
                                <td colspan="7" class="bg-light">
                                    <form method="POST" action="{{ route('admin.reward-partners.update', $p) }}" enctype="multipart/form-data" class="row g-3 p-2">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="_partner" value="{{ $p->id }}">
                                        @include('admin.rewards.partials.partner-fields', ['p' => $p, 'prefix' => 'p' . $p->id])
                                        <div class="col-12 d-flex justify-content-end gap-2">
                                            <button type="button" class="btn btn-light border" data-bs-toggle="collapse" data-bs-target="#edit-partner-{{ $p->id }}">Cancel</button>
                                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Save changes</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
