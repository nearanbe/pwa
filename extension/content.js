/* 101evler / hangiev sayfasında çalışır. Aktarım işi varsa sağ altta bir panel açar, formu doldurur,
   fotoğrafları ekler, SMS kodu ve captcha durumunu izler. Formu ASLA göndermez. */
(function () {
  'use strict';
  const send = (type, extra) => new Promise((res) => chrome.runtime.sendMessage(Object.assign({ type }, extra || {}), (r) => res(r || { ok: false, error: chrome.runtime.lastError && chrome.runtime.lastError.message })));
  let job = null, panel = null, logEl = null, reported = false, quietNoForm = false, eklenenFoto = 0;

  function log(t, cls) { const li = document.createElement('li'); li.textContent = t; if (cls) li.className = cls; logEl.appendChild(li); logEl.scrollTop = 1e6; }

  function buildPanel() {
    panel = document.createElement('div');
    panel.id = 'eia-panel';
    panel.innerHTML = '<div class="eia-h"><b>İlan Aktarıcı</b><button type="button" class="eia-min" title="Küçült">–</button></div>' +
      '<div class="eia-body"><p class="eia-t"></p><ol class="eia-log"></ol>' +
      '<div class="eia-act"><button type="button" class="eia-fill">Formu doldur</button><button type="button" class="eia-photos">Fotoğrafları ekle</button>' +
      '<button type="button" class="eia-sms" hidden>SMS kodunu Telegram’dan iste</button><button type="button" class="eia-done">Yayınladım ✓</button></div>' +
      '<p class="eia-note">Bilgileri kontrol edin. <b>“Yayınla” düğmesine siz basın.</b> Doğrulama (captcha) çıkarsa siz tamamlayın.</p></div>';
    document.documentElement.appendChild(panel);
    logEl = panel.querySelector('.eia-log');
    panel.querySelector('.eia-t').textContent = '#' + job.listing.id + ' ' + job.listing.title + ' → ' + job.site.name;
    panel.querySelector('.eia-min').onclick = () => panel.classList.toggle('eia-small');
    panel.querySelector('.eia-fill').onclick = () => runFill(true);
    panel.querySelector('.eia-photos').onclick = () => addPhotos(false);
    panel.querySelector('.eia-sms').onclick = askSms;
    panel.querySelector('.eia-done').onclick = () => markPublished(location.href, true);
  }

  async function runFill(onlyEmpty) {
    const r = await window.EIA.fill(document, job.listing, job.site, { lang: job.lang, onlyEmpty });
    // Fotoğraf adımında form alanı yoktur: boşuna uyarı gösterme
    if (!r.filled.length && document.querySelector('.dropzone, .dz-hidden-input')) { quietNoForm = true; log('Fotoğraf adımı.', 'muted'); return r; }
    if (!r.filled.length && !r.nomatch.length) {
      if (!quietNoForm) log('Bu adımda doldurulacak alan yok. Ödeme ya da onay adımıysa işlemi siz tamamlayın; ilan yayınlanınca “Yayınladım ✓”a basın.', 'muted');
      quietNoForm = true; return r;
    }
    if (r.filled.length) log('Dolduruldu: ' + r.filled.join(', '), 'ok');
    if (r.features) log(r.features + ' özellik işaretlendi', 'ok');
    if (r.nomatch.length) log('Seçenek bulunamadı (elle seçin): ' + r.nomatch.join(', '), 'warn');
    if (r.ask && r.ask.length) log(r.ask.join(' · ') + ' (bu bilgi ilanda yok).', 'warn');
    if (r.missing.length) log('Bu sayfada yok: ' + r.missing.join(', ') + (r.filled.length ? '' : ' — form birkaç adımlıysa sonraki adımda “Formu doldur”a tekrar basın'), 'muted');
    if (!reported && r.filled.length) { reported = true; send('report', { listing_id: job.listing.id, site: job.siteKey, status: 'filled' }); }
    return r;
  }

  /** "Sonraki adım" düğmesi: ayardaki seçiciler, yoksa düğme yazısı. Ödeme/yayınla düğmelerine asla basılmaz. */
  function nextButton() {
    const nx = job.site.next || {};
    for (const s of nx.selectors || []) { const b = document.querySelector(s); if (b && window.EIA.visible(b)) return b; }
    const want = (nx.texts || []).map((t) => window.EIA.norm(t));
    const never = (nx.never || []).map((t) => window.EIA.norm(t));
    const all = Array.from(document.querySelectorAll('button, input[type=submit], a.btn'));
    return all.find((b) => {
      const t = window.EIA.norm(b.textContent || b.value);
      return t && window.EIA.visible(b) && want.some((w) => t.indexOf(w) === 0) && !never.some((n) => t.indexOf(n) > -1);
    }) || null;
  }

  let sayac = null;
  function autoNext(neden) {
    if (!job.auto) return;
    const b = nextButton();
    if (!b) { log('Sonraki adım düğmesi bulunamadı; devam etmek için siz basın.', 'muted'); return; }
    let n = (job.site.next && job.site.next.wait) || 8;
    const li = document.createElement('li'); li.className = 'ok'; logEl.appendChild(li);
    const dur = document.createElement('button'); dur.type = 'button'; dur.className = 'eia-stop'; dur.textContent = 'Durdur';
    dur.onclick = () => { clearInterval(sayac); sayac = null; li.textContent = 'Durduruldu. Kontrol edip “' + (b.textContent || b.value).trim() + '”a siz basın.'; };
    const yaz = () => { li.textContent = neden + ' ' + n + ' sn sonra “' + (b.textContent || b.value).trim() + '” düğmesine basılacak. '; li.appendChild(dur); logEl.scrollTop = 1e6; };
    yaz();
    sayac = setInterval(() => {
      n--; if (n > 0) { yaz(); return; }
      clearInterval(sayac); sayac = null; li.textContent = '“' + (b.textContent || b.value).trim() + '” düğmesine basıldı.';
      b.click();
      setTimeout(() => { if (document.querySelector('.has-error, label.error:not([style*="none"]), .error:not(:empty)')) log('Sayfa bazı alanları eksik buldu (kırmızı yazılar). Lütfen tamamlayıp siz devam edin.', 'warn'); }, 1500);
    }, 1000);
  }

  /** Dropzone yüklemeleri bitene kadar bekler (en çok 3 dk). @return true: hatasız bitti */
  async function yuklemeBitti(adet) {
    const son = Date.now() + 180000;
    while (Date.now() < son) {
      await new Promise((r) => setTimeout(r, 1500));
      if (document.querySelector('.dz-error')) return false;
      const isleniyor = document.querySelectorAll('.dz-preview.dz-processing:not(.dz-complete)').length;
      const tamam = document.querySelectorAll('.dz-preview.dz-complete, .dz-preview.dz-success').length;
      if (!isleniyor && (tamam >= adet || !document.querySelector('.dz-preview'))) return true;
    }
    return false;
  }

  async function toJpeg(blob) {
    // Bazı siteler WebP kabul etmez: tarayıcıda JPEG'e çevir
    const bmp = await createImageBitmap(blob);
    const c = document.createElement('canvas'); c.width = bmp.width; c.height = bmp.height;
    c.getContext('2d').drawImage(bmp, 0, 0);
    return new Promise((res) => c.toBlob(res, 'image/jpeg', 0.9));
  }

  async function addPhotos(auto) {
    if (auto === true) {
      const j = await send('getJob');
      const onizleme = document.querySelectorAll('.dz-preview, .dz-image-preview').length;
      if ((j.ok && j.data && j.data.photosDone) || onizleme > 0) {
        log('Fotoğraflar bu aktarımda zaten eklendi; tekrar eklenmedi. Gerekirse “Fotoğrafları ekle”ye basın.', 'muted');
        return;
      }
    }
    const input = window.EIA.find(document, job.site.fields.photos);
    if (!input) { log('Fotoğraf yükleme alanı bulunamadı; bu adımda yoksa sonraki adımda tekrar deneyin.', 'warn'); return; }
    const urls = (job.listing.photos || []).map((p) => p.large);
    if (!urls.length) { log('İlanın fotoğrafı yok.', 'muted'); return; }
    log(urls.length + ' fotoğraf indiriliyor…');
    const r = await send('photos', { urls });
    if (!r.ok) { log('Fotoğraflar indirilemedi: ' + r.error, 'warn'); return; }
    const files = [];
    for (let i = 0; i < r.data.length; i++) {
      const p = r.data[i];
      const bin = Uint8Array.from(atob(p.data), (c) => c.charCodeAt(0));
      const jpg = await toJpeg(new Blob([bin], { type: p.type }));
      files.push(new File([jpg], 'foto-' + String(i + 1).padStart(2, '0') + '.jpg', { type: 'image/jpeg' }));
    }
    const multi = input.multiple;
    window.EIA.putFiles(input, multi ? files : files.slice(0, 1));
    send('markPhotos');
    eklenenFoto = multi ? files.length : 1;
    log((multi ? files.length : 1) + ' fotoğraf eklendi' + (multi ? '' : ' (alan tek dosya alıyor; diğerlerini sitenin “ekle” düğmesiyle ekleyin)'), 'ok');
  }

  async function askSms() {
    const b = panel.querySelector('.eia-sms'); b.disabled = true;
    const r = await send('smsRequest', { site: job.siteKey });
    if (!r.ok) { log(r.error, 'warn'); b.disabled = false; return; }
    log('Telegram’a kod sorusu gönderildi. Kodu bota yazın…');
    const until = Date.now() + 5 * 60 * 1000;
    const tick = async () => {
      const c = await send('smsCode');
      if (c.ok && c.data && c.data.code) {
        const el = window.EIA.find(document, job.site.sms);
        if (el) { el.focus(); const set = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set; set.call(el, c.data.code); el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }
        log('SMS kodu yazıldı: ' + c.data.code + ' — onay düğmesine siz basın.', 'ok'); b.disabled = false; return;
      }
      if (Date.now() < until) setTimeout(tick, 3000); else { log('Kod gelmedi (5 dk).', 'warn'); b.disabled = false; }
    };
    tick();
  }

  async function markPublished(url, manual) {
    const m = job.site.success && job.site.success.id_regex ? url.match(new RegExp(job.site.success.id_regex)) : null;
    const r = await send('report', { listing_id: job.listing.id, site: job.siteKey, status: 'published', remote_url: url, remote_id: m ? m[1] : undefined });
    log(r.ok ? 'Kaydedildi: ilan ' + job.site.name + '’de yayında.' : 'Kaydedilemedi: ' + r.error, r.ok ? 'ok' : 'warn');
    if (r.ok && manual) setTimeout(() => send('endJob'), 1500);
  }

  function watch() {
    // SMS kodu alanı ve captcha görünürse haber ver
    const obs = new MutationObserver(() => {
      const sms = window.EIA.find(document, job.site.sms);
      const btn = panel.querySelector('.eia-sms');
      if (sms && window.EIA.visible(sms) && btn.hidden) { btn.hidden = false; log('SMS doğrulama kodu isteniyor.', 'warn'); }
      if (!panel.dataset.cap && document.querySelector('iframe[src*="recaptcha"], iframe[src*="hcaptcha"], iframe[src*="challenges.cloudflare.com"], .g-recaptcha, .h-captcha, .cf-turnstile')) {
        panel.dataset.cap = '1'; log('Doğrulama (captcha) var: lütfen kendiniz tamamlayın.', 'warn');
      }
    });
    obs.observe(document.body, { childList: true, subtree: true });
  }

  (async function init() {
    const r = await send('getJob');
    if (!r.ok || !r.data) return;
    job = r.data;
    buildPanel();
    // Başarı sayfasına gelindiyse (ilan yayınlandı) kaydet
    const ok = (job.site.success && job.site.success.url_contains || []).some((s) => location.href.indexOf(s) > -1) && location.href !== job.site.new_url;
    if (ok && job.started) { markPublished(location.href, false); return; }
    if (!job.started) send('markStarted');
    log('Sayfa yüklendi, form aranıyor…');
    await new Promise((res) => setTimeout(res, 1200)); // sitenin kendi betikleri formu kursun
    // Tek sayfalı siteler (hangiev): önce ilan tipi kartı seçilir; form görünene kadar beklenir.
    // Ücretli paket gibi adımları eklenti seçmez, kullanıcının seçmesini bekler.
    const st = job.site.start;
    if (st && st.form && document.querySelector(st.cards)) {
      const formAcik = () => { const f = document.querySelector(st.form); return !!(f && window.EIA.visible(f)); };
      if (!formAcik()) {
        const yok = (st.unsupported || {})[job.listing.mode + '/' + job.listing.ptype];
        if (yok) { log(yok, 'warn'); watch(); return; }
        const b = st.click && st.click[job.listing.mode] && document.querySelector(st.click[job.listing.mode]);
        if (b && window.EIA.visible(b)) { log('İlan tipi seçiliyor…'); b.click(); }
        await new Promise((res) => setTimeout(res, 1500));
        if (!formAcik()) {
          log((st.hint && st.hint[job.listing.mode]) || 'Sayfadaki seçimi siz yapın; form açılınca kendiliğinden doldurulacak.', 'warn');
          const son = Date.now() + 20 * 60 * 1000;
          while (!formAcik() && Date.now() < son) await new Promise((res) => setTimeout(res, 1000));
          if (!formAcik()) { log('Form açılmadı. Hazır olduğunuzda “Formu doldur”a basın.', 'muted'); watch(); return; }
          log('Form açıldı, dolduruluyor…');
        }
        await new Promise((res) => setTimeout(res, 800));
      }
    }
    // Kategori seçimi adımı: ilanın türüne uyan bağlantıya geç (form alanı yoksa)
    // Yalnızca kategori sayfasında ve bu sekmede bir kez: form, fotoğraf alanı ya da "adimN" adresi varsa asla geçiş yapma
    const sl = job.site.step_links || {};
    const kategoriSayfasi = !/adim[2-9]/i.test(location.pathname) && !document.querySelector('.dropzone, .dz-hidden-input, input[type=file], form#form-ekle');
    let gecildi = false;
    try { gecildi = sessionStorage.getItem('eia_kategori_' + job.listing.id) === '1'; } catch (e) {}
    for (const k of (kategoriSayfasi && !gecildi ? Object.keys(sl) : [])) {
      const sel = sl[k] && sl[k][job.listing[k]];
      const a = sel && document.querySelector(sel);
      const formVar = window.EIA.find(document, job.site.fields.price || {}) || window.EIA.find(document, job.site.fields.title || {});
      if (a && !formVar) {
        try { sessionStorage.setItem('eia_kategori_' + job.listing.id, '1'); } catch (e) {}
        log('Kategori seçiliyor: ' + (a.textContent.trim() || job.listing[k]) + '…'); setTimeout(() => { location.href = a.href; }, 600); return;
      }
    }
    let rep = await runFill(false);
    // Geç oluşan alanlar (ör. hangiev konum bölümü): şehir, bölge ve harita noktası birlikte yeniden doldurulur
    const yeniden = job.site.retry_missing || [];
    const eksik = (r) => r.missing.concat(r.nomatch).filter((m) => yeniden.indexOf(m) > -1);
    for (let i = 0; i < 4 && rep.filled.length && eksik(rep).length; i++) {
      await new Promise((res) => setTimeout(res, 2500));
      const alt = Object.fromEntries(Object.entries(job.site.fields).filter(([k]) => yeniden.indexOf(k) > -1));
      if (!window.EIA.find(document, alt[yeniden[0]] || {})) continue;
      const r2 = await window.EIA.fill(document, job.listing, Object.assign({}, job.site, { fields: alt, features: { map: {} } }), { lang: job.lang });
      if (r2.filled.length) log('Sonradan dolduruldu: ' + r2.filled.join(', '), 'ok');
      const dis = (l) => l.filter((m) => yeniden.indexOf(m) < 0);
      rep = Object.assign({}, rep, { filled: dis(rep.filled).concat(r2.filled), missing: dis(rep.missing).concat(r2.missing), nomatch: dis(rep.nomatch).concat(r2.nomatch) });
    }
    if (eksik(rep).length) {
      log('Konum (şehir/bölge) tam doldurulamadı: lütfen şehri ve bölgeyi siz seçin, sonra devam edin.', 'warn');
      if (rep.nomatch.indexOf('konum') < 0) rep.nomatch = rep.nomatch.concat(['konum']);
    }
    // Fotoğraf adımı: Dropzone gibi yükleyiciler gizli bir dosya alanı kullanır; sayfada başka form alanı yoksa doğrudan ekle
    const ph = window.EIA.find(document, job.site.fields.photos);
    const dz = document.querySelector('.dropzone, .dz-clickable, .dz-hidden-input');
    if (ph && (rep.filled.length || dz || window.EIA.visible(ph))) {
      await addPhotos(true);
      if (!rep.filled.length && eklenenFoto > 0 && job.auto) {
        log('Fotoğrafların yüklenmesi bekleniyor…', 'muted');
        if (await yuklemeBitti(eklenenFoto)) autoNext('Fotoğraflar yüklendi.');
        else log('Bazı fotoğraflar yüklenemedi ya da çok uzun sürdü. Kontrol edip siz devam edin.', 'warn');
      }
    }
    if (rep.filled.length) {
      if (rep.nomatch.length || (rep.ask && rep.ask.length)) log('Eksik seçim olduğu için kendiliğinden ilerlenmedi; tamamlayıp siz devam edin.', 'warn');
      else autoNext('Form dolduruldu, kontrol edin.');
    }
    else if (!rep.filled.length && !quietNoForm) log('Form bulunamadı. Giriş yapmanız gerekiyorsa giriş yapıp ilan verme sayfasında “Formu doldur”a basın.', 'warn');
    watch();
  })();
})();
