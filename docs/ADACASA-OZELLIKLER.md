# AdaCasa — Özellikler ve Altyapı (tam liste)

> Durum: 7 Aralık 2026 · Eklenti **adacasa-core 1.37.1** · Tema **adacasa-theme 1.28.0** · Site: https://adacasa.com
> Bu dosya iç kullanım içindir: şifre, anahtar, IBAN gibi gizli bilgiler BİLEREK yazılmadı.

---

## 1. Genel bakış

AdaCasa, Kuzey Kıbrıs (KKTC) için çok dilli bir **emlak ilan platformu** ve emlakçılar için bir **iş yazılımıdır**:

- Ziyaretçi: satılık, kiralık, günlük kiralık ilan ve yeni projeleri arar; yapay zekâ ile sorar; emlakçıya ulaşır.
- Emlakçı / ofis / inşaat firması / bireysel ilan sahibi: ilan verir, müşterilerini (CRM) ve yönettiği mülkleri takip eder; Telegram'dan çalışır.
- Site sahibi (yönetici): ilanları onaylar, paket satar, her şeyi WordPress yönetim ekranından ve Telegram'dan yönetir.

**Diller:** Türkçe, İngilizce, Rusça, Almanca, Arapça (Arapça sağdan sola). Her dilin kendi adresi var: `/tr/`, `/en/`, `/ru/`, `/de/`, `/ar/`.

---

## 2. Teknik altyapı (hangi sistemle çalışır)

| Katman | Kullanılan |
|---|---|
| Sunucu | Kendi sunucumuz, **Plesk** paneli, AlmaLinux; PHP 8.4, MariaDB |
| Uygulama | **WordPress 7.1** + kendi yazdığımız eklenti `adacasa-core` + kendi tema `adacasa-theme` (hazır tema/eklenti yok) |
| Veri | WordPress yazı tabloları KULLANILMAZ; kendi tabloları (`wp_ec_*`: ilanlar, fotoğraflar, üyeler, siparişler, CRM, mülk yönetimi…). İleride PostgreSQL/Next.js'e taşınabilecek şekilde tasarlandı |
| API | Kendi REST API'si: `/api/v1/...` (= `/wp-json/emlak/v1/...`). Telegram botu, Chrome eklentisi ve panel bu API'yi kullanır |
| CDN / güvenlik | **Cloudflare**: proxy açık, SSL strict, sayfa önbelleği (ana sayfa/ilan ~0,1 sn), wp-login için doğrulama; gerçek ziyaretçi IP'si yalnız Cloudflare'den gelen başlıkla alınır |
| Robot koruması | **Cloudflare Turnstile** (kayıt, giriş, formlar) + zaman jetonu, tuzak alan, IP başına sınır |
| Hız | Statik dosyalar 30 gün tarayıcı önbelleği (nginx), WebP görseller, sayfa önbelleği, Cloudflare önbellek temizleme; PageSpeed mobil ~97 |
| Yapay zekâ | **Anthropic Claude** (metin: ilan çıkarma/çeviri, asistan, arama, CRM, Telegram çeviri, mülk yönetimi kayıtları) — veriler model eğitiminde kullanılmaz |
| Ses / görsel YZ | **Cloudflare Workers AI**: Whisper (sesi yazıya), FLUX (temsili blog/proje görseli — ilan fotoğrafı olarak ASLA kullanılmaz) |
| Mesajlaşma | **Telegram** botu (tek merkezi bot), **e-posta** (SMTP), **Web Push** (tarayıcı bildirimi, kütüphanesiz, OpenSSL) |
| Sosyal medya | **Meta Graph API**: Facebook sayfası + Instagram (gönderi ve Reels). Uygulama "AdaCasa Paylaşım" |
| Blog paylaşımı | RSS akışı (`/feed/`) + **n8n** iş akışı |
| Ölçüm | Google Analytics 4, Meta Pixel (yalnız çerez onayıyla), Google Search Console, Bing, IndexNow |
| Reklam | Google AdSense (onay sonrası, çerez onayına bağlı) + kendi satılan reklam alanları |
| Haritalar | OpenStreetMap / Overpass (yakındaki yerler, ücretsiz, 30 gün önbellek) |
| Döviz | TCMB, KKTC Merkez Bankası, Frankfurter (AMB), open.er-api (yedek) günlük; Twelve Data gün içi piyasa kuru |
| Ödeme | Havale/EFT (Enpara, TL; kod AdaCasa01…); kartla ödeme için NestPay/Cardplus 3D sanal POS altyapısı hazır (banka anlaşması gerekir) |
| Giriş | E-posta + şifre, **Google** ve **Facebook** ile giriş |
| Yedek | Plesk günlük sunucu yedeği (04:00, artımlı, haftalık tam) → Google Drive |
| Zamanlanmış işler | WP-Cron: 5 dk, saatlik, günlük (teyit, rapor, kur, endeks, XML, takvim, hatırlatma…) |
| Komut satırı | `wp emlak ...` komutları (demo veri, anahtar, rapor, filigran vb.) |

