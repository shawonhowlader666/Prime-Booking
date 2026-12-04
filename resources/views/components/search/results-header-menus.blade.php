{{--
    Menus for the header controls of the search results page that had no behaviour:
    Transport, the "…" travel menu, language, currency, the account (hamburger) menu,
    and the floating "My Trips" / "Download App" buttons. The header markup is unchanged.
--}}
@php
    $pbhUser = auth()->user();
    $pbhCurrent = \App\Services\CurrencyService::currentCurrency();
    $pbhMenus = [
        'transport' => [
            ['label' => 'Flights', 'url' => route('flights.index')],
            ['label' => 'Airport transfer', 'url' => route('transfers.index')],
        ],
        'travel' => [
            ['label' => 'Tour packages', 'url' => route('packages.index')],
            ['label' => 'Coupons & Deals', 'url' => route('deals')],
            ['label' => 'Services', 'url' => route('services')],
            ['label' => 'Blog', 'url' => route('blog.index')],
            ['label' => 'About us', 'url' => route('about')],
            ['label' => 'Contact', 'url' => route('contact')],
        ],
        'language' => collect(['en' => 'English', 'bn' => 'বাংলা', 'ar' => 'العربية'])
            ->filter(fn ($name, $code) => is_dir(lang_path($code)) || is_file(lang_path($code . '.json')))
            ->map(fn ($name, $code) => ['label' => $name, 'url' => route('lang.switch', $code), 'on' => app()->getLocale() === $code])
            ->values()->all(),
        'currency' => collect(\App\Services\CurrencyService::getCurrencies())
            ->map(fn ($c, $code) => ['label' => $code . ' · ' . ($c['name'] ?? $code), 'url' => route('currency.switch', $code), 'on' => $pbhCurrent === $code])
            ->values()->all(),
        'account' => $pbhUser
            ? [
                ['label' => 'My bookings', 'url' => route('booking.history')],
                ['label' => 'My trips', 'url' => route('trips')],
                ['label' => 'Saved hotels', 'url' => route('wishlist.index')],
                ['label' => 'Messages', 'url' => route('messages')],
                ['label' => 'Rewards', 'url' => route('vip')],
                ['label' => 'Profile', 'url' => route('profile')],
                ['label' => 'Sign out', 'post' => route('logout')],
            ]
            : [
                ['label' => 'Sign in', 'url' => route('login', ['redirect' => request()->getRequestUri()])],
                ['label' => 'Create account', 'url' => route('register')],
                ['label' => 'Partner sign in', 'url' => route('vendor.login')],
                ['label' => 'Contact', 'url' => route('contact')],
            ],
    ];
    $pbhHead = $pbhUser ? trim((string) $pbhUser->name) : '';
