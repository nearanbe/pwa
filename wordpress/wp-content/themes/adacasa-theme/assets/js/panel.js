/* AdaCasa Panelim: ilan sihirbazı, proje formu, profil, Telegram, ilan listesi işlemleri. Bağımlılık: Leaflet (harita). */
(function () {
  'use strict';
  var el = document.getElementById('ec-data');
  if (!el) return;
  var D = JSON.parse(el.textContent);
  var T = D.t;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // 1.50.2: sekme çubuğu kayıyorsa (telefon) seçili sekmeyi görünür yap, sağda devamı olduğunu göster
  (function () {
    var nav = $('.ptabs'); if (!nav) return;
    var on = $('a.on', nav);
    if (on && nav.scrollWidth > nav.clientWidth) { var a = on.getBoundingClientRect(), b = nav.getBoundingClientRect(); nav.scrollLeft += (a.left - b.left) - (b.width - a.width) / 2; }
  })();

  function api(method, path, body, isForm) {
    var opt = { method: method, headers: { 'X-WP-Nonce': D.nonce }, credentials: 'same-origin' };
    if (body !== undefined) {
      if (isForm) opt.body = body;
      else { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    }
    return fetch(D.api + path + (path.indexOf('?') > -1 ? '&' : '?') + 'lang=' + D.lang, opt).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) { var e = new Error(j.message || ('HTTP ' + r.status)); e.data = j.data || {}; throw e; }
        return j;
      });
    });
  }

  /* Proje asistanı (1.45): broşür/Excel/fotoğraf → özet → taslak; mevcut proje için mesajla güncelleme */
  (function () {
    var f = document.getElementById('paform');
    if (f) {
      var res = document.getElementById('paresult');
      var m1 = $('.formmsg', f), m2 = $('.formmsg', res);
      var busy = function (b, on) { b.disabled = on; b.classList.toggle('loading', on); };
      var show = function (j) { $('.pasum', res).textContent = j.summary; res.hidden = false; res.scrollIntoView({ behavior: 'smooth', block: 'start' }); };
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        var b = $('button[type=submit]', f); busy(b, true); msg(m1, T.paWait || '…', true); res.hidden = true;
        api('POST', '/me/project-assistant/extract', new FormData(f), true).then(function (j) { msg(m1, '', true); show(j); })
          .catch(function (er) { msg(m1, er.message, false); }).then(function () { busy(b, false); });
      });
      res.addEventListener('click', function (e) {
        var b = e.target.closest('[data-pa]'); if (!b) return;
        busy(b, true);
        if (b.dataset.pa === 'fix') {
          var t = $('textarea[name=fix]', res).value.trim(); if (!t) { busy(b, false); return; }
          msg(m2, T.paWait || '…', true);
          api('POST', '/me/project-assistant/correct', { text: t }).then(function (j) { $('textarea[name=fix]', res).value = ''; msg(m2, '', true); show(j); })
            .catch(function (er) { msg(m2, er.message, false); }).then(function () { busy(b, false); });
        } else {
          api('POST', '/me/project-assistant/save', {}).then(function (j) { location.href = j.url; })
            .catch(function (er) { msg(m2, er.message, false); busy(b, false); });
        }
      });
    }
    var u = document.getElementById('paupd');
    if (u) {
      var um = $('.formmsg', u), ur = $('.paupdres', u);
      u.addEventListener('click', function (e) {
        var b = e.target.closest('[data-pa]'); if (!b) return;
        b.disabled = true;
        if (b.dataset.pa === 'upd') {
          var t = $('textarea', u).value.trim(); if (!t) { b.disabled = false; return; }
          msg(um, T.paWait || '…', true); ur.hidden = true;
          api('POST', '/me/project-assistant/update', { project_id: +u.dataset.project, text: t }).then(function (j) {
            $('.pasum', u).textContent = (j.lines || []).join('\n') + (j.question ? '\n\n❓ ' + j.question : '');
            ur.hidden = !j.can_apply; msg(um, j.can_apply ? '' : (j.question || T.paNone || ''), !!j.can_apply);
          }).catch(function (er) { msg(um, er.message, false); }).then(function () { b.disabled = false; });
        } else {
          api('POST', '/me/project-assistant/apply', {}).then(function () { msg(um, T.paDone || '✓', true); setTimeout(function () { location.reload(); }, 900); })
            .catch(function (er) { msg(um, er.message, false); b.disabled = false; });
        }
      });
    }
  })();

  function msg(node, text, ok) { if (!node) return; node.textContent = text; node.className = 'formmsg ' + (ok ? 'ok' : 'err'); }
  /* Paket gerekli (402): açıklama + Paketim bağlantısı */
  function pkgMsg(node, e) {
    if (!node) return false;
    if (!e || !e.data || !e.data.package) return false;
    node.className = 'formmsg err pkgneed'; node.textContent = e.message + ' ';
    var a = document.createElement('a'); a.href = e.data.panel || (D.panel + (D.panel.indexOf('?') > -1 ? '&' : '?') + 'bolum=paket'); a.className = 'btn btn-sm'; a.textContent = T.getPkg || '→';
    node.appendChild(a);
    return true;
  }
  function money(gbp, cur, dec) {
    var v = gbp * (D.rates[cur] || 1);
    return (D.sym[cur] || '') + v.toLocaleString('de-DE', { minimumFractionDigits: dec ? 2 : 0, maximumFractionDigits: dec ? 2 : 0 });
  }
  function opt(v, t, sel) { var o = document.createElement('option'); o.value = v; o.textContent = t; if (sel) o.selected = true; return o; }
  /* Türkçe yazım: "250.000" → 250000, "1.250,50" → 1250.5, "85,5" ve "85.5" → 85.5 */
  function num(v) {
    if (v === '' || v === null || v === undefined) return null;
    var s = String(v).trim().replace(/[\s₺£€$]/g, '');
    if (s.indexOf(',') > -1) s = s.replace(/\./g, '').replace(',', '.');
    else if (/^\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
    var n = parseFloat(s); return isNaN(n) ? null : n;
  }
  function fillCities(sel, value) {
    sel.innerHTML = ''; sel.appendChild(opt('', '—'));
    Object.keys(D.cities).forEach(function (k) { sel.appendChild(opt(k, D.cities[k].name, k === value)); });
  }
  /* Bölge: şehre göre açılır liste + "Diğer (yazın)" (1.50) */
  function fillDistricts(form, city, value) {
    var sel = form.district, x = form.district_x;
    if (value === undefined) value = distVal(form);
    var list = (D.cities[city] || {}).districts || [];
    sel.innerHTML = ''; sel.appendChild(opt('', '—'));
    list.forEach(function (d) { sel.appendChild(opt(d, d, d === value)); });
    sel.appendChild(opt('__x', T.f_dist_other || 'Diğer (yazın)'));
    var other = !!value && list.indexOf(value) < 0;
    if (other) { sel.value = '__x'; x.value = value; }
    x.hidden = sel.value !== '__x';
  }
  function distVal(form) {
    var sel = form.district;
    return sel.value === '__x' ? form.district_x.value.trim() : sel.value;
  }
  function distInit(form) {
    form.district.addEventListener('change', function () {
      var x = form.district_x; x.hidden = form.district.value !== '__x';
      if (!x.hidden) x.focus();
    });
  }

  /* ---------- Harita (Leaflet + OpenStreetMap) ---------- */
  function initMap(form, cityName) {
    var box = $('#map', form);
    if (!box || !window.L) return null;
    var lat = num(form.lat.value), lng = num(form.lng.value);
    var c = D.coords[cityName] || [35.25, 33.55];
    var map = L.map(box, { scrollWheelZoom: false }).setView(lat ? [lat, lng] : c, lat ? 15 : (cityName ? 12 : 9));
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    var marker = null;
    function set(ll) {
      form.lat.value = ll.lat.toFixed(5); form.lng.value = ll.lng.toFixed(5);
      if (marker) marker.setLatLng(ll); else marker = L.marker(ll, { draggable: true }).addTo(map).on('dragend', function (e) { set(e.target.getLatLng()); });
    }
    if (lat) set({ lat: lat, lng: lng });
    map.on('click', function (e) { set(e.latlng); });
    return { map: map, center: function (city) { if (!marker && D.coords[city]) map.setView(D.coords[city], 12); }, refresh: function () { setTimeout(function () { map.invalidateSize(); }, 50); } };
  }

  /* ---------- İlanlarım: durum düğmeleri ---------- */
  $$('.myrow [data-status]').forEach(function (b) {
    b.addEventListener('click', function () {
      var row = b.closest('.myrow');
      if (b.dataset.status !== 'published' && !confirm(T.confirm)) return;
      b.disabled = true;
      api('PATCH', 'listings/' + row.dataset.id, { status: b.dataset.status })
        .then(function () { location.reload(); })
        .catch(function (e) {
          if (e.data && e.data.package) { if (confirm(e.message)) location.href = e.data.panel; b.disabled = false; return; }
          alert(T.errSave + e.message); b.disabled = false;
        });
    });
  });

  /* 1.54: tamamen sil (geri alınamaz) */
  $$('.myrow [data-purge]').forEach(function (b) {
    b.addEventListener('click', function () {
      var row = b.closest('.myrow');
      if (!confirm(b.dataset.purge)) return;
      b.disabled = true;
      api('DELETE', 'listings/' + row.dataset.id + '?kalici=1')
        .then(function () { location.reload(); })
        .catch(function (e) { alert(e.message); b.disabled = false; });
    });
  });

  /* ---------- Müşteri takibi ---------- */
  $$('form.crmf').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var m = f.querySelector('.crmmsg'); m.textContent = '…';
      api('POST', 'me/leads/' + f.dataset.crm + '/crm', { stage: f.stage.value, notes: f.notes.value, follow_at: f.follow_at.value })
        .then(function () { m.textContent = '✓'; setTimeout(function () { m.textContent = ''; }, 1500); })
        .catch(function (x) { m.textContent = x.message; });
    });
  });
  var addf = document.querySelector('form.crmaddf');
  if (addf) addf.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!addf.name.value.trim()) { addf.name.focus(); return; }
    api('POST', 'me/leads/add', { name: addf.name.value, phone: addf.phone.value, email: addf.email.value, follow_at: addf.follow_at.value, notes: addf.notes.value })
      .then(function () { location.reload(); })
      .catch(function (x) { alert(T.errSave + x.message); });
  });
  var pb = document.querySelector('[data-crm-push]');
  if (pb) pb.addEventListener('click', function () {
    if (!window.ecEnsurePush) return;
    pb.disabled = true;
    ntOn().then(function () { pb.textContent = '🔔 ✓'; }, function (x) { alert((x && x.message) || NT.err); pb.disabled = false; });
  });

  /* ---------- Bildirimler: bu cihazda aç / kapat / deneme ---------- */
  var NT = D.nt || {}, NK = 'ec_nt', NL = 'ec_nt_sonra';
  function ntGet(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function ntSet(k, v) { try { if (v === null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) {} }
  function ntOn() {
    if (!window.ecEnsurePush) return Promise.reject({ message: NT.nosup });
    return window.ecEnsurePush(true, D.nonce).then(function (r) { if (!r.agent) throw { message: NT.err }; ntSet(NK, String(NT.aid)); return r; });
  }
  window.ecNtOn = ntOn;
  function ntInit() {
    var S = window.ecPushState && window.ecPushState(), ban = $('#ntban'), box = $('#ntbox');
    if (!S || !NT.aid) return;
    var granted = S.ok && Notification.permission === 'granted';
    var mine = granted && ntGet(NK) === String(NT.aid); // bu cihaz bu üye için açılmış
    // Tarayıcı aboneliği yenilemiş olabilir: günde bir sessizce tazele
    if (mine && ntGet('ec_nt_gun') !== new Date().toDateString()) {
      ntOn().then(function () { ntSet('ec_nt_gun', new Date().toDateString()); }, function () {});
    }
    function show(sel, v) { var e = (box || ban).querySelector(sel); if (e) e.hidden = !v; }
    function paint() {
      if (box) {
        var denied = S.ok && Notification.permission === 'denied';
        $('#ntstate').textContent = mine ? '✅ ' + NT.on : (S.needInstall ? NT.off : (!S.ok ? NT.nosup : (denied ? NT.denied : NT.off)));
        $('#ntstate').className = 'ntstate ' + (mine ? 'okmsg' : 'note' + (denied ? ' warn' : ''));
        show('[data-nt=on]', S.ok && !mine && !denied); show('[data-nt=test]', mine); show('[data-nt=off]', mine);
        $('#ntios').hidden = !S.needInstall;
      }
      if (ban) {
        var later = Number(ntGet(NL) || 0) > Date.now();
        ban.hidden = mine || later || !(S.ok || S.needInstall);
        var direct = S.ok && Notification.permission !== 'denied';
        show('[data-nt=on]', direct); show('[data-nt=how]', !direct);
      }
    }
    function devs() {
      if (box) api('GET', 'me/notify').then(function (r) { $('#ntdev').textContent = r.devices ? NT.devs.replace('%s', r.devices) : NT.none; }).catch(function () {});
    }
    function msg(t) { var m = $('#ntmsg'); if (m) m.textContent = t; else if (t) alert(t); }
    paint();
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-nt]'), a = b && b.dataset.nt;
      if (!b || a === 'how') return;
      if (a === 'later') { ntSet(NL, String(Date.now() + 14 * 864e5)); ban.hidden = true; return; }
      b.disabled = true; msg('');
      var p = a === 'on' ? ntOn().then(function () { mine = true; })
        : a === 'test' ? api('POST', 'me/notify/test', {}).then(function (r) { msg(r.sent ? NT.testOk : NT.testNo); })
        : window.ecPushOff().then(function () { mine = false; ntSet(NK, null); });
      p.catch(function (x) { msg((x && x.message) || NT.err); }).then(function () { b.disabled = false; paint(); if (a !== 'test') devs(); });
    });
  }
  // alerts.js "defer" ile yüklenir; ondan sonra çalış
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ntInit); else ntInit();

  /* ---------- Doğrulama belgesi yükle ---------- */
  $$('.myrow [data-verify]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      if (!inp.files[0]) return;
      var fd = new FormData(); fd.append('doc', inp.files[0]); fd.append('kind', 'tapu');
      var lbl = inp.closest('label'); lbl.classList.add('busy');
      api('POST', 'listings/' + inp.closest('.myrow').dataset.id + '/verify', fd, true)
        .then(function (r) { alert(r.message); lbl.classList.remove('busy'); })
        .catch(function (e) { alert(T.errSave + e.message); lbl.classList.remove('busy'); });
    });
  });

  /* ---------- Doğrulanmış ofis: belge yükle ---------- */
  var ovf = $('#ovfile');
  if (ovf) ovf.addEventListener('change', function () {
    if (!ovf.files[0]) return;
    var fd = new FormData(); fd.append('doc', ovf.files[0]); fd.append('kind', ($('#ovkind') || {}).value || 'ruhsat');
    var lbl = ovf.closest('label'); lbl.classList.add('busy');
    api('POST', 'me/verify-office', fd, true)
      .then(function (r) { lbl.classList.remove('busy'); var bx = $('#dogrulama'); if (bx) bx.insertAdjacentHTML('beforeend', '<p class="note ok">' + r.message + '</p>'); ovf.value = ''; })
      .catch(function (e) { alert(T.errSave + e.message); lbl.classList.remove('busy'); });
  });

  /* ---------- İlan teyidi: "Hâlâ güncel" ---------- */
  $$('.myrow [data-confirm]').forEach(function (b) {
    b.addEventListener('click', function () {
      b.disabled = true;
      api('POST', 'listings/' + b.closest('.myrow').dataset.id + '/confirm', {})
        .then(function () { location.reload(); })
        .catch(function (e) {
          if (e.data && e.data.package) { if (confirm(e.message)) location.href = e.data.panel; b.disabled = false; return; }
          alert(T.errSave + e.message); b.disabled = false;
        });
    });
  });

  /* ---------- Dil sekmeleri (ilan ve proje formu) ---------- */
  $$('.ltabs').forEach(function (tabs) {
    var scope = tabs.parentNode;
    $$('button', tabs).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('button', tabs).forEach(function (x) { x.classList.toggle('on', x === b); });
        $$('.lpane', scope).forEach(function (p) { p.hidden = p.dataset.l !== b.dataset.l; });
      });
    });
  });

  /* =====================================================================
     İLAN SİHİRBAZI
     ===================================================================== */
  var F = $('#lform');
  if (F) (function () {
    var L0 = D.listing || {};
    var id = parseInt(F.dataset.id, 10) || 0;
    var steps = $$('.wstep', F).map(function (s) { return s.dataset.step; });
    var mapCtl = null, photos = L0.photos || [];
    var lmsg = $('#lmsg');
    if (F.mls_only && F.mls_owner_ok) F.mls_only.addEventListener('change', function () { var w = F.mls_owner_ok.closest('.mlsowner'); if (w) w.hidden = !F.mls_only.checked; });

    // Seçenekleri doldur
    Object.keys(D.types).forEach(function (k) { F.ptype.appendChild(opt(k, D.types[k].name)); });
    function fillSub(val) {
      F.subtype.innerHTML = ''; F.subtype.appendChild(opt('', '—'));
      var sub = (D.types[F.ptype.value] || {}).sub || {};
      Object.keys(sub).forEach(function (k) { F.subtype.appendChild(opt(k, sub[k], k === val)); });
    }
    fillCities(F.city, L0.city || '');
    // Mevcut değerler
    var set = function (n, v) { if (F[n] && v !== undefined && v !== null) F[n].value = v; };
    $$('input[name=mode]', F).forEach(function (r) { r.checked = r.value === (L0.mode || 'sale'); });
    set('ptype', L0.ptype || 'konut'); fillSub(L0.subtype);
    set('price', L0.price_raw ? String(L0.price_raw).replace(/\.0+$/, '') : '');
    set('currency', L0.currency || 'GBP');
    ['area_m2', 'rooms', 'baths', 'floor', 'total_floors', 'year_built', 'sea_distance_m', 'payment_plan', 'video_url', 'tour_url', 'lat', 'lng'].forEach(function (k) { set(k, L0[k]); });
    ['furnished', 'vat_paid', 'transformer_paid'].forEach(function (k) { if (L0[k] !== undefined && L0[k] !== null) F[k].value = L0[k] ? '1' : '0'; });
    $$('input[name=deed_type]', F).forEach(function (r) { r.checked = r.value === L0.deed_type; });
    if (F.pc_village) { var P0 = L0.parcel || {}; ['village', 'sheet', 'block', 'parcel'].forEach(function (k) { F['pc_' + k].value = P0[k] || ''; }); }
    // Kiralık koşulları
    $$('input[name=rent_term]', F).forEach(function (r) { r.checked = String(L0.rent_term || '') === r.value; });
    if (L0.deposit_months !== undefined && L0.deposit_months !== null) F.deposit_months.value = String(Math.round(L0.deposit_months));
    if (L0.commission) F.commission.value = L0.commission;
    $$('input[name=min_nights]', F).forEach(function (r) { r.checked = String(L0.min_nights || '') === r.value; });
    if (L0.zoning_ratio) F.zoning_ratio.value = String(L0.zoning_ratio).replace(/\.0$/, '');
    if (L0.floor_permit) F.floor_permit.value = String(L0.floor_permit);
    if (L0.fee_type) F.fee_type.value = L0.fee_type;
    if (L0.fee_amount) F.fee_amount.value = String(L0.fee_amount).replace(/\.0+$/, '');
    if (L0.commission_amount) F.commission_amount.value = String(L0.commission_amount).replace(/\.0+$/, '');
    var owner = D.kind === 'sahibi'; // mülk sahibi ilanında emlak komisyonu yok
    $$('input[name=features]', F).forEach(function (c) { c.checked = (L0.features || []).indexOf(c.value) > -1; });
    ['tr', 'en', 'ru'].forEach(function (l) { var t = (L0.i18n || {})[l] || {}; set('title_' + l, t.title || ''); set('desc_' + l, t.description || ''); });
    fillDistricts(F, F.city.value, L0.district || ''); distInit(F);

    function mode() { var r = $('input[name=mode]:checked', F); return r ? r.value : 'sale'; }
    function syncMode() {
      var sale = mode() === 'sale';
      $$('.sale-only', F).forEach(function (n) { n.hidden = !sale; });
      $$('.req-sale', F).forEach(function (n) { n.hidden = !sale; });
      var rent = mode() === 'rent';
      $$('.rent-only', F).forEach(function (n) { n.hidden = !rent; });
      $$('.com-only', F).forEach(function (n) { n.hidden = owner; });
      $$('.com-fixed', F).forEach(function (n) { n.hidden = owner || F.commission.value !== 'fixed'; });
      var daily = mode() === 'daily';
      $$('.no-daily', F).forEach(function (n) { n.hidden = daily; });
      $$('.daily-only', F).forEach(function (n) { n.hidden = !daily; });
      var land = F.ptype.value === 'arsa';
      var dr = $('input[name=mode][value=daily]', F);
      if (dr) { dr.disabled = land; dr.closest('label').hidden = land; if (land && dr.checked) { $('input[name=mode][value=sale]', F).checked = true; return syncMode(); } } // arsada günlük kiralık yok
      $$('.land-only', F).forEach(function (n) { n.hidden = !land; });
      $$('.no-land', F).forEach(function (n) { n.hidden = land; }); // arsada oda, banyo, eşya, kat, yıl yok
      $$('.land-chip', F).forEach(function (n) { n.hidden = !land && !$('input', n).checked; }); // arsa özellikleri yalnız arsada
      var inc = F.fee_type.querySelector('option[value=included]');
      if (inc) { inc.hidden = inc.disabled = sale; if (sale && F.fee_type.value === 'included') F.fee_type.value = ''; } // satılıkta "kiraya dahil" yok
      $$('.fee-amount', F).forEach(function (n) { n.hidden = daily || F.fee_type.value !== 'amount'; });
      $$('.segbtn', F).forEach(function (l) { l.classList.toggle('on', $('input', l).checked); });
    }
    $$('input[name=mode]', F).forEach(function (r) { r.addEventListener('change', function () { syncMode(); live(); }); });
    F.ptype.addEventListener('change', function () { fillSub(''); syncMode(); });
    F.commission.addEventListener('change', syncMode);
    F.fee_type.addEventListener('change', syncMode);
    $$('input[name=rent_term], input[name=min_nights]', F).forEach(function (r) { r.addEventListener('change', syncMode); });
    F.city.addEventListener('change', function () { fillDistricts(F, F.city.value, ''); if (mapCtl) mapCtl.center(F.city.value); live(); });
    syncMode();

    // Canlı fiyat karşılığı + bölge karşılaştırması
    var cmpTimer = null;
    function live() {
      var p = num(F.price.value), c = F.currency.value, eq = $('#equiv'), cmp = $('#cmp');
      if (!p) { eq.textContent = '—'; cmp.textContent = ''; return; }
      var gbp = p / (D.rates[c] || 1);
      eq.textContent = Object.keys(D.rates).filter(function (k) { return k !== c; }).map(function (k) { return money(gbp, k, k === 'TRY'); }).join(' · ');
      clearTimeout(cmpTimer);
      var area = num(F.area_m2.value);
      if (!F.city.value || !area || F.ptype.value !== 'konut' || mode() === 'daily') { cmp.textContent = ''; return; }
      cmpTimer = setTimeout(function () {
        api('GET', 'index/compare?city=' + F.city.value + '&mode=' + mode() + '&ptype=konut&area_m2=' + area + '&price=' + p + '&currency=' + c)
          .then(function (r) {
            if (r.diff === null || r.diff === undefined) { cmp.textContent = ''; return; }
            var city = D.cities[F.city.value].name, n = Math.abs(Math.round(r.diff)), pct = D.lang === 'tr' ? '%' + n : n + '%';
            var t = Math.abs(r.diff) < 3 ? T.equal : (r.diff < 0 ? T.below : T.above);
            cmp.textContent = t.replace('%c', city).replace('%p', pct);
            cmp.className = 'sub cmpline ' + (r.diff < -3 ? 'below' : r.diff > 3 ? 'above' : '');
          }).catch(function () {});
      }, 400);
    }
    ['price', 'currency', 'area_m2'].forEach(function (n) { F[n].addEventListener('input', live); F[n].addEventListener('change', live); });
    live();

    // Veri topla
    function collect() {
      var i18n = {};
      ['tr', 'en', 'ru'].forEach(function (l) {
        var t = F['title_' + l].value.trim();
        if (t) i18n[l] = { title: t, description: F['desc_' + l].value.trim() };
      });
      var deed = mode() === 'sale' ? $('input[name=deed_type]:checked', F) : null; // tapu sadece satılıkta
      var tri = function (n) { return F[n].value === '' ? null : F[n].value === '1'; };
      return {
        mode: mode(), ptype: F.ptype.value, subtype: F.subtype.value || null,
        price: num(F.price.value), currency: F.currency.value,
        area_m2: num(F.area_m2.value), rooms: F.rooms.value || null, baths: num(F.baths.value),
        city: F.city.value, district: distVal(F), lat: num(F.lat.value), lng: num(F.lng.value),
        deed_type: deed ? deed.value : null, furnished: tri('furnished'),
        vat_paid: mode() === 'sale' ? tri('vat_paid') : null, transformer_paid: mode() === 'sale' ? tri('transformer_paid') : null,
        floor: F.floor.value.trim(), total_floors: num(F.total_floors.value), year_built: num(F.year_built.value), sea_distance_m: num(F.sea_distance_m.value),
        payment_plan: mode() === 'sale' ? F.payment_plan.value.trim() : '',
        rent_term: mode() === 'rent' && $('input[name=rent_term]:checked', F) ? parseInt($('input[name=rent_term]:checked', F).value, 10) : null,
        deposit_months: mode() === 'rent' && F.deposit_months.value !== '' ? parseFloat(F.deposit_months.value) : null,
        commission: mode() === 'rent' && !owner && F.commission.value ? F.commission.value : null,
        commission_amount: mode() === 'rent' && !owner && F.commission.value === 'fixed' ? num(F.commission_amount.value) : null,
        zoning_ratio: F.ptype.value === 'arsa' ? num(F.zoning_ratio.value) : null,
        floor_permit: F.ptype.value === 'arsa' ? num(F.floor_permit.value) : null,
        min_nights: mode() === 'daily' && $('input[name=min_nights]:checked', F) ? parseInt($('input[name=min_nights]:checked', F).value, 10) : null,
        fee_type: mode() !== 'daily' && F.fee_type.value ? F.fee_type.value : null,
        fee_amount: mode() !== 'daily' && F.fee_type.value === 'amount' ? num(F.fee_amount.value) : null,
        features: $$('input[name=features]:checked', F).map(function (c) { return c.value; }),
        video_url: F.video_url.value.trim(), tour_url: F.tour_url.value.trim(),
        parcel: F.pc_village && mode() === 'sale' ? { village: F.pc_village.value.trim(), sheet: F.pc_sheet.value.trim(), block: F.pc_block.value.trim(), parcel: F.pc_parcel.value.trim() } : undefined,
        i18n: i18n, source: 'panel'
      };
    }

    // Adım doğrulama
    function invalid(node) { node.classList.add('bad'); node.focus(); msg(lmsg, T.required, false); return false; }
    function validate(step) {
      $$('.bad', F).forEach(function (n) { n.classList.remove('bad'); });
      if (step === 'basics') {
        if (!num(F.price.value)) return invalid(F.price);
      }
      if (step === 'location' && !F.city.value) return invalid(F.city);
      if (step === 'details' && mode() === 'sale' && !$('input[name=deed_type]:checked', F)) {
        $('.deedbox', F).classList.add('bad'); $('.deedbox', F).scrollIntoView({ behavior: 'smooth', block: 'center' }); msg(lmsg, T.deedRequired, false); return false;
      }
      if (step === 'details' && mode() === 'rent') {
        var rb = $('.rentbox', F);
        if (!$('input[name=rent_term]:checked', F)) { rb.classList.add('bad'); rb.scrollIntoView({ behavior: 'smooth', block: 'center' }); msg(lmsg, T.rentTermRequired, false); return false; }
        if (F.deposit_months.value === '') return invalid(F.deposit_months);
        if (!owner && !F.commission.value) return invalid(F.commission);
        if (!owner && F.commission.value === 'fixed' && !num(F.commission_amount.value)) return invalid(F.commission_amount);
      }
      if (step === 'details' && mode() === 'daily' && !$('input[name=min_nights]:checked', F)) {
        var sb = $('.staybox', F); sb.classList.add('bad'); sb.scrollIntoView({ behavior: 'smooth', block: 'center' }); msg(lmsg, T.minStayRequired, false); return false;
      }
      if (step === 'details' && mode() !== 'daily') {
        if (F.fee_type.value === 'amount' && !num(F.fee_amount.value)) return invalid(F.fee_amount);
      }
      if (step === 'text' && !F.title_tr.value.trim() && !F.title_en.value.trim() && !F.title_ru.value.trim()) return invalid(F.title_tr);
      msg(lmsg, '', true);
      return true;
    }

    // Kaydet (yeni → POST, var → PATCH)
    // Benzer / kopya ilan uyarısı (fotoğraf ve açıklama karşılaştırması sunucuda)
    function checkDup() {
      if (!id) return;
      api('GET', 'listings/' + id + '/duplicates').then(function (r) {
        var w = $('#dupwarn'); if (!w) return;
        if (!r.items || !r.items.length) { w.hidden = true; return; }
        w.innerHTML = ''; w.appendChild(document.createTextNode('⚠️ ' + r.message + ' '));
        r.items.slice(0, 3).forEach(function (d) { var a = document.createElement('a'); a.href = d.url; a.target = '_blank'; a.textContent = '#' + d.id + ' ↗'; w.appendChild(a); w.appendChild(document.createTextNode(' ')); });
        w.hidden = false;
      }).catch(function () {});
    }
    function save(status) {
      var body = collect();
      if (status) body.status = status;
      if (F.mls_only && !F.mls_only.disabled) { body.mls_only = F.mls_only.checked ? 1 : 0; if (F.mls_owner_ok) body.mls_owner_ok = F.mls_owner_ok.checked ? 1 : 0; } // yalnız ofisler arası havuzda + mal sahibi izni
      var req = id ? api('PATCH', 'listings/' + id, body) : api('POST', 'listings', Object.assign(body, { status: status || 'draft' }));
      return req.then(function (r) {
        setTimeout(checkDup, 300);
        id = r.id; F.dataset.id = id;
        if (history.replaceState) history.replaceState(null, '', D.panel + (D.panel.indexOf('?') > -1 ? '&' : '?') + 'bolum=ilan&id=' + id);
        return r;
      }).catch(function (e) {
        if (e.data && e.data.package) {
          if (e.data.id && !id) { id = e.data.id; F.dataset.id = id; }
          pkgMsg(lmsg, e);
          throw e;
        }
        var f = (e.data && e.data.fields) ? ' (' + Object.keys(e.data.fields).join(', ') + ')' : '';
        msg(lmsg, T.errSave + e.message + f, false);
        throw e;
      });
    }

    /* Video: bağlantı ya da dosya. Dosya ilanın klasörüne yüklenir, adresi video_url alanına yazılır. */
    var vf = $('#vidfile'), vdel = $('#viddel'), vmsg = $('#vidmsg'), vprog = $('#vidprog');
    var isLocalVid = function (u) { return /\/ilan-foto\/\d+\/video-[a-z0-9]+\.(mp4|webm|mov)$/i.test(u || ''); };
    if (vdel) vdel.hidden = !isLocalVid(F.video_url.value);
    if (vf) vf.addEventListener('change', function () {
      var file = vf.files[0]; vf.value = '';
      if (!file) return;
      if (T.videoMax && file.size > T.videoMax) { msg(vmsg, T.videoBig, false); return; }
      if (!id && !canDraft()) { qVideo = file; msg(vmsg, '🎬 ' + file.name + ' · ' + qnoteText(), true); return; }
      ensureId().then(function () { return upVideo(file); });
    });
    function upVideo(file) {
      return new Promise(function (done) {
        var fd = new FormData(); fd.append('video', file);
        var x = new XMLHttpRequest();
        x.open('POST', D.api + 'listings/' + id + '/video?lang=' + D.lang);
        x.setRequestHeader('X-WP-Nonce', D.nonce);
        vprog.hidden = false; vprog.value = 0; msg(vmsg, T.uploading, true);
        x.upload.onprogress = function (e) { if (e.lengthComputable) vprog.value = Math.round(e.loaded / e.total * 100); };
        x.onload = function () {
          vprog.hidden = true;
          var j = {}; try { j = JSON.parse(x.responseText); } catch (er) {}
          if (x.status >= 200 && x.status < 300 && j.url) { F.video_url.value = j.url; vdel.hidden = false; msg(vmsg, T.videoDone, true); }
          else msg(vmsg, (j.message || ('HTTP ' + x.status)), false);
          done();
        };
        x.onerror = function () { vprog.hidden = true; msg(vmsg, T.errSave, false); done(); };
        x.send(fd);
      });
    }
    if (vdel) vdel.addEventListener('click', function () {
      if (!id) { F.video_url.value = ''; vdel.hidden = true; return; }
      api('DELETE', 'listings/' + id + '/video').then(function () { F.video_url.value = ''; vdel.hidden = true; msg(vmsg, T.saved + ' ✓', true); });
    });

    // 1.49: tek sayfa form — tüm bölümler açık; harita hemen kurulur
    mapCtl = initMap(F, F.city.value);
    function validateAll() {
      for (var s = 0; s < steps.length; s++) {
        if (!validate(steps[s])) { var bad = $('.bad', F); if (bad) bad.scrollIntoView({ behavior: 'smooth', block: 'center' }); return false; }
      }
      return true;
    }
    // Fotoğraf/360°/video yüklemeden önce ilan yoksa taslak olarak oluştur (dosyalar ilana bağlanır)
    // Sunucu taslak için fiyat, şehir ve başlık ister: bunlar yoksa seçilen dosyalar ekranda bekletilir, kayıtta yüklenir
    var drafting = null, qPhotos = [], qPanos = [], qVideo = null;
    function canDraft() { return !!(num(F.price.value) && F.city.value && (F.title_tr.value.trim() || F.title_en.value.trim() || F.title_ru.value.trim())); }
    function qnoteText() { var q = $('#qnote'); return q ? q.textContent : ''; }
    function ensureId() {
      if (id) return Promise.resolve();
      if (!drafting) drafting = save('draft').finally(function () { drafting = null; });
      return drafting;
    }
    function hasQueue() { return qPhotos.length || qPanos.length || qVideo; }
    function flush() {
      var ph = qPhotos, pn = qPanos, vd = qVideo; qPhotos = []; qPanos = []; qVideo = null;
      renderPhotos(); renderPanos();
      return (ph.length ? upload(ph) : Promise.resolve())
        .then(function () { return pn.length ? uploadPanos(pn) : null; })
        .then(function () { return vd ? upVideo(vd) : null; });
    }
    $('#wdraft').addEventListener('click', function () {
      if (!validate('basics') || !validate('location') || !validate('text')) { var bad = $('.bad', F); if (bad) bad.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
      save('draft').then(flush).then(function () { msg(lmsg, T.saved + ' ✓', true); });
    });
    function applyPromos() {
      var ks = $$('input[name=promo]:checked', F).map(function (c) { return c.value; });
      var errs = [];
      return ks.reduce(function (pr, k) {
        return pr.then(function () { return api('POST', 'listings/' + id + '/promote', { kind: k }).catch(function (e) { errs.push(e.message); }); });
      }, Promise.resolve()).then(function () { return errs; });
    }
    $('#wpublish').addEventListener('click', function () {
      if (!validateAll()) return;
      var b = this; b.disabled = true;
      (hasQueue() ? save('draft').then(flush) : Promise.resolve()).then(function () { return save('published'); }).then(function (r) {
        var done = function (errs) {
          var t = r.status === 'published' ? T.liveAfter : r.status === 'mls' ? T.mlsAfter : T.pendingAfter;
          if (errs && errs.length) t += ' · ' + errs.join(' · ');
          msg(lmsg, t, !(errs && errs.length));
          setTimeout(function () { location.href = D.panel + (D.panel.indexOf('?') > -1 ? '&' : '?') + 'bolum=ilanlar'; }, errs && errs.length ? 4000 : 1400);
        };
        if (r.status === 'published') applyPromos().then(done); else done([]);
      }).catch(function () { b.disabled = false; });
    });

    // Fotoğraflar
    var list = $('#photos');
    function renderPhotos() {
      list.innerHTML = '';
      photos.forEach(function (p, i) {
        var li = document.createElement('li');
        li.draggable = true; li.dataset.id = p.id;
        li.innerHTML = '<img src="' + p.small + '" alt="">' + (i === 0 ? '<span class="covertag">' + T.cover + '</span>' : '') +
          '<div class="pbtns"><button type="button" data-a="left" aria-label="◀">◀</button><button type="button" data-a="cover" aria-label="★">★</button><button type="button" data-a="right" aria-label="▶">▶</button><button type="button" data-a="del" aria-label="✕">✕</button></div>';
        list.appendChild(li);
      });
      qPhotos.forEach(function (f, k) {
        var li = document.createElement('li'); li.className = 'queued';
        var im = document.createElement('img'); im.src = URL.createObjectURL(f); im.alt = ''; li.appendChild(im);
        if (!photos.length && k === 0) { var c = document.createElement('span'); c.className = 'covertag'; c.textContent = T.cover; li.appendChild(c); }
        var x = document.createElement('div'); x.className = 'pbtns'; x.innerHTML = '<button type="button" data-q="' + k + '" aria-label="✕">✕</button>'; li.appendChild(x);
        list.appendChild(li);
      });
      var qn = $('#qnote'); if (qn) qn.hidden = !hasQueue();
      renderQuick();
    }
    // Fotoğraf iletileri hem formun altında hem telefondaki üst kartta görünür
    function fmsg(t, ok) { msg(lmsg, t, ok); msg($('#fhmsg'), t, ok); }
    function renderQuick() {
      var n = photos.length + qPhotos.length, k = $('#fhkucuk');
      if (!k) return;
      $('#fhsay').textContent = n; $('#fhsay').hidden = $('#fhgit').hidden = k.hidden = !n;
      k.innerHTML = '';
      $$('#photos li > img').forEach(function (im) { var li = document.createElement('li'), c = document.createElement('img'); c.src = im.src; c.alt = ''; li.appendChild(c); k.appendChild(li); });
    }
    function saveOrder() { return api('PUT', 'listings/' + id + '/photos/order', { order: photos.map(function (p) { return p.id; }) }); }
    list.addEventListener('click', function (e) {
      var qb = e.target.closest('button[data-q]');
      if (qb) { qPhotos.splice(+qb.dataset.q, 1); renderPhotos(); return; }
      var b = e.target.closest('button[data-a]'); if (!b) return;
      var li = b.closest('li'), i = photos.findIndex(function (p) { return String(p.id) === li.dataset.id; });
      var a = b.dataset.a;
      if (a === 'del') {
        if (!confirm(T.confirm)) return;
        api('DELETE', 'listings/' + id + '/photos/' + photos[i].id).then(function () { photos.splice(i, 1); renderPhotos(); });
        return;
      }
      var j = a === 'left' ? i - 1 : a === 'right' ? i + 1 : 0;
      if (j < 0 || j >= photos.length || j === i) return;
      var p = photos.splice(i, 1)[0]; photos.splice(j, 0, p); renderPhotos(); saveOrder();
    });
    var dragId = null;
    list.addEventListener('dragstart', function (e) { var li = e.target.closest('li'); dragId = li && li.dataset.id; });
    list.addEventListener('dragover', function (e) { e.preventDefault(); });
    list.addEventListener('drop', function (e) {
      e.preventDefault();
      var li = e.target.closest('li'); if (!li || !dragId || li.dataset.id === dragId) return;
      var from = photos.findIndex(function (p) { return String(p.id) === dragId; }), to = photos.findIndex(function (p) { return String(p.id) === li.dataset.id; });
      var p = photos.splice(from, 1)[0]; photos.splice(to, 0, p); renderPhotos(); saveOrder();
    });
    // 360° fotoğraflar
    var panos = (L0.panos || []).slice(), plist = $('#panolist');
    function renderPanos() {
      if (!plist) return;
      plist.innerHTML = '';
      panos.forEach(function (p, i) {
        var li = document.createElement('li'); li.dataset.id = p.id;
        li.innerHTML = '<img src="' + p.thumb + '" alt=""><input value="" maxlength="60" placeholder="' + T.panoRoom.replace('%s', i + 1) + '"><button type="button" class="ghost sm" data-pa="del" aria-label="✕">✕</button>';
        $('input', li).value = p.title || '';
        $('input', li).addEventListener('change', function (e) { api('PATCH', 'listings/' + id + '/panos/' + p.id, { title: e.target.value }); p.title = e.target.value; });
        $('button', li).addEventListener('click', function () { if (!confirm(T.confirm)) return; api('DELETE', 'listings/' + id + '/panos/' + p.id).then(function () { panos.splice(panos.indexOf(p), 1); renderPanos(); }); });
        plist.appendChild(li);
      });
      qPanos.forEach(function (f, k) {
        var li = document.createElement('li'); li.className = 'queued';
        var im = document.createElement('img'); im.src = URL.createObjectURL(f); im.alt = ''; li.appendChild(im);
        var bt = document.createElement('button'); bt.type = 'button'; bt.className = 'ghost sm'; bt.textContent = '✕';
        bt.addEventListener('click', function () { qPanos.splice(k, 1); renderPanos(); }); li.appendChild(bt);
        plist.appendChild(li);
      });
      var qn = $('#qnote'); if (qn) qn.hidden = !hasQueue();
    }
    function isPano(file) {
      return new Promise(function (res) {
        var u = URL.createObjectURL(file), im = new Image();
        im.onload = function () { URL.revokeObjectURL(u); res(Math.abs(im.naturalWidth / im.naturalHeight - 2) < 0.06 && im.naturalWidth >= 1600); };
        im.onerror = function () { URL.revokeObjectURL(u); res(false); };
        im.src = u;
      });
    }
    function uploadPanos(files) {
      files = Array.prototype.slice.call(files).filter(function (f) { return /^image\/(jpeg|png|webp)$/.test(f.type); });
      if (!files.length) return Promise.resolve();
      if (!id && !canDraft()) { qPanos = qPanos.concat(files); renderPanos(); return Promise.resolve(); }
      if (!id) return ensureId().then(function () { return uploadPanos(files); });
      var i = 0;
      return new Promise(function (done) {
        (function nextPano() {
          if (i >= files.length) { msg(lmsg, T.saved + ' ✓', true); done(); return; }
          msg(lmsg, '🌐 ' + T.uploading + ' ' + (i + 1) + '/' + files.length, true);
          var fd = new FormData(); fd.append('pano', files[i++]);
          api('POST', 'listings/' + id + '/panos', fd, true)
            .then(function (p) { panos.push(p); renderPanos(); nextPano(); })
            .catch(function (e) { msg(lmsg, e.message, false); nextPano(); });
        })();
      });
    }
    var pf = $('#panofiles'); if (pf) pf.addEventListener('change', function () { uploadPanos(pf.files); pf.value = ''; });
    renderPanos();

    function upload(files) {
      var all = files.length;
      files = Array.prototype.slice.call(files).filter(function (f) { return /^image\/(jpeg|png|webp)$/.test(f.type) || (!f.type && /\.(jpe?g|png|webp)$/i.test(f.name)); });
      if (files.length < all) fmsg(T.photoTypes, false);
      if (!files.length) return Promise.resolve();
      if (!id && !canDraft()) { qPhotos = qPhotos.concat(files); renderPhotos(); if (files.length === all) msg($('#fhmsg'), qnoteText(), true); return Promise.resolve(); }
      if (!id) return ensureId().then(function () { return upload(files); }).catch(function () {});
      // 2:1 oranlı (360°) fotoğrafları normal galeriye değil 360° bölümüne gönder
      return Promise.all(files.map(isPano)).then(function (flags) {
        var pn = files.filter(function (f, k) { return flags[k]; });
        var normal = files.filter(function (f, k) { return !flags[k]; });
        return (pn.length ? uploadPanos(pn) : Promise.resolve()).then(function () { if (normal.length) return uploadNormal(normal); });
      });
    }
    function uploadNormal(files) {
      var i = 0, done;
      var pr = new Promise(function (r) { done = r; });
      (function nextFile() {
        if (i >= files.length) { fmsg( T.saved + ' ✓', true); checkDup(); done(); return; }
        fmsg( T.uploading + ' ' + (i + 1) + '/' + files.length, true);
        var fd = new FormData(); fd.append('photos[]', files[i++]);
        api('POST', 'listings/' + id + '/photos', fd, true)
          .then(function (r) { (r.added || []).forEach(function (p) { photos.push(p); }); renderPhotos(); nextFile(); })
          .catch(function (e) { fmsg( T.errSave + e.message, false); nextFile(); });
      })();
      return pr;
    }
    // Dosyalar kutu boşaltılmadan önce diziye alınır (canlı FileList boşalınca bazı telefonlarda kayboluyor)
    function pick() { var l = Array.prototype.slice.call(this.files); this.value = ''; upload(l); }
    $('#photofiles').addEventListener('change', pick);
    $$('.photocam').forEach(function (c) { c.addEventListener('change', pick); });
    var drop = $('#drop');
    ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { if (e.dataTransfer && e.dataTransfer.types.indexOf('Files') > -1) { e.preventDefault(); drop.classList.add('over'); } }); });
    ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function () { drop.classList.remove('over'); }); });
    drop.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) { e.preventDefault(); upload(e.dataTransfer.files); } });

    if (id) { renderPhotos(); checkDup(); }
  })();

  /* =====================================================================
     PROJE FORMU
     ===================================================================== */
  var P = $('#pform');
  if (P) (function () {
    var P0 = D.project || {};
    var id = parseInt(P.dataset.id, 10) || 0;
    var pmsg = $('#pmsg');
    var media = P0.media || { photo: [], plan: [], brochure: [] };
    fillCities(P.city, P0.city || '');
    fillDistricts(P, P.city.value, P0.district || ''); distInit(P);
    P.city.addEventListener('change', function () { fillDistricts(P, P.city.value, ''); if (mapCtl) mapCtl.center(P.city.value); });
    var set = function (n, v) { if (P[n] && v !== undefined && v !== null) P[n].value = v; };
    ['name', 'developer', 'units', 'project_type', 'build_status', 'land_m2', 'price_min_gbp', 'price_max_gbp', 'payment_plan', 'down_payment_pct', 'installments', 'key_pct', 'post_months', 'dev_since', 'dev_delivered', 'permit_no', 'progress', 'video_url', 'lat', 'lng'].forEach(function (k) { set(k, P0[k]); });
    if (P.interest_free) P.interest_free.checked = !!P0.interest_free;
    (P0.nearby || []).forEach(function (n) { var i = $('[data-near="' + n.k + '"]', P); if (i) i.value = n.km; });
    if (P0.delivery_date) set('delivery_date', P0.delivery_date.slice(0, 7));
    ['tr', 'en', 'ru', 'de', 'ar'].forEach(function (l) { set('desc_' + l, (P0.desc || {})[l] || ''); });
    $$('input[name=amenities]', P).forEach(function (c) { c.checked = (P0.amenities || []).indexOf(c.value) > -1; });
    var mapCtl = initMap(P, P.city.value);

    // Daire tipleri tablosu
    var tbody = $('#units tbody');
    function addRow(u) {
      u = u || {};
      var tr = document.createElement('tr');
      tr.innerHTML = '<td><input data-k="type" placeholder="2+1"></td><td class="m2"><input data-k="m2_min" inputmode="numeric" placeholder="85"> – <input data-k="m2_max" inputmode="numeric" placeholder="105"></td><td><input data-k="price_from_gbp" inputmode="numeric" placeholder="120000"></td><td><input data-k="available" inputmode="numeric" placeholder="5"></td><td><button type="button" class="ghost sm" aria-label="✕">✕</button></td>';
      $$('input', tr).forEach(function (i) { if (u[i.dataset.k] !== undefined && u[i.dataset.k] !== null) i.value = u[i.dataset.k]; });
      $('button', tr).addEventListener('click', function () { tr.remove(); calc(); });
      $$('input', tr).forEach(function (i) { i.addEventListener('input', calc); });
      tbody.appendChild(tr);
    }
    (P0.unit_types && P0.unit_types.length ? P0.unit_types : [{}]).forEach(addRow);
    $('#addunit').addEventListener('click', function () { addRow(); });
    function units() {
      return $$('tr', tbody).map(function (tr) {
        var o = {}; $$('input', tr).forEach(function (i) { o[i.dataset.k] = i.dataset.k === 'type' ? i.value.trim() : num(i.value); }); return o;
      }).filter(function (u) { return u.type; });
    }

    // Daire stok tablosu (blok, kat, no, tip, m², fiyat, durum) + Excel'den yapıştırma
    var stbl = $('#stock'), sbody = $('#stock tbody'), stNames = JSON.parse(stbl.dataset.st || '{}');
    function addStock(u) {
      u = u || {};
      var tr = document.createElement('tr'), opts = '';
      Object.keys(stNames).forEach(function (k) { opts += '<option value="' + k + '">' + stNames[k] + '</option>'; });
      tr.innerHTML = '<td><input data-k="b" placeholder="A"></td><td><input data-k="f" placeholder="2"></td><td><input data-k="no" placeholder="A-5"></td><td><input data-k="type" placeholder="2+1"></td><td><input data-k="m2" inputmode="numeric" placeholder="95"></td><td><input data-k="price" inputmode="numeric" placeholder="135000"></td><td><select data-k="st">' + opts + '</select></td><td><button type="button" class="ghost sm" aria-label="✕">✕</button></td>';
      $$('[data-k]', tr).forEach(function (i) { var v = u[i.dataset.k]; if (v !== undefined && v !== null && v !== '') i.value = v; });
      $('button', tr).addEventListener('click', function () { tr.remove(); });
      sbody.appendChild(tr);
    }
    (P0.stock || []).forEach(addStock);
    $('#addstock').addEventListener('click', function () { addStock(); });
    function stockRows() {
      return $$('tr', sbody).map(function (tr) {
        var o = {}; $$('[data-k]', tr).forEach(function (i) { o[i.dataset.k] = (i.dataset.k === 'm2' || i.dataset.k === 'price') ? num(i.value) : i.value.trim(); }); return o;
      }).filter(function (u) { return u.no || u.type; });
    }
    var stWord = function (w) {
      w = (w || '').toLowerCase();
      if (/sat[ıi]ld|sold|прод(ан|а)но|verkauft|مباع/.test(w)) return 'sold';
      if (/ops|rezerv|reserv|брон|محجوز|kapora/.test(w)) return 'reserved';
      return 'avail';
    };
    $('#stockpastego').addEventListener('click', function () {
      var n = 0;
      $('#stockpaste').value.split(/\r?\n/).forEach(function (line) {
        if (!line.trim()) return;
        var c = line.split(/\t|;/).map(function (x) { return x.trim(); });
        if (c.length < 3 || /^blok|^block/i.test(c[0])) return; // başlık satırı
        var price = (c[5] || '').replace(/[^\d]/g, '');
        addStock({ b: c[0], f: c[1], no: c[2], type: c[3] || '', m2: (c[4] || '').replace(/[^\d]/g, ''), price: price, st: stWord(c[6]) }); n++;
      });
      $('#stockpaste').value = '';
      $('#stockpastemsg').textContent = (T.stockAdded || '%s').replace('%s', n);
    });

    // İnşaat günlüğü
    var ulist = $('#updlist');
    function addUpd(u) {
      u = u || {};
      var row = document.createElement('div'); row.className = 'updrow';
      row.innerHTML = '<label>' + ulist.dataset.month + '<input type="month" data-k="d"></label><label>%<input data-k="pct" inputmode="numeric" placeholder="40"></label>'
        + '<label class="wide">TR<input data-k="tr" maxlength="400" placeholder="' + ulist.dataset.ph + '"></label><label class="wide">EN<input data-k="en" maxlength="400"></label><label class="wide">RU<input data-k="ru" maxlength="400"></label><button type="button" class="ghost sm" aria-label="✕">✕</button>';
      $$('[data-k]', row).forEach(function (i) { var v = u[i.dataset.k]; if (v !== undefined && v !== null) i.value = v; });
      $('button', row).addEventListener('click', function () { row.remove(); });
      ulist.appendChild(row);
    }
    (P0.updates || []).forEach(addUpd);
    $('#addupd').addEventListener('click', function () { var d = new Date(); addUpd({ d: d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) }); });
    function updRows() {
      return $$('.updrow', ulist).map(function (r) { var o = {}; $$('[data-k]', r).forEach(function (i) { o[i.dataset.k] = i.dataset.k === 'pct' ? num(i.value) : i.value.trim(); }); return o; }).filter(function (u) { return u.d; });
    }

    // Taksit hesabı ve ilerleme
    function calc() {
      var down = num(P.down_payment_pct.value), n = num(P.installments.value);
      var prices = units().map(function (u) { return u.price_from_gbp; }).filter(Boolean);
      var price = prices.length ? Math.min.apply(null, prices) : num(P.price_min_gbp.value);
      var out = $('#calc');
      if (!price || down === null || !n) { out.textContent = ''; return; }
      out.textContent = T.calc.replace('%1', money(price, 'GBP')).replace('%2', money(price * down / 100, 'GBP')).replace('%3', money(price * (100 - down) / 100 / n, 'GBP'));
    }
    ['down_payment_pct', 'installments', 'price_min_gbp'].forEach(function (k) { P[k].addEventListener('input', calc); });
    calc();
    var pv = $('#progv'); function prog() { pv.textContent = P.progress.value + '%'; } P.progress.addEventListener('input', prog); prog();

    function collect() {
      var d = {
        name: P.name.value.trim(), developer: P.developer.value.trim(), city: P.city.value, district: distVal(P),
        delivery_date: P.delivery_date.value, units: num(P.units.value), project_type: P.project_type.value, build_status: P.build_status.value, land_m2: num(P.land_m2.value), price_min_gbp: num(P.price_min_gbp.value), price_max_gbp: num(P.price_max_gbp.value),
        payment_plan: P.payment_plan.value.trim(), down_payment_pct: num(P.down_payment_pct.value), installments: num(P.installments.value),
        progress: num(P.progress.value), video_url: P.video_url.value.trim(), lat: num(P.lat.value), lng: num(P.lng.value),
        amenities: $$('input[name=amenities]:checked', P).map(function (c) { return c.value; }), unit_types: units(),
        key_pct: num(P.key_pct.value), post_months: num(P.post_months.value), interest_free: P.interest_free.checked ? 1 : 0,
        dev_since: num(P.dev_since.value), dev_delivered: num(P.dev_delivered.value), permit_no: P.permit_no.value.trim(),
        stock: stockRows(), updates: updRows(),
        nearby: $$('[data-near]', P).map(function (i) { return { k: i.dataset.near, km: num(i.value.replace(',', '.')) }; }).filter(function (x) { return x.km !== null; })
      };
      ['tr', 'en', 'ru', 'de', 'ar'].forEach(function (l) { d['desc_' + l] = P['desc_' + l].value.trim(); });
      return d;
    }
    // 1.49: dosyalar kayıttan önce de seçilebilir; ilk kayıtta yüklenir (yayınla seçilirse önce taslak + yükleme, sonra yayın)
    var pq = { cover: [], photo: [], plan: [], brochure: [] };
    function pqHas() { return pq.cover.length || pq.photo.length || pq.plan.length || pq.brochure.length; }
    function saveP(status) {
      var d = collect(); d.status = status;
      return (id ? api('PATCH', 'projects/' + id, d) : api('POST', 'projects', d)).then(function (r) {
        id = r.id; P.dataset.id = id;
        if (history.replaceState) history.replaceState(null, '', D.panel + (D.panel.indexOf('?') > -1 ? '&' : '?') + 'bolum=proje&id=' + id);
        return r;
      }).catch(function (e) {
        if (e.data && e.data.id && !id) {
          id = e.data.id; P.dataset.id = id;
          if (history.replaceState) history.replaceState(null, '', D.panel + (D.panel.indexOf('?') > -1 ? '&' : '?') + 'bolum=proje&id=' + id);
        }
        throw e;
      });
    }
    function flushP() {
      var q = pq; pq = { cover: [], photo: [], plan: [], brochure: [] };
      return ['cover', 'photo', 'plan', 'brochure'].reduce(function (pr, k) {
        return pr.then(function () { return q[k].length ? uploadKind(k, q[k]) : null; });
      }, Promise.resolve());
    }
    $$('[data-save]', P).forEach(function (b) {
      b.addEventListener('click', function () {
        if (!P.name.value.trim()) { P.name.classList.add('bad'); P.name.focus(); msg(pmsg, T.required, false); return; }
        if (!P.city.value) { P.city.classList.add('bad'); P.city.focus(); msg(pmsg, T.required, false); return; }
        var st = b.dataset.save;
        b.disabled = true;
        var pre = pqHas() ? saveP('draft').then(flushP) : Promise.resolve();
        pre.then(function () { return saveP(st); }).then(function (r) {
          msg(pmsg, (r.status === 'pending' ? T.pPendingAfter : r.status === 'published' ? T.pLiveAfter : T.saved) + ' ✓', true);
          showMedia();
        }).catch(function (e) {
          showMedia();
          if (!pkgMsg(pmsg, e)) msg(pmsg, T.errSave + e.message, false);
        }).finally(function () { b.disabled = false; });
      });
    });

    // Medya
    function qItem(f, k, list) {
      var li = document.createElement('li'); li.className = 'queued';
      if (k === 'brochure') { li.appendChild(document.createTextNode('📄 ' + f.name + ' ')); }
      else { var im = document.createElement('img'); im.src = URL.createObjectURL(f); im.alt = ''; li.appendChild(im); }
      var x = document.createElement('button'); x.type = 'button'; x.className = k === 'brochure' ? 'ghost sm' : ''; x.textContent = '✕';
      x.addEventListener('click', function () { pq[k].splice(pq[k].indexOf(f), 1); showMedia(); });
      if (k === 'brochure') li.appendChild(x); else { var w = document.createElement('div'); w.className = 'pbtns'; w.appendChild(x); li.appendChild(w); }
      list.appendChild(li);
    }
    function showMedia() {
      var wait = $('#pmedia-wait'); if (wait) wait.hidden = !pqHas();
      $('#pmedia-body').hidden = false;
      var cov = $('#coverprev');
      cov.innerHTML = pq.cover.length ? '' : (P0.cover ? '<img src="' + P0.cover.small + '" alt="">' : '');
      if (pq.cover.length) { var ci = document.createElement('img'); ci.src = URL.createObjectURL(pq.cover[0]); ci.alt = ''; cov.appendChild(ci); }
      ['photo', 'plan'].forEach(function (k) {
        var ul = $('[data-list=' + k + ']', P); ul.innerHTML = '';
        (media[k] || []).forEach(function (m) {
          var li = document.createElement('li'); li.innerHTML = '<img src="' + m.small + '" alt=""><div class="pbtns"><button type="button" aria-label="✕">✕</button></div>';
          $('button', li).addEventListener('click', function () { if (confirm(T.confirm)) api('DELETE', 'projects/' + id + '/media/' + m.id).then(function () { media[k] = media[k].filter(function (x) { return x.id !== m.id; }); showMedia(); }); });
          ul.appendChild(li);
        });
        pq[k].forEach(function (f) { qItem(f, k, ul); });
      });
      var fl = $('[data-list=brochure]', P); fl.innerHTML = '';
      (media.brochure || []).forEach(function (m) {
        var li = document.createElement('li'); var a = document.createElement('a'); a.href = m.url; a.target = '_blank'; a.textContent = '📄 ' + (m.title || 'PDF'); li.appendChild(a);
        var x = document.createElement('button'); x.type = 'button'; x.className = 'ghost sm'; x.textContent = '✕';
        x.addEventListener('click', function () { if (confirm(T.confirm)) api('DELETE', 'projects/' + id + '/media/' + m.id).then(function () { media.brochure = media.brochure.filter(function (y) { return y.id !== m.id; }); showMedia(); }); });
        li.appendChild(x); fl.appendChild(li);
      });
      pq.brochure.forEach(function (f) { qItem(f, 'brochure', fl); });
    }
    function uploadKind(kind, files) {
      var i = 0;
      return new Promise(function (done) {
        (function nextFile() {
          if (i >= files.length) { msg(pmsg, T.saved + ' ✓', true); showMedia(); done(); return; }
          msg(pmsg, T.uploading + ' ' + (i + 1) + '/' + files.length, true);
          var fd = new FormData();
          var f = files[i++];
          if (kind === 'cover') {
            fd.append('cover', f);
            api('POST', 'projects/' + id + '/cover', fd, true).then(function (r) { P0.cover = r.cover; nextFile(); }).catch(function (e) { msg(pmsg, T.errSave + e.message, false); nextFile(); });
          } else {
            fd.append('file', f); fd.append('kind', kind); fd.append('title', f.name.replace(/\.[a-z]+$/i, ''));
            api('POST', 'projects/' + id + '/media', fd, true).then(function (r) { (media[kind] = media[kind] || []).push(r); nextFile(); }).catch(function (e) { msg(pmsg, T.errSave + e.message, false); nextFile(); });
          }
        })();
      });
    }
    $$('#pmedia input[type=file]').forEach(function (inp) {
      inp.addEventListener('change', function () {
        var files = Array.prototype.slice.call(inp.files), kind = inp.dataset.kind;
        inp.value = '';
        if (!files.length) return;
        if (!id) { pq[kind] = kind === 'cover' ? files.slice(0, 1) : pq[kind].concat(files); showMedia(); return; }
        uploadKind(kind, files);
      });
    });
    showMedia();
  })();

  /* =====================================================================
     PROFİL
     ===================================================================== */
  var PF = $('#profileform');
  if (PF) {
    PF.addEventListener('submit', function (e) {
      e.preventDefault();
      var d = { socials: {} };
      $$('input,select,textarea', PF).forEach(function (i) {
        if (!i.name || i.type === 'file') return;
        var m = i.name.match(/^socials\[(\w+)\]$/);
        if (m) d.socials[m[1]] = i.value.trim(); else d[i.name] = i.value.trim();
      });
      var b = $('button[type=submit]', PF); b.disabled = true;
      api('PATCH', 'me', d).then(function (r) { if (r.slug) PF.slug.value = r.slug; msg($('.formmsg', PF), T.saved + ' ✓', true); })
        .catch(function (er) { msg($('.formmsg', PF), T.errSave + er.message, false); }).finally(function () { b.disabled = false; });
    });
    $('#logofile').addEventListener('change', function () {
      if (!this.files[0]) return;
      var fd = new FormData(); fd.append('logo', this.files[0]);
      msg($('.formmsg', PF), T.uploading, true);
      api('POST', 'me/logo', fd, true).then(function (r) { $('#logoprev').innerHTML = '<img src="' + r.logo.small + '" alt="">'; msg($('.formmsg', PF), T.saved + ' ✓', true); })
        .catch(function (er) { msg($('.formmsg', PF), T.errSave + er.message, false); });
      this.value = '';
    });
  }

  /* =====================================================================
     TELEGRAM
     ===================================================================== */
  var TG = $('#tgbox');
  if (TG) {
    $$('input[name=telegram_opt_in]', TG).forEach(function (r) {
      r.addEventListener('change', function () {
        $('#tgmore').hidden = r.value !== '1';
        api('PATCH', 'me', { telegram_opt_in: r.value === '1' ? 1 : 0 }).then(function () { msg($('.formmsg', TG), T.saved + ' ✓', true); })
          .catch(function (er) { msg($('.formmsg', TG), T.errSave + er.message, false); });
      });
    });
    var c = $('#tgconnect') || $('#tgrelink');
    if (c) c.addEventListener('click', function () {
      api('POST', 'me/telegram-code').then(function (r) {
        var out = $('#tgout');
        if (r.link) { out.innerHTML = ''; var a = document.createElement('a'); a.href = r.link; a.target = '_blank'; a.rel = 'noopener'; a.className = 'btn'; a.textContent = '✈ t.me/' + TG.dataset.bot; out.appendChild(a); var s = document.createElement('p'); s.textContent = T.tgHint; out.appendChild(s); window.open(r.link, '_blank'); }
        else out.textContent = T.tgSoon;
      });
    });
  }

  /* Talepler: durum değiştir */
  $$('[data-lead-st]').forEach(function (b) {
    b.addEventListener('click', function () {
      var row = b.closest('[data-lead]'); b.disabled = true;
      api('PATCH', 'me/leads/' + row.dataset.lead, { status: b.dataset.leadSt })
        .then(function () { if (b.dataset.leadSt === 'spam') row.remove(); else location.reload(); })
        .catch(function (e) { alert(T.errSave + e.message); b.disabled = false; });
    });
  });

  /* Sosyal medya ayarları ve "Paylaş" */
  var SB = $('#socialbox');
  if (SB) $('#sosave', SB).addEventListener('click', function () {
    var m = $('.formmsg', SB);
    api('PATCH', 'me/social', { auto: $('[name=auto]', SB).checked, lang: $('[name=lang]', SB).value, sign: $('[name=sign]', SB).value })
      .then(function () { msg(m, T.saved + ' ✓', true); }).catch(function (e) { msg(m, T.errSave + e.message, false); });
  });
  $$('[data-share]').forEach(function (b) {
    b.addEventListener('click', function () {
      b.disabled = true;
      api('POST', 'listings/' + b.dataset.share + '/share').then(function (r) { alert(r.message); }).catch(function (e) { alert(e.message); b.disabled = false; });
    });
  });

  /* Sitem ve XML: vitrin kodunu kopyala, XML ayarı */
  var WC = $('#wcopy');
  if (WC) WC.addEventListener('click', function () {
    var ta = $('#wcode'); ta.select();
    (navigator.clipboard ? navigator.clipboard.writeText(ta.value) : Promise.reject()).catch(function () { document.execCommand('copy'); })
      .then(function () { WC.textContent = WC.dataset.ok; });
  });
  var XF = $('#xmlform');
  if (XF) {
    var xm = $('.formmsg', XF);
    XF.addEventListener('submit', function (e) {
      e.preventDefault();
      var b = $('button[type=submit]', XF); b.disabled = true;
      api('POST', 'me/xml', { url: XF.url.value, consent: XF.consent.checked })
        .then(function () { msg(xm, T.saved + ' ✓', true); setTimeout(function () { location.reload(); }, 700); })
        .catch(function (er) { msg(xm, er.message, false); b.disabled = false; });
    });
    var XC = $('#xmcheck');
    if (XC) XC.addEventListener('click', function () {
      XC.disabled = true;
      api('POST', 'me/xml', { action: 'check' }).then(function () { location.reload(); })
        .catch(function (er) { msg(xm, er.message, false); XC.disabled = false; });
    });
  }

  /* ---------- Vitrin (İlanlarım) ve paket satın alma (Paketim) ---------- */
  document.addEventListener('click', function (e) {
    var pb = e.target.closest('[data-promo]');
    if (pb) {
      pb.disabled = true;
      api('POST', 'listings/' + pb.dataset.id + '/promote', { kind: pb.dataset.promo })
        .then(function () { alert(T.prDone); location.reload(); })
        .catch(function (er) { alert(er.message); pb.disabled = false; });
      return;
    }
    var bb = e.target.closest('[data-buy]');
    if (bb) {
      bb.disabled = true;
      var up = document.getElementById('usepts');
      api('POST', 'me/orders', { package_id: +bb.dataset.buy, method: bb.dataset.method, use_points: !!(up && up.checked) }).then(function (r) {
        if (r.method === 'points') { alert(T.ptDone); location.reload(); return; }
        if (r.pay) {
          var f = document.createElement('form'); f.method = 'post'; f.action = r.pay.action;
          Object.keys(r.pay.fields).forEach(function (k) { var i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = r.pay.fields[k]; f.appendChild(i); });
          document.body.appendChild(f); bb.textContent = T.payRedirect; f.submit(); return;
        }
        var box = document.getElementById('bankbox'), b = r.bank || {};
        var esc = function (v) { return String(v == null || v === '' ? '—' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;'); };
        var row = function (l, v, c) { return '<p' + (c ? ' class="' + c + '"' : '') + '><span class="sub">' + l + '</span><br><b class="copy' + (c ? ' reftxt' : '') + '" data-copy>' + esc(v) + '</b></p>'; };
        var gbp = r.amount.toLocaleString('tr-TR', { minimumFractionDigits: 2 }) + ' ' + r.currency;
        var tl = r.amount_try ? Math.round(r.amount_try).toLocaleString('tr-TR') + ' TL' : '';
        box.innerHTML = '<h3>🏦 ' + esc(b.bank || '') + '</h3>' + row(T.payHolder, b.holder) + row(T.payIban, b.iban)
          + row(T.paySend, tl || gbp) + (tl ? '<p class="sub">' + esc(T.payRate.replace('%1$s', gbp).replace('%2$s', String(r.fx_rate).replace('.', ','))) + '</p>' : '')
          + row(T.payRefCode, r.ref, 'refbox') + '<p class="note warn">' + esc(T.payRefHint) + '</p>'
          + (b.note ? '<p class="sub">' + esc(b.note) + '</p>' : '') + '<p class="note">' + esc(T.payBankHint) + '</p>';
        box.hidden = false; box.scrollIntoView({ behavior: 'smooth' });
      }).catch(function (er) { alert(er.message); bb.disabled = false; });
    }
  });
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-copy]');
    if (!c || !navigator.clipboard) return;
    var v = c.textContent.trim(); v = /TL$/.test(v) ? v.replace(/[^\d]/g, '') : /^[A-Z]{2}\d{2}[\dA-Z ]+$/.test(v) ? v.replace(/\s/g, '') : v;
    navigator.clipboard.writeText(v).then(function () {
      var old = c.getAttribute('data-t') || c.textContent; c.setAttribute('data-t', old); c.classList.add('copied');
      setTimeout(function () { c.classList.remove('copied'); }, 1200);
    }).catch(function () {});
  });
  document.addEventListener('change', function (e) {
    var fi = e.target.closest('[data-receipt]');
    if (!fi || !fi.files[0]) return;
    var fd = new FormData(); fd.append('receipt', fi.files[0]);
    api('POST', 'me/orders/' + fi.dataset.receipt + '/receipt', fd, true).then(function () { alert(T.payReceiptOk); location.reload(); }).catch(function (er) { alert(er.message); });
  });

  /* ---------- Proje videosu: dosya yükleme (önce proje kaydedilmiş olmalı) ---------- */
  (function () {
    var PF = $('#pform'), vf = $('#pvidfile'), vdel = $('#pviddel'), vmsg = $('#pvidmsg'), vprog = $('#pvidprog');
    if (!PF || !vf) return;
    var pid = function () { return parseInt(PF.dataset.id, 10) || 0; };
    var isLocal = function (u) { return /\/ilan-foto\/proje-\d+\/video-[a-z0-9]+\.(mp4|webm|mov)$/i.test(u || ''); };
    vdel.hidden = !isLocal(PF.video_url.value);
    vf.addEventListener('change', function () {
      var file = vf.files[0]; vf.value = '';
      if (!file) return;
      if (!pid()) { msg(vmsg, T.saveFirst, false); return; }
      if (T.videoMax && file.size > T.videoMax) { msg(vmsg, T.videoBig, false); return; }
      var fd = new FormData(); fd.append('video', file);
      var x = new XMLHttpRequest();
      x.open('POST', D.api + 'projects/' + pid() + '/video?lang=' + D.lang);
      x.setRequestHeader('X-WP-Nonce', D.nonce);
      vprog.hidden = false; vprog.value = 0; msg(vmsg, T.uploading, true);
      x.upload.onprogress = function (e) { if (e.lengthComputable) vprog.value = Math.round(e.loaded / e.total * 100); };
      x.onload = function () {
        vprog.hidden = true; var j = {}; try { j = JSON.parse(x.responseText); } catch (er) {}
        if (x.status >= 200 && x.status < 300 && j.url) { PF.video_url.value = j.url; vdel.hidden = false; msg(vmsg, T.videoDone, true); }
        else msg(vmsg, j.message || ('HTTP ' + x.status), false);
      };
      x.onerror = function () { vprog.hidden = true; msg(vmsg, T.errSave, false); };
      x.send(fd);
    });
    vdel.addEventListener('click', function () {
      if (!pid()) { PF.video_url.value = ''; vdel.hidden = true; return; }
      api('DELETE', 'projects/' + pid() + '/video').then(function () { PF.video_url.value = ''; vdel.hidden = true; msg(vmsg, T.saved + ' ✓', true); });
    });
  })();

  /* ---------- Ofis ekibi ---------- */
  var tinv = $('#teaminv');
  if (tinv) tinv.addEventListener('submit', function (e) {
    e.preventDefault();
    var em = $('#tm-email'), tm = $('#teammsg');
    api('POST', 'me/team/invite', { who: em.value.trim() }).then(function (r) { msg(tm, (T.teamInvited || '✓ %s').replace('%s', r.name), true); setTimeout(function () { location.reload(); }, 1200); })
      .catch(function (er) { msg(tm, er.message, false); });
  });
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-copy]');
    if (!c) return;
    var inp = $(c.dataset.copy);
    if (!inp) return;
    inp.select();
    (navigator.clipboard ? navigator.clipboard.writeText(inp.value) : Promise.reject()).catch(function () { document.execCommand('copy'); });
    var o = c.textContent; c.textContent = c.dataset.copied || '✓'; setTimeout(function () { c.textContent = o; }, 1500);
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-team]');
    if (!b) return;
    if (b.dataset.confirm && !confirm(b.dataset.confirm)) return;
    b.disabled = true;
    api('POST', 'me/team/' + b.dataset.team, b.dataset.member ? { member: +b.dataset.member } : {}).then(function () { location.reload(); })
      .catch(function (er) { alert(er.message); b.disabled = false; });
  });

  /* Ekibim: paket paylaşım ayarı */
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('form.teamshare');
    if (!f) return;
    e.preventDefault();
    var bt = f.querySelector('button'); bt.disabled = true;
    api('POST', 'me/team/share', { member: +f.dataset.member, share: f.share.checked ? 1 : 0, lim_listings: +f.lim_listings.value || 0, lim_promos: +f.lim_promos.value || 0 })
      .then(function () { bt.textContent = '✓'; setTimeout(function () { location.reload(); }, 600); })
      .catch(function (er) { alert(er.message); bt.disabled = false; });
  });
})();
