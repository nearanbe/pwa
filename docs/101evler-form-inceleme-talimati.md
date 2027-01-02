Görev: Kullanıcının kendi Chrome tarayıcısında (Claude in Chrome ile) 101evler.com ilan verme formlarını incele ve her form türünün alanlarını bir JSON dosyasına yaz. Bu bilgi, AdaCasa'nın "İlan Aktarıcı" Chrome eklentisinin 101evler formunu doğru doldurması için kullanılacak. Kullanıcı Türkçe konuşur, teknik bilgisi yoktur; ona sade Türkçe ile kısa bilgi ver.

KESİN KURALLAR:
- Hiçbir formu GÖNDERME. "Kaydet ve Sonraki", "Devam Et", "Ödeme", "Yayınla", "Onayla" gibi düğmelere ASLA basma. Ödeme sayfasına gitme. Yalnızca sayfaları aç, seçimleri değiştir, oku.
- Kullanıcının hesabıyla giriş yapılmış olmalı. Giriş yoksa kullanıcıdan giriş yapmasını iste; şifre isteme, yazma.
- Kişisel bilgileri (ad, telefon, e-posta) dosyaya yazma.

İncelenecek sayfalar (giriş yapılmışken):
- Konut: https://www.101evler.com/hesabim/ilan-ver/adim2/1
- Arsa/Arazi: https://www.101evler.com/hesabim/ilan-ver/adim2/2
- Ticari: https://www.101evler.com/hesabim/ilan-ver/adim2/3
Her sayfada üstteki radyo düğmeleri (name="radioSaleRent": S=Satılık, R=Kiralık, D=Günlük) ile her türü sırayla seç: Konut S/R/D, Arsa S/R, Ticari S/R/D. Her seçimden sonra 1-2 saniye bekle.

Her tür için sayfada JavaScript çalıştırarak şunları topla:
1. Görünür tüm input/select/textarea alanları: id, name, type, etiket metni, görünür mü, zorunlu mu.
2. Her select için tüm seçenekler: value, metin, disabled mı, data-* öznitelikleri (data-month, data-sr, data-srused).
3. Tüm checkbox'lar: id, etiket metni, grup başlığı.
4. Emlak Tipi (#ptype) ve İlan Kategorisi (#propertyMainType) seçenekleri.
5. #pricefreq (Minimum Kiralama Süresi) her seçenek için seçildiğinde #payinterval (Kira Ödeme Aralığı) seçeneklerinden hangilerinin açık (disabled değil) olduğu. Şehir (#city) "Girne" seçilince #district seçenekleri.
6. Arsa'da: Kat Karşılığı, Fiyat Durumu, İmar Oranı, Kat İzni ve Takasa Açık alanlarının id/name ve seçenekleri.
7. "Bu konut site veya proje içerisinde mi?" Evet/Hayır düğmelerinin id/name'i.
8. Açıklama editörünün yapısı (desc-tr textarea + wysihtml5 iframe).

Çıktı: Hepsini tek dosyaya yaz: %USERPROFILE%\Desktop\101evler-formlar.json
Yapı: { "konut_S": {...}, "konut_R": {...}, "konut_D": {...}, "arsa_S": {...}, "arsa_R": {...}, "ticari_S": {...}, "ticari_R": {...}, "ticari_D": {...} }
Sonunda kullanıcıya Türkçe: "Dosya Masaüstüne kaydedildi: 101evler-formlar.json. Bu dosyayı diğer Claude konuşmasına yükleyin." de ve kısa bir özet ver.

Claude in Chrome bağlı değilse kullanıcıya Chrome Web Store'dan "Claude" eklentisini kurup Claude hesabıyla giriş yapmasını adım adım anlat, sonra devam et.
