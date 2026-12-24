@extends('layouts.admin')

@section('title', html_entity_decode(trim($__env->yieldContent('trip_title')), ENT_QUOTES) . ' | Trip Board | PRIME BOOKING Admin')

@section('head')
<link rel="stylesheet" href="{{ asset('css/trip-admin.css') }}?v={{ @filemtime(public_path('css/trip-admin.css')) }}">
{{-- Deferred, so it prepares the tables before pb-table-standard.js styles them. --}}
<script src="{{ asset('js/trip-admin.js') }}?v={{ @filemtime(public_path('js/trip-admin.js')) }}" defer></script>
@endsection

@section('content')
@php
    $setting = fn (string $key, string $default = '') => \App\Models\SiteSetting::get($key, $default);
    $brand   = [
        'name'    => $setting('site_name', 'PRIME BOOKING'),
        'logo'    => asset('images/logo.png'),
        'address' => $setting('support_address') ?: $setting('company_city', 'Khulna, Bangladesh'),
        'phone'   => $setting('support_phone'),
        'email'   => $setting('support_email'),
        'libs'    => [asset('js/vendor/html2canvas-1.4.1.min.js'), asset('js/vendor/jspdf-2.5.2.umd.min.js')],
    ];
@endphp
<script type="application/json" id="tbaBrand">{!! json_encode($brand, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@hasSection('trip_bare')
<div class="page-content-area tba" id="tbaPage" style="padding-top:12px;">@yield('trip')</div>
@else
<div class="page-header-card tba-top">
    <div class="tba-head">
        <h1 class="page-title m-0"><i class="fa-solid fa-sailboat text-primary"></i>@yield('trip_title')@hasSection('trip_total')<span class="tba-total">@yield('trip_total')</span>@endif</h1>
        <div class="tba-acts">@yield('trip_actions')@hasSection('trip_export')<x-trips.admin.exports />@endif<a href="{{ route('trip-board.index') }}" target="_blank" class="btn btn-light border tba-open" title="Open Trip Board" aria-label="Open Trip Board"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Open Trip Board</span></a></div>
    </div>
    <div class="page-breadcrumb mt-2 mb-0">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ route('admin.trips.index') }}">Trip Board</a>
        <span class="sep">-</span><strong style="color:#333;">@yield('trip_title')</strong>
    </div>
</div>
<div class="page-content-area tba">@yield('trip')</div>
@endif
@endsection