@endphp
<style>
    .pbh-menu { position: absolute; z-index: 1000001; min-width: 200px; max-width: 92vw; max-height: 70vh; overflow-y: auto; background: #fff; border: 1px solid #d1d5db; border-radius: 8px;
        box-shadow: 0 10px 30px rgba(0,0,0,.2); padding: 6px 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 14px; line-height: 1.35; text-align: left; box-sizing: border-box; }
    .pbh-menu[hidden] { display: none; }
    .pbh-menu a, .pbh-menu button { display: flex; align-items: center; justify-content: space-between; gap: 12px; width: 100%; padding: 9px 16px; border: 0; background: none; color: #2a2a2e !important;
        text-decoration: none !important; font: inherit; cursor: pointer; text-align: left; box-sizing: border-box; }
    .pbh-menu a:hover, .pbh-menu button:hover, .pbh-menu a:focus, .pbh-menu button:focus { background: #eef4fd; outline: none; }
    .pbh-menu .is-on { font-weight: 700; color: #2067e1 !important; }
    .pbh-menu .is-on::after { content: "✓"; }
    .pbh-head { padding: 8px 16px 6px; font-size: 12px; color: #6b7280; border-bottom: 1px solid #eef0f3; margin-bottom: 4px; }
    .pbh-note { padding: 10px 16px; font-size: 13px; color: #4b5563; max-width: 260px; }
</style>
<form id="pbhLogout" method="POST" action="{{ route('logout') }}" hidden>@csrf</form>
<script>
(function () {
    var MENUS = @json($pbhMenus);
    var HEAD = @json($pbhHead);
    var TRIPS_URL = @json(route('trips'));
    var TRIGGERS = [
        ['[data-element-name="header-transportation-links"]', 'transport'],
        ['button[aria-label="Travel menu"]', 'travel'],
        ['[data-element-name="language-container-selected-language"]', 'language'],
        ['[data-element-name="currency-container-selected-currency"]', 'currency'],
        ['[data-element-name="header-hamburger-menu"]', 'account']
    ];

    var menu = document.createElement('div');
    menu.className = 'pbh-menu'; menu.hidden = true; menu.setAttribute('role', 'menu');
    document.body.appendChild(menu);
    var owner = null;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function close() {
        if (owner) owner.setAttribute('aria-expanded', 'false');
        menu.hidden = true; owner = null;
    }
    function show(trigger, html) {
        if (owner === trigger) { close(); return; }
        close();
        owner = trigger;
        menu.innerHTML = html;
        menu.hidden = false;
        var r = trigger.getBoundingClientRect();
        var fixed = getComputedStyle(trigger.closest('[data-element-name="redirect-to-app"], [data-element-name="save-to-trip-floating-content"]') || document.body).position === 'fixed';
        var left = Math.min(Math.max(8, r.right - menu.offsetWidth), document.documentElement.clientWidth - menu.offsetWidth - 8);
        var top = r.bottom + 6;
        if (top + menu.offsetHeight > window.innerHeight - 8) top = Math.max(8, r.top - menu.offsetHeight - 6);
        menu.style.left = (left + window.scrollX) + 'px';
        menu.style.top = (top + window.scrollY) + 'px';
        trigger.setAttribute('aria-expanded', 'true');
        var first = menu.querySelector('a, button');
        if (first && fixed === false) first.focus({ preventScroll: true });
    }
    function listHtml(key) {
        var head = key === 'account' && HEAD ? '<div class="pbh-head">Signed in as ' + esc(HEAD) + '</div>' : '';
        return head + (MENUS[key] || []).map(function (item) {
            var cls = item.on ? ' class="is-on"' : '';
            return item.post
                ? '<button type="button" role="menuitem" data-pbh-post>' + esc(item.label) + '</button>'
                : '<a role="menuitem"' + cls + ' href="' + esc(item.url) + '">' + esc(item.label) + '</a>';
        }).join('');
    }

    document.addEventListener('click', function (e) {
        var t = e.target;
        if (t.closest('.pbh-menu')) {
            if (t.closest('[data-pbh-post]')) document.getElementById('pbhLogout').submit();
            return;
        }
        for (var i = 0; i < TRIGGERS.length; i++) {
            var trigger = t.closest(TRIGGERS[i][0]);
            if (trigger) { e.preventDefault(); show(trigger, listHtml(TRIGGERS[i][1])); return; }
        }
        if (t.closest('[data-element-name="my-trips-floating-action-button"]')) { window.location.href = TRIPS_URL; return; }
        var app = t.closest('[data-element-name="redirect-to-app-qr"]');
        if (app) { show(app, '<div class="pbh-note">The Prime Booking mobile app is not available yet. The website works on every phone browser.</div>'); return; }
        close();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && owner) { var o = owner; close(); o.focus && o.focus(); return; }
        if ((e.key === 'Enter' || e.key === ' ') && e.target && e.target.matches) {
            for (var i = 0; i < TRIGGERS.length; i++) {
                if (e.target.matches(TRIGGERS[i][0]) && e.target.tagName !== 'BUTTON' && e.target.tagName !== 'A') { e.preventDefault(); e.target.click(); return; }
            }
        }
    });
    window.addEventListener('resize', close);
})();
</script>
