@extends('layouts.admin')
@section('title', ($package->exists ? 'Edit PMS Package' : 'New PMS Package') . ' | PRIME BOOKING Admin')

@section('content')
<div class="page-header-card">
    <h1 class="page-title m-0">{{ $package->exists ? 'Edit package ' . $package->name : 'New package' }}</h1>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.pms.index') }}">Hotel PMS</a><span class="sep">-</span><a href="{{ route('admin.pms.settings') }}">Settings</a>
        <span class="sep">-</span><strong style="color:#333;">Package</strong>
    </div>
</div>
<div class="page-content-area">
    @if($errors->any())<div class="admin-alert error mb-3"><span>@foreach($errors->all() as $message){{ $message }}<br>@endforeach</span></div>@endif
    <form method="POST" action="{{ $package->exists ? route('admin.pms.packages.update', $package) : route('admin.pms.packages.store') }}">
        @csrf @if($package->exists) @method('PUT') @endif
        <div class="form-card mb-3">
            <div class="row g-3">
                <x-pms-field name="name" label="Package name" :value="$package->name" required class="col-md-4" maxlength="50" />
                <x-pms-field name="monthly_fee" label="Price per month (BDT)" type="number" :value="$package->monthly_fee" required min="0" step="0.01" class="col-md-3" />
                <x-pms-field name="description" label="Short description" :value="$package->description" class="col-md-5" />
            </div>
        </div>
        <div class="form-card mb-3">
            <div class="form-section-title"><i class="fa-solid fa-list-check me-1"></i> Menus in this package</div>
            @include('admin.pms._menus', ['modules' => $package->modules, 'off' => $package->menus_off])
        </div>
        <div class="form-card mb-3">
            <label class="d-flex align-items-center gap-2" style="font-size:13px;"><input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $package->is_active)> Can be chosen for hotels</label>
            @if($hotelCount)<label class="d-flex align-items-center gap-2 mt-2" style="font-size:13px;"><input type="checkbox" name="apply" value="1"> Also give this price and these menus to the {{ $hotelCount }} {{ Str::plural('hotel', $hotelCount) }} that already {{ $hotelCount === 1 ? 'has' : 'have' }} it. Changes made by hand for {{ $hotelCount === 1 ? 'it' : 'them' }} are replaced.</label>@endif
        </div>
        <button type="submit" class="btn-add-primary" style="font-size:13px; height:38px; padding:0 20px; border-radius:4px;">Save package</button>
        <a href="{{ route('admin.pms.settings') }}" class="btn btn-light border" style="font-size:13px; height:38px; border-radius:4px;">Cancel</a>
    </form>
</div>
@endsection
