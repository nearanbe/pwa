# Tüm Projeler: Eksiksiz Özet ve Devir Belgesi

> **Tarih:** 21 Aralık 2026 (akşam)
> **Kapsam:** AdaCasa, Stetosgop, AdaVira, Randevu Asistanı, Feriha Çelik, Mavi Çınar, NearanBe (Vitrinada), ortak sunucu ve otomatik görevler.
> **Güvenlik:** Bu belgede parola, API anahtarı, token ya da IBAN **yoktur**. Yalnızca nerede durdukları yazılıdır.

---

## İçindekiler
1. [Hızlı bakış: siteler ve durumları](#1-hızlı-bakış-siteler-ve-durumları)
2. [Kesin kurallar (sizin kararlarınız)](#2-kesin-kurallar-sizin-kararlarınız)
3. [Ortak altyapı: sunucu, güvenlik, yedek, e-posta](#3-ortak-altyapı)
4. [AdaCasa (adacasa.com)](#4-adacasa-adacasacom)
5. [Stetosgop (stetosgop.com)](#5-stetosgop-stetosgopcom)
6. [AdaVira (adavira.com)](#6-adavira-adaviracom)
7. [Randevu Asistanı (randevu.adavira.com)](#7-randevu-asistanı-randevuadaviracom)
8. [Feriha Çelik (ferihacelik.com.tr)](#8-feriha-çelik-ferihacelikcomtr)
9. [Mavi Çınar (mavicinar.com)](#9-mavi-çınar-mavicinarcom)
10. [NearanBe / Vitrinada](#10-nearanbe--vitrinada)
11. [Sosyal medya ve Meta uygulamaları](#11-sosyal-medya-ve-meta-uygulamaları)
12. [Otomatik (zamanlanmış) görevler](#12-otomatik-zamanlanmış-görevler)
13. [Açık işler ve sizden beklenenler](#13-açık-işler-ve-sizden-beklenenler)
14. [Teknik başvuru (yeni oturum için)](#14-teknik-başvuru-yeni-oturum-için)

---

## 1. Hızlı bakış: siteler ve durumları

| Site | Ne | Güncel sürüm | Durum |
|---|---|---|---|
| **adacasa.com** | KKTC emlak ilan platformu, 5 dil (TR/EN/RU/DE/AR) | Eklenti **adacasa-core 1.64.2**, tema **1.50.5** | Canlı, tanıtıma hazır. 2 gerçek ilan + 63 örnek + 3 Deneme ilanı |
| **stetosgop.com** | KKTC sağlık rehberi + randevu, 3 dil (TR/EN/RU) | Eklenti **stetosgop-core 1.21.2**, tema **1.13.5** | Canlı. Sağlık içeriği KTTB yanıtına kadar askıda |
| **adavira.com** | Girne merkezli dijital ajans | Tema **1.3.5** | Canlı, haftada 3 blog yazısı |
| **randevu.adavira.com** | "Randevu Asistanı" (küçük işletmelere satılan ürün) | Eklenti **randevu-asistani 1.1.0** (WordPress çoklu site) | Canlı, örnek işletme `/ornek/` |
| **ferihacelik.com.tr** | Klinik Psikolog Feriha Çelik'in sitesi | `feriha-randevu` 1.7.1, `feriha-yazi-onay` 1.2.0, `feriha-olcekler` 1.0.0 | Canlı, Telegram asistanı çalışıyor |
| **mavicinar.com** | Bakımevi (müşteri sitesi) | `mavicinar-core` 1.2.1 | Canlı, 3 günde bir yazı |
| **nearan.be** | Instagram tarzı genel ilan sitesi (Next.js) | Depo `nearanbe/vitrinada` | Geliştirme tamam, ödeme kapalı |

**Kod depoları (GitHub):**

| Depo | Dal | İçinde |
|---|---|---|
| `nearanbe/pwa` | `claude/jolly-carson-l927uv` | AdaCasa eklenti + tema + Chrome eklentisi, rehber/broşür kaynakları, testler, bu belge |
| `nearanbe/stetosgop` | `claude/jolly-carson-l927uv` | Stetosgop, Feriha eklentileri, AdaVira teması, Randevu Asistanı, n8n akışları, ortak eklentiler |
| `nearanbe/vitrinada` | `main` | NearanBe (Next.js) |

---

## 2. Kesin kurallar (sizin kararlarınız)

1. **Dil:** Sade Türkçe, adım adım; teknik terim açıklanır. Siz yazılımcı değilsiniz.
2. **Anahtarlar sohbete yazılmaz.** Gerekirse güvenli form ya da site yönetim ekranı kullanılır.
3. **Veri girdileri (02.12):** Komut olmadan hiçbir kayda (ilan, randevu, yazı, ayar) dokunulmaz. Tutarsızlık görülürse **sorulur**. Hiçbir şey **iptal edilmez**.
4. **Güvenlik ve hız (22.11):** Bu işler onay beklemeden yapılır, sonra haber verilir. **Silme ve geri alınamaz işlemler hariç.**
5. **Her şeyi Claude yapar;** sizden yalnızca Claude'un yapamadığı işler istenir (hesap girişi, panel onayı, anahtar üretme).
6. **Gizlilik:** Kişisel bilgileriniz dış servislere gönderilmez.
7. **Yayınlanan içerik:**
   - Rakip site adı yazılmaz; "Airbnb/Booking" yerine "diğer rezervasyon siteleri".
   - "evlek" firma/marka adı olarak kullanılmaz (arazi ölçü birimi anlamında serbest).
   - AdaCasa'da "Koçanı" değil **"Koçan"**.
   - Şişirilmiş rakam, "en büyük", "garanti" yok; Google'a ayrı, yapay zekâya ayrı içerik gösterilmez.
   - Yazılar doğal, insan elinden çıkmış gibi (13.12 kuralı); yapay zekâ kalıpları yasak.
8. **AdaCasa:** Örnek (demo), "(Deneme)" ve "(Test)" ilanlarına komutsuz dokunulmaz. Feriha'nın AdaCasa üyeliği (15) ve ilanı (10073) korunur.
9. **Stetosgop:** KTTB yanıtına kadar tıbbi içerik ve reklam yok.
10. **Feriha:** Yazılar yalnız onun Telegram onayıyla yayınlanır. Canlı eklentisine izinsiz değişiklik yapılmaz. Randevularda iptal yalnız Feriha ya da sizin açık sözünüzle olur.
11. **Ses:** Sitelerde ses hiçbir zaman kendiliğinden çalmaz.
12. **Yasal metinler:** "Son güncelleme" tarihi sizin onayınız olmadan değiştirilmez.
13. **Git:** Yalnız `claude/jolly-carson-l927uv` dalına gönderilir; izinsiz PR açılmaz.

---

## 3. Ortak altyapı

### Sunucu
| Konu | Değer |
|---|---|
| Firma | Poyraz Hosting, Türkiye VPS7 (7 çekirdek, 7 GB RAM, 60 GB) |
| Sunucu adı / IP | `mail.stetosgop.com` / `2.59.117.169` |
| Panel | Plesk: `https://mail.stetosgop.com:8443` (MFA açık) |
| Yazılım | WordPress 7.2, PHP 8.4 |
| DNS | stetosgop, adavira, adacasa Cloudflare'da (turuncu bulut, SSL strict). mail/ftp/webmail/n8n kayıtları gri kalmalı. |
| Saat dilimi | Tüm siteler KKTC saati (`Asia/Famagusta`; Stetosgop `Europe/Nicosia`). KKTC kışın UTC+2. |

**WP Toolkit örnek numaraları:** 1 ferihacelik · 5 stetosgop · 6 adavira · 7 mavicinar · 9 adacasa · 10 randevu.adavira.com

### Güvenlik
- **Ortak eklenti** `guvenlik-sertlestirme.php` (5 sitede):
  - XML-RPC kapalı (403).
  - Yazar arşivleri ana sayfaya yönlenir.
  - Kullanıcı site haritası kapalı.
  - Güvenlik başlıkları ekleniyor.
- Tema/eklenti düzenleyicisi tüm sitelerde kapalı (`DISALLOW_FILE_EDIT`).
- Fail2ban (14 kural) ve ModSecurity açık; Imunify360 kurulu.
- Cloudflare: WAF (xmlrpc engelli, wp-login doğrulamalı) ve AdaCasa'da hız sınırı.
- **Plesk güvenlik duvarı (08.12):** SSH 22, FTP 21 ve SFTP 8023 kapalı. Acil erişim Plesk içindeki SSH Terminal'den yapılır.
- **Turnstile (robot koruması):** Stetosgop ve AdaCasa formlarında ve girişte.
- **15.12:** sitelerdeki `.yedek-*` dosya kopyaları silindi (internetten okunabiliyordu). Yeni yedekler web dışına yazılır.

### Yedekleme
- Plesk sunucu yedeği her gece (~03:00 KKTC) alınır: artımlı, haftada bir tam, Google Drive'a.
- Sunucuda yerel yedek tutulmuyor.

### E-posta
- 5 sitede DKIM ve DMARC geçiyor.
- Ortak eklenti `posta-teslim`: gönderen `bilgi@alanadı`, gönderen adı site adı.
- Feriha Brevo ile gönderiyor.
- Claude **info@stetosgop.com kutusunu okuyamaz**; gelen cevapları siz bildirirsiniz.

### Ortak servisler
- **Cloudflare Workers AI** (ücretli hesap):
  - Görsel üretimi: flux-1-schnell / flux-2-dev.
  - Ses→yazı: Whisper.
- **Claude (Anthropic) API:**
  - AdaCasa asistanı ve ilan çevirisi;
  - Stetosgop Telegram botu;
  - Feriha botu;
  - Randevu Asistanı;
  - NearanBe.
- **Search Console köprüsü** (Stetosgop eklentisinde):
  - 5 mülk erişimde; yazı görevleri konu seçerken bunu kullanır.
  - Hizmet hesabı: `search-console@stetosgop.iam.gserviceaccount.com`.
- **Google Analytics:** "AdaVira" hesabı altında; yalnızca çerez onayından sonra yüklenir.
- **IndexNow:** yeni sayfalar Bing ve Yandex'e anında bildirilir (tüm siteler).
- **Yapay zekâ görünürlüğü** (`ai-gorunurluk.php`, 5 sitede):
  - robots.txt'de yapay zekâ arama botlarına izin;
  - `/llms.txt`.
- **n8n** (`n8n.stetosgop.com`): RSS → Facebook/Instagram paylaşım akışları (Stetosgop, AdaVira, AdaCasa blog).
- **Telefona bildirim:** AdaCasa Telegram yönetici sohbeti + push bildirimi.

---

## 4. AdaCasa (adacasa.com)

### 4.1 Genel
- **Diller:** TR, EN, RU, DE, AR (Arapça sağdan sola).
- **Barındırma:** Cloudflare proxy açık; sayfa önbelleği ve statik dosyalarda 30 gün önbellek.
- **Hız:** Lighthouse ana sayfa mobil 88, masaüstü 86.
- **Görünüm:** Ana sayfa görseli sade Girne limanı fotoğrafı (Wikimedia, atıflı).
- **WordPress izleri gizli:**
  - adresler `/medya/`, `/tema/`, `/ek/`, `/dosya/…pdf`, `/api/v1/`;
  - site haritası `/sitemap.xml`.
- **Veri (21.12):**
  - 2 gerçek ilan: #10073 Feriha, #10078 İskele.
  - 63 örnek ilan, "Örnek ilan" etiketli.
  - 3 "(Deneme)" ilanı.
  - Firmalar ve projeler.
  - Yayında **eksik dili olan ilan yok**.

### 4.2 Ziyaretçiye yönelik özellikler
- Satılık / kiralık / günlük kiralık / projeler araması:
  - harita;
  - doğal dille arama ("Girne'de havuzlu 3+1");
  - sesli arama.
- **İlan sayfası:**
  - fotoğraf galerisi, 360° ve video;
  - fiyat geçmişi ve "Fiyat düştü" rozeti;
  - toplam maliyet, kredi ve kira getirisi hesaplayıcı;
  - m² / dönüm / evlek çevirici;
  - yakın yerler: KKTC'ye özel yerleşik harita verisi, dış servise bağlı değil;
  - görüntülü gezi talebi;
  - WhatsApp (hazır mesajlı);
  - paylaşım;
  - ofisin diğer ilanları.
- **Ziyaretçi araçları:**
  - favoriler;
  - karşılaştırma (en çok 4 ilan);
  - fiyat alarmı;
  - kayıtlı arama bildirimi;
  - Web Push.
- **Rehber sayfaları:**
  - bölge rehberleri (SSS'li);
  - satın alma rehberi (dijital tapu TAKBİS bölümü dahil);
  - kiralık şehir rehberleri;
  - fiyat endeksi (gerçek ilan sayısı eşiğe ulaşınca kendiliğinden yayına girer).
- **Müşteri asistanı** (sağ altta, yapay zekâ, 5 dil):
  - ilan arar, masrafları anlatır, form toplar;
  - sesli mesaj ve sesli yanıt verir;
  - sohbet metni saklanmaz.
  - 21.12'den beri telefonda ana sayfa ilk ekranında gizli, kaydırınca çıkar.
- **AdaBook** (komisyonsuz günlük kiralık rezervasyonu):
  - talep → ev sahibi onayı → kapora doğrudan ev sahibine;
  - diğer rezervasyon siteleriyle iCal eşitleme.
- **Blog:**
  - her gün Türkçe yazı + dönüşümlü bir yabancı dil yazısı (EN→RU→DE→AR);
  - kalite kapısı: kısa, dil uyumsuz, görselsiz ya da kumar içerikli yazı yayınlanmaz.

### 4.3 Emlakçı / üye özellikleri (Panelim)
- **Üyelik türleri:** Bireysel (Sahibinden), Emlak Danışmanı, Kurumsal Emlak Ofisi, İnşaat Firması.
- **Giriş:** Google / Facebook ile giriş.
- **Tek sayfa ilan formu** (21.12):
  - sıra: temel bilgiler → başlık/açıklama → fotoğraf/video/360° → konum → özellikler → vitrin;
  - bölge açılır listesi + "Diğer (kendim yazayım)";
  - kategoriye göre alanlar açılıp kapanır.
- **Proje formu** ve **Mülk Yönetimi formu** tek ekranda.
- **Telegram ilan asistanı:** 2 fotoğraf + 3 satır (ya da sesli mesaj) → 5 dilde ilan.
- **Panel İlan Asistanı** (sohbetle ilan).
- **Otomatik çeviri:** ilan yayına girince 20 sn içinde eksik dillere çevrilir.
- **Otomatik paylaşım:** Facebook + Instagram, Reels kuyruğu.
- **CRM Pro:**
  - satış panosu, görevler, eşleştirme, raporlar;
  - Telegram'dan müşteri ekleme;
  - kira takibi.
- **Mülk Yönetimi:**
  - kira, aidat, temizlik, tamir;
  - kiracı/temizlikçi/tamirci sayfaları;
  - Excel toplu yükleme.
- **MLS** (ofisler arası paylaşım havuzu).
- **Ekip:**
  - ofis ↔ danışman daveti, davet bağlantısı;
  - ofis sayfasında "Ekibimiz".
- **Rozetler:**
  - doğrulanmış ilan;
  - doğrulanmış ofis (belge onayı);
  - 🏅 kurucu üye.
- **İlan puanı:**
  - 14 gün yayında kalan ilan 10 puan (1 puan = £0,10);
  - tavsiye puanı (iki tarafa 500 puan);
  - yöneticiden hediye puan.
- **İlan dışa aktarma ve vitrin:**
  - XML ile toplu ilan aktarma;
  - emlakçı sitesine ilan vitrini (yerleştirme kodu).
- **İstatistik ve teyit:**
  - ilan istatistiği ve aylık rapor (Telegram + e-posta);
  - ilan teyidi (60 günde bir "ilanınız aktif mi?").
- **Profil sayfası:** lacivert bant, WhatsApp/ara/mesaj, istatistik kutuları, ekip, projeler, ilanlar.

### 4.4 Fiyatlar (kesin, sizin onaylarınız)
| Paket | Fiyat |
|---|---|
| Tek İlan (yalnız mülk sahibi) | £10 / 180 gün |
| Basic (10 aktif ilan) | £19/ay · £190/yıl |
| Standart (sınırsız) | £39/ay · £390/yıl |
| Premium (+CRM Pro, aktarım, sosyal) | £59/ay · £590/yıl |
| Proje Standart / Premium | £119/ay · £199/ay |
| Mülk Yönetimi | İlk 5 mülk ücretsiz; 25 mülk £50/ay, 100 mülk £100/ay |
| Vitrin (doping) | Öne çıkan £3/hafta, ana sayfa £9, kategori £5, acil £2, Vitrin Pro £29/ay |

- **Ev sahibine kampanya:** aynı anda 2 ücretsiz kiralık ilan (180 gün).
- **Lansman:**
  - ilk 100 emlak danışmanı 🏅 kurucu üye olur;
  - ilk 100 ofis ve inşaat firması da 12 ay ücretsiz Premium alır;
  - taahhüt yok, kart istenmez, ücretli plana geçişten 30 gün önce haber verilir;
  - kurucunun ilk projesi 3 ay hediye.
- **Paket bitince:** Standart, Premium ve kurucu ilanları **yayında kalır**; yalnız Tek İlan yayından kalkar.
- **Ödeme:**
  - havale (Enpara TL hesabı; tutar güncel kurla TL'ye çevrilir);
  - referans kodu AdaCasa01, AdaCasa02…;
  - onay elle verilir ("Ödendi — paketi ver").

### 4.5 Tanıtım malzemeleri
- **Emlakçı Rehberi** (A4, 5 dil): sitede `/dosya/` adresinden en son sürüm.
- **Z broşür** (5 dil). Fiyatları sitedekiyle aynı (21.12'de kontrol edildi).
- **İnşaat Firmaları Rehberi** ve **CRM Pro tanıtımı** (5 dil).
- **Satış sayfası:** `/tr/emlakcilar-icin/` (5 dil).
- **Chrome eklentisi "AdaCasa İlan Aktarıcı":**
  - Chrome mağazasında liste dışı, yalnız bağlantıyla;
  - ilanı başka sitelerin formlarına doldurur; son "Yayınla"yı insan basar.
- **Tanıtım e-postası:** emlak ofislerine hafta içi günlük kuyruk. Telegram'dan talimat verilebiliyor.
- **İlk 60 ofis ziyaret programı:** `docs/emlakci-kazanim/ILK-60-ZIYARET-PROGRAMI.xlsx`.
- **Reels:** hazır 6 video. Hasan Bey 3D video rehberi `docs/reels/hasan-bey/3d/FLOW-REHBERI.md`.

### 4.6 21 Aralık'ta yapılanlar (tanıtım öncesi tam kontrol)
- **Denetim kapsamı:**
  - 32 genel sayfa ve 19 panel ekranı;
  - 5 ekran genişliği: 360, 390, 768, 1366 ve 1536 piksel.
- **Düzeltilen 12 kusur:**
  - telefonda kayıt çubuğu;
  - panel sekmeleri ve kaydırma ipucu;
  - vitrinli ilan satırı;
  - tablette üst menü;
  - ana sayfa sekmeleri;
  - günlük kiralık süzgeci;
  - proje mesafeleri;
  - kayıt sayfası yazı tipi;
  - "1" rakamının "ı" gibi görünmesi;
  - "Kayıt olun" yazımı;
  - ofis sayfası düğmeleri;
  - Asistan düğmesinin arama kutusunu örtmesi.
- **Çeviri tamamlama:** 63 örnek ve 3 Deneme ilanına Almanca + Arapça çeviri eklendi (onayınızla).
- **Semt adları:** örnek ilanlarda Latin harfle kalan semt adları Rusça ve Arapça yazıya çevrildi.

### 4.7 Google ve reklam
- **Search Console:** doğrulandı; site haritası `/sitemap.xml`.
- **Diğer arama motorları:** Bing ve Yandex Webmaster eklendi (sizin tarafınızdan).
- **AdSense** (yayıncı pub-9921687431840930):
  - ads.txt ve doğrulama hazır;
  - reklam betiği **çerez onayına bağlanmadan** açılmamalı.
- **Google Ads:** emlakçı kampanyası hazırlandı. Alıcı kampanyası gerçek ilanlar gelince kurulacak.
- **Pinterest:** RSS beslemeleri hazır (dil başına pano).

---

## 5. Stetosgop (stetosgop.com)

### Özellikler
- **Uzmanlar:**
  - uzman profilleri (uzmanlık + yetkinlik);
  - randevu talebi (KVKK onaylı) ve iCal takvim;
  - doğrulanmış hasta değerlendirmesi;
  - mesajlaşma.
- **Hastaneler ve klinikler:** kurum altyapısı ve randevu entegrasyonu (canlıda kurum yok).
- **Nöbetçi eczaneler:**
  - KTEB'den günde 2 kez güncellenir;
  - `/nobetci-eczaneler/`, 3 dilde;
  - sosyal medyada paylaşılmaz.
- **Kullanıcı ve bildirim:**
  - PWA + Web Push;
  - Google ve Facebook ile giriş;
  - Telegram botu **@stetosgopbot** (uzman profil düzenleme + yönetici komutları).
- **Teknik:**
  - SEO: kanonik adres, JSON-LD, IndexNow, eski adres yönlendirmeleri;
  - Cloudflare sayfa önbelleği (TTFB ~0,12 sn).

### KTTB durumu (önemli)
- 23.11'de görüş e-postası, 03.12'de dilekçe hazırlandı. **Yanıt yok.**
- **Askıda:**
  - sağlık yazıları 181, 142, 154, 125, 144 taslakta;
  - Feriha profili (173) taslakta.
- **İzin verilen içerik:** yalnız **sağlık dışı** rehber içeriği (acil numaralar, devlet hastaneleri listesi gibi). Her gün TR yazı + EN ve RU çeviri görevleri var.
- **Sıradaki adım:** 23.12'de size tekrar sorulacak. "Evet" demeden hiçbir taslak açılmaz.
- **AdSense yok.**

### Meta
- Paylaşım uygulaması "Stetosgop Sosyal".
- Giriş uygulaması "Stetosgop Giriş".
- Instagram hesabı @stetsgop.

---

## 6. AdaVira (adavira.com)
- **Tema:** 1.3.5 (kaynak `stetosgop/adavira-tema/`). Kurulum zip'ine `assets/` klasörü mutlaka konmalı.
- **İçerik yapısı:**
  - hizmet ve sektör sayfaları ayrıntılı içerik + SSS;
  - 7. hizmet "Online randevu sistemi";
  - "İşlerimiz" sayfasında AdaCasa ve Stetosgop proje kartları.
- **Blog:** yalnız ajans hizmeti konuları; her yazı bir hizmet sayfasına bağlanır.
- **AdSense:**
  - "düşük değerli içerik" uyarısı 01.12'de düzeltildi;
  - reklam betiği henüz yüklenmiyor;
  - onaydan sonra çerez onayına bağlanacak.
- **Sosyal:** n8n RSS akışı, "AdaVira Sosyal" uygulaması.
- **İletişim:** bilgi@adavira.com.

---

## 7. Randevu Asistanı (randevu.adavira.com)
- **Ürün adı (kesin):** "Randevu Asistanı". Küçük işletmelere (kuaför, klinik vb.) satılan genel ürün.
- **Fiyatlar (kesin):**
  - kurulum £100 (bir kez);
  - Asistan £35/ay;
  - Asistan + web sitesi £59/ay;
  - taahhüt yok;
  - ilk 5 işletmeye ilk ay ücretsiz (kaç işletmenin yararlandığı takip edilmeli).
- **Teknik:**
  - WordPress çoklu site, her işletme bir alt site;
  - Telegram onayı, sesli komut, Claude ile çalışma saati düzenleme;
  - 10 iş kolu şablonu, paket süresi ve uyarılar, aylık rapor.
- **Örnek ve tanıtım:**
  - örnek işletme `/ornek/` (Örnek Kuaför): satış tanıtımı için **kalacak**;
  - ana sayfa AdaVira görünümünde tanıtım + fiyatlar + SSS.
- **Belgeler:** kurulum `randevu-asistani/KURULUM.md`, plan `docs/randevu-asistani/PLAN.md`.

---

## 8. Feriha Çelik (ferihacelik.com.tr)
- **Yazı onayı:**
  - yeni yazı Feriha'ya Telegram'dan gider: ✅ Yayınla / ✏️ Düzeltme / ❌ Yayınlama;
  - **Claude asla kendisi yayınlamaz**;
  - haftada 3 yazı (Pzt/Çar/Cum).
- **Randevu asistanı (Telegram):**
  - yeni randevu kartı;
  - günlük özet, akşam 18:00 ertesi gün listesi, 1 saat önce hatırlatma;
  - sesli ya da yazılı komutla randevu ekleme ve çalışma saati değiştirme;
  - Google Takvim eşitleme.
- **Çalışma saatleri:** hafta içi 16:30 / 17:30 / 18:30; cumartesi 08:30–18:30 (öğle arası 12:30–13:30); pazar kapalı.
- **Online testler:** PHQ-9 ve GAD-7. Sonuç kullanıcı rızasıyla Telegram'a gider; veri saklanmaz.
- **KVKK sayfası:** güncellendi (6 Aralık 2026).
- **Randevu notları:**
  - 31 Aralık kapalı gün; o günün 2 randevusu sizin komutunuzla iptal edildi (15.12);
  - 10 Aralık'taki ikili randevular Feriha'nın bilgisi dahilinde.
  - Yeni bir tutarsızlık görülürse size sorulur.

---

## 9. Mavi Çınar (mavicinar.com)
- **Site:** müşteri sitesi (bakımevi); ayarlar `mc_settings`.
- **Ziyaret saatleri:** Pazartesi–Cumartesi 10–12 ve 14–17. Pazar kapalı; form pazar günü seçtirmez.
- **Adres:** Yasemin Sokak No: 6, Küçükkaymaklı, Lefkoşa. Harita bağlantısı var.
- **Liste sayfaları:** kanonik adres düzeltmesi yapıldı (mu-plugin `mc-kanonik.php`).
- **Yazılar:** 3 günde bir yazılır; Telegram'dan bilgi verilir.

---

## 10. NearanBe / Vitrinada
- **Yığın:** Next.js 15 + TypeScript + Tailwind + PostgreSQL/Prisma. Site adı tek ayardan değişir.
- **Özellikler:**
  - üyelik ve e-posta doğrulama;
  - ilan (10 fotoğraf, onay);
  - beğeni, kaydet, yorum, takip, mesaj;
  - teklif/pazarlık, satıldı hatırlatması;
  - Telegram'dan ve site içi sohbetle ilan verme;
  - Instagram'a otomatik paylaşım;
  - yönetim paneli `/yonetim`;
  - öne çıkarma ve sponsor hikâyeler (ödeme şimdilik elden/havale).
- **Sırada:** TR/EN çevirinin tamamlanması; KVKK ve kullanım şartlarının hukukçu kontrolü; Docker kurulum rehberi.

---

## 11. Sosyal medya ve Meta uygulamaları
Her site kendi Meta uygulamasını kullanır (14.12 kararı). Eski uygulamaların hepsi silindi.

| Uygulama | İş |
|---|---|
| AdaCasa Sosyal | AdaCasa ilan + Reels paylaşımı (sistem kullanıcısı "AdaCasa Robotu", süresiz anahtar) |
| AdaCasa Giriş | Facebook ile üye olma/giriş |
| Stetosgop Sosyal | n8n RSS paylaşımı (@stetsgop) |
| Stetosgop Giriş | Facebook ile giriş |
| AdaVira Sosyal | n8n RSS paylaşımı |

- Anahtarlar yalnız sitelerin ve n8n'in kendi ayarlarında durur.
- Claude Facebook/Instagram paylaşımlarını doğrudan göremez.

---

## 12. Otomatik (zamanlanmış) görevler
Saatler yaklaşık; KKTC saati kışın Türkiye'den 1 saat geridir.

| Görev | Ne zaman | Ne yapar |
|---|---|---|
| AdaCasa Türkçe blog | Her gün | Search Console'a göre konu, 2 doğal fotoğraf, yayın |
| AdaCasa yabancı dil blog | Her gün | EN → RU → DE → AR dönüşümlü özgün yazı |
| AdaCasa tanıtım e-postası talimatları | Hafta içi sabah | Telegram'dan yazdığınız talimatları uygular |
| AdaCasa ilk gerçek ilan → vitrin hatırlatması | Her gün | Gerçek ilanlar gelince size haber verir |
| Stetosgop Türkçe rehber yazısı | Her gün | Sağlık dışı içerik |
| Stetosgop EN ve RU çeviri | Her gün 11:00 / 15:00 (KKTC) | En yararlı yazıyı çevirir |
| AdaVira yazı | Pzt/Çar/Cum | Ajans hizmeti konuları |
| Feriha yazı | Pzt/Çar/Cum | Yazar, Feriha'nın Telegram onayına gönderir |
| Mavi Çınar yazı | 3 günde bir | Müşteri sitesi |
| Günlük sağlık kontrolü | Her gün | 5 siteyi kontrol eder, sorun varsa Telegram |
| Haftalık SEO raporu | Pazartesi | Search Console raporu + iyileştirme |
| KTTB hatırlatması | **23 Aralık** | KTTB yanıtı geldi mi diye size sorar |
| Binnur Hanım (BD Estate) takibi | **5 Ocak 2027** | Takip mesajı taslağı hazırlar |
| AdaCasa tapu harcı kontrolü | 5 Ocak 2027 (bir kez) | Yeni yıl harç oranlarını kontrol eder |
| Sabah özeti ve 3 saatte bir kontrol | Her gün | Size kısa durum özeti |

---

## 13. Açık işler ve sizden beklenenler

### Sizden yanıt bekleyenler
1. **KTTB:** yanıt geldi mi? (23.12'de sorulacak.) Gelmezse Stetosgop normal işleyişe döner; ama ancak siz "evet" deyince.
2. **Hasan Bey 3D reels videosu:** Google Flow'da 1. sahne denemesi sizde.
3. **"AdaMülk" ad değişikliği:** Mülk Yönetimi'nin yeni adı sizin kararınız.
4. **Tanıtım günü (28 Aralık):** baskı dosyaları (broşür, kartvizit, sunum) için son sürümleri isterseniz tek klasörde hazırlanır.

### Gerçek ilanlar gelince yapılacaklar
- Örnek (demo) ilanların kaldırılması: **silme, yalnız onayınızla.** Feriha'nın ilanı (10073) o gün yine size sorulacak.
- AdaCasa alıcı Google Ads kampanyası.
- Emlakçı sitelerindeki vitrin kodunun altına AdaCasa bağlantısı (backlink).
- Şehir bazlı fiyat endeksi sayfaları.

### AdSense onayı gelince
- AdaCasa ve AdaVira'da reklam betiğini çerez onayına bağla.
- AdaVira çerez çubuğu metnini güncelle.

### Bilinen küçükler
- 404 sayfası tek dil.
- Rusça bölge başlığında yumuşak tire.
- tapu.gov.ct.tr HTTPS vermiyor (bağlantı http kaldı).

---

## 14. Teknik başvuru (yeni oturum için)

**Yeni sohbette ilk mesaj önerisi:**
> "Projelere devam ediyoruz. pwa deposunda docs/TUM-PROJELER-OZETI-2026-12-21.md ve docs/devam-notu.md'yi, stetosgop deposunda CLAUDE.md ve docs/GENEL-DEVIR.md'yi oku."

**Ayrıntılı notlar:**
- AdaCasa sürüm sürüm: `nearanbe/pwa` → `docs/devam-notu.md`
- Stetosgop ve diğerleri: `nearanbe/stetosgop` → `CLAUDE.md`, `docs/GENEL-DEVIR.md`, `docs/DEVIR-OZETI.md`
- NearanBe: `nearanbe/vitrinada` → `README.md`

**Erişim (bu ortamda kimlik ağ vekili tarafından eklenir):**
- WordPress REST: stetosgop, adavira, adacasa, mavicinar.
- Plesk REST `https://mail.stetosgop.com/api/v2/` → `cli/extension/call` ile WP-CLI (örnek numaraları Bölüm 3'te).
- Cloudflare API: Workers AI, DNS, önbellek temizleme, Turnstile, WAF.

**Canlı dosya yükleme kuralları:**
- Önce yedek alınır (web dışı `dep-yedek/`), sonra dosya yazılır, `php -l` çalıştırılır, Cloudflare önbelleği temizlenir.
- Plesk CLI tek çağrıda ~165 KB'yi reddeder; büyük dosyalar parça parça gönderilir.
- AdaCasa'da CSS/JS değişince temadaki `AE_VER` sürümü mutlaka artırılır (statik dosyalar 30 gün önbellekte).

**Testler:**
- AdaCasa: `wordpress/testler/*.php` (PHP) ve `wordpress/testler/e2e/*.js` (tarayıcı).
- Yerel kopya `/home/user/adatest`; geçicidir, yeni oturumda yeniden kurulur.

**KVKK ve hassas veri:**
- Uzman listesi, danışan ve randevu verisi git'e konmaz.
- Telegram ve günlüklerde hasta içeriği tutulmaz.
- Toplu soğuk e-posta servisleri kullanılmaz.
