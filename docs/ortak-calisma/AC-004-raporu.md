# AC-004 | site haritası ve sayfalama düzeltmeleri
Commit 99bfbf837ea59246c2795fef3de9959c611b0821. Kapsam: includes/seo.php, templates/search.php ve test seo-teknik-test.py. **Canlıda** (25.12.2026 yaklaşık 00:48 KKTC).
Yetki: Umut bu oturumda doğrudan, emin olunan ve SEO'ya yararlı işlerde ayrıca onay gerekmediğini yazdı; ilanlara ve görünümlere dokunulmaması sınırıyla. Bağımsız denetim yayından önce yapılmadı; bu rapor sonradan denetim içindir.

## Değişiklik
- Emlakçılar sayfası beş dilde site haritasına eklendi.
- /tr/ haritada iki kez geçiyordu, bir kez kaldı.
- Var olmayan arama sayfa numarası 200 yerine 404 ve no-store döner.
- furnished=0 da süzgeç sayılır.
- İlanlar, listeler, şehir kartları ve AC-002 kapsamındaki noindex kuralları değişmedi.

## Kanıt
- Canlı test 17/17. Yerel 16/17; kalan tek madde yerel kopyadaki yinelenen sahte ofis adresleri.
- Canlı tarama: haritadaki 341 adresin hepsi 200; noindex ya da canonical çelişkisi, yinelenen başlık/açıklama yok. 119 başlık 65 karakterden uzun (ayrı iş).
- Site haritası Search Console'a yeniden gönderildi (204). Sıralama etkisi henüz ölçülmedi.

## Geri alma
Sunucuda web dışı yedek var (damga 20261224214815). İki dosya geri yüklenir, Cloudflare önbelleği temizlenir; veritabanı değişikliği yok.
