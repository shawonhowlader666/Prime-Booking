@extends('layouts.admin')
@section('title', 'Hotel PMS Settings | PRIME BOOKING Admin')

@section('content')
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">Hotel PMS Settings</h1>
        @if($tab === 'packages')<a href="{{ route('admin.pms.packages.create') }}" class="btn-add-primary" style="font-size:13px; height:36px; padding:0 16px; border-radius:4px; display:inline-flex; align-items:center; gap:8px; text-decoration:none;"><i class="fa-solid fa-plus"></i> <span>New package</span></a>@endif
    </div>
    <div class="page-breadcrumb mt-2"><a href="{{ route('admin.pms.index') }}">Hotel PMS</a><span class="sep">-</span><strong style="color:#333;">Settings</strong></div>
</div>
<div class="page-content-area">
    @include('admin.pms._messages')
    <ul class="nav nav-tabs mb-3">
        @foreach(['packages' => 'Packages', 'expiry' => 'Ending and locked hotels'] as $key => $label)
            <li class="nav-item"><a class="nav-link {{ $tab === $key ? 'active' : '' }}" style="font-size:13px;" href="{{ route('admin.pms.settings', ['tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a></li>
        @endforeach
    </ul>
    <div class="data-table-card p-0" style="border-radius:4px; border:1px solid #e2e8f0; background:#fff;">
        <div class="table-responsive pb-table-scroll">
        @if($tab === 'packages')
            <table class="table table-stockifly mb-0 align-middle">
                <thead><tr><th data-split="Package|Description">Package</th><th>Per month</th><th>Menus</th><th>Hotels</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                @forelse($packages as $package)
                    <tr>
                        <td><strong style="font-size:13.5px;">{{ $package->name }}</strong><span style="font-size:11.5px; color:#64748b; display:block;">{{ $package->description }}</span></td>
                        <td>৳{{ number_format((float) $package->monthly_fee) }}</td>
                        <td style="font-size:12.5px; white-space:normal; max-width:360px;">{{ collect($package->modules)->map(fn ($m) => config("pms.modules.$m", $m))->implode(', ') }}@if($package->menus_off)<span style="color:#64748b;"> · {{ count($package->menus_off) }} single {{ Str::plural('menu', count($package->menus_off)) }} off</span>@endif</td>
                        <td>{{ $package->hotels_count }}</td>
                        <td><span class="badge-status {{ $package->is_active ? 'confirmed' : 'cancelled' }}">{{ $package->is_active ? 'On sale' : 'Off' }}</span></td>
                        <td style="text-align:right; white-space:nowrap;"><a href="{{ route('admin.pms.packages.edit', $package) }}" class="btn-table-action primary"><i class="fa-solid fa-pen"></i> Edit</a>
                            @unless($package->hotels_count)<form action="{{ route('admin.pms.packages.destroy', $package) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Remove this package?');">@csrf @method('DELETE')<button class="btn-table-action danger"><i class="fa-solid fa-trash"></i> Remove</button></form>@endunless</td>
                    </tr>
                @empty<tr><td colspan="6" class="text-center py-5" style="font-size:13px; color:#64748b;">No package yet. Example: Basic, ৳1,000 per month, front desk and housekeeping.</td></tr>@endforelse
                </tbody>
            </table>
        @else
            <table class="table table-stockifly mb-0 align-middle">
                <thead><tr><th>Hotel</th><th>Package</th><th>Valid until</th><th>Time left</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                @forelse($hotels as $hotel)
                    <tr>
                        <td><a href="{{ route('admin.pms.show', $hotel) }}" style="font-weight:700; color:#0f172a; text-decoration:none;">{{ $hotel->name }}</a><span style="font-size:11.5px; color:#64748b; display:block;">{{ $hotel->owner_name }} · {{ $hotel->owner_phone ?: '—' }}</span></td>
                        <td>{{ $hotel->plan }}<span style="font-size:11.5px; color:#64748b; display:block;">৳{{ number_format((float) $hotel->monthly_fee) }}/month</span></td>
                        <td>{{ $hotel->expires_on?->format('d M Y') ?? '—' }}</td><td>@include('admin.pms._days')</td>
                        <td style="text-align:right; white-space:nowrap;">@include('admin.pms._extend_button') <a href="{{ route('admin.pms.show', $hotel) }}" class="btn-table-action primary"><i class="fa-solid fa-eye"></i> Open</a></td>
                    </tr>
                @empty<tr><td colspan="5" class="text-center py-5" style="font-size:13px; color:#64748b;">No hotel ends within {{ $soon }} days.</td></tr>@endforelse
                </tbody>
            </table>
        @endif
        </div>
        @if($tab === 'expiry')<x-table-footer :items="$hotels" :perPage="15" />@endif
    </div>
</div>
@if($tab === 'expiry') @include('admin.pms._add_time') @include('admin.pms._extend') @endif
@endsection
