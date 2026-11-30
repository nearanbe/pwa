const { chromium } = require('playwright'); const fs = require('fs');
const S = '/tmp/claude-0/-home-user/0b37fdf0-c54c-568b-9c77-2144e7079d16/scratchpad';
const CASES = [['A', 10569, 'konut_R'], ['B', 10570, 'konut_D'], ['C', 10571, 'arsa_S'], ['D', 10572, 'ticari_R'], ['E', 10573, 'ticari_S'], ['F', 10574, 'konut_R']];
const IDS = ['radioSaleRent', 'propertyMainType', 'ptype', 'propertyPrice', 'currency', 'siteFee', 'siteFeeCurrency', 'pricefreq', 'payinterval', 'title-type', 'flat_for_land', 'development_rate', 'floor_permission', 'city', 'district', 'proomtype', 'm2detay', 'm2', 'bed', 'bath', 'floor', 'apartmentfloor', 'pfurnish', 'propertyName_TR', 'in_residence', 'cb'];
(async () => {
  const ext = S + '/ext';
  const ctx = await chromium.launchPersistentContext(S + '/chprof-' + Date.now(), { channel: 'chromium', headless: true, args: [`--disable-extensions-except=${ext}`, `--load-extension=${ext}`], viewport: { width: 1280, height: 1000 } });
  let sw = ctx.serviceWorkers()[0] || await ctx.waitForEvent('serviceworker');
  const id = sw.url().split('/')[2];
  await sw.evaluate(() => chrome.storage.local.set({ site: 'http://localhost:8080', key: 'ec_testanahtar101evler0001xyz', lang: 'tr', auto: true }));
  for (const [name, lid, key] of CASES) {
    const pop = await ctx.newPage(); await pop.goto(`chrome-extension://${id}/popup.html`);
    await pop.waitForSelector('#list li', { timeout: 20000 }); await pop.fill('#q', String(lid)); await pop.waitForTimeout(600);
    const [page] = await Promise.all([ctx.waitForEvent('page'), pop.click('#list li .btns button:first-child')]);
    const body = fs.readFileSync(S + '/forms/' + key + '.html', 'utf8');
    await page.route(() => true, (r) => { const u = new URL(r.request().url()); if (u.hostname.endsWith('101evler.com') && r.request().resourceType() === 'document') return r.fulfill({ status: 200, contentType: 'text/html; charset=utf-8', body }); if (u.hostname.startsWith('localhost')) return r.continue(); return r.abort(); });
    await page.goto('https://www.101evler.com/hesabim/ilan-ver/adim2/x', { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(14000);
    const v = await page.evaluate((IDS) => { const o = {}; IDS.forEach((k) => {
      if (k === 'radioSaleRent' || k === 'in_residence') { const r = document.querySelector('input[name=' + k + ']:checked'); o[k] = r ? r.value : ''; return; }
      if (k === 'cb') { o.cb = [...document.querySelectorAll('input[type=checkbox]:checked')].map((c) => c.id).join(','); return; }
      const e = document.getElementById(k); if (!e) return; o[k] = e.tagName === 'SELECT' ? (e.selectedIndex > 0 ? e.options[e.selectedIndex].text : '') : e.value; });
      o.gonderildi = !!window.gonderildi; return o; }, IDS);
    const log = await page.$$eval('#eia-panel .eia-log li', (l) => l.map((x) => x.textContent));
    console.log('\n## ' + name + ' (' + key + ')'); console.log(JSON.stringify(Object.fromEntries(Object.entries(v).filter(([, x]) => x !== '' && x !== undefined))));
    console.log(' - ' + log.join('\n - '));
    await page.close(); await pop.close();
  }
  await ctx.close();
})().catch((e) => { console.error('HATA', e.message); process.exit(1); });
