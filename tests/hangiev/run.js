const { chromium } = require('playwright'); const fs = require('fs');
const S = '/tmp/claude-0/-home-user/0b37fdf0-c54c-568b-9c77-2144e7079d16/scratchpad';
// [ad, ilan no, açıklama, satılıkta paket "kullanıcı" seçsin mi]
const CASES = (process.argv[2] ? JSON.parse(process.argv[2]) : [['A', 10469, 'konut satılık villa', 1], ['B', 10569, 'konut kiralık daire'], ['C', 10570, 'konut günlük villa'], ['D', 10571, 'arsa satılık', 1], ['E', 10572, 'ticari kiralık depo'], ['F', 10573, 'ticari satılık otel', 1], ['G', 10580, 'kiralık arsa (desteklenmez)']]);
const IDS = ['listingchannel', 'listingtype', 'listingsubtype', 'listingdeeds', 'furnishingtype', 'isprojectresale', 'package', 'item-price', 'item-curr', 'item-cleaning', 'item-person', 'sqm-indoor', 'sqm-area', 'item-rent-time', 'item-rent-paymentinterval', 'item-rooms', 'item-living-room', 'item-bathroom', 'item-floor-loc', 'item-age', 'floor-permit', 'reconst-rate', 'item-city', 'item-area', 'latlon', 'titleTR', 'titleEN', 'contentTR', 'edTR', 'edEN', 'cb'];
(async () => {
  const ext = S + '/ext';
  const ctx = await chromium.launchPersistentContext(S + '/chprof-' + Date.now(), { channel: 'chromium', headless: true, args: [`--disable-extensions-except=${ext}`, `--load-extension=${ext}`], viewport: { width: 1280, height: 1000 } });
  let sw = ctx.serviceWorkers()[0] || await ctx.waitForEvent('serviceworker');
  const id = sw.url().split('/')[2];
  await sw.evaluate(() => chrome.storage.local.set({ site: 'http://localhost:8080', key: 'ec_testanahtar101evler0001xyz', lang: 'tr', auto: true }));
  const body = fs.readFileSync(S + '/hv/hangiev.html', 'utf8');
  for (const [name, lid, desc, paket] of CASES) {
    const pop = await ctx.newPage(); await pop.goto(`chrome-extension://${id}/popup.html`);
    await pop.waitForSelector('#list li', { timeout: 20000 }); await pop.fill('#q', String(lid)); await pop.waitForTimeout(600);
    const btns = await pop.$$eval('#list li .btns button', (b) => b.map((x) => x.textContent));
    const idx = btns.findIndex((t) => /hangiev/i.test(t));
    const [page] = await Promise.all([ctx.waitForEvent('page'), pop.click(`#list li .btns button:nth-child(${idx + 1})`)]);
    await page.route(() => true, (r) => { const u = new URL(r.request().url()); if (u.hostname.endsWith('hangiev.com') && r.request().resourceType() === 'document') return r.fulfill({ status: 200, contentType: 'text/html; charset=utf-8', body }); if (u.hostname.startsWith('localhost')) return r.continue(); return r.abort(); });
    await page.goto('https://www.hangiev.com/kullanici/ilan-ver', { waitUntil: 'domcontentloaded' });
    if (paket) { await page.waitForTimeout(5000); const vis = await page.isVisible('.view-sale-items'); console.log('paket ekranı görünür:', vis); if (vis) await page.click('.view-sale-items [data-pk="1"] .pk'); }
    await page.waitForTimeout(paket ? 9000 : 13000);
    const v = await page.evaluate((IDS) => { const o = {}; IDS.forEach((k) => {
      if (k === 'cb') { o.cb = [...document.querySelectorAll('input[type=checkbox]:checked')].map((c) => c.id).join(','); return; }
      if (k.startsWith('ed')) { const t = document.getElementById('content' + k.slice(2)); o[k] = t.nextElementSibling.querySelector('.note-editable').innerHTML.slice(0, 40); return; }
      const r = document.querySelector('input[name=' + k + ']:checked'); if (r) { o[k] = r.id; return; }
      const e = document.getElementById(k) || document.querySelector('[name=' + k + ']'); if (!e) return;
      o[k] = e.tagName === 'SELECT' ? (e.value !== '' && e.selectedIndex > -1 ? e.options[e.selectedIndex].text : '') : String(e.value).slice(0, 40); });
      o.gonderildi = !!window.gonderildi; o.editorInput = window.editorInput || 0; o.formGorunur = !document.querySelector('form').classList.contains('hid'); return o; }, IDS);
    const log = await page.$$eval('#eia-panel .eia-log li', (l) => l.map((x) => x.textContent));
    console.log('\n## ' + name + ' ' + lid + ' (' + desc + ')'); console.log(JSON.stringify(Object.fromEntries(Object.entries(v).filter(([, x]) => x !== '' && x !== undefined))));
    console.log(' - ' + log.join('\n - '));
    await page.close(); await pop.close();
  }
  await ctx.close();
})().catch((e) => { console.error('HATA', e.message); process.exit(1); });
