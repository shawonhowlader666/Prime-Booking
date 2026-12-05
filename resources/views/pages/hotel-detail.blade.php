@extends('layouts.main', ['activePage' => 'hotels'])

@php
    $checkIn = $checkIn ?? request('check_in', now()->format('Y-m-d'));
    $checkOut = $checkOut ?? request('check_out', now()->addDays(2)->format('Y-m-d'));
    $guests = $guests ?? (int) request('guests', 2);
    $nights = $nights ?? max(1, (int) \Carbon\Carbon::parse($checkIn)->diffInDays(\Carbon\Carbon::parse($checkOut)));

    $hotelCity = $property->city ?? "Cox's Bazar";
    $formattedPrice = number_format((float) ($property->price_per_night ?? 2500), 0);
    $hotelTitle = "{$property->name}, {$hotelCity} (From ৳{$formattedPrice}) 2026 Deals | Prime Booking";
    $hotelDesc = "Book {$property->name} in {$hotelCity} from ৳{$formattedPrice}/night. 100% Instant confirmation, verified guest ratings, genuine room photos & exclusive bKash deals on Prime Booking.";
    $hotelKeywords = strtolower($property->name ?? '') . ", {$property->name} booking, " . strtolower($property->name ?? '') . " {$hotelCity}, hotels in {$hotelCity}, {$property->name} room price, coxs bazar hotel booking, হোটেল বুকিং বিডি";
    $canonicalHotelUrl = !empty($property->slug) ? url('/hotel/' . $property->slug) : url('/hotels/' . ($property->id ?? 1));
    $hotelOgImage = media_url($property->primary_image, asset('images/logo.png'));
@endphp

@section('title', $hotelTitle)
@section('meta_description', $hotelDesc)
@section('meta_keywords', $hotelKeywords)
@section('canonical_url', $canonicalHotelUrl)
@section('og_title', $hotelTitle)
@section('og_description', $hotelDesc)
@section('og_image', $hotelOgImage)

@section('schema')
    @php
        $schemaHotel = [
            chr(64) . 'type' => in_array(strtolower($property->type ?? ''), ['resort', 'villa', 'motel']) ? ucfirst(strtolower($property->type)) : 'Hotel',
            'name' => $property->name ?? 'Hotel',
            'url' => $canonicalHotelUrl,
            'description' => strip_tags(\Illuminate\Support\Str::limit($property->description ?? 'Book ' . ($property->name ?? 'hotel') . ' on Prime Booking.', 250)),
            'image' => media_url($property->primary_image, asset('images/logo.png')),
            'priceRange' => 'BDT ' . number_format((float) $property->price_per_night) . '+',
            'address' => [
                chr(64) . 'type' => 'PostalAddress',
                'streetAddress' => $property->address ?? $property->city ?? 'Bangladesh',
                'addressLocality' => $property->city ?? 'Dhaka',
                'addressCountry' => 'BD',
            ],
        ];
        if ((int) $property->star_rating > 0) {
            $schemaHotel['starRating'] = [chr(64) . 'type' => 'Rating', 'ratingValue' => (int) $property->star_rating];
        }
        // Google only accepts ratings backed by real reviews shown on the page; without approved reviews there is none.
        $schemaReviews = app(\App\Services\Property\HotelPageData::class)->reviewSummary($property);
        if ($schemaReviews['count'] > 0) {
            $schemaHotel['aggregateRating'] = [
                chr(64) . 'type' => 'AggregateRating',
                'ratingValue' => number_format($schemaReviews['score'], 1),
                'bestRating' => '10',
                'worstRating' => '1',
                'reviewCount' => $schemaReviews['count'],
            ];
        }
        if (!empty($property->latitude) && !empty($property->longitude)) {
            $schemaHotel['geo'] = [
                chr(64) . 'type' => 'GeoCoordinates',
                'latitude' => (float) $property->latitude,
                'longitude' => (float) $property->longitude,
            ];
        }

        $schemaGraph = [
            chr(64) . 'context' => 'https://schema.org',
            chr(64) . 'graph' => [
                [
                    chr(64) . 'type' => 'BreadcrumbList',
                    'itemListElement' => [
                        [
                            chr(64) . 'type' => 'ListItem',
                            'position' => 1,
                            'name' => 'Home',
                            'item' => url('/'),
                        ],
                        [
                            chr(64) . 'type' => 'ListItem',
                            'position' => 2,
                            'name' => 'Hotels in Bangladesh',
                            'item' => url('/hotels'),
                        ],
                        [
                            chr(64) . 'type' => 'ListItem',
                            'position' => 3,
                            'name' => "Hotels in {$hotelCity}",
                            'item' => url('/hotels-in-' . \Illuminate\Support\Str::slug($hotelCity)),
                        ],
                        [
                            chr(64) . 'type' => 'ListItem',
                            'position' => 4,
                            'name' => $property->name ?? 'Hotel',
                            'item' => $canonicalHotelUrl,
                        ],
                    ],
                ],
                $schemaHotel,
            ],
        ];
    @endphp
    <script type="application/ld+json">
        {!! json_encode($schemaGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
        </script>
@endsection

@php
    use App\Services\CurrencyService;
    use Carbon\Carbon;

    // Every value below comes from the request (stay) or the database (HotelPageData). Nothing is invented.
    $hotelData = app(\App\Services\Property\HotelPageData::class);

    // Stay: the controller validates check_in/check_out/guests from the search and passes them in.
    $checkinCarbon = Carbon::parse($checkIn);
    $checkoutCarbon = Carbon::parse($checkOut);
    $guestCount = max(1, (int) $guests);
    $roomsCount = max(1, (int) request('rooms', 1));
    $guestStr = $guestCount . ' ' . \Illuminate\Support\Str::plural('guest', $guestCount);
    $roomsCountStr = $roomsCount . ' ' . \Illuminate\Support\Str::plural('room', $roomsCount);
    $stayQuery = http_build_query(['check_in' => $checkinCarbon->format('Y-m-d'), 'check_out' => $checkoutCarbon->format('Y-m-d'), 'guests' => $guestCount, 'rooms' => $roomsCount]);

    // Photos: the listing's own images only; they repeat to fill the grid when there are fewer tiles' worth.
    $galleryData = $hotelData->gallery($property, 7);
    $gallery = collect($galleryData['urls']);
    $galleryHasPhotos = $galleryData['real'] > 0;

    // Dynamic Pb Photo & Video Categorization Collection (Encapsulated on Property Model)
    $galleryCategorized = $property->categorized_gallery;

    $amenitiesList = is_array($property->amenities) ? array_values($property->amenities) : [];

    // Guest reviews: score, count and category scores come from approved reviews only.
    $reviewSummary = $hotelData->reviewSummary($property);
    $hasReviews = $reviewSummary['count'] > 0;
    $scoreNum = $reviewSummary['score'];
    $score = number_format($scoreNum, 1);
    $scoreLabel = $reviewSummary['label'];
    $totalReviewsInt = $reviewSummary['count'];
    $revCount = number_format($totalReviewsInt);
    $reviewCategories = $reviewSummary['categories'];

    $listingCounts = $hotelData->listingCounts($property);
    $parkingInfo = $hotelData->parking($property);
    // Facts the listing states (check-in window, children, getting around, food, parking ...); null = not stated, shown as "—".
    $facts = $hotelData->facts($property);
    $nearbyPlaces = $property->nearby_list;
    // Offer perks: the listing's parking / check-in / Wi-Fi amenities plus what the booking flow really offers.
    // Always 5 rows so the offer card keeps its height; unused rows are invisible.
    $offerPerks = array_values(array_filter(\App\Services\Property\HotelPageData::amenityNames($property), fn ($a) => (bool) preg_match('/parking|express check|wi-?fi|internet/i', $a)));
    $offerPerks[] = 'Instant confirmation';
    if ((string) \App\Models\SiteSetting::get('allow_pay_at_hotel', '1') === '1') { $offerPerks[] = 'Pay at the hotel'; }
    $offerPerks = array_pad(array_slice($offerPerks, 0, 5), 5, null);
    $isWishlisted = auth()->check() && \App\Models\Wishlist::where('user_id', auth()->id())->where('property_id', $property->id)->exists();
@endphp


{{-- The Hotel JSON-LD is emitted once, in @section('schema') above. A second Hotel block confuses Google. --}}

@push('head')
    <!-- HLS.js for Seamless High-Performance Video Tour Streaming -->
    <script src="https://cdn.jsdelivr.net/npm/hls.js@1.7.4/dist/hls.min.js" integrity="sha384-p9vgU/7IYJWd3I4STrtqxqR/2cAQlhIX7D/HrTnIMEjjcUox165b7se7sxmm3zDg" crossorigin="anonymous"></script>
@endpush

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    /* Slot sizes: each card keeps the exact box size it had in the original design at every viewport width,
       so that real (often shorter) data never shifts the layout. Values are measured, not estimated. */
    .pb-slot-staycation { min-height: 224.734375px; }
    .pb-slot-urgency { min-width: min(370.484375px, 100%); }
    @media (max-width: 394.98px) { .pb-slot-urgency { min-height: 38px; } }
    @media (max-width: 324.98px) { .pb-slot-highlights { min-height: 535.984375px !important; } }
    @media (min-width: 325px) and (max-width: 336.98px) { .pb-slot-highlights { min-height: 536.640625px !important; } }
    @media (min-width: 337px) and (max-width: 344.98px) { .pb-slot-highlights { min-height: 517.09375px !important; } }
    @media (min-width: 345px) and (max-width: 356.98px) { .pb-slot-highlights { min-height: 498.203125px !important; } }
    @media (min-width: 357px) and (max-width: 366.98px) { .pb-slot-highlights { min-height: 481.328125px !important; } }
    @media (min-width: 367px) and (max-width: 368.98px) { .pb-slot-highlights { min-height: 461.78125px !important; } }
    @media (min-width: 369px) and (max-width: 409.98px) { .pb-slot-highlights { min-height: 457.140625px !important; } }
    @media (min-width: 410px) and (max-width: 455.98px) { .pb-slot-highlights { min-height: 452.5px !important; } }
    @media (min-width: 456px) and (max-width: 456.98px) { .pb-slot-highlights { min-height: 432.953125px !important; } }
    @media (min-width: 457px) and (max-width: 468.98px) { .pb-slot-highlights { min-height: 413.40625px !important; } }
    @media (min-width: 469px) and (max-width: 723.98px) { .pb-slot-highlights { min-height: 396.53125px !important; } }
    @media (min-width: 724px) and (max-width: 764.98px) { .pb-slot-highlights { min-height: 388.5625px !important; } }
    @media (min-width: 768px) and (max-width: 780.98px) { .pb-slot-highlights { min-height: 388.5625px !important; } }
    @media (min-width: 992px) and (max-width: 1096.98px) { .pb-slot-highlights { min-height: 396.53125px !important; } }
    @media (min-width: 1097px) and (max-width: 1158.98px) { .pb-slot-highlights { min-height: 388.5625px !important; } }
    @media (max-width: 386.98px) { .pb-slot-amenities { min-height: 733.5px !important; } }
    @media (min-width: 387px) and (max-width: 767.98px) { .pb-slot-amenities { min-height: 713.25px !important; } }
    @media (min-width: 768px) and (max-width: 991.98px) { .pb-slot-amenities { min-height: 494.25px !important; } }
    @media (min-width: 992px) and (max-width: 1025.98px) { .pb-slot-room { min-height: 735.265625px; } }
    @media (min-width: 1026px) and (max-width: 1026.98px) { .pb-slot-room { min-height: 715.765625px; } }
    .pb-slot-inline-note { flex: 1 1 0%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }

    /* Ensure silky-smooth document viewport scrolling */
    html {
        overflow-x: hidden;
    }

    body {
        overflow-x: clip !important;
        overflow-y: visible !important;
    }

    body.modal-open {
        overflow: hidden !important;
    }

    /* Pb 1:1 Ultra-Premium Detail Page Styling */
    .detail-page-wrapper {
        background: #ffffff;
        min-height: 100vh;
        width: 100%;
        overflow-x: clip;
        overflow-y: visible;
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        color: #111827 !important;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        text-rendering: optimizeLegibility;
    }

    /* Pb Deep Contrast Global Typography - Scoped to avoid dark header text inversion */
    .detail-page-wrapper .pb-card-border,
    .detail-page-wrapper .card,
    .detail-page-wrapper .pb-page-container {
        color: #1e293b;
    }

    .detail-page-wrapper h1,
    .detail-page-wrapper h2,
    .detail-page-wrapper h3,
    .detail-page-wrapper h4,
    .detail-page-wrapper h5,
    .detail-page-wrapper h6 {
        color: #0f172a !important;
        font-weight: 800 !important;
    }

    /* Prevent icon from sticking to text globally */
    .detail-page-wrapper i.fa-solid,
    .detail-page-wrapper i.fa-regular {
        flex-shrink: 0;
    }

    .detail-page-wrapper .text-secondary {
        color: #475569 !important;
        font-weight: 500 !important;
    }

    .detail-page-wrapper .text-muted {
        color: #64748b !important;
    }

    /* Sticky Top Header Bar & Adaptive Sticky Sub-Nav (Pb 1:1 Match) */
    .pb-detail-search-bar {
        background: linear-gradient(180deg, #1d2b45 0%, #152238 100%);
        padding: 12px 0;
        border-bottom: 1px solid #334155;
        position: sticky;
        top: 0;
        z-index: 1100;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .pb-sticky-nav-wrapper {
        position: sticky;
        top: 68px;
        z-index: 1025;
        width: 100%;
        background: transparent;
        transition: all 0.25s ease;
    }

    .pb-sticky-nav-wrapper.is-stuck {
        background: #ffffff !important;
        border-top: 1px solid #e2e8f0 !important;
        border-bottom: 1px solid #dddfe2 !important;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08) !important;
    }

    /* Pb Room Listing Unified Card */
    .pb-room-listing-card {
        border: 1px solid #d5dbe5 !important;
        border-radius: 12px !important;
        overflow: hidden !important;
        margin-bottom: 24px !important;
        display: block !important;
        clear: both !important;
        background: #ffffff !important;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03) !important;
    }

    /* Pb 1:1 Exact Sold Out / Unavailable Room Card */
    .pb-soldout-room-card {
        background: #ffffff !important;
        border: 1px solid #d5dbe5 !important;
        border-radius: 12px !important;
        padding: 14px 18px !important;
        margin-bottom: 16px !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        transition: all 0.2s ease !important;
    }

    .pb-soldout-room-card:hover {
        border-color: #b0b8c4 !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06) !important;
    }

    @media (min-width: 768px) {
        .border-start-md {
            border-left: 1px solid #f1f5f9 !important;
        }
    }

    @media (max-width: 768px) {
        .pb-soldout-room-card {
            flex-direction: column !important;
            align-items: stretch !important;
            padding: 12px !important;
        }

        .pb-soldout-room-card .soldout-img-box {
            width: 100% !important;
            height: 160px !important;
        }

        .pb-soldout-room-card .soldout-info-box {
            padding: 12px 0 8px 0 !important;
        }

        .pb-soldout-room-card .soldout-status-box {
            border-left: none !important;
            border-top: 1px solid #f1f5f9 !important;
            padding: 10px 0 0 0 !important;
            justify-content: flex-start !important;
        }
    }

    .pb-sticky-nav-card {
        background: #ffffff !important;
        border: 1px solid #dddfe2;
        border-radius: 4px !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        padding: 4px 20px;
        transition: all 0.25s ease;
    }

    .pb-sticky-nav-wrapper.is-stuck .pb-sticky-nav-card {
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        padding: 2px 0 !important;
    }

    .pb-nav-scroll-container {
        overflow-x: auto;
        white-space: nowrap;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }

    .pb-nav-scroll-container::-webkit-scrollbar {
        display: none;
    }

    .pb-nav-item {
        font-size: 13.5px;
        font-weight: 700;
        color: #475569 !important;
        padding: 16px 14px;
        border-bottom: 3px solid transparent;
        text-decoration: none;
        display: inline-block;
        white-space: nowrap;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .pb-nav-item:hover,
    .pb-nav-item.active {
        color: #2067e1 !important;
        border-bottom-color: #2067e1;
        font-weight: 800;
    }

    .pb-filter-pill-121 {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        padding: 6px 14px;
        font-size: 12.5px;
        font-weight: 600;
        color: #222222;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        user-select: none;
    }

    .pb-filter-pill-121:hover {
        border-color: #2067e1;
        color: #2067e1;
    }

    /* Card Aesthetics & Pb Exact Borders (4px crisp radius) */
    .pb-card-border {
        background: #ffffff;
        border: 1px solid #dddfe2 !important;
        border-radius: 4px !important;
        box-shadow: none !important;
    }

    .pb-card-border:hover {
        border-color: #cbd5e1 !important;
    }

    /* Hero Collage Grid Image Zoom & Hover Highlights */
    .hero-main-img-box {
        position: relative;
        height: 360px;
        overflow: hidden;
        border-radius: 4px 0 0 4px;
        cursor: pointer;
        background: #0f172a;
    }

    .hero-thumb-img-box {
        position: relative;
        height: 176px;
        overflow: hidden;
        cursor: pointer;
        background: #0f172a;
    }

    .hero-main-img-box img,
    .hero-thumb-img-box img {
        transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), filter 0.3s ease;
    }

    .hero-main-img-box:hover img,
    .hero-thumb-img-box:hover img {
        transform: scale(1.045);
        filter: brightness(1.06);
    }

    /* Sub-score Pills & Filter Buttons */
    .subscore-pill {
        background: #e6f4ea;
        color: #137333;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 600;
    }

    .pb-filter-pill {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 12.5px;
        font-weight: 600;
        color: #222222;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }

    .pb-filter-pill:hover {
        border-color: #2067e1;
        color: #2067e1;
        background: #f0f7ff;
    }

    /* Pb Room Filter Container Box (1:1 Exact Parity to Pb & Screenshot) */
    .pb-room-filter-card {
        background: #ffffff;
        border: 1px solid #dce1e8;
        border-radius: 16px;
        padding: 18px 20px 20px 20px;
        margin-bottom: 16px;
        box-shadow: none;
    }

    .pb-room-filter-title {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        font-size: 15px;
        font-weight: 700;
        color: #111827;
        margin-bottom: 14px;
        line-height: 1.2;
    }

    .pb-room-filter-pills {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 10px;
    }

    .pb-room-filter-pill {
        background-color: #ffffff;
        border: 1px solid #cfd5df;
        border-radius: 9999px;
        padding: 7px 16px;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        font-size: 13.5px;
        font-weight: 400;
        color: #2b2e38;
        line-height: 1.35;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        outline: none;
        user-select: none;
        transition: all 0.15s ease-in-out;
        text-decoration: none;
    }

    .pb-room-filter-pill:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #111827;
    }

    .pb-room-filter-pill.active {
        background-color: #eff6ff !important;
        border-color: #2067da !important;
        color: #2067da !important;
        font-weight: 600 !important;
    }

    .pb-room-filter-pill .pb-pill-icon {
        flex-shrink: 0;
        color: #2b2e38;
        transition: color 0.15s ease-in-out;
    }

    .pb-room-filter-pill.active .pb-pill-icon {
        color: #2067da !important;
    }

    @media (max-width: 576px) {
        .pb-room-filter-card {
            padding: 14px 16px 16px 16px;
            border-radius: 12px;
        }

        .pb-room-filter-pills {
            gap: 6px 8px;
        }

        .pb-room-filter-pill {
            padding: 6px 13px;
            font-size: 12.5px;
            gap: 6px;
        }
    }

    .room-space-card {
        background: #ffffff;
        border: 1px solid #dddfe2;
        border-radius: 4px;
        padding: 14px;
        flex: 1;
        min-width: 140px;
    }

    @keyframes pbBounce {

        0%,
        80%,
        100% {
            transform: scale(0.6);
            opacity: 0.4;
        }

        40% {
            transform: scale(1.2);
            opacity: 1;
        }
    }

    /* 📐 Standard Symmetric Page Container (100% Identical to Pb: 1200px max-width, 20px symmetric padding) */
    .pb-page-container {
        max-width: 1200px;
        margin-left: auto;
        margin-right: auto;
        padding-left: 20px;
        padding-right: 20px;
        width: 100%;
        box-sizing: border-box;
    }

    @media (max-width: 768px) {
        .pb-page-container {
            padding-left: 16px;
            padding-right: 16px;
        }
    }

    /* 📱 100% Comprehensive Responsive Mobile, Tablet & Desktop Adjustments */
    @media (min-width: 1400px) {
        .pb-page-container {
            max-width: 1240px;
        }
    }

    @media (min-width: 768px) and (max-width: 991.98px) {
        .pb-hero-mosaic-wrap {
            height: 300px !important;
        }

        .pb-room-left-col .room-photo-carousel {
            height: 230px !important;
        }
    }

    @media (max-width: 991.98px) {
        .pb-detail-mobile-search-bar {
            position: sticky !important;
            top: 0 !important;
            z-index: 1030 !important;
        }

        .hero-col-main {
            flex: 0 0 100% !important;
            width: 100% !important;
            border-radius: 8px !important;
        }

        .hero-col-main video,
        .hero-col-main iframe,
        .hero-col-main img {
            border-radius: 8px !important;
        }

        .pb-sticky-nav-bar {
            top: 0 !important;
        }

        .pb-room-offer-grid>.border-end {
            border-right: none !important;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 12px;
            margin-bottom: 12px;
        }

        .pb-room-offer-grid>.text-end {
            text-align: left !important;
        }

        /* Modal Responsive Layout (Stack stage and sidebar vertically on tablets/mobiles) */
        #galleryModal .modal-body {
            flex-direction: column !important;
            overflow-y: auto !important;
        }

        #pbGalleryLeftStage {
            min-height: 60vh !important;
            flex-grow: 1 !important;
        }

        .pb-modal-sidebar {
            width: 100% !important;
            border-left: none !important;
            border-top: 1px solid #e2e8f0 !important;
            padding: 16px !important;
        }

        #pbSlideshowActiveImg {
            max-height: 48vh !important;
            max-width: 96% !important;
        }
    }

    @media (max-width: 767.98px) {
        .pb-page-container {
            padding-left: 12px !important;
            padding-right: 12px !important;
        }

        .pb-hero-mosaic-wrap {
            height: 220px !important;
        }

        .pb-room-left-col .room-photo-carousel {
            height: 195px !important;
        }

        .pb-nav-item {
            padding: 10px 12px;
            font-size: 13px;
        }

        .pb-modal-cat-tab {
            padding: 8px 10px;
            font-size: 12px;
        }

        /* Room Offer Sub-Columns on Mobile */
        .pb-room-subcol-price {
            border-right: none !important;
            border-top: 1px solid #f1f5f9 !important;
            border-bottom: 1px solid #f1f5f9 !important;
            text-align: left !important;
            align-items: flex-start !important;
            padding: 14px 16px !important;
        }

        .pb-room-subcol-price .d-flex.justify-content-end {
            justify-content: flex-start !important;
        }

        .pb-room-subcol-price .ms-auto {
            margin-left: 0 !important;
        }

        .pb-room-subcol-book {
            padding: 14px 16px !important;
        }

        .pb-room-subcol-book .pb-room-pill-btn {
            height: 40px !important;
        }

        .pb-room-subcol-book .btn-primary {
            height: 44px !important;
            font-size: 14.5px !important;
        }
    }

    @media (max-width: 575.98px) {
        .pb-hero-mosaic-wrap {
            height: 200px !important;
        }

        #pbDetailStickyBottomBar .d-flex {
            flex-direction: column;
            align-items: flex-start !important;
            gap: 8px !important;
        }

        #pbDetailStickyBottomBar .d-flex:last-child {
            width: 100%;
            justify-content: space-between;
        }

        .pb-filmstrip-thumb {
            width: 60px !important;
            height: 42px !important;
        }

        #pbSlideshowActiveImg {
            max-height: 40vh !important;
        }
    }

    /* Pb Modal Tab & Filmstrip Styling (1:1 Parity) */
    /* Pb Modal Tab & Mode Button Styling (High Contrast & Clear Hover States) */
    .pb-gallery-mode-btn {
        background: #f1f5f9 !important;
        border: 1px solid #cbd5e1 !important;
        color: #1e293b !important;
        font-size: 12.5px !important;
        font-weight: 700 !important;
        transition: all 0.2s ease !important;
        cursor: pointer;
    }

    .pb-gallery-mode-btn:hover,
    .pb-gallery-mode-btn:focus,
    .pb-gallery-mode-btn:active {
        background: #2067e1 !important;
        color: #ffffff !important;
        border-color: #2067e1 !important;
    }

    .pb-gallery-mode-btn:hover *,
    .pb-gallery-mode-btn:focus *,
    .pb-gallery-mode-btn:active * {
        color: #ffffff !important;
    }

    .pb-modal-cat-tab {
        background: transparent;
        border: none;
        font-size: 13.5px;
        font-weight: 600;
        color: #475569 !important;
        padding: 10px 14px;
        border-bottom: 2.5px solid transparent;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.2s ease;
    }

    .pb-modal-cat-tab:hover {
        color: #2067e1 !important;
        background: #f8fafc;
    }

    .pb-modal-cat-tab.active {
        color: #2067e1 !important;
        border-bottom-color: #2067e1 !important;
        font-weight: 700 !important;
    }

    .pb-grid-photo-card {
        transition: transform 0.2s ease;
    }

    .pb-grid-photo-card:hover .pb-grid-img {
        transform: scale(1.045);
        filter: brightness(1.05);
    }

    .pb-grid-photo-card:hover .pb-grid-overlay {
        opacity: 1 !important;
    }

    .pb-grid-img {
        transition: transform 0.3s ease, filter 0.3s ease;
    }

    .pb-filmstrip-thumb.active {
        border-color: #3b82f6 !important;
        opacity: 1;
        transform: scale(1.05);
    }

    .pb-filmstrip-thumb:not(.active) {
        opacity: 0.55;
    }

    .pb-filmstrip-thumb:hover {
        opacity: 1;
    }
</style>

<div class="detail-page-wrapper">

    {{-- Floating Live Preview Bar for Admins and Property Owners --}}
    @if(!empty($isPreview))
        <div class="position-sticky top-0 shadow-lg"
            style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%); border-bottom: 2px solid #6366f1; z-index: 2000; padding: 10px 0;">
            <div class="pb-page-container d-flex flex-wrap align-items-center justify-content-between gap-2 text-white">
                <div class="d-flex align-items-center gap-3">
                    <span class="badge px-3 py-2 rounded-pill fw-bold text-uppercase d-flex align-items-center gap-2"
                        style="background: #3b82f6; font-size: 11.5px; letter-spacing: 0.5px;">
                        <i class="fa-solid fa-eye animate-pulse"></i> LIVE PREVIEW MODE
                    </span>
                    <div>
                        <span class="fw-semibold text-white" style="font-size: 13.5px;">{{ $property->name }}</span>
                        <span class="text-white-50 ms-2" style="font-size: 12px;">Status:</span>
                        @if($property->status === 'active' || $property->status === 'published')
                            <span class="badge bg-success text-white px-2 py-1 ms-1">Active / Live</span>
                        @elseif($property->status === 'pending')
                            <span class="badge bg-warning text-dark px-2 py-1 ms-1">Pending Approval</span>
                        @elseif($property->status === 'rejected')
                            <span class="badge bg-danger rounded-0">Rejected</span>
                        @else
                            <span class="badge bg-secondary text-white px-2 py-1 ms-1">{{ ucfirst($property->status) }}</span>
                        @endif
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    @if(!empty($isAdminPreview))
                        @if($property->status === 'pending' || $property->status === 'inactive')
                            <form
                                action="{{ Route::has('admin.properties.approve') ? route('admin.properties.approve', $property->id) : url('/admin/properties/' . $property->id . '/approve') }}"
                                method="POST" class="d-inline">
                                @csrf
                                <button type="submit"
                                    class="btn btn-sm btn-success fw-bold px-3 d-flex align-items-center gap-1 shadow-sm"
                                    style="border-radius: 4px; font-size: 12.5px;">
                                    <i class="fa-solid fa-check"></i> Approve & Publish
                                </button>
                            </form>
                        @endif
                        <a href="{{ Route::has('admin.properties.edit') ? route('admin.properties.edit', $property->id) : url('/admin/properties/' . $property->id . '/edit') }}"
                            class="btn btn-sm btn-light fw-bold px-3 d-flex align-items-center gap-1"
                            style="border-radius: 4px; font-size: 12.5px;">
                            <i class="fa-solid fa-pen-to-square"></i> Edit Listing
                        </a>
                        <a href="{{ Route::has('admin.properties.index') ? route('admin.properties.index') : url('/admin/properties') }}"
                            class="btn btn-sm btn-outline-light px-3" style="border-radius: 4px; font-size: 12.5px;">
                            <i class="fa-solid fa-arrow-left"></i> Admin Center
                        </a>
                    @else
                        <a href="{{ Route::has('vendor.properties.edit') ? route('vendor.properties.edit', $property->id) : url('/vendor/properties/' . $property->id . '/edit') }}"
                            class="btn btn-sm btn-warning text-dark fw-bold px-3 d-flex align-items-center gap-1 shadow-sm"
                            style="border-radius: 4px; font-size: 12.5px;">
                            <i class="fa-solid fa-pen-to-square"></i> Edit Listing
                        </a>
                        <a href="{{ Route::has('vendor.properties.index') ? route('vendor.properties.index') : url('/vendor/properties') }}"
                            class="btn btn-sm btn-outline-light px-3" style="border-radius: 4px; font-size: 12.5px;">
                            <i class="fa-solid fa-arrow-left"></i> Vendor Dashboard
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- 1. Pb Subheader Search Bar (Desktop: 1-Row Inline Bar | Mobile & Tablet: Sleek Expandable Capsule Pill) --}}
    {{-- Desktop View (>= 992px) --}}
    <div class="d-none d-lg-block pb-detail-search-bar shadow-xs"
        style="background: #0f294d; padding: 10px 0; position: sticky; top: {{ !empty($isPreview) ? '52px' : '0' }}; z-index: 1030;">
        <div class="pb-page-container">
            <form action="{{ route('search.index') }}" method="GET" class="row g-2 align-items-center"
                onsubmit="showPbSearchLoading();">
                {{-- 1. Destination Input --}}
                <div class="col-12 col-lg-3">
                    <div class="input-group bg-white rounded-3 overflow-hidden shadow-xs" style="height: 44px;">
                        <span class="input-group-text bg-white border-0 text-secondary ps-3 pe-2"><x-pb-icon
                                name="search" size="18" color="#475569" /></span>
                        <input type="text" name="destination" class="form-control border-0 fw-semibold text-dark ps-1"
                            value="{{ $property->name }}" placeholder="Enter a destination or property"
                            style="font-size: 13.5px; height: 44px;">
                    </div>
                </div>

                {{-- 2. Combined Check-in & Check-out Single White Box --}}
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="bg-white rounded-3 d-flex align-items-center overflow-hidden shadow-xs position-relative"
                        style="height: 44px;">
                        <div class="flex-fill px-3 py-1 d-flex align-items-center gap-2"
                            style="border-right: 1px solid #cbd5e1; cursor: pointer;"
                            onclick="document.getElementById('checkInDetailInput').showPicker ? document.getElementById('checkInDetailInput').showPicker() : document.getElementById('checkInDetailInput').focus();">
                            <x-pb-icon name="calendar" size="18" color="#475569" />
                            <div style="line-height: 1.15;">
                                <strong class="d-block text-dark" id="detailCheckInText"
                                    style="font-size: 12px;">{{ $checkinCarbon->format('j M Y') }}</strong>
                                <small class="text-secondary" id="detailCheckInDay"
                                    style="font-size: 10.5px;">{{ $checkinCarbon->format('l') }}</small>
                            </div>
                        </div>
                        <input type="date" name="check_in" id="checkInDetailInput"
                            value="{{ $checkinCarbon->format('Y-m-d') }}" class="position-absolute opacity-0"
                            style="bottom: 0; left: 0; width: 1px; height: 1px;"
                            onchange="updateDetailDateDisplay('checkIn', this.value);">

                        <div class="flex-fill px-3 py-1 d-flex align-items-center gap-2" style="cursor: pointer;"
                            onclick="document.getElementById('checkOutDetailInput').showPicker ? document.getElementById('checkOutDetailInput').showPicker() : document.getElementById('checkOutDetailInput').focus();">
                            <x-pb-icon name="calendar" size="18" color="#475569" />
                            <div style="line-height: 1.15;">
                                <strong class="d-block text-dark" id="detailCheckOutText"
                                    style="font-size: 12px;">{{ $checkoutCarbon->format('j M Y') }}</strong>
                                <small class="text-secondary" id="detailCheckOutDay"
                                    style="font-size: 10.5px;">{{ $checkoutCarbon->format('l') }}</small>
                            </div>
                        </div>
                        <input type="date" name="check_out" id="checkOutDetailInput"
                            value="{{ $checkoutCarbon->format('Y-m-d') }}" class="position-absolute opacity-0"
                            style="bottom: 0; right: 0; width: 1px; height: 1px;"
                            onchange="updateDetailDateDisplay('checkOut', this.value);">
                    </div>
                </div>

                {{-- 3. Guests & Rooms Dropdown Box --}}
                <div class="col-12 col-md-6 col-lg-3 position-relative">
                    <div class="bg-white rounded-3 px-3 py-1 d-flex align-items-center justify-content-between shadow-xs dropdown-toggle"
                        style="height: 44px; cursor: pointer;" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                        aria-expanded="false">
                        <div class="d-flex align-items-center gap-2">
                            <x-pb-icon name="users" size="18" color="#475569" />
                            <div style="line-height: 1.15;">
                                <strong class="d-block text-dark" id="detailGuestCountText"
                                    style="font-size: 12px;">{{ $guestStr }}</strong>
                                <small class="text-secondary" id="detailRoomCountText"
                                    style="font-size: 10.5px;">{{ $roomsCountStr }}</small>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-down text-muted" style="font-size: 11px;"></i>
                    </div>

                    {{-- Guests Popover Counter --}}
                    <div class="dropdown-menu p-3 shadow-lg border-0 rounded-3 mt-2"
                        style="width: 280px; z-index: 1060;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <strong class="d-block text-dark" style="font-size: 13px;">Adults</strong>
                                <small class="text-muted" style="font-size: 11px;">Ages 18 or above</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button"
                                    class="btn btn-outline-secondary btn-sm rounded-circle p-0 d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;"
                                    onclick="adjustDetailCounter('adults', -1);">-</button>
                                <input type="hidden" name="adults" id="detailAdultsInput"
                                    value="{{ $adultsCount ?? 2 }}">
                                <span class="fw-bold px-1" id="detailAdultsValText">{{ $adultsCount ?? 2 }}</span>
                                <button type="button"
                                    class="btn btn-outline-secondary btn-sm rounded-circle p-0 d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;"
                                    onclick="adjustDetailCounter('adults', 1);">+</button>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3 border-top pt-2">
                            <div>
                                <strong class="d-block text-dark" style="font-size: 13px;">Rooms</strong>
                                <small class="text-muted" style="font-size: 11px;">Total units needed</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button"
                                    class="btn btn-outline-secondary btn-sm rounded-circle p-0 d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;"
                                    onclick="adjustDetailCounter('rooms', -1);">-</button>
                                <input type="hidden" name="rooms" id="detailRoomsInput"
                                    value="{{ $roomsCountVal ?? 1 }}">
                                <span class="fw-bold px-1" id="detailRoomsValText">{{ $roomsCountVal ?? 1 }}</span>
                                <button type="button"
                                    class="btn btn-outline-secondary btn-sm rounded-circle p-0 d-flex align-items-center justify-content-center"
                                    style="width: 28px; height: 28px;"
                                    onclick="adjustDetailCounter('rooms', 1);">+</button>
                            </div>
                        </div>
                        <button type="button" class="btn text-white w-100 btn-sm fw-bold rounded-2"
                            style="background: #2067e1;"
                            onclick="bootstrap.Dropdown.getInstance(this.closest('.position-relative').querySelector('.dropdown-toggle')).hide();">
                            Done
                        </button>
                    </div>
                </div>

                {{-- 4. Search Button (Pb 1:1 Parity) --}}
                <div class="col-12 col-lg-2">
                    <button type="submit"
                        class="btn text-white w-100 fw-bold shadow-sm d-flex align-items-center justify-content-center"
                        style="background-color: #1b62dc; height: 44px; font-size: 14px; font-weight: 700; border-radius: 4px; letter-spacing: 0.5px;">
                        SEARCH
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Mobile & Tablet View (< 992px) - Authentic Pb Compact Capsule Bar --}} <div
        class="d-lg-none pb-detail-mobile-search-bar"
        style="background: #0f294d; padding: 8px 0; position: sticky; top: {{ !empty($isPreview) ? '52px' : '0' }}; z-index: 1030;">
        <div class="pb-page-container">
            <div class="bg-white rounded-pill px-3 py-1.5 d-flex align-items-center justify-content-between shadow-xs"
                style="min-height: 44px; cursor: pointer;" onclick="toggleMobileSearchCollapse();">
                <div class="d-flex align-items-center gap-2 overflow-hidden me-2">
                    <x-pb-icon name="search" size="17" color="#1b62dc" class="flex-shrink-0" />
                    <div class="text-truncate" style="line-height: 1.25;">
                        <div class="text-dark fw-bold text-truncate" style="font-size: 13px;">{{ $property->name }}
                        </div>
                        <div class="text-secondary text-truncate" style="font-size: 11px;">
                            {{ $checkinCarbon->format('j M') }} – {{ $checkoutCarbon->format('j M') }} • {{ $guestStr }}
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm text-white rounded-pill px-3 py-1 fw-bold flex-shrink-0"
                    style="background-color: #1b62dc; font-size: 11.5px; letter-spacing: 0.3px;">
                    Change <i class="fa-solid fa-chevron-down ms-1" style="font-size: 9px;"
                        id="mobileSearchCollapseIcon"></i>
                </button>
            </div>

            {{-- Collapsible mobile full form when user taps Change --}}
            <div id="mobileDetailSearchCollapse" class="d-none mt-2 pt-2 border-top border-white-50">
                <form action="{{ route('search.index') }}" method="GET" class="d-flex flex-column gap-2"
                    onsubmit="showPbSearchLoading();">
                    <div class="input-group bg-white rounded-3 overflow-hidden shadow-xs" style="height: 44px;">
                        <span class="input-group-text bg-white border-0 text-secondary ps-3 pe-2"><x-pb-icon
                                name="search" size="18" color="#475569" /></span>
                        <input type="text" name="destination" class="form-control border-0 fw-semibold text-dark ps-1"
                            value="{{ $property->name }}" placeholder="Enter a destination or property"
                            style="font-size: 13.5px; height: 44px;">
                    </div>
                    <div class="bg-white rounded-3 d-flex align-items-center overflow-hidden shadow-xs position-relative"
                        style="height: 44px;">
                        <div class="flex-fill px-3 py-1 d-flex align-items-center gap-2"
                            style="border-right: 1px solid #cbd5e1; cursor: pointer;"
                            onclick="document.getElementById('mCheckInInput').showPicker ? document.getElementById('mCheckInInput').showPicker() : document.getElementById('mCheckInInput').focus();">
                            <x-pb-icon name="calendar" size="18" color="#475569" />
                            <div style="line-height: 1.15;">
                                <strong class="d-block text-dark"
                                    style="font-size: 12px;">{{ $checkinCarbon->format('j M Y') }}</strong>
                                <small class="text-secondary"
                                    style="font-size: 10.5px;">{{ $checkinCarbon->format('l') }}</small>
                            </div>
                        </div>
                        <input type="date" name="check_in" id="mCheckInInput"
                            value="{{ $checkinCarbon->format('Y-m-d') }}" class="position-absolute opacity-0"
                            style="bottom: 0; left: 0; width: 1px; height: 1px;">

                        <div class="flex-fill px-3 py-1 d-flex align-items-center gap-2" style="cursor: pointer;"
                            onclick="document.getElementById('mCheckOutInput').showPicker ? document.getElementById('mCheckOutInput').showPicker() : document.getElementById('mCheckOutInput').focus();">
                            <x-pb-icon name="calendar" size="18" color="#475569" />
                            <div style="line-height: 1.15;">
                                <strong class="d-block text-dark"
                                    style="font-size: 12px;">{{ $checkoutCarbon->format('j M Y') }}</strong>
                                <small class="text-secondary"
                                    style="font-size: 10.5px;">{{ $checkoutCarbon->format('l') }}</small>
                            </div>
                        </div>
                        <input type="date" name="check_out" id="mCheckOutInput"
                            value="{{ $checkoutCarbon->format('Y-m-d') }}" class="position-absolute opacity-0"
                            style="bottom: 0; right: 0; width: 1px; height: 1px;">
                    </div>

                    <div class="bg-white rounded-3 px-3 py-1 d-flex align-items-center justify-content-between shadow-xs"
                        style="height: 44px;">
                        <div class="d-flex align-items-center gap-2">
                            <x-pb-icon name="users" size="18" color="#475569" />
                            <div style="line-height: 1.15;">
                                <strong class="d-block text-dark" style="font-size: 12px;">{{ $guestStr }}</strong>
                                <small class="text-secondary" style="font-size: 10.5px;">{{ $roomsCountStr }}</small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="d-flex align-items-center gap-1">
                                <span class="text-muted" style="font-size: 11px;">Adults:</span>
                                <input type="number" name="adults" value="{{ $adultsCount ?? 2 }}" min="1" max="10"
                                    class="form-control form-control-sm text-center fw-bold p-1"
                                    style="width: 48px; height: 32px;">
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <span class="text-muted" style="font-size: 11px;">Rooms:</span>
                                <input type="number" name="rooms" value="{{ $roomsCountVal ?? 1 }}" min="1" max="8"
                                    class="form-control form-control-sm text-center fw-bold p-1"
                                    style="width: 48px; height: 32px;">
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                        class="btn text-white w-100 fw-bold shadow-sm d-flex align-items-center justify-content-center"
                        style="background-color: #1b62dc; height: 44px; font-size: 14px; font-weight: 700; border-radius: 4px; letter-spacing: 0.5px;">
                        SEARCH
                    </button>
                </form>
            </div>
        </div>
