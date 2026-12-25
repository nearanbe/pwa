// Vitrin örnek görselleri. Canlı vitrinin gerçek HTML'ini okur (yalnız okuma), aynı fotoğrafı tekrar eden kartları çıkarır,
// hayali bir ofis sitesinin içinde çizer. Kullanım: node ciz.js  → ornek-vitrin-{bilgisayar,telefon}-{tr,en}.png
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const al = u => execFileSync('curl', ['-s', '-m', '40', u], { maxBuffer: 3e7 });
const OFIS = 'liman-gayrimenkul', SIRA = { bilgisayar: [0, 1, 3, 4, 7, 2], telefon: [0, 1] };
const T = {
  tr: { ofis: 'Örnek Emlak Ofisi', menu: ['Ana sayfa', 'İlanlarımız', 'İletişim'], h: 'Evinizi birlikte bulalım', g: 'Güncel ilanlarımız', et: 'ÖRNEK', not: 'Ofis ve ilanlar örnektir; tanıtım için hazırlanmıştır.', bas: 'İlanlarınız kendi sitenizde böyle görünür' },
  en: { ofis: 'Sample Estate Agency', menu: ['Home', 'Our listings', 'Contact'], h: 'Let’s find your home', g: 'Our latest listings', et: 'SAMPLE', not: 'The agency and listings are samples, shown for demonstration.', bas: 'How your listings look on your own website' },
};
(async () => {
  const b = await chromium.launch();
  for (const dil of ['tr', 'en']) {
    const ham = al(`https://adacasa.com/?ec_vitrin=${OFIS}&dil=${dil}&n=24`).toString();
    const stil = ham.match(/<style>([\s\S]*?)<\/style>/)[1].replace('*{box-sizing:border-box;margin:0;padding:0}', '').replace(/body\{[^}]*\}/, '');
    const kart = ham.match(/<a class="c"[\s\S]*?<\/a>/g), alt = ham.match(/<div class="f">[\s\S]*?<\/div>/)[0];
    for (const tip of ['bilgisayar', 'telefon']) {
      const t = T[dil], tel = tip === 'telefon';
      const kartlar = SIRA[tip].map(i => kart[i].replace(/src="(https:[^"]+)"/, (m, u) => `src="data:image/webp;base64,${al(u).toString('base64')}"`)).join('');
      const html = `<!doctype html><html lang="${dil}"><meta charset="utf-8"><style>
*{box-sizing:border-box;margin:0;padding:0}
body{font:14px/1.45 Inter,Arial,sans-serif;color:#17233a;background:#dfe7f1;padding:${tel ? '26px 45px 24px' : '34px 60px 30px'};width:${tel ? 480 : 1200}px}
.bas{font-size:${tel ? 21 : 30}px;font-weight:700;color:#14284b;line-height:1.25;display:flex;gap:14px;align-items:center;justify-content:space-between;margin-bottom:${tel ? 16 : 22}px}
.et{background:#b42318;color:#fff;border-radius:8px;padding:5px 13px;font-size:${tel ? 15 : 20}px;letter-spacing:.06em}
.cer{background:#f8f7f4;border-radius:${tel ? 30 : 14}px;overflow:hidden;box-shadow:0 14px 40px rgba(20,40,75,.2);${tel ? 'border:9px solid #17233a' : ''}}
.cub{background:#e9edf3;padding:11px 16px;display:${tel ? 'none' : 'flex'};gap:8px}.cub i{width:12px;height:12px;border-radius:50%;background:#c3ccd9}
.ust{background:#fff;display:flex;justify-content:space-between;padding:${tel ? '14px 16px' : '18px 40px'};font-size:15px}.ust b{font-size:${tel ? 18 : 22}px;color:#1f5c50}.ust span{display:${tel ? 'none' : 'flex'};gap:24px;align-items:center}
.hero{background:#1f5c50;color:#fff;font-weight:700;font-size:${tel ? 21 : 32}px;padding:${tel ? '16px' : '28px 40px'}}
.ic{padding:${tel ? '16px' : '24px 40px 26px'}}.ic h2{font-size:${tel ? 18 : 23}px;margin-bottom:13px}
.not{margin-top:${tel ? 15 : 18}px;text-align:center;color:#3d4a61;font-size:${tel ? 14 : 17}px}
${stil}
.g{grid-template-columns:${tel ? '1fr' : 'repeat(3,1fr)'}!important}</style>
<div class="bas"><span>${t.bas}</span><span class="et">${t.et}</span></div>
<div class="cer"><div class="cub"><i></i><i></i><i></i></div><div class="ust"><b>${t.ofis}</b><span>${t.menu.map(m => `<em style="font-style:normal">${m}</em>`).join('')}</span></div>
<div class="hero">${t.h}</div><div class="ic"><h2>${t.g}</h2><div class="g">${kartlar}</div>${alt}</div></div>
<div class="not">${t.not}</div>`;
      const s = await b.newPage({ viewport: { width: tel ? 480 : 1200, height: 600 }, deviceScaleFactor: tel ? 2.25 : 1.6 });
      await s.setContent(html, { waitUntil: 'load' }); await s.evaluate(() => document.fonts.ready);
      await s.screenshot({ path: `${__dirname}/ornek-vitrin-${tip}-${dil}.png`, fullPage: true });
      await s.close();
    }
  }
  await b.close();
})();
