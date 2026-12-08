// 2) Mülk sahibi ilan verir: sihirbaz, fotoğraf, paket kapısı (402) → Tek İlan havale siparişi → yönetici "ödendi" → yayın → onay → ilan sayfası, talep formu, favori, karşılaştırma
const { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const S = kisiler.sahibi;
(async () => {
  const { b, p } = await tarayici(true);
  const giris = async (email, sifre) => { await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200); await p.fill('input[type=email], input[name=email]', email); await p.fill('input[type=password]', sifre); await p.click('form button[type=submit]'); await p.waitForLoadState('load'); };
  await giris(S.email, 'Test-Sifre-' + R);
  await p.goto(BASE + '/tr/panelim/?bolum=ilan'); await p.waitForTimeout(800);
  t('ilan sihirbazı açıldı', await p.locator('#lform').count() === 1);
  // 1. adım boş ileri → uyarı
  await p.click('#wnext'); await p.waitForTimeout(400);
  t('zorunlu alan uyarısı', (await p.locator('#lmsg').innerText()).length > 0, await p.locator('#lmsg').innerText());
  await p.check('input[name=mode][value=sale]', { force: true });
  await p.selectOption('select[name=ptype]', { index: 1 }); await p.waitForTimeout(200);
  await p.selectOption('select[name=subtype]', { index: 1 }).catch(() => {});
  await p.fill('input[name=price]', '185.000'); await p.fill('input[name=area_m2]', '120');
  await p.selectOption('select[name=rooms]', '3+1').catch(() => {}); await p.fill('input[name=baths]', '2');
  await p.waitForTimeout(600);
  t('canlı kur karşılıkları görünüyor', !/^—$/.test((await p.locator('#equiv').innerText()).trim()), await p.locator('#equiv').innerText());
  await p.click('#wnext'); await p.waitForTimeout(500);
  await p.selectOption('select[name=city]', 'girne'); await p.fill('input[name=district]', 'Alsancak');
  await p.click('#wnext'); await p.waitForTimeout(500);
  await p.click('#wnext'); await p.waitForTimeout(400);
  t('satılıkta tapu türü zorunlu', /tapu|deed/i.test(await p.locator('#lmsg').innerText()), await p.locator('#lmsg').innerText());
  await p.check('input[name=deed_type]', { force: true });
  t('gizli tapu konumu kutusu görünüyor', await p.locator('.pcbox').isVisible());
  await p.fill('input[name=pc_village]', 'Karmi-E2E'); await p.fill('input[name=pc_block]', '12'); await p.fill('input[name=pc_parcel]', '345');
  await p.selectOption('select[name=furnished]', '0'); await p.fill('input[name=year_built]', '2021');
  await p.locator('label.chip:visible').nth(0).click(); await p.locator('label.chip:visible').nth(2).click();
  t('2 özellik seçildi', await p.locator('input[name=features]:checked').count() === 2, await p.locator('input[name=features]:checked').count());
  await p.click('#wnext'); await p.waitForTimeout(500);
  await p.fill('input[name=title_tr]', `E2E Alsancak deniz manzaralı 3+1 daire ${R}`);
  await p.fill('textarea[name=desc_tr]', 'Uçtan uca test ilanı. Deniz manzaralı, havuzlu sitede 3+1 daire. Okullara ve markete yakın, otoparklı, asansörlü. Eşyasız teslim edilir; tapu hazır.');
  await p.click('#wnext'); await p.waitForTimeout(800);
  await p.setInputFiles('#photofiles', ['/tmp/e2e/foto1.jpg', '/tmp/e2e/foto2.jpg', '/tmp/e2e/foto3.jpg']);
  await p.waitForFunction(() => document.querySelectorAll('#photos li').length >= 3 && !document.querySelector('#photos li.up, #photos .uploading'), null, { timeout: 60000 }).catch(() => {});
  await p.waitForTimeout(1500);
  t('3 fotoğraf yüklendi', await p.locator('#photos li').count() >= 3, await p.locator('#photos li').count());
  await p.click('#wnext'); await p.waitForTimeout(1200);
  await p.screenshot({ path: `${SHOT}/2-onizleme.png`, fullPage: true });
  t('önizleme dolu', (await p.locator('#pv').innerText()).length > 50);
  await p.click('#wpublish'); await p.waitForTimeout(2500);
  const m1 = await p.locator('#lmsg').innerText();
  await p.screenshot({ path: `${SHOT}/2-yayinla-paketsiz.png`, fullPage: true });
  t('paketsiz yayın → paket gerekli mesajı', /paket|package/i.test(m1), m1);
  const lid = parseInt(wp(`global $wpdb; echo (int) $wpdb->get_var("SELECT id FROM " . ec_table('listings') . " WHERE agent_id = ${S.id} ORDER BY id DESC LIMIT 1");`));
  t('ilan taslak olarak kaydedildi', lid > 0 && /draft/.test(wp(`echo ec_listing_row(${lid})['status'];`)), lid);
  t('gizli tapu konumu kaydedildi', /Karmi-E2E · Ada 12 · Parsel 345/.test(wp(`echo ec_parcel_line(${lid});`)), wp(`echo ec_parcel_line(${lid});`));
  // Paketim → Tek İlan (havale)
  await p.goto(BASE + '/tr/panelim/?bolum=paket'); await p.waitForTimeout(800);
  await p.screenshot({ path: `${SHOT}/2-paketim.png`, fullPage: true });
  t('paketim mobilde taşmıyor', (await tasma(p)) <= 0);
  const btn = p.locator('[data-buy]').first();
  t('satın al düğmesi var', await btn.count() > 0);
  await btn.click(); await p.waitForTimeout(2500);
  await p.screenshot({ path: `${SHOT}/2-havale.png`, fullPage: true });
  const hv = await p.locator('main').innerText();
  t('havale bilgisi (IBAN + referans kodu) gösterildi', /IBAN/.test(hv) && /AdaCasa\d+/i.test(hv), hv.slice(0, 200));
  const ord = wp(`global $wpdb; echo json_encode($wpdb->get_row("SELECT id, ref, status, amount, currency, amount_try FROM " . ec_table('orders') . " WHERE agent_id = ${S.id} ORDER BY id DESC LIMIT 1"));`);
  console.log('siparis', ord);
  t('sipariş kaydı (TL tutar sabitlendi)', /"status":"pending"/.test(ord) && /"amount_try":"\d/.test(ord), ord);
  t('üyeye havale e-postası', /IBAN/.test(mailSon(S.email)), mailSon(S.email).slice(0, 200));
  // Yönetici "ödendi"
  const oid = JSON.parse(ord).id;
  console.log(wp(`global $wpdb; $o = $wpdb->get_row("SELECT * FROM " . ec_table('orders') . " WHERE id = ${oid}", ARRAY_A); ec_order_mark_paid($o, 'E2E', 'e2e'); echo 'odendi';`));
  t('paket tanımlandı', /Tek/.test(wp(`echo json_encode(ec_subscriptions_active(${S.id}), JSON_UNESCAPED_UNICODE);`)));
  // Yayınla
  await p.goto(BASE + `/tr/panelim/?bolum=ilanlar`); await p.waitForTimeout(800);
  await p.screenshot({ path: `${SHOT}/2-ilanlarim.png`, fullPage: true });
  await p.goto(BASE + `/tr/panelim/?bolum=ilan&id=${lid}`); await p.waitForTimeout(1200);
  t('düzenlemede tapu konumu dolu geliyor', await p.locator('input[name=pc_parcel]').inputValue() === '345');
  for (let i = 0; i < 6 && await p.locator('#wnext').isVisible(); i++) { await p.click('#wnext'); await p.waitForTimeout(500); }
  await p.click('#wpublish'); await p.waitForTimeout(2500);
  const st = wp(`echo ec_listing_row(${lid})['status'];`);
  t('paketle yayına gönderildi (sahibinden → onay bekler)', ['pending', 'published'].includes(st), st + ' / ' + await p.locator('#lmsg').innerText().catch(() => ''));
  // Yönetici onayı
  if (st === 'pending') console.log('onay:', wp(`ec_review_listing(${lid}, 'approve'); echo ec_listing_row(${lid})['status'];`));
  const url = wp(`global $wpdb; $sl = $wpdb->get_var("SELECT slug FROM " . ec_table('listing_i18n') . " WHERE listing_id = ${lid} AND lang = 'tr'"); echo ec_url_listing(${lid}, (string) $sl, 'tr');`);
  console.log('url', url);
  await p.goto(url); await p.waitForTimeout(1200);
  await p.screenshot({ path: `${SHOT}/2-ilan-sayfasi.png`, fullPage: true });
  t('ilan sayfası açıldı ve başlık doğru', (await p.title()).includes('E2E Alsancak'), await p.title());
  t('ilan sayfası taşmıyor', (await tasma(p)) <= 0);
  t('ilan sayfasında tapu konumu görünmüyor', !(await p.content()).includes('Karmi-E2E'));
  t('ilanda 3 fotoğraf', await p.locator('img[src*="uploads"], img[src*="ec-"]').count() >= 3);
  t('sahibine onay e-postası', /yayın|onay/i.test(mailSon(S.email)), mailSon(S.email).slice(0, 160));
  require('fs').writeFileSync('/tmp/e2e/ilan.json', JSON.stringify({ lid, url }));
  { const h = p.hatalar.filter(x => !/402/.test(x)); t('JS hatası yok (beklenen 402 hariç)', h.length === 0, h.join(' | ')); }
  sonuc(); await b.close();
})();
