<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'PRIME BOOKING Admin Panel')</title>
    @include('partials.panel-i18n-head')
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- DataTables + Buttons (Bootstrap 5 theme) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/select/1.7.0/css/select.bootstrap5.min.css">

    <style>
        /* ============================================================
         * CSS Variables — PRIME BOOKING Enterprise Design System
         * ============================================================ */
        :root {
            --primary: #1890ff;
            --primary-hover: #40a9ff;
            --primary-active: #096dd9;
            --primary-bg: #e6f7ff;
            --primary-bg-hover: #bae7ff;
            --primary-shadow: rgba(24, 144, 255, 0.20);
            --primary-transparent-10: rgba(24, 144, 255, 0.10);
            --primary-transparent-20: rgba(24, 144, 255, 0.20);

            /* Prime Booking layout vars */
            --sidebar-width: 250px;
            --sidebar-collapsed-width: 64px;
            --admin-body-bg: #f0f2f5;
            --admin-card-border: #e8e8e8;

            /* Font scale */
            --font-main: 'Barlow', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-heading: 'Barlow', -apple-system, BlinkMacSystemFont, sans-serif;
            --font-size-base: 13px;
            --font-size-btn: 13px;
            --font-size-input: 13px;
            --font-size-sidebar: 13px;
            --font-size-card-title: 14px;
            --font-size-card-body: 13px;
            --font-size-table-header: 11.5px;
            --font-size-table-body: 13px;
            --font-size-page-header: 18px;
        }

        /* ============================================================
         * Ultra-Smooth 60/120 FPS Scrolling & Hardware Acceleration
         * ============================================================ */
        html {
            scroll-behavior: smooth;
            -webkit-text-size-adjust: 100%;
        }
        body {
            -webkit-overflow-scrolling: touch;
            overscroll-behavior-y: none;
            text-rendering: optimizeLegibility;
        }
        /* Not applied to .card / .table-responsive / .dataTables_wrapper: content-visibility
           (paint containment) and transform clip dropdown menus and turn the element into
           the containing block for position:fixed, which breaks Popper's fixed strategy. */
        .stat-card {
            content-visibility: auto;
            contain-intrinsic-size: auto 300px;
            transform: translateZ(0);
            backface-visibility: hidden;
        }
        img {
            image-rendering: -webkit-optimize-contrast;
        }
        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: #f0f2f5;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* ============================================================
         * Medium & Fine Typography Rule (Crisp Medium Weight 500)
         * ============================================================ */
        body, button, input, select, textarea, th, td, h1, h2, h3, h4, h5, h6, label, span, p, a, div {
            font-weight: 500 !important;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        .fw-bold, .fw-bolder, strong, b, .page-title, .kpi-value, .topbar-user-name, .engine-badge {
            font-weight: 600 !important;
        }

        /* ============================================================
         * STRICT RULE: Admin & Vendor Panel — Maximum 4px Border-Radius
         * ============================================================ */
        .btn,
        .btn-primary,
        .btn-secondary,
        .btn-success,
        .btn-danger,
        .btn-warning,
        .btn-info,
        .btn-light,
        .btn-dark,
        .btn-outline-primary,
        .btn-outline-secondary,
        .btn-export-csv,
        .btn-export-pdf,
        .btn-add-primary,
        .btn-signout,
        .btn-table-action,
        .card,
        .form-card,
        .page-header-card,
        .modal-content,
        .form-control,
        .form-select,
        .input-group-text,
        .badge,
        .alert,
        .admin-alert,
        .nav-tabs .nav-link,
        .nav-pills .nav-link,
        .dropdown-menu,
        .table-responsive,
        .active-import-tab,
        .table,
        .modal-dialog,
        .modal-header,
        .modal-footer {
            border-radius: 4px !important;
        }

        /* ============================================================
         * Action 3-Dot & Gear Dropdown Styles for Admin & Vendor Tables
         * ============================================================ */
        .action-gear-dropdown, .action-3dot-dropdown {
            position: relative;
        }

        .action-gear-btn, .action-3dot-btn {
            transition: all 0.15s ease;
        }

        .action-gear-btn:hover, .action-3dot-btn:hover {
            background: #e2e8f0 !important;
            color: #0f172a !important;
        }

        .dropdown-item {
            font-size: 12.5px;
            font-weight: 500;
            color: #334155;
            transition: background 0.12s ease;
        }

        .dropdown-item:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        /* ============================================================
         * Base — exact body style from Stockifly
         * ============================================================ */
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-main);
            background-color: var(--admin-body-bg);
            color: #333333;
            font-size: var(--font-size-base);
            margin: 0;
        }

        /* ============================================================
         * Sidebar — Stockifly dark sidebar #001529
         * ============================================================ */
        #stockiflySidebar {
            width: var(--sidebar-width);
            height: 100vh;
            max-height: 100vh;
            background-color: #001529;
            color: rgba(255, 255, 255, 0.85);
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1040;
            overflow-y: auto;
            overflow-x: hidden;
            transition: width 0.22s cubic-bezier(.4,0,.2,1), transform 0.25s ease;
            display: flex;
            flex-direction: column;
        }

        /* ─── Collapsed Sidebar (icon-only) ─────────────────────────── */
        #stockiflySidebar.sb-collapsed {
            width: var(--sidebar-collapsed-width);
            overflow: visible;
        }
        #stockiflySidebar.sb-collapsed .sb-brand-title,
        #stockiflySidebar.sb-collapsed .sb-brand-subtitle,
        #stockiflySidebar.sb-collapsed .sb-section-header,
        #stockiflySidebar.sb-collapsed .sb-nav-item span,
        #stockiflySidebar.sb-collapsed .sb-nav-toggle span,
        #stockiflySidebar.sb-collapsed .sb-nav-toggle .chevron-icon,
        #stockiflySidebar.sb-collapsed .sb-sub-menu,
        #stockiflySidebar.sb-collapsed .sb-nav-item > span { display: none !important; }
        #stockiflySidebar.sb-collapsed .sb-nav-item,
        #stockiflySidebar.sb-collapsed .sb-nav-toggle {
            justify-content: center;
            padding: 10px 0;
            gap: 0;
        }
        #stockiflySidebar.sb-collapsed .sb-nav-item i,
        #stockiflySidebar.sb-collapsed .sb-nav-toggle i:first-child {
            font-size: 17px;
            width: 100%;
            text-align: center;
            margin: 0;
        }
        #stockiflySidebar.sb-collapsed .sb-brand {
            justify-content: center;
            padding: 14px 0;
        }
        #stockiflySidebar.sb-collapsed .sb-brand-icon { margin: 0; }
        /* Tooltip on hover when collapsed */
        #stockiflySidebar.sb-collapsed .sb-nav-item,
        #stockiflySidebar.sb-collapsed .sb-nav-toggle { position: relative; }
        #stockiflySidebar.sb-collapsed .sb-nav-item:hover::after,
        #stockiflySidebar.sb-collapsed .sb-nav-toggle:hover::after {
            content: attr(data-label);
            position: absolute; left: calc(100% + 8px); top: 50%; transform: translateY(-50%);
            background: #001529; color: #fff; font-size: 12px; font-weight: 600;
            padding: 4px 10px; border-radius: 4px; white-space: nowrap;
            z-index: 2000; box-shadow: 0 2px 8px rgba(0,0,0,0.25);
            pointer-events: none;
        }
        #stockiflyContent.sb-collapsed-content { margin-left: var(--sidebar-collapsed-width); }

        /* Custom Scrollbar for Admin Sidebar */
        #stockiflySidebar::-webkit-scrollbar,
        #stockiflySidebar nav::-webkit-scrollbar {
            width: 5px;
        }

        #stockiflySidebar::-webkit-scrollbar-thumb,
        #stockiflySidebar nav::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }

        #stockiflySidebar::-webkit-scrollbar-thumb:hover,
        #stockiflySidebar nav::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.4);
        }

        /* Sidebar brand bar */
        .sb-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 16px;
            height: 56px;
            min-height: 56px;
            max-height: 56px;
            background-color: #002140;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            border-right: 1px solid rgba(255, 255, 255, 0.12);
            flex-shrink: 0;
            box-sizing: border-box;
        }

        .sb-brand-icon {
            width: 32px;
            height: 32px;
            background-color: #1890ff;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 15px;
            flex-shrink: 0;
        }

        .sb-brand-title {
            font-size: 14px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.2;
            display: block;
        }

        .sb-brand-subtitle {
            font-size: 10px;
            color: rgba(255, 255, 255, 0.45);
            display: block;
        }

        /* Sidebar section header */
        .sb-section-header {
            font-size: 11px;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.35);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 16px 16px 5px;
        }

        /* Sidebar nav item — exact Stockifly ant-menu-item style */
        .sb-nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 16px;
            color: rgba(255, 255, 255, 0.65);
            text-decoration: none;
            font-weight: 500;
            font-size: var(--font-size-sidebar);
            transition: background-color 0.15s ease, color 0.15s ease;
            border-radius: 0;
            cursor: pointer;
            line-height: 1.4;
        }

        .sb-nav-item i {
            width: 16px;
            text-align: center;
            font-size: 14px;
            flex-shrink: 0;
        }

        .sb-nav-item:hover {
            color: #ffffff;
            background-color: rgba(24, 144, 255, 0.12);
        }

        .sb-nav-item.active {
            color: #ffffff;
            background-color: var(--primary);
        }

        .sb-nav-item.active i {
            color: #ffffff;
        }

        /* ============================================================
         * Mobile Backdrop & Toggle Button
         * ============================================================ */
        #sbBackdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.55);
            z-index: 1039;
            backdrop-filter: blur(3px);
            -webkit-backdrop-filter: blur(3px);
        }

        .btn-mobile-toggle {
            display: none;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #ffffff;
            font-size: 15px;
            padding: 6px 10px;
            border-radius: 4px !important;
            cursor: pointer;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .btn-mobile-toggle:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        /* ============================================================
         * Content Area
         * ============================================================ */
        #stockiflyContent {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.25s ease;
        }

        /* ============================================================
         * Top Header Bar — Matching Dark Blue #002140 & Equal 56px Height
         * ============================================================ */
        .admin-topbar {
            background-color: #002140;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            border-left: 1px solid rgba(255, 255, 255, 0.12);
            padding: 0 20px;
            height: 56px;
            min-height: 56px;
            max-height: 56px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            flex-shrink: 0;
            box-sizing: border-box;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        /* ============================================================
         * 📱 Responsive Mobile / Tablet Layout Rules (< 992px & < 768px)
         * ============================================================ */
        @media (max-width: 991.98px) {
            #stockiflySidebar {
                transform: translateX(-100%);
                transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
                z-index: 1050;
                width: 260px !important;
                box-shadow: none; /* the closed drawer must not shade the page edge */
            }
            #stockiflySidebar.show-mobile { box-shadow: 4px 0 24px rgba(0, 0, 0, 0.4);
                transform: translateX(0);
            }
            #stockiflyContent {
                margin-left: 0 !important;
                width: 100% !important;
            }
            .btn-mobile-toggle {
                display: inline-flex !important;
            }
            .btn-sidebar-collapse {
                display: none !important;
            }
            .admin-topbar {
                padding: 0 12px;
            }
            .page-header-card {
                padding: 12px 14px;
            }
        }

        @media (max-width: 767.98px) {
            .page-header-card {
                flex-direction: column;
                align-items: stretch !important;
                gap: 10px;
            }
            .page-header-card .header-actions {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
            }
            .page-header-card .header-actions .btn {
                flex: 1;
                font-size: 12px;
                padding: 6px 8px;
            }
            .table-responsive {
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch;
                margin-bottom: 12px;
            }
            .kpi-card {
                margin-bottom: 10px;
            }
        }

        .admin-topbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .engine-badge {
            background: rgba(255, 255, 255, 0.08);
            color: #e2e8f0;
            font-size: 11px;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 20px !important;
            border: 1px solid rgba(255, 255, 255, 0.12);
            letter-spacing: 0.2px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .engine-badge .pulse-dot {
            width: 6px;
            height: 6px;
            background-color: #52c41a;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 0 2px rgba(82, 196, 26, 0.25);
        }

        /* ============================================================
         * Live activity headline — newest things people did, one line at a time
         * ============================================================ */
        .pb-ticker { position: relative; flex: 1 1 auto; min-width: 0; margin: 0 14px; display: none; }
        .pb-ticker.has-items { display: block; }
        .pb-ticker-bar { display: flex; align-items: center; gap: 10px; width: 100%; height: 34px; padding: 0 10px 0 0; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); border-radius: 4px; color: #e2e8f0; cursor: pointer; overflow: hidden; text-align: left; }
        .pb-ticker-bar:hover { background: rgba(255,255,255,0.1); }
        .pb-ticker-live { flex: 0 0 auto; align-self: stretch; display: inline-flex; align-items: center; gap: 6px; padding: 0 10px; background: #d4380d; color: #fff; font-size: 10.5px; font-weight: 700; letter-spacing: .6px; }
        .pb-ticker-live i { width: 6px; height: 6px; border-radius: 50%; background: #fff; animation: pbTickerPulse 1.4s infinite; }
        @keyframes pbTickerPulse { 0%, 100% { opacity: 1; } 50% { opacity: .25; } }
        .pb-ticker-line { flex: 1 1 auto; min-width: 0; height: 34px; position: relative; overflow: hidden; }
        .pb-ticker-line > span { position: absolute; inset: 0; display: flex; align-items: center; gap: 8px; white-space: nowrap; font-size: 12.5px; transition: transform .45s ease, opacity .45s ease; }
        .pb-ticker-line > span.is-in { transform: translateY(100%); opacity: 0; }
        .pb-ticker-line > span.is-out { transform: translateY(-100%); opacity: 0; }
        .pb-ticker-line b { color: #fff; font-weight: 600; }
        .pb-ticker-line .pb-tk-text { overflow: hidden; text-overflow: ellipsis; min-width: 0; }
        .pb-ticker-line .pb-tk-detail { color: #94a3b8; }
        .pb-ticker-line .pb-tk-time { margin-left: auto; flex: 0 0 auto; color: #94a3b8; font-size: 11px; padding-left: 8px; }
        .pb-ticker-panel { position: absolute; top: calc(100% + 8px); left: 0; right: 0; min-width: 320px; max-height: 70vh; overflow-y: auto; background: #fff; border: 1px solid #dbe2ea; border-radius: 6px; box-shadow: 0 12px 32px rgba(15,23,42,.22); z-index: 1200; display: none; }
        .pb-ticker.is-open .pb-ticker-panel { display: block; }
        .pb-ticker-head { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; border-bottom: 1px solid #e8edf3; font-size: 13px; font-weight: 600; color: #0f172a; position: sticky; top: 0; background: #fff; }
        .pb-ticker-head a { font-size: 12px; font-weight: 500; color: #0d9488; text-decoration: none; }
        .pb-ticker-row { display: flex; gap: 10px; padding: 10px 14px; border-bottom: 1px solid #f1f5f9; color: #334155; text-decoration: none; }
        .pb-ticker-row:last-child { border-bottom: 0; }
        a.pb-ticker-row:hover { background: #f8fafc; }
        .pb-tk-ico { flex: 0 0 28px; height: 28px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; background: #eef2f7; color: #475569; }
        .pb-tk-ico.green { background: #e6f7ef; color: #15803d; } .pb-tk-ico.red { background: #fdecea; color: #c2410c; }
        .pb-tk-ico.blue { background: #e8f1fd; color: #1d4ed8; } .pb-tk-ico.amber { background: #fff4e0; color: #b45309; }
        .pb-tk-ico.violet { background: #efeafd; color: #6d28d9; }
        .pb-tk-body { flex: 1 1 auto; min-width: 0; font-size: 12.5px; line-height: 1.45; }
        .pb-tk-body b { color: #0f172a; font-weight: 600; }
        .pb-tk-body small { display: block; color: #64748b; font-size: 11.5px; overflow-wrap: anywhere; }
        .pb-tk-when { flex: 0 0 auto; text-align: right; font-size: 11px; color: #64748b; white-space: nowrap; }
        .pb-tk-when small { display: block; color: #94a3b8; font-size: 10.5px; }
        /* Laptops, tablets and phones: the top bar has no room, so the headline sits in its own strip under it. */
        .pb-ticker--strip { display: none !important; }
        @media (max-width: 1499.98px) {
            .admin-topbar .pb-ticker { display: none !important; }
            .pb-ticker--strip.has-items { display: block !important; flex: 0 0 auto; margin: 0; background: #002140; padding: 6px 10px; position: sticky; top: 56px; z-index: 99; }
        }
        @media (max-width: 575.98px) {
            .pb-ticker-line .pb-tk-detail { display: none; }
            .pb-tk-when small { display: none; }
        }

        .topbar-user-name {
            font-size: 13px;
            font-weight: 600;
            color: #ffffff;
            display: block;
            line-height: 1.2;
        }

        .topbar-user-role {
            font-size: 11px;
            color: rgba(255, 255, 255, 0.55);
            display: block;
            margin-top: 1px;
        }

        .topbar-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1.5px solid rgba(255, 255, 255, 0.25);
        }

        .btn-signout {
            font-size: 12px;
            font-weight: 600;
            padding: 4px 12px;
            height: 30px;
            border-radius: 4px !important;
            border: 1px solid rgba(239, 68, 68, 0.6) !important;
            color: #fca5a5 !important;
            background: rgba(239, 68, 68, 0.12) !important;
            transition: all 0.15s ease-in-out;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            outline: none !important;
            box-shadow: none !important;
            text-decoration: none;
            line-height: 1;
        }

        .btn-signout:hover {
            background: #ef4444 !important;
            color: #ffffff !important;
            border-color: #ef4444 !important;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3) !important;
        }

        .btn-mobile-toggle {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 6px;
            width: 32px;
            height: 32px;
            display: none;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #ffffff;
            font-size: 14px;
        }

        /* ─── Desktop Sidebar Collapse Toggle ───────────────────────── */
        .btn-sidebar-collapse {
            background: none;
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 4px;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: rgba(255,255,255,0.6);
            font-size: 13px;
            transition: all 0.15s;
            flex-shrink: 0;
            margin-left: auto;
        }
        .btn-sidebar-collapse:hover { background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.3); }
        #stockiflySidebar.sb-collapsed .btn-sidebar-collapse { margin: 0 auto; }

        /* ─── Global Topbar Search ───────────────────────── */
        .topbar-global-search-input {
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.14) !important;
            color: #ffffff !important;
            height: 32px;
            font-size: 12px;
            padding-left: 30px !important;
            padding-right: 10px !important;
            border-radius: 4px !important;
            font-weight: 500;
            transition: all 0.15s ease-in-out;
        }

        .topbar-global-search-input::placeholder {
            color: rgba(255, 255, 255, 0.45) !important;
            font-weight: 400;
        }

        .topbar-global-search-input:focus {
            background: rgba(255, 255, 255, 0.14) !important;
            border-color: #1890ff !important;
            color: #ffffff !important;
            box-shadow: 0 0 0 2px rgba(24, 144, 255, 0.2) !important;
            outline: none !important;
        }

        /* ============================================================
         * Page Header — Full-width attached seamlessly below navbar
         * ============================================================ */
        .page-header-card {
            background: #ffffff;
            border-bottom: 1px solid #e8e8e8;
            border-top: none;
            border-left: none;
            border-right: none;
            padding: 14px 24px;
            margin: 0 0 20px 0;
            width: 100%;
            border-radius: 0 !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }

        .page-breadcrumb {
            font-size: 12px;
            color: #8c8c8c;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
            flex-wrap: wrap;
        }

        .page-breadcrumb a {
            color: #595959;
            text-decoration: none;
            transition: color 0.15s;
        }

        .page-breadcrumb a:hover {
            color: var(--primary);
        }

        .page-breadcrumb .sep {
            color: #d9d9d9;
            margin: 0 2px;
        }

        .page-title {
            font-size: var(--font-size-page-header);
            font-weight: 800;
            color: #1e293b;
            font-family: var(--font-heading);
            margin: 0;
            line-height: 1.3;
        }

        /* ============================================================
         * Stockifly SaaS Data Table Toolbar & Action Buttons
         * ============================================================ */
        .saas-table-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 12px 20px;
            background: #ffffff;
            border-bottom: 1px solid #e8e8e8;
            border-radius: 4px 4px 0 0 !important;
        }

        .saas-toolbar-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        /* ── Action Buttons ────────────────────────────────────────── */
        .btn-tbl-copy {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 12px; font-size: 12px; font-weight: 600;
            border-radius: 4px !important; border: 1.5px solid #d9d9d9;
            color: #595959; background: #fff; cursor: pointer;
            transition: all 0.15s; line-height: 1.5; white-space: nowrap; text-decoration: none;
        }
        .btn-tbl-copy:hover { background: #f5f5f5; border-color: #bfbfbf; color: #262626; }

        .btn-tbl-excel {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 12px; font-size: 12px; font-weight: 600;
            border-radius: 4px !important; border: 1.5px solid #52c41a;
            color: #52c41a; background: #fff; cursor: pointer;
            transition: all 0.15s; line-height: 1.5; white-space: nowrap; text-decoration: none;
        }
        .btn-tbl-excel:hover { background: #52c41a; color: #fff; }

        .btn-export-csv {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 12px; font-size: 12px; font-weight: 600;
            border-radius: 4px !important; border: 1.5px solid #13c2c2;
            color: #13c2c2; background: #fff; cursor: pointer;
            transition: all 0.15s; line-height: 1.5; white-space: nowrap; text-decoration: none;
        }
        .btn-export-csv:hover { background: #13c2c2; color: #fff; }

        .btn-export-pdf {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 12px; font-size: 12px; font-weight: 600;
            border-radius: 4px !important; border: 1.5px solid #ff4d4f;
            color: #ff4d4f; background: #fff; cursor: pointer;
            transition: all 0.15s; line-height: 1.5; white-space: nowrap; text-decoration: none;
        }
        .btn-export-pdf:hover { background: #ff4d4f; color: #fff; }

        .btn-tbl-print {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 12px; font-size: 12px; font-weight: 600;
            border-radius: 4px !important; border: 1.5px solid #722ed1;
            color: #722ed1; background: #fff; cursor: pointer;
            transition: all 0.15s; line-height: 1.5; white-space: nowrap; text-decoration: none;
        }
        .btn-tbl-print:hover { background: #722ed1; color: #fff; }

        .btn-tbl-col {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 12px; font-size: 12px; font-weight: 600;
            border-radius: 4px !important; border: 1.5px solid #8c8c8c;
            color: #595959; background: #fff; cursor: pointer;
            transition: all 0.15s; line-height: 1.5; white-space: nowrap; text-decoration: none;
        }
        .btn-tbl-col:hover { background: #f5f5f5; border-color: #595959; color: #262626; }
        .btn-tbl-col.active-col { border-color: var(--primary); color: var(--primary); background: #e6f7ff; }

        .btn-tbl-select {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 5px 12px; font-size: 12px; font-weight: 600;
            border-radius: 4px !important; border: 1.5px solid #fa8c16;
            color: #fa8c16; background: #fff; cursor: pointer;
            transition: all 0.15s; line-height: 1.5; white-space: nowrap; text-decoration: none;
        }
        .btn-tbl-select:hover { background: #fa8c16; color: #fff; }
        .btn-tbl-select.is-selecting { background: #fa8c16; color: #fff; }

        .btn-add-primary {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 14px; font-size: 12px; font-weight: 600;
            border-radius: 4px !important; border: none;
            color: #ffffff; background: var(--primary); cursor: pointer;
            transition: all 0.15s; line-height: 1.5; text-decoration: none;
        }
        .btn-add-primary:hover { background: var(--primary-active); color: #fff; }

        .btn-tbl-gear {
            display: inline-flex; align-items: center; justify-content: center;
            width: 26px; height: 26px; padding: 0; font-size: 12px;
            border-radius: 4px !important; border: 1px solid #d9d9d9;
            color: #595959; background: #fff; cursor: pointer;
            transition: all 0.15s; line-height: 1; vertical-align: middle;
        }
        .btn-tbl-gear:hover { background: #f5f5f5; border-color: #bfbfbf; color: var(--primary); }
        .btn-tbl-gear.active-col { border-color: var(--primary); color: var(--primary); background: #e6f7ff; }

        /* Column Visibility Dropdown */
        .col-vis-dropdown {
            position: absolute; top: calc(100% + 6px); right: 0; z-index: 1090;
            background: #fff; border: 1px solid #e8e8e8;
            border-radius: 4px !important; box-shadow: 0 4px 16px rgba(0,0,0,0.12);
            min-width: 190px; padding: 6px 0; text-align: left; font-weight: normal;
        }
        .col-vis-item {
            display: flex; align-items: center; gap: 8px;
            padding: 6px 14px; font-size: 12.5px; color: #333;
            cursor: pointer; user-select: none;
        }
        .col-vis-item:hover { background: #f5f5f5; }
        .col-vis-item input[type=checkbox] { accent-color: var(--primary); width: 14px; height: 14px; }

        /* Select-mode row highlight */
        tr.row-selected td { background: #e6f7ff !important; }
        .tbl-select-checkbox { accent-color: var(--primary); width: 15px; height: 15px; cursor: pointer; vertical-align: middle; }

        /* Table Search Input */
        .tbl-search-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .tbl-search-input {
            height: 32px;
            padding: 4px 12px 4px 30px;
            font-size: 12px;
            border-radius: 4px !important;
            border: 1px solid #d9d9d9;
            color: #334155;
            background: #ffffff;
            width: 220px;
            transition: all 0.15s;
        }
        .tbl-search-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 2px var(--primary-transparent-10);
            outline: none;
        }
        .tbl-search-icon {
            position: absolute;
            left: 10px;
            z-index: 2;
            color: #bfbfbf;
            font-size: 12px;
            pointer-events: none;
        }
        /* ============================================================
         * Filter Bar — exact .admin-page-filters-wrapper from Stockifly
         * padding: 14px 20px, bg: white
         * ============================================================ */
        .page-filters-bar {
            background: #ffffff;
            border: 1px solid #e8e8e8;
            padding: 14px 20px;
            margin-bottom: 18px;
            border-radius: 4px !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }

        .page-filters-bar .form-label {
            font-size: 11px;
            font-weight: 600;
            color: #8c8c8c;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .page-filters-bar .form-select,
        .page-filters-bar .form-control {
            font-size: var(--font-size-input);
            height: 32px;
            padding: 3px 10px;
            border-radius: 4px !important;
            border: 1px solid #d9d9d9;
            color: #334155;
            background-color: #ffffff;
            transition: border-color 0.15s;
        }

        .page-filters-bar .form-select:focus,
        .page-filters-bar .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 2px var(--primary-transparent-10);
        }

        .page-filters-bar .btn-search {
            height: 32px;
            padding: 0 12px;
            font-size: 13px;
            border-radius: 0 4px 4px 0 !important;
            background: var(--primary);
            color: #fff;
            border: none;
            cursor: pointer;
            transition: background 0.15s;
        }

        .page-filters-bar .btn-search:hover {
            background: var(--primary-active);
        }

        .page-filters-bar .input-group .form-control {
            border-radius: 4px 0 0 4px !important;
        }

        /* ============================================================
         * Page Content Area (admin-page-table-content)
         * padding: 0 24px 24px 24px — exact Stockifly spacing
         * ============================================================ */
        /* Small screens: page numbers and table footers wrap instead of running past the right edge. */
        .pagination { flex-wrap: wrap; row-gap: 4px; }
        .stockifly-table-footer { flex-wrap: wrap; gap: 8px; }
        .stockifly-table-footer .footer-right { flex-wrap: wrap; max-width: 100%; }

        .page-content-area {
            padding: 0 24px 24px 24px;
            flex: 1;
        }

        /* ============================================================
         * Table Card — exact Stockifly .table-card / .main-table-card
         * border: 1px solid #e8e8e8, border-radius: 8px, shadow: 0 4px 20px rgba(0,0,0,0.05)
         * ============================================================ */
        .data-table-card,
        .stockifly-card {
            background: #ffffff;
            border: 1px solid #e8e8e8;
            border-radius: 4px !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            min-height: 220px;
        }

        .data-table-card-header {
            padding: 12px 16px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #fff;
        }

        .data-table-card-header h6 {
            font-size: 14px;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            font-family: var(--font-heading);
        }

        /* ============================================================
         * Table — exact Stockifly #app .ant-table style
         * ============================================================ */
        .table-stockifly {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
            font-size: var(--font-size-table-body);
        }

        /* thead — exact from Stockifly: background: var(--primary), font 12px, uppercase */
        .table-stockifly thead tr th {
            background: var(--primary) !important;
            color: #ffffff !important;
            font-size: 11.5px !important;
            font-weight: 600 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.3px !important;
            padding: 6px 12px !important;
            border-bottom: 1px solid #e8e8e8 !important;
            border-right: 1px solid rgba(255, 255, 255, 0.15) !important;
            white-space: nowrap;
        }

        .table-stockifly thead tr th:last-child {
            border-right: none !important;
        }

        /* tbody — exact: padding 5px 12px, border-bottom: 1px solid #f0f0f0 */
        .table-stockifly tbody tr td {
            padding: 5px 12px !important;
            border-bottom: 1px solid #f0f0f0 !important;
            border-right: 1px solid #f0f0f0 !important;
            font-size: var(--font-size-table-body) !important;
            color: #1e293b !important;
            font-weight: 500 !important;
            vertical-align: middle;
            white-space: nowrap;
            background: #ffffff;
        }

        .table-stockifly tbody tr td:last-child {
            border-right: none !important;
        }

        /* Striped even rows — exact: var(--primary-transparent-10) */
        .table-stockifly tbody tr:nth-child(even) td {
            background: var(--primary-transparent-10) !important;
        }

        /* Row hover — exact: var(--primary-bg) = #e6f7ff */
        .table-stockifly tbody tr:hover td {
            background: var(--primary-bg) !important;
        }

        .table-stockifly tbody tr:last-child td {
            border-bottom: none !important;
        }

        /* ============================================================
         * KPI Stats Cards — exact Stockifly StateWidget (Equal Height & Compact Font)
         * ============================================================ */
        .kpi-card {
            background: #ffffff;
            border: 1px solid #e8e8e8;
            border-radius: 6px !important;
            padding: 14px 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            position: relative;
            overflow: hidden;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
        }

        .kpi-card .kpi-icon {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            color: #ffffff;
            flex-shrink: 0;
        }

        .kpi-card .kpi-value {
            font-size: 17px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            line-height: 1.25;
            letter-spacing: -0.2px;
        }

        .kpi-card .kpi-label {
            font-size: 11px;
            color: #64748b;
            margin: 2px 0 0;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.3;
            min-height: 28px;
            display: flex;
            align-items: center;
        }

        .kpi-card .kpi-growth-up {
            font-size: 11px;
            color: #28c76f;
            font-weight: 600;
            margin-top: 6px;
            line-height: 1.2;
        }

        .kpi-card .kpi-growth-down {
            font-size: 11px;
            color: #ea5455;
            font-weight: 600;
            margin-top: 6px;
            line-height: 1.2;
        }

        .kpi-card .kpi-accent-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
        }

        /* ============================================================
         * Form Card — for create/edit pages
         * ============================================================ */
        .form-card {
            background: #ffffff;
            border: 1px solid #e8e8e8;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .form-section-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-card .form-label {
            font-size: 11.5px;
            font-weight: 600;
            color: #8c8c8c;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .form-card .form-control,
        .form-card .form-select {
            font-size: var(--font-size-input);
            height: 34px;
            padding: 4px 10px;
            border-radius: 6px;
            border: 1px solid #d9d9d9;
            color: #334155;
            transition: border-color 0.15s;
        }

        .form-card textarea.form-control {
            height: auto;
        }

        .form-card .form-control:focus,
        .form-card .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 2px var(--primary-transparent-10);
        }

        .form-card .input-group-text {
            font-size: 12px;
            font-weight: 700;
            color: #595959;
            background: #fafafa;
            border: 1px solid #d9d9d9;
            border-radius: 6px 0 0 6px;
            padding: 0 10px;
        }

        /* Action Buttons in table rows */
        .btn-table-action {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 5px;
            border: 1.5px solid #d9d9d9;
            color: #595959;
            background: #fff;
            cursor: pointer;
            transition: all 0.15s;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-table-action:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .btn-table-action.danger {
            border-color: #ff4d4f;
            color: #ff4d4f;
        }

        .btn-table-action.danger:hover {
            background: #ff4d4f;
            color: #fff;
        }

        .btn-table-action.primary {
            border-color: var(--primary);
            color: var(--primary);
        }

        .btn-table-action.primary:hover {
            background: var(--primary);
            color: #fff;
        }

        .btn-table-action.success {
            border-color: #52c41a;
            color: #52c41a;
        }

        .btn-table-action.success:hover {
            background: #52c41a;
            color: #fff;
        }

        /* Status badges */
        .badge-status {
            font-size: 11px;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 10px;
            display: inline-block;
        }

        .badge-status.confirmed {
            background: rgba(40, 199, 111, 0.12);
            color: #28c76f;
        }

        .badge-status.pending {
            background: rgba(255, 159, 67, 0.12);
            color: #ff9f43;
        }

        .badge-status.cancelled {
            background: rgba(234, 84, 85, 0.12);
            color: #ea5455;
        }

        .badge-status.active {
            background: rgba(24, 144, 255, 0.10);
            color: #1890ff;
        }

        /* Payment gateway badge */
        .badge-gateway {
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 4px;
            background: #f0f0f0;
            color: #595959;
            border: 1px solid #e8e8e8;
        }

        /* Order Ref link */
        .order-ref-link {
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
            font-size: 13px;
        }

        .order-ref-link:hover {
            color: var(--primary-active);
            text-decoration: underline;
        }

        .order-date {
            font-size: 11px;
            color: #8c8c8c;
            display: block;
            margin-top: 1px;
        }

        /* Real-time feed badge */
        .live-feed-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 600;
            color: #52c41a;
        }

        .live-feed-badge::before {
            content: '';
            width: 6px;
            height: 6px;
            background: #52c41a;
            border-radius: 50%;
            animation: pulse-dot 1.5s infinite;
        }

        @keyframes pulse-dot {

            0%,
            100% {
                opacity: 1;
                transform: scale(1);
            }

            50% {
                opacity: 0.5;
                transform: scale(1.4);
            }
        }

        /* ============================================================
         * Mobile Responsive
         * ============================================================ */
        @media (max-width: 991.98px) {
            #stockiflySidebar {
                transform: translateX(-100%);
            }

            #stockiflySidebar.show-mobile {
                transform: translateX(0);
            }

            #stockiflyContent {
                margin-left: 0 !important;
            }

            .btn-mobile-toggle {
                display: flex !important;
            }

            .page-content-area {
                padding: 16px;
            }

            .page-header-card {
                padding: 12px 16px;
            }

            .page-filters-bar {
                padding: 10px 16px;
            }

            .admin-topbar {
                padding: 0 16px;
            }

            .kpi-card .kpi-value {
                font-size: 18px;
            }
        }

        /* Sidebar overlay backdrop */
        #sbBackdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1030;
        }

        /* Smooth hover transitions */
        .form-control,
        .form-select,
        .btn-table-action,
        .btn-export-csv,
        .btn-export-pdf,
        .btn-add-primary,
        .btn-signout,
        .kpi-card,
        .data-table-card {
            transition: all 0.15s ease;
        }

        /* Alert messages */
        .admin-alert {
            padding: 10px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 16px;
            border: 1px solid transparent;
        }

        .admin-alert.success {
            background: rgba(40, 199, 111, 0.08);
            border-color: rgba(40, 199, 111, 0.3);
            color: #15803d;
        }

        .admin-alert.error {
            background: rgba(234, 84, 85, 0.08);
            border-color: rgba(234, 84, 85, 0.3);
            color: #dc2626;
        }

        .admin-alert.info {
            background: rgba(24, 144, 255, 0.08);
            border-color: rgba(24, 144, 255, 0.3);
            color: #1890ff;
        }

        /* ============================================================
         * Action 3-Dot & Gear Dropdown System (Stockifly Style)
         * ============================================================ */
        .action-gear-dropdown, .action-3dot-dropdown {
            position: relative;
            display: inline-block;
        }

        .action-gear-btn, .action-3dot-btn {
            width: 32px;
            height: 32px;
            padding: 0;
            border-radius: 6px !important;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1 !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }

        .action-gear-btn:hover, .action-3dot-btn:hover {
            background: #e2e8f0 !important;
            color: #0f172a !important;
            border-color: #94a3b8 !important;
        }

        .action-gear-dropdown .dropdown-menu, .action-3dot-dropdown .dropdown-menu {
            min-width: 190px;
            padding: 4px 0;
            border-radius: 6px !important;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
            background: #ffffff;
            z-index: 2000 !important;
        }

        .action-gear-dropdown .dropdown-item {
            padding: 7px 14px;
            font-size: 12.5px;
            font-weight: 500;
            color: #334155;
            display: flex;
            align-items: center;
            transition: background 0.12s ease, color 0.12s ease;
        }

        .action-gear-dropdown .dropdown-item:hover {
            background: #f8fafc;
            color: var(--primary);
        }

        .action-gear-dropdown .dropdown-item.text-danger:hover {
            background: #fef2f2;
            color: #dc2626 !important;
        }

        .action-gear-dropdown .dropdown-item.text-success:hover {
            background: #f0fdf4;
            color: #16a34a !important;
        }

        .action-gear-dropdown .dropdown-item.text-warning:hover {
            background: #fffbeb;
            color: #d97706 !important;
        }

        /* ============================================================
         * Stockifly Table Footer & Pagination System
         * ============================================================ */
        .stockifly-table-footer {
            padding: 12px 18px;
            border-top: 1px solid #f0f0f0;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 12.5px;
            color: #64748b;
        }

        .stockifly-table-footer .footer-left {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .stockifly-table-footer .footer-right {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .stockifly-table-footer select.per-page-select {
            height: 30px;
            padding: 2px 8px;
            font-size: 12px;
            border-radius: 4px !important;
            border: 1px solid #cbd5e1;
            color: #334155;
            background-color: #ffffff;
            cursor: pointer;
            outline: none;
        }

        .stockifly-table-footer select.per-page-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 2px var(--primary-transparent-10);
        }

        /* Bootstrap Pagination override */
        .pagination {
            margin: 0;
            gap: 4px;
            display: flex;
            align-items: center;
        }

        .pagination .page-item .page-link {
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 4px !important;
            transition: all 0.15s ease;
            text-decoration: none;
        }

        .pagination .page-item:hover .page-link {
            background: #f1f5f9;
            color: var(--primary);
            border-color: #cbd5e1;
        }

        .pagination .page-item.active .page-link {
            background: var(--primary) !important;
            color: #ffffff !important;
            border-color: var(--primary) !important;
            box-shadow: 0 2px 6px rgba(32, 103, 225, 0.25);
        }

        .pagination .page-item.disabled .page-link {
            color: #cbd5e1;
            background: #f8fafc;
            border-color: #f1f5f9;
            cursor: not-allowed;
        }

        /* ============================================================
         * Stockifly Accordion Sub-menu System
         * ============================================================ */
        .sb-nav-group {
            margin-bottom: 2px;
        }

        .sb-nav-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 9px 16px;
            color: rgba(255, 255, 255, 0.65);
            background: transparent;
            border: none;
            font-weight: 500;
            font-size: var(--font-size-sidebar);
            cursor: pointer;
            transition: all 0.15s ease;
            text-align: left;
        }

        .sb-nav-toggle:hover {
            color: #ffffff;
            background-color: rgba(24, 144, 255, 0.12);
        }

        .sb-nav-toggle .chevron-icon {
            font-size: 10px;
            transition: transform 0.2s ease;
            opacity: 0.7;
        }

        .sb-nav-toggle[aria-expanded="true"] {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.06);
        }

        .sb-nav-toggle[aria-expanded="true"] .chevron-icon {
            transform: rotate(90deg);
        }

        .sb-sub-menu {
            background-color: #000c17;
            padding: 4px 0;
            border-left: 2px solid var(--primary);
        }

        .sb-sub-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 7px 16px 7px 36px;
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            font-weight: 500;
            font-size: 12.5px;
            transition: all 0.15s ease;
        }

        .sb-sub-item:hover {
            color: #ffffff;
            background-color: rgba(24, 144, 255, 0.12);
        }

        .sb-sub-item.active {
            color: #ffffff;
            background-color: var(--primary);
            font-weight: 600;
        }

        .sb-sub-item i {
            width: 14px;
            text-align: center;
            flex-shrink: 0;
            font-size: 11px;
            margin-right: 4px;
        }

        /* ── Enterprise Smart Sidebar Menu Unread Badges ── */
        .sb-menu-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 19px;
            height: 18px;
            padding: 1px 6px;
            font-size: 10px;
            font-weight: 700;
            border-radius: 10px;
            line-height: 1;
            letter-spacing: -0.2px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.25);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .sb-badge-pulse {
            animation: sbPulse 2.2s infinite ease-in-out;
        }
        @keyframes sbPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.08); box-shadow: 0 0 8px rgba(24, 144, 255, 0.6); }
        }
        .sb-badge-primary { background: #1890ff; color: #ffffff; }
        .sb-badge-warning { background: #fa8c16; color: #ffffff; }
        .sb-badge-danger  { background: #ff4d4f; color: #ffffff; }
        .sb-badge-info    { background: #13c2c2; color: #ffffff; }
        .sb-badge-success { background: #52c41a; color: #ffffff; }

        /* Strict Zero/Empty Badge Suppression */
        .sb-menu-badge:empty,
        .sb-menu-badge.d-none,
        .sb-menu-badge[data-count="0"] {
            display: none !important;
        }

        /* ============================================================
         * Universal Button Normalizer — Consistent 4px Border Radius
         * Icons on LEFT only, with clean 6px spacing from text!
         * ============================================================ */
        .btn,
        .btn-sm,
        .btn-lg,
        .btn-table-action,
        .btn-export-csv,
        .btn-export-pdf,
        .btn-add-primary,
        .btn-preview-web,
        .btn-header-action,
        .btn-manage-rooms,
        .btn-outline-primary,
        .btn-outline-secondary,
        .btn-outline-success,
        .btn-outline-danger,
        .btn-tbl-copy,
        .btn-tbl-excel,
        .btn-tbl-print,
        .btn-tbl-col {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
            white-space: nowrap !important;
            line-height: 1.4 !important;
            text-decoration: none !important;
            font-family: inherit !important;
            border-radius: 4px !important; /* Strict 4px standard */
            transition: all 0.15s ease !important;
        }

        .btn i,
        .btn svg,
        .btn-table-action i,
        .btn-table-action svg,
        .btn-export-csv i,
        .btn-export-pdf i,
        .btn-add-primary i,
        .btn-tbl-copy i,
        .btn-tbl-excel i,
        .btn-tbl-print i,
        .btn-outline-primary i,
        .btn-outline-secondary i,
        .btn-header-action i,
        .btn-preview-web i,
        .btn-manage-rooms i {
            display: inline-block !important;
            flex-shrink: 0 !important;
            line-height: 1 !important;
            margin: 0 !important;
            font-size: 12px !important;
        }

        /* 1. Manage Rooms Button: Crisp Outline Primary */
        .btn-manage-rooms {
            background: #ffffff !important;
            border: 1px solid #1890ff !important;
            color: #1890ff !important;
            font-weight: 600 !important;
            font-size: 12px !important;
            border-radius: 4px !important;
            padding: 0 12px !important;
            height: 32px !important;
            text-decoration: none !important;
        }
        .btn-manage-rooms:hover {
            background: #e6f7ff !important;
            border-color: #1890ff !important;
            color: #1890ff !important;
        }
        .btn-manage-rooms i {
            color: #1890ff !important;
        }

        /* 2. Preview on Web Button: Solid Primary Blue with White Text (Icon on LEFT only) */
        .btn-preview-web {
            background: #1890ff !important;
            border: 1px solid #1890ff !important;
            color: #ffffff !important;
            font-weight: 600 !important;
            font-size: 12px !important;
            border-radius: 4px !important;
            padding: 0 14px !important;
            height: 32px !important;
            text-decoration: none !important;
        }
        .btn-preview-web:hover {
            background: #40a9ff !important;
            border-color: #40a9ff !important;
            color: #ffffff !important;
        }
        .btn-preview-web i,
        .btn-preview-web span {
            color: #ffffff !important;
        }

        /* 3. Back Button: Clean Neutral Border */
        .btn-header-action {
            background: #ffffff !important;
            border: 1px solid #d9d9d9 !important;
            color: #595959 !important;
            font-weight: 600 !important;
            font-size: 12px !important;
            border-radius: 4px !important;
            padding: 0 12px !important;
            height: 32px !important;
            text-decoration: none !important;
        }
        .btn-header-action:hover {
            background: #ffffff !important;
            border-color: #1890ff !important;
            color: #1890ff !important;
        }
        .btn-header-action:hover i {
            color: #1890ff !important;
        }
        .btn-header-action i {
            color: #595959 !important;
        }

        /* Fractional spacing utilities (Tailwind scale support in Admin) */
        .gap-0\.5, .gap-0-5 { gap: 2px !important; }
        .gap-1 { gap: 4px !important; }
        .gap-1\.5, .gap-1-5 { gap: 6px !important; }
        .gap-2 { gap: 8px !important; }
        .gap-2\.5, .gap-2-5 { gap: 10px !important; }
        .gap-3 { gap: 12px !important; }
        .p-1\.5, .p-1-5 { padding: 6px !important; }
        .p-2\.5, .p-2-5 { padding: 10px !important; }
        .px-2\.5 { padding-left: 10px !important; padding-right: 10px !important; }
        .py-2\.5 { padding-top: 10px !important; padding-bottom: 10px !important; }
        .me-1\.5 { margin-right: 6px !important; }
        .ms-1\.5 { margin-left: 6px !important; }

        /* Custom Amenity Pill & Badge normalization */
        .custom-amenity-pill {
            display: inline-flex !important;
            align-items: center !important;
            gap: 8px !important;
            padding: 6px 12px !important;
            border-radius: 4px !important;
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            color: #1e293b !important;
            line-height: 1.2 !important;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04) !important;
        }
        .custom-amenity-pill i {
            margin: 0 !important;
            flex-shrink: 0 !important;
            font-size: 13px !important;
        }
        .custom-amenity-pill .btn-close {
            margin-left: 4px !important;
            font-size: 8px !important;
            padding: 0 !important;
            width: 14px !important;
            height: 14px !important;
            opacity: 0.6 !important;
            cursor: pointer !important;
        }
        .custom-amenity-pill .btn-close:hover {
            opacity: 1 !important;
        }

        /* ============================================================
         * 2/3 Right-Side Slide-Over Drawer Popup Standard
         * Takes exactly 2/3 of screen width (66.666vw) on desktop!
         * ============================================================ */
        .edit-drawer-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(2.5px);
            -webkit-backdrop-filter: blur(2.5px);
            z-index: 1050;
            cursor: pointer;
            animation: drawerFadeIn 0.25s ease-out forwards;
        }

        @keyframes drawerFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .edit-drawer-container {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: 66.666vw !important; /* Exact 2/3 width requested by user */
            min-width: 680px;
            max-width: 100vw;
            height: 100vh;
            background: #ffffff;
            z-index: 1055;
            box-shadow: -14px 0 45px rgba(0, 0, 0, 0.24);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            animation: drawerSlideIn 0.32s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes drawerSlideIn {
            0% { transform: translateX(100%); }
            100% { transform: translateX(0); }
        }

        @media (max-width: 1199px) {
            .edit-drawer-container {
                width: 75vw !important;
                min-width: 580px;
            }
        }

        @media (max-width: 767px) {
            .edit-drawer-container {
                width: 100vw !important;
                min-width: 100vw;
            }
        }

        .edit-drawer-header {
            height: 60px;
            padding: 0 24px;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            z-index: 25;
            gap: 12px;
        }

        .edit-drawer-header-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .edit-drawer-header-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            color: #1e40af;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .edit-drawer-header-title {
            font-size: 15px;
            font-weight: 700;
            color: #1e293b;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .edit-drawer-header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .btn-drawer-close {
            width: 32px;
            height: 32px;
            border-radius: 4px;
            border: 1px solid #d9d9d9;
            background: #ffffff;
            color: #595959;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none !important;
            transition: all 0.15s ease;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-drawer-close:hover {
            background: #fee2e2 !important;
            color: #ef4444 !important;
            border-color: #fca5a5 !important;
        }

        .edit-drawer-form {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
            overflow: hidden;
        }

        .edit-drawer-body {
            flex: 1;
            overflow-y: auto;
            padding: 24px 28px 40px 28px;
            background: #f8fafc;
        }

        .edit-drawer-body::-webkit-scrollbar {
            width: 6px;
        }
        .edit-drawer-body::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .edit-drawer-body::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        .edit-drawer-body::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .edit-drawer-footer {
            height: 60px;
            padding: 0 28px;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            z-index: 25;
            box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.05);
        }

        .edit-drawer-footer-hint {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
            display: flex;
            align-items: center;
        }

        .hotel-title-link {
            transition: color 0.15s ease;
        }
        .hotel-title-link:hover {
            color: #1890ff !important;
        }

        /* Compact Table Action Icon Buttons */
        .table-action-group {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
        }

        .table-action-btn {
            width: 32px !important;
            height: 32px !important;
            padding: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            border-radius: 4px !important;
            border: 1px solid #cbd5e1 !important;
            background: #f8fafc !important;
            color: #475569 !important;
            transition: all 0.15s ease !important;
            text-decoration: none !important;
            font-size: 12px !important;
        }

        .table-action-btn:hover {
            background: #e2e8f0 !important;
            color: #0f172a !important;
            border-color: #94a3b8 !important;
        }

        .table-action-btn.primary {
            color: #2067e1 !important;
            border-color: rgba(32, 103, 225, 0.3) !important;
            background: #eff6ff !important;
        }

        .table-action-btn.primary:hover {
            background: #2067e1 !important;
            color: #ffffff !important;
            border-color: #2067e1 !important;
        }

        .table-action-btn.dark {
            color: #1e293b !important;
            border-color: #cbd5e1 !important;
            background: #f8fafc !important;
        }

        .table-action-btn.dark:hover {
            background: #1e293b !important;
            color: #ffffff !important;
            border-color: #1e293b !important;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/panel-google-theme.css') }}?v={{ @filemtime(public_path('css/panel-google-theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pb-table-standard.css') }}?v={{ @filemtime(public_path('css/pb-table-standard.css')) }}">
    @yield('head')
</head>

<body>
    @include('partials.brand-preloader')

    <!-- Mobile backdrop -->
    <div id="sbBackdrop" onclick="toggleSidebar()"></div>

    <!-- =====================================================
         LEFT SIDEBAR
         ===================================================== -->
    <aside id="stockiflySidebar">

        <!-- Brand Bar -->
        <div class="sb-brand">
            <div class="sb-brand-icon" style="background: transparent; display: flex; align-items: center; justify-content: center; padding: 2px;">
                <img src="{{ asset('images/logo-icon.png') }}?v=5" alt="Prime Booking" style="width: 28px; height: 28px; object-fit: contain;">
            </div>
            <div>
                <span class="sb-brand-title">PRIME BOOKING</span>
                <span class="sb-brand-subtitle">OTA Travel &amp; Hospitality</span>
            </div>
            {{-- Desktop collapse toggle --}}
            <button class="btn-sidebar-collapse d-none d-lg-flex" id="btnCollapseDesktop" onclick="collapseSidebar()" title="Toggle Sidebar">
                <i class="fa-solid fa-chevron-left" id="collapseIcon"></i>
            </button>
            {{-- Mobile close --}}
            <button onclick="toggleSidebar()" class="ms-auto d-lg-none"
                style="background:none;border:none;color:rgba(255,255,255,0.5);font-size:16px;cursor:pointer;padding:4px;">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Nav Menu -->
        <nav style="padding: 8px 0 60px 0; flex: 1; overflow-y: auto;">
            @php 
                \App\Services\SidebarBadgeService::autoMarkCurrentRoute();
                $adminBadgeCounts = \App\Services\SidebarBadgeService::getAdminCounts(); 
            @endphp

            @php
                $pbUser   = auth()->user();
                $pbStaff  = \App\Services\Auth\AdminAccess::staffOf($pbUser);
                $pbMay    = fn (string $route) => \App\Services\Auth\AdminAccess::canRoute($pbUser, $route);
                $pbMayAny = fn (array $routes) => collect($routes)->contains($pbMay);
            @endphp

            <div class="sb-section-header">Overview</div>
            @if($pbStaff)
            <a href="{{ route('admin.my.index') }}" class="sb-nav-item {{ request()->routeIs('admin.my.*') ? 'active' : '' }}" data-label="My Workspace">
                <i class="fa-solid fa-user-clock"></i> <span>My Workspace</span>
            </a>
            @endif
            @if($pbMay('admin.dashboard'))
            <a href="{{ route('admin.dashboard') }}" class="sb-nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" data-label="Dashboard">
                <i class="fa-solid fa-chart-pie"></i> <span>Dashboard</span>
            </a>
            @endif

            @if(! $pbStaff || $pbStaff->permissions() !== [])
            <div class="sb-section-header">Core Operations</div>
            @endif

            {{-- 1. Bookings & Reservations --}}
            @php 
                $isBookingsActive = request()->routeIs('admin.bookings.*', 'admin.inquiries.*', 'admin.reviews.*'); 
                $resTotalBadge = $adminBadgeCounts['reservations_total'] ?? 0;
            @endphp
            @if($pbMayAny(['admin.bookings.index', 'admin.inquiries.index', 'admin.reviews.index']))
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isBookingsActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuBookings" aria-expanded="{{ $isBookingsActive ? 'true' : 'false' }}" data-label="Reservations">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-receipt" style="width:16px;text-align:center;"></i> <span>Reservations</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <span class="sb-menu-badge sb-badge-primary sb-badge-pulse {{ $resTotalBadge > 0 ? '' : 'd-none' }}" id="badgeResTotal" data-count="{{ $resTotalBadge }}" style="{{ $resTotalBadge > 0 ? '' : 'display: none !important;' }}">{{ $resTotalBadge > 0 ? $resTotalBadge : '' }}</span>
                        <i class="fa-solid fa-chevron-right chevron-icon"></i>
                    </div>
                </button>
                <div class="collapse {{ $isBookingsActive ? 'show' : '' }}" id="menuBookings">
                    <div class="sb-sub-menu">
                        @if($pbMay('admin.bookings.index'))
                        <a href="{{ route('admin.bookings.index') }}" data-badge-key="bookings" data-parent-badge-id="badgeResTotal" class="sb-sub-item {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> All Bookings
                            @php $bCount = $adminBadgeCounts['bookings'] ?? 0; @endphp
                            <span class="sb-menu-badge sb-badge-primary ms-auto {{ $bCount > 0 ? '' : 'd-none' }}" id="badgeAdminBookings" data-count="{{ $bCount }}" style="{{ $bCount > 0 ? '' : 'display: none !important;' }}">{{ $bCount > 0 ? $bCount : '' }}</span>
                        </a>
                        @endif
                        @if($pbMay('admin.inquiries.index'))
                        <a href="{{ route('admin.inquiries.index') }}" data-badge-key="inquiries" data-parent-badge-id="badgeResTotal" class="sb-sub-item {{ request()->routeIs('admin.inquiries.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Guest Inquiries
                            @php $iCount = $adminBadgeCounts['inquiries'] ?? 0; @endphp
                            <span class="sb-menu-badge sb-badge-warning ms-auto {{ $iCount > 0 ? '' : 'd-none' }}" id="badgeAdminInquiries" data-count="{{ $iCount }}" style="{{ $iCount > 0 ? '' : 'display: none !important;' }}">{{ $iCount > 0 ? $iCount : '' }}</span>
                        </a>
                        @endif
                        @if($pbMay('admin.reviews.index'))
                        <a href="{{ route('admin.reviews.index') }}" data-badge-key="reviews" data-parent-badge-id="badgeResTotal" class="sb-sub-item {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Guest Reviews
                            @php $rCount = $adminBadgeCounts['reviews'] ?? 0; @endphp
                            <span class="sb-menu-badge sb-badge-info ms-auto {{ $rCount > 0 ? '' : 'd-none' }}" id="badgeAdminReviews" data-count="{{ $rCount }}" style="{{ $rCount > 0 ? '' : 'display: none !important;' }}">{{ $rCount > 0 ? $rCount : '' }}</span>
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- 2. Hotels & Resorts --}}
            @php 
                $isPropertiesActive = request()->routeIs('admin.properties.*', 'admin.rooms.availability*'); 
                $hotelsTotalBadge = $adminBadgeCounts['hotels_total'] ?? 0;
            @endphp
            @if($pbMayAny(['admin.properties.index', 'admin.rooms.availability', 'admin.properties.create']))
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isPropertiesActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuProperties" aria-expanded="{{ $isPropertiesActive ? 'true' : 'false' }}" data-label="Hotels &amp; Resorts">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-hotel" style="width:16px;text-align:center;"></i> <span>Hotels &amp; Resorts</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <span class="sb-menu-badge sb-badge-warning sb-badge-pulse {{ $hotelsTotalBadge > 0 ? '' : 'd-none' }}" id="badgeHotelsTotal" data-count="{{ $hotelsTotalBadge }}" style="{{ $hotelsTotalBadge > 0 ? '' : 'display: none !important;' }}">{{ $hotelsTotalBadge > 0 ? $hotelsTotalBadge : '' }}</span>
                        <i class="fa-solid fa-chevron-right chevron-icon"></i>
                    </div>
                </button>
                <div class="collapse {{ $isPropertiesActive ? 'show' : '' }}" id="menuProperties">
                    <div class="sb-sub-menu">
                        @if($pbMay('admin.properties.index'))
                        <a href="{{ route('admin.properties.index') }}" data-badge-key="properties" data-parent-badge-id="badgeHotelsTotal" class="sb-sub-item {{ request()->routeIs('admin.properties.index') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> All Hotels &amp; Resorts
                            @php $pCount = $adminBadgeCounts['pending_properties'] ?? 0; @endphp
                            <span class="sb-menu-badge sb-badge-warning ms-auto {{ $pCount > 0 ? '' : 'd-none' }}" id="badgeAdminPendingProps" data-count="{{ $pCount }}" style="{{ $pCount > 0 ? '' : 'display: none !important;' }}">{{ $pCount > 0 ? $pCount : '' }}</span>
                        </a>
                        @endif
                        @if($pbMay('admin.rooms.availability'))
                        <a href="{{ route('admin.rooms.availability') }}" class="sb-sub-item {{ request()->routeIs('admin.rooms.availability*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Extranet Room Calendar
                        </a>
                        @endif
                        @if($pbMay('admin.properties.create'))
                        <a href="{{ route('admin.properties.create') }}" class="sb-sub-item {{ request()->routeIs('admin.properties.create') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> + Add Hotel / Resort
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- 3. Marketing & Sales --}}
            @php $isMarketingActive = request()->routeIs('admin.promotions.*', 'admin.packages.*', 'admin.deals.*', 'admin.coupons.*', 'admin.transfers.*', 'admin.price-alerts.*', 'admin.search-insights.*'); @endphp
            @if($pbMayAny(['admin.promotions.index', 'admin.packages.index', 'admin.deals.index', 'admin.coupons.index', 'admin.transfers.index', 'admin.price-alerts.index', 'admin.search-insights.index']))
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isMarketingActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuMarketing" aria-expanded="{{ $isMarketingActive ? 'true' : 'false' }}" data-label="Marketing">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-bullhorn" style="width:16px;text-align:center;"></i> <span>Marketing</span>
                    </div>
                    <i class="fa-solid fa-chevron-right chevron-icon"></i>
                </button>
                <div class="collapse {{ $isMarketingActive ? 'show' : '' }}" id="menuMarketing">
                    <div class="sb-sub-menu">
                        @if($pbMay('admin.promotions.index'))
                        <a href="{{ route('admin.promotions.index') }}" class="sb-sub-item {{ request()->routeIs('admin.promotions.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Promotions Manager
                        </a>
                        @endif
                        @if($pbMay('admin.packages.index'))
                        <a href="{{ route('admin.packages.index') }}" class="sb-sub-item {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Tour Packages
                        </a>
                        @endif
                        @if($pbMay('admin.deals.index'))
                        <a href="{{ route('admin.deals.index') }}" class="sb-sub-item {{ request()->routeIs('admin.deals.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Deals &amp; Offers
                        </a>
                        @endif
                        @if($pbMay('admin.coupons.index'))
                        <a href="{{ route('admin.coupons.index') }}" class="sb-sub-item {{ request()->routeIs('admin.coupons.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Promo Coupons
                        </a>
                        @endif
                        @if($pbMay('admin.transfers.index'))
                        <a href="{{ route('admin.transfers.index') }}" class="sb-sub-item {{ request()->routeIs('admin.transfers.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Airport Transfers
                        </a>
                        @endif
                        @if($pbMay('admin.price-alerts.index'))
                        <a href="{{ route('admin.price-alerts.index') }}" class="sb-sub-item {{ request()->routeIs('admin.price-alerts.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Guest Price Alerts
                        </a>
                        @endif
                        @if($pbMay('admin.search-insights.index'))
                        <a href="{{ route('admin.search-insights.index') }}" class="sb-sub-item {{ request()->routeIs('admin.search-insights.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Search Insights
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- Trip Board --}}
            @php
                $isTripsActive = request()->routeIs('admin.trips.*');
                $tripsWaiting  = $pbMay('admin.trips.list') ? \App\Models\TripPost::where('status', 'pending')->where('departs_at', '>', now())->count() : 0;
                $tripsRefunds  = $pbMay('admin.trips.payments') ? \App\Models\TripPayment::whereIn('status', ['refund_due', 'review'])->count() : 0;
                $tripsPayouts  = $pbMay('admin.trips.payouts') ? \App\Models\TripPayout::where('status', 'pending')->count() : 0;
                $tripsReports  = $pbMay('admin.trips.feedback') ? \App\Models\TripReport::where('status', 'open')->count() : 0;
                $tripsTotal    = $tripsWaiting + $tripsRefunds + $tripsPayouts + $tripsReports;
            @endphp
            @if($pbMayAny(['admin.trips.index', 'admin.trips.list', 'admin.trips.bookings', 'admin.trips.payments', 'admin.trips.payouts', 'admin.trips.organizers', 'admin.trips.feedback', 'admin.trips.slides', 'admin.trips.settings']))
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isTripsActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuTrips" aria-expanded="{{ $isTripsActive ? 'true' : 'false' }}" data-label="Trip Board">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-route" style="width:16px;text-align:center;"></i> <span>Trip Board</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        @if($tripsTotal > 0)<span class="sb-menu-badge sb-badge-danger">{{ $tripsTotal }}</span>@endif
                        <i class="fa-solid fa-chevron-right chevron-icon"></i>
                    </div>
                </button>
                <div class="collapse {{ $isTripsActive ? 'show' : '' }}" id="menuTrips">
                    <div class="sb-sub-menu">
                        @php $tripsTab = request()->routeIs('admin.trips.list') ? (string) request()->query('tab', 'waiting') : null; @endphp
                        @foreach([
                            ['index', null, 'Dashboard', 0], ['list', 'waiting', 'Waiting Approval', $tripsWaiting], ['list', 'open', 'Open Trips', 0], ['list', 'sold_out', 'Sold Out', 0],
                            ['list', 'boosted', 'Boosted Trips', 0], ['list', 'hidden', 'Hidden Trips', 0], ['list', 'completed', 'Completed Trips', 0], ['list', 'all', 'All Trips', 0],
                            ['bookings', null, 'Seat Bookings', 0], ['payments', null, 'Payments & Refunds', $tripsRefunds], ['payouts', null, 'Organizer Payouts', $tripsPayouts],
                            ['organizers', null, 'Organizers & Commission', 0], ['feedback', null, 'Reports & Reviews', $tripsReports], ['slides', null, 'Slides', 0], ['settings', null, 'Trip Settings', 0],
                        ] as [$tripRoute, $tripTab, $tripLabel, $tripCount])
                            @continue(! $pbMay('admin.trips.' . $tripRoute))
                            <a href="{{ route('admin.trips.' . $tripRoute, array_filter(['tab' => $tripTab])) }}" class="sb-sub-item {{ request()->routeIs('admin.trips.' . $tripRoute) && $tripTab === $tripsTab ? 'active' : '' }}">
                                <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> {{ $tripLabel }}
                                @if($tripCount > 0)<span class="sb-menu-badge sb-badge-danger ms-auto">{{ $tripCount }}</span>@endif
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            {{-- 4. Accounts & Finance --}}
            @php 
                $isFinanceActive = request()->routeIs('admin.accounts.*', 'admin.payouts.*', 'admin.transactions.*'); 
                $finTotalBadge = $adminBadgeCounts['finance_total'] ?? 0;
            @endphp
            @if($pbMayAny(['admin.accounts.index', 'admin.accounts.ledger', 'admin.accounts.vendor-statements', 'admin.transactions.index', 'admin.payouts.index']))
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isFinanceActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuFinance" aria-expanded="{{ $isFinanceActive ? 'true' : 'false' }}" data-label="Accounts &amp; Finance">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-scale-balanced" style="width:16px;text-align:center;"></i> <span>Accounts &amp; Finance</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <span class="sb-menu-badge sb-badge-danger sb-badge-pulse {{ $finTotalBadge > 0 ? '' : 'd-none' }}" id="badgeFinanceTotal" data-count="{{ $finTotalBadge }}" style="{{ $finTotalBadge > 0 ? '' : 'display: none !important;' }}">{{ $finTotalBadge > 0 ? $finTotalBadge : '' }}</span>
                        <i class="fa-solid fa-chevron-right chevron-icon"></i>
                    </div>
                </button>
                <div class="collapse {{ $isFinanceActive ? 'show' : '' }}" id="menuFinance">
                    <div class="sb-sub-menu">
                        @if($pbMay('admin.accounts.index'))
                        <a href="{{ route('admin.accounts.index') }}" class="sb-sub-item {{ request()->routeIs('admin.accounts.index') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Financial Overview
                        </a>
                        @endif
                        @if($pbMay('admin.accounts.ledger'))
                        <a href="{{ route('admin.accounts.ledger') }}" class="sb-sub-item {{ request()->routeIs('admin.accounts.ledger') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> General Ledger (Audit)
                        </a>
                        @endif
                        @if($pbMay('admin.accounts.vendor-statements'))
                        <a href="{{ route('admin.accounts.vendor-statements') }}" class="sb-sub-item {{ request()->routeIs('admin.accounts.vendor-statements') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Vendor Settlements
                        </a>
                        @endif
                        @if($pbMay('admin.transactions.index'))
                        <a href="{{ route('admin.transactions.index') }}" class="sb-sub-item {{ request()->routeIs('admin.transactions.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Payment Transactions
                        </a>
                        @endif
                        @if($pbMay('admin.payouts.index'))
                        <a href="{{ route('admin.payouts.index') }}" data-badge-key="payouts" data-parent-badge-id="badgeFinanceTotal" class="sb-sub-item {{ request()->routeIs('admin.payouts.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Payout Approvals
                            @php $payCount = $adminBadgeCounts['pending_payouts'] ?? 0; @endphp
                            <span class="sb-menu-badge sb-badge-danger ms-auto {{ $payCount > 0 ? '' : 'd-none' }}" id="badgeAdminPendingPayouts" data-count="{{ $payCount }}" style="{{ $payCount > 0 ? '' : 'display: none !important;' }}">{{ $payCount > 0 ? $payCount : '' }}</span>
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- 5. Users & Vendors --}}
            @php $isAccountsActive = request()->routeIs('admin.users.*', 'admin.tenants.*', 'admin.subscriptions.*'); @endphp
            @if($pbMayAny(['admin.users.index', 'admin.tenants.index', 'admin.subscriptions.index']))
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isAccountsActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuAccounts" aria-expanded="{{ $isAccountsActive ? 'true' : 'false' }}" data-label="Users &amp; Vendors">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-users-gear" style="width:16px;text-align:center;"></i> <span>Users &amp; Vendors</span>
                    </div>
                    <i class="fa-solid fa-chevron-right chevron-icon"></i>
                </button>
                <div class="collapse {{ $isAccountsActive ? 'show' : '' }}" id="menuAccounts">
                    <div class="sb-sub-menu">
                        @if($pbMay('admin.users.index'))
                        <a href="{{ route('admin.users.index') }}" class="sb-sub-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> User Directory
                        </a>
                        @endif
                        @if($pbMay('admin.tenants.index'))
                        <a href="{{ route('admin.tenants.index') }}" class="sb-sub-item {{ request()->routeIs('admin.tenants.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Vendor Tenants
                        </a>
                        @endif
                        @if($pbMay('admin.subscriptions.index'))
                        <a href="{{ route('admin.subscriptions.index') }}" class="sb-sub-item {{ request()->routeIs('admin.subscriptions.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Partner Plan Requests
                            @php $pbPendingPlans = \App\Models\VendorSubscription::where('status', 'pending')->count(); @endphp
                            @if($pbPendingPlans > 0)<span class="sb-menu-badge sb-badge-warning ms-auto">{{ $pbPendingPlans }}</span>@endif
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- Hotel PMS: accounts, plans, use and money of the hotels' own system --}}
            @if(auth()->user()?->isSuperAdmin())
            @php
                $isPmsActive = request()->routeIs('admin.pms.*');
                $pbPmsLocked = \App\Models\PmsHotel::locked()->count();
            @endphp
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isPmsActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuPms" aria-expanded="{{ $isPmsActive ? 'true' : 'false' }}" data-label="Hotel PMS">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-bell-concierge" style="width:16px;text-align:center;"></i> <span>Hotel PMS</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        @if($pbPmsLocked > 0)<span class="sb-menu-badge sb-badge-warning" title="Locked hotels">{{ $pbPmsLocked }}</span>@endif
                        <i class="fa-solid fa-chevron-right chevron-icon"></i>
                    </div>
                </button>
                <div class="collapse {{ $isPmsActive ? 'show' : '' }}" id="menuPms">
                    <div class="sb-sub-menu">
                        @foreach([
                            ['Overview', route('admin.pms.overview'), request()->routeIs('admin.pms.overview')],
                            ['Hotel PMS Accounts', route('admin.pms.index'), request()->routeIs('admin.pms.index', 'admin.pms.show', 'admin.pms.edit') && ! in_array(request('state'), ['ending', 'locked'], true)],
                            ['Ending or Locked', route('admin.pms.index', ['state' => 'ending']), request()->routeIs('admin.pms.index') && in_array(request('state'), ['ending', 'locked'], true)],
                            ['Open New Account', route('admin.pms.create'), request()->routeIs('admin.pms.create')],
                            ['PMS Payments', route('admin.pms.payments'), request()->routeIs('admin.pms.payments')],
                            ['Packages & Settings', route('admin.pms.settings'), request()->routeIs('admin.pms.settings', 'admin.pms.packages.*')],
                        ] as [$pmsLabel, $pmsUrl, $pmsOn])
                        <a href="{{ $pmsUrl }}" class="sb-sub-item {{ $pmsOn ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> {{ $pmsLabel }}
                        </a>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            {{-- Staff & HR: Prime Booking's own people --}}
            @php $isStaffActive = request()->routeIs('admin.staff.*', 'admin.staff-*'); @endphp
            @if($pbMayAny(['admin.staff.index', 'admin.staff-roles.index', 'admin.staff-departments.index', 'admin.staff-attendance.index', 'admin.staff-leave.index', 'admin.staff-payroll.index']))
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isStaffActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuStaff" aria-expanded="{{ $isStaffActive ? 'true' : 'false' }}" data-label="Staff &amp; HR">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-id-badge" style="width:16px;text-align:center;"></i> <span>Staff &amp; HR</span>
                    </div>
                    @php $pbWaitingLeave = $adminBadgeCounts['waiting_leave'] ?? 0; @endphp
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <span class="sb-menu-badge sb-badge-warning {{ $pbWaitingLeave > 0 ? '' : 'd-none' }}" id="badgeStaffTotal" data-count="{{ $pbWaitingLeave }}" style="{{ $pbWaitingLeave > 0 ? '' : 'display: none !important;' }}">{{ $pbWaitingLeave > 0 ? $pbWaitingLeave : '' }}</span>
                        <i class="fa-solid fa-chevron-right chevron-icon"></i>
                    </div>
                </button>
                <div class="collapse {{ $isStaffActive ? 'show' : '' }}" id="menuStaff">
                    <div class="sb-sub-menu">
                        @foreach([
                            ['admin.staff.index', ['admin.staff.*'], 'All Staff'],
                            ['admin.staff-roles.index', ['admin.staff-roles.*'], 'Roles & Permissions'],
                            ['admin.staff-departments.index', ['admin.staff-departments.*'], 'Departments'],
                            ['admin.staff-attendance.index', ['admin.staff-attendance.*'], 'Attendance'],
                            ['admin.staff-leave.index', ['admin.staff-leave.*'], 'Leave & Holidays'],
                            ['admin.staff-payroll.index', ['admin.staff-payroll.*'], 'Payroll & Salary'],
                        ] as [$pbRoute, $pbActive, $pbLabel])
                            @if($pbMay($pbRoute))
                            <a href="{{ route($pbRoute) }}" class="sb-sub-item {{ request()->routeIs($pbActive) ? 'active' : '' }}">
                                <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> {{ $pbLabel }}
                                @if($pbRoute === 'admin.staff-leave.index')<span class="sb-menu-badge sb-badge-warning ms-auto {{ $pbWaitingLeave > 0 ? '' : 'd-none' }}" id="badgeAdminLeave" data-count="{{ $pbWaitingLeave }}" style="{{ $pbWaitingLeave > 0 ? '' : 'display: none !important;' }}">{{ $pbWaitingLeave > 0 ? $pbWaitingLeave : '' }}</span>@endif
                            </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            {{-- 6. VIP & Loyalty Rewards --}}
            @php $isPortalsActive = request()->routeIs('admin.vip.*', 'admin.rewards.*', 'admin.reward-partners.*'); @endphp
            @if($pbMayAny(['admin.vip.settings', 'admin.vip.members', 'admin.rewards.index', 'admin.reward-partners.index']))
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isPortalsActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuUserPortals" aria-expanded="{{ $isPortalsActive ? 'true' : 'false' }}" data-label="VIP &amp; Loyalty">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-crown" style="width:16px;text-align:center;"></i> <span>VIP &amp; Loyalty</span>
                    </div>
                    <i class="fa-solid fa-chevron-right chevron-icon"></i>
                </button>
                <div class="collapse {{ $isPortalsActive ? 'show' : '' }}" id="menuUserPortals">
                    <div class="sb-sub-menu">
                        @if($pbMay('admin.vip.settings'))
                        <a href="{{ route('admin.vip.settings') }}" class="sb-sub-item {{ request()->routeIs('admin.vip.settings') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> PrimeVIP Tier Rules
                        </a>
                        @endif
                        @if($pbMay('admin.vip.members'))
                        <a href="{{ route('admin.vip.members') }}" class="sb-sub-item {{ request()->routeIs('admin.vip.members') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> PrimeVIP Members
                        </a>
                        @endif
                        @if($pbMay('admin.rewards.index'))
                        <a href="{{ route('admin.rewards.index') }}" class="sb-sub-item {{ request()->routeIs('admin.rewards.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Rewards Engine
                        </a>
                        @endif
                        @if($pbMay('admin.reward-partners.index'))
                        <a href="{{ route('admin.reward-partners.index') }}" class="sb-sub-item {{ request()->routeIs('admin.reward-partners.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Reward Partners
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- 7. Website CMS & Content --}}
            @php $isCMSActive = request()->routeIs('admin.cms.*', 'admin.content.hero', 'admin.destinations.*', 'admin.catalog.*'); @endphp
            @if($pbMayAny(['admin.cms.index', 'admin.content.hero', 'admin.destinations.index', 'admin.catalog.index', 'admin.blog.index']))
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isCMSActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuCMS" aria-expanded="{{ $isCMSActive ? 'true' : 'false' }}" data-label="CMS &amp; Content">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-file-lines" style="width:16px;text-align:center;"></i> <span>CMS &amp; Content</span>
                    </div>
                    <i class="fa-solid fa-chevron-right chevron-icon"></i>
                </button>
                <div class="collapse {{ $isCMSActive ? 'show' : '' }}" id="menuCMS">
                    <div class="sb-sub-menu">
                        @if($pbMay('admin.cms.index'))
                        <a href="{{ route('admin.cms.index') }}" class="sb-sub-item {{ request()->routeIs('admin.cms.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Web Pages
                        </a>
                        @endif
                        @if($pbMay('admin.content.hero'))
                        <a href="{{ route('admin.content.hero') }}" class="sb-sub-item {{ request()->routeIs('admin.content.hero') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Hero Slider
                        </a>
                        @endif
                        @if($pbMay('admin.destinations.index'))
                        <a href="{{ route('admin.destinations.index') }}" class="sb-sub-item {{ request()->routeIs('admin.destinations.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Destinations
                        </a>
                        @endif
                        @if($pbMay('admin.catalog.index'))
                        <a href="{{ route('admin.catalog.index') }}" class="sb-sub-item {{ request()->routeIs('admin.catalog.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Listing options
                        </a>
                        @endif
                        @if($pbMay('admin.blog.index'))
                        <a href="{{ route('admin.blog.index') }}" class="sb-sub-item {{ request()->routeIs('admin.blog.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Travel Blog &amp; Stories
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- 8. Customer Support & Tickets --}}
            @php 
                $isSupportActive = request()->routeIs('admin.support.*', 'admin.inquiries.*'); 
                $supportTotalBadge = $adminBadgeCounts['support_total'] ?? 0;
            @endphp
            @if($pbMayAny(['admin.support.index', 'admin.inquiries.index']))
            <div class="sb-nav-group">
                <button class="sb-nav-toggle {{ $isSupportActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menuSupport" aria-expanded="{{ $isSupportActive ? 'true' : 'false' }}" data-label="Helpdesk &amp; Support">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-headset" style="width:16px;text-align:center;"></i> <span>Helpdesk &amp; Support</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <span class="sb-menu-badge sb-badge-danger sb-badge-pulse {{ $supportTotalBadge > 0 ? '' : 'd-none' }}" id="badgeSupportTotal" data-count="{{ $supportTotalBadge }}" style="{{ $supportTotalBadge > 0 ? '' : 'display: none !important;' }}">{{ $supportTotalBadge > 0 ? $supportTotalBadge : '' }}</span>
                        <i class="fa-solid fa-chevron-right chevron-icon"></i>
                    </div>
                </button>
                <div class="collapse {{ $isSupportActive ? 'show' : '' }}" id="menuSupport">
                    <div class="sb-sub-menu">
                        @if($pbMay('admin.support.index'))
                        <a href="{{ route('admin.support.index') }}" data-badge-key="tickets" data-parent-badge-id="badgeSupportTotal" class="sb-sub-item {{ request()->routeIs('admin.support.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Support Tickets
                            @php $tCount = $adminBadgeCounts['open_tickets'] ?? 0; @endphp
                            <span class="sb-menu-badge sb-badge-danger ms-auto {{ $tCount > 0 ? '' : 'd-none' }}" id="badgeAdminOpenTickets" data-count="{{ $tCount }}" style="{{ $tCount > 0 ? '' : 'display: none !important;' }}">{{ $tCount > 0 ? $tCount : '' }}</span>
                        </a>
                        @endif
                        @if($pbMay('admin.inquiries.index'))
                        <a href="{{ route('admin.inquiries.index') }}" data-badge-key="inquiries" data-parent-badge-id="badgeSupportTotal" class="sb-sub-item {{ request()->routeIs('admin.inquiries.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dot me-1" style="font-size:8px;"></i> Guest Inquiries
                            @php $inqCount2 = $adminBadgeCounts['inquiries'] ?? 0; @endphp
                            <span class="sb-menu-badge sb-badge-warning ms-auto {{ $inqCount2 > 0 ? '' : 'd-none' }}" id="badgeAdminInquiries2" data-count="{{ $inqCount2 }}" style="{{ $inqCount2 > 0 ? '' : 'display: none !important;' }}">{{ $inqCount2 > 0 ? $inqCount2 : '' }}</span>
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            @if($pbMayAny(['admin.settings.index', 'admin.email-templates.index', 'admin.activity.index', 'admin.system.health']))
            <div class="sb-section-header">System</div>
            @endif
            @if($pbMay('admin.settings.index'))
            <a href="{{ route('admin.settings.index') }}" class="sb-nav-item {{ request()->routeIs('admin.settings.*', 'admin.site-settings.*') ? 'active' : '' }}" data-label="Settings">
                <i class="fa-solid fa-gear"></i> <span>Settings</span>
            </a>
            @endif
            @if($pbMay('admin.email-templates.index'))
            <a href="{{ route('admin.email-templates.index') }}" class="sb-nav-item {{ request()->routeIs('admin.email-templates.*') ? 'active' : '' }}" data-label="Email Templates">
                <i class="fa-solid fa-envelope-open-text"></i> <span>Email Templates</span>
            </a>
            @endif
            @if($pbMay('admin.activity.index'))
            <a href="{{ route('admin.activity.index') }}" class="sb-nav-item {{ request()->routeIs('admin.activity.*') ? 'active' : '' }}" data-label="Audit Logs">
                <i class="fa-solid fa-shield-halved"></i> <span>Activity Audit Logs</span>
            </a>
            @endif
            @if(auth()->user()?->isSuperAdmin())
            @if($pbMay('admin.gateways.index'))
            <a href="{{ route('admin.gateways.index') }}" class="sb-nav-item {{ request()->routeIs('admin.gateways.*') ? 'active' : '' }}" data-label="Payment Gateways">
                <i class="fa-solid fa-credit-card"></i> <span>Payment Gateways</span>
            </a>
            @endif
            @if($pbMay('admin.banned-ips.index'))
            <a href="{{ route('admin.banned-ips.index') }}" class="sb-nav-item {{ request()->routeIs('admin.banned-ips.*') ? 'active' : '' }}" data-label="Blocked IPs">
                <i class="fa-solid fa-ban"></i> <span>Blocked IP Addresses</span>
            </a>
            @endif
            @endif
            @if($pbMay('admin.system.health'))
            <a href="{{ route('admin.system.health') }}" class="sb-nav-item {{ request()->routeIs('admin.system.health') ? 'active' : '' }}" data-label="System Health">
                <i class="fa-solid fa-heart-pulse"></i> <span>System Health</span>
            </a>
            @endif

            <div class="sb-section-header">Live Site</div>
            <a href="{{ route('home') }}" target="_blank" class="sb-nav-item" style="color: rgba(80,210,255,0.8);" data-label="Public Website">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> <span>Public Website</span>
            </a>

        </nav>

    </aside>

    <!-- =====================================================
         MAIN CONTENT
         ===================================================== -->
    <div id="stockiflyContent">
        @include('partials.impersonation-banner')

        <!-- Top Header Bar -->
        <header class="admin-topbar">
            <div class="admin-topbar-left">
                <button class="btn-mobile-toggle" onclick="toggleSidebar()">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <span class="engine-badge d-none d-xl-inline-flex"><span class="pulse-dot"></span> PRIME BOOKING ENGINE v1.0</span>
                
                <!-- Topbar Search Bar (Sleek Compact 230px) -->
                @if($pbMay('admin.properties.index'))
                <form action="{{ route('admin.properties.index') }}" method="GET" class="d-none d-md-flex align-items-center position-relative m-0 ms-2" style="width: 230px;">
                    <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,0.45); font-size: 12px; pointer-events: none; z-index: 5;"></i>
                    <input type="text" name="q" class="form-control topbar-global-search-input" placeholder="Search..." value="{{ request('q') }}">
                </form>
                @endif
            </div>

            <div class="pb-ticker" data-pb-ticker>
                <button type="button" class="pb-ticker-bar" aria-haspopup="true" aria-expanded="false" title="Latest activity"><span class="pb-ticker-live"><i></i>LIVE</span><span class="pb-ticker-line"></span></button>
                <div class="pb-ticker-panel" role="menu"></div>
            </div>

            <div class="admin-topbar-right">
                @include('partials.panel-lang-toggle', ['class' => 'me-2'])
                <div class="dropdown me-2">
                    <button class="btn position-relative p-2" style="border-radius:4px !important; border:1px solid rgba(255,255,255,0.15); background:rgba(255,255,255,0.08); height:34px; width:34px; display:flex; align-items:center; justify-content:center;" type="button" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-bell" style="font-size:14px; color:#ffffff;"></i>
                        @php
                            $pendingPropertiesCount = $pbMay('admin.properties.index') ? \App\Models\Property::where('status', 'pending')->count() : 0;
                            $pendingPayoutsCount = $pbMay('admin.payouts.index') ? \App\Models\Payout::where('status', 'pending')->count() : 0;
                            $totalAlerts = $pendingPropertiesCount + $pendingPayoutsCount;
                        @endphp
                        @if($totalAlerts > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:9.5px; padding:3px 6px;">
                                {{ $totalAlerts }}
                            </span>
                        @endif
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1" style="min-width:240px; border-radius:4px !important; font-size:12px;">
                        <li class="dropdown-header fw-bold text-dark py-1">System Action Center</li>
                        <li><hr class="dropdown-divider my-1"></li>
                        @if($pbMay('admin.properties.index'))
                        <li>
                            <a href="{{ route('admin.properties.index') }}?status=pending" class="dropdown-item py-1.5 d-flex align-items-center justify-content-between">
                                <span><i class="fa-solid fa-hotel me-1 text-warning"></i> Pending Properties</span>
                                <span class="badge bg-warning text-dark">{{ $pendingPropertiesCount }}</span>
                            </a>
                        </li>
                        @endif
                        @if($pbMay('admin.payouts.index'))
                        <li>
                            <a href="{{ route('admin.payouts.index') }}" class="dropdown-item py-1.5 d-flex align-items-center justify-content-between">
                                <span><i class="fa-solid fa-wallet me-1 text-primary"></i> Pending Payouts</span>
                                <span class="badge bg-primary">{{ $pendingPayoutsCount }}</span>
                            </a>
                        </li>
                        @endif
                    </ul>
                </div>

                <div
                    style="display:flex; align-items:center; gap:8px; padding-right:12px; border-right:1px solid rgba(255,255,255,0.12);">
                    @php $adminAvatar = auth()->user()?->avatar ?: null; @endphp
                    <img src="{{ $adminAvatar ?: ('https://ui-avatars.com/api/?name=' . urlencode(auth()->user()?->name ?? 'Admin') . '&background=1890ff&color=fff&size=64') }}"
                        class="topbar-avatar" alt="Admin"
                        onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode(auth()->user()?->name ?? 'Admin') }}&background=1890ff&color=fff&size=64'">
                    {{-- Name links to account security (two-step sign-in); looks unchanged. --}}
                    <a href="{{ route('two-factor.settings') }}" class="d-none d-sm-block" style="color:inherit;text-decoration:none;" title="Account security: two-step sign-in">
                        <span class="topbar-user-name">{{ auth()->user()?->name ?? 'Administrator' }}</span>
                        <span class="topbar-user-role">{{ (auth()->user()?->role ?? 'admin') === 'super_admin' ? 'Super Administrator' : ($pbStaff ? ($pbStaff->role?->name ?? 'Staff') : 'Administrator') }}</span>
                    </a>
                </div>
                <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn-signout">
                        <i class="fa-solid fa-right-from-bracket"></i> Sign Out
                    </button>
                </form>
            </div>
        </header>

        <div class="pb-ticker pb-ticker--strip" data-pb-ticker>
            <button type="button" class="pb-ticker-bar" aria-haspopup="true" aria-expanded="false" title="Latest activity"><span class="pb-ticker-live"><i></i>LIVE</span><span class="pb-ticker-line"></span></button>
            <div class="pb-ticker-panel" role="menu"></div>
        </div>


        <!-- Page Content -->
        <main style="flex: 1;">
            {{-- A refused action or a failed form must always be visible: pages that do not print it themselves get it here. --}}
            @php
                $pbPageContent = $__env->yieldContent('content');
                $pbFlashError  = session('error');
                $pbFormErrors  = isset($errors) ? $errors->all() : [];
                $pbShowError   = $pbFlashError && ! str_contains($pbPageContent, e($pbFlashError));
                $pbShowErrors  = $pbFormErrors !== [] && ! str_contains($pbPageContent, e($pbFormErrors[0]));
            @endphp
            @if($pbShowError || $pbShowErrors)
                <div class="alert alert-danger mb-0" role="alert" style="margin:12px 16px 0; border-radius:4px; font-size:13px;">
                    @if($pbShowError)
                        <div><i class="fa-solid fa-circle-exclamation me-1"></i> {{ $pbFlashError }}</div>
                    @endif
                    @if($pbShowErrors)
                        @foreach($pbFormErrors as $pbFormError)
                            <div><i class="fa-solid fa-circle-exclamation me-1"></i> {{ $pbFormError }}</div>
                        @endforeach
                    @endif
                </div>
            @endif
            {{-- The same for a success message: some pages (blog, e-mail templates, rewards) never printed it,
                 so a save gave no sign that it worked. --}}
            @php
                $pbFlashSuccess = session('success');
                $pbShowSuccess  = is_string($pbFlashSuccess) && $pbFlashSuccess !== '' && ! str_contains($pbPageContent, e($pbFlashSuccess));
            @endphp
            @if($pbShowSuccess)
                <div class="alert alert-success mb-0" role="status" style="margin:12px 16px 0; border-radius:4px; font-size:13px;">
                    <i class="fa-solid fa-circle-check me-1"></i> {{ $pbFlashSuccess }}
                </div>
            @endif
            {!! $pbPageContent !!}
        </main>
        @include('partials.staff-refused-actions')

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function toggleSidebar() {
            const sb = document.getElementById('stockiflySidebar');
            const bd = document.getElementById('sbBackdrop');
            sb.classList.toggle('show-mobile');
            bd.style.display = sb.classList.contains('show-mobile') ? 'block' : 'none';
        }

        // ── Desktop Sidebar Collapse ─────────────────────────────────────
        function collapseSidebar() {
            const sb = document.getElementById('stockiflySidebar');
            const content = document.getElementById('stockiflyContent');
            const icon = document.getElementById('collapseIcon');
            const isCollapsed = sb.classList.toggle('sb-collapsed');
            content.classList.toggle('sb-collapsed-content', isCollapsed);

            if (icon) {
                icon.className = isCollapsed
                    ? 'fa-solid fa-chevron-right'
                    : 'fa-solid fa-chevron-left';
            }

            // Collapse open Bootstrap accordion sub-menus when minimizing
            if (isCollapsed) {
                document.querySelectorAll('#stockiflySidebar .collapse.show').forEach(el => {
                    el.classList.remove('show');
                });
            }

            // Persist state in localStorage
            localStorage.setItem('sbCollapsed', isCollapsed ? '1' : '0');
        }

        // Restore sidebar collapse state on page load
        document.addEventListener('DOMContentLoaded', function () {
            if (localStorage.getItem('sbCollapsed') === '1') {
                const sb = document.getElementById('stockiflySidebar');
                const content = document.getElementById('stockiflyContent');
                const icon = document.getElementById('collapseIcon');
                sb.classList.add('sb-collapsed');
                content.classList.add('sb-collapsed-content');
                if (icon) icon.className = 'fa-solid fa-chevron-right';
            }
        });
    </script>

    {{-- ═══════════════════════════════════════════════════════════════
         GLOBAL SAAS TABLE TOOLBAR — Copy, XL, CSV, PDF, Print, SL, Select, Search
         ═══════════════════════════════════════════════════════════════ --}}
    <script>
    // ── Toast Notification Helper ────────────────────────────────────
    function showSaasToast(message, type = 'success') {
        let toastContainer = document.getElementById('saasToastContainer');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'saasToastContainer';
            toastContainer.style = 'position:fixed; bottom:24px; right:24px; z-index:9999; display:flex; flex-direction:column; gap:8px;';
            document.body.appendChild(toastContainer);
        }
        const toast = document.createElement('div');
        const bg = type === 'success' ? '#52c41a' : (type === 'info' ? '#1890ff' : '#ff4d4f');
        toast.style = `background:${bg}; color:#fff; padding:10px 18px; border-radius:4px; font-size:13px; font-weight:600; box-shadow:0 4px 12px rgba(0,0,0,0.15); display:flex; align-items:center; gap:8px; transition:all 0.2s ease; opacity:0; transform:translateY(10px);`;
        toast.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-check-circle' : 'fa-info-circle'}"></i> <span>${message}</span>`;
        toastContainer.appendChild(toast);
        setTimeout(() => { toast.style.opacity = '1'; toast.style.transform = 'translateY(0)'; }, 10);
        setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateY(10px)'; setTimeout(() => toast.remove(), 200); }, 3000);
    }

    // ── Shared export helpers ────────────────────────────────────────
    // Skip checkbox cells, hidden cells and the "Actions" column in every export.
    function saasSkipExportCell(col) {
        if (col.style.display === 'none') return true;
        if (col.classList.contains('th-checkbox') || col.classList.contains('td-checkbox')) return true;
        if (col.querySelector('.tbl-master-check, .tbl-row-check')) return true;
        const table = col.closest('table');
        const head = table && col.colSpan === 1 ? table.querySelectorAll('thead th')[col.cellIndex] : null;
        if (!head) return false;
        const headText = head.textContent.trim().toLowerCase();
        // in Bangla mode the header shows its translation (public/js/panel-i18n.js)
        return headText === 'actions' || (!!window.PBI18N && headText === PBI18N.t('Actions').toLowerCase());
    }

    function saasEscapeHtml(value) {
        return String(value).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
    }

    // navigator.clipboard only exists on HTTPS / localhost — fall back to execCommand elsewhere.
    function saasCopyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise((resolve, reject) => {
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.cssText = 'position:fixed; top:-1000px; left:-1000px; opacity:0;';
            document.body.appendChild(area);
            area.select();
            let ok = false;
            try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
            area.remove();
            ok ? resolve() : reject(new Error('copy failed'));
        });
    }

    // Table markup for the print window: visible rows only, no checkbox / action cells.
    function saasPrintableTable(table) {
        const clone = table.cloneNode(true);
        const srcRows = table.querySelectorAll('tr');
        const cloneRows = clone.querySelectorAll('tr');
        srcRows.forEach((row, r) => {
            const cloneRow = cloneRows[r];
            if (!cloneRow) return;
            if (row.style.display === 'none') { cloneRow.remove(); return; }
            Array.from(row.children).forEach((col, c) => {
                if (saasSkipExportCell(col) && cloneRow.children[c]) cloneRow.children[c].setAttribute('data-print-skip', '1');
            });
        });
        clone.querySelectorAll('[data-print-skip], script, form, .dropdown-menu').forEach(el => el.remove());
        return clone.outerHTML;
    }

    // ── Table-row dropdowns: fixed Popper strategy ───────────────────
    // .table-responsive scrolls (overflow-x:auto) and would clip an absolutely positioned
    // menu. Runs in the capture phase, before Bootstrap's delegated handler creates the
    // Dropdown instance, so it also covers rows inserted after page load.
    (function () {
        function prepareTableDropdown(e) {
            const toggle = e.target instanceof Element ? e.target.closest('[data-bs-toggle="dropdown"]') : null;
            if (!toggle || toggle.hasAttribute('data-bs-popper-config')) return;
            if (!toggle.closest('.table-responsive, .dataTables_wrapper, .action-gear-dropdown, .action-3dot-dropdown')) return;
            toggle.setAttribute('data-bs-popper-config', '{"strategy":"fixed"}');
        }
        document.addEventListener('click', prepareTableDropdown, true);
        document.addEventListener('keydown', prepareTableDropdown, true);
    })();

    // ── 1. COPY TO CLIPBOARD ─────────────────────────────────────────
    function copyTableToClipboard(tableId) {
        const table = document.getElementById(tableId);
        if (!table) return;
        let text = '';
        const rows = table.querySelectorAll('tr');
        rows.forEach(row => {
            if (row.style.display === 'none' || row.querySelector('td[colspan]:only-child')) return;
            const cols = row.querySelectorAll('th, td');
            let rowText = [];
            cols.forEach(col => {
                if (saasSkipExportCell(col)) return;
                rowText.push(col.innerText.replace(/\s+/g, ' ').trim());
            });
            if (rowText.length) text += rowText.join('\t') + '\n';
        });
        saasCopyText(text).then(() => {
            showSaasToast('Table data copied to clipboard!', 'success');
        }).catch(() => {
            showSaasToast('Failed to copy table data.', 'error');
        });
    }

    // ── 2. EXPORT EXCEL (XL) ──────────────────────────────────────────
    function exportTableExcel(tableId, filename) {
        const table = document.getElementById(tableId);
        if (!table) return;
        let html = '<meta charset="UTF-8"><table>';
        const rows = table.querySelectorAll('tr');
        rows.forEach(row => {
            if (row.style.display === 'none' || row.querySelector('td[colspan]:only-child')) return;
            html += '<tr>';
            const cols = row.querySelectorAll('th, td');
            cols.forEach(col => {
                if (saasSkipExportCell(col)) return;
                const tag = col.tagName.toLowerCase();
                html += `<${tag}>${saasEscapeHtml(col.innerText.trim())}</${tag}>`;
            });
            html += '</tr>';
        });
        html += '</table>';
        const blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filename + '_' + new Date().toISOString().slice(0, 10) + '.xls';
        link.click();
        showSaasToast('Excel report downloaded!', 'success');
    }

    // ── 3. EXPORT CSV ─────────────────────────────────────────────────
    function exportTableCSV(tableId, filename) {
        const table = document.getElementById(tableId);
        if (!table) return;
        let csv = [];
        const rows = table.querySelectorAll('tr');
        rows.forEach(row => {
            if (row.style.display === 'none' || row.querySelector('td[colspan]:only-child')) return;
            const cols = row.querySelectorAll('th, td');
            let rowData = [];
            cols.forEach(col => {
                if (saasSkipExportCell(col)) return;
                const cellText = col.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""');
                rowData.push('"' + cellText + '"');
            });
            if (rowData.length) csv.push(rowData.join(','));
        });
        const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filename + '_' + new Date().toISOString().slice(0, 10) + '.csv';
        link.click();
        showSaasToast('CSV report downloaded!', 'success');
    }

    // ── 4. EXPORT / PRINT PDF ─────────────────────────────────────────
    function exportTablePDF(tableId, filename) {
        printTable(tableId);
    }

    // ── 5. PRINT TABLE ────────────────────────────────────────────────
    function printTable(tableId) {
        const table = document.getElementById(tableId);
        if (!table) { window.print(); return; }
        const pageTitle = document.querySelector('.page-title')?.textContent?.trim() || 'Table Report';
        const printDate = new Date().toLocaleDateString('en-BD', { year: 'numeric', month: 'long', day: 'numeric' });

        const printWin = window.open('', '_blank', 'width=1050,height=700');
        if (!printWin) { showSaasToast('Pop-up blocked. Allow pop-ups to print or save as PDF.', 'error'); return; }
        printWin.document.write(`<!DOCTYPE html><html><head>
            <title>${pageTitle} — Print</title>
            <style>
                * { box-sizing: border-box; }
                body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #333; margin: 0; padding: 20px; }
                .print-header { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #1890ff; padding-bottom: 10px; margin-bottom: 16px; }
                .print-header h1 { font-size: 16px; font-weight: 700; color: #1890ff; margin: 0; }
                .print-header small { color: #8c8c8c; font-size: 11px; }
                table { width: 100%; border-collapse: collapse; }
                th { background: #1890ff; color: #fff; padding: 7px 10px; text-align: left; font-size: 11px; font-weight: 600; }
                td { padding: 6px 10px; border-bottom: 1px solid #f0f0f0; font-size: 11px; vertical-align: middle; }
                tr:nth-child(even) td { background: #fafafa; }
                .th-checkbox, .td-checkbox { display: none; }
                @media print { body { padding: 10px; } }
            </style>
        </head><body>
            <div class="print-header">
                <div>
                    <h1>${pageTitle}</h1>
                    <small>Generated: ${printDate} — PRIME BOOKING Admin</small>
                </div>
            </div>
            ${saasPrintableTable(table)}
            <script>window.onload = function(){ window.print(); window.close(); }<\/script>
        </body></html>`);
        printWin.document.close();
    }

    // ── 6. INSTANT TABLE SEARCH FILTER ────────────────────────────────
    function filterTableSearch(tableId, query) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const rows = table.querySelectorAll('tbody tr');
        const q = query.toLowerCase().trim();
        rows.forEach(row => {
            if (row.querySelector('td[colspan]')) return;
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(q) ? '' : 'none';
        });
    }

    // ── 7. TABLE MASTER SELECT ALL ROWS ──────────────────────────────
    function toggleAllRows(tableId, masterCheckbox) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const checkboxes = table.querySelectorAll('.tbl-row-check');
        checkboxes.forEach(cb => {
            cb.checked = masterCheckbox.checked;
            const row = cb.closest('tr');
            if (row) row.classList.toggle('row-selected', masterCheckbox.checked);
        });
    }

    function updateRowHighlight(checkbox) {
        const row = checkbox.closest('tr');
        if (row) row.classList.toggle('row-selected', checkbox.checked);
        const table = checkbox.closest('table');
        if (table) {
            const all = table.querySelectorAll('.tbl-row-check');
            const checked = table.querySelectorAll('.tbl-row-check:checked');
            const master = table.querySelector('.tbl-master-check');
            if (master) master.checked = all.length > 0 && all.length === checked.length;
        }
    }

    // ── 8. COLUMN VISIBILITY (GEAR POPUP) ────────────────────────────
    /**
     * "Select" button: adds (or removes) a checkbox column so rows can be picked,
     * with a header checkbox that selects every visible row.
     */
    function toggleSelectAll(tableId, btn) {
        var table = document.getElementById(tableId);
        if (!table) return;
        var on = !table.classList.contains('select-mode');
        table.classList.toggle('select-mode', on);
        if (btn) btn.classList.toggle('active', on);

        table.querySelectorAll('.row-select-cell').forEach(function (c) { c.remove(); });
        if (!on) return;

        var headRow = table.tHead && table.tHead.rows[0];
        if (headRow) {
            var th = document.createElement('th');
            th.className = 'row-select-cell';
            th.style.width = '36px';
            th.innerHTML = '<input type="checkbox" aria-label="Select all rows">';
            headRow.insertBefore(th, headRow.firstChild);
            th.querySelector('input').addEventListener('change', function (e) {
                table.querySelectorAll('tbody tr').forEach(function (tr) {
                    if (tr.style.display === 'none') return;
                    var cb = tr.querySelector('.row-select-cell input');
                    if (cb) cb.checked = e.target.checked;
                });
            });
        }
        Array.prototype.forEach.call(table.tBodies, function (tb) {
            Array.prototype.forEach.call(tb.rows, function (tr) {
                var td = document.createElement('td');
                td.className = 'row-select-cell';
                td.innerHTML = '<input type="checkbox" aria-label="Select row">';
                tr.insertBefore(td, tr.firstChild);
            });
        });
    }
    function toggleColVis(tableId, btn) {
        const dropId = 'colVisDropdown_' + tableId;
        const drop = document.getElementById(dropId);
        if (!drop) return;
        const isVisible = drop.style.display === 'block';
        document.querySelectorAll('.col-vis-dropdown').forEach(d => d.style.display = 'none');
        document.querySelectorAll('.btn-tbl-gear, .btn-tbl-col').forEach(b => b.classList.remove('active-col'));

        if (!isVisible) {
            const table = document.getElementById(tableId);
            if (!table) return;
            const headers = table.querySelectorAll('thead th');
            drop.innerHTML = '';
            headers.forEach((th, i) => {
                if (th.classList.contains('th-checkbox') || th.querySelector('.tbl-master-check')) return;
                let label = th.innerText.replace(/\n/g, ' ').replace('Actions', '').replace(window.PBI18N ? PBI18N.t('Actions') : 'Actions', '').trim() || 'Column ' + (i + 1);
                if (!label) return;
                const item = document.createElement('label');
                item.className = 'col-vis-item';
                const checked = th.style.display !== 'none';
                item.innerHTML = `<input type="checkbox" ${checked ? 'checked' : ''} onchange="toggleColumn('${tableId}', ${i}, this)"> ${label}`;
                drop.appendChild(item);
            });
            drop.style.display = 'block';
            btn.classList.add('active-col');
        }
    }

    function toggleColumn(tableId, colIndex, checkbox) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const display = checkbox.checked ? '' : 'none';
        table.querySelectorAll('tr').forEach(row => {
            const cells = Array.from(row.children);
            if (cells[colIndex]) cells[colIndex].style.display = display;
        });
    }

    // Close col-vis dropdown on outside click
    document.addEventListener('click', function(e) {
        if (!e.target.closest('[onclick*="toggleColVis"]') && !e.target.closest('.col-vis-dropdown')) {
            document.querySelectorAll('.col-vis-dropdown').forEach(d => d.style.display = 'none');
            document.querySelectorAll('.btn-tbl-gear, .btn-tbl-col').forEach(b => b.classList.remove('active-col'));
        }
    });

    // ── Live Real-Time Audio Bell Alert & System Notification Poller ──
    let lastCheckedTime = new Date().toISOString();
    
    function playBookingChime() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            
            // Oscillator 1: High Bell Note (880 Hz - A5)
            const osc1 = ctx.createOscillator();
            const gain1 = ctx.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(880, ctx.currentTime);
            gain1.gain.setValueAtTime(0.35, ctx.currentTime);
            gain1.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.8);
            osc1.connect(gain1);
            gain1.connect(ctx.destination);
            osc1.start();
            osc1.stop(ctx.currentTime + 0.8);

            // Oscillator 2: Crystal Harmonic Tone (1320 Hz - E6)
            const osc2 = ctx.createOscillator();
            const gain2 = ctx.createGain();
            osc2.type = 'triangle';
            osc2.frequency.setValueAtTime(1320, ctx.currentTime + 0.1);
            gain2.gain.setValueAtTime(0.25, ctx.currentTime + 0.1);
            gain2.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 1.2);
            osc2.connect(gain2);
            gain2.connect(ctx.destination);
            osc2.start(ctx.currentTime + 0.1);
            osc2.stop(ctx.currentTime + 1.2);
        } catch (e) {
            console.log('Audio chime info:', e);
        }
    }

    function updateSbBadge(id, count) {
        const el = document.getElementById(id);
        if (!el) return;
        const c = parseInt(count) || 0;
        if (c > 0) {
            el.textContent = c > 99 ? '99+' : c;
            el.style.display = 'inline-flex';
            el.classList.remove('d-none');
            el.setAttribute('data-count', c);
        } else {
            el.textContent = '';
            el.style.display = 'none';
            el.classList.add('d-none');
            el.setAttribute('data-count', '0');
        }
    }

    function dismissSidebarBadge(key, clickedLink) {
        if (!key) return;
        if (clickedLink) {
            const childBadge = clickedLink.querySelector('.sb-menu-badge');
            if (childBadge) {
                childBadge.textContent = '';
                childBadge.style.display = 'none';
                childBadge.classList.add('d-none');
                childBadge.setAttribute('data-count', '0');
            }
            const parentId = clickedLink.getAttribute('data-parent-badge-id');
            if (parentId) {
                const parentEl = document.getElementById(parentId);
                if (parentEl) {
                    const cur = parseInt(parentEl.getAttribute('data-count') || parentEl.textContent) || 0;
                    const next = Math.max(0, cur - 1);
                    updateSbBadge(parentId, next);
                }
            }
        }
        document.querySelectorAll(`[data-badge-key="${key}"] .sb-menu-badge`).forEach(b => {
            b.textContent = '';
            b.style.display = 'none';
            b.classList.add('d-none');
            b.setAttribute('data-count', '0');
        });

        // Call server to mark high-water mark timestamp
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
        try {
            fetch('{{ route("api.sidebar-badge.mark-seen") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ key: key }),
                keepalive: true
            }).catch(() => {});
        } catch (e) {}
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('#stockiflySidebar [data-badge-key]').forEach(function(item) {
            item.addEventListener('click', function() {
                const key = this.getAttribute('data-badge-key');
                dismissSidebarBadge(key, this);
            });
        });
    });


    // ── Live activity headline: one stored event at a time, like a news strip; a click opens the full list ──
    const pbTicker = { items: [], index: 0, timer: null, key: '' };
    const pbTickerEsc = (v) => String(v == null ? '' : v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const pbTickerSafeUrl = (u) => (typeof u === 'string' && (u.indexOf(location.origin + '/') === 0 || u.charAt(0) === '/')) ? u : '';
    function pbTickerShow(step) {
        const boxes = document.querySelectorAll('[data-pb-ticker]');
        if (!pbTicker.items.length) { boxes.forEach((b) => b.classList.remove('has-items')); return; }
        pbTicker.index = (pbTicker.index + step + pbTicker.items.length) % pbTicker.items.length;
        const it = pbTicker.items[pbTicker.index];
        boxes.forEach((box) => {
            box.classList.add('has-items');
            const line = box.querySelector('.pb-ticker-line');
            const old = line.querySelector('span:not(.is-out)');
            const next = document.createElement('span');
            next.className = 'is-in';
            next.innerHTML = '<i class="fa-solid ' + pbTickerEsc(it.icon) + '"></i><span class="pb-tk-text"><b>' + pbTickerEsc(it.who) + '</b> ' + pbTickerEsc(it.text) + (it.detail ? ' <span class="pb-tk-detail">· ' + pbTickerEsc(it.detail) + '</span>' : '') + '</span><span class="pb-tk-time">' + pbTickerEsc(it.time) + '</span>';
            line.appendChild(next);
            requestAnimationFrame(() => requestAnimationFrame(() => next.classList.remove('is-in')));
            if (old) { old.classList.add('is-out'); setTimeout(() => old.remove(), 500); }
        });
    }
    function pbTickerRender(items) {
        if (!Array.isArray(items)) return;
        const key = items.map((i) => i.at + '|' + i.who + '|' + i.text).join('~');
        pbTicker.items = items;
        const logUrl = @json($pbMay('admin.activity.index') ? route('admin.activity.index') : null);
        const rows = items.map((it) => {
            const url = pbTickerSafeUrl(it.url);
            const inner = '<span class="pb-tk-ico ' + pbTickerEsc(it.tone) + '"><i class="fa-solid ' + pbTickerEsc(it.icon) + '"></i></span><span class="pb-tk-body"><b>' + pbTickerEsc(it.who) + '</b> ' + pbTickerEsc(it.text) + (it.detail ? '<small>' + pbTickerEsc(it.detail) + '</small>' : '') + '</span><span class="pb-tk-when">' + pbTickerEsc(it.time) + '<small>' + pbTickerEsc(it.clock) + '</small></span>';
            return url ? '<a class="pb-ticker-row" href="' + pbTickerEsc(url) + '">' + inner + '</a>' : '<div class="pb-ticker-row">' + inner + '</div>';
        }).join('');
        document.querySelectorAll('[data-pb-ticker] .pb-ticker-panel').forEach((p) => {
            p.innerHTML = '<div class="pb-ticker-head"><span>Latest activity</span>' + (logUrl ? '<a href="' + pbTickerEsc(logUrl) + '">View all</a>' : '') + '</div>' + rows;
        });
        if (key !== pbTicker.key) { pbTicker.key = key; pbTicker.index = 0; pbTickerShow(0); }
        if (!pbTicker.timer) {
            pbTicker.timer = setInterval(() => {
                if (document.hidden || document.querySelector('[data-pb-ticker].is-open, [data-pb-ticker]:hover')) return;
                if (pbTicker.items.length > 1) pbTickerShow(1);
            }, 4500);
        }
    }
    document.addEventListener('click', (e) => {
        const bar = e.target.closest('.pb-ticker-bar');
        document.querySelectorAll('[data-pb-ticker]').forEach((box) => {
            const open = bar && box.contains(bar) && !box.classList.contains('is-open');
            if (!open && box.contains(e.target) && !bar) return;
            box.classList.toggle('is-open', !!open);
            box.querySelector('.pb-ticker-bar').setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') document.querySelectorAll('[data-pb-ticker].is-open').forEach((b) => b.classList.remove('is-open')); });
    document.addEventListener('DOMContentLoaded', checkLiveAlerts);

    function checkLiveAlerts() {
        fetch(`{{ route('admin.api.live-alerts') }}?last_checked=${encodeURIComponent(lastCheckedTime)}`)
            .then(res => res.json())
            .then(data => {
                if (data && data.status === 'success') {
                    lastCheckedTime = data.timestamp;
                    pbTickerRender(data.ticker);

                    // Update live sidebar badges
                    if (data.counts) {
                        updateSbBadge('badgeResTotal', data.counts.reservations_total);
                        updateSbBadge('badgeAdminBookings', data.counts.bookings);
                        updateSbBadge('badgeAdminInquiries', data.counts.inquiries);
                        updateSbBadge('badgeAdminReviews', data.counts.reviews);
                        updateSbBadge('badgeHotelsTotal', data.counts.hotels_total);
                        updateSbBadge('badgeAdminPendingProps', data.counts.pending_properties);
                        updateSbBadge('badgeFinanceTotal', data.counts.finance_total);
                        updateSbBadge('badgeAdminPendingPayouts', data.counts.pending_payouts);
                        updateSbBadge('badgeSupportTotal', data.counts.support_total);
                        updateSbBadge('badgeAdminOpenTickets', data.counts.open_tickets);
                        updateSbBadge('badgeAdminInquiries2', data.counts.inquiries);
                        updateSbBadge('badgeStaffTotal', data.counts.waiting_leave);
                        updateSbBadge('badgeAdminLeave', data.counts.waiting_leave);
                    }

                    // Trigger sound chime & visual toast if new reservation arrived
                    if (data.play_chime) {
                        playBookingChime();
                        if (data.latest_booking) {
                            showToast(`🔔 New Reservation #${data.latest_booking.ref} received from ${data.latest_booking.guest} (৳${data.latest_booking.amount})`);
                        }
                    }
                }
            })
            .catch(err => console.log('Poll check:', err));
    }

    // Poll every 25 seconds
    setInterval(checkLiveAlerts, 25000);

    // Universal auto-dismiss for success alerts after 3 seconds
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            document.querySelectorAll('.admin-alert.success, #adminWelcomeAlert').forEach(function(el) {
                el.style.transition = 'opacity 0.6s ease, transform 0.6s ease, max-height 0.6s ease';
                el.style.opacity = '0';
                el.style.transform = 'translateY(-10px)';
                setTimeout(function() {
                    el.style.display = 'none';
                }, 600);
            });
        }, 3000);
    });
    </script>

    @include('partials.prime_toast')

    <script src="{{ asset('js/pb-table-standard.js') }}?v={{ @filemtime(public_path('js/pb-table-standard.js')) }}"></script>
    <script src="{{ asset('js/panel-google-theme.js') }}?v={{ @filemtime(public_path('js/panel-google-theme.js')) }}"></script>
    {{-- A second click on Save while the first request is still running must not send the form again
         (it recorded payouts, ledger entries and bookings twice). Forms sent by script are left alone. --}}
    <script>
    (function () {
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.tagName !== 'FORM' || (form.getAttribute('method') || '').toLowerCase() !== 'post') return;
            if (e.defaultPrevented || form.target === '_blank') return;
            if (form.dataset.pbSubmitting === '1') { e.preventDefault(); return; }
            form.dataset.pbSubmitting = '1';
            setTimeout(function () { form.dataset.pbSubmitting = ''; }, 10000);
        });
        window.addEventListener('pageshow', function () {
            document.querySelectorAll('form[data-pb-submitting]').forEach(function (f) { f.dataset.pbSubmitting = ''; });
        });
    })();
    </script>
    @yield('scripts')
    @stack('scripts')
<script src="{{ asset('js/a11y-clickables.js') }}" defer></script>
</body>

</html>