// AC-002: stok yok kutusu, örnek bölümü, harita, "aramayı kaydet" uçtan uca (yalnız yerel). Kendi eklediği kayıtları siler.
const { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc } = require('./ortak');
const EKLE = (kind, city, n) => `global $wpdb; $L = ec_table('listings'); $I = ec_table('listing_i18n');
 for ($i = 0; $i < ${n}; $i++) { $wpdb->insert($L, ['mode' => 'rent', 'city' => '${city}', 'ptype' => 'konut', 'subtype' => 'daire', 'district' => 'Alsancak', 'price' => 500 + $i, 'currency' => 'GBP', 'price_gbp' => 500 + $i, 'rooms' => '2+1', 'area_m2' => 80, 'lat' => ('${kind}' === 'demo' ? 35.3 : 35.1) + $i / 50, 'lng' => 33.2 + $i / 30, 'status' => 'published', 'source' => '${kind}', 'agent_id' => 49, 'published_at' => ec_now(), 'created_at' => ec_now(), 'updated_at' => ec_now()]);
 $id = $wpdb->insert_id; foreach (EC_LANGS as $l) { $wpdb->insert($I, ['listing_id' => $id, 'lang' => $l, 'title' => 'E2E19 kiralık daire ' . $i, 'slug' => 'e2e19-' . $id, 'description' => 'x']); } } echo $id;`;
const SIL = `global $wpdb; $L = ec_table('listings'); $I = ec_table('listing_i18n'); $ids = $wpdb->get_col("SELECT DISTINCT listing_id FROM $I WHERE title LIKE 'E2E19 %'"); foreach ($ids as $id) { $wpdb->delete($I, ['listing_id' => $id]); $wpdb->delete($L, ['id' => $id]); } $wpdb->delete(ec_table('alerts'), ['email' => 'e2e19@ornek.test']); echo count($ids);`;
(async () => {
  wp(SIL); wp(EKLE('demo', 'girne', 5));
  for (const mobil of [false, true]) {
    const ad = mobil ? 'mobil' : 'masaustu'; const { b, p } = await tarayici(mobil);
    await p.goto(BASE + '/tr/kiralik/girne/', { waitUntil: 'load' });
    t(ad + ': "0 ilan" + stok yok kutusu', /^0 /.test((await p.textContent('.scount')).trim()) && await p.isVisible('.srzero'));
    t(ad + ': örnekler ayrı bölümde, her kartta etiket', await p.locator('.srbox-samples article.card').count() === 5 && await p.locator('.srbox-samples .xdemo').count() === 5);
    t(ad + ': sıra = kutu → rehber → örnekler', await p.evaluate(() => { const y = s => document.querySelector(s).getBoundingClientRect().top; return y('.srzero') < y('.rent-guide') && y('.rent-guide') < y('.srbox-samples'); }));
    t(ad + ': yana taşma yok', await tasma(p) <= 0, await tasma(p));
    await p.screenshot({ path: `${SHOT}/ac002-${ad}.png`, fullPage: true });
    if (!mobil) {
      await p.click('.srzero [data-alert-search]'); await p.waitForSelector('#al-mail', { timeout: 5000 }).catch(() => {});
      t('kaydet düğmesi e-posta seçeneğini açıyor', await p.locator('#al-mail').count() === 1);
      await p.fill('#al-mail', 'e2e19@ornek.test'); await p.screenshot({ path: SHOT + '/ac002-kaydet.png' });
      await p.locator('#al-mail').press('Enter'); await p.waitForTimeout(1500);
      let r = wp(`global $wpdb; $a = $wpdb->get_row("SELECT * FROM " . ec_table('alerts') . " WHERE email = 'e2e19@ornek.test'", ARRAY_A); echo $a ? $a['kind'] . '|' . $a['confirmed'] . '|' . $a['query'] : 'YOK';`);
      if (r === 'YOK') { const g = p.locator('form:has(#al-mail) button, .albox button, dialog button').filter({ hasText: /e-posta|kaydet|gönder/i }).last(); await g.click().catch(() => {}); await p.waitForTimeout(1500);
        r = wp(`global $wpdb; $a = $wpdb->get_row("SELECT * FROM " . ec_table('alerts') . " WHERE email = 'e2e19@ornek.test'", ARRAY_A); echo $a ? $a['kind'] . '|' . $a['confirmed'] . '|' . $a['query'] : 'YOK';`); }
      t('kayıt oluştu, e-posta onayı bekliyor', r.startsWith('search|0|') && r.includes('girne'), r);
      const link = (mailSon('e2e19@ornek.test').match(/http\S*ec_alert_ok=\w+/) || [''])[0];
      t('onay e-postası geldi', !!link);
      await p.goto(link || BASE); await p.waitForTimeout(300);
      const calis = (h) => wp(`global $wpdb; $wpdb->query("UPDATE " . ec_table('alerts') . " SET last_check = DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR), last_sent = NULL WHERE email = 'e2e19@ornek.test'"); ec_alerts_search_run(); echo $wpdb->get_var("SELECT last_sent IS NOT NULL FROM " . ec_table('alerts') . " WHERE email = 'e2e19@ornek.test'");`);
      t('onaylandı', wp(`global $wpdb; echo $wpdb->get_var("SELECT confirmed FROM " . ec_table('alerts') . " WHERE email = 'e2e19@ornek.test'");`) === '1');
      t('örnek ilan için bildirim GİTMEZ', calis().slice(-1) === '0');
      wp(EKLE('panel', 'girne', 1));
      t('gerçek ilan gelince bildirim gider', calis().slice(-1) === '1');
      await p.goto(BASE + '/tr/kiralik/girne/'); t('gerçek ilan: "1 ilan", kutu kalktı', /^1 /.test((await p.textContent('.scount')).trim()) && !(await p.isVisible('.srzero')));
      await p.goto(BASE + '/tr/kiralik/girne/?gorunum=harita'); await p.waitForTimeout(800); await p.screenshot({ path: SHOT + '/ac002-harita.png' });
      t('haritada gerçek ve örnek iğneler ayrı renkte', await p.locator('.pricepin:not(.pin-s)').count() >= 1 && await p.locator('.pricepin.pin-s').count() >= 1, await p.locator('.pricepin').count());
      await p.goto(BASE + '/tr/satilik/girne/?sayfa=99'); t('olmayan sayfada geri dönüş bağlantısı', await p.isVisible('text=Listenin ilk sayfasına dön'));
      wp(SIL); wp(EKLE('demo', 'girne', 5));
    }
    t(ad + ': JS hatası yok', !p.hatalar.filter(x => !/404/.test(x) && !/tile/.test(x)).length, p.hatalar.join(' | ')); await b.close();
  }
  wp(SIL); sonuc();
})();
