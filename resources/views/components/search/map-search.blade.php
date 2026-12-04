{{--
    Full-screen map search for the results page.
    - Shows every hotel that matches the current search and filters (GET /search?map=1), not only this page.
    - Price pins, a hotel list in step with the map, sort, "update list as I move the map", my location.
    - The Filters panel is the page's own filter form moved in while the map is open, so the same filters
      and the same code apply; the map reloads after each change (event "search:results-updated").
    Opened by window.openPbMapModal() and window.openHotelOnMap(id).
--}}
@php
    $pbmPlace = trim((string) request('destination', ''));
@endphp

<style>
    #pbMapSearch { position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 1000000; background: #fff; display: flex; flex-direction: column;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #2a2a2e; font-size: 14px; line-height: 1.35; }
    #pbMapSearch[hidden] { display: none; }
    #pbMapSearch *, #pbMapSearch *::before, #pbMapSearch *::after { box-sizing: border-box; }
    #pbMapSearch button { font-family: inherit; }

    .pbm-head { flex: 0 0 56px; height: 56px; display: flex; align-items: center; gap: 12px; padding: 0 16px; border-bottom: 1px solid #e5e7eb; background: #fff; }
    .pbm-back { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 12px 0 8px; border: 0; background: none; color: #2067e1; font-size: 14px; font-weight: 700; cursor: pointer; border-radius: 18px; }
    .pbm-back:hover { background: #eef4fd; }
    .pbm-title { flex: 1 1 auto; min-width: 0; font-size: 16px; font-weight: 700; margin: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pbm-title small { font-size: 13px; font-weight: 400; color: #5e6b82; margin-left: 6px; }
    .pbm-btn { display: inline-flex; align-items: center; gap: 8px; height: 36px; padding: 0 14px; border: 1px solid #c4cad6; background: #fff; color: #2a2a2e; font-size: 13.5px; font-weight: 700; border-radius: 18px; cursor: pointer; white-space: nowrap; }
    .pbm-btn:hover { border-color: #2067e1; color: #2067e1; }
    .pbm-btn[aria-expanded="true"] { background: #eef4fd; border-color: #2067e1; color: #2067e1; }
    .pbm-badge { display: inline-block; min-width: 18px; height: 18px; line-height: 18px; padding: 0 5px; border-radius: 9px; background: #2067e1; color: #fff; font-size: 11px; text-align: center; }
    .pbm-badge:empty { display: none; }
    .pbm-close { width: 36px; height: 36px; border: 0; background: none; font-size: 28px; line-height: 1; cursor: pointer; border-radius: 18px; color: #2a2a2e; }
    .pbm-close:hover { background: #f1f3f6; }

    .pbm-body { flex: 1 1 auto; min-height: 0; display: flex; position: relative; }
    .pbm-side { flex: 0 0 392px; width: 392px; display: flex; flex-direction: column; min-height: 0; border-right: 1px solid #e5e7eb; background: #f7f8fa; position: relative; }
    .pbm-tools { flex: 0 0 auto; padding: 10px 12px; background: #fff; border-bottom: 1px solid #e5e7eb; display: flex; align-items: center; gap: 10px; }
    .pbm-count { flex: 1 1 auto; min-width: 0; font-size: 13px; color: #5e6b82; }
    .pbm-count b { color: #2a2a2e; }
    .pbm-sort { height: 34px; border: 1px solid #c4cad6; border-radius: 4px; background: #fff; padding: 0 8px; font-size: 13px; color: #2a2a2e; max-width: 170px; }
    .pbm-list { flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 10px 12px 16px; overscroll-behavior: contain; }

    .pbm-card { display: flex; gap: 10px; width: 100%; padding: 8px; margin: 0 0 10px; background: #fff; border: 1px solid #dfe3ea; border-radius: 8px; cursor: pointer; text-align: left; transition: box-shadow .15s ease, border-color .15s ease; }
    .pbm-card:hover, .pbm-card.is-hover { border-color: #b0c9f0; box-shadow: 0 3px 12px rgba(0,0,0,.1); }
    .pbm-card.is-selected { border-color: #2067e1; box-shadow: 0 0 0 1px #2067e1, 0 3px 12px rgba(32,103,225,.2); }
    .pbm-card-img { flex: 0 0 104px; width: 104px; height: 104px; border-radius: 6px; object-fit: cover; background: #eef1f6; display: block; }
    .pbm-card-main { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; }
    .pbm-card-name { font-size: 14.5px; font-weight: 700; color: #2a2a2e; margin: 0 0 2px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .pbm-stars { color: #f7a400; font-size: 12px; letter-spacing: 1px; height: 16px; }
    .pbm-city { font-size: 12px; color: #5e6b82; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pbm-rate { margin-top: 4px; font-size: 12px; color: #5e6b82; display: flex; align-items: center; gap: 6px; }
    .pbm-score { display: inline-block; background: #2067e1; color: #fff; font-weight: 700; font-size: 12px; padding: 1px 6px; border-radius: 4px; }
    .pbm-card-foot { margin-top: auto; display: flex; align-items: flex-end; justify-content: space-between; gap: 8px; padding-top: 6px; }
    .pbm-price { font-size: 16px; font-weight: 700; color: #e12d2d; white-space: nowrap; }
    .pbm-price s { display: block; font-size: 11.5px; font-weight: 400; color: #8a94a6; }
    .pbm-price small { display: block; font-size: 10.5px; font-weight: 400; color: #5e6b82; }
    .pbm-price.is-none { color: #5e6b82; font-size: 13px; font-weight: 400; }
    .pbm-view { display: inline-block; padding: 6px 12px; border-radius: 16px; background: #2067e1; color: #fff !important; font-size: 12.5px; font-weight: 700; text-decoration: none !important; white-space: nowrap; }
    .pbm-view:hover { background: #1856c0; }
    .pbm-note { font-size: 12.5px; color: #5e6b82; padding: 6px 4px; }
    .pbm-state { padding: 36px 16px; text-align: center; color: #5e6b82; font-size: 14px; }
    .pbm-state b { display: block; color: #2a2a2e; font-size: 15px; margin-bottom: 6px; }
    .pbm-state .pbm-btn { margin-top: 14px; }
    .pbm-spin { width: 28px; height: 28px; margin: 0 auto 12px; border: 3px solid #dbe5f7; border-top-color: #2067e1; border-radius: 50%; animation: pbm-spin .8s linear infinite; }
    @keyframes pbm-spin { to { transform: rotate(360deg); } }

    .pbm-mapwrap { flex: 1 1 auto; min-width: 0; position: relative; background: #eef2f7; }
    #pbmMap { position: absolute; top: 0; right: 0; bottom: 0; left: 0; }
    .pbm-float { position: absolute; z-index: 500; top: 12px; left: 50%; transform: translateX(-50%); display: flex; align-items: center; gap: 8px; background: #fff; border-radius: 20px; padding: 8px 14px; box-shadow: 0 2px 10px rgba(0,0,0,.22); font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap; user-select: none; }
    .pbm-float input { width: 16px; height: 16px; margin: 0; accent-color: #2067e1; cursor: pointer; }
    .pbm-mapbtns { position: absolute; z-index: 500; right: 10px; bottom: 104px; display: flex; flex-direction: column; gap: 8px; }
    .pbm-mapbtn { width: 34px; height: 34px; border: 0; border-radius: 4px; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.25); cursor: pointer; display: flex; align-items: center; justify-content: center; color: #2a2a2e; }
    .pbm-mapbtn:hover { color: #2067e1; }
    .pbm-toast { position: absolute; z-index: 600; left: 50%; bottom: 20px; transform: translateX(-50%); background: #2a2a2e; color: #fff; padding: 8px 14px; border-radius: 6px; font-size: 13px; max-width: 86%; text-align: center; }
    .pbm-toast[hidden] { display: none; }

    .pbm-pin-wrap { background: none; border: 0; }
    .pbm-pin { position: absolute; left: 0; top: 0; transform: translate(-50%, -100%); margin-top: -6px; background: #fff; color: #2a2a2e; border: 1px solid #9aa5b8; border-radius: 14px; padding: 3px 9px; font: 700 12.5px/1.3 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; white-space: nowrap; box-shadow: 0 2px 6px rgba(0,0,0,.28); cursor: pointer; }
    .pbm-pin::after { content: ""; position: absolute; left: 50%; bottom: -5px; width: 8px; height: 8px; margin-left: -4px; background: inherit; border-right: 1px solid #9aa5b8; border-bottom: 1px solid #9aa5b8; transform: rotate(45deg); }
    .pbm-pin.is-seen { background: #e6ebf3; color: #5e6b82; }
    .pbm-pin.is-out { background: #f1f3f6; color: #8a94a6; font-weight: 600; }
    .pbm-pin.is-hover, .pbm-pin.is-selected { background: #2067e1; color: #fff; border-color: #2067e1; }
    .pbm-pin.is-hover::after, .pbm-pin.is-selected::after { border-color: #2067e1; }
    .pbm-me { width: 16px; height: 16px; border-radius: 50%; background: #2067e1; border: 3px solid #fff; box-shadow: 0 0 0 2px rgba(32,103,225,.35), 0 1px 4px rgba(0,0,0,.4); }

    /* Filters panel: holds the page's own filter form while the map is open. */
    .pbm-filters { position: absolute; z-index: 700; top: 0; bottom: 0; left: 0; width: 392px; max-width: 100%; background: #fff; border-right: 1px solid #e5e7eb; box-shadow: 4px 0 18px rgba(0,0,0,.14); display: flex; flex-direction: column; }
    .pbm-filters[hidden] { display: none; }
    .pbm-filters-head { flex: 0 0 auto; display: flex; align-items: center; justify-content: space-between; padding: 10px 12px 10px 16px; border-bottom: 1px solid #e5e7eb; font-size: 15px; font-weight: 700; }
    .pbm-filters-host { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; border: 0 !important; border-radius: 0 !important; margin: 0 !important; overflow: hidden; }
    .pbm-filters-host .pb-filter-body { scrollbar-width: thin; }
    .pbm-filters-host .pb-filter-body::-webkit-scrollbar { display: block; width: 8px; }
    .pbm-filters-host .pb-filter-body::-webkit-scrollbar-thumb { background: #cfd6e2; border-radius: 4px; }
    .pbm-filters-foot { flex: 0 0 auto; padding: 10px 16px; border-top: 1px solid #e5e7eb; }
    .pbm-filters-foot .pbm-view { display: block; width: 100%; text-align: center; padding: 10px; border: 0; border-radius: 20px; font-size: 14px; cursor: pointer; }

    @media (max-width: 860px) {
        .pbm-head { padding: 0 8px; gap: 6px; }
        .pbm-back span { display: none; }
        .pbm-title { font-size: 14.5px; }
        .pbm-title small { display: none; }
        .pbm-body { display: block; }
        .pbm-mapwrap { position: absolute; top: 0; right: 0; bottom: 0; left: 0; }
        .pbm-side { position: absolute; z-index: 550; left: 0; right: 0; bottom: 0; width: auto; border: 0; background: none; pointer-events: none; }
        .pbm-tools { display: none; }
        .pbm-list { display: flex; gap: 10px; overflow-x: auto; overflow-y: hidden; padding: 0 12px 14px; scroll-snap-type: x mandatory; pointer-events: auto; scrollbar-width: none; }
        .pbm-list::-webkit-scrollbar { display: none; }
        .pbm-card { flex: 0 0 86%; max-width: 360px; margin: 0; scroll-snap-align: center; box-shadow: 0 3px 14px rgba(0,0,0,.25); }
        .pbm-card-img { flex-basis: 88px; width: 88px; height: 88px; }
        .pbm-note { display: none; }
        .pbm-state { flex: 1 0 100%; background: #fff; border-radius: 8px; padding: 18px 12px; box-shadow: 0 3px 14px rgba(0,0,0,.25); }
        .pbm-mapbtns { bottom: 150px; }
        #pbMapSearch .leaflet-control-zoom { display: none; }
        #pbMapSearch .leaflet-control-attribution { font-size: 9px; }
        .pbm-float { top: 8px; font-size: 12px; padding: 7px 12px; }
        .pbm-filters { width: 100%; border: 0; }
        .pbm-toast { bottom: 150px; }
    }
</style>

<div id="pbMapSearch" role="dialog" aria-modal="true" aria-label="Search on map" hidden>
    <div class="pbm-head">
        <button type="button" class="pbm-back" id="pbmBack" aria-label="Back to list">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
            <span>Back to list</span>
        </button>
        <h2 class="pbm-title"><span id="pbmTitle">{{ $pbmPlace !== '' ? $pbmPlace : 'All destinations' }}</span><small id="pbmSub"></small></h2>
        <button type="button" class="pbm-btn" id="pbmFilterBtn" aria-controls="pbmFilters" aria-expanded="false">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
            Filters <span class="pbm-badge" id="pbmFilterCount"></span>
        </button>
        <button type="button" class="pbm-close" id="pbmClose" aria-label="Close map">&times;</button>
    </div>

    <div class="pbm-body">
        <div class="pbm-side">
            <div class="pbm-tools">
                <div class="pbm-count" id="pbmCount" aria-live="polite"></div>
                <select class="pbm-sort" id="pbmSort" aria-label="Sort hotels">
                    <option value="match">Best match</option>
                    <option value="price_asc">Price: low to high</option>
                    <option value="price_desc">Price: high to low</option>
                    <option value="score">Guest rating</option>
                    <option value="stars">Star rating</option>
                    <option value="distance" id="pbmSortDistance" hidden disabled>Distance from me</option>
                </select>
            </div>
            <div class="pbm-list" id="pbmList"></div>
        </div>

        <div class="pbm-mapwrap">
            <div id="pbmMap"></div>
            <label class="pbm-float"><input type="checkbox" id="pbmFollow" checked> Update list as I move the map</label>
            <div class="pbm-mapbtns">
                <button type="button" class="pbm-mapbtn" id="pbmFit" title="Show all hotels" aria-label="Show all hotels">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
                </button>
                <button type="button" class="pbm-mapbtn" id="pbmLocate" title="My location" aria-label="My location">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="3.5"/><path d="M12 2v4M12 18v4M2 12h4M18 12h4"/></svg>
                </button>
            </div>
            <div class="pbm-toast" id="pbmToast" role="status" hidden></div>
        </div>

        <div class="pbm-filters" id="pbmFilters" hidden>
            <div class="pbm-filters-head">
                <span>Filters</span>
                <button type="button" class="pbm-close" id="pbmFiltersClose" aria-label="Close filters">&times;</button>
            </div>
            <div class="pb-filter pbm-filters-host" id="pbmFiltersHost"></div>
            <div class="pbm-filters-foot">
                <button type="button" class="pbm-view" id="pbmFiltersDone">Show hotels</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var CFG = {
        searchUrl: @json(route('search.index')),
        leafletJs: @json(asset('js/vendor/leaflet-1.9.4/leaflet.js')),
        leafletCss: @json(asset('js/vendor/leaflet-1.9.4/leaflet.css')),
        placeholder: @json(asset('images/placeholder-hotel.svg'))
    };

    var map = null, layer = null, meLayer = null;
    var hotels = [], meta = { total: 0, without_location: 0, limit: 0 };
    var markers = {}, seen = {};
    var selectedId = null, focusId = null, me = null;
    var isOpen = false, loadedQuery = null, requestNo = 0, fitOnNextDraw = true, toastTimer = null;
    var filterHome = null;

    function el(id) { return document.getElementById(id); }
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function toast(text) {
        var t = el('pbmToast');
        t.textContent = text; t.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { t.hidden = true; }, 4000);
    }

    /* ── The current search as a query string (same rules as the sidebar's AJAX filter) ── */
    function currentQuery() {
        var form = el('filterSidebarForm');
        var params = new URLSearchParams();
        var seenPairs = {};
        if (form) {
            new FormData(form).forEach(function (value, key) {
                if (value === '' || value === null) return;
                if (key === 'min_price' || key === 'max_price') {
                    var box = el(key === 'min_price' ? 'priceMinInput' : 'priceMaxInput');
                    if (box && String(parseInt(value, 10)) === String(box.dataset.bound)) return;
                }
                var sig = key + '=' + value;
                if (seenPairs[sig]) return;
                seenPairs[sig] = 1;
                params.append(key, value);
            });
        }
        new URLSearchParams(window.location.search).forEach(function (value, key) {
            if (key === 'page' || key === 'map' || value === '') return;
            if (!form || (!params.has(key) && key.slice(-2) !== '[]' && key !== 'min_price' && key !== 'max_price')) {
                var sig = key + '=' + value;
                if (!seenPairs[sig]) { seenPairs[sig] = 1; params.append(key, value); }
            }
        });
        params.set('map', '1');
        return params.toString();
    }

    function activeFilterCount() {
        var form = el('filterSidebarForm');
        if (!form) return 0;
        var n = 0, pairs = {};
        form.querySelectorAll('input[type="checkbox"]:checked').forEach(function (cb) {
            var sig = cb.name + '=' + cb.value;
            if (!pairs[sig]) { pairs[sig] = 1; n++; }
        });
        ['priceMinInput', 'priceMaxInput'].forEach(function (id) {
            var box = el(id);
            if (box && box.value !== '' && String(parseInt(box.value, 10)) !== String(box.dataset.bound)) n++;
        });
        var text = form.querySelector('input[name="q"]');
        if (text && text.value.trim() !== '') n++;
        return n;
    }

    /* ── Leaflet (self-hosted) ── */
    function loadLeaflet(cb) {
        if (window.L) return cb();
        if (!el('pbmLeafletCss')) {
            var css = document.createElement('link');
            css.id = 'pbmLeafletCss'; css.rel = 'stylesheet'; css.href = CFG.leafletCss;
            document.head.appendChild(css);
        }
        var js = document.createElement('script');
        js.src = CFG.leafletJs;
        js.onload = cb;
        js.onerror = function () { state('<b>The map could not be loaded.</b>Please check your connection and try again.', true); };
        document.head.appendChild(js);
    }

    function ensureMap() {
        if (map) return;
        map = L.map('pbmMap', { zoomControl: false, worldCopyJump: true });
        L.control.zoom({ position: 'bottomright' }).addTo(map);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
        }).addTo(map);
        layer = L.layerGroup().addTo(map);
        meLayer = L.layerGroup().addTo(map);
        map.setView([23.685, 90.356], 7);
        map.on('moveend', function () { if (el('pbmFollow').checked) drawList(); });
        map.on('click', function () { select(null); });
    }

    /* ── Data ── */
    function load(force) {
        var query = currentQuery();
        if (!force && query === loadedQuery) { draw(); return; }
        var mine = ++requestNo;
        state('<div class="pbm-spin"></div>Loading hotels…');
        el('pbmCount').textContent = '';
        fetch(CFG.searchUrl + '?' + query, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (data) {
                if (mine !== requestNo) return;
                hotels = (data && data.hotels) || [];
                hotels.forEach(function (h, i) { h.order = i; });
                meta = { total: (data && data.total) || 0, without_location: (data && data.without_location) || 0, limit: (data && data.limit) || 0 };
                loadedQuery = query;
                fitOnNextDraw = true;
                draw();
            })
            .catch(function () {
                if (mine !== requestNo) return;
                loadedQuery = null;
                state('<b>Hotels could not be loaded.</b>Please try again.', true);
            });
    }

    function state(html, retry) {
        el('pbmList').innerHTML = '<div class="pbm-state">' + html +
            (retry ? '<br><button type="button" class="pbm-btn" data-pbm-retry>Try again</button>' : '') + '</div>';
    }

    /* ── Pins ── */
    function pinHtml(h) {
        var cls = 'pbm-pin' + (h.sold_out ? ' is-out' : '') + (seen[h.id] ? ' is-seen' : '') + (h.id === selectedId ? ' is-selected' : '');
        var text = h.sold_out ? 'Sold out' : (h.price || 'See price');
        return '<div class="' + cls + '" data-pin="' + h.id + '">' + esc(text) + '</div>';
    }
    function pinIcon(h) {
        return L.divIcon({ className: 'pbm-pin-wrap', html: pinHtml(h), iconSize: [0, 0] });
    }
    function drawPins() {
        layer.clearLayers();
        markers = {};
        hotels.forEach(function (h) {
            var m = L.marker([h.lat, h.lng], { icon: pinIcon(h), riseOnHover: true, keyboard: true, title: h.name });
            m.on('click', function (e) { L.DomEvent.stopPropagation(e); select(h.id, 'pin'); });
            m.on('mouseover', function () { hover(h.id, true); });
            m.on('mouseout', function () { hover(h.id, false); });
            m.addTo(layer);
            markers[h.id] = m;
        });
    }
    function refreshPin(id) {
        var h = byId(id), m = markers[id];
        if (!h || !m) return;
        m.setIcon(pinIcon(h));
        m.setZIndexOffset(id === selectedId ? 1000 : 0);
    }
    function byId(id) {
        for (var i = 0; i < hotels.length; i++) if (hotels[i].id === id) return hotels[i];
        return null;
    }

    /* ── List ── */
    function distanceKm(a, b) {
        var R = 6371, dLat = (b.lat - a.lat) * Math.PI / 180, dLng = (b.lng - a.lng) * Math.PI / 180;
        var s = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(a.lat * Math.PI / 180) * Math.cos(b.lat * Math.PI / 180) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 2 * R * Math.asin(Math.sqrt(s));
    }
    function sorted(list) {
        var mode = el('pbmSort').value;
        var out = list.slice();
        var noPriceLast = function (h) { return h.price_raw > 0 ? 0 : 1; };
        if (mode === 'price_asc') out.sort(function (a, b) { return noPriceLast(a) - noPriceLast(b) || a.price_raw - b.price_raw || a.order - b.order; });
        else if (mode === 'price_desc') out.sort(function (a, b) { return noPriceLast(a) - noPriceLast(b) || b.price_raw - a.price_raw || a.order - b.order; });
        else if (mode === 'score') out.sort(function (a, b) { return b.score_raw - a.score_raw || b.reviews - a.reviews || a.order - b.order; });
        else if (mode === 'stars') out.sort(function (a, b) { return b.stars - a.stars || a.order - b.order; });
        else if (mode === 'distance' && me) out.sort(function (a, b) { return distanceKm(me, a) - distanceKm(me, b); });
        else out.sort(function (a, b) { return a.order - b.order; });
        return out;
    }
    function cardHtml(h) {
        var stars = '';
        for (var i = 0; i < h.stars; i++) stars += '★';
        var rate = h.score
            ? '<span class="pbm-score">' + esc(h.score) + '</span><span>' + esc(h.label || '') + ' · ' + Number(h.reviews).toLocaleString() + (h.reviews === 1 ? ' review' : ' reviews') + '</span>'
            : '<span>No reviews yet</span>';
        var price;
        if (h.sold_out) price = '<div class="pbm-price is-none">Sold out for these dates</div>';
        else if (h.price) price = '<div class="pbm-price">' + (h.original ? '<s>' + esc(h.original) + '</s>' : '') + esc(h.price) + '<small>per night before taxes and fees</small></div>';
        else price = '<div class="pbm-price is-none">Price not listed</div>';
        var away = me ? ' · ' + distanceKm(me, h).toFixed(1) + ' km from you' : '';
        return '<div class="pbm-card' + (h.id === selectedId ? ' is-selected' : '') + '" data-card="' + h.id + '" role="button" tabindex="0" aria-label="' + esc(h.name) + '">' +
            '<img class="pbm-card-img" loading="lazy" src="' + esc(h.image) + '" alt="" onerror="this.onerror=null;this.src=\'' + CFG.placeholder + '\'">' +
            '<div class="pbm-card-main">' +
                '<h3 class="pbm-card-name">' + esc(h.name) + '</h3>' +
                '<div class="pbm-stars" aria-label="' + h.stars + ' star">' + stars + '</div>' +
                '<div class="pbm-city">' + esc(h.city) + esc(away) + '</div>' +
                '<div class="pbm-rate">' + rate + '</div>' +
                '<div class="pbm-card-foot">' + price +
                    '<a class="pbm-view" href="' + esc(h.url) + '" target="_blank" rel="noopener">View hotel</a>' +
                '</div>' +
            '</div>' +
        '</div>';
    }
    function inView() {
        if (!map || !el('pbmFollow').checked) return hotels;
        var b = map.getBounds();
        return hotels.filter(function (h) { return h.id === selectedId || b.contains([h.lat, h.lng]); });
    }
    function drawList() {
        var list = el('pbmList');
        if (!hotels.length) {
            var none = meta.total > 0 && meta.without_location > 0
                ? '<b>These hotels have no map location yet.</b>' + meta.without_location + (meta.without_location === 1 ? ' property matches' : ' properties match') + ' your search. Go back to the list to see ' + (meta.without_location === 1 ? 'it.' : 'them.')
                : '<b>No hotels match these filters.</b>Change or clear the filters to see more hotels.';
            list.innerHTML = '<div class="pbm-state">' + none +
                (activeFilterCount() ? '<br><button type="button" class="pbm-btn" data-pbm-filters>Change filters</button>' : '') + '</div>';
            el('pbmCount').innerHTML = '<b>0</b> properties on the map';
            el('pbmSub').textContent = '';
            return;
        }
        var shown = sorted(inView());
        var html = shown.map(cardHtml).join('');
        if (!shown.length) {
            html = '<div class="pbm-state"><b>No hotels in this part of the map.</b>Move or zoom out the map.<br><button type="button" class="pbm-btn" data-pbm-fit>Show all hotels</button></div>';
        }
        if (meta.without_location > 0) {
            html += '<div class="pbm-note">' + meta.without_location + (meta.without_location === 1 ? ' more property has' : ' more properties have') + ' no map location yet; see the list.</div>';
        }
        if (meta.limit && meta.total > meta.limit) {
            html += '<div class="pbm-note">The map shows the first ' + meta.limit + ' of ' + Number(meta.total).toLocaleString() + ' properties. Add filters to narrow the search.</div>';
        }
        list.innerHTML = html;
        el('pbmCount').innerHTML = shown.length === hotels.length
            ? '<b>' + hotels.length + '</b> ' + (hotels.length === 1 ? 'property' : 'properties') + ' on the map'
            : '<b>' + shown.length + '</b> of ' + hotels.length + ' in this area';
        el('pbmSub').textContent = hotels.length + (hotels.length === 1 ? ' property' : ' properties') + ' on the map';
    }

    function fitAll() {
        if (!map || !hotels.length) return;
        var pts = hotels.map(function (h) { return [h.lat, h.lng]; });
        if (pts.length === 1) map.setView(pts[0], 15);
        else map.fitBounds(L.latLngBounds(pts), { padding: [60, 60], maxZoom: 15 });
    }

    function draw() {
        loadLeaflet(function () {
            ensureMap();
            map.invalidateSize();
            if (selectedId !== null && !byId(selectedId)) selectedId = null;
            drawPins();
            el('pbmFilterCount').textContent = activeFilterCount() || '';
            var target = focusId !== null ? byId(focusId) : null;
            if (target) {
                fitOnNextDraw = false;
                map.setView([target.lat, target.lng], 15);
                focusId = null;
                select(target.id, 'pin');
            } else if (focusId !== null) {
                focusId = null;
                toast('This hotel has no map location yet.');
            }
            if (fitOnNextDraw) { fitOnNextDraw = false; fitAll(); }
            drawList();
        });
    }

    /* ── Selection and hover ── */
    function select(id, from) {
        var old = selectedId;
        if (old === id) return;
        selectedId = id;
        if (old !== null) refreshPin(old);
        if (id !== null) {
            seen[id] = 1;
            refreshPin(id);
            var h = byId(id);
            if (h && map && from === 'card' && !map.getBounds().pad(-0.15).contains([h.lat, h.lng])) map.panTo([h.lat, h.lng]);
        }
        drawList();
        if (id !== null) {
            var card = el('pbmList').querySelector('[data-card="' + id + '"]');
            if (card && from !== 'card') card.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
        }
    }
    function hover(id, on) {
        var m = markers[id];
        var pin = m && m.getElement() && m.getElement().querySelector('.pbm-pin');
        if (pin) pin.classList.toggle('is-hover', on);
        if (m) m.setZIndexOffset(on ? 2000 : (id === selectedId ? 1000 : 0));
        var card = el('pbmList').querySelector('[data-card="' + id + '"]');
        if (card) card.classList.toggle('is-hover', on);
    }

    /* ── Filters panel: the page's filter form is moved in, and put back on close ── */
    function setFilters(open) {
        var panel = el('pbmFilters');
        var body = document.querySelector('#filterSidebarRoot .pb-filter-body') || document.querySelector('#pbmFiltersHost .pb-filter-body');
        if (!body) { panel.hidden = true; return; }
        if (open && panel.hidden) {
            filterHome = document.createComment('pbm-filter-home');
            body.parentNode.insertBefore(filterHome, body);
            el('pbmFiltersHost').appendChild(body);
            panel.hidden = false;
        } else if (!open && !panel.hidden) {
            if (filterHome && filterHome.parentNode) {
                filterHome.parentNode.insertBefore(body, filterHome);
                filterHome.parentNode.removeChild(filterHome);
            }
            filterHome = null;
            panel.hidden = true;
        }
        el('pbmFilterBtn').setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    /* ── Open / close ── */
    function open(id) {
        var root = el('pbMapSearch');
        focusId = (id === undefined || id === null) ? null : Number(id);
        if (!isOpen) {
            isOpen = true;
            root.hidden = false;
            document.body.style.overflow = 'hidden';
        }
        load(false);
    }
    function close() {
        if (!isOpen) return;
        setFilters(false);
        isOpen = false;
        el('pbMapSearch').hidden = true;
        document.body.style.overflow = '';
    }

    function locate() {
        if (!navigator.geolocation) { toast('Your browser cannot share your location.'); return; }
        navigator.geolocation.getCurrentPosition(function (pos) {
            me = { lat: pos.coords.latitude, lng: pos.coords.longitude };
            meLayer.clearLayers();
            L.marker([me.lat, me.lng], { icon: L.divIcon({ className: 'pbm-pin-wrap', html: '<div class="pbm-me" style="transform:translate(-50%,-50%)"></div>', iconSize: [0, 0] }), interactive: false }).addTo(meLayer);
            var opt = el('pbmSortDistance');
            opt.hidden = false; opt.disabled = false;
            map.setView([me.lat, me.lng], Math.max(map.getZoom(), 12));
            drawList();
        }, function () {
            toast('Your location could not be read. Allow location access in the browser and try again.');
        }, { enableHighAccuracy: true, timeout: 10000 });
    }

    /* ── Events ── */
    document.addEventListener('click', function (e) {
        if (!isOpen) return;
        var t = e.target;
        if (t.closest('#pbmBack') || t.closest('#pbmClose')) { close(); return; }
        if (t.closest('#pbmFilterBtn')) { setFilters(el('pbmFilters').hidden); return; }
        if (t.closest('#pbmFiltersClose') || t.closest('#pbmFiltersDone')) { setFilters(false); return; }
        if (t.closest('[data-pbm-filters]')) { setFilters(true); return; }
        if (t.closest('#pbmFit') || t.closest('[data-pbm-fit]')) { fitAll(); return; }
        if (t.closest('#pbmLocate')) { locate(); return; }
        if (t.closest('[data-pbm-retry]')) { load(true); return; }
        if (t.closest('.pbm-view')) return; // the hotel link opens in a new tab
        var card = t.closest('[data-card]');
        if (card) { select(Number(card.getAttribute('data-card')), 'card'); return; }
        // "Clear all" in the moved filter form reloads the page: come back to the map afterwards.
        var clear = t.closest('#pbmFiltersHost .pb-filter-head a');
        if (clear && clear.href && clear.href.indexOf('#') === -1) clear.href += '#map';
    }, true);

    document.addEventListener('keydown', function (e) {
        if (!isOpen) return;
        if (e.key === 'Escape') {
            if (!el('pbmFilters').hidden) setFilters(false); else close();
            return;
        }
        if ((e.key === 'Enter' || e.key === ' ') && e.target && e.target.matches && e.target.matches('[data-card]')) {
            e.preventDefault();
            select(Number(e.target.getAttribute('data-card')), 'card');
        }
    });
    document.addEventListener('mouseover', function (e) {
        if (!isOpen) return;
        var card = e.target.closest && e.target.closest('[data-card]');
        if (card && !card.contains(e.relatedTarget)) hover(Number(card.getAttribute('data-card')), true);
    });
    document.addEventListener('mouseout', function (e) {
        if (!isOpen) return;
        var card = e.target.closest && e.target.closest('[data-card]');
        if (card && !card.contains(e.relatedTarget)) hover(Number(card.getAttribute('data-card')), false);
    });
    el('pbmSort').addEventListener('change', drawList);
    el('pbmFollow').addEventListener('change', drawList);
    window.addEventListener('resize', function () { if (isOpen && map) map.invalidateSize(); });

    // The filters changed (AJAX): reload the hotels on the map.
    document.addEventListener('search:results-updated', function () {
        if (isOpen) load(false); else loadedQuery = null;
    });

    window.openPbMapModal = function () { open(null); };
    window.openHotelOnMap = function (id) { open(id); };

    if (window.location.hash === '#map') {
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { open(null); });
        else open(null);
    }
})();
</script>
