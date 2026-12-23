@extends('layouts.vendor')
@section('title', 'Manage Rooms — ' . $property->name)

@section('content')

{{-- PAGE HEADER & ACTION BUTTONS --}}
<div class="page-header-card">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2.5">
        <div>
            <h1 class="page-title m-0 d-flex align-items-center">
                <i class="fa-solid fa-bed text-primary me-2"></i> Room Inventory
            </h1>
            <div class="page-breadcrumb mt-1.5">
                <a href="{{ route('vendor.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
                <span class="sep">-</span><a href="{{ route('vendor.properties.index') }}">Properties</a>
                <span class="sep">-</span><strong style="color:#1e293b;">{{ Str::limit($property->name, 26) }}</strong>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            {{-- Export Toolbar --}}
            <div class="btn-group btn-group-sm" role="group" style="height:32px;">
                <button type="button" class="btn btn-outline-secondary fw-semibold px-2.5" onclick="copyTableToClipboard('roomsTable')" title="Copy Table to Clipboard" style="font-size:11.5px;">
                    <i class="fa-regular fa-copy me-1"></i> Copy
                </button>
                <button type="button" class="btn btn-outline-secondary fw-semibold px-2.5" onclick="exportTableExcel('roomsTable', 'room_inventory')" title="Export to Excel" style="font-size:11.5px;">
                    <i class="fa-solid fa-file-excel me-1 text-success"></i> Excel
                </button>
                <button type="button" class="btn btn-outline-secondary fw-semibold px-2.5" onclick="exportTableCSV('roomsTable', 'room_inventory')" title="Export to CSV" style="font-size:11.5px;">
                    <i class="fa-solid fa-file-csv me-1 text-primary"></i> CSV
                </button>
                <button type="button" class="btn btn-outline-secondary fw-semibold px-2.5" onclick="exportTablePDF('roomsTable', 'room_inventory')" title="Export to PDF" style="font-size:11.5px;">
                    <i class="fa-solid fa-file-pdf me-1 text-danger"></i> PDF
                </button>
                <button type="button" class="btn btn-outline-secondary fw-semibold px-2.5" onclick="printTable('roomsTable')" title="Print Table" style="font-size:11.5px;">
                    <i class="fa-solid fa-print me-1"></i> Print
                </button>
            </div>

            <a href="{{ route('vendor.availability.index') }}" class="btn btn-outline-primary btn-sm fw-bold px-3 d-inline-flex align-items-center gap-2" style="height:34px; font-size:12px; border-radius:4px;">
                <i class="fa-solid fa-calendar-days"></i> Rates Calendar
            </a>

            <a href="{{ route('vendor.rooms.create', $property->id) }}" class="btn-add-primary d-inline-flex align-items-center gap-2" style="height:34px; font-size:12px; padding:0 16px; border-radius:4px;">
                <i class="fa-solid fa-plus"></i> Add Room Type
            </a>
        </div>
    </div>
</div>

