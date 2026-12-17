---
name: emlakci-kazanim
description: AdaCasa'ya emlakçı/ofis kazanma ve tutma. Emlakçıya ilk temas mesajı, kurucu üye teklifi, aylık performans raporu, emlakçı ikna sunumu, itiraz cevapları veya emlakçı kazanımına yönelik ürün özelliği planlanırken kullan.
---

# Emlakçı kazanma (AdaCasa)

Önce `docs/emlakci-kazanim/RAPOR-2026-12-05.md` dosyasını oku (rakip denetimi + araştırma + kaynaklar).
Firma listesi: `docs/KKTC-Emlak-Firmalari-Listesi.xlsx` ("Mail durumu", "WhatsApp yazıldı mı?" sütunları).
Emlakçı rehberi (Aralık 2026, sürüm 4): `docs/rehber/rehber-a4.html` (A4, 8 sayfa) ve `docs/rehber/z-brosur.html` (Z-kırım), PDF için `cd docs/rehber && node ciz.js`. Sitedeki indirme: uploads/2026/12/AdaCasa-Emlakci-Rehberi-v4.pdf. Satış sayfası: adacasa.com/tr/emlakcilar-icin/.

## Değişmez kurallar
- **"Ben olsaydım" testi (kullanıcı kuralı, 11.12):** Her öneri ve kararda önce karşı tarafın (emlakçı, alıcı, ev sahibi) yerine geç: "Ben bu ofisin sahibi olsaydım, dün açılmış bir siteye bunu kabul eder miydim?" Kabul etmeyeceği şeyi (henüz trafik yokken vitrin çıkartması vb.) önerme; önce bugünden kazandırdığını göster.
- Dürüstlük: Google'da yeni olduğumuzu saklama; "alıcı garantisi", "en büyük", ilan/ziyaretçi sayısı şişirme YOK. Rakam yalnız ölçülmüş gerçek veri.
- Demo ilanlar gerçek gibi sunulmaz. "Deneme"/"(Тест)" ilanlarına ve demo ilanlara kullanıcı komutu olmadan dokunma.
- Vaat yalnız: 12 ay ücretsiz (ilk 100 kurucu üye; vitrin/doping dahil değil), taahhüt/kart yok, ücretli plan olursa 30 gün önce bildirim. "Ömür boyu" vaat yok.
- İlan aktarımı yalnız emlakçının yazılı izniyle; rakip siteden toplu kazıma yok.
- Mesaj yalnız işletmenin herkese açık iş numarası/e-postasına; kişi başı 1 mesaj + en çok 1 hatırlatma; "bir daha yazmam" gibi küs çocuk tonu YOK (kullanıcı 17.12); kurumsal ve sıcak kapanış: "Şu an önceliğiniz değilse hiç sorun değil; ileride ne zaman isterseniz memnuniyetle yardımcı oluruz." E-postada altta tek tıkla çıkış bağlantısı. Mesajı göndermek kullanıcının işi; Claude taslak yazar.
- Yayınlanan içerikte rakip adı yok; "evlek" firma adı olarak kullanılmaz (arazi ölçü birimi anlamında serbest).

## Ana mesaj (sırayla)
1. Sıfır emek: Telegram'dan 2 fotoğraf + 3 satır → 5 dilde (TR/EN/RU/DE/AR) ilan.
2. Otomatik Facebook/Instagram + Reels paylaşımı.
3. Yabancı alıcının sorusu Türkçe özetle gelir (yapay zekâ asistanı).
4. Ücretsiz CRM, fiyat düşüşü/kayıtlı arama bildirimleri, doğrulanmış ilan rozeti.
5. Kurucu üye ayrıcalığı (🏅 rozet; kalan kontenjan sitede canlı sayılır). Demo ilanlar sitede "Örnek ilan" etiketli.

## İtirazlar
- "Siteniz Google'da yok" → "Doğru, yeniyiz. Bu yüzden ücretsiz. İlanınız sosyal medyada hemen görünür; size her ay gerçek rakamlı rapor göndeririz."
- "Zamanım yok" → "İlan Telegram'dan 1 dakika; isterseniz mevcut ilanlarınızı izninizle biz aktarırız."
- "Sonra para isteyeceksiniz" → "İlk 12 ay ücretsiz; ücretli plan gelirse 30 gün önce haber verilir, devam etmek zorunda değilsiniz."
- "Zaten 101evler'deyim" → "Bırakmanızı istemiyoruz; aynı ilan ek emek olmadan 5 dilde ve sosyal medyada da görünsün."

## Şablonlar
WhatsApp (TR): Merhaba [Ad] Bey/Hanım, ben AdaCasa'dan [Ad]. KKTC'de 5 dilli yeni bir ilan sitesi kurduk. İlanınızı Telegram'dan 2 fotoğraf + 3 satırla gönderiyorsunuz; biz TR/EN/RU/DE/AR ilanı hazırlayıp Facebook ve Instagram'da da paylaşıyoruz. İlk 100 üyeye 12 ay ücretsiz, taahhüt yok. 15 dakikalık bir ziyaretle göstermemi ister misiniz? Şu an uygun değilse hiç sorun değil, ileride de memnuniyetle yardımcı oluruz.
WhatsApp (EN): Hi [Name], I'm [Name] from AdaCasa, a new 5-language property portal for North Cyprus. Send 2 photos + 3 lines via Telegram and we publish a full listing in TR/EN/RU/DE/AR and share it to Facebook & Instagram. Free for 12 months for our first 100 founding members, no contract. Could I show you in 15 minutes? If now isn't the right time, no problem at all; happy to help whenever it suits you.

## Ölçütler
Aktif ofis, gerçek ilan, haftalık ilan yükleyen ofis oranı, ofis başı aylık talep (≥3), 30 günlük teyide yanıt (%80), kayıp (<%10).
