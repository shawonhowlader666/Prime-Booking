@php
    $r = $reservation; $folio = $r->folio; $open = $folio?->status === 'OPEN';
    $C = \App\Http\Controllers\Web\ReservationController::class;
    $holds = in_array($r->status, \App\Models\Reservation::HOLDS_ROOM, true);
    $online = (bool) $r->ota_reference;
    $payable = $folio && $folio->balance > 0;
@endphp
<x-layout title="Booking" :heading="$r->guest->full_name">
    <x-slot:actions>
        <x-status :value="$r->status" />
        @if($folio)<a class="btn" href="{{ route('folio.invoice', $folio) }}">{{ __('Bill') }}</a>@endif
        @can('reservations.manage')
            @if($r->status === 'CONFIRMED')
                @if($r->check_in_date->lte(today()))
                    <button class="btn" data-open="noshow">{{ __('No show') }}</button>
                    <form method="POST" action="{{ route('reservations.checkin', $r) }}">@csrf<button class="btn go">{{ __('Check in') }}</button></form>
                @endif
                @unless($online)<button class="btn stop" data-open="cancel">{{ __('Cancel booking') }}</button>@endunless
            @elseif($r->status === 'CHECKED_IN')
                @if(! $payable)<form method="POST" action="{{ route('reservations.checkout', $r) }}">@csrf<button class="btn go">{{ __('Check out') }}</button></form>
                @elsecan('reports.view')<form method="POST" action="{{ route('reservations.checkout', $r) }}" data-sure="{{ __('The bill is not fully paid. Check out anyway?') }}">@csrf<input type="hidden" name="allow_due" value="1"><button class="btn">{{ __('Check out with due') }}</button></form>@endif
            @endif
        @endcan
    </x-slot:actions>
    @if($r->is_overbooked)<div class="note bad">{{ __('Prime Booking sold this, but no room of this type is free. Move the guest to another room.') }}</div>@endif

    <div class="split">
        <div>
            <section class="card"><header><h2>{{ __('Bill') }}</h2>
                @can('billing.manage')@if($open)<button class="btn sm" data-open="charge">{{ __('Add charge') }}</button>@endif
                    @if($payable)<button class="btn sm go" data-open="pay">{{ __('Take payment') }}</button>@endif @if($refundable > 0) @can('reports.view')<button class="btn sm" data-open="refund">{{ __('Give money back') }}</button>@endcan @endif @endcan</header>
                <div class="scroll"><table class="table">
                    <thead><tr><th>{{ __('Item') }}</th><th>{{ __('Date') }}</th><th class="num">{{ __('Amount') }}</th></tr></thead>
                    <tbody>
                    @foreach($folio?->items ?? [] as $item)<tr><td>{{ $item->description }}@if($item->quantity > 1) × {{ $item->quantity }}@endif</td><td class="nowrap muted">{{ ($item->service_date ?? $item->posted_at)?->translatedFormat('d M Y') }}</td><td class="num">@taka($item->total_amount)</td></tr>@endforeach
                    @foreach($folio?->payments ?? [] as $p)<tr><td class="good">{{ $p->amount < 0 ? __('Refund') : __('Payment') }}: {{ __($C::PAYMENTS[$p->payment_method] ?? ucwords(strtolower(str_replace('_', ' ', $p->payment_method)))) }} <span class="muted small">{{ $p->transaction_reference }}</span></td><td class="nowrap muted">{{ $p->created_at->translatedFormat('d M Y H:i') }}</td><td class="num good">@taka(-$p->amount)</td></tr>@endforeach
                    </tbody>
                    <tfoot><tr><td colspan="2" class="right">{{ __('Total') }}</td><td class="num">@taka($folio?->total_charges ?? 0)</td></tr><tr><td colspan="2" class="right">{{ __('Paid') }}</td><td class="num">@taka($folio?->total_payments ?? 0)</td></tr><tr class="strong"><td colspan="2" class="right">{{ __('Due') }}</td><td class="num">@taka($folio?->balance ?? 0)</td></tr></tfoot>
                </table></div></section>
        </div>
        <div>
            <section class="card"><header><h2>{{ __('Stay') }}</h2>@can('reservations.manage')@if($holds && ! $online)<button class="btn sm" data-open="change">{{ __('Change') }}</button>@endif @endcan</header>
                <div class="body"><dl class="info">
                    <dt>{{ __('Booking') }}</dt><dd>{{ $r->reservation_code }}</dd>
                    @if($online)<dt>Prime Booking</dt><dd>{{ $r->ota_reference }}</dd>@endif
                    <dt>{{ __('Source') }}</dt><dd>{{ __($C::SOURCES[$r->source] ?? $r->source) }}{{ $r->agent ? ', '.$r->agent->agent_name : '' }}</dd>
                    <dt>{{ __('Room') }}</dt><dd>{{ $r->room?->room_number ?? __('Not given') }}, {{ $r->roomType->name }}</dd>
                    <dt>{{ __('Check-in') }}</dt><dd>{{ $r->check_in_date->translatedFormat('D d M Y') }} @if($r->checked_in_at)<span class="muted small">{{ $r->checked_in_at->format('H:i') }}</span>@endif</dd>
                    <dt>{{ __('Check-out') }}</dt><dd>{{ $r->check_out_date->translatedFormat('D d M Y') }} @if($r->checked_out_at)<span class="muted small">{{ $r->checked_out_at->translatedFormat('d M H:i') }}</span>@endif</dd>
                    <dt>{{ __('People') }}</dt><dd>{{ $r->adults }} {{ __('adults') }}{{ $r->children ? ', '.$r->children.' '.__('children') : '' }}</dd>
                    @if($r->promo_code)<dt>{{ __('Offer code') }}</dt><dd>{{ $r->promo_code }} (@taka(-$r->discount_amount))</dd>@endif
                    @if($r->special_requests)<dt>{{ __('Requests') }}</dt><dd>{{ $r->special_requests }}</dd>@endif
                    @if($r->cancellation_reason)<dt>{{ __('Reason') }}</dt><dd>{{ $r->cancellation_reason }}</dd>@endif
                </dl>
                @can('reservations.manage')@if($holds)
                    <br><form method="POST" action="{{ route('reservations.room', $r) }}" class="filters">@csrf
                        <x-field name="room_id" :label="$r->room ? 'Move to room' : 'Give a room'" type="select" required :options="['' => '—'] + $rooms->mapWithKeys(fn ($room) => [$room->id => $room->room_number.' · '.$room->roomType->name.($room->status === 'AVAILABLE' ? '' : ' ('.strtolower($room->status).')')])->all()" />
                        <button class="btn">{{ __('Save') }}</button></form>
                @endif @endcan</div></section>
            @if($group->count() > 1)<section class="card"><header><h2>{{ __('Booked together') }}</h2><span class="strong">{{ __('Due') }} @taka($group->sum('balance_amount'))</span></header><div class="scroll"><table class="table"><tbody>@foreach($group as $g)<tr><td>@if($g->is($r))<span class="strong">{{ $g->reservation_code }}</span>@else<a href="{{ route('reservations.show', $g) }}">{{ $g->reservation_code }}</a>@endif</td><td>{{ $g->room?->room_number ?? '—' }}</td><td><x-status :value="$g->status" /></td><td class="num">@taka($g->balance_amount)</td></tr>@endforeach</tbody></table></div></section>@endif
            <section class="card"><header><h2>{{ __('Guest') }}</h2>@can('guests.view')<a href="{{ route('guests.show', $r->guest) }}">{{ __('Open') }}</a>@endcan</header>
                <div class="body"><dl class="info"><dt>{{ __('Phone') }}</dt><dd>@if($r->guest->phone)<a href="tel:{{ $r->guest->phone }}">{{ $r->guest->phone }}</a>@else — @endif</dd><dt>{{ __('Email') }}</dt><dd>{{ $r->guest->email ?? '—' }}</dd></dl></div></section>
        </div>
    </div>

    @if($open)
    <x-modal id="charge" title="Add charge" :action="route('reservations.charge', $r)"><div class="fields">
        <x-field name="item_type" label="Type" type="select" :options="$C::CHARGES" /><x-field name="description" label="What for" required />
        <x-field name="unit_price" label="Price" type="number" step="0.01" min="0.01" required /><x-field name="quantity" label="How many" type="number" step="1" min="1" value="1" required /></div></x-modal>
    @endif
    @if($payable)
    <x-modal id="pay" title="Take payment" :action="route('reservations.pay', $r)"><input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}"><div class="fields">
        <x-field name="amount" label="Amount" type="number" step="0.01" min="0.01" :max="$folio->balance" :value="$folio->balance" required /><x-field name="payment_method" label="Paid by" type="select" :options="$C::PAYMENTS" />
        <x-field name="transaction_reference" label="Payment number" optional /></div></x-modal>
    @endif
    @if($refundable > 0)
    <x-modal id="refund" title="Give money back" :action="route('reservations.refund', $r)"><input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}"><div class="fields">
        <x-field name="amount" label="Amount" type="number" step="0.01" min="0.01" :max="$refundable" :value="$refundable" required form-id="refund" /><x-field name="payment_method" label="Given by" type="select" :options="$C::PAYMENTS" form-id="refund" />
        <x-field name="transaction_reference" label="Payment number" optional form-id="refund" /></div></x-modal>
    @endif
    @if($holds && ! $online)
    <x-modal id="change" title="Change stay" method="PUT" :action="route('reservations.update', $r)"><div class="fields">
        <x-field name="check_in_date" label="Check-in" type="date" :value="$r->check_in_date->toDateString()" required :readonly="$r->status === 'CHECKED_IN'" /><x-field name="check_out_date" label="Check-out" type="date" :value="$r->check_out_date->toDateString()" required />
        <x-field name="room_type_id" label="Room type" type="select" :value="$r->room_type_id" :options="$roomTypes->pluck('name', 'id')->all()" />
        <x-field name="adults" label="Adults" type="number" step="1" min="1" :value="$r->adults" required /><x-field name="children" label="Children" type="number" step="1" min="0" :value="$r->children" />
        <x-field name="total_amount" label="New room total" type="number" step="0.01" min="0" optional hint="Leave empty to keep the same price per night." />
        <x-field name="special_requests" label="Requests" type="textarea" :value="$r->special_requests" /></div></x-modal>
    @endif
    @if($r->status === 'CONFIRMED')
        @unless($online)<x-modal id="cancel" title="Cancel booking" :action="route('reservations.cancel', $r)" submit="Cancel booking" danger><div class="fields">
            <x-field name="reason" label="Reason" required wide /><x-field name="fee" label="Fee to keep" type="number" step="0.01" min="0" value="0" hint="The rest of the charge is taken off the bill." /></div></x-modal>@endunless
        <x-modal id="noshow" title="Guest did not arrive" :action="route('reservations.noshow', $r)" submit="No show" danger><x-field name="fee" label="Fee to keep" type="number" step="0.01" min="0" value="0" /></x-modal>
    @endif
</x-layout>
