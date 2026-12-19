/* AdaCasa ilan vitrini yerleştirme betiği. Kullanım:
   <div data-adacasa-vitrin="ofis-adi" data-dil="tr" data-tur="all" data-para="GBP" data-adet="12"></div>
   <script async src="https://adacasa.com/wp-content/plugins/adacasa-core/assets/vitrin.js"></script> */
(function () {
  var s = document.currentScript || document.querySelector('script[src*="adacasa-core/assets/vitrin.js"]');
  var base = s ? s.src.replace(/wp-content\/plugins\/adacasa-core\/assets\/vitrin\.js.*$/, '') : 'https://adacasa.com/';
  var frames = [];
  function mount(el) {
    if (el.getAttribute('data-adacasa-yuklendi')) return;
    el.setAttribute('data-adacasa-yuklendi', '1');
    var q = '?ec_vitrin=' + encodeURIComponent(el.getAttribute('data-adacasa-vitrin') || '') +
      '&dil=' + encodeURIComponent(el.getAttribute('data-dil') || 'tr') +
      '&tur=' + encodeURIComponent(el.getAttribute('data-tur') || 'all') +
      '&para=' + encodeURIComponent(el.getAttribute('data-para') || 'GBP') +
      '&n=' + encodeURIComponent(el.getAttribute('data-adet') || '12');
    var f = document.createElement('iframe');
    f.src = base + q;
    f.title = 'AdaCasa';
    f.loading = 'lazy';
    f.style.cssText = 'width:100%;border:0;display:block;height:160px;overflow:hidden';
    f.setAttribute('scrolling', 'no');
    el.appendChild(f);
    frames.push([f, q]);
  }
  window.addEventListener('message', function (e) {
    var d = e.data;
    if (!d || !d.adacasaVitrin || base.indexOf(e.origin) !== 0) return;
    frames.forEach(function (x) { if (x[1] === d.adacasaVitrin && x[0].contentWindow === e.source) x[0].style.height = (Number(d.h) || 160) + 'px'; });
  });
  function run() { Array.prototype.forEach.call(document.querySelectorAll('[data-adacasa-vitrin]'), mount); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();
