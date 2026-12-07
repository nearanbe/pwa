// 5) Puan: 14 gün dolunca kazanç → panelde bakiye → yönetici +puan → puanla vitrin (tamamı) → pakette %50 puan + havale
const { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const { lid } = JSON.parse(require('fs').readFileSync('/tmp/e2e/ilan.json'));
const S = kisiler.sahibi;
(async () => {
  // yerel: başlangıcı geriye al, ilanı 15 gün önce yayınlanmış yap
  wp(`$s = get_option('ec_puan', []); update_option('e2e_puan_yedek', $s); $s['start'] = '2026-11-01 00:00:00'; $s['on'] = 1; update_option('ec_puan', $s);
      global $wpdb; $wpdb->update(ec_table('listings'), ['created_at' => '2026-11-20 10:00:00', 'published_at' => '2026-11-20 10:00:00', 'dup_of' => 999999999], ['id' => ${lid}]);`);
  // kopya işaretli ilan puan almaz (yerelde önceki turların aynı ilanları kopya sayılır)
  t('kopya ilana puan verilmez', !(JSON.parse(wp(`echo json_encode(ec_points_award());`))[S.id] || {})[lid]);
  wp(`global $wpdb; $wpdb->query("UPDATE {$wpdb->prefix}ec_listings SET dup_of = NULL WHERE id = ${lid}");`);
  const w = JSON.parse(wp(`echo json_encode(ec_points_award());`));
  t('14 gün dolan ilana puan', w[S.id] && w[S.id][lid] === 10, JSON.stringify(w));
  t('ikinci tarama tekrar puan vermez', wp(`echo json_encode(ec_points_award());`) === '[]');
  wp(`ec_points_admin_adjust(${S.id}, 40, 'E2E deneme bonusu', 1);`);
  t('yönetici +40 → bakiye 50', wp(`echo ec_points_balance(${S.id});`) === '50');
  t('üyeye puan e-postası', /puan/i.test(mailSon(S.email)), mailSon(S.email).slice(0, 120));
  const { b, p } = await tarayici(true);
  await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200);
  await p.fill('input[type=email], input[name=email]', S.email); await p.fill('input[type=password]', 'Test-Sifre-' + R);
  await p.click('form button[type=submit]'); await p.waitForLoadState('load');
  await p.goto(BASE + '/tr/panelim/?bolum=paket'); await p.waitForTimeout(1000);
  await p.screenshot({ path: `${SHOT}/5-paketim-puan.png`, fullPage: true });
  const tx = await p.locator('main').innerText();
  t('panelde 50 puan görünüyor', /50 puan/.test(tx), (tx.match(/.{0,30}puan.{0,30}/) || [''])[0]);
  const pb = p.locator('[data-buy][data-method=points]');
  t('puanla alınabilen vitrin düğmesi var', await pb.count() > 0, await pb.count());
  await pb.first().click(); await p.waitForTimeout(2500);
  const bal2 = parseInt(wp(`echo ec_points_balance(${S.id});`));
  t('puanla vitrin alındı, bakiye düştü', bal2 < 50, bal2);
  const o = JSON.parse(wp(`global $wpdb; echo json_encode($wpdb->get_row("SELECT id, status, method, points FROM " . ec_table('orders') . " WHERE agent_id = ${S.id} ORDER BY id DESC LIMIT 1"));`));
  t('puan siparişi anında ödendi', o.status === 'paid' && o.method === 'points', JSON.stringify(o));
  // paket + puan (%50 sınırı)
  await p.goto(BASE + '/tr/panelim/?bolum=paket'); await p.waitForTimeout(1000);
  if (await p.locator('#usepts').count()) {
    await p.check('#usepts', { force: true });
    await p.locator('[data-buy][data-method=bank]').first().click(); await p.waitForTimeout(2500);
    const o2 = JSON.parse(wp(`global $wpdb; echo json_encode($wpdb->get_row("SELECT id, status, method, amount, points, points_value FROM " . ec_table('orders') . " WHERE agent_id = ${S.id} ORDER BY id DESC LIMIT 1"));`));
    t('havale + puan: puan düşüldü, kalan havale', o2.method === 'bank' && +o2.points > 0 && o2.status === 'pending', JSON.stringify(o2));
    t('%50 sınırı aşılmadı', +o2.points_value <= +o2.amount + 0.001, JSON.stringify(o2));
    // iptal → iade
    const once = parseInt(wp(`echo ec_points_balance(${S.id});`));
    wp(`global $wpdb; $wpdb->update(ec_table('orders'), ['status' => 'cancelled'], ['id' => ${o2.id}]); do_action('ec_order_status_changed', ${o2.id}, 'cancelled');`);
    t('iptal edilen siparişte puan iade', parseInt(wp(`echo ec_points_balance(${S.id});`)) === once + parseInt(o2.points));
  } else t('puan kullan kutusu var', false, 'yok');
  t('taşma yok', (await tasma(p)) <= 0);
  { const h = p.hatalar; t('JS hatası yok', h.length === 0, h.join(' | ')); }
  wp(`update_option('ec_puan', get_option('e2e_puan_yedek')); delete_option('e2e_puan_yedek');`);
  sonuc(); await b.close();
})();
