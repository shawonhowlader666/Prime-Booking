{{--
    An optional number (distance, price, count ...). Blank stays blank: nothing is pre-filled.
--}}
@props([
    'name',
    'label',
    'value' => null,
    'icon' => 'fa-hashtag',
    'min' => 0,
    'max' => null,
    'step' => '1',
    'placeholder' => null,
    'hint' => 'optional',
    'suffix' => null,
    'help' => null,
])
@php
    $fieldId = 'f_' . \Illuminate\Support\Str::slug($name, '_');
    $current = old($name, $value);
    // Whole amounts show without ".00" (decimal casts return "1500.00").
    if (is_numeric($current) && (float) $current == (int) $current) {
        $current = (int) $current;
    }
@endphp
<label class="form-label" for="{{ $fieldId }}">{{ $label }}<span class="opt">{{ $hint }}</span></label>
<div class="input-group">
    <span class="input-group-text lf-ig-icon"><i class="fa-solid {{ $icon }}"></i></span>
    <input type="number" id="{{ $fieldId }}" name="{{ $name }}" value="{{ $current }}" min="{{ $min }}" @if($max !== null) max="{{ $max }}" @endif step="{{ $step }}"
           class="form-control @error($name) is-invalid @enderror" @if($placeholder) placeholder="{{ $placeholder }}" @endif {{ $attributes }}>
    @if($suffix)<span class="input-group-text">{{ $suffix }}</span>@endif
</div>
@error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
@if($help)<div class="form-text">{{ $help }}</div>@endif
