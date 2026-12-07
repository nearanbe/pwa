# AdaCasa İlan Aktarıcı — Chrome Web Store'a yükleme rehberi

Yayın türü: **Liste dışı (Unlisted)**. Mağazada aranınca çıkmaz; yalnız bağlantıyı verdiğimiz üyeler kurar.

## Hazır dosyalar (bu klasörde)
| Dosya | Ne için |
|---|---|
| `adacasa-ilan-aktarici-0.9.0-magaza.zip` | Mağazaya yüklenecek paket (`bash docs/chrome-magaza/paketle.sh` ile yeniden üretilir) |
| `ekran-1.png`, `ekran-2.png`, `ekran-3.png` | Ekran görüntüleri (1280×800) |
| `tanitim-440x280.png` | Küçük tanıtım görseli |
| Simge (128×128) | Paketin içinde (`icons/icon-128.png`); mağaza ayrıca isterse `extension/icons/icon-128.png` |

Gizlilik politikası adresi: **https://adacasa.com/tr/yasal/tarayici-eklentisi/**
(İngilizcesi: https://adacasa.com/en/legal/browser-extension/)

---

## 1. Geliştirici hesabı (bir kez, sizin yapmanız gerekir)
1. Bilgisayarda Chrome'da AdaCasa'nın Google hesabıyla oturum açın.
2. https://chrome.google.com/webstore/devconsole adresine gidin.
3. Sözleşmeyi kabul edin, **5 ABD doları** tek seferlik kayıt ücretini kartla ödeyin.
4. Hesap ayarlarında **yayıncı adı** "AdaCasa", **iletişim e-postası** info@adacasa.com (ya da bilgi@adacasa.com) yazın; e-postaya gelen doğrulama bağlantısına tıklayın.
5. Google hesabında **2 adımlı doğrulama** açık olmalı (myaccount.google.com → Güvenlik).

## 2. Paketi yükleme
1. Geliştirici panelinde **"+ Yeni öğe" (New item)** düğmesine basın.
2. `adacasa-ilan-aktarici-0.9.0-magaza.zip` dosyasını seçin. (Zip'i açmayın, olduğu gibi yükleyin.)

## 3. "Mağaza girişi" (Store listing) sekmesi
- **Dil:** Türkçe
- **Açıklama** (aşağıdakini olduğu gibi yapıştırın):

```
AdaCasa İlan Aktarıcı, AdaCasa (adacasa.com) üyesi emlak ofisleri, danışmanlar ve inşaat firmaları içindir.

AdaCasa'ya girdiğiniz ilanı diğer ilan sitelerine tek tek yeniden yazmanıza gerek kalmaz:
• Eklentide AdaCasa'daki kendi ilanlarınız listelenir; ilanı ve aktaracağınız siteyi seçin.
• Başlık, açıklama, fiyat, oda, alan, konum ve fotoğraflar, giriş yaptığınız diğer sitenin ilan formuna sizin tarayıcınızda doldurulur.
• Doldurulan alanlar işaretlenir; kontrol edip düzeltebilirsiniz.
• Eklenti ödeme ve "Yayınla" adımında durur. Son karar her zaman sizdedir.
• Diğer site SMS kodu isterse kodu AdaCasa Telegram botuna yazarsınız, eklenti alana yerleştirir.
• Aktarılan ilanlar AdaCasa panelinizde işaretlenir.

Gizlilik: Ayarlarınız ve API anahtarınız yalnızca tarayıcınızda saklanır. Eklenti tarama geçmişinizi, diğer sayfalarınızı ya da parolalarınızı okumaz; reklam ve takip aracı içermez.

Kullanmak için AdaCasa üyeliği ve size verilen kişisel API anahtarı gerekir.
```

- **Kategori:** Verimlilik (Productivity) → İş akışı ve planlama (Workflow & planning) — yoksa "Araçlar".
- **Simge:** paketteki simge otomatik gelir; istenirse `extension/icons/icon-128.png`.
- **Ekran görüntüleri:** `ekran-1.png`, `ekran-2.png`, `ekran-3.png`
- **Küçük tanıtım görseli (440×280):** `tanitim-440x280.png`
- **Resmî URL / Ana sayfa:** https://adacasa.com/tr/emlakcilar-icin/
- **Destek URL'si:** https://adacasa.com/tr/yasal/iletisim/

## 4. "Gizlilik uygulamaları" (Privacy practices) sekmesi
**Tek amaç (Single purpose):**
```
Üyenin AdaCasa'daki kendi emlak ilanının bilgilerini, üyenin kendi tarayıcısında, giriş yaptığı diğer emlak ilan sitelerinin ilan formlarına doldurmak.
```

**İzin gerekçeleri:**
- `storage`:
```
Site adresi, üyenin kişisel API anahtarı, ilan metni dili ve "adımları otomatik ilerlet" tercihi ile o anki aktarım işinin durumunu (hangi ilan, hangi sekme) saklamak için. Veriler yalnızca tarayıcıda tutulur.
```
- **Ana makine izinleri (Host permissions):**
```
adacasa.com: üyenin ilanlarını ve fotoğraflarını API anahtarıyla almak ve aktarım sonucunu kaydetmek için.
Diğer iki ilan sitesi: yalnızca bu sitelerin "ilan ekle" formlarını üyenin kendi ilan bilgileriyle doldurmak için. Eklenti başka hiçbir siteye erişmez.
```

**Uzaktan kod kullanıyor musunuz?** → **Hayır, uzaktan kod kullanmıyorum.**

**Veri kullanımı (hangi verileri topluyorsunuz) — işaretlenecekler:**
- ☑ **Kimlik doğrulama bilgileri** (API anahtarı; SMS doğrulama kodu)
- ☑ **Web sitesi içeriği** (üyenin kendi ilan metni ve fotoğrafları)
- Diğerlerinin hiçbiri işaretlenmez (kişisel kimlik bilgisi, sağlık, finans, konum, web geçmişi, kullanıcı etkinliği, iletişim — HAYIR).

**Üç beyanın üçünü de işaretleyin:**
- ☑ Kullanıcı verilerini onaylanan kullanım alanları dışında üçüncü taraflara satmıyorum/aktarmıyorum
- ☑ Kullanıcı verilerini eklentinin tek amacıyla ilgisiz amaçlarla kullanmıyorum
- ☑ Kullanıcı verilerini kredi değerliliği belirlemek ya da borç verme amacıyla kullanmıyorum

**Gizlilik politikası URL'si:** https://adacasa.com/tr/yasal/tarayici-eklentisi/

## 5. "Dağıtım" (Distribution) sekmesi
- **Ödeme:** Ücretsiz
- **Görünürlük:** **Liste dışı (Unlisted)**  ← önemli
- **Bölgeler:** Tüm bölgeler (emlakçılar yurt dışından da girebilir)

## 6. İncelemeye gönder
- Sağ üstte **"İncelemeye gönder" (Submit for review)**.
- "İnceleme ekibi için not" alanı çıkarsa (isteğe bağlı):
```
Bu eklenti yalnızca adacasa.com üyesi emlakçılar içindir ve çalışması için üyeye özel API anahtarı gerekir. Eklenti yalnızca formu doldurur; ödeme ve yayınlama adımlarını kullanıcı kendisi yapar. Deneme anahtarı gerekirse info@adacasa.com adresinden isteyebilirsiniz.
```
- İnceleme genelde 1–3 iş günü sürer (bazen daha uzun). Sonuç e-postayla gelir.

## 7. Onaydan sonra
- Panelde eklentinin bağlantısı görünür: `https://chromewebstore.google.com/detail/…`
- Bu bağlantıyı Claude'a verin: sitede (Panelim → Sitem/aktarım bölümü, rehber, Telegram botu) zip yerine mağaza bağlantısı konacak.
- Yeni sürüm: `extension/manifest.json` içinde sürümü artır → `bash docs/chrome-magaza/paketle.sh` → panelde **Paket → Yeni paket yükle** → incelemeye gönder. Kullanıcılarda kendiliğinden güncellenir.

## Notlar
- Mağaza paketinde yerel test izni (localhost) yoktur; `paketle.sh` bunu çıkarır.
- 0.9.0 değişiklikleri: "tabs" izni kaldırıldı (gereksizdi, kurulumda "tarama geçmişi" uyarısı çıkarıyordu), adacasa.com izni pakete eklendi (ayarlarda ayrıca izin sorulmaz), site adresi varsayılan https://adacasa.com, açıklama genelleştirildi.
- Mağaza açıklaması ve görsellerinde diğer ilan sitelerinin adı geçmez (Site A / Site B).


## Durum (07.12.2026)
Yayınlandı, liste dışı: https://chromewebstore.google.com/detail/dnopjplmckbadhnjonhbedgoiknealcj
Sitede: `EC_EXT_STORE_URL` (adacasa-core 1.34.1, includes/extension.php); Emlakçılar sayfası 'Tek tıkla diğer ilan sitelerine' kartında 5 dilde 'Chrome eklentisini yükle' (tema 1.25.3), Telegram /yardim mesajında. Kısa adres /eklenti ve /extension (301, core 1.34.2). Rehber ve Z broşürde 5 dilde kurulum satırı: sitede Rehberi-v13, Agents-Guide-{EN,RU,DE,AR}-v3, Z-Brosur-v10, Z-Brochure-{EN,RU,DE,AR}-v3 (tema 1.25.4).
