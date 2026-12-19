// 3) Ziyaretçi: ilan sayfası (hesaplayıcı, telefon, talep formu → e-posta + panelde talep), favori, karşılaştırma, istatistik
const { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const { lid, url } = JSON.parse(require('fs').readFileSync('/tmp/e2e/ilan.json'));
const S = kisiler.sahibi;
(async () => {
  for (const mobil of [true, false]) {
    const ad = mobil ? 'mobil' : 'masaüstü';
    const { b, p } = await tarayici(mobil);
    await p.goto(url); await p.waitForTimeout(1500);
    t(`[${ad}] taşma yok`, (await tasma(p)) <= 0);
    const kr = (await p.locator('#kredi .kout[data-k=mg]').innerText()).trim();
    t(`[${ad}] kredi hesaplayıcı sonuç veriyor`, /\d/.test(kr), kr.slice(0, 80));
    await p.fill('#kredi input[name=rent]', '1200'); await p.fill('#kredi input[name=cost]', '1000'); await p.waitForTimeout(300);
    const yl = (await p.locator('#kredi .kout[data-k=yl]').innerText()).trim();
    t(`[${ad}] kira getirisi hesaplanıyor`, /%/.test(yl), yl.slice(0, 80));
    await p.click('#telbtn'); await p.waitForTimeout(800);
    t(`[${ad}] telefon gösterildi`, /\d{3}/.test(await p.locator('#telbtn, a[href^="tel:"]').first().innerText()) || await p.locator('a[href^="tel:"]').count() > 0);
    await p.locator('[data-fav]').first().click(); await p.waitForTimeout(600);
    t(`[${ad}] favoriye eklendi`, await p.locator('[data-fav].on').count() > 0);
    if (!mobil) {
      await p.click('#gallery img, #gallery a', { trial: false }).catch(() => {}); await p.waitForTimeout(600);
      await p.screenshot({ path: `${SHOT}/3-galeri.png` }); await p.keyboard.press('Escape');
      // talep formu
      const f = p.locator('form.leadform').first();
      await f.locator('button[type=submit], button.btn').first().click(); await p.waitForTimeout(800);
      t('boş talep reddedildi', (await f.locator('.formmsg').innerText()).length > 0, await f.locator('.formmsg').innerText());
      await p.waitForTimeout(3000);
      await f.locator('input[name=name]').fill('Ayşe Alıcı ' + R); await f.locator('input[name=phone]').fill('+905339998877');
      await f.locator('input[name=email]').fill(`alici-${R}@example.com`); await f.locator('textarea[name=message]').fill('Merhaba, bu daireyi hafta sonu görebilir miyim?');
      await f.locator('input[name=consent]').check({ force: true });
      await f.locator('button[type=submit], button.btn').first().click(); await p.waitForTimeout(2500);
      const fm = await f.locator('.formmsg').innerText().catch(() => '') ;
      t('talep gönderildi', /teşekkür|iletildi|gönderildi|alındı/i.test(fm + await f.innerText().catch(() => '')), fm);
      t('yöneticiye talep kopyası', /Ayşe Alıcı/.test(mailSon('a@example.com')));
      const ld = wp(`global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM " . ec_table('leads') . " WHERE listing_id = ${lid}");`);
      t('talep veritabanında', parseInt(ld) >= 1, ld);
      // favoriler ve karşılaştırma
      await p.goto(BASE + '/tr/favoriler/'); await p.waitForTimeout(800);
      t('favoriler sayfasında ilan var', (await p.locator('main').innerText()).includes('E2E Alsancak'));
      await p.goto(BASE + '/tr/satilik/'); await p.waitForTimeout(1000);
      const ids = [...new Set(await p.locator('[data-cmp]').evaluateAll(e => e.map(x => x.dataset.cmp)))].slice(0, 3);
      const n = ids.length;
      for (const id of ids) { await p.locator(`[data-cmp="${id}"]:visible`).first().click(); await p.waitForTimeout(250); }
      t('karşılaştırma çubuğu sayıyı gösteriyor', /\(3\)/.test(await p.locator('#cmpbar').innerText()), await p.locator('#cmpbar').innerText());
      await p.goto(BASE + '/tr/karsilastir/'); await p.waitForTimeout(800);
      await p.screenshot({ path: `${SHOT}/3-karsilastir.png`, fullPage: true });
      t('karşılaştırma sayfasında ilanlar', await p.locator('[data-cmprm]').count() === n, `${await p.locator('[data-cmprm]').count()} / ${n}`);
      t('karşılaştırma taşma yok', (await tasma(p)) <= 0);
    }
    { const h = p.hatalar.filter(x => !/turnstile|challenges/i.test(x)); t(`[${ad}] JS hatası yok`, h.length === 0, h.join(' | ')); }
    await b.close();
  }
  await new Promise(r => setTimeout(r, 500));
  const st = wp(`global $wpdb; echo json_encode($wpdb->get_results("SELECT views, tel FROM " . ec_table('stats') . " WHERE listing_id = ${lid}"));`);
  t('istatistik: görüntülenme + telefon kaydı', /"views":"[1-9]/.test(st) && /"tel":"[1-9]/.test(st), st);
  sonuc();
})();
