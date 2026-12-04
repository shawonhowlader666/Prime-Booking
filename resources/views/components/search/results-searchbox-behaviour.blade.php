{{--
    Behaviour of the search box at the top of the results page (the markup is in pages.search-results):
    - destination suggestions from GET /api/search/autocomplete (places and hotels in the database)
    - check-in / check-out: the browser's date picker, opened under the box; no past dates, check-out after check-in
    - guests and rooms: a small panel with adults, children and rooms (was a browser prompt)
    Nothing here changes the look of the search box itself.
--}}
<style>
    .pbsb-pop { position: absolute; z-index: 1000; background: #fff; border: 1px solid #d1d5db; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,.2);
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 14px; color: #2a2a2e; line-height: 1.35; box-sizing: border-box; text-align: left; }
    .pbsb-pop[hidden] { display: none; }
    .pbsb-pop * { box-sizing: border-box; }
    .pbsb-group { padding: 8px 14px 4px; font-size: 11.5px; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: .4px; }
    .pbsb-opt { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 14px; cursor: pointer; }
    .pbsb-opt:hover, .pbsb-opt.is-active { background: #eef4fd; }
    .pbsb-opt b { font-weight: 600; }
    .pbsb-opt small { display: block; font-size: 12px; color: #6b7280; }
    .pbsb-opt em { font-style: normal; font-size: 12px; color: #6b7280; white-space: nowrap; }
    .pbsb-empty { padding: 14px; color: #6b7280; font-size: 13px; }
    .pbsb-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 16px; border-bottom: 1px solid #eef0f3; }
    .pbsb-row span small { display: block; font-size: 12px; color: #6b7280; }
    .pbsb-step { display: flex; align-items: center; gap: 12px; }
    .pbsb-step button { width: 32px; height: 32px; border-radius: 50%; border: 1px solid #2067e1; background: #fff; color: #2067e1; font-size: 18px; line-height: 1; cursor: pointer; padding: 0; }
    .pbsb-step button:disabled { border-color: #d1d5db; color: #c3c8d0; cursor: default; }
    .pbsb-step output { min-width: 20px; text-align: center; font-weight: 700; }
    .pbsb-done { display: block; margin: 12px 16px; width: calc(100% - 32px); height: 38px; border: 0; border-radius: 19px; background: #2067e1; color: #fff; font-weight: 700; font-size: 14px; cursor: pointer; }
</style>

<script>
(function () {
    var form = document.getElementById('searchHeaderForm');
    if (!form) return;

    var MAX_ADULTS = 40, MAX_CHILDREN = 10, MAX_ROOMS = {{ (int) \App\Services\Booking\BookingPriceCalculator::MAX_ROOMS_PER_BOOKING }};
    var AUTOCOMPLETE_URL = @json(route('search.autocomplete'));

    function el(id) { return document.getElementById(id); }
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function ymd(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    function addDays(value, n) {
        var d = new Date(value + 'T00:00:00');
        d.setDate(d.getDate() + n);
        return ymd(d);
    }
    function place(pop, anchor, width) {
        var r = anchor.getBoundingClientRect();
        var w = Math.min(width || r.width, document.documentElement.clientWidth - 16);
        var left = Math.min(Math.max(8, r.left + window.scrollX), document.documentElement.clientWidth + window.scrollX - w - 8);
        pop.style.width = w + 'px';
        pop.style.left = left + 'px';
        pop.style.top = (r.bottom + window.scrollY + 6) + 'px';
    }

    /* ── Dates ── */
    var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    var inPicker = el('checkInNativePicker'), outPicker = el('checkOutNativePicker');
    var inHidden = el('checkInHiddenInput'), outHidden = el('checkOutHiddenInput');

    function showDate(prefix, value) {
        if (!value) return;
        var d = new Date(value + 'T00:00:00');
        var date = el(prefix + 'DisplayDate'), day = el(prefix + 'DisplayDay');
        if (date) date.textContent = d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear();
        if (day) day.textContent = DAYS[d.getDay()];
    }
    function setDates(checkIn, checkOut) {
        var today = ymd(new Date());
        if (!checkIn || checkIn < today) checkIn = today;
        if (!checkOut || checkOut <= checkIn) checkOut = addDays(checkIn, 1);
        inHidden.value = checkIn; outHidden.value = checkOut;
        if (inPicker) { inPicker.min = today; inPicker.value = checkIn; }
        if (outPicker) { outPicker.min = addDays(checkIn, 1); outPicker.value = checkOut; }
        showDate('checkIn', checkIn);
        showDate('checkOut', checkOut);
    }
    // Kept for the inline onchange handlers on the two date inputs.
    window.updateSearchDateDisplay = function (type, value) {
        if (type === 'checkIn') setDates(value, outHidden.value);
        else setDates(inHidden.value, value);
    };
    function openPicker(picker, box) {
        if (!picker) return;
        // Put the (invisible) date input under its box so the browser opens the calendar there.
        var host = picker.offsetParent || document.body;
        var hr = host.getBoundingClientRect(), r = box.getBoundingClientRect();
        picker.style.left = (r.left - hr.left) + 'px';
        picker.style.top = (r.bottom - hr.top - 2) + 'px';
        picker.style.width = '1px'; picker.style.height = '1px';
        try {
            if (picker.showPicker) picker.showPicker(); else { picker.style.pointerEvents = 'auto'; picker.focus(); picker.click(); }
        } catch (e) {
            picker.style.pointerEvents = 'auto'; picker.focus();
        }
    }
    [['check-in-box', inPicker], ['check-out-box', outPicker]].forEach(function (pair) {
        var box = el(pair[0]);
        if (!box) return;
        box.onclick = function () { closeAll(); openPicker(pair[1], box); };
        box.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); box.onclick(); } });
    });
    if (inHidden && outHidden) {
        if (inHidden.value) { if (inPicker) inPicker.min = ymd(new Date()); if (outPicker) outPicker.min = addDays(inHidden.value, 1); }
    }

    /* ── Guests and rooms ── */
    var guestsHidden = el('guestsHiddenInput'), roomsHidden = el('roomsHiddenInput');
    var childrenHidden = form.querySelector('input[name="children"]');
    if (!childrenHidden) {
        childrenHidden = document.createElement('input');
        childrenHidden.type = 'hidden'; childrenHidden.name = 'children';
        childrenHidden.value = @json((int) request('children', 0));
        form.appendChild(childrenHidden);
    }
    var occ = {
        adults: Math.max(1, parseInt(guestsHidden && guestsHidden.value, 10) || 2),
        children: Math.max(0, parseInt(childrenHidden.value, 10) || 0),
        rooms: Math.max(1, parseInt(roomsHidden && roomsHidden.value, 10) || 1)
    };
    var occPop = document.createElement('div');
    occPop.className = 'pbsb-pop'; occPop.hidden = true;
    occPop.setAttribute('role', 'dialog'); occPop.setAttribute('aria-label', 'Guests and rooms');
    document.body.appendChild(occPop);

    function occRow(key, title, hint, min, max) {
        return '<div class="pbsb-row"><span>' + title + (hint ? '<small>' + hint + '</small>' : '') + '</span>' +
            '<div class="pbsb-step"><button type="button" data-occ="' + key + '" data-d="-1" aria-label="Fewer ' + title.toLowerCase() + '"' + (occ[key] <= min ? ' disabled' : '') + '>&minus;</button>' +
            '<output>' + occ[key] + '</output>' +
            '<button type="button" data-occ="' + key + '" data-d="1" aria-label="More ' + title.toLowerCase() + '"' + (occ[key] >= max ? ' disabled' : '') + '>+</button></div></div>';
    }
    function drawOcc() {
        occPop.innerHTML = occRow('adults', 'Adults', 'Ages 18 or above', 1, MAX_ADULTS) +
            occRow('children', 'Children', 'Ages 0 to 17', 0, MAX_CHILDREN) +
            occRow('rooms', 'Rooms', '', 1, Math.min(MAX_ROOMS, occ.adults)) +
            '<button type="button" class="pbsb-done" data-occ-done>Done</button>';
        if (guestsHidden) guestsHidden.value = occ.adults;
        if (roomsHidden) roomsHidden.value = occ.rooms;
        childrenHidden.value = occ.children;
        var a = el('adultsDisplayVal'), r = el('roomsDisplayVal');
        if (a) a.textContent = occ.adults + ' ' + (occ.adults > 1 ? 'adults' : 'adult') + (occ.children ? ', ' + occ.children + ' ' + (occ.children > 1 ? 'children' : 'child') : '');
        if (r) r.textContent = occ.rooms + ' ' + (occ.rooms > 1 ? 'rooms' : 'room');
    }
    occPop.addEventListener('click', function (e) {
        e.stopPropagation();
        if (e.target.closest('[data-occ-done]')) { occPop.hidden = true; return; }
        var b = e.target.closest('[data-occ]');
        if (!b || b.disabled) return;
        var key = b.getAttribute('data-occ');
        var limits = { adults: [1, MAX_ADULTS], children: [0, MAX_CHILDREN], rooms: [1, Math.min(MAX_ROOMS, occ.adults)] }[key];
        occ[key] = Math.min(limits[1], Math.max(limits[0], occ[key] + parseInt(b.getAttribute('data-d'), 10)));
        if (occ.rooms > occ.adults) occ.rooms = occ.adults; // every room needs an adult
        drawOcc();
    });
    var occBox = el('occupancy-box');
    window.toggleOccupancyDropdown = function (e) {
        if (e) e.stopPropagation();
        var open = occPop.hidden;
        closeAll();
        if (open) { drawOcc(); place(occPop, occBox, 300); occPop.hidden = false; }
    };
    if (occBox) {
        occBox.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); window.toggleOccupancyDropdown(e); } });
    }

    /* ── Destination suggestions ── */
    var dest = form.querySelector('input[name="destination"]'); // the input carries two id attributes; the name is reliable
    var sugPop = document.createElement('div');
    sugPop.className = 'pbsb-pop'; sugPop.hidden = true; sugPop.id = 'search-box-autocomplete-id';
    sugPop.setAttribute('role', 'listbox');
    document.body.appendChild(sugPop);
    var sugTimer = null, sugNo = 0, active = -1;

    function options() { return sugPop.querySelectorAll('.pbsb-opt'); }
    function mark(i) {
        var list = options();
        active = list.length ? (i + list.length) % list.length : -1;
        Array.prototype.forEach.call(list, function (o, n) { o.classList.toggle('is-active', n === active); });
    }
    function showSuggestions(data, query) {
        var html = '';
        var places = (data && data.locations) || [];
        var hotels = (data && data.properties) || [];
        if (!query) places = ((data && data.bd_destinations) || []).concat([]);
        if (places.length) {
            html += '<div class="pbsb-group">' + (query ? 'Places' : 'Destinations') + '</div>';
            places.slice(0, 8).forEach(function (p) {
                var count = p.property_count ? Number(p.property_count).toLocaleString() + (Number(p.property_count) === 1 ? ' property' : ' properties') : '';
                html += '<div class="pbsb-opt" role="option" data-place="' + esc(p.city) + '"><span><b>' + esc(p.city) + '</b><small>' + esc([p.type, p.country].filter(Boolean).join(' · ')) + '</small></span><em>' + esc(count) + '</em></div>';
            });
        }
        if (hotels.length) {
            html += '<div class="pbsb-group">Hotels</div>';
            hotels.slice(0, 5).forEach(function (h) {
                html += '<div class="pbsb-opt" role="option" data-url="' + esc(h.url) + '"><span><b>' + esc(h.name) + '</b><small>' + esc(h.city || '') + '</small></span></div>';
            });
        }
        if (!html) html = '<div class="pbsb-empty">' + (query ? 'No place or hotel found for "' + esc(query) + '".' : 'Type a city, area or hotel name.') + '</div>';
        sugPop.innerHTML = html;
        active = -1;
        place(sugPop, el('autocomplete-box') || dest, 0);
        sugPop.hidden = false;
        dest.setAttribute('aria-expanded', 'true');
    }
    function suggest() {
        var query = dest.value.trim();
        var mine = ++sugNo;
        fetch(AUTOCOMPLETE_URL + '?q=' + encodeURIComponent(query) + '&search_type=hotel', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (res) { if (mine === sugNo && document.activeElement === dest) showSuggestions(res && res.data, query); })
            .catch(function () {});
    }
    function choose(opt) {
        if (!opt) return;
        var url = opt.getAttribute('data-url');
        if (url) {
            var q = new URLSearchParams();
            q.set('check_in', inHidden.value); q.set('check_out', outHidden.value);
            q.set('guests', occ.adults); q.set('rooms', occ.rooms);
            if (occ.children) q.set('children', occ.children);
            window.location.href = url + (url.indexOf('?') === -1 ? '?' : '&') + q.toString();
            return;
        }
        dest.value = opt.getAttribute('data-place');
        sugPop.hidden = true;
        dest.setAttribute('aria-expanded', 'false');
        form.submit();
    }
    if (dest) {
        dest.setAttribute('autocomplete', 'off');
        dest.addEventListener('input', function () { clearTimeout(sugTimer); sugTimer = setTimeout(suggest, 180); });
        dest.addEventListener('focus', function () { closeAll(); dest.select(); suggest(); });
        dest.addEventListener('keydown', function (e) {
            if (sugPop.hidden) return;
            if (e.key === 'ArrowDown') { e.preventDefault(); mark(active + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); mark(active - 1); }
            else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); choose(options()[active]); }
            else if (e.key === 'Escape') { sugPop.hidden = true; dest.setAttribute('aria-expanded', 'false'); }
        });
        sugPop.addEventListener('mousedown', function (e) {
            e.preventDefault(); // keep focus in the input until the choice is handled
            choose(e.target.closest('.pbsb-opt'));
        });
    }

    function closeAll() {
        occPop.hidden = true;
        sugPop.hidden = true;
        if (dest) dest.setAttribute('aria-expanded', 'false');
    }
    document.addEventListener('click', function (e) {
        if (e.target.closest('.pbsb-pop') || e.target.closest('#occupancy-box') || e.target === dest) return;
        closeAll();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });
    window.addEventListener('resize', closeAll);
})();
</script>
