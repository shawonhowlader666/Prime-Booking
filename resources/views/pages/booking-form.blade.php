@php
    // All amounts come from the server quote (BookingPriceCalculator), the same numbers store() charges.
    $nights = (int) ($quote['nights'] ?? $nights ?? 1);
    $rooms = (int) ($quote['rooms'] ?? $rooms ?? 1);
    $roomPricePerNight = (float) ($quote['price_per_night'] ?? 0);
    $rawSubtotal = (float) ($quote['subtotal'] ?? 0);
    $couponDiscount = (float) ($quote['discount_total'] ?? 0);
    $taxAmount = (float) ($quote['tax_amount'] ?? 0);
    $finalTotal = (float) ($quote['total'] ?? 0);
    $checkInDate = \Carbon\Carbon::parse($checkIn);
    $checkOutDate = \Carbon\Carbon::parse($checkOut);
    $stayLabel = $checkInDate->format('D, M j') . ' - ' . $checkOutDate->format('D, M j');
    $roomsNightsLabel = $rooms . ' ' . \Illuminate\Support\Str::plural('room', $rooms) . ' x ' . $nights . ' ' . \Illuminate\Support\Str::plural('night', $nights);
    // Summary panel: everything below comes from the listing, the room, approved reviews and settings.
    $pbData = app(\App\Services\Property\HotelPageData::class);
    $pbReviews = $pbData->reviewSummary($property);
    $pbHasReviews = $pbReviews['count'] > 0;
    $pbBadge = collect($pbData->badges($property))->first();
    $pbStars = max(0, min(5, (int) ($property->star_rating ?? 0)));
    $pbSnippet = $pbHasReviews
        ? \App\Models\Review::where('property_id', $property->id)->where('status', 'approved')->whereNotNull('comment')->latest()->first()
        : null;
    $pbSnippetName = $pbSnippet ? (function ($r) { $parts = preg_split('/\s+/', trim((string) ($r->guest_name ?? $r->user?->name ?? 'Guest'))) ?: ['Guest']; return count($parts) > 1 ? $parts[0] . ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.' : $parts[0]; })($pbSnippet) : null;
    $pbAddress = collect([$property->address, $property->city])->filter()->unique()->implode(', ') ?: '—';
    $pbTime = function ($t, $fallback) { try { return $t ? \Carbon\Carbon::parse($t)->format('h:i A') : $fallback; } catch (\Throwable) { return $fallback; } };
    $pbCheckinTime = $pbTime($property->checkin_time, '—');
    $pbCheckoutTime = $pbTime($property->checkout_time, '—');
    $pbFreeCancel = (bool) ($room->free_cancellation ?? $property->free_cancellation ?? false);
    $pbSize = $room->room_size_sqm ? rtrim(rtrim(number_format((float) $room->room_size_sqm, 1), '0'), '.') . ' m²' : '—';
    $pbAdults = (int) ($room->max_adults ?: $room->max_guests);
    $pbKids = (int) $room->max_children;
    $pbOccupancy = $pbAdults < 1 ? '—' : $pbAdults . ' ' . \Illuminate\Support\Str::plural('adult', $pbAdults) . ($pbKids > 0 ? ', ' . $pbKids . ' ' . \Illuminate\Support\Str::plural('child', $pbKids) : '');
    $pbBed = trim((string) $room->bed_type) ?: '—';
    $pbAmenityNames = fn ($list) => collect(is_array($list) ? $list : (json_decode((string) $list, true) ?: []))
        ->map(fn ($a) => trim(is_array($a) ? (string) ($a['name'] ?? $a['label'] ?? '') : (string) $a))->filter()->unique()->values();
    $pbPropertyAmenities = $pbAmenityNames($property->amenities);
    $pbRoomFacilities = $pbAmenityNames($room->facilities)->merge($pbAmenityNames($room->amenities ?? []))->unique()->values();
    $pbFeatures = $pbRoomFacilities->merge($pbPropertyAmenities)->unique()->values();
    $pbHasWifi = $pbPropertyAmenities->merge($pbRoomFacilities)->contains(fn ($a) => stripos($a, 'wi') !== false && stripos($a, 'fi') !== false);
    $pbParking = $pbData->parking($property);
    $pbRoomsLeft = app(\App\Services\InventoryService::class)->minFreeUnitsForRooms(collect([$room]), $checkInDate->copy()->startOfDay(), $checkOutDate->copy()->startOfDay())[$room->id] ?? null;
    $pbLowStock = $pbRoomsLeft !== null && $pbRoomsLeft > 0 && $pbRoomsLeft <= 3;
    $pbLowStockText = $pbLowStock ? 'Only ' . $pbRoomsLeft . ' ' . \Illuminate\Support\Str::plural('room', $pbRoomsLeft) . ' left at this price - book now!' : 'We have limited availability at this price - book now!';
    $pbCheapest = (float) ($property->rooms()->where('status', 'active')->min('price_per_night') ?? 0) >= (float) $room->price_per_night;
    $pbOriginal = $rawSubtotal + $taxAmount;
    $pbOffPercent = $pbOriginal > 0 && $couponDiscount > 0 ? (int) round($couponDiscount / $pbOriginal * 100) : 0;
    $pbTaxRate = rtrim(rtrim(number_format((float) ($quote['tax_rate'] ?? 0), 2), '0'), '.');
    // Photos: the listing's own images only; the site placeholder when it has none.
    $pbHotelGallery = app(\App\Services\Property\HotelPageData::class)->gallery($property, 1);
    $pbHotelImage = $pbHotelGallery['urls'][0];
    $pbRoomImage = collect($room->images ?? [])->first(fn ($u) => is_string($u) && $u !== '' && !\App\Services\Property\HotelPageData::isStockPhoto($u)) ?: $pbHotelImage;
@endphp
<html lang="en" class="theme-pb hideAddressBar" prefix="og: http://ogp.me/ns# fb: http://ogp.me/ns/fb#  place: http://ogp.me/ns/place#" dir="ltr" kite-lang="en" style="--vh: 6.79px; --evil-window-height-miss: 0px; --vh-min: 6.79px;"><head>
    <meta name="csrf-token" content="{{ csrf_token() }}">

<script>
    try {
    !function(e,t){if("object"==typeof exports&&"object"==typeof module)module.exports=t();else if("function"==typeof define&&define.amd)define([],t);else{var n=t();for(var r in n)("object"==typeof exports?exports:e)[r]=n[r]}}(window,(function(){return function(e){var t={};function n(r){if(t[r])return t[r].exports;var i=t[r]={i:r,l:!1,exports:{}};return e[r].call(i.exports,i,i.exports,n),i.l=!0,i.exports}return n.m=e,n.c=t,n.d=function(e,t,r){n.o(e,t)||Object.defineProperty(e,t,{enumerable:!0,get:r})},n.r=function(e){"undefined"!=typeof Symbol&&Symbol.toStringTag&&Object.defineProperty(e,Symbol.toStringTag,{value:"Module"}),Object.defineProperty(e,"__esModule",{value:!0})},n.t=function(e,t){if(1&t&&(e=n(e)),8&t)return e;if(4&t&&"object"==typeof e&&e&&e.__esModule)return e;var r=Object.create(null);if(n.r(r),Object.defineProperty(r,"default",{enumerable:!0,value:e}),2&t&&"string"!=typeof e)for(var i in e)n.d(r,i,function(t){return e[t]}.bind(null,i));return r},n.n=function(e){var t=e&&e.__esModule?function(){return e.default}:function(){return e};return n.d(t,"a",t),t},n.o=function(e,t){return Object.prototype.hasOwnProperty.call(e,t)},n.p="",n(n.s=35)}({35:function(e,t,n){"use strict";Object.defineProperty(t,"__esModule",{value:!0}),n(36)},36:function(e,t){var n,r,i,o,u,f,c,a,l,p,s,d;u={passive:!0,capture:!0},f=new Date,c=function(){o=[],r=-1,n=null,s(addEventListener)},a=function(e,t){n||(n=t,r=e,i=new Date,s(removeEventListener),l())},l=function(){if(r>=0&&r<i-f){var e={entryType:"first-input",name:n.type,target:n.target,cancelable:n.cancelable,startTime:n.timeStamp,processingStart:n.timeStamp+r};o.forEach((function(t){t(e)})),o =[]}},p =function(e){if(e.cancelable){var t=(e.timeStamp>
        1e12?new Date:performance.now())-e.timeStamp;"pointerdown"==e.type?function(e,t){var n=function(){a(e,t),i()},r=function(){i()},i=function(){removeEventListener("pointerup",n,u),removeEventListener("pointercancel",r,u)};addEventListener("pointerup",n,u),addEventListener("pointercancel",r,u)}(t,e):a(t,e)}},s=function(e){["mousedown","keydown","touchstart","pointerdown"].forEach((function(t){return e(t,p,u)}))},d="hidden"===document.visibilityState?0:1/0,addEventListener("visibilitychange",(function e(t){"hidden"===document.visibilityState&&(d=t.timeStamp,removeEventListener("visibilitychange",e,!0))}),!0),c(),self.webVitals={firstInputPolyfill:function(e){o.push(e),l()},resetFirstInputPolyfill:c,get firstHiddenTime(){return d}}}})}));
    } catch(e) {
        window.webVitalsPolyfillDebugInfo = e;
    }
</script>
<script type="text/javascript">
    // FIR initialization
    window && window.performance && window.performance.mark && window.performance.mark('FirstImportantRendering-start');
    // TODO: remove inline TTI polyfill and rely on PerformanceClient
    // TTI initialization
    // ref: https://github.com/GoogleChromeLabs/tti-polyfill
    !function () {
        if (window && window.PerformanceLongTaskTiming && window.PerformanceObserver) {
            var g = window.__tti = { e: [] };
            g.o = new PerformanceObserver(function (l) {
                g.e = g.e.concat(l.getEntries())
            });
            if (g.o && g.o.observe) {
                g.o.observe({ entryTypes: ['longtask'] })
            }
        }
    }();
</script>        <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=5,viewport-fit=cover">

    <meta charset="UTF-8">

    
    
    <link rel="stylesheet" type="text/css" href="/assets/ds/cdn-design-system/themes/4.89.0/pb.css">

    
    <meta name="site-name" content="primebooking">
    <link rel="SHORTCUT ICON" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.ico">

<style>
    .theme-pb .loader > span:nth-child(1) {
        background-color: #ff2938;
    }

    .theme-pb .loader > span:nth-child(2) {
        background-color: #fdb812;
    }

    .theme-pb .loader > span:nth-child(3) {
        background-color: #00b057;
    }

    .theme-pb .loader > span:nth-child(4) {
        background-color: #af38b1;
    }

    .theme-pb .loader > span:nth-child(5) {
        background-color: #00aae0;
    }
</style>
<style>

          #pb-spa {
            background-image: url(data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAMgAAADICAYAAACtWK6eAAABh0lEQVR42u3TQREAAAQAMPrndedHAQnc1mHZVRPAKQUBQUAQEAQEAUFAEBAEBAFBAEFAEBAEBAFBQBAQBAQBQUAQQUAQEAQEAUFAEBAEBAFBQBBAEBAEBAFBQBAQBAQBQUAQEAQQBAQBQUAQEAQEAUFAEBAEEAQEAUFAEBAEBAFBQBAQBAQBBAFBQBAQBAQBQUAQEAQEAQQBQUAQEAQEAUFAEBAEBAFBAEFAEBAEBAFBQBAQBAQBQUAQQUAQEAQEAUFAEBAEBAFBQBBAEBAEBAFBQBAQBAQBQUAQEEQQEAQEAUFAEBAEBAFBQBAQBBAEBAFBQBAQBAQBQUAQEAQEAQQBQUAQEAQEAUFAEBAEBAEEAUFAEBAEBAFBQBAQBAQBQQBBQBAQBAQBQUAQEAQEAUEAQUAQEAQEAUFAEBAEBAFBQBBAEBAEBAFBQBAQBAQBQUAQEEQQEAQEAUFAEBAEBAFBQBAQBBAEBAFBQBAQBAQBQUAQEAQEEQQEAUFAEBAEBAFBQBD4aAHC1Ai+2hrMBAAAAABJRU5ErkJggg==);
            background-size: cover;
        }
            
    html,
    body,
    #pb-spa {
        display: flex;
        display: -webkit-flex;
        flex: 1;
        -webkit-flex: 1;
        flex-direction: column;
        -webkit-flex-direction: column;
    }

    .backgroundSpace {
        position: absolute;
        top: 0;
        left: 0;
        overflow: hidden;
        width: 100vw;
        height: 100%;
        z-index: -1;
    }

    .backgroundContainer {
        width: 50vw;
        height: 50vh;
        z-index: -1;
    }

    html {
        height: 100%;
    }

    * {
        touch-action: manipulation;
    }
    #pb-splash {
        display: flex;
        display: -webkit-flex;
        flex: 1;
        -webkit-flex: 1;
        flex-direction: column;
        -webkit-flex-direction: column;
        justify-content: center;
        -webkit-justify-content: center;
        align-items: center;
        -webkit-align-items: center;
        background-color: white;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        transition: visibility 0.4s ease-out, opacity 0.4s ease-out;
        transition-delay: 0.2s;
        z-index: 100;
    }
    #pb-splash .pbSplashPanel {
        background-color: white;
        padding: 14px 15px;
        border-radius: 8px;
    }
    #pb-splash.hide {
        visibility: hidden;
        opacity: 0;
    }
    #pb-splash.display-none {
        display: none;
    }
    .loader {
        display: flex;
        display: -webkit-flex;
        margin-top: 3px;
        -webkit-touch-callout: none;
        -webkit-user-select: none;
        -khtml-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
    }

    .loader span {
        width: 16px;
        height: 16px;
        margin: 0 4px;
        opacity: 0;
        border-radius: 50%;
        -webkit-animation: loaderFade 1s infinite;
        -moz-animation: loaderFade 1s infinite;
        -o-animation: loaderFade 1s infinite;
        -ms-animation: loaderFade 1s infinite;
        animation: loaderFade 1s infinite;
    }

    .loader > span:nth-child(1) {
        background-color: #e44746;
        -webkit-animation-delay: -0.5s;
        -moz-animation-delay: -0.5s;
        -o-animation-delay: -0.5s;
        -ms-animation-delay: -0.5s;
        animation-delay: -0.5s;
    }

    .loader > span:nth-child(2) {
        background-color: #ffa726;
        -webkit-animation-delay: -0.4s;
        -moz-animation-delay: -0.4s;
        -o-animation-delay: -0.4s;
        -ms-animation-delay: -0.4s;
        animation-delay: -0.4s;
    }

    .loader > span:nth-child(3) {
         background-color: #85c150;
        -webkit-animation-delay: -0.3s;
        -moz-animation-delay: -0.3s;
        -o-animation-delay: -0.3s;
        -ms-animation-delay: -0.3s;
        animation-delay: -0.3s;
    }

    .loader > span:nth-child(4) {
        background-color: #8c69ca;
        -webkit-animation-delay: -0.2s;
        -moz-animation-delay: -0.2s;
        -o-animation-delay: -0.2s;
        -ms-animation-delay: -0.2s;
        animation-delay: -0.2s;
    }

    .loader > span:nth-child(5) {
        background-color: #488bf8;
        -webkit-animation-delay: -0.1s;
        -moz-animation-delay: -0.1s;
        -o-animation-delay: -0.1s;
        -ms-animation-delay: -0.1s;
        animation-delay: -0.1s;
    }

    .no-touch {
        touch-action: none;
        pointer-events: none;
    }

    @keyframes logoAnim {
        0%, 100% {
            opacity: 0.2;
        }

        50% {
            opacity: 1;
        }
    }

    .whiteLabelLogo {
        animation-name: logoAnim;
        animation-duration: 1s;
        animation-iteration-count: infinite;
        animation-timing-function: ease-in-out;
    }
    @-webkit-keyframes loaderFade { 0% { opacity: 1; } 20% { opacity: 1; } 50% { opacity: 0; } 80% { opacity: 1; } 100% { opacity: 1; } } @-moz-keyframes loaderFade { 0% { opacity: 1; } 20% { opacity: 1; } 50% { opacity: 0; } 80% { opacity: 1; } 100% { opacity: 1; } } @keyframes loaderFade { 0% {opacity: 1;} 20% {opacity: 1; } 50% { opacity: 0; } 80% { opacity: 1; } 100% { opacity: 1; }
</style>
<style>
    html,
    body,
    #pb-spa {
    }
</style>





    
    


<script type="text/javascript">
    window.prerender = {
        mandatoryComponentsFeatureEnabled: true,
        mandatoryComponentsFinishedRendering: function () {
            return false;
        },
    };
</script>


    <link href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/app.5b476d03e7e1.css" rel="stylesheet" crossorigin="anonymous">

    <script type="text/javascript">
        sessionStorage.setItem('mspaConsulRetry', null);
    </script>

