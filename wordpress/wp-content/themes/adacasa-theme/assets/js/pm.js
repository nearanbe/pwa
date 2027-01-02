/* AdaCasa Mülk Yönetimi (Panelim → Mülk Yönetimi): özet, mülkler, kiracı, kira/aidat, giderler,
   günlük kiralık takvimi, işler (temizlik/tamir), kişiler, tutanak, belgeler, raporlar, Excel'den yükleme.
   Veri: #pm-data (JSON) + GET /api/v1/me/pm. Kütüphane yok; tüm metinler textContent ile (XSS yok). */
(function () {
  'use strict';
  var root = document.getElementById('pm-app');
  var dataEl = document.getElementById('pm-data');
  if (!root || !dataEl) return;
  var C = JSON.parse(dataEl.textContent);
  var T = C.t;
  var SYM = { GBP: '£', EUR: '€', USD: '$', TRY: '₺' };
  var VIEWS = [['ozet', 'v_dash'], ['mulkler', 'v_props'], ['takvim', 'v_cal'], ['isler', 'v_tasks'], ['kisiler', 'v_people'], ['rapor', 'v_rep'], ['yukle', 'v_import']];
  var S = { view: 'ozet', d: null, q: '', st: '', grp: '', arch: false, cal: C.today.slice(0, 7), tkDone: false, tkPerson: '', rep: null, repOwner: '' };

  /* ---------- Yardımcılar ---------- */
  function api(method, path, body, isForm) {
    var opt = { method: method, headers: { 'X-WP-Nonce': C.nonce }, credentials: 'same-origin' };
    if (body !== undefined) {
      if (isForm) opt.body = body;
      else { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    }
    return fetch(C.api + 'me/pm' + path + (path.indexOf('?') > -1 ? '&' : '?') + 'lang=' + C.lang, opt).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) { var e = new Error(j.message || ('HTTP ' + r.status)); e.status = r.status; e.code = j.code; e.data = j.data || {}; throw e; }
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
      else if (k === 'checked' || k === 'selected' || k === 'disabled' || k === 'multiple') n[k] = !!v;
      else n.setAttribute(k, v === true ? '' : v);
    });
    (kids || []).forEach(function (c) { if (c === null || c === undefined || c === false) return; n.appendChild(typeof c === 'string' || typeof c === 'number' ? document.createTextNode(String(c)) : c); });
    return n;
  }
  function clear(n) { while (n.firstChild) n.removeChild(n.firstChild); return n; }
  function money(v, cur) { if (v === null || v === undefined || v === '') return ''; return (SYM[cur || 'GBP'] || '') + (+v).toLocaleString('de-DE', { maximumFractionDigits: 2 }); }
  function num(v) {
    if (v === null || v === undefined) return null;
    var s = String(v).replace(/[^\d.,-]/g, ''); if (!s) return null;
    if (s.indexOf(',') > -1 && s.indexOf('.') > -1) s = s.lastIndexOf(',') > s.lastIndexOf('.') ? s.replace(/\./g, '').replace(',', '.') : s.replace(/,/g, '');
    else if (s.indexOf(',') > -1) s = /^\d{1,3}(,\d{3})+$/.test(s) ? s.replace(/,/g, '') : s.replace(',', '.');
    else if (/^\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
    var n = parseFloat(s); return isNaN(n) ? null : n;
  }
  function tr(key) { var s = T[key] || key; for (var i = 1; i < arguments.length; i++) s = s.split('%' + i).join(arguments[i]); return s; }
  function toast(text, bad) {
    var t = h('div', { class: 'pm-toast' + (bad ? ' bad' : ''), role: 'status', text: text });
    document.body.appendChild(t); setTimeout(function () { t.classList.add('out'); }, 2600); setTimeout(function () { t.remove(); }, 3200);
  }
  function fail(e) {
    if (e && e.status === 402) { toast(e.message, true); var pk = document.getElementById('pm-paket'); if (pk) pk.scrollIntoView({ behavior: 'smooth' }); return; }
    toast((e && e.message) || T.err, true);
  }
  function waUrl(phone, text) { var d = String(phone || '').replace(/\D/g, ''); if (!d) return ''; if (d.indexOf('00') === 0) d = d.slice(2); if (d.charAt(0) === '0') d = '90' + d.slice(1); else if (/^5\d{9}$/.test(d)) d = '90' + d; if (d.length < 10) return ''; return 'https://wa.me/' + d + (text ? '?text=' + encodeURIComponent(text) : ''); }
  function dateL(s) { if (!s) return ''; var p = String(s).slice(0, 10).split('-'); return p[2] + '.' + p[1] + '.' + p[0]; }
  function addDays(s, n) { var d = new Date(s + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); }
  function daysBetween(a, b) { return Math.round((new Date(b + 'T12:00:00Z') - new Date(a + 'T12:00:00Z')) / 86400000); }
  function monthName(ym) { var m = T.months.split(','); return m[+ym.slice(5, 7) - 1] + ' ' + ym.slice(0, 4); }
  function addMonths(ym, n) { var y = +ym.slice(0, 4), m = +ym.slice(5, 7) - 1 + n; y += Math.floor(m / 12); m = ((m % 12) + 12) % 12; return y + '-' + (m < 9 ? '0' : '') + (m + 1); }
  function field(label, input, cls, hint) { return h('label', { class: 'pm-f' + (cls ? ' ' + cls : '') }, [h('span', { text: label }), input, hint ? h('small', { text: hint }) : null]); }
  function inp(name, val, type, extra) { var a = { name: name, value: val === null || val === undefined ? '' : String(val), type: type || 'text' }; Object.keys(extra || {}).forEach(function (k) { a[k] = extra[k]; }); return h('input', a); }
  function area(name, val, rows) { return h('textarea', { name: name, rows: rows || 3, value: val || '' }); }
  function select(name, opts, val) {
    var s = h('select', { name: name });
    opts.forEach(function (o) { s.appendChild(h('option', { value: o[0], text: o[1], selected: String(o[0]) === String(val === null || val === undefined ? '' : val) })); });
    return s;
  }
  function busy(btn, on) { if (!btn) return; btn.disabled = on; btn.classList.toggle('busy', on); }
  function copy(text) {
    (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () { toast(T.copied); }, function () {
      var ta = h('textarea', { value: text }); document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); toast(T.copied); } catch (e) {} ta.remove();
    });
  }
  function formData(f) {
    var o = {};
    Array.prototype.forEach.call(f.elements, function (el) {
      if (!el.name || el.disabled) return;
      if (el.type === 'checkbox') o[el.name] = el.checked ? 1 : 0;
      else if (el.type !== 'file' && el.type !== 'button' && el.type !== 'submit') o[el.name] = el.value;
    });
    return o;
  }
  function curOpts() { return C.cur.map(function (c) { return [c, SYM[c] + ' ' + c]; }); }
  function langOpts() { return Object.keys(C.langs).map(function (k) { return [k, C.langs[k]]; }); }
  function cityOpts() { return [['', '—']].concat(Object.keys(C.cities).map(function (k) { return [k, C.cities[k]]; })); }
  function people(role) { return (S.d.people || []).filter(function (p) { return !role || p.role === role; }); }
  function personName(id) { var p = (S.d.people || []).filter(function (x) { return x.id === id; })[0]; return p ? p.name : ''; }
  function prop(id) { return (S.d.props || []).filter(function (p) { return p.id === id; })[0] || null; }
  function label(p) { return (p.code ? p.code + ' · ' : '') + p.name; }
  function readonly() { return S.d && S.d.readonly; }
  function upload(file, propId) {
    var fd = new FormData(); fd.append('file', file); if (propId) fd.append('prop_id', propId);
    return api('POST', '/files', fd, true);
  }
  function stTag(st) { return h('span', { class: 'pm-tag t-' + st, text: T['st_' + st] || st }); }
  function btn(text, onclick, cls, extra) { var a = { type: 'button', class: cls || 'ghost sm', text: text, onclick: onclick }; Object.keys(extra || {}).forEach(function (k) { a[k] = extra[k]; }); return h('button', a); }
  function linkBtn(text, href, cls) { return href ? h('a', { class: cls || 'ghost sm', href: href, target: '_blank', rel: 'noopener', text: text }) : null; }
  function printHtml(title, inner) {
    var w = window.open('', '_blank'); if (!w) return;
    var dir = C.lang === 'ar' ? ' dir="rtl"' : '';
    w.document.write('<!doctype html><html lang="' + C.lang + '"' + dir + '><head><meta charset="utf-8"><title></title><style>body{font:14px/1.45 system-ui,sans-serif;margin:24px;color:#111}h1{font-size:20px}table{width:100%;border-collapse:collapse;margin:10px 0}th,td{border-bottom:1px solid #ccc;padding:6px;text-align:start;vertical-align:top}td.n,th.n{text-align:end;white-space:nowrap}img{width:90px;height:90px;object-fit:cover;margin:2px;border-radius:4px}.sub{color:#555;font-size:12px}</style></head><body></body></html>');
    w.document.title = title;
    w.document.body.appendChild(w.document.importNode(inner, true));
    w.document.close(); setTimeout(function () { w.focus(); w.print(); }, 600);
  }

  /* ---------- Pencere ---------- */
  var modalEl = null, onClose = null;
  function closeModal() {
    if (!modalEl) return;
    modalEl.remove(); modalEl = null; document.documentElement.classList.remove('pm-lock');
    if (/^#[pt]\d+/.test(location.hash)) history.replaceState(null, '', location.pathname + location.search + '#' + S.view);
    var cb = onClose; onClose = null; if (cb) cb();
  }
  function modal(title, body, side, cb) {
    closeModal();
    var box = h('div', { class: 'pm-modal' + (side ? ' side' : ''), role: 'dialog', 'aria-modal': 'true', 'aria-label': title }, [
      h('div', { class: 'pm-mhead' }, [h('h2', { text: title }), h('button', { type: 'button', class: 'pm-x', 'aria-label': T.close, text: '×', onclick: closeModal })]),
      h('div', { class: 'pm-mbody' }, [body])
    ]);
    modalEl = h('div', { class: 'pm-overlay', onclick: function (e) { if (e.target === modalEl) closeModal(); } }, [box]);
    document.body.appendChild(modalEl); document.documentElement.classList.add('pm-lock');
    onClose = cb || null;
    return box;
  }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  /* ---------- 1.51: Temizlik / tamir kişisine tek dokunuşla WhatsApp ----------
     Kişiyi ve numarayı mülkü yöneten yazar; mesaj onun telefonundan gider, otomatik gönderim yoktur. */
  function svcAddr(p) {
    var a = (p.address || label(p)).trim().replace(/[\s,.]+$/, ''), c = C.cities[p.city] || '';
    return c && a.toLocaleLowerCase('tr').indexOf(c.toLocaleLowerCase('tr')) < 0 ? a + ' / ' + c : a;
  }
  function svcWho(p, kind, personId) {
    var pick = function (id) { return (S.d.people || []).filter(function (x) { return x.id === id && x.phone; })[0]; };
    var x = personId ? pick(personId) : null;
    if (x) return { name: x.name, phone: x.phone, lang: x.lang };
    if (p[kind + '_phone']) return { name: p[kind + '_name'] || '', phone: p[kind + '_phone'], lang: p.svc_lang };
    x = kind === 'clean' && p.cleaner_id ? pick(p.cleaner_id) : null;
    return x ? { name: x.name, phone: x.phone, lang: x.lang } : { name: '', phone: '', lang: p.svc_lang };
  }
  function svcText(p, kind, who, o) {
    var m = C.svc[who.lang] || C.svc.tr;
    return [m.hi + (who.name ? ' ' + who.name : '') + ',', m[kind].split('%1').join(svcAddr(p)), o.text ? m.problem + ': ' + o.text : '', o.date ? m.date + ': ' + dateL(o.date) : '', m.ask, C.me].filter(Boolean).join('\n');
  }
  /** Bilgi tamamsa doğrudan WhatsApp bağlantısı; numara ya da sorun eksikse kısa pencere */
  function svcBtn(p, kind, o, back, cls) {
    o = o || {};
    var who = svcWho(p, kind, o.person), txt = (kind === 'clean' ? '🧹 ' : '🛠 ') + T['sv_' + kind];
    if (waUrl(who.phone) && (kind === 'clean' || o.text)) return linkBtn(txt, waUrl(who.phone, svcText(p, kind, who, o)), (cls || 'ghost sm') + ' pm-svc');
    return btn(txt, function () { svcModal(p, kind, o, who, back); }, (cls || 'ghost sm') + ' pm-svc');
  }
  function svcModal(p, kind, o, who, back) {
    var need = !waUrl(who.phone);
    var nm = inp('name', who.name, 'text', { maxlength: 120 }), ph = inp('phone', who.phone, 'tel', { inputmode: 'tel', maxlength: 40, placeholder: '0533 123 45 67' });
    var lg = select('lang', langOpts(), who.lang || 'tr'), all = h('input', { type: 'checkbox', checked: true });
    var tx = area('text', o.text, 3); tx.placeholder = T.sv_problem_ph; tx.maxLength = 1000;
    var tk = h('input', { type: 'checkbox', checked: true });
    var pre = h('p', { class: 'pm-note pm-svcpre' });
    var a = h('a', { class: 'btn', target: '_blank', rel: 'noopener', text: '💬 ' + T.sv_send });
    function draw() {
      var w = need ? { name: nm.value.trim(), phone: ph.value, lang: lg.value } : who;
      var t = svcText(p, kind, w, { text: kind === 'repair' ? tx.value.trim() : '', date: o.date });
      pre.textContent = t; a.href = waUrl(w.phone, t) || '#';
    }
    [nm, ph, lg, tx].forEach(function (x) { x.addEventListener('input', draw); });
    a.addEventListener('click', function (e) {
      if (need && !waUrl(ph.value)) { e.preventDefault(); toast(T.sv_phone_bad, true); ph.focus(); return; }
      if (kind === 'repair' && !tx.value.trim()) { e.preventDefault(); toast(T.sv_problem, true); tx.focus(); return; }
      if (readonly()) { setTimeout(closeModal, 300); return; }
      var jobs = [];
      if (need) { var d = { svc_lang: lg.value, svc_all: all.checked ? 1 : 0 }; d[kind + '_name'] = nm.value; d[kind + '_phone'] = ph.value; jobs.push(api('PUT', '/props/' + p.id, d)); }
      if (kind === 'repair' && !o.task && tk.checked) { var s = tx.value.trim(); jobs.push(api('POST', '/tasks', { prop_id: p.id, kind: 'repair', title: s.split('\n')[0].slice(0, 120), body: s, due: C.today, status: 'open' })); }
      Promise.all(jobs).then(function () { if (jobs.length) toast(T.saved); closeModal(); }).catch(fail);
    });
    var f = h('form', { class: 'pm-form', novalidate: true, onsubmit: function (e) { e.preventDefault(); a.click(); } }, [
      h('div', { class: 'pm-grid' }, [
        need ? field(kind === 'clean' ? T.sv_cn : T.sv_rn, nm) : null,
        need ? field(kind === 'clean' ? T.sv_cp : T.sv_rp, ph) : h('p', { class: 'wide', text: '👤 ' + [who.name, who.phone].filter(Boolean).join(' · ') }),
        need ? field(T.sv_lang, lg) : null,
        need && !readonly() ? h('label', { class: 'chk wide' }, [all, ' ' + T.sv_all]) : null,
        kind === 'repair' ? field(T.sv_problem, tx, 'wide') : null,
        kind === 'repair' && !o.task && !readonly() ? h('label', { class: 'chk wide' }, [tk, ' ' + T.sv_task]) : null
      ]),
      h('p', { class: 'sub', text: T.sv_preview }), pre,
      p.address ? null : h('p', { class: 'pm-warn', text: T.sv_noaddr }),
      h('p', { class: 'pm-acts' }, [a])
    ]);
    draw();
    modal((kind === 'clean' ? '🧹 ' : '🛠 ') + T['sv_' + kind] + ' · ' + label(p), f, false, after(back));
  }

  /* ---------- Yükleme ve gezinme ---------- */
  function load() {
    return api('GET', '').then(function (d) { S.d = d; render(); }).catch(function (e) { clear(root).appendChild(h('p', { class: 'note warn', text: e.message || T.err })); });
  }
  function reload() { return api('GET', '').then(function (d) { S.d = d; render(); }).catch(fail); }
  /* İç pencere kapanınca veriyi tazele; mülk penceresinden açıldıysa ona geri dön */
  function after(back) { return function () { reload().then(function () { if (back) openProp(back[0], back[1]); }); }; }
  function go(v) { S.view = v; history.replaceState(null, '', location.pathname + location.search + '#' + v); render(); window.scrollTo({ top: root.offsetTop - 80, behavior: 'smooth' }); }

  function header() {
    var d = S.d;
    var lim = d.limit === null ? T.unlimited : d.limit;
    var bar = h('div', { class: 'pm-head' }, [
      h('div', { class: 'pm-limit' }, [
        h('b', { text: d.limit === null ? d.count + ' · ' + T.unlimited : tr('limit', d.count, lim) }),
        d.sub ? h('span', { class: 'sub', text: tr('sub_until', d.sub.name, dateL(d.sub.ends)) }) : (d.limit !== null ? h('span', { class: 'sub', text: tr('limit_free', d.free) }) : null),
        d.limit !== null ? h('a', { class: 'ghost sm', href: '#pm-paket', text: T.buy }) : null
      ])
    ]);
    var wrap = h('div', {}, [bar]);
    if (d.readonly) wrap.appendChild(h('p', { class: 'pm-warn red', text: T.readonly }));
    var nav = h('nav', { class: 'pm-nav', 'aria-label': T.v_dash });
    VIEWS.forEach(function (v) {
      var n = v[0] === 'isler' && d.summary.tasks ? ' (' + d.summary.tasks + ')' : '';
      nav.appendChild(h('a', { href: '#' + v[0], class: S.view === v[0] ? 'on' : '', text: T[v[1]] + n, onclick: function (e) { e.preventDefault(); go(v[0]); } }));
    });
    wrap.appendChild(nav);
    return wrap;
  }

  function render() {
    if (!S.d) return;
    clear(root);
    root.appendChild(header());
    var box = h('div', { class: 'pm-view' });
    root.appendChild(box);
    ({ ozet: vDash, mulkler: vProps, takvim: vCal, isler: vTasks, kisiler: vPeople, rapor: vRep, yukle: vImport }[S.view] || vDash)(box);
  }

  /* ---------- Özet ---------- */
  function tile(n, label, cls, onclick, title) {
    return h(onclick ? 'button' : 'div', { type: onclick ? 'button' : null, class: 'pm-tile' + (cls ? ' ' + cls : ''), onclick: onclick, title: title || null }, [h('strong', { text: String(n) }), h('span', { text: label })]);
  }
  function filterTo(st) { return function () { S.st = st; S.q = ''; go('mulkler'); }; }
  function vDash(box) {
    var s = S.d.summary;
    if (!s.props) {
      box.appendChild(h('div', { class: 'pm-empty' }, [
        h('p', { text: tr('d_start', S.d.free) }),
        h('p', {}, [btn('＋ ' + T.prop_new, function () { openProp(null); }, 'btn'), ' ', btn('📋 ' + T.v_import, function () { go('yukle'); }, 'ghost')])
      ]));
      return;
    }
    var tiles = h('div', { class: 'pm-tiles' }, [
      tile(s.props, T.d_props, '', filterTo('')),
      tile(s.paid, T.d_paid, 'ok', filterTo('paid')),
      tile(s.wait, T.d_wait, s.wait ? 'amber' : '', filterTo('wait')),
      tile(s.late, T.d_late, s.late ? 'red' : '', filterTo('late')),
      tile(s.empty, T.d_empty, '', filterTo('empty')),
      s.daily ? tile(s.occupied + ' / ' + s.daily, T.d_occupied, '', filterTo('daily')) : null,
      tile(money(s.collected) + ' / ' + money(s.expected), T.d_collected + ' · ' + T.d_expected, 'wide'),
      s.arrears ? tile(money(s.arrears), T.d_arrears, 'red', filterTo('late')) : null,
      s.aidat_unpaid ? tile(s.aidat_unpaid, T.d_aidat, 'amber', filterTo('aidat')) : null,
      s.bills_unpaid ? tile(s.bills_unpaid, T.d_bills, 'amber', filterTo('bills')) : null,
      s.ending ? tile(s.ending, T.d_ending, 'amber', filterTo('ending')) : null,
      s.daily ? tile(s.in_today + ' / ' + s.out_today, T.d_in + ' / ' + T.d_out, '', function () { go('takvim'); }) : null,
      s.dirty ? tile(s.dirty, T.d_dirty, 'amber', filterTo('dirty')) : null,
      tile(s.tasks, T.d_tasks, s.tasks ? 'amber' : '', function () { go('isler'); })
    ]);
    box.appendChild(tiles);

    // Dikkat isteyenler
    var att = [];
    S.d.props.forEach(function (p) {
      if (p.archived) return;
      if (p.status === 'late') att.push([0 - p.late_days, p, '🔴 ' + tr('late_days', p.late_days) + ' · ' + money(p.arrears), p.rent_wa]);
      if (p.aidat_state === 'late') att.push([5, p, '🟠 ' + T.ch_aidat + ': ' + T.st_late, '']);
      if (p.bills_unpaid) att.push([6, p, '🟠 ' + T.d_bills, '']);
      if (p.lease && p.lease.ends_in !== null && p.lease.ends_in <= 60) att.push([7, p, p.lease.ends_in < 0 ? '⚠️ ' + T.ended : '📅 ' + tr('ends_in', p.lease.ends_in), '']);
      if (p.clean_status === 'issue') att.push([3, p, '🛠 ' + T.cl_issue, '']);
      if (p.kind === 'daily' && p.next_in && p.next_in['in'] <= addDays(S.d.today, 1) && p.clean_status !== 'ready') att.push([1, p, '🧹 ' + T['cl_' + p.clean_status] + ' · ' + T.b_in + ' ' + dateL(p.next_in['in']), '']);
    });
    att.sort(function (a, b) { return a[0] - b[0]; });
    box.appendChild(h('h3', { class: 'pm-h', text: T.d_attention }));
    if (!att.length) box.appendChild(h('p', { class: 'pm-ok', text: T.d_all_good }));
    var ul = h('div', { class: 'pm-list' });
    att.slice(0, 40).forEach(function (a) {
      var p = a[1];
      ul.appendChild(h('div', { class: 'pm-row', onclick: function (e) { if (e.target.closest('a,button')) return; openProp(p.id, a[0] <= 0 ? 'pay' : null); } }, [
        h('div', { class: 'pm-rmain' }, [h('b', { text: label(p) }), h('span', { class: 'sub', text: a[2] + (p.lease ? ' · ' + (p.lease.name || '') : '') })]),
        h('div', { class: 'pm-ract' }, [
          p.rent_now && p.rent_now.state !== 'paid' && a[0] <= 0 && !readonly() ? btn('✅ ' + T.mark_paid, function (e) { markPaid(p.rent_now, e.target); }, 'btn sm') : null,
          a[3] ? linkBtn('💬 ' + T.remind, a[3]) : null,
          a[0] === 1 ? svcBtn(p, 'clean', { date: S.d.today }) : null
        ])
      ]));
    });
    box.appendChild(ul);

    // Bugün / yarın (günlük kiralık)
    var tom = addDays(S.d.today, 1);
    var bk = (S.d.bookings || []).filter(function (b) { return b['in'] === S.d.today || b['in'] === tom || b.out === S.d.today || b.out === tom; });
    if (bk.length) {
      box.appendChild(h('h3', { class: 'pm-h', text: T.d_today }));
      var l2 = h('div', { class: 'pm-list' });
      bk.forEach(function (b) {
        var p = prop(b.prop_id); if (!p) return;
        var isIn = b['in'] === S.d.today || b['in'] === tom;
        l2.appendChild(h('div', { class: 'pm-row', onclick: function (e) { if (e.target.closest('a,button')) return; bookingForm(p, b); } }, [
          h('div', { class: 'pm-rmain' }, [h('b', { text: (isIn ? '🟢 ' + T.b_in : '🔵 ' + T.b_out) + ' · ' + dateL(isIn ? b['in'] : b.out) + ' · ' + label(p) }),
            h('span', { class: 'sub', text: (b.guest || '') + (b.guests ? ' (' + b.guests + ')' : '') + (isIn && b.time ? ' · ' + b.time : '') + (isIn ? ' · 🧹 ' + T['cl_' + p.clean_status] : '') })]),
          h('div', { class: 'pm-ract' }, [isIn && b.guest_wa ? linkBtn('💬 ' + T.b_wa, b.guest_wa) : null, !isIn ? svcBtn(p, 'clean', { date: b.out }) : null])
        ]));
      });
      box.appendChild(l2);
    }

    var dg = h('input', { type: 'checkbox', checked: C.digest, onchange: function () { C.digest = dg.checked; api('POST', '/settings', { digest: dg.checked ? 1 : 0 }).then(function () { toast(T.saved); }).catch(fail); } });
    box.appendChild(h('p', { class: 'pm-set' }, [h('label', { class: 'chk' }, [dg, ' ' + T.digest]), ' ', h('a', { class: 'sub', href: C.tgUrl, text: T.digest_hint })]));
  }

  function markPaid(c, b) {
    busy(b, true);
    api('PUT', '/charges/' + c.id, { paid: c.amount, paid_on: S.d.today, method: 'bank' }).then(function () { toast(T.saved); return reload(); }).catch(function (e) { busy(b, false); fail(e); });
  }

  /* ---------- Mülkler ---------- */
  function matches(p) {
    if (!!p.archived !== S.arch) return false;
    if (S.grp && (p.group || '') !== S.grp) return false;
    var st = S.st;
    if (st === 'daily' && p.kind !== 'daily') return false;
    if (st === 'aidat' && p.aidat_state !== 'late') return false;
    if (st === 'bills' && !p.bills_unpaid) return false;
    if (st === 'dirty' && !(p.kind === 'daily' && (p.clean_status === 'dirty' || p.clean_status === 'cleaning'))) return false;
    if (st === 'ending' && !(p.lease && p.lease.ends_in !== null && p.lease.ends_in <= 60)) return false;
    if (['paid', 'wait', 'late', 'empty', 'own'].indexOf(st) > -1) {
      var ps = p.status === 'partial' ? 'wait' : p.status;
      if (st === 'empty' ? p.status !== 'empty' : ps !== st) return false;
    }
    if (S.q) {
      var q = S.q.toLowerCase();
      var hay = [p.name, p.code, p.group, p.address, p.lease && p.lease.name, p.lease && p.lease.phone, p.occupied && p.occupied.guest].join(' ').toLowerCase();
      if (hay.indexOf(q) < 0) return false;
    }
    return true;
  }
  function vProps(box) {
    var groups = {}; S.d.props.forEach(function (p) { if (p.group) groups[p.group] = 1; });
    var q = h('input', { type: 'search', placeholder: T.search, value: S.q, oninput: function () { S.q = q.value; drawList(); } });
    var st = select('st', [['', T.filter_status + ': ' + T.all], ['paid', T.st_paid], ['wait', T.st_wait], ['late', T.st_late], ['empty', T.st_empty], ['daily', T.k_daily], ['own', T.st_own], ['aidat', T.d_aidat], ['bills', T.d_bills], ['ending', T.d_ending], ['dirty', T.d_dirty]], S.st);
    st.onchange = function () { S.st = st.value; drawList(); };
    var gs = Object.keys(groups).sort();
    var gr = gs.length ? select('grp', [['', T.filter_group + ': ' + T.all]].concat(gs.map(function (g) { return [g, g]; })), S.grp) : null;
    if (gr) gr.onchange = function () { S.grp = gr.value; drawList(); };
    var ar = h('input', { type: 'checkbox', checked: S.arch, onchange: function () { S.arch = ar.checked; drawList(); } });
    box.appendChild(h('div', { class: 'pm-bar' }, [q, st, gr, h('label', { class: 'chk sub' }, [ar, ' ' + T.archived]),
      btn('＋ ' + T.prop_new, function () { openProp(null); }, 'btn sm', { disabled: readonly() }), btn('⬇ ' + T.csv, csvProps)]));
    var list = h('div', { class: 'pm-cards' });
    box.appendChild(list);
    function drawList() {
      clear(list);
      var rows = S.d.props.filter(matches);
      if (!rows.length) { list.appendChild(h('p', { class: 'pm-empty', text: S.d.props.length ? T.no_results : tr('d_start', S.d.free) })); return; }
      rows.forEach(function (p) { list.appendChild(propCard(p)); });
    }
    drawList();
  }
  function propCard(p) {
    var who = '', money1 = '';
    if (p.kind === 'daily') who = p.occupied ? '🛏 ' + (p.occupied.guest || T.st_occupied) + ' → ' + dateL(p.occupied.out) : (p.next_in ? '⏭ ' + dateL(p.next_in['in']) + ' ' + (p.next_in.guest || '') : '');
    else if (p.lease) { who = '👤 ' + (p.lease.name || '') + (p.lease.phone ? ' · ' + p.lease.phone : ''); money1 = money(p.lease.rent, p.lease.cur) + (p.rent_now ? ' · ' + dateL(p.rent_now.due) : ''); }
    var tags = [stTag(p.status)];
    if (p.status === 'late' && p.late_days) tags.push(h('span', { class: 'pm-tag t-late', text: tr('late_days', p.late_days) }));
    if (p.aidat_state) tags.push(h('span', { class: 'pm-tag t-' + p.aidat_state, text: T.aidat_short + ': ' + (T['st_' + p.aidat_state] || '') }));
    if (p.kind === 'daily') tags.push(h('span', { class: 'pm-tag c-' + p.clean_status, text: '🧹 ' + T['cl_' + p.clean_status] }));
    if (p.tasks) tags.push(h('span', { class: 'pm-tag', text: '📌 ' + p.tasks }));
    if (p.lease && p.lease.ends_in !== null && p.lease.ends_in <= 60) tags.push(h('span', { class: 'pm-tag t-wait', text: p.lease.ends_in < 0 ? T.ended : tr('ends_in', p.lease.ends_in) }));
    return h('div', { class: 'pm-card s-' + p.status, tabindex: '0', onclick: function (e) { if (e.target.closest('a,button')) return; openProp(p.id); }, onkeydown: function (e) { if (e.key === 'Enter') openProp(p.id); } }, [
      h('div', { class: 'pm-ctop' }, [h('b', { text: label(p) }), p.group ? h('span', { class: 'sub', text: p.group }) : null]),
      who ? h('div', { class: 'pm-who', text: who }) : null,
      money1 ? h('div', { class: 'pm-money', text: money1 }) : null,
      h('div', { class: 'pm-tags' }, tags),
      h('div', { class: 'pm-ract' }, [
        p.rent_now && p.rent_now.state !== 'paid' && !readonly() ? btn('✅ ' + T.mark_paid, function (e) { markPaid(p.rent_now, e.target); }, 'btn sm') : null,
        p.rent_wa ? linkBtn('💬 ' + T.remind, p.rent_wa) : null,
        p.lease && p.lease.phone ? linkBtn('📞', 'tel:' + p.lease.phone.replace(/[^\d+]/g, '')) : null,
        svcNeed(p) ? svcBtn(p, 'clean') : null,
        svcNeed(p) ? svcBtn(p, 'repair') : null
      ])
    ]);
  }
  function svcNeed(p) { return !p.archived && (p.status === 'empty' || (p.kind === 'daily' && p.clean_status !== 'ready')); }
  function csvCell(v) { v = v === null || v === undefined ? '' : String(v); return /[";\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }
  function download(name, rows) {
    var csv = '﻿' + rows.map(function (r) { return r.map(csvCell).join(';'); }).join('\r\n');
    var a = h('a', { href: URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })), download: name });
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  }
  function csvProps() {
    var rows = [[T.f_code, T.f_name, T.f_group, T.f_kind, T.f_city, T.f_address, T.filter_status, T.l_name, T.l_phone, T.l_rent, T.l_due_day, T.l_start, T.l_end, T.l_deposit, T.d_arrears, T.f_aidat, T.f_owner]];
    S.d.props.filter(matches).forEach(function (p) {
      var l = p.lease || {};
      rows.push([p.code, p.name, p.group, T['k_' + p.kind], C.cities[p.city] || '', p.address, T['st_' + p.status], l.name, l.phone, l.rent ? money(l.rent, l.cur) : '', l.due_day, dateL(l.start), dateL(l.end), l.deposit ? money(l.deposit, l.cur) : '', p.arrears ? money(p.arrears) : '', p.aidat ? money(p.aidat, p.aidat_cur) : '', personName(p.owner_id)]);
    });
    download('mulkler-' + S.d.today + '.csv', rows);
  }

  /* ---------- Mülk penceresi ---------- */
  function openProp(id, tab) {
    var p = id ? prop(id) : null;
    if (id && !p) return;
    var tabs = p ? [['general', 't_general']].concat(p.kind === 'daily' ? [['book', 't_book']] : [['tenant', 't_tenant']]).concat([['pay', 't_pay'], ['exp', 't_exp'], ['tasks', 't_tasks'], ['checks', 't_checks'], ['files', 't_files']]) : [['general', 't_general']];
    var cur = tab && tabs.some(function (t) { return t[0] === tab; }) ? tab : (p ? (p.kind === 'daily' ? 'book' : (p.lease ? 'pay' : 'tenant')) : 'general');
    if (p && p.kind === 'empty' && !tab) cur = 'tenant';
    var nav = h('div', { class: 'pm-tabs', role: 'tablist' });
    var body = h('div', { class: 'pm-tbody' });
    var svc = h('div', { class: 'pm-svcbar' });
    var wrap = h('div', {}, [p ? h('div', { class: 'pm-ptop' }, [stTag(p.status), p.group ? h('span', { class: 'sub', text: p.group }) : null, p.address ? h('span', { class: 'sub', text: '📍 ' + p.address }) : null]) : null, svc, nav, body]);
    function show(t) {
      cur = t;
      clear(svc);
      if (p && !p.archived) {
        var vac = p.status === 'empty';
        svc.className = 'pm-svcbar' + (vac ? ' on' : '');
        if (vac) svc.appendChild(h('b', { text: '🏠 ' + T.sv_empty }));
        svc.appendChild(h('div', { class: 'pm-ract' }, [svcBtn(p, 'clean', {}, [p.id, t], vac ? 'btn sm' : ''), svcBtn(p, 'repair', {}, [p.id, t], vac ? 'btn sm' : '')]));
      }
      clear(nav); tabs.forEach(function (x) { nav.appendChild(h('button', { type: 'button', role: 'tab', class: x[0] === t ? 'on' : '', 'aria-selected': x[0] === t ? 'true' : 'false', text: T[x[1]], onclick: function () { show(x[0]); } })); });
      clear(body);
      ({ general: tGeneral, tenant: tTenant, pay: tPay, exp: tExp, book: tBook, tasks: tTasksP, checks: tChecks, files: tFiles }[t])(body, p, refresh);
    }
    function refresh() { return api('GET', '').then(function (d) { S.d = d; render(); p = p ? prop(p.id) : null; if (p) show(cur); }).catch(fail); }
    modal(p ? label(p) : T.prop_new, wrap, true);
    if (p) history.replaceState(null, '', location.pathname + location.search + '#p' + p.id);
    show(cur);
  }

  function tGeneral(box, p, refresh) {
    var last = S.d.props.filter(function (x) { return x.clean_phone || x.repair_phone; }).pop() || {};
    p = p || { kind: 'long', aidat_cur: 'GBP', aidat_payer: 'owner', aidat_day: 1, clean_name: last.clean_name, clean_phone: last.clean_phone, repair_name: last.repair_name, repair_phone: last.repair_phone, svc_lang: last.svc_lang };
    var owners = [['', T.f_owner_me]].concat(people('owner').map(function (o) { return [o.id, o.name]; }));
    var cleaners = [['', '—']].concat(people('cleaner').map(function (o) { return [o.id, o.name]; }));
    var kind = select('kind', [['long', T.k_long], ['daily', T.k_daily], ['empty', T.k_empty], ['own', T.k_own]], p.kind);
    var dailyBox = h('div', { class: 'pm-grid' }, [
      field(T.f_cleaner, select('cleaner_id', cleaners, p.cleaner_id)),
      field(T.f_checkin, inp('checkin_time', p.checkin_time || '15:00', 'time')),
      field(T.f_access, area('access_info', p.access_info, 2), 'wide', T.f_access_hint),
      field(T.f_ical, area('ical_in', p.ical_in, 2), 'wide', p.ical_err ? tr('ical_err', p.ical_err) : null),
      p.ical_out ? h('div', { class: 'pm-f wide' }, [h('span', { text: T.f_ical_out }), h('div', { class: 'pm-copy' }, [h('code', { text: p.ical_out }), btn(T.copy, function () { copy(p.ical_out); })])]) : null
    ]);
    var f = h('form', { class: 'pm-form', novalidate: true }, [
      h('div', { class: 'pm-grid' }, [
        field(T.f_name, inp('name', p.name, 'text', { required: true, maxlength: 190 }), 'wide'),
        field(T.f_code, inp('code', p.code, 'text', { maxlength: 40 })),
        field(T.f_group, inp('group', p.group, 'text', { maxlength: 120, list: 'pm-groups' })),
        field(T.f_kind, kind),
        field(T.f_city, select('city', cityOpts(), p.city)),
        field(T.f_address, inp('address', p.address, 'text', { maxlength: 255, placeholder: T.sv_addr_ph }), 'wide'),
        field(T.f_owner, select('owner_id', owners, p.owner_id)),
        field(T.f_fee, inp('fee_pct', p.fee_pct, 'text', { inputmode: 'decimal' }), '', T.f_fee_hint),
        field(T.f_aidat, inp('aidat', p.aidat, 'text', { inputmode: 'decimal' })),
        field('', select('aidat_cur', curOpts(), p.aidat_cur || 'GBP')),
        field(T.f_aidat_payer, select('aidat_payer', [['owner', T.payer_owner], ['tenant', T.payer_tenant]], p.aidat_payer)),
        field(T.f_aidat_day, inp('aidat_day', p.aidat_day || 1, 'number', { min: 1, max: 28 })),
        field(T.f_aidat_to, inp('aidat_to', p.aidat_to, 'text', { maxlength: 190 }), 'wide'),
        field(T.f_meters, inp('meters', p.meters, 'text', { maxlength: 255 }), 'wide'),
        field(T.f_notes, area('notes', p.notes, 2), 'wide')
      ]),
      dailyBox,
      h('div', { class: 'pm-box pm-svcset' }, [h('h3', { class: 'pm-h', text: '🧹🛠 ' + T.sv_h }), h('p', { class: 'sub', text: T.sv_hint }), h('div', { class: 'pm-grid' }, [
        field(T.sv_cn, inp('clean_name', p.clean_name, 'text', { maxlength: 120 })),
        field(T.sv_cp, inp('clean_phone', p.clean_phone, 'tel', { inputmode: 'tel', maxlength: 40, placeholder: '0533 123 45 67' })),
        field(T.sv_rn, inp('repair_name', p.repair_name, 'text', { maxlength: 120 })),
        field(T.sv_rp, inp('repair_phone', p.repair_phone, 'tel', { inputmode: 'tel', maxlength: 40, placeholder: '0533 123 45 67' })),
        field(T.sv_lang, select('svc_lang', langOpts(), p.svc_lang || 'tr')),
        h('label', { class: 'chk wide' }, [h('input', { type: 'checkbox', name: 'svc_all' }), ' ' + T.sv_all])
      ])]),
      p.id ? h('p', { class: 'pm-acts' }, [h('button', { class: 'btn', type: 'submit', text: T.save, disabled: readonly() && !p.id })]) : null
    ]);
    // 1.49: yeni mülkte kiracı ve kira bilgisi aynı ekranda (isteğe bağlı), tek "Kaydet"
    var leaseF = null, leaseBox = null, newActs = null;
    if (!p.id) {
      leaseF = leaseForm({}, null, null, true);
      leaseBox = h('div', { class: 'pm-box pm-newlease' }, [h('h3', { class: 'pm-h', text: '👤 ' + (T.l_add_opt || T.l_add) }), leaseF]);
      newActs = h('p', { class: 'pm-acts' }, [h('button', { class: 'btn', type: 'button', text: T.save, disabled: readonly(), onclick: function () { if (f.requestSubmit) f.requestSubmit(); else f.onsubmit(new Event('submit')); } })]);
    }
    var dl = h('datalist', { id: 'pm-groups' });
    Object.keys(S.d.props.reduce(function (o, x) { if (x.group) o[x.group] = 1; return o; }, {})).forEach(function (g) { dl.appendChild(h('option', { value: g })); });
    f.appendChild(dl);
    function toggleDaily() { dailyBox.hidden = kind.value !== 'daily'; if (leaseBox) leaseBox.hidden = kind.value !== 'long'; }
    kind.onchange = toggleDaily; toggleDaily();
    f.onsubmit = function (e) {
      e.preventDefault();
      var d = formData(f); var b = f.querySelector('[type=submit]') || (newActs && newActs.querySelector('button'));
      if (!d.name.trim()) { toast(T.f_name, true); return; }
      if ((d.clean_phone && !waUrl(d.clean_phone)) || (d.repair_phone && !waUrl(d.repair_phone))) { toast(T.sv_phone_bad, true); return; }
      if (d.kind !== 'daily') { delete d.ical_in; }
      var ld = leaseF && d.kind === 'long' ? formData(leaseF) : null;
      if (ld && !String(ld.rent || '').trim() && !String(ld.name || '').trim()) ld = null; // kiracı girilmediyse atla
      if (ld && !String(ld.rent || '').trim()) { toast(T.l_rent, true); var ri = leaseF.querySelector('[name=rent]'); if (ri) ri.focus(); return; }
      busy(b, true);
      (p.id ? api('PUT', '/props/' + p.id, d) : api('POST', '/props', d)).then(function (r) {
        if (!p.id) {
          var after = ld ? api('POST', '/leases', Object.assign(ld, { prop_id: r.id })) : Promise.resolve();
          return after.then(function () {
            toast(T.saved);
            return api('GET', '').then(function (dd) { S.d = dd; render(); openProp(r.id, d.kind === 'daily' ? 'book' : (ld ? 'pay' : 'tenant')); });
          });
        }
        toast(T.saved);
        return refresh();
      }).catch(function (er) { busy(b, false); fail(er); });
    };
    box.appendChild(f);
    if (!p.id) { box.appendChild(leaseBox); box.appendChild(newActs); toggleDaily(); return; }
    var lb = listingBox(p, false); if (lb) box.appendChild(lb);
    var extra = h('div', { class: 'pm-acts sep' }, [
      p.kind === 'daily' && p.ical_in ? btn('🔄 ' + T.ical_sync, function (e) { busy(e.target, true); api('POST', '/props/' + p.id + '/ical', {}).then(function () { toast(T.saved); return refresh(); }).catch(function (er) { busy(e.target, false); fail(er); }); }) : null,
      btn(p.archived ? '♻️ ' + T.unarchive : '🗄 ' + T.archive, function (e) {
        busy(e.target, true);
        api('PUT', '/props/' + p.id, { archived: p.archived ? 0 : 1 }).then(function () { toast(T.saved); closeModal(); return reload(); }).catch(function (er) { busy(e.target, false); fail(er); });
      }, 'ghost sm', { title: T.archive_hint }),
      btn(T.prop_del, function (e) {
        if (!confirm(T.prop_del_confirm)) return;
        busy(e.target, true);
        api('DELETE', '/props/' + p.id).then(function () { toast(T.saved); closeModal(); return reload(); }).catch(function (er) { busy(e.target, false); fail(er); });
      }, 'linkbtn pm-del')
    ]);
    box.appendChild(extra);
    box.appendChild(h('p', { class: 'sub', text: T.archive_hint }));
  }

  /* Boş mülk → ilan taslağı (1.37). Yayın ilan formunda emlakçının onayıyla. */
  function listingBox(p, hint) {
    if (!p || !p.id || p.kind === 'own') return null;
    var linked = !!p.listing_id;
    var ab = null; // 1.38.4: günlük kiralık mülk → AdaBook (online rezervasyon), takvim ortak
    if (p.kind === 'daily') {
      ab = linked
        ? h('div', { class: 'pm-ab' }, [h('p', { class: 'sub', text: T['ab_' + (p.adabook || 'off')] || T.ab_off }),
            h('p', { class: 'pm-acts' }, [h('a', { class: p.adabook === 'on' ? 'ghost sm' : 'btn sm gold', href: C.abUrl + '#l' + p.listing_id, text: '⚡ ' + (p.adabook === 'off' || !p.adabook ? T.ab_add : T.ab_manage) })])])
        : h('p', { class: 'sub pm-ab', text: T.ab_need });
    }
    return h('div', { class: 'pm-box pm-tolist' }, [
      h('b', { text: '🏷 ' + (linked ? tr('tl_linked', p.listing_id) : T.tl_title) }),
      h('p', { class: 'sub', text: linked ? T.tl_linked_hint : (hint ? T.tl_hint_empty : T.tl_hint) }),
      h('p', { class: 'pm-acts' }, [btn(linked ? T.tl_open : T.tl_btn, function (e) {
        busy(e.target, true);
        api('POST', '/props/' + p.id + '/to-listing', {}).then(function (r) {
          toast(r.existing ? T.tl_open : tr('tl_done', r.photos || 0));
          setTimeout(function () { location.href = r.edit; }, 700);
        }).catch(function (er) { busy(e.target, false); fail(er); });
      }, linked ? 'ghost sm' : 'btn sm')]),
      ab
    ]);
  }

  function leaseForm(p, l, refresh, embed) {
    l = l || { cur: 'GBP', every: 1, due_day: 1, lang: 'tr', deposit_status: 'held', bills_payer: 'tenant' };
    var f = h('form', { class: 'pm-form', novalidate: true }, [
      h('div', { class: 'pm-grid' }, [
        field(T.l_name, inp('name', l.name, 'text', { maxlength: 120 }), 'wide'),
        field(T.l_phone, inp('phone', l.phone, 'tel', { inputmode: 'tel', placeholder: '+90 533 …' })),
        field(T.l_email, inp('email', l.email, 'email')),
        field(T.l_lang, select('lang', langOpts(), l.lang)),
        field(T.l_nat, inp('nat', l.nat, 'text', { maxlength: 60 })),
        field(T.l_idno, inp('idno', l.idno, 'text', { maxlength: 60 })),
        field(T.l_emergency, inp('emergency', l.emergency, 'text', { maxlength: 190 })),
        field(T.l_rent, inp('rent', l.rent || '', 'text', { inputmode: 'decimal', required: true })),
        field('', select('cur', curOpts(), l.cur)),
        field(T.l_every, select('every', [[1, T.ev_1], [2, T.ev_2], [3, T.ev_3], [6, T.ev_6], [12, T.ev_12]], l.every)),
        field(T.l_due_day, inp('due_day', l.due_day, 'number', { min: 1, max: 28 })),
        field(T.l_start, inp('start', l.start, 'date')),
        field(T.l_end, inp('end', l.end, 'date')),
        field(T.l_deposit, inp('deposit', l.deposit, 'text', { inputmode: 'decimal' })),
        field(T.l_dep_status, select('deposit_status', [['held', T.dep_held], ['returned', T.dep_returned], ['partial', T.dep_partial], ['none', T.dep_none]], l.deposit_status)),
        field(T.l_dep_note, inp('deposit_note', l.deposit_note, 'text', { maxlength: 255 }), 'wide'),
        field(T.l_bills, select('bills_payer', [['tenant', T.payer_tenant], ['owner', T.payer_owner]], l.bills_payer)),
        !l.id ? field(T.l_track, inp('track_from', C.today.slice(0, 7), 'month'), '', T.l_track_hint) : null,
        field(T.f_notes, area('notes', l.notes, 2), 'wide')
      ]),
      embed ? null : h('p', { class: 'pm-acts' }, [h('button', { class: 'btn', type: 'submit', text: T.save, disabled: readonly() })])
    ]);
    if (embed) { f.onsubmit = function (e) { e.preventDefault(); }; return f; }
    f.onsubmit = function (e) {
      e.preventDefault();
      var d = formData(f); var b = f.querySelector('[type=submit]');
      if (!l.id) d.prop_id = p.id;
      busy(b, true);
      (l.id ? api('PUT', '/leases/' + l.id, d) : api('POST', '/leases', d)).then(function () { toast(T.saved); return refresh(); }).catch(function (er) { busy(b, false); fail(er); });
    };
    return f;
  }
  function tTenant(box, p, refresh) {
    var l = p.lease;
    if (!l) {
      box.appendChild(h('p', { class: 'pm-note', text: T.l_none }));
      var lb = listingBox(p, true); if (lb) box.appendChild(lb);
      box.appendChild(h('h3', { class: 'pm-h', text: T.l_add }));
      box.appendChild(leaseForm(p, null, refresh));
    } else {
      var linkTxt = tr('l_link_text', l.name || '', l.tenant_link);
      box.appendChild(h('div', { class: 'pm-box' }, [
        h('b', { text: '👤 ' + (l.name || '') }),
        h('div', { class: 'pm-ract' }, [
          l.phone ? linkBtn('📞 ' + T.call, 'tel:' + l.phone.replace(/[^\d+]/g, '')) : null,
          l.phone ? linkBtn('💬 ' + T.wa, waUrl(l.phone)) : null,
          p.rent_wa ? linkBtn('💬 ' + T.remind, p.rent_wa) : null
        ]),
        l.ends_in !== null ? h('p', { class: l.ends_in <= 60 ? 'pm-warn' : 'sub', text: l.ends_in < 0 ? T.ended : tr('ends_in', l.ends_in) }) : null,
        h('div', { class: 'pm-f wide' }, [h('span', { text: T.l_link }), h('div', { class: 'pm-copy' }, [h('code', { text: l.tenant_link }), btn(T.copy, function () { copy(l.tenant_link); }),
          l.phone ? linkBtn('💬 ' + T.l_link_wa, waUrl(l.phone, linkTxt)) : null]), h('small', { text: T.l_link_hint })])
      ]));
      box.appendChild(leaseForm(p, l, refresh));
      // Kiracı çıktı
      var ef = h('form', { class: 'pm-form pm-box', novalidate: true }, [
        h('h3', { class: 'pm-h', text: T.l_end_btn }),
        h('div', { class: 'pm-grid' }, [
          field(T.l_end_date, inp('end', C.today, 'date')),
          field(T.l_dep_status, select('deposit_status', [['returned', T.dep_returned], ['partial', T.dep_partial], ['held', T.dep_held], ['none', T.dep_none]], l.deposit ? 'returned' : 'none')),
          field(T.l_dep_note, inp('deposit_note', l.deposit_note, 'text', { maxlength: 255 }), 'wide'),
          h('label', { class: 'chk wide' }, [h('input', { type: 'checkbox', name: 'make_empty', checked: true }), ' ' + T.l_make_empty])
        ]),
        h('p', { class: 'pm-acts' }, [h('button', { class: 'ghost', type: 'submit', text: T.l_end_btn, disabled: readonly() })])
      ]);
      ef.onsubmit = function (e) {
        e.preventDefault(); var b = ef.querySelector('[type=submit]'); busy(b, true);
        api('POST', '/leases/' + l.id + '/end', formData(ef)).then(function () { toast(T.saved); return refresh(); }).then(function () { var mb = box.closest('.pm-mbody'); if (mb) mb.scrollTop = 0; }).catch(function (er) { busy(b, false); fail(er); });
      };
      box.appendChild(h('details', { class: 'pm-det' }, [h('summary', { text: '🚪 ' + T.l_end_btn }), ef]));
    }
    var old = (S.d.leases_old || []).filter(function (x) { return x.prop_id === p.id; });
    if (old.length) {
      box.appendChild(h('h3', { class: 'pm-h', text: T.l_old }));
      var t = h('table', { class: 'pm-table' });
      old.forEach(function (x) { t.appendChild(h('tr', {}, [h('td', { text: x.name || '' }), h('td', { text: x.phone || '' }), h('td', { text: dateL(x.start) + ' – ' + dateL(x.end) }), h('td', { class: 'n', text: money(x.rent, x.cur) }), h('td', { text: x.deposit ? T['dep_' + x.deposit_status] : '' })])); });
      box.appendChild(h('div', { class: 'pm-scroll' }, [t]));
    }
  }

  function chargeForm(p, c, refresh) {
    c = c || { kind: 'elec', cur: (p.lease && p.lease.cur) || 'GBP', due: C.today, amount: '', paid: 0 };
    var f = h('form', { class: 'pm-form', novalidate: true }, [
      h('div', { class: 'pm-grid' }, [
        c.id ? h('p', { class: 'wide', text: T['ch_' + c.kind] + ' · ' + monthName(c.period) }) : field(T.c_kind, select('kind', ['elec', 'water', 'net', 'gas', 'tax', 'aidat', 'rent', 'other'].map(function (k) { return [k, T['ch_' + k]]; }), c.kind)),
        field(T.c_amount, inp('amount', c.amount, 'text', { inputmode: 'decimal' })),
        !c.id ? field('', select('cur', curOpts(), c.cur)) : null,
        field(T.c_due, inp('due', c.due, 'date')),
        field(T.c_paid, inp('paid', c.paid || '', 'text', { inputmode: 'decimal' })),
        field(T.c_paid_on, inp('paid_on', c.paid_on || C.today, 'date')),
        field(T.c_method, select('method', [['bank', T.m_bank], ['cash', T.m_cash], ['card', T.m_card], ['other', T.m_other]], c.method || 'bank')),
        field(T.c_note, inp('note', c.note, 'text', { maxlength: 255 }), 'wide')
      ]),
      h('p', { class: 'pm-acts' }, [h('button', { class: 'btn', type: 'submit', text: T.save, disabled: readonly() }),
        c.id ? btn(c.kind === 'rent' || c.kind === 'aidat' ? T.c_cancel : T.delete, function (e) {
          if (!confirm(T.del_confirm)) return; busy(e.target, true);
          api('DELETE', '/charges/' + c.id).then(function () { toast(T.saved); closeModal(); }).catch(function (er) { busy(e.target, false); fail(er); });
        }, 'linkbtn pm-del') : null])
    ]);
    f.onsubmit = function (e) {
      e.preventDefault(); var d = formData(f); var b = f.querySelector('[type=submit]');
      if (!c.id) d.prop_id = p.id;
      busy(b, true);
      (c.id ? api('PUT', '/charges/' + c.id, d) : api('POST', '/charges', d)).then(function () { toast(T.saved); closeModal(); }).catch(function (er) { busy(b, false); fail(er); });
    };
    return f;
  }
  function tPay(box, p, refresh) {
    var chs = (S.d.charges || []).filter(function (c) { return c.prop_id === p.id && (c.amount > 0 || c.paid > 0); });
    box.appendChild(h('p', { class: 'pm-acts' }, [btn('＋ ' + T.c_new, function () { modal(T.c_new, chargeForm(p, null), false, after([p.id, 'pay'])); }, 'btn sm', { disabled: readonly() })]));
    box.appendChild(h('p', { class: 'sub', text: T.c_auto }));
    if (!chs.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.c_none })); return; }
    var t = h('table', { class: 'pm-table' }, [h('thead', {}, [h('tr', {}, [h('th', { text: T.c_kind }), h('th', { text: T.c_period }), h('th', { text: T.c_due }), h('th', { class: 'n', text: T.c_amount }), h('th', { class: 'n', text: T.c_paid }), h('th', { text: '' })])])]);
    var tb = h('tbody');
    chs.sort(function (a, b) { return a.due < b.due ? 1 : -1; }).forEach(function (c) {
      tb.appendChild(h('tr', { class: 'r-' + c.state }, [
        h('td', { text: T['ch_' + c.kind] }), h('td', { text: monthName(c.period) }), h('td', { text: dateL(c.due) }),
        h('td', { class: 'n', text: money(c.amount, c.cur) }), h('td', { class: 'n', text: c.paid ? money(c.paid, c.cur) + (c.paid_on ? ' · ' + dateL(c.paid_on) : '') : '' }),
        h('td', { class: 'pm-ract' }, [stTag(c.state), c.state === 'late' ? h('small', { class: 'sub', text: tr('late_days', c.late_days) }) : null,
          c.state !== 'paid' && !readonly() ? btn('✅', function (e) { busy(e.target, true); api('PUT', '/charges/' + c.id, { paid: c.amount, paid_on: C.today }).then(function () { toast(T.saved); return refresh(); }).catch(function (er) { busy(e.target, false); fail(er); }); }, 'ghost sm', { title: T.mark_paid }) : null,
          btn('✏️', function () { modal(T['ch_' + c.kind] + ' · ' + monthName(c.period), chargeForm(p, c), false, after([p.id, 'pay'])); }, 'ghost sm', { title: T.edit })])
      ]));
    });
    t.appendChild(tb);
    box.appendChild(h('div', { class: 'pm-scroll' }, [t]));
  }

  function tExp(box, p, refresh) {
    var yr = C.today.slice(0, 4);
    var list = h('div', {}, [h('p', { class: 'pm-loading', text: T.loading })]);
    var f = h('form', { class: 'pm-form pm-box', novalidate: true }, [
      h('div', { class: 'pm-grid' }, [
        field(T.e_cat, select('category', ['repair', 'clean', 'furniture', 'paint', 'bills', 'aidat', 'tax', 'insurance', 'commission', 'other'].map(function (k) { return [k, T['ec_' + k]]; }), 'repair')),
        field(T.e_date, inp('date', C.today, 'date')),
        field(T.c_amount, inp('amount', '', 'text', { inputmode: 'decimal', required: true })),
        field('', select('cur', curOpts(), 'GBP')),
        field(T.c_note, inp('note', '', 'text', { maxlength: 255 }), 'wide'),
        field(T.e_receipt, h('input', { type: 'file', name: 'rc', accept: 'image/*,application/pdf' }), 'wide')
      ]),
      h('p', { class: 'pm-acts' }, [h('button', { class: 'btn sm', type: 'submit', text: '＋ ' + T.e_new, disabled: readonly() })])
    ]);
    f.onsubmit = function (e) {
      e.preventDefault(); var d = formData(f); var b = f.querySelector('[type=submit]');
      if (num(d.amount) === null) { toast(T.c_amount, true); return; }
      d.prop_id = p.id; busy(b, true);
      var file = f.elements.rc.files[0];
      (file ? upload(file, p.id).then(function (r) { d.file_id = r.id; }) : Promise.resolve()).then(function () { return api('POST', '/expenses', d); })
        .then(function () { toast(T.saved); f.reset(); busy(b, false); draw(); }).catch(function (er) { busy(b, false); fail(er); });
    };
    box.appendChild(f); box.appendChild(list);
    function draw() {
      api('GET', '/expenses?prop_id=' + p.id).then(function (rows) {
        clear(list);
        if (!rows.length) { list.appendChild(h('p', { class: 'pm-empty', text: T.e_none })); return; }
        var tot = {}; rows.forEach(function (e) { if (e.date.slice(0, 4) === yr) tot[e.cur] = (tot[e.cur] || 0) + e.amount; });
        list.appendChild(h('p', { class: 'pm-note', text: tr('e_year', yr) + ': ' + Object.keys(tot).map(function (c) { return money(tot[c], c); }).join(' + ') }));
        var t = h('table', { class: 'pm-table' });
        rows.forEach(function (e) {
          t.appendChild(h('tr', {}, [h('td', { text: dateL(e.date) }), h('td', { text: T['ec_' + e.category] + (e.note ? ' · ' + e.note : '') }), h('td', { class: 'n', text: money(e.amount, e.cur) }),
            h('td', { class: 'pm-ract' }, [e.file ? linkBtn(e.file.img ? '🖼' : '📄', e.file.url) : null, !readonly() ? btn('🗑', function (ev) { if (!confirm(T.del_confirm)) return; busy(ev.target, true); api('DELETE', '/expenses/' + e.id).then(draw).catch(fail); }, 'ghost sm', { title: T.delete }) : null])]));
        });
        list.appendChild(h('div', { class: 'pm-scroll' }, [t]));
      }).catch(fail);
    }
    draw();
  }

  function bookingForm(p, b, preIn, back) {
    b = b || { 'in': preIn || C.today, out: addDays(preIn || C.today, 3), cur: 'GBP', source: 'direct', lang: 'en', time: p.checkin_time || '' };
    var f = h('form', { class: 'pm-form', novalidate: true }, [
      b.ext ? h('p', { class: 'pm-note', text: T.b_ext }) : null,
      h('div', { class: 'pm-grid' }, [
        field(T.b_in, inp('in', b['in'], 'date', { disabled: b.ext })),
        field(T.b_out, inp('out', b.out, 'date', { disabled: b.ext })),
        field(T.b_guest, inp('guest_name', b.guest, 'text', { maxlength: 120 })),
        field(T.b_phone, inp('guest_phone', b.phone, 'tel', { inputmode: 'tel' })),
        field(T.b_lang, select('lang', langOpts(), b.lang || 'en')),
        field(T.b_guests, inp('guests', b.guests, 'number', { min: 0, max: 99 })),
        field(T.b_time, inp('time', b.time, 'time')),
        field(T.b_source, select('source', ['direct', 'adacasa', 'airbnb', 'agent', 'other'].concat(b.source === 'booking' ? ['booking'] : []).map(function (k) { return [k, T['src_' + k]]; }), b.source)),
        field(T.b_price, inp('price', b.price, 'text', { inputmode: 'decimal' })),
        field('', select('currency', curOpts(), b.cur || 'GBP')),
        field(T.b_note, inp('note', b.note, 'text', { maxlength: 500 }), 'wide')
      ]),
      h('p', { class: 'pm-acts' }, [h('button', { class: 'btn', type: 'submit', text: T.save, disabled: readonly() }),
        b.guest_wa ? linkBtn('💬 ' + T.b_wa, b.guest_wa) : null,
        b.id && !b.ext ? btn(T.delete, function (e) { if (!confirm(T.del_confirm)) return; busy(e.target, true); api('DELETE', '/bookings/' + b.id).then(function () { toast(T.saved); closeModal(); }).catch(fail); }, 'linkbtn pm-del') : null])
    ]);
    function send(force) {
      var d = formData(f); var bt = f.querySelector('[type=submit]');
      if (b.ext) { d['in'] = b['in']; d.out = b.out; }
      if (!b.id) d.prop_id = p.id;
      if (force) d.force = 1;
      busy(bt, true);
      (b.id ? api('PUT', '/bookings/' + b.id, d) : api('POST', '/bookings', d)).then(function () { toast(T.saved); closeModal(); }).catch(function (er) {
        busy(bt, false);
        if (er.status === 409) {
          var w = f.querySelector('.pm-conf'); if (w) w.remove();
          f.insertBefore(h('p', { class: 'pm-warn red pm-conf' }, [T.b_conflict + ' ', btn(T.b_anyway, function () { send(true); }, 'ghost sm')]), f.lastChild);
          return;
        }
        fail(er);
      });
    }
    f.onsubmit = function (e) { e.preventDefault(); send(false); };
    modal((b.id ? T.t_book : T.b_new) + ' · ' + label(p), f, false, after(back));
  }
  function tBook(box, p, refresh) {
    box.appendChild(h('p', { class: 'pm-acts' }, [btn('＋ ' + T.b_new, function () { bookingForm(p, null, null, [p.id, 'book']); }, 'btn sm', { disabled: readonly() }),
      h('span', { class: 'pm-tag c-' + p.clean_status, text: '🧹 ' + T['cl_' + p.clean_status] }),
      select('cs', ['ready', 'dirty', 'cleaning', 'issue'].map(function (k) { return [k, T['cl_' + k]]; }), p.clean_status)]));
    var cs = box.querySelector('select[name=cs]');
    cs.onchange = function () { api('PUT', '/props/' + p.id, { clean_status: cs.value }).then(function () { toast(T.saved); return refresh(); }).catch(fail); };
    var bk = (S.d.bookings || []).filter(function (b) { return b.prop_id === p.id && b.out >= addDays(C.today, -7); });
    if (!bk.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.b_none })); }
    var l = h('div', { class: 'pm-list' });
    bk.forEach(function (b) {
      l.appendChild(h('div', { class: 'pm-row', onclick: function (e) { if (e.target.closest('a,button')) return; bookingForm(p, b, null, [p.id, 'book']); } }, [
        h('div', { class: 'pm-rmain' }, [h('b', { text: dateL(b['in']) + ' → ' + dateL(b.out) + ' · ' + tr('nights', daysBetween(b['in'], b.out)) }),
          h('span', { class: 'sub', text: [b.guest, b.guests ? '👥 ' + b.guests : '', T['src_' + b.source] || '', b.price ? money(b.price, b.cur) : ''].filter(Boolean).join(' · ') })]),
        h('div', { class: 'pm-ract' }, [b.guest_wa ? linkBtn('💬', b.guest_wa) : null])
      ]));
    });
    box.appendChild(l);
    if (p.ical_out) box.appendChild(h('p', { class: 'sub' }, [T.f_ical_out + ': ', h('code', { text: p.ical_out }), ' ', btn(T.copy, function () { copy(p.ical_out); })]));
  }

  /* ---------- İşler ---------- */
  function taskForm(t, propId, back) {
    t = t || { kind: 'clean', status: 'open', due: C.today, prop_id: propId || null, cur: 'GBP' };
    var props = S.d.props.filter(function (x) { return !x.archived; });
    var pp = (S.d.people || []).filter(function (x) { return x.role !== 'owner'; });
    var f = h('form', { class: 'pm-form', novalidate: true }, [
      t.source === 'tenant' ? h('p', { class: 'pm-note', text: '🛠 ' + T.tk_from_tenant }) : null,
      h('div', { class: 'pm-grid' }, [
        !t.id ? field(T.v_props, select('prop_id', props.map(function (x) { return [x.id, label(x)]; }), t.prop_id), 'wide') : null,
        field(T.c_kind, select('kind', ['clean', 'repair', 'check', 'other'].map(function (k) { return [k, T['tk_' + k]]; }), t.kind)),
        field(T.tk_due, inp('due', t.due, 'date')),
        field(T.tk_title, inp('title', t.title, 'text', { maxlength: 190 }), 'wide'),
        field(T.tk_body, area('body', t.body, 3), 'wide'),
        field(T.tk_person, select('person_id', [['', T.tk_nobody]].concat(pp.map(function (x) { return [x.id, x.name + ' (' + T['r_' + x.role] + ')']; })), t.person_id)),
        field(T.tk_status, select('status', ['new', 'open', 'done', 'cancel'].map(function (k) { return [k, T['tks_' + k]]; }), t.status)),
        field(T.tk_cost, inp('cost', t.cost, 'text', { inputmode: 'decimal' })),
        field('', select('cur', curOpts(), t.cur || 'GBP')),
        t.id ? field(T.tk_done_note, inp('done_note', t.done_note, 'text', { maxlength: 255 }), 'wide') : null
      ]),
      t.files && t.files.length ? thumbs(t.files) : null,
      h('p', { class: 'pm-acts' }, [h('button', { class: 'btn', type: 'submit', text: T.save, disabled: readonly() }),
        t.id ? btn(T.delete, function (e) { if (!confirm(T.del_confirm)) return; busy(e.target, true); api('DELETE', '/tasks/' + t.id).then(function () { toast(T.saved); closeModal(); }).catch(fail); }, 'linkbtn pm-del') : null])
    ]);
    f.onsubmit = function (e) {
      e.preventDefault(); var d = formData(f); var b = f.querySelector('[type=submit]');
      if (t.id) d.prop_id = t.prop_id;
      busy(b, true);
      (t.id ? api('PUT', '/tasks/' + t.id, d) : api('POST', '/tasks', d)).then(function () { toast(T.saved); closeModal(); }).catch(function (er) { busy(b, false); fail(er); });
    };
    modal(t.id ? (T['tk_' + t.kind] + (prop(t.prop_id) ? ' · ' + label(prop(t.prop_id)) : '')) : T.tk_new, f, false, after(back));
  }
  function thumbs(files) {
    return h('div', { class: 'pm-thumbs' }, files.map(function (x) {
      return h('a', { href: x.url, target: '_blank', rel: 'noopener', title: x.name || '' }, [x.img ? h('img', { src: x.thumb, alt: '', loading: 'lazy' }) : h('span', { class: 'pm-tag', text: '📄 ' + (x.name || 'PDF') })]);
    }));
  }
  function taskRow(t, showProp, back) {
    var p = prop(t.prop_id);
    var late = t.due && t.due < C.today && (t.status === 'new' || t.status === 'open');
    return h('div', { class: 'pm-row tk-' + t.status, id: 'pmt' + t.id, onclick: function (e) { if (e.target.closest('a,button')) return; taskForm(t, null, back); } }, [
      h('div', { class: 'pm-rmain' }, [
        h('b', { text: T['tk_' + t.kind] + (t.title ? ' · ' + t.title : '') }),
        h('span', { class: 'sub', text: [showProp && p ? label(p) : '', t.due ? dateL(t.due) : '', t.person_id ? '👤 ' + personName(t.person_id) : T.tk_nobody, t.source === 'tenant' ? T.tk_from_tenant : (t.source === 'checkout' ? T.tk_auto : '')].filter(Boolean).join(' · ') }),
        t.done_note ? h('span', { class: 'sub', text: '📝 ' + t.done_note }) : null,
        t.files && t.files.length ? thumbs(t.files) : null
      ]),
      h('div', { class: 'pm-ract' }, [
        late ? h('span', { class: 'pm-tag t-late', text: T.st_late }) : h('span', { class: 'pm-tag tk-' + t.status, text: T['tks_' + t.status] }),
        p && (t.kind === 'clean' || t.kind === 'repair') && (t.status === 'new' || t.status === 'open') ? svcBtn(p, t.kind, { person: t.person_id, date: t.kind === 'clean' ? t.due : '', text: t.kind === 'repair' ? (t.body && t.title && t.body.indexOf(t.title) !== 0 ? t.title + ' — ' + t.body : t.body || t.title || '') : '', task: t.id }, back) : null,
        (t.status === 'new' || t.status === 'open') && !readonly() ? btn(T.tk_done_btn, function (e) { busy(e.target, true); api('PUT', '/tasks/' + t.id, { status: 'done', prop_id: t.prop_id }).then(function () { toast(T.saved); after(back)(); }).catch(function (er) { busy(e.target, false); fail(er); }); }, 'btn sm') : null
      ])
    ]);
  }
  function tTasksP(box, p) {
    box.appendChild(h('p', { class: 'pm-acts' }, [btn('＋ ' + T.tk_new, function () { taskForm(null, p.id, [p.id, 'tasks']); }, 'btn sm', { disabled: readonly() })]));
    var ts = (S.d.tasks || []).filter(function (t) { return t.prop_id === p.id; });
    if (!ts.length) box.appendChild(h('p', { class: 'pm-empty', text: T.tk_none }));
    var l = h('div', { class: 'pm-list' }); ts.forEach(function (t) { l.appendChild(taskRow(t, false, [p.id, 'tasks'])); }); box.appendChild(l);
  }
  function vTasks(box) {
    var pp = (S.d.people || []).filter(function (x) { return x.role !== 'owner'; });
    var ps = select('tp', [['', T.tk_person + ': ' + T.all]].concat(pp.map(function (x) { return [x.id, x.name]; })), S.tkPerson);
    ps.onchange = function () { S.tkPerson = ps.value; render(); };
    var dn = h('input', { type: 'checkbox', checked: S.tkDone, onchange: function () { S.tkDone = dn.checked; render(); } });
    box.appendChild(h('div', { class: 'pm-bar' }, [btn('＋ ' + T.tk_new, function () { taskForm(null); }, 'btn sm', { disabled: readonly() || !S.d.props.length }), pp.length ? ps : null, h('label', { class: 'chk sub' }, [dn, ' ' + T.tk_show_done])]));
    box.appendChild(h('p', { class: 'sub', text: T.tk_hint }));
    var ts = (S.d.tasks || []).filter(function (t) { return (S.tkDone || t.status === 'new' || t.status === 'open') && (!S.tkPerson || String(t.person_id) === S.tkPerson); });
    if (!ts.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.tk_none })); return; }
    var l = h('div', { class: 'pm-list' }); ts.forEach(function (t) { l.appendChild(taskRow(t, true)); }); box.appendChild(l);
  }

  /* ---------- Tutanak ---------- */
  function tChecks(box, p) {
    var list = h('div', {}, [h('p', { class: 'pm-loading', text: T.loading })]);
    box.appendChild(h('p', { class: 'pm-acts' }, [btn('＋ ' + T.ck_new_in, function () { checkForm(p, 'in'); }, 'btn sm', { disabled: readonly() }), btn('＋ ' + T.ck_new_out, function () { checkForm(p, 'out'); }, 'ghost sm', { disabled: readonly() })]));
    box.appendChild(list);
    api('GET', '/checks?prop_id=' + p.id).then(function (rows) {
      clear(list);
      if (!rows.length) { list.appendChild(h('p', { class: 'pm-empty', text: T.ck_none })); return; }
      rows.forEach(function (c) {
        var tb = h('table', { class: 'pm-table' });
        c.items.forEach(function (it) { tb.appendChild(h('tr', { class: 'ck-' + it.state }, [h('td', { text: it.name }), h('td', { text: T['ck_' + it.state] }), h('td', { text: it.note || '' }), h('td', {}, [it.files && it.files.length ? thumbs(it.files) : null])])); });
        var card = h('div', { class: 'pm-box' }, [
          h('div', { class: 'pm-ctop' }, [h('b', { text: (c.kind === 'in' ? T.ck_new_in : T.ck_new_out) + ' · ' + dateL(c.date) }),
            h('span', { class: 'pm-ract' }, [btn('🖨 ' + T.ck_print, function () { printCheck(p, c); }), !readonly() ? btn('🗑', function (e) { if (!confirm(T.del_confirm)) return; busy(e.target, true); api('DELETE', '/checks/' + c.id).then(function () { tChecksRedraw(); }).catch(fail); }, 'ghost sm', { title: T.delete }) : null])]),
          h('div', { class: 'pm-scroll' }, [tb]), c.note ? h('p', { class: 'sub', text: c.note }) : null
        ]);
        list.appendChild(card);
      });
    }).catch(fail);
    function tChecksRedraw() { clear(box); tChecks(box, p); }
  }
  function printCheck(p, c) {
    var l = p.lease;
    var d = h('div', {}, [h('h1', { text: (c.kind === 'in' ? T.ck_new_in : T.ck_new_out) + ' — ' + label(p) }),
      h('p', { text: dateL(c.date) + (p.address ? ' · ' + p.address : '') + (l ? ' · ' + T.t_tenant + ': ' + (l.name || '') : '') })]);
    var t = h('table'); c.items.forEach(function (it) {
      t.appendChild(h('tr', {}, [h('td', { text: it.name }), h('td', { text: T['ck_' + it.state] }), h('td', { text: it.note || '' }), h('td', {}, (it.files || []).filter(function (f) { return f.img; }).map(function (f) { return h('img', { src: f.thumb, alt: '' }); }))]));
    });
    d.appendChild(t); if (c.note) d.appendChild(h('p', { text: c.note }));
    d.appendChild(h('p', { style: 'margin-top:40px', text: T.ck_sign }));
    printHtml(label(p), d);
  }
  function checkForm(p, kind) {
    var items = T.ck_items.split(',');
    var rows = h('div', { class: 'pm-ckrows' });
    function addRow(name) {
      var r = h('div', { class: 'pm-ckrow' }, [
        inp('n', name, 'text', { maxlength: 120 }),
        select('s', ['good', 'worn', 'broken', 'missing'].map(function (k) { return [k, T['ck_' + k]]; }), 'good'),
        inp('o', '', 'text', { maxlength: 255, placeholder: T.c_note }),
        h('label', { class: 'pm-cam', title: T.fl_upload }, ['📷', h('input', { type: 'file', accept: 'image/*', multiple: true, capture: 'environment', hidden: true, onchange: function () { cnt.textContent = this.files.length ? ' ' + this.files.length : ''; } })]),
        h('button', { type: 'button', class: 'linkbtn', text: '×', onclick: function () { r.remove(); } })
      ]);
      var cnt = h('span', { class: 'sub' }); r.querySelector('.pm-cam').appendChild(cnt);
      rows.appendChild(r);
    }
    items.forEach(addRow);
    var f = h('form', { class: 'pm-form', novalidate: true }, [
      h('div', { class: 'pm-grid' }, [field(T.e_date, inp('date', C.today, 'date'))]),
      rows,
      h('p', {}, [btn('＋ ' + T.ck_add_item, function () { addRow(''); })]),
      field(T.f_notes, area('note', '', 2), 'wide'),
      h('p', { class: 'pm-acts' }, [h('button', { class: 'btn', type: 'submit', text: T.save })])
    ]);
    f.onsubmit = function (e) {
      e.preventDefault(); var b = f.querySelector('[type=submit]'); busy(b, true);
      var rs = Array.prototype.slice.call(rows.children);
      var out = [];
      var chain = Promise.resolve();
      rs.forEach(function (r) {
        var name = r.querySelector('[name=n]').value.trim(); if (!name) return;
        var it = { name: name, state: r.querySelector('[name=s]').value, note: r.querySelector('[name=o]').value, files: [] };
        out.push(it);
        Array.prototype.slice.call(r.querySelector('input[type=file]').files, 0, 6).forEach(function (file) {
          chain = chain.then(function () { return upload(file, p.id).then(function (x) { it.files.push(x.id); }); });
        });
      });
      chain.then(function () { return api('POST', '/checks', { prop_id: p.id, kind: kind, date: f.elements.date.value, note: f.elements.note.value, items: out }); })
        .then(function () { toast(T.saved); closeModal(); }).catch(function (er) { busy(b, false); fail(er); });
    };
    modal((kind === 'in' ? T.ck_new_in : T.ck_new_out) + ' · ' + label(p), f, false, after([p.id, 'checks']));
  }

  /* ---------- Belgeler ---------- */
  function tFiles(box, p) {
    var list = h('div', {}, [h('p', { class: 'pm-loading', text: T.loading })]);
    var fi = h('input', { type: 'file', accept: 'image/*,application/pdf', multiple: true, hidden: true, onchange: function () {
      var files = Array.prototype.slice.call(fi.files, 0, 10); var chain = Promise.resolve();
      files.forEach(function (f) { chain = chain.then(function () { return upload(f, p.id); }); });
      chain.then(function () { toast(T.saved); draw(); }).catch(function (er) { fail(er); draw(); }); fi.value = '';
    } });
    box.appendChild(h('p', { class: 'pm-acts' }, [h('label', { class: 'btn sm' + (readonly() ? ' busy' : '') }, ['⬆ ' + T.fl_upload, fi]), h('span', { class: 'sub', text: T.fl_hint })]));
    box.appendChild(list);
    function draw() {
      api('GET', '/files?prop_id=' + p.id).then(function (rows) {
        clear(list);
        if (!rows.length) { list.appendChild(h('p', { class: 'pm-empty', text: T.fl_none })); return; }
        var g = h('div', { class: 'pm-files' });
        rows.forEach(function (x) {
          g.appendChild(h('div', { class: 'pm-file' }, [
            h('a', { href: x.url, target: '_blank', rel: 'noopener' }, [x.img ? h('img', { src: x.thumb, alt: '', loading: 'lazy' }) : h('span', { class: 'pm-pdf', text: '📄' })]),
            h('span', { class: 'sub', text: x.name || '' }),
            !readonly() ? btn('🗑', function (e) { if (!confirm(T.del_confirm)) return; busy(e.target, true); api('DELETE', '/files/' + x.id).then(draw).catch(fail); }, 'linkbtn', { title: T.delete }) : null
          ]));
        });
        list.appendChild(g);
      }).catch(fail);
    }
    draw();
  }

  /* ---------- Takvim (günlük kiralık) ---------- */
  function vCal(box) {
    var daily = S.d.props.filter(function (p) { return p.kind === 'daily' && !p.archived; });
    if (!daily.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.cal_none })); return; }
    var ym = S.cal, first = ym + '-01';
    var nd = new Date(Date.UTC(+ym.slice(0, 4), +ym.slice(5, 7), 0)).getUTCDate();
    box.appendChild(h('div', { class: 'pm-bar' }, [
      btn('‹', function () { S.cal = addMonths(S.cal, -1); render(); }, 'ghost sm', { 'aria-label': T.prev }),
      h('b', { class: 'pm-calm', text: monthName(ym) }),
      btn('›', function () { S.cal = addMonths(S.cal, 1); render(); }, 'ghost sm'),
      btn(T.cal_today, function () { S.cal = C.today.slice(0, 7); render(); }, 'ghost sm'),
      h('span', { class: 'sub', text: T.cal_hint })
    ]));
    var dn = T.days.split(',');
    var head = h('tr', {}, [h('th', { class: 'pm-calp', text: '' })]);
    for (var i = 1; i <= nd; i++) {
      var ds = ym + '-' + (i < 10 ? '0' : '') + i, wd = (new Date(ds + 'T12:00:00Z').getUTCDay() + 6) % 7;
      head.appendChild(h('th', { class: (ds === C.today ? 'today ' : '') + (wd > 4 ? 'we' : ''), title: dn[wd] }, [String(i), h('small', { text: dn[wd].slice(0, 2) })]));
    }
    var tb = h('tbody');
    daily.forEach(function (p) {
      var row = h('tr', {}, [h('th', { class: 'pm-calp' }, [h('button', { type: 'button', class: 'linkbtn', text: label(p), onclick: function () { openProp(p.id, 'book'); } }), h('span', { class: 'pm-dot c-' + p.clean_status, title: T['cl_' + p.clean_status] })])]);
      var bk = (S.d.bookings || []).filter(function (b) { return b.prop_id === p.id; });
      var d = 1;
      while (d <= nd) {
        var ds = ym + '-' + (d < 10 ? '0' : '') + d;
        var b = bk.filter(function (x) { return x['in'] <= ds && x.out > ds; })[0];
        if (b) {
          var end = b.out.slice(0, 7) === ym ? +b.out.slice(8, 10) : nd + 1;
          var span = Math.max(1, end - d);
          (function (bb) {
            row.appendChild(h('td', { colspan: span, class: 'bk s-' + (bb.source || 'direct') }, [h('button', { type: 'button', title: (bb.guest || '') + ' ' + dateL(bb['in']) + '→' + dateL(bb.out), text: bb.guest || T['src_' + bb.source] || '•', onclick: function () { bookingForm(p, bb); } })]));
          })(b);
          d += span;
        } else {
          (function (dd) {
            row.appendChild(h('td', { class: 'free' + (dd === C.today ? ' today' : '') }, [h('button', { type: 'button', 'aria-label': T.b_new + ' ' + dateL(dd), onclick: function () { if (!readonly()) bookingForm(p, null, dd); } })]));
          })(ds);
          d++;
        }
      }
      tb.appendChild(row);
    });
    box.appendChild(h('div', { class: 'pm-calwrap' }, [h('table', { class: 'pm-cal' }, [h('thead', {}, [head]), tb])]));
    box.appendChild(h('p', { class: 'pm-legend sub' }, ['direct', 'adacasa', 'airbnb', 'agent'].map(function (k) { return h('span', { class: 'bk s-' + k, text: T['src_' + k] }); })));
  }

  /* ---------- Kişiler ---------- */
  function personForm(x, role) {
    x = x || { role: role || 'cleaner', lang: C.lang };
    var f = h('form', { class: 'pm-form', novalidate: true }, [
      h('div', { class: 'pm-grid' }, [
        !x.id ? field(T.pp_role, select('role', [['cleaner', T.r_cleaner], ['repair', T.r_repair], ['owner', T.r_owner]], x.role)) : null,
        field(T.pp_name, inp('name', x.name, 'text', { maxlength: 120, required: true }), 'wide'),
        field(T.pp_company, inp('company', x.company, 'text', { maxlength: 120 })),
        field(T.l_phone, inp('phone', x.phone, 'tel', { inputmode: 'tel' })),
        field(T.l_email, inp('email', x.email, 'email')),
        field(T.pp_lang, select('lang', langOpts(), x.lang)),
        x.id ? h('label', { class: 'chk' }, [h('input', { type: 'checkbox', name: 'active', checked: !!x.active }), ' ' + T.pp_active]) : null
      ]),
      h('p', { class: 'pm-acts' }, [h('button', { class: 'btn', type: 'submit', text: T.save, disabled: readonly() }),
        x.id ? btn(T.delete, function (e) { if (!confirm(T.del_confirm)) return; busy(e.target, true); api('DELETE', '/people/' + x.id).then(function () { toast(T.saved); closeModal(); }).catch(fail); }, 'linkbtn pm-del') : null])
    ]);
    f.onsubmit = function (e) {
      e.preventDefault(); var d = formData(f); var b = f.querySelector('[type=submit]');
      if (!String(d.name || '').trim()) { toast(T.pp_name, true); return; }
      busy(b, true);
      (x.id ? api('PUT', '/people/' + x.id, d) : api('POST', '/people', d)).then(function () { toast(T.saved); closeModal(); }).catch(function (er) { busy(b, false); fail(er); });
    };
    modal(x.id ? x.name : T.pp_new, f, false, function () { reload(); });
  }
  function vPeople(box) {
    box.appendChild(h('div', { class: 'pm-bar' }, [btn('＋ ' + T.pp_new, function () { personForm(null); }, 'btn sm', { disabled: readonly() })]));
    var all = S.d.people || [];
    if (!all.length) { box.appendChild(h('p', { class: 'pm-empty', text: T.pp_none })); return; }
    [['cleaner', 'pp_cleaner'], ['repair', 'pp_repair'], ['owner', 'pp_owner']].forEach(function (g) {
      var ps = all.filter(function (x) { return x.role === g[0]; }); if (!ps.length) return;
      box.appendChild(h('h3', { class: 'pm-h', text: T[g[1]] }));
      var l = h('div', { class: 'pm-cards' });
      ps.forEach(function (x) {
        var n = S.d.props.filter(function (p) { return !p.archived && (p.owner_id === x.id || p.cleaner_id === x.id); }).length;
        var msg = tr(x.role === 'owner' ? 'pp_wa_o' : 'pp_wa_w', x.name, x.link, x.tg_link || '—');
        l.appendChild(h('div', { class: 'pm-card' + (x.active ? '' : ' off') }, [
          h('div', { class: 'pm-ctop' }, [h('b', { text: x.name }), x.company ? h('span', { class: 'sub', text: x.company }) : null]),
          h('div', { class: 'sub', text: [x.phone, x.email, n ? tr('pp_props', n) : ''].filter(Boolean).join(' · ') }),
          h('div', { class: 'pm-tags' }, [h('span', { class: 'pm-tag' + (x.tg ? ' t-paid' : ''), text: x.tg ? T.pp_tg_on : T.pp_tg })]),
          h('div', { class: 'pm-f' }, [h('span', { text: T.pp_link }), h('div', { class: 'pm-copy' }, [h('code', { text: x.link }), btn(T.copy, function () { copy(x.link); })]),
            h('small', { text: x.role === 'owner' ? T.pp_link_hint_o : T.pp_link_hint_w })]),
          h('div', { class: 'pm-ract' }, [
            x.phone ? linkBtn('💬 ' + T.pp_send, waUrl(x.phone, msg), 'btn sm') : btn('📋 ' + T.copy, function () { copy(msg); }),
            !x.tg && x.tg_link ? btn('✈️ ' + T.pp_tg, function () { copy(x.tg_link); }) : null,
            btn('✏️ ' + T.edit, function () { personForm(x); }),
            btn('🔁 ' + T.pp_new_link, function (e) { if (!confirm(T.pp_new_link_c)) return; busy(e.target, true); api('PUT', '/people/' + x.id, { new_link: 1 }).then(function () { toast(T.saved); return reload(); }).catch(fail); }, 'linkbtn')
          ])
        ]));
      });
      box.appendChild(l);
    });
    box.appendChild(brandBox());
  }

  /* 1.37: logolu bağlantı sayfaları (100+ paket) */
  function brandBox() {
    var b = S.d.brand; if (!b) return null;
    if (!b.eligible) return h('p', { class: 'pm-empty', text: '🏷 ' + T.wl_plan });
    var on = h('input', { type: 'checkbox' }); on.checked = !!b.on;
    var col = h('input', { type: 'color', value: b.color || '#0f2a4a', style: 'width:56px;height:36px;padding:2px' });
    return h('div', { class: 'pm-card pm-wl' }, [
      h('b', { text: '🏷 ' + T.wl_title }),
      h('p', { class: 'sub', text: T.wl_hint }),
      b.logo ? null : h('p', { class: 'sub warn', text: '⚠️ ' + T.wl_nologo }),
      h('label', { class: 'chk wide' }, [on, ' ' + T.wl_on]),
      h('label', { class: 'pm-f' }, [h('span', { text: T.wl_color }), col]),
      btn(T.save, function (e) { busy(e.target, true); api('PUT', '/brand', { on: on.checked ? 1 : 0, color: col.value }).then(function () { toast(T.saved); return reload(); }).catch(fail); }, 'btn sm')
    ]);
  }

  /* ---------- Raporlar ---------- */
  function vRep(box) {
    if (!S.rep) S.rep = addMonths(C.today.slice(0, 7), C.today.slice(8, 10) <= '05' ? -1 : 0);
    var opts = []; for (var i = 0; i < 13; i++) { var m = addMonths(C.today.slice(0, 7), -i); opts.push([m, monthName(m)]); }
    var ms = select('m', opts, S.rep); ms.onchange = function () { S.rep = ms.value; render(); };
    var owners = people('owner');
    var os = owners.length ? select('o', [['', T.r_all]].concat(owners.map(function (o) { return [o.id, o.name]; })), S.repOwner) : null;
    if (os) os.onchange = function () { S.repOwner = os.value; render(); };
    var out = h('div', {}, [h('p', { class: 'pm-loading', text: T.loading })]);
    var ownerObj = owners.filter(function (o) { return String(o.id) === S.repOwner; })[0];
    box.appendChild(h('div', { class: 'pm-bar' }, [ms, os, ownerObj ? linkBtn('🔗 ' + T.r_owner_link, ownerObj.link + '&ay=' + S.rep) : null]));
    box.appendChild(out);
    api('GET', '/report?month=' + S.rep + (S.repOwner ? '&owner=' + S.repOwner : '')).then(function (r) {
      clear(out);
      var t = h('table', { class: 'pm-table rep' }, [h('thead', {}, [h('tr', {}, [h('th', { text: '' }), h('th', { class: 'n', text: T.r_expected }), h('th', { class: 'n', text: T.r_income }), h('th', { class: 'n', text: T.r_expense }), h('th', { class: 'n', text: T.r_fee }), h('th', { class: 'n', text: T.r_net })])])]);
      var tb = h('tbody'); var csv = [[T.v_props, T.r_expected, T.r_income, T.r_expense, T.r_fee, T.r_net]];
      r.rows.forEach(function (x) {
        tb.appendChild(h('tr', {}, [h('td', { text: (x.code ? x.code + ' · ' : '') + x.name }), h('td', { class: 'n', text: money(x.due) }), h('td', { class: 'n', text: money(x.income) }), h('td', { class: 'n', text: money(x.expense) }), h('td', { class: 'n', text: money(x.fee) }), h('td', { class: 'n' }, [h('b', { text: money(x.net) })])]));
        csv.push([(x.code ? x.code + ' · ' : '') + x.name, x.due, x.income, x.expense, x.fee, x.net]);
        x.expenses.forEach(function (e) { tb.appendChild(h('tr', { class: 'sub' }, [h('td', { colspan: 3, text: '↳ ' + dateL(e.date) + ' · ' + (T['ec_' + e.category] || e.category) + (e.note ? ' · ' + e.note : '') }), h('td', { class: 'n', text: money(e.amount, e.cur) }), h('td'), h('td')])); });
      });
      var tt = r.total;
      tb.appendChild(h('tr', { class: 'tot' }, [h('th', { text: T.r_total }), h('th', { class: 'n', text: money(tt.due) }), h('th', { class: 'n', text: money(tt.income) }), h('th', { class: 'n', text: money(tt.expense) }), h('th', { class: 'n', text: money(tt.fee) }), h('th', { class: 'n', text: money(tt.net) })]));
      csv.push([T.r_total, tt.due, tt.income, tt.expense, tt.fee, tt.net]);
      t.appendChild(tb);
      out.appendChild(h('div', { class: 'pm-tiles' }, [tile(money(tt.income), T.r_income, 'ok'), tile(money(tt.expense + tt.fee), T.r_expense + ' + ' + T.r_fee), tile(money(tt.net), T.r_net, tt.net < 0 ? 'red' : '')]));
      out.appendChild(h('div', { class: 'pm-scroll' }, [t]));
      out.appendChild(h('p', { class: 'sub', text: T.r_gbp }));
      out.appendChild(h('p', { class: 'pm-acts' }, [btn('⬇ ' + T.csv, function () { download('rapor-' + S.rep + '.csv', csv); }), btn('🖨 ' + T.r_print, function () {
        printHtml(T.v_rep + ' ' + monthName(S.rep), h('div', {}, [h('h1', { text: T.v_rep + ' — ' + monthName(S.rep) + (ownerObj ? ' — ' + ownerObj.name : '') }), t.cloneNode(true), h('p', { class: 'sub', text: T.r_gbp })]));
      })]));
    }).catch(fail);
  }

  /* ---------- Excel'den toplu yükleme ---------- */
  var HDR = {
    name: ['ad', 'adi', 'mulk', 'mulk adi', 'daire', 'name', 'property', 'property name', 'название', 'объект', 'objekt', 'name des objekts', 'الاسم', 'العقار'],
    code: ['kod', 'kisa kod', 'code', 'ref', 'код', 'رمز', 'الرمز'],
    group: ['site', 'bina', 'blok', 'proje', 'complex', 'building', 'block', 'комплекс', 'дом', 'anlage', 'gebaude', 'المجمع', 'المبنى'],
    kind: ['tur', 'tip', 'kullanim', 'type', 'use', 'тип', 'typ', 'art', 'nutzung', 'النوع'],
    city: ['bolge', 'sehir', 'ilce', 'area', 'city', 'region', 'район', 'город', 'stadt', 'المنطقة', 'المدينة'],
    address: ['adres', 'address', 'адрес', 'adresse', 'العنوان'],
    aidat: ['aidat', 'service charge', 'maintenance', 'обслуживание', 'hausgeld', 'رسوم الخدمة', 'رسوم'],
    cur: ['para birimi', 'doviz', 'kur', 'currency', 'валюта', 'wahrung', 'العملة'],
    owner: ['ev sahibi', 'mal sahibi', 'sahibi', 'owner', 'landlord', 'владелец', 'eigentumer', 'vermieter', 'المالك'],
    owner_phone: ['ev sahibi tel', 'ev sahibi telefon', 'sahibi tel', 'owner phone', 'тел владельца', 'телефон владельца', 'tel eigentumer', 'هاتف المالك'],
    tenant: ['kiraci', 'kiraci adi', 'tenant', 'tenant name', 'арендатор', 'mieter', 'المستأجر'],
    phone: ['kiraci tel', 'kiraci telefon', 'telefon', 'tel', 'phone', 'tenant phone', 'whatsapp', 'телефон', 'тел арендатора', 'tel mieter', 'الهاتف', 'هاتف المستأجر'],
    rent: ['kira', 'aylik kira', 'rent', 'monthly rent', 'аренда', 'miete', 'الإيجار'],
    due_day: ['odeme gunu', 'kira gunu', 'due day', 'pay day', 'день оплаты', 'zahltag', 'يوم الدفع'],
    start: ['baslangic', 'sozlesme baslangic', 'start', 'start date', 'начало', 'beginn', 'البداية'],
    end: ['bitis', 'sozlesme bitis', 'end', 'end date', 'конец', 'окончание', 'ende', 'النهاية'],
    deposit: ['depozito', 'deposit', 'депозит', 'kaution', 'التأمين'],
    lang: ['dil', 'language', 'язык', 'sprache', 'اللغة']
  };
  function norm(s) {
    return String(s || '').toLowerCase().replace(/ı/g, 'i').replace(/i̇/g, 'i').replace(/ş/g, 's').replace(/ğ/g, 'g').replace(/ü/g, 'u').replace(/ö/g, 'o').replace(/ç/g, 'c').replace(/ä/g, 'a')
      .replace(/[.:;_\-\/()*]+/g, ' ').replace(/\s+/g, ' ').trim();
  }
  function hdrKey(s) { var n = norm(s); var k = null; Object.keys(HDR).forEach(function (key) { if (!k && HDR[key].some(function (x) { return norm(x) === n; })) k = key; }); return k; }
  function splitRows(txt) {
    var lines = txt.replace(/\r/g, '').split('\n').filter(function (l) { return l.trim(); });
    if (!lines.length) return [];
    var sep = lines[0].indexOf('\t') > -1 ? '\t' : (lines[0].split(';').length > lines[0].split(',').length ? ';' : ',');
    return lines.map(function (l) {
      if (sep === '\t') return l.split('\t');
      var out = [], cur = '', q = false;
      for (var i = 0; i < l.length; i++) { var ch = l[i]; if (ch === '"') { if (q && l[i + 1] === '"') { cur += '"'; i++; } else q = !q; } else if (ch === sep && !q) { out.push(cur); cur = ''; } else cur += ch; }
      out.push(cur); return out;
    });
  }
  function mapKind(v) { var n = norm(v); if (!n) return ''; if (/gun|daily|holiday|airbnb|посут|ferien|يومي/.test(n)) return 'daily'; if (/bos|empty|vacant|свобод|leer|شاغر/.test(n)) return 'empty'; if (/kendi|own|для себя|eigen|شخصي/.test(n)) return 'own'; return 'long'; }
  function mapCur(v) { var n = norm(v); if (/£|gbp|sterlin|pound|фунт|pfund/.test(n)) return 'GBP'; if (/€|eur|avro|евро/.test(n)) return 'EUR'; if (/\$|usd|dolar|dollar|доллар/.test(n)) return 'USD'; if (/₺|tl|try|lira|лир/.test(n)) return 'TRY'; return ''; }
  function mapLang(v) { var n = norm(v); if (!n) return ''; if (/^(tr|tur|turk)/.test(n)) return 'tr'; if (/^(ru|rus|рус)/.test(n)) return 'ru'; if (/^(de|ger|alm|deu|нем)/.test(n)) return 'de'; if (/^(ar|arap|عرب)/.test(n) || /عرب/.test(n)) return 'ar'; if (/^(en|ing|eng|анг)/.test(n)) return 'en'; return ''; }
  function mapDate(v) { var s = String(v || '').trim(); if (!s) return ''; var m = s.match(/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{2,4})$/); if (m) { var y = m[3].length === 2 ? '20' + m[3] : m[3]; return y + '-' + ('0' + m[2]).slice(-2) + '-' + ('0' + m[1]).slice(-2); } return /^\d{4}-\d{2}-\d{2}$/.test(s) ? s : ''; }
  function vImport(box) {
    box.appendChild(h('div', { class: 'pm-box' }, [h('p', { text: T.im_hint }), h('p', { class: 'sub', text: T.im_cols }), btn('⬇ ' + T.im_template, function () {
      download('mulk-listesi-ornek.csv', [['Ad', 'Kod', 'Site', 'Bölge', 'Adres', 'Aidat', 'Para birimi', 'Ev sahibi', 'Ev sahibi tel', 'Kiracı', 'Kiracı tel', 'Kira', 'Ödeme günü', 'Başlangıç', 'Bitiş', 'Depozito', 'Dil', 'Tür'],
        ['Kordon Sitesi A-5', 'A5', 'Kordon Sitesi', 'Girne', '', '40', 'GBP', 'Ahmet Yılmaz', '05338888888', 'John Smith', '+447700900000', '650', '1', '01.09.2026', '31.08.2027', '1300', 'en', 'uzun'],
        ['Kordon Sitesi A-6', 'A6', 'Kordon Sitesi', 'Girne', '', '40', 'GBP', 'Ahmet Yılmaz', '05338888888', '', '', '', '', '', '', '', '', 'günlük']]);
    })]));
    if (S.d.limit !== null) box.appendChild(h('p', { class: 'pm-warn', text: tr('im_limit', S.d.limit) }));
    var ta = h('textarea', { rows: 8, class: 'pm-paste', placeholder: T.im_ph });
    var prev = h('div');
    box.appendChild(ta); box.appendChild(prev);
    ta.addEventListener('input', parse);
    function parse() {
      clear(prev);
      var rows = splitRows(ta.value); if (rows.length < 2) return;
      var keys = rows[0].map(hdrKey);
      var unknown = rows[0].filter(function (x, i) { return !keys[i] && String(x).trim(); });
      if (keys.indexOf('name') < 0) { prev.appendChild(h('p', { class: 'pm-warn red', text: T.im_no_name })); return; }
      var data = rows.slice(1).map(function (r) {
        var o = {}; keys.forEach(function (k, i) { if (k) o[k] = String(r[i] || '').trim(); });
        if (o.kind !== undefined) o.kind = mapKind(o.kind);
        if (o.cur !== undefined) o.cur = mapCur(o.cur) || 'GBP';
        if (o.lang !== undefined) o.lang = mapLang(o.lang) || 'tr';
        ['start', 'end'].forEach(function (k) { if (o[k] !== undefined) o[k] = mapDate(o[k]); });
        ['rent', 'aidat', 'deposit'].forEach(function (k) { if (o[k] !== undefined) { var n = num(o[k]); o[k] = n === null ? '' : n; if (!o.cur && /[£€$₺]/.test(r[keys.indexOf(k)] || '')) o.cur = mapCur(r[keys.indexOf(k)]); } });
        if (o.due_day !== undefined) o.due_day = parseInt(o.due_day, 10) || 1;
        return o;
      }).filter(function (o) { return o.name; });
      if (unknown.length) prev.appendChild(h('p', { class: 'pm-warn', text: tr('im_unknown', unknown.join(', ')) }));
      prev.appendChild(h('p', { text: tr('im_preview', data.length) }));
      var cols = ['name', 'group', 'tenant', 'phone', 'rent', 'cur', 'owner', 'kind'].filter(function (k) { return keys.indexOf(k) > -1 || k === 'kind'; });
      var colName = { name: T.f_name.split(' (')[0], group: T.f_group, tenant: T.l_name, phone: T.l_phone, rent: T.l_rent, cur: '', owner: T.f_owner, kind: T.f_kind };
      var t = h('table', { class: 'pm-table' }, [h('thead', {}, [h('tr', {}, cols.map(function (k) { return h('th', { text: colName[k] }); }))])]);
      data.slice(0, 15).forEach(function (o) { t.appendChild(h('tr', {}, cols.map(function (k) { return h('td', { text: k === 'kind' ? T['k_' + (o.kind || (o.tenant || o.rent ? 'long' : 'empty'))] : String(o[k] === undefined ? '' : o[k]) }); }))); });
      prev.appendChild(h('div', { class: 'pm-scroll' }, [t]));
      var go1 = btn(tr('im_go', data.length), function () {
        busy(go1, true);
        var added = 0, skipped = 0, errs = [], chunks = [];
        for (var i = 0; i < data.length; i += 100) chunks.push(data.slice(i, i + 100));
        var chain = Promise.resolve();
        chunks.forEach(function (ch, ci) {
          chain = chain.then(function () { return api('POST', '/import', { rows: ch }).then(function (r) { added += r.added; skipped += r.skipped || 0; (r.errors || []).forEach(function (e) { errs.push(tr('im_err', e.row + ci * 100, e.msg)); }); }); });
        });
        chain.then(function () {
          var doneTxt = tr('im_done', added) + (skipped ? ' ' + tr('im_skipped', skipped) : '');
          toast(doneTxt); ta.value = ''; clear(prev);
          prev.appendChild(h('p', { class: 'pm-ok', text: doneTxt }));
          errs.forEach(function (e) { prev.appendChild(h('p', { class: 'pm-warn red', text: e })); });
          return api('GET', '').then(function (d) { S.d = d; if (!errs.length && added) go('mulkler'); });
        }).catch(function (er) { busy(go1, false); fail(er); });
      }, 'btn', { disabled: readonly() });
      prev.appendChild(h('p', { class: 'pm-acts' }, [go1]));
    }
  }

  /* ---------- Başlat ---------- */
  var hash = (location.hash || '').slice(1);
  if (VIEWS.some(function (v) { return v[0] === hash; })) S.view = hash;
  load().then(function () {
    var m = hash.match(/^([pt])(\d+)$/);
    if (m && m[1] === 'p') openProp(+m[2]);
    if (m && m[1] === 't') {
      var t = (S.d.tasks || []).filter(function (x) { return x.id === +m[2]; })[0];
      S.view = 'isler'; render(); if (t) taskForm(t);
    }
  });
})();
