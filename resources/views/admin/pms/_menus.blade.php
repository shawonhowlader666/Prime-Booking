{{-- $modules: modules that are on; $off: single menus that are off --}}
@php
    $sent = old('menus_sent');
    $on   = $sent ? (array) old('modules', []) : (array) $modules;
    $isOn = fn (string $menu) => $sent ? in_array($menu, (array) old('menus', []), true) : ! in_array($menu, (array) $off, true);
@endphp
<input type="hidden" name="menus_sent" value="1">
<div class="row g-3" id="menuTree">
    @foreach(config('pms.modules') as $key => $label)
        <div class="col-md-6 col-xl-4" role="group" aria-label="{{ $label }}" data-module="{{ $key }}">
            <div style="border:1px solid #e2e8f0; border-radius:4px; padding:12px 14px; height:100%;">
                <label class="d-flex align-items-center gap-2 fw-bold mb-2" style="font-size:13px; color:#0f172a;">
                    @if($key === 'core')<input type="hidden" name="modules[]" value="core"><input type="checkbox" checked disabled>
                    @else<input type="checkbox" name="modules[]" value="{{ $key }}" data-main @checked(in_array($key, $on, true))>@endif
                    {{ $label }}
                </label>
                @if($key === 'core')<p style="font-size:11.5px; color:#64748b; margin-bottom:6px;">Dashboard, bookings, bills, rooms, room types, hotel details and My plan are always on.</p>@endif
                <div style="columns:2; column-gap:12px;">
                    @foreach(config("pms.menus.$key") as $menu => $text)
                        <label class="d-flex align-items-center gap-2" style="font-size:12.5px; color:#334155; min-height:26px; break-inside:avoid;"><input type="checkbox" name="menus[]" value="{{ $menu }}" @checked($isOn($menu))> {{ $text }}</label>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>
<script>
    (() => {
        const tree = document.getElementById('menuTree');
        const show = () => tree.querySelectorAll('[data-module]').forEach((f) => {
            const main = f.querySelector('[data-main]');
            if (main) f.querySelectorAll('[name="menus[]"]').forEach((b) => { b.disabled = !main.checked; });
        });
        tree.addEventListener('change', show);
        window.pmsSetMenus = (modules, off) => {
            tree.querySelectorAll('[data-main]').forEach((b) => { b.checked = modules.includes(b.value); });
            tree.querySelectorAll('[name="menus[]"]').forEach((b) => { b.checked = !off.includes(b.value); });
            show();
        };
        show();
    })();
</script>
