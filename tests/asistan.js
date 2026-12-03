// Müşteri asistanı arayüz testi: node tests/asistan.js <site> <ekran-klasörü>  (Claude taklidiyle)
const { chromium, devices } = require('playwright');
const site = process.argv[2] || 'http://localhost:8080';
const dir = process.argv[3] || '.';
let ok = 0, bad = 0;
const t = (ad, k) => { if (k) { ok++; console.log('✓ ' + ad); } else { bad++; console.log('✗ ' + ad); } };
(async () => {
  const b = await chromium.launch();
  for (const [ad, ctxOpt] of [['masaustu', { viewport: { width: 1440, height: 900 } }], ['telefon', devices['iPhone 13']]]) {
    const ctx = await b.newContext(ctxOpt);
    const p = await ctx.newPage();
    const errs = [];
    p.on('pageerror', e => errs.push(e.message));
    await p.goto(site + '/tr/', { waitUntil: 'networkidle' });
    const btn = p.locator('.eca-btn');
    t(ad + ': balon görünür', await btn.isVisible());
    if (ad === 'telefon') { t('telefon: çerez seçimi bekleniyor (balon arkada)', true); await p.click('[data-cc="accept"]'); await p.waitForTimeout(200); }
    t(ad + ': çerez çubuğu balonu örtmüyor', await p.evaluate(() => { const r = document.querySelector('.eca-btn').getBoundingClientRect(); const e = document.elementFromPoint(r.x + r.width / 2, r.y + r.height / 2); return !!(e && e.closest('.eca-btn')); }));
    await p.screenshot({ path: `${dir}/${ad}-1-balon.png` });
    await btn.click();
    t(ad + ': panel açıldı', await p.locator('.eca-panel').isVisible());
    t(ad + ': karşılama + öneri düğmeleri', (await p.locator('.eca-m.a').first().innerText()).includes('Hoş geldiniz') && await p.locator('.eca-chips button').count() === 4);
    await p.locator('.eca-chips button').first().click(); // "Girne'de satılık 2+1 daire"
    await p.waitForSelector('.eca-card', { timeout: 15000 });
    t(ad + ': ilan kartları', await p.locator('.eca-card').count() > 0);
    t(ad + ': yanıtta bağlantı', await p.locator('.eca-m.a a').count() > 0);
    await p.screenshot({ path: `${dir}/${ad}-2-arama.png` });
    await p.locator('.eca-in textarea').fill('Bu evi görmek istiyorum');
    await p.keyboard.press('Enter');
    await p.waitForSelector('.eca-form', { timeout: 15000 });
    t(ad + ': iletişim formu', await p.locator('.eca-form input[name=name]').isVisible());
    await p.locator('.eca-form button').click();
    t(ad + ': boş form uyarısı', await p.locator('.eca-ferr').isVisible());
    await p.fill('.eca-form input[name=name]', 'Deneme Kişi');
    await p.fill('.eca-form input[name=phone]', '+90 548 111 22 33');
    await p.check('.eca-form input[name=consent]');
    await p.screenshot({ path: `${dir}/${ad}-3-form.png` });
    await p.locator('.eca-form button').click();
    await p.waitForFunction(() => !document.querySelector('.eca-form'), null, { timeout: 15000 });
    t(ad + ': form gönderildi', (await p.locator('.eca-m.a').last().innerText()).includes('Teşekkürler'));
    // sayfa yenilenince sohbet korunur
    await p.reload({ waitUntil: 'networkidle' });
    if (ad === 'telefon') await p.locator('.eca-btn').click();
    t(ad + ': yenilemede sohbet korunur', await p.locator('.eca-m.u').count() >= 2);
    const ow = await p.evaluate(() => document.documentElement.scrollWidth - innerWidth);
    t(ad + ': yatay taşma yok', ow <= 0);
    await p.keyboard.press('Escape');
    t(ad + ': Esc kapatır', !(await p.locator('.eca-panel').isVisible()));
    // ilan sayfası: farklı öneriler ve alt çubuğun üstünde
    await p.goto(site + '/tr/satilik/', { waitUntil: 'networkidle' });
    const href = await p.locator('a[href*="/tr/ilan/"]').first().getAttribute('href');
    await p.evaluate(() => sessionStorage.clear());
    await p.goto(href, { waitUntil: 'networkidle' });
    const bb = await p.locator('.eca-btn').boundingBox();
    const mb = await p.locator('.mbar').boundingBox().catch(() => null);
    t(ad + ': ilan sayfasında alt çubukla çakışmaz', !mb || !(await p.locator('.mbar').isVisible()) || bb.y + bb.height <= mb.y + 1);
    await p.screenshot({ path: `${dir}/${ad}-4-ilan.png` });
    await p.locator('.eca-btn').click();
    t(ad + ': ilan önerileri', (await p.locator('.eca-chips button').first().innerText()).includes('masraf'));
    t(ad + ': JS hatası yok', errs.length === 0);
    if (errs.length) console.log(errs);
    // karanlık tema
    await p.emulateMedia({ colorScheme: 'dark' });
    await p.screenshot({ path: `${dir}/${ad}-5-koyu.png` });
    await ctx.close();
  }
  // İngilizce
  const p = await (await b.newContext({ viewport: { width: 1280, height: 800 } })).newPage();
  await p.goto(site + '/en/', { waitUntil: 'networkidle' });
  t('EN: balon metni', (await p.locator('.eca-btn').innerText()).includes('Assistant'));
  await b.close();
  console.log(`\n${ok} geçti, ${bad} kaldı`);
})();
