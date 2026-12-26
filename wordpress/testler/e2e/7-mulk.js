// 7) Mülk Yönetimi (sahibi, ilk 5 ücretsiz): toplu yükleme → uzun dönem mülk + kiracı → kira ödendi → günlük kiralık + rezervasyon çakışması → kiracı sayfası arıza → mobil
const { BASE, SHOT, t, wp, tarayici, tasma, sonuc } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const S = kisiler.sahibi;
const giris = async (p, u) => { await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200); await p.fill('input[type=email], input[name=email]', u.email); await p.fill('input[type=password]', 'Test-Sifre-' + R); await p.click('form button[type=submit]'); await p.waitForLoadState('load'); };
const q = (sql) => wp(`global $wpdb; echo json_encode($wpdb->get_results("${sql}"), JSON_UNESCAPED_UNICODE);`);
(async () => {
  const { b, p } = await tarayici(false);
  await giris(p, S);
  await p.goto(BASE + '/tr/panelim/?bolum=mulk'); await p.waitForTimeout(1500);
  await p.screenshot({ path: `${SHOT}/7-bos.png`, fullPage: true });
  t('mülk yönetimi açıldı', await p.locator('.pm-nav, .pm-view').count() > 0);
  // toplu yükleme
  await p.goto(BASE + '/tr/panelim/?bolum=mulk&r=${Date.now()}#yukle'); await p.waitForTimeout(1200);
  const imTxt = `Ad\tKod\tSite\tBölge\tAdres\tAidat\tPara birimi\tEv sahibi\tEv sahibi tel\tKiracı\tKiracı tel\tKira\tÖdeme günü\tBaşlangıç\tBitiş\tDepozito\tDil\tTür\nE2E Kordon A-5 ${R}\tA5\tKordon Sitesi\tGirne\t\t40\tGBP\tAhmet Yılmaz\t05338888888\tJohn Smith\t+447700900000\t650\t1\t01.09.2026\t31.08.2027\t1300\ten\tuzun\nE2E Kordon A-6 ${R}\tA6\tKordon Sitesi\tGirne\t\t40\tGBP\tAhmet Yılmaz\t05338888888\t\t\t\t\t\t\t\t\tgünlük`;
  await p.fill('textarea.pm-paste', imTxt);
  await p.locator('textarea.pm-paste').dispatchEvent('input'); await p.waitForTimeout(600);
  await p.screenshot({ path: `${SHOT}/7-yukle-onizleme.png`, fullPage: true });
  const imp = p.locator('.pm-view button.btn').last();
  console.log('yükle düğmesi:', await imp.innerText());
  await imp.click(); await p.waitForTimeout(3000);
  // aynı listeyi ikinci kez yapıştır → atlanmalı
  await p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#yukle`); await p.waitForTimeout(1200);
  await p.fill('textarea.pm-paste', imTxt);
  await p.locator('textarea.pm-paste').dispatchEvent('input'); await p.waitForTimeout(600);
  await p.locator('.pm-view button.btn').last().click(); await p.waitForTimeout(3000);
  const okMsg = await p.locator('.pm-ok').innerText().catch(() => '');
  t('aynı liste tekrar yapıştırılınca çift kayıt yok (atlandı mesajı)', /atland/.test(okMsg), okMsg);
  const props = JSON.parse(q(`SELECT id, name, kind, aidat, unit_id FROM wp_ec_pm_props WHERE account_id = ${S.id} ORDER BY id`));
  t('toplu yükleme: 2 mülk', props.length === 2, JSON.stringify(props));
  const A5 = props.find(x => /A-5/.test(x.name)), A6 = props.find(x => /A-6/.test(x.name));
  t('türler doğru (uzun / günlük)', A5 && A5.kind === 'long' && A6 && A6.kind === 'daily', JSON.stringify(props));
  const ls = JSON.parse(q(`SELECT id, tenant_name, rent, due_day, start_date, end_date, deposit, token, tenant_lang FROM wp_ec_pm_leases WHERE prop_id = ${A5.id}`));
  t('kiracı + kira sözleşmesi oluştu', ls.length === 1 && +ls[0].rent === 650 && ls[0].start_date === '2026-09-01' && ls[0].tenant_lang === 'en', JSON.stringify(ls));
  const ch = JSON.parse(q(`SELECT id, kind, period, amount, paid FROM wp_ec_pm_charges WHERE prop_id = ${A5.id} ORDER BY period, kind`));
  console.log('tahakkuklar:', ch.map(c => c.kind + ' ' + c.period + ' ' + c.amount + '/' + c.paid).join(' | '));
  t('takip eklendiği aydan başlar (eski aylar borç sayılmaz): Aralık kira + aidat', ch.some(c => c.kind === 'rent' && c.period === '2026-12') && ch.some(c => c.kind === 'aidat'), ch.length);
  // mülk penceresi → ödemeler → bir kirayı ödendi yap
  await p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#p${A5.id}`); await p.waitForTimeout(1500);
  await p.screenshot({ path: `${SHOT}/7-mulk-pencere.png`, fullPage: true });
  const tabs = await p.locator('.pm-tabs button').allInnerTexts();
  console.log('sekmeler:', tabs.join(' | '));
  await p.locator('.pm-tabs button').nth(2).click(); await p.waitForTimeout(600);
  const late = await p.locator('.pm-tbody').innerText();
  t('ödemeler sekmesinde kira görünüyor', /650/.test(late), late.slice(0, 160));
  await p.locator('.pm-tbody button', { hasText: '✏️' }).first().click(); await p.waitForTimeout(600);
  const cf = p.locator('form.pm-form').last();
  await cf.locator('input[name=paid]').fill('650');
  await cf.locator('button[type=submit]').click(); await p.waitForTimeout(1800);
  const paidN = JSON.parse(q(`SELECT COUNT(*) n FROM wp_ec_pm_charges WHERE prop_id = ${A5.id} AND paid >= amount AND amount > 0`))[0].n;
  t('kira ödendi olarak kaydedildi', +paidN >= 1, paidN);
  // kiracı sayfası (arıza bildirimi)
  const tok = ls[0].token;
  const kurl = wp(`echo add_query_arg('ec_pm_k', '${tok}', home_url('/'));`);
  console.log('kiracı sayfası:', kurl);
  if (kurl) {
    const k = await tarayici(true);
    await k.p.goto(kurl); await k.p.waitForTimeout(1500);
    await k.p.screenshot({ path: `${SHOT}/7-kiraci.png`, fullPage: true });
    const kt = await k.p.locator('body').innerText();
    t('kiracı sayfası İngilizce (kiracının dili)', /rent|Rent|repair|Report/i.test(kt), kt.slice(0, 120));
    const fta = k.p.locator('form textarea').first();
    if (await fta.count()) {
      await k.p.waitForTimeout(3000);
      const kf = k.p.locator('form:has(textarea)').first();
      await kf.locator('input:not([type=file]):not([type=hidden]):visible').first().fill('Kitchen tap is leaking');
      await fta.fill('Water drips under the sink since yesterday.');
      await kf.getByRole('button', { name: /Send/ }).click(); await k.p.waitForTimeout(2500);
      await k.p.screenshot({ path: `${SHOT}/7-kiraci-gonderildi.png`, fullPage: true });
      const tk = JSON.parse(q(`SELECT id, kind, title, source FROM wp_ec_pm_tasks WHERE prop_id = ${A5.id} ORDER BY id DESC LIMIT 1`));
      t('kiracı arıza bildirimi iş olarak düştü', tk.length && /tap|leak|kitchen/i.test(JSON.stringify(tk)), JSON.stringify(tk));
    } else t('kiracı sayfasında arıza formu', false, 'form yok');
    t('kiracı sayfası taşmıyor', (await tasma(k.p)) <= 0);
    { const h = k.p.hatalar.filter(e => !/turnstile|challenges/i.test(e)); t('kiracı sayfası JS hatası yok', h.length === 0, h.join(' | ')); }
    await k.b.close();
  }
  // günlük kiralık → rezervasyon + çakışma (önceki koşunun rezervasyonları sayılmasın)
  wp(`global $wpdb; $wpdb->query("DELETE b FROM wp_ec_bookings b JOIN wp_ec_pm_props pp ON pp.unit_id = b.unit_id WHERE pp.id = ${A6.id}"); $wpdb->query("DELETE FROM wp_ec_pm_tasks WHERE prop_id = ${A6.id}"); echo 1;`);
  await p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#p${A6.id}`); await p.waitForTimeout(1500);
  const rez = async (inn, out, ad) => {
    await p.locator('.pm-tbody .pm-acts button.btn').first().click(); await p.waitForTimeout(500);
    const bf = p.locator('form.pm-form').last();
    await bf.locator('input[name=in]').fill(inn); await bf.locator('input[name=out]').fill(out);
    await bf.locator('input[name=guest_name]').fill(ad); await bf.locator('input[name=price]').fill('420');
    await bf.locator('button[type=submit]').click(); await p.waitForTimeout(1800);
    return bf;
  };
  const g = n => new Date(Date.now() + n * 864e5).toISOString().slice(0, 10); // bugünden uzak tarihler (temizlik işi testini etkilemesin)
  await rez(g(20), g(24), 'Anna Gast');
  const bk1 = JSON.parse(q(`SELECT b.id FROM wp_ec_bookings b JOIN wp_ec_pm_props pp ON pp.unit_id = b.unit_id WHERE pp.id = ${A6.id}`));
  t('rezervasyon kaydedildi', bk1.length === 1, JSON.stringify(bk1));
  const bf2 = await rez(g(22), g(26), 'Çakışan Misafir');
  t('çakışan rezervasyonda uyarı', await p.locator('.pm-conf').count() === 1);
  await p.locator('.pm-conf button').click(); await p.waitForTimeout(1800);
  const bk2 = JSON.parse(q(`SELECT b.id FROM wp_ec_bookings b JOIN wp_ec_pm_props pp ON pp.unit_id = b.unit_id WHERE pp.id = ${A6.id}`));
  t('"yine de kaydet" ile ikinci rezervasyon', bk2.length === 2, bk2.length);
  wp(`global $wpdb; $u = (int) $wpdb->get_var("SELECT unit_id FROM wp_ec_pm_props WHERE id = ${A6.id}"); $wpdb->insert(ec_table('bookings'), ['unit_id' => $u, 'guest_name' => 'Yarın Çıkan', 'check_in' => wp_date('Y-m-d', strtotime('-2 days')), 'check_out' => wp_date('Y-m-d', strtotime('+1 day')), 'source' => 'direct', 'created_at' => ec_now()]); ec_pm_hourly_run(); ec_pm_hourly_run();`);
  const cl = JSON.parse(q(`SELECT COUNT(*) n FROM wp_ec_pm_tasks WHERE prop_id = ${A6.id} AND kind = 'clean'`))[0].n;
  t('yaklaşan çıkışa temizlik işi açıldı (tekrar çalışınca çift değil)', +cl === 1, cl);
  for (const v of ['ozet', 'mulkler', 'takvim', 'isler', 'kisiler', 'rapor']) {
    await p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#${v}`); await p.waitForTimeout(1200);
    const tx = await p.locator('.pm-view').innerText().catch(() => '');
    t(`görünüm ${v} dolu`, tx.length > 30, tx.slice(0, 60));
    await p.screenshot({ path: `${SHOT}/7-${v}.png`, fullPage: true });
  }
  { const h = p.hatalar.filter(e => !/409/.test(e)); t('[masaüstü] JS hatası yok (beklenen 409 hariç)', h.length === 0, h.join(' | ')); }
  await b.close();
  {
    const m = await tarayici(true); await giris(m.p, S);
    for (const v of ['ozet', 'takvim', 'isler']) {
      await m.p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#${v}`); await m.p.waitForTimeout(1300);
      await m.p.screenshot({ path: `${SHOT}/7-m-${v}.png`, fullPage: true });
      t(`[mobil] ${v} taşmıyor`, (await tasma(m.p)) <= 0);
    }
    await m.p.goto(BASE + `/tr/panelim/?bolum=mulk&r=${Date.now()}#p${A5.id}`); await m.p.waitForTimeout(1300);
    await m.p.screenshot({ path: `${SHOT}/7-m-pencere.png` });
    { const h = m.p.hatalar; t('[mobil] JS hatası yok', h.length === 0, h.join(' | ')); }
    await m.b.close();
  }
  require('fs').writeFileSync('/tmp/e2e/mulk.json', JSON.stringify({ A5: A5.id, A6: A6.id }));
  sonuc();
})();
