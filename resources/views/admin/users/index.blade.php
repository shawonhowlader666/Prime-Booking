@extends('layouts.admin')
@section('title', 'User Accounts & Role Management | PRIME BOOKING Admin')

@section('content')

{{-- PAGE HEADER --}}
<div class="page-header-card">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <h1 class="page-title m-0">User Accounts &amp; Role Management</h1>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;"><button class="btn-tbl-copy" onclick="copyTableToClipboard('usersTable')"><i class="fa-solid fa-copy"></i> Copy</button>
            <button class="btn-tbl-excel" onclick="exportTableExcel('usersTable', 'users')"><i class="fa-solid fa-file-excel"></i> Excel</button>
            <button class="btn-export-csv" onclick="exportTableCSV('usersTable', 'users')"><i class="fa-solid fa-file-csv"></i> CSV</button>
            <button class="btn-export-pdf" onclick="exportTablePDF('usersTable', 'users')"><i class="fa-solid fa-file-pdf"></i> PDF</button>
            <button class="btn-tbl-copy" onclick="printTable('usersTable')"><i class="fa-solid fa-print"></i> Print</button>
            <button class="btn-add-primary" data-bs-toggle="modal" data-bs-target="#addUserModal" style="font-size:13px; height:36px; padding:0 16px; border-radius:4px; display:inline-flex; align-items:center; gap:8px;">
                <i class="fa-solid fa-user-plus"></i> <span>Add New User</span>
            </button></div>
    </div>
    <div class="page-breadcrumb mt-2">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house me-1.5"></i> Dashboard</a>
        <span class="sep">-</span><span>Users &amp; Vendors</span>
        <span class="sep">-</span><strong style="color:#333;">User Accounts</strong>
    </div>
</div>

