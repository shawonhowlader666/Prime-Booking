{{--
    Room type form — one form for admin and vendor, create and edit.
    Expects: $property, $room (Room, new or saved), $action (URL), $cancelUrl.
    Nothing is pre-filled: a detail left blank is shown to guests as "—".
--}}
@php
    use App\Models\CatalogOption as Opt;

    $isAdmin = ($mode ?? null) === 'admin' || in_array(auth()->user()?->role, ['admin', 'super_admin'], true);
    $editing = $room->exists;
    $v = fn (string $field) => old($field, $room->{$field});
    $photos = $editing ? json_decode((string) $room->getRawOriginal('images'), true) : [];
    $photos = array_values(array_filter(is_array($photos) ? $photos : [], 'is_string'));
    $planRows = old('rate_plans', $editing ? $room->ratePlans()->get()->map(fn ($p) => [
        'id' => $p->id, 'name' => $p->name, 'meal_plan' => $p->meal_plan, 'refundable' => $p->refundable,
        'adjustment' => $p->adjustment, 'adjustment_type' => $p->adjustment_type,
        'status' => $p->status, 'cancellation_policy' => $p->cancellation_policy,
        'inclusions' => implode(', ', (array) $p->inclusions),
    ])->all() : []);
    $roomBlockers = $editing ? $room->sellingBlockers() : [];
@endphp

@if($roomBlockers !== [])
    <div class="lf-errors" role="status" style="background:#fffbeb;border-color:#fcd34d;color:#92400e;">
        <strong><i class="fa-solid fa-lock me-1"></i> This room stays offline until it has:</strong>
        <ul>@foreach($roomBlockers as $b)<li>{{ $b }}</li>@endforeach</ul>
    </div>
@endif

