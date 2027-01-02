Görev: Kullanıcının kendi Chrome tarayıcısında (Claude in Chrome ile) hangiev.com ilan verme formlarını incele ve her form türünün alanlarını bir JSON dosyasına yaz. Bu bilgi, AdaCasa'nın "İlan Aktarıcı" Chrome eklentisinin hangiev formunu doğru doldurması için kullanılacak. Kullanıcı Türkçe konuşur, teknik bilgisi yoktur; ona sade Türkçe ile kısa bilgi ver.

KESİN KURALLAR:
- Hiçbir formu GÖNDERME. "Kaydet", "Devam", "İleri", "Ödeme", "Yayınla", "Onayla" gibi düğmelere ASLA basma. Ödeme sayfasına gitme. Yalnızca sayfaları aç, seçimleri değiştir, oku.
- Kullanıcının hesabıyla giriş yapılmış olmalı. Giriş yoksa kullanıcıdan giriş yapmasını iste; şifre isteme, yazma.
- Kişisel bilgileri (ad, telefon, e-posta) dosyaya yazma.

Adımlar:
1. hangiev.com'da giriş yapılmışken "İlan Ver / İlan Ekle" sayfasını bul (menüden). Adresini kaydet. İlan türü (konut / arsa / ticari) ve satılık / kiralık / günlük seçimi ayrı bir ilk adımda mı, yoksa formun içinde mi, not et. Ayrı adımsa her seçimin hangi adrese götürdüğünü (bağlantı/href) kaydet, form göndermeden.
2. Her tür için (Konut Satılık / Kiralık / Günlük, Arsa Satılık / Kiralık, Ticari Satılık / Kiralık — sitede hangileri varsa) formu aç ve sayfada JavaScript çalıştırarak şunları topla:
   a. Görünür tüm input/select/textarea alanları: id, name, type, etiket metni, görünür mü, zorunlu mu, placeholder.
   b. Her select için tüm seçenekler: value, metin, disabled, data-* öznitelikleri.
   c. Tüm checkbox ve radio'lar: id, name, value, etiket metni, grup başlığı.
   d. Emlak tipi / kategori listeleri; şehir listesi; şehir "Girne" seçilince bölge/semt listesi (bağımlı liste nasıl doluyor: aynı sayfada mı, istekle mi).
   e. Fiyat, para birimi, aidat, kira dönemi / minimum kiralama süresi / ödeme şekli, depozito, komisyon gibi alanlar varsa id ve seçenekleri; birbirine bağlı alanlar (biri seçilince diğerinin seçenekleri değişiyorsa) hangi kurala göre değiştiği.
   f. Arsa için: imar oranı, kat izni, kat karşılığı, tapu/koçan türü ve altyapı (yol, elektrik, su) alanları.
   g. Açıklama alanının yapısı (düz textarea mı, zengin metin editörü mü: iframe / contenteditable / hangi kütüphane), başlık ve açıklama için kaç dil var.
   h. Fotoğraf yükleme aynı sayfada mı, sonraki adımda mı; aynı sayfadaysa yükleme alanının yapısı (input[type=file] multiple mi, Dropzone mu, en fazla kaç fotoğraf, kabul edilen türler).
   i. Formdaki ilerleme/gönderme düğmelerinin metni ve id'si (BASMADAN).
   j. Sayfada captcha / reCAPTCHA / SMS doğrulaması görünüyor mu.
3. Fotoğraf adımı ayrı bir sayfaysa ve oraya ulaşmak için form göndermek gerekiyorsa bu kısmı ATLA.

Çıktı: Hepsini tek dosyaya yaz: %USERPROFILE%\Desktop\hangiev-formlar.json
Yapı: { "akis": {...ilk adım ve adresler...}, "konut_S": {...}, "konut_R": {...}, "konut_D": {...}, "arsa_S": {...}, "arsa_R": {...}, "ticari_S": {...}, "ticari_R": {...}, "_meta": {"notlar": [...]} } (sitede olmayan türleri atla ve _meta.notlar'a yaz).
Sonunda kullanıcıya Türkçe: "Dosya Masaüstüne kaydedildi: hangiev-formlar.json. Bu dosyayı diğer Claude konuşmasına yükleyin." de ve kısa bir özet ver.

Claude in Chrome bağlı değilse kullanıcıya bağlanmasını adım adım anlat, sonra devam et.
