@extends('layouts.admin')
@php $opened = $hotel->exists && $hotel->state !== 'draft'; @endphp
@section('title', ($hotel->exists ? 'Edit PMS Account' : 'Open PMS Account') . ' | PRIME BOOKING Admin')

@section('content')
<div class="page-header-card">
    <h1 class="page-title m-0">{{ $hotel->exists ? 'Edit ' . $hotel->name : 'Open a hotel PMS account' }}</h1>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house me-1"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ route('admin.pms.index') }}">Hotel PMS</a>
        <span class="sep">-</span><strong style="color:#333;">{{ $hotel->exists ? $hotel->code : 'New account' }}</strong>
    </div>
</div>

<div class="page-content-area">
    @include('admin.pms._messages')

    @if(! $hotel->exists)
        <div class="form-card mb-3">
            <label class="form-label" for="pickProperty">Is this hotel already on Prime Booking?</label>
            <select id="pickProperty" class="form-select" style="max-width:460px;" onchange="location.href = '{{ route('admin.pms.create') }}' + (this.value ? '?property=' + this.value : '')">
                <option value="">No, or link it later</option>
                @foreach($properties as $property)
                    <option value="{{ $property->id }}" @selected((int) $hotel->property_id === $property->id)>{{ $property->name }}{{ $property->city ? ' — ' . $property->city : '' }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ $hotel->exists ? route('admin.pms.update', $hotel) : route('admin.pms.store') }}">
        @csrf
        @if($hotel->exists) @method('PUT') @elseif($hotel->property_id)<input type="hidden" name="property_id" value="{{ $hotel->property_id }}">@endif

        <div class="form-card mb-3">
            <div class="form-section-title"><i class="fa-solid fa-hotel me-1"></i> Hotel</div>
            <div class="row g-3">
                <x-pms-field name="name" label="Hotel name" :value="$hotel->name" required class="col-md-6" />
                <div class="col-md-3">
                    <label class="form-label" for="star_rating">Star rating *</label>
                    <select id="star_rating" name="star_rating" class="form-select" required>
                        @if(! $hotel->exists && $hotel->star_rating === null)<option value="" disabled selected>Choose</option>@endif
                        @for($star = 0; $star <= 7; $star++)
                            <option value="{{ $star }}" @selected((string) old('star_rating', $hotel->star_rating) === (string) $star)>{{ $star === 0 ? 'No star (guest house, boarding)' : $star . ' star' }}</option>
                        @endfor
                    </select>
                </div>
                <x-pms-field name="phone" label="Phone" :value="$hotel->phone" required class="col-md-3" />
                <x-pms-field name="address" label="Address" :value="$hotel->address" required class="col-md-6" />
                <x-pms-field name="city" label="City / district" :value="$hotel->city" required class="col-md-3" />
                <x-pms-field name="email" label="Hotel e-mail" type="email" :value="$hotel->email" class="col-md-3" />
                <div class="col-md-6">
                    <label class="form-label" for="domain">Hotel's own web address (optional)</label>
                    <input id="domain" name="domain" class="form-control @error('domain') is-invalid @enderror" value="{{ old('domain', $hotel->domain) }}" maxlength="191" placeholder="hotelpospbilash.com" autocapitalize="none" spellcheck="false">
                    <small class="text-muted">The hotel signs in there and sees its own name. First buy the domain, add it as a website in hPanel, and connect it. Until it works, the shared address is used.</small>
                </div>
                @if($hotel->exists && ! $hotel->property_id)
                    <div class="col-md-6">
                        <label class="form-label" for="property_id">Link to a Prime Booking hotel</label>
                        <select id="property_id" name="property_id" class="form-select">
                            <option value="">Not on Prime Booking</option>
                            @foreach($properties as $property)
                                <option value="{{ $property->id }}" @selected((int) old('property_id') === $property->id)>{{ $property->name }}{{ $property->city ? ' — ' . $property->city : '' }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">This cannot be changed after saving.</small>
                    </div>
                @endif
            </div>
        </div>

        @if(! $opened)
            <div class="form-card mb-3">
                <div class="form-section-title"><i class="fa-solid fa-user-tie me-1"></i> Owner</div>
                <div class="row g-3">
                    <x-pms-field name="owner_name" label="Full name" :value="$hotel->owner_name" required class="col-md-4" />
                    <x-pms-field name="owner_email" label="E-mail (used to sign in)" type="email" :value="$hotel->owner_email" required class="col-md-4" />
                    <x-pms-field name="owner_phone" label="Mobile" :value="$hotel->owner_phone" required class="col-md-4" maxlength="30" />
                </div>
            </div>
        @endif

        <div class="form-card mb-3">
            <div class="form-section-title"><i class="fa-solid fa-layer-group me-1"></i> Plan and rates</div>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label" for="package_id">Package</label>
                    <select id="package_id" name="package_id" class="form-select">
                        <option value="">Custom (own name and price)</option>
                        @foreach($packages as $package)<option value="{{ $package->id }}" @selected((int) old('package_id', $hotel->package_id) === $package->id) data-fee="{{ (float) $package->monthly_fee }}" data-modules="{{ json_encode($package->modules) }}" data-off="{{ json_encode($package->menus_off) }}">{{ $package->name }}, ৳{{ number_format((float) $package->monthly_fee) }}</option>@endforeach
                    </select>
                </div>
                <x-pms-field name="plan" label="Name of the custom plan" :value="$hotel->plan" class="col-md-3" maxlength="50" />
                <x-pms-field name="monthly_fee" label="Monthly fee (BDT)" type="number" :value="$hotel->monthly_fee" required min="0" step="0.01" class="col-md-3" />
                <x-pms-field name="expires_on" label="Valid until (locked after this day)" type="date" :value="$hotel->expires_on?->toDateString()" class="col-md-3" />
                <div class="col-md-3">
                    <label class="form-label" for="subscription_status">Subscription *</label>
                    <select id="subscription_status" name="subscription_status" class="form-select">
                        @foreach(['ACTIVE' => 'Active', 'TRIAL' => 'Trial', 'SUSPENDED' => 'Suspended', 'EXPIRED' => 'Expired'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('subscription_status', $hotel->subscription_status ?? 'ACTIVE') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <x-pms-field name="tax_percentage" label="VAT % (0 if none)" type="number" :value="$hotel->tax_percentage" required min="0" max="100" step="0.01" class="col-md-3" />
                <x-pms-field name="service_charge_percentage" label="Service charge % (0 if none)" type="number" :value="$hotel->service_charge_percentage" required min="0" max="100" step="0.01" class="col-md-3" />
                <div class="col-12">
                    <span class="form-label d-block">Menus of this hotel. A package fills them in; you can still change them for this hotel alone.</span>
                    @include('admin.pms._menus', ['modules' => $hotel->modules ?? ['core'], 'off' => $hotel->menus_off ?? []])
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes">Private note</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="2000" class="form-control">{{ old('notes', $hotel->notes) }}</textarea>
                </div>
            </div>
        </div>

        @if(! $hotel->exists)
            <div class="form-card mb-3">
                <div class="form-section-title"><i class="fa-solid fa-folder-open me-1"></i> Papers</div>
                <p style="font-size:12.5px; color:#64748b;">PDF or photo, at most 5 MB each. A small hotel can open now and give the rest later. Only super admins can see these files.</p>
                @foreach(config('pms.documents') as $type => $document)
                    <div class="row g-2 align-items-end mb-2">
                        <div class="col-md-5">
                            <label class="form-label" for="doc_{{ $type }}">{{ $document['label'] }}</label>
                            <input id="doc_{{ $type }}" type="file" name="documents[{{ $type }}][file]" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control">
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="doc_{{ $type }}_number">Number</label>
                            <input id="doc_{{ $type }}_number" name="documents[{{ $type }}][number]" value="{{ old("documents.$type.number") }}" maxlength="100" class="form-control">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="doc_{{ $type }}_expires">Valid until</label>
                            <input id="doc_{{ $type }}_expires" type="date" name="documents[{{ $type }}][expires_on]" value="{{ old("documents.$type.expires_on") }}" class="form-control">
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="d-flex gap-2">
            <button type="submit" class="btn-add-primary" style="font-size:13px; height:38px; padding:0 20px; border-radius:4px;">{{ $hotel->exists ? 'Save changes' : 'Open account' }}</button>
            <a href="{{ $hotel->exists ? route('admin.pms.show', $hotel) : route('admin.pms.index') }}" class="btn btn-light border" style="font-size:13px; height:38px; border-radius:4px; display:inline-flex; align-items:center;">Cancel</a>
        </div>
    </form>
</div>

<script>
    (() => {
        const pick = document.getElementById('package_id'), plan = document.getElementById('plan');
        const own = () => { plan.closest('.col-md-3').classList.toggle('d-none', !!pick.value); plan.required = !pick.value; };
        pick.addEventListener('change', () => {
            own();
            const d = pick.selectedOptions[0].dataset;
            if (!pick.value) return;
            document.getElementById('monthly_fee').value = d.fee;
            window.pmsSetMenus(JSON.parse(d.modules), JSON.parse(d.off));
        });
        own();
    })();
</script>
@if(! $hotel->exists)
    <script>
        // Suggest modules that fit the hotel's size; the admin can still change them.
        document.getElementById('star_rating').addEventListener('change', function () {
            const presets = @json(config('pms.modules_by_stars'));
            const from = Math.max(...Object.keys(presets).map(Number).filter((star) => star <= Number(this.value)));
            if (!document.getElementById('package_id').value) window.pmsSetMenus(presets[from], []);
        });
    </script>
@endif
@endsection
