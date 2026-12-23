@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => [], 'hint' => null, 'wide' => false, 'optional' => false])
@php
    $id = 'f_'.preg_replace('/\W/', '_', $name).'_'.substr(md5($attributes->get('form-id', '').$label), 0, 4);
    $current = old($name, $value);
    $bad = $errors->has($name);
    $extra = $attributes->except('form-id')->merge(['id' => $id, 'name' => $name, 'aria-invalid' => $bad ? 'true' : null, 'aria-describedby' => $bad ? $id.'_e' : null]);
@endphp
<div @class(['field', 'wide' => $wide || $type === 'textarea'])>
    <label for="{{ $id }}">{{ __($label) }} @if($optional)<span class="muted small">({{ __('optional') }})</span>@endif</label>
    @if($type === 'select')
        <select {{ $extra }}>
            @foreach($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ __($text) }}</option>
            @endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea {{ $extra }}>{{ $current }}</textarea>
    @elseif($type === 'password' || $type === 'file')
        <input type="{{ $type }}" {{ $extra }}>
    @else
        <input type="{{ $type }}" value="{{ $current }}" {{ $type === 'number' && ! $attributes->has('step') ? $extra->merge(['step' => 'any']) : $extra }}>
    @endif
    @if($hint)<div class="hint">{{ __($hint) }}</div>@endif
    @error($name)<div class="err" id="{{ $id }}_e">{{ $message }}</div>@enderror
</div>
