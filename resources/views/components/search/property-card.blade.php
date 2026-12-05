@props(['item', 'isFirst' => false, 'isSecond' => false, 'userWishlists' => []])

@once
<style>
    .ScreenReaderOnly__ScreenReaderOnlyStyled-sc-szxtre-0, 
    .fuICnK, 
    .ScreenReaderOnly,
    .visually-hidden-pb {
        display: none !important;
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        padding: 0 !important;
        margin: -1px !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        white-space: nowrap !important;
        border: 0 !important;
    }
    .pb-address-btn,
    button.pb-address-btn {
        border: none !important;
        background: transparent !important;
        padding: 0 !important;
        outline: none !important;
        box-shadow: none !important;
        text-align: left !important;
        cursor: pointer !important;
        text-decoration: none !important;
    }
    .pb-address-btn:focus,
    .pb-address-btn:active {
        outline: none !important;
        box-shadow: none !important;
        border: none !important;
    }
    .PropertyCardBaseJacket {
        transition: box-shadow 0.2s ease, border-color 0.2s ease !important;
    }
    /* Rounded card corners; the photo keeps square corners (as on the reference card) */
    .PropertyCardItem [data-element-name="PropertyCardBaseJacket"] {
        border-radius: 8px !important;
    }
    .PropertyCardItem [data-element-name="property-card-gallery"] {
        border-radius: 0 !important;
    }
    .PropertyCardBaseJacket:hover {
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12) !important;
        border-color: #b0c9f0 !important;
    }
    .PropertyCardBaseJacket:hover .pb-hotel-title-link h2 {
        color: #2067e1 !important;
        text-decoration: underline !important;
    }

    /* Pb Heart / Wishlist Button */
    .pb-heart-wrap {
        position: absolute !important;
        top: 10px !important;
        right: 10px !important;
        z-index: 15 !important;
    }
    .pb-heart-btn {
        width: 34px !important;
        height: 34px !important;
        border-radius: 50% !important;
        background: #ffffff !important;
        border: 1px solid rgba(0, 0, 0, 0.08) !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.18) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        padding: 0 !important;
        outline: none !important;
        transition: transform 0.15s ease, box-shadow 0.15s ease !important;
    }
    .pb-heart-btn:hover {
        transform: scale(1.08) !important;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.25) !important;
    }

    /* Pb Slide Counter Pill */
    .pb-slide-counter-pill {
        position: absolute !important;
        bottom: 10px !important;
        left: 10px !important;
        z-index: 15 !important;
        background: rgba(0, 0, 0, 0.6) !important;
        color: #ffffff !important;
        padding: 2px 8px !important;
        border-radius: 4px !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        line-height: 16px !important;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        pointer-events: none !important;
    }

    /* Pb Carousel Arrows */
    .pb-carousel-arrow-wrap {
        position: absolute !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        z-index: 15 !important;
        transition: opacity 0.2s ease !important;
    }
    .pb-arrow-prev {
        left: 8px !important;
    }
    .pb-arrow-next {
        right: 8px !important;
    }
    .pb-carousel-arrow-wrap.is-disabled {
        display: none !important;
    }
    .pb-carousel-nav-btn {
        width: 28px !important;
        height: 28px !important;
        background: #ffffff !important;
        border-radius: 50% !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25) !important;
        border: none !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer !important;
        padding: 0 !important;
        outline: none !important;
        transition: transform 0.15s ease !important;
    }
    .pb-carousel-nav-btn:hover {
        transform: scale(1.08) !important;
    }

    /* Pb Check Availability Button */
    .pb-check-avail-btn {
        background-color: #2067e1 !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 6px !important;
        padding: 8px 16px !important;
        font-size: 13.5px !important;
        font-weight: 700 !important;
        width: 100% !important;
        cursor: pointer !important;
        text-align: center !important;
        outline: none !important;
        box-shadow: none !important;
        display: block !important;
        line-height: 1.3 !important;
        transition: background-color 0.15s ease !important;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    }
    .pb-check-avail-btn:hover {
        background-color: #1652b5 !important;
        color: #ffffff !important;
    }

    /* 📱 100% Mobile Responsive Adaptation for Property Card */
    @media (max-width: 767.98px) {
        .PropertyCardItem [data-element-name="PropertyCardBaseJacket"] {
            height: auto !important;
            min-height: unset !important;
            border-radius: 8px !important;
            overflow: hidden !important;
        }
        .PropertyCardItem .PropertyCard__Container {
            height: auto !important;
            min-height: unset !important;
            flex-direction: column !important;
            flex-wrap: wrap !important;
        }
        .PropertyCardItem .PropertyCard__MosaicContainer {
            flex: 0 0 100% !important;
            width: 100% !important;
            max-width: 100% !important;
            height: 195px !important;
            min-height: 195px !important;
            max-height: 195px !important;
        }
        .PropertyCardItem .PropertyCard__MosaicContainer .abb64-rounded-tl-8 {
            border-radius: 8px 8px 0 0 !important;
        }
        .PropertyCardItem .PropertyCard__MosaicContainer img {
            border-radius: 8px 8px 0 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            height: 195px !important;
            min-height: 195px !important;
            max-height: 195px !important;
        }
        .PropertyCardItem .PropertyCard__Section--propertyInfo {
            flex: 0 0 100% !important;
            width: 100% !important;
            max-width: 100% !important;
            min-height: unset !important;
            height: auto !important;
            padding: 12px 14px 8px 14px !important;
        }
        .PropertyCardItem .PropertyCard__Section--pricingInfo {
            flex: 0 0 100% !important;
            width: 100% !important;
            max-width: 100% !important;
            min-height: unset !important;
            height: auto !important;
            border-left: none !important;
            border-top: 1px solid #f0f2f5 !important;
            padding: 10px 14px 12px 14px !important;
            background: #ffffff !important;
        }
        .PropertyCardItem .PropertyCard__Section--pricingInfo .abb64-h-full {
            flex-direction: row !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 8px !important;
            min-height: unset !important;
            height: auto !important;
            padding: 0 !important;
        }
        .PropertyCardItem .PropertyCard__PricingHeadliner {
            text-align: left !important;
            width: auto !important;
        }
        .PropertyCardItem .PropertyCard__PricingHeadliner .abb64-items-end {
            align-items: flex-start !important;
            text-align: left !important;
        }
        .PropertyCardItem [data-element-name="property-card-price"] {
            width: auto !important;
            text-align: right !important;
        }
    }
