const { chromium } = require('playwright');
const ids = process.argv[2].split(','); const widths = (process.argv[3]||'1440,390').split(',').map(Number);
const SEL = '#overview > * > .card, #overview .card, #rooms, [id^=room_card_], #facilities, #reviews, #location, #policies, #faqs, #staycationScrollTrack, #sidebarLocationCard, .pb-slot-urgency, #rooms .d-inline-flex.mb-3';
(async () => {
  const browser = await chromium.launch({ channel: 'chrome' });
  const grab = async (port, id, w) => { const p = await browser.newPage({ viewport: { width: w, height: 900 } });
    await p.goto(`http://127.0.0.1:${port}/hotels/${id}`, { waitUntil: 'networkidle', timeout: 90000 }).catch(()=>{});
    const r = await p.evaluate((SEL) => { const seen = {}; const o = { H: document.documentElement.scrollHeight };
      document.querySelectorAll(SEL).forEach(el => { let k = (el.id ? '#' + el.id : el.className.split(' ').filter(c=>!c.startsWith('pb-slot')).slice(0,3).join('.')); seen[k]=(seen[k]||0)+1; o[k+'['+seen[k]+']'] = +el.getBoundingClientRect().height.toFixed(2); }); return o; }, SEL);
    await p.close(); return r; };
  for (const id of ids) for (const w of widths) {
    const [b, c] = await Promise.all([grab(8124, id, w), grab(8123, id, w)]);
    const d = Object.keys(b).filter(k => Math.abs((c[k] ?? -1) - b[k]) > 0.3).map(k => `${k} ${b[k]}->${c[k]}`);
    console.log(`${id}@${w}: ${d.length ? d.join(' | ') : 'OK'}`);
  }
  await browser.close();
})();
