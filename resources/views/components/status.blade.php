@props(['value'])
@php
    $tone = match ($value) {
        'AVAILABLE', 'CHECKED_IN', 'PAID', 'COMPLETED', 'APPROVED', 'SUCCESS', 'ACTIVE', 'PRESENT', 'CLEAN', 'SETTLED' => 'ok',
        'CONFIRMED', 'OCCUPIED', 'IN_PROGRESS', 'SCHEDULED', 'TRIAL', 'CHARGED_TO_ROOM', 'OPEN' => 'info',
        'DIRTY', 'CLEANING', 'PENDING', 'LATE', 'HALF_DAY', 'ON_LEAVE', 'HIGH', 'PAUSED', 'ON_TRIP' => 'warn',
        'CANCELLED', 'NO_SHOW', 'MAINTENANCE', 'OUT_OF_ORDER', 'REJECTED', 'FAILED', 'EXPIRED', 'SUSPENDED', 'ABSENT', 'URGENT' => 'bad',
        default => '',
    };
@endphp
<span class="tag {{ $tone }}">{{ __(ucfirst(strtolower(str_replace('_', ' ', (string) $value)))) }}</span>
