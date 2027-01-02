// AC-003: CDN'de kalan eski HTML yeni service worker kasasına yazılmaz ve çevrimdışı geri dönmez.
// Gerçek eski (f7ce8b3, 8082) ve yeni (8080) sürüm; adres başına "CDN'de eski" listesi. Her dil ayrı tarayıcı bağlamında, eşzamanlı.
// Sıra: eski sürüm kurulu → yayın (yeni worker) → A'lar CDN'den eski, B'ler yeni → çevrimdışı A ve B → temizlikten sonra A yeni → çevrimdışı A
const { chromium } = require('playwright'); const http = require('http'); const { t, wp, sonuc } = require('./ortak');
if (!/^[0-9a-f-]{36}$/.test(wp("echo get_option('ec_test_db');").split('\n').pop())) { console.error('Yalnız işaretli yerel ortamda çalışır.'); process.exit(2); }
const L = ['tr', 'en', 'ru', 'de', 'ar'];
const V = JSON.parse(wp(`global $wpdb; add_option('e2e24_yedek', ['t' => get_option('ec_tracking', null)]); update_option('ec_tracking', ['ga4' => 'G-TEST000', 'pixel' => '']);
 $l = $wpdb->get_col("SELECT l.id FROM " . ec_table('listings') . " l JOIN " . ec_table('agents') . " a ON a.id = l.agent_id WHERE l.status = 'published' AND a.phone <> '' AND a.whatsapp <> '' ORDER BY l.id DESC LIMIT 2");
 $p = $wpdb->get_var("SELECT id FROM " . ec_table('projects') . " WHERE status = 'published' ORDER BY id DESC LIMIT 1"); $o = [];
 foreach (['tr','en','ru','de','ar'] as $d) $o[$d] = ['A' => ec_listing_get($l[0], $d)['url'], 'P' => ec_project_get($p, $d)['url'], 'B' => ec_listing_get($l[1], $d)['url']]; echo json_encode($o);`).split('\n').pop());
let faz = 1, kapali = new Set(); const eskiYol = new Set(L.flatMap(d => [V[d].A, V[d].P]).map(u => new URL(u).pathname));
const vekil = http.createServer((q, r) => { const dil = (q.headers['user-agent'] || '').match(/DIL-(\w\w)/)?.[1]; if (kapali.has(dil)) return q.socket.destroy();
  const eski = faz === 1 || (faz === 2 && eskiYol.has(q.url.split('?')[0]));
  const y = http.request({ host: '127.0.0.1', port: eski ? 8082 : 8080, path: q.url, method: q.method, headers: { ...q.headers, host: 'localhost:8080' } }, c => { r.writeHead(c.statusCode, c.headers); c.pipe(r); }); y.on('error', () => r.destroy()); r.on('close', () => y.destroy()); q.pipe(y); });
