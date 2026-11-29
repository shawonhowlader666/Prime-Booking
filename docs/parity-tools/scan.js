// node scan.js <path> <sels|||> [port=8124] [from=320] [to=1440]
const { chromium } = require('playwright');
const [,, path, selsArg, port='8124', from='320', to='1440'] = process.argv;
const sels = selsArg.split('|||');
(async () => {
  const browser = await chromium.launch({ channel: 'chrome' });
  const page = await browser.newPage({ viewport: { width: +from, height: 900 } });
  await page.goto(`http://127.0.0.1:${port}${path}`, { waitUntil: 'networkidle', timeout: 90000 }).catch(() => {});
  const last = {}; const out = Object.fromEntries(sels.map(s => [s, []]));
  for (let w = +from; w <= +to; w++) {
    await page.setViewportSize({ width: w, height: 900 });
    const v = await page.evaluate((sels) => sels.map(s => { const [css, n] = s.split('@'); const el = document.querySelectorAll(css)[+(n || 0)]; return el ? +el.getBoundingClientRect().height.toFixed(3) : null; }), sels);
    sels.forEach((s, i) => { if (last[s] !== v[i]) { out[s].push(`${w}:${v[i]}`); last[s] = v[i]; } });
  }
  for (const s of sels) console.log(s, '\n   ', out[s].join('  '));
  await browser.close();
})();
