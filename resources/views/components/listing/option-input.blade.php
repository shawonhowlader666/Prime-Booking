{{--
    One value from an option list (room name, bed type, view ...): pick a suggestion or
    type a new value. New values are added to the list when the form is saved; the same
    value in another spelling ("deluxe room") is stored as the existing option.
--}}
@props([
    'name',
    'group',
    'value' => null,
    'label' => null,
    'required' => false,
    'placeholder' => 'Choose or type…',
    'help' => null,
    'icon' => 'fa-tag',
    'addable' => false,
])
@php
    $catalog = app(\App\Services\Catalog\CatalogService::class);
    $listId  = 'dl_' . $group;
    $fieldId = 'f_' . \Illuminate\Support\Str::slug($name, '_');
    $current = old($name, $value);
    // Admins can add to every list; vendors to the lists open to them (CatalogOption::GROUPS[...]['vendor']).
    $addable = $addable || (\App\Models\CatalogOption::GROUPS[$group]['vendor'] ?? false);
@endphp
@if($label)
    <label class="form-label" for="{{ $fieldId }}">{{ $label }}@if($required)<span class="req">*</span>@else<span class="opt">optional</span>@endif</label>
@endif
<div class="input-group">
    <span class="input-group-text lf-ig-icon"><i class="fa-solid {{ $icon }}"></i></span>
    <input type="text" id="{{ $fieldId }}" name="{{ $name }}" value="{{ $current }}" list="{{ $listId }}"
           class="form-control @error($name) is-invalid @enderror" placeholder="{{ $placeholder }}" autocomplete="off"
           maxlength="120" @required($required) {{ $attributes }}>
    @if($addable)
        <button type="button" class="btn lf-add-opt-btn" data-add-option data-group="{{ $group }}"
                data-target="#{{ $fieldId }}" data-datalist="#{{ $listId }}"
                data-title="Add {{ strtolower($label ?? 'option') }}" title="Add new {{ strtolower($label ?? 'option') }}">
            <i class="fa-solid fa-plus"></i>
        </button>
    @endif
</div>
@once("datalist-{$group}")
    <datalist id="{{ $listId }}">
        @foreach($catalog->options($group) as $opt)
            <option value="{{ $opt->label }}"></option>
        @endforeach
    </datalist>
@endonce
@error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
@if($help)<div class="form-text">{{ $help }}</div>@endif
