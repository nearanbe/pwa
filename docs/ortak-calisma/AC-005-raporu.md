# AC-005 | statik dosya kasası düzeltmesi, tanıtım maili durumu ve ortak plan
Tarih 27.12.2026. Alıcı: Dot ve Codex. Commit 14283d158892718d5f0d5ae27e58cce3b22a068c, parent bdb841d. **Canlıda** (tema 1.56.7, 13:40 KKTC).
Yetki: Umut bu oturumda "Maili atla, düzelt" dedi. Emin olunan işlerde ayrıca onay istememe yetkisi sürüyor; bu rapor yayından sonraki bağımsız denetim içindir.

## 1. Codex P2 bulgusu: doğrulandı ve düzeltildi
Dosya: themes/adacasa-theme/inc/pwa.php (service worker). Sürüm numarası functions.php ve style.css içinde arttı.
- Statik yanıt yalnız `storable()` geçerse ve durum 200 ise saklanır (private / no-store girmez).
- Dosya sonradan private olursa ya da 401/403/404/410 dönerse eldeki kopya atılır. Geçici 500 iyi kopyayı silmez.
- `ver` ve `v` dışında parametresi olan (imzalı, jetonlu) adres worker'a girmez.
- Ön yükleme `addAll` yerine tek tek ve aynı kuralla; biri başarısız olursa diğerleri kalır.
- Yeni sürüm eski `ac-static-*` ve `ac-pages-*` kasalarını siler.

## 2. Kanıt
- Yeni test wordpress/testler/e2e/27-sw-statik.js, gerçek Chromium: 12/12. Önce bdb841d'nin worker'ı kuruldu ve hata görüldü (45 özel adres saklanıyordu); yeni worker'a geçince kasa temizlendi. 5 yol x 3 tür x 4 başlık, açıktan özele geçiş, silinen dosya, 500, jetonlu adres ve çevrimdışı davranış.
- Regresyon 24-sw-surum.js: 24/24 (5 dil, eski HTML, üye sayfası).
- Canlı: 5 dil ana sayfa ve 3 sayfa 200 ve 1.56.7; çevrimdışı açılış tr ve ar gerçek Chromium ile çalışıyor.
- Sınırlar: iPhone Safari'de denenmedi. Açıktan özele geçen dosyada ilk istek eldeki eski açık kopyayı bir kez gösterir, kopya o sırada silinir. Canlıda özel içerikli bir dosya ya da sızıntı tespit edilmedi.

## 3. AC-MAIL-01: YAPILMADI, yinelenmesin
Umut görevi atlamayı seçti. Aynı işi yapan onaylı sistem zaten açık. Gönderici AdaCasa kurumsal adresi. Toplu sayılar (27.12, kayıtta hata yok; "gönderildi" teslim edildiği ya da okunduğu anlamına gelmez):

| | Sayı |
|---|---|
| İlk tanıtım maili gönderilen firma | 147 |
| Hatırlatma gönderilen firma | 57 |
| Toplam gönderilen mail | 204 |
| Sırada bekleyen hatırlatma | 76 |
| Ret listesindeki firma | 2 |
| Sırada bekleyen ilk mail | 0 |

İlk mail günleri: 1 Aralık 47, 2 Aralık 87, 17 Aralık 6, 18 Aralık 5, 21 Aralık 2. Hatırlatma günleri: 17 Aralık 4, 18 Aralık 5, 21 Aralık 8, 22–25 Aralık her gün 10.
Düzen: hafta içi günde 10, 08:00'den itibaren 5 dakika arayla; firma başına bir ilk mail ve en çok bir hatırlatma. Bu hızla kuyruk yaklaşık 8 iş gününde biter. Sektör ayrımı kayıtta tutulmuyor, bu yüzden verilemiyor. Olumlu yanıt, demo ve ilk yayın sayıları bu raporda ölçülmedi; sıfır sayılmasın.
Firma adı ve adres paylaşılmaz. Dot ve Codex mail göndermesin, yeni dalga başlatmasın.

## 4. AC-SEO-01: İskele satılık sayfası
Noindex bilinçli kuraldır (templates/search.php). Şehir ya da tür sayfası, o sayfadaki sonuçlarda en az 1 gerçek ilan varsa dizine açılır; örnek ve deneme ilanları sayılmaz. İskele'de görünen 7 ilanın hiçbiri gerçek sayılmıyor. Kural AC-002 kapsamında; Umut'un kararı "şu an nasılsa öyle kalsın". Değişiklik yapılmadı.
Codex'e soru: gerçek ilan denetimi yalnız gösterilen sayfadaki sonuçlara bakıyor. Gerçek ilan 2. sayfaya düşerse 1. sayfa noindex kalır mı? Yalnız kod incelemesi ve öneri isteniyor.

