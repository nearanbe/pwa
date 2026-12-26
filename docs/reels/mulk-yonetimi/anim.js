// Mülk Yönetimi Reels – 5 dil animasyonu. render(t) saniye cinsinden kareyi çizer.
const $ = id => document.getElementById(id);
$('lg').innerHTML = LOGO; $('blg').innerHTML = LOGO.replace('width="150" height="91"', 'width="190" height="115"');

// Mülk satırları: [simge, tür anahtarı, kod, tutar, durum]
const ROWS = [['🏢', 'flat', 'A1', '£600', 'g'], ['🏢', 'flat', 'B3', '£650', 'r'], ['🏡', 'villa', '7', '£1.200', 'y'], ['🏠', 'studio', '12', '£450', 'g']];
const RW = ROWS.map(([ic, key, code, am, s], i) => {
  const r = document.createElement('div'); r.className = 'prop'; r.id = 'r' + i;
  r.innerHTML = `<span class="ic">${ic}</span><span class="nm"></span><span class="am">${am}</span><span class="st ${s}"></span>`;
  $('rows').appendChild(r); return r;
});
const STK = { g: 'paid', y: 'due', r: 'late' };

const cl = x => Math.max(0, Math.min(1, x));
const ease = x => x < .5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;
const out = x => 1 - Math.pow(1 - x, 3);
const P = (t, a, b) => cl((t - a) / (b - a));
const L = 1.2, F = 0.16;
function scene(el, t, a, b, f = .35) { const o = Math.min(P(t, a, a + f), 1 - P(t, b - f, b)); el.style.opacity = o; return o; }
function fadeUp(el, p, dy = 30) { el.style.opacity = p; el.style.transform = `translateY(${(1 - p) * dy}px)`; }
function li(t, start, len = L) { return Math.max(0, Math.min(4, Math.floor((t - start) / len))); }
function swapO(t, start, len = L) {
  const k = li(t, start, len), x = t - start - k * len;
  const a = k === 0 ? 1 : cl(x / F), b = k === 4 ? 1 : cl((len - x) / F);
  return Math.min(a, b);
}
function setT(el, html, lang) {
  if (el._h !== html) { el.innerHTML = html; el._h = html; }
  const d = lang === 'ar' ? 'rtl' : 'ltr';
  if (el.dir !== d) el.dir = d;
}
const set = (id, key, k) => setT($(id), typeof key === 'string' ? key : key[k], LANGS[k]);
function tapAt(t, t0, x, y) {
  const tp = $('tap'); if (t < t0 - .35 || t > t0 + .45) return false;
  const p = P(t, t0 - .35, t0), q = P(t, t0, t0 + .45);
  tp.style.left = (x - 17) + 'px'; tp.style.top = (y - 17) + 'px';
  tp.style.opacity = t < t0 ? p : 1 - q; tp.style.transform = `scale(${t < t0 ? 1.4 - .4 * p : 1 + .5 * q})`; return true;
}
function cap(id, n, t, start) { // altyazı: dil döngüsü + yön
  const k = li(t, start); set(id + 't', T[n + 't'], k); set(id + 's', T[n + 's'], k);
  $(id).dir = LANGS[k] === 'ar' ? 'rtl' : 'ltr';
  const p = out(P(t, start - .2, start + .3));
  $(id).style.opacity = p * swapO(t, start); $(id).style.transform = `translateY(${(1 - p) * 20}px)`;
  return k;
}

const S = {
  hook: [0, 6.3, 0.1],
  logo: [6.1, 10.1, 7.0, 0.6],
  ph: [9.9, 17.0, 10.2],
  cl: [16.8, 23.5, 17.1],
  rp: [23.3, 30.0, 23.6],
  of: [29.8, 36.5, 30.2],
  br: [36.3, 43.5, 37.1],
};
window.DUR = 43.5;

window.render = function (t) {
  let cur = 0;
  // 1 · Soru
  if (scene($('s1'), t, S.hook[0], S.hook[1], .3) > 0) {
    const k = li(t, S.hook[2]); cur = k;
    set('s1a', T.hook1, k); set('s1b', T.hook2, k);
    const u = out(P(t, .1, .6));
    $('s1x').style.opacity = u * swapO(t, S.hook[2]); $('s1x').style.transform = `translateY(${(1 - u) * 30}px)`;
    const h = out(P(t, .2, .9));
    $('hs').style.opacity = h; $('hs').style.transform = `scale(${.5 + .5 * h}) translateY(${Math.sin(t * 2.4) * 6}px)`;
  }
  // 2 · Logo + hizmet adı + slogan (dil başına 0.6 sn)
  if (scene($('s2'), t, S.logo[0], S.logo[1], .3) > 0) {
    const l = out(P(t, 6.2, 6.9)); $('lg').style.opacity = l; $('lg').style.transform = `scale(${.6 + .4 * l})`;
    const k = li(t, S.logo[2], S.logo[3]); cur = k; const o = swapO(t, S.logo[2], S.logo[3]);
    set('s2t', T.name, k); set('s2s', T.slogan, k);
    const a = out(P(t, 6.5, 7.0)); $('s2t').style.opacity = a * o; $('s2t').style.transform = `translateY(${(1 - a) * 40}px)`;
    $('s2s').style.opacity = out(P(t, 6.8, 7.2)) * o;
    fadeUp($('s2p'), out(P(t, 7.4, 7.9)), 15);
  }
  // 3 · Telefon: kira durumu + WhatsApp hatırlatma
  if (scene($('sp'), t, S.ph[0], S.ph[1], .35) > 0) {
    $('sp').querySelector('.phone').style.transform = `translateY(${(1 - out(P(t, S.ph[0], S.ph[0] + .7))) * 120}px)`;
    const k = cap('c1', 's1', t, S.ph[2]); cur = k; const o = swapO(t, S.ph[2]);
    $('plang').textContent = LANGS[k].toUpperCase();
    set('ph', T.ph, k); $('ph').style.opacity = o;
    RW.forEach((r, i) => {
      const [, key, code, , s] = ROWS[i]; const nm = r.children[1], st = r.children[3];
      setT(nm, T[key][k] + ' ' + code, LANGS[k]); setT(st, T[STK[s]][k], LANGS[k]);
      nm.style.opacity = st.style.opacity = o;
      const p = out(P(t, 10.4 + i * .18, 10.8 + i * .18));
      r.style.opacity = p; r.style.transform = `translateX(${(1 - p) * 40}px)`;
    });
    // gecikmiş satır vurgusu
    const hl = P(t, 11.6, 12.0) * (.6 + .4 * Math.sin(Math.max(0, t - 11.6) * 6));
    RW[1].style.boxShadow = `0 0 0 ${2 + 2 * hl}px rgba(229,72,77,${.8 * hl})`;
    set('rem', T.rem, k);
    const rp = out(P(t, 12.2, 12.6)); $('rem').style.opacity = rp * o; $('rem').style.transform = `scale(${.8 + .2 * rp})`;
    let shown = tapAt(t, 13.2, 240, 266);
    const bp = P(t, 13.1, 13.25) * (1 - P(t, 13.3, 13.45)); if (bp) $('rem').style.transform = `scale(${1 - .08 * bp})`;
    const w = out(P(t, 13.5, 14.0)); $('wa').style.opacity = w; $('wa').style.transform = `translateY(${(1 - w) * 40}px)`;
    if (!shown) $('tap').style.opacity = 0;
  }
  // 4 · Temizlik akışı
  if (scene($('s4'), t, S.cl[0], S.cl[1], .35) > 0) {
    const k = cap('c2', 's2', t, S.cl[2]); cur = k; const o = swapO(t, S.cl[2]);
    ['f1', 'f2', 'f3', 'f4'].forEach((id, i) => {
      set(id + 't', T[id], k); $(id + 't').style.opacity = o; $(id).dir = LANGS[k] === 'ar' ? 'rtl' : 'ltr';
      const t0 = 17.4 + i * .75, p = out(P(t, t0, t0 + .4));
      $(id).style.opacity = p; $(id).style.transform = `translateY(${(1 - p) * 30}px)`;
      const c = $(id).querySelector('.ck'), q = out(P(t, t0 + .45, t0 + .75));
      c.style.opacity = q; c.style.transform = `scale(${.3 + .7 * q + .25 * Math.sin(Math.PI * q)})`;
    });
    const glow = P(t, 20.2, 20.6); $('f4').style.boxShadow = `0 0 ${30 * glow}px rgba(217,189,131,${.5 * glow})`;
  }
  // 5 · Telegram özeti + aylık rapor
  if (scene($('s5'), t, S.rp[0], S.rp[1], .35) > 0) {
    const k = cap('c3', 's3', t, S.rp[2]); cur = k; const o = swapO(t, S.rp[2]);
    set('tgt', T.tg, k); $('tgt').style.opacity = o;
    const a = out(P(t, 23.9, 24.4)); $('tgc').style.opacity = a; $('tgc').style.transform = `translateY(${(1 - a) * -60}px)`;
    set('rpt', T.rpt, k); $('rpt').style.opacity = o;
    const b = out(P(t, 25.0, 25.5)); $('rep').style.opacity = b; $('rep').style.transform = `translateY(${(1 - b) * 40}px)`;
    [['bg1', 1], ['bg2', .16], ['bg3', .84]].forEach(([id, h], i) => {
      const g = ease(P(t, 25.5 + i * .3, 26.3 + i * .3)); $(id).style.height = (130 * h * g) + 'px';
      $(id).firstChild.style.opacity = P(t, 26.1 + i * .3, 26.4 + i * .3);
    });
    [...$('bls').children].forEach((d, i) => { setT(d, T[['inc', 'exp', 'net'][i]][k], LANGS[k]); d.style.opacity = o; });
  }
  // 6 · Teklif
  if (scene($('s6'), t, S.of[0], S.of[1], .35) > 0) {
    const k = li(t, S.of[2]); cur = k; const o = swapO(t, S.of[2]);
    set('ot', T.ot, k); set('os', T.os, k); set('obt', T.ob, k); set('ou', T.ou, k);
    $('ou').dir = 'ltr';
    [['ot', 30.1], ['os', 30.3], ['ob', 30.5], ['ou', 30.7]].forEach(([id, t0]) => {
      const p = out(P(t, t0, t0 + .4)); $(id).style.opacity = p * o; $(id).style.transform = `translateY(${(1 - p) * 20}px)`;
    });
    $('obt').style.display = 'inline-block'; $('obt').style.transform = `scale(${1 + .04 * Math.sin(Math.max(0, t - 31) * 5)})`;
  }
  // 7 · Marka kapanışı (AdaCasa kapak görseli gibi)
  if (scene($('s7'), t, S.br[0], S.br[1] + 2, .4) > 0) {
    const l = out(P(t, 36.5, 37.2)); $('blg').style.opacity = l; $('blg').style.transform = `scale(${.7 + .3 * l})`;
    const w = out(P(t, 36.8, 37.5)); $('bwm').style.opacity = w; $('bwm').style.transform = `translateY(${(1 - w) * 24}px)`;
    const ln = out(P(t, 37.2, 37.8)); $('bln').style.opacity = ln; $('bln').firstChild.style.width = (20 + 140 * ln) + 'px';
    // slogan: 5 dil 1 sn'de bir, sonunda yeniden Türkçe kalır
    const s0 = S.br[2], n = Math.floor((t - s0) / 1.0), idx = Math.max(0, Math.min(5, n)), k = idx % 5;
    const x = t - s0 - idx * 1.0, fo = idx === 0 ? 1 : cl(x / F), fc = idx === 5 ? 1 : cl((1.0 - x) / F);
    set('bsl', T.brand, k); cur = k;
    const sp = out(P(t, 37.1, 37.6)); $('bsl').style.opacity = sp * Math.min(fo, fc);
    const d = out(P(t, 37.8, 38.3)); $('bdm').style.opacity = d; $('bdm').style.transform = `scale(${.9 + .1 * d})`;
    $('langs').style.opacity = 1 - P(t, 36.3, 36.8) + P(t, 37.0, 37.4);
  } else $('langs').style.opacity = 1;
  [...$('langs').children].forEach((s, i) => s.classList.toggle('on', i === cur));
};
window.HAZIR = Promise.all([document.fonts.load('400 20px NA', 'عربي'), document.fonts.load('700 20px NA', 'عربي'), document.fonts.load('600 40px CG', 'adacasa')]).then(() => document.fonts.ready).then(() => render(0));