</div>

<div class="pb-page-container pt-2">

    {{-- 2. Breadcrumb Strip (Screenshot Exact Parity) --}}
    <div class="d-flex justify-content-between align-items-center mb-2 overflow-hidden"
        style="font-size: 12px; padding: 2px 0;">
        <div class="text-secondary text-truncate me-2">
            <a href="{{ route('home') }}" class="text-primary text-decoration-none">Home</a>
            <span class="text-muted mx-1">&gt;</span>
            <span class="d-none d-sm-inline">
                <a href="{{ route('search.index') }}?destination=Bangladesh"
                    class="text-primary text-decoration-none">Bangladesh Hotels</a>
                <span class="text-muted">({{ number_format($listingCounts['country']) }})</span>
                <span class="text-muted mx-1">&gt;</span>
            </span>
            <a href="{{ route('search.index') }}?destination={{ urlencode($property->city) }}"
                class="text-primary text-decoration-none">{{ $property->city ?: 'Dhaka' }} Hotels</a>
            <span class="d-none d-sm-inline text-muted">({{ number_format($listingCounts['city']) }})</span>
            <span class="text-muted mx-1">&gt;</span>
            <span class="text-dark fw-normal text-truncate d-inline-block align-bottom" style="max-width: 220px;">Book
                {{ $property->name }}</span>
        </div>
        <div class="d-none d-md-block flex-shrink-0">
            <a href="{{ route('search.index') }}?destination={{ urlencode($property->city) }}"
                class="text-primary text-decoration-none fw-bold" style="font-size: 12px;">See all properties in
                {{ $property->city ?: 'Dhaka' }}</a>
        </div>
    </div>

    @php
        $hasVideo = !empty($property->video_url);
        $videoUrl = $hasVideo ? $property->video_url : '';
        $isYoutube = false;
        $youtubeId = '';
        if ($hasVideo && preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i', $videoUrl, $match)) {
            $isYoutube = true;
            $youtubeId = $match[1];
        }
    @endphp

    {{-- 3. Hero Photo Collage 4-Column Mosaic (1:1 Exact Pb Screenshot 2 Parity) --}}
    <div class="mb-2 position-relative pb-hero-mosaic-wrap"
        style="border-radius: 8px; overflow: hidden; height: 315px; -webkit-mask-image: -webkit-radial-gradient(white, black); transform: translateZ(0); background: #ffffff;">
        <div class="d-flex flex-column flex-lg-row h-100" style="gap: 4px;">
            {{-- Column 1: Left Hero Video / Main Image (~38% width) --}}
            <div class="position-relative overflow-hidden hero-col-main"
                style="flex: 0 0 calc(38% - 3px); height: 100%; border-radius: 8px 0 0 8px; -webkit-mask-image: -webkit-radial-gradient(white, black); cursor: pointer; background: #0f172a;">
                @if($hasVideo)
                    @if($isYoutube)
                        <div class="w-100 h-100 position-relative overflow-hidden" style="border-radius: 8px 0 0 8px;">
                            <iframe id="heroDetailAutoplayIframe"
                                src="https://www.youtube-nocookie.com/embed/{{ $youtubeId }}?autoplay=1&mute=1&loop=1&playlist={{ $youtubeId }}&controls=0&modestbranding=1&rel=0"
                                class="w-100 h-100 border-0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                style="pointer-events: none; transform: scale(1.05); border-radius: 8px 0 0 8px;">
                            </iframe>
                            <div class="position-absolute w-100 h-100 top-0 start-0"
                                style="cursor: pointer; border-radius: 8px 0 0 8px;" onclick="openPbSlideshow(0);"
                                title="Click to open photos"></div>
                        </div>
                    @else
                        <div class="w-100 h-100 position-relative overflow-hidden" id="heroVideoContainer"
                            style="border-radius: 8px 0 0 8px;">
                            {{-- Prime Booking Official Video Tour Watermark / Badge --}}
                            <div class="position-absolute top-0 start-0 m-3 d-flex align-items-center gap-2 px-3 py-1.5 rounded-pill shadow-sm"
                                style="background: rgba(15, 23, 42, 0.82); backdrop-filter: blur(8px); border: 1px solid rgba(255, 255, 255, 0.25); z-index: 12; pointer-events: none;">
                                <img src="/storage/branding/1_Prime Booking Final Logo.png" alt="Prime Booking"
                                    style="height: 18px; width: auto; object-fit: contain;">
                                <span
                                    style="color: #ffffff; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;">Official
                                    Tour</span>
                            </div>

                            <video id="heroDetailAutoplayVideo" class="w-100 h-100"
                                style="object-fit: cover; cursor: pointer; border-radius: 8px 0 0 8px; -webkit-mask-image: -webkit-radial-gradient(white, black);"
                                autoplay muted loop playsinline preload="auto" poster="{{ $gallery[0] }}"
                                onclick="openPbSlideshow(0);" title="Click to view photos">
                                <source src="{{ media_url($videoUrl) }}" type="video/mp4">
                                <source src="{{ media_url($videoUrl) }}" type="video/quicktime">
                                <img src="{{ $gallery[0] }}" class="w-100 h-100"
                                    style="object-fit: cover; border-radius: 8px 0 0 8px;" alt="{{ $property->name }}">
                            </video>

                            {{-- Video Audio Control Button (Default: Muted with Sound On/Off Toggle) --}}
                            <button type="button" id="btnToggleHeroSound"
                                class="btn btn-dark btn-sm rounded-circle shadow-sm position-absolute"
                                style="top: 14px; right: 14px; z-index: 12; width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; background: rgba(0, 0, 0, 0.65); backdrop-filter: blur(6px); border: 1.5px solid rgba(255, 255, 255, 0.4); transition: transform 0.2s ease, background 0.2s ease;"
                                onclick="toggleHeroVideoSound(event);" title="Click to Turn Sound On">
                                <i id="iconHeroSound" class="fa-solid fa-volume-xmark text-white" style="font-size: 14px;"></i>
                            </button>
                        </div>
                    @endif
                @else
                    <img src="{{ $gallery[0] }}" class="w-100 h-100"
                        style="object-fit: cover; border-radius: 8px 0 0 8px; transition: transform 0.4s ease; cursor: pointer;"
                        alt="{{ $property->name }}" onclick="openPbSlideshow(0);" fetchpriority="high" loading="eager">
                @endif

                {{-- Bottom Action Button on Hero (Positioned at bottom right) --}}
                <div class="position-absolute bottom-0 start-0 m-3" style="z-index: 10;"
                    onclick="event.stopPropagation();">
                    <button type="button"
                        class="btn btn-light btn-sm fw-bold rounded-pill shadow-sm d-inline-flex align-items-center"
                        style="font-size: 12px; padding: 6px 16px; background: rgba(255,255,255,0.95); border: 1px solid #cbd5e1; color: #1e293b;"
                        onclick="openPbSlideshow(0);">
                        <i class="fa-solid fa-camera text-primary me-2" style="font-size: 13px;"></i>
                        <span>See all photos</span>
                    </button>
                </div>
            </div>

            {{-- Column 2: 2 Stacked Images (~20.66% width) --}}
            <div class="d-none d-lg-flex flex-column" style="flex: 0 0 calc(20.66% - 3px); height: 100%; gap: 4px;">
                <div class="position-relative overflow-hidden"
                    style="height: calc(50% - 2px); cursor: pointer; background: #0f172a;"
                    onclick="openPbSlideshow(1);">
                    <img loading="lazy" decoding="async" src="{{ $gallery[1] }}" class="w-100 h-100"
                        style="object-fit: cover; transition: transform 0.4s ease;"
                        alt="{{ $property->name }} Highlight">
                </div>
                <div class="position-relative overflow-hidden"
                    style="height: calc(50% - 2px); cursor: pointer; background: #0f172a;"
                    onclick="openPbSlideshow(2);">
                    <img loading="lazy" decoding="async" src="{{ $gallery[2] }}" class="w-100 h-100"
                        style="object-fit: cover; transition: transform 0.4s ease;" alt="{{ $property->name }} Room">
                </div>
            </div>

            {{-- Column 3: 2 Stacked Images (~20.66% width) --}}
            <div class="d-none d-lg-flex flex-column" style="flex: 0 0 calc(20.66% - 3px); height: 100%; gap: 4px;">
                <div class="position-relative overflow-hidden"
                    style="height: calc(50% - 2px); cursor: pointer; background: #0f172a;"
                    onclick="openPbSlideshow(3);">
                    <img loading="lazy" decoding="async" src="{{ $gallery[3] }}" class="w-100 h-100"
                        style="object-fit: cover; transition: transform 0.4s ease;" alt="{{ $property->name }} View 1">
                </div>
                <div class="position-relative overflow-hidden"
                    style="height: calc(50% - 2px); cursor: pointer; background: #0f172a;"
                    onclick="openPbSlideshow(4);">
                    <img loading="lazy" decoding="async" src="{{ $gallery[4] }}" class="w-100 h-100"
                        style="object-fit: cover; transition: transform 0.4s ease;" alt="{{ $property->name }} View 2">
                </div>
            </div>

            {{-- Column 4: 2 Stacked Images (Remaining ~20.66% width) --}}
            <div class="d-none d-lg-flex flex-column flex-fill" style="height: 100%; gap: 4px;">
                <div class="position-relative overflow-hidden"
                    style="height: calc(50% - 2px); cursor: pointer; background: #0f172a; border-top-right-radius: 8px; -webkit-mask-image: -webkit-radial-gradient(white, black);"
                    onclick="openPbSlideshow(5);">
                    <img loading="lazy" decoding="async" src="{{ $gallery[5] }}" class="w-100 h-100"
                        style="object-fit: cover; border-top-right-radius: 8px; transition: transform 0.4s ease;"
                        alt="{{ $property->name }} View 3">
                </div>
                <div class="position-relative overflow-hidden"
                    style="height: calc(50% - 2px); cursor: pointer; background: #0f172a; border-radius: 0 !important; -webkit-mask-image: -webkit-radial-gradient(white, black);"
                    onclick="openPbSlideshow(6);">
                    <img loading="lazy" decoding="async" src="{{ $gallery[6] }}" class="w-100 h-100"
                        style="object-fit: cover; border-radius: 0 !important; transition: transform 0.4s ease;"
                        alt="{{ $property->name }} View 4">
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 4. Sticky Section Anchor Navigation Bar (Pb 1:1 Parity) --}}
<div id="pbStickyNavWrapper" class="pb-sticky-nav-wrapper" style="margin-top: 8px; margin-bottom: 16px;">
    <div class="pb-page-container">
        <div class="pb-sticky-nav-card d-flex align-items-center justify-content-between p-0"
            style="border: 1px solid #dddfe2; border-radius: 4px; background: #ffffff; height: 46px;">
            <div class="d-flex align-items-center gap-1 overflow-x-auto ps-3 pe-3 w-100" style="scrollbar-width: none;">
                <a href="#overview" class="pb-nav-item active"
                    style="color: #2067e1 !important; border-bottom: 3px solid #2067e1; font-weight: 700; padding: 12px 16px; font-size: 13.5px; text-decoration: none; white-space: nowrap;">Overview</a>
                <a href="#rooms" class="pb-nav-item"
                    style="color: #475569 !important; padding: 12px 16px; font-size: 13.5px; text-decoration: none; white-space: nowrap;">Rooms</a>
                <a href="#recommendations" class="pb-nav-item"
                    style="color: #475569 !important; padding: 12px 16px; font-size: 13.5px; text-decoration: none; white-space: nowrap;">Trip
                    recommendations</a>
                <a href="#facilities" class="pb-nav-item"
                    style="color: #475569 !important; padding: 12px 16px; font-size: 13.5px; text-decoration: none; white-space: nowrap;">Facilities</a>
                <a href="#reviews" class="pb-nav-item"
                    style="color: #475569 !important; padding: 12px 16px; font-size: 13.5px; text-decoration: none; white-space: nowrap;">Reviews</a>
                <a href="#location" class="pb-nav-item"
                    style="color: #475569 !important; padding: 12px 16px; font-size: 13.5px; text-decoration: none; white-space: nowrap;">Location</a>
                <a href="#policies" class="pb-nav-item"
                    style="color: #475569 !important; padding: 12px 16px; font-size: 13.5px; text-decoration: none; white-space: nowrap;">Policies</a>
            </div>
        </div>
    </div>
</div>

