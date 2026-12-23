<x-layout title="New booking">
    @if($roomTypes->isEmpty())<div class="note warn">{{ __('Add a room type first.') }}</div>@endif
    <form method="POST" action="{{ route('reservations.store') }}" id="booking" class="split" data-quote="{{ route('reservations.quote') }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $key) }}">
        <div>
            <section class="card"><header><h2>{{ __('Stay') }}</h2></header><div class="body fields">
                <x-field name="room_type_id" label="Room type" type="select" required :value="$preset['room_type_id'] ?? ''" :options="$roomTypes->pluck('name', 'id')->all()" />
                <x-field name="room_id" label="Room" type="select" :options="['' => 'Choose later']" data-want="{{ old('room_id', $preset['room_id'] ?? '') }}" />
                <x-field name="rooms_count" label="How many rooms" type="number" step="1" min="1" max="30" value="1" required hint="For more than one, rooms are chosen at check-in. Prices are for all rooms, people are for each room." />
                <x-field name="check_in_date" label="Check-in" type="date" required :value="$preset['check_in_date'] ?? today()->toDateString()" min="{{ today()->toDateString() }}" />
                <x-field name="check_out_date" label="Check-out" type="date" required :value="$preset['check_out_date'] ?? \Carbon\Carbon::parse($preset['check_in_date'] ?? 'today')->addDay()->toDateString()" />
                <x-field name="adults" label="Adults" type="number" step="1" min="1" value="1" required />
                <x-field name="children" label="Children" type="number" step="1" min="0" value="0" />
            </div></section>
            <section class="card"><header><h2>{{ __('Guest') }}</h2></header><div class="body fields">
                <x-field name="guest_first_name" label="First name" required autocomplete="off" />
                <x-field name="guest_last_name" label="Last name" optional autocomplete="off" />
                <x-field name="guest_phone" label="Phone" type="tel" required autocomplete="off" />
                <x-field name="guest_email" label="Email" type="email" optional autocomplete="off" />
                <x-field name="guest_id_type" label="ID type" type="select" :options="['NID' => 'NID', 'PASSPORT' => 'Passport', 'DRIVING_LICENSE' => 'Driving licence']" />
                <x-field name="guest_id_number" label="ID number" optional autocomplete="off" />
                <x-field name="guest_address" label="Address" optional wide />
                <x-field name="special_requests" label="Requests" type="textarea" optional />
            </div></section>
        </div>
        <div>
            <section class="card"><header><h2>{{ __('Price') }}</h2></header><div class="body">
                <div id="quote" class="muted" aria-live="polite">{{ __('Choose room type and dates.') }}</div><br>
                <div class="fields">
                    <x-field name="promo_code" label="Offer code" optional />
                    <x-field name="total_amount" label="Agreed total" type="number" step="0.01" min="0" optional hint="Leave empty to use the price above." />
                    <x-field name="paid_amount" label="Paid now" type="number" step="0.01" min="0" optional />
                    <x-field name="payment_method" label="Paid by" type="select" :options="\App\Http\Controllers\Web\ReservationController::PAYMENTS" />
                    <x-field name="payment_reference" label="Payment number" optional hint="bKash, Nagad or card number of the payment" />
                    <x-field name="source" label="Source" type="select" :options="collect(\App\Http\Controllers\Web\ReservationController::SOURCES)->except('PRIME_BOOKING_OTA')->all()" />
                    @if($agents->isNotEmpty())<x-field name="agent_id" label="Agent" type="select" :options="['' => 'None'] + $agents->pluck('agent_name', 'id')->all()" />@endif
                </div><br>
                <label class="check"><input type="checkbox" name="check_in_now" value="1" @checked(old('check_in_now'))> {{ __('Guest is here: check in now') }}</label><br>
                <button class="btn go" style="width:100%">{{ __('Save booking') }}</button>
            </div></section>
        </div>
    </form>
    <x-slot:scripts>
    <script>
    (() => {
        const form = document.getElementById('booking'), out = document.getElementById('quote'), room = form.elements.room_id;
        const money = (n) => '৳' + Number(n).toLocaleString('en-IN', { maximumFractionDigits: 2 });
        const text = {{ Js::from(['night' => __('night'), 'nights' => __('nights'), 'service' => __('Service charge'), 'vat' => __('VAT'), 'off' => __('Discount'), 'pay' => __('To pay'), 'free' => __('rooms free'), 'full' => __('No room is free on these dates.'), 'later' => __('Choose later'), 'bad' => __('Check the dates and offer code.')]) }};
        let turn = 0, timer;
        async function quote() {
            const mine = ++turn, v = (n) => form.elements[n].value;
            if (!v('room_type_id') || !v('check_in_date') || !v('check_out_date')) return;
            const query = new URLSearchParams({ room_type_id: v('room_type_id'), check_in_date: v('check_in_date'), check_out_date: v('check_out_date'), promo_code: v('promo_code'), rooms_count: v('rooms_count') || 1 });
            const answer = await fetch(form.dataset.quote + '?' + query, { headers: { Accept: 'application/json' } });
            if (mine !== turn) return;
            const q = await answer.json();
            if (!answer.ok) { out.className = 'danger'; out.textContent = q.message || text.bad; return; }
            const many = Number(v('rooms_count')) > 1; room.disabled = many;
            const want = many ? '' : room.value || room.dataset.want;
            room.replaceChildren(new Option(text.later, ''), ...q.rooms.map((r) => new Option(r.number + (r.status === 'AVAILABLE' ? '' : ' (' + r.status.toLowerCase() + ')'), r.id)));
            if ([...room.options].some((o) => o.value === want)) room.value = want;
            const lines = [[q.nights + ' ' + (q.nights === 1 ? text.night : text.nights), q.subtotal]];
            if (q.service_charge_amount) lines.push([text.service + ' ' + q.service_charge_percentage + '%', q.service_charge_amount]);
            if (q.tax_amount) lines.push([text.vat + ' ' + q.tax_percentage + '%', q.tax_amount]);
            if (q.discount) lines.push([text.off, -q.discount]);
            lines.push([text.pay, q.payable]);
            const list = document.createElement('dl'); list.className = 'info';
            lines.forEach(([k, n]) => { const a = document.createElement('dt'), b = document.createElement('dd'); a.textContent = k; b.textContent = money(n); b.className = 'right'; list.append(a, b); });
            const free = document.createElement('p'); free.className = q.free >= (Number(v('rooms_count')) || 1) ? 'good' : 'danger'; free.textContent = q.free ? q.free + ' ' + text.free : text.full;
            out.className = ''; out.replaceChildren(list, free);
        }
        form.addEventListener('input', (e) => { if (['room_type_id', 'rooms_count', 'check_in_date', 'check_out_date', 'promo_code'].includes(e.target.name)) { clearTimeout(timer); timer = setTimeout(quote, 300); } });
        form.elements.check_in_date.addEventListener('change', (e) => {
            const next = new Date(e.target.value + 'T00:00:00Z'); if (isNaN(next)) return; next.setUTCDate(next.getUTCDate() + 1);
            const day = next.toISOString().slice(0, 10), o = form.elements.check_out_date; o.min = day; if (o.value < day) o.value = day;
        });
        quote();
    })();
    </script>
    </x-slot:scripts>
</x-layout>
