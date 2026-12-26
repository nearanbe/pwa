# AdaCasa Giriş: e-posta izni başvurusu

Amaç: "Facebook ile devam et" diyen herkesin e-postasının forma kendiliğinden gelmesi.
Uygulama: **AdaCasa Giriş** ("AdaCasa Sosyal" değil). İstenen tek izin: **email**.

İngilizce kutular Meta'ya **olduğu gibi yapıştırılacak** metinlerdir.

---

## 1. Önce deneme: e-posta size geliyor mu? (5 dakika)

Meta, başvurudan önceki 30 gün içinde bu izinle en az bir başarılı sorgu istiyor. Bu adım hem o şartı karşılar hem de sorunun sizin Facebook hesabınızda olup olmadığını gösterir.

1. https://developers.facebook.com/tools/explorer/ adresini açın.
2. Sağda **Meta App** kutusundan **AdaCasa Giriş**'i seçin.
3. **User or Page** kutusunda **User Token** seçili olsun.
4. **Add a permission** listesinden **email**'i ekleyin.
5. **Generate Access Token**'a basın ve Facebook penceresinde onaylayın.
6. Üstteki sorgu kutusuna `me?fields=id,name,email` yazıp **Submit**'e basın.

**Sonuç:**
- `email` satırı çıktıysa her şey yolunda, 2. adıma geçin.
- `email` satırı yoksa Facebook hesabınızda onaylı e-posta yoktur. Facebook → Hesap Merkezi → Kişisel detaylar → İletişim bilgileri bölümünden ekleyip onaylayın, sonra tekrar deneyin.

Ekrandaki uzun "Access Token" yazısını kimseyle paylaşmayın.
Meta bu sorguyu 2 gün içinde kaydediyor; başvuru düğmesi hemen açılmazsa ertesi gün yeniden bakın.

## 2. Uygulama ayarlarını kontrol edin

**Uygulama ayarları → Temel** (App settings → Basic):