<div class="page-content-area">

    @if(session('success'))
        <div class="admin-alert success mb-3" style="border-radius:6px;">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="admin-alert mb-3" style="border-radius:6px; background:#fffbeb; border:1px solid #fcd34d; color:#92400e;">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('warning') }}
        </div>
    @endif
    @if(session('error'))
        <div class="admin-alert mb-3" style="border-radius:6px; background:#fef2f2; border:1px solid #fca5a5; color:#991b1b;">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ session('error') }}
        </div>
    @endif

    {{-- MAIN CLEAN DATA CARD --}}
    <div class="data-table-card p-0 mb-4" style="border-radius:6px; background:#ffffff; border:1px solid #e8e8e8; box-shadow:0 1px 3px rgba(0,0,0,0.03);">
        {{-- Card Header with Property Context, Title, and Search --}}
        <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2.5" style="background:#fafafa;">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-white text-dark border px-3 py-1.5 d-inline-flex align-items-center" style="font-size:12px; font-weight:600;">
                    <i class="fa-solid fa-hotel text-primary" style="margin-right:8px;"></i> {{ $property->name }}
                </span>
                <span class="badge bg-primary-light text-primary fw-bold px-2.5 py-1" style="font-size:11px; background:#e6f7ff; border:1px solid #91d5ff; border-radius:4px;">
                    {{ $rooms->count() }} Room Categories
                </span>
            </div>
            <div style="width:260px; max-width:100%;">
                <input type="text" id="roomSearchInput" class="form-control form-control-sm" placeholder="Quick search room name, bed..." onkeyup="filterRoomsSearch(this.value)" style="height:32px; font-size:12.5px; border:1px solid #d9d9d9; border-radius:4px;">
            </div>
        </div>

        {{-- Table View --}}
        <div class="table-responsive">
            <table class="table table-stockifly align-middle mb-0" id="roomsTable">
                <thead>
                    <tr>
                        <th style="padding-left: 20px !important;">Room Category</th>
                        <th>Bed &amp; Occupancy</th>
                        <th>Base Rate / Night</th>
                        <th>Inventory Units</th>
                        <th>Inclusions</th>
                        <th style="text-align:right; padding-right: 20px !important;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($rooms as $r)
                    <tr class="room-row-item" data-name="{{ strtolower($r->name) }}" data-bed="{{ strtolower($r->bed_type ?? '') }}">
                        <td style="padding-left: 20px !important;">
                            <div class="d-flex align-items-center gap-3">
                                @php
                                    $roomThumb = (!empty($r->images) && is_array($r->images)) ? $r->images[0] : null;
                                @endphp
                                @if($roomThumb)
                                    <img src="{{ media_url($roomThumb) }}" width="48" height="38" style="object-fit:cover; border-radius:4px; flex-shrink:0; border:1px solid #e2e8f0;" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1590490360182-c33d57733427?w=120&h=80&fit=crop'">
                                @else
                                    <div style="width:48px; height:38px; border-radius:4px; background:#f0f7ff; color:#2067e1; display:flex; align-items:center; justify-content:center; font-size:15px; flex-shrink:0; border:1px solid #d0e2ff;">
                                        <i class="fa-solid fa-bed"></i>
                                    </div>
                                @endif
                                <div>
                                    <strong style="font-size:13.5px; color:#1e293b; display:block;">{{ $r->name }}</strong>
                                    <span style="font-size:11px; color:#64748b;">
                                        ID #{{ $r->id }} • {{ $r->room_size_sqm ? $r->room_size_sqm . ' m² • ' : '' }}{{ !empty($r->facilities) ? count($r->facilities) . ' amenities' : 'Standard setup' }}
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-light text-dark border px-2.5 py-1 d-inline-flex align-items-center" style="font-size:11.5px; font-weight:600;">
                                    <i class="fa-solid fa-bed text-primary" style="margin-right:6px;"></i> {{ $r->bed_type ?: '—' }}
                                </span>
                                <span class="badge bg-light text-secondary border px-2.5 py-1 d-inline-flex align-items-center" style="font-size:11px;">
                                    <i class="fa-solid fa-user" style="margin-right:6px;"></i> {{ $r->max_adults }} Adults @if($r->max_children) + {{ $r->max_children }} Child @endif @if($r->max_extra_beds) · {{ $r->max_extra_beds }} extra {{ \Illuminate\Support\Str::plural('bed', $r->max_extra_beds) }} @endif
                                </span>
                            </div>
                        </td>
                        <td>
                            <strong style="color:#2067e1; font-size:14.5px;">৳ {{ number_format($r->price_per_night) }}</strong>
                            <small class="text-muted d-block" style="font-size:10.5px;">per night</small>
                        </td>
                        <td>
                            <span class="badge bg-success-light text-success fw-bold px-2.5 py-1 d-inline-flex align-items-center" style="font-size:11.5px; background:#f6ffed; border:1px solid #b7eb8f; border-radius:4px;">
                                <i class="fa-solid fa-door-open" style="margin-right:6px;"></i> {{ $r->total_rooms ?? 10 }} Units Available
                            </span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                @if($r->breakfast_included)
                                    <span class="badge bg-success text-white px-2.5 py-1 d-inline-flex align-items-center" style="font-size:11px; border-radius:4px; font-weight:600;">
                                        <i class="fa-solid fa-utensils" style="margin-right:5px;"></i> Breakfast
                                    </span>
                                @endif
                                @if($r->free_cancellation)
                                    <span class="badge bg-info text-white px-2.5 py-1 d-inline-flex align-items-center" style="font-size:11px; border-radius:4px; font-weight:600;">
                                        <i class="fa-solid fa-rotate-left" style="margin-right:5px;"></i> Free Cancel
                                    </span>
                                @endif
                                @if(!$r->breakfast_included && !$r->free_cancellation)
                                    <span class="text-muted small" style="font-size:11.5px;">Room Only</span>
                                @endif
                            </div>
                        </td>
                        <td style="text-align:right; padding-right: 20px !important;">
                            <div class="d-inline-flex gap-1.5 align-items-center">
                                {{-- Quick Calendar Rate Shortcut --}}
                                <a href="{{ route('vendor.availability.index', ['room_id' => $r->id]) }}" class="btn btn-sm btn-outline-primary" title="Rates Calendar" style="width:30px; height:30px; padding:0; display:inline-flex; align-items:center; justify-content:center; border-radius:4px; font-size:12px;">
                                    <i class="fa-solid fa-calendar-days"></i>
                                </a>

                                {{-- Calendar sync with other booking sites (iCal) --}}
                                <button type="button" class="btn btn-sm {{ $r->ical_import_url ? 'btn-outline-success' : 'btn-light border text-secondary' }}" title="Calendar Sync (iCal)"
                                        style="width:30px; height:30px; padding:0; display:inline-flex; align-items:center; justify-content:center; border-radius:4px; font-size:12px;"
                                        data-bs-toggle="modal" data-bs-target="#icalSyncModal"
                                        data-room-name="{{ $r->name }}"
                                        data-export-url="{{ route('vendor.rooms.ical.export', $r->id) }}"
                                        data-import-action="{{ route('vendor.rooms.ical.import', $r->id) }}"
                                        data-disconnect-action="{{ route('vendor.rooms.ical.disconnect', $r->id) }}"
                                        data-import-url="{{ $r->ical_import_url }}"
                                        data-synced-at="{{ $r->ical_synced_at?->timezone(site_tz())->format('d M Y, h:i A') }}"
                                        data-sync-message="{{ $r->ical_sync_message }}">
                                    <i class="fa-solid fa-rotate"></i>
                                </button>

                                {{-- Edit Modal Button --}}
                                <a href="{{ route('vendor.rooms.edit', [$property->id, $r->id]) }}" class="btn btn-sm btn-light border text-primary" title="Edit Room Details" style="width:30px; height:30px; padding:0; display:inline-flex; align-items:center; justify-content:center; border-radius:4px; font-size:12px;">
                                    <i class="fa-solid fa-pen"></i>
                                </a>

                                {{-- Delete Form --}}
                                <form action="{{ route('vendor.rooms.destroy', [$property->id, $r->id]) }}" method="POST" data-confirm="Are you sure you want to delete room category: {{ $r->name }}?" onsubmit="return confirm(this.dataset.confirm);" class="d-inline m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Room" style="width:30px; height:30px; padding:0; display:inline-flex; align-items:center; justify-content:center; border-radius:4px; font-size:12px;">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <div style="font-size:32px; color:#cbd5e1; margin-bottom:8px;"><i class="fa-solid fa-bed"></i></div>
                            <h6 class="fw-bold text-dark mb-1">No Room Categories Configured</h6>
                            <p class="mb-3" style="font-size:13px; color:#64748b;">Add your first room type for this property to start managing inventory.</p>
                            <a href="{{ route('vendor.rooms.create', $property->id) }}" class="btn btn-primary btn-sm fw-bold px-3 py-1.5" style="background:#2067e1; border-radius:4px;">
                                <i class="fa-solid fa-plus" style="margin-right:5px;"></i> Add Room Type
                            </a>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- Calendar sync (iCal) --}}
