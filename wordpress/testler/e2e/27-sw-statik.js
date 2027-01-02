// AC-003 P2: service worker'ın dosya kasasına yalnız herkese açık yanıt girer. Gerçek Chromium; başlıkları ayarlanabilen sentetik dosyalar.
// Önce 1.56.6'nın worker'ı (git'ten) kurulur: hata gerçekten görülmeli. Sonra yeni worker'a geçilir.
const { chromium } = require('playwright'); const http = require('http'); const { execSync } = require('child_process'); const { t, sonuc } = require('./ortak');
const ESKI = process.env.ESKI || 'bdb841d';
const eskiJs = execSync(`git show ${ESKI}:wordpress/wp-content/themes/adacasa-theme/inc/pwa.php`, { cwd: __dirname, encoding: 'utf8' }).split("<<<'JS'\n")[1].split('\nJS;')[0];
const YOL = ['/medya/sen', '/tema/sen', '/ek/sen', '/wp-content/uploads/sen', '/wp-content/themes/x/sen'], UZ = ['svg', 'css', 'js'];
const TUR = { svg: 'image/svg+xml', css: 'text/css', js: 'text/javascript' }, CC = { acik: 'public, max-age=60', ozel: 'private, max-age=60', yok: 'private, no-store', ns: 'no-store' };
let eski = true, kapali = false; const zorla = {}; let surum = 1, sayac = {};
const v = http.createServer((q, r) => {
  if (kapali) return q.socket.destroy(); const yol = q.url.split('?')[0]; const m = yol.match(/sen-(\w+)\.(\w+)$/);
  if (m) { sayac[yol] = (sayac[yol] || 0) + 1; const z = zorla[yol] || {}; r.writeHead(z.kod || 200, { 'Content-Type': TUR[m[2]], 'Cache-Control': z.cc || CC[m[1]] || CC.acik }); return r.end(`/* surum ${surum} */`); }
  const y = http.request({ host: '127.0.0.1', port: 8080, path: q.url, method: q.method, headers: { ...q.headers, host: 'localhost:8080', 'accept-encoding': 'identity' } }, c => {
    if (yol === '/sw.js' && eski) { let s = ''; c.on('data', d => s += d); c.on('end', () => { r.writeHead(200, { 'Content-Type': 'application/javascript', 'Cache-Control': 'no-cache', 'Service-Worker-Allowed': '/' }); r.end(s.match(/^const CFG = .*$/m)[0].replace(/"v":"[^"]+"/, '"v":"eski"') + '\n' + eskiJs); }); return; }
    const h = { ...c.headers }; if (zorla[yol]) h['cache-control'] = zorla[yol].cc; r.writeHead(c.statusCode, h); c.pipe(r); }); y.on('error', () => r.destroy()); q.pipe(y); });
(async () => {
  await new Promise(o => v.listen(8097, o)); const A = 'http://localhost:8097'; const b = await chromium.launch(); const c = await b.newContext(); const p = await c.newPage(); const hata = []; p.on('pageerror', e => hata.push(e.message)); c.on('serviceworker', w => w.on('console', m => m.type() === 'error' && hata.push('sw ' + m.text())));
  await c.route(u => !u.href.startsWith(A), r => r.abort());
  const al = (u) => p.evaluate(u => fetch(u, { cache: 'no-store' }).then(async r => r.status + ' ' + (await r.text())).catch(() => 'AG YOK'), u);
  const kasa = () => p.evaluate(async () => { const o = {}; for (const k of await caches.keys()) if (k.startsWith('ac-static')) for (const r of await (await caches.open(k)).keys()) { const u = new URL(r.url); o[u.pathname + u.search] = k; } return o; });
  const bekle = (ms = 500) => p.waitForTimeout(ms);
  const liste = (ad) => YOL.flatMap(y => UZ.map(u => `${y}-${ad}.${u}`));
  const hepsi = async (l) => { for (const u of l) await al(u); await bekle(); };
  try {
    await p.goto(A + '/tr/sss/'); await p.evaluate(async () => { await navigator.serviceWorker.register('/sw.js'); await navigator.serviceWorker.ready; for (let i = 0; i < 50 && !navigator.serviceWorker.controller; i++) await new Promise(z => setTimeout(z, 100)); });
    await hepsi([...liste('acik'), ...liste('ozel'), ...liste('yok'), ...liste('ns')]); let k = await kasa();
    t('önce: eski worker private/no-store dosyaları saklıyordu (hata gerçek)', [...liste('ozel'), ...liste('yok'), ...liste('ns')].every(u => u in k), Object.keys(k).length);
    // geçiş; ön yükleme dosyalarından biri bu sırada private
    const on = Object.keys(k).find(u => /icon-192/.test(u)) || '/tema/assets/img/icon-192.png'; zorla[on.split('?')[0]] = { cc: 'private, no-store' }; eski = false;
    await p.evaluate(async () => { const r = await navigator.serviceWorker.getRegistration(); await r.update(); for (let i = 0; i < 80 && (r.installing || r.waiting); i++) await new Promise(z => setTimeout(z, 100)); }); await bekle(1200); k = await kasa();
    t('geçişte eski kasa ve içindeki özel dosyalar silindi', !Object.values(k).includes('ac-static-eski') && !Object.keys(k).some(u => /sen-/.test(u)), JSON.stringify(k));
    t('ön yükleme: açık dosyalar var, private olan yok', Object.keys(k).some(u => /main\.css/.test(u)) && Object.keys(k).some(u => /main\.js/.test(u)) && !(on in k), JSON.stringify(k));
    await hepsi([...liste('acik'), ...liste('ozel'), ...liste('yok'), ...liste('ns'), '/medya/sen-acik.svg?imza=abc', '/medya/sen-acik.svg?token=1&ver=2', '/medya/sen-acik.svg?ver=9']); k = await kasa();
    t('açık dosyalar 5 yol × 3 tür saklandı', liste('acik').every(u => u in k), JSON.stringify(Object.keys(k)));
    t('private / no-store hiç saklanmadı (45 adres)', ![...liste('ozel'), ...liste('yok'), ...liste('ns')].some(u => u in k), JSON.stringify(Object.keys(k)));
    t('imzalı/jetonlu adres saklanmadı, ?ver saklandı', !Object.keys(k).some(u => /imza|token/.test(u)) && '/medya/sen-acik.svg?ver=9' in k);
    // açık → özel, açık → silindi, geçici 500
    zorla['/medya/sen-acik.css'] = { cc: 'private' }; zorla['/ek/sen-acik.js'] = { cc: CC.acik, kod: 404 }; zorla['/tema/sen-acik.svg'] = { cc: CC.acik, kod: 500 }; surum = 2;
    await hepsi(['/medya/sen-acik.css', '/ek/sen-acik.js', '/tema/sen-acik.svg', '/tema/sen-acik.css']); k = await kasa();
    t('sonradan private olan ve silinen dosyanın kopyası atıldı', !('/medya/sen-acik.css' in k) && !('/ek/sen-acik.js' in k));
    t('geçici 500 iyi kopyayı silmedi', '/tema/sen-acik.svg' in k);
    t('açık dosya arka planda tazelendi', /surum 2/.test(await al('/tema/sen-acik.css')));
    kapali = true;
    t('çevrimdışı: açık dosyalar açılır', (await Promise.all(['/wp-content/uploads/sen-acik.svg', '/tema/sen-acik.css', '/ek/sen-acik.css'].map(al))).every(x => /^200/.test(x)));
    t('çevrimdışı: özel, atılan ve jetonlu dosyalar gelmez', (await Promise.all(['/medya/sen-ozel.svg', '/tema/sen-yok.css', '/ek/sen-ns.js', '/medya/sen-acik.css', '/medya/sen-acik.svg?imza=abc'].map(al))).every(x => x === 'AG YOK'));
    t('hata yok', !hata.length, hata.join(' | '));
  } catch (e) { t('beklenmeyen hata', false, e.stack); } finally { await b.close(); v.close(); } sonuc(); process.exit(0);
})();