---

## 3. Ziyaretçi tarafı (herkese açık site)

### 3.1 Arama ve listeleme
- **Bölümler:** Satılık, Kiralık, Günlük Kiralık, Projeler; şehir sayfaları (`/tr/satilik/girne/` gibi).
- **Filtreler:** şehir/bölge, emlak tipi (konut, arsa, işyeri…), oda, fiyat, m², tapu türü, eşyalı, havuz, deniz manzarası vb.
- **Akıllı (doğal dille) arama:** "Girne'de denize yakın bahçeli 2+1, 1.000 sterlin altı kiralık" → filtrelere çevrilir (Claude).
- **Sesli arama:** 🎤 düğmesi → Cloudflare Whisper → akıllı arama; kısa sesli cevap tarayıcıda okunur.
- **Talep formu:** aradığını bulamayan ziyaretçi talep bırakır → tüm aktif emlakçılara iletilir.
- **Para birimi seçimi:** GBP, EUR, USD, TRY — güncel kurla çevrilir; Döviz çevirici.
- **Favoriler**, **ilan karşılaştırma** (en çok 4, `/tr/karsilastir/`), **kayıtlı arama + yeni ilan bildirimi**, **fiyat alarmı** ("fiyat düştü" bildirimi).

### 3.2 İlan sayfası
- Fotoğraf galerisi (büyük fotoğrafta AdaCasa **filigranı**), **360° fotoğraf**, **video** (YouTube/Vimeo/dosya), kat bilgileri, harita.
- **Yakındaki yerler** (hastane, okul, market, plaj, banka… OpenStreetMap).
- **Toplam maliyet hesaplayıcı** (tapu harcı, KDV, damga, avukat vb. — KKTC kurallarına göre, geçici indirim tarihleri dahil).
- **Kredi ve kira getirisi hesaplayıcı** (`#kredi`), arsada **alan birimi çevirici** (m² / dönüm / evlek / ayakkare / akre).
- **Fiyat geçmişi** ve "Fiyat düştü" etiketi.
- **Günlük kiralıkta müsaitlik takvimi** (3 ay; CRM Pro'daki takvime bağlıysa).
- İletişim: telefon göster, **WhatsApp (hazır mesajla)**, mesaj formu, **görüntülü gezi talebi**, paylaş.
- **Doğrulanmış ilan rozeti** (tapu/yetki belgesi yöneticice onaylandıysa), **Örnek ilan** etiketi (demo ilanlar), ★ Premium / Kurucu rozetleri.
- "Hatalı ilan bildir".
- Etkileşim sayımı (görüntülenme, telefon, WhatsApp, paylaşım) — robotlar ve aynı IP 12 saat tekrar sayılmaz.

### 3.3 Projeler (yeni inşaat)
- Proje sayfası: galeri, broşür PDF, **stok tablosu** (blok/daire/kat/m²/fiyat/durum — Excel'den yapıştırılır), **ödeme planı** (peşinat %, teslimden sonra taksit, faizsiz), **inşaat günlüğü**, yakın yerler, geliştirici bilgisi (kuruluş yılı, teslim edilen proje, inşaat izni no).
- Temsili görsel kullanılırsa "Temsili görsel" etiketi.

### 3.4 Diğer sayfalar
- **Firmalar** listesi ve ofis sayfaları (ofisin ilanları, ekibi).
- **Fiyat Endeksi** (`/tr/fiyat-endeksi/`): şehir ve satılık/kiralık bazında m² medyanı, aylık.
- **Bölge rehberleri** (`/tr/bolge/…`, 5 dil).
- **Satın Alma Rehberi**, **SSS**, **Blog** (çok dilli), **Hizmetler**, **Emlakçılar İçin** tanıtım sayfası, **Mülk Yönetimi** tanıtım sayfası, Hakkımızda, İletişim.
- **Yasal sayfalar** (5 dil): Gizlilik, Çerez Politikası, Kullanım ve Üyelik Şartları, Paket Satış ve İade Koşulları, Tarayıcı eklentisi gizlilik politikası. Son güncelleme: 7 Aralık 2026.
- **Çerez onayı:** zorunlu / analiz / pazarlama ayrı ayrı; GA4, Pixel, AdSense yalnız izinle yüklenir.
- **PWA:** telefona uygulama gibi eklenebilir; Web Push bildirimleri.

### 3.5 Müşteri asistanı (sohbet balonu)
- Sağ altta **"AdaCasa Asistan"** (Claude Haiku), 7/24, 5 dil.
- Araçları: ilan arama, ilan ayrıntısı, satın alma masrafları, iletişim formu (ilan sahibine / emlakçılara / yöneticiye), sorun bildirimi.
- "Geri al", "Yeni sohbet", "Önceki sohbete dön". Sohbet metni saklanmaz. Günde 800 mesaj sınırı, kişi başı saatlik sınır.
- Sorun olursa (YZ hatası, sınır, form hatası, şikâyet) yöneticiye Telegram + e-posta.

---

## 4. Üyelik ve Panelim (emlakçı / ilan sahibi)

### 4.1 Üyelik
- Türler: emlak ofisi, danışman, inşaat firması, bireysel (sahibinden).
- Kayıt: e-posta doğrulama ya da Google/Facebook; Turnstile koruması; ofis/inşaat hesapları yönetici onayıyla açılır.
- Profil: logo, ad, telefon, WhatsApp, web sitesi, açıklama; **ofis sayfası**.
- **Ofis ekibi:** ofis danışmanlarını e-postayla davet eder; danışman ayrılınca ofise ait ilanlar kilitlenir, yönetici **portföy aktarımı** ile devreder.

### 4.2 Panelim sekmeleri
Özet · İlanlarım · İlan ekle · Talepler · CRM Pro · Mülk Yönetimi · Paketim · Sosyal medya · Sitem ve XML · Profil ve vitrin · Telegram (sekmeler üyenin türüne ve paketine göre görünür).

### 4.3 İlan verme yolları
1. **Panel formu** (TR/EN/RU metin sekmeleri, fotoğraf sürükle-bırak, 360°, video, harita).
2. **Telegram botu:** serbest yazı ya da **sesli mesaj** + fotoğraflar → Claude alanları çıkarır, TR/EN/RU başlık ve açıklama yazar → emlakçı ✅ ile onaylar.
3. **XML aktarma:** ofisin kendi yazılımının XML akışı (Kyero vb., biçim bağımsız) günlük okunur; yeni ilan eklenir, değişen güncellenir, akıştan kalkan pasife alınır (en çok 15 foto).
4. **Chrome eklentisi "İlan Aktarıcı"** (Chrome Web Store, liste dışı): AdaCasa ilanını başka portallara tek tıkla aktarma (filigransız temiz fotoğraf kullanılır).
5. **API anahtarı** ile kendi yazılımından.

### 4.4 İlan kalitesi ve güven
- **Yönetici onayı:** yeni ilan kısa kontrolden sonra yayına çıkar.
- **Kopya ilan denetimi:** fotoğraf parmak izi (dHash) + metin benzerliği; kopya puan almaz.
- **İlan teyidi:** 60 günde bir "#X nolu ilanınız aktif mi?" (Telegram + e-posta); 3 gün yanıt yoksa pasif, "İlan aktif" deyince geri gelir.
- **Doğrulanmış ilan:** tapu/yetki belgesi yüklenir, yönetici inceler, onaylanınca rozet.
- **Filigran:** büyük fotoğraflarda AdaCasa logosu; küçük resim ve aktarım için temiz kopya.
- **Sanal eşya yerleştirme:** boş oda fotoğrafları bulunur, emlakçı Telegram'dan onaylarsa eşyalı örnek görsel üretilir (etiketli).

### 4.5 İstatistik ve rapor
- İlan başına son 30 gün görüntülenme / telefon / WhatsApp / paylaşım.
- **Aylık rapor:** her ayın 1–3'ünde önceki ayın raporu Telegram + e-posta (`wp emlak rapor`).

### 4.6 Emlakçının kendi sitesi için
- **İlan vitrini (yerleştirme kodu):** `<div data-adacasa-vitrin="ofis-adi">` → ofisin ilanları kendi sitesinde (iframe, otomatik yükseklik, dil/tür/para seçimi).
- **XML akışı ile içe aktarma** (yukarıda).

---

## 5. CRM (müşteri takibi)

### 5.1 Talepler (herkes)
- İlan/proje formundan, WhatsApp'tan, asistandan gelen talepler; aşama, not, hatırlatma zamanı; hatırlatma Telegram/push ile.

### 5.2 CRM Pro (Premium ve kurucu üyeler)
- **Satış panosu:** sürükle-bırak aşamalar, tahmini tutar + komisyon, sütun toplamları; kırmızı = geciken, sarı = 7 gün aranmamış.
- **Görevler ve geçmiş:** 15 dk önce bildirim; her sabah 08:30 özet.
- **Kriter + otomatik eşleştirme:** müşterinin aradığı (talepten/ilandan ±%25 otomatik) → yeni ilan çıkınca saatlik eşleşme, müşterinin dilinde hazır **WhatsApp mesajı** (5 dil).
- **Ofis içi atama** ve sırayla dağıtım.
- **Raporlar** + CSV dışa aktarma.
- **Yapay zekâ:** nottan kriter çıkarma, mesaj taslağı, yazarak/sesle müşteri ekleme (telefon/e-posta YZ'ye gönderilmeden ayıklanır; günde 60).
- **Telegram:** "yeni müşteri …", `/musteri`, `/gorevler`, `/bugun` (5 dilde anahtar sözcükler).
- **Kira takibi:** sözleşme, aylık tahsilat, gecikme bildirimi (09:05), kiracıya kendi dilinde hatırlatma, ev sahibine yıllık özet, bitişe 60/30/7 gün uyarı.
- **Günlük kiralık takvimi:** Airbnb/Booking iCal içe (saatlik) ve dışa aktarma, çakışma uyarısı.
- "Müşteriyi sil" kalıcı siler (notlar, görevler, eşleşmeler dahil).

---

## 6. Mülk Yönetimi (ayrı hizmet, 1.36–1.37)

Ev sahibi, yatırımcı ve emlak ofisinin kiraladığı/yönettiği mülklerini tek ekrandan takibi. İlan paketinden bağımsızdır.

- **Mülkler:** uzun dönem, günlük kiralık, boş, kendi kullandığı; site/blok grubu, kod, adres, aidat, ev sahibi, temizlikçi, yönetim komisyonu (%).
- **Kiracı / sözleşme:** kira, ödeme günü, depozito (tutuluyor/iade), faturaları kim öder, başlangıç/bitiş, kiracı dili.
- **Ödemeler (tahakkuk):** kira, aidat, elektrik, su, internet, gaz, vergi → ödendi / gecikti / eksik / bugün; aylık kayıtlar kendiliğinden açılır.
- **Giderler:** tamir, temizlik, eşya, boya, fatura, aidat, vergi, sigorta, komisyon — fiş/fatura eklenebilir.
- **Günlük kiralık:** rezervasyonlar, Airbnb/Booking iCal **iki yönlü** (fiyat/mesaj eşleşmesi yok), çakışma uyarısı, çıkışta otomatik **temizlik işi**, ev durumu (temizlenecek / hazır / sorun).
- **İşler:** temizlik ve tamir; başladım/bitti, fotoğraf.
- **Teslim tutanağı:** fotoğraflı giriş-çıkış kaydı.
- **Belgeler:** sözleşme, fotoğraf, fatura — korumalı alanda, yalnız süreli imzalı bağlantıyla açılır.
- **Kişiler ve gizli bağlantı sayfaları** (giriş gerektirmez, arama motoruna kapalı, 5 dil):
  - Ev sahibi: mülkleri, durum, **aylık rapor** (gelir, gider, yönetim ücreti, net; yazdır/PDF).
  - Temizlikçi / tamirci: iş listesi, başladım/bitti, fotoğraf.
  - Kiracı: **arıza bildirimi** (fotoğraflı), açık bildirimleri, kira ödemeleri.
  - İsteyen Telegram'a bağlanır; iş ve rapor bildirimleri Telegram'dan gider.
- **Aylık rapor** her ay başında ev sahibine Telegram/e-posta.
- **Excel'den toplu yükleme** (yapıştır; aynı mülk ikinci kez eklenmez) ve dışa aktarma.
- **Telegram:** sabah özeti, geciken kira, yeni arıza, `/mulk` komutu; kirayı "ödendi" düğmesiyle işaretleme.
- **1.37 — Boş mülkten ilan taslağı:** tek düğmeyle ad, şehir, son kira, aidat ve 15 fotoğraf ilan taslağına aktarılır; emlakçı kontrol edip yayınlar.
- **1.37 — Telegram'dan YZ ile ödeme/gider kaydı:** "A-5'in aralık kirası geldi 650 sterlin, havale" (yazı ya da ses) → Claude özetler (hangi mülk, kalan borç, fazla ödeme uyarısı) → **✅ Kaydet** ile kaydedilir. Telefon/e-posta YZ'ye gitmez.
- **1.37 — Logolu sayfalar (100 paket):** bağlantı sayfaları firmanın logosu, adı ve rengiyle açılır; altta küçük "AdaCasa altyapısıyla". Panelde aç/kapat + renk.
- **Fiyat:** ilk 5 mülk ücretsiz · Mülk Yönetimi 25: £50/ay (£500/yıl) · Mülk Yönetimi 100: £100/ay (£1.000/yıl) · 100+ özel fiyat. Sınır aşılırsa salt okunur (veri silinmez).

---

## 7. Paketler, fiyatlar ve ödeme

### 7.1 İlan paketleri (ücretli model)
| Paket | Fiyat | İçerik |
|---|---|---|
| Tek İlan | £10 | 1 ilan, 180 gün |
| Standart | £39/ay · £390/yıl | ilan yayınlama |
| Premium | £59/ay · £590/yıl | ilan + aktarım (Chrome eklentisi) + sosyal medya + CRM Pro + hizmetlerde %10 indirim |
| Proje Standart | £119/ay | proje başına |
| Proje Premium | £199/ay | proje + ana sayfa/liste başı + ★ rozet |

- Taslak her zaman ücretsiz; paketsiz yayın istenirse paket ister.
- **Paket bitince:** Standart/Premium/kurucu ilanları YAYINDA KALIR, yalnız yeni ilan ve paket özellikleri durur; Tek İlan 180 günde kalkar; biten proje yayından kalkar.
- **Lansman:** ilk 10 proje + kurucunun ilk projesi 3 ay ücretsiz.
- Muaf hesaplar: site ekibi.

### 7.2 Kurucu üye
- İlk 100 ofis/inşaat/danışman: **12 ay Premium ücretsiz**, taahhüt ve kart yok, ücretli plana geçişte 30 gün önce haber. 🏅 rozet, sayfada "Kalan kontenjan X / 100".

### 7.3 Vitrin (doping)
Öne çıkan £3/hafta · Ana sayfa vitrini £9 · Kategori vitrini £5 · Acil £2 · 5 kez yukarı taşıma £2 · Vitrin Pro £29/ay.

### 7.4 İlan puanı
- İlan 14 gün yayında kalınca 10 puan, kalite bonusu +5 (8+ foto ve video/360 ya da uzun açıklama); XML ilan 3; ayda en çok 30 ilan.
- 1 puan = £0,10. Vitrin tamamen puanla, diğer paketlerin %50'sine kadar puanla. 12 ay kullanılmayan puan silinir.
- Ofis ekibinin puanları ofis cüzdanına. Yönetim: Emlak → Puanlar; Telegram `/puan`.

### 7.5 Hizmetler (`/tr/hizmetler/`)
Yerinde fotoğraf, drone, tanıtım videosu, 360° tur, kat planı, tam paket, proje ilerleme çekimi, web sitesi ve reklam yönetimi — talep formu; fiyatlar Emlak → Hizmetler'den.

### 7.6 Ödeme
- **Havale/EFT (açık):** sipariş anında güncel kurla TL tutar sabitlenir; üye açıklamaya sipariş kodunu (AdaCasa01, AdaCasa02…) yazar, dekont yükler; yönetici "Ödendi — paketi ver" der. Üyeye e-posta, yöneticiye Telegram.
- **Kart (hazır, kapalı):** NestPay/Cardplus 3D Pay Hosting; kart bilgisi siteye gelmez.

---

## 8. Telegram botu (tek merkezi bot)

**Emlakçı için:**
- Bağlanma: Panelim → Telegram → kod/bağlantı.
- İlan verme (yazı/ses + foto), `/duzenle`, doğrulama belgesi, fiyat değiştirme.
- Yeni talep, eşleşme, görev, teyit soruları, aylık rapor, puan bildirimi.
- CRM Pro komutları, Mülk Yönetimi bildirimleri ve ödeme kaydı.
- **Dil:** sohbet TR değilse tüm mesajlar Claude ile emlakçının diline çevrilir (EN/RU/DE/AR; `/dil`); telefon/bağlantılar çeviriye gitmez.

**Yönetici için** (yalnız yönetici sohbeti):
- `/ilan 123` (düzenle, yayınla, kaldır, sil), yeni üye onayı, havale bildirimleri, `/puan`, asistan sorunları, günlük sağlık kontrolü, yeni blog yazısı bildirimi.

---

## 9. Sosyal medya ve pazarlama

- **Otomatik paylaşım:** yeni ilan → AdaCasa Facebook sayfası + Instagram (@adacasa.kibris); Premium üyenin kendi sayfasına da.
- **Reels kuyruğu:** Emlak → Reels — video + açıklama + KKTC saati → zamanında Instagram ve Facebook Reels.
- **Blog:** her gün Türkçe yazı + dönüşümlü bir yabancı dil (EN → RU → DE → AR); kalite kapısı (en az 700 kelime, kapak, dil uyumu, kumar yok); yayında Telegram bildirimi + IndexNow; RSS → n8n paylaşım.
- **SEO:** site haritası, hreflang (5 dil), canonical, JSON-LD (ilan, proje, organizasyon, SSS), `llms.txt`, IndexNow, Search Console izlemesi; haftalık SEO raporu.
- **Reklam alanları:** AdSense ya da doğrudan satılan reklam (alan başına mod).
- **Tavsiye kodu** ve **Emlakçı rehberi / Z broşür / CRM Pro PDF'leri** (5 dil, emlakçılar sayfasında dile göre).

---

## 9b. Ofisler Arası Paylaşım (MLS) — 07.12, eklenti 1.38.0 / tema 1.29.0

- Panelim → **Ofisler Arası** sekmesi (yalnız ofis, inşaat firması, danışman; ev sahibi göremez). Şimdilik ücretsiz (`ec_mls` seçeneği, `need_pkg`=0).
- Katılım: 5 kuralı kabul + varsayılan komisyon payı (karşı emlakçıya %10–100). İstediği an çıkabilir (ilanları havuzdan, açık talepleri listeden kalkar).
- **Portföyüm:** yayındaki ilanı havuza açma, ilana özel pay ve not (nottaki telefon/e-posta otomatik silinir).
- **Taleplerim:** müşterinin aradığı (tür, şehir, oda, fiyat aralığı) — ad/telefon yazılmaz; 90 gün geçerli, en çok 50 açık talep.
- **Eşleşme:** saatlik ve paylaşım anında; uyan ilan + talep iki tarafa Telegram + bildirim.
- **Teklif:** "Alıcım var" (havuz ilanına) ya da "Portföyümden öner" (başka ofisin talebine); karşı taraf Telegram'dan ya da panelden kabul/ret; kabul edilince ad, ofis, telefon, WhatsApp, e-posta birbirine açılır. Günde en çok 30 teklif.
- AdaCasa aracı değildir, komisyondan pay almaz (kullanım şartları 6b, gizlilik maddesi; 5 dil).
- Kod: `includes/mls.php`, tablolar `ec_mls_shares/reqs/matches/offers`, REST `/api/v1/me/mls`; tema `assets/js/mls.js`, `inc/i18n-mls.php`. Testler `testler/mls-test.php` (36), `testler/e2e/11-mls.js` (20).

## 9c. Basic paket ve "Yalnız havuzda" ilan — 07.12, eklenti 1.39.0 / tema 1.30.0
- **Basic** £19/ay (£190/yıl), paket kodları `basic` (24) ve `basic_yil` (25), özellik `listing,telegram,live_cap`: aynı anda en çok **10 ilan** yayında (yayında + onay bekleyen + yalnız havuzda sayılır; satılan/kaldırılan yer açar). CRM, aktarım, sosyal paylaşım yok; MLS var. Bitince ilanlar yayında kalır (Standart/Premium ile aynı "B" kuralı), yalnız yeni ilan durur.
- **Tek İlan** artık yalnız ev sahibine (`kind=sahibi`); ofis/danışman sipariş edemez (`ec_invalid`), panelde görmez.
- **Yalnız havuzda göster**: ilan formunda kutu (`mls_only`). İşaretlenince ilan durumu `mls` olur: sitede, aramada, site haritasında, sosyal paylaşımda görünmez; yalnız MLS üyesi ofisler havuzda (🔒 etiketi) ve ilan sayfasında (önizleme) görür. `mls_shares.private` (db 29). Kutu kaldırılınca normal yayın kuralı (danışman → onay). Havuzdan ayrılan ofisin bu ilanları pasife düşer. Teyit (60 gün) bu ilanlara da sorulur.
- Emlakçılar İçin sayfasına MLS kartı (5 dil); rehber v14 / Agents-Guide v4, Z broşür v13 / Brochure v6 (Basic satırı, MLS kutusu).
- Testler: `testler/mls-test.php` (47), `ucretli-ilan-test.php` (52), e2e `11-mls.js` (24).

## 9d. Basic 180 gün, yükseltme teklifi, sahip izni, havuz raporu — 07.12, eklenti 1.40.0 / tema 1.31.0

- **Basic bitince:** ilanlar 180 gün daha yayında kalır (`EC_BASIC_GRACE_DAYS`, `ec_listing_kept`), sonra pasife düşer (silinmez). Standart/Premium/kurucu ilanları süresiz kalır, Tek İlan biter bitmez kalkar. Kullanım şartları, SSS, asistan, paket notları, rehber v15 / broşür v14 (5 dil) güncel.
- **Yükseltme teklifi** (`includes/upgrade.php`): Basic üyesi 10 ilan sınırına gelince Telegram + e-posta (7 günde en çok bir kez); Standart/Premium aylık ilk ay %50 (£19,50 / £29,50), yalnız bir kez ve daha önce sınırsız paketi (Standart/Premium/kurucu) olmamış üyeye. Sipariş notu "Basic geçiş". Kapatma: `ec_upgrade_off` seçeneği.
- **Yalnız havuzda → sahip izni:** ilan formunda "Mülk sahibinin yazılı iznini aldım" kutusu zorunlu; zaman `mls_shares.owner_ok_at` (db 30). Kullanım şartları 6b'ye madde (5 dil).
- **Aylık rapora havuz satırı:** kaç ofis ilanlarınızı inceledi (`mls_views`, günlük tekil), gelen/kabul edilen/gönderilen ortak çalışma teklifleri; havuza katılmamış ofislere davet satırı.
- **Duyuru:** 07.12 canlıda duyuru gönderilecek gerçek ofis yoktu (aktif ofislerin hepsi demo, iç hesap ya da Feriha) — gönderilmedi. Kullanıcı kararı: Feriha’ya gönderilmeyecek, ilk gerçek ofisler üye olunca duyuru gönderilecek (o gün alıcı listesini kullanıcıya bildir).
- Testler: ücretli ilan 60, MLS 53, e2e 11-mls 27.

## 9e. İlan Asistanı (site içi sohbet) — 07.12, eklenti 1.41.0 / tema 1.32.0
- Panelim → "🤖 İlan Asistanı" sekmesi (`?bolum=asistan`); Özet'te hızlı düğme, İlanlarım'da her satırda "Asistanla düzenle" (`&ilan=ID`), Yeni İlan formunda tanıtım kutusu. Telegram'dan ilan verme aynen sürüyor; ikisi aynı yapay zekâyı (`ec_ai_extract`) kullanır.
- Yazarak ya da 🎤 konuşarak (Cloudflare Whisper, en çok 180 sn; çıkan yazı önce kutuya gelir, üye bakıp gönderir; ses saklanmaz), fotoğraf (📷, sürükle-bırak, yapıştır; 360° panorama otomatik ayrılır). Taslak kart: masaüstünde sağda, telefonda sohbetin içinde; kapak ⭐, sil 🗑, eksik alan uyarısı, aidat sorusu (satılık/kiralık, arsa değil), benzer ilan uyarısı, ✅ Yayınla (paket kapısı aynen; paket yoksa 💳 mesajı), Formda aç, Taslağı sil.
- Var olan ilan: değişiklikler yalnız ÖNERİ olarak gelir, alan alan işaretlenip "Seçilenleri kaydet" ile yazılır; Satıldı/kiralandı, Yayından kaldır, Yeniden yayınla, Bitti. Ofis tutumundaki (hold_office_id) ilan 423.
- Arka uç `includes/listing-assistant.php`: oturum `tg_drafts` chat_id `web:{üye}`; iş arka planda (`ec_tg_defer`), tarayıcı 1,8 sn'de bir sorar, 240 sn'de takılan iş sıfırlanır; günlük sınır YZ 60 / ses 40 (`ec_la_*` geçicileri); geçici fotoğraflar `uploads/ec-asistan/{üye}/` (3 günde silinir); YZ hatası `ec_la_last_error` + yöneticiye 30 dk'da bir bildirim. REST `/api/v1/me/assistant` (+ message, photo, photo-action, voice, publish, cancel, fee, edit, apply, status, done, listings). Kaynak etiketi `asistan`. `ec_voice_transcribe(ses, dil, max, dil_zorla)`.
- Tema: `inc/i18n-asistan.php` (5 dil), `templates/parts/asistan.php`, `assets/js/asistan.js`, `assets/css/asistan.css`.
- 1.41.1: mesajda ilan numarası geçerse (`ec_la_ref_id`: "#11017", "11017 nolu/numaralı", "ilan no 11017", "Nr.", "№", "رقم") o ilan düzenlemeye açılır ve değişiklik öneri olarak gelir; yeni taslak açılmaz. Numara üyenin değilse/yoksa 404 + uyarı (açık düzenleme yerinde kalır), yarım yeni taslak varken 409. Çıplak sayı ("fiyat 270000") numara sayılmaz.
- 1.41.2 Telegram: aynı numara tanıma (`ec_la_ref_id`) botta da; "11017 nolu ilanın fiyatı 270.000 oldu" (yazılı ya da sesli) → `ec_tg_edit_start(..., quiet)` + `ec_tg_correct` → değişiklik HEMEN uygulanır (Telegram'ın eski düzenleme davranışı; sitede ise öneri+onay). Başkasının/olmayan numara: "size ait değil", yarım yeni taslak varken uyarı. Yardım metnine örnek eklendi. Test `wordpress/testler/tg-ilan-no-test.php` (15; Telegram/Claude/Whisper taklit).
- 1.41.3 Telegram ONAY (kullanıcı kararı 07.12): var olan ilanda yazılı/sesli değişiklik artık hemen kaydedilmez; `ec_tg_correct` `ec_la_changes` ile öneri hazırlar (`pending`, `pending_list`, `pending_sel`, `pending_tok`), mesaj "📝 #ID için önerilen değişiklik" eski→yeni + düğmeler (`tq:{taslak}:{jeton}:{i|ok|no}`; 2+ değişiklikte ☑️/⬜ işaret aç-kapa). ✅ Onayla seçilenleri `ec_listing_update` ile kaydeder + güncel kart; ❌ Vazgeç ilanı aynı bırakır. Yeni öneri gelince eski düğmeler geçersiz (jeton). Yeni ilan taslağında düzeltme eskisi gibi doğrudan. Test tg-ilan-no-test.php 25.
- Rehber 7.2 (07.12, tema 1.32.1): 4. sayfa "İlanlarınızı yönetmek" İlan Asistanı + numarayla değişiklik + ✅ Onayla/❌ Vazgeç akışını anlatır, 5 dilde. Sitede AdaCasa-Emlakci-Rehberi-v16.pdf, AdaCasa-Agents-Guide-{EN,RU,DE,AR}-v6.pdf. Z broşüre HENÜZ eklenmedi (kullanıcı kararı). Not: ceviri/*.govde.html eski (MLS yok); rehber-a4-{dil}.html doğrudan düzenlenir, sayfa sıkıştırma kuralları </body> öncesinde. (16.12 güncelleme: govde dosyaları güncel; RU/DE/AR rehber-cevir.py ile üretilir. Rehber 7.4: 9. sayfa AdaBook, sitede AdaCasa-Emlakci-Rehberi-v19.pdf, Agents-Guide-*-v9.pdf.)
- Gizlilik (5 dil): Anthropic maddesine "paneldeki İlan Asistanı (yazılı veya sesli)" eklendi; son güncelleme tarihi DEĞİŞTİRİLMEDİ.
- Testler: `wordpress/testler/ilan-asistani-test.php` (83), tarayıcı `testler/e2e/12-asistan.js` (46; masaüstü, ses, iPhone, 5 dil). Canlıda test ilanı oluşturulmadı; ilk gerçek kullanımda sonucu kontrol et.

## 10. Yönetim (WordPress → Emlak menüsü)

İlanlar (onay, fotoğraf/360) · Yeni ilan · Danışmanlar/Üyeler · Paketler (+ Siparişler, Ödeme ayarları) · Puanlar · Hizmetler · Sosyal medya · Reels · Müşteri asistanı · Portföy aktarımı · Reklam alanları · Ayarlar (şirket ve yasal bilgiler, Telegram, YZ anahtarları, hız/önbellek, çerez) · **Canlıya çıkış kontrolü** (yeşil/sarı/kırmızı liste).

---

## 11. Güvenlik ve gizlilik

- Cloudflare proxy + WAF, Turnstile, ModSecurity, fail2ban; XML-RPC kapalı, yazar arşivi kapalı, güvenlik başlıkları, dosya düzenleme kapalı.
- API anahtarları yalnız özet (SHA-256) olarak saklanır; Telegram ve POS anahtarları şifreli.
- Belgeler korumalı klasörde, süreli imzalı bağlantıyla.
- Telefon/e-posta yapay zekâya gönderilmeden ayıklanır; asistan sohbeti saklanmaz.
- KVKK/GDPR uyumlu gizlilik ve çerez metinleri (5 dil), çerez tercihleri her zaman değiştirilebilir.
- Hız sınırları (form, asistan, YZ, puan, bildirim).

---

## 12. Zamanlanmış işler (özet)

| Ne zaman | İş |
|---|---|
| 5 dk | CRM görev hatırlatma, Reels yayını, XML ilan işleme |
| Saatlik | CRM yeni ilan eşleşmesi, iCal takvimleri, kurucu üye taraması, mülk yönetimi takvim/temizlik |
| Günlük | kur güncelleme, fiyat endeksi, ilan teyidi, paket bitişleri, puan kazanımı, kira gecikmeleri (09:05), mülk yönetimi sabah özeti (08:00), CRM özeti (08:30), XML akış okuma |
| Aylık (1–3'ü) | emlakçı ilan raporu, ev sahibi mülk raporu |

---

## 13. Henüz olmayanlar / sırada

- Kartla ödeme (banka sanal POS anlaşması bekleniyor).
- Emlakçılar arası portföy paylaşımı (MLS) — öneri aşamasında.
- Mülk Yönetimi: kiracının online ödemesi, Airbnb/Booking fiyat ve mesaj eşleşmesi, temizlik firması komisyonu.
- Gerçek ilanlar gelince alıcıya yönelik Google Ads kampanyası (emlakçı kampanyası hazır, askıda).
- Demo ilanlar gerçek ilanlar gelince kaldırılacak.

---

## 14. Testler ve kaynak kod

- Kaynak: `nearanbe/pwa` deposu → `wordpress/wp-content/plugins/adacasa-core/` (77 modül) ve `wordpress/wp-content/themes/adacasa-theme/`.
- Testler: `wordpress/testler/` (ücretli ilan 38, proje paket 36, CRM Pro 77, puan 35, mülk yönetimi 55, mülk YZ 30, Telegram dil 31…) ve uçtan uca Playwright testleri `wordpress/testler/e2e/` (üyelik, ilan, ziyaretçi, ofis/proje, puan, CRM, mülk, 5 dil panel, ekip, 1.37).
- Ayrıntılı geçmiş: `docs/devam-notu.md`.
