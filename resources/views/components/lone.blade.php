@props(['title'])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __($title) }} | {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/pms.css') }}?v={{ filemtime(public_path('css/pms.css')) }}">
</head>
<body>
<main class="lone">
    <div class="card">
        <h1>{{ __($title) }}</h1>
        @if(session('success'))<div class="note ok" role="status">{{ __(session('success')) }}</div>@endif
        {{ $slot }}
    </div>
</main>
<script src="{{ asset('js/pms.js') }}" defer></script>
</body>
</html>
