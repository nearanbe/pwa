// 12) İlan Asistanı: fotoğraf + yazı ile ilan hazırlama, düzeltme, aidat, kapak, yayın, var olan ilanı öneriyle düzenleme,
// ilan seçici, ses kaydı (Chromium sahte mikrofon), telefon görünümü, diller. Yerelde 221 (ofis).
// Yerel sunucuda mu-plugins/zz-la-taklit.php yapay zekâ ve Whisper'ı taklit eder.
const { chromium, devices } = require('playwright');
const { BASE, SHOT, t, wp, tarayici, tasma, sonuc } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const O = kisiler.ofis;
const giris = async (p, u) => { await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200); await p.fill('input[type=email], input[name=email]', u.email); await p.fill('input[type=password]', 'Test-Sifre-' + R); await p.click('form button[type=submit]'); await p.waitForLoadState('load'); };
const PANEL = { tr: 'panelim', en: 'my-account', ru: 'kabinet', de: 'mein-konto', ar: 'hisabi' };
const git = async (p, dil = 'tr', q = '') => { await p.goto(BASE + `/${dil}/${PANEL[dil]}/?bolum=asistan${q}&r=${Date.now()}`); await p.waitForSelector('#la-app .la-comp', { timeout: 10000 }); await p.waitForTimeout(400); };
const gonder = async (p, metin) => { await p.fill('.la-input', metin); await p.keyboard.press('Enter'); };
const bekleKart = (p, kosul, sn = 15000) => p.waitForFunction(kosul, null, { timeout: sn });
const row = (id) => JSON.parse(wp(`echo json_encode(ec_listing_row(${id}));`) || 'null');
const temizle = () => wp(`global $wpdb; $p=$wpdb->prefix; foreach($wpdb->get_col("SELECT id FROM {$p}ec_listings WHERE agent_id=${O.id} AND source='asistan'") as $l){ foreach($wpdb->get_col("SELECT id FROM {$p}ec_photos WHERE listing_id=$l") as $x) ec_photo_delete($l,$x); foreach($wpdb->get_col("SELECT id FROM {$p}ec_panos WHERE listing_id=$l") as $x) ec_pano_delete($l,$x); $wpdb->delete("{$p}ec_listing_i18n",['listing_id'=>$l]); $wpdb->delete("{$p}ec_listings",['id'=>$l]); } $wpdb->query("DELETE FROM {$p}ec_tg_drafts WHERE chat_id='web:${O.id}'"); delete_transient('ec_la_ai_${O.id}_'.wp_date('Ymd')); delete_option('la_mock_delay'); delete_option('la_mock_voice'); echo 1;`);

