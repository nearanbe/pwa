/* AdaCasa müşteri asistanı (adacasa-core 1.50.0: tanıtım kartı + sesli tanıtım; 1.18.3: geri al düğmesi, sorunlarda yöneticiye bildirim). Sohbet yalnız bu sekmede (sessionStorage) tutulur. */
(function () {
  'use strict';
  var C = window.EC_ASISTAN;
  if (!C || document.querySelector('.eca')) return;
  var L = C.lang || 'tr';
  C.listing = parseInt(C.listing, 10) || 0;
  var T = {
    tr: {
      btn: C.site + ' Asistan', title: C.site + ' Asistan', sub: 'Emlak danışma hattı · 7/24',
      hi: 'Hoş geldiniz. Ben ' + C.site + ' Asistan. Satılık, kiralık ve günlük kiralık ilanları bulmanıza; tapu türleri ve alım masrafları hakkında bilgi almanıza yardımcı olabilirim. Size nasıl yardımcı olabilirim?',
      hiL: 'Hoş geldiniz. Bu ilanla ilgili sorularınızı yanıtlayabilirim: toplam masraflar, tapu türü, özellikler ya da görüntüleme randevusu. Size nasıl yardımcı olabilirim?',
      chips: ["Girne'de satılık 2+1 daire", 'Lefkoşa\'da kiralık ev arıyorum', 'Ev alırken masraflar ne tutar?', 'Emlakçıyım, ilan vermek istiyorum'],
      chipsL: ['Bu evin toplam masrafı ne olur?', 'Tapu türü ne demek?', 'Bu evi görmek istiyorum', 'Benzer ilanlar göster'],
      ph: 'Mesajınızı yazın…', send: 'Gönder', close: 'Kapat', wa: 'WhatsApp ile yazın', reset: 'Yeni sohbet', undo: 'Geri al', undoP: 'Önceki sohbete dön',
      note: 'Yapay zekâ ile yanıt verir, hata yapabilir. Kişisel bilgilerinizi sohbete yazmayın.',
      busy: 'Şu an yanıt veremiyorum. İsterseniz WhatsApp\'tan yazın.', many: 'Çok fazla mesaj gönderdiniz, biraz sonra tekrar deneyin.',
      fT: 'Size ulaşalım', fName: 'Ad soyad', fPhone: 'Telefon (WhatsApp)', fMail: 'E-posta (isteğe bağlı)', fNote: 'Kısa not',
      fCons: 'Bilgilerimin bu talep için ilan sahibine / emlakçılara iletilmesini kabul ediyorum.', fPriv: 'Aydınlatma metni',
      fSend: 'Gönder', fOk: 'Teşekkürler! Talebiniz iletildi, en kısa sürede size ulaşılacak.', fErr: 'Lütfen ad, telefon ve onay kutusunu doldurun.', fCap: 'Doğrulama başarısız, tekrar deneyin.'
    },
    en: {
      btn: C.site + ' Assistant', title: C.site + ' Assistant', sub: 'Property enquiries · 24/7',
      hi: 'Welcome. I am the ' + C.site + ' Assistant. I can help you find properties for sale, long-term and holiday rent, and answer questions about title deeds and buying costs. How may I help you?',
      hiL: 'Welcome. I can answer your questions about this listing: total costs, title deed type, features or arranging a viewing. How may I help you?',
      chips: ['2-bedroom flat for sale in Kyrenia', 'Looking for a rental in Nicosia', 'What are the buying costs?', 'I\'m an agent, I want to list'],
      chipsL: ['What would the total costs be?', 'What does the title deed type mean?', 'I\'d like to view this property', 'Show similar listings'],
      ph: 'Type your message…', send: 'Send', close: 'Close', wa: 'Message us on WhatsApp', reset: 'New chat', undo: 'Undo', undoP: 'Back to previous chat',
      note: 'AI answers may contain mistakes. Please don\'t share personal details in the chat.',
      busy: 'I can\'t answer right now. You can message us on WhatsApp.', many: 'Too many messages, please try again a little later.',
      fT: 'We\'ll get back to you', fName: 'Full name', fPhone: 'Phone (WhatsApp)', fMail: 'Email (optional)', fNote: 'Short note',
      fCons: 'I agree that my details are shared with the advertiser / agents for this request.', fPriv: 'Privacy notice',
      fSend: 'Send', fOk: 'Thank you! Your request was sent; you will be contacted soon.', fErr: 'Please fill in name, phone and the consent box.', fCap: 'Verification failed, please try again.'
    },
    ru: {
      btn: 'Ассистент ' + C.site, title: 'Ассистент ' + C.site, sub: 'Консультации по недвижимости · 24/7',
      hi: 'Добро пожаловать. Я ассистент ' + C.site + '. Помогу найти недвижимость для покупки, аренды и посуточной аренды, а также отвечу на вопросы о титулах и расходах при покупке. Чем могу помочь?',
      hiL: 'Добро пожаловать. Отвечу на вопросы об этом объекте: общие расходы, тип титула, характеристики или запись на просмотр. Чем могу помочь?',
      chips: ['Квартира 2+1 на продажу в Кирении', 'Ищу аренду в Никосии', 'Какие расходы при покупке?', 'Я агент, хочу разместить объявления'],
      chipsL: ['Какие будут общие расходы?', 'Что означает тип титула?', 'Хочу посмотреть этот объект', 'Показать похожие'],
      ph: 'Напишите сообщение…', send: 'Отправить', close: 'Закрыть', wa: 'Написать в WhatsApp', reset: 'Новый чат', undo: 'Отменить', undoP: 'Вернуться к прошлому чату',
      note: 'Ответы ИИ могут содержать ошибки. Не пишите личные данные в чат.',
      busy: 'Сейчас не могу ответить. Напишите нам в WhatsApp.', many: 'Слишком много сообщений, попробуйте чуть позже.',
      fT: 'Мы свяжемся с вами', fName: 'Имя и фамилия', fPhone: 'Телефон (WhatsApp)', fMail: 'E-mail (необязательно)', fNote: 'Короткая заметка',
      fCons: 'Согласен(на) на передачу моих данных автору объявления / агентам для этого запроса.', fPriv: 'Уведомление о конфиденциальности',
      fSend: 'Отправить', fOk: 'Спасибо! Запрос отправлен, с вами скоро свяжутся.', fErr: 'Заполните имя, телефон и отметьте согласие.', fCap: 'Проверка не пройдена, попробуйте ещё раз.'
    },
    de: {
      btn: C.site + ' Assistent', title: C.site + ' Assistent', sub: 'Immobilienberatung · 24/7',
      hi: 'Willkommen. Ich bin der ' + C.site + ' Assistent. Ich helfe Ihnen, Immobilien zum Kauf, zur Miete und als Ferienunterkunft zu finden, und beantworte Fragen zu Grundbuch und Kaufnebenkosten. Wie kann ich Ihnen helfen?',
      hiL: 'Willkommen. Ich beantworte Ihre Fragen zu diesem Angebot: Gesamtkosten, Grundbuchart, Ausstattung oder Besichtigungstermin. Wie kann ich Ihnen helfen?',
      chips: ['3-Zimmer-Wohnung kaufen in Kyrenia', 'Mietwohnung in Nikosia gesucht', 'Welche Kaufnebenkosten gibt es?', 'Ich bin Makler und möchte inserieren'],
      chipsL: ['Wie hoch wären die Gesamtkosten?', 'Was bedeutet die Grundbuchart?', 'Ich möchte besichtigen', 'Ähnliche Angebote zeigen'],
      ph: 'Nachricht schreiben…', send: 'Senden', close: 'Schließen', wa: 'Per WhatsApp schreiben', reset: 'Neuer Chat', undo: 'Rückgängig', undoP: 'Zurück zum vorherigen Chat',
      note: 'KI-Antworten können Fehler enthalten. Bitte keine persönlichen Daten in den Chat schreiben.',
      busy: 'Ich kann gerade nicht antworten. Schreiben Sie uns gern per WhatsApp.', many: 'Zu viele Nachrichten, bitte versuchen Sie es später erneut.',
      fT: 'Wir melden uns', fName: 'Name', fPhone: 'Telefon (WhatsApp)', fMail: 'E-Mail (optional)', fNote: 'Kurze Notiz',
      fCons: 'Ich bin einverstanden, dass meine Angaben für diese Anfrage an den Anbieter / Makler weitergegeben werden.', fPriv: 'Datenschutzhinweis',
      fSend: 'Senden', fOk: 'Danke! Ihre Anfrage wurde gesendet, wir melden uns bald.', fErr: 'Bitte Name, Telefon und Einwilligung ausfüllen.', fCap: 'Überprüfung fehlgeschlagen, bitte erneut versuchen.'
    },
    ar: {
      btn: 'مساعد ' + C.site, title: 'مساعد ' + C.site, sub: 'استشارات عقارية · على مدار الساعة',
      hi: 'أهلاً وسهلاً. أنا مساعد ' + C.site + '. يمكنني مساعدتك في العثور على عقارات للبيع والإيجار والإيجار اليومي، والإجابة عن أسئلة سندات الملكية وتكاليف الشراء. كيف يمكنني مساعدتك؟',
      hiL: 'أهلاً وسهلاً. يمكنني الإجابة عن أسئلتك حول هذا الإعلان: التكاليف الإجمالية، نوع سند الملكية، المواصفات أو ترتيب معاينة. كيف يمكنني مساعدتك؟',
      chips: ['شقة غرفتين للبيع في كيرينيا', 'أبحث عن إيجار في نيقوسيا', 'ما تكاليف الشراء؟', 'أنا وسيط وأريد نشر إعلانات'],
      chipsL: ['كم ستكون التكاليف الإجمالية؟', 'ماذا يعني نوع السند؟', 'أريد معاينة هذا العقار', 'اعرض إعلانات مشابهة'],
      ph: 'اكتب رسالتك…', send: 'إرسال', close: 'إغلاق', wa: 'راسلنا عبر واتساب', reset: 'محادثة جديدة', undo: 'تراجع', undoP: 'العودة إلى المحادثة السابقة',
      note: 'قد تحتوي إجابات الذكاء الاصطناعي على أخطاء. لا تكتب بياناتك الشخصية في المحادثة.',
      busy: 'لا أستطيع الرد الآن. يمكنك مراسلتنا عبر واتساب.', many: 'رسائل كثيرة، يرجى المحاولة لاحقاً.',
      fT: 'سنتواصل معك', fName: 'الاسم الكامل', fPhone: 'الهاتف (واتساب)', fMail: 'البريد الإلكتروني (اختياري)', fNote: 'ملاحظة قصيرة',
      fCons: 'أوافق على مشاركة بياناتي مع المعلن / الوسطاء لهذا الطلب.', fPriv: 'إشعار الخصوصية',
      fSend: 'إرسال', fOk: 'شكراً! تم إرسال طلبك وسيتم التواصل معك قريباً.', fErr: 'يرجى إدخال الاسم والهاتف والموافقة.', fCap: 'فشل التحقق، حاول مرة أخرى.'
    }
  };
  var t = T[L] || T.tr;
  var KEY = 'ec_asistan_v1';
  var st = { msgs: [], open: false, prev: null };
  try { var raw = sessionStorage.getItem(KEY); if (raw) st = JSON.parse(raw) || st; } catch (e) {}
  if (!Array.isArray(st.msgs)) st.msgs = [];
  function save() { try { sessionStorage.setItem(KEY, JSON.stringify({ msgs: st.msgs.slice(-30), open: st.open, prev: st.prev ? st.prev.slice(-30) : null, ilan: st.ilan || 0 })); } catch (e) {} }
  // Sorunu yöneticiye bildir (sunucu yanıt veremediğinde ya da yanıt bozuk geldiğinde)
  function report(where, status) {
    try { fetch(C.api + '/report', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ where: where, status: status || 0, lang: L, page: location.pathname, listing_id: C.listing || 0 }), credentials: 'same-origin', keepalive: true }).catch(function () {}); } catch (e) {}
  }
  // Yanıtı güvenle oku: JSON değilse j = null
  function readJ(r) { return r.text().then(function (tx) { var j = null; try { j = JSON.parse(tx); } catch (e) {} return { ok: r.ok && !!j, s: r.status, j: j }; }); }

  function h(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function okLink(u) { try { var x = new URL(u); return x.host === location.host || x.host === 'wa.me' || /(^|\.)adacasa\.com$/.test(x.host) || x.host === 't.me'; } catch (e) { return false; } }
  function fmt(s) {
    var out = esc(s).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>');
    out = out.replace(/https?:\/\/[^\s<]+[^\s<.,;:!?)\]'"]/g, function (u) {
      var raw = u.replace(/&amp;/g, '&');
      if (!okLink(raw)) return u;
      var lbl = raw.replace(/^https?:\/\/(www\.)?/, '');
      if (lbl.length > 42) lbl = lbl.slice(0, 40) + '…';
      var ext = !(new URL(raw).host === location.host);
      return '<a href="' + esc(raw) + '"' + (ext ? ' target="_blank" rel="noopener"' : '') + '>' + esc(lbl) + '</a>';
    });
    return out.replace(/\n/g, '<br>');
  }
  var I = {
    mic: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>',
    stop: '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="2"/></svg>',
    chat: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg>',
    x: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>',
    send: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>',
    wa: '<svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>',
    back: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14L4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>',
    rs: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>',
    house: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg>'
  };

  var root = h('div', 'eca');
  var btn = h('button', 'eca-btn', I.chat + '<span class="eca-lbl">' + esc(t.btn) + '</span><span class="eca-dot" aria-hidden="true"></span>');
  btn.type = 'button'; btn.setAttribute('aria-expanded', 'false'); btn.setAttribute('aria-controls', 'eca-panel'); btn.setAttribute('aria-label', t.btn);
  var panel = h('div', 'eca-panel'); panel.id = 'eca-panel'; panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-label', t.title);
  var head = h('div', 'eca-head', '<span class="eca-av">' + I.house + '</span><span class="eca-ht"><b>' + esc(t.title) + '</b><small>' + esc(t.sub) + '</small></span>');
  if (C.wa) { var wa = h('a', '', I.wa); wa.href = 'https://wa.me/' + C.wa; wa.target = '_blank'; wa.rel = 'noopener'; wa.title = wa.ariaLabel = t.wa; wa.setAttribute('aria-label', t.wa); head.appendChild(wa); }
  var ub = h('button', 'eca-undo'); ub.type = 'button';
  var rs = h('button', '', I.rs); rs.type = 'button'; rs.title = t.reset; rs.setAttribute('aria-label', t.reset); head.appendChild(rs);
  var xb = h('button', '', I.x); xb.type = 'button'; xb.title = t.close; xb.setAttribute('aria-label', t.close); head.appendChild(xb);
  var log = h('div', 'eca-log'); log.setAttribute('aria-live', 'polite');
  var foot = h('div', 'eca-foot');
  var inw = h('form', 'eca-in');
  var ta = h('textarea'); ta.rows = 1; ta.placeholder = t.ph; ta.maxLength = 1000; ta.setAttribute('aria-label', t.ph);
  var sb = h('button', '', I.send); sb.type = 'submit'; sb.setAttribute('aria-label', t.send);
  inw.appendChild(ta); inw.appendChild(sb);
  foot.appendChild(inw); foot.appendChild(h('p', 'eca-note', esc(t.note)));
  panel.appendChild(head); panel.appendChild(log); panel.appendChild(foot);
  root.appendChild(btn); root.appendChild(panel);
  document.body.appendChild(root);

  // İlan sayfasındaki alt çubuğun (.mbar) ve açık çerez çubuğunun üstüne çık
  function vis(e) { return e && e.offsetHeight && getComputedStyle(e).display !== 'none' && getComputedStyle(e).visibility !== 'hidden'; }
  function lift() {
    var up = 0, m = document.querySelector('.mbar'), cc = document.getElementById('cconsent');
    if (vis(m)) up = m.offsetHeight;
    if (vis(cc) && innerWidth > 560) { // telefonda çerez seçimi yapılana kadar balon çubuğun arkasında kalır
      var r = cc.getBoundingClientRect();
      if (r.right > innerWidth - 90) up = Math.max(up, innerHeight - r.top - 4);
    }
    root.style.setProperty('--eca-up', Math.max(0, Math.round(up)) + 'px');
  }
  // Telefonda ana sayfanın ilk ekranında arama kutusunun üstüne binmesin: biraz kaydırınca görünür
  var hero = document.querySelector('.sbox');
  function heroHide() { root.classList.toggle('eca-hide', !!hero && innerWidth <= 560 && scrollY < 160 && !root.classList.contains('open')); }
  heroHide(); window.addEventListener('scroll', heroHide, { passive: true }); window.addEventListener('resize', heroHide);
  lift(); window.addEventListener('resize', lift);
  document.addEventListener('click', function () { setTimeout(lift, 80); }, true);
  window.addEventListener('load', lift);
  var ccEl = document.getElementById('cconsent');
  if (ccEl && window.MutationObserver) new MutationObserver(lift).observe(ccEl, { attributes: true, attributeFilter: ['hidden', 'style', 'class'] });

  var busy = false;
  function scroll() { log.scrollTop = log.scrollHeight; }
  function addMsg(role, text, extra) {
    var e = h('div', 'eca-m ' + (role === 'user' ? 'u' : 'a') + (extra === 'err' ? ' err' : ''), role === 'user' ? esc(text).replace(/\n/g, '<br>') : fmt(text));
    log.appendChild(e); return e;
  }
  function addCards(cards) {
    if (!cards || !cards.length) return;
    var w = h('div', 'eca-cards');
    cards.forEach(function (c) {
      var a = h('a', 'eca-card');
      a.href = c.url;
      a.innerHTML = (c.img ? '<img src="' + esc(c.img) + '" alt="" loading="lazy">' : '<span class="eca-noimg"></span>') +
        '<div><b>' + esc(c.price_text) + '</b><span>' + esc(c.title) + '</span><small>' + esc([c.place, c.meta].filter(Boolean).join(' · ')) + '</small></div>';
      w.appendChild(a);
    });
    log.appendChild(w);
  }
  function addChips() {
    var w = h('div', 'eca-chips');
    (C.listing ? t.chipsL : t.chips).forEach(function (q) {
      var b = h('button', '', esc(q)); b.type = 'button';
      b.onclick = function () { w.remove(); send(q, true); };
      w.appendChild(b);
    });
    log.appendChild(w);
  }
  var tsLoaded = false;
  function turnstile(el) {
    if (!C.turnstile) return;
    function go() { try { el._tw = window.turnstile.render(el, { sitekey: C.turnstile, language: L }); } catch (e) {} }
    if (window.turnstile && window.turnstile.render) return go();
    if (!tsLoaded && !document.querySelector('script[src*="turnstile/v0"]')) {
      tsLoaded = true;
      var s = document.createElement('script');
      s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'; s.async = true;
      document.head.appendChild(s);
    }
    var n = 0, iv = setInterval(function () { if (window.turnstile && window.turnstile.render) { clearInterval(iv); go(); } else if (++n > 50) clearInterval(iv); }, 200);
  }
  function addForm(f) {
    var w = h('form', 'eca-form');
    w.innerHTML = '<b>' + esc(t.fT) + '</b>' +
      '<input name="name" autocomplete="name" placeholder="' + esc(t.fName) + '" aria-label="' + esc(t.fName) + '">' +
      '<input name="phone" type="tel" autocomplete="tel" placeholder="' + esc(t.fPhone) + '" aria-label="' + esc(t.fPhone) + '">' +
      '<input name="email" type="email" autocomplete="email" placeholder="' + esc(t.fMail) + '" aria-label="' + esc(t.fMail) + '">' +
      '<textarea name="note" maxlength="800" aria-label="' + esc(t.fNote) + '">' + esc(f.summary || '') + '</textarea>' +
      '<input class="eca-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">' +
      '<label class="ck"><input type="checkbox" name="consent" value="1"><span>' + esc(t.fCons) + (C.privacy ? ' <a href="' + esc(C.privacy) + '" target="_blank" rel="noopener">' + esc(t.fPriv) + '</a>' : '') + '</span></label>' +
      '<div class="eca-ts"></div><p class="eca-ferr" hidden></p><button type="submit">' + esc(t.fSend) + '</button>';
    log.appendChild(w);
    var tsEl = w.querySelector('.eca-ts');
    turnstile(tsEl);
    w.onsubmit = function (ev) {
      ev.preventDefault();
      var fe = w.querySelector('.eca-ferr');
      var d = { topic: f.topic, listing_id: f.listing_id, lang: L, name: w.name.value.trim(), phone: w.phone.value.trim(), email: w.email.value.trim(), note: w.note.value.trim(), website: w.website.value, consent: w.consent.checked ? 1 : 0 };
      if (!d.name || d.phone.replace(/\D/g, '').length < 7 || !d.consent) { fe.textContent = t.fErr; fe.hidden = false; return; }
      if (C.turnstile && window.turnstile && tsEl._tw !== undefined) d['cf-turnstile-response'] = window.turnstile.getResponse(tsEl._tw) || '';
      var b = w.querySelector('button'); b.disabled = true; fe.hidden = true;
      d.page = location.pathname;
      fetch(C.api + '/contact', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(d), credentials: 'same-origin' })
        .then(readJ)
        .then(function (r) {
          if (!r.j) report('form', r.s);
          if (r.ok) {
            w.replaceWith(addMsgEl(t.fOk));
            st.msgs.push({ role: 'assistant', content: t.fOk }); save(); scroll();
          } else {
            fe.textContent = r.j && r.j.code === 'ec_captcha' ? t.fCap : (r.s === 429 ? t.many : (r.s === 400 ? t.fErr : t.busy));
            fe.hidden = false; b.disabled = false;
            if (C.turnstile && window.turnstile && tsEl._tw !== undefined) try { window.turnstile.reset(tsEl._tw); } catch (e) {}
          }
        })
        .catch(function () { fe.textContent = t.busy; fe.hidden = false; b.disabled = false; report('form', 0); });
    };
    setTimeout(function () { w.name.focus(); }, 50);
  }
  function addMsgEl(text) { return h('div', 'eca-m a', fmt(text)); }

  function render() {
    log.innerHTML = '';
    addMsg('assistant', C.listing ? t.hiL : t.hi);
    if (C.audio) log.appendChild(playBtn('eca-lis', z.lis, 'panel'));
    st.msgs.forEach(function (m) { addMsg(m.role, m.content); if (m.cards) addCards(m.cards); });
    if (!st.msgs.length) addChips();
    scroll(); upd();
  }
  // "Geri al" düğmesi sohbetin en altında durur (yanlış dokunuşu tek dokunuşla geri almak için)
  function upd() {
    if (ub.parentNode) ub.parentNode.removeChild(ub);
    if (busy) return;
    var prev = !st.msgs.length && st.prev && st.prev.length;
    if (!st.msgs.length && !prev) return;
    ub.innerHTML = I.back + '<span>' + esc(prev ? t.undoP : t.undo) + '</span>';
    ub.title = prev ? t.undoP : t.undo;
    var alt = log.scrollHeight - log.scrollTop - log.clientHeight < 80; // en alttaysa düğme de görünsün
    log.appendChild(ub);
    if (alt) scroll();
  }
  // Geri al: son ziyaretçi mesajını ve ona verilen yanıtı siler. Sohbet boşsa "Yeni sohbet" ile silineni geri getirir.
  function undo() {
    if (busy) return;
    if (!st.msgs.length) { if (st.prev && st.prev.length) { st.msgs = st.prev; st.prev = null; save(); render(); } return; }
    var i = -1; st.msgs.forEach(function (m, k) { if (m.role === 'user') i = k; });
    if (i < 0) return;
    var last = st.msgs[i];
    st.msgs = st.msgs.slice(0, i); save(); render();
    if (!last.chip) { ta.value = last.content; grow(); }
    ta.focus();
  }

  function send(text, chip) {
    text = (text || '').trim();
    if (!text || busy) return;
    if (st.ilan && C.uye) return laSend(text);
    busy = true; sb.disabled = true; upd();
    st.prev = null;
    var laText = null;
    st.msgs.push(chip ? { role: 'user', content: text, chip: 1 } : { role: 'user', content: text }); save();
    addMsg('user', text); ta.value = ''; grow();
    var typing = h('div', 'eca-typing', '<i></i><i></i><i></i>'); log.appendChild(typing); scroll();
    var hist = st.msgs.map(function (m) {
      var c = m.content;
      if (m.cards && m.cards.length) c += '\n[shown listings: ' + m.cards.map(function (k) { return k.title + ' · ' + k.price_text + ' · ' + k.place + ' · ' + k.url; }).join(' | ') + ']';
      return { role: m.role, content: c.slice(0, 1150) };
    });
    fetch(C.api, { method: 'POST', headers: hdr(), body: JSON.stringify({ messages: hist.map(function (m) { return { role: m.role, content: m.content }; }), lang: L, listing_id: C.listing || 0, page: location.pathname }), credentials: 'same-origin' })
      .then(readJ)
      .then(function (r) {
        typing.remove();
        if (!r.j) report('chat', r.s); // sunucu hatası (PHP) ya da bozuk yanıt; bilinen hataları sunucu kendisi bildirir
        if (!r.ok) { addMsg('assistant', r.s === 429 && r.j && r.j.message === 'too_many' ? t.many : t.busy, 'err'); st.msgs.pop(); save(); return; }
        var m = { role: 'assistant', content: r.j.reply || '' };
        if (r.j.cards && r.j.cards.length) m.cards = r.j.cards;
        if (m.content) addMsg('assistant', m.content);
        addCards(m.cards);
        if (!m.content) m.content = '…';
        st.msgs.push(m); save();
        if (r.j.form) addForm(r.j.form);
        if (r.j.listing && C.uye) { st.ilan = 1; save(); laText = r.j.listing; }
      })
      .catch(function () { typing.remove(); addMsg('assistant', t.busy, 'err'); st.msgs.pop(); save(); report('chat', 0); })
      .then(function () { busy = false; sb.disabled = false; scroll(); upd(); if (laText) laSend(laText, true); });
  }
  function grow() { ta.style.height = 'auto'; ta.style.height = Math.min(120, ta.scrollHeight) + 'px'; }

  function open(v) {
    st.open = v; save();
    root.classList.toggle('open', v);
    btn.setAttribute('aria-expanded', v ? 'true' : 'false');
    if (v) { lift(); if (!log.childNodes.length) render(); scroll(); setTimeout(function () { if (window.matchMedia('(min-width: 561px)').matches) ta.focus(); }, 60); }
    else btn.focus();
  }
  btn.onclick = function () { open(true); };
  xb.onclick = function () { open(false); };
  rs.onclick = function () { if (busy) return; if (st.msgs.length) st.prev = st.msgs; st.msgs = []; save(); render(); };
  ub.onclick = undo;
  inw.onsubmit = function (e) { e.preventDefault(); send(ta.value); };
  ta.addEventListener('input', grow);
  ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); send(ta.value); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && st.open) open(false); });

  /* 1.50.0 görünürlük: tanıtım kartı (sesli tanıtım), dikkat animasyonu, ilan sayfası düğmesi, data-eca-open */
  var Z = {
    tr: { s: 'Asistan', fUp: 'Fotoğraf yükleniyor: %1/%2', fOk: '✅ %1 fotoğraf eklendi. İlanı yazarak ya da 🎤 ile anlatmaya devam edebilirsiniz.', fTy: 'Yalnız JPG, PNG ve WebP fotoğraflar yüklenebilir. Telefonunuz HEIC çekiyorsa kamera ayarından JPEG seçin.', onay: '✅ Onaylıyorum', onayT: 'Onaylıyorum', foto: '📷 Fotoğraf ekle', vaz: 'İlan eklemeyi bırak', vazM: 'Tamam. Taslağınız Panelim → İlan Asistanı bölümünde duruyor; istediğiniz zaman devam edebilirsiniz.', laErr: 'İlan asistanına şu an ulaşılamadı. Panelim → İlan Asistanı bölümünden devam edebilirsiniz.', lis: 'Sesli mesajı dinle', mic: 'Sesli mesaj gönder', micS: 'Kaydı bitir ve gönder', micW: 'Sesiniz yazıya çevriliyor…', micNo: 'Mikrofon izni verilmedi. Tarayıcı ayarlarından izin verip tekrar deneyin ya da yazın.',  w: "AdaCasa.com'a hoş geldiniz!", q: 'Merhaba, ben AdaCasa Asistan. Size nasıl yardımcı olabilirim?', play: 'Sesli mesaj', stop: 'Durdur', ara: 'İlan ara', ver: 'İlan ver', ask: 'Bu ilan hakkında asistana sorun', x: 'Kapat' },
    en: { s: 'Assistant', fUp: 'Uploading photo %1/%2', fOk: '✅ %1 photo(s) added. You can keep describing the property by typing or with 🎤.', fTy: 'Only JPG, PNG and WebP photos can be uploaded. If your phone saves HEIC, choose JPEG in the camera settings.', onay: '✅ I confirm', onayT: 'I confirm', foto: '📷 Add photos', vaz: 'Stop adding the listing', vazM: 'OK. Your draft is waiting in My Panel → Listing Assistant; you can continue any time.', laErr: 'The listing assistant cannot be reached right now. You can continue in My Panel → Listing Assistant.', lis: 'Listen to voice message', mic: 'Send a voice message', micS: 'Stop and send', micW: 'Transcribing your voice…', micNo: 'Microphone access was not allowed. Allow it in your browser settings and try again, or type.',  w: 'Welcome to AdaCasa.com!', q: "Hello, I'm the AdaCasa Assistant. How can I help you?", play: 'Voice message', stop: 'Stop', ara: 'Find a property', ver: 'List a property', ask: 'Ask the assistant about this property', x: 'Close' },
    ru: { s: 'Ассистент', fUp: 'Загрузка фото: %1/%2', fOk: '✅ Добавлено фото: %1. Продолжайте описывать объект текстом или голосом 🎤.', fTy: 'Можно загрузить только JPG, PNG и WebP. Если телефон снимает в HEIC, выберите JPEG в настройках камеры.', onay: '✅ Подтверждаю', onayT: 'Подтверждаю', foto: '📷 Добавить фото', vaz: 'Прекратить добавление', vazM: 'Хорошо. Черновик сохранён в разделе «Мой кабинет → Помощник объявлений», продолжить можно в любое время.', laErr: 'Помощник объявлений сейчас недоступен. Продолжите в разделе «Мой кабинет → Помощник объявлений».', lis: 'Прослушать голосовое сообщение', mic: 'Отправить голосовое сообщение', micS: 'Остановить и отправить', micW: 'Распознаём вашу речь…', micNo: 'Доступ к микрофону не разрешён. Разрешите его в настройках браузера или напишите текстом.',  w: 'Добро пожаловать на AdaCasa.com!', q: 'Здравствуйте, я ассистент AdaCasa. Чем могу помочь?', play: 'Голосовое сообщение', stop: 'Стоп', ara: 'Найти объявление', ver: 'Подать объявление', ask: 'Спросить ассистента об этом объекте', x: 'Закрыть' },
    de: { s: 'Assistent', fUp: 'Foto wird hochgeladen: %1/%2', fOk: '✅ Fotos hinzugefügt: %1. Beschreiben Sie das Objekt weiter per Text oder mit 🎤.', fTy: 'Nur JPG, PNG und WebP sind möglich. Falls Ihr Handy HEIC speichert, wählen Sie in den Kameraeinstellungen JPEG.', onay: '✅ Ich bestätige', onayT: 'Ich bestätige', foto: '📷 Fotos hinzufügen', vaz: 'Inserat abbrechen', vazM: 'In Ordnung. Ihr Entwurf liegt unter Mein Bereich → Inserat-Assistent; Sie können jederzeit weitermachen.', laErr: 'Der Inserat-Assistent ist gerade nicht erreichbar. Weiter unter Mein Bereich → Inserat-Assistent.', lis: 'Sprachnachricht anhören', mic: 'Sprachnachricht senden', micS: 'Beenden und senden', micW: 'Ihre Sprache wird erkannt…', micNo: 'Kein Mikrofonzugriff. Bitte in den Browsereinstellungen erlauben oder tippen.',  w: 'Willkommen bei AdaCasa.com!', q: 'Hallo, ich bin der AdaCasa Assistent. Wie kann ich Ihnen helfen?', play: 'Sprachnachricht', stop: 'Stopp', ara: 'Immobilie suchen', ver: 'Inserat aufgeben', ask: 'Den Assistenten zu diesem Objekt fragen', x: 'Schließen' },
    ar: { s: 'المساعد', fUp: 'جارٍ رفع الصورة %1/%2', fOk: '✅ تمت إضافة %1 من الصور. يمكنك متابعة وصف العقار كتابةً أو عبر 🎤.', fTy: 'يمكن رفع صور JPG وPNG وWebP فقط. إذا كان هاتفك يحفظ بصيغة HEIC فاختر JPEG من إعدادات الكاميرا.', onay: '✅ أوافق', onayT: 'أوافق', foto: '📷 أضف صورًا', vaz: 'إيقاف إضافة الإعلان', vazM: 'حسنًا. مسودتك محفوظة في لوحتي ← مساعد الإعلانات، ويمكنك المتابعة في أي وقت.', laErr: 'تعذر الوصول إلى مساعد الإعلانات الآن. تابع من لوحتي ← مساعد الإعلانات.', lis: 'استمع إلى الرسالة الصوتية', mic: 'أرسل رسالة صوتية', micS: 'إيقاف وإرسال', micW: 'جارٍ تحويل صوتك إلى نص…', micNo: 'لم يُسمح بالوصول إلى الميكروفون. اسمح به من إعدادات المتصفح أو اكتب رسالتك.',  w: 'أهلاً بك في AdaCasa.com!', q: 'مرحباً، أنا مساعد أداكاسا. كيف يمكنني مساعدتك؟', play: 'رسالة صوتية', stop: 'إيقاف', ara: 'ابحث عن عقار', ver: 'أضف إعلاناً', ask: 'اسأل المساعد عن هذا العقار', x: 'إغلاق' }
  };
  var z = Z[L] || Z.tr;
  btn.insertBefore(h('span', 'eca-lbs', esc(z.s)), btn.querySelector('.eca-dot'));
  var au = null, tz = null;
  var auFrom = '';
  function stopAu() {
    if (au) { au.pause(); au.currentTime = 0; }
    [].forEach.call(root.querySelectorAll('.eca-play.on'), function (b) { b.classList.remove('on'); b.lastChild.textContent = b.getAttribute('data-l'); });
  }
  /* Sesli karşılamayı çal/durdur; karttan başlatıldıysa bitince sohbet açılır */
  function playIntro(b, from) {
    if (!C.audio) return;
    if (!au) { au = new Audio(C.audio); au.preload = 'auto'; au.onended = function () { var f = auFrom; stopAu(); if (f === 'tz') openWith(''); else ta.focus(); }; }
    if (!au.paused) return stopAu();
    auFrom = from;
    au.play().then(function () { b.classList.add('on'); b.lastChild.textContent = z.stop; }).catch(function () {});
  }
  function playBtn(cls, label, from) {
    var b = h('button', cls + ' eca-play', '<span aria-hidden="true">🔊</span> <span>' + esc(label) + '</span>'); b.type = 'button';
    b.setAttribute('data-l', label); b.onclick = function () { playIntro(b, from); }; return b;
  }
  function hideTz(mark) {
    if (!tz) return; stopAu(); tz.remove(); tz = null;
    if (mark) { try { localStorage.setItem('ec_asistan_tz_x', String(Date.now())); } catch (e) {} }
  }
  function openWith(q) { hideTz(false); open(true); if (q) send(q, true); }
  function showTz() {
    if (st.open || tz || root.classList.contains('open')) return;
    var cb = document.getElementById('cconsent');
    if (vis(cb) && innerWidth <= 560) { setTimeout(showTz, 2500); return; } // telefonda çerez seçimi bekleniyor
    try {
      if (sessionStorage.getItem('ec_asistan_tz')) return;
      var x = +localStorage.getItem('ec_asistan_tz_x') || 0;
      if (Date.now() - x < 3 * 864e5) return; // kapatıldıysa 3 gün gösterme
      sessionStorage.setItem('ec_asistan_tz', '1');
    } catch (e) {}
    tz = h('div', 'eca-tz');
    tz.setAttribute('role', 'status'); if (C.audio && C.add) tz.className += ' eca-tz-3';
    tz.innerHTML = '<button type="button" class="eca-tz-x" aria-label="' + esc(z.x) + '">' + I.x + '</button>' +
      '<p><b>' + esc(z.w) + '</b><br>' + esc(z.q) + '</p><div class="eca-tz-b">' +
      (C.audio ? '<button type="button" class="eca-tz-p eca-play" data-l="' + esc(z.play) + '"><span aria-hidden="true">🔊</span> <span>' + esc(z.play) + '</span></button>' : '') +
      (C.add ? '<a class="eca-tz-ver" href="' + esc(C.add) + '">' + esc(z.ver) + '</a>' : '') +
      '<button type="button" class="eca-tz-go">' + esc(z.ara) + '</button></div>';
    root.insertBefore(tz, panel);
    tz.querySelector('.eca-tz-x').onclick = function () { hideTz(true); };
    tz.querySelector('.eca-tz-go').onclick = function () { openWith(''); };
    var p = tz.querySelector('.eca-tz-p');
    if (p) p.onclick = function () { playIntro(p, 'tz'); };
    setTimeout(function () { if (tz && (!au || au.paused)) hideTz(false); }, 30000);
  }
  var bo = btn.onclick; btn.onclick = function () { hideTz(false); bo(); };
  if (!st.open) {
    setTimeout(function () { btn.classList.add('eca-pulse'); }, 2500);
    setTimeout(showTz, C.listing ? 9000 : 6000);
  }
  // İlan sayfasında iletişim kutusuna düğme
  var side = C.listing && document.querySelector('#iletisim .panel');
  if (side) {
    var ab = h('button', 'eca-ask', I.chat + '<span>' + esc(z.ask) + '</span>'); ab.type = 'button';
    ab.onclick = function () { openWith(''); };
    side.appendChild(ab);
  }
  // Sitenin her yerinden açma: <a data-eca-open data-eca-q="...">
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('[data-eca-open]');
    if (!a) return; e.preventDefault(); openWith(a.getAttribute('data-eca-q') || '');
  });
  window.ecAsistanAc = openWith;

  /* İlan modu (İlan Asistanı'na bağlanır). 1.67: yanıtlar yalnız yazılı; sesli okuma kaldırıldı. */
  function hdr() { var o = { 'Content-Type': 'application/json' }; if (C.uye && C.nonce) o['X-WP-Nonce'] = C.nonce; return o; }
  function pushA(text) {
    var last = st.msgs[st.msgs.length - 1];
    if (last && last.role === 'assistant' && !last.cards) last.content += '\n\n' + text; else st.msgs.push({ role: 'assistant', content: text });
    save();
  }
  /* 1.67: ilan modunda fotoğraf doğrudan sohbetten yüklenir (İlan Asistanı ucu) */
  var fi = h('input'); fi.type = 'file'; fi.accept = 'image/jpeg,image/png,image/webp'; fi.multiple = true; fi.hidden = true; fi.className = 'eca-fi';
  root.appendChild(fi);
  fi.onchange = function () { var l = [].slice.call(fi.files || []); fi.value = ''; laFoto(l); };
  function laFoto(files) {
    if (!files.length || busy) return;
    var ok = files.filter(function (x) { return /^image\/(jpeg|png|webp)$/.test(x.type) || (!x.type && /\.(jpe?g|png|webp)$/i.test(x.name)); });
    if (ok.length < files.length) addMsg('assistant', z.fTy, 'err');
    if (!ok.length) { scroll(); return; }
    busy = true; sb.disabled = true; upd();
    var m = addMsg('assistant', ''), i = 0, n = 0, S = null;
    scroll();
    (function next() {
      if (i >= ok.length) {
        busy = false; sb.disabled = false; m.remove();
        if (n) { var tx = z.fOk.replace('%1', n); addMsg('assistant', tx); pushA(tx); }
        if (S && S.state !== 'processing') laChips(S);
        scroll(); upd(); return;
      }
      m.textContent = z.fUp.replace('%1', i + 1).replace('%2', ok.length);
      var fd = new FormData(); fd.append('photo', ok[i++]);
      fetch(C.la + '/photo?lang=' + encodeURIComponent(L), { method: 'POST', headers: C.nonce ? { 'X-WP-Nonce': C.nonce } : {}, body: fd, credentials: 'same-origin' })
        .then(readJ).then(function (r) { if (r.ok) { n++; S = r.j; } else addMsg('assistant', (r.j && r.j.message) || z.laErr, 'err'); })
        .catch(function () { addMsg('assistant', z.laErr, 'err'); }).then(next);
    })();
  }
  function rmLaChips() { [].forEach.call(log.querySelectorAll('.eca-la-ch'), function (e) { e.remove(); }); }
  function laChips(S) {
    rmLaChips();
    var w = h('div', 'eca-chips eca-la-ch');
    if (S.ask) { // "ilanı sil / yayından kaldır" onayı
      [[S.ask.act, S.ask.yes, S.ask.act === 'delete' ? 'eca-sil' : 'eca-ok'], ['keep', S.ask.no, '']].forEach(function (x) {
        var b = h('button', x[2], esc(x[1])); b.type = 'button';
        b.onclick = function () {
          if (busy) return; busy = true; rmLaChips();
          fetch(C.la + '/status?lang=' + encodeURIComponent(L), { method: 'POST', headers: hdr(), body: JSON.stringify({ act: x[0] }), credentials: 'same-origin' })
            .then(readJ).then(function (r) {
              var l = r.ok && (r.j.log || []).slice(-1)[0], m = l ? l.t : (r.j && r.j.message) || z.laErr;
              addMsg('assistant', m, r.ok ? '' : 'err'); pushA(m);
              if (r.ok && r.j.state === 'none') { st.ilan = 0; save(); } else if (r.ok) laChips(r.j);
            }).catch(function () { addMsg('assistant', z.laErr, 'err'); }).then(function () { busy = false; scroll(); upd(); });
        };
        w.appendChild(b);
      });
      log.appendChild(w); scroll(); return;
    }
    if (S.card && (S.state === 'preview' || S.state === 'editing')) {
      var ok = h('button', 'eca-ok', esc(z.onay)); ok.type = 'button'; ok.onclick = function () { laSend(z.onayT); }; w.appendChild(ok);
    }
    var f = h('button', 'eca-foto', esc(z.foto)); f.type = 'button'; f.onclick = function () { fi.click(); }; w.appendChild(f);
    var v = h('button', '', esc(z.vaz)); v.type = 'button';
    v.onclick = function () { st.ilan = 0; save(); rmLaChips(); addMsg('assistant', z.vazM); pushA(z.vazM); scroll(); };
    w.appendChild(v); log.appendChild(w); scroll();
  }
  function laSend(text, shownUser) {
    if (busy) return;
    busy = true; sb.disabled = true; upd(); rmLaChips();
    if (!shownUser) { st.msgs.push({ role: 'user', content: text }); save(); addMsg('user', text); ta.value = ''; grow(); }
    var typing = h('div', 'eca-typing', '<i></i><i></i><i></i>'); log.appendChild(typing); scroll();
    var seen = {}, tries = 0;
    function done() { typing.remove(); busy = false; sb.disabled = false; scroll(); upd(); }
    function fail(r) {
      addMsg('assistant', (r && r.j && r.j.message) || z.laErr, 'err');
      if (r && (r.s === 401 || r.s === 403)) { st.ilan = 0; save(); }
      done();
    }
    function show(S) {
      var lg = S.log || [], i = -1;
      var lu = -1; lg.forEach(function (l, k) { if (l.r === 'u') { lu = k; if (String(l.t).trim() === String(text).trim()) i = k; } });
      if (i < 0) i = lu;
      var nw = i < 0 ? [] : lg.slice(i + 1).filter(function (l) { return l.r === 'a'; });
      nw.forEach(function (l) {
        var key = (l.at || '') + '|' + l.t;
        if (seen[key] || /^⏳/.test(l.t)) return;
        seen[key] = 1;
        addMsg('assistant', l.t, l.k === 'err' ? 'err' : ''); pushA(l.t);
      });
      if (S.state === 'processing' && ++tries < 120) {
        setTimeout(function () {
          fetch(C.la + '?lang=' + encodeURIComponent(L), { headers: hdr(), credentials: 'same-origin' }).then(readJ)
            .then(function (r) { if (r.ok) show(r.j); else fail(r); }).catch(function () { fail(null); });
        }, 2000);
        return;
      }
      if (S.state === 'done' || S.state === 'none') { st.ilan = 0; save(); done(); return; }
      done(); laChips(S);
    }
    fetch(C.la + '/message?lang=' + encodeURIComponent(L), { method: 'POST', headers: hdr(), body: JSON.stringify({ text: text }), credentials: 'same-origin' })
      .then(readJ).then(function (r) { if (r.ok) show(r.j); else fail(r); }).catch(function () { fail(null); });
  }

  /* 1.51.0 sesli mesaj: kayıt → /assistant/voice (Whisper) → yazı olarak gönderilir; ses saklanmaz */
  if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder) {
    var MIME = '';
    if (MediaRecorder.isTypeSupported) ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus'].some(function (m) { if (MediaRecorder.isTypeSupported(m)) { MIME = m; return true; } return false; });
    var mb = h('button', 'eca-mic', I.mic); mb.type = 'button'; mb.title = z.mic; mb.setAttribute('aria-label', z.mic);
    inw.insertBefore(mb, sb);
    var mr = null, chunks = [], tmr = null, mst = null;
    var micState = function (k) {
      mb.className = 'eca-mic' + (k ? ' ' + k : ''); mb.innerHTML = k === 'rec' ? I.stop : I.mic;
      mb.title = k === 'rec' ? z.micS : z.mic; mb.setAttribute('aria-label', mb.title); mb.disabled = k === 'wait';
      ta.disabled = !!k; ta.placeholder = k === 'wait' ? z.micW : (k === 'rec' ? '● 0:00 · ' + z.micS : t.ph);
    };
    var upload = function (blob) {
      if (blob.size < 1500) { micState(''); return; }
      micState('wait');
      fetch(C.api + '/voice?lang=' + encodeURIComponent(L), { method: 'POST', headers: { 'Content-Type': blob.type || 'application/octet-stream' }, body: blob, credentials: 'same-origin' })
        .then(readJ).then(function (r) {
          micState('');
          if (r.ok && r.j.text) send(r.j.text);
          else { addMsg('assistant', (r.j && r.j.message) || t.busy, 'err'); scroll(); }
        })
        .catch(function () { micState(''); addMsg('assistant', t.busy, 'err'); scroll(); });
    };
    mb.onclick = function () {
      if (mr && mr.state === 'recording') { mr.stop(); return; }
      if (busy) return;
      stopAu();
      navigator.mediaDevices.getUserMedia({ audio: true }).then(function (stream) {
        mst = stream; chunks = [];
        try { mr = MIME ? new MediaRecorder(stream, { mimeType: MIME }) : new MediaRecorder(stream); } catch (e) { mr = new MediaRecorder(stream); }
        mr.ondataavailable = function (e) { if (e.data && e.data.size) chunks.push(e.data); };
        mr.onstop = function () {
          clearInterval(tmr); mst.getTracks().forEach(function (x) { x.stop(); });
          upload(new Blob(chunks, { type: mr.mimeType || MIME || 'audio/webm' }));
        };
        mr.start(); micState('rec');
        var t0 = Date.now();
        tmr = setInterval(function () {
          var sec = Math.floor((Date.now() - t0) / 1000);
          ta.placeholder = '● ' + Math.floor(sec / 60) + ':' + ('0' + sec % 60).slice(-2) + ' · ' + z.micS;
          if (sec >= 60 && mr.state === 'recording') mr.stop();
        }, 500);
      }).catch(function () { addMsg('assistant', z.micNo, 'err'); scroll(); });
    };
  }
  if (st.open && window.matchMedia('(min-width: 561px)').matches) open(true);
})();
