const { chromium } = require('playwright');
const fs = require('fs');
const tag = process.argv[2];
const ci = new Date(Date.now() + 7*864e5).toISOString().slice(0,10), co = new Date(Date.now() + 9*864e5).toISOString().slice(0,10);
(async () => {
  const b = await chromium.launch({ channel: 'chrome' });
  const out = {};
  for (const w of [1440, 390]) {
    const p = await b.newPage({ viewport: { width: w, height: 900 } });
    await p.goto(`http://127.0.0.1:8123/book/108?room_id=115&check_in=${ci}&check_out=${co}&guests=2&rooms=1`, { waitUntil: 'networkidle', timeout: 90000 });
    await p.waitForTimeout(500);
    out[w] = await p.evaluate(() => {
      const props = ['display','position','width','height','margin','padding','color','background-color','font-size','font-weight','font-family','line-height','border','border-radius','visibility','opacity','transform','box-shadow','gap','flex-direction','text-align'];
      return [...document.querySelectorAll('body *')].map((e, i) => { const r = e.getBoundingClientRect(); const cs = getComputedStyle(e);
        return i + ' ' + e.tagName + ' ' + [r.x, r.y, r.width, r.height].map(v => v.toFixed(2)).join(',') + ' ' + props.map(k => cs.getPropertyValue(k)).join('|'); });
    });
    await p.close();
  }
  fs.writeFileSync(`costyle-${tag}.json`, JSON.stringify(out));
  console.log(tag, out[1440].length, out[390].length);
  await b.close();
})();
