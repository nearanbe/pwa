# AdaCasa | AC-002 ve AC-003: test ortamı uygulama raporu (Claude)

- Tarih: 24 Aralık 2026. Dayanak: `AdaCasa-AC-001-ChatGPT-Denetim.md`.
- Durum: **Yerel test ortamında uygulandı ve sınandı. Canlıya alınmadı.** Canlı site hâlâ eklenti 1.69.5 / tema 1.54.2.
- Başlangıç: `f7ce8b3` (kod `f43e0f8` ile aynı). Dal: `claude/jolly-carson-l927uv`.
- Hiçbir ilan silinmedi. `noindex` kuralı kaldırılmadı; yalnız `/tr/kiralik/girne/` için denetimli istisna eklendi.
- Canlı veritabanında yalnız sayım yapan bir okuma sorgusu çalıştırıldı.

## Kullanıcı kararı (24 Aralık 2026, bu rapordan sonra)

Umut'un kararı: **"örnek ilanlar demo ilanlar yayından kalkmasın henüz"** ve **"şu an nasılsa öyle kalsın"**.

| Konu | Karar | Sonucu |
|---|---|---|
| Örnek (demo) ilanlar | Yayında kalır | Silinmez, pasife alınmaz |
| Arama listeleri ve ilan sayıları | Bugünkü gibi kalır | Örnekler gerçek ilanlarla aynı listede durur ve sayıya girer |
| Ana sayfa şehir kartları | Bugünkü gibi kalır | Dokunulmaz |
| AC-002 | **Beklemede, yayınlanmayacak** | Kod dalda hazır durur. Girne pilotu da başlamaz; `/tr/kiralik/girne/` `noindex` kalır |
| AC-003 | Yayın onayı verilmedi | Görünümü değiştirmez; istenirse AC-002'den ayrılıp tek başına yayınlanabilir. Ayırma işi henüz yapılmadı |

Aşağıdaki AC-002 bölümleri test ortamındaki hazır kodu anlatır; canlıdaki durumu ya da yayın planını değil.

| İş | Commit | Sürüm | Kabul testi |
|---|---|---|---|
| AC-002 dizin kuralı, dürüst stok, B+ pilot | `ddf693d` | core 1.70.0, tema 1.55.0 | 64/64 + tarayıcı 19/19 |
| AC-003 ölçüm | `a2ea9cb` | core 1.71.0, tema 1.56.0, veritabanı 38 | tarayıcı 31/31 |

AC-003, AC-002'nin üstüne kuruludur (sürüm numaraları ve `main.js` ortak). AC-002 tek başına yayınlanabilir; AC-003'ü tek başına yayınlamak ayrıca hazırlık ister.

## 1. AC-002

### Ne değişti
| Dosya | Değişiklik |
|---|---|
| `includes/seo.php` | **Tek kural** `ec_seo_search_indexable(tür, şehir, dil)`. Robots, hreflang ve site haritası bunu kullanır. `ec_seo_kesim_sql()` ilanları gerçek / örnek / kopya olarak ayırır. Pilot listesi `ec_seo_pilot` seçeneğinde |
| `includes/listings.php`, `price-index.php` | Aramaya `kesim` süzgeci (gercek, ornek, kopya). Verilmezse eski davranış |
| `templates/search.php` | Sayı, sıralama, sayfalama ve ItemList yalnız gerçek ilanlardan. Örnekler altta ayrı bölümde. Stok yok kutusu. Olmayan sayfa 404. `furnished=0` artık süzgeç sayılır |
| `inc/helpers.php` | hreflang yalnız dizine açık dil eşdeğerlerine basılır; dil düğmeleri etkilenmez |
| `inc/rent-guide.php` | Stok yokken semt adları boş aramaya değil bölge rehberine gider. Yayında olmayan fiyat endeksine bağlantı verilmez. Dayanağı olmayan "ilanların önemli bir kısmı eşyalı" cümlesi çıkarıldı |
| `includes/push.php`, `voice-search.php` | "Yeni ilan" bildirimi ve sesli aramadaki sayı yalnız gerçek ilanlara göre |
| `templates/area.php` | Bölge rehberindeki ilan sayıları gerçek; sıfırsa sayı yerine ok |
| `inc/i18n.php`, `main.css`, `main.js` | Beş dilde metin, görünüm, haritada örnek ilan için gri iğne |