(async () => {
  temizle();
  const { b, p } = await tarayici(false);
  let lid = 0;
  try {
    await giris(p, O);
    await git(p);
    t('sekme menüde', await p.locator('.ptabs a[href*="bolum=asistan"]').count() === 1);
    t('karşılama + örnekler', (await p.locator('.la-msg.bot').first().innerText()).includes('İlan Asistanı') && await p.locator('.la-tips').count() >= 1);
    t('kalan hak gösteriliyor', /Bugün kalan: \d+/.test(await p.locator('.la-left').innerText()));
    await p.screenshot({ path: `${SHOT}/12-bos.png` });

    // Fotoğraflar (ilan yokken)
    await p.setInputFiles('#la-app input[type=file]', ['/tmp/e2e/la1.jpg', '/tmp/e2e/la2.jpg']);
    await p.waitForFunction(() => document.querySelectorAll('.la-tmp .la-th').length === 2, null, { timeout: 15000 });
    t('2 fotoğraf bekleme şeridinde', await p.locator('.la-tmp .la-th').count() === 2);
    await p.screenshot({ path: `${SHOT}/12-foto.png` });

    // Yazıyla hazırlama (yapay zekâ 2 sn gecikmeli: bekleme göstergesi)
    wp(`update_option('la_mock_delay', 2, false); echo 1;`);
    await gonder(p, 'Girne Alsancak satılık 3+1 villa 285.000 sterlin, havuzlu, 180 m2');
    await p.waitForTimeout(400);
    t('gönderilen mesaj hemen görünüyor', (await p.locator('.la-msg.me').last().innerText()).includes('Alsancak'));
    await bekleKart(p, () => document.querySelector('.la-side .la-card'), 20000);
    wp(`delete_option('la_mock_delay'); delete_option('la_mock_voice'); echo 1;`);
    lid = +(await p.locator('.la-card').getAttribute('data-id'));
    t('kart sağ sütunda (masaüstü)', lid > 0 && await p.locator('.la-side .la-card').count() === 1);
    t('kartta fiyat', (await p.locator('.la-card .la-price').innerText()).includes('£285.000'));
    t('kartta 2 fotoğraf, şerit boşaldı', await p.locator('.la-card .la-photos .la-th').count() === 2 && await p.locator('.la-tmp').isHidden());
    t('tapu eksik uyarısı', (await p.locator('.la-card .la-warn').first().innerText()).includes('tapu'));
    t('aidat sorusu', await p.locator('.la-act button', { hasText: 'Aidat yok' }).count() === 1);
    t('yazma kutusu yeniden açık', await p.locator('.la-input').isEnabled());
    await p.screenshot({ path: `${SHOT}/12-taslak.png` });

    await p.locator('.la-act button', { hasText: 'Aidat yok' }).click();
    await p.waitForFunction(() => !document.querySelector('.la-act button') || ![...document.querySelectorAll('.la-act button')].some(x => x.textContent.includes('Aidat yok')));
    t('aidat kaydedildi', row(lid).fee_type === 'none');

    await gonder(p, 'tapu Türk koçanı');
    await p.waitForFunction(() => !document.querySelector('.la-card .la-warn') || !document.querySelector('.la-card .la-warn').textContent.includes('tapu'), null, { timeout: 15000 });
    t('düzeltme: tapu kaydedildi', row(lid).deed_type === 'turk-kocani');

    const ilkKapak = await p.locator('.la-card .la-photos img').first().getAttribute('src');
    await p.locator('.la-card .la-star').first().click();
    await p.waitForFunction((s) => document.querySelector('.la-card .la-photos img').getAttribute('src') !== s, ilkKapak);
    t('kapak değişti', true);

    await p.locator('.la-card .btn', { hasText: 'Yayınla' }).click();
    await p.waitForFunction(() => /yayında|onaya|💳/.test(document.querySelector('.la-log').innerText), null, { timeout: 15000 });
    const st = row(lid).status;
    const son = (await p.locator('.la-msg.bot').allInnerTexts()).slice(-2).join(' | ');
    t('yayın sonucu sohbette, durumla uyumlu', (st === 'published' && son.includes('yayında')) || (st === 'pending' && son.includes('onaya')) || (st === 'draft' && son.includes('💳')), st + ' / ' + son.slice(0, 120));
    await p.screenshot({ path: `${SHOT}/12-yayin.png` });

    // İlanlarım → Asistanla düzenle
    await p.goto(BASE + `/tr/panelim/?bolum=ilanlar&r=${Date.now()}`);
    const link = p.locator(`.myrow[data-id="${lid}"] a[href*="bolum=asistan"]`);
    t('İlanlarım: Asistanla düzenle bağlantısı', await link.count() === 1);
    await link.click();
    await bekleKart(p, (id) => document.querySelector('.la-card') && +document.querySelector('.la-card').dataset.id === id, 15000).catch(() => {});
    await p.waitForFunction((id) => document.querySelector('.la-card') && +document.querySelector('.la-card').dataset.id === id, lid, { timeout: 15000 });
    t('düzenleme kartı açıldı', (await p.locator('.la-card-h').innerText()).includes('Düzenlenen'));
    t('adres çubuğundan ilan no kalktı', !p.url().includes('ilan='));
    await gonder(p, 'fiyat 270.000 sterlin, otopark da var');
    await p.waitForSelector('.la-prop', { timeout: 15000 });
    const kutu = p.locator('.la-prop .la-ch');
    t('öneride fiyat ve özellik', await kutu.count() === 2 && (await p.locator('.la-prop').innerText()).includes('£285.000'), await p.locator('.la-prop').innerText());
    t('öneri kaydedilmeden fiyat aynı', +row(lid).price === 285000);
    await p.screenshot({ path: `${SHOT}/12-oneri.png` });
    await p.locator('.la-prop .la-ch', { hasText: 'özellikler' }).locator('input').uncheck();
    await p.locator('.la-prop .btn').click();
    await p.waitForFunction(() => !document.querySelector('.la-prop'));
    const r2 = row(lid);
    t('yalnız fiyat kaydedildi', +r2.price === 270000 && !String(r2.features).includes('otopark'), JSON.stringify([r2.price, r2.features]));
    await p.locator('.la-card .btn', { hasText: 'Bitti' }).click();
    await p.waitForFunction(() => !document.querySelector('.la-card'));
    t('Bitti: kart kapandı', true);

    // Sohbette ilan numarasıyla: "#ID nolu ilanın fiyatı ... oldu" → o ilan açılır, öneri gelir, yeni taslak açılmaz
    const say0 = +wp(`global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM ".ec_table("listings")." WHERE agent_id=${O.id}");`);
    await p.fill('.la-comp textarea', `#${lid} nolu ilanın fiyatı 266.000 stg oldu, düzenle`);
    await p.locator('.la-comp .la-send').click();
    await p.waitForSelector('.la-prop', { timeout: 15000 });
    t('numarayla: doğru ilan açıldı', (await p.locator('.la-card').first().innerText()).includes('#' + lid));
    t('numarayla: öneride £266.000', (await p.locator('.la-prop').innerText()).includes('£266.000'));
    t('numarayla: onaysız değişmedi', +row(lid).price === 270000);
    t('numarayla: yeni taslak açılmadı', +wp(`global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM ".ec_table("listings")." WHERE agent_id=${O.id}");`) === say0);
    await p.screenshot({ path: `${SHOT}/12-numara.png` });
    await p.locator('.la-prop .btn', { hasText: 'Seçilenleri kaydet' }).click();
    await p.waitForFunction(() => !document.querySelector('.la-prop'), null, { timeout: 10000 });
    t('numarayla: kaydedince 266.000', +row(lid).price === 266000);
    await p.fill('.la-comp textarea', '#999999999 nolu ilan fiyatı 1 sterlin');
    await p.locator('.la-comp .la-send').click();
    await p.waitForSelector('.la-toast.bad', { timeout: 10000 });
    t('başka/olmayan numara: uyarı, yazı kutuda kaldı', (await p.locator('.la-toast.bad').innerText()).includes('999999999') && (await p.inputValue('.la-comp textarea')).includes('999999999'));
    p.hatalar = p.hatalar.filter(x => !/status of 404/.test(x)); // bilerek reddedilen numara
    await p.fill('.la-comp textarea', '');
    await p.locator('.la-card .btn', { hasText: 'Bitti' }).click();
    await p.waitForFunction(() => !document.querySelector('.la-card'));

    // İlan seçici
    await p.locator('.la-top button', { hasText: 'Var olan ilanı' }).click();
    await p.waitForSelector('.la-modal .la-pick');
    await p.fill('.la-q', '#' + lid);
    await p.waitForFunction(() => document.querySelectorAll('.la-pick').length === 1, null, { timeout: 5000 });
    await p.screenshot({ path: `${SHOT}/12-secici.png` });
    await p.locator('.la-pick').click();
    await p.waitForFunction((id) => document.querySelector('.la-card') && +document.querySelector('.la-card').dataset.id === id, lid, { timeout: 10000 });
    t('seçiciden düzenleme açıldı', true);
    await p.locator('.la-card .btn', { hasText: 'Bitti' }).click();
    await p.waitForFunction(() => !document.querySelector('.la-card'));

    t('masaüstü: yatay taşma yok', (await tasma(p)) <= 0);
    t('JS hatası yok', p.hatalar.length === 0, p.hatalar.join(' | '));
  } catch (e) { t('istisna: ' + e.message, false); await p.screenshot({ path: `${SHOT}/12-hata.png` }).catch(() => {}); }
  await b.close();

  // Ses: sahte mikrofonla kayıt → yazıya → gönder → kiralık taslak → sil
  const b2 = await chromium.launch({ args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream', '--use-file-for-fake-audio-capture=/tmp/e2e/la-ses.wav'] });
  const c2 = await b2.newContext({ viewport: { width: 1280, height: 860 }, permissions: ['microphone'] });
  await c2.addCookies([{ name: 'ec_cc', value: '1', domain: 'localhost', path: '/' }]);
  const p2 = await c2.newPage(); const hata2 = [];
  p2.on('pageerror', e => hata2.push(e.message)); p2.on('dialog', d => d.accept());
  try {
    require('fs').writeFileSync('/home/user/adatest/site/wp-content/whisper.log', '');
    await giris(p2, O);
    await git(p2);
    await p2.locator('.la-comp button[title="Sesle anlat"]').click();
    await p2.waitForSelector('.la-rec:not([hidden])', { timeout: 5000 });
    t('kayıt çubuğu göründü', true);
    await p2.waitForTimeout(2200);
    await p2.screenshot({ path: `${SHOT}/12-kayit.png` });
    await p2.locator('.la-rec .btn').click();
    await p2.waitForFunction(() => document.querySelector('.la-input').value.length > 10, null, { timeout: 15000 });
    t('ses yazıya çevrilip kutuya kondu', (await p2.inputValue('.la-input')).includes('Gönyeli'));
    const wl = require('fs').readFileSync('/home/user/adatest/site/wp-content/whisper.log', 'utf8').trim().split(' ');
    t('ses sunucuya gitti, dil zorlanmadı', +wl[0] > 1000 && wl[1] === '-', wl.join(' '));
    await p2.locator('.la-send').click();
    await bekleKart(p2, () => document.querySelector('.la-card'), 15000);
    const id2 = +(await p2.locator('.la-card').getAttribute('data-id'));
    const r3 = row(id2);
    t('sesle kiralık ilan taslağı', r3 && r3.mode === 'rent' && r3.city === 'lefkosa' && +r3.rent_term === 1, JSON.stringify(r3 && [r3.mode, r3.city, r3.rent_term]));
    t('kiralıkta "kiraya dahil" seçeneği', await p2.locator('.la-act button', { hasText: 'Kiraya dahil' }).count() === 1);
    await p2.locator('.la-card button', { hasText: 'Taslağı sil' }).click();
    await p2.waitForFunction(() => !document.querySelector('.la-card'));
    t('taslak silindi', row(id2) === null);
    // kayıt iptali yazı üretmez
    await p2.locator('.la-comp button[title="Sesle anlat"]').click();
    await p2.waitForSelector('.la-rec:not([hidden])');
    await p2.waitForTimeout(800);
    await p2.locator('.la-rec .ghost').click();
    await p2.waitForTimeout(800);
    t('iptal edilen kayıt gönderilmedi', (await p2.inputValue('.la-input')) === '' && require('fs').readFileSync('/home/user/adatest/site/wp-content/whisper.log', 'utf8').trim().split('\n').length === 1);
    // Sesle ilan numarası: "#ID nolu ilanın fiyatı 272 bin sterlin oldu" → kutuya → gönder → o ilan + öneri
    const vlid = +wp(`global $wpdb; echo $wpdb->get_var("SELECT id FROM ".ec_table("listings")." WHERE agent_id=${O.id} AND source='asistan' AND status IN ('published','pending') ORDER BY id DESC LIMIT 1");`);
    const vfiyat = +row(vlid).price;
    const vsay0 = +wp(`global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM ".ec_table("listings")." WHERE agent_id=${O.id}");`);
    wp(`update_option('la_mock_voice', '${vlid} nolu ilanın fiyatı 272 bin sterlin oldu, düzenle'); echo 1;`);
    await p2.locator('.la-comp button[title="Sesle anlat"]').click();
    await p2.waitForSelector('.la-rec:not([hidden])', { timeout: 5000 });
    await p2.waitForTimeout(2000);
    await p2.locator('.la-rec .btn').click();
    await p2.waitForFunction(() => document.querySelector('.la-input').value.includes('nolu'), null, { timeout: 15000 });
    t('sesli numara: konuşma kutuya yazıldı', (await p2.inputValue('.la-input')).includes(vlid + ' nolu'));
    t('sesli numara: göndermeden önce ilan değişmedi', +row(vlid).price === vfiyat);
    await p2.locator('.la-send').click();
    await p2.waitForSelector('.la-prop', { timeout: 15000 });
    t('sesli numara: doğru ilan açıldı', (await p2.locator('.la-card').first().innerText()).includes('#' + vlid));
    t('sesli numara: öneride £272.000', (await p2.locator('.la-prop').innerText()).includes('£272.000'));
    t('sesli numara: yeni taslak açılmadı', +wp(`global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM ".ec_table("listings")." WHERE agent_id=${O.id}");`) === vsay0);
    await p2.screenshot({ path: `${SHOT}/12-ses-numara.png` });
    await p2.locator('.la-prop .btn', { hasText: 'Seçilenleri kaydet' }).click();
    await p2.waitForFunction(() => !document.querySelector('.la-prop'), null, { timeout: 10000 });
    t('sesli numara: kaydedince fiyat 272.000', +row(vlid).price === 272000);
    await p2.locator('.la-card .btn', { hasText: 'Bitti' }).click();
    wp(`delete_option('la_mock_voice'); echo 1;`);
    t('ses: JS hatası yok', hata2.length === 0, hata2.join(' | '));
  } catch (e) { t('ses istisna: ' + e.message, false); await p2.screenshot({ path: `${SHOT}/12-ses-hata.png` }).catch(() => {}); }
  await b2.close();

  // Telefon
  const { b: b3, p: p3 } = await tarayici(true);
  try {
    await giris(p3, O);
    await git(p3);
    t('telefon: taşma yok (boş)', (await tasma(p3)) <= 0);
    await p3.setInputFiles('#la-app input[type=file]', ['/tmp/e2e/la1.jpg']);
    await p3.waitForSelector('.la-tmp .la-th', { timeout: 15000 });
    await gonder(p3, 'Girne satılık daire 2+1 150.000 sterlin');
    await p3.locator('.la-send').click().catch(() => {});
    await bekleKart(p3, () => document.querySelector('.la-log .la-card'), 15000);
    t('telefon: kart sohbetin içinde', await p3.locator('.la-log .la-card').count() === 1 && await p3.locator('.la-side .la-card').count() === 0);
    t('telefon: taşma yok (kart)', (await tasma(p3)) <= 0);
    const comp = await p3.locator('.la-comp').boundingBox();
    t('telefon: yazma alanı ekranda', comp && comp.y + comp.height <= 844 + 2, JSON.stringify(comp));
    await p3.screenshot({ path: `${SHOT}/12-telefon.png`, fullPage: true });
    await p3.locator('.la-card button', { hasText: 'Taslağı sil' }).click();
    await p3.waitForFunction(() => !document.querySelector('.la-card'));
    t('telefon: JS hatası yok', p3.hatalar.length === 0, p3.hatalar.join(' | '));
    // Diller
    for (const [dil, kelime] of [['en', 'Describe'], ['ru', 'Опишите'], ['de', 'beschreiben'], ['ar', 'صف']]) {
      await git(p3, dil);
      const ph = await p3.getAttribute('.la-input', 'placeholder');
      t(`${dil}: yer tutucu çevrilmiş`, ph.includes(kelime), ph);
      t(`${dil}: taşma yok`, (await tasma(p3)) <= 0);
    }
    await p3.screenshot({ path: `${SHOT}/12-arapca.png` });
  } catch (e) { t('telefon istisna: ' + e.message, false); await p3.screenshot({ path: `${SHOT}/12-tel-hata.png` }).catch(() => {}); }
  await b3.close();
  temizle();
  sonuc();
})();
