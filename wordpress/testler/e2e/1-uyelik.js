// 1) Üyelik: emlak ofisi + mülk sahibi kaydı, e-posta doğrulama, yönetici onayı, giriş, şifremi unuttum
const { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc } = require('./ortak');
const R = Date.now().toString().slice(-6);
const kisiler = { ofis: { email: `e2e-ofis-${R}@e2e-adacasa.test`, ad: `E2E Test Ofis ${R}` }, sahibi: { email: `e2e-sahip-${R}@e2e-adacasa.test`, ad: `E2E Sahip ${R}` } };
(async () => {
  const { b, p } = await tarayici(true);
  for (const [tur, k] of Object.entries(kisiler)) {
    await p.goto(BASE + '/tr/kayit/?tur=' + tur);
    t(`${tur}: kayıt sayfası mobilde taşmıyor`, (await tasma(p)) <= 0);
    // Boş gönderim → hata
    await p.waitForTimeout(3500);
    await p.click('#regform button[type=submit]'); await p.waitForLoadState('load');
    t(`${tur}: boş form hata veriyor`, await p.locator('.errmsg').count() > 0);
    await p.check(`#regform input[name=kind][value=${tur}]`);
    await p.fill('#regform input[name=name]', k.ad);
    if (tur === 'ofis') await p.fill('#regform input[name=contact_person]', 'Test Kişi').catch(() => {});
    await p.fill('#regform input[name=email]', k.email);
    await p.fill('#regform input[name=phone]', '+90 533 111 ' + R.slice(0, 2) + ' ' + R.slice(2, 4));
    await p.selectOption('#regform select[name=city]', 'girne').catch(() => {});
    await p.fill('#regform input[name=password]', 'Test-Sifre-' + R);
    await p.check('#regform input[name=consent]');
    await p.waitForTimeout(3500);
    await p.click('#regform button[type=submit]'); await p.waitForLoadState('load');
    await p.screenshot({ path: `${SHOT}/1-${tur}-kayit-sonrasi.png`, fullPage: true });
    const txt = await p.locator('main').innerText();
    t(`${tur}: kayıt tamam (doğrulama mesajı)`, !(await p.locator('.errmsg').count()), txt.slice(0, 250));
    const m = mailSon(k.email);
    t(`${tur}: doğrulama e-postası gitti`, m.length > 0);
    const link = (m.match(/https?:\/\/\S*dogrula\S*/) || m.match(/https?:\/\/\S*(verify|token)\S*/) || [])[0];
    t(`${tur}: e-postada doğrulama bağlantısı`, !!link, m.slice(0, 300));
    if (link) { await p.goto(link.replace(/[>)"\]]+$/, '')); await p.screenshot({ path: `${SHOT}/1-${tur}-dogrulandi.png` }); t(`${tur}: doğrulama sayfası açıldı`, !(await p.locator('.errmsg').count()), (await p.locator('main').innerText()).slice(0, 200)); }
    k.id = parseInt(wp(`global $wpdb; echo (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('agents') . ' WHERE email = %s', '${k.email}'));`));
    k.durum = wp(`echo json_encode(ec_agent(${k.id}));`);
    t(`${tur}: üye kaydı oluştu (e-posta doğrulandı)`, k.id > 0 && /"email_verified":"?1/.test(k.durum), k.durum.slice(0, 300));
    // Çıkış yap
    await p.context().clearCookies(); await p.context().addCookies([{ name: 'ec_cc', value: '1', domain: 'localhost', path: '/' }]);
  }
  console.log('\nÜYE DURUMLARI:'); for (const [tur, k] of Object.entries(kisiler)) console.log(tur, k.id, (k.durum.match(/"status":"(\w+)"/) || [])[1]);
  // Giriş: yanlış şifre / doğru şifre
  await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200);
  await p.fill('input[name=email], input[name=log], input[type=email]', kisiler.sahibi.email); await p.fill('input[type=password]', 'yanlis-sifre');
  await p.click('form button[type=submit]'); await p.waitForLoadState('load');
  t('yanlış şifre reddedildi', /giris|login/.test(p.url()) && await p.locator('.errmsg').count() > 0, p.url());
  await p.waitForTimeout(3200);
  await p.fill('input[name=email], input[name=log], input[type=email]', kisiler.sahibi.email); await p.fill('input[type=password]', 'Test-Sifre-' + R);
  await p.click('form button[type=submit]'); await p.waitForLoadState('load');
  t('doğru şifreyle giriş → panel', /panelim/.test(p.url()), p.url());
  await p.screenshot({ path: `${SHOT}/1-sahibi-panel.png`, fullPage: true });
  t('panel mobilde taşmıyor', (await tasma(p)) <= 0);
  t('sayfalarda JS hatası yok', p.hatalar.length === 0, p.hatalar.join(' | '));
  require('fs').writeFileSync('/tmp/e2e/kisiler.json', JSON.stringify({ R, kisiler }));
  sonuc(); await b.close();
})();
