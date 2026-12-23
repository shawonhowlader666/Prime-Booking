@extends('layouts.admin')
@section('title', 'Search Insights — PRIME BOOKING Admin')

@section('content')

<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">Search Insights</h1>
        <form method="GET" action="{{ route('admin.search-insights.index') }}" class="m-0">
            <select name="days" class="form-select form-select-sm" style="height:32px; font-size:12px; width:auto;" onchange="this.form.submit()">
                @foreach([7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 12 months'] as $value => $label)
                    <option value="{{ $value }}" {{ $days === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><span>Marketing</span>
        <span class="sep">-</span><strong style="color:#333;">Search Insights</strong>
    </div>
</div>

<div class="page-content-area">

    <div class="row g-3 mb-4">
        @foreach([
            ['SEARCHES', number_format($stats['total']), '#1890ff', 'fa-magnifying-glass'],
            ['FOUND NOTHING', number_format($stats['no_results']) . ($stats['total'] ? ' (' . round($stats['no_results'] / $stats['total'] * 100, 1) . '%)' : ''), '#ea5455', 'fa-circle-question'],
            ['ENDED IN A BOOKING', number_format($stats['booked']) . ($stats['total'] ? ' (' . round($stats['booked'] / $stats['total'] * 100, 1) . '%)' : ''), '#28c76f', 'fa-circle-check'],
        ] as [$kpiLabel, $kpiValue, $kpiColor, $kpiIcon])
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="kpi-card">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:10px;">
                    <div>
                        <p class="kpi-label mb-1" style="color:{{ $kpiColor }}; font-size:10.5px; font-weight:700;">{{ $kpiLabel }}</p>
                        <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ $kpiValue }}</p>
                    </div>
                    <div style="width:36px; height:36px; border-radius:50%; background:#f1f5f9; color:{{ $kpiColor }}; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                        <i class="fa-solid {{ $kpiIcon }}"></i>
                    </div>
                </div>
                <div class="kpi-accent-bar" style="background:{{ $kpiColor }};"></div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-6">
            <div class="data-table-card p-0">
                <div class="saas-table-toolbar"><h6 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-location-dot me-1 text-primary"></i> Most Searched Destinations</h6></div>
                <div class="table-responsive">
                    <table class="table table-stockifly mb-0" id="topDestinationsTable">
                        <thead><tr><th>Destination</th><th>Searches</th><th>Avg. Results</th><th>Bookings</th></tr></thead>
                        <tbody>
                        @forelse($topDestinations as $row)
                            <tr>
                                <td style="font-weight:700; font-size:12.5px;">{{ $row->resolved_city }}</td>
                                <td style="font-size:12.5px;">{{ number_format($row->searches) }}</td>
                                <td style="font-size:12.5px;">{{ number_format((float) $row->avg_results, 1) }}</td>
                                <td style="font-size:12.5px;">{{ number_format((int) $row->bookings) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4" style="font-size:12px; color:#64748b;">No destination searches in this period.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-6">
            <div class="data-table-card p-0">
                <div class="saas-table-toolbar"><h6 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-circle-question me-1 text-danger"></i> Searches That Found Nothing (supply gaps)</h6></div>
                <div class="table-responsive">
                    <table class="table table-stockifly mb-0" id="noResultsTable">
                        <thead><tr><th>Guest Typed</th><th>Times</th><th>Last Searched</th></tr></thead>
                        <tbody>
                        @forelse($noResults as $row)
                            <tr>
                                <td style="font-weight:700; font-size:12.5px;">{{ $row->query }}</td>
                                <td style="font-size:12.5px;">{{ number_format($row->searches) }}</td>
                                <td style="font-size:11.5px; color:#8c8c8c;">{{ \Illuminate\Support\Carbon::parse($row->last_at)->format('M d, Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4" style="font-size:12px; color:#64748b;">Every search in this period found at least one property.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="data-table-card p-0">
        <div class="saas-table-toolbar"><h6 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-clock-rotate-left me-1 text-primary"></i> Recent Searches</h6></div>
        <div class="table-responsive">
            <table class="table table-stockifly mb-0" id="recentSearchesTable">
                <thead><tr><th>When</th><th>Guest Typed</th><th>Destination</th><th>Dates</th><th>Guests / Rooms</th><th>Results</th><th>Booked</th></tr></thead>
                <tbody>
                @forelse($recent as $s)
                    <tr>
                        <td style="font-size:11.5px; color:#8c8c8c;">{{ $s->created_at?->timezone(site_tz())->format('M d, Y, h:i A') }}</td>
                        <td style="font-size:12.5px; font-weight:700;">{{ $s->query ?: '—' }}</td>
                        <td style="font-size:12.5px;">{{ $s->resolved_city ?: '—' }}</td>
                        <td style="font-size:12px; color:#595959;">{{ $s->check_in ? \Illuminate\Support\Carbon::parse($s->check_in)->format('d M') . ' → ' . ($s->check_out ? \Illuminate\Support\Carbon::parse($s->check_out)->format('d M Y') : '—') : '—' }}</td>
                        <td style="font-size:12px;">{{ $s->guests ?? '—' }} / {{ $s->rooms ?? '—' }}</td>
                        <td style="font-size:12.5px; {{ (int) $s->result_count === 0 ? 'color:#ea5455; font-weight:700;' : '' }}">{{ (int) $s->result_count }}</td>
                        <td style="font-size:12px;">{{ $s->resulted_in_booking ? 'Yes' : 'No' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4" style="font-size:12px; color:#64748b;">No searches recorded in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <x-table-footer :items="$recent" :perPage="25" />
    </div>

</div>
@endsection
