// Look of the pages: colour, light or dark, menu side. Kept in this browser only.
(() => {
  const read = (key) => { try { return localStorage.getItem(key); } catch { return null; } };
  const save = (key, value) => { try { value === null ? localStorage.removeItem(key) : localStorage.setItem(key, value); } catch { /* private window */ } };
  const body = document.body;
  const sidebar = document.querySelector('.sidebar');
  const topbar = document.querySelector('.topbar');
  const looks = {
    sidebar_dark: (on) => sidebar?.setAttribute('data-bs-theme', on ? 'dark' : 'none'),
    header_dark: (on) => topbar?.setAttribute('data-bs-theme', on ? 'dark' : 'none'),
    monochrome: (on) => body.classList.toggle('monochrome', on),
    radius0: (on) => body.classList.toggle('radius-0', on),
    iconcolor: (on) => document.querySelectorAll('.menu-list').forEach((m) => m.classList.toggle('icon-color', on)),
    boxshadow: (on) => document.querySelectorAll('.card').forEach((c) => c.classList.toggle('shadow-active', on)),
  };
  const changed = () => document.dispatchEvent(new CustomEvent('look-changed'));

  const setSkin = (skin) => {
    body.dataset.theme = `theme-${skin}`;
    document.querySelectorAll('[data-skin]').forEach((b) => b.classList.toggle('on', b.dataset.skin === skin));
  };
  const setMode = (mode) => {
    const dark = mode === 'dark' || (mode === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
    document.querySelector('[data-theme-icon]')?.setAttribute('href', `#icon-${mode}`);
    document.querySelectorAll('[data-mode]').forEach((b) => b.classList.toggle('active', b.dataset.mode === mode));
  };
  const setStroke = (value) => {
    body.classList.remove('svgstroke-a', 'svgstroke-b', 'svgstroke-c');
    body.classList.add(value);
    const input = document.querySelector(`[name=stroke][value="${value}"]`);
    if (input) input.checked = true;
  };
  const apply = () => {
    setSkin(read('hotelair_theme') || 'PurpleHeart');
    setMode(read('theme') || 'light');
    setStroke(read('hotelair_stroke') || 'svgstroke-a');
    for (const [key, look] of Object.entries(looks)) {
      const on = read(`hotelair_${key}`) === 'true';
      look(on);
      const input = document.querySelector(`[data-look=${key}]`);
      if (input) input.checked = on;
    }
    body.classList.toggle('sidebar-hide', read('hotelair_menu') === 'hidden');
  };
  apply();

  document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-skin],[data-mode],[data-look-reset],.sidebar-toggle-btn');
    if (!el) return;
    if (el.dataset.skin) { save('hotelair_theme', el.dataset.skin); setSkin(el.dataset.skin); }
    if (el.dataset.mode) { save('theme', el.dataset.mode); setMode(el.dataset.mode); }
    if (el.classList.contains('sidebar-toggle-btn')) save('hotelair_menu', body.classList.toggle('sidebar-hide') ? 'hidden' : null);
    if ('lookReset' in el.dataset) {
      ['theme', 'hotelair_theme', 'hotelair_stroke', 'hotelair_menu', ...Object.keys(looks).map((k) => `hotelair_${k}`)].forEach((k) => save(k, null));
      apply();
    }
    changed();
  });
  document.addEventListener('change', (e) => {
    if (e.target.name === 'stroke') { save('hotelair_stroke', e.target.value); setStroke(e.target.value); }
    const key = e.target.dataset.look;
    if (key) { save(`hotelair_${key}`, String(e.target.checked)); looks[key](e.target.checked); }
  });
  // The page you are on is shown without scrolling the menu by hand.
  const active = document.querySelector('.tab-pane.active .active');
  if (active && sidebar && active.offsetTop > sidebar.clientHeight - 120) sidebar.scrollTop = active.offsetTop - sidebar.clientHeight / 2;
})();
