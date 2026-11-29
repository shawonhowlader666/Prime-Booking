const { chromium } = require('playwright');
const paths = process.argv.slice(2);
(async () => {
  const b = await chromium.launch({ channel: 'chrome' });
  for (const port of [8124, 8123]) for (const pth of paths) {
    const p = await b.newPage(); const bad = []; const ext = new Set();
    p.on('response', r => { if (r.status() >= 400) bad.push(r.status() + ' ' + r.url().slice(0, 110)); });
    p.on('requestfailed', r => bad.push('FAIL ' + r.url().slice(0, 110)));
    p.on('request', r => { try { const h = new URL(r.url()).host; if (!/127\.0\.0\.1/.test(h)) ext.add(h); } catch {} });
    p.on('pageerror', e => bad.push('JSERR ' + e.message.slice(0, 110)));
    await p.goto(`http://127.0.0.1:${port}${pth}`, { waitUntil: 'networkidle', timeout: 90000 }).catch(e => bad.push('GOTO ' + e.message.slice(0, 80)));
    await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 800) { scrollTo(0, y); await new Promise(r => setTimeout(r, 40)); } });
    await p.waitForTimeout(800);
    console.log(`\n[${port}] ${pth}: ${bad.length} problems; external hosts: ${[...ext].join(', ')}`);
    [...new Set(bad)].slice(0, 12).forEach(x => console.log('   ' + x));
    await p.close();
  }
  await b.close();
})();