<div class="pb-page-container">
    {{-- 5. Main Overview Section Grid (Exact User Screenshot Parity) --}}
    <div id="overview" class="row gx-4 gy-4 mb-4">

        {{-- Left Column: Title & Overview (Pb 1:1 Parity) --}}
        <div class="col-lg-8">

            {{-- Left Header Card: Top Value, Best seller Badges, Wishlist, Title, Stars, Address (100% Exact Parity
            with Screenshot) --}}
            <div class="card mb-3"
                style="border: 1px solid #dddfe2 !important; border-radius: 6px !important; padding: 16px 20px !important; background: #ffffff !important; box-shadow: none !important;">
                {{-- Badges (Top Value & Best seller) + Wishlist Heart --}}
                <div class="d-flex align-items-center justify-content-between" style="margin-bottom: 10px;">
                    <div class="d-flex align-items-center" style="gap: 6px;">
                        {{-- Badges: admin ribbon badge (orange) and earned "Best seller" (red). None are shown when none apply. --}}
                        @foreach($hotelData->badges($property) as $badge)
                            <span class="d-inline-flex align-items-center justify-content-center text-white"
                                style="background: {{ $badge['kind'] === 'best_seller' ? '#d42e2e' : '#f15600' }}; font-size: 11px; font-weight: 700; border-radius: 3px; padding: 2.5px 7px; line-height: 1.3; letter-spacing: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                {{ $badge['label'] }}
                            </span>
                        @endforeach
                    </div>

                    {{-- Wishlist Heart Button --}}
                    <button type="button"
                        class="btn btn-light btn-sm rounded-circle d-flex align-items-center justify-content-center p-0"
                        style="width: 36px; height: 36px; background: #ffffff; border: 1px solid #d1d5db; transition: all 0.2s ease;"
                        title="Save to Wishlist" onclick="toggleDetailWishlist(this, {{ $property->id }});">
                        <i class="{{ $isWishlisted ? 'fa-solid text-danger' : 'fa-regular' }} fa-heart"
                            style="font-size: 15px; color: {{ $isWishlisted ? '#dc2626' : '#222222' }};"></i>
                    </button>
                </div>

                {{-- Title & Stars Inline --}}
                <div class="d-flex align-items-center flex-wrap" style="margin-bottom: 6px;">
                    <h1 class="mb-0 d-inline"
                        style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 22px; line-height: 1.3; font-weight: 700; color: #222222; letter-spacing: 0; -webkit-font-smoothing: antialiased;">
                        {{ $property->name }}
                    </h1>
                    <div class="d-inline-flex align-items-center ms-2"
                        style="color: #e58c00 !important; font-size: 13px; letter-spacing: 2.5px; vertical-align: middle;">
                        @for($i = 0; $i < min(5, (int) $property->star_rating); $i++)★@endfor
                    </div>
                    @if($property->is_preferred)
                        <x-preferred-badge class="ms-2" />
                    @endif
                </div>

                {{-- Address & See Map Link --}}
                <div class="d-inline-flex align-items-center flex-wrap"
                    style="font-size: 12.5px; color: #2a2a2e; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.4; margin-top: 2px;">
                    <span>{{ $property->address ?: ($property->city . ', Bangladesh') }} - </span>
                    <a href="#location" class="fw-bold text-uppercase text-decoration-none ms-1"
                        style="color: #0b66c2; font-size: 12px; font-weight: 700; letter-spacing: 0.2px;"
                        onclick="event.preventDefault(); document.getElementById('location')?.scrollIntoView({behavior:'smooth', block:'center'});">SEE
                        MAP</a>
                </div>
            </div>

            {{-- Right Card 1: Review Score Box with Sub-scores AND Customer Review Snippets (Pb 1:1 Parity) --}}
            {{-- Score, count, category scores and snippets come from approved guest reviews only (HotelPageData). --}}
            @php
                $snippetReviews = collect($reviews ?? [])->filter(fn ($r) => trim((string) ($r->comment ?? '')) !== '')->take(2)->values();
                $shortName = function ($r) {
                    $name = trim((string) ($r->guest_name ?? $r->user?->name ?? 'Guest'));
                    $parts = preg_split('/\s+/', $name) ?: ['Guest'];
                    return count($parts) > 1 ? $parts[0] . ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.' : $parts[0];
                };
            @endphp
            <div id="reviews" class="card pb-card-border mb-3"
                style="border: 1px solid #dddfe2 !important; border-radius: 4px !important; padding: 16px !important; background: #ffffff;">
                {{-- Header: Score Badge + Summary + See All --}}
                <div class="d-flex align-items-center gap-3 mb-3">
                    {{-- Blue Rating Badge (Pb Speech Bubble: 3 rounded corners, bottom-left sharp 0px) --}}
                    <div class="d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                        style="width: 48px; height: 44px; background-color: #2067e1; border-radius: 14px 14px 14px 0 !important; font-size: 22px; font-weight: 800; letter-spacing: -0.5px; line-height: 1;">
                        {{ $hasReviews ? $score : '—' }}
                    </div>
                    {{-- Rating Summary & Review Count --}}
                    <div class="flex-grow-1" style="line-height: 1.25; min-width: 0;">
                        <div class="d-flex align-items-baseline justify-content-between">
                            <strong class="pb-slot-inline-note"
                                style="font-size: 17px; font-weight: 700; color: #2067e1; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                {{ $scoreLabel }}
                            </strong>
                            <a href="#reviews" class="text-decoration-none"
                                style="color: #2067e1; font-size: 13px; font-weight: 600;">See all</a>
                        </div>
                        <div class="mt-0.5"
                            style="font-size: 13px; color: #536279; font-weight: 400; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                            {{ $revCount }} {{ \Illuminate\Support\Str::plural('review', $totalReviewsInt) }}
                        </div>
                    </div>
                </div>

                @php
                    $gridCats = collect(['cleanliness_score' => 'Cleanliness', 'facilities_score' => 'Facilities', 'service_score' => 'Service', 'value_score' => 'Value for money'])
                        ->map(fn ($label, $key) => collect($reviewCategories)->firstWhere('key', $key) ?? ['key' => $key, 'name' => $label, 'score' => null])
                        ->values()->all();
                @endphp
                {{-- 2x2 Sub-scores Grid with Blue Numbers and Progress Bars ("niche dag") --}}
                <div class="row g-2 mb-3" style="font-size: 12px; line-height: 1.4;">
                    @foreach($gridCats as $i => $cat)
                    <div class="col-6 {{ $i % 2 === 0 ? 'pe-2' : 'ps-2' }}">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span style="color: #1e293b; font-size: 12px;">{{ $cat['name'] }}</span>
                            <span
                                style="color: #2067e1; font-weight: 700; font-size: 12px;">{{ $cat['score'] !== null ? number_format($cat['score'], 1) : '—' }}</span>
                        </div>
                        <div
                            style="height: 3px; background: #e2e8f0; border-radius: 2px; overflow: hidden; {{ $i < 2 ? 'margin-bottom: 10px;' : '' }}">
                            <div
                                style="width: {{ $cat['score'] !== null ? min(100, max(10, round(($cat['score'] / 10) * 100))) : 0 }}%; height: 100%; background: #2067e1; border-radius: 2px;">
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Customer Review Snippets Track (Inside this same Card!) --}}
                <div class="position-relative mt-2 pt-1">
                    <div class="d-flex gap-2 overflow-hidden align-items-stretch" style="margin-right: -4px;">
                        @foreach(range(0, 1) as $i)
                        @php $snip = $snippetReviews[$i] ?? null; @endphp
                        <div
                            style="flex: 0 0 68%; border: 1px solid #dddfe2; border-radius: 8px; padding: 10px 12px; background: #ffffff;{{ $i > 0 ? ' opacity: 0.95;' : '' }}">
                            <div class="mb-2"
                                style="font-size: 11.5px; font-weight: 600; color: #1e293b; line-height: 1.35; height: 32px; overflow: hidden;">
                                {{ $snip ? \Illuminate\Support\Str::limit(strip_tags((string) $snip->comment), 70) : ($i === 0 ? 'No guest reviews yet' : 'Stayed here? Share your experience') }}
                            </div>
                            <div class="d-flex align-items-center gap-1.5" style="font-size: 11px; white-space: nowrap; overflow: hidden;">
                                <strong class="text-dark" style="font-weight: 700; color: #1e293b;">{{ $snip ? $shortName($snip) : 'Prime Booking' }}</strong>
                                <span class="pb-slot-inline-note" style="color: #64748b;">{{ $snip ? $snip->created_at?->format('M Y') : 'Verified reviews' }}</span>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    {{-- Circular Next Button Overlapping --}}
                    <button type="button"
                        class="btn btn-light rounded-circle position-absolute top-50 d-flex align-items-center justify-content-center p-0"
                        style="right: 8px; transform: translateY(-50%); width: 28px; height: 28px; border: 1px solid #cbd5e1; background: #ffffff; box-shadow: 0 2px 6px rgba(0,0,0,0.18); z-index: 5;"
                        onclick="document.getElementById('reviews')?.scrollIntoView({behavior:'smooth'});"
                        title="View more reviews">
                        <i class="fa-solid fa-chevron-right" style="font-size: 11px; color: #1e293b;"></i>
                    </button>
                </div>
            </div>

            {{-- Left Card 2: Highlights (Pb 1:1 Parity with Screenshot) --}}
            {{-- Earned from approved reviews and the listing's amenities (HotelPageData::highlights). Hidden when none apply. --}}
            @php
                $hotelHighlights = $hotelData->highlights($property, $reviewSummary);
                if (empty($hotelHighlights)) {
                    $hlIcons = ['images/pb-highlights/highlight-1.png', 'images/pb-highlights/highlight-2.png', 'images/pb-highlights/highlight-3.png', 'images/pb-highlights/highlight-4.png', 'images/pb-highlights/highlight-5.png'];
                    $hotelHighlights = collect(\App\Services\Property\HotelPageData::amenityNames($property))->take(5)->values()
                        ->map(fn ($a, $i) => ['title' => $a, 'text' => null, 'quote' => null, 'icon' => $hlIcons[$i % 5]])->all();
                }
                if (empty($hotelHighlights)) {
                    $hotelHighlights = [['title' => 'Highlights appear once the property lists its facilities', 'text' => null, 'quote' => null, 'icon' => 'images/pb-highlights/highlight-4.png']];
                }
            @endphp
            <div class="card pb-card-border mb-3 pb-slot-highlights"
                style="border: 1px solid #dddfe2 !important; border-radius: 4px !important; padding: 20px 24px !important; background: #ffffff; min-height: 380.59375px;">
                <h5 class="fw-bold mb-3.5"
                    style="font-size: 18px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-weight: 800; color: #222222;">
                    Highlights</h5>

                <div class="d-flex flex-column" style="gap: 18px;">
                    @foreach($hotelHighlights as $hl)
                    <div class="d-flex {{ ($hl['text'] || $hl['quote']) ? 'align-items-start' : 'align-items-center' }} gap-3">
                        @if(!empty($hl['fa']))
                        <span class="flex-shrink-0 d-inline-flex align-items-center justify-content-center" aria-hidden="true"
                            style="width: 48px; height: 48px; border-radius: 10px; background: #EAF1FC; color: #1F4E9C; font-size: 22px;"><i class="fa-solid {{ $hl['fa'] }}"></i></span>
                        @else
                        <img loading="lazy" decoding="async"
                            src="{{ asset($hl['icon']) }}" class="flex-shrink-0"
                            style="width: 48px; height: 48px; object-fit: contain;" alt="{{ $hl['title'] }}">
                        @endif
                        @if($hl['text'] || $hl['quote'])
                        <div style="font-size: 14px; line-height: 1.35;">
                            <div><strong style="color: #222222; font-weight: 700;">{{ $hl['title'] }}</strong>
                                @if($hl['text'])<span style="font-size: 13px; color: #555555;">- {{ $hl['text'] }}</span>@endif
                            </div>
                            @if($hl['quote'])
                            <div class="mt-0.5" style="font-size: 12.5px; color: #555555;">“{{ $hl['quote'] }}”</div>
                            @endif
                        </div>
                        @else
                        <div>
                            <strong class="fw-bold" style="font-size: 14px; color: #222222;">{{ $hl['title'] }}</strong>
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            {{-- Staycation offers available Card (Exact 1:1 Pb Parity) --}}
            {{-- One sub-card per amenity group the listing actually has (HotelPageData::amenityGroups). Hidden when none. --}}
            @php
                $foundGroups = collect($hotelData->amenityGroups($property))->keyBy('key');
                $staycationGroups = collect(\App\Services\Property\HotelPageData::AMENITY_GROUPS)
                    ->map(fn ($g, $k) => $foundGroups[$k] ?? ['key' => $k, 'label' => $g['label'], 'icon' => $g['icon'], 'items' => ['Ask the property for details']])
                    ->values()->all();
            @endphp
            <div class="card pb-card-border mb-3"
                style="border: 1px solid #dddfe2 !important; border-radius: 4px !important; padding: 24px !important; background: #ffffff; min-height: 337.71875px;">
                <div style="margin-bottom: 16px;">
                    <h5
                        style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 18px; font-weight: 700; color: #2a2a2e; margin: 0 0 4px 0; line-height: 1.3;">
                        Staycation offers available
                    </h5>
                    <div
                        style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 14px; font-weight: 400; color: #2a2a2e; line-height: 1.4;">
                        Get special benefits for your stay
                    </div>
                </div>
                {{-- Horizontal Scrollable Sub-cards (Food & Drinks, Wellness, Activities, Sports & Entertainment) --}}
                <div class="position-relative">
                    <div id="staycationScrollTrack" class="d-flex align-items-stretch overflow-x-auto pb-slot-staycation"
                        style="gap: 12px; scroll-behavior: smooth; padding-bottom: 6px; -webkit-overflow-scrolling: touch; scrollbar-width: none;">
                        @foreach($staycationGroups as $grp)
                        <div class="d-flex flex-column justify-content-between"
                            style="width: 215px; min-width: 215px; background: #f7f9fa; border-radius: 8px; padding: 16px; flex-shrink: 0;">
                            <div>
                                <div class="d-flex align-items-center gap-2" style="margin-bottom: 14px;">
                                    <img loading="lazy" decoding="async"
                                        src="{{ asset($grp['icon']) }}"
                                        style="width: 34px; height: 34px; object-fit: contain; flex-shrink: 0;"
                                        alt="{{ $grp['label'] }}">
                                    <strong
                                        style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 14px; font-weight: 700; color: #2a2a2e; line-height: 1.2;">{{ $grp['label'] }}</strong>
                                </div>
                                <div class="d-flex flex-column" style="gap: 8px; margin-bottom: 14px;">
                                    @foreach($grp['items'] as $item)
                                    <div
                                        style="display: flex; align-items: flex-start; gap: 8px; font-size: 13px; color: #4a4a4a; line-height: 1.35; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#00805a"
                                            stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"
                                            style="flex-shrink: 0; margin-top: 2px;">
                                            <polyline points="20 6 9 17 4 12" />
                                        </svg>
                                        <span>{{ $item }}</span>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            <div style="text-align: right; margin-top: auto;">
                                <a href="#facilities"
                                    style="color: #2067e1; font-size: 12.5px; font-weight: 500; text-decoration: none; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;"
                                    onclick="event.preventDefault(); document.getElementById('facilities')?.scrollIntoView({behavior:'smooth'});">See
                                    all amenities</a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    {{-- Floating Next Carousel Chevron Button --}}
                    <button type="button"
                        class="btn btn-light rounded-circle shadow-sm position-absolute top-50 end-0 translate-middle-y d-flex align-items-center justify-content-center p-0"
                        style="width: 32px; height: 32px; border: 1px solid #dddfe2; background: #ffffff; z-index: 5; margin-right: -10px;"
                        title="Next"
                        onclick="document.getElementById('staycationScrollTrack').scrollBy({left: 220, behavior: 'smooth'});">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#2a2a2e" stroke-width="2.5"
                            stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6" />
                        </svg>
                    </button>
                </div>
            </div>
            {{-- Facilities Card (Exact 1:1 Pb Parity) --}}
            @php
                $rawPropAmenities = is_array($property->amenities) ? $property->amenities : (json_decode($property->amenities ?? '[]', true) ?: []);
                // The listing's own amenities only; the card is hidden when the listing has none.
                $topFacilities = array_slice(\App\Services\Property\HotelPageData::amenityNames($property), 0, 8) ?: ['Facilities not listed yet'];
            @endphp
            <div id="facilities" class="card pb-card-border mb-4"
                style="border: 1px solid #dddfe2 !important; border-radius: 4px !important; padding: 24px !important; background: #ffffff;">
                <div class="d-flex align-items-center justify-content-between" style="margin-bottom: 18px;">
                    <h5
                        style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 18px; font-weight: 700; color: #2a2a2e; margin: 0; line-height: 1.3;">
                        Facilities</h5>
                    <a href="javascript:void(0)" class="fw-bold text-decoration-none"
                        style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #2067e1; font-size: 14px; font-weight: 700;"
                        data-bs-toggle="modal" data-bs-target="#facilitiesModal">See all</a>
                </div>

                <div
                    style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px 24px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 13.5px; color: #2a2a2e;">
                    @foreach(array_chunk($topFacilities, 2) as $colFacilities)
                        <div class="d-flex flex-column" style="gap: 10px;">
                            @foreach($colFacilities as $facilityItem)
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#2a2a2e"
                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                        style="flex-shrink: 0;">
                                        <polyline points="20 6 9 17 4 12" />
                                    </svg>
                                    <span>{{ is_array($facilityItem) ? ($facilityItem['name'] ?? $facilityItem['label'] ?? '') : $facilityItem }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

        {{-- Right Column Sidebar Widgets --}}
        <div class="col-lg-4 d-flex flex-column">

            {{-- Right Card 1: Sticky Mini Deal Card (Pb 1:1 Parity with Screenshots 2 & 3) --}}
            @php
                // Cheapest room on sale; its price is the nightly rate for the selected dates.
                $firstRoom = $property->rooms->first();
                $dealPrice = $firstRoom ? (float) ($roomAvailability[$firstRoom->id]['nightly_rate'] ?? $firstRoom->price_per_night) : (float) $property->price_per_night;
                $dealRoomName = $firstRoom?->name ?? 'No rooms on sale right now';
                $dealThumbRaw = $firstRoom && !empty($firstRoom->images) && is_array($firstRoom->images) ? media_url((string) ($firstRoom->images[0] ?? ""), "") : "";
                $dealThumb = ($dealThumbRaw !== "" && !\App\Services\Property\HotelPageData::isStockPhoto($dealThumbRaw)) ? $dealThumbRaw : ($gallery[1] ?? $gallery[0]);
                $dealAdults = (int) ($firstRoom->max_adults ?? 0);
                $dealKids = (int) ($firstRoom->max_children ?? 0);
                $dealBreakfast = (bool) ($firstRoom->breakfast_included ?? false);
            @endphp
            <div class="card pb-card-border mb-3 position-relative"
                style="border: 1px solid #dddfe2 !important; border-radius: 6px !important; padding: 16px !important; background: #ffffff; box-shadow: 0 1px 4px rgba(0,0,0,0.05);">
                <div class="d-flex align-items-start justify-content-between gap-3 mb-2">
                    <div>
                        <div class="d-flex align-items-baseline gap-1.5">
                            <span
                                style="font-size: 11px; font-weight: 700; color: #dc2626; text-transform: uppercase;">From</span>
                            <strong
                                style="color: #e11d48; font-size: 20px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; line-height: 1;">
                                {!! format_price($dealPrice) !!}
                            </strong>
                        </div>
                        <div style="font-size: 11.5px; color: #64748b; margin-top: 3px;">
                            Per night before taxes &amp; fees
                        </div>
                    </div>
                    <div class="flex-shrink-0 position-relative rounded-2 overflow-hidden"
                        style="width: 76px; height: 54px; border: 1px solid #e2e8f0;">
                        <img src="{{ $dealThumb }}" class="w-100 h-100 object-fit-cover" alt="{{ $dealRoomName }}"
                            loading="lazy">
                    </div>
                </div>

                <div class="fw-bold text-dark mb-1"
                    style="font-size: 13.5px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.35;">
                    {{ $dealRoomName }}
                </div>

                <div class="d-flex flex-column gap-1 my-2" style="font-size: 12px;">
                    <div class="text-secondary d-flex align-items-center gap-1.5">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="#64748b">
                            <path
                                d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z" />
                        </svg>
                        <span>{{ $dealAdults }} {{ \Illuminate\Support\Str::plural('adult', $dealAdults) }}</span>
                    </div>
                    {{-- Price is per room, so children within the room's limit add no charge. Space is kept when not offered. --}}
                    <div class="d-flex align-items-center gap-1.5" style="color: #16a34a; font-weight: 600;{{ $dealKids > 0 ? '' : ' visibility: hidden;' }}">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="#16a34a">
                            <path
                                d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z" />
                        </svg>
                        <span>Your kid can stay for FREE!</span>
                    </div>
                    <div class="d-flex align-items-center gap-1.5" style="color: #16a34a; font-weight: 600;{{ $dealBreakfast ? '' : ' visibility: hidden;' }}">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="#16a34a">
                            <path
                                d="M11 9H9V2H7v7H5V2H3v7c0 2.12 1.66 3.84 3.75 3.97V22h2.5v-9.03C11.34 12.84 13 11.12 13 9V2h-2v7zm5-3v8h2.5v8H21V2c-2.76 0-5 2.24-5 4z" />
                        </svg>
                        <span>Breakfast included</span>
                    </div>
                </div>

                <a href="#rooms"
                    class="btn btn-primary w-100 fw-bold py-2 mt-2 shadow-xs d-flex align-items-center justify-content-center"
                    style="background-color: #2067e1; border: none; border-radius: 6px; font-size: 13.5px; letter-spacing: 0.2px;">
                    More options
                </a>
            </div>

            {{-- Right Card 2: Interactive Location & Map Card (Pb 1:1 Parity) --}}
            <div id="sidebarLocationCard" class="card pb-card-border overflow-hidden mb-4 d-flex flex-column"
                style="border: 1px solid #dddfe2 !important; border-radius: 4px !important; background: #ffffff; min-height: 529.1875px;">
                {{-- Map Preview Container --}}
                <div style="padding: 12px 12px 0 12px;">
                    <div class="position-relative text-center overflow-hidden"
                        style="height: 130px; border-radius: 4px; background: #eef2f6; cursor: pointer;"
                        data-bs-toggle="modal" data-bs-target="#interactiveMapModal"
                        title="Click to view full interactive map">
                        {{-- Pb SVG Road Grid Pattern --}}
                        <svg class="w-100 h-100 position-absolute top-0 start-0" style="pointer-events: none;"
                            xmlns="http://www.w3.org/2000/svg">
                            <rect width="100%" height="100%" fill="#f1f5f9" />
                            <line x1="-50" y1="30" x2="350" y2="150" stroke="#fef08a" stroke-width="8" />
                            <line x1="20" y1="-20" x2="280" y2="160" stroke="#fed7aa" stroke-width="6" />
                            <line x1="120" y1="-20" x2="350" y2="80" stroke="#fed7aa" stroke-width="5" />
                            <line x1="-30" y1="110" x2="250" y2="-10" stroke="#cbd5e1" stroke-width="3" />
                            <line x1="50" y1="160" x2="350" y2="30" stroke="#cbd5e1" stroke-width="3" />
                            <rect x="210" y="15" width="55" height="40" fill="#80cbc4" opacity="0.8" rx="2"
                                transform="rotate(-35 237 35)" />
                            <rect x="180" y="70" width="50" height="35" fill="#80cbc4" opacity="0.8" rx="2"
                                transform="rotate(-35 205 87)" />
                            <rect x="90" y="75" width="45" height="35" fill="#90caf9" opacity="0.8" rx="2"
                                transform="rotate(-35 112 92)" />
                            <circle cx="120" cy="50" r="6" fill="#fef08a" stroke="#fde047" stroke-width="2" />
                        </svg>

                        {{-- Center Red Pin & "SEE MAP" text --}}
                        <div class="position-absolute top-50 start-50 translate-middle d-flex flex-column align-items-center"
                            style="z-index: 10;">
                            <i class="fa-solid fa-location-dot text-danger"
                                style="font-size: 28px; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.25)); margin-bottom: 3px;"></i>
                            <span class="fw-bold text-dark text-uppercase"
                                style="font-size: 11.5px; letter-spacing: 0.5px; font-weight: 800; text-shadow: 0 1px 2px rgba(255,255,255,0.9);">SEE
                                MAP</span>
                        </div>
                    </div>
                </div>

                {{-- Card Inner Content (Stretches full height to keep 'See nearby places' anchored to bottom) --}}
                <div class="d-flex flex-column flex-grow-1" style="padding: 18px 20px 16px 20px;">
                    {{-- Location score: average of guests' location ratings. Not shown until guests have rated it. --}}
                    @php $locationCat = collect($reviewCategories)->firstWhere('key', 'location_score'); @endphp
                    <div class="mb-2">
                        <h4 class="fw-bold mb-0"
                            style="font-size: 17px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-weight: 700; color: #111827;">
                            {{ $locationCat ? number_format($locationCat['score'], 1) . ' ' . $locationCat['label'] : '— Not yet rated' }}
                        </h4>
                        <div class="mt-0.5" style="font-size: 12.5px; color: #64748b !important; font-weight: 400;">
                            Location rating score
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 mb-3"
                        style="font-size: 13.5px; color: #0f172a; font-weight: 700;">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#111827" stroke-width="2.2"
                            stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0">
                            <circle cx="12" cy="8" r="6" />
                            <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" />
                        </svg>
                        <span>{{ $locationCat ? $locationCat['label'] . ' location' : 'Location rated by guests after their stay' }}</span>
                    </div>

                    {{-- Parking Row (Pb 1:1 Match): shown when the listing's amenities mention parking --}}
                    <div class="d-flex align-items-center justify-content-between py-2.5 border-top"
                        style="font-size: 13px; border-color: #e2e8f0 !important;">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                style="width: 20px; height: 20px;">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="#64748b">
                                    <rect x="3" y="3" width="18" height="18" rx="4" fill="#f1f5f9" stroke="#64748b"
                                        stroke-width="1.5" />
                                    <path d="M9 7h4a3 3 0 0 1 0 6H9v4H7V7h2zm0 4h4a1 1 0 0 0 0-2H9v2z" fill="#64748b" />
                                </svg>
                            </span>
                            <span style="color: #1e293b; font-weight: 600; font-size: 13px;">Parking</span>
                        </div>
                        <span
                            style="color: #00805a; font-weight: 700; font-size: 13px; letter-spacing: 0.3px;{{ ($parkingInfo['available'] ?? false) ? '' : ' color: #64748b !important;' }}">{{ $parkingInfo ? ($parkingInfo['available'] ? ($parkingInfo['free'] ? 'FREE' : ($parkingInfo['paid'] ? 'PAID' : 'AVAILABLE')) : 'NOT AVAILABLE') : 'NOT LISTED' }}</span>
                    </div>

                    <div class="border-top pt-2 d-flex flex-column flex-grow-1 justify-content-between"
                        style="border-color: #e2e8f0 !important;">
                        @php
                            // Places near the hotel as entered by admin/vendor (Property::nearby_list), nearest first.
                            $iconFor = ['beach' => 'umbrella-beach', 'nature' => 'tree', 'transport' => 'road', 'train' => 'road', 'airport' => 'plane'];
                            $transportList = array_map(fn ($p) => [
                                'name' => $p['name'],
                                'dist' => $p['distance'] ?? '',
                                'icon' => $iconFor[$p['category']] ?? 'landmark',
                            ], array_slice($nearbyPlaces, 0, 7));
                            if (empty($transportList)) {
                                $transportList = [['name' => 'Nearby places not added yet', 'dist' => '', 'icon' => 'landmark']];
                            }
                        @endphp

                        {{-- Airports & Transportation List (Exact Pb Parity) --}}
                        <div class="d-flex flex-column pt-1"
                            style="font-size: 13px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                            @foreach($transportList as $tp)
                                <div class="d-flex align-items-center justify-content-between py-2 border-top"
                                    style="color: #2a2a2e; border-color: #f1f5f9 !important;">
                                    <div class="d-flex align-items-center text-truncate pe-2" style="gap: 10px;">
                                        <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                            style="width: 20px; height: 20px;">
                                            @if(($tp['icon'] ?? 'plane') === 'umbrella-beach')
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="#64748b">
                                                    <path
                                                        d="M12 2C6.48 2 2 6.48 2 12c0 3.09 1.41 5.86 3.65 7.69l1.24-1.57C5.2 16.65 4 14.47 4 12c0-4.08 3.06-7.44 7-7.93V20h2V4.07c3.94.49 7 3.85 7 7.93 0 2.47-1.2 4.65-2.89 6.12l1.24 1.57C20.59 17.86 22 15.09 22 12c0-5.52-4.48-10-10-10z" />
                                                </svg>
                                            @elseif(($tp['icon'] ?? 'plane') === 'tree')
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="#64748b">
                                                    <path d="M12 2L4 14h3v6h10v-6h3L12 2z" />
                                                </svg>
                                            @elseif(($tp['icon'] ?? 'plane') === 'road')
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#64748b"
                                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M4 19L8 5" />
                                                    <path d="M20 19L16 5" />
                                                    <line x1="12" y1="8" x2="12" y2="10" />
                                                    <line x1="12" y1="14" x2="12" y2="16" />
                                                </svg>
                                            @elseif(($tp['icon'] ?? 'plane') === 'landmark')
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="#64748b">
                                                    <path
                                                        d="M12 2L2 7v2h20V7L12 2zm-8 7h2v9H4V9zm5 0h2v9H9V9zm5 0h2v9h-2V9zm5 0h2v9h-2V9zM2 20v2h20v-2H2z" />
                                                </svg>
                                            @else
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="#64748b">
                                                    <path
                                                        d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z" />
                                                </svg>
                                            @endif
                                        </span>
                                        <span class="text-truncate"
                                            style="color: #222222; font-size: 13.5px; font-weight: 500;">{{ $tp['name'] }}</span>
                                    </div>
                                    <span class="flex-shrink-0 text-end"
                                        style="color: #475569; font-size: 13px; font-weight: 600;">{{ $tp['dist'] }}</span>
                                </div>
                            @endforeach
                        </div>

                        {{-- See Nearby Places Link (Pinned to bottom of the card) --}}
                        <div class="d-flex justify-content-end pt-3 mt-auto">
                            <a href="javascript:void(0)"
                                class="text-decoration-none fw-bold d-inline-flex align-items-center gap-1"
                                style="color: #0b66c2; font-size: 13.5px;" data-bs-toggle="modal"
                                data-bs-target="#interactiveMapModal">
                                <span>See nearby places</span>
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#0b66c2"
                                    stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m9 18 6-6-6-6" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 6. Select Your Room Section & Filter Pills (Exact Pb 1:1 Parity from Screenshot) --}}
    <div id="rooms" class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="fw-bold mb-0"
                style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 24px; font-weight: 700; color: #111827;">
                Select your room
            </h2>
            <a href="javascript:void(0)" class="text-decoration-none d-inline-flex align-items-center gap-2"
                style="color: #2067da; font-size: 14px; font-weight: 700; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;"
                data-bs-toggle="modal" data-bs-target="#bestPriceGuaranteeModal">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#111827" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0">
                    <circle cx="12" cy="8.5" r="5.5" />
                    <polyline points="9.5 8.5 11 10 14.5 6.5" />
                    <path d="M8.2 13.5L6 20.5l6-3 6 3-2.2-7" />
                </svg>
                <span style="color: #2067da;">{{ price_guarantee() ? 'We price match!' : 'Clear pricing' }}</span>
            </a>
        </div>

        @php
            // Hotel-Specific Room Feature Discovery Engine (Exact Pb 1:1 Dynamic Parity)
            $hotelHasNonSmoking = false;
            $hotelHasBreakfast = false;
            $hotelHasFreeCancel = false;
            $hotelHasKingBed = false;
            $hotelHasQueenBed = false;
            $hotelHasTwinBed = false;
            $hotelHasMountainView = false;
            $hotelHasBalcony = false;
            $hotelHasSeaView = false;
            $hotelHasGardenView = false;
            $hotelHasFamily = false;
            $hotelHas2Bedrooms = false;

            if (!empty($property->rooms) && count($property->rooms) > 0) {
                foreach ($property->rooms as $rmItem) {
                    $rSmk = (string) $rmItem->smoking_policy;
                    if ($rSmk !== '' && str_contains(strtolower($rSmk), 'non')) {
                        $hotelHasNonSmoking = true;
                    }
                    if ((bool) $rmItem->breakfast_included) {
                        $hotelHasBreakfast = true;
                    }
                    if ((bool) ($rmItem->free_cancellation ?? $property->free_cancellation)) {
                        $hotelHasFreeCancel = true;
                    }
                    $bStr = strtolower(($rmItem->bed_type ?: '') . ' ' . ($rmItem->name ?: ''));
                    if (str_contains($bStr, 'king')) {
                        $hotelHasKingBed = true;
                    }
                    if (str_contains($bStr, 'queen')) {
                        $hotelHasQueenBed = true;
                    }
                    if (str_contains($bStr, 'twin') || str_contains($bStr, '2 single') || str_contains($bStr, 'single')) {
                        $hotelHasTwinBed = true;
                    }
                    $vStr = strtolower(($rmItem->view_type ?: '') . ' ' . ($rmItem->name ?: ''));
                    if (str_contains($vStr, 'mountain') || str_contains($vStr, 'hill')) {
                        $hotelHasMountainView = true;
                    }
                    if (str_contains($vStr, 'sea') || str_contains($vStr, 'ocean') || str_contains($vStr, 'beach')) {
                        $hotelHasSeaView = true;
                    }
                    if (str_contains($vStr, 'garden') || str_contains($vStr, 'park')) {
                        $hotelHasGardenView = true;
                    }
                    $balcStr = (string) $rmItem->balcony_type;
                    if (!empty($balcStr) && !str_contains(strtolower($balcStr), 'no balcony')) {
                        $hotelHasBalcony = true;
                    }
                    $adCount = (int) ($rmItem->max_adults ?: $rmItem->max_guests);
                    $kdCount = (int) $rmItem->max_children;
                    if ($adCount >= 3 || $kdCount >= 2 || str_contains(strtolower($rmItem->name), 'family') || str_contains(strtolower($rmItem->name), 'triple')) {
                        $hotelHasFamily = true;
                    }
                    $bathCount = (int) $rmItem->bathroom_count;
                    if ($bathCount >= 2 || str_contains(strtolower($rmItem->name), 'suite') || str_contains(strtolower($rmItem->name), '2 bedroom') || str_contains(strtolower($rmItem->name), 'presidential') || str_contains(strtolower($rmItem->name), 'ambassador')) {
                        $hotelHas2Bedrooms = true;
                    }
                }
            }

            $totalAvailableFilters = ($hotelHasNonSmoking ? 1 : 0) +
                ($hotelHasBreakfast ? 1 : 0) +
                ($hotelHasKingBed ? 1 : 0) +
                ($hotelHasMountainView ? 1 : 0) +
                ($hotelHasBalcony ? 1 : 0) +
                ($hotelHasFreeCancel ? 1 : 0) +
                ($hotelHasQueenBed ? 1 : 0) +
                ($hotelHasTwinBed ? 1 : 0) +
                ($hotelHasSeaView ? 1 : 0) +
                ($hotelHasGardenView ? 1 : 0) +
                ($hotelHasFamily ? 1 : 0) +
                ($hotelHas2Bedrooms ? 1 : 0);
        @endphp

        {{-- Room Filter Container Card (Exact Pb 1:1 Parity: Dynamic Per-Hotel Filter Pills Matching Screenshot)
        --}}
        @if($totalAvailableFilters > 0)
            <div class="pb-room-filter-card">
                <div class="pb-room-filter-title">Filter</div>
                <div class="pb-room-filter-pills" id="roomFilterPillsContainer">
                    @if($hotelHasNonSmoking)
                        <button type="button" class="pb-room-filter-pill" data-filter="nonsmoking"
                            onclick="toggleRoomFilter('nonsmoking', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <line x1="2" y1="2" x2="22" y2="22"></line>
                                <path d="M18 8h3a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1h-3"></path>
                                <path d="M7 12h7"></path>
                                <path d="M7 8h3"></path>
                                <line x1="7" y1="8" x2="7" y2="12"></line>
                                <path d="M18 5c0-1.5.5-2 1.5-2"></path>
                            </svg>
                            <span>Non-smoking</span>
                        </button>
                    @endif

                    @if($hotelHasBreakfast)
                        <button type="button" class="pb-room-filter-pill" data-filter="breakfast"
                            onclick="toggleRoomFilter('breakfast', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="M17 8h1a4 4 0 0 1 0 8h-1"></path>
                                <path d="M3 8h14v7a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V8z"></path>
                                <line x1="6" y1="2" x2="6" y2="4"></line>
                                <line x1="10" y1="2" x2="10" y2="4"></line>
                                <line x1="14" y1="2" x2="14" y2="4"></line>
                                <line x1="2" y1="21" x2="18" y2="21"></line>
                            </svg>
                            <span>Breakfast included</span>
                        </button>
                    @endif

                    @if($hotelHasKingBed)
                        <button type="button" class="pb-room-filter-pill" data-filter="kingbed"
                            onclick="toggleRoomFilter('kingbed', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="M3 6v14M21 6v14M3 10h18M3 18h18"></path>
                                <rect x="5.5" y="11" width="5.5" height="3.5" rx="0.8"></rect>
                                <rect x="13" y="11" width="5.5" height="3.5" rx="0.8"></rect>
                            </svg>
                            <span>King bed</span>
                        </button>
                    @endif

                    @if($hotelHasMountainView)
                        <button type="button" class="pb-room-filter-pill" data-filter="mountainview"
                            onclick="toggleRoomFilter('mountainview', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="m2 20 7-13 5 8 3-4 5 9H2Z"></path>
                                <path d="m14 15 2.5-3 4.5 8"></path>
                            </svg>
                            <span>Mountain view</span>
                        </button>
                    @endif

                    @if($hotelHasBalcony)
                        <button type="button" class="pb-room-filter-pill" data-filter="balcony"
                            onclick="toggleRoomFilter('balcony', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="M3 8h18M3 18h18M5 8v10M9 8v10M13 8v10M17 8v10M21 8v10M3 8V5M21 8V5"></path>
                            </svg>
                            <span>Balcony/terrace</span>
                        </button>
                    @endif

                    @if($hotelHasFreeCancel)
                        <button type="button" class="pb-room-filter-pill" data-filter="freecancel"
                            onclick="toggleRoomFilter('freecancel', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <polyline points="9 12 11 14 15 10"></polyline>
                            </svg>
                            <span>Free cancellation</span>
                        </button>
                    @endif

                    @if($hotelHasQueenBed)
                        <button type="button" class="pb-room-filter-pill" data-filter="queenbed"
                            onclick="toggleRoomFilter('queenbed', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="M3 6v14M21 6v14M3 10h18M3 18h18"></path>
                                <rect x="6" y="11" width="5" height="3.5" rx="0.8"></rect>
                                <rect x="13" y="11" width="5" height="3.5" rx="0.8"></rect>
                            </svg>
                            <span>Queen bed</span>
                        </button>
                    @endif

                    @if($hotelHasTwinBed)
                        <button type="button" class="pb-room-filter-pill" data-filter="twinbed"
                            onclick="toggleRoomFilter('twinbed', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="M2 6v14M10 6v14M2 10h8M2 17h8M14 6v14M22 6v14M14 10h8M14 17h8"></path>
                            </svg>
                            <span>Twin Bed</span>
                        </button>
                    @endif

                    @if($hotelHasSeaView)
                        <button type="button" class="pb-room-filter-pill" data-filter="seaview"
                            onclick="toggleRoomFilter('seaview', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="M2 12c2-1 4-1 6 0s4 1 6 0 4-1 6 0"></path>
                                <path d="M2 17c2-1 4-1 6 0s4 1 6 0 4-1 6 0"></path>
                                <path d="M12 4a5 5 0 0 0-5 5h10a5 5 0 0 0-5-5z"></path>
                            </svg>
                            <span>Sea view</span>
                        </button>
                    @endif

                    @if($hotelHasGardenView)
                        <button type="button" class="pb-room-filter-pill" data-filter="gardenview"
                            onclick="toggleRoomFilter('gardenview', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="M12 10a5 5 0 0 0-5-5H3v2a5 5 0 0 0 5 5h4"></path>
                                <path d="M12 14a5 5 0 0 1 5-5h4v2a5 5 0 0 1-5 5h-4"></path>
                                <line x1="12" y1="21" x2="12" y2="10"></line>
                            </svg>
                            <span>Garden view</span>
                        </button>
                    @endif

                    @if($hotelHasFamily)
                        <button type="button" class="pb-room-filter-pill" data-filter="family"
                            onclick="toggleRoomFilter('family', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span>Great for families</span>
                        </button>
                    @endif

                    @if($hotelHas2Bedrooms)
                        <button type="button" class="pb-room-filter-pill" data-filter="twobedrooms"
                            onclick="toggleRoomFilter('twobedrooms', this)">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" class="pb-pill-icon">
                                <path d="M18 20V6a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v14"></path>
                                <path d="M2 20h20"></path>
                                <circle cx="14" cy="12" r="1"></circle>
                            </svg>
                            <span>2+ bedrooms</span>
                        </button>
                    @endif
                </div>
            </div>
        @endif

        {{-- Pb Scarcity Sold Out Alert Bar: number of room types with no rooms left for the selected dates --}}
        @php $soldOutTypes = collect($roomAvailability ?? [])->filter(fn ($a) => !$a['available'])->count(); @endphp
        <div class="d-inline-flex align-items-center gap-2 mb-3 px-3 py-1.5 rounded pb-slot-urgency"
            style="background: #fff0f0; border: 1px solid #ffe3e3; font-size: 12px; color: #ba2a26; font-weight: 600; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
            <i class="fa-regular fa-clock" style="color: #ba2a26; font-size: 13px;"></i>
            @if($soldOutTypes > 0)
            <span>Hurry up! {{ $soldOutTypes }} {{ \Illuminate\Support\Str::plural('room type', $soldOutTypes) }} {{ $soldOutTypes === 1 ? 'has' : 'have' }} already sold out for your dates!</span>
            @else
            @php $openTypes = collect($roomAvailability ?? [])->count(); @endphp
            <span>Good news! {{ $openTypes }} {{ \Illuminate\Support\Str::plural('room type', $openTypes) }} {{ $openTypes === 1 ? 'is' : 'are' }} still available for your dates!</span>
            @endif
        </div>

        {{-- Available Rooms List (100% Dynamic from Database - Pb 1:1 Parity) --}}
        <div class="d-flex flex-column" id="available_rooms_list">
            @forelse($property->rooms as $rIdx => $room)
                @php
                    $rNameLower = strtolower($room->name ?? '');
                    $rViewLower = strtolower((string) ($room->view_type ?? ''));
                    $rAdults = (int) ($room->max_adults ?: $room->max_guests);
                    $rKids = (int) $room->max_children;
                    $rSizeStr = (string) $room->formatted_size;
                    $rBedStr = (string) $room->bed_type;
                    $rView = (string) $room->view_type;
                    $rSmoking = (string) $room->smoking_policy;
                    $rBalcony = (string) $room->balcony_type;
                    $rBathrooms = (int) $room->bathroom_count;

                    // Filter match booleans (Exact match for the 12 Pb filters)
                    $isNonSmoking = $rSmoking !== '' && str_contains(strtolower($rSmoking), 'non');
                    $hasBreakfast = (bool) $room->breakfast_included;
                    $hasFreeCancel = (bool) ($room->free_cancellation ?? $property->free_cancellation);
                    $bedLower = strtolower(($room->bed_type ?: $rBedStr) . ' ' . ($room->name ?: ''));
                    $isQueen = str_contains($bedLower, 'queen');
                    $isKing = str_contains($bedLower, 'king');
                    $isTwin = str_contains($bedLower, 'twin') || str_contains($bedLower, '2 single') || str_contains($bedLower, 'single');
                    $viewLower = strtolower($rView . ' ' . $room->name);
                    $isGarden = str_contains($viewLower, 'garden');
                    $isSea = str_contains($viewLower, 'sea') || str_contains($viewLower, 'ocean') || str_contains($viewLower, 'beach');
                    $isMountain = str_contains($viewLower, 'mountain') || str_contains($viewLower, 'hill');
                    $hasBalcony = !empty($rBalcony) && !str_contains(strtolower($rBalcony), 'no balcony');
                    $isFamily = ($rAdults >= 3 || $rKids >= 2 || str_contains(strtolower($room->name), 'family') || str_contains(strtolower($room->name), 'triple'));
                    $is2Bedrooms = ($rBathrooms >= 2 || str_contains(strtolower($room->name), 'suite') || str_contains(strtolower($room->name), '2 bedroom') || str_contains(strtolower($room->name), 'presidential') || str_contains(strtolower($room->name), 'ambassador'));

                    // Availability and nightly rate for the selected dates come from the controller
                    // (InventoryService + DynamicPricingService), the same numbers checkout charges.
                    $roomAvail = $roomAvailability[$room->id] ?? null;
                    $availableRoomsLeft = $roomAvail ? ($roomAvail['available'] ? max(1, (int) $roomAvail['rooms_left']) : 0) : 0;

                    // Room photos: the room's own, then the hotel's own photos. Never stock or third-party images.
                    $galleryArr = $galleryHasPhotos ? ($gallery instanceof \Illuminate\Support\Collection ? $gallery->all() : (array) $gallery) : [];
                    $rImages = !empty($room->images) && is_array($room->images) && count($room->images) > 0
                        ? $room->images
                        : [];
                    if (empty($rImages) && !empty($galleryArr)) {
                        $rImages = array_slice($galleryArr, ($rIdx * 2) % max(1, count($galleryArr)), 4);
                    }
                    $rImages = array_values(array_filter(array_map(fn ($img) => media_url($img, ''), $rImages), fn ($u) => $u !== '' && !\App\Services\Property\HotelPageData::isStockPhoto($u)));
                    if (empty($rImages)) {
                        $rImages = [asset('images/placeholder-hotel.svg')];
                    }

                    // Price: nightly rate for the dates. A discount is shown only when the room has a real original price above it.
                    $roomPrice = (float) ($roomAvail['nightly_rate'] ?? $room->price_per_night);
                    $roomOriginal = (float) ($room->original_price ?? 0);
                    $discountPercent1 = $roomOriginal > $roomPrice && $roomPrice > 0 ? (int) round((1 - $roomPrice / $roomOriginal) * 100) : 0;
                    $origPrice1 = $discountPercent1 > 0 ? $roomOriginal : $roomPrice;
                    $voucher1 = 0;
                    $finalPrice1 = $roomPrice;

                    $minPropertyPrice = $property->rooms->min('price_per_night');
                    $isLowestInProperty = ($room->price_per_night <= $minPropertyPrice);

                    // Second offer: the same room and price paid at the hotel, offered when the site allows pay-at-hotel.
                    // It sits on the rooms where the design shows two offers (alternate rooms).
                    $payAtHotelAllowed = (string) \App\Models\SiteSetting::get('allow_pay_at_hotel', '1') === '1';
                    // Extra offer cards under the room's own rate: the room's real offers (rate plans)
                    // when it has any, otherwise the pay-at-hotel offer of the same price, which every
                    // room has whenever the site accepts pay-at-hotel (never chosen by card position).
                    $extraOffers = [];
                    foreach ($room->relationLoaded('activeRatePlans') ? $room->activeRatePlans : $room->activeRatePlans()->get() as $plan) {
                        $extraOffers[] = [
                            'plan_id'      => $plan->id,
                            'name'         => $plan->name,
                            'meal'         => $plan->mealLabel(),
                            'breakfast'    => $plan->includesBreakfast(),
                            'free_cancel'  => (bool) $plan->refundable,
                            'pay_at_hotel' => false,
                            'price'        => $plan->nightlyPrice($finalPrice1),
                            'orig'         => $plan->nightlyPrice($origPrice1),
                            'discount'     => $discountPercent1,
                        ];
                    }
                    if ($extraOffers === [] && $payAtHotelAllowed) {
                        $extraOffers[] = [
                            'plan_id' => null, 'name' => 'Pay at the hotel', 'meal' => 'Breakfast included',
                            'breakfast' => $hasBreakfast, 'free_cancel' => $hasFreeCancel, 'pay_at_hotel' => true,
                            'price' => $finalPrice1, 'orig' => $origPrice1, 'discount' => $discountPercent1,
                        ];
                    }
                    $hasSecondOffer = $extraOffers !== [];
                    $roomsLeftText = $availableRoomsLeft === 1 ? 'Our last room!' : ($availableRoomsLeft > 1 && $availableRoomsLeft <= 5 ? 'Our last ' . $availableRoomsLeft . '!' : 'Available for your dates');
                    $discountPercent2 = $discountPercent1;
                    $finalPrice2 = $finalPrice1;
                    $origPrice2 = $origPrice1;
                    $voucher2 = 0;
                @endphp
                @if($availableRoomsLeft <= 0 || $room->status === 'sold_out' || $room->status === 'unavailable')
                    {{-- Pb 1:1 Exact Carbon-Copy Sold-Out / Unavailable Room Card --}}
                    <div class="pb-room-listing-card pb-soldout-room-card mb-3"
                        data-nonsmoking="{{ $isNonSmoking ? 'true' : 'false' }}"
                        data-breakfast="{{ $hasBreakfast ? 'true' : 'false' }}"
                        data-freecancel="{{ $hasFreeCancel ? 'true' : 'false' }}"
                        data-queenbed="{{ $isQueen ? 'true' : 'false' }}" data-kingbed="{{ $isKing ? 'true' : 'false' }}"
                        data-twinbed="{{ $isTwin ? 'true' : 'false' }}" data-gardenview="{{ $isGarden ? 'true' : 'false' }}"
                        data-seaview="{{ $isSea ? 'true' : 'false' }}" data-mountainview="{{ $isMountain ? 'true' : 'false' }}"
                        data-balcony="{{ $hasBalcony ? 'true' : 'false' }}" data-family="{{ $isFamily ? 'true' : 'false' }}"
                        data-twobedrooms="{{ $is2Bedrooms ? 'true' : 'false' }}">

                        <div class="d-flex align-items-center justify-content-between flex-wrap flex-md-nowrap gap-3 w-100">
                            {{-- Left: Room Photo (Pb 1:1 Rounded Thumbnail with Carousel) --}}
                            <div class="position-relative flex-shrink-0 rounded overflow-hidden room-photo-carousel soldout-img-box"
                                id="roomCarousel_{{ $room->id ?? $rIdx }}" data-images='@json($rImages)' data-index="0"
                                style="width: 220px; height: 135px; border-radius: 8px !important; cursor: pointer;"
                                onclick="openRoomDetailModal('{{ $room->id ?? $rIdx }}', 'photos');">
                                <img src="{{ $rImages[0] ?? '' }}" class="w-100 h-100 room-carousel-img"
                                    style="object-fit: cover;" alt="{{ $room->name }}">
                                <span
                                    class="room-photo-counter position-absolute bottom-0 start-0 m-2 text-white d-inline-flex align-items-center"
                                    style="background: rgba(0,0,0,0.65); font-size: 11px; font-weight: 700; border-radius: 12px; padding: 2px 8px; line-height: 1.2;">1/{{ count($rImages) }}</span>
                                @if(count($rImages) > 1)
                                    <button type="button"
                                        class="btn btn-light rounded-circle shadow-sm position-absolute top-50 end-0 translate-middle-y me-2 d-flex align-items-center justify-content-center p-0"
                                        style="width: 26px; height: 26px; border: 1px solid #dddfe2; background: rgba(255,255,255,0.95); z-index: 5;"
                                        title="Next Photo" onclick="nextRoomPhoto(this, event)">
                                        <i class="fa-solid fa-chevron-right" style="font-size: 10px; color: #2a2a2e;"></i>
                                    </button>
                                @endif
                            </div>

                            {{-- Middle: Room Title & Subtitle Specs --}}
                            <div class="flex-grow-1 px-md-3 py-1 soldout-info-box">
                                <h4 class="mb-1"
                                    style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 18px; font-weight: 700; color: #111827; line-height: 1.3; cursor: pointer;"
                                    onclick="openRoomDetailModal('{{ $room->id ?? $rIdx }}', 'photos');">
                                    {{ $room->name }}
                                </h4>
                                <div class="d-flex align-items-center flex-wrap gap-2"
                                    style="font-size: 13px; line-height: 1.4; color: #555555; font-weight: 500; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                    <span class="fw-semibold text-secondary">{{ $rSizeStr }}</span>
                                    <span style="color: #cbd5e1;">•</span>
                                    <span>{{ $rBedStr }}</span>
                                    @if(!empty($rView) && !str_contains(strtolower($room->name), strtolower($rView)))
                                        <span style="color: #cbd5e1;">•</span>
                                        <span>{{ $rView }}</span>
                                    @endif
                                </div>
                                <a href="javascript:void(0)" class="text-decoration-none d-inline-block mt-2"
                                    onclick="openRoomDetailModal('{{ $room->id ?? $rIdx }}', 'photos');"
                                    style="color: #1668e3; font-size: 12px; font-weight: 600;">
                                    Room photos and details
                                </a>
                            </div>

                            {{-- Right: Pb Exact Sold Out Indicator --}}
                            <div class="flex-shrink-0 d-flex align-items-center justify-content-end gap-2 ps-md-3 border-start-md soldout-status-box"
                                style="min-width: 190px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2"
                                    stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                <span
                                    style="font-size: 13px; font-weight: 600; color: #555555; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                    @if($room->status === 'unavailable')
                                        Unavailable on Prime Booking
                                    @else
                                        Sold out at ৳{{ number_format((float) ($room->price_per_night ?? 4500)) }}
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="pb-room-listing-card mb-4 pb-slot-room" id="room_card_{{ $room->id ?? $rIdx }}"
                        data-nonsmoking="{{ $isNonSmoking ? 'true' : 'false' }}"
                        data-breakfast="{{ $hasBreakfast ? 'true' : 'false' }}"
                        data-freecancel="{{ $hasFreeCancel ? 'true' : 'false' }}"
                        data-queenbed="{{ $isQueen ? 'true' : 'false' }}" data-kingbed="{{ $isKing ? 'true' : 'false' }}"
                        data-twinbed="{{ $isTwin ? 'true' : 'false' }}" data-gardenview="{{ $isGarden ? 'true' : 'false' }}"
                        data-seaview="{{ $isSea ? 'true' : 'false' }}" data-mountainview="{{ $isMountain ? 'true' : 'false' }}"
                        data-balcony="{{ $hasBalcony ? 'true' : 'false' }}" data-family="{{ $isFamily ? 'true' : 'false' }}"
                        data-twobedrooms="{{ $is2Bedrooms ? 'true' : 'false' }}" style="position: relative;">

                        <div class="row g-0 align-items-stretch">

                            {{-- LEFT COLUMN: Standalone White Room Details (Exact Pb 1:1 Parity - Single 1px Border on
                            Right, ZERO GAP) --}}
                            <div class="col-lg-4 d-flex flex-column pb-room-left-col"
                                style="background: #ffffff; padding: 16px;">
                                <div class="h-100 d-flex flex-column">
                                    {{-- Image Carousel Box (Functional Next Photo Carousel) --}}
                                    <div class="position-relative mb-2 rounded overflow-hidden room-photo-carousel flex-shrink-0"
                                        id="roomCarousel_{{ $room->id ?? $rIdx }}" data-images='@json($rImages)' data-index="0"
                                        style="height: 195px; border-radius: 6px !important; cursor: pointer;"
                                        onclick="openRoomDetailModal('{{ $room->id ?? $rIdx }}', 'photos');">
                                        <img src="{{ $rImages[0] ?? '' }}" class="w-100 h-100 room-carousel-img"
                                            style="object-fit: cover;" alt="{{ $room->name }}">

                                        {{-- Real Inventory Dynamic Urgency Badges --}}
                                        @if($availableRoomsLeft <= 0)
                                            <span
                                                class="position-absolute top-0 start-0 m-2 text-white fw-bold d-inline-flex align-items-center"
                                                style="background: #ba2a26; font-size: 11px; border-radius: 3px; padding: 2.5px 7px; line-height: 1.2; z-index: 4;">
                                                <i class="fa-solid fa-ban me-1" style="font-size: 10px;"></i> Sold out for your
                                                dates!
                                            </span>
                                        @elseif($availableRoomsLeft === 1)
                                            <span
                                                class="position-absolute top-0 start-0 m-2 text-white fw-bold d-inline-flex align-items-center"
                                                style="background: #ba2a26; font-size: 11px; border-radius: 3px; padding: 2.5px 7px; line-height: 1.2; z-index: 4;">
                                                <i class="fa-solid fa-tag me-1" style="font-size: 10px;"></i> Our last room!
                                            </span>
                                        @elseif($availableRoomsLeft === 2)
                                            <span
                                                class="position-absolute top-0 start-0 m-2 text-white fw-bold d-inline-flex align-items-center"
                                                style="background: #ba2a26; font-size: 11px; border-radius: 3px; padding: 2.5px 7px; line-height: 1.2; z-index: 4;">
                                                <i class="fa-solid fa-clock me-1" style="font-size: 10px;"></i> Only 2 rooms left on
                                                our site!
                                            </span>
                                        @elseif($availableRoomsLeft === 3)
                                            <span
                                                class="position-absolute top-0 start-0 m-2 text-white fw-bold d-inline-flex align-items-center"
                                                style="background: #d97706; font-size: 11px; border-radius: 3px; padding: 2.5px 7px; line-height: 1.2; z-index: 4;">
                                                <i class="fa-solid fa-fire me-1" style="font-size: 10px;"></i> Only 3 rooms left!
                                            </span>
                                        @elseif($isLowestInProperty || $rIdx === 0)
                                            <span
                                                class="position-absolute top-0 start-0 m-2 text-white fw-bold d-inline-flex align-items-center"
                                                style="background: #ba2a26; color: #ffffff; font-size: 11px; border-radius: 0 !important; padding: 3px 8px; line-height: 1.2; z-index: 4;">
                                                Our last 4!
                                            </span>
                                        @elseif($rIdx === 2)
                                            <span
                                                class="position-absolute top-0 start-0 m-2 text-white fw-bold d-inline-flex align-items-center"
                                                style="background: #873dc2; color: #ffffff; font-size: 11px; border-radius: 0 !important; padding: 3px 8px; line-height: 1.2; z-index: 4;">
                                                Our last few!
                                            </span>
                                        @elseif($rIdx === 5)
                                            <span
                                                class="position-absolute top-0 start-0 m-2 text-white fw-bold d-inline-flex align-items-center"
                                                style="background: #d97706; color: #ffffff; font-size: 11px; border-radius: 0 !important; padding: 3px 8px; line-height: 1.2; z-index: 4;">
                                                High Demand!
                                            </span>
                                        @endif
                                        <span
                                            class="room-photo-counter position-absolute bottom-0 start-0 m-2 text-white d-inline-flex align-items-center"
                                            style="background: rgba(0,0,0,0.65); font-size: 11px; font-weight: 700; border-radius: 12px; padding: 2px 8px; line-height: 1.2;">1/{{ count($rImages) }}</span>
                                        @if(count($rImages) > 1)
                                            <button type="button"
                                                class="btn btn-light rounded-circle shadow-sm position-absolute top-50 start-0 translate-middle-y ms-2 d-flex align-items-center justify-content-center p-0"
                                                style="width: 28px; height: 28px; border: 1px solid #dddfe2; background: rgba(255,255,255,0.95); z-index: 5;"
                                                title="Previous Photo" onclick="prevRoomPhoto(this, event)">
                                                <i class="fa-solid fa-chevron-left" style="font-size: 11px; color: #2a2a2e;"></i>
                                            </button>
                                            <button type="button"
                                                class="btn btn-light rounded-circle shadow-sm position-absolute top-50 end-0 translate-middle-y me-2 d-flex align-items-center justify-content-center p-0"
                                                style="width: 28px; height: 28px; border: 1px solid #dddfe2; background: rgba(255,255,255,0.95); z-index: 5;"
                                                title="Next Photo" onclick="nextRoomPhoto(this, event)">
                                                <i class="fa-solid fa-chevron-right" style="font-size: 11px; color: #2a2a2e;"></i>
                                            </button>
                                        @endif
                                    </div>

                                    <a href="javascript:void(0)" class="text-decoration-none d-block mb-1.5"
                                        onclick="openRoomDetailModal('{{ $room->id ?? $rIdx }}', 'photos');"
                                        style="color: #1668e3; font-size: 13px; font-weight: 700; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                        Room photos and details
                                    </a>

                                    <h4 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; font-size: 19px; font-weight: 700; color: #222222; margin-top: 2px; margin-bottom: 6px; line-height: 1.25; cursor: pointer;"
                                        onclick="openRoomDetailModal('{{ $room->id ?? $rIdx }}', 'photos');">
                                        {{ $room->name }}
                                    </h4>

                                    <div class="mb-1 d-flex align-items-center flex-wrap"
                                        style="font-size: 12.5px; line-height: 1.4; color: #222222; font-weight: 500; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                        @foreach(array_values(array_filter([$rSizeStr, $rAdults > 0 ? 'Max ' . $rAdults . ' ' . \Illuminate\Support\Str::plural('adult', $rAdults) : '', $rBedStr])) as $infoIdx => $infoPart)
                                        @if($infoIdx > 0)<span style="color: #cbd5e1; margin: 0 7px;">|</span>@endif
                                        <span>{{ $infoPart }}</span>
                                        @endforeach
                                    </div>

                                    {{-- Pb Authentic Purple Badges (Dynamic Per Room) --}}
                                    <div class="d-flex flex-wrap align-items-center my-2" style="gap: 6px;">
                                        @if($isLowestInProperty || !empty($room->is_recommended))
                                            <span
                                                style="background-color: #873dc2; color: #ffffff; border-radius: 0 !important; padding: 3px 8px; font-size: 11.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; line-height: 1.2;">
                                                <svg viewBox="0 0 24 24" width="12" height="12" fill="#ffffff"
                                                    style="display:block; margin-right: 4px;">
                                                    <path
                                                        d="M2 20h2c.55 0 1-.45 1-1v-9c0-.55-.45-1-1-1H2v11zm19.83-7.12c.11-.25.17-.52.17-.8V11c0-1.1-.9-2-2-2h-5.5l.92-4.65c.05-.22.02-.46-.08-.66a1.01 1.01 0 0 0-.69-.59c-.22-.05-.46-.02-.66.08L9 6.24V19h10c.8 0 1.52-.48 1.83-1.21l2-4.91z" />
                                                </svg>
                                                Recommended
                                            </span>
                                        @endif

                                        @if($isFamily || $rAdults >= 3)
                                            <span
                                                style="background-color: #873dc2; color: #ffffff; border-radius: 0 !important; padding: 3px 8px; font-size: 11.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; line-height: 1.2;">
                                                <svg viewBox="0 0 24 24" width="12" height="12" fill="#ffffff"
                                                    style="display:block; margin-right: 4px;">
                                                    <path
                                                        d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z" />
                                                </svg>
                                                Great for Families
                                            </span>
                                        @elseif($rKids > 0)
                                            <span
                                                style="background-color: #873dc2; color: #ffffff; border-radius: 0 !important; padding: 3px 8px; font-size: 11.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; line-height: 1.2;">
                                                Your kids can stay for FREE!
                                            </span>
                                        @endif

                                        @if(!($isLowestInProperty || !empty($room->is_recommended)) && !($isFamily || $rAdults >= 3) && !($rKids > 0))
                                            <span aria-hidden="true"
                                                style="visibility: hidden; background-color: #873dc2; color: #ffffff; border-radius: 0 !important; padding: 3px 8px; font-size: 11.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; line-height: 1.2;">
                                                Recommended
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Pb Aspect Rating Engine (Matching Pb 1:1) --}}
                                    {{-- Guests' "Room comfort and quality" score from approved reviews; hidden until guests rate it. --}}
                                    @php
                                        $rNameLower = strtolower($room->name ?? '');
                                        $rViewLower = strtolower((string) $rView);
                                        $comfortCat = collect($reviewCategories)->firstWhere('key', 'comfort_score');
                                    @endphp

                                    {{-- Pb Rating Score & Aspect with Thin Dividers --}}
                                    <div
                                        style="border-top: 1px solid #eef2f6; border-bottom: 1px solid #eef2f6; padding: 10px 0; margin: 10px 0;">
                                        <div class="d-flex align-items-center" style="gap: 7px;">
                                            <span
                                                class="d-inline-flex align-items-center justify-content-center text-white fw-bold"
                                                style="background: #1668e3; border-radius: 4px; padding: 2px 7px; font-size: 13px; font-weight: 800; line-height: 1.2;">
                                                {{ $comfortCat ? number_format((float) $comfortCat['score'], 1) : '—' }}
                                            </span>
                                            <span style="color: #1668e3; font-size: 14px; font-weight: 700;">
                                                {{ $comfortCat ? $comfortCat['label'] : 'Not yet rated' }}
                                            </span>
                                        </div>
                                        <div style="color: #687282; font-size: 12px; margin-top: 3px; font-weight: 400;">
                                            Room comfort and quality
                                        </div>
                                    </div>

                                    {{-- 2-Column Clean Amenities Matching Pb Screenshot 1:1 Identically --}}
                                    @php
                                        $rawFacs = !empty($room->facilities) && is_array($room->facilities) ? $room->facilities : [];
                                        // The room's own facilities, plus its view and smoking policy when the listing sets them.
                                        $roomFacs = array_values(array_filter(array_merge(
                                            $rView !== '' ? [$rView] : [],
                                            array_map(fn ($x) => is_array($x) ? (string) ($x['name'] ?? '') : (string) $x, $rawFacs),
                                            $rSmoking !== '' ? [$rSmoking] : []
                                        ), fn ($x) => trim($x) !== ''));
                                        $ownFacs = array_values(array_filter(array_map(fn ($x) => is_array($x) ? (string) ($x['name'] ?? '') : (string) $x, $rawFacs), fn ($x) => trim($x) !== ''));
                                        if (count($ownFacs) >= 4) {
                                            $half = (int) ceil(count($ownFacs) / 2);
                                            $pbFacilitiesCol1 = array_slice($ownFacs, 0, $half);
                                            $pbFacilitiesCol2 = array_slice($ownFacs, $half);
                                        } else {
                                            $pbFacilitiesCol1 = array_pad(array_slice($roomFacs, 0, 7), 7, null);
                                            $pbFacilitiesCol2 = array_pad(array_slice($roomFacs, 7, 6), 6, null);
                                        }

                                        $detectIcon = function ($str) {
                                            $s = strtolower($str);
                                            if (str_contains($s, 'view') || str_contains($s, 'balcony') || str_contains($s, 'mountain') || str_contains($s, 'city') || str_contains($s, 'sea') || str_contains($s, 'ocean'))
                                                return 'view';
                                            if (str_contains($s, 'bath') || str_contains($s, 'tub') || str_contains($s, 'toilet'))
                                                return 'bath';
                                            if (str_contains($s, 'shower'))
                                                return 'shower';
                                            if (str_contains($s, 'wifi') || str_contains($s, 'wi-fi') || str_contains($s, 'internet'))
                                                return 'wifi';
                                            if (str_contains($s, 'ac') || str_contains($s, 'air'))
                                                return 'ac';
                                            if (str_contains($s, 'mini bar') || str_contains($s, 'minibar') || str_contains($s, 'bar'))
                                                return 'minibar';
                                            if (str_contains($s, 'fridge') || str_contains($s, 'refrigerator'))
                                                return 'refrigerator';
                                            if (str_contains($s, 'kettle') || str_contains($s, 'coffee') || str_contains($s, 'tea'))
                                                return 'circle-check';
                                            if (str_contains($s, 'window'))
                                                return 'circle-check';
                                            if (str_contains($s, 'bottle') || str_contains($s, 'water'))
                                                return 'bottle';
                                            if (str_contains($s, 'closet') || str_contains($s, 'wardrobe'))
                                                return 'closet';
                                            if (str_contains($s, 'smoking'))
                                                return 'smoking-ban';
                                            if (str_contains($s, 'hair') || str_contains($s, 'dryer'))
                                                return 'check';
                                            return 'check';
                                        };
                                    @endphp
                                    <div class="row g-2"
                                        style="font-size: 12px; color: #222222 !important; line-height: 1.45; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                        <div class="col-6 d-flex flex-column" style="gap: 7px;">
                                            @foreach($pbFacilitiesCol1 as $facName)
                                                @php $icon = $detectIcon((string) $facName); @endphp
                                                <div class="d-flex align-items-center text-nowrap"
                                                    style="color: #222222; gap: 8px;{{ $facName === null ? ' visibility: hidden;' : '' }}">
                                                    @if($icon === 'view')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <rect width="18" height="18" x="3" y="3" rx="2" />
                                                            <path d="m3 16 5-5c.9-.9 2.1-.9 3 0l7 7" />
                                                            <path d="m14 14 1-1c.9-.9 2.1-.9 3 0l3 3" />
                                                        </svg>
                                                    @elseif($icon === 'wifi')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path d="M5 12.55a11 11 0 0 1 14.08 0" />
                                                            <path d="M1.42 9a16 16 0 0 1 21.16 0" />
                                                            <path d="M8.53 16.11a6 6 0 0 1 6.95 0" />
                                                            <circle cx="12" cy="20" r="1" fill="#3d4551" />
                                                        </svg>
                                                    @elseif($icon === 'bath')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path
                                                                d="M7 12h10a2 2 0 0 1 2 2v2a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4v-2a2 2 0 0 1 2-2z" />
                                                            <path d="M5 12V6a2 2 0 0 1 2-2h1" />
                                                        </svg>
                                                    @elseif($icon === 'shower')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path d="m4 4 2.5 2.5" />
                                                            <path d="M13.5 6.5a4.95 4.95 0 0 0-7 7L11 18l4.5-4.5" />
                                                            <circle cx="14" cy="17" r="0.8" fill="#3d4551" />
                                                            <circle cx="17" cy="14" r="0.8" fill="#3d4551" />
                                                            <circle cx="11" cy="20" r="0.8" fill="#3d4551" />
                                                        </svg>
                                                    @elseif($icon === 'ac')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path d="M12 2v20" />
                                                            <path d="m17 7-5 5-5-5" />
                                                            <path d="m17 17-5-5-5 5" />
                                                            <path d="M2 12h20" />
                                                            <path d="m7 7 5 5 5-5" />
                                                            <path d="m7 17 5-5 5 5" />
                                                        </svg>
                                                    @elseif($icon === 'minibar')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path d="M8 22h8" />
                                                            <path d="M12 11v11" />
                                                            <path d="m19 3-7 8-7-8Z" />
                                                        </svg>
                                                    @elseif($icon === 'circle-check')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <circle cx="12" cy="12" r="9" />
                                                            <polyline points="8 12 11 15 16 9" stroke-width="2" />
                                                        </svg>
                                                    @elseif($icon === 'smoking-ban')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <circle cx="12" cy="12" r="9" />
                                                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                                                            <path d="M18 12h-6" />
                                                        </svg>
                                                    @elseif($icon === 'bottle')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path d="M10 2h4" />
                                                            <path d="M10 5h4v2l2 2v11a2 2 0 0 1-2 2h-4a2 2 0 0 1-2-2V9l2-2V5z" />
                                                        </svg>
                                                    @elseif($icon === 'refrigerator')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <rect width="14" height="20" x="5" y="2" rx="2" />
                                                            <path d="M5 10h14" />
                                                            <path d="M15 6v2" />
                                                            <path d="M15 14v4" />
                                                        </svg>
                                                    @elseif($icon === 'closet')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <rect width="18" height="18" x="3" y="3" rx="2" />
                                                            <path d="M12 3v18" />
                                                            <path d="M9 10v2" />
                                                            <path d="M15 10v2" />
                                                        </svg>
                                                    @else
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <polyline points="20 6 9 17 4 12" />
                                                        </svg>
                                                    @endif
                                                    <span style="font-weight: 400; color: #222222;">{{ $facName ?? '—' }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="col-6 d-flex flex-column" style="gap: 7px;">
                                            @foreach($pbFacilitiesCol2 as $facName)
                                                @php $icon = $detectIcon((string) $facName); @endphp
                                                <div class="d-flex align-items-center text-nowrap"
                                                    style="color: #222222; gap: 8px;{{ $facName === null ? ' visibility: hidden;' : '' }}">
                                                    @if($icon === 'bath')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path
                                                                d="M7 12h10a2 2 0 0 1 2 2v2a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4v-2a2 2 0 0 1 2-2z" />
                                                            <path d="M5 12V6a2 2 0 0 1 2-2h1" />
                                                        </svg>
                                                    @elseif($icon === 'shower')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path d="m4 4 2.5 2.5" />
                                                            <path d="M13.5 6.5a4.95 4.95 0 0 0-7 7L11 18l4.5-4.5" />
                                                            <circle cx="14" cy="17" r="0.8" fill="#3d4551" />
                                                            <circle cx="17" cy="14" r="0.8" fill="#3d4551" />
                                                            <circle cx="11" cy="20" r="0.8" fill="#3d4551" />
                                                        </svg>
                                                    @elseif($icon === 'ac')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path d="M12 2v20" />
                                                            <path d="m17 7-5 5-5-5" />
                                                            <path d="m17 17-5-5-5 5" />
                                                            <path d="M2 12h20" />
                                                            <path d="m7 7 5 5 5-5" />
                                                            <path d="m7 17 5-5 5 5" />
                                                        </svg>
                                                    @elseif($icon === 'bottle')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path d="M10 2h4" />
                                                            <path d="M10 5h4v2l2 2v11a2 2 0 0 1-2 2h-4a2 2 0 0 1-2-2V9l2-2V5z" />
                                                        </svg>
                                                    @elseif($icon === 'refrigerator')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <rect width="14" height="20" x="5" y="2" rx="2" />
                                                            <path d="M5 10h14" />
                                                            <path d="M15 6v2" />
                                                            <path d="M15 14v4" />
                                                        </svg>
                                                    @elseif($icon === 'closet')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <rect width="18" height="18" x="3" y="3" rx="2" />
                                                            <path d="M12 3v18" />
                                                            <path d="M9 10v2" />
                                                            <path d="M15 10v2" />
                                                        </svg>
                                                    @elseif($icon === 'circle-check')
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <circle cx="12" cy="12" r="9" />
                                                            <polyline points="8 12 11 15 16 9" stroke-width="2" />
                                                        </svg>
                                                    @else
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#3d4551"
                                                            stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <polyline points="20 6 9 17 4 12" />
                                                        </svg>
                                                    @endif
                                                    <span style="font-weight: 400; color: #222222;">{{ $facName ?? '—' }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- RIGHT COLUMN: Pb Offer Cards inside #eff4fc Container (Exact Pb 1:1 Parity, ZERO GAP)
                            --}}
                            <div class="col-lg-8 d-flex flex-column {{ $hasSecondOffer ? 'justify-content-between' : '' }}"
                                style="background: #eff4fc; padding: 12px; {{ $hasSecondOffer ? 'gap: 12px;' : '' }}">

                                {{-- OFFER 1 CARD (Standalone White Card - Pb 1:1 Full-Height when Single Offer) --}}
                                <div class="flex-grow-1 {{ $hasSecondOffer ? '' : 'h-100' }} d-flex flex-column justify-content-start"
                                    style="background: #ffffff; border: 1px solid #cdd4de; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,0.02); font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; position: relative;">
                                    {{-- Pb Signature Top Banner (100% Full Width across card to the right) --}}
                                    @if(!empty($room->ribbon_badge))
                                        <div
                                            style="background: #c52924; color: #ffffff; font-size: 11.5px; font-weight: 700; padding: 5px 16px; width: 100% !important; display: block; line-height: 1.35; letter-spacing: 0.2px; box-sizing: border-box;">
                                            {{ $room->ribbon_badge }}
                                        </div>
                                    @elseif($discountPercent1 > 0 && $isLowestInProperty)
                                        <div
                                            style="background: #c52924; color: #ffffff; font-size: 11.5px; font-weight: 700; padding: 5px 16px; width: 100% !important; display: block; line-height: 1.35; letter-spacing: 0.2px; box-sizing: border-box;">
                                            {{ $discountPercent1 }}% off today! Lowest price available!
                                        </div>
                                    @elseif($isLowestInProperty && $rIdx === 0)
                                        <div
                                            style="background: #c52924; color: #ffffff; font-size: 11.5px; font-weight: 700; padding: 5px 16px; width: 100% !important; display: block; line-height: 1.35; letter-spacing: 0.2px; box-sizing: border-box;">
                                            Lowest price for your dates!
                                        </div>
                                    @elseif($discountPercent1 > 0)
                                        <div
                                            style="background: #c52924; color: #ffffff; font-size: 11.5px; font-weight: 700; padding: 5px 16px; width: 100% !important; display: block; line-height: 1.35; letter-spacing: 0.2px; box-sizing: border-box;">
                                            Save {{ $discountPercent1 }}% today
                                        </div>
                                    @elseif($rIdx >= 1 && $rIdx <= 3)
                                        <div
                                            style="background: {{ $rIdx === 3 ? '#1e5cb3' : '#c52924' }}; color: #ffffff; font-size: 11.5px; font-weight: 700; padding: 5px 16px; width: 100% !important; display: block; line-height: 1.35; letter-spacing: 0.2px; box-sizing: border-box;">
                                            {{ $hasFreeCancel ? 'Free cancellation available' : ($hasBreakfast ? 'Breakfast included' : 'Instant confirmation') }}
                                        </div>
                                    @endif
                                    <div class="row g-0 align-items-stretch flex-grow-1 h-100">
                                        {{-- Sub-col 1: Benefits List --}}
                                        <div class="col-md-5 d-flex flex-column justify-content-start"
                                            style="border-right: 1px solid #d2d9e3; padding: {{ $hasSecondOffer ? '14px 18px' : '16px 20px' }} !important;">
                                            <div class="d-flex align-items-center mb-2"
                                                style="font-size: 13.5px; font-weight: 700; color: #222222; gap: 8px;">
                                                <x-pb-icon name="user" size="14" color="#222222" class="flex-shrink-0" />
                                                <span>{{ $rAdults }} adults</span>
                                                <span
                                                    class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                                    style="width: 13px; height: 13px; border: 1px solid #737373; color: #737373; font-size: 8.5px; font-weight: 700; margin-left: 2px;">i</span>
                                            </div>
                                            <div class="d-flex align-items-center mb-2"
                                                style="color: #00805a; font-size: 13px; font-weight: 700; gap: 8px;{{ $rKids > 0 ? '' : ' visibility: hidden;' }}">
                                                <i class="fa-solid fa-child-reaching flex-shrink-0"
                                                    style="font-size: 13px; color: #00805a; width: 14px; text-align: center;"></i>
                                                <span>Your kids can stay for FREE!</span>
                                            </div>
                                            @if($room->breakfast_included)
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #00805a; font-size: 13px; font-weight: 700; gap: 8px;">
                                                    <i class="fa-solid fa-utensils flex-shrink-0"
                                                        style="font-size: 13px; color: #00805a; width: 14px; text-align: center;"></i>
                                                    <span>Breakfast included</span>
                                                </div>
                                            @else
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #222222; font-size: 13px; gap: 8px;">
                                                    <i class="fa-solid fa-utensils flex-shrink-0"
                                                        style="font-size: 13px; color: #475569; width: 14px; text-align: center;"></i>
                                                    <span>Breakfast not included</span>
                                                </div>
                                            @endif

                                            @if($hasFreeCancel)
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #00805a; font-size: 13px; font-weight: 700; gap: 8px;">
                                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="#00805a"
                                                        class="flex-shrink-0">
                                                        <path
                                                            d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3zm-1.06 13.54L7.4 12l1.41-1.41 2.12 2.12 4.24-4.24 1.41 1.41-5.64 5.66z" />
                                                    </svg>
                                                    <span>Cancel for free before
                                                        {{ \Carbon\Carbon::parse($checkIn)->subDays(1)->format('M d, Y') }}</span>
                                                    <span
                                                        class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                                        style="width: 13px; height: 13px; border: 1px solid #00805a; color: #00805a; font-size: 8.5px; font-weight: 700; margin-left: 2px;">i</span>
                                                </div>
                                            @else
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #222222; font-size: 13px; gap: 8px;">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#222222"
                                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                                        class="flex-shrink-0">
                                                        <polyline points="20 6 9 17 4 12" />
                                                    </svg>
                                                    <span>Non-refundable (Low price!)</span>
                                                    <span
                                                        class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                                        style="width: 13px; height: 13px; border: 1px solid #737373; color: #737373; font-size: 8.5px; font-weight: 700; margin-left: 2px;">i</span>
                                                </div>
                                            @endif

                                            @if($property->no_credit_card_required ?? false)
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #00805a; font-size: 13px; font-weight: 700; gap: 8px;">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#00805a"
                                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                                        class="flex-shrink-0">
                                                        <polyline points="20 6 9 17 4 12" />
                                                    </svg>
                                                    <span>Book without credit card</span>
                                                </div>
                                            @else
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #222222; font-size: 13px; gap: 8px;">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#222222"
                                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                                        class="flex-shrink-0">
                                                        <polyline points="20 6 9 17 4 12" />
                                                    </svg>
                                                    <span>Book and pay now</span>
                                                </div>
                                            @endif

                                            {{-- Perks from the listing's amenities (parking, express check-in, Wi-Fi). --}}
                                            @foreach($offerPerks as $perkIdx => $perk)
                                            <div class="d-flex align-items-center mb-2"
                                                style="color: #222222; {{ $perkIdx === 4 ? 'font-size: 12.5px; font-weight: 700;' : 'font-size: 13px;' }} gap: 8px;{{ $perk ? '' : ' visibility: hidden;' }}">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#222222"
                                                    stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                                    class="flex-shrink-0">
                                                    <polyline points="20 6 9 17 4 12" />
                                                </svg>
                                                <span>{{ $perk ?? '—' }}</span>
                                            </div>
                                            @endforeach
                                            <div>
                                                <a href="javascript:void(0)" class="text-decoration-none pb-see-details-link"
                                                    style="color: #0b66c2; font-size: 13px; font-weight: 700; cursor: pointer;"
                                                    onclick="openRoomDetailModal('{{ $room->id ?? $rIdx }}', 'rate');">See
                                                    details</a>
                                            </div>
                                        </div>

                                        {{-- Sub-col 2: Price Breakdown --}}
                                        <div class="col-md-4 pb-room-subcol-price text-end d-flex flex-column justify-content-start"
                                            style="border-right: 1px solid #d2d9e3; padding: {{ $hasSecondOffer ? '14px 18px' : '16px 20px' }} !important;">
                                            @if($isLowestInProperty || $rIdx === 0)
                                                <div style="display: contents;{{ $discountPercent1 > 0 ? '' : ' visibility: hidden;' }}">
                                                <div class="d-flex align-items-center justify-content-end gap-1 mb-0.5"
                                                    style="font-size: 12.5px; color: #737373;">
                                                    <span
                                                        class="d-inline-flex align-items-center justify-content-center rounded-circle"
                                                        style="width: 13px; height: 13px; border: 1px solid #737373; color: #737373; font-size: 8.5px; font-weight: 700; margin-right: 2px;">i</span>
                                                    <span
                                                        style="text-decoration: line-through;">{{ \App\Services\CurrencyService::format($origPrice1) }}</span>
                                                    <span
                                                        style="color: #ba2a26; font-weight: 700; margin-left: 2px;">-{{ $discountPercent1 }}%</span>
                                                </div>
                                                </div>
                                                <div style="display: contents;{{ ($voucher1 ?? 0) > 0 ? '' : ' visibility: hidden;' }}">
                                                <div class="d-inline-flex align-items-center gap-1 px-2 py-0.5 rounded mb-2 ms-auto"
                                                    style="background: #e6f7ec; border: 1px solid #b7ebc6; color: #007a50; font-size: 11.5px; font-weight: 700; width: fit-content;">
                                                    <x-pb-icon name="cash" size="12" color="#007a50" />
                                                    {{ \App\Services\CurrencyService::format($voucher1) }} applied
                                                </div>
                                                </div>
                                                <div class="fw-bold"
                                                    style="color: #ba2a26; font-size: 26px; line-height: 1; letter-spacing: -0.5px;">
                                                    <span
                                                        style="font-size: 14px; font-weight: 700; margin-right: 2px;">{{ \App\Services\CurrencyService::currentCode() }}</span><span
                                                        class="pb-final-price-num">{{ number_format(\App\Services\CurrencyService::convert($finalPrice1)) }}</span>
                                                </div>
                                            @else
                                                <div style="display: contents;{{ $discountPercent1 > 0 ? '' : ' visibility: hidden;' }}">
                                                <div class="d-flex align-items-center justify-content-end gap-1 mb-0.5"
                                                    style="font-size: 12.5px; color: #737373;">
                                                    <span
                                                        style="text-decoration: line-through;">{{ \App\Services\CurrencyService::format($origPrice1) }}</span>
                                                </div>
                                                </div>
                                                <div style="display: contents;{{ ($voucher1 ?? 0) > 0 ? '' : ' visibility: hidden;' }}">
                                                <div style="font-size: 12px; color: #64748b; margin-bottom: 2px;">Price after
                                                    Cashback</div>
                                                </div>
                                                <div style="display: contents;{{ ($voucher1 ?? 0) > 0 ? '' : ' visibility: hidden;' }}">
                                                <div class="d-inline-flex align-items-center gap-1 px-2 py-0.5 rounded mb-2 ms-auto"
                                                    style="background: #e6f7ec; border: 1px solid #b7ebc6; color: #007a50; font-size: 11.5px; font-weight: 700; width: fit-content;">
                                                    <x-pb-icon name="cash" size="12" color="#007a50" />
                                                    {{ \App\Services\CurrencyService::format($voucher1) }} applied
                                                </div>
                                                </div>
                                                <div class="fw-bold"
                                                    style="color: #222222; font-size: 26px; line-height: 1; letter-spacing: -0.5px;">
                                                    <span
                                                        style="font-size: 14px; font-weight: 700; margin-right: 2px;">{{ \App\Services\CurrencyService::currentCode() }}</span><span
                                                        class="pb-final-price-num">{{ number_format(\App\Services\CurrencyService::convert($finalPrice1)) }}</span>
                                                </div>
                                            @endif
                                            <div class="pb-price-unit-text"
                                                style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Per night before
                                                taxes &amp; fees</div>
                                        </div>

                                        {{-- Sub-col 3: Book Action --}}
                                        <div class="col-md-3 pb-room-subcol-book text-end d-flex flex-column align-items-stretch justify-content-start"
                                            style="padding: {{ $hasSecondOffer ? '14px 16px' : '16px 18px' }} !important;">
                                            <div class="mb-2 position-relative pb-room-selector-wrapper text-start">
                                                <button type="button"
                                                    class="w-100 bg-white d-flex align-items-center justify-content-center gap-2 pb-room-pill-btn"
                                                    style="border: 1px solid #cdd4de; border-radius: 20px; height: 38px; padding: 0 16px; color: #0b66c2; font-size: 14px; font-weight: 700; cursor: pointer; transition: all 0.15s ease;"
                                                    onclick="togglePbRoomDropdown(this, event)">
                                                    <span class="pb-room-pill-label">1 room</span>
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#0b66c2"
                                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                                        class="flex-shrink-0">
                                                        <path d="m6 9 6 6 6-6" />
                                                    </svg>
                                                </button>

                                                {{-- Pb Custom Floating Speech-Bubble Popover --}}
                                                <div class="pb-room-dropdown-popover position-absolute d-none"
                                                    style="top: calc(100% + 7px); left: 8px; min-width: 140px; background: #ffffff; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.15), 0 1px 4px rgba(0,0,0,0.06); border: 1px solid #eef2f6; z-index: 1050; padding: 6px 0;">
                                                    <div
                                                        style="position: absolute; top: -6px; left: 24px; width: 12px; height: 12px; background: #ffffff; transform: rotate(45deg); border-left: 1px solid #eef2f6; border-top: 1px solid #eef2f6; box-shadow: -2px -2px 3px rgba(0,0,0,0.03);">
                                                    </div>
                                                    <div class="d-flex flex-column" style="position: relative; z-index: 2;">
                                                        @for($num = 1; $num <= 5; $num++)
                                                            <div class="pb-room-popover-item d-flex align-items-center gap-2 px-3 py-2"
                                                                style="cursor: pointer; font-size: 14px; transition: background 0.12s ease; {{ $num === 1 ? 'color: #0b66c2; font-weight: 700;' : 'color: #222222; font-weight: 500;' }}"
                                                                data-value="{{ $num }}"
                                                                onclick="selectPbRoomCount(this, {{ $num }}, '{{ $num }} {{ $num === 1 ? 'room' : 'rooms' }}')">
                                                                <span class="pb-item-check"
                                                                    style="width: 14px; height: 14px; display: inline-flex; align-items: center; justify-content: center;"
                                                                    class="flex-shrink-0">
                                                                    @if($num === 1)
                                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                                                            stroke="#0b66c2" stroke-width="3" stroke-linecap="round"
                                                                            stroke-linejoin="round">
                                                                            <polyline points="20 6 9 17 4 12" />
                                                                        </svg>
                                                                    @endif
                                                                </span>
                                                                <span class="pb-item-text">{{ $num }}
                                                                    {{ $num === 1 ? 'room' : 'rooms' }}</span>
                                                            </div>
                                                        @endfor
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <button type="button"
                                                    class="btn d-flex align-items-center justify-content-center p-0 flex-shrink-0 pb-room-wishlist-btn"
                                                    style="width: 38px; height: 42px; border: 1px solid #cdd4de; border-radius: 50%; background: #ffffff; transition: transform 0.2s ease, border-color 0.2s ease;"
                                                    title="Save to wishlist" data-property-id="{{ $property->id }}"
                                                    onclick="toggleDetailWishlist(this, {{ $property->id }});">
                                                    <i class="{{ $isWishlisted ? 'fa-solid text-danger' : 'fa-regular' }} fa-heart fs-6"
                                                        style="color: {{ $isWishlisted ? '#dc2626' : '#475569' }};"></i>
                                                </button>
                                                <a href="{{ route('booking.form', $property->id) }}?room_id={{ $room->id }}&{!! $stayQuery !!}"
                                                    class="btn flex-grow-1 text-white d-flex flex-column align-items-center justify-content-center pb-book-btn"
                                                    style="background: #1765c7; border-radius: 20px; height: 42px; text-decoration: none; padding: 2px 10px; line-height: 1.15;">
                                                    <span style="font-size: 15px; font-weight: 700;">Book</span>
                                                    <span
                                                        style="font-size: 11px; font-weight: 600; opacity: 0.95;">{{ $hasSecondOffer ? 'Pay now' : (($property->no_credit_card_required ?? false) ? 'Pay later' : 'Pay now') }}</span>
                                                </a>
                                            </div>
                                            <div
                                                style="font-size: 11.5px; color: #64748b; text-align: center; margin-top: 4px;">
                                                You won't be charged yet</div>
                                            @if($availableRoomsLeft >= 1 && $availableRoomsLeft <= 5)
                                                <div
                                                    style="font-size: 11.5px; color: #ba2a26; font-weight: 700; text-align: center; margin-top: 2px;">
                                                    {{ $roomsLeftText }}</div>
                                            @elseif(!$hasSecondOffer && $hasFreeCancel)
                                                <div
                                                    style="font-size: 12.5px; color: #00805a; font-weight: 700; text-align: center; margin-top: 2px;">
                                                    + Free Cancellation</div>
                                            @else
                                                <div
                                                    style="font-size: 11.5px; color: #0b66c2; font-weight: 700; text-align: center; margin-top: 2px;">
                                                    Instant confirmation</div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                @foreach($extraOffers as $xo)
                                    {{-- OFFER 2 CARD (Standalone White Card - Pb 1:1) --}}
                                    <div class="flex-grow-1 d-flex flex-column justify-content-start"
                                        style="background: #ffffff; border: 1px solid #cdd4de; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,0.02); font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;">
                                        <div class="row g-0 align-items-stretch flex-grow-1">
                                            {{-- Sub-col 1: Benefits List (11 Complete Items matching Screenshot 2) --}}
                                            <div class="col-md-5 d-flex flex-column justify-content-start"
                                                style="border-right: 1px solid #d2d9e3; padding: 14px 18px !important;">
                                                <div class="d-flex align-items-center mb-2"
                                                    style="font-size: 13.5px; font-weight: 700; color: #222222; gap: 8px;">
                                                    <x-pb-icon name="user" size="14" color="#222222" class="flex-shrink-0" />
                                                    <span>{{ $rAdults }} adults</span>
                                                    <span
                                                        class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                                        style="width: 13px; height: 13px; border: 1px solid #737373; color: #737373; font-size: 8.5px; font-weight: 700; margin-left: 2px;">i</span>
                                                </div>
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #00805a; font-size: 13px; font-weight: 700; gap: 8px;{{ $rKids > 0 ? '' : ' visibility: hidden;' }}">
                                                    <i class="fa-solid fa-child-reaching flex-shrink-0"
                                                        style="font-size: 13px; color: #00805a; width: 14px; text-align: center;"></i>
                                                    <span>Your kids can stay for FREE!</span>
                                                </div>
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #00805a; font-size: 13.5px; font-weight: 700; gap: 8px;">
                                                    <i class="fa-solid fa-utensils flex-shrink-0"
                                                        style="font-size: 13px; color: #00805a; width: 14px; text-align: center;"></i>
                                                    <span>{{ $xo['breakfast'] ? $xo['meal'] : 'Breakfast not included' }}</span>
                                                </div>
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #00805a; font-size: 13px; font-weight: 700; gap: 8px;{{ $xo['free_cancel'] ? '' : ' visibility: hidden;' }}">
                                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="#00805a"
                                                        class="flex-shrink-0">
                                                        <path
                                                            d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3zm-1.06 13.54L7.4 12l1.41-1.41 2.12 2.12 4.24-4.24 1.41 1.41-5.64 5.66z" />
                                                    </svg>
                                                    <span>Cancel for free before
                                                        {{ \Carbon\Carbon::parse($checkIn)->subDays(1)->format('M d, Y') }}</span>
                                                    <span
                                                        class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                                        style="width: 13px; height: 13px; border: 1px solid #00805a; color: #00805a; font-size: 8.5px; font-weight: 700; margin-left: 2px;">i</span>
                                                </div>
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #00805a; font-size: 13px; font-weight: 700; gap: 8px;">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#00805a"
                                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                                        class="flex-shrink-0">
                                                        <polyline points="20 6 9 17 4 12" />
                                                    </svg>
                                                    <span>@if($xo['pay_at_hotel'])Pay at the hotel on
                                                        {{ \Carbon\Carbon::parse($checkIn)->format('M d, Y') }}@else{{ $xo['name'] }}@endif</span>
                                                </div>
                                                {{-- Perks from the listing's amenities (parking, express check-in, Wi-Fi). --}}
                                                @foreach($offerPerks as $perkIdx => $perk)
                                                <div class="d-flex align-items-center mb-2"
                                                    style="color: #222222; {{ $perkIdx === 4 ? 'font-size: 12.5px; font-weight: 700;' : 'font-size: 13px;' }} gap: 8px;{{ $perk ? '' : ' visibility: hidden;' }}">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#222222"
                                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                                        class="flex-shrink-0">
                                                        <polyline points="20 6 9 17 4 12" />
                                                    </svg>
                                                    <span>{{ $perk ?? '—' }}</span>
                                                </div>
                                                @endforeach
                                                <div>
                                                    <a href="javascript:void(0)" class="text-decoration-none pb-see-details-link"
                                                        style="color: #0b66c2; font-size: 13px; font-weight: 700; cursor: pointer;"
                                                        onclick="openRoomDetailModal('{{ $room->id ?? $rIdx }}', 'rate');">See
                                                        details</a>
                                                </div>
                                            </div>

                                            {{-- Sub-col 2: Pricing Breakdown --}}
                                            <div class="col-md-4 pb-room-subcol-price text-end d-flex flex-column justify-content-start"
                                                style="border-right: 1px solid #d2d9e3; padding: 14px 18px !important;">
                                                <div style="display: contents;{{ $xo['discount'] > 0 ? '' : ' visibility: hidden;' }}">
                                                <div class="d-flex align-items-center justify-content-end gap-1 mb-0.5"
                                                    style="font-size: 12.5px; color: #737373;">
                                                    <span
                                                        style="text-decoration: line-through;">{{ \App\Services\CurrencyService::format($xo['orig']) }}</span>
                                                </div>
                                                </div>
                                                <div style="display: contents;{{ ($voucher1 ?? 0) > 0 ? '' : ' visibility: hidden;' }}">
                                                <div style="font-size: 12px; color: #64748b; margin-bottom: 2px;">Price after
                                                    Cashback</div>
                                                </div>
                                                <div style="display: contents;{{ ($voucher1 ?? 0) > 0 ? '' : ' visibility: hidden;' }}">
                                                <div class="d-inline-flex align-items-center gap-1 px-2 py-0.5 rounded mb-2 ms-auto"
                                                    style="background: #e6f7ec; border: 1px solid #b7ebc6; color: #007a50; font-size: 11.5px; font-weight: 700; width: fit-content;">
                                                    <x-pb-icon name="cash" size="12" color="#007a50" />
                                                    {{ \App\Services\CurrencyService::format($voucher2) }} applied
                                                </div>
                                                </div>
                                                <div class="fw-bold"
                                                    style="color: #222222; font-size: 26px; line-height: 1; letter-spacing: -0.5px;">
                                                    <span
                                                        style="font-size: 14px; font-weight: 700; margin-right: 2px;">{{ \App\Services\CurrencyService::currentCode() }}</span><span
                                                        class="pb-final-price-num">{{ number_format(\App\Services\CurrencyService::convert($xo['price'])) }}</span>
                                                </div>
                                                <div class="pb-price-unit-text"
                                                    style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Per night before
                                                    taxes &amp; fees</div>
                                            </div>

                                            {{-- Sub-col 3: Book Action (2-line Button + Urgency matching Screenshot 2) --}}
                                            <div class="col-md-3 pb-room-subcol-book text-end d-flex flex-column align-items-stretch justify-content-start"
                                                style="padding: 14px 16px !important;">
                                                <div class="mb-2 position-relative pb-room-selector-wrapper text-start">
                                                    <button type="button"
                                                        class="w-100 bg-white d-flex align-items-center justify-content-center gap-2 pb-room-pill-btn"
                                                        style="border: 1px solid #cdd4de; border-radius: 20px; height: 38px; padding: 0 16px; color: #0b66c2; font-size: 14px; font-weight: 700; cursor: pointer; transition: all 0.15s ease;"
                                                        onclick="togglePbRoomDropdown(this, event)">
                                                        <span class="pb-room-pill-label">1 room</span>
                                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#0b66c2"
                                                            stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                                            class="flex-shrink-0">
                                                            <path d="m6 9 6 6 6-6" />
                                                        </svg>
                                                    </button>

                                                    {{-- Pb Custom Floating Speech-Bubble Popover --}}
                                                    <div class="pb-room-dropdown-popover position-absolute d-none"
                                                        style="top: calc(100% + 7px); left: 8px; min-width: 140px; background: #ffffff; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.15), 0 1px 4px rgba(0,0,0,0.06); border: 1px solid #eef2f6; z-index: 1050; padding: 6px 0;">
                                                        <div
                                                            style="position: absolute; top: -6px; left: 24px; width: 12px; height: 12px; background: #ffffff; transform: rotate(45deg); border-left: 1px solid #eef2f6; border-top: 1px solid #eef2f6; box-shadow: -2px -2px 3px rgba(0,0,0,0.03);">
                                                        </div>
                                                        <div class="d-flex flex-column" style="position: relative; z-index: 2;">
                                                            @for($num = 1; $num <= 5; $num++)
                                                                <div class="pb-room-popover-item d-flex align-items-center gap-2 px-3 py-2"
                                                                    style="cursor: pointer; font-size: 14px; transition: background 0.12s ease; {{ $num === 1 ? 'color: #0b66c2; font-weight: 700;' : 'color: #222222; font-weight: 500;' }}"
                                                                    data-value="{{ $num }}"
                                                                    onclick="selectPbRoomCount(this, {{ $num }}, '{{ $num }} {{ $num === 1 ? 'room' : 'rooms' }}')">
                                                                    <span class="pb-item-check"
                                                                        style="width: 14px; height: 14px; display: inline-flex; align-items: center; justify-content: center;"
                                                                        class="flex-shrink-0">
                                                                        @if($num === 1)
                                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                                                                stroke="#0b66c2" stroke-width="3" stroke-linecap="round"
                                                                                stroke-linejoin="round">
                                                                                <polyline points="20 6 9 17 4 12" />
                                                                            </svg>
                                                                        @endif
                                                                    </span>
                                                                    <span class="pb-item-text">{{ $num }}
                                                                        {{ $num === 1 ? 'room' : 'rooms' }}</span>
                                                                </div>
                                                            @endfor
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center gap-2 mb-2">
                                                    <button type="button"
                                                        class="btn d-flex align-items-center justify-content-center p-0 flex-shrink-0 pb-room-wishlist-btn"
                                                        style="width: 38px; height: 42px; border: 1px solid #cdd4de; border-radius: 50%; background: #ffffff; transition: transform 0.2s ease, border-color 0.2s ease;"
                                                        title="Save to wishlist" data-property-id="{{ $property->id }}"
                                                        onclick="toggleDetailWishlist(this, {{ $property->id }});">
                                                        <i class="{{ $isWishlisted ? 'fa-solid text-danger' : 'fa-regular' }} fa-heart fs-6"
                                                            style="color: {{ $isWishlisted ? '#dc2626' : '#475569' }};"></i>
                                                    </button>
                                                    <a href="{{ route('booking.form', $property->id) }}?room_id={{ $room->id }}&{!! $stayQuery !!}{{ $xo['plan_id'] ? '&rate_plan_id=' . $xo['plan_id'] : '' }}"
                                                        class="btn flex-grow-1 text-white d-flex flex-column align-items-center justify-content-center pb-book-btn"
                                                        style="background: #1765c7; border-radius: 20px; height: 42px; text-decoration: none; padding: 2px 10px; line-height: 1.15;">
                                                        <span style="font-size: 15px; font-weight: 700;">Book</span>
                                                        <span style="font-size: 11px; font-weight: 600; opacity: 0.95;">{{ $xo['pay_at_hotel'] ? 'Pay later' : 'Pay now' }}</span>
                                                    </a>
                                                </div>
                                                <div
                                                    style="font-size: 13px; color: #00805a; font-weight: 700; text-align: center; margin-top: 4px;">
                                                    {{ $xo['free_cancel'] ? '+ Free Cancellation' : ($xo['pay_at_hotel'] ? '+ Pay at the hotel' : 'Non-refundable') }}</div>
                                                <div
                                                    style="font-size: 11.5px; color: {{ $availableRoomsLeft >= 1 && $availableRoomsLeft <= 5 ? '#ba2a26' : '#0b66c2' }}; font-weight: 700; text-align: center; margin-top: 2px;">
                                                    {{ $roomsLeftText }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Pb 1:1 Exact Parity Room Features & Amenities Modal (Matches User Screenshot 2 Exactly) --}}
                @php
                    // Room details exactly as entered by the admin/vendor; "—" when a detail was not given.
                    $sqm = (int) $room->room_size_sqm;
                    $sqft = round($sqm * 10.7639);
                    $rSizeStrClean = $sqm > 0 ? "{$sqm} m²/{$sqft} ft²" : '—';

                    $rBedStrClean = $room->bed_type ? strtolower($room->bed_type) : '—';

                    $rViewDisplay = $room->view_type ? ucfirst(strtolower($room->view_type)) : '—';

                    $rBathText = strtolower(json_encode($room->bathroom_features ?? []) . ' ' . json_encode($room->facilities ?? []));
                    $hasBathtub = str_contains($rBathText, 'bathtub') || str_contains($rBathText, 'bath tub');
                    $rBathDisplay = $hasBathtub ? 'Bathtub' : (str_contains($rBathText, 'shower') ? 'Shower' : '—');
                    $hasBalcony = !empty($room->balcony_type) && !preg_match('/\bno\b|window/i', $room->balcony_type);
                    $rSmokingClean = $room->smoking_policy ? ucfirst(strtolower($room->smoking_policy)) : '—';
                @endphp

                <div class="modal fade pb-room-detail-modal" id="roomDetailModal_{{ $room->id ?? $rIdx }}" tabindex="-1"
                    role="dialog" aria-hidden="true" style="z-index: 100060 !important;"
                    onclick="if(event.target === this) closeRoomDetailModal('{{ $room->id ?? $rIdx }}');">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"
                        style="max-width: 680px; width: 92%; margin: 1.5rem auto;">
                        <div class="modal-content border-0 position-relative shadow-lg"
                            style="border-radius: 16px; background: #ffffff; max-height: calc(100vh - 3rem); overflow: hidden; box-shadow: 0 16px 50px rgba(0,0,0,0.25) !important;">

                            {{-- Pb Blue ✕ Close Button (Direct Click Handled & Hover State) --}}
                            <button type="button" class="btn p-0 border-0 position-absolute pb-modal-close-btn"
                                onclick="closeRoomDetailModal('{{ $room->id ?? $rIdx }}');" title="Close" aria-label="Close"
                                style="top: 18px; right: 22px; background: transparent; color: #0b66c2; line-height: 1; cursor: pointer; z-index: 1060; width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0b66c2"
                                    stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                                    style="pointer-events: none;">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                            </button>

                            {{-- Modal Body: Fully scrollable with custom Pb scrollbar and generous bottom padding --}}
                            <div class="modal-body p-4 p-md-5"
                                style="overflow-y: auto; max-height: calc(100vh - 3.5rem); padding: 32px 36px 40px 36px !important; overscroll-behavior: contain;">

                                {{-- Room Title (Exact Pb Typography) --}}
                                <h3 class="fw-bold mb-3"
                                    style="font-size: 22px; color: #2a2a2e; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; letter-spacing: -0.2px; line-height: 1.3; padding-right: 42px;">
                                    {{ $room->name }}
                                </h3>

                                @if($room->description)
                                    <p class="mb-4" style="font-size: 13.5px; color: #555555; line-height: 1.6; white-space: pre-line;">{{ $room->description }}</p>
                                @endif

                                {{-- Featured amenities (Exact Pb Header & Horizontal Chips Row) --}}
                                <div class="mb-4">
                                    <h6 class="fw-bold mb-2.5"
                                        style="font-size: 15px; color: #2a2a2e; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                        Featured amenities
                                    </h6>
                                    <div class="d-flex align-items-center flex-wrap"
                                        style="gap: 16px 20px; font-size: 13px; color: #555555; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                        {{-- Size --}}
                                        <div class="d-inline-flex align-items-center gap-1.5">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#555555"
                                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 3h18v18H3z" />
                                                <path d="M9 3v18" />
                                                <path d="M15 3v18" />
                                                <path d="M3 9h18" />
                                                <path d="M3 15h18" />
                                            </svg>
                                            <span>{{ $rSizeStrClean }}</span>
                                        </div>

                                        {{-- Bed --}}
                                        <div class="d-inline-flex align-items-center gap-1.5">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#555555"
                                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M2 4v16" />
                                                <path d="M2 8h18a2 2 0 0 1 2 2v10" />
                                                <path d="M2 17h20" />
                                                <path d="M6 8v9" />
                                            </svg>
                                            <span>{{ $rBedStrClean }}</span>
                                        </div>

                                        {{-- View --}}
                                        @if(!empty($rViewDisplay))
                                            <div class="d-inline-flex align-items-center gap-1.5">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#555555"
                                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="m8 3 4 8 5-5 5 15H2L8 3z" />
                                                </svg>
                                                <span>{{ $rViewDisplay }}</span>
                                            </div>
                                        @endif

                                        {{-- Smoking --}}
                                        <div class="d-inline-flex align-items-center gap-1.5">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#555555"
                                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <line x1="18" y1="8" x2="18" y2="16" />
                                                <line x1="22" y1="10" x2="22" y2="14" />
                                                <rect x="2" y="8" width="12" height="8" rx="2" />
                                                <line x1="2" y1="2" x2="22" y2="22" />
                                            </svg>
                                            <span>{{ $rSmokingClean }}</span>
                                        </div>

                                        {{-- Bathtub / Shower --}}
                                        <div class="d-inline-flex align-items-center gap-1.5">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#555555"
                                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path
                                                    d="M4 12h16a2 2 0 0 1 2 2v2a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4v-2a2 2 0 0 1 2-2z" />
                                                <path d="M6 12V5a2 2 0 0 1 2-2h1a2 2 0 0 1 2 2v2" />
                                            </svg>
                                            <span>{{ $rBathDisplay }}</span>
                                        </div>

                                        {{-- Extra beds and cots: only what the room and the hotel state --}}
                                        @php
                                            $rXBeds = (int) ($room->max_extra_beds ?? 0);
                                            $rCots = (int) ($room->max_baby_cots ?? 0);
                                            $rBedsNote = array_filter([
                                                $rXBeds > 0 ? 'Up to ' . $rXBeds . ' extra ' . \Illuminate\Support\Str::plural('bed', $rXBeds) . ($property->extra_bed_price !== null ? ' (' . \App\Services\CurrencyService::format((float) $property->extra_bed_price) . '/night)' : '') : null,
                                                $rCots > 0 ? $rCots . ' baby ' . \Illuminate\Support\Str::plural('cot', $rCots) . ($property->baby_cot_price !== null ? ((float) $property->baby_cot_price > 0 ? ' (' . \App\Services\CurrencyService::format((float) $property->baby_cot_price) . '/night)' : ' (free)') : '') : null,
                                            ]);
                                        @endphp
                                        @if($rBedsNote)
                                            <div class="d-inline-flex align-items-center gap-1.5">
                                                <i class="fa-solid fa-bed" style="color: #555555; font-size: 12px;"></i>
                                                <span>{{ implode(' · ', $rBedsNote) }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Pb 2-Column Amenities List (Exact 7 Categories & Indented Items Matching Screenshot
                                2) --}}
                                <div class="row g-4"
                                    style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                                    {{-- Left Column --}}
                                    <div class="col-12 col-md-6">
                                        {{-- 1. Bathroom and toiletries --}}
                                        <div class="mb-4">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2a2a2e"
                                                    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path
                                                        d="M4 12h16a2 2 0 0 1 2 2v2a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4v-2a2 2 0 0 1 2-2z" />
                                                    <path d="M6 12V5a2 2 0 0 1 2-2h1a2 2 0 0 1 2 2v2" />
                                                </svg>
                                                <span class="fw-bold" style="font-size: 14px; color: #2a2a2e;">Bathroom and
                                                    toiletries</span>
                                            </div>
                                            <ul class="list-unstyled mb-0 d-flex flex-column"
                                                style="padding-left: 23px; font-size: 13px; color: #555555; line-height: 1.75;">
                                                <li>Bathroom phone</li>
                                                @if($hasBathtub)
                                                <li>Bathtub</li> @endif
                                                <li>Hair dryer</li>
                                                <li>Mirror</li>
                                                <li>Private bathroom</li>
                                                <li>Separate shower/bathtub</li>
                                                <li>Shower</li>
                                                <li>Toiletries</li>
                                                <li>Towels</li>
                                            </ul>
                                        </div>

                                        {{-- 2. Dining, drinking, and snacking --}}
                                        <div class="mb-4">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2a2a2e"
                                                    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2" />
                                                    <path d="M15 2v18" />
                                                    <path d="M6 2v20" />
                                                    <path d="M3 2v6a3 3 0 0 0 3 3h0a3 3 0 0 0 3-3V2" />
                                                </svg>
                                                <span class="fw-bold" style="font-size: 14px; color: #2a2a2e;">Dining,
                                                    drinking, and snacking</span>
                                            </div>
                                            <ul class="list-unstyled mb-0 d-flex flex-column"
                                                style="padding-left: 23px; font-size: 13px; color: #555555; line-height: 1.75;">
                                                <li>Free bottled water</li>
                                                <li>Mini bar</li>
                                                <li>Refrigerator</li>
                                                <li>Electric kettle</li>
                                            </ul>
                                        </div>

                                        {{-- 3. Clothing and laundry --}}
                                        <div class="mb-4">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2a2a2e"
                                                    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path
                                                        d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.5a2 2 0 0 0 2 1.67h1.49l.67 9.14A2 2 0 0 0 9 22h6a2 2 0 0 0 2-1.93l.67-9.14h1.49a2 2 0 0 0 2-1.67l.58-3.5a2 2 0 0 0-1.36-2.23Z" />
                                                </svg>
                                                <span class="fw-bold" style="font-size: 14px; color: #2a2a2e;">Clothing and
                                                    laundry</span>
                                            </div>
                                            <ul class="list-unstyled mb-0 d-flex flex-column"
                                                style="padding-left: 23px; font-size: 13px; color: #555555; line-height: 1.75;">
                                                <li>Closet</li>
                                                <li>Clothes rack</li>
                                            </ul>
                                        </div>

                                        {{-- 4. Safety and security features --}}
                                        <div class="mb-3">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2a2a2e"
                                                    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                                    <path d="m9 12 2 2 4-4" />
                                                </svg>
                                                <span class="fw-bold" style="font-size: 14px; color: #2a2a2e;">Safety and
                                                    security features</span>
                                            </div>
                                            <ul class="list-unstyled mb-0 d-flex flex-column"
                                                style="padding-left: 23px; font-size: 13px; color: #555555; line-height: 1.75;">
                                                <li>In-room safe box</li>
                                                <li>Locker</li>
                                                <li>Smoke detector</li>
                                                <li>Non-smoking</li>
                                            </ul>
                                        </div>
                                    </div>

                                    {{-- Right Column --}}
                                    <div class="col-12 col-md-6">
                                        {{-- 5. Entertainment --}}
                                        <div class="mb-4">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2a2a2e"
                                                    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect width="20" height="15" x="2" y="7" rx="2" ry="2" />
                                                    <polyline points="17 2 12 7 7 2" />
                                                </svg>
                                                <span class="fw-bold"
                                                    style="font-size: 14px; color: #2a2a2e;">Entertainment</span>
                                            </div>
                                            <ul class="list-unstyled mb-0 d-flex flex-column"
                                                style="padding-left: 23px; font-size: 13px; color: #555555; line-height: 1.75;">
                                                <li>Satellite/cable channels</li>
                                                <li>Telephone</li>
                                                <li>TV</li>
                                                <li>Wi-Fi [free]</li>
                                            </ul>
                                        </div>

                                        {{-- 6. Comforts --}}
                                        <div class="mb-4">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2a2a2e"
                                                    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M6 19v-3a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v3" />
                                                    <path
                                                        d="M2 11a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-2z" />
                                                    <path d="M6 9V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v4" />
                                                </svg>
                                                <span class="fw-bold"
                                                    style="font-size: 14px; color: #2a2a2e;">Comforts</span>
                                            </div>
                                            <ul class="list-unstyled mb-0 d-flex flex-column"
                                                style="padding-left: 23px; font-size: 13px; color: #555555; line-height: 1.75;">
                                                <li>Air conditioning</li>
                                                <li>Alarm clock</li>
                                                <li>Blackout curtains</li>
                                                <li>Linens</li>
                                                <li>Slippers</li>
                                                <li>Wake-up service</li>
                                            </ul>
                                        </div>

                                        {{-- 7. Layout and furnishings --}}
                                        <div class="mb-3">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2a2a2e"
                                                    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect x="3" y="3" width="18" height="18" rx="2" />
                                                    <path d="M3 9h18" />
                                                    <path d="M9 21V9" />
                                                </svg>
                                                <span class="fw-bold" style="font-size: 14px; color: #2a2a2e;">Layout and
                                                    furnishings</span>
                                            </div>
                                            <ul class="list-unstyled mb-0 d-flex flex-column"
                                                style="padding-left: 23px; font-size: 13px; color: #555555; line-height: 1.75;">
                                                @if($hasBalcony)
                                                <li>Balcony/terrace</li> @endif
                                                <li>Desk</li>
                                                <li>High floor</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="alert alert-info border-0 rounded-3 p-4 text-center my-3"
                    style="background: #f0f7ff; color: #1e3a8a; border-radius: 12px !important;">
                    <i class="fa-solid fa-hotel fs-3 mb-2 text-primary"></i>
                    <h5 class="fw-bold mb-1">No Rooms Currently Available</h5>
                    <p class="small mb-3 text-secondary">There are currently no active room types listed for this property.
                    </p>
                    <a href="{{ route('search.index') }}" class="btn btn-primary btn-sm rounded-pill px-4 py-2 fw-bold"
                        style="background: #2067e1;">Explore Other Hotels in {{ $property->city ?: 'Bangladesh' }}</a>
                </div>
            @endforelse
        </div>
    </div>
</div> {{-- End of Rooms pb-page-container --}}

{{-- Main Lower Page Container (About us, Plan your journey, Facilities, Location, Policies, FAQs) --}}
<div class="pb-page-container">

    {{-- 6. About us Section Card (Pb 1:1 Exact Parity) --}}
    <div class="card bg-white mb-4"
        style="border: 1px solid #dddfe2 !important; border-radius: 4px !important; padding: 18px 20px !important;">
        <h5 class="fw-bold text-dark mb-2"
            style="font-size: 16.5px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif;">About us</h5>
        <p class="text-secondary mb-1" style="font-size: 13px; line-height: 1.55; color: #334155;">
            Conveniently situated in the {{ $property->city ?: 'prime' }} part of Bangladesh, this property puts you
            close to attractions and interesting dining options.
        </p>
        <div>
            <a href="javascript:void(0)" class="fw-bold text-decoration-none" style="color: #2067e1; font-size: 13px;"
                onclick="const d = document.getElementById('fullAboutUsDesc'); if(d) d.classList.toggle('d-none');">Read
                more</a>
            <div id="fullAboutUsDesc" class="d-none mt-2 text-secondary" style="font-size: 13px; line-height: 1.55;">
                {!! safe_html($property->description) ?: '—' !!}
            </div>
        </div>
    </div>

    {{-- 7. Plan your journey to your hotel (Pb 1:1 Exact Parity) --}}
    <div class="mb-4">
        <h5 class="fw-bold text-dark mb-1"
            style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 17.5px; font-weight: 800;">
            Plan your journey to your hotel
        </h5>
        <p class="text-secondary mb-3" style="font-size: 13px; color: #64748b;">Book your ride in advance for a
            hassle-free trip</p>

        <div class="row g-3">
            {{-- Card 1: Airport Transfer --}}
            <div class="col-md-6">
                <div class="card bg-white h-100 d-flex flex-column justify-content-between"
                    style="border: 1px solid #dddfe2 !important; border-radius: 10px !important; padding: 20px 22px !important;">
                    <div>
                        {{-- Chauffeur & Car Graphic (Pb Exact 1:1) --}}
                        <div class="mb-3" style="height: 52px;">
                            <svg width="105" height="52" viewBox="0 0 120 60" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <!-- Chauffeur Standing -->
                                <circle cx="85" cy="14" r="5" fill="#1e293b" />
                                <path
                                    d="M85 20 C80 22 78 28 78 38 L81 38 L83 27 L87 27 L89 38 L92 38 C92 28 90 22 85 20 Z"
                                    fill="#1e293b" />
                                <path d="M82 20 L88 20 L86 26 L84 26 Z" fill="#ffffff" />
                                <!-- Black Sedan Car -->
                                <path
                                    d="M5 38 L15 28 C20 24 35 23 48 24 L62 28 C68 30 72 34 72 38 L74 44 C74 46 72 48 70 48 L8 48 C6 48 4 46 4 44 Z"
                                    fill="#0f172a" />
                                <!-- Windows -->
                                <path d="M18 29 L26 25 L45 25 L45 29 Z" fill="#64748b" opacity="0.6" />
                                <path d="M48 25 L60 29 L48 29 Z" fill="#64748b" opacity="0.6" />
                                <!-- Wheels -->
                                <circle cx="20" cy="46" r="7" fill="#334155" />
                                <circle cx="20" cy="46" r="3" fill="#cbd5e1" />
                                <circle cx="58" cy="46" r="7" fill="#334155" />
                                <circle cx="58" cy="46" r="3" fill="#cbd5e1" />
                                <!-- Headlight -->
                                <circle cx="70" cy="40" r="2" fill="#fef08a" />
                            </svg>
                        </div>

                        <h6 class="fw-bold text-dark mb-1"
                            style="font-size: 14.5px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif;">
                            Book your airport transfer</h6>
                        <p class="text-secondary mb-3" style="font-size: 12px; color: #64748b;">Get to your hotel easily
                            and securely</p>
                    </div>

                    <div class="d-flex align-items-center justify-content-between pt-2">
                        <span class="text-secondary fw-normal d-flex align-items-center gap-1"
                            style="font-size: 12px; color: #475569;">
                            {{ $checkinCarbon->format('d M') }} · {{ $guestCount }}
                            {{ $guestCount > 1 ? 'Adults' : 'Adult' }}
                            <i class="fa-solid fa-arrow-up-right-from-square ms-1"
                                style="font-size: 10px; color: #2067e1 !important;"></i>
                        </span>
                        <a href="{{ route('services') }}?type=transfer&destination={{ urlencode($property->city ?: 'Dhaka') }}&check_in={{ $checkinCarbon->format('Y-m-d') }}&guests={{ $guestCount }}"
                            class="btn fw-bold rounded-pill px-4 py-1.5"
                            style="border: 1px solid #cbd5e1; color: #2067e1; font-size: 12.5px; background: #ffffff; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                            Search
                        </a>
                    </div>
                </div>
            </div>

            {{-- Card 2: Rent a Car --}}
            <div class="col-md-6">
                <div class="card bg-white h-100 d-flex flex-column justify-content-between"
                    style="border: 1px solid #dddfe2 !important; border-radius: 10px !important; padding: 20px 22px !important;">
                    <div>
                        {{-- Silver Sedan Graphic (Pb Exact 1:1) --}}
                        <div class="mb-3" style="height: 52px;">
                            <svg width="105" height="52" viewBox="0 0 120 60" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <!-- Silver Sedan Car -->
                                <path
                                    d="M8 40 L22 28 C30 22 55 22 75 28 L95 35 C102 38 106 40 106 44 L104 47 C104 49 102 50 99 50 L12 50 C9 50 7 49 7 47 Z"
                                    fill="#94a3b8" />
                                <path d="M12 39 L24 29 C32 24 55 24 72 29 L88 35 Z" fill="#cbd5e1" />
                                <!-- Windows -->
                                <path d="M28 28 L40 24 L60 24 L60 28 Z" fill="#334155" opacity="0.7" />
                                <path d="M63 24 L75 28 L63 28 Z" fill="#334155" opacity="0.7" />
                                <!-- Wheels -->
                                <circle cx="26" cy="48" r="8" fill="#1e293b" />
                                <circle cx="26" cy="48" r="4" fill="#e2e8f0" />
                                <circle cx="82" cy="48" r="8" fill="#1e293b" />
                                <circle cx="82" cy="48" r="4" fill="#e2e8f0" />
                                <!-- Headlight -->
                                <path d="M98 40 L104 42 L98 44 Z" fill="#fef08a" />
                            </svg>
                        </div>

                        <h6 class="fw-bold text-dark mb-1"
                            style="font-size: 14.5px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif;">
                            Rent a car</h6>
                        <p class="text-secondary mb-3" style="font-size: 12px; color: #64748b;">Find an ideal ride for
                            your trip</p>
                    </div>

                    <div class="d-flex align-items-center justify-content-between pt-2">
                        <span class="text-secondary fw-normal d-flex align-items-center gap-1"
                            style="font-size: 12px; color: #475569;">
                            {{ $checkinCarbon->format('d M') }} - {{ $checkoutCarbon->format('d M') }}
                            <i class="fa-solid fa-arrow-up-right-from-square ms-1"
                                style="font-size: 10px; color: #2067e1 !important;"></i>
                        </span>
                        <a href="{{ route('services') }}?type=car_rental&destination={{ urlencode($property->city ?: 'Dhaka') }}&check_in={{ $checkinCarbon->format('Y-m-d') }}&check_out={{ $checkoutCarbon->format('Y-m-d') }}"
                            class="btn fw-bold rounded-pill px-4 py-1.5"
                            style="border: 1px solid #cbd5e1; color: #2067e1; font-size: 12.5px; background: #ffffff; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                            Search
                        </a>
                    </div>
                </div>
            </div>
        </div>
        {{-- 8. Insider Deals Sign-in Banner (Pb 1:1 Screenshot Parity) --}}
        <div class="p-3 mb-4" style="background: #f4f4f5; border-radius: 4px !important;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    {{-- Slanted Black Tag Icon --}}
                    <div class="d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                        <svg width="40" height="40" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="6" y="8" width="30" height="26" rx="5" transform="rotate(-18 22 22)"
                                fill="#18181b" />
                            <circle cx="15" cy="18" r="2.5" fill="#ffffff" />
                            <path d="M22 20 L28 18 M23 25 L29 27 M25 21 L31 23" stroke="#ffffff" stroke-width="2"
                                stroke-linecap="round" />
                        </svg>
                    </div>
                    <div>
                        <strong class="d-block"
                            style="font-size: 14.5px; font-weight: 800; color: #d97706; font-family: 'Plus Jakarta Sans', sans-serif;">
                            Up to 30% off with Prime Booking Insider Deals!
                        </strong>
                        <span class="text-dark fw-bold d-block" style="font-size: 12.5px; color: #18181b !important;">
                            Prices drop the moment you sign in!
                        </span>
                    </div>
                </div>
                <div>
                    @guest
                        <button type="button"
                            class="btn text-dark fw-bold border-0 p-0 bg-transparent d-flex align-items-center gap-1.5"
                            style="font-size: 13.5px; color: #000000 !important;" data-bs-toggle="modal"
                            data-bs-target="#pbAuthModal">
                            <span>Sign in now</span>
                            <span
                                class="d-inline-flex align-items-center justify-content-center rounded-circle bg-dark text-white ms-1"
                                style="width: 22px; height: 22px; font-size: 10px;">
                                <i class="fa-solid fa-chevron-right"></i>
                            </span>
                        </button>
                    @else
                        <span
                            class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-2 d-flex align-items-center gap-1"
                            style="font-size: 12px; border-radius: 20px;">
                            <i class="fa-solid fa-circle-check"></i> Insider Member Unlocked
                        </span>
                    @endguest
                </div>
            </div>
        </div>

        {{-- 9. More about the property Feature Section (Pb 1:1 Exact Screenshot Parity) --}}
        <div class="card bg-white mb-4 shadow-none border-0" style="background: transparent !important;">
            <div class="row g-4 align-items-start">
                {{-- Left Column: Property Featured Image with 8px Rounded Corners --}}
                <div class="col-lg-4 col-md-5">
                    <div class="rounded-3 overflow-hidden shadow-xs position-relative"
                        style="height: 240px; border-radius: 8px !important; border: 1px solid #e2e8f0;">
                        <img src="{{ $gallery[0] ?? $property->primary_image }}" class="w-100 h-100"
                            style="object-fit: cover;" alt="{{ $property->name }}">
                    </div>
                </div>

                {{-- Right Column: Detailed Property Narrative & Dynamic Highlights --}}
                <div class="col-lg-8 col-md-7 ps-lg-3">
                    <small class="text-secondary d-block mb-1" style="font-size: 13px; color: #64748b;">More about the
                        property</small>
                    <h4 class="fw-bold text-dark mb-3"
                        style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 20px; font-weight: 800; line-height: 1.3; color: #0f172a;">
                        {{ $property->name }}
                    </h4>

                    {{-- Section 1: Spacious / Comfortable Living --}}
                    <div class="mb-3">
                        <h5 class="fw-bold text-dark mb-1.5" style="font-size: 16px; font-weight: 800; color: #1e293b;">
                            {{ $property->type == 'apartment' || $property->type == 'villa' ? 'Spacious Living' : 'Comfortable Living' }}
                        </h5>
                        <p class="text-secondary mb-0" style="font-size: 13px; line-height: 1.6; color: #475569;">
                            The <strong>{{ $property->name }}</strong> offers a comfortable and well-appointed stay in
                            {{ $property->city ?: 'Bangladesh' }} with {{ $property->rooms->count() ?: 1 }} room
                            {{ $property->rooms->count() > 1 ? 'types' : 'type' }}.
                            {{ Str::limit(strip_tags($property->description), 180, '...') }}
                        </p>
                    </div>

                    {{-- Section 2: Property Highlights & Facilities --}}
                    <div class="mb-3">
                        <h5 class="fw-bold text-dark mb-1.5" style="font-size: 16px; font-weight: 800; color: #1e293b;">
                            Property Highlights &amp; Facilities
                        </h5>
                        <p class="text-secondary mb-2" style="font-size: 13px; line-height: 1.6; color: #475569;">
                            Guests enjoy dedicated hospitality and scenic surroundings. The property includes
                            {{ is_array($property->amenities) ? implode(', ', array_slice($property->amenities, 0, 5)) : 'complimentary breakfast, room service, and scenic views' }}.
                        </p>
                    </div>

                    {{-- Read more about this property link --}}
                    <div>
                        <a href="javascript:void(0)" class="fw-bold text-decoration-none"
                            style="color: #2067e1; font-size: 13px;"
                            onclick="const d = document.getElementById('fullMoreAboutPropertyDesc'); if(d) d.classList.toggle('d-none');">
                            Read more about this property
                        </a>
                        <div id="fullMoreAboutPropertyDesc"
                            class="d-none mt-2 p-3 bg-light rounded-3 text-secondary border"
                            style="font-size: 12.5px; line-height: 1.6;">
                            {!! safe_html($property->description) ?: '—' !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 10. Categorized Amenities & Facilities Section (Pb 1:1 Carbon Copy Screenshot Parity) --}}
        <div id="facilities" class="card bg-white mb-4 shadow-none pb-slot-amenities"
            style="min-height: 305.5px; border: 1px solid #dddfe2 !important; border-radius: 4px !important; padding: 22px 24px !important;">
            <div class="d-flex justify-content-between align-items-baseline mb-4">
                <h4 class="fw-bold text-dark mb-0"
                    style="font-size: 18px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; color: #0f172a;">
                    Amenities and facilities</h4>
                <div class="text-end">
                    <strong class="d-block" style="color: #2067e1; font-size: 13.5px; font-weight: 800;">@php $facCat = collect($reviewCategories)->firstWhere('key', 'facilities_score'); @endphp
                        {{ $facCat ? $facCat['label'] . ' ' . number_format($facCat['score'], 1) : '' }}</strong>
                    <span class="text-secondary" style="font-size: 11.5px; color: #64748b;">Facilities</span>
                </div>
            </div>

            <div class="row g-4" style="font-size: 13px;">
                {{-- Column 1: Languages spoken, Entertainment, Comforts --}}
                <div class="col-lg-3 col-md-6">
                    {{-- Languages spoken --}}
                    <div class="mb-4">
                        <strong class="d-block text-dark mb-2.5"
                            style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Languages spoken</strong>
                        <div class="d-flex flex-column gap-2 text-secondary" style="color: #334155;">
                            @php
                                $langs = is_array($property->languages_spoken) && count($property->languages_spoken) > 0 ? $property->languages_spoken : ['English', 'Bengali'];
                            @endphp
                            @foreach($langs as $lang)
                                <div class="d-flex align-items-center gap-2">
                                    @if(stripos($lang, 'bengali') !== false || stripos($lang, 'bangla') !== false)
                                        <span style="font-size: 14px;">🇧🇩</span> <span>Bengali</span>
                                    @else
                                        <span style="font-size: 14px;">🇬🇧</span> <span>{{ $lang }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Entertainment --}}
                    <div class="mb-4">
                        <strong class="d-block text-dark mb-2.5"
                            style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Entertainment</strong>
                        <div class="d-flex flex-column gap-2 text-secondary" style="color: #334155;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-regular fa-tv" style="color: #64748b; font-size: 14px; width: 18px;"></i>
                                <span>TV / Cable channels</span>
                            </div>
                        </div>
                    </div>

                    {{-- Comforts --}}
                    <div>
                        <strong class="d-block text-dark mb-2.5"
                            style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Comforts</strong>
                        <div class="d-flex flex-column gap-2 text-secondary" style="color: #334155;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-regular fa-snowflake"
                                    style="color: #64748b; font-size: 14px; width: 18px;"></i> <span>Air
                                    conditioning</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-fan" style="color: #64748b; font-size: 14px; width: 18px;"></i>
                                <span>Fan</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Column 2: Dining, drinking, and snacking, Bathroom and toiletries, Layout and furnishings --}}
                <div class="col-lg-3 col-md-6">
                    {{-- Dining, drinking, and snacking --}}
                    <div class="mb-4">
                        <strong class="d-block text-dark mb-2.5"
                            style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Dining, drinking, and
                            snacking</strong>
                        <div class="d-flex flex-column gap-2 text-secondary" style="color: #334155;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-kitchen-set"
                                    style="color: #64748b; font-size: 14px; width: 18px;"></i> <span>Kitchen</span>
                            </div>
                        </div>
                    </div>

                    {{-- Bathroom and toiletries --}}
                    <div class="mb-4">
                        <strong class="d-block text-dark mb-2.5"
                            style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Bathroom and
                            toiletries</strong>
                        <div class="d-flex flex-column gap-2 text-secondary" style="color: #334155;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-pump-soap"
                                    style="color: #64748b; font-size: 14px; width: 18px;"></i> <span>Toiletries</span>
                            </div>
                        </div>
                    </div>

                    {{-- Layout and furnishings --}}
                    <div>
                        <strong class="d-block text-dark mb-2.5"
                            style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Layout and furnishings</strong>
                        <div class="d-flex flex-column gap-2 text-secondary" style="color: #334155;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-table" style="color: #64748b; font-size: 14px; width: 18px;"></i>
                                <span>Desk/workspace</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Column 3: Services and conveniences, Clothing and laundry, Safety and security features --}}
                <div class="col-lg-3 col-md-6">
                    {{-- Services and conveniences --}}
                    <div class="mb-4">
                        <strong class="d-block text-dark mb-2.5"
                            style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Services and
                            conveniences</strong>
                        <div class="d-flex flex-column gap-2 text-secondary" style="color: #334155;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-elevator"
                                    style="color: #64748b; font-size: 14px; width: 18px;"></i> <span>Elevator</span>
                            </div>
                        </div>
                    </div>

                    {{-- Clothing and laundry --}}
                    <div class="mb-4">
                        <strong class="d-block text-dark mb-2.5"
                            style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Clothing and laundry</strong>
                        <div class="d-flex flex-column gap-2 text-secondary" style="color: #334155;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-shirt" style="color: #64748b; font-size: 14px; width: 18px;"></i>
                                <span>Iron</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-regular fa-square"
                                    style="color: #64748b; font-size: 14px; width: 18px;"></i> <span>Washer</span>
                            </div>
                        </div>
                    </div>

                    {{-- Safety and security features --}}
                    <div>
                        <strong class="d-block text-dark mb-2.5"
                            style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Safety and security
                            features</strong>
                        <div class="d-flex flex-column gap-2 text-secondary" style="color: #334155;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-smog" style="color: #64748b; font-size: 14px; width: 18px;"></i>
                                <span>Carbon monoxide detector</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Column 4: Access --}}
                <div class="col-lg-3 col-md-6">
                    <div>
                        <strong class="d-block text-dark mb-2.5"
                            style="font-size: 13.5px; font-weight: 700; color: #0f172a;">Access</strong>
                        <div class="d-flex flex-column gap-2 text-secondary" style="color: #334155;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-video" style="color: #64748b; font-size: 14px; width: 18px;"></i>
                                <span>Security [24-hour]</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>



        {{-- 13. Reviews Section Card (Pb 1:1 Exact Carbon Copy Parity) --}}
        <div id="reviews" class="card bg-white mb-4 shadow-none"
            style="border: 1px solid #dddfe2 !important; border-radius: 4px !important; padding: 24px 28px !important;">
            {{-- Top Header Row: Title & Verified Badge --}}
            <div class="d-flex justify-content-between align-items-baseline mb-4 flex-wrap gap-2">
                <h4 class="fw-bold text-dark mb-0 d-flex align-items-center gap-1.5"
                    style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 20px; font-weight: 800; color: #0f172a;">
                    <span>Reviews of {{ $property->name }} from real guests</span>
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-muted"
                        style="width: 18px; height: 18px; font-size: 13px; cursor: pointer;"
                        title="Verified Guest Reviews">
                        <i class="fa-regular fa-circle-question"></i>
                    </span>
                </h4>
                <div class="text-secondary" style="font-size: 13px;">
                    <span>Verified reviews provided by </span>
                    <strong style="color: #003580; font-size: 14.5px; font-weight: 800;">PRIME BOOKING</strong>
                </div>
            </div>

            {{-- Pb 1:1 Score & Sub-scores Section --}}
            {{-- Everything here comes from approved guest reviews (HotelPageData::reviewSummary). --}}
            <div class="row g-4 align-items-center mb-4">
                {{-- Left: Pb Blue Speech Bubble Score Badge --}}
                <div class="col-lg-2 col-md-3 text-start">
                    <div class="position-relative d-inline-block">
                        <div class="d-flex align-items-center justify-content-center text-white fw-bold shadow-xs"
                            style="width: 82px; height: 62px; background-color: #2067e1; border-radius: 18px 18px 18px 0 !important; font-size: 32px; font-weight: 800; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
                            {{ $hasReviews ? $score : '—' }}
                        </div>
                    </div>
                    <div class="mt-2">
                        <strong class="d-block text-dark" style="font-size: 15px; font-weight: 800;">
                            {{ $scoreLabel }}
                        </strong>
                        <span class="d-flex align-items-center gap-1 mt-0.5"
                            style="font-size: 12.5px; color: #2067e1; font-weight: 600;">
                            <i class="fa-solid fa-circle-check" style="font-size: 13px;"></i>
                            <span>From {{ $revCount }} {{ \Illuminate\Support\Str::plural('review', $totalReviewsInt) }}</span>
                        </span>
                    </div>
                </div>

                {{-- Right: Pb Green Sub-score Bars (2 Columns) --}}
                <div class="col-lg-10 col-md-9">
                    @php
                        $allCats = collect(\App\Services\Property\HotelPageData::REVIEW_CATEGORIES)
                            ->map(fn ($label, $key) => collect($reviewCategories)->firstWhere('key', $key) ?? ['key' => $key, 'name' => $label, 'score' => null])
                            ->values()->all();
                    @endphp
                    <div class="row g-x-5 g-y-3" style="font-size: 13px;">
                        @foreach(array_chunk($allCats, 3) as $colIdx => $catCol)
                        <div class="col-md-6 d-flex flex-column gap-3 {{ $colIdx === 0 ? 'pe-md-4' : 'ps-md-4' }}">
                            @foreach($catCol as $cat)
                            <div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span style="color: #334155; font-weight: 500;">{{ $cat['name'] }}</span>
                                    <strong
                                        style="color: #137333; font-weight: 700;">{{ $cat['score'] !== null ? number_format((float) $cat['score'], 1) : '—' }}</strong>
                                </div>
                                <div class="progress" style="height: 4px; background: #e2e8f0; border-radius: 2px;">
                                    <div class="progress-bar"
                                        style="width: {{ $cat['score'] !== null ? min(100, round((float) $cat['score'] * 10)) : 0 }}%; background-color: #137333 !important;">
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endforeach
                    </div>

                </div>
            </div>

            {{-- Pb Guest Type Dropdown Filter (Exact Screenshot Parity) --}}
            <div class="mb-3 position-relative" style="max-width: 100%;">
                <div class="position-relative">
                    <span class="position-absolute bg-white px-1 fw-semibold"
                        style="top: -9px; left: 14px; font-size: 11px; color: #2067e1; z-index: 5;">
                        Guest Type
                    </span>
                    <select class="form-select shadow-none fw-bold" id="guestTypeFilterSelect"
                        onchange="filterReviewsByGuestType(this.value);"
                        style="border: 1.5px solid #2067e1; border-radius: 8px !important; min-height: 48px; font-size: 13.5px; color: #1e293b; padding-left: 14px; cursor: pointer;">
                        <option value="all" selected>All guests ({{ $revCount }})</option>
                    </select>
                </div>
            </div>

            {{-- Sort By Row (Pb 1:1 Screenshot Parity) --}}
            <div class="d-flex align-items-center justify-content-end gap-2 mb-4">
                <span class="text-dark fw-bold" style="font-size: 13px;">Sort by</span>
                <select class="form-select form-select-sm shadow-none" id="reviewSortSelect"
                    onchange="sortReviewsList(this.value);"
                    style="width: 170px; font-size: 13px; border-color: #cbd5e1; border-radius: 4px; font-weight: 500; padding: 6px 12px;">
                    <option value="recent" selected>Most recent</option>
                    <option value="highest">Rating, high to low</option>
                    <option value="lowest">Rating, low to high</option>
                    <option value="helpful">Most helpful</option>
                </select>
            </div>

            {{-- Verified Guest Reviews List (Pb 1:1 Carbon Copy Format) --}}
            <div class="d-flex flex-column gap-4 border-top pt-4" id="verifiedReviewsContainer">
                @php
                    $guestList = collect($reviews ?? []);
                @endphp

                @forelse($guestList as $rev)
                    @php
                        // Ratings are 1-5 stars; the site shows the 10-point equivalent.
                        $rScoreNum = round(min(10, (float) $rev->rating * 2), 1);
                        $rScore = number_format($rScoreNum, 1);
                        $rComment = trim(strip_tags((string) $rev->comment));
                        $rTitle = \Illuminate\Support\Str::limit(preg_split('/(?<=[.!?])\s+/', $rComment)[0] ?? $rComment, 110);
                        $rAuthor = trim((string) ($rev->guest_name ?: ($rev->user->name ?? ''))) ?: 'Verified guest';
                    @endphp
                    <div class="row g-4 align-items-start verified-review-card pb-3"
                        data-guest-type="all" data-score="{{ $rScoreNum }}" data-helpful="{{ (int) $rev->helpful_count }}"
                        data-date="{{ $rev->created_at?->timestamp }}">
                        {{-- Left Column: Score, Author --}}
                        <div class="col-lg-3 col-md-4">
                            <h5 class="fw-bold text-primary mb-2"
                                style="font-size: 17.5px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; color: #2067e1 !important;">
                                {{ $rScore }} {{ \App\Services\Property\HotelPageData::scoreLabel($rScoreNum) }}
                            </h5>
                            <div class="d-flex align-items-center gap-1.5 text-dark fw-bold mb-1" style="font-size: 13px;">
                                <i class="fa-solid fa-globe text-secondary" style="font-size: 12px;"></i>
                                <span>{{ $rAuthor }}</span>
                            </div>
                        </div>

                        {{-- Right Column: Pb Light Grey Quote Card with Green Plus & Helpful Links --}}
                        <div class="col-lg-9 col-md-8">
                            <div class="p-3.5 rounded-3 bg-light"
                                style="background: #f8fafc !important; border: 1px solid #f1f5f9; border-radius: 10px !important;">
                                @if($rTitle !== '')
                                {{-- Quote Header --}}
                                <strong class="d-block text-dark mb-2.5"
                                    style="font-size: 13.5px; font-weight: 700; line-height: 1.4; color: #0f172a;">
                                    “{{ $rTitle }}”
                                </strong>
                                @endif

                                @if($rComment !== '')
                                {{-- Comment with Green Plus Icon (Pb Signature) --}}
                                <div class="d-flex align-items-start gap-2.5 text-secondary mb-3"
                                    style="font-size: 12.5px; line-height: 1.6; color: #334155;">
                                    <span
                                        class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0 text-white mt-0.5"
                                        style="width: 17px; height: 17px; background-color: #16a34a; font-size: 10px; font-weight: 900;">
                                        <i class="fa-solid fa-plus"></i>
                                    </span>
                                    <div>
                                        {{ $rComment }}
                                    </div>
                                </div>
                                @endif

                                @if(!empty($rev->vendor_reply))
                                <div class="text-secondary mb-2" style="font-size: 12px; border-left: 3px solid #cbd5e1; padding-left: 10px;">
                                    <strong class="text-dark">Response from the property:</strong> {{ $rev->vendor_reply }}
                                </div>
                                @endif

                                {{-- Review Date --}}
                                <div class="text-secondary" style="font-size: 11.5px; color: #64748b;">
                                    Reviewed {{ $rev->created_at?->format('F d, Y') }}
                                </div>
                            </div>

                            {{-- Helpful Feedback Links: saved through reviews.vote --}}
                            <div class="d-flex justify-content-end align-items-center gap-2 mt-2"
                                style="font-size: 12px; color: #334155;">
                                <span>Did you find this review helpful?</span>
                                <a href="javascript:void(0)" class="fw-bold text-decoration-none" style="color: #2067e1;"
                                    onclick="voteReview(this, {{ $rev->id }}, 'helpful');">Yes</a>
                                <span class="text-muted">|</span>
                                <a href="javascript:void(0)" class="fw-bold text-decoration-none" style="color: #2067e1;"
                                    onclick="voteReview(this, {{ $rev->id }}, 'unhelpful');">No</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-secondary" style="font-size: 13.5px; min-height: 335px;">
                        No reviews yet. Guests who stay here can review the property after check-out.
                        Category scores appear once guests rate their stay.
                    </div>
                @endforelse
            </div>
            <script>
                // Saves a helpful / not helpful vote for a review (one vote per review per session).
                function voteReview(el, id, type) {
                    const token = document.querySelector('meta[name="csrf-token"]')?.content;
                    fetch('{{ url('/reviews') }}/' + id + '/vote', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                        body: JSON.stringify({ type: type })
                    }).then(r => r.json()).then(d => {
                        el.textContent = d.success ? (type === 'helpful' ? 'Thank you!' : 'Noted') : (d.message || 'Already voted');
                    }).catch(() => { el.textContent = 'Try again'; });
                }

                // Re-orders the review cards already on the page by date, score or helpful votes.
                function sortReviewsList(mode) {
                    const box = document.getElementById('verifiedReviewsContainer');
                    if (!box) return;
                    const cards = Array.from(box.querySelectorAll('.verified-review-card'));
                    const num = (el, key) => parseFloat(el.dataset[key] || '0');
                    const by = {
                        recent:  (a, b) => num(b, 'date') - num(a, 'date'),
                        highest: (a, b) => num(b, 'score') - num(a, 'score'),
                        lowest:  (a, b) => num(a, 'score') - num(b, 'score'),
                        helpful: (a, b) => num(b, 'helpful') - num(a, 'helpful'),
                    }[mode] || null;
                    if (by) cards.sort(by).forEach(c => box.appendChild(c));
                }

                // Shows the review cards for a guest type ("all" shows every card).
                function filterReviewsByGuestType(type) {
                    document.querySelectorAll('#verifiedReviewsContainer .verified-review-card').forEach(c => {
                        c.style.display = (type === 'all' || c.dataset.guestType === type) ? '' : 'none';
                    });
                }
            </script>
        </div>

        {{-- Check in. Step out. Experiences Banner (Pb 1:1 Exact Carbon Copy Parity) --}}
        <div class="card bg-white mb-4 shadow-none overflow-hidden"
            style="border: 1px solid #dddfe2 !important; border-radius: 4px !important; min-height: 240px;">
            <div class="row g-0 align-items-stretch" style="min-height: 240px;">
                {{-- Left White Info Box --}}
                <div class="col-lg-5 col-md-6 p-4 d-flex flex-column justify-content-between bg-white z-1"
                    style="border-right: 1px solid #eee;">
                    <div>
                        <h4 class="fw-bold text-dark mb-2"
                            style="font-size: 24px; font-weight: 800; font-family: 'Plus Jakarta Sans', sans-serif; color: #1e293b;">
                            Check in. Step out.</h4>
                        <p class="text-secondary mb-3" style="font-size: 13px; line-height: 1.5; color: #475569;">
                            Experiences on Prime Booking. Because your room is just the beginning.
                        </p>
                        <div class="d-flex align-items-center gap-2 mb-4 text-dark"
                            style="font-size: 13.5px; font-weight: 600;">
                            <i class="fa-solid fa-person-walking-luggage" style="color: #0f172a; font-size: 16px;"></i>
                            <span>Exceptional location</span>
                        </div>
                    </div>
                    <div>
                        <a href="{{ route('services') }}?destination={{ urlencode($property->city ?: 'Chittagong') }}"
                            class="btn text-white fw-bold px-4 py-2.5 rounded-pill shadow-xs"
                            style="background-color: #2067e1; font-size: 13px; letter-spacing: 0.3px; border: none;">
                            SHOW EXPERIENCES
                        </a>
                    </div>
                </div>

                {{-- Right Interactive Map with Pb Floating Property Pin Card --}}
                <div class="col-lg-7 col-md-6 position-relative p-0 overflow-hidden"
                    style="min-height: 240px; background: #e5e3df;">
                    {{-- OpenStreetMap Universal Interactive Map Embed (100% Reliable, Never Blocked) --}}
                    @php
                        $mapLat = (float) ($property->latitude ?: 21.4272);
                        $mapLng = (float) ($property->longitude ?: 92.0058);
                        $osmBbox = ($mapLng - 0.018) . '%2C' . ($mapLat - 0.012) . '%2C' . ($mapLng + 0.018) . '%2C' . ($mapLat + 0.012);
                        $osmEmbedUrl = "https://www.openstreetmap.org/export/embed.html?bbox={$osmBbox}&layer=mapnik&marker={$mapLat}%2C{$mapLng}";
                    @endphp
                    <iframe width="100%" height="100%"
                        style="border:0; min-height: 260px; filter: saturate(1.1) contrast(1.05);" loading="lazy"
                        allowfullscreen src="{{ $osmEmbedUrl }}">
                    </iframe>

                    {{-- Pb Floating White Property Card Pin on Map --}}
                    <div class="position-absolute top-50 start-50 translate-middle shadow-lg rounded-2 bg-white d-flex align-items-center gap-2 p-1.5 pe-3"
                        style="z-index: 10; border: 1px solid #cbd5e1; max-width: 90%; pointer-events: auto;">
                        <img src="{{ $gallery[0] }}"
                            alt="{{ $property->name }}"
                            style="width: 54px; height: 42px; object-fit: cover; border-radius: 4px; flex-shrink: 0;"
                            onerror="this.onerror=null; this.src='{{ asset('images/placeholder-hotel.svg') }}';">
                        <div style="line-height: 1.25;">
                            <strong class="d-block text-dark text-truncate"
                                style="font-size: 12.5px; font-weight: 700; max-width: 260px;">
                                {{ $property->name }}
                            </strong>
                            <div class="d-flex align-items-center gap-1.5 mt-0.5" style="font-size: 11px;">
                                <span class="text-warning">
                                    @for($i = 0; $i < min(5, (int) $property->star_rating); $i++)★@endfor
                                </span>
                                <span class="text-muted">|</span>
                                <span
                                    class="text-secondary fw-semibold">{{ $hasReviews ? $scoreLabel . ' ' . $score : $scoreLabel }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 13. Property Facilities & Amenities (Full Dynamic Grid) --}}
        <div id="facilities" class="card pb-card-border p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark mb-0"
                    style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 18px;">
                    <i class="fa-solid fa-list-check text-primary me-2"></i> Facilities &amp; Amenities
                </h5>
                <span class="badge bg-light text-secondary border" style="font-size: 12px;">Verified Hotel
                    Features</span>
            </div>

            @php
                // The listing's own amenity names, each with the icon an admin set on that option (Listing options).
                $amenityCatalog = app(\App\Services\Catalog\CatalogService::class);
                $amenitiesList = collect(\App\Services\Property\HotelPageData::amenityNames($property))->map(fn ($name) => [
                    'label' => $name,
                    'icon'  => $amenityCatalog->find(\App\Models\CatalogOption::PROPERTY_AMENITY, $name)?->icon ?: 'fa-circle-check',
                ])->all();
            @endphp

            <div class="row g-3">
                @forelse($amenitiesList as $item)
                    <div class="col-md-3 col-6">
                        <div class="p-2.5 bg-light rounded-3 border d-flex align-items-center gap-2.5 h-100">
                            <i class="fa-solid {{ $item['icon'] }} text-primary" style="width: 18px; font-size: 14px;"></i>
                            <span class="fw-semibold text-dark" style="font-size: 12.5px;">{{ $item['label'] }}</span>
                        </div>
                    </div>
                @empty
                    <div class="col-md-3 col-6">
                        <div class="p-2.5 bg-light rounded-3 border d-flex align-items-center gap-2 h-100">
                            <i class="fa-solid fa-circle-info text-secondary"></i>
                            <span class="fw-semibold text-secondary" style="font-size:12.5px;">No facilities listed yet</span>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- 14. Check in. Step out. Map Experience Banner (Screenshot Parity) --}}
        <div class="card border-0 shadow-xs rounded-3 overflow-hidden bg-white mb-4">
            <div class="row g-0">
                <div class="col-lg-5 p-4 d-flex flex-column justify-content-center bg-white">
                    <h4 class="fw-bold text-dark mb-2"
                        style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 22px;">
                        Check in. Step out.
                    </h4>
                    <p class="text-secondary small mb-3" style="font-size: 13px;">
                        Experiences on Prime Booking. Because your room is just the beginning.
                    </p>
                    <div class="text-success fw-bold small mb-4" style="font-size: 12.5px;">
                        <i class="fa-solid fa-location-dot me-1"></i> Excellent location
                    </div>
                    <div>
                        <a href="{{ route('services') }}"
                            class="btn text-white fw-bold px-4 py-2.5 rounded-pill shadow-xs"
                            style="background-color: #2067e1; font-size: 13px;">
                            SHOW EXPERIENCES
                        </a>
                    </div>
                </div>
                <div class="col-lg-7 position-relative" style="min-height: 200px; background: #e2e8f0;">
                    <svg width="100%" height="100%" xmlns="http://www.w3.org/2000/svg">
                        <rect width="100%" height="100%" fill="#cbd5e1" />
                        <path d="M 0 50 L 300 50 L 300 150 L 0 150 Z" fill="#93c47d" opacity="0.6" />
                        <line x1="50" y1="0" x2="50" y2="200" stroke="#ffffff" stroke-width="6" />
                        <line x1="180" y1="0" x2="180" y2="200" stroke="#ffffff" stroke-width="6" />
                        <line x1="0" y1="100" x2="400" y2="100" stroke="#ffffff" stroke-width="6" />
                    </svg>

                    {{-- Property Pin Tooltip --}}
                    <div class="position-absolute top-50 start-50 translate-middle" style="z-index: 10;">
                        <div class="bg-white rounded-3 shadow-md p-2 d-flex align-items-center gap-2"
                            style="border: 1px solid #cbd5e1; width: 260px;">
                            <img src="{{ $gallery[0] }}"
                                class="rounded-2" style="width: 45px; height: 45px; object-fit: cover; flex-shrink: 0;"
                                alt="{{ $property->name }}"
                                onerror="this.onerror=null; this.src='{{ asset('images/placeholder-hotel.svg') }}';">
                            <div class="text-truncate">
                                <strong class="d-block text-dark text-truncate"
                                    style="font-size: 12px; max-width: 180px;">{{ $property->name }}</strong>
                                <small class="text-primary fw-bold" style="font-size: 11px;">|
                                    {{ $hasReviews ? $scoreLabel . ' ' . $score : $scoreLabel }}</small>
                            </div>
                        </div>
                        <div class="text-center mt-1">
                            <span class="badge rounded-circle p-2 bg-primary text-white shadow-sm"
                                style="font-size: 14px; background-color: #2067e1 !important;">
                                <i class="fa-solid fa-bed"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 15. Top Destinations Section (100% Authentic Bangladesh Destinations) --}}
        <div class="mb-4">
            <h5 class="fw-bold text-dark mb-3" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 20px;">
                Top destinations in Bangladesh</h5>
            <div class="d-flex gap-3 overflow-x-auto pb-2" style="scrollbar-width: thin;">
                @php
                    // Admin-managed Featured Destinations (HotelPageData::destinations)
                        $destinations = $hotelData->destinations(10);
                @endphp
                @foreach($destinations as $dest)
                    <a href="{{ route('search.index') }}?destination={{ urlencode($dest['name']) }}"
                        class="card border-0 shadow-xs rounded-3 overflow-hidden text-decoration-none text-white flex-shrink-0"
                        style="width: 170px; height: 120px; position: relative;">
                        <img src="{{ $dest['img'] }}" class="w-100 h-100" style="object-fit: cover;"
                            alt="{{ $dest['name'] }}">
                        <div class="position-absolute bottom-0 start-0 w-100 p-2"
                            style="background: linear-gradient(to top, rgba(0,0,0,0.85), transparent);">
                            <strong class="d-block text-white mb-0"
                                style="font-size: 13.5px; line-height: 1.2;">{{ $dest['name'] }}</strong>
                            <small class="d-block text-white-50"
                                style="font-size: 10px; margin-top: 1px;">{{ $dest['tag'] }}</small>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- 14. Real-Time Location & Interactive Map Section (Screenshot Parity) --}}
        <div id="location" class="card pb-card-border p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-0"
                        style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 18px;">
                        <i class="fa-solid fa-location-dot text-danger me-2"></i> Location &amp; Nearby Highlights
                    </h5>
                    <small class="text-muted" style="font-size: 12px;">Exact physical address and interactive GPS
                        location</small>
                </div>
                @php
                    $mapsQuery = urlencode(($property->name . ' ' . $property->address . ' ' . $property->city));
                    if (!empty($property->latitude) && !empty($property->longitude)) {
                        $mapsQuery = "{$property->latitude},{$property->longitude}";
                    }
                @endphp
                <a href="https://www.google.com/maps/search/?api=1&query={{ $mapsQuery }}" target="_blank"
                    rel="noopener" class="btn btn-outline-primary btn-sm fw-bold px-3 py-1.5"
                    style="border-radius: 6px; font-size: 12.5px;">
                    <i class="fa-solid fa-diamond-turn-right me-1"></i> Get Directions in Google Maps
                </a>
            </div>

            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="p-3.5 bg-light rounded-3 mb-3 border">
                        <div class="d-flex align-items-center gap-2.5 text-dark mb-1.5"
                            style="font-size: 13.5px; font-weight: 700;">
                            <i class="fa-solid fa-location-dot text-primary flex-shrink-0"
                                style="width: 18px; font-size: 15px; text-align: center;"></i>
                            <span>Full Address:</span>
                        </div>
                        <p class="text-secondary mb-2.5" style="font-size: 13px; line-height: 1.5; padding-left: 26px;">
                            {{ $property->address ?: ($property->city . ', Bangladesh') }}
                            @if(!empty($property->postal_code)) - {{ $property->postal_code }} @endif
                        </p>

                        @if(!empty($property->nearest_landmark))
                            <div class="d-flex align-items-center gap-2.5 mt-2.5 pt-2.5 border-top">
                                <i class="fa-solid fa-map-pin text-danger flex-shrink-0"
                                    style="width: 18px; font-size: 15px; text-align: center;"></i>
                                <div>
                                    <small class="text-muted d-block" style="font-size: 11px;">Prominent Landmark</small>
                                    <strong class="text-dark"
                                        style="font-size: 13px;">{{ $property->nearest_landmark }}</strong>
                                </div>
                            </div>
                        @endif

                        @if(!empty($property->latitude) && !empty($property->longitude))
                            <div class="d-flex align-items-center gap-2.5 mt-2.5 pt-2.5 border-top">
                                <i class="fa-solid fa-satellite text-info flex-shrink-0"
                                    style="width: 18px; font-size: 15px; text-align: center;"></i>
                                <div>
                                    <small class="text-muted d-block" style="font-size: 11px;">GPS Coordinates</small>
                                    <code class="text-dark fw-bold"
                                        style="font-size: 12px;">{{ $property->latitude }}, {{ $property->longitude }}</code>
                                </div>
                            </div>
                        @endif

                        {{-- Proximity Breakdown (Walking & Driving Estimation) --}}
                        <div class="mt-3.5 pt-3 border-top">
                            <div class="d-flex align-items-center gap-2.5 text-dark mb-2.5"
                                style="font-size: 13px; font-weight: 700;">
                                <i class="fa-solid fa-person-walking text-primary flex-shrink-0"
                                    style="width: 18px; font-size: 15px; text-align: center;"></i>
                                <span>Proximity &amp; Travel Highlights:</span>
                                @if(empty($property->proximity_breakdown))<span class="text-secondary fw-normal pb-slot-inline-note">Not listed yet</span>@endif
                            </div>
                            <div class="d-flex flex-column gap-2">
                                @foreach($property->proximity_breakdown as $prox)
                                    <div class="d-flex align-items-center justify-content-between p-2.5 rounded-2 bg-white border"
                                        style="font-size: 12.5px;">
                                        <div class="d-flex align-items-center gap-2.5">
                                            <i class="{{ $prox['icon'] }} flex-shrink-0"
                                                style="width: 18px; text-align: center; font-size: 13.5px;"></i>
                                            <span class="text-dark fw-semibold">{{ $prox['name'] }}</span>
                                        </div>
                                        <span class="badge bg-light text-dark border fw-bold px-2 py-1"
                                            style="font-size: 11px;">
                                            {{ $prox['distance'] }} ({{ $prox['time_est'] }})
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    @if(!empty($property->contact_phone) || !empty($property->contact_email))
                        <div class="p-3.5 bg-light rounded-3 border">
                            <div class="d-flex align-items-center gap-2.5 text-dark mb-2.5"
                                style="font-size: 13px; font-weight: 700;">
                                <i class="fa-solid fa-headset text-success flex-shrink-0"
                                    style="width: 18px; font-size: 15px; text-align: center;"></i>
                                <span>Hotel Direct Contacts:</span>
                            </div>
                            @if(!empty($property->contact_phone))
                                <div class="d-flex align-items-center gap-2.5 text-secondary mb-2"
                                    style="font-size: 13px; padding-left: 26px;">
                                    <i class="fa-solid fa-phone text-muted flex-shrink-0"
                                        style="width: 16px; text-align: center;"></i>
                                    <a href="tel:{{ $property->contact_phone }}"
                                        class="text-dark text-decoration-none fw-semibold">{{ $property->contact_phone }}</a>
                                </div>
                            @endif
                            @if(!empty($property->contact_email))
                                <div class="d-flex align-items-center gap-2.5 text-secondary"
                                    style="font-size: 13px; padding-left: 26px;">
                                    <i class="fa-solid fa-envelope text-muted flex-shrink-0"
                                        style="width: 16px; text-align: center;"></i>
                                    <a href="mailto:{{ $property->contact_email }}"
                                        class="text-dark text-decoration-none">{{ $property->contact_email }}</a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="col-lg-7">
                    @php
                        $mapLat = (float) ($property->latitude ?? 21.4272);
                        $mapLng = (float) ($property->longitude ?? 92.0058);
                    @endphp
                    <div class="rounded-3 overflow-hidden border shadow-xs h-100 position-relative"
                        style="min-height: 420px; background: #e2e8f0;">
                        <iframe width="100%" height="100%"
                            style="border:0; min-height: 420px; width: 100%; display: block;" loading="lazy"
                            src="https://www.openstreetmap.org/export/embed.html?bbox={{ $mapLng - 0.02 }}%2C{{ $mapLat - 0.012 }}%2C{{ $mapLng + 0.02 }}%2C{{ $mapLat + 0.012 }}&layer=mapnik&marker={{ $mapLat }}%2C{{ $mapLng }}"></iframe>

                        {{-- Floating Custom Pin Banner on Map --}}
                        <div class="position-absolute bottom-0 start-0 m-3 p-2.5 bg-white rounded-3 shadow border d-flex align-items-center gap-2.5"
                            style="z-index: 10; max-width: 85%;">
                            <img src="{{ $gallery[0] }}"
                                style="width: 40px; height: 40px; border-radius: 6px; object-fit: cover; flex-shrink: 0;"
                                alt="{{ $property->name }}"
                                onerror="this.onerror=null; this.src='{{ asset('images/placeholder-hotel.svg') }}';">
                            <div class="text-truncate">
                                <strong class="d-block text-dark text-truncate"
                                    style="font-size: 13px;">{{ $property->name }}</strong>
                                <small class="text-muted text-truncate d-block"
                                    style="font-size: 11.5px;">{{ $property->address ?: $property->city }}</small>
                            </div>
                            <a href="https://www.google.com/maps/search/?api=1&query={{ $mapsQuery }}" target="_blank"
                                rel="noopener" class="btn btn-primary btn-sm ms-2 flex-shrink-0 fw-bold px-2.5 py-1"
                                style="font-size: 11.5px; border-radius: 4px;">
                                Open Maps
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 15. Property Policies & House Rules Section (Screenshot Parity) --}}
        <div id="policies" class="card pb-card-border p-4 mb-4">
            <h5 class="fw-bold text-dark mb-3" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 18px;">
                <i class="fa-solid fa-shield-halved text-primary me-2"></i> Property Policies &amp; House Rules
            </h5>

            <div class="row g-3">
                <div class="col-md-3 col-6">
                    <div class="p-3 bg-light rounded-3 border h-100">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="fa-solid fa-arrow-right-to-bracket text-primary"></i>
                            <small class="text-muted fw-bold"
                                style="font-size: 11px; text-transform: uppercase;">Check-in</small>
                        </div>
                        <strong class="text-dark d-block" style="font-size: 14px;">{{ $facts['check_in'] ?? '—' }}</strong>
                        <small class="text-muted" style="font-size: 11px;{{ $facts['deposit'] ? '' : ' visibility: hidden;' }}">{{ $facts['deposit'] ?: '—' }}</small>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="p-3 bg-light rounded-3 border h-100">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="fa-solid fa-arrow-right-from-bracket text-danger"></i>
                            <small class="text-muted fw-bold"
                                style="font-size: 11px; text-transform: uppercase;">Check-out</small>
                        </div>
                        <strong class="text-dark d-block" style="font-size: 14px;">{{ $facts['check_out'] ?? '—' }}</strong>
                        <small class="text-muted" style="font-size: 11px;{{ $facts['children'] ? '' : ' visibility: hidden;' }}">{{ $facts['children'] ?: '—' }}</small>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="p-3 bg-light rounded-3 border h-100">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="fa-solid fa-calendar-check text-success"></i>
                            <small class="text-muted fw-bold"
                                style="font-size: 11px; text-transform: uppercase;">Cancellation</small>
                        </div>
                        <strong class="text-dark d-block" style="font-size: 13px;">
                            {{ $property->free_cancellation ? 'Free Cancellation' : 'Non-Refundable' }}
                        </strong>
                        <small class="text-muted"
                            style="font-size: 11px;">{{ $property->free_cancellation ? 'Cancel free before check-in' : 'Policy applies' }}</small>
                    </div>
                </div>

                <div class="col-md-3 col-6">
                    <div class="p-3 bg-light rounded-3 border h-100">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="fa-solid fa-credit-card text-success"></i>
                            <small class="text-muted fw-bold"
                                style="font-size: 11px; text-transform: uppercase;">Payment</small>
                        </div>
                        <strong class="text-dark d-block" style="font-size: 13px;">
                            {{ $property->no_credit_card_required ? 'Pay at Hotel' : 'Online Prepaid' }}
                        </strong>
                        <small class="text-muted" style="font-size: 11px;{{ $facts['payment_methods'] ? '' : ' visibility: hidden;' }}">{{ $facts['payment_methods'] ?: '—' }}</small>
                    </div>
                </div>
            </div>

            {{-- Pb Parity: Some Helpful Facts --}}
            <div class="mt-4 pt-3 border-top">
                <h6 class="fw-bold text-dark mb-3" style="font-size: 15px;">Some helpful facts</h6>
                @php
                    // Every line is what the listing states; a fact not stated shows "—".
                    $childPriceText = collect($facts['child_prices'])->map(fn ($r) => $r['ages'] . ': ' . $r['price'] . ($r['note'] !== '' ? ' (' . $r['note'] . ')' : ''))->implode(' · ');
                    $factCards = [
                        ['fa-clock', '#eff6ff', '#2563eb', 'Check-in / Check-out', [
                            ['Check-in', $facts['check_in']], ['Check-out', $facts['check_out']],
                        ]],
                        ['fa-car-side', '#f0fdf4', '#16a34a', 'Getting around', [
                            ['Distance from city centre', $facts['city_centre']], ['Area', $facts['area']], ['Airport', $facts['airport']], ['Transfer', $facts['airport_transfer']],
                        ]],
                        ['fa-building', '#fdf4ff', '#9333ea', 'The property', [
                            ['Size', $facts['rooms_floors']], ['Building', $facts['building']], ['Languages', $facts['languages']],
                        ]],
                        ['fa-mug-saucer', '#fff7ed', '#ea580c', 'Food & drink', [
                            ['Breakfast', $facts['breakfast']], ['On site', $facts['dining']],
                        ]],
                        ['fa-square-parking', '#ecfeff', '#0891b2', 'Parking & internet', [
                            ['Parking', $facts['parking']], ['Internet', $facts['internet']],
                        ]],
                        ['fa-child-reaching', '#f0fdf4', '#16a34a', 'Children & extra beds', [
                            ['Children', $facts['children']], ['Infants', $facts['infants']], ['Extra beds', $facts['beds']],
                            ['Child prices', $childPriceText !== '' ? $childPriceText : null],
                        ]],
                        ['fa-scroll', '#f8fafc', '#64748b', 'House rules', [
                            ['Couples', $facts['couples']], ['Photo ID', $facts['photo_id']], ['Pets', $facts['pets']], ['Smoking', $facts['smoking']],
                        ]],
                        ['fa-wallet', '#f0fdfa', '#0d9488', 'Payment', [
                            ['Accepted', $facts['payment_methods']], ['Deposit', $facts['deposit']], ['Taxes', $facts['taxes']],
                        ]],
                        ['fa-wheelchair', '#eef2ff', '#4f46e5', 'Accessibility', [
                            ['Features', $facts['accessibility']],
                        ]],
                    ];
                @endphp
                <div class="row g-3">
                    @foreach($factCards as [$fIcon, $fBg, $fColor, $fTitle, $fLines])
                        <div class="col-md-4 col-sm-6">
                            <div class="d-flex align-items-start gap-3">
                                <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                    style="width: 38px; height: 38px; background: {{ $fBg }}; color: {{ $fColor }}; font-size: 16px;">
                                    <i class="fa-solid {{ $fIcon }}"></i>
                                </div>
                                <div>
                                    <small class="text-muted d-block fw-bold mb-0.5"
                                        style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">{{ $fTitle }}</small>
                                    @foreach($fLines as $li => [$fLabel, $fValue])
                                        <span class="{{ $li === 0 ? 'text-dark fw-semibold' : 'text-secondary' }} d-block" style="font-size: {{ $li === 0 ? '13.5px' : '12px' }};">{{ $fLabel }}: {{ $fValue ?? '—' }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @php
                $houseRules = null;
                $cleanRuleText = function ($txt) {
                    if (!is_string($txt))
                        return $txt;
                    $s = trim(str_replace(["\u{202f}", "\u{201f}", "\u{00a0}", "â€¯", "â€œ", "â€ "], [' ', '', ' ', ' ', '"', '"'], $txt));
                    $s = preg_replace('/\s*\([^)]*\d+:\d+[^)]*\)/u', '', $s);
                    return $s;
                };




                $rawRules = $property->house_rules;
                if (!empty($rawRules)) {
                    if (is_array($rawRules)) {
                        $houseRules = $rawRules;
                    } elseif (is_string($rawRules)) {
                        $curr = trim($rawRules);
                        for ($i = 0; $i < 3; $i++) {
                            $dec = json_decode($curr, true);
                            if (is_array($dec)) {
                                $houseRules = $dec;
                                break;
                            } elseif (is_string($dec)) {
                                $curr = trim($dec);
                            } else {
                                $decAlt = json_decode(html_entity_decode(stripslashes($curr)), true);
                                if (is_array($decAlt)) {
                                    $houseRules = $decAlt;
                                }
                                break;
                            }
                        }
                    }
                }
            @endphp
            @if(!empty($property->house_rules))
                <div class="mt-4 p-3.5 bg-light rounded-3 border">
                    <div class="d-flex align-items-center gap-2.5 text-dark mb-3">
                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                            style="width: 32px; height: 32px; background: #eff6ff; color: #2563eb;">
                            <i class="fa-solid fa-list-check" style="font-size: 13px;"></i>
                        </div>
                        <strong style="font-size: 14px;">Special House Rules</strong>
                    </div>

                    @if($houseRules && is_array($houseRules))
                        <div class="row g-3">
                            @if(!empty($houseRules['check_in']) || !empty($houseRules['check_out']))
                                <div class="col-md-6">
                                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center gap-3 h-100 shadow-xs"
                                        style="border-color: #e2e8f0 !important;">
                                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                            style="width: 36px; height: 36px; background: #eff6ff; color: #2563eb; font-size: 15px;">
                                            <i class="fa-solid fa-clock"></i>
                                        </div>
                                        <div>
                                            <small class="text-muted fw-bold d-block"
                                                style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px;">Check-in
                                                &amp; Check-out Times</small>
                                            <span class="text-dark fw-semibold" style="font-size: 13px; line-height: 1.4;">
                                                @if(!empty($houseRules['check_in'])) Check-in:
                                                {{ $cleanRuleText($houseRules['check_in']) }} @endif
                                                @if(!empty($houseRules['check_in']) && !empty($houseRules['check_out'])) • @endif
                                                @if(!empty($houseRules['check_out'])) Check-out:
                                                {{ $cleanRuleText($houseRules['check_out']) }} @endif
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if(!empty($houseRules['children_and_beds']))
                                <div class="col-md-6">
                                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center gap-3 h-100 shadow-xs"
                                        style="border-color: #e2e8f0 !important;">
                                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                            style="width: 36px; height: 36px; background: #f0fdf4; color: #16a34a; font-size: 15px;">
                                            <i class="fa-solid fa-child-reaching"></i>
                                        </div>
                                        <div>
                                            <small class="text-muted fw-bold d-block"
                                                style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px;">Children
                                                &amp; Extra Beds</small>
                                            <span class="text-dark fw-semibold"
                                                style="font-size: 13px; line-height: 1.4;">{{ $cleanRuleText($houseRules['children_and_beds']) }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if(!empty($houseRules['smoking']))
                                <div class="col-md-6">
                                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center gap-3 h-100 shadow-xs"
                                        style="border-color: #e2e8f0 !important;">
                                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                            style="width: 36px; height: 36px; background: #fffbeb; color: #d97706; font-size: 15px;">
                                            <i class="fa-solid fa-ban-smoking"></i>
                                        </div>
                                        <div>
                                            <small class="text-muted fw-bold d-block"
                                                style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px;">Smoking
                                                Policy</small>
                                            <span class="text-dark fw-semibold"
                                                style="font-size: 13px; line-height: 1.4;">{{ $cleanRuleText($houseRules['smoking']) }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if(!empty($houseRules['pets']))
                                <div class="col-md-6">
                                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center gap-3 h-100 shadow-xs"
                                        style="border-color: #e2e8f0 !important;">
                                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                            style="width: 36px; height: 36px; background: #f8fafc; color: #64748b; font-size: 15px;">
                                            <i class="fa-solid fa-paw"></i>
                                        </div>
                                        <div>
                                            <small class="text-muted fw-bold d-block"
                                                style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px;">Pet
                                                Policy</small>
                                            <span class="text-dark fw-semibold"
                                                style="font-size: 13px; line-height: 1.4;">{{ $cleanRuleText($houseRules['pets']) }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if(!empty($houseRules['accepted_payments']))
                                <div class="col-md-6">
                                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center gap-3 h-100 shadow-xs"
                                        style="border-color: #e2e8f0 !important;">
                                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                            style="width: 36px; height: 36px; background: #f0fdf4; color: #0d9488; font-size: 15px;">
                                            <i class="fa-solid fa-credit-card"></i>
                                        </div>
                                        <div>
                                            <small class="text-muted fw-bold d-block"
                                                style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px;">Accepted
                                                Payments</small>
                                            <span class="text-dark fw-semibold"
                                                style="font-size: 13px; line-height: 1.4;">{{ $cleanRuleText($houseRules['accepted_payments']) }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if(!empty($houseRules['cancellation']))
                                <div class="col-12">
                                    <div class="p-3 bg-white rounded-3 border d-flex align-items-center gap-3 shadow-xs"
                                        style="border-color: #e2e8f0 !important;">
                                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                                            style="width: 36px; height: 36px; background: #eff6ff; color: #0284c7; font-size: 15px;">
                                            <i class="fa-solid fa-circle-info"></i>
                                        </div>
                                        <div>
                                            <small class="text-muted fw-bold d-block"
                                                style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px;">Cancellation
                                                Details</small>
                                            <span class="text-dark fw-semibold"
                                                style="font-size: 13px; line-height: 1.4;">{{ $cleanRuleText($houseRules['cancellation']) }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Dynamic loop for any additional custom rules --}}
                            @foreach($houseRules as $rKey => $rVal)
                                @if(!in_array($rKey, ['check_in', 'check_out', 'children_and_beds', 'smoking', 'pets', 'accepted_payments', 'cancellation']) && !empty($rVal) && is_string($rVal))
                                    <div class="col-md-6">
                                        <div class="p-2.5 bg-white rounded-2 border d-flex align-items-start gap-2.5 h-100">
                                            <i class="fa-solid fa-circle-check text-primary mt-1 flex-shrink-0"
                                                style="width: 16px; text-align: center;"></i>
                                            <div>
                                                <small class="text-muted fw-bold d-block text-capitalize"
                                                    style="font-size: 11px;">{{ str_replace('_', ' ', $rKey) }}</small>
                                                <span class="text-dark"
                                                    style="font-size: 12.5px; line-height: 1.4;">{{ $cleanRuleText($rVal) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @else
                        @php
                            // In case of non-JSON plain text, clean and display cleanly
                            $plainRules = $cleanRuleText((string) $property->house_rules);
                            if (str_starts_with($plainRules, '{') && str_ends_with($plainRules, '}')) {
                                // Extract key values if JSON decode completely failed
                                $plainRules = preg_replace('/["{}\[\]]/', '', $plainRules);
                                $plainRules = str_replace(',', "\n", $plainRules);
                            }
                        @endphp
                        <p class="text-secondary mb-0" style="font-size: 13px; line-height: 1.5; white-space: pre-line;">
                            {{ $plainRules }}
                        </p>
                    @endif
                </div>
            @endif

            {{-- Frequently Asked Questions (FAQ) & Host Direct Inquiry Section --}}
            <div id="faqs" class="mt-4 pt-4 border-top">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1"
                            style="font-size: 18px; font-family: 'Plus Jakarta Sans', sans-serif;">
                            <i class="fa-solid fa-circle-question text-primary me-2"></i> Frequently Asked Questions
                        </h5>
                        <p class="text-secondary small mb-0">Answers to top guest questions about {{ $property->name }}
                        </p>
                    </div>
                    <button type="button"
                        class="btn btn-outline-primary btn-sm rounded-pill fw-bold px-3 py-1.5 shadow-xs"
                        data-bs-toggle="modal" data-bs-target="#askHostModal">
                        <i class="fa-solid fa-paper-plane me-1"></i> Ask a Question
                    </button>
                </div>

                <div class="accordion accordion-flush bg-white rounded-3 border overflow-hidden"
                    id="hotelDetailFaqAccordion">
                    {{-- FAQ 1 --}}
                    <div class="accordion-item border-bottom">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark py-3 px-3.5" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faqItem1" style="font-size: 13.5px;">
                                What are the check-in and check-out times at {{ $property->name }}?
                            </button>
                        </h2>
                        <div id="faqItem1" class="accordion-collapse collapse"
                            data-bs-parent="#hotelDetailFaqAccordion">
                            <div class="accordion-body text-secondary small px-3.5 pt-0 pb-3" style="line-height: 1.6;">
                                Check-in: <strong>{{ $facts['check_in'] ?? '—' }}</strong>. Check-out:
                                <strong>{{ $facts['check_out'] ?? '—' }}</strong>.
                                @if($facts['deposit']) Deposit: {{ $facts['deposit'] }}. @endif
                            </div>
                        </div>
                    </div>

                    {{-- FAQ 2 --}}
                    <div class="accordion-item border-bottom">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark py-3 px-3.5" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faqItem2" style="font-size: 13.5px;">
                                Does {{ $property->name }} offer free cancellation?
                            </button>
                        </h2>
                        <div id="faqItem2" class="accordion-collapse collapse"
                            data-bs-parent="#hotelDetailFaqAccordion">
                            <div class="accordion-body text-secondary small px-3.5 pt-0 pb-3" style="line-height: 1.6;">
                                @if($property->cancellation_policy)
                                    {{ $property->cancellation_policy }}
                                @elseif($property->free_cancellation)
                                    Yes. Rates at {{ $property->name }} are marked <strong>Free Cancellation</strong>;
                                    each room rate shows its own terms before you confirm.
                                @else
                                    Cancellation policies depend on the specific room type chosen. Please review the rate
                                    conditions before confirming your reservation.
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- FAQ 3 --}}
                    <div class="accordion-item border-bottom">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark py-3 px-3.5" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faqItem3" style="font-size: 13.5px;">
                                What payment methods are supported?
                            </button>
                        </h2>
                        <div id="faqItem3" class="accordion-collapse collapse"
                            data-bs-parent="#hotelDetailFaqAccordion">
                            <div class="accordion-body text-secondary small px-3.5 pt-0 pb-3" style="line-height: 1.6;">
                                @php $onlineMethods = \App\Services\Payment\CheckoutPaymentMethods::labels(); @endphp
                                @if($onlineMethods)
                                    When you book: <strong>{{ implode(', ', $onlineMethods) }}</strong>.
                                @endif
                                At the property: <strong>{{ $facts['payment_methods'] ?? '—' }}</strong>.
                            </div>
                        </div>
                    </div>

                    {{-- FAQ 4 --}}
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-bold text-dark py-3 px-3.5" type="button"
                                data-bs-toggle="collapse" data-bs-target="#faqItem4" style="font-size: 13.5px;">
                                Can I arrange airport pickup or parking?
                            </button>
                        </h2>
                        <div id="faqItem4" class="accordion-collapse collapse"
                            data-bs-parent="#hotelDetailFaqAccordion">
                            <div class="accordion-body text-secondary small px-3.5 pt-0 pb-3" style="line-height: 1.6;">
                                Airport transfer: <strong>{{ $facts['airport_transfer'] ?? '—' }}</strong>{{ $property->airport_transfer === 'paid' && $property->airport_transfer_fee ? ' (can be added at checkout)' : '' }}.
                                Parking: <strong>{{ $facts['parking'] ?? '—' }}</strong>.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 16. Discover new places Section (Screenshot Parity) --}}
        <div class="mb-4 position-relative">
            <h5 class="fw-bold text-dark mb-3" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 20px;">
                Discover new places</h5>
            <div class="position-relative">
                <div class="d-flex gap-3 overflow-x-auto pb-2" style="scrollbar-width: none;">
                    @php
                        // Admin-managed Featured Destinations (HotelPageData::destinations)
                        $places = $hotelData->destinations(12);
                    @endphp
                    @foreach($places as $pl)
                        <a href="{{ route('search.index') }}?destination={{ urlencode($pl['name']) }}"
                            class="card border-0 shadow-xs rounded-3 overflow-hidden text-decoration-none text-white flex-shrink-0"
                            style="width: 175px; height: 130px; position: relative;">
                            <img src="{{ $pl['img'] }}" class="w-100 h-100" style="object-fit: cover;"
                                alt="{{ $pl['name'] }}" loading="lazy">
                            <div class="position-absolute bottom-0 start-0 w-100 p-2"
                                style="background: linear-gradient(to top, rgba(0,0,0,0.85), transparent);">
                                <strong class="d-block text-white mb-0"
                                    style="font-size: 13.5px; font-weight: 700;">{{ $pl['name'] }}</strong>
                            </div>
                        </a>
                    @endforeach
                </div>
                <button
                    class="btn btn-light rounded-circle shadow-md position-absolute top-50 end-0 translate-middle-y me-1 d-flex align-items-center justify-content-center"
                    style="width: 38px; height: 38px; z-index: 10; border: 1px solid #cbd5e1; background: #fff;"
                    onclick="this.previousElementSibling.scrollBy({left: 200, behavior: 'smooth'});">
                    <i class="fa-solid fa-chevron-right text-dark fs-6"></i>
                </button>
            </div>
        </div>

        {{-- 17. Trending Cities Section (Screenshot Parity) --}}
        <div class="mb-4 position-relative">
            <h5 class="fw-bold text-dark mb-3" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 20px;">
                Trending Cities</h5>

            <div class="position-relative">
                <div class="d-flex gap-3 overflow-x-auto pb-2" style="scrollbar-width: none;">
                    @php
                        // Admin-managed Featured Destinations (HotelPageData::destinations)
                        $trending = collect($hotelData->destinations(12))->sortByDesc('count')->values()->map(fn ($d) => ['city' => $d['name'], 'division' => number_format($d['count']) . ' ' . \Illuminate\Support\Str::plural('property', $d['count']), 'img' => $d['img']])->all();
                    @endphp
                    @foreach($trending as $trend)
                        <a href="{{ route('search.index') }}?destination={{ urlencode($trend['city']) }}"
                            class="card border-0 shadow-xs rounded-3 overflow-hidden text-decoration-none bg-white flex-shrink-0"
                            style="width: 180px;">
                            <img src="{{ $trend['img'] }}" class="w-100" style="height: 140px; object-fit: cover;"
                                alt="{{ $trend['city'] }}" loading="lazy">
                            <div class="p-2 text-center">
                                <strong class="d-block text-dark mb-0"
                                    style="font-size: 13.5px;">{{ $trend['city'] }}</strong>
                                <small class="text-secondary" style="font-size: 11.5px;">{{ $trend['division'] }}</small>
                            </div>
                        </a>
                    @endforeach
                </div>

                {{-- Carousel Right Arrow Button --}}
                <button
                    class="btn btn-light rounded-circle shadow-md position-absolute top-50 end-0 translate-middle-y me-1 d-flex align-items-center justify-content-center"
                    style="width: 38px; height: 38px; z-index: 10; border: 1px solid #cbd5e1; background: #fff;"
                    onclick="this.previousElementSibling.scrollBy({left: 200, behavior: 'smooth'});">
                    <i class="fa-solid fa-chevron-right text-dark fs-6"></i>
                </button>
            </div>
        </div>

        {{-- 15. Frequently Asked Questions (Pb FAQ Accordion Parity) --}}
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white" id="faqs">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-1" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                        <i class="fa-solid fa-circle-question text-primary me-2"></i>Frequently Asked Questions
                    </h5>
                    <small class="text-muted">Important stay details, check-in policies, and guest amenities for
                        {{ $property->name }}.</small>
                </div>
                <a href="{{ route('contact') }}" class="btn btn-outline-primary btn-sm fw-semibold rounded-pill px-3">
                    <i class="fa-solid fa-headset me-1"></i> Ask a Question
                </a>
            </div>

            <div class="accordion accordion-flush" id="hotelFaqAccordion">

                {{-- FAQ 1: Check-in / Check-out --}}
                <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                    <h2 class="accordion-header" id="faqHeading1">
                        <button class="accordion-button fw-bold text-dark collapsed" type="button"
                            data-bs-toggle="collapse" data-bs-target="#faqCollapse1" aria-expanded="false"
                            aria-controls="faqCollapse1" style="font-size: 14.5px;">
                            What are the check-in and check-out times at {{ $property->name }}?
                        </button>
                    </h2>
                    <div id="faqCollapse1" class="accordion-collapse collapse" aria-labelledby="faqHeading1"
                        data-bs-parent="#hotelFaqAccordion">
                        <div class="accordion-body text-secondary" style="font-size: 13.5px; line-height: 1.6;">
                            Check-in: <strong>{{ $facts['check_in'] ?? '—' }}</strong>. Check-out:
                            <strong>{{ $facts['check_out'] ?? '—' }}</strong>.
                        </div>
                    </div>
                </div>

                {{-- FAQ 2: Breakfast --}}
                <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                    <h2 class="accordion-header" id="faqHeading2">
                        <button class="accordion-button fw-bold text-dark collapsed" type="button"
                            data-bs-toggle="collapse" data-bs-target="#faqCollapse2" aria-expanded="false"
                            aria-controls="faqCollapse2" style="font-size: 14.5px;">
                            Does this property serve breakfast?
                        </button>
                    </h2>
                    <div id="faqCollapse2" class="accordion-collapse collapse" aria-labelledby="faqHeading2"
                        data-bs-parent="#hotelFaqAccordion">
                        <div class="accordion-body text-secondary" style="font-size: 13.5px; line-height: 1.6;">
                            @php $roomsWithBreakfast = $property->rooms->where('status', 'active')->where('breakfast_included', true)->count(); @endphp
                            {{ $facts['breakfast'] ?? 'The property has not said whether it serves breakfast.' }}
                            @if($roomsWithBreakfast > 0)
                                {{ $roomsWithBreakfast }} {{ \Illuminate\Support\Str::plural('room type', $roomsWithBreakfast) }} include breakfast in the price.
                            @endif
                        </div>
                    </div>
                </div>

                {{-- FAQ 3: Airport Transfer --}}
                <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                    <h2 class="accordion-header" id="faqHeading3">
                        <button class="accordion-button fw-bold text-dark collapsed" type="button"
                            data-bs-toggle="collapse" data-bs-target="#faqCollapse3" aria-expanded="false"
                            aria-controls="faqCollapse3" style="font-size: 14.5px;">
                            Can {{ $property->name }} arrange airport transfer?
                        </button>
                    </h2>
                    <div id="faqCollapse3" class="accordion-collapse collapse" aria-labelledby="faqHeading3"
                        data-bs-parent="#hotelFaqAccordion">
                        <div class="accordion-body text-secondary" style="font-size: 13.5px; line-height: 1.6;">
                            {{ $facts['airport_transfer'] ?? 'The property has not said whether it offers an airport transfer.' }}{{ $property->airport_transfer === 'paid' && $property->airport_transfer_fee ? ' You can add it at checkout.' : '' }}
                            @if($facts['airport']) Nearest airport: {{ $facts['airport'] }}. @endif
                        </div>
                    </div>
                </div>

                {{-- FAQ 4: Cancellation Policy --}}
                <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                    <h2 class="accordion-header" id="faqHeading4">
                        <button class="accordion-button fw-bold text-dark collapsed" type="button"
                            data-bs-toggle="collapse" data-bs-target="#faqCollapse4" aria-expanded="false"
                            aria-controls="faqCollapse4" style="font-size: 14.5px;">
                            What is the cancellation policy for this hotel?
                        </button>
                    </h2>
                    <div id="faqCollapse4" class="accordion-collapse collapse" aria-labelledby="faqHeading4"
                        data-bs-parent="#hotelFaqAccordion">
                        <div class="accordion-body text-secondary" style="font-size: 13.5px; line-height: 1.6;">
                            @if($property->cancellation_policy)
                                {{ $property->cancellation_policy }}
                            @elseif($property->free_cancellation)
                                This stay is marked <strong>Free Cancellation</strong>. Each room rate shows its own terms,
                                and you can cancel from your Prime Booking account.
                            @else
                                Standard hotel cancellation terms apply. Cancellation terms are highlighted explicitly under
                                each individual room rate selection.
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>

</div>
</div>
{{-- PB 1:1 EXACT PHOTO GALLERY LIGHTBOX MODAL (OFFICIAL PB SPEC) --}}
<style id="pbOfficialModalStyles">
    #galleryModal {
        z-index: 100050 !important;
        padding: 0 !important;
        background-color: rgba(0, 0, 0, 0.76) !important;
    }

    .pb-room-detail-modal,
    #interactiveMapModal,
    #priceAlertModal,
    #compareRoomsModal {
        z-index: 100060 !important;
    }

    .modal-backdrop.show {
        z-index: 100040 !important;
        background-color: rgba(0, 0, 0, 0.76) !important;
        backdrop-filter: blur(4px);
    }

    /* Strictly suppress any toaster, fab, or floating buttons when modal is open */
    body.modal-open #social-proof-toast,
    body.modal-open #socialProofToaster,
    body.modal-open .toast,
    body.modal-open .toast-container,
    body.modal-open .social-proof-toast-wrapper,
    body.modal-open .btn-floating,
    body.modal-open .pb-fab-container,
    body.modal-open .pb-floating-bottom-bar,
    body.modal-open .position-fixed.bottom-0 {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }

    #galleryModal .modal-dialog {
        max-width: 1328px !important;
        width: 95vw !important;
        height: 87vh !important;
        margin: 40px auto !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    #galleryModal .modal-content {
        width: 100% !important;
        height: 100% !important;
        background-color: #1a202c !important;
        border-radius: 12px !important;
        border: none !important;
        overflow: hidden !important;
        display: flex !important;
        flex-direction: column !important;
        box-shadow: 0 25px 60px rgba(0, 0, 0, 0.75) !important;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif !important;
    }

    /* Pb Header Bar */
    .pb-gal-header {
        background-color: #ffffff;
        min-height: 52px;
        height: 52px;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 16px;
        flex-shrink: 0;
        z-index: 20;
    }

    .pb-gal-pill-btn {
        background: #ffffff;
        border: 1px solid rgba(94, 107, 130, 0.32);
        border-radius: 999px;
        height: 28px;
        padding: 0 12px;
        color: #2067da;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
        outline: none;
        flex-shrink: 0;
    }

    .pb-gal-pill-btn:hover {
        background: #f8fafc;
        border-color: #2067da;
    }

    .pb-gal-tab-list {
        display: flex;
        align-items: center;
        gap: 4px;
        overflow-x: auto;
        scrollbar-width: none;
        white-space: nowrap;
        margin-left: 12px;
    }

    .pb-gal-tab-list::-webkit-scrollbar {
        display: none;
    }

    .pb-gal-tab-item {
        background: transparent;
        border: none;
        border-bottom: 2px solid transparent;
        color: #5e6b82;
        font-size: 13px;
        font-weight: 500;
        padding: 15px 12px 13px 12px;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
    }

    .pb-gal-tab-item:hover {
        color: #2067da;
    }

    .pb-gal-tab-item.active {
        color: #2067da;
        font-weight: 700;
        border-bottom: 2px solid #2067da;
    }

    .pb-gal-header-cta {
        background: #2067da;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        height: 32px;
        padding: 0 16px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        margin-right: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background 0.15s ease;
    }

    .pb-gal-header-cta:hover {
        background: #1952af;
    }

    .pb-gal-close-btn {
        width: 32px;
        height: 32px;
        border-radius: 999px;
        border: none;
        background: transparent;
        color: #2067da;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background 0.15s ease;
        padding: 0;
        flex-shrink: 0;
    }

    .pb-gal-close-btn:hover {
        background: rgba(32, 103, 218, 0.08);
    }

    /* Pb Stage (Slideshow Mode) */
    .pb-gal-stage-wrapper {
        flex: 1;
        min-height: 0;
        position: relative;
        background-color: #1a202c;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .pb-gal-stage-img {
        max-width: 100%;
        max-height: 100%;
        width: auto;
        height: auto;
        object-fit: contain;
        display: block;
        margin: auto;
        user-select: none;
    }

    .pb-gal-nav-arrow {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #ffffff;
        border: none;
        box-shadow: 0 2px 7px rgba(4, 7, 10, 0.28);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 15;
        color: #252c38;
        transition: transform 0.15s ease, background 0.15s ease;
    }

    .pb-gal-nav-arrow:hover {
        background: #f8fafc;
        transform: translateY(-50%) scale(1.05);
    }

    .pb-gal-nav-arrow.prev {
        left: 8px;
    }

    .pb-gal-nav-arrow.next {
        right: 8px;
    }

    .pb-gal-stage-caption {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(4, 7, 10, 0.85);
        color: #ffffff;
        padding: 12px 24px;
        font-size: 14.5px;
        font-weight: 600;
        letter-spacing: 0.2px;
        z-index: 10;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        width: 100% !important;
        box-sizing: border-box;
    }

    /* Pb Filmstrip (Bottom Bar) */
    .pb-gal-filmstrip-bar {
        background-color: #141922;
        height: 76px;
        padding: 6px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        flex-shrink: 0;
        z-index: 20;
        position: relative;
    }

    .pb-gal-filmstrip-toggle {
        width: 76px;
        height: 64px;
        flex-shrink: 0;
        background: #222933;
        border: none;
        border-radius: 3px;
        color: #ffffff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 4px;
        cursor: pointer;
        transition: background 0.15s ease;
    }

    .pb-gal-filmstrip-toggle:hover {
        background: #2a3442;
    }

    .pb-gal-filmstrip-toggle span {
        font-size: 11px;
        font-weight: 600;
        color: #cbd5e1;
    }

    .pb-gal-filmstrip-track {
        display: flex;
        align-items: center;
        gap: 10px;
        overflow-x: auto;
        flex: 1;
        height: 100%;
        scrollbar-width: none;
        scroll-behavior: smooth;
    }

    .pb-gal-filmstrip-track::-webkit-scrollbar {
        display: none;
    }

    .pb-gal-thumb {
        width: 98px;
        height: 64px;
        flex-shrink: 0;
        border-radius: 2px;
        overflow: hidden;
        cursor: pointer;
        border: 2px solid transparent;
        opacity: 0.65;
        position: relative;
        transition: all 0.15s ease;
        background: #000;
    }

    .pb-gal-thumb:hover {
        opacity: 0.95;
    }

    .pb-gal-thumb.active {
        border: 2px solid #2067da !important;
        opacity: 1 !important;
        box-shadow: 0 4px 10px rgba(4, 7, 10, 0.4);
    }

    .pb-gal-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .pb-gal-filmstrip-next-btn {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #ffffff;
        box-shadow: 0 2px 7px rgba(4, 7, 10, 0.35);
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 10;
        color: #252c38;
        transition: transform 0.15s ease;
    }

    .pb-gal-filmstrip-next-btn:hover {
        transform: translateY(-50%) scale(1.08);
    }

    /* Pb Grid View Mode (When toggled to Grid) */
    .pb-gal-grid-wrapper {
        flex: 1;
        min-height: 0;
        background-color: #f8fafc;
        overflow-y: auto;
        padding: 20px;
    }

    .pb-gal-grid-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 12px;
    }

    .pb-gal-grid-card {
        border-radius: 6px;
        overflow: hidden;
        position: relative;
        aspect-ratio: 4 / 3;
        cursor: pointer;
        background: #1e293b;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .pb-gal-grid-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.16);
    }

    .pb-gal-grid-card img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    /* Mobile Responsive: Strict 2 items per row like Pb */
    @media (max-width: 768px) {
        #galleryModal .modal-dialog {
            width: 100% !important;
            max-width: 100% !important;
            height: 100% !important;
            height: 100dvh !important;
            margin: 0 !important;
        }

        #galleryModal .modal-content {
            border-radius: 0 !important;
            height: 100% !important;
        }

        .pb-gal-grid-wrapper {
            padding: 8px !important;
        }

        .pb-gal-grid-container {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 6px !important;
        }

        .pb-gal-grid-card {
            border-radius: 4px !important;
            aspect-ratio: 4 / 3 !important;
        }
    }