const cevrim = { tr: 'Çevrimdışısınız', en: 'You are offline', ru: 'Нет подключения', de: 'Sie sind offline', ar: 'أنت غير متصل بالإنترنت' };
(async () => { await new Promise(o => vekil.listen(8086, '127.0.0.1', o)); const b = await chromium.launch({ args: ['--host-resolver-rules=MAP localhost:8080 127.0.0.1:8086'] });
 const S = {}; try {
  const ac = async (d) => { const c = await b.newContext({ viewport: { width: 1440, height: 900 }, userAgent: `Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36 DIL-${d}` });
    await c.addCookies([{ name: 'ac_consent', value: d === 'en' ? 'a0m0' : 'a1m0', domain: 'localhost', path: '/' }]); // İngilizcede izin yok
    await c.route(/^https?:\/\/(?!localhost)/, r => /googletagmanager/.test(r.request().url()) ? r.fulfill({ contentType: 'text/javascript', body: '' }) : r.abort());
    await c.addInitScript(() => { window.__b = []; navigator.sendBeacon = (u, x) => { x.text().then(z => window.__b.push(JSON.parse(z).ev)); return true; }; });
    const p = await c.newPage(); p.setDefaultNavigationTimeout(40000); S[d] = { c, p, hata: [] }; p.on('pageerror', e => S[d].hata.push(e.message)); };
  const git = async (d, u) => { const p = S[d].p; await p.goto(u, { waitUntil: 'load' }).catch(() => {}); await p.waitForTimeout(500); return p.evaluate(() => ({ surum: document.querySelector('meta[name=ac-surum]')?.content || '', koruma: !!window.ecLinkGuard, baslik: document.title, dir: document.documentElement.dir, ilan: !!document.querySelector('#iletisim') })); };
  const kasa = (d) => S[d].p.evaluate(async () => { const o = {}; for (const k of await caches.keys()) if (k.startsWith('ac-pages')) { const c = await caches.open(k); for (const r of await c.keys()) o[decodeURI(new URL(r.url).pathname)] = /name="ac-surum"/.test(await (await c.match(r)).text()); } return o; });
  const dene = (u) => decodeURI(new URL(u).pathname);
  await Promise.all(L.map(async d => { await ac(d); const v = V[d], p = S[d].p; await git(d, v.A); await p.evaluate(() => Promise.race([navigator.serviceWorker.ready, new Promise(z => setTimeout(z, 8000))])); await git(d, v.A); S[d].k1 = await kasa(d); }));
  t('hazırlık: eski worker eski A sayfasını saklamıştı (5 dil)', L.every(d => S[d].k1[dene(V[d].A)] === false), JSON.stringify(L.map(d => S[d].k1)));
  faz = 2;
  await Promise.all(L.map(async d => { const v = V[d], p = S[d].p, s = S[d];
    s.g = await git(d, v.B); await p.evaluate(async () => { const r = await navigator.serviceWorker.getRegistration(); await r.update().catch(() => {}); for (let i = 0; i < 50 && (r.installing || r.waiting); i++) await new Promise(z => setTimeout(z, 100)); }); await p.waitForTimeout(500);
    s.a = await git(d, v.A); s.pr = await git(d, v.P); s.b = await git(d, v.B); await p.waitForTimeout(300); s.k = await kasa(d); }));
  for (const d of L) { const s = S[d], v = V[d];
    t(`${d}: A ilanı ve proje CDN'den eski geldi, B yeni (senaryo gerçek)`, !s.a.surum && !s.pr.surum && s.a.ilan && !!s.b.surum && s.b.koruma, JSON.stringify([s.a, s.pr, s.b]));
    t(`${d}: yeni worker kasasında eski HTML yok, B var`, !(dene(v.A) in s.k) && !(dene(v.P) in s.k) && s.k[dene(v.B)] === true && Object.values(s.k).every(Boolean), JSON.stringify(s.k)); }
  kapali = new Set(L);
  await Promise.all(L.map(async d => { const v = V[d], s = S[d]; s.oa = await git(d, v.A); s.op = await git(d, v.P); s.ob = await git(d, v.B);
    s.tik = await s.p.evaluate(async () => { const a = document.querySelector('#iletisim .row a.wa'); if (!a) return null; const g = (window.dataLayer || []).length; window.__b.length = 0; const acildi = a.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, view: window })) ? 1 : 0; await new Promise(z => setTimeout(z, 150)); return { js: (performance.getEntriesByType('resource').find(x => /main\.js/.test(x.name)) || {}).name, sekme: typeof window.EC_TRK, acildi, b: window.__b.join(), ga: (window.dataLayer || []).slice(g).map(q => Array.from(q)).filter(q => q[0] === 'event').map(q => q[1]).join() }; }); }));
  for (const d of L) { const s = S[d], iz = d !== 'en';
    t(`${d}: çevrimdışı A ve proje → kendi dilinde çevrimdışı ekranı, eski sayfa değil`, [s.oa, s.op].every(x => x.baslik.startsWith(cevrim[d]) && !x.ilan && (d !== 'ar' || x.dir === 'rtl')), JSON.stringify([s.oa, s.op]));
    t(`${d}: çevrimdışı B → yeni korumalı sayfa; düğme açılır, ${iz ? 'izin var: 1 olay' : 'izin yok: GA olayı yok'}`, !!s.ob.surum && s.ob.koruma && s.tik && s.tik.acildi === 1 && s.tik.ga === (iz ? 'whatsapp_start' : ''), JSON.stringify([s.ob, s.tik])); }
  faz = 3; kapali = new Set();
  await Promise.all(L.map(async d => { S[d].a3 = await git(d, V[d].A); await S[d].p.waitForTimeout(300); })); kapali = new Set(L);
  await Promise.all(L.map(async d => { S[d].o3 = await git(d, V[d].A); }));
  t('önbellek temizliğinden sonra A yeni gelir, saklanır ve çevrimdışı yeni hâliyle açılır (5 dil)', L.every(d => S[d].a3.surum && S[d].o3.surum && S[d].o3.koruma), JSON.stringify(L.map(d => [S[d].a3.surum, S[d].o3])));
  // Oturum: üyenin sayfası ve kişisel sayfalar hiç saklanmaz
  kapali = new Set(); const uye = JSON.parse(wp(`$u = get_users(['number' => 1, 'role' => 'administrator'])[0]; $e = time() + 3600; echo json_encode([[LOGGED_IN_COOKIE, wp_generate_auth_cookie($u->ID, $e, 'logged_in')]]);`).split('\n').pop());
  await S.tr.c.addCookies(uye.map(([name, value]) => ({ name, value: encodeURIComponent(value), domain: 'localhost', path: '/' }))); await S.tr.p.evaluate(async () => { for (const k of await caches.keys()) if (k.startsWith('ac-pages')) await caches.delete(k); });
  await git('tr', V.tr.B); const uyeMi = await S.tr.p.evaluate(() => /logged-in|admin-bar/.test(document.body.className)); await git('tr', 'http://localhost:8080/tr/favoriler/'); await S.tr.p.waitForTimeout(400); const ks = await kasa('tr');
  t('giriş yapmış üyenin sayfası ve favoriler saklanmadı', uyeMi && Object.keys(ks).length === 0, JSON.stringify([uyeMi, ks]));
  t('JS hatası yok', L.every(d => !S[d].hata.length), JSON.stringify(L.map(d => S[d].hata)));
 } catch (e) { t('beklenmeyen hata', false, e.stack); } finally { await b.close(); vekil.close(); wp("$y = get_option('e2e24_yedek'); $y['t'] === null ? delete_option('ec_tracking') : update_option('ec_tracking', $y['t']); delete_option('e2e24_yedek');"); } sonuc(); process.exit(0); })();
