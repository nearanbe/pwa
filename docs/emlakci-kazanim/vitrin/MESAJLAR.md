# İlan vitrini: emlakçıya gönderilecek mesaj ve resimler (25.12.2026)

**Kime:** önce kendi internet sitesi olan ofisler (`../ofis-siteleri-2026-12-05.tsv`). Sitesi olmayana vitrin sayfasını anlatın, bu resimleri göndermeyin.
**Hangi resim:** Türkçe konuşan ofise `-tr`, yabancı ofise `-en`. WhatsApp'ta önce telefon resmi, sonra bilgisayar resmi, sonra mesaj.
**Kural:** kişi başına en çok 1 ilk mesaj + 1 hatırlatma. Daha önce yazdığınız ofise bunu yeni bir ilk mesaj olarak atmayın; ziyarette gösterin, hatırlatma olarak ya da cevap gelince gönderin. "İlgilenmiyorum" diyene bir daha yazılmaz.
**Paket:** vitrin Standart ve Premium'da var, Basic'te ve Tek İlan'da yok. Lansmandaki ilk 100 firma Premium'u 12 ay ücretsiz kullandığı için vitrin de dahil.

## Türkçe

```
Merhaba [Ofis adı] ekibi, ben AdaCasa'dan Umut.

AdaCasa'ya eklediğiniz ilanlar kendi internet sitenizde de görünebiliyor. Sitenize bir kez kısa bir kod ekleniyor; sonra yeni ilan ekledikçe ya da fiyat değiştirdikçe siteniz de kendiliğinden güncelleniyor. Resimler örnektir, içindeki ofis ve ilanlar gerçek değil.

AdaCasa yeni bir site. İlk 100 emlak ofisi ve inşaat firması Premium paketi 12 ay ücretsiz kullanıyor, vitrin de buna dahil. Kart ya da taahhüt yok.

Ayrıntılar: https://adacasa.com/tr/emlakcilar-icin/

15 dakika uğrayıp göstermemi ister misiniz? İlgilenmezseniz bir daha yazmam.
```

## English

```
Hello [Agency name] team, this is Umut from AdaCasa.

Listings you add to AdaCasa can also appear on your own website. A short piece of code is added to your site once; after that, new listings and price changes show up there automatically. The pictures are samples: the agency and listings in them are not real.

AdaCasa is a new site. The first 100 estate agencies and developers get the Premium package free for 12 months, and this feature is included. No card, no commitment.

Details: https://adacasa.com/en/for-agents/

Could I drop by for 15 minutes and show you? If you're not interested, I won't message again.
```

## Ofis "nasıl kuracağım?" derse
1. AdaCasa'ya üye olur, ilanlarını ekler.
2. **Panelim → Sitem ve XML** bölümünde **Kodu kopyala** düğmesine basar.
3. Kodu sitesini yapan kişiye gönderir; o kişi "İlanlarımız" sayfasına yapıştırır.

## Resimleri yeniden çizmek
`node ciz.js` (canlı vitrinden yalnız okur; demo ofisin ilanlarını kullanır, ofis adı resimde "Örnek Emlak Ofisi" yazar). Demo ilanlar kaldırılırsa betik çalışmaz, PNG'ler saklanmalı.
