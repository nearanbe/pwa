# AdaCasa | Claude ve ChatGPT ortak çalışma kaydı: AC-001, Claude bölümü

- Kaynak: `AdaCasa-Ortak-Calisma.md` (24 Aralık 2026). Asıl dosyayı düzenleme yetkim olmadığı için doldurulmuş hâli bu ayrı dosyadır.
- Hazırlayan: Claude. Hazırlanma tarihi: 24 Aralık 2026.
- Durum: **Claude bölümü dolduruldu, bağımsız kontrol bekleniyor.** AC-001 kapsamında kod, ayar, ilan ya da canlı içerik değiştirilmedi.
- İşaretler: **[Ölçüldü]** bugün canlıdan ya da API'den alındı. **[Kod]** kodda okundu. **[Kayıt]** eski proje notundan aktarıldı, bugün yeniden ölçülmedi. **[Yorum]** çıkarım.

## Önce bunu okuyun: en önemli üç bulgu

1. **Google gösterimlerinin yaklaşık yarısı, bugün dizine kapalı (`noindex`) olan sayfalardan geliyor.** Son 30 günde gösterim alıp bugün `noindex` olan 78 sayfa var: 3.398 gösterim, 5 tıklama (sayfa bazlı toplam 6.604 gösterim, 35 tıklama). Aralarında `/tr/satilik/iskele/` (444) ve `/tr/satilik/lefkosa/` (298) gibi ana şehir sayfaları var. Neden, 18 Aralık'ta bizim eklediğimiz kural: şehir ya da tür sayfasında gerçek ilan yoksa sayfa dizine kapanıyor. Google bu sayfaların çoğunu henüz yeniden taramadı; taradıkça gösterimlerin düşmesi beklenir.
2. **Asıl sınır ilan stoku.** Yayındaki 68 ilandan yalnız **2'si** SEO kuralına göre gerçek ilan (1 satılık Girne, 1 kiralık İskele). 63'ü örnek ilan.
3. **Doğrulanmış müşteri talebi yok.** Talep tablosunda kayıt yok. GA4'te telefon ve WhatsApp tıklaması için olay da yok. Dönüşüm bugün SEO başarı ölçüsü olarak kullanılamaz.

## 1. Güncel kod sürümü, dal ve son değişiklikler

- Depo: `nearanbe/pwa`, dal: `claude/jolly-carson-l927uv`, denetlenen kod commit'i `f43e0f8` (sonraki iki commit yalnız belge ve yardımcı beceri dosyaları; son commit `2f849e8`).
- `main` güncel değil. İnceleme bu dal üzerinden yapılmalı.
- Eklenti `adacasa-core` **1.69.5**, tema `adacasa-theme` **1.54.2**, veritabanı şeması 37.

SEO'yu etkileyen son değişiklikler:

| Tarih | Sürüm | Değişiklik |
|---|---|---|
| 15.12 | 1.48.0 / 1.36.0 | Fiyat endeksi yalnız gerçek ilandan; 15 gerçek satılık konuta kadar `noindex`. Ekli adreslerde hreflang basılmaz |
| 16.12 | 1.49.4 / 1.38.7 | Aynı konudaki farklı dil yazıları dil grubuyla birbirine hreflang verir |
| 18.12 | 1.53.0 / 1.39.1 (`6216c4e`) | Gerçek ilanı olmayan şehir/tür listeleri, örnek ilanlar ve ilansız vitrinler `noindex`; haritadan çıkarıldı |
| 21.12 | 1.63.0 | Site haritası `/sitemap.xml` oldu; dosya yolları sadeleşti, eski yollar çalışıyor |
| 21-23.12 | 1.64.x / 1.48-1.50 | Fotoğraf boyutları, yazı tipi, sayfa kayması ve ana sayfa başlığı ("AdaCasa \| ...") |
| 24.12 | 1.69.3 / 1.54.2 | Satın alma rehberi ve masraf hesabı Resmî Gazete metinlerine göre düzeltildi |
| 24.12 | 1.69.5 | Asistan düz metin yazar, deneme ilanlarını örnek sayar |

## 2. Canlıdaki sürüm ve doğrulama

- **[Ölçüldü, 24.12.2026]** Canlı eklenti ve temadaki 221 PHP/JS/CSS dosyasının özeti (MD5) depoyla karşılaştırıldı: **221/221 aynı**. Farklı, eksik ya da fazla dosya yok.
- WordPress 7.2, PHP 8.4.29, saat dilimi Asia/Famagusta.

