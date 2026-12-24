@extends('layouts.admin')
@section('title', 'Menus of ' . $tenant->name . ' | PRIME BOOKING Admin')

@section('content')
<div class="page-header-card">
    <h1 class="page-title m-0">{{ $tenant->name }}: menus</h1>
    <div class="page-breadcrumb mt-2"><a href="{{ route('admin.tenants.index') }}">Vendor Tenants</a><span class="sep">-</span><strong style="color:#333;">Menus &amp; submenus</strong></div>
</div>
<div class="page-content-area">
    @include('admin.pms._messages', ['configured' => true])
    <form method="POST" action="{{ route('admin.tenants.menus.save', $tenant->id) }}" class="form-card" id="vendorMenus">
        @csrf @method('PUT')
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <p class="m-0" style="font-size:13px; color:#64748b;">Ticked menus are shown in this vendor's panel. The others disappear and cannot be opened. Dashboard and My Profile are always on.</p>
            <label class="d-flex align-items-center gap-2" style="font-size:13px;"><input type="checkbox" data-all> Everything</label>
        </div>
        <div class="row g-3">
            @foreach($groups as $group => $menus)
                <div class="col-md-6 col-xl-4" role="group" aria-label="{{ $group }}">
                    <div style="border:1px solid #e2e8f0; border-radius:4px; padding:12px 14px; height:100%;">
                        <label class="d-flex align-items-center gap-2 fw-bold mb-2" style="font-size:13px; color:#0f172a;"><input type="checkbox" data-group> {{ $group }}</label>
                        @foreach($menus as $key => $menu)
                            <label class="d-flex align-items-center gap-2 ms-3" style="font-size:12.5px; color:#334155; min-height:28px;"><input type="checkbox" name="menus[]" value="{{ $key }}" @checked(! in_array($key, $tenant->menus_off ?? [], true))> {{ $menu['label'] }}</label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <button type="submit" class="btn-add-primary mt-3" style="font-size:13px; height:38px; padding:0 20px; border-radius:4px;">Save menus</button>
    </form>
</div>
<script>
    (() => {
        const form = document.getElementById('vendorMenus'), sets = [[form.querySelector('[data-all]'), form], ...[...form.querySelectorAll('[data-group]')].map((b) => [b, b.closest('[role=group]')])];
        const boxes = (from) => [...from.querySelectorAll('[name="menus[]"]')];
        const show = () => sets.forEach(([main, from]) => { const all = boxes(from), n = all.filter((b) => b.checked).length; main.checked = n === all.length; main.indeterminate = n > 0 && n < all.length; });
        form.addEventListener('change', (e) => { const set = sets.find(([main]) => main === e.target); if (set) boxes(set[1]).forEach((b) => { b.checked = e.target.checked; }); show(); });
        show();
    })();
</script>
@endsection
