@extends('layouts.vendor')
@section('title', 'Package Reservations | Vendor Partner Portal')

@php use App\Services\CurrencyService; @endphp

@section('content')
<div class="page-header-card">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <h1 class="page-title m-0">
            <i class="fa-solid fa-receipt me-2 text-primary"></i> Package Reservations
        </h1>
        <form method="GET" action="{{ route('vendor.packages.bookings') }}" class="m-0">
            <select name="status" class="form-select form-select-sm" style="height:36px; font-size:13px; width:auto;" onchange="this.form.submit()">
                @foreach(['all' => 'All statuses', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                    <option value="{{ $value }}" {{ request('status', 'all') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('vendor.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ route('vendor.packages.index') }}">Tour Packages</a>
        <span class="sep">-</span><strong style="color:#333;">Reservations</strong>
    </div>
</div>

<div class="page-content-area">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert" style="border-radius:4px;">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card p-0 bg-white" style="border: 1px solid #e2e8f0; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-light text-uppercase text-secondary fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">
                    <tr>
                        <th class="ps-3 py-2.5">Reference</th>
                        <th data-split="Package|Destination" class="py-2.5">Package</th>
                        <th data-split="Guest|Phone|E-mail" class="py-2.5">Guest</th>
                        <th class="py-2.5">Travel Date</th>
                        <th class="py-2.5">Guests</th>
                        <th class="py-2.5">Total</th>
                        <th data-split="Payment|Method" class="py-2.5">Payment</th>
                        <th class="py-2.5">Status</th>
                        <th class="pe-3 text-end py-2.5">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $b)
                    <tr>
                        <td class="ps-3 fw-bold" style="font-family: monospace; font-size: 12px;">{{ $b->booking_reference }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $b->package?->title ?? 'Removed package' }}</div>
                            <small class="text-muted">{{ $b->package?->destination }}</small>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $b->guest_name }}</div>
                            <small class="text-muted">{{ $b->guest_phone }} @if($b->guest_email)| {{ $b->guest_email }}@endif</small>
                        </td>
                        <td>{{ $b->travel_date ? \Illuminate\Support\Carbon::parse($b->travel_date)->format('d M Y') : '—' }}</td>
                        <td>{{ $b->guests }}</td>
                        <td class="fw-bold text-dark">{{ CurrencyService::format($b->total_amount) }}</td>
                        <td>
                            <span class="badge bg-light text-{{ $b->payment_status === 'paid' ? 'success' : 'secondary' }} border fw-bold" style="border-radius: 3px; font-size: 11px;">{{ ucfirst((string) $b->payment_status) }}</span>
                            <small class="text-muted d-block">{{ str_replace('_', ' ', (string) $b->payment_method) }}</small>
                        </td>
                        <td>
                            @php $tone = ['pending' => 'warning', 'confirmed' => 'primary', 'completed' => 'success', 'cancelled' => 'danger'][$b->status] ?? 'secondary'; @endphp
                            <span class="badge bg-light text-{{ $tone }} border fw-bold" style="border-radius: 3px; font-size: 11px;">{{ ucfirst((string) $b->status) }}</span>
                        </td>
                        <td class="pe-3 text-end" style="white-space: nowrap;">
                            @if($b->status !== 'cancelled')
                                <form action="{{ route('vendor.packages.bookings.status', $b->id) }}" method="POST" class="d-inline-flex gap-1 m-0">
                                    @csrf
                                    @if($b->status === 'pending')
                                        <button type="submit" name="status" value="confirmed" class="btn btn-sm btn-success fw-bold" style="font-size: 11.5px;">Confirm</button>
                                    @endif
                                    @if($b->status === 'confirmed')
                                        <button type="submit" name="status" value="completed" class="btn btn-sm btn-primary fw-bold" style="font-size: 11.5px;">Complete</button>
                                    @endif
                                    @if($b->status !== 'completed')
                                        <button type="submit" name="status" value="cancelled" class="btn btn-sm btn-light border text-danger fw-bold" style="font-size: 11.5px;" onclick="return confirm('Cancel this package reservation?')">Cancel</button>
                                    @endif
                                </form>
                            @endif
                        </td>
                    </tr>
                    @if($b->special_requests)
                    <tr>
                        <td colspan="9" class="ps-3 pt-0 text-muted" style="font-size: 12px; border-top: 0;"><i class="fa-solid fa-comment-dots me-1"></i> {{ $b->special_requests }}</td>
                    </tr>
                    @endif
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <h6 class="fw-bold text-dark mb-1">No Package Reservations</h6>
                            <p class="mb-0" style="font-size: 13px;">Reservations guests make on your packages appear here.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $bookings->links() }}
    </div>
</div>
@endsection
