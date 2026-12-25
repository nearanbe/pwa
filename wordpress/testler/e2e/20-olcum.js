// AC-003 kabul testi: ilan iletişim ölçümü (yalnız yerel; Google/WhatsApp istekleri ağda durdurulur, kimseyle iletişim kurulmaz)
const { chromium, devices } = require('playwright'); const { BASE, t, wp, sonuc } = require('./ortak');
// Güvenlik: yalnız yerel sentetik veritabanında çalışır
if (!/^http:\/\/(localhost|127\.0\.0\.1)(:|\/|$)/.test(BASE) || !/^https?:\/\/(localhost|127\.0\.0\.1)/.test(wp('echo home_url();').split('\n').pop())) { console.error('Yalnız yerel ortamda çalışır.'); process.exit(2); }
if (!/^[0-9a-f-]{36}$/.test(wp("echo get_option('ec_test_db');").split('\n').pop())) { console.error('Sınama veritabanı işareti (ec_test_db) yok.'); process.exit(2); }
const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36';
const I = JSON.parse(wp(`global $wpdb; $L = ec_table('listings'); $A = ec_table('agents');
 $g = fn($w) => $wpdb->get_row("SELECT l.id, a.phone, a.wp_user_id uid, a.id aid FROM $L l JOIN $A a ON a.id = l.agent_id WHERE l.status = 'published' AND a.phone <> '' AND a.whatsapp <> '' AND a.wp_user_id > 0 $w ORDER BY l.id DESC LIMIT 1", ARRAY_A);
 $r = $g(ec_index_real_where('l')); $d = $g(" AND l.source = 'demo'"); foreach ([&$r, &$d] as &$x) $x['url'] = ec_listing_get($x['id'], 'tr')['url'];
 $p = $wpdb->get_row("SELECT p.id, a.wp_user_id uid FROM " . ec_table('projects') . " p JOIN $A a ON a.id = p.agent_id WHERE p.status = 'published' AND p.source <> 'demo' AND a.whatsapp <> '' AND a.wp_user_id > 0 ORDER BY p.id DESC LIMIT 1", ARRAY_A); $p['url'] = ec_project_get($p['id'], 'tr')['url'];
 add_option('e2e20_yedek', ['t' => get_option('ec_tracking', null), 'c' => get_option('ec_contact', null), 'a' => get_option('ec_ads', null)]); update_option('ec_tracking', ['ga4' => 'G-TEST000', 'pixel' => '111']); $p['sid'] = EC_PROJECT_STAT_BASE + (int) $p['id']; update_option('ec_contact', ['whatsapp' => '905000000000']);
 echo json_encode(['r' => $r, 'd' => $d, 'p' => $p, 'baska' => (int) $wpdb->get_var($wpdb->prepare("SELECT a.wp_user_id FROM $A a WHERE a.wp_user_id > 0 AND a.status = 'active' AND a.wp_user_id <> %d AND a.id <> %d AND NOT EXISTS (SELECT 1 FROM {$wpdb->usermeta} m WHERE m.user_id = a.wp_user_id AND m.meta_key = '{$wpdb->prefix}capabilities' AND m.meta_value LIKE '%%administrator%%') ORDER BY a.id LIMIT 1", $r['uid'], $r['aid'])), 'admin' => get_users(['role' => 'administrator', 'number' => 1])[0]->ID]);`).split('\n').pop());
