# AdaCasa: devir notu (22.11.2026)

- 27.12 tema 1.56.7 canlıda: service worker dosya kasası yalnız herkese açık yanıtı saklar (AC-005, test e2e/27-sw-statik.js). n8n RSS akışında değişiklikten sonra Publish şart; yoksa otomatik çalışma eski sürümü kullanır.
Yeni oturumda **önce bu dosyayı oku**, sonra gerekirse `README.md`, `docs/kurulum.md`, `docs/api.md` ve `docs/veri-modeli.md`.

- **Dal:** `claude/jolly-carson-l927uv`. Her şey commit edildi ve gönderildi.
- **Paketleme:** `bash scripts/paketle.sh` → `dist/adacasa-core-X.zip`, `dist/adacasa-theme-X.zip`, `dist/ilan-aktarici-X.zip`. Sürüm numaraları dosya başlıklarından okunur.
- Önceki ayrıntılı sürüm notları git geçmişinde: `git log`, `git show <commit>:docs/devam-notu.md`.


0a63. (01.01) Bağlantı başvuruları: kullanıcı Cyprus Today (e-posta; 2022 tarihli "North Cyprus Property Portal" tanıtımı örnek) ve What's On North Cyprus (form; hedef /guides/virtual-property-tours) sitelerine yazdı, yanıt bekleniyor. What's On kendisi de emlak ilanı gösteriyor.
0a62. (01.01) adacasa-core 1.72.1 canlıda: tür sayfaları (`?ptype=konut&subtype=…`, `?ptype=arsa|ticari`; ülke + şehir, 5 dil, 230 adres) site haritasında (`seo.php` `kinds()`); tek başına ?ptype=konut şehir sayfasının tekrarı olduğu için yok. Test `testler/seo-teknik-test.py` canlıda 20/20.
0a61. (01.01) **Orbit SEO aracı**: depo nearanbe/orbit-seo (rapor `data/adacasa/raporlar/`), panel orbit.adavira.com, 3 günde bir otomatik tarama trig_01RhXXuYP3bkVMSWftPMj7BL (yalnız adacasa.com). Değerlendirme: "alt metni eksik" yanlış alarm (süs simgesi, alt=""), "hreflang yok" 65 yazı tek dilli, normal; örnek sayfaları noindex önerisi kullanıcı kararına ters, UYGULANMAZ. Gerçek: 245 yetimdi, 177 ve 109 yazılarından bağlandı (yedek `ec_yazi_yedek_20270101b`). Filtre sayfaları (?ptype) haritada yok ama dizinde, gösterimin %35`i; haritaya ekleme değerlendirilecek. Backlink listesindeki 126 sitenin çoğu alakasız/hacklenmiş.
0a60. (01.01) Günlük SEO: 499, 146, 381 yazılarından Yenikent rehberine iç bağlantı (yedek `ec_yazi_yedek_20270101`). Basın bağlantıları 8/8 duruyor.
0a59. (31.12) Günlük SEO: 161 ve 220'ye "İskele satılık arsa" iç bağlantısı, 355'te H2 "KKTC koçan sorgulama: …" (yedek seçenek `ec_yazi_yedek_20261231`). 3 basın yazısının 8 bağlantısı duruyor. Ortaköy rehberi izlenecek.
0a58. (30.12) **Günlük SEO takibi.** Görev trig_019rtrCZuyJf4qvtomPWqyCd (her gün 09:41 KKTC): kelime iniş çıkışı, basın bağlantıları (Yenidüzen, Gün Haber), günde en çok 3 sayfa düzeltmesi. Yazı 109, 245, 47 semt rehberlerine bağlandı; 207'de Karşıyaka/Çatalköy yönü düzeltildi (yedek seçenek `ec_yazi_yedek_20261230`). Ofis ziyaretleri kullanıcı kararıyla 4 Ocak haftasına kaldı. Sıradaki öncelik: iskele satılık arsa, kktc koçan sorgulama.
0a57. (28.12) **Eklenti 1.72.0 / tema 1.57.0 — CANLIDA. Kullanıcı kararı ("hepsini aç"): örnek/deneme ilanlar, yalnız örnek ilanı olan şehir/tür sayfaları, örnek proje ve firma sayfaları Google'a AÇIK ve site haritasında** (30 proje, 340 ilan, 313 sayfa, 50 firma adresi). Anahtar: `ec_ornek_dizin` (varsayılan 1; 0 → eski kapalı hâl). Kapalı kalanlar: giriş/kayıt/favori/panel, süzgeçli ve boş sayfalar, üyelerin kopya ilanları, fiyat endeksi, ilansız vitrinler. Örneklerde meta açıklama "Örnek ilan/proje/firma:" ile başlar, satış teklifi JSON-LD'si basılmaz; örnek proje/firma sayfalarına not, örnek firmada "Doğrulanmış ofis" yerine "Örnek firma" rozeti eklendi. Fiyat endeksi hesabı (`ec_index_real_where`) değişmedi. AC-002 kararının yerini alır. 7–14 gün sonra GSC etkisine bakılacak.

0a56. (28.12) Eklenti 1.71.4 — CANLIDA: www.adacasa.com'a gelen GET/HEAD istekleri aynı sayfanın www'siz adresine 301 (önceden temanın kendi sayfaları www'de 200 dönüyordu; canonical doğruydu). Search Console: `sc-domain:adacasa.com` tek kaynak; `https://adacasa.com/` öneki aynı verinin alt kümesi (22–26.12: ikisi de 893 gösterim / 4 tık), hizmet hesabının ona yetkisi yok, gerekmez.

0a55. (28.12) **Yenidüzen tanıtım yazısı YAYINDA:** https://www.yeniduzen.com/kktcde-sesli-mesajla-bes-dilde-emlak-ilani-adacasa-203232h.htm (Sektör, "ADVERTORIAL" etiketli). 3 takipli bağlantı: /tr/, /tr/mulk-yonetimi/, /tr/emlakcilar-icin/. noindex yok. Yenidüzen için ayrıca satın alma gerekmez; aynı metin başka siteye verilmesin.

0a54. (27.12) **Cloudflare hız kuralı düzeltildi — CANLIDA (adacasa.com).** Belirti: normal ziyaretçiye 1015/429 (22:24 KKTC, kullanıcının kendisi). Neden: `/tema/ /ek/ /medya/` gizli adresleri kuralın istisnalarında yoktu, tek ana sayfa ~42 istek > 40. Şimdi `/tema/ /ek/ /medya/ /cdn-cgi/` sayılmaz, sınır 100 istek/10 sn (IP başına, 10 sn engel; ofis ve mobil operatörde ortak IP var). Panel ölçümü: testte tek kişi en çok 21 istek/10 sn. Ölçüldü: 7 istek/sn geçer, 30 istek/sn engellenir. Yeni gizli klasör adı eklenirse kurala da ekle.

0a50. (25.12) **İlan vitrini tanıtım paketi** (yalnız belge; site ve eklenti DEĞİŞMEDİ): `docs/emlakci-kazanim/vitrin/` — 4 örnek resim (bilgisayar/telefon, TR/EN, üstünde ÖRNEK etiketi), `MESAJLAR.md` (WhatsApp TR/EN), `ciz.js`. Mesajları kullanıcı gönderir. Vitrin altbilgisinde zaten AdaCasa bağlantısı olduğu için iframe dışına ikinci bağlantı ekleyen kod (başka sohbette hazırlanan vitrin-kodu.html, nofollow) yayına ALINMADI. "AdaCasa ilk gerçek ilan → vitrin hatırlatması" görevi kapalı. İlk gerçek ilan 10078 (sahibinden); gerçek ofis ilanı henüz yok. Görülen küçük kusur (düzeltilmedi, kullanıcıya soruldu): vitrinde İngilizce fiyat da noktalı yazılıyor (£219.000; doğrusu £219,000) — `widget.php` `number_format`.

