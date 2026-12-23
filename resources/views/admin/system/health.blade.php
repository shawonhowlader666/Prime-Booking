@extends('layouts.admin')
@section('title', 'System Health & Launch Readiness — PRIME BOOKING Admin')

@section('content')
@php
    $pbTone  = ['fail' => ['#dc2626', '#fef2f2', 'fa-circle-xmark', 'Must fix'], 'warn' => ['#b45309', '#fffbeb', 'fa-triangle-exclamation', 'At risk'], 'ok' => ['#15803d', '#f0fdf4', 'fa-circle-check', 'OK']];
    $pbReady = $summary['fail'] === 0;
@endphp

<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">System Health &amp; Launch Readiness</h1>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('admin.system.health') }}" class="btn-add-primary" style="height:36px; font-size:12.5px; border-radius:4px; padding:0 16px; display:inline-flex; align-items:center; text-decoration:none;"><i class="fa-solid fa-rotate me-1"></i> Check again</a>
            <a href="{{ route('admin.system.health', ['format' => 'json']) }}" target="_blank" rel="noopener" class="btn btn-light border btn-sm" style="height:36px; display:inline-flex; align-items:center; font-size:12.5px;">JSON</a>
        </div>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><span>System</span>
        <span class="sep">-</span><strong style="color:#333;">System Health</strong>
    </div>
</div>

<div class="page-content-area">
    <div class="p-3 mb-3 rounded" style="border:1px solid {{ $pbReady ? '#bbf7d0' : '#fecaca' }}; background:{{ $pbReady ? '#f0fdf4' : '#fef2f2' }};">
        <strong style="font-size:15px; color:{{ $pbReady ? '#15803d' : '#b91c1c' }};">
            <i class="fa-solid {{ $pbReady ? 'fa-circle-check' : 'fa-circle-xmark' }} me-1"></i>
            {{ $pbReady ? 'Nothing blocks guests from booking and paying.' : $summary['fail'] . ' thing(s) must be fixed before guests book and pay.' }}
        </strong>
        <div style="font-size:12.5px; color:#475569; margin-top:4px;">
            {{ $summary['ok'] }} OK · {{ $summary['warn'] }} at risk · {{ $summary['fail'] }} must fix.
            Checked now, on this server, at {{ now()->timezone(site_tz())->format('d M Y, h:i A') }}. Delivery by the payment, e-mail and SMS providers themselves is confirmed only by a real test booking.
        </div>
    </div>

    <div class="data-table-card p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0" id="healthTable" style="font-size:13px;">
                <thead>
                    <tr>
                        <th style="width:130px;">Area</th>
                        <th style="width:230px;">Check</th>
                        <th style="width:110px;">Result</th>
                        <th>What was found</th>
                        <th>What to do</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($checks as $check)
                        @php [$pbColour, $pbBg, $pbIcon, $pbWord] = $pbTone[$check['status']] ?? $pbTone['warn']; @endphp
                        <tr>
                            <td class="text-muted">{{ $check['group'] }}</td>
                            <td><strong>{{ $check['label'] }}</strong></td>
                            <td><span style="display:inline-flex; align-items:center; gap:5px; padding:3px 9px; border-radius:999px; font-size:11.5px; font-weight:700; color:{{ $pbColour }}; background:{{ $pbBg }};"><i class="fa-solid {{ $pbIcon }}"></i> {{ $pbWord }}</span></td>
                            <td>{{ $check['detail'] }}</td>
                            <td class="text-muted">{{ $check['fix'] !== '' ? $check['fix'] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
