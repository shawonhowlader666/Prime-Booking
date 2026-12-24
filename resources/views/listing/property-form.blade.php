{{--
    Hotel / property form — one form for admin and vendor, create and edit.

    Expects: $property (Property, new or saved), $mode ('admin'|'vendor'), $action (URL),
             $gallery (PropertyFormService::galleryForEditor, [] when creating),
             $vendors (admin only), $cancelUrl.
    Nothing is pre-filled for the editor: every value shown is what was saved or typed.
--}}
@php
    use App\Models\CatalogOption as Opt;
    use App\Services\Property\PropertyFormService as Form;

    $isAdmin   = $mode === 'admin';
    $editing   = $property->exists;
    $catalog   = app(\App\Services\Catalog\CatalogService::class);
    $galleryCats = $catalog->galleryCategories(activeOnly: false);
    $v = fn (string $field, $default = null) => old($field, $property->{$field} ?? $default);

    $cityGroups = app(\App\Services\Geo\BangladeshLocationService::class)->getGroupedDropdownOptions();
    $nearbyRows = old('nearby_places', array_map(fn ($p) => [
        'name' => $p['name'],
        'distance' => $p['distance_km'] === null ? '' : ($p['distance_km'] < 1 ? round($p['distance_km'] * 1000) : $p['distance_km']),
        'unit' => $p['distance_km'] !== null && $p['distance_km'] < 1 ? 'm' : 'km',
        'category' => $p['category'],
    ], $property->exists ? $property->nearby_list : []));
    $nearbyCats = array_keys(\App\Models\Property::NEARBY_CATEGORIES);

    $childRows = old('child_price_rules', $property->exists ? array_map(fn ($r) => [
        'from' => $r['from'], 'to' => $r['to'], 'price' => $r['price'], 'note' => $r['note'],
    ], $property->child_price_list) : []);
    $choices = \App\Models\Property::FACT_CHOICES;
    // "1" / "0" / "" for the yes-no-not stated selects.
    $yn = function (string $field) use ($property) {
        $val = old($field, $property->{$field});
        return $val === null || $val === '' ? '' : ((string) (int) (bool) $val);
    };

    $sections = array_filter([
        'sec-basics' => 'Property details',
        'sec-policies' => 'Policies & check-in',
        'sec-children' => 'Children & extra beds',
        'sec-getting' => 'Getting around',
        'sec-services' => 'Food, parking & internet',
        'sec-contact' => 'Contact & building',
        'sec-pricing' => 'Price',
        'sec-amenities' => 'Amenities',
        'sec-platform' => $isAdmin ? 'Platform settings' : null,
        'sec-photos' => 'Photos',
        'sec-video' => 'Video tour',
        'sec-location' => 'Location',
    ]);
@endphp

@if($errors->any())
    <div class="lf-errors" role="alert">
        <strong><i class="fa-solid fa-circle-exclamation me-1"></i> Please fix {{ $errors->count() === 1 ? 'this' : 'these ' . $errors->count() }} before saving:</strong>
        <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

@if($editing)
    @php
        $blockers = $property->publishBlockers();
        $isLive = in_array($property->status, \App\Models\Property::LIVE_STATUSES, true);
        $soft = $property->completeness['missing'];
    @endphp
    @if($blockers !== [])
        <div class="lf-errors" role="status" style="background:#fffbeb;border-color:#fcd34d;color:#92400e;">
            <strong><i class="fa-solid fa-lock me-1"></i> {{ $isLive ? 'This listing is live but would not pass the publish check today.' : 'This listing cannot go live until it has:' }}</strong>
            <ul>@foreach($blockers as $b)<li>{{ $b }}</li>@endforeach</ul>
        </div>
    @elseif($soft !== [])
        <div class="lf-errors" role="status" style="background:#f0fdfa;border-color:#5eead4;color:#115e59;">
            <strong><i class="fa-solid fa-circle-check me-1"></i> Ready to go live. To match a full hotel page, also add:</strong>
            <ul>@foreach($soft as $m)<li>{{ $m }}</li>@endforeach</ul>
        </div>
    @endif
@endif