{{-- PAGE CONTENT --}}
<div class="page-content-area">

    @if(session('success'))
        <div class="admin-alert success mb-4" style="border-radius:4px; padding:12px 16px;">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="admin-alert error mb-4" style="border-radius:4px; padding:12px 16px;">
            <i class="fa-solid fa-circle-xmark me-2"></i> {{ session('error') }}
        </div>
    @endif

    {{-- FILTER BAR --}}
    <div class="page-filters-bar mb-4" style="border-radius:4px; border:1px solid #e2e8f0; background:#ffffff; padding:16px;">
        <form method="GET" action="{{ route('admin.users.index') }}">
            <div class="row g-3 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:5px;">Role Filter</label>
                    <select name="role" class="form-select" style="height:36px; font-size:12.5px; border-radius:4px;" onchange="this.form.submit()">
                        <option value="all" {{ request('role') == 'all' ? 'selected' : '' }}>All Roles</option>
                        <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>Admins</option>
                        <option value="vendor" {{ request('role') == 'vendor' ? 'selected' : '' }}>Vendors / Partners</option>
                        <option value="customer" {{ request('role') == 'customer' ? 'selected' : '' }}>Guests / Customers</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:5px;">Account Status</label>
                    <select name="status" class="form-select" style="height:36px; font-size:12.5px; border-radius:4px;" onchange="this.form.submit()">
                        <option value="all" {{ request('status') == 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="banned" {{ request('status') == 'banned' ? 'selected' : '' }}>Banned / Suspended</option>
                        <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>Suspended (time-boxed) ({{ $stats['suspended'] ?? 0 }})</option>
                        <option value="archived" {{ request('status') == 'archived' ? 'selected' : '' }}>Archived ({{ $stats['archived'] ?? 0 }})</option>
                    </select>
                </div>
                <div class="col-12 col-md-5">
                    <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:5px;">Search Directory</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by name, email address, or phone..." style="height:36px; font-size:12.5px; border-radius:4px;">
                </div>
                <div class="col-12 col-md-3 d-flex gap-2 justify-content-end">
                    <button type="submit" class="btn btn-primary fw-bold px-3 flex-grow-1" style="height:36px; font-size:12.5px; border-radius:4px; background-color:var(--primary); border:none;">
                        <i class="fa-solid fa-filter me-1"></i> Filter Directory
                    </button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-light border fw-bold text-secondary px-3" style="height:36px; font-size:12.5px; border-radius:4px; display:inline-flex; align-items:center; justify-content:center;">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- Stockifly KPI Summary Cards Row --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="kpi-card" style="padding:16px 20px;">
                <p class="kpi-label mb-1" style="color:#8c8c8c; font-size:10.5px; font-weight:700;">TOTAL ACCOUNTS</p>
                <p class="kpi-value" style="font-size:20px; font-weight:800; color:#1e293b; margin:0;">{{ $stats['total'] ?? 0 }} Users</p>
                <div class="kpi-accent-bar" style="background:#7367f0;"></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card" style="padding:16px 20px;">
                <p class="kpi-label mb-1" style="color:#28c76f; font-size:10.5px; font-weight:700;">VENDOR PARTNERS</p>
                <p class="kpi-value" style="font-size:20px; font-weight:800; color:#28c76f; margin:0;">{{ $stats['vendors'] ?? 0 }} Partners</p>
                <div class="kpi-accent-bar" style="background:#28c76f;"></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card" style="padding:16px 20px;">
                <p class="kpi-label mb-1" style="color:#00cfe8; font-size:10.5px; font-weight:700;">ADMINISTRATORS</p>
                <p class="kpi-value" style="font-size:20px; font-weight:800; color:#00cfe8; margin:0;">{{ $stats['admins'] ?? 0 }} Admins</p>
                <div class="kpi-accent-bar" style="background:#00cfe8;"></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="kpi-card" style="padding:16px 20px;">
                <p class="kpi-label mb-1" style="color:#ea5455; font-size:10.5px; font-weight:700;">SUSPENDED / BANNED</p>
                <p class="kpi-value" style="font-size:20px; font-weight:800; color:#ea5455; margin:0;">{{ $stats['banned'] ?? 0 }} Accounts</p>
                <div class="kpi-accent-bar" style="background:#ea5455;"></div>
            </div>
        </div>
    </div>

    {{-- ENTERPRISE BULK ACTIONS BAR (Appears dynamically when 1+ users checked) --}}
    <div id="bulkActionBar" class="card mb-3" style="display:none; background:#ffffff; color:#202124; border:1px solid #dadce0; border-left:4px solid #14b8a6;">
        <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge text-white px-2.5 py-1.5" id="bulkSelectedCountBadge" style="font-size:12px; font-weight:700; background-color:#14b8a6;">0 Selected</span>
                <span style="font-size:13px; font-weight:600; color:#3c4043;">Bulk Actions:</span>
            </div>
            
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-success fw-bold text-white px-3 d-inline-flex align-items-center gap-1.5" onclick="submitBulkAction('activate')" style="height:30px; font-size:12px;">
                    <i class="fa-solid fa-user-check"></i> Activate Selected
                </button>
                <button type="button" class="btn btn-sm btn-danger fw-bold text-white px-3 d-inline-flex align-items-center gap-1.5" onclick="submitBulkAction('ban')" style="height:30px; font-size:12px;">
                    <i class="fa-solid fa-ban"></i> Ban Selected
                </button>
                <button type="button" class="btn btn-sm btn-info fw-bold text-white px-3 d-inline-flex align-items-center gap-1.5" onclick="submitBulkAction('make_vendor')" style="height:30px; font-size:12px;">
                    <i class="fa-solid fa-user-gear"></i> Make Vendor
                </button>
                <button type="button" class="btn btn-sm btn-light border fw-bold text-dark px-3 d-inline-flex align-items-center gap-1.5" onclick="submitBulkAction('make_customer')" style="height:30px; font-size:12px;">
                    <i class="fa-solid fa-user"></i> Make Customer
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger fw-bold px-3 d-inline-flex align-items-center gap-1.5" onclick="submitBulkAction('delete')" style="height:30px; font-size:12px;">
                    <i class="fa-solid fa-trash-can"></i> Delete
                </button>
                <button type="button" class="btn btn-sm btn-light border text-secondary px-2.5" onclick="clearAllSelections()" style="height:30px; font-size:12px;" title="Cancel Selection">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Hidden form for Bulk Actions submission --}}
    <form id="bulkActionForm" method="POST" action="{{ route('admin.users.bulk-action') }}" style="display:none;">
        @csrf
        <input type="hidden" name="action" id="bulkActionInput">
        <div id="bulkUserIdsContainer"></div>
    </form>

    {{-- SAAS DATA TABLE CARD --}}
    <div class="data-table-card p-0" style="border-radius:4px; border:1px solid #e2e8f0; background:#ffffff;">
        <div class="saas-table-toolbar" style="padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <h6 class="mb-0 fw-bold text-dark" style="font-size:14px;"><i class="fa-solid fa-users me-2 text-primary"></i> User Directory &amp; Permissions Control ({{ count($users) }} Listed)</h6>
            <div style="width:240px;">
                <input type="text" class="form-control form-control-sm" placeholder="Quick search users..." onkeyup="filterTableSearch('usersTable', this.value)" style="font-size:12.5px; border-radius:4px; height:34px; padding:0 12px;">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-stockifly mb-0" id="usersTable">
                <thead>
                    <tr>
                        <th style="width:36px; text-align:center;"><input type="checkbox" class="tbl-select-checkbox tbl-master-check" onclick="toggleAllRows('usersTable', this)" title="Select All Rows"></th>
                        <th data-split="User|E-mail|Sign-in">User &amp; Auth Provider</th>
                        <th>Phone &amp; Contact</th>
                        <th>Role Privilege</th>
                        <th data-split="Bookings|Total Spent">Bookings / Total Spent</th>
                        <th>Joined Date</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($users as $u)
                    <tr>
                        <td style="text-align:center;"><input type="checkbox" class="tbl-row-check tbl-select-checkbox" value="{{ $u->id }}" onchange="updateRowHighlight(this)"></td>
                        <td>
                            <div class="d-flex align-items-center gap-2.5">
                                @if($u->avatar)
                                    <img src="{{ $u->avatar }}" alt="{{ $u->name }}" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover; border:1px solid #cbd5e1;">
                                @else
                                    <div class="rounded-circle text-white fw-bold d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: var(--primary); font-size: 14px;">
                                        {{ strtoupper(substr($u->name ?? 'U', 0, 1)) }}
                                    </div>
                                @endif
                                <div>
                                    <strong style="font-size:13px; color:#1e293b; display:block;">{{ $u->name }}</strong>
                                    <span style="font-size:11px; color:#64748b;">{{ $u->email }}</span>
                                    @if($u->google_id || (isset($u->socialAccounts) && $u->socialAccounts->contains('provider', 'google')))
                                        <span class="badge bg-primary bg-opacity-10 text-primary fw-semibold ms-1" style="font-size: 10px; border-radius: 4px;">
                                            <i class="fa-brands fa-google me-1"></i> Google OAuth
                                        </span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary fw-semibold ms-1" style="font-size: 10px; border-radius: 4px;">
                                            <i class="fa-solid fa-envelope me-1"></i> Email
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td style="font-size:12.5px; color:#334155;">{{ $u->phone ?? 'N/A' }}</td>
                        <td>
                            @if(in_array($u->role, ['admin', 'super_admin']))
                                <span class="badge bg-purple text-white" style="background:#7367f0; font-size:11px; font-weight:700; padding:4px 8px; border-radius:4px;">ADMIN</span>
                            @elseif($u->role === 'vendor')
                                <span class="badge bg-success text-white" style="font-size:11px; font-weight:700; padding:4px 8px; border-radius:4px;">VENDOR</span>
                            @else
                                <span class="badge bg-light text-secondary border" style="font-size:11px; font-weight:600; padding:4px 8px; border-radius:4px;">CUSTOMER</span>
                            @endif
                        </td>
                        <td>
                            <strong class="d-block text-dark" style="font-size: 13px;">{{ $u->bookings_count ?? 0 }}</strong>
                            <small class="text-success fw-bold" style="font-size: 11.5px;">৳ {{ number_format($u->bookings ? $u->bookings->sum('total_price') : 0) }} BDT</small>
                        </td>
                        <td style="font-size:12px; color:#64748b;">
                            {{ $u->created_at ? $u->created_at->timezone(site_tz())->format('M d, Y') : 'N/A' }}
                        </td>
                        <td>
                            <span class="badge-status {{ $u->status == 'banned' ? 'cancelled' : 'confirmed' }}">
                                {{ ucfirst($u->status ?? 'Active') }}
                            </span>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <div class="d-inline-flex align-items-center gap-1.5">
                                {{-- Only Direct Call button outside if phone exists --}}
                                @if($u->phone)
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $u->phone) }}" class="btn btn-sm btn-light border text-success shadow-none p-0 d-inline-flex align-items-center justify-content-center" style="width:32px; height:32px; border-radius:6px; background:#f0fdf4; border-color:#bbf7d0 !important;" title="Direct Call ({{ $u->phone }})">
                                        <i class="fa-solid fa-phone" style="font-size:12.5px; color:#16a34a;"></i>
                                    </a>
                                @endif

                                {{-- Settings Gear Dropdown containing All Options & Ban Button --}}
                                <div class="dropdown action-gear-dropdown d-inline-block">
                                    <button class="btn btn-light btn-sm action-gear-btn shadow-none border" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="width:32px; height:32px; padding:0; border-radius:6px; background:#f8fafc; color:#475569; border-color:#e2e8f0 !important;" title="Settings &amp; Actions">
                                        <i class="fa-solid fa-gear"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width:215px; border-radius:8px; font-size:12.5px; border:1px solid #e2e8f0; padding:6px 0; z-index:1050;">
                                        <li>
                                            <a class="dropdown-item py-1.5 px-3" href="{{ route('admin.users.show', $u->id) }}">
                                                <i class="fa-solid fa-eye text-primary me-2"></i> View Profile &amp; History
                                            </a>
                                        </li>
                                        @if($u->trashed())
                                        <li>
                                            <form action="{{ route('admin.users.restore', $u->id) }}" method="POST" class="m-0">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-1.5 px-3 text-success">
                                                    <i class="fa-solid fa-rotate-left me-2"></i> Restore Archived Account
                                                </button>
                                            </form>
                                        </li>
                                        @endif
                                        <li>
                                            <button type="button" class="dropdown-item py-1.5 px-3 text-dark"
                                                data-id="{{ $u->id }}"
                                                data-name="{{ $u->name }}"
                                                data-email="{{ $u->email }}"
                                                data-phone="{{ $u->phone ?? '' }}"
                                                data-role="{{ $u->role }}"
                                                data-status="{{ $u->status ?? 'active' }}"
                                                onclick="openEditUserModal(this)">
                                                <i class="fa-solid fa-user-pen text-warning me-2"></i> Quick Edit Account
                                            </button>
                                        </li>

                                        {{-- Contact Channels inside Settings --}}
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li class="dropdown-header text-uppercase text-muted" style="font-size:10px; font-weight:700; letter-spacing:0.5px; padding:4px 16px 2px;">Messaging &amp; Contact</li>
                                        @if($u->phone)
                                        <li>
                                            <a class="dropdown-item py-1.5 px-3 text-success" href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $u->phone) }}?text=Hello%20{{ urlencode($u->name) }},%20greetings%20from%20Prime%20Booking!" target="_blank">
                                                <i class="fa-brands fa-whatsapp me-2" style="color:#25D366;"></i> WhatsApp Chat
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item py-1.5 px-3 text-info" href="sms:{{ preg_replace('/[^0-9+]/', '', $u->phone) }}?body=Hello%20{{ urlencode($u->name) }},%20Prime%20Booking%20update:">
                                                <i class="fa-solid fa-comment-sms me-2"></i> Send Mobile SMS
                                            </a>
                                        </li>
                                        @endif
                                        <li>
                                            <a class="dropdown-item py-1.5 px-3 text-secondary" href="mailto:{{ $u->email }}?subject=Prime%20Booking%20Support&body=Dear%20{{ urlencode($u->name) }},">
                                                <i class="fa-solid fa-envelope me-2 text-danger"></i> Send Email ({{ $u->email }})
                                            </a>
                                        </li>

                                        @if($u->role === 'customer')
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form action="{{ route('admin.users.promote-vendor', $u->id) }}" method="POST" class="m-0">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-1.5 px-3 text-info">
                                                    <i class="fa-solid fa-user-gear me-2"></i> Promote to Vendor
                                                </button>
                                            </form>
                                        </li>
                                        @endif

                                        {{-- 100% Functional Ban / Unban Button --}}
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            @if($u->status == 'banned')
                                            <form action="{{ route('admin.users.activate', $u->id) }}" method="POST" class="m-0">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-1.5 px-3 text-success fw-bold">
                                                    <i class="fa-solid fa-user-check me-2"></i> Unban &amp; Activate Account
                                                </button>
                                            </form>
                                            @else
                                            <form action="{{ route('admin.users.ban', $u->id) }}" method="POST" class="m-0" onsubmit="return confirm({{ Js::from('Are you sure you want to BAN user ' . $u->name . ' (' . $u->email . ')?') }})">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-1.5 px-3 text-danger fw-bold">
                                                    <i class="fa-solid fa-ban me-2"></i> Ban &amp; Block Account
                                                </button>
                                            </form>
                                            @endif
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center; padding:32px; color:#8c8c8c;">
                            <i class="fa-solid fa-user-slash" style="font-size:28px; color:#d9d9d9; display:block; margin-bottom:8px;"></i>
                            No users matching filter criteria.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <x-table-footer :items="$users" :perPage="25" />
    </div>

