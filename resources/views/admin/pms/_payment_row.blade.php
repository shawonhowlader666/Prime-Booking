<tr>
    <td style="white-space:nowrap;">{{ $payment->created_at->timezone(site_tz())->format('d M Y') }}</td>
    <td>@if($payment->hotel)<a href="{{ route('admin.pms.show', $payment->hotel) }}">{{ $payment->hotel->name }}</a>@else — @endif</td>
    <td><strong>৳{{ number_format((float) $payment->amount, 2) }}</strong></td>
    <td>{{ $payment->method }}</td>
    @if($reference)<td>{{ $payment->reference ?: '—' }}</td>@endif
    <td>{{ $payment->paid_until?->format('d M Y') ?? '—' }}</td>
    <td>{{ $payment->recorder?->name ?? '—' }}</td>
</tr>
