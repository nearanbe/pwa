/* İlan sayfası hesaplayıcıları (tema 1.18): kredi, kira getirisi, alan çevirici. Hesap tarayıcıda yapılır. */
(function () {
  'use strict';
  var rates = (window.AE && AE.rates) || { GBP: 1 }, sym = (window.AE && AE.sym) || { GBP: '£' };
  var T = (window.AECALC && AECALC.t) || {};
  function cur() { var m = document.cookie.match(/(?:^|; )ec_cur=([A-Z]{3})/); return m && rates[m[1]] ? m[1] : 'GBP'; }
  function rate() { return Number(rates[cur()]) || 1; }
  function money(gbp) { return (sym[cur()] || '') + Math.round(gbp * rate()).toLocaleString('tr-TR'); }
  function num(v) { v = parseFloat(String(v).replace(',', '.')); return isFinite(v) ? v : 0; }
  function cells(box, list) {
    box.innerHTML = '';
    list.forEach(function (r) {
      var d = document.createElement('div'), s = document.createElement('small'), b = document.createElement('b');
      s.textContent = r[0]; b.textContent = r[1]; d.appendChild(s); d.appendChild(b); box.appendChild(d);
    });
  }

  /* ---- Kredi ve kira getirisi ---- */
  var k = document.getElementById('kredi');
  if (k) {
    var price = num(k.dataset.price), mf = k.querySelector('.kform'), yf = k.querySelector('.yform');
    var mo = k.querySelector('[data-k="mg"]'), yo = k.querySelector('[data-k="yl"]');
    var fee = num(k.dataset.fee);
    function paintCur() { k.querySelectorAll('.kcur').forEach(function (x) { x.textContent = sym[cur()] || cur(); }); }
    function mg() {
      var down = Math.min(100, Math.max(0, num(mf.down.value))), n = Math.max(1, Math.round(num(mf.years.value))) * 12, r = num(mf.rate.value) / 1200;
      var loan = price * (1 - down / 100);
      var m = r > 0 ? loan * r / (1 - Math.pow(1 + r, -n)) : loan / n;
      cells(mo, [[T.loan, money(loan)], [T.monthly, money(m)], [T.total, money(m * n)], [T.interest, money(m * n - loan)]]);
    }
    function yl() {
      var rent = num(yf.rent.value) / rate(), cost = num(yf.cost.value) / rate(), occ = Math.min(12, Math.max(1, num(yf.occ.value) || 12));
      if (!rent || !price) { cells(yo, [[T.gross, '–'], [T.net, '–'], [T.payback, '–']]); return; }
      var year = rent * occ, net = year - cost;
      var g = 100 * year / price, nt = 100 * net / price;
      cells(yo, [[T.gross, '%' + g.toFixed(1).replace('.', ',')], [T.net, '%' + nt.toFixed(1).replace('.', ',')], [T.payback, net > 0 ? (T.years || '%s').replace('%s', (price / net).toFixed(1).replace('.', ',')) : '–']]);
    }
    function all() { paintCur(); mg(); yl(); }
    if (fee && !yf.cost.value) yf.cost.value = Math.round(fee * rate());
    mf.addEventListener('input', mg);
    yf.addEventListener('input', yl);
    document.addEventListener('change', function (e) { if (e.target && e.target.matches && e.target.matches('select')) setTimeout(all, 50); });
    all();
  }

  /* ---- Alan çevirici: 1 dönüm = 1.338 m², 1 m² = 10,7639 ayakkare, 1 akre = 4.046,86 m² ---- */
  var a = document.getElementById('alan');
  if (a) {
    var f = a.querySelector('form'), M = { m2: 1, donum: 1338, sqft: 1 / 10.7639, acre: 4046.8564 };
    function fmt(v, d) { return String(Math.round(v * Math.pow(10, d)) / Math.pow(10, d)); }
    function from(name) {
      var m2 = num(f[name].value) * M[name];
      Object.keys(M).forEach(function (k2) { if (k2 !== name) f[k2].value = m2 ? fmt(m2 / M[k2], k2 === 'sqft' || k2 === 'm2' ? 0 : 3) : ''; });
    }
    f.addEventListener('input', function (e) { if (e.target.name) from(e.target.name); });
    from('m2');
  }
})();
