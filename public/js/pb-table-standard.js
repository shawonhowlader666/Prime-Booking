/**
 * Prime Booking — one list-page standard for every Admin & Vendor page
 * (owner decision 2026-12-09: "same as the SaaS Management tables").
 *
 * Runs once on DOMContentLoaded, before panel-google-theme.js wraps form fields, and
 * rearranges what the Blade views already render; no page needs its own markup change:
 *
 *   page header  →  KPI cards  →  filter card  →  table card
 *
 *   1. Filter card: every GET filter form gets its own card, placed after the KPI cards
 *      and right above its table, with all fields on one line (never wrapping). A field's
 *      label moves inside the field box as its leading tag.
 *   2. Table card: slate header, plain 12px rows (pb-table-standard.css); click a header
 *      to sort the rows on screen; the gear in the last header column shows/hides
 *      columns and remembers the choice per page.
 *   3. Export buttons: a page whose table has no Copy/Excel/PDF/Print buttons gets them
 *      in the page header, wired to the layout's existing export functions.
 *
 * Opt out: add class "pb-std-off" to a form, table or card.
 */
(function () {
    'use strict';

    const CONTENT = '#stockiflyContent, #vendorContent';
    const CARD = '.data-table-card, .stockifly-card, .table-card, .card, .page-filters-bar, .saas-card';
    const EXPORT_CALL = /copyTableToClipboard|exportTableExcel|exportTableCSV|exportTablePDF|printTable/;

    const root = () => document.querySelector(CONTENT);
    const textOf = (el) => (el ? el.textContent.replace(/\s+/g, ' ').trim() : '');
    const isAfter = (a, b) => !!(a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING);

    function isBlankEl(el) {
        return !el.querySelector('input:not([type=hidden]), select, textarea, button, a, table, img, canvas, iframe')
            && textOf(el) === '';
    }

    /* ── 1. Filter forms ─────────────────────────────────────────────── */

    function isFilterForm(f) {
        if (f.classList.contains('pb-std-off') || f.closest('.pb-std-off')) return false;
        if ((f.getAttribute('method') || 'get').toLowerCase() !== 'get') return false;
        if (f.closest('.modal, .dropdown-menu, table, header, nav, .admin-topbar, .page-header-card, .offcanvas')) return false;
        if (f.querySelector('table, textarea, input[type=file]')) return false;
        const fields = [...f.querySelectorAll('select, input')].filter((el) => {
            const t = (el.getAttribute('type') || 'text').toLowerCase();
            return el.tagName === 'SELECT' || !['hidden', 'submit', 'button', 'reset', 'image'].includes(t);
        });
        return fields.length >= 1 && fields.length <= 12;
    }

    // Leading text for a field: its <label>, else nothing (the icon stays).
    function labelFor(ctrl, form) {
        let lab = ctrl.id ? form.querySelector('label[for="' + CSS.escape(ctrl.id) + '"]') : null;
        if (!lab) {
            const box = ctrl.parentElement;
            if (box && box !== form) lab = [...box.children].find((c) => c.tagName === 'LABEL' && !c.contains(ctrl) && !c.querySelector('input, select'));
        }
        if (!lab) return null;
        const txt = textOf(lab).replace(/[:*]+$/, '').trim();
        lab.remove();
        if (!txt) return null;
        return txt.charAt(0).toUpperCase() + txt.slice(1).toLowerCase();
    }

    function iconFor(ctrl) {
        const type = (ctrl.getAttribute('type') || '').toLowerCase();
        const hint = ((ctrl.name || '') + ' ' + (ctrl.placeholder || '')).toLowerCase();
        if (type === 'date' || type === 'month' || /date|from|to$/.test(hint)) return 'fa-calendar-days';
        if (type === 'search' || /search|query|keyword|q$/.test(hint)) return 'fa-magnifying-glass';
        if (/phone/.test(hint)) return 'fa-phone';
        return ctrl.tagName === 'SELECT' ? 'fa-list' : 'fa-pen';
    }

    // One flat, single-line list of units: field boxes, buttons, links, checkboxes.
    function flattenFilterForm(form) {
        const units = [];
        const seen = new Set();
        const pick = (el) => { if (!seen.has(el)) { seen.add(el); units.push(el); } };

        form.querySelectorAll('select, input, button, a, .form-check, .input-group').forEach((el) => {
            if (el.closest('.form-check') && !el.classList.contains('form-check')) return;
            if (el.closest('.input-group') && !el.classList.contains('input-group')) return;
            if (el.tagName === 'INPUT' && (el.type || '').toLowerCase() === 'hidden') return;
            pick(el);
        });

        const hidden = [...form.querySelectorAll('input[type=hidden]')];
        const headings = [...form.querySelectorAll('h1, h2, h3, h4, h5, h6')];

        const built = units.map((u) => {
            if (u.tagName === 'SELECT' || (u.tagName === 'INPUT' && !['submit', 'button', 'reset', 'image', 'checkbox', 'radio'].includes((u.type || '').toLowerCase()))) {
                const label = labelFor(u, form);
                const box = document.createElement('div');
                box.className = 'input-group input-group-sm pb-fctl';
                const tag = document.createElement('span');
                tag.className = 'input-group-text pb-fctl-tag';
                tag.innerHTML = '<i class="fa-solid ' + iconFor(u) + '"></i>';
                if (label && !u.getAttribute('aria-label')) u.setAttribute('aria-label', label);
                // The field names itself where it can: a select whose first option is
                // "All …" / blank, or a text box (the label becomes its placeholder).
                // Only fields that cannot (dates, selects with no blank option) keep
                // the label as text beside the icon, inside the same box.
                const first = u.tagName === 'SELECT' ? u.options[0] : null;
                const selfNamed = u.tagName === 'SELECT'
                    ? !!first && (first.value === '' || /^all\b|^any\b|^select\b|^-+/i.test(first.text.trim()))
                    : !['date', 'month', 'week', 'time', 'datetime-local', 'number'].includes((u.type || 'text').toLowerCase());
                if (label && !u.tagName.match(/SELECT/) && selfNamed && !u.placeholder) u.placeholder = label;
                if (label && !selfNamed) {
                    const s = document.createElement('span');
                    s.textContent = label;
                    tag.appendChild(s);
                    if (!u.getAttribute('aria-label')) u.setAttribute('aria-label', label);
                }
                u.dataset.pbEnhanced = '1';
                u.style.removeProperty('width');
                u.classList.remove('w-100');
                box.append(tag, u);
                if (u.type === 'search' || /search|q$/i.test(u.name || '') || (u.tagName === 'INPUT' && (u.type || 'text') === 'text')) box.classList.add('pb-fctl-grow');
                return box;
            }
            if (u.classList.contains('input-group')) {
                u.classList.add('pb-fctl');
                u.querySelectorAll('select, input').forEach((c) => { c.dataset.pbEnhanced = '1'; c.style.removeProperty('width'); });
                if (u.querySelector('input[type=text], input[type=search], input:not([type])')) u.classList.add('pb-fctl-grow');
                return u;
            }
            u.classList.add('pb-fbtn');
            u.classList.remove('flex-grow-1', 'w-100');
            return u;
        });

        form.replaceChildren(...hidden, ...built);
        form.classList.add('pb-filter-form');
        form.removeAttribute('style');
        ['row', 'g-2', 'g-3', 'align-items-end', 'align-items-center', 'd-flex', 'flex-wrap'].forEach((c) => form.classList.remove(c));
        return headings;
    }

    function tableAfter(el, scope) {
        return [...scope.querySelectorAll('table')].find((t) => isAfter(el, t) && !t.closest('.modal, .pb-std-off') && t.querySelector('thead th'));
    }

    function kpiRows(scope) {
        const rows = new Set();
        scope.querySelectorAll('.kpi-card, .stat-card, .stats-card').forEach((k) => {
            const r = k.closest('.row');
            if (r && !r.closest('.modal')) rows.add(r);
        });
        return [...rows];
    }

    function moveFilters() {
        const scope = root();
        if (!scope) return;
        const forms = [...scope.querySelectorAll('form')].filter(isFilterForm);
        forms.forEach((form) => {
            const table = tableAfter(form, scope);
            const tableCard = table ? (table.closest(CARD) || table.closest('.table-responsive') || table) : null;

            const headings = flattenFilterForm(form);
            const card = document.createElement('div');
            card.className = 'pb-filter-card';

            // Where the filter card goes: right above its table card; with no table below
            // (a calendar or a chart), right after the last KPI row that follows the form.
            // A side widget table (narrower than ~70% of the page) is not the page's list:
            // its filter is a page filter, so it goes under the KPI cards instead.
            const area = scope.querySelector('.page-content-area') || scope;
            const isMain = tableCard && tableCard.getBoundingClientRect().width >= area.clientWidth * 0.7;
            const anchor = isMain ? tableCard : null;
            let afterKpi = null;
            if (!anchor) {
                const k = kpiRows(scope).filter((r) => isAfter(form, r)).pop();
                if (k) afterKpi = k;
            }

            const oldParent = form.parentElement;
            card.appendChild(form);

            // Headings that sat inside the form ("All Tickets") stay with the table.
            if (headings.length && oldParent) {
                const bar = document.createElement('div');
                bar.className = 'pb-table-card-title';
                headings.forEach((h) => bar.appendChild(h));
                oldParent.prepend(bar);
            }

            if (afterKpi) afterKpi.after(card);
            else if (anchor) anchor.before(card);
            else if (oldParent) oldParent.before(card);

            // Clean up the wrapper the form left empty (old filter card / toolbar strip).
            let p = oldParent;
            while (p && p !== scope && p !== tableCard && !p.contains(card) && isBlankEl(p)) {
                const up = p.parentElement;
                p.remove();
                p = up;
            }
        });
    }

    /* ── 2. Tables: sort + column visibility ─────────────────────────── */

    const isActionTh = (th) => /^(actions?|অ্যাকশন|কার্যক্রম)$/i.test(textOf(th)) || th.classList.contains('th-actions');
    const isCheckTh = (th) => th.classList.contains('th-checkbox') || !!th.querySelector('input[type=checkbox]');

    function cellValue(td) {
        if (!td) return '';
        const v = td.getAttribute('data-sort');
        if (v !== null) return v;
        return textOf(td);
    }

    function asNumber(s) {
        const m = s.replace(/[,৳$]|BDT|Tk/gi, '').match(/^-?\d+(\.\d+)?/);
        return m ? parseFloat(m[0]) : NaN;
    }

    function asDate(s) {
        const t = Date.parse(s.replace(/(\d{2}:\d{2}(:\d{2})?)/, ' $1'));
        return isNaN(t) ? NaN : t;
    }

    function enableSort(table) {
        const ths = table.querySelectorAll('thead tr:last-child > th');
        if (table.querySelectorAll('thead tr').length > 1) return;
        ths.forEach((th, i) => {
            if (isActionTh(th) || isCheckTh(th) || th.colSpan > 1 || th.classList.contains('no-sort')) return;
            const sample = table.tBodies[0] && table.tBodies[0].rows[0] && table.tBodies[0].rows[0].cells[i];
            if (sample && sample.querySelector('input:not([type=checkbox]), select, textarea')) return;
            th.classList.add('pb-sortable');
            const ind = document.createElement('span');
            ind.className = 'pb-sort-ind';
            ind.setAttribute('aria-hidden', 'true');
            th.appendChild(ind);
            th.addEventListener('click', (e) => {
                if (e.target.closest('a, button, input, .pb-colvis')) return;
                const dir = th.dataset.pbSort === 'asc' ? 'desc' : 'asc';
                ths.forEach((h) => delete h.dataset.pbSort);
                th.dataset.pbSort = dir;
                const tbody = table.tBodies[0];
                if (!tbody) return;
                const rows = [...tbody.rows].filter((r) => !r.querySelector('td[colspan]') || r.cells.length > 1);
                const vals = rows.map((r) => cellValue(r.cells[i]));
                const allNum = vals.every((v) => v === '' || v === '—' || !isNaN(asNumber(v)));
                const allDate = !allNum && vals.every((v) => v === '' || !isNaN(asDate(v)));
                const key = (v) => allNum ? (isNaN(asNumber(v)) ? -Infinity : asNumber(v)) : allDate ? (asDate(v) || 0) : v.toLowerCase();
                const order = rows.map((r, n) => ({ r, k: key(vals[n]), n }));
                order.sort((a, b) => (a.k < b.k ? -1 : a.k > b.k ? 1 : a.n - b.n) * (dir === 'asc' ? 1 : -1));
                order.forEach((o) => tbody.appendChild(o.r));
            });
        });
    }

    function colKey(table) {
        return 'pbcols:' + location.pathname + ':' + (table.id || [...document.querySelectorAll('table')].indexOf(table));
    }

    function applyHidden(table, hidden) {
        const n = table.querySelectorAll('thead tr:last-child > th').length;
        table.querySelectorAll('tr').forEach((tr) => {
            if (tr.cells.length !== n) return;
            [...tr.cells].forEach((c, i) => { c.classList.toggle('pb-col-hidden', hidden.includes(i)); });
        });
    }

    function enableColumnPicker(table) {
        const ths = [...table.querySelectorAll('thead tr:last-child > th')];
        if (ths.length < 3 || table.querySelectorAll('thead tr').length > 1) return;
        const last = ths[ths.length - 1];
        // The page already has its own column-visibility gear in this header.
        if (last.querySelector('.pb-colvis, .btn-tbl-gear, .fa-gear, .fa-cog, [onclick*="toggleColVis"]')) return;

        let hidden = [];
        try { hidden = JSON.parse(localStorage.getItem(colKey(table)) || '[]'); } catch (_) {}
        applyHidden(table, hidden);

        const wrap = document.createElement('span');
        wrap.className = 'pb-colvis';
        wrap.innerHTML = '<button type="button" class="pb-colvis-btn" title="Show / hide columns" aria-label="Show or hide columns"><i class="fa-solid fa-gear"></i></button>';
        const pop = document.createElement('div');
        pop.className = 'pb-colvis-pop';
        pop.hidden = true;
        document.body.appendChild(pop);

        const render = () => {
            pop.innerHTML = '<div class="pb-colvis-title">Column Visibility</div>';
            ths.forEach((th, i) => {
                if (th === last || isCheckTh(th)) return;
                const name = textOf(th) || 'Column ' + (i + 1);
                const row = document.createElement('label');
                row.className = 'pb-colvis-item';
                row.innerHTML = '<input type="checkbox"> <span></span>';
                row.querySelector('span').textContent = name;
                const cb = row.querySelector('input');
                cb.checked = !hidden.includes(i);
                cb.addEventListener('change', () => {
                    hidden = cb.checked ? hidden.filter((x) => x !== i) : [...hidden, i];
                    try { localStorage.setItem(colKey(table), JSON.stringify(hidden)); } catch (_) {}
                    applyHidden(table, hidden);
                });
                pop.appendChild(row);
            });
            const reset = document.createElement('button');
            reset.type = 'button';
            reset.className = 'pb-colvis-reset';
            reset.textContent = 'Reset';
            reset.addEventListener('click', () => {
                hidden = [];
                try { localStorage.removeItem(colKey(table)); } catch (_) {}
                applyHidden(table, hidden);
                render();
            });
            pop.appendChild(reset);
        };

        wrap.querySelector('button').addEventListener('click', (e) => {
            e.stopPropagation();
            if (!pop.hidden) { pop.hidden = true; return; }
            document.querySelectorAll('.pb-colvis-pop').forEach((p) => { p.hidden = true; });
            render();
            pop.hidden = false;
            const r = e.currentTarget.getBoundingClientRect();
            pop.style.top = (r.bottom + 6) + 'px';
            pop.style.left = Math.max(8, Math.min(window.innerWidth - pop.offsetWidth - 8, r.right - pop.offsetWidth)) + 'px';
        });
        document.addEventListener('click', (e) => { if (!pop.contains(e.target)) pop.hidden = true; });
        window.addEventListener('scroll', () => { pop.hidden = true; }, { passive: true, capture: true });
        last.classList.add('pb-th-gear');
        last.appendChild(wrap);
    }

    // Status pills become a coloured dot + plain text, keeping each pill's own colour.
    function dotBadges(table) {
        table.querySelectorAll('tbody .badge').forEach((b) => {
            if (b.closest('.pb-std-off') || b.dataset.pbDot) return;
            // Only a lone status-like pill; tag lists (placeholders, amenities) stay chips.
            const cell = b.closest('td');
            if (!cell || cell.querySelectorAll('.badge').length !== 1 || /[{}#]/.test(b.textContent)) return;
            const cs = getComputedStyle(b);
            const rgb = (c) => (c.match(/\d+(\.\d+)?/g) || []).map(Number);
            const fg = rgb(cs.color);
            const bg = rgb(cs.backgroundColor);
            const light = (a) => a.length >= 3 && a[0] > 225 && a[1] > 225 && a[2] > 225;
            const solidBg = bg.length >= 3 && (bg.length < 4 || bg[3] > 0.5) && !light(bg);
            b.style.setProperty('--pb-dot', light(fg) && solidBg ? cs.backgroundColor : cs.color);
            b.dataset.pbDot = '1';
            b.classList.add('pb-dot');
        });
    }

    // Long text in a fixed-width cell ends in "…" with the full text on hover.
    function clampCells(table) {
        table.querySelectorAll('tbody td').forEach((td) => {
            if (td.style.maxWidth && !td.title) {
                td.classList.add('pb-cell-clamp');
                td.title = textOf(td);
            }
        });
    }

    function standardizeTables() {
        const scope = root();
        if (!scope) return;
        scope.querySelectorAll('table').forEach((t) => {
            if (t.closest('.pb-std-off, .modal, .fc, .flatpickr-calendar') || !t.querySelector('thead th')) return;
            t.classList.add('pb-std-table');
            const lastTh = t.querySelector('thead tr:last-child > th:last-child');
            if (lastTh && isActionTh(lastTh) && t.querySelectorAll('thead tr').length === 1) t.classList.add('pb-has-action');
            const card = t.closest(CARD);
            if (card) card.classList.add('pb-table-card');
            const wrap = t.closest('.table-responsive');
            if (wrap) {
                wrap.style.setProperty('overflow', 'auto', 'important');
                wrap.classList.add('pb-table-scroll');
            }
            enableSort(t);
            enableColumnPicker(t);
            dotBadges(t);
            clampCells(t);
        });
    }

    /* ── 3. Export buttons where a page has none ─────────────────────── */

    function mainTable(scope) {
        return [...scope.querySelectorAll('table.pb-std-table')]
            .filter((t) => t.querySelectorAll('thead th').length >= 3 && !t.closest('.pb-no-export'))
            .sort((a, b) => b.offsetWidth * (b.rows.length + 1) - a.offsetWidth * (a.rows.length + 1))[0];
    }

    function addExports() {
        const scope = root();
        if (!scope || document.body.classList.contains('pb-no-export')) return;
        if (/\/dashboard\/?$/.test(location.pathname)) return; // overview widgets, not a report
        const hasExport = [...scope.querySelectorAll('[onclick], a[href]')].some((el) =>
            EXPORT_CALL.test(el.getAttribute('onclick') || '') || /export|\.pdf|print/i.test(el.getAttribute('href') || '') && el.closest('.page-header-card'));
        if (hasExport) return;
        const header = scope.querySelector('.page-header-card');
        const table = mainTable(scope);
        if (!header || !table) return;
        if (!table.id) table.id = 'pbMainTable';
        const title = textOf(header.querySelector('.page-title, h1, h2')) || document.title;
        const file = title.replace(/[^\w]+/g, '_').replace(/^_|_$/g, '').slice(0, 40) || 'report';

        // The title row is "title | actions". Everything after the title joins one
        // right-aligned action group, so the new buttons sit beside the existing ones.
        const heading = header.querySelector('.page-title, h1, h2, h3, h4');
        let titleRow = heading ? heading.parentElement : null;
        while (titleRow && titleRow !== header && getComputedStyle(titleRow).display !== 'flex') titleRow = titleRow.parentElement;
        let actions;
        if (titleRow && titleRow !== header && getComputedStyle(titleRow).display === 'flex') {
            const rest = [...titleRow.children].filter((c) => c !== heading && !c.contains(heading));
            if (rest.length === 1 && rest[0].tagName === 'DIV' && rest[0].querySelector('a, button')) {
                actions = rest[0];
            } else {
                actions = document.createElement('div');
                rest.forEach((c) => actions.appendChild(c));
                titleRow.appendChild(actions);
            }
        } else {
            actions = document.createElement('div');
            actions.style.cssText = 'display:flex; justify-content:flex-end; margin-bottom:8px;';
            header.prepend(actions);
        }
        actions.style.display = 'flex';
        actions.style.alignItems = 'center';
        actions.style.gap = '8px';
        actions.style.flexWrap = 'wrap';
        const id = table.id;
        const btns = [
            ['btn-tbl-copy', 'fa-regular fa-copy', 'Copy', () => window.copyTableToClipboard && copyTableToClipboard(id)],
            ['btn-tbl-excel', 'fa-solid fa-file-excel', 'XL', () => window.exportTableExcel && exportTableExcel(id, file)],
            ['btn-export-csv', 'fa-solid fa-file-csv', 'CSV', () => window.exportTableCSV && exportTableCSV(id, file)],
            ['btn-export-pdf', 'fa-solid fa-file-pdf', 'PDF', () => window.exportTablePDF && exportTablePDF(id, file)],
            ['btn-tbl-print', 'fa-solid fa-print', 'Print', () => window.printTable && printTable(id)],
        ];
        btns.forEach(([cls, icon, label, fn]) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = cls + ' pb-auto-export';
            b.title = label;
            b.innerHTML = '<i class="' + icon + '"></i> ' + label;
            b.addEventListener('click', fn);
            actions.appendChild(b);
        });
    }

    /* ── 4. Quick search: say so when nothing matches ─────────────────── */

    function watchQuickSearch() {
        const sync = (input) => {
            const m = /filterTableSearch\(\s*['"]([^'"]+)['"]/.exec((input.getAttribute('onkeyup') || '') + (input.getAttribute('oninput') || ''));
            const table = m && document.getElementById(m[1]);
            const body = table && table.tBodies[0];
            if (!body) return;
            const rows = [...body.rows].filter((r) => !r.classList.contains('pb-nomatch') && !r.querySelector('td[colspan]'));
            const none = rows.length > 0 && rows.every((r) => r.style.display === 'none');
            let msg = body.querySelector('tr.pb-nomatch');
            if (none && !msg) {
                msg = document.createElement('tr');
                msg.className = 'pb-nomatch';
                const td = document.createElement('td');
                td.colSpan = table.querySelectorAll('thead tr:last-child > th').length || 1;
                td.textContent = 'No matching records on this page';
                msg.appendChild(td);
                body.appendChild(msg);
            } else if (!none && msg) {
                msg.remove();
            }
        };
        ['keyup', 'input', 'search'].forEach((ev) => document.addEventListener(ev, (e) => {
            const t = e.target;
            if (t instanceof HTMLInputElement && /filterTableSearch/.test((t.getAttribute('onkeyup') || '') + (t.getAttribute('oninput') || ''))) {
                setTimeout(() => sync(t), 0);
            }
        }));
    }

    function run() {
        const steps = [moveFilters, standardizeTables, addExports, watchQuickSearch];
        steps.forEach((s) => { try { s(); } catch (e) { if (window.console) console.warn('pb-table-standard', s.name, e); } });
        document.documentElement.classList.add('pb-std-ready');
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run);
    else run();
})();
