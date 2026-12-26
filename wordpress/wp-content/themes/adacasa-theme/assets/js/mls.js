/* AdaCasa Ofisler Arası Paylaşım (MLS) — Panelim → Ofisler Arası.
   Havuz ilanları, başka ofislerin müşteri talepleri, eşleşmeler, teklifler, portföyüm, taleplerim.
   Veri: #mls-data + GET /api/v1/me/mls. Kütüphane yok; metinler textContent ile. */
(function () {
  'use strict';
  var root = document.getElementById('mls-app');
  var dataEl = document.getElementById('mls-data');
  if (!root || !dataEl) return;
  var C = JSON.parse(dataEl.textContent);
  var T = C.t;
  var SYM = { GBP: '£', EUR: '€', USD: '$', TRY: '₺' };
  var VIEWS = [['havuz', 'v_pool'], ['talepler', 'v_reqs'], ['eslesme', 'v_matches'], ['teklifler', 'v_offers'], ['portfoy', 'v_mine'], ['taleplerim', 'v_myreqs']];
  var S = { view: (location.hash || '').slice(1) || 'havuz', d: null, f: { mode: '', city: '', ptype: '' } };

  function api(method, path, body) {
    var opt = { method: method, headers: { 'X-WP-Nonce': C.nonce }, credentials: 'same-origin' };
    if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch(C.api + 'me/mls' + path + (path.indexOf('?') > -1 ? '&' : '?') + 'lang=' + C.lang, opt).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) { var e = new Error(j.message || ('HTTP ' + r.status)); e.status = r.status; throw e; }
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
  function tr(key) { var s = T[key] || key; for (var i = 1; i < arguments.length; i++) s = s.split('%' + i).join(arguments[i]); return s; }
  function toast(text, bad) {
    var t = h('div', { class: 'pm-toast' + (bad ? ' bad' : ''), role: 'status', text: text });
    document.body.appendChild(t); setTimeout(function () { t.classList.add('out'); }, 2600); setTimeout(function () { t.remove(); }, 3200);
  }
  function fail(e) { toast((e && e.message) || T.err, true); }
  function btn(text, onclick, cls) { return h('button', { type: 'button', class: cls || 'ghost sm', text: text, onclick: onclick }); }
  function busy(b, on) { if (b) { b.disabled = on; b.classList.toggle('busy', on); } }
  function select(name, opts, val) {
    var s = h('select', { name: name });
    opts.forEach(function (o) { s.appendChild(h('option', { value: o[0], text: o[1], selected: String(o[0]) === String(val || '') })); });
    return s;
  }
  function field(label, input, cls) { return h('label', { class: 'pm-f' + (cls ? ' ' + cls : '') }, [h('span', { text: label }), input]); }
  function dateL(s) { if (!s) return ''; var d = new Date(s.replace(' ', 'T') + 'Z'); return isNaN(d) ? s : d.toLocaleDateString(C.lang === 'ar' ? 'ar' : C.lang); }
  function modeOpts(all) { return (all ? [['', T.all]] : []).concat([['sale', T.m_sale], ['rent', T.m_rent], ['daily', T.m_daily]]); }
  function cityOpts() { return [['', T.all]].concat(Object.keys(C.cities).map(function (k) { return [k, C.cities[k]]; })); }
  function typeOpts() { return [['', T.all]].concat(Object.keys(C.types).map(function (k) { return [k, C.types[k]]; })); }

  var modalEl = null;
  function closeModal() { if (modalEl) { modalEl.remove(); modalEl = null; document.documentElement.classList.remove('pm-lock'); } }
  function modal(title, body) {
    closeModal();
    var box = h('div', { class: 'pm-modal', role: 'dialog', 'aria-modal': 'true', 'aria-label': title }, [
      h('div', { class: 'pm-mhead' }, [h('h2', { text: title }), h('button', { type: 'button', class: 'pm-x', 'aria-label': T.close, text: '×', onclick: closeModal })]),
      h('div', { class: 'pm-mbody' }, [body])
    ]);
    modalEl = h('div', { class: 'pm-overlay', onclick: function (e) { if (e.target === modalEl) closeModal(); } }, [box]);
    document.body.appendChild(modalEl); document.documentElement.classList.add('pm-lock');
  }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  function q() { var p = []; Object.keys(S.f).forEach(function (k) { if (S.f[k]) p.push(k + '=' + encodeURIComponent(S.f[k])); }); return p.length ? '?' + p.join('&') : ''; }
  function load() { return api('GET', q()).then(function (d) { S.d = d; render(); }).catch(function (e) { clear(root).appendChild(h('p', { class: 'pm-warn red', text: e.message || T.err })); }); }
  function go(v) { S.view = v; history.replaceState(null, '', location.pathname + location.search + '#' + v); render(); }

  function render() {
    var d = S.d; if (!d) return;
    clear(root);
    root.appendChild(h('p', { class: 'mls-stats sub', text: '🤝 ' + tr('stats', d.stats.members, d.stats.listings, d.stats.reqs) }));
    if (!d.member) { vJoin(root); return; }
    var nav = h('nav', { class: 'pm-nav' });
    var pend = (d.offers || []).filter(function (o) { return o.dir === 'in' && o.status === 'pending'; }).length;
    VIEWS.forEach(function (v) {
      var n = v[0] === 'teklifler' && pend ? ' (' + pend + ')' : (v[0] === 'eslesme' && d.matches.length ? ' (' + d.matches.length + ')' : '');
      nav.appendChild(h('a', { href: '#' + v[0], class: S.view === v[0] ? 'on' : '', text: T[v[1]] + n, onclick: function (e) { e.preventDefault(); go(v[0]); } }));
    });
    root.appendChild(nav);
    var box = h('div', { class: 'pm-view' });
    root.appendChild(box);
    ({ havuz: vPool, talepler: vReqs, eslesme: vMatches, teklifler: vOffers, portfoy: vMine, taleplerim: vMyReqs }[S.view] || vPool)(box);
  }

  /* ---------- Katılım ---------- */
  function vJoin(box) {
    var d = S.d;
    var ok = h('input', { type: 'checkbox', name: 'rules' });
    var pct = h('input', { type: 'number', name: 'pct', min: 10, max: 100, step: 5, value: String(d.pct || 50) });
    var b = btn(T.j_btn, function () {
      if (!ok.checked) { toast(T.j_need_rules, true); return; }
      busy(b, true);
      api('POST', '/join', { rules: 1, pct: +pct.value }).then(function () { toast(T.saved); return load(); }).catch(function (e) { busy(b, false); fail(e); });
    }, 'btn');
    box.appendChild(h('div', { class: 'pm-card mls-join' }, [
      h('h2', { text: T.j_title }),
      h('p', { text: T.j_lead }),
      h('ul', { class: 'mls-how' }, ['j_how1', 'j_how2', 'j_how3', 'j_how4'].map(function (k) { return h('li', { text: T[k] }); })),
      h('h3', { text: T.rules }),
      h('ol', { class: 'mls-rules' }, ['rule1', 'rule2', 'rule3', 'rule4', 'rule5'].map(function (k) { return h('li', { text: T[k] }); })),
      d.can_join ? h('div', { class: 'mls-joinf' }, [
        field(T.j_pct, pct),
        h('label', { class: 'chk wide' }, [ok, ' ' + T.j_ok]),
        b,
        h('p', { class: 'sub', text: T.j_free })
      ]) : h('p', { class: 'pm-warn', text: d.reason || '' })
    ]));
  }

  /* ---------- Kartlar ---------- */
  function listingCard(l, extra) {
    return h('div', { class: 'pm-card mls-l' }, [
      h('a', { class: 'mls-img', href: l.url, target: '_blank', rel: 'noopener' }, [l.cover ? h('img', { src: l.cover, alt: '', loading: 'lazy' }) : h('span', { text: '🏠' })]),
      h('div', { class: 'mls-lb' }, [
        h('a', { class: 'mls-lt', href: l.url, target: '_blank', rel: 'noopener', text: '#' + l.id + ' · ' + l.title }),
        h('div', { class: 'sub', text: [l.type, l.rooms, l.area ? l.area + ' m²' : '', l.city + (l.district ? ' / ' + l.district : '')].filter(Boolean).join(' · ') }),
        h('div', { class: 'mls-row' }, [h('b', { class: 'mls-price', text: l.price }), l.pct ? h('span', { class: 'pm-tag t-paid', text: tr('share', l.pct) }) : null, l.private ? h('span', { class: 'pm-tag', text: '🔒 ' + T.private_tag }) : null]),
        l.agent ? agentLine(l.agent) : null,
        l.note ? h('p', { class: 'mls-note', text: '📝 ' + l.note }) : null,
        extra || null
      ])
    ]);
  }
  function agentLine(a) {
    return h('div', { class: 'mls-agent' }, [a.logo ? h('img', { src: a.logo, alt: '' }) : null, h('span', { text: a.name + (a.office && a.office !== a.name ? ' · ' + a.office : '') })]);
  }

  /* ---------- Havuz ---------- */
  function vPool(box) {
    var fm = select('mode', modeOpts(true), S.f.mode), fc = select('city', cityOpts(), S.f.city), ft = select('ptype', typeOpts(), S.f.ptype);
    box.appendChild(h('div', { class: 'pm-bar mls-filter' }, [fm, fc, ft, btn(T.filter, function () { S.f = { mode: fm.value, city: fc.value, ptype: ft.value }; load(); }, 'btn sm')]));
    var items = S.d.pool || [];
    if (!items.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.pool_none })); return; }
    var l = h('div', { class: 'mls-list' });
    items.forEach(function (it) { l.appendChild(listingCard(it, h('div', { class: 'pm-acts' }, [btn(T.offer_btn, function () { offerForm(it); }, 'btn sm')]))); });
    box.appendChild(l);
  }

  function offerForm(it) {
    var mine = (S.d.my_reqs || []).filter(function (r) { return r.status === 'open'; });
    var rs = mine.length ? select('req', [['', '—']].concat(mine.map(function (r) { return [r.id, r.text]; })), '') : null;
    var msg = h('textarea', { name: 'message', rows: 3, maxlength: 600 });
    var b = btn(T.send, function () {
      busy(b, true);
      api('POST', '/offers', { kind: 'buyer', listing_id: it.id, req_id: rs && rs.value ? +rs.value : null, message: msg.value })
        .then(function () { closeModal(); toast(T.offer_sent); S.view = 'teklifler'; return load(); }).catch(function (e) { busy(b, false); fail(e); });
    }, 'btn');
    modal(T.offer_title, h('div', { class: 'pm-form' }, [
      h('p', { text: '#' + it.id + ' · ' + it.title + ' · ' + it.price }),
      it.pct ? h('p', { class: 'pm-tag t-paid', text: tr('share', it.pct) }) : null,
      rs ? field(T.offer_req, rs, 'wide') : null,
      field(T.offer_msg, msg, 'wide'),
      h('p', { class: 'sub', text: T.offer_hint }),
      b
    ]));
  }

  /* ---------- Başka ofislerin talepleri ---------- */
  function vReqs(box) {
    var items = S.d.reqs || [];
    if (!items.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.reqs_none })); return; }
    var l = h('div', { class: 'pm-cards' });
    items.forEach(function (r) {
      l.appendChild(h('div', { class: 'pm-card' }, [
        h('b', { text: '🔎 ' + r.text }),
        r.note ? h('p', { class: 'mls-note', text: '📝 ' + r.note }) : null,
        r.agent ? agentLine(r.agent) : null,
        h('div', { class: 'sub', text: dateL(r.created) }),
        h('div', { class: 'pm-acts' }, [btn(T.suggest_btn, function () { suggestForm(r); }, 'btn sm')])
      ]));
    });
    box.appendChild(l);
  }

  function suggestForm(r) {
    var mine = S.d.mine || [];
    if (!mine.length) { toast(T.no_listings, true); return; }
    var ls = select('listing', mine.map(function (m) { return [m.id, '#' + m.id + ' · ' + m.title + ' · ' + m.price]; }), '');
    var msg = h('textarea', { name: 'message', rows: 3, maxlength: 600 });
    var b = btn(T.send, function () {
      busy(b, true);
      api('POST', '/offers', { kind: 'listing', listing_id: +ls.value, req_id: r.id, message: msg.value })
        .then(function () { closeModal(); toast(T.offer_sent); S.view = 'teklifler'; return load(); }).catch(function (e) { busy(b, false); fail(e); });
    }, 'btn');
    modal(T.suggest_title, h('div', { class: 'pm-form' }, [
      h('p', { text: '🔎 ' + r.text }),
      field(T.suggest_pick, ls, 'wide'),
      field(T.offer_msg, msg, 'wide'),
      h('p', { class: 'sub', text: T.offer_hint }),
      b
    ]));
  }

  /* ---------- Eşleşmeler ---------- */
  function vMatches(box) {
    var items = S.d.matches || [];
    if (!items.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.matches_none })); return; }
    var reqs = {}; (S.d.my_reqs || []).forEach(function (r) { reqs[r.id] = r.text; });
    var l = h('div', { class: 'mls-list' });
    items.forEach(function (m) {
      l.appendChild(listingCard(m.listing, h('div', {}, [
        h('div', { class: 'sub', text: tr('for_req', reqs[m.req_id] || '#' + m.req_id) }),
        h('div', { class: 'pm-acts' }, [btn(T.offer_btn, function () { offerForm(m.listing); }, 'btn sm')])
      ])));
    });
    box.appendChild(l);
  }

  /* ---------- Teklifler ---------- */
  function setOffer(o, st, b) {
    if (st === 'cancelled' && !confirm(T.cancel_c)) return;
    busy(b, true);
    api('PUT', '/offers/' + o.id, { status: st }).then(function () { toast(T.saved); return load(); }).catch(function (e) { busy(b, false); fail(e); });
  }
  function vOffers(box) {
    var items = S.d.offers || [];
    if (!items.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.offers_none })); return; }
    var l = h('div', { class: 'pm-cards' });
    items.forEach(function (o) {
      var acts = [];
      if (o.status === 'pending' && o.dir === 'in') {
        acts.push(btn(T.accept, function (e) { setOffer(o, 'accepted', e.target); }, 'btn sm'));
        acts.push(btn(T.reject, function (e) { setOffer(o, 'rejected', e.target); }));
      }
      if (o.status === 'pending' && o.dir === 'out') acts.push(btn(T.cancel, function (e) { setOffer(o, 'cancelled', e.target); }));
      if (o.status === 'accepted') {
        acts.push(btn(T.mark_done, function (e) { setOffer(o, 'done', e.target); }, 'btn sm'));
        acts.push(btn(T.cancel, function (e) { setOffer(o, 'cancelled', e.target); }, 'linkbtn'));
      }
      var c = o.contact;
      var d = String(c && c.whatsapp || '').replace(/\D/g, ''); if (d.indexOf('00') === 0) d = d.slice(2); else if (/^0?5\d{9}$/.test(d) || /^0[2-4]\d{9}$/.test(d)) d = '90' + d.replace(/^0/, '');
      var wa = d ? 'https://wa.me/' + d : null;
      l.appendChild(h('div', { class: 'pm-card mls-o' + (o.status === 'pending' && o.dir === 'in' ? ' mls-new' : '') }, [
        h('div', { class: 'pm-ctop' }, [
          h('span', { class: 'pm-tag', text: (o.dir === 'in' ? '⬇ ' + T.dir_in : '⬆ ' + T.dir_out) + ' · ' + (o.kind === 'buyer' ? T.k_buyer : T.k_listing) }),
          h('span', { class: 'pm-tag t-' + ({ pending: 'wait', accepted: 'paid', done: 'paid', rejected: 'late', cancelled: 'empty' }[o.status] || 'wait'), text: T['st_' + o.status] || o.status })
        ]),
        h('a', { class: 'mls-lt', href: o.listing.url || '#', target: '_blank', rel: 'noopener', text: '🏠 #' + o.listing.id + ' · ' + o.listing.title + (o.listing.price ? ' · ' + o.listing.price : '') }),
        o.req ? h('div', { class: 'sub', text: tr('for_req', o.req) }) : null,
        h('div', { class: 'mls-row' }, [h('span', { class: 'pm-tag t-paid', text: tr('share', o.pct) }), h('span', { class: 'sub', text: dateL(o.created) })]),
        o.agent ? agentLine(o.agent) : null,
        o.message ? h('p', { class: 'mls-note', text: '💬 ' + o.message }) : null,
        c ? h('div', { class: 'mls-contact' }, [
          h('b', { text: T.contact + ': ' }),
          c.phone ? h('a', { href: 'tel:' + c.phone, text: '📞 ' + c.phone }) : null,
          wa ? h('a', { href: wa, target: '_blank', rel: 'noopener', text: '💬 WhatsApp' }) : null,
          c.email ? h('a', { href: 'mailto:' + c.email, text: '✉️ ' + c.email }) : null
        ]) : null,
        acts.length ? h('div', { class: 'pm-acts' }, acts) : null
      ]));
    });
    box.appendChild(l);
  }

  /* ---------- Portföyüm ---------- */
  function vMine(box) {
    box.appendChild(h('p', { class: 'sub', text: T.mine_hint }));
    var items = S.d.mine || [];
    if (!items.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.no_listings })); }
    var l = h('div', { class: 'mls-list' });
    items.forEach(function (it) {
      var shared = it.pct !== null;
      var pct = h('input', { type: 'number', min: 10, max: 100, step: 5, value: String(shared ? it.pct : S.d.pct), class: 'mls-pct', 'aria-label': T.pct });
      var note = h('input', { type: 'text', maxlength: 255, value: it.note || '', placeholder: T.note_in });
      var save = btn(shared ? T.save : T.share_on, function (e) {
        busy(e.target, true);
        api('PUT', '/listings/' + it.id, { pct: +pct.value, note: note.value }).then(function () { toast(T.saved); return load(); }).catch(function (er) { busy(e.target, false); fail(er); });
      }, 'btn sm');
      var off = shared && !it.private ? btn(T.share_off, function (e) {
        busy(e.target, true);
        api('PUT', '/listings/' + it.id, { pct: null }).then(function () { toast(T.saved); return load(); }).catch(function (er) { busy(e.target, false); fail(er); });
      }, 'linkbtn') : null;
      var card = listingCard({ id: it.id, title: it.title, url: it.url, cover: it.cover, type: it.type, rooms: it.rooms, area: it.area, city: it.city, district: it.district, price: it.price, pct: null },
        h('div', { class: 'mls-share' }, [
          shared ? h('span', { class: 'pm-tag t-paid', text: '✓ ' + T.in_pool }) : null,
          it.private ? h('span', { class: 'pm-tag', text: '🔒 ' + T.private_tag }) : null,
          h('label', { class: 'mls-pctl' }, [h('span', { text: T.pct }), pct]),
          note, h('div', { class: 'pm-acts' }, [save, off])
        ]));
      l.appendChild(card);
    });
    box.appendChild(l);
    box.appendChild(h('p', { class: 'mls-leave' }, [btn(T.leave, function (e) {
      if (!confirm(T.leave_c)) return; busy(e.target, true);
      api('DELETE', '/join').then(function () { return load(); }).catch(fail);
    }, 'linkbtn')]));
  }

  /* ---------- Taleplerim ---------- */
  function reqForm(r) {
    var c = (r && r.criteria) || {};
    var f = h('form', { class: 'pm-form', novalidate: true });
    var mode = select('mode', modeOpts(false), c.mode || 'sale');
    var city = select('city', cityOpts(), c.city || '');
    var type = select('ptype', typeOpts(), c.ptype || '');
    var rooms = h('div', { class: 'mls-rooms' }, C.rooms.map(function (x) {
      return h('label', { class: 'chk' }, [h('input', { type: 'checkbox', value: x, checked: (c.rooms || []).indexOf(x) > -1 }), ' ' + x]);
    }));
    var min = h('input', { type: 'number', min: 0, value: c.min || '' });
    var max = h('input', { type: 'number', min: 0, value: c.max || '' });
    var cur = select('currency', C.cur.map(function (x) { return [x, SYM[x] + ' ' + x]; }), c.currency || 'GBP');
    var note = h('textarea', { rows: 3, maxlength: 500, value: (r && r.note) || '' });
    var b = h('button', { type: 'submit', class: 'btn', text: T.save });
    f.appendChild(h('div', { class: 'pm-grid' }, [field(T.f_mode, mode), field(T.f_city, city), field(T.f_ptype, type), field(T.f_cur, cur), field(T.f_min, min), field(T.f_max, max)]));
    f.appendChild(field(T.f_rooms, rooms, 'wide'));
    f.appendChild(field(T.f_note, note, 'wide'));
    f.appendChild(b);
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var crit = { mode: mode.value, currency: cur.value };
      if (city.value) crit.city = city.value;
      if (type.value) crit.ptype = type.value;
      var rr = Array.prototype.filter.call(rooms.querySelectorAll('input'), function (i) { return i.checked; }).map(function (i) { return i.value; });
      if (rr.length) crit.rooms = rr;
      if (+min.value > 0) crit.min = +min.value;
      if (+max.value > 0) crit.max = +max.value;
      busy(b, true);
      (r ? api('PUT', '/reqs/' + r.id, { criteria: crit, note: note.value }) : api('POST', '/reqs', { criteria: crit, note: note.value }))
        .then(function () { closeModal(); toast(T.saved); return load(); }).catch(function (er) { busy(b, false); fail(er); });
    });
    modal(r ? T.edit : T.myreq_new, f);
  }
  function vMyReqs(box) {
    box.appendChild(h('div', { class: 'pm-bar' }, [btn(T.myreq_new, function () { reqForm(null); }, 'btn sm')]));
    box.appendChild(h('p', { class: 'sub', text: T.myreq_hint }));
    var items = S.d.my_reqs || [];
    if (!items.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.myreq_none })); return; }
    var l = h('div', { class: 'pm-cards' });
    items.forEach(function (r) {
      var open = r.status === 'open';
      l.appendChild(h('div', { class: 'pm-card' + (open ? '' : ' off') }, [
        h('b', { text: '🔎 ' + r.text }),
        r.note ? h('p', { class: 'mls-note', text: '📝 ' + r.note }) : null,
        h('div', { class: 'mls-row' }, [
          r.matches ? h('a', { href: '#eslesme', class: 'pm-tag t-paid', text: tr('matches_n', r.matches), onclick: function (e) { e.preventDefault(); go('eslesme'); } }) : h('span', { class: 'pm-tag', text: tr('matches_n', 0) }),
          h('span', { class: 'sub', text: open ? tr('expires', dateL(r.expires)) : T.closed })
        ]),
        h('div', { class: 'pm-acts' }, [
          open ? btn(T.edit, function () { reqForm(r); }) : null,
          btn(open ? T.req_close : T.req_open, function (e) { busy(e.target, true); api('PUT', '/reqs/' + r.id, { status: open ? 'closed' : 'open' }).then(function () { toast(T.saved); return load(); }).catch(fail); }, 'linkbtn')
        ])
      ]));
    });
    box.appendChild(l);
  }

  load();
})();
