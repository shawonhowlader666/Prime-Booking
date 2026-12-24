{{-- The HotelAir theme with our own rules after it. The first script sets light or dark before anything is drawn. --}}
@php($asset = fn (string $path) => asset($path).'?v='.filemtime(public_path($path)))
<meta name="theme-color" content="#4C3575">
<link rel="icon" href="{{ asset('assets/images/favicon.ico') }}">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/favicon-32x32.png') }}">
<link rel="apple-touch-icon" href="{{ asset('assets/images/apple-touch-icon.png') }}">
<script>(function(){var m;try{m=localStorage.getItem('theme')}catch(e){}if(m==='dark'||(m==='auto'&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.setAttribute('data-bs-theme','dark')})()</script>
<link rel="stylesheet" href="{{ $asset('assets/css/fonts.css') }}">
<link rel="stylesheet" href="{{ $asset('assets/css/dataTables.min.css') }}">
<link rel="stylesheet" href="{{ $asset('assets/css/style.min.css') }}">
<link rel="stylesheet" href="{{ $asset('css/pms.css') }}">
