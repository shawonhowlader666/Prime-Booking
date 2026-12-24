@props(['name'])
{{-- A person without a photo: first letters on the theme colour. --}}
@php($letters = collect(preg_split('/\s+/u', trim($name)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''))
<span {{ $attributes->merge(['class' => 'avatar face rounded-circle border border-3']) }} aria-hidden="true">{{ mb_strtoupper($letters) }}</span>
