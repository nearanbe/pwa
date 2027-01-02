// Telefonda ilan formunun başındaki fotoğraf kartı, İlan Asistanı'nın yazılı düğmeleri, site asistanında fotoğraf yükleme
// ve sesli mesaj: anlaşılır, cevap YAZILI gelir, hiçbir şey sesli okunmaz. Üye: /tmp/e2e/kisiler.json (ofis).
const { chromium, devices } = require('playwright');
const { BASE, SHOT, t, wp, tasma, sonuc } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json')); const O = kisiler.ofis;
// Bölümler ayrı süreçlerde aynı anda çalışabilir: node 17-foto-ses.js form|sohbet (parametresiz: hepsi)
const BOL = process.argv[2] || 'form,sohbet'; const var_ = x => BOL.includes(x);
const F = n => `/tmp/e2e/foto${n}.jpg`;
const temizle = () => wp(`global $wpdb; $p=$wpdb->prefix; foreach($wpdb->get_col("SELECT id FROM {$p}ec_listings WHERE agent_id=${O.id} AND source='asistan'") as $l){ foreach($wpdb->get_col("SELECT id FROM {$p}ec_photos WHERE listing_id=$l") as $x) ec_photo_delete($l,$x); foreach($wpdb->get_col("SELECT id FROM {$p}ec_panos WHERE listing_id=$l") as $x) ec_pano_delete($l,$x); $wpdb->delete("{$p}ec_listing_i18n",['listing_id'=>$l]); $wpdb->delete("{$p}ec_listings",['id'=>$l]); } $wpdb->query("DELETE FROM {$p}ec_tg_drafts WHERE chat_id='web:${O.id}'"); delete_transient('ec_la_ai_${O.id}_'.wp_date('Ymd')); delete_option('la_mock_delay'); delete_option('la_mock_voice'); echo 1;`);
(async () => {
  if (var_('sohbet')) temizle();
  const b = await chromium.launch({ args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream', '--use-file-for-fake-audio-capture=/tmp/e2e/la-ses.wav'] });
  const c = await b.newContext({ ...devices['Pixel 7'], permissions: ['microphone'] });
  await c.addCookies(['ec_cc', 'ec_consent'].map(name => ({ name, value: '1', domain: 'localhost', path: '/' })).concat({ name: 'ac_consent', value: 'a1m1', domain: 'localhost', path: '/' }));
  await c.addInitScript(() => { window.__okunan = 0; if (window.speechSynthesis) speechSynthesis.speak = () => { window.__okunan++; }; });
  const p = await c.newPage(); p.setDefaultTimeout(12000); const hata = []; p.on('pageerror', e => hata.push(e.message)); p.on('dialog', d => d.accept());
  const okunan = () => p.evaluate(() => window.__okunan);
  const ekranda = async (sel, alt) => { const k = await p.locator(sel).first().boundingBox(); return !!k && k.y >= 0 && k.y + k.height <= alt; };
  try {
    await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200);
    await p.fill('input[type=email], input[name=email]', O.email); await p.fill('input[type=password]', 'Test-Sifre-' + R);
    await p.click('form button[type=submit]'); await p.waitForLoadState('load');

    // 1) Form
    if (var_('form')) {
    await p.goto(BASE + '/tr/panelim/?bolum=ilan'); await p.waitForTimeout(800);
    const cubuk = (await p.locator('.tekbar').boundingBox()).y;
    t('form: Galeriden seç ilk ekranda', await ekranda('.fhbtn label >> nth=0', cubuk));
    t('form: Fotoğraf çek ilk ekranda', await ekranda('.fhbtn label >> nth=1', cubuk));
    await p.screenshot({ path: `${SHOT}/17-form.png` });
    const [sec] = await Promise.all([p.waitForEvent('filechooser'), p.locator('.fhbtn label').first().click()]);
    t('form: galeri çoklu seçim açar', sec.isMultiple());
    await sec.setFiles([F(1), F(2)]);
    await p.waitForFunction(() => document.querySelectorAll('#fhkucuk img').length === 2);
    const [kam] = await Promise.all([p.waitForEvent('filechooser'), p.locator('.fhbtn label').nth(1).click()]);
    t('form: kamera düğmesi arka kamerayı ister', await p.locator('#fhizli .photocam').getAttribute('capture') === 'environment');
    await kam.setFiles(F(3));
    await p.waitForFunction(() => document.querySelectorAll('#fhkucuk img').length === 3 && document.querySelectorAll('#photos li').length === 3);
    t('form: sayı ve küçük resimler', await p.locator('#fhsay').innerText() === '3');
    t('form: sırada bilgisi görünür', (await p.locator('#fhmsg').innerText()).length > 10, await p.locator('#fhmsg').innerText());
    await p.setInputFiles('#photofiles', { name: 'IMG.heic', mimeType: 'image/heic', buffer: Buffer.from('x') });
    t('form: HEIC için açıklama', /JPEG/.test(await p.locator('#fhmsg').innerText()));
    await p.screenshot({ path: `${SHOT}/17-form-dolu.png` });
    t('form: taşma yok', (await tasma(p)) <= 0);
    await p.click('#fhgit'); await p.waitForTimeout(500);
    t('form: sırala bağlantısı bölüme iner', await p.evaluate(() => { const y = document.querySelector('#fotobolum').getBoundingClientRect().top; return y > -20 && y < 300; }));
    // Kayıt: sıradaki fotoğraflar taslağa yüklenir
    await p.check('input[name=mode][value=sale]', { force: true }).catch(() => {});
    await p.fill('[name=price]', '123000'); await p.fill('[name=title_tr]', 'E2E foto kartı'); await p.selectOption('[name=city]', 'girne');
    await p.click('#wdraft');
    let n = 0, lid = 0; for (let i = 0; i < 20 && n < 3; i++) { await p.waitForTimeout(500); lid = lid || +wp(`global $wpdb; echo (int)$wpdb->get_var("SELECT id FROM ".ec_table('listings')." WHERE agent_id=${O.id} AND price=123000 ORDER BY id DESC LIMIT 1");`); n = lid ? +wp(`echo count(ec_listings_present([ec_listing_row(${lid})],'tr',true)[0]['photos']);`) : 0; }
    t('form: 3 fotoğraf taslağa kaydedildi', n === 3, `${lid}: ${n}`);
    if (lid) { await p.goto(`${BASE}/tr/panelim/?bolum=ilan&ilan=${lid}`); await p.waitForTimeout(800);
      wp(`global $wpdb; foreach($wpdb->get_col('SELECT id FROM '.ec_table('photos').' WHERE listing_id=${lid}') as $x) ec_photo_delete(${lid},(int)$x); $wpdb->delete(ec_table('listings'),['id'=>${lid}]); echo 1;`); }
    }

    // 2) İlan Asistanı
    if (var_('sohbet')) {
    await p.goto(BASE + '/tr/panelim/?bolum=asistan'); await p.waitForSelector('.la-comp');
    const ad = await p.locator('.la-tool .la-ic-l').allInnerTexts();
    t('asistan: üç yazılı düğme', ad.join('|') === 'Fotoğraf ekle|Fotoğraf çek|Sesle anlat', ad.join('|'));
    t('asistan: düğmeler ilk ekranda', await ekranda('.la-tool', p.viewportSize().height));
    await p.screenshot({ path: `${SHOT}/17-asistan.png` });
    const [k2] = await Promise.all([p.waitForEvent('filechooser'), p.locator('.la-tool').nth(1).click()]);
    await k2.setFiles('/tmp/e2e/la1.jpg');
    await p.waitForSelector('.la-tmp .la-th'); t('asistan: çekilen fotoğraf eklendi', true);
    await p.locator('.la-tool').nth(2).click(); await p.waitForSelector('.la-rec:not([hidden])'); await p.waitForTimeout(2000); await p.locator('.la-rec .btn').click();
    await p.waitForFunction(() => [...document.querySelectorAll('.la-msg.me')].some(e => e.textContent.includes('Gönyeli')));
    t('asistan: sesli mesaj kendiliğinden gönderildi', await p.inputValue('.la-input') === '');
    await p.waitForSelector('.la-card', { timeout: 20000 });
    t('asistan: yazılı ilan önizlemesi geldi', true); t('asistan: hiçbir şey sesli okunmadı', await okunan() === 0);
    await p.locator('.la-card button', { hasText: 'Taslağı sil' }).click(); await p.waitForFunction(() => !document.querySelector('.la-card'));

    // 3) Sitedeki sohbet asistanı (yapay zekâ yanıtı taklit)
    let ilan = null; const soru = [];
    await p.route(u => /\/assistant(\?|$)/.test(u.href) && !/\/me\//.test(u.href), r => { soru.push(r.request().postDataJSON().messages.pop().content); r.fulfill({ json: { reply: 'Gönyeli’de 3 kiralık daire var.', cards: [], listing: ilan } }); });
    await p.goto(BASE + '/tr/satilik/'); await p.waitForSelector('.eca-btn');
    await p.evaluate(() => sessionStorage.setItem('ec_asistan_v1', JSON.stringify({ msgs: [], ses: 1 }))); await p.reload(); // eskiden "sesli yanıt" açık kalmış üye
    await p.evaluate(() => window.ecAsistanAc('')); await p.waitForSelector('.eca-mic');
    t('site asistanı: hoparlör düğmesi yok', await p.locator('.eca-spb').count() === 0);
    await p.locator('.eca-mic').click(); await p.waitForTimeout(2200); await p.locator('.eca-mic').click();
    await p.waitForFunction(() => [...document.querySelectorAll('.eca-m.a')].some(e => e.textContent.includes('3 kiralık')));
    t('site asistanı: ses anlaşıldı', /Gönyeli/.test(soru[0] || ''), soru[0]);
    t('site asistanı: cevap yazılı, okunmadı', await okunan() === 0);
    ilan = 'Girne satılık daire 2+1 150.000 sterlin';
    await p.fill('.eca-in textarea', 'ilan eklemek istiyorum'); await p.locator('.eca-in button[type=submit]').click();
    await p.waitForSelector('.eca-foto', { timeout: 25000 });
    const [k3] = await Promise.all([p.waitForEvent('filechooser'), p.locator('.eca-foto').click()]);
    await k3.setFiles([F(1), F(2)]);
    await p.waitForFunction(() => [...document.querySelectorAll('.eca-m.a')].some(e => /2 fotoğraf eklendi/.test(e.textContent)), null, { timeout: 20000 });
    await p.screenshot({ path: `${SHOT}/17-site-asistani.png` });
    const s3 = wp(`$d=ec_la_session(ec_agent(${O.id})); echo $d&&$d['listing_id'] ? count(ec_listings_present([ec_listing_row((int)$d['listing_id'])],'tr',true)[0]['photos']) : -1;`);
    t('site asistanı: 2 fotoğraf taslakta', +s3 === 2, s3); t('site asistanı: hiçbir şey okunmadı', await okunan() === 0);
    temizle();
    }

    // 4) Ana sayfadaki sesli arama: yazılı cevap, sonra sonuç sayfası
    if (var_('form')) {
    await p.route('**/voice-search*', r => r.fulfill({ json: { text: 'Girne kiralık', say: '5 ilan buldum.', url: BASE + '/tr/kiralik/' } }));
    await p.goto(BASE + '/tr/'); const mk = p.locator('[data-ai-search] .aimic').first(); await mk.scrollIntoViewIfNeeded(); await mk.click(); await p.waitForTimeout(1500);
    if (await mk.evaluate(e => e.classList.contains('rec'))) await mk.click();
    await p.waitForFunction(() => /5 ilan buldum/.test(document.querySelector('[data-ai-search] .aimsg').textContent)); t('sesli arama: cevap yazılı', await okunan() === 0);
    await p.waitForURL('**/tr/kiralik/**'); t('sesli arama: sonuçlara gitti', true);

    for (const d of ['en', 'ru', 'de', 'ar']) {
      const u = wp(`echo add_query_arg('bolum','ilan',ec_url_section('panel','${d}'));`).split('\n').pop();
      await p.goto(u); await p.waitForTimeout(400); const cb = (await p.locator('.tekbar').boundingBox()).y;
      t(`${d}: fotoğraf düğmeleri ilk ekranda, taşma yok`, await ekranda('.fhbtn label >> nth=0', cb) && (await tasma(p)) <= 0);
      await p.goto(u.replace('bolum=ilan', 'bolum=asistan')); await p.waitForSelector('.la-comp');
      t(`${d}: asistan düğmeleri, taşma yok`, await p.locator('.la-tool .la-ic-l:visible').count() === 3 && (await tasma(p)) <= 0);
      await p.screenshot({ path: `${SHOT}/17-asistan-${d}.png` });
    }
    }
    t('JS hatası yok', hata.length === 0, hata.join(' | '));
  } catch (e) { t('istisna: ' + e.message, false); await p.screenshot({ path: `${SHOT}/17-hata-${BOL}.png` }).catch(() => {}); }
  await b.close(); if (var_('sohbet')) temizle(); sonuc();
})();
