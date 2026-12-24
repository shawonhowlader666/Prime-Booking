@extends('layouts.admin')
@section('title', 'Add Special Deal — Admin')

@section('content')
<x-admin-form-head title="New Deal" :back="route('admin.deals.index')" section="Deals & Offers" />
<div class="page-content-area" style="padding-top:16px;">
    <form action="{{ route('admin.deals.store') }}" method="POST">
        @csrf
        @include('admin.deals._form', ['deal' => null])
        <div class="mt-4">
            <button type="submit" class="btn-stockifly-primary" style="border-radius:4px; height:38px; padding:0 20px;">
                <i class="fa-solid fa-save me-1.5"></i> Create Deal
            </button>
            <a href="{{ route('admin.deals.index') }}" class="btn btn-outline-secondary ms-2" style="border-radius:4px; height:38px; padding:0 20px; display:inline-flex; align-items:center;">Cancel</a>
        </div>
    </form>
</div>
@endsection
