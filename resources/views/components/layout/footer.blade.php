<!-- ============================================================ -->
<!-- Prime Booking Exact Footer — Light Blue-Grey Background          -->
<!-- 5 Columns: Help | Company | Destinations | Partner | App     -->
<!-- ============================================================ -->
<footer style="background-color: #ebeff5; margin-top: 40px;">

    <!-- Main Footer Top: Brand Logo & 5 Columns -->
    <div class="container" style="padding-top: 36px; padding-bottom: 36px;">
        <div class="mb-4 pb-2 border-bottom border-light">
            <a href="{{ route('home') }}" style="text-decoration: none;">
                <x-logo height="42" />
            </a>
        </div>
        <div class="row g-4">

            <!-- Column 1: Help -->
            <div class="col-6 col-md-4 col-lg-2">
                <h6 style="font-weight: 700; font-size: 14px; color: #1b2631; margin-bottom: 14px;">{{ __('Help') }}</h6>
                <ul class="list-unstyled" style="display: flex; flex-direction: column; gap: 10px;">
                    <li><a href="{{ route('contact') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Help center</a></li>
                    <li><a href="mailto:{{ \App\Models\SiteSetting::get('support_email', 'primebooking.bd@gmail.com') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 600;"><i class="fa-solid fa-envelope me-1 text-danger"></i>{{ \App\Models\SiteSetting::get('support_email', 'primebooking.bd@gmail.com') }}</a></li>
                    <li><a href="{{ route('contact') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">FAQs</a></li>
                    <li><a href="{{ route('privacy') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">{{ __('Privacy policy') }}</a></li>
                    <li><a href="{{ route('privacy') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Cookie policy</a></li>
                    <li><a href="{{ route('terms') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">{{ __('Terms of use') }}</a></li>
                    <li><a href="{{ route('terms') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Customer Rights &amp; Policy</a></li>
                    <li><a href="{{ route('photo-credits') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Photo credits</a></li>
                    <li><a href="{{ route('contact') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Content guidelines &amp; reporting</a></li>
                    <li><a href="{{ route('about') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Compliance &amp; Safety</a></li>
                </ul>
            </div>

            <!-- Column 2: Company -->
            <div class="col-6 col-md-4 col-lg-2">
                <h6 style="font-weight: 700; font-size: 14px; color: #1b2631; margin-bottom: 14px;">{{ __('Company') }}</h6>
                <ul class="list-unstyled" style="display: flex; flex-direction: column; gap: 10px;">
                    <li><a href="{{ route('about') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">{{ __('About us') }}</a></li>
                    <li><a href="{{ route('about') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Careers</a></li>
                    <li><a href="{{ route('about') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Press &amp; Media</a></li>
                    <li><a href="{{ route('packages') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Featured Travel Guides</a></li>
                    <li><a href="{{ route('home') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Prime Rewards &amp; Coins</a></li>
                </ul>
            </div>

            <!-- Column 3: Destinations -->
            <div class="col-6 col-md-4 col-lg-2">
                <h6 style="font-weight: 700; font-size: 14px; color: #1b2631; margin-bottom: 14px;">{{ __('Destinations') }}</h6>
                <ul class="list-unstyled" style="display: flex; flex-direction: column; gap: 10px;">
                    <li><a href="{{ route('search.index') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">All Destinations</a></li>
                    <li><a href="{{ url('/hotels-in-coxs-bazar') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 600;">Cox's Bazar Hotels</a></li>
                    <li><a href="{{ url('/hotels-in-kolatoli') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Kolatoli Beach Hotels</a></li>
                    <li><a href="{{ url('/hotels-in-inani') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Inani Beach Resorts</a></li>
                    <li><a href="{{ url('/hotels-in-dhaka') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Dhaka Hotels</a></li>
                    <li><a href="{{ url('/hotels-in-sylhet') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Sylhet Resorts</a></li>
                    <li><a href="{{ url('/hotels-in-sajek') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Sajek Valley Cottages</a></li>
                    <li><a href="{{ url('/hotels-in-kuakata') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Kuakata Sea Beach</a></li>
                    <li><a href="{{ url('/hotels-in-sundarban') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Sundarbans Ship Cruise</a></li>
                    <li><a href="{{ url('/hotels-in-tanguar-haor') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Tanguar Haor Houseboats</a></li>
                    <li><a href="{{ url('/hotels-in-saint-martin') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Saint Martin Island</a></li>
                    <li><a href="{{ url('/hotels-in-bandarban') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Bandarban Hill Resorts</a></li>
                    <li><a href="{{ url('/hotels-in-chittagong') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Chittagong Hotels</a></li>

                </ul>
            </div>

            <!-- Column 4: Partner with us -->
            <div class="col-6 col-md-4 col-lg-3">
                <h6 style="font-weight: 700; font-size: 14px; color: #1b2631; margin-bottom: 14px;">{{ __('Partner with us') }}</h6>
                <ul class="list-unstyled" style="display: flex; flex-direction: column; gap: 10px;">
                    <li><a href="{{ route('contact') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Prime Hotel Partner Portal</a></li>
                    <li><a href="{{ route('contact') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Partner Hub</a></li>
                    <li><a href="{{ route('contact') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Advertise on Prime Booking</a></li>
                    <li><a href="{{ route('contact') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Affiliates &amp; Agents</a></li>
                    <li><a href="{{ route('contact') }}" style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Prime Booking API Documentation</a></li>
                </ul>
            </div>

            <!-- Column 5: Get the app (store links: Admin → Settings → Company; blank = not published) -->
            @php
                $pbAppIos = trim((string) \App\Models\SiteSetting::get('app_ios_url', ''));
                $pbAppAndroid = trim((string) \App\Models\SiteSetting::get('app_android_url', ''));
            @endphp
            <div class="col-6 col-md-4 col-lg-3">
                <h6 style="font-weight: 700; font-size: 14px; color: #1b2631; margin-bottom: 14px;">{{ __('Get the app') }}</h6>
                <ul class="list-unstyled" style="display: flex; flex-direction: column; gap: 10px;">
                    <li><a href="{{ $pbAppIos ?: '#' }}" @if($pbAppIos) target="_blank" rel="noopener" @else data-pb-app-missing @endif style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">iOS app</a></li>
                    <li><a href="{{ $pbAppAndroid ?: '#' }}" @if($pbAppAndroid) target="_blank" rel="noopener" @else data-pb-app-missing @endif style="text-decoration: none; font-size: 13px; color: #2067e1; font-weight: 400;">Android app</a></li>
                </ul>

                <!-- App Store Buttons (Pb style) -->
                <div style="margin-top: 16px; display: flex; flex-direction: column; gap: 8px;">
                    <a href="{{ $pbAppIos ?: '#' }}" @if($pbAppIos) target="_blank" rel="noopener" @else data-pb-app-missing @endif style="display: flex; align-items: center; gap: 8px; background: #1b2631; color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 8px; width: fit-content;">
                        <i class="fa-brands fa-apple" style="font-size: 20px;"></i>
                        <div style="line-height: 1.2;">
                            <div style="font-size: 9px; opacity: 0.8;">Download on the</div>
                            <div style="font-size: 13px; font-weight: 700;">App Store</div>
                        </div>
                    </a>
                    <a href="{{ $pbAppAndroid ?: '#' }}" @if($pbAppAndroid) target="_blank" rel="noopener" @else data-pb-app-missing @endif style="display: flex; align-items: center; gap: 8px; background: #1b2631; color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 8px; width: fit-content;">
                        <i class="fa-brands fa-google-play" style="font-size: 18px; color: #4ade80;"></i>
                        <div style="line-height: 1.2;">
                            <div style="font-size: 9px; opacity: 0.8;">Get it on</div>
                            <div style="font-size: 13px; font-weight: 700;">Google Play</div>
                        </div>
                    </a>
                </div>

                <!-- Contact Info -->
                <div style="margin-top: 20px;">
                    <div style="font-size: 12px; color: #475569; margin-bottom: 6px;">
                        <i class="fa-solid fa-phone" style="color: #2067e1; margin-right: 6px;"></i>
                        <strong><a href="{{ tel_href(support_phone()) }}" style="color: #475569; text-decoration: none;">{{ support_phone() ?: '—' }}</a></strong>
                    </div>
                    <div style="font-size: 12px; color: #475569;">
                        <i class="fa-solid fa-envelope" style="color: #2067e1; margin-right: 6px;"></i>
                        <a href="mailto:{{ \App\Models\SiteSetting::get('support_email', 'primebooking.bd@gmail.com') }}" style="color: #475569; text-decoration: none;">{{ \App\Models\SiteSetting::get('support_email', 'primebooking.bd@gmail.com') }}</a>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Divider -->
    <div style="border-top: 1px solid #d1d9e6;"></div>

    <!-- Pb Dark Lower Mega Footer Section -->
    <div style="background-color: #1e2430; color: #ffffff;">

        <!-- Destination Cities Mega Footer Row -->
        <div class="container" style="padding-top: 32px; padding-bottom: 32px;">
            <div class="row g-4">

                <!-- Destination Cities -->
                <div class="col-6 col-md-4 col-lg-2">
                    <h6 style="font-weight: 700; font-size: 13px; color: #ffffff; margin-bottom: 12px; letter-spacing: 0.2px;">Destination Cities</h6>
                    <ul class="list-unstyled" style="display: flex; flex-direction: column; gap: 8px;">
                        <li><a href="{{ url('/hotels-in-coxs-bazar') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Cox's Bazar Hotels</a></li>
                        <li><a href="{{ url('/hotels-in-kolatoli') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Kolatoli Beach Hotels</a></li>
                        <li><a href="{{ url('/hotels-in-inani') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Inani Beach Resorts</a></li>
                        <li><a href="{{ url('/hotels-in-dhaka') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Dhaka Hotels</a></li>
                        <li><a href="{{ url('/hotels-in-sylhet') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Sylhet Resorts</a></li>
                        <li><a href="{{ url('/hotels-in-sajek') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Sajek Valley Cottages</a></li>
                    </ul>
                </div>

                <!-- Beach & Islands (100% Bangladesh) -->
                <div class="col-6 col-md-4 col-lg-2">
                    <h6 style="font-weight: 700; font-size: 13px; color: #ffffff; margin-bottom: 12px; letter-spacing: 0.2px;">Beach &amp; Islands</h6>
                    <ul class="list-unstyled" style="display: flex; flex-direction: column; gap: 8px;">
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Cox\'s Bazar') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Cox's Bazar Sea Beach</a></li>
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Inani Beach') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Inani Marine Drive</a></li>
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Saint Martin') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Saint Martin's Island</a></li>
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Kuakata') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Kuakata Sunset Beach</a></li>
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Kolatoli Beach') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Kolatoli Beach Hotels</a></li>
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Patenga') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Patenga Coastal Stays</a></li>
                    </ul>
                </div>

                <!-- Hill & Nature Escapes (100% Bangladesh) -->
                <div class="col-6 col-md-4 col-lg-2">
                    <h6 style="font-weight: 700; font-size: 13px; color: #ffffff; margin-bottom: 12px; letter-spacing: 0.2px;">Hills &amp; Nature</h6>
                    <ul class="list-unstyled" style="display: flex; flex-direction: column; gap: 8px;">
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Sajek Valley') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Sajek Valley Cottages</a></li>
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Sreemangal') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Sreemangal Tea Estates</a></li>
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Bandarban') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Bandarban Nilgiri Stays</a></li>
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Rangamati') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Rangamati Kaptai Lake</a></li>
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Tanguar Haor') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Tanguar Haor Houseboats</a></li>
                        <li><a href="{{ route('search.index') }}?destination={{ urlencode('Sundarbans') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Sundarbans Mangrove Safari</a></li>
                    </ul>
                </div>

                <!-- Destination Types (SEO Key Landing Pages) -->
                <div class="col-6 col-md-4 col-lg-2">
                    <h6 style="font-weight: 700; font-size: 13px; color: #ffffff; margin-bottom: 12px; letter-spacing: 0.2px;">Popular Stays</h6>
                    <ul class="list-unstyled" style="display: flex; flex-direction: column; gap: 8px;">
                        <li><a href="{{ url('/resorts-in-coxs-bazar') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Cox's Bazar Beach Resorts</a></li>
                        <li><a href="{{ url('/5-star-hotels-in-coxs-bazar') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">5-Star Luxury Hotels</a></li>
                        <li><a href="{{ url('/cheap-hotels-in-coxs-bazar') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Cheap Budget Stays</a></li>
                        <li><a href="{{ url('/hotels-in-tanguar-haor') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Tanguar Haor Houseboat</a></li>
                        <li><a href="{{ url('/hotels-in-sundarban') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Sundarbans Ship Cruise</a></li>
                        <li><a href="{{ url('/hotels-in-sajek') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Sajek Valley Cottages</a></li>
                    </ul>
                </div>

                <!-- Prime Booking Homes -->
                <div class="col-6 col-md-4 col-lg-2">
                    <h6 style="font-weight: 700; font-size: 13px; color: #ffffff; margin-bottom: 12px; letter-spacing: 0.2px;">Prime Booking Homes</h6>
                    <ul class="list-unstyled" style="display: flex; flex-direction: column; gap: 8px;">
                        <li><a href="{{ route('search.index') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Apartments</a></li>
                        <li><a href="{{ route('search.index') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Villas</a></li>
                        <li><a href="{{ route('search.index') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Guesthouses</a></li>
                        <li><a href="{{ route('search.index') }}" style="text-decoration: none; font-size: 12px; color: #cbd5e1; transition: color 0.2s;" onmouseover="this.style.color='#60a5fa'" onmouseout="this.style.color='#cbd5e1'">Host your property</a></li>
                    </ul>
                </div>

                <!-- Payments -->
                <div class="col-6 col-md-4 col-lg-2">
                    <h6 style="font-weight: 700; font-size: 13px; color: #ffffff; margin-bottom: 12px; letter-spacing: 0.2px;">Payments Accepted</h6>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; align-items: center;">
                        {{-- bKash --}}
                        <span style="background: #e2136e; color: #fff; font-weight: 900; font-size: 11px; padding: 4px 8px; border-radius: 6px; box-shadow: 0 2px 6px rgba(226,19,110,0.3); font-family: 'Plus Jakarta Sans', sans-serif;">bKash</span>
                        {{-- Nagad --}}
                        <span style="background: linear-gradient(135deg, #f7941d 0%, #ed1c24 100%); color: #fff; font-weight: 900; font-size: 11px; padding: 4px 8px; border-radius: 6px; box-shadow: 0 2px 6px rgba(247,148,29,0.3); font-family: 'Plus Jakarta Sans', sans-serif;">Nagad</span>
                        {{-- Visa Card --}}
                        <span style="background: #ffffff; padding: 2px 6px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; height: 25px;">
                            <i class="fa-brands fa-cc-visa text-primary" style="font-size: 18px;"></i>
                        </span>
                        {{-- Mastercard --}}
                        <span style="background: #ffffff; padding: 2px 6px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; height: 25px;">
                            <i class="fa-brands fa-cc-mastercard text-danger" style="font-size: 18px;"></i>
                        </span>
                        {{-- Amex --}}
                        <span style="background: #ffffff; padding: 2px 6px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; height: 25px;">
                            <i class="fa-brands fa-cc-amex text-info" style="font-size: 18px;"></i>
                        </span>
                        {{-- SSLCommerz --}}
                        <span style="background: #006eb4; color: #fff; font-weight: 900; font-size: 10px; padding: 4px 8px; border-radius: 6px; font-family: 'Plus Jakarta Sans', sans-serif;">SSL</span>
                    </div>
                    <div style="font-size: 11px; color: #94a3b8; line-height: 1.8;">
                        <i class="fa-solid fa-shield-halved" style="color: #4ade80; margin-right: 5px;"></i>SSL 256-Bit Encrypted<br>
                        <i class="fa-solid fa-headset" style="color: #60a5fa; margin-right: 5px;"></i>{{ support_hours() }} Customer Support<br>
                        <i class="fa-solid fa-envelope" style="color: #f59e0b; margin-right: 5px;"></i><a href="mailto:{{ \App\Models\SiteSetting::get('support_email', 'primebooking.bd@gmail.com') }}" style="color: #60a5fa; text-decoration: none; font-weight: 500;">{{ \App\Models\SiteSetting::get('support_email', 'primebooking.bd@gmail.com') }}</a>
                    </div>
                </div>

            </div>
        </div>

        <!-- Bottom Copyright Bar — Dark Charcoal -->
        <div style="border-top: 1px solid #334155; background-color: #141824;">
            <div class="container" style="padding-top: 16px; padding-bottom: 16px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px;">
                <p style="margin: 0; font-size: 12px; color: #94a3b8;">
                    &copy; {{ \App\Models\SiteSetting::get('company_founded_year', '2006') }} – {{ date('Y') }} {{ \App\Models\SiteSetting::get('company_legal_name', 'Prime Booking Ltd.') }} All rights reserved.
                    &nbsp;·&nbsp; Support: <a href="mailto:{{ \App\Models\SiteSetting::get('support_email', 'primebooking.bd@gmail.com') }}" style="color: #60a5fa; text-decoration: none; font-weight: 500;">{{ \App\Models\SiteSetting::get('support_email', 'primebooking.bd@gmail.com') }}</a>
                    &nbsp;·&nbsp; Trade License: {{ \App\Models\SiteSetting::get('company_trade_license', '19/515') }} &nbsp;·&nbsp; {{ \App\Models\SiteSetting::get('company_city', 'Khulna, Bangladesh') }}
                </p>
                @php $dev = developer_credit(); @endphp
                {{-- Admin → Settings → Company → Developer credit. Blank name keeps the slot (no layout shift). --}}
                <div style="margin: 0; font-size: 11.5px; color: #94a3b8; font-weight: 500;{{ $dev['name'] === '' ? ' visibility: hidden;' : '' }}">
                    Engineered &amp; Maintained by
                    <a @if($dev['phone'] !== '') href="{{ tel_href($dev['phone']) }}" title="Contact Developer: {{ $dev['phone'] }}" @endif class="fw-semibold text-decoration-none" style="color: #60a5fa; transition: color 0.2s;">
                        {{ $dev['name'] }}@if($dev['title'] !== '') <span style="font-weight: 400; font-size: 11px; color: #cbd5e1;">({{ $dev['title'] }})</span>@endif
                    </a>
                </div>
            </div>
        </div>

    </div>

</footer>
@once
<script>
// Store links not set in admin: say so on click instead of jumping to the top of the page.
(function () {
    var note = null;
    document.addEventListener('click', function (e) {
        var link = e.target.closest && e.target.closest('[data-pb-app-missing]');
        if (note && (!link || note.__for !== link)) { note.remove(); note = null; }
        if (!link) return;
        e.preventDefault();
        if (note) return;
        note = document.createElement('div');
        note.__for = link;
        note.setAttribute('role', 'status');
        note.textContent = 'The Prime Booking app is not published yet. The website works on every phone browser.';
        note.style.cssText = 'position:absolute;z-index:1000;max-width:240px;padding:10px 12px;background:#1b2631;color:#fff;border-radius:8px;font-size:12.5px;line-height:1.45;box-shadow:0 8px 24px rgba(0,0,0,.25);';
        document.body.appendChild(note);
        var r = link.getBoundingClientRect();
        note.style.left = Math.max(8, Math.min(r.left + window.scrollX, document.documentElement.clientWidth - note.offsetWidth - 8)) + 'px';
        note.style.top = (r.top + window.scrollY - note.offsetHeight - 8) + 'px';
    });
})();
</script>
@endonce
