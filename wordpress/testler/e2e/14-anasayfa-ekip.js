// 14) Ana sayfa + ekip (1.57–1.58): profilden katılma isteği → ofis kabul → bağlı danışmana başka ofis davet edemez →
// hediye puan danışmanın kendisine → puanla vitrin → danışman ayrılır → kurucu/lansman taraması → ana sayfa bölümleri + satılık/kiralık etiketleri
const { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc, kurucuTara } = require('./ortak');
const J = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const { R, kisiler } = J; const O = kisiler.ofis; const D = kisiler.danisman;
const giris = async (p, e) => { await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200); await p.fill('input[type=email], input[name=email]', e); await p.fill('input[type=password]', 'Test-Sifre-' + R); await p.click('form button[type=submit]'); await p.waitForLoadState('load'); };
const ag = (id, f) => wp(`echo (string) (ec_agent(${id})['${f}'] ?? '');`);
(async () => {
  if (!O || !D) { console.log('Önce 1 ve 9 çalışmalı'); process.exit(1); }
  // ilanlar: danışmanın satılık + kiralık + günlük; ofisin satılık
  const mk = (aid, mode, extra = '') => wp(`$r = ec_listing_create(['mode'=>'${mode}','ptype'=>'konut','subtype'=>'${mode === 'sale' ? 'daire' : 'villa'}','city'=>'girne','price'=>${mode === 'sale' ? 155000 : mode === 'rent' ? 900 : 120},'currency'=>'GBP','deed_type'=>'turk-kocani','rooms'=>'2+1'${mode === 'rent' ? ",'rent_term'=>1" : mode === 'daily' ? ",'min_nights'=>3" : ''},'status'=>'published'${extra},'i18n'=>['tr'=>['title'=>'E2E ${mode} ilan ${R}','description'=>'Uçtan uca test ilanı, ana sayfa etiket denemesi için açıklama metni.']]], ${aid}, 'panel'); echo is_wp_error($r) ? 'HATA ' . $r->get_error_code() . ' ' . $r->get_error_message() : $r;`);
  wp(`if (!empty(ec_agent(${D.id})['parent_id'])) ec_team_remove(${D.id}); global $wpdb; $wpdb->update(ec_table('agents'), ['team_request' => null, 'team_invite' => null], ['id' => ${D.id}]);`);
  const d = await tarayici(true), o = await tarayici(false);
  // 1) danışman ofis profilinden katılma isteği
  await giris(d.p, D.email);
  const slug = ag(O.id, 'slug');
  await d.p.goto(wp(`echo ec_url_office('${slug}');`)); await d.p.waitForTimeout(800);
  const jb = d.p.locator('.pf-join');
  t('ofis profilinde "ekibine katıl" düğmesi', await jb.count() > 0);
  t('[mobil] ofis profili taşmıyor', (await tasma(d.p)) <= 0);
  await jb.first().click(); await d.p.waitForLoadState('load'); await d.p.waitForTimeout(600);
  await d.p.click('[data-team=request]'); await d.p.waitForTimeout(2000);
  t('katılma isteği kaydedildi', ag(D.id, 'team_request') === String(O.id));
  await d.p.goto(BASE + '/tr/panelim/'); await d.p.waitForTimeout(600);
  t('danışmanda "isteği geri al" görünüyor', await d.p.locator('[data-team=reqcancel]').count() > 0);
  // 2) ofis kabul eder
  await giris(o.p, O.email);
  await o.p.goto(BASE + '/tr/panelim/?bolum=ekip'); await o.p.waitForTimeout(800);
  await o.p.click(`[data-team=reqaccept][data-member="${D.id}"]`); await o.p.waitForTimeout(2000);
  t('ofis isteği kabul etti → danışman ekipte', ag(D.id, 'parent_id') === String(O.id));
  // 3) kural: başka ofise bağlı danışmana davet yok
  const O2 = wp(`global $wpdb; $T=ec_table('agents'); $wpdb->insert($T,['kind'=>'ofis','company_type'=>'ofis','name'=>'E2E Ofis2 ${R}','email'=>'e2e-o2-${R}@example.com','phone'=>'+905330000001','slug'=>'e2e-ofis2-${R}','status'=>'active','created_at'=>current_time('mysql',true)]); $o2=$wpdb->insert_id; $wpdb->insert($T,['kind'=>'danisman','company_type'=>'danisman','name'=>'E2E Bagli ${R}','email'=>'e2e-d2-${R}@e2e-adacasa.test','phone'=>'+905330000002','slug'=>'e2e-bagli-${R}','status'=>'active','parent_id'=>$o2,'created_at'=>current_time('mysql',true)]); echo $o2.','.$wpdb->insert_id;`).split(',');
  await o.p.goto(BASE + '/tr/panelim/?bolum=ekip&davet_uye=' + O2[1]); await o.p.waitForTimeout(800);
  const nt = await o.p.locator('.tmask').innerText().catch(() => '');
  t('başka ofise bağlı danışmana davet düğmesi yok + uyarı', /⚠️/.test(nt) && await o.p.locator('.tmask [data-team=invite]').count() === 0, nt);
  // 4) ilanlar + hediye puan
  const lids = ['sale', 'rent', 'daily'].map(m => mk(D.id, m, `,'office_id'=>${O.id}`)); lids.push(mk(O.id, 'sale'));
  t('danışman (ekipte) 3 ilan + ofis 1 ilan yayında', lids.every(x => /^\d+$/.test(x)), lids.join(' | '));
  const lidsOk = lids.filter(x => /^\d+$/.test(x));
  const g0 = parseInt(wp(`echo ec_points_gift_balance(ec_agent(${D.id}));`));
  wp(`ec_points_admin_adjust(${D.id}, 300, 'E2E hediye');`);
  const g1 = parseInt(wp(`echo ec_points_gift_balance(ec_agent(${D.id}));`));
  t('hediye puan danışmanın kendi cüzdanında (+300)', g1 === g0 + 300, g0 + ' → ' + g1);
  await d.p.goto(BASE + '/tr/panelim/?bolum=paket'); await d.p.waitForTimeout(1000);
  t('panelde 🎁 hediye puan satırı', /🎁/.test(await d.p.locator('main').innerText()));
  const pb = d.p.locator('[data-buy][data-method=points]');
  t('ekipteki danışman puanla vitrin alabiliyor', await pb.count() > 0, await pb.count());
  if (await pb.count()) {
    await pb.first().click(); await d.p.waitForTimeout(2500);
    const g2 = parseInt(wp(`echo ec_points_gift_balance(ec_agent(${D.id}));`));
    t('hediye puandan düştü', g2 < g1, g1 + ' → ' + g2);
    const od = JSON.parse(wp(`global $wpdb; echo json_encode($wpdb->get_row("SELECT status, method FROM " . ec_table('orders') . " WHERE agent_id = ${D.id} ORDER BY id DESC LIMIT 1"));`) || '{}');
    t('puan siparişi ödendi', od.status === 'paid' && od.method === 'points', JSON.stringify(od));
  }
  t('[mobil] paket sayfası taşmıyor', (await tasma(d.p)) <= 0);
  // 5) danışman ayrılır, yeniden istek → ofis çıkarır
  await d.p.goto(BASE + '/tr/panelim/'); await d.p.waitForTimeout(800);
  await d.p.click('[data-team=leave]'); await d.p.waitForTimeout(2000);
  t('danışman ekipten kendisi ayrıldı', ['', '0'].includes(ag(D.id, 'parent_id')));
  wp(`ec_team_request(ec_agent(${D.id}), ${O.id}); ec_team_request_accept(ec_agent(${O.id}), ${D.id});`);
  if (ag(D.id, 'parent_id') === String(O.id)) {
    await o.p.goto(BASE + '/tr/panelim/?bolum=ekip'); await o.p.waitForTimeout(800);
    await o.p.click(`[data-team=remove][data-member="${D.id}"]`); await o.p.waitForTimeout(2000);
    t('ofis danışmanı çıkardı', ['', '0'].includes(ag(D.id, 'parent_id')));
  } else console.log('(yeniden katılma yardımcı adı farklı; çıkarma 9-ekip.js ile zaten denendi)');
  // 6) kurucu / lansman + ana sayfa
  if (wp(`echo isset(ec_kurucu_list()[${D.id}]) ? 1 : 0;`) !== '1') kurucuTara([D.id]);
  wp(`foreach (['new','top'] as $m) delete_transient('ec_firmhome_'.$m.'_12'); delete_transient('ec_kurucuhome_12'); delete_transient('ec_agrec_12');`);
  const kur = wp(`echo isset(ec_kurucu_list()[${D.id}]) ? 1 : 0;`), lan = wp(`echo isset(ec_firma_lansman_list()[${O.id}]) ? 1 : 0;`);
  t('ekipten ayrılmış danışman 🏅 kurucu', kur === '1');
  t('ofis lansman listesinde, kurucu listesinde değil', lan === '1' && wp(`echo isset(ec_kurucu_list()[${O.id}]) ? 1 : 0;`) === '0');
  for (const [ad, x] of [['mobil', d], ['masaüstü', o]]) {
    await x.p.goto(BASE + '/tr/'); await x.p.waitForTimeout(1200);
    const r = await x.p.evaluate(() => {
      const cards = [...document.querySelectorAll('.card')].filter(c => c.querySelector('.body .price'));
      const mis = cards.filter(c => { const m = c.querySelector('.mtag'); const pr = (c.querySelector('.cpv') || {}).innerText || ''; if (!m) return true; const ex = /\/\s*gece/.test(pr) ? 'Günlük kiralık' : /\/\s*ay/.test(pr) ? 'Kiralık' : 'Satılık'; return m.innerText.trim() !== ex || (ex === 'Satılık') !== m.classList.contains('mtag-sale'); }).length;
      const kh = document.querySelector('.khome'); const fr = document.querySelector('.frhome:not(.khome)');
      return { n: cards.length, mis, sale: document.querySelectorAll('.mtag-sale').length, rent: document.querySelectorAll('.mtag-rent').length, kh: kh ? kh.innerText : '', fr: fr ? fr.innerText : '', sw: document.documentElement.scrollWidth - innerWidth };
    });
    t(`[${ad}] her kartta doğru satılık/kiralık etiketi`, r.n > 0 && r.mis === 0, JSON.stringify({ n: r.n, mis: r.mis }));
    t(`[${ad}] hem satılık hem kiralık etiketi var`, r.sale > 0 && r.rent > 0, `${r.sale}/${r.rent}`);
    t(`[${ad}] "Kurucu üyelerimiz" bölümü`, /Kurucu üyelerimiz/.test(r.kh) && (kur !== '1' || r.kh.includes(D.ad)), r.kh.slice(0, 200));
    t(`[${ad}] firma şeridinde ofis, danışman yok`, r.fr.length > 0 && !r.fr.includes(D.ad), r.fr.slice(0, 200));
    t(`[${ad}] ana sayfa taşmıyor`, r.sw <= 0, r.sw);
    await x.p.screenshot({ path: `${SHOT}/14-ana-${ad}.png`, fullPage: true });
  }
  const h = o.p.hatalar.concat(d.p.hatalar); t('JS/500 hatası yok', h.length === 0, h.join(' | '));
  // temizlik: test ilanlarını taslağa al (yalnız bu testin)
  wp(`global $wpdb; $wpdb->query("UPDATE " . ec_table('listings') . " SET status='draft' WHERE id IN (${lidsOk.concat([0]).join(',')})");`);
  sonuc(); await o.b.close(); await d.b.close();
})();
