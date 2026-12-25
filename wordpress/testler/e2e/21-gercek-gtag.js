// AC-003: GERÇEK gtag.js (G-0TRGGZ2NNR için Google'ın verdiği dosya) yerel sayfada; google-analytics.com istekleri yakalanır ve
// 204 ile yanıtlanır (Google'a veri GİTMEZ). Önce: curl -o /tmp/gtag.js "https://www.googletagmanager.com/gtag/js?id=G-0TRGGZ2NNR"
const { chromium, devices } = require('playwright'); const { BASE, t, wp, sonuc } = require('./ortak.js'); const fs = require('fs');
if (!/^http:\/\/(localhost|127\.0\.0\.1)(:|\/|$)/.test(BASE)) process.exit(2);
const G = 'G-0TRGGZ2NNR', JS = fs.readFileSync('/tmp/gtag.js', 'utf8');
if (!/^[0-9a-f-]{36}$/.test(wp("echo get_option('ec_test_db');").split('\n').pop())) { console.error('Sınama veritabanı işareti (ec_test_db) yok.'); process.exit(2); }
const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
const I = JSON.parse(wp(`global $wpdb; $A = ec_table('agents'); $L = ec_table('listings');
 $r = $wpdb->get_row("SELECT l.id, a.wp_user_id uid, a.whatsapp wa, a.phone FROM $L l JOIN $A a ON a.id = l.agent_id WHERE l.status = 'published' AND a.whatsapp <> '' AND a.phone <> '' AND a.wp_user_id > 0 " . ec_index_real_where('l') . " ORDER BY l.id DESC LIMIT 1", ARRAY_A); $r['url'] = ec_listing_get((int) $r['id'], 'tr')['url'];
 $p = $wpdb->get_row("SELECT p.id FROM " . ec_table('projects') . " p JOIN $A a ON a.id = p.agent_id WHERE p.status = 'published' AND a.whatsapp <> '' ORDER BY p.id DESC LIMIT 1", ARRAY_A);
 add_option('e2e21_yedek', ['t' => get_option('ec_tracking', null), 'c' => get_option('ec_contact', null)]); update_option('ec_tracking', ['ga4' => '${G}', 'pixel' => '']); update_option('ec_contact', ['whatsapp' => '905000000000']);
 echo json_encode(['r' => $r, 'p' => ec_project_get($p['id'], 'tr')['url']]);`).split('\n').pop());