## 3. SEO mimarisi

- **Dil adresleri:** `/tr/ /en/ /ru/ /de/ /ar/`. Türkçe blog kökte (`/yazi-adi/`), diğerleri `/{dil}/blog/{yazi}/`. Kök `/` dile göre 302 ile yönlenir.
- **Alan adı:** `http`, `www` ve `adacasa.adacasa.com` ana adrese 301. Bazı üye vitrinleri kendi alt alan adında yayınlanır.
- **Canonical:** Her sayfa kendini gösterir. Liste sayfalarında şehir, tür ve sayfa numarası canonical'da kalır (`templates/search.php:60-88`).
- **Hreflang:** Beş dil + `x-default` (Türkçe). Yalnız dizine açık ve canonical adreste basılır (`inc/helpers.php:426-438`). Blogda yalnız aynı dil grubundaki yazılar bağlanır.
- **Site haritası:** `/sitemap.xml`, beş alt harita, 341 adres (`includes/seo.php`).
- **Robots.txt:** Engellenen yol yok; harita bildiriliyor, yapay zekâ botlarına açık izin var. `/llms.txt` yayında.
- **Noindex kuralı** (`templates/search.php:81`): fiyat, oda vb. süzgeç; harita/liste görünümü; sıfır sonuç; **ya da şehir/tür sayfasında gerçek ilan olmaması**. Örnek ilanlar, giriş, kayıt, favoriler, panel ve fiyat endeksi de kapalı.
- **Sayfalama:** `?sayfa=N`, her sayfa kendi canonical'ını verir.
- **Yapısal veri:** Haritadaki sayfalarda BreadcrumbList, Article/BlogPosting, Organization, RealEstateListing, Offer, FAQPage, Place vb.

## 4. Bilinen sorunlar ve alınmış kararlar

Öncelikler Claude'un önerisidir; bağımsız denetleyen değiştirebilir.

| Öncelik | Bulgu | Kanıt | En küçük düzeltme önerisi |
|---|---|---|---|
| **P1** | Şehir listeleri `noindex`; mevcut görünürlüğün yaklaşık yarısı risk altında | `search.php:81`; bugün `/tr/satilik/iskele/` → `noindex, follow` | Karar gerekli (bkz. 8. bölüm, AC-002) |
| **P1** | Kiralık şehir sayfalarında özgün rehber ve SSS var, yine de sayfa `noindex` olabiliyor | `/tr/kiralik/girne/`: rehber metni var, `noindex` var; GSC: "URL is unknown to Google" | Rehberi olan süzgeçsiz sayfaya istisna |
| **P1** | Telefon ve WhatsApp tıklaması GA4'e gitmiyor | Temada `ecTrack` yalnız `view_item`, talep formu ve rezervasyon için çağrılıyor | İki olay ekle, gerçek/örnek ilan ayrımıyla |
| **P2** | Blog yazılarından bugün `noindex` olan şehir listelerine ve ilan sayfalarına en az 69 bağlantı gidiyor | Tarama; en çok `/tr/satilik/lefkosa/` (6 yazı) | AC-002 kararından sonra ele al |
| **P2** | "Emlakçılar için" sayfasının RU/DE/AR sürümleri dizine açık ama haritada yok | `seo.php` içinde `in_array($l, ['tr','en'])`; üç adres hreflang'de var, haritada yok | Koşulu beş dile genişlet |
| **P3** | Son sayfadan büyük sayfa numaraları boş ama dizine açık | `/tr/satilik/?sayfa=99` → 200, ilan yok, canonical kendisi, `noindex` yok | Ulaşılamayan sayfada 404 ya da `noindex` |
| **P3** | En az 10 harita adresine en çok 1 iç bağlantı var; `/lefkosa-satilik-daire/` için 0 | Haritadaki sayfalar arasında tarama | İlgili yazılardan bağlantı ver |

**Hatırlatma:** P1'deki `noindex` kuralı hata değil, bilinçli bir karardı. Örnek ilanlarla dolu sayfaları Google'a gerçek stok gibi göstermemek için eklendi. Ancak gösterimler üzerindeki etkisi o gün ölçülüp kaydedilmedi.