</div>

{{-- CREATE USER MODAL --}}
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:4px; border:1px solid #e2e8f0; box-shadow:0 10px 40px rgba(0,0,0,0.15);">
            <div class="modal-header" style="border-bottom:1px solid #e2e8f0; padding:16px 20px;">
                <h6 class="modal-title fw-bold" style="font-size:15px; color:#0f172a;">
                    <i class="fa-solid fa-user-plus text-primary me-2"></i> Add New User Account
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf
                <div class="modal-body" style="padding:20px;">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Full Name <span style="color:#ff4d4f;">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Shawon Howlader" required style="font-size:13px; height:38px; border-radius:4px;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Email Address <span style="color:#ff4d4f;">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="e.g. user@primebooking.com.bd" required style="font-size:13px; height:38px; border-radius:4px;">
                    </div>
                    <div class="row g-2.5 mb-3">
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Password <span style="color:#ff4d4f;">*</span></label>
                            <input type="password" name="password" class="form-control" placeholder="••••••••" required style="font-size:13px; height:38px; border-radius:4px;">
                        </div>
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Confirm Password <span style="color:#ff4d4f;">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••" required style="font-size:13px; height:38px; border-radius:4px;">
                        </div>
                    </div>
                    <div class="row g-2.5 mb-3">
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Role Privilege</label>
                            <select name="role" class="form-select" style="font-size:13px; height:38px; border-radius:4px;">
                                <option value="customer">Guest / Customer</option>
                                <option value="vendor">Vendor Partner</option>
                                {{-- Only a super admin may create staff accounts; others were offered the choice and then refused. --}}
                                @if(auth()->user()->isSuperAdmin())
                                    <option value="admin">Administrator</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Phone Number</label>
                            <input type="text" name="phone" class="form-control" placeholder="e.g. 01711223344" style="font-size:13px; height:38px; border-radius:4px;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid #e2e8f0; padding:12px 20px;">
                    <button type="button" class="btn btn-light border text-secondary fw-bold" data-bs-dismiss="modal" style="font-size:13px; height:36px; border-radius:4px;">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold text-white" style="font-size:13px; height:36px; border-radius:4px; background-color:var(--primary); border:none;">Create Account <i class="fa-solid fa-check ms-1"></i></button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- EDIT USER MODAL --}}
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:4px; border:1px solid #e2e8f0; box-shadow:0 10px 40px rgba(0,0,0,0.15);">
            <div class="modal-header" style="border-bottom:1px solid #e2e8f0; padding:16px 20px;">
                <h6 class="modal-title fw-bold" style="font-size:15px; color:#0f172a;">
                    <i class="fa-solid fa-user-pen text-warning me-2"></i> Edit Account — <span id="editUserModalName" style="color:var(--primary);"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editUserForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body" style="padding:20px;">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Full Name <span style="color:#ff4d4f;">*</span></label>
                        <input type="text" name="name" id="editUserName" class="form-control" required style="font-size:13px; height:38px; border-radius:4px;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Email Address <span style="color:#ff4d4f;">*</span></label>
                        <input type="email" name="email" id="editUserEmail" class="form-control" required style="font-size:13px; height:38px; border-radius:4px;">
                    </div>
                    <div class="row g-2.5 mb-3">
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Phone Number</label>
                            <input type="text" name="phone" id="editUserPhone" class="form-control" style="font-size:13px; height:38px; border-radius:4px;">
                        </div>
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Role Privilege</label>
                            <select name="role" id="editUserRole" class="form-select" style="font-size:13px; height:38px; border-radius:4px;">
                                <option value="customer">Guest / Customer</option>
                                <option value="vendor">Vendor Partner</option>
                                <option value="admin">Administrator</option>
                                {{-- Without this choice a super admin's row opened with a blank role, and saving forced a demotion. --}}
                                @if(auth()->user()->isSuperAdmin())
                                    <option value="super_admin">Super Administrator</option>
                                @endif
                            </select>
                        </div>
                    </div>
                    <div class="row g-2.5 mb-3">
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Status</label>
                            <select name="status" id="editUserStatus" class="form-select" style="font-size:13px; height:38px; border-radius:4px;">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="banned">Banned / Suspended</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label" style="font-size:12px; font-weight:600; color:#1e293b; margin-bottom:6px;">Reset Password (Optional)</label>
                            <input type="password" name="password" class="form-control" placeholder="Leave blank to keep same" style="font-size:13px; height:38px; border-radius:4px;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid #e2e8f0; padding:12px 20px;">
                    <button type="button" class="btn btn-light border text-secondary fw-bold" data-bs-dismiss="modal" style="font-size:13px; height:36px; border-radius:4px;">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold text-white" style="font-size:13px; height:36px; border-radius:4px; background-color:var(--primary); border:none;">Update Account <i class="fa-solid fa-check ms-1"></i></button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
function openEditUserModal(target, maybeName, maybeEmail, maybePhone, maybeRole, maybeStatus) {
    let id, name, email, phone, role, status;
    if (typeof target === 'object' && target !== null && target.getAttribute) {
        id     = target.getAttribute('data-id');
        name   = target.getAttribute('data-name') || '';
        email  = target.getAttribute('data-email') || '';
        phone  = target.getAttribute('data-phone') || '';
        role   = target.getAttribute('data-role') || 'customer';
        status = target.getAttribute('data-status') || 'active';
    } else {
        id     = target;
        name   = maybeName || '';
        email  = maybeEmail || '';
        phone  = maybePhone || '';
        role   = maybeRole || 'customer';
        status = maybeStatus || 'active';
    }
    document.getElementById('editUserForm').action = '/admin/users/' + id;
    document.getElementById('editUserModalName').textContent = name;
    document.getElementById('editUserName').value  = name;
    document.getElementById('editUserEmail').value = email;
    document.getElementById('editUserPhone').value = phone;
    document.getElementById('editUserRole').value  = role;
    document.getElementById('editUserStatus').value= status;
    new bootstrap.Modal(document.getElementById('editUserModal')).show();
}

function updateBulkBar() {
    const checkedBoxes = document.querySelectorAll('.tbl-row-check:checked');
    const count = checkedBoxes.length;
    const bar = document.getElementById('bulkActionBar');
    const badge = document.getElementById('bulkSelectedCountBadge');
    
    if (bar && badge) {
        if (count > 0) {
            bar.style.display = 'block';
            badge.textContent = count + ' Selected';
        } else {
            bar.style.display = 'none';
            const masterCheck = document.querySelector('.tbl-master-check');
            if (masterCheck) masterCheck.checked = false;
        }
    }
}

function toggleAllRows(tableId, masterCheck) {
    const checkboxes = document.querySelectorAll('#' + tableId + ' .tbl-row-check');
    checkboxes.forEach(cb => {
        cb.checked = masterCheck.checked;
        const tr = cb.closest('tr');
        if (tr) {
            tr.style.backgroundColor = masterCheck.checked ? 'rgba(32, 103, 225, 0.06)' : '';
        }
    });
    updateBulkBar();
}

function updateRowHighlight(cb) {
    const tr = cb.closest('tr');
    if (tr) {
        tr.style.backgroundColor = cb.checked ? 'rgba(32, 103, 225, 0.06)' : '';
    }
    updateBulkBar();
}

function clearAllSelections() {
    document.querySelectorAll('.tbl-row-check').forEach(cb => {
        cb.checked = false;
        const tr = cb.closest('tr');
        if (tr) tr.style.backgroundColor = '';
    });
    const masterCheck = document.querySelector('.tbl-master-check');
    if (masterCheck) masterCheck.checked = false;
    updateBulkBar();
}

function submitBulkAction(actionType) {
    const checkedBoxes = document.querySelectorAll('.tbl-row-check:checked');
    if (checkedBoxes.length === 0) {
        alert('Please select at least one user.');
        return;
    }

    let confirmMsg = 'Are you sure you want to perform this action on ' + checkedBoxes.length + ' selected user(s)?';
    if (actionType === 'ban') {
        confirmMsg = 'Are you sure you want to BAN and BLOCK ' + checkedBoxes.length + ' selected user account(s)?';
    } else if (actionType === 'delete') {
        confirmMsg = 'WARNING: Are you sure you want to PERMANENTLY DELETE ' + checkedBoxes.length + ' selected user account(s)? This cannot be undone.';
    }

    if (!confirm(confirmMsg)) {
        return;
    }

    const form = document.getElementById('bulkActionForm');
    document.getElementById('bulkActionInput').value = actionType;
    const container = document.getElementById('bulkUserIdsContainer');
    container.innerHTML = '';

    checkedBoxes.forEach(cb => {
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'user_ids[]';
        hidden.value = cb.value;
        container.appendChild(hidden);
    });

    form.submit();
}

function filterTableSearch(tableId, query) {
    const term = query.toLowerCase().trim();
    const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(term) ? '' : 'none';
    });
}
</script>
@endsection
