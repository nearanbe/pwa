// 13) Tanıtım öncesi tam senaryo (18.12): iki emlak ofisi kaydolur → onay → kurucu üye (Premium 12 ay)
//   Ofis A: satılık daire (sihirbaz + 3 foto) → doğrudan yayın → ilan sayfası, arama, talep formu
//   Ofis B: uzun dönem kiralık villa + günlük kiralık villa → AdaBook aç → misafir rezervasyonu → onay → kapora ödendi → takvim dolu
//   Ofis B: Mülk Yönetimi → 3 daire (toplu yükleme) → kira ödendi / gecikti → aylık özet
const { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc, kurucuTara } = require('./ortak');
const R = Date.now().toString().slice(-6);
const q = (sql) => JSON.parse(wp(`global $wpdb; echo json_encode($wpdb->get_results("${sql}"), JSON_UNESCAPED_UNICODE);`) || '[]');
const ofisler = {
  A: { email: `senaryo-a-${R}@senaryo.test`, ad: `Senaryo Emlak A ${R}`, sifre: 'Test-Sifre-' + R },
  B: { email: `senaryo-b-${R}@senaryo.test`, ad: `Senaryo Emlak B ${R}`, sifre: 'Test-Sifre-' + R },
};
const gun = (n) => { const d = new Date(Date.now() + n * 864e5); return d.toISOString().slice(0, 10); };

