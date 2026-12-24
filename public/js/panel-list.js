/**
 * Admin and Vendor panels: the table of SaaS Management (GlobalTableWrapper) for Blade tables.
 *
 *   1. SL column, sort on a header click, columns shown / hidden / reordered from the gear (kept in this browser)
 *   2. one 3-dot menu per row, holding the links and forms in ".tba-row-acts"
 *   3. row ticks on the main list ([data-tba-list]), used by the bulk bar and by the exports
 *   4. a list without server pages ([data-local]) gets its search and its pages here
 *   5. Excel, PDF and Print: the ticked rows, else every row of the filter, not only the page on screen
 *
 * Pages are either written in these parts (Trip Board: ".tba") or prepared by panel-adapt.js (".tba-root").
 * Headers: data-k = the column's name, the same in every language, data-num = money | int, data-sum = add up
 * in the exports, data-skip = not in the exports, class no-sort.
 * Cells: data-sort = value to sort by, data-x = text to export.
 * Loaded with "defer", so it runs before pb-table-standard.js, which then styles the finished table.
 */
(function () {
    'use strict';

    const root = document.querySelector('.tba, .tba-root');
    if (!root) return;
    document.body.classList.add('pb-no-export');

    const MAX_ROWS = 5000;
    const PER_FETCH = 200;
    const text = (el) => (el ? el.textContent.replace(/\s+/g, ' ').trim() : '');
    const make = (tag, cls, html) => { const el = document.createElement(tag); if (cls) el.className = cls; if (html) el.innerHTML = html; return el; };
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const toast = (msg, kind) => (window.showSaasToast ? window.showSaasToast(msg, kind) : console.log(msg));
    const isAction = (th) => th.dataset.k === 'action';
    // The view names each column: the text cannot, Bangla mode has already translated it.
    const keyOf = (th, i) => th.dataset.k || 'c' + i;
    const latin = (v) => String(v).replace(/[০-৯]/g, (d) => '০১২৩৪৫৬৭৮৯'.indexOf(d));
    const dataRows = (table) => [...table.tBodies].flatMap((b) => [...b.rows]).filter((r) => !(r.cells.length === 1 && r.cells[0].colSpan > 1));

    /** Names every cell after its column, so columns can move. Works on the page and on a fetched copy. */
    function nameCells(table) {
        const ths = [...table.tHead.rows[0].cells];
        ths.forEach((th, i) => { th.dataset.k = keyOf(th, i); });
        dataRows(table).forEach((tr) => [...tr.cells].forEach((td, i) => { if (ths[i]) td.dataset.k = ths[i].dataset.k; }));
        return ths;
    }

    /* ── Column choice ───────────────────────────────────────────────── */

    // Tables without an id of their own are numbered per page, so the page is part of their key.
    const prefKey = (id) => 'tba-cols:' + (!id || /^tbaList\d+$/.test(id) ? location.pathname.replace(/\/\d+(?=\/|$)/g, '/n') + '#' + (id || '') : id);
    function readPref(id) {
        try { const p = JSON.parse(localStorage.getItem(prefKey(id)) || '{}') || {}; return { order: Array.isArray(p.order) ? p.order : [], hidden: Array.isArray(p.hidden) ? p.hidden : [] }; } catch (_) { return { order: [], hidden: [] }; }
    }
    function savePref(id, pref) { try { localStorage.setItem(prefKey(id), JSON.stringify(pref)); } catch (_) { /* storage blocked: the choice lasts for this page */ } }
    /** Keys in the chosen order; a column added later keeps its own place at the end. */
    function inOrder(keys, pref) { return [...pref.order.filter((k) => keys.includes(k)), ...keys.filter((k) => !pref.order.includes(k))]; }

    /* ── Tables ──────────────────────────────────────────────────────── */

    function enhance(table) {
        const headRow = table.tHead.rows[0];
        const named = nameCells(table);
        const ownTick = named.find((th) => th.dataset.k === 'tick');
        const ths = named.filter((th) => th !== ownTick);
        const rows = dataRows(table);
        rows.forEach((tr, i) => { tr.dataset.n = i; });
        // A full-width row below a row (an edit form) goes where that row goes.
        const below = new Map();
        [...table.tBodies].forEach((b) => { let last = null; [...b.rows].forEach((r) => { if (rows.includes(r)) last = r; else if (last) below.set(last, [...(below.get(last) || []), r]); }); });
        const isList = table.hasAttribute('data-tba-list');
        const first = parseInt(table.dataset.first, 10) || 1;
        const byKey = Object.fromEntries(ths.map((th) => [th.dataset.k, th]));
        const keys = ths.map((th) => th.dataset.k).filter((k) => k !== 'action');
        const fixed = [];

        ths.forEach((th) => { if (th.dataset.num) rows.forEach((tr) => cell(tr, th.dataset.k)?.classList.add('tba-num')); });
        ths.forEach((th) => { if (th.dataset.num) th.classList.add('tba-num'); });

        const lead = (key, th, td) => {
            th.dataset.k = key;
            headRow.prepend(th);
            rows.forEach((tr, i) => { const c = td(tr, i); c.dataset.k = key; tr.prepend(c); });
            fixed.unshift(key);
        };
        const sl = make('th', 'tba-sl no-sort'); sl.textContent = 'SL';
        lead('sl', sl, (tr, i) => { const c = make('td', 'tba-sl'); c.textContent = first + i; return c; });
        if (ownTick) {
            headRow.prepend(ownTick);
            rows.forEach((tr) => tr.prepend(cell(tr, 'tick')));
            fixed.unshift('tick');
        } else if (isList && rows.length) {
            const all = make('th', 'tba-tk th-checkbox no-sort', '<input type="checkbox" data-tba-all aria-label="Tick all rows on this page">');
            const bulk = document.getElementById('tbaBulk') ? ' form="tbaBulk"' : '';
            lead('tick', all, (tr) => make('td', 'tba-tk td-checkbox', '<input class="tba-tick" type="checkbox" name="ids[]" value="' + esc(tr.dataset.id) + '"' + bulk + ' aria-label="Tick this row">'));
        }
        table.querySelectorAll('tbody td[colspan]').forEach((td) => { td.colSpan = headRow.cells.length; });

        if (byKey.action) {
            byKey.action.classList.add('tba-ax');
            rows.forEach((tr) => {
                const td = cell(tr, 'action');
                td.classList.add('tba-ax');
                const acts = td.querySelector('.tba-row-acts');
                if (!acts || !acts.children.length) return;
                acts.hidden = true;
                const more = make('button', 'tba-dots', '<i class="fa-solid fa-ellipsis-vertical"></i>');
                more.type = 'button';
                more.title = 'Row actions';
                more.setAttribute('aria-label', 'Row actions');
                more.setAttribute('aria-haspopup', 'true');
                more.setAttribute('aria-expanded', 'false');
                more.addEventListener('click', () => toggleMenu(more, acts));
                td.prepend(more);
            });
        }

        /* Sort the rows on screen */
        const local = 'local' in table.dataset ? localPages(table, isList, below) : null;
        const renumber = () => { if (local) local.draw(); else dataRows(table).forEach((tr, i) => { cell(tr, 'sl').textContent = first + i; }); };
        if (local) local.draw();
        ths.forEach((th) => {
            const skip = isAction(th) || th.classList.contains('no-sort');
            th.classList.add('no-sort'); // pb-table-standard sorts by position, which moves here
            if (skip) return;
            th.classList.add('pb-sortable');
            th.tabIndex = 0;
            th.append(make('span', 'pb-sort-ind'));
            const go = (e) => {
                if (e.target.closest('.pb-colvis')) return;
                const dir = th.dataset.pbSort === 'asc' ? 'desc' : 'asc';
                ths.forEach((h) => { delete h.dataset.pbSort; h.removeAttribute('aria-sort'); });
                th.dataset.pbSort = dir;
                th.setAttribute('aria-sort', dir === 'asc' ? 'ascending' : 'descending');
                const list = dataRows(table).map((tr) => ({ tr, v: sortValue(cell(tr, th.dataset.k)) }));
                const numeric = list.every((x) => x.v === '' || typeof x.v === 'number');
                list.sort((a, b) => {
                    const c = numeric ? (a.v === '' ? -Infinity : a.v) - (b.v === '' ? -Infinity : b.v) : String(a.v).localeCompare(String(b.v), undefined, { numeric: true, sensitivity: 'base' });
                    return (c || 0) * (dir === 'asc' ? 1 : -1);
                });
                list.forEach((x) => x.tr.parentNode.append(x.tr, ...(below.get(x.tr) || [])));
                renumber();
            };
            th.addEventListener('click', go);
            th.addEventListener('keydown', (e) => { if (e.key === 'Enter') go(e); });
        });

        /* Columns */
        if (keys.length < 3) return;
        const pref = readPref(table.id);
        const gear = make('span', 'pb-colvis', '<button type="button" class="pb-colvis-btn" title="Columns" aria-label="Show, hide or move columns"><i class="fa-solid fa-gear"></i></button>');
        const apply = () => {
            const order = inOrder(keys, pref);
            const full = [...fixed, ...order, ...(byKey.action ? ['action'] : [])];
            [headRow, ...dataRows(table)].forEach((tr) => {
                const at = Object.fromEntries([...tr.cells].map((c) => [c.dataset.k, c]));
                full.forEach((k) => { tr.append(at[k]); at[k].classList.toggle('pb-col-hidden', pref.hidden.includes(k)); });
            });
            const seat = byKey.action || byKey[order.filter((k) => !pref.hidden.includes(k)).pop()];
            if (seat) seat.append(gear);
        };
        apply();
        gear.querySelector('button').addEventListener('click', (e) => { e.stopPropagation(); columnMenu(gear, { keys, byKey, pref, apply, id: table.id }); });
    }

    /**
     * Search and pages of a list that came whole from the server. Rows outside the page get "tba-off", rows the
     * search does not match "tba-out": exports leave out only the second kind.
     */
    const locals = {};
    function localPages(table, isList, below) {
        const state = { q: '', page: 1 };
        const sizes = [12, 20, 50, 100, 200];
        const box = table.closest('.table-responsive') || table;
        const all = dataRows(table);
        const wanted = isList ? all.length > 5 : all.length > sizes[0];
        let bar = null;
        let none = null;
        const size = () => { let n = 0; try { n = +localStorage.getItem('tba-rows'); } catch (_) { /* storage blocked */ } return sizes.includes(n) ? n : sizes[0]; };
        const draw = () => {
            const words = latin(state.q.toLowerCase()).split(/\s+/).filter(Boolean);
            const rows = dataRows(table).filter((tr) => {
                const hay = words.length ? latin(tr.textContent.toLowerCase()) : '';
                const hit = words.every((w) => hay.includes(w));
                tr.classList.toggle('tba-out', !hit);
                return hit;
            });
            const per = wanted ? size() : rows.length || 1;
            const last = Math.max(1, Math.ceil(rows.length / per));
            state.page = Math.min(state.page, last);
            const from = (state.page - 1) * per;
            dataRows(table).forEach((tr) => tr.classList.add('tba-off'));
            rows.forEach((tr, i) => { tr.classList.toggle('tba-off', i < from || i >= from + per); cell(tr, 'sl').textContent = i + 1; });
            below.forEach((extra, tr) => extra.forEach((r) => r.classList.toggle('tba-off', tr.classList.contains('tba-off'))));
            if (all.length && !rows.length && !none) { none = make('tr', 'pb-nomatch', '<td colspan="' + table.tHead.rows[0].cells.length + '">No matching records</td>'); table.tBodies[0].append(none); }
            if (rows.length && none) { none.remove(); none = null; }
            if (!wanted) return;
            if (!bar) { bar = make('div', 'tba-pager is-local'); box.after(bar); }
            const near = [...new Set([1, state.page - 1, state.page, state.page + 1, last])].filter((n) => n >= 1 && n <= last);
            const step = (to, way, name) => (to < 1 || to > last ? '<span class="off"><i class="fa-solid fa-chevron-' + way + '"></i></span>' : '<a href="#" data-go="' + to + '" aria-label="' + name + '"><i class="fa-solid fa-chevron-' + way + '"></i></a>');
            bar.innerHTML = '<span class="tba-range">' + (rows.length ? (from + 1) + '–' + Math.min(from + per, rows.length) + ' of ' + rows.length.toLocaleString('en-US') : '0 of 0') + '</span>'
                + '<select class="form-select" data-pb-enhanced="1" aria-label="Rows per page">' + sizes.map((n) => '<option value="' + n + '"' + (n === per ? ' selected' : '') + '>' + n + ' / page</option>').join('') + '</select>'
                + '<nav aria-label="Pages">' + step(state.page - 1, 'left', 'Previous page')
                + near.map((n, i) => (i && n - near[i - 1] > 1 ? '<span class="off">•••</span>' : '') + (n === state.page ? '<span class="on" aria-current="page">' + n + '</span>' : '<a href="#" data-go="' + n + '" aria-label="Page ' + n + '">' + n + '</a>')).join('')
                + step(state.page + 1, 'right', 'Next page') + '</nav>';
            bar.querySelector('select').addEventListener('change', (e) => { try { localStorage.setItem('tba-rows', e.target.value); } catch (_) { /* storage blocked */ } state.page = 1; draw(); countTicks(); });
            bar.querySelectorAll('[data-go]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); state.page = +a.dataset.go; draw(); countTicks(); box.scrollTop = 0; }));
        };
        return (locals[table.id] = { draw, find(q) { state.q = q; state.page = 1; draw(); countTicks(); } });
    }
    root.addEventListener('input', (e) => { if (e.target.dataset?.tbaFind) locals[e.target.dataset.tbaFind]?.find(e.target.value.trim()); });

    const cell = (tr, key) => [...tr.cells].find((c) => c.dataset.k === key);
    function sortValue(td) {
        const v = td?.dataset.sort ?? text(td);
        const n = latin(v).replace(/[৳,%\s]|BDT/g, '');
        return v === '' || v === '-' ? '' : (/^-?\d+(\.\d+)?$/.test(n) ? parseFloat(n) : v);
    }

    /* ── Pop-ups: one open at a time, placed beside their button ──────── */

    let open = null;
    function closePop(focus) {
        if (!open) return;
        const was = open;
        open = null;
        was.done?.();
        was.el.remove();
        was.btn.setAttribute('aria-expanded', 'false');
        if (focus) was.btn.focus();
    }
    function showPop(btn, el, done) {
        closePop();
        root.append(el);
        btn.setAttribute('aria-expanded', 'true');
        const r = btn.getBoundingClientRect();
        const below = window.innerHeight - r.bottom - 12;
        const above = r.top - 12;
        const up = el.offsetHeight > below && above > below;
        el.style.maxHeight = Math.max(160, up ? above : below) + 'px';
        el.style.left = Math.max(8, Math.min(window.innerWidth - el.offsetWidth - 8, r.right - el.offsetWidth)) + 'px';
        el.style.top = (up ? Math.max(8, r.top - el.offsetHeight - 6) : r.bottom + 6) + 'px';
        open = { btn, el, done };
    }
    document.addEventListener('click', (e) => { if (open && !open.el.contains(e.target) && !open.btn.contains(e.target)) closePop(); });
    // A phone keyboard scrolls and resizes the page while someone types in the menu: that must not close it.
    const away = (e) => { if (open && !(e.target instanceof Node && open.el.contains(e.target)) && !open.el.contains(document.activeElement)) closePop(); };
    window.addEventListener('scroll', away, { passive: true, capture: true });
    window.addEventListener('resize', away);
    document.addEventListener('keydown', (e) => {
        if (!open) return;
        if (e.key === 'Escape') { e.preventDefault(); closePop(true); return; }
        if (!['ArrowDown', 'ArrowUp'].includes(e.key) || /^(number|text)$/.test(e.target.type || '')) return;
        const items = [...open.el.querySelectorAll('a, button, input:not([type=hidden])')];
        const at = items.indexOf(document.activeElement);
        e.preventDefault();
        items[(at + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus();
    });

    function toggleMenu(btn, acts) {
        if (open?.btn === btn) { closePop(); return; }
        const home = btn.parentNode;
        const pop = make('div', 'tba-menu');
        acts.hidden = false;
        pop.append(acts);
        pop.addEventListener('click', (e) => { if (e.target.closest('a, button[type=button]') && !e.target.closest('.tba-actf')) setTimeout(() => { if (open?.el === pop) closePop(); }); });
        showPop(btn, pop, () => { acts.hidden = true; home.append(acts); });
    }

    function columnMenu(gear, { keys, byKey, pref, apply, id }) {
        const btn = gear.querySelector('button');
        if (open?.btn === btn) { closePop(); return; }
        const pop = make('div', 'tba-menu tba-colpop');
        let drag = null;
        const commit = () => { savePref(id, pref); apply(); };
        const move = (from, to) => {
            const order = inOrder(keys, pref);
            if (to < 0 || to >= order.length || from === to) return;
            order.splice(to, 0, ...order.splice(from, 1));
            pref.order = order;
            commit();
            draw();
        };
        const draw = () => {
            pop.replaceChildren(make('div', 'tba-colhead', 'Column Visibility'));
            inOrder(keys, pref).forEach((k, i, all) => {
                const row = make('div', 'tba-colrow');
                row.draggable = true;
                const label = make('label', '', '<i class="fa-solid fa-grip-vertical" aria-hidden="true"></i><input type="checkbox"> ');
                const name = text(byKey[k]);
                label.append(name);
                const box = label.querySelector('input');
                box.checked = !pref.hidden.includes(k);
                box.addEventListener('change', () => {
                    if (!box.checked && pref.hidden.length >= keys.length - 1) { box.checked = true; return; } // the last column stays
                    pref.hidden = box.checked ? pref.hidden.filter((h) => h !== k) : [...pref.hidden, k];
                    commit();
                });
                row.append(label);
                [['up', -1, i === 0], ['down', 1, i === all.length - 1]].forEach(([way, step, end]) => {
                    const b = make('button', '', '<i class="fa-solid fa-chevron-' + way + '"></i>');
                    b.type = 'button';
                    b.disabled = end;
                    b.setAttribute('aria-label', 'Move ' + name + ' ' + way);
                    b.addEventListener('click', (e) => { e.stopPropagation(); move(i, i + step); });
                    row.append(b);
                });
                row.addEventListener('dragstart', (e) => { drag = i; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', k); });
                row.addEventListener('dragover', (e) => { e.preventDefault(); row.classList.add('is-over'); });
                row.addEventListener('dragleave', () => row.classList.remove('is-over'));
                row.addEventListener('drop', (e) => { e.preventDefault(); if (drag !== null) move(drag, i); drag = null; });
                pop.append(row);
            });
            const reset = make('button', 'tba-colreset', 'Reset');
            reset.type = 'button';
            reset.addEventListener('click', (e) => { e.stopPropagation(); pref.order = []; pref.hidden = []; commit(); draw(); });
            pop.append(reset);
        };
        draw();
        showPop(btn, pop);
    }

    /* ── Ticks and the bulk bar ──────────────────────────────────────── */

    const visible = (el) => !el.closest('[hidden], .tba-off');
    const ticks = () => [...root.querySelectorAll('.tba-tick')].filter(visible);
    let selBar = null;
    function countTicks() {
        const all = ticks();
        const here = all.filter((t) => t.checked);
        const on = [...root.querySelectorAll('.tba-tick:checked')].filter((t) => !t.closest('[hidden], .tba-out'));
        all.forEach((t) => t.closest('tr')?.classList.toggle('is-ticked', t.checked));
        root.querySelectorAll('[data-tba-all]').forEach((a) => { a.checked = here.length > 0 && here.length === all.length; a.indeterminate = here.length > 0 && here.length < all.length; });
        root.querySelectorAll('[data-tba-count]').forEach((c) => { c.textContent = on.length; });
        root.querySelectorAll('[data-tba-apply]').forEach((b) => { b.disabled = on.length === 0; });
        document.querySelectorAll('.tba-xs').forEach((g) => { if (!g.dataset.for) g.dataset.ticked = on.length || ''; });
        if (!selBar) {
            selBar = make('div', 'tba-selbar', '<b></b><span>Excel, PDF and Print use only these rows.</span><button type="button">Clear</button>');
            selBar.setAttribute('role', 'status');
            selBar.querySelector('button').addEventListener('click', () => { root.querySelectorAll('.tba-tick:checked').forEach((t) => { t.checked = false; t.dispatchEvent(new Event('change', { bubbles: true })); }); countTicks(); });
        }
        if (on.length) {
            selBar.querySelector('b').textContent = on.length + (on.length === 1 ? ' row ticked' : ' rows ticked');
            const list = shownList();
            const box = list?.closest('.tba-card, .tba-box') || list?.closest('.table-responsive') || list;
            if (box && selBar.nextElementSibling !== box) box.before(selBar);
        } else selBar.remove();
    }
    root.addEventListener('change', (e) => {
        if (e.target.matches('[data-tba-all]')) ticks().forEach((t) => { t.checked = e.target.checked; });
        if (e.target.matches('[data-tba-all], .tba-tick')) countTicks();
    });

    /* ── Rows per page, search ───────────────────────────────────────── */

    root.addEventListener('change', (e) => {
        if (!e.target.matches('[data-tba-rows]')) return;
        const url = new URL(location.href);
        url.searchParams.set('per_page', e.target.value);
        const page = e.target.closest('.tba-card')?.querySelector('[data-tba-list]')?.dataset.page || 'page';
        url.searchParams.delete('page');
        url.searchParams.delete('reviews_page');
        if (page !== 'page') url.searchParams.set(page, 1); // stay on that tab
        location.href = url.href;
    });
    // The cross of a search box empties the search at once.
    root.querySelectorAll('.tba-q input[type=search]').forEach((i) => i.addEventListener('search', () => { if (i.value === '' && i.defaultValue !== '') i.form.submit(); }));

    /* ── What an export holds ────────────────────────────────────────── */

    const shownList = () => [...root.querySelectorAll('[data-tba-list]')].find(visible);

    async function readPage(url) {
        const answer = await fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
        if (!answer.ok) throw new Error('The list could not be read (' + answer.status + ').');
        const doc = new DOMParser().parseFromString(await answer.text(), 'text/html');
        window.PanelAdapt?.page(doc);
        return doc;
    }
    /** Where an export reads its words: the page, or in Bangla mode the page as the server wrote it, so a file is never half translated. */
    let paper = document;

    async function gather(forId) {
        const live = forId ? document.getElementById(forId) : shownList();
        if (!live) throw new Error('No table on this page.');
        paper = document;
        let list = live;
        if (document.documentElement.classList.contains('pb-lang-bn')) {
            paper = await readPage(location.href);
            list = live.id ? paper.getElementById(live.id) : paper.querySelector('[data-tba-list]');
            if (!list) throw new Error('The list could not be read. Reload the page and try again.');
            if (list.tagName === 'TABLE') nameCells(list);
        }
        const isTable = list.tagName === 'TABLE';
        // Ticked rows: by their id, or by their place when the page gives them none.
        const picked = forId ? [] : [...root.querySelectorAll('.tba-tick:checked')].filter((t) => !t.closest('[hidden], .tba-out'));
        const byPlace = isTable && picked.length > 0;
        const chosen = byPlace ? picked.map((t) => t.closest('tr').dataset.n) : picked.map((t) => t.value);
        const total = parseInt(list.dataset.total, 10) || 0;
        let head = isTable ? [...list.tHead.rows[0].cells] : null;
        let rows = isTable ? dataRows(list) : [];
        if (isTable && list === live) rows = rows.filter((tr) => !tr.classList.contains('tba-out'));
        if (isTable && list !== live) { const out = new Set([...live.querySelectorAll('tr.tba-out')].map((tr) => tr.dataset.n)); rows.forEach((tr, i) => { tr.dataset.n = i; }); rows = rows.filter((tr) => !out.has(tr.dataset.n)); }
        let id = list.id;

        if (!isTable || (!forId && !chosen.length && !('local' in live.dataset) && total > rows.length)) {
            const page = list.dataset.page || 'page';
            const pages = chosen.length && !isTable ? null : Math.ceil(Math.min(total, MAX_ROWS) / PER_FETCH);
            const here = parseInt(new URL(location.href).searchParams.get(page), 10) || 1;
            rows = [];
            head = null;
            for (let n = 1; n <= (pages ?? 1); n++) {
                const url = new URL(location.href);
                url.searchParams.set('rows', 1);
                // Ticked cards are on this page: read the same page again, as a table.
                if (pages === null) { url.searchParams.set('per_page', root.querySelector('[data-tba-rows]').value); url.searchParams.set(page, here); } else { url.searchParams.set('per_page', PER_FETCH); url.searchParams.set(page, n); }
                const doc = await readPage(url);
                const table = isTable ? doc.getElementById(list.id) : doc.querySelector('table[data-tba-list]');
                if (!table) throw new Error('The list could not be read. Reload the page and try again.');
                const cells = nameCells(table);
                head = head || cells;
                id = table.id;
                rows.push(...dataRows(table));
            }
        }
        if (chosen.length) rows = rows.filter((tr) => chosen.includes(byPlace ? tr.dataset.n : tr.dataset.id));

        const pref = readPref(id);
        const byKey = Object.fromEntries(head.map((th) => [th.dataset.k, th]));
        const cols = inOrder(head.map((th) => th.dataset.k), pref)
            .filter((k) => !['sl', 'tick', 'action'].includes(k) && !pref.hidden.includes(k) && !('skip' in byKey[k].dataset))
            .map((k) => ({ key: k, title: text(byKey[k]), num: byKey[k].dataset.num || '', sum: 'sum' in byKey[k].dataset }));
        const body = rows.map((tr) => cols.map((c) => { const td = cell(tr, c.key); return td ? (td.dataset.x ?? text(td)) : ''; }));
        if (total > MAX_ROWS && !chosen.length) toast('Only the first ' + MAX_ROWS + ' rows are in the file. Use a filter for the rest.', 'info');

        return { cols, rows: body, title: list.dataset.title || pageTitle(), facts: forId ? [] : facts(chosen.length) };
    }

    const numberOf = (v) => { const n = latin(v).replace(/[৳,\s]|BDT/g, ''); return /^-?\d+(\.\d+)?$/.test(n) ? parseFloat(n) : null; };
    const money = (n) => '৳' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const sumOf = (data, i) => Math.round(data.rows.reduce((t, r) => t + (numberOf(r[i]) || 0), 0) * 100) / 100;

    function pageTitle() {
        const t = paper.querySelector('.tba-top .page-title, .page-header-card :is(.page-title, h1, h2)')?.cloneNode(true);
        t?.querySelectorAll('.tba-total, .badge').forEach((x) => x.remove());
        const tab = shownList()?.closest('[role=tabpanel]');
        return (tab ? text(paper.getElementById(tab.getAttribute('aria-labelledby'))).replace(/\s*\(\d[\d,]*\)$/, '') : text(t)) || document.title;
    }
    /** The filter lines at the top right of the document. */
    function facts(ticked) {
        const out = [];
        const tab = paper.querySelector('.tba-tabs nav a.on, .tba-pills a.on')?.cloneNode(true);
        tab?.querySelectorAll('b').forEach((b) => b.remove());
        if (tab) out.push(['Filter', text(tab).replace(/\s*\(\d[\d,]*\)$/, '')]);
        const period = paper.querySelector('.tba-presets a.on');
        const [from, to] = ['from', 'to'].map((n) => new URL(location.href).searchParams.get(n));
        if (from || to) out.push(['Departure', (from || 'Start') + ' to ' + (to || 'now')]); else if (period) out.push(['Departure', text(period)]);
        const live = shownList();
        const search = new URL(location.href).searchParams.get('search') || (live && document.querySelector('[data-tba-find="' + live.id + '"]')?.value);
        if (search) out.push(['Search', search]);
        if (ticked) out.push(['Rows', 'Only the ticked ones']);
        return out;
    }
    const fileName = (data, ext) => data.title.replace(/[\\/:*?"<>|]+/g, '-').replace(/\s+/g, '_').slice(0, 80) + '_' + new Date().toLocaleDateString('en-CA') + ext;
    function save(blob, name) {
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = name;
        a.click();
        setTimeout(() => URL.revokeObjectURL(a.href), 60000);
    }

    /* ── Excel: a real .xlsx, numbers as numbers, totals as formulas ──── */

    const crcTable = Array.from({ length: 256 }, (_, n) => { let c = n; for (let k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1; return c >>> 0; });
    const crc32 = (bytes) => { let c = 0xFFFFFFFF; for (const b of bytes) c = crcTable[(c ^ b) & 255] ^ (c >>> 8); return (c ^ 0xFFFFFFFF) >>> 0; };
    /** A zip without compression: all an .xlsx file needs. */
    function zip(files) {
        const enc = new TextEncoder();
        const parts = [];
        const central = [];
        let at = 0;
        const entry = (sig, extra, name, size, crc, tail) => {
            const v = new DataView(new ArrayBuffer(sig === 0x04034b50 ? 30 : 46));
            const o = sig === 0x04034b50 ? 0 : 2;
            v.setUint32(0, sig, true);
            if (o) v.setUint16(4, 20, true);
            v.setUint16(4 + o, 20, true);
            v.setUint16(6 + o, 0x0800, true);
            v.setUint16(12 + o, 0x21, true); // 1 Jan 1980: a zip date must exist
            v.setUint32(14 + o, crc, true);
            v.setUint32(18 + o, size, true);
            v.setUint32(22 + o, size, true);
            v.setUint16(26 + o, name.length, true);
            if (o) v.setUint32(42, tail, true);
            return new Uint8Array(v.buffer);
        };
        Object.entries(files).forEach(([path, xml]) => {
            const name = enc.encode(path);
            const data = enc.encode(xml);
            const crc = crc32(data);
            parts.push(entry(0x04034b50, 0, name, data.length, crc), name, data);
            central.push(entry(0x02014b50, 0, name, data.length, crc, at), name);
            at += 30 + name.length + data.length;
        });
        const size = central.reduce((n, p) => n + p.length, 0);
        const end = new DataView(new ArrayBuffer(22));
        const count = Object.keys(files).length;
        end.setUint32(0, 0x06054b50, true);
        end.setUint16(8, count, true);
        end.setUint16(10, count, true);
        end.setUint32(12, size, true);
        end.setUint32(16, at, true);
        return new Blob([...parts, ...central, new Uint8Array(end.buffer)], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    }
    function excel(data, brand) {
        const letter = (i) => (i >= 26 ? String.fromCharCode(64 + Math.floor(i / 26)) : '') + String.fromCharCode(65 + (i % 26));
        const clean = (v) => esc(v).replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, '');
        const str = (i, r, v, s) => '<c r="' + letter(i) + r + '" t="inlineStr" s="' + s + '"><is><t xml:space="preserve">' + clean(v) + '</t></is></c>';
        const cols = [{ title: 'SL', num: 'int' }, ...data.cols];
        const lines = [];
        const row = (cells) => lines.push('<row r="' + (lines.length + 1) + '">' + cells(lines.length + 1) + '</row>');
        row((r) => str(0, r, brand.name, 1));
        row((r) => str(0, r, data.title, 2));
        row((r) => str(0, r, ['Date: ' + new Date().toLocaleString('en-GB'), ...data.facts.map(([a, b]) => a + ': ' + b)].join('   |   '), 0));
        row(() => '');
        row((r) => cols.map((c, i) => str(i, r, c.title, 3)).join(''));
        const top = lines.length;
        data.rows.forEach((values, n) => row((r) => cols.map((c, i) => {
            const v = i ? values[i - 1] : n + 1;
            const num = c.num ? numberOf(v) : null;
            return num === null ? str(i, r, v, 4) : '<c r="' + letter(i) + r + '" s="' + (c.num === 'money' ? 6 : 5) + '"><v>' + num + '</v></c>';
        }).join('')));
        if (data.rows.length && data.cols.some((c) => c.sum)) {
            const last = lines.length;
            row((r) => cols.map((c, i) => (c.sum
                ? '<c r="' + letter(i) + r + '" s="' + (c.num === 'money' ? 8 : 7) + '"><f>SUM(' + letter(i) + (top + 1) + ':' + letter(i) + last + ')</f><v>' + sumOf(data, i - 1) + '</v></c>'
                : str(i, r, i === 0 ? 'Total' : '', 7))).join(''));
        }
        const width = (c, i) => Math.min(45, Math.max(c.title.length, ...data.rows.slice(0, 300).map((r) => String(i ? r[i - 1] : '').length)) + 3);
        const end = letter(cols.length - 1);
        const ns = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        const x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        const xf = (num, font, fill, border) => '<xf numFmtId="' + num + '" fontId="' + font + '" fillId="' + fill + '" borderId="' + border + '" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>';
        const side = (s) => '<' + s + ' style="thin"><color rgb="FFCBD5E1"/></' + s + '>';
        return zip({
            '[Content_Types].xml': x + '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels': x + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml': x + '<workbook ' + ns + ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' + clean(data.title.replace(/[\\/*?:[\]]/g, ' ').slice(0, 31)) + '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels': x + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml': x + '<styleSheet ' + ns + '><fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><color rgb="FF0F766E"/><name val="Calibri"/></font><font><b/><sz val="13"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE1E6ED"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border>' + ['left', 'right', 'top', 'bottom'].map(side).join('') + '<diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="9">' + xf(0, 0, 0, 0) + xf(0, 1, 0, 0) + xf(0, 2, 0, 0) + xf(0, 3, 2, 1) + xf(0, 0, 0, 1) + xf(1, 0, 0, 1) + xf(4, 0, 0, 1) + xf(0, 3, 2, 1) + xf(4, 3, 2, 1) + '</cellXfs></styleSheet>',
            'xl/worksheets/sheet1.xml': x + '<worksheet ' + ns + '><sheetViews><sheetView workbookViewId="0"><pane ySplit="' + top + '" topLeftCell="A' + (top + 1) + '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' + cols.map((c, i) => '<col min="' + (i + 1) + '" max="' + (i + 1) + '" width="' + (i ? width(c, i) : 6) + '" customWidth="1"/>').join('') + '</cols><sheetData>' + lines.join('') + '</sheetData><mergeCells count="3">' + [1, 2, 3].map((r) => '<mergeCell ref="A' + r + ':' + end + r + '"/>').join('') + '</mergeCells></worksheet>',
        });
    }

    /* ── Print and PDF: the SaaS document, built once as A4 pages for both ── */

    function documentHtml(data, brand, theme) {
        const wide = data.cols.length > 7;
        const small = data.cols.length > 8;
        const [w, h] = wide ? [297, 210] : [210, 297];
        const right = (c) => (c.num ? ' class="r"' : '');
        const now = new Date().toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true });
        const line = (a, b) => (b ? '<p><strong>' + esc(a) + ':</strong> ' + esc(b) + '</p>' : '');
        const cards = [...paper.querySelectorAll('.tba-sum .tba-w')].slice(0, 6).map((c) => '<td><div class="sl">' + esc(text(c.querySelector('span'))) + '</div><div class="sv">' + esc(text(c.querySelector('strong'))) + '</div></td>').join('');
        const sums = data.rows.length && data.cols.some((c) => c.sum);
        const before = data.cols.findIndex((c) => c.sum);
        return { wide, html: `<!DOCTYPE html><html><head><meta charset="utf-8"><title>${esc(data.title)}</title><style>
            *{box-sizing:border-box} html,body{margin:0;padding:0;background:#fff;color:#1f2937;font-family:'Segoe UI','Noto Sans Bengali','Hind Siliguri',Tahoma,Verdana,sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact}
            #src{position:absolute;left:0;top:0;visibility:hidden;width:${w - 24}mm}
            .page{position:relative;width:${w}mm;height:${h - 0.4}mm;padding:10mm 12mm 8mm;overflow:hidden;background:#fff;break-after:page} .page:last-child{break-after:auto}
            .mark{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;opacity:.07} .mark img{width:480px;max-width:80%;transform:rotate(-30deg)}
            .in{position:relative;height:100%;display:flex;flex-direction:column} .body{flex:1 1 auto;min-height:0;overflow:hidden}
            .run{display:none;justify-content:space-between;border-bottom:1px solid ${theme};padding-bottom:4px;margin-bottom:8px;font-size:10px;color:#475569} .run b{color:${theme};font-size:11px} .more .run{display:flex}
            .bar{display:flex;justify-content:space-between;font-size:9px;color:#64748b;border-top:1px solid #f1f5f9;padding-top:4px;margin-top:6px}
            .head{display:flex;justify-content:space-between;gap:20px;border-bottom:2px solid ${theme};padding-bottom:12px;margin-bottom:14px} .head p{margin:0 0 3px;font-size:12px;color:#374151;line-height:1.4}
            .head img{height:44px;max-width:180px;object-fit:contain;display:block;margin-bottom:6px} .head h2{color:${theme};font-size:18px;margin:0 0 4px} .meta{text-align:right} .meta h1{font-size:22px;font-weight:900;color:#111827;margin:0 0 4px;text-transform:uppercase;letter-spacing:.5px;line-height:1.15}
            .stats{width:100%;border-collapse:separate;border-spacing:6px 0;margin:0 0 14px} .stats td{border:1px solid #e2e8f0;border-top:3px solid ${theme};padding:6px 10px} .sl{font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700} .sv{font-size:14px;font-weight:800;color:#0f172a;margin-top:2px}
            .t{width:100%;border-collapse:collapse} .t th{background:#f1f5f9;color:#0f172a;padding:${small ? '5px 4px' : '6px 8px'};font-size:${small ? 9 : 11}px;text-align:left;text-transform:uppercase;border:1px solid #cbd5e1;line-height:1.25}
            .t td{padding:${small ? '4px' : '5px 6px'};border:1px solid #d1d5db;font-size:${small ? 9.5 : 12}px;color:#1e293b;line-height:1.35;vertical-align:top;overflow-wrap:anywhere} .t tr.z td{background:#fbfcfe} .t .r{text-align:right} .t td.r,.t td.w{white-space:nowrap} .t tr.sum td{background:#f1f5f9;font-weight:700;border-color:#cbd5e1}
            .end{padding-top:34px} .sig{display:flex;justify-content:space-between;padding:0 20px} .sig span{width:180px;border-top:1px dashed #64748b;padding-top:6px;text-align:center;font-size:12px;font-weight:600;color:#374151} .foot{margin-top:14px;text-align:center;font-size:10px;color:#64748b}
            @page{size:A4 ${wide ? 'landscape' : 'portrait'};margin:0}
            </style></head><body><div id="src">
            <div class="blk head"><div><img src="${esc(brand.logo)}" alt=""><h2>${esc(brand.name)}</h2>${line('Address', brand.address)}${line('Phone', brand.phone)}${line('Email', brand.email)}</div><div class="meta"><h1>${esc(data.title)}</h1>${line('Date', now)}${data.facts.map(([a, b]) => line(a, b)).join('')}${line('Records', data.rows.length.toLocaleString('en-US'))}</div></div>
            ${cards && !data.facts.some(([a]) => a === 'Rows') ? '<table class="blk stats"><tr>' + cards + '</tr></table>' : ''}
            <table class="t"><thead><tr><th class="r">SL</th>${data.cols.map((c) => '<th' + right(c) + '>' + esc(c.title) + '</th>').join('')}</tr></thead><tbody>
            ${data.rows.map((r, n) => '<tr' + (n % 2 ? ' class="z"' : '') + '><td class="r">' + (n + 1) + '</td>' + data.cols.map((c, i) => '<td' + (c.num ? ' class="r"' : /^\S{6,18}$/.test(r[i]) ? ' class="w"' : '') + '>' + esc(r[i]) + '</td>').join('') + '</tr>').join('') || '<tr><td colspan="' + (data.cols.length + 1) + '" style="text-align:center;padding:18px">No records found</td></tr>'}
            ${sums ? '<tr class="sum"><td class="r" colspan="' + (before + 1) + '">Total</td>' + data.cols.slice(before).map((c, i) => '<td class="r">' + (c.sum ? (c.num === 'money' ? money(sumOf(data, before + i)) : sumOf(data, before + i).toLocaleString('en-US')) : '') + '</td>').join('') + '</tr>' : ''}
            </tbody></table></div>
            <template id="pt"><div class="page"><div class="mark"><img src="${esc(brand.logo)}" alt=""></div><div class="in"><div class="run"><b>${esc(brand.name)}</b><span>${esc(data.title)}</span></div><div class="body"></div><div class="bar"><span>Created at: ${esc(now)}</span><span class="no"></span></div></div></div></template>
            <template id="et"><div class="end"><div class="sig"><span>Prepared By</span><span>Authorized Signature</span></div><div class="foot">${esc(brand.name)}</div></div></template>
            <div id="pages"></div></body></html>` };
    }

    function paginate(doc) {
        const pages = [];
        let page;
        let body;
        const next = () => {
            page = doc.getElementById('pt').content.firstElementChild.cloneNode(true);
            if (pages.length) page.classList.add('more');
            doc.getElementById('pages').append(page);
            pages.push(page);
            body = page.querySelector('.body');
        };
        const fits = (el) => el.getBoundingClientRect().bottom <= body.getBoundingClientRect().bottom + 0.5;
        next();
        const table = doc.querySelector('#src .t');
        // Widths of the whole table, so the piece on every page lines up.
        const heads = [...table.tHead.rows[0].cells];
        const full = table.getBoundingClientRect().width || 1;
        const group = doc.createElement('colgroup');
        heads.forEach((c) => { const col = doc.createElement('col'); col.style.width = (c.getBoundingClientRect().width / full * 100).toFixed(3) + '%'; group.append(col); });
        doc.querySelectorAll('#src .blk').forEach((b) => body.append(b));
        let piece;
        const start = () => {
            piece = doc.createElement('table');
            piece.className = 't';
            piece.style.tableLayout = 'fixed';
            piece.append(group.cloneNode(true), table.tHead.cloneNode(true), doc.createElement('tbody'));
            body.append(piece);
        };
        start();
        [...table.tBodies[0].rows].forEach((tr) => {
            piece.tBodies[0].append(tr);
            if (fits(piece)) return;
            if (piece.tBodies[0].rows.length === 1 && body.children.length === 1) return; // taller than a page: cut, never loop
            if (piece.tBodies[0].rows.length === 1) piece.remove();
            next();
            start();
            piece.tBodies[0].append(tr);
        });
        const end = () => { const e = doc.getElementById('et').content.firstElementChild.cloneNode(true); page.querySelector('.bar').before(e); return e; };
        const foot = end();
        if (!fits(body.lastElementChild)) { foot.remove(); next(); end(); }
        doc.getElementById('src').remove();
        pages.forEach((p, i) => { p.querySelector('.no').textContent = 'Page ' + (i + 1) + ' of ' + pages.length; });
        return pages;
    }

    async function render(data, brand) {
        const theme = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#0f766e';
        const { html, wide } = documentHtml(data, brand, theme);
        const frame = document.createElement('iframe');
        frame.setAttribute('aria-hidden', 'true');
        frame.tabIndex = -1;
        // Off screen but laid out: a hidden frame has no sizes to measure.
        frame.style.cssText = 'position:fixed;left:-12000px;top:0;width:1400px;height:1200px;border:0;opacity:0;pointer-events:none;';
        document.body.append(frame);
        const doc = frame.contentDocument;
        doc.open();
        doc.write(html);
        doc.close();
        await Promise.all([...doc.images].map((img) => img.complete || new Promise((ok) => { img.onload = img.onerror = ok; setTimeout(ok, 5000); })));
        doc.querySelectorAll('img').forEach((img) => { if (!img.naturalWidth) img.remove(); });
        await Promise.race([doc.fonts?.ready, new Promise((ok) => setTimeout(ok, 2000))]);
        return { frame, wide, pages: paginate(doc) };
    }

    const loaded = {};
    const load = (src) => (loaded[src] = loaded[src] || new Promise((ok, fail) => { const s = document.createElement('script'); s.src = src; s.onload = ok; s.onerror = () => { delete loaded[src]; fail(new Error('A part of the PDF tool did not load. Check the connection.')); }; document.head.append(s); }));

    const kinds = {
        async excel(data, brand) { save(excel(data, brand), fileName(data, '.xlsx')); toast('Excel file saved: ' + data.rows.length + ' rows', 'success'); },
        async print(data, brand) {
            const { frame } = await render(data, brand);
            const drop = () => setTimeout(() => frame.remove(), 500);
            frame.contentWindow.addEventListener('afterprint', drop, { once: true });
            frame.contentWindow.focus();
            frame.contentWindow.print();
            setTimeout(() => frame.remove(), 120000);
        },
        async pdf(data, brand) {
            await Promise.all(brand.libs.map(load));
            const { frame, pages, wide } = await render(data, brand);
            try {
                const way = wide ? 'landscape' : 'portrait';
                const pdf = new window.jspdf.jsPDF({ orientation: way, unit: 'mm', format: 'a4', compress: true });
                for (let i = 0; i < pages.length; i++) {
                    const canvas = await window.html2canvas(pages[i], { scale: 2, backgroundColor: '#ffffff', logging: false, useCORS: true, width: pages[i].offsetWidth, height: pages[i].offsetHeight });
                    if (i) pdf.addPage('a4', way);
                    const w = pdf.internal.pageSize.getWidth();
                    pdf.addImage(canvas.toDataURL('image/jpeg', 0.82), 'JPEG', 0, 0, w, canvas.height / canvas.width * w, undefined, 'FAST');
                }
                pdf.setProperties({ title: data.title, creator: brand.name });
                pdf.save(fileName(data, '.pdf'));
                toast('PDF saved: ' + data.rows.length + ' rows', 'success');
            } finally { frame.remove(); }
        },
    };

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-tba-export]');
        if (!btn || btn.disabled) return;
        const group = [...document.querySelectorAll('[data-tba-export]')];
        const icon = btn.querySelector('i');
        const was = icon.className;
        group.forEach((b) => { b.disabled = true; });
        icon.className = 'fa-solid fa-spinner fa-spin';
        try {
            const data = await gather(btn.closest('.tba-xs').dataset.for);
            if (!data.rows.length) toast('Nothing to export: the list is empty.', 'info');
            else await kinds[btn.dataset.tbaExport](data, JSON.parse(document.getElementById('tbaBrand').textContent));
        } catch (err) {
            console.error(err);
            toast(err.message || 'The export did not work.', 'error');
        } finally {
            icon.className = was;
            group.forEach((b) => { b.disabled = false; });
        }
    });

    root.querySelectorAll('table.tba-table').forEach((t) => {
        if (!t.tHead) return;
        try { if (t.closest('.pb-std-off')) nameCells(t); else enhance(t); } catch (err) { console.error('panel-list', err); }
    });
    // Reports and reviews: ticks of the tab that was left do not count.
    document.querySelectorAll('[data-pane]').forEach((t) => t.addEventListener('click', () => setTimeout(countTicks)));
    countTicks();

    /* ── The whole text of a cut cell, on hover ──────────────────────── */

    let hint = null;
    const hideHint = () => {
        if (!hint) return;
        if (hint.title) hint.from.title = hint.title;
        hint.el.remove();
        hint = null;
    };
    root.addEventListener('mouseover', (e) => {
        const from = e.target.closest('.tba-clip, .tba-table > tbody > tr > td');
        if (hint && hint.from === from) return;
        hideHint();
        if (!from || from.matches('.tba-ax, .tba-tk, .tba-sl, [colspan]')) return;
        const cut = [from, ...from.querySelectorAll('.tba-cut, .tba-clip')].some((el) => el.scrollWidth > el.clientWidth + 1 && getComputedStyle(el).overflowX === 'hidden');
        const own = text(from);
        const title = from.title;
        const words = title && title !== own ? title : (cut ? own : '');
        if (!words) return;
        from.removeAttribute('title'); // the browser would show its own as well
        const el = make('div', 'tba-hint');
        el.setAttribute('role', 'tooltip');
        el.textContent = words;
        document.body.append(el);
        const at = from.getBoundingClientRect();
        el.style.left = Math.max(8, Math.min(at.left, innerWidth - el.offsetWidth - 8)) + 'px';
        el.style.top = (at.top > el.offsetHeight + 12 ? at.top - el.offsetHeight - 6 : at.bottom + 6) + 'px';
        hint = { from, el, title };
    });
    root.addEventListener('mouseleave', hideHint);
    document.addEventListener('click', hideHint, true);
    window.addEventListener('scroll', hideHint, true);
})();