<link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/4801.98df5febf0f0.css" crossorigin="anonymous"><link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/dynamicStyles0.baf6be5fdef2.css" crossorigin="anonymous"><link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/9269.0a921df2ec99.css" crossorigin="anonymous"><link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/523.db39b34f91d0.css" crossorigin="anonymous"><link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/8894.542e1e75489a.css" crossorigin="anonymous"><style data-styled="active" data-styled-version="5.3.11"></style><link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/6587.aa195e270511.css" crossorigin="anonymous"><link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/6620.eada2810c843.css" crossorigin="anonymous"><link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/7666.5b658181ea40.css" crossorigin="anonymous"><link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/3469.9a59dbe4a89e.css" crossorigin="anonymous"><link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/9646.862960a5ff98.css" crossorigin="anonymous"><meta name="description" content="" data-react-helmet="true"><link rel="canonical" href="{{ url()->current() }}" data-react-helmet="true"><link rel="home" href="{{ url('/') }}" data-react-helmet="true"><meta property="og:site_name" content="Prime Booking" data-react-helmet="true"><meta property="og:locale" content="en-us" data-react-helmet="true"><meta property="og:url" content="{{ url()->current() }}" data-react-helmet="true"><meta property="og:type" content="place" data-react-helmet="true"><meta property="og:street_address" content="" data-react-helmet="true"><meta property="og:title" content="Prime Booking: Hotel & Resort Reservations in Bangladesh" data-react-helmet="true"><meta property="og:description" content="Choose from +2 millions hotels and accommodations around the world.  Over 20 million customer reviews help you find the best accommodations, at the right price. Book online, instantly! " data-react-helmet="true"><meta property="og:image" content="/images/logo.png" data-react-helmet="true"><meta property="og:image:alt" content="" data-react-helmet="true"><meta name="twitter:card" content="summary" data-react-helmet="true"><meta name="twitter:site" content="@primebooking" data-react-helmet="true"><meta name="twitter:creator" content="@primebooking" data-react-helmet="true"><meta name="twitter:title" content="Prime Booking: Hotel & Resort Reservations in Bangladesh" data-react-helmet="true"><meta name="twitter:description" content="Choose from +2 millions hotels and accommodations around the world.  Over 20 million customer reviews help you find the best accommodations, at the right price. Book online, instantly! " data-react-helmet="true"><meta name="twitter:url" content="{{ url()->current() }}" data-react-helmet="true"><meta name="twitter:image" content="/images/logo.png" data-react-helmet="true"><style type="text/css">.ConsentBanner {
  bottom: 0;
  position: fixed;
  z-index: 1010;
  padding: 13px;
  background: #F0F3F9;
  box-shadow: 0px 2px 7px rgba(0, 0, 0, 0.2);
  border-radius: 5px;
  display: flex;
  justify-content: space-between; }
  @media (max-width: 768px) {
    .ConsentBanner {
      display: block;
      padding: 10px 16px;
      background: #F7F9FC; } }
  .ConsentBanner img {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: block; }
  .ConsentBanner .Text {
    color: #24262C;
    width: 77%; }
    @media (max-width: 768px) {
      .ConsentBanner .Text {
        width: auto; } }
    .ConsentBanner .Text__Title {
      font-weight: 500;
      font-size: 16px;
      line-height: 25px; }
    .ConsentBanner .Text__Description {
      font-weight: 376;
      font-size: 14px;
      line-height: 16px; }
  .ConsentBanner .BtnContainer {
    position: relative;
    height: 35px;
    margin: auto;
    display: flex; }
    html[dir=rtl] .ConsentBanner .BtnContainer {
      order: 0; }
    @media (max-width: 768px) {
      .ConsentBanner .BtnContainer {
        height: 6vh;
        padding: 9px 0px;
        margin: unset; } }
    .ConsentBanner .BtnContainer .CookieSettingBtn {
      height: 30px;
      color: #3E6CEA;
      font-weight: 400;
      border: none;
      background: none;
      margin: auto 18px; }
      @media (max-width: 768px) {
        .ConsentBanner .BtnContainer .CookieSettingBtn {
          position: absolute;
          margin: auto; } }
    .ConsentBanner .BtnContainer .BtnPair {
      display: flex;
      flex-direction: column-reverse;
      margin: auto;
      transform: translateY(-16px); }
      @media (max-width: 768px) {
        .ConsentBanner .BtnContainer .BtnPair {
          position: absolute;
          right: 0;
          transform: none;
          display: block; }
          html[dir=rtl] .ConsentBanner .BtnContainer .BtnPair {
            left: 0;
            right: auto; } }
      .ConsentBanner .BtnContainer .BtnPair__RejectBtn {
        background: #FFFFFF;
        border: 1px solid #3E6CEA;
        border-radius: 16px;
        width: 84px;
        height: 30px;
        color: #3E6CEA;
        font-weight: 500; }
        @media (max-width: 768px) {
          .ConsentBanner .BtnContainer .BtnPair__RejectBtn {
            margin-right: 7px; } }
        html[dir=rtl] .ConsentBanner .BtnContainer .BtnPair__RejectBtn {
          float: left;
          margin-left: 7px; }
      .ConsentBanner .BtnContainer .BtnPair__AcceptBtn {
        width: 84px;
        height: 30px;
        background: #3E6CEA;
        border-radius: 16px;
        margin-bottom: 6px;
        color: #FFFFFF;
        border: 1px solid #3E6CEA;
        font-weight: 500; }
</style><style type="text/css">.ConsentBannerFunctionalOnly {
  bottom: 0;
  position: fixed;
  z-index: 1010;
  padding: 13px;
  background: #F0F3F9;
  box-shadow: 0px 2px 7px rgba(0, 0, 0, 0.2);
  border-radius: 5px;
  display: flex;
  justify-content: space-between;
  width: 100%; }
  @media (max-width: 768px) {
    .ConsentBannerFunctionalOnly {
      display: block;
      padding: 10px 16px;
      background: #F7F9FC; } }
  .ConsentBannerFunctionalOnly img {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: block; }
  .ConsentBannerFunctionalOnly .Text {
    color: #24262C;
    width: 77%; }
    @media (max-width: 768px) {
      .ConsentBannerFunctionalOnly .Text {
        width: auto; } }
    .ConsentBannerFunctionalOnly .Text__Title {
      font-weight: 500;
      font-size: 16px;
      line-height: 25px; }
    .ConsentBannerFunctionalOnly .Text__Description {
      font-weight: 376;
      font-size: 14px;
      line-height: 16px; }
  .ConsentBannerFunctionalOnly .BtnContainer {
    position: relative;
    display: flex;
    justify-content: flex-end;
    align-items: center; }
    html[dir=rtl] .ConsentBannerFunctionalOnly .BtnContainer {
      order: 0; }
    @media (max-width: 768px) {
      .ConsentBannerFunctionalOnly .BtnContainer {
        height: 6vh;
        padding: 9px 0px;
        margin: unset;
        display: flex;
        justify-content: flex-end; } }
    .ConsentBannerFunctionalOnly .BtnContainer .BtnPair {
      display: flex;
      flex-direction: column-reverse;
      margin: auto; }
      @media (max-width: 768px) {
        .ConsentBannerFunctionalOnly .BtnContainer .BtnPair {
          position: absolute;
          right: 0;
          transform: none;
          display: block; }
          html[dir=rtl] .ConsentBannerFunctionalOnly .BtnContainer .BtnPair {
            left: 0;
            right: auto; } }
      .ConsentBannerFunctionalOnly .BtnContainer .BtnPair__RejectBtn {
        background: #FFFFFF;
        border: 1px solid #3E6CEA;
        border-radius: 16px;
        width: 84px;
        height: 30px;
        color: #3E6CEA;
        font-weight: 500; }
        @media (max-width: 768px) {
          .ConsentBannerFunctionalOnly .BtnContainer .BtnPair__RejectBtn {
            margin-right: 7px; } }
        html[dir=rtl] .ConsentBannerFunctionalOnly .BtnContainer .BtnPair__RejectBtn {
          float: left;
          margin-left: 7px; }
</style><title>Secure Booking — {{ $property->name ?? "Hotel Reservation" }} | Prime Booking</title><meta name="robots" content="noindex, nofollow" data-react-helmet="true"><link rel="stylesheet" type="text/css" href="/assets/ds/cdn-bfspa/js/mspa/FIX-CDN-260804=A/9508.819d69c1a90f.css" crossorigin="anonymous">
  <link rel="stylesheet" id="pb-exact-cssom" href="{{ asset('css/checkout/booking-cssom.css') }}?v={{ @filemtime(public_path('css/checkout/booking-cssom.css')) }}">
  <style id="prime-booking-fixes">
  
    /* Flawless Floating Label Fix & Green/Red Validation */
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2.cjesVR .FormFieldstyled__LabelStyled-sc-11x6xcu-0,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2:focus-within .FormFieldstyled__LabelStyled-sc-11x6xcu-0,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2:has(input:not(:placeholder-shown)) .FormFieldstyled__LabelStyled-sc-11x6xcu-0,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2.has-value .FormFieldstyled__LabelStyled-sc-11x6xcu-0 {
      opacity: 0 !important;
      visibility: hidden !important;
      transition: opacity 0.2s !important;
    }

    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2.cjesVR fieldset > legend,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2:focus-within fieldset > legend,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2:has(input:not(:placeholder-shown)) fieldset > legend,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2.has-value fieldset > legend {
      max-width: 100% !important;
      visibility: visible !important;
      opacity: 1 !important;
      transition: max-width 0.2s !important;
    }

    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2.cjesVR fieldset > legend > div,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2.cjesVR fieldset > legend > div > span,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2:focus-within fieldset > legend > div,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2:focus-within fieldset > legend > div > span,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2:has(input:not(:placeholder-shown)) fieldset > legend > div,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2:has(input:not(:placeholder-shown)) fieldset > legend > div > span,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2.has-value fieldset > legend > div,
    .FormFieldstyled__InputContainerStyled-sc-11x6xcu-2.has-value fieldset > legend > div > span {
      opacity: 1 !important;
      visibility: visible !important;
      color: #2067da !important;
    }

    /* Valid state: green border */
    .field-valid fieldset {
      border-color: #00875a !important;
      border-width: 1.5px !important;
    }
    .field-valid fieldset > legend > div > span {
      color: #00875a !important;
    }

    /* Error state: red border */
    .field-error fieldset {
      border-color: #d83935 !important;
      border-width: 1.5px !important;
    }
    .field-error fieldset > legend > div > span {
      color: #d83935 !important;
    }
    .error-hint-msg {
      font-size: 11px;
      color: #d83935;
      margin-top: 4px;
      padding-left: 12px;
      display: none;
      font-weight: 500;
    }
    .field-error .error-hint-msg {
      display: block !important;
    }

    /* Natural scroll */
    html, body {
      overflow-y: auto !important;
      height: auto !important;
      min-height: 100% !important;
      background-color: #f7f7f7 !important;
    }
    #pb-spa, #SiteContentCanvas {
      height: auto !important;
      min-height: 100% !important;
      overflow: visible !important;
    }

    /* Step section switching */
    .step-section {
      display: block;
      animation: fadeIn 0.25s ease;
    }
    .step-section.step-hidden {
      display: none !important;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(4px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* ── Antigravity High-Precision Icon & Text Spacing Engine (Zero-Collision Guarantee) ── */
    .gap-0\.5, .gap-0-5 { gap: 2px !important; }
    .gap-1\.5, .gap-1-5 { gap: 6px !important; }
    .gap-2\.5, .gap-2-5 { gap: 10px !important; }
    .me-0\.5, .me-0-5 { margin-right: 2px !important; }
    .me-1\.5, .me-1-5 { margin-right: 6px !important; }
    .me-2\.5, .me-2-5 { margin-right: 10px !important; }
    .ms-0\.5, .ms-0-5 { margin-left: 2px !important; }
    .ms-1\.5, .ms-1-5 { margin-left: 6px !important; }
    .ms-2\.5, .ms-2-5 { margin-left: 10px !important; }

    /* Pb System Icon Spacing Safety */
    .abb64-inline-flex {
      display: inline-flex !important;
      align-items: center !important;
      flex-shrink: 0 !important;
    }
    .abb64-inline-flex svg,
    .abb64-inline-flex img {
      flex-shrink: 0 !important;
      display: block !important;
    }
    .abb64-align-baseline {
      vertical-align: middle !important;
      align-self: center !important;
    }
    .abb64-mr-4 {
      margin-right: 8px !important;
    }
    .abb64-mr-8 {
      margin-right: 10px !important;
    }
    .abb64-gap-4 {
      gap: 8px !important;
    }
    .abb64-gap-8 {
      gap: 10px !important;
    }
    .abb64-gap-12 {
      gap: 14px !important;
    }

    /* Special requests options: Non-smoking, Smoking, Large bed, Twin beds */
    [data-element-name="NonSmoking"] > div:last-child,
    [data-element-name="Smoking"] > div:last-child,
    [data-element-name="LargeBed"] > div:last-child,
    [data-element-name="TwinBed"] > div:last-child,
    [data-element-name="TwinBeds"] > div:last-child {
      display: flex !important;
      align-items: center !important;
      gap: 8px !important;
    }
    [data-element-name="NonSmoking"] p,
    [data-element-name="Smoking"] p,
    [data-element-name="LargeBed"] p,
    [data-element-name="TwinBed"] p,
    [data-element-name="TwinBeds"] p {
      margin: 0 !important;
      line-height: 1.3 !important;
    }

    /* Benefits: Free WiFi, Parking */
    [data-element-name="free-wifi-included"] > div:first-child,
    [data-element-name="free-parking-included"] > div:first-child {
      display: flex !important;
      align-items: center !important;
      gap: 14px !important;
    }

    /* Security badge & urgency icons */
    [data-testid="payment-method-badge"] span[role="img"],
    [data-testid="pmc-campaign-container-header"] span[role="img"] {
      margin-right: 8px !important;
    }
  </style>
  
</head>
<body class="theme-pb OWL-MMB-MOBILE AVENGERS-2254 ads-pb ads-pb-deprecateInaccessibleColor ads-pb-isInteractiveStateImproved" style=""><noscript>
      </noscript>
    <div class="backgroundSpace" data-lcp="false">
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
        <div class="backgroundContainer"></div>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
    </div>

<div id="pb-spa" data-lcp="true" aria-hidden="false"><div class="Layout__siteWrapper--1AgXf Layout__fixStickyElements--2VFzl"><div class="Layout__flex--1aNgt" data-testid="layout" style=""><div class="PageTransition__rightMenu--1DEF2 PageTransition__wrapper--2oCaf" data-component="PageTransition"><div class="PageTransition__newChild--25FY_"><div id="SiteContentCanvas" class="SiteContent__canvas--I5lVR SiteContent__lightBackground--31OKY SiteContent__fixStickyElements--1UlQ6" data-component="SiteContentComponent"><div class="SiteContent__siteContent--2i1dJ" data-section="site-content" id="SiteContent"><div data-element-name="dbf-header-progress" data-element-id="dbf-header-progress-d2d7ebaa-6876-45d2-8661-0b35da4adc8c" data-component="BookingPageHeader" class="abb64-box abb64-bg-generic-base-surface abb64-fill-inherit abb64-shadow-bottom-s abb64-text-inherit abb64-w-full abb64-items-center abb64-justify-between abb64-mb-0 abb64-px-12 abb64-pb-8 abb64-pt-12      " data-mimir-element-data="mspa"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-m-auto      " style="max-width: 1200px;"><div wrap="nowrap" data-testid="header-inner-container" class="Gridstyled__GridStyled-sc-dfh2k0-0 loYkOM sc-jsJBEP gEjiTJ">
    <div data-testid="logo-container" class="abb64-box abb64-fill-inherit abb64-text-inherit" style="cursor: pointer;" onclick="window.location.href='/'">
      <img data-testid="logo-image" alt="Prime Booking primary logo" src="/images/logo.png" style="height: 38px; width: auto; object-fit: contain; display: block;">
    </div>
  <div class="abb64-grow abb64-shrink-0 abb64-mb-8 abb64-justify-center abb64-items-center abb64-flex abb64-flex-row" data-testid="header-stepper" data-element-name="header-stepper"><ul class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-flex-row abb64-m-0 abb64-p-0" style="max-width: 640px;"><li class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-col abb64-flex-1 abb64-relative abb64-px-4"><div aria-hidden="false" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row abb64-my-8"><div id="stepCircle1" class="abb64-box abb64-bg-primary-base-intent abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-justify-center abb64-rounded-base" style="min-width: 20px; height: 20px; min-height: 20px; transition: all 0.3s ease;"><span id="stepNum1" class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kHTdMi" style="color: #fff; font-size: 11px; font-weight: bold;">1</span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-absolute" style="left: calc(50% + 14px); right: calc(-50% + 14px);"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-items-center abb64-flex abb64-relative" style="height: 4px;"><div class="abb64-box abb64-bg-primary-state-inactive-subtle abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-overflow-hidden abb64-absolute abb64-rounded-1" style="height: 2px;"></div><div id="stepLine1_2" class="abb64-box abb64-bg-primary-base-intent abb64-fill-inherit abb64-text-inherit abb64-h-full abb64-absolute abb64-rounded-1" style="width: 50%; height: 2px; transition: width 0.35s ease;"></div></div></div></div><span id="stepLabel1" class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kUUQiI" data-element-name="booking-page-stepper-1" aria-current="step" data-testid="booking-page-stepper" style="color: #3e6cea; font-weight: bold; font-size: 12px; transition: color 0.3s ease;">Customer information</span></li><li class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-col abb64-flex-1 abb64-relative abb64-px-4"><div aria-hidden="false" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row abb64-my-8"><div id="stepCircle2" class="abb64-box abb64-border-primary-state-inactive-subtle abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-border-solid abb64-flex abb64-justify-center abb64-rounded-base abb64-border-2" style="min-width: 20px; height: 20px; min-height: 20px; transition: all 0.3s ease;"><span id="stepNum2" class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN hRvbZK" style="font-size: 11px; font-weight: bold;">2</span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-absolute" style="left: calc(50% + 14px); right: calc(-50% + 14px);"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-items-center abb64-flex abb64-relative" style="height: 4px;"><div class="abb64-box abb64-bg-primary-state-inactive-subtle abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-overflow-hidden abb64-absolute abb64-rounded-1" style="height: 2px;"></div><div id="stepLine2_3" class="abb64-box abb64-bg-primary-base-intent abb64-fill-inherit abb64-text-inherit abb64-h-full abb64-absolute abb64-rounded-1" style="width: 0%; height: 2px; transition: width 0.35s ease;"></div></div></div></div><span id="stepLabel2" class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN BLWgi" data-element-name="booking-page-stepper-2" aria-current="false" data-testid="booking-page-stepper" style="color: #707070; font-size: 12px; transition: color 0.3s ease;">Payment information</span></li><li class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-col abb64-flex-1 abb64-relative abb64-px-4"><div aria-hidden="false" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row abb64-my-8"><div id="stepCircle3" class="abb64-box abb64-border-primary-state-inactive-subtle abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-border-solid abb64-flex abb64-justify-center abb64-rounded-base abb64-border-2" style="min-width: 20px; height: 20px; min-height: 20px; transition: all 0.3s ease;"><span id="stepNum3" class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN hRvbZK" style="font-size: 11px; font-weight: bold;">3</span></div></div><span id="stepLabel3" class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN BLWgi" data-element-name="booking-page-stepper-3" aria-current="false" data-testid="booking-page-stepper" style="color: #707070; font-size: 12px; transition: color 0.3s ease;">Booking is confirmed!</span></li></ul></div><div data-testid="user-menu" class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-element-name="menu-user-signIn-click" class="Box-sc-kv6pi1-0 sc-hmdomO ghwdrq fpGmYQ"><button color="primary" radius="XS" experimentoverride="WLBE-826" data-active-pressed="true" type="button" class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-product-primary abb64-text-product-primary abb64-w-full abb64-items-center abb64-border-solid abb64-cursor-pointer abb64-flex abb64-flex-col abb64-justify-center abb64-px-24 abb64-py-12  abb64-rounded-base abb64-border-1   abb64-interactive-style abb64-interactive-primary abb64-inverted-focus-ring-interactive-border abb64-interactive-bg  " style="height: 44px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN bkxKct" id="pbSignInLabel">{{ $user ? 'Signed in: ' . \Illuminate\Support\Str::limit(strtok(trim((string) $user->name), ' ') ?: 'Account', 14) : 'Sign in to autofill' }}</span></div></button></div></div></div></div></div><main class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex-1      "><div data-component="BookingPage" data-testid="booking-page" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-visible      " style=""><form action="#" onsubmit="return false;" id="pbBookingMasterForm"><div id="step1Section" class="step-section"><div data-component="sticky-timer" class="abb64-box abb64-fill-inherit abb64-shadow-none abb64-text-inherit abb64-w-full abb64-flex abb64-justify-between abb64-sticky abb64-mb-0 abb64-mt-0 abb64-px-0 abb64-py-0      " style="top: env(safe-area-inset-top); z-index: 100;"><div experimentoverride="WLBE-679" data-testid="sticky-countdown" class="abb64-box bf-sticky-timer abb64-bg-feedback-urgent-subtle abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-sticky abb64-px-8 abb64-py-8 abb64-pr-16      " style="top: 0px; z-index: 100; box-shadow: rgba(0, 0, 0, 0.1) 0px 4px 6px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-nowrap abb64-justify-center      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><p class="Paragraphstyled__ParagraphStyled-sc-180znkb-0 bdudPi kite-js-Paragraph ">This price is guaranteed for...</p><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-nowrap abb64-justify-start      "><svg width="1em" height="20px" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="SvgIconstyled__SvgIconStyled-sc-1i6f60b-0 kzBlTA sc-dPZUQH ljOrqc"><path d="M12 23.5C5.649 23.5.5 18.351.5 12S5.649.5 12 .5 23.5 5.649 23.5 12 18.351 23.5 12 23.5zm0-2a9.5 9.5 0 1 0 0-19 9.5 9.5 0 0 0 0 19zM11.5 6a1 1 0 0 1 2 0v7.08a1 1 0 0 1-.262.675l-3.5 3.83a1 1 0 1 1-1.476-1.35l3.238-3.543V6z"></path></svg><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN iBwtIb">{{ gmdate('H:i:s', max(0, (int) $holdSeconds)) }}</p></div></div></div></div></div></div><div data-testid="fixed-container-wrapper" class="abb64-box sc-jIGnZt cSvqQy abb64-fill-inherit abb64-text-inherit      "><div class="Grid__GridStyled-sc-30ivvs-0 bQsvUF"><div data-testid="left-content" class="GridItem__GridItemStyled-sc-3btv1u-0 Wtwkc"><div data-testid="column-grid-container" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-px-8 abb64-py-12 abb64-gap-y-8      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-m-0      "><div data-element-name="dynamic-form" data-element-id="dynamic-form-8c8e64e1-b8a8-4442-b9c4-5c5ba1dfd96c" data-testid="DynamicFormDataTestId" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-flex-col abb64-gap-y-8      " data-mimir-element-data="mspa"><div data-element-name="dynamic-form-section" class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-generic-base-default abb64-text-generic-base-default abb64-border-solid abb64-p-16  abb64-rounded-16 abb64-border-1   "><div data-testid="form-card-contact-0" data-element-name="contact-form-section" data-element-id="contact-form-section-91654437-67c4-4a3f-84f8-866ad38d5f63" class="abb64-box abb64-fill-inherit abb64-text-inherit      " data-mimir-element-data="mspa"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-border-none abb64-p-0      "><legend class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-p-0      "><h3 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 eLwshY dgzjZX">Who’s the lead guest?</h3></legend><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div><div data-testid="dynamic-form-summary-fields" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 etIvPL ihRlGq">*Required field</p><div class="Grid__GridStyled-sc-30ivvs-0 jLmvOA sc-iHmpnF cuodqg"><div data-testid="field-wrapper" data-field-id="contact.contactFirstName" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 hQxXcY"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 hQiVCP abb64-fill-inherit abb64-text-inherit abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy havBPU" id="799891e79cd5e">First name *</span></div></legend></fieldset><label data-active-pressed="true" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-relative  abb64-rounded-8    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-flex abb64-flex-col abb64-flex-1 abb64-relative      "><div class="abb64-box FormFieldstyled__LabelStyled-sc-11x6xcu-0 hpycci abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full abb64-items-center abb64-flex abb64-overflow-hidden abb64-absolute abb64-pt-0 abb64-pl-12   abb64-border-0   " style="left: 3px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN gGOekt">First name *</p></div><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kLHmij FormFieldstyled__InputTypographyStyled-sc-11x6xcu-1 kZWmVt"><input id="contact.contactFirstName" autocomplete="given-name" autocapitalize="on" fieldtype="text" datatestid="contact.contactFirstName" name="contact.contactFirstName" decorationtextcolor="base.subtle" fieldname="contact.contactFirstName" aria-describedby="helper-message-contact.contactFirstName" idprops="[object Object]" data-testid="contact.contactFirstName" data-is-error="true" data-element-name="contact-first-name-input" data-element-id="contact-first-name-input-b4eb3e59-ce1f-4b47-99e9-f494d6f97e70" data-element-value="" type="text" class="abb64-box InputBase__StyledBox-sc-53odve-0 bMzsQY abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-full abb64-mt-0 abb64-px-2 abb64-pb-0 abb64-pt-0 abb64-pr-16 abb64-pl-2   abb64-border-0   " value="" data-mimir-element-data="mspa"></span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-cursor-text abb64-flex abb64-whitespace-nowrap abb64-py-12 abb64-pr-16   abb64-border-0   "><button tabindex="-1" aria-label="Clear" aria-hidden="true" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-flex abb64-pointer-events-none abb64-p-0   abb64-border-0   " style="opacity: 0;"><span class="abb64-box ads-input-action ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-label="Clear" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/dd3ccc12.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button></div></label></div></div></div></fieldset></div></div></div><div data-testid="field-wrapper" data-field-id="contact.contactLastName" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 hQxXcY"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 hQiVCP abb64-fill-inherit abb64-text-inherit abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy havBPU" id="9f2eed7bb228">Last name *</span></div></legend></fieldset><label data-active-pressed="true" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-relative  abb64-rounded-8    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-flex abb64-flex-col abb64-flex-1 abb64-relative      "><div class="abb64-box FormFieldstyled__LabelStyled-sc-11x6xcu-0 hpycci abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full abb64-items-center abb64-flex abb64-overflow-hidden abb64-absolute abb64-pt-0 abb64-pl-12   abb64-border-0   " style="left: 3px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN gGOekt">Last name *</p></div><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kLHmij FormFieldstyled__InputTypographyStyled-sc-11x6xcu-1 kZWmVt"><input id="contact.contactLastName" autocomplete="family-name" autocapitalize="on" fieldtype="text" datatestid="contact.contactLastName" name="contact.contactLastName" decorationtextcolor="base.subtle" fieldname="contact.contactLastName" aria-describedby="helper-message-contact.contactLastName" idprops="[object Object]" data-testid="contact.contactLastName" data-is-error="true" data-element-name="contact-last-name-input" data-element-id="contact-last-name-input-bf480a61-245f-42dd-a55d-318ede3b1dd4" data-element-value="" type="text" class="abb64-box InputBase__StyledBox-sc-53odve-0 bMzsQY abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-full abb64-mt-0 abb64-px-2 abb64-pb-0 abb64-pt-0 abb64-pr-16 abb64-pl-2   abb64-border-0   " value="" data-mimir-element-data="mspa"></span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-cursor-text abb64-flex abb64-whitespace-nowrap abb64-py-12 abb64-pr-16   abb64-border-0   "><button tabindex="-1" aria-label="Clear" aria-hidden="true" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-flex abb64-pointer-events-none abb64-p-0   abb64-border-0   " style="opacity: 0;"><span class="abb64-box ads-input-action ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-label="Clear" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/dd3ccc12.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button></div></label></div></div></div></fieldset></div></div></div><div data-testid="field-wrapper" data-field-id="contact.contactEmail" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 hQxXcY"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-1      "><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 hQiVCP abb64-fill-inherit abb64-text-inherit abb64-flex-1 abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy havBPU" id="38eabc0569aac8">Email *</span></div></legend></fieldset><label data-active-pressed="true" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-relative  abb64-rounded-8    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-flex abb64-flex-col abb64-flex-1 abb64-relative      "><div class="abb64-box FormFieldstyled__LabelStyled-sc-11x6xcu-0 hpycci abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full abb64-items-center abb64-flex abb64-overflow-hidden abb64-absolute abb64-pt-0 abb64-pl-12   abb64-border-0   " style="left: 3px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN gGOekt">Email *</p></div><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kLHmij FormFieldstyled__InputTypographyStyled-sc-11x6xcu-1 kZWmVt"><input id="contact.contactEmail" autocomplete="email" data-is-error="true" data-testid="contact.contactEmail" data-element-value="" data-element-name="contact-email-input" data-element-id="contact-email-input-60c656e4-a0b3-4482-a309-8da14907f165" tabindex="0" type="email" class="abb64-box InputBase__StyledBox-sc-53odve-0 bMzsQY abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-full abb64-flex-1 abb64-mt-0 abb64-px-2 abb64-pb-0 abb64-pt-0 abb64-pr-16 abb64-pl-2   abb64-border-0   " value="" data-mimir-element-data="mspa"></span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-cursor-text abb64-flex abb64-whitespace-nowrap abb64-py-12 abb64-pr-16   abb64-border-0   "><button tabindex="-1" aria-label="Clear" aria-hidden="true" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-flex abb64-pointer-events-none abb64-p-0   abb64-border-0   " style="opacity: 0;"><span class="abb64-box ads-input-action ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-label="Clear" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/dd3ccc12.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button></div></label></div></div></div></div></div></fieldset></div></div></div><div data-testid="field-wrapper" data-field-id="contact.contactCountryOfResidenceId" data-is-prefilled="true" class="GridItem__GridItemStyled-sc-3btv1u-0 hQxXcY"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div><div data-testid="contact.contactCountryOfResidenceId" data-is-error="false" data-element-name="contact-country-of-residence-input" data-element-id="contact-country-of-residence-input-727b8f88-a16b-45b6-bd1a-2bd83dfd8353" data-element-value="Bangladesh" data-mimir-element-data="mspa"><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 cjesVR abb64-fill-inherit abb64-text-inherit abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-feedback-positive-strong abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy dxRTtg" id="4ab7b189cd54a">Country/region of residence *</span></div></legend></fieldset><label data-active-pressed="true" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-relative  abb64-rounded-8    abb64-interactive-style abb64-interactive-positive abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-flex abb64-flex-col abb64-flex-1 abb64-relative      "><div class="abb64-box FormFieldstyled__LabelStyled-sc-11x6xcu-0 hpycci abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full abb64-items-center abb64-flex abb64-overflow-hidden abb64-absolute abb64-pt-0 abb64-pl-12   abb64-border-0   " style="left: 3px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN fkhyBF">Country/region of residence *</p></div><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kLHmij FormFieldstyled__InputTypographyStyled-sc-11x6xcu-1 kZWmVt"><select optionsource="3" bottomsheettitle="Country/region of residence" searchplaceholdertext="Search" fieldtype="select" createnewlabel="" datatestid="contact.contactCountryOfResidenceId" decorationtextcolor="feedback.positive" fieldname="contact.contactCountryOfResidenceId" aria-describedby="helper-message-contact.contactCountryOfResidenceId" idprops="[object Object]" class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-full abb64-self-stretch abb64-mt-0 abb64-px-2 abb64-pb-0 abb64-pt-0 abb64-pr-8 abb64-pl-2   abb64-border-0   "><optgroup label="Most Selected Countries"><option value="117" selected>Bangladesh</option><option value="139">Australia</option><option value="191">China</option><option value="192">Indonesia</option><option value="3">Japan</option><option value="198">Malaysia</option><option value="114">Singapore</option><option value="212">South Korea</option><option value="106">Thailand</option><option value="107">United Kingdom</option><option value="181">United States</option></optgroup><optgroup label="All Countries"><option value="288">Afghanistan</option><option value="53">Albania</option><option value="143">Algeria</option><option value="289">American Samoa</option><option value="189">Andorra</option><option value="290">Angola</option><option value="150">Anguilla</option><option value="50">Antigua &amp; Barbuda</option><option value="5">Argentina</option><option value="246">Armenia</option><option value="66">Aruba</option><option value="139">Australia</option><option value="130">Austria</option><option value="135">Azerbaijan</option><option value="60">Bahamas</option><option value="202">Bahrain</option><option value="117" selected>Bangladesh</option><option value="94">Barbados</option><option value="21">Belarus</option><option value="118">Belgium</option><option value="88">Belize</option><option value="231">Benin</option><option value="6">Bermuda</option><option value="291">Bhutan</option><option value="15">Bolivia</option><option value="344">Bonaire, Sint Eustatius and Saba</option><option value="103">Bosnia Herzegovina</option><option value="206">Botswana</option><option value="207">Brazil</option><option value="330">British Indian Ocean Territory</option><option value="77">British Virgin Islands</option><option value="63">Brunei Darussalam</option><option value="126">Bulgaria</option><option value="237">Burkina Faso</option><option value="229">Burundi</option><option value="163">Cambodia</option><option value="36">Cameroon</option><option value="100">Canada</option><option value="292">Cape Verde</option><option value="142">Cayman Islands</option><option value="293">Central African Republic</option><option value="236">Chad</option><option value="69">Chile</option><option value="191">China</option><option value="283">Christmas Island</option><option value="321">Cocos (Keeling) Islands</option><option value="10">Colombia</option><option value="294">Comoros</option><option value="225">Cook Islands</option><option value="40">Costa Rica</option><option value="165">Cote D'ivoire</option><option value="128">Croatia</option><option value="342">Curacao</option><option value="24">Cyprus</option><option value="13">Czech Republic</option><option value="337">Democratic Republic of the&nbsp;Congo</option><option value="158">Denmark</option><option value="244">Djibouti</option><option value="341">Dominica</option><option value="134">Dominican Republic</option><option value="52">Ecuador</option><option value="16">Egypt</option><option value="80">El Salvador</option><option value="295">Equatorial Guinea</option><option value="242">Eritrea</option><option value="99">Estonia</option><option value="18">Eswatini</option><option value="240">Ethiopia</option><option value="322">Falkland Islands</option><option value="200">Faroe Islands</option><option value="218">Federated States of Micronesia</option><option value="109">Fiji</option><option value="28">Finland</option><option value="153">France</option><option value="113">French Guiana</option><option value="14">French Polynesia</option><option value="234">Gabon</option><option value="286">Gambia</option><option value="71">Georgia</option><option value="101">Germany</option><option value="151">Ghana</option><option value="4">Gibraltar</option><option value="197">Greece</option><option value="26">Greenland</option><option value="184">Grenada</option><option value="89">Guadeloupe</option><option value="208">Guam</option><option value="41">Guatemala</option><option value="406">Guernsey</option><option value="58">Guinea</option><option value="296">Guinea-Bissau</option><option value="243">Guyana</option><option value="47">Haiti</option><option value="336">Holy See (Vatican City)</option><option value="39">Honduras</option><option value="132">Hong Kong</option><option value="37">Hungary</option><option value="54">Iceland</option><option value="35">India</option><option value="192">Indonesia</option><option value="297">Iraq</option><option value="188">Ireland</option><option value="405">Isle Of Man</option><option value="144">Israel</option><option value="205">Italy</option><option value="42">Jamaica</option><option value="3">Japan</option><option value="404">Jersey</option><option value="152">Jordan</option><option value="154">Kazakhstan</option><option value="176">Kenya</option><option value="298">Kiribati</option><option value="402">Kosovo</option><option value="43">Kuwait</option><option value="156">Kyrgyzstan</option><option value="190">Laos</option><option value="145">Latvia</option><option value="68">Lebanon</option><option value="31">Lesotho</option><option value="299">Liberia</option><option value="174">Libya</option><option value="187">Liechtenstein</option><option value="157">Lithuania</option><option value="7">Luxembourg</option><option value="169">Macau</option><option value="209">Madagascar</option><option value="87">Malawi</option><option value="198">Malaysia</option><option value="34">Maldives</option><option value="204">Mali</option><option value="57">Malta</option><option value="300">Marshall Islands</option><option value="83">Martinique</option><option value="22">Mauritania</option><option value="9">Mauritius</option><option value="301">Mayotte</option><option value="86">Mexico</option><option value="141">Moldova</option><option value="1">Monaco</option><option value="302">Mongolia</option><option value="340">Montenegro</option><option value="303">Montserrat</option><option value="2">Morocco</option><option value="235">Mozambique</option><option value="203">Myanmar</option><option value="85">Namibia</option><option value="304">Nauru</option><option value="120">Nepal</option><option value="149">Netherlands</option><option value="44">New Caledonia</option><option value="25">New Zealand</option><option value="92">Nicaragua</option><option value="305">Niger</option><option value="65">Nigeria</option><option value="306">Niue</option><option value="230">Norfolk Island</option><option value="84">North Macedonia</option><option value="32">Northern Mariana Islands</option><option value="129">Norway</option><option value="155">Oman</option><option value="19">Pakistan</option><option value="133">Palau</option><option value="401">Palestinian Territory</option><option value="175">Panama</option><option value="91">Papua New Guinea</option><option value="111">Paraguay</option><option value="186">Peru</option><option value="70">Philippines</option><option value="338">Pitcairn Islands</option><option value="182">Poland</option><option value="213">Portugal</option><option value="166">Puerto Rico</option><option value="105">Qatar</option><option value="285">Republic of Congo</option><option value="239">Reunion Island</option><option value="75">Romania</option><option value="33">Russia</option><option value="131">Rwanda</option><option value="348">Saint Barthelemy</option><option value="333">Saint Helena</option><option value="8">Saint Kitts And Nevis</option><option value="195">Saint Lucia</option><option value="347">Saint Martin (France)</option><option value="307">Saint Pierre and Miquelon</option><option value="287">Samoa</option><option value="241">San Marino</option><option value="308">Sao Tome and Principe</option><option value="74">Saudi Arabia</option><option value="233">Senegal</option><option value="339">Serbia</option><option value="115">Seychelles</option><option value="309">Sierra Leone</option><option value="114">Singapore</option><option value="343">Sint Maarten (Netherlands)</option><option value="125">Slovakia</option><option value="27">Slovenia</option><option value="323">Solomon Islands</option><option value="310">Somalia</option><option value="62">South Africa</option><option value="334">South Georgia Islands</option><option value="212">South Korea</option><option value="346">South Sudan</option><option value="167">Spain</option><option value="82">Sri Lanka</option><option value="137">St. Vincent &amp; Grenadines</option><option value="311">Sudan</option><option value="312">Suriname</option><option value="49">Sweden</option><option value="51">Switzerland</option><option value="140">Taiwan</option><option value="313">Tajikistan</option><option value="199">Tanzania</option><option value="106">Thailand</option><option value="331">Timor-Leste</option><option value="121">Togo</option><option value="314">Tokelau</option><option value="315">Tonga</option><option value="95">Trinidad &amp; Tobago</option><option value="56">Tunisia</option><option value="45">Turkey</option><option value="316">Turkmenistan</option><option value="48">Turks &amp; Caicos Islands</option><option value="317">Tuvalu</option><option value="81">U.S. Virgin Islands</option><option value="245">Uganda</option><option value="79">Ukraine</option><option value="64">United Arab Emirates</option><option value="107">United Kingdom</option><option value="181">United States</option><option value="110">Uruguay</option><option value="172">Uzbekistan</option><option value="194">Vanuatu</option><option value="146">Venezuela</option><option value="38">Vietnam</option><option value="318">Wallis and Futuna</option><option value="284">Western Sahara</option><option value="98">Yemen</option><option value="171">Zambia</option><option value="61">Zimbabwe</option></optgroup></select></span></div><div role="presentation" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-h-full abb64-items-center abb64-cursor-auto abb64-flex abb64-pointer-events-none abb64-absolute abb64-py-12 abb64-pr-16      " style="right: 0px;"><span class="abb64-box ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/5f57e4d4.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></div></label></div></div></div></div></fieldset></div></div></div><div data-testid="field-wrapper" data-field-id="contact.contactPhoneNumber" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 hQxXcY"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-16 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><legend class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-absolute abb64-mb-0      " style="bottom: 100%;"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN havBPU">Mobile number</span></legend><div data-testid="contact.contactPhoneNumber" data-is-error="false" data-element-value="880 undefined" data-element-name="contact-phone-input" data-element-id="contact-phone-input-508e4a1f-2045-464b-bd17-f1ff18ada9f7" data-mimir-element-data="mspa"><div class="Grid__GridStyled-sc-30ivvs-0 kNZGNf"><div data-element-name="contact-calling-code-input" data-element-id="contact-calling-code-input-3ccf018d-b4a4-4fc1-9b00-97349c9e3376" class="GridItem__GridItemStyled-sc-3btv1u-0 cLPhJE" data-mimir-element-data="mspa"><div data-testid="contact.contactPhoneNumber-CountryCodeDataTestId" data-element-value="Bangladesh (880)"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-1      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-1      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-1      "><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 iBucTr abb64-fill-inherit abb64-text-inherit abb64-flex-1 abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy havBPU" id="762d9b3fb8e7f">Country code</span></div></legend></fieldset><button aria-labelledby="762d9b3fb8e7f" aria-describedby="02301bd8faf748" aria-haspopup="listbox" aria-expanded="false" role="combobox" data-active-pressed="true" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-items-center abb64-cursor-pointer abb64-flex abb64-relative abb64-px-16 abb64-py-8  abb64-rounded-8 abb64-border-0   abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-1      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kbLSzh">+880</p></div><div role="presentation" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-h-full abb64-items-center abb64-cursor-auto abb64-flex abb64-pointer-events-none abb64-absolute abb64-py-12 abb64-pr-16      " style="right: 0px;"><span class="abb64-box ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/5f57e4d4.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></div></button></div></div></div></div></div></div></div><div data-element-name="contact-phone-number-input" data-element-id="contact-phone-number-input-c9864527-c6c2-42b2-85ba-39af8db4a480" class="GridItem__GridItemStyled-sc-3btv1u-0 cLPhJE" data-mimir-element-data="mspa"><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 hQiVCP abb64-fill-inherit abb64-text-inherit abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy havBPU" id="6d6f085793112">Mobile number</span></div></legend></fieldset><label data-active-pressed="true" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-relative  abb64-rounded-8    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-flex abb64-flex-col abb64-flex-1 abb64-relative      "><div class="abb64-box FormFieldstyled__LabelStyled-sc-11x6xcu-0 hpycci abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full abb64-items-center abb64-flex abb64-overflow-hidden abb64-absolute abb64-pt-0 abb64-pl-12   abb64-border-0   " style="left: 3px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN gGOekt">Mobile number</p></div><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kLHmij FormFieldstyled__InputTypographyStyled-sc-11x6xcu-1 kZWmVt"><input id="contact.contactPhoneNumber" autocomplete="tel-national" inputmode="numeric" autocapitalize="on" fieldtype="text" datatestid="contact.contactPhoneNumber-PhoneNumberDataTestId" name="contact.contactPhoneNumber" analytics="[object Object]" data-testid="contact.contactPhoneNumber-PhoneNumberDataTestId" data-element-value="" type="text" class="abb64-box InputBase__StyledBox-sc-53odve-0 bMzsQY abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-full abb64-mt-0 abb64-px-2 abb64-pb-0 abb64-pt-0 abb64-pr-16 abb64-pl-2   abb64-border-0   " value=""></span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-cursor-text abb64-flex abb64-whitespace-nowrap abb64-py-12 abb64-pr-16   abb64-border-0   "><button tabindex="-1" aria-label="Clear" aria-hidden="true" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-flex abb64-pointer-events-none abb64-p-0   abb64-border-0   " style="opacity: 0;"><span class="abb64-box ads-input-action ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-label="Clear" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/dd3ccc12.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button></div></label></div></div></div></div></div></fieldset></div></div></div><div data-testid="field-wrapper" data-field-id="contact.contactDetailsDisClaimedMessage" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div><div class="abb64-items-center abb64-gap-4 abb64-flex abb64-flex-row" data-testid="contact.contactDetailsDisClaimedMessage"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN havBPU" data-testid="contact.contactDetailsDisClaimedMessage-message" aria-describedby="helper-message-contact.contactDetailsDisClaimedMessage"><span>Please make sure your contact information is correct. We'll use it to send your booking confirmation and any reminders to assist your booking completion.</span></span></div></div></fieldset></div></div></div><div data-testid="field-wrapper" data-field-id="property.guestBookForSomeoneElseGroup" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div role="group" aria-labelledby="property.guestBookForSomeoneElse" data-testid="property.guestBookForSomeoneElseGroup" class="Grid__GridStyled-sc-30ivvs-0 kNZGNf"></div></fieldset></div></div></div><div data-testid="field-wrapper" data-field-id="property.address1" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 hgaEII"><div aria-hidden="true" inert="" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-hidden      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 hQiVCP abb64-fill-inherit abb64-text-inherit abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy havBPU" id="c0889bd97088d">address1</span></div></legend></fieldset><label data-active-pressed="true" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-relative  abb64-rounded-8    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-flex abb64-flex-col abb64-flex-1 abb64-relative      "><div class="abb64-box FormFieldstyled__LabelStyled-sc-11x6xcu-0 hpycci abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full abb64-items-center abb64-flex abb64-overflow-hidden abb64-absolute abb64-pt-0 abb64-pl-12   abb64-border-0   " style="left: 3px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN gGOekt">address1</p></div><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kLHmij FormFieldstyled__InputTypographyStyled-sc-11x6xcu-1 kZWmVt"><input id="property.address1" autocomplete="off" autocapitalize="on" fieldtype="text" datatestid="property.address1" name="property.address1" decorationtextcolor="base.subtle" fieldname="property.address1" aria-describedby="helper-message-property.address1" idprops="[object Object]" data-testid="property.address1" data-is-error="false" data-element-name="bf-required-address-check-field" data-element-id="bf-required-address-check-field-99765d3e-7ec0-4031-b272-50afedc87ac0" data-element-value="" type="text" class="abb64-box InputBase__StyledBox-sc-53odve-0 bMzsQY abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-full abb64-mt-0 abb64-px-2 abb64-pb-0 abb64-pt-0 abb64-pr-16 abb64-pl-2   abb64-border-0   " value="" data-mimir-element-data="mspa"></span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-cursor-text abb64-flex abb64-whitespace-nowrap abb64-py-12 abb64-pr-16   abb64-border-0   "><button tabindex="-1" aria-label="Clear" aria-hidden="true" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-flex abb64-pointer-events-none abb64-p-0   abb64-border-0   " style="opacity: 0;"><span class="abb64-box ads-input-action ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-label="Clear" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/dd3ccc12.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button></div></label></div></div></div></fieldset></div></div></div></div></div></div></div></fieldset></div></div><div data-element-name="dynamic-form-section" class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-generic-base-default abb64-text-generic-base-default abb64-border-solid abb64-p-16  abb64-rounded-16 abb64-border-1   "><div data-testid="form-card-specialRequests-0" data-element-name="special-request-form-section" data-element-id="special-request-form-section-16457a5d-945c-4bb2-8939-ac6b7c138c37" class="abb64-box abb64-fill-inherit abb64-text-inherit      " data-mimir-element-data="mspa"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-border-none abb64-p-0      "><legend class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-p-0      "><h3 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 eLwshY dgzjZX">Special requests</h3></legend><div data-element-name="form-section-subtitle" data-element-id="form-section-subtitle-93b3ab76-582f-4f5d-a638-dbfea0b62e75" data-mimir-element-data="mspa"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 etIvPL hLaZyW">Subject to availability. Your selections will be sent to the property right after you book.</p></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div class="Grid__GridStyled-sc-30ivvs-0 jLmvOA sc-iHmpnF cuodqg"><div data-testid="field-wrapper" data-field-id="specialRequests.specialRequestQuestions" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><div class="abb64-box abb64-bg-generic-base-background abb64-fill-inherit abb64-text-inherit abb64-flex abb64-p-12  abb64-rounded-8    "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div role="group" data-testid="specialRequests.specialRequestQuestions" class="Grid__GridStyled-sc-30ivvs-0 kNZGNf"><div data-testid="field-wrapper" data-field-id="specialRequests.smokingPreference" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 hQxXcY"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div><div role="group" aria-labelledby="radio-group-label-which-type-of-room-would-you-prefer" data-testid="specialRequests.smokingPreference" data-is-error="false" class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN izpDJP" id="radio-group-label-which-type-of-room-would-you-prefer">Which type of room would you prefer?</p></div><div class="abb64-flex abb64-flex-col" data-element-name="special-request-smoking-input" data-element-id="special-request-smoking-input-d2f73172-a2a4-4cc2-89a1-e6f4b089a7fb" data-element-value="" data-mimir-element-data="mspa"><label data-element-name="NonSmoking" data-testid="NonSmoking" class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-cursor-pointer abb64-flex abb64-mt-16      "><div data-active-pressed="true" class="abb64-box Inputstyled__InputContainerStyled-sc-1yd74ix-0 abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-relative abb64-mr-8  abb64-rounded-max    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  " style="width: 20px; min-width: 20px; height: 20px; min-height: 20px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full      "><input aria-label="Non-smoking" type="radio" aria-checked="false" class="Inputstyled__InputStyled-sc-1yd74ix-1 hGYtLZ"><div class="abb64-box RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0 iHyFky abb64-border-generic-state-inactive abb64-fill-inherit abb64-text-inherit abb64-border-solid  abb64-rounded-max abb64-border-2   "></div><div class="abb64-box Inputstyled__OverlayStyled-sc-1yd74ix-2 kPRtQy abb64-bg-product-primary abb64-fill-inherit abb64-text-inherit  abb64-rounded-base    "></div></div></div><div style="margin-top: calc(1.5px); display: flex; flex-direction: row;"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 20px; height: 20px; mask: url(&quot;/assets/ds/icons/460de3e5.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL">Non-smoking</p></div></label><label data-element-name="Smoking" data-testid="Smoking" class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-cursor-pointer abb64-flex abb64-mt-16      "><div data-active-pressed="true" class="abb64-box Inputstyled__InputContainerStyled-sc-1yd74ix-0 abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-relative abb64-mr-8  abb64-rounded-max    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  " style="width: 20px; min-width: 20px; height: 20px; min-height: 20px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full      "><input aria-label="Smoking" type="radio" aria-checked="false" class="Inputstyled__InputStyled-sc-1yd74ix-1 hGYtLZ"><div class="abb64-box RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0 iHyFky abb64-border-generic-state-inactive abb64-fill-inherit abb64-text-inherit abb64-border-solid  abb64-rounded-max abb64-border-2   "></div><div class="abb64-box Inputstyled__OverlayStyled-sc-1yd74ix-2 kPRtQy abb64-bg-product-primary abb64-fill-inherit abb64-text-inherit  abb64-rounded-base    "></div></div></div><div style="margin-top: calc(1.5px); display: flex; flex-direction: row;"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 20px; height: 20px; mask: url(&quot;/assets/ds/icons/13045a20.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL">Smoking</p></div></label></div></div></div></fieldset></div></div></div><div data-testid="field-wrapper" data-field-id="specialRequests.bedPreference" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 hQxXcY"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div><div role="group" aria-labelledby="radio-group-label-which-bed-setup-would-you-prefer" data-testid="specialRequests.bedPreference" data-is-error="false" class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN izpDJP" id="radio-group-label-which-bed-setup-would-you-prefer">Which bed setup would you prefer?</p></div><div class="abb64-flex abb64-flex-col" data-element-name="special-request-bed-input" data-element-id="special-request-bed-input-387d57ef-b23b-41bb-a0a9-23e79595de71" data-element-value="" data-mimir-element-data="mspa"><label data-element-name="LargeBed" data-testid="LargeBed" class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-cursor-pointer abb64-flex abb64-mt-16      "><div data-active-pressed="true" class="abb64-box Inputstyled__InputContainerStyled-sc-1yd74ix-0 abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-relative abb64-mr-8  abb64-rounded-max    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  " style="width: 20px; min-width: 20px; height: 20px; min-height: 20px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full      "><input aria-label="I'd like a large bed" type="radio" aria-checked="false" class="Inputstyled__InputStyled-sc-1yd74ix-1 hGYtLZ"><div class="abb64-box RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0 iHyFky abb64-border-generic-state-inactive abb64-fill-inherit abb64-text-inherit abb64-border-solid  abb64-rounded-max abb64-border-2   "></div><div class="abb64-box Inputstyled__OverlayStyled-sc-1yd74ix-2 kPRtQy abb64-bg-product-primary abb64-fill-inherit abb64-text-inherit  abb64-rounded-base    "></div></div></div><div style="margin-top: calc(1.5px); display: flex; flex-direction: row;"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 20px; height: 20px; mask: url(&quot;/assets/ds/icons/a3384fa7.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL">I'd like a large bed</p></div></label><label data-element-name="TwinBed" data-testid="TwinBed" class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-cursor-pointer abb64-flex abb64-mt-16      "><div data-active-pressed="true" class="abb64-box Inputstyled__InputContainerStyled-sc-1yd74ix-0 abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-relative abb64-mr-8  abb64-rounded-max    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  " style="width: 20px; min-width: 20px; height: 20px; min-height: 20px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full      "><input aria-label="I'd like twin beds" type="radio" aria-checked="false" class="Inputstyled__InputStyled-sc-1yd74ix-1 hGYtLZ"><div class="abb64-box RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0 iHyFky abb64-border-generic-state-inactive abb64-fill-inherit abb64-text-inherit abb64-border-solid  abb64-rounded-max abb64-border-2   "></div><div class="abb64-box Inputstyled__OverlayStyled-sc-1yd74ix-2 kPRtQy abb64-bg-product-primary abb64-fill-inherit abb64-text-inherit  abb64-rounded-base    "></div></div></div><div style="margin-top: calc(1.5px); display: flex; flex-direction: row;"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 20px; height: 20px; mask: url(&quot;/assets/ds/icons/e099eaf6.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL">I'd like twin beds</p></div></label></div></div></div></fieldset></div></div></div></div></fieldset></div></div></div><div data-testid="field-wrapper" data-field-id="specialRequests.moreRequestAdditionalPreference" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div role="group" data-testid="specialRequests.moreRequestAdditionalPreference" class="Grid__GridStyled-sc-30ivvs-0 kNZGNf"><div data-testid="field-wrapper" data-field-id="specialRequests.moreRequestToggle" data-is-prefilled="false" class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-mt-0 abb64-w-full abb64-relative"><fieldset class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      "><div><div><div data-element-value="unselected" data-element-name="more-request-toggle" data-element-id="more-request-toggle-c95a2b08-be7c-4d28-89b9-2cf8576cb017" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      " data-mimir-element-data="mspa"><button id="specialRequests.moreRequestToggle" data-testid="specialRequests.moreRequestToggle" data-is-error="false" aria-expanded="false" fieldtype="toggle" state="enabled" intent="default" fieldname="specialRequests.moreRequestToggle" aria-describedby="helper-message-specialRequests.moreRequestToggle" type="button" class="abb64-box TextLink__TextLinkButtonStyled-sc-upxc4y-2 eAyiAB abb64-interactive-style abb64-interactive-generic abb64-inverted-focus-ring-interactive-focusonly abb64-interactive-bg  abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-outline-none abb64-text-start abb64-p-0   abb64-border-0   "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN fYnpnI TextLink__TextStyled-sc-upxc4y-0 hXIeCX" label="Show additional preferences">Show additional preferences<span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-ml-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-product-primary" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/ebd4b0d9.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button></div></div></div></fieldset></div></div></div></div></fieldset></div></div></div></div></div></fieldset></div></div></div></div><section class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-px-16 abb64-py-12 abb64-empty:hidden  abb64-rounded-16 abb64-border-1   "><h3 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN cKmNsf" data-testid="drone-heading-room-option">Your booking benefits</h3><div data-element-name="free-wifi-included" @if(!$pbHasWifi) style="visibility: hidden;"@endif class="abb64-box abb64-bg-generic-base-inset abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row abb64-justify-between abb64-mt-12 abb64-p-16  abb64-rounded-8    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row abb64-gap-12      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-product-primary" style="width: 48px; height: 48px; mask: url(&quot;/assets/ds/icons/788cf6fe.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN epXCjt">Free WiFi</p></div></div><div class="abb64-shrink-0 abb64-ml-8"><div class="abb64-box abb64-bg-feedback-positive abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4  abb64-rounded-2    " style="height: 22px;"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dNwEtM">FREE</span></div></div></div><div data-element-name="free-parking-included" @if(!$pbParking) style="visibility: hidden;"@endif class="abb64-box abb64-bg-generic-base-inset abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row abb64-justify-between abb64-mt-12 abb64-p-16  abb64-rounded-8    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row abb64-gap-12      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-product-primary" style="width: 48px; height: 48px; mask: url(&quot;/assets/ds/icons/95deb270.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN epXCjt">{{ $pbParking && !$pbParking['free'] ? 'Parking available' : 'Parking' }}</p></div></div><div class="abb64-shrink-0 abb64-ml-8"><div class="abb64-box abb64-bg-feedback-positive abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4  abb64-rounded-2    " style="height: 22px;"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dNwEtM">FREE</span></div></div></div></section><div data-component="booking-terms-and-cancellation-panel" class="abb64-box abb64-fill-inherit abb64-text-inherit      "></div><div style="display: initial;"><span data-component-name="bookingsPage-sticky-CTA-container" class="abb64-box abb64-fill-inherit abb64-text-inherit      "><section dataelementname="mob-bf-continue-step1-button" data-element-name="mob-bf-continue-step1-button" class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-px-16 abb64-py-12 abb64-empty:hidden  abb64-rounded-16 abb64-border-1   "><div style="display: initial;"><div class="Grid__GridStyled-sc-30ivvs-0 kiEAFL"><div class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><button data-testid="shimmer-cta" data-action="nextPage" type="button" id="btnPbNextStep" class="abb64-box abb64-bg-product-primary abb64-fill-generic-base-inverted abb64-text-generic-base-inverted abb64-items-center abb64-cursor-pointer abb64-flex abb64-flex-col abb64-justify-center abb64-px-16 abb64-py-8  abb64-rounded-base abb64-border-0   abb64-interactive-style abb64-interactive-primary abb64-focus-ring-interactive-border abb64-interactive-bg  " data-active-pressed="true" style="height: 36px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN uzrnd">NEXT: FINAL STEP</span></div></button></div><div class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><div data-element-name="sticky-cta-footer" class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-text-center      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN eHPJRe" data-element-name="you-wont-be-charged-yet-assurance-message">You won't be charged yet.</span></div></div></div></div></div></section></span></div></div></div><div data-testid="right-content" class="GridItem__GridItemStyled-sc-3btv1u-0 sMhHM"><aside data-testid="column-grid-container" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-px-8 abb64-py-12 abb64-gap-y-8      "><section dataelementname="bf-date-card" data-element-name="bf-date-card" class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-px-16 abb64-py-8 abb64-empty:hidden  abb64-rounded-16 abb64-border-1   " data-mimir-element-data="mspa"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mt-0      "><div data-testid="trip-check-in-wrapper" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row abb64-justify-between abb64-my-8      "><div data-testid="checkin-date" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-start abb64-flex abb64-flex-col      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 cvGIBA dQEhrw">Check-in</span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN fCPmEM">{{ $checkInDate->format('D, M j') }}</p><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 jZVkWY ejvTvM">{{ $pbCheckinTime }}</span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mx-0      "><span role="img" aria-label="to" class="abb64-inline-flex abb64-align-baseline abb64-mx-8"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 12px; height: 12px; mask: url(&quot;/assets/ds/icons/6cfb7e0c.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></div><div data-testid="checkout-date" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-start abb64-flex abb64-flex-col      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 cvGIBA dQEhrw">Check-out</span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN fCPmEM">{{ $checkOutDate->format('D, M j') }}</p><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 jZVkWY ejvTvM">{{ $pbCheckoutTime }}</span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-row      "><div data-testid="stay-length" data-pb="1" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-col abb64-mr-0      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN fHRDdc">{{ $nights }}</p><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 jZVkWY ejvTvM">{{ \Illuminate\Support\Str::plural('night', $nights) }}</span></div></div></div></div></section><div style="display: initial;"><div data-component="PropertyInfo"><section datacomponent="combined-hotel-card-container" data-component="combined-hotel-card-container" class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-p-16 abb64-px-16 abb64-py-12 abb64-empty:hidden  abb64-rounded-16 abb64-border-1   "><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mb-24 abb64-mt-16      "><div class="Grid__GridStyled-sc-30ivvs-0 kNZGNf"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-row abb64-ml-8      "><div data-testid="image-box" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-overflow-hidden  abb64-rounded-8    " style="width: 84px;"><div data-testid="hotel-image-container" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-overflow-hidden  abb64-rounded-2    " style="width: inherit; min-height: 112px;"><img loading="lazy" alt="{{ $property->name }}" src="{{ $pbHotelImage }}" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1  kbRAsk" sizes="84px"></div></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-1 abb64-ml-12      "><div data-testid="property-title" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col      "><div data-element-name="trip-summary-value-badge" data-element-id="trip-summary-value-badge-e3d63d8f-7a23-4d2d-b65a-aab001360cab" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mb-12      " data-mimir-element-data="mspa"><div spacing="S" class="Gridstyled__GridStyled-sc-dfh2k0-0 fmOsRI"><div class="Itemstyled__Item-sc-12uga7p-0 jKZBth"><div data-testid="badge" data-element-name="value-badge" data-element-id="value-badge-b2443b55-e85a-4c63-815d-6f91d5d15161" class="abb64-box abb64-bg-product-price abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0 abb64-px-8 abb64-py-4  abb64-rounded-2    " data-mimir-element-data="mspa" style="height: 22px;@if(!$pbBadge) visibility: hidden;@endif"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dNwEtM">{{-- one style attribute: a second one is ignored by browsers, which showed the empty slot's placeholder --}}{{ ($pbBadge['kind'] ?? 'best_seller') === 'best_seller' ? 'Best Seller' : $pbBadge['label'] }}</span></div></div></div></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-row abb64-my-8      "><h2 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN iUJbYH" data-section="property-name" data-testid="property-name-id">{{ $property->name }}</h2></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-inline      "><div data-component="rating-stars-tooltip" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-inline      "><div tabindex="0" aria-describedby="32dc65831e17d" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-inline-block abb64-px-0      "><div data-component="star-rating" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><span class="ScreenReaderOnly__ScreenReaderOnlyStyled-sc-szxtre-0 fuICnK">{{ $pbStars }} {{ \Illuminate\Support\Str::plural('star', $pbStars) }} out of 5</span><span role="img" aria-hidden="true" @if($pbStars < 1) style="visibility: hidden;"@endif class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-product-rating-hotels" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/d473e92d.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span role="img" aria-hidden="true" @if($pbStars < 2) style="visibility: hidden;"@endif class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-product-rating-hotels" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/d473e92d.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span role="img" aria-hidden="true" @if($pbStars < 3) style="visibility: hidden;"@endif class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-product-rating-hotels" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/d473e92d.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span role="img" aria-hidden="true" @if($pbStars < 4) style="visibility: hidden;"@endif class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-product-rating-hotels" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/d473e92d.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span role="img" aria-hidden="true" @if($pbStars < 5) style="visibility: hidden;"@endif class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-product-rating-hotels" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/d473e92d.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></div></div></div><span id="32dc65831e17d" role="tooltip" class="ScreenReaderOnly__ScreenReaderOnlyStyled-sc-szxtre-0 fuICnK"><span class="ScreenReaderOnly__ScreenReaderOnlyStyled-sc-szxtre-0 fuICnK">tooltip</span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN grrzMO">This star rating is provided to Prime Booking by the property, and is usually determined by an official hotel ratings organisation or a third party.</p></span></div></div><div data-testid="review-score-wapper" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-row abb64-flex-wrap abb64-my-8 abb64-gap-8      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-baseline abb64-flex abb64-flex-col      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-baseline abb64-self-start abb64-flex abb64-flex-row      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-row      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN eNEzOb"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 iiiJNz eyidZH">{{ $pbHasReviews ? number_format($pbReviews['score'], 1) : '—' }}</span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 XbxKX eyidZH">{{ $pbHasReviews ? $pbReviews['label'] : 'No reviews yet' }}</span></p></div></div></div><div data-testid="review-count" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-end abb64-flex abb64-flex-row abb64-justify-start abb64-ml-0      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN iPwDjZ">{{ number_format($pbReviews['count']) }}</span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc esxcKL">reviews</span></div></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mt-0      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN bryJFz" data-section="property-address">{{ $pbAddress }}</span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-1      "><button tabindex="0" data-element-name="whats-nearby" type="button" class="abb64-box TextLink__TextLinkButtonStyled-sc-upxc4y-2 eAyiAB abb64-interactive-style abb64-interactive-generic abb64-inverted-focus-ring-interactive-focusonly abb64-interactive-bg  abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-outline-none abb64-text-start abb64-p-0   abb64-border-0   "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN etFMwF TextLink__TextStyled-sc-upxc4y-0 hXIeCX" label="What's nearby?">What's nearby?</span></button></div></div><div data-element-name="bf-review-snippet-panel" style="width: 100%; box-sizing: border-box;" data-element-id="bf-review-snippet-panel-Property Component" class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-inset abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-fit abb64-p-8  abb64-rounded-8    " data-mimir-element-data="pb-com-spa-mobile::booking"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN cSctOM" data-testid="review-message-snippet" style="min-height: 36.375px;">{{ $pbSnippet ? '"' . \Illuminate\Support\Str::limit(strip_tags((string) $pbSnippet->comment), 90) . '"' : 'No guest reviews yet. Be the first to review your stay.' }}</p><div class="abb64-items-center abb64-gap-4 abb64-flex abb64-flex-row"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN hQLUIr" data-testid="icon" @if(!$pbSnippet) style="visibility: hidden;"@endif>🇧🇩</p><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN iPwDjZ" data-testid="review-message-info">{{ $pbSnippet ? $pbSnippetName . ' · ' . $pbSnippet->created_at?->timezone(site_tz())->format('M Y') : 'Verified reviews' }}</p></div></div></div></div></div></div></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mb-24      "><button data-testid="toggle-booking-condition-bottomsheet" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-text-left abb64-p-0   abb64-border-0   "><div data-testid="cancellation-non-refundable" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-start abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-label="Extra low price! (non-refundable)" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-generic" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/fa5d72ff.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN fWjUjI">{{ $pbFreeCancel ? 'Free cancellation' : 'Non-refundable' }}</span></div></button></div><div style="display: initial;"><div data-component="RoomDetails"><section class="abb64-box abb64-bg-generic-base-background abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-m-0 abb64-px-16 abb64-py-12 abb64-empty:hidden  abb64-rounded-16 abb64-border-0   "><div data-element-name="bf-room-information" data-element-id="bf-room-information-8d6499ab-c0d1-48f8-8ca5-a23b4b1d0d52" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-row abb64-flex-nowrap      " data-mimir-element-data="pb-com-spa-mobile::booking"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-overflow-hidden abb64-mr-12  abb64-rounded-8    " style="width: 84px; min-width: 84px; height: 85px;"><img loading="lazy" alt="{{ $room->name }}" src="{{ $pbRoomImage }}" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1  kbRAsk" sizes="84px"></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-1      " style="flex-basis: auto;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col      "><h4 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN iPDsuC" data-testid="room-heading">{{ $rooms }} x {{ $selectedRoom->name }}@if(!empty($quote['rate_plan'])) — {{ $quote['rate_plan']['name'] }}@endif</h4><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mt-8      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 XbxKX beKZZw">Size:</span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK" data-testid="room-size">{{ $pbSize }}</span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 XbxKX beKZZw">Max:</span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK" data-testid="max-occupancy">{{ $pbOccupancy }}</span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-mb-8      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK" data-testid="max-occupancy">{{ $pbBed }}</span></div></div></div></div><ul data-testid="room-labels" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-pb-12 abb64-pt-12      "><li @if(!isset($pbFeatures[0])) style="visibility: hidden;"@endif class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-testid="room-label-item" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/7db6cf82.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN ffLWcT">{{ $pbFeatures[0] ?? '—' }}</span></div></li><li @if(!isset($pbFeatures[1])) style="visibility: hidden;"@endif class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-testid="room-label-item" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/7db6cf82.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN ffLWcT">{{ $pbFeatures[1] ?? '—' }}</span></div></li><li class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-testid="room-label-item" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-generic" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/7db6cf82.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN esxcKL">Book and pay now</span></div></li><li @if(!$pbLowStock) style="visibility: hidden;"@endif class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-testid="room-label-item" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-urgent" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/70939048.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dSiomf">{{ $pbLowStockText }}</span></div></li><li @if(!isset($pbFeatures[2])) style="visibility: hidden;"@endif class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-testid="room-label-item" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/7db6cf82.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN ffLWcT">{{ $pbFeatures[2] ?? '—' }}</span></div></li><li @if(!isset($pbFeatures[3])) style="visibility: hidden;"@endif class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-testid="room-label-item" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/7db6cf82.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN ffLWcT">{{ $pbFeatures[3] ?? '—' }}</span></div></li><li @if(!isset($pbFeatures[4])) style="visibility: hidden;"@endif class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-testid="room-label-item" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/7db6cf82.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN ffLWcT">{{ $pbFeatures[4] ?? '—' }}</span></div></li><li @if(!isset($pbFeatures[5])) style="visibility: hidden;"@endif class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-testid="room-label-item" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/7db6cf82.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN ffLWcT">{{ $pbFeatures[5] ?? '—' }}</span></div></li><li @if(!isset($pbFeatures[6])) style="visibility: hidden;"@endif class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-testid="room-label-item" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/7db6cf82.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN ffLWcT">{{ $pbFeatures[6] ?? '—' }}</span></div></li></ul><div class="Grid__GridStyled-sc-30ivvs-0 kNZGNf"><div class="GridItem__GridItemStyled-sc-3btv1u-0 cLPhJE"><div class="abb64-flex abb64-flex-col"><div @if(!isset($pbRoomFacilities[0])) style="visibility: hidden;"@endif class="abb64-items-center abb64-pb-8 abb64-flex abb64-flex-row"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><span class="abb64-inline-flex abb64-items-start"><span aria-hidden="true" class="abb64-inline-flex abb64-w-0 abb64-overflow-clip abb64-invisible"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK">|</span></span><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 13.0469px; height: 13.0469px; mask: url(&quot;/assets/ds/icons/460de3e5.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc ffLWcT">{{ $pbRoomFacilities[0] ?? '—' }}</p></div><div @if(!isset($pbRoomFacilities[1])) style="visibility: hidden;"@endif class="abb64-items-center abb64-pb-8 abb64-flex abb64-flex-row"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><span class="abb64-inline-flex abb64-items-start"><span aria-hidden="true" class="abb64-inline-flex abb64-w-0 abb64-overflow-clip abb64-invisible"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK">|</span></span><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 13.0469px; height: 13.0469px; mask: url(&quot;/assets/ds/icons/5a284c2e.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc ffLWcT">{{ $pbRoomFacilities[1] ?? '—' }}</p></div><div @if(!isset($pbRoomFacilities[2])) style="visibility: hidden;"@endif class="abb64-items-center abb64-pb-8 abb64-flex abb64-flex-row"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><span class="abb64-inline-flex abb64-items-start"><span aria-hidden="true" class="abb64-inline-flex abb64-w-0 abb64-overflow-clip abb64-invisible"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK">|</span></span><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 13.0469px; height: 13.0469px; mask: url(&quot;/assets/ds/icons/7db6cf82.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc ffLWcT">{{ $pbRoomFacilities[2] ?? '—' }}</p></div><div @if(!isset($pbRoomFacilities[3])) style="visibility: hidden;"@endif class="abb64-items-center abb64-pb-8 abb64-flex abb64-flex-row"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><span class="abb64-inline-flex abb64-items-start"><span aria-hidden="true" class="abb64-inline-flex abb64-w-0 abb64-overflow-clip abb64-invisible"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK">|</span></span><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 13.0469px; height: 13.0469px; mask: url(&quot;/assets/ds/icons/62851c50.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc ffLWcT">{{ $pbRoomFacilities[3] ?? '—' }}</p></div><div @if(!isset($pbRoomFacilities[4])) style="visibility: hidden;"@endif class="abb64-items-center abb64-pb-8 abb64-flex abb64-flex-row"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><span class="abb64-inline-flex abb64-items-start"><span aria-hidden="true" class="abb64-inline-flex abb64-w-0 abb64-overflow-clip abb64-invisible"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK">|</span></span><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 13.0469px; height: 13.0469px; mask: url(&quot;/assets/ds/icons/fc4c0705.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc ffLWcT">{{ $pbRoomFacilities[4] ?? '—' }}</p></div></div></div><div @if(!isset($pbRoomFacilities[5])) style="visibility: hidden;"@endif class="GridItem__GridItemStyled-sc-3btv1u-0 cLPhJE"><div class="abb64-flex abb64-flex-col"><div class="abb64-items-center abb64-pb-8 abb64-flex abb64-flex-row"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><span class="abb64-inline-flex abb64-items-start"><span aria-hidden="true" class="abb64-inline-flex abb64-w-0 abb64-overflow-clip abb64-invisible"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK">|</span></span><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 13.0469px; height: 13.0469px; mask: url(&quot;/assets/ds/icons/7db6cf82.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc ffLWcT">{{ $pbRoomFacilities[5] ?? '—' }}</p></div><div @if(!isset($pbRoomFacilities[6])) style="visibility: hidden;"@endif class="abb64-items-center abb64-pb-8 abb64-flex abb64-flex-row"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><span class="abb64-inline-flex abb64-items-start"><span aria-hidden="true" class="abb64-inline-flex abb64-w-0 abb64-overflow-clip abb64-invisible"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK">|</span></span><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 13.0469px; height: 13.0469px; mask: url(&quot;/assets/ds/icons/6df1e704.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc ffLWcT">{{ $pbRoomFacilities[6] ?? '—' }}</p></div><div @if(!isset($pbRoomFacilities[7])) style="visibility: hidden;"@endif class="abb64-items-center abb64-pb-8 abb64-flex abb64-flex-row"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><span class="abb64-inline-flex abb64-items-start"><span aria-hidden="true" class="abb64-inline-flex abb64-w-0 abb64-overflow-clip abb64-invisible"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK">|</span></span><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 13.0469px; height: 13.0469px; mask: url(&quot;/assets/ds/icons/5a00d5e2.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc ffLWcT">{{ $pbRoomFacilities[7] ?? '—' }}</p></div><div @if(!isset($pbRoomFacilities[8])) style="visibility: hidden;"@endif class="abb64-items-center abb64-pb-8 abb64-flex abb64-flex-row"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><span class="abb64-inline-flex abb64-items-start"><span aria-hidden="true" class="abb64-inline-flex abb64-w-0 abb64-overflow-clip abb64-invisible"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK">|</span></span><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 13.0469px; height: 13.0469px; mask: url(&quot;/assets/ds/icons/a0796639.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc ffLWcT">{{ $pbRoomFacilities[8] ?? '—' }}</p></div><button aria-label="Show more" data-testid="RoomFacilitiesSeeMore" data-element-name="bf-more-facilities-see-more-button" data-element-id="bf-more-facilities-see-more-button-05d77aee-1981-476c-bdf1-f87abbe8f95f" type="button" class="abb64-box TextLink__TextLinkButtonStyled-sc-upxc4y-2 eAyiAB abb64-interactive-style abb64-interactive-generic abb64-inverted-focus-ring-interactive-focusonly abb64-interactive-bg  abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-outline-none abb64-text-start abb64-p-0   abb64-border-0   " data-mimir-element-data="mspa" @if($pbRoomFacilities->count() <= 9) style="visibility: hidden;"@endif><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN fdIZzp TextLink__TextStyled-sc-upxc4y-0 hXIeCX" label="+{{ max(0, $pbRoomFacilities->count() - 9) }} more">+{{ max(0, $pbRoomFacilities->count() - 9) }} more</span></button></div></div></div></section></div></div></div></section></div></div><div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-px-0 abb64-py-4      "><div class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-surface abb64-fill-generic-base-default abb64-shadow-bottom-s abb64-text-generic-base-default  abb64-rounded-16    "><div role="alert" aria-live="polite" data-component="CheapestRoomReminder" @if(!$pbCheapest) style="visibility: hidden;"@endif class="abb64-box abb64-bg-feedback-positive-subtle abb64-fill-feedback-on-positive-subtle abb64-text-feedback-on-positive-subtle abb64-items-stretch abb64-flex abb64-overflow-hidden abb64-p-16  abb64-rounded-16    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-grow abb64-flex-wrap      abb64-m:flex-nowrap    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-grow      " style="flex-basis: 0px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-gap-12      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 20px; height: 20px; mask: url(&quot;/assets/ds/icons/2560fab9.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL"><span><strong>Great choice on price </strong>– this is the lowest rate at {{ $property->name }}.</span></p></div></div></p></div></div></div></div></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-px-0 abb64-py-4      "><div class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-surface abb64-fill-generic-base-default abb64-shadow-bottom-s abb64-text-generic-base-default  abb64-rounded-16    "><div role="alert" aria-live="assertive" data-component="reminder-available-rooms" @if(!$pbLowStock) style="visibility: hidden;"@endif class="abb64-box abb64-bg-feedback-negative-subtle abb64-fill-feedback-on-negative-subtle abb64-text-feedback-on-negative-subtle abb64-items-stretch abb64-flex abb64-overflow-hidden abb64-p-16  abb64-rounded-16    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-grow abb64-flex-wrap      abb64-m:flex-nowrap    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-grow      " style="flex-basis: 0px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-gap-12      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 20px; height: 20px; mask: url(&quot;/assets/ds/icons/70939048.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL"><span>{{ $pbLowStockText }}</span></p></div></div></p></div></div></div></div></div></div><div><div class="abb64-overflow-hidden abb64-relative"><section datacomponent="CampaignListContainer" data-element-name="promo-selection-section" data-element-id="promo-selection-section-01b984b8-db23-4886-bd4a-facfdfad47bc" data-component="CampaignListContainer" class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-px-16 abb64-py-12 abb64-empty:hidden  abb64-rounded-16 abb64-border-1   " data-mimir-element-data="mspa"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 32px; height: 32px; mask: url(&quot;/assets/ds/icons/320ea971.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><h3 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc lmTaGR" data-testid="pmc-campaign-container-header">Coupons</h3></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col      "><div class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-h-0 abb64-m-0 abb64-mt-8 abb64-p-0 abb64-px-0  abb64-rounded-tl-16 abb64-rounded-tr-16 abb64-rounded-br-0 abb64-rounded-bl-0  abb64-border-0   "></div><div class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-m-0 abb64-px-0 abb64-py-0 abb64-pb-4 abb64-gap-4   abb64-border-0   "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col      "><button data-testid="pmc-coupon-card" data-is-selected="true" data-component="selected-campaign-card" data-element-name="promo-selection-campaign-item" data-element-id="promo-selection-campaign-item-7633b6dc-d0cc-4ed3-afe8-50ad8b1878e5" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-cursor-pointer abb64-flex abb64-px-0   abb64-border-0   " data-mimir-element-data="mspa" style="z-index: auto;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex      "><div class="abb64-box abb64-bg-generic-base-surface abb64-border-feedback-positive-strong abb64-fill-inherit abb64-shadow-bottom-s abb64-text-inherit abb64-border-solid abb64-grow abb64-text-start  abb64-rounded-tl-16 abb64-rounded-tr-0 abb64-rounded-br-0 abb64-rounded-bl-16  abb64-border-t-1 abb64-border-r-0 abb64-border-b-1 abb64-border-l-1    "><div class="abb64-p-12 abb64-flex abb64-flex-row"><img loading="eager" alt="Prime Booking Discount" src="{{ asset('images/logo-icon.png') }}" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1 iLkjUO" style="width: 36px; height: 36px; object-fit: contain; border-radius: 8px; background: #ffffff; padding: 2px; border: 1.5px solid #22c55e;"><div class="abb64-ml-8 abb64-gap-4 abb64-flex abb64-flex-col"><h3 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dEOXXK">৳ {{ number_format($couponDiscount) }} off</h3><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN ftsLmY">Instant discount</span></div></div></div><div class="abb64-box abb64-bg-generic-base-surface abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-relative      " style="z-index: 1;"><div class="abb64-box abb64-bg-generic-base-surface abb64-fill-inherit abb64-text-inherit abb64-absolute  abb64-rounded-tl-0 abb64-rounded-tr-0 abb64-rounded-br-max abb64-rounded-bl-max     " style="top: -1px; left: 1px; width: 16px; height: 8px;"></div><div class="abb64-box sc-eeDRCY ciAffU abb64-bg-generic-base-transparent abb64-border-feedback-positive-strong abb64-fill-inherit abb64-text-inherit abb64-border-solid  abb64-rounded-tl-0 abb64-rounded-tr-0 abb64-rounded-br-max abb64-rounded-bl-max  abb64-border-t-0 abb64-border-r-1 abb64-border-b-1 abb64-border-l-1    " style="width: 18px; height: 10px;"></div><div class="abb64-box abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-h-auto abb64-border-dashed abb64-grow abb64-my-0 abb64--ml-8   abb64-border-t-0 abb64-border-r-1 abb64-border-b-0 abb64-border-l-0    " style="width: 18px;"></div><div class="abb64-box sc-koXPp gpdsGi abb64-bg-generic-base-transparent abb64-border-feedback-positive-strong abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-mt-auto  abb64-rounded-tl-max abb64-rounded-tr-max abb64-rounded-br-0 abb64-rounded-bl-0  abb64-border-t-1 abb64-border-r-1 abb64-border-b-0 abb64-border-l-1    " style="width: 18px; height: 10px;"></div></div><div class="abb64-box abb64-bg-generic-base-surface abb64-border-feedback-positive-strong abb64-fill-inherit abb64-shadow-bottom-s abb64-text-inherit abb64-border-solid  abb64-rounded-tl-0 abb64-rounded-tr-16 abb64-rounded-br-16 abb64-rounded-bl-0  abb64-border-t-1 abb64-border-r-1 abb64-border-b-1 abb64-border-l-0    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-h-full abb64-items-center abb64-flex abb64-justify-center abb64-pr-24 abb64-pl-16      "><div class="abb64-box abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-border-none abb64-flex abb64-justify-center  abb64-rounded-max abb64-border-1   " style="width: 36px; height: 36px;"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 32px; height: 32px; mask: url(&quot;/assets/ds/icons/9007949f.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></div></div></div></div></button></div></div><div class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-m-0 abb64-p-0 abb64-px-8  abb64-rounded-tl-0 abb64-rounded-tr-0 abb64-rounded-br-16 abb64-rounded-bl-16  abb64-border-0   " style="height: 8px;"></div></div></section></div></div><div data-element-name="bf-price-section" data-element-id="bf-price-section-7c7dd46f-a2c2-43a3-8ff0-e2baa9f3c483" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-grid abb64-gap-y-8      " data-mimir-element-data="mspa"><div data-testid="we-price-match-v2-container" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-px-0 abb64-py-0      "><div class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-surface abb64-fill-generic-base-default abb64-shadow-bottom-s abb64-text-generic-base-default  abb64-rounded-16    "><div role="alert" aria-live="polite" data-component="WePriceMatchV2" class="abb64-box abb64-bg-feedback-positive-subtle abb64-fill-feedback-on-positive-subtle abb64-text-feedback-on-positive-subtle abb64-items-stretch abb64-flex abb64-overflow-hidden abb64-p-16  abb64-rounded-16    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-grow abb64-flex-wrap      abb64-m:flex-nowrap    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-grow      " style="flex-basis: 0px;"><h4 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 dgSnCi epXCjt"><div data-test-id="we-price-match-v2" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN beKZZw">{{ price_guarantee() ? 'We price match.' : 'Clear pricing.' }}</span> {{ price_guarantee() ? 'Find it for less, and we\'ll match it!' : 'Taxes and fees are shown before you pay.' }}</span><div class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-block abb64-relative      " style="top: 2px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-1      "><button data-element-name="pb-price-guarantee-info-icon" aria-label="More information about pricing" tabindex="0" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-inline-block abb64-pr-0 abb64-pl-4   abb64-border-0   "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/fc3a270a.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></button></div></div></div></div></h4><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN beKZZw" data-element-name="fpc-you-saved-amount" data-fpc-value="৳ {{ number_format($couponDiscount) }}">You saved ৳ {{ number_format($couponDiscount) }} on this booking!</span></p></div></div></div></div></div><section refobj="[object Object]" datacomponent="PriceSection" data-component="PriceSection" class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-p-0 abb64-px-0 abb64-py-0 abb64-empty:hidden  abb64-rounded-16 abb64-border-1   "><div class="PriceSection__priceBreakdown--207xf PriceSection__desktop--1gBXN PriceSection__rounded--3KaLS"><div class="OffersRibbon-module__container--3Vfxm"><div data-section="ribbon-discount" class="abb64-box abb64-bg-product-price abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-mr-0 abb64-p-0 abb64-px-8 abb64-py-4  abb64-rounded-2    " style="height: 22px;"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dNwEtM">{{ $pbOffPercent > 0 ? $pbOffPercent . '% OFF TODAY' : 'Best available rate' }}</span></div></div><div data-element-name="bf-price-break-down-section" data-element-id="bf-price-break-down-section-f500a157-ba93-4698-8d01-7f5669256772" class="abb64-box abb64-fill-inherit abb64-text-inherit      " data-mimir-element-data="mspa"><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-component="pricing-break-down-item-container"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q"><span data-section="cross-out-price">Original price&nbsp;({{ $roomsNightsLabel }})</span></span><span data-component="break-down-10-amount" class="BreakdownItem__spaceAround--1e95Q BreakdownItem__crossedOut--2SlfC BreakdownItem__price--3soft" data-element-name="fpc-cor-price" data-fpc-value="৳ {{ number_format($rawSubtotal) }}">৳ {{ number_format($rawSubtotal) }}</span></div><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-component="pricing-break-down-item-container"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q"><span data-section="our-price">Our price&nbsp;</span></span><span data-component="break-down-26-amount" class="BreakdownItem__spaceAround--1e95Q BreakdownItem__crossedOut--2SlfC BreakdownItem__price--3soft" data-element-name="fpc-our-price" data-fpc-value="৳ {{ number_format($finalTotal) }}">৳ {{ number_format($finalTotal) }}</span></div><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-component="pricing-break-down-item-container"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q BreakdownItem__greenAccessible--_cCLb"><div class="abb64-items-center abb64-gap-4 abb64-flex abb64-flex-row" data-section="instant-discount"><span>Instant discount</span></div></span><span data-component="break-down-14-amount" class="BreakdownItem__spaceAround--1e95Q BreakdownItem__greenAccessible--_cCLb BreakdownItem__price--3soft" data-element-name="fpc-downlift-amount" data-fpc-value="-৳ {{ number_format($couponDiscount) }}">-৳ {{ number_format($couponDiscount) }}</span></div><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-component="pricing-break-down-item-container"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q"><span data-section="original-price">Room price&nbsp;({{ $roomsNightsLabel }})</span></span><span data-component="break-down-13-amount" class="BreakdownItem__spaceAround--1e95Q BreakdownItem__price--3soft" data-element-name="fpc-room-price" data-fpc-value="৳ {{ number_format($rawSubtotal) }}">৳ {{ number_format($rawSubtotal) }}</span></div><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-component="pricing-break-down-item-container"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q"><span data-component="break-down-taxes-and-fees-title">Taxes and fees</span></span><span data-component="break-down-1-amount" class="BreakdownItem__spaceAround--1e95Q BreakdownItem__price--3soft" data-element-name="fpc-tax-and-fee-amount" data-fpc-value="৳ {{ number_format($taxAmount) }}">৳ {{ number_format($taxAmount) }}</span></div><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-element-name="booking-fee-message"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q BreakdownItem__greenAccessible--_cCLb">Booking fees</span><span class="BreakdownItem__spaceAround--1e95Q BreakdownItem__greenAccessible--_cCLb BreakdownItem__bookingFee--2Z63N">FREE</span></div></div></div><div class="PriceSection__totalPriceContainer--3qbEl"><div class="TotalPrice__totalPrice--2C8XT" data-label-id="62780"><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><h3 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN lmTaGR" data-testid="price-label">Price<span class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-inline-block      "><div class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-block abb64-relative      " style="top: 2px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-1      "><button data-element-name="hotel-tax-and-service-fees" aria-label="More information for final price" tabindex="0" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-inline-block abb64-pr-0 abb64-pl-4   abb64-border-0   "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-generic-base-subtle" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/fc3a270a.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></button></div></div></div></span></h3></div><div data-section="total-price" class="TotalPrice__totalPriceMoneyDisplay--3_n_U"><div class="TotalPrice__boldText--2LSwz" data-section="final-price" data-value="143.16" data-currency-code="usd" data-element-name="fpc-total-price" data-fpc-value="৳ {{ number_format($finalTotal) }}">৳ {{ number_format($finalTotal) }}</div></div></div><div data-testid="new-cashback-section" class="abb64-box abb64-bg-generic-base-background abb64-fill-inherit abb64-text-inherit abb64-border-none abb64-flex abb64-flex-col abb64--mx-8 abb64-mt-8 abb64-p-8 abb64-empty:hidden  abb64-rounded-8    "></div><div role="separator" aria-orientation="horizontal" data-testid="fine-print-divider" class="abb64-box abb64-border-generic-base-subtle abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-0 abb64-border-dashed abb64-mt-8   abb64-border-t-1 abb64-border-r-0 abb64-border-b-0 abb64-border-l-0    "></div><div data-testid="processed-charge-summary-container" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-mt-8 abb64-gap-8      "><div data-element-name="bf-price-section-extra-charge-included" data-element-id="bf-price-section-extra-charge-included-b7299552-eef2-43de-999b-1076f309f864" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      " data-mimir-element-data="mspa"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK" data-section="included-charge"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN beKZZw">Included in price: </span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN eyidZH" data-element-name="bf-price-section-extra-charge-included-breakdown" data-element-id="bf-price-section-extra-charge-included-breakdown-57d07f59-947e-4fd2-8d75-359406bdddac" data-mimir-element-data="mspa">Tax {{ $pbTaxRate }}%</span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN eyidZH" data-element-name="bf-price-section-extra-charge-included-breakdown" data-element-id="bf-price-section-extra-charge-included-breakdown-fa5c654d-673e-4a8f-920e-fe3797b23b8d" data-mimir-element-data="mspa"></span></span></div></div><div class="PriceSection__dottedTopContainer--XY4pB"></div></div></section></div></aside></div></div></div><div class="abb64-my-24"><div class="Gridstyled__GridStyled-sc-dfh2k0-0 iUnsZj" style="text-align: center;"><div class="Itemstyled__Item-sc-12uga7p-0 jQmdxS"><img loading="lazy" alt="" srcset="/assets/ds/images/new-bf/15-mil-reviews-light.png 1x, /assets/ds/images/new-bf/15-mil-reviews-light@2x.png 2x" src="/assets/ds/images/new-bf/15-mil-reviews-light.png" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1  dYvuZr" sizes="40px"><h4 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 eWlwxZ QgTbk">{{ \App\Models\SiteSetting::get('checkout_trust_1_title', 'VERIFIED GUEST REVIEWS') }}</h4><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN jdUSpz">Find the perfect place to stay. Read honest reviews from the Prime Booking travel community.</span></div><div class="sc-kbhJrz cGsvsJ HiddenCssstyled__HiddenCssStyled-sc-xmf79t-0 gHyrvE"></div><div class="Dividerstyled__DividerStyled-sc-1fq3j2e-0 fMRzCO HiddenCssstyled__HiddenCssStyled-sc-xmf79t-0 hTKKWT"><div class="Dividerstyled__Sideline-sc-1fq3j2e-1 hGbwrJ"></div></div><div class="Itemstyled__Item-sc-12uga7p-0 jQmdxS"><img loading="lazy" alt="" srcset="/assets/ds/images/new-bf/price-guarantee.png 1x, /assets/ds/images/new-bf/price-guarantee@2x.png 2x" src="/assets/ds/images/new-bf/price-guarantee.png" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1  dYvuZr" sizes="40px"><h4 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 eWlwxZ QgTbk">{{ price_guarantee() ? 'BEST PRICE GUARANTEE' : 'CLEAR PRICING' }}</h4><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN jdUSpz">{{ price_guarantee() ? 'Nobody works harder to get you the best price. And if you find one lower, we\'ll refund you the difference.' : 'The total you see here includes every tax and fee. Nothing is added after you book.' }}</span></div><div class="sc-kbhJrz cGsvsJ HiddenCssstyled__HiddenCssStyled-sc-xmf79t-0 gHyrvE"></div><div class="Dividerstyled__DividerStyled-sc-1fq3j2e-0 fMRzCO HiddenCssstyled__HiddenCssStyled-sc-xmf79t-0 hTKKWT"><div class="Dividerstyled__Sideline-sc-1fq3j2e-1 hGbwrJ"></div></div><div class="Itemstyled__Item-sc-12uga7p-0 jQmdxS"><img loading="lazy" alt="" srcset="/assets/ds/images/new-bf/customer-support.png 1x, /assets/ds/images/new-bf/customer-support@2x.png 2x" src="/assets/ds/images/new-bf/customer-support.png" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1  dYvuZr" sizes="40px"><h4 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 eWlwxZ QgTbk">{{ \App\Models\SiteSetting::get('checkout_trust_3_title', 'CUSTOMER SUPPORT') }}</h4><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN jdUSpz">{{ \App\Models\SiteSetting::get('checkout_trust_3_text', 'Help in Bangla and English. We\'re here for your booking.') }}</span></div></div></div></div></form>

  <div id="step2Section" class="step-section step-hidden">
    <!-- Back to guest details button -->
    <div style="max-width: 1200px; margin: 0 auto; padding: 12px 20px 0 20px;">
      <button type="button" id="btnBackToGuest" style="background: none; border: none; color: #2067da; font-size: 14px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; padding: 4px 0;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
        Back to guest details
      </button>
    </div>
    <div data-component="PaymentDetailsPage" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex-1      "><div data-testid="payment-details-page" class="abb64-box abb64-fill-inherit abb64-text-inherit      "><div data-component="sticky-timer" class="abb64-box abb64-fill-inherit abb64-shadow-none abb64-text-inherit abb64-w-full abb64-flex abb64-justify-between abb64-sticky abb64-mb-0 abb64-mt-0 abb64-px-0 abb64-py-0      " style="top: env(safe-area-inset-top); z-index: 100;"><div experimentoverride="WLBE-679" data-testid="sticky-countdown" class="abb64-box bf-sticky-timer abb64-bg-feedback-urgent-subtle abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-sticky abb64-px-8 abb64-py-8 abb64-pr-16      " style="top: 0px; z-index: 100; box-shadow: rgba(0, 0, 0, 0.1) 0px 4px 6px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-nowrap abb64-justify-center      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><p class="Paragraphstyled__ParagraphStyled-sc-180znkb-0 bdudPi kite-js-Paragraph ">This price is guaranteed for...</p><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-nowrap abb64-justify-start      "><svg width="1em" height="20px" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="SvgIconstyled__SvgIconStyled-sc-1i6f60b-0 kzBlTA sc-dPZUQH ljOrqc"><path d="M12 23.5C5.649 23.5.5 18.351.5 12S5.649.5 12 .5 23.5 5.649 23.5 12 18.351 23.5 12 23.5zm0-2a9.5 9.5 0 1 0 0-19 9.5 9.5 0 0 0 0 19zM11.5 6a1 1 0 0 1 2 0v7.08a1 1 0 0 1-.262.675l-3.5 3.83a1 1 0 1 1-1.476-1.35l3.238-3.543V6z"></path></svg><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN iBwtIb">{{ gmdate('H:i:s', max(0, (int) $holdSeconds)) }}</p></div></div></div></div></div></div><div data-testid="fixed-container-wrapper" class="abb64-box sc-jIGnZt cSvsvJ abb64-fill-inherit abb64-text-inherit      "><div class="Grid__GridStyled-sc-30ivvs-0 bQsvUF"><div data-testid="left-content" class="GridItem__GridItemStyled-sc-3btv1u-0 Wtwkc"><div data-testid="column-grid-container" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-px-8 abb64-py-12 abb64-gap-y-8      "><div data-testid="payment-details" class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-generic-base-default abb64-text-generic-base-default abb64-border-solid abb64-flex abb64-flex-col abb64-overflow-x-hidden abb64-p-0  abb64-rounded-16 abb64-border-1   "><div class="abb64-py-16" data-component="mob-flight-paymentCard-wrapper" data-testid="payment-panel-header"><div class="abb64-gap-16 abb64-flex abb64-flex-col"><div class="abb64-gap-4 abb64-px-16 abb64-flex abb64-flex-col"><h2 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN jORvCY" data-testid="payment-method-title">Payment method</h2><div data-testid="payment-method-badge" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-p-0      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-4"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-notice" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/558f585a.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN gAnuRz">All payment data is encrypted and secure</span></div></div></div></div><div data-component="CreditCardSecureIFrame" data-element-name="payment-form-container-legacy" data-element-id="payment-form-container-legacy-46c757a3-caff-494a-bffa-b5d5481e67dd" class="sc-SrznA eqJdPK" data-mimir-element-data="pb-com-spa-mobile::booking"><form novalidate="" data-component="paymentform"><div class="abb64-flex abb64-flex-col"><div class="abb64-flex abb64-flex-col" data-element="accordion-container"><div data-element="accordion-radio-container"><label data-component="payment-category-selection-1" data-element-name="payment-category" data-element-id="payment-category-9caebbf9-8452-4714-90e4-ddf7b0538883" class="abb64-box abb64-fill-product-primary abb64-text-product-primary abb64-self-center abb64-cursor-pointer abb64-flex abb64-p-16 abb64-pb-16      " data-mimir-element-data="mspa"><div data-active-pressed="true" class="abb64-box Inputstyled__InputContainerStyled-sc-1yd74ix-0 abb64-fill-inherit abb64-text-inherit abb64-self-center abb64-cursor-pointer abb64-relative abb64-mr-8  abb64-rounded-max    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  " style="width: 20px; min-width: 20px; height: 20px; min-height: 20px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full      "><input type="radio" class="Inputstyled__InputStyled-sc-1yd74ix-1 hGYtLZ" checked=""><div class="abb64-box RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0 lnuHEa abb64-border-generic-state-active abb64-fill-inherit abb64-text-inherit abb64-border-solid  abb64-rounded-max abb64-border-2   "></div><div class="abb64-box Inputstyled__OverlayStyled-sc-1yd74ix-2 kPRtQy abb64-bg-product-primary abb64-fill-inherit abb64-text-inherit  abb64-rounded-base    "></div></div></div><div style="margin-top: calc(1.5px); display: flex; flex-direction: row; flex: 1 1 0%;"><div class="abb64-w-full abb64-justify-between abb64-items-center abb64-flex abb64-flex-row"><div class="abb64-gap-4 abb64-flex abb64-flex-col" style="width: 300px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN epXCjt">Credit/debit card</p></div><div class="abb64-justify-center abb64-flex abb64-flex-col" data-component="CreditDebitCard-available-payment-methods"><div class="abb64-gap-8 abb64-flex abb64-flex-row"><span role="img" aria-label="Visa" class="abb64-inline-flex"><img alt="" src="/assets/ds/images/mvc/default/ic_visa@2x_v3.png" role="presentation" class="abb64-w-auto" style="aspect-ratio: 4 / 3; height: 32px; object-fit: contain;"></span><span role="img" aria-label="Mastercard" class="abb64-inline-flex"><img alt="" src="/assets/ds/images/mvc/default/ic_master_2.png" role="presentation" class="abb64-w-auto" style="aspect-ratio: 4 / 3; height: 32px; object-fit: contain;"></span><span role="img" aria-label="American Express" class="abb64-inline-flex"><img alt="" src="/assets/ds/images/mvc/default/ic_americanexpress.png" role="presentation" class="abb64-w-auto" style="aspect-ratio: 4 / 3; height: 32px; object-fit: contain;"></span><span role="img" aria-label="JCB" class="abb64-inline-flex"><img alt="" src="/assets/ds/images/mvc/default/ic_jcb.png" role="presentation" class="abb64-w-auto" style="aspect-ratio: 4 / 3; height: 32px; object-fit: contain;"></span><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-1      "><div class="abb64-items-center abb64-flex abb64-flex-row" tabindex="0" aria-describedby="785a80d7d0c008"><div class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-generic-base-default abb64-text-generic-base-default abb64-border-solid abb64-text-center abb64-py-2  abb64-rounded-2 abb64-border-1   " style="width: 38px;"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN havBPU">+3</span></div></div></div><span id="785a80d7d0c008" class="ScreenReaderOnly__ScreenReaderOnlyStyled-sc-szxtre-0 fuICnK"><div class="abb64-gap-8 abb64-flex abb64-flex-col"><div class="abb64-gap-8 abb64-flex abb64-flex-row"><span role="img" aria-label="Discover" class="abb64-inline-flex"><img alt="" src="/assets/ds/images/mvc/default/discover_card.png" role="presentation" class="abb64-w-auto" style="aspect-ratio: 4 / 3; height: 32px; object-fit: contain;"></span><span role="img" aria-label="Diners" class="abb64-inline-flex"><img alt="" src="/assets/ds/images/mvc/default/ic_diner_club.png" role="presentation" class="abb64-w-auto" style="aspect-ratio: 4 / 3; height: 32px; object-fit: contain;"></span><span role="img" aria-label="UnionPay - Creditcard" class="abb64-inline-flex"><img alt="" src="/assets/ds/images/mvc/default/ic_card_unionpay.png" role="presentation" class="abb64-w-auto" style="aspect-ratio: 4 / 3; height: 32px; object-fit: contain;"></span></div></div></span></div></div></div></div></div></label></div><div class="abb64-block" data-testid="credit-debit-card-category-content"><div class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-surface abb64-fill-generic-base-default abb64-text-generic-base-default  abb64-rounded-0    "><div class="abb64-gap-4 abb64-pb-16 abb64-px-16 abb64-flex abb64-flex-col"><div class="abb64-pb-8 abb64-pt-8 abb64-px-0" data-testid="scarcity-urgency-annotation" data-component="scarcity-urgency-annotation" @if(!$pbLowStock) style="visibility: hidden;"@endif data-element-name="urgency-nudge-payment-form" data-element-id="urgency-nudge-payment-form-d20451ee-59a5-4e6d-8df5-ad6bb99153f1" data-mimir-element-data="pb-com-spa-mobile::lib-payment-sdk"><div class="abb64-w-fit abb64-h-fit abb64-animate-shimmer" style="--shimmer-duration: 1400ms; --shimmer-delay: 0ms; --shimmer-iteration-count: 2; --shimmer-direction: normal;"><div class="abb64-items-center abb64-gap-4 abb64-flex abb64-flex-row"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-urgent" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/997b98ca.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kDAUGs"><b>{{ $pbLowStock ? $pbLowStockText : 'Limited rooms available. Book now!' }}</b></span></div></div></div><div></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-items-start abb64-flex abb64-gap-24      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-grow abb64-gap-12       pb-cc-hosted"><style>.pb-cc-hosted{position:relative}.pb-cc-hosted>:not(.pb-cc-note){visibility:hidden}.pb-cc-note{position:absolute;inset:0;display:flex;align-items:center;gap:10px;padding:16px;border:1px dashed #c3cad6;border-radius:8px;background:#f6f8fb;color:#2a2a2e;font-size:14px;line-height:1.45;z-index:1}</style><div class="pb-cc-note" role="note">
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#2067e1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
<span>You'll enter your card details securely on the SSLCommerz payment page after you click <strong>Book now</strong>. Prime Booking never sees or stores your card number.</span>
</div><div class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 cjesVR abb64-fill-inherit abb64-text-inherit abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-feedback-positive-strong abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy dxRTtg" id="6e1afc3180263">Card holder name *</span></div></legend></fieldset><label data-active-pressed="true" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-relative  abb64-rounded-8    abb64-interactive-style abb64-interactive-positive abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-flex abb64-flex-col abb64-flex-1 abb64-relative      "><div class="abb64-box FormFieldstyled__LabelStyled-sc-11x6xcu-0 hpycci abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full abb64-items-center abb64-flex abb64-overflow-hidden abb64-absolute abb64-pt-0 abb64-pl-12   abb64-border-0   " style="left: 3px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN fkhyBF">Name on Card</p></div><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kLHmij FormFieldstyled__InputTypographyStyled-sc-11x6xcu-1 kZWmVt"><input maxlength="64" autocomplete="cc-name" data-testid="ccform-text-input" data-shouldremovesuccessintent="false" data-element-name="payment-card-holder-name" data-element-id="payment-card-holder-name-f1d7433a-c7e0-44f4-89e8-7190e795f007" data-component="cardholder-name" name="cardHolderName" aria-label="Card holder name" placeholder="Name on Card" type="text" class="abb64-box InputBase__StyledBox-sc-53odve-0 bMzsQY abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-full abb64-mt-0 abb64-px-2 abb64-pb-0 abb64-pt-0 abb64-pr-16 abb64-pl-2   abb64-border-0   " value="{{ old('guest_name', $user?->name ?? '') }}" data-intent="success" data-mimir-element-data="mspa"></span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-cursor-text abb64-flex abb64-whitespace-nowrap abb64-py-12 abb64-pr-16   abb64-border-0   "><button tabindex="-1" aria-label="Clear" aria-hidden="true" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-flex abb64-pointer-events-none abb64-p-0   abb64-border-0   " style="opacity: 0;"><span class="abb64-box ads-input-action ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-label="Clear" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/dd3ccc12.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button></div></label></div></div></div><div class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 bZOxIb abb64-fill-inherit abb64-text-inherit abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy havBPU" id="5422e8086c90d8">Credit/debit card number *</span></div></legend></fieldset><label data-active-pressed="true" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-relative  abb64-rounded-8    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-cursor-text abb64-flex abb64-whitespace-nowrap abb64-py-12 abb64-pl-12   abb64-border-0   "><span class="abb64-box ads-input-icon-container  abb64-fill-generic-base-subtle abb64-text-generic-base-subtle abb64-inline-flex      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/ebdba579.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-flex abb64-flex-col abb64-flex-1 abb64-relative      "><div class="abb64-box FormFieldstyled__LabelStyled-sc-11x6xcu-0 hpycci abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full abb64-items-center abb64-flex abb64-overflow-hidden abb64-absolute abb64-pt-0 abb64-pl-8   abb64-border-0   " style="left: 3px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN gGOekt">Card Number</p></div><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kLHmij FormFieldstyled__InputTypographyStyled-sc-11x6xcu-1 huePge"><input autocomplete="off" data-testid="ccform-text-input" data-shouldremovesuccessintent="false" data-element-name="payment-card-number" data-element-id="payment-card-number-4ed6fa72-2256-43e2-b2e7-32944348c6ad" data-component="ccNumber" inputmode="numeric" name="cardNumber" aria-label="Credit/debit card number" placeholder="Card Number" required="" type="text" class="abb64-box InputBase__StyledBox-sc-53odve-0 bMzsQY abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-full abb64-mt-0 abb64-px-2 abb64-pb-0 abb64-pt-0 abb64-pr-8 abb64-pl-8   abb64-border-0   " value="" data-mimir-element-data="mspa"></span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-cursor-text abb64-flex abb64-whitespace-nowrap abb64-py-12 abb64-pr-16   abb64-border-0   "><button tabindex="-1" aria-label="Clear" aria-hidden="true" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-flex abb64-pointer-events-none abb64-p-0   abb64-border-0   " style="opacity: 0;"><span class="abb64-box ads-input-action ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-label="Clear" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/dd3ccc12.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button><button tabindex="0" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-flex abb64-p-0   abb64-border-0   "><span class="abb64-box ads-input-icon-container  abb64-fill-generic-base-subtle abb64-text-generic-base-subtle abb64-inline-flex      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/34e9c1ce.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button></div></label></div></div></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-nowrap abb64-gap-12      "><div class="GridItem__GridItemStyled-sc-3btv1u-0 cLPhJE"><div data-component="SavedExpiryDate" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-start abb64-justify-between      "><div class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 bZOxIb abb64-fill-inherit abb64-text-inherit abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy havBPU" id="95d9baa74feb88">Expiry date *</span></div></legend></fieldset><label data-active-pressed="true" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-relative  abb64-rounded-8    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-flex abb64-flex-col abb64-flex-1 abb64-relative      "><div class="abb64-box FormFieldstyled__LabelStyled-sc-11x6xcu-0 hpycci abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full abb64-items-center abb64-flex abb64-overflow-hidden abb64-absolute abb64-pt-0 abb64-pl-12   abb64-border-0   " style="left: 3px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN gGOekt">MM/YY</p></div><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kLHmij FormFieldstyled__InputTypographyStyled-sc-11x6xcu-1 kZWmVt"><input maxlength="5" autocomplete="off" data-testid="ccform-expiry-input" data-shouldremovesuccessintent="false" data-element-name="payment-card-expiry-date" data-element-id="payment-card-expiry-date-909d50a5-5bad-4c71-aa5c-8c1129b691ad" data-component="cc-expiry" inputmode="numeric" name="expiryDate" placeholder="MM/YY" type="text" class="abb64-box InputBase__StyledBox-sc-53odve-0 bMzsQY abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-full abb64-mt-0 abb64-px-2 abb64-pb-0 abb64-pt-0 abb64-pr-16 abb64-pl-2   abb64-border-0   " value="" data-mimir-element-data="mspa"></span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-cursor-text abb64-flex abb64-whitespace-nowrap abb64-py-12 abb64-pr-16   abb64-border-0   "><button tabindex="-1" aria-label="Clear" aria-hidden="true" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-flex abb64-pointer-events-none abb64-p-0   abb64-border-0   " style="opacity: 0;"><span class="abb64-box ads-input-action ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-label="Clear" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/dd3ccc12.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button></div></label></div></div></div></div></div><div class="GridItem__GridItemStyled-sc-3btv1u-0 cLPhJE"><div class="abb64-items-center abb64-gap-8 abb64-flex abb64-flex-row" data-element-name="payment-card-cvv-code" data-element-id="payment-card-cvv-code-7f523510-7b19-45b5-bc51-bf7da1962ae1" data-mimir-element-data="mspa"><div class="abb64-grow abb64-flex abb64-flex-col"><div aria-disabled="false" class="abb64-box FormFieldstyled__InputContainerStyled-sc-11x6xcu-2 bZOxIb abb64-fill-inherit abb64-text-inherit abb64-isolate      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-relative abb64-pt-0      " style="min-height: 44px;"><fieldset class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-absolute abb64-m-0 abb64-p-0 abb64-pl-8  abb64-rounded-8 abb64-border-1   "><legend><div class="abb64-box abb64-px-4 abb64-fill-inherit abb64-text-inherit abb64-inline-flex      " style="z-index: 1; background: linear-gradient(to bottom, var(--ads-bg-generic-base-surface) calc(50% + 2px), var(--ads-bg-generic-base-transparent) calc(50% - 2px));"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 kuhpwy havBPU" id="eb10e5bddba2a8">CVC/CVV *</span></div></legend></fieldset><label data-active-pressed="true" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex abb64-relative  abb64-rounded-8    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-flex abb64-flex-col abb64-flex-1 abb64-relative      "><div class="abb64-box FormFieldstyled__LabelStyled-sc-11x6xcu-0 hpycci abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full abb64-items-center abb64-flex abb64-overflow-hidden abb64-absolute abb64-pt-0 abb64-pl-12   abb64-border-0   " style="left: 3px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN gGOekt">CVC/CVV</p></div><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kLHmij FormFieldstyled__InputTypographyStyled-sc-11x6xcu-1 kZWmVt"><input maxlength="3" autocomplete="off" data-testid="ccform-cvv-input" data-shouldremovesuccessintent="false" data-element-name="mob-bf-cvv-code" data-component="cc-cvc" inputmode="numeric" name="cvv" aria-label="CVC/CVV" placeholder="CVC/CVV" type="text" class="abb64-box InputBase__StyledBox-sc-53odve-0 bMzsQY sc-dtBdUo jhPdXs abb64-fill-generic-base-default abb64-text-generic-base-default abb64-w-full abb64-mt-0 abb64-px-2 abb64-pb-0 abb64-pt-0 abb64-pr-16 abb64-pl-2   abb64-border-0   " value=""></span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-cursor-text abb64-flex abb64-whitespace-nowrap abb64-py-12 abb64-pr-16   abb64-border-0   "><button tabindex="-1" aria-label="Clear" aria-hidden="true" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-flex abb64-pointer-events-none abb64-p-0   abb64-border-0   " style="opacity: 0;"><span class="abb64-box ads-input-action ads-input-icon-container  abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-flex      "><span role="img" aria-label="Clear" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/dd3ccc12.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></span></button></div></label></div></div></div></div></div></div></div></div></div></div></div><div role="separator" aria-orientation="horizontal" class="abb64-box abb64-border-generic-base-subtle abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-0 abb64-border-solid   abb64-border-t-1 abb64-border-r-0 abb64-border-b-0 abb64-border-l-0    "></div></div><div class="abb64-flex abb64-flex-col" data-element="accordion-container"><div data-element="accordion-radio-container"><label data-component="payment-category-selection-3" data-element-name="payment-category" data-element-id="payment-category-6642e110-a803-4a76-87a8-e144aa9d9e8f" class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-self-center abb64-cursor-pointer abb64-flex abb64-p-16 abb64-pb-16      " data-mimir-element-data="mspa"><div data-active-pressed="true" class="abb64-box Inputstyled__InputContainerStyled-sc-1yd74ix-0 abb64-fill-inherit abb64-text-inherit abb64-self-center abb64-cursor-pointer abb64-relative abb64-mr-8  abb64-rounded-max    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  " style="width: 20px; min-width: 20px; height: 20px; min-height: 20px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full      "><input type="radio" class="Inputstyled__InputStyled-sc-1yd74ix-1 hGYtLZ"><div class="abb64-box RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0 iHyFky abb64-border-generic-state-inactive abb64-fill-inherit abb64-text-inherit abb64-border-solid  abb64-rounded-max abb64-border-2   "></div><div class="abb64-box Inputstyled__OverlayStyled-sc-1yd74ix-2 kPRtQy abb64-bg-product-primary abb64-fill-inherit abb64-text-inherit  abb64-rounded-base    "></div></div></div><div style="margin-top: calc(1.5px); display: flex; flex-direction: row; flex: 1 1 0%;"><div class="abb64-w-full abb64-justify-between abb64-items-center abb64-flex abb64-flex-row"><div class="abb64-gap-4 abb64-flex abb64-flex-col" style="width: 300px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN epXCjt">Digital payment</p></div><div class="abb64-justify-center abb64-flex abb64-flex-col" data-component="DigitalPayment-available-payment-methods"><div class="abb64-gap-8 abb64-flex abb64-flex-row"><span role="img" aria-label="bKash" class="abb64-inline-flex"><img alt="" src="/images/payments/bkash.png" role="presentation" class="abb64-w-auto" style="aspect-ratio: 4 / 3; height: 32px; object-fit: contain;"></span><span role="img" aria-label="Nagad" class="abb64-inline-flex"><img alt="" src="/images/payments/nagad.png" role="presentation" class="abb64-w-auto" style="aspect-ratio: 4 / 3; height: 32px; object-fit: contain;"></span></div></div></div></div></label></div>
<div id="digitalPaymentCategoryContent" style="display: none; margin: 8px 16px 16px; padding: 16px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px;">
  <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
    <span style="font-size: 13px; font-weight: 700; color: #1e293b;">Choose Mobile Wallet / Internet Banking:</span>
    <span style="font-size: 11px; font-weight: 700; color: #16a34a; background: #dcfce7; padding: 2px 8px; border-radius: 9999px;">Instant BDT Verification</span>
  </div>
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; margin-bottom: 14px;">
    <!-- bKash -->
    <div id="mfsWalletBkash" class="mfs-wallet-btn" style="cursor: pointer; border: 2px solid #e11d48; background: #ffffff; border-radius: 10px; padding: 12px 10px; display: flex; flex-direction: column; align-items: center; gap: 6px; position: relative; box-shadow: 0 2px 6px rgba(225,29,72,0.12); transition: all 0.2s;">
      <span class="mfs-active-tag" style="position: absolute; top: 6px; right: 6px; background: #e11d48; color: #fff; font-size: 9px; font-weight: 700; border-radius: 9999px; padding: 1px 6px;">Active</span>
      <img src="/images/payments/bkash.png" alt="bKash" style="height: 28px; object-fit: contain;">
      <span style="font-size: 12px; font-weight: 700; color: #1e293b;">bKash</span>
      <span style="font-size: 10px; color: #64748b;">Fast Checkout</span>
    </div>
    <!-- Nagad -->
    <div id="mfsWalletNagad" class="mfs-wallet-btn" style="cursor: pointer; border: 1.5px solid #e2e8f0; background: #ffffff; border-radius: 10px; padding: 12px 10px; display: flex; flex-direction: column; align-items: center; gap: 6px; position: relative; transition: all 0.2s;">
      <span class="mfs-active-tag" style="position: absolute; top: 6px; right: 6px; background: #f59e0b; color: #fff; font-size: 9px; font-weight: 700; border-radius: 9999px; padding: 1px 6px; display: none;">Active</span>
      <img src="/images/payments/nagad.png" alt="Nagad" style="height: 28px; object-fit: contain;">
      <span style="font-size: 12px; font-weight: 700; color: #1e293b;">Nagad</span>
      <span style="font-size: 10px; color: #64748b;">Fast Checkout</span>
    </div>
    <!-- Rocket / SSLCommerz MFS -->
    <div id="mfsWalletRocket" class="mfs-wallet-btn" style="cursor: pointer; border: 1.5px solid #e2e8f0; background: #ffffff; border-radius: 10px; padding: 12px 10px; display: flex; flex-direction: column; align-items: center; gap: 6px; position: relative; transition: all 0.2s;">
      <span class="mfs-active-tag" style="position: absolute; top: 6px; right: 6px; background: #7c3aed; color: #fff; font-size: 9px; font-weight: 700; border-radius: 9999px; padding: 1px 6px; display: none;">Active</span>
      <div style="height: 28px; display: flex; align-items: center; justify-content: center; font-size: 20px;">🚀</div>
      <span style="font-size: 12px; font-weight: 700; color: #1e293b;">Rocket / Net Banking</span>
      <span style="font-size: 10px; color: #64748b;">DBBL &amp; Others</span>
    </div>
  </div>
  <div style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px;">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
    <span style="font-size: 11.5px; color: #1e40af; line-height: 1.4;">Direct Official Merchant Gateway with 0% extra convenience fee. Payment is processed securely via Bangladesh Bank approved financial network.</span>
  </div>
</div><div role="separator" aria-orientation="horizontal" class="abb64-box abb64-border-generic-base-subtle abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-0 abb64-border-solid   abb64-border-t-1 abb64-border-r-0 abb64-border-b-0 abb64-border-l-0    "></div></div>@if($hotelDeposit !== null)<div class="abb64-flex abb64-flex-col" data-element="accordion-container"><div data-element="accordion-radio-container"><label data-component="payment-category-selection-4" data-element-name="payment-category" data-element-id="payment-category-hotel" class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-self-center abb64-cursor-pointer abb64-flex abb64-p-16 abb64-pb-16      " data-mimir-element-data="mspa"><div data-active-pressed="true" class="abb64-box Inputstyled__InputContainerStyled-sc-1yd74ix-0 abb64-fill-inherit abb64-text-inherit abb64-self-center abb64-cursor-pointer abb64-relative abb64-mr-8  abb64-rounded-max    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  " style="width: 20px; min-width: 20px; height: 20px; min-height: 20px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full      "><input type="radio" class="Inputstyled__InputStyled-sc-1yd74ix-1 hGYtLZ"><div class="abb64-box RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0 iHyFky abb64-border-generic-state-inactive abb64-fill-inherit abb64-text-inherit abb64-border-solid  abb64-rounded-max abb64-border-2   "></div><div class="abb64-box Inputstyled__OverlayStyled-sc-1yd74ix-2 kPRtQy abb64-bg-product-primary abb64-fill-inherit abb64-text-inherit  abb64-rounded-base    "></div></div></div><div style="margin-top: calc(1.5px); display: flex; flex-direction: row; flex: 1 1 0%;"><div class="abb64-w-full abb64-justify-between abb64-items-center abb64-flex abb64-flex-row"><div class="abb64-gap-4 abb64-flex abb64-flex-col" style="width: 300px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN epXCjt">Pay at the hotel</p></div></div></div></label></div>
<div id="hotelPaymentCategoryContent" style="display: none; margin: 8px 16px 16px; padding: 16px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 12px;">
  @if($hotelDeposit > 0)
  <div style="display: flex; justify-content: space-between; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px;"><span>Deposit now (card, bKash, Nagad)</span><span>৳ {{ number_format($hotelDeposit) }}</span></div>
  <div style="display: flex; justify-content: space-between; font-size: 13px; color: #1e293b; margin-bottom: 10px;"><span>Pay at the hotel</span><span>৳ {{ number_format($quote['total'] - $hotelDeposit) }}</span></div>
  <span style="font-size: 11.5px; color: #1e40af; line-height: 1.4;">{{ $quote['is_refundable'] ? 'The deposit is refunded if you cancel before the check-in date. It is not refunded if you do not arrive.' : 'This rate is non-refundable: the deposit is not returned if you cancel or do not arrive.' }}</span>
  @else
  <span style="font-size: 13px; color: #1e293b;">No payment now. Pay ৳ {{ number_format($quote['total']) }} at the hotel.</span>
  @endif
</div><div role="separator" aria-orientation="horizontal" class="abb64-box abb64-border-generic-base-subtle abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-0 abb64-border-solid   abb64-border-t-1 abb64-border-r-0 abb64-border-b-0 abb64-border-l-0    "></div></div>@endif</div></form></div><div class="abb64-mb-16 abb64-mx-16" data-component="InfoSection"><div data-component="NewsletterSubscriptionMessage" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-py-8      "><label data-element-name="news-letter-subscription" data-element-value="true" class="abb64-box abb64-fill-product-primary abb64-text-product-primary abb64-cursor-pointer abb64-flex      "><div data-active-pressed="true" class="abb64-box Inputstyled__InputContainerStyled-sc-1yd74ix-0 abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-relative abb64-mr-8  abb64-rounded-2    abb64-interactive-style abb64-interactive-generic abb64-focus-ring-interactive-within abb64-focus-ring-interactive-border  " style="width: 20px; min-width: 20px; height: 20px; min-height: 20px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-full      "><input type="checkbox" class="Inputstyled__InputStyled-sc-1yd74ix-1 hGYtLZ" checked=""><div class="abb64-box Checkboxstyled__CheckboxStyled-sc-1melmzp-0 bcPPFU abb64-bg-generic-state-active abb64-border-generic-state-inactive abb64-fill-inherit abb64-text-inherit abb64-border-solid  abb64-rounded-2 abb64-border-0   "><svg class="ads-non-interactive" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="#ffffff"><path class="ads-non-interactive" d="m21.453 4.487 1.094 1.026a.5.5 0 0 1 .023.707L10.412 19.188a1.25 1.25 0 0 1-1.692.122l-.104-.093-7.146-7.146a.5.5 0 0 1 0-.707l1.06-1.061a.5.5 0 0 1 .707 0l6.234 6.234L20.746 4.51a.5.5 0 0 1 .707-.023Z"></path></svg></div><div class="abb64-box Inputstyled__OverlayStyled-sc-1yd74ix-2 kPRtQy abb64-bg-product-primary abb64-fill-inherit abb64-text-inherit  abb64-rounded-base    "></div></div></div><div style="margin-top: calc(1.5px); display: flex; flex-direction: row;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN iPwDjZ">I agree to receive updates and promotions about Prime Booking and its affiliates or business partners via various channels, including WhatsApp. Opt out anytime. Read more in the Privacy Policy.</p></div></label></div><div class="AgreementText__container--2s-qx AgreementText__paymentDetailsAgreement--1hmVB">By proceeding with this booking, I agree to Prime Booking’s <a href="{{ route("terms") }}" target="_blank" data-element-name="term-of-use-link" class="TextLink__TextLinkStyled-sc-upxc4y-1 jwdswZ abb64-interactive-style abb64-interactive-generic abb64-inverted-focus-ring-interactive-focusonly abb64-interactive-bg "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN etFMwF TextLink__TextStyled-sc-upxc4y-0 hXIeCX" label="Terms of Use">Terms of Use</span></a> and <a href="{{ route("privacy") }}" target="_blank" data-element-name="privacy-policy-link" class="TextLink__TextLinkStyled-sc-upxc4y-1 jwdswZ abb64-interactive-style abb64-interactive-generic abb64-inverted-focus-ring-interactive-focusonly abb64-interactive-bg "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN etFMwF TextLink__TextStyled-sc-upxc4y-0 hXIeCX" label="Privacy Policy">Privacy Policy</span></a>.</div></div></div><div data-testid="submit-section" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-px-0 abb64-py-0      "><div data-element-name="bf-email-confirmation-content" data-element-id="bf-email-confirmation-content-cdf29693-5bb8-413e-b47a-17d697117345" data-mimir-element-data="pb-com-spa-mobile::booking"><span class="Icon__icon--18jge EmailConfirmationMessage__mailIcon--1mzol" style="width: 28px; height: 28px;"><svg role="img" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="28" height="18" viewBox="0 0 28 18"><g fill="none" fill-rule="evenodd"><path fill="#C6C6C6" d="M10.059 7.367a.339.339 0 0 1-.196-.068.778.778 0 0 0-.234-.108L0 1.508v-.196C0 .974.11.734.332.59.553.447.84.375 1.192.375h17.617c.351 0 .638.088.859.264.221.175.332.42.332.732l-9.57 5.82c-.091.066-.16.111-.205.137a.33.33 0 0 1-.166.04zm1.25 1.25l8.75-5.312v9.883c0 .338-.12.579-.362.722-.24.143-.517.215-.83.215H1.191c-.351 0-.638-.078-.859-.234C.111 13.734 0 13.5 0 13.187V3.5l8.75 5.117c.286.156.53.28.732.371a1.4 1.4 0 0 0 .577.137c.195 0 .39-.046.586-.137.195-.09.416-.215.664-.37z"></path><circle cx="23" cy="12.5" r="6" fill="#F5F5F5"></circle><path fill="#488BF8" d="M23 7.625c.69 0 1.338.132 1.943.396a5.1 5.1 0 0 1 1.587 1.074 5.1 5.1 0 0 1 1.074 1.587c.264.605.396 1.253.396 1.943 0 .69-.132 1.338-.396 1.943a5.1 5.1 0 0 1-1.074 1.587 5.1 5.1 0 0 1-1.587 1.074 4.814 4.814 0 0 1-1.943.396c-.69 0-1.338-.132-1.943-.396a5.1 5.1 0 0 1-1.587-1.074 5.1 5.1 0 0 1-1.074-1.587A4.814 4.814 0 0 1 18 12.625c0-.69.132-1.338.396-1.943a5.1 5.1 0 0 1 1.074-1.587 5.1 5.1 0 0 1 1.587-1.074A4.814 4.814 0 0 1 23 7.625zm2.686 3.467a.488.488 0 0 0 .097-.322c0-.137-.032-.238-.097-.303a.584.584 0 0 0-.323-.059c-.136.007-.237.049-.302.127l-3.213 3.027-1.133-.37c-.235-.079-.381-.105-.44-.079a.642.642 0 0 0-.185.137c-.078.065-.117.135-.117.21 0 .075.029.151.088.23l1.875 1.845 3.75-4.443z"></path></g></svg></span>We'll send confirmation of your booking to <strong>{{ $user?->email ?? 'your email address' }}</strong></div></div><section class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-px-16 abb64-py-12 abb64-empty:hidden  abb64-rounded-16 abb64-border-1   "><div style="display: initial;"><div class="Grid__GridStyled-sc-30ivvs-0 kiEAFL"><div class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><button data-testid="shimmer-cta" data-action="book" type="button" class="abb64-box abb64-bg-product-primary abb64-fill-generic-base-inverted abb64-text-generic-base-inverted abb64-items-center abb64-cursor-pointer abb64-flex abb64-flex-col abb64-justify-center abb64-px-16 abb64-py-8  abb64-rounded-base abb64-border-0   abb64-interactive-style abb64-interactive-primary abb64-focus-ring-interactive-border abb64-interactive-bg  " data-active-pressed="true" style="height: 36px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-row      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline abb64-mr-8"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 20px; height: 20px; mask: url(&quot;/assets/ds/icons/34e9c1ce.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN eOlZUF">BOOK NOW!</span></div></button></div><div class="GridItem__GridItemStyled-sc-3btv1u-0 iEIdzM"><div data-element-name="sticky-cta-footer" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-pb-12      "></div></div></div></div></section></div></div><div data-testid="right-content" class="GridItem__GridItemStyled-sc-3btv1u-0 sMhHM"><aside data-testid="column-grid-container" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-px-8 abb64-py-12 abb64-gap-y-8      "><section class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-p-0 abb64-px-0 abb64-py-0 abb64-empty:hidden  abb64-rounded-16 abb64-border-1   "><div data-element-name="bf-collapsed-property-info" data-element-id="bf-collapsed-property-info-0ff60707-a614-45bf-b253-05c038d0d390" class="abb64-box abb64-bg-generic-base-surface abb64-fill-generic-base-default abb64-text-generic-base-default abb64-flex abb64-flex-col  abb64-rounded-16    " data-mimir-element-data="mspa"><h2 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN eyidZH" style="flex-direction: column; display: flex;"><button data-active-pressed="true" id="828ac0976d4f4" aria-expanded="false" aria-controls="8855007746bbb" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-generic-base-default abb64-text-generic-base-default abb64-items-start abb64-cursor-pointer abb64-flex abb64-justify-between abb64-p-16  abb64-rounded-16 abb64-border-0   abb64-interactive-style abb64-interactive-primary abb64-inverted-focus-ring-interactive-border abb64-interactive-bg  "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-text-start abb64-gap-y-8      "><h2 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN kWMPCV">{{ $property->name }}</h2><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN havBPU">{{ $stayLabel }} • {{ $nights }} {{ \Illuminate\Support\Str::plural('night', $nights) }} • {{ $rooms }} x {{ $selectedRoom->name }}</span></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-ml-16      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 14px; height: 14px; mask: url(&quot;/assets/ds/icons/5f57e4d4.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></div></button></h2></div></section><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-px-0 abb64-py-4      "><div class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-surface abb64-fill-generic-base-default abb64-shadow-bottom-s abb64-text-generic-base-default  abb64-rounded-16    "><div role="alert" aria-live="assertive" data-component="reminder-available-rooms" @if(!$pbLowStock) style="visibility: hidden;"@endif class="abb64-box abb64-bg-feedback-negative-subtle abb64-fill-feedback-on-negative-subtle abb64-text-feedback-on-negative-subtle abb64-items-stretch abb64-flex abb64-overflow-hidden abb64-p-16  abb64-rounded-16    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-grow abb64-flex-wrap      abb64-m:flex-nowrap    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-grow      " style="flex-basis: 0px;"><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-gap-12      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="" style="width: 20px; height: 20px; mask: url(&quot;/assets/ds/icons/70939048.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL"><span>{{ $pbLowStockText }}</span></p></div></div></p></div></div></div></div></div><section datacomponent="CampaignListContainer" data-element-name="promo-selection-section" data-element-id="promo-selection-section-d4fe0184-019e-4d91-9843-192d98b3d361" data-component="CampaignListContainer" class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-px-16 abb64-py-12 abb64-empty:hidden  abb64-rounded-16 abb64-border-1   " data-mimir-element-data="mspa"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex      "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 32px; height: 32px; mask: url(&quot;/assets/ds/icons/320ea971.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span><h3 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 hNkeFc lmTaGR" data-testid="pmc-campaign-container-header">Coupons applied to your price</h3></div><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col      "><div class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-h-0 abb64-m-0 abb64-mt-8 abb64-p-0 abb64-px-0  abb64-rounded-tl-16 abb64-rounded-tr-16 abb64-rounded-br-0 abb64-rounded-bl-0  abb64-border-0   "></div><div class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-m-0 abb64-px-0 abb64-py-0 abb64-pb-4 abb64-gap-4   abb64-border-0   "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col      "><button data-testid="pmc-coupon-card" data-is-selected="true" data-component="selected-campaign-card" data-element-name="promo-selection-campaign-item" data-element-id="promo-selection-campaign-item-faf83ea2-1422-4394-bfdc-417248383b49" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-items-stretch abb64-cursor-pointer abb64-flex abb64-px-0   abb64-border-0   " data-mimir-element-data="mspa" style="z-index: auto;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-flex      "><div class="abb64-box abb64-bg-generic-base-surface abb64-border-feedback-positive-strong abb64-fill-inherit abb64-shadow-bottom-s abb64-text-inherit abb64-border-solid abb64-grow abb64-text-start  abb64-rounded-tl-16 abb64-rounded-tr-0 abb64-rounded-br-0 abb64-rounded-bl-16  abb64-border-t-1 abb64-border-r-0 abb64-border-b-1 abb64-border-l-1    "><div class="abb64-p-12 abb64-flex abb64-flex-row"><img loading="eager" alt="Prime Booking Discount" src="{{ asset('images/logo-icon.png') }}" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1 iLkjUO" style="width: 36px; height: 36px; object-fit: contain; border-radius: 8px; background: #ffffff; padding: 2px; border: 1.5px solid #22c55e;"><div class="abb64-ml-8 abb64-gap-4 abb64-flex abb64-flex-col"><h3 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dEOXXK">৳ {{ number_format($couponDiscount) }} off</h3><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN ftsLmY">Instant discount</span></div></div></div><div class="abb64-box abb64-bg-generic-base-surface abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-relative      " style="z-index: 1;"><div class="abb64-box abb64-bg-generic-base-surface abb64-fill-inherit abb64-text-inherit abb64-absolute  abb64-rounded-tl-0 abb64-rounded-tr-0 abb64-rounded-br-max abb64-rounded-bl-max     " style="top: -1px; left: 1px; width: 16px; height: 8px;"></div><div class="abb64-box sc-eeDRCY ciAffU abb64-bg-generic-base-transparent abb64-border-feedback-positive-strong abb64-fill-inherit abb64-text-inherit abb64-border-solid  abb64-rounded-tl-0 abb64-rounded-tr-0 abb64-rounded-br-max abb64-rounded-bl-max  abb64-border-t-0 abb64-border-r-1 abb64-border-b-1 abb64-border-l-1    " style="width: 18px; height: 10px;"></div><div class="abb64-box abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-h-auto abb64-border-dashed abb64-grow abb64-my-0 abb64--ml-8   abb64-border-t-0 abb64-border-r-1 abb64-border-b-0 abb64-border-l-0    " style="width: 18px;"></div><div class="abb64-box sc-koXPp gpdsGi abb64-bg-generic-base-transparent abb64-border-feedback-positive-strong abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-mt-auto  abb64-rounded-tl-max abb64-rounded-tr-max abb64-rounded-br-0 abb64-rounded-bl-0  abb64-border-t-1 abb64-border-r-1 abb64-border-b-0 abb64-border-l-1    " style="width: 18px; height: 10px;"></div></div><div class="abb64-box abb64-bg-generic-base-surface abb64-border-feedback-positive-strong abb64-fill-inherit abb64-shadow-bottom-s abb64-text-inherit abb64-border-solid  abb64-rounded-tl-0 abb64-rounded-tr-16 abb64-rounded-br-16 abb64-rounded-bl-0  abb64-border-t-1 abb64-border-r-1 abb64-border-b-1 abb64-border-l-0    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-h-full abb64-items-center abb64-flex abb64-justify-center abb64-pr-24 abb64-pl-16      "><div class="abb64-box abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-border-none abb64-flex abb64-justify-center  abb64-rounded-max abb64-border-1   " style="width: 36px; height: 36px;"><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 32px; height: 32px; mask: url(&quot;/assets/ds/icons/9007949f.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></div></div></div></div></button></div></div><div class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-m-0 abb64-p-0 abb64-px-8  abb64-rounded-tl-0 abb64-rounded-tr-0 abb64-rounded-br-16 abb64-rounded-bl-16  abb64-border-0   " style="height: 8px;"></div></div></section><div data-element-name="bf-price-section" data-element-id="bf-price-section-37bb7a0d-075f-4ef9-8953-5614364fc5f8" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-grid abb64-gap-y-8      " data-mimir-element-data="mspa"><div data-testid="we-price-match-v2-container" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-px-0 abb64-py-0      "><div class="abb64-box Cardstyled__CardStyled-sc-xcq8n9-0 abb64-bg-generic-base-surface abb64-fill-generic-base-default abb64-shadow-bottom-s abb64-text-generic-base-default  abb64-rounded-16    "><div role="alert" aria-live="polite" data-component="WePriceMatchV2" class="abb64-box abb64-bg-feedback-positive-subtle abb64-fill-feedback-on-positive-subtle abb64-text-feedback-on-positive-subtle abb64-items-stretch abb64-flex abb64-overflow-hidden abb64-p-16  abb64-rounded-16    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-grow abb64-flex-wrap      abb64-m:flex-nowrap    "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-grow      " style="flex-basis: 0px;"><h4 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 dgSnCi epXCjt"><div data-test-id="we-price-match-v2" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex      "><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN beKZZw">{{ price_guarantee() ? 'We price match.' : 'Clear pricing.' }}</span> {{ price_guarantee() ? 'Find it for less, and we\'ll match it!' : 'Taxes and fees are shown before you pay.' }}</span><div class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-block abb64-relative      " style="top: 2px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-1      "><button data-element-name="pb-price-guarantee-info-icon" aria-label="More information about pricing" tabindex="0" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-inline-block abb64-pr-0 abb64-pl-4   abb64-border-0   "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-feedback-positive" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/fc3a270a.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></button></div></div></div></div></h4><p class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dOLNKL"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN beKZZw" data-element-name="fpc-you-saved-amount" data-fpc-value="৳ {{ number_format($couponDiscount) }}">You saved ৳ {{ number_format($couponDiscount) }} on this booking!</span></p></div></div></div></div></div><section refobj="[object Object]" datacomponent="PriceSection" data-component="PriceSection" class="abb64-box abb64-bg-generic-base-surface abb64-border-generic-base-default abb64-fill-inherit abb64-text-inherit abb64-border-solid abb64-flex abb64-flex-col abb64-p-0 abb64-px-0 abb64-py-0 abb64-empty:hidden  abb64-rounded-16 abb64-border-1   "><div class="PriceSection__priceBreakdown--207xf PriceSection__desktop--1gBXN PriceSection__rounded--3KaLS"><div class="OffersRibbon-module__container--3Vfxm"><div data-section="ribbon-discount" class="abb64-box abb64-bg-product-price abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-self-start abb64-inline-flex abb64-flex-row abb64-justify-center abb64-text-start abb64-mr-0 abb64-p-0 abb64-px-8 abb64-py-4  abb64-rounded-2    " style="height: 22px;"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN dNwEtM">{{ $pbOffPercent > 0 ? $pbOffPercent . '% OFF TODAY' : 'Best available rate' }}</span></div></div><div data-element-name="bf-price-break-down-section" data-element-id="bf-price-break-down-section-20af8332-71b5-4581-ba55-a6a1334b9151" class="abb64-box abb64-fill-inherit abb64-text-inherit      " data-mimir-element-data="mspa"><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-component="pricing-break-down-item-container"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q"><span data-section="cross-out-price">Original price&nbsp;({{ $roomsNightsLabel }})</span></span><span data-component="break-down-10-amount" class="BreakdownItem__spaceAround--1e95Q BreakdownItem__crossedOut--2SlfC BreakdownItem__price--3soft" data-element-name="fpc-cor-price" data-fpc-value="৳ {{ number_format($rawSubtotal) }}">৳ {{ number_format($rawSubtotal) }}</span></div><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-component="pricing-break-down-item-container"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q"><span data-section="our-price">Our price&nbsp;</span></span><span data-component="break-down-26-amount" class="BreakdownItem__spaceAround--1e95Q BreakdownItem__crossedOut--2SlfC BreakdownItem__price--3soft" data-element-name="fpc-our-price" data-fpc-value="৳ {{ number_format($finalTotal) }}">৳ {{ number_format($finalTotal) }}</span></div><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-component="pricing-break-down-item-container"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q BreakdownItem__greenAccessible--_cCLb"><div class="abb64-items-center abb64-gap-4 abb64-flex abb64-flex-row" data-section="instant-discount"><span>Instant discount</span></div></span><span data-component="break-down-14-amount" class="BreakdownItem__spaceAround--1e95Q BreakdownItem__greenAccessible--_cCLb BreakdownItem__price--3soft" data-element-name="fpc-downlift-amount" data-fpc-value="-৳ {{ number_format($couponDiscount) }}">-৳ {{ number_format($couponDiscount) }}</span></div><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-component="pricing-break-down-item-container"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q"><span data-section="original-price">Room price&nbsp;({{ $roomsNightsLabel }})</span></span><span data-component="break-down-13-amount" class="BreakdownItem__spaceAround--1e95Q BreakdownItem__price--3soft" data-element-name="fpc-room-price" data-fpc-value="৳ {{ number_format($rawSubtotal) }}">৳ {{ number_format($rawSubtotal) }}</span></div><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-component="pricing-break-down-item-container"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q"><span data-component="break-down-taxes-and-fees-title">Taxes and fees</span></span><span data-component="break-down-1-amount" class="BreakdownItem__spaceAround--1e95Q BreakdownItem__price--3soft" data-element-name="fpc-tax-and-fee-amount" data-fpc-value="৳ {{ number_format($taxAmount) }}">৳ {{ number_format($taxAmount) }}</span></div><div class="BreakdownItem__breakdownItemContainer--vpO8w BreakdownItem__multiline--3MwIB" data-element-name="booking-fee-message"><span class="BreakdownItem__breakdownItem--_ld53 BreakdownItem__spaceAround--1e95Q BreakdownItem__greenAccessible--_cCLb">Booking fees</span><span class="BreakdownItem__spaceAround--1e95Q BreakdownItem__greenAccessible--_cCLb BreakdownItem__bookingFee--2Z63N">FREE</span></div></div></div><div class="PriceSection__totalPriceContainer--3qbEl"><div class="TotalPrice__totalPrice--2C8XT" data-label-id="62780"><div class="abb64-box abb64-fill-inherit abb64-text-inherit      "><h3 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN lmTaGR" data-testid="price-label">Price<span class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-inline-block      "><div class="abb64-box abb64-fill-generic-base-default abb64-text-generic-base-default abb64-inline-block abb64-relative      " style="top: 2px;"><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex      "><div class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-items-center abb64-flex abb64-flex-1      "><button data-element-name="hotel-tax-and-service-fees" aria-label="More information for final price" tabindex="0" type="button" class="abb64-box abb64-bg-generic-base-transparent abb64-fill-inherit abb64-text-inherit abb64-cursor-pointer abb64-inline-block abb64-pr-0 abb64-pl-4   abb64-border-0   "><span role="img" aria-hidden="true" class="abb64-inline-flex abb64-align-baseline"><svg viewBox="0 0 1 1" role="presentation" class="abb64-fill-generic-base-subtle" style="width: 16px; height: 16px; mask: url(&quot;/assets/ds/icons/fc3a270a.svg&quot;) left top / contain no-repeat;"><rect width="100%" height="100%"></rect></svg></span></button></div></div></div></span></h3></div><div data-section="total-price" class="TotalPrice__totalPriceMoneyDisplay--3_n_U"><div class="TotalPrice__boldText--2LSwz" data-section="final-price" data-value="143.16" data-currency-code="usd" data-element-name="fpc-total-price" data-fpc-value="৳ {{ number_format($finalTotal) }}">৳ {{ number_format($finalTotal) }}</div></div></div><div data-testid="new-cashback-section" class="abb64-box abb64-bg-generic-base-background abb64-fill-inherit abb64-text-inherit abb64-border-none abb64-flex abb64-flex-col abb64--mx-8 abb64-mt-8 abb64-p-8 abb64-empty:hidden  abb64-rounded-8    "></div><div role="separator" aria-orientation="horizontal" data-testid="fine-print-divider" class="abb64-box abb64-border-generic-base-subtle abb64-fill-inherit abb64-text-inherit abb64-w-full abb64-h-0 abb64-border-dashed abb64-mt-8   abb64-border-t-1 abb64-border-r-0 abb64-border-b-0 abb64-border-l-0    "></div><div data-testid="processed-charge-summary-container" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-flex abb64-flex-col abb64-mt-8 abb64-gap-8      "><div data-element-name="bf-price-section-extra-charge-included" data-element-id="bf-price-section-extra-charge-included-d49c5434-7552-46b9-bd3e-fd6588bd5a9a" class="abb64-box abb64-fill-inherit abb64-text-inherit abb64-contents      " data-mimir-element-data="mspa"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN qnGBK" data-section="included-charge"><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN beKZZw">Included in price: </span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN eyidZH" data-element-name="bf-price-section-extra-charge-included-breakdown" data-element-id="bf-price-section-extra-charge-included-breakdown-f85bc269-d91b-4729-b5cf-752231810c30" data-mimir-element-data="mspa">Tax {{ $pbTaxRate }}%</span><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN eyidZH" data-element-name="bf-price-section-extra-charge-included-breakdown" data-element-id="bf-price-section-extra-charge-included-breakdown-072b4f5e-6b77-4efa-9432-b9c5fed7dcf5" data-mimir-element-data="mspa"></span></span></div></div><div class="PriceSection__dottedTopContainer--XY4pB"></div></div></section></div></aside></div></div></div><div class="abb64-my-24"><div class="Gridstyled__GridStyled-sc-dfh2k0-0 iUnsZj" style="text-align: center;"><div class="Itemstyled__Item-sc-12uga7p-0 jQmdxS"><img loading="lazy" alt="" srcset="/assets/ds/images/new-bf/15-mil-reviews-light.png 1x, /assets/ds/images/new-bf/15-mil-reviews-light@2x.png 2x" src="/assets/ds/images/new-bf/15-mil-reviews-light.png" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1  dYvuZr" sizes="40px"><h4 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 eWlwxZ QgTbk">{{ \App\Models\SiteSetting::get('checkout_trust_1_title', 'VERIFIED GUEST REVIEWS') }}</h4><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN jdUSpz">Find the perfect place to stay. Read honest reviews from the Prime Booking travel community.</span></div><div class="sc-kbhJrz cGsvsJ HiddenCssstyled__HiddenCssStyled-sc-xmf79t-0 gHyrvE"></div><div class="Dividerstyled__DividerStyled-sc-1fq3j2e-0 fMRzCO HiddenCssstyled__HiddenCssStyled-sc-xmf79t-0 hTKKWT"><div class="Dividerstyled__Sideline-sc-1fq3j2e-1 hGbwrJ"></div></div><div class="Itemstyled__Item-sc-12uga7p-0 jQmdxS"><img loading="lazy" alt="" srcset="/assets/ds/images/new-bf/price-guarantee.png 1x, /assets/ds/images/new-bf/price-guarantee@2x.png 2x" src="/assets/ds/images/new-bf/price-guarantee.png" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1  dYvuZr" sizes="40px"><h4 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 eWlwxZ QgTbk">{{ price_guarantee() ? 'BEST PRICE GUARANTEE' : 'CLEAR PRICING' }}</h4><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN jdUSpz">{{ price_guarantee() ? 'Nobody works harder to get you the best price. And if you find one lower, we\'ll refund you the difference.' : 'The total you see here includes every tax and fee. Nothing is added after you book.' }}</span></div><div class="sc-kbhJrz cGsvsJ HiddenCssstyled__HiddenCssStyled-sc-xmf79t-0 gHyrvE"></div><div class="Dividerstyled__DividerStyled-sc-1fq3j2e-0 fMRzCO HiddenCssstyled__HiddenCssStyled-sc-xmf79t-0 hTKKWT"><div class="Dividerstyled__Sideline-sc-1fq3j2e-1 hGbwrJ"></div></div><div class="Itemstyled__Item-sc-12uga7p-0 jQmdxS"><img loading="lazy" alt="" srcset="/assets/ds/images/new-bf/customer-support.png 1x, /assets/ds/images/new-bf/customer-support@2x.png 2x" src="/assets/ds/images/new-bf/customer-support.png" class="sc-eqUAAy Imagestyled__ImageStyled-sc-zu5jhi-1  dYvuZr" sizes="40px"><h4 class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 eWlwxZ QgTbk">{{ \App\Models\SiteSetting::get('checkout_trust_3_title', 'CUSTOMER SUPPORT') }}</h4><span class="sc-aXZVg Typographystyled__TypographyStyled-sc-1uoovui-0 ifcRDN jdUSpz">{{ \App\Models\SiteSetting::get('checkout_trust_3_text', 'Help in Bangla and English. We\'re here for your booking.') }}</span></div></div></div></div></div>
  </div>
  

  <div id="step3Section" class="step-section step-hidden" style="max-width: 860px; margin: 32px auto 60px; padding: 0 16px;">
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(0,0,0,0.06); padding: 36px 32px; text-align: center;">
      
      <!-- Big green checkmark circle -->
      <div style="width: 72px; height: 72px; background: #e6f7ef; color: #00875a; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 16px;">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#00875a" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
      </div>

      <h1 style="font-size: 26px; font-weight: 800; color: #2a2a2e; margin: 0 0 6px 0;">Booking Confirmed! You're all set. 🎉</h1>
      <p style="font-size: 14px; color: #5e6b82; margin: 0 0 20px 0;">
        We have sent your confirmation voucher to <strong id="vGuestEmail" style="color:#2a2a2e;">{{ $user?->email ?? '' }}</strong>
      </p>

      <!-- Booking ID Badge -->
      <div style="display: inline-flex; align-items: center; gap: 12px; background: #f1f5f9; border: 1.5px dashed #94a3b8; padding: 10px 24px; border-radius: 10px; margin-bottom: 24px;">
        <div>
          <span style="font-size: 11px; font-weight: 700; color: #5e6b82; text-transform: uppercase;">Booking Reference ID:</span>
          <div id="vBookingRef" style="font-size: 18px; font-weight: 800; color: #2067da; letter-spacing: 1px; font-family: monospace;">PRM-2026-RL4KNX</div>
        </div>
        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('vBookingRef').textContent); this.textContent='Copied!';" style="padding: 6px 12px; font-size: 12px; font-weight: 700; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; cursor: pointer; color: #334155;">Copy ID</button>
      </div>

      <!-- Reservation Details Box -->
      <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px 24px; text-align: left; margin-bottom: 24px;">
        <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eef2f6; font-size: 14px;">
          <span style="color: #64748b;">Lead Guest:</span>
          <span id="vGuestName" style="font-weight: 700; color: #1e293b;">{{ $user?->name ?? '' }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eef2f6; font-size: 14px;">
          <span style="color: #64748b;">Property:</span>
          <span style="font-weight: 700; color: #1e293b;">{{ $property->name }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eef2f6; font-size: 14px;">
          <span style="color: #64748b;">Room Type:</span>
          <span style="font-weight: 700; color: #1e293b;">{{ $rooms }} x {{ $selectedRoom->name }}</span>
        </div>
        <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eef2f6; font-size: 14px;">
          <span style="color: #64748b;">Check-in:</span>
          <span style="font-weight: 600; color: #1e293b;">{{ $checkInDate->format('D, M j, Y') }}@if($property->checkInText()) ({{ $property->checkInText() }})@endif</span>
        </div>
        <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eef2f6; font-size: 14px;">
          <span style="color: #64748b;">Check-out:</span>
          <span style="font-weight: 600; color: #1e293b;">{{ $checkOutDate->format('D, M j, Y') }}@if($property->checkOutText()) ({{ $property->checkOutText() }})@endif</span>
        </div>
        <div style="display: flex; justify-content: space-between; padding: 10px 0; font-size: 14px;">
          <span style="color: #64748b;">Total Amount:</span>
          <span style="font-weight: 800; color: #00875a; font-size: 16px;">৳ {{ number_format($finalTotal) }} (Paid in full)</span>
        </div>
      </div>

      <!-- Action Buttons: Directly linking to the user's official voucher PDF -->
      <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
        <a id="btnViewVoucherPdf" href="/booking/voucher/PRM-2026-RL4KNX" target="_blank" style="background: #2067da; color: #ffffff; padding: 12px 24px; border-radius: 8px; font-weight: 700; font-size: 14px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 2px 6px rgba(32, 103, 218, 0.25);">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
          View & Print Hotel Voucher PDF
        </a>
        <a href="/" style="background: #ffffff; color: #2067da; border: 1.5px solid #2067da; padding: 11px 22px; border-radius: 8px; font-weight: 600; font-size: 14px; text-decoration: none;">
          Book Another Stay
        </a>
      </div>

    </div>
  </div>
  </div></div></main><footer class="abb64-box abb64-fill-inherit abb64-text-inherit" style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 32px 16px;">
    <div style="max-width: 1132px; margin: 0 auto; text-align: center;">
      <div style="display: flex; justify-content: center; align-items: center; margin-bottom: 16px;">
        <a href="{{ url('/') }}"><img src="/images/logo.png" style="height: 38px; width: auto; object-fit: contain;" alt="Prime Booking"></a>
      </div>
      <p style="font-size: 12px; color: #64748b; margin-bottom: 8px;">All material herein &copy; 2006–{{ date('Y') }} Prime Booking Ltd. All Rights Reserved.</p>
      <p style="font-size: 12px; color: #94a3b8; margin-bottom: 20px;">Prime Booking is Bangladesh's premier online travel and hotel reservation platform.</p>
      <div style="display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 12px;">
        <span style="font-size: 11.5px; color: #64748b; font-weight: 600;">Secure &amp; Instant Payments:</span>
        <span style="background: #e2136e; color: #fff; font-weight: 800; font-size: 11px; padding: 4px 10px; border-radius: 6px;">bKash</span>
        <span style="background: linear-gradient(135deg, #f7941d 0%, #ed1c24 100%); color: #fff; font-weight: 800; font-size: 11px; padding: 4px 10px; border-radius: 6px;">Nagad</span>
        <span style="background: #ffffff; padding: 3px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-weight: 700; color: #1a1f36; font-size: 11px;">VISA</span>
        <span style="background: #ffffff; padding: 3px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-weight: 700; color: #eb001b; font-size: 11px;">Mastercard</span>
        <span style="background: #006eb4; color: #fff; font-weight: 800; font-size: 11px; padding: 4px 10px; border-radius: 6px;">SSLCommerz</span>
      </div>
    </div>
  </footer></div></div></div></div></div><div data-component="mob-sticky-footer" style="margin-top: 0px;"><div class="Sticky__containerFooter--2PW3c Sticky__containerHeader--6qfxR Sticky__fixed--LHBxc Sticky__stickyFooter--1V7pg" style="transform: translate3d(0px, 0px, 0px); bottom: 0px;"><div class="Sticky__menuTransition--1OCVB"></div></div></div><div class="SimpleMessage__messageWrapper--XFEPJ" data-component="SimpleMessage" style=""><div class="SimpleMessage__message--22fp6 SimpleMessage__hide--1WY3T SimpleMessage__base--1VHAF SimpleMessage__padding--4mIbd" message-type="none"></div></div></div></div>




<div id="pb-splash" class="hide display-none">
<img src="/images/logo.png" style="height: 36px; width: auto;" alt="Prime Booking">
<div class="loader">
    <span></span>
    <span></span>
    <span></span>
    <span></span>
    <span></span>
</div></div>

    <div id="baymax-stamp"><!-- Baymax Allo  --></div>


<script>
    window.performanceClientContext = {"isEnabled":true,"clientProfile":{"Device":1,"Os":1,"Client":1,"SubClient":0},"additionalTags":{"EXP-1":"NO-EXP=Z","browserFamily":"allowed"}};
</script> 
    
    
    




<script>
        var pb = pb || {};
        pb.isCronosSpa = true;
    </script>


    


<script type="text/javascript" id="messagingClientLite">
!function(t,e){if("object"==typeof exports&&"object"==typeof module)module.exports=e();else if("function"==typeof define&&define.amd)define([],e);else{var n=e();for(var r in n)("object"==typeof exports?exports:t)[r]=n[r]}}("undefined"!=typeof self?self:this,(function(){return function(t){var e={};function n(r){if(e[r])return e[r].exports;var i=e[r]={i:r,l:!1,exports:{}};return t[r].call(i.exports,i,i.exports,n),i.l=!0,i.exports}return n.m=t,n.c=e,n.d=function(t,e,r){n.o(t,e)||Object.defineProperty(t,e,{enumerable:!0,get:r})},n.r=function(t){"undefined"!=typeof Symbol&&Symbol.toStringTag&&Object.defineProperty(t,Symbol.toStringTag,{value:"Module"}),Object.defineProperty(t,"__esModule",{value:!0})},n.t=function(t,e){if(1&e&&(t=n(t)),8&e)return t;if(4&e&&"object"==typeof t&&t&&t.__esModule)return t;var r=Object.create(null);if(n.r(r),Object.defineProperty(r,"default",{enumerable:!0,value:t}),2&e&&"string"!=typeof t)for(var i in t)n.d(r,i,function(e){return t[e]}.bind(null,i));return r},n.n=function(t){var e=t&&t.__esModule?function(){return t.default}:function(){return t};return n.d(e,"a",e),e},n.o=function(t,e){return Object.prototype.hasOwnProperty.call(t,e)},n.p="",n(n.s=232)}({0:function(t,e,n){"use strict";n.d(e,"c",(function(){return i})),n.d(e,"a",(function(){return o})),n.d(e,"b",(function(){return u})),n.d(e,"d",(function(){return s})),n.d(e,"g",(function(){return a})),n.d(e,"e",(function(){return c})),n.d(e,"f",(function(){return f}));var r=function(t,e){return(r=Object.setPrototypeOf||{__proto__:[]}instanceof Array&&function(t,e){t.__proto__=e}||function(t,e){for(var n in e)Object.prototype.hasOwnProperty.call(e,n)&&(t[n]=e[n])})(t,e)};function i(t,e){if("function"!=typeof e&&null!==e)throw new TypeError("Class extends value "+String(e)+" is not a constructor or null");function n(){this.constructor=t}r(t,e),t.prototype=null===e?Object.create(e):(n.prototype=e.prototype,new n)}var o=function(){return(o=Object.assign||function(t){for(var e,n=1,r=arguments.length;n<r;n++)for(var i in e=arguments[n])Object.prototype.hasOwnProperty.call(e,i)&&(t[i]=e[i]);return t}).apply(this,arguments)};function u(t,e,n,r){return new(n||(n=Promise))((function(i,o){function u(t){try{a(r.next(t))}catch(t){o(t)}}function s(t){try{a(r.throw(t))}catch(t){o(t)}}function a(t){var e;t.done?i(t.value):(e=t.value,e instanceof n?e:new n((function(t){t(e)}))).then(u,s)}a((r=r.apply(t,e||[])).next())}))}function s(t,e){var n,r,i,o,u={label:0,sent:function(){if(1&i[0])throw i[1];return i[1]},trys:[],ops:[]};return o={next:s(0),throw:s(1),return:s(2)},"function"==typeof Symbol&&(o[Symbol.iterator]=function(){return this}),o;function s(s){return function(a){return function(s){if(n)throw new TypeError("Generator is already executing.");for(;o&&(o=0,s[0]&&(u=0)),u;)try{if(n=1,r&&(i=2&s[0]?r.return:s[0]?r.throw||((i=r.return)&&i.call(r),0):r.next)&&!(i=i.call(r,s[1])).done)return i;switch(r=0,i&&(s=[2&s[0],i.value]),s[0]){case 0:case 1:i=s;break;case 4:return u.label++,{value:s[1],done:!1};case 5:u.label++,r=s[1],s=[0];continue;case 7:s=u.ops.pop(),u.trys.pop();continue;default:if(!(i=u.trys,(i=i.length>0&&i[i.length-1])||6!==s[0]&&2!==s[0])){u=0;continue}if(3===s[0]&&(!i||s[1]>i[0]&&s[1]<i[3])){u.label=s[1];break}if(6===s[0]&&u.label<i[1]){u.label=i[1],i=s;break}if(i&&u.label<i[2]){u.label=i[2],u.ops.push(s);break}i[2]&&u.ops.pop(),u.trys.pop();continue}s=e.call(t,u)}catch(t){s=[6,t],r=0}finally{n=i=0}if(5&s[0])throw s[1];return{value:s[0]?s[1]:void 0,done:!0}}([s,a])}}}Object.create;function a(t){var e="function"==typeof Symbol&&Symbol.iterator,n=e&&t[e],r=0;if(n)return n.call(t);if(t&&"number"==typeof t.length)return{next:function(){return t&&r>=t.length&&(t=void 0),{value:t&&t[r++],done:!t}}};throw new TypeError(e?"Object is not iterable.":"Symbol.iterator is not defined.")}function c(t,e){var n="function"==typeof Symbol&&t[Symbol.iterator];if(!n)return t;var r,i,o=n.call(t),u=[];try{for(;(void 0===e||e-- >0)&&!(r=o.next()).done;)u.push(r.value)}catch(t){i={error:t}}finally{try{r&&!r.done&&(n=o.return)&&n.call(o)}finally{if(i)throw i.error}}return u}function f(t,e,n){if(n||2===arguments.length)for(var r,i=0,o=e.length;i<o;i++)!r&&i in e||(r||(r=Array.prototype.slice.call(e,0,i)),r[i]=e[i]);return t.concat(r||Array.prototype.slice.call(e))}Object.create},1:function(t,e,n){"use strict";(function(t){n.d(e,"a",(function(){return r}));var r=function(){function e(){}return e.current=function(){var e="undefined"!=typeof window?window:"undefined"!=typeof self?self:void 0!==t?t:null;if(!e)throw new Error("Unsupported environment.");return e},e}()}).call(this,n(30))},13:function(t,e,n){"use strict";n.d(e,"a",(function(){return i})),n.d(e,"b",(function(){return r}));var r,i={measurement:0,default:1,log:2};!function(t){t[t.measurement=0]="measurement",t[t.generic=1]="generic",t[t.log=2]="log"}(r||(r={}))},17:function(t,e,n){"use strict";function r(t,e,n){for(var r=n.length,i=0;i<r;i++){var o=n[i];if(o)for(var u in o)o.hasOwnProperty(u)&&t(u,o[u])}}n.d(e,"a",(function(){return r}))},18:function(t,e,n){"use strict";n.d(e,"b",(function(){return i})),n.d(e,"a",(function(){return u}));var r=n(13);function i(t){var e=r.a[t];return e=void 0===e?r.a.default:e}var o={trace:0,debug:1,info:2,warn:3,error:4,fatal:5};function u(t,e){if("measurement"===t){var n=e.name;return delete e.name,n}if("log"===t){var r=o[e.level];return r="number"==typeof r?r:2,delete e.level,r.toString()}return t}},232:function(t,e,n){"use strict";n.r(e),n.d(e,"MessagingClient",(function(){return a}));var r=n(1),i=n(73),o=n(28),u=function(){function t(){this.buffer={items:[]},this.contextData={}}return t.prototype.send=function(e){var n=this.buffer.items,r=t.MaxBufferSize-n.length;r>0&&(e instanceof Array?(r<e.length&&(e=e.slice(0,r)),this.buffer.items=e.concat(n)):this.buffer.items.push(e))},t.prototype.dispose=function(t){this.buffer.items.length=0,t&&t()},t.prototype.environment=function(t){},t.prototype.context=function(t){var e=this.contextData;e.sessionId=t.sessionId||e.sessionId,e.userId=t.userId||e.userId},t.MaxBufferSize=15e3,t}(),s=n(36),a=function(){function t(t){this._test=t}return t.create=function(e){return t.instantiate(e)},t.instantiate=function(e){return(new t).instantiate(e)},t.environment=function(e){return new t(e)},t.prototype.instantiate=function(t){var e,n,r=o.a.get();if(r.environment=r.environment||t,r.test=r.test||this._test,r.messagingClient)return r.messagingClient;var a=new u,c=new s.a(a,new i.a,null!==(n=null===(e=r.environment)||void 0===e?void 0:e.apiKey)&&void 0!==n?n:"");return r.buffer=a.buffer,r.context=a.contextData,r.messagingClient=c,c},t}();r.a.current().MessagingClient=a,a.instantiate()},28:function(t,e,n){"use strict";n.d(e,"a",(function(){return o}));var r=n(1),i="MessagingClient-LiteData",o=function(){function t(){}return t.get=function(){var t=r.a.current();return t[i]||(t[i]={})},t.clear=function(){delete r.a.current()[i]},t}()},30:function(t,e){var n;n=function(){return this}();try{n=n||new Function("return this")()}catch(t){"object"==typeof window&&(n=window)}t.exports=n},35:function(t,e,n){"use strict";n.d(e,"a",(function(){return r}));var r=function(){function t(){}return t.current=function(){return window&&window.__MCJS_EXTENSION_DATA__||{}},t}()},36:function(t,e,n){"use strict";n.d(e,"a",(function(){return y}));var r=n(0),i=function(t){function e(){var n=t.call(this,"Bridge not exist")||this;return Object.setPrototypeOf(n,e.prototype),n}return Object(r.c)(e,t),e}(Error),o=function(t){function e(n){var r=t.call(this,"Unsupported bridge version: ".concat(n))||this;return Object.setPrototypeOf(r,e.prototype),r}return Object(r.c)(e,t),e}(Error),u=function(t){function e(){var n=t.call(this,"Operation Timeout error")||this;return Object.setPrototypeOf(n,e.prototype),n}return Object(r.c)(e,t),e}(Error),s=function(t){function e(n){var r,i,o=this;return(o=t.call(this,(null===(r=n.error)||void 0===r?void 0:r.message)||"Unknown error")||this).code=(null===(i=n.error)||void 0===i?void 0:i.code)||"UNKNOWN",Object.setPrototypeOf(o,e.prototype),o}return Object(r.c)(e,t),e}(Error);function a(t,e){return Object(r.b)(this,void 0,void 0,(function(){var n,i,o;return Object(r.d)(this,(function(r){switch(r.label){case 0:if((n=e.signal).aborted)throw new Error("Operation canceled");i=new AbortController,n.addEventListener("abort",(function(){}),{once:!0,signal:i.signal}),r.label=1;case 1:return r.trys.push([1,,3,4]),[4,t()];case 2:if(o=r.sent(),n.aborted)throw new Error("Operation canceled");return[3,4];case 3:return i.abort(),[7];case 4:return[2,o]}}))}))}function c(t,e){return Object(r.b)(this,void 0,void 0,(function(){function n(){return Object(r.b)(this,void 0,void 0,(function(){return Object(r.d)(this,(function(e){switch(e.label){case 0:return e.trys.push([0,,2,3]),[4,a(t,{signal:o.signal})];case 1:return[2,e.sent()];case 2:return i.abort(),[7];case 3:return[2]}}))}))}var i,o,s,c=this;return Object(r.d)(this,(function(t){switch(t.label){case 0:return i=new AbortController,o=new AbortController,s=function(){return Object(r.b)(c,void 0,void 0,(function(){return Object(r.d)(this,(function(t){return[2,new Promise((function(t,n){var r=setTimeout((function(){i.signal.aborted?t(void 0):(o.abort(),n(new u)),clearTimeout(r)}),e.timeout)}))]}))}))},[4,Promise.race([s(),n()])];case 1:return[2,t.sent()]}}))}))}function f(t){return Object(r.b)(this,void 0,void 0,(function(){return Object(r.d)(this,(function(e){return[2,new Promise((function(e,n){setTimeout((function(){try{var r=t();e(r)}catch(t){n(t)}}),0)}))]}))}))}var l,d=function(){function t(t){this.bridge=t}return t.prototype.postMessage=function(t){return Object(r.b)(this,void 0,void 0,(function(){var e,n,i=this;return Object(r.d)(this,(function(o){switch(o.label){case 0:return[4,c((function(){return Object(r.b)(i,void 0,void 0,(function(){var e=this;return Object(r.d)(this,(function(n){return[2,f((function(){return e.bridge.postMessage(JSON.stringify(t))}))]}))}))}),{timeout:5e3})];case 1:if(e=o.sent(),"error"===(n=JSON.parse(e)).status)throw new s(n);return[2,n]}}))}))},t}(),b=function(){function t(t){this.bridge=t}return t.prototype.postMessage=function(t){return Object(r.b)(this,void 0,void 0,(function(){var e,n=this;return Object(r.d)(this,(function(i){switch(i.label){case 0:return[4,c((function(){return Object(r.b)(n,void 0,void 0,(function(){return Object(r.d)(this,(function(e){return[2,this.bridge.nativePromise("mcjsBridge","postMessage",t)]}))}))}),{timeout:5e3})];case 1:if("error"===(e=i.sent()).status)throw new s(e);return[2,e]}}))}))},t}(),v=function(){function t(t){this.bridge=t}return t.prototype.postMessage=function(t){return Object(r.b)(this,void 0,void 0,(function(){var e,n=this;return Object(r.d)(this,(function(r){switch(r.label){case 0:return[4,c((function(){return n.bridge.postMessage(t)}),{timeout:5e3})];case 1:if("error"===(e=r.sent()).status)throw new s(e);return[2,e]}}))}))},t}();function p(t){var e,n,i,u,a,p,h,m,g,y;return Object(r.b)(this,void 0,void 0,(function(){var w,O,j,_,x,S,M=this;return Object(r.d)(this,(function(E){switch(E.label){case 0:return l?[2,l]:(null===(e=null==t?void 0:t.Capacitor)||void 0===e?void 0:e.isNativePlatform())&&(null===(n=null==t?void 0:t.Capacitor)||void 0===n?void 0:n.isPluginAvailable("mcjsBridge"))?(w=t.Capacitor,[4,c((function(){return w.nativePromise("mcjsBridge","postMessage",{type:"get-bridge-version"})}),{timeout:5e3})]):[3,2];case 1:if("success"!==(S=E.sent()).status)throw new s(S);switch(null===(i=S.data)||void 0===i?void 0:i.version){case 1:return[2,l=new b(t.Capacitor)];default:throw new o(null===(u=S.data)||void 0===u?void 0:u.version)}return[3,7];case 2:return(null===(p=null===(a=null==t?void 0:t.webkit)||void 0===a?void 0:a.messageHandlers)||void 0===p?void 0:p.mcjsBridge)?(O=t.webkit.messageHandlers.mcjsBridge,[4,c((function(){return O.postMessage({type:"get-bridge-version"})}),{timeout:5e3})]):[3,4];case 3:if("success"!==(S=E.sent()).status)throw new s(S);switch(null===(h=S.data)||void 0===h?void 0:h.version){case 1:return[2,l=new v(t.webkit.messageHandlers.mcjsBridge)];default:throw new o(null===(m=S.data)||void 0===m?void 0:m.version)}return[3,7];case 4:return(null==t?void 0:t.mcjsBridge)?(j=t.mcjsBridge,_=function(){return j.postMessage(JSON.stringify({type:"get-bridge-version"}))},[4,c((function(){return Object(r.b)(M,void 0,void 0,(function(){return Object(r.d)(this,(function(t){return[2,f((function(){return _()}))]}))}))}),{timeout:5e3})]):[3,6];case 5:if(x=E.sent(),"success"!==(S=JSON.parse(x)).status)throw new s(S);switch(null===(g=S.data)||void 0===g?void 0:g.version){case 1:return[2,l=new d(t.mcjsBridge)];default:throw new o(null===(y=S.data)||void 0===y?void 0:y.version)}return[3,7];case 6:return[2,void 0];case 7:return[2]}}))}))}var h=n(35),m=n(44),g=n(18),y=function(){function t(t,e,n){this.sender=t,this._time=e,this._apiKey=n,window.addEventListener("message",this.onMessageReceivedFromMimir.bind(this))}return t.prototype.onMessageReceivedFromMimir=function(t){var e,n;if("analytics-extension"===(null===(e=null==t?void 0:t.data)||void 0===e?void 0:e.id))switch(null===(n=t.data)||void 0===n?void 0:n.name){case"enable-debug-mode":this.debug(!0);break;case"disable-debug-mode":this.debug(!1)}},t.prototype.create=function(t,e,n){var r=Number(null==n?void 0:n.timestamp);("number"!=typeof r||isNaN(r)||r<1e5)&&(r=this._time.now());var i={_meta:{timestamp:r,type:t}};return e&&Object(m.a)(i,e),i},t.prototype.send=function(t,e){var n,i;return Object(r.b)(this,void 0,void 0,(function(){var o;return Object(r.d)(this,(function(r){switch(r.label){case 0:if(!t||!t._meta)throw new Error("Message or message type is undefined");t=JSON.parse(JSON.stringify(t)),null!==(n=(i=t._meta).timestamp)&&void 0!==n||(i.timestamp=this._time.now()),t._meta.tabId=h.a.current().tabId,r.label=1;case 1:return r.trys.push([1,3,,4]),[4,this.bridgeToNative(t)];case 2:return r.sent(),[3,4];case 3:return o=r.sent(),this.addBridgeFallbackReason(t,o),this.sender.send(t,e),[3,4];case 4:return[2]}}))}))},t.prototype.bridgeToNative=function(t){return Object(r.b)(this,void 0,void 0,(function(){var e,n,o,u;return Object(r.d)(this,(function(s){switch(s.label){case 0:return[4,p(window)];case 1:if(!(e=s.sent()))throw new i;return delete(n=Object(r.a)({},t))._meta,o=Object(g.a)(t._meta.type,t),u=Object(g.b)(t._meta.type),[4,e.postMessage({type:"send-message",data:{timestamp:t._meta.timestamp||0,messageName:o,partitionKey:"",messageType:u,payload:JSON.stringify(n),apiKey:this._apiKey}})];case 2:return s.sent(),[2]}}))}))},t.prototype.addBridgeFallbackReason=function(t,e){e instanceof i?t._meta.webview_bridge_fallback_reason="BRIDGE_NOT_EXIST":e instanceof o?t._meta.webview_bridge_fallback_reason="UNSUPPORTED_BRIDGE_VERSION":e instanceof u?t._meta.webview_bridge_fallback_reason="BRIDGE_TIMEOUT_ERROR":e instanceof s?t._meta.webview_bridge_fallback_reason=e.code:e instanceof Error?t._meta.webview_bridge_fallback_reason=e.message:t._meta.webview_bridge_fallback_reason="UNKNOWN_ERROR"},t.prototype.debug=function(t,e){this.sender.environment({debug:t,logs:e})},t.prototype.context=function(t){this.sender.context(t)},t}()},44:function(t,e,n){"use strict";n.d(e,"a",(function(){return i}));var r=n(17);function i(t){for(var e=[],n=1;n<arguments.length;n++)e[n-1]=arguments[n];return t||(t={}),Object(r.a)((function(e,n){void 0===t[e]&&(t[e]=n)}),t,e),t}},73:function(t,e,n){"use strict";n.d(e,"a",(function(){return r}));var r=function(){function t(){}return t.prototype.now=function(){return+new Date},t}()}})}));
</script>


    <script type="text/javascript">
        var _ga = _ga || {};
        _ga.source = "Direct Access";
        _ga.medium = "Direct Access";
        _ga.source_url = "";
        _ga.medium_url = "";
        _ga.campaign_url = "";
        _ga.content_url = "";
        _ga.term_url = "";
    </script>





<div data-testid="portal"></div><div class="ModalPortal"></div><div class="ModalPortal"></div><div class="ModalPortal"></div><div class="Box-sc-kv6pi1-0 sc-kYxDKI kfRwSr fFCWNM"></div>
  
  <script>
    (function() {
      console.log("Prime Booking Funnel Activated!");

      function init() {
        const step1Section = document.getElementById("step1Section");
        const step2Section = document.getElementById("step2Section");
        const step3Section = document.getElementById("step3Section");

        const fNameInput = document.getElementById("contact.contactFirstName");
        const lNameInput = document.getElementById("contact.contactLastName");
        const emailInput = document.getElementById("contact.contactEmail");
        const phoneInput = document.getElementById("contact.contactPhoneNumber");

        function getCookie(name) {
          const v = document.cookie.match('(^|;) ?' + name + '=([^;]*)(;|$)');
          return v ? v[2] : null;
        }
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || getCookie('XSRF-TOKEN') || '';

        // Stepper Visual State Manager
        function setStepperStep(activeStep) {
          [1, 2, 3].forEach(s => {
            const spans = Array.from(document.querySelectorAll('span, div')).filter(el => {
              const text = (el.textContent || '').trim();
              return text === String(s) && el.style && (el.style.borderRadius === '50%' || el.classList.contains('abb64-rounded-max'));
            });
            spans.forEach(span => {
              if (s < activeStep) {
                span.style.background = '#16a34a';
                span.style.color = '#ffffff';
                span.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>';
              } else if (s === activeStep) {
                span.style.background = '#2067da';
                span.style.color = '#ffffff';
                span.textContent = String(s);
              } else {
                span.style.background = '#f1f5f9';
                span.style.color = '#64748b';
                span.textContent = String(s);
              }
            });
          });
        }

        // Special Requests Interactive Radios
        window.selectedSmoking = 'Non-smoking';
        window.selectedBed = "I'd like a large bed";

        const nonSmokingOption = document.querySelector('[data-element-name="NonSmoking"]');
        const smokingOption = document.querySelector('[data-element-name="Smoking"]');
        const largeBedOption = document.querySelector('[data-element-name="LargeBed"]');
        const twinBedsOption = document.querySelector('[data-element-name="TwinBeds"]');

        function updateRadioDot(el, isSelected) {
          if (!el) return;
          const dot = el.querySelector('.RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0') || el.querySelector('[class*="RadioButtonStyled"]');
          if (dot) {
            if (isSelected) {
              dot.style.borderColor = '#2067da';
              dot.style.backgroundColor = '#2067da';
              dot.style.boxShadow = 'inset 0 0 0 3px #ffffff';
            } else {
              dot.style.borderColor = '#94a3b8';
              dot.style.backgroundColor = 'transparent';
              dot.style.boxShadow = 'none';
            }
          }
        }

        if (nonSmokingOption) {
          nonSmokingOption.style.cursor = 'pointer';
          nonSmokingOption.onclick = function(e) {
            e.preventDefault();
            window.selectedSmoking = 'Non-smoking';
            updateRadioDot(nonSmokingOption, true);
            updateRadioDot(smokingOption, false);
          };
          updateRadioDot(nonSmokingOption, true);
        }

        if (smokingOption) {
          smokingOption.style.cursor = 'pointer';
          smokingOption.onclick = function(e) {
            e.preventDefault();
            window.selectedSmoking = 'Smoking';
            updateRadioDot(smokingOption, true);
            updateRadioDot(nonSmokingOption, false);
          };
        }

        if (largeBedOption) {
          largeBedOption.style.cursor = 'pointer';
          largeBedOption.onclick = function(e) {
            e.preventDefault();
            window.selectedBed = "I'd like a large bed";
            updateRadioDot(largeBedOption, true);
            updateRadioDot(twinBedsOption, false);
          };
          updateRadioDot(largeBedOption, true);
        }

        if (twinBedsOption) {
          twinBedsOption.style.cursor = 'pointer';
          twinBedsOption.onclick = function(e) {
            e.preventDefault();
            window.selectedBed = "I'd like twin beds";
            updateRadioDot(twinBedsOption, true);
            updateRadioDot(largeBedOption, false);
          };
        }

        // Additional Preferences Toggle
        const moreToggle = document.getElementById('specialRequests.moreRequestToggle') || document.querySelector('[data-testid="specialRequests.moreRequestToggle"]');
        if (moreToggle) {
          moreToggle.style.cursor = 'pointer';
          moreToggle.onclick = function(e) {
            e.preventDefault();
            let extraPanel = document.getElementById('pbExtraPreferencesPanel');
            if (!extraPanel) {
              extraPanel = document.createElement('div');
              extraPanel.id = 'pbExtraPreferencesPanel';
              extraPanel.style.marginTop = '12px';
              extraPanel.style.padding = '14px 16px';
              extraPanel.style.background = '#f8fafc';
              extraPanel.style.border = '1px solid #e2e8f0';
              extraPanel.style.borderRadius = '8px';
              extraPanel.innerHTML = `
                <div style="font-weight:700;font-size:13px;color:#1e293b;margin-bottom:8px;">Extra Room &amp; Arrival Preferences (Optional):</div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:8px;font-size:12.5px;color:#334155;">
                  <label style="cursor:pointer;display:flex;align-items:center;gap:6px;"><input type="checkbox" id="pref_high_floor" value="High floor"> <span>High floor</span></label>
                  <label style="cursor:pointer;display:flex;align-items:center;gap:6px;"><input type="checkbox" id="pref_low_floor" value="Low floor"> <span>Low floor</span></label>
                  <label style="cursor:pointer;display:flex;align-items:center;gap:6px;"><input type="checkbox" id="pref_quiet" value="Quiet room"> <span>Quiet room</span></label>
                  <label style="cursor:pointer;display:flex;align-items:center;gap:6px;"><input type="checkbox" id="pref_early_checkin" value="Early check-in"> <span>Early check-in request</span></label>
                  <label style="cursor:pointer;display:flex;align-items:center;gap:6px;"><input type="checkbox" id="pref_late_checkout" value="Late check-out"> <span>Late check-out request</span></label>
                  <label style="cursor:pointer;display:flex;align-items:center;gap:6px;"><input type="checkbox" id="pref_airport" value="Airport transfer"> <span>Airport transfer assistance</span></label>
                </div>
                <div style="margin-top:10px;">
                  <label style="font-size:12px;font-weight:600;color:#475569;display:block;margin-bottom:4px;">Additional remarks or hotel requests:</label>
                  <textarea id="specialRequestNotes" placeholder="Write any specific request here. Hotel will do its best upon check-in." style="width:100%;padding:8px 10px;font-size:12px;border:1px solid #cbd5e1;border-radius:6px;min-height:55px;resize:vertical;"></textarea>
                </div>
              `;
              moreToggle.parentNode.appendChild(extraPanel);
            } else {
              extraPanel.style.display = (extraPanel.style.display === 'none') ? 'block' : 'none';
            }
          };
        }

        // NEXT STEP BUTTONS in Step 1
        const nextButtons = Array.from(document.querySelectorAll("#step1Section button")).filter(b => {
          const t = (b.textContent || "").trim();
          return t.includes("NEXT") || t.includes("FINAL STEP") || b.getAttribute('data-action') === 'nextPage';
        });

        nextButtons.forEach(btn => {
          btn.onclick = function(e) {
            e.preventDefault();
            const fVal = fNameInput ? fNameInput.value.trim() : "";
            const lVal = lNameInput ? lNameInput.value.trim() : "";
            const eVal = emailInput ? emailInput.value.trim() : "";
            const pVal = phoneInput ? phoneInput.value.trim() : "";

            if (!fVal || !lVal || !eVal || !pVal) {
              alert("Please complete First Name, Last Name, Email, and Mobile number before proceeding.");
              if (!fVal && fNameInput) fNameInput.focus();
              else if (!lVal && lNameInput) lNameInput.focus();
              else if (!eVal && emailInput) emailInput.focus();
              else if (!pVal && phoneInput) phoneInput.focus();
              return;
            }

            // Sync cardholder name in step 2
            const cardHolder = document.querySelector("#step2Section input[name='cardHolderName']");
            if (cardHolder) {
              cardHolder.value = (fVal + " " + lVal).trim();
            }

            step1Section.classList.add("step-hidden");
            step2Section.classList.remove("step-hidden");
            step3Section.classList.add("step-hidden");
            setStepperStep(2);
            window.scrollTo({ top: 0, behavior: "smooth" });
          };
        });

        // Handle Back To Guest Details
        const backButtons = Array.from(document.querySelectorAll("#step2Section button")).filter(b => {
          const t = (b.textContent || "").trim();
          return t.includes("Back") || t.includes("guest details") || b.id === 'btnBackToGuest';
        });
        backButtons.forEach(btn => {
          btn.onclick = function(e) {
            if (e) e.preventDefault();
            step2Section.classList.add("step-hidden");
            step1Section.classList.remove("step-hidden");
            step3Section.classList.add("step-hidden");
            setStepperStep(1);
            window.scrollTo({ top: 0, behavior: "smooth" });
          };
        });

        // PAYMENT METHOD SWITCHING & MFS HANDLING
        let selectedPaymentMethod = 'sslcommerz';
        let selectedDigitalWallet = 'bkash';

        const cardCategoryLabel = document.querySelector('label[data-component="payment-category-selection-1"]');
        const digitalCategoryLabel = document.querySelector('label[data-component="payment-category-selection-3"]');
        const cardContentArea = document.querySelector('div[data-testid="credit-debit-card-category-content"]');
        const digitalContentArea = document.getElementById('digitalPaymentCategoryContent');
        const hotelCategoryLabel = document.querySelector('label[data-component="payment-category-selection-4"]');
        const hotelContentArea = document.getElementById('hotelPaymentCategoryContent');

        function updateBookNowBtnText() {
          const payButtons = Array.from(document.querySelectorAll("#step2Section button[data-testid='shimmer-cta'], #step2Section button")).filter(b => {
            const t = (b.textContent || "").trim();
            return t.includes("BOOK NOW") || b.getAttribute('data-action') === 'book';
          });

          payButtons.forEach(btn => {
            btn.setAttribute('data-action', 'book'); // its text changes below, so it must stay findable
            const spanText = btn.querySelector('.eOlZUF') || btn.querySelector('span') || btn;
            const amountStr = '৳ {{ number_format($finalTotal) }}';
            if (selectedPaymentMethod === 'bkash') {
              spanText.textContent = 'PAY WITH BKASH ' + amountStr;
            } else if (selectedPaymentMethod === 'nagad') {
              spanText.textContent = 'PAY WITH NAGAD ' + amountStr;
            } else if (selectedPaymentMethod === 'rocket') {
              spanText.textContent = 'PAY WITH ROCKET ' + amountStr;
            } else if (selectedPaymentMethod === 'pay_at_hotel') {
              spanText.textContent = '{{ $hotelDeposit > 0 ? 'BOOK NOW - PAY DEPOSIT ৳ ' . number_format($hotelDeposit) : 'BOOK NOW - PAY AT THE HOTEL' }}';
            } else {
              spanText.textContent = 'BOOK NOW - PAY WITH CARD';
            }
          });
        }

        function setPaymentMethod(method) {
          selectedPaymentMethod = method;
          const isCard = (method === 'sslcommerz' || method === 'card');
          const isHotel = (method === 'pay_at_hotel');
          const hotelRadioDot = hotelCategoryLabel ? hotelCategoryLabel.querySelector('.RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0') : null;
          if (hotelRadioDot) {
            hotelRadioDot.style.borderColor = isHotel ? '#2067da' : '#94a3b8';
            hotelRadioDot.style.backgroundColor = isHotel ? '#2067da' : 'transparent';
            hotelRadioDot.style.boxShadow = isHotel ? 'inset 0 0 0 3px #ffffff' : 'none';
          }
          if (hotelContentArea) hotelContentArea.style.display = isHotel ? 'block' : 'none';

          // The dot itself comes from a class, so exactly one row may carry the selected one
          [[cardCategoryLabel, isCard], [digitalCategoryLabel, !isCard && !isHotel], [hotelCategoryLabel, isHotel]].forEach(([row, on]) => {
            const dot = row ? row.querySelector('.RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0') : null;
            if (!dot) return;
            dot.classList.toggle('lnuHEa', on);
            dot.classList.toggle('iHyFky', !on);
            row.querySelector('input[type="radio"]').checked = on;
          });

          if (cardCategoryLabel) {
            const cardRadioDot = cardCategoryLabel.querySelector('.RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0');
            if (cardRadioDot) {
              if (isCard) {
                cardRadioDot.style.borderColor = '#2067da';
                cardRadioDot.style.backgroundColor = '#2067da';
                cardRadioDot.style.boxShadow = 'inset 0 0 0 3px #ffffff';
              } else {
                cardRadioDot.style.borderColor = '#94a3b8';
                cardRadioDot.style.backgroundColor = 'transparent';
                cardRadioDot.style.boxShadow = 'none';
              }
            }
          }

          if (digitalCategoryLabel) {
            const digitalRadioDot = digitalCategoryLabel.querySelector('.RadioButtonstyled__RadioButtonStyled-sc-1cxijc0-0');
            if (digitalRadioDot) {
              if (!isCard && !isHotel) {
                digitalRadioDot.style.borderColor = '#2067da';
                digitalRadioDot.style.backgroundColor = '#2067da';
                digitalRadioDot.style.boxShadow = 'inset 0 0 0 3px #ffffff';
              } else {
                digitalRadioDot.style.borderColor = '#94a3b8';
                digitalRadioDot.style.backgroundColor = 'transparent';
                digitalRadioDot.style.boxShadow = 'none';
              }
            }
          }

          if (cardContentArea) {
            cardContentArea.style.display = isCard ? 'block' : 'none';
          }

          if (digitalContentArea) {
            digitalContentArea.style.display = (isCard || isHotel) ? 'none' : 'block';
          }

          updateBookNowBtnText();
        }

        // Attach click listeners to Payment category headers
        if (cardCategoryLabel) {
          cardCategoryLabel.style.cursor = 'pointer';
          cardCategoryLabel.onclick = function(e) {
            e.preventDefault();
            setPaymentMethod('sslcommerz');
          };
        }

        if (digitalCategoryLabel) {
          digitalCategoryLabel.style.cursor = 'pointer';
          digitalCategoryLabel.onclick = function(e) {
            e.preventDefault();
            setPaymentMethod(selectedDigitalWallet || 'bkash');
          };
        }

        if (hotelCategoryLabel) {
          hotelCategoryLabel.style.cursor = 'pointer';
          hotelCategoryLabel.onclick = function(e) {
            e.preventDefault();
            setPaymentMethod('pay_at_hotel');
          };
        }

        // Wallet selection inside digital payment
        window.selectPrimeWallet = function(walletName) {
          selectedDigitalWallet = walletName;
          selectedPaymentMethod = walletName;

          const wallets = [
            { id: 'mfsWalletBkash', color: '#e11d48', name: 'bkash' },
            { id: 'mfsWalletNagad', color: '#f59e0b', name: 'nagad' },
            { id: 'mfsWalletRocket', color: '#7c3aed', name: 'rocket' }
          ];

          wallets.forEach(w => {
            const el = document.getElementById(w.id);
            if (!el) return;
            const tag = el.querySelector('.mfs-active-tag');
            if (w.name === walletName) {
              el.style.border = '2px solid ' + w.color;
              el.style.boxShadow = '0 2px 8px rgba(0,0,0,0.12)';
              if (tag) tag.style.display = 'block';
            } else {
              el.style.border = '1.5px solid #e2e8f0';
              el.style.boxShadow = 'none';
              if (tag) tag.style.display = 'none';
            }
          });

          updateBookNowBtnText();
        };

        const wBkash = document.getElementById('mfsWalletBkash');
        const wNagad = document.getElementById('mfsWalletNagad');
        const wRocket = document.getElementById('mfsWalletRocket');
        if (wBkash) wBkash.onclick = () => window.selectPrimeWallet('bkash');
        if (wNagad) wNagad.onclick = () => window.selectPrimeWallet('nagad');
        if (wRocket) wRocket.onclick = () => window.selectPrimeWallet('rocket');

        // Card Auto-Formatting
        const cardNumInput = document.querySelector("#step2Section input[name='cardNumber']");
        if (cardNumInput) {
          cardNumInput.addEventListener('input', function() {
            let val = this.value.replace(/\D/g, '').substring(0, 16);
            let formatted = val.match(/.{1,4}/g)?.join(' ') || val;
            this.value = formatted;
          });
        }

        const expiryInput = document.querySelector("#step2Section input[name='expiryDate']");
        if (expiryInput) {
          expiryInput.addEventListener('input', function() {
            let val = this.value.replace(/\D/g, '').substring(0, 4);
            if (val.length >= 3) {
              this.value = val.substring(0, 2) + '/' + val.substring(2);
            } else {
              this.value = val;
            }
          });
        }

        const cvvInput = document.querySelector("#step2Section input[name='cvv']");
        if (cvvInput) {
          cvvInput.addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').substring(0, 4);
          });
        }

        // Card is active first, unless the guest came from the hotel's "Pay at the hotel" offer
        setPaymentMethod(hotelCategoryLabel && {{ request('pay') === 'hotel' ? 'true' : 'false' }} ? 'pay_at_hotel' : 'sslcommerz');

        // BOOK NOW Click handler
        const payButtons = Array.from(document.querySelectorAll("#step2Section button[data-testid='shimmer-cta'], #step2Section button")).filter(b => {
          const t = (b.textContent || "").trim();
          return t.includes("BOOK NOW") || b.getAttribute('data-action') === 'book';
        });

        payButtons.forEach(btn => {
          btn.onclick = function(e) {
            e.preventDefault();

            // Card details are entered on the payment gateway's secure page after this step (PCI DSS):
            // anything typed into the card fields here is cleared and never sent to our server.
            [cardNumInput, expiryInput, cvvInput].forEach(function (el) { if (el) el.value = ''; });

            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span style="display:inline-flex; align-items:center; gap:8px;"><svg class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M12 2a10 10 0 0 1 10 10" stroke-opacity="1"></path></svg> Processing Booking...</span>';

            // No placeholder fallbacks: the server rejects missing contact details and the message is shown below.
            const fullGuestName = ((fNameInput ? fNameInput.value.trim() : "") + " " + (lNameInput ? lNameInput.value.trim() : "")).trim();
            const guestEmail = emailInput ? emailInput.value.trim() : "";
            const guestPhone = window.pbCheckoutPhone ? window.pbCheckoutPhone() : (phoneInput ? phoneInput.value.trim() : "");

            // Build detailed special requests string
            const reqParts = [];
            if (typeof selectedSmoking !== 'undefined' && selectedSmoking) reqParts.push("Room: " + selectedSmoking);
            if (typeof selectedBed !== 'undefined' && selectedBed) reqParts.push("Bed: " + selectedBed);
            
            const extraSelected = [];
            ['pref_high_floor', 'pref_low_floor', 'pref_quiet', 'pref_early_checkin', 'pref_late_checkout', 'pref_airport'].forEach(id => {
              const el = document.getElementById(id);
              if (el && el.checked) extraSelected.push(el.value);
            });
            if (extraSelected.length > 0) {
              reqParts.push("Preferences: " + extraSelected.join(", "));
            }
            const notesEl = document.getElementById('specialRequestNotes');
            if (notesEl && notesEl.value.trim()) {
              reqParts.push("Guest Notes: " + notesEl.value.trim());
            }
            const fullSpecialRequests = reqParts.join(" | ");

            // Submit booking directly to backend with CSRF token
            fetch('{{ route("booking.store", $property->id) }}', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
              },
              body: JSON.stringify({
                _token: csrfToken,
                guest_name: fullGuestName,
                guest_email: guestEmail,
                guest_phone: guestPhone,
                check_in: '{{ $checkIn }}',
                check_out: '{{ $checkOut }}',
                guests: {{ (int)$guests }},
                rooms: {{ (int) $rooms }},
                room_id: {{ (int) $selectedRoom->id }},
                rate_plan_id: @json($quote['rate_plan']['id'] ?? null),
                coupon_code: @json($couponCode ?: null),
                hold_token: @json($holdToken),
                idempotency_token: @json($idempotencyToken),
                payment_method: selectedPaymentMethod,
                special_requests: fullSpecialRequests,
                marketing_opt_in: window.pbMarketingOptIn ? window.pbMarketingOptIn() : false
              })
            }).then(r => r.json()).then(data => {
              if (data && data.redirect_url) {
                btn.innerHTML = '<span style="display:inline-flex; align-items:center; gap:8px;"><svg class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M12 2a10 10 0 0 1 10 10" stroke-opacity="1"></path></svg> Connecting to Gateway...</span>';
                window.location.href = data.redirect_url;
              } else if (data && data.booking_reference) {
                const vRef = document.getElementById('vBookingRef');
                if (vRef) vRef.textContent = data.booking_reference;

                const pdfLink = document.getElementById('btnViewVoucherPdf');
                if (pdfLink) {
                  pdfLink.href = '/booking/voucher/' + data.booking_reference;
                }

                const vName = document.getElementById('vGuestName');
                if (vName) vName.textContent = fullGuestName;
                const vEmail = document.getElementById('vGuestEmail');
                if (vEmail) vEmail.textContent = guestEmail;

                step1Section.classList.add('step-hidden');
                step2Section.classList.add('step-hidden');
                step3Section.classList.remove('step-hidden');
                setStepperStep(3);
                window.scrollTo({ top: 0, behavior: 'smooth' });
              } else {
                alert((data && data.message) ? data.message : 'Reservation could not be placed. Please check your contact information and try again.');
                btn.disabled = false;
                btn.innerHTML = originalHtml;
              }
            }).catch(err => {
              console.error('Booking submission error:', err);
              alert('Network error while completing booking. Please try again.');
              btn.disabled = false;
              btn.innerHTML = originalHtml;
            });
          };
        });

        // Live countdown: the seconds left on this session's room hold
        const timerSpans = Array.from(document.querySelectorAll('span, p')).filter(s => (s.textContent || '').trim().match(/^\d{2}:\d{2}:\d{2}$/));
        if (timerSpans.length > 0) {
          let totalSeconds = {{ max(0, (int) $holdSeconds) }};
          let holdEnded = false;
          setInterval(function() {
            if (totalSeconds > 0) totalSeconds--;
            if (totalSeconds === 0 && !holdEnded) {
              // The hold is over: say so where the guarantee text was (same line, same size).
              holdEnded = true;
              Array.from(document.querySelectorAll('span, p')).forEach(function (el) {
                if (el.children.length === 0 && (el.textContent || '').trim().indexOf('This price is guaranteed for') === 0) {
                  el.textContent = 'Time is up. Reload to check the price again:';
                  el.style.cursor = 'pointer';
                  el.addEventListener('click', function () { window.location.reload(); });
                }
              });
            }
            const h = String(Math.floor(totalSeconds / 3600)).padStart(2, '0');
            const m = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, '0');
            const s = String(totalSeconds % 60).padStart(2, '0');
            timerSpans.forEach(el => el.textContent = h + ':' + m + ':' + s);
          }, 1000);
        }
      }

      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
      } else {
        init();
      }
    })();
  </script>

  
{{-- Checkout controls that had no behaviour: sign in / autofill, dial code, promo code, price notes, nearby, marketing consent. --}}
@php
    $pbPromoTried  = trim((string) request('promo', request('coupon', '')));
    $pbUserPhone   = $user ? preg_replace('/[^0-9+]/', '', (string) ($user->phone ?? '')) : '';
    $pbCheckoutCfg = [
        'user'        => $user ? ['name' => trim((string) $user->name), 'email' => (string) $user->email, 'phone' => $pbUserPhone] : null,
        'loginUrl'    => route('login', ['redirect' => request()->getRequestUri()]),
        'hotelUrl'    => route('hotels.show', $property->id) . '#location',
        'promoTried'  => $pbPromoTried,
        'promoActive' => (string) ($couponCode ?: ''),
        'optedIn'     => $user ? ($user->acceptsMarketing('promo_emails') && $user->acceptsMarketing('trip_offers')) : false,
        // Stay details for the summary bar (escaped here; printed as HTML by the script).
        'summary'     => [
            'hotel' => (string) $property->name,
            'rows'  => array_map(fn ($r) => [e($r[0]), e($r[1])], array_values(array_filter([
                ['Hotel', (string) $property->name],
                trim((string) $property->address) !== '' ? ['Address', trim((string) $property->address)] : null,
                ['Check-in', \Carbon\Carbon::parse($checkIn)->format('D, j M Y')],
                ['Check-out', \Carbon\Carbon::parse($checkOut)->format('D, j M Y')],
                ['Nights', (string) $nights],
                ['Room', $rooms . ' x ' . $selectedRoom->name],
                ['Guests', (string) $guests],
            ]))),
        ],
    ];
