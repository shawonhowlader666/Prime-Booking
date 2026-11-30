{{--
    "Prime Booking Preferred" — shown only for listings an admin marked preferred
    (Platform settings in the hotel form). Same look on the search card and the hotel page.
--}}
@props(['size' => 'md'])   {{-- md | sm | icon (tight cards: thumb only, name in the tooltip) --}}
@php $small = $size !== 'md'; $iconOnly = $size === 'icon'; @endphp
<span {{ $attributes->merge(['class' => 'pb-preferred-badge']) }}
      title="Prime Booking Preferred: a partner property that meets our service and value standards"
      style="display: inline-flex; align-items: center; gap: 4px; vertical-align: middle; white-space: nowrap; line-height: 1;
             background: #eef4ff; color: #1d4ed8; border: 1px solid #c7d7fe; border-radius: 4px;
             padding: {{ $iconOnly ? '2px 4px' : ($small ? '2px 6px' : '3px 8px') }}; font-size: {{ $small ? '10.5px' : '11.5px' }}; font-weight: 700; letter-spacing: 0.1px;">
    <svg viewBox="0 0 24 24" width="{{ $small ? 11 : 12 }}" height="{{ $small ? 11 : 12 }}" fill="#1d4ed8" aria-hidden="true" style="flex-shrink: 0;">
        <path d="M2 21h4V9H2v12zm20-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L13.17 1 6.59 7.59C6.22 7.95 6 8.45 6 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/>
    </svg>
    @if($iconOnly)<span class="visually-hidden">Prime Booking Preferred</span>@else<span>Prime Booking Preferred</span>@endif
</span>