const GERI = `$y = get_option('e2e21_yedek'); if (is_array($y)) { foreach (['t' => 'ec_tracking', 'c' => 'ec_contact'] as $k => $o) { $y[$k] === null ? delete_option($o) : update_option($o, $y[$k]); } delete_option('e2e21_yedek'); }`;
async function ac(izin, mobil, korumasiz) {
  const b = await chromium.launch(); const c = await b.newContext(mobil ? devices['iPhone 13'] : { viewport: { width: 1440, height: 900 }, userAgent: UA }); const gelen = [];
  await c.addCookies([{ name: 'ac_consent', value: izin, domain: 'localhost', path: '/' }]);
  await c.route(/^https?:\/\/(?!localhost)/, (r) => { const q = r.request(), u = q.url();
    if (/googletagmanager\.com\/gtag\/js/.test(u)) return r.fulfill({ contentType: 'text/javascript', body: JS });
    if (/google-analytics|analytics\.google|doubleclick|\/collect/.test(u)) { const g = (q.postData() || '').split('\n').filter(Boolean); (g.length ? g : ['']).forEach(x => { const s = new URLSearchParams(new URL(u).search.slice(1) + '&' + x); const o = Object.fromEntries(s); gelen.push({ en: new URLSearchParams(x).get('en') || new URL(u).searchParams.get('en'), o, ham: decodeURIComponent((u + ' ' + x).replace(/\+/g, ' ').replace(/%(?![0-9a-f]{2})/gi, '')) }); }); return r.fulfill({ status: 204 }); }
    r.abort(); });
  if (korumasiz) await c.route(/^http:\/\/localhost:8080\/tr\//, async (r) => { const y = await r.fetch(); r.fulfill({ response: y, body: (await y.text()).replace('e.stopImmediatePropagation();', '') }); });
  const p = await c.newPage(); return { b, c, p, gelen };
}
const bek = (p) => p.waitForTimeout(6000); const ad = (g) => g.map(x => x.en).join(',');
// gerçek bağlantı tıklaması: preventDefault yok (gtag önlenmiş tıklamayı saymaz); hepsi yeni sekmede açılır, asıl sayfa kalır
const tikla = (p, s) => p.evaluate((s) => { const l = [...document.querySelectorAll(s)]; l.forEach(a => { a.target = '_blank'; a.click(); }); return l.length; }, s);
const HASSAS = 'a[href^="tel:"],a[href*="wa.me"],a[href*="whatsapp"],a[href^="mailto:"]';
const no = [I.r.wa, I.r.phone].map(x => String(x).replace(/\D/g, '').slice(-9)).filter(x => x.length > 6).concat('5000000000');
const temiz = (g) => { const h = g.map(x => x.ham).join('\n'), r = h.replace(/[\s().-]/g, ''); return !/wa\.me|whatsapp\.com|tel:|mailto:|text=/i.test(h) && !no.some(n => r.includes(n)); };
(async () => { try {
  const senaryo = async (isim, url, mobil, kontrol) => { const { b, p, gelen } = await ac('a1m0', mobil); await p.goto(url, { waitUntil: 'load' }); await bek(p);
    const n = await tikla(p, HASSAS); await bek(p); const ilk = gelen.length;
    if (kontrol) { await p.evaluate(() => { const a = document.createElement('a'); a.href = 'https://example.com/kontrol'; a.id = 'kntrl'; a.textContent = 'x'; document.body.appendChild(a); }); await tikla(p, '#kntrl'); await bek(p); t('kontrol: gerçek gtag dış bağlantı tıklamasını otomatik gönderiyor (test anlamlı)', gelen.some(x => x.en === 'click' && /example\.com/.test(x.ham)), ad(gelen)); }
    t(`${isim}: ${n} telefon/WhatsApp/e-posta bağlantısı tıklandı; Google isteklerinde numara, adres, mesaj YOK`, n > 0 && ilk > 0 && temiz(gelen), ad(gelen) + ' ' + (gelen.find(x => !temiz([x])) || {}).ham);
    t(`${isim}: otomatik "click" olayı yok`, !gelen.slice(0, ilk).some(x => x.en === 'click'), ad(gelen)); await b.close(); return gelen; };
  const iptal = async () => { const { b, c, p, gelen } = await ac('a1m0'); await p.goto(I.r.url, { waitUntil: 'load' }); const p2 = await c.newPage(); await p2.goto(I.r.url, { waitUntil: 'load' }); await bek(p2); const on = gelen.length;
    await p.bringToFront(); await p.click('footer [data-cookie-settings]'); await p.uncheck('#cc-a'); await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('[data-cc=save]')]); await p2.waitForTimeout(500); const n = gelen.length;
    await p2.bringToFront(); await p2.evaluate(() => scrollTo(0, document.body.scrollHeight)); await tikla(p2, 'a[href*="facebook.com"],' + HASSAS); await bek(p2); await p2.close({ runBeforeUnload: true }); await p.waitForTimeout(500);
    t('izin geri alınınca iki sekmede de Google\'a yeni istek yok', on > 0 && gelen.length === n, `${on} → ${n} → ${gelen.length} ` + ad(gelen.slice(n))); await b.close(); };
  const kapali = async (iz) => { const { b, p, gelen } = await ac(iz); await p.goto(I.r.url, { waitUntil: 'load' }); await tikla(p, HASSAS); await bek(p); t(`izin ${iz}: Google\'a 0 istek`, gelen.length === 0, ad(gelen)); await b.close(); };
  const korumasiz = async () => { const { b, p, gelen } = await ac('a1m0', false, true); await p.goto(I.r.url, { waitUntil: 'load' }); await bek(p); await tikla(p, HASSAS); await bek(p);
    t('karşı kanıt: koruma çıkarılınca gerçek gtag numarayı/WhatsApp adresini gönderiyor', !temiz(gelen) && gelen.some(x => x.en === 'click'), ad(gelen)); await b.close(); };
  const [g] = await Promise.all([senaryo('ilan (masaüstü)', I.r.url, false, true), senaryo('ilan (telefon)', I.r.url, true), senaryo('proje', I.p, false), senaryo('ana sayfa', BASE + '/tr/', false), iptal(), korumasiz(), kapali('a0m0'), kapali('a0m1')]);
  console.log('ilan (masaüstü) olayları: ' + ad(g)); const w = g.find(x => x.en === 'whatsapp_start'); console.log('whatsapp_start parametreleri: ' + (w ? Object.keys(w.o).filter(k => /^epn?\./.test(k)).join(', ') : 'YOK'));
  t('özel whatsapp_start gerçekten gidiyor, sayfa adresi dışında adres taşımıyor', !!w && Object.keys(w.o).filter(k => /^epn?\./.test(k)).every(k => /item_id|channel|source|listing_kind|anonymize_ip/.test(k)));
} catch (e) { t('beklenmeyen hata', false, e.message); } finally { wp(GERI); } sonuc(); })();
