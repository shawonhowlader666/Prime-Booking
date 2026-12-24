/* Place suggestions while typing: district, upazila, union, village, ghat, island, haor.
   Any <input data-places="/api/geo/places"> gets it; with data-popular="to" or "from" an empty box offers popular places. Same look and keys as the Nexus Tutor location box. */
(function () {
    const icons = {ghat: 'fa-anchor', island: 'fa-umbrella-beach', haor: 'fa-water', spot: 'fa-star', bazar: 'fa-store', trip: 'fa-ship'};
    const cache = new Map();
    let count = 0;

    function attach(input) {
        const id = 'places' + (++count), box = document.createElement('div'), list = document.createElement('ul');
        let timer = null, asking = null, items = [], at = -1;
        box.className = 'pl-wrap';
        input.parentNode.insertBefore(box, input);
        box.append(input, list);
        list.className = 'pl-list'; list.id = id; list.hidden = true;
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-label', input.labels && input.labels[0] ? input.labels[0].textContent : '');
        const set = {role: 'combobox', 'aria-autocomplete': 'list', 'aria-controls': id, 'aria-expanded': 'false', autocomplete: 'off'};
        for (const key in set) input.setAttribute(key, set[key]);

        const close = () => { clearTimeout(timer); if (asking) asking.abort(); list.hidden = true; at = -1; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); };
        const pick = (i) => { input.value = items[i].value; close(); input.dispatchEvent(new Event('change', {bubbles: true})); };
        const mark = (i) => {
            at = i;
            [...list.children].forEach((li, k) => li.setAttribute('aria-selected', k === i ? 'true' : 'false'));
            if (i < 0) { input.removeAttribute('aria-activedescendant'); return; }
            input.setAttribute('aria-activedescendant', list.children[i].id);
            list.children[i].scrollIntoView({block: 'nearest'});
        };
        const part = (cls, text) => { const el = document.createElement('span'); el.className = cls; el.textContent = text; return el; };

        function draw(found, typed) {
            items = found; at = -1;
            list.textContent = '';
            found.forEach((p, i) => {
                const li = document.createElement('li'), pin = document.createElement('i'), text = part('pl-text', ''), name = part('pl-name', '');
                li.id = id + '-' + i; li.setAttribute('role', 'option'); li.setAttribute('aria-selected', 'false');
                pin.className = 'pl-pin fa-solid ' + (icons[p.kind] || 'fa-location-dot'); pin.setAttribute('aria-hidden', 'true');
                const from = typed ? p.name.toLowerCase().indexOf(typed.toLowerCase()) : -1;
                if (from < 0) name.textContent = p.name;
                else name.append(p.name.slice(0, from), part('pl-hit', p.name.slice(from, from + typed.length)), p.name.slice(from + typed.length));
                if (p.bn_name) name.append(part('pl-bn', p.bn_name));
                const where = [p.union, p.upazila, p.district].filter((w, k, all) => w && w !== p.name && all.indexOf(w) === k);
                text.append(name, part('pl-where', where.concat(p.division || []).join(' · ')));
                li.append(pin, text, part('pl-kind', p.label));
                li.addEventListener('mousedown', (e) => e.preventDefault()); // keep the focus in the box
                li.addEventListener('click', () => pick(i));
                list.append(li);
            });
            list.hidden = !found.length;
            list.classList.remove('right');
            if (list.getBoundingClientRect().right > document.documentElement.clientWidth - 8) list.classList.add('right');
            input.setAttribute('aria-expanded', found.length ? 'true' : 'false');
        }

        // Nothing typed yet, or one letter: the popular places, or those of them that begin with it.
        async function popular(typed, key) {
            const side = input.dataset.popular;
            if (!side) { close(); return; }
            try {
                if (!cache.has('popular ' + side)) {
                    cache.set('popular ' + side, fetch(input.dataset.places + '?popular=' + side, {headers: {Accept: 'application/json'}}).then((r) => r.json()).then((d) => d.data));
                }
                const places = await cache.get('popular ' + side);
                if (document.activeElement !== input || input.value.trim() !== typed) return;
                draw(places.filter((p) => !key || p.name.toLowerCase().startsWith(key) || (p.bn_name || '').startsWith(key)), typed);
            } catch (e) { cache.delete('popular ' + side); /* offline: typing still works */ }
        }

        async function ask() {
            const typed = input.value.trim(), key = typed.toLowerCase();
            if (asking) asking.abort();
            if (typed.length < 2) { popular(typed, key); return; }
            if (cache.has(key)) { draw(cache.get(key), typed); return; }
            asking = new AbortController();
            try {
                const res = await fetch(input.dataset.places + '?q=' + encodeURIComponent(typed), {signal: asking.signal, headers: {Accept: 'application/json'}});
                if (!res.ok) return;
                const found = (await res.json()).data;
                cache.set(key, found);
                if (document.activeElement === input && input.value.trim() === typed) draw(found, typed);
            } catch (e) { /* offline or overtaken by the next letter: typing still works without suggestions */ }
        }

        input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(ask, 160); });
        // Focus covers the keyboard; a click opens the list again after it was closed.
        ['focus', 'click'].forEach((name) => input.addEventListener(name, () => { if (list.hidden && !input.value.trim()) ask(); }));
        input.addEventListener('blur', close);
        input.addEventListener('keydown', (e) => {
            if (list.hidden) { if (e.key === 'ArrowDown') ask(); return; }
            if (e.key === 'ArrowDown') { e.preventDefault(); mark((at + 1) % items.length); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); mark((at - 1 + items.length) % items.length); }
            else if (e.key === 'Enter' && at >= 0) { e.preventDefault(); pick(at); }
            else if (e.key === 'Escape') { e.preventDefault(); close(); }
        });
    }

    const start = () => document.querySelectorAll('input[data-places]').forEach(attach);
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
})();