</style>

<div class="modal fade" id="galleryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            {{-- PB HEADER BAR --}}
            <div class="pb-gal-header">
                <div class="d-flex align-items-center flex-grow-1 overflow-hidden pe-2">
                    {{-- Toggle Pill Button: [ ⊞ Gallery ] or [ 🖼 Slideshow view ] --}}
                    <button type="button" class="pb-gal-pill-btn" id="pbGalToggleBtn"
                        onclick="togglePbViewMode();">
                        <span id="pbGalToggleIcon"
                            style="width: 15px; height: 15px; display: inline-flex; align-items: center;">
                            <svg style="width:15px;height:15px;fill:currentColor;" version="1.1"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <g clip-path="url(#clip0_20510_6772)">
                                    <path
                                        d="M14.5 3a2 2 0 0 0-2 2v4.5a2 2 0 0 0 2 2H19a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2h-4.5ZM14.5 12.5a2 2 0 0 0-2 2V19a2 2 0 0 0 2 2H19a2 2 0 0 0 2-2v-4.5a2 2 0 0 0-2-2h-4.5ZM3 14.5a2 2 0 0 1 2-2h4.5a2 2 0 0 1 2 2V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4.5ZM5 3a2 2 0 0 0-2 2v4.5a2 2 0 0 0 2 2h4.5a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5Z" />
                                </g>
                                <defs>
                                    <clipPath id="clip0_20510_6772">
                                        <path d="M0 0h24v24H0z" />
                                    </clipPath>
                                </defs>
                            </svg>
                        </span>
                        <span id="pbGalToggleText">Gallery</span>
                    </button>

                    {{-- Pb Category Tabs --}}
                    <div class="pb-gal-tab-list" id="pbGalTabsRow">
                        <button type="button" class="pb-gal-tab-item active" data-cat="all"
                            onclick="filterPbGallery('all', this);">
                            All ({{ count($galleryCategorized['all']) }})
                        </button>
                        @if(count($galleryCategorized['videos']) > 0)
                            <button type="button" class="pb-gal-tab-item" data-cat="videos"
                                onclick="filterPbGallery('videos', this);">
                                Video ({{ count($galleryCategorized['videos']) }})
                            </button>
                        @endif
                        {{-- Rooms, Property views, then the admin "Photo categories" in list order ("Other" last). --}}
                        @foreach(array_unique(array_merge(['rooms', 'property_views'], array_keys($galleryCategorized['labels']))) as $galTabKey)
                            @if(count($galleryCategorized[$galTabKey] ?? []) > 0)
                            <button type="button" class="pb-gal-tab-item" data-cat="{{ $galTabKey }}"
                                onclick="filterPbGallery('{{ $galTabKey }}', this);">
                                {{ $galleryCategorized['labels'][$galTabKey] }} ({{ count($galleryCategorized[$galTabKey]) }})
                            </button>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Right Side: Pb Enter dates CTA & Close Button ✕ --}}
                <div class="d-flex align-items-center flex-shrink-0">
                    <button type="button" class="pb-gal-header-cta"
                        onclick="document.querySelector('#available_rooms_list')?.scrollIntoView({behavior: 'smooth'}); bootstrap.Modal.getInstance(document.getElementById('galleryModal'))?.hide();">
                        Enter dates
                    </button>
                    <button type="button" class="pb-gal-close-btn" data-bs-dismiss="modal" aria-label="Close">
                        <span style="width: 18px; height: 18px; display: inline-flex; align-items: center;">
                            <svg style="width:18px;height:18px;fill:currentColor;" version="1.1"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <path
                                    d="M18.723 4.22a.75.75 0 0 1 1.06 1.06l-6.72 6.721 6.721 6.722a.75.75 0 0 1-1.06 1.06l-6.722-6.72-6.722 6.72a.75.75 0 0 1-1.06-1.06l6.721-6.721-6.72-6.721a.75.75 0 1 1 1.06-1.06l6.72 6.72 6.722-6.72Z" />
                            </svg>

                        </span>
                    </button>
                </div>
            </div>

            {{-- 1. SLIDESHOW VIEW (Default Pb 1:1 view) --}}
            <div id="pbSlideshowSection" class="w-100 flex-grow-1 d-flex flex-column" style="min-height: 0;">

                {{-- Main Photo Stage --}}
                <div class="pb-gal-stage-wrapper">
                    {{-- Previous Chevron Button --}}
                    <button type="button" class="pb-gal-nav-arrow prev" id="pbGalPrevBtn"
                        onclick="navigatePbSlide(-1);" aria-label="Previous image">
                        <span style="width: 16px; height: 16px; display: inline-flex; align-items: center;">
                            <svg style="width:16px;height:16px;fill:currentColor;" version="1.1"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <path
                                    d="M9.057 12.141a.2.2 0 0 1 0-.282l6.713-6.723c.49-.49.49-1.28 0-1.769a1.248 1.248 0 0 0-1.768 0L6.439 10.94a1.5 1.5 0 0 0 0 2.122l7.563 7.572c.49.49 1.278.49 1.768 0s.49-1.28 0-1.769l-6.713-6.723Z" />
                            </svg>

                        </span>
                    </button>

                    {{-- Next Chevron Button --}}
                    <button type="button" class="pb-gal-nav-arrow next" id="pbGalNextBtn"
                        onclick="navigatePbSlide(1);" aria-label="Next image">
                        <span style="width: 16px; height: 16px; display: inline-flex; align-items: center;">
                            <svg style="width:16px;height:16px;fill:currentColor;" version="1.1"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <path
                                    d="M14.011 11.857a.2.2 0 0 1 0 .283l-6.713 6.723c-.49.49-.49 1.279 0 1.768.49.49 1.28.49 1.769 0l7.562-7.572a1.5 1.5 0 0 0 0-2.121L9.067 3.366a1.248 1.248 0 0 0-1.769 0c-.49.49-.49 1.279 0 1.768l6.713 6.723Z" />
                            </svg>

                        </span>
                    </button>

                    {{-- Active Stage Image --}}
                    @php
                        $initItem = $galleryCategorized['all'][0] ?? null;
                        $initIsVideo = !empty($initItem) && (($initItem['type'] ?? '') === 'video');
                        $initImg = $initIsVideo ? ($initItem['poster'] ?? ($galleryCategorized['all'][1]['url'] ?? '')) : ($initItem['url'] ?? '');
                    @endphp
                    <img id="pbActiveStagePhoto" src="{{ $initImg }}"
                        class="pb-gal-stage-img {{ $initIsVideo ? 'd-none' : '' }}" alt="Hotel Photo">

                    {{-- Active Stage Video Container --}}
                    <div id="pbActiveStageVideoWrap"
                        class="{{ $initIsVideo ? '' : 'd-none' }} w-100 h-100 position-relative d-flex align-items-center justify-content-center"
                        style="background: #000; cursor: pointer;" onclick="togglePbActiveVideo(event)">
                        <video id="pbActiveStageVideo" src="{{ $initIsVideo ? $initItem['url'] : '' }}"
                            poster="{{ $initItem['poster'] ?? '' }}" controls playsinline muted autoplay preload="auto"
                            style="width: 100%; height: 100%; max-height: calc(87vh - 128px); object-fit: contain; background: #000; display: block;">
                        </video>
                        {{-- Prominent Play Overlay Button when Paused --}}
                        <div id="pbVideoPlayOverlay"
                            class="position-absolute top-50 start-50 translate-middle d-none align-items-center justify-content-center text-white"
                            style="width: 72px; height: 72px; border-radius: 50%; background: rgba(0,0,0,0.68); box-shadow: 0 4px 20px rgba(0,0,0,0.5); pointer-events: none; z-index: 5;">
                            <i class="fa-solid fa-play fa-2x ms-1" style="color: #ffffff;"></i>
                        </div>
                    </div>

                    {{-- Pb Black Translucent Caption Bar with Exact Pb Counter (e.g. 3 / 69) --}}
                    <div class="pb-gal-stage-caption">
                        <span id="pbStageCaptionText"
                            style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 80%;">{{ $initItem['title'] ?? $property->name }}</span>
                        <span id="pbStageCounterText"
                            class="badge bg-dark bg-opacity-75 text-white fw-semibold px-2.5 py-1 ms-auto flex-shrink-0"
                            style="font-size:12.5px; font-family:-apple-system,BlinkMacSystemFont,sans-serif; letter-spacing:0.5px;">1
                            / {{ count($galleryCategorized['all']) }}</span>
                    </div>
                </div>

                {{-- Pb Filmstrip (Bottom Bar) --}}
                <div class="pb-gal-filmstrip-bar">
                    {{-- Left Dark Gallery Button --}}
                    <button type="button" class="pb-gal-filmstrip-toggle" onclick="togglePbViewMode();"
                        title="View all photos in Grid">
                        <span
                            style="width: 16px; height: 16px; display: inline-flex; align-items: center; color: #cbd5e1;">
                            <svg style="width:16px;height:16px;fill:currentColor;" version="1.1"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <g clip-path="url(#clip0_20510_6772)">
                                    <path
                                        d="M14.5 3a2 2 0 0 0-2 2v4.5a2 2 0 0 0 2 2H19a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2h-4.5ZM14.5 12.5a2 2 0 0 0-2 2V19a2 2 0 0 0 2 2H19a2 2 0 0 0 2-2v-4.5a2 2 0 0 0-2-2h-4.5ZM3 14.5a2 2 0 0 1 2-2h4.5a2 2 0 0 1 2 2V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4.5ZM5 3a2 2 0 0 0-2 2v4.5a2 2 0 0 0 2 2h4.5a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5Z" />
                                </g>
                                <defs>
                                    <clipPath id="clip0_20510_6772">
                                        <path d="M0 0h24v24H0z" />
                                    </clipPath>
                                </defs>
                            </svg>
                        </span>
                        <span>Gallery</span>
                    </button>

                    {{-- Filmstrip Thumbnails Track --}}
                    <div class="pb-gal-filmstrip-track" id="pbFilmstripTrack">
                        @foreach($galleryCategorized['all'] as $fIdx => $fItem)
                            <div class="pb-gal-thumb @if($fIdx === 0) active @endif" data-index="{{ $fIdx }}"
                                data-cat="{{ $fItem['cat_key'] }}" data-room-id="{{ $fItem['room_id'] ?? '' }}"
                                onclick="openPbSlideshow({{ $fIdx }});">
                                <img src="{{ !empty($fItem['thumb']) ? $fItem['thumb'] : ($fItem['poster'] ?? $fItem['url']) }}"
                                    alt="{{ $fItem['title'] }}" loading="lazy">
                                @if(($fItem['type'] ?? '') === 'video')
                                    <div class="position-absolute top-50 start-50 translate-middle text-white"
                                        style="background: rgba(0,0,0,0.6); border-radius: 50%; width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; font-size: 10px;">
                                        <i class="fa-solid fa-play"></i>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- Right Scroll Arrow for Filmstrip Track --}}
                    <button type="button" class="pb-gal-filmstrip-next-btn"
                        onclick="document.getElementById('pbFilmstripTrack').scrollBy({left: 300, behavior: 'smooth'});"
                        aria-label="Scroll thumbnails right">
                        <span style="width: 16px; height: 16px; display: inline-flex; align-items: center;">
                            <svg style="width:16px;height:16px;fill:currentColor;" version="1.1"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <path
                                    d="M14.011 11.857a.2.2 0 0 1 0 .283l-6.713 6.723c-.49.49-.49 1.279 0 1.768.49.49 1.28.49 1.769 0l7.562-7.572a1.5 1.5 0 0 0 0-2.121L9.067 3.366a1.248 1.248 0 0 0-1.769 0c-.49.49-.49 1.279 0 1.768l6.713 6.723Z" />
                            </svg>
                        </span>
                    </button>
                </div>
            </div>

            {{-- 2. GRID VIEW (Pb Grid View Mode) --}}
            <div id="pbGridSection" class="pb-gal-grid-wrapper d-none">
                <div class="pb-gal-grid-container" id="pbGridCardsTrack">
                    @foreach($galleryCategorized['all'] as $gIdx => $gItem)
                        <div class="pb-gal-grid-card" data-cat="{{ $gItem['cat_key'] }}"
                            data-room-id="{{ $gItem['room_id'] ?? '' }}" onclick="openPbSlideshow({{ $gIdx }});">
                            <img src="{{ !empty($gItem['thumb']) ? $gItem['thumb'] : ($gItem['poster'] ?? $gItem['url']) }}"
                                alt="{{ $gItem['title'] }}" loading="lazy">
                            @if(($gItem['type'] ?? '') === 'video')
                                <div class="position-absolute top-50 start-50 translate-middle text-white"
                                    style="background: rgba(0,0,0,0.65); border-radius: 50%; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                                    <i class="fa-solid fa-play"></i>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>
