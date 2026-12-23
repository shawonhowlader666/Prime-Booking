{{-- Page header of every Staff & HR page: $title, $crumb, optional $actions (HTML slot) --}}
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">{{ $title }}</h1>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">{{ $actions ?? '' }}</div>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route(auth()->user()->staffMember ? 'admin.my.index' : 'admin.dashboard') }}"><i class="fa-solid fa-house me-1"></i> Home</a>
        <span class="sep">-</span><span>Staff &amp; HR</span>
        <span class="sep">-</span><strong style="color:#333;">{{ $crumb ?? $title }}</strong>
    </div>
</div>
@once
<style>
    @media(max-width:575.98px){.pb-filter-form{flex-wrap:wrap!important}}
    .st-label{font-size:12px;font-weight:600;color:#1e293b;margin-bottom:5px}
    .st-muted{font-size:11.5px;color:#64748b}
    .st-pill{display:inline-block;font-size:11px;font-weight:700;padding:3px 8px;border-radius:4px;white-space:nowrap}
    .st-green{background:#e8f8ee;color:#157a3c}.st-amber{background:#fff4e3;color:#9a5b00}.st-red{background:#fdecec;color:#b42323}.st-grey{background:#f1f5f9;color:#475569}.st-blue{background:#e6f4ff;color:#0958a8}
    .st-card{background:#fff;border:1px solid #e2e8f0;border-radius:4px;margin-bottom:16px}
    .st-card>h2{font-size:14px;font-weight:700;margin:0;padding:12px 16px;border-bottom:1px solid #f0f0f0;color:#1e293b}
    .st-card>.st-body{padding:16px}
    .st-dl{display:grid;grid-template-columns:140px 1fr;gap:6px 12px;font-size:13px;margin:0}.st-dl dt{color:#64748b;font-weight:500}.st-dl dd{margin:0;color:#0f172a;font-weight:600;overflow-wrap:anywhere}
    .st-card .form-control,.st-card .form-select,.modal .form-control,.modal .form-select{font-size:13px;border-radius:4px;min-height:38px}
</style>
@endonce
@if(session('success'))<div class="admin-alert success" role="status" style="margin:12px 24px 0; border-radius:4px; padding:12px 16px;"><i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}</div>@endif
@if(session('credentials'))
<div class="st-card" style="margin:12px 24px 0; border-color:#ff9f43;">
    <div class="st-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div style="font-size:13px;">
            <strong>Login details, shown only once.</strong> Give them to the person; they must set their own password at the first sign-in.
            <div id="stCredentials" style="font-family:monospace; margin-top:6px; white-space:pre-line;">{{ route('admin.login') }}
E-mail: {{ session('credentials.email') }}
Password: {{ session('credentials.password') }}</div>
        </div>
        <button type="button" class="btn-tbl-copy" onclick="navigator.clipboard.writeText(document.getElementById('stCredentials').innerText).then(() => this.textContent = 'Copied')">Copy</button>
    </div>
</div>
@endif
