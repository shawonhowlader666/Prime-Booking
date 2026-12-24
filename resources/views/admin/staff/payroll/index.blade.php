@extends('layouts.admin')
@section('title', 'Payroll & Salary | PRIME BOOKING Admin')
@section('content')
@php
    $can = fn ($p) => \App\Services\Auth\AdminAccess::can(auth()->user(), "staff-payroll.{$p}"); $css = ['draft' => 'st-grey', 'approved' => 'st-amber', 'paid' => 'st-green'];
    $tk = fn ($n) => '৳' . number_format((float) $n, 2); $label = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $month)->format('F Y');
@endphp
@component('admin.staff._head', ['title' => 'Payroll: ' . $label, 'crumb' => 'Payroll & Salary'])
    @slot('actions')
        @if($can('export') && $slips->isNotEmpty())<a href="{{ route('admin.staff-payroll.export', ['month' => $month]) }}" class="btn-export-csv"><i class="fa-solid fa-file-csv"></i> CSV</a>@endif
        @if($can('create'))<form method="POST" action="{{ route('admin.staff-payroll.generate') }}" class="m-0">@csrf<input type="hidden" name="month" value="{{ $month }}"><button class="btn-add-primary" style="height:36px;"><i class="fa-solid fa-calculator"></i> {{ $slips->isEmpty() ? 'Prepare this month' : 'Recalculate drafts' }}</button></form>@endif
    @endslot
