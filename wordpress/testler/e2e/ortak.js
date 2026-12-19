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
module.exports = { BASE, SHOT, t, wp, mailSon, tarayici, tasma, sonuc, MAIL };
