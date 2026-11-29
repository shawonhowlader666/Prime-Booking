const { chromium } = require('playwright');
const [,, path, widthsArg, selsArg, port='8124'] = process.argv;
(async () => {
  const browser = await chromium.launch({ channel: 'chrome' });
  for (const w of widthsArg.split(',').map(Number)) {
    const ctx = await browser.newContext({ viewport: { width: w, height: 900 } });
    const page = await ctx.newPage();
    await page.goto(`http://127.0.0.1:${port}${path}`, { waitUntil: 'networkidle', timeout: 90000 }).catch(() => {});
    const o = await page.evaluate((sels) => sels.map(s => { const [css, n] = s.split('@'); const el = document.querySelectorAll(css)[+(n || 0)]; return el ? +el.getBoundingClientRect().height.toFixed(3) : 'none'; }), selsArg.split('|||'));
    console.log(w, o.join('  '));
    await ctx.close();
  }
  await browser.close();
})();
