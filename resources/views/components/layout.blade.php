@props(['title', 'heading' => null])
@php
    $user = auth()->user();
    $hotel = $user->hotel;
    $tabs = \App\Support\Sidebar::for($user);
    $openTab = array_search(true, array_map(fn ($tab) => $tab['here'], $tabs), true) ?: array_key_first($tabs);
    $notices = \App\Support\Notices::for($user);
    $role = app(\App\Support\AccessControl::class)->roles($hotel->id)[$user->role]['name'] ?? $user->role;
    $daysLeft = $user->can('settings.manage') && $hotel->isSubscriptionActive() ? $hotel->daysUntilExpiry() : null;
    $asset = fn (string $path) => asset($path).'?v='.filemtime(public_path($path));
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __($title) }} | {{ $hotel->name }}</title>
    <x-theme-files />
</head>
<body data-theme="theme-PurpleHeart" class="svgstroke-a bg-gradient">
<main class="container-fluid px-0">
    <aside class="ps-xl-5 ps-lg-4 ps-3 pe-2 py-3 sidebar sticky-top noprint" data-bs-theme="none" aria-label="{{ __('Menu') }}">
        <nav class="navbar navbar-expand-xl py-0">
            <div class="offcanvas offcanvas-start" tabindex="-1" id="offcanvas_Navbar" aria-label="{{ __('Menu') }}">
                <div class="offcanvas-header">
                    <span class="fw-bold fs-5 text-gradient">{{ $hotel->name }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="offcanvas-body flex-column custom_scroll ps-4 ps-xl-0">
                    <div class="d-flex align-items-start mb-4">
                        <x-face :name="$user->name" class="lg" />
                        <div class="ms-3 mt-1 who">
                            <h4 class="mb-0 text-gradient title-font">{{ $user->name }}</h4>
                            <span class="text-muted">{{ __($role) }}</span>
                        </div>
                    </div>
                    <ul class="nav nav-tabs tab-dynamic px-0 mb-4" role="tablist" style="--dynamic-color: var(--accent-color)">
                        @foreach($tabs as $name => $tab)
                            <li class="nav-item" role="presentation"><a @class(['ps-2 pe-3 nav-link text-uppercase', 'active' => $name === $openTab]) data-bs-toggle="tab" href="#tab_{{ strtolower($name) }}" role="tab" aria-selected="{{ $name === $openTab ? 'true' : 'false' }}">{{ __($name) }}</a></li>
                        @endforeach
                    </ul>
                    <div class="tab-content">
                        @foreach($tabs as $name => $tab)
                            <div @class(['tab-pane fade', 'active show' => $name === $openTab]) id="tab_{{ strtolower($name) }}" role="tabpanel">
                                <ul class="list-unstyled mb-4 menu-list">
                                    @foreach($tab['sections'] as $section => $rows)
                                        @if($rows[0]['icon'])
                                            <li><h6 class="fl-title title-font ps-2 small text-uppercase text-muted" style="--dynamic-color: var(--theme-color1)">{{ __($section) }}</h6></li>
                                            @foreach($rows as $row)
                                                @isset($row['children'])
                                                    @php($box = 'menu_'.$row['icon'])
                                                    <li>
                                                        <a href="#{{ $box }}" data-bs-toggle="collapse" aria-expanded="{{ $row['here'] ? 'true' : 'false' }}" aria-controls="{{ $box }}" class="dropdown-toggle"><x-icon :name="$row['icon']" /><span class="mx-3">{{ __($row['name']) }}</span></a>
                                                        <ul @class(['collapse list-unstyled', 'show' => $row['here']]) id="{{ $box }}">@foreach($row['children'] as $item)<li><a href="{{ $item['url'] }}" @if($item['here']) class="active" aria-current="page" @endif>{{ __($item['name']) }}</a></li>@endforeach</ul>
                                                    </li>
                                                @else
                                                    <li><a href="{{ $row['url'] }}" @if($row['here']) class="active" aria-current="page" @endif><x-icon :name="$row['icon']" /><span class="mx-3">{{ __($row['name']) }}</span></a></li>
                                                @endisset
                                            @endforeach
                                        @else
                                            <li class="py-2 mt-2">
                                                <h6 class="fl-title title-font ps-2 small text-uppercase text-muted" style="--dynamic-color: var(--theme-color1)">{{ __($section) }}</h6>
                                                <ul class="list-unstyled">@foreach($rows as $row)<li><a href="{{ $row['url'] }}" @if($row['here']) class="active" aria-current="page" @endif>{{ __($row['name']) }}</a></li>@endforeach</ul>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </nav>
    </aside>

    <div class="content">
        <header class="px-xl-5 px-lg-4 px-3 sticky-top topbar noprint" data-bs-theme="none">
            <div class="d-flex justify-content-between align-items-center py-2 w-100">
                <div class="d-flex align-items-center pe-md-4 brand-box">
                    <button class="btn d-inline-flex d-xl-none border-0 p-0 pe-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvas_Navbar" aria-label="{{ __('Menu') }}"><x-icon name="toggle" /></button>
                    <button class="btn d-xl-inline-flex d-none border-0 p-0 pe-2 sidebar-toggle-btn" type="button" aria-label="{{ __('Hide or show the menu') }}"><x-icon name="toggle" /></button>
                    <a href="{{ $user->can('dashboard.view') ? route('dashboard') : route('profile') }}" class="brand-icon text-decoration-none d-flex align-items-center" title="{{ $hotel->name }}"><x-icon name="logo" size="32" /><span class="fw-bold ps-2 fs-5 text-gradient brand-name">{{ $hotel->name }}</span></a>
                </div>
                <form class="main-search me-md-4 w-100 d-none d-md-inline-flex" action="{{ route('search') }}" role="search">
                    <div class="w-100"><x-icon name="search" size="18" class="search-icon" /><label class="sr" for="find">{{ __('Search') }}</label><input id="find" type="search" name="q" class="form-control" value="{{ request()->routeIs('search') ? request('q') : '' }}" placeholder="{{ __('Booking no, guest, phone, room') }}"></div>
                </form>
                <ul class="header-menu flex-grow-1">
                    <li class="nav-item d-md-none px-1"><a class="dropdown-toggle gray-6" href="{{ route('search') }}" aria-label="{{ __('Search') }}"><x-icon name="search" size="22" /></a></li>
                    <li class="nav-item dropdown px-md-1">
                        <a class="dropdown-toggle gray-6" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Notifications') }} ({{ count($notices) }})">@if($notices)<span class="bullet-dot bg-primary animation-blink"></span>@endif<x-icon name="bell" size="22" /></a>
                        <div class="dropdown-menu dropdown-menu-end shadow rounded-4 notification p-0">
                            <h4 class="title-font text-gradient px-3 pt-3">{{ __('Notifications') }}</h4>
                            @forelse($notices as $notice)
                                <a class="d-block p-3 border-top text-decoration-none text-reset" href="{{ $notice['url'] }}"><small class="text-{{ $notice['tone'] }} fw-bold">{{ $notice['title'] }}</small><span class="d-block small">{{ $notice['text'] }}</span></a>
                            @empty<p class="p-3 mb-0 text-muted small">{{ __('Nothing is waiting.') }}</p>@endforelse
                        </div>
                    </li>
                    <li class="nav-item py-1 d-none d-sm-block"><div class="vr h-100 mx-sm-2"></div></li>
                    <li class="nav-item dropdown px-md-1">
                        <a class="dropdown-toggle gray-6" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false" aria-label="{{ __('Language') }}"><x-icon name="globe" size="22" /></a>
                        <form method="POST" action="{{ route('language') }}" class="dropdown-menu dropdown-menu-end shadow rounded-4 p-2 p-xl-3">@csrf
                            @foreach(['en' => 'English', 'bn' => 'বাংলা'] as $code => $language)<button name="locale" value="{{ $code }}" @class(['dropdown-item rounded-pill mb-1', 'active' => app()->getLocale() === $code])>{{ $language }}</button>@endforeach
                        </form>
                    </li>
                    <li class="nav-item dropdown px-md-1">
                        <a class="dropdown-toggle gray-6" href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false" aria-label="{{ __('Light or dark') }}"><svg width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><use href="#icon-light" data-theme-icon></use></svg></a>
                        <div class="dropdown-menu dropdown-menu-end p-2 p-xl-3 shadow rounded-4">
                            @foreach(['light' => 'Light', 'dark' => 'Dark', 'auto' => 'Auto'] as $mode => $label)<button type="button" class="dropdown-item rounded-pill d-flex align-items-center mb-1" data-mode="{{ $mode }}"><svg class="me-2 opacity-50" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><use href="#icon-{{ $mode }}"></use></svg>{{ __($label) }}</button>@endforeach
                        </div>
                    </li>
                    <li class="nav-item px-md-1"><a class="dropdown-toggle gray-6" href="#offcanvas_setting" data-bs-toggle="offcanvas" role="button" aria-controls="offcanvas_setting" aria-label="{{ __('Theme settings') }}"><x-icon name="gear" size="22" /></a></li>
                    <li class="nav-item py-1 d-none d-sm-block"><div class="vr h-100 mx-sm-2"></div></li>
                    <li class="nav-item dropdown user ms-2 ms-md-3">
                        <a class="dropdown-toggle gray-6 d-flex text-decoration-none align-items-center lh-sm p-0" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ $user->name }}"><x-face :name="$user->name" /><span class="ms-2 fs-6 d-none d-lg-inline-flex">{{ $user->name }}</span></a>
                        <div class="dropdown-menu dropdown-menu-end shadow p-2 p-xl-3 rounded-4">
                            <div class="bg-body p-3 rounded-3 mb-2"><h5 class="mb-1 title-font text-gradient">{{ $user->name }}</h5><p class="small text-muted mb-1">{{ $user->email }}</p><span class="badge bg-primary-subtle border text-body">{{ __($role) }}</span></div>
                            <a class="dropdown-item rounded-pill" href="{{ route('profile') }}">{{ __('My profile') }}</a>
                            @can('settings.manage')<a class="dropdown-item rounded-pill" href="{{ route('settings.hotel') }}">{{ __('Hotel details') }}</a>@endcan
                            <a class="dropdown-item rounded-pill mb-2" href="{{ route('subscription.show') }}">{{ __('My plan') }}</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn py-2 btn-danger w-100 rounded-pill">{{ __('Sign out') }}</button></form>
                        </div>
                    </li>
                </ul>
            </div>
        </header>

        <div class="px-xl-5 px-lg-4 px-3 py-2 page-header noprint">
            <ol class="breadcrumb mb-0 bg-transparent">
                @can('dashboard.view')<li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Home') }}</a></li>@endcan
                <li class="breadcrumb-item active" aria-current="page">{{ $heading ?? __($title) }}</li>
            </ol>
            @can('reservations.manage')
                <div class="dropdown action"><a href="#" data-bs-toggle="dropdown" role="button" aria-expanded="false" aria-label="{{ __('Quick actions') }}"><x-icon name="plus" size="22" /></a>
                    <div class="dropdown-menu dropdown-menu-end p-2 p-xl-3 shadow rounded-4">
                        <a class="dropdown-item rounded-pill" href="{{ route('reservations.create') }}">+ {{ __('New booking') }}</a>
                        @if($hotel->hasMenu('desk'))<a class="dropdown-item rounded-pill" href="{{ route('desk') }}">{{ __('Arrivals & departures') }}</a>@endif
                        @if($hotel->hasMenu('board'))<a class="dropdown-item rounded-pill" href="{{ route('matrix') }}">{{ __('Booking board') }}</a>@endif
                    </div></div>
            @endcan
        </div>

        <div class="px-xl-5 px-lg-4 px-3 py-3 page-body">
            @if(session('support_actor'))<div class="note warn">{{ __('Support is signed in to this hotel:') }} {{ session('support_actor') }}</div>@endif
            @if($daysLeft !== null && $daysLeft <= config('pms.expiry_warning_days'))<div class="note {{ $daysLeft <= 2 ? 'bad' : 'warn' }}" role="alert">{{ $daysLeft === 0 ? __('The plan ends today. Pay the monthly fee to keep working.') : __('The plan ends in :days days. Pay the monthly fee to keep working.', ['days' => $daysLeft]) }} <a href="{{ route('subscription.show') }}">{{ __('My plan') }}</a></div>@endif
            <div class="head"><h1 class="h3 fw-bold">{{ $heading ?? __($title) }}</h1>{{ $actions ?? '' }}</div>
            @if(session('warning'))<div class="note warn" role="status">{{ __(session('warning')) }}</div>@endif
            @if(session('password_link'))
                <div class="note warn">{{ __('Send this link to the person. They use it to choose a password. It is shown only once.') }}
                    <input id="pwlink" readonly value="{{ session('password_link') }}"><p class="line"><button type="button" class="btn sm" data-copy="pwlink">{{ __('Copy link') }}</button></p></div>
            @endif
            @if($errors->any())<div class="note bad" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ __($error) }}</li>@endforeach</ul></div>@endif
            {{ $slot }}
        </div>
    </div>
</main>

<x-theme-drawer />
@if(session('success'))<div class="toast-note" role="status"><span class="tick" aria-hidden="true">&#10003;</span><div><strong>{{ __('Success') }}</strong><span>{{ __(session('success')) }}</span></div><button type="button" class="x" data-dismiss-note aria-label="{{ __('Close') }}">&times;</button></div>@endif
<script src="{{ $asset('assets/bundles/jquery.min.js') }}" defer></script>
<script src="{{ $asset('assets/bundles/bootstrap.bundle.min.js') }}" defer></script>
<script src="{{ $asset('assets/bundles/dataTables.bundle.js') }}" defer></script>
<script src="{{ $asset('js/theme.js') }}" defer></script>
<script src="{{ $asset('js/pms.js') }}" defer></script>
<script src="{{ $asset('js/tables.js') }}" defer data-words="{{ json_encode(['show' => __('Show _MENU_ entries'), 'search' => __('Search').':', 'info' => __('Showing _START_ to _END_ of _TOTAL_ entries'), 'none' => __('Nothing found.'), 'previous' => __('Previous'), 'next' => __('Next')]) }}"></script>
{{ $scripts ?? '' }}
</body>
</html>
