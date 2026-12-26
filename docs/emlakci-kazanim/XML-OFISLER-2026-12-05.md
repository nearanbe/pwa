# KKTC emlak ofisleri: XML / ilan akışı taraması (05.12.2026)

91 ofis ve inşaat firması sitesi tarandı (yalnızca herkese açık adresler, site başına ~30 istek). Hiçbir siteden ilan çekilmedi, kimseyle iletişime geçilmedi.
**Kural:** Bu akışlar ofisin izni olmadan AdaCasa'ya aktarılmaz. Liste, aranacak ofisleri belirlemek içindir.

## A) Tam XML akışı yayınlayanlar (en güçlü adaylar)

| Firma | Site | Şehir | Akış | İçerik |
|---|---|---|---|---|
| NorthernLAND Construction | northernland.com | Gazimağusa / İskele | `https://northernland.com/feed.xml` | 5 proje, 837 daire/birim (stok, blok, durum). Bugün üretilmiş, canlı. Proje stok tablomuza doğrudan uygun. |
| K.K.T.C. Emlak Sitesi | kktcemlaksitesi.com | Girne (Alsancak) | `https://kktcemlaksitesi.com/export.xml` | 100 ilan (başlık, açıklama, fiyat, oda, alan). Son güncelleme Nisan 2025, akış eski kalmış olabilir. |

## B) İlan RSS akışı olanlar (son 10–20 ilan, fotoğraf + fiyat)

Sitelerinde yeni ilanları RSS olarak yayınlıyorlar. Yeni ilanların otomatik gelmesi için yeterli. Tüm portföy için ofisten tam XML istenir.

| Firma | Site | Şehir | Akış adresi |
|---|---|---|---|
| Camgözler Estate | camgozlerestate.com | Lefkoşa | `/feed/properties` (20 ilan, sitede bağlantısı var) |
| Acorn Estate & Letting | acorncyprus.com | Girne (Karakum) | `/feed/?post_type=property` (Rightmove'da da ilan veriyor) |
| All Pro Homes | allprocyprus.com | Girne | `/feed/?post_type=property` |
| EsEstates | esestatescy.com | Girne (Karakum) | `/feed/?post_type=property` |
| BD Investment | estatebd.net | Girne | `/feed/?post_type=property` |
| Excellence Cyprus | excellencecyprus.com | İskele / Girne | `/feed/?post_type=property` |
| Goldmark Estates | goldmarkestates.com, goldmarkglobal.com | Girne / İskele | `/feed/?post_type=property` (TR ve DE/EN siteler) |
| Kıbrıs Developments | kibrisdevelopments.com | KKTC (inşaat) | `/feed/?post_type=property` |
| NCEA North Cyprus Estate Agents | ncestateagents.com | Girne (Alsancak, Çatalköy) | `/property/feed/` |
| Prime Elegance Investments | primeeleganceconstruction.com | Girne | `/feed/?post_type=property` |
| Stringer Estates | stringer-estates.com | Girne | `/feed/?post_type=property` |
| Veles Property Agency | velesproperty.agency | İskele | `/feed/?post_type=property` (Rusça) |
| Emlak Kıbrıs | emlakkıbrıs.com | Lefkoşa (Gönyeli/Ortaköy) | `/feed/?post_type=property` |
| Yalkın Emlak | yalkinemlak.com | Güzelyurt / Lefke | `/feed/?post_type=property` |

## C) Akışı hazır olabilecekler (istersek verebilirler)

**Rightmove'a otomatik ilan gönderen KKTC ofisleri** (programları dışa aktarım yapabiliyor; Rightmove'daki ilan sayısı, 05.12):
TEKCE (tekce.com, 372), Busy Bees (busybeesestateagents-cyprus.com, 166), Luxury in the Sun (luxuryinthesun.com, 143), Cyprus Riviera (cyprusrivieraproperty.com, 97), Landmark Estates (landmarkestates.com, 75), North Cove Property (northcoveproperty.com, 54), Olivo Homes (olivohomes.com, 40), Acorn (35), Property Stop (property-stop-north-cyprus.com, 25), North Cyprus International (northcyprusinternational.com, 20), Fraser Meridies (frasermeridies.com, 15).

**Emlak teması kullanan WordPress siteleri** (ilan verisi teknik olarak hazır, ofis izin verirse bağlamak kolay): northcyprusinternational.com (RealHomes), easyhomecy.com (Houzez), nexuscyprus.com, luxurylifepropertycyprus.com, kavanlaryapi.com (WP Residence), carringtoncyprus.com, evergreencyprus.com, henrycharlesestates.com, unwinestates.com, property-stop-north-cyprus.com (Homeo).

## Teklif önerisi (arama sırası)

1. NorthernLAND: "837 birimlik stok listeniz AdaCasa'da proje sayfası olarak 5 dilde, otomatik güncel."
2. RSS'i olan 14 ofis: "Hiçbir şey yapmanıza gerek yok; sitenize eklediğiniz ilan AdaCasa'da da çıkar. Kurucu üye 12 ay ücretsiz."
3. Rightmove'a gönderenler: "Rightmove'a gönderdiğiniz akışın aynısını bize de açın."

Ham sonuçlar: `xml-sonuc.jsonl` (geçici klasörde). Taranan tüm alan adları ve şehirleri: `ofis-domainleri.tsv`.
