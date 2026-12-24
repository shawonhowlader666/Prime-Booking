@props(['en', 'bn'])
{{-- Tells search engines that these two addresses are the same page in two languages. --}}
<link rel="alternate" hreflang="en" href="{{ $en }}">
<link rel="alternate" hreflang="bn" href="{{ $bn }}">
<link rel="alternate" hreflang="x-default" href="{{ $en }}">
