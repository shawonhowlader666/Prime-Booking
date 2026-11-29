// usage: node leaf.js <path> <width> <containerSelector> [nth=0]
const { chromium } = require('playwright');
const [,, path, width, sel, nthArg] = process.argv;
const nth = +(nthArg || 0);
async function grab(browser, port) {
  const ctx = await browser.newContext({ viewport: { width: +width, height: 900 }, reducedMotion: 'reduce' });
  const page = await ctx.newPage();
  await page.goto(`http://127.0.0.1:${port}${path}`, { waitUntil: 'networkidle', timeout: 90000 }).catch(() => {});
  await page.waitForTimeout(600);
  const r = await page.evaluate(([sel, nth]) => {
    const root = document.querySelectorAll(sel)[nth]; if (!root) return null;
    const R = root.getBoundingClientRect();
    const out = [];
    const walk = (el, d) => {
      for (const c of el.children) {
        const b = c.getBoundingClientRect();
        const own = [...c.childNodes].filter(n => n.nodeType === 3).map(n => n.textContent.trim()).join(' ').slice(0, 50);
        out.push(`${'  '.repeat(d)}${c.tagName.toLowerCase()}${c.className && typeof c.className === 'string' ? '.' + c.className.trim().split(/\s+/).slice(0, 3).join('.') : ''} y=${(b.top - R.top).toFixed(1)} h=${b.height.toFixed(1)} w=${b.width.toFixed(1)} ${getComputedStyle(c).display === 'none' ? '[none]' : ''} "${own}"`);
        if (d < 9) walk(c, d + 1);
      }
    };
    walk(root, 0);
    return { h: R.height, out };
  }, [sel, nth]);
  await ctx.close(); return r;
}
(async () => {
  const browser = await chromium.launch({ channel: 'chrome' });
  const b = await grab(browser, 8124), c = await grab(browser, 8123);
  await browser.close();
  console.log(`BASE h=${b && b.h}`); console.log(b ? b.out.join('\n') : 'none');
  console.log(`\n\nCUR h=${c && c.h}`); console.log(c ? c.out.join('\n') : 'none');
})();
