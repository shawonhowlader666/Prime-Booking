@extends('layouts.admin')
@section('title', 'Edit Deal — Admin')

@section('content')
<x-admin-form-head :title="'Edit: ' . $deal->title" :back="route('admin.deals.index')" section="Deals & Offers" />
<div class="page-content-area" style="padding-top:16px;">
<form action="{{ route('admin.deals.update', $deal) }}" method="POST">
    @csrf @method('PUT')
    @include('admin.deals._form', ['deal' => $deal])
    <div class="mt-3">
        <button type="submit" class="btn-stockifly-primary"><i class="fa-solid fa-save me-1"></i> Update Deal</button>
        <a href="{{ route('admin.deals.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
    </div>
</form>
</div>
@endsection