@if($errors->any())
    <div class="lf-errors" role="alert">
        <strong><i class="fa-solid fa-circle-exclamation me-1"></i> Please fix {{ $errors->count() === 1 ? 'this' : 'these ' . $errors->count() }} before saving:</strong>
        <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<form action="{{ $action }}" method="POST" enctype="multipart/form-data" data-listing-form data-catalog-add-url="{{ $isAdmin ? route('admin.catalog.store') : '' }}" novalidate>
    @csrf
    @if($editing) @method('PUT') @endif
    <input type="hidden" name="_full_form" value="1">

    <div class="lf-layout">
        <nav class="lf-nav" data-section-nav aria-label="Form sections">
            <a href="#sec-room">Room type</a>
            <a href="#sec-occupancy">Beds & guests</a>
            <a href="#sec-details">Room details</a>
            <a href="#sec-rate">Price & availability</a>
            <a href="#sec-facilities">Facilities</a>
            <a href="#sec-photos">Photos</a>
        </nav>

        <div>
            <section class="lf-card" id="sec-room">
                <h2><i class="fa-solid fa-door-open"></i> Room type</h2>
                <p class="lf-card-help">Pick a name used before or type a new one. A property cannot have two rooms with the same name.</p>
                <div class="row">
                    <div class="col-md-8">
                        <x-listing.option-input name="name" :group="Opt::ROOM_NAME" :value="$room->name" label="Room name" required placeholder="e.g. Deluxe Double Room with Sea View" icon="fa-door-open" :addable="$isAdmin" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_rstatus">Visibility</label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-eye"></i></span>
                            <select id="f_rstatus" name="status" class="form-select">
                                <option value="active" @selected($v('status') !== 'inactive')>Active — guests can book</option>
                                <option value="inactive" @selected($v('status') === 'inactive')>Hidden — not bookable</option>
                            </select>
                        </div>
                        <div class="form-text">Goes on sale only with price, guests, number of rooms, bed type and a photo.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="f_rdesc">Room description<span class="opt">optional</span></label>
                        <textarea id="f_rdesc" name="description" rows="3" maxlength="5000" class="form-control @error('description') is-invalid @enderror" placeholder="What the room is like: layout, view, furniture, who it suits.">{{ $v('description') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>

            <section class="lf-card" id="sec-occupancy">
                <h2><i class="fa-solid fa-bed"></i> Beds &amp; guests</h2>
                <p class="lf-card-help">Search only shows this room to groups that fit.</p>
                <div class="row">
                    <div class="col-md-4">
                        <x-listing.option-input name="bed_type" :group="Opt::BED_TYPE" :value="$room->bed_type" label="Bed type" :required="! $property->allow_incomplete_rooms" placeholder="e.g. 1 King Bed" icon="fa-bed" :addable="$isAdmin" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_adults">Maximum adults<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-user"></i></span>
                            <input type="number" id="f_adults" name="max_adults" min="{{ $editing ? 0 : 1 }}" max="30" class="form-control @error('max_adults') is-invalid @enderror" value="{{ $v('max_adults') }}" @unless($editing) required @endunless placeholder="e.g. 2">
                        </div>
                        @error('max_adults')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_kids">Maximum children</label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-child"></i></span>
                            <input type="number" id="f_kids" name="max_children" min="0" max="20" class="form-control @error('max_children') is-invalid @enderror" value="{{ $v('max_children') ?? 0 }}" placeholder="0">
                        </div>
                        @error('max_children')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @php
                        // Rooms saved before the count existed only know "extra bed: yes".
                        $xbeds = $room->max_extra_beds ?? ($room->extra_bed_allowed ? 1 : null);
                    @endphp
                    <div class="col-md-4">
                        <x-listing.number name="max_extra_beds" label="Extra beds that fit" :value="$xbeds" icon="fa-bed" :max="10" placeholder="0 = none" hint="price is set on the hotel" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.number name="max_baby_cots" label="Baby cots that fit" :value="$room->max_baby_cots" icon="fa-baby" :max="10" placeholder="0 = none" hint="optional" />
                    </div>
                </div>
            </section>

            <section class="lf-card" id="sec-details">
                <h2><i class="fa-solid fa-ruler-combined"></i> Room details</h2>
                <p class="lf-card-help">Leave blank what does not apply; guests then see "—".</p>
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label" for="f_size">Room size (m²)<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-ruler-combined"></i></span>
                            <input type="number" id="f_size" name="room_size_sqm" min="1" max="5000" class="form-control @error('room_size_sqm') is-invalid @enderror" value="{{ $v('room_size_sqm') }}" placeholder="e.g. 32">
                        </div>
                        @error('room_size_sqm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_baths">Bathrooms<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-bath"></i></span>
                            <input type="number" id="f_baths" name="bathroom_count" min="0" max="20" class="form-control" value="{{ $v('bathroom_count') }}" placeholder="e.g. 1">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <x-listing.option-input name="view_type" :group="Opt::VIEW_TYPE" :value="$room->view_type" label="Room view" placeholder="e.g. Sea View" icon="fa-mountain-sun" :addable="$isAdmin" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.option-input name="balcony_type" :group="Opt::BALCONY_TYPE" :value="$room->balcony_type" label="Balcony / window" placeholder="e.g. Private Balcony" icon="fa-window-maximize" :addable="$isAdmin" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.option-input name="smoking_policy" :group="Opt::SMOKING_POLICY" :value="$room->smoking_policy" label="Smoking" placeholder="e.g. Non-Smoking" icon="fa-ban-smoking" :addable="$isAdmin" />
                    </div>
                    <div class="col-md-4">
                        <x-listing.chips name="bathroom_features[]" :group="Opt::BATHROOM_FEATURE" :selected="old('bathroom_features', $room->bathroom_features ?? [])" label="Bathroom features" icon="fa-shower" placeholder="Select features…" />
                    </div>
                </div>
            </section>

            <section class="lf-card" id="sec-rate">
                <h2><i class="fa-solid fa-bangladeshi-taka-sign"></i> Price &amp; availability</h2>
                <p class="lf-card-help">Prices for single dates can be changed later in the availability calendar.</p>
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label" for="f_rprice">Price per night (৳)<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-bangladeshi-taka-sign"></i></span>
                            <input type="number" id="f_rprice" name="price_per_night" min="{{ $room->exists ? 0 : 1 }}" step="1" class="form-control @error('price_per_night') is-invalid @enderror" value="{{ $v('price_per_night') }}" @unless($room->exists) required @endunless placeholder="e.g. 5500">
                        </div>
                        @error('price_per_night')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_rwas">Price before discount (৳)<span class="opt">optional</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-tag"></i></span>
                            <input type="number" id="f_rwas" name="original_price" min="0" step="1" class="form-control" value="{{ $v('original_price') }}" placeholder="e.g. 7000">
                        </div>
                        <div class="form-text">Crossed out only when higher than price.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_units">Rooms of this type<span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text lf-ig-icon"><i class="fa-solid fa-hashtag"></i></span>
                            <input type="number" id="f_units" name="total_rooms" min="1" max="10000" class="form-control @error('total_rooms') is-invalid @enderror" value="{{ $v('total_rooms') }}" required placeholder="e.g. 5">
                        </div>
                        @error('total_rooms')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Identical rooms sold per night.</div>
                    </div>
                    <div class="col-md-4">
                        <div class="lf-switch">
                            <span class="lf-switch-icon"><i class="fa-solid fa-utensils"></i></span>
                            <input type="hidden" name="breakfast_included" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f_bf" name="breakfast_included" value="1" @checked(old('breakfast_included', $room->breakfast_included))>
                            <label for="f_bf"><strong>Breakfast included</strong><small>In the nightly price.</small></label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="lf-switch">
                            <span class="lf-switch-icon"><i class="fa-solid fa-calendar-check"></i></span>
                            <input type="hidden" name="free_cancellation" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="f_rfc" name="free_cancellation" value="1" @checked(old('free_cancellation', $room->free_cancellation))>
                            <label for="f_rfc"><strong>Free cancellation</strong><small>For this room's rate.</small></label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="f_rcxl">Cancellation terms for this room<span class="opt">optional · blank uses the property policy</span></label>
                        <textarea id="f_rcxl" name="cancellation_policy" rows="2" maxlength="5000" class="form-control" placeholder="e.g. Free cancellation up to 24 hours before check-in.">{{ $v('cancellation_policy') }}</textarea>
                    </div>
                    <div class="col-12">
                        <x-listing.chips name="rate_inclusions[]" :group="Opt::RATE_INCLUSION" :selected="old('rate_inclusions', $room->rate_inclusions ?? [])" label="Included with this rate" icon="fa-gift" placeholder="e.g. Parking, Welcome drink…" />
                        <div class="form-text">Listed under the room's price, e.g. Parking, Express check-in, Free WiFi.</div>
                    </div>

                    <div class="col-12 mt-2" data-repeater="rate_plans" data-max="{{ \App\Models\RoomRatePlan::MAX_PER_ROOM }}">
                        <div class="form-label d-flex justify-content-between align-items-center">
                            <span>More offers for this room<span class="opt">optional · e.g. breakfast included, non-refundable saver</span></span>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-repeater-add>+ Add offer</button>
                        </div>
                        <div class="lf-rep-row lf-rep-row--plans lf-rep-head"><span>Offer name</span><span>Meals</span><span>Cancellation</span><span>Price change</span><span>Unit</span><span>Visibility</span><span></span></div>
                        <div data-repeater-body>
                            @foreach($planRows as $row)
                                @include('listing.partials.rate-plan-row', ['row' => $row])
                            @endforeach
                        </div>
                        <template data-repeater-row>@include('listing.partials.rate-plan-row', ['row' => []])</template>
                        <datalist id="pbRateInclusionOptions">@foreach(app(\App\Services\Catalog\CatalogService::class)->labels(Opt::RATE_INCLUSION) as $lbl)<option value="{{ $lbl }}">@endforeach</datalist>
                        <div class="form-text" data-repeater-empty>Only the price above is sold. Add an offer to sell this room a second way, e.g. "Breakfast included" at +৳800 a night, or "Non-refundable" at -10%.</div>
                        <div class="form-text">The price change applies to the room's price on each date, including calendar prices. Guests see every offer as its own line with its own price.</div>
                        @error('rate_plans.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
            </section>

            <section class="lf-card" id="sec-facilities">
                <h2><i class="fa-solid fa-list-check"></i> Room facilities</h2>
                <p class="lf-card-help">Shown on the room card and in room details. Select from the list or click + to add a missing facility.</p>
                <x-listing.chips name="facilities[]" :group="Opt::ROOM_FACILITY" :selected="old('facilities', $room->facilities ?? [])" label="Facilities in this room" icon="fa-list-check" placeholder="Select facilities…" />
            </section>

            <section class="lf-card" id="sec-photos">
                <h2><i class="fa-solid fa-images"></i> Room photos</h2>
                <p class="lf-card-help">The first photo is the room's main photo. These also appear under "Rooms" in the hotel gallery, with the room's name as its own tab. Add at least 4: the bed, the bathroom, the view and the whole room.</p>
                <div data-photo-manager data-max="40">
                    <div class="lf-photo-bar"><span class="form-text m-0">Drag to reorder · <span data-photo-count>0</span> photos</span></div>
                    <div class="lf-photo-grid mb-3" data-photo-grid>
                        @foreach($photos as $i => $p)
                            <div class="lf-photo" data-photo>
                                <input type="hidden" name="existing_images_order[]" value="{{ $p }}">
                                <div class="lf-photo-thumb">
                                    <img src="{{ media_url($p, asset('images/placeholder-hotel.svg')) }}" alt="Room photo {{ $i + 1 }}" loading="lazy">
                                    <span class="lf-photo-badge" data-photo-no>#{{ $i + 1 }}</span>
                                </div>
                                <div class="lf-photo-body">
                                    <div class="lf-photo-actions">
                                        <span class="form-text m-0">Drag to move</span>
                                        <label class="text-danger"><input type="checkbox" name="delete_images[]" value="{{ $p }}" data-photo-delete> Remove</label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <template data-new-photo>
                        <div class="lf-photo" data-photo data-new>
                            <div class="lf-photo-thumb"><img alt="New photo"><span class="lf-photo-badge">New · <span data-photo-size></span></span></div>
                            <div class="lf-photo-body"><div class="lf-photo-actions"><span class="form-text m-0">Uploads on save</span><button type="button" class="btn btn-sm btn-outline-danger py-0" data-photo-cancel>Cancel</button></div></div>
                        </div>
                    </template>
                    <input type="file" name="image_files[]" multiple accept="image/jpeg,image/png,image/webp,image/avif" class="d-none" data-photo-input>
                    <div class="lf-drop" data-photo-drop tabindex="0" role="button" aria-label="Add room photos">
                        <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                        <strong>Add room photos</strong>
                        <small>Click or drop images here · up to 10 MB each · 40 per room</small>
                    </div>
                    @error('image_files.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mt-3">
                    <label class="form-label" for="f_rlinks">Add photos by link<span class="opt">optional · one link per line</span></label>
                    <textarea id="f_rlinks" name="image_urls" rows="2" class="form-control" placeholder="https://…/room.jpg">{{ old('image_urls') }}</textarea>
                </div>
            </section>

            <div class="lf-savebar">
                <span class="lf-savebar-note">{{ $property->name }} @if($editing)· last saved {{ $room->updated_at?->diffForHumans() }}@endif</span>
                <div class="d-flex gap-2">
                    <a href="{{ $cancelUrl }}" class="btn btn-sm btn-light border px-3"><i class="fa-solid fa-xmark me-1"></i> Cancel</a>
                    @unless($editing)
                        <button type="submit" name="after" value="another" class="btn btn-sm btn-outline-primary px-3"><i class="fa-solid fa-plus me-1"></i> Save & add another</button>
                    @endunless
                    <button type="submit" class="btn btn-sm btn-primary px-4 fw-semibold"><i class="fa-solid fa-check me-1"></i> {{ $editing ? 'Save changes' : 'Save room' }}</button>
                </div>
            </div>
        </div>
    </div>
</form>
