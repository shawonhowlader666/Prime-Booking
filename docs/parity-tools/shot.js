// node shot.js <path> <w> <name> [clipY=0] [clipH=1200]
const { chromium } = require('playwright');
const [,, path, w, name, cy='0', ch='1400'] = process.argv;
(async () => {
  const browser = await chromium.launch({ channel: 'chrome' });
  for (const port of [8124, 8123]) {
    const p = await browser.newPage({ viewport: { width: +w, height: 900 }, reducedMotion: 'reduce' });
    await p.goto(`http://127.0.0.1:${port}${path}`, { waitUntil: 'networkidle', timeout: 90000 }).catch(()=>{});
    await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) { scrollTo(0, y); await new Promise(r => setTimeout(r, 40)); } scrollTo(0, 0); });
    await p.waitForTimeout(800);
    await p.screenshot({ path: `${name}-${port === 8124 ? 'base' : 'cur'}.png`, fullPage: true, clip: { x: 0, y: +cy, width: +w, height: +ch } });
    await p.close();
  }
  await browser.close();
})();
