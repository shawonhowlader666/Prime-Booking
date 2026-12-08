@extends('layouts.main', ['activePage' => 'vip'])

@section('title', 'PrimeVIP - Exclusive Member Rewards & Deals | Prime Booking')
@section('meta_description', 'PrimeVIP: complete stays with Prime Booking and get a member discount on the room price of every hotel.')

@section('content')
@php
    $user = auth()->user();
    $currency = \App\Helpers\CurrencyHelper::current();
    
    // Injected from VIPLoyaltyService or dynamic fallback
    $stats = $userVipStats ?? app(\App\Services\VIPLoyaltyService::class)->getUserTier($user);
    $userBookings = $stats['bookings_count'] ?? 0;
    $userSpend    = $stats['total_spend'] ?? 0;
    $currentTier  = $stats['tier'] ?? 'Bronze';
    $tierNameFull = $stats['tier_name_full'] ?? 'PrimeVIP Bronze';
    $activeBadgeColor = $stats['badge_color'] ?? '#ba6d4a';
    $userDiscountPercent = $stats['discount_percent'] ?? 0;
    $bookingsNeeded = $stats['bookings_needed'] ?? 2;
    $spendNeeded = $stats['spend_needed'] ?? 0;
    // Tier rules set in Admin → VIP & Loyalty (stays, spend in BDT, discount %).
    $vipRules = app(\App\Services\VIPLoyaltyService::class)->rules();
    $vipStays = $vipRules['stays'];
    $vipSpend = $vipRules['spend'];
    $vipOff   = fn (string $t) => rtrim(rtrim(number_format($vipRules['discount'][$t], 1), '0'), '.');
    $vipReached = fn (string $t) => array_search($currentTier, \App\Services\VIPLoyaltyService::TIERS, true) >= array_search($t, \App\Services\VIPLoyaltyService::TIERS, true);
@endphp

<style>
/* Pb 1:1 VIP Exact Pixel-Perfect Styling */
.vip-page-wrapper {
    background-color: #f7f9fa;
    min-height: 90vh;
    padding: 36px 0 70px 0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
}
.vip-container {
    max-width: 940px;
    margin: 0 auto;
    padding: 0 16px;
}

/* 1. Main User Status Hero Card (Ultra-Modern High-Elevation 3D Shadow) */
.pb-vip-status-card {
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 20px 45px -15px rgba(15, 23, 42, 0.16), 0 0 0 1px rgba(15, 23, 42, 0.06), 0 2px 4px rgba(15, 23, 42, 0.03);
    border: none;
    padding: 34px 38px 30px 38px;
    margin-bottom: 24px;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.pb-vip-status-card:hover {
    box-shadow: 0 25px 55px -15px rgba(15, 23, 42, 0.22), 0 0 0 1px rgba(15, 23, 42, 0.08), 0 4px 8px rgba(15, 23, 42, 0.04);
}

.vip-avatar-circle {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background-color: #5c5cd6;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    font-weight: 700;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(92, 92, 214, 0.3);
}

.vip-badge-pill {
    display: inline-flex;
    align-items: center;
    border-radius: 3px;
    overflow: hidden;
    height: 19px;
    font-size: 11px;
    line-height: 1;
    box-shadow: 0 1px 2px rgba(0,0,0,0.12);
}
.vip-badge-pill .vip-tag {
    background-color: #1e2430;
    color: #ffffff;
    padding: 0 6px 0 5px;
    height: 100%;
    display: flex;
    align-items: center;
    gap: 3px;
    font-weight: 800;
    clip-path: polygon(0 0, 100% 0, 84% 100%, 0 100%);
    padding-right: 9px;
}
.vip-badge-pill .vip-tier-name {
    background-color: #ba6d4a;
    color: #ffffff;
    padding: 0 8px 0 4px;
    height: 100%;
    display: flex;
    align-items: center;
    font-weight: 700;
    font-size: 11px;
    margin-left: -3px;
    letter-spacing: 0.2px;
}

/* Stepper Track */
.vip-stepper-track-container {
    position: relative;
    padding: 22px 0 8px 0;
}
.vip-stepper-dashed-line {
    position: absolute;
    top: 37px;
    left: 45px;
    right: 45px;
    height: 2px;
    border-top: 2px dashed #cbd5e1;
    z-index: 1;
}
.vip-stepper-node {
    position: relative;
    z-index: 2;
    text-align: center;
    flex: 1;
}
.vip-step-circle {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #ffffff;
    border: 2px solid #cbd5e1;
    color: #94a3b8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    margin-bottom: 8px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    transition: all 0.2s ease;
}
.vip-step-circle.active-bronze {
    background: #ba6d4a;
    border-color: #ba6d4a;
    color: #ffffff;
}
.vip-step-circle.active-tier {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
}

/* 2. Notice Callout Pill */
.pb-vip-notice-banner {
    background: #f0f7ff;
    border-radius: 12px;
    padding: 14px 20px;
    margin-bottom: 24px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    font-size: 13.5px;
    color: #1e3a8a;
    border: 1px solid #dbeafe;
    box-shadow: 0 1px 3px rgba(0,0,0,0.02);
}
.pb-vip-notice-badge {
    background: #e11d48;
    color: #ffffff;
    font-size: 10.5px;
    font-weight: 800;
    padding: 2px 7px;
    border-radius: 4px;
    line-height: 1.2;
    margin-top: 1px;
}

/* 3. Illustration & Explain Box */
.pb-vip-explain-box {
    background: #283344;
    border-radius: 16px;
    color: #ffffff;
    padding: 44px 40px 36px 40px;
    margin-bottom: 32px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(40, 51, 68, 0.15);
}
.pb-vip-explain-box::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    background-image: radial-gradient(circle, rgba(255,255,255,0.12) 1px, transparent 1px);
    background-size: 24px 24px;
    opacity: 0.4;
    pointer-events: none;
}

