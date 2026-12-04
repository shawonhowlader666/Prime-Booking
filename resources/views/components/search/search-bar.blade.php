<!-- Prime Booking 100% Exact Matching Search Engine Widget with Lowered Floating Capsule Tab Pod -->
<style>
    /* Slim Compact Pb Tab Buttons */
    .pb-tab-btn {
        background: transparent;
        border: none;
        outline: none;
        padding: 8px 18px;
        font-weight: 600;
        font-size: 14.5px;
        color: #475569;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
        border-bottom: 2px solid transparent;
        white-space: nowrap;
        flex-shrink: 0;
        text-decoration: none;
    }
    .pb-tab-btn.active {
        color: #2067e1;
        font-weight: 700;
        border-bottom-color: #2067e1;
    }
    .pb-tab-btn:hover:not(.active) {
        color: #1e293b;
        background-color: #f8fafc;
        border-radius: 10px;
    }

    /* Floating Capsule Tab Container (Centered) */
    .pb-tabs-wrapper {
        position: relative;
        top: 14px;
        margin: 0 auto -14px auto;
        z-index: 5;
        display: flex;
        justify-content: center;
        width: 100%;
    }
    .pb-tabs-container {
        background-color: #ffffff;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 8px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
        border: 1px solid #d5d9e0;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }
    .pb-tabs-container::-webkit-scrollbar {
        display: none;
    }

    /* Main Search Card — Pure Clean White (100% Pb Matching) */
    .pb-search-card {
        background-color: #ffffff;
        border-radius: 16px;
        padding: 24px 36px 44px 36px;
        box-shadow: 0 12px 36px rgba(0, 0, 0, 0.12);
        border: 1px solid #e2e8f0;
        position: relative;
        z-index: 1;
        text-align: left !important;
    }

    /* Input Buttons (Height: 58px) — Pure Crisp White (btn ektu sada) */
    .pb-input-btn {
        width: 100%;
        background-color: #ffffff !important;
        border: 1px solid #d5d9e0;
        border-radius: 8px;
        height: 58px;
        padding: 8px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        cursor: pointer;
        transition: all 0.2s ease;
        text-align: left;
        outline: none;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }
    .pb-input-btn:hover {
        border-color: #2067e1;
        box-shadow: 0 2px 8px rgba(32, 103, 225, 0.12);
    }
    .pb-input-btn.active-border {
        border: 2px solid #2067e1;
        box-shadow: 0 2px 10px rgba(32, 103, 225, 0.16);
    }

    .pb-nights-pill {
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        user-select: none;
    }
    @media (max-width: 768px) {
        .pb-nights-pill {
            display: none !important;
        }
    }

    .pb-recent-pill {
        background: #f0f5fc;
        border-radius: 10px;
        padding: 12px 14px;
        flex: 1;
        cursor: pointer;
        transition: background 0.15s ease;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
    }
    .pb-recent-pill:hover {
        background-color: #e2eeff;
    }

    .pb-popover-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 8px 10px;
        border-radius: 8px;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .pb-popover-item:hover {
        background-color: #f0f7ff;
    }

    .pb-stepper-btn {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        border: 1px solid #2067e1;
        background: #ffffff;
        color: #2067e1;
        font-weight: 700;
        font-size: 18px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        outline: none;
    }
    .pb-stepper-btn:hover:not(:disabled) {
        background-color: #f0f7ff;
        border-color: #1a56be;
        transform: scale(1.05);
    }
    .pb-stepper-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
        border-color: #cbd5e1;
        color: #94a3b8;
    }

    /* Pb Blue SEARCH Button */
    .pb-search-submit-btn {
        position: absolute;
        bottom: -22px;
        left: 50%;
        transform: translateX(-50%);
        background-color: #2067e1;
        color: #ffffff;
        font-weight: 700;
        font-size: 15px;
        letter-spacing: 0.8px;
        border-radius: 22px;
        height: 44px;
        width: 380px;
        max-width: 90%; 
        border: none;
        box-shadow: 0 6px 18px rgba(32, 103, 225, 0.4);
        cursor: pointer;
        z-index: 10;
        transition: all 0.2s ease;
    }
    .pb-search-submit-btn:hover {
        background-color: #1a56be;
        box-shadow: 0 8px 22px rgba(32, 103, 225, 0.55);
        transform: translateX(-50%) translateY(-2px);
    }

    /* Mobile Responsive Optimizations (< 768px) */
    @media (max-width: 768px) {
        .pb-tabs-wrapper {
            margin-left: 0 !important;
            top: 8px !important;
            margin-bottom: -8px !important;
            width: 100% !important;
            display: flex !important;
            justify-content: flex-start !important;
            padding: 0 4px !important;
        }
        .pb-tabs-container {
            width: 100% !important;
            display: flex !important;
            flex-wrap: nowrap !important;
            overflow-x: auto !important;
            border-radius: 12px !important;
            padding: 4px 6px !important;
            gap: 4px !important;
        }
        .pb-tab-btn {
            padding: 6px 10px !important;
            font-size: 12px !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
        }
        .pb-search-card {
            padding: 16px 12px 38px 12px !important;
            border-radius: 14px !important;
        }
        .pb-input-btn {
            height: 52px !important;
            padding: 8px 12px !important;
            gap: 8px !important;
        }
        .pb-search-submit-btn {
            width: calc(100% - 24px) !important;
            max-width: 100% !important;
            font-size: 14px !important;
            height: 44px !important;
            bottom: -22px !important;
        }
        #pbDestinationPopoverCard, #pbCalendarPopoverCard, #pbGuestsPopoverCard {
            left: 0 !important;
            width: 100% !important;
            max-width: calc(100vw - 20px) !important;
        }
    }
</style>

<!-- Click Outside Dismiss Overlay (Zero Blur, 100% Sharp & Clean) -->
<div id="pbSearchBackdropOverlay" style="display: none; position: fixed; inset: 0; background: transparent; z-index: 9; cursor: default;"></div>

<div id="pbSearchBarWrapper" style="max-width: 1140px; margin: 0 auto 38px auto; position: relative; z-index: 1000; text-align: left !important;">

    <!-- Top White Floating Capsule Tab Pod Container -->
    <div class="pb-tabs-wrapper">
        <div class="pb-tabs-container">
            @php
                $activeTabType = strtolower((string)request('search_type', request('type', 'hotel')));
            @endphp
            <button type="button" class="pb-tab-btn {{ in_array($activeTabType, ['hotel', 'all', '']) ? 'active' : '' }}" id="tabHotels">
                <i class="fa-solid fa-building text-primary" style="font-size: 13px;"></i> {{ __('Hotels') }}
            </button>
            <button type="button" class="pb-tab-btn {{ in_array($activeTabType, ['homes', 'home', 'apartment', 'villa']) ? 'active' : '' }}" id="tabHomes">
                <i class="fa-solid fa-house-chimney text-primary" style="font-size: 13px;"></i> {{ __('Homes & Apts') }}
            </button>
            <button type="button" class="pb-tab-btn {{ in_array($activeTabType, ['sundarban', 'sundarbans', 'sundarban_ship', 'sundarbans_ship', 'ship']) ? 'active' : '' }}" id="tabSundarbanShip">
                <i class="fa-solid fa-ship text-primary" style="font-size: 13px;"></i> {{ __('Sundarbans Ship') }}
            </button>
            <button type="button" class="pb-tab-btn {{ in_array($activeTabType, ['tanguar', 'tanguar_haor', 'tanguar_houseboat', 'houseboat']) ? 'active' : '' }}" id="tabTanguarHouseboat">
                <i class="fa-solid fa-sailboat text-primary" style="font-size: 13px;"></i> {{ __('Tanguar Haor Houseboat') }}
            </button>
            <button type="button" class="pb-tab-btn {{ in_array($activeTabType, ['homestay', 'homestays', 'home_stay']) ? 'active' : '' }}" id="tabHomeStay">
                <i class="fa-solid fa-house-user text-primary" style="font-size: 13px;"></i> {{ __('Home Stay') }}
            </button>
            <button type="button" class="pb-tab-btn {{ in_array($activeTabType, ['airport', 'transfer']) ? 'active' : '' }}" id="tabAirport">
                <i class="fa-solid fa-car text-primary" style="font-size: 13px;"></i> {{ __('Airport Transfer') }}
            </button>
        </div>
    </div>

    <!-- Main Search Card Body -->
    <div class="pb-search-card">
        
        @php
            // Dates: reject malformed or past values (old bookmarks) and keep check-out after check-in.
            $pbToday = site_today();
            $pbIsYmd = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false;
            $rawCheckIn = request('check_in');
            if (!$pbIsYmd($rawCheckIn) || $rawCheckIn < $pbToday) {
                $rawCheckIn = $pbToday;
            }
            $rawCheckOut = request('check_out');
            if (!$pbIsYmd($rawCheckOut) || $rawCheckOut <= $rawCheckIn) {
                $rawCheckOut = date('Y-m-d', strtotime($rawCheckIn . ' +1 day')); // date arithmetic only, no clock
            }
            $initNights = max(1, (int)round((strtotime($rawCheckOut) - strtotime($rawCheckIn)) / 86400));
            // "guests" in the URL is the total head count (adults + children), so adults = guests - children.
            $defaultChildren = max(0, min(10, (int)request('children', 0)));
            $defaultRooms = max(1, min(10, (int)request('rooms', 1)));
            $defaultAdults = max(1, min(30, (int)request('guests', 2 + $defaultChildren) - $defaultChildren));
            $defaultAdults = max($defaultAdults, $defaultRooms);
        @endphp

        <!-- Form 1: Standard Hotel / Homes / Long Stays Search Form -->
        <form action="{{ route('search.index') }}" method="GET" id="pbFormStandard" onsubmit="return validateAndSubmitPbSearch(event);">
            <input type="hidden" name="search_type" id="pbSearchTypeInput" value="{{ request('search_type', request('type', 'hotel')) }}">
            <input type="hidden" name="check_in" id="inputCheckIn" value="{{ $rawCheckIn }}">
            <input type="hidden" name="check_out" id="inputCheckOut" value="{{ $rawCheckOut }}">
            <input type="hidden" name="guests" id="inputGuests" value="{{ $defaultAdults }}">
            <input type="hidden" name="rooms" id="inputRooms" value="{{ $defaultRooms }}">
            <input type="hidden" name="children" id="inputChildren" value="{{ $defaultChildren }}">
            <input type="hidden" name="entire_home" id="inputEntireHome" value="{{ request('entire_home', 0) }}">
                
                <!-- Row 1: Destination Input Button Box (Pb 1:1 Clean Parity) -->
                <div id="pbDestinationRowWrapper" style="margin-top: 14px; margin-bottom: 22px; position: relative; z-index: 10000;">
                    <div class="pb-input-btn active-border" id="pbDestinationBoxTrigger">
                        <i class="fa-solid fa-magnifying-glass" style="font-size: 1.3rem; color: #64748b;"></i>
                        <div style="width: 100%; display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                            <input type="text" id="pbDestinationInput" name="destination" style="width: 100%; border: none; outline: none; background: transparent; font-size: 16px; font-weight: 600; color: #1e293b;" placeholder="{{ __('Enter a destination or property') }}" value="{{ request('destination', '') }}" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false">
                            <input type="hidden" name="lat" id="homeGpsLatInput" value="{{ request('lat') }}">
                            <input type="hidden" name="lng" id="homeGpsLngInput" value="{{ request('lng') }}">
                            <i class="fa-solid fa-circle-xmark text-secondary" id="pbClearDestinationBtn" style="cursor: pointer; font-size: 1.1rem; display: {{ request('destination') ? 'inline-block' : 'none' }};" title="Clear destination"></i>
                            {{-- Nearby: one tap searches hotels around the user's GPS position --}}
                            <button type="button" id="pbNearbyBtn" onclick="useHomeCurrentLocation(event)" title="{{ __('Hotels near me') }}" aria-label="{{ __('Hotels near me') }}"
                                    style="flex-shrink: 0; display: inline-flex; align-items: center; gap: 6px; border: 1px solid {{ request('lat') ? '#2067e1' : '#cbd5e1' }}; background: {{ request('lat') ? '#e9f2ff' : '#ffffff' }}; color: #2067e1; border-radius: 20px; padding: 5px 12px; font-size: 12.5px; font-weight: 700; cursor: pointer; white-space: nowrap;">
                                <i id="pbNearbyIcon" class="fa-solid fa-location-crosshairs"></i><span class="pb-nearby-label">{{ __('Nearby') }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Destination Autocomplete Popover Card — Pb 1:1 Exact Parity (100% Full Width) -->
                    <div id="pbDestinationPopoverCard" style="display: none; position: absolute; top: 68px; left: 0; right: 0; width: 100%; background: #ffffff; border-radius: 12px; box-shadow: 0 12px 36px rgba(0, 0, 0, 0.16); padding: 0; z-index: 10001; border: 1px solid #e2e8f0; text-align: left !important;">
                        <!-- Pb Speech/SMS Bubble Pointer Notch -->
                        <div style="position: absolute; top: -8px; left: 36px; width: 14px; height: 14px; background: #ffffff; transform: rotate(45deg); border-top: 1px solid #e2e8f0; border-left: 1px solid #e2e8f0; z-index: 10002;"></div>
                        <!-- DEFAULT STATE: Smart Popover — localStorage pills + DB city grid + "Book another place" CTA -->
                        <div id="pbStaticSearchSuggestions" style="text-align: left !important;">

                            <!-- ⓪ Pb 1:1 GPS Current Location Direct Pick Item -->
                            <div onclick="useHomeCurrentLocation(event)" class="pb-popover-item" style="padding: 14px 28px 10px; cursor: pointer; display: flex; align-items: center; gap: 14px; border-bottom: 1px solid #f1f5f9; transition: background 0.12s ease;" onmouseover="this.style.background='#f0f7ff'" onmouseout="this.style.background='transparent'">
                                <div style="width: 38px; height: 38px; border-radius: 50%; background: #e0edff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <i class="fa-solid fa-location-crosshairs text-primary" style="font-size: 17px;"></i>
                                </div>
                                <div style="flex: 1; text-align: left;">
                                    <div style="font-size: 14.5px; font-weight: 700; color: #1e293b; line-height: 1.25;">Near My Current Location</div>
                                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">Find stays around your real-time GPS location</div>
                                </div>
                                <span style="font-size: 11px; font-weight: 700; color: #2067e1; background: #eef5ff; padding: 3px 8px; border-radius: 6px;">GPS</span>
                            </div>

                            <!-- ① Recent Search Pills — hydrated from localStorage by JS -->
                            <div id="pbRecentSearchSection" style="padding: 16px 28px 0; display: none;">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                                    <span style="font-size: 13px; font-weight: 600; color: #64748b;">Recent searches</span>
                                    <button type="button" onclick="pbClearRecentSearches(event)" style="border: none; background: transparent; font-size: 11.5px; color: #ef4444; cursor: pointer; font-weight: 600;">
                                        <i class="fa-regular fa-trash-can me-1"></i> Clear
                                    </button>
                                </div>
                                <div id="pbRecentSearchPills" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;"></div>
                            </div>

                            <!-- ② Destinations Grid — 2 column (BD left + International right) -->
                            <div id="pbDestinationsGrid" style="padding: 20px 28px; text-align: left !important;">

                                <!-- Left: Destinations in Bangladesh (loaded from API / fallback static) -->
                                <div style="display: grid; grid-template-columns: 1.25fr 1fr; gap: 24px;">

                                    <div style="border-right: 1px solid #edf2f7; padding-right: 20px;">
                                        <div style="font-size: 13px; font-weight: 500; color: #64748b; margin-bottom: 14px;">Destinations in Bangladesh</div>
                                        <div id="pbBdCitiesGrid" style="display: grid; grid-template-columns: 1fr 1fr; row-gap: 14px; column-gap: 16px;">
                                            @php
                                            // 100% Real Live Database Cities & Counts (Zero Hardcoded Mock Data)
                                            $allDbCities = \Illuminate\Support\Facades\Cache::remember('home_real_db_cities_v10', 60, function() {
                                                return \App\Models\Property::active()
                                                    ->select('city')
                                                    ->selectRaw('COUNT(*) as count')
                                                    ->selectRaw('MIN(primary_image) as img')
                                                    ->whereNotNull('city')
                                                    ->where('city', '!=', '')
                                                    ->groupBy('city')
                                                    ->orderByDesc('count')
                                                    ->get()
                                                    ->map(function($r) {
                                                        $rawImg = $r->img ? trim($r->img) : null;
                                                        if (!$rawImg) {
                                                            $img = asset('images/placeholder-hotel.svg');
                                                        } elseif (str_starts_with($rawImg, 'http')) {
                                                            $img = $rawImg;
                                                        } elseif (str_starts_with(ltrim($rawImg, '/'), 'storage/')) {
                                                            $img = asset(ltrim($rawImg, '/'));
                                                        } else {
                                                            $img = asset('storage/' . ltrim($rawImg, '/'));
                                                        }
                                                        return ['name' => $r->city, 'img' => $img, 'count' => (int)$r->count];
                                                    })
                                                    ->toArray();
                                            });

                                            // Bangladesh cities only: the place registry says which names are abroad.
                                            $geo = app(\App\Services\Geo\BangladeshLocationService::class);
                                            $bdDbCities = array_values(array_filter($allDbCities, fn($c) => ($geo->placeInfo($c['name'])['group'] ?? null) !== 'international'));

                                            $liveBdCities = array_slice($bdDbCities, 0, 6);
                                            $remainingBdCities = array_slice($bdDbCities, 6);

                                            // Few cities listed yet: suggest the registry's popular destinations with their
                                            // real property counts (0 until a property there is listed). No invented numbers.
                                            $fallbackNature = [];
                                            if (count($remainingBdCities) === 0) {
                                                $listedCounts = [];
                                                foreach ($allDbCities as $c) { $listedCounts[mb_strtolower($c['name'])] = $c['count']; }
                                                $shown = array_map(fn($c) => mb_strtolower($c['name']), $liveBdCities);
                                                foreach ($geo->loadData()['tourist_spots'] ?? [] as $spot) {
                                                    if (empty($spot['is_popular']) || in_array(mb_strtolower($spot['name']), $shown, true)) { continue; }
                                                    $fallbackNature[] = ['name' => $spot['name'], 'count' => $listedCounts[mb_strtolower($spot['name'])] ?? 0];
                                                    if (count($fallbackNature) === 6) { break; }
                                                }
                                            }
                                            $allLiveCitiesForJs = array_map(function($c) {
                                                return [
                                                    'city' => $c['name'],
                                                    'country' => 'Bangladesh',
                                                    'type' => 'City'
                                                ];
                                            }, $bdDbCities);
                                            @endphp
                                            @foreach($liveBdCities as $c)
                                            <div data-destination="{{ $c['name'] }}" onclick="selectDestination(this.getAttribute('data-destination'))" class="pb-popover-item" style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 6px 8px; border-radius: 6px; transition: background 0.15s ease;" onmouseover="this.style.background='#f0f7ff'" onmouseout="this.style.background='transparent'">
                                                <img src="{{ $c['img'] }}" style="width: 42px; height: 42px; border-radius: 8px; object-fit: cover; flex-shrink: 0;" loading="lazy" alt="{{ $c['name'] }}">
                                                <div style="font-size: 13.5px; color: #1e293b; line-height: 1.25;"><span style="font-weight: 700;">{{ $c['name'] }}</span> <span style="font-weight: 400; color: #64748b; font-size: 12.5px;">({{ $c['count'] }})</span></div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <!-- Right Column: 100% Bangladesh Scenic & Hill Escapes -->
                                    <div style="display: flex; flex-direction: column; justify-content: space-between;">
                                        <div>
                                            <div style="font-size: 13px; font-weight: 500; color: #64748b; margin-bottom: 12px;">Scenic Hill &amp; Nature Escapes</div>
                                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                                @if(count($remainingBdCities) > 0)
                                                    @foreach($remainingBdCities as $rem)
                                                    <div data-destination="{{ $rem['name'] }}" onclick="selectDestination(this.getAttribute('data-destination'))" class="pb-popover-item" style="cursor: pointer; padding: 6px 8px; border-radius: 6px; transition: background 0.15s ease;" onmouseover="this.style.background='#f0f7ff'" onmouseout="this.style.background='transparent'">
                                                        <div style="font-size: 13.5px; color: #1e293b; line-height: 1.25;"><span style="font-weight: 700;">{{ $rem['name'] }}</span> <span style="color: #64748b; font-weight: 400; font-size: 12.5px;">({{ number_format($rem['count']) }})</span></div>
                                                        <div style="font-size: 11px; color: #78716c; margin-top: 1px;">{{ $geo->placeLabel($rem['name']) ?? 'Bangladesh' }}</div>
                                                    </div>
                                                    @endforeach
                                                @else
                                                    @foreach($fallbackNature as $fn)
                                                    <div data-destination="{{ $fn['name'] }}" onclick="selectDestination(this.getAttribute('data-destination'))" class="pb-popover-item" style="cursor: pointer; padding: 6px 8px; border-radius: 6px; transition: background 0.15s ease;" onmouseover="this.style.background='#f0f7ff'" onmouseout="this.style.background='transparent'">
                                                        <div style="font-size: 13.5px; color: #1e293b; line-height: 1.25;"><span style="font-weight: 700;">{{ $fn['name'] }}</span> <span style="color: #64748b; font-weight: 400; font-size: 12.5px;">({{ number_format($fn['count']) }})</span></div>
                                                        <div style="font-size: 11px; color: #78716c; margin-top: 1px;">{{ $geo->placeLabel($fn['name']) ?? 'Bangladesh' }}</div>
                                                    </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                        </div>
                                        <div style="text-align: right; margin-top: 12px;">
                                            <a href="{{ route('search.index') }}" style="font-size: 12.5px; font-weight: 600; color: #2067e1; text-decoration: none;">View all stays <i class="fa-solid fa-chevron-right" style="font-size: 10px;"></i></a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ③ "Book another place to stay" CTA — Pb Exact (shown if prior search in localStorage) -->
                            <div id="pbBookAnotherCta" style="display: none; border-top: 1px solid #f1f5f9; padding: 14px 28px; cursor: pointer; transition: background 0.15s;" onmouseover="this.style.background='#f5f8ff'" onmouseout="this.style.background='transparent'">
                                <div style="font-size: 13.5px; font-weight: 700; color: #1e293b; margin-bottom: 2px;">Book another place to stay</div>
                                <div style="font-size: 12px; color: #64748b; margin-bottom: 6px;">We have unlocked the best deals with Trip Savings</div>
                                <div id="pbBookAnotherDetails" style="font-size: 12px; color: #2067e1; font-weight: 600;">
                                    <i class="fa-regular fa-calendar" style="margin-right: 4px;"></i>
                                    <span id="pbBookAnotherDates"></span> &bull; <span id="pbBookAnotherGuests"></span>
                                    <i class="fa-solid fa-arrow-up-right-from-square" style="margin-left: 6px; font-size: 10px;"></i>
                                </div>
                            </div>

                        </div>

                        <!-- LIVE TYPING STATE: Shown when user types -->
                        <div id="pbLiveSearchResultsContainer" style="display: none; max-height: 480px; overflow-y: auto; padding: 6px 0;"></div>

                    </div>

                </div>

            <!-- Row 2: Split Columns with 2 SEPARATE DATE BUTTONS & CONNECTING NIGHTS PILL -->
            <div class="row g-3" style="margin-bottom: 22px; position: relative;">
                
                <!-- Box 1: Date Pickers Container -->
                <div class="col-md-7" style="position: relative;">
                    <div style="display: flex; gap: 10px; width: 100%; position: relative; align-items: center;">
                        
                        <!-- Separate Button 1: Check-in Date Button -->
                        <button type="button" class="pb-input-btn" id="btnCheckInDate" style="flex: 1; min-width: 0;">
                            <i class="fa-solid fa-calendar-days" style="font-size: 1.25rem; color: #2067e1; flex-shrink: 0;"></i>
                            <div style="overflow: hidden; text-align: left;">
                                <span id="displayCheckInDate" style="font-weight: 700; color: #1e293b; display: block; font-size: 15px; line-height: 1.2; white-space: nowrap; text-overflow: ellipsis;">{{ date('j M Y', strtotime($rawCheckIn)) }}</span>
                                <small id="displayCheckInDay" style="color: #64748b; font-size: 12px;">{{ date('l', strtotime($rawCheckIn)) }}</small>
                            </div>
                        </button>

                        <!-- Pb Central Connecting Floating Nights Pill -->
                        <div class="pb-nights-pill" id="pbNightsPill" style="position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); z-index: 5; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 20px; padding: 4px 10px; display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 700; color: #1e293b; box-shadow: 0 2px 8px rgba(0,0,0,0.08); pointer-events: none; white-space: nowrap;">
                            <i class="fa-regular fa-moon" style="color: #2067e1; font-size: 11px;"></i>
                            <span id="pbNightsCount">{{ $initNights }} {{ $initNights === 1 ? 'night' : 'nights' }}</span>
                        </div>

                        <!-- Separate Button 2: Check-out Date Button -->
                        <button type="button" class="pb-input-btn" id="btnCheckOutDate" style="flex: 1; min-width: 0;">
                            <i class="fa-solid fa-calendar-days" style="font-size: 1.25rem; color: #2067e1; flex-shrink: 0;"></i>
                            <div style="overflow: hidden; text-align: left;">
                                <span id="displayCheckOutDate" style="font-weight: 700; color: #1e293b; display: block; font-size: 15px; line-height: 1.2; white-space: nowrap; text-overflow: ellipsis;">{{ date('j M Y', strtotime($rawCheckOut)) }}</span>
                                <small id="displayCheckOutDay" style="color: #64748b; font-size: 12px;">{{ date('l', strtotime($rawCheckOut)) }}</small>
                            </div>
                        </button>

                    </div>

                    <!-- Dual Month Interactive Calendar Popover Card (Anchored 6px below date buttons) -->
                    <div id="pbCalendarPopoverCard" style="display: none; position: absolute; top: 68px; left: 0; width: 680px; max-width: 94vw; background: #ffffff !important; opacity: 1 !important; border-radius: 16px; box-shadow: 0 14px 40px rgba(0,0,0,0.22); padding: 24px; z-index: 99999; border: 1px solid #e2e8f0;">
                        <!-- Dynamic Triangle Notch (Pb SMS/Speech Bubble Notch) -->
                        <div id="calendarPointerTriangle" style="position: absolute; top: -8px; left: 60px; width: 14px; height: 14px; background: #ffffff; transform: rotate(45deg); border-top: 1px solid #e2e8f0; border-left: 1px solid #e2e8f0; z-index: 100000; transition: left 0.2s ease;"></div>

                        <!-- Top Tabs: Calendar | I'm flexible (Pb Screenshot Parity) -->
                        <div style="display: flex; gap: 32px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 20px;">
                            <button type="button" id="tabCalendarMode" onclick="switchCalendarTab('calendar')" style="background: transparent; border: none; color: #2067e1; font-weight: 700; font-size: 15px; border-bottom: 3px solid #2067e1; padding-bottom: 10px; cursor: pointer; transition: all 0.15s ease;">{{ __('Calendar') }}</button>
                            <button type="button" id="tabFlexibleMode" onclick="switchCalendarTab('flexible')" style="background: transparent; border: none; color: #64748b; font-weight: 600; font-size: 15px; border-bottom: 3px solid transparent; padding-bottom: 10px; cursor: pointer; transition: all 0.15s ease;">{{ __("I'm flexible") }}</button>
                        </div>

                        <!-- View 1: Calendar Dual Month Grid -->
                        <div id="calendarModeView">
                            <!-- Navigation Header -->
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                                <button type="button" id="btnPrevMonth" onclick="prevCalendarMonth()" style="border: none; background: transparent; color: #64748b; font-size: 1.1rem; cursor: pointer; padding: 4px 10px;"><i class="fa-solid fa-chevron-left"></i></button>
                                <div style="display: flex; width: 90%; justify-content: space-around;" id="pbCalendarNavTitle">
                                    <!-- Dynamic Month Titles -->
                                </div>
                                <button type="button" id="btnNextMonth" onclick="nextCalendarMonth()" style="border: none; background: transparent; color: #64748b; font-size: 1.1rem; cursor: pointer; padding: 4px 10px;"><i class="fa-solid fa-chevron-right"></i></button>
                            </div>

                            <!-- Calendar Dynamic Grid Section -->
                            <div style="display: flex; gap: 32px;" id="pbCalendarDynamicGrid">
                                <!-- Dynamically generated via renderPbDynamicCalendar() -->
                            </div>
                        </div>

                        <!-- View 2: I'm flexible View (Pb Screenshot 1:1 Parity) -->
                        <div id="flexibleModeView" style="display: none; text-align: left !important;">
                            <!-- Section 1: How long do you want to stay? -->
                            <div style="margin-bottom: 24px;">
                                <h6 style="font-weight: 700; color: #1e293b; font-size: 16px; margin-bottom: 14px;">{{ __('How long do you want to stay?') }}</h6>
                                <div style="display: flex; gap: 10px;" id="flexibleStayLengthOptions">
                                    <button type="button" class="flexible-stay-btn" data-days="3" onclick="setFlexibleStayLength(3, this)" style="border-radius: 24px; padding: 7px 20px; font-size: 13.5px; font-weight: 600; border: 1px solid #cbd5e1; background: #ffffff; color: #1e293b; cursor: pointer; transition: all 0.15s ease;">
                                        3 nights
                                    </button>
                                    <button type="button" class="flexible-stay-btn active" data-days="7" onclick="setFlexibleStayLength(7, this)" style="border-radius: 24px; padding: 7px 20px; font-size: 13.5px; font-weight: 700; border: 2px solid #2067e1; background: #ffffff; color: #2067e1; cursor: pointer; transition: all 0.15s ease;">
                                        1 week
                                    </button>
                                    <button type="button" class="flexible-stay-btn" data-days="30" onclick="setFlexibleStayLength(30, this)" style="border-radius: 24px; padding: 7px 20px; font-size: 13.5px; font-weight: 600; border: 1px solid #cbd5e1; background: #ffffff; color: #1e293b; cursor: pointer; transition: all 0.15s ease;">
                                        1 month
                                    </button>
                                </div>
                            </div>

                            <!-- Section 2: When do you want to travel? -->
                            <div style="margin-bottom: 26px;">
                                <div style="margin-bottom: 12px;">
                                    <h6 style="font-weight: 700; color: #1e293b; font-size: 16px; margin-bottom: 2px;">{{ __('When do you want to travel?') }}</h6>
                                    <small style="color: #64748b; font-size: 12.5px;">{{ __('Select your preferred month') }}</small>
                                </div>
                                
                                <!-- Horizontal Scrollable Month Cards with Floating Circular Arrow -->
                                <div style="position: relative; display: flex; align-items: center;">
                                    <div id="flexibleMonthsContainer" style="display: flex; gap: 12px; overflow-x: auto; scroll-behavior: smooth; padding: 4px 2px; width: 100%; -ms-overflow-style: none; scrollbar-width: none;">
                                        <!-- Dynamically populated via renderFlexibleMonths() -->
                                    </div>
                                    <!-- Floating Circular Arrow Right -->
                                    <button type="button" id="btnFlexibleMonthNext" onclick="scrollFlexibleMonths(1)" style="position: absolute; right: -8px; width: 34px; height: 34px; border-radius: 50%; background: #ffffff; border: 1px solid #cbd5e1; box-shadow: 0 4px 12px rgba(0,0,0,0.12); display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 5; color: #1e293b; font-size: 13px;" title="Next months">
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Bottom Actions: Clear & Select -->
                            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 16px; border-top: 1px solid #f1f5f9; padding-top: 16px;">
                                <button type="button" onclick="clearFlexibleSelection()" style="background: transparent; border: none; color: #2067e1; font-weight: 700; font-size: 14px; cursor: pointer; padding: 6px 14px;">
                                    {{ __('Clear') }}
                                </button>
                                <button type="button" onclick="applyFlexibleSelection()" style="background: #2067e1; border: none; color: #ffffff; border-radius: 24px; padding: 8px 26px; font-weight: 700; font-size: 14px; cursor: pointer; box-shadow: 0 4px 12px rgba(32, 103, 225, 0.3);">
                                    {{ __('Select') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Box 2: Guests & Rooms Separate Button Container -->
                <div class="col-md-5" style="position: relative;">
                    <button type="button" class="pb-input-btn" id="pbGuestBoxTrigger">
                        <i class="fa-solid fa-user-group" style="font-size: 1.25rem; color: #2067e1; flex-shrink: 0;"></i>
                        <div style="display: flex; align-items: center; justify-content: space-between; width: 100%; text-align: left;">
                            <div>
                                <span style="font-weight: 700; color: #1e293b; display: block; font-size: 15px; line-height: 1.2;" id="displayAdultsCount">{{ $defaultAdults }} {{ $defaultAdults === 1 ? 'adult' : 'adults' }}{{ $defaultChildren > 0 ? ', ' . $defaultChildren . ($defaultChildren === 1 ? ' child' : ' children') : '' }}</span>
                                <small style="color: #64748b; font-size: 12px;" id="displayRoomsCount">{{ $defaultRooms }} {{ $defaultRooms > 1 ? 'rooms' : 'room' }}</small>
                            </div>
                            <i class="fa-solid fa-chevron-down" style="color: #94a3b8; font-size: 0.8rem;"></i>
                        </div>
                    </button>

                    <!-- Interactive Occupancy Stepper Popover Card (Anchored 6px below guest button) -->
                    <div id="pbGuestsPopoverCard" style="display: none; position: absolute; top: 68px; right: 0; width: 320px; background: #ffffff; border-radius: 12px; box-shadow: 0 14px 36px rgba(0,0,0,0.22); padding: 22px; z-index: 99999; border: 1px solid #e2e8f0;">
                        <!-- Triangle Notch (Pb SMS/Speech Bubble Notch) -->
                        <div style="position: absolute; top: -8px; right: 28px; width: 14px; height: 14px; background: #ffffff; transform: rotate(45deg); border-top: 1px solid #e2e8f0; border-left: 1px solid #e2e8f0; z-index: 100000;"></div>

                        <!-- Item 1: Rooms -->
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; position: relative;">
                            <div>
                                <span style="font-weight: 700; color: #1e293b; font-size: 15px; display: block;">{{ __('Rooms') }}</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 14px;">
                                <button type="button" class="pb-stepper-btn" id="btnMinusRoom" {{ $defaultRooms <= 1 ? 'disabled' : '' }}>-</button>
                                <span style="font-weight: 700; font-size: 16px; color: #1e293b; width: 16px; text-align: center;" id="valRooms">{{ $defaultRooms }}</span>
                                <button type="button" class="pb-stepper-btn" id="btnPlusRoom">+</button>
                            </div>

                            <!-- Pb Tooltip Callout next to Room row (Image 5 Exact Parity) -->
                            <div class="d-none d-lg-block" style="position: absolute; left: calc(100% + 14px); top: 0; width: 220px; background: #1e293b; color: #ffffff; padding: 11px 14px; border-radius: 6px; font-size: 12px; line-height: 1.35; font-weight: 500; box-shadow: 0 4px 14px rgba(0,0,0,0.25); z-index: 100001; pointer-events: none; text-align: left;">
                                <div style="position: absolute; left: -5px; top: 14px; width: 10px; height: 10px; background: #1e293b; transform: rotate(45deg);"></div>
                                Search for 1 room to see all multi-bedroom properties that can fit your entire group
                            </div>
                        </div>

                        <!-- Item 2: Adults -->
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px;">
                            <div>
                                <span style="font-weight: 700; color: #1e293b; font-size: 15px; display: block;">{{ __('Adults') }}</span>
                                <small style="color: #64748b; font-size: 12px;">{{ __('Ages 18 or above') }}</small>
                            </div>
                            <div style="display: flex; align-items: center; gap: 14px;">
                                <button type="button" class="pb-stepper-btn" id="btnMinusAdult" {{ $defaultAdults <= 1 ? 'disabled' : '' }}>-</button>
                                <span style="font-weight: 700; font-size: 16px; color: #1e293b; width: 16px; text-align: center;" id="valAdults">{{ $defaultAdults }}</span>
                                <button type="button" class="pb-stepper-btn" id="btnPlusAdult">+</button>
                            </div>
                        </div>

                        <!-- Item 3: Children -->
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <div>
                                <span style="font-weight: 700; color: #1e293b; font-size: 15px; display: block;">{{ __('Children') }}</span>
                                <small style="color: #64748b; font-size: 12px;">{{ __('Ages 0-17') }}</small>
                            </div>
                            <div style="display: flex; align-items: center; gap: 14px;">
                                <button type="button" class="pb-stepper-btn" id="btnMinusChild" {{ $defaultChildren <= 0 ? 'disabled' : '' }}>-</button>
                                <span style="font-weight: 700; font-size: 16px; color: #1e293b; width: 16px; text-align: center;" id="valChildren">{{ $defaultChildren }}</span>
                                <button type="button" class="pb-stepper-btn" id="btnPlusChild">+</button>
                            </div>
                        </div>

                        <!-- Dynamic Child Age Selector -->
                        <div id="childAgeContainer" style="display: none; margin-top: 16px; border-top: 1px solid #f1f5f9; padding-top: 12px;"></div>

                        <!-- Bottom Done / Confirm Button -->
                        <div style="margin-top: 20px; border-top: 1px solid #f1f5f9; padding-top: 14px; text-align: right;">
                            <button type="button" class="btn btn-primary btn-sm px-4 fw-bold" onclick="hideAllSearchPopovers()" style="border-radius: 8px; font-size: 13px; background: #2067e1; border: none; height: 36px; padding-left: 20px; padding-right: 20px;">
                                {{ __('Done') }}
                            </button>
                        </div>

                    </div>
                </div>

            </div>

            <!-- Row 3: Pb Checkbox (Exact 1:1 Parity) -->
            <div style="display: flex; align-items: center; margin-left: 2px; margin-top: 10px; margin-bottom: 22px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" id="entireHomesPbMatchExact100" {{ request('entire_home') ? 'checked' : '' }} onchange="document.getElementById('inputEntireHome').value = this.checked ? 1 : 0;" style="width: 18px; height: 18px; border: 1px solid #94a3b8; border-radius: 4px; cursor: pointer; accent-color: #2067e1;">
                    <label for="entireHomesPbMatchExact100" style="font-size: 13.5px; color: #475569; font-weight: 400; cursor: pointer; margin: 0; user-select: none;">
                        {{ __('Show me only entire homes and apartments') }}
                    </label>
                </div>
            </div>

            <!-- Row 4: Pb Blue SEARCH Button -->
            <button type="submit" class="pb-search-submit-btn">
                <i class="fa-solid fa-magnifying-glass" style="margin-right: 8px;"></i> SEARCH
            </button>

        </form>

        <!-- Form 2: Dedicated Airport Transfer Search Form (Exact Screenshot 4 Parity) -->
        <form action="{{ route('services') }}" method="GET" id="pbFormAirport" style="display: none;" onsubmit="return validateAndSubmitPbTransfer(event);">
            <input type="hidden" name="type" value="transfer">

            <!-- Sub Toggle Pills: From Airport | To Airport -->
            <div style="display: flex; gap: 12px; margin-top: 10px; margin-bottom: 20px;">
                <button type="button" class="btn rounded-pill px-4 py-1.5 fw-bold" id="btnFromAirport" style="border: 2px solid #2067e1; color: #2067e1; background-color: #ffffff; font-size: 13px;">
                    From airport
                </button>
                <button type="button" class="btn rounded-pill px-4 py-1.5 fw-bold" id="btnToAirport" style="border: 1px solid #cbd5e1; color: #64748b; background-color: #ffffff; font-size: 13px;">
                    To airport
                </button>
            </div>

            <!-- Row 1: Pick-up airport + High Priority Overlapping Swap Icon + Destination location -->
            <div style="display: flex; align-items: center; gap: 2px; margin-bottom: 18px; position: relative;">
                <!-- Left: Pick-up airport (Full Rounded Border Radius) -->
                <div class="pb-input-btn" style="flex: 1; border-radius: 10px;">
                    <i class="fa-solid fa-plane-arrival" style="font-size: 1.2rem; color: #2067e1;"></i>
                    <input type="text" id="pbPickupInput" name="pickup" style="width: 100%; border: none; outline: none; background: transparent; font-size: 14px; font-weight: 500; color: #1e293b;" placeholder="Pick-up airport (e.g. Hazrat Shahjalal International)">
                </div>

                <!-- Center Swap Button ⇄ (High Priority z-index: 10, Floating Center) -->
                <button type="button" id="pbSwapBtn" style="width: 38px; height: 38px; border-radius: 10px; border: 1px solid #cbd5e1; background: #ffffff; color: #2067e1; font-weight: 700; font-size: 14px; cursor: pointer; flex-shrink: 0; display: flex; align-items: center; justify-content: center; position: relative; z-index: 10; margin-left: -20px; margin-right: -20px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12); transition: all 0.2s ease;" title="Swap Pick-up and Destination">
                    <i class="fa-solid fa-arrow-right-arrow-left"></i>
                </button>

                <!-- Right: Destination location (Full Rounded Border Radius) -->
                <div class="pb-input-btn" style="flex: 1; border-radius: 10px;">
                    <i class="fa-solid fa-location-dot" style="font-size: 1.2rem; color: #2067e1;"></i>
                    <input type="text" id="pbDropoffInput" name="dropoff" style="width: 100%; border: none; outline: none; background: transparent; font-size: 14px; font-weight: 500; color: #1e293b;" placeholder="Destination location or hotel name">
                </div>
            </div>

            <!-- Row 2: Pick-up date & time + Passenger counter -->
            <div style="display: flex; gap: 16px; margin-bottom: 24px;">
                <!-- Left: Date & Time -->
                <div class="pb-input-btn" style="flex: 1;">
                    <i class="fa-solid fa-calendar-days" style="font-size: 1.2rem; color: #64748b;"></i>
                    <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                        <div>
                            <span style="font-weight: 700; color: #1e293b; display: block; font-size: 13px; line-height: 1.2;">{{ __('Pick-up date') }}</span>
                            <small style="color: #64748b; font-size: 11px;">{{ date('j M Y') }}</small>
                        </div>
                        <div style="border-left: 1px solid #cbd5e1; padding-left: 12px;">
                            <span style="font-weight: 700; color: #1e293b; display: block; font-size: 13px; line-height: 1.2;"><i class="fa-regular fa-clock me-1"></i> {{ date('g:i A', strtotime('+2 hours')) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Right: Passenger Counter -->
                <div class="pb-input-btn" style="flex: 1;">
                    <i class="fa-solid fa-user-group" style="font-size: 1.2rem; color: #64748b;"></i>
                    <div>
                        <span style="font-weight: 700; color: #1e293b; display: block; font-size: 14px; line-height: 1.2;">1 passenger</span>
                    </div>
                </div>
            </div>

            <!-- Row 3: Blue SEARCH button -->
            <button type="submit" class="pb-search-submit-btn">
                Search
            </button>
        </form>

    </div>
    </div>

</div>

<!-- Vanilla JS Handlers for Focus Dark Blur Overlay & All Popovers -->
<script>

// ════════════════════════════════════════════════════════════════
// PB_SEARCH_HISTORY — localStorage-based recent search engine
// Stores up to 5 recent searches per browser (no server needed)
// ════════════════════════════════════════════════════════════════
const PB_SEARCH_KEY = 'pb_recent_searches_v2';
const PB_MAX_HISTORY = 5;
const PB_MAX_ROOMS = 10;     // matches SearchRequest rooms max
const PB_MAX_ADULTS = 30;
const PB_MAX_CHILDREN = 10;

// HTML-escape any text placed into innerHTML / attributes (destinations come from users + API).
function pbEsc(v) {
    return String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

// Local-time date helpers: "YYYY-MM-DD" must never be parsed as UTC (shifts the day in BD/UTC+6).
function pbParseYmd(s) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '');
    return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
}
function pbYmd(d) {
    const p = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}
function pbTodayYmd() { return pbYmd(new Date()); }

function pbGetRecentSearches() {
    try {
        const list = JSON.parse(localStorage.getItem(PB_SEARCH_KEY) || '[]');
        return Array.isArray(list) ? list.filter(s => s && typeof s.destination === 'string' && s.destination) : [];
    } catch(e) { return []; }
}

function pbSaveSearch(destination, checkIn, checkOut, guests) {
    destination = String(destination || '').trim();
    if (!destination) return;
    try {
        let searches = pbGetRecentSearches();
        // Remove duplicate (case-insensitive)
        searches = searches.filter(s => s.destination.toLowerCase() !== destination.toLowerCase());
        // Prepend new
        searches.unshift({ destination, checkIn, checkOut, guests, ts: Date.now() });
        // Keep only latest 5
        searches = searches.slice(0, PB_MAX_HISTORY);
        localStorage.setItem(PB_SEARCH_KEY, JSON.stringify(searches));
    } catch(e) {}
}

function pbFormatDate(dateStr) {
    if (!dateStr) return '';
    try {
        const d = pbParseYmd(dateStr);
        if (!d) return dateStr;
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear()}`;
    } catch(e) { return dateStr; }
}

// Hydrate recent pills + "Book another place" CTA from localStorage
function pbHydrateRecentSearches() {
    const searches = pbGetRecentSearches();
    const section  = document.getElementById('pbRecentSearchSection');
    const pillsEl  = document.getElementById('pbRecentSearchPills');
    const ctaEl    = document.getElementById('pbBookAnotherCta');

    if (!pillsEl || !section) return;

    if (searches.length === 0) {
        section.style.display = 'none';
        if (ctaEl) ctaEl.style.display = 'none';
        return;
    }

    // Show recent pills (up to 3)
    const recent3 = searches.slice(0, 3);
    pillsEl.innerHTML = recent3.map(s => {
        const dateRange = (s.checkIn && s.checkOut)
            ? `${pbFormatDate(s.checkIn)} - ${pbFormatDate(s.checkOut)}`
            : 'Flexible dates';
        const guestText = s.guests ? `<i class="fa-solid fa-user" style="font-size: 10px;"></i> ${pbEsc(s.guests)}` : '';
        return `
            <div data-destination="${pbEsc(s.destination)}" onclick="selectDestination(this.dataset.destination)"
                 style="background: #f0f5fc; border-radius: 8px; padding: 10px 12px; cursor: pointer; transition: background 0.15s ease;"
                 onmouseover="this.style.background='#e2eeff'" onmouseout="this.style.background='#f0f5fc'">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 4px;">
                    <span style="font-weight: 700; color: #1e293b; font-size: 13px; line-height: 1.25;
                                 display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                        ${pbEsc(s.destination)}
                    </span>
                    <span style="font-size: 11.5px; color: #64748b; flex-shrink: 0;">${guestText}</span>
                </div>
                <div style="font-size: 11.5px; color: #64748b; margin-top: 3px;">${dateRange}</div>
            </div>`;
    }).join('');

    section.style.display = 'block';

    // "Book another place to stay" CTA — show if there's at least 1 prior search
    if (ctaEl && searches.length > 0) {
        const last = searches[0];
        const datesEl   = document.getElementById('pbBookAnotherDates');
        const guestsEl  = document.getElementById('pbBookAnotherGuests');
        if (datesEl && last.checkIn && last.checkOut) {
            datesEl.textContent = `${pbFormatDate(last.checkIn)} - ${pbFormatDate(last.checkOut)}`;
        }
        if (guestsEl && last.guests) {
            guestsEl.textContent = `${last.guests} Adult${last.guests > 1 ? 's' : ''}`;
        }
        ctaEl.onclick = () => selectDestination(last.destination || '');
        ctaEl.style.display = 'block';
    }
}

// Clear recent searches from localStorage and refresh UI
window.pbClearRecentSearches = function(e) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    try {
        localStorage.removeItem(PB_SEARCH_KEY);
    } catch(err) {}
    pbHydrateRecentSearches();
};

// ════════════════════════════════════════════════════════════════
// selectDestination — Called when user clicks any suggestion
// Saves to history + logs to server + fills input
// ════════════════════════════════════════════════════════════════
function selectDestination(name) {
    if (!name) return;
    const input    = document.getElementById('pbDestinationInput');
    const popover  = document.getElementById('pbDestinationPopoverCard');
    const backdrop = document.getElementById('pbSearchBackdropOverlay');
    const clearBtn = document.getElementById('pbClearDestinationBtn');

    if (input) {
        input.value = name;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
    // A picked place replaces any earlier "near me" GPS search.
    const latEl = document.getElementById('homeGpsLatInput');
    const lngEl = document.getElementById('homeGpsLngInput');
    if (latEl) latEl.value = '';
    if (lngEl) lngEl.value = '';
    if (popover) popover.style.display = 'none';
    if (backdrop) backdrop.style.display = 'none';
    if (clearBtn) clearBtn.style.display = 'inline-block';

    // Save to localStorage (capture current date values from form)
    try {
        const checkIn  = document.getElementById('inputCheckIn')?.value  || '';
        const checkOut = document.getElementById('inputCheckOut')?.value || '';
        const guests   = document.getElementById('inputGuests')?.value   || 1;
        if (typeof pbSaveSearch === 'function') {
            pbSaveSearch(name, checkIn, checkOut, guests);
        }

        // Log to server (async, fire-and-forget, never blocks UI)
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        fetch('/api/search/log-query', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ query: name, city: name.split(',')[0]?.trim(), guests, check_in: checkIn, check_out: checkOut }),
            keepalive: true,
        }).catch(() => {});
    } catch(e) {}

    // Advance focus to Dates Picker smoothly (Pb Exact 1:1 Flow as requested!)
    setTimeout(() => {
        const btnIn = document.getElementById('btnCheckInDate');
        if (btnIn) {
            btnIn.click();
        }
    }, 100);
}

let isSelectingCheckOut = false;
let checkInVal  = "{{ $rawCheckIn }}";
let checkOutVal = "{{ $rawCheckOut }}";

// Navigate calendar to the check-in month (January = 0 must not fall back to "now").
const pbInitNav = pbParseYmd(checkInVal) || new Date();
let currentNavYear  = pbInitNav.getFullYear();
let currentNavMonth = pbInitNav.getMonth();

function pbJumpCalendarTo(ymd) {
    const d = pbParseYmd(ymd) || new Date();
    currentNavYear = d.getFullYear();
    currentNavMonth = d.getMonth();
    renderPbDynamicCalendar();
}

function updateNightsPill() {
    const pill = document.getElementById('pbNightsPill');
    const countEl = document.getElementById('pbNightsCount');
    if (!pill || !countEl || !checkInVal || !checkOutVal) return;

    const dIn = pbParseYmd(checkInVal);
    const dOut = pbParseYmd(checkOutVal);
    if (!dIn || !dOut) return;
    const diffTime = dOut - dIn;
    const nights = Math.max(1, Math.round(diffTime / (1000 * 60 * 60 * 24)));
    countEl.textContent = nights + (nights === 1 ? ' night' : ' nights');
}

window.setQuickDateRange = function(type) {
    const today = new Date();
    let inDate = new Date();
    let outDate = new Date();

    if (type === 'today') {
        inDate = new Date();
        outDate.setDate(today.getDate() + 1);
    } else if (type === 'tomorrow') {
        inDate.setDate(today.getDate() + 1);
        outDate.setDate(today.getDate() + 2);
    } else if (type === 'weekend') {
        const dayOfWeek = today.getDay();
        let daysUntilFriday = (5 - dayOfWeek + 7) % 7;
        if (daysUntilFriday === 0 && dayOfWeek !== 5) daysUntilFriday = 7;
        inDate.setDate(today.getDate() + daysUntilFriday);
        outDate.setDate(inDate.getDate() + 2);
    } else if (type === 'next_weekend') {
        const dayOfWeek = today.getDay();
        let daysUntilFriday = (5 - dayOfWeek + 7) % 7;
        inDate.setDate(today.getDate() + daysUntilFriday + 7);
        outDate.setDate(inDate.getDate() + 2);
    }

    const pad = n => String(n).padStart(2, '0');
    const fmt = d => `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;
    const monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    const dayNames = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

    const inStr = fmt(inDate);
    const outStr = fmt(outDate);
    const inDisplay = `${inDate.getDate()} ${monthNames[inDate.getMonth()]} ${inDate.getFullYear()}`;
    const outDisplay = `${outDate.getDate()} ${monthNames[outDate.getMonth()]} ${outDate.getFullYear()}`;

    checkInVal = inStr;
    checkOutVal = outStr;
    isSelectingCheckOut = false;

    const inputIn = document.getElementById('inputCheckIn');
    const inputOut = document.getElementById('inputCheckOut');
    const btnIn = document.getElementById('btnCheckInDate');
    const btnOut = document.getElementById('btnCheckOutDate');

    if (inputIn) inputIn.value = inStr;
    if (inputOut) inputOut.value = outStr;

    if (btnIn) {
        const s = btnIn.querySelector('#displayCheckInDate') || btnIn.querySelector('span');
        const sm = btnIn.querySelector('#displayCheckInDay') || btnIn.querySelector('small');
        if (s) s.textContent = inDisplay;
        if (sm) sm.textContent = dayNames[inDate.getDay()];
        btnIn.classList.remove('active-border');
    }
    if (btnOut) {
        const s = btnOut.querySelector('#displayCheckOutDate') || btnOut.querySelector('span');
        const sm = btnOut.querySelector('#displayCheckOutDay') || btnOut.querySelector('small');
        if (s) s.textContent = outDisplay;
        if (sm) sm.textContent = dayNames[outDate.getDay()];
        btnOut.classList.remove('active-border');
    }

    updateNightsPill();
    renderPbDynamicCalendar();

    const calendarCard = document.getElementById('pbCalendarPopoverCard');
    const backdrop = document.getElementById('pbSearchBackdropOverlay');
    if (calendarCard) calendarCard.style.display = 'none';
    if (backdrop) backdrop.style.display = 'none';
};

function prevCalendarMonth() {
    // Never page back before the current month — those dates are all disabled.
    const now = new Date();
    if (currentNavYear < now.getFullYear() || (currentNavYear === now.getFullYear() && currentNavMonth <= now.getMonth())) return;
    currentNavMonth--;
    if (currentNavMonth < 0) {
        currentNavMonth = 11;
        currentNavYear--;
    }
    renderPbDynamicCalendar();
}

function nextCalendarMonth() {
    currentNavMonth++;
    if (currentNavMonth > 11) {
        currentNavMonth = 0;
        currentNavYear++;
    }
    renderPbDynamicCalendar();
}

function renderPbDynamicCalendar() {
    const headerTitle = document.getElementById('pbCalendarNavTitle');
    const calendarGrid = document.getElementById('pbCalendarDynamicGrid');
    if (!calendarGrid) return;

    const month1Date = new Date(currentNavYear, currentNavMonth, 1);
    const month2Date = new Date(currentNavYear, currentNavMonth + 1, 1);

    const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
    const month1Name = monthNames[month1Date.getMonth()] + " " + month1Date.getFullYear();
    const month2Name = monthNames[month2Date.getMonth()] + " " + month2Date.getFullYear();

    if (headerTitle) {
        headerTitle.innerHTML = `<span style="font-weight: 700; font-size: 16px; color: #1e293b;">${month1Name}</span><span style="font-weight: 700; font-size: 16px; color: #1e293b;">${month2Name}</span>`;
    }

    calendarGrid.innerHTML = `
        <div style="flex: 1;">${buildSingleMonthHtml(month1Date.getFullYear(), month1Date.getMonth())}</div>
        <div style="flex: 1;">${buildSingleMonthHtml(month2Date.getFullYear(), month2Date.getMonth())}</div>
    `;
}

function buildSingleMonthHtml(year, month) {
    const dayNames = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
    const shortMonth = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

    const firstDayIndex = new Date(year, month, 1).getDay();
    const totalDays = new Date(year, month + 1, 0).getDate();
    const todayStr = pbTodayYmd(); // local date, not UTC

    let offset = firstDayIndex; // Sunday is 0 (Exact Pb Screenshot 2 Parity)

    let html = `
        <div style="display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; font-weight: 700; color: #475569; font-size: 13px; margin-bottom: 10px;">
            <div>Su</div><div>Mo</div><div>Tu</div><div>We</div><div>Th</div><div>Fr</div><div>Sa</div>
        </div>
        <div style="display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; gap: 4px; font-size: 14px; font-weight: 600;">
    `;

    for (let i = 0; i < offset; i++) {
        html += `<div></div>`;
    }

    for (let day = 1; day <= totalDays; day++) {
        const dateObj = new Date(year, month, day);
        const yyyy = dateObj.getFullYear();
        const mm = String(dateObj.getMonth() + 1).padStart(2, '0');
        const dd = String(day).padStart(2, '0');
        const dateStr = `${yyyy}-${mm}-${dd}`;

        const formattedStr = `${day} ${shortMonth[month]} ${yyyy}`;
        const dayNameStr = dayNames[dateObj.getDay()];

        const isPast = dateStr < todayStr;
        const isCheckIn = (dateStr === checkInVal);
        const isCheckOut = (dateStr === checkOutVal);
        const isInRange = (checkInVal && checkOutVal && dateStr > checkInVal && dateStr < checkOutVal);

        let bgStyle = 'background: transparent; border-radius: 6px;';
        let textStyle = 'color: #1e293b;';

        if (isCheckIn || isCheckOut) {
            bgStyle = 'background: #2067e1; color: white; border-radius: 50%; width: 34px; height: 34px; line-height: 34px; margin: 0 auto;';
            textStyle = 'color: white;';
        } else if (isInRange) {
            bgStyle = 'background: #e0edff; border-radius: 4px;';
        }

        if (isPast) {
            html += `<button type="button" style="opacity: 0.35; border: none; background: transparent; cursor: not-allowed; line-height: 34px;" disabled>${day}</button>`;
        } else {
            html += `<button type="button" class="calendar-day-btn" data-date="${dateStr}" onclick="selectCalendarDay('${dateStr}', '${formattedStr}', '${dayNameStr}')" style="${bgStyle} ${textStyle} border: none; line-height: 34px; cursor: pointer;">${day}</button>`;
        }
    }

    html += `</div>`;
    return html;
}

function selectCalendarDay(dateStr, formattedStr, dayName) {
    const inputIn = document.getElementById('inputCheckIn');
    const inputOut = document.getElementById('inputCheckOut');
    const btnIn = document.getElementById('btnCheckInDate');
    const btnOut = document.getElementById('btnCheckOutDate');
    const calendarCard = document.getElementById('pbCalendarPopoverCard');
    const backdrop = document.getElementById('pbSearchBackdropOverlay');

    if (!isSelectingCheckOut || dateStr <= checkInVal) {
        checkInVal = dateStr;
        isSelectingCheckOut = true;
        if (inputIn) inputIn.value = dateStr;
        if (btnIn) {
            const s = btnIn.querySelector('#displayCheckInDate') || btnIn.querySelector('span');
            const sm = btnIn.querySelector('#displayCheckInDay') || btnIn.querySelector('small');
            if (s) s.textContent = formattedStr;
            if (sm) sm.textContent = dayName;
            btnIn.classList.remove('active-border');
        }
        if (btnOut) btnOut.classList.add('active-border');

        // Keep the range valid even if the user closes the calendar now:
        // a check-out on/before the new check-in moves to the next day.
        if (!checkOutVal || checkOutVal <= dateStr) {
            const nextDay = pbParseYmd(dateStr);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOutVal = pbYmd(nextDay);
            if (inputOut) inputOut.value = checkOutVal;
            if (btnOut) {
                const mn = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                const dn = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
                const s = btnOut.querySelector('#displayCheckOutDate');
                const sm = btnOut.querySelector('#displayCheckOutDay');
                if (s) s.textContent = `${nextDay.getDate()} ${mn[nextDay.getMonth()]} ${nextDay.getFullYear()}`;
                if (sm) sm.textContent = dn[nextDay.getDay()];
            }
        }
    } else {
        checkOutVal = dateStr;
        isSelectingCheckOut = false;
        if (inputOut) inputOut.value = dateStr;
        if (btnOut) {
            const s = btnOut.querySelector('#displayCheckOutDate') || btnOut.querySelector('span');
            const sm = btnOut.querySelector('#displayCheckOutDay') || btnOut.querySelector('small');
            if (s) s.textContent = formattedStr;
            if (sm) sm.textContent = dayName;
            btnOut.classList.remove('active-border');
        }
        if (btnIn) btnIn.classList.remove('active-border');
        if (calendarCard) calendarCard.style.display = 'none';

        // AUTOMATIC ADVANCE (Pb Exact 1:1 Flow as requested!):
        // Automatically open the Guests & Rooms popover!
        // (guestTrigger is scoped inside DOMContentLoaded, so look it up here.)
        const guestTrigger = document.getElementById('pbGuestBoxTrigger');
        setTimeout(() => {
            if (guestTrigger) {
                guestTrigger.click();
            }
        }, 120);
    }
    updateNightsPill();
    renderPbDynamicCalendar();
}

// ════════════════════════════════════════════════════════════════
// Pb "I'm flexible" Tab Handlers — 100% Screenshot Parity
// ════════════════════════════════════════════════════════════════
let flexibleStayDays = 7; // Default 1 week
let selectedFlexibleMonths = []; // Array of { year, month }

window.switchCalendarTab = function(mode) {
    const tabCal = document.getElementById('tabCalendarMode');
    const tabFlex = document.getElementById('tabFlexibleMode');
    const viewCal = document.getElementById('calendarModeView');
    const viewFlex = document.getElementById('flexibleModeView');
    if (!tabCal || !tabFlex || !viewCal || !viewFlex) return;

    if (mode === 'flexible') {
        tabCal.style.color = '#64748b';
        tabCal.style.borderBottom = '3px solid transparent';
        tabCal.style.fontWeight = '600';

        tabFlex.style.color = '#2067e1';
        tabFlex.style.borderBottom = '3px solid #2067e1';
        tabFlex.style.fontWeight = '700';

        viewCal.style.display = 'none';
        viewFlex.style.display = 'block';
        renderFlexibleMonths();
    } else {
        tabCal.style.color = '#2067e1';
        tabCal.style.borderBottom = '3px solid #2067e1';
        tabCal.style.fontWeight = '700';

        tabFlex.style.color = '#64748b';
        tabFlex.style.borderBottom = '3px solid transparent';
        tabFlex.style.fontWeight = '600';

        viewCal.style.display = 'block';
        viewFlex.style.display = 'none';
    }
};

window.setFlexibleStayLength = function(days, btn) {
    flexibleStayDays = days;
    const parent = document.getElementById('flexibleStayLengthOptions');
    if (parent) {
        parent.querySelectorAll('.flexible-stay-btn').forEach(b => {
            b.style.border = '1px solid #cbd5e1';
            b.style.color = '#1e293b';
            b.style.fontWeight = '500';
        });
    }
    if (btn) {
        btn.style.border = '2px solid #2067e1';
        btn.style.color = '#2067e1';
        btn.style.fontWeight = '700';
    }
};

window.renderFlexibleMonths = function() {
    const container = document.getElementById('flexibleMonthsContainer');
    if (!container) return;

    const now = new Date();
    const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];

    // Default select next month if none selected
    if (selectedFlexibleMonths.length === 0) {
        const nextMonthDate = new Date(now.getFullYear(), now.getMonth() + 1, 1);
        selectedFlexibleMonths.push({
            year: nextMonthDate.getFullYear(),
            month: nextMonthDate.getMonth()
        });
    }

    let html = '';
    for (let i = 0; i < 12; i++) {
        const d = new Date(now.getFullYear(), now.getMonth() + i, 1);
        const y = d.getFullYear();
        const m = d.getMonth();
        const mName = monthNames[m];
        const isSelected = selectedFlexibleMonths.some(item => item.year === y && item.month === m);

        const borderStyle = isSelected ? 'border: 2px solid #2067e1; box-shadow: 0 2px 8px rgba(32, 103, 225, 0.15);' : 'border: 1px solid #cbd5e1;';
        const iconColor = isSelected ? '#2067e1' : '#64748b';
        const textColor = isSelected ? '#1e293b' : '#475569';
        const titleWeight = isSelected ? '700' : '500';

        html += `
            <div class="flexible-month-card" onclick="toggleFlexibleMonth(${y}, ${m}, this)" style="width: 96px; height: 86px; border-radius: 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; cursor: pointer; flex-shrink: 0; background: #ffffff; transition: all 0.15s ease; ${borderStyle}" data-year="${y}" data-month="${m}">
                <i class="fa-regular fa-calendar-days" style="color: ${iconColor}; font-size: 15px;"></i>
                <span style="font-size: 12px; font-weight: ${titleWeight}; color: ${textColor}; line-height: 1.2;">${mName}</span>
                <span style="font-size: 11px; color: #64748b; font-weight: 500;">${y}</span>
            </div>
        `;
    }
    container.innerHTML = html;
};

window.toggleFlexibleMonth = function(year, month, el) {
    const idx = selectedFlexibleMonths.findIndex(item => item.year === year && item.month === month);
    if (idx >= 0) {
        if (selectedFlexibleMonths.length > 1) {
            selectedFlexibleMonths.splice(idx, 1);
        }
    } else {
        selectedFlexibleMonths = [{ year, month }];
    }
    renderFlexibleMonths();
};

window.scrollFlexibleMonths = function(dir) {
    const container = document.getElementById('flexibleMonthsContainer');
    if (container) {
        container.scrollBy({ left: dir * 180, behavior: 'smooth' });
    }
};

window.clearFlexibleSelection = function() {
    selectedFlexibleMonths = [];
    flexibleStayDays = 7;
    const weekBtn = document.querySelector('.flexible-stay-btn[data-days="7"]');
    if (weekBtn) setFlexibleStayLength(7, weekBtn);
    renderFlexibleMonths();
};

window.applyFlexibleSelection = function() {
    if (selectedFlexibleMonths.length === 0) {
        const now = new Date();
        const nextM = new Date(now.getFullYear(), now.getMonth() + 1, 1);
        selectedFlexibleMonths.push({ year: nextM.getFullYear(), month: nextM.getMonth() });
    }

    const first = selectedFlexibleMonths[0];
    const now = new Date();
    let startDate;

    if (first.year === now.getFullYear() && first.month === now.getMonth()) {
        startDate = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
    } else {
        startDate = new Date(first.year, first.month, 1);
    }

    const endDate = new Date(startDate);
    endDate.setDate(startDate.getDate() + flexibleStayDays);

    const pad = (n) => String(n).padStart(2, '0');
    const startStr = `${startDate.getFullYear()}-${pad(startDate.getMonth() + 1)}-${pad(startDate.getDate())}`;
    const endStr = `${endDate.getFullYear()}-${pad(endDate.getMonth() + 1)}-${pad(endDate.getDate())}`;

    const shortMonths = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
    const dayNames = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];

    const formattedStart = `${startDate.getDate()} ${shortMonths[startDate.getMonth()]} ${startDate.getFullYear()}`;
    const dayStart = dayNames[startDate.getDay()];

    const formattedEnd = `${endDate.getDate()} ${shortMonths[endDate.getMonth()]} ${endDate.getFullYear()}`;
    const dayEnd = dayNames[endDate.getDay()];

    checkInVal = startStr;
    checkOutVal = endStr;
    currentNavYear = startDate.getFullYear();
    currentNavMonth = startDate.getMonth();

    const inputIn = document.getElementById('inputCheckIn');
    const inputOut = document.getElementById('inputCheckOut');
    const btnIn = document.getElementById('btnCheckInDate');
    const btnOut = document.getElementById('btnCheckOutDate');

    if (inputIn) inputIn.value = startStr;
    if (inputOut) inputOut.value = endStr;

    if (btnIn) {
        const s = btnIn.querySelector('#displayCheckInDate');
        const sm = btnIn.querySelector('#displayCheckInDay');
        if (s) s.textContent = formattedStart;
        if (sm) sm.textContent = dayStart;
    }
    if (btnOut) {
        const s = btnOut.querySelector('#displayCheckOutDate');
        const sm = btnOut.querySelector('#displayCheckOutDay');
        if (s) s.textContent = formattedEnd;
        if (sm) sm.textContent = dayEnd;
    }

    updateNightsPill();
    renderPbDynamicCalendar();

    const popover = document.getElementById('pbCalendarPopoverCard');
    if (popover) popover.style.display = 'none';

    // Automatic Advance to Guests on flexible select
    const guestTrigger = document.getElementById('pbGuestBoxTrigger');
    setTimeout(() => {
        if (guestTrigger) guestTrigger.click();
    }, 120);
};

document.addEventListener('DOMContentLoaded', function() {
    updateNightsPill();
    renderPbDynamicCalendar();
    const backdrop = document.getElementById('pbSearchBackdropOverlay');
    const searchWrapper = document.getElementById('pbSearchBarWrapper');

    const destTrigger = document.getElementById('pbDestinationBoxTrigger');
    const destInput = document.getElementById('pbDestinationInput');
    const destCard = document.getElementById('pbDestinationPopoverCard');

    const btnCheckIn = document.getElementById('btnCheckInDate');
    const btnCheckOut = document.getElementById('btnCheckOutDate');
    const guestTrigger = document.getElementById('pbGuestBoxTrigger');

    // Swap Button Handler (Pick-up ⇄ Drop-off)
    const swapBtn = document.getElementById('pbSwapBtn');
    const pickupInput = document.getElementById('pbPickupInput');
    const dropoffInput = document.getElementById('pbDropoffInput');

    if (swapBtn && pickupInput && dropoffInput) {
        swapBtn.addEventListener('click', function() {
            const tempVal = pickupInput.value;
            pickupInput.value = dropoffInput.value;
            dropoffInput.value = tempVal;

            const icon = swapBtn.querySelector('i');
            if (icon) {
                icon.style.transition = 'transform 0.35s ease';
                icon.style.transform = (icon.style.transform === 'rotate(180deg)') ? 'rotate(0deg)' : 'rotate(180deg)';
            }
        });
    }

    const calendarCard = document.getElementById('pbCalendarPopoverCard');
    const guestsCard = document.getElementById('pbGuestsPopoverCard');
    const calendarTriangle = document.getElementById('calendarPointerTriangle');

    let currentRooms = {{ $defaultRooms }};
    let currentAdults = {{ $defaultAdults }};
    let currentChildren = {{ $defaultChildren }};

    const valRooms = document.getElementById('valRooms');
    const valAdults = document.getElementById('valAdults');
    const valChildren = document.getElementById('valChildren');
    const displayAdultsCount = document.getElementById('displayAdultsCount');
    const displayRoomsCount = document.getElementById('displayRoomsCount');

    const btnMinusRoom = document.getElementById('btnMinusRoom');
    const btnPlusRoom = document.getElementById('btnPlusRoom');
    const btnMinusAdult = document.getElementById('btnMinusAdult');
    const btnPlusAdult = document.getElementById('btnPlusAdult');
    const btnMinusChild = document.getElementById('btnMinusChild');
    const btnPlusChild = document.getElementById('btnPlusChild');

    function showBackdrop() {
        if (backdrop) backdrop.style.display = 'block';
    }

    function hideBackdrop() {
        if (backdrop) backdrop.style.display = 'none';
        if (destCard) destCard.style.display = 'none';
        if (calendarCard) calendarCard.style.display = 'none';
        if (guestsCard) guestsCard.style.display = 'none';
        if (btnCheckIn) btnCheckIn.classList.remove('active-border');
        if (btnCheckOut) btnCheckOut.classList.remove('active-border');
        if (guestTrigger) guestTrigger.classList.remove('active-border');
    }

    window.hideAllSearchPopovers = function() {
        hideBackdrop();
    };

    window.applyGuestPreset = function(adults, rooms, children) {
        currentAdults = adults;
        currentRooms = rooms;
        currentChildren = children;
        updateUI();
    };

    // Remember chosen child ages so re-rendering the selects never resets them.
    const childAges = @json(array_map('intval', (array) request('child_ages', [])));

    function updateUI() {
        // Occupancy rules: 1..10 rooms, every room needs an adult, caps match SearchRequest.
        currentRooms    = Math.min(PB_MAX_ROOMS, Math.max(1, currentRooms));
        currentChildren = Math.min(PB_MAX_CHILDREN, Math.max(0, currentChildren));
        currentAdults   = Math.min(PB_MAX_ADULTS, Math.max(currentRooms, currentAdults));

        if (valRooms) valRooms.textContent = currentRooms;
        if (valAdults) valAdults.textContent = currentAdults;
        if (valChildren) valChildren.textContent = currentChildren;

        if (displayAdultsCount) displayAdultsCount.textContent = currentAdults + (currentAdults === 1 ? ' adult' : ' adults') + (currentChildren > 0 ? ', ' + currentChildren + (currentChildren === 1 ? ' child' : ' children') : '');
        if (displayRoomsCount) displayRoomsCount.textContent = currentRooms + (currentRooms === 1 ? ' room' : ' rooms');

        const inputGuests = document.getElementById('inputGuests');
        const inputRooms = document.getElementById('inputRooms');
        const inputChildren = document.getElementById('inputChildren');
        if (inputGuests) inputGuests.value = currentAdults + currentChildren;
        if (inputRooms) inputRooms.value = currentRooms;
        if (inputChildren) inputChildren.value = currentChildren;

        if (btnMinusRoom) btnMinusRoom.disabled = (currentRooms <= 1);
        if (btnMinusAdult) btnMinusAdult.disabled = (currentAdults <= Math.max(1, currentRooms));
        if (btnMinusChild) btnMinusChild.disabled = (currentChildren <= 0);
        if (btnPlusRoom) btnPlusRoom.disabled = (currentRooms >= PB_MAX_ROOMS);
        if (btnPlusAdult) btnPlusAdult.disabled = (currentAdults >= PB_MAX_ADULTS);
        if (btnPlusChild) btnPlusChild.disabled = (currentChildren >= PB_MAX_CHILDREN);

        // Pb Image 5 Dynamic Child Age Selector
        const childContainer = document.getElementById('childAgeContainer');
        if (childContainer) {
            if (currentChildren > 0) {
                childContainer.style.display = 'block';
                let childHtml = '<div style="font-size: 11px; color: #64748b; margin-bottom: 8px; font-weight: 500;">To find a stay that fits your group, select child\'s age:</div>';
                for (let i = 1; i <= currentChildren; i++) {
                    childHtml += `
                        <div style="margin-bottom: 8px;">
                            <label style="font-size: 11.5px; font-weight: 700; color: #334155; display: block; margin-bottom: 3px;">Age of Child ${i}</label>
                            <select name="child_ages[]" form="pbFormStandard" data-child-index="${i - 1}" class="form-select form-select-sm pb-child-age" style="font-size: 12.5px; border-radius: 6px; border-color: #cbd5e1;">
                                ${Array.from({ length: 18 }, (_, a) => {
                                    const sel = (childAges[i - 1] ?? 5) === a ? ' selected' : '';
                                    const label = a === 0 ? '&lt;1 year old' : (a === 1 ? '1 year old' : a + ' years old');
                                    return `<option value="${a}"${sel}>${label}</option>`;
                                }).join('')}
                            </select>
                        </div>
                    `;
                }
                childContainer.innerHTML = childHtml;
            } else {
                childContainer.style.display = 'none';
            }
        }

        // Re-position guests popover if open to fit inside screen bounds
        if (guestsCard && guestsCard.style.display === 'block' && guestTrigger) {
            positionPopover(guestsCard, guestTrigger);
        }
    }

    document.addEventListener('change', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('pb-child-age')) {
            childAges[+e.target.dataset.childIndex] = parseInt(e.target.value, 10) || 0;
        }
    });

    // Clear (×) button: empty destination + GPS, show default suggestions again.
    const clearDestBtn = document.getElementById('pbClearDestinationBtn');
    if (clearDestBtn && destInput) {
        clearDestBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            destInput.value = '';
            const latEl = document.getElementById('homeGpsLatInput');
            const lngEl = document.getElementById('homeGpsLngInput');
            if (latEl) latEl.value = '';
            if (lngEl) lngEl.value = '';
            clearDestBtn.style.display = 'none';
            destInput.dispatchEvent(new Event('input', { bubbles: true }));
            destInput.focus();
        });
        destInput.addEventListener('input', function() {
            clearDestBtn.style.display = destInput.value ? 'inline-block' : 'none';
            // Typing a new place cancels a previous "near me" GPS search.
            if (!/^near /i.test(destInput.value)) {
                const latEl = document.getElementById('homeGpsLatInput');
                const lngEl = document.getElementById('homeGpsLngInput');
                if (latEl) latEl.value = '';
                if (lngEl) lngEl.value = '';
            }
        });
    }

    // ════════════════════════════════════════════════════════════════
    // SENIOR BEST PRACTICE: Universal Outside Click Dismissal (pointerdown + contains)
    // 0ms instant dismissal on any surface (hero background, navbar, page body, card)
    // ════════════════════════════════════════════════════════════════
    document.addEventListener('pointerdown', function(e) {
        const isDestOpen  = destCard && destCard.style.display === 'block';
        const isCalOpen   = calendarCard && calendarCard.style.display === 'block';
        const isGuestOpen = guestsCard && guestsCard.style.display === 'block';

        if (!isDestOpen && !isCalOpen && !isGuestOpen) return;

        // Check if pointer event occurred inside destination trigger / input / popover
        const insideDest = (destTrigger && destTrigger.contains(e.target)) ||
                           (destCard && destCard.contains(e.target)) ||
                           (destInput && destInput.contains(e.target));

        // Check if pointer event occurred inside calendar trigger / popover
        const dateBoxTrigger = document.getElementById('pbDateBoxTrigger');
        const insideCal = (btnCheckIn && btnCheckIn.contains(e.target)) ||
                          (btnCheckOut && btnCheckOut.contains(e.target)) ||
                          (dateBoxTrigger && dateBoxTrigger.contains(e.target)) ||
                          (calendarCard && calendarCard.contains(e.target));

        // Check if pointer event occurred inside guests trigger / popover
        const insideGuest = (guestTrigger && guestTrigger.contains(e.target)) ||
                            (guestsCard && guestsCard.contains(e.target));

        if (isDestOpen && !insideDest) {
            destCard.style.display = 'none';
        }

        if (isCalOpen && !insideCal) {
            calendarCard.style.display = 'none';
            if (btnCheckIn) btnCheckIn.classList.remove('active-border');
            if (btnCheckOut) btnCheckOut.classList.remove('active-border');
        }

        if (isGuestOpen && !insideGuest) {
            guestsCard.style.display = 'none';
        }

        // Hide overlay backdrop if everything is closed
        const anyOpen = (destCard && destCard.style.display === 'block') ||
                        (calendarCard && calendarCard.style.display === 'block') ||
                        (guestsCard && guestsCard.style.display === 'block');
        if (!anyOpen && backdrop) {
            backdrop.style.display = 'none';
        }
    });

    if (backdrop) {
        backdrop.addEventListener('click', hideBackdrop);
    }

    // Global Escape Key Handler (Closes all popovers on ESC press)
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideBackdrop();
        }
    });

    // Position popover attached directly under trigger element
    function positionPopover(card, triggerEl) {
        if (!card || !triggerEl) return;
        if (card === destCard) {
            card.style.top = '66px';
            card.style.left = '0';
            return;
        }
        card.style.top = '';
        card.style.left = '';
    }

    if (destTrigger && destCard) {
        destTrigger.addEventListener('click', function(e) {
            e.stopPropagation();
            showBackdrop();
            positionPopover(destCard, destTrigger);
            destCard.style.display = 'block';
            if (destInput) destInput.focus();
            if (calendarCard) calendarCard.style.display = 'none';
            if (guestsCard) guestsCard.style.display = 'none';
        });
    }
    if (destInput && destCard) {
        destInput.addEventListener('focus', function(e) {
            e.stopPropagation();
            showBackdrop();
            positionPopover(destCard, destTrigger);
            destCard.style.display = 'block';
            if (calendarCard) calendarCard.style.display = 'none';
            if (guestsCard)   guestsCard.style.display   = 'none';
            // Hydrate localStorage pills + "Book another place" CTA
            pbHydrateRecentSearches();
        });
    }

    // DOM Element Declarations
    const searchTypeInput = document.getElementById('pbSearchTypeInput');
    const formHotels = document.getElementById('pbFormStandard');
    const formAirport = document.getElementById('pbFormAirport');

    // Pb-Exact Live Typing Autocomplete Handler with AbortController for Lightning Speed
    let searchDebounce = null;
    let searchAbortController = null;
    if (destInput) {
        // Client-side In-Memory Cache (LRU-like Map) for 0ms nanosecond instant response
        const clientSearchMemoryCache = new Map();

        destInput.addEventListener('input', function(e) {
            clearTimeout(searchDebounce);
            if (searchAbortController) {
                searchAbortController.abort(); // Cancel previous in-flight request immediately
            }
            const query = e.target.value.trim();
            const currentType = searchTypeInput ? searchTypeInput.value : 'hotel';
            const staticBox = document.getElementById('pbStaticSearchSuggestions');
            const liveBox   = document.getElementById('pbLiveSearchResultsContainer');

            if (query.length === 0) {
                if (staticBox) staticBox.style.display = 'block';
                if (liveBox)   liveBox.style.display   = 'none';
                pbHydrateRecentSearches();
                return;
            }

            const cacheKey = `${currentType}:${query.toLowerCase()}`;
            if (clientSearchMemoryCache.has(cacheKey)) {
                // 0ms Instant Load from Memory
                const cachedData = clientSearchMemoryCache.get(cacheKey);
                if (staticBox) staticBox.style.display = 'none';
                if (liveBox)   liveBox.style.display   = 'block';
                currentKeyboardIndex = -1;
                renderLiveSuggestions(cachedData, query);
                return;
            }

            searchDebounce = setTimeout(() => {
                searchAbortController = new AbortController();
                fetch('/api/search/autocomplete?q=' + encodeURIComponent(query) + '&search_type=' + currentType, {
                    signal: searchAbortController.signal
                })
                    .then(res => { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
                    .then(res => {
                        const apiData = res.data || res;
                        // Ignore a late answer for text the user already changed.
                        if (destInput.value.trim() !== query) return;
                        if (clientSearchMemoryCache.size > 100) {
                            const firstKey = clientSearchMemoryCache.keys().next().value;
                            clientSearchMemoryCache.delete(firstKey);
                        }
                        clientSearchMemoryCache.set(cacheKey, apiData);

                        if (staticBox) staticBox.style.display = 'none';
                        if (liveBox)   liveBox.style.display   = 'block';
                        currentKeyboardIndex = -1;
                        renderLiveSuggestions(apiData, query);
                    })
                    .catch(err => {
                        if (err.name === 'AbortError') return; // Ignore aborted requests
                        currentKeyboardIndex = -1;
                        renderLiveSuggestions({ locations: [], properties: [] }, query);
                    });
            }, 120); // 120ms ultra-fast snappy debounce
        });

        // Keyboard Navigation (Arrow Down / Up / Enter) — Pb / Google Standard
        let currentKeyboardIndex = -1;
        destInput.addEventListener('keydown', function(e) {
            const liveBox = document.getElementById('pbLiveSearchResultsContainer');
            if (!liveBox || liveBox.style.display === 'none') return;

            const items = liveBox.querySelectorAll('.pb-popover-item');
            if (!items.length) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                currentKeyboardIndex = (currentKeyboardIndex + 1) % items.length;
                updateKeyboardActiveItem(items);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                currentKeyboardIndex = (currentKeyboardIndex - 1 + items.length) % items.length;
                updateKeyboardActiveItem(items);
            } else if (e.key === 'Enter') {
                if (currentKeyboardIndex >= 0 && items[currentKeyboardIndex]) {
                    e.preventDefault();
                    items[currentKeyboardIndex].click();
                }
            }
        });

        function updateKeyboardActiveItem(items) {
            items.forEach((it, idx) => {
                if (idx === currentKeyboardIndex) {
                    it.style.background = '#e9f2ff';
                    it.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                } else {
                    it.style.background = 'transparent';
                }
            });
        }
    }


    window.selectDestination = selectDestination;

    // "Nearby" search: GPS → exact coords; GPS denied/unavailable → approximate IP coords.
    // The backend searches by lat/lng (30 km, auto-widening when empty), so the text is only a label.
    let pbNearbyBusy = false;
    window.useHomeCurrentLocation = function(e) {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        if (pbNearbyBusy) return;
        pbNearbyBusy = true;

        const destInput = document.getElementById('pbDestinationInput');
        const latInput  = document.getElementById('homeGpsLatInput');
        const lngInput  = document.getElementById('homeGpsLngInput');
        const icons     = [document.getElementById('homeGpsIcon'), document.getElementById('pbNearbyIcon')].filter(Boolean);
        const popover   = document.getElementById('pbDestinationPopoverCard');
        const form      = document.getElementById('pbFormStandard');
        const origPlaceholder = destInput ? destInput.placeholder : '';

        const setBusy = (busy) => icons.forEach(i => {
            i.className = busy ? 'fa-solid fa-spinner fa-spin' + (i.id === 'homeGpsIcon' ? ' text-primary' : '')
                               : 'fa-solid fa-location-crosshairs' + (i.id === 'homeGpsIcon' ? ' text-primary' : '');
        });
        const fail = (msg) => {
            pbNearbyBusy = false;
            setBusy(false);
            if (destInput) destInput.placeholder = origPlaceholder;
            alert(msg);
        };
        const go = (lat, lng, label) => {
            if (latInput) latInput.value = (+lat).toFixed(6);
            if (lngInput) lngInput.value = (+lng).toFixed(6);
            if (destInput) destInput.value = label ? 'Near ' + label : 'Near My Location';
            if (popover) popover.style.display = 'none';
            if (typeof window.hideAllSearchPopovers === 'function') window.hideAllSearchPopovers();
            if (typeof window.showPbSearchLoading === 'function') window.showPbSearchLoading();
            if (form) form.submit(); // submit() skips onsubmit, so lat/lng stay set
        };
        // Best-effort area name for the label; never blocks the search for more than 1.5 s.
        const labelFor = (lat, lng) => {
            const ctl = new AbortController();
            const t = setTimeout(() => ctl.abort(), 1500);
            return fetch(`https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${lat}&longitude=${lng}&localityLanguage=en`, { signal: ctl.signal })
                .then(r => r.json())
                .then(d => d.locality || d.city || d.principalSubdivision || '')
                .catch(() => '')
                .finally(() => clearTimeout(t));
        };
        const ipFallback = () => {
            fetch('https://api.bigdatacloud.net/data/reverse-geocode-client?localityLanguage=en')
                .then(r => r.json())
                .then(d => {
                    if (d && isFinite(d.latitude) && isFinite(d.longitude) && (d.latitude || d.longitude)) {
                        go(d.latitude, d.longitude, d.city || d.locality || d.principalSubdivision || '');
                    } else {
                        fail('We could not detect your location. Please type a city or area.');
                    }
                })
                .catch(() => fail('Location access denied. Please allow location or type your destination.'));
        };

        setBusy(true);
        if (destInput) destInput.placeholder = 'Detecting your location...';

        if (!navigator.geolocation || !window.isSecureContext) { ipFallback(); return; }
        navigator.geolocation.getCurrentPosition(
            pos => labelFor(pos.coords.latitude, pos.coords.longitude).then(label => go(pos.coords.latitude, pos.coords.longitude, label)),
            () => ipFallback(),
            { timeout: 10000, enableHighAccuracy: true, maximumAge: 300000 }
        );
    };

    // ============================================================
    // CLIENT-SIDE Destinations Database — 100% Dynamic from DB Cache
    // ============================================================
    const BD_CITIES = @json($allLiveCitiesForJs ?? []);

    function matchClientCities(query) {
        if (!query || !query.trim()) return BD_CITIES.slice(0, 8);
        const lq = query.trim().toLowerCase();
        return BD_CITIES.filter(c => 
            c.city.toLowerCase().includes(lq) || 
            c.country.toLowerCase().includes(lq) ||
            (c.type && c.type.toLowerCase().includes(lq))
        ).slice(0, 8);
    }

    function highlightMatch(text, query) {
        if (!text) return '';
        if (!query || !query.trim()) return pbEsc(text);
        // Split on raw text, escape each piece — highlighting never injects HTML.
        const q = query.trim().replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const regex = new RegExp(`(${q})`, 'gi');
        return String(text).split(regex).map((part, i) =>
            i % 2 === 1 ? `<strong style="font-weight: 700; color: #000000;">${pbEsc(part)}</strong>` : pbEsc(part)
        ).join('');
    }

    function renderLiveSuggestions(data, query) {
        const container = document.getElementById('pbLiveSearchResultsContainer');
        const card = document.getElementById('pbDestinationPopoverCard');
        const staticBox = document.getElementById('pbStaticSearchSuggestions');
        if (!container || !card) return;

        // Ensure popover card is displayed and floating
        card.style.display = 'block';
        if (staticBox) staticBox.style.display = 'none';
        container.style.display = 'block';

        let html = '';
        const lq = query.trim().toLowerCase();

        // ── 0. Matching Recent Searches from localStorage (Pb Image 2 Parity) ──
        try {
            const stored = JSON.parse(localStorage.getItem(PB_SEARCH_KEY) || '[]');
            const matchingRecent = stored.filter(item => {
                const dest = (item.destination || '').toLowerCase();
                return dest.includes(lq);
            }).slice(0, 2);

            matchingRecent.forEach(rec => {
                const safeName = rec.destination.replace(/'/g, "\\'");
                const highlighted = highlightMatch(rec.destination, query);
                html += `
                    <div class="pb-popover-item" data-destination="${pbEsc(rec.destination)}" onclick="selectDestination(this.dataset.destination)" style="padding: 10px 22px; cursor: pointer; display: flex; align-items: center; gap: 16px; transition: background 0.12s ease;" onmouseover="this.style.background='#f5f8ff'" onmouseout="this.style.background='transparent'">
                        <i class="fa-regular fa-clock" style="font-size: 16px; color: #2a2a2e; width: 22px; text-align: center; flex-shrink: 0;"></i>
                        <div style="flex: 1; min-width: 0; text-align: left;">
                            <div style="font-size: 14px; color: #2a2a2e; font-weight: 400; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                ${highlighted}
                            </div>
                        </div>
                    </div>
                `;
            });
        } catch(e) {}

        // ── 1. City / Location Suggestions (100% Live DB from API — Pb Image 2 & 3) ───────
        let allLocations = data.locations || [];
        if (allLocations.length === 0) {
            allLocations = matchClientCities(query || '');
        }

        if (allLocations.length > 0) {
            allLocations.slice(0, 8).forEach(loc => {
                const cityName  = loc.city || loc.title || '';
                const country   = loc.country || 'Bangladesh';
                const locType   = loc.type || loc.loc_type || 'City';
                const fullTitle = cityName + (country && !cityName.includes(country) ? ', ' + country : '');
                const safeTitle = fullTitle.replace(/'/g, "\\'");
                const highlightedFullTitle = highlightMatch(fullTitle, query);
                const bnSpan = loc.bn_name ? `<span style="color:#64748b; font-size:12px; font-weight:400; margin-left:6px;">(${pbEsc(loc.bn_name)})</span>` : '';

                html += `
                    <div class="pb-popover-item" data-destination="${pbEsc(fullTitle)}" onclick="selectDestination(this.dataset.destination)" style="padding: 10px 22px; cursor: pointer; display: flex; align-items: center; gap: 16px; transition: background 0.12s ease;" onmouseover="this.style.background='#f5f8ff'" onmouseout="this.style.background='transparent'">
                        <i class="fa-solid fa-location-dot" style="font-size: 16px; color: #2067e1; width: 22px; text-align: center; flex-shrink: 0;"></i>
                        <div style="flex: 1; min-width: 0; text-align: left;">
                            <div style="font-size: 14px; color: #2a2a2e; font-weight: 500; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                ${highlightedFullTitle}${bnSpan}
                            </div>
                            <div style="color: #737373; font-size: 12px; font-weight: 400; margin-top: 1px;">${pbEsc(locType)}</div>
                        </div>
                    </div>
                `;
            });
        }

        // ── 2. Matching Properties (Pb Image 2 & 3: Bed Icon, clean row, subtitle "Property") ───
        const properties = data.properties || [];
        if (properties.length > 0) {
            properties.slice(0, 8).forEach(p => {
                const cityPart = p.city ? ', ' + p.city + ', Bangladesh' : '';
                const fullPropTitle = (p.name || '') + cityPart;
                const safeFullTitle = fullPropTitle.replace(/'/g, "\\'");
                const highlightedPropTitle = highlightMatch(fullPropTitle, query);

                html += `
                    <div class="pb-popover-item" data-destination="${pbEsc(fullPropTitle)}" onclick="selectDestination(this.dataset.destination)" style="padding: 10px 22px; cursor: pointer; display: flex; align-items: center; gap: 16px; transition: background 0.12s ease;" onmouseover="this.style.background='#f5f8ff'" onmouseout="this.style.background='transparent'">
                        <i class="fa-solid fa-bed" style="font-size: 15px; color: #2a2a2e; width: 22px; text-align: center; flex-shrink: 0;"></i>
                        <div style="flex: 1; min-width: 0; text-align: left;">
                            <div style="font-size: 14px; color: #2a2a2e; font-weight: 400; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                ${highlightedPropTitle}
                            </div>
                            <div style="color: #737373; font-size: 12px; font-weight: 400; margin-top: 1px;">Property</div>
                        </div>
                    </div>
                `;
            });
        }

        if (html === '') {
            html = `<div style="padding: 24px; text-align: center; color: #737373; font-size: 13.5px;">No matching destinations or properties found for "<strong>${pbEsc(query)}</strong>".</div>`;
        }

        container.innerHTML = html;
    }


    if (btnCheckIn && calendarCard) {
        btnCheckIn.addEventListener('click', function(e) {
            e.stopPropagation();
            showBackdrop();
            positionPopover(calendarCard, btnCheckIn);
            if (calendarTriangle) calendarTriangle.style.left = '60px';
            btnCheckIn.classList.add('active-border');
            if (btnCheckOut) btnCheckOut.classList.remove('active-border');
            isSelectingCheckOut = false; // next click picks check-in
            pbJumpCalendarTo(checkInVal);
            calendarCard.style.display = 'block';
            if (destCard) destCard.style.display = 'none';
            if (guestsCard) guestsCard.style.display = 'none';
        });
    }

    if (btnCheckOut && calendarCard) {
        btnCheckOut.addEventListener('click', function(e) {
            e.stopPropagation();
            showBackdrop();
            positionPopover(calendarCard, btnCheckOut);
            if (calendarTriangle) calendarTriangle.style.left = '60px';
            btnCheckOut.classList.add('active-border');
            if (btnCheckIn) btnCheckIn.classList.remove('active-border');
            isSelectingCheckOut = true; // next click picks check-out (earlier date resets check-in)
            pbJumpCalendarTo(checkInVal);
            calendarCard.style.display = 'block';
            if (destCard) destCard.style.display = 'none';
            if (guestsCard) guestsCard.style.display = 'none';
        });
    }

    if (guestTrigger && guestsCard) {
        guestTrigger.addEventListener('click', function(e) {
            e.stopPropagation();
            showBackdrop();
            positionPopover(guestsCard, guestTrigger);
            guestsCard.style.display = 'block';
            guestTrigger.classList.add('active-border');
            if (btnCheckIn) btnCheckIn.classList.remove('active-border');
            if (btnCheckOut) btnCheckOut.classList.remove('active-border');
            if (destCard) destCard.style.display = 'none';
            if (calendarCard) calendarCard.style.display = 'none';
        });
    }

    if (btnPlusRoom) btnPlusRoom.addEventListener('click', function(e) { e.stopPropagation(); currentRooms++; updateUI(); });
    if (btnMinusRoom) btnMinusRoom.addEventListener('click', function(e) { e.stopPropagation(); if (currentRooms > 1) { currentRooms--; updateUI(); } });

    if (btnPlusAdult) btnPlusAdult.addEventListener('click', function(e) { e.stopPropagation(); currentAdults++; updateUI(); });
    if (btnMinusAdult) btnMinusAdult.addEventListener('click', function(e) { e.stopPropagation(); if (currentAdults > 1) { currentAdults--; updateUI(); } });

    if (btnPlusChild) btnPlusChild.addEventListener('click', function(e) { e.stopPropagation(); currentChildren++; updateUI(); });
    if (btnMinusChild) btnMinusChild.addEventListener('click', function(e) { e.stopPropagation(); if (currentChildren > 0) { currentChildren--; updateUI(); } });

    // Tab switching script matching Pb 100% exact screenshots
    const tabHotels = document.getElementById('tabHotels');
    const tabHomes = document.getElementById('tabHomes');
    const tabSundarbanShip = document.getElementById('tabSundarbanShip');
    const tabTanguarHouseboat = document.getElementById('tabTanguarHouseboat');
    const tabHomeStay = document.getElementById('tabHomeStay');
    const tabAirport = document.getElementById('tabAirport');

    const heroTitle = document.getElementById('bdHeroTitle');

    function setActiveTab(activeBtn, searchType, titleText, isAirport = false) {
        [tabHotels, tabHomes, tabSundarbanShip, tabTanguarHouseboat, tabHomeStay, tabAirport].forEach(btn => {
            if (btn) btn.classList.remove('active');
        });
        if (activeBtn) activeBtn.classList.add('active');

        // Leaving a themed tab: drop the destination it auto-filled ("Sundarbans", "Tanguar Haor").
        const dInput = document.getElementById('pbDestinationInput');
        const autoFills = { sundarban_ship: 'Sundarbans', tanguar_houseboat: 'Tanguar Haor' };
        const prevType = searchTypeInput ? searchTypeInput.value : '';
        if (dInput && autoFills[prevType] && prevType !== searchType && dInput.value === autoFills[prevType]) {
            dInput.value = '';
            const cb = document.getElementById('pbClearDestinationBtn');
            if (cb) cb.style.display = 'none';
        }
        // "Entire homes only" belongs to the Homes tab; other tabs start unfiltered.
        if (searchType !== 'homes') {
            const cbx = document.getElementById('entireHomesPbMatchExact100');
            const inEntire = document.getElementById('inputEntireHome');
            if (cbx) cbx.checked = false;
            if (inEntire) inEntire.value = 0;
        }

        if (searchTypeInput) searchTypeInput.value = searchType;

        if (heroTitle) {
            heroTitle.style.opacity = '0';
            setTimeout(() => {
                heroTitle.textContent = titleText;
                heroTitle.style.opacity = '1';
            }, 200);
        }

        if (isAirport) {
            if (formHotels) formHotels.style.display = 'none';
            if (formAirport) formAirport.style.display = 'block';
        } else {
            if (formHotels) formHotels.style.display = 'block';
            if (formAirport) formAirport.style.display = 'none';
        }
    }

    if (tabHotels) tabHotels.addEventListener('click', function() {
        setActiveTab(tabHotels, 'hotel', 'HOTELS, RESORTS & HOSTELS IN BANGLADESH', false);
        const destInput = document.getElementById('pbDestinationInput');
        if (destInput) destInput.placeholder = "{{ __('Enter a destination or property') }}";
    });
    if (tabHomes) tabHomes.addEventListener('click', function() {
        setActiveTab(tabHomes, 'homes', 'VACATION HOMES & APARTMENTS IN BANGLADESH', false);
        const destInput = document.getElementById('pbDestinationInput');
        if (destInput) destInput.placeholder = "{{ __('Enter destination, apartment, or villa') }}";
        const checkbox = document.getElementById('entireHomesPbMatchExact100');
        const inputEntire = document.getElementById('inputEntireHome');
        if (checkbox) checkbox.checked = true;
        if (inputEntire) inputEntire.value = 1;
    });
    if (tabSundarbanShip) tabSundarbanShip.addEventListener('click', function() {
        setActiveTab(tabSundarbanShip, 'sundarban_ship', 'SUNDARBANS SHIP & CRUISE PACKAGES', false);
        const destInput = document.getElementById('pbDestinationInput');
        const clearBtn = document.getElementById('pbClearDestinationBtn');
        const latInput = document.getElementById('homeGpsLatInput');
        const lngInput = document.getElementById('homeGpsLngInput');
        if (latInput) latInput.value = '';
        if (lngInput) lngInput.value = '';
        if (destInput) {
            destInput.value = 'Sundarbans';
            destInput.placeholder = "{{ __('Search Sundarbans cruise or luxury ship') }}";
            destInput.focus();
        }
        if (clearBtn) clearBtn.style.display = 'inline-block';
        const destCard = document.getElementById('pbDestinationPopoverCard');
        if (destCard) destCard.style.display = 'none';
    });
    if (tabTanguarHouseboat) tabTanguarHouseboat.addEventListener('click', function() {
        setActiveTab(tabTanguarHouseboat, 'tanguar_houseboat', 'TANGUAR HAOR LUXURY HOUSEBOATS', false);
        const destInput = document.getElementById('pbDestinationInput');
        const clearBtn = document.getElementById('pbClearDestinationBtn');
        const latInput = document.getElementById('homeGpsLatInput');
        const lngInput = document.getElementById('homeGpsLngInput');
        if (latInput) latInput.value = '';
        if (lngInput) lngInput.value = '';
        if (destInput) {
            destInput.value = 'Tanguar Haor';
            destInput.placeholder = "{{ __('Search Tanguar Haor premium houseboat') }}";
            destInput.focus();
        }
        if (clearBtn) clearBtn.style.display = 'inline-block';
        const destCard = document.getElementById('pbDestinationPopoverCard');
        if (destCard) destCard.style.display = 'none';
    });
    if (tabHomeStay) tabHomeStay.addEventListener('click', function() {
        setActiveTab(tabHomeStay, 'homestay', 'VILLAGE HOMESTAYS & LOCAL COTTAGES', false);
        const destInput = document.getElementById('pbDestinationInput');
        if (destInput) {
            destInput.placeholder = "{{ __('Enter city, village, or area for homestay') }}";
            destInput.focus();
        }
    });

    if (tabAirport) tabAirport.addEventListener('click', function() {
        setActiveTab(tabAirport, 'airport', 'BOOK YOUR AIRPORT TRANSFER', true);
    });

    // Airport sub-pill toggles: From airport | To airport
    const btnFromAirport = document.getElementById('btnFromAirport');
    const btnToAirport = document.getElementById('btnToAirport');

    if (btnFromAirport && btnToAirport) {
        btnFromAirport.addEventListener('click', function() {
            btnFromAirport.style.border = '2px solid #2067e1';
            btnFromAirport.style.color = '#2067e1';
            btnToAirport.style.border = '1px solid #cbd5e1';
            btnToAirport.style.color = '#64748b';
        });
        btnToAirport.addEventListener('click', function() {
            btnToAirport.style.border = '2px solid #2067e1';
            btnToAirport.style.color = '#2067e1';
            btnFromAirport.style.border = '1px solid #cbd5e1';
            btnFromAirport.style.color = '#64748b';
        });
    }

    // Page opened with ?type=airport: show the transfer form, not the hotel form.
    if (tabAirport && tabAirport.classList.contains('active')) {
        if (formHotels) formHotels.style.display = 'none';
        if (formAirport) formAirport.style.display = 'block';
    }

    updateUI();
});

/* ─── Pb Empty Destination Interceptor & Validator (Exact Screenshot Parity) ─── */
function validateAndSubmitPbSearch(e) {
    const destInput = document.getElementById('pbDestinationInput');
    if (destInput) destInput.value = destInput.value.replace(/\s+/g, ' ').trim();
    const destVal = destInput ? destInput.value : '';
    const latInput = document.getElementById('homeGpsLatInput');
    const hasGps = latInput && latInput.value.trim() !== '';

    // Last-line date guard: no past check-in, check-out always after check-in.
    const inEl = document.getElementById('inputCheckIn');
    const outEl = document.getElementById('inputCheckOut');
    if (inEl && outEl) {
        const today = pbTodayYmd();
        if (!pbParseYmd(inEl.value) || inEl.value < today) inEl.value = today;
        if (!pbParseYmd(outEl.value) || outEl.value <= inEl.value) {
            const d = pbParseYmd(inEl.value); d.setDate(d.getDate() + 1);
            outEl.value = pbYmd(d);
        }
    }
    if (typeof window.hideAllSearchPopovers === 'function') window.hideAllSearchPopovers();

    if (!destVal && !hasGps) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (typeof window.showPbEmptyDestinationModal === 'function') {
            window.showPbEmptyDestinationModal();
        }
        return false;
    }

    // Typed (not picked) destinations also go into "recent searches".
    if (destVal && !hasGps && !/^near /i.test(destVal)) {
        pbSaveSearch(destVal, inEl ? inEl.value : '', outEl ? outEl.value : '', document.getElementById('inputGuests')?.value || '');
    }

    if (typeof window.showPbSearchLoading === 'function') {
        window.showPbSearchLoading();
    }
    return true;
}

function validateAndSubmitPbTransfer(e) {
    const pickupEl = document.getElementById('pbPickupInput');
    const dropoffEl = document.getElementById('pbDropoffInput');
    const pickup = pickupEl?.value.trim();
    const dropoff = dropoffEl?.value.trim();

    // A transfer needs both ends; focus the missing one.
    if (!pickup || !dropoff) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (!pickup && !dropoff && typeof window.showPbEmptyDestinationModal === 'function') {
            window.showPbEmptyDestinationModal();
        } else {
            const missing = !pickup ? pickupEl : dropoffEl;
            if (missing) { missing.focus(); missing.style.outline = '2px solid #ef4444'; setTimeout(() => missing.style.outline = '', 2000); }
        }
        return false;
    }

    if (typeof window.showPbSearchLoading === 'function') {
        window.showPbSearchLoading();
    }
    return true;
}
</script>
