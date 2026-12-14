# AdaCasa Meta uygulaması: paylaşım + üye olma + giriş

Hazırlanma: 14.12.2026

Karar (kullanıcı): Her sitenin kendi uygulaması olacak. Sırayla kurulacak: önce AdaCasa, sonra Stetosgop, en son AdaVira.

Az önce oluşturduğunuz uygulama AdaCasa'nın olacak. Paylaşım, Facebook ile üye olma ve Facebook ile giriş bu tek uygulamadan çalışacak. Paylaşım anahtarı süresiz olacak (EAA… ile başlayan "sistem kullanıcısı" anahtarı).

**Anahtarları (App Secret ve EAA… anahtarı) sohbete yazmayın.** Yalnızca aşağıda yazan ayar kutularına yapıştırın.

---

## 1. Uygulamanın adı ve bilgileri

developers.facebook.com → uygulamanız → **Uygulama ayarları → Temel**:

| Alan | Yazılacak |
|---|---|
| Görünen ad | `AdaCasa` |
| Uygulama alan adları | `adacasa.com` |
| Gizlilik politikası URL'si | `https://adacasa.com/en/legal/privacy/` |
| Hizmet şartları URL'si | `https://adacasa.com/en/legal/terms/` |
| Kullanıcı verilerini silme | "Veri silme talimatları URL'si" seçin, yine `https://adacasa.com/en/legal/privacy/` yazın. Gizlilik metninin 6. bölümü Facebook verilerinin nasıl silineceğini anlatıyor. |
| Uygulama simgesi | Size gönderdiğim `meta-uygulama-simge-adacasa-1024.png` |
| Kategori | İşletme ve sayfalar |

1. Sayfanın en altında **+ Platform ekle → Web sitesi** seçin.
2. Site URL'si olarak `https://adacasa.com/` yazın. Eskiden "URL yüklenemedi" hatası alınmasının bir nedeni bu ayarın eksik olması olabilir.
3. **Değişiklikleri kaydet**'e basın.

## 2. Facebook Girişi ayarı

1. **Kullanım durumları → Facebook Girişi ile kimlik doğrulama → Özelleştir → Ayarlar** bölümünü açın.
2. **Geçerli OAuth Yönlendirme URI'leri** kutusuna şu iki adresi ekleyin:

```
https://adacasa.com/?ec_oauth=facebook
https://adacasa.com/wp-admin/admin-post.php?action=ec_fb_callback
```

3. **İzinler** bölümünde `email` ve `public_profile` eklenmiş olsun.
4. Kaydedin.
5. Uygulamayı **Yayında (Live)** yapın.

## 3. Süresiz anahtar (sistem kullanıcısı)

1. **business.facebook.com/settings** adresine girin → **Kullanıcılar → Sistem kullanıcıları → Ekle**.
   - Ad: `AdaCasa Robotu`
   - Rol: **Yönetici**
2. **Varlık ata** düğmesine basın ve şunları **tam kontrol** ile atayın:
   - Sayfalar: **AdaCasa**
   - Instagram hesapları: **@adacasa.kibris**
   - Uygulamalar: **AdaCasa** (az önce adını değiştirdiğiniz uygulama)
3. **Anahtar oluştur** düğmesine basın:
   - Uygulama: **AdaCasa**
   - Süre: **Asla**
   - İzinler: `pages_show_list`, `pages_read_engagement`, `pages_manage_posts`, `instagram_basic`, `instagram_content_publish`, `business_management`
4. Çıkan EAA… ile başlayan yazıyı kopyalayın. Bu ekran kapanınca anahtar bir daha gösterilmez.

## 4. AdaCasa yönetim panelinde

### a) Paylaşım

1. **Emlak → Sosyal medya** sayfasını açın.
2. **1. adım** kutularına Uygulama Kimliği (App ID) ve Uygulama Gizli Anahtarı (App Secret) değerlerini girip **kaydedin**. Bu iki değer Uygulama ayarları → Temel ekranında bulunur.
3. **2. adım** bölümünde "Anahtarı elle yapıştır" kısmını açın. EAA… anahtarını yapıştırıp **Ekle**'ye basın.
4. "Sistem kullanıcısı bağlandı" yazısı çıkmalı.
5. Aşağıdaki tabloda AdaCasa satırı **★ Site** olarak kalmalı.

### b) Facebook ile üye olma / giriş

1. **Ayarlar → AdaCasa Sosyal Giriş** sayfasını açın.
2. Facebook kutularına **aynı** App ID ve App Secret değerlerini girip kaydedin.

## 5. Bana "tamam" yazın ve App ID'yi verin

App ID gizli değildir, sohbete yazabilirsiniz. Ben sonra şunları yapacağım:

- Yönlendirme adreslerinin doğru girildiğini kontrol edeceğim.
- Paylaşımı deneyeceğim.
- AdaCasa'da şu an kapalı olan "Facebook ile giriş" düğmesini açıp giriş ve üye olmayı deneyeceğim.

Hepsi çalışınca eski iki AdaCasa uygulamasını **sizin onayınızla** kapatırız: "AdaCasa Paylaşım" (1693966975700704) ve eski giriş uygulaması (1809143297057473).

> Meta, giriş için `email` izninde ek inceleme isterse başvuru metnini ben hazırlarım. O süre içinde Google ile giriş çalışmaya devam eder.
