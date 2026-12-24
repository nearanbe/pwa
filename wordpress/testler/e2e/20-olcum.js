// AC-003 kabul testi: ilan iletişim ölçümü (yalnız yerel; Google/WhatsApp istekleri ağda durdurulur, kimseyle iletişim kurulmaz)
const { chromium, devices } = require('playwright'); const { BASE, t, wp, sonuc } = require('./ortak');
const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36';
const I = JSON.parse(wp(`global $wpdb; $L = ec_table('listings'); $A = ec_table('agents');
 $g = fn($w) => $wpdb->get_row("SELECT l.id, a.phone, a.wp_user_id uid, a.id aid FROM $L l JOIN $A a ON a.id = l.agent_id WHERE l.status = 'published' AND a.phone <> '' AND a.whatsapp <> '' AND a.wp_user_id > 0 $w ORDER BY l.id DESC LIMIT 1", ARRAY_A);
 $r = $g(ec_index_real_where('l')); $d = $g(" AND l.source = 'demo'"); foreach ([&$r, &$d] as &$x) $x['url'] = ec_listing_get($x['id'], 'tr')['url'];
 $p = $wpdb->get_row("SELECT p.id FROM " . ec_table('projects') . " p JOIN $A a ON a.id = p.agent_id WHERE p.status = 'published' AND p.source <> 'demo' AND a.whatsapp <> '' ORDER BY p.id DESC LIMIT 1", ARRAY_A); $p['url'] = ec_project_get($p['id'], 'tr')['url'];
 add_option('e2e20_yedek', ['t' => get_option('ec_tracking', null), 'c' => get_option('ec_contact', null)]); update_option('ec_tracking', ['ga4' => 'G-TEST000', 'pixel' => '111']); update_option('ec_contact', ['whatsapp' => '905000000000']);
 echo json_encode(['r' => $r, 'd' => $d, 'p' => $p, 'admin' => get_users(['role' => 'administrator', 'number' => 1])[0]->ID]);`).split('\n').pop());
