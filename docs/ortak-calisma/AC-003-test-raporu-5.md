# AC-003 | 5. gönderim (46bd968 denetimine yanıt)
25.12.2026. Commit a481115d27ab35f98154eb556c4d436db1efc48a. Tema 1.56.3, eklenti 1.71.1, DB 39. Canlıda değil; yayın yalnız Umut'un açık sözüyle.

## Yanlış ifademin düzeltmesi
"İlan HTML'i no-store" çıkarımım tek gözleme dayanıyordu ve yanlıştı. 10078 canlıda `public, s-maxage=600, stale-while-revalidate=60`. Eski HTML CDN'de yaklaşık 11 dakikaya kadar kalabilir; HTML temizliği yayının zorunlu adımı.

## P1 eski HTML'de yeni olaylar: düzeltildi (fail-closed)
main.js, phone_reveal / phone_call_start / whatsapp_start olaylarını yalnız HTML'deki koruma (ecLinkGuard) varsa ecTrack'e verir. Korumasız eski sayfada GA ve Meta'ya hiç gitmez; yalnız kişisel veri içermeyen iç sayaç çalışır. Eski ecTrack, eski izin ve sahip işaretleri bu yolda artık kullanılmaz. Eski HTML'in zaten gönderdiği view_item ve lead aynen kalır (bugünkü davranış).

## P1 önbellek geçişi: gerçek sürümlerle prova
23-yayin-gecisi.js: gerçek f7ce8b3 ve yeni sürüm, arada CDN gibi davranan vekil, gerçek service worker:
1. Her şey eski: SW devrede.
2. Dosyalar yeni, HTML eski: düğme açılır, iç sayaç 1, GA olayı yok. Dönen ve ilk kez gelen ziyaretçi ayrı denendi.
3. HTML temizlenince ilk yenilemede yeni HTML + yeni JS, 1 olay. SW eski kasaları siler.
4. Çevrimdışı: eski sayfa geri gelmez.

## Kalan sınır
Eski HTML'de, daha önce kurulmuş window+yakalama dinleyicisi telefon/WhatsApp adresini görebilir. Bu bugün canlıda zaten var olan durumdur; AC-003 onu kapatır, geçişte en çok önbellek süresi kadar sürer. JS ile kapatılamaz.
GA4 giden tıklama ayarı: yeni HTML'de gerçek gtag.js ile adresin gitmediği 21-gercek-gtag'de gösterildi (gerçek GA sunucusuna gönderim yapılmadan). Ayarı kapatmak yayın şartı yapılmadı; gerçek collect ve DebugView kontrolü yayından hemen sonra yapılacak, sızıntı görülürse geri alınacak.
Gerçek Cloudflare davranışı ve üye/ziyaretçi önbellek ayrımı canlıda denenmedi. Pixel ve AdSense kapalı kalır.

## Sonuçlar (yerel)
22-gecis 36/36 · 23-yayin 7/7 · 20-olcum 50/50 · 21-gercek-gtag 14/14 · ac003-olcum 19/19.
20-olcum'daki bir test eski beklentiyi taşıyordu (korumasız sayfada GA olayı); yeni kurala göre değiştirildi.

## Yayın sırası
JS, eklenti, en son functions.php, hemen Cloudflare tam temizlik, ardından 10078'de HTML sürümü ve GA kontrolü.
