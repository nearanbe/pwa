// 15) Mülk Yönetimi: temizlikçi / tamirciye tek dokunuşla WhatsApp (mobil + masaüstü)
const { BASE, SHOT, t, wp, tarayici, tasma, sonuc } = require('./ortak');
(async () => {
  const kur = JSON.parse(wp(`global $wpdb; $u = wp_insert_user(['user_login'=>'e2esvc'.wp_rand(),'user_pass'=>'x'.wp_rand(),'user_email'=>'e2esvc'.wp_rand().'@example.org']);
   $wpdb->insert(ec_table('agents'), ['kind'=>'owner','name'=>'Deneme Emlak','slug'=>'e2esvc-'.wp_rand(),'email'=>'e'.wp_rand().'@example.com','status'=>'active','email_verified'=>1,'wp_user_id'=>$u,'created_at'=>ec_now(),'updated_at'=>ec_now()]); $a=ec_agent((int)$wpdb->insert_id);
   $p1=ec_pm_prop_save($a,['name'=>'Çatalköy Villa','kind'=>'long','city'=>array_key_first(ec_cities()),'address'=>'Örnek Sokak, Falanca Apt. No: 5, Çatalköy']);
   ec_pm_lease_save($a,['prop_id'=>$p1['id'],'name'=>'Ali Veli','phone'=>'05331234567','rent'=>'500','cur'=>'GBP','due_day'=>1]);
   $p2=ec_pm_prop_save($a,['name'=>'Adressiz daire','kind'=>'empty']);
   $e=time()+7200; $tk=WP_Session_Tokens::get_instance($u)->create($e);
   echo json_encode(['p1'=>(int)$p1['id'],'p2'=>(int)$p2['id'],'a'=>(int)$a['id'],'u'=>$u,'city'=>array_values(ec_cities())[0]['name'],'n'=>LOGGED_IN_COOKIE,'v'=>wp_generate_auth_cookie($u,$e,'logged_in',$tk)]);`).split('\n').pop());
  const { b, c, p } = await tarayici(true); p.setDefaultTimeout(9000);
  await c.addCookies([{ name: kur.n, value: encodeURIComponent(kur.v), domain: 'localhost', path: '/' }]);
  await c.route(/wa\.me|whatsapp\.com/, r => r.fulfill({ body: 'wa' }));
  const ac = async (h) => { await p.goto(BASE + '/tr/panelim/?bolum=mulk&r=' + Math.random() + '#' + h); await p.waitForSelector('.pm-nav'); await p.waitForTimeout(400); };
  await ac('p' + kur.p1); await p.waitForSelector('.pm-modal').catch(() => {});
  // kiracı çıkar
  await p.locator('.pm-tabs button', { hasText: 'Kiracı' }).click(); await p.locator('details.pm-det summary').click();
  t('kiracı varken vurgu yok', await p.locator('.pm-svcbar.on').count() === 0);
  await p.locator('details.pm-det button[type=submit]').click(); await p.waitForSelector('.pm-svcbar.on');
  await p.waitForTimeout(500); await p.screenshot({ path: `${SHOT}/15-bosaldi.png` });
  t('kiracı çıkınca kutu ve iki düğme', await p.locator('.pm-svcbar.on .pm-svc').count() === 2);
  // temizlik: numara yok → pencere
  await p.locator('.pm-svcbar .pm-svc').first().click(); await p.waitForSelector('.pm-svcpre');
  await p.locator('.pm-modal a.btn').click(); await p.waitForTimeout(200);
  t('numarasız gönderilmez', await p.locator('.pm-toast.bad').count() > 0 && c.pages().length === 1);
  await p.fill('.pm-modal [name=name]', 'Ayşe'); await p.fill('.pm-modal [name=phone]', '0533 111 22 33');
  await p.screenshot({ path: `${SHOT}/15-temizlik.png` });
  let [w] = await Promise.all([c.waitForEvent('page'), p.locator('.pm-modal a.btn').click()]);
  const m1 = new URL(w.url() === 'about:blank' ? (await w.waitForURL(/wa/), w.url()) : w.url()); await w.close();
  console.log(m1.searchParams.get('text')); t('numara 90533…', m1.pathname === '/905331112233', m1.pathname);
  t('mesajda adres', /Merhaba Ayşe,\nÖrnek Sokak, Falanca Apt\. No: 5, Çatalköy \/ .+ adresinde temizlik ihtiyacı var\./.test(m1.searchParams.get('text')));
  await p.waitForSelector('.pm-svcbar.on'); await p.waitForTimeout(500);
  const el = p.locator('.pm-svcbar .pm-svc').first();
  t('artık tek dokunuş (doğrudan bağlantı)', /^https:\/\/wa\.me\/905331112233\?text=/.test(await el.getAttribute('href') || ''));
  // tamir
  await p.locator('.pm-svcbar .pm-svc').nth(1).click(); await p.waitForSelector('.pm-svcpre');
  await p.fill('.pm-modal [name=name]', 'Mehmet Usta'); await p.fill('.pm-modal [name=phone]', '5421112233'); await p.fill('.pm-modal [name=text]', 'Banyo musluğu akıtıyor & duvar boyanacak');
  await p.screenshot({ path: `${SHOT}/15-tamir.png`, fullPage: false });
  [w] = await Promise.all([c.waitForEvent('page'), p.locator('.pm-modal a.btn').click()]); await w.waitForURL(/wa/); const m2 = new URL(w.url()); await w.close();
  console.log(m2.searchParams.get('text')); t('tamir mesajı', m2.pathname === '/905421112233' && /tamir \/ tadilat ihtiyacı var\.\nSorun: Banyo musluğu akıtıyor & duvar boyanacak/.test(m2.searchParams.get('text')), m2.href);
  await p.waitForTimeout(1200); await ac('isler');
  t('iş listesinde ve WhatsApp düğmesi', /Banyo musluğu/.test(await p.locator('.pm-row a.pm-svc').first().getAttribute('href').then(decodeURIComponent)));
  await p.locator('.pm-nav').scrollIntoViewIfNeeded(); await p.evaluate(() => scrollTo(0, document.querySelector('.pm-nav').getBoundingClientRect().top + scrollY - 90)); await p.waitForTimeout(700); await p.screenshot({ path: `${SHOT}/15-isler.png` });
  t('mobil taşma yok (işler)', await tasma(p) <= 0, String(await tasma(p)));
  await ac('mulkler'); t('kartta düğmeler, numara 2. mülke de geçti', await p.locator('.pm-card a.pm-svc').count() === 2, String(await p.locator('.pm-card a.pm-svc').count()));
  await p.evaluate(() => scrollTo(0, document.querySelector('.pm-nav').getBoundingClientRect().top + scrollY - 90)); await p.waitForTimeout(700); await p.screenshot({ path: `${SHOT}/15-kartlar.png` }); t('mobil taşma yok (mülkler)', await tasma(p) <= 0);
  await p.setViewportSize({ width: 1440, height: 900 }); await ac('p' + kur.p2);
  await p.locator('.pm-tabs button').first().click(); await p.locator('.pm-svcset').scrollIntoViewIfNeeded(); await p.waitForTimeout(200); await p.screenshot({ path: `${SHOT}/15-genel.png` });
  await p.fill('[name=clean_phone]', '123'); await p.locator('.pm-form button[type=submit]').first().click(); await p.waitForTimeout(300);
  t('hatalı numara kaydedilmez', await p.locator('.pm-toast.bad').count() > 0);
  const ar = wp(`echo ec_url_section('panel','ar');`).split('\n').pop(); await p.setViewportSize({ width: 390, height: 800 });
  await p.goto(ar + '?bolum=mulk&r=9#p' + kur.p1); await p.waitForSelector('.pm-svcbar.on'); await p.waitForTimeout(400); await p.screenshot({ path: `${SHOT}/15-ar.png` });
  t('Arapça: düğmeler çevrili, taşma yok', /طلب تنظيف/.test(await p.locator('.pm-svcbar').innerText()) && await tasma(p) <= 0);
  t('hata yok', p.hatalar.filter(x => !/404/.test(x)).length === 0, p.hatalar.join(' | '));
  wp(`global $wpdb; foreach(['pm_props','pm_leases','pm_tasks','pm_charges'] as $x) $wpdb->delete(ec_table($x),['account_id'=>${kur.a}]); $wpdb->delete(ec_table('agents'),['id'=>${kur.a}]); require_once ABSPATH.'wp-admin/includes/user.php'; wp_delete_user(${kur.u});`);
  await b.close(); sonuc();
})();
