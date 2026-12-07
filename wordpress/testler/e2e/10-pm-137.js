// 10) Mülk Yönetimi 1.37: boş mülk → ilan taslağı düğmesi, logolu sayfa ayarı (yerelde zz-brand-test.php 222'yi 100 pakete sayar)
const { BASE, SHOT, t, wp, tarayici, sonuc } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const S = kisiler.sahibi;
const giris = async (p, u) => { await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200); await p.fill('input[type=email], input[name=email]', u.email); await p.fill('input[type=password]', 'Test-Sifre-' + R); await p.click('form button[type=submit]'); await p.waitForLoadState('load'); };
(async () => {
  const { b, p } = await tarayici(false);
  p.on('pageerror', e => console.log('JS HATA', e.message));
  await giris(p, S);
  // ilan taslağı
  await p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#p36`); await p.waitForTimeout(1500);
  await p.locator('.pm-tabs button').first().click(); await p.waitForTimeout(500);
  const box = p.locator('.pm-tolist');
  t('ilan kutusu görünüyor', await box.count() > 0);
  await p.screenshot({ path: `${SHOT}/10-ilan-kutusu.png`, fullPage: true });
  if (await box.count()) {
    await box.locator('button').first().click(); await p.waitForTimeout(3500);
    t('ilan düzenleme sayfasına gitti', /bolum=ilan/.test(p.url()) && /id=\d+/.test(p.url()), p.url());
    await p.screenshot({ path: `${SHOT}/10-ilan-taslak.png`, fullPage: true });
    const lid = JSON.parse(wp(`global $wpdb; echo json_encode($wpdb->get_row("SELECT l.id,l.status,l.source FROM {$wpdb->prefix}ec_listings l JOIN {$wpdb->prefix}ec_pm_props p ON p.listing_id=l.id WHERE p.id=36"));`));
    t('taslak ilan oluştu', lid && lid.status === 'draft' && lid.source === 'pm', JSON.stringify(lid));
  }
  // logolu sayfa ayarı
  await p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#kisiler`); await p.waitForTimeout(1500);
  const wl = p.locator('.pm-wl');
  t('logo ayar kutusu', await wl.count() === 1);
  await wl.scrollIntoViewIfNeeded(); await p.screenshot({ path: `${SHOT}/10-wl-ayar.png`, fullPage: true });
  await wl.locator('input[type=checkbox]').uncheck();
  await wl.locator('button').click(); await p.waitForTimeout(1500);
  const o = JSON.parse(wp(`echo json_encode(get_option('ec_pm_brand_222'));`));
  t('kapatma kaydedildi', o && o.on === 0, JSON.stringify(o));
  const tok = wp(`global $wpdb; echo $wpdb->get_var("SELECT token FROM {$wpdb->prefix}ec_pm_people WHERE account_id=222 AND active=1 LIMIT 1");`).trim();
  await p.goto(BASE + '/?ec_pm=' + tok); await p.waitForTimeout(600);
  t('kapalıyken AdaCasa görünümü', await p.locator('.pw').count() === 0 && await p.locator('.top.wl').count() === 0);
  await p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#kisiler`); await p.waitForTimeout(1500);
  await p.locator('.pm-wl input[type=checkbox]').check();
  await p.locator('.pm-wl button').click(); await p.waitForTimeout(1500);
  await p.goto(BASE + '/?ec_pm=' + tok); await p.waitForTimeout(600);
  t('açıkken firma görünümü + AdaCasa altyapısıyla', await p.locator('.pw').count() === 1 && await p.locator('.top.wl').count() === 1);
  await b.close(); sonuc();
})();
