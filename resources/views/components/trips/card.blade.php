@props(['trip', 'manage' => false])
@php
    $quote  = \App\Services\Trips\TripPricing::quote($trip);
    $left   = $trip->seatsLeft();
    $mode   = \App\Services\Trips\TripSettings::beam();
    $live   = $trip->status === 'approved' && ! $trip->hasDeparted() && $left > 0;
    $beam   = ($manage && $trip->status === 'pending') || ($live && ($mode === 'all' || ($mode === 'boosted' && ($trip->isBoosted() || $trip->admin_priority > 0))));
    $voice  = $trip->media->firstWhere('kind', 'voice');
    $photos = $trip->media->where('kind', 'image')->count();
    $off    = $quote['discount_amount'] + $quote['platform_discount_amount'];
    $link   = route('trip-board.show', $trip->slug);
@endphp
<article class="tb-card {{ $beam ? 'beam' : '' }}">
    <div class="tb-card-in">
        <div class="tb-card-main">
            <div class="tb-card-top">
                <a class="tb-photo" href="{{ $link }}" tabindex="-1" aria-hidden="true">
                    @if($trip->bannerUrl())<img src="{{ $trip->bannerUrl() }}" alt="" loading="lazy">@else<i class="fa-solid {{ $trip->typeIcon() }}"></i>@endif
                </a>
                <div style="min-width:0;">
                    <div class="tb-tags">
                        <span class="tb-tag"><i class="fa-solid {{ $trip->typeIcon() }}"></i> {{ __($trip->typeLabel()) }}</span>
                        @if($trip->is_demo)<span class="tb-tag blue">{{ __('Demo') }}</span>@endif
                        @if($trip->isBoosted())<span class="tb-tag gold"><i class="fa-solid fa-bolt"></i> {{ __('Boosted') }}</span>@endif
                        @if($off > 0)<span class="tb-tag red">{{ rtrim(rtrim(number_format($off / max(0.01, $quote['list_total']) * 100, 1), '0'), '.') }}% {{ __('off') }}</span>@endif
                        @if($manage)<x-trips.status :status="$trip->status" />@endif
                    </div>
                    <h3><a href="{{ $link }}">{{ $trip->title }}</a></h3>
                    <div class="tb-route">{{ $trip->from_place }} <i class="fa-solid fa-arrow-right" aria-label="{{ __('to') }}"></i> {{ $trip->destination }}</div>
                </div>
            </div>
            <ul class="tb-facts">
                <li><b><i class="fa-solid fa-fingerprint"></i> {{ __('Trip ID') }}</b>:<span>{{ $trip->code }}</span></li>
                <li><b><i class="fa-solid fa-calendar-day"></i> {{ __('Departure') }}</b>:<span>{{ $trip->departs_at->timezone(site_tz())->format('d M Y, h:i A') }}</span></li>
                @if($trip->returns_at)<li><b><i class="fa-solid fa-rotate-left"></i> {{ __('Return') }}</b>:<span>{{ $trip->returns_at->timezone(site_tz())->format('d M Y, h:i A') }}</span></li>@endif
                @if($trip->meeting_point)<li><b><i class="fa-solid fa-location-dot"></i> {{ __('Meet at') }}</b>:<span>{{ $trip->meeting_point }}</span></li>@endif
                @if($photos || $trip->media->contains('kind', 'video') || $trip->video_url)
                    <li><b><i class="fa-solid fa-photo-film"></i> {{ __('Media') }}</b>:<span>{{ $photos ? __(':count photos', ['count' => $photos]) : '' }}{{ $photos && ($trip->video_url || $trip->media->contains('kind', 'video')) ? ', ' : '' }}{{ $trip->video_url || $trip->media->contains('kind', 'video') ? __('video') : '' }}</span></li>
                @endif
                <li class="wide"><b><i class="fa-solid fa-note-sticky"></i> {{ __('Details') }}</b>:<span>{{ \Illuminate\Support\Str::limit($trip->description, 130) }}</span></li>
            </ul>
            @if($trip->inclusions)
                <div class="tb-pills">@foreach(array_slice($trip->inclusions, 0, 5) as $item)<span class="tb-pill">{{ $item }}</span>@endforeach</div>
            @endif
            @if($voice)
                <div class="tb-voice"><strong><i class="fa-solid fa-microphone-lines"></i> {{ __('Voice message from the organizer') }}</strong><audio controls preload="none" src="{{ $voice->url }}"></audio></div>
            @endif
        </div>
        <div class="tb-card-side">
            <div>
                <div class="tb-price">
                    @if($off > 0)<del>{{ format_price($quote['list_total']) }}</del>@endif
                    {{ format_price($quote['total_amount']) }} <small>/ {{ __('seat') }}</small>
                </div>
                <div class="tb-seats">
                    <div class="tb-seats-num">
                        <span class="{{ $left <= 3 ? 'few' : '' }}">{{ $left ? __(':count seats left', ['count' => $left]) : __('All seats booked') }}</span>
                        <span>{{ $trip->seats_booked }}/{{ $trip->seats_total }}</span>
                    </div>
                    <div class="tb-meter" aria-hidden="true"><span style="width:{{ round($trip->seats_booked / max(1, $trip->seats_total) * 100) }}%"></span></div>
                </div>
                @unless($manage)
                    <div class="tb-host">
                        <img src="{{ $trip->user->avatar_url }}" alt="" loading="lazy">
                        <span><strong>{{ $trip->user->name }}</strong>@if($trip->organizer?->is_verified) <i class="fa-solid fa-circle-check" style="color:#2563eb;" title="{{ __('Verified organizer') }}"></i>@endif<br>{{ __('Organizer') }}</span>
                    </div>
                @endunless
            </div>
            <div class="tb-actions">
                @if($manage)
                    <a class="tb-btn tb-btn-line" href="{{ $link }}"><i class="fa-solid fa-eye"></i> {{ __('View trip') }}</a>
                    @if($trip->isEditable())<a class="tb-btn tb-btn-dark" href="{{ route('trip-board.edit', $trip->id) }}"><i class="fa-solid fa-pen"></i> {{ __('Edit') }}</a>@endif
                @else
                    <a class="tb-btn tb-btn-main" href="{{ $link }}#book">{{ $live && ! $trip->is_demo ? __('Book seats') : __('View trip') }}</a>
                    <a class="tb-btn tb-btn-dark" href="{{ route('trip-board.organizer', $trip->user_id) }}"><i class="fa-solid fa-user" style="color:#fbbf24;"></i> {{ __('Organizer profile') }}</a>
                @endif
            </div>
        </div>
        @if(trim($slot) !== '')<div style="grid-column:1/-1;">{{ $slot }}</div>@endif
    </div>
</article>
