@extends('layouts.admin')

@section('title', 'Create Promotion — Admin')

@section('content')
<x-admin-form-head title="New Promotion" :back="route('admin.promotions.index')" section="Promotions" />
<div class="page-content-area" style="padding-top:16px;">
    <form action="{{ route('admin.promotions.store') }}" method="POST">
        @csrf
        @include('admin.promotions._form', ['promotion' => null])
        <div class="mt-4">
            <button type="submit" class="btn-stockifly-primary" style="border-radius:4px; height:38px; padding:0 20px;">
                <i class="fa-solid fa-save me-1"></i> Create Promotion
            </button>
            <a href="{{ route('admin.promotions.index') }}" class="btn btn-outline-secondary ms-2" style="border-radius:4px; height:38px; padding:0 20px; display:inline-flex; align-items:center;">Cancel</a>
        </div>
    </form>
</div>
@endsection