</style>
@endonce

@php
    // Every value on the card comes from the listing's own data (or live inventory for the searched dates).
    // Nothing is keyed on a hotel's name or id.
    $get = fn (string $key, $default = null) => is_object($item) ? ($item->{$key} ?? $default) : ($item[$key] ?? $default);
    $isObj             = is_object($item);
    $id                = $get('id');
    $name              = (string) $get('name', '');
    $displayName       = $name;

    $currentPage       = (int)request('page', 1);
    $isFirstCard       = (!empty($isFirst) && $currentPage <= 1);

    // Address: area (from the location relation when loaded) and city.
    $cityStr = trim((string) $get('city', ''));
    $areaRaw = '';
    if ($item instanceof \Illuminate\Database\Eloquent\Model && $item->relationLoaded('location')) {
        $areaRaw = trim((string) ($item->location?->name ?? ''));
    }
    if ($areaRaw === '') {
        $areaRaw = trim((string) $get('area', ''));
    }
    $locationLabel = $areaRaw !== '' && strcasecmp($areaRaw, $cityStr) !== 0 ? ($areaRaw . ', ' . $cityStr) : $cityStr;

    $stars = min(5, max(0, (int) $get('star_rating', 0)));
    // "5-star Resort": the star rating and the property type, both from the listing.
    $typeLabel = $get('type') ? app(\App\Services\Catalog\CatalogService::class)->propertyTypeLabel((string) $get('type')) : '';
    $starTypeLabel = $stars > 0 ? trim($stars . '-star ' . $typeLabel) : $typeLabel;

    $currencyCode = \App\Services\CurrencyService::currentCode();
    $isRedPrice = true;

    // Price: the listing's nightly price; a strike-through only when a real original price is above it.
    $priceVal     = (float) $get('price_per_night', $get('price', 0));
    $origPriceVal = (float) $get('original_price', 0);
    $price        = number_format(\App\Services\CurrencyService::convert($priceVal));
    $origPrice    = $origPriceVal > $priceVal && $priceVal > 0 ? number_format(\App\Services\CurrencyService::convert($origPriceVal)) : null;
    $discount     = $origPrice ? (int) round((1 - $priceVal / $origPriceVal) * 100) : null;

    // Guest reviews: score and count are kept in sync with approved reviews (Review::syncPropertyRating).
    $revCountInt  = (int) $get('total_reviews', 0);
    $scoreNum     = $revCountInt > 0 ? (float) $get('rating_score', 0) : 0.0;
    $hasReviews   = $revCountInt > 0 && $scoreNum > 0;
    $score        = $hasReviews ? number_format($scoreNum, 1) : '';
    $ratingLabel  = \App\Services\Property\HotelPageData::scoreLabel($scoreNum);
    $reviewsCount = number_format($revCountInt);
    $locScoreVal  = (float) $get('location_score', 0);
    $hasLocScore  = $hasReviews && $locScoreVal > 0;
    $locScore     = $hasLocScore ? number_format($locScoreVal, 1) : null;

    // Badges: admin ribbon badge, earned "Best rated" ribbon, and live availability for the searched dates.
    $ribbonBadge       = trim((string) $get('ribbon_badge', ''));
    $isPreferred       = (bool) $get('is_preferred', false);   // admin-set "Prime Booking Preferred"
    $hasRibbon         = $stars === 5 && $hasReviews && $scoreNum >= 8.5 && $revCountInt >= 10;
    $roomsLeftForDates = $get('available_rooms_for_dates');
    $isSoldOutForDates = $roomsLeftForDates !== null && (int) $roomsLeftForDates === 0;
    $hasStillAvailable = $roomsLeftForDates !== null && (int) $roomsLeftForDates > 0 && (int) $roomsLeftForDates <= 5;
    $stillAvailableText = $hasStillAvailable ? ((int) $roomsLeftForDates) . ' still available' : '';
    $bookingUrgencyText = $isObj && $item instanceof \App\Models\Property
        ? app(\App\Services\SocialProofService::class)->getRecentBookingInfo($item)
        : null;
    $hasBoosted        = false;
    // Sea View badge: a room on sale looks at the sea (the rooms' own view field).
    $hasSeaView        = $item instanceof \App\Models\Property
        && $item->rooms()->where('status', 'active')->where(fn ($q) => $q->where('view_type', 'like', '%sea%')->orWhere('view_type', 'like', '%ocean%'))->exists();
    $hasCreditCardNote = (bool) $get('no_credit_card_required', false);
    $hasValuePick      = false;
    $hasFreeCancel     = (bool) $get('free_cancellation', false);   // the listing's own cancellation setting

    // Photos: the listing's own images only (never stock or third-party photos).
    $rawGallery = $get('images', []);
    if (is_string($rawGallery)) {
        $rawGallery = json_decode($rawGallery, true) ?: [];
    }
    $primary = $get('primary_image');
    $gallery = collect(array_merge($primary ? [$primary] : [], (array) $rawGallery))
        ->map(fn ($g) => is_array($g) ? ($g['url'] ?? '') : (string) $g)
        ->filter(fn ($g) => trim($g) !== '')
        ->map(fn ($g) => media_url($g, ''))
        ->filter(fn ($u) => $u !== '' && !\App\Services\Property\HotelPageData::isStockPhoto($u))
        ->unique()
        ->take(10)
        ->values()
        ->all();
    if (empty($gallery)) {
        $gallery = [asset('images/placeholder-hotel.svg')];
    }
    $totalImgs = count($gallery);

    // Detail page URL (keeps the search dates and party)
    $slug = $get('slug');
    $queryArgs = request()->query();
    $hotelDetailUrl = $slug ? route('hotel.show', array_merge(['slug' => $slug], $queryArgs)) : route('hotels.show', array_merge(['id' => $id], $queryArgs));

    // No coupon is applied on the card; codes are applied at checkout.
    $hasCoupon = false;
    $couponVal = '';

    // Wishlist check
    $isSaved = in_array($id, (array)$userWishlists);

    // Sparkle line under the address: the admin feature snippet. Highlights row: the listing's first amenities.
    $featureSnippet = trim((string) $get('feature_snippet', ''));
    $cardAmenities = $item instanceof \App\Models\Property ? \App\Services\Property\HotelPageData::amenityNames($item) : [];
    $rankAmenity = function (string $n): int {
        foreach (['beach', 'pool', 'wi-fi in all', 'spa', 'free of charge', 'airport', 'fitness', 'restaurant'] as $i => $w) { if (str_contains(mb_strtolower($n), $w)) { return $i; } }
        return 99;
    };
    usort($cardAmenities, fn ($x, $y) => $rankAmenity($x) <=> $rankAmenity($y));
    // One item per kind (a single pool entry, not indoor + outdoor + pool).
    $seenKinds = [];
    $cardAmenities = array_values(array_filter($cardAmenities, function ($n) use ($rankAmenity, &$seenKinds) { $k = $rankAmenity($n); if ($k === 99) { return true; } if (isset($seenKinds[$k])) { return false; } return $seenKinds[$k] = true; }));
    $highlightUsp = implode(' • ', array_slice($cardAmenities, 0, 4));

    // Kept for the card's highlighted style (previously keyed on hotel names): now the admin "featured" flag.
    $isBestWestern = false;
    $isSeaPearl = (bool) $get('is_featured', false);

    // "Best price for 5-star properties": the lowest nightly price among live properties of the same
    // star rating in the same city (one query per city and rating per page).
    static $bestPrice = [];
    $bestKey = mb_strtolower($cityStr) . '|' . $stars;
    if ($stars > 0 && $cityStr !== '' && !array_key_exists($bestKey, $bestPrice)) {
        $bestPrice[$bestKey] = (float) \App\Models\Property::whereIn('status', \App\Models\Property::LIVE_STATUSES)
            ->where('city', $cityStr)->where('star_rating', $stars)->where('price_per_night', '>', 0)->min('price_per_night');
    }
    $isBestPrice = $stars > 0 && $priceVal > 0 && ($bestPrice[$bestKey] ?? 0) > 0 && $priceVal <= $bestPrice[$bestKey];

    // Deal badge (admin list, picked in the property form) and "New to Prime Booking" (listed in the last 90 days).
    $dealBadge  = trim((string) $get('card_deal_badge', ''));
    $listedAt   = $get('approved_at') ?: $get('created_at');
    $isNewListing = $listedAt && \Illuminate\Support\Carbon::parse($listedAt)->gt(now()->subDays(90));

    // Parts the owner switched off in the property form ("Search result card").
    $cardHidden = $get('card_hidden', []);
    if (is_string($cardHidden)) { $cardHidden = json_decode($cardHidden, true) ?: []; }
    $show = fn (string $part) => ! in_array($part, (array) $cardHidden, true);
    if (! $show('star_type'))       { $starTypeLabel = ''; }
    if (! $show('feature_line'))    { $featureSnippet = ''; }
    if (! $show('still_available')) { $hasStillAvailable = false; }
    if (! $show('booked_today'))    { $bookingUrgencyText = null; }
    if (! $show('ribbon_badge'))    { $ribbonBadge = ''; }
    if (! $show('sea_view'))        { $hasSeaView = false; }
    if (! $show('best_price'))      { $isBestPrice = false; }
    if (! $show('deal_badge'))      { $dealBadge = ''; }
    if (! $show('highlights'))      { $highlightUsp = ''; }
    if (! $show('location_score'))  { $hasLocScore = false; }
    if (! $show('new_listing'))     { $isNewListing = false; }
    if (! $show('strike_price'))    { $origPrice = null; $discount = null; }
    if (! $show('free_cancel'))     { $hasFreeCancel = false; }
    $showReview = $show('review_score');
    // Rating from another booking site (admin-entered numbers, shown with the site's name) until own reviews exist.
    $extSource = trim((string) $get('external_rating_source', ''));
    $extScore  = (float) $get('external_rating_score', 0);
    $extCount  = (int) $get('external_rating_count', 0);
    $hasExternal = ! $hasReviews && $extSource !== '' && $extScore > 0 && $extCount > 0;
    $extLabel  = trim((string) $get('external_rating_label', '')) ?: \App\Services\Property\HotelPageData::scoreLabel($extScore);
    // Top bar: the first result on page 1 when the guest searched for this hotel by name.
    $searchedText = mb_strtolower(trim((string) request('destination', '')));
    $nameLower    = mb_strtolower($name);
    $showTopBanner = $isFirstCard && $show('top_banner') && mb_strlen($searchedText) >= 4
        && (str_contains($nameLower, $searchedText) || str_contains($searchedText, $nameLower));
    $topBannerText = 'Excellent choice! Book now to secure your room' . (price_guarantee() ? ' at the lowest guaranteed price.' : '.');
    // Sold out for the searched dates: the price column shows a notice instead of a price (as the listing has none to sell).
    $isSoldOutCard = $isSoldOutForDates || (bool) $get('is_sold_out', false);