<div class="modal fade" id="icalSyncModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:6px;">
            <div class="modal-header py-2">
                <h6 class="modal-title fw-bold"><i class="fa-solid fa-rotate me-1 text-primary"></i> Calendar Sync — <span id="icalRoomName"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="font-size:13px;">
                <label class="form-label fw-bold mb-1" style="font-size:12px;">1. Send this room's calendar to another booking site</label>
                <p class="text-muted mb-2" style="font-size:12px;">Download the calendar file of this room's reservations and closed nights, then import it on the other site.</p>
                <a id="icalExportLink" href="#" class="btn btn-sm btn-outline-primary fw-bold mb-3"><i class="fa-solid fa-download me-1"></i> Download calendar (.ics)</a>

                <form id="icalImportForm" method="POST" action="#" class="m-0">
                    @csrf
                    <label for="icalImportUrl" class="form-label fw-bold mb-1" style="font-size:12px;">2. Bring another site's calendar here</label>
                    <p class="text-muted mb-2" style="font-size:12px;">Paste the https:// iCal link from the other site. Nights reserved there close here, and the link is checked again every 30 minutes.</p>
                    <input type="url" name="ics_url" id="icalImportUrl" class="form-control form-control-sm mb-2" placeholder="https://..." maxlength="500" required>
                    <div id="icalSyncStatus" class="text-muted mb-2" style="font-size:12px;"></div>
                    <button type="submit" class="btn btn-sm btn-primary fw-bold" style="background:#2067e1;"><i class="fa-solid fa-rotate me-1"></i> Save &amp; sync now</button>
                </form>

                <form id="icalDisconnectForm" method="POST" action="#" class="mt-2 m-0" style="display:none;" onsubmit="return confirm('Stop syncing this calendar? Nights it closed will be opened again.');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-light border text-danger fw-bold"><i class="fa-solid fa-link-slash me-1"></i> Stop syncing</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('icalSyncModal')?.addEventListener('show.bs.modal', function (event) {
    const d = event.relatedTarget ? event.relatedTarget.dataset : {};
    document.getElementById('icalRoomName').textContent = d.roomName || '';
    document.getElementById('icalExportLink').href = d.exportUrl || '#';
    document.getElementById('icalImportForm').action = d.importAction || '#';
    document.getElementById('icalImportUrl').value = d.importUrl || '';
    const disconnect = document.getElementById('icalDisconnectForm');
    disconnect.action = d.disconnectAction || '#';
    disconnect.style.display = d.importUrl ? '' : 'none';
    const status = [];
    if (d.syncedAt) status.push('Last synced: ' + d.syncedAt);
    if (d.syncMessage) status.push(d.syncMessage);
    document.getElementById('icalSyncStatus').textContent = status.join(' — ');
});
</script>


