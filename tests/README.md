# Testler (yerel test ortamında)

Kurulum için `docs/devam-notu.md` → "Yerel test ortamı". Dış servisler bu ortamdan erişilemediği için taklit edilir.

| Dosya | Ne yapar | Çalıştırma |
|---|---|---|
| `backend-test.php` | Telegram akışı (eşleştirme, toplama, hazırla, düzelt, yayınla, yönetici onayı), Claude isteği, SMS kodu, eklenti uçları, yakın yerler, gün içi kur. Telegram/Claude/Overpass/Yahoo `pre_http_request` ile taklit edilir. | `wp transient delete --all && wp eval-file tests/backend-test.php` (taze demo verisiyle) |
| `interact.js` | İlan ve proje sayfasında galeri, sabit başlık, not, mesaj formu, hatalı ilan bildirimi, taksit hesabı, yazdırma | `node tests/interact.js <ilan-url> <proje-url>` |
| `exttest.js` + `mock101.html` | Chrome eklentisini gerçek Chromium'a yükleyip sahte 101evler formunu doldurur | eklentinin bir kopyasına `http://localhost:8080/*` izni ekleyin, `mock101.html` dosyasını site köküne koyun, `ec_ext_config` içinde `new_url`'yi o adrese çevirin, sonra `node tests/exttest.js <eklenti-kopyası> <ilan-no> <api-anahtarı>` |
| `shot.js` | Sayfaların ekran görüntüsü ve konsol hataları | `node tests/shot.js <klasör> '[["ad","url",genişlik]]'` |

| `promo-test.php` | Vitrin kredileri, ana sayfa ve kategori vitrini, acil, yukarı taşı; havale siparişi; NestPay imza ve dönüş doğrulaması (banka taklit) | `wp eval-file tests/promo-test.php` (taze demo verisiyle) |
| `team-test.php` | Ofis ekibi: davet, kabul, ret, çıkarma, ayrılma; paket ve vitrin kredisi paylaşımı; onaysız yayın; REST | `wp eval-file tests/team-test.php` (taze demo verisiyle) |
| `mobile-audit.js` | 36 sayfayı 360/390 px, açık/koyu temada tarar: yatay taşma, ekrandan taşan öğe, dar metin, JS hatası | `node tests/mobile-audit.js <site> [kullanıcı] [şifre] [ekran-klasörü]` |
| `asistan-test.php` | Müşteri asistanı: araç döngüsü (arama, ilan, masraf, form), geçmiş temizliği, "Koçanı" düzeltmesi, demo işareti, iletişim formu (ilan → talep, arayış → emlak talebi, emlakçı → yönetici), bal küpü, sınırlar, REST. Claude taklidi: `tests/claude-taklit.php` → `wp-content/mu-plugins/` | `wp eval-file tests/asistan-test.php` (29) |
| `asistan.js` | Sohbet balonu: masaüstü + iPhone 13, öneri düğmeleri, kartlar, form, yenilemede sohbet, Esc, ilan sayfası, çerez çubuğu, EN | `node tests/asistan.js <site> <ekran-klasörü>` (32) |
