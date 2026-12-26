// 4) Ofis: onay bekliyor → yönetici onayı → kurucu Premium → ilan (paket kapısı yok) → proje (stok yapıştırma, ödeme planı) → yayın → proje sayfası
const { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc, MAIL, kurucuTara } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const O = kisiler.ofis;
(async () => {
  const { b, p } = await tarayici(false);
  const giris = async () => { await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200); await p.fill('input[type=email], input[name=email]', O.email); await p.fill('input[type=password]', 'Test-Sifre-' + R); await p.click('form button[type=submit]'); await p.waitForLoadState('load'); await p.waitForTimeout(800); };
  await giris();
  const ozet = await p.locator('main').innerText();
  t('onay bekleyen ofis panelde uyarı görüyor', /onay/i.test(ozet), ozet.slice(0, 160));
  // yönetici onayı
  console.log(wp(`ec_review_agent(${O.id}, 'approve'); echo ec_agent(${O.id})['status'];`));
  const kt = JSON.parse(kurucuTara([O.id]));
  t('ofis firma lansmanına girdi (kurucu değil: kurucu yalnız danışman)', kt.firma.includes(O.id) && !kt.kurucu.includes(O.id), JSON.stringify(kt));
  t('Premium paket (12 ay ücretsiz) tanımlı', /premium|lansman/i.test(wp(`echo json_encode(ec_subscriptions_active(${O.id}), JSON_UNESCAPED_UNICODE);`)));
  { const tum = require('fs').readFileSync(MAIL, 'utf8').split('=== ').filter(x => x.includes('TO: ' + O.email + '\n'));
    t('ofise onay e-postası', tum.some(x => /SUBJ: .*(onaylandı|hoş geldiniz)/i.test(x)), tum.map(x => (x.match(/SUBJ: .*/) || [''])[0]).join(' | ')); }
  await p.goto(BASE + '/tr/panelim/'); await p.waitForTimeout(800);
  await p.screenshot({ path: `${SHOT}/4-ofis-ozet.png`, fullPage: true });
  const sekmeler = await p.locator('nav.ptabs a, .ptabs a, .tabs a').allInnerTexts();
  console.log('sekmeler:', sekmeler.join(' | '));
  t('ofiste proje/CRM/mülk sekmeleri', sekmeler.some(x => /Proje/i.test(x)) && sekmeler.some(x => /CRM/i.test(x)), sekmeler.join(','));
  // proje
  await p.goto(BASE + '/tr/panelim/?bolum=proje'); await p.waitForTimeout(1000);
  await p.click('#pform [data-save=published]'); await p.waitForTimeout(500);
  t('boş proje reddedildi', (await p.locator('#pmsg').innerText()).length > 0);
  await p.fill('#pform input[name=name]', `E2E Yeşil Vadi Rezidans ${R}`);
  await p.fill('#pform input[name=developer]', 'E2E İnşaat');
  await p.selectOption('#pform select[name=city]', 'iskele'); await p.fill('#pform input[name=district]', 'Long Beach').catch(() => {});
  await p.fill('#pform input[name=price_min_gbp]', '95000'); await p.fill('#pform input[name=price_max_gbp]', '240000');
  await p.fill('#pform input[name=down_payment_pct]', '35').catch(() => {}); await p.fill('#pform input[name=installments]', '24').catch(() => {});
  await p.fill('#pform input[name=key_pct]', '30').catch(() => {}); await p.fill('#pform input[name=post_months]', '36').catch(() => {});
  await p.locator('details.stockpaste summary').click();
  await p.fill('#stockpaste', 'Blok\tKat\tNo\tTip\tm2\tFiyat\tDurum\nA\t1\tA-1\t1+1\t65\t95.000\tsatışta\nA\t2\tA-5\t2+1\t95\t135.000\tsatıldı\nB\t3\tB-9\t3+1\t140\t£210.000\topsiyon');
  await p.click('#stockpastego'); await p.waitForTimeout(300);
  t('stok tablosu yapıştırıldı (başlık atlandı)', await p.locator('#stock tbody tr').count() === 3, await p.locator('#stock tbody tr').count());
  await p.locator('#pform textarea').first().fill('Uçtan uca test projesi: denize 500 m, havuz, spor salonu, 7/24 güvenlik. Teslim 2028. Ödeme planı esnek.').catch(() => {});
  await p.click('#pform [data-save=published]'); await p.waitForTimeout(3000);
  const pm = await p.locator('#pmsg').innerText();
  await p.screenshot({ path: `${SHOT}/4-proje-kayit.png`, fullPage: true });
  console.log('proje mesajı:', pm);
  const pr = JSON.parse(wp(`global $wpdb; echo json_encode($wpdb->get_row("SELECT id, status, stock, key_pct, post_months FROM " . ec_table('projects') . " WHERE agent_id = ${O.id} ORDER BY id DESC LIMIT 1"));`) || 'null');
  t('proje kaydedildi', pr && pr.id, JSON.stringify(pr));
  t('stok veritabanında 3 satır (satıldı/opsiyon tanındı)', pr && /sold/.test(pr.stock) && /reserved/.test(pr.stock) && (JSON.parse(pr.stock).length === 3), pr && pr.stock);
  t('kurucunun ilk projesi ücretsiz (paket kapısına takılmadı)', !/paket|package/i.test(pm) || /✓/.test(pm), pm);
  if (pr && pr.status === 'pending') console.log('proje onayı:', wp(`ec_review_project(${pr.id}, 'approve'); echo ec_project_row(${pr.id})['status'];`));
  const purl = wp(`echo ec_project_present(ec_project_row(${pr.id}), 'tr')['url'];`);
  for (const mobil of [false, true]) {
    const x = mobil ? await tarayici(true) : { b: null, p };
    await x.p.goto(purl); await x.p.waitForTimeout(1200);
    await x.p.screenshot({ path: `${SHOT}/4-proje-${mobil ? 'm' : 'd'}.png`, fullPage: true });
    const tx = await x.p.locator('main').innerText();
    t(`[${mobil ? 'mobil' : 'masaüstü'}] proje sayfası (ad, stok, ödeme planı)`, tx.includes('Yeşil Vadi') && /A-1/.test(tx) && /%\s?30|30\s?%/.test(tx), tx.slice(0, 120));
    t(`[${mobil ? 'mobil' : 'masaüstü'}] proje sayfası taşmıyor`, (await tasma(x.p)) <= 0);
    { const h = x.p.hatalar.filter(e => !/turnstile|challenges/i.test(e)); t(`[${mobil ? 'mobil' : 'masaüstü'}] JS hatası yok`, h.length === 0, h.join(' | ')); }
    if (x.b) await x.b.close();
  }
  await p.goto(BASE + '/tr/projeler/'); await p.waitForTimeout(800);
  t('projeler listesinde', (await p.locator('main').innerText()).includes('Yeşil Vadi'));
  require('fs').writeFileSync('/tmp/e2e/proje.json', JSON.stringify({ pid: pr.id, purl }));
  sonuc(); await b.close();
})();