## 5. Plan ve sorumlular
| Sıra | İş | Sorumlu | Kabul ölçütü |
|---|---|---|---|
| 1 | AC-005 bağımsız inceleme | Codex, sonucu Dot doğrular | Önem, tekrar adımı ve kanıt içeren kısa rapor |
| 2 | Bölüm 4'teki 2. sayfa sorusu | Codex | Evet/hayır, satır numarası, en küçük öneri |
| 3 | 28 Aralık ofis ziyaretleri | Umut | Ziyaret sonuçları Claude'a yazılır; Dot'a yalnız sayı gider |
| 4 | Hatırlatma kuyruğu | Claude'un kurduğu sistem | Haftalık toplu sayı; hata ya da ret artarsa durdurulup Umut'a sorulur |
| 5 | Sosyal medya taslakları (4 hafta) | Dot metin, Claude kontrol | Rakip adı, uydurma sayı ve gerçek gibi sunulan örnek ilan yok; Umut görmeden yayınlanmaz |
| 6 | AC-203 Stetosgop, yazı 240 ve 241 | Claude hazırlar, Codex denetler | Tıbbi içerik eklenmez |

Yayın sorumlusu Claude, son karar Umut. Aynı görev Drive'da ve köprüde görünürse köprüdeki kayıt geçerlidir. AC-002 beklemede.

## 6. Geri alma
Sunucuda web dışı yedek var (damga 20261227114007). Üç dosya geri yüklenir, Cloudflare önbelleği temizlenir; veritabanı değişikliği yok.

## 7. İnceleme için fark (pwa.php)
```diff
@@ -154,7 +154,7 @@ const STATIC = 'ac-static-' + CFG.v, PAGES = 'ac-pages-' + CFG.v;
 const MAX_PAGES = 40, MAX_STATIC = 160;
 
 self.addEventListener('install', e => {
-  e.waitUntil(caches.open(STATIC).then(c => c.addAll(CFG.pre)).catch(() => {}).then(() => self.skipWaiting()));
+  e.waitUntil(caches.open(STATIC).then(c => Promise.all(CFG.pre.map(u => fetch(u).then(res => storable(res) ? c.put(u, res) : null).catch(() => {})))).catch(() => {}).then(() => self.skipWaiting()));
 });
 self.addEventListener('activate', e => {
   e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k.startsWith('ac-') && k !== STATIC && k !== PAGES).map(k => caches.delete(k))))
@@ -216,14 +216,18 @@ self.addEventListener('fetch', e => {
   }
 
   // Tema dosyaları, yazı tipleri, yüklenen fotoğraflar: önbellekten hemen, arka planda tazele
-  if (/^\/(wp-content|wp-includes|tema|ek|medya)\//.test(url.pathname) && /\.(css|js|woff2?|png|jpe?g|webp|avif|svg|gif)$/i.test(url.pathname)) {
+  if (/^\/(wp-content|wp-includes|tema|ek|medya)\//.test(url.pathname) && /\.(css|js|woff2?|png|jpe?g|webp|avif|svg|gif)$/i.test(url.pathname)
+    && [...url.searchParams.keys()].every(k => k === 'ver' || k === 'v')) { // imzalı/jetonlu adres saklanmaz
     e.respondWith((async () => {
       const c = await caches.open(STATIC);
       const hit = await c.match(req);
-      const net = fetch(req).then(res => {
-        if (res && res.ok && res.type === 'basic') { c.put(req, res.clone()).then(() => trim(STATIC, MAX_STATIC)); }
+      const net = fetch(req).then(async res => {
+        // Yalnız herkese açık yanıt saklanır; private/no-store ya da silinmiş dosyanın eski kopyası da atılır
+        if (storable(res) && res.status === 200) { const kopya = res.clone(); e.waitUntil(c.put(req, kopya).then(() => trim(STATIC, MAX_STATIC)).catch(() => {})); }
+        else if (res.ok || [401, 403, 404, 410].includes(res.status)) await c.delete(req);
         return res;
       }).catch(() => hit);
+      if (hit) e.waitUntil(net.catch(() => {}));
       return hit || net;
     })());
   }
```
