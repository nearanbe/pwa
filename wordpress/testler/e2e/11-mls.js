// 11) Ofisler Arası Paylaşım (MLS): katılım, portföy paylaşımı, talep, eşleşme, teklif, kabul → iletişim. Yerelde 221 (ofis) ve 224 (danışman).
const { BASE, SHOT, t, wp, tarayici, tasma, sonuc } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const O = kisiler.ofis, D = kisiler.danisman;
const giris = async (p, u) => { await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200); await p.fill('input[type=email], input[name=email]', u.email); await p.fill('input[type=password]', 'Test-Sifre-' + R); await p.click('form button[type=submit]'); await p.waitForLoadState('load'); };
const PANEL = { tr: 'panelim', en: 'my-account', ru: 'kabinet', de: 'mein-konto', ar: 'hisabi' };
const git = async (p, v, dil = 'tr') => { await p.goto(BASE + `/${dil}/${PANEL[dil]}/?bolum=mls&r=${Date.now()}#${v}`); await p.waitForSelector('#mls-app .mls-stats', { timeout: 8000 }); await p.waitForTimeout(300); };
(async () => {
  // hazırlık: ofise yerelde yayında bir ilan ver (52'nin ilanı geçici olarak), MLS kayıtlarını sıfırla
  const L = +wp(`global $wpdb; $p=$wpdb->prefix; $id=$wpdb->get_var("SELECT id FROM {$p}ec_listings WHERE status='published' AND agent_id=52 AND mode='sale' ORDER BY id LIMIT 1"); $wpdb->update("{$p}ec_listings",['agent_id'=>${O.id}],['id'=>$id]); foreach(['mls_shares'=>'agent_id','mls_reqs'=>'agent_id'] as $tb=>$c) $wpdb->query("DELETE FROM {$p}ec_$tb WHERE $c IN (${O.id},${D.id})"); $wpdb->query("DELETE FROM {$p}ec_mls_offers WHERE from_id IN (${O.id},${D.id}) OR to_id IN (${O.id},${D.id})"); $wpdb->query("UPDATE {$p}ec_agents SET mls_at=NULL WHERE id IN (${O.id},${D.id})"); echo $id;`);
  const ilan = JSON.parse(wp(`echo json_encode(ec_listing_get(${L},'tr',false));`));
  const { b, p } = await tarayici(false);
  try {
    await giris(p, O);
    await git(p, 'havuz');
    t('katılım ekranı', await p.locator('.mls-join').count() === 1);
    await p.screenshot({ path: `${SHOT}/11-katilim.png`, fullPage: true });
    await p.locator('.mls-joinf button').click(); await p.waitForTimeout(600);
    t('kurallar onaysız katılamaz', await p.locator('.mls-join').count() === 1);
    await p.fill('.mls-joinf input[name=pct]', '40');
    await p.locator('.mls-joinf input[name=rules]').check();
    await p.locator('.mls-joinf button').click(); await p.waitForSelector('.pm-nav', { timeout: 8000 });
    t('katıldı → sekmeler', await p.locator('.pm-nav a').count() === 6);
    await git(p, 'portfoy');
    const kart = p.locator('.mls-l').first();
    t('portföyde ilan', await kart.count() === 1);
    await kart.locator('input[type=text]').fill('Anahtar ofiste, 0555 123 4567 arayın');
    await kart.locator('.mls-share .btn').click(); await p.waitForTimeout(1500);
    const sh = JSON.parse(wp(`global $wpdb; echo json_encode($wpdb->get_row("SELECT * FROM {$wpdb->prefix}ec_mls_shares WHERE listing_id=${L}"));`));
    t('ilan havuza girdi (%40)', sh && +sh.pct === 40, JSON.stringify(sh));
    t('nottaki telefon ayıklandı', sh && !/555/.test(sh.note), sh && sh.note);
    await p.screenshot({ path: `${SHOT}/11-portfoy.png`, fullPage: true });
    // ilan formu: "yalnız ofisler arası havuzda göster"
    await p.goto(BASE + `/tr/panelim/?bolum=ilan&id=${L}`); await p.waitForSelector('#wpublish', { state: 'attached' });
    t('formda havuz kutusu etkin', await p.locator('input[name=mls_only]').isEnabled());
    t('mal sahibi izni kutusu başta gizli', await p.locator('.mlsowner').isHidden());
    await p.locator('input[name=mls_only]').check({ force: true });
    t('kutu işaretlenince izin kutusu görünür', await p.locator('.mlsowner').isVisible().catch(() => false) || await p.locator('.mlsowner').evaluate(e => !e.hidden));
    await p.evaluate(() => document.getElementById('wpublish').click());
    await p.waitForTimeout(2000);
    t('izinsiz yalnız havuz olmaz', wp(`echo ec_listing_row(${L})['status'];`).trim() !== 'mls');
    await p.evaluate(() => { document.querySelector('input[name=mls_owner_ok]').checked = true; document.getElementById('wpublish').disabled = false; document.getElementById('wpublish').click(); });
    await p.waitForTimeout(2500);
    t('ilan yalnız havuzda (mls)', wp(`echo ec_listing_row(${L})['status'];`).trim() === 'mls');
    t('ilan herkese kapalı', wp(`var_export(ec_listing_get(${L},'tr'));`).trim() === 'NULL');
    // çıkış → danışman
    await p.context().clearCookies(); await p.context().addCookies([{ name: 'ec_cc', value: '1', domain: 'localhost', path: '/' }]);
    await giris(p, D);
    await git(p, 'havuz');
    await p.locator('.mls-joinf input[name=rules]').check();
    await p.locator('.mls-joinf button').click(); await p.waitForSelector('.pm-nav', { timeout: 8000 });
    await git(p, 'havuz');
    t('havuzda ofisin ilanı', await p.locator(`.mls-l a.mls-lt:has-text("#${L}")`).count() === 1);
    t('havuzda 🔒 yalnız havuz etiketi', (await p.locator(`.mls-l:has(a.mls-lt:has-text("#${L}"))`).innerText()).includes('🔒'));
    t('paylaşım oranı görünüyor', (await p.locator('.mls-l .pm-tag').first().innerText()).includes('40'));
    await p.screenshot({ path: `${SHOT}/11-havuz.png`, fullPage: true });
    // talep oluştur → eşleşme
    await git(p, 'taleplerim');
    await p.locator('.pm-bar .btn').click(); await p.waitForSelector('.pm-modal');
    await p.selectOption('.pm-modal select[name=mode]', 'sale');
    await p.selectOption('.pm-modal select[name=city]', ilan.city);
    await p.selectOption('.pm-modal select[name=currency]', ilan.currency);
    await p.fill('.pm-modal input[type=number] >> nth=1', String(Math.ceil(ilan.price * 1.2)));
    await p.locator('.pm-modal button[type=submit]').click(); await p.waitForTimeout(2000);
    t('talep kaydedildi', await p.locator('.pm-card b:has-text("🔎")').count() >= 1);
    await git(p, 'eslesme');
    t('eşleşmede ilan', await p.locator(`.mls-l a.mls-lt:has-text("#${L}")`).count() === 1);
    await p.screenshot({ path: `${SHOT}/11-eslesme.png`, fullPage: true });
    // teklif gönder
    await p.locator('.mls-l .pm-acts .btn').first().click(); await p.waitForSelector('.pm-modal');
    await p.fill('.pm-modal textarea', 'Müşterim cumartesi görmek istiyor.');
    await p.locator('.pm-modal .btn').click(); await p.waitForTimeout(2000);
    t('teklif gönderildi', await p.locator('.mls-o').count() === 1 && /⬆/.test(await p.locator('.mls-o .pm-tag').first().innerText()));
    // ofis kabul eder
    await p.context().clearCookies(); await p.context().addCookies([{ name: 'ec_cc', value: '1', domain: 'localhost', path: '/' }]);
    await giris(p, O);
    await git(p, 'teklifler');
    t('gelen teklif sayısı sekmede', /\(1\)/.test(await p.locator('.pm-nav a[href="#teklifler"]').innerText()));
    await p.locator('.mls-o .pm-acts .btn').first().click(); await p.waitForTimeout(2000);
    t('kabul sonrası iletişim görünüyor', await p.locator('.mls-contact').count() === 1);
    await p.screenshot({ path: `${SHOT}/11-teklif-kabul.png`, fullPage: true });
    // diller ve mobil
    for (const dil of ['en', 'ru', 'de', 'ar']) {
      await git(p, 'havuz', dil);
      const nav = await p.locator('.pm-nav a').first().innerText();
      t(`${dil} sekme metni çevrili`, nav && !/Havuz/i.test(nav), nav);
    }
    const { b: b2, p: m } = await tarayici(true);
    await giris(m, O); await git(m, 'teklifler');
    t('mobilde yatay taşma yok', await tasma(m) <= 1);
    await m.screenshot({ path: `${SHOT}/11-mobil.png`, fullPage: true });
    t('mobil JS hatası yok', !m.hatalar.length, m.hatalar.join(' | '));
    await b2.close();
    { const h = p.hatalar.filter(x => !/400/.test(x)); t('JS hatası yok (beklenen izin 400 hariç)', !h.length, h.join(' | ')); }
  } finally {
    wp(`global $wpdb; $p=$wpdb->prefix; $wpdb->update("{$p}ec_listings",['agent_id'=>52,'status'=>'published'],['id'=>${L}]); $wpdb->query("DELETE FROM {$p}ec_mls_shares WHERE listing_id=${L}"); $wpdb->query("DELETE m FROM {$p}ec_mls_matches m JOIN {$p}ec_mls_reqs r ON r.id=m.req_id WHERE r.agent_id IN (${O.id},${D.id})"); $wpdb->query("DELETE FROM {$p}ec_mls_reqs WHERE agent_id IN (${O.id},${D.id})"); $wpdb->query("DELETE FROM {$p}ec_mls_offers WHERE from_id IN (${O.id},${D.id}) OR to_id IN (${O.id},${D.id})"); $wpdb->query("UPDATE {$p}ec_agents SET mls_at=NULL WHERE id IN (${O.id},${D.id})");`);
    await b.close(); sonuc();
  }
})();
