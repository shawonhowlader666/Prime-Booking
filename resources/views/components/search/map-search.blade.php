{{--
    Full-screen map search for the results page.
    - Shows every hotel that matches the current search and filters (GET /search?map=1), not only this page.
    - Left: hotel list (photo gallery, wishlist heart, rating, location score, price); right: map with price pins.
    - Sort, "Search on map" (hotels and areas of this search), "update list as I move the map", my location.
    - The Filters panel is the page's own filter form moved in while the map is open, so the same filters
      and the same code apply; the map reloads after each change (event "search:results-updated").
    Opened by window.openPbMapModal() and window.openHotelOnMap(id).
--}}
<style>
    #pbMapSearch { position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 1000000; background: rgba(0,0,0,.6); padding: 16px 20px; display: flex;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #2a2a2e; font-size: 14px; line-height: 1.35; }
    #pbMapSearch[hidden] { display: none; }
    #pbMapSearch *, #pbMapSearch *::before, #pbMapSearch *::after { box-sizing: border-box; }
    #pbMapSearch button { font-family: inherit; }
    .pbm-dialog { flex: 1 1 auto; min-width: 0; display: flex; flex-direction: column; background: #fff; border-radius: 4px; overflow: hidden; box-shadow: 0 8px 40px rgba(0,0,0,.35); }

    .pbm-head { flex: 0 0 48px; display: flex; align-items: center; justify-content: flex-end; padding: 0 12px; }
    .pbm-close { width: 40px; height: 40px; border: 0; background: none; cursor: pointer; border-radius: 20px; color: #2067e1; display: inline-flex; align-items: center; justify-content: center; }
    .pbm-close:hover { background: #eef4fd; }

    .pbm-body { flex: 1 1 auto; min-height: 0; display: flex; position: relative; }
    .pbm-side { flex: 0 0 56%; max-width: 760px; display: flex; flex-direction: column; min-height: 0; position: relative; }
    .pbm-tools { flex: 0 0 auto; padding: 0 16px 12px; }
    .pbm-filterbtn { display: inline-flex; align-items: center; gap: 10px; height: 40px; padding: 0 20px 0 16px; border: 0; border-radius: 20px; background: #2067e1; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; }
    .pbm-filterbtn:hover { background: #1856c0; }
    .pbm-badge { display: inline-block; min-width: 20px; height: 20px; line-height: 20px; padding: 0 6px; border-radius: 10px; background: #fff; color: #2067e1; font-size: 12px; text-align: center; }
    .pbm-badge:empty { display: none; }
    .pbm-count { margin-top: 14px; font-size: 16px; color: #2a2a2e; }
    .pbm-nights { display: flex; align-items: center; gap: 6px; margin-top: 4px; font-size: 16px; color: #2a2a2e; }
    .pbm-nights:empty { display: none; }

    .pbm-sortbox { position: relative; margin-top: 14px; }
    .pbm-sortbtn { position: relative; width: 100%; height: 46px; display: flex; align-items: center; justify-content: space-between; padding: 0 14px; border: 1px solid #8a8f99; border-radius: 4px; background: #fff; color: #2a2a2e; font-size: 16px; cursor: pointer; text-align: left; }
    .pbm-sortbtn:hover, .pbm-sortbtn[aria-expanded="true"] { border-color: #2a2a2e; }
    .pbm-sortbtn::before { content: attr(data-label); position: absolute; top: -9px; left: 10px; padding: 0 4px; background: #fff; font-size: 12px; color: #5e6b82; line-height: 16px; }
    .pbm-caret { width: 0; height: 0; border-left: 6px solid transparent; border-right: 6px solid transparent; border-top: 7px solid #2a2a2e; transition: transform .15s; }
    .pbm-sortbtn[aria-expanded="true"] .pbm-caret { transform: rotate(180deg); }
    .pbm-sortmenu { position: absolute; z-index: 40; left: 0; right: 0; top: calc(100% + 6px); background: #fff; border-radius: 4px; box-shadow: 0 4px 18px rgba(0,0,0,.2); padding: 8px 0; margin: 0; list-style: none; }
    .pbm-sortmenu[hidden] { display: none; }
    .pbm-sortmenu li { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; font-size: 16px; cursor: pointer; }
    .pbm-sortmenu li:hover, .pbm-sortmenu li.is-focus { background: #f2f5fa; }
    .pbm-sortmenu li[aria-selected="true"] { font-weight: 700; }
    .pbm-sortmenu li[aria-selected="true"]::after { content: ""; width: 14px; height: 8px; border-left: 2.5px solid #2067e1; border-bottom: 2.5px solid #2067e1; transform: rotate(-45deg) translate(1px, -3px); }
    .pbm-sortmenu li[hidden] { display: none; }

    .pbm-list { flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 4px 16px 16px; overscroll-behavior: contain; }

    /* Hotel card */
    .pbm-card { display: grid; grid-template-columns: 238px minmax(0, 1fr) 196px; min-height: 220px; margin: 0 0 16px; background: #fff; border: 1px solid #dddfe2; border-radius: 4px; overflow: hidden; cursor: pointer; transition: box-shadow .15s ease, border-color .15s ease; }
    .pbm-card:hover, .pbm-card.is-hover { box-shadow: 0 2px 12px rgba(0,0,0,.14); }
    .pbm-card.is-selected { border-color: #2067e1; box-shadow: inset 0 0 0 1px #2067e1, 0 2px 12px rgba(32,103,225,.18); }
    .pbm-card.is-selected .pbm-card-name a { text-decoration: underline; }

    .pbm-gal { position: relative; background: #eef1f6; min-height: 220px; }
    .pbm-gal img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; display: block; }
    .pbm-heart { position: absolute; z-index: 2; top: 12px; right: 12px; width: 36px; height: 36px; border: 0; border-radius: 50%; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.25); cursor: pointer; display: flex; align-items: center; justify-content: center; color: #2a2a2e; padding: 0; }
    .pbm-heart.is-saved { color: #e12d2d; }
    .pbm-heart.is-saved svg { fill: currentColor; }
    .pbm-galbtn { position: absolute; z-index: 2; top: 50%; width: 32px; height: 32px; margin-top: -16px; border: 0; border-radius: 50%; background: rgba(255,255,255,.95); box-shadow: 0 1px 4px rgba(0,0,0,.3); cursor: pointer; display: flex; align-items: center; justify-content: center; color: #2a2a2e; padding: 0; }
    .pbm-galbtn[data-dir="1"] { right: 12px; }
    .pbm-galbtn[data-dir="-1"] { left: 12px; }
    .pbm-galbtn[hidden] { display: none; }
    .pbm-galno { position: absolute; z-index: 2; left: 12px; bottom: 12px; padding: 3px 9px; border-radius: 12px; background: rgba(0,0,0,.65); color: #fff; font-size: 12.5px; font-weight: 700; }

    .pbm-mid { padding: 14px 16px; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
    .pbm-card-name { margin: 0; font-size: 20px; line-height: 1.2; font-weight: 700; color: #2a2a2e; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .pbm-card-name a { color: inherit !important; text-decoration: none; }
    .pbm-card-name a:hover { text-decoration: underline; }
    .pbm-class { display: flex; align-items: center; gap: 6px; font-size: 13px; color: #2a2a2e; }
    .pbm-stars { color: #d46b08; font-size: 14px; letter-spacing: 1px; }
    .pbm-loc { display: flex; align-items: flex-start; gap: 4px; font-size: 13px; }
    .pbm-loc svg { flex: 0 0 auto; margin-top: 1px; color: #2067e1; }
    .pbm-loc span { color: #2067e1; font-weight: 600; }
    .pbm-loc button { border: 0; background: none; padding: 0; color: #2067e1; font-size: 13px; font-weight: 600; cursor: pointer; }
    .pbm-loc button:hover { text-decoration: underline; }
    .pbm-landmark { font-size: 12.5px; color: #5e6b82; padding-left: 18px; }
    .pbm-left { align-self: flex-start; margin-top: 4px; padding: 2px 8px; border-radius: 2px; background: #c0392b; color: #fff; font-size: 12.5px; font-weight: 600; }
    .pbm-perk { display: flex; align-items: center; gap: 6px; font-size: 13px; color: #2067e1; }
    .pbm-snippet { font-size: 12.5px; color: #5e6b82; font-style: italic; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }

    .pbm-right { border-left: 1px solid #dddfe2; padding: 14px 16px; text-align: right; display: flex; flex-direction: column; align-items: flex-end; text-decoration: none !important; color: inherit !important; }
    .pbm-review { display: flex; align-items: center; gap: 6px; }
    .pbm-score { display: inline-block; min-width: 28px; padding: 2px 5px; border-radius: 4px 4px 0 4px; background: #2067e1; color: #fff; font-weight: 700; font-size: 14px; text-align: center; }
    .pbm-label { color: #2067e1; font-weight: 700; font-size: 15px; }
    .pbm-reviews { font-size: 14px; color: #5e6b82; }
    .pbm-locscore { margin-top: 2px; font-size: 14px; font-weight: 700; color: #2a2a2e; }
    .pbm-noreview { font-size: 13px; color: #5e6b82; }
    .pbm-pricebox { margin-top: auto; padding-top: 10px; }
    .pbm-pernight { font-size: 11px; color: #2a2a2e; white-space: nowrap; }
    .pbm-was { font-size: 16px; }
    .pbm-was s { color: #e12d2d; font-weight: 700; font-size: 18px; }
    .pbm-was b { color: #e12d2d; font-weight: 400; margin-left: 4px; }
    .pbm-price { white-space: nowrap; line-height: 1.15; }
    .pbm-price span { font-size: 20px; color: #5e6b82; }
    .pbm-price b { font-size: 24px; color: #e12d2d; margin-left: 4px; }
    .pbm-price.is-none { color: #5e6b82; font-size: 13px; }
    .pbm-free { margin-top: 2px; font-size: 12.5px; font-weight: 600; color: #08833b; }

    .pbm-note { font-size: 12.5px; color: #5e6b82; padding: 6px 4px; }
    .pbm-state { padding: 36px 16px; text-align: center; color: #5e6b82; font-size: 14px; }
    .pbm-state b { display: block; color: #2a2a2e; font-size: 15px; margin-bottom: 6px; }
    .pbm-btn { display: inline-flex; align-items: center; gap: 8px; height: 36px; margin-top: 14px; padding: 0 14px; border: 1px solid #c4cad6; background: #fff; color: #2a2a2e; font-size: 13.5px; font-weight: 700; border-radius: 18px; cursor: pointer; white-space: nowrap; }
    .pbm-btn:hover { border-color: #2067e1; color: #2067e1; }
    .pbm-spin { width: 28px; height: 28px; margin: 0 auto 12px; border: 3px solid #dbe5f7; border-top-color: #2067e1; border-radius: 50%; animation: pbm-spin .8s linear infinite; }
    @keyframes pbm-spin { to { transform: rotate(360deg); } }

    /* Map */
    .pbm-mapwrap { flex: 1 1 auto; min-width: 0; position: relative; background: #eef2f7; }
    #pbmMap { position: absolute; top: 0; right: 0; bottom: 0; left: 0; }
    .pbm-find { position: absolute; z-index: 520; top: 20px; right: 16px; width: 300px; max-width: calc(100% - 32px); }
    .pbm-findbox { display: flex; align-items: center; gap: 10px; height: 50px; padding: 0 18px; border-radius: 25px; background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,.22); }
    .pbm-findbox svg { flex: 0 0 auto; color: #2a2a2e; }
    .pbm-findbox input { flex: 1 1 auto; min-width: 0; border: 0; outline: 0; background: transparent; font-size: 16px; color: #2a2a2e; }
    .pbm-findlist { margin-top: 6px; background: #fff; border-radius: 8px; box-shadow: 0 4px 18px rgba(0,0,0,.2); max-height: 320px; overflow-y: auto; padding: 6px 0; }
    .pbm-findlist[hidden] { display: none; }
    .pbm-findlist div { padding: 9px 16px; cursor: pointer; font-size: 14px; }
    .pbm-findlist div small { display: block; color: #5e6b82; font-size: 12px; }
    .pbm-findlist div:hover, .pbm-findlist div.is-focus { background: #f2f5fa; }
    .pbm-findlist p { margin: 0; padding: 10px 16px; color: #5e6b82; font-size: 13px; }
    .pbm-follow { position: absolute; z-index: 510; left: 16px; top: 20px; display: flex; align-items: center; gap: 8px; background: #fff; border-radius: 20px; padding: 8px 14px; box-shadow: 0 2px 10px rgba(0,0,0,.2); font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap; user-select: none; }
    .pbm-follow input { width: 16px; height: 16px; margin: 0; accent-color: #2067e1; cursor: pointer; }
    .pbm-mapbtns { position: absolute; z-index: 500; right: 16px; bottom: 140px; display: flex; flex-direction: column; gap: 8px; }
    .pbm-mapbtn { width: 44px; height: 44px; border: 0; border-radius: 4px; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.25); cursor: pointer; display: flex; align-items: center; justify-content: center; color: #2a2a2e; }
    .pbm-mapbtn:hover { color: #2067e1; }
    #pbMapSearch .leaflet-bottom.leaflet-right .leaflet-control-zoom { margin: 0 16px 30px 0; border: 0; box-shadow: 0 2px 8px rgba(0,0,0,.25); }
    #pbMapSearch .leaflet-control-zoom a { width: 44px; height: 44px; line-height: 42px; font-size: 26px; font-weight: 400; color: #5e6b82; }
    #pbMapSearch .leaflet-control-zoom a:hover { color: #2a2a2e; }
    .pbm-toast { position: absolute; z-index: 600; left: 50%; bottom: 20px; transform: translateX(-50%); background: #2a2a2e; color: #fff; padding: 8px 14px; border-radius: 6px; font-size: 13px; max-width: 86%; text-align: center; }
    .pbm-toast[hidden] { display: none; }

    .pbm-pin-wrap { background: none; border: 0; }
    .pbm-pin { position: absolute; left: 0; top: 0; transform: translate(-50%, -100%); margin-top: -6px; background: #fff; color: #2067e1; border-radius: 6px; padding: 4px 9px; font: 700 13.5px/1.3 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; white-space: nowrap; box-shadow: 0 1px 5px rgba(0,0,0,.35); cursor: pointer; }
    .pbm-pin::after { content: ""; position: absolute; left: 50%; bottom: -4px; width: 8px; height: 8px; margin-left: -4px; background: inherit; transform: rotate(45deg); box-shadow: 2px 2px 2px rgba(0,0,0,.12); }
    .pbm-pin.is-deal { color: #08833b; }
    .pbm-pin.is-seen { color: #5e6b82; }
    .pbm-pin.is-out { color: #5e6b82; font-weight: 600; }
    .pbm-pin.is-hover, .pbm-pin.is-selected { background: #2067e1; color: #fff; transform: translate(-50%, -100%) scale(1.08); }
    .pbm-pin.is-deal.is-hover, .pbm-pin.is-deal.is-selected { background: #08833b; }
    .pbm-me { width: 16px; height: 16px; border-radius: 50%; background: #2067e1; border: 3px solid #fff; box-shadow: 0 0 0 2px rgba(32,103,225,.35), 0 1px 4px rgba(0,0,0,.4); }

    /* Filters panel: holds the page's filter form while the map is open. */
    .pbm-filters { position: absolute; z-index: 700; top: 0; bottom: 0; left: 0; width: 392px; max-width: 100%; background: #fff; border-right: 1px solid #e5e7eb; box-shadow: 4px 0 18px rgba(0,0,0,.14); display: flex; flex-direction: column; }
    .pbm-filters[hidden] { display: none; }
    .pbm-filters-head { flex: 0 0 auto; display: flex; align-items: center; justify-content: space-between; padding: 6px 8px 6px 16px; border-bottom: 1px solid #e5e7eb; font-size: 15px; font-weight: 700; }
    .pbm-filters-host { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; border: 0 !important; border-radius: 0 !important; margin: 0 !important; overflow: hidden; }
    .pbm-filters-host .pb-filter-body { scrollbar-width: thin; }
    .pbm-filters-host .pb-filter-body::-webkit-scrollbar { display: block; width: 8px; }
    .pbm-filters-host .pb-filter-body::-webkit-scrollbar-thumb { background: #cfd6e2; border-radius: 4px; }
    .pbm-filters-foot { flex: 0 0 auto; padding: 10px 16px; border-top: 1px solid #e5e7eb; }
    .pbm-done { display: block; width: 100%; padding: 10px; border: 0; border-radius: 20px; background: #2067e1; color: #fff; font-size: 14px; font-weight: 700; cursor: pointer; }

    @media (max-width: 1100px) {
        .pbm-card { grid-template-columns: 180px minmax(0, 1fr) 160px; }
        .pbm-card-name { font-size: 17px; }
    }
    @media (max-width: 860px) {
        #pbMapSearch { padding: 0; }
        .pbm-dialog { border-radius: 0; }
        .pbm-head { flex-basis: 44px; }
        .pbm-body { display: block; }
        .pbm-mapwrap { position: absolute; top: 0; right: 0; bottom: 0; left: 0; }
        .pbm-side { position: absolute; z-index: 550; left: 0; right: 0; bottom: 0; max-width: none; pointer-events: none; }
        .pbm-tools { display: none; }
        .pbm-list { display: flex; gap: 10px; overflow-x: auto; overflow-y: hidden; padding: 0 12px 14px; scroll-snap-type: x mandatory; pointer-events: auto; scrollbar-width: none; }
        .pbm-list::-webkit-scrollbar { display: none; }
        .pbm-card { flex: 0 0 88%; max-width: 400px; margin: 0; min-height: 0; grid-template-columns: 110px minmax(0, 1fr); scroll-snap-align: center; box-shadow: 0 3px 14px rgba(0,0,0,.25); }
        .pbm-gal { min-height: 150px; grid-row: 1 / span 2; }
        .pbm-heart { top: 6px; right: 6px; width: 30px; height: 30px; }
        .pbm-galbtn { display: none; }
        .pbm-mid { padding: 8px 10px 0; }
        .pbm-card-name { font-size: 15px; }
        .pbm-landmark, .pbm-snippet, .pbm-perk { display: none; }
        .pbm-right { border-left: 0; padding: 4px 10px 8px; align-items: flex-start; text-align: left; }
        .pbm-locscore, .pbm-pernight { display: none; }
        .pbm-price b { font-size: 18px; }
        .pbm-price span { font-size: 14px; }
        .pbm-note { display: none; }
        .pbm-state { flex: 1 0 100%; background: #fff; border-radius: 8px; padding: 18px 12px; box-shadow: 0 3px 14px rgba(0,0,0,.25); }
        .pbm-find { top: 8px; right: 8px; left: 8px; width: auto; max-width: none; }
        .pbm-findbox { height: 42px; }
        .pbm-follow { top: 58px; left: 8px; font-size: 12px; padding: 6px 12px; }
        .pbm-mapbtns { bottom: 200px; right: 8px; }
        #pbMapSearch .leaflet-control-zoom { display: none; }
        #pbMapSearch .leaflet-control-attribution { font-size: 9px; }
        .pbm-filters { width: 100%; border: 0; }
        .pbm-toast { bottom: 200px; }
        .pbm-head { justify-content: space-between; padding: 0 8px; }
        .pbm-mfilter { display: inline-flex !important; height: 34px; font-size: 14px; padding: 0 14px 0 12px; }
    }
    .pbm-mfilter { display: none !important; }
    @media (max-width: 860px) { .pbm-mfilter { display: inline-flex !important; } }
</style>

<div id="pbMapSearch" role="dialog" aria-modal="true" aria-label="Search on map" hidden>
  <div class="pbm-dialog">
    <div class="pbm-head">
        <button type="button" class="pbm-filterbtn pbm-mfilter" data-pbm-filterbtn aria-controls="pbmFilters">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 7h11M18 7h3M3 17h3M10 17h11"/><circle cx="16" cy="7" r="2.2"/><circle cx="8" cy="17" r="2.2"/></svg>
            Filters
        </button>
        <button type="button" class="pbm-close" id="pbmClose" aria-label="Close map">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>
        </button>
    </div>

    <div class="pbm-body">
        <div class="pbm-side">
            <div class="pbm-tools">
                <button type="button" class="pbm-filterbtn" id="pbmFilterBtn" aria-controls="pbmFilters" aria-expanded="false">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 7h11M18 7h3M3 17h3M10 17h11"/><circle cx="16" cy="7" r="2.2"/><circle cx="8" cy="17" r="2.2"/></svg>
                    Filters <span class="pbm-badge" id="pbmFilterCount"></span>
                </button>
                <div class="pbm-count" id="pbmCount" aria-live="polite"></div>
                <div class="pbm-nights" id="pbmNights"></div>
                <div class="pbm-sortbox">
                    <button type="button" class="pbm-sortbtn" id="pbmSortBtn" data-label="Sort by" aria-haspopup="listbox" aria-expanded="false">
                        <span id="pbmSortText">Recommended</span><i class="pbm-caret" aria-hidden="true"></i>
                    </button>
                    <ul class="pbm-sortmenu" id="pbmSortMenu" role="listbox" aria-label="Sort by" hidden>
                        <li role="option" data-sort="match" aria-selected="true">Recommended</li>
                        <li role="option" data-sort="price_asc" aria-selected="false">Lowest price first</li>
                        <li role="option" data-sort="price_desc" aria-selected="false">Highest price first</li>
                        <li role="option" data-sort="score" aria-selected="false">Guest rating</li>
                        <li role="option" data-sort="stars" aria-selected="false">Star rating</li>
                        <li role="option" data-sort="distance" aria-selected="false" id="pbmSortDistance" hidden>Distance from me</li>
                    </ul>
                </div>
            </div>
            <div class="pbm-list" id="pbmList"></div>
        </div>

        <div class="pbm-mapwrap">
            <div id="pbmMap"></div>
            <div class="pbm-find">
                <div class="pbm-findbox">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7"/><path d="M15.6 15.6 21 21"/></svg>
                    <input type="text" id="pbmFind" placeholder="Search on map" aria-label="Search on map" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="pbmFindList">
                </div>
                <div class="pbm-findlist" id="pbmFindList" role="listbox" hidden></div>
            </div>
            <label class="pbm-follow"><input type="checkbox" id="pbmFollow" checked> Update list as I move the map</label>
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
                <button type="button" class="pbm-close" id="pbmFiltersClose" aria-label="Close filters">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>
                </button>
            </div>
            <div class="pb-filter pbm-filters-host" id="pbmFiltersHost"></div>
            <div class="pbm-filters-foot">
                <button type="button" class="pbm-done" id="pbmFiltersDone">Show hotels</button>
            </div>
        </div>
    </div>
  </div>
</div>

<script>
(function () {
    var CFG = {
        searchUrl: @json(route('search.index')),
        wishlistUrl: @json(route('wishlist.toggle')),
        loginUrl: @json(route('login')),
        csrf: @json(csrf_token()),
        leafletJs: @json(asset('js/vendor/leaflet-1.9.4/leaflet.js')),
        leafletCss: @json(asset('js/vendor/leaflet-1.9.4/leaflet.css')),
        placeholder: @json(asset('images/placeholder-hotel.svg'))
    };
    var ICON = {
        heart: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-9.2-9.3C1.6 7.8 3.8 4.5 7.2 4.5c2 0 3.6 1.1 4.8 2.8 1.2-1.7 2.8-2.8 4.8-2.8 3.4 0 5.6 3.3 4.4 6.7-1.7 4.7-9.2 9.3-9.2 9.3z"/></svg>',
        next: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>',
        prev: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>',
        pin: '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>',
        card: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/><path d="M4 20 20 4" stroke-width="1.6"/></svg>',
        cal: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 9.5h17M8 3v4M16 3v4M7.5 13h2M11 13h2M14.5 13h2M7.5 16.5h2M11 16.5h2"/></svg>'
    };

    var map = null, layer = null, meLayer = null;
    var hotels = [], meta = { total: 0, without_location: 0, limit: 0 };
    var markers = {}, seen = {}, imgIdx = {};
    var selectedId = null, focusId = null, me = null, sortMode = 'match';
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
    // "BDT 1,235" -> currency and amount, styled apart on the card.
    function priceParts(text) {
        var m = String(text || '').match(/^(\D*?)\s*([\d.,]+)\s*(\D*)$/);
        return m ? { cur: (m[1] || m[3] || '').trim(), num: m[2] } : { cur: '', num: String(text || '') };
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

    /* ── Stay dates line: "1 night (Dec 25 – Dec 26)" ── */
    function drawNights() {
        var box = el('pbmNights');
        var q = new URLSearchParams(window.location.search);
        var a = (el('checkInHiddenInput') || {}).value || q.get('check_in') || q.get('checkin');
        var b = (el('checkOutHiddenInput') || {}).value || q.get('check_out') || q.get('checkout');
        if (!a || !b) { box.innerHTML = ''; return; }
        var d1 = new Date(a + 'T00:00:00'), d2 = new Date(b + 'T00:00:00');
        var n = Math.round((d2 - d1) / 86400000);
        if (!(n > 0)) { box.innerHTML = ''; return; }
        var f = function (d) { return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); };
        box.innerHTML = ICON.cal + '<span>' + n + (n === 1 ? ' night' : ' nights') + ' (' + f(d1) + ' – ' + f(d2) + ')</span>';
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
                hotels.forEach(function (h, i) { h.order = i; if (!h.images || !h.images.length) h.images = [h.image]; });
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
        var cls = 'pbm-pin' + (h.sold_out ? ' is-out' : (h.discount > 0 ? ' is-deal' : '')) + (seen[h.id] && h.id !== selectedId ? ' is-seen' : '') + (h.id === selectedId ? ' is-selected' : '');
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
        var mode = sortMode;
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
    function galleryHtml(h) {
        var i = imgIdx[h.id] || 0, n = h.images.length;
        return '<div class="pbm-gal">' +
            '<img loading="lazy" src="' + esc(h.images[i]) + '" alt="' + esc(h.name) + '" onerror="this.onerror=null;this.src=\'' + CFG.placeholder + '\'">' +
            '<button type="button" class="pbm-heart' + (h.saved ? ' is-saved' : '') + '" data-heart="' + h.id + '" aria-pressed="' + (h.saved ? 'true' : 'false') + '" aria-label="' + (h.saved ? 'Remove from saved' : 'Save') + '">' + ICON.heart + '</button>' +
            (n > 1 ? '<button type="button" class="pbm-galbtn" data-gal="' + h.id + '" data-dir="-1" aria-label="Previous photo"' + (i === 0 ? ' hidden' : '') + '>' + ICON.prev + '</button>' +
                     '<button type="button" class="pbm-galbtn" data-gal="' + h.id + '" data-dir="1" aria-label="Next photo"' + (i === n - 1 ? ' hidden' : '') + '>' + ICON.next + '</button>' +
                     '<span class="pbm-galno">' + (i + 1) + '/' + n + '</span>' : '') +
        '</div>';
    }
    function cardHtml(h) {
        var stars = '';
        for (var i = 0; i < h.stars; i++) stars += '★';
        var kind = h.type ? (h.stars ? h.stars + '-star ' + h.type : h.type) : (h.stars ? h.stars + '-star' : '');
        var place = [h.area, h.city].filter(Boolean).join(', ');
        var away = me ? distanceKm(me, h).toFixed(1) + ' km from you' : '';

        var mid = '<div class="pbm-mid">' +
            '<h3 class="pbm-card-name"><a href="' + esc(h.url) + '" target="_blank" rel="noopener">' + esc(h.name) + '</a></h3>' +
            ((stars || kind) ? '<div class="pbm-class">' + (stars ? '<span class="pbm-stars" aria-label="' + h.stars + ' star">' + stars + '</span>' : '') + '<span>' + esc(kind) + '</span></div>' : '') +
            '<div class="pbm-loc">' + ICON.pin + '<div>' + (place ? '<span>' + esc(place) + '</span> - ' : '') + '<button type="button" data-onmap="' + h.id + '">View on map</button></div></div>' +
            ((h.landmark || away) ? '<div class="pbm-landmark">' + esc([h.landmark, away].filter(Boolean).join(' · ')) + '</div>' : '') +
            (h.rooms_left ? '<span class="pbm-left">' + h.rooms_left + ' still available</span>' : '') +
            (h.no_card ? '<div class="pbm-perk">' + ICON.card + 'Book without a credit card</div>' : '') +
            (h.snippet ? '<div class="pbm-snippet">' + esc(h.snippet) + '</div>' : '') +
        '</div>';

        var review = h.score
            ? '<div class="pbm-review"><span class="pbm-score">' + esc(h.score) + '</span><span class="pbm-label">' + esc(h.label || '') + '</span></div>' +
              '<div class="pbm-reviews">' + Number(h.reviews).toLocaleString() + (h.reviews === 1 ? ' review' : ' reviews') + '</div>'
            : '<div class="pbm-noreview">No reviews yet</div>';
        if (h.loc_score) review += '<div class="pbm-locscore">' + esc(h.loc_score) + ' Location score</div>';

        var price;
        if (h.sold_out) price = '<div class="pbm-price is-none">Sold out for these dates</div>';
        else if (h.price) {
            var p = priceParts(h.price), o = priceParts(h.original);
            price = '<div class="pbm-pernight">Per night before taxes and fees</div>' +
                (h.original ? '<div class="pbm-was"><s>' + esc(o.num) + '</s>' + (h.discount ? '<b>-' + h.discount + '%</b>' : '') + '</div>' : '') +
                '<div class="pbm-price"><span>' + esc(p.cur) + '</span><b>' + esc(p.num) + '</b></div>' +
                (h.free_cancel ? '<div class="pbm-free">+ FREE CANCELLATION</div>' : '');
        } else price = '<div class="pbm-price is-none">Price not listed</div>';

        return '<div class="pbm-card' + (h.id === selectedId ? ' is-selected' : '') + '" data-card="' + h.id + '" role="button" tabindex="0" aria-label="' + esc(h.name) + '">' +
            galleryHtml(h) + mid +
            '<a class="pbm-right" href="' + esc(h.url) + '" target="_blank" rel="noopener" aria-label="See ' + esc(h.name) + '">' + review + '<div class="pbm-pricebox">' + price + '</div></a>' +
        '</div>';
    }
    function inView() {
        if (!map || !el('pbmFollow').checked) return hotels;
        var b = map.getBounds();
        return hotels.filter(function (h) { return h.id === selectedId || b.contains([h.lat, h.lng]); });
    }
    function plural(n, one, many) { return Number(n).toLocaleString() + ' ' + (n === 1 ? one : many); }
    function drawList() {
        var list = el('pbmList');
        if (!hotels.length) {
            var none = meta.total > 0 && meta.without_location > 0
                ? '<b>These hotels have no map location yet.</b>' + meta.without_location + (meta.without_location === 1 ? ' property matches' : ' properties match') + ' your search. Close the map to see ' + (meta.without_location === 1 ? 'it.' : 'them.')
                : '<b>No hotels match these filters.</b>Change or clear the filters to see more hotels.';
            list.innerHTML = '<div class="pbm-state">' + none +
                (activeFilterCount() ? '<br><button type="button" class="pbm-btn" data-pbm-filters>Change filters</button>' : '') + '</div>';
            el('pbmCount').textContent = '0 properties available';
            return;
        }
        var shown = sorted(inView());
        var html = shown.map(cardHtml).join('');
        if (!shown.length) {
            html = '<div class="pbm-state"><b>No hotels in this part of the map.</b>Move or zoom out the map.<br><button type="button" class="pbm-btn" data-pbm-fit>Show all hotels</button></div>';
        }
        if (meta.without_location > 0) {
            html += '<div class="pbm-note">' + meta.without_location + (meta.without_location === 1 ? ' more property has' : ' more properties have') + ' no map location yet; close the map to see the full list.</div>';
        }
        if (meta.limit && meta.total > meta.limit) {
            html += '<div class="pbm-note">The map shows the first ' + meta.limit + ' of ' + Number(meta.total).toLocaleString() + ' properties. Add filters to narrow the search.</div>';
        }
        list.innerHTML = html;
        el('pbmCount').textContent = shown.length === hotels.length
            ? plural(hotels.length, 'property', 'properties') + ' available'
            : plural(shown.length, 'property', 'properties') + ' in this area (of ' + Number(hotels.length).toLocaleString() + ')';
    }

    function fitAll() {
        if (!map || !hotels.length) return;
        fitTo(hotels);
    }
    function fitTo(list) {
        var pts = list.map(function (h) { return [h.lat, h.lng]; });
        if (pts.length === 1) map.setView(pts[0], 15);
        else map.fitBounds(L.latLngBounds(pts), { padding: [60, 60], maxZoom: 15 });
    }

    function draw() {
        loadLeaflet(function () {
            ensureMap();
            map.invalidateSize();
            if (selectedId !== null && !byId(selectedId)) selectedId = null;
            drawPins();
            drawNights();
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

    /* ── Photo gallery on a card (no list redraw) ── */
    function stepGallery(id, dir) {
        var h = byId(id);
        if (!h) return;
        var n = h.images.length, i = Math.min(n - 1, Math.max(0, (imgIdx[id] || 0) + dir));
        imgIdx[id] = i;
        var card = el('pbmList').querySelector('[data-card="' + id + '"]');
        if (!card) return;
        var gal = card.querySelector('.pbm-gal');
        gal.outerHTML = galleryHtml(h);
    }

    /* ── Wishlist heart ── */
    function toggleSaved(id, btn) {
        var h = byId(id);
        if (!h || btn.disabled) return;
        btn.disabled = true;
        var body = new FormData();
        body.append('property_id', id);
        fetch(CFG.wishlistUrl, { method: 'POST', body: body, credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': CFG.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().then(function (d) { return { status: r.status, d: d }; }); })
            .then(function (res) {
                btn.disabled = false;
                if (res.status === 401) { window.location.href = (res.d && res.d.redirect) || CFG.loginUrl; return; }
                if (!res.d || !res.d.success) { toast('Could not update your saved hotels. Please try again.'); return; }
                h.saved = !!res.d.is_wishlisted;
                btn.classList.toggle('is-saved', h.saved);
                btn.setAttribute('aria-pressed', h.saved ? 'true' : 'false');
                btn.setAttribute('aria-label', h.saved ? 'Remove from saved' : 'Save');
                toast(h.saved ? 'Saved to your wishlist.' : 'Removed from your wishlist.');
            })
            .catch(function () { btn.disabled = false; toast('Could not update your saved hotels. Please try again.'); });
    }

    /* ── Sort menu ── */
    function setSortMenu(open) {
        el('pbmSortMenu').hidden = !open;
        el('pbmSortBtn').setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    function chooseSort(mode) {
        sortMode = mode;
        el('pbmSortMenu').querySelectorAll('[data-sort]').forEach(function (li) {
            var on = li.getAttribute('data-sort') === mode;
            li.setAttribute('aria-selected', on ? 'true' : 'false');
            if (on) el('pbmSortText').textContent = li.textContent;
        });
        setSortMenu(false);
        drawList();
        el('pbmList').scrollTop = 0;
    }

    /* ── Search on map: hotels and areas of this search ── */
    var findActive = -1;
    function findItems(q) {
        q = q.trim().toLowerCase();
        if (!q) return [];
        var places = {}, out = [];
        hotels.forEach(function (h) {
            [h.area, h.city].forEach(function (p) {
                if (p && p.toLowerCase().indexOf(q) !== -1) {
                    var k = p.toLowerCase();
                    (places[k] = places[k] || { name: p, list: [] }).list.push(h);
                }
            });
        });
        Object.keys(places).slice(0, 5).forEach(function (k) { out.push({ kind: 'place', name: places[k].name, list: places[k].list }); });
        hotels.filter(function (h) { return h.name.toLowerCase().indexOf(q) !== -1; }).slice(0, 8)
            .forEach(function (h) { out.push({ kind: 'hotel', name: h.name, hotel: h }); });
        return out;
    }
    var findResults = [];
    function drawFind() {
        var box = el('pbmFindList'), q = el('pbmFind').value;
        findResults = findItems(q);
        findActive = -1;
        if (!q.trim()) { box.hidden = true; el('pbmFind').setAttribute('aria-expanded', 'false'); return; }
        box.innerHTML = findResults.length
            ? findResults.map(function (r, i) {
                return '<div role="option" data-find="' + i + '">' + esc(r.name) + '<small>' +
                    (r.kind === 'place' ? plural(r.list.length, 'property', 'properties') : esc([r.hotel.area, r.hotel.city].filter(Boolean).join(', '))) + '</small></div>';
            }).join('')
            : '<p>No hotel or area in this search matches "' + esc(q) + '".</p>';
        box.hidden = false;
        el('pbmFind').setAttribute('aria-expanded', 'true');
    }
    function chooseFind(i) {
        var r = findResults[i];
        if (!r) return;
        el('pbmFind').value = r.name;
        el('pbmFindList').hidden = true;
        el('pbmFind').setAttribute('aria-expanded', 'false');
        if (r.kind === 'hotel') { map.setView([r.hotel.lat, r.hotel.lng], 16); select(r.hotel.id, 'pin'); }
        else fitTo(r.list);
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
        setSortMenu(false);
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
            el('pbmSortDistance').hidden = false;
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
        if (!t.closest('.pbm-sortbox')) setSortMenu(false);
        if (!t.closest('.pbm-find')) { el('pbmFindList').hidden = true; el('pbmFind').setAttribute('aria-expanded', 'false'); }
        if (t === el('pbMapSearch')) { close(); return; } // click on the dark backdrop
        if (t.closest('#pbmClose')) { close(); return; }
        if (t.closest('#pbmFilterBtn') || t.closest('[data-pbm-filterbtn]')) { setFilters(el('pbmFilters').hidden); return; }
        if (t.closest('#pbmFiltersClose') || t.closest('#pbmFiltersDone')) { setFilters(false); return; }
        if (t.closest('[data-pbm-filters]')) { setFilters(true); return; }
        if (t.closest('#pbmSortBtn')) { setSortMenu(el('pbmSortMenu').hidden); return; }
        var li = t.closest('[data-sort]');
        if (li) { chooseSort(li.getAttribute('data-sort')); return; }
        var fi = t.closest('[data-find]');
        if (fi) { chooseFind(Number(fi.getAttribute('data-find'))); return; }
        if (t.closest('#pbmFit') || t.closest('[data-pbm-fit]')) { fitAll(); return; }
        if (t.closest('#pbmLocate')) { locate(); return; }
        if (t.closest('[data-pbm-retry]')) { load(true); return; }
        var heart = t.closest('[data-heart]');
        if (heart) { e.preventDefault(); toggleSaved(Number(heart.getAttribute('data-heart')), heart); return; }
        var gal = t.closest('[data-gal]');
        if (gal) { e.preventDefault(); stepGallery(Number(gal.getAttribute('data-gal')), Number(gal.getAttribute('data-dir'))); return; }
        var onMap = t.closest('[data-onmap]');
        if (onMap) {
            var h = byId(Number(onMap.getAttribute('data-onmap')));
            if (h) { map.setView([h.lat, h.lng], Math.max(map.getZoom(), 15)); select(h.id, 'pin'); }
            return;
        }
        if (t.closest('.pbm-card a')) return; // hotel links open in a new tab
        var card = t.closest('[data-card]');
        if (card) { select(Number(card.getAttribute('data-card')), 'card'); return; }
        // "Clear all" in the moved filter form reloads the page: come back to the map afterwards.
        var clear = t.closest('#pbmFiltersHost .pb-filter-head a');
        if (clear && clear.href && clear.href.indexOf('#') === -1) clear.href += '#map';
    }, true);

    document.addEventListener('keydown', function (e) {
        if (!isOpen) return;
        if (e.key === 'Escape') {
            if (!el('pbmSortMenu').hidden) setSortMenu(false);
            else if (!el('pbmFindList').hidden) el('pbmFindList').hidden = true;
            else if (!el('pbmFilters').hidden) setFilters(false);
            else close();
            return;
        }
        if ((e.key === 'Enter' || e.key === ' ') && e.target && e.target.matches && e.target.matches('[data-card]')) {
            e.preventDefault();
            select(Number(e.target.getAttribute('data-card')), 'card');
        }
    });
    el('pbmFind').addEventListener('input', drawFind);
    el('pbmFind').addEventListener('focus', drawFind);
    el('pbmFind').addEventListener('keydown', function (e) {
        var rows = el('pbmFindList').querySelectorAll('[data-find]');
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            if (!rows.length) return;
            e.preventDefault();
            findActive = (findActive + (e.key === 'ArrowDown' ? 1 : -1) + rows.length) % rows.length;
            rows.forEach(function (r, i) { r.classList.toggle('is-focus', i === findActive); });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            chooseFind(findActive >= 0 ? findActive : 0);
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