Yürürlükteki kararlar:
- Örnek/deneme ilanlarına, üye kayıtlarına kullanıcı komutu olmadan dokunulmaz.
- Google'a ve ziyaretçiye farklı içerik gösterilmez.
- Ücretli bağlantı planı yok. Yayınlanan metinde rakip adı kullanılmaz.
- "{Şehir} kiralık ev" için ayrı blog yazısı açılmaz, şehir sayfası hedeflenir. **Bu karar, şehir sayfalarının `noindex` olmasıyla çelişiyor.**

## 5. Çalıştırılan kontroller ve sonuçları (24.12.2026)

**Canlı tarama [Ölçüldü]:** Haritadaki 341 adresin tamamı.

| Kontrol | Sonuç |
|---|---|
| HTTP durumu | 341/341 → 200 |
| Haritada `noindex` sayfa | 0 |
| Kendini göstermeyen/eksik canonical | 0 |
| Karşılıksız ya da kendini içermeyen hreflang | 0 |
| Hreflang'i olmayan sayfa | 49 (ilk örnekler dil grubu olmayan blog yazıları; tamamı tek tek incelenmedi) |
| Yinelenen başlık / açıklama | 0 / 0 |
| H1 sayısı 1 olmayan | 0 |
| Geçersiz JSON-LD | 0 (yalnız sözdizimi; Google zengin sonuç testi yapılmadı) |
| Sunucu yanıtı, önbelleksiz ağırlıklı | ortanca 1,02 sn, %90 1,23 sn |

Haritada olmayan 461 parametresiz iç bağlantıdan 330'u da denendi: 329'u 200, 1'i 404 (`/cdn-cgi/l/email-protection`, Cloudflare'in e-posta gizleme bağlantısı).

**Yerel testler (salt test kopyası):** Fiyat endeksi 19/19, maliyet 9/9, ilan sayfası ekleri 16/16, otomatik çeviri 24/24, WhatsApp numarası 18/18, asistan 10/10 ve 25/25, tarayıcıda ziyaretçi akışı 21/21. 194 PHP dosyasında sözdizimi hatası yok.

**Eksik test:** `noindex`, canonical, hreflang ve harita kuralları için depoda kalıcı otomatik test yok. Bugünkü tarama tek seferlik bir betikle yapıldı.

**Bugün yapılmayanlar:** Lighthouse/Core Web Vitals ölçümü, sunucu günlüğünden Googlebot analizi, diğer PHP ve tarayıcı testleri. Son hız kaydı **[Kayıt, 21.12]**: mobil ana sayfa 81, ilan 84; masaüstü ana sayfa 80-87, ilan 85.

**Örnek adresler:**
- Dizine açık: `https://adacasa.com/tr/satilik/girne/`, `https://adacasa.com/kktc-dijital-tapu-takbis/`
- Dizine kapalı: `https://adacasa.com/tr/satilik/iskele/`, `https://adacasa.com/tr/kiralik/girne/`
- Haritada eksik: `https://adacasa.com/ru/dlya-agentov/`, `https://adacasa.com/de/fuer-makler/`, `https://adacasa.com/ar/lil-wukala/`
- Boş sayfalama: `https://adacasa.com/tr/satilik/?sayfa=99`

## 6. Google Search Console

Kaynak: Search Console API, mülk `sc-domain:adacasa.com`, web araması, **24.11-23.12.2026 (30 gün)**. Son günler sonradan değişebilir.

**Toplam:** 35 tıklama, 5.544 gösterim, tıklama oranı %0,63, ortalama sıra 33,0. Önceki 30 gün (25.10-23.11): 2 tıklama, 130 gösterim. Site yeni olduğu için bu artış oranı performans ölçüsü sayılmamalı.

**Marka ayrımı** (Google bazı sorguları gizler; bu yüzden toplamı vermez):

| Grup | Tıklama | Gösterim | Ort. sıra |
|---|---|---|---|
| Marka dışı | 8 | 4.593 | 37,3 |
| Marka ("adacasa") | 4 | 38 | 15,7 |
| Sorgusu gizli | 23 | 913 | - |

**Dil** (sayfa bazlı toplam 6.604; mülk toplamından yüksek olması normaldir):

| Dil | Tıklama | Gösterim | Ort. sıra |
|---|---|---|---|
| Türkçe + dil öneki olmayanlar | 30 | 4.823 | 31,6 |
| İngilizce | 3 | 1.356 | 54,8 |
| Rusça | 1 | 209 | 79,0 |
| Almanca | 1 | 148 | 58,3 |
| Arapça | 0 | 68 | 67,4 |

