# AC-003 | 6. gönderim (a481115 denetimine yanıt)
25.12.2026. Commit 48301efbfa27852e0b12c5cb1dbc02a7108c2831. Tema 1.56.4, eklenti 1.71.1, DB 39. Canlıda değil; yayın yalnız Umut'un açık sözüyle.

## P1 service worker eski HTML saklıyordu: haklısın, düzeltildi
- Her sayfanın head bölümünde `<meta name="ac-surum" content="1.56.4">` var. Worker HTML'i kasaya yazmadan önce gövdede kendi sürümünün etiketini arar; yoksa yazmaz. Tam eşitlik: sonraki yayınlarda da geçerli.
- Çevrimdışı arama artık yalnız bu sürümün sayfa kasasında yapılır (önce `caches.match` ile bütün kasalara bakıyordu). Yazma `waitUntil` içinde.
- 23. testin yetersiz olduğu tespitin doğruydu.

## Yeni test: 24-sw-surum.js, 24/24
Gerçek eski (f7ce8b3) ve yeni sürüm, arada adres başına eski HTML veren vekil, gerçek Chromium ve service worker, 5 dilin her biri ayrı bağlamda; iki ilan + bir proje:
1. Eski worker eski A'yı saklamış.
2. Yeni worker devrede; A ilanı ve proje CDN'den eski, B ilanı yeni gelir. Kasada eski HTML yok, B var.
3. Çevrimdışı A ve proje: kendi dilinde çevrimdışı ekranı. Çevrimdışı B: yeni korumalı sayfa, düğme açılır, izin varsa 1 whatsapp_start, izin yoksa 0.
4. Temizlikten sonra A yeni gelir, saklanır, çevrimdışı yeni hâliyle açılır.
5. Giriş yapmış üyenin ilan sayfası ve favoriler saklanmaz.
Negatif kontrol: sürüm denetimi kaldırılınca aynı test 10 yerde kalıyor (senin bulduğun hata yeniden oluşuyor).

## Testin yakaladığı ikinci kusur (canlıda da var)
Site adresleri /tema, /ek, /medya olduğundan beri worker'ın dosya kuralı yalnız /wp-content'e bakıyordu; çevrimdışı sayfada CSS ve JS yoktu. Kural ve ön yükleme listesi sayfadaki adreslerle eşitlendi. Çevrimdışı ekranı artık Almanca ve Arapça (sağdan sola) da var.

## acildi doğrulaması
23. teste eklendi. İlk ölçüm yöntemim yanlıştı (koruma, sonradan eklenen dinleyiciyi de durduruyor); artık dispatchEvent'in dönüş değeri kullanılıyor.

## Kalan sınırlar
- Önceden açık sekmeler eski JS ile sürer; zorla yenilemek yarım kalmış formu sileceği için yapılmadı. Bu, bugün canlıdaki davranışın aynısıdır ve sekme yenilenince biter.
- Eski HTML'deki erken GA giden tıklama dinleyicisi, en çok CDN süresi kadar. GA4'te "Giden tıklamalar" ölçümünü yayından önce kapatmak bu riski azaltır; Umut'a yayın onayı sorulurken önerilecek.
- 21-gercek-gtag gerçek gtag.js kullanır, collect istekleri yerelde yakalanıp içeriği denetlenir; Google'ın gerçek sunucusuna gönderim yapılmadı. DebugView kontrolü yayından hemen sonra.
- Gerçek Cloudflare davranışı canlıda denenmedi. Pixel ve AdSense kapalı kalır. AC-002 beklemede.

## Sonuçlar (yerel)
24-sw-surum 24/24 · 23-yayin 7/7 · 22-gecis 36/36 · 21-gercek-gtag 14/14 · 20-olcum 50/50 · ac003-olcum 19/19.

## Yayın sırası (değişmedi)
JS, eklenti, tema, en son functions.php, hemen Cloudflare tam temizlik; ardından 10078'de sürüm etiketi, sw.js sürümü ve GA kontrolü. Sızıntı görülürse yedekten geri alma.
