@props(['title', 'heading' => null])
@php
    $user = auth()->user();
    $hotel = $user->hotel;
    $lists = fn (string $list) => ['lists.index', $list];
    $menu = [
        ['Dashboard', 'M3 12l9-8 9 8M5 10v10h14V10', 'dashboard.view', 'dashboard'],
        ['Front desk', 'M4 20V8l8-4 8 4v12M9 20v-6h6v6', 'reservations.view', [
            ['Arrivals & departures', 'reservations.view', 'desk'], ['Booking board', 'reservations.view', 'matrix'], ['Bookings', 'reservations.view', 'reservations'],
            ['Room status', 'reservations.view', 'rooms.status'], ['Guests', 'guests.view', 'guests']]],
        ['Housekeeping', 'M4 20h16M6 20l2-9h8l2 9M12 4v7', 'housekeeping.view', [
            ['Cleaning tasks', 'housekeeping.view', 'housekeeping.cleaning'], ['Assign rooms', 'housekeeping.manage', 'housekeeping.assign'], ['Checklist', 'housekeeping.view', $lists('checklist')],
            ['Room QR codes', 'housekeeping.manage', 'housekeeping.qrlist'], ['Work report', 'housekeeping.manage', 'housekeeping.report']]],
        ['Money', 'M3 6h18v12H3zM12 9a3 3 0 100 6 3 3 0 000-6z', 'billing.view', [
            ['Payments', 'billing.view', 'transactions'], ['Booking report', 'reports.view', 'reports.booking']]],
        ['Extra services', 'M12 3l2.5 6 6.5.5-5 4.3 1.6 6.2L12 16.6 6.4 20 8 13.8 3 9.5 9.5 9z', 'amenities.view', [
            ['Sell a service', 'amenities.view', 'amenities'], ['Services & prices', 'amenities.manage', 'amenities.settings']]],
        ['Transport', 'M4 16V9l2-4h12l2 4v7M4 12h16M7 16v2M17 16v2', 'transport.view', [
            ['Trips', 'transport.view', 'cabs.bookings'], ['Cars', 'transport.view', 'cabs.index']]],
        ['Stock', 'M3 8l9-5 9 5v9l-9 5-9-5zM3 8l9 5 9-5M12 13v9', 'inventory.view', [
            ['Items', 'inventory.view', 'inventory.items'], ['Categories', 'inventory.view', $lists('categories')], ['Units', 'inventory.view', $lists('units')], ['Suppliers', 'inventory.view', 'inventory.suppliers'],
            ['Damaged', 'inventory.view', 'inventory.destroyed'], ['Purchases', 'inventory.view', 'inventory.reports.purchase'], ['Stock report', 'inventory.view', 'inventory.reports.stock']]],
        ['Staff & salary', 'M9 11a4 4 0 100-8 4 4 0 000 8zM2 21c0-4 3-6 7-6s7 2 7 6M17 11a3 3 0 100-6M22 20c0-3-2-5-5-5', 'hrms.view', [
            ['Employees', 'hrms.view', 'hrms.employees'], ['Attendance', 'hrms.view', 'hrms.attendance'], ['Duty roster', 'hrms.view', 'hrms.roster'], ['Shifts', 'hrms.view', 'hrms.shifts'],
            ['Leave', 'hrms.view', 'hrms.leaves'], ['Salary', 'payroll.manage', 'hrms.payroll'], ['Departments', 'hrms.view', 'hrms.departments']]],
        ['Messages', 'M4 5h16v11H9l-5 4z', 'communication.use', [
            ['Chat', 'communication.use', 'chat'], ['Inbox', 'communication.use', 'inbox'], ['Calendar', 'communication.use', 'calendar']]],
        ['Room setup', 'M3 18v-6h18v6M3 12V6M7 12V9h6v3M3 18v2M21 18v2', 'rooms.setup', [
            ['Rooms', 'rooms.setup', 'rooms'], ['Room types & prices', 'rooms.setup', 'room-types'], ['Floors', 'rooms.setup', 'floors'], ['Photos', 'rooms.setup', 'room-photos'],
            ['Offer codes', 'rooms.setup', $lists('offers')], ['Agents', 'rooms.setup', $lists('agents')], ['Facilities', 'rooms.setup', $lists('facilities')],
            ['Bed types', 'rooms.setup', $lists('beds')], ['Room sizes', 'rooms.setup', $lists('sizes')], ['Complimentary items', 'rooms.setup', $lists('complimentary')]]],
        ['Settings', 'M12 9a3 3 0 100 6 3 3 0 000-6zM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2', null, [
            ['Hotel details', 'settings.manage', 'settings.hotel'], ['Staff accounts', 'staff.manage', 'admin.users'], ['Roles & permissions', 'staff.manage', 'admin.role.permission'],
            ['Prime Booking', 'sync.view', 'sync-hub'], ['Activity log', 'settings.manage', 'activity'], ['My plan', null, 'subscription.show']]],
    ];
    $open = function ($route) use ($hotel) {
        $key = is_array($route) ? \App\Support\Menus::forRoute(...$route) : \App\Support\Menus::forRoute($route);

        // Nothing to see there for a hotel that is not sold on Prime Booking.
        return $key === null || ($hotel->hasMenu($key) && ($key !== 'prime-booking' || $hotel->prime_booking_property_id));
    };
    $daysLeft = $user->can('settings.manage') && $hotel->isSubscriptionActive() ? $hotel->daysUntilExpiry() : null;
    $link = fn ($route) => is_array($route) ? route(...$route) : route($route);
    $here = fn ($route) => is_array($route) ? request()->routeIs('lists.*') && request()->route('list') === $route[1] : request()->routeIs($route);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __($title) }} | {{ $hotel->name }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/pms.css') }}?v={{ filemtime(public_path('css/pms.css')) }}">
</head>
<body>
<aside class="side" aria-label="{{ __('Menu') }}">
    <div class="brand"><b>{{ $hotel->name }}</b><span>{{ __('Hotel management') }}</span></div>
    <nav>
        @foreach($menu as [$text, $icon, $need, $target])
            @php($items = is_array($target) ? array_filter($target, fn ($i) => ($i[1] === null || $user->can($i[1])) && $open($i[2])) : [])
            @continue(is_array($target) ? $items === [] : ! $user->can($need))
            @if(is_array($target))
                <details @if(array_filter($items, fn ($i) => $here($i[2])) || $loop->index === 1) open @endif>
                    <summary><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>{{ __($text) }}</summary>
                    @foreach($items as [$name, , $route])
                        <a href="{{ $link($route) }}" @if($here($route)) aria-current="page" @endif>{{ __($name) }}</a>
                    @endforeach
                </details>
            @else
                <a href="{{ $link($target) }}" @if($here($target)) aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>{{ __($text) }}</a>
            @endif
        @endforeach
    </nav>
    <div class="own"><a href="{{ route('profile') }}">{{ $user->name }}</a><form method="POST" action="{{ route('language') }}">@csrf<button class="btn sm" name="locale" value="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}">{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</button></form></div>
</aside>
<div class="shade" data-menu></div>
<div class="main">
    <div class="top">
        <button type="button" class="menu-btn" data-menu>{{ __('Menu') }}</button>
        <form class="find" action="{{ route('search') }}" role="search"><label class="sr" for="find">{{ __('Search') }}</label><input id="find" type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="{{ __('Booking no, guest, phone, room') }}"></form>
        <span class="push"></span>
        <form method="POST" action="{{ route('language') }}" class="lang">@csrf<button name="locale" value="{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}">{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</button></form>
        <a class="who" href="{{ route('profile') }}">{{ $user->name }}</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button>{{ __('Sign out') }}</button></form>
    </div>
    <main class="page">
        @if(session('support_actor'))<div class="note warn">{{ __('Support is signed in to this hotel:') }} {{ session('support_actor') }}</div>@endif
        @if($daysLeft !== null && $daysLeft <= config('pms.expiry_warning_days'))<div class="note {{ $daysLeft <= 2 ? 'bad' : 'warn' }}" role="alert">{{ $daysLeft === 0 ? __('The plan ends today. Pay the monthly fee to keep working.') : __('The plan ends in :days days. Pay the monthly fee to keep working.', ['days' => $daysLeft]) }} <a href="{{ route('subscription.show') }}">{{ __('My plan') }}</a></div>@endif
        <div class="head"><h1>{{ $heading ?? __($title) }}</h1>{{ $actions ?? '' }}</div>
        @if(session('success'))<div class="note ok" role="status">{{ __(session('success')) }}</div>@endif
        @if(session('warning'))<div class="note warn" role="status">{{ __(session('warning')) }}</div>@endif
        @if(session('password_link'))
            <div class="note warn">{{ __('Send this link to the person. They use it to choose a password. It is shown only once.') }}
                <input id="pwlink" readonly value="{{ session('password_link') }}"><p class="row"><button type="button" class="btn sm" data-copy="pwlink">{{ __('Copy link') }}</button></p></div>
        @endif
        @if($errors->any())<div class="note bad" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ __($error) }}</li>@endforeach</ul></div>@endif
        {{ $slot }}
    </main>
</div>
<script src="{{ asset('js/pms.js') }}?v={{ filemtime(public_path('js/pms.js')) }}" defer></script>
{{ $scripts ?? '' }}
</body>
</html>