async function kayit(p, k) {
  await p.goto(BASE + '/tr/kayit/?tur=ofis'); await p.waitForTimeout(3500);
  await p.check('#regform input[name=kind][value=ofis]');
  await p.fill('#regform input[name=name]', k.ad);
  await p.fill('#regform input[name=contact_person]', 'Ayşe Test').catch(() => {});
  await p.fill('#regform input[name=email]', k.email);
  await p.fill('#regform input[name=phone]', '+90 533 222 ' + R.slice(0, 2) + ' ' + R.slice(2, 4));
  await p.selectOption('#regform select[name=city]', 'girne').catch(() => {});
  await p.fill('#regform input[name=password]', k.sifre);
  await p.check('#regform input[name=consent]');
  await p.click('#regform button[type=submit]'); await p.waitForLoadState('load');
  t(`${k.ad}: kayıt formu hatasız`, !(await p.locator('.errmsg').count()), await p.locator('.errmsg').innerText().catch(() => ''));
  const m = mailSon(k.email);
  const link = (m.match(/https?:\/\/\S*(dogrula|verify|token)\S*/) || [])[0];
  t(`${k.ad}: doğrulama e-postası`, !!link, m.slice(0, 200));
  if (link) await p.goto(link.replace(/[>)"\]]+$/, ''));
  k.id = parseInt(wp(`global $wpdb; echo (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('agents') . ' WHERE email = %s', '${k.email}'));`));
  const st = wp(`ec_review_agent(${k.id}, 'approve'); echo ec_agent(${k.id})['status'];`); kurucuTara([k.id]);
  t(`${k.ad}: yönetici onayı → aktif`, /active/.test(st), st);
  t(`${k.ad}: ilk 100 firma → Premium 12 ay ücretsiz (rozet yok)`, wp(`echo ec_launch_member(${k.id}) && !ec_is_kurucu(${k.id}) ? 'e' : 'h';`) === 'e');
  t(`${k.ad}: onay e-postası gitti`, /Hesabınız onaylandı/.test(require('fs').readFileSync(require('./ortak').MAIL, 'utf8').split('=== ').filter(x => x.includes('TO: ' + k.email + '\n')).join('')));
  await p.context().clearCookies(); await p.context().addCookies(['ec_cc', 'ec_consent'].map(n => ({ name: n, value: '1', domain: 'localhost', path: '/' })).concat([{ name: 'ac_consent', value: 'a1m1', domain: 'localhost', path: '/' }]));
}
async function giris(p, k) {
  await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200);
  await p.fill('input[type=email], input[name=email]', k.email); await p.fill('input[type=password]', k.sifre);
  await p.click('form button[type=submit]'); await p.waitForLoadState('load');
  t(`${k.ad}: giriş → panel`, /panelim/.test(p.url()), p.url());
}
// İlan sihirbazı: o = { mode, sub, price, m2, rooms, city, district, title, desc, extra(p) }
async function ilanVer(p, k, o) {
  await p.goto(BASE + '/tr/panelim/?bolum=ilan'); await p.waitForTimeout(900);
  await p.check(`input[name=mode][value=${o.mode}]`, { force: true }); await p.waitForTimeout(250);
  await p.selectOption('select[name=ptype]', 'konut').catch(() => p.selectOption('select[name=ptype]', { index: 1 })); await p.waitForTimeout(250);
  await p.selectOption('select[name=subtype]', o.sub).catch(async () => { console.log('alt tür seçenekleri:', await p.locator('select[name=subtype] option').allInnerTexts()); });
  await p.fill('input[name=price]', o.price); await p.fill('input[name=area_m2]', o.m2);
  await p.selectOption('select[name=rooms]', o.rooms).catch(() => {}); await p.fill('input[name=baths]', '2').catch(() => {});
  const msgs = [];
  for (let i = 0; i < 8; i++) {
    const step = await p.locator('.wstep.on').getAttribute('data-step');
    if (step === 'location') { await p.selectOption('select[name=city]', o.city); await p.fill('input[name=district]', o.district); }
    if (step === 'details' && o.extra) await o.extra(p);
    if (step === 'text') { await p.fill('input[name=title_tr]', o.title); await p.fill('textarea[name=desc_tr]', o.desc); }
    if (step === 'photos') {
      await p.setInputFiles('#photofiles', ['/tmp/e2e/foto1.jpg', '/tmp/e2e/foto2.jpg', '/tmp/e2e/foto3.jpg']);
      await p.waitForFunction(() => document.querySelectorAll('#photos li').length >= 3 && !document.querySelector('#photos li.up, #photos .uploading'), null, { timeout: 60000 }).catch(() => {});
      await p.waitForTimeout(1200);
      t(`${o.title}: 3 foto yüklendi`, await p.locator('#photos li').count() >= 3);
    }
    if (!(await p.locator('#wnext').isVisible())) break;
    await p.click('#wnext');
    await p.waitForFunction((st) => document.querySelector('.wstep.on').dataset.step !== st || (document.querySelector('#lmsg').innerText || '').trim(), step, { timeout: 15000 }).catch(() => {}); await p.waitForTimeout(200);
    const m = (await p.locator('#lmsg').innerText().catch(() => '')).trim();
    if (m && (await p.locator('.wstep.on').getAttribute('data-step')) === step) { msgs.push(step + ': ' + m); if (msgs.length > 3) break; }
  }
  if (msgs.length) console.log('  sihirbaz uyarıları:', msgs.join(' | '));
  await p.screenshot({ path: `${SHOT}/13-${o.mode}-${o.sub}-onizleme.png`, fullPage: true });
  await p.click('#wpublish'); await p.waitForTimeout(2500);
  const lmsg = await p.locator('#lmsg').innerText().catch(() => '');
  const lid = parseInt(wp(`global $wpdb; echo (int) $wpdb->get_var("SELECT id FROM " . ec_table('listings') . " WHERE agent_id = ${k.id} ORDER BY id DESC LIMIT 1");`));
  const row = JSON.parse(wp(`echo json_encode(ec_listing_row(${lid}));`));
  t(`${o.title}: lansman ofisi → doğrudan yayında`, row && row.status === 'published', (row && row.status) + ' / ' + lmsg);
  t(`${o.title}: tür/alt tür/fiyat doğru`, row && row.mode === o.mode && row.subtype === o.sub && +row.price === +o.price.replace(/\./g, ''), row && [row.mode, row.subtype, row.price].join(' '));
  const url = wp(`global $wpdb; $sl = $wpdb->get_var("SELECT slug FROM " . ec_table('listing_i18n') . " WHERE listing_id = ${lid} AND lang = 'tr'"); echo ec_url_listing(${lid}, (string) $sl, 'tr');`);
  return { lid, url, row };
}
async function ilanSayfasi(p, L, ad) {
  await p.goto(L.url); await p.waitForTimeout(1200);
  await p.screenshot({ path: `${SHOT}/13-sayfa-${L.lid}.png`, fullPage: true });
  const html = await p.content();
  t(`${ad}: ilan sayfası açıldı (H1 başlık)`, (await p.locator('h1').innerText()).length > 5);
  t(`${ad}: tek H1`, await p.locator('h1').count() === 1, await p.locator('h1').count());
  t(`${ad}: JSON-LD geçerli`, (await p.locator('script[type="application/ld+json"]').allTextContents()).every(s => { try { JSON.parse(s); return true; } catch (e) { return false; } }));
  t(`${ad}: canonical + 5 dil hreflang`, /rel="canonical"/.test(html) && (html.match(/hreflang=/g) || []).length >= 5);
  t(`${ad}: mobilde yatay taşma yok`, (await tasma(p)) <= 0, await tasma(p));
  t(`${ad}: fotoğraflar görünüyor`, await p.locator('main img').count() >= 3);
}

(async () => {
  const { b, p } = await tarayici(true);
  // 1) iki ofis
  await kayit(p, ofisler.A); await kayit(p, ofisler.B);
  // 2) Ofis A: satılık daire
  await giris(p, ofisler.A);
  const A1 = await ilanVer(p, ofisler.A, { mode: 'sale', sub: 'daire', price: '165.000', m2: '105', rooms: '2+1', city: 'girne', district: 'Alsancak', title: `Senaryo Alsancak satılık 2+1 daire ${R}`, desc: 'Alsancak merkezde, denize 600 metre, havuzlu sitede 2+1 daire. Eşyasız, kapalı otopark, asansör. Okul ve markete yürüme mesafesinde. Tapu hazır, KDV ödenmiş.',
    extra: async (p) => { await p.check('input[name=deed_type]', { force: true }).catch(() => {}); await p.locator('label.chip:visible').nth(0).click().catch(() => {}); } });
  await ilanSayfasi(p, A1, 'Satılık daire');
  // aramada görünüyor mu
  await p.goto(BASE + '/tr/satilik/girne/'); await p.waitForTimeout(800);
  t('satılık daire Girne listesinde', (await p.content()).includes(`/${A1.lid}`) || (await p.locator('body').innerText()).includes(`${R}`));
  await p.context().clearCookies(); await p.context().addCookies(['ec_cc', 'ec_consent'].map(n => ({ name: n, value: '1', domain: 'localhost', path: '/' })).concat([{ name: 'ac_consent', value: 'a1m1', domain: 'localhost', path: '/' }]));
  // ziyaretçi talep formu
  await p.goto(A1.url); await p.waitForTimeout(3500);
  const lf = p.locator('#iletisim form').first();
  if (await lf.count()) {
    await lf.locator('input[name=name]').fill('Mehmet Alıcı');
    await lf.locator('input[name=phone]').fill('+90 533 444 55 66').catch(() => {});
    await lf.locator('input[name=email]').fill(`alici-${R}@senaryo.test`).catch(() => {});
    await lf.locator('textarea[name=message]').fill('Merhaba, daireyi bu hafta görebilir miyiz?').catch(() => {});
    await lf.locator('input[name=consent]').check().catch(() => {});
    await lf.locator('button[type=submit]').click(); await p.waitForTimeout(2500);
    const lead = q(`SELECT id, listing_id, name FROM wp_ec_leads WHERE listing_id = ${A1.lid} ORDER BY id DESC LIMIT 1`);
    t('ziyaretçi talebi kaydedildi', lead.length === 1, JSON.stringify(lead));
    t('ofis A talep e-postası aldı', /Mehmet Alıcı/.test(mailSon(ofisler.A.email)), mailSon(ofisler.A.email).slice(0, 160));
  } else t('ilan sayfasında iletişim formu var', false);

  // 3) Ofis B: kiralık villa + günlük villa
  await giris(p, ofisler.B);
  const B1 = await ilanVer(p, ofisler.B, { mode: 'rent', sub: 'villa', price: '1.800', m2: '220', rooms: '4+1', city: 'girne', district: 'Çatalköy', title: `Senaryo Çatalköy kiralık 4+1 villa ${R}`, desc: 'Çatalköy\'de özel havuzlu, bahçeli 4+1 villa. Eşyalı, dağ ve deniz manzaralı, sessiz bir sokakta. Uzun dönem kiralık; 1 depozito, 6 aylık peşin ödeme.',
    extra: async (p) => { await p.locator('.rentbox.rent-only label.segbtn').first().click(); await p.selectOption('select[name=deposit_months]', { index: 2 }); await p.selectOption('select[name=commission]', { index: 1 }); await p.selectOption('select[name=furnished]', '1'); } });
  await ilanSayfasi(p, B1, 'Kiralık villa');
  const B2 = await ilanVer(p, ofisler.B, { mode: 'daily', sub: 'villa', price: '180', m2: '200', rooms: '3+1', city: 'girne', district: 'Karşıyaka', title: `Senaryo Karşıyaka günlük kiralık 3+1 villa ${R}`, desc: 'Karşıyaka\'da denize 300 metre, özel havuzlu 3+1 tatil villası. 6 kişilik, klimalı, Wi-Fi, barbekü. En az 3 gece; havuz haftada iki kez temizlenir.',
    extra: async (p) => { const o = p.locator('.staybox label.segbtn'); console.log('  en az gece seçenekleri:', (await o.allInnerTexts()).join(' / ')); await o.filter({ hasText: '3' }).first().click(); await p.selectOption('select[name=furnished]', '1'); } });
  await ilanSayfasi(p, B2, 'Günlük villa');

  // 4) AdaBook: rezervasyonu aç
  await p.goto(BASE + `/tr/panelim/?bolum=rezervasyon#l${B2.lid}`); await p.waitForTimeout(1500);
  await p.screenshot({ path: `${SHOT}/13-adabook-ayar.png`, fullPage: true });
  const box = p.locator(`#l${B2.lid}`);
  t('AdaBook: günlük villa ayar kutusu var', await box.count() === 1);
  await box.evaluate(d => d.open = true);
  await box.locator('input[name=enabled]').check();
  await box.locator('input[name=max_guests]').fill('6');
  await box.locator('input[name=cleaning_fee]').fill('40');
  await box.locator('textarea[name=pay_info]').fill('Kapora havale: Senaryo Emlak B, IBAN TR00 0000 0000 0000 0000 0000 00');
  await box.locator('button[type=submit]').click(); await p.waitForTimeout(1800);
  t('AdaBook: kaydedildi ve açık', /Kaydedildi|kaydedildi/.test(await box.locator('.formmsg').innerText()) && await box.locator('.sychip.confirmed').count() === 1, await box.locator('.formmsg').innerText());
  await p.context().clearCookies(); await p.context().addCookies(['ec_cc', 'ec_consent'].map(n => ({ name: n, value: '1', domain: 'localhost', path: '/' })).concat([{ name: 'ac_consent', value: 'a1m1', domain: 'localhost', path: '/' }]));
  // misafir rezervasyonu (ilan sayfası)
  await p.goto(B2.url); await p.waitForTimeout(3500);
  t('ilan sayfasında rezervasyon kutusu', await p.locator('#rezervasyon .stform').count() === 1);
  t('ilan sayfasında müsaitlik takvimi', await p.locator('#musaitlik').count() === 1);
  const f = p.locator('#rezervasyon .stform');
  await f.locator('input[name=in]').fill(gun(20)); await f.locator('input[name=in]').dispatchEvent('change');
  await f.locator('input[name=out]').fill(gun(24)); await f.locator('input[name=out]').dispatchEvent('change');
  await f.locator('select[name=guests], input[name=guests]').first().selectOption('4').catch(async () => { await f.locator('input[name=guests]').fill('4'); });
  await f.locator('input[name=in]').dispatchEvent('change'); await p.waitForTimeout(1500);
  const qt = await p.locator('#rezervasyon .stquote').innerText();
  t('fiyat hesabı: 4 gece × £180 + £40 temizlik = £760', /760/.test(qt), qt);
  await f.locator('button[type=submit]').click(); await p.waitForTimeout(400);
  await f.locator('input[name=name]').fill('Anna Müller');
  await f.locator('input[name=email]').fill(`anna-${R}@senaryo.test`);
  await f.locator('input[name=phone]').fill('+49 151 1234567');
  await f.locator('input[name=consent]').check();
  await p.waitForTimeout(3000);
  await f.locator('button[type=submit]').click(); await p.waitForTimeout(2500);
  await p.screenshot({ path: `${SHOT}/13-rezervasyon-talep.png`, fullPage: true });
  const ok = await p.locator('#rezervasyon').innerText();
  t('rezervasyon talebi gönderildi', /✔/.test(ok), ok.slice(0, 200));
  const stay = q(`SELECT id, ref, status, total, nights FROM wp_ec_stays WHERE listing_id = ${B2.lid} ORDER BY id DESC LIMIT 1`)[0];
  t('rezervasyon kaydı (beklemede, 4 gece, £760)', stay && stay.status === 'pending' && +stay.nights === 4 && +stay.total === 760, JSON.stringify(stay));
  t('misafire talep e-postası', /Anna|rezervasyon|booking|Buchung/i.test(mailSon(`anna-${R}@senaryo.test`)));
  t('ofis B talep e-postası', new RegExp(stay ? stay.ref : 'xx').test(mailSon(ofisler.B.email)), mailSon(ofisler.B.email).slice(0, 160));
  // ofis B onaylar → kapora ödendi
  await giris(p, ofisler.B);
  await p.goto(BASE + `/tr/panelim/?bolum=rezervasyon`); await p.waitForTimeout(1500);
  await p.screenshot({ path: `${SHOT}/13-adabook-talepler.png`, fullPage: true });
  await p.locator('.sya button.btn', { hasText: /Onayla/ }).first().click(); await p.waitForTimeout(2000);
  t('rezervasyon onaylandı', q(`SELECT status FROM wp_ec_stays WHERE id = ${stay.id}`)[0].status === 'approved');
  t('misafire onay + kapora e-postası (IBAN bilgisi)', /IBAN/.test(mailSon(`anna-${R}@senaryo.test`)), mailSon(`anna-${R}@senaryo.test`).slice(0, 200));
  await p.locator('.sya button.btn').first().click(); await p.waitForTimeout(2000);
  t('kapora ödendi → kesinleşti', q(`SELECT status FROM wp_ec_stays WHERE id = ${stay.id}`)[0].status === 'confirmed');
  await p.goto(B2.url); await p.waitForTimeout(1200);
  const busy = await p.locator(`#musaitlik span[data-d="${gun(21)}"]`).getAttribute('class').catch(() => '');
  t('takvimde rezervasyon günleri dolu', !/free/.test(busy || 'free'), busy);
  // aynı tarihe ikinci talep reddedilmeli
  const dup = wp(`$r = ec_stay_create(${B2.lid}, ['in' => '${gun(21)}', 'out' => '${gun(23)}', 'guests' => 2, 'name' => 'Çakışma', 'email' => 'c@example.com', 'phone' => '+905330000000', 'consent' => 1, 'lang' => 'tr']); echo is_wp_error($r) ? 'HATA ' . $r->get_error_message() : 'OK';`);
  t('dolu tarihe ikinci talep alınmaz', /HATA/.test(dup), dup);

  // 5) Mülk Yönetimi: 3 daire
  await p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#yukle`); await p.waitForTimeout(1400);
  const tsv = `Ad\tKod\tSite\tBölge\tAdres\tAidat\tPara birimi\tEv sahibi\tEv sahibi tel\tKiracı\tKiracı tel\tKira\tÖdeme günü\tBaşlangıç\tBitiş\tDepozito\tDil\tTür
Senaryo Palm D1 ${R}\tD1\tPalm Residence\tGirne\t\t35\tGBP\tKemal Bey\t05331112233\tJohn Brown\t+447700900111\t600\t5\t01.12.2026\t30.11.2027\t1200\ten\tuzun
Senaryo Palm D2 ${R}\tD2\tPalm Residence\tGirne\t\t35\tGBP\tKemal Bey\t05331112233\tOlga Ivanova\t+79001234567\t650\t1\t01.12.2026\t30.11.2027\t1300\tru\tuzun
Senaryo Palm D3 ${R}\tD3\tPalm Residence\tGirne\t\t35\tGBP\tKemal Bey\t05331112233\tAli Veli\t05339998877\t550\t10\t01.12.2026\t30.11.2027\t1100\ttr\tuzun`;
  await p.fill('textarea.pm-paste', tsv); await p.locator('textarea.pm-paste').dispatchEvent('input'); await p.waitForTimeout(700);
  await p.screenshot({ path: `${SHOT}/13-pm-yukle.png`, fullPage: true });
  await p.locator('.pm-view button.btn').last().click(); await p.waitForTimeout(3500);
  const props = q(`SELECT id, name FROM wp_ec_pm_props WHERE account_id = ${ofisler.B.id} ORDER BY id`);
  t('Mülk Yönetimi: 3 daire eklendi', props.length === 3, JSON.stringify(props));
  const ch = q(`SELECT c.id, c.prop_id, c.kind, c.period, c.amount, c.paid FROM wp_ec_pm_charges c JOIN wp_ec_pm_props pp ON pp.id = c.prop_id WHERE pp.account_id = ${ofisler.B.id} AND c.kind = 'rent' ORDER BY c.prop_id`);
  t('3 kira tahakkuku (Aralık)', ch.length >= 3, ch.length);
  // D1 kirası ödendi (panelden)
  await p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#p${props[0].id}`); await p.waitForTimeout(1500);
  await p.locator('.pm-tabs button').nth(2).click(); await p.waitForTimeout(600);
  await p.locator('.pm-tbody button', { hasText: '✏️' }).first().click(); await p.waitForTimeout(600);
  const cf = p.locator('form.pm-form').last();
  await cf.locator('input[name=paid]').fill('600'); await cf.locator('button[type=submit]').click(); await p.waitForTimeout(1800);
  t('D1 kirası ödendi', +q(`SELECT COUNT(*) n FROM wp_ec_pm_charges WHERE prop_id = ${props[0].id} AND kind = 'rent' AND paid >= amount`)[0].n >= 1);
  // D3 (ödeme günü 10, bugün 18) gecikti görünmeli
  await p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}`); await p.waitForTimeout(1500);
  await p.screenshot({ path: `${SHOT}/13-pm-pano.png`, fullPage: true });
  const pano = await p.locator('main').innerText();
  t('panoda geciken kira görünüyor', /gecik/i.test(pano), pano.slice(0, 300));
  t('Mülk Yönetimi mobilde taşmıyor', (await tasma(p)) <= 0);
  t('tüm senaryoda JS hatası yok', p.hatalar.length === 0, p.hatalar.slice(0, 5).join(' | '));
  require('fs').writeFileSync('/tmp/e2e/senaryo.json', JSON.stringify({ R, ofisler, A1, B1, B2, stay }));
  sonuc(); await b.close();
})().catch(e => { console.log('BETİK HATASI:', e.message); sonuc(); process.exit(1); });
