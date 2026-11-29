/**
 * Prime Booking — shared behaviour of the admin and vendor listing forms
 * (hotel form and room form). Plain JS, no build step.
 *
 *  [data-chips]           multi-select option list with search and "add new"
 *  [data-photo-manager]   existing photos (sort, cover, delete) + new uploads with preview
 *  [data-repeater]        add/remove rows (nearby places)
 *  [data-map-picker]      Leaflet pin picker bound to latitude/longitude inputs
 *  [data-video-preview]   live preview of a pasted YouTube / MP4 link
 *  [data-file-preview]    thumbnail of a chosen cover photo
 *  [data-char-count]      character counter for a textarea
 *  form[data-listing-form] one submit only, warn before leaving with unsaved changes
 */
(function () {
    'use strict';

    const norm = (s) => String(s || '').replace(/\s+/g, ' ').trim();
    const key = (s) => norm(s).toLowerCase();
    const el = (tag, cls, text) => {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
    };

    /* ── Chips: tick existing options, add a new one once ─────────────────── */
    function initChips(box) {
        const list = box.querySelector('[data-chips-list]');
        const search = box.querySelector('[data-chips-search]');
        const addBtn = box.querySelector('[data-chips-add]');
        const counter = box.querySelector('[data-chips-count]');
        const empty = box.querySelector('[data-chips-empty]');
        const name = box.dataset.name;

        const chips = () => Array.from(list.querySelectorAll('.lf-chip'));
        const refresh = () => {
            const n = chips().filter((c) => c.querySelector('input').checked).length;
            if (counter) counter.textContent = n;
            chips().forEach((c) => c.classList.toggle('is-on', c.querySelector('input').checked));
            if (empty) empty.hidden = chips().length > 0;
        };

        const makeChip = (label) => {
            const wrap = el('label', 'lf-chip is-on is-new');
            const cb = el('input');
            cb.type = 'checkbox';
            cb.name = name;
            cb.value = label;
            cb.checked = true;
            wrap.append(cb, el('span', null, label), el('small', 'lf-chip-new', 'new'));
            list.append(wrap);
            return wrap;
        };

        const add = () => {
            const label = norm(search.value);
            if (!label) return;
            const hit = chips().find((c) => key(c.querySelector('input').value) === key(label));
            if (hit) {
                hit.querySelector('input').checked = true;
                hit.scrollIntoView({ block: 'nearest' });
                hit.classList.add('lf-flash');
                setTimeout(() => hit.classList.remove('lf-flash'), 900);
            } else {
                makeChip(label);
            }
            search.value = '';
            filter();
            refresh();
            box.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const filter = () => {
            const q = key(search.value);
            let exact = false;
            chips().forEach((c) => {
                const v = key(c.querySelector('input').value);
                c.hidden = q !== '' && !v.includes(q);
                if (v === q) exact = true;
            });
            if (addBtn) {
                addBtn.disabled = q === '' || exact;
                addBtn.textContent = q && !exact ? '+ Add "' + norm(search.value) + '"' : '+ Add';
            }
        };

        list.addEventListener('change', refresh);
        if (search) {
            search.addEventListener('input', filter);
            search.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    add();
                }
            });
        }
        if (addBtn) addBtn.addEventListener('click', add);
        box.querySelectorAll('[data-chips-all]').forEach((b) => b.addEventListener('click', () => {
            const on = b.dataset.chipsAll === '1';
            chips().filter((c) => !c.hidden).forEach((c) => { c.querySelector('input').checked = on; });
            refresh();
        }));
        filter();
        refresh();
    }

    /* ── Photos ───────────────────────────────────────────────────────────── */
    function initPhotoManager(root) {
        const grid = root.querySelector('[data-photo-grid]');
        const input = root.querySelector('[data-photo-input]');
        const drop = root.querySelector('[data-photo-drop]');
        const tpl = root.querySelector('template[data-new-photo]');
        const counter = root.querySelector('[data-photo-count]');
        const maxFiles = parseInt(root.dataset.max || '40', 10);
        const indexed = root.dataset.indexed;     // "existing_gallery" for the hotel gallery
        let bucket = new DataTransfer();

        const cards = () => Array.from(grid.querySelectorAll('[data-photo]'));

        const renumber = () => {
            const existing = cards().filter((c) => !c.hasAttribute('data-new'));
            existing.forEach((card, i) => {
                const badge = card.querySelector('[data-photo-no]');
                if (badge) badge.textContent = '#' + (i + 1);
                if (indexed) {
                    card.querySelectorAll('[name^="' + indexed + '"]').forEach((f) => {
                        f.name = f.name.replace(/^(\w+)\[\d+\]/, '$1[' + i + ']');
                    });
                }
            });
            if (counter) counter.textContent = cards().filter((c) => !c.classList.contains('is-deleted')).length;
            root.querySelectorAll('[data-photo-filter]').forEach((b) => {
                const cat = b.dataset.photoFilter;
                const n = cat === 'all' ? cards().length : cards().filter((c) => c.dataset.cat === cat).length;
                const span = b.querySelector('span');
                if (span) span.textContent = n;
                b.hidden = cat !== 'all' && n === 0;
            });
        };

        // Delete toggle
        grid.addEventListener('change', (e) => {
            const t = e.target;
            if (t.matches('[data-photo-delete]')) {
                const card = t.closest('[data-photo]');
                card.classList.toggle('is-deleted', t.checked);
                const cover = card.querySelector('[data-photo-cover]');
                if (cover && t.checked && cover.checked) cover.checked = false;
                renumber();
            }
            if (t.matches('[data-photo-cover]')) {
                cards().forEach((c) => c.classList.toggle('is-cover', c.querySelector('[data-photo-cover]')?.checked));
            }
            if (t.matches('[data-photo-category]')) {
                const card = t.closest('[data-photo]');
                const opt = root.querySelector('datalist option[value="' + CSS.escape(t.value) + '"]');
                card.dataset.cat = opt?.dataset.key || key(t.value).replace(/[^a-z0-9]+/g, '_');
                renumber();
            }
        });

        // Remove a pending upload
        grid.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-photo-cancel]');
            if (!btn) return;
            const card = btn.closest('[data-photo]');
            const idx = cards().filter((c) => c.hasAttribute('data-new')).indexOf(card);
            const next = new DataTransfer();
            Array.from(bucket.files).forEach((f, i) => { if (i !== idx) next.items.add(f); });
            bucket = next;
            input.files = bucket.files;
            card.remove();
            renumber();
        });

        const addFiles = (files) => {
            const tooMany = [];
            Array.from(files).forEach((file) => {
                if (!file.type.startsWith('image/')) return;
                if (bucket.files.length >= maxFiles) { tooMany.push(file.name); return; }
                const dup = Array.from(bucket.files).some((f) => f.name === file.name && f.size === file.size);
                if (dup) return;      // the same file chosen twice is uploaded once
                bucket.items.add(file);

                const card = tpl.content.firstElementChild.cloneNode(true);
                card.setAttribute('data-new', '');
                const img = card.querySelector('img');
                const url = URL.createObjectURL(file);
                img.src = url;
                img.onload = () => URL.revokeObjectURL(url);
                const caption = card.querySelector('[data-photo-caption]');
                if (caption) caption.value = file.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ');
                const size = card.querySelector('[data-photo-size]');
                if (size) size.textContent = Math.round(file.size / 1024) + ' KB';
                grid.append(card);
            });
            input.files = bucket.files;
            if (tooMany.length) alert('Up to ' + maxFiles + ' new photos per save. Not added: ' + tooMany.join(', '));
            renumber();
        };

        input.addEventListener('change', () => {
            const chosen = Array.from(input.files);
            input.files = bucket.files;           // keep earlier picks
            addFiles(chosen);
        });
        if (drop) {
            drop.addEventListener('click', () => input.click());
            drop.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
            ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
            ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove('is-over'); }));
            drop.addEventListener('drop', (e) => addFiles(e.dataTransfer.files));
        }

        root.querySelectorAll('[data-photo-filter]').forEach((b) => b.addEventListener('click', () => {
            root.querySelectorAll('[data-photo-filter]').forEach((x) => x.classList.toggle('active', x === b));
            const cat = b.dataset.photoFilter;
            cards().forEach((c) => { c.hidden = cat !== 'all' && c.dataset.cat !== cat; });
        }));

        if (window.Sortable) {
            new window.Sortable(grid, {
                draggable: '[data-photo]:not([data-new])',
                handle: '.lf-photo-thumb',
                animation: 180,
                ghostClass: 'is-ghost',
                onEnd: renumber,
            });
        }
        renumber();
    }

    /* ── Repeater rows ────────────────────────────────────────────────────── */
    function initRepeater(root) {
        const body = root.querySelector('[data-repeater-body]');
        const tpl = root.querySelector('template[data-repeater-row]');
        const max = parseInt(root.dataset.max || '30', 10);
        const name = root.dataset.repeater;

        const renumber = () => {
            Array.from(body.children).forEach((row, i) => {
                row.querySelectorAll('[data-field]').forEach((f) => { f.name = name + '[' + i + '][' + f.dataset.field + ']'; });
            });
            const addBtn = root.querySelector('[data-repeater-add]');
            if (addBtn) addBtn.disabled = body.children.length >= max;
            const empty = root.querySelector('[data-repeater-empty]');
            if (empty) empty.hidden = body.children.length > 0;
        };

        root.querySelector('[data-repeater-add]')?.addEventListener('click', () => {
            body.append(tpl.content.firstElementChild.cloneNode(true));
            renumber();
            body.lastElementChild.querySelector('input')?.focus();
        });
        body.addEventListener('click', (e) => {
            if (e.target.closest('[data-repeater-remove]')) {
                e.target.closest('[data-repeater-item]').remove();
                renumber();
            }
        });
        renumber();
    }

    /* ── Map pin picker ───────────────────────────────────────────────────── */
    function initMap(box) {
        if (!window.L) return;
        const lat = document.querySelector(box.dataset.lat);
        const lng = document.querySelector(box.dataset.lng);
        const hasPin = lat && lng && lat.value !== '' && lng.value !== '';
        const start = hasPin ? [parseFloat(lat.value), parseFloat(lng.value)] : [23.685, 90.3563];   // Bangladesh
        const map = window.L.map(box).setView(start, hasPin ? 15 : 7);
        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(map);
        let marker = hasPin ? window.L.marker(start, { draggable: true }).addTo(map) : null;

        const set = (ll) => {
            lat.value = ll.lat.toFixed(6);
            lng.value = ll.lng.toFixed(6);
            lat.dispatchEvent(new Event('change', { bubbles: true }));
        };
        const place = (ll) => {
            if (!marker) {
                marker = window.L.marker(ll, { draggable: true }).addTo(map);
                marker.on('dragend', () => set(marker.getLatLng()));
            } else {
                marker.setLatLng(ll);
            }
        };
        if (marker) marker.on('dragend', () => set(marker.getLatLng()));
        map.on('click', (e) => { place(e.latlng); set(e.latlng); });
        [lat, lng].forEach((f) => f.addEventListener('input', () => {
            const a = parseFloat(lat.value), b = parseFloat(lng.value);
            if (!isNaN(a) && !isNaN(b)) { place([a, b]); map.panTo([a, b]); }
        }));
        // Choosing a city only moves the map there; it never fills in coordinates.
        const city = document.querySelector(box.dataset.city || '');
        city?.addEventListener('change', () => {
            const o = city.list
                ? Array.from(city.list.options).find((x) => x.value === city.value)
                : city.selectedOptions?.[0];
            if (o?.dataset.lat && o?.dataset.lng) map.setView([parseFloat(o.dataset.lat), parseFloat(o.dataset.lng)], 13);
        });
        box.closest('form')?.querySelector('[data-clear-pin]')?.addEventListener('click', () => {
            lat.value = ''; lng.value = '';
            if (marker) { map.removeLayer(marker); marker = null; }
        });
        setTimeout(() => map.invalidateSize(), 250);
    }

    /* ── Video link preview ───────────────────────────────────────────────── */
    function initVideoPreview(input) {
        const out = document.querySelector(input.dataset.videoPreview);
        const show = () => {
            const v = input.value.trim();
            out.replaceChildren();
            out.hidden = true;
            const yt = v.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/i);
            if (yt) {
                const f = el('iframe');
                f.src = 'https://www.youtube.com/embed/' + yt[1];
                f.allowFullscreen = true;
                f.title = 'Video preview';
                const r = el('div', 'ratio ratio-16x9');
                r.append(f);
                out.append(r);
                out.hidden = false;
            } else if (/^https?:\/\/.+\.(mp4|webm|mov)(\?|$)/i.test(v)) {
                const vid = el('video');
                vid.src = v;
                vid.controls = true;
                vid.className = 'w-100';
                out.append(vid);
                out.hidden = false;
            } else if (/drive\.google\.com|dropbox\.com\/s\/|facebook\.com/i.test(v)) {
                out.append(el('div', 'lf-warn', 'This is a share page, not a video file. It cannot play on the hotel page — upload the file or use a YouTube link.'));
                out.hidden = false;
            }
        };
        input.addEventListener('input', show);
        show();
    }

    function initFilePreview(input) {
        const img = document.querySelector(input.dataset.filePreview);
        input.addEventListener('change', () => {
            const f = input.files?.[0];
            if (!f || !img) return;
            img.src = URL.createObjectURL(f);
            img.closest('[hidden]')?.removeAttribute('hidden');
        });
    }

    function initCounter(field) {
        const out = document.querySelector(field.dataset.charCount);
        const max = field.getAttribute('maxlength');
        const upd = () => { out.textContent = field.value.length + (max ? ' / ' + max : '') + ' characters'; };
        field.addEventListener('input', upd);
        upd();
    }

    /* ── Form: submit once, warn on unsaved changes ───────────────────────── */
    function initForm(form) {
        let dirty = false;
        let sending = false;
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('change', () => { dirty = true; });
        form.addEventListener('submit', (e) => {
            if (sending) { e.preventDefault(); return; }
            sending = true;
            dirty = false;
            const btn = e.submitter || form.querySelector('[type="submit"]');
            form.querySelectorAll('[type="submit"]').forEach((b) => {
                b.disabled = true;
                if (b.name && b === btn) {
                    // keep the clicked button's value (e.g. "Save as draft")
                    const h = el('input');
                    h.type = 'hidden'; h.name = b.name; h.value = b.value;
                    form.append(h);
                }
            });
            if (btn) btn.dataset.label = btn.innerHTML, btn.textContent = 'Saving…';
        });
        window.addEventListener('beforeunload', (e) => {
            if (dirty && !sending) { e.preventDefault(); e.returnValue = ''; }
        });
        // Jump to the first invalid field's section.
        form.addEventListener('invalid', (e) => {
            const sec = e.target.closest('details');
            if (sec) sec.open = true;
        }, true);
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-chips]').forEach(initChips);
        document.querySelectorAll('[data-photo-manager]').forEach(initPhotoManager);
        document.querySelectorAll('[data-repeater]').forEach(initRepeater);
        document.querySelectorAll('[data-map-picker]').forEach(initMap);
        document.querySelectorAll('[data-video-preview]').forEach(initVideoPreview);
        document.querySelectorAll('[data-file-preview]').forEach(initFilePreview);
        document.querySelectorAll('[data-char-count]').forEach(initCounter);
        document.querySelectorAll('form[data-listing-form]').forEach(initForm);

        // Section nav: highlight the section in view.
        const nav = document.querySelector('[data-section-nav]');
        if (nav && 'IntersectionObserver' in window) {
            const links = Array.from(nav.querySelectorAll('a[href^="#"]'));
            const io = new IntersectionObserver((entries) => {
                entries.forEach((en) => {
                    if (en.isIntersecting) links.forEach((a) => a.classList.toggle('active', a.getAttribute('href') === '#' + en.target.id));
                });
            }, { rootMargin: '-30% 0px -60% 0px' });
            links.forEach((a) => { const s = document.querySelector(a.getAttribute('href')); if (s) io.observe(s); });
        }
    });
})();
