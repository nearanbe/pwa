/* Panelim → Rezervasyonlar (tema 1.37): talepler, ilan başına rezervasyon ayarları, misafir yorumları. */
(function () {
  'use strict';
  var root = document.getElementById('sy-app'), dataEl = document.getElementById('sy-data');
  if (!root || !dataEl) return;
  var C = JSON.parse(dataEl.textContent || '{}'), T = C.t || {};
  var D = null;

  function api(method, path, body) {
    var opt = { method: method, headers: { 'X-WP-Nonce': C.nonce }, credentials: 'same-origin' };
    if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch(C.api + 'me/stays' + path + (path.indexOf('?') > -1 ? '&' : '?') + 'lang=' + C.lang, opt).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) { var e = new Error(j.message || ('HTTP ' + r.status)); e.status = r.status; e.code = j.code; throw e; }
        return j;
      });
    });
  }
  function h(tag, a, kids) {
    var n = document.createElement(tag);
    if (a) Object.keys(a).forEach(function (k) {
      var v = a[k];
      if (v === null || v === undefined || v === false) return;
      if (k === 'text') n.textContent = v;
      else if (k === 'class') n.className = v;
      else if (k.slice(0, 2) === 'on') n.addEventListener(k.slice(2), v);
      else if (k === 'value') n.value = v;
      else if (k === 'checked' || k === 'selected' || k === 'disabled') n[k] = !!v;
      else n.setAttribute(k, v === true ? '' : v);
    });
    (kids || []).forEach(function (c) { if (c === null || c === undefined || c === false) return; n.appendChild(typeof c === 'string' || typeof c === 'number' ? document.createTextNode(String(c)) : c); });
    return n;
  }
  function clear(n) { while (n.firstChild) n.removeChild(n.firstChild); return n; }
  function fmt(s) { var a = [].slice.call(arguments, 1), i = 0; return String(s).replace(/%s/g, function () { return a[i++]; }); }
  function toast(msg, bad) {
    var t = h('div', { class: 'note' + (bad ? ' err' : ''), role: 'status', text: msg, style: 'position:fixed;inset-inline:16px;bottom:16px;z-index:99;max-width:520px;margin:auto' });
    document.body.appendChild(t); setTimeout(function () { t.remove(); }, 3500);
  }
  function busy(btn, on) { if (btn) { btn.disabled = on; btn.setAttribute('aria-busy', on ? 'true' : 'false'); } }

  function load() {
    return api('GET', '').then(function (d) { D = d; render(); }).catch(function (e) {
      clear(root).appendChild(h('p', { class: 'note err', text: T.err + ': ' + e.message }));
    });
  }

  /* ---------- Talep kartı ---------- */
  function act(s, action, extra, btn) {
    busy(btn, true);
    var body = Object.assign({ action: action }, extra || {});
    return api('POST', '/' + s.id, body).then(function () { return load(); }).catch(function (e) {
      if (e.status === 409 && action === 'approve' && !body.force) {
        if (confirm(T.force_q)) return act(s, 'approve', { force: 1 }, btn);
      } else toast(e.message, true);
    }).then(function () { busy(btn, false); });
  }
  function stayCard(s) {
    var rows = [
      h('h3', null, [s.name, h('span', { class: 'sychip ' + s.status, text: T['st_' + s.status] || s.status }), h('span', { class: 'sub', text: '#' + s.ref })]),
      h('div', null, [h('b', { text: s.in_f + ' → ' + s.out_f }), ' · ', fmt(T.stay_n, s.nights, s.guests)]),
      h('div', { class: 'sub' }, [h('a', { href: s.listing_url, target: '_blank', rel: 'noopener', text: s.listing })]),
      h('div', null, [T.total + ': ', h('b', { text: s.total_m }),
        s.deposit_m ? ' · ' + T.deposit + ': ' + s.deposit_m : null,
        s.paid_m ? ' · ' + T.paid_l + ': ' + s.paid_m : null,
        s.refund_m ? ' · ' + T.refund + ': ' + s.refund_m : null,
        s.commission_m ? ' · ' + T.commission + ': ' + s.commission_m : null])
    ];
    if (s.status === 'approved' && s.deadline) rows.push(h('div', { class: s.overdue ? 'err' : 'sub', text: T.deadline + ': ' + s.deadline + (s.overdue ? ' (' + T.overdue + ')' : '') }));
    if (s.message) rows.push(h('p', { class: 'sub', style: 'margin:0;white-space:pre-line', text: '“' + s.message + '”' }));
    if (s.status === 'cancelled' && s.cancelled_by === 'guest') rows.push(h('div', { class: 'sub', text: T.by_guest }));
    var contact = [s.phone ? h('a', { href: 'tel:' + s.phone, text: s.phone }) : null, s.email ? h('a', { href: 'mailto:' + s.email, text: s.email }) : null].filter(Boolean);
    if (contact.length) rows.push(h('div', { class: 'sub row' }, contact));
    var b = [];
    if (s.status === 'pending') {
      b.push(h('button', { class: 'btn', type: 'button', text: T.approve, onclick: function () { act(s, 'approve', {}, this); } }));
      b.push(h('button', { class: 'ghost', type: 'button', text: T.reject, onclick: function () { var n = prompt(T.reject_q, ''); if (n === null) return; act(s, 'reject', { note: n }, this); } }));
    }
    if (s.status === 'approved') b.push(h('button', { class: 'btn', type: 'button', text: T.paid, onclick: function () { act(s, 'paid', {}, this); } }));
    if (s.status === 'approved' || s.status === 'confirmed') b.push(h('button', { class: 'ghost', type: 'button', text: T.cancel, onclick: function () { if (!confirm(T.cancel_q)) return; var n = prompt(T.reject_q, '') || ''; act(s, 'cancel', { note: n }, this); } }));
    if (s.wa) b.push(h('a', { class: 'wa', href: s.wa, target: '_blank', rel: 'noopener', text: 'WhatsApp' }));
    b.push(h('a', { class: 'ghost', href: s.guest_url, target: '_blank', rel: 'noopener', text: T.guest_page }));
    rows.push(h('div', { class: 'row' }, b));
    return h('article', { class: 'syreq', id: 'r' + s.id }, rows);
  }

  /* ---------- İlan ayarları ---------- */
  function mdToDot(v) { var m = /^(\d{2})-(\d{2})$/.exec(v || ''); return m ? m[2] + '.' + m[1] : (v || ''); }
  function seasonRow(s) {
    var row = h('div', { class: 'srow' }, [
      h('label', null, [T.s_from, h('input', { name: 'from', placeholder: '15.06', value: mdToDot(s.from), inputmode: 'numeric' })]),
      h('label', null, [T.s_to, h('input', { name: 'to', placeholder: '15.09', value: mdToDot(s.to), inputmode: 'numeric' })]),
      h('label', null, [T.s_price, h('input', { name: 'price', inputmode: 'decimal', value: s.price || '' })]),
      h('label', null, [T.s_min, h('input', { name: 'min', inputmode: 'numeric', value: s.min || '' })]),
      h('button', { class: 'ghost', type: 'button', 'aria-label': '✕', text: '✕', onclick: function () { row.remove(); } })
    ]);
    return row;
  }
  function copyBox(val) {
    var inp = h('input', { value: val, readonly: true });
    return h('div', { class: 'sycopy' }, [inp, h('button', { class: 'ghost', type: 'button', text: T.copy, onclick: function () {
      var b = this; (navigator.clipboard ? navigator.clipboard.writeText(val) : Promise.reject()).catch(function () { inp.select(); document.execCommand('copy'); }).then(function () { b.textContent = T.copied; setTimeout(function () { b.textContent = T.copy; }, 1500); });
    } })]);
  }
  function listingBox(L) {
    var c = L.cfg || {}, sum, f, seas, msg;
    var num = function (name, label, v, extra) { return h('label', null, [label, h('input', Object.assign({ name: name, inputmode: 'decimal', value: v === null || v === undefined || v === 0 ? '' : v }, extra || {}))]); };
    var pol = h('select', { name: 'policy' }, ['flexible', 'moderate', 'strict'].map(function (p) { return h('option', { value: p, selected: c.policy === p, text: T['pol_' + p] }); }));
    seas = h('div', { class: 'syseas' }, (c.seasons || []).map(seasonRow));
    msg = h('p', { class: 'formmsg wide', role: 'status' });
    f = h('form', { class: 'syform', novalidate: true }, [
      h('label', { class: 'chk wide' }, [h('input', { type: 'checkbox', name: 'enabled', checked: !!c.enabled }), ' ' + T.enable]),
      h('div', { class: 'sub wide' }, [T.price + ': ', h('b', { text: L.price_m }), ' · ' + T.min + ': ', h('b', { text: L.min_nights }), ' · ', h('a', { href: C.edit + L.id, text: T.edit_listing })]),
      num('max_guests', T.max_guests, c.max_guests, { inputmode: 'numeric' }),
      num('cleaning_fee', T.cleaning + ' (' + L.currency + ')', c.cleaning_fee),
      num('weekly_pct', T.weekly, c.weekly_pct, { inputmode: 'numeric' }),
      num('monthly_pct', T.monthly, c.monthly_pct, { inputmode: 'numeric' }),
      h('div', { class: 'wide' }, [h('b', { class: 'sub', text: T.seasons }), seas, h('button', { class: 'ghost', type: 'button', text: T.s_add, onclick: function () { seas.appendChild(seasonRow({})); } })]),
      num('deposit_pct', T.deposit_pct, c.deposit_pct === null || c.deposit_pct === undefined ? 30 : c.deposit_pct, { inputmode: 'numeric' }),
      num('pay_hours', T.pay_hours, c.pay_hours || 48, { inputmode: 'numeric' }),
      h('label', { class: 'wide' }, [T.pay_info, h('textarea', { name: 'pay_info', rows: 3, value: c.pay_info || '' })]),
      h('label', null, [T.policy, pol]),
      h('span'),
      h('label', null, [T.checkin, h('input', { type: 'time', name: 'checkin_time', value: c.checkin_time || '14:00' })]),
      h('label', null, [T.checkout, h('input', { type: 'time', name: 'checkout_time', value: c.checkout_time || '11:00' })]),
      h('label', { class: 'wide' }, [T.rules, h('textarea', { name: 'rules', rows: 3, value: c.rules || '' })]),
      h('label', { class: 'wide' }, [T.ical_in, h('textarea', { name: 'ical_in', rows: 2, value: L.ical_in || '', placeholder: 'https://www.airbnb.com/calendar/ical/….ics' })]),
      h('p', { class: 'sub wide', style: 'margin:0', text: T.ical_in_h }),
      L.ical_at ? h('p', { class: 'sub wide', style: 'margin:0', text: T.ical_at + ': ' + L.ical_at + (L.ical_err ? ' — ' + L.ical_err : '') }) : null,
      L.ical_out ? h('div', { class: 'wide' }, [h('span', { class: 'sub', text: T.ical_out }), copyBox(L.ical_out)]) : null,
      msg,
      h('div', { class: 'wide row' }, [h('button', { class: 'btn', type: 'submit', text: T.save }), h('a', { class: 'ghost', href: L.url, target: '_blank', rel: 'noopener', text: T.view })])
    ]);
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var g = function (n) { return f.elements[n] ? f.elements[n].value.trim() : ''; };
      var body = { enabled: f.elements.enabled.checked ? 1 : 0, policy: g('policy') };
      ['max_guests', 'cleaning_fee', 'weekly_pct', 'monthly_pct', 'deposit_pct', 'pay_hours', 'pay_info', 'checkin_time', 'checkout_time', 'rules', 'ical_in'].forEach(function (k) { body[k] = g(k).replace(/,(?=\d+$)/, '.'); });
      body.seasons = [].map.call(seas.querySelectorAll('.srow'), function (r) {
        var v = function (n) { return r.querySelector('[name=' + n + ']').value.trim(); };
        return { from: v('from'), to: v('to'), price: v('price').replace(',', '.'), min: v('min') };
      });
      var btn = f.querySelector('[type=submit]'); busy(btn, true); msg.textContent = ''; msg.className = 'formmsg wide';
      api('POST', '/cfg/' + L.id, body).then(function (r) {
        L.cfg = r.cfg; L.bookable = r.bookable; msg.textContent = T.saved; msg.className = 'formmsg wide ok';
        sum.querySelector('.sychip').className = 'sychip ' + (r.bookable ? 'confirmed' : '');
        sum.querySelector('.sychip').textContent = r.bookable ? T.on : T.off;
        return api('GET', '').then(function (d) { D = d; });
      }).catch(function (e2) { msg.textContent = e2.message; msg.className = 'formmsg wide err'; }).then(function () { busy(btn, false); });
    });
    sum = h('summary', null, [L.cover ? h('img', { src: L.cover, alt: '', loading: 'lazy' }) : null,
      h('span', { style: 'flex:1' }, [h('b', { text: L.title }), h('br'), h('span', { class: 'sub', text: L.price_m + ' · #' + L.id })]),
      h('span', { class: 'sychip ' + (L.bookable ? 'confirmed' : ''), text: L.bookable ? T.on : T.off })]);
    return h('details', { class: 'sylist', id: 'l' + L.id, open: D.listings.length === 1 ? true : null }, [sum, f]);
  }

  /* ---------- Yorumlar ---------- */
  function reviewBox(r) {
    var ta = h('textarea', { rows: 2, value: r.reply || '' }), msg = h('span', { class: 'sub' });
    return h('div', { class: 'syrv' }, [
      h('div', null, [h('span', { class: 'ststars', text: '★★★★★'.slice(0, r.rating) + '☆☆☆☆☆'.slice(0, 5 - r.rating) }), ' ', h('b', { text: r.name }), h('span', { class: 'sub', text: ' · ' + r.date + (r.status === 'pending' ? ' · ' + T.rv_pending : r.status === 'rejected' ? ' · ' + T.rv_rejected : '') })]),
      r.text ? h('p', { style: 'margin:6px 0', text: r.text }) : null,
      h('label', { class: 'sub', style: 'display:grid;gap:4px' }, [T.reply, ta]),
      h('div', { class: 'row' }, [h('button', { class: 'ghost', type: 'button', text: T.save, onclick: function () {
        var b = this; busy(b, true);
        api('POST', '/reviews/' + r.id, { reply: ta.value }).then(function () { msg.textContent = T.saved; }).catch(function (e) { msg.textContent = e.message; }).then(function () { busy(b, false); });
      } }), msg])
    ]);
  }

  function render() {
    clear(root);
    var s = D.summary || {};
    var wrap = h('div', { class: 'sya' });
    wrap.appendChild(h('p', { class: 'syhow', text: T.how }));
    wrap.appendChild(h('div', { class: 'sysum' }, [
      h('div', null, [h('b', { text: s.pending || 0 }), T.pending]),
      h('div', null, [h('b', { text: s.upcoming || 0 }), T.upcoming]),
      h('div', null, [h('b', { text: s.revenue_m || '0' }), T.revenue + (s.nights ? ' · ' + s.nights + ' ' + T.nights : '')])
    ]));
    // Talepler
    var reqs = h('section', { class: 'panel' }, [h('h2', { text: T.requests })]);
    var active = D.stays.filter(function (x) { return ['pending', 'approved', 'confirmed'].indexOf(x.status) > -1; });
    var past = D.stays.filter(function (x) { return active.indexOf(x) < 0; });
    if (!D.stays.length) reqs.appendChild(h('p', { class: 'sub', text: T.none }));
    active.forEach(function (x) { reqs.appendChild(stayCard(x)); });
    if (past.length) {
      var dp = h('details', null, [h('summary', { class: 'sub', text: '… ' + past.length })]);
      past.forEach(function (x) { dp.appendChild(stayCard(x)); });
      reqs.appendChild(dp);
    }
    wrap.appendChild(reqs);
    // İlanlar
    var ls = h('section', { class: 'panel' }, [h('h2', { text: T.settings })]);
    if (!D.listings.length) {
      ls.appendChild(h('p', { class: 'sub', text: T.no_listings }));
      ls.appendChild(h('a', { class: 'btn', href: C.newUrl, text: T.add_listing }));
    } else {
      var lw = h('div', { style: 'display:grid;gap:8px' });
      D.listings.forEach(function (L) { lw.appendChild(listingBox(L)); });
      ls.appendChild(lw);
      ls.appendChild(h('p', { class: 'sub', text: T.pm_hint }));
    }
    wrap.appendChild(ls);
    // Yorumlar
    var rv = h('section', { class: 'panel' }, [h('h2', { text: T.reviews })]);
    if (!D.reviews.length) rv.appendChild(h('p', { class: 'sub', text: T.no_reviews }));
    D.reviews.forEach(function (r) { rv.appendChild(reviewBox(r)); });
    wrap.appendChild(rv);
    root.appendChild(wrap);
    var m = /^#([rl])(\d+)$/.exec(location.hash);
    if (m) {
      var el = document.getElementById(m[1] + m[2]);
      if (el) { if (el.tagName === 'DETAILS') el.open = true; el.classList.add('hl'); el.scrollIntoView({ block: 'center' }); }
    }
  }
  load();
})();
