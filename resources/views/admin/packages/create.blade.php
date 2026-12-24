@extends('layouts.admin')
@section('title', 'Add Tour Package — Admin')

@section('content')
<x-admin-form-head title="New Tour Package" :back="route('admin.packages.index')" section="Tour Packages" />
<div class="page-content-area" style="padding-top:16px;">
    <form action="{{ route('admin.packages.store') }}" method="POST">
        @csrf
        @include('admin.packages._form', ['package' => null])
        <div class="mt-4">
            <button type="submit" class="btn-stockifly-primary" style="border-radius:4px; height:38px; padding:0 20px;">
                <i class="fa-solid fa-save me-1.5"></i> Create Package
            </button>
            <a href="{{ route('admin.packages.index') }}" class="btn btn-outline-secondary ms-2" style="border-radius:4px; height:38px; padding:0 20px; display:inline-flex; align-items:center;">Cancel</a>
        </div>
    </form>
</div>
@endsection
