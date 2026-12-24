@props(['title'])
@php($brand = \App\Support\HotelDomain::current()?->name ?? config('app.name'))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __($title) }} | {{ $brand }}</title>
    <x-theme-files />
</head>
<body data-theme="theme-PurpleHeart" class="svgstroke-a bg-gradient">
<div class="auth-page">
    <div class="brand-icon d-flex align-items-center mb-4"><x-icon name="logo" size="32" /><span class="fw-bold ps-2 fs-5 text-gradient">{{ $brand }}</span></div>
    <main class="auth-body d-block">
        <h1>{{ __($title) }}</h1>
        @if(session('success'))<div class="note ok" role="status">{{ __(session('success')) }}</div>@endif
        {{ $slot }}
    </main>
    <footer class="mt-5 text-muted text-center">&copy; {{ now()->year }} {{ $brand }}</footer>
</div>
<script src="{{ asset('js/theme.js') }}?v={{ filemtime(public_path('js/theme.js')) }}" defer></script>
<script src="{{ asset('js/pms.js') }}?v={{ filemtime(public_path('js/pms.js')) }}" defer></script>
</body>
</html>