0a49. (24.12) Eklenti 1.69.5 — CANLIDA. Ziyaret öncesi tam testte bulunan site asistanı kusurları: (1) sohbette görünen ** işaretleri `ec_asistan_duz_metin()` ile temizlenir; (2) "(Deneme)/(Test)/(Тест)" başlıklı ve demo firma ilanları `ec_asistan_demo_ids()` ile örnek ilan sayılır, asistan "gerçek teklif değil" der; (3) KKTC vatandaşının sınırı aşan ilk mülkünde %3 (hesaplayıcıyla aynı). Test: `asistan-duzmetin-test.php`. E2E sıra bağımlılığı: 7 → 10 ve 1 → 9 → 11; `ilan-asistani-test.php` diğer PHP testleriyle paralel koşunca 4 yanlış hata verebilir, tek başına koş.
0a48. (24.12) Eklenti 1.69.4 — CANLIDA (24.12; canlı asistanla 4 soru denendi, doğru). Site asistanına "RESIDENCE PERMIT FOR HOME BUYERS" bilgisi (RG 193/194; vatandaşlık/izin garantisi vermez). Test: `asistan-ikamet-test.php`.
0a47. (24.12) Eklenti 1.69.3 / tema 1.54.2 — CANLIDA (24.12, 0a46 ile birlikte; canli-yukle.py tek seferde ~80 KB üstü pakette sessizce EKSIK döner, küçük parçalara böl). Satın alma rehberi + maliyet hesaplayıcı + müşteri asistanı Resmî Gazete asıl metnine göre düzeltildi: KKTC 2. alım %3, 119/2026 kararnamesi, rayiç matrahı, yabancıda 3 daire sınırı, süreler, ilk ev muafiyeti (31.12.2026'da kendiliğinden kalkar), `#ikamet` bölümü (RG 193/194). `costs.php` yeni anahtarlar: `deed_max`, `kktc_once_m2`, `exempt_until`. Test: `testler/maliyet-test.php`. 5 Ocak 2027 civarı kararname ve harçlar yeniden kontrol edilmeli.
0a46. (24.12) Eklenti 1.69.2 / tema 1.54.1 — CANLIDA (24.12, 1.69.3 ile). WhatsApp bağlantılarında ülke kodu: ortak `ec_wa_num()` (data.php; 0533/533/0392 → 90…, yabancı numara aynen) ilan, ofis, proje, inceleme, panel, kira, rezervasyon, CRM, MLS (crm.js/mls.js aynı kural). Canlıda numarası 90'sız kayıtlı üyeler: 8, 9, 15, 16 (yayında toplam 5 ilan); KAYITLARA DOKUNULMADI, yalnız bağlantı düzelir. Test: `wa-num-test.php` (18). Yükleme sırası: önce data.php, en son adacasa-core.php, sonra tema. Tarayıcı testleri 11 için önce 1 ve 9 koşulmalı (kisiler.json).

0a45. (24.12) Eklenti 1.69.1 — CANLIDA (24.12; `includes/listing-assistant.php` + `adacasa-core.php`). `ec_la_ref_id` "listing/Inserat/объявление/الإعلان/ilan 11017" (no'suz) tanır: en az 5 hane, ardından para/ölçü birimi yok, ilan veritabanında var. Test: `tg-ilan-no-test.php` (55).

0a44. (24.12) Eklenti 1.69.0 — CANLIDA (24.12; yalnız `adacasa-core.php` + `includes/telegram.php`). Telegram ilan düzenleme kartında "🗑 Tamamen sil" (`sil`/`silok`, kurallar `ec_listing_member_delete`); "İlanı kaldır" simgesi 🗑 yerine ⏸. "11017 nolu ilanı tamamen sil / yayından kaldır" yazılı ya da sesli: YZ harcamadan onay düğmesi. Test: `tg-ilan-no-test.php` (36). Rehber 7.9 SİTEDE (Rehberi-v26, Agents-Guide-*-v16; v25/v15 yedekte). Rehberdeki EN/RU/DE/AR örnek cümleler "no. 11017" biçimine çevrildi.

0a43. (24.12) Rehber 7.8: "Tamamen silmek" satırı (s.4, 5 dil; 8 sayfalık baskıda s.3). SİTEDE: Rehberi-v25, Agents-Guide-*-v15; v24/v14 yedeğe taşındı, eski bağlantılar yenisine yönleniyor.

0a42. (24.12) Eklenti 1.68.0 / tema 1.54.0 — CANLIDA (24.12, 16 dosya md5 doğrulandı, önbellek temizlendi). (1) Üye ilanını kalıcı silebilir: `includes/listing-delete.php` (`ec_listing_member_delete` → `ec_listing_hard_delete`), `DELETE /listings/{id}?kalici=1` (parametresiz eski davranış: yayından kaldırma), İlanlarım'da ve İlan Asistanı kartında "Tamamen sil". Rezervasyon kaydı olan ve ofis aktarımındaki ilan silinmez; müşteri talepleri, puan, kullanım kayıtları kalır. (2) Asistanda "ilanı yayından kaldır / tamamen sil" komutu (`ec_la_komut`, 5 dil) YZ harcamadan onay düğmesi çıkarır; site sohbetinde de. (3) Telefonda sohbet düzeni: özet katlanır, son 6 mesaj görünür, kart sıkı, soru kutuları en altta, uyarı yazı alanının üstünde. Yükleme sırası: listing-delete.php + i18n-v54.php önce, adacasa-core.php ve functions.php sonra. Test: `testler/e2e/18-kalici-sil.js` (20). DİKKAT: 12, 17 ve 18 aynı üyeyi kullanır, aynı anda çalıştırma. Telegram'daki "İlanı kaldır" hâlâ yalnız yayından kaldırır.

0a41. (24.12) Eklenti 1.67.0 / tema 1.53.0 — CANLIDA (24.12, 18 dosya md5 doğrulandı, önbellek temizlendi). Telefonda ilan formunun başına "Fotoğraf ekle" kartı (Galeriden seç / Fotoğraf çek; aynı `#photofiles`/`#photos` listesi, HEIC açıklaması), İlan Asistanı'nda yazılı Fotoğraf ekle / Fotoğraf çek / Sesle anlat düğmeleri, `.phead.dar` tek satır karşılama. Site asistanında ilan modunda fotoğraf doğrudan sohbetten yüklenir (`/me/assistant/photo`). Sesli okuma (speechSynthesis) site asistanı ve sesli aramadan kaldırıldı; İlan Asistanı'nda sesli mesaj kutu boşsa kendiliğinden gönderilir. Gizlilik metnindeki "sesli cevap okunur" cümlesi 5 dilde "yazılı gösterilir" oldu (tarih değişmedi). Tanıtım mp3 düğmesi (basınca çalar) duruyor. Test: `e2e/17-foto-ses.js form|sohbet` (yerelde `ec_asistan` on=1 gerekir).

0a40. (24.12) Rehber 7.7: uygulama bildirimleri kutusu (s.5, 5 dil) + başlangıç adımı 4; 8 sayfalık baskı sürümünde de (s.4). SİTEDE: Rehberi-v24, Agents-Guide-*-v14; v23/v13 yedeğe taşındı. DİKKAT: `docs/rehber/ceviri/rehber-a4-*.govde.html` ESKİ; `rehber-cevir.py` çalıştırma, doğrudan `rehber-a4-{en,ru,de,ar}.html` düzenle, sonra `node sigdir.js` ve `node ciz.js rehber-a4`. Android'de gerçek telefon bildirimi doğrulandı; iPhone denenmedi.
0a39. (24.12) Üye bildirimleri AdaCasa uygulamasına (eklenti 1.66.0, tema 1.52.0, DB değişmedi; CANLIDA, 24.12, 5 parça; yükleme betiğinde "boyut" 131072 altında kalmalı): `includes/notify.php`. Kural: telefon bildirimi üyenin tüm cihazlarına her zaman; Telegram bağlıysa o da; ikisi de ulaşmadıysa e-posta yedeği (önemliler her durumda e-posta). Banka bilgisi telefona gitmez. `@example.*` demo adreslerine e-posta gitmez. Panel > Bildirimler sekmesi (aç/kapat, deneme bildirimi, durum) + özet/talepler/CRM/mülk/rezervasyon üstünde şerit; 5 dil `inc/i18n-bildirim.php`. Düzeltilen eski hata: "Hatırlatmaları bu cihazda aç" cihazı giriş bilgisi olmadan kaydediyordu, üyeye bağlanmıyordu; canlıda daha önce açanlar bir kez daha açmalı. Test: `wordpress/testler/bildirim-test.php`, `e2e/16-bildirim.js`. Yerel kurulum: `yerel-hazirla.php` + `yerel/` (router.php, posta/Telegram/bildirim ve YZ/ses taklitleri; mu-plugins'e kopyalanır); home adresi `http://localhost:8080` olmalı (/site ile proje sayfaları sonsuz yönlenir). e2e sırası: önce 1, sonra diğerleri; 13 tek başına ~4 dk.
0a38. (24.12) Mülk Yönetimi temizlik/tamir kişisi (eklenti 1.65.0, tema 1.51.0, DB 37): `pm_props.clean_name/clean_phone/repair_name/repair_phone/svc_lang`, `svc_all` tüm mülklere uygular. pm.js `svcBtn/svcModal`: ev boşalınca kutu, kartlarda, işlerde ve çıkışlarda düğme; wa.me hazır mesaj, otomatik gönderim yok. Testler `pm-svc-test.php` (9), `e2e/15-svc.js` (14), `pm-test.php` (55) geçti. Yerel site `/home/user/adatest` yeniden kuruldu (router `/site/tema/` eşlemesi yapar). CANLIDA (24.12, üç parça hâlinde; canli-yukle.py tek seferde ~131 KB sınırına takılır, büyük paketleri böl). Bildirimlerin uygulamaya taşınması (e-posta yedeği vb.) konuşuldu, yapılmadı.
0a37. (24.12) Tek yaprak beğenilmedi; baskı için 8 sayfalık rehber: `docs/rehber/AdaCasa-Emlakci-Rehberi-Baski-8.pdf` (içerik `rehber-8.py`, sonra `node ciz-8.js`). Mülk Yönetimi ve ilan havuzu (MLS) ayrı bölüm oldu. Siteye yüklenmedi, 11 sayfalık rehber değişmedi.
0a36. (24.12) Baskı için tek yapraklık (2 sayfa) `docs/rehber/AdaCasa-Tanitim-Emlak.pdf` (kaynak `tanitim-emlak.html`, `node ciz-tanitim.js`). Yalnız baskı içindir, siteye yüklenmedi; diğer belgeler değişmedi.
0a35. (24.12) Kullanıcı kararı: rehberlerden ödeme/havale/IBAN kutusu ŞİMDİLİK çıkarıldı (emlakçı rehberi + Z broşür, 5 dil; metin git geçmişinde). Sitede Rehberi-v23, Agents-Guide-*-v13, Z-Brosur-v20, Z-Brochure-*-v13, tema 1.50.14. Sipariş ekranındaki banka bilgisi duruyor. Kullanıcı onayıyla eski sürümler yeniye yönleniyor (core 1.64.4, `ec_dosya_guncel`: `/dosya/AdaCasa-X-vN.pdf` → en yüksek sürüm, 302). 155 eski PDF silinmedi, `/var/www/vhosts/adacasa.com/dep-yedek/eski-pdf/` altına taşındı; doğrudan uploads adresleri `uploads/.htaccess` ile /dosya/'ya gider. KURAL: yeni sürüm yükleyince eski sürüm dosyasını da oraya taşı (nginx uploads'taki var olan dosyayı doğrudan verir). Cloudflare anahtarının yönlendirme kuralı yetkisi yok.
0a34. (24.12) **Rehber 7.6 + broşür + inşaat rehberi 1.1 + CRM Pro tanıtımı, 5 dil, canlıda (tema 1.50.13, tanıtım mu-plugin 1.11.1).** Kurucu kuralı (ilk 100 danışman kurucu; ilk 100 firma 12 ay Premium), ev sahibine 2 ücretsiz kiralık, yeni logo alt yazısı, tek sayfa form, takas, ilan tarihi. EN/RU/DE/AR rehberde eksik olan Basic, Mülk Yönetimi, MLS, İlan Asistanı eklendi; EN'deki rezervasyon sitesi adları çıkarıldı. Sitede: Rehberi-v22, Agents-Guide-*-v12, Z-Brosur-v19 / Z-Brochure-*-v12, CRM-Pro(-XX)-v4 (v3 de 2. sayfa taşıyordu), Insaat-...-v2, Developers-Guide-XX-v2; eski dosyalar duruyor (eski e-postalardaki bağlantılar eski sürümü açar). Üretim: `docs/rehber/guncelle-76.py` (bir kez, çalıştı), `node sigdir.js` (taşan sayfayı küçültür), `node ciz.js`. PDF yükleme: `scripts/buyuk-yukle.py` (128 KB komut sınırı yüzünden parçalı).
0a33. (23.12) **ÇÖZÜLDÜ (23.12 öğleden sonra, kullanıcı yeni anahtar girdi; anahtar 200, akıllı arama çalışıyor). YZ adımı ölçüldü: 5 deneme 7,8–11,0 sn, ort. 9,3. Taslak toplamı (düğmeyle) ~30–40 sn. Eski anahtar 22.11'de açılmış, süresi dolmuş görünüyordu; Stetosgop (28.11) ve feriha-telegram (02.12) anahtarlarının bitiş tarihi kullanıcıdan bekleniyor.** İlk kayıt: AdaCasa Claude API anahtarı 401 (invalid x-api-key). `ec_ai` seçeneğindeki anahtar reddediliyor; Telegram/panel ilan asistanı, akıllı arama, otomatik çeviri, müşteri asistanı etkilenir. Kullanıcı yeni anahtarı Emlak → Ayarlar → Yapay zekâ'ya girecek; sonra YZ adımını ölç (scratch `m_ai`: `ec_ai_extract`). Telegram ilan süresi ölçümü (10 foto, 1280 px, 2,1 MB): ses→yazı 1–6 sn, indirme ~6 sn, boyutlandırma 5,9 sn, filigran 4,3 sn; YZ en çok ~14 sn (26.11 gerçek kayıt). Düğmeye basılırsa tahmini 35–45 sn; basılmazsa +45 sn bekleme ve WP-Cron (ziyaretle tetiklenir).
0a32. (23.12) **Tema 1.50.11 canlıda.** Ana sayfadaki "N ilan · N firma" satırı artık yalnız gerçek ilanları sayar (`ec_index_real_where`), 20 gerçek ilana ulaşana kadar gizli, sonra kendiliğinden çıkar. Şehir kartlarındaki sayılar örnek ilanları hâlâ sayıyor (kullanıcıya soruldu).
0a31. (23.12) Yenidüzen tanıtım haberi v2: `docs/pazarlama/yeniduzen/2-platform/` (metin.txt, docx, kapak.jpg; üretim `node ciz.js` sonra `python3 guncelle.py`; v1 dosyaları duruyor). Eklenen: MLS, aktarım eklentisi, rozetler, akıllı arama, proje sayfaları, ev sahibine 2 ücretsiz ilan; ücretsiz kontenjan sitedekiyle aynı (100 danışman + 100 firma). Öneri: önce tanıtım (28.12 öncesi), TAKBİS haberi Ocak 2. hafta (öncesinde metni güncelle). Gönderimi kullanıcı yapar.
0a30. (23.12) **Tema 1.50.10 canlıda (23.12, kullanıcı onayıyla).** Kullanıcı Stetosgop ve Mavi Çınar'a AdaCasa bağlantısı İSTEMEDİ, ekleme. Ana sayfa başlığı "AdaCasa | …", WebSite/Organization alternateName, WebSite url kök adres. Dosyalar: templates/home.php, inc/helpers.php, style.css, functions.php. GSC "adacasa" (28 gün): Kıbrıs konumunda 6 gösterim, ort. 1,2; Türkiye konumunda 25 gösterim, ort. 22,8 (09–12.12'de yer yer 38–40, 14–22.12'de 1–10,5).
0a29. (23.12) **Tema 1.50.9 canlıda.** Logo alt yazısı "EMLAK · İLAN · YÖNETİM" (EN LISTINGS · MANAGEMENT, RU ЖИЛЬЁ · УПРАВЛЕНИЕ, DE INSERATE · VERWALTUNG, AR عقارات · إعلانات · إدارة); genişliği "AdaCasa" ile eşit (`.lg-tr` vb. boy/harf aralığı). Marka adı artık satır içi SVG çizim (`svg.lgw`, üretici `gorseller/logo/marka-yazisi-cizim.py`), yazı tipi beklemez. Ana sayfa ve aramada 600 yerine başlığın kullandığı Cormorant 500 önden yükleniyor. Yavaş mobil ölçüm (5 tur ortanca): başlığın son hali 2,74 → 1,64 sn, ilk görüntü 1,76 → 1,64 sn. Broşür, rehber, Reels ve filigranda eski yazı (EMLAK İLAN PLATFORMU) duruyor; sonraki baskıda güncellenecek.
0a28. (23.12) **Tema 1.50.8 canlıda.** Ana sayfa üst alanı ≥1000px'de daha da kısaldı (1366x768'de 441 px; geniş ekranda 50vh, en çok 560). Şehir kartları: uzun etiketli dillerde (RU/EN/DE) kart uzar, şehir adı kesilmez, aynı satırdaki kartlar eşit boyda.
0a27. (23.12) **Tema 1.50.7 canlıda.** Ana sayfa üst alanı bilgisayarda kısaltıldı (1366x768'de 584→498 px), fotoğraf üstü karartma artırıldı. Kullanıcı düz renk arka planı sordu, fotoğrafın kalmasına karar verdi.
0a26. (22.12) **Eklenti 1.64.3, tema 1.50.6 canlıda.** (1) İlan sayfasında "Toplam maliyet" ve "Fiyat geçmişi" bölümleri fiyat endeksi koşulunun içindeydi, veri az olunca hiç görünmüyordu; dışarı alındı. (2) Aramada "havuzlu" artık özel ya da ortak havuzu bulur: `ec_feature_any()` ('havuz'), `ec_search_feature_keys()`; "Girne'de havuzlu 3+1 villa" 0 yerine 3 ilan. Reels sesi VoxCPM2 ile yenilendi (96 sn), kullanıcı onayladı; açıklama PAYLASIM.txt. Canlı yükleme: `scripts/canli-yukle.py` (web dışı yedek + md5), ardından Cloudflare purge. Aşağıdaki 0a25'teki iki hata KAPANDI.
## 0a25 (22.12) Reels "tüm özellikler" + bulunan 2 site hatası (DÜZELTİLMEDİ, kullanıcıya soruldu)
- Video: `docs/reels/tum-ozellikler/` (README, PAYLASIM.txt, kapak). Yayınlanmadı.
- HATA 1: `templates/listing.php`: "Toplam maliyet" (`#maliyet`) ve "Fiyat geçmişi" (`#fiyatgecmisi`) bölümleri `if (count($series) >= 2)` (fiyat endeksi) koşulunun içinde; endeks verisi yokken ikisi de hiç görünmüyor. Koşulun dışına alınmalı. Emlakçılar İçin sayfası bu özelliği vaat ediyor.
- HATA 2: `ai-search.php` satır 71: "havuzlu" yalnız `ortak_havuz` sayılıyor; "Girne'de havuzlu 3+1 villa" 0 sonuç veriyor, özel havuzlu ilan (10063) olduğu halde.

## 0a20 (21.12) Hız: orta boy fotoğraf, gömülü asistan stili, yedek yazı tipi ölçüleri (core 1.64.0, tema 1.48.1, canlı)
- İlan/proje fotoğraflarına ek boyutlar: `-m` (en çok 960px, -l'den, filigranlı) ve `-t` (320px, -s'den). `ec_photo_extras()` (photos.php) `ec_image_variants` sonunda ve `ec_wm_apply/remove` sonrasında çalışır; `ec_photo_present`/`ec_image_urls` 'medium' ve 'thumb' döner (dosya yoksa ana boyut). Canlıda 270 fotoğraf için üretildi.
- Tema: galeri `ae_gallery_srcset()` (src -m, srcset -m/-l, sizes telefonda 80vw → telefon orta boyu seçer), küçük resim şeridi -t, main.js data-srcset; şehir kartlarına `ae_city_photo_srcset()`.
- Asistan stili artık sayfaya gömülü (`ec-asistan-i` satır içi; geç yüklenince ilan sayfasını kaydırıyordu). fonts.css'e "Cormorant Fallback" / "Inter Fallback" (size-adjust, ascent/descent-override; ölçüm Liberation Serif/Sans ile) → yazı tipi gelince sayfa kayması (CLS 0,56) giderildi.
- CF önbellek kuralı "Statik dosyalar" /medya/, /tema/, /ek/, /dosya/ yollarını da kapsıyor ve sayfa kuralından sonra.
- Lighthouse (bu ortamdan): mobil ana 65→81, ilan 74→84; masaüstü ana 76→80-87, ilan 78→85. Kök adres yönlendirmesi (/ → /tr/, ~0,4 sn) dil seçimi için bırakıldı.

## 0a19 (21.12) WordPress izlerini gizleme (core 1.63.0, canlı; kullanıcı kararı)
- `includes/gizle.php`: kökte göreli sembolik bağlar `medya`→wp-content/uploads, `tema`→themes/adacasa-theme, `ek`→plugins/adacasa-core (nginx statik sunar). Ön yüz HTML/akış/site haritası çıktısı (ob, template_redirect 0) ve emlak REST yanıtları (`rest_pre_echo_response`) bu adlarla yazılır; `/wp-json/emlak/v1/`→`/api/v1/`, `data-wp-strategy` silinir, speculation rules kapalı, robots.txt'den wp-admin satırları çıkar.
- Site haritası artık `/sitemap.xml` (+ `/sitemap-*.xml`); çekirdeğin wp-sitemap yönlendirmesi kapalı. GSC'de adacasa sitemap.xml gönderildi, wp-sitemap.xml kaydı silindi. Eski wp-sitemap.xml ve tüm eski /wp-content adresleri çalışmaya devam eder.
- vitrin.js yeni adresi `/ek/assets/vitrin.js` (eski adresle verilmiş kodlar da çalışır). Kapatmak: seçenek `ec_gizle`=0. Hâlâ teknik iz: /wp-login.php, /wp-admin (CF korumalı).

## 0a18 (21.12) Temiz PDF adresi + günde tek örnek mail (core 1.62.0, tema 1.47.2, mu-plugin tanıtım 1.11.0, canlı)
- `includes/dosya.php`: `/dosya/<ad>.pdf` uploads içindeki en yeni aynı adlı PDF'i sunar (yalnız .pdf, uploads dışına çıkamaz, ETag/304, 1 gün tarayıcı / 7 gün CF önbellek). Tema `inc/agents.php` ve tanıtım mailleri artık /dosya/ kullanır; eski /wp-content/uploads/... adresleri çalışmaya devam eder (gönderilmiş mailler için).
- Tanıtım maili örneği günde en çok 1 (`ec_tn_ornek_son`); 21.12 sabah Telegram isteğiyle gönderildi, akşam gitmez.
- Şehir kartlarında proje sayısı + renkli çerçeveli sayaçlar (tema 1.47.0–1.47.1); Fiyat düştü rozeti lacivert/altın (1.46.1–1.46.2).
- Reels: `docs/reels/hasan-bey/3d/FLOW-REHBERI.md` (Google Flow / Veo); kullanıcı 1. sahneyi deneyecek.

## 0a17 (20.12) Projeler: HangiEv/101evler eksikleri + proje asistanı + rehberler (core 1.59.0, tema 1.45.0, canlı)
- Liste: süzgeç (şehir/fiyat/teslim/durum), sıralama, harita görünümü (`ec_projects_search`); SATILDI etiketi (`ec_project_sold_out`), gösterim/favori sayacı (100 gösterimden sonra görünür), proje takibi (push, 12 saatte bir), isimli yakın yerler (`includes/landmarks.php`, Overpass; hata olursa sabit noktalar + 6 saatte bir yeniden dener. 20.12'de overpass-api.de zaman aşımında, kumi/private.coffee kendi taraflarında arızalıydı).

### 0a18 (20.12) Yakın yerler artık dış servise bağlı değil (adacasa-core 1.60.0, canlı)
- Sorun: proje ve ilan "yakındaki yerler" canlı Overpass (OpenStreetMap sorgu servisi) kullanıyordu. 20.12 ölçüm: overpass-api.de "kapasite dolu, kuyruk dolu" (502) ve otomatik kullanım için değil diyor; kumi/private.coffee kendi veritabanı hatası; mail.ru zaman aşımı. Ek olarak sunucuda IPv6 çıkışı çalışmıyor (curl IPv4'e düşüyor, etkisi küçük).
- Çözüm: Geofabrik Kıbrıs OSM dosyasından yalnız KKTC sınırı (OSM ilişki 2514541; plaj/marina 400 m tampon) içindeki adlı yerler çıkarıldı → `adacasa-core/data/osm-kktc.json` (2038 yer, 128 KB). `nearby.php`: `ec_osm_data()`, `ec_osm_version()`, `ec_osm_around()`; `ec_nearby()` ağ isteği yapmaz. `landmarks.php`: `ec_landmarks_fetch()` yerel, `ec_landmark_name_ok()` genel/yanlış etiketli adları eler (Beach, Library, fakülte binaları, kapanmış AVM, okul olmayan "okul"lar); konum değişince liste anında hesaplanır; dosya değişince `ec_landmarks_upgrade()` (admin_init + ec_daily, seçenek `ec_osm_v`) tüm projeleri yeniden hesaplar. Canlıda 6 proje yeniden hesaplandı.
- Veriyi yenilemek (birkaç ayda bir yeterli): sunucuda Geofabrik cyprus-latest.osm.pbf indir → buraya al → `python3 docs/osm/osm-kktc.py` (pyosmium + shapely) → data/osm-kktc.json'u canlıya yükle. Test: proje-ozellik-test 49/49 (ağ kapalıyken de çalışıyor).
- PDF broşür `includes/project-pdf.php` (TCPDF `vendor/tcpdf`, `/?ec_pjpdf=ID&l=xx`, 5 dil, AR RTL), önbellek imzası `ec_project_pdf_sig`.
- Açıklama de/ar alanları + eksik dillere otomatik çeviri (`ec_autotr_project_fill`, günlük 150 ortak sınır).
- Sosyal paylaşım `includes/project-social.php`: yeni yayın + yeni inşaat günlüğü (haftada en çok 1); demo/Deneme/Test paylaşılmaz; kayıt `ec_pj_social_log`.
- Proje asistanı `includes/project-assistant.php`: Telegram `/proje` `/project`, `/projeler` `/projects`, "proje|projekt|project|проект|مشروع 45: …"; panel Projelerim → 🤖 Asistanla proje ekle (#pabox) ve proje düzenlemede "Mesajla güncelle" (#paupd). PDF/Excel/CSV/görsel → Claude → özet → onay → HER ZAMAN taslak. Günlük 30, dosya 12 × 25 MB. Testler `wordpress/testler/proje-asistan-test.php` (39), `proje-ozellik-test.php` (39); yerel taklit mu-plugin `zz-pa-taklit.php` (yalnız yerel).
- Rehber 7.5 (yeni 10. bölüm Projeler, 5 dil) → sitede Rehberi-v21, Agents-Guide-*-v11; Z broşür v18 / *-v11. YENİ İnşaat Firmaları Rehberi (4 sayfa, 5 dil; kaynak `docs/rehber/ceviri/insaat-*.govde.html`, `insaat-cevir.py`) → AdaCasa-Insaat-Firmalari-Rehberi.pdf, AdaCasa-Developers-Guide-{EN,RU,DE,AR}.pdf; Emlakçılar İçin sayfasında `ae_dev_pdf()` düğmesi.

## 0a16 (20.12) İlan kartı satılık/kiralık etiketi + tam test
- Tema 1.44.3 (kullanıcı isteği): Satılık/Kiralık/Günlük kiralık `.mtag` FOTOĞRAFTA tür etiketinin altında (eski "Örnek ilan" yeri); "Örnek ilan" yalnız demo ilanlarda fiyat satırının sağ üstünde küçük `.xdemo` (kart `.dcard`, fiyat sağdan 76px boşluk, kaymaz). Rozet çakışmaları giderildi (Arapçada foto sayısı sola, fiyat düştü foto sayısının üstüne, Öne çıkan + AdaBook alt alta). Önceki hâl — 1.44.1: `ae_card()` fiyat satırının sağında `.mtag` (Satılık mavi `.mtag-sale`; Kiralık ve Günlük kiralık altın `.mtag-rent`), metinler `mt_sale/mt_rent/mt_daily` 5 dil (i18n-v44). Fiyat `.cpv` içinde (`.pv` başka yerde kullanılıyor, çakışıyordu). Canlıda.
- Tam yerel test: 20 PHP paketi hepsi geçti; tarayıcı 1–14 hepsi geçti (13-senaryo 63/63, 12-asistan 58/58, yeni 14-anasayfa-ekip 28/28: profilden katılma isteği, ofis kabulü, bağlı danışmana davet yok, hediye puan danışmanda + puanla vitrin, ayrılma/çıkarma, kurucu/lansman, ana sayfa bölümleri ve etiketler).
- Testler güncellendi: ortak.js `kurucuTara(ids)` (yerelde kontenjan eski test hesaplarıyla dolu; yalnız verilen üyeleri sıraya koyar), 4 ve 13 ofisi artık "lansman" bekler (kurucu yalnız danışman), 9 yeni davet kutusu `#tm-email` + her çalıştırmada yeni danışman.

## 0a15. Kurucu üyelik yalnız danışmanlara (20.12, core 1.58.0, tema 1.44.0, canlı; kullanıcı kararı)
- 🏅 Kurucu (`ec_kurucu`, 100): yalnız Emlak Danışmanı. Ofis/inşaat: ilk 100 firma (`ec_lansman_firma`) aynı 12 ay ücretsiz Premium'u rozetsiz alır ("Lansman: Premium (12 ay ücretsiz)"); ✔ Doğrulanmış rozeti belge onayıyla. `ec_launch_member()`, `ec_launch_left_for()`, `ec_firma_lansman_left()`.
- 30 gün kala hatırlatma Lansman paketlerini de kapsar. Proje hediyesi (ilk proje 3 ay) kurucu danışman + lansman firmalarına.
- Ana sayfa: "Aramıza yeni katılan firmalar" yalnız ofis/inşaat (boşken "Firmanızı ekleyin" kartı); blogdan önce "Kurucu üyelerimiz" (`ec_kurucu_home()`, "Kurucu üye olun" kartı). Sayaçlar: "Kalan kurucu danışman kontenjanı · Kalan firma kontenjanı".
- Metinler 5 dilde: Emlakçılar İçin, paketler, kayıt, SSS, yasal metinler (son güncelleme tarihi DEĞİŞMEDİ), asistan, tanıtım e-postası ("İlk 100 firma Premium paketi 12 ay ücretsiz…").
- 1.58.1 (kullanıcı 20.12): ofis/inşaat EKİBİNDEKİ danışmanlar da (bağlantıyla gelenler dahil) ilk 100 kurucuya girer, 12 ay Premium + 🏅. Kullanıcı bu danışmanlara ara ara puan/hediye gönderecek — Kazanılan ilan puanı yine ofis cüzdanına; 1.58.2 (kullanıcı kararı): yöneticinin danışmana gönderdiği hediye puan (`/puan ID +N gerekçe` ya da Emlak → Puanlar) danışmanın KENDİ cüzdanına yazılır, danışman kendisi harcar (`ec_points_gift_balance()`, panelde 🎁 satırı, kullanım şartı 6a'ya 5 dilde cümle; tarih değişmedi). Test puan-hediye-test.php (10).
- Rehber/broşür PDF'leri hâlâ eski ifade ("ilk 100 ofise kurucu") — güncellenmedi.
- Testler: kurucu-kural-test.php 13; ücretli-ilan 60, proje-paket 41 (yeni kurala uyarlandı), ekip 32.

## 0a14. Üyelik türleri + ekip daveti (19.12, core 1.57.0 db 35, tema 1.43.0, canlı)
- Türler (sıra): Bireysel (Sahibinden) · Emlak Danışmanı · Kurumsal Emlak Ofisi · İnşaat Firması (5 dil, `ec_member_kinds()`); kayıtta varsayılan seçim yok.
- Ekip (includes/team.php): ofis → danışman daveti (e-posta, üye no "#12", ya da danışman profilindeki "Bu danışmanı ofisinize davet edin" → panel `?bolum=ekip&davet_uye=ID`); danışman → ofis isteği (ofis profilinde "Bu ofisin ekibine katılmak istiyorum" → panel `?katil=OFİS`), ofise e-posta + Telegram (tm:ok/tm:no). Karşılıklı davet+istek kendiliğinden birleşir.
- Davet bağlantısı: `ec_team_link_url()` = kayıt + `?ekip=KOD` (KOD = base36(id)-hmac8). Bu yolla kaydolan danışman isteği `team_via` ile işaretlenir → kurucu kontenjanından sayılmaz; reddedilir/ayrılırsa `team_via` silinir. Kurucu olan danışman sonra ofise katılırsa rozeti kalır.
- Kurallar (kullanıcı): danışman kendi ayrılabilir, ofis çıkarabilir; başka ofise bağlı danışmana davet gönderilemez, bağlı danışman başka ofise istek gönderemez (409 `ec_taken`; profil düğmesi bağlı danışmana görünmez).
- Profil düğmeleri alt alanda: giriş çerezi alt alana gitmediği için ipucu çerezi `ec_rel` (.adacasa.com; o.ID/d.ID/m.ID) — asıl denetim panel/REST'te.
- Panelde "Üye no", Ekibim'de bağlantı kutusu (Kopyala/WhatsApp) ve "Katılma istekleri".
- 19.12 kullanıcı komutuyla Faruk Taşkın (16) ofis → Emlak Danışmanı (yedek seçenek `ec_agent16_yedek_20261219`), kurucu kaldı.
- Test pwa `wordpress/testler/ekip-test.php` (32); profil 17, mls 53, tavsiye 53, ücretli 60 geçti.

## 0a13. Firma şeridi (19.12, core 1.56.0, tema 1.42.0, canlı)
- Ana sayfada danışman şeridinin altında `ec_firms_home()`: kurucu kontenjanı dolana kadar (`ec_kurucu_left()>0`) "Aramıza yeni katılan firmalar" (ec_kurucu katılım tarihi yeni→eski, "Kurucu üye firmalar: X / 100"); dolunca kendiliğinden "En çok ilanı olan firmalar" (gerçek yayındaki ilan sayısı; ekip danışmanları ayrı satır olmaz, ilanları ofise sayılır).
- Kartta satılık / kiralık (günlük >0 ise o da) gerçek ilan sayısı; her biri o firmanın filtreli ilan listesine bağlanır. Demo, ec_kurucu_haric, ec_paket_muaf hariç. Önbellek 5 dk. Telefonda yana kaydırmalı.
- Canlıda şu an: Faruk Taşkın (1 / 100, 0 satılık · 0 kiralık).

## 0a12. Son ilan ekleyen danışmanlar şeridi (19.12, core 1.55.0, tema 1.41.0, canlı)
- Ana sayfadaki eski danışman şeridi (ilan sayısına göre, demo hesaplar dahil) kaldırıldı. Yerine `ec_agents_recent()`: en son GERÇEK ilanı yayına giren danışman/ofis başta (ilk `published_at`; yeniden yayın sırayı değiştirmez, kopya/demo/(Deneme) ilan sayılmaz). Hariç: mülk sahibi, `ec_demo_agents`, `ec_kurucu_haric`, `ec_paket_muaf`. Önbellek 5 dk, yeni ilanda silinir.
- Kart: fotoğraf/logo, 🏅 kurucu, ad, bağlı ofis ya da tür·şehir, "Son ilan: bugün/dün/N gün önce", ilan sayısı; sonda "Siz de burada görünün" kartı. Metinler `inc/i18n-v41.php` (5 dil).
- Panelim → Özet: "şeritte X. sıradasınız / en baştasınız / ilk ilanınızla en başa çıkarsınız" (`ec_agents_recent_rank`).
- Canlıda şu an uygun danışman YOK (8 muaf, 15 Feriha hariç, 17 mülk sahibi) → tema 1.41.1: bölümde yalnız "İlk sırada siz olun" davet kartı (agr_first_*, kullanıcı kararı); ilk gerçek emlakçı ilanıyla kartlar kendiliğinden görünür.

## 0a11. Yeni profil sayfası (19.12.2026; adacasa-core 1.54.0 db 34, tema 1.40.1, canlıda)
- `templates/office.php` baştan: koyu lacivert üst bant (yazılar solda, fotoğraf/logo SAĞDA altın çerçeveli; AR'de tersi), tür · şehir, ad, unvan, rozetler, danışmanın bağlı olduğu ofis kartı, WhatsApp (hazır mesajlı) / Telefonla ara / Mesaj gönder (pencere, e-posta adresi gösterilmez), sosyal simgeler.
- Bandın altına binen 3 kutu: aktif ilan; toplam ilan görüntülenmesi (50 altındaysa yerine "Satılık/Kiralık/Günlük" dağılımı); doğrulanmış / kurucu / "AdaCasa üyesi · YYYY yılından beri". Puanlama YOK (kullanıcıyla konuşuldu: boş görünmesin).
- Hakkımızda, Ekibimiz (ofiste aktif danışmanlar: foto, unvan, ilan sayısı), Projeler, Aktif ilanlar: sekmeler Hepsi/Satılık/Kiralık/Günlük (sayılı, boş sekme gizli), Filtrele (tip, şehir, oda), Sırala; adres parametreleri t, tip, sehir, oda, sirala, sayfa → noindex, canonical taban.
- Ofis sayfası artık ekibin ofise ait ilanlarını da listeler: arama süzgeci `owner_id` (agent_id = X OR office_id = X).
- `ec_profile_stats($id)` (stats.php, 10 dk geçici): active, by[sale|rent|daily], views (demo hariç, tüm zamanlar).
- Unvan: agents.title (db 34), Panelim → Profil "Unvan" (sahibinden üyede yok); JSON-LD jobTitle + parentOrganization.
- Profilden mesaj: REST POST /api/v1/agents/{id}/lead → ec_lead_create(['agent_id']) (yalnız aktif üye; listing_id boş; e-posta konusu "profiliniz üzerinden yeni mesaj"). Alt alan adından (ofis.adacasa.com) CORS çalışıyor.
- Metinler `inc/i18n-v40.php` (5 dil). Test `wordpress/testler/profil-test.php` (17); e2e 1,2,3,4,8,9,13 geçti.

## 0a10. Tanıtım öncesi tam kontrol (18.12.2026; adacasa-core 1.53.0, tema 1.39.1, canlıda)
- Yerel kopya `/home/user/adatest` (sunucu `cd /home/user/adatest && php -S 127.0.0.1:8080 -t site router.php`, `-t site` şart). Uçtan uca senaryo `wordpress/testler/e2e/13-senaryo.js` (iki ofis, satılık/kiralık/günlük villa, AdaBook rezervasyonu, Mülk Yönetimi kiraları; 63 kontrol). PHP 16 grup + e2e 1–13 geçiyor. Yerelde arka arkaya çok koşunca talep formu 429 verir: `DELETE … LIKE '\_transient%ec\_rl\_%'`.
- SEO (`seo.php`): `ec_seo_real_listing_ids()` / `ec_seo_office_has_real()` — "(Deneme)/(Test)/(Тест)" başlıklı, demo, kopya ilanlar ve gerçek ilanı olmayan vitrinler noindex + site haritasında yok (kayıtlara dokunulmadı, ziyaretçi görmeye devam eder). Firmalar haritası artık ilanı olan mülk sahibi vitrinini de alır. Kategori/etiket haritası kapalı. Arama sayfası: süzgeç/boş/gerçek ilansız şehir-tür sayfası `noindex` (ae_seo 'noindex' → hreflang basılmaz), ItemList yalnız gerçek ilan. Kayıt + favoriler noindex. Blog sayfa 2+ kendi canonical'ı; arşivler noindex. `/tr`, `/tr/satilik` gibi "/" olmayan adresler 301 (`routing.php`).
- Hız: Turnstile açılışta yüklenmez (`ae_turnstile()` → `.ae-ts`, forma yaklaşınca/dokununca açık render); ilan galerisinde 2. slayttan itibaren `data-src` (main.js `gload`); liste sayfasında ilk 2 kart `fetchpriority=high`; dile göre latin-ext/kiril yazı tipi preload. **Cloudflare adacasa zone'a "Statik dosyalar (30 gün)" önbellek kuralı** (/wp-content, /wp-includes uzantılı dosyalar, edge 30 gün) — önceden BYPASS idi. Not: bu ortamdan adacasa.com istekleri proxy kimliğiyle gider ve CF'de BYPASS görünür; önbelleği `www.adacasa.com` ile ölç.
- Paylaşım/yapısal veri: og:description, og:locale, blogda og:type article + tarih; Organization'a e-posta/telefon/adres/sameAs (ec_company + ec_social); `ae_tel_intl()` (+90); ilan JSON-LD açıklama, kira birimi MON/DAY + LeaseOut, about (m², oda, banyo). Arama başlığı kalıpları moda göre (`seo_title_sale|rent|daily`; DE "zum Kauf in", RU "на продажу —"). Arapçada "2+1" ve m² ters dönmesin: `ae_ltr()`. Büyük ikinci para tutarında kuruş yok. Footer "Demo aşaması…" yerine "Örnek ilan" açıklaması. AdaBook onay kutusu mobil CSS. llms.txt'e AdaBook, Mülk Yönetimi, hizmetler, blog, iletişim.
- Açık: (Deneme) ilanlarını ana sayfa/listelerden gizlemek kullanıcı kararı bekliyor. Küçükler (yapılmadı): 404 sayfası tek dil, RU bölge başlığında yumuşak tire, `kosklucftlik` adres yazımı, tapu.gov.ct.tr https vermiyor (http kaldı).

## 0a9. Günlük kiralık online rezervasyon (15.12.2026; adacasa-core 1.49.0 db 33, tema 1.37.0, canlıda)
- **Hizmet adı: AdaBook** (16.12, kullanıcı kararı; core 1.49.1, tema 1.38.0). Bölüm `stay`, adres /{dil}/adabook/ (5 dilde aynı slug), şablon `templates/stay-landing.php`, metinler `inc/i18n-adabook.php`; üst menüde Mülk Yönetimi'nin yanında; site haritasında. Rozet, rezervasyon kutusu başlığı ve panel sekmesi "AdaBook". Sayfada rakip adı yok. Ayırtılabilen ev yoksa "henüz yok" yazısı gösterilir. Ana sayfa (tema 1.38.3): "Bu alana reklam verebilirsiniz" (house) kutuları ana sayfada gösterilmez (yalnız gerçek reklam; arama/ilan sayfalarında duruyor). Üst reklam yerinde ("Son eklenen ilanlar" üstü) AdaBook bandı (açık ev varsa en çok 4 kart), alt reklam yerinde (Emlak danışmanları üstü) Mülk Yönetimi bandı. 1.38.4: "Bu alana reklam verebilirsiniz" (house) kutuları TÜM sitede kapalı (`ae_ad` house → boş; gerçek reklam çıkar). **AdaBook ↔ Mülk Yönetimi (core 1.49.2):** Panelim → İlanlarım günlük kiralık satırında "⚡ AdaBook'a ekle / AdaBook açık" (→ ?bolum=rezervasyon#l{id}); Mülk Yönetimi'nde günlük kiralık mülk kutusunda AdaBook durumu + düğme (ilan yoksa "önce ilan hazırla"). Tek takvim: `ec_stay_unit` önce ilana bağlı PM mülkünün birimini kullanır; `ec_stay_relink(listing, unit)` (PM mülkü kaydı/ilan taslağı) AdaBook'un ayrı birimindeki rezervasyon/talepleri mülk birimine taşır, iCal adresini aktarır, boş birimi siler. `ec_stay_state()` on|set|off. Emlakçı rehberi 7.4 (16.12): yeni 9. sayfa "AdaBook" 5 dilde (sayfa `section.sayfa.ab`, adımlar iki sütun; eski 9 → 10), sitede AdaCasa-Emlakci-Rehberi-v19.pdf, AdaCasa-Agents-Guide-{EN,RU,DE,AR}-v9.pdf.
- Komisyonsuz, AdaCasa para almaz: misafir talep → ev sahibi Telegram/e-posta/panel ✅ onay → kapora doğrudan ev sahibine (havale) → "Kapora ödendi" → kesin. Onaysız talep 48 saatte düşer; onaylı rezervasyon kendiliğinden iptal edilmez (ev sahibi karar verir).
- Eklenti `includes/stays.php` (fiyat: sezon/haftalık/aylık indirim/temizlik, kapora %, iptal kuralı esnek/orta/katı, saatlik `ec_crm_hourly` hatırlatma/düşme/giriş öncesi/tamamlandı/yorum daveti, çift rezervasyon uyarısı, Telegram `sy:`, REST /listings/{id}/quote|stay, /stays/{id}/guest, /me/stays…), `stays-guest.php` (5 dil misafir e-postaları, jetonlu misafir sayfası `/?ec_stay=ID&t=`, imzalı e-posta onay bağlantısı `/?ec_stay_do=`). Tablolar stay_cfg, stays, stay_reviews. Onayda bookings satırı (source `adacasa`) → iCal dışa aktarma Airbnb/Booking'e gider; Mülk Yönetimi temizlik işi.
- Komisyon için hazır: Emlak → Konaklama yorumları ekranında komisyon % (şimdi 0) + `ec_stay_commission_pct` filtresi; her rezervasyonda commission_pct/commission, `pay_method` sütunu online ödeme için ayrıldı.
- Tema: ilan sayfası `#rezervasyon` kutusu (takvimden tarih seçme, canlı fiyat), `#yorumlar`, kartta "⚡ Online rezervasyon" rozeti, günlük kiralık aramada giriş/çıkış/kişi/"yalnız online rezervasyon" (?giris ?cikis ?kisi ?rez), Panelim → Rezervasyonlar (stays.js).
- Yasal: kullanım şartları 6c + gizlilik maddesi (5 dil, `ec_legal_docs` 21; "son güncelleme" tarihi DEĞİŞTİRİLMEDİ). Saklama: konaklamadan 2 yıl sonra misafir kişisel verisi silinir.
- Canlıda tüm ilanlarda kapalı; ev sahibi Panelim → Rezervasyonlar'dan ilan başına açar (ödeme bilgisi şart). Test `wordpress/testler/rezervasyon-test.php` (63).

## 0a8. Kiralık odak (09.12.2026; adacasa-core 1.45.0, tema 1.35.0)
- Semrush (kullanıcının üyeliği, "keyword strategy" dışa aktarımı) + GSC: en büyük talep kiralık (girne kiralık ev ~3.600/ay KD12, lefkoşa kiralık ev ~2.400, kktc kiralık ev ~1.900, mağusa kiralık ev ~1.300); bu sorgularda görünmüyoruz, neden gerçek kiralık ilan azlığı. İlgisiz öneriler (Girne Kapısı, namaz vakitleri, gezilecek yerler, araç kiralama, Güney Kıbrıs/Yunanca) hedeflenmez.
- **Ev sahibine ücretsiz kiralık (kullanıcı kararı):** `includes/free-rent.php`. Yalnız agents.kind='sahibi', yalnız mode rent|daily, aynı anda 2 ilan, her biri 180 gün; süre bitince pasif (silinmez) + Telegram/e-posta, yeniden ücretsiz yayınlanabilir; satılığa çevrilen ücretsiz ilan pasif. Kayıt seçeneği `ec_free_rent` [ilan=>[a,t]], kampanya anahtarı `ec_free_rent_on` (0 = yeni ücretsiz yok, yayındakiler süresini doldurur). `ec_listing_gate($agent,$id,$mode)` önce ücretsiz hakka bakar; `ec_listing_gate_record` paket kotası düşmeden kaydeder. Metinler: Tek İlan kartı "for", SSS yeni madde (TR/EN/RU + DE/AR i18n-de-ar), paket satış koşulları 5 dil (son güncelleme tarihi DEĞİŞTİRİLMEDİ, kullanıcıya soruldu), müşteri asistanı bilgisi. Test pwa `wordpress/testler/ucretsiz-kiralik-test.php` (22), ucretli-ilan-test 60/60.
- **Kiralık şehir rehberi:** tema `inc/rent-guide.php`, `templates/search.php`: /tr/kiralik/{girne|lefkosa|gazimagusa|iskele|lefke|guzelyurt}/ (süzgeçsiz, 1. sayfa, yalnız TR) altında "{Şehir}'de kiralık ev ararken" + bölgeler (ilçe süzgeç bağlantılı) + 5 kontrol + 3 SSS (FAQPage) + ev sahibine ücretsiz ilan çağrısı. Uydurma kira/depozito rakamı yok.
- TR yazı görevi: KİRALIK KURALI ("{şehir} kiralık ev" için ayrı yazı yok, şehir sayfalarına o ifadeyle bağlantı), yeni 1c ilk 3 madde (kira sözleşmesi/depozito, kiralık dolandırıcılığı, eşyalı kiralık); 1e başına LAÜ ve ODTÜ/Kalkanlı.

## 0a7. Pinterest (09.12.2026, adacasa-core 1.44.0)
- adacasa.com DNS TXT pinterest-site-verification (Cloudflare kayıt a5970441627f0307ed4b1e2fc6161fcc).
- `includes/pinterest.php`: dil başına blog RSS `/{en|ru|de|ar}/blog/feed/`; Pinterest beslemesi `/feed/pinterest/` (TR) ve `/{dil}/blog/feed/pinterest/` — yalnız özet, en çok 30 yazı, görsel 1000x1500 dikey (fotoğraf + altın çizgi + etiket + başlık Inter + logo `assets/pin-logo.png`), `uploads/pinterest/`; Arapçada başlık yazılmaz (GD harf birleştiremiyor), yalnız logo. Normal `/feed/` (n8n FB/IG) değişmedi. Fontlar `assets/font/Inter-*.otf` (OFL).
- Kullanıcı Pinterest'te Ayarlar → Toplu Pin oluştur → RSS bağlar; her dil ayrı panoya.

## 0a6. Agresif (temiz) SEO — 08.12.2026
- GSC adacasa son 30 gün: 6 tık, 2353 gösterim; sayfalar dizinde ama 30–60. sırada. İlk sayfaya yakın sorgular: ortaköy (31 gösterim, ~12. sıra), guzelyurt property for sale (~16), iskele satılık ev (~22), lefke günlük kiralık ev (~19), köşklüçiftlik, gemikonağı, doğanköy, edremit, kaşgar, yenikent, fiyat endeksi.
- 7 bölge rehberinin TR metnine (ortakoy, kosklucftlik, gemikonagi, dogankoy, edremit, kasgar, yenikent) "adım adım ev arama" + 3 SSS eklendi (iç bağlantılar: satılık/kiralık ilçe süzgeci, fiyat endeksi, satın alma rehberi, TAKBİS yazısı). Yedek seçenek `ec_areas_yedek_20261208`.
- Tema 1.34.1: `templates/area.php` metindeki "Sık sorulan sorular" H3/P çiftlerinden FAQPage JSON-LD üretir (7 sayfada 3'er soru doğrulandı).
- TR yazı görevi (trig_01FkKdijSnPwgi3ap5gKAsqQ): öğrenci/Gazimağusa konuları yalnız PAZARTESİ (Bölüm 1e); her yazıda ilk sayfaya yakın (5–25. sıra, ≥3 gösterim) 1–2 sayfaya iç bağlantı; 1d'ye "dijital tapu döneminde emlak ofisi".
- Kullanıcı kararı: toplu dizin kaydı / ping / bağlantı şeması YOK. Bing ve Yandex Webmaster eklendi (kullanıcı). Basın bülteni taslağı `docs/pazarlama/basin-bulteni-takbis-2026-12-08.md` (TR+EN, gönderimi kullanıcı yapar).
- Hatırlatma trig_01KgZjA5tmu3VqhnQYx3aheU: 05.01.2027 10:00 Binnur Hanım (BD Estate) — TAKBİS netleşince, baskısız takip.

## 0. 15.12.2026 temizlik ve kapanışlar
- adacasa-core 1.48.2: telegram.php günlük selamda sabit Europe/Istanbul → wp_timezone() (site zaten Asia/Famagusta); asistan yönergesine TAKBİS geçiş aksaması satırı (alıcıya ek süre + avukatla teyit, tarih/tahmin yok). TAKBİS C tamam.
- Güvenlik: 5 sitede wp-content içindeki 551 `.yedek-*` kopyası silindi (internetten düz metin indirilebiliyordu). scratchpad dep.sh/dep2.sh artık yedeği web dışına yazar: /var/www/vhosts/<alan>/dep-yedek/<yol>.<zaman>. Web dışı eski yedekler (mc-yedek-*, ec-yedek-kocan, adv-yedek-20261126) silindi. Veritabanındaki *_yedek_* seçenekleri duruyor.
- Plesk sunucu yedeği: yerelde yedek yok; Google Drive'a günlük artımlı (03:03 KKTC) başarılı, haftalık tam ~1 GB.
- AdaVira WordPress 7.1.5 → 7.2 (diğer siteler zaten 7.2).
- Yasal "son güncelleme" 2026-12-09 (Mülk Yönetimi maddesinden sonra) → ek değişiklik gerekmedi.

## 0a5. Güvenlik (08.12.2026)
- Plesk MFA açıldı (kullanıcı; Android saat dilimi elle Lefkoşa, otomatik saat açık). Benim API erişimim etkilenmez.
- Plesk Firewall eklentisi kuruldu ama KAPALI. API ile --apply onayı alınamadı (60 sn sonra geri alındı); --disable Docker iptables zincirlerini sildi, n8n durdu → sunucu yeniden başlatıldı, düzeldi. DİKKAT: Firewall açılırsa 'forward' politikası İZİN VER olmalı; uygulandıktan sonra n8n kontrol edilmeli. 08.12 akşam kullanıcı Plesk ekranından AÇTI: SSH 22, FTP 21, SFTP 8023 Deny; forward Allow; Sieve 4190 Allow (firma SSH'ye ihtiyacı olmadığını söyledi). Acil erişim: Plesk SSH Terminal. Tekrar açmak: aynı ekranda satır → Allow → uygula.
- Cloudflare adacasa: hız sınırı kuralı (IP başına 10 sn'de 40 sayfa → 10 sn blok; wp-content/includes/json/admin hariç). Testte tetiklenmedi, doğrulanmadı. Bot Fight Mode için anahtar yetkisi yok.
- Silindi (kullanıcı onayı): 5 sitede Twenty Twenty-Four/Three, Hello Dolly, Akismet; stetosgop Max Mega Menu; adavira WP Mail SMTP (pasifti); adacasa eski Emlak Tema 0.6.1. Kaldı: Twenty Twenty-Five (yedek tema), Feriha WPTimetics (eski randevu verisi).

## 0a4. TAKBİS / dijital tapu (08.12.2026, adacasa-core 1.43.1 db 32, tema 1.34.0, canlıda)
- KKTC tapusu 3.12.2026'dan beri TAKBİS'te (MEGSİS, Parsel Sorgu, Web Tapu, Your Key KKTC). Resmî site yalnız http://tapu.gov.ct.tr (HTTPS zinciri bozuk). Parsel Sorgu/Web Tapu/Your Key adresleri doğrulanamadı → içerikte adres verilmez. Kamuya açık API yok.
- B: gizli ada/parsel alanı `includes/parcel.php`, tablo `ec_parcels` (köy, pafta, ada, parsel). Yalnız satılık formda (`.pcbox`), REST `parcel` anahtarı (rest_post_dispatch; PATCH'te id URL'den). Herkese açık sayfa/arama/present() çıktısında YOK; yalnız doğrulanmış ilan yönetici bildirimi ve tablosunda. Test `testler/parsel-test.php` (23), e2e 2-ilan (25).
- C: satın alma rehberi `#dijital-tapu` (5 dil, `inc/guide.php` dig_*), müşteri asistanı istemine "DIGITAL LAND REGISTRY" bilgi bloğu (yalnız doğrulanmış bilgiler; ücret değişikliği duyurulmadı).
- A: blog yazıları (kategori 6): TR 266 /kktc-dijital-tapu-takbis/, EN 270, RU 274, DE 278, AR 282 (/{dil}/blog/…-takbis/). Görseller Cloudflare flux-2-dev.
- 1.43.1: blog kalite kapısında Rusça "ставки" (faiz oranı) yanlış alarmı giderildi; artık `букмекер*` ve `ставки на спорт`.

## 0a3. Pazarlama + tavsiye puanı + doğrulanmış ofis (08.12.2026, adacasa-core 1.42.0 db 31, tema 1.33.0)
- Pazarlama stratejisi: `docs/pazarlama/adacasa-pazarlama-stratejisi.html` (13 hafta; önce 50 ofis, sonra alıcı). İlk 60 firma ziyaret programı: `docs/emlakci-kazanim/ILK-60-ZIYARET-PROGRAMI.xlsx` (14.12–21.01, pzt–per günde 3, cuma takip; hazır mesajlı WhatsApp bağlantıları). Bütçe kararı kullanıcıda.
- Tavsiye (`includes/referral.php`, tablo `ec_referrals`): kod = adın harfleri + üye no (`ec_ref_code`), bağlantı `/tr/kayit/?tur=ofis&davet=KOD`, kayıt formunda "Tavsiye kodu" alanı (`ec_member_registered` kancası). Şart: yeni üye ofis/inşaat/danışman, aktif, 14 gün, 5 gerçek yayındaki ilan (demo/kopya hariç), aynı ekip/telefon/e-posta değil; günlük tarama `ec_ref_award` (ec_daily 41) iki tarafa 500 puan (£50, kind `referral`). Tavsiye puanı yalnız vitrinde (`ec_ref_locked` paket ödemesinden düşülür). Yılda 20 ödül sınırı, 180 günde düşer. Ayarlar `ec_puan[ref_*]`, ekran Emlak → Puanlar → Tavsiyeler (elle bağlama). Panelim → Paketim "Meslektaşınızı davet edin", Telegram `/davet`. Kullanım şartları 6a'ya 5 dilde tavsiye paragrafı (`id="ec-ref"`; son güncelleme tarihi DEĞİŞTİRİLMEDİ, kullanıcıya soruldu). Test `wordpress/testler/tavsiye-test.php` (53, ofis doğrulama dahil).
- Doğrulanmış ofis (`verify.php`, `verify_docs.listing_id = 0`): Panelim → Profil "Doğrulanmış ofis rozeti" kartı, belge türü ruhsat / Birlik üyeliği / şirket sicili, REST `POST /me/verify-office`; yönetici Telegram ✅/❌ ya da Emlak → Doğrulama; onayda `agents.verified = 1`. "Ruhsatlı" denmez (resmi doğrulama bizde değil); rozet açıklaması "Ruhsat ya da şirket belgesi AdaCasa tarafından incelendi".

- 08.12 (devam): bütçe **B** seçildi (~£300/ay: ~£150 Google Ads emlakçı kampanyası, ~£50 IG öne çıkarma, 300 Z broşür, yakıt). Kullanım şartları son güncelleme 2026-12-08 (yedek `ec_company_yedek_20261208`). Rehber 7.2 + Z broşür 5 dilde tavsiye puanı ve doğrulanmış ofis (rehber s.4 “✔ Doğrulanmış ilan ve ofis”, s.8 puan kutusuna davet; broşürde “Ayrıca her pakette”). Sitede: AdaCasa-Emlakci-Rehberi-v18.pdf, Agents-Guide-{EN,RU,DE,AR}-v8.pdf, Z-Brosur-v16.pdf, Z-Brochure-{EN,RU,DE,AR}-v9.pdf (tema 1.33.1 `inc/agents.php`). RU broşürde “По кочану” ifadesi kaldırıldı.

## 0a2. Emlakçı rehberi 7.3 (08.12.2026, tema 1.32.2, canlıda)
- Rehber A4 beş dilde Mülk Yönetimi: 2. sayfa fiyat tablosuna satır (ilk 5 mülk ücretsiz, 25/100 mülk £50/£100 ay, £500/£1.000 yıl), 3. sayfaya "Ev sahibi ve yatırımcı" maddesi, 6. sayfaya "🏘 Yeni: Mülk Yönetimi" kutusu (100+ iletişim, ilan paketi gerekmez). Ayrıca 7.2: İlan Asistanı + ✅ Onayla akışı (4. sayfa).
- Sitede: AdaCasa-Emlakci-Rehberi-v17.pdf, AdaCasa-Agents-Guide-{EN,RU,DE,AR}-v7.pdf (inc/agents.php yalnız rehber bağlantıları). Broşür bağlantıları değişmedi (Z-Brosur-v14, Z-Brochure-*-v7). Teslim: teslim/AdaCasa-Emlakci-Rehberi-5-dil.zip.
- Z broşür (08.12, tema 1.32.3): 2. panel "Tek cümleyle güncelleme" artık numarayla değişiklik + ✅ Onayla + Panelim → 🤖 İlan Asistanı (5 dil). Sitede AdaCasa-Z-Brosur-v15.pdf, AdaCasa-Z-Brochure-{EN,RU,DE,AR}-v8.pdf. Teslim: teslim/AdaCasa-Z-Brosur-5-dil.zip.
- DİKKAT: docs/rehber/ceviri/*.govde.html ESKİ (MLS, İlan Asistanı, Mülk Yönetimi yok); rehber-cevir.py çalıştırma, rehber-a4-{dil}.html doğrudan düzenlenir. Sayfa sıkıştırma kuralları </body> öncesinde <style> olarak.

## 0b. Mülk Yönetimi (07.12.2026, adacasa-core 1.36.0 db 27, tema 1.27.0, canlıda)
- Ev sahibi / yatırımcı / emlakçı için ayrı hizmet (Premium'dan bağımsız, paket özelliği `pm`). İlk 5 mülk ücretsiz (`ec_pm_free`), Mülk Yönetimi 25 £50/ay (£500/yıl), 100 £100/ay (£1.000/yıl); 100+ iletişim. Canlı paket no 20–23 (kodlar mulk, mulk_pro, mulk_yil, mulk_pro_yil); Emlak → Paketler'den değiştirilebilir. Sınır aşılınca salt okunur (arşiv/silme serbest).
- Kod: `includes/pm.php` (tablolar pm_props/leases/charges/expenses/tasks/people/files/checks, REST `/me/pm…`), `pm-cron.php` (saatlik `ec_pm_hourly`: iCal, çıkışa temizlik işi, 08:00 günlük özet/hatırlatmalar), `pm-pages.php` (?ec_pm=TOKEN temizlikçi/tamirci/sahip sayfası, ?ec_pm_k=TOKEN kiracı arıza sayfası, ?ec_pm_f imzalı dosya). Dosyalar web kökü dışında `/var/www/vhosts/adacasa.com/ec-pm-files`.
- Tema: Panelim → "Mülk Yönetimi" sekmesi (`templates/parts/pm.php`, `assets/js/pm.js`, `pm.css`, metinler `inc/i18n-pm.php`), menüde "Mülk Yönetimi", tanıtım sayfası /tr/mulk-yonetimi/ (5 dil, site haritasında).
- Yasal: gizlilik metnine 5 dilde Mülk Yönetimi maddesi; "son güncelleme" tarihi DEĞİŞTİRİLMEDİ (kullanıcıya soruldu).
- Sonraya: temizlik firmalarından yönlendirme başına komisyon/ücret (kullanıcı: "sistem oturunca"), henüz yok.
- Test: `wordpress/testler/pm-test.php` (55).
- Z broşür (5 dil) CRM Pro panelinde "Yeni: Mülk Yönetimi" + fiyat satırı + "Ev sahibi, yatırımcı" kutusu (betik scratchpad z-pm.py tek seferlik). Sitede AdaCasa-Z-Brosur-v12.pdf, AdaCasa-Z-Brochure-{EN,RU,DE,AR}-v5.pdf (tema 1.27.1 `ae_brochure_pdf`); zip teslim/AdaCasa-Z-Brosur-5-dil.zip. Yasal son güncelleme 2026-12-07 (yedek `ec_company_yedek_20261207`).

## 0a. Müşteri asistanı (03.12.2026, adacasa-core 1.18.1, canlıda AÇIK)
- Sağ altta sohbet balonu (5 dil). Kod: `includes/assistant.php`, `assets/asistan.js`, `assets/asistan.css`. Ayar: **Emlak → Müşteri asistanı** (`ec_asistan`: on, model `claude-haiku-5-5` | `claude-sonnet-5-5`, günlük 800 / kişi başı saatlik 40 mesaj). Anahtar mevcut `ec_ai` anahtarı.
- Uç: `POST /api/v1/assistant` {messages, lang, listing_id} → {reply, cards, form}; `POST /api/v1/assistant/contact`. Araçlar: `search_listings` (ec_ai_search şeması → ec_listing_search, 5 kart), `get_listing`, `buying_costs` (ec_cost_rules), `offer_contact_form`. Yönergede SSS (temadaki `ae_faq()`), tapu açıklamaları, site adresleri, marka kuralları (Koçan, evlek yok, rakip adı yok, yatırım vaadi yok, demo ilan "örnek" denir).
- Form: ilan → `ec_lead_create` (ilan sahibi + yönetici), arayış → `ec_request_create` (emlakçılara), emlakçı/diğer → `ec_notify_admin` (e-posta + Telegram). Onay kutusu, Turnstile, bal küpü, IP sınırı. Mesajın başında "🤖 Site asistanı üzerinden".
- Sohbet metni sunucuda saklanmaz (tarayıcı sekmesi, sessionStorage); sayaçlar `ec_asistan_sayac`, son API hatası `ec_asistan_son_hata`. Gizlilik metni (TR/EN/RU) "Site asistanı" maddesi + Anthropic işleyen listesi güncellendi.
- Gösterilmediği yerler: panel, onay, giriş, kayıt, doğrulama, ilan ver ekranları ve ofis alt alan adları. Telefonda çerez seçimi yapılana kadar balon çerez çubuğunun arkasında kalır; ilan sayfasında alt çubuğun üstüne çıkar.
- Testler: `tests/asistan-test.php` (29) ve `tests/asistan.js` (32), Claude taklidi `tests/claude-taklit.php`.

## 0. 22.11 oturumu (tüm projeler tek oturumdan)
- Bu ortamda erişim: adacasa.com, adavira.com, stetosgop.com, ferihacelik.com.tr, mavicinar.com (WP REST, proxy ekler). Depolar: nearanbe/pwa ve nearanbe/stetosgop (dal `claude/jolly-carson-l927uv`).
- **Cloudflare anahtarı yenilendi:** Workers AI yalnızca ücretli hesapta (`f8f895b79ad9f366a28517dd3fe89e52`) çalışıyor; `b30a…` hesabında AI yetkisi yok. Zone okuma ve **önbellek temizleme artık çalışıyor** (adacasa a920477193d181a481d0e36b7a51955d, adavira 3bd7d938daeab16c4407b45c643178ff, stetosgop 7a196db28933088a585ba4041940ff12). Yalnızca `files` listesiyle temizle.
- **Zamanlanmış görevler:** AdaVira günlük (09:40, ücretli hesap, doğal belgesel fotoğraf), Stetosgop gün aşırı (07:43, Default ortamında), **AdaCasa gün aşırı (11:17, yeni, `trig_01FkKdijSnPwgi3ap5gKAsqQ`)**. Üçü de uzun kuyruk anahtar kelime + doğal fotoğraf kuralıyla.
- **AdaCasa blog:** kategoriler 3–7 (Bölge, Satın Alma, Kiralama, Tapu ve Yasal, Yatırım ve Projeler). Yazılar 27, 29, 31 genişletildi (artık demo değil, unseed silmez), 47 yeni. Yazı içi görseller ilgili arama sayfasına bağlı.
- **1.1.6 (SEO):** bkz. kurulum.md. Yerelde: site haritası, robots, JSON-LD doğrulandı; mobile-audit 156 görünüm temiz; testler 29/30/25/28.
- **Plesk erişimi (22.11):** REST API `https://mail.stetosgop.com/api/v2/` (port **443**; 8443 bu ortamın proxy'sinden geçmez). Yönetici girişi ağ sırrı olarak kayıtlı (Basic). `cli/{komut}/call` ile Plesk komutları çalışır. Okuma serbest; değişiklikler kullanıcı açıkça onaylarsa yapılabiliyor (cron ekleme yapıldı). Sunucuya dosya koymayı gerektiren işler (PHP ayarı) kullanıcıda. Durum: günlük 04:00 yedek (artımlı, haftalık tam, 3 kopya, sunucu diski); wp-cron görevleri adacasa (71) ve adavira (72) 5 dk, stetosgop 15 dk, ferihacelik (85) ve mavicinar (86) 5 dk (09.12; Feriha akşam bildirimi ziyaretçi olmadığı için gecikmişti); PHP: adacasa 128M/128M, adavira ve stetosgop 64M/64M, bellek 256M.
- **Cloudflare (22.11, yeni tam anahtar):** Workers AI (f8f8), Turnstile, DNS Edit, Cache Purge, Cache Rules, Zone Settings, Zone WAF, Analytics. stetosgop.com'daki çift TXT kayıtları (SPF/DMARC/DKIM) silindi. **adavira.com turuncu bulutta** (SSL strict, TLS 1.2, Always HTTPS, WAF: xmlrpc engelli, wp-login managed challenge). Fail2Ban'a Cloudflare IP aralıkları güvenilir olarak eklendi. **adacasa.com ve stetosgop.com da turuncu bulutta** (aynı ayarlar ve WAF), adacasa-core 1.1.7 ve stetosgop-core 1.11.1 (gerçek IP) kurulu. mail.*, ftp, webmail, n8n kayıtları gri kalmalı.
- **Eklenti/tema kurulumu Claude yapabilir:** zip'i sitenin medyasına REST ile yükle → Plesk `cli/extension/call` `["--call","wp-toolkit","--wp-cli","-instance-id",ID,"--","plugin","install","/var/www/vhosts/<alan>/httpdocs/wp-content/uploads/YYYY/MM/<zip>","--force"]` → `post delete <medya id> --force`. Tema için `theme install`. WP Toolkit örnek no: adacasa 9, adavira 6, stetosgop 5, ferihacelik 1, mavicinar 7.
- **Güvenlik ve hız (22.11, kullanıcı kararı):** Site güvenliği ve hızıyla ilgili gereken her işi Claude onay beklemeden yapar, sonra kullanıcıya haber verir (Turnstile, WAF, önbellek, eklenti güncellemesi vb.). Silme ve geri alınamaz işlemler hariç.
- **Turnstile (22.11):** stetosgop (site anahtarı 0x4AAAAAAGF1u4LOr3vhTij_, kayıt/randevu/mesaj formları + eklenti 1.12.2 ile giriş ve wp-login.php) ve adacasa (0x4AAAAAAGNMz0RFcTPA0yTv, `ec_turnstile` seçeneği: kayıt, giriş, ilan/proje mesaj formu). İkisi de f8f8 Cloudflare hesabında. AdaVira iletişim formunda toplama sorusu + tuzak alan + zaman jetonu (Turnstile yok).
- **E-posta teslim (22.11):** Beş sitenin postası da DKIM + DMARC geçiyor (claude-test@adacasa.com kutusuna gönderilip Roundcube'dan başlıklara bakıldı). Ortak eklenti `ortak/posta-teslim/` (1.0.0, teslim/posta-teslim-1.0.0.zip) adacasa, adavira, mavicinar ve stetosgop'ta etkin: wordpress@ → bilgi@alanadi (`pt_gonderen` seçeneğiyle değişir), 'WordPress' adı → site adı, Sender=From, Message-ID/HELO alan adı (eskiden @2.59.117.169), HTML postaya düz metin. Stetosgop WP Mail SMTP gönderen adı 'Stetosgop'. Feriha Çelik Brevo ile gönderiyor (dokunulmadı). Not: WP Toolkit wp-cli eklentileri kapalı çalıştırır; eklentili denemek için sona `--skip-plugins=hello` ekle.
- **AdaCasa n8n (22.11):** `n8n/adacasa/adacasa-rss-paylasim.json` + `KURULUM.md` (stetosgop deposu). Yalnız blog yazıları; adacasa-core 1.1.9 `includes/rss.php` RSS'e `<enclosure>` + `media:content` ekler (öne çıkan görselin 4:5–1.91:1, ≤1440px JPEG kopyası `uploads/sosyal/{yazı}-{medya}-{imza}.jpg`). Akışta yeni `2b Hesabı bul` düğümü sayfa anahtarıyla `/me?fields=id,name,instagram_business_account` sorgular, FB_SAYFA_ID/IG_HESAP_ID boş kalabilir. Hesaplar: facebook.com/adacasa.kibris, instagram.com/adacasa.kibris. Proxy'deki graph.facebook.com kullanıcı anahtarı geçersiz (kullanıcı çıkış yapmış, 22.11). İlanlar için adacasa-core `social.php` (Meta uygulaması bağlanınca doğrudan paylaşım) hazır ama bağlanmadı.
- **Google/Facebook ile giriş (22.11):** Stetosgop eklenti 1.13.0 `inc/sosyal-giris.php` (Ayarlar > Stetosgop Sosyal Giriş, `stg_sosyal_giris`; dönüş `/?stg_oauth=google|facebook`; meta `stg_sosyal_{saglayici}`; kayıt formu `?sosyal=` jetonuyla şifresiz, onay yine gerekir; yönetici engelli) + tema 1.10.1 CSS. AdaCasa eklenti 1.2.1 `includes/social-login.php` (Ayarlar > AdaCasa Sosyal Giriş, `ec_social_login` gizliler ec_encrypt; dönüş `/?ec_oauth=...`; `ec_member_register($in, $social)` ikinci parametre — e-posta doğrulanmış, doğrulama postası yok, kayıttan sonra oturum açılır) + tema 1.1.7 (`ae_social_buttons`, `ae_social_error`). Gizlilik metinlerine (her iki site, 3 dil) giriş verisi maddesi ve `#veri-silme` paragrafı eklendi. Kullanıcı rehberi: `docs/SOSYAL-GIRIS-KURULUM.md`. Anahtarlar henüz girilmedi, düğmeler gizli. Yerel testler: sahte sağlayıcı mu-plugin ile 13 senaryo geçti.
- **Meta paylaşım (22.11, canlı):** Üç sayfa tek uygulama `Stetosgop-kktc` + tek yetkilendirme ile; sayfa anahtarları (süresiz) n8n'de her akışın 2 AYARLAR'ında. AdaCasa sayfa 1457972640734421 / IG adacasa.kibris 17841454191513711; Stetosgop 1422023687666191 / 17841464332995388; Ada Vira 927984147053985 / adavira.social 17841477921864269. Eski Stetosgop ve Ada Vira anahtarları kullanıcının şifre değişikliği/oturum kapatma nedeniyle geçersizdi, 22.11'de üçü de yenilendi. Facebook şifresi değişirse anahtarlar yeniden geçersiz olur → Graph Explorer > Generate (3 sayfa) > Extend > me/accounts?fields=name,access_token.
- **Sosyal giriş durumu (22.11 akşam):** Stetosgop: Google (Cloud projesi 'stetosgop', In production; Search Console/Analytics Data/PageSpeed API'leri bu projede açık) ve Facebook (uygulama 'Stetosgop' 1003340475602960, yayında) canlıda açık. AdaCasa: Google (Cloud projesi 'adacasa', In production) açık; Facebook (uygulama 'AdaCasa' 1809143297057473, yayında) açık. Yanlışlıkla açılan oyun türü 'Stetosgop-giris' Meta uygulaması (1608912814380367) silinebilir. Gerçek hesapla uçtan uca giriş henüz denenmedi (canlıda sağlayıcı yönlendirmeleri doğrulandı).
- **Sosyal giriş düzeltmeleri (22.11 gece):** (1) Android'de dönüş adresi iki kez açılıyordu → ilk sonuç 2 dk saklanıp tekrarlara verilir, süren istek 10 sn beklenir (`ec_sl_go`/`stg_sg_yonlen`, `_done`/`_busy` geçicileri). (2) Plesk ModSecurity (comodo_free) kural 210580 Google dönüşündeki `scope=...userinfo.profile` yüzünden 403 veriyordu → sunucu genelinde kapatıldı (`server_pref --update-web-app-firewall -waf-rule-filter-ids 210710,222212,218500,210580`). (3) Facebook e-posta vermezse (telefonla açılmış hesap) kayıt formunda e-posta sorulur; AdaCasa'da doğrulama postası gider ve doğrulanmadan FB ile giriş `sosyal=dogrulama` uyarısı verir; FB isteğine `auth_type=rerequest`. Sürümler: AdaCasa 1.2.3 + tema 1.1.8, Stetosgop 1.13.2.
- Kullanıcının isteği: **her şeyi Claude yapar**; kullanıcıdan yalnızca Claude'un yapamadığı işler istenir (zip kurulumu, panel ya da hesap erişimi gerektirenler). **Önbellek temizleme Claude'da:** zip kurulduktan sonra üç zone için `purge_everything`, yazı yayınlarında `files`; AdaVira Cache Enabler için yayındaki bir yazıyı yeniden kaydet. Kararları makul varsayımla ver ve söyle.

---

## 1. Durum özeti

| Parça | Daldaki sürüm | Kullanıcıya verilen | Canlıda kurulu (son kontrol) |
|---|---|---|---|
| Eklenti `adacasa-core` | **1.1.6** | 1.1.6 (22.11) | 1.1.5 (22.11 doğrulandı) |
| Tema `adacasa-theme` | **1.1.6** | 1.1.6 (22.11) | 1.1.5 (22.11 doğrulandı) |
| Chrome eklentisi "AdaCasa İlan Aktarıcı" | 0.4.1 | 0.4.1 | — |
| `EC_DB_VERSION` | 11 | | |

**Kullanıcıdan beklenen ilk geri bildirim:** 1.1.5'i kurdu mu, **Emlak → Ayarlar → Şirket ve yasal bilgiler** bölümünü doldurdu mu? Kurduysa canlıda kontrol edilecekler:
- `/tr/yasal/gizlilik/` ve EN/RU sürümleri,
- çerez kutusu,
- eski `/hakkimizda/` adresinin 301 ile yönlenmesi,
- alt bilgi bağlantıları.

**Canlı site:** https://adacasa.com
- Plesk VPS üzerinde WordPress (PHP 8.4), Cloudflare arkasında.
- Sayfa önbelleği açık ve çalışıyor (HIT doğrulandı). Cloudflare önbellek kuralı kurulu.
- Kalıcı bağlantılar "Yazı adı".
- Demo verisi yüklü: 62 ilan, 6 firma, 6 proje. Fotoğraflar yapay zekâ ile üretildi; 4 ilanda 360° var. **Canlıya geçmeden önce silinmeli.**
- Şehir kartı fotoğrafları medya no 18–23, Wikimedia Commons'tan, atıflı.
- Giriş görseli: tema içindeki Girne limanı fotoğrafı (A.Savin, FAL lisansı).

## 2. Kullanıcıyla çalışma şekli

- **Dil:** Türkçe konuşulur. Kullanıcı "bekle" derse hiçbir şey yapılmaz.
- **İş akışı:** büyük işlerden önce plan yazılır. Kullanıcı "hepsini yap" derse makul varsayımlarla ilerlenir ve varsayımlar söylenir.
- **Teslim:**
  - Zip'ler **sürüm numaralı** gönderilir (`SendUserFile`); kurulum sırası her seferinde hatırlatılır.
  - Değişmeyen parça tekrar gönderilmez; sadece tema değiştiyse sadece tema verilir.
  - Kurulum: Eklentiler/Temalar → Yükle → **Mevcut sürümü değiştir** → **Emlak → Hız → Cloudflare önbelleğini temizle**.
- **Kullanıcının beklentileri:**
  - Ekran görüntüsü gönderir ve hep telefondan bakar. **Her değişiklikten sonra telefon kontrolü şart:** `node tests/mobile-audit.js http://localhost:8080 admin admin <klasör>`.
  - Cloudflare paneli için adım adım, ekrandaki konuma göre tarif ister.

## 3. Bu ortam (bulut oturumu) ve erişimler

- **İzinli adresler:** adacasa.com ve www.adacasa.com. Ayrıca commons.wikimedia.org ve upload.wikimedia.org izinli; thumb.wikimedia.org izinli değil, onun yerine upload.wikimedia.org kullanılır.
- **Ağ sırrı olarak kayıtlı (proxy kendisi ekler):**
  - **adacasa.com:** WP uygulama parolası (Basic).
    - REST ile okuma ve yazma çalışıyor: medya yükleme, ayarlar, `/emlak/v1/*`.
    - Silme ve çöpe taşıma işlemleri otomatik izin denetimine takıldı; silme işlerini kullanıcı yapar.
    - wp-admin sayfalarına giriş yapılamaz.
    - `/wp/v2/users/me` Plesk tarafından 403 ile engelleniyor; yetkiyi `/wp/v2/settings` ile kontrol et.
  - **api.cloudflare.com:** hesap b30a1eee1d8de12b206e7a49257b419a. Workers AI ile görsel üretimi çalışıyor (`@cf/leonardo/lucid-origin`, `flux-1-schnell`).
    - Önbellek temizleme ve zone okuma yetkisi **yok**; önbelleği kullanıcı panelden temizler.
    - Zone ID: a920477193d181a481d0e36b7a51955d.
- **Erişilemeyenler:** api.telegram.org, 101evler, hangiev (Cloudflare bot koruması), Overpass, harita karoları, Unsplash.
- **Otomatik izin denetimine takılanlar:** `/usr/local/bin` içine phar indirmek, `0.0.0.0` üzerinde sunucu açmak, canlıda DELETE istekleri.

### 0a19 (20.12) İlan sayfası ekleri (adacasa-core 1.61.0, tema 1.46.0, canlı)
- 101evler ilan sayfası karşılaştırmasından: ilan tarihi + son güncelleme (Detaylar > Genel; başlık altında "… tarihinde eklendi"; JSON-LD dateModified), "Takasa açık" (özellik anahtarı `takas`, yalnız satılık — `ec_listing_strip_swap()` başka türde siler; özellik gruplarında yok, "Tapu ve ödeme"de ve başlık satırında görünür; formda sale-only çip; YZ istemine eklendi), ofisin diğer ilanları kayan şerit (danışman ekipteyse bağlı ofis, `owner_id` araması, en çok 12, "Tümünü gör (N)"; benzer ilanlardan çıkarılır). Paylaşım düğmeleri (Viber/LinkedIn/Pinterest/e-posta) zaten 1.0.1'den beri vardı — önceki karşılaştırmada yanlışlıkla eksik sayılmıştı.
- Chrome eklentisi 0.9.1: 101evler `#swap` (Evet/Hayır, yalnız satılık). Sunucu eşlemesi canlıda; değer eklenti tarafında hesaplanıyor → 0.9.1 mağazada YAYINLANDI (20.12, kullanıcı yükledi; paket docs/chrome-magaza/adacasa-ilan-aktarici-0.9.1-magaza.zip).
- Test: wordpress/testler/ilan-sayfa-ekleri-test.php (16). Fiyat trendi: endeks 15 gerçek satılık ilanla kendiliğinden açılır. Demografi: uydurma yok; kaynak seçenekleri kullanıcıya anlatıldı (İstatistik Kurumu 2011 sayımı/projeksiyon/özel tablo talebi, seçmen sayıları, lisanslı araştırma verisi).

### Yerel test ortamı (oturum değişince yeniden kurulur)
```bash
apt-get update && apt-get install -y mariadb-server php8.3-fpm php8.3-mysql php8.3-gd php8.3-curl php8.3-mbstring php8.3-xml php8.3-zip
```
```bash
service mariadb start && mysql -e "CREATE DATABASE IF NOT EXISTS adaev; CREATE USER IF NOT EXISTS 'adaev'@'localhost' IDENTIFIED BY 'adaev'; GRANT ALL ON adaev.* TO 'adaev'@'localhost';"
```
```bash
mkdir -p /tmp/wpdev && cd /tmp/wpdev && composer require -q johnpbloch/wordpress-core:^6 wp-cli/wp-cli-bundle && cp -r vendor/johnpbloch/wordpress-core site
```
- **wp-cli:** `/tmp/wpdev/vendor/bin/wp --allow-root --path=/tmp/wpdev/site`. Kısayol için `/tmp/wpdev/w` sarmalayıcısı yazılabilir.
- **Kurulum:** `config create` → `core install` (admin/admin, başlık AdaCasa) → `rewrite structure '/%postname%/'`. Eklenti ve temayı depodan sembolik link ile bağla, etkinleştir, `wp emlak seed` çalıştır.
- **Sunucu:** `php -S 127.0.0.1:8080 -t site`. Arka plan görevi olarak çalıştır, timeout 7200000. İki saatte kapanır, gerekirse yeniden başlat.
- **Yerelde uygulama parolası:** HTTP üzerinde sadece `wp config set WP_ENVIRONMENT_TYPE local` ile çalışır.
- **Testler:** her biri taze demo verisiyle çalıştırılır. Sıfırlama: `UPDATE wp_ec_listings SET source='demo' WHERE source<>'demo'` → `emlak unseed` → `emlak seed` → `transient delete --all`.
  - `tests/backend-test.php` 29 · `social-test.php` 30 · `promo-test.php` 25 · `team-test.php` 28 → **hepsi geçiyor**.
  - Dikkat: yönetici ofis profili (wp_user_id=1) varken ilk üyeyi seçen testler bozulur; önce o kaydı sil.
- **Tarayıcı testleri:** `tests/mobile-audit.js` (36+ sayfa, 360/390 px, açık/koyu), `tests/shot.js`, `tests/interact.js`.

## 4. Mimari (kısa)

- **Eklenti `adacasa-core`:** iş mantığı, kendi tabloları (`wp_ec_*`), TR/EN/RU adresler, `/api/v1` (= `emlak/v1`), yönetim ekranları.
  - İç önekler `ec_` (eklenti) ve `ae_` (tema) **değişmez**.
  - Eski `emlak-core` etkinse kendini yüklemez, kullanıcıyı uyarır.
- **Tema `adacasa-theme`:** sadece görünüm. Metin çevirileri `inc/i18n*.php` (`ae_t`).
- **Adresler:** `ec_sections()` (data.php), kurallar routing.php'de. Tema şablon eşlemesi `functions.php` → `template_include`.
- **Chrome eklentisi:** `extension/`. Seçiciler sunucudan JSON olarak gelir; Seçiciler gerçek form dökümlerinden (tests/101evler, tests/hangiev). hangiev (eklenti 0.8.0, çekirdek 1.16.2): tek sayfa /kullanici/ilan-ver; `start` adımı ilan tipi kartını seçer, satılıkta ÜCRETLİ paketi kullanıcı seçer (eklenti seçmez, form görünene kadar 20 dk bekler); kiralık arsa, günlük arsa/ticari desteklenmez; günlükte temizlik ücreti ve misafir sayısı kullanıcıya sorulur; açıklama Summernote; #soleagent ve 'kat karşılığı' kutusuna dokunulmaz; fotoğraflar kayıttan sonraki sayfada (yapısı bilinmiyor, genel seçiciler, Summernote resim kutusu hariç). Dolduruculuk: kategori (`settle`) önce, `after` alanları en son (ayar anahtar sırası korunmuyor); gizli bölümdeki seçim düğmeleri işaretlenmez; `ask_modes`. Test: tests/hangiev/gen.py + run.js (sahte sayfa, 7 durum).

### Özellik haritası
| Özellik | Dosyalar |
|---|---|
| İlanlar, arama, sıralama (öne çıkan → `GREATEST(bumped_at, published_at)`) | includes/listings.php |
| Fotoğraf, 360° (Pannellum), video (bağlantı ya da yükleme; ilan ve proje) | photos.php, panos.php, videos.php |
| Galeri penceresi (101evler tarzı: mozaik, Video, 360, Konum) | tema inc/helpers-detail.php `ae_gallery_view`, assets/js/detail.js |
| Paketler ve kota | packages.php, admin-packages.php |
| Vitrin: featured, home, cat, urgent, bump; paket kredileri | promos.php (`ec_promo_*`), ana sayfa "Vitrin", aramada kategori vitrini |
| Siparişler: havale (dekont, `uploads/ec-ozel`) ve kart (NestPay/Cardplus 3D Pay Hosting, hash ver3) | orders.php; araştırma: docs/odeme-kktc.md |
| Ofis ekibi: davet/kabul/çıkar/ayrıl | team.php; `agents.parent_id`, `team_invite` |
| Ekipte paket paylaşımı: varsayılan kapalı; danışman başına aç/kapa, aylık ilan ve vitrin sınırı; önce kendi paketi | team.php `ec_team_left`, `ec_team_month_usage`; packages.php, promos.php |
| Yönetici ofis profili | members.php `ec_admin_self_profile` |
| Telegram botu ve Claude ile ilan hazırlama | telegram.php, ai-text.php |
| Sosyal medya (Meta) | social.php |
| Kopya ilan denetimi | duplicates.php |
| Hız ve Cloudflare önbelleği temizleme | speed.php, docs/hiz.md |
| PWA (manifest ve service worker `/?ec_pwa=…`; telefonda 15 sn sonra yükleme kutusu) | tema inc/pwa.php, assets/js/main.js |
| Yasal sayfalar TR/EN/RU (`/tr/yasal/…`, `/en/legal/…`, `/ru/pravo/…`); şirket bilgisi `ec_company` | legal.php, legal-texts.php, tema templates/legal.php |
| Çerez onayı (GA4 ve Pixel sadece izinle, `ac_consent` çerezi); GSC ve Bing doğrulama | tracking.php |
| Giriş görseli, şehir kartları ve fotoğraf atfı | `ec_hero_photo`, `ec_city_photos` (REST ayarı); atıf medya açıklamasındaki "Foto: …" satırından |
| Turnstile (kayıt, giriş, mesaj formu) | members.php; **anahtarlar girilmedi** |

## 5. Bekleyen işler

### Kullanıcıda (anahtarlar ve ayarlar)
1. 1.1.5'i kurmak, şirket ve yasal bilgileri doldurmak, yasal metinleri avukata kontrol ettirmek.
2. **Turnstile anahtarları:** tarif verildi (Cloudflare → Turnstile → Add widget → Managed).
3. **Telegram:** BotFather token'ı ve chat id, ardından webhook kurulumu. Claude API anahtarı. Test, kullanıcının telefonundan yapılacak.
4. **Ödeme:** havale için IBAN girilecek. Kart için KKTC bankasından NestPay/Cardplus 3D Pay Hosting bilgileri istenecek (docs/odeme-kktc.md). Gerçek bankayla hiç denenmedi.
5. **Vitrin paketleri:** fiyatlar örnek (5–60 €); kullanıcı belirleyecek.
6. **Diğer anahtarlar ve kodlar:** Meta App ID ve Secret; GA4 ve Search Console kodları.
7. **Sunucu:** 5 dakikalık wp-cron görevi; PHP yükleme sınırı 128M (video için); OPcache; yedekleme; UptimeRobot.
8. Saat dilimi İstanbul; sloganın başındaki boşluk; Sample Page ve örnek yorum silinecek (kullanıcıya söylendi).
9. Canlıya geçerken demo verisi silinecek. **Emlak → Canlıya çıkış** sayfası eksikleri listeler.

### Kod tarafında açık kalanlar ve öneriler
- **hangiev:** gerçek sitede deneme bekleniyor (fotoğraf sayfası ve başarı adresi henüz bilinmiyor).
- Ofis için ekip büyüklüğü sınırı yok; istenirse pakete "en fazla N danışman" eklenir.
- Yasal sayfalar WP sitemap'inde yok; özel sitemap sağlayıcısı eklenebilir.
- Chrome Web Store yayını; ileride Next.js + Supabase geçişi (docs/veri-modeli.md).
- Kullanıcı kendi şehir ve giriş fotoğraflarını yüklerse atıf satırı kendiliğinden kalkar.

### Bilerek yapılmayanlar
- Gerçek emlak fotoğrafları (telif) ve yapay zekâ ile "gerçek yer" görseli.
- Facebook gruplarına paylaşım.
- iyzico, PayTR ve Stripe: KKTC şirketini kabul etmiyorlar.

## 6. Belgeler

| Belge | İçerik |
|---|---|
| `docs/kurulum.md` | Kurulum; en üstte sürüm notları (1.0.1 → 1.1.5) |
| `docs/api.md` | REST API (vitrin, sipariş, ekip ve video uçları dâhil) |
| `docs/hiz.md` | Hız ve Cloudflare önbellek kuralı |
| `docs/odeme-kktc.md` | KKTC ödeme seçenekleri raporu (kaynaklı) |
| `docs/sosyal-medya-kurulum.md`, `sosyal-medya-rehberi.html` | Sosyal medya kurulumu |
| `docs/neden-biz.html` ve `.pdf` | Emlakçı rehberi. Yayımlanmış hali: https://claude.ai/artifact/YL2sUFCN2h12Nt6Te49o2d. Paket fiyatları sabit yazılı; vitrin paketleri ve ekip özelliği henüz rehberde yok, güncellenebilir. |
| `docs/marka/` | Logo PNG ve WebP, `adacasa-mark.svg` |

## 25.11 Telegram 0.5 (adacasa-core 1.2.13)
- Mevcut ilan düzenleme: `/ilanlarim` (her ilana ✏️ düğmesi, `el:ID`) ya da `/duzenle 123`. Taslak satırı `data.existing=1` ile açılır; doğal dille düzeltme `ec_tg_correct` (güncel ilan `ec_tg_listing_ai()` ile yapay zekâya verilir), fotoğraf gönderme = ekleme, 📷 menü (`ec_tg_photo_menu`: sil `phd`, kapak `phc`), 🏷 Satıldı/Kiralandı (`sold`), 🗑 İlanı kaldır (onaylı, `status=passive`, sitedeki silme ile aynı), ▶️ Yayınla (`repub`), ✅ Bitti (`done`). İptal mevcut ilanı silmez. Yalnızca ilan sahibi düzenleyebilir (yönetici sohbeti dahil; başkasının ilanı için site paneli).
- Yönetici Telegram sohbeti (8755949901) AdaCasa yönetici profiline (agent 9) bağlandı.
- Demo ilan #10063 (Alsancak 3+1 villa, Telegram'dan) source=demo yapıldı; 7 fotoğraf (6 Cloudflare FLUX.2 + kullanıcının 1 fotoğrafı). Yanlışlıkla oluşan kopya #10064 pasif.

## 25.11 Ofis portföyü (adacasa-core 1.3.0, db 12; tema 1.2.1)
- Kullanıcı kararı: Telegram üyelikleri bireysel kalır. Danışman ofisten ayrılır/çıkarılır (başka ofise geçiş de önce ayrılma gerektirir) → ekipteyken açtığı ilanlar (`listings.office_id`) taslağa alınır ve kilitlenir (`hold_office_id`, `hold_prev_status`). Danışman kilitli ilanı panelden, REST'ten (423 `ec_locked`) ve Telegram'dan değiştiremez. Ofis öncesi ilanlar etkilenmez.
- Ofis site yönetimine başvurur → WP Admin → Emlak → **Portföy aktarımı** (`includes/admin-transfer.php`): seçili ilanları ofis hesabına ya da ofisin şu anki ekibinden birine aktar (önceki durum geri gelir, office_id korunur) veya "Danışmana bırak" (kilit ve ofis bağı kalkar, taslak). E-postalar: danışman, ofis, yönetici (admin_email), alıcı.
- Test: `tests/portfolio-test.php` 21/21 (yerel ve canlı). team-test'teki "sınırla kalan kredi 1" ve backend-test'teki 5 hata değişiklikten önce de vardı (yerel veri bayat).
- 1.3.1 / tema 1.2.2: ofis portföyü kuralı Kullanım Şartları Bölüm 2'ye (TR/EN/RU "Ofis portföyü" maddesi), ekip davet kutusuna (`team_invited`), davet e-postası ve Telegram davet mesajına, SSS "Emlakçılar" bölümüne ("Ofisten ayrılırsam ilanlarıma ne olur?") eklendi.

## Satın alma rehberi (eklenti 1.11.x, tema 1.9.0 — 29.11.2026)
- Adresler: `/tr/satin-alma-rehberi/`, `/en/buying-guide/`, `/ru/gid-pokupatelya/`, `/de/kaufratgeber/`, `/ar/dalil-alshira/` (bölüm anahtarı `guide`).
- İçerik `themes/adacasa-theme/inc/guide.php` (5 dil, özgün metin; 101evler metni KULLANILMADI), şablon `templates/guide.php`.
- Oranlar elle yazılmaz: `ec_cost_rules()` (costs.php) okunur; indirim döneminde "şu an" + "05.01.2027 sonrası" iki tablo. 5 Ocak 2027'de oranlar ve rehber kontrol edilmeli.
- Yabancı sınırları: 11.05.2026 yasa gücünde kararname (haberler). Arazi çevirici: 1 dönüm = 4 evlek = 14.400 ayak kare ≈ 1.338 m².
- Alt bilgi "Kurumsal" sütununda bağlantı, site haritasında, ilan maliyet kutusunda "📘 Satın Alma Rehberi →".
- 1.11.1: çerez çubuğuna DE ve AR metinleri eklendi (önceden Türkçe görünüyordu).

## Kiralık koşulları ve taşınma maliyeti (eklenti 1.12.0, tema 1.10.0, eklenti-uzantı 0.6.1 — 29.11.2026)
- Yeni sütunlar (DB 17): `rent_term` (1/6/12 ay peşin), `deposit_months` (0–3 kira), `commission` (none/half/one/fixed), `commission_amount` (ilan para biriminde). Tanımlar `ec_rent_terms()`, `ec_deposit_options()`, `ec_commission_options()`; hesap `ec_movein_cost()` (data.php).
- Kural: kiralıkta ödeme dönemi zorunlu (oluştururken taslak hariç; güncellemede form kaydı ya da taslak/ret → yayın). Eski ilanların teyit/yeniden yayını engellenmez. Satılığa/günlüğe çevrilince alanlar temizlenir. Demo kiralıklara gerçekçi değer verildi.
- Panel formu: "Kira koşulları" kutusu (zorunlu dönem + depozito; komisyon yalnız ofis/danışman/inşaat, mülk sahibinde yok). İlan sayfası: "Taşınma maliyeti" bölümü (#tasinma), ana para + TL.
- Telegram: yapay zekâ şeması 0/-1/'' ile "belirtilmemiş" (boş bırakılabilir alan sınırı 16), yayında dönem yoksa bot sorar; önizlemede ödeme/depozito/komisyon. Yönetici "Yeni ilan" formunda alanlar var. 101evler aktarımı: dönem → `#payinterval`.
- Test: yerelde 14/14 (scratchpad rent-test.php).
- 1.13.0 (tema 1.11.0, uzantı 0.6.2): aidat — `fee_type` (none/included/amount), `fee_amount` (aylık, ilan para biriminde); DB 18. Formda zorunlu seçim. İlan sayfasında "Aylık giderler" (kira + aidat = aylık toplam); taşınma toplamına katılmaz. `ec_fee_gbp()`. Telegram ve yönetici formu destekler; 101evler aktarımında `#siteFee` + `#siteFeeCurrency`. Test 19/19.
- 1.14.0 (tema 1.12.0): aidat satılıkta da (satılıkta "kiraya dahil" yok, günlükte aidat yok); DB 19 demo satılık konutlara aidat. İlan sayfasında "Satış bilgileri"nde "Aidat £X / ay". Test 25/25.
- 1.15.0 (tema 1.13.0): günlük kiralıkta `min_nights` (1/3/5/7; 101evler seçenekleriyle aynı), DB 20; formda zorunlu, oluşturma/ilk yayında zorunlu; ilan sayfasında "Minimum konaklama" + en kısa konaklama tutarı (ana para + TL). Telegram/yönetici formu destekli. Test 32/32.
- 30.11: 62 demo ilanın koordinatları denizde/yanlış bölgedeydi (şehir merkezine rastgele). Nominatim ile bölge merkezleri bulunup karada doğrulanmış noktalara taşındı (yalnız source=demo). Betikler: scratchpad/geo (kalıcı değil).
- Bekleyen (kullanıcı "tamam" diyene kadar): 101evler kiralık/günlük eşleştirmesi. Taslak yama: scratchpad/kiralik-eslestirme.patch (pricefreq önce, payinterval ≤ pricefreq kuralı; aylıkta minimum süre kullanıcıya; günlükte min_nights → Günlük/3 Günlük/5 Günlük/Haftalık).
- 1.16.0 (tema 1.14.0): arsa — `zoning_ratio` (imar %), `floor_permit` (kat izni), yeni özellik grubu `land` (yol, elektrik_altyapi, su_altyapi, su_kuyusu, kat_karsiligi; formda yalnız arsada görünür); arsa günlük kiralık olamaz. Ticari türlere `depo`, `devren` eklendi. DB 21. Telegram/yönetici formu destekli. Test 39/39.
- 101evler eşleştirme notları (kullanıcı "tamam" diyene kadar bekliyor): arsa satılık/kiralık formu aynı (Kat Karşılığı select, Fiyat Durumu=Toplam, İmar Oranı, Kat İzni, özellikler Su Kuyusu/Elektrik Altyapısı/Yol/Su Altyapısı); ticari türleri Dükkan/Hotel/İş Yeri/Depo/Devren Satılık İşyeri/Ofis (otel→"Hotel"!); ticari kiralıkta Aidat+min süre+ödeme aralığı, Takasa Açık yok; ticari günlük için ayrı eşleştirme yapılmayacak (kullanıcı kararı: gerek yok).
- 30.11 İlan Aktarıcı 0.7.0 + adacasa-core 1.16.1: 101evler tüm formları gerçek döküme göre (tests/101evler/101evler-formlar.json, yerel Claude oturumu + Claude in Chrome ile toplandı). Kiralık: pricefreq (min süre) önce, payinterval ≤ pricefreq; aylıkta min süre kullanıcıya (otomatik ilerleme durur). Günlük: pricefreq = Günlük/3 Günlük/5 Günlük/Haftalık, payinterval boş. Arsa: flat_for_land, development_rate, floor_permission, #m2, road/electrical_infrastructure/water_infrastructure/su_kuyusu. Ticari: Hotel/Depo/Devren Satılık İşyeri. in_residence (site_icinde). Test: tests/101evler/gen.py (formları üretir) + run.js (6 durum: konut R/D, arsa S, ticari R/S, konut R aylık) — hepsi geçti.
- 07.12 AdaCasa sesli arama (adacasa-core 1.35.0 `includes/voice-search.php`, tema 1.26.0, canlı): akıllı arama kutusunda 🎤 (`.aimic`, yalnız MediaRecorder + güvenli bağlamda görünür). Tarayıcı kaydı (webm/opus ya da Safari mp4) ham gövde olarak `POST /api/v1/voice-search?lang=xx` → Cloudflare Whisper (`ec_cloudflare`, dil ipucu) → `ec_ai_search` → `ec_listing_search` (price_asc, 1 sonuç) → `{text, filters, url, total, say}`. Ses saklanmaz; 2 MB sınır; IP başına saatte 20 (`voice`). 1,6 sn sessizlikte ya da 15 sn'de kayıt kendiliğinden durur. Kısa cevap (`ec_voice_answer`, 5 dil; 0 sonuçta talep önerisi) yalnız sesli aramada tarayıcının speechSynthesis'iyle okunur, bitince sonuç sayfasına gidilir. Son Whisper hatası `ec_voice_last_error`. Gizlilik metnine 5 dilde "Sesli arama" maddesi + Cloudflare Workers AI işleyici satırı eklendi (son güncelleme tarihi değiştirilmedi). Test: scratchpad ses-test.js (Chromium sahte mikrofon, Cloudflare aura-2-en ile üretilmiş İngilizce ses).
- 09.12 Feriha randevuları (kullanıcı): 10 Aralık listesindeki aynı saatte ikili randevular, aynı kişiye iki randevu ve 15:30 saat dışı randevu Feriha'nın bilgisi dahilinde; dokunma, sorma. Başka günlerde yeni bir tutarsızlık görülürse kullanıcıya sor.

- 10.12 Facebook ile giriş/kayıt GEÇİCİ KAPALI (adacasa-core 1.45.1, seçenek `ec_sl_fb_kapali`=1; Ayarlar > AdaCasa Sosyal Giriş'te kutu). Neden: Meta uygulaması (Uygulama ID 1809143297057473) geliştirme modunda, izinler "Teste hazır"; kullanıcı yayın onayını bekliyor. Canlı olunca kutuyu kaldır (ya da seçeneği 0 yap). Google girişi açık.

- 11.12 GSC: TAKBİS yazısı (266) 7 günde 14 tıklama/273 gösterim, sıra 7,5 (sorgular webtapukayit.tapu.gov.ct.tr, takbis kktc); site günlük gösterim ~190 → ~300, tıklama 6–7/gün (9–10.12). Kullanıcı: "böyle içerikler". TR yazı görevi (trig_01FkKdijSnPwgi3ap5gKAsqQ) Bölüm 1a: her gün önce son 14 günde resmî gelişme kontrolü; Salı/Cuma/Pazar resmî işlem rehberi (1. tapu kaydı sorgulama/webtapu, 2. tapu devri, 3. yabancı mülk edinme, 4. sözleşme yatırma, 5. ipotekli ev, 6. kat mülkiyeti, 7. tamamlama belgesi, 8. elektrik/su aboneliği, 9. emlak vergisi, 10. avukat); Çarşamba/Cumartesi 1c listesi. Kartvizit: docs/pazarlama/kartvizit/. Kullanıcı kuralı: kararlarda önce "ben olsaydım" (karşı tarafın yerine geç).
- 11.12 yabancı dil yazı görevi (trig_01Lm3H7m8WkghsRDCmki3YrX) Bölüm 1a: k=floor((gün-06.12)/4); k çift → resmî işlem rehberi (TAKBİS/tapu sorgulama, satın alma izni, sözleşme yatırma, tapu devri, ipotek/şerh, ayrı tapu, tamamlama belgesi, elektrik/su, vergiler, avukat), k tek → 1c listesi; 1a-0 güncel resmî gelişme her gün. İlk resmî işlem yazıları 14.12 EN, 15 RU, 16 DE, 17 AR.

## 11.12 TAKBİS aksaması (AdaCasa blog)
- 3 Aralık TAKBİS geçişinden beri tapu işlemleri aksıyor (KTEB ~8 gün; Barolar ve KTEB eski sisteme dönüş istiyor; İçişleri: geçiş süreci, Web Tapu kaydı zorunlu). Kaynaklar: kibristurk.com 11.12, haberkibris.com 10.12, kibrisgercek.com 10.12.
- Yeni yazı 303 https://adacasa.com/kktc-tapu-islemleri-aksarken/ (kategori 6, kapak 304?, iç görsel; ~900 kelime, siyasi isim ve doğrulanmamış rakam yok, "Son kontrol: 11 Aralık 2026"). Kaynak metin scratchpad tapu-aksama/.
- 266 (dijital tapu TAKBİS) ilk paragraftan sonra "Güncel durum (11 Aralık 2026)" kutusu → 303'e bağlantı. Önceki içerik yedeği scratchpad tapu-aksama/p266-yedek.html.
- Sistem düzelince ya da harç indirimi uzatılırsa: 266 kutusunu ve 303'ü güncelle ("Henüz netleşmeyenler", Son kontrol tarihi).
- Bu yüzden 11.12'de TR günlük görev yazı yazmadı (bugün TR yazı var); "tapu kaydı sorgulama" sıradaki Sal/Cum/Paz gününe kaldı.

- 16.12 Emlakçılar İçin sayfasına AdaBook bölümü (#adabook, 5 dil; tema 1.38.5, canlı).
- 16.12 Rakip adları kaldırıldı (kullanıcı kararı: "Airbnb ve Booking ismini kullanma, diğer rezervasyon siteleri"): adacasa-core 1.49.3, tema 1.38.6. Tanıtım/SSS/yasal/paket metinleri, panel etiketleri (kaynak etiketi "Rezervasyon sitesi"/"Diğer takvim", iCal yardım metni genel), örnek iCal adresi, PDF'ler (Rehberi-v20, Agents-Guide-*-v10, CRM-Pro*-v2). Veri anahtarları (source airbnb/booking) kodda aynen duruyor.
- 16.12 AdaBook tanıtım blog yazısı (TR): yazı 365 /adabook-kktc-tatil-evi-online-rezervasyon/ (Kiralama Rehberi, kapak 364 Cloudflare), ~1150 kelime, rakip adı yok.
- 16.12 AdaBook yazısı diğer dillerde, saatte bir zamanlı (WP future, kapak 364): 366 en 02:05 UTC, 367 ru 03:05, 368 de 04:05, 369 ar 05:05; kontrol hatırlatması trig_015BZvuTwB875pXLBNWoeK6J 05:20 UTC. Günlük yazı görevlerine dokunulmadı.
- 16.12 AdaCasa dil grubu (core 1.49.4, tema 1.38.7): yazı metası `ec_post_group` (düzenleyicide 'Yazının dili' kutusunda 'Dil grubu'); aynı gruptaki yayınlanmış yazılar `ec_blog_siblings()` ile birbirine hreflang + dil düğmesi bağlantısı alır. 365–369 = 'adabook'. Grubu olmayan yazılarda dil düğmeleri eskisi gibi o dilin ana sayfasına gider.
- 16.12 dil grupları: 'dijital-tapu' 266/270/274/278/282, 'takbis-kayit' 326/333/334/335/336 (adabook 365–369).

- 17.12 AdaCasa öğrenci kiralık rehberi 5 dilde yayında (grup `ogrenci-kiralik`, kapak medya 380): TR 381 /kktc-ogrenci-kiralik-ev-rehberi/, EN 382, RU 383, DE 384, AR 385 (/{dil}/blog/...). Kaynak docs/seo/ogrenci-kiralik/. Her dil yalnız kendi dilindeki kiralık şehir sayfalarına bağlanır. Aynı gün AdaVira tema 1.3.4: hizmet sayfalarına aranan ifadelere göre başlık/açıklama (inc/seo.php $SEO).
- 17.12 AdaCasa tanıtım e-postaları 1.7.0 (mu-plugin adacasa-tanitim.php): 134 firmaya 01–02.12'de ilk mail gitmişti. Kuyruk 147: 13 yeni firma (docs/emlakci-kazanim/yeni-firmalar-2026-12-17.tsv) ilk mail + 134 hatırlatma, dönüşümlü. Pzt–Cum 07:30 KKTC Telegram listesi, 08:00'den 5 dk arayla 10/gün; ilk gönderim 18.12. Tek tıkla çıkış `?ec_tn_cik=` → ret listesi + Telegram. Kullanıcı: "bir daha yazmam" tonu YOK, kurumsal kapanış. Taslaklar docs/emlakci-kazanim/TANITIM-MAIL-TASLAKLARI.md; Excel'e "Adres türü" ve "Hatırlatma" sütunları, Mail durumu gerçek tarihlerle düzeltildi.

- 17.12 tanıtım maili: bugünkü gönderim 09:40'ta başladı (kullanıcı isteği). TEKCE (@tekce.com) kullanıcı talimatıyla ret listesinde, yerine NCI 10:30. mu-plugin 1.8.0: yöneticinin Telegram'a düz yazı/ses talimatı ("mail", "e-posta", "tanıtım", "gönderim" geçen) yapay zekâyla işleme çevrilir (durdur, başlat, çıkar, ekle, günlük sayı, bugünü atla); yapılamayan `ec_tn_talimat`'a not olur → görev trig_01GkmQcKuTLTVpQquKb6MHej (hafta içi 07:07 KKTC) uygular. adacasa-core 1.49.5: `ec_tga_text_extra` filtresi (yönetici düz yazısı).
- 18.12 tanıtım maili mu-plugin 1.9.0: hafta içi 18:00 KKTC Telegram akşam özeti (gönderilen/gönderilmeyen, o gün listeden çıkanlar, kuyruk) + günün ilk gönderilen mailinin kopyası [Örnek · Firma] konusuyla `ec_tn_ornek_adres` (kullanıcının kendi Gmail adresi, kullanıcı verdi) adresine; gönderim kaydına yazılmaz. 18.12 08:3x ilk mail ve hatırlatma örneği gönderildi.
- 18.12 mu-plugin 1.10.0: ilk mail girişi kullanıcının metniyle ('AdaCasa, Kuzey Kıbrıs için kurduğumuz … yapay zeka destekli … emlak platformu'), 'Dürüst olayım/örnek ilan' paragrafı kaldırıldı (kullanıcı), yerine 'İlk 100 üyemize 1 yıl tüm kullanım ücretsiz … üyeliğini ücretsiz sonlandırabilir' + 'Lütfen rehberlerimize göz atın'; EN ilk mail aynı şekilde. Kullanıcı: örnek mail günde yalnız BİR (akşam).
- 18.12 adacasa-core 1.49.6: yeni yayınlanan gerçek ilan (demo değil) 3 dk sonra 5 dildeki adresiyle IndexNow'a (blog-lang.php `ec_indexnow_listing`). Ortak yapay zekâ görünürlük mu-plugin'i (stetosgop deposu ortak/ai) AdaCasa'da yalnız robots.txt bot izinlerini ekler.

## 18.12 AdaCasa asistan görünürlüğü (adacasa-core 1.51.0, canlı)
- 1.51.0: sohbet penceresinde karşılamanın altında "🔊 Sesli mesajı dinle" (.eca-lis) ve yazma kutusunda 🎤 (.eca-mic): kayıt (en çok 60 sn) → REST POST /assistant/voice?lang= (ham ses gövdesi, ec_voice_transcribe dil algılamalı, IP başına saatte 20, sayaç "ses") → yazı mesaj olarak gönderilir; ses saklanmaz. Claude API ses almadığı için yazıya çevirme Cloudflare Whisper. Canlı deneme 18.12: "Girne'de satılık 2 artı 1 daire arıyorum" → 3 ilan (sayaçta 1 mesaj + 1 ses benim denemem).
- 1.50.4 (kullanıcı metni): sesli mesaj kısa karşılama (~13 sn) "AdaCasa.com'a hoş geldiniz! Merhaba, ben kişisel AdaCasa asistanınız. İsteğinizi bana birkaç kelimeyle özetlerseniz, size yardımcı olmaktan mutlu olurum." 5 dil (ses ?v=3); bitince sohbet açılır. Uzun tanıtım sesleri docs/asistan-tanitim/asistan-tanitim-uzun-*.mp3 + metinler-uzun.json (Reels için). DİKKAT: tek satırlık JS içinde // yorum yazma (1.50.3 bu yüzden 1-2 dk bozuk kaldı).
- 1.50.2 (kullanıcı metni): kart "AdaCasa.com'a hoş geldiniz! / Merhaba, ben AdaCasa Asistan. Size nasıl yardımcı olabilirim?" + düğmeler 🔊 Sesli mesaj, İlan ver (ec_url_section add; üye ise panel), İlan ara (sohbeti açar); her sayfada aynı. Ses ?v=2, karşılamayla başlar ve İlan ver düğmesini anlatır.
- assets/asistan.js+css: oturumda bir kez (6 sn; ilan sayfasında 9 sn) tanıtım kartı "Sohbeti başlat" + "🔊 Tanıtımı dinle" (yalnız tıklanınca çalar, otomatik ses yok); kapatılırsa 3 gün gösterilmez; telefonda çerez seçimi yapılana kadar bekler. Düğmede 3 kez altın halka; telefonda "Asistan" etiketi. İlan sayfasında #iletisim .panel altına "Bu ilan hakkında asistana sorun". Her yerden açma: [data-eca-open data-eca-q] ya da window.ecAsistanAc(q).
- Seslendirme (edge-tts nöral sesler; TR Emel, EN Sonia, RU Dmitry, DE Katja, AR Zariyah): docs/asistan-tanitim/ (metinler.json + mp3), sitede assets/ses/asistan-tanitim-{dil}.mp3. Bu ortamda edge-tts için certifi.where → /root/.ccr/ca-bundle.crt.
- 18.12 durum: asistan 03–04.12 çoğu deneme, 18.12 1 gerçek mesaj; asistan kaynaklı form yok.
- 1.52.0: sesli yanıt (tarayıcının kendi konuşma özelliği `speechSynthesis`, cihazda; başlıkta 🔊 düğmesi, mikrofon kullanılınca kendiliğinden açılır, durum `st.ses`). Arama yanıtında yalnız ilk cümle + "Sonuçları ekranda görebilirsiniz." okunur; yazı tam kalır. Giriş yapmış emlakçı (`ec_asistan_uye()`) sohbetten ilan eklemek isterse Claude `start_listing` aracını çağırır → yanıt `listing` → tarayıcı İlan Asistanı'na (`/me/assistant/message`, X-WP-Nonce) gönderir, 2 sn'de bir durum sorar; bitince "📋 Anladığım ilan: … Onaylıyor musunuz? Eksik ya da yanlış bilgi varsa düzeltmeyi yazmanız ya da söylemeniz yeterli" (`ec_la_t understood/understood2`, `ec_la_anladigim()`), düğmeler ✅ Onaylıyorum / 📷 Fotoğraf ekle / İlan eklemeyi bırak. "Evet/onaylıyorum/yes/да/ja/نعم…" (`ec_la_onay_mi()`) yayınlar. İlan modunda yazı ve ses İlan Asistanı'na gider (`st.ilan`). 1.52.1–1.52.3: özet satır sonları düzeltildi, "🛋 Eşyalı" etiketi, pencere günlük satırlarını içerikle izler (sunucu ⏳ satırını kartla değiştiriyordu), seste "·" virgüle çevrilir. Canlı test (18.12, üye 9, geçici giriş çerezi): arama + sesli özet OK; sohbetten ilan → "Anladığım ilan … Onaylıyor musunuz?" + düğmeler + sesli okuma OK, düzeltme ("fiyat 700") → "Güncel hâli" OK; test taslakları silindi, yayın yapılmadı.

## 0a21 — Ana sayfa giriş görseli (21.12, tema 1.48.2, canlı)
- Kullanıcı kararıyla sade Girne limanı fotoğrafı: Wikimedia "Kyrenia Harbour 2.JPG" (Julian Nyča, CC BY-SA 3.0; atıf `assets/hero-credit.json`).
- Dosyalar `assets/img/hero-{1280,1600,1920,m}-v3.webp` (75/111/149/43 KB; eski v2 152/223/332/120 KB). `inc/helpers.php` v3'e çevrildi.
- Lighthouse ana sayfa: mobil 88 (önce 81), masaüstü 86 (önce 80). Kök yönlendirmesine kullanıcı isteğiyle dokunulmadı.

## 0a24 — Tanıtım öncesi görsel denetim (21.12, tema 1.50.1–1.50.5, adacasa-core 1.64.1, canlı)
- Denetim aracı (scratchpad `denetim.js`): 32 genel sayfa + 19 panel ekranı, 360/390/768/1366/1536 genişlik; yatay taşma, ezilen/kesilen yazı, bozuk görsel, üst üste binen düğme, JS hatası.
- 1.50.1 panel ilan listesinde düğmeler bilginin altında; 1.50.2 Panelim sekmeleri geniş ekranda alt satıra geçer, telefonda seçili sekme ortalanır; kayan menülere kenar soluklaştırma (`main.js` SCR, `.more-r/.more-l`).
- 1.50.3 telefonda formun alt çubuğu (Taslak/Yayınla) yan yana; tablette başlık (sosyal simgeler ≤1100px gizli, "İlan Ver" tek satır); ana sayfa arama sekmeleri 360px'e sığar; günlük kiralık süzgecinde tarih kutuları taşmıyor.
- 1.50.4 proje "yakınında" mesafeleri tek satır; kayıt sayfası kontenjan satırı normal yazı tipinde.
- 1.50.5 `html{font-variant-numeric:lining-nums}` (Cormorant eski stil "1" → "ı" gibi görünüyordu; tüm fiyat/sayılar düz); "Kayıt Ol" → "Kayıt olun"; ofis sayfası düğmeleri tek satır.
- adacasa-core 1.64.1: telefonda (≤560px) ana sayfa ilk ekranında Asistan düğmesi gizli, 160px kaydırınca görünür (RU'da "Найти" düğmesini örtüyordu).
- Bilinen kabul edilenler: tam sayfa ekran görüntüsündeki sabit Asistan/çubuk çakışmaları, kasıtlı yatay kaydırmalı alanlar (tablo, kurucu üyeler), ilan başlıkları üye verisi (dokunulmadı).

- 21.12 (kullanıcı onayı) adacasa-core 1.64.2: `ec_autotr_fill($id, true)` / `ec_autotr_missing($id, true)` örnek ve Deneme ilanlarında da çalışır (otomatik akış hâlâ atlar). 63 örnek ilan (10001–10063) + 3 Deneme ilanı (10074–10076) için yalnız eksik DE/AR metinleri eklendi; mevcut TR/EN/RU dokunulmadı. Yayında eksik dilli ilan: 0.

- 21.12 (kullanıcı isteği) örnek ilanların RU/AR metinlerinde Latin kalan semt adları yerel yazıya çevrildi (RU: Сакарья, Ортакёй… ; "район Merkez" → "центр города"; AR: Merkez → المركز, غيميكوناغي). 62 ilan / 71 metin, yalnız title/description (slug değişmedi). Gerçek ilanlar 10073/10078 ve "Türk Koçan", "GBP" gibi terimler olduğu gibi.

## 0a23 — Form sırası + bölge listesi (21.12, tema 1.50.0, canlı)
- İlan formu sırası: Temel bilgiler → Başlık/açıklama → Fotoğraf/video/360° → Konum → Özellikler → Vitrin (kullanıcı isteği).
- Bölge alanı datalist yerine `select` (şehre göre) + "Diğer (kendim yazayım)" (`__x`) → `district_x` metin kutusu; `distVal()` kaydeder, listede olmayan kayıtlı değer "Diğer"e düşer. Proje formunda da aynı. Formdaki kutular biraz küçültüldü (padding 8px 11px).

## 0a22 — Tek sayfa formlar (21.12, tema 1.49.1, canlı)
- İlan formu (`templates/parts/listing-form.php`, `panel.js` İLAN SİHİRBAZI): adımlar kaldırıldı; sıra Temel bilgiler → Konum → Fotoğraf/video/360° → Özellikler → Başlık/açıklama → Vitrin (doping) → altta yapışkan "Taslak kaydet / Yayına gönder". Önizleme adımı yok.
- Sunucu taslak için fiyat+şehir+başlık ister: bunlar yokken seçilen fotoğraf/360°/video ekranda bekletilir (`qPhotos/qPanos/qVideo`, #qnote), kayıtta yüklenir. Yayınla: kuyruk varsa önce taslak + yükleme, sonra yayın (sosyal paylaşım fotoğrafsız gitmesin).
- Vitrin: `ec_promo_credits` kredisi olan türler seçilebilir; yayın `published` dönerse `POST listings/{id}/promote` ile uygulanır (pending/MLS'de uygulanmaz). Kredi yoksa "Vitrin / paket satın al" bağlantısı.
- Mod alanları: tapu/parsel/takas/KDV/trafo/ödeme planı yalnız satılık; kira koşulları yalnız kiralık; min. gece yalnız günlük; arsada oda/banyo/eşya/kat/yıl gizli (`.no-land`).
- Proje formu: medya bölümü üste taşındı, kayıttan önce dosya seçilebilir (`pq` kuyruğu, `flushP`).
- Mülk Yönetimi: yeni mülkte (uzun dönem) kiracı + kira aynı ekranda, tek Kaydet (`leaseForm(..., embed)`, `.pm-newlease`), sonra Ödemeler sekmesi açılır.
- Metinler `inc/i18n-v49.php`, `l_add_opt` (`i18n-pm.php`). AdaBook ayar ekranı zaten tek form.

- 24.12 Bağlantı kazanma planı: `docs/baglanti-plani/AdaCasa-Baglanti-Plani.xlsx` (üretim `uret.py`; takvim, 20 hedef, hazır mesajlar). Ücretli bağlantı YOK; mesajları kullanıcı gönderir. Bulgular: en güçlü sayfa /kktc-dijital-tapu-takbis/ (445 gösterim, ~9. sıra); Havadis başka bir emlak sitesinin açılış haberine normal bağlantı vermiş. Bekleyen: Yenidüzen cevabı → Havadis için farklı metin yazılacak; Search Console Bağlantılar ekran görüntüsü (başlangıç sayısı). 53 pazarlama becerisi `.claude/skills/` altında (KAYNAK.md).

## 0a51. 25.12.2026: ziyaretçi ölçümü düzeltmesi canlıda (AC-003)
Eklenti 1.71.1, tema 1.56.4, DB 39. Telefon/WhatsApp tıklamaları izinle ve numarasız ölçülür; çevrimdışı sayfalar stilli, de/ar çevrimdışı ekranı. Canlı denetim: `wordpress/testler/e2e/25-canli-olcum.js`, `26-canli-cevrimdisi.js`. Eval betiğinde eklenti işlevi gerekiyorsa WP-CLI çağrısına `--no-skip-plugins` ekle.
Sunucu kayıtları site yetkisiyle okunur: `/var/www/vhosts/<alan>/logs/` (error_log, proxy_error_log, access_ssl_log); `system/<alan>/logs` okunmaz.

## 0a52. 25.12.2026: iki PHP uyarısı giderildi (core 1.71.2, canlıda 13:54 UTC)
1) REST ile kısa adlı yeni taslak: WordPress çekirdeği tanımsız id/post_parent okuyordu → `blog-lang.php` rest_pre_insert_post (20) ikisini 0 yapar. 2) Formlardaki `name` alanını WordPress yazı kısa adı sanıyordu → `routing.php` request (20): ec_page sayfalarında yalnız ec_*, rest_route, feed, error kalır. Yeni ec_page adresine WordPress sorgu alanı gerekiyorsa bu listeye ekle. Test `wordpress/testler/uyari-test.php` (9). Yedek dep-yedek/*.20261225135423.

- **26.12 AdaCasa sosyal hesap değişti (kullanıcı kararı "Yerine geçsin"):** ★ Site hesabı artık "AdaCasa Kıbrıs" sayfası 1456469247554978 + @adacasa.emlak 17841409170020715 (social_accounts #2, agent_id 0; Instagram yayınlamadan kapsayıcı denemesi FINISHED). Eski AdaCasa 1457972640734421 / @adacasa.kibris (#1) silinmedi, ataması kaldırıldı. Site bağlantıları güncellendi (yedek seçenek `ec_social_yedek_20261226`). Otomatik paylaşım 26.12 akşamı yeni hesapta AÇILDI (#2 fb_on=1, ig_on=1); eski #1 kapalı. n8n AYARLAR numaralarını kullanıcı değiştirdi; 26.12 19:23 KKTC denemesinde blog yazısı yeni Facebook sayfasına ve @adacasa.emlak hesabına düştü.

- **26.12 tema 1.56.5 (canlı):** Google/Facebook ile kayıtta gelmeyen e-posta/telefon alanı belirgin istenir (`inc/i18n-v57.php`, `register.php` `$need`, 5 dil). Kullanıcının Facebook denemesinde e-posta gelmedi (`fields=id,name,email`, scope doğru); "AdaCasa Giriş" uygulamasında Kullanım durumları > email izni ekli mi kullanıcı bakıyor. Facebook telefon numarası vermez.
- **26.12 core 1.71.3 / tema 1.56.6 (canlı):** Meta `email` iznini onayladı (AdaCasa Giriş: email + public_profile live). Kullanıcının Facebook hesabı izin verdiği hâlde e-posta döndürmüyor (hesap tarafı). Çözüm: Facebook/Google e-posta vermezse kayıt sayfasında "Zaten üye misiniz? Giriş yap ve bağla" → `/giris/?bagla=<jeton>`; şifreyle ya da diğer sağlayıcıyla girişten sonra `ec_sl_link()` hesabı bağlar. Yalnız dönüşü alan tarayıcıda (`ec_slb` imzalı çerez), yöneticilere kapalı. Panelde `?baglandi=` mesajı.

### 01.01.2027 trskinfo.ru'ya yazıldı (kullanıcı komutu)
- bilgi@adacasa.com'dan info@trskinfo.ru adresine Rusça tek e-posta (site sahibi Violetta Ismail; adres sitenin "Реклама и сотрудничество" sayfasından). İçerik: AdaCasa yeni, 5 dilli; Rusça alıcı rehberi + 2 blog yazısı; iki soru: uygun bulursa anması, makale/tanıtım koşulları. "Yanıt vermezseniz tekrar yazmayacağım" cümlesi var → hatırlatma gönderme.
- Kayıt canlıda `ec_dis_yazisma` seçeneğinde. Yanıt bilgi@adacasa.com kutusuna gelir (Claude kutuyu izinsiz okumaz).
- 01.01.2027 zypernscout.de'ye de yazıldı (kullanıcı komutu): Almanca tek e-posta, sitenin iletişim sayfasındaki adrese (Andrea ve Thomas; Yeni Boğaziçi'nde Almanca konuşan emlak ofisi, estate45 yazılımı). İçerik: AdaCasa yeni, 5 dilli; 2 Almanca rehber; ilk 100 ofise 12 ay ücretsiz, taahhüt/kart yok, 30 gün önce bildirim; ilan yalnız onaylarıyla, XML varsa otomatik; profil açarlarsa sitelerinde anmaları rica (şart değil). "Yanıt vermezseniz tekrar yazmam" → hatırlatma gönderme. Kayıt `ec_dis_yazisma`.
- 01.01.2027 infonorthcyprus.com'a kullanıcı KENDİSİ e-posta gönderdi (metni görmedim). Tekrar yazma; yanıtı kullanıcı iletirse değerlendir. Bağlantı için yazılanlar: Cyprus Today, What's On North Cyprus, trskinfo.ru, zypernscout.de, infonorthcyprus.com. Yazılmayanlar: the-northcyprus.com, relokatz.com, kktc.app, sondakikacyprus.com.
- 01.01.2027 infonorthcyprus.com medya kiti geldi (rehber Basic £57/yıl, Standard £115, Premium £208; banner £232–406/ay; 2024'te 21.973 ziyaretçi). Kullanıcı kararı: paketler pahalı, yalnız tek tanıtım/blog yazısı için makul ücret. Kullanıcı onayıyla bilgi@adacasa.com'dan contact@infonorthcyprus.com'a Türkçe yanıt gönderildi (ücret ve koşul soruldu). Yanıt gelince fiyatı değerlendir; harcama kararı kullanıcıda.
- 01.01.2027 the-northcyprus.com (Investra'nın içerik sitesi, dış bağlantılar nofollow, düşük trafik; para verilmez): kullanıcı onayıyla ücretsiz /submit formundan özgün İngilizce yazı gönderildi ("How to Read a Property Listing in North Cyprus: 8 Things to Check Before You Call", metin `docs/dis-yazilar/the-northcyprus-2027-01.md`; gönderim kimliği s-VODq3hUhYZoE; ad + bilgi@adacasa.com, kurum AdaCasa). Formdaki "Website" alanı gizli tuzak alan, boş bırakıldı. Editör yanıtı bilgi@adacasa.com'a gelir. Yayınlanmazsa yazı kendi blogumuzda kullanılabilir; yayınlanırsa aynı metni bizde YAYINLAMA.
- 01.01.2027 relokatz.com incelendi (Rusça taşınma rehberi; tüm dış bağlantılar nofollow, reklam/yazı satmıyor, iletişim yalnız Telegram; rakip bağlantısı /country/nc/rent "ev arama siteleri" listesinde). Kullanıcı kararı: GEÇİLDİ, yazılmayacak; tekrar önerme.
- 01.01.2027 kktc.app incelendi ("Kıbrıs süper uygulaması"; işletme sayfası bağlantıları nofollow, emlak ilanları bölümü boş, Pro 600 TL/yıl, İşletme 1.800 TL/yıl yalnız rozet). Kullanıcı kararı: GEÇİLDİ, sayfa açılmayacak; tekrar önerme. Bakılmayan tek site: sondakikacyprus.com.
- 01.01.2027 sondakikacyprus.com incelendi (KKTC haber sitesi, künye Titan Medya Dijital / İstanbul; tanıtım yazısı satıyor; rakibin Temmuz 2026 yazısındaki bağlantılar dofollow, işaretsiz). Kullanıcı onayıyla bilgi@adacasa.com'dan iletisim@sondakikacyprus.com'a fiyat soruldu (ücret, süresiz mi, yazıyı biz hazırlar mıyız, bağlantı). Öneri: ≤1.000 TL ise tek yazı, bağlantı metni marka adı/düz adres. Harcama kararı kullanıcıda; yanıt bilgi@adacasa.com'a gelir.
- 02.01.2027 Lefkoşa semt rehberleri (kullanıcı komutu; `ec_areas`, yedek `ec_areas_yedek_20270102`): Yenikent, Ortaköy, Köşklüçiftlik TR metnine "… nerede?" bölümü (belediye + komşu semtler, OSM ile doğrulandı; Yenikent = Gönyeli-Alayköy Belediyesi) ve komşu semt SSS'leri; Hamitköy'e "adım adım" + SSS eklendi, yön hatası düzeltildi (kuzeybatı → kuzeydoğu, 5 dilde). Başlıklar değişmedi. Etkiyi 2–3 hafta sonra ölç (yenikent 10,8; ortaköy 12,0; köşklüçiftlik 13,2; hamitköy 18,0). EN/RU/DE/AR metinlerinde adım adım + SSS bölümü yok (yapılmadı).
