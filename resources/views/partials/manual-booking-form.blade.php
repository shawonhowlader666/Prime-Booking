{{-- Staff-entered reservation form, shared by the admin and vendor panels. Expects: $panel, $properties, $property, $rooms --}}
@php $pbLabel = 'font-size:11px; font-weight:600; color:#64748b; margin-bottom:3px; text-transform:uppercase;'; @endphp

<div class="card p-3 bg-white mb-3" style="border:1px solid #e2e8f0; border-radius:4px;">
    <form method="GET" action="{{ route($panel . '.bookings.create') }}" class="m-0">
        <label class="form-label" style="{{ $pbLabel }}">Property</label>
        <select name="property_id" class="form-select form-select-sm" style="height:36px; font-size:13px; max-width:520px;" onchange="this.form.submit()">
            <option value="">Choose a property…</option>
            @foreach($properties as $option)
                <option value="{{ $option->id }}" {{ $property && $property->id === $option->id ? 'selected' : '' }}>{{ $option->name }}{{ $option->city ? ' — ' . $option->city : '' }}</option>
            @endforeach
        </select>
    </form>
</div>

@if($property && $rooms->isEmpty())
    <div class="alert alert-warning" style="border-radius:4px; font-size:13px;">This property has no room type yet. Add a room before taking a reservation.</div>
@elseif($property)
<form method="POST" action="{{ route($panel . '.bookings.store-manual') }}" id="manualBookingForm" class="card p-3 bg-white" style="border:1px solid #e2e8f0; border-radius:4px;">
    @csrf
    <input type="hidden" name="property_id" value="{{ $property->id }}">

    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label class="form-label" style="{{ $pbLabel }}">Room type</label>
            <select name="room_id" class="form-select form-select-sm" style="height:36px; font-size:13px;" required>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}" {{ (int) old('room_id') === $room->id ? 'selected' : '' }}>{{ $room->name }} — ৳ {{ number_format((float) $room->price_per_night) }} / night{{ $room->max_guests ? ' · sleeps ' . $room->max_guests : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" style="{{ $pbLabel }}">Check-in</label>
            <input type="date" name="check_in" value="{{ old('check_in', now()->toDateString()) }}" min="{{ now()->toDateString() }}" class="form-control form-control-sm" style="height:36px; font-size:13px;" required>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" style="{{ $pbLabel }}">Check-out</label>
            <input type="date" name="check_out" value="{{ old('check_out', now()->addDay()->toDateString()) }}" min="{{ now()->addDay()->toDateString() }}" class="form-control form-control-sm" style="height:36px; font-size:13px;" required>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" style="{{ $pbLabel }}">Rooms</label>
            <input type="number" name="rooms" value="{{ old('rooms', 1) }}" min="1" max="{{ \App\Services\Booking\BookingPriceCalculator::MAX_ROOMS_PER_BOOKING }}" class="form-control form-control-sm" style="height:36px; font-size:13px;" required>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" style="{{ $pbLabel }}">Guests</label>
            <input type="number" name="guests" value="{{ old('guests', 2) }}" min="1" max="40" class="form-control form-control-sm" style="height:36px; font-size:13px;" required>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" style="{{ $pbLabel }}">Price</label>
            <div id="manualBookingQuote" class="d-flex align-items-center px-2" style="height:36px; font-size:13px; border:1px solid #e2e8f0; border-radius:4px; background:#f8fafc;">Choose the stay to see the price.</div>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label" style="{{ $pbLabel }}">Guest name</label>
            <input type="text" name="guest_name" value="{{ old('guest_name') }}" maxlength="100" class="form-control form-control-sm" style="height:36px; font-size:13px;" required>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label" style="{{ $pbLabel }}">Guest phone</label>
            <input type="tel" name="guest_phone" value="{{ old('guest_phone') }}" maxlength="20" class="form-control form-control-sm" style="height:36px; font-size:13px;" required>
        </div>
        <div class="col-12 col-md-4">
            <label class="form-label" style="{{ $pbLabel }}">Guest e-mail (optional)</label>
            <input type="email" name="guest_email" value="{{ old('guest_email') }}" maxlength="150" class="form-control form-control-sm" style="height:36px; font-size:13px;">
        </div>
        <div class="col-12">
            <label class="form-label" style="{{ $pbLabel }}">Notes / special requests</label>
            <textarea name="special_requests" maxlength="500" rows="2" class="form-control form-control-sm" style="font-size:13px;">{{ old('special_requests') }}</textarea>
        </div>
        <div class="col-12">
            <div class="form-check">
                <input type="hidden" name="payment_received" value="0">
                <input type="checkbox" name="payment_received" value="1" id="manualPaymentReceived" class="form-check-input" {{ old('payment_received') ? 'checked' : '' }}>
                <label for="manualPaymentReceived" class="form-check-label" style="font-size:13px;">The guest has already paid the full amount in cash</label>
            </div>
            <div class="text-muted" style="font-size:12px;">Left unticked, the reservation is confirmed as “pay at the property” and payment is recorded later from the booking page.</div>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary fw-bold" style="height:38px; font-size:13px; border-radius:4px; background:#2067e1; border:none; padding:0 20px;">
                <i class="fa-solid fa-check me-1"></i> Create Reservation
            </button>
        </div>
    </div>
</form>

<script>
(function () {
    const form = document.getElementById('manualBookingForm');
    const box  = document.getElementById('manualBookingQuote');
    if (!form || !box) return;

    const money = n => '৳ ' + Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 });
    let timer = null;

    function refresh() {
        const data = new FormData(form);
        if (!data.get('check_in') || !data.get('check_out') || !data.get('room_id')) return;

        box.textContent = 'Checking price and availability…';
        box.style.color = '#64748b';

        fetch(@json(route($panel . '.bookings.quote-manual')), {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: data,
        })
            .then(r => r.json().then(body => ({ ok: r.ok, body })))
            .then(({ ok, body }) => {
                if (ok && body.ok) {
                    box.style.color = '#16a34a';
                    box.textContent = money(body.total) + ' total · ' + body.nights + ' night(s) · ' + money(body.price_per_night) + ' / night';
                } else {
                    box.style.color = '#dc2626';
                    box.textContent = body.message || (body.errors ? Object.values(body.errors)[0][0] : 'This stay cannot be booked.');
                }
            })
            .catch(() => { box.style.color = '#dc2626'; box.textContent = 'The price could not be checked. Try again.'; });
    }

    ['room_id', 'check_in', 'check_out', 'rooms', 'guests'].forEach(name => {
        form.elements[name]?.addEventListener('change', () => { clearTimeout(timer); timer = setTimeout(refresh, 200); });
    });
    refresh();
})();
</script>
@endif
