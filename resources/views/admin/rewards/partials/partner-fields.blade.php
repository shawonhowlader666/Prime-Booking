{{-- Fields shared by the add and edit forms. $p = RewardPartner|null, $prefix = unique id prefix. --}}
@php
    $editing = $p !== null;
    $val = fn (string $f, $d = null) => $editing && old('_partner') != $p->id ? $p->{$f} : old($f, $p?->{$f} ?? $d);
@endphp
<div class="col-md-5">
    <label class="form-label" for="{{ $prefix }}_name">Programme name<span class="req">*</span></label>
    <input type="text" id="{{ $prefix }}_name" name="name" class="form-control" value="{{ $val('name') }}" required maxlength="120" placeholder="e.g. Biman Loyalty Club">
</div>
<div class="col-md-4">
    <label class="form-label" for="{{ $prefix }}_cat">Category<span class="req">*</span></label>
    <select id="{{ $prefix }}_cat" name="category" class="form-select" required>
        <option value="" disabled @selected(!$val('category'))>Choose…</option>
        @foreach(\App\Models\RewardPartner::CATEGORIES as $key => $label)
            <option value="{{ $key }}" @selected($val('category') === $key)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="col-md-3">
    <label class="form-label" for="{{ $prefix }}_sort">Display order<span class="opt">optional</span></label>
    <input type="number" id="{{ $prefix }}_sort" name="sort_order" class="form-control" value="{{ $val('sort_order') }}" min="0" max="100000" placeholder="Last">
</div>
<div class="col-md-5">
    <label class="form-label" for="{{ $prefix }}_sub">Operator / subtitle<span class="opt">optional</span></label>
    <input type="text" id="{{ $prefix }}_sub" name="subtitle" class="form-control" value="{{ $val('subtitle') }}" maxlength="120" placeholder="e.g. Biman Bangladesh Airlines">
</div>
<div class="col-md-7">
    <label class="form-label" for="{{ $prefix }}_rate">Earn rate<span class="opt">optional · shown to guests</span></label>
    <input type="text" id="{{ $prefix }}_rate" name="rate_text" class="form-control" value="{{ $val('rate_text') }}" maxlength="120" placeholder="e.g. Earn 400 miles per stay">
</div>
<div class="col-md-5">
    <label class="form-label" for="{{ $prefix }}_idl">Membership ID label<span class="opt">optional</span></label>
    <input type="text" id="{{ $prefix }}_idl" name="id_label" class="form-control" value="{{ $val('id_label') }}" maxlength="120" placeholder="e.g. Frequent flyer number">
</div>
<div class="col-md-7">
    <label class="form-label" for="{{ $prefix }}_idp">Membership ID hint<span class="opt">optional</span></label>
    <input type="text" id="{{ $prefix }}_idp" name="id_placeholder" class="form-control" value="{{ $val('id_placeholder') }}" maxlength="160" placeholder="e.g. 10-digit number on your membership card">
</div>
<div class="col-md-6">
    <label class="form-label" for="{{ $prefix }}_logo">Logo<span class="opt">optional · PNG, JPG or WebP, up to 2 MB</span></label>
    <input type="file" id="{{ $prefix }}_logo" name="logo" class="form-control" accept="image/png,image/jpeg,image/webp">
    @if($editing && $p->logo_path)
        <label class="small text-danger mt-1 d-inline-flex align-items-center gap-1"><input type="checkbox" name="remove_logo" value="1" class="form-check-input m-0"> Remove current logo</label>
    @endif
</div>
<div class="col-md-6 d-flex align-items-end">
    <div class="lf-switch w-100">
        <input type="hidden" name="is_active" value="0">
        <input class="form-check-input" type="checkbox" role="switch" id="{{ $prefix }}_active" name="is_active" value="1" @checked($editing ? (old('_partner') == $p->id ? old('is_active') : $p->is_active) : old('is_active', true))>
        <label for="{{ $prefix }}_active"><strong>Offered to guests</strong><small>Turn off to hide it without deleting.</small></label>
    </div>
</div>
