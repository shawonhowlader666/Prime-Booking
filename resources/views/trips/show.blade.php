@extends('trips.layout')

@php
    $left   = $trip->seatsLeft();
    $open   = $trip->acceptsBookings() && $left > 0;
    $photos = $trip->media->where('kind', 'image');
    $videos = $trip->media->where('kind', 'video');
    $voices = $trip->media->where('kind', 'voice');
    $own    = auth()->id() === $trip->user_id;
    $preview = $own || $trip->is_demo;
    $off    = $quote['discount_amount'] + $quote['platform_discount_amount'];
@endphp

@section('title', $trip->title . ': ' . $trip->from_place . ' → ' . $trip->destination . ', ' . $trip->departs_at->timezone(site_tz())->format('d M Y') . ' | Prime Booking')
@section('meta_description', \Illuminate\Support\Str::limit("{$trip->from_place} to {$trip->destination}, " . $trip->departs_at->timezone(site_tz())->format('d M Y') . ". {$trip->description}", 155))
@section('og_title', $trip->title)
@if($trip->bannerUrl()) @section('og_image', $trip->bannerUrl()) @endif

@section('og_description', \Illuminate\Support\Str::limit("{$trip->from_place} to {$trip->destination}. {$trip->description}", 155))

@if($trip->is_demo) @section('robots', 'noindex, follow') @endif
@if($open && ! $trip->is_demo)
@section('schema')
<script type="application/ld+json">
{!! json_encode([['@context' => 'https://schema.org', '@type' => 'TouristTrip', 'name' => $trip->title, 'description' => \Illuminate\Support\Str::limit($trip->description, 300), 'image' => $trip->bannerUrl(),
    'itinerary' => [['@type' => 'Place', 'name' => $trip->from_place], ['@type' => 'Place', 'name' => $trip->destination]],
    'offers' => ['@type' => 'Offer', 'price' => number_format($quote['total_amount'], 2, '.', ''), 'priceCurrency' => 'BDT', 'availability' => 'https://schema.org/InStock', 'url' => route('trip-board.show', $trip->slug), 'validThrough' => $trip->departs_at->toIso8601String()],
    'provider' => ['@type' => 'Organization', 'name' => 'Prime Booking', 'url' => url('/')],
], ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Prime Booking', 'item' => url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => __('Trip Board'), 'item' => route('trip-board.index')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $trip->title, 'item' => route('trip-board.show', $trip->slug)],
]]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
</script>
@endsection
@endif

@section('trip')
<div style="padding-top:22px;">
    <p style="margin-bottom:14px;"><a href="{{ route('trip-board.index') }}" style="color:#047857; font-weight:600;"><i class="fa-solid fa-arrow-left"></i> {{ __('Trip Board') }}</a></p>
    @if($trip->status !== 'approved')
        <div class="tb-note">{{ __('Only you and the admins can see this page now, unless the trip is completed.') }} <x-trips.status :status="$trip->status" /> @if($trip->admin_note)<br>{{ $trip->admin_note }}@endif</div>
    @endif
    <div class="tb-two">
        <div>
            @if($trip->bannerUrl())<img class="tb-banner" src="{{ $trip->bannerUrl() }}" alt="{{ $trip->title }}" style="margin-bottom:18px;">@endif
            <section class="tb-panel cream">
                <div class="tb-tags">
                    <span class="tb-tag"><i class="fa-solid {{ $trip->typeIcon() }}"></i> {{ __($trip->typeLabel()) }}</span>
                    @if($trip->is_demo)<span class="tb-tag blue">{{ __('Demo') }}</span>@endif
                    @if($trip->isBoosted())<span class="tb-tag gold"><i class="fa-solid fa-bolt"></i> {{ __('Boosted') }}</span>@endif
                    @if($trip->isSoldOut())<span class="tb-tag red">{{ __('All seats booked') }}</span>@endif
                </div>
                <h1 style="font-size:clamp(22px,3.4vw,29px); margin:10px 0 6px; overflow-wrap:anywhere;">{{ $trip->title }}</h1>
                <div class="tb-route" style="font-size:16px;">{{ $trip->from_place }} <i class="fa-solid fa-arrow-right"></i> {{ $trip->destination }}</div>
                <ul class="tb-facts">
                    <li><b><i class="fa-solid fa-fingerprint"></i> {{ __('Trip ID') }}</b>:<span>{{ $trip->code }}</span></li>
                    <li><b><i class="fa-solid fa-chair"></i> {{ __('Seats left') }}</b>:<span>{{ $left }} / {{ $trip->seats_total }}</span></li>
                    <li><b><i class="fa-solid fa-calendar-day"></i> {{ __('Departure') }}</b>:<span>{{ $trip->departs_at->timezone(site_tz())->format('D, d M Y, h:i A') }}</span></li>
                    @if($trip->returns_at)<li><b><i class="fa-solid fa-rotate-left"></i> {{ __('Return') }}</b>:<span>{{ $trip->returns_at->timezone(site_tz())->format('D, d M Y, h:i A') }}</span></li>@endif
                    @if($trip->meeting_point)<li class="wide"><b><i class="fa-solid fa-location-dot"></i> {{ __('Meet at') }}</b>:<span>{{ $trip->meeting_point }}</span></li>@endif
                </ul>
                @if($trip->inclusions)<div class="tb-pills">@foreach($trip->inclusions as $item)<span class="tb-pill"><i class="fa-solid fa-check" style="color:#059669;"></i> {{ $item }}</span>@endforeach</div>@endif
                @if($open && ! $own)
                    <div class="tb-jump"><span class="tb-price">{{ format_price($quote['total_amount']) }} <small>/ {{ __('seat') }}</small></span><a class="tb-btn tb-btn-main" href="#book">{{ __('Book seats') }}</a></div>
                @endif
                <x-trips.voice :clips="$voices" />
            </section>
            <section class="tb-panel"><h2>{{ __('About this trip') }}</h2><div class="tb-text">{{ $trip->description }}</div></section>
            @if($videos->isNotEmpty() || $trip->videoEmbedUrl())
                <section class="tb-panel"><h2>{{ __('Video') }}</h2>
                    @foreach($videos as $video)<video class="tb-video" controls preload="metadata" src="{{ $video->url }}"></video>@endforeach
                    @if($trip->videoEmbedUrl())<iframe class="tb-video" src="{{ $trip->videoEmbedUrl() }}" title="{{ $trip->title }}" loading="lazy" allowfullscreen></iframe>@endif
                </section>
            @endif
            @if($photos->isNotEmpty())
                <section class="tb-panel"><h2>{{ __('Photos') }}</h2>
                    <div class="tb-gallery">@foreach($photos as $photo)<a href="{{ $photo->url }}" target="_blank" rel="noopener"><img src="{{ $photo->url }}" alt="{{ $trip->title }} {{ $loop->iteration }}" loading="lazy"></a>@endforeach</div>
                </section>
            @endif
        </div>

        <aside class="tb-sticky">
            <section class="tb-panel" id="book" style="scroll-margin-top:80px;">
                <div class="tb-price">
                    @if($off > 0)<del>{{ format_price($quote['list_total']) }}</del>@endif
                    {{ format_price($quote['total_amount']) }} <small>/ {{ __('seat') }}</small>
                </div>
                <div class="tb-seats" style="margin-bottom:16px;">
                    <div class="tb-seats-num"><span class="{{ $left <= 3 ? 'few' : '' }}">{{ $left ? __(':count seats left', ['count' => $left]) : __('All seats booked') }}</span><span>{{ $trip->seats_booked }}/{{ $trip->seats_total }}</span></div>
                    <div class="tb-meter" aria-hidden="true"><span style="width:{{ round($trip->seats_booked / max(1, $trip->seats_total) * 100) }}%"></span></div>
                </div>

                @if(! $open && ! $trip->is_demo)
                    <div class="tb-note" style="margin:0;">{{ $trip->isSoldOut() && ! $trip->hasDeparted() ? __('Every seat is booked. If someone cancels, this trip opens again.') : __('This trip is not taking bookings now.') }}</div>
                @elseif(auth()->guest() && ! $trip->is_demo)
                    <a class="tb-btn tb-btn-main w-100" href="{{ route('login', ['redirect' => '/trip-board/' . $trip->slug]) }}"><i class="fa-brands fa-google"></i> {{ __('Sign in with Google to book') }}</a>
                    <p class="tb-help">{{ __('An account is needed so your seats and refunds stay safe.') }}</p>
                    @if($gateways || $payLater)
                        <ul class="tb-ways">
                            @foreach($gateways as $key => $label)<li><i class="fa-solid fa-lock" aria-hidden="true"></i> {{ $label }}@if($key === 'sslcommerz') <span>SSLCommerz</span>@endif</li>@endforeach
                            @if($payLater)<li><i class="fa-solid fa-handshake" aria-hidden="true"></i> {{ __('Pay the organizer') }}</li>@endif
                        </ul>
                    @endif
                @elseif(! $gateways && ! $payLater)
                    <div class="tb-note" style="margin:0;">{{ __('Online payment is not available right now.') }}</div>
                @else
                    {{-- On a demo trip and on the organizer's own trip the same form is shown, switched off. --}}
                    @if($trip->is_demo)
                        <div class="tb-note">{{ __('This is a demo trip. Below is how booking works; no seat is sold and no money is taken here.') }}</div>
                    @elseif($own)
                        <a class="tb-btn tb-btn-dark w-100" href="{{ route('trip-board.mine') }}">{{ __('Manage your trip') }}</a>
                        <p class="tb-help" style="margin-bottom:14px;">{{ __('This is your own trip. Travellers book with the form below.') }}</p>
                    @endif
                    <form method="post" action="{{ $preview ? '' : route('trip-board.book', $trip->slug) }}" id="tbBook" data-price="{{ $quote['total_amount'] }}">
                        @csrf
                        <fieldset @disabled($preview)>
                        <div style="margin-bottom:12px;"><label for="bs">{{ __('Seats') }}</label><input class="tb-input" id="bs" type="number" name="seats" min="1" max="{{ min(20, $left) }}" value="{{ old('seats', 1) }}" required></div>
                        <div style="margin-bottom:12px;"><label for="bn">{{ __('Passenger name') }}</label><input class="tb-input" id="bn" name="passenger_name" maxlength="100" value="{{ old('passenger_name', auth()->user()?->name) }}" required autocomplete="name"></div>
                        <div style="margin-bottom:12px;"><label for="bp">{{ __('Phone') }}</label><input class="tb-input" id="bp" name="passenger_phone" type="tel" maxlength="20" value="{{ old('passenger_phone', auth()->user()?->phone) }}" required autocomplete="tel"></div>
                        <div style="margin-bottom:14px;"><label for="bo">{{ __('Note for the organizer (optional)') }}</label><input class="tb-input" id="bo" name="note" maxlength="500" value="{{ old('note') }}"></div>
                        @php $first = old('pay', array_key_first($gateways) ?? 'pay_organizer'); @endphp
                        @foreach($gateways as $key => $label)
                            <label class="tb-opt"><input type="radio" name="pay" value="{{ $key }}" @checked($first === $key)><span>{{ $label }}<small>@if($key === 'sslcommerz')<b>SSLCommerz</b> · @endif{{ __('Pay now, seats confirmed at once') }}</small></span></label>
                        @endforeach
                        @if($payLater)
                            <label class="tb-opt"><input type="radio" name="pay" value="pay_organizer" @checked($first === 'pay_organizer')><span>{{ __('Pay the organizer') }}<small>{{ __('The organizer confirms your seats first') }}</small></span></label>
                        @endif
                        <div class="tb-sum total"><span>{{ __('Total') }}</span><span id="tbTotal">৳{{ number_format($quote['total_amount'], 2) }}</span></div>
                        <button class="tb-btn tb-btn-main w-100" style="margin-top:10px;">{{ __('Book seats') }}</button>
                        </fieldset>
                    </form>
                    <script>
                    (function () {
                        const form = document.getElementById('tbBook'), seats = form.seats, total = document.getElementById('tbTotal');
                        const show = () => { total.textContent = '৳' + (form.dataset.price * Math.max(1, +seats.value || 1)).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };
                        seats.addEventListener('input', show); show();
                        form.addEventListener('submit', () => { form.querySelector('button').disabled = true; });
                        window.addEventListener('pageshow', () => { form.querySelector('button').disabled = false; });
                    })();
                    </script>
                @endif
            </section>
            <section class="tb-panel">
                <div class="tb-host" style="margin:0 0 14px;">
                    <img src="{{ $trip->user->avatar_url }}" alt="" style="width:46px; height:46px;">
                    <span><strong>{{ $trip->user->name }}</strong>@if($trip->organizer?->is_verified) <i class="fa-solid fa-circle-check" style="color:#2563eb;" title="{{ __('Verified organizer') }}"></i>@endif<br>@if($rating['reviews'])<i class="fa-solid fa-star" style="color:#f59e0b;"></i> {{ number_format($rating['rating'], 1) }} ({{ __(':count reviews', ['count' => $rating['reviews']]) }})@else{{ __('Member since') }} {{ $trip->user->created_at?->format('M Y') }}@endif</span>
                </div>
                <a class="tb-btn tb-btn-line w-100" href="{{ route('trip-board.organizer', $trip->user_id) }}">{{ __('Organizer profile') }}</a>
                <p class="tb-help">{{ __('The organizer\'s phone number is shown after your seats are confirmed.') }}</p>
            </section>
            @if($trip->status === 'approved')
            <section class="tb-panel">
                <h3>{{ __('Share this trip') }}</h3>
                @php $shareUrl = route('trip-board.show', $trip->slug); @endphp
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a class="tb-btn tb-btn-line tb-btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode($trip->title . ' ' . $shareUrl) }}"><i class="fa-brands fa-whatsapp" style="color:#16a34a;"></i> WhatsApp</a>
                    <a class="tb-btn tb-btn-line tb-btn-sm" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($shareUrl) }}"><i class="fa-brands fa-facebook" style="color:#1d4ed8;"></i> Facebook</a>
                    <button type="button" class="tb-btn tb-btn-line tb-btn-sm" data-url="{{ $shareUrl }}" data-done="{{ __('Copied') }}" onclick="navigator.clipboard.writeText(this.dataset.url).then(() => { this.textContent = this.dataset.done; })"><i class="fa-regular fa-copy"></i> {{ __('Copy link') }}</button>
                </div>
                @auth @unless($own || $trip->is_demo)
                <details style="margin-top:14px;">
                    <summary style="cursor:pointer; font-size:13.5px; color:#b91c1c;">{{ __('Report this trip') }}</summary>
                    <form method="post" action="{{ route('trip-board.report', $trip->slug) }}" style="margin-top:10px;">
                        @csrf
                        <label for="rr">{{ __('What is wrong?') }}</label>
                        <select class="tb-input" id="rr" name="reason" required>@foreach(\App\Models\TripReport::REASONS as $key => $label)<option value="{{ $key }}">{{ __($label) }}</option>@endforeach</select>
                        <label for="rd" style="margin-top:8px;">{{ __('Details (optional)') }}</label>
                        <input class="tb-input" id="rd" name="details" maxlength="500">
                        <button class="tb-btn tb-btn-red tb-btn-sm" style="margin-top:10px;">{{ __('Send report') }}</button>
                    </form>
                </details>
                @endunless @endauth
            </section>
            @endif
        </aside>
    </div>

    @if($more->isNotEmpty())
        <h2 style="font-size:19px; margin:18px 0 14px;">{{ __('More trips to :place', ['place' => $trip->destination]) }}</h2>
        @foreach($more as $other)<x-trips.card :trip="$other" />@endforeach
    @endif
</div>
@endsection
