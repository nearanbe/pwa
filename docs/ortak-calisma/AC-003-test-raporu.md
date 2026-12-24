# AC-003-only test raporu (Claude)

- Tarih: 25 Aralık 2026. Kod commit'i: `85175b6a4a3b4b2d3f5eb1631914ebdb9272a6b4`, dal `claude/jolly-carson-l927uv`, depo `nearanbe/pwa`.
- Sürüm: adacasa-core 1.71.0, adacasa-theme 1.56.0, veritabanı 38. Canlı: 1.69.5 / 1.54.2 / 37.
- Durum: **yalnız yerel test ortamında. Canlıya alınmadı; kullanıcının açık onayı gerekir.**
- Karşılaştırma tabanı: `f7ce8b3` (canlı kodla aynı). İnceleme: `git diff f7ce8b3 85175b6a4a3b4b2d3f5eb1631914ebdb9272a6b4 -- wordpress` (14 dosya, ikisi test).

## 1. Kapsam
AC-002 beklemede olduğu için koddan geri alındı; geçmişte `ddf693d` olarak duruyor. Örnek ilanlar, listeler, şehir kartları ve dizin kuralları değişmedi: `seo.php`, `search.php`, `price-index.php`, `listings.php`, `home.php` tabanla aynı.

| Dosya | Değişiklik |
|---|---|
| `assets/js/main.js` | Belge genelindeki tel:/wa.me dinleyicisi kalktı; yalnız ilan sahibinin düğmeleri ölçülür |
| `includes/tracking.php` | İzin her olayda yeniden denetlenir; sahip ve ekip atlanır; `listing_kind` eklenir; iletişim tıklaması Meta Pixel'e gitmez; `?olcum=kapat` / `?olcum=ac` |
| `includes/stats.php` | `telshow` olayı, sahip/yönetici sunucuda sayılmaz, ilan türü (real, sample, copy), rapor metni |
| `includes/schema.php` | `ec_stats.telshow` sütunu (yalnız ekleme) |
| `inc/helpers-detail.php`, `templates/listing.php`, `project.php` | `data-ct`, `data-cs`, `data-lk`, `data-own` etiketleri |
| `templates/panel.php`, `inc/i18n-panel.php` | Panelde numara görme ve arama başlatma ayrı |

GA4 olayları: `phone_reveal`, `phone_call_start`, `whatsapp_start`. Parametreler: `item_id`, `channel`, `source` (side, sticky, mobile_bar, gallery), `listing_kind`.

## 2. Kabul testleri
**Tarayıcı (`e2e/20-olcum.js`): 31/31**
- 1. telefon tıklaması yalnız `phone_reveal`, 2. tıklama yalnız `phone_call_start`.
- İlan sahibinin WhatsApp'ı tek olay; bağlantı açılıyor; taklit "outbound click" dinleyicisi ikinci kez saymıyor.
- Alt bilgi WhatsApp'ı ve WhatsApp'ta paylaş, iletişim sayılmıyor.
- İzin yokken Google ve Meta hiç yüklenmiyor; izin sayfadayken geri alınınca GA olayı duruyor.
- Gerçek, örnek ve proje sayfasında doğru `listing_kind`.
- Sahip, yönetici ve işaretli ekip tarayıcısı ölçülmüyor; sahip ve yönetici sunucuda da sayılmıyor. Başka üye normal ziyaretçi gibi sayılıyor.
- İlan sahibinin numarası, bağlantı adresi ve mesaj metni GA verisinde yok.
- `generate_lead` form hata verince yok, form gidince bir kez.

**Sunucu (`ac003-olcum-test.php`): 9/9**
- real / copy / sample ayrımı (örnek + kopya ve "(Deneme)" başlığı dahil).
- 37'den 38'e yükseltme: sütun eklenir, eski satırlar ve telefon toplamı korunur.
- Aynı olay 12 saatte bir sayılır.

**Görünüm ve dizin karşılaştırması: 132 adres, eski kod ile yeni kod**
- Beş dilde ana sayfa, satılık/kiralık/günlük listeler, şehir sayfaları, site haritaları, robots.txt, llms.txt, ilan ve proje sayfaları.
- Karşılaştırma dışı: JavaScript blokları ve dosya sürüm numaraları. JSON-LD karşılaştırmaya dahil.
- Listeler, ana sayfalar, haritalar ve robots etiketleri birebir aynı. İlan ve proje sayfalarında tek fark ölçüm etiketleri. Bir sayfada her açılışta rastgele üretilen kutu numarası farklıydı.

**Gerileme:** fiyat endeksi 19/19, otomatik çeviri 24/24, proje 49/49, ilan ekleri 16/16, maliyet 9/9, profil 17/17, wa-num 18/18, parsel 23/23, asistan 10/10, rezervasyon 63/63, ofisler arası 53/53, puan 35/35, ziyaretçi akışı 21/21.

## 3. Sınırlar
1. Gerçek GA4 hesabında denenmedi. Yayından sonra DebugView ile bakılmalı. `stopPropagation` yalnız ilan sahibinin WhatsApp bağlantısında; alt bilgi ve paylaşım bağlantılarının otomatik "outbound click" olayı sürer (ilan sahibinin numarasını içermez). Kesin çözüm GA4'te giden tıklama ölçümünü kapatmaktır.
2. Eski `tel` verisi gösterme + aramadır; yayın öncesi ve sonrası doğrudan karşılaştırılamaz.
3. Kendi iç sayacımız izin olmadan da çalışır (önceden de böyleydi); yalnız ilan no + olay adı gönderilir, tekrar kontrolü için IP özeti 12 saat tutulur.
4. Tıklama, görüşmenin gerçekleştiğini göstermez.
5. Lighthouse ölçülmedi.

## 4. Yayın ve geri alma (onay verilirse)
- Sıra: eklenti `includes/`, `adacasa-core.php`, tema dosyaları, en son `functions.php`; ardından önbellek temizliği.
- Geri alma: yedeklenen 1.69.5 / 1.54.2 dosyaları geri konur. `telshow` sütunu kalabilir, eski kod kullanmaz.

## 5. Denetimden istenen
1. `stopPropagation` yaklaşımı, izin denetimi ve sahip/yönetici ayrımı güvenli mi?
2. 12 saat tekrar kuralı, numara görme ve aramayı ayrı saymak için uygun mu?
3. Yayını engelleyen bir bulgu var mı? Bulguları "engelleyici" ve "öneri" diye ayırın.
