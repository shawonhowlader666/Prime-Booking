@props(['status'])
@php
    [$tone, $label] = match ($status) {
        'pending'          => ['gold', 'Waiting for approval'],
        'approved'         => ['', 'Live'],
        'hidden'           => ['gray', 'Hidden'],
        'rejected'         => ['red', 'Rejected'],
        'completed'        => ['blue', 'Completed'],
        'cancelled'        => ['red', 'Cancelled'],
        'expired'          => ['gray', 'Expired'],
        'awaiting_payment' => ['gold', 'Waiting for payment'],
        'requested'        => ['gold', 'Waiting for organizer'],
        'confirmed'        => ['', 'Confirmed'],
        'paid'             => ['', 'Paid'],
        'unpaid'           => ['gray', 'Unpaid'],
        'refund_due'       => ['gold', 'Refund on the way'],
        'refunded'         => ['blue', 'Refunded'],
        default            => ['gray', ucfirst(str_replace('_', ' ', (string) $status))],
    };
@endphp
<span class="tb-tag {{ $tone }}">{{ __($label) }}</span>
