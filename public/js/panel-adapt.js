/**
 * Admin and Vendor panels: turns the markup of every page into the parts panel-list.js and panel-list.css work with,
 * so that all pages get the look and the table of SaaS Management without being written again.
 *
 *   KPI cards            .kpi-card / .stat-card rows          → .tba-sum of .tba-w
 *   Filter forms         GET forms above a list               → .tba-tabs: status tabs, selects, dates, search
 *   Quick search         search boxes of one table            → the same card; asks the server when the list has pages
 *   Export buttons       Copy / Excel / CSV / PDF / Print     → Excel, PDF, Print of the whole list
 *   Tables               one value per column, status = dot, row buttons in one menu
 *
 * Headers in the views may carry data-split="Guest|E-mail|Phone": the lines of a cell become columns of their own.
 * Phone and E-mail are found by what they look like, the others go by their order. The name "-" leaves a line out.
 * Loaded with "defer" before panel-list.js. Opt out with the class pb-std-off.
 */
(function () {
    'use strict';

    const SKIP = '.modal, .pb-std-off, .fc, .flatpickr-calendar, .offcanvas';
    const EXPORT_CALL = /copyTableToClipboard|exportTableExcel|exportTableCSV|exportTablePDF|printTable/;
    const make = (tag, cls, html) => { const el = document.createElement(tag); if (cls) el.className = cls; if (html) el.innerHTML = html; return el; };
    const squash = (s) => String(s || '').replace(/\s+/g, ' ').trim();
    const text = (el) => squash(el && el.textContent);
    const latin = (s) => s.replace(/[০-৯]/g, (d) => '০১২৩৪৫৬৭৮৯'.indexOf(d));
    /** The English text, also when Bangla mode has translated the page already. */
    const english = (el) => {
        if (!el) return '';
        if (el.nodeType === 3) return latin(squash(window.PBI18N?.original ? window.PBI18N.original(el) : el.nodeValue));
        const walk = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        let out = '';
        for (let n = walk.nextNode(); n; n = walk.nextNode()) out += ' ' + (window.PBI18N?.original ? window.PBI18N.original(n) : n.nodeValue);
        return latin(squash(out));
    };
    const slug = (s) => s.toLowerCase().replace(/&/g, 'and').replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
    const isAfter = (a, b) => !!(a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING);

    /* ── Tables ──────────────────────────────────────────────────────── */

    const TONES = [
        ['red', /\b(cancell?ed|rejected|failed|blocked|banned|expired|suspended|overdue|error|locked|absent|urgent|critical|problem)\b/],
        ['gold', /\b(pending|waiting|awaiting|unpaid|processing|on hold|in review|refund|not marked|late|due|medium|high|half|warning|trial|requested|initiated|needs reply|to do|unread)\b/],
        ['gray', /\b(inactive|hidden|draft|off|closed|archived|disabled|not featured|unpublished|standard|low|no|none|never)\b/],
        ['blue', /\b(completed|checked out|resolved|settled|reconciled|refunded|returned|on leave|new)\b/],
        ['', /\b(active|approved|confirmed|paid|verified|published|open|live|success|successful|working|present|featured|enabled|shown|on|yes|ok|in progress|credit|booked|sent|replied|answered)\b/],
    ];
    const toneOf = (word) => { const w = word.toLowerCase().replace(/[_-]+/g, ' '); return TONES.find(([, re]) => re.test(w)); };

    const isBlock = (el) => {
        if (/(^|\s)(badge|btn)/.test(el.className)) return el.style.display === 'block';
        if (/inline/.test(el.style.display) || /d-inline/.test(el.className)) return false;
        return /^(DIV|P|UL|LI|H[1-6])$/.test(el.tagName) || /block|flex/.test(el.style.display) || /\bd-(block|flex)\b/.test(el.className);
    };

    /** The lines a reader sees in a cell: arrays of nodes. A picture alone joins the line after it. */
    function linesOf(td) {
        const lines = [];
        let line = [];
        const flush = () => { if (line.length) lines.push(line); line = []; };
        const visit = (node) => {
            if (node.nodeType === 3) { if (node.nodeValue.trim()) line.push(node); return; }
            if (node.nodeType !== 1 || node.tagName === 'SCRIPT') return;
            if (node.tagName === 'BR') { flush(); return; }
            if (/\bflex-column\b/.test(node.className) || node.style.flexDirection === 'column') { [...node.childNodes].forEach((c) => { flush(); visit(c); }); flush(); return; }
            const inner = [...node.children].some((c) => isBlock(c) || c.tagName === 'BR' || c.querySelector('br, div, p, .d-block, [style*="display:block"], [style*="display: block"]'));
            const row = /flex/.test(node.style.display) && !/column/.test(node.style.flexDirection) || /\bd-flex\b/.test(node.className) && !/flex-column/.test(node.className);
            if (isBlock(node)) flush();
            if (inner || (row && node.children.length > 1 && !node.matches('a, button'))) [...node.childNodes].forEach(visit); else line.push(node);
            if (isBlock(node)) flush();
        };
        [...td.childNodes].forEach(visit);
        flush();
        const has = (l) => l.some((n) => squash(n.textContent) !== '');
        return lines.reduce((out, l) => { const last = out[out.length - 1]; if (last && !has(last)) last.push(...l); else out.push(l); return out; }, []).filter((l) => has(l) || l.some((n) => n.nodeType === 1 && (n.matches('img, i') || n.querySelector('img, i'))));
    }

    const KINDS = [
        [/phone|mobile/i, (s) => /^\+?[\d\s()-]{8,}$/.test(s)],
        [/e-?mail/i, (s) => /\S+@\S+/.test(s) || /^no e-?mail/i.test(s)],
    ];

    const JOINED = /\s*(?:[•·|→]|\s(?:to|–)(?=\s+\d))\s*/;
    const written = (nodes) => squash(nodes.map((n) => n.textContent).join(' '));
    /** Breaks a line that holds several values, until there is one per name: first at its marks, then between its parts. */
    function breakLines(lines, want) {
        for (let n = 0; n < lines.length && lines.length < want; n++) {
            const parts = written(lines[n]).split(JOINED).filter(Boolean);
            if (parts.length < 2 || lines[n].some((x) => x.nodeType === 1 && (x.matches('a, img') || x.querySelector('a, img')))) continue;
            const room = want - lines.length + 1;
            const kept = parts.length > room ? [...parts.slice(0, room - 1), parts.slice(room - 1).join(' · ')] : parts;
            lines.splice(n, 1, ...kept.map((p) => [document.createTextNode(p)]));
            n += kept.length - 1;
        }
        for (let n = 0; n < lines.length && lines.length < want; n++) {
            const out = lines[n].reduce((all, x) => { const last = all[all.length - 1]; if (last && !written(last)) last.push(x); else if (squash(x.textContent) || !last) all.push([x]); else last.push(x); return all; }, []);
            if (out.length > 1) { const room = want - lines.length + 1; lines.splice(n, 1, ...out.slice(0, room - 1), out.slice(room - 1).flat()); n += Math.min(out.length, room) - 1; }
        }
        return lines;
    }

    function split(th, i, rows) {
        const all = th.dataset.split.split('|').map((n) => n.trim());
        const names = all.filter((n) => n !== '-');
        delete th.dataset.split;
        names.reduce((at, name, n) => {
            if (n === 0) { if (english(th) !== name) th.textContent = name; return th; }
            const more = th.ownerDocument.createElement('th');
            more.textContent = name;
            at.after(more);
            return more;
        }, th);
        rows.forEach((tr) => {
            const td = tr.cells[i];
            let lines = linesOf(td);
            // The round letter beside a name says nothing new.
            if (lines.length > 1 && /^\p{L}{1,2}$/u.test(squash(lines[0].map(english).join(' '))) && !lines[0].some((x) => x.nodeType === 1 && x.querySelector('img'))) lines.shift();
            const cells = names.map((_, n) => (n ? td.ownerDocument.createElement('td') : td));
            const taken = names.map(() => []);
            if (all.length === 1) taken[0] = lines.flatMap((l, n) => (n ? [document.createTextNode(', '), ...l] : l)); else {
                lines = breakLines(lines, names.length);
                names.forEach((name, n) => {
                    const kind = KINDS.find(([re]) => re.test(name));
                    if (!kind) return;
                    const at = lines.findIndex((l) => kind[1](squash(l.map(english).join(' '))));
                    taken[n] = at > -1 ? lines.splice(at, 1)[0] : null;
                });
                const open = names.map((_, n) => n).filter((n) => taken[n] && !taken[n].length);
                if (names.length < all.length) lines.length = Math.min(lines.length, open.length);
                lines.forEach((l, n) => { const at = open[Math.min(n, open.length - 1)]; if (at === undefined) return; if (n >= open.length) taken[at].push(document.createTextNode(' · ')); taken[at].push(...l); });
            }
            const extra = [...td.querySelectorAll('.modal')];
            td.replaceChildren();
            td.removeAttribute('style');
            cells.forEach((c, n) => {
                let parts = taken[n] || [];
                // A box with only a decorative icon in it stood for a missing picture.
                if (parts.some((x) => squash(x.textContent))) parts = parts.filter((x) => x.nodeType === 3 || squash(x.textContent) || x.matches('img, input, svg, [class*=star]') || x.querySelector('img, input, svg, [class*=star]'));
                const pic = parts.some((x) => x.nodeType === 1 && (x.matches('img') || x.querySelector('img')));
                const seat = pic ? c.ownerDocument.createElement('span') : c;
                if (pic) { seat.className = 'tba-pic'; c.append(seat); }
                const words = pic ? c.ownerDocument.createElement('span') : seat;
                parts.forEach((x, at) => (pic && x.nodeType === 1 && (x.matches('img') || x.querySelector('img')) && !squash(x.textContent) ? seat : words).append(x, /^,/.test(parts[at + 1]?.nodeValue || '') ? '' : ' '));
                if (pic && squash(words.textContent)) { words.className = 'tba-cut'; seat.append(words); }
                c.querySelectorAll('i').forEach((x) => { if (!squash(x.textContent) && /fa-(phone|envelope|bed|user|users|user-group|user-tie|cloud|moon|clock|plane|plane-arrival|arrow-down-long|hotel|location-dot|calendar|wallet|google)$/.test(x.className.replace(/ (me|mx|ms|text|opacity)-\S+/g, ''))) x.remove(); });
                if (!squash(c.textContent) && !c.querySelector('img, i')) c.textContent = '—';
                if (n) cells[n - 1].after(c);
            });
            td.append(...extra);
        });
    }
    const ACT_ICONS = [[/delete|remove|trash/i, 'fa-trash-can'], [/edit/i, 'fa-pen-to-square'], [/view|open|detail|preview|manage/i, 'fa-eye'], [/print|invoice|statement/i, 'fa-print'], [/approve|confirm|accept|publish|enable|activate/i, 'fa-check'], [/reject|cancel|block|disable|suspend/i, 'fa-ban'], [/call|phone/i, 'fa-phone'], [/mail/i, 'fa-envelope'], [/copy/i, 'fa-copy']];
    const DROP_CLASS = /^(btn|btn-.*|dropdown-item|text-(?!decor).*|fw-.*|p[xyse]?-.*|m[xyse]?-.*|d-.*|w-.*|h-.*|gap-.*|align-.*|justify-.*|shadow.*|border.*|rounded.*|bg-.*|small|fs-.*|action-btn|action-gear-btn|action-3dot-btn|link-.*)$/;

    function act(el, label) {
        const bad = /danger/.test(el.className) || !!el.querySelector('.text-danger') || /color:\s*#(dc2626|ef4444|ff4d4f|ea5455|b91c1c)/i.test(el.getAttribute('style') || '');
        const name = label || english(el) || el.getAttribute('title') || el.getAttribute('aria-label') || el.dataset.bsOriginalTitle || 'Open';
        const icon = el.querySelector('i, svg');
        const hidden = el.style.display === 'none';
        [...el.classList].forEach((c) => { if (DROP_CLASS.test(c)) el.classList.remove(c); });
        el.removeAttribute('style');
        if (hidden) el.style.display = 'none';
        el.classList.add('tba-act');
        if (bad || /^(delete|remove|reject|cancel|block|archive)\b/i.test(name)) el.classList.add('is-bad');
        if (icon) { icon.removeAttribute('style'); icon.className = icon.className.baseVal === undefined ? [...icon.classList].filter((c) => /^(fa|bi)/.test(c) && !/^fa-(xs|sm|lg|\dx)$/.test(c)).join(' ') : icon.className; } else el.prepend(make('i', 'fa-solid ' + (ACT_ICONS.find(([re]) => re.test(name))?.[1] || 'fa-angle-right')));
        if (!text(el)) el.append(' ' + name);
        return el;
    }

    /** Every link, button and form of an action cell, in one list for the row menu. */
    function gatherActs(td) {
        if (td.querySelector('.tba-row-acts')) return;
        const acts = td.ownerDocument.createElement('div');
        acts.className = 'tba-row-acts';
        const items = [...td.querySelectorAll('a[href], a[onclick], button, form')].filter((el) => !el.closest('.modal')
            && el.getAttribute('data-bs-toggle') !== 'dropdown'
            && !(el.tagName !== 'FORM' && el.closest('form') && td.contains(el.closest('form')))
            && !el.classList.contains('btn-close')
            // Hidden by partials/staff-refused-actions: this staff account may not use it.
            && el.style.getPropertyPriority('display') !== 'important');
        if (!items.length) { if (td.querySelector('[style*="important"]')) td.replaceChildren(...td.querySelectorAll('.modal, script, template')); return; }
        items.forEach((el) => {
            if (el.tagName !== 'FORM') { acts.append(act(el)); return; }
            const fields = el.querySelectorAll('input:not([type=hidden]), select, textarea');
            el.removeAttribute('style');
            el.className = fields.length ? 'tba-actf' : 'tba-actb';
            fields.forEach((f) => { f.removeAttribute('style'); if (!/checkbox|radio/.test(f.type)) { f.className = f.tagName === 'SELECT' ? 'form-select' : 'form-control'; f.dataset.pbEnhanced = '1'; } });
            el.querySelectorAll('button, input[type=submit]').forEach((b) => { act(b); if (fields.length) b.classList.add('is-main'); });
            acts.append(el);
        });
        const keep = [...td.querySelectorAll('.modal, script, template')];
        td.replaceChildren(acts, ...keep);
    }

    const NUM = /^[-+−]?\s*(?:৳|BDT|Tk\.?|\$)?\s*[-+−]?\s*\d[\d,]*(?:\.\d+)?\s*(?:BDT|%)?$/i;
    const NOT_NUM = /phone|details|mobile|\bref|reference|\bid\b|date|time|code|account|month|year|\bip\b|key|number|transaction/i;
    const DATED = /date|time|check.?in|check.?out|joined|submitted|created|booked|valid|until|expir|when|last|asked|requested|updated|month|blocked on|start|end/i;

    function readCells(table, ths, rows) {
        ths.forEach((th, i) => {
            const k = th.dataset.k;
            if (['action', 'tick'].includes(k)) return;
            const cells = rows.map((tr) => tr.cells[i]).filter(Boolean);
            const label = english(th);
            if (cells.some((c) => c.querySelector('input:not([type=hidden]), select, textarea'))) { th.classList.add('no-sort'); return; }
            cells.forEach((td) => tidyCell(td));
            const words = cells.map((c) => english(c)).filter((v) => v && !/^[-—–]$|^n\/a$/i.test(v));
            if (!th.dataset.num && words.length && !NOT_NUM.test(label) && words.every((w) => NUM.test(w))) {
                const isMoney = words.some((w) => /৳|BDT|Tk|\$/i.test(w)) || words.every((w) => /\.\d\d$/.test(w));
                if (!words.some((w) => w.includes('%'))) {
                    th.dataset.num = isMoney ? 'money' : 'int';
                    if (isMoney && /amount|total|gross|commission|fee|net|paid|earn|payout|sales|revenue|refund|received|due|balance|spent|volume/i.test(label) && !/rate|per |min|a month/i.test(label)) th.dataset.sum = '';
                }
            }
            if (th.dataset.num === 'money') cells.forEach(plainMoney);
            if (DATED.test(label)) cells.forEach((td) => {
                if (/\d/.test(english(td)) && squash(td.textContent).length < 40) td.classList.add('tba-when');
                if (td.dataset.sort) return;
                const v = english(td).replace(/^[^\dA-Z]*/, '');
                const t = /\d{4}/.test(v) ? Date.parse(v.split(/\s+(?:→|–|to)\s+/)[0].replace(/,\s*(\d{1,2}:)/, ' $1')) : NaN;
                if (!Number.isNaN(t)) td.dataset.sort = t;
            });
        });
    }

    /** "BDT 5,500" and "৳ 5,500 BDT" are written ৳5,500, as everywhere else. */
    function plainMoney(td) {
        const walk = document.createTreeWalker(td, NodeFilter.SHOW_TEXT);
        const nodes = [];
        for (let n = walk.nextNode(); n; n = walk.nextNode()) nodes.push(n);
        const whole = squash(td.textContent);
        const clean = whole.replace(/\b(BDT|Tk\.?)\b|টাকা/gi, '').replace(/৳/g, '').trim();
        if (!nodes.length || !/\d|[০-৯]/.test(clean)) return;
        const neat = clean.replace(/\s+/g, '');
        const sign = /^[-−]/.test(neat) ? '-' : '';
        nodes.forEach((n, i) => { n.nodeValue = i ? '' : sign + '৳' + neat.replace(/^[-+−]/, ''); });
    }

    /** One look inside a cell: a lone badge is a dot and a word, extra badges are small chips, long text ends in "…". */
    function tidyCell(td) {
        if (td.style.display !== 'none') td.removeAttribute('style');
        const chips = [...td.querySelectorAll('.badge, .st-pill')].filter((b) => !b.closest('.modal') && squash(b.textContent));
        // Many labels in one cell read better as one line of words.
        if (chips.length > 1 && (chips.length > 3 || !chips.some((b) => toneOf(english(b)))) && !td.querySelector('button, form, a') && squash(td.textContent).replace(/\s/g, '') === chips.map((b) => squash(b.textContent)).join('').replace(/\s/g, '')) td.textContent = chips.map((b) => squash(b.textContent)).join(', ');
        humanise(td);
        const pills = [...td.querySelectorAll('.badge, .badge-status, [class*="status-badge"], [class*="badge-"], .tag-pill, .st-pill')].filter((b) => !b.parentElement.closest('.badge, .badge-status') && !b.matches('.tba-tag'));
        if (pills.length === 1 && squash(td.textContent) === squash(pills[0].textContent) && squash(td.textContent).length < 34) {
            const word = english(pills[0]);
            const tone = toneOf(word);
            // A label that is no status (a gateway, a role, a count) is plain text.
            if (!tone) { const plain = td.ownerDocument.createElement('span'); plain.append(...pills[0].childNodes); plain.querySelectorAll('i').forEach((i) => i.remove()); if (word.length > 3 && /^[A-Z][A-Z _\-/()&]+$/.test(word)) capital(plain); pills[0].replaceWith(plain); }
            if (tone) {
                pills[0].querySelectorAll('i').forEach((i) => i.remove());
                pills[0].className = 'tba-tag' + (tone[0] ? ' ' + tone[0] : '');
                pills[0].removeAttribute('style');
                if (word === word.toUpperCase()) capital(pills[0]);
            }
        }
        const long = squash(td.textContent);
        if (long === '' && !td.querySelector('img, i, svg, input, select, button')) td.textContent = '—';
        if (long.length > 32 && !td.querySelector('table, ul, button, form, .badge ~ .badge')) { td.classList.add('tba-long'); if (!td.title) td.title = long; }
    }
    /** Words as they are stored ("pay_at_hotel") are written for a reader. */
    function humanise(td) {
        const only = /^[a-z][a-z ]{2,}$/.test(squash(td.textContent)) && [...td.childNodes].length < 4;
        const walk = document.createTreeWalker(td, NodeFilter.SHOW_TEXT);
        for (let n = walk.nextNode(); n; n = walk.nextNode()) {
            if (only && n.nodeValue.trim()) { n.nodeValue = n.nodeValue.replace(/[a-z]/, (c) => c.toUpperCase()); break; }
            if (/\bBDT\s+(?=\d)/.test(n.nodeValue) && !n.parentElement.closest('.modal')) n.nodeValue = n.nodeValue.replace(/\bBDT\s+(?=\d)/g, '৳');
            if (/^\s*[a-z]+(_[a-z]+)+\s*$/i.test(n.nodeValue) && !n.parentElement.closest('code, .modal')) n.nodeValue = squash(n.nodeValue).replace(/_/g, ' ').toLowerCase().replace(/^./, (c) => c.toUpperCase());
        }
    }
    function capital(el) {
        const walk = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        let first = true;
        for (let n = walk.nextNode(); n; n = walk.nextNode()) {
            if (!/[A-Z]/.test(n.nodeValue) || n.nodeValue !== n.nodeValue.toUpperCase()) { if (n.nodeValue.trim()) first = false; continue; }
            const low = n.nodeValue.toLowerCase();
            n.nodeValue = first ? low.replace(/[a-z]/, (c) => c.toUpperCase()) : low;
            first = false;
        }
    }

    /**
     * Prepares one table. Also used on the copies an export fetches, so it may not look at sizes or styles.
     * Returns false when the table is not a plain list (two header rows, merged headers).
     */
    function adaptTable(table) {
        if (table.dataset.tba) return true;
        const head = table.tHead;
        if (!head || head.rows.length !== 1 || [...head.rows[0].cells].some((c) => c.colSpan > 1 || c.tagName !== 'TH')) return false;
        table.dataset.tba = '1';
        const headRow = head.rows[0];
        const count = headRow.cells.length;
        const rows = [...table.tBodies].flatMap((b) => [...b.rows]).filter((r) => r.cells.length === count);

        // An own number column gives way to SL.
        if (/^(#|sl|no\.?|s\/n)$/i.test(english(headRow.cells[0]))) { headRow.cells[0].remove(); rows.forEach((r) => r.cells[0].remove()); }

        let ths = [...headRow.cells];
        ths.forEach((th, i) => {
            const label = english(th);
            const cells = rows.map((r) => r.cells[i]);
            if (th.dataset.k) return;
            if (i === 0 && !label && (th.querySelector('input[type=checkbox]') || cells.some((c) => c.querySelector('input[type=checkbox]')))) th.dataset.k = 'tick';
            else if (/^(actions?|details)$/i.test(label) || (!label && i === ths.length - 1 && cells.some((c) => c.querySelector('a, button')))) {
                if (!cells.some((c) => [...c.querySelectorAll('input:not([type=hidden]), select, textarea')].some((f) => !f.closest('.modal, form')))) { th.dataset.k = 'action'; if (!label) th.textContent = 'Action'; }
            }
        });
        for (let i = ths.length - 1; i >= 0; i--) if (ths[i].dataset.split) split(ths[i], i, rows);
        ths = [...headRow.cells];
        const used = {};
        ths.forEach((th, i) => {
            let k = th.dataset.k || slug(english(th)) || 'c' + i;
            if (used[k]) k += '_' + (++used[k]); else used[k] = 1;
            th.dataset.k = k;
            th.removeAttribute('style');
        });
        const at = ths.findIndex((t) => t.dataset.k === 'action');
        if (at > -1) rows.forEach((r) => gatherActs(r.cells[at]));
        const tick = ths.findIndex((t) => t.dataset.k === 'tick');
        if (tick > -1) {
            ths[tick].className = 'tba-tk th-checkbox no-sort';
            ths[tick].querySelector('input')?.setAttribute('data-tba-all', '');
            if (!ths[tick].querySelector('input')) ths[tick].innerHTML = '<input type="checkbox" data-tba-all aria-label="Tick all rows on this page">';
            rows.forEach((r) => { r.cells[tick].className = 'tba-tk td-checkbox'; r.cells[tick].removeAttribute('style'); r.cells[tick].querySelector('input[type=checkbox]')?.classList.add('tba-tick'); });
        }
        readCells(table, ths, rows);
        table.classList.add('tba-table', 'tba-auto');
        // Vendor panel: one line per row, except where a row holds fields to fill in.
        const fills = (c) => [...c.querySelectorAll('input:not([type=hidden], [type=checkbox]), select, textarea')].some((f) => !f.closest('.modal, form'));
        if (document.body.hasAttribute('data-tba-one') && !rows.some((r) => [...r.cells].some(fills))) table.classList.add('tba-one');
        table.style.removeProperty('min-width');
        table.querySelectorAll('tbody td[colspan]').forEach((td) => { if (td.parentNode.cells.length === 1) td.colSpan = headRow.cells.length; });
        return true;
    }

    const contentOf = (doc) => doc.querySelector('#stockiflyContent, #vendorContent') || doc.body;
    const tablesOf = (doc) => [...contentOf(doc).querySelectorAll('table')].filter((t) => !t.closest(SKIP) && t.tHead);
    /** Tables without an id get one by their place, the same on the page and on a fetched copy. */
    function nameTables(doc) { tablesOf(doc).forEach((t, i) => { if (!t.id) t.id = 'tbaList' + (i + 1); }); }

    window.PanelAdapt = {
        /** A page read by an export: the same tables as on screen. */
        page(doc) { if (doc.querySelector('.tba')) return; nameTables(doc); tablesOf(doc).forEach(adaptTable); adaptCards(contentOf(doc)); },
    };

    /* ── KPI cards ───────────────────────────────────────────────────── */

    const COLOURS = ['#7367F0', '#00CFE8', '#28C76F', '#FF9F43', '#EA5455', '#1890ff', '#64748b', '#f97316'];
    const ICONS = [[/commission|percent|rate/i, 'fa-percent'], [/revenue|sales|turnover|profit|earning|income/i, 'fa-chart-line'], [/pay|payout|amount|fee|balance|escrow|settled|disburs|withdraw/i, 'fa-wallet'], [/pending|wait|queue/i, 'fa-hourglass-half'], [/cancel|reject|block|banned|suspend|fail/i, 'fa-ban'], [/active|live|confirm|approved|verified|published|working/i, 'fa-circle-check'], [/user|guest|customer|member|staff|partner|vendor|tenant|account|admin/i, 'fa-users'], [/room/i, 'fa-bed'], [/propert|hotel|listing|inventory/i, 'fa-building'], [/review|rating|star/i, 'fa-star'], [/ticket|support|inquir|message/i, 'fa-headset'], [/coupon|deal|promo|offer|discount/i, 'fa-tag'], [/destination|region|location|hub|cit(y|ies)/i, 'fa-location-dot'], [/booking|stay|reserv|ride|order|trip/i, 'fa-calendar-check'], [/view|search|click/i, 'fa-magnifying-glass'], [/photo|slide|banner|image/i, 'fa-image'], [/page|log|event|record|template/i, 'fa-file-lines'], [/date|day|month/i, 'fa-calendar-days']];
    const CARD_SEL = '.kpi-card, .stat-card, .stats-card, .card.border-start.border-4';
    const hex = (c) => { const m = String(c || '').match(/#[0-9a-f]{3,8}|rgba?\([^)]+\)/i); return m ? m[0] : ''; };
    const isPlain = (c) => { const m = c.match(/^#([0-9a-f]{6})$/i); if (!m) return !c || c.length < 7; const [r, g, b] = [0, 2, 4].map((i) => parseInt(m[1].slice(i, i + 2), 16)); return Math.max(r, g, b) - Math.min(r, g, b) < 45 || Math.min(r, g, b) > 200; };

    function adaptCards(scope) {
        const groups = new Map();
        scope.querySelectorAll(CARD_SEL).forEach((c) => {
            if (c.closest(SKIP) || c.closest('.tba-w') || c.querySelector('form, input, select, canvas, table, button')) return;
            const row = c.closest('.row') || c.parentElement;
            if (!groups.has(row)) groups.set(row, []);
            groups.get(row).push(c);
        });
        groups.forEach((cards, row) => {
            // A row that also holds other things stays as it is.
            const cols = [...row.children].filter((c) => text(c));
            if (cards.length < 2 || cols.length !== cards.length) return;
            const built = cards.map((c, i) => buildCard(c, i));
            if (built.some((b) => !b)) return;
            const sum = make('div', 'tba-sum is-' + (built.length > 6 ? Math.ceil(built.length / 2) : built.length));
            if (row.id) sum.id = row.id;
            sum.append(...built);
            row.replaceWith(sum);
        });
    }

    function buildCard(card, n) {
        const label = card.querySelector('.kpi-label, .kpi-title, .stat-label, .stat-title, .stats-label') || card.querySelector('p, span, small, div:not(:has(*))');
        const value = card.querySelector('.kpi-value, .stat-value, .stat-number, .stats-value') || [...card.querySelectorAll('p, h1, h2, h3, h4, h5, .h1, .h2, .h3, .h4, .h5, .h6, strong')].find((e) => e !== label && text(e));
        if (!label || !value || label === value || label.contains(value) || value.contains(label)) return null;
        const link = card.tagName === 'A' ? card : card.closest('a') || (card.querySelectorAll('a[href]').length === 1 ? card.querySelector('a[href]') : null);
        const name = english(label);
        const own = [...card.querySelectorAll('i')].find((i) => !label.contains(i) && !value.contains(i) && !text(i.parentElement) && i.parentElement !== card) || label.querySelector('i') || null;
        const bar = card.querySelector('.kpi-accent-bar');
        const tints = [bar?.style.background, own?.style.color, own?.parentElement.style.color, own?.parentElement.style.background, label.style.color, value.style.color].map(hex);
        const colour = tints.find((c) => !isPlain(c)) || COLOURS[n % COLOURS.length];
        const icon = own ? [...own.classList].filter((c) => /^(fa|bi)/.test(c)).join(' ') : 'fa-solid ' + (ICONS.find(([re]) => re.test(name))?.[1] || 'fa-chart-simple');
        const notes = [...card.querySelectorAll('small, span, p, div')].filter((e) => text(e) && ![label, value].some((x) => x === e || x.contains(e) || e.contains(x)) && !(own && e.contains(own)) && ![...e.querySelectorAll('small, span, p, div')].some((x) => text(x)));

        const out = make(link ? 'a' : 'div', 'tba-w');
        out.style.setProperty('--acc', colour);
        if (link) { out.href = link.href; if (link.target) out.target = link.target; }
        const box = make('div');
        const a = make('span');
        a.append(...label.childNodes);
        a.querySelectorAll('i').forEach((i) => i.remove());
        if (name === name.toUpperCase()) titleCase(a);
        const b = make('strong');
        if (value.id) b.id = value.id;
        b.append(...value.childNodes);
        const walk = document.createTreeWalker(b, NodeFilter.SHOW_TEXT);
        for (let t = walk.nextNode(); t; t = walk.nextNode()) t.nodeValue = t.nodeValue.replace(/(^|\s)BDT\s+(?=[\d০-৯])/g, '$1৳').replace(/৳\s+(?=[\d০-৯])/g, '৳').replace(/([\d০-৯])\s+BDT\b/g, '$1');
        box.append(a, b);
        a.title = text(a);
        if (notes.length) {
            const s = make('small');
            notes.forEach((e, i) => { if (i) s.append(' · '); if (e.id) s.id = e.id; e.querySelectorAll('i').forEach((x) => x.remove()); s.append(...e.childNodes); });
            s.querySelectorAll('a').forEach((x) => x.replaceWith(...x.childNodes));
            s.title = text(s);
            box.append(s);
        }
        const mark = make('i', icon);
        mark.setAttribute('aria-hidden', 'true');
        out.append(box, mark);
        return out;
    }
    const SMALL = /^(of|and|to|in|the|for|by|per|not|over)$/;
    function titleCase(el) {
        const walk = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        for (let n = walk.nextNode(); n; n = walk.nextNode()) n.nodeValue = n.nodeValue.toLowerCase().replace(/[a-z][a-z']*/g, (w, i) => (/^(id|ip|vip|pms|db|cta|sms|vat|gbv|cms|saas|tpn)$/.test(w) ? (w === 'saas' ? 'SaaS' : w.toUpperCase()) : i && SMALL.test(w) ? w : w[0].toUpperCase() + w.slice(1)));
    }

    /* ── The page itself ─────────────────────────────────────────────── */

    if (document.querySelector('.tba')) return; // written in these parts already
    const content = document.querySelector('#stockiflyContent, #vendorContent');
    if (!content) return;
    content.classList.add('tba-root');
    const CARD = '.data-table-card, .stockifly-card, .table-card, .admin-table-card, .st-card, .lf-card, .card, .saas-card';
    const cardOf = (t) => t.closest(CARD) || t.closest('.table-responsive') || t;
    const safely = (name, fn) => { try { fn(); } catch (e) { console.error('panel-adapt', name, e); } };

    let main = null;
    let isWide = () => true;

    function tables() {
        nameTables(document);
        const lists = tablesOf(document).filter((t) => adaptTable(t));
        // The list of the page: the widest table with the most rows.
        const area = content.querySelector('.page-content-area') || content;
        isWide = (t) => cardOf(t).getBoundingClientRect().width >= area.clientWidth * 0.7;
        const shown = lists.filter((t) => t.offsetParent !== null);
        main = [...shown].filter(isWide).sort((a, b) => b.rows.length - a.rows.length)[0] || (shown.length === 1 ? shown[0] : null);
        lists.forEach((t) => {
            const pager = pagerOf(t, lists);
            if (pager) { ['total', 'first', 'page'].forEach((k) => { t.dataset[k] = pager.dataset[k]; }); t.dataset.paged = '1'; } else {
                t.dataset.total = String([...t.tBodies].flatMap((b) => [...b.rows]).filter((r) => r.cells.length > 1).length);
                t.dataset.first = '1';
                if (!t.closest('form[method=post], form[method=POST]') && !t.querySelector('tbody :is(input:not([type=hidden]):not([type=checkbox]), select, textarea)')) t.dataset.local = '1';
            }
            const box = cardOf(t);
            if (box !== t && box.matches(CARD)) box.classList.add('tba-box');
            // One scroll box around each table, whatever the page used.
            let scroll = t.closest('.table-responsive');
            if (!scroll) {
                const p = t.parentElement;
                scroll = p.children.length === 1 && p !== box ? p : make('div');
                if (scroll !== p) { t.before(scroll); scroll.append(t); }
                scroll.classList.add('table-responsive');
            }
            scroll.removeAttribute('style');
        });
        if (main) { main.dataset.tbaList = ''; }
    }
    function pagerOf(t, lists) {
        const next = lists.find((o) => o !== t && isAfter(t, o));
        return [...content.querySelectorAll('.tba-pager')].find((p) => isAfter(t, p) && (!next || isAfter(p, next)));
    }

    /* Filters and search */
    const param = (name) => new URL(location.href).searchParams.get(name);
    const isFilter = (f) => {
        if (f.closest(SKIP) || f.classList.contains('pb-std-off') || (f.getAttribute('method') || 'get').toLowerCase() !== 'get') return false;
        if (f.closest('.dropdown-menu, table, header, nav, .admin-topbar') || f.querySelector('table, textarea, input[type=file]')) return false;
        const n = [...f.elements].filter((e) => e.matches('select, input') && !/hidden|submit|button|reset|image/.test(e.type)).length;
        return n >= 1 && n <= 12;
    };
    const nextTable = (el) => tablesOf(document).find((t) => isAfter(el, t) && t.dataset.tba);

    function labelOf(f, form) {
        const l = (f.id && form.querySelector('label[for="' + CSS.escape(f.id) + '"]')) || (f.parentElement !== form ? [...f.parentElement.children].find((c) => c.tagName === 'LABEL' && !c.contains(f)) : null);
        const t = text(l).replace(/[:*]+$/, '');
        return t === t.toUpperCase() ? t.charAt(0) + t.slice(1).toLowerCase() : t;
    }
    function searchBox(input, hint) {
        const q = make('div', 'tba-q');
        input.type = 'search';
        input.removeAttribute('style');
        input.className = 'form-control';
        input.dataset.pbEnhanced = '1';
        input.placeholder = input.placeholder || hint;
        input.setAttribute('aria-label', input.placeholder);
        const go = make('button', '', '<i class="fa-solid fa-magnifying-glass"></i>');
        go.title = 'Search';
        go.setAttribute('aria-label', 'Search');
        q.append(input, go);
        return q;
    }

    function filters() {
        [...content.querySelectorAll('form')].filter(isFilter).forEach((form) => {
            const place = form.parentElement;
            const table = nextTable(form);
            const inHead = !!form.closest('.page-header-card') && !(table && table === main);
            const phoneOnly = [...form.classList].filter((c) => /^d-(\w+-)?(none|flex|block)$/.test(c)).join(' ');
            const fields = [...form.elements].filter((e) => e.matches('select, input') && !/submit|button|reset|image/.test(e.type));
            const links = [...form.querySelectorAll('a[href], button[type=button]')].filter((a) => a.closest('form') === form);
            const heads = [...form.querySelectorAll('h1, h2, h3, h4, h5, h6')];
            const labels = new Map(fields.map((f) => [f, labelOf(f, form)]));
            const bar = make('div', 'tba-tabs' + (inHead ? ' is-inline' : ''));
            const out = [];
            let search = null;
            let needsButton = false;

            fields.forEach((f) => {
                if (f.type === 'hidden') { out.push(f); return; }
                const label = labels.get(f);
                f.removeAttribute('style');
                f.dataset.pbEnhanced = '1';
                if (label && !f.getAttribute('aria-label')) f.setAttribute('aria-label', label);
                if (f.tagName === 'SELECT') {
                    if (!inHead && !bar.querySelector('nav') && /^(status|state|type|days|source)$/.test(f.name) && f.options.length > 1 && f.options.length < 8 && (!f.getAttribute('onchange') || /^\s*this\.form\.submit\(\);?\s*$/.test(f.getAttribute('onchange'))) && !(f.name !== 'status' && f.name !== 'state' && form.elements.status)) {
                        const nav = make('nav');
                        nav.setAttribute('aria-label', label || 'Filter');
                        [...f.options].forEach((o) => {
                            const to = new URL(form.action || location.href);
                            new URL(location.href).searchParams.forEach((v, k) => { if (!/^(page|.*_page|per_page|rows)$/.test(k)) to.searchParams.set(k, v); });
                            to.searchParams.set(f.name, o.value);
                            const a = make('a');
                            a.href = to.href;
                            a.append(...o.childNodes);
                            if (/^all\s+(status|state|type|categor)\w*$/i.test(text(a))) a.textContent = 'All';
                            if (o.selected) { a.className = 'on'; a.setAttribute('aria-current', 'page'); }
                            nav.append(a);
                        });
                        bar.append(nav);
                        const keep = make('input');
                        keep.type = 'hidden';
                        keep.name = f.name;
                        keep.value = f.value;
                        out.push(keep);
                        return;
                    }
                    f.className = 'form-select';
                    if (!f.getAttribute('onchange')) f.addEventListener('change', () => form.requestSubmit());
                    const first = f.options[0];
                    const named = first && (first.value === '' || /^(all|any|select)\b/i.test(english(first)));
                    out.push(named || !label ? f : labelled(label, f));
                    return;
                }
                if (/checkbox|radio/.test(f.type)) { out.push(f.closest('label') || f.closest('.form-check') || f); needsButton = true; return; }
                if (!search && /^(text|search)$/.test(f.type)) { search = searchBox(f, label || 'Search'); return; }
                f.className = 'form-control';
                needsButton = true;
                out.push(/date|month|number|time/.test(f.type) ? labelled(label, f) : f);
            });
            // A list with pages is searched on the server.
            if (!search && table && table.dataset.paged && table === main && isWide(table)) search = searchBox(serverSearch(), 'Search this list');
            if (needsButton && !search) { const go = make('button', 'tba-go', '<i class="fa-solid fa-filter"></i> Apply'); out.push(go); }
            if (search) out.push(search);
            const names = fields.filter((f) => f.type !== 'hidden').map((f) => f.name).concat('search');
            const active = names.some((n) => param(n) && param(n) !== 'all');
            links.forEach((a) => {
                const isReset = /reset|clear/i.test(text(a) + ' ' + (a.title || '') + ' ' + (a.className || '')) || (!text(a) && a.querySelector('[class*=rotate], [class*=xmark], [class*=refresh], [class*=arrows-rotate]'));
                if (!isReset) { out.push(a); return; }
                if (active) { a.className = 'tba-clear'; a.removeAttribute('style'); a.innerHTML = '<i class="fa-solid fa-xmark"></i> Clear'; out.push(a); }
            });
            const keepListeners = form; // the page may listen to its form: the element stays, only its inside changes
            keepListeners.removeAttribute('style');
            keepListeners.className = 'tba-find pb-std-off';
            keepListeners.replaceChildren(...out);

            const box = make('div');
            place.insertBefore(box, form);
            bar.append(form);
            if (/none/.test(phoneOnly)) bar.className += ' ' + phoneOnly;
            if (heads.length) { const h = make('div', 'pb-table-card-title'); h.append(...heads); box.after(h); }
            if (inHead) box.replaceWith(bar); else {
                const sums = [...content.querySelectorAll('.tba-sum')].filter((s) => isAfter(box, s)).pop();
                if (table && table !== main && cardOf(table).contains(box) && box.closest('.card-header, .data-table-card-header, .saas-table-toolbar')) { bar.classList.add('is-inline'); box.before(bar); } else if (table && ((table === main && isWide(table)) || cardOf(table).contains(box))) { const tabs = cardOf(table).previousElementSibling; if (tabs?.matches('.is-links') && !bar.querySelector('nav')) tabs.append(form); else cardOf(table).before(bar); } else if (sums) sums.after(bar); else box.before(bar);
                clean(box);
            }
        });
    }
    function labelled(label, f) { if (!label) return f; const l = make('label', 'tba-dt'); l.append(make('span'), f); l.firstChild.textContent = label; return l; }
    function serverSearch() { const i = make('input'); i.name = 'search'; i.value = param('search') || ''; return i; }
    /** Removes a wrapper that became empty, and its empty parents. */
    function clean(el) {
        let p = el;
        while (p && p !== content && !p.matches('.page-content-area') && !text(p) && !p.querySelector('input:not([type=hidden]), select, textarea, button, a, table, img, canvas, iframe, .tba-sum, .tba-tabs')) { const up = p.parentElement; p.remove(); p = up; }
    }

    /** Rows of links that show the same page with another status: tabs. */
    function linkTabs() {
        const key = (a) => { const u = new URL(a.href, location.href); return u.pathname === location.pathname ? ['status', 'state', 'type', 'tab', 'filter'].find((k) => u.searchParams.has(k)) : null; };
        [...content.querySelectorAll('div, nav')].filter((d) => d.children.length > 2 && nextTable(d) && !d.closest(SKIP + ', .tba-tabs, .tba-pager, .tba-sum, .page-header-card') && [...d.children].every((a) => a.tagName === 'A') && [...d.children].filter(key).length >= d.children.length - 1).slice(0, 1).forEach((d) => {
            const links = [...d.children];
            const name = links.map(key).find(Boolean);
            const value = (a) => new URL(a.href, location.href).searchParams.get(name) || '';
            const odd = links.filter((a) => links.filter((b) => b.className === a.className).length === 1);
            const on = links.find((a) => param(name) !== null && value(a) === param(name)) || (odd.length === 1 ? odd[0] : null);
            const nav = make('nav');
            links.forEach((a) => { a.className = a === on ? 'on' : ''; a.removeAttribute('style'); if (a === on) a.setAttribute('aria-current', 'page'); nav.append(a); });
            const bar = make('div', 'tba-tabs is-links');
            const home = d.parentElement;
            const box = cardOf(nextTable(d));
            bar.append(nav);
            d.remove();
            clean(home);
            box.before(bar);
        });
    }

    /** The search boxes that only hid rows on screen. */
    function quickSearch() {
        content.querySelectorAll('input[onkeyup], input[oninput]').forEach((input) => {
            const m = /filterTableSearch\(\s*['"]([^'"]+)['"]/.exec((input.getAttribute('onkeyup') || '') + (input.getAttribute('oninput') || ''));
            const table = m && document.getElementById(m[1]);
            if (!table || !table.dataset.tba || input.closest(SKIP)) return;
            const wrap = input.closest('.tbl-search-wrap') || (input.parentElement.children.length <= 2 && !text(input.parentElement) ? input.parentElement : input);
            const home = wrap.parentElement;
            wrap.remove();
            clean(home);
        });
        if (!main || !isWide(main)) return;
        const box = cardOf(main);
        const bar = box.previousElementSibling?.matches('.tba-tabs') ? box.previousElementSibling : null;
        if (main.dataset.local && !bar?.querySelector('.tba-q') && +main.dataset.total > 5) {
            const form = make('form', 'tba-find pb-std-off');
            const input = make('input');
            input.dataset.tbaFind = main.id;
            form.append(searchBox(input, 'Search this list'));
            form.addEventListener('submit', (e) => e.preventDefault());
            if (bar) bar.append(form); else { const t = make('div', 'tba-tabs'); t.append(form); box.before(t); }
        } else if (main.dataset.paged && (!bar || bar.matches('.is-links') && !bar.querySelector('form')) && !content.querySelector('.tba-tabs .tba-q')) {
            const form = make('form', 'tba-find pb-std-off');
            form.method = 'get';
            new URL(location.href).searchParams.forEach((v, k) => { if (!/^(search|page|.*_page|per_page|rows)$/.test(k)) { const h = make('input'); h.type = 'hidden'; h.name = k; h.value = v; form.append(h); } });
            form.append(searchBox(serverSearch(), 'Search this list'));
            if (param('search')) { const to = new URL(location.href); to.searchParams.delete('search'); to.searchParams.delete('page'); const a = make('a', 'tba-clear', '<i class="fa-solid fa-xmark"></i> Clear'); a.href = to.href; form.append(a); }
            if (bar) bar.append(form); else { const t = make('div', 'tba-tabs'); t.append(form); box.before(t); }
        }
        // A line with nothing but the search joins the title line of the card, when that has buttons of its own.
        const only = box.previousElementSibling?.matches('.tba-tabs') ? box.previousElementSibling : null;
        const bandOf = box === main ? null : [...box.children].find((c) => !c.contains(main) && !c.matches('.tba-pager, form, .alert') && c.querySelector('h1, h2, h3, h4, h5, h6'));
        if (only && bandOf && isAfter(bandOf, main) && !only.querySelector('nav, select, .form-control:not([type=search]), .tba-tabs-t') && bandOf.querySelector('a, button, select')) {
            bandOf.classList.add('tba-band');
            bandOf.append(only.querySelector('.tba-find'));
            only.remove();
        }
        // The title of the card moves to the left of the search, when nothing else is on that line.
        const top = box.querySelector(':scope > .saas-table-toolbar, :scope > .data-table-card-header, :scope > .card-header, :scope > .pb-table-card-title, :scope > div:first-child:not(.table-responsive)');
        const line = box.previousElementSibling?.matches('.tba-tabs') ? box.previousElementSibling : null;
        if (line && top && !top.contains(main) && !top.querySelector('input, select, button, a, form') && !line.querySelector('nav')) {
            const h = top.querySelector('h1, h2, h3, h4, h5, h6') || top;
            const above = line.previousElementSibling;
            if (above?.matches('.pb-table-card-title')) { /* the form's own title is used below */ } else if (text(h) && text(h).length < 90) { const t = make('div', 'tba-tabs-t'); t.append(...h.childNodes); line.prepend(t); top.remove(); }
        }
    }

    /** The title a filter form had: to the left inside its line. */
    function formTitles() {
        content.querySelectorAll('.pb-table-card-title').forEach((h) => {
            const line = [h.nextElementSibling, h.previousElementSibling].find((e) => e?.matches('.tba-tabs'));
            if (!line || line.querySelector('nav, .tba-tabs-t') || h.querySelector('a, button, input, select')) return;
            const t = make('div', 'tba-tabs-t');
            t.append(...(h.querySelector('h1, h2, h3, h4, h5, h6') || h).childNodes);
            line.prepend(t);
            h.remove();
        });
    }

    /* Excel, PDF and Print in the page header */
    function exportsGroup() {
        const old = [...content.querySelectorAll('[onclick]')].filter((b) => EXPORT_CALL.test(b.getAttribute('onclick')) && !b.closest(SKIP));
        const target = main || (old.length ? tablesOf(document).find((t) => t.dataset.tba) : null);
        const first = old.find((b) => b.closest('.page-header-card')) || old[0];
        if (!target) return;
        const group = make('div', 'tba-xs');
        group.setAttribute('role', 'group');
        group.setAttribute('aria-label', 'Export');
        group.dataset.for = target === main ? '' : target.id;
        [['excel', 'Excel', 'fa-file-excel'], ['pdf', 'PDF', 'fa-file-pdf'], ['print', 'Print', 'fa-print']].forEach(([k, label, icon]) => {
            const b = make('button', 'tba-x is-' + k, '<i class="fa-solid ' + icon + '"></i><span>' + label + '</span>');
            b.type = 'button';
            b.dataset.tbaExport = k;
            b.title = label;
            b.setAttribute('aria-label', label);
            group.append(b);
        });
        const header = content.querySelector('.page-header-card');
        // The PDF and Excel links of the server print the same list; its CSV stays.
        if (header && target === main) header.querySelectorAll('a[href*="export"]').forEach((a) => {
            if (/csv/i.test(english(a))) { a.className = 'tba-x is-csv'; a.removeAttribute('style'); a.innerHTML = '<i class="fa-solid fa-file-csv"></i><span>CSV</span>'; a.title = 'CSV'; } else if (/pdf|excel/i.test(english(a))) a.remove();
        });
        if (first && first.closest('.page-header-card')) {
            const strip = first.parentElement;
            strip.append(group);
            old.forEach((b) => { const h = b.closest('.btn-group, .dropdown') || b.parentElement; b.remove(); if (h !== strip && h !== content) clean(h); });
            strip.classList.add('tba-acts');
            if (strip.matches('.btn-group')) { strip.classList.remove('btn-group'); }
        } else if (header) {
            old.forEach((b) => { const h = b.parentElement; b.remove(); clean(h); });
            actionsOf(header).append(group);
        } else {
            old.forEach((b) => { const h = b.parentElement; b.remove(); clean(h); });
            cardOf(target).before(Object.assign(make('div', 'tba-tabs'), {}));
            cardOf(target).previousElementSibling.append(group);
        }
        // The page's own buttons come first, the exports last.
        if (header && header.contains(group)) {
            let row = group.parentElement;
            while (row !== header && row.parentElement !== header && !row.parentElement.querySelector('.page-title')) row = row.parentElement;
            if (row !== header) { const left = group.parentElement; row.append(group); if (left !== row) clean(left); row.classList.add('tba-acts'); }
        }
        const csv = header?.querySelector('.tba-x.is-csv');
        if (csv) group.prepend(csv);
    }
    /** The right side of the title line. */
    function actionsOf(header) {
        const h = header.querySelector('.page-title, h1, h2, h3, h4');
        let row = h ? h.parentElement : null;
        while (row && row !== header && getComputedStyle(row).display !== 'flex') row = row.parentElement;
        if (!row || row === header) {
            const line = make('div', 'tba-head');
            if (h) { h.before(line); line.append(h); } else header.prepend(line);
            row = line;
        }
        const rest = [...row.children].filter((c) => c !== h && !c.contains(h));
        if (rest.length === 1 && rest[0].matches('div') && rest[0].querySelector('a, button')) { rest[0].classList.add('tba-acts'); return rest[0]; }
        const acts = make('div', 'tba-acts');
        acts.append(...rest);
        row.append(acts);
        return acts;
    }
    function total() {
        const h = content.querySelector('.page-header-card :is(.page-title, h1, h2)');
        if (!h || !main || h.querySelector('.tba-total, .badge')) return;
        h.append(' ', make('span', 'tba-total', Number(main.dataset.total).toLocaleString('en-US')));
        h.querySelector('.tba-total').title = 'Rows in this list';
    }

    /** Every page starts the same way: the title with its buttons, the path below it. */
    function headers() {
        content.querySelectorAll('.page-header-card').forEach((h) => {
            h.classList.add('tba-top');
            const title = h.querySelector('.page-title, h1, h2, h3, h4');
            if (title) title.classList.add('page-title');
            const path = h.querySelector('.page-breadcrumb, .breadcrumb')?.closest('nav, .page-breadcrumb') || null;
            if (path && title && isAfter(path, title)) h.append(path);
        });
        content.querySelectorAll('h2, h3, h4, h5, h6').forEach((h) => { if (!h.closest(SKIP) && getComputedStyle(h).textTransform === 'uppercase') h.classList.add('tba-plain'); });
        // Capitals made by a style are hard to read. Words stored in small letters get one capital.
        const loud = [...content.querySelectorAll('*')].filter((el) => [...el.childNodes].some((n) => n.nodeType === 3 && n.nodeValue.trim()) && !el.closest(SKIP + ', code, input, h2, h3, h4, h5, h6') && getComputedStyle(el).textTransform === 'uppercase');
        loud.forEach((el) => { el.style.setProperty('text-transform', 'none', 'important'); el.style.setProperty('letter-spacing', '0', 'important'); const n = [...el.childNodes].find((x) => x.nodeType === 3 && x.nodeValue.trim()); if (n && /^\s*[a-z]/.test(n.nodeValue)) n.nodeValue = n.nodeValue.replace(/[a-z]/, (c) => c.toUpperCase()); });
        // The column menus of before: every table has its own now.
        content.querySelectorAll('.btn-tbl-gear, .col-vis-dropdown').forEach((b) => { const h = b.closest('.dropdown, .btn-group') || b; const up = h.parentElement; h.remove(); if (up) clean(up); });
        content.querySelectorAll('.live-feed-badge').forEach((b) => b.remove());
    }

    /** "(12 Listed)" after a title counted the rows of one page only; the footer says the real number. */
    function pageCounts() {
        content.querySelectorAll('.tba-tabs-t, .tba-band :is(h1, h2, h3, h4, h5, h6), .tba-box :is(h2, h3, h4, h5, h6)').forEach((h) => {
            const last = [...h.childNodes].filter((n) => squash(n.textContent)).pop();
            if (!last || squash(h.textContent) === squash(last.textContent) && last.nodeType === 1) return;
            if (last.nodeType === 3) last.nodeValue = last.nodeValue.replace(/\s*\([\d০-৯][^)]*\)\s*$/, ''); else if (/^\(\s*[\d০-৯][^)]*\)$/.test(squash(last.textContent))) last.remove();
        });
    }

    safely('headers', headers);
    safely('cards', () => adaptCards(content));
    safely('tables', tables);
    safely('tabs', linkTabs);
    safely('filters', filters);
    safely('search', quickSearch);
    safely('titles', formTitles);
    safely('counts', pageCounts);
    safely('exports', exportsGroup);
    safely('total', total);
    document.body.classList.add('pb-no-export');
})();
