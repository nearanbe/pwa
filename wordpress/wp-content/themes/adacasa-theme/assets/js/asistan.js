/* AdaCasa İlan Asistanı — Panelim → İlan Asistanı.
   Sohbetle ilan hazırlama / düzenleme. Veri: #la-data + /api/v1/me/assistant.
   Kütüphane yok; tüm metinler textContent ile basılır (bağlantılar ayrıca <a> olarak). */
(function () {
  'use strict';
  var root = document.getElementById('la-app');
  var dataEl = document.getElementById('la-data');
  if (!root || !dataEl) return;
  var C = JSON.parse(dataEl.textContent);
  var T = C.t;
  var S = null;            // sunucudan gelen son durum
  var pollTimer = null, pollStart = 0;
  var busyUp = false;      // fotoğraf yükleniyor
  var lastCount = -1;      // son çizimdeki satır sayısı
  var rec = null;          // ses kaydı durumu
  var SON = 6, older = false; // sohbette görünen son mesaj sayısı; eskiler açıldı mı
  var wide = window.matchMedia('(min-width: 900px)');
  var mobile = window.matchMedia('(hover: none)');

  /* ---------- yardımcılar ---------- */
  function api(method, path, body, isForm) {
    var opt = { method: method, headers: { 'X-WP-Nonce': C.nonce }, credentials: 'same-origin' };
    if (body !== undefined) {
      if (isForm) opt.body = body;
      else { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    }
    var url = C.api + 'me/assistant' + path + (path.indexOf('?') > -1 ? '&' : '?') + 'lang=' + C.lang;
    return fetch(url, opt).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) { var e = new Error(j.message || T.err); e.status = r.status; throw e; }
        return j;
      });
    }, function () { throw new Error(T.net); });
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
      else if (k === 'checked' || k === 'disabled') n[k] = !!v;
      else n.setAttribute(k, v === true ? '' : v);
    });
    (kids || []).forEach(function (c) { if (c === null || c === undefined || c === false) return; n.appendChild(typeof c === 'string' || typeof c === 'number' ? document.createTextNode(String(c)) : c); });
    return n;
  }
  function clear(n) { while (n.firstChild) n.removeChild(n.firstChild); return n; }
  function tr(key) { var s = T[key] || key; for (var i = 1; i < arguments.length; i++) s = s.split('%' + i).join(arguments[i]); return s; }
  function toast(text, bad) {
    var t = h('div', { class: 'la-toast' + (bad ? ' bad' : ''), role: 'status', text: text });
    document.body.appendChild(t);
    var r = comp && comp.getBoundingClientRect(); // yazı alanının üstünde dursun, düğmeleri örtmesin
    if (r && r.top > 80 && r.top < window.innerHeight) t.style.bottom = (window.innerHeight - r.top + 10) + 'px';
    setTimeout(function () { t.classList.add('out'); }, 3400);
    setTimeout(function () { t.remove(); }, 4000);
  }
  function fail(e) { toast((e && e.message) || T.err, true); }
  function btn(text, onclick, cls, extra) { return h('button', Object.assign({ type: 'button', class: cls || 'ghost sm', text: text, onclick: onclick }, extra || {})); }
  /** Metindeki http(s) adreslerini bağlantıya çevirir (güvenli: yalnız text node + <a>) */
  function linkify(text) {
    var frag = document.createDocumentFragment();
    var re = /https?:\/\/[^\s<>"']+/g, last = 0, m;
    while ((m = re.exec(text))) {
      if (m.index > last) frag.appendChild(document.createTextNode(text.slice(last, m.index)));
      var u = m[0].replace(/[).,;!?]+$/, '');
      frag.appendChild(h('a', { href: u, target: u.indexOf(location.host) > -1 ? null : '_blank', rel: 'noopener', text: u }));
      last = m.index + u.length;
    }
    if (last < text.length) frag.appendChild(document.createTextNode(text.slice(last)));
    return frag;
  }

  /* ---------- iskelet ---------- */
  clear(root);
  var top = h('div', { class: 'la-top' });
  var grid = h('div', { class: 'la-grid' });
  var chat = h('section', { class: 'la-chat', 'aria-label': T.bot });
  var log = h('div', { class: 'la-log', role: 'log', 'aria-live': 'polite' });
  var side = h('aside', { class: 'la-side' });
  var tmpBar = h('div', { class: 'la-tmp', hidden: true });
  var recBar = h('div', { class: 'la-rec', hidden: true });
  var ta = h('textarea', { class: 'la-input', rows: 1, placeholder: T.ph, 'aria-label': T.ph, maxlength: 4000 });
  var fileIn = h('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp', multiple: true, hidden: true });
  var camIn = h('input', { type: 'file', accept: 'image/*', capture: 'environment', hidden: true });
  function icl(ic, l) { return [h('span', { class: 'la-ic-i', 'aria-hidden': 'true', text: ic }), h('span', { class: 'la-ic-l', text: l })]; }
  function tool(ic, l, fn, cls) { return h('button', { type: 'button', class: 'la-ic la-tool' + (cls || ''), title: l, 'aria-label': l, onclick: fn }, icl(ic, l)); }
  var bPhoto = tool('🖼️', T.photo, function () { fileIn.click(); });
  var bCam = tool('📷', T.cam, function () { camIn.click(); }, ' la-cam'); // yalnız telefonda görünür
  var bMic = tool('🎤', T.mic, function () { startRec(); });
  var bSend = btn('➤', function () { send(); }, 'la-ic la-send', { title: T.send, 'aria-label': T.send });
  var comp = h('div', { class: 'la-comp' }, [bPhoto, bCam, bMic, ta, bSend, fileIn, camIn]);
  var foot = h('p', { class: 'la-priv', text: T.privacy });
  chat.appendChild(log);
  chat.appendChild(tmpBar);
  chat.appendChild(recBar);
  chat.appendChild(comp);
  chat.appendChild(foot);
  grid.appendChild(chat);
  grid.appendChild(side);
  root.appendChild(top);
  root.appendChild(grid);

  ta.addEventListener('input', autosize);
  ta.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey && !mobile.matches && !e.isComposing) { e.preventDefault(); send(); }
  });
  fileIn.addEventListener('change', function () { var f = Array.prototype.slice.call(fileIn.files || []); fileIn.value = ''; uploadPhotos(f); });
  camIn.addEventListener('change', function () { var f = Array.prototype.slice.call(camIn.files || []); camIn.value = ''; uploadPhotos(f); });
  // Sürükle-bırak
  chat.addEventListener('dragover', function (e) { if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') > -1) { e.preventDefault(); chat.classList.add('drop'); } });
  chat.addEventListener('dragleave', function (e) { if (e.target === chat) chat.classList.remove('drop'); });
  chat.addEventListener('drop', function (e) { e.preventDefault(); chat.classList.remove('drop'); uploadPhotos(Array.prototype.slice.call(e.dataTransfer.files || [])); });
  // Yapıştırılan görseller
  ta.addEventListener('paste', function (e) {
    var items = (e.clipboardData && e.clipboardData.files) ? Array.prototype.slice.call(e.clipboardData.files) : [];
    if (items.length) { e.preventDefault(); uploadPhotos(items); }
  });
  wide.addEventListener ? wide.addEventListener('change', render) : wide.addListener(render);

  function autosize() { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 220) + 'px'; }
  function processing() { return S && S.state === 'processing'; }
  function lockUi() {
    var p = processing() || busyUp || !!rec;
    bSend.disabled = p; bMic.disabled = p; ta.disabled = processing();
    bPhoto.disabled = bCam.disabled = busyUp || !!rec;
  }

  /* ---------- çizim ---------- */
  function render() {
    if (!S) return;
    renderTop();
    renderLog();
    renderTmp();
    lockUi();
  }
  function renderTop() {
    clear(top);
    var left = h('div', { class: 'la-top-l' });
    if (S.existing) left.appendChild(btn(T.new, function () { act('/done'); }, 'ghost sm'));
    left.appendChild(btn(T.pick, openPicker, 'ghost sm'));
    if (S.log.length) left.appendChild(tips());
    top.appendChild(left);
    top.appendChild(h('span', { class: 'la-left sub', text: tr('ai_left', S.ai_left) }));
  }
  function bubble(role, text, kind) {
    var b = h('div', { class: 'la-msg ' + (role === 'u' ? 'me' : 'bot') + (kind ? ' k-' + kind : '') });
    var body = h('div', { class: 'la-txt' });
    var s = String(text || ''), nl = s.indexOf('\n'), q = s.indexOf('\n\n');
    if (role === 'a' && kind === 'card' && S && S.card && nl > 0 && q > nl && s.slice(nl, q).split('\n').length > 3) {
      // Aynı bilgiler ilan kartında var: özet kapalı gelir, dokununca açılır
      body.appendChild(h('details', { class: 'la-oz' }, [h('summary', { text: s.slice(0, nl).replace(/:\s*$/, '') }), linkify(s.slice(nl + 1, q))]));
      body.appendChild(linkify(s.slice(q + 2)));
    } else body.appendChild(linkify(s));
    b.appendChild(body);
    return b;
  }
  function renderLog() {
    clear(log);
    if (!S.log.length) {
      log.appendChild(bubble('a', S.hello));
      log.appendChild(tips());
    }
    var eski = older || S.log.length <= SON + 2 ? 0 : S.log.length - SON; // eski mesajlar katlanır, sohbet kısa kalır
    if (eski) log.appendChild(btn(tr('older', eski), function () { older = true; lastCount = -1; renderLog(); }, 'linkbtn la-older'));
    S.log.slice(eski).forEach(function (l) { log.appendChild(bubble(l.r, l.t, l.k)); });
    if (processing()) {
      var w = h('div', { class: 'la-msg bot k-wait' }, [h('div', { class: 'la-dots', 'aria-hidden': 'true' }, [h('i'), h('i'), h('i')])]);
      if (Date.now() - pollStart > 25000) w.appendChild(h('div', { class: 'sub', text: T.stalled }));
      log.appendChild(w);
    }
    var card = S.card ? cardEl(S.card) : null;
    clear(side);
    side.hidden = !card || !wide.matches;
    grid.classList.toggle('has-side', !!card && wide.matches);
    if (card && (wide.matches || !S.ask)) (wide.matches ? side : log).appendChild(card); // telefonda onay sorusu ile düğmeleri arasına kart girmesin
    // Cevap bekleyen kutular en altta, yazı alanının hemen üstünde
    if (S.fee_ask && !processing()) log.appendChild(feeBox());
    if (S.pending && S.pending.length && !processing()) log.appendChild(proposalBox());
    if (S.ask) log.appendChild(askBox(S.ask));
    var n = log.children.length;
    requestAnimationFrame(function () {
      log.scrollTop = log.scrollHeight;
      // Telefonda sayfa kayar: yeni satır geldiyse son satırı görünür yap
      if (!wide.matches && n !== lastCount && log.lastChild && lastCount !== -1) log.lastChild.scrollIntoView({ block: 'nearest' });
      lastCount = n;
    });
  }
  function tips() {
    return h('details', { class: 'la-tips' }, [h('summary', { text: T.tips_title }), h('p', { text: T.tip1 }), h('p', { text: T.tip2 }), h('p', { class: 'sub', text: T.tip3 })]);
  }
  function renderTmp() {
    clear(tmpBar);
    tmpBar.hidden = !S.tmp || !S.tmp.length;
    if (tmpBar.hidden) return;
    tmpBar.appendChild(h('div', { class: 'sub', text: T.pending_photos + ' (' + S.tmp.length + ')' }));
    var row = h('div', { class: 'la-thumbs' });
    S.tmp.forEach(function (p) {
      row.appendChild(h('figure', { class: 'la-th' }, [
        h('img', { src: p.url, alt: '', loading: 'lazy' }),
        p.pano ? h('span', { class: 'la-badge', text: T.pano }) : null,
        btn('✕', function () { act('/photo-action', { act: 'deltmp', i: p.i }); }, 'la-x', { title: T.remove, 'aria-label': T.remove }),
      ]));
    });
    tmpBar.appendChild(row);
  }
  function feeBox() {
    var box = h('div', { class: 'la-msg bot la-act' });
    box.appendChild(h('div', { class: 'la-txt', text: T.fee_q }));
    var row = h('div', { class: 'la-btns' }, [
      btn(T.fee_none, function () { act('/fee', { v: 'none' }); }),
      S.card && S.card.mode === 'rent' ? btn(T.fee_incl, function () { act('/fee', { v: 'included' }); }) : null,
      btn(T.fee_amount, function () { act('/fee', { v: 'amount' }).then(function () { ta.focus(); }); }),
      btn(T.fee_skip, function () { act('/fee', { v: 'skip' }); }, 'linkbtn'),
    ]);
    box.appendChild(row);
    return box;
  }
  function askBox(a) { // "ilanı yayından kaldır / tamamen sil" onayı
    return h('div', { class: 'la-msg bot la-act la-askb' }, [h('div', { class: 'la-btns' }, [
      btn(a.yes, function () { act('/status', { act: a.act }); }, 'btn sm' + (a.act === 'delete' ? ' la-danger' : '')),
      btn(a.no, function () { act('/status', { act: 'keep' }); }, 'ghost sm'),
    ])]);
  }
  function proposalBox() {
    var box = h('div', { class: 'la-msg bot la-act la-prop' });
    var list = h('div', { class: 'la-changes' });
    S.pending.forEach(function (c) {
      var cb = h('input', { type: 'checkbox', checked: true, value: c.k });
      var lab = h('label', { class: 'la-ch' }, [cb, h('span', { class: 'la-ch-b' }, [
        h('b', { text: c.label ? c.label.charAt(0).toLocaleUpperCase(C.lang) + c.label.slice(1) : '' }),
        h('span', { class: 'la-ch-v' }, [h('s', { text: c.old }), ' → ', h('ins', { text: c.new })]),
        c.new_desc ? h('span', { class: 'la-ch-d sub', text: c.new_desc }) : null,
      ])]);
      list.appendChild(lab);
    });
    box.appendChild(h('div', { class: 'sub', text: T.old_new }));
    box.appendChild(list);
    box.appendChild(h('div', { class: 'la-btns' }, [
      btn(T.apply, function () {
        var keys = Array.prototype.map.call(list.querySelectorAll('input:checked'), function (i) { return i.value; });
        act('/apply', { keys: keys });
      }, 'btn sm'),
      btn(T.discard, function () { act('/apply', { keys: [] }); }, 'ghost sm'),
    ]));
    return box;
  }
  function cardEl(c) {
    var el = h('div', { class: 'la-card', 'data-id': c.id });
    el.appendChild(h('div', { class: 'la-card-h sub' }, [h('span', { text: (S.existing ? T.edit_head : T.draft_head) + ' · #' + c.id }), statusChip(c.status)]));
    if (c.photos.length) {
      var ph = h('div', { class: 'la-photos' });
      c.photos.forEach(function (p, i) {
        ph.appendChild(h('figure', { class: 'la-th' + (i === 0 ? ' cover' : '') }, [
          h('img', { src: p.small, alt: '', loading: 'lazy' }),
          i === 0 ? h('span', { class: 'la-badge', text: '⭐ ' + T.is_cover }) : btn('⭐', function () { act('/photo-action', { act: 'cover', pid: p.id }); }, 'la-star', { title: T.cover, 'aria-label': T.cover }),
          btn('🗑', function () { if (window.confirm(T.del_photo_q)) act('/photo-action', { act: 'del', pid: p.id }); }, 'la-x', { title: T.remove, 'aria-label': T.remove }),
        ]));
      });
      el.appendChild(ph);
    }
    el.appendChild(h('div', { class: 'la-add' }, [btn('📷 ' + T.photo + (c.panos ? ' · 360° ' + c.panos : ''), function () { fileIn.click(); }, 'linkbtn')]));
    el.appendChild(h('h3', { text: c.title }));
    el.appendChild(h('div', { class: 'sub', text: c.line }));
    el.appendChild(h('div', { class: 'la-price', text: c.price + (c.mode === 'rent' ? ' / ' + T.per_month : (c.mode === 'daily' ? ' / ' + T.per_night : '')) }));
    if (c.facts.length) el.appendChild(h('div', { class: 'la-chips' }, c.facts.map(function (f) { return h('span', { text: f }); })));
    if (c.features.length) el.appendChild(h('div', { class: 'la-chips soft' }, c.features.map(function (f) { return h('span', { text: f }); })));
    if (c.description) {
      var d = h('p', { class: 'la-desc clamp', text: c.description });
      el.appendChild(d);
      if (c.description.length > 220) {
        var more = btn(T.show_more, function () { var o = d.classList.toggle('clamp'); more.textContent = o ? T.show_more : T.show_less; }, 'linkbtn');
        el.appendChild(more);
      }
    }
    if (c.langs.length) el.appendChild(h('div', { class: 'sub', text: '🌐 ' + T.langs + ': ' + c.langs.join(' / ') }));
    if (c.missing.length) el.appendChild(h('p', { class: 'la-warn', text: '⚠️ ' + T.missing + ': ' + c.missing.join(', ') }));
    if (c.dup) el.appendChild(h('p', { class: 'la-warn', text: '⚠️ ' + c.dup }));
    var acts = h('div', { class: 'la-btns' });
    if (!S.existing) {
      acts.appendChild(btn(T.publish, function () { act('/publish'); }, 'btn', { disabled: processing() }));
      acts.appendChild(h('a', { class: 'ghost sm', href: c.panel, text: T.open_form }));
      acts.appendChild(btn(T.cancel, function () { if (window.confirm(T.cancel_q)) act('/cancel'); }, 'linkbtn la-del'));
    } else {
      acts.appendChild(btn(T.done, function () { act('/done'); }, 'btn sm'));
      if (c.status === 'published' || c.status === 'mls') acts.appendChild(btn(T.sold, function () { if (window.confirm(T.sold_q)) act('/status', { act: 'sold' }); }));
      if (['passive', 'sold', 'draft', 'rejected'].indexOf(c.status) > -1) acts.appendChild(btn(T.repub, function () { act('/status', { act: 'repub' }); }));
      if (c.status !== 'passive') acts.appendChild(btn(T.passive, function () { if (window.confirm(T.passive_q)) act('/status', { act: 'passive' }); }));
      if (c.status === 'published') acts.appendChild(h('a', { class: 'ghost sm', href: c.url, target: '_blank', rel: 'noopener', text: T.view }));
      acts.appendChild(h('a', { class: 'ghost sm', href: c.panel, text: T.open_form }));
      acts.appendChild(btn(T.purge, function () { if (window.confirm(C.purgeQ.replace('%s', c.id))) act('/status', { act: 'delete' }); }, 'linkbtn la-del'));
    }
    el.appendChild(acts);
    return el;
  }
  function statusChip(s) {
    var n = { draft: '📝', pending: '🕓', published: '✅', mls: '🤝', rejected: '❌', sold: '🏷', passive: '⏸' }[s] || '';
    return h('span', { class: 'la-st st-' + s, text: n + ' ' + (T['st_' + s] || s) });
  }

  /* ---------- işlemler ---------- */
  function setState(s) {
    S = s;
    render();
    if (processing()) poll(); else stopPoll();
  }
  function load() { return api('GET', '').then(setState); }
  function poll() {
    if (pollTimer) return;
    pollStart = pollStart || Date.now();
    pollTimer = setTimeout(function () {
      pollTimer = null;
      api('GET', '').then(setState).catch(function () { pollTimer = setTimeout(function () { pollTimer = null; poll(); }, 4000); });
    }, 1800);
  }
  function stopPoll() { if (pollTimer) clearTimeout(pollTimer); pollTimer = null; pollStart = 0; }
  function act(path, body) {
    lockAll(true);
    return api('POST', path, body || {}).then(function (s) { setState(s); }).catch(fail).then(function () { lockAll(false); });
  }
  function lockAll(on) { root.classList.toggle('la-busy', on); }
  function send() {
    var text = ta.value.trim();
    if (!text || processing()) return;
    bSend.disabled = true;
    // iyimser gösterim
    log.appendChild(bubble('u', text));
    log.scrollTop = log.scrollHeight;
    var keep = ta.value;
    ta.value = ''; autosize();
    pollStart = Date.now();
    api('POST', '/message', { text: text }).then(setState).catch(function (e) {
      ta.value = keep; autosize(); fail(e); load();
    }).then(lockUi);
  }

  /* ---------- fotoğraf ---------- */
  function uploadPhotos(files) {
    var all = files.length;
    files = files.filter(function (f) { return /^image\/(jpeg|png|webp)$/.test(f.type) || (!f.type && /\.(jpe?g|png|webp)$/i.test(f.name)); });
    if (files.length < all) toast(T.photo_types, true);
    if (!files.length) return;
    var tooBig = files.filter(function (f) { return f.size > C.maxPhotoMb * 1048576; });
    if (tooBig.length) toast(tooBig.length + ' × > ' + C.maxPhotoMb + ' MB', true);
    files = files.filter(function (f) { return f.size <= C.maxPhotoMb * 1048576; });
    if (!files.length) return;
    busyUp = true; lockUi();
    var i = 0, ok = 0;
    var line = h('div', { class: 'la-msg bot k-wait' }, [h('div', { class: 'la-txt' })]);
    log.appendChild(line);
    function next() {
      if (i >= files.length) {
        busyUp = false;
        line.remove();
        if (ok) toast(tr('up_done', ok));
        load().then(function () { if (ok && S && !S.card) toast(T.up_wait); });
        return;
      }
      line.firstChild.textContent = tr('uploading', i + 1, files.length);
      log.scrollTop = log.scrollHeight;
      var fd = new FormData();
      fd.append('photo', files[i++]);
      api('POST', '/photo', fd, true).then(function (s) { ok++; S = s; renderTmp(); }).catch(fail).then(next);
    }
    next();
  }

  /* ---------- ses ---------- */
  function pickMime() {
    if (!window.MediaRecorder || !MediaRecorder.isTypeSupported) return '';
    var c = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4', 'audio/webm'];
    for (var i = 0; i < c.length; i++) if (MediaRecorder.isTypeSupported(c[i])) return c[i];
    return '';
  }
  function startRec() {
    if (rec) return;
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder) { toast(T.mic_none, true); return; }
    navigator.mediaDevices.getUserMedia({ audio: true }).then(function (stream) {
      var mime = pickMime();
      var mr;
      try { mr = mime ? new MediaRecorder(stream, { mimeType: mime }) : new MediaRecorder(stream); } catch (e) { mr = new MediaRecorder(stream); }
      var chunks = [];
      rec = { mr: mr, stream: stream, cancel: false, t0: Date.now(), tick: null };
      mr.ondataavailable = function (e) { if (e.data && e.data.size) chunks.push(e.data); };
      mr.onstop = function () {
        stream.getTracks().forEach(function (t) { t.stop(); });
        clearInterval(rec.tick);
        var cancelled = rec.cancel;
        rec = null; recBar.hidden = true; lockUi();
        if (cancelled || !chunks.length) return;
        var blob = new Blob(chunks, { type: mr.mimeType || mime || 'audio/webm' });
        transcribe(blob);
      };
      mr.start(1000);
      showRecBar();
      lockUi();
    }, function () { toast(T.mic_denied, true); });
  }
  function showRecBar() {
    clear(recBar);
    var tm = h('span', { class: 'la-rec-t', text: '0:00' });
    recBar.appendChild(h('span', { class: 'la-rec-dot', 'aria-hidden': 'true' }));
    recBar.appendChild(h('span', { class: 'la-rec-l', text: T.rec }));
    recBar.appendChild(tm);
    recBar.appendChild(btn('■', stopRec, 'btn sm', { title: T.mic_stop, 'aria-label': T.mic_stop }));
    recBar.appendChild(btn('✕', function () { if (rec) { rec.cancel = true; rec.mr.stop(); } }, 'ghost sm', { title: T.mic_cancel, 'aria-label': T.mic_cancel }));
    recBar.hidden = false;
    rec.tick = setInterval(function () {
      var s = Math.floor((Date.now() - rec.t0) / 1000);
      tm.textContent = Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2);
      if (s >= C.maxVoiceSec) stopRec();
    }, 500);
  }
  function stopRec() { if (rec && rec.mr.state !== 'inactive') rec.mr.stop(); }
  function transcribe(blob) {
    var line = h('div', { class: 'la-msg bot k-wait' }, [h('div', { class: 'la-txt', text: '🎙 ' + T.transcribing })]);
    log.appendChild(line);
    log.scrollTop = log.scrollHeight;
    bMic.disabled = true; bSend.disabled = true;
    var fd = new FormData();
    var ext = /mp4/.test(blob.type) ? 'm4a' : (/ogg/.test(blob.type) ? 'ogg' : 'webm');
    fd.append('audio', blob, 'ses.' + ext);
    api('POST', '/voice', fd, true).then(function (r) {
      var had = ta.value.trim();
      ta.value = (had ? had + ' ' : '') + r.text;
      autosize();
      line.remove(); lockUi();
      // 1.53: sesli mesaj doğrudan gönderilir, cevap yazılı gelir. Kutuda yarım yazı varsa üye kontrol edip gönderir.
      if (had) { ta.focus(); toast(T.voice_check); } else send();
    }).catch(function (e) { line.remove(); lockUi(); fail(e); });
  }

  /* ---------- ilan seçici ---------- */
  var modal = null;
  function closePicker() { if (modal) { modal.remove(); modal = null; document.documentElement.classList.remove('la-lock'); } }
  function openPicker() {
    closePicker();
    var q = h('input', { type: 'search', class: 'la-q', placeholder: T.pick_search, 'aria-label': T.pick_search });
    var list = h('div', { class: 'la-pick-list' }, [h('p', { class: 'sub', text: T.loading })]);
    var box = h('div', { class: 'la-modal-b', role: 'dialog', 'aria-modal': 'true', 'aria-label': T.pick_title }, [
      h('div', { class: 'la-modal-h' }, [h('b', { text: T.pick_title }), btn('✕', closePicker, 'ghost sm', { 'aria-label': T.close })]),
      q, list,
    ]);
    modal = h('div', { class: 'la-modal', onclick: function (e) { if (e.target === modal) closePicker(); } }, [box]);
    document.body.appendChild(modal);
    document.documentElement.classList.add('la-lock');
    var tmr = null;
    function fill() {
      api('GET', '/listings' + (q.value.trim() ? '?q=' + encodeURIComponent(q.value.trim()) : '')).then(function (rows) {
        clear(list);
        if (!rows.length) { list.appendChild(h('p', { class: 'sub', text: T.pick_none })); return; }
        rows.forEach(function (r) {
          list.appendChild(h('button', { type: 'button', class: 'la-pick', onclick: function () { closePicker(); act('/edit', { id: r.id }); } }, [
            r.cover ? h('img', { src: r.cover, alt: '', loading: 'lazy' }) : h('span', { class: 'la-pick-ph', text: '🏠' }),
            h('span', { class: 'la-pick-b' }, [h('b', { text: r.title }), h('span', { class: 'sub' }, ['#' + r.id + ' · ' + r.place + ' · ' + r.price + ' · ', statusChip(r.status)])]),
          ]));
        });
      }).catch(fail);
    }
    q.addEventListener('input', function () { clearTimeout(tmr); tmr = setTimeout(fill, 300); });
    document.addEventListener('keydown', function esc(e) { if (e.key === 'Escape') { closePicker(); document.removeEventListener('keydown', esc); } });
    fill();
    q.focus();
  }

  /* ---------- başlat ---------- */
  load().then(function () {
    if (C.edit && !(S.existing && S.card && S.card.id === C.edit)) {
      return act('/edit', { id: C.edit });
    }
  }).catch(fail).then(function () {
    if (C.edit && window.history.replaceState) {
      var u = new URL(location.href); u.searchParams.delete('ilan'); history.replaceState(null, '', u.toString());
    }
  });
})();
