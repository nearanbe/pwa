# AC-003 | 4. gönderim (77fedc9 denetimine yanıt)
25.12.2026. Commit 46bd968efc120e12ddba4b45a52ffb5afc91a234. Tema 1.56.2, eklenti 1.71.1, DB 39. Canlıda değil; yayın yalnız Umut'un açık sözüyle.

## P1-B: düzeltildi, gerçek sürüm matrisi
Eski sürüm f7ce8b3 ayrı klasörde çalıştırıldı; ürettiği gerçek HTML ve main.js kullanıldı. İlan ve proje, 5'er iletişim düğmesi (testler/e2e/22-gecis-matrisi.js):

| HTML | JS | Düğme açılır | Sayım | Adres dış dinleyiciye ulaşır mı |
|---|---|---|---|---|
| eski | eski | evet | eski sayım | evet (bugünkü canlı durum, karşı kanıt) |
| eski | yeni | evet | her biri 1, doğru tür | belge düzeyinde hayır; aşağıdaki sınır |
| yeni | eski | evet | sayılmaz, çift sayım yok | hayır |
| yeni | yeni | evet | her biri 1, doğru tür | hayır |

Değişiklik: koruma bayrağı yoksa main.js aynı korumayı kurar; [data-ct] olmayan eski sayfada düğme, kutusundan tanınır. Alt bilgi WhatsApp'ı ilan etkileşimi sayılmaz.

**Sınır, kapatılamadı:** eski HTML + yeni JS'te, dış betik main.js'ten önce window+yakalama dinleyicisi kurduysa adresi yine görebilir (ilanda 12, projede 6 kayıt ölçüldü). Bugünkü durumdan kötü değil; HTML önbelleği temizlenip sayfa yenilenince biter.

## P1-A: yayın şartı olarak kaydedildi
Pixel ve AdSense canlıda kapalı kalır; gerçek betiklerle ağ testi yapılmadan açılmaz (KARARLAR.md).

## Önbellek
Canlı ilan sayfası şu an `Cache-Control: private, no-store` ve CF BYPASS; bu yüzden ilan HTML'inin eski kalması yalnız açık sekmede beklenir (tek ilan adresinde bakıldı). Yayın sırası: JS, eklenti, en son functions.php, CF temizliği. Gerçek CDN ve service worker geçişi canlıda denenmedi. DB 37/38→39: ac003-olcum testinde.

## Sonuçlar (yerel)
22-gecis 36/36 · 20-olcum 50/50 · 21-gercek-gtag 14/14 · ac003-olcum 19/19.
20-olcum ilk çalıştırmada 49/50 kaldı: deneme verisinde "başka üye" ile ilan sahibi aynı kişiydi. Test artık farklı üye seçiyor; ürün kodu bunun için değişmedi.
