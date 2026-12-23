@extends('layouts.admin')
@section('title', 'Blocked IP Addresses — PRIME BOOKING Admin')

@section('content')

<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">Blocked IP Addresses</h1>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><span>System</span>
        <span class="sep">-</span><strong style="color:#333;">Blocked IP Addresses</strong>
    </div>
</div>

<div class="page-content-area">

    @if(session('success'))
        <div class="admin-alert success mb-3">
            <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
        </div>
    @endif

    <div class="page-filters-bar mb-3">
        <form method="POST" action="{{ route('admin.banned-ips.store') }}">
            @csrf
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;">IP address</label>
                    <input type="text" name="ip_address" value="{{ old('ip_address') }}" class="form-control form-control-sm" placeholder="e.g. 203.0.113.25" style="height:32px; font-size:12px;" required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" style="font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;">Reason</label>
                    <input type="text" name="reason" value="{{ old('reason') }}" class="form-control form-control-sm" maxlength="255" placeholder="Why this address is blocked" style="height:32px; font-size:12px;">
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn-add-primary w-100" style="height:32px; font-size:12px; justify-content:center;"><i class="fa-solid fa-ban me-1"></i> Block Address</button>
                </div>
            </div>
            <div class="text-muted mt-2" style="font-size:11.5px;">A blocked address cannot open any page of the website or use the API. Your current address is {{ request()->ip() }}.</div>
        </form>
    </div>

    <div class="data-table-card p-0">
        <div class="table-responsive">
            <table class="table table-stockifly mb-0" id="bannedIpsTable">
                <thead><tr><th>IP Address</th><th>Reason</th><th>Blocked On</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                @forelse($ips as $ip)
                    <tr>
                        <td style="font-family:monospace; font-weight:700; font-size:12.5px;">{{ $ip->ip_address }}</td>
                        <td style="font-size:12.5px;">{{ $ip->reason ?: '—' }}</td>
                        <td style="font-size:11.5px; color:#8c8c8c;">{{ $ip->created_at?->timezone(site_tz())->format('M d, Y, h:i A') }}</td>
                        <td style="text-align:right;">
                            <form action="{{ route('admin.banned-ips.destroy', $ip->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Unblock {{ $ip->ip_address }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-light border btn-sm fw-bold text-success" style="font-size:11.5px;"><i class="fa-solid fa-unlock me-1"></i> Unblock</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-5" style="font-size:12px; color:#64748b;">No address is blocked.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-table-footer :items="$ips" :perPage="25" />
    </div>

</div>
@endsection
