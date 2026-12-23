<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Payslip {{ $slip->month }} {{ $slip->member->employee_code }}</title>
<style>
body{font:14px/1.5 system-ui,"Segoe UI",sans-serif;color:#0f172a;background:#eef2f6;margin:0;padding:24px}
main{max-width:720px;margin:auto;background:#fff;border:1px solid #dbe2ea;padding:32px}
header{display:flex;justify-content:space-between;gap:16px;border-bottom:2px solid #0f172a;padding-bottom:14px;margin-bottom:18px}h1{font-size:20px;margin:0}
dl{display:grid;grid-template-columns:auto 1fr auto 1fr;gap:4px 16px;margin:0 0 20px}dt{color:#64748b}dd{margin:0;font-weight:600}
table{width:100%;border-collapse:collapse}td{padding:8px 0;border-bottom:1px solid #e8edf2}td:last-child{text-align:right;font-variant-numeric:tabular-nums}.net td{font-size:17px;font-weight:800;border-top:2px solid #0f172a;border-bottom:0}
.sign{display:flex;justify-content:space-between;margin-top:64px}.sign span{border-top:1px solid #64748b;padding-top:4px;width:200px;text-align:center;color:#64748b}
.bar{max-width:720px;margin:0 auto 12px;display:flex;gap:8px}.bar a,.bar button{font:inherit;padding:6px 14px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;border-radius:4px;text-decoration:none;cursor:pointer}
@media(max-width:560px){dl{grid-template-columns:auto 1fr}main{padding:18px}}@media print{body{background:#fff;padding:0}main{border:0}.bar{display:none}}
</style></head><body>
@php $tk = fn ($n) => '৳ ' . number_format((float) $n, 2); $m = $slip->member; @endphp
<div class="bar"><button onclick="print()">Print / save PDF</button><a href="{{ request()->routeIs('admin.my.*') ? route('admin.my.index') : route('admin.staff-payroll.index', ['month' => $slip->month]) }}">Back</a></div>
<main>
<header><div><h1>Prime Booking</h1>Payslip for {{ $slip->monthLabel() }}</div><div style="text-align:right">No. PS-{{ str_pad((string) $slip->id, 5, '0', STR_PAD_LEFT) }}<br><strong>{{ strtoupper($slip->status) }}</strong></div></header>
<dl><dt>Name</dt><dd>{{ $m->name }}</dd><dt>Code</dt><dd>{{ $m->employee_code }}</dd><dt>Designation</dt><dd>{{ $m->designation ?: '—' }}</dd><dt>Department</dt><dd>{{ $m->department?->name ?? '—' }}</dd><dt>Days employed</dt><dd>{{ $slip->employed_days }} of {{ $slip->month_days }}</dd>@if($slip->paid_at)<dt>Paid</dt><dd>{{ $slip->paid_at->timezone(site_tz())->format('d M Y') }}, {{ \App\Models\StaffMember::PAY_METHODS[$slip->payment_method] ?? $slip->payment_method }}{{ $slip->payment_reference ? ' (' . $slip->payment_reference . ')' : '' }}</dd>@endif</dl>
<table>
<tr><td>Basic salary</td><td>{{ $tk($slip->basic) }}</td></tr><tr><td>House, medical and transport</td><td>{{ $tk($slip->allowances) }}</td></tr>
@if($slip->employed_days < $slip->month_days)<tr><td>Earned for {{ $slip->employed_days }} days</td><td>{{ $tk($slip->earned()) }}</td></tr>@endif
@if($slip->bonus > 0)<tr><td>Bonus / overtime</td><td>+ {{ $tk($slip->bonus) }}</td></tr>@endif
@if($slip->unpaid_deduction > 0)<tr><td>Unpaid days ({{ $slip->unpaid_days }})</td><td>− {{ $tk($slip->unpaid_deduction) }}</td></tr>@endif
@if($slip->other_deduction > 0)<tr><td>Other deduction</td><td>− {{ $tk($slip->other_deduction) }}</td></tr>@endif
@if($slip->advance_deduction > 0)<tr><td>Salary advance taken back</td><td>− {{ $tk($slip->advance_deduction) }}</td></tr>@endif
<tr class="net"><td>Net salary</td><td>{{ $tk($slip->net) }}</td></tr></table>
@if($slip->note)<p>{{ $slip->note }}</p>@endif
<div class="sign"><span>Employee</span><span>Authorised by</span></div>
</main></body></html>
