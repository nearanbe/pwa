/* Günlük kiralık online rezervasyon kutusu (tema 1.37). Fiyat sunucudan (listings/{id}/quote), talep listings/{id}/stay. */
(function () {
  var box = document.getElementById('rezervasyon');
  var dEl = document.getElementById('st-data');
  if (!box || !dEl) return;
  var D = JSON.parse(dEl.textContent), T = D.t;
  var f = box.querySelector('.stform'), q = box.querySelector('.stquote'), more = box.querySelector('.stmore');
  var btn = f.querySelector('button[type=submit]'), msg = f.querySelector('.formmsg');
  var last = null, timer = null;

  function addDays(s, n) { var d = new Date(s + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function fmt(s, v) { return s.replace('%s', v); }

  function mark() {
    var a = f.in.value, b = f.out.value;
    document.querySelectorAll('#musaitlik .avg span[data-d]').forEach(function (x) {
      var d = x.dataset.d;
      x.classList.toggle('sel', !!a && (d === a || (b && d > a && d < b)));
      x.classList.toggle('selend', !!b && d === b);
    });
  }

  function quote() {
    mark();
    var a = f.in.value, b = f.out.value;
    last = null; btn.disabled = true;
    if (!a || !b || b <= a) { q.innerHTML = '<p class="sub">' + esc(T.pick) + '</p>'; return; }
    q.innerHTML = '<p class="sub">' + esc(T.calc) + '</p>';
    var url = D.api + 'listings/' + D.id + '/quote?in=' + a + '&out=' + b + '&guests=' + f.guests.value + '&lang=' + D.lang;
    fetch(url).then(function (r) { return r.json(); }).then(function (j) {
      if (f.in.value !== a || f.out.value !== b) return;
      if (!j.ok) { q.innerHTML = '<p class="formmsg err">' + esc(j.message || T.err) + '</p>'; return; }
      last = j;
      var rows = '<tr><td>' + esc(T.nightly) + ' · ' + esc(fmt(T.nights, j.nights)) + ' <span class="sub">(' + esc(fmt(T.avg, j.avg_m)) + ')</span></td><td>' + esc(j.nightly_total_m) + '</td></tr>';
      if (j.discount_m) rows += '<tr><td>' + esc(T.discount) + ' (' + j.discount_pct + '%)</td><td>−' + esc(j.discount_m) + '</td></tr>';
      if (j.cleaning_m) rows += '<tr><td>' + esc(T.cleaning) + '</td><td>' + esc(j.cleaning_m) + '</td></tr>';
      rows += '<tr class="tot"><td>' + esc(T.total) + '</td><td>' + esc(j.total_m) + '</td></tr>';
      if (j.deposit_m) rows += '<tr class="sub"><td>' + esc(T.deposit) + ' (' + j.deposit_pct + '%)</td><td>' + esc(j.deposit_m) + '</td></tr>';
      q.innerHTML = '<table class="sttable">' + rows + '</table>';
      btn.disabled = false;
    }).catch(function () { q.innerHTML = '<p class="formmsg err">' + esc(T.err) + '</p>'; });
  }
  function later() { clearTimeout(timer); timer = setTimeout(quote, 250); }

  f.in.addEventListener('change', function () {
    if (f.in.value) {
      var m = addDays(f.in.value, Math.max(1, D.min));
      f.out.min = addDays(f.in.value, 1);
      if (!f.out.value || f.out.value <= f.in.value) f.out.value = m;
    }
    later();
  });
  f.out.addEventListener('change', later);
  f.guests.addEventListener('change', later);

  // Müsaitlik takviminden seçim: ilk dokunuş giriş, ikinci çıkış
  var stage = 0;
  document.querySelectorAll('#musaitlik .avg span[data-d]').forEach(function (x) {
    if (x.classList.contains('past')) return;
    x.setAttribute('role', 'button'); x.tabIndex = 0;
    var pick = function () {
      var d = x.dataset.d;
      if (stage === 0 || d <= f.in.value) {
        if (!x.classList.contains('free')) return;
        f.in.value = d; f.out.value = ''; f.out.min = addDays(d, 1); stage = 1; last = null; btn.disabled = true;
        q.innerHTML = '<p class="sub">' + esc(T.pick) + '</p>'; mark();
      } else {
        f.out.value = d; stage = 0; quote();
        if (window.innerWidth < 900) box.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    };
    x.addEventListener('click', pick);
    x.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(); } });
  });

  f.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!last) return;
    if (btn.dataset.step === '1') {
      more.hidden = false; btn.dataset.step = '2'; btn.textContent = btn.dataset.send; f.name.focus();
      return;
    }
    var bad = null;
    ['name', 'email', 'phone'].forEach(function (k) { f[k].classList.remove('bad'); if (!f[k].value.trim() && !bad) bad = f[k]; });
    if (!bad && !/^\S+@\S+\.\S+$/.test(f.email.value.trim())) bad = f.email;
    if (bad) { bad.classList.add('bad'); bad.focus(); return; }
    if (!f.consent.checked) { f.consent.focus(); msg.className = 'formmsg err'; msg.textContent = T.consent; return; }
    var d = { in: f.in.value, out: f.out.value, guests: +f.guests.value, name: f.name.value.trim(), email: f.email.value.trim(), phone: f.phone.value.trim(), message: f.message.value.trim(), consent: 1, website: f.website.value, lang: D.lang };
    var ts = f.querySelector('[name="cf-turnstile-response"]'); if (ts) d['cf-turnstile-response'] = ts.value;
    btn.disabled = true; msg.className = 'formmsg'; msg.textContent = '…';
    fetch(D.api + 'listings/' + D.id + '/stay?lang=' + D.lang, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(d) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; return j; }); })
      .then(function (j) {
        f.innerHTML = '<p class="formmsg ok">✔ ' + esc(j.message) + '</p><p><a class="btn wide" href="' + esc(j.url) + '">' + esc((D.t.track || '') + ' · ' + j.ref) + ' →</a></p>';
        if (window.ecTrack) window.ecTrack('generate_lead', { item_id: String(D.id), value: last.total, currency: last.currency, method: 'booking_request' });
      })
      .catch(function (j) {
        msg.className = 'formmsg err'; msg.textContent = (j && j.message) || T.err; btn.disabled = false;
        if (j && j.data && j.data.fields) Object.keys(j.data.fields).forEach(function (k) { if (f[k] && f[k].classList) f[k].classList.add('bad'); });
        if (window.turnstile) try { window.turnstile.reset(); } catch (x) {}
      });
  });

  if (f.in.value && f.out.value) quote(); else mark();
})();