const GERI = `global $wpdb; $y = get_option('e2e20_yedek'); if (is_array($y)) { foreach (['t' => 'ec_tracking', 'c' => 'ec_contact', 'a' => 'ec_ads'] as $k => $o) { $y[$k] === null ? delete_option($o) : update_option($o, $y[$k]); } delete_option('e2e20_yedek'); }`;
const HEPSI = [I.r.id, I.d.id, I.p.sid].join(',');
wp(`global $wpdb; $S = ec_table('stats'); $wpdb->query("DROP TABLE IF EXISTS e2e20_stats"); $wpdb->query("CREATE TABLE e2e20_stats AS SELECT * FROM $S WHERE listing_id IN (${HEPSI})");`);
const temizle = () => wp(`global $wpdb; $wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE '\\_transient\\_%ec\\_st\\_%' OR option_name LIKE '\\_transient\\_timeout\\_ec\\_st\\_%' OR option_name LIKE '\\_transient\\_%ec\\_rl\\_%'"); $wpdb->query("DELETE FROM " . ec_table('stats') . " WHERE listing_id IN (${HEPSI})");`);
const satir = (id) => JSON.parse(wp(`global $wpdb; echo json_encode($wpdb->get_row("SELECT SUM(views) v, SUM(telshow) s, SUM(telcall) t, SUM(tel) eski, SUM(wa) w, SUM(share) p FROM " . ec_table('stats') . " WHERE listing_id = ${id}", ARRAY_A));`).split('\n').pop());
const lead = () => +wp(`global $wpdb; echo $wpdb->get_var("SELECT COUNT(*) FROM " . ec_table('leads') . " WHERE name = 'Deneme AC003'");`).split('\n').pop();
const cerez = (uid) => JSON.parse(wp(`$e = time() + 3600; $k = WP_Session_Tokens::get_instance(${uid})->create($e); echo json_encode([LOGGED_IN_COOKIE, wp_generate_auth_cookie(${uid}, $e, 'logged_in', $k)]);`).split('\n').pop());
async function ac(izin, { uid = 0, mobil = false, ekip = false } = {}) {
  const b = await chromium.launch(); const c = await b.newContext(mobil ? devices['iPhone 13'] : { viewport: { width: 1440, height: 900 }, userAgent: UA });
  await c.addCookies([{ name: 'ac_consent', value: izin, domain: 'localhost', path: '/' }]);
  if (uid) { const [n, v] = cerez(uid); await c.addCookies([{ name: n, value: encodeURIComponent(v), domain: 'localhost', path: '/' }]); }
  const dis = [];
  await c.route(/^https?:\/\/(?!localhost)/, (r) => { dis.push(r.request().url()); /googletagmanager/.test(r.request().url())
    ? r.fulfill({ contentType: 'text/javascript', body: `[[window,true],[window,false],[document,true],[document,false]].forEach(function(x){['click','auxclick'].forEach(function(n){x[0].addEventListener(n,function(e){var a=e.target.closest&&e.target.closest('a[href]');if(a&&(/^tel:/.test(a.href)||/^https?:/.test(a.href)&&a.hostname!==location.hostname)&&!window['ga-disable-G-TEST000'])gtag('event','click',{link_url:a.href,outbound:true});},x[1]);});});` }) : r.abort(); });
  await c.addInitScript((ek) => { if (ek) localStorage.setItem('ec_olcum_yok', '1'); window.__b = []; const s = navigator.sendBeacon.bind(navigator); navigator.sendBeacon = (u, d) => { d.text().then(x => window.__b.push(x)); return s(u, d); }; }, ekip);
  const p = await c.newPage(); p.hata = []; p.on('pageerror', e => p.hata.push(e.message)); return { b, c, p, dis };
}
const olay = (p) => p.evaluate(() => (window.dataLayer || []).map(a => Array.from(a)).filter(a => a[0] === 'event').map(a => [a[1], a[2]]));
const fb = (p) => p.evaluate(() => ((window.fbq && window.fbq.queue) || []).map(a => Array.from(a)).filter(a => a[0] === 'track').map(a => a[1]));
const beacon = (p) => p.evaluate(() => window.__b.map(x => JSON.parse(x).ev));
const yan = '#iletisim ';
(async () => { try {
  temizle();
  console.log('— izin VAR, gerçek ilan'); let { b, p, dis } = await ac('a1m1'); await p.goto(I.r.url, { waitUntil: 'load' }); await p.waitForTimeout(500);
  let o = await olay(p); t('view_item bir kez, listing_kind=real', o.filter(x => x[0] === 'view_item').length === 1 && o[0][1].listing_kind === 'real', JSON.stringify(o));
  const say = async (ad, f) => { const n = (await olay(p)).length, m = (await beacon(p)).length; await f(); await p.waitForTimeout(250); return [(await olay(p)).slice(n), (await beacon(p)).slice(m)]; };
  let [g, s] = await say('', () => p.click('#telbtn'));
  t('1. telefon tıklaması = yalnız phone_reveal (1 GA + 1 iç sayaç)', g.length === 1 && g[0][0] === 'phone_reveal' && s.join() === 'telshow', JSON.stringify([g, s]));
  [g, s] = await say('', () => p.click('#telbtn'));
  t('2. telefon tıklaması = yalnız phone_call_start', g.length === 1 && g[0][0] === 'phone_call_start' && s.join() === 'telcall', JSON.stringify([g, s]));
  [g, s] = await say('', () => p.click(yan + 'a.wa'));
  t('WhatsApp = yalnız whatsapp_start; otomatik dinleyiciler (window/document, yakalama/kabarcık) hiç görmüyor', g.length === 1 && g[0][0] === 'whatsapp_start' && s.join() === 'wa', JSON.stringify([g, s]));
  t('WhatsApp bağlantısı yine de açılıyor', dis.some(u => /wa\.me|whatsapp/.test(u)));
  t('parametreler yalnız: item_id, channel, source, listing_kind', Object.keys(g[0][1]).sort().join() === 'channel,item_id,listing_kind,source' && g[0][1].source === 'side', JSON.stringify(g[0][1]));
  t('alt bilgide yardım WhatsApp\'ı var (ön koşul)', await p.locator('footer a[href*="wa.me/905000000000"]').count() === 1);
  [g, s] = await say('', () => p.click('footer a[href*="wa.me/905000000000"]'));
  t('alt bilgi WhatsApp\'ı ilan etkileşimi SAYILMAZ, adresi GA\'ya gitmez', !s.length && !g.length, JSON.stringify([g, s]));
  [g, s] = await say('', () => p.click('.sharebar .sh-whatsapp'));
  t('WhatsApp\'ta paylaş = paylaşım, iletişim değil', s.join() === 'share' && !g.length, JSON.stringify([g, s]));
  await p.evaluate(() => { document.getElementById('stickhead').hidden = false; });
  [g, s] = await say('', () => p.evaluate(() => document.querySelector('#stickhead [data-ct=tel]').click()));
  t('üst sabit çubuk araması: source=sticky', g.length === 1 && g[0][0] === 'phone_call_start' && g[0][1].source === 'sticky' && s.join() === 'telcall', JSON.stringify([g, s]));
  o = await olay(p); const num = I.r.phone.replace(/\D/g, '').slice(-9); const kendi = JSON.stringify(o); t('koruma testi anlamlı: dış bağlantı (Facebook) taklit dinleyiciye ulaşıyor', (await say('', () => p.click('.sharebar .sh-facebook')))[0].some(x => x[0] === 'click'));
  t('GA verisinde telefon, wa.me adresi, mesaj metni yok', !kendi.includes(num) && !/wa\.me|text=|tel:/.test(kendi)); t('ilan sahibinin numarası GA\'nın hiçbir olayında yok (otomatik olay dahil)', !JSON.stringify(o).includes(num), JSON.stringify(o));
  t('tıklamalar talep sayılmadı (generate_lead yok)', !o.some(x => x[0] === 'generate_lead')); t('Meta Pixel\'e tıklama gitmedi (yalnız ViewContent, PageView)', (await fb(p)).every(x => ['PageView', 'ViewContent'].includes(x)), (await fb(p)).join());
  t('JS hatası yok', !p.hata.length, p.hata.join()); await b.close();
  let r = satir(I.r.id); t('sunucu: 1 görüntülenme, 1 gösterme, 1 arama, 1 WhatsApp, 1 paylaşım (12 saat tekrar kuralı)', r.v == 1 && r.s == 1 && r.t == 1 && r.w == 1 && r.p == 1 && r.eski == 0, JSON.stringify(r));

  console.log('— izin YOK, örnek ilan'); temizle(); ({ b, p, dis } = await ac('a0m0')); await p.goto(I.d.url, { waitUntil: 'load' });
  await p.click('#telbtn'); await p.click('#telbtn'); await p.click(yan + 'a.wa'); await p.waitForTimeout(400);
  t('GA/Meta hiç yüklenmedi, hiç olay yok', !dis.some(u => /google|facebook/.test(u)) && !(await olay(p)).length, dis.join()); r = satir(I.d.id);
  t('iç sayaç çalışıyor (gövdede yalnız ilan no + olay adı)', r.s == 1 && r.t == 1 && r.w == 1 && (await p.evaluate(() => window.__b.every(x => Object.keys(JSON.parse(x)).join() === 'id,ev')))); await b.close();
  console.log('— izin VAR, örnek ilan + telefon görünümü'); ({ b, p } = await ac('a1m0', { mobil: true })); await p.goto(I.d.url, { waitUntil: 'load' }); await p.waitForTimeout(400);
  await p.evaluate(() => { document.querySelector('.mbar [data-ct=tel]').click(); document.querySelector('.mbar [data-ct=wa]').click(); }); await p.waitForTimeout(300); o = await olay(p);
  t('örnek ilan: tüm olaylar listing_kind=sample', o.length === 3 && o.every(x => x[1].listing_kind === 'sample') && o.slice(1).every(x => x[1].source === 'mobile_bar'), JSON.stringify(o)); await b.close();

  console.log('— sahip, yönetici, ekip tarayıcısı'); temizle();
  for (const [ad, sec] of [['ilanın sahibi', { uid: I.r.uid }], ['site yöneticisi', { uid: I.admin }], ['işaretli ekip tarayıcısı (çıkış yapmış)', { ekip: true }]]) {
    ({ b, p, dis } = await ac('a1m1', sec)); await p.goto(I.r.url, { waitUntil: 'load' }); await p.click('#telbtn'); await p.click('#telbtn'); await p.click(yan + 'a.wa'); await p.waitForTimeout(300);
    t(ad + ': hiçbir olay, sayaç ve GA/Meta yüklemesi yok', !(await olay(p)).length && !(await beacon(p)).length && !dis.some(u => /google|facebook/.test(u)), JSON.stringify([await olay(p), await beacon(p)]));
    if (sec.uid) { const st = await p.evaluate((id) => fetch('/api/v1/stats', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: +id, ev: 'tel' }) }).then(r => r.status), I.r.id); t(ad + ': sunucu da saymıyor', st === 204 && !(+satir(I.r.id).t), JSON.stringify([st, satir(I.r.id)])); }
    await b.close(); }
  ({ b, p } = await ac('a1m1', { uid: I.baska })); await p.goto(I.r.url, { waitUntil: 'load' }); await p.click('#telbtn'); await p.waitForTimeout(300); t('başka üye normal ziyaretçi gibi sayılır', (await beacon(p)).join() === 'view,telshow' && I.baska && I.baska != I.r.uid); await b.close();
  ({ b, p, dis } = await ac('a1m1', { uid: I.p.uid })); await p.goto(I.p.url, { waitUntil: 'load' }); await p.waitForTimeout(300); t('proje sahibi: otomatik sayfa görüntüleme dahil ölçüm yok', !dis.some(u => /google|facebook/.test(u)) && !(await beacon(p)).length); await p.goto(BASE + '/tr/panelim/', { waitUntil: 'load' }); await p.waitForTimeout(300); t('üye panelinde GA/Meta yüklenmez', !dis.some(u => /google|facebook/.test(u)), dis.join()); await b.close();

  console.log('— izin birleşimleri, geri alma, iki sekme');
  for (const [iz, ga, px] of [['a1m0', true, false], ['a0m1', false, true], ['a0m0', false, false], ['', false, false]]) { ({ b, p, dis } = await ac(iz || 'x')); await p.goto(I.r.url, { waitUntil: 'load' }); await p.waitForTimeout(300); t((iz || 'seçim yok') + ': yalnız izin verilen kütüphane', dis.some(u => /googletagmanager/.test(u)) === ga && dis.some(u => /facebook/.test(u)) === px, dis.join()); await b.close(); }
  let c; ({ b, c, p } = await ac('a1m1')); await c.addCookies([{ name: '_ga', value: 'GA1.1.1.1', domain: 'localhost', path: '/' }, { name: '_fbp', value: 'fb.1.1.1', domain: 'localhost', path: '/' }]);
  await p.goto(I.r.url, { waitUntil: 'load' }); const p2 = await c.newPage(); await p2.goto(I.d.url, { waitUntil: 'load' }); await p2.waitForTimeout(300);
  t('izin varken GA açık', await p2.evaluate(() => window['ga-disable-G-TEST000'] === false && !!window.gtag));
  await p.click('footer [data-cookie-settings]'); await p.uncheck('#cc-a'); await p.uncheck('#cc-m'); await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('[data-cc=save]')]);
  t('geri alınca sayfa yenilenir, GA/Meta yüklenmez', await p.evaluate(() => !window.gtag && !window.fbq)); const ck = (await c.cookies()).map(x => x.name); t('_ga ve _fbp çerezleri silindi', !ck.includes('_ga') && !ck.includes('_fbp'), ck.join());
  await p2.waitForTimeout(1500); t('DİĞER sekme kendiliğinden yenilendi, GA/Meta yok', await p2.evaluate(() => !window.gtag && !window.fbq)); let yen = 0; p2.on('framenavigated', () => yen++); await p2.bringToFront(); await p2.evaluate(() => { for (const n of ['focus', 'storage', 'pageshow']) dispatchEvent(new Event(n)); }); await p2.waitForTimeout(700); t('yenileme döngüsü yok', yen === 0, yen); await b.close();
  ({ b, c, p } = await ac('a1m1')); await p.goto(I.r.url, { waitUntil: 'load' }); await p.waitForTimeout(300); await p.evaluate(() => { window.__ayni = 1; const x = document.createElement('input'); x.id = 'yz'; document.body.appendChild(x); }); await p.fill('#yz', 'yarım kalan mesaj'); await c.addCookies([{ name: 'ac_consent', value: 'a0m0', domain: 'localhost', path: '/' }]); const n2 = (await olay(p)).length; await p.evaluate(() => dispatchEvent(new Event('storage'))); await p.waitForTimeout(600);
  t('formda yazı varsa sayfa yenilenmez ama GA kapalı, Meta izni geri alınmış', await p.evaluate(() => window.__ayni === 1 && window['ga-disable-G-TEST000'] === true && Array.from(fbq.queue || []).map(a => Array.from(a)).filter(a => a[0] === 'consent').pop()?.[1] === 'revoke')); await p.click('#telbtn'); await p.waitForTimeout(200); t('bu sekmede yeni GA olayı yok', (await olay(p)).length === n2); await b.close();
  wp("update_option('ec_ads', ['client' => 'ca-pub-0000000000000000']);"); ({ b, c, p, dis } = await ac('a0m1')); await p.goto(I.r.url, { waitUntil: 'load' }); await p.waitForTimeout(300); const ads = dis.filter(u => /googlesyndication/.test(u)).length; const p3 = await c.newPage(); await p3.goto(I.d.url, { waitUntil: 'load' }); await p.click('footer [data-cookie-settings]'); await p.uncheck('#cc-m'); await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('[data-cc=save]')]); await p3.waitForTimeout(1500);
  t('AdSense açık sekme: başka sekmede pazarlama izni kalkınca reklam betiği gider', ads === 1 && !(await p3.evaluate(() => !!document.querySelector('script[src*=googlesyndication]') || document.documentElement.classList.contains('ec-ads-on')))); await b.close();
  for (const [ad, sec] of [['klavye (Enter)', 'k'], ['sms/viber/mailto', 's']]) { ({ b, p } = await ac('a1m1')); await p.goto(I.r.url, { waitUntil: 'load' }); await p.waitForTimeout(300);
    if (sec === 'k') { await p.focus(yan + '[data-ct=wa]'); await p.keyboard.press('Enter'); } else await p.evaluate(() => ['sms:+900000000000', 'viber://chat?number=1', 'mailto:a@example.com'].forEach(h => { const a = document.createElement('a'); a.href = h; document.body.appendChild(a); a.click(); }));
    await p.waitForTimeout(300); const g = await olay(p); t(ad + ': otomatik click yok' + (sec === 'k' ? ', whatsapp_start sayıldı' : ''), !g.some(x => x[0] === 'click') && (sec !== 'k' || g.some(x => x[0] === 'whatsapp_start')), JSON.stringify(g)); await b.close(); }
  ({ b, c, p } = await ac('a1m1')); await c.route(/^http:\/\/localhost:8080\/tr\//, async (r) => { const y = await r.fetch(); r.fulfill({ response: y, body: (await y.text()).replace(/window\.ecLinkGuard=[^\n]*?},true\);}\);/, '') }); }); await p.goto(I.r.url, { waitUntil: 'load' }); await p.waitForTimeout(300); await p.click(yan + '[data-ct=wa]'); await p.waitForTimeout(300); t('korumasız sayfa + yeni main.js: iç sayaç 1 kez, dış ölçüme olay gitmez', !(await p.evaluate(() => window.ecLinkGuard)) && (await beacon(p)).filter(x => x === 'wa').length === 1 && !(await olay(p)).some(x => x[0] === 'whatsapp_start')); await b.close();
  ({ b, p } = await ac('')); await p.goto(I.r.url, { waitUntil: 'load' }); await p.waitForTimeout(800); await p.evaluate(() => { window.__ayni = 1; }); await p.click('[data-cc=settings]'); await p.check('#cc-a'); await p.uncheck('#cc-m'); await p.click('[data-cc=save]'); await p.waitForTimeout(400); t('yalnız analiz izni verilince gereksiz yenileme yok, GA yüklenir', await p.evaluate(() => window.__ayni === 1 && !!window.gtag && !window.fbq)); await b.close();
  ({ b, p } = await ac('a1m1')); await p.goto(I.r.url + '?olcum=kapat'); t('?olcum=kapat tarayıcıyı ölçüm dışı bırakır', await p.evaluate(() => ecTeam())); await p.goto(I.r.url + '?olcum=ac'); t('?olcum=ac geri açar', !(await p.evaluate(() => ecTeam()))); await b.close();

  console.log('— talep (lead) yalnız form gerçekten gönderilince + proje'); ({ b, p } = await ac('a1m1')); let yanit = 422;
  await p.route('**/api/v1/listings/*/lead*', (q) => q.fulfill({ status: yanit, contentType: 'application/json', body: '{"message":"x"}' })); await p.goto(I.r.url, { waitUntil: 'load' });
  const f = 'form[data-lead]:not([data-kind=video]) '; await p.fill(f + '[name=name]', 'Deneme AC003'); await p.fill(f + '[name=phone]', '05330000001'); await p.check(f + '[name=consent]', { force: true }); await p.click(f + 'button[type=submit]'); await p.waitForTimeout(400);
  t('form hata verince generate_lead yok', !(await olay(p)).some(x => x[0] === 'generate_lead')); await p.unroute('**/api/v1/listings/*/lead*'); const once = lead(); await p.waitForTimeout(3200); await p.click(f + 'button[type=submit]'); await p.waitForTimeout(1500); o = (await olay(p)).filter(x => x[0] === 'generate_lead');
  t('form gidince 1 generate_lead, kişisel veri yok', o.length === 1 && !/Deneme|0533/.test(JSON.stringify(o)) && o[0][1].listing_kind === 'real', JSON.stringify(o));
  t('talep veritabanına tam 1 kayıt olarak girdi (gerçek form, sentetik kişi)', lead() - once === 1, String(lead() - once));
  await p.goto(I.p.url, { waitUntil: 'load' }); await p.waitForTimeout(300); await p.click(yan + 'a.wa, .panel.sticky a.wa'); await p.waitForTimeout(300); o = (await olay(p)).filter(x => x[0] === 'whatsapp_start');
  t('proje sayfası: whatsapp_start, listing_kind=real', o.length === 1 && o[0][1].listing_kind === 'real', JSON.stringify(o)); await b.close();
} catch (e) { t('beklenmeyen hata', false, e.message); } finally {
  wp(GERI + ` $S = ec_table('stats'); $wpdb->query("DELETE FROM $S WHERE listing_id IN (${HEPSI})"); $wpdb->query("INSERT INTO $S (listing_id,day,views,telshow,telcall,tel,wa,share,fav) SELECT listing_id,day,views,telshow,telcall,tel,wa,share,fav FROM e2e20_stats"); $wpdb->query("DROP TABLE e2e20_stats"); $wpdb->query("DELETE FROM " . ec_table('leads') . " WHERE name = 'Deneme AC003'");`); }
  sonuc(); })();
