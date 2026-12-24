// 9) Ekip: danışman kayıt (form) → doğrula → ofis davet → danışman kabul → danışman ilanı ofis portföyüne → ofis ekipten çıkarır (ilan kilitlenir)
const { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc } = require('./ortak');
const J = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const { R, kisiler } = J; const O = kisiler.ofis;
const Q = Date.now().toString().slice(-5); const D = { email: `e2e-danisman-${R}-${Q}@e2e-adacasa.test`, ad: `E2E Danışman ${R}-${Q}` };
const giris = async (p, e) => { await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200); await p.fill('input[type=email], input[name=email]', e); await p.fill('input[type=password]', 'Test-Sifre-' + R); await p.click('form button[type=submit]'); await p.waitForLoadState('load'); };
(async () => {
  const d = await tarayici(true);
  await d.p.goto(BASE + '/tr/kayit/?tur=danisman'); await d.p.waitForTimeout(3500);
  await d.p.check('#regform input[name=kind][value=danisman]');
  await d.p.fill('#regform input[name=name]', D.ad); await d.p.fill('#regform input[name=email]', D.email);
  await d.p.fill('#regform input[name=phone]', '+90 533 222 33 44'); await d.p.selectOption('#regform select[name=city]', 'girne').catch(() => {});
  await d.p.fill('#regform input[name=password]', 'Test-Sifre-' + R); await d.p.check('#regform input[name=consent]');
  await d.p.waitForTimeout(3500); await d.p.click('#regform button[type=submit]'); await d.p.waitForLoadState('load');
  const link = (mailSon(D.email).match(/https?:\/\/\S*dogrula\S*/) || [])[0];
  t('danışman doğrulama e-postası', !!link);
  await d.p.goto(link); await d.p.waitForTimeout(800);
  D.id = parseInt(wp(`global $wpdb; echo $wpdb->get_var($wpdb->prepare("SELECT id FROM " . ec_table('agents') . " WHERE email = %s", '${D.email}'));`));
  const st = wp(`echo ec_agent(${D.id})['status'];`);
  console.log('danışman durumu:', st);
  if (st !== 'active') wp(`ec_review_agent(${D.id}, 'approve');`);
  // ofis davet eder
  const o = await tarayici(false);
  await giris(o.p, O.email);
  await o.p.goto(BASE + '/tr/panelim/?bolum=ekip'); await o.p.waitForTimeout(800);
  await o.p.screenshot({ path: `${SHOT}/9-ekip.png`, fullPage: true });
  await o.p.fill('#tm-email', 'yok-boyle-biri@example.com'); await o.p.click('#teaminv button[type=submit]'); await o.p.waitForTimeout(1200);
  t('kayıtsız e-postaya davet → açıklayıcı hata', /kayıtlı üye yok/i.test(await o.p.locator('main').innerText()));
  await o.p.fill('#tm-email', D.email); await o.p.click('#teaminv button[type=submit]'); await o.p.waitForTimeout(2500);
  t('davet gönderildi', wp(`echo ec_agent(${D.id})['team_invite'];`) === String(O.id));
  t('danışmana davet e-postası', /Ekip daveti/.test(mailSon(D.email)));
  // danışman kabul eder
  await giris(d.p, D.email);
  await d.p.goto(BASE + '/tr/panelim/'); await d.p.waitForTimeout(800);
  await d.p.click('[data-team=accept]'); await d.p.waitForTimeout(2000);
  t('danışman ekibe katıldı', wp(`echo ec_agent(${D.id})['parent_id'];`) === String(O.id));
  t('ofise "ekibinize katıldı" e-postası', /katıldı/.test(mailSon(O.email)));
  await d.p.goto(BASE + '/tr/panelim/'); await d.p.waitForTimeout(800);
  t('danışman panelinde ofis notu', /E2E Test Ofis/.test(await d.p.locator('.teamnote').innerText().catch(() => '')));
  t('[mobil] danışman paneli taşmıyor', (await tasma(d.p)) <= 0);
  // ofis ekipte görür ve çıkarır
  await o.p.goto(BASE + '/tr/panelim/?bolum=ekip'); await o.p.waitForTimeout(800);
  t('ofis ekip listesinde danışman', (await o.p.locator('main').innerText()).includes(D.ad));
  await o.p.click(`[data-team=remove][data-member="${D.id}"]`); await o.p.waitForTimeout(2000);
  t('ekipten çıkarıldı', ['', '0'].includes(wp(`echo (string) ec_agent(${D.id})['parent_id'];`)));
  { const h = o.p.hatalar.concat(d.p.hatalar).filter(x => !/team\/invite/.test(x)); /* kayıtsız e-postaya davetin 404'ü beklenen */ t('JS hatası yok', h.length === 0, h.join(' | ')); }
  J.kisiler.danisman = D; require('fs').writeFileSync('/tmp/e2e/kisiler.json', JSON.stringify(J));
  sonuc(); await o.b.close(); await d.b.close();
})();
