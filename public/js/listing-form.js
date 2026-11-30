/**
 * Prime Booking — shared behaviour of the admin and vendor listing forms
 * (hotel form and room form). Plain JS, no build step.
 *
 *  [data-chips]           multi-select option list with search and "add new"
 *  [data-photo-manager]   existing photos (sort, cover, delete) + new uploads with preview
 *  [data-repeater]        add/remove rows (nearby places, child prices)
 *  [data-show-when]       show a field only for some values of a select (e.g. a fee for "paid")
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

    /* ── Chips / Multi-select dropdown: tick options, add a new one once ──── */
    function initChips(box) {
        const list = box.querySelector('[data-chips-list]');
        const search = box.querySelector('[data-chips-search]');
        const addBtn = box.querySelector('[data-chips-add]');
        const counter = box.querySelector('[data-chips-count]');
        const empty = box.querySelector('[data-chips-empty]');
        const trigger = box.querySelector('[data-ms-trigger]');
        const triggerText = box.querySelector('[data-ms-text]');
        const menu = box.querySelector('[data-ms-menu]');
        const placeholder = box.dataset.placeholder || 'Choose…';
        const name = box.dataset.name;

        const chips = () => Array.from(list.querySelectorAll('.lf-chip'));
        const refresh = () => {
            const selected = chips().filter((c) => c.querySelector('input').checked);
            if (counter) counter.textContent = selected.length;
            chips().forEach((c) => c.classList.toggle('is-on', c.querySelector('input').checked));
            if (empty) empty.hidden = chips().length > 0;
            if (trigger && triggerText) {
                if (selected.length === 0) {
                    triggerText.textContent = placeholder;
                    trigger.classList.add('is-placeholder');
                } else {
                    const labels = selected.map((c) => c.querySelector('input').value);
                    triggerText.textContent = labels.join(', ');
                    trigger.classList.remove('is-placeholder');
                }
            }
        };

        if (trigger && menu) {
            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                const willOpen = menu.hidden;
                document.querySelectorAll('[data-ms-menu]').forEach((m) => { m.hidden = true; });
                document.querySelectorAll('[data-ms-trigger]').forEach((t) => { t.setAttribute('aria-expanded', 'false'); });
                menu.hidden = !willOpen;
                trigger.setAttribute('aria-expanded', String(willOpen));
                if (willOpen && search) setTimeout(() => search.focus(), 20);
            });
            menu.addEventListener('click', (e) => e.stopPropagation());
            document.addEventListener('click', () => {
                if (!menu.hidden) {
                    menu.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });
        }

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

        const persistChip = (label) => {
            const form = box.closest('form[data-listing-form]');
            const url = form?.dataset.catalogAddUrl;
            const group = box.dataset.group;
            const csrf = form?.querySelector('input[name="_token"]')?.value || '';
            if (!url || !group) return;
            fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ group, label }),
            }).catch(() => {});
        };

        const addLabel = (raw) => {
            const label = norm(raw);
            if (!label) return;
            const hit = chips().find((c) => key(c.querySelector('input').value) === key(label));
            if (hit) {
                hit.querySelector('input').checked = true;
                hit.scrollIntoView({ block: 'nearest' });
                hit.classList.add('lf-flash');
                setTimeout(() => hit.classList.remove('lf-flash'), 900);
            } else {
                makeChip(label);
                persistChip(label);
            }
            if (search) search.value = '';
            filter();
            refresh();
            box.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const add = () => {
            const label = norm(search?.value);
            if (label) {
                addLabel(label);
                return;
            }
            const form = box.closest('form[data-listing-form]');
            if (form?._openOptionDialog) {
                form._openOptionDialog({
                    title: addBtn?.dataset.title || 'Add option',
                    group: box.dataset.group,
                    onSave: (savedLabel) => addLabel(savedLabel),
                });
            }
        };

        const filter = () => {
            const q = key(search.value);
            chips().forEach((c) => {
                const v = key(c.querySelector('input').value);
                c.hidden = q !== '' && !v.includes(q);
            });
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

    /* ── Show a field only for some values of a select: data-show-when="#f_parking=free,paid" ── */
    function initShowWhen(box) {
        const m = /^(.+)=(.*)$/.exec(box.dataset.showWhen || '');
        const ctrl = m && document.querySelector(m[1]);
        if (!ctrl) return;
        const values = m[2].split(',').map((v) => v.trim());
        const sync = () => { box.hidden = !values.includes(ctrl.value); };
        ctrl.addEventListener('change', sync);
        sync();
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

    /* ── Dynamic option quick-add (+ button next to select/option inputs) ─ */
    function initDynamicOptions(form) {
        const url = form.dataset.catalogAddUrl;
        const csrf = form.querySelector('input[name="_token"]')?.value || '';
        const dlg = document.createElement('dialog');
        dlg.className = 'lf-opt-dialog';
        dlg.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong style="font-size:14px;color:#202124" data-opt-title>Add option</strong>
                <button type="button" class="btn-close" aria-label="Close" data-opt-cancel></button>
            </div>
            <div class="mb-2">
                <label class="form-label" style="font-size:12px;font-weight:600">Option name <span class="text-danger">*</span></label>
                <input type="text" class="form-control form-control-sm" style="border-radius:0" maxlength="120" placeholder="Enter name…" data-opt-input>
                <div class="text-danger mt-1" style="font-size:11.5px" data-opt-err hidden></div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3">
                <button type="button" class="btn btn-sm btn-light border" style="border-radius:0" data-opt-cancel>Cancel</button>
                <button type="button" class="btn btn-sm btn-primary px-3" style="border-radius:0" data-opt-save>Save &amp; select</button>
            </div>
        `;
        document.body.appendChild(dlg);

        const titleEl = dlg.querySelector('[data-opt-title]');
        const inputEl = dlg.querySelector('[data-opt-input]');
        const errEl = dlg.querySelector('[data-opt-err]');
        const saveBtn = dlg.querySelector('[data-opt-save]');
        let currentCfg = null;

        const close = () => { dlg.close(); currentCfg = null; };
        dlg.querySelectorAll('[data-opt-cancel]').forEach((b) => b.addEventListener('click', close));

        form._openOptionDialog = (cfg) => {
            currentCfg = cfg;
            titleEl.textContent = cfg.title || 'Add option';
            inputEl.value = '';
            errEl.hidden = true;
            dlg.showModal();
            inputEl.focus();
        };

        const submit = async () => {
            if (!currentCfg) return;
            const label = inputEl.value.trim();
            if (!label) {
                errEl.textContent = 'Please enter a name.';
                errEl.hidden = false;
                inputEl.focus();
                return;
            }

            if (currentCfg.onSave && (!url || !currentCfg.group)) {
                currentCfg.onSave(label);
                close();
                return;
            }

            // Vendor forms have no add endpoint: the typed value is put in the field and added to the list on save.
            if (!url && currentCfg.target) {
                const target = document.querySelector(currentCfg.target);
                if (target && target.tagName !== 'SELECT') {
                    target.value = label;
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                    target.dispatchEvent(new Event('change', { bubbles: true }));
                    close();
                    return;
                }
            }

            if (!url) {
                errEl.textContent = 'Save endpoint not available.';
                errEl.hidden = false;
                return;
            }

            errEl.hidden = true;
            saveBtn.disabled = true;
            saveBtn.textContent = 'Saving…';

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ group: currentCfg.group, label }),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.option) {
                    throw new Error(json.message || json.errors?.label?.[0] || 'Could not save option.');
                }

                if (currentCfg.onSave) {
                    currentCfg.onSave(json.option.label, json.option);
                } else if (currentCfg.target) {
                    const target = document.querySelector(currentCfg.target);
                    if (target) {
                        if (target.tagName === 'SELECT') {
                            let opt = Array.from(target.options).find((o) => o.value === json.option.slug);
                            if (!opt) {
                                opt = new Option(json.option.label, json.option.slug, true, true);
                                target.add(opt);
                            }
                            target.value = json.option.slug;
                            target.dispatchEvent(new Event('change', { bubbles: true }));
                        } else {
                            const dl = currentCfg.datalist ? document.querySelector(currentCfg.datalist) : null;
                            if (dl && !Array.from(dl.options).some((o) => o.value.toLowerCase() === json.option.label.toLowerCase())) {
                                const o = document.createElement('option');
                                o.value = json.option.label;
                                dl.appendChild(o);
                            }
                            target.value = json.option.label;
                            target.dispatchEvent(new Event('input', { bubbles: true }));
                            target.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    }
                }
                close();
            } catch (err) {
                errEl.textContent = err.message || 'Failed to add option.';
                errEl.hidden = false;
            } finally {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Save & select';
            }
        };

        saveBtn.addEventListener('click', submit);
        inputEl.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); submit(); }
        });

        form.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-add-option]');
            if (!btn) return;
            e.preventDefault();
            form._openOptionDialog({
                title: btn.dataset.title || 'Add option',
                group: btn.dataset.group,
                target: btn.dataset.target,
                datalist: btn.dataset.datalist,
            });
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const safe = (fn) => (node) => { try { fn(node); } catch (e) { console.error(e); } };
        document.querySelectorAll('form[data-listing-form]').forEach((f) => {
            safe(initDynamicOptions)(f);
            safe(initForm)(f);
        });
        document.querySelectorAll('[data-chips]').forEach(safe(initChips));
        document.querySelectorAll('[data-photo-manager]').forEach(safe(initPhotoManager));
        document.querySelectorAll('[data-repeater]').forEach(safe(initRepeater));
        document.querySelectorAll('[data-show-when]').forEach(safe(initShowWhen));
        document.querySelectorAll('[data-map-picker]').forEach(safe(initMap));
        document.querySelectorAll('[data-video-preview]').forEach(safe(initVideoPreview));
        document.querySelectorAll('[data-file-preview]').forEach(safe(initFilePreview));
        document.querySelectorAll('[data-char-count]').forEach(safe(initCounter));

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
