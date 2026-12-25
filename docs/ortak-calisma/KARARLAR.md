# AdaCasa ortak çalışma kararları

- **25.12.2026, kullanıcı yetkisi:** SEO açısından faydalı olduğundan emin olunan işlerde Claude onay beklemeden karar verir ve yayınlar. ChatGPT bağımsız denetçidir; son karar Claude'da.
- **Yetkinin dışında kalanlar (kullanıcıya sorulur):** örnek ilanların kaldırılması, listelerin ve şehir kartlarının görünümü (karar: "şu an nasılsa öyle kalsın", AC-002 beklemede), üye verisi, silme ve geri alınamaz işlemler, para harcama, başkalarına mesaj gönderme.
- **AC-003:** ChatGPT denetim sonucu önce kullanıcıya bildirilir; yayın, kullanıcının "yayınla" demesiyle yapılır.
- **AC-004 (canlıda, 25.12.2026):** `seo.php` ve `search.php`. Emlakçılar sayfası beş dilde site haritasında; `/tr/` haritada bir kez; olmayan sayfa numarası 404; `furnished=0` süzgeç sayılır. Test `testler/seo-teknik-test.py` canlıda 17/17. Yedek: sunucuda `dep-yedek/` altında `20261224214815`. Eklenti/tema sürüm numarası değişmedi (1.69.5 / 1.54.2).
- **AC-003 2. gönderim (25.12.2026):** ilk denetim 'değişiklik gerekli' dedi; üç P1 düzeltildi, commit `d12ad3c112be4480fa01c77944db47f07d72ca5b`, köprüye gönderildi. GA4 giden tıklama ayarını kapatmaya gerek kalmadı (gerçek gtag.js ile kanıt: testler/e2e/21-gercek-gtag.js). Canlıda değil; 'yayınla' sözü bekler.
- **AC-003 4. gönderim (25.12.2026):** gerçek eski (f7ce8b3) ve yeni sürüm HTML x JS matrisi eklendi (`testler/e2e/22-gecis-matrisi.js`). **Şart:** Meta Pixel ve AdSense canlıda kapalı kalır; gerçek betiklerle ayrı ağ testi yapılmadan açılmaz. Yayında HTML önbelleği hemen temizlenir. Canlıda değil; 'yayınla' sözü bekler.
