@props(['status'])
@php
    [$tone, $label] = match ($status) {
        'pending' => ['gold', 'Waiting'], 'approved' => ['', 'Live'], 'sold_out' => ['blue', 'Sold out'], 'hidden' => ['gray', 'Hidden'], 'refund_due' => ['gold', 'Refund due'], 'review' => ['red', 'Check amount'],
        'awaiting_payment' => ['gold', 'Awaiting payment'], 'requested' => ['gold', 'Requested'], 'initiated', 'unpaid', 'expired', 'closed' => ['gray', ucfirst($status)],
        'rejected', 'cancelled', 'failed', 'open' => ['red', ucfirst($status)], 'completed', 'refunded' => ['blue', ucfirst($status)],
        default => ['', ucfirst(str_replace('_', ' ', (string) $status))],
    };
@endphp
<span class="tba-tag {{ $tone }}">{{ $label }}</span>
