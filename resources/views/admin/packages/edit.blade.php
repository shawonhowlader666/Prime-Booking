@extends('layouts.admin')
@section('title', 'Edit Tour Package — Admin')

@section('content')
<x-admin-form-head :title="'Edit: ' . $package->title" :back="route('admin.packages.index')" section="Tour Packages" />
<div class="page-content-area" style="padding-top:16px;">
<form action="{{ route('admin.packages.update', $package) }}" method="POST">
    @csrf @method('PUT')
    @include('admin.packages._form', ['package' => $package])
    <div class="mt-3">
        <button type="submit" class="btn-stockifly-primary"><i class="fa-solid fa-save me-1"></i> Update Package</button>
        <a href="{{ route('admin.packages.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
    </div>
</form>
</div>
@endsection