**Sayfa türü:**

| Tür | Tıklama | Gösterim | Ort. sıra |
|---|---|---|---|
| Satılık listeleri (parametresiz) | 1 | 1.625 | 39,0 |
| Satılık listeleri (tür parametreli) | 1 | 1.561 | 51,6 |
| Kiralık listeleri (parametresiz) | 1 | 266 | 41,8 |
| Kiralık listeleri (tür parametreli) | 3 | 889 | 47,0 |
| Blog | 22 | 897 | 17,5 |
| Türkçe bölge rehberleri | 1 | 433 | 20,1 |
| Ana sayfalar | 5 | 281 | 19,8 |

**En güçlü sayfalar:** `/kktc-dijital-tapu-takbis/` 18 tıklama, 445 gösterim, sıra 8,8; `/takbis-kktc-web-tapu-kaydi/` 3 / 160 / 9,7.

**Marka dışı örnek sorgular** (tıklama / gösterim / sıra): iskele satılık villa 0/161/38,2; girne ev fiyatları 0/103/44,1; webtapukayit.tapu.gov.ct.tr 4/94/6,9; lefkoşa satılık daire 0/86/38,4; girne satılık daire 0/73/36,0; guzelyurt property for sale 0/63/17,5; ortaköy 0/53/12,5.
Not: "webtapukayit..." aramaları resmî siteye gitmek isteyen kişilerdendir; müşteri talebi sayılmamalı.

**Ülke:** Türkiye 7 tıklama / 1.344 gösterim / sıra 31,3; Kıbrıs 23 / 1.075 / 17,9. **Cihaz:** mobil 18 / 1.571 / 21,6; masaüstü 17 / 3.828 / 37,7.

**Haftalık (tıklama / gösterim):** 24-30.11: 1/1.084; 1-7.12: 4/1.316; 8-14.12: 21/1.784; 15-21.12: 7/1.176; 22-23.12: 2/184 (iki gün).
8-14 Aralık'taki yükselişin büyük kısmı liste dışındaki sayfalardan (blog, rehber, ana sayfa) geldi; dijital tapu yazıları o hafta öne çıktı. **[Yorum]** Sonraki düşüşü tek bir nedene bağlamak için veri yetersiz.

**Dizin durumu:** Harita 24.12'de Google tarafından okundu, 341 adres, 0 hata, 0 uyarı. Toplu "Sayfalar" raporu API'de olmadığı için alınmadı. URL Inspection ile 25 adres denendi:

| Durum | Adet | Not |
|---|---|---|
| Dizinde | 22 | Beş ana sayfa, satılık şehir sayfaları, TAKBİS yazıları |
| `noindex` ile çıkarılmış | 1 | `/tr/kiralik/lefke/?ptype=konut`, tarama 23.12; 264 gösterimi vardı |
| Tarandı, dizinde değil | 1 | `/kktc-tapu-kaydi-sorgulama/`, tarama 24.12 |
| Google bilmiyor | 1 | `/tr/kiralik/girne/` |

`/tr/satilik/iskele/` ve `/tr/satilik/lefkosa/` Google'da hâlâ dizinde görünüyor; son taramaları (14.12 ve 13.12) `noindex` kuralından öncedir. Bu, birinci bulgudaki riskin henüz tam yansımadığını gösterir.

## 7. Semrush (ayrı ve tahminî)

- Semrush'a doğrudan erişimim yok ve **güncel bir dışa aktarım dosyası bulunmuyor**.
- Eldeki tek veri **[Kayıt, Aralık ortası notu]**, yaklaşık aylık arama: girne kiralık ev 3.600 (zorluk 12), lefkoşa kiralık ev 2.400, kktc kiralık ev 1.900, mağusa kiralık ev 1.300.
- Rakip raporu: **yok.** Umut'un Semrush'tan "Organic Competitors" ve "Keyword Gap" dosyalarını tarih ve ülke seçimiyle eklemesi gerekir.
- **[Yorum]** Hacmi kaydedilen kiralık sorgularının hedef sayfaları şehir listeleri. Denetlenen `/tr/kiralik/girne/` bugün dizine kapalı.

## 8. İlan stoku ve dönüşüm

**Stok [Ölçüldü]:** Yayında 68 ilan: 63 örnek, 5 üye kaynaklı. Deneme başlıkları ve kopyalar çıkınca **2 gerçek ilan** kalıyor. Yayındaki 6 projenin tamamı örnek. Örnek ilanlar sitede "Örnek ilan" etiketi taşır.

