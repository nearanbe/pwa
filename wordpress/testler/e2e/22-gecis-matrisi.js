// AC-003 geçiş matrisi: GERÇEK eski (f7ce8b3) ve yeni sürümün ürettiği HTML × main.js birleşimleri.
// Eski sürüm ayrı klasörde aynı yerel veritabanıyla 8082'de çalışır (ESKI_PORT); HTML oradan, main.js git'ten alınır.
const { chromium, devices } = require('playwright'); const http = require('http'); const { execSync } = require('child_process'); const fs = require('fs'); const path = require('path');
const { BASE, t, wp, sonuc } = require('./ortak');
if (!/^http:\/\/(localhost|127\.0\.0\.1)(:|\/|$)/.test(BASE) || !/^[0-9a-f-]{36}$/.test(wp("echo get_option('ec_test_db');").split('\n').pop())) { console.error('Yalnız işaretli yerel ortamda çalışır.'); process.exit(2); }
const PORT = +(process.env.ESKI_PORT || 8082), KOK = path.resolve(__dirname, '../../..'), JS = 'wordpress/wp-content/themes/adacasa-theme/assets/js/main.js';
const js = { eski: execSync('git show f7ce8b3:' + JS, { cwd: KOK }).toString(), yeni: fs.readFileSync(path.join(KOK, JS), 'utf8') };
const al = (yol) => new Promise((ok, no) => http.get({ host: '127.0.0.1', port: PORT, path: yol, headers: { Host: new URL(BASE).host, 'User-Agent': 'Mozilla/5.0' } }, (r) => { let b = ''; r.setEncoding('utf8'); r.on('data', x => b += x); r.on('end', () => ok({ s: r.statusCode, b })); }).on('error', no));
const I = JSON.parse(wp(`global $wpdb; $L = ec_table('listings'); $A = ec_table('agents'); $r = $wpdb->get_row("SELECT l.id, a.phone FROM $L l JOIN $A a ON a.id = l.agent_id WHERE l.status = 'published' AND a.phone <> '' AND a.whatsapp <> '' " . ec_index_real_where('l') . " ORDER BY l.id DESC LIMIT 1", ARRAY_A); $r['url'] = ec_listing_get($r['id'], 'tr')['url'];
 $p = $wpdb->get_row("SELECT p.id, p.name, a.phone FROM " . ec_table('projects') . " p JOIN $A a ON a.id = p.agent_id WHERE p.status = 'published' AND a.whatsapp <> '' ORDER BY p.source = 'demo', p.id DESC LIMIT 1", ARRAY_A); $p['url'] = ec_url_project((int) $p['id'], ec_slugify($p['name']), 'tr');
 add_option('e2e22_yedek', ['t' => get_option('ec_tracking', null)]); update_option('ec_tracking', ['ga4' => 'G-TEST000', 'pixel' => '111']); echo json_encode(['ilan' => $r, 'proje' => $p]);`).split('\n').pop());
