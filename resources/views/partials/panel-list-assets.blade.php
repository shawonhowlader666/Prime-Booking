{{-- The list design of the panels: cards, filters, tables, exports. Deferred, so the scripts prepare the page before pb-table-standard.js styles it. --}}
@php
    $setting = fn (string $key, string $default = '') => \App\Models\SiteSetting::get($key, $default);
    $brand   = [
        'name'    => $setting('site_name', 'PRIME BOOKING'),
        'logo'    => asset('images/logo.png'),
        'address' => $setting('support_address') ?: $setting('company_city', 'Khulna, Bangladesh'),
        'phone'   => $setting('support_phone'),
        'email'   => $setting('support_email'),
        'libs'    => [asset('js/vendor/html2canvas-1.4.1.min.js'), asset('js/vendor/jspdf-2.5.2.umd.min.js')],
    ];
@endphp
<link rel="stylesheet" href="{{ asset('css/panel-list.css') }}?v={{ @filemtime(public_path('css/panel-list.css')) }}">
<script type="application/json" id="tbaBrand">{!! json_encode($brand, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@foreach(['panel-adapt', 'panel-list'] as $file)
<script src="{{ asset("js/{$file}.js") }}?v={{ @filemtime(public_path("js/{$file}.js")) }}" defer></script>
@endforeach
