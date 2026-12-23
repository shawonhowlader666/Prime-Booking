@extends('layouts.admin')

@section('title', trim($__env->yieldContent('trip_title')) . ' | Trip Board | PRIME BOOKING Admin')

@section('head')
<style>
    .tba-tabs { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:16px; }
    .tba-tabs a { padding:8px 13px; border-radius:6px; border:1px solid #e2e8f0; background:#fff; color:#475569; font-size:13px; font-weight:600; text-decoration:none; }
    .tba-tabs a.on { background:#1e40af; border-color:#1e40af; color:#fff; }
    .tba-tabs a b { font-variant-numeric:tabular-nums; }
    .tba-stats { display:flex; flex-wrap:wrap; gap:12px 40px; background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:16px 20px; margin-bottom:16px; }
    .tba-stats div { font-size:12.5px; color:#64748b; }
    .tba-stats strong { display:block; font-size:20px; color:#0f172a; font-variant-numeric:tabular-nums; }
    .tba-card { background:#fff; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:16px; overflow:hidden; }
    .tba-card > h3 { font-size:15px; font-weight:700; margin:0; padding:14px 18px; border-bottom:1px solid #edf2f7; color:#1e293b; }
    .tba-pad { padding:18px; }
    .tba-table { width:100%; font-size:13px; margin:0; }
    .tba-table th { background:#f8fafc; color:#64748b; font-weight:600; padding:10px 14px; white-space:nowrap; }
    .tba-table td { padding:12px 14px; border-top:1px solid #edf2f7; vertical-align:middle; }
    .tba-table small { color:#64748b; display:block; }
    .tba-tag { display:inline-block; padding:3px 9px; border-radius:5px; font-size:11.5px; font-weight:700; background:#dcfce7; color:#166534; white-space:nowrap; }
    .tba-tag.gold { background:#fef3c7; color:#92400e; } .tba-tag.red { background:#fee2e2; color:#991b1b; } .tba-tag.gray { background:#f1f5f9; color:#475569; } .tba-tag.blue { background:#dbeafe; color:#1e40af; }
    .tba-form { display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end; margin:0; }
    .tba-form .form-control, .tba-form .form-select { width:auto; min-width:90px; font-size:13px; }
    .tba-bulk { justify-content:flex-end; align-items:center; margin-bottom:10px; } .tba-bulk > *:not(button) { flex:0 0 auto; width:190px; }
    .page-content-area .tba-table .btn-sm, .tba-bulk .btn-sm { font-size:13px; padding:5px 10px; }
    .tba-more { width:140px; } .tba-more summary { cursor:pointer; color:#b91c1c; font-weight:600; } .tba-more form { margin-top:6px; }
    .tba-acts { display:grid; gap:4px; width:82px; } .tba-acts form { margin:0; } .tba-acts .btn { width:100%; }
    .tba-thumb { width:64px; height:46px; border-radius:6px; object-fit:cover; background:#f1f5f9; display:flex; align-items:center; justify-content:center; color:#64748b; }
    /* Trips waiting for a decision carry the same running light as on the board. */
    .tba-wait { position:relative; display:inline-block; padding:2px; border-radius:9px; overflow:hidden; isolation:isolate; }
    .tba-wait::before { content:''; position:absolute; z-index:-1; width:240px; height:240px; top:50%; left:50%; margin:-120px 0 0 -120px; background:conic-gradient(#e2e8f0 0 200deg, #10b981 300deg, #f59e0b 345deg, #e2e8f0); animation:tba-run 3s linear infinite; }
    .tba-wait > * { display:flex; }
    @keyframes tba-run { to { transform:rotate(360deg); } }
    @media (prefers-reduced-motion:reduce) { .tba-wait::before { animation:none; } }
</style>
@endsection

@section('content')
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0"><i class="fa-solid fa-sailboat me-2 text-primary"></i>@yield('trip_title')</h1>
        <a href="{{ route('trip-board.index') }}" target="_blank" class="btn-table-action" style="padding:6px 14px;"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open Trip Board</a>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ route('admin.trips.index') }}">Trip Board</a>
        <span class="sep">-</span><strong style="color:#333;">@yield('trip_title')</strong>
    </div>
</div>
<div class="page-content-area">@yield('trip')</div>
@endsection