// Google/Meta'nın otomatik dinleyicileri: dört noktada tıklanan bağlantının adresini toplar
const TAKLIT = `window.__sizan=window.__sizan||[];[[window,true],[window,false],[document,true],[document,false]].forEach(function(x){['click','auxclick'].forEach(function(n){x[0].addEventListener(n,function(e){var a=e.target.closest&&e.target.closest('a[href]');if(a)window.__sizan.push((x[0]===window&&x[1]?'WK ':'')+a.href);},x[1]);});});`;
const SEC = { sticky: '#stickhead', mobil: '.mbar', galeri: '.gv-acts', yan: '#iletisim .row' };
(async () => { const b = await chromium.launch(); try {
  for (const [ad, x] of Object.entries(I)) for (const [h, j] of [['eski', 'eski'], ['eski', 'yeni'], ['yeni', 'eski'], ['yeni', 'yeni']]) {
    const c = await b.newContext({ viewport: { width: 1440, height: 900 }, userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36' });
    await c.addCookies([{ name: 'ac_consent', value: 'a1m1', domain: 'localhost', path: '/' }]); const yol = new URL(x.url).pathname, acilan = [];
    await c.route(/^https?:\/\/(?!localhost)/, (r) => /googletagmanager|fbevents/.test(r.request().url()) ? r.fulfill({ contentType: 'text/javascript', body: TAKLIT }) : r.abort());
    await c.route(u => u.pathname === yol, async (r) => { if (h === 'yeni') return r.continue(); const y = await al(yol); r.fulfill({ status: y.s, contentType: 'text/html; charset=utf-8', body: y.b }); });
    await c.route(/assets\/js\/main\.js/, (r) => r.fulfill({ contentType: 'text/javascript', body: js[j] }));
    await c.route('**/api/v1/stats', (r) => r.fulfill({ status: 204 }));
    await c.addInitScript(() => { window.__b = []; navigator.sendBeacon = (u, d) => { d.text().then(z => window.__b.push(JSON.parse(z).ev)); return true; }; window.__varsayilan = 0;
      window.addEventListener('click', (e) => { const a = e.target.closest && e.target.closest('a[href]'); if (a && /^(tel:|https:\/\/wa\.me)/.test(a.href)) setTimeout(() => { if (!e.defaultPrevented) window.__varsayilan++; }); }, true); });
    const p = await c.newPage(); const hata = []; p.on('pageerror', e => hata.push(e.message)); await p.goto(x.url, { waitUntil: 'load' }); await p.waitForTimeout(400); const K = `[${ad}] HTML ${h} + JS ${j}: `;
    const kosul = await p.evaluate(() => [!!window.ecLinkGuard, !!document.querySelector('[data-ct]')]); t(K + 'sayfa gerçekten ' + h + ' sürüm', kosul.every(v => v === (h === 'yeni')), kosul.join());
    let n = 0, dogru = 0, ayrinti = [];
    for (const [kaynak, s] of Object.entries(SEC)) for (const tur of ['tel', 'wa']) {
      const r = await p.evaluate(async ([s, tur]) => { const a = document.querySelector(s + (tur === 'tel' ? ' a[href^="tel:"]' : ' a.wa')); if (!a) return null; const once = window.__b.length, g = (window.dataLayer || []).length, v = window.__varsayilan; a.click(); await new Promise(z => setTimeout(z, 60));
        return { b: window.__b.slice(once), g: (window.dataLayer || []).slice(g).map(q => Array.from(q)).filter(q => q[0] === 'event').map(q => q[1]), v: window.__varsayilan - v }; }, [s, tur]);
      if (!r) continue; n++; const bek = j === 'yeni' ? [tur === 'tel' ? 'telcall' : 'wa', h === 'eski' ? '' : tur === 'tel' ? 'phone_call_start' : 'whatsapp_start'] : h === 'eski' ? [tur, ''] : ['', '']; const ok = r.b.join() === bek[0] && r.g.join() === bek[1] && r.v === 1; if (ok) dogru++; else ayrinti.push([kaynak, tur, r]);
    }
    t(K + `${n} iletişim düğmesinin hepsi açılıyor; ` + (j === 'yeni' ? (h === 'eski' ? 'iç sayaçta 1 kez, dış ölçüme (GA/Meta) hiç gitmiyor' : 'her biri tam 1 kez ve doğru türde sayılıyor') : h === 'eski' ? 'eski sayım aynen' : 'sayılmıyor (yanlış ya da çift sayım yok)'), n >= 5 && dogru === n, n + ' ' + JSON.stringify(ayrinti));
    const alt = await p.evaluate(async () => { const a = document.createElement('a'); a.href = 'https://wa.me/905000000000'; a.textContent = 'x'; a.target = '_blank'; document.querySelector('footer').appendChild(a); const o = window.__b.length; a.click(); await new Promise(z => setTimeout(z, 60)); return window.__b.slice(o).join(); });
    if (j === 'yeni') t(K + 'alt bilgi/yardım WhatsApp\'ı ilan etkileşimi sayılmıyor', alt === '', alt);
    const tum = (await p.evaluate(() => window.__sizan || [])).filter(u => /tel:|wa\.me/.test(u)); const korumali = h === 'yeni' || j === 'yeni', gecici = h === 'eski' && j === 'yeni';
    // Eski HTML'de koruma main.js'ten kurulur. Dış betik daha önce yüklendiyse yalnız window+yakalama dinleyicisi (WK) önce davranabilir;
    // JS ile kapatılamaz, HTML'in önbellekten hemen temizlenmesiyle kapanır. Belge düzeyindeki dinleyiciler her sırada korunur.
    const s = gecici ? tum.filter(u => !u.startsWith('WK ')) : tum; if (gecici) console.log('  bilgi: ' + K + 'window+yakalama dinleyicisine ulaşan: ' + (tum.length - s.length));
    t(K + (korumali ? 'telefon/WhatsApp adresi ' + (gecici ? 'belge düzeyindeki dış dinleyicilere' : 'hiçbir dış dinleyiciye') + ' ulaşmıyor' : 'karşı kanıt: korumasız eski sürümde adres dinleyiciye ulaşıyor (bugünkü canlı durum)'), korumali ? !s.length : s.length > 0, s.length);
    t(K + 'JS hatası yok', !hata.length, hata.join()); await c.close();
  }
} catch (e) { t('beklenmeyen hata', false, e.message); } finally { await b.close(); wp("$y = get_option('e2e22_yedek'); $y['t'] === null ? delete_option('ec_tracking') : update_option('ec_tracking', $y['t']); delete_option('e2e22_yedek');"); } sonuc(); })();