<form action="{{ $action }}" method="POST" enctype="multipart/form-data" data-listing-form data-catalog-add-url="{{ $isAdmin ? route('admin.catalog.store') : '' }}" novalidate>
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="lf-layout">
        <nav class="lf-nav" data-section-nav aria-label="Form sections">
            @foreach($sections as $id => $title)<a href="#{{ $id }}">{{ $title }}</a>@endforeach
        </nav>

        <div>
            {{-- ── Property details ───────────────────────────────────────── --}}
            <section class="lf-card" id="sec-basics">
                <h2><i class="fa-solid fa-hotel"></i> Property details</h2>
                <p class="lf-card-help">The name, type and description guests see at the top of the hotel page.</p>
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label" for="f_name">Property name<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-building"></i></span>
                            <input type="text" id="f_name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ $v('name') }}" required maxlength="255" placeholder="e.g. Sea Pearl Beach Resort">
                        </div>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Official name only — no city or offers.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_type">Property type<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-layer-group"></i></span>
                            @php $curType = $v('type'); @endphp
                            <select id="f_type" name="type" class="form-select @error('type') is-invalid @enderror" required>
                                <option value="" disabled @selected(!$curType)>Choose type…</option>
                                @php $typeOptions = $catalog->options(Opt::PROPERTY_TYPE); @endphp
                                @foreach($typeOptions as $to)
                                    <option value="{{ $to->slug }}" @selected(strtolower((string) $curType) === $to->slug)>{{ $to->label }}</option>
                                @endforeach
                                @if($curType && !$typeOptions->contains('slug', strtolower((string) $curType)))
                                    <option value="{{ $curType }}" selected>{{ $catalog->all(Opt::PROPERTY_TYPE)->firstWhere('slug', strtolower((string) $curType))?->label ?? $curType }}</option>
                                @endif
                            </select>
                            @if($isAdmin)
                                <button type="button" class="btn lf-add-opt-btn" data-add-option data-group="{{ Opt::PROPERTY_TYPE }}" data-target="#f_type" data-title="Add property type" title="Add new property type">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            @endif
                        </div>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_star">Star rating<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-star"></i></span>
                            <select id="f_star" name="star_rating" class="form-select @error('star_rating') is-invalid @enderror" required>
                                @php $curStar = $v('star_rating'); $starChosen = $curStar !== null && $curStar !== ''; @endphp
                                <option value="" disabled @selected(!$starChosen)>Choose…</option>
                                @foreach([5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star'] as $s => $lbl)
                                    <option value="{{ $s }}" @selected($starChosen && (int) $curStar === $s)>{{ str_repeat('★', $s) }} {{ $lbl }}</option>
                                @endforeach
                                <option value="0" @selected($starChosen && (int) $curStar === 0)>Not star-rated</option>
                            </select>
                        </div>
                        @error('star_rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="{{ $isAdmin ? 'col-md-8' : 'col-12' }}">
                        <label class="form-label" for="f_snippet">Card highlight<span class="opt">optional · search result line</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-bolt"></i></span>
                            <input type="text" id="f_snippet" name="feature_snippet" class="form-control" value="{{ $v('feature_snippet') }}" maxlength="255" placeholder="e.g. Five-minute walk to Kolatoli beach">
                        </div>
                    </div>
                    @if($isAdmin)
                        <div class="col-md-4">
                            <label class="form-label" for="f_vendor">Property owner<span class="opt">blank = Prime Booking</span></label>
                            <div class="input-group">
                                <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-user-tie"></i></span>
                                <select id="f_vendor" name="vendor_id" class="form-select">
                                    <option value="">Prime Booking (no vendor)</option>
                                    @foreach($vendors as $vd)
                                        <option value="{{ $vd->id }}" @selected((string) $v('vendor_id') === (string) $vd->id)>{{ $vd->name }}{{ $vd->email ? ' — ' . $vd->email : '' }}</option>
                                    @endforeach
                                </select>
                                <a href="{{ route('admin.users.index') }}" target="_blank" rel="noopener" class="btn lf-add-opt-btn" title="Manage / add vendor account">
                                    <i class="fa-solid fa-plus"></i>
                                </a>
                            </div>
                        </div>
                    @endif
                    <div class="col-12">
                        <label class="form-label" for="f_desc">Property description<span class="req">*</span></label>
                        <textarea id="f_desc" name="description" rows="4" maxlength="20000" class="form-control @error('description') is-invalid @enderror" @unless($editing) required @endunless data-char-count="#f_desc_count" placeholder="What makes the property special, the rooms, food, location and services.">{{ $v('description') }}</textarea>
                        <div class="form-text d-flex justify-content-between"><span>At least 20 characters.</span><span id="f_desc_count"></span></div>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>

            {{-- ── Search result card ─────────────────────────────────────── --}}
            <section class="lf-card" id="sec-card">
                <h2><i class="fa-solid fa-id-card"></i> Search result card</h2>
                <p class="lf-card-help">Choose what the hotel's card shows in search results. A ticked part still shows only when its data is real (e.g. "still available" needs rooms left for the guest's dates).</p>
                @php
                    $cardHidden = (array) old('card_show') ? array_diff(array_keys(\App\Models\Property::CARD_PARTS), (array) old('card_show')) : (array) ($property->card_hidden ?? []);
                @endphp
                <input type="hidden" name="_card_show_form" value="1">
                <div class="row g-2 mb-3">
                    @foreach(\App\Models\Property::CARD_PARTS as $partKey => $partLabel)
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="card_show[]" value="{{ $partKey }}" id="f_card_{{ $partKey }}" @checked(! in_array($partKey, $cardHidden, true))>
                                <label class="form-check-label" for="f_card_{{ $partKey }}">{{ $partLabel }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-listing.option-input name="card_deal_badge" :group="Opt::DEAL_BADGE" :value="$property->card_deal_badge" label="Deal badge" placeholder="Blank = no deal badge" help="Shown at the foot of the card, e.g. &quot;VIP Deals&quot;. Use only for a real offer." icon="fa-tag" :addable="$isAdmin" />
                    </div>
                </div>
            </section>

            {{-- ── Policies ───────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-policies">
                <h2><i class="fa-solid fa-clipboard-check"></i> Policies &amp; check-in</h2>
                <p class="lf-card-help">Shown in "Property policies" on the hotel page and on the booking voucher.</p>
                <div class="row">
                    <div class="col-md-3 col-6">
                        <label class="form-label" for="f_ci">Check-in from<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-clock"></i></span>
                            <input type="time" id="f_ci" name="checkin_time" class="form-control @error('checkin_time') is-invalid @enderror" value="{{ $v('checkin_time') }}" required>
                        </div>
                        @error('checkin_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label" for="f_ciu">Check-in until<span class="opt">blank = any time</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-hourglass-end"></i></span>
                            <input type="time" id="f_ciu" name="checkin_until" class="form-control @error('checkin_until') is-invalid @enderror" value="{{ $v('checkin_until') }}">
                        </div>
                        @error('checkin_until')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label" for="f_cof">Check-out from<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-hourglass-start"></i></span>
                            <input type="time" id="f_cof" name="checkout_from" class="form-control @error('checkout_from') is-invalid @enderror" value="{{ $v('checkout_from') }}">
                        </div>
                        @error('checkout_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label" for="f_co">Check-out until<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-clock-rotate-left"></i></span>
                            <input type="time" id="f_co" name="checkout_time" class="form-control @error('checkout_time') is-invalid @enderror" value="{{ $v('checkout_time') }}" required>
                        </div>
                        @error('checkout_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <x-listing.option-input name="pets_policy" :group="Opt::PETS_POLICY" :value="$property->pets_policy" label="Pet policy" placeholder="e.g. Pets not allowed" icon="fa-paw" :addable="$isAdmin" />
                    </div>
                    <div class="col-md-3">
                        <x-listing.option-input name="smoking_policy" :group="Opt::SMOKING_POLICY" :value="$property->smoking_policy" label="Smoking policy" placeholder="e.g. Smoke-free property" icon="fa-ban-smoking" :addable="$isAdmin" />
                    </div>
                    <div class="col-md-6">
                        <x-listing.chips name="payment_methods[]" :group="Opt::PAYMENT_METHOD" :selected="old('payment_methods', $property->payment_methods ?? [])" label="Payment accepted" icon="fa-wallet" placeholder="e.g. bKash…" />
                    </div>
                    <div class="col-md-6">
                        <div class="lf-switch">
                            <span class="lf-switch-icon"><i class="fa-solid fa-calendar-check"></i></span>
                            <input type="hidden" name="free_cancellation" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f_fc" name="free_cancellation" value="1" @checked(old('free_cancellation', $property->free_cancellation))>
                            <label for="f_fc"><strong>Free cancellation</strong><small>Rooms can override.</small></label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="lf-switch">
                            <span class="lf-switch-icon"><i class="fa-solid fa-credit-card"></i></span>
                            <input type="hidden" name="no_credit_card_required" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f_ncc" name="no_credit_card_required" value="1" @checked(old('no_credit_card_required', $property->no_credit_card_required))>
                            <label for="f_ncc"><strong>Book without a credit card</strong><small>Confirm without card.</small></label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="lf-switch">
                            <span class="lf-switch-icon"><i class="fa-solid fa-hotel"></i></span>
                            <input type="hidden" name="pay_at_hotel" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f_pah" name="pay_at_hotel" value="1" @checked(old('pay_at_hotel', $property->pay_at_hotel))>
                            <label for="f_pah"><strong>Pay at the hotel</strong><small>Deposit online, rest at check-in.</small></label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_cxl">Cancellation policy<span class="opt">optional</span></label>
                        <textarea id="f_cxl" name="cancellation_policy" rows="2" maxlength="10000" class="form-control" placeholder="e.g. Free cancellation until 48 hours before check-in.">{{ $v('cancellation_policy') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_rules">House rules<span class="opt">optional</span></label>
                        <textarea id="f_rules" name="house_rules" rows="2" maxlength="10000" class="form-control" placeholder="e.g. Photo ID required at check-in. Minimum age 18.">{{ $v('house_rules') }}</textarea>
                    </div>
                </div>
            </section>

            {{-- ── Children & extra beds ───────────────────────────────────── --}}
            <section class="lf-card" id="sec-children">
                <h2><i class="fa-solid fa-child-reaching"></i> Children &amp; extra beds</h2>
                <p class="lf-card-help">Who may stay and what children and extra beds cost. Families searching with children see the property only when children are allowed. Each room sets how many extra beds and cots fit.</p>
                <div class="row">
                    <div class="col-md-4">
                        <x-listing.choice name="children_allowed" label="Children allowed" :choices="['1' => 'Yes, children are welcome', '0' => 'No — adults only']" :value="$yn('children_allowed')" icon="fa-children" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.choice name="infants_allowed" label="Infants allowed" :choices="['1' => 'Yes, infants are welcome', '0' => 'No infants']" :value="$yn('infants_allowed')" icon="fa-baby" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.number name="min_guest_age" label="Minimum guest age" :value="$property->min_guest_age" icon="fa-id-card" :max="99" placeholder="e.g. 18" suffix="years" hint="blank = all ages" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.number name="infant_age_until" label="Infants are aged 0 to" :value="$property->infant_age_until" icon="fa-baby-carriage" :max="5" placeholder="e.g. 2" suffix="years" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.number name="child_age_until" label="Children are aged up to" :value="$property->child_age_until" icon="fa-child" :min="1" :max="20" placeholder="e.g. 11" suffix="years" help="Older guests count as adults." />
                    </div>
                    <div class="col-md-4">
                        <x-listing.number name="extra_bed_price" label="Extra bed price per night" :value="$property->extra_bed_price" icon="fa-bed" placeholder="e.g. 1500" suffix="৳" hint="blank = no extra beds" />
                    </div>

                    <div class="col-12" data-repeater="child_price_rules" data-max="10">
                        <div class="form-label d-flex justify-content-between align-items-center">
                            <span>Child prices by age<span class="opt">optional · on existing beds, per night</span></span>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add>+ Add age range</button>
                        </div>
                        <div class="lf-rep-row lf-rep-row--kids lf-rep-head"><span>Age from</span><span>Age to</span><span>Price (৳) · blank = free</span><span>Note</span><span></span></div>
                        <div data-repeater-body>
                            @foreach($childRows as $row)
                                @include('listing.partials.child-price-row', ['row' => $row])
                            @endforeach
                        </div>
                        <template data-repeater-row>@include('listing.partials.child-price-row', ['row' => []])</template>
                        <div class="form-text" data-repeater-empty>No child prices added. Add a row for each age range, e.g. 0–5 free, 6–11 ৳800.</div>
                        @error('child_price_rules.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>

            {{-- ── Getting around ──────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-getting">
                <h2><i class="fa-solid fa-plane-arrival"></i> Getting around</h2>
                <p class="lf-card-help">Shown in "Some helpful facts" on the hotel page. A paid airport transfer is offered at checkout at this fee.</p>
                <div class="row">
                    <div class="col-md-4">
                        <x-listing.number name="city_center_distance_km" label="Distance from city centre" :value="$property->city_center_distance_km" icon="fa-city" step="0.1" :max="5000" placeholder="e.g. 1.5" suffix="km" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_airport">Nearest airport<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-plane"></i></span>
                            <input type="text" id="f_airport" name="nearest_airport" class="form-control" value="{{ $v('nearest_airport') }}" maxlength="150" placeholder="e.g. Cox's Bazar Airport (CXB)">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <x-listing.number name="airport_distance_km" label="Distance to airport" :value="$property->airport_distance_km" icon="fa-route" step="0.1" :max="5000" placeholder="e.g. 4" suffix="km" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.number name="airport_travel_minutes" label="Travel time to airport" :value="$property->airport_travel_minutes" icon="fa-stopwatch" :max="1440" placeholder="e.g. 15" suffix="min" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.choice name="airport_transfer" label="Airport transfer" :choices="$choices['airport_transfer']" :value="$property->airport_transfer" icon="fa-van-shuttle" />
                    </div>
                    <div class="col-md-4" data-show-when="#f_airport_transfer=paid">
                        <x-listing.number name="airport_transfer_fee" label="Transfer fee, one way" :value="$property->airport_transfer_fee" icon="fa-bangladeshi-taka-sign" :min="1" placeholder="e.g. 1500" suffix="৳" hint="required for a paid transfer" />
                    </div>
                </div>
            </section>

            {{-- ── Food, parking & internet ────────────────────────────────── --}}
            <section class="lf-card" id="sec-services">
                <h2><i class="fa-solid fa-mug-saucer"></i> Food, parking &amp; internet</h2>
                <p class="lf-card-help">What guests ask most before booking. Paid breakfast is offered at checkout at this price per guest per night, except on rooms that already include it.</p>
                <div class="row">
                    <div class="col-md-4">
                        <x-listing.choice name="breakfast" label="Breakfast" :choices="$choices['breakfast']" :value="$property->breakfast" icon="fa-mug-saucer" />
                    </div>
                    <div class="col-md-4" data-show-when="#f_breakfast=paid">
                        <x-listing.number name="breakfast_charge" label="Breakfast price per guest" :value="$property->breakfast_charge" icon="fa-bangladeshi-taka-sign" :min="1" placeholder="e.g. 600" suffix="৳" hint="required for paid breakfast" />
                    </div>
                    <div class="col-md-4" data-show-when="#f_breakfast=free,paid">
                        <x-listing.chips name="breakfast_types[]" :group="Opt::BREAKFAST_TYPE" :selected="old('breakfast_types', $property->breakfast_types ?? [])" label="Breakfast type" icon="fa-utensils" placeholder="Search or add, e.g. Buffet…" />
                    </div>
                    <div class="col-md-4 col-6">
                        <x-listing.number name="restaurants_count" label="Restaurants" :value="$property->restaurants_count" icon="fa-utensils" :max="500" placeholder="e.g. 2" />
                    </div>
                    <div class="col-md-4 col-6">
                        <x-listing.number name="bars_count" label="Bars / lounges" :value="$property->bars_count" icon="fa-martini-glass" :max="500" placeholder="e.g. 1" />
                    </div>
                    <div class="col-12"><hr class="my-2"></div>
                    <div class="col-md-4">
                        <x-listing.choice name="parking" label="Parking" :choices="$choices['parking']" :value="$property->parking" icon="fa-square-parking" />
                    </div>
                    <div class="col-md-4" data-show-when="#f_parking=free,paid">
                        <x-listing.choice name="parking_location" label="Where" :choices="$choices['parking_location']" :value="$property->parking_location" icon="fa-location-crosshairs" />
                    </div>
                    <div class="col-md-4" data-show-when="#f_parking=paid">
                        <x-listing.number name="parking_fee" label="Parking fee per day" :value="$property->parking_fee" icon="fa-bangladeshi-taka-sign" placeholder="e.g. 300" suffix="৳" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.choice name="internet" label="Internet" :choices="$choices['internet']" :value="$property->internet" icon="fa-wifi" />
                    </div>
                </div>
            </section>

            {{-- ── Contact & building ─────────────────────────────────────── --}}
            <section class="lf-card" id="sec-contact">
                <h2><i class="fa-solid fa-building"></i> Contact &amp; building</h2>
                <p class="lf-card-help">Facts shown in "About this property". Leave blank what you do not know.</p>
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label" for="f_phone">Reservation phone<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-phone"></i></span>
                            <input type="tel" id="f_phone" name="contact_phone" class="form-control" value="{{ $v('contact_phone') }}" maxlength="50" placeholder="+8801…">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_email">Reservation email<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" id="f_email" name="contact_email" class="form-control @error('contact_email') is-invalid @enderror" value="{{ $v('contact_email') }}" maxlength="100" placeholder="booking@hotel.com">
                        </div>
                        @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_floors">Number of floors<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-stairs"></i></span>
                            <input type="number" id="f_floors" name="total_floors" min="0" max="300" class="form-control" value="{{ $v('total_floors') }}" placeholder="e.g. 10">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_nrooms">Total rooms in building<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-door-open"></i></span>
                            <input type="number" id="f_nrooms" name="total_rooms_count" min="0" class="form-control" value="{{ $v('total_rooms_count') }}" placeholder="e.g. 120">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_year">Year opened<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-calendar-days"></i></span>
                            <input type="number" id="f_year" name="year_built" min="1800" max="{{ date('Y') + 2 }}" class="form-control @error('year_built') is-invalid @enderror" value="{{ $v('year_built') }}" placeholder="e.g. 2015">
                        </div>
                        @error('year_built')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <x-listing.number name="year_renovated" label="Year last renovated" :value="$property->year_renovated" icon="fa-paint-roller" :min="1800" :max="(int) date('Y') + 2" placeholder="e.g. 2023" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.number name="room_voltage" label="Room voltage" :value="$property->room_voltage" icon="fa-plug" :min="100" :max="400" placeholder="e.g. 220" suffix="V" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.chips name="languages_spoken[]" :group="Opt::LANGUAGE" :selected="old('languages_spoken', $property->languages_spoken ?? [])" label="Languages spoken by staff" icon="fa-language" placeholder="Search or add language…" />
                    </div>
                </div>
            </section>

            {{-- ── Price ──────────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-pricing">
                <h2><i class="fa-solid fa-bangladeshi-taka-sign"></i> Price</h2>
                <p class="lf-card-help">The "from" price on search cards. Each room has its own price in Rooms.</p>
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label" for="f_price">Starting price per night (৳)<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-bangladeshi-taka-sign"></i></span>
                            <input type="number" id="f_price" name="price_per_night" min="{{ $editing ? 0 : 1 }}" step="1" class="form-control @error('price_per_night') is-invalid @enderror" value="{{ ($pp = $v('price_per_night')) !== null && (float) $pp > 0 ? (float) $pp : ($editing ? '' : $pp) }}" @unless($editing) required @endunless placeholder="e.g. 5500">
                        </div>
                        @error('price_per_night')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if($editing && ($min = $property->rooms()->where('status', 'active')->where('price_per_night', '>', 0)->min('price_per_night')))
                            <div class="form-text">Cheapest active room: ৳{{ number_format((float) $min) }}.</div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_was">Price before discount (৳)<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-tag"></i></span>
                            <input type="number" id="f_was" name="original_price" min="0" step="1" class="form-control" value="{{ $v('original_price') }}" placeholder="e.g. 7000">
                        </div>
                        <div class="form-text">Crossed out only when higher than starting price.</div>
                    </div>
                    <div class="col-md-4">
                        <div class="lf-switch">
                            <span class="lf-switch-icon"><i class="fa-solid fa-ban"></i></span>
                            <input type="hidden" name="is_sold_out" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f_sold" name="is_sold_out" value="1" @checked(old('is_sold_out', $property->is_sold_out))>
                            <label for="f_sold"><strong>Stop sales</strong><small>Shows as sold out for all dates until turned off.</small></label>
                        </div>
                    </div>
                    @php $platformTax = rtrim(rtrim(number_format(app(\App\Services\Booking\BookingPriceCalculator::class)->taxRatePercent(), 2), '0'), '.'); @endphp
                    <div class="col-md-4">
                        <x-listing.number name="service_charge_percent" label="Service charge" :value="$property->service_charge_percent" icon="fa-bell-concierge" step="0.01" :max="50" placeholder="e.g. 10" suffix="%" hint="blank = none" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.number name="vat_percent" label="VAT" :value="$property->vat_percent" icon="fa-percent" step="0.01" :max="50" placeholder="e.g. 15" suffix="%" :hint="'blank = platform rate ' . $platformTax . '%'" />
                    </div>
                    <div class="col-md-4">
                        <div class="form-text mt-md-4">Room prices are before tax ("++"). At checkout the guest pays the service charge on the room price, then VAT on room price plus service charge.</div>
                    </div>
                </div>
            </section>

            {{-- ── Amenities ──────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-amenities">
                <h2><i class="fa-solid fa-list-check"></i> Amenities</h2>
                <p class="lf-card-help">Property-wide facilities. Tick what the property has; type a new one if it is missing — it is saved for everyone and never added twice.</p>
                <x-listing.chips name="amenities[]" :group="Opt::PROPERTY_AMENITY" :selected="old('amenities', $property->amenities ?? [])" label="Property amenities" />
                <div class="mt-3">
                    <x-listing.chips name="accessibility[]" :group="Opt::ACCESSIBILITY" :selected="old('accessibility', $property->accessibility ?? [])" label="Accessibility" icon="fa-wheelchair" placeholder="e.g. Wheelchair-accessible lift…" />
                </div>
            </section>

            {{-- ── Platform settings (admin only) ─────────────────────────── --}}
            @if($isAdmin)
                <section class="lf-card lf-admin" id="sec-platform">
                    <h2><i class="fa-solid fa-shield-halved"></i> Platform settings</h2>
                    <p class="lf-card-help">Only admins see these. Guest rating and review count are not editable: they come from approved guest reviews.</p>
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label" for="f_status">Listing status</label>
                            <div class="input-group">
                                <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-toggle-on"></i></span>
                                <select id="f_status" name="status" class="form-select">
                                    @foreach(Form::STATUSES as $st => $lbl)
                                        <option value="{{ $st }}" @selected(old('status', $property->status ?: 'active') === $st || ($st === 'active' && $property->status === 'published'))>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-text">Live only when the publish check passes (box at the top of this page).</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="f_comm">Commission rate (%)</label>
                            <div class="input-group">
                                <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-percent"></i></span>
                                <input type="number" id="f_comm" name="commission_rate" min="0" max="100" step="0.01" class="form-control @error('commission_rate') is-invalid @enderror" value="{{ old('commission_rate', $property->commission_rate) }}" placeholder="e.g. 15">
                            </div>
                            @error('commission_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @php $platformRate = rtrim(rtrim(number_format(\App\Services\AccountingService::defaultCommissionRate(), 2), '0'), '.'); @endphp
                            <div class="form-text">
                                @if($editing) Blank keeps the current rate. @else Blank = platform default {{ $platformRate }}%. @endif
                                <a href="{{ route('admin.settings.index') }}" target="_blank" rel="noopener">Change default</a>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="f_loc">Location rating (0–10)<span class="opt">optional</span></label>
                            <div class="input-group">
                                <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-map-pin"></i></span>
                                <input type="number" id="f_loc" name="location_score" min="0" max="10" step="0.1" class="form-control @error('location_score') is-invalid @enderror" value="{{ old('location_score', $property->location_score) }}" placeholder="e.g. 8.5">
                            </div>
                            @error('location_score')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Blank = no location rating shown.</div>
                        </div>
                        <div class="col-12"><div class="form-label mb-0 mt-1">Rating on another booking site<span class="opt">optional · shown with the site's name and link until this hotel has its own reviews</span></div></div>
                        <div class="col-md-3">
                            <label class="form-label" for="f_ext_src">Site name</label>
                            <input type="text" id="f_ext_src" name="external_rating_source" class="form-control" maxlength="60" value="{{ old('external_rating_source', $property->external_rating_source) }}" placeholder="e.g. Agoda">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="f_ext_score">Score (0–10)</label>
                            <input type="number" id="f_ext_score" name="external_rating_score" min="0" max="10" step="0.1" class="form-control" value="{{ old('external_rating_score', $property->external_rating_score) }}" placeholder="7.8">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="f_ext_label">Label</label>
                            <input type="text" id="f_ext_label" name="external_rating_label" maxlength="40" class="form-control" value="{{ old('external_rating_label', $property->external_rating_label) }}" placeholder="Very good">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="f_ext_count">Reviews</label>
                            <input type="number" id="f_ext_count" name="external_rating_count" min="0" class="form-control" value="{{ old('external_rating_count', $property->external_rating_count) }}" placeholder="434">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="f_ext_url">Link to the rating</label>
                            <input type="url" id="f_ext_url" name="external_rating_url" maxlength="500" class="form-control" value="{{ old('external_rating_url', $property->external_rating_url) }}" placeholder="https://…">
                        </div>
                        <div class="col-md-4">
                            <x-listing.option-input name="ribbon_badge" :group="Opt::RIBBON_BADGE" :value="$property->ribbon_badge" label="Photo ribbon badge" placeholder="Blank = no badge" help="Printed over the hotel photo in search results. Use only a claim that is true." icon="fa-award" :addable="$isAdmin" />
                        </div>
                        <div class="col-md-4">
                            <div class="lf-switch">
                                <span class="lf-switch-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
                                <input type="hidden" name="allow_incomplete_rooms" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="f_incomplete" name="allow_incomplete_rooms" value="1" @checked(old('allow_incomplete_rooms', $property->allow_incomplete_rooms))>
                                <label for="f_incomplete"><strong>Go live with missing room details</strong><small>This hotel only: rooms sell without max adults or bed type; blanks stay hidden.</small></label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="lf-switch">
                                <span class="lf-switch-icon"><i class="fa-solid fa-crown"></i></span>
                                <input type="hidden" name="is_featured" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="f_feat" name="is_featured" value="1" @checked(old('is_featured', $property->is_featured))>
                                <label for="f_feat"><strong>Featured</strong><small>Shown in home carousels.</small></label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="lf-switch">
                                <span class="lf-switch-icon"><i class="fa-solid fa-thumbs-up"></i></span>
                                <input type="hidden" name="is_preferred" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="f_pref" name="is_preferred" value="1" @checked(old('is_preferred', $property->is_preferred))>
                                <label for="f_pref"><strong>Prime Booking Preferred</strong><small>Preferred badge &amp; higher rank.</small></label>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            {{-- ── Photos ─────────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-photos">
                <h2><i class="fa-solid fa-images"></i> Photos</h2>
                <p class="lf-card-help">Each photo goes under a category; each category is a tab in the hotel photo gallery. Room photos are added per room.</p>

                <datalist id="dl_gallery_cats">
                    @foreach($catalog->options(Opt::GALLERY_CATEGORY) as $gc)
                        <option value="{{ $gc->label }}" data-key="{{ $gc->slug }}"></option>
                    @endforeach
                </datalist>

                <div data-photo-manager data-indexed="existing_gallery" data-max="40">
                    <div class="lf-photo-bar">
                        <button type="button" class="active" data-photo-filter="all">All (<span>0</span>)</button>
                        @foreach($galleryCats as $key => $lbl)
                            <button type="button" data-photo-filter="{{ $key }}">{{ $lbl }} (<span>0</span>)</button>
                        @endforeach
                        <span class="ms-auto form-text m-0">Drag photos to reorder · <span data-photo-count>0</span> photos</span>
                    </div>

                    <div class="lf-photo-grid mb-3" data-photo-grid>
                        @foreach($gallery as $i => $g)
                            <div class="lf-photo {{ $g['is_cover'] ? 'is-cover' : '' }}" data-photo data-cat="{{ $g['category'] }}">
                                <input type="hidden" name="existing_gallery[{{ $i }}][url]" value="{{ $g['url'] }}">
                                <div class="lf-photo-thumb">
                                    <img src="{{ media_url($g['url'], asset('images/placeholder-hotel.svg')) }}" alt="{{ $g['title'] }}" loading="lazy">
                                    <span class="lf-photo-badge" data-photo-no>#{{ $i + 1 }}</span>
                                </div>
                                <div class="lf-photo-body">
                                    <input type="text" class="form-control" name="existing_gallery[{{ $i }}][category]" list="dl_gallery_cats" value="{{ $galleryCats[$g['category']] ?? $g['category'] }}" data-photo-category aria-label="Photo category" maxlength="120">
                                    <input type="text" class="form-control" name="existing_gallery[{{ $i }}][title]" value="{{ $g['title'] }}" placeholder="Caption" aria-label="Caption" maxlength="150">
                                    <input type="file" class="form-control" name="existing_gallery_replace[{{ $i }}]" accept="image/*" aria-label="Replace this photo">
                                    <div class="lf-photo-actions">
                                        <label><input type="radio" name="set_primary_image_url" value="{{ $g['url'] }}" data-photo-cover @checked($g['is_cover'])> Cover photo</label>
                                        <label class="text-danger"><input type="checkbox" name="existing_gallery[{{ $i }}][delete]" value="1" data-photo-delete> Remove</label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <template data-new-photo>
                        <div class="lf-photo" data-photo data-new data-cat="property_views">
                            <div class="lf-photo-thumb"><img alt="New photo"><span class="lf-photo-badge">New · <span data-photo-size></span></span></div>
                            <div class="lf-photo-body">
                                <input type="text" class="form-control" name="gallery_image_categories[]" list="dl_gallery_cats" value="{{ $galleryCats['property_views'] ?? 'Property views' }}" data-photo-category aria-label="Photo category" maxlength="120">
                                <input type="text" class="form-control" name="gallery_image_captions[]" placeholder="Caption" data-photo-caption aria-label="Caption" maxlength="150">
                                <div class="lf-photo-actions"><span class="form-text m-0">Uploads on save</span><button type="button" class="btn btn-sm btn-outline-danger py-0" data-photo-cancel>Cancel</button></div>
                            </div>
                        </div>
                    </template>

                    <input type="file" name="gallery_image_files[]" multiple accept="image/jpeg,image/png,image/webp,image/avif" class="d-none" data-photo-input>
                    <div class="lf-drop" data-photo-drop tabindex="0" role="button" aria-label="Add photos">
                        <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                        <strong>Add photos</strong>
                        <small>Click or drop images here · JPG, PNG, WebP or AVIF · up to 10 MB each · 40 per save</small>
                    </div>
                    <div class="form-text mt-2">Type a new category name in a photo's category box to create a new gallery tab (for example "Rooftop pool").</div>
                    <div class="form-text">Guests book more with at least 25 photos: the building, lobby, every facility (restaurant, pool, gym, spa, kids' area) and the view.</div>
                    @error('gallery_image_files.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @error('existing_gallery_replace.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row mt-1">
                    <div class="col-md-4">
                        <label class="form-label" for="f_cover">Upload a separate cover photo<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-image"></i></span>
                            <input type="file" id="f_cover" name="primary_image_file" accept="image/*" class="form-control @error('primary_image_file') is-invalid @enderror" data-file-preview="#f_cover_preview">
                        </div>
                        @error('primary_image_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Otherwise the "Cover photo" is used.</div>
                        <div class="mt-2" @if(!$property->primary_image) hidden @endif>
                            <img id="f_cover_preview" class="lf-cover-preview" src="{{ $property->primary_image ? media_url($property->primary_image) : '' }}" alt="Cover photo">
                        </div>
                    </div>
                </div>
            </section>

            {{-- ── Video ──────────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-video">
                <h2><i class="fa-solid fa-film"></i> Video tour</h2>
                <p class="lf-card-help">Plays first in the hotel gallery. Google Drive or Facebook share links cannot play — upload the file or use YouTube.</p>
                @if($property->video_url)
                    <div class="mb-2 p-2 border rounded bg-light">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                            <strong class="small">Current video</strong>
                            <label class="text-danger small m-0"><input type="checkbox" name="remove_video" value="1" class="form-check-input me-1"> Remove video</label>
                        </div>
                        @if(str_contains($property->video_url, 'youtube.com/embed/'))
                            <div class="ratio ratio-16x9" style="max-width:480px"><iframe src="{{ $property->video_url }}" title="Current video" allowfullscreen loading="lazy"></iframe></div>
                        @else
                            <video src="{{ media_url($property->video_url) }}" controls preload="metadata" style="max-width:480px;width:100%;background:#000;border-radius:6px"></video>
                        @endif
                    </div>
                @endif
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label" for="f_vfile">Upload video file<span class="opt">MP4, WebM or MOV · up to 100 MB</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-file-video"></i></span>
                            <input type="file" id="f_vfile" name="video_file" accept="video/mp4,video/webm,video/quicktime" class="form-control @error('video_file') is-invalid @enderror">
                        </div>
                        @error('video_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_vurl">…or video link<span class="opt">YouTube or a direct .mp4 link</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-brands fa-youtube"></i></span>
                            <input type="url" id="f_vurl" name="video_url" class="form-control @error('video_url') is-invalid @enderror" value="{{ old('video_url', $property->video_url) }}" maxlength="2000" data-video-preview="#f_vprev" placeholder="https://www.youtube.com/watch?v=…">
                        </div>
                        @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12"><div id="f_vprev" class="lf-preview" hidden></div></div>
                </div>
            </section>

            {{-- ── Location ───────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-location">
                <h2><i class="fa-solid fa-location-dot"></i> Location</h2>
                <p class="lf-card-help">Used for search, the map and the "What's nearby" list on the hotel page.</p>
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label" for="f_city">City / destination<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-city"></i></span>
                            <input type="text" id="f_city" name="city" list="dl_cities" class="form-control @error('city') is-invalid @enderror" value="{{ $v('city') }}" required maxlength="120" autocomplete="off" placeholder="e.g. Cox's Bazar">
                        </div>
                        <datalist id="dl_cities">
                            @php $seenCity = []; @endphp
                            @foreach($cityGroups as $opts)
                                @foreach($opts as $o)
                                    {{-- Same name in another district stays listed, with its district shown beside it. --}}
                                    @continue(isset($seenCity[$o['label']]))
                                    @php $seenCity[$o['label']] = true; @endphp
                                    <option value="{{ $o['value'] }}" data-lat="{{ $o['lat'] ?? '' }}" data-lng="{{ $o['lng'] ?? '' }}">{{ $o['label'] }}</option>
                                @endforeach
                            @endforeach
                        </datalist>
                        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_area">Area / neighbourhood<span class="opt">optional · search filter</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-map-location-dot"></i></span>
                            <input type="text" id="f_area" name="area" list="dl_areas" class="form-control @error('area') is-invalid @enderror" value="{{ $v('area') }}" maxlength="120" autocomplete="off" placeholder="e.g. Kolatoli, Gulshan 2">
                        </div>
                        {{-- Areas other listings already use, so one area is never spelt two ways. --}}
                        <datalist id="dl_areas">
                            @foreach(\App\Models\Property::whereNotNull('area')->where('area', '!=', '')->distinct()->orderBy('area')->limit(500)->pluck('area') as $areaName)
                                <option value="{{ $areaName }}"></option>
                            @endforeach
                        </datalist>
                        @error('area')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_address">Street address<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-road"></i></span>
                            <input type="text" id="f_address" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ $v('address') }}" required maxlength="255" placeholder="House, road, area">
                        </div>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_postal">Postal code<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-envelope-open-text"></i></span>
                            <input type="text" id="f_postal" name="postal_code" class="form-control" value="{{ $v('postal_code') }}" maxlength="20" placeholder="e.g. 4700">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_landmark">Nearest landmark<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-landmark"></i></span>
                            <input type="text" id="f_landmark" name="nearest_landmark" class="form-control" value="{{ $v('nearest_landmark') }}" maxlength="255" placeholder="e.g. Opposite Sugandha beach">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_lat">Latitude<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-compass"></i></span>
                            <input type="number" step="any" id="f_lat" name="latitude" class="form-control @error('latitude') is-invalid @enderror" value="{{ $v('latitude') }}" placeholder="21.42720">
                        </div>
                        @error('latitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_lng">Longitude<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-compass"></i></span>
                            <input type="number" step="any" id="f_lng" name="longitude" class="form-control @error('longitude') is-invalid @enderror" value="{{ $v('longitude') }}" placeholder="91.97820">
                        </div>
                        @error('longitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="f_map">Google Maps link<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-map-location-dot"></i></span>
                            <input type="url" id="f_map" name="map_embed_url" class="form-control" value="{{ $v('map_embed_url') }}" maxlength="2000" placeholder="https://maps.app.goo.gl/…">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="lf-map" data-map-picker data-lat="#f_lat" data-lng="#f_lng" data-city="#f_city" role="application" aria-label="Map: click to place the property pin"></div>
                        <div class="form-text d-flex justify-content-between flex-wrap gap-2">
                            <span>Click the map or drag the pin to set the exact position. Choosing a city only moves the map.</span>
                            <button type="button" class="btn btn-link btn-sm p-0" data-clear-pin>Remove pin</button>
                        </div>
                    </div>

                    <div class="col-12" data-repeater="nearby_places" data-max="30">
                        <div class="form-label d-flex justify-content-between align-items-center">
                            <span>What's nearby<span class="opt">optional · up to 30 places</span></span>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add>+ Add place</button>
                        </div>
                        <div class="lf-rep-row lf-rep-head"><span>Place name</span><span>Distance</span><span>Unit</span><span>Type</span><span></span></div>
                        <div data-repeater-body>
                            @foreach($nearbyRows as $row)
                                @include('listing.partials.nearby-row', ['row' => $row, 'cats' => $nearbyCats])
                            @endforeach
                        </div>
                        <template data-repeater-row>@include('listing.partials.nearby-row', ['row' => [], 'cats' => $nearbyCats])</template>
                        <div class="form-text" data-repeater-empty>No places added yet.</div>
                        @error('nearby_places.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>

            <div class="lf-savebar">
                <span class="lf-savebar-note">
                    @if($editing) Last saved {{ $property->updated_at?->diffForHumans() }} @else Fields marked <span class="text-danger">*</span> are required @endif
                </span>
                <div class="d-flex gap-2">
                    <a href="{{ $cancelUrl }}" class="btn btn-sm btn-light border px-3"><i class="fa-solid fa-xmark me-1"></i> Cancel</a>
                    @if(!$editing && $isAdmin)
                        <button type="submit" name="action" value="draft" class="btn btn-sm btn-outline-secondary px-3"><i class="fa-solid fa-file-pen me-1"></i> Save as offline draft</button>
                    @endif
                    <button type="submit" class="btn btn-sm btn-primary px-4 fw-semibold">
                        <i class="fa-solid fa-check me-1"></i>
                        @if($editing) Save changes @elseif($isAdmin) Save & add rooms @else Submit for review & add rooms @endif
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
