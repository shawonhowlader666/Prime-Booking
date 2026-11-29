// usage: node matrix.js <path> <widths> <sel1|||sel2...>   (each selector's first match; use "sel@n" for nth)
const { chromium } = require('playwright');
const [,, path, widthsArg, selsArg] = process.argv;
const widths = widthsArg.split(',').map(Number);
const sels = selsArg.split('|||');
(async () => {
  const browser = await chromium.launch({ channel: 'chrome' });
  const rows = [];
  for (const w of widths) {
    const res = {};
    for (const [name, port] of [['b', 8124], ['c', 8123]]) {
      const ctx = await browser.newContext({ viewport: { width: w, height: 900 }, reducedMotion: 'reduce' });
      const page = await ctx.newPage();
      await page.goto(`http://127.0.0.1:${port}${path}`, { waitUntil: 'networkidle', timeout: 90000 }).catch(() => {});
      await page.waitForTimeout(500);
      res[name] = await page.evaluate((sels) => {
        const o = { H: document.documentElement.scrollHeight };
        for (const s of sels) {
          const [css, n] = s.split('@'); const el = document.querySelectorAll(css)[+(n || 0)];
          const r = el && el.getBoundingClientRect();
          o[s] = r ? +r.height.toFixed(3) + (r.width ? '/' + +r.width.toFixed(2) : '') : 'none';
        }
        return o;
      }, sels);
      await ctx.close();
    }
    const diffs = Object.keys(res.b).filter(k => res.b[k] !== res.c[k]).map(k => `${k}: ${res.b[k]} -> ${res.c[k]}`);
    console.log(`@${w}  ${diffs.length ? '\n   ' + diffs.join('\n   ') : 'IDENTICAL'}`);
  }
  await browser.close();
})();