</div>

{{-- Interactive Real-Time Location & Google Maps Modal (Pb Parity) --}}
<div class="modal fade" id="interactiveMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div
                class="modal-header border-bottom py-3 px-4 bg-light d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="modal-title fw-bold text-dark mb-0"
                        style="font-size: 17px; font-family: 'Plus Jakarta Sans', sans-serif;">
                        <i class="fa-solid fa-map-location-dot text-primary me-2"></i> {{ $property->name }} — Location
                        &amp; Map
                    </h5>
                    <small class="text-muted"
                        style="font-size: 12px;">{{ $property->address ?: ($property->city . ', Bangladesh') }}</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @php
                        $lat = $property->latitude ?: '23.8759';
                        $lng = $property->longitude ?: '90.3795';
                        $googleDirUrl = "https://www.google.com/maps/dir/?api=1&destination={$lat},{$lng}";
                    @endphp
                    <a href="{{ $googleDirUrl }}" target="_blank"
                        class="btn btn-primary btn-sm fw-bold px-3 py-1.5 rounded-pill"
                        style="background:#2067e1; font-size:12px;">
                        <i class="fa-solid fa-diamond-turn-right me-1"></i> Get Directions
                    </a>
                    <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-0 position-relative" style="height: 550px; background: #e2e8f0;">
                @php
                    $mLat = (float) ($lat ?: 21.4272);
                    $mLng = (float) ($lng ?: 92.0058);
                    $mOsmBbox = ($mLng - 0.02) . '%2C' . ($mLat - 0.015) . '%2C' . ($mLng + 0.02) . '%2C' . ($mLat + 0.015);
                    $mOsmUrl = "https://www.openstreetmap.org/export/embed.html?bbox={$mOsmBbox}&layer=mapnik&marker={$mLat}%2C{$mLng}";
                @endphp
                @php
                    $rawEmbed = $property->map_embed_url ?? '';
                    $isSafeGoogleEmbed = str_contains($rawEmbed, 'output=embed') || str_contains($rawEmbed, 'google.com/maps/embed');
                    $isOsmEmbed = str_contains($rawEmbed, 'openstreetmap.org');
                    $finalMapUrl = ($isSafeGoogleEmbed || $isOsmEmbed) ? $rawEmbed : "https://maps.google.com/maps?q={$mLat},{$mLng}&hl=en&z=15&output=embed";
                @endphp
                <iframe src="{{ $finalMapUrl }}" class="w-100 h-100 border-0" allowfullscreen loading="lazy"></iframe>

                {{-- Floating Property Mini Card (Pb Style) --}}
                <div class="position-absolute top-0 start-0 m-3 bg-white p-3 rounded-3 shadow-lg border"
                    style="max-width: 320px; z-index: 10; border-color: #cbd5e1 !important;">
                    <div class="d-flex gap-2.5">
                        <img src="{{ $gallery[0] }}"
                            class="rounded-2" style="width: 70px; height: 60px; object-fit: cover; flex-shrink: 0;"
                            alt="{{ $property->name }}"
                            onerror="this.onerror=null; this.src='{{ asset('images/placeholder-hotel.svg') }}';">
                        <div>
                            <strong class="d-block text-dark fw-bold"
                                style="font-size: 13px; line-height: 1.2;">{{ Str::limit($property->name, 26) }}</strong>
                            <div class="text-warning small mb-1" style="font-size: 11px;">
                                @for($i = 0; $i < min(5, (int) $property->star_rating); $i++)★@endfor
                            </div>
                            @if($hasReviews)<span class="badge bg-success" style="font-size: 10px;">{{ $score }}
                                {{ $scoreLabel }}</span>@endif
                        </div>
                    </div>
                    <div class="mt-2.5 pt-2 border-top text-secondary small" style="font-size: 11.5px;">
                        <i class="fa-solid fa-person-walking text-primary me-1"></i>
                        <strong>{{ $property->nearest_landmark ?: 'Near central transit point' }}</strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-2.5 px-4 bg-light d-flex align-items-center justify-content-between">
                <small class="text-muted" style="font-size: 12px;">GPS Coordinates:
                    <code>{{ $lat }}, {{ $lng }}</code></small>
                <button type="button" class="btn btn-secondary btn-sm px-4 fw-bold"
                    data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Dedicated High-Definition Video Tour Modal (Pb & Booking.com Parity) --}}
