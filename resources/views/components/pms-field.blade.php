@props(['name', 'label', 'value' => null, 'type' => 'text', 'required' => false, 'class' => 'col-md-6'])

<div class="{{ $class }}">
    <label class="form-label" for="{{ $name }}">{{ $label }}{{ $required ? ' *' : '' }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" @required($required)
        {{ $attributes->merge(['class' => 'form-control' . ($errors->has($name) ? ' is-invalid' : ''), 'maxlength' => $type === 'text' ? 255 : null]) }}>
</div>
