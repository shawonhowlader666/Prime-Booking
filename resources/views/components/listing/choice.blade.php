{{--
    A select for a fact with fixed states (free / paid / none, yes / no ...).
    The empty first option means "not stated": nothing is chosen for the editor,
    and a fact left blank is shown to guests as "—".
--}}
@props([
    'name',
    'label',
    'choices' => [],
    'value' => null,
    'icon' => 'fa-circle-question',
    'blank' => 'Not stated',
    'help' => null,
])
@php
    $fieldId = 'f_' . \Illuminate\Support\Str::slug($name, '_');
    $current = (string) old($name, $value ?? '');
@endphp
<label class="form-label" for="{{ $fieldId }}">{{ $label }}<span class="opt">optional</span></label>
<div class="input-group">
    <span class="input-group-text lf-ig-icon"><i class="fa-solid {{ $icon }}"></i></span>
    <select id="{{ $fieldId }}" name="{{ $name }}" class="form-select @error($name) is-invalid @enderror" {{ $attributes }}>
        <option value="">{{ $blank }}</option>
        @foreach($choices as $key => $text)
            <option value="{{ $key }}" @selected($current !== '' && $current === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
</div>
@error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
@if($help)<div class="form-text">{{ $help }}</div>@endif
