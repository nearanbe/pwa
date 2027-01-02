// 16) Bildirimler: özet kutusu → aç → cihaz üyeye bağlanır → deneme → servis çalışanı bildirimi gösterir → kapat; iPhone adımları; 5 dil × mobil/masaüstü
const { BASE, SHOT, t, wp, tarayici, tasma, sonuc } = require('./ortak'); const { chromium, devices } = require('playwright');
const SAHTE = () => { // gerçek bildirim sunucusu yerine: geçerli anahtarlı sahte abonelik
  const b = (n, f) => { const a = new Uint8Array(n); crypto.getRandomValues(a); if (f) a[0] = f; return btoa(String.fromCharCode(...a)).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); };
  const kur = async () => { let s = JSON.parse(localStorage.getItem('_sahte') || 'null'); if (!s) { const k = await crypto.subtle.generateKey({ name: 'ECDH', namedCurve: 'P-256' }, true, ['deriveBits']); const r = new Uint8Array(await crypto.subtle.exportKey('raw', k.publicKey));
    s = { endpoint: 'https://fcm.googleapis.com/fcm/send/' + b(24), keys: { p256dh: btoa(String.fromCharCode(...r)).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''), auth: b(16) } }; localStorage.setItem('_sahte', JSON.stringify(s)); } return { toJSON: () => s }; };
  if (window.PushManager) { PushManager.prototype.getSubscription = async () => localStorage.getItem('_sahte') ? kur() : null; PushManager.prototype.subscribe = kur; }
};
(async () => {
  const K = JSON.parse(wp(`global $wpdb; $u=wp_insert_user(['user_login'=>'e2ent'.wp_rand(),'user_pass'=>'x'.wp_rand(),'user_email'=>'e2ent'.wp_rand().'@x.test']);
   $wpdb->insert(ec_table('agents'),['kind'=>'ofis','name'=>'Test Emlak','slug'=>'nt-'.wp_rand(),'email'=>'cok-uzun-bir-ofis-adresi.bildirim@uzunalanadi-emlak.test','status'=>'active','email_verified'=>1,'wp_user_id'=>$u,'created_at'=>ec_now(),'updated_at'=>ec_now()]); $a=(int)$wpdb->insert_id;
   $e=time()+7200; $tk=WP_Session_Tokens::get_instance($u)->create($e); $url=[]; foreach(EC_LANGS as $l) $url[$l]=ec_url_section('panel',$l);
   echo json_encode(['a'=>$a,'u'=>$u,'n'=>LOGGED_IN_COOKIE,'v'=>wp_generate_auth_cookie($u,$e,'logged_in',$tk),'url'=>$url]);`).split('\n').pop());
  const dev = () => +wp(`echo ec_notify_devices(${K.a});`).split('\n').pop();
  const cz = [{ name: K.n, value: encodeURIComponent(K.v), domain: 'localhost', path: '/' }];
  const origin = new URL(BASE).origin;
  try {
    const { b, c, p } = await tarayici(false, 'chromium'); p.setDefaultTimeout(9000); await c.addCookies(cz); await c.addInitScript(SAHTE); await c.grantPermissions(['notifications'], { origin });
    const dialoglar = []; p.on('dialog', d => dialoglar.push(d.message()));
    await p.goto(K.url.tr); await p.waitForTimeout(900);
    t('özette "bildirimleri aç" kutusu', await p.locator('#ntban').isVisible()); await p.screenshot({ path: `${SHOT}/16-ozet.png` });
    await p.click('#ntban [data-nt=on]'); await p.waitForFunction(() => document.querySelector('#ntban').hidden, null, { timeout: 15000 }).catch(() => {});
    t('tek dokunuşla açıldı, kutu kayboldu', !(await p.locator('#ntban').isVisible()), dialoglar.join('|'));
    t('cihaz ÜYEYE bağlandı', dev() === 1, String(dev()));
    await p.goto(K.url.tr + '?bolum=bildirim'); await p.waitForTimeout(900);
    t('sekmede açık görünüyor', /açık/.test(await p.innerText('#ntstate')) && await p.locator('#ntbox [data-nt=test]').isVisible() && !(await p.locator('#ntbox [data-nt=on]').isVisible()));
    await p.click('[data-nt=test]'); await p.waitForFunction(() => document.querySelector('#ntmsg').textContent, null, { timeout: 15000 });
    t('deneme gönderildi', /Gönderildi/.test(await p.innerText('#ntmsg')), await p.innerText('#ntmsg')); await p.screenshot({ path: `${SHOT}/16-acik.png`, fullPage: true });
    // servis çalışanı gerçekten bildirim gösteriyor mu
    const cdp = await c.newCDPSession(p); let reg; cdp.on('ServiceWorker.workerRegistrationUpdated', e => { reg = (e.registrations.find(r => !r.isDeleted) || {}).registrationId || reg; });
    await cdp.send('ServiceWorker.enable'); await p.waitForTimeout(800);
    await cdp.send('ServiceWorker.deliverPushMessage', { origin, registrationId: reg, data: JSON.stringify({ title: '📩 Yeni talep', body: 'Ali · 2+1', url: K.url.tr + '?bolum=talepler', tag: 'x1' }) }); await p.waitForTimeout(900);
    const n = await p.evaluate(async () => (await (await navigator.serviceWorker.ready).getNotifications()).map(x => ({ t: x.title, b: x.body, u: x.data.url })));
    t('telefon ekranında bildirim çıkar', n.some(x => x.t === '📩 Yeni talep' && /talepler/.test(x.u)), JSON.stringify(n));
    await p.click('[data-nt=off]'); await p.waitForFunction(() => /kapalı/.test(document.querySelector('#ntstate').textContent), null, { timeout: 9000 }).catch(() => {});
    t('kapatınca cihaz üyeden ayrıldı', dev() === 0 && await p.locator('#ntbox [data-nt=on]').isVisible(), String(dev()));
    await p.waitForTimeout(500); t('kapalıyken cihaz sayısı "Kapalı"', /Kapalı/.test(await p.innerText('#ntdev')));
    await p.goto(K.url.tr); await p.waitForTimeout(700); await p.click('#ntban [data-nt=later]'); await p.reload(); await p.waitForTimeout(700); t('"Sonra" deyince kutu gizli kalır', !(await p.locator('#ntban').isVisible()));
    // eski CRM düğmesi
    await p.goto(K.url.tr + '?bolum=talepler'); await p.waitForTimeout(600); await p.click('[data-crm-push]'); await p.waitForFunction(() => /✓/.test(document.querySelector('[data-crm-push]').textContent), null, { timeout: 15000 }).catch(() => {});
    t('Talepler düğmesi de üyeye bağlar (eski hata)', dev() === 1, String(dev()));
    t('masaüstü: hata yok', p.hatalar.length === 0, p.hatalar.join(' | ')); await b.close();

    // izin reddedilmiş + diller
    for (const mobil of [true, false]) {
      const x = await tarayici(mobil); await x.c.addCookies(cz); const kotu = [];
      for (const l of Object.keys(K.url)) for (const q of ['', '?bolum=bildirim']) {
        await x.p.goto(K.url[l] + q); await x.p.waitForTimeout(600); if (await tasma(x.p) > 0) kotu.push(l + q + ':' + await tasma(x.p));
        const m = await x.p.innerText('main'); if (/\bnt_[a-z]/.test(m)) kotu.push(l + ' anahtar'); if (l !== 'tr' && /Bildirim|cihaz/.test(m)) kotu.push(l + q + ' Türkçe');
        if (mobil && (l === 'tr' || l === 'ar' || l === 'de')) await x.p.screenshot({ path: `${SHOT}/16-${l}${q ? '-sekme' : '-ozet'}.png`, fullPage: !!q });
      }
      t(`${mobil ? 'mobil' : 'masaüstü'}: 5 dilde taşma ve eksik metin yok`, !kotu.length, kotu.join(', ')); t('  JS hatası yok', !x.p.hatalar.length, x.p.hatalar.join('|')); 
      if (mobil) { await x.p.goto(K.url.tr); await x.p.waitForTimeout(500); t('iPhone Safari: kutu "Nasıl açılır?" gösterir', await x.p.locator('#ntban [data-nt=how]').isVisible() && !(await x.p.locator('#ntban [data-nt=on]').isVisible()));
        await x.p.click('#ntban [data-nt=how]'); await x.p.waitForTimeout(800); t('iPhone: ana ekrana ekleme adımları', await x.p.locator('#ntios').isVisible()); }
      await x.b.close();
    }
    const y = await tarayici(false); await y.c.addCookies(cz); await y.c.addInitScript(() => Object.defineProperty(Notification, 'permission', { get: () => 'denied' }));
    await y.p.goto(K.url.tr + '?bolum=bildirim'); await y.p.waitForTimeout(700); t('izin kapalıysa nasıl açılacağı yazar', /kilit/.test(await y.p.innerText('#ntstate'))); await y.b.close();
  } catch (e) { t('istisna ' + e.message, false); }
  wp(`global $wpdb; $wpdb->delete(ec_table('push_subs'),['agent_id'=>${K.a}]); $wpdb->delete(ec_table('agents'),['id'=>${K.a}]); require_once ABSPATH.'wp-admin/includes/user.php'; wp_delete_user(${K.u});`);
  sonuc(); process.exit(0);
})();