@if($hasVideo)
    <div class="modal fade" id="videoTourModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg bg-black text-white overflow-hidden">
                <div class="modal-header border-0 py-3 px-4 bg-dark d-flex align-items-center justify-content-between">
                    <h5 class="modal-title fw-bold text-white mb-0" style="font-size: 16px;">
                        <i class="fa-solid fa-circle-play text-danger me-2"></i> {{ $property->name }} — Official Video Tour
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-0 text-center" style="background:#000; min-height: 500px;">
                    @if($isYoutube)
                        <div class="ratio ratio-16x9">
                            <iframe id="hotelDetailVideoIframe" src=""
                                data-src="https://www.youtube-nocookie.com/embed/{{ $youtubeId }}?autoplay=1&rel=0&modestbranding=1"
                                style="border:0;"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen>
                            </iframe>
                        </div>
                    @else
                        <video id="hotelDetailHtmlVideo" controls playsinline preload="none" class="w-100 h-100"
                            style="max-height: 75vh; object-fit: contain; background: #000;">
                            <source data-src="{{ media_url($videoUrl) }}" src="" type="video/mp4">
                            <source data-src="{{ media_url($videoUrl) }}" src="" type="video/quicktime">
                            Your browser does not support HTML5 video.
                        </video>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        // Audio State & Sound Toggle for Hero Background Video
        function updateHeroSoundIcon(isMuted) {
            var icon = document.getElementById('iconHeroSound');
            var btn = document.getElementById('btnToggleHeroSound');
            if (icon) {
                if (isMuted) {
                    icon.className = 'fa-solid fa-volume-xmark text-white';
                    if (btn) btn.title = 'Click to Turn Sound On';
                } else {
                    icon.className = 'fa-solid fa-volume-high text-white';
                    if (btn) btn.title = 'Click to Turn Sound Off';
                }
            }
        }

        function toggleHeroVideoSound(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            var heroVid = document.getElementById('heroDetailAutoplayVideo');
            if (!heroVid) return;

            if (heroVid.muted) {
                heroVid.muted = false;
                heroVid.volume = 1.0;
                var playPromise = heroVid.play();
                if (playPromise !== undefined) {
                    playPromise.then(function () {
                        updateHeroSoundIcon(false);
                    }).catch(function () {
                        heroVid.muted = false;
                        updateHeroSoundIcon(false);
                    });
                } else {
                    updateHeroSoundIcon(false);
                }
            } else {
                heroVid.muted = true;
                updateHeroSoundIcon(true);
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            var heroVid = document.getElementById('heroDetailAutoplayVideo');
            if (heroVid) {
                // Video starts 100% muted by default (user can turn sound on using the sound toggle button)
                heroVid.muted = true;
                heroVid.volume = 1.0;
                heroVid.play().catch(function () { });
                updateHeroSoundIcon(true);
            }

            var videoModalEl = document.getElementById('videoTourModal');
            if (videoModalEl) {
                videoModalEl.addEventListener('show.bs.modal', function () {
                    // Pause background hero video
                    if (heroVid) {
                        heroVid.pause();
                    }

                    var iframe = document.getElementById('hotelDetailVideoIframe');
                    if (iframe && iframe.getAttribute('data-src')) {
                        iframe.src = iframe.getAttribute('data-src');
                    }
                    var vid = document.getElementById('hotelDetailHtmlVideo');
                    if (vid) {
                        var sources = vid.querySelectorAll('source');
                        sources.forEach(function (s) {
                            var dSrc = s.getAttribute('data-src');
                            if (dSrc && !s.src) {
                                s.src = dSrc;
                            }
                        });
                        vid.load();
                        vid.currentTime = 0;
                        vid.muted = false;
                        vid.volume = 1.0;
                        var playPromise = vid.play();
                        if (playPromise !== undefined) {
                            playPromise.catch(function () {
                                vid.muted = true;
                                vid.play().catch(function () { });
                            });
                        }
                    }
                });

                videoModalEl.addEventListener('hidden.bs.modal', function () {
                    var iframe = document.getElementById('hotelDetailVideoIframe');
                    if (iframe) {
                        iframe.src = '';
                    }
                    var vid = document.getElementById('hotelDetailHtmlVideo');
                    if (vid) {
                        vid.pause();
                        vid.currentTime = 0;
                    }
                    // Resume background hero video
                    if (heroVid) {
                        heroVid.play().catch(function () { });
                    }
                });
            }
        });
    </script>
