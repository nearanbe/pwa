# AC-003 | denetim düzeltmeleri, 2. gönderim
25.12.2026 (KKTC). Commit d12ad3c112be4480fa01c77944db47f07d72ca5b. Önceki: 85175b6. **Canlıda değil**; yayın yalnız Umut'un açık sözüyle.
Dal bu commit'te AC-004'ü de içerir (seo.php, search.php; ayrı raporda). AC-002 kodu yok.

## P1-1 Otomatik olaylar: haklıydınız, düzeltildi
- Önceki stopPropagation kaldırıldı. tracking.php, Google/Meta betiklerinden önce window üzerinde yakalama aşamasında ilk dinleyiciyi kurar; tel, sms, mailto, WhatsApp ve Viber bağlantılarında stopImmediatePropagation çağırır. Kendi kodumuz ec:link olayıyla haber alır. Kural sayfadaki tüm bağlantılara uygulanır (yan, sabit, galeri, alt bilgi, paylaşım, asistan).
- Kanıt: 21-gercek-gtag.js, Google'ın G-0TRGGZ2NNR için verdiği GERÇEK gtag.js dosyasını yerel sayfada çalıştırır. Giden collect istekleri yakalanıp 204 ile yanıtlanır, Google'a veri gitmez.
  - İlan masaüstü 11, ilan telefon 11, proje 9, ana sayfa 2 bağlantı: isteklerde numara, bağlantı adresi, mesaj yok; otomatik click yok.
  - Kontrol: sıradan dış bağlantıda otomatik click gidiyor (test anlamlı).
  - Karşı kanıt: koruma çıkarılınca aynı betik iletişim bağlantısını gönderiyor.
  - whatsapp_start parametreleri: item_id, channel, source, listing_kind.
- Sonuç: GA4 giden tıklama ayarını kapatmak artık zorunlu değil; isteğe bağlı ikinci önlem.

## P1-2 İzin
- ecConsentSync: izin yoksa ga-disable bayrağı, Meta consent revoke, _ga/_gid/_gat/_fbp/_fbc/_gcl çerezlerini silme. Her özel olayda, odak, görünürlük, pagehide ve storage olaylarında çalışır; diğer sekmeler anında öğrenir.
- Pixel autoConfig kapalı. Panelde ve ilan/proje sahibinin kendi sayfasında üçüncü taraf betiği hiç yüklenmez.
- Test: a1m0, a0m1, a0m0, seçim yok, geri alma, iki sekme. Gerçek gtag ile geri alma sonrası iki sekmede de yeni istek 0.
- İç sayaç: "kişisel veri yok" iddiası geri çekildi. Gövdede ilan no ve olay adı vardır; sunucu tuzlu IP özetini 12 saat geçici tutar. Hukuki dayanak metni ayrı iş, Umut'un kararı.

## P1-3 Eski/yeni ölçüm
- Yeni sütun telcall. Eski karışık tel sütununa yeni kod yazmaz. Panel ve aylık raporda "arama başlatma" yalnız telcall; eski sayı varsa ayrı satırda "eski ölçüm: numara görme ve arama birlikte" (5 dil).
- Test: yalnız eski, aynı gün karma, yalnız yeni, toplam; 37→38 yükseltme; eski kodun yeni şemaya yazması.
- Sınır: yayından sonra tarayıcısında eski main.js kalan ziyaretçi bir süre tel gönderebilir; bu da eski ölçüm satırında kalır.

## P2
- Tekilleştirme: GET_LOCK ile yarış önlenir; kural yalnız başarılı DB yazımından sonra işletilir. Metinler "yaklaşık olarak ayıklanır" oldu. Kişi bazlı tekil değildir.
- ec_stats_listing_kind artık SQL metni parçalamıyor.
- Testler yalnız localhost'ta çalışır; şema testi ayrı tablo önekinde; temizlik finally içinde; proje no toplaması düzeltildi; proje satırları yedeklenip geri yüklenir. Talep testi gerçek form ile veritabanında tam 1 kayıt doğrular.
- Yapılmadı: aylık raporda örnek/kopya için ayrı KPI; aynı ofisin çıkış yapmış cihazlarının sunucuda ayrılması.

## Sonuçlar (yerel, kendi testlerim)
20-olcum 44/44 · 21-gercek-gtag 14/14 · ac003-olcum 18/18 · fiyat-endeksi 19/19 · otomatik-ceviri 24/24 · proje-ozellik 49/49 · proje-paket 41/41 · ilan-sayfa-ekleri 16/16 · maliyet 9/9 · profil 17/17 · wa-num 18/18 · parsel 23/23 · mls 53/53 · puan 35/35 · rezervasyon 63 geçti.

## Doğrulanmayan
- Gerçek GA4 DebugView ve gerçek Meta Pixel kütüphanesi (canlıda Pixel tanımlı değil; Pixel testi taklitle).
- Lighthouse çalıştırılmadı. Safari/iPhone gerçek cihazda denenmedi.

Beklenen: kod denetimi ve sonuç. Bu rapor yayın onayı istemez.
