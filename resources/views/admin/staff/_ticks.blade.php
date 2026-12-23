{{-- Tick boxes of every menu and submenu. $groups, $held (list), $grantable (list), $disabled (bool) --}}
@php $stHeld = array_flip($held); $stMay = array_flip($grantable); @endphp
<div id="stTicks">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <input type="search" class="form-control" id="stFilter" placeholder="Find a menu..." aria-label="Find a menu" style="max-width:240px;">
        @unless($disabled)
        <button type="button" class="btn-tbl-copy" data-all="1">Tick all</button>
        <button type="button" class="btn-tbl-copy" data-view="1">View only</button>
        <button type="button" class="btn-tbl-copy" data-all="0">Clear all</button>
        @endunless
        <span class="st-muted ms-auto"><strong id="stCount">0</strong> of {{ collect($groups)->flatMap(fn ($g) => $g['items'])->sum(fn ($i) => count($i['abilities'])) }} ticked</span>
    </div>
    @foreach($groups as $gKey => $group)
    <section class="st-card" data-group>
        <h2 class="d-flex align-items-center gap-2" style="background:#f8fafc;">
            <input type="checkbox" class="form-check-input m-0" id="stg-{{ $gKey }}" data-group-tick {{ $disabled ? 'disabled' : '' }}>
            <label for="stg-{{ $gKey }}" class="m-0" style="cursor:pointer;"><i class="fa-solid {{ $group['icon'] }} me-1" style="width:18px;text-align:center;color:#64748b;"></i> {{ $group['label'] }}</label>
        </h2>
        @foreach($group['items'] as $key => $item)
        <div class="d-flex flex-wrap align-items-center" data-item style="padding:9px 16px; border-bottom:1px solid #f5f5f5; gap:6px 20px;">
            <div style="flex:1 1 210px; font-size:13px; font-weight:600; color:#0f172a;">{{ $item['label'] }}</div>
            <div class="d-flex flex-wrap" style="flex:3 1 360px; gap:6px 18px;">
                @foreach($item['abilities'] as $ability => $label)
                @php $p = "{$key}.{$ability}"; $id = 'st-' . $key . '-' . $ability; $off = $disabled || (! isset($stMay[$p]) && ! isset($stHeld[$p])); @endphp
                <label for="{{ $id }}" class="d-inline-flex align-items-center gap-1" style="font-size:12.5px; cursor:{{ $off ? 'not-allowed' : 'pointer' }}; {{ $off && ! isset($stHeld[$p]) ? 'opacity:.5;' : '' }}" @if($off && ! $disabled) title="Your own account does not have this" @endif>
                    <input type="checkbox" class="form-check-input m-0" id="{{ $id }}" name="permissions[]" value="{{ $p }}" data-ability="{{ $ability }}" {{ isset($stHeld[$p]) ? 'checked' : '' }} {{ $off ? 'disabled' : '' }}>
                    <span>{{ $label }}</span>
                </label>
                @endforeach
            </div>
        </div>
        @endforeach
    </section>
    @endforeach
</div>
<script>
(function () {
    const root = document.getElementById('stTicks');
    const boxes = () => Array.from(root.querySelectorAll('input[name="permissions[]"]'));
    const refresh = function () {
        document.getElementById('stCount').textContent = boxes().filter(b => b.checked).length;
        root.querySelectorAll('[data-group]').forEach(function (g) {
            const own = Array.from(g.querySelectorAll('input[name="permissions[]"]')), on = own.filter(b => b.checked).length;
            const tick = g.querySelector('[data-group-tick]');
            tick.checked = on === own.length; tick.indeterminate = on > 0 && on < own.length;
        });
        root.dispatchEvent(new CustomEvent('ticks-changed'));
    };
    const set = (list, fn) => { list.forEach(b => { if (!b.disabled) b.checked = fn(b); }); refresh(); };
    root.addEventListener('change', function (e) {
        const t = e.target;
        if (t.matches('[data-group-tick]')) return set(Array.from(t.closest('[data-group]').querySelectorAll('input[name="permissions[]"]')), () => t.checked);
        if (!t.matches('input[name="permissions[]"]')) return;
        const row = t.closest('[data-item]'), view = row.querySelector('[data-ability="view"]');
        // Doing something needs seeing it; not seeing it means doing nothing there.
        if (t !== view && t.checked && view && !view.disabled) view.checked = true;
        if (t === view && !t.checked) row.querySelectorAll('input[name="permissions[]"]').forEach(b => { if (!b.disabled) b.checked = false; });
        refresh();
    });
    root.querySelectorAll('[data-all]').forEach(b => b.addEventListener('click', () => set(boxes(), () => b.dataset.all === '1')));
    root.querySelectorAll('[data-view]').forEach(b => b.addEventListener('click', () => set(boxes(), x => x.dataset.ability === 'view')));
    document.getElementById('stFilter').addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        root.querySelectorAll('[data-group]').forEach(function (g) {
            const whole = g.querySelector('h2').textContent.toLowerCase().includes(q);
            let any = false;
            g.querySelectorAll('[data-item]').forEach(function (row) {
                const show = whole || row.textContent.toLowerCase().includes(q);
                row.classList.toggle('d-flex', show); row.style.display = show ? '' : 'none'; any = any || show;
            });
            g.style.display = any ? '' : 'none';
        });
    });
    window.stSetTicks = list => { const want = new Set(list); set(boxes(), b => want.has(b.value)); };
    window.stGetTicks = () => boxes().filter(b => b.checked).map(b => b.value);
    refresh();
})();
</script>