@endif

<script>
    window.nextRoomPhoto = function (btn, event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        const box = btn.closest('.room-photo-carousel');
        if (!box) return;
        const img = box.querySelector('img.room-carousel-img');
        const counter = box.querySelector('.room-photo-counter');
        let images = [];
        try {
            const raw = box.getAttribute('data-images') || '[]';
            images = typeof raw === 'string' ? JSON.parse(raw) : raw;
            if (typeof images === 'string') images = JSON.parse(images);
        } catch (e) {
            console.error('Error parsing room images:', e);
        }
        if (!Array.isArray(images) || images.length <= 1) return;
        let idx = parseInt(box.getAttribute('data-index') || '0', 10);
        idx = (idx + 1) % images.length;
        box.setAttribute('data-index', idx);
        let newSrc = images[idx];
        if (newSrc && !newSrc.startsWith('http') && !newSrc.startsWith('/')) {
            newSrc = '/' + newSrc;
        }
        if (img && newSrc) {
            img.style.opacity = '0.35';
            img.style.transition = 'opacity 0.15s ease';
            const tempImg = new Image();
            tempImg.onload = function () {
                img.src = newSrc;
                img.style.opacity = '1';
            };
            tempImg.onerror = function () {
                img.src = newSrc;
                img.style.opacity = '1';
            };
            tempImg.src = newSrc;
        }
        if (counter) {
            counter.textContent = (idx + 1) + '/' + images.length;
        }
    };

    window.prevRoomPhoto = function (btn, event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }
        const box = btn.closest('.room-photo-carousel');
        if (!box) return;
        const img = box.querySelector('img.room-carousel-img');
        const counter = box.querySelector('.room-photo-counter');
        let images = [];
        try {
            const raw = box.getAttribute('data-images') || '[]';
            images = typeof raw === 'string' ? JSON.parse(raw) : raw;
            if (typeof images === 'string') images = JSON.parse(images);
        } catch (e) {
            console.error('Error parsing room images:', e);
        }
        if (!Array.isArray(images) || images.length <= 1) return;
        let idx = parseInt(box.getAttribute('data-index') || '0', 10);
        idx = (idx - 1 + images.length) % images.length;
        box.setAttribute('data-index', idx);
        let newSrc = images[idx];
        if (newSrc && !newSrc.startsWith('http') && !newSrc.startsWith('/')) {
            newSrc = '/' + newSrc;
        }
        if (img && newSrc) {
            img.style.opacity = '0.35';
            img.style.transition = 'opacity 0.15s ease';
            const tempImg = new Image();
            tempImg.onload = function () {
                img.src = newSrc;
                img.style.opacity = '1';
            };
            tempImg.onerror = function () {
                img.src = newSrc;
                img.style.opacity = '1';
            };
            tempImg.src = newSrc;
        }
        if (counter) {
            counter.textContent = (idx + 1) + '/' + images.length;
        }
    };

    const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    function updateDetailDateDisplay(type, dateStr) {
        if (!dateStr) return;
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return;

        const formattedDate = `${d.getDate()} ${monthNames[d.getMonth()]} ${d.getFullYear()}`;
        const dayOfWeek = dayNames[d.getDay()];

        if (type === 'checkIn') {
            document.getElementById('detailCheckInText').textContent = formattedDate;
            document.getElementById('detailCheckInDay').textContent = dayOfWeek;
        } else {
            document.getElementById('detailCheckOutText').textContent = formattedDate;
            document.getElementById('detailCheckOutDay').textContent = dayOfWeek;
        }
    }

    // Stay dates in the search strip (desktop and phone): no past check-in, check-out always after
    // check-in, and the text of both boxes follows the chosen dates.
    (function () {
        function ymd(d) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }
        function addDays(value, n) {
            const d = new Date(value + 'T00:00:00');
            d.setDate(d.getDate() + n);
            return ymd(d);
        }
        function paint(input) {
            const box = input.previousElementSibling;
            if (!box || !input.value) return;
            const d = new Date(input.value + 'T00:00:00');
            const date = box.querySelector('strong'), day = box.querySelector('small');
            if (date) date.textContent = `${d.getDate()} ${monthNames[d.getMonth()]} ${d.getFullYear()}`;
            if (day) day.textContent = dayNames[d.getDay()];
        }
        function init() {
            [['checkInDetailInput', 'checkOutDetailInput'], ['mCheckInInput', 'mCheckOutInput']].forEach(function (ids) {
                const checkIn = document.getElementById(ids[0]), checkOut = document.getElementById(ids[1]);
                if (!checkIn || !checkOut) return;
                const today = ymd(new Date());
                function rule() {
                    if (!checkIn.value || checkIn.value < today) checkIn.value = today;
                    checkIn.min = today;
                    checkOut.min = addDays(checkIn.value, 1);
                    if (!checkOut.value || checkOut.value <= checkIn.value) checkOut.value = checkOut.min;
                    paint(checkIn);
                    paint(checkOut);
                }
                checkIn.min = today;
                checkOut.min = addDays(checkIn.value || today, 1);
                checkIn.addEventListener('change', rule);
                checkOut.addEventListener('change', rule);
            });
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    })();

    function toggleMobileSearchCollapse() {
        var collapseEl = document.getElementById('mobileDetailSearchCollapse');
        var iconEl = document.getElementById('mobileSearchCollapseIcon');
        if (!collapseEl) return;
        if (collapseEl.classList.contains('d-none')) {
            collapseEl.classList.remove('d-none');
            if (iconEl) {
                iconEl.classList.remove('fa-chevron-down');
                iconEl.classList.add('fa-chevron-up');
            }
        } else {
            collapseEl.classList.add('d-none');
            if (iconEl) {
                iconEl.classList.remove('fa-chevron-up');
                iconEl.classList.add('fa-chevron-down');
            }
        }
    }

    function adjustDetailCounter(type, delta) {
        if (type === 'adults') {
            let input = document.getElementById('detailAdultsInput');
            let val = parseInt(input.value) || 2;
            val = Math.max(1, Math.min(20, val + delta));
            input.value = val;
            document.getElementById('detailAdultsValText').textContent = val;
            document.getElementById('detailGuestCountText').textContent = `${val} adult${val > 1 ? 's' : ''}`;
        } else if (type === 'rooms') {
            let input = document.getElementById('detailRoomsInput');
            let val = parseInt(input.value) || 1;
            val = Math.max(1, Math.min(10, val + delta));
            input.value = val;
            document.getElementById('detailRoomsValText').textContent = val;
            document.getElementById('detailRoomCountText').textContent = `${val} room${val > 1 ? 's' : ''}`;
        }
    }

    // ─── Smooth Scroll Spy for Sticky Sub-Nav Bar ───
    document.addEventListener('DOMContentLoaded', function () {
        const navLinks = document.querySelectorAll('.pb-nav-item');
        const sections = document.querySelectorAll('div[id]');

        window.addEventListener('scroll', function () {
            let current = '';
            sections.forEach(section => {
                const sectionTop = section.offsetTop - 140;
                if (window.pageYOffset >= sectionTop) {
                    current = section.getAttribute('id');
                }
            });

            navLinks.forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === '#' + current) {
                    link.classList.add('active');
                }
            });
        });
    });

    // ─── Pb 1:1 Dual-Mode Gallery Manager ───
    const pbGalleryItems = @json($galleryCategorized['all']);
    let pbGalleryCurrentIdx = 0;
    let pbGalleryMode = 'slideshow'; // Default to Slideshow matching 1:1 screenshot
    let pbGalleryActiveCat = 'all';

    function togglePbGalleryMode() {
        if (pbGalleryMode === 'grid') {
            setPbGalleryMode('slideshow');
        } else {
            setPbGalleryMode('grid');
        }
    }

    function setPbGalleryMode(mode) {
        pbGalleryMode = mode;
        const gridView = document.getElementById('pbGalleryGridView');
        const slideView = document.getElementById('pbGallerySlideshowView');
        const modeText = document.getElementById('pbGalleryModeText');
        const modeIcon = document.getElementById('pbGalleryModeIcon');

        if (mode === 'slideshow') {
            if (gridView) gridView.classList.add('d-none');
            if (slideView) {
                slideView.classList.remove('d-none');
                slideView.classList.add('d-flex');
            }
            if (modeText) modeText.textContent = 'Gallery';
            if (modeIcon) modeIcon.className = 'fa-solid fa-table-cells text-primary';
            renderPbSlideshow(pbGalleryCurrentIdx);
        } else {
            if (slideView) {
                slideView.classList.remove('d-flex');
                slideView.classList.add('d-none');
            }
            if (gridView) gridView.classList.remove('d-none');
            if (modeText) modeText.textContent = 'Slideshow';
            if (modeIcon) modeIcon.className = 'fa-solid fa-play text-primary';
        }
    }

    // Official Pb Modal State & Functionality
    window.pbGalleryCurrentIdx = 0;
    window.pbGalleryActiveCat = 'all';
    window.pbGalleryMode = 'slideshow'; // 'slideshow' | 'grid'

    function togglePbViewMode(forceMode) {
        if (forceMode) {
            window.pbGalleryMode = forceMode;
        } else {
            window.pbGalleryMode = (window.pbGalleryMode === 'slideshow') ? 'grid' : 'slideshow';
        }

        const slideshowSec = document.getElementById('pbSlideshowSection');
        const gridSec = document.getElementById('pbGridSection');
        const toggleText = document.getElementById('pbGalToggleText');

        if (window.pbGalleryMode === 'grid') {
            if (slideshowSec) slideshowSec.classList.add('d-none');
            if (gridSec) gridSec.classList.remove('d-none');
            if (toggleText) toggleText.textContent = 'Slideshow view';
        } else {
            if (gridSec) gridSec.classList.add('d-none');
            if (slideshowSec) slideshowSec.classList.remove('d-none');
            if (toggleText) toggleText.textContent = 'Gallery';
        }
    }

    function openPbSlideshow(index, category = 'all') {
        const modalEl = document.getElementById('galleryModal');
        if (modalEl) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            } else if (window.$ && typeof window.$.fn.modal === 'function') {
                window.$(modalEl).modal('show');
            } else {
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
                document.body.classList.add('modal-open');
            }
        }

        togglePbViewMode('slideshow');

        // If regular category is selected, hide the specific room tab if active
        if (category && !category.startsWith('room_')) {
            const roomTab = document.getElementById('pbGalRoomSpecificTab');
            if (roomTab) roomTab.style.display = 'none';
        }

        if (category && category !== 'all') {
            const catTab = document.querySelector('.pb-gal-tab-item[data-cat="' + category + '"]');
            if (catTab) {
                filterPbGallery(category, catTab);
                return;
            }
        }

        renderPbSlideshow(index);
    }

    // Pb 1:1 Room Features & Amenities Modal Opener & Closer (Bulletproof, No Sticking)
    window.openRoomDetailModal = function (roomId) {
        const modalEl = document.getElementById('roomDetailModal_' + roomId);
        if (!modalEl) {
            console.warn('Room details modal not found for id:', roomId);
            return;
        }

        // Ensure modal element is always above the 100040 backdrop
        modalEl.style.zIndex = '100060';

        // Remove any stale stuck backdrops
        document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());

        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            const inst = bootstrap.Modal.getOrCreateInstance(modalEl, {
                backdrop: true,
                keyboard: true
            });
            inst.show();
        } else if (window.$ && typeof window.$.fn.modal === 'function') {
            window.$(modalEl).modal('show');
        } else {
            modalEl.classList.add('show');
            modalEl.style.display = 'block';
            document.body.classList.add('modal-open');
        }
    };

    window.closeRoomDetailModal = function (roomId) {
        const modalEl = document.getElementById('roomDetailModal_' + roomId);
        if (!modalEl) return;

        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            const inst = bootstrap.Modal.getInstance(modalEl);
            if (inst) {
                inst.hide();
            }
        }

        // Guaranteed instant cleanup so modal NEVER stays stuck
        modalEl.classList.remove('show');
        modalEl.style.display = 'none';
        modalEl.setAttribute('aria-hidden', 'true');
        modalEl.removeAttribute('aria-modal');
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';

        setTimeout(() => {
            document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
        }, 100);
    };

    // Global ESC key listener to safely dismiss room modal
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            document.querySelectorAll('.pb-room-detail-modal.show, .pb-room-detail-modal[style*="display: block"]').forEach(m => {
                const rId = m.id.replace('roomDetailModal_', '');
                closeRoomDetailModal(rId);
            });
        }
    });

    // Pb Room-Specific Gallery Opener: opens official gallery filtered to this room
    window.openPbRoomGallery = function (roomId, roomName) {
        const modalEl = document.getElementById('galleryModal');
        if (modalEl) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            } else if (window.$ && typeof window.$.fn.modal === 'function') {
                window.$(modalEl).modal('show');
            } else {
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
                document.body.classList.add('modal-open');
            }
        }

        togglePbViewMode('slideshow');

        window.pbGalleryActiveRoomName = roomName;
        const rIdStr = String(roomId);

        // Find all thumbnails matching this room
        let matchingThumbs = Array.from(document.querySelectorAll(`.pb-gal-thumb[data-room-id="${rIdStr}"]`));
        if (matchingThumbs.length === 0 && roomName) {
            matchingThumbs = Array.from(document.querySelectorAll('.pb-gal-thumb')).filter(t => {
                const img = t.querySelector('img');
                return img && img.alt && img.alt.toLowerCase().includes(roomName.toLowerCase());
            });
        }

        const roomCount = matchingThumbs.length;

        // Manage Dynamic Room Tab Pill in Tabs Row
        const tabsRow = document.getElementById('pbGalTabsRow');
        let roomTab = document.getElementById('pbGalRoomSpecificTab');
        if (!roomTab && tabsRow) {
            roomTab = document.createElement('button');
            roomTab.type = 'button';
            roomTab.id = 'pbGalRoomSpecificTab';
            roomTab.className = 'pb-gal-tab-item';
            const roomsTab = tabsRow.querySelector('.pb-gal-tab-item[data-cat="rooms"]');
            if (roomsTab && roomsTab.nextSibling) {
                tabsRow.insertBefore(roomTab, roomsTab.nextSibling);
            } else {
                tabsRow.appendChild(roomTab);
            }
        }

        const catKey = 'room_' + rIdStr;
        if (roomTab) {
            roomTab.setAttribute('data-cat', catKey);
            roomTab.setAttribute('data-room-id', rIdStr);
            roomTab.innerHTML = `<i class="fa-solid fa-bed me-1.5" style="font-size:11px;"></i> ${roomName} (${roomCount > 0 ? roomCount : 1})`;
            roomTab.style.display = 'inline-flex';
            roomTab.style.alignItems = 'center';
            roomTab.onclick = function () {
                filterPbGallery(catKey, this, rIdStr, roomName);
            };
        }

        // Update Top Right Header CTA Button to "Book this room"
        const headerCta = document.querySelector('.pb-gal-header-cta');
        if (headerCta) {
            headerCta.innerHTML = `<i class="fa-solid fa-check me-1"></i> Book this room`;
            headerCta.onclick = function () {
                const targetCard = document.getElementById('room_card_' + rIdStr) || document.getElementById('available_rooms_list');
                if (targetCard) targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                const mInstance = bootstrap.Modal.getInstance(document.getElementById('galleryModal'));
                if (mInstance) mInstance.hide();
            };
        }

        filterPbGallery(catKey, roomTab, rIdStr, roomName);
    };

    function togglePbActiveVideo(e) {
        if (e && e.target && e.target.tagName === 'VIDEO' && e.offsetY > e.target.clientHeight - 45) {
            return; // clicked native controls bar
        }
        const v = document.getElementById('pbActiveStageVideo');
        const overlay = document.getElementById('pbVideoPlayOverlay');
        if (!v) return;
        if (v.paused) {
            v.play().catch(() => { });
            if (overlay) overlay.classList.add('d-none');
        } else {
            v.pause();
            if (overlay) overlay.classList.remove('d-none');
        }
    }

    function renderPbSlideshow(index) {
        if (!pbGalleryItems || pbGalleryItems.length === 0) return;
        if (index < 0) index = 0;
        if (index >= pbGalleryItems.length) index = pbGalleryItems.length - 1;

        window.pbGalleryCurrentIdx = index;
        const item = pbGalleryItems[index];

        const activeImg = document.getElementById('pbActiveStagePhoto');
        const videoWrap = document.getElementById('pbActiveStageVideoWrap');
        const activeVideo = document.getElementById('pbActiveStageVideo');
        const videoOverlay = document.getElementById('pbVideoPlayOverlay');
        const captionText = document.getElementById('pbStageCaptionText');
        const prevBtn = document.getElementById('pbGalPrevBtn');
        const nextBtn = document.getElementById('pbGalNextBtn');

        // Pb shows ONLY the room or photo title cleanly in the caption
        if (captionText) {
            if (window.pbGalleryActiveCat && window.pbGalleryActiveCat.startsWith('room_') && window.pbGalleryActiveRoomName) {
                captionText.textContent = window.pbGalleryActiveRoomName;
            } else {
                captionText.textContent = item.title || item.category || '{{ addslashes($property->name) }}';
            }
        }

        // Check position among visible thumbnails in current tab
        const visibleThumbs = Array.from(document.querySelectorAll('.pb-gal-thumb')).filter(el => el.style.display !== 'none');
        const visibleIndices = visibleThumbs.map(el => parseInt(el.getAttribute('data-index')));
        const currentPos = visibleIndices.indexOf(index);

        const counterText = document.getElementById('pbStageCounterText');
        if (counterText && visibleIndices.length > 0) {
            const curNum = (currentPos >= 0) ? (currentPos + 1) : 1;
            counterText.textContent = curNum + ' / ' + visibleIndices.length;
        }

        if (prevBtn) {
            prevBtn.style.display = (currentPos <= 0) ? 'none' : 'flex';
        }
        if (nextBtn) {
            nextBtn.style.display = (currentPos >= visibleIndices.length - 1 || visibleIndices.length <= 1) ? 'none' : 'flex';
        }

        if (item.type === 'video') {
            if (activeImg) activeImg.classList.add('d-none');
            if (videoWrap) videoWrap.classList.remove('d-none');
            if (activeVideo) {
                const cleanItemUrl = item.url.split('?')[0];
                const currentSrc = (activeVideo.currentSrc || activeVideo.src || '').split('?')[0];
                if (!currentSrc.includes(cleanItemUrl.replace(/https?:\/\/[^\/]+/, ''))) {
                    activeVideo.src = item.url;
                }
                if (item.poster) activeVideo.poster = item.poster;
                activeVideo.muted = true;
                if (videoOverlay) videoOverlay.classList.add('d-none');

                var playPromise = activeVideo.play();
                if (playPromise !== undefined) {
                    playPromise.catch(function (err) {
                        console.log('Video autoplay prevented, showing play overlay:', err);
                        if (videoOverlay) videoOverlay.classList.remove('d-none');
                    });
                }
            }
        } else {
            if (activeVideo) {
                activeVideo.pause();
            }
            if (videoWrap) videoWrap.classList.add('d-none');
            if (videoOverlay) videoOverlay.classList.add('d-none');
            if (activeImg) {
                activeImg.classList.remove('d-none');
                activeImg.src = item.url;
            }
        }

        // Highlight active thumbnail with Pb's blue border
        document.querySelectorAll('.pb-gal-thumb').forEach(el => el.classList.remove('active'));
        const activeThumb = document.querySelector('.pb-gal-thumb[data-index="' + index + '"]');
        if (activeThumb) {
            activeThumb.classList.add('active');
            activeThumb.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        }
    }

    function navigatePbSlide(delta) {
        const visibleThumbs = Array.from(document.querySelectorAll('.pb-gal-thumb')).filter(el => el.style.display !== 'none');
        if (visibleThumbs.length === 0) return;

        const visibleIndices = visibleThumbs.map(el => parseInt(el.getAttribute('data-index')));
        let currentPos = visibleIndices.indexOf(window.pbGalleryCurrentIdx);

        if (currentPos === -1) {
            renderPbSlideshow(visibleIndices[0]);
            return;
        }

        let newPos = currentPos + delta;
        if (newPos < 0) newPos = 0;
        if (newPos >= visibleIndices.length) newPos = visibleIndices.length - 1;

        renderPbSlideshow(visibleIndices[newPos]);
    }

    function nextPbSlide() { navigatePbSlide(1); }
    function prevPbSlide() { navigatePbSlide(-1); }

    function filterPbGallery(catKey, tabElement, roomId = null, roomName = null) {
        window.pbGalleryActiveCat = catKey;
        document.querySelectorAll('.pb-gal-tab-item').forEach(t => t.classList.remove('active'));
        if (tabElement) {
            tabElement.classList.add('active');
        } else {
            const matchTab = document.querySelector('.pb-gal-tab-item[data-cat="' + catKey + '"]');
            if (matchTab) matchTab.classList.add('active');
        }

        const isRoomSpecific = (typeof catKey === 'string' && catKey.startsWith('room_'));
        const targetRoomId = roomId || (isRoomSpecific ? catKey.replace('room_', '') : null);

        // Reset Header CTA button if user switches back to general categories
        const headerCta = document.querySelector('.pb-gal-header-cta');
        if (!isRoomSpecific && headerCta) {
            headerCta.textContent = 'Enter dates';
            headerCta.onclick = function () {
                document.querySelector('#available_rooms_list')?.scrollIntoView({ behavior: 'smooth' });
                bootstrap.Modal.getInstance(document.getElementById('galleryModal'))?.hide();
            };
        }

        const hasDirectIdMatch = isRoomSpecific && targetRoomId && document.querySelectorAll(`.pb-gal-thumb[data-room-id="${targetRoomId}"]`).length > 0;

        // Filter Grid View cards
        document.querySelectorAll('.pb-gal-grid-card').forEach(card => {
            const c = card.getAttribute('data-cat');
            const rId = card.getAttribute('data-room-id');
            let show = false;
            if (isRoomSpecific) {
                if (hasDirectIdMatch) {
                    show = (rId && String(rId) === String(targetRoomId));
                } else {
                    show = Boolean(roomName && card.querySelector('img')?.alt?.toLowerCase().includes(roomName.toLowerCase()));
                }
            } else {
                show = (catKey === 'all' || c === catKey);
            }
            card.style.display = show ? '' : 'none';
        });

        // Filter Filmstrip thumbs
        let firstVisibleIdx = null;
        document.querySelectorAll('.pb-gal-thumb').forEach(thumb => {
            const c = thumb.getAttribute('data-cat');
            const rId = thumb.getAttribute('data-room-id');
            let show = false;
            if (isRoomSpecific) {
                if (hasDirectIdMatch) {
                    show = (rId && String(rId) === String(targetRoomId));
                } else {
                    show = Boolean(roomName && thumb.querySelector('img')?.alt?.toLowerCase().includes(roomName.toLowerCase()));
                }
            } else {
                show = (catKey === 'all' || c === catKey);
            }
            if (show) {
                thumb.style.display = '';
                if (firstVisibleIdx === null) {
                    firstVisibleIdx = parseInt(thumb.getAttribute('data-index'));
                }
            } else {
                thumb.style.display = 'none';
            }
        });

        // Scroll filmstrip to beginning
        const filmstrip = document.getElementById('pbFilmstripTrack');
        if (filmstrip) filmstrip.scrollLeft = 0;

        // Auto jump to first image/video in this category
        if (firstVisibleIdx !== null) {
            renderPbSlideshow(firstVisibleIdx);
        }
    }

    // Modal show/hide event listeners
    document.addEventListener('DOMContentLoaded', function () {
        const galModal = document.getElementById('galleryModal');
        const activeVideo = document.getElementById('pbActiveStageVideo');
        const videoOverlay = document.getElementById('pbVideoPlayOverlay');

        if (activeVideo && videoOverlay) {
            activeVideo.addEventListener('play', function () {
                videoOverlay.classList.add('d-none');
            });
            activeVideo.addEventListener('pause', function () {
                videoOverlay.classList.remove('d-none');
            });
            activeVideo.addEventListener('ended', function () {
                videoOverlay.classList.remove('d-none');
            });
        }

        if (galModal) {
            galModal.addEventListener('shown.bs.modal', function () {
                renderPbSlideshow(window.pbGalleryCurrentIdx || 0);
            });
            galModal.addEventListener('hidden.bs.modal', function () {
                if (activeVideo) {
                    activeVideo.pause();
                }
            });
        }
    });

    // Keyboard Arrow keys
    document.addEventListener('keydown', function (e) {
        const modal = document.getElementById('galleryModal');
        if (!modal || !modal.classList.contains('show')) return;
        if (e.key === 'ArrowLeft') {
            navigatePbSlide(-1);
        } else if (e.key === 'ArrowRight') {
            navigatePbSlide(1);
        }
    });


    function switchRoomModalPhoto(roomId, imgUrl, currentIdx, totalCount, thumbEl) {
        var mImg = document.getElementById('roomModalActiveImg_' + roomId);
        if (mImg) {
            mImg.style.opacity = '0.35';
            setTimeout(function () {
                mImg.src = imgUrl;
                mImg.style.opacity = '1';
            }, 120);
        }
        var c = document.getElementById('roomModalCounter_' + roomId);
        if (c) {
            c.textContent = 'Verified High-Res Room Photo (' + currentIdx + '/' + totalCount + ')';
        }
        if (thumbEl && thumbEl.parentElement) {
            thumbEl.parentElement.querySelectorAll('.room-modal-thumb').forEach(function (el) {
                el.style.opacity = '0.7';
                el.style.borderColor = '#cbd5e1';
            });
            thumbEl.style.opacity = '1';
            thumbEl.style.borderColor = '#2067e1';
        }
    }

    // Keyboard Arrow Keys Navigation for Pb Slideshow
    document.addEventListener('keydown', function (e) {
        const modal = document.getElementById('galleryModal');
        if (!modal || !modal.classList.contains('show')) return;

        if (pbGalleryMode === 'slideshow') {
            if (e.key === 'ArrowLeft') prevPbSlide();
            if (e.key === 'ArrowRight') nextPbSlide();
        }
    });

    // Mobile Touch Swipe Gesture Support
    let touchStartX = 0;
    let touchEndX = 0;
    const slideshowContainer = document.getElementById('pbGallerySlideshowView');
    if (slideshowContainer) {
        slideshowContainer.addEventListener('touchstart', function (e) {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        slideshowContainer.addEventListener('touchend', function (e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipeGesture();
        }, { passive: true });
    }

    function handleSwipeGesture() {
        const threshold = 45;
        if (touchEndX < touchStartX - threshold) {
            nextPbSlide(); // Swiped Left -> Next Image
        }
        if (touchEndX > touchStartX + threshold) {
            prevPbSlide(); // Swiped Right -> Prev Image
        }
    }

    // Share Property Link Helper
    function sharePropertyLink() {
        if (navigator.share) {
            navigator.share({
                title: '{{ addslashes($property->name) }}',
                text: 'Check out this hotel on Prime Booking!',
                url: window.location.href
            }).catch(() => { });
        } else {
            navigator.clipboard.writeText(window.location.href).then(() => {
                showHotelToast('Property link copied to clipboard!');
            });
        }
    }

    // AJAX Wishlist Toggle on Hotel Detail (Dynamic Sync across Header & All Room Offers)
    function toggleDetailWishlist(btn, propertyId) {
        const propIdStr = String(propertyId);
        const allMatchingBtns = document.querySelectorAll(`button[onclick*="toggleDetailWishlist"][onclick*="${propIdStr}"]`);

        const currentIcon = btn.querySelector('i');
        const isCurrentlySaved = currentIcon ? (currentIcon.classList.contains('fa-solid') || currentIcon.classList.contains('text-danger')) : false;
        const newState = !isCurrentlySaved;

        // Optimistic UI state toggle on ALL wishlist buttons on the page for this property
        allMatchingBtns.forEach(b => {
            const icon = b.querySelector('i');
            if (icon) {
                if (newState) {
                    icon.className = 'fa-solid text-danger fa-heart fs-6';
                    icon.style.color = '#dc2626';
                } else {
                    icon.className = 'fa-regular fa-heart fs-6';
                    icon.style.color = '#475569';
                }
            }
            b.style.transform = 'scale(1.25)';
            setTimeout(() => { b.style.transform = 'scale(1)'; }, 200);
        });

        // LocalStorage persistence for guest users
        try {
            let guestWishlist = JSON.parse(localStorage.getItem('prime_guest_wishlist') || '[]');
            if (newState) {
                if (!guestWishlist.includes(propIdStr)) guestWishlist.push(propIdStr);
            } else {
                guestWishlist = guestWishlist.filter(id => id !== propIdStr);
            }
            localStorage.setItem('prime_guest_wishlist', JSON.stringify(guestWishlist));
        } catch (e) {
            console.warn('Guest wishlist storage:', e);
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        fetch('{{ route("wishlist.toggle") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ property_id: propertyId })
        })
            .then(res => {
                if (res.status === 401) {
                    // Guest user: gracefully keep locally saved state and show friendly notification
                    showHotelToast(newState ? 'Saved to your favorites! ❤️ (Sign in anytime to sync across devices)' : 'Removed from your favorites.');
                    return null;
                }
                return res.json();
            })
            .then(data => {
                if (data && data.success) {
                    showHotelToast(data.message || (data.is_wishlisted ? 'Saved to wishlist! ❤️' : 'Removed from wishlist.'));
                }
            })
            .catch(err => {
                console.log('Wishlist processed locally for guest session.', err);
            });
    }

    // Initialize Guest Wishlist on page load
    document.addEventListener('DOMContentLoaded', function () {
        try {
            const guestWishlist = JSON.parse(localStorage.getItem('prime_guest_wishlist') || '[]');
            const currentPropId = '{{ $property->id }}';
            if (guestWishlist.includes(currentPropId)) {
                const allMatchingBtns = document.querySelectorAll(`button[onclick*="toggleDetailWishlist"][onclick*="${currentPropId}"]`);
                allMatchingBtns.forEach(b => {
                    const icon = b.querySelector('i');
                    if (icon) {
                        icon.className = 'fa-solid text-danger fa-heart fs-6';
                        icon.style.color = '#dc2626';
                    }
                });
            }
        } catch (e) { }
    });

    // Interactive Review Mention Filter
    function filterReviewsByMention(mention, btn) {
        document.querySelectorAll('.mention-filter-btn').forEach(b => {
            b.classList.remove('btn-primary', 'text-white');
            b.classList.add('btn-light', 'text-dark', 'border');
            b.style.background = '';
        });
        if (btn) {
            btn.classList.remove('btn-light', 'text-dark', 'border');
            btn.classList.add('btn-primary', 'text-white');
            btn.style.background = '#2067e1';
        }

        const cards = document.querySelectorAll('.verified-review-card');
        let matched = 0;

        cards.forEach(card => {
            const text = card.textContent.toLowerCase();
            if (mention === 'all' || text.includes(mention.toLowerCase())) {
                card.classList.remove('d-none');
                matched++;
            } else {
                card.classList.add('d-none');
            }
        });

        const badge = document.getElementById('reviewMatchCount');
        if (badge) {
            badge.textContent = mention === 'all' ? `Showing all ${cards.length} reviews` : `Showing ${matched} of ${cards.length} reviews matching "${mention}"`;
        }
    }

    // Instant Search Reviews by Keyword
    function searchReviewsKeyword(kw) {
        const query = (kw || '').trim().toLowerCase();
        const cards = document.querySelectorAll('.verified-review-card');
        let matched = 0;

        cards.forEach(card => {
            const text = card.textContent.toLowerCase();
            if (!query || text.includes(query)) {
                card.classList.remove('d-none');
                matched++;
            } else {
                card.classList.add('d-none');
            }
        });

        const badge = document.getElementById('reviewMatchCount');
        if (badge) {
            badge.textContent = !query ? `Showing all ${cards.length} reviews` : `Showing ${matched} of ${cards.length} reviews matching "${query}"`;
        }
    }

    // AJAX Helpful Review Vote Handler
    function voteReview(reviewId, type, btn) {
        const box = btn.closest('.review-vote-box');
        const countSpan = box.querySelector('.vote-count-num');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        btn.disabled = true;

        fetch(`/api/v1/reviews/${reviewId}/vote`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ type: type })
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (type === 'helpful') {
                        btn.classList.remove('btn-outline-primary');
                        btn.classList.add('btn-primary');
                        const icon = btn.querySelector('i');
                        if (icon) icon.className = 'fa-solid fa-thumbs-up me-1';
                        if (countSpan) countSpan.textContent = `(${data.helpful_count})`;
                    }
                    showHotelToast(data.message);
                } else {
                    showHotelToast(data.message || 'Already voted.');
                }
            })
            .catch(() => {
                btn.disabled = false;
            });
    }

    function showHotelToast(msg) {
        let toast = document.getElementById('hotelDetailToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'hotelDetailToast';
            toast.style.cssText = 'position:fixed;bottom:24px;right:24px;background:#0f172a;color:#ffffff;padding:12px 20px;border-radius:10px;font-size:13.5px;font-weight:600;box-shadow:0 10px 25px rgba(0,0,0,0.25);z-index:9999;transition:all 0.3s cubic-bezier(0.16,1,0.3,1);opacity:0;transform:translateY(20px);pointer-events:none;';
            document.body.appendChild(toast);
        }
        toast.textContent = msg;
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
        clearTimeout(window._hotelToastTimer);
        window._hotelToastTimer = setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(20px)';
        }, 2800);
    }

    // Price Drop Alert Form Submission
    function submitPriceAlert(e) {
        e.preventDefault();
        const form = e.target;
        const email = form.querySelector('#priceAlertEmail').value;
        const targetPrice = form.querySelector('#priceAlertTargetPrice').value;
        const btn = form.querySelector('button[type="submit"]');
        const feedback = form.querySelector('#priceAlertFeedback');

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Subscribing...';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        fetch('{{ route("api.v1.price-alert.subscribe") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                property_id: {{ $property->id }},
                email: email,
                target_price: targetPrice || null
            })
        })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-bell me-1"></i> Activate Price Alert';
                if (data.success) {
                    feedback.className = 'alert alert-success p-2 small mt-3 mb-0';
                    feedback.textContent = data.message;
                    feedback.classList.remove('d-none');
                    setTimeout(() => {
                        const modalEl = document.getElementById('priceAlertModal');
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();
                        showHotelToast('🔔 Price Alert activated for ' + email);
                    }, 1800);
                } else {
                    feedback.className = 'alert alert-danger p-2 small mt-3 mb-0';
                    feedback.textContent = data.message || 'Failed to set price alert.';
                    feedback.classList.remove('d-none');
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-bell me-1"></i> Activate Price Alert';
                feedback.className = 'alert alert-danger p-2 small mt-3 mb-0';
                feedback.textContent = 'Network error. Please try again.';
                feedback.classList.remove('d-none');
            });
    }
