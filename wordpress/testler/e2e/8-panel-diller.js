// 8) Tüm panel sekmeleri × 5 dil × (masaüstü, mobil): taşma, JS hatası, çevrilmemiş anahtar, yanlış dilde metin
const { BASE, SHOT, t, tarayici, tasma, sonuc } = require('./ortak');
const { R, kisiler } = JSON.parse(require('fs').readFileSync('/tmp/e2e/kisiler.json'));
const O = kisiler.ofis;
const SEK = ['ozet', 'ilanlar', 'ilan', 'projeler', 'proje', 'talepler', 'crm', 'mulk', 'ekip', 'paket', 'sosyal', 'sitem', 'profil', 'bildirim', 'telegram'];
const PANEL = { tr: 'panelim', en: 'my-panel', ru: 'kabinet', de: 'mein-bereich', ar: 'lawhati' };
const TRK = /\b(İlan|ilan|Kaydet|Mülk|Müşteri|Paketim|Görev|Ödeme|Talepler|Ekle|Yayınla)\b/;
(async () => {
  for (const mobil of [false, true].filter(m => !process.env.EKRAN || (process.env.EKRAN === 'mobil') === m)) {
    const { b, p } = await tarayici(mobil);
    await p.goto(BASE + '/tr/giris/'); await p.waitForTimeout(3200);
    await p.fill('input[type=email], input[name=email]', O.email); await p.fill('input[type=password]', 'Test-Sifre-' + R);
    await p.click('form button[type=submit]'); await p.waitForLoadState('load');
    for (const dil of (process.env.DILLER || 'tr,en,ru,de,ar').split(',')) {
      let pu = BASE + { tr: '/tr/panelim/', en: '/en/my-account/', ru: '/ru/kabinet/', de: '/de/mein-konto/', ar: '/ar/hisabi/' }[dil];

      const sorun = [];
      for (const s of SEK) {
        p.hatalar.length = 0;
        await p.goto(pu + '?bolum=' + s); await p.waitForTimeout(s === 'crm' || s === 'mulk' ? 1500 : 700);
        const tx = await p.locator('main').innerText().catch(() => '');
        const keys = (tx.match(/\b(?:p|nt|pm|crm|f|pf|pt|pay|team|soc|site|tg|al|cb|im)_[a-z0-9_]{2,}\b/g) || []).filter(k => !/@|\./.test(k));
        if (keys.length) sorun.push(`${s}: çevrilmemiş anahtar ${[...new Set(keys)].slice(0, 5).join(',')}`);
        if (dil !== 'tr') { const m = tx.match(new RegExp('.{0,25}' + TRK.source + '.{0,25}')); if (m && !/E2E|Alsancak|Yeşil Vadi|Mehmet|Kordon/.test(m[0])) sorun.push(`${s}: Türkçe metin "${m[0].replace(/\n/g, ' ')}"`); }
        const ts = await tasma(p); if (ts > 0) sorun.push(`${s}: taşma ${ts}px`);
        const h = p.hatalar.filter(e => !/turnstile|challenges/i.test(e)); if (h.length) sorun.push(`${s}: JS ${h[0].slice(0, 120)}`);
        if (dil === 'ar') { const dir = await p.locator('html').getAttribute('dir'); if (dir !== 'rtl' && s === 'ozet') sorun.push('ar: dir=rtl değil'); }
        if (mobil && ['ozet', 'crm', 'mulk', 'paket'].includes(s) && ['de', 'ar'].includes(dil)) await p.screenshot({ path: `${SHOT}/8-${dil}-${s}-m.png`, fullPage: true });
      }
      t(`[${mobil ? 'mobil' : 'masaüstü'}][${dil}] 15 panel sekmesi temiz`, sorun.length === 0, sorun.join('\n   '));
    }
    await b.close();
  }
  sonuc();
})();
