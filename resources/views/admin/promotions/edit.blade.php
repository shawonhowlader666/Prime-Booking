@extends('layouts.admin')

@section('title', 'Edit Promotion — Admin')

@section('content')
<x-admin-form-head :title="'Edit: ' . $promotion->title" :back="route('admin.promotions.index')" section="Promotions" />
<div class="page-content-area" style="padding-top:16px;">
@if(session('success'))
<div class="admin-alert success">{{ session('success') }}</div>
@endif

<form action="{{ route('admin.promotions.update', $promotion) }}" method="POST">
    @csrf @method('PUT')
    @include('admin.promotions._form', ['promotion' => $promotion])
    <div class="mt-3 d-flex gap-2">
        <button type="submit" class="btn-stockifly-primary">
            <i class="fa-solid fa-save me-1"></i> Save Changes
        </button>
        <a href="{{ route('admin.promotions.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button form="adminDeletePromotionForm" type="submit" class="btn btn-outline-danger btn-sm">
                <i class="fa-solid fa-trash me-1"></i> Delete
            </button>
    </div>
</form>
<form id="adminDeletePromotionForm" action="{{ route('admin.promotions.destroy', $promotion) }}" method="POST" class="d-none"
              onsubmit="return confirm('Delete this promotion permanently?')">
    @csrf @method('DELETE')
</form>
</div>
@endsection