### Kabul testleri (denetimde istenen senaryolar)
| Senaryo | Sonuç |
|---|---|
| 0 gerçek, rehber yok | 200, noindex, haritada yok, sayı 0, örnekler ayrı bölümde: geçti |
| 0 gerçek, onaylı rehber (Girne TR) | Dizine açık, kendi canonical'ı, haritada, "Girne: şu anda doğrulanmış kiralık ilan yok.": geçti |
| Dilde rehber yok (EN/RU/DE/AR) | noindex, hreflang yok, haritada yok: geçti |
| 1 gerçek + örnek ağırlıklı ilk sayfa | Sayı 1, ItemList 1, ana listede yalnız gerçek kart: geçti |
| 1 gerçek ilan eski sıralamada 2. sayfada | Artık ilk sırada; 5 dil açık, hreflang karşılıklı: geçti |
| İlanı yayından kaldır / geri al | Robots ve site haritası birlikte değişti: geçti |
| Süzgeçli adresler (`furnished=0` ve `1` dahil 7 tür) | noindex, hreflang yok: geçti |
| Sayfa 1, 2, son, son+1, 99, süzgeçli boş | 200/200/200/404/404/200; süzgeçli boş + `sayfa=2` 404: geçti |
| Googlebot ile ziyaretçi | Aynı HTML (betikler hariç karşılaştırıldı): geçti |
| Tüm TR tür × şehir sayfaları | Haritada olan = dizine açık olan: geçti |
| Örnek ilan ayrıntısı, endeks eşiği (15) | noindex sürüyor, eşik değişmedi: geçti |
| "Aramayı kaydet" uçtan uca | Kayıt, onay e-postası, onay; örnek ilana bildirim gitmiyor, gerçek ilana gidiyor: geçti |

## 2. AC-003

### Ne değişti
| Dosya | Değişiklik |
|---|---|
| `assets/js/main.js` | Belge genelindeki `tel:`/`wa.me` dinleyicisi kalktı. Yalnız ilan sahibinin düğmeleri (`data-ct`, `#telbtn`) ölçülür |
| `includes/tracking.php` | `ecTrack` izni her olayda yeniden denetler, sahibi ve ekibi atlar, `listing_kind` ekler. İletişim tıklamaları Meta Pixel'e gitmez |
| `includes/stats.php`, `schema.php` | Yeni `telshow` sütunu. Sahip ve yönetici sunucuda da sayılmaz |
| `inc/helpers-detail.php`, `templates/listing.php`, `project.php` | Düğmelere tür ve konum etiketi (side, sticky, mobile_bar, gallery) |
| `templates/panel.php`, `inc/i18n-panel.php` | Panelde "Numaranızı görme" ve "Arama başlatma" ayrı; aylık raporda da ayrı |

GA4 olayları: `phone_reveal`, `phone_call_start`, `whatsapp_start`. Parametreler: `item_id`, `channel`, `source`, `listing_kind` (real / sample / copy).

### Kabul testleri
| Senaryo | Sonuç |
|---|---|
| 1. / 2. telefon tıklaması | Yalnız `phone_reveal` / yalnız `phone_call_start`: geçti |
| İlan sahibinin WhatsApp'ı | Tek olay, bağlantı açılıyor: geçti |
| Alt bilgi WhatsApp'ı, "WhatsApp'ta paylaş" | İletişim sayılmıyor; paylaşım ayrı sayılıyor: geçti |
| İzin yok | Google ve Meta hiç yüklenmiyor. Kendi iç sayacımız yalnız ilan no + olay adı kaydediyor (önceden de böyleydi): geçti |
| İzin sayfadayken geri alınırsa | GA olayı durur: geçti |
| Gerçek / örnek / proje | Doğru etiket: geçti |
| Sahip, yönetici, ekip tarayıcısı | Tarayıcıda ve sunucuda sayılmıyor: geçti |
| Kişisel veri | GA verisinde numara, wa.me adresi, mesaj metni yok: geçti |
| Talep (`generate_lead`) | Form hata verince yok, gidince 1 kez: geçti |

## 3. Gerileme testleri
Son kodla yeniden: fiyat endeksi 19/19, otomatik çeviri 24/24, proje özellikleri 49/49, ilan sayfası ekleri 16/16, ziyaretçi akışı 21/21, AC-002 64/64 ve 19/19.
AC-002 sonrasında, AC-003'ten önce: rezervasyon 63/63, ofisler arası 53/53, parsel 23/23, wa-num 18/18, profil 17/17, asistan 10/10, maliyet 9/9.