@endsection

@section('scripts')
<style>
/* 60 FPS GPU-Accelerated Animations */
.room-grid-item .card {
    transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
    contain: content;
    transform: translateZ(0);
}
.room-grid-item .card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(0,0,0,0.08) !important;
    border-color: #2067e1 !important;
}
</style>

<script>
/**
 * Switch View: Table View vs Grid / Card View
 */
function toggleRoomView(mode) {
    const tableView = document.getElementById('roomsTableView');
    const gridView  = document.getElementById('roomsGridView');
    const btnTable  = document.getElementById('btnViewTable');
    const btnGrid   = document.getElementById('btnViewGrid');

    if (mode === 'grid') {
        if (tableView) tableView.style.display = 'none';
        if (gridView)  gridView.style.display  = 'block';
        if (btnGrid)   btnGrid.classList.add('active');
        if (btnTable)  btnTable.classList.remove('active');
        localStorage.setItem('vendor_room_view_mode', 'grid');
    } else {
        if (gridView)  gridView.style.display  = 'none';
        if (tableView) tableView.style.display = 'block';
        if (btnTable)  btnTable.classList.add('active');
        if (btnGrid)   btnGrid.classList.remove('active');
        localStorage.setItem('vendor_room_view_mode', 'table');
    }
}

// Restore saved view preference
document.addEventListener('DOMContentLoaded', function () {
    const savedMode = localStorage.getItem('vendor_room_view_mode') || 'table';
    toggleRoomView(savedMode);
});

/**
 * Filter Room Categories by Search Term
 */
function filterRoomsSearch(term) {
    const query = term.toLowerCase().trim();
    
    // Filter Table Rows
    document.querySelectorAll('.room-row-item').forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
    });

    // Filter Grid Cards
    document.querySelectorAll('.room-grid-item').forEach(card => {
        const text = card.innerText.toLowerCase();
        card.style.display = text.includes(query) ? '' : 'none';
    });
}

/**
 * Filter by Bed Type Dropdown
 */
function filterBedType(bed) {
    const query = bed.toLowerCase().trim();

    // Table
    document.querySelectorAll('.room-row-item').forEach(row => {
        const bedData = row.getAttribute('data-bed') || '';
        row.style.display = (!query || bedData.includes(query)) ? '' : 'none';
    });

    // Grid
    document.querySelectorAll('.room-grid-item').forEach(card => {
        const bedData = card.getAttribute('data-bed') || '';
        card.style.display = (!query || bedData.includes(query)) ? '' : 'none';
    });
}

// Copy / Excel / CSV / PDF / Print use the shared table helpers in layouts/vendor.blade.php.
</script>
@endsection
