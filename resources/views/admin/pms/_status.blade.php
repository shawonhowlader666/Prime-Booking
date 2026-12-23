@php
    [$class, $text] = match (true) {
        $hotel->state === 'draft'                                => ['pending', 'Not opened yet'],
        $hotel->state === 'closed'                               => ['cancelled', 'Closed'],
        $hotel->subscription_status === 'SUSPENDED'              => ['cancelled', 'Suspended'],
        $hotel->subscription_status === 'EXPIRED'
            || ($hotel->expires_on && $hotel->expires_on->toDateString() < site_today()) => ['cancelled', 'Expired'],
        $hotel->subscription_status === 'TRIAL'                  => ['active', 'Trial'],
        default                                                  => ['confirmed', 'Working'],
    };
@endphp
<span class="badge-status {{ $class }}">{{ $text }}</span>
