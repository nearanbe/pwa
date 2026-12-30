---
title: "AdaCasa – Haber Kıbrıs İş Birliği: Fizibilite Değerlendirmesi"
date: "30 Aralık 2026"
lang: tr
---

**Kapsam:** Yalnız analiz. Kod, canlı site, Haber Kıbrıs ya da başka bir kurumla ilgili hiçbir işlem yapılmadı. AC-002 beklemede kaldı.

**İşaretler:** **[D]** doğrulandı (sayfa, kod ya da canlı veri okundu). **[T]** tahmin ya da üçüncü taraf verisi. **[?]** bilinmiyor, sorulmalı.

# 1. Yönetici özeti

**Karar: CONDITIONAL GO (şartlı evet).** Fikir doğru ve teknik olarak ucuz. Ancak portalı bugün açmak için ilanımız yok.

1. **Asıl engel ilan sayısı.** AdaCasa'da yayında 68 ilan var; 64'ü örnek ilan. Örnek, deneme ve kopya ilanlar çıkarılınca **2 gerçek ilan** kalıyor (Girne'de 1 satılık, İskele'de 1 kiralık) [D]. Örnek ilan ortak siteye gönderilemeyeceği için "Haber Kıbrıs Emlak" bugün iki ilanla açılırdı.
2. **Haber Kıbrıs'ın Emlak menüsü boş değil.** Menü, tek bir emlak firmasının (Paradise Property Finder) tanıtım sayfasına gidiyor [D]. Bu yer ücretli bir reklam olabilir [?]. "Size ücretsiz portal verelim" teklifi, mevcut bir gelirin yerine geçiyor olabilir.
3. **SEO kazancı dolaylı olur.** Beklenebilecek kazanç yönlendirme trafiği, marka araması ve ofis ikna gücüdür. Anlaşma karşılığı konan bağlantıların sıralama gücü taşıması Google kurallarına aykırıdır; yatırımın gerekçesi bağlantı gücü olmamalı.
4. **En uygun teknik yol küçük bir gömülü modül.** Mevcut ilan vitrini altyapısının büyük bölümü kullanılabilir. İlan ayrıntısı yalnız AdaCasa'da kalmalı.
5. **Önerdiğim sıra:** önce ofis ve ilan, sonra modül, en son portal. Pilot, **en az 5 ofisten 40 dağıtım izinli gerçek ilan** olunca başlasın. Tam portal için eşik 10 ofis ve 150 ilan olsun. Bu eşikler benim değerlendirmemdir, sektör standardı değildir.

# 2. Bağımsız araştırma bulguları

## AdaCasa'nın bugünkü durumu [D]

| Gösterge | Değer | Kaynak |
|---|---|---|
| Yayındaki ilan | 68 (64 örnek) | Canlı veritabanı, 30.12.2026 |
| Gerçek yayındaki ilan | 2 (iki ayrı üye) | `price-index.php` → `ec_index_real_where()` ölçütü |
| Yayındaki proje | 6 | Canlı veritabanı; gerçek/örnek ayrımı bu çalışmada yapılmadı |
| Aktif üye (örnek firmalar hariç) | 7: 3 ofis, 2 danışman, 2 mülk sahibi | Canlı veritabanı; kendi hesaplarımız dahil |
| Google, 1–28 Aralık | 5.428 gösterim, 38 tıklama, ortalama sıra 32,5 | Search Console |
| "adacasa" araması | 54 gösterim, 5 tıklama, ortalama sıra 13 | Search Console |

Kendi adımızla bile ortalama sıramız 13. Bu yüzden marka bilinirliği, bu iş birliğinin gerçekten yardım edebileceği alandır.

## Haber Kıbrıs [D]