/* 4. Comparison Table */
.vip-comparison-card {
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 20px 45px -15px rgba(15, 23, 42, 0.14), 0 0 0 1px rgba(15, 23, 42, 0.05), 0 2px 4px rgba(15, 23, 42, 0.02);
    border: none;
    padding: 40px 36px;
    margin-bottom: 32px;
}
.vip-table {
    width: 100%;
    border-collapse: collapse;
}
.vip-table th, .vip-table td {
    padding: 15px 14px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13.5px;
}
.vip-table tr:hover td {
    background-color: #fafbfc;
}
.vip-table th {
    text-align: center;
    font-weight: 700;
    color: #334155;
    background: #ffffff;
    border-bottom: 2px solid #e2e8f0;
}
.vip-table td {
    color: #475569;
}
.vip-table td:first-child {
    font-weight: 500;
    color: #1e293b;
    width: 35%;
}
.vip-table td:not(:first-child) {
    text-align: center;
    width: 13%;
}

/* 5. Booking Promo Showcase */
.vip-promo-showcase-box {
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 20px 45px -15px rgba(15, 23, 42, 0.14), 0 0 0 1px rgba(15, 23, 42, 0.05), 0 2px 4px rgba(15, 23, 42, 0.02);
    border: none;
    padding: 40px 36px;
    margin-bottom: 24px;
    text-align: center;
}

/* 6. Disclaimer Accordion */
.vip-disclaimer-box {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    padding: 18px 24px;
    margin-bottom: 36px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.02);
}
.vip-btn-search {
    background-color: #1877f2;
    color: #ffffff;
    font-weight: 700;
    font-size: 15.5px;
    border-radius: 999px;
    padding: 13px 44px;
    border: none;
    transition: background 0.15s ease, transform 0.1s ease, box-shadow 0.15s ease;
    text-decoration: none;
    display: inline-block;
    box-shadow: 0 4px 14px rgba(24, 119, 242, 0.35);
}
.vip-btn-search:hover {
    background-color: #166fe5;
    color: #ffffff;
    transform: translateY(-1px);
    box-shadow: 0 6px 18px rgba(24, 119, 242, 0.45);
}
</style>

