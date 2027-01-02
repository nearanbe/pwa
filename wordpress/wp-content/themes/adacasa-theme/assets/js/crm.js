/* AdaCasa CRM Pro (Panelim → CRM Pro): satış panosu, müşteri kartı, görevler, raporlar, kiralar, günlük kiralık takvimi.
   Veri: #crm-data (JSON). Sunucu: /api/v1/me/crm/*, /me/rentals*, /me/units*. Kütüphane yok. */
(function () {
  'use strict';
  var root = document.getElementById('crm-app');
  var dataEl = document.getElementById('crm-data');
  if (!root || !dataEl) return;
  var D = JSON.parse(dataEl.textContent);
  var T = D.t;
  var SYM = { GBP: '£', EUR: '€', USD: '$', TRY: '₺' };
  var S = { view: 'pano', board: null, q: '', agent: '', flag: '', src: '', days: 90, month: '', lead: null };

  /* ---------- Yardımcılar ---------- */
  function api(method, path, body) {
    var opt = { method: method, headers: { 'X-WP-Nonce': D.nonce }, credentials: 'same-origin' };
    if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch(D.api + path + (path.indexOf('?') > -1 ? '&' : '?') + 'lang=' + D.lang, opt).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) { var e = new Error(j.message || ('HTTP ' + r.status)); e.status = r.status; e.data = j.data || {}; throw e; }
        return j;
      });
    });
  }
  /* h('div', {class: 'x', onclick: fn, text: '…'}, [çocuklar]) — metinler her zaman textContent ile (XSS yok) */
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
  function money(v, cur) { if (v === null || v === undefined || v === '') return ''; return (SYM[cur || 'GBP'] || '') + Math.round(+v).toLocaleString('de-DE'); }
  function gbp(v) { return money(v, 'GBP'); }
  function num(v) {
    if (v === null || v === undefined) return null;
    var s = String(v).replace(/[^\d.,]/g, ''); if (!s) return null;
    if (s.indexOf(',') > -1 && s.indexOf('.') > -1) s = s.lastIndexOf(',') > s.lastIndexOf('.') ? s.replace(/\./g, '').replace(',', '.') : s.replace(/,/g, '');
    else if (s.indexOf(',') > -1) s = /^\d{1,3}(,\d{3})+$/.test(s) ? s.replace(/,/g, '') : s.replace(',', '.');
    else if (/^\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
    var n = parseFloat(s); return isNaN(n) ? null : n;
  }
  function tr(key) { var s = T[key] || key; for (var i = 1; i < arguments.length; i++) s = s.replace('%' + i, arguments[i]); return s; }
  function toast(text, bad) {
    var t = h('div', { class: 'cb-toast' + (bad ? ' bad' : ''), role: 'status', text: text });
    document.body.appendChild(t); setTimeout(function () { t.classList.add('out'); }, 2600); setTimeout(function () { t.remove(); }, 3200);
  }
  function fail(e) {
    if (e && e.status === 402) { location.href = (e.data && e.data.panel) || D.pkgUrl; return; }
    toast((e && e.message) || T.err, true);
  }
  function waUrl(phone, text) { var d = String(phone || '').replace(/\D/g, ''); if (!d) return ''; if (d.indexOf('00') === 0) d = d.slice(2); else if (/^0?5\d{9}$/.test(d) || /^0[2-4]\d{9}$/.test(d)) d = '90' + d.replace(/^0/, ''); return 'https://wa.me/' + d + (text ? '?text=' + encodeURIComponent(text) : ''); }
  /* Site saatine göre (sunucu saat dilimi) yerel tarih-saat: tarayıcı başka dilimde olsa da doğru */
  function siteNow() { return new Date(Date.now() + D.tz * 60000); }
  function fmtLocal(d) { function p(x) { return (x < 10 ? '0' : '') + x; } return d.getUTCFullYear() + '-' + p(d.getUTCMonth() + 1) + '-' + p(d.getUTCDate()) + 'T' + p(d.getUTCHours()) + ':' + p(d.getUTCMinutes()); }
  function preset(kind) {
    var d = siteNow();
    if (kind === '1h') d = new Date(d.getTime() + 3600000);
    else if (kind === 'eve') d.setUTCHours(17, 0, 0, 0);
    else if (kind === 'tom') { d = new Date(d.getTime() + 86400000); d.setUTCHours(10, 0, 0, 0); }
    else if (kind === '3d') { d = new Date(d.getTime() + 3 * 86400000); d.setUTCHours(10, 0, 0, 0); }
    else if (kind === '1w') { d = new Date(d.getTime() + 7 * 86400000); d.setUTCHours(10, 0, 0, 0); }
    return fmtLocal(d);
  }
  function ymd(d) { return fmtLocal(d).slice(0, 10); }
  function dateTR(s) { if (!s) return ''; var p = s.split('-'); return p[2] + '.' + p[1] + '.' + p[0]; }
  function addDays(s, n) { var d = new Date(s + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); }
  function field(label, input, cls) { return h('label', { class: 'cb-f' + (cls ? ' ' + cls : '') }, [h('span', { text: label }), input]); }
  function select(name, opts, val) {
    var s = h('select', { name: name });
    opts.forEach(function (o) { s.appendChild(h('option', { value: o[0], text: o[1], selected: String(o[0]) === String(val === null || val === undefined ? '' : val) })); });
    return s;
  }
  function busy(btn, on) { if (!btn) return; btn.disabled = on; btn.classList.toggle('busy', on); }
  function copy(text, btn) {
    (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () { toast(T.copied); }, function () {
      var ta = h('textarea', { value: text }); document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); toast(T.copied); } catch (e) {} ta.remove();
    });
  }

  /* ---------- Pencere (modal / yan panel) ---------- */
  var modalEl = null;
  function closeModal() {
    if (!modalEl) return;
    modalEl.remove(); modalEl = null; document.documentElement.classList.remove('cb-lock');
    if (/^#m\d+/.test(location.hash)) history.replaceState(null, '', location.pathname + location.search + '#pano');
    S.lead = null;
  }
  function modal(title, body, side) {
    closeModal();
    var box = h('div', { class: 'cb-modal' + (side ? ' side' : ''), role: 'dialog', 'aria-modal': 'true', 'aria-label': title }, [
      h('div', { class: 'cb-mhead' }, [h('h2', { text: title }), h('button', { type: 'button', class: 'cb-x', 'aria-label': T.close, text: '×', onclick: closeModal })]),
      h('div', { class: 'cb-mbody' }, [body])
    ]);
    modalEl = h('div', { class: 'cb-overlay', onclick: function (e) { if (e.target === modalEl) closeModal(); } }, [box]);
    document.body.appendChild(modalEl); document.documentElement.classList.add('cb-lock');
    var f = box.querySelector('input,select,textarea,button:not(.cb-x)'); if (f && !side) setTimeout(function () { f.focus(); }, 30);
    return box;
  }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

  /* ---------- Gezinme ---------- */
  var views = [['pano', '📋 ' + T.v_board], ['gorevler', '⏰ ' + T.v_tasks], ['raporlar', '📊 ' + T.v_reports], ['kiralar', '🏠 ' + T.v_rentals], ['takvim', '🗓 ' + T.v_calendar]];
  var nav = h('nav', { class: 'cb-nav', 'aria-label': 'CRM' });
  var main = h('div', { class: 'cb-main' });
  views.forEach(function (v) { nav.appendChild(h('a', { href: '#' + v[0], 'data-v': v[0], text: v[1] })); });
  clear(root).appendChild(nav); root.appendChild(main);

  function route() {
    var hs = location.hash.replace('#', '');
    var lead = /^m(\d+)$/.exec(hs);
    var v = lead || hs === 'eslesmeler' ? 'pano' : (views.some(function (x) { return x[0] === hs; }) ? hs : 'pano');
    if (hs === 'eslesmeler') S.flag = 'matches';
    Array.prototype.forEach.call(nav.children, function (a) { a.classList.toggle('on', a.getAttribute('data-v') === v); if (a.getAttribute('data-v') === v) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current'); });
    if (S.view !== v || !main.firstChild) { S.view = v; render(); }
    if (lead) openLead(+lead[1]);
  }
  window.addEventListener('hashchange', route);
  function render() {
    clear(main).appendChild(h('p', { class: 'cb-loading', text: T.loading }));
    ({ pano: viewBoard, gorevler: viewTasks, raporlar: viewReport, kiralar: viewRentals, takvim: viewCalendar })[S.view]();
  }

  /* =================================================================== PANO */
  function loadBoard() { return api('GET', 'me/crm/board').then(function (b) { S.board = b; return b; }); }
  function viewBoard() { loadBoard().then(drawBoard, function (e) { fail(e); clear(main).appendChild(h('p', { class: 'cb-empty', text: e.message })); }); }

  function filtered() {
    var q = S.q.toLocaleLowerCase('tr');
    return S.board.leads.filter(function (l) {
      if (S.agent && String(l.agent_id) !== S.agent) return false;
      if (S.src && l.source !== S.src) return false;
      if (S.flag === 'warn' && !(l.stale || l.uncontacted || (l.next_task && l.next_task.overdue))) return false;
      if (S.flag === 'matches' && !l.new_matches) return false;
      if (S.flag === 'tasks' && !l.next_task) return false;
      if (q && (l.name + ' ' + (l.phone || '') + ' ' + (l.email || '') + ' ' + l.tags.join(' ') + ' ' + (l.about ? l.about.title + ' #' + l.about.id : '') + ' ' + l.criteria_text).toLocaleLowerCase('tr').indexOf(q) < 0) return false;
      return true;
    });
  }

  function drawBoard() {
    var b = S.board;
    clear(main);
    var srcOpts = [['', T.all_sources]].concat(Object.keys(b.sources).map(function (k) { return [k, b.sources[k]]; }));
    var flagOpts = [['', T.all_clients], ['warn', '⚠️ ' + T.f_warn], ['matches', '🔔 ' + T.f_matches], ['tasks', '⏰ ' + T.f_tasks]];
    var qIn = h('input', { type: 'search', placeholder: T.search, value: S.q, 'aria-label': T.search, oninput: function () { S.q = qIn.value; drawCols(); } });
    var bar = h('div', { class: 'cb-bar' }, [
      qIn,
      b.team.length ? select('agent', [['', T.all_agents]].concat(b.team.map(function (t) { return [t.id, t.name]; })), S.agent) : null,
      select('src', srcOpts, S.src),
      select('flag', flagOpts, S.flag),
      h('button', { type: 'button', class: 'btn sm', text: '＋ ' + T.add_client, onclick: addClient }),
      h('button', { type: 'button', class: 'ghost sm', text: '🤖 ' + T.add_ai, onclick: addClientAI }),
      h('a', { class: 'ghost sm', href: b.export, text: '⬇ CSV' })
    ]);
    bar.querySelectorAll('select').forEach(function (s) { s.addEventListener('change', function () { S[s.name] = s.value; drawCols(); }); });
    main.appendChild(bar);
    var sum = h('div', { class: 'cb-sum' });
    main.appendChild(sum);
    var cols = h('div', { class: 'cb-board' });
    main.appendChild(cols);
    main.appendChild(h('p', { class: 'cb-hint', text: T.board_hint }));

    function drawCols() {
      var list = filtered();
      clear(cols);
      var open = 0, weighted = 0, comm = 0, warn = 0;
      b.stages.forEach(function (st) {
        var items = list.filter(function (l) { return l.stage === st.key; });
        var tot = 0, tc = 0;
        items.forEach(function (l) { tot += l.value_gbp || 0; tc += l.commission && l.value ? l.commission * (l.value_gbp / l.value) : 0; if (l.stale || l.uncontacted) warn++; });
        if (st.key !== 'won' && st.key !== 'lost') { open += tot; weighted += tot * st.prob / 100; comm += tc * st.prob / 100; }
        var listEl = h('div', { class: 'cb-list' }, items.map(card));
        if (!items.length) listEl.appendChild(h('p', { class: 'cb-none', text: T.drop_here }));
        var col = h('section', { class: 'cb-col st-' + st.key, 'data-stage': st.key }, [
          h('header', {}, [h('h3', {}, [st.name, h('span', { class: 'cb-n', text: items.length })]), tot ? h('div', { class: 'cb-tot', text: gbp(tot) + (tc ? ' · ' + T.comm_short + ' ' + gbp(tc) : '') }) : null]),
          listEl
        ]);
        col.addEventListener('dragover', function (e) { e.preventDefault(); col.classList.add('over'); });
        col.addEventListener('dragleave', function (e) { if (!col.contains(e.relatedTarget)) col.classList.remove('over'); });
        col.addEventListener('drop', function (e) { e.preventDefault(); col.classList.remove('over'); var id = +e.dataTransfer.getData('text/plain'); if (id) moveStage(id, st.key); });
        cols.appendChild(col);
      });
      clear(sum).appendChild(h('div', { class: 'cb-tiles' }, [
        tile(list.length, T.t_clients), tile(gbp(open), T.t_open), tile(gbp(weighted), T.t_weighted, T.t_weighted_h), tile(gbp(comm), T.t_comm_exp, T.t_comm_exp_h), tile(warn, '⚠️ ' + T.t_warn, null, warn ? 'warn' : '')
      ]));
    }
    drawCols();
  }
  function tile(v, label, hint, cls) { return h('div', { class: 'cb-tile ' + (cls || ''), title: hint || '' }, [h('strong', { text: v }), h('span', { text: label })]); }

  function card(l) {
    var badges = [];
    if (l.uncontacted) badges.push(h('span', { class: 'cb-b red', text: '🆕 ' + T.b_uncontacted }));
    else if (l.stale) badges.push(h('span', { class: 'cb-b amber', text: '😴 ' + tr('b_idle', l.idle_days) }));
    if (l.next_task) badges.push(h('span', { class: 'cb-b' + (l.next_task.overdue ? ' red' : ''), text: '⏰ ' + l.next_task.due.slice(0, 5) + (l.next_task.due.length > 10 ? ' ' + l.next_task.due.slice(11) : '') }));
    if (l.new_matches) badges.push(h('span', { class: 'cb-b green', text: '🔔 ' + tr('b_matches', l.new_matches) }));
    var c = h('article', { class: 'cb-card' + (l.uncontacted || (l.next_task && l.next_task.overdue) ? ' hot' : l.stale ? ' cold' : ''), draggable: 'true', tabindex: '0', 'data-id': l.id }, [
      h('div', { class: 'cb-ctop' }, [h('strong', { text: l.name }), h('span', { class: 'cb-src', title: S.board.sources[l.source] || '', text: { message: '📩', video: '📹', request: '🏠', manual: '✍️', telegram: '✈️' }[l.source] || '📩' }), l.lang !== 'tr' ? h('span', { class: 'cb-lang', text: l.lang.toUpperCase() }) : null]),
      l.about ? h('div', { class: 'cb-about', text: (l.about.type === 'listing' ? '#' + l.about.id + ' ' : '') + l.about.title }) : (l.criteria_text ? h('div', { class: 'cb-about', text: '🔎 ' + l.criteria_text }) : null),
      l.value ? h('div', { class: 'cb-val' }, [money(l.value, l.currency), l.commission ? h('span', { text: ' · ' + T.comm_short + ' ' + money(l.commission, l.currency) }) : null]) : null,
      badges.length ? h('div', { class: 'cb-badges' }, badges) : null,
      h('div', { class: 'cb-cfoot' }, [
        h('span', { class: 'sub', text: (l.agent_name ? '👤 ' + l.agent_name + ' · ' : '') + l.created }),
        h('span', { class: 'cb-quick' }, [
          l.phone ? h('a', { href: 'tel:' + l.phone, title: T.call, 'aria-label': T.call, text: '📞', onclick: function (e) { e.stopPropagation(); logQuick(l, 'call'); } }) : null,
          l.phone ? h('a', { href: waUrl(l.phone), target: '_blank', rel: 'noopener', title: 'WhatsApp', 'aria-label': 'WhatsApp', text: '💬', onclick: function (e) { e.stopPropagation(); logQuick(l, 'wa'); } }) : null
        ])
      ])
    ]);
    c.addEventListener('dragstart', function (e) { e.dataTransfer.setData('text/plain', String(l.id)); e.dataTransfer.effectAllowed = 'move'; c.classList.add('drag'); });
    c.addEventListener('dragend', function () { c.classList.remove('drag'); });
    c.addEventListener('click', function () { location.hash = 'm' + l.id; });
    c.addEventListener('keydown', function (e) { if (e.key === 'Enter') location.hash = 'm' + l.id; });
    return c;
  }
  /* Kart üzerindeki 📞 / 💬: geçmişe sessizce "arandı / yazışıldı" kaydı */
  function logQuick(l, type) {
    api('POST', 'me/crm/leads/' + l.id + '/events', { type: type, body: '' }).then(function () { if (S.view === 'pano') loadBoard().then(function () { if (!modalEl) drawBoard(); }); }, function () {});
  }
  function moveStage(id, stage) {
    var l = S.board.leads.filter(function (x) { return x.id === id; })[0];
    if (!l || l.stage === stage) return;
    var old = l.stage; l.stage = stage; drawBoard();
    api('POST', 'me/crm/leads/' + id, { stage: stage }).then(function (r) {
      Object.assign(l, r.lead); drawBoard();
      if (stage === 'won' && !l.value) { toast(T.won_value_hint); location.hash = 'm' + id; }
    }, function (e) { l.stage = old; drawBoard(); fail(e); });
  }

  /* ---------- Müşteri ekle ---------- */
  function addClient() {
    var f = h('form', { class: 'cb-form', novalidate: true }, [
      field(T.name + ' *', h('input', { name: 'name', required: true, autocomplete: 'off' })),
      field(T.phone, h('input', { name: 'phone', type: 'tel' })),
      field(T.email, h('input', { name: 'email', type: 'email' })),
      field(T.lang, select('lang', D.langs.map(function (x) { return [x, x.toUpperCase()]; }), 'tr')),
      field(T.value, h('input', { name: 'value', inputmode: 'decimal', placeholder: '150.000' })),
      field(T.currency, select('currency', D.cur.map(function (c) { return [c, c]; }), 'GBP')),
      field(T.notes, h('textarea', { name: 'notes', rows: 3 }), 'wide'),
      h('button', { class: 'btn wide', type: 'submit', text: T.save })
    ]);
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!f.name.value.trim()) { f.name.focus(); return; }
      var btn = f.querySelector('[type=submit]'); busy(btn, true);
      api('POST', 'me/crm/leads', { name: f.name.value, phone: f.phone.value, email: f.email.value, lang: f.lang.value, value: num(f.value.value), currency: f.currency.value, notes: f.notes.value })
        .then(function (r) { closeModal(); loadBoard().then(drawBoard); location.hash = 'm' + r.lead.id; }, function (e) { busy(btn, false); fail(e); });
    });
    modal(T.add_client, f);
  }
  /* Yazarak / konuşarak (telefonun klavye mikrofonuyla) müşteri: yapay zekâ ayıklar, emlakçı onaylar */
  function addClientAI() {
    var ta = h('textarea', { rows: 5, placeholder: T.ai_client_ph });
    var out = h('div', { class: 'cb-aiout' });
    var go = h('button', { type: 'button', class: 'btn', text: '🤖 ' + T.ai_understand });
    go.addEventListener('click', function () {
      if (ta.value.trim().length < 8) { ta.focus(); return; }
      busy(go, true); clear(out).appendChild(h('p', { class: 'cb-loading', text: T.ai_working }));
      api('POST', 'me/crm/ai-client', { text: ta.value }).then(function (r) {
        busy(go, false); var p = r.proposal; clear(out);
        var rows = [[T.name, p.name || '—'], [T.phone, p.phone], [T.email, p.email], [T.lang, p.lang !== 'tr' ? p.lang.toUpperCase() : ''], [T.criteria, r.criteria_text], [T.value, p.value ? money(p.value, p.currency) : ''], [T.notes, p.notes], [T.task, p.task ? p.task.text + (r.due ? ' — ' + r.due : '') : '']];
        out.appendChild(h('dl', { class: 'cb-dl' }, [].concat.apply([], rows.filter(function (x) { return x[1]; }).map(function (x) { return [h('dt', { text: x[0] }), h('dd', { text: x[1] })]; }))));
        var save = function (existing) {
          return function () {
            api('POST', 'me/crm/ai-client/save', { proposal: p, existing: existing || 0 }).then(function (s) { closeModal(); toast(T.saved); loadBoard().then(drawBoard); location.hash = 'm' + s.id; }, fail);
          };
        };
        if (r.existing) out.appendChild(h('p', { class: 'cb-note', text: tr('ai_existing', r.existing.name) }));
        out.appendChild(h('div', { class: 'cb-row' }, [
          r.existing ? h('button', { type: 'button', class: 'btn', text: '✅ ' + tr('ai_add_to', r.existing.name), onclick: save(r.existing.id) }) : null,
          h('button', { type: 'button', class: r.existing ? 'ghost' : 'btn', text: r.existing ? '➕ ' + T.ai_new_sep : '✅ ' + T.save, onclick: save(0) })
        ]));
      }, function (e) { busy(go, false); clear(out); fail(e); });
    });
    modal('🤖 ' + T.add_ai, h('div', { class: 'cb-form' }, [h('p', { class: 'sub wide', text: T.ai_client_hint }), field(T.ai_text, ta, 'wide'), go, out]));
  }

  /* =================================================================== MÜŞTERİ KARTI */
  function openLead(id) {
    var body = h('div', { class: 'cb-lead' }, [h('p', { class: 'cb-loading', text: T.loading })]);
    modal(T.client, body, true);
    S.lead = id;
    api('GET', 'me/crm/leads/' + id).then(function (l) { if (S.lead === id) drawLead(body, l); }, function (e) { closeModal(); fail(e); });
  }
  function refreshLead(l, body) {
    return function (r) {
      var nl = r.lead || r;
      drawLead(body, nl);
      if (S.board) { var i = S.board.leads.findIndex(function (x) { return x.id === nl.id; }); if (i > -1) { S.board.leads[i] = Object.assign(S.board.leads[i], nl); } else S.board.leads.unshift(nl); }
    };
  }
  function drawLead(body, l) {
    clear(body);
    var head = modalEl && modalEl.querySelector('.cb-mhead h2'); if (head) head.textContent = l.name;
    var upd = refreshLead(l, body);
    var post = function (data, btn) { busy(btn, true); return api('POST', 'me/crm/leads/' + l.id, data).then(function (r) { toast(T.saved); upd(r); if (S.view === 'pano' && S.board) drawBoard(); }, function (e) { busy(btn, false); fail(e); }); };

    /* Üst: iletişim + hızlı kayıt */
    var top = h('div', { class: 'cb-ltop' }, [
      h('div', { class: 'cb-contact' }, [
        l.phone ? h('a', { class: 'btn sm', href: 'tel:' + l.phone, text: '📞 ' + l.phone }) : null,
        l.phone ? h('a', { class: 'ghost sm wa', href: waUrl(l.phone), target: '_blank', rel: 'noopener', text: '💬 WhatsApp' }) : null,
        l.email ? h('a', { class: 'ghost sm', href: 'mailto:' + l.email, text: '✉️ ' + l.email }) : null
      ]),
      h('div', { class: 'cb-meta sub', text: [S.board && S.board.sources[l.source], l.created, l.lang.toUpperCase(), l.agent_name ? '👤 ' + l.agent_name : '', l.last_contact ? T.last_contact + ': ' + l.last_contact : T.never_contacted].filter(Boolean).join(' · ') })
    ]);
    body.appendChild(top);
    if (l.about) body.appendChild(h('p', { class: 'cb-aboutl' }, [T.asked_about + ': ', h('a', { href: l.about.url, target: '_blank', rel: 'noopener', text: (l.about.type === 'listing' ? '#' + l.about.id + ' ' : '') + l.about.title }), l.about.price ? ' · ' + l.about.price : '']));
    if (l.message) body.appendChild(h('blockquote', { class: 'cb-msg', text: l.message }));
    if (l.stale) body.appendChild(h('p', { class: 'cb-warn', text: '😴 ' + tr('idle_long', l.idle_days) }));
    if (l.uncontacted) body.appendChild(h('p', { class: 'cb-warn red', text: '🆕 ' + T.uncontacted_long }));

    /* Aşama çipleri */
    var chips = h('div', { class: 'cb-stages', role: 'group', 'aria-label': T.stage });
    (S.board ? S.board.stages : D.stages).forEach(function (st) {
      chips.appendChild(h('button', { type: 'button', class: 'cb-chip st-' + st.key + (l.stage === st.key ? ' on' : ''), 'aria-pressed': l.stage === st.key ? 'true' : 'false', text: st.name, onclick: function (e) { if (l.stage !== st.key) post({ stage: st.key }, e.target); } }));
    });
    body.appendChild(chips);

    /* Hızlı kayıt */
    var quick = h('div', { class: 'cb-qlog' });
    [['call', '📞 ' + T.q_call], ['wa', '💬 ' + T.q_wa], ['viewing', '🏠 ' + T.q_viewing], ['offer', '🤝 ' + T.q_offer], ['note', '📝 ' + T.q_note]].forEach(function (q) {
      quick.appendChild(h('button', { type: 'button', class: 'ghost sm', text: q[1], onclick: function () { logEvent(l, q[0], body); } }));
    });
    body.appendChild(quick);

    /* Sekmeler */
    var tabs = [['ozet', T.tab_summary], ['ara', T.tab_criteria + (l.criteria_text ? '' : ' •')], ['ilan', T.tab_matches + (l.new_matches ? ' (' + l.new_matches + ')' : '')], ['gecmis', T.tab_history], ['yz', '🤖 ' + T.tab_ai]];
    var tabBar = h('div', { class: 'cb-tabs', role: 'tablist' });
    var pane = h('div', { class: 'cb-pane' });
    var cur = S.leadTab || (l.new_matches ? 'ilan' : 'ozet');
    function show(k) {
      S.leadTab = k; cur = k;
      Array.prototype.forEach.call(tabBar.children, function (b) { var on = b.getAttribute('data-k') === k; b.classList.toggle('on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
      clear(pane).appendChild(({ ozet: paneSummary, ara: paneCriteria, ilan: paneMatches, gecmis: paneHistory, yz: paneAI })[k](l, body, post, upd));
    }
    tabs.forEach(function (t) { tabBar.appendChild(h('button', { type: 'button', role: 'tab', 'data-k': t[0], text: t[1], onclick: function () { show(t[0]); } })); });
    body.appendChild(tabBar); body.appendChild(pane);
    show(cur);
  }

  function logEvent(l, type, body) {
    var ta = h('textarea', { rows: 3, placeholder: T['ph_' + type] || '' });
    var due = h('input', { type: 'datetime-local' });
    var f = h('form', { class: 'cb-form' }, [
      field(T.what_happened, ta, 'wide'),
      type === 'viewing' ? field(T.when_viewing, due, 'wide') : null,
      h('label', { class: 'cb-check wide' }, [h('input', { type: 'checkbox', name: 'fu' }), ' ' + T.add_followup]),
      h('div', { class: 'cb-presets wide', hidden: true }, presetButtons(function (v) { fu.value = v; })),
      h('button', { class: 'btn wide', type: 'submit', text: T.save })
    ]);
    var fu = h('input', { type: 'datetime-local', name: 'fudt', hidden: true, class: 'wide' });
    f.insertBefore(fu, f.querySelector('.cb-presets'));
    var fuText = h('input', { type: 'text', hidden: true, class: 'wide', value: T.followup_default, 'aria-label': T.task });
    f.insertBefore(fuText, fu);
    f.fu.addEventListener('change', function () { var on = f.fu.checked; fu.hidden = !on; fuText.hidden = !on; f.querySelector('.cb-presets').hidden = !on; if (on && !fu.value) fu.value = preset('3d'); });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = f.querySelector('[type=submit]'); busy(btn, true);
      var p = api('POST', 'me/crm/leads/' + l.id + '/events', { type: type, body: ta.value.trim() || ({ call: T.q_call, wa: T.q_wa, viewing: T.q_viewing, offer: T.q_offer }[type] || ''), due: type === 'viewing' ? due.value : '' });
      if (type === 'viewing' && due.value) p = p.then(function () { return api('POST', 'me/crm/leads/' + l.id + '/events', { type: 'task', body: T.task_viewing, due: due.value }); });
      if (f.fu.checked && fu.value) p = p.then(function () { return api('POST', 'me/crm/leads/' + l.id + '/events', { type: 'task', body: fuText.value || T.followup_default, due: fu.value }); });
      p.then(function () { return api('GET', 'me/crm/leads/' + l.id); }).then(function (nl) {
        toast(T.saved); var b2 = h('div', { class: 'cb-lead' }); modal(nl.name, b2, true); S.lead = nl.id; S.leadTab = 'gecmis'; refreshLead(nl, b2)({ lead: nl }); if (S.view === 'pano' && S.board) drawBoard();
      }, function (e) { busy(btn, false); fail(e); });
    });
    var back = l;
    var box = modal(({ call: T.q_call, wa: T.q_wa, viewing: T.q_viewing, offer: T.q_offer, note: T.q_note })[type] + ' — ' + l.name, f);
    box.querySelector('.cb-x').onclick = function () { closeModal(); location.hash = 'm' + back.id; openLead(back.id); };
    if (type === 'note') { f.fu.parentNode.hidden = true; }
  }
  function presetButtons(set) {
    var late = siteNow().getUTCHours() >= 16; /* "Bugün 17:00" geçmişte kalacaksa gösterme */
    return [['1h', T.p_1h], ['eve', T.p_eve], ['tom', T.p_tom], ['3d', T.p_3d], ['1w', T.p_1w]].filter(function (p) { return !(late && p[0] === 'eve'); }).map(function (p) {
      return h('button', { type: 'button', class: 'ghost sm', text: p[1], onclick: function () { set(preset(p[0])); } });
    });
  }

  function paneSummary(l, body, post) {
    var f = h('form', { class: 'cb-form', novalidate: true }, [
      field(T.name, h('input', { name: 'name', value: l.name })),
      field(T.phone, h('input', { name: 'phone', type: 'tel', value: l.phone || '' })),
      field(T.email, h('input', { name: 'email', type: 'email', value: l.email || '' })),
      field(T.lang_client, select('lang', D.langs.map(function (x) { return [x, x.toUpperCase()]; }), l.lang)),
      field(T.value, h('input', { name: 'value', inputmode: 'decimal', value: l.value ? Math.round(l.value).toLocaleString('de-DE') : '', placeholder: '150.000' })),
      field(T.currency, select('currency', D.cur.map(function (c) { return [c, c]; }), l.currency)),
      field(T.commission_pct, h('input', { name: 'commission_pct', inputmode: 'decimal', value: l.commission_pct === null ? '' : String(l.commission_pct).replace('.', ','), placeholder: '3' })),
      h('div', { class: 'cb-calc', 'aria-live': 'polite' }),
      field(T.tags, h('input', { name: 'tags', value: l.tags.join(', '), placeholder: T.tags_ph }), 'wide'),
      field(T.notes, h('textarea', { name: 'notes', rows: 4, text: l.notes }), 'wide'),
      field(T.follow_at, h('input', { name: 'follow_at', type: 'datetime-local', value: l.follow_in || '' }), 'wide'),
      h('button', { class: 'btn wide', type: 'submit', text: T.save })
    ]);
    var calc = f.querySelector('.cb-calc');
    function upCalc() { var v = num(f.value.value), p = num(f.commission_pct.value); calc.textContent = v && p ? T.est_comm + ': ' + money(v * p / 100, f.currency.value) : ''; }
    ['value', 'commission_pct', 'currency'].forEach(function (n) { f[n].addEventListener('input', upCalc); f[n].addEventListener('change', upCalc); }); upCalc();
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      post({ name: f.name.value, phone: f.phone.value, email: f.email.value, lang: f.lang.value, value: num(f.value.value), currency: f.currency.value, commission_pct: num(f.commission_pct.value), tags: f.tags.value, notes: f.notes.value, follow_at: f.follow_at.value }, f.querySelector('[type=submit]'));
    });
    var wrap = h('div', {}, [f]);
    if (S.board && S.board.team.length && D.isOffice) {
      var as = select('to', S.board.team.map(function (t) { return [t.id, t.name]; }), l.agent_id);
      wrap.appendChild(h('div', { class: 'cb-assign' }, [field('👤 ' + T.assign, as), h('button', { type: 'button', class: 'ghost sm', text: T.assign_btn, onclick: function (e) {
        busy(e.target, true);
        api('POST', 'me/crm/leads/' + l.id + '/assign', { to: +as.value }).then(function () { toast(T.assigned); loadBoard().then(function () { if (S.view === 'pano') drawBoard(); }); openLead(l.id); }, function (er) { busy(e.target, false); fail(er); });
      } })]));
    }
    wrap.appendChild(h('button', { type: 'button', class: 'linkbtn cb-del', text: T.remove_client, onclick: function () {
      if (!confirm(T.remove_confirm)) return;
      api('POST', 'me/crm/leads/' + l.id, { spam: 1 }).then(function () { closeModal(); S.board.leads = S.board.leads.filter(function (x) { return x.id !== l.id; }); if (S.view === 'pano') drawBoard(); toast(T.removed); }, fail);
    } }));
    return wrap;
  }

  /* ---------- Ne arıyor (kriter) ---------- */
  function paneCriteria(l, body, post, upd) {
    var c = Object.assign({}, l.criteria || {});
    var types = D.types;
    var sub = h('select', { name: 'subtype' });
    function fillSub() {
      clear(sub).appendChild(h('option', { value: '', text: T.any }));
      var t = types[f.ptype.value]; if (!t) return;
      Object.keys(t.sub).forEach(function (k) { sub.appendChild(h('option', { value: k, text: t.sub[k], selected: k === c.subtype })); });
    }
    var rooms = h('div', { class: 'cb-rooms' }, D.rooms.map(function (r) { return h('label', { class: 'cb-chipc' }, [h('input', { type: 'checkbox', value: r, checked: (c.rooms || []).indexOf(r) > -1 }), r]); }));
    var f = h('form', { class: 'cb-form', novalidate: true }, [
      field(T.mode, select('mode', [['sale', T.m_sale], ['rent', T.m_rent], ['daily', T.m_daily]], c.mode || 'sale')),
      field(T.city, select('city', [['', T.any]].concat(Object.keys(D.cities).map(function (k) { return [k, D.cities[k]]; })), c.city || '')),
      field(T.ptype, select('ptype', [['', T.any]].concat(Object.keys(types).map(function (k) { return [k, types[k].name]; })), c.ptype || '')),
      field(T.subtype, sub),
      field(T.min, h('input', { name: 'min', inputmode: 'decimal', value: c.min ? Math.round(c.min).toLocaleString('de-DE') : '' })),
      field(T.max, h('input', { name: 'max', inputmode: 'decimal', value: c.max ? Math.round(c.max).toLocaleString('de-DE') : '' })),
      field(T.currency, select('currency', D.cur.map(function (x) { return [x, x]; }), c.currency || 'GBP')),
      h('div', { class: 'cb-f wide' }, [h('span', { text: T.rooms }), rooms]),
      h('label', { class: 'cb-check wide' }, [h('input', { type: 'checkbox', name: 'own', checked: !!c.own }), ' ' + T.own_only]),
      (c.district || (c.feat && c.feat.length) || c.furnished !== undefined || c.deed_type) ? h('p', { class: 'sub wide', text: T.extra_kept + ': ' + [c.district, (c.feat || []).map(function (k) { return D.feats[k] || k; }).join(', '), c.furnished === '1' ? T.furnished : c.furnished === '0' ? T.unfurnished : '', c.deed_type || ''].filter(Boolean).join(' · ') }) : null,
      h('div', { class: 'cb-row wide' }, [h('button', { class: 'btn', type: 'submit', text: T.save_criteria }), l.criteria_text ? h('button', { type: 'button', class: 'ghost', text: T.clear_criteria, onclick: function (e) { if (confirm(T.clear_confirm)) post({ criteria: {} }, e.target); } }) : null])
    ]);
    f.ptype.addEventListener('change', function () { c.subtype = ''; fillSub(); }); fillSub();
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var nc = Object.assign({}, c, { mode: f.mode.value, city: f.city.value || undefined, ptype: f.ptype.value || undefined, subtype: sub.value || undefined, min: num(f.min.value) || undefined, max: num(f.max.value) || undefined, currency: f.currency.value, own: f.own.checked ? 1 : undefined, auto: undefined });
      nc.rooms = Array.prototype.filter.call(rooms.querySelectorAll('input'), function (i) { return i.checked; }).map(function (i) { return i.value; });
      if (nc.city !== c.city) delete nc.district;
      S.leadTab = 'ilan';
      post({ criteria: nc }, f.querySelector('[type=submit]'));
    });
    var ai = h('textarea', { rows: 2, placeholder: T.crit_ai_ph });
    var aiBtn = h('button', { type: 'button', class: 'ghost sm', text: '🤖 ' + T.ai_understand, onclick: function () {
      if (ai.value.trim().length < 4) { ai.focus(); return; }
      busy(aiBtn, true);
      api('POST', 'me/crm/ai-criteria', { text: ai.value }).then(function (r) {
        busy(aiBtn, false); c = r.criteria || {}; if (!c.mode) { toast(T.ai_nothing, true); return; }
        clear(pane2).appendChild(paneCriteria(Object.assign({}, l, { criteria: c, criteria_text: r.text }), body, post, upd)); toast(T.ai_filled);
      }, function (e) { busy(aiBtn, false); fail(e); });
    } });
    var pane2 = h('div', {}, [
      l.criteria && l.criteria.auto ? h('p', { class: 'cb-note', text: '✨ ' + T.crit_auto }) : null,
      l.criteria_text ? h('p', { class: 'cb-crit', text: '🔎 ' + l.criteria_text }) : h('p', { class: 'cb-note', text: T.crit_empty }),
      h('div', { class: 'cb-aibox' }, [field(T.crit_ai, ai, 'wide'), aiBtn]),
      f
    ]);
    return pane2;
  }

  /* ---------- Eşleşen ilanlar ---------- */
  function paneMatches(l, body, post, upd) {
    var wrap = h('div', {});
    if (!l.criteria_text) { wrap.appendChild(h('p', { class: 'cb-note', text: T.matches_need_crit })); wrap.appendChild(h('button', { type: 'button', class: 'btn sm', text: T.tab_criteria, onclick: function () { body.querySelector('[data-k=ara]').click(); } })); return wrap; }
    wrap.appendChild(h('p', { class: 'sub', text: T.matches_hint }));
    if (!l.phone) wrap.appendChild(h('p', { class: 'cb-warn', text: T.no_phone }));
    if (!l.matches.length) wrap.appendChild(h('p', { class: 'cb-empty', text: T.no_matches }));
    l.matches.forEach(function (m) {
      var send = m.wa ? h('a', { class: 'btn sm wa', href: m.wa, target: '_blank', rel: 'noopener', text: '💬 ' + (m.new ? T.send_wa : T.send_again), onclick: function () {
        api('POST', 'me/crm/leads/' + l.id + '/matches/' + m.id, { sent: 1 }).then(function () { return api('GET', 'me/crm/leads/' + l.id); }).then(function (nl) { S.leadTab = 'ilan'; upd({ lead: nl }); if (S.board) loadBoard().then(function () { if (!modalEl && S.view === 'pano') drawBoard(); }); });
      } }) : null;
      wrap.appendChild(h('article', { class: 'cb-match' + (m.new ? ' new' : '') }, [
        m.photo ? h('img', { src: m.photo, alt: '', loading: 'lazy' }) : h('div', { class: 'cb-ph' }),
        h('div', { class: 'cb-minfo' }, [
          h('a', { href: m.url, target: '_blank', rel: 'noopener' }, [h('strong', { text: '#' + m.id + ' ' + m.title })]),
          h('div', { class: 'sub', text: [m.price, m.place, m.rooms].filter(Boolean).join(' · ') }),
          h('div', { class: 'sub' }, [m.own ? h('span', { class: 'cb-b green', text: '⭐ ' + T.own_listing }) : h('span', { class: 'cb-b', text: T.other_office }), m.sent ? h('span', { class: 'cb-b', text: '✓ ' + T.sent + ' ' + m.sent }) : null]),
          h('div', { class: 'cb-row' }, [send, h('button', { type: 'button', class: 'ghost sm', text: T.copy_text, onclick: function () { copy(m.text); } }), h('button', { type: 'button', class: 'linkbtn', text: T.hide, onclick: function () {
            api('POST', 'me/crm/leads/' + l.id + '/matches/' + m.id, { hide: 1 }).then(function () { l.matches = l.matches.filter(function (x) { return x.id !== m.id; }); clear(wrap.parentNode).appendChild(paneMatches(l, body, post, upd)); }, fail);
          } })])
        ])
      ]));
    });
    wrap.appendChild(h('button', { type: 'button', class: 'ghost sm', text: '🔄 ' + T.rematch, onclick: function (e) {
      busy(e.target, true); api('POST', 'me/crm/leads/' + l.id + '/rematch', {}).then(function (nl) { S.leadTab = 'ilan'; upd({ lead: nl }); toast(tr('found_n', nl.matches.length)); }, function (er) { busy(e.target, false); fail(er); });
    } }));
    return wrap;
  }

  /* ---------- Görevler + geçmiş ---------- */
  function paneHistory(l, body, post, upd) {
    var wrap = h('div', {});
    var txt = h('input', { name: 'body', placeholder: T.task_ph, 'aria-label': T.task });
    var due = h('input', { type: 'datetime-local', name: 'due', value: preset('tom'), 'aria-label': T.due });
    var tf = h('form', { class: 'cb-taskf' }, [h('strong', { text: '⏰ ' + T.new_task }), txt, h('div', { class: 'cb-presets' }, presetButtons(function (v) { due.value = v; })), due, h('button', { class: 'btn sm', type: 'submit', text: T.add })]);
    tf.addEventListener('submit', function (e) {
      e.preventDefault(); if (!txt.value.trim()) { txt.focus(); return; }
      var b = tf.querySelector('[type=submit]'); busy(b, true);
      api('POST', 'me/crm/leads/' + l.id + '/events', { type: 'task', body: txt.value, due: due.value }).then(function (r) { S.leadTab = 'gecmis'; upd(r); toast(T.task_added); }, function (er) { busy(b, false); fail(er); });
    });
    wrap.appendChild(tf);
    var tasks = l.events.filter(function (e) { return e.type === 'task'; });
    var other = l.events.filter(function (e) { return e.type !== 'task'; });
    if (tasks.length) {
      wrap.appendChild(h('h3', { class: 'cb-h', text: T.tasks }));
      tasks.sort(function (a, b) { return (a.done - b.done) || (a.due_in || 'z').localeCompare(b.due_in || 'z'); }).forEach(function (t) {
        var cb = h('input', { type: 'checkbox', checked: t.done, 'aria-label': T.done });
        cb.addEventListener('change', function () { api('POST', 'me/crm/events/' + t.id, { done: cb.checked ? 1 : 0 }).then(function () { t.done = cb.checked; row.classList.toggle('done', cb.checked); if (S.board) loadBoard(); }, fail); });
        var row = h('div', { class: 'cb-task' + (t.done ? ' done' : '') + (t.overdue ? ' late' : '') }, [cb, h('span', { class: 'cb-tdue', text: t.due || '—' }), h('span', { text: t.body }), t.by ? h('span', { class: 'sub', text: t.by }) : null,
          h('button', { type: 'button', class: 'linkbtn', 'aria-label': T.delete, text: '×', onclick: function () { if (confirm(T.delete_confirm)) api('POST', 'me/crm/events/' + t.id, { delete: 1 }).then(function () { row.remove(); }, fail); } })]);
        wrap.appendChild(row);
      });
    }
    wrap.appendChild(h('h3', { class: 'cb-h', text: T.history }));
    var tl = h('ol', { class: 'cb-tl' });
    other.forEach(function (e) {
      tl.appendChild(h('li', { class: 'ev-' + e.type }, [h('span', { class: 'cb-ti', text: e.icon }), h('div', {}, [h('div', { class: 'sub', text: e.at + (e.by ? ' · ' + e.by : '') + (e.due ? ' · 📅 ' + e.due : '') }), e.body ? h('div', { class: 'cb-tb', text: e.body }) : null]),
        ['note', 'call', 'wa', 'email', 'viewing', 'offer'].indexOf(e.type) > -1 ? h('button', { type: 'button', class: 'linkbtn', 'aria-label': T.delete, text: '×', onclick: function (ev) { if (confirm(T.delete_confirm)) api('POST', 'me/crm/events/' + e.id, { delete: 1 }).then(function () { ev.target.closest('li').remove(); }, fail); } }) : null]));
    });
    tl.appendChild(h('li', { class: 'ev-system' }, [h('span', { class: 'cb-ti', text: '📥' }), h('div', {}, [h('div', { class: 'sub', text: l.created }), h('div', { class: 'cb-tb', text: T.came_from + ': ' + ((S.board && S.board.sources[l.source]) || l.source) })])]));
    wrap.appendChild(tl);
    return wrap;
  }

  /* ---------- Yapay zekâ mesaj taslağı ---------- */
  function paneAI(l) {
    var purpose = select('purpose', [['follow', T.d_follow], ['matches', T.d_matches], ['viewing', T.d_viewing], ['offer', T.d_offer], ['reengage', T.d_reengage], ['thanks', T.d_thanks]], l.new_matches ? 'matches' : (l.stale ? 'reengage' : 'follow'));
    var extra = h('input', { placeholder: T.d_extra_ph });
    var out = h('textarea', { rows: 6, class: 'cb-draft', hidden: true });
    var acts = h('div', { class: 'cb-row', hidden: true });
    var go = h('button', { type: 'button', class: 'btn', text: '🤖 ' + T.d_write });
    go.addEventListener('click', function () {
      busy(go, true);
      api('POST', 'me/crm/leads/' + l.id + '/draft', { purpose: purpose.value, extra: extra.value }).then(function (r) {
        busy(go, false); out.hidden = false; acts.hidden = false; out.value = r.text; go.textContent = '🔄 ' + T.d_again;
      }, function (e) { busy(go, false); fail(e); });
    });
    var waA = h('a', { class: 'btn sm wa', target: '_blank', rel: 'noopener', text: '💬 ' + T.d_open_wa });
    waA.addEventListener('click', function () { waA.href = waUrl(l.phone, out.value); if (!l.phone) { toast(T.no_phone, true); return; } api('POST', 'me/crm/leads/' + l.id + '/events', { type: 'wa', body: out.value.slice(0, 500) }).catch(function () {}); });
    acts.appendChild(waA);
    acts.appendChild(h('button', { type: 'button', class: 'ghost sm', text: T.copy_text, onclick: function () { copy(out.value); } }));
    return h('div', { class: 'cb-form' }, [h('p', { class: 'sub wide', text: T.d_hint }), field(T.d_purpose, purpose, 'wide'), field(T.d_extra, extra, 'wide'), go, out, acts]);
  }

  /* =================================================================== GÖREVLER */
  function viewTasks() {
    api('GET', 'me/crm/tasks').then(function (r) {
      clear(main);
      var groups = [['overdue', '🔴 ' + T.g_overdue], ['today', '📌 ' + T.g_today], ['later', '🗓 ' + T.g_later], ['nodate', T.g_nodate], ['done', '✓ ' + T.g_done]];
      main.appendChild(h('div', { class: 'cb-bar' }, [h('button', { type: 'button', class: 'ghost sm', text: '🔔 ' + T.push_on, onclick: pushOn }), h('span', { class: 'sub', text: T.tasks_hint })]));
      var any = false;
      groups.forEach(function (g) {
        var items = r.tasks.filter(function (t) { return t.bucket === g[0]; });
        if (!items.length) return; any = true;
        var sec = h('section', { class: 'cb-tgroup g-' + g[0] }, [h('h3', { text: g[1] + ' (' + items.length + ')' })]);
        items.forEach(function (t) {
          var cb = h('input', { type: 'checkbox', checked: t.done, 'aria-label': T.done });
          var row = h('div', { class: 'cb-task' + (t.done ? ' done' : '') + (t.overdue ? ' late' : '') }, [cb, h('span', { class: 'cb-tdue', text: t.due || '—' }),
            h('a', { href: '#m' + t.lead_id, class: 'cb-tname', text: t.lead_name }), h('span', { text: t.body }), t.owner ? h('span', { class: 'sub', text: '👤 ' + t.owner }) : null,
            t.phone ? h('a', { href: 'tel:' + t.phone, class: 'ghost sm', text: '📞' }) : null, t.phone ? h('a', { href: waUrl(t.phone), target: '_blank', rel: 'noopener', class: 'ghost sm', text: '💬' }) : null]);
          cb.addEventListener('change', function () { api('POST', 'me/crm/events/' + t.id, { done: cb.checked ? 1 : 0 }).then(function () { row.classList.toggle('done', cb.checked); }, fail); });
          sec.appendChild(row);
        });
        main.appendChild(sec);
      });
      if (!any) main.appendChild(h('p', { class: 'cb-empty', text: T.no_tasks }));
    }, fail);
  }
  function pushOn(e) {
    if (!window.ecEnsurePush || !window.ecNtOn) { toast(T.push_na, true); return; }
    var b = e.target; b.disabled = true;
    window.ecNtOn().then(function () { b.textContent = '🔔 ✓'; toast(T.push_ok); }, function (x) { b.disabled = false; toast((x && x.message) || T.push_na, true); });
  }

  /* =================================================================== RAPORLAR */
  function viewReport() {
    api('GET', 'me/crm/report?days=' + S.days).then(function (r) {
      clear(main);
      var per = select('days', [[30, T.r_30], [90, T.r_90], [365, T.r_365], [0, T.r_all]], S.days);
      per.addEventListener('change', function () { S.days = +per.value; viewReport(); });
      main.appendChild(h('div', { class: 'cb-bar' }, [field(T.r_period, per), h('a', { class: 'ghost sm', href: (S.board && S.board.export) || D.exportUrl, text: '⬇ ' + T.r_csv })]));
      var t = r.total;
      main.appendChild(h('div', { class: 'cb-tiles' }, [
        tile(t.leads, T.t_clients), tile(t.leads ? Math.round(100 * t.contacted / t.leads) + '%' : '—', T.r_contacted, T.r_contacted_h),
        tile(t.resp_median_h === null ? '—' : hours(t.resp_median_h), T.r_resp, T.r_resp_h), tile(t.won, T.r_won),
        tile(gbp(t.won_gbp), T.r_won_value), tile(gbp(t.comm_gbp), T.r_comm), tile(gbp(t.weighted_gbp), T.t_weighted, T.t_weighted_h),
        tile(t.win_rate === null ? '—' : t.win_rate + '%', T.r_winrate, T.r_winrate_h), tile(t.stale, '😴 ' + T.t_warn, null, t.stale ? 'warn' : ''),
        tile(r.tasks.overdue || 0, T.r_tasks_late, null, r.tasks.overdue ? 'warn' : '')
      ]));
      var max = Math.max.apply(null, r.funnel.map(function (f) { return f.n; }).concat([1]));
      main.appendChild(h('section', { class: 'cb-card2' }, [h('h3', { text: T.r_funnel }), h('div', { class: 'cb-funnel' }, r.funnel.map(function (f, i) {
        var pct = i && r.funnel[0].n ? Math.round(100 * f.n / r.funnel[0].n) + '%' : '';
        return h('div', { class: 'cb-fun' }, [h('span', { text: f.name }), h('div', { class: 'cb-barw' }, [h('div', { class: 'cb-barf st-' + f.key, style: 'width:' + Math.max(2, 100 * f.n / max) + '%' })]), h('strong', { text: f.n + (pct ? ' · ' + pct : '') })]);
      }))]));
      if (r.sources.length) main.appendChild(h('section', { class: 'cb-card2' }, [h('h3', { text: T.r_sources }), table([T.r_source, T.t_clients, T.r_won], r.sources.map(function (s) { return [s.name, s.leads, s.won]; }))]));
      if (r.agents.length) main.appendChild(h('section', { class: 'cb-card2' }, [h('h3', { text: T.r_agents }), h('p', { class: 'sub', text: T.r_agents_h }), table([T.agent, T.t_clients, T.r_contacted, T.r_resp, T.r_won, T.r_won_value, T.r_comm, '😴'], r.agents.map(function (a) {
        return [a.name, a.leads, a.leads ? Math.round(100 * a.contacted / a.leads) + '%' : '—', a.resp_median_h === null ? '—' : hours(a.resp_median_h), a.won, gbp(a.won_gbp), gbp(a.comm_gbp), a.stale];
      }))]));
      /* Ayarlar */
      var set = h('section', { class: 'cb-card2' }, [h('h3', { text: '⚙️ ' + T.settings })]);
      var dg = h('input', { type: 'checkbox', checked: D.digest });
      dg.addEventListener('change', function () { api('POST', 'me/crm/settings', { digest: dg.checked ? 1 : 0 }).then(function () { D.digest = dg.checked; toast(T.saved); }, fail); });
      set.appendChild(h('label', { class: 'cb-check' }, [dg, ' ' + T.set_digest]));
      if (D.isOffice) {
        var rr = h('input', { type: 'checkbox', checked: D.routeRR });
        rr.addEventListener('change', function () { api('POST', 'me/crm/settings', { route_rr: rr.checked ? 1 : 0 }).then(function () { D.routeRR = rr.checked; toast(T.saved); }, fail); });
        set.appendChild(h('label', { class: 'cb-check' }, [rr, ' ' + T.set_rr]));
      }
      main.appendChild(set);
    }, fail);
  }
  function hours(x) { return x < 1 ? Math.max(1, Math.round(x * 60)) + ' ' + T.min_short : x < 48 ? (Math.round(x * 10) / 10).toLocaleString('de-DE') + ' ' + T.h_short : Math.round(x / 24) + ' ' + T.d_short; }
  function table(head, rows) {
    return h('div', { class: 'cb-tw' }, [h('table', { class: 'cb-table' }, [h('thead', {}, [h('tr', {}, head.map(function (x) { return h('th', { text: x }); }))]), h('tbody', {}, rows.map(function (r) { return h('tr', {}, r.map(function (x) { return h('td', { text: x }); })); }))])]);
  }

  /* =================================================================== KİRALAR */
  function viewRentals() {
    api('GET', 'me/rentals').then(function (r) {
      clear(main);
      var s = r.summary;
      main.appendChild(h('div', { class: 'cb-bar' }, [h('button', { type: 'button', class: 'btn sm', text: '＋ ' + T.k_add, onclick: function () { rentalForm(null); } }), h('span', { class: 'sub', text: T.k_hint })]));
      main.appendChild(h('div', { class: 'cb-tiles' }, [tile(s.active, T.k_active), tile(gbp(s.monthly_gbp), T.k_monthly), tile(gbp(s.owed_gbp), T.k_owed, null, s.owed_gbp ? 'warn' : ''), tile(s.overdue, '🔴 ' + T.k_overdue, null, s.overdue ? 'warn' : ''), tile(gbp(s.fee_gbp), T.k_fee, T.k_fee_h), tile(gbp(s.deposits_gbp), T.k_deposits, T.k_deposits_h)]));
      if (!r.rentals.length) main.appendChild(h('p', { class: 'cb-empty', text: T.k_empty }));
      var label = { overdue: '🔴 ' + T.k_s_overdue, today: '🟠 ' + T.k_s_today, soon: '🟡 ' + T.k_s_soon, ok: '🟢 ' + T.k_s_ok, ended: T.k_s_ended };
      r.rentals.forEach(function (x) {
        var unpaid = x.periods.filter(function (p) { return p.status !== 'paid' && p.due_raw <= D.today; }).slice(-1)[0] || x.periods.filter(function (p) { return p.status !== 'paid'; }).slice(-1)[0];
        var det = h('details', { class: 'cb-pays' }, [h('summary', { text: T.k_ledger }), table([T.k_period, T.k_due, T.k_paid, ''], [])]);
        var tb = det.querySelector('tbody');
        x.periods.forEach(function (p) {
          var btn = p.status === 'paid'
            ? h('button', { type: 'button', class: 'linkbtn', text: T.k_undo, onclick: function () { pay(x, { period: p.period, delete: 1 }); } })
            : h('button', { type: 'button', class: 'ghost sm', text: '✓ ' + T.k_collect, onclick: function () { payForm(x, p); } });
          tb.appendChild(h('tr', { class: 'p-' + p.status }, [h('td', { text: p.name }), h('td', { text: p.due + (p.late_days ? ' (' + tr('k_late', p.late_days) + ')' : '') }), h('td', { text: p.paid ? money(p.paid, x.currency) + (p.paid_on ? ' · ' + p.paid_on : '') : '—' }), h('td', {}, [btn])]));
        });
        main.appendChild(h('article', { class: 'cb-rent st-' + x.state }, [
          h('div', { class: 'cb-rtop' }, [h('strong', { text: x.title }), h('span', { class: 'cb-b ' + ({ overdue: 'red', today: 'amber', soon: 'amber', ok: 'green' }[x.state] || ''), text: label[x.state] + (x.state === 'overdue' ? ' · ' + tr('k_late', x.late_days) : '') })]),
          h('div', { class: 'sub', text: [x.tenant_name ? '🧑 ' + x.tenant_name : '', x.money + ' / ' + T.month, T.k_next + ': ' + x.next_due, x.end ? T.k_end + ': ' + x.end + (x.ends_in !== null && x.ends_in <= 60 && x.ends_in >= 0 ? ' (' + tr('k_days_left', x.ends_in) + ')' : '') : ''].filter(Boolean).join(' · ') }),
          x.owed ? h('div', { class: 'cb-owed', text: T.k_owed + ': ' + x.owed_money }) : null,
          x.deposit ? h('div', { class: 'sub', text: T.k_deposit + ': ' + x.deposit_money + ' (' + ({ held: T.k_dep_held, owner: T.k_dep_owner, returned: T.k_dep_returned, none: '—' }[x.deposit_status]) + ')' }) : null,
          h('div', { class: 'cb-row' }, [
            unpaid && x.status !== 'ended' ? h('button', { type: 'button', class: 'btn sm', text: '✓ ' + tr('k_collect_p', unpaid.name), onclick: function () { payForm(x, unpaid); } }) : null,
            x.remind_wa && x.state !== 'ok' ? h('a', { class: 'ghost sm wa', href: x.remind_wa, target: '_blank', rel: 'noopener', text: '💬 ' + T.k_remind }) : null,
            x.tenant_phone ? h('a', { class: 'ghost sm', href: 'tel:' + x.tenant_phone, text: '📞 ' + T.k_tenant }) : null,
            x.owner_name || x.owner_phone ? h('button', { type: 'button', class: 'ghost sm', text: '📄 ' + T.k_owner_sum, onclick: function () { ownerSummary(x); } }) : null,
            h('button', { type: 'button', class: 'ghost sm', text: T.edit, onclick: function () { rentalForm(x); } })
          ]),
          det
        ]));
      });
    }, fail);
  }
  function pay(x, data) { return api('POST', 'me/rentals/' + x.id + '/pay', data).then(function () { toast(T.saved); closeModal(); viewRentals(); }, fail); }
  function payForm(x, p) {
    var f = h('form', { class: 'cb-form' }, [
      field(T.k_amount, h('input', { name: 'amount', inputmode: 'decimal', value: Math.round(x.amount).toLocaleString('de-DE') })),
      field(T.k_paid_on, h('input', { name: 'paid_on', type: 'date', value: D.today })),
      field(T.k_method, select('method', [['bank', T.k_bank], ['cash', T.k_cash], ['card', T.k_card], ['other', T.k_other]], 'bank')),
      field(T.notes, h('input', { name: 'note' })),
      h('button', { class: 'btn wide', type: 'submit', text: T.save })
    ]);
    f.addEventListener('submit', function (e) { e.preventDefault(); pay(x, { period: p.period, amount: num(f.amount.value), paid_on: f.paid_on.value, method: f.method.value, note: f.note.value }); });
    modal(x.title + ' — ' + p.name, f);
  }
  function ownerSummary(x) {
    var year = select('year', [0, 1, 2].map(function (i) { var y = String(+D.today.slice(0, 4) - i); return [y, y]; }), D.today.slice(0, 4));
    var ta = h('textarea', { rows: 12 });
    var wa = h('a', { class: 'btn sm wa', target: '_blank', rel: 'noopener', text: '💬 ' + T.k_send_owner });
    function load() { api('GET', 'me/rentals/' + x.id + '/owner?year=' + year.value).then(function (r) { ta.value = r.text; wa.href = r.wa || '#'; wa.hidden = !r.wa; }, fail); }
    year.addEventListener('change', load);
    wa.addEventListener('click', function () { if (x.owner_phone) wa.href = waUrl(x.owner_phone, ta.value); });
    modal(T.k_owner_sum, h('div', { class: 'cb-form' }, [field(T.k_year, year), field(T.k_text, ta, 'wide'), h('div', { class: 'cb-row wide' }, [wa, h('button', { type: 'button', class: 'ghost sm', text: T.copy_text, onclick: function () { copy(ta.value); } })])]));
    load();
  }
  function rentalForm(x) {
    x = x || { title: '', tenant_lang: 'tr', currency: 'GBP', due_day: 1, deposit_status: 'held', status: 'active', start_date: D.today };
    var f = h('form', { class: 'cb-form', novalidate: true }, [
      D.rents.length ? field(T.k_listing, select('listing_id', [['', '—']].concat(D.rents.map(function (r) { return [r.id, '#' + r.id + ' ' + r.title]; })), x.listing_id || ''), 'wide') : null,
      field(T.k_title + ' *', h('input', { name: 'title', value: x.title, placeholder: T.k_title_ph }), 'wide'),
      field(T.k_tenant, h('input', { name: 'tenant_name', value: x.tenant_name || '' })),
      field(T.phone, h('input', { name: 'tenant_phone', type: 'tel', value: x.tenant_phone || '' })),
      field(T.lang_client, select('tenant_lang', D.langs.map(function (l) { return [l, l.toUpperCase()]; }), x.tenant_lang)),
      field(T.k_owner, h('input', { name: 'owner_name', value: x.owner_name || '' })),
      field(T.k_owner_phone, h('input', { name: 'owner_phone', type: 'tel', value: x.owner_phone || '' })),
      field(T.k_amount + ' *', h('input', { name: 'amount', inputmode: 'decimal', value: x.amount ? Math.round(x.amount).toLocaleString('de-DE') : '' })),
      field(T.currency, select('currency', D.cur.map(function (c) { return [c, c]; }), x.currency)),
      field(T.k_due_day, h('input', { name: 'due_day', type: 'number', min: 1, max: 31, value: x.due_day })),
      field(T.k_start, h('input', { name: 'start_date', type: 'date', value: x.start_date || '' })),
      field(T.k_end_d, h('input', { name: 'end_date', type: 'date', value: x.end_date || '' })),
      field(T.k_deposit, h('input', { name: 'deposit', inputmode: 'decimal', value: x.deposit ? Math.round(x.deposit).toLocaleString('de-DE') : '' })),
      field(T.k_dep_where, select('deposit_status', [['held', T.k_dep_held], ['owner', T.k_dep_owner], ['returned', T.k_dep_returned], ['none', '—']], x.deposit_status)),
      field(T.k_fee_pct, h('input', { name: 'fee_pct', inputmode: 'decimal', value: x.fee_pct || '', placeholder: '10' })),
      field(T.k_status, select('status', [['active', T.k_s_active], ['ended', T.k_s_ended]], x.status)),
      field(T.notes, h('textarea', { name: 'notes', rows: 2, text: x.notes || '' }), 'wide'),
      h('button', { class: 'btn wide', type: 'submit', text: T.save }),
      x.id ? h('button', { type: 'button', class: 'linkbtn cb-del wide', text: T.k_delete, onclick: function () { if (confirm(T.k_delete_confirm)) api('POST', 'me/rentals/' + x.id, { delete: 1 }).then(function () { closeModal(); viewRentals(); }, fail); } }) : null
    ]);
    if (f.listing_id) f.listing_id.addEventListener('change', function () { var o = f.listing_id.selectedOptions[0]; if (f.listing_id.value && !f.title.value) f.title.value = o.textContent; });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!f.title.value.trim() && !(f.listing_id && f.listing_id.value)) { f.title.focus(); return; }
      if (!num(f.amount.value)) { f.amount.focus(); return; }
      var d = {}; Array.prototype.forEach.call(f.elements, function (el) { if (el.name) d[el.name] = el.value; });
      ['amount', 'deposit', 'fee_pct'].forEach(function (k) { d[k] = num(d[k]); });
      var b = f.querySelector('[type=submit]'); busy(b, true);
      api('POST', 'me/rentals' + (x.id ? '/' + x.id : ''), d).then(function () { closeModal(); toast(T.saved); viewRentals(); }, function (er) { busy(b, false); fail(er); });
    });
    modal(x.id ? x.title : T.k_add, f);
  }

  /* =================================================================== GÜNLÜK KİRALIK TAKVİMİ */
  function viewCalendar() {
    if (!S.month) S.month = D.today.slice(0, 7);
    api('GET', 'me/units?month=' + S.month).then(function (c) {
      clear(main);
      var shift = function (n) { var d = new Date(S.month + '-15T12:00:00Z'); d.setUTCMonth(d.getUTCMonth() + n); S.month = d.toISOString().slice(0, 7); viewCalendar(); };
      main.appendChild(h('div', { class: 'cb-bar' }, [
        h('button', { type: 'button', class: 'ghost sm', 'aria-label': T.prev, text: '‹', onclick: function () { shift(-1); } }),
        h('strong', { class: 'cb-month', text: monthName(S.month) }),
        h('button', { type: 'button', class: 'ghost sm', 'aria-label': T.next, text: '›', onclick: function () { shift(1); } }),
        h('button', { type: 'button', class: 'btn sm', text: '＋ ' + T.c_add_unit, onclick: function () { unitForm(null); } })
      ]));
      main.appendChild(h('div', { class: 'cb-tiles' }, [tile(c.summary.occupancy + '%', T.c_occ), tile(c.summary.nights, T.c_nights), tile(c.summary.bookings, T.c_bookings), tile(gbp(c.summary.revenue_gbp), T.c_revenue)]));
      if (!c.units.length) { main.appendChild(h('p', { class: 'cb-empty', text: T.c_empty })); return; }
      var head = [h('th', { class: 'cb-uname', text: '' })];
      for (var d = 1; d <= c.days; d++) {
        var dow = (c.first_dow + d - 2) % 7; var ds = S.month + '-' + (d < 10 ? '0' : '') + d;
        head.push(h('th', { class: (dow >= 5 ? 'we' : '') + (ds === c.today ? ' today' : ''), text: d }));
      }
      var tb = h('tbody');
      c.units.forEach(function (u) {
        var tr2 = h('tr', {}, [h('th', { class: 'cb-uname' }, [h('button', { type: 'button', class: 'linkbtn', text: u.name, onclick: function () { unitForm(u); } }), h('div', { class: 'sub', text: u.occupancy + '% · ' + u.nights + ' ' + T.c_nights_s + (u.ical_in ? ' · 🔄' : '') + (u.ical_err ? ' ⚠️' : '') })])]);
        for (var d = 1; d <= c.days; d++) {
          var ds = S.month + '-' + (d < 10 ? '0' : '') + d;
          var b = u.bookings.filter(function (x) { return x.in <= ds && x.out > ds; })[0];
          var out = u.bookings.filter(function (x) { return x.out === ds; })[0];
          var td = h('td', { class: (b ? 'busy src-' + b.source + (b.in === ds ? ' start' : '') : 'free') + (out ? ' co' : '') + (ds === c.today ? ' today' : ''), title: b ? (b.guest_name || b.source) + ' · ' + dateTR(b.in) + '–' + dateTR(b.out) : dateTR(ds), tabindex: '0' });
          if (b && (b.in === ds || d === 1)) td.appendChild(h('span', { text: (b.guest_name || ({ airbnb: 'iCal', booking: 'iCal', other: 'iCal' }[b.source] || '•')).slice(0, 10) }));
          (function (b, ds, u) { var fn = function () { bookingForm(u, b, ds); }; td.addEventListener('click', fn); td.addEventListener('keydown', function (e) { if (e.key === 'Enter') fn(); }); })(b, ds, u);
          tr2.appendChild(td);
        }
        tb.appendChild(tr2);
      });
      main.appendChild(h('div', { class: 'cb-calw' }, [h('table', { class: 'cb-cal' }, [h('thead', {}, [h('tr', {}, head)]), tb])]));
      main.appendChild(h('p', { class: 'cb-legend sub' }, [h('span', { class: 'lg src-direct' }), T.c_direct + ' ', h('span', { class: 'lg src-other' }), T.c_other + ' · ' + T.c_hint]));
      /* Bu ayın rezervasyonları listesi */
      var all = []; c.units.forEach(function (u) { u.bookings.forEach(function (b) { all.push([u, b]); }); });
      all.sort(function (a, b) { return a[1].in.localeCompare(b[1].in); });
      if (all.length) main.appendChild(h('section', { class: 'cb-card2' }, [h('h3', { text: T.c_list }), table([T.c_unit, T.c_guest, T.c_in, T.c_out, T.c_nights_s, T.c_price, ''], all.map(function (x) {
        var u = x[0], b = x[1]; return [u.name, (b.guest_name || ({ airbnb: T.c_other, booking: T.c_other, other: T.c_other }[b.source] || '')) + (b.guest_phone ? ' · ' + b.guest_phone : ''), dateTR(b.in), dateTR(b.out), b.nights, b.money, ''];
      }))]));
    }, fail);
  }
  function monthName(ym) { var n = T.months.split(','); return n[+ym.slice(5) - 1] + ' ' + ym.slice(0, 4); }
  function unitForm(u) {
    u = u || { name: '', ical_in: '' };
    var f = h('form', { class: 'cb-form', novalidate: true }, [
      D.daily.length ? field(T.c_listing, select('listing_id', [['', '—']].concat(D.daily.map(function (r) { return [r.id, '#' + r.id + ' ' + r.title]; })), u.listing_id || ''), 'wide') : null,
      field(T.c_name + ' *', h('input', { name: 'name', value: u.name, placeholder: T.c_name_ph }), 'wide'),
      field(T.c_ical_in, h('textarea', { name: 'ical_in', rows: 3, text: u.ical_in, placeholder: 'https://…/calendar.ics' }), 'wide'),
      h('p', { class: 'sub wide', text: T.c_ical_in_h }),
      u.ical_out ? h('div', { class: 'cb-f wide' }, [h('span', { text: T.c_ical_out }), h('div', { class: 'cb-row' }, [h('input', { value: u.ical_out, readonly: true, onclick: function (e) { e.target.select(); } }), h('button', { type: 'button', class: 'ghost sm', text: T.copy_text, onclick: function () { copy(u.ical_out); } })]), h('p', { class: 'sub', text: T.c_ical_out_h })]) : null,
      u.ical_at ? h('p', { class: 'sub wide', text: T.c_synced + ': ' + u.ical_at + (u.ical_err ? ' · ⚠️ ' + u.ical_err : '') }) : null,
      h('button', { class: 'btn wide', type: 'submit', text: T.save }),
      u.id && u.ical_in ? h('button', { type: 'button', class: 'ghost wide', text: '🔄 ' + T.c_sync, onclick: function (e) { busy(e.target, true); api('POST', 'me/units/' + u.id, { sync: 1 }).then(function (r) { toast(tr('c_synced_n', r.added, r.removed)); closeModal(); viewCalendar(); }, function (er) { busy(e.target, false); fail(er); }); } }) : null,
      u.id ? h('button', { type: 'button', class: 'linkbtn cb-del wide', text: T.c_delete, onclick: function () { if (confirm(T.c_delete_confirm)) api('POST', 'me/units/' + u.id, { delete: 1 }).then(function () { closeModal(); viewCalendar(); }, fail); } }) : null
    ]);
    if (f.listing_id) f.listing_id.addEventListener('change', function () { if (f.listing_id.value && !f.name.value) f.name.value = f.listing_id.selectedOptions[0].textContent; });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!f.name.value.trim() && !(f.listing_id && f.listing_id.value)) { f.name.focus(); return; }
      var b = f.querySelector('[type=submit]'); busy(b, true);
      api('POST', 'me/units' + (u.id ? '/' + u.id : ''), { name: f.name.value, listing_id: f.listing_id ? f.listing_id.value : '', ical_in: f.ical_in.value }).then(function () { closeModal(); toast(T.saved); viewCalendar(); }, function (er) { busy(b, false); fail(er); });
    });
    modal(u.id ? u.name : T.c_add_unit, f);
  }
  function bookingForm(u, b, day) {
    var ext = b && b.external;
    b = b || { in: day, out: addDays(day, 1), currency: 'GBP', source: 'direct' };
    var f = h('form', { class: 'cb-form', novalidate: true }, [
      h('p', { class: 'sub wide', text: u.name }),
      ext ? h('p', { class: 'cb-note wide', text: T.c_external }) : null,
      field(T.c_guest, h('input', { name: 'guest_name', value: b.guest_name || '' })),
      field(T.phone, h('input', { name: 'guest_phone', type: 'tel', value: b.guest_phone || '' })),
      field(T.c_in, h('input', { name: 'in', type: 'date', value: b.in, disabled: ext })),
      field(T.c_out, h('input', { name: 'out', type: 'date', value: b.out, disabled: ext })),
      field(T.c_price, h('input', { name: 'price', inputmode: 'decimal', value: b.price ? Math.round(b.price).toLocaleString('de-DE') : '' })),
      field(T.currency, select('currency', D.cur.map(function (c) { return [c, c]; }), b.currency)),
      field(T.c_source, select('source', [['direct', T.c_direct], ['adacasa', 'AdaCasa'], ['agent', T.c_agent], ['other', T.c_other]].concat(b.source === 'airbnb' || b.source === 'booking' ? [[b.source, T.c_other + ' (iCal)']] : []), b.source)),
      field(T.notes, h('input', { name: 'note', value: b.note || '' })),
      h('p', { class: 'formmsg wide', role: 'status' }),
      h('button', { class: 'btn wide', type: 'submit', text: T.save }),
      b.guest_phone ? h('a', { class: 'ghost wide wa', href: b.wa, target: '_blank', rel: 'noopener', text: '💬 WhatsApp' }) : null,
      b.id ? h('button', { type: 'button', class: 'linkbtn cb-del wide', text: T.c_del_booking, onclick: function () { if (confirm(T.delete_confirm)) api('POST', 'me/units/' + u.id + '/bookings', { id: b.id, delete: 1 }).then(function () { closeModal(); viewCalendar(); }, fail); } }) : null
    ]);
    var force = false;
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = f.querySelector('[type=submit]'); busy(btn, true);
      var d = { id: b.id || 0, guest_name: f.guest_name.value, guest_phone: f.guest_phone.value, in: f.in.value, out: f.out.value, price: num(f.price.value), currency: f.currency.value, source: f.source.value, note: f.note.value, force: force ? 1 : 0 };
      api('POST', 'me/units/' + u.id + '/bookings', d).then(function () { closeModal(); toast(T.saved); viewCalendar(); }, function (er) {
        busy(btn, false);
        var m = f.querySelector('.formmsg'); m.textContent = er.message; m.className = 'formmsg err wide';
        if (er.status === 409) { force = true; btn.textContent = T.c_save_anyway; }
      });
    });
    modal(b.id ? (b.guest_name || T.c_booking) : T.c_new_booking, f);
  }

  route();
})();