- Sayfalar `.php` ve `.htm` adresli. WordPress izi yok; büyük olasılıkla özel yazılım. Alt bilgide "Digihaber Portal Services Ltd." yazıyor. Site Cloudflare arkasında.
- Emlak menüsü [adcat.htm](https://haberkibris.com/adcat.htm) adresine, oradan `adcat.php` sayfasına yönleniyor. Sayfada ilan araması yok. Paradise Property Finder'ın tanıtımı ve `utm_source=haber-kibris` etiketli bağlantıları var. Bu etiket, düzenli bir reklam ya da ortaklık olduğunu düşündürüyor.
- Oteller menüsü (`adcat2.htm`) de benzer biçimde tek bir tur firmasının tanıtım sayfası. Yani site, menü yerlerini firmalara ayırma modelini zaten kullanıyor.
- Ana sayfada eczane bilgisi [eczaneler.gen.tr](https://www.eczaneler.gen.tr/iframe.php?lokasyon=82) çerçevesiyle (iframe) geliyor. Dış içerik gömmeye teknik olarak alışıklar.
- Künyede ayrı bir reklam sorumlusu ve reklam hattı var. Teklifin muhatabı yalnız editör değil, reklam bölümüdür.

## Rakiplerin medya ilişkileri

| Rakip | Bulgu | Güven |
|---|---|---|
| 101evler | [8 Eylül 2016 Kıbrıs Postası anlaşması](https://www.kibrispostasi.com/c139-KURUMSAL_HABERLER/n200046-kibris-postasi-ve-101evlerden-buyuk-isbirligi) gerçek; "haber ve içeriklerini paylaşacaklar" deniyor | [D] |
| 101evler | Anlaşmadaki `/emlak` adresi bugün Kıbrıs Postası ana sayfasına yönleniyor. Ana sayfada ve [emlak bölümünde](https://www.kibrispostasi.com/c92-KKTC_EMLAK) 101evler adı geçmiyor; bölümdeki haberler 2017 dönemine ait | [D] |
| 101evler | Entegrasyon büyük olasılıkla bitmiş | [T] |
| 101evler | Fiyat verisi Haber Kıbrıs'ta kaynak gösteriliyor: [Nisan 2026](https://haberkibris.com/kktcde-ev-fiyatlari-dusuyor-alim-gucu-yetmiyor-1147-2026-04-27.html), [Temmuz 2026](https://haberkibris.com/ev-kiralarindaki-hizli-artis-devam-ediyor-1135-2026-07-06.html) | [D] |
| HangiEv | Kıbrıs Postası'nda [reklam yazısı](https://www.kibrispostasi.com/c93-ADVERTORIAL/n451394-hangievcomdan-bir-yenilik-daha) var; o tarihte 118 firma bildirmiş. İlan entegrasyonu bulunamadı | [D] / bulunamadı |
| İlancik | [Haber3 yazısına göre](https://www.haber3.com/arsiv/kktcde-ev-villa-ve-tatil-evi-aramak-ilancik-nasil-calisiyor-haberi-6271041) aylık endeksini gazetecilere kaynak göstererek ücretsiz açıyor. Haber sitesi entegrasyonu bulunamadı | [T] |

101evler ve HangiEv siteleri otomatik okumayı reddettiği için kendi sayfaları incelenemedi. "Bulunamadı", "yok" demek değildir.

**Çıkarım:** Rakibin haber sitelerindeki gerçek gücü ilan kutusu değil, **her ay haber olan fiyat verisi**. Bizim bunu yapmamız için de önce gerçek ilan gerekir.

## Yurt dışı örneği

Modelin geçmişte karşılığı var: Zoopla 2012'de [Independent ve Evening Standard'ın emlak bölümlerini](https://techcrunch.com/2012/06/15/in-uk-online-property-landgrab-zoopla-signs-to-power-listings-for-lebedevs-independent-evening-standard/) işletmeye başladı. Fark önemli: Zoopla masaya büyük bir ilan envanteriyle oturdu.

# 3. Codex'in doğru ve yanlış değerlendirmeleri

| Codex'in görüşü | Sonucum |
|---|---|
| Haber Kıbrıs'ta PHP izleri var | **Doğru** |
| WordPress mi, özel yazılım mı belirsiz | **Netleşti:** WordPress izi yok, özel yazılım olası |
| Emlak ana menüde; masaüstü ve mobil adresleri | **Doğru.** İki adres de aynı `adcat.php` sayfasına çıkıyor |
| Aktif ilan sistemi doğrulanamadı | **Doğru ama eksik:** Sayfa tek bir emlak firmasına ayrılmış. Ticari açıdan en önemli bulgu bu |
| Eczane iframe'i, dış içerik kullanımı | **Doğru** |
| 2016 anlaşmasının sürdüğüne dair kanıt yok | **Doğru.** `/emlak` adresinin ana sayfaya yönlenmesi bunu güçlendiriyor |
| 101evler endeksi haberlerde kaynak | **Doğru;** iki ayrı 2026 haberinde gördüm |
| Beş site TE Bilişim kullanıyor | **Doğru:** Gündem Kıbrıs, Kıbrıs Manşet, Halkın Sesi, Kıbrıs Genç TV ve Bağımsız'da TE Bilişim izi var |
| "Doğal bağlantılar" iş birliğinin parçası olsun | **Düzeltilmeli:** Anlaşmayla istenen bağlantı doğal sayılmaz; `sponsored` ya da `nofollow` olmalı |
| Gerçek ilanlarla beslenen tam portal | **Bugün uygulanamaz:** 2 gerçek ilan var |
| Karşılıklı ücretsiz, münhasır olmayan 90 günlük pilot | **Doğru çerçeve;** ama başlangıcı tarihe değil ilan eşiğine bağlanmalı |
| Fiyat endeksi sonraki aşamada | **Doğru.** Endeks zaten en az 15 gerçek satılık konut olmadan açılmıyor |

# 4. Teknik fizibilite

## Yöntemlerin karşılaştırması

"Bizim iş" sütunu test dahil benim çalışma süremdir. Karşı tarafın ve onayların süresi ayrıdır.

| Yöntem | Bizim iş | Haber sitesinin işi | SEO etkisi | Hız ve güvenlik | Uygunluk |
|---|---|---|---|---|---|
| **iframe** | ~1 saat | Tek satır kod | Nötr; kopya riski düşük | İzole, güvenli; yükseklik sabit kalabilir | İyi |
| **JS modül + iframe** (mevcut `vitrin.js`) | 1–2 saat | İki satır kod | Nötr | Tembel yükleme ve otomatik yükseklik hazır; karşı sitede bizim betiğimiz çalışır | **En iyi başlangıç** |
| REST API + JSON | 2–3 saat | Yüksek; kendi yazılımcıları kodlar | Kartlar indekslenirse kopya riski | Hızlı; anahtar ve hız sınırı şart | 2. aşama |
| RSS/XML | ~1 saat | Orta | Tam metin verilirse kopya | Hafif; silme ve fiyat gecikir | Zayıf |
| Sunucu tarafı HTML parçası | 2–3 saat | Orta; PHP ile çekip önbelleğe alırlar | Taranabilir; editör katkısı ve `sponsored` şart | En hızlı görünüm | **2. aşama için en iyi** |
| WordPress eklentisi | 3–4 saat | Düşük | HTML parçasıyla aynı | Her sitede sürüm bakımı | Yalnız Havadis, Kıbrıs Gazetesi gibi siteler |
| White-label portal | 1–2 gün | Orta | Google'ın site itibarı kuralında en riskli alan | Bakımı ağır | Şimdi hayır |
| Alt alan adı (emlak.haberkibris.com) | 3–5 saat | DNS kaydı | Kopya site riski | Sertifika ve çerez ayrımı gerekir | Sonra |
| Ters vekil (`/emlak/` bizden) | 4–6 saat | Yüksek | Ana siteye en çok karışan, en riskli model | Bizdeki arıza onların adresinde görünür | Önermem |

Gecikme: iframe'de mevcut önbellek 10 dakikadır. API ve HTML parçasında önbelleği karşı taraf tuttuğu için sözleşmeye üst sınır yazılmalı.

## Kullanılabilecek mevcut parçalar [D]

Yollar `wordpress/wp-content/plugins/adacasa-core/` altındadır.

| Dosya | Hazır olan | Eksik olan |
|---|---|---|
| `includes/widget.php` | 5 dilli kartlar, `noindex`, 10 dk önbellek, UTM etiketleri | Tek ofise bağlı. **Örnek ilanı elemiyor.** Şehir süzgeci, ortak kimliği ve izin denetimi yok. Her site gömebiliyor (`frame-ancestors *`) |
| `assets/vitrin.js` | Tembel yükleme, otomatik yükseklik, her yazılımda çalışma | Ortak anahtarı |
| `includes/price-index.php` | Gerçek ilan ölçütü | – |
| `includes/rest.php` | Herkese açık `/api/v1/listings` | Ortağa **verilmemeli:** örnek ilanları, üye telefonunu ve WhatsApp'ını, haritadaki konumu da döndürüyor |
| `includes/listings.php` | Tür, şehir, fiyat, oda süzgeçleri | "Dağıtım izni var" süzgeci |
| `includes/stats.php` | Görüntüleme, WhatsApp, telefon sayımı | Kaynak (ortak) bilgisi yok |
| `includes/tracking.php` | Onaylı GA4 ölçümü | Ortak boyutu |
| `includes/speed.php` | Önbellek süreleri, Cloudflare temizleme | Ortak adreslerinin temizlenmesi |
| `includes/confirm.php` | İlan teyidi ve pasife alma | – |
| `includes/legal-texts.php` (Madde 5) | İçerik lisansı | Ortak haber sitelerinde yayın açıkça yazmıyor |

# 5. Önerilen sistem mimarisi

**Tek kaynak AdaCasa; ortak site yalnız vitrindir.**

1. Ofis, panelde "İlanlarım anlaşmalı haber sitelerinde de yayımlansın" iznini açar. Varsayılan **kapalıdır**; ilan bazında da kapatılabilir.
2. Süzgeç yalnız şunu geçirir: yayında + gerçek + izinli + teyidi geçerli + üyeliği aktif.
3. Ortak modülü ilanları özet kart olarak hazırlar: küçük fotoğraf, fiyat, şehir ve semt, oda, m².
4. Haber sitesindeki kod modülü gösterir. Tıklayan kişi AdaCasa ilan sayfasına gider.

**Yeni yazılacaklar:**

- `includes/partner.php`: ortak kaydı (kod, izinli alan adı, bitiş tarihi, aç/kapat), modül çıktısı, izin süzgeci.
- `assets/ortak.js`: `vitrin.js` temelli yükleyici.
- Üye izni için panel seçeneği ve kayıt alanı. Bu bir veritabanı değişikliğidir.
- Günlük ortak ölçüm tablosu: ortak, gün, olay, sayı. Kişisel veri tutulmaz.
- Yönetim ekranı: ortaklar, sayılar, tek tuşla kapatma.

**Güvenlik kuralları:**

- Modül yalnız ortağın alan adında açılır (`frame-ancestors haberkibris.com`). Gizli anahtar sayfa koduna yazılmaz; çünkü herkes görebilir. Gizli anahtar yalnız sunucudan sunucuya API'de kullanılır.
- Telefon, WhatsApp, e-posta, açık adres ve harita noktası ortağa hiç gönderilmez.
- Silinen, satılan ya da izni kalkan ilan en geç 10 dakikada kaybolur. Fiyat da aynı sürede yenilenir.
- IP başına hız sınırı ve Cloudflare önbelleği kullanılır. AdaCasa yavaşlarsa kutu boş kalır, haber sayfası etkilenmez.
- Fotoğraf hakkı için üyeden açık beyan alınır. Kullanım şartları Madde 5'e "anlaşmalı haber platformları" eklenir; metin değişikliği ve tarih ayrıca onay ister.
- Modül ziyaretçiye çerez bırakmaz. Ölçüm AdaCasa'ya geçince mevcut çerez onayıyla başlar. KVKK metnine kısa bir madde eklenir; hukuki kontrol önerilir.

# 6. SEO fırsatları ve riskleri

## Sorunun cevabı: kendi sıralamamızı nasıl koruruz?

**İlan ayrıntısı yalnız AdaCasa'da kalır; ortakta yalnız özet kart görünür ve kartın içeriği indekse kapalı olur.** Somut kurallar:

1. Ortak sitede ilan ayrıntı sayfası açılmaz, tam açıklama ve foto galerisi verilmez.
2. Modülün kendisi `noindex` kalır. Google, `noindex` içeriğin iframe ile gömülünce indekslenmesine ancak ayrıca [`indexifembedded`](https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag) yazılırsa izin verir; biz yazmayız.
3. Ortağın şehir ve süzgeç sayfaları (`/emlak/girne` gibi) pilotta indekse kapalı olur. Yalnız `/emlak/` ana sayfası, gazetenin kendi editör içeriği varsa açık olabilir.
4. Ortak sayfa başlığı "Haber Kıbrıs Emlak" çizgisinde kalır. "Girne satılık daire" gibi hedeflerimiz ortakta başlık yapılmaz.
5. Anlaşma karşılığı konan bağlantılar `rel="sponsored"` olur; çapa metni "AdaCasa" ya da "İlanı incele" olur.
6. Canonical'a güvenilmez. Google, dağıtılan içerik için canonical'ı önermiyor; [en etkili çözümün ortağın içeriği indekse kapatması](https://developers.google.com/search/docs/crawling-indexing/canonicalization-troubleshooting) olduğunu yazıyor.

## Fırsatlar

| Alan | Beklenti | Açıklama |
|---|---|---|
| Yönlendirme trafiği | Olası; miktarı **ölçülmedi** | Yalnız pilot gösterir |
| Marka araması | Olası, en değerli alan | "adacasa" bugün 28 günde 54 gösterim |
| Bölgesel sayfa keşfi | Zayıf | Sayfalar zaten site haritasında |
| Yeni ilanların keşfi | Zayıf | `sponsored`/iframe bağlantısına güvenilmez; site haritası ve IndexNow esas |
| Doğrudan sıralama artışı | **Beklenmemeli** | Nitelikli bağlantı bu amaçla konmaz |
| Editör haberleri | Orta vadede gerçek kazanç | Gazetecinin kendi isteğiyle verdiği kaynak bağlantısı doğaldır |

## Riskler

- **Site itibarı kuralı.** Google'ın [spam politikası](https://developers.google.com/search/docs/essentials/spam-policies) (sayfa 23.11.2026'da güncellenmiş) üçüncü taraf içeriğe örnek olarak white-label hizmetleri açıkça sayıyor. Üçüncü taraf içerik tek başına ihlal değil; içerik esasen ev sahibi sitenin sıralama gücünden yararlanmak için konmuşsa ihlal. Google'ın "işlem yapma ihtimali düşük" dediği örnek bize yol gösteriyor: ana sayfadan ulaşılan, ticari niteliği açık, yayıncının editör sorumluluğu taşıdığı, seçilip düzenlenmiş ortak bölüm.
- **Avrupa farkı.** [28 Ağustos 2026 güncellemesiyle](https://developers.google.com/search/blog/2026/08/update-site-reputation-policy) elle verilen cezanın etkisi Avrupa Ekonomik Alanı içindeki aramalara uygulanmıyor; dışındakilere uygulanıyor. Türkiye ve İngiltere dışarıdadır. Kuzey Kıbrıs'taki aramaların hangi tarafta sayıldığını doğrulayamadım [?].
- **Bağlantı spam'i.** Aynı politika; mal ya da hizmet karşılığı bağlantıyı, sözleşmeyle zorunlu tutulan niteliksiz bağlantıyı ve sitelere dağıtılan modüllerdeki anahtar kelimeli bağlantıları spam sayıyor. Ücretsiz portal da "hizmet"tir.
- **Haber sitesinin bizi geçmesi.** İndekslenen kopya kategori sayfaları açılırsa gerçek bir risktir. Yukarıdaki 1–4. kurallar bunu önler.
- **Programatik SEO.** 5 şehir × 3 tür × 5 dil otomatik sayfa, ortakta ölçekli içerik kötüye kullanımına benzer. Yapılmamalı.

## Teknik ayrıntılar

- **Schema.org:** İlan işaretlemesi yalnız AdaCasa'da olur. Ortak kendi `/emlak/` sayfasında genel sayfa işaretlemesi kullanır.
- **Site haritası:** Ortak haritasında ilan adresi bulunmaz.
- **Görsel SEO:** Küçük görselin adresi AdaCasa'da kalır; büyük ve filigranlı görsel verilmez.
- **hreflang:** İki site arasında kurulmaz. Pilot yalnız Türkçe olur; kart, AdaCasa'nın Türkçe sayfasına gider.
- **Kart içeriği:** Başlıkta en çok iki satır, fiyat, konum, oda, m². Açıklama metni yok.

# 7. Ticari fırsatlar ve riskler

**Fırsatlar**

- Ofise söylenecek güçlü bir cümle: "Bir kez ilan verin, anlaşmalı haber sitesinde de görünsün." Bu cümle **ancak anlaşma imzalanınca** kullanılmalı.
- Gazetenin ziyaretçisi bizi ilk kez güvendiği bir yerde görür.
- Aynı modül ikinci ortağa çok az ek işle verilir. TE Bilişim kullanan beş site bu açıdan ilginçtir.

**Riskler**

- **Tavuk-yumurta sorunu:** Ofis dağıtım ister, gazete ilan ister. Çözüm: gazeteyle ön mutabakat, ofislerden izinli ilan, sonra yayın.
- **Boş vitrin:** İlk izlenim kötü olursa ikinci şans zor gelir.
- **Mevcut reklamveren:** Emlak sayfasındaki firma ya da ilan veren başka ofisler itiraz edebilir.
- **Gelir gerçeği:** İlk 100 ofis ve ilk 100 danışman 12 ay ücretsiz. Bu yüzden pilotta kazanılan ofis çoğunlukla hemen nakit getirmez. Pilotun başarısı gelirle değil **aktif ofis ve gerçek ilan** ile ölçülmeli.
- **Karşı hamle:** Daha çok ilanı ve hazır fiyat verisi olan bir rakip aynı teklifi kısa sürede yapabilir.

# 8. Haber Kıbrıs açısından teklifin cazibesi

*Kendimi Haber Kıbrıs'ın sahibi ve editörü yerine koyarak:*

| Soru | Cevabım |
|---|---|
| Teklifi kabul eder miyim? | **Bugünkü hâliyle hayır.** 40+ gerçek ilan, çalışan demo ve reklam yerime dokunmama sözüyle: evet, denerim |
| İlan sayısı yeterli mi? | Hayır. İki ilan bir bölüm oluşturmaz |
| Somut kazancım ne? | Güncel bir bölüm, daha uzun kalan okur, sektör içeriği ve emlakçıya satacak yeni reklam alanı. Trafik artışı garanti değil |
| Hangi şartta ücretsiz olur? | Emlak menüsü boşsa ya da modül mevcut reklamın yanına konuyorsa, iş yüküm iki satır kodsa, istediğim an kaldırabiliyorsam |
| Ücret istemek için nedenim? | Menü ve ana sayfa yeri satılabilir reklam alanıdır. Emlak sayfasında zaten bir firma var |
| Gelir paylaşımı? | İlk yıl anlamlı gelir olmayacağı için pilotta yok. Sonra: ortağın getirdiği **ücretli** üyenin ilk yıl ödemesinden %15–20 (öneri) |
| Münhasırlık? | Pilotta karşılıklı yok. Sonra en fazla dar kapsam: "Haber sitesi ana ortağı" unvanı ve 6 aylık öncelik |

**AdaCasa ne zaman para vermeli?** Pilotta vermemeli. Pilot sonunda ölçülmüş ofis kazanımı varsa ve aylık bedel, ortağın getirdiği ücretli üyelerin aylık gelirinin yarısını geçmiyorsa düşünülebilir. Örnek: ayda £100 istenirse en az £200 gelir, yani £39'luk Standart paketten yaklaşık 6 ofis gerekir.

**Pilot karşılıklı ücretsiz ve 90 gün mantıklı mı?** Evet. 30 gün az veri verir, 6 ay gereksiz bağlar. İlan eşiği şarttır.

**Ofis kazanmaya katkısı:** Destekleyici olur, tek başına yetmez. Ofis asıl olarak yüz yüze ziyaret ve kolay ilan girişiyle kazanılır.

# 9. Alternatif haber siteleri karşılaştırması

Arama trafiği sütunu, Ahrefs'in ücretsiz sayfalarından yönlenen [ahrefstop.com](https://ahrefstop.com/websites/haberkibris.com) tahminidir (Aralık 2026) [T]. Doğrudan girişleri ve sosyal medyayı kapsamaz; aydan aya çok oynadığı için yalnız büyüklük fikri verir.

| Site | Altyapı [D] | Arama trafiği [T] | Emlak bölümü [D] | Değerlendirme |
|---|---|---|---|---|
| **Haber Kıbrıs** | Özel yazılım (olası) | ~37 bin/ay | Menüde; tek firmanın tanıtımı | Ticari değeri yüksek; yerin durumu sorulmalı |
| Kıbrıs Postası | Özel yazılım | ~75 bin/ay | Var, içerik eski | En görünür site; geçmişte rakiplerle çalışmış, pahalı olabilir |
| **Yenidüzen** | CM News | ~6,5 bin/ay | Var | **En sıcak ilişki:** [AdaCasa yazısı](https://www.yeniduzen.com/kktcde-sesli-mesajla-bes-dilde-emlak-ilani-adacasa-203232h.htm) yayında; dış çerçeve kullanıyor |
| Kıbrıs Gazetesi | WordPress | Veri yok | Kontrol edilen ana sayfada görünmedi | WordPress sayesinde kolay |
| Gündem Kıbrıs | TE Bilişim | ~10 bin/ay | `/emlak` yok | Ölçekleme adayı |
| Kıbrıs Manşet | TE Bilişim | Veri yok | Var (`/emlak`) | Ölçekleme adayı |
| Halkın Sesi, Bağımsız | TE Bilişim | Veri yok | Ana sayfada görünmedi | Ölçekleme adayı |
| Havadis | WordPress | Veri yok | Var; görünen son haberler 2024 | Teknik olarak kolay |

**Daha doğru bir aday var mı?** Görünürlükte Kıbrıs Postası önde, ama ilk pazarlık için zor. Haber Kıbrıs mantıklı ilk hedef. Emlak yeri doluysa ya da ücret istenirse beklemeden **Yenidüzen'e** geçilmeli.

# 10. MVP

**Kapsamda:**

- Ana sayfa ya da ekonomi bölümü için 4–6 kartlık "Haber Kıbrıs Emlak · AdaCasa altyapısıyla" modülü.
- Tek `/emlak/` sayfasında 24 ilana kadar liste; satılık/kiralık ve şehir seçimi.
- Üye dağıtım izni, gerçek ilan süzgeci, ortak ölçümü, tek tuşla kapatma.
- Ayda iki özgün sektör yazısı: alım masrafları, dijital tapu, kiracı hakları gibi. "Dijital tapu" yazımız Google'da en çok tıklanan sayfamız (28 günde 449 gösterim, 18 tıklama).

**Kapsam dışında:** ayrı ilan sayfaları, çok dil, API, WordPress eklentisi, fiyat endeksi, günlük kiralık (stok oluşunca).

**İlan eşiğini beklemeden verilebilecek bağımsız önerim:** Ev alım masrafı hesaplayıcısının gömülebilir sürümü. Hesap mantığı `includes/costs.php` içinde hazır, ilan stoku gerektirmez ve gazete okuruna hemen yarar. İlişkiyi bununla başlatmak, boş portalla başlatmaktan daha iyidir.

# 11. Demo geliştirme planı

*Yalnız plan; yapılmadı.*

- **Adres:** `adacasa.com/partner-demo/`. Ayrı alt alan adı DNS ve sertifika işi çıkarır, gereksiz.
- **Erişim:** Tahmin edilemeyen süreli bağlantı + `noindex` + önbelleğe alınmama. Bağlantı robots.txt'ye yazılmaz.
- **Ekranlar:** (1) genel bir haber sayfası içinde ana sayfa modülü, (2) kategori sayfası, (3) arama ve süzgeç, (4) telefon görünümü, (5) örnek ölçüm raporu.
- **İlanlar:** Yalnız sahibi izin vermiş gerçek ilanlar. Yetmezse kutular açıkça "ÖRNEK" etiketli olur ve sunumda söylenir.
- **Marka:** Haber Kıbrıs logosu izin alınmadan kullanılmaz. "Ortak Haber Sitesi" yazan nötr bir tasarım hazırlanır; sitenin kopyası yapılmaz.
- **Yer:** Önce yerel test sitesi; canlıya alma ayrı onayla.
- **Süre:** Yaklaşık 1–2 saat çalışma (test ve ekran görüntüleri dahil).
- **Yük:** Birkaç kişilik görüntüleme; ölçülebilir ek yük beklenmez.

# 12. Tahmini iş yükü ve maliyet

| İş | Kim | Süre |
|---|---|---|
| Demo | Claude | ~1–2 saat |
| MVP (izin, süzgeç, modül, ölçüm, yönetim, testler) | Claude | ~3–4 saat |
| Bağımsız denetim | Codex / ChatGPT | Onların takvimi |
| Kodun haber sitesine eklenmesi | Haber sitesinin yazılımcısı | Yarım günden az; araya girme süresi bilinmiyor |
| Kullanım şartı ve KVKK kontrolü | Siz / hukukçu | Belirsiz |
| **5 ofis, 40 izinli ilan** | Siz, ofis ziyaretleri | **Haftalar; projenin asıl süresi bu** |
| Aylık bakım | Claude | Ayda ~1 saat |

**Nakit maliyet:** Mevcut sunucu ve Cloudflare yeterli görünüyor; MVP için yeni ücretli hizmet gerekmiyor. Olası nakit kalemleri hukuki görüş ve pilottan sonra istenebilecek reklam bedelidir. Yoğun trafik altında yük testi yapılmadı; pilot öncesinde yapılmalı.

# 13. 90 günlük pilot planı

**Hazırlık (süresi eşiğe bağlı):** Ofis ziyaretleri → izinli 40 ilan → demo → görüşme → bir sayfalık protokol.

| Dönem | Yapılacak | Karar noktası |
|---|---|---|
| Gün 1–14 | Modül tek yerde açılır; hız, hata ve ölçüm kontrol edilir | Haber sayfası yavaşlarsa durdur |
| Gün 15–45 | `/emlak/` sayfası ve ilk iki yazı; yeni ofislere duyuru | İlan sayısı artıyor mu? |
| Gün 46–75 | Modülün yeri ve başlığı denenir | Tıklama oranı hangi yerde iyi? |
| Gün 76–90 | Ortak rapor | Devam / değiştir / bitir |

## Ölçütler

Hedefler başlangıç önerisidir, tahmin değildir. İlk 14 günün verisiyle yeniden ayarlanmalı.

| Ölçüt | Nasıl ayrılır | Başarı çizgisi (öneri) |
|---|---|---|
| Gerçek ziyaretçi | GA4: `utm_source=haberkibris`, `utm_medium=partner` | 14. günden sonra belirlenir |
| İlan görüntüleme, WhatsApp, telefon | Yeni ortak ölçüm tablosu + GA4 olayları | WhatsApp ve telefon toplamı ≥ 30 |
| Yeni üye / ofis | Kayıtta kaynak bilgisi + "Bizi nereden duydunuz?" | ≥ 5 aktif ofis |
| Yeni gerçek ilan | Gerçek ilan ölçütü | ≥ 60 ek ilan |
| Marka araması | Search Console, "adacasa" içeren aramalar; 28 günlük karşılaştırma | 54 gösterimden belirgin artış |
| Organik trafik | Search Console; ortaktan **ayrı** izlenir | Bilgi amaçlı, pilota mal edilmez |
| Ortağın kullanımı | Modül açık gün sayısı, yayımlanan yazı | ≥ 80 gün, 4+ yazı |
| Maliyet | Harcanan saat ve sunucu ölçümü | Belirgin artış yok |
| Yatırım dönüşü | Harcanan emek ÷ kazanılan aktif ofis | Ofis ziyaretinin maliyetiyle kıyas |

`utm_content` değeri `modul`, `kategori` ve `haber` olur; böylece hangi yerin çalıştığı görülür.

**Ölçüm uyarısı:** GA4 yalnız çerez onayı verenleri sayar, bu yüzden gerçek sayıyı eksik gösterir. Kendi sayacımız toplam için, GA4 davranış için kullanılmalı. WhatsApp tıklaması başlatılmış görüşmedir, satış değildir.

# 14. Haber Kıbrıs'a gönderilecek e-posta önerisi

*Gönderilmedi. Önerim: 40 ilan eşiğine yaklaşınca, demo hazırken gönderin. Köşeli alanları doldurun.*

> **Konu:** Haber Kıbrıs Emlak sayfası için kısa bir öneri
>
> Sayın [Ad Soyad],
>
> Ben AdaCasa'dan [Ad Soyad]. AdaCasa, Kuzey Kıbrıs'taki emlak ilanlarını beş dilde yayımlayan yeni bir yerli platform.
>
> Haber Kıbrıs okurları için, emlak ofislerinin güncel ilanlarını gösteren küçük bir bölüm öneriyorum. Bölüm sizin adınızı taşır, ilanlar otomatik yenilenir, satılan ilan kendiliğinden kalkar. Sizin yapacağınız iş, sayfaya iki satır kod eklemektir.
>
> 90 günlük bir deneme öneriyorum:
>
> - Karşılıklı ücretsiz ve bağlayıcı olmayan bir deneme
> - Mevcut reklam alanlarınıza ve reklamverenlerinize dokunmayan bir yerleşim
> - Her ay iki özgün emlak yazısı; yayın kararı tamamen sizde
> - Ay sonunda ziyaret ve tıklama raporu
> - İstediğiniz an tek satırla kaldırma
>
> Açık olmak isterim: yeni bir platformuz. Bugün [X] ofisten [Y] gerçek ilanla başlıyoruz ve sayı arttıkça bölüm de büyüyecek. Bu nedenle uzun bir anlaşma değil, sonucunu birlikte ölçeceğimiz bir deneme öneriyorum.
>
> Emlak sayfanızda hâlen bir iş ortağınız olduğunu gördüm. Bölümü onu etkilemeyecek biçimde, örneğin ekonomi sayfasında da konumlandırabiliriz.
>
> Hazırladığımız örneği 15 dakikada göstermek isterim. Bu hafta ya da gelecek hafta size uygun bir zaman var mı?
>
> Saygılarımla,
> [Ad Soyad]
> AdaCasa · adacasa.com · bilgi@adacasa.com

# 15. Nihai karar

## CONDITIONAL GO

| Konu | Karar |
|---|---|
| Bugün tam "Haber Kıbrıs Emlak" portalı | **NO-GO:** 2 gerçek ilan |
| Küçük modülle 90 günlük pilot | **Şartlı GO** |
| SEO amacıyla para harcamak | **NO-GO:** doğrudan sıralama kazancı beklenmemeli |
| Demo planı | **GO:** onay verirseniz yapılır |

**Pilotun başlama şartları (hepsi):**

1. En az 5 ofisten, dağıtım izni verilmiş 40 gerçek ilan.
2. Kullanım şartları ve üye izninin hazır olması.
3. Haber Kıbrıs'ın Emlak yerinin durumunu yazılı açıklaması.
4. Bağlantıların `sponsored`, modülün `noindex` olmasının protokole yazılması.
5. Tek tarafın istediği an bitirebilmesi, münhasırlık olmaması.

**Yön değiştirme şartı:** Haber Kıbrıs pilotta ücret isterse ya da Emlak yeri doluysa Yenidüzen'e geçilir. 90 gün sonunda 5 yeni aktif ofis ve 30 iletişim tıklaması yoksa model durdurulur ya da değiştirilir.

**En doğru sonraki adım:** Demo değil, ofis ziyaretleri. Bu projenin de AdaCasa'nın kendi büyümesinin de önündeki aynı engel gerçek ilan sayısıdır.

## Doğrulanamayanlar

- Haber Kıbrıs'ın gerçek ziyaretçi sayısı ve Emlak sayfasındaki firmayla anlaşması.
- 101evler ve HangiEv'in haber siteleriyle bugün süren özel anlaşmaları.
- Modülün yoğun trafikteki yükü.
- Üyelerin ortak sitede yayına izin verme oranı.
