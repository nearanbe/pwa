# AC-003 | 3. gönderim (d12ad3c denetimine yanıt)
25.12.2026. Commit 77fedc92f5d7441ee1c92545bfc0d35c48110109. Canlıda değil; yayın yalnız Umut'un açık sözüyle. Fark: d12ad3c..77fedc92f5d7441ee1c92545bfc0d35c48110109.

## P1-2 kalan: düzeltildi
- storage, focus, visibility ve pageshow dinleyicileri artık ecConsentSync dönüşünü kullanır: izin başka sekmede kalktıysa sekme yenilenir. İzin yokken kütüphane yüklenmediği için döngü olmaz (test: yenileme sonrası olaylar tetiklendi, 0 yenileme).
- İstisna: ziyaretçi bir alana yazmışsa sekme yenilenmez (yazdığı kaybolmasın). GA disable ve Meta revoke yine uygulanır, reklam öğeleri kaldırılır; bellekteki reklam betiği o sekme kapanana kadar tam boşaltılmaz.
- Meta izni artık k.m && !off.
- AdSense iki sekme testi eklendi: başka sekmede pazarlama izni kalkınca reklam betiği gider.

## P1 geçiş: düzeltildi
- DB sürümü 39, eklenti 1.71.1, tema 1.56.1. Test: 37→39, telcall eksik 38→39, yinelenen kurulum, eski kodun yeni şemaya yazması.
- Eski HTML + yeni main.js: koruma bayrağı yoksa main.js tıklamayı kendisi dinler; test 1 kez sayıldı. Bu geçici durumda otomatik olay koruması yoktur; önbellek temizliğiyle biter.
- Yeni HTML + eski main.js: HTML sürümlü adres ister. Yayın sırası: tema JS, sonra eklenti, en son functions.php ve önbellek temizliği. Bu yön ayrıca test edilmedi.

## P2
- GET_LOCK 2 sn bekler, sonra tekrar kuralına yeniden bakar. Daha uzun beklemede olay kaybolabilir; kabul edildi.
- Testler localhost'a ek olarak veritabanında UUID işareti ister. Sunucu testinde dış HTTP kapalı; yerel mu-plugin e-posta, Telegram ve bildirimi dışarı çıkarmaz.
- Klavye (Enter), sms, viber ve mailto testleri eklendi.
- Yapılmadı: AC-004 raporundaki 404 sayfası canonical/hreflang temizliği (ayrı küçük iş), örnek/kopya ve ofis KPI ayrımı.

## Sonuçlar (yerel, kendi testlerim)
20-olcum 50/50 · 21-gercek-gtag 14/14 · ac003-olcum 19/19. Diğer paketler bu küçük fark için yeniden çalıştırılmadı (d12ad3c'de geçmişti).

## Sınır
- Meta Pixel canlıda tanımlı değil. Gerçek Pixel ve gerçek AdSense betiği denenmedi (testler taklitle); etkinleştirmeden önce ayrı ağ testi şart.
- Gerçek GA4 DebugView yayından sonra doğrulanacak.