@endcomponent
<div class="page-content-area" style="padding-top:16px;">
    <div class="row g-3 mb-3">@foreach([['Total net salary', $totals['net']], ['Paid', $totals['paid']], ['Still to pay', $totals['due']]] as [$l, $v])<div class="col-6 col-md-3"><div class="kpi-card" style="padding:14px 18px;"><p class="mb-1" style="font-size:12px;color:#64748b;font-weight:600;">{{ $l }}</p><p class="m-0" style="font-size:18px;font-weight:800;">{{ $tk($v) }}</p></div></div>@endforeach</div>
    <form method="GET" class="mb-3"><label class="st-label" for="pm">Month</label><input id="pm" type="month" name="month" value="{{ $month }}" max="{{ $thisMonth }}" class="form-control" onchange="this.form.submit()"></form>
    @if($withoutSalary->isNotEmpty())<div class="st-card" style="border-color:#ffd591;"><div class="st-body" style="font-size:13px;">No salary set for: @foreach($withoutSalary as $w)<a href="{{ route('admin.staff.edit', $w->id) }}">{{ $w->name }}</a>{{ $loop->last ? '.' : ', ' }}@endforeach They are left out.</div></div>@endif
    @if($missing > 0)<div class="st-card" style="border-color:#ffd591;"><div class="st-body" style="font-size:13px;">{{ $missing }} staff with a salary have no payslip for this month yet. Press "Recalculate drafts".</div></div>@endif

    <div class="data-table-card p-0 mb-3"><div class="table-responsive pb-table-scroll"><table class="table table-stockifly mb-0 align-middle">
        <thead><tr><th data-split="Staff|Staff ID">Staff</th><th>Earned</th><th>Bonus</th><th>Unpaid days</th><th>Other cut</th><th>Advance</th><th>Net</th><th data-split="Status|Paid On">Status</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>@forelse($slips as $s)
            <tr>
                <td><strong>{{ $s->member->name }}</strong><div class="st-muted">{{ $s->member->employee_code }}{{ $s->employed_days < $s->month_days ? " · {$s->employed_days} of {$s->month_days} days" : '' }}</div></td>
                <td>{{ $tk($s->earned()) }}</td>
                <td>{{ $tk($s->bonus) }}</td>
                <td>{{ $s->unpaid_days }}<div class="st-muted">{{ $s->unpaid_deduction > 0 ? '−' . $tk($s->unpaid_deduction) : '' }}</div></td>
                <td>{{ $tk($s->other_deduction) }}</td><td>{{ $tk($s->advance_deduction) }}</td>
                <td><strong>{{ $tk($s->net) }}</strong></td>
                <td><span class="st-pill {{ $css[$s->status] }}">{{ ucfirst($s->status) }}</span>@if($s->paid_at)<div class="st-muted">{{ $s->paid_at->timezone(site_tz())->format('d M Y') }}</div>@endif</td>
                <td style="text-align:right;"><div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                    <a href="{{ route('admin.staff-payroll.show', $s->id) }}" class="btn-tbl-copy">Payslip</a>
                    @if($s->status === 'draft' && $can('edit'))<button type="button" class="btn-tbl-copy" data-bs-toggle="modal" data-bs-target="#adj{{ $s->id }}">Adjust</button>@endif
                    @if($s->status === 'draft' && $can('approve'))<form method="POST" action="{{ route('admin.staff-payroll.approve', $s->id) }}">@csrf<button class="btn-add-primary">Approve</button></form>@endif
                    @if($s->status === 'approved' && $can('approve'))<button type="button" class="btn-add-primary" data-bs-toggle="modal" data-bs-target="#pay{{ $s->id }}">Pay</button><form method="POST" action="{{ route('admin.staff-payroll.reopen', $s->id) }}">@csrf<button class="btn-tbl-copy">Reopen</button></form>@endif
                </div></td>
            </tr>
        @empty<tr><td colspan="9" class="text-center py-5 st-muted">No payslips for {{ $label }} yet.</td></tr>@endforelse</tbody>
    </table></div></div>

    @foreach($slips as $s)
    @if($s->status === 'draft' && $can('edit'))
    <div class="modal fade" id="adj{{ $s->id }}" tabindex="-1" aria-labelledby="adjt{{ $s->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('admin.staff-payroll.update', $s->id) }}" class="modal-content">@csrf @method('PUT')
        <div class="modal-header"><h6 class="modal-title fw-bold" id="adjt{{ $s->id }}">Adjust {{ $s->member->name }}, {{ $label }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body row g-3"><div class="col-6"><label class="st-label">Bonus / overtime (৳)<input type="number" name="bonus" min="0" step="0.01" value="{{ $s->bonus }}" class="form-control mt-1"></label></div><div class="col-6"><label class="st-label">Other deduction (৳)<input type="number" name="other_deduction" min="0" step="0.01" value="{{ $s->other_deduction }}" class="form-control mt-1"></label></div><div class="col-12"><label class="st-label w-100">Note on the payslip<input name="note" maxlength="500" value="{{ $s->note }}" class="form-control mt-1"></label></div></div>
        <div class="modal-footer"><button class="btn-add-primary" style="height:36px;">Save</button></div></form></div></div>
    @elseif($s->status === 'approved' && $can('approve'))
    <div class="modal fade" id="pay{{ $s->id }}" tabindex="-1" aria-labelledby="payt{{ $s->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form method="POST" action="{{ route('admin.staff-payroll.pay', $s->id) }}" class="modal-content">@csrf
        <div class="modal-header"><h6 class="modal-title fw-bold" id="payt{{ $s->id }}">Pay {{ $s->member->name }} {{ $tk($s->net) }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body row g-3">@if($s->member->salary_account)<div class="col-12" style="font-size:13px;">Account: <strong>{{ $s->member->salary_account }}</strong></div>@endif<div class="col-6"><label class="st-label w-100">Paid by<select name="payment_method" class="form-select mt-1">@foreach(\App\Models\StaffMember::PAY_METHODS as $k => $l)<option value="{{ $k }}" @selected($s->member->salary_method === $k)>{{ $l }}</option>@endforeach</select></label></div><div class="col-6"><label class="st-label w-100">Transaction / cheque no.<input name="payment_reference" maxlength="100" class="form-control mt-1"></label></div><div class="col-12 st-muted">This records the payment and writes it in the general ledger. It does not send money, and it cannot be undone.</div></div>
        <div class="modal-footer"><button class="btn-add-primary" style="height:36px;">Mark as paid</button></div></form></div></div>
    @endif
    @endforeach

    <section class="st-card"><h2>Salary advances not yet recovered</h2><div class="st-body">
        @forelse($advances as $a)<div class="d-flex flex-wrap justify-content-between gap-2 py-1" style="font-size:13px;border-bottom:1px solid #f5f5f5;"><span><strong>{{ $a->member->name }}</strong>, {{ $a->given_on->format('d M Y') }}{{ $a->reason ? ': ' . $a->reason : '' }}</span><span>{{ $tk($a->outstanding()) }} left of {{ $tk($a->amount) }}, {{ $tk($a->monthly_recovery) }} a month</span></div>@empty<p class="st-muted m-0">None.</p>@endforelse
        @if($can('approve'))
        <form method="POST" action="{{ route('admin.staff-payroll.advances.store') }}" class="row g-2 mt-2 align-items-end">@csrf
            <div class="col-12 col-md-3"><label class="st-label" for="as">Give an advance to</label><select id="as" name="staff_member_id" class="form-select" required><option value="">Choose</option>@foreach($staff as $p)<option value="{{ $p->id }}" @selected((int) old('staff_member_id') === $p->id)>{{ $p->name }} ({{ $p->employee_code }})</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="st-label" for="aa">Amount (৳)</label><input id="aa" type="number" name="amount" min="1" step="0.01" value="{{ old('amount') }}" class="form-control" required></div>
            <div class="col-6 col-md-2"><label class="st-label" for="am">Take back a month</label><input id="am" type="number" name="monthly_recovery" min="1" step="0.01" value="{{ old('monthly_recovery') }}" class="form-control" required></div>
            <div class="col-6 col-md-2"><label class="st-label" for="ag">Given on</label><input id="ag" type="date" name="given_on" value="{{ old('given_on', $today) }}" max="{{ $today }}" class="form-control" required></div>
            <div class="col-6 col-md-2"><label class="st-label" for="ab">By</label><select id="ab" name="payment_method" class="form-select">@foreach(\App\Models\StaffMember::PAY_METHODS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            <div class="col-12 col-md-4"><label class="st-label" for="ar">Reason</label><input id="ar" name="reason" maxlength="255" class="form-control"></div>
            <div class="col-4 col-md-1"><button class="btn-add-primary" style="height:38px;">Give</button></div>
        </form>
        @endif
    </div></section>
</div>
@endsection
