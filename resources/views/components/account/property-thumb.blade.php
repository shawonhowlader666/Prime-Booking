@props(['property' => null, 'width' => 84, 'height' => 64, 'radius' => 10])
{{-- A booking's property photo at a fixed size. With no photo on file it shows the
     site placeholder, never a stock photo of some other hotel. --}}
<img src="{{ media_url($property?->primary_image) }}"
     onerror="this.onerror=null;this.src='{{ asset('images/placeholder-hotel.svg') }}';"
     alt="{{ $property?->name ?? '' }}"
     width="{{ $width }}" height="{{ $height }}" loading="lazy"
     {{ $attributes->merge(['class' => 'flex-shrink-0']) }}
     style="width: {{ $width }}px; height: {{ $height }}px; object-fit: cover; border-radius: {{ $radius }}px;">
