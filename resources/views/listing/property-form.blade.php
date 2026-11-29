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

    $sections = array_filter([
        'sec-basics' => 'Property details',
        'sec-location' => 'Location',
        'sec-policies' => 'Policies & check-in',
        'sec-contact' => 'Contact & building',
        'sec-pricing' => 'Price',
        'sec-amenities' => 'Amenities',
        'sec-photos' => 'Photos',
        'sec-video' => 'Video tour',
        'sec-platform' => $isAdmin ? 'Platform settings' : null,
    ]);
@endphp

@if($errors->any())
    <div class="lf-errors" role="alert">
        <strong><i class="fa-solid fa-circle-exclamation me-1"></i> Please fix {{ $errors->count() === 1 ? 'this' : 'these ' . $errors->count() }} before saving:</strong>
        <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<form action="{{ $action }}" method="POST" enctype="multipart/form-data" data-listing-form novalidate>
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
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="f_name">Property name<span class="req">*</span></label>
                        <input type="text" id="f_name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ $v('name') }}" required maxlength="255" placeholder="e.g. Sea Pearl Beach Resort & Spa">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Write the official name only — no city, stars or offers.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_type">Property type<span class="req">*</span></label>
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
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_star">Star rating<span class="req">*</span></label>
                        <select id="f_star" name="star_rating" class="form-select @error('star_rating') is-invalid @enderror" required>
                            @php $curStar = $v('star_rating'); $starChosen = $curStar !== null && $curStar !== ''; @endphp
                            <option value="" disabled @selected(!$starChosen)>Choose…</option>
                            @foreach([5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star'] as $s => $lbl)
                                <option value="{{ $s }}" @selected($starChosen && (int) $curStar === $s)>{{ str_repeat('★', $s) }} {{ $lbl }}</option>
                            @endforeach
                            <option value="0" @selected($starChosen && (int) $curStar === 0)>Not star-rated</option>
                        </select>
                        @error('star_rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="f_snippet">Card highlight<span class="opt">optional · one line on the search result card</span></label>
                        <input type="text" id="f_snippet" name="feature_snippet" class="form-control" value="{{ $v('feature_snippet') }}" maxlength="255" placeholder="e.g. Five-minute walk to Kolatoli beach">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="f_desc">Property description<span class="req">*</span></label>
                        <textarea id="f_desc" name="description" rows="7" maxlength="20000" class="form-control @error('description') is-invalid @enderror" required data-char-count="#f_desc_count" placeholder="What makes the property special, the rooms, food, location and services.">{{ $v('description') }}</textarea>
                        <div class="form-text d-flex justify-content-between"><span>At least 20 characters.</span><span id="f_desc_count"></span></div>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if($isAdmin)
                        <div class="col-md-6">
                            <label class="form-label" for="f_vendor">Property owner (vendor)<span class="opt">blank = listed by Prime Booking</span></label>
                            <select id="f_vendor" name="vendor_id" class="form-select">
                                <option value="">Prime Booking (no vendor)</option>
                                @foreach($vendors as $vd)
                                    <option value="{{ $vd->id }}" @selected((string) $v('vendor_id') === (string) $vd->id)>{{ $vd->name }}{{ $vd->email ? ' — ' . $vd->email : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </section>

            {{-- ── Location ───────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-location">
                <h2><i class="fa-solid fa-location-dot"></i> Location</h2>
                <p class="lf-card-help">Used for search, the map and the "What's nearby" list on the hotel page.</p>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label" for="f_city">City / destination<span class="req">*</span></label>
                        <input type="text" id="f_city" name="city" list="dl_cities" class="form-control @error('city') is-invalid @enderror" value="{{ $v('city') }}" required maxlength="120" autocomplete="off" placeholder="Start typing, e.g. Cox's Bazar">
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
                    <div class="col-md-7">
                        <label class="form-label" for="f_address">Street address<span class="req">*</span></label>
                        <input type="text" id="f_address" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ $v('address') }}" required maxlength="255" placeholder="House, road, area">
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="f_postal">Postal code<span class="opt">optional</span></label>
                        <input type="text" id="f_postal" name="postal_code" class="form-control" value="{{ $v('postal_code') }}" maxlength="20">
                    </div>
                    <div class="col-md-9">
                        <label class="form-label" for="f_landmark">Nearest landmark<span class="opt">optional · shown under the address</span></label>
                        <input type="text" id="f_landmark" name="nearest_landmark" class="form-control" value="{{ $v('nearest_landmark') }}" maxlength="255" placeholder="e.g. Opposite Sugandha beach point">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="f_lat">Latitude<span class="opt">optional</span></label>
                        <input type="number" step="any" id="f_lat" name="latitude" class="form-control @error('latitude') is-invalid @enderror" value="{{ $v('latitude') }}" placeholder="21.42720">
                        @error('latitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="f_lng">Longitude<span class="opt">optional</span></label>
                        <input type="number" step="any" id="f_lng" name="longitude" class="form-control @error('longitude') is-invalid @enderror" value="{{ $v('longitude') }}" placeholder="91.97820">
                        @error('longitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_map">Google Maps link<span class="opt">optional</span></label>
                        <input type="url" id="f_map" name="map_embed_url" class="form-control" value="{{ $v('map_embed_url') }}" maxlength="2000" placeholder="https://maps.app.goo.gl/…">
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

            {{-- ── Policies ───────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-policies">
                <h2><i class="fa-solid fa-clipboard-check"></i> Policies &amp; check-in</h2>
                <p class="lf-card-help">Shown in "Property policies" on the hotel page and on the booking voucher.</p>
                <div class="row g-3">
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label" for="f_ci">Check-in from<span class="req">*</span></label>
                        <input type="time" id="f_ci" name="checkin_time" class="form-control @error('checkin_time') is-invalid @enderror" value="{{ $v('checkin_time') }}" required>
                        @error('checkin_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label" for="f_co">Check-out until<span class="req">*</span></label>
                        <input type="time" id="f_co" name="checkout_time" class="form-control @error('checkout_time') is-invalid @enderror" value="{{ $v('checkout_time') }}" required>
                        @error('checkout_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <x-listing.option-input name="pets_policy" :group="Opt::PETS_POLICY" :value="$property->pets_policy" label="Pet policy" placeholder="e.g. Pets not allowed" />
                    </div>
                    <div class="col-md-6">
                        <div class="lf-switch">
                            <input type="hidden" name="free_cancellation" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f_fc" name="free_cancellation" value="1" @checked(old('free_cancellation', $property->free_cancellation))>
                            <label for="f_fc"><strong>Free cancellation</strong><small>Shows the green "Free cancellation" label. Rooms can override it.</small></label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="lf-switch">
                            <input type="hidden" name="no_credit_card_required" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f_ncc" name="no_credit_card_required" value="1" @checked(old('no_credit_card_required', $property->no_credit_card_required))>
                            <label for="f_ncc"><strong>Book without a credit card</strong><small>Turn on only if guests can really confirm without card details.</small></label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="f_cxl">Cancellation policy<span class="opt">optional</span></label>
                        <textarea id="f_cxl" name="cancellation_policy" rows="2" maxlength="10000" class="form-control" placeholder="e.g. Free cancellation until 48 hours before check-in; after that the first night is charged.">{{ $v('cancellation_policy') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="f_rules">House rules<span class="opt">optional</span></label>
                        <textarea id="f_rules" name="house_rules" rows="3" maxlength="10000" class="form-control" placeholder="e.g. Photo ID required at check-in. Minimum check-in age 18.">{{ $v('house_rules') }}</textarea>
                    </div>
                </div>
            </section>

            {{-- ── Contact & building ─────────────────────────────────────── --}}
            <section class="lf-card" id="sec-contact">
                <h2><i class="fa-solid fa-building"></i> Contact &amp; building</h2>
                <p class="lf-card-help">Facts shown in "About this property". Leave blank what you do not know.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="f_phone">Reservation phone<span class="opt">optional</span></label>
                        <input type="tel" id="f_phone" name="contact_phone" class="form-control" value="{{ $v('contact_phone') }}" maxlength="50" placeholder="+8801…">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_email">Reservation email<span class="opt">optional</span></label>
                        <input type="email" id="f_email" name="contact_email" class="form-control @error('contact_email') is-invalid @enderror" value="{{ $v('contact_email') }}" maxlength="100">
                        @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="f_floors">Number of floors<span class="opt">optional</span></label>
                        <input type="number" id="f_floors" name="total_floors" min="0" max="300" class="form-control" value="{{ $v('total_floors') }}">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="f_nrooms">Total rooms in the building<span class="opt">optional</span></label>
                        <input type="number" id="f_nrooms" name="total_rooms_count" min="0" class="form-control" value="{{ $v('total_rooms_count') }}">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="f_year">Year built / renovated<span class="opt">optional</span></label>
                        <input type="number" id="f_year" name="year_built" min="1800" max="{{ date('Y') + 2 }}" class="form-control" value="{{ $v('year_built') }}">
                    </div>
                    <div class="col-12">
                        <x-listing.chips name="languages_spoken[]" :group="Opt::LANGUAGE" :selected="old('languages_spoken', $property->languages_spoken ?? [])" label="Languages spoken by staff" />
                    </div>
                </div>
            </section>

            {{-- ── Price ──────────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-pricing">
                <h2><i class="fa-solid fa-bangladeshi-taka-sign"></i> Price</h2>
                <p class="lf-card-help">The "from" price on search cards. Each room has its own price in Rooms.</p>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="f_price">Starting price per night (৳)<span class="req">*</span></label>
                        <input type="number" id="f_price" name="price_per_night" min="1" step="1" class="form-control @error('price_per_night') is-invalid @enderror" value="{{ $v('price_per_night') }}" required>
                        @error('price_per_night')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if($editing && ($min = $property->rooms()->where('status', 'active')->where('price_per_night', '>', 0)->min('price_per_night')))
                            <div class="form-text">Cheapest active room: ৳{{ number_format((float) $min) }}.</div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_was">Price before discount (৳)<span class="opt">optional</span></label>
                        <input type="number" id="f_was" name="original_price" min="0" step="1" class="form-control" value="{{ $v('original_price') }}">
                        <div class="form-text">Shown crossed out only when higher than the starting price.</div>
                    </div>
                    <div class="col-md-4">
                        <div class="lf-switch">
                            <input type="hidden" name="is_sold_out" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f_sold" name="is_sold_out" value="1" @checked(old('is_sold_out', $property->is_sold_out))>
                            <label for="f_sold"><strong>Stop sales</strong><small>Shows as sold out for all dates until turned off.</small></label>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ── Amenities ──────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-amenities">
                <h2><i class="fa-solid fa-list-check"></i> Amenities</h2>
                <p class="lf-card-help">Property-wide facilities. Tick what the property has; type a new one if it is missing — it is saved for everyone and never added twice.</p>
                <x-listing.chips name="amenities[]" :group="Opt::PROPERTY_AMENITY" :selected="old('amenities', $property->amenities ?? [])" label="Property amenities" />
            </section>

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
                    @error('gallery_image_files.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @error('existing_gallery_replace.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <label class="form-label" for="f_cover">Upload a separate cover photo<span class="opt">optional</span></label>
                        <input type="file" id="f_cover" name="primary_image_file" accept="image/*" class="form-control @error('primary_image_file') is-invalid @enderror" data-file-preview="#f_cover_preview">
                        @error('primary_image_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Otherwise the photo marked "Cover photo" (or the first one) is used.</div>
                        <div class="mt-2" @if(!$property->primary_image) hidden @endif>
                            <img id="f_cover_preview" class="lf-cover-preview" src="{{ $property->primary_image ? media_url($property->primary_image) : '' }}" alt="Cover photo">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_links">Add photos by link<span class="opt">optional · one link per line</span></label>
                        <textarea id="f_links" name="gallery_images" rows="3" class="form-control" placeholder="https://…/photo1.jpg">{{ old('gallery_images') }}</textarea>
                        <div class="mt-2">
                            <label class="form-label" for="f_linkcat">Category for linked photos</label>
                            <input type="text" id="f_linkcat" name="new_gallery_category" list="dl_gallery_cats" class="form-control" value="{{ old('new_gallery_category') }}" placeholder="{{ $galleryCats['property_views'] ?? 'Property views' }}" maxlength="120">
                        </div>
                    </div>
                </div>
            </section>

            {{-- ── Video ──────────────────────────────────────────────────── --}}
            <section class="lf-card" id="sec-video">
                <h2><i class="fa-solid fa-film"></i> Video tour</h2>
                <p class="lf-card-help">Plays first in the hotel gallery. Google Drive or Facebook share links cannot play — upload the file or use YouTube.</p>
                @if($property->video_url)
                    <div class="mb-3 p-3 border rounded bg-light">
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
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="f_vfile">Upload video file<span class="opt">MP4, WebM or MOV · up to 100 MB</span></label>
                        <input type="file" id="f_vfile" name="video_file" accept="video/mp4,video/webm,video/quicktime" class="form-control @error('video_file') is-invalid @enderror">
                        @error('video_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="f_vurl">…or video link<span class="opt">YouTube or a direct .mp4 link</span></label>
                        <input type="url" id="f_vurl" name="video_url" class="form-control @error('video_url') is-invalid @enderror" value="{{ old('video_url', $property->video_url) }}" maxlength="2000" data-video-preview="#f_vprev" placeholder="https://www.youtube.com/watch?v=…">
                        @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12"><div id="f_vprev" class="lf-preview" hidden></div></div>
                </div>
            </section>

            {{-- ── Platform settings (admin only) ─────────────────────────── --}}
            @if($isAdmin)
                <section class="lf-card lf-admin" id="sec-platform">
                    <h2><i class="fa-solid fa-shield-halved"></i> Platform settings</h2>
                    <p class="lf-card-help">Only admins see these. Guest rating and review count are not editable: they come from approved guest reviews.</p>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="f_status">Listing status</label>
                            <select id="f_status" name="status" class="form-select">
                                @foreach(Form::STATUSES as $st => $lbl)
                                    <option value="{{ $st }}" @selected(old('status', $property->status ?: 'active') === $st || ($st === 'active' && $property->status === 'published'))>{{ $lbl }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">A listing goes live only with at least one active room that has a price.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="f_comm">Commission rate (%)</label>
                            <input type="number" id="f_comm" name="commission_rate" min="0" max="100" step="0.01" class="form-control @error('commission_rate') is-invalid @enderror" value="{{ old('commission_rate', $property->commission_rate) }}">
                            @error('commission_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Blank keeps the current rate.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="f_loc">Location rating (0–10)<span class="opt">optional</span></label>
                            <input type="number" id="f_loc" name="location_score" min="0" max="10" step="0.1" class="form-control @error('location_score') is-invalid @enderror" value="{{ old('location_score', $property->location_score) }}">
                            @error('location_score')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Blank = no location rating shown.</div>
                        </div>
                        <div class="col-md-6">
                            <x-listing.option-input name="ribbon_badge" :group="Opt::RIBBON_BADGE" :value="$property->ribbon_badge" label="Photo ribbon badge" placeholder="Blank = no badge" help="Printed over the hotel photo in search results. Use only a claim that is true." />
                        </div>
                        <div class="col-md-6">
                            <div class="lf-switch">
                                <input type="hidden" name="is_featured" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="f_feat" name="is_featured" value="1" @checked(old('is_featured', $property->is_featured))>
                                <label for="f_feat"><strong>Featured</strong><small>Shown in home page carousels.</small></label>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            <div class="lf-savebar">
                <span class="lf-savebar-note">
                    @if($editing) Last saved {{ $property->updated_at?->diffForHumans() }} @else Fields marked <span class="text-danger">*</span> are required @endif
                </span>
                <div class="d-flex gap-2">
                    <a href="{{ $cancelUrl }}" class="btn btn-light border">Cancel</a>
                    @if(!$editing && $isAdmin)
                        <button type="submit" name="action" value="draft" class="btn btn-outline-secondary">Save as offline draft</button>
                    @endif
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        @if($editing) Save changes @elseif($isAdmin) Save & add rooms @else Submit for review & add rooms @endif
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
