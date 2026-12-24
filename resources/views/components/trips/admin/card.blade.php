{{-- One trip for the admin, in the look of the SaaS trip card: route, seats, organizer, money, actions. --}}
@props(['trip', 'may'])
@php
    $live     = $trip->status === 'approved' && ! $trip->hasDeparted();
    $leaves   = $trip->departs_at->timezone(site_tz());
    $returns  = $trip->returns_at?->timezone(site_tz());
    $discount = $trip->discount_percent + $trip->platform_discount_percent;
    $phone    = preg_replace('/\D+/', '', (string) $trip->contact_phone);
@endphp
<article class="fleet-card {{ $live ? 'is-live' : '' }} {{ in_array($trip->status, ['cancelled', 'expired', 'rejected'], true) ? 'is-muted' : '' }}">
    <header class="fc-head">
        <div class="fc-title">
            <input class="tba-tick" type="checkbox" name="ids[]" value="{{ $trip->id }}" form="tbaBulk" aria-label="Tick {{ $trip->code }}">
            <div>
                <a class="fc-reg" href="{{ route('admin.trips.show', $trip->id) }}" title="{{ $trip->title }}">{{ $trip->title }}</a>
                <span class="fc-sub"><span class="fc-chip">{{ $trip->code }}</span><span class="fc-chip">{{ $trip->typeLabel() }}</span>
                    @if($trip->is_demo)<span class="fc-chip is-accent">Demo</span>@endif
                    @if($trip->isBoosted())<span class="fc-chip is-warn">Boosted</span>@endif
                    @if($trip->admin_priority)<span class="fc-chip is-accent">Pin {{ $trip->admin_priority }}</span>@endif</span>
            </div>
        </div>
        <x-trips.admin-tag :status="$live && $trip->isSoldOut() ? 'sold_out' : $trip->status" />
    </header>
    @if($trip->mentionsContact())<div class="fc-alert"><i class="fa-solid fa-triangle-exclamation"></i> Phone or link in text</div>@endif
    <div class="fc-route">
        <div class="fc-stop"><span>From</span><strong title="{{ $trip->from_place }}">{{ $trip->from_place }}</strong><small>{{ $leaves->format('d M Y, h:i A') }}</small></div>
        <div class="fc-road" aria-hidden="true"><i class="fa-solid {{ $trip->typeIcon() }}"></i></div>
        <div class="fc-stop is-end"><span>To</span><strong title="{{ $trip->destination }}">{{ $trip->destination }}</strong><small>{{ $returns ? 'Back ' . $returns->format('d M, h:i A') : 'No return time' }}</small></div>
    </div>
    <div class="fc-stats">
        <div class="fc-stat"><span>Seats left</span><strong>{{ $trip->seatsLeft() }}</strong></div>
        <div class="fc-stat"><span>Booked</span><strong>{{ $trip->seats_booked }}/{{ $trip->seats_total }}</strong></div>
        <div class="fc-stat"><span>Per seat</span><strong>৳{{ number_format($trip->price_per_seat) }}</strong></div>
        <div class="fc-stat"><span>Discount</span><strong @if($discount > 0) title="Organizer {{ $trip->discount_percent + 0 }}%, from us {{ $trip->platform_discount_percent + 0 }}%" @endif>{{ $discount > 0 ? $discount . '%' : 'None' }}</strong></div>
    </div>
    <div class="fc-assign">
        <span class="fc-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $trip->user?->name, 0, 1)) }}</span>
        <div class="fc-person"><span>Organizer</span><strong title="{{ $trip->user?->name }}">{{ $trip->user?->name }}</strong></div>
        @if($phone !== '')<div class="fc-contact">
            <a class="fc-icon is-round is-good" href="tel:{{ $trip->contact_phone }}" title="Call {{ $trip->contact_phone }}" aria-label="Call organizer"><i class="fa-solid fa-phone"></i></a>
            <a class="fc-icon is-round is-good" href="https://wa.me/{{ str_starts_with($phone, '01') ? '88' . $phone : $phone }}" target="_blank" rel="noopener" title="WhatsApp" aria-label="WhatsApp organizer"><i class="fa-brands fa-whatsapp"></i></a>
        </div>@endif
        @if($trip->bannerUrl())<img class="fc-img" src="{{ $trip->bannerUrl() }}" alt="" loading="lazy">@else<span class="fc-img"><i class="fa-solid {{ $trip->typeIcon() }}"></i></span>@endif
    </div>
    <div class="fc-money">
        <div><span>Seat sales</span><strong>৳{{ number_format((float) $trip->sold_total) }}</strong><small>{{ $trip->bookings_count }} booking(s)</small></div>
        <div><span>Organizer</span><strong>৳{{ number_format((float) $trip->sold_organizer) }}</strong></div>
        <div class="{{ $trip->sold_commission > 0 ? 'is-good' : '' }}"><span>Commission</span><strong>৳{{ number_format((float) $trip->sold_commission) }}</strong><small>{{ \App\Services\Trips\TripPricing::commissionRate($trip) }}%</small></div>
    </div>
    <footer class="fc-foot">
        @if($may['approve'] && $trip->status === 'pending' && ! $trip->hasDeparted())<form method="post" action="{{ route('admin.trips.approve', $trip->id) }}">@csrf<button class="fc-btn is-go"><i class="fa-solid fa-check"></i> Approve</button></form>@endif
        @if($may['approve'] && in_array($trip->status, ['approved', 'hidden'], true))<form method="post" action="{{ route('admin.trips.visibility', $trip->id) }}">@csrf<button class="fc-btn"><i class="fa-solid {{ $trip->status === 'hidden' ? 'fa-eye' : 'fa-eye-slash' }}"></i> {{ $trip->status === 'hidden' ? 'Show' : 'Hide' }}</button></form>@endif
        <div class="fc-actions">
            <a class="fc-icon" href="{{ route('admin.trips.show', $trip->id) }}" title="View details" aria-label="View details"><i class="fa-solid fa-circle-info"></i></a>
            @if($may['edit'] && $trip->isEditable())<a class="fc-icon" href="{{ route('admin.trips.edit', $trip->id) }}" title="Edit trip" aria-label="Edit trip"><i class="fa-solid fa-pen"></i></a>@endif
            <a class="fc-icon" href="{{ route('trip-board.show', $trip->slug) }}" target="_blank" title="Public page" aria-label="Public page"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
            @if($may['delete'] && ! $trip->bookings_count)<form method="post" action="{{ route('admin.trips.destroy', $trip->id) }}" onsubmit="return confirm('Delete this trip and its files? This cannot be undone.')">@csrf @method('DELETE')<button class="fc-icon is-bad" title="Delete trip" aria-label="Delete trip"><i class="fa-solid fa-trash"></i></button></form>@endif
        </div>
    </footer>
</article>