## 4. Sınırlar ve bilinen riskler
1. **GA4 otomatik olayı.** Çift sayımı kodda önledik ve taklit bir dinleyiciyle sınadık; gerçek GA4'te denenmedi. Yayından sonra GA4 DebugView'da bakılmalı. En sağlam yol, GA4 veri akışında "Giden tıklamalar" ölçümünü ayrıca kapatmak.
2. **Eski telefon verisi ayrılamaz.** Yayın gününden önceki `tel` sayısı gösterme + aramadır; önce/sonra doğrudan karşılaştırılmamalı.
3. **Örnek bölümü en çok 24 ilan gösterir.** Canlıda şehir sayfalarının hepsi bu sınırın altında. `/tr/satilik/` sayfasında 41 örnekten 24'ü görünür; kalanlar şehir sayfalarında durur.
4. **Şehirsiz ana bölümler** (`/tr/satilik/`, `/tr/kiralik/`, `/tr/gunluk-kiralik/`) bugünkü gibi açık kalır. Günlük kiralıkta gerçek ilan yok; kapatılması ayrı karardır.
5. **Lefke pilotta değil.** Kod hazır, rehber metni bağımsız kontrol bekliyor. Girne ve Lefke rehberindeki yerel bilgiler bu turda dış kaynakla doğrulanmadı.
6. Asistanın ilan aramasındaki toplam sayı hâlâ örnekleri de içerir (örnekler orada işaretli).
7. Kapsam dışı bırakılan P2 işleri: RU/DE/AR emlakçı sayfalarının haritaya eklenmesi, haritadaki çift `/tr/`.
8. Lighthouse ölçülmedi.

## 5. AC-002 ileride yayınlanırsa ne değişir (24 Aralık stokuna göre)
| Sayfa | Bugün (böyle kalıyor) | AC-002 yayınlanırsa |
|---|---|---|
| Satılık, tümü | 42 ilan | 1 ilan + altta örnekler |
| Satılık Girne | 13 ilan | 1 ilan + altta 12 örnek |
| Kiralık Girne | 5 ilan | "Doğrulanmış kiralık ilan yok" + rehber + 5 örnek |
| Kiralık İskele | 5 ilan | 1 ilan + altta 4 örnek |
| Diğer şehir sayfaları | 1-7 ilan | "Doğrulanmış ilan yok" + örnekler |

**AC-002 yeniden gündeme gelirse çözülecek çelişki:** Ana sayfadaki şehir kartları örnekleri de sayıyor ("13 satılık"). Kullanıcı daha önce "Kartlar kalsın" dediği için dokunulmadı; yayından sonra karta tıklayan kişi 1 ilan görecek.

## 6. Geri alma
- **Yalnız pilotu kapatmak (dosya değişmez):** `wp option update ec_seo_pilot '[]' --format=json`, ardından önbellek temizliği.
- **Tamamı:** Yükleme betiği eski dosyaları web dışına yedekler; 1.69.5 / 1.54.2 dosyaları geri konur ve önbellek temizlenir. `telshow` sütunu kalabilir, eski kod kullanmaz.
- Yükleme sırası: önce eklenti `includes/`, sonra `adacasa-core.php`, sonra tema; en son `functions.php`.

## 7. ChatGPT'den istenen kontrol
Kullanıcı kararı veridir: örnek ilanların kaldırılması ya da listelerin şimdi değiştirilmesi önerilmesin.

1. **Öncelik AC-003:** `a2ea9cb` farkını inceleyin. Özellikle `stopPropagation` ile otomatik GA4 tıklamasını önleme yaklaşımını, izin denetimini ve sahip/yönetici ayrımını değerlendirin.
2. AC-003'ün AC-002'den ayrı yayınlanmasında gördüğünüz risk var mı? Ortak dosyalar: `adacasa-core.php`, `assets/js/main.js`, `functions.php`, `style.css`. Ayrıca `ec_stats_listing_kind()`, AC-002'de `ec_index_real_where()` işlevine eklenen ikinci parametreyi kullanır; ayırırken bu küçük değişiklik de taşınmalıdır.
3. Örnekler listede karışık kalırken, SEO için görünümü değiştirmeyen hangi işler yapılabilir? Yalnız öneri istenir.
4. Acele olmayan: `ddf693d` (AC-002) kod incelemesi ile Girne ve Lefke rehber metinlerinin (`inc/rent-guide.php`) içerik kontrolü.

Testler: `wordpress/testler/ac002-dizin-test.php`, `wordpress/testler/e2e/19-arama-stok.js`, `wordpress/testler/e2e/20-olcum.js`.