const GERI = `global $wpdb; $y = get_option('e2e20_yedek'); if (is_array($y)) { foreach (['t' => 'ec_tracking', 'c' => 'ec_contact'] as $k => $o) { $y[$k] === null ? delete_option($o) : update_option($o, $y[$k]); } delete_option('e2e20_yedek'); }`;
const temizle = () => wp(`global $wpdb; $wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE '%transient%ec_st_%' OR option_name LIKE '%transient%ec_rl%'"); $wpdb->query("CREATE TABLE IF NOT EXISTS e2e20_stats AS SELECT * FROM " . ec_table('stats') . " WHERE listing_id IN (${[I.r.id, I.d.id].join(',')},300000000${I.p.id})"); $wpdb->query("DELETE FROM " . ec_table('stats') . " WHERE listing_id IN (${I.r.id},${I.d.id})");`);
const satir = (id) => JSON.parse(wp(`global $wpdb; echo json_encode($wpdb->get_row("SELECT SUM(views) v, SUM(telshow) s, SUM(tel) t, SUM(wa) w, SUM(share) p FROM " . ec_table('stats') . " WHERE listing_id = ${id}", ARRAY_A));`).split('\n').pop());
const cerez = (uid) => JSON.parse(wp(`$e = time() + 3600; $k = WP_Session_Tokens::get_instance(${uid})->create($e); echo json_encode([LOGGED_IN_COOKIE, wp_generate_auth_cookie(${uid}, $e, 'logged_in', $k)]);`).split('\n').pop());
async function ac(izin, { uid = 0, mobil = false, ekip = false } = {}) {
  const b = await chromium.launch(); const c = await b.newContext(mobil ? devices['iPhone 13'] : { viewport: { width: 1440, height: 900 }, userAgent: UA });
  await c.addCookies([{ name: 'ac_consent', value: izin, domain: 'localhost', path: '/' }]);
  if (uid) { const [n, v] = cerez(uid); await c.addCookies([{ name: n, value: encodeURIComponent(v), domain: 'localhost', path: '/' }]); }
  const dis = [];
  await c.route(/^https?:\/\/(?!localhost)/, (r) => { dis.push(r.request().url()); /googletagmanager/.test(r.request().url())
    ? r.fulfill({ contentType: 'text/javascript', body: `document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href]');if(a&&/^https?:/.test(a.href)&&a.hostname!==location.hostname)gtag('event','click',{link_url:a.href,outbound:true});},false);` }) : r.abort(); });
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
  t('2. telefon tıklaması = yalnız phone_call_start', g.length === 1 && g[0][0] === 'phone_call_start' && s.join() === 'tel', JSON.stringify([g, s]));
  [g, s] = await say('', () => p.click(yan + 'a.wa'));
  t('WhatsApp = yalnız whatsapp_start; otomatik "outbound click" ikinci kez saymıyor', g.length === 1 && g[0][0] === 'whatsapp_start' && s.join() === 'wa', JSON.stringify([g, s]));
  t('WhatsApp bağlantısı yine de açılıyor', dis.some(u => /wa\.me|whatsapp/.test(u)));
  t('parametreler yalnız: item_id, channel, source, listing_kind', Object.keys(g[0][1]).sort().join() === 'channel,item_id,listing_kind,source' && g[0][1].source === 'side', JSON.stringify(g[0][1]));
  t('alt bilgide yardım WhatsApp\'ı var (ön koşul)', await p.locator('footer a[href*="wa.me/905000000000"]').count() === 1);
  [g, s] = await say('', () => p.click('footer a[href*="wa.me/905000000000"]'));
  t('alt bilgi WhatsApp\'ı ilan etkileşimi SAYILMAZ', !s.length && !g.some(x => x[0] === 'whatsapp_start'), JSON.stringify([g, s]));
  [g, s] = await say('', () => p.click('.sharebar .sh-whatsapp'));
  t('WhatsApp\'ta paylaş = paylaşım, iletişim değil', s.join() === 'share' && !g.some(x => x[0] === 'whatsapp_start'), JSON.stringify([g, s]));
  await p.evaluate(() => { document.getElementById('stickhead').hidden = false; });
  [g, s] = await say('', () => p.evaluate(() => document.querySelector('#stickhead [data-ct=tel]').click()));
  t('üst sabit çubuk araması: source=sticky', g.length === 1 && g[0][0] === 'phone_call_start' && g[0][1].source === 'sticky' && s.join() === 'tel', JSON.stringify([g, s]));
  o = await olay(p); const num = I.r.phone.replace(/\D/g, '').slice(-9); const kendi = JSON.stringify(o.filter(x => x[0] !== 'click'));
  t('GA verisinde telefon, wa.me adresi, mesaj metni yok', !kendi.includes(num) && !/wa\.me|text=|tel:/.test(kendi)); t('ilan sahibinin numarası GA\'nın hiçbir olayında yok (otomatik olay dahil)', !JSON.stringify(o).includes(num), JSON.stringify(o));
  t('tıklamalar talep sayılmadı (generate_lead yok)', !o.some(x => x[0] === 'generate_lead')); t('Meta Pixel\'e tıklama gitmedi (yalnız ViewContent, PageView)', (await fb(p)).every(x => ['PageView', 'ViewContent'].includes(x)), (await fb(p)).join());
  t('izin sayfadayken geri alınırsa GA durur', await p.evaluate(() => { document.cookie = 'ac_consent=a0m0;path=/'; const n = dataLayer.length; ecTrack('phone_reveal', { item_id: '1' }, true); return dataLayer.length === n; }));
  t('JS hatası yok', !p.hata.length, p.hata.join()); await b.close();
  let r = satir(I.r.id); t('sunucu: 1 görüntülenme, 1 gösterme, 1 arama, 1 WhatsApp, 1 paylaşım (12 saat tekrar kuralı)', r.v == 1 && r.s == 1 && r.t == 1 && r.w == 1 && r.p == 1, JSON.stringify(r));

  console.log('— izin YOK, örnek ilan'); temizle(); ({ b, p, dis } = await ac('a0m0')); await p.goto(I.d.url, { waitUntil: 'load' });
  await p.click('#telbtn'); await p.click('#telbtn'); await p.click(yan + 'a.wa'); await p.waitForTimeout(400);
  t('GA/Meta hiç yüklenmedi, hiç olay yok', !dis.some(u => /google|facebook/.test(u)) && !(await olay(p)).length, dis.join()); r = satir(I.d.id);
  t('iç sayaç çalışıyor (kişisel veri yok: yalnız ilan no + olay adı)', r.s == 1 && r.t == 1 && r.w == 1 && (await p.evaluate(() => window.__b.every(x => Object.keys(JSON.parse(x)).join() === 'id,ev')))); await b.close();
  console.log('— izin VAR, örnek ilan + telefon görünümü'); ({ b, p } = await ac('a1m0', { mobil: true })); await p.goto(I.d.url, { waitUntil: 'load' }); await p.waitForTimeout(400);
  await p.evaluate(() => { document.querySelector('.mbar [data-ct=tel]').click(); document.querySelector('.mbar [data-ct=wa]').click(); }); await p.waitForTimeout(300); o = await olay(p);
  t('örnek ilan: tüm olaylar listing_kind=sample', o.length === 3 && o.every(x => x[1].listing_kind === 'sample') && o.slice(1).every(x => x[1].source === 'mobile_bar'), JSON.stringify(o)); await b.close();

  console.log('— sahip, yönetici, ekip tarayıcısı'); temizle();
  for (const [ad, sec] of [['ilanın sahibi', { uid: I.r.uid }], ['site yöneticisi', { uid: I.admin }], ['işaretli ekip tarayıcısı (çıkış yapmış)', { ekip: true }]]) {
    ({ b, p } = await ac('a1m1', sec)); await p.goto(I.r.url, { waitUntil: 'load' }); await p.click('#telbtn'); await p.click('#telbtn'); await p.click(yan + 'a.wa'); await p.waitForTimeout(300);
    t(ad + ': hiçbir olay ve sayaç yok', !(await olay(p)).filter(x => x[0] !== 'click').length && !(await beacon(p)).length, JSON.stringify([await olay(p), await beacon(p)]));
    if (sec.uid) { const st = await p.evaluate((id) => fetch('/api/v1/stats', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: +id, ev: 'tel' }) }).then(r => r.status), I.r.id); t(ad + ': sunucu da saymıyor', st === 204 && !(+satir(I.r.id).t), JSON.stringify([st, satir(I.r.id)])); }
    await b.close(); }
  ({ b, p } = await ac('a1m1', { uid: I.d.uid })); await p.goto(I.r.url, { waitUntil: 'load' }); await p.click('#telbtn'); await p.waitForTimeout(300); t('başka üye normal ziyaretçi gibi sayılır', (await beacon(p)).join() === 'view,telshow'); await b.close();
  ({ b, p } = await ac('a1m1')); await p.goto(I.r.url + '?olcum=kapat'); t('?olcum=kapat tarayıcıyı ölçüm dışı bırakır', await p.evaluate(() => ecTeam())); await p.goto(I.r.url + '?olcum=ac'); t('?olcum=ac geri açar', !(await p.evaluate(() => ecTeam()))); await b.close();

  console.log('— talep (lead) yalnız form gerçekten gönderilince + proje'); ({ b, p } = await ac('a1m1')); let yanit = 422;
  await p.route('**/api/v1/listings/*/lead*', (q) => q.fulfill({ status: yanit, contentType: 'application/json', body: '{"message":"x"}' })); await p.goto(I.r.url, { waitUntil: 'load' });
  const f = 'form[data-lead]:not([data-kind=video]) '; await p.fill(f + '[name=name]', 'Deneme Kişi'); await p.fill(f + '[name=phone]', '05330000001'); await p.check(f + '[name=consent]', { force: true }); await p.click(f + 'button[type=submit]'); await p.waitForTimeout(400);
  t('form hata verince generate_lead yok', !(await olay(p)).some(x => x[0] === 'generate_lead')); yanit = 201; await p.click(f + 'button[type=submit]'); await p.waitForTimeout(400); o = (await olay(p)).filter(x => x[0] === 'generate_lead');
  t('form gidince 1 generate_lead, kişisel veri yok', o.length === 1 && !/Deneme|0533/.test(JSON.stringify(o)) && o[0][1].listing_kind === 'real', JSON.stringify(o));
  await p.goto(I.p.url, { waitUntil: 'load' }); await p.waitForTimeout(300); await p.click(yan + 'a.wa, .panel.sticky a.wa'); await p.waitForTimeout(300); o = (await olay(p)).filter(x => x[0] === 'whatsapp_start');
  t('proje sayfası: whatsapp_start, listing_kind=real', o.length === 1 && o[0][1].listing_kind === 'real', JSON.stringify(o)); await b.close();
} catch (e) { t('beklenmeyen hata', false, e.message); }
  wp(GERI + ` $S = ec_table('stats'); $wpdb->query("DELETE FROM $S WHERE listing_id IN (${I.r.id},${I.d.id})"); $wpdb->query("REPLACE INTO $S (listing_id,day,views,telshow,tel,wa,share,fav) SELECT listing_id,day,views,telshow,tel,wa,share,fav FROM e2e20_stats"); $wpdb->query("DROP TABLE e2e20_stats");`); sonuc(); })();
