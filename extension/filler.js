/* Form doldurma motoru. Sitenin formunu bilmeden çalışır: önce ayardaki CSS seçicilerine, bulamazsa
   alanın etiket (label) metnine bakar. Değeri, sitenin kendi JavaScript'i fark etsin diye "gerçek kullanıcı"
   gibi yazar (input/change olayları). Hiçbir zaman formu göndermez ve "Yayınla"ya basmaz. */
(function (root) {
  'use strict';
  function norm(s) {
    return String(s || '').toLocaleLowerCase('tr').replace(/[ıİ]/g, 'i').replace(/[şŞ]/g, 's').replace(/[ğĞ]/g, 'g').replace(/[üÜ]/g, 'u').replace(/[öÖ]/g, 'o').replace(/[çÇ]/g, 'c').replace(/[²]/g, '2').replace(/[^a-z0-9+]+/g, ' ').trim();
  }
  function visible(el) { return !!(el && (el.offsetWidth || el.offsetHeight || el.getClientRects().length)) || (el && el.type === 'file'); }

  /** Etiket metninden alan bulur: <label for>, label içindeki alan, aynı kutudaki ilk alan, placeholder, aria-label */
  function byLabel(doc, labels, tags) {
    tags = tags || 'input:not([type=hidden]):not([type=checkbox]):not([type=radio]),select,textarea';
    var wanted = labels.map(norm);
    var match = function (t) { t = norm(t); return t && wanted.some(function (w) { return t === w || t.indexOf(w) === 0 || (w.length > 3 && t.indexOf(w) > -1); }); };
    var fields = Array.prototype.slice.call(doc.querySelectorAll(tags));
    for (var i = 0; i < fields.length; i++) {
      var f = fields[i];
      if (match(f.getAttribute('placeholder')) || match(f.getAttribute('aria-label')) || match(f.getAttribute('name'))) return f;
    }
    var lbls = Array.prototype.slice.call(doc.querySelectorAll('label, .form-label, .label, dt, th, legend, span, div'));
    for (var j = 0; j < lbls.length; j++) {
      var l = lbls[j];
      if (l.children.length > 3) continue;
      var own = l.childNodes.length ? Array.prototype.map.call(l.childNodes, function (n) { return n.nodeType === 3 ? n.textContent : (n.tagName === 'SPAN' || n.tagName === 'B' || n.tagName === 'STRONG' ? n.textContent : ''); }).join(' ') : l.textContent;
      if (!match(own.replace(/\*/g, ''))) continue;
      if (l.htmlFor) { var t = doc.getElementById(l.htmlFor); if (t) return t; }
      var inside = l.querySelector(tags); if (inside) return inside;
      var box = l.parentElement;
      for (var k = 0; k < 3 && box; k++, box = box.parentElement) { var near = box.querySelector(tags); if (near) return near; }
    }
    return null;
  }

  function find(doc, spec, tags) {
    if (!spec) return null;
    var first = null;
    for (var i = 0; i < (spec.selectors || []).length; i++) {
      try {
        var all = doc.querySelectorAll(spec.selectors[i]);
        for (var j = 0; j < all.length; j++) { if (visible(all[j]) || richEditor(all[j])) return all[j]; if (!first) first = all[j]; }
      } catch (e) {}
    }
    if (first) return first;
    return spec.labels ? byLabel(doc, spec.labels, tags) : null;
  }

  /** Gizli textarea'nın yanında wysihtml5 gibi iframe editörü varsa onu döndürür */
  function richEditor(el) {
    if (!el || el.tagName !== 'TEXTAREA') return null;
    var box = el.parentElement;
    var fr = box && box.querySelector('iframe.wysihtml5-sandbox, iframe[class*="wysihtml"]');
    if (fr) return fr;
    // Summernote: textarea gizli, hemen ardından .note-editor > .note-editable
    var sib = el.nextElementSibling;
    if (sib && sib.classList && sib.classList.contains('note-editor')) return sib.querySelector('.note-editable');
    return null;
  }
  function escHtml(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
  function textToHtml(t) {
    return String(t).trim().split(/\n{2,}/).map(function (p) { return '<p>' + escHtml(p).replace(/\n/g, '<br>') + '</p>'; }).join('');
  }

  /** React/Vue gibi kütüphanelerin değeri görmesi için yerel setter kullanılır */
  function setValue(el, v) {
    var proto = el.tagName === 'TEXTAREA' ? HTMLTextAreaElement.prototype : el.tagName === 'SELECT' ? HTMLSelectElement.prototype : HTMLInputElement.prototype;
    var setter = Object.getOwnPropertyDescriptor(proto, 'value').set;
    var fr = richEditor(el);
    if (fr) {
      // Editör gönderirken iframe içeriğini textarea'ya yazar: ikisine de koy
      var html = textToHtml(v);
      setter.call(el, html);
      try {
        var b = fr.tagName === 'IFRAME' ? fr.contentDocument && fr.contentDocument.body : fr;
        if (b) { b.innerHTML = html; b.dispatchEvent(new Event('input', { bubbles: true })); b.dispatchEvent(new Event('keyup', { bubbles: true })); }
      } catch (e) {}
      el.dispatchEvent(new Event('change', { bubbles: true }));
      return;
    }
    el.focus && el.focus();
    setter.call(el, v);
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
    el.blur && el.blur();
  }

  /** Seçim kutusunda metne / değere göre seçenek seçer. candidates: denenecek metinler */
  function choose(el, candidates) {
    var opts = Array.prototype.slice.call(el.options || []);
    var c = candidates.map(norm).filter(Boolean);
    var hit = null;
    c.some(function (w) { hit = opts.find(function (o) { return norm(o.textContent) === w || (norm(o.value) === w && (o.value.charAt(0) !== '-' || w.charAt(0) === '-')); }); return !!hit; });
    if (!hit) c.some(function (w) { hit = opts.find(function (o) { var t = norm(o.textContent); return t && (t.indexOf(w) === 0 || (w.length > 2 && t.indexOf(w) > -1)); }); return !!hit; });
    if (!hit) return false;
    setValue(el, hit.value);
    return true;
  }

  function clickRadio(doc, spec, value) {
    var sel = spec.radio[value];
    if (!sel) return 'none';
    var el = doc.querySelector(sel);
    if (!el) return 'missing';
    if (el.disabled) return 'nomatch';
    var lb = el.id && doc.querySelector('label[for="' + CSS.escape(el.id) + '"]');
    if (!visible(el) && !visible(lb) && !visible(el.closest('label'))) return 'none';
    if (!el.checked) el.click();
    return 'ok';
  }

  /** Bina yaşı: sayı ve aralık ("6 - 10", "26+") adayları */
  function ageCands(year) {
    if (!year) return null;
    var a = new Date().getFullYear() - Number(year);
    if (a < 0) return ['Proje Aşamasında', 'İnşaat Halinde', 'Proje', 'Yapım aşamasında'];
    if (a <= 5) return [String(a)];
    var r = [[6, 10], [11, 15], [16, 20], [21, 25]];
    for (var i = 0; i < r.length; i++) if (a >= r[i][0] && a <= r[i][1]) return [r[i][0] + ' - ' + r[i][1], String(r[i][0])];
    return ['26+', String(a)];
  }

  /** "3+1" → salon sayısı "1"; "1+0" (stüdyo) → "0"; 4'ten fazla → "99" */
  function livingRooms(rooms) {
    var m = /^\s*\d+\s*\+\s*(\d+)/.exec(rooms || '');
    if (!m) return null;
    return Number(m[1]) > 4 ? '99' : m[1];
  }

  function fillOne(el, value, spec) {
    if (!el || value === null || value === undefined || value === '') return 'skip';
    var cands = [String(value)];
    if (Array.isArray(value)) cands = value.map(String);
    else if (spec && spec.map && spec.map[value]) cands = spec.map[value].concat(cands);
    if (el.tagName === 'SELECT') return choose(el, cands) ? 'ok' : 'nomatch';
    if (el.type === 'radio' || el.type === 'checkbox') return 'skip';
    if (Array.isArray(value)) value = value[0];
    else if (spec && spec.map && spec.map[value]) value = spec.map[value][0];
    setValue(el, String(value));
    return 'ok';
  }

  /** Özellik onay kutuları: Türkçe adlarına göre işaretler */
  function checkFeatures(doc, labels) {
    var n = 0;
    var boxes = Array.prototype.slice.call(doc.querySelectorAll('input[type=checkbox]'));
    labels.forEach(function (lbl) {
      var w = norm(lbl);
      var cb = boxes.find(function (b) {
        var l = b.id && doc.querySelector('label[for="' + CSS.escape(b.id) + '"]');
        var t = norm((l && l.textContent) || (b.closest('label') && b.closest('label').textContent) || (b.parentElement && b.parentElement.textContent) || b.value);
        return t && (t === w || t.indexOf(w) === 0 || w.indexOf(t) === 0);
      });
      if (cb && !cb.checked) { cb.click(); n++; }
    });
    return n;
  }

  /** Fotoğrafları dosya alanına yerleştirir (File nesneleri) */
  function putFiles(input, files) {
    var dt = new DataTransfer();
    files.forEach(function (f) { dt.items.add(f); });
    input.files = dt.files;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.dispatchEvent(new Event('change', { bubbles: true }));
    return files.length;
  }

  function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

  /**
   * İlanı formda doldurur. data: /ext/listing cevabı; site: /ext/config sites[x]; lang: metin dili
   * onlyEmpty: çok adımlı formlarda dolu alanlara dokunma. @return Promise<{filled:[],missing:[],nomatch:[]}>
   */
  function fill(doc, data, site, opt) {
    opt = opt || {};
    var lang = opt.lang || 'tr';
    var t = (data.i18n && (data.i18n[lang] || data.i18n.tr)) || { title: data.title, description: data.description };
    var values = {
      title: t.title, description: t.description, price: Math.round(data.price), currency: data.currency, mode: data.mode,
      subtype: data.subtype, city: data.city, district: data.district, rooms: data.rooms, baths: data.baths, area_m2: data.area_m2,
      deed_type: data.deed_type, floor: data.floor, total_floors: data.total_floors, year_built: data.year_built,
      rent_term: data.rent_term ? String(data.rent_term) : null,
      min_term: data.mode === 'rent' && (data.rent_term === 6 || data.rent_term === 12) ? String(data.rent_term) : null,
      min_stay: data.mode === 'daily' && data.min_nights ? String(data.min_nights) : null,
      in_site: (data.features || []).indexOf('site_icinde') > -1 ? '1' : null,
      swap: data.mode === 'sale' ? ((data.features || []).indexOf('takas') > -1 ? '1' : '0') : null,
      kat_karsiligi: data.ptype === 'arsa' ? ((data.features || []).indexOf('kat_karsiligi') > -1 ? '1' : '0') : null,
      zoning_ratio: data.ptype === 'arsa' && data.zoning_ratio ? String(data.zoning_ratio).replace('.', ',').replace(/,0$/, '') : null,
      floor_permit: data.ptype === 'arsa' && data.floor_permit ? String(data.floor_permit) : null,
      fee_amount: data.fee_type === 'amount' && data.fee_amount ? Math.round(data.fee_amount) : null,
      fee_currency: data.fee_type === 'amount' && data.fee_amount ? data.currency : null,
      furnished: data.furnished === null || data.furnished === undefined ? null : (data.furnished ? '1' : '0'),
      ptype: data.ptype, ref: data.id ? 'AdaCasa #' + data.id : null, age: ageCands(data.year_built),
      bedrooms: data.rooms ? (/^1\+0/.test(data.rooms) ? '0' : String(parseInt(data.rooms, 10))) : null,
      living: livingRooms(data.rooms),
      latlon: data.lat && data.lng ? data.lat + ',' + data.lng : null,
      cleaning_fee: null, guests: null
    };
    ['en', 'ru', 'de', 'ar'].forEach(function (l) {
      var x = data.i18n && data.i18n[l];
      if (x && l !== lang) { values['title_' + l] = x.title; values['description_' + l] = x.description; }
    });
    var rep = { filled: [], missing: [], nomatch: [] };
    var order = Object.keys(site.fields).filter(function (k) { return k !== 'photos'; });
    // "after" bağımlılığı olan alanlar (ör. bölge şehirden sonra yüklenir) sona
    var rank = function (k) { var s = site.fields[k]; return s.settle ? 0 : s.after ? 2 : 1; };
    order.sort(function (a, b) { return rank(a) - rank(b); });
    var chain = Promise.resolve();
    order.forEach(function (k) {
      chain = chain.then(function () {
        var spec = site.fields[k];
        if (values[k] === null || values[k] === undefined || values[k] === '') {
          var ae = spec.ask && (!spec.ask_modes || spec.ask_modes.indexOf(data.mode) > -1) && find(doc, spec);
          if (ae && visible(ae)) rep.ask = (rep.ask || []).concat(spec.ask);
          return;
        }
        var go = function () {
          if (spec.radio) { var rr = clickRadio(doc, spec, values[k]); if (rr === 'ok') rep.filled.push(k); else if (rr === 'missing') rep.missing.push(k); else if (rr === 'nomatch') rep.nomatch.push(k); return; }
          var el = find(doc, spec);
          if (!el) { rep.missing.push(k); return; }
          if (opt.onlyEmpty && el.value && el.tagName !== 'SELECT') return;
          var r = fillOne(el, values[k], spec);
          if (r === 'ok') { rep.filled.push(k); el.classList.add('eia-filled'); } else if (r === 'nomatch') rep.nomatch.push(k);
        };
        var p = spec.after ? wait(spec.wait || 1200).then(go) : Promise.resolve(go());
        return spec.settle ? p.then(function () { return wait(spec.settle); }) : p;
      });
    });
    return chain.then(function () {
      var fmap = site.features && site.features.map;
      if (fmap) {
        rep.features = 0;
        (data.features || []).forEach(function (k) {
          var cb = fmap[k] && doc.querySelector(fmap[k]);
          if (cb && !cb.checked) { cb.click(); rep.features++; }
        });
      } else {
        var feats = Object.keys(data.feature_labels || {}).map(function (k) { return data.feature_labels[k][lang] || data.feature_labels[k].tr; });
        rep.features = feats.length ? checkFeatures(doc, feats) : 0;
      }
      return rep;
    });
  }

  root.EIA = { fill: fill, find: find, byLabel: byLabel, putFiles: putFiles, choose: choose, norm: norm, visible: visible };
})(typeof window !== 'undefined' ? window : this);
