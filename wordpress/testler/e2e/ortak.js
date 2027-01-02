// Yerel uçtan uca test yardımcıları (http://localhost:8080, /home/user/adatest)
const { chromium, devices } = require('playwright'); const fs = require('fs'); const { execSync } = require('child_process');
const BASE = process.env.BASE || 'http://localhost:8080';
const SHOT = process.env.SHOT || '/tmp/e2e'; fs.mkdirSync(SHOT, { recursive: true });
const MAIL = '/home/user/adatest/site/wp-content/mail.log';
let ok = 0, bad = 0; const sorunlar = [];
const t = (ad, kosul, bilgi = '') => { kosul ? ok++ : (bad++, sorunlar.push(ad + (bilgi ? ' → ' + bilgi : ''))); console.log((kosul ? '✔ ' : '✘ ') + ad + (kosul || !bilgi ? '' : '  → ' + String(bilgi).slice(0, 300))); };
const wp = (php) => { const f = `/tmp/e2e/wp-${process.pid}.php`; fs.writeFileSync(f, '<?php ' + php); return execSync(`bash /home/user/adatest/w eval-file ${f} 2>&1`, { encoding: 'utf8' }).trim(); };
const mailSon = (kime) => { const m = fs.existsSync(MAIL) ? fs.readFileSync(MAIL, 'utf8').split('=== ').filter(x => x.includes('TO: ' + kime + '\n')) : []; return m[m.length - 1] || ''; };
async function tarayici(mobil = false, kanal = '') { // kanal 'chromium': bildirim izni gereken testler
  const b = await chromium.launch(kanal ? { channel: kanal } : {}); const c = await b.newContext(mobil ? devices['iPhone 13'] : { viewport: { width: 1440, height: 900 } });
  await c.addCookies([{ name: 'ec_cc', value: '1', domain: 'localhost', path: '/' }, { name: 'ec_consent', value: '1', domain: 'localhost', path: '/' }, { name: 'ac_consent', value: 'a1m1', domain: 'localhost', path: '/' }]);
  const p = await c.newPage(); p.setDefaultTimeout(10000); p.setDefaultNavigationTimeout(20000); p.hatalar = [];
  p.on('pageerror', e => p.hatalar.push('JS: ' + e.message));
  p.on('console', m => { if (m.type() === 'error' && !/favicon|ERR_CONNECTION|challenges\.cloudflare|turnstile/i.test(m.text())) p.hatalar.push('console: ' + m.text().slice(0, 200) + (/404/.test(m.text()) && p.son404 ? ' [' + p.son404 + ']' : '')); });
  p.on('response', r => { if (r.status() === 404) p.son404 = r.url(); });
  p.on('response', r => { if (r.status() >= 500) p.hatalar.push(r.status() + ' ' + r.url()); });
  p.on('dialog', d => d.accept());
  return { b, c, p };
}
const tasma = (p) => p.evaluate(() => document.documentElement.scrollWidth - innerWidth);
const sonuc = () => { console.log(`\nSONUÇ: ${ok} geçti, ${bad} kaldı`); if (sorunlar.length) console.log('SORUNLAR:\n- ' + sorunlar.join('\n- ')); };
// Yerel kopyada kurucu/firma kontenjanı eski test hesaplarıyla dolu olabilir: verilen üyeleri sıraya koyar (diğerleri geçici hariç),
// taramayı çalıştırır, sonra eski listelere yenileri ekleyip hariç listesini geri yükler. Canlıya etkisi yok (yalnız yerel test).
const kurucuTara = (ids) => wp(`$y = [get_option('ec_kurucu', []), get_option('ec_lansman_firma', []), get_option('ec_kurucu_haric', [])];
  global $wpdb; $keep = [${ids.join(',')}]; $all = array_map('intval', $wpdb->get_col("SELECT id FROM " . ec_table('agents')));
  update_option('ec_kurucu_haric', array_values(array_unique(array_merge((array) $y[2], array_diff($all, $keep)))), false);
  update_option('ec_kurucu', [], false); update_option('ec_lansman_firma', [], false); delete_transient('ec_kurucu_kilit');
  $n = ec_kurucu_sweep(); $k = get_option('ec_kurucu', []); $f = get_option('ec_lansman_firma', []);
  update_option('ec_kurucu', (array) $y[0] + $k, false); update_option('ec_lansman_firma', (array) $y[1] + $f, false); update_option('ec_kurucu_haric', $y[2], false);
  echo json_encode(['kurucu' => array_keys($k), 'firma' => array_keys($f)]);`);
// Tek sayfalık ilan formu (tema 1.49): bölge listeden seçilir, listede yoksa "Diğer" ile yazılır
const bolge = async (p, sehir, ad) => { await p.selectOption('select[name=city]', sehir); await p.waitForTimeout(400);
  await p.selectOption('select[name=district]', { label: ad }).catch(async () => { await p.selectOption('select[name=district]', { index: (await p.locator('select[name=district] option').count()) - 1 }); await p.fill('input[name=district_x]', ad).catch(() => {}); }); };
const fotolar = async (p) => { await p.setInputFiles('#photofiles', ['/tmp/e2e/foto1.jpg', '/tmp/e2e/foto2.jpg', '/tmp/e2e/foto3.jpg']); await p.waitForFunction(() => document.querySelectorAll('#photos li').length >= 3, null, { timeout: 20000 }).catch(() => {}); };
const yayinla = async (p) => { await p.locator('#lmsg').evaluate(e => e.textContent = ''); await p.click('#wpublish'); await p.waitForTimeout(500);
  await p.waitForFunction(() => !document.querySelector('#wpublish') || (!document.querySelector('#wpublish').disabled && document.querySelector('#lmsg').textContent.trim() && !/yükleniyor|kaydediliyor|…$/i.test(document.querySelector('#lmsg').textContent)), null, { timeout: 25000 }).catch(() => {}); await p.waitForTimeout(600); };
module.exports = { bolge, fotolar, yayinla, BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc, MAIL, kurucuTara };