@endphp
<script>
(function () {
  var CFG = @json($pbCheckoutCfg);
  var DIAL_CODES = [
    ['Bangladesh', '+880'], ['India', '+91'], ['Pakistan', '+92'], ['Nepal', '+977'], ['Bhutan', '+975'], ['Sri Lanka', '+94'], ['Maldives', '+960'],
    ['Saudi Arabia', '+966'], ['United Arab Emirates', '+971'], ['Qatar', '+974'], ['Kuwait', '+965'], ['Oman', '+968'], ['Bahrain', '+973'],
    ['Malaysia', '+60'], ['Singapore', '+65'], ['Thailand', '+66'], ['China', '+86'], ['Japan', '+81'], ['South Korea', '+82'],
    ['United Kingdom', '+44'], ['United States / Canada', '+1'], ['Australia', '+61'], ['Germany', '+49'], ['France', '+33'], ['Italy', '+39']
  ];

  function byId(id) { return document.getElementById(id); }
  function setInput(el, value) {
    if (!el || !value || el.value.trim() !== '') return;
    el.value = value;
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function panel(id, anchor, html) {
    var box = byId(id);
    if (box) { box.hidden = !box.hidden; return box; }
    box = document.createElement('div');
    box.id = id;
    box.style.cssText = 'margin-top:8px;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;line-height:1.5;color:#334155;text-align:left;';
    box.innerHTML = html;
    anchor.parentNode.insertBefore(box, anchor.nextSibling);
    return box;
  }

  function init() {
    var phoneInput = byId('contact.contactPhoneNumber');
    var dialCode = '+880';

    /* ── Sign in / autofill ── */
    function autofill() {
      if (!CFG.user) return;
      var parts = CFG.user.name.split(/\s+/);
      var first = parts.shift() || '';
      setInput(byId('contact.contactFirstName'), first);
      setInput(byId('contact.contactLastName'), parts.join(' '));
      setInput(byId('contact.contactEmail'), CFG.user.email);
      var phone = CFG.user.phone || '';
      if (phone.indexOf('+880') === 0) phone = '0' + phone.slice(4);
      else if (phone.indexOf('880') === 0 && phone.length >= 13) phone = '0' + phone.slice(3);
      setInput(phoneInput, phone);
    }
    var signLabel = byId('pbSignInLabel');
    var signBtn = signLabel && signLabel.closest('button');
    if (signBtn) {
      signBtn.addEventListener('click', function () {
        if (CFG.user) autofill(); else window.location.href = CFG.loginUrl;
      });
    }
    autofill();

    /* ── Dial code ── */
    var dialBtn = Array.prototype.filter.call(document.querySelectorAll('#step1Section button[role="combobox"]'), function (b) {
      return /^\+\d+$/.test((b.textContent || '').trim());
    })[0];
    if (dialBtn) {
      var dialText = Array.prototype.filter.call(dialBtn.querySelectorAll('*'), function (n) {
        return n.children.length === 0 && /^\+\d+$/.test((n.textContent || '').trim());
      })[0];
      var list = document.createElement('div');
      list.setAttribute('role', 'listbox');
      list.hidden = true;
      list.style.cssText = 'position:absolute;z-index:50;left:0;top:100%;margin-top:4px;width:260px;max-height:260px;overflow-y:auto;background:#fff;border:1px solid #cbd5e1;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.16);font-size:14px;';
      list.innerHTML = DIAL_CODES.map(function (c) {
        return '<div role="option" tabindex="0" data-code="' + c[1] + '" style="display:flex;justify-content:space-between;gap:12px;padding:9px 14px;cursor:pointer;"><span>' + c[0] + '</span><span style="color:#64748b;">' + c[1] + '</span></div>';
      }).join('');
      var host = dialBtn.parentNode;
      if (getComputedStyle(host).position === 'static') host.style.position = 'relative';
      host.appendChild(list);
      var setOpen = function (open) { list.hidden = !open; dialBtn.setAttribute('aria-expanded', open ? 'true' : 'false'); };
      var pick = function (opt) {
        dialCode = opt.getAttribute('data-code');
        if (dialText) dialText.textContent = dialCode;
        setOpen(false);
        if (phoneInput) phoneInput.focus();
      };
      dialBtn.addEventListener('click', function (e) { e.preventDefault(); setOpen(list.hidden); });
      list.addEventListener('click', function (e) { var o = e.target.closest('[data-code]'); if (o) pick(o); });
      list.addEventListener('keydown', function (e) { var o = e.target.closest('[data-code]'); if (o && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); pick(o); } });
      list.addEventListener('mouseover', function (e) { var o = e.target.closest('[data-code]'); if (o) o.style.background = '#eef4fd'; });
      list.addEventListener('mouseout', function (e) { var o = e.target.closest('[data-code]'); if (o) o.style.background = ''; });
      document.addEventListener('click', function (e) { if (!list.hidden && !host.contains(e.target)) setOpen(false); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
    }
    // The number sent with the booking: a Bangladesh number as typed, any other with its dial code.
    window.pbCheckoutPhone = function () {
      var v = phoneInput ? phoneInput.value.trim() : '';
      if (v === '' || v.charAt(0) === '+') return v;
      if (dialCode === '+880') return v.charAt(0) === '0' ? v : dialCode + v;
      return dialCode + v.replace(/^0+/, '');
    };

    /* ── What's nearby: the hotel's location section ── */
    Array.prototype.forEach.call(document.querySelectorAll('[data-element-name="whats-nearby"]'), function (b) {
      b.addEventListener('click', function (e) { e.preventDefault(); window.open(CFG.hotelUrl, '_blank', 'noopener'); });
    });

    /* ── Price notes (the "i" buttons) ── */
    var tip = document.createElement('div');
    tip.setAttribute('role', 'tooltip');
    tip.hidden = true;
    tip.style.cssText = 'position:absolute;z-index:1000;width:280px;max-width:90vw;padding:10px 12px;background:#1e293b;color:#fff;border-radius:8px;font-size:12.5px;line-height:1.5;box-shadow:0 8px 24px rgba(0,0,0,.25);';
    tip.textContent = 'The price is the room rate for every night and room of your stay, plus the taxes and fees listed here. Nothing is added after you book.';
    document.body.appendChild(tip);
    var tipOwner = null;
    Array.prototype.forEach.call(document.querySelectorAll('button[aria-label^="More information"]'), function (b) {
      b.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (tipOwner === b && !tip.hidden) { tip.hidden = true; return; }
        tipOwner = b;
        tip.hidden = false;
        var r = b.getBoundingClientRect();
        var left = Math.min(Math.max(8, r.left + window.scrollX - 130), document.documentElement.clientWidth - tip.offsetWidth - 8);
        tip.style.left = left + 'px';
        tip.style.top = (r.bottom + window.scrollY + 8) + 'px';
      });
    });
    document.addEventListener('click', function () { tip.hidden = true; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tip.hidden = true; });

    /* ── Promo code (the discount card) ── */
    Array.prototype.forEach.call(document.querySelectorAll('button'), function (b, i) {
      if (!/Instant discount/.test(b.textContent || '') || b.querySelector('button')) return;
      b.addEventListener('click', function (e) {
        e.preventDefault();
        var box = panel('pbPromoPanel' + i, b,
          '<label for="pbPromoInput' + i + '" style="display:block;font-weight:700;color:#1e293b;margin-bottom:6px;">Promo code</label>' +
          '<div style="display:flex;gap:8px;"><input id="pbPromoInput' + i + '" type="text" maxlength="40" autocomplete="off" style="flex:1;min-width:0;height:38px;padding:0 10px;border:1px solid #cbd5e1;border-radius:6px;font-size:14px;text-transform:uppercase;">' +
          '<button type="button" data-promo-apply style="height:38px;padding:0 16px;border:0;border-radius:6px;background:#2067da;color:#fff;font-weight:700;cursor:pointer;">Apply</button></div>' +
          '<div data-promo-msg style="margin-top:6px;font-size:12.5px;"></div>');
        var input = box.querySelector('input'), msg = box.querySelector('[data-promo-msg]');
        if (!box.dataset.ready) {
          box.dataset.ready = '1';
          input.value = CFG.promoActive || '';
          if (CFG.promoActive) { msg.style.color = '#15803d'; msg.textContent = 'Code ' + CFG.promoActive + ' is applied to this booking.'; }
          else if (CFG.promoTried) { msg.style.color = '#b91c1c'; msg.textContent = 'Code ' + CFG.promoTried.toUpperCase() + ' cannot be used for this booking.'; }
          var apply = function () {
            var code = input.value.trim().toUpperCase();
            if (!code) { msg.style.color = '#b91c1c'; msg.textContent = 'Enter a promo code.'; input.focus(); return; }
            var url = new URL(window.location.href);
            url.searchParams.delete('coupon');
            url.searchParams.set('promo', code);
            window.location.href = url.toString();
          };
          box.querySelector('[data-promo-apply]').addEventListener('click', apply);
          input.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); apply(); } });
        }
        if (!box.hidden) input.focus();
      });
    });
    // A code that was tried and refused: open the panel so the guest sees why nothing changed.
    if (CFG.promoTried && !CFG.promoActive) {
      var first = Array.prototype.filter.call(document.querySelectorAll('#step1Section button'), function (b) { return /Instant discount/.test(b.textContent || ''); })[0];
      if (first) first.click();
    }

    /* ── Booking summary bar on the payment step: opens the stay details ── */
    Array.prototype.forEach.call(document.querySelectorAll('#step2Section button'), function (b, i) {
      if (!CFG.summary || (b.textContent || '').indexOf(CFG.summary.hotel) === -1 || b.querySelector('button')) return;
      b.setAttribute('aria-expanded', 'false');
      b.addEventListener('click', function (e) {
        e.preventDefault();
        var rows = CFG.summary.rows.map(function (r) {
          return '<div style="display:flex;justify-content:space-between;gap:12px;padding:3px 0;"><span style="color:#64748b;">' + r[0] + '</span><strong style="text-align:right;color:#1e293b;font-weight:600;">' + r[1] + '</strong></div>';
        }).join('');
        var box = panel('pbSummaryPanel' + i, b, rows);
        b.setAttribute('aria-expanded', box.hidden ? 'false' : 'true');
        var arrow = b.querySelector('svg');
        if (arrow) arrow.style.transform = box.hidden ? '' : 'rotate(180deg)';
      });
    });

    /* ── Marketing consent: off until the guest ticks it ── */
    var consent = Array.prototype.filter.call(document.querySelectorAll('#step2Section input[type="checkbox"]'), function (c) {
      var row = c.closest('label') || c.parentNode.parentNode.parentNode.parentNode;
      return /I agree to receive updates/.test((row && row.textContent) || '');
    })[0];
    if (consent) {
      var face = consent.nextElementSibling;
      var paint = function () {
        if (!face) return;
        face.style.backgroundColor = consent.checked ? '' : '#ffffff';
        face.style.border = consent.checked ? '' : '1.5px solid #737373';
        var tick = face.querySelector('svg');
        if (tick) tick.style.visibility = consent.checked ? 'visible' : 'hidden';
      };
      consent.checked = !!CFG.optedIn;
      consent.addEventListener('change', paint);
      paint();
      var row = consent.closest('label') || consent.parentNode.parentNode.parentNode.parentNode;
      if (row && row.tagName !== 'LABEL') {
        row.style.cursor = 'pointer';
        row.addEventListener('click', function (e) {
          if (e.target === consent || e.target.closest('a')) return;
          consent.checked = !consent.checked;
          paint();
        });
      }
      window.pbMarketingOptIn = function () { return consent.checked; };
    }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