| Alan | Ne olmalı |
|---|---|
| Uygulama simgesi | AdaCasa simgesi, 1024 x 1024 (ekranınızda simge yüklü görünüyor) |
| Gizlilik politikası adresi | `https://adacasa.com/en/legal/privacy/` |
| Veri silme talimatları adresi | `https://adacasa.com/en/legal/privacy/#veri-silme` |
| Kategori | İşletme ya da emlak ile ilgili en yakın seçenek |
| İletişim e-postası | Her gün baktığınız adres (Meta'nın cevabı buraya gelir) |
| İşletme doğrulaması | Doğrulanmış işletme hesabınıza bağlı olmalı |

Başvurudan sonra bu ayarları değiştirmeyin; inceleme baştan başlayabilir.

## 3. Ekran videosu (yaklaşık 1 dakika, ses gerekmez)

Bilgisayarda, İngilizce sayfada çekin. Windows'ta **Windows + Shift + S** → video simgesi ya da **Xbox Game Bar (Windows + G)** kullanabilirsiniz. Yalnız tarayıcı penceresini kaydedin; en az 1080p olsun.

**Hazırlık:**
- adacasa.com'dan çıkış yapın.
- Facebook → Ayarlar → **Uygulamalar ve internet siteleri** bölümünden "AdaCasa Giriş"i kaldırın. Böylece izin ekranı baştan görünür.
- Facebook menüsünün dilini İngilizce yapabilirseniz daha iyi olur.
- AdaCasa'nın **yönetici** e-postası olan Facebook hesabını kullanmayın; site yöneticiyi Facebook ile içeri almaz.
- Uygulamada rolü olan bir hesap kullanın; e-posta şimdilik yalnız onlara gelir.

**Çekim sırası:**
1. `https://adacasa.com/en/register/` sayfasını, çıkış yapılmış hâlde gösterin.
2. **Facebook** düğmesine basın.
3. Facebook izin penceresinde 3-4 saniye durun. **E-posta adresi** satırı okunmalı.
4. Devam deyin.
5. Açılan formda **ad ve e-postanın dolu geldiğini** gösterin. Fareyi e-posta kutusunun üstünde 3 saniye tutun.
6. Hesap türü olarak bireysel seçin, telefonu yazın, onay kutusunu işaretleyip kaydı tamamlayın.
7. Açılan üye panelini gösterin ve kaydı bitirin.

Facebook hesabınızın e-postası zaten bir AdaCasa üyesine aitse form açılmaz, doğrudan panele girersiniz. Bu da geçerli bir örnektir; ama formun dolu geldiğini gösteren video daha anlaşılır olur.

Videoda şifre, gizli anahtar ya da başka müşterilerin bilgisi görünmesin.

## 4. Başvuruyu açın

1. Sol menüden **Uygulama incelemesi** (App Review) → **İzinler ve özellikler** (Permissions and features) bölümüne girin.
2. **email** satırında **Gelişmiş erişim iste** (Request advanced access) düğmesine basın. Yeni ekranlarda bu düğme Kullanım durumları → email satırının yanında olabilir.
3. **Yalnız email** seçili olsun, başka izin eklemeyin.
4. Aşağıdaki metinleri ilgili kutulara yapıştırın.

### 4a. İzni nasıl kullanacaksınız? (How will your app use this permission?)

```text
AdaCasa (https://adacasa.com) is a property listing website for North Cyprus. Visitors can browse without an account. People who want to publish a property listing need a member account, and they can create one or log in with Facebook Login.

We request the email permission for two purposes:

1. Creating an account. When a new member chooses "Continue with Facebook", we fill in the email field of our registration form with the email address from their Facebook profile. The person then chooses an account type, enters a phone number, accepts our terms and submits the form. The email address becomes the contact and login address of the AdaCasa account.

2. Logging in to an existing account. If the email address already belongs to an AdaCasa member, we connect the Facebook login to that account and log the person in. This prevents duplicate accounts.

We also use the address to send service messages about the member's own account and listings, such as listing status notices and enquiries from visitors.

Without this permission, members have to type their email address by hand and confirm it with a separate email, and existing members who use Facebook Login cannot be matched to their account.

We only request email and public_profile. We do not sell the email address or use it for advertising.
```

### 4b. İnceleyen kişi siteyi nasıl deneyecek? (Instructions for testing)

"Kullanıcılar uygulamanıza Facebook ile giriş yapabiliyor mu?" sorusuna **Evet / Yes** deyin.

```text
The website is public. No invitation, payment or access code is needed.

1. Open https://adacasa.com/en/register/ while logged out.
2. Click the Facebook button.
3. In the Facebook dialog, continue and allow access to the email address.
4. You return to the AdaCasa registration form. The name and email fields are already filled in from Facebook.
5. Choose the private owner account type, enter any valid phone number, accept the terms and submit the form.
6. You are logged in and the member panel opens.

To test logging in to an existing account: log out, open https://adacasa.com/en/login/ and click the Facebook button again. You are logged in to the same account without filling in the form.

If your test account has no email address on Facebook, the form asks you to type one and we send a verification link to it.

You can also create an account without Facebook by filling in the same registration form.

To delete the test account and its data, follow the instructions at https://adacasa.com/en/legal/privacy/#veri-silme
```

## 5. Veri kullanımı soruları

Meta bu soruları sorarsa aşağıdaki bilgiler sitenin bugünkü durumuna uygundur. **Hukuki beyan niteliğindedir; okuyup doğru bulduktan sonra gönderin.**

| Soru | Cevap |
|---|---|
| Veri sorumlusu (controller) | AdaCasa Emlak İlan Hizmetleri; ülke olarak Meta işletme hesabınızda yazan ülke |
| Facebook verisine erişen hizmet sağlayıcı var mı? | **Evet** |
| Hangileri? | Barındırma (sunucu) firmanız, Cloudflare, e-posta gönderim servisi, Telegram (yeni üye bildirimi yöneticiye buradan gelir), Google Drive (yalnız sunucu yedeği orada duruyorsa) |
| Veriyi satıyor musunuz? | **Hayır** |
| Resmî makamlara son 12 ayda veri verdiniz mi? | Bunu yalnız siz bilirsiniz; vermediyseniz **Hayır** |
| Resmî talepler için hangi kurallarınız var? | Yalnız gerçekten uyguladıklarınızı işaretleyin. Yazılı bir kuralınız yoksa "hiçbiri" seçeneğini işaretleyin |

## 6. Gönderin

**İncelemeye gönder** (Submit for review) düğmesine basın. Meta'ya göre sonuç genelde bir hafta içinde gelir. Reddedilirse Meta'nın gerekçesini Claude'a iletin; metin ona göre düzeltilir.

Onay gelene kadar site çalışmaya devam eder: Facebook ile gelen üye e-postasını ve telefonunu kendisi yazar. Google ile kayıtta e-posta kendiliğinden gelir.

---

Kaynaklar (Meta):
- Başvuru adımları: https://developers.facebook.com/docs/app-review/submission-guide
- Ekran videosu kuralları: https://developers.facebook.com/docs/app-review/submission-guide/screen-recordings
- email izninin kullanım koşulu: https://developers.facebook.com/docs/permissions/