<div class="py-4" style="background-color: #f4f6fa; min-height: 90vh;">
    <div style="max-width: 1280px; margin: 0 auto; padding: 0 24px 0 36px;">
        <div class="row g-4 justify-content-start">
            
            <!-- Left White Sidebar Navigation (1:1 Exact Match of Pb Live) -->
            <div class="col-lg-3 col-md-4" style="max-width: 270px; padding-right: 12px;">
                <x-user-sidebar activePage="vip" />
            </div>

            <!-- Right Column: PbVIP Loyalty Dashboard & Benefits Track -->
            <div class="col-lg-9 col-md-8" style="padding-left: 16px;">

                {{-- ── 1. MAIN USER STATUS HERO CARD (1:1 Pb Exact) ── --}}
                <div class="pb-vip-status-card">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="vip-avatar-circle">
                            {{ strtoupper(substr($user->name ?? 'S', 0, 1)) }}
                        </div>
                        <div>
                    <h3 class="fw-bold mb-1" style="font-size: 21px; color: #1e293b;">Hi {{ auth()->user()?->name ?? 'there' }}</h3>
                    <div class="vip-badge-pill">
                        <div class="vip-tag"><span style="font-size: 7.5px;">★</span>VIP</div>
                        <div class="vip-tier-name" style="background-color: {{ $activeBadgeColor }};">{{ $currentTier }}</div>
                    </div>
                </div>
            </div>

            {{-- 3 Key Metric Columns (Status / Expires On / Eligible Spend) --}}
            <div class="row g-0 py-3 border-top border-bottom text-center mb-4">
                <div class="col-4 border-end">
                    <div style="font-size: 13px; color: #64748b; margin-bottom: 4px;">Your status</div>
                    <div class="fw-bold text-dark" style="font-size: 21px; letter-spacing: -0.2px;">{{ $tierNameFull }}</div>
                </div>
                <div class="col-4 border-end">
                    <div style="font-size: 13px; color: #64748b; margin-bottom: 4px;">Status expires on</div>
                    <div class="fw-bold text-dark" style="font-size: 18px;">—</div>
                </div>
                <div class="col-4">
                    <div style="font-size: 13px; color: #64748b; margin-bottom: 4px;">Eligible spend in last 2 years</div>
                    <div class="fw-bold text-dark" style="font-size: 21px;">৳{{ number_format($userSpend) }}</div>
                </div>
            </div>

            {{-- Progress Title & Booking Count --}}
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="fw-semibold" style="font-size: 13.5px; color: #475569;">Progress to PrimeVIP Status</div>
                <div style="font-size: 13px; color: #1e293b; font-weight: 700;">
                    {{ $userBookings }}/{{ $vipStays['Diamond'] }} stays completed in last 2 years 
                    <i class="fa-solid fa-circle-info text-secondary ms-1" style="font-size: 12px; cursor: pointer;" title="A stay counts after check-out, when it was paid or you checked in. Cancelled, refunded and no-show bookings do not count."></i>
                </div>
            </div>

            {{-- Stepper Progress Track (Dashed Line & 5 Nodes) --}}
            <div class="vip-stepper-track-container">
                <div class="vip-stepper-dashed-line"></div>
                <div class="d-flex justify-content-between align-items-start">
                    
                    {{-- Bronze Node --}}
                    <div class="vip-stepper-node">
                        <div class="vip-step-circle active-bronze">
                            <i class="fa-solid fa-star" style="font-size: 10px;"></i>
                        </div>
                        <div class="fw-bold text-dark" style="font-size: 13px;">Bronze</div>
                        <div class="fw-bold" style="font-size: 12px; color: #16a34a;">Member</div>
                    </div>

                    {{-- Silver Node --}}
                    <div class="vip-stepper-node">
                        <div class="vip-step-circle {{ $vipReached('Silver') ? 'active-tier' : '' }}">
                            <i class="fa-solid fa-star" style="font-size: 10px;"></i>
                        </div>
                        <div class="fw-bold text-dark" style="font-size: 13px;">VIP Silver</div>
                        <div style="font-size: 12px; color: #64748b;">{{ $vipStays['Silver'] }} stays</div>
                    </div>

                    {{-- Gold Node --}}
                    <div class="vip-stepper-node">
                        <div class="vip-step-circle {{ $vipReached('Gold') ? 'active-tier' : '' }}">
                            <i class="fa-solid fa-star" style="font-size: 10px;"></i>
                        </div>
                        <div class="fw-bold text-dark" style="font-size: 13px;">VIP Gold</div>
                        <div style="font-size: 12px; color: #64748b;">{{ $vipStays['Gold'] }} stays</div>
                        <div style="font-size: 11px; color: #94a3b8;{{ $vipSpend['Gold'] > 0 ? '' : ' visibility: hidden;' }}">or</div>
                        <div style="font-size: 12px; color: #64748b;{{ $vipSpend['Gold'] > 0 ? '' : ' visibility: hidden;' }}">৳{{ number_format($vipSpend['Gold']) }} spent</div>
                    </div>

                    {{-- Platinum Node --}}
                    <div class="vip-stepper-node">
                        <div class="vip-step-circle {{ $vipReached('Platinum') ? 'active-tier' : '' }}">
                            <i class="fa-solid fa-star" style="font-size: 10px;"></i>
                        </div>
                        <div class="fw-bold text-dark" style="font-size: 13px;">VIP Platinum</div>
                        <div style="font-size: 12px; color: #64748b;">{{ $vipStays['Platinum'] }} stays</div>
                        <div style="font-size: 11px; color: #94a3b8;{{ $vipSpend['Platinum'] > 0 ? '' : ' visibility: hidden;' }}">or</div>
                        <div style="font-size: 12px; color: #64748b;{{ $vipSpend['Platinum'] > 0 ? '' : ' visibility: hidden;' }}">৳{{ number_format($vipSpend['Platinum']) }} spent</div>
                    </div>

                    {{-- Diamond Node --}}
                    <div class="vip-stepper-node">
                        <div class="vip-step-circle {{ $vipReached('Diamond') ? 'active-tier' : '' }}">
                            <i class="fa-solid fa-star" style="font-size: 10px;"></i>
                        </div>
                        <div class="fw-bold text-dark" style="font-size: 13px;">VIP Diamond</div>
                        <div style="font-size: 12px; color: #64748b;">{{ $vipStays['Diamond'] }} stays</div>
                        <div style="font-size: 11px; color: #94a3b8;{{ $vipSpend['Diamond'] > 0 ? '' : ' visibility: hidden;' }}">and</div>
                        <div style="font-size: 12px; color: #64748b;{{ $vipSpend['Diamond'] > 0 ? '' : ' visibility: hidden;' }}">৳{{ number_format($vipSpend['Diamond']) }} spent</div>
                    </div>

                </div>
            </div>
        </div>

        {{-- ── 2. NEW PROMO NOTICE BANNER ── --}}
        <div class="pb-vip-notice-banner">
            <span class="pb-vip-notice-badge">New</span>
            <div style="line-height: 1.45;">
                <strong style="color: #1d4ed8; font-size: 13.5px;">Complete more stays to upgrade your VIP level faster <i class="fa-solid fa-square-arrow-up-right ms-0.5"></i></strong><br>
                <span style="color: #4b5563; font-size: 13px;">Every hotel stay you complete in the last 2 years counts towards your VIP progress 🎉</span>
            </div>
        </div>

        {{-- ── 3. WHAT IS PBVIP? HERO BANNER (100% Exact 1:1 Parity) ── --}}
        <div class="pb-vip-explain-box position-relative overflow-hidden mb-4" style="background: #2b394e; border-radius: 20px; box-shadow: 0 20px 45px -15px rgba(15, 23, 42, 0.16); min-height: 270px; border: none; display: flex; flex-direction: column; justify-content: space-between;">
            
            {{-- Twinkling Cross Stars on Top Night Sky (1:1 Exact Positions) --}}
            <svg class="position-absolute top-0 start-0 w-100 h-100" style="pointer-events: none; z-index: 1;" viewBox="0 0 800 280" preserveAspectRatio="none">
                <g fill="#94a3b8" opacity="0.6">
                    {{-- Diamonds & Crosses --}}
                    <path d="M 45 42 L 48 37 L 51 42 L 56 45 L 51 48 L 48 53 L 45 48 L 40 45 Z" />
                    <path d="M 115 32 L 117 29 L 119 32 L 122 33.5 L 119 35 L 117 38 L 115 35 L 112 33.5 Z" />
                    <path d="M 155 58 L 157 55 L 159 58 L 162 59.5 L 159 61 L 157 64 L 155 61 L 152 59.5 Z" />
                    <path d="M 215 36 L 217 33 L 219 36 L 222 37.5 L 219 39 L 217 42 L 215 39 L 212 37.5 Z" />
                    <path d="M 265 65 L 267 62 L 269 65 L 272 66.5 L 269 68 L 267 71 L 265 68 L 262 66.5 Z" />
                    <path d="M 315 35 L 317 32 L 319 35 L 322 36.5 L 319 38 L 317 41 L 315 38 L 312 36.5 Z" />
                    <path d="M 385 58 L 387 55 L 389 58 L 392 59.5 L 389 61 L 387 64 L 385 61 L 382 59.5 Z" />
                    <path d="M 440 32 L 442 29 L 444 32 L 447 33.5 L 444 35 L 442 38 L 440 35 L 437 33.5 Z" />
                    <path d="M 505 58 L 507 55 L 509 58 L 512 59.5 L 509 61 L 507 64 L 505 61 L 502 59.5 Z" />
                    <path d="M 565 32 L 567 29 L 569 32 L 572 33.5 L 569 35 L 567 38 L 565 35 L 562 33.5 Z" />
                    <path d="M 625 58 L 627 55 L 629 58 L 632 59.5 L 629 61 L 627 64 L 625 61 L 622 59.5 Z" />
                    <path d="M 685 32 L 687 29 L 689 32 L 692 33.5 L 689 35 L 687 38 L 685 35 L 682 33.5 Z" />
                    <path d="M 745 58 L 747 55 L 749 58 L 752 59.5 L 749 61 L 747 64 L 745 61 L 742 59.5 Z" />
                </g>
            </svg>

            {{-- Top Content Row --}}
            <div class="row align-items-center p-4 pb-0" style="position: relative; z-index: 2;">
                <div class="col-md-6 pt-3 ps-4">
                    <h2 class="fw-bold mb-3" style="font-size: 28px; color: #ffffff !important; letter-spacing: -0.3px; text-shadow: 0 1px 2px rgba(0,0,0,0.2);">What is PrimeVIP?</h2>
                    <p style="font-size: 15px; line-height: 1.6; color: #ffffff !important; margin-bottom: 0; max-width: 420px; font-weight: 400; opacity: 0.95;">
                        PrimeVIP is our loyalty program for rewarding our most loyal customers with amazing deals. Once you qualify, you'll join automatically.
                    </p>
                </div>
                
                {{-- Podium & Mascots Vector (1:1 Exact Match) --}}
                <div class="col-md-6 text-end pe-4 d-flex justify-content-end align-items-end" style="height: 190px;">
                    <svg viewBox="0 0 320 190" style="width: 310px; height: 190px; overflow: visible;">
                        {{-- 1st Place Gold Podium (Orange-Yellow block) --}}
                        <rect x="70" y="88" width="82" height="102" fill="#f59e0b" />
                        <rect x="70" y="88" width="82" height="4" fill="#fbbf24" />
                        
                        {{-- 2nd Place Silver Podium (Light Silver Gray block) --}}
                        <rect x="160" y="112" width="76" height="78" fill="#d1d5db" />
                        <rect x="160" y="112" width="76" height="3" fill="#e5e7eb" />

                        {{-- 1st Place Purple Mascot (Gold Medal Winner) --}}
                        <g transform="translate(80, 15)">
                            {{-- Purple Round Body --}}
                            <circle cx="31" cy="35" r="26" fill="#8b5cf6" />
                            {{-- Eyes & Smile --}}
                            <ellipse cx="23" cy="33" rx="1.8" ry="2.2" fill="#1e1b4b" />
                            <ellipse cx="39" cy="33" rx="1.8" ry="2.2" fill="#1e1b4b" />
                            <path d="M 26 40 Q 31 44 36 40" stroke="#1e1b4b" stroke-width="1.8" fill="none" stroke-linecap="round" />
                            {{-- Red Ribbon with Gold Medal held on left --}}
                            <path d="M 12 36 L -2 52 L 4 55 Z" fill="#ef4444" />
                            <circle cx="-1" cy="54" r="8" fill="#f59e0b" stroke="#d97706" stroke-width="1.5" />
                            <circle cx="-1" cy="54" r="4" fill="#fbbf24" />
                            <text x="-1" y="56.5" fill="#78350f" font-size="6.5" font-weight="900" text-anchor="middle">★</text>
                            {{-- Arm holding medal --}}
                            <path d="M 15 36 Q 4 44 4 50" stroke="#6d28d9" stroke-width="3" fill="none" stroke-linecap="round" />
                            {{-- Legs sitting on podium --}}
                            <path d="M 23 60 L 23 72" stroke="#6d28d9" stroke-width="3.5" stroke-linecap="round" />
                            <path d="M 39 60 L 39 72" stroke="#6d28d9" stroke-width="3.5" stroke-linecap="round" />
                        </g>

                        {{-- 2nd Place Cyan Mascot (Silver Medal Winner on podium 2) --}}
                        <g transform="translate(170, 48)">
                            {{-- Cyan Body --}}
                            <circle cx="26" cy="28" r="22" fill="#06b6d4" />
                            {{-- Cheerful Eyes & Smile --}}
                            <ellipse cx="20" cy="26" rx="1.6" ry="2" fill="#083344" />
                            <ellipse cx="32" cy="26" rx="1.6" ry="2" fill="#083344" />
                            <path d="M 22 32 Q 26 36 30 32" stroke="#083344" stroke-width="1.6" fill="none" stroke-linecap="round" />
                            {{-- Red Ribbon with Silver Medal on neck --}}
                            <path d="M 14 34 L 7 48 L 12 50 Z" fill="#ef4444" />
                            <circle cx="9" cy="49" r="6.5" fill="#e2e8f0" stroke="#94a3b8" stroke-width="1.2" />
                            <text x="9" y="51.5" fill="#475569" font-size="5.5" font-weight="900" text-anchor="middle">★</text>
                            {{-- Legs --}}
                            <path d="M 18 50 L 18 64" stroke="#0891b2" stroke-width="3" stroke-linecap="round" />
                            <path d="M 34 50 L 34 64" stroke="#0891b2" stroke-width="3" stroke-linecap="round" />
                        </g>

                        {{-- 3rd Place Green Mascot (Standing on Grass/Ground with Grumpy / Sulking look) --}}
                        <g transform="translate(245, 80)">
                            {{-- Green Body --}}
                            <circle cx="24" cy="24" r="20" fill="#10b981" />
                            {{-- Slanted Angled Eyebrows & Eyes --}}
                            <path d="M 16 19 L 22 22" stroke="#064e3b" stroke-width="1.5" stroke-linecap="round" />
                            <circle cx="19" cy="23" r="1.6" fill="#064e3b" />
                            <path d="M 32 19 L 26 22" stroke="#064e3b" stroke-width="1.5" stroke-linecap="round" />
                            <circle cx="29" cy="23" r="1.6" fill="#064e3b" />
                            {{-- Frown --}}
                            <path d="M 20 31 Q 24 28 28 31" stroke="#064e3b" stroke-width="1.5" fill="none" stroke-linecap="round" />
                            {{-- Legs standing straight down to ground --}}
                            <path d="M 16 44 L 16 66" stroke="#047857" stroke-width="3" stroke-linecap="round" />
                            <path d="M 32 44 L 32 66" stroke="#047857" stroke-width="3" stroke-linecap="round" />
                        </g>
                    </svg>
                </div>
            </div>

            {{-- Bottom Ground Strip (Sage Green Horizon Line) --}}
            <div style="background: #a9bdb4; height: 28px; width: 100%; position: relative; z-index: 2;"></div>
        </div>

        {{-- ── 4. BENEFITS COMPARISON TABLE ── --}}
        <div class="vip-comparison-card">
            <div class="text-center mb-4">
                <h3 class="fw-bold text-dark mb-2" style="font-size: 22px;">What are the benefits of PrimeVIP?</h3>
                <p class="text-secondary mx-auto mb-0" style="max-width: 700px; font-size: 14.5px; line-height: 1.6;">
                    You get access to exclusive deals, which are highlighted by the 
                    <span class="vip-badge-pill" style="vertical-align: middle; margin: 0 4px;">
                        <span class="vip-tag">★ VIP</span>
                        <span class="vip-tier-name" style="background-color: #ba6d4a;">Deals</span>
                    </span> 
                    badge. Every time you book one of these, you're getting a special low price that others don't. And we're adding VIP deals on flights soon too!
                </p>
            </div>

            <div class="table-responsive">
                <table class="vip-table">
                    <thead>
                        <tr>
                            <th style="vertical-align: middle;"></th>
                            <th style="vertical-align: middle; min-width: 90px;">
                                <div class="d-flex flex-column align-items-center justify-content-center gap-1.5" style="height: 60px;">
                                    <span class="fw-bold text-dark" style="font-size: 13.5px; white-space: nowrap;">VIP Bronze</span>
                                    <span style="width: 26px; height: 26px; border-radius: 50%; background: #ba6d4a; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0;">★</span>
                                </div>
                            </th>
                            <th style="vertical-align: middle; min-width: 90px;">
                                <div class="d-flex flex-column align-items-center justify-content-center gap-1.5" style="height: 60px;">
                                    <span class="text-muted" style="font-size: 13px; white-space: nowrap;">VIP Silver <i class="fa-solid fa-lock" style="font-size: 10px;"></i></span>
                                    <span style="width: 26px; height: 26px; border-radius: 50%; background: #cbd5e1; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0;">★</span>
                                </div>
                            </th>
                            <th style="vertical-align: middle; min-width: 90px;">
                                <div class="d-flex flex-column align-items-center justify-content-center gap-1.5" style="height: 60px;">
                                    <span class="text-muted" style="font-size: 13px; white-space: nowrap;">VIP Gold <i class="fa-solid fa-lock" style="font-size: 10px;"></i></span>
                                    <span style="width: 26px; height: 26px; border-radius: 50%; background: #fef08a; color: #d97706; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0;">★</span>
                                </div>
                            </th>
                            <th style="vertical-align: middle; min-width: 90px;">
                                <div class="d-flex flex-column align-items-center justify-content-center gap-1.5" style="height: 60px;">
                                    <span class="text-muted" style="font-size: 13px; white-space: nowrap;">VIP Platinum <i class="fa-solid fa-lock" style="font-size: 10px;"></i></span>
                                    <span style="width: 26px; height: 26px; border-radius: 50%; background: #cbd5e1; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0;">★</span>
                                </div>
                            </th>
                            <th style="vertical-align: middle; min-width: 90px;">
                                <div class="d-flex flex-column align-items-center justify-content-center gap-1.5" style="height: 60px;">
                                    <span class="text-muted" style="font-size: 13px; white-space: nowrap;">VIP Diamond <i class="fa-solid fa-lock" style="font-size: 10px;"></i></span>
                                    <span style="width: 26px; height: 26px; border-radius: 50%; background: #f3e8ff; color: #9333ea; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0;">★</span>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{ price_guarantee() ? 'Best price guarantee' : 'All taxes shown upfront' }}</td>
                            <td><i class="fa-solid fa-check text-dark fw-bold" style="font-size: 15px;"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                        </tr>
                        <tr>
                            <td>Insider deals</td>
                            <td><i class="fa-solid fa-check text-dark fw-bold" style="font-size: 15px;"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                        </tr>
                        <tr>
                            <td>At least {{ $vipOff('Silver') }}% off the room price</td>
                            <td><i class="fa-solid fa-xmark text-secondary" style="font-size: 14px;"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                        </tr>
                        <tr>
                            <td>At least {{ $vipOff('Gold') }}% off the room price</td>
                            <td><i class="fa-solid fa-xmark text-secondary" style="font-size: 14px;"></i></td>
                            <td><i class="fa-solid fa-xmark text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                        </tr>
                        <tr>
                            <td>At least {{ $vipOff('Platinum') }}% off the room price</td>
                            <td><i class="fa-solid fa-xmark text-secondary" style="font-size: 14px;"></i></td>
                            <td><i class="fa-solid fa-xmark text-muted"></i></td>
                            <td><i class="fa-solid fa-xmark text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                        </tr>
                        <tr>
                            <td>{{ $vipOff('Diamond') }}% off the room price</td>
                            <td><i class="fa-solid fa-xmark text-secondary" style="font-size: 14px;"></i></td>
                            <td><i class="fa-solid fa-xmark text-muted"></i></td>
                            <td><i class="fa-solid fa-xmark text-muted"></i></td>
                            <td><i class="fa-solid fa-xmark text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                        </tr>
                        <tr>
                            <td>Reward points on every completed stay</td>
                            <td><i class="fa-solid fa-check text-dark fw-bold" style="font-size: 15px;"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                        </tr>
                        <tr>
                            <td>Pay part of a stay with your points</td>
                            <td><i class="fa-solid fa-check text-dark fw-bold" style="font-size: 15px;"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                            <td><i class="fa-solid fa-check text-muted"></i></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="text-center text-muted mt-3" style="font-size: 12.5px;">
                Sign in and book to achieve VIP status! Your status follows the stays you completed in the last 2 years and is updated after every check-out, with nothing to renew.
            </div>
        </div>

        {{-- ── 5. READY TO BOOK A VIP DEAL? WITH TELESCOPE MASCOT ── --}}
        <div class="vip-promo-showcase-box">
            <h3 class="fw-bold text-dark mb-2" style="font-size: 21px;">Ready to book a VIP deal?</h3>
            <p class="text-secondary mb-4" style="font-size: 14.5px;">
                Just look for the 
                <span class="vip-badge-pill" style="vertical-align: middle; margin: 0 2px;">
                    <span class="vip-tag">★ VIP</span>
                    <span class="vip-tier-name" style="background-color: #ba6d4a;">Deals</span>
                </span> 
                badge and save!
            </p>

            {{-- Exact Pb Mascot with Telescope & Hotel Search Preview --}}
            <div class="d-inline-flex align-items-center justify-content-center position-relative p-4 border rounded-3 bg-white mb-4 shadow-xs" style="max-width: 540px; width: 100%; min-height: 160px; background: #fafafa;">
                
                {{-- Yellow Mascot with Telescope --}}
                <svg viewBox="0 0 100 90" style="width: 90px; height: 80px; flex-shrink: 0; margin-right: 15px;">
                    {{-- Body --}}
                    <circle cx="45" cy="45" r="30" fill="#f59e0b" />
                    {{-- Eyes & Smile --}}
                    <circle cx="36" cy="40" r="3" fill="#451a03" />
                    <circle cx="50" cy="40" r="3" fill="#451a03" />
                    <path d="M 38 48 Q 44 54 50 48" stroke="#451a03" stroke-width="2" fill="none" stroke-linecap="round" />
                    {{-- Cheeks --}}
                    <circle cx="30" cy="46" r="3" fill="#f97316" opacity="0.6" />
                    <circle cx="56" cy="46" r="3" fill="#f97316" opacity="0.6" />
                    {{-- Telescope Tripod & Lens --}}
                    <path d="M 70 42 L 88 28 L 92 34 L 72 48 Z" fill="#475569" />
                    <circle cx="90" cy="31" r="5" fill="#38bdf8" opacity="0.8" />
                    {{-- Tripod Legs --}}
                    <line x1="72" y1="48" x2="65" y2="78" stroke="#64748b" stroke-width="2" />
                    <line x1="72" y1="48" x2="80" y2="78" stroke="#64748b" stroke-width="2" />
                    {{-- Mascot Hands holding tripod --}}
                    <circle cx="68" cy="46" r="4" fill="#d97706" />
                    {{-- Mascot Legs --}}
                    <line x1="38" y1="75" x2="38" y2="84" stroke="#b45309" stroke-width="3" stroke-linecap="round" />
                    <line x1="52" y1="75" x2="52" y2="84" stroke="#b45309" stroke-width="3" stroke-linecap="round" />
                </svg>

                {{-- Magnified Deal Card --}}
                <div class="border rounded-3 p-3 bg-white text-start shadow-sm" style="flex: 1; border-color: #e2e8f0 !important;">
                    <div class="d-flex align-items-center justify-content-between mb-1.5">
                        <strong style="font-size: 13.5px; color: #1e293b;">Prime Partner Hotel</strong>
                        <div>
                            <span style="text-decoration: line-through; color: #94a3b8; font-size: 11px;">100</span>
                            <strong style="color: #dc2626; font-size: 16px; margin-left: 4px;">{{ $vipOff('Silver') > 0 ? rtrim(rtrim(number_format(100 - (float) $vipOff('Silver'), 1), '0'), '.') : 100 }}</strong>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="vip-badge-pill" style="height: 16px; font-size: 9.5px;">
                            <div class="vip-tag" style="padding: 0 4px;">PrimeVIP★</div>
                        </div>
                        <span class="badge" style="background: #fef2f2; color: #dc2626; border: 1px solid #fee2e2; font-size: 10px; font-weight: 700;">{{ $vipOff('Silver') }}% OFF</span>
                    </div>
                </div>

            </div>

        </div>

        {{-- ── 6. VIP PROGRAM DISCLAIMER ACCORDION (1:1 Closed by Default) ── --}}
        <div class="vip-disclaimer-box" style="padding: 14px 20px; border-radius: 8px; background: #ffffff; border: 1px solid #e2e8f0; margin-bottom: 28px;">
            <details class="vip-disclaimer-details">
                <summary class="d-flex align-items-center justify-content-between fw-bold text-dark" style="cursor: pointer; font-size: 13.5px; outline: none; list-style: none;">
                    <span style="color: #334155; font-weight: 600;">VIP Program Disclaimer</span>
                    <i class="fa-solid fa-chevron-down text-secondary disclaimer-chevron" style="font-size: 11px; transition: transform 0.2s ease;"></i>
                </summary>
                <div class="mt-2.5 pt-2.5 border-top text-secondary" style="font-size: 12.5px; line-height: 1.6; color: #64748b;">
                    <p class="mb-1.5">The discount shown for your tier is taken off the room price at checkout, before taxes and fees. It applies to every hotel on Prime Booking.</p>
                    <p class="mb-1.5">A VIP discount is not combined with a promo code. When you use a code, the code's discount applies instead of the VIP discount. Reward points can be used together with either.</p>
                    <p class="mb-1.5">A stay counts towards your tier after check-out, when it was paid or the hotel checked you in. Cancelled, refunded and no-show bookings do not count. Only stays in the last 2 years count.</p>
                    <p class="mb-0">Prime Booking may change the number of stays and the discount of each tier. The values on this page are the ones in force today.</p>
                </div>
            </details>
        </div>

        {{-- ── 7. START A NEW SEARCH BUTTON ── --}}
        <div class="text-center mb-2">
            <a href="{{ route('search.index') }}" class="vip-btn-search">
                Start a new search
            </a>
        </div>

            </div>
        </div>
    </div>
</div>
@endsection
