# AC-003 | Yayın raporu (25.12.2026, 13:47 UTC)
Umut "Yayınla" dedi ve GA4 "Giden tıklamalar" ölçümünü kapattı. 48301ef sürümünün 13 dosyası yüklendi (seo.php ve search.php AC-004 ile zaten canlıydı). Yükleme öncesi bütün canlı dosyalar beklenen eski sürümle aynıydı. Sıra: JS, eklenti, tema, en son functions.php; hemen Cloudflare tam temizlik. Yedek: sunucuda dep-yedek/*.20261225134703–134713.

## Canlı kontroller (25-canli-olcum.js, 26-canli-cevrimdisi.js; Google ve sayaç istekleri yakalandı, veri yazılmadı)
- Eklenti 1.71.1, tema 1.56.4, DB 39 (telshow, telcall sütunları var). Beş dilde ana sayfa ve satılık listesi 200, sürüm etiketi doğru; sw.js aynı sürüm.
- İzinli ilan sayfası, masaüstü ve telefon: page_view, view_item, phone_call_start, whatsapp_start; numara/wa.me/mesaj sızıntısı yok. İzin ret ve izin seçilmemiş: Google'a 0 istek. JS hatası yok.
- Sıradan dış bağlantı tıklaması Google'a gitmiyor: GA4 ayarı gerçekten kapalı.
- İnternetsiz açılış (TR, AR): sayfa yeni sürümle ve stille açılıyor; açılmamış sayfada kendi dilinde ekran, Arapça sağdan sola.
- Özel dosyalar: /medya/ec-ozel ve altı 403. Sayaç tablosuna yazma, geri alınan işlemle denendi.
## Yapılmayan
Ek (sonradan): sunucu kayıtları okundu; yüklemeden sonraki ilk dakikalarda hata kaydı ve 5xx yok. GA DebugView'e bakılmadı. Önceden açık sekmeler yenilenene kadar eski JS ile sürer. Pixel ve AdSense kapalı, AC-002 beklemede.