**İlan etkileşimi, 24.11-23.12** (kayıt 5 Aralık'ta başladı):

| Grup | Görüntülenme | Telefon | WhatsApp |
|---|---|---|---|
| Gerçek ilanlar | 43 | 0 | 0 |
| Örnek/deneme ilanları | 69 | 2 | 2 |

Bu sayılara site sahibinin kendi ziyaretleri karışmış olabilir.

- Talep formu kaydı: **0**. Rezervasyon: **0**. Sipariş: **0**.
- GA4 kurulu, yalnız çerez izninden sonra çalışır. GA4 raporuna bu denetimde erişilmedi.
- Google Ads kampanyası gerçek ilan gelene kadar askıda **[Kayıt, 03.12]**; hesap bugün kontrol edilmedi.
- **Sonuç:** Doğrulanmış nitelikli telefon, WhatsApp görüşmesi, tanıtım talebi ya da satış verisi yok.

## 9. Planlanan sonraki üç iş (hiçbirine başlanmadı)

**AC-002 | Şehir sayfalarının dizin kararı**
- Seçenek A: Kural kalır; gerçek ilan geldikçe sayfa kendiliğinden açılır. Dürüst ve temiz, fakat görünürlük kaybı beklenir.
- Seçenek B (Claude'un önerisi): Yalnız **süzgeçsiz şehir sayfası** ve yalnız **özgün rehber metni varsa** açılır. Önce rehberi hazır olan Türkçe kiralık sayfalar. Tür parametreli sayfalar kapalı kalır, örnek ilanlar etiketli kalır ve yapısal veriye girmez.
- Risk: Sayfada görünen ilanların çoğu örnek olduğu için Google sayfayı yine zayıf bulabilir. ChatGPT'den özellikle bu noktada bağımsız görüş istenir.
- KPI: hedef sayfaların dizin durumu; marka dışı gösterim ve tıklama.
- Kabul testi: rehberli şehir sayfası açık ve haritada; rehbersiz ve gerçek ilansız sayfa kapalı ve harita dışı; hreflang karşılıklı.

**AC-003 | Dönüşüm ölçümü ve küçük teknik düzeltmeler**
- Telefon ve WhatsApp olayları (gerçek/örnek ayrımıyla), RU/DE/AR harita eksiği, boş sayfalama ve kalıcı SEO testi.
- KPI: test tıklamalarının GA4'te doğru görünmesi; haritada 3 eksik adresin yer alması; testin geçmesi.

**AC-004 | Gerçek ilan stoku ve TAKBİS iç bağlantıları**
- Ofis ziyaretleri 28 Aralık'ta başlıyor. Bu iş kod değil, saha işi; SEO'yu en çok sınırlayan konu bu.
- TAKBİS yazılarından, dizine açık ilgili sayfalara bağlantı.
- KPI: gerçek yayın ilanı sayısı (başlangıç 2; endeks eşiği 15 gerçek satılık konut), gerçek ilanı olan şehir sayısı (başlangıç 2), marka dışı tıklama (başlangıç 8 / 30 gün).

## 10. ChatGPT/Codex'ten istenen kontrol

1. `templates/search.php:60-97` ve `includes/seo.php` arasındaki dizin ve harita kuralları birbiriyle tutarlı mı?
2. AC-002 için A mı B mi? Gerekçe ve en küçük değişiklik nedir?
3. Bu rapordaki en önemli üç bulguyu canlıda bağımsız olarak tekrar edin.
4. Atlanan P0/P1 var mı?
5. 28 günlük değerlendirme için başlangıç: 24.11-23.12.2026. Değerlendirme tarihi, AC-002 yayına girdikten 28 gün sonra başlatılmalı.

### ChatGPT/Codex'in doldurması
- Kaynaklar ve karşılaştırılan dönem:
- Öncelikli bulgular (P0/P1/P2/P3; dosya:satır veya URL, tekrar adımı):
- Önerilen en küçük değişiklik, beklenen davranış, regresyon testi:
- Takip KPI:
- 28 günlük değerlendirme tarihi ve karar kriterleri:

## Kayıt

- Umut onayı: bekleniyor. Yayın/dağıtım: AC-001 için yok.
- Sıradaki adım: ChatGPT'nin bağımsız kontrolü, ardından Umut'un AC-002 kararı.
