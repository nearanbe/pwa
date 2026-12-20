// Yerel uçtan uca test yardımcıları (http://localhost:8080, /home/user/adatest)
const { chromium, devices } = require('playwright'); const fs = require('fs'); const { execSync } = require('child_process');
const BASE = process.env.BASE || 'http://localhost:8080';
const SHOT = process.env.SHOT || '/tmp/e2e'; fs.mkdirSync(SHOT, { recursive: true });
const MAIL = '/home/user/adatest/site/wp-content/mail.log';
let ok = 0, bad = 0; const sorunlar = [];
const t = (ad, kosul, bilgi = '') => { kosul ? ok++ : (bad++, sorunlar.push(ad + (bilgi ? ' → ' + bilgi : ''))); console.log((kosul ? '✔ ' : '✘ ') + ad + (kosul || !bilgi ? '' : '  → ' + String(bilgi).slice(0, 300))); };
const wp = (php) => { fs.writeFileSync('/tmp/e2e/wp.php', '<?php ' + php); return execSync('bash /home/user/adatest/w eval-file /tmp/e2e/wp.php 2>&1', { encoding: 'utf8' }).trim(); };
const mailSon = (kime) => { const m = fs.existsSync(MAIL) ? fs.readFileSync(MAIL, 'utf8').split('=== ').filter(x => x.includes('TO: ' + kime + '\n')) : []; return m[m.length - 1] || ''; };
async function tarayici(mobil = false) {
  const b = await chromium.launch(); const c = await b.newContext(mobil ? devices['iPhone 13'] : { viewport: { width: 1440, height: 900 } });
  await c.addCookies([{ name: 'ec_cc', value: '1', domain: 'localhost', path: '/' }, { name: 'ec_consent', value: '1', domain: 'localhost', path: '/' }, { name: 'ac_consent', value: 'a1m1', domain: 'localhost', path: '/' }]);
  const p = await c.newPage(); p.hatalar = [];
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
module.exports = { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc, MAIL, kurucuTara };
