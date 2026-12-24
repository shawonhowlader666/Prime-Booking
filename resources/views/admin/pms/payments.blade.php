@extends('layouts.admin')
@section('title', 'PMS Payments | PRIME BOOKING Admin')

@section('content')
<div class="page-header-card">
    <h1 class="page-title m-0">PMS Payments</h1>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ route('admin.pms.overview') }}">Hotel PMS</a>
        <span class="sep">-</span><strong style="color:#333;">Payments</strong>
    </div>
</div>

<div class="page-content-area">
    <div class="data-table-card p-0" style="border-radius:4px; border:1px solid #e2e8f0; background:#fff;">
        <form method="GET" class="saas-table-toolbar" style="padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <h6 class="mb-0 fw-bold text-dark" style="font-size:14px;"><i class="fa-solid fa-money-bill me-2 text-success"></i> Received: ৳{{ number_format($total, 2) }} ({{ number_format($payments->total()) }})</h6>
            <div class="d-flex gap-2 flex-wrap">
                <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm" aria-label="Month" onchange="this.form.submit()" style="width:160px; font-size:12.5px; border-radius:4px; height:34px;">
                <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" aria-label="Search payments" placeholder="Hotel, code, reference" style="width:220px; font-size:12.5px; border-radius:4px; height:34px; padding:0 12px;">
            </div>
        </form>
        <div class="table-responsive pb-table-scroll"><table class="table table-stockifly mb-0 align-middle">
            <thead><tr><th>Date</th><th>Hotel</th><th>Amount</th><th>Method</th><th>Reference</th><th>Paid until</th><th>Recorded by</th></tr></thead>
            <tbody>@forelse($payments as $payment) @include('admin.pms._payment_row', ['reference' => true]) @empty <tr><td colspan="7" class="text-center py-4" style="font-size:13px; color:#64748b;">No payment in this month.</td></tr> @endforelse</tbody></table></div>
        <x-table-footer :items="$payments" :perPage="20" />
    </div>
</div>
@endsection