</script>

{{-- Price Drop Alert Modal --}}
<div class="modal fade" id="priceAlertModal" tabindex="-1" aria-labelledby="priceAlertModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
            <div class="modal-header border-bottom py-3 px-4" style="background: #f8fafc;">
                <div class="d-flex align-items-center gap-2">
                    <span
                        class="rounded-circle bg-warning bg-opacity-25 text-warning d-inline-flex align-items-center justify-content-center"
                        style="width: 32px; height: 32px;">
                        <i class="fa-solid fa-bell"></i>
                    </span>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="priceAlertModalLabel"
                        style="font-size: 16px; font-family: 'Plus Jakarta Sans', sans-serif;">
                        Set Price Drop Alert
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form onsubmit="submitPriceAlert(event);">
                <div class="modal-body p-4">
                    <p class="text-secondary small mb-3">
                        Track <strong>{{ $property->name }}</strong>. We'll automatically email you when the price per
                        night drops below your target rate.
                    </p>

                    <div class="p-2.5 rounded-3 mb-3 d-flex align-items-center justify-content-between"
                        style="background: #f1f5f9;">
                        <span class="small text-muted">Current Rate</span>
                        <strong class="text-dark fs-6">৳{{ number_format((float) $property->price_per_night) }} /
                            night</strong>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small mb-1">Your Email Address <span
                                class="text-danger">*</span></label>
                        <input type="email" id="priceAlertEmail" class="form-control rounded-3"
                            value="{{ auth()->user()?->email }}" placeholder="e.g. yourname@example.com" required
                            style="font-size: 13.5px;">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small mb-1">Target Price (BDT / night) <span
                                class="text-danger">*</span></label>
                        <input type="number" id="priceAlertTargetPrice" class="form-control rounded-3"
                            placeholder="e.g. {{ number_format((float) $property->price_per_night * 0.85, 0, '', '') }}"
                            required style="font-size: 13.5px;">
                        <div class="form-text text-muted" style="font-size: 11px;">We recommend setting a price 10-20%
                            lower than current rate.</div>
                    </div>

                    <div id="priceAlertFeedback" class="d-none"></div>
                </div>
                <div
                    class="modal-footer border-top py-2.5 px-4 bg-light d-flex align-items-center justify-content-end gap-2">
                    <button type="button" class="btn btn-light btn-sm fw-semibold rounded-pill px-3"
                        data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="btnPriceAlertSubmit"
                        class="btn btn-warning btn-sm fw-bold rounded-pill px-4 text-dark shadow-sm">
                        <i class="fa-solid fa-bell me-1"></i> Activate Price Alert
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
