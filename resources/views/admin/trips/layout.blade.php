@extends('layouts.admin')

@section('title', html_entity_decode(trim($__env->yieldContent('trip_title')), ENT_QUOTES) . ' | Trip Board | PRIME BOOKING Admin')

@section('content')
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
