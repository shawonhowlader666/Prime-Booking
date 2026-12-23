{{-- Hides buttons, links and forms this staff account may not use. Convenience only: the server refuses them anyway. --}}
@php $pbRefused = \App\Services\Auth\AdminAccess::refusedActions(auth()->user()); @endphp
@if($pbRefused !== [])
<script>
(function () {
    const refused = @json($pbRefused).map(function (r) { return [r[0], new RegExp(r[1])]; });
    const isRefused = function (method, url) {
        let path;
        try { const u = new URL(url, location.href); if (u.origin !== location.origin) return false; path = u.pathname; } catch (e) { return false; }
        return refused.some(function (r) { return r[0] === method && r[1].test(path); });
    };
    const main = document.querySelector('#stockiflyContent main');
    if (!main) return;
    main.querySelectorAll('a[href]').forEach(function (a) {
        if (a.getAttribute('href').charAt(0) !== '#' && isRefused('GET', a.href)) a.style.setProperty('display', 'none', 'important');
    });
    main.querySelectorAll('form').forEach(function (form) {
        const spoof = form.querySelector('input[name="_method"]');
        const method = (spoof ? spoof.value : form.getAttribute('method') || 'GET').toUpperCase();
        const action = form.getAttribute('action');
        if (!action || !isRefused(method, action)) return;
        const modal = form.closest('.modal');
        if (modal && modal.id) {
            main.querySelectorAll('[data-bs-target="#' + modal.id + '"]').forEach(function (b) { b.style.setProperty('display', 'none', 'important'); });
        } else if (form.querySelectorAll('input:not([type=hidden]), select, textarea').length) {
            // A form that also shows information stays readable, without its save button.
            form.querySelectorAll('[type=submit], button:not([type])').forEach(function (b) { b.style.setProperty('display', 'none', 'important'); });
        } else {
            form.style.setProperty('display', 'none', 'important');
        }
    });
})();
</script>
@endif