@endphp

<li data-hotelid="{{ $id }}" data-selenium="hotel-item" class="PropertyCard PropertyCardItem" onclick="if(!event.target.closest('.pb-carousel-arrow-wrap, .pb-carousel-nav-btn, .pb-heart-wrap, .pb-heart-btn, .pb-address-btn, button, input, select') && !event.target.closest('a')){ window.open('{{ $hotelDetailUrl }}', '_blank'); }" style="margin-bottom: 16px; list-style: none; cursor: pointer;">
  <div role="group" aria-label="Property Card" class="abb64-box abb64-fill-inherit abb64-text-inherit">
    <a href="{{ $hotelDetailUrl }}" class="PropertyCard__Link" style="cursor: pointer; text-decoration: none; color: inherit; display: block;" property-id="{{ $id }}" data-element-index="{{ $idx ?? 0 }}" data-element-name="property-card-content" data-is-singleroom="false">
      <span class="visually-hidden" style="position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;">{{ $displayName }} opens in a new tab</span>
      <div data-element-name="PropertyCardBaseJacket" class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 WpdCM {{ ($isBestWestern || $isSeaPearl) ? 'abb64-bg-product-primary-subtle' : 'abb64-bg-generic-base-surface' }} abb64-border-generic-base-default abb64-fill-generic-base-default abb64-text-generic-base-default abb64-border-solid abb64-cursor-pointer abb64-rounded-8 abb64-border-1" style="min-height: 220px; box-sizing: border-box; {{ ($isBestWestern || $isSeaPearl) ? 'background-color: #f5f8ff !important; border-color: #cde0fc !important;' : '' }}">
        @if($showTopBanner)
          <div data-element-name="property-card-top-banner" style="background: linear-gradient(90deg, #2753a8 0%, #4f8ff0 100%); color: #fff; font-size: 13px; padding: 8px 14px; border-radius: 7px 7px 0 0; line-height: 1.35;">{{ $topBannerText }}</div>
        @endif
        <div class="Gridstyled__GridStyled-sc-dfh2k0-0 ewVkEu PropertyCard__Container" direction="row" style="min-height: 220px; display: flex; flex-direction: row; flex-wrap: nowrap; box-sizing: border-box;">
          
          {{-- 1. MOSAIC GALLERY CONTAINER (Exact Pb Layout) --}}
          <div class="Itemstyled__Item-sc-12uga7p-0 ftJhvu PropertyCard__MosaicContainer" style="position: relative; flex: 0 0 33.3333%; width: 33.3333%; height: 220px; min-height: 220px; max-height: 220px; overflow: visible; box-sizing: border-box;">
            @if($hasRibbon)
              <div class="pb-ribbon-badge" style="position: absolute !important; top: 10px !important; left: -4px !important; z-index: 25 !important; background-color: #2067e1 !important; color: #ffffff !important; padding: 2px 8px 2px 6px !important; border-radius: 0 3px 3px 0 !important; box-shadow: 0 2px 6px rgba(0,0,0,0.25) !important; display: inline-flex !important; align-items: center !important; height: 22px !important; width: auto !important; max-width: max-content !important; line-height: 22px !important; pointer-events: none !important;">
                <div style="position: absolute; bottom: -4px; left: 0; width: 0; height: 0; border-width: 4px 4px 0 0; border-style: solid; border-color: #123d87 transparent transparent transparent;"></div>
                <svg viewBox="0 0 24 24" width="12" height="12" fill="#fff" style="margin-right: 6px; display: inline-block; vertical-align: -1px;"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                <span class="pb-ribbon-text" style="color: #ffffff !important; font-size: 11px !important; font-weight: 700 !important; letter-spacing: 0.2px; white-space: nowrap !important;">Best rated 5-star hotels</span>
              </div>
            @endif
            <div data-element-name="property-card-gallery" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-overflow-hidden abb64-p-0 abb64-rounded-tl-8 abb64-rounded-tr-0 abb64-rounded-br-0 abb64-rounded-bl-8 abb64-h-full" style="position: relative; width: 100%; height: 220px; min-height: 220px; max-height: 220px;">
              <div dir="ltr" class="abb64-relative abb64-isolate abb64-h-full" role="region" aria-roledescription="carousel" style="width: 100%; height: 220px; min-height: 220px; max-height: 220px;">
                <ul tabindex="0" aria-live="polite" aria-atomic="false" class="abb64-flex abb64-snap-x abb64-snap-mandatory abb64-overflow-x-scroll abb64-overflow-y-hidden abb64-no-scrollbar abb64-h-full abb64-gap-0 abb64-list-none abb64-pl-0 abb64-m-0 abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-focusonly" id="gallery_track_{{ $id }}" style="width: 100%; height: 220px; min-height: 220px; max-height: 220px;">
                  @foreach($gallery as $gIdx => $gImg)
                    <li class="abb64-min-w-0 abb64-shrink-0 abb64-grow-0 abb64-snap-always abb64-snap-center prop-slide-{{ $id }}" aria-roledescription="slide" style="flex-basis: 100%; height: 220px; min-height: 220px; max-height: 220px; {{ $gIdx > 0 ? 'display: none;' : '' }}" data-slide="{{ $gIdx }}">
                      <img data-property-id="{{ $id }}" data-element-index="{{ $gIdx }}" loading="lazy" alt="{{ $displayName }}" src="{{ $gImg }}" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1 fnzbqc" sizes="269px" style="width: 100%; height: 220px; min-height: 220px; max-height: 220px; object-fit: cover;">
                    </li>
                  @endforeach
                </ul>

                {{-- Left Carousel Arrow (disabled by default on first slide) with Pb CDN Mask SVG --}}
                <div class="pb-carousel-arrow-wrap pb-arrow-prev is-disabled" id="prev_arrow_{{ $id }}">
                  <button aria-label="Previous property image" onclick="event.stopPropagation(); event.preventDefault(); changePbSlide({{ $id }}, -1);" type="button" class="pb-carousel-nav-btn">
                    <span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline" style="display: inline-flex; align-items: center; justify-content: center;">
                      <svg viewBox="0 0 1 1" role="presentation" style="width: 16px; height: 16px; fill: #252c38; mask: url(&quot;/assets/ds/icons/b87316f3.svg&quot;) left top / contain no-repeat; -webkit-mask: url(&quot;/assets/ds/icons/b87316f3.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%" fill="#252c38"></rect></svg>
                    </span>
                  </button>
                </div>

                {{-- Right Carousel Arrow with Pb CDN Mask SVG --}}
                <div class="pb-carousel-arrow-wrap pb-arrow-next {{ $totalImgs <= 1 ? 'is-disabled' : '' }}" id="next_arrow_{{ $id }}">
                  <button aria-label="Next property image" onclick="event.stopPropagation(); event.preventDefault(); changePbSlide({{ $id }}, 1);" type="button" class="pb-carousel-nav-btn">
                    <span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline" style="display: inline-flex; align-items: center; justify-content: center;">
                      <svg viewBox="0 0 1 1" role="presentation" style="width: 16px; height: 16px; fill: #252c38; mask: url(&quot;/assets/ds/icons/01ed12e8.svg&quot;) left top / contain no-repeat; -webkit-mask: url(&quot;/assets/ds/icons/01ed12e8.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%" fill="#252c38"></rect></svg>
                    </span>
                  </button>
                </div>

                {{-- Exact Pb Bottom Photo Counter Pill --}}
                <div class="pb-slide-counter-pill" id="slide_pill_{{ $id }}">
                  <span id="slide_counter_{{ $id }}">1/{{ $totalImgs }}</span>
                </div>
              </div>

              {{-- Exact Pb Circular Love / Wishlist Button with Pb CDN Mask SVG --}}
              <div class="pb-heart-wrap">
                <button data-testid="save-to-trip-entry-button" aria-label="Save to trip" onclick="event.stopPropagation(); event.preventDefault(); togglePbWishlist({{ $id }}, this);" type="button" class="pb-heart-btn {{ $isSaved ? 'is-saved' : '' }}">
                  <span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline" style="display: inline-flex; align-items: center; justify-content: center;">
                    <svg viewBox="0 0 1 1" role="presentation" style="width: 20px; height: 20px; fill: {{ $isSaved ? '#e12d46' : '#252c38' }}; mask: url(&quot;/assets/ds/icons/72463b93.svg&quot;) left top / contain no-repeat; -webkit-mask: url(&quot;/assets/ds/icons/72463b93.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%" fill="{{ $isSaved ? '#e12d46' : '#252c38' }}"></rect></svg>
                  </span>
                </button>
              </div>
            </div>
          </div>

          {{-- 2. EXACT MIDDLE INFO SECTION --}}
          <div class="Itemstyled__Item-sc-12uga7p-0 eKqvXe PropertyCard__Section PropertyCard__Section--propertyInfo" style="flex: 0 0 41.6667%; width: 41.6667%; min-height: 220px; box-sizing: border-box;">
            <div data-element-name="property-card-info" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-h-full abb64-flex abb64-flex-col abb64-justify-between abb64-px-12 abb64-pb-8 abb64-pt-0" style="min-height: 220px; height: 100%; box-sizing: border-box;">
              <div data-element-name="property-info-private-host" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mb-4"></div>
              <header data-element-name="property-info-header" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mb-4 abb64-pt-4">
                <div class="abb64-box sc-fBWQRz hOlxRE abb64-fill-inherit abb64-text-inherit">
                  <div class="TextLink__TextLinkStyled-sc-upxc4y-1 jwdswZ pb-hotel-title-link abb64-interactive-style abb64-interactive-generic" data-element-name="ssr-property-card-title">
                    <h2 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dTvOjQ TextLink__TextStyled-sc-upxc4y-0 hXIeCX" label="{{ $displayName }}" style="font-size: 18px !important; font-weight: 700 !important; margin: 0; line-height: 1.3;">{{ $displayName }}</h2>
                  </div>
                </div>
                <div class="abb64-mt-4">
                  <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-inline">
                    <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-inline">
                      <div data-element-name="ssr-property-card-star-rating" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-inline-block abb64-mr-4">
                        <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex">
                          <span class="ScreenReaderOnly" style="display: none !important;">{{ $stars }} stars out of 5</span>
                          @for($s = 0; $s < $stars; $s++)
                            <span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline" style="display: inline-flex; align-items: center; margin-right: 1px;">
                              <svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-product-rating-hotels" style="width: 12px; height: 12px; fill: #d9670f; mask: url(&quot;/assets/ds/icons/d473e92d.svg&quot;) left top / contain no-repeat; -webkit-mask: url(&quot;/assets/ds/icons/d473e92d.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%" fill="#d9670f"></rect></svg>
                            </span>
                          @endfor
                          @if($starTypeLabel !== '')
                            <span style="color: #2a2a2e; font-size: 12px; margin-left: 5px;">{{ $starTypeLabel }}</span>
                          @endif
                        </div>
                      </div>
                      @if($isPreferred)
                        <x-preferred-badge size="sm" />
                      @endif
                    </div>
                  </div>
                </div>

                {{-- Location Address with Exact Pb CDN Mask Pin Icon --}}
                <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mt-4">
                  <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-inline">
                    <button data-element-name="ssr-property-card-address" type="button" class="TextLink__TextLinkStyled-sc-upxc4y-1 jwdswZ pb-address-btn" style="border: 0 !important; background: transparent !important; padding: 0 !important; outline: none !important; box-shadow: none !important; text-align: left; display: inline-flex; align-items: center;" onclick="event.stopPropagation(); event.preventDefault(); openHotelOnMap({{ $id }}, '{{ addslashes($displayName) }}');">
                      <span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline" style="display: inline-flex; align-items: center; margin-right: 6px;">
                        <svg viewBox="0 0 1 1" role="presentation" style="width: 14px; height: 14px; fill: #2067e1; mask: url(&quot;/assets/ds/icons/75768cdf.svg&quot;) left top / contain no-repeat; -webkit-mask: url(&quot;/assets/ds/icons/75768cdf.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%" fill="#2067e1"></rect></svg>
                      </span>
                      <span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN gJjGjY TextLink__TextStyled-sc-upxc4y-0 jgXvXU" label="{{ $locationLabel }} - View on map"><span style="color: #2067e1; font-size: 12px; font-weight: 600;">{{ $locationLabel }} - View on map</span></span>
                    </button>
                  </div>
                </div>
                @if($featureSnippet !== '')
                  <div style="margin-top: 3px; display: flex; align-items: flex-start; gap: 6px; color: #2a2a2e; font-size: 12px; line-height: 16px;">
                    <i class="fa-solid fa-wand-magic-sparkles" style="font-size: 12px; color: #6b4ce6; margin-top: 2px;" aria-hidden="true"></i>
                    <span>{{ $featureSnippet }}</span>
                  </div>
                @endif
              </header>

              <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-overflow-hidden abb64-mb-4" style="max-height: 60px;">
                <aside data-element-name="ssr-property-card-badge" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row abb64-flex-wrap abb64-mr-4" style="gap: 4px; display: flex; align-items: center; flex-wrap: wrap;">
                  @if(false)
                    <div class="abb64-box abb64-bg-feedback-negative abb64-fill-inherit abb64-text-generic-base-inverted abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4 abb64-rounded-2" style="height: 22px; background-color: #e12d2d; padding: 2px 8px; border-radius: 2px; display: inline-flex; align-items: center;">
                      <span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN hCiawa" style="color: #fff; font-size: 11px; font-weight: 700;">Sold out on your dates</span>
                    </div>
                  @endif

                  @if($hasStillAvailable)
                    <div class="abb64-box abb64-bg-feedback-negative abb64-fill-inherit abb64-text-generic-base-inverted abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4 abb64-rounded-2" style="height: 20px; background-color: #c8312b; padding: 0 6px; border-radius: 2px; display: inline-flex; align-items: center;">
                      <span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN hCiawa" style="color: #fff; font-size: 12px; font-weight: 500;">{{ $stillAvailableText }}</span>
                    </div>
                  @endif

                  @if($bookingUrgencyText)
                    <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4 abb64-rounded-2" style="height: 20px; padding: 0 2px; display: inline-flex; align-items: center;">
                      <span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN hryDkd" style="color: #c8312b; font-size: 12px; font-weight: 400;">{{ $bookingUrgencyText }}</span>
                    </div>
                  @endif

                  @if($ribbonBadge !== '')
                    <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4 abb64-rounded-2" style="height: 20px; background: #fff; border: 1px solid #a7adb5; padding: 0 6px; border-radius: 2px; display: inline-flex; align-items: center;">
                      <span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN bvUylf" style="color: #4a4f57; font-size: 12px; font-weight: 400;">{{ $ribbonBadge }}</span>
                    </div>
                  @endif

                  @if($hasBoosted)
                    <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4 abb64-rounded-2" style="height: 20px; background: #fff; border: 1px solid #a7adb5; padding: 0 6px; border-radius: 2px; display: inline-flex; align-items: center;">
                      <span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN bvUylf" style="color: #4a4f57; font-size: 12px; font-weight: 400;">Boosted</span>
                    </div>
                  @endif

                  @if($hasSeaView)
                    <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4 abb64-rounded-2" style="height: 20px; background-color: #e3edfc; border: 0; padding: 0 6px; border-radius: 2px; display: inline-flex; align-items: center; gap: 5px;">
                      <span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline">
                        <i class="fa-solid fa-umbrella-beach" style="font-size: 11px; color: #1f5fbf;"></i>
                      </span>
                      <span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN" style="color: #1f5fbf; font-size: 12px; font-weight: 400;">Sea View</span>
                    </div>
                  @endif

                  @if($hasCreditCardNote)
                    <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4 abb64-rounded-2" style="height: 22px; display: inline-flex; align-items: center; gap: 6px;">
                      <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="#2067e1" stroke-width="2" style="flex-shrink: 0; margin-right: 2px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                      <span style="color: #2067e1; font-size: 11px; font-weight: 500;">Book without a credit card</span>
                    </div>
                  @endif
                </aside>
              </div>

              @if($isBestPrice)
                <div style="margin-bottom: 6px; display: flex; align-items: center; gap: 7px; color: #1e7b34; font-size: 12px;">
                  <i class="fa-solid fa-trophy" style="font-size: 11px; color: #1e7b34;" aria-hidden="true"></i>
                  <span>Best price for {{ $stars }}-star properties</span>
                </div>
              @endif

              @if($dealBadge !== '')
                @php $dealVip = preg_match('/^vip\s+(.+)$/i', $dealBadge, $dm) ? $dm[1] : null; @endphp
                <div style="margin-bottom: 6px; display: inline-flex; align-items: stretch; height: 20px; font-size: 11px; font-weight: 600; border-radius: 3px; overflow: hidden; align-self: flex-start;">
                  @if($dealVip)
                    <span style="background: #2a2a2e; color: #fff; padding: 0 6px; display: inline-flex; align-items: center; gap: 3px;"><i class="fa-solid fa-star" style="font-size: 9px;" aria-hidden="true"></i>VIP</span>
                    <span style="background: #e8a27c; color: #2a2a2e; padding: 0 7px; display: inline-flex; align-items: center;">{{ $dealVip }}</span>
                  @else
                    <span style="background: #e8a27c; color: #2a2a2e; padding: 0 7px; display: inline-flex; align-items: center;">{{ $dealBadge }}</span>
                  @endif
                </div>
              @endif

              {{-- Pb USP Feature Highlight Bullet --}}
              <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mt-auto abb64-mb-2" style="border-top: 1px solid #dddfe2; padding-top: 8px;{{ $highlightUsp === '' ? ' visibility: hidden;' : '' }}">
                <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-items-center abb64-gap-1" style="display: flex; align-items: center; gap: 14px;">
                  <span style="color: #2a2a2e; font-size: 12px; flex-shrink: 0;">Highlights</span>
                  <span style="color: #737373; font-size: 11.5px; line-height: 1.4; display: inline-flex; align-items: center; gap: 6px;">
                    <span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline" style="display: inline-flex; align-items: center; margin-right: 6px;"><svg viewBox="0 0 1 1" role="presentation" style="width: 12px; height: 12px; fill: #535b6a; mask: url(&quot;/assets/ds/icons/68235b99.svg&quot;) left top / contain no-repeat; -webkit-mask: url(&quot;/assets/ds/icons/68235b99.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%" fill="#535b6a"></rect></svg></span>
                    <span>{{ $highlightUsp }}</span>
                  </span>
                </div>
              </div>

            </div>
          </div>

          {{-- 3. EXACT RIGHT PRICING SECTION --}}
          <div class="Itemstyled__Item-sc-12uga7p-0 fTvBdC PropertyCard__Section PropertyCard__Section--pricingInfo" style="flex: 0 0 25%; width: 25%; min-height: 220px; box-sizing: border-box; border-left: 1px solid #f0f2f5;">
            <div class="abb64-h-full abb64-justify-between abb64-items-end abb64-p-8 abb64-flex abb64-flex-col" data-element-name="property-card-pricing-info" style="min-height: 220px; height: 100%; box-sizing: border-box; padding: 12px 14px 10px 14px;">
              
              {{-- Review Score Box with Pb Typo --}}
              <div class="Box-sc-kv6pi1-0 krcUda PropertyCard__PricingHeadliner" style="text-align: right; width: 100%;">
                @if($isNewListing && ! $hasReviews && ! ($hasExternal && $showReview))
                  <span style="display: inline-block; background: #e6f4ea; color: #1e7b34; font-size: 11.5px; padding: 2px 8px; border-radius: 3px; margin-bottom: 4px;">New to Prime Booking</span>
                @endif
                @if($showReview && $hasExternal)
                  <div class="abb64-items-end abb64-flex abb64-flex-col" data-element-name="property-card-external-review" style="display: flex; flex-direction: column; align-items: flex-end;" aria-label="Rated {{ number_format($extScore, 1) }} on {{ $extSource }} from {{ number_format($extCount) }} reviews">
                    <div style="display: flex; align-items: baseline; justify-content: flex-end; gap: 5px;">
                      <span style="background: #2067e1; color: #fff; font-weight: 700; font-size: 13px; line-height: 1; padding: 3px 5px; border-radius: 4px;">{{ number_format($extScore, 1) }}</span>
                      <span style="color: #2067e1; font-weight: 700; font-size: 15px; line-height: 1.2;">{{ $extLabel }}</span>
                    </div>
                    <span style="color: #687176; font-size: 11px; margin-top: 2px;">{{ number_format($extCount) }} reviews on {{ $extSource }}</span>
                  </div>
                @elseif($showReview && ($hasReviews || ! $isNewListing))
                <div class="ReviewWithDemographic" data-element-name="ReviewWithDemographic" role="button" tabindex="0">
                  {{-- No reviews: "—" on the score line and "No reviews yet" on the small line, so the block stays narrow and
                       never pushes the price under it on 320px phones (same two lines, same height). --}}
                  <div class="abb64-items-end abb64-flex abb64-flex-col" role="group" aria-label="{{ $hasReviews ? 'Average rating ' . $ratingLabel . ' ' . $score . ' out of 10 with ' . $reviewsCount . ' reviews' : 'No reviews yet' }}" data-element-name="property-card-review" style="text-align: right; display: flex; flex-direction: column; align-items: flex-end;">
                    <div style="display: flex; align-items: baseline; justify-content: flex-end; gap: 5px;">
                      @if($hasReviews)
                      <span style="background: #2067e1; color: #fff; font-weight: 700; font-size: 13px; line-height: 1; padding: 3px 5px; border-radius: 4px;">{{ $score }}</span>
                      @else
                      <span style="color: #2067e1; font-weight: 700; font-size: 15px; line-height: 1.2;">—</span>
                      @endif
                      @if($hasReviews)
                      <span style="color: #2067e1; font-weight: 700; font-size: 15px; line-height: 1.2;">{{ $ratingLabel }}</span>
                      @endif
                    </div>
                    <span style="color: #687176; font-size: 11px; margin-top: 2px;">{{ $hasReviews ? $reviewsCount . ' ' . \Illuminate\Support\Str::plural('review', $revCountInt) : 'No reviews yet' }}</span>
                    @if($hasLocScore)
                      <span style="color: #687176; font-size: 11px; margin-top: 1px;">{{ $locScore }} Location score</span>
                    @endif
                  </div>
                </div>
                @elseif($hasLocScore)
                  <span style="color: #2a2a2e; font-size: 13px; font-weight: 700;">{{ $locScore }} Location score</span>
                @endif
              </div>

              {{-- Pricing Section --}}
              @if($isSoldOutCard)
              <div data-element-name="property-card-sold-out" style="width: 100%; background: #e5ebf7; color: #4a4f57; font-size: 14px; font-weight: 700; text-align: right; padding: 10px 12px; border-radius: 4px; line-height: 1.35;">Sold out on your dates!</div>
              @else
              <div data-element-name="property-card-price" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-max-w-full" style="text-align: right; width: 100%;">
                <aside class="List PropertyCard__PricingBadges" data-element-name="PropertyCard__PricingBadges">
                  <ul class="List__List List__List--Vertical" style="display: flex; flex-direction: column; align-items: flex-end; gap: 3px; margin-bottom: 4px; list-style: none; padding: 0; margin-top: 0;">
                    @if($hasCoupon)
                      <li>
                        <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-max-w-full">
                          <div data-element-name="consolidated-applied-discount-badge" class="abb64-box abb64-bg-feedback-positive-subtle abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4 abb64-rounded-2" style="height: 22px; background: #e8f5e9; padding: 0 8px; border-radius: 2px; display: inline-flex; align-items: center; white-space: nowrap;">
                            <span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4" style="margin-right: 6px;">
                              <svg viewBox="0 0 1 1" role="presentation" style="width: 14px; height: 14px; fill: #2e7d32; mask: url(&quot;/assets/ds/icons/e409eac2.svg&quot;) left top / contain no-repeat; -webkit-mask: url(&quot;/assets/ds/icons/e409eac2.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%" fill="#2e7d32"></rect></svg>
                            </span>
                            <span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kTnccA" style="color: #2e7d32; font-size: 11px; font-weight: 600; white-space: nowrap;">{{ $currencyCode }} {{ $couponVal }} applied</span>
                          </div>
                        </div>
                      </li>
                    @endif
                    @if($hasValuePick)
                      <li>
                        <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-max-w-full">
                          <div class="abb64-box abb64-bg-product-price-subtle abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-items-start abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4 abb64-rounded-2" style="height: 22px; background: #fdf2f2; padding: 0 8px; border-radius: 2px; display: inline-flex; align-items: center; white-space: nowrap;">
                            <span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4" style="margin-right: 6px;">
                              <svg viewBox="0 0 1 1" role="presentation" style="width: 14px; height: 14px; fill: #d32f2f; mask: url(&quot;/assets/ds/icons/273a5e4f.svg&quot;) left top / contain no-repeat; -webkit-mask: url(&quot;/assets/ds/icons/273a5e4f.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%" fill="#d32f2f"></rect></svg>
                            </span>
                            <span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN bvUylf" style="color: #d32f2f; font-size: 11px; font-weight: 600; white-space: nowrap;">Value Pick</span>
                          </div>
                        </div>
                      </li>
                    @endif
                  </ul>
                </aside>

                <div class="PropertyCard__PricingTopMessages" style="margin-bottom: 2px; text-align: right;">
                  <span class="Spanstyled__SpanStyled-sc-16tp9kb-0 hbNSOv kite-js-Span" data-selenium="per-night-begins-with" style="color: #2a2a2e; font-size: 10px; white-space: nowrap;">Per night before taxes and fees</span>
                </div>
                <aside class="List PropertyCard__Prices">
                  <ul class="List__List List__List--Vertical" style="margin: 0; padding: 0; list-style: none;">
                    @if($origPrice && $discount)
                      <li style="margin-bottom: 2px;">
                        <div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-items-center abb64-flex abb64-gap-4" style="justify-content: flex-end; align-items: baseline; gap: 6px; display: flex; width: 100%;">
                          <div data-element-name="fpc-cor-price" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents">
                            <div class="Box-sc-kv6pi1-0 gbOjPM PropertyCardPrice PropertyCardPrice--CrossOut" style="text-decoration: line-through; text-decoration-color: #e12d2d; text-decoration-thickness: 2px; color: #737373; font-size: 16px;">
                              <span>{{ $origPrice }}</span>
                            </div>
                          </div>
                          <div class="abb64-box abb64-fill-inherit abb64-text-inherit">
                            <p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN hryDkd" style="color: #e12d2d; font-size: 15px; font-weight: 400; margin: 0;">-{{ $discount }}%</p>
                          </div>
                        </div>
                      </li>
                    @endif
                    <li>
                      <div data-element-name="fpc-room-price" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents">
                        <div data-element-name="final-price" class="Box-sc-kv6pi1-0 gbOjPM PropertyCardPrice PropertyCardPrice--Display" style="direction: ltr; display: flex; align-items: baseline; justify-content: flex-end;">
                          @if($origPrice && $discount)
                          <span data-selenium="hotel-currency" class="PropertyCardPrice__Currency" style="color: #e12d2d !important; font-size: 13px; font-weight: 700; margin-right: 4px;">{{ $currencyCode }}</span>
                          @else
                          <span data-selenium="hotel-currency" class="PropertyCardPrice__Currency" style="color: #737373 !important; font-size: 20px; font-weight: 400; margin-right: 4px;">{{ $currencyCode }}</span>
                          @endif
                          <span data-selenium="display-price" class="PropertyCardPrice__Value" style="color: #e12d2d !important; font-size: 24px; font-weight: 700; line-height: 1;">{{ $price }}</span>
                        </div>
                      </div>
                    </li>
                  </ul>
                </aside>
                @if($hasFreeCancel)
                  <div style="margin-top: 3px; text-align: right; color: #32a923; font-size: 12px; font-weight: 600; white-space: nowrap;">+ FREE CANCELLATION</div>
                @endif

                </div>
              @endif
            </div>
          </div>

        </div>
      </div>
    </a>
  </div>
</li>
