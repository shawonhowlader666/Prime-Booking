// usage: node measure.js <path> [widths=1440,390] [--shots] [--sel=css] [--all]
const { chromium } = require('playwright');
const fs = require('fs');
const path = process.argv[2] || '/';
const widths = (process.argv[3] && !process.argv[3].startsWith('--') ? process.argv[3] : '1440,390').split(',').map(Number);
const shots = process.argv.includes('--shots');
const showAll = process.argv.includes('--all');
const selArg = (process.argv.find(a => a.startsWith('--sel=')) || '').slice(6);
const SEL = selArg || '.card, [id], section';
const PORTS = { base: 8124, cur: 8123 };

async function grab(browser, port, w) {
  const ctx = await browser.newContext({ viewport: { width: w, height: 900 }, reducedMotion: 'reduce', deviceScaleFactor: 1 });
  const page = await ctx.newPage();
  await page.goto(`http://127.0.0.1:${port}${path}`, { waitUntil: 'networkidle', timeout: 90000 }).catch(() => {});
  await page.addStyleTag({ content: '*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}' }).catch(()=>{});
  await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 30)); } window.scrollTo(0, 0); });
  await page.waitForTimeout(800);
  const data = await page.evaluate((SEL) => {
    const out = []; const seen = {};
    document.querySelectorAll(SEL).forEach(el => {
      const r = el.getBoundingClientRect();
      if (!r.width && !r.height) return;
      let k = el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (typeof el.className === 'string' && el.className ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.') : '');
      k = k.replace(/agoda/g, 'pb').replace(/Agoda/g, 'Pb'); seen[k] = (seen[k] || 0) + 1; k += '[' + seen[k] + ']';
      out.push({ k, top: +(r.top + scrollY).toFixed(2), h: +r.height.toFixed(2), w: +r.width.toFixed(2) });
    });
    return { mode: document.compatMode, H: document.documentElement.scrollHeight, W: document.documentElement.scrollWidth, boxes: out };
  }, SEL);
  if (shots) await page.screenshot({ path: `shot-${port}-${w}.png`, fullPage: true });
  await ctx.close();
  return data;
}

(async () => {
  const browser = await chromium.launch({ channel: 'chrome' });
  for (const w of widths) {
    const b = await grab(browser, PORTS.base, w), c = await grab(browser, PORTS.cur, w);
    console.log(`\n== ${path} @${w}: mode base=${b.mode} cur=${c.mode} | H base=${b.H} cur=${c.H} (${c.H - b.H}) | scrollW ${b.W}/${c.W}`);
    const cm = Object.fromEntries(c.boxes.map(x => [x.k, x]));
    let n = 0;
    for (const x of b.boxes) {
      const y = cm[x.k];
      if (!y) { if (showAll || n < 60) console.log(`  MISSING ${x.k} h=${x.h}`); n++; continue; }
      if (Math.abs(y.h - x.h) > 0.5 || Math.abs(y.top - x.top) > 0.5 || Math.abs(y.w - x.w) > 0.5)
        if (showAll || n++ < 60) console.log(`  ${x.k}  top ${x.top}->${y.top}  h ${x.h}->${y.h}  w ${x.w}->${y.w}`);
    }
    const bm = new Set(b.boxes.map(x => x.k));
    c.boxes.filter(x => !bm.has(x.k)).slice(0, 15).forEach(x => console.log(`  NEW ${x.k} h=${x.h}`));
    fs.writeFileSync(`m-${w}.json`, JSON.stringify({ b, c }));
  }
  await browser.close();
})();
