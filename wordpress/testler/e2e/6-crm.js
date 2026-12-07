// 6) CRM Pro (ofis, kurucu Premium): müşteri ekle → pano → sürükle-bırak aşama → kriter → eşleşme → görev → görevler/raporlar/kiralar/takvim; mobil. Sahibi (paketsiz) → tanıtım.
const { BASE, SHOT, t, wp, tarayici, tasma, sonuc } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const { lid } = JSON.parse(require('fs').readFileSync('/tmp/e2e/ilan.json'));
const O = kisiler.ofis, S = kisiler.sahibi;
const giris = async (p, u) => { await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200); await p.fill('input[type=email], input[name=email]', u.email); await p.fill('input[type=password]', 'Test-Sifre-' + R); await p.click('form button[type=submit]'); await p.waitForLoadState('load'); };
(async () => {
  {
    const { b, p } = await tarayici(false);
    await giris(p, O);
    await p.goto(BASE + '/tr/panelim/?bolum=crm'); await p.waitForTimeout(1500);
    t('CRM pano açıldı', await p.locator('.cb-board .cb-col').count() >= 4, await p.locator('.cb-col').count());
    await p.getByRole('button', { name: /Müşteri ekle/ }).first().click(); await p.waitForTimeout(400);
    const f = p.locator('.cb-form').last();
    await f.locator('button[type=submit]').click(); await p.waitForTimeout(300);
    t('adsız müşteri kaydedilmedi', await p.locator('.cb-card').count() === 0);
    await f.locator('input[name=name]').fill('Mehmet Alıcı ' + R); await f.locator('input[name=phone]').fill('+905338887766');
    await f.locator('input[name=value]').fill('190.000'); await f.locator('textarea[name=notes]').fill('Girne tarafında 3+1 satılık arıyor, bütçe 200 bin sterlin.');
    await f.locator('button[type=submit]').click(); await p.waitForTimeout(2000);
    t('müşteri kartı açıldı (modal)', await p.locator('.cb-lead, [role=dialog]').count() > 0);
    await p.keyboard.press('Escape'); await p.waitForTimeout(500);
    const card = p.locator('.cb-card', { hasText: 'Mehmet Alıcı' });
    t('panoda müşteri kartı', await card.count() === 1);
    const cols = await p.locator('.cb-col').evaluateAll(c => c.map(x => x.dataset.stage));
    console.log('aşamalar:', cols.join(','));
    await card.dragTo(p.locator(`.cb-col[data-stage="${cols[2]}"]`)); await p.waitForTimeout(1500);
    const lead = JSON.parse(wp(`global $wpdb; echo json_encode($wpdb->get_row("SELECT id, stage, value FROM " . ec_table('leads') . " WHERE agent_id = ${O.id} AND name LIKE 'Mehmet Al%' ORDER BY id DESC LIMIT 1"));`));
    t('sürükle-bırak aşamayı değiştirdi', lead.stage === cols[2], JSON.stringify(lead));
    t('değer 190000 olarak kaydedildi', Math.round(+lead.value) === 190000, lead.value);
    // kriter + eşleşme
    await p.goto(BASE + `/tr/panelim/?bolum=crm#m${lead.id}`); await p.waitForTimeout(1500);
    await p.locator('.cb-lead button, .cb-lead a', { hasText: /Ne arıyor/ }).first().click(); await p.waitForTimeout(400);
    const k = p.locator('.cb-lead form.cb-form').first();
    await k.locator('select[name=mode]').selectOption('sale'); await k.locator('select[name=city]').selectOption('girne');
    await k.locator('input[name=max]').fill('200.000');
    await k.locator('label.cb-chipc', { hasText: '3+1' }).click();
    await k.locator('button[type=submit]').click(); await p.waitForTimeout(2500);
    const crit = wp(`global $wpdb; echo $wpdb->get_var("SELECT criteria FROM " . ec_table('leads') . " WHERE id = ${lead.id}");`);
    t('kriter kaydedildi', /girne/.test(crit) && /3\+1/.test(crit), crit);
    const mt = wp(`global $wpdb; echo $wpdb->get_var("SELECT GROUP_CONCAT(listing_id) FROM " . ec_table('crm_matches') . " WHERE lead_id = ${lead.id}");`);
    t('E2E ilanı eşleşmelerde', (mt || '').split(',').includes(String(lid)), mt);
    await p.screenshot({ path: `${SHOT}/6-eslesme.png`, fullPage: true });
    // görev
    await p.locator('.cb-lead button, .cb-lead a', { hasText: /Geçmiş|Görev/ }).first().click(); await p.waitForTimeout(400);
    await p.locator('.cb-taskf input[name=body]').fill('Mehmet Bey\'i ara, randevu ayarla');
    await p.locator('.cb-taskf button[type=submit]').click(); await p.waitForTimeout(1500);
    t('görev eklendi', parseInt(wp(`global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM " . ec_table('crm_events') . " WHERE lead_id = ${lead.id} AND type = 'task'");`)) >= 1);
    await p.keyboard.press('Escape');
    for (const v of ['gorevler', 'raporlar', 'kiralar', 'takvim']) {
      await p.goto(BASE + `/tr/panelim/?bolum=crm#${v}`); await p.waitForTimeout(1300);
      const tx = await p.locator('.cb-main').innerText();
      t(`CRM ${v} görünümü dolu`, tx.length > 40, tx.slice(0, 60));
      await p.screenshot({ path: `${SHOT}/6-${v}.png`, fullPage: true });
    }
    t('görevler listesinde görev', (await (async () => { await p.goto(BASE + '/tr/panelim/?bolum=crm#gorevler'); await p.waitForTimeout(1300); return p.locator('.cb-main').innerText(); })()).includes('Mehmet'));
    { const h = p.hatalar; t('[masaüstü] JS hatası yok', h.length === 0, h.join(' | ')); }
    await b.close();
  }
  {
    const { b, p } = await tarayici(true);
    await giris(p, O);
    await p.goto(BASE + '/tr/panelim/?bolum=crm'); await p.waitForTimeout(1500);
    await p.screenshot({ path: `${SHOT}/6-mobil-pano.png`, fullPage: true });
    t('[mobil] CRM sayfa taşmıyor', (await tasma(p)) <= 0);
    await p.locator('.cb-card').first().click(); await p.waitForTimeout(1000);
    await p.screenshot({ path: `${SHOT}/6-mobil-kart.png` });
    t('[mobil] müşteri penceresi açıldı', await p.locator('.cb-lead').count() > 0);
    { const h = p.hatalar; t('[mobil] JS hatası yok', h.length === 0, h.join(' | ')); }
    await b.close();
  }
  {
    const { b, p } = await tarayici(true);
    await giris(p, S);
    await p.goto(BASE + '/tr/panelim/?bolum=crm'); await p.waitForTimeout(1200);
    const tx = await p.locator('main').innerText();
    t('Premium olmayan üye CRM tanıtımı görür (pano yok)', await p.locator('.cb-board').count() === 0 && /Premium/i.test(tx), tx.slice(0, 120));
    await b.close();
  }
  sonuc();
})();
