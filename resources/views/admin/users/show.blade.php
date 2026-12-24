@extends('layouts.admin')
@section('title', 'User Profile: ' . $user->name . ' | PRIME BOOKING Admin')

@section('content')

{{-- PAGE HEADER --}}
<div class="page-header-card">
    <div class="page-breadcrumb">
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-house"></i> Dashboard</a>
        <span class="sep">-</span><a href="{{ route('admin.users.index') }}">Users</a>
        <span class="sep">-</span><strong style="color:#333;">Account Profile</strong>
    </div>
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-top:6px;">
        <h1 class="page-title">User Account: {{ $user->name }}</h1>
        <a href="{{ route('admin.users.index') }}" class="btn-export-csv" style="border-color:#d9d9d9; color:#595959;">
            <i class="fa-solid fa-arrow-left"></i> Back to All Users
        </a>
    </div>
</div>

{{-- PAGE CONTENT --}}
<div class="page-content-area">

    @if(session('success'))
        <div class="admin-alert success mb-3">
            <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
        </div>
    @endif
    @foreach(['error' => 'danger', 'warning' => 'warning'] as $flash => $tone)
        @if(session($flash))
            <div class="alert alert-{{ $tone }} mb-3" style="font-size:13px;">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ session($flash) }}
            </div>
        @endif
    @endforeach
    @if($errors->any())
        <div class="alert alert-danger mb-3" style="font-size:13px;">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $errors->first() }}
        </div>
    @endif
    @if($user->trashed())
        <div class="alert alert-secondary mb-3 d-flex align-items-center justify-content-between" style="font-size:13px;">
            <span><i class="fa-solid fa-box-archive me-1"></i> This account was archived on {{ $user->deleted_at->timezone(site_tz())->format('d M Y, h:i A') }}.</span>
            <form action="{{ route('admin.users.restore', $user->id) }}" method="POST" class="m-0">@csrf
                <button class="btn btn-sm btn-success">Restore</button>
            </form>
        </div>
    @endif
    @if($user->isSuspended() || ($user->isBanned() && $user->moderation_reason))
        <div class="alert alert-warning mb-3" style="font-size:13px;">
            <i class="fa-solid fa-user-lock me-1"></i>
            @if($user->isSuspended()) Suspended until <strong>{{ $user->suspended_until->format('d M Y, h:i A') }}</strong>. @else Banned. @endif
            Reason: {{ $user->moderation_reason ?? '—' }}
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">

            {{-- User Information --}}
            <div class="form-card mb-3" style="border-radius:6px; border:1px solid #e2e8f0; background:#fff; padding:20px;">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-3 mb-3 border-bottom">
                    <div class="form-section-title mb-0" style="font-size:15px; font-weight:700; color:#1e293b;">
                        <i class="fa-solid fa-address-card me-1.5 text-primary"></i> Profile &amp; Omni-Channel Contact Hub
                    </div>
                    {{-- 1-Click Direct Omni-Channel Trigger Buttons --}}
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if($user->phone)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $user->phone) }}" class="btn btn-sm btn-outline-success fw-bold px-3 py-1.5" style="border-radius:4px; font-size:12.5px;" title="Direct Call">
                                <i class="fa-solid fa-phone me-1"></i> Direct Call
                            </a>
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $user->phone) }}?text=Hello%20{{ urlencode($user->name) }},%20greetings%20from%20Prime%20Booking!" target="_blank" class="btn btn-sm btn-success fw-bold px-3 py-1.5 text-white" style="border-radius:4px; font-size:12.5px; background:#25D366; border-color:#25D366;" title="WhatsApp Chat">
                                <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
                            </a>
                            <a href="sms:{{ preg_replace('/[^0-9+]/', '', $user->phone) }}?body=Hello%20{{ urlencode($user->name) }},%20Prime%20Booking%20Update:" class="btn btn-sm btn-outline-primary fw-bold px-3 py-1.5" style="border-radius:4px; font-size:12.5px;" title="Send SIM SMS">
                                <i class="fa-solid fa-comment-sms me-1"></i> Send SMS
                            </a>
                        @endif
                        <a href="mailto:{{ $user->email }}?subject=Prime%20Booking%20Notification&body=Dear%20{{ urlencode($user->name) }}," class="btn btn-sm btn-outline-danger fw-bold px-3 py-1.5" style="border-radius:4px; font-size:12.5px;" title="Gmail / Email">
                            <i class="fa-solid fa-envelope me-1"></i> Gmail / Mail
                        </a>
                        @if($user->last_login_ip && !in_array($user->last_login_ip, ['127.0.0.1', '::1']))
                            <a href="https://ipinfo.io/{{ $user->last_login_ip }}" target="_blank" class="btn btn-sm btn-outline-secondary fw-bold px-2.5 py-1.5" style="border-radius:4px; font-size:12.5px;" title="IP Geolocation Lookup">
                                <i class="fa-solid fa-globe me-1"></i> IP Lookup
                            </a>
                        @endif
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase;">Full Name</label>
                        <p style="font-size:15px; font-weight:700; color:#1e293b; margin:0;">{{ $user->name }}</p>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase;">Email Address</label>
                        <p style="font-size:14px; font-weight:600; color:#334155; margin:0;">{{ $user->email }}</p>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase;">Phone Number</label>
                        <p style="font-size:14px; font-weight:600; color:#334155; margin:0;">{{ $user->phone ?? 'Not provided' }}</p>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase;">Registration Date</label>
                        <p style="font-size:14px; font-weight:600; color:#334155; margin:0;">{{ $user->created_at ? $user->created_at->timezone(site_tz())->format('F d, Y, h:i A') : 'N/A' }}</p>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase;">Last Login IP &amp; Activity</label>
                        <p style="font-size:13.5px; font-weight:600; color:#334155; margin:0;">
                            <code>{{ $user->last_login_ip ?? 'No recorded IP' }}</code>
                            @if($user->last_login_at)
                                <small class="text-muted ms-1">({{ $user->last_login_at->diffForHumans() }})</small>
                            @endif
                        </p>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:11.5px; color:#64748b; font-weight:600; text-transform:uppercase;">Loyalty &amp; Miles</label>
                        <p style="font-size:13.5px; font-weight:700; color:var(--primary); margin:0;">
                            {{ $user->prime_miles ?? 0 }} Prime Miles | {{ $user->rewards ? $user->rewards->points_balance : 0 }} Reward Pts
                        </p>
                    </div>
                </div>
            </div>

            @if($vendor360)
            {{-- Vendor 360 --}}
            <div class="data-table-card mb-3">
                <div class="data-table-card-header d-flex justify-content-between align-items-center">
                    <h6>Vendor Overview</h6>
                    <a href="{{ route('admin.payouts.index') }}" style="font-size:12px;">Payouts <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="row g-2" style="padding:16px;">
                    @foreach([
                        ['Hotels (live / total)', $vendor360['live'] . ' / ' . $vendor360['properties']],
                        ['Bookings', number_format($vendor360['bookings'])],
                        ['Gross sales', 'BDT ' . number_format($vendor360['gross'])],
                        ['Platform commission', 'BDT ' . number_format($vendor360['commission'])],
                        ['Vendor earned', 'BDT ' . number_format($vendor360['earned'])],
                        ['Paid out', 'BDT ' . number_format($vendor360['paid'])],
                        ['Payouts pending', 'BDT ' . number_format($vendor360['pending'])],
                        ['Balance owed', 'BDT ' . number_format($vendor360['balance'])],
                    ] as [$label, $value])
                        <div class="col-6 col-md-3">
                            <div style="border:1px solid #e2e8f0; border-radius:6px; padding:10px;">
                                <div style="font-size:11px; color:#64748b; font-weight:600; text-transform:uppercase;">{{ $label }}</div>
                                <div style="font-size:15px; font-weight:800; color:#1e293b;">{{ $value }}</div>
                            </div>
                        </div>
                    @endforeach
                    @if($vendor360['upcoming'])
                        <div class="col-12" style="font-size:12px; color:#b45309;"><i class="fa-solid fa-calendar-check me-1"></i> Has upcoming guest stays: demote and archive are blocked until they end.</div>
                    @endif
                </div>
                <div style="overflow-x:auto;">
                    <table class="table-stockifly" style="width:100%;">
                        <thead><tr><th>Hotel</th><th>City</th><th>Rooms</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @forelse($properties as $p)
                            <tr>
                                <td>{{ Str::limit($p->name, 30) }}</td>
                                <td>{{ $p->city ?? '—' }}</td>
                                <td>{{ $p->rooms_count }}</td>
                                <td><span class="badge-status {{ strtolower($p->status) }}">{{ ucfirst($p->status) }}</span></td>
                                <td><a href="{{ route('admin.properties.edit', $p->id) }}" style="color:var(--primary); font-weight:700;">Manage</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center; padding:18px; color:#8c8c8c;">No hotels yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="data-table-card-header"><h6>Recent bookings at this vendor's hotels</h6></div>
                <div style="overflow-x:auto;">
                    <table class="table-stockifly" style="width:100%;">
                        <thead><tr><th>Ref</th><th>Hotel</th><th>Dates</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse($vendor360['recentBookings'] as $b)
                            <tr>
                                <td><a href="{{ route('admin.bookings.show', $b->id) }}" style="color:var(--primary); font-weight:700;">{{ $b->booking_reference ?? 'PRM-'.$b->id }}</a></td>
                                <td>{{ Str::limit(optional($b->property)->name ?? '—', 25) }}</td>
                                <td style="font-size:12px;">{{ $b->check_in?->format('d M Y') ?? '—' }} → {{ $b->check_out?->format('d M Y') ?? '—' }}</td>
                                <td>BDT {{ number_format($b->total_price ?? 0) }}</td>
                                <td><span class="badge-status {{ strtolower($b->status ?? '') }}">{{ ucfirst($b->status ?? '—') }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center; padding:18px; color:#8c8c8c;">No bookings yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            {{-- Reward points and VIP tier --}}
            <div class="data-table-card mb-3" id="reward-points">
                <div class="data-table-card-header">
                    <h6>Reward points &amp; VIP tier</h6>
                </div>
                <div style="padding:14px 18px; display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:12px;">
                    @foreach([
                        ['Usable points', number_format($rewards['balance']) . ' (৳' . number_format($rewards['balance'] * $rewards['value'], 2) . ')'],
                        ['Pending (stay not over)', number_format($rewards['pending'])],
                        ['Earned so far', number_format($rewards['earned'])],
                        ['Spent so far', number_format($rewards['redeemed'])],
                        ['VIP tier', $vip['tier'] . ' · ' . rtrim(rtrim(number_format($vip['discount_percent'], 1), '0'), '.') . '% off'],
                        ['Completed stays (2 years)', number_format($vip['bookings_count'])],
                    ] as [$label, $value])
                        <div style="border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px;">
                            <div style="font-size:11.5px; color:#64748b;">{{ $label }}</div>
                            <div style="font-size:14px; font-weight:700; color:#0f172a;">{{ $value }}</div>
                        </div>
                    @endforeach
                </div>
                <div style="overflow-x:auto;">
                    <table class="table-stockifly" style="width:100%;">
                        <thead>
                            <tr><th>Date</th><th>Type</th><th>Points</th><th>Note</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse($rewards['history'] as $t)
                                <tr>
                                    <td>{{ $t->created_at?->timezone(site_tz())->format('d M Y, H:i') }}</td>
                                    <td>{{ ucfirst(str_replace('_', ' ', (string) $t->type)) }}</td>
                                    <td style="font-weight:700; color:{{ $t->points < 0 ? '#dc2626' : '#16a34a' }};">{{ $t->points > 0 ? '+' : '' }}{{ number_format($t->points) }}</td>
                                    <td>{{ $t->description ?: '—' }}</td>
                                    <td>{{ ucfirst((string) $t->status) ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" style="text-align:center; color:#94a3b8; padding:16px;">No point activity yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Booking History --}}
            <div class="data-table-card">
                <div class="data-table-card-header">
                    <h6>Booking History ({{ count($bookings) }} Recent)</h6>
                </div>
                <div style="overflow-x:auto;">
                    <table class="table-stockifly" style="width:100%;">
                        <thead>
                            <tr>
                                <th>Ref</th>
                                <th>Property</th>
                                <th>Dates</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($bookings as $b)
                            <tr>
                                <td><a href="{{ route('admin.bookings.show', $b->id) }}" style="color:var(--primary); font-weight:700;">{{ $b->booking_reference ?? 'PRM-'.$b->id }}</a></td>
                                <td>{{ Str::limit(optional($b->property)->name ?? 'Property', 25) }}</td>
                                <td style="font-size:12px;">{{ $b->check_in?->format('d M Y') ?? '—' }} → {{ $b->check_out?->format('d M Y') ?? '—' }}</td>
                                <td><strong style="color:var(--primary);">BDT {{ number_format($b->total_amount ?? $b->total_price ?? 0) }}</strong></td>
                                <td><span class="badge-status {{ strtolower($b->booking_status ?? $b->status ?? 'confirmed') }}">{{ ucfirst($b->booking_status ?? $b->status ?? 'Confirmed') }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center; padding:24px; color:#8c8c8c;">No booking history available for this user.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        {{-- Actions Column --}}
        <div class="col-lg-4">

            {{-- Role Change --}}
            <div class="data-table-card mb-3">
                <div class="data-table-card-header">
                    <h6>Role Permission Assignment</h6>
                </div>
                <div style="padding:16px;">
                    <form action="{{ route('admin.users.update-role', $user->id) }}" method="POST">
                        @csrf
                        <label class="form-label mb-1" style="font-size:11px; font-weight:600; color:#8c8c8c;">SELECT ROLE</label>
                        <select name="role" class="form-select mb-3" style="height:36px; font-size:13px;">
                            <option value="customer" {{ in_array($user->role, ['customer', 'user', null], true) ? 'selected' : '' }}>Guest / Customer</option>
                            <option value="vendor" {{ $user->role == 'vendor' ? 'selected' : '' }}>Hotel Partner (vendor)</option>
                            <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>System Admin (admin)</option>
                        </select>
                        <button type="submit" class="btn-add-primary w-100" style="justify-content:center; padding:8px;">
                            Update User Role <i class="fa-solid fa-shield ms-1"></i>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Admin panel section access (super admin sets it for an admin account) --}}
            @if($user->role === 'admin' && $user->staffMember)
                <div class="data-table-card mb-3">
                    <div class="data-table-card-header"><h6>Admin Panel Access</h6></div>
                    <div style="padding:16px; font-size:13px;">
                        Staff member with the role <strong>{{ $user->staffMember->role?->name ?? 'none' }}</strong>. Access is set on the staff record.
                        <a href="{{ route('admin.staff.show', $user->staffMember->id) }}" class="btn-add-primary w-100 mt-2" style="justify-content:center; padding:8px;">Open staff record</a>
                    </div>
                </div>
            @elseif($user->role === 'admin' && auth()->user()?->isSuperAdmin())
                @php
                    $pbSectionLimit = \App\Services\Auth\AdminAccess::limitOf($user);
                    $pbLimited      = $pbSectionLimit !== null;
                @endphp
                <div class="data-table-card mb-3">
                    <div class="data-table-card-header">
                        <h6>Admin Panel Access</h6>
                    </div>
                    <div style="padding:16px;">
                        <form action="{{ route('admin.users.sections', $user->id) }}" method="POST">
                            @csrf
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="radio" name="limit" value="0" id="pbAccessAll" {{ $pbLimited ? '' : 'checked' }}>
                                <label class="form-check-label" for="pbAccessAll" style="font-size:13px;">Whole admin panel</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="limit" value="1" id="pbAccessLimited" {{ $pbLimited ? 'checked' : '' }}>
                                <label class="form-check-label" for="pbAccessLimited" style="font-size:13px;">Only the sections ticked below</label>
                            </div>
                            <div id="pbSectionList" style="border-top:1px solid #f0f0f0; padding-top:10px;">
                                @foreach(\App\Services\Auth\AdminAccess::sections() as $pbKey => $pbSection)
                                    <div class="form-check mb-1">
                                        <input class="form-check-input" type="checkbox" name="sections[]" value="{{ $pbKey }}" id="pbSection_{{ $pbKey }}" {{ $pbLimited && in_array($pbKey, $pbSectionLimit, true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="pbSection_{{ $pbKey }}" style="font-size:12.5px;">
                                            <strong>{{ $pbSection['label'] }}</strong>
                                            <span class="d-block text-muted" style="font-size:11px;">{{ $pbSection['hint'] }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            <button type="submit" class="btn-add-primary w-100 mt-2" style="justify-content:center; padding:8px;">
                                Save Access <i class="fa-solid fa-key ms-1"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Ban / Unban --}}
            <div class="data-table-card mb-3">
                <div class="data-table-card-header">
                    <h6>Account Status Control</h6>
                </div>
                <div style="padding:16px;">
                    <p style="font-size:12px; color:#595959; margin-bottom:12px;">
                        Current Account Status: <strong style="color:{{ $user->status == 'banned' ? '#ff4d4f' : '#52c41a' }};">{{ ucfirst($user->status ?? 'Active') }}</strong>
                    </p>
                    <form action="{{ route('admin.users.toggle-status', $user->id) }}" method="POST">
                        @csrf
                        @if($user->status != 'banned')
                            <input type="text" name="reason" maxlength="500" class="form-control mb-2" style="font-size:12.5px;" placeholder="Reason (saved in the audit log)">
                        @endif
                        <button type="submit" class="btn-table-action {{ $user->status == 'banned' ? 'success' : 'danger' }} w-100" style="justify-content:center; padding:8px;">
                            {{ $user->status == 'banned' ? 'Re-activate User Account' : 'Ban / Suspend Account' }} <i class="fa-solid fa-ban ms-1"></i>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Time-boxed suspension --}}
            @unless($user->isAdmin())
            <div class="data-table-card mb-3">
                <div class="data-table-card-header"><h6>Temporary Suspension</h6></div>
                <div style="padding:16px;">
                    @if($user->isSuspended())
                        <form action="{{ route('admin.users.lift-suspension', $user->id) }}" method="POST">@csrf
                            <button type="submit" class="btn-table-action success w-100" style="justify-content:center; padding:8px;">Lift Suspension Now</button>
                        </form>
                    @else
                        <form action="{{ route('admin.users.suspend', $user->id) }}" method="POST">@csrf
                            <label class="form-label mb-1" style="font-size:11px; font-weight:600; color:#8c8c8c;">SUSPEND UNTIL</label>
                            <input type="datetime-local" name="until" required class="form-control mb-2" style="font-size:12.5px;" min="{{ now()->addHour()->format('Y-m-d\TH:i') }}">
                            <input type="text" name="reason" required minlength="5" maxlength="500" class="form-control mb-2" style="font-size:12.5px;" placeholder="Reason (required)">
                            <button type="submit" class="btn-table-action danger w-100" style="justify-content:center; padding:8px;">Suspend <i class="fa-solid fa-clock ms-1"></i></button>
                        </form>
                        <p style="font-size:11px; color:#8c8c8c; margin:8px 0 0;">Signs them out, blocks sign-in and hides their hotels until the date. Lifts itself automatically.</p>
                    @endif
                </div>
            </div>
            @endunless

            {{-- Sign in as user (Super Admin) --}}
            @if(auth()->user()->isSuperAdmin() && ! $user->isAdmin() && ! $user->trashed())
            <div class="data-table-card mb-3">
                <div class="data-table-card-header"><h6>Support Access</h6></div>
                <div style="padding:16px;">
                    <form action="{{ route('admin.users.impersonate', $user->id) }}" method="POST" onsubmit="return confirm({{ Js::from('Sign in as ' . $user->name . '? Every step is logged.') }})">@csrf
                        <button type="submit" class="btn-add-primary w-100" style="justify-content:center; padding:8px;">
                            Sign in as {{ $user->isVendor() ? 'this vendor' : 'this user' }} <i class="fa-solid fa-user-secret ms-1"></i>
                        </button>
                    </form>
                </div>
            </div>
            @endif

            {{-- Delete Account --}}
            <div class="data-table-card">
                <div class="data-table-card-header">
                    <h6>Danger Zone</h6>
                </div>
                <div style="padding:16px;">
                    <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Archive this account? They are signed out, their hotels go offline, and history is kept. It can be restored.')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-table-action danger w-100" style="justify-content:center; padding:8px;">
                            Archive Account <i class="fa-solid fa-box-archive ms-1"></i>
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection

