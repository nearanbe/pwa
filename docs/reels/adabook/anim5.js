// AdaBook Reels – 5 dil animasyonu. render(t) saniye cinsinden kareyi çizer.
const $ = id => document.getElementById(id);
$('lg').innerHTML = LOGO; $('lg2').innerHTML = LOGO;
const g = $('grid'); const D = [];
for (let i = 0; i < 3; i++) { const e = document.createElement('div'); e.className = 'd'; e.style.visibility = 'hidden'; g.appendChild(e); }
for (let k = 1; k <= 21; k++) { const e = document.createElement('div'); e.className = 'd' + ([5, 6, 19, 20].includes(k) ? ' x' : ''); e.textContent = k; g.appendChild(e); D[k] = e; }
for (const id of ['m0', 'm1', 'm2']) { const m = $(id); for (let i = 0; i < 15; i++) m.appendChild(document.createElement('i')); }

const cl = x => Math.max(0, Math.min(1, x));
const ease = x => x < .5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;
const out = x => 1 - Math.pow(1 - x, 3);
const P = (t, a, b) => cl((t - a) / (b - a));
const L = 1.2;          // her dil ekranda kalma süresi (sn)
const F = 0.16;         // dil geçişi solma süresi
function scene(el, t, a, b, f = .35) { const o = Math.min(P(t, a, a + f), 1 - P(t, b - f, b)); el.style.opacity = o; return o; }
function fadeUp(el, p, dy = 30) { el.style.opacity = p; el.style.transform = `translateY(${(1 - p) * dy}px)`; }
// dil döngüsü: start'tan itibaren her L saniyede bir dil; son dil sahne sonuna kadar kalır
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

// Zaman çizelgesi
const S = {
  hook: [0, 6.3, 0.1],        // [başla, bitir, dil döngüsü başlangıcı]
  logo: [6.1, 10.1, 7.0, 0.6], // slogan dilleri hızlı (0.6 sn)
  ph: [9.9, 23.1],
  c1: 10.2, c2: 16.6,
  kap: [22.9, 29.6, 23.2],
  syn: [29.4, 36.1, 29.7],
  cta: [35.9, 43.0, 37.0],
};
window.DUR = 43.0;

window.render = function (t) {
  let cur = 0;
  // 1 · Giriş (soru) — 5 dil
  if (scene($('s1'), t, S.hook[0], S.hook[1], .3) > 0) {
    const k = li(t, S.hook[2]); cur = k;
    set('s1a', T.hook1, k); set('s1b', T.hook2, k);
    const o = swapO(t, S.hook[2]) * out(P(t, .1, .6));
    $('s1x').style.opacity = o; $('s1x').style.transform = `translateY(${(1 - out(P(t, .1, .6))) * 30}px)`;
    const pc = $('pct'), a = out(P(t, 1.0, 1.5)), fly = P(t, 5.4, 6.2);
    pc.style.opacity = a * (1 - P(t, 5.8, 6.2));
    pc.style.transform = `scale(${.4 + .6 * a}) rotate(${fly * 40}deg) translate(${fly * 260}px,${-fly * 120}px)`;
  }
  // 2 · Logo + slogan (dil başına 0.6 sn)
  if (scene($('s2'), t, S.logo[0], S.logo[1], .3) > 0) {
    const l = out(P(t, 6.2, 6.9)); $('lg').style.opacity = l; $('lg').style.transform = `scale(${.6 + .4 * l})`;
    fadeUp($('s2t'), out(P(t, 6.5, 7.1)), 40);
    const k = li(t, S.logo[2], S.logo[3]); if (t >= S.logo[2]) cur = k;
    set('s2s', T.slogan, k);
    $('s2s').style.opacity = out(P(t, 7.0, 7.3)) * swapO(t, S.logo[2], S.logo[3]);
    fadeUp($('s2p'), out(P(t, 7.4, 7.9)), 15);
  }
  // 3-4 · Telefon: tarih seçimi ve Telegram onayı
  if (scene($('sp'), t, S.ph[0], S.ph[1], .35) > 0) {
    $('sp').querySelector('.phone').style.transform = `translateY(${(1 - out(P(t, S.ph[0], S.ph[0] + .7))) * 120}px)`;
    const step2 = t >= S.c2 - .2;
    const st = step2 ? S.c2 : S.c1, k = li(t, st); cur = k;
    $('cpn').textContent = step2 ? '2' : '1';
    set('cpt', step2 ? T.s2t : T.s1t, k); set('cps', step2 ? T.s2s : T.s1s, k);
    $('cp').dir = LANGS[k] === 'ar' ? 'rtl' : 'ltr';
    const capIn = step2 ? out(P(t, S.c2 - .2, S.c2 + .2)) : Math.min(out(P(t, S.c1, S.c1 + .4)), 1 - P(t, S.c2 - .5, S.c2 - .2));
    $('cp').style.opacity = capIn * swapO(t, st); $('cp').style.transform = `translateY(${(1 - capIn) * 20}px)`;
    // telefon dili altyazıyla aynı
    $('plang').textContent = LANGS[k].toUpperCase();
    const po = swapO(t, st);
    set('pt', T.pt, k); set('ps', T.ps, k); set('pm', T.pm, k);
    ['pt', 'ps', 'sum', 'btn', 'tgb'].forEach(id => $(id).style.opacity = po);
    // takvim: 12'ye 11.0'da, 16'ya 11.8'de dokunulur
    const sel1 = t >= 11.0, sel2 = t >= 11.8;
    for (let d = 1; d <= 21; d++) {
      const e = D[d]; if (e.classList.contains('x')) continue;
      let bg = '#f1f5fa', co = '#142036';
      if (sel1 && d === 12 || sel2 && d === 16) { bg = '#14284b'; co = '#fff'; }
      else if (sel2 && d > 12 && d < 16) { const r = P(t, 11.8 + (d - 13) * .08, 11.95 + (d - 13) * .08); bg = `rgba(217,189,131,${.25 + .4 * r})`; }
      e.style.background = bg; e.style.color = co;
    }
    const cellXY = d => { const idx = d + 2, col = idx % 7, row = Math.floor(idx / 7); return [14 + 10 + col * 39.5 + 18, 46 + 130 + 31 + 18 + 27 + row * 29 + 13]; };
    let shown = false;
    for (const [t0, d] of [[11.0, 12], [11.8, 16]]) { const [x, y] = cellXY(d); shown = tapAt(t, t0, x, y) || shown; }
    if (t < 11.9) set('sum', T.pick, k);
    else { const r = Math.round(480 * out(P(t, 11.9, 12.6))); setT($('sum'), T.sum[k](r, r ? r + 40 : 0), LANGS[k]); }
    const bp = P(t, 13.5, 13.7) * (1 - P(t, 13.8, 14.0)); $('btn').style.transform = `scale(${1 - .06 * bp})`;
    if (!shown) shown = tapAt(t, 13.6, 165, 500);
    const sent = t > 13.9;
    set('btn', sent ? T.sent : T.btn, k); $('btn').style.background = sent ? '#167a3e' : '#14284b';
    // Telegram kartı
    const tg = $('tg'), ti = out(P(t, 16.8, 17.4)); tg.style.opacity = ti; tg.style.transform = `translateY(${(1 - ti) * -120}px)`;
    set('tgb', T.tgb, k);
    if (!shown) shown = tapAt(t, 19.0, 85, 305);
    const okd = t >= 19.1, ok = $('okb');
    set('okb', okd ? T.okd : T.ok, k); set('nob', T.no, k);
    ok.style.background = okd ? '#167a3e' : '#e7f6ec'; ok.style.color = okd ? '#fff' : '#167a3e';
    if (!shown) $('tap').style.opacity = 0;
  }
  // 5 · Kapora
  if (scene($('s5'), t, S.kap[0], S.kap[1], .35) > 0) {
    const k = li(t, S.kap[2]); cur = k; const o = swapO(t, S.kap[2]);
    set('c3t', T.s3t, k); set('c3s', T.s3s, k); $('c3').dir = LANGS[k] === 'ar' ? 'rtl' : 'ltr'; $('c3').style.opacity = o;
    set('avg', T.guest, k); set('avh', T.host, k); set('zt', T.zero, k); set('kt', T.conf, k);
    ['avg', 'avh'].forEach(id => $(id).style.opacity = o);
    const kp = $('kp'), m = ease(P(t, 23.9, 25.5)); kp.style.opacity = out(P(t, 23.5, 23.9));
    kp.style.left = (63 + 340 * m) + 'px'; kp.style.top = (450 - 90 * Math.sin(Math.PI * m)) + 'px';
    kp.style.transform = `rotate(${Math.sin(m * Math.PI * 2) * 12}deg) scale(${1 + .15 * Math.sin(Math.PI * m)})`;
    fadeUp($('zero'), out(P(t, 25.4, 25.9)), 15); fadeUp($('kes'), out(P(t, 26.1, 26.6)), 15);
    $('zt').style.opacity = o; $('kt').style.opacity = o;
  }
  // 6 · Takvim eşitleme
  if (scene($('s6'), t, S.syn[0], S.syn[1], .35) > 0) {
    const k = li(t, S.syn[2]); cur = k; const o = swapO(t, S.syn[2]);
    set('c4t', T.s4t, k); set('c4s', T.s4s, k); $('c4').dir = LANGS[k] === 'ar' ? 'rtl' : 'ltr'; $('c4').style.opacity = o;
    document.querySelectorAll('.os').forEach(e => { setT(e, T.other[k], LANGS[k]); e.style.opacity = o; });
    set('nt', T.nod, k); $('nt').style.opacity = o;
    $('y1').style.transform = `rotate(${t * 200}deg)`; $('y2').style.transform = `rotate(${-t * 200}deg)`;
    ['m0', 'm1', 'm2'].forEach(id => [...$(id).children].forEach(c => c.style.background = '#2c4672'));
    for (const [src, ix, tt] of [[0, 3, 30.6], [1, 8, 31.0], [2, 11, 31.4], [0, 12, 31.8]]) {
      const p = P(t, tt, tt + .35);
      if (p > 0) ['m0', 'm1', 'm2'].forEach((id, j) => { const c = $(id).children[ix]; c.style.background = j === src || p >= 1 ? '#d9bd83' : `rgba(217,189,131,${p})`; });
    }
    fadeUp($('nod'), out(P(t, 32.2, 32.7)), 15);
  }
  // 7 · Kapanış
  if (scene($('s7'), t, S.cta[0], S.cta[1] + 1, .35) > 0) {
    const l2 = out(P(t, 36.0, 36.6)); $('lg2').style.opacity = l2; $('lg2').style.transform = `scale(${.6 + .4 * l2})`;
    const k = li(t, S.cta[2]); if (t >= S.cta[2] - .4) cur = k; const o = swapO(t, S.cta[2]);
    ['b1', 'b2', 'b3', 'b4'].forEach((id, i) => { set(id, T[id], k); const p = out(P(t, 36.4 + i * .15, 36.8 + i * .15)); $(id).style.opacity = p * o; $(id).style.transform = `translateY(${(1 - p) * 14}px)`; });
    set('ctat', T.cta, k); set('url', T.url, k);
    const cp = out(P(t, 36.8, 37.2)); $('cta').style.opacity = cp * o; $('cta').style.transform = `scale(${1 + .04 * Math.sin(Math.max(0, t - 37.2) * 5)})`;
    $('url').style.opacity = out(P(t, 37.0, 37.4)) * o;
  }
  // Dil çubuğu
  [...$('langs').children].forEach((s, i) => s.classList.toggle('on', i === cur));
};
window.HAZIR = Promise.all([document.fonts.load('400 20px NA', 'عربي'), document.fonts.load('700 20px NA', 'عربي')]).then(() => document.fonts.ready).then(() => render(0));