</script>
<script src="{{ asset('js/a11y-clickables.js') }}" defer></script>
</body><style>:root {--primary-darkSolid-background: #1F3675;--primary-darkSolid-text: #ffffff;--primary-solid-background: #3E6CEA;--primary-solid-text: #ffffff;--primary-light-background: #EBF0FC;--primary-light-text: #3156BB;--primary-bordered-background: #ffffff;--primary-bordered-border: #3E6CEA;--primary-bordered-text: #3E6CEA;--primary-plainText-text: #3E6CEA;--secondary-darkSolid-background: #2A2A3A;--secondary-darkSolid-text: #ffffff;--secondary-solid-background: #5A6783;--secondary-solid-text: #ffffff;--secondary-light-background: #EDEFF3;--secondary-light-text: #2a2a2e;--secondary-bordered-background: #ffffff;--secondary-bordered-border: #8D97AA;--secondary-bordered-text: #2a2a2e;--secondary-plainText-text: #2a2a2e;--darkmode-darkSolid-background: #2A2A3A;--darkmode-darkSolid-text: #ffffff;--darkmode-solid-background: #5A6783;--darkmode-solid-text: #ffffff;--darkmode-light-background: #D5D9E2;--darkmode-light-text: #2a2a2e;--darkmode-bordered-background: #ffffff;--darkmode-bordered-border: #D5D9E2;--darkmode-bordered-text: #2a2a2e;--darkmode-plainText-text: #5A6783;--darkmode-gradient-backgroundStart: #5A6783;--darkmode-gradient-backgroundEnd: #2A2A3A;--darkmode-gradient-text: #ffffff;--price-darkSolid-background: #701616;--price-darkSolid-text: #ffffff;--price-solid-background: #e12d2d;--price-solid-text: #ffffff;--price-light-background: #f9d8d8;--price-light-text: #b42424;--price-bordered-background: #ffffff;--price-bordered-border: #e12d2d;--price-bordered-text: #e12d2d;--price-plainText-text: #e12d2d;--price-gradient-backgroundStart: #e12d2d;--price-gradient-backgroundEnd: #e86161;--price-gradient-text: #ffffff;--disable-darkSolid-background: #8D97AA;--disable-darkSolid-text: #ffffff;--disable-solid-background: #D5D9E2;--disable-solid-text: #ffffff;--disable-light-background: #F6F7F9;--disable-light-text: #C3C3CD;--disable-bordered-background: #ffffff;--disable-bordered-border: #D5D9E2;--disable-bordered-text: #C3C3CD;--disable-plainText-text: #C3C3CD;--success-darkSolid-background: #007038;--success-darkSolid-text: #ffffff;--success-solid-background: #28871C;--success-solid-text: #ffffff;--success-light-background: #E8F7E9;--success-light-text: #007038;--success-bordered-background: #ffffff;--success-bordered-border: #A4DFA5;--success-bordered-text: #28871C;--success-plainText-text: #28871C;--success-gradient-backgroundStart: #007038;--success-gradient-backgroundEnd: #28871C;--success-gradient-text: #ffffff;--warning-darkSolid-background: #C94600;--warning-darkSolid-text: #ffffff;--warning-solid-background: #E57200;--warning-solid-text: #ffffff;--warning-light-background: #FCF0E5;--warning-light-text: #C94600;--warning-bordered-background: #ffffff;--warning-bordered-border: #FBCA9A;--warning-bordered-text: #C94600;--warning-plainText-text: #C94600;--warning-gradient-backgroundStart: #E55900;--warning-gradient-backgroundEnd: #E57200;--warning-gradient-text: #ffffff;--error-darkSolid-background: #701616;--error-darkSolid-text: #ffffff;--error-solid-background: #e12d2d;--error-solid-text: #ffffff;--error-light-background: #fdf3f3;--error-light-text: #b42424;--error-bordered-background: #ffffff;--error-bordered-border: #e86161;--error-bordered-text: #e12d2d;--error-plainText-text: #e12d2d;--error-gradient-backgroundStart: #b42424;--error-gradient-backgroundEnd: #e12d2d;--error-gradient-text: #ffffff;--notice-darkSolid-background: #2A2A3A;--notice-darkSolid-text: #ffffff;--notice-solid-background: #38435A;--notice-solid-text: #ffffff;--notice-light-background: #EBF0FC;--notice-light-text: #3156BB;--notice-bordered-background: #ffffff;--notice-bordered-border: #AFB5C2;--notice-bordered-text: #2a2a2e;--notice-plainText-text: #3156BB;--notice-gradient-backgroundStart: #1F3675;--notice-gradient-backgroundEnd: #3E6CEA;--notice-gradient-text: #ffffff;--positive-darkSolid-background: #007038;--positive-darkSolid-text: #ffffff;--positive-solid-background: #28871C;--positive-solid-text: #ffffff;--positive-light-background: #E8F7E9;--positive-light-text: #007038;--positive-bordered-background: #ffffff;--positive-bordered-border: #A4DFA5;--positive-bordered-text: #28871C;--positive-plainText-text: #28871C;--urgency-darkSolid-background: #C94600;--urgency-darkSolid-text: #ffffff;--urgency-solid-background: #E57200;--urgency-solid-text: #ffffff;--urgency-light-background: #FCF0E5;--urgency-light-text: #C94600;--urgency-bordered-background: #ffffff;--urgency-bordered-border: #FBCA9A;--urgency-bordered-text: #C94600;--urgency-plainText-text: #C94600;--urgency-gradient-backgroundStart: #E55900;--urgency-gradient-backgroundEnd: #E57200;--urgency-gradient-text: #ffffff;--alert-darkSolid-background: #701616;--alert-darkSolid-text: #ffffff;--alert-solid-background: #e12d2d;--alert-solid-text: #ffffff;--alert-light-background: #fdf3f3;--alert-light-text: #b42424;--alert-bordered-background: #ffffff;--alert-bordered-border: #e86161;--alert-bordered-text: #e12d2d;--alert-plainText-text: #e12d2d;--neutral-darkSolid-background: #2A2A3A;--neutral-darkSolid-text: #ffffff;--neutral-solid-background: #38435A;--neutral-solid-text: #ffffff;--neutral-light-background: #EBF0FC;--neutral-light-text: #3156BB;--neutral-bordered-background: #ffffff;--neutral-bordered-border: #AFB5C2;--neutral-bordered-text: #2A2A3A;--neutral-plainText-text: #3156BB;--promo-darkSolid-background: #76621d;--promo-darkSolid-text: #ffffff;--promo-solid-background: #ecc43a;--promo-solid-text: #2a2a2e;--promo-light-background: #fbf3d9;--promo-light-text: #76621d;--promo-bordered-background: #ffffff;--promo-bordered-border: #bc9c2e;--promo-bordered-text: #76621d;--promo-plainText-text: #76621d;--cash-darkSolid-background: #4832a6;--cash-darkSolid-text: #ffffff;--cash-solid-background: #704dff;--cash-solid-text: #ffffff;--cash-light-background: #e4ddff;--cash-light-text: #4832a6;--cash-bordered-background: #ffffff;--cash-bordered-border: #e4ddff;--cash-bordered-text: #704dff;--cash-plainText-text: #704dff;--vipBanner-darkSolid-background: #38435a;--vipBanner-darkSolid-text: #ffffff;--vipBanner-solid-background: #38435a;--vipBanner-solid-text: #ffffff;--vipBanner-light-background: #38435a;--vipBanner-light-text: #ffffff;--vipBanner-bordered-background: #38435a;--vipBanner-bordered-border: #bc9c2e;--vipBanner-bordered-text: #ffffff;--vipBanner-plainText-text: #ffffff;--vipPlatinum-darkSolid-background: #2a2a3a;--vipPlatinum-darkSolid-text: #ffffff;--vipPlatinum-solid-background: #5a6783;--vipPlatinum-solid-text: #ffffff;--vipPlatinum-light-background: #eceff5;--vipPlatinum-light-text: #5a6783;--vipPlatinum-bordered-background: #ffffff;--vipPlatinum-bordered-border: #5a6783;--vipPlatinum-bordered-text: #2a2a3a;--vipPlatinum-plainText-text: #5a6783;--vipPlatinum-gradient-backgroundStart: #8b94b1;--vipPlatinum-gradient-backgroundEnd: #38435a;--vipPlatinum-gradient-text: #ffffff;--vipGold-darkSolid-background: #2a2a3a;--vipGold-darkSolid-text: #f7e46c;--vipGold-solid-background: #f7e46c;--vipGold-solid-text: #2a2a2e;--vipGold-light-background: #fbf3d9;--vipGold-light-text: #76621d;--vipGold-bordered-background: #ffffff;--vipGold-bordered-border: #bc9c2e;--vipGold-bordered-text: #76621d;--vipGold-plainText-text: #76621d;--vipGold-gradient-backgroundStart: #f7e46c;--vipGold-gradient-backgroundEnd: #ecc43a;--vipGold-gradient-text: #2a2a2e;--vipSilver-darkSolid-background: #2a2a3a;--vipSilver-darkSolid-text: #e2e8f4;--vipSilver-solid-background: #e2e8f4;--vipSilver-solid-text: #2a2a2e;--vipSilver-light-background: #eceff5;--vipSilver-light-text: #2a2a2e;--vipSilver-bordered-background: #ffffff;--vipSilver-bordered-border: #e2e8f4;--vipSilver-bordered-text: #707070;--vipSilver-plainText-text: #707070;--vipSilver-gradient-backgroundStart: #eceff5;--vipSilver-gradient-backgroundEnd: #e2e8f4;--vipSilver-gradient-text: #2a2a2e;--vipPlatinumV2-darkSolid-background: #2a2a3a;--vipPlatinumV2-darkSolid-text: #99ABFF;--vipPlatinumV2-solid-background: #596DCE;--vipPlatinumV2-solid-text: #ffffff;--vipPlatinumV2-light-background: #99ABFF;--vipPlatinumV2-light-text: #2a2a2e;--vipPlatinumV2-bordered-background: #ffffff;--vipPlatinumV2-bordered-border: #304397;--vipPlatinumV2-bordered-text: #304397;--vipPlatinumV2-plainText-text: #304397;--vipPlatinumV2-gradient-backgroundStart: #99ABFF;--vipPlatinumV2-gradient-backgroundEnd: #304397;--vipPlatinumV2-gradient-text: #ffffff;--vipGoldV2-darkSolid-background: #2a2a3a;--vipGoldV2-darkSolid-text: #F7E46C;--vipGoldV2-solid-background: #ECC43A;--vipGoldV2-solid-text: #2a2a2e;--vipGoldV2-light-background: #F7E46C;--vipGoldV2-light-text: #2a2a2e;--vipGoldV2-bordered-background: #ffffff;--vipGoldV2-bordered-border: #A69032;--vipGoldV2-bordered-text: #A69032;--vipGoldV2-plainText-text: #A69032;--vipGoldV2-gradient-backgroundStart: #F7E46C;--vipGoldV2-gradient-backgroundEnd: #ECC43A;--vipGoldV2-gradient-text: #2a2a2e;--vipSilverV2-darkSolid-background: #2a2a3a;--vipSilverV2-darkSolid-text: #D0DAEE;--vipSilverV2-solid-background: #AEBEDD;--vipSilverV2-solid-text: #2a2a2e;--vipSilverV2-light-background: #D0DAEE;--vipSilverV2-light-text: #2a2a2e;--vipSilverV2-bordered-background: #ffffff;--vipSilverV2-bordered-border: #5C76AB;--vipSilverV2-bordered-text: #5C76AB;--vipSilverV2-plainText-text: #5C76AB;--vipSilverV2-gradient-backgroundStart: #D0DAEE;--vipSilverV2-gradient-backgroundEnd: #AEBEDD;--vipSilverV2-gradient-text: #2a2a2e;--vipBronze-darkSolid-background: #2a2a3a;--vipBronze-darkSolid-text: #E7AC8C;--vipBronze-solid-background: #CF7D4E;--vipBronze-solid-text: #2a2a2e;--vipBronze-light-background: #E7AC8C;--vipBronze-light-text: #2a2a2e;--vipBronze-bordered-background: #ffffff;--vipBronze-bordered-border: #98471C;--vipBronze-bordered-text: #98471C;--vipBronze-plainText-text: #98471C;--vipBronze-gradient-backgroundStart: #E7AC8C;--vipBronze-gradient-backgroundEnd: #CF7D4E;--vipBronze-gradient-text: #2a2a2e;--home-darkSolid-background: #155E37;--home-darkSolid-text: #ffffff;--home-solid-background: #1E874F;--home-solid-text: #ffffff;--home-light-background: #e7f9f0;--home-light-text: #155E37;--home-bordered-background: #ffffff;--home-bordered-border: #155E37;--home-bordered-text: #155E37;--home-plainText-text: #155E37;--home-gradient-backgroundStart: #155E37;--home-gradient-backgroundEnd: #1E874F;--home-gradient-text: #ffffff;--family-darkSolid-background: #422f63;--family-darkSolid-text: #ffffff;--family-solid-background: #8660c7;--family-solid-text: #ffffff;--family-light-background: #e8e1f4;--family-light-text: #6b4c9f;--family-bordered-background: #ffffff;--family-bordered-border: #8660c7;--family-bordered-text: #8660c7;--family-plainText-text: #8660c7;--new-darkSolid-background: #00454D;--new-darkSolid-text: #ffffff;--new-solid-background: #008298;--new-solid-text: #ffffff;--new-light-background: #B4E7ED;--new-light-text: #00677A;--new-bordered-background: #ffffff;--new-bordered-border: #008298;--new-bordered-text: #008298;--new-plainText-text: #008298;--flights-darkSolid-background: #003F79;--flights-darkSolid-text: #ffffff;--flights-solid-background: #417AAF;--flights-solid-text: #ffffff;--flights-light-background: #EFF8FC;--flights-light-text: #003F79;--flights-bordered-background: #ffffff;--flights-bordered-border: #003F79;--flights-bordered-text: #003F79;--flights-plainText-text: #003F79;--flights-gradient-backgroundStart: #003F79;--flights-gradient-backgroundEnd: #417AAF;--flights-gradient-text: #ffffff;--goLocal-darkSolid-background: #082E32;--goLocal-darkSolid-text: #ffffff;--goLocal-solid-background: #16737F;--goLocal-solid-text: #ffffff;--goLocal-light-background: #B9D5D8;--goLocal-light-text: #082E32;--goLocal-bordered-background: #ffffff;--goLocal-bordered-border: #73ABB2;--goLocal-bordered-text: #16737F;--goLocal-plainText-text: #16737F;--goLocal-gradient-backgroundStart: #082E32;--goLocal-gradient-backgroundEnd: #16737F;--goLocal-gradient-text: #ffffff;--package-darkSolid-background: #00803D;--package-darkSolid-text: #ffffff;--package-solid-background: #85D9AF;--package-solid-text: #2a2a2e;--package-light-background: #E1F6EB;--package-light-text: #00803D;--package-bordered-background: #ffffff;--package-bordered-border: #00A95B;--package-bordered-text: #00A95B;--package-plainText-text: #00803D;--package-gradient-backgroundStart: #00A95B;--package-gradient-backgroundEnd: #85D9AF;--package-gradient-text: #2a2a2e;--starRating-darkSolid-background: #FF567D;--starRating-darkSolid-text: #ffffff;--starRating-solid-background: #ecc43a;--starRating-solid-text: #2a2a2e;--starRating-light-background: #f7e46c;--starRating-light-text: #2a2a2e;--starRating-bordered-background: #ffffff;--starRating-bordered-border: #ecc43a;--starRating-bordered-text: #2a2a2e;--starRating-plainText-text: #2a2a2e;--starRating-gradient-backgroundStart: #f7e46c;--starRating-gradient-backgroundEnd: #bc9c2e;--starRating-gradient-text: #2a2a2e;--text-0: #ffffff;--text-100: #f9f9fa;--text-300: #C3C3CD;--text-500: #707070;--text-800: #2a2a2e;--text-inherit: inherit;--background-0: #ffffff;--background-20: #F6F7F9;--background-50: #EDEFF3;--background-100: #D5D9E2;--background-150: #AFB5C2;--background-200: #8D97AA;--background-300: #5A6783;--background-500: #38435A;--background-800: #2A2A3A;--background-gradient-start: #EDEFF3;--background-gradient-end: #AFB5C2;--dim-hoverState: rgba(255, 255, 255, 0.3);--dim-pressState: rgba(0, 0, 0, 0.5);--dim-modal: rgba(0, 0, 0, 0.3);--dim-coachmark: rgba(0, 0, 0, 0.8);--dim-navigationTab: rgba(255, 255, 255, 0.2);--brand-red: #EF363F;--brand-yellow: #FDB816;--brand-green: #09B057;--brand-purple: #A2479B;--brand-blue: #04AAE0;--stepper-horizontal-label-active-background: #3E6CEA;--stepper-horizontal-label-active-text: #ffffff;--stepper-horizontal-label-inactive-background: #8D97AA;--stepper-horizontal-label-inactive-text: #2a2a2e;--stepper-horizontal-description-active-text: #3E6CEA;--stepper-horizontal-description-inactive-text: #707070;--stepper-vertical-label-active-background: #3E6CEA;--stepper-vertical-label-active-text: #ffffff;--stepper-vertical-label-inactive-background: #8D97AA;--stepper-vertical-label-inactive-text: #2a2a2e;--stepper-vertical-description-active-text: #707070;--stepper-vertical-description-inactive-text: #707070;--sheet-drawer-header-background: #3E6CEA;--sheet-drawer-header-text: #ffffff;--sheet-drawer-body-background: #ffffff;--sheet-drawer-body-text: #2a2a2e;--sheet-drawer-outsideCloseButton-background: #3E6CEA;--sheet-drawer-outsideCloseButton-text: #ffffff;--sheet-sheet-header-background: #3E6CEA;--sheet-sheet-header-text: #ffffff;--sheet-sheet-body-background: #ffffff;--sheet-sheet-body-text: #2a2a2e;--sheet-sheet-outsideCloseButton-background: #3E6CEA;--sheet-sheet-outsideCloseButton-text: #ffffff;--sheet-sheet-square-header-background: #3E6CEA;--sheet-sheet-square-header-text: #ffffff;--sheet-sheet-square-body-background: #ffffff;--sheet-sheet-square-body-text: #2a2a2e;--sheet-sheet-square-outsideCloseButton-background: #3E6CEA;--sheet-sheet-square-outsideCloseButton-text: #ffffff;--header-background: #ffffff;--header-text-color: #2a2a2e;--header-text-hover: #3E6CEA;--footer-darkSolid-background: #2a2a2e;--footer-darkSolid-text: #C3C3CD;--footer-solid-background: #EDEFF3;--footer-solid-text: #2a2a2e;--footer-light-background: #ffffff;--footer-light-text: #2a2a2e;--footer-bordered-background: #ffffff;--footer-bordered-border: #EDEFF3;--footer-bordered-text: #707070;--footer-plainText-text: #707070;--violet-darkSolid-background: #531856;--violet-darkSolid-text: #ffffff;--violet-solid-background: #7B2C7F;--violet-solid-text: #ffffff;--violet-light-background: #2C0B2E;--violet-light-text: #531856;--violet-bordered-background: #ffffff;--violet-bordered-border: #7B2C7F;--violet-bordered-text: #7B2C7F;--violet-plainText-text: #531856;--violet-gradient-backgroundStart: #2C0B2E;--violet-gradient-backgroundEnd: #7B2C7F;--violet-gradient-text: #ffffff;--cardCampaignBenefit-darkSolid-background: #1F3675;--cardCampaignBenefit-darkSolid-text: #ffffff;--cardCampaignBenefit-solid-background: #1F3675;--cardCampaignBenefit-solid-text: #ffffff;--cardCampaignBenefit-light-background: #8ba1b1;--cardCampaignBenefit-light-text: #1F3675;--cardCampaignBenefit-bordered-background: #8ba1b1;--cardCampaignBenefit-bordered-border: #1F3675;--cardCampaignBenefit-bordered-text: #1F3675;--cardCampaignBenefit-plainText-text: #1F3675;--dayUse-darkSolid-background: #891540;--dayUse-darkSolid-text: #ffffff;--dayUse-solid-background: #CF2061;--dayUse-solid-text: #ffffff;--dayUse-light-background: #FBE4EC;--dayUse-light-text: #891540;--dayUse-bordered-background: #ffffff;--dayUse-bordered-border: #CF2061;--dayUse-bordered-text: #CF2061;--dayUse-plainText-text: #CF2061;--dayUse-gradient-backgroundStart: #891540;--dayUse-gradient-backgroundEnd: #CF2061;--dayUse-gradient-text: #ffffff;--ultraPremier-darkSolid-background: #382680;--ultraPremier-darkSolid-text: #e4ddff;--ultraPremier-solid-background: #704dff;--ultraPremier-solid-text: #ffffff;--ultraPremier-light-background: #e4ddff;--ultraPremier-light-text: #382680;--ultraPremier-bordered-background: #ffffff;--ultraPremier-bordered-border: #382680;--ultraPremier-bordered-text: #382680;--ultraPremier-plainText-text: #382680;--ultraPremier-gradient-backgroundStart: #382680;--ultraPremier-gradient-backgroundEnd: #704dff;--ultraPremier-gradient-text: #f0edff;--nha-darkSolid-background: #007038;--nha-darkSolid-text: #ffffff;--nha-solid-background: #28871C;--nha-solid-text: #ffffff;--nha-light-background: #e7f9f0;--nha-light-text: #28871C;--nha-bordered-background: #ffffff;--nha-bordered-border: #28871C;--nha-bordered-text: #28871C;--nha-plainText-text: #28871C;--nha-gradient-backgroundStart: #28871C;--nha-gradient-backgroundEnd: #1E874F;--nha-gradient-text: #ffffff;}</style></html>