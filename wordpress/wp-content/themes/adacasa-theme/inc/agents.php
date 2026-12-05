<?php
/**
 * "Emlakçılar İçin" sayfası içeriği (/tr/emlakcilar-icin/, /en/for-agents/).
 * Kaynak: docs/emlakci-rehberi.html (basılı rehber 3.2). Şimdilik Türkçe ve İngilizce; diğer diller İngilizce metni gösterir
 * ve kanonik adres İngilizce sayfadır.
 */
if (!defined('ABSPATH')) {
    exit;
}

const AE_AGENTS_PDF = 'https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-Emlakci-Rehberi-v4.pdf';

function ae_agents(): array
{
    return [
        'title' => ['tr' => 'Emlakçılar İçin AdaCasa', 'en' => 'AdaCasa for Estate Agents'],
        'h1' => ['tr' => 'İlanı bir kez girin. Her yerde, beş dilde yayında olsun.', 'en' => 'Enter a listing once. Have it live everywhere, in five languages.'],
        'sub' => [
            'tr' => 'Emlak ofisleri, inşaat firmaları ve danışmanlar için: ilanınızı Telegram’dan yazarak ya da sesli mesajla verin; çeviri, diğer ilan sitelerine aktarım ve sosyal medya paylaşımını sistem yapsın. İlan vermek ücretsiz.',
            'en' => 'For estate agencies, developers and consultants: list by typing or sending a voice message on Telegram; the system handles translation, transfer to other listing portals and social media posting. Listing is free.',
        ],
        'promo_h' => ['tr' => '🏅 Kurucu üye teklifi: ilk 100 üyeye 12 ay ücretsiz', 'en' => '🏅 Founding member offer: 12 months free for the first 100 members'],
        'promo' => [
            'tr' => 'İlk 100 üye, normalde paketli olan özellikleri 12 ay boyunca ücretsiz kullanır: diğer ilan sitelerine aktarım, Facebook ve Instagram’da otomatik paylaşım, Telegram’dan ilan. Taahhüt yok, kart bilgisi istenmez. İleride ücretli plana geçersek 30 gün önceden haber veririz; devam edip etmemek size kalır. Vitrin (öne çıkarma) seçenekleri bu teklife dahil değildir. Kurucu üyeler profillerinde “Kurucu Üye” rozeti taşır.',
            'en' => 'The first 100 members get the features normally in paid packages free for 12 months: transfer to other listing portals, automatic Facebook and Instagram posting, listing via Telegram. No contract, no card required. If we introduce a paid plan later, we will tell you 30 days in advance; staying is your choice. Featured placement options are not included. Founding members carry a “Founding Member” badge on their profile.',
        ],
        'demo' => [
            'tr' => 'Sitemiz yeni yayına girdi; şu an gördüğünüz ilanlar sistemi tanıtmak için hazırlanmış demo ilanlardır. İlk gerçek ilanları almadan önce sahadaki emlakçıların görüşleri bizim için çok değerli.',
            'en' => 'The site has just launched; the listings you currently see are demo listings prepared to showcase the system. Before taking on the first real listings, the views of agents in the field are very valuable to us.',
        ],
        'cta_register' => ['tr' => 'Ücretsiz kayıt olun', 'en' => 'Register free'],
        'cta_wa' => ['tr' => 'WhatsApp’tan yazın', 'en' => 'Message us on WhatsApp'],
        'cta_pdf' => ['tr' => 'Rehberi indirin (PDF)', 'en' => 'Download the guide (PDF, Turkish)'],
        'why_h' => ['tr' => 'Neden AdaCasa?', 'en' => 'Why AdaCasa?'],
        'why_p' => [
            'tr' => 'Emlakçının en çok vaktini alan işler: aynı ilanı birçok yere tek tek girmek, yabancı müşteriye kendi dilinde cevap vermek ve gelen müşteriyi takip etmek. AdaCasa bu işleri sizin yerinize yapar.',
            'en' => 'What takes an agent’s time: entering the same listing on many portals, answering foreign clients in their language and following up every enquiry. AdaCasa does this work for you.',
        ],
        'why' => [
            [['tr' => 'Telegram’dan ilan, sesli mesajla da', 'en' => 'List from Telegram, even by voice'],
             ['tr' => 'Bilgisayar başında form form ilan girmenize gerek yok. Fotoğrafları gönderin, birkaç cümle yazın ya da sesli mesajla anlatın; ilanınız birkaç dakikada beş dilde hazır olur.', 'en' => 'No more typing listings into forms. Send the photos, write a few sentences or record a voice message; your listing is ready in five languages within minutes.']],
            [['tr' => 'Tek tıkla diğer ilan sitelerine', 'en' => 'One click to other portals'],
             ['tr' => 'Tarayıcı eklentimiz ilanınızı Kıbrıs’ta bilinen diğer ilan sitelerine aktarır: formu doldurur, sayfaları ilerletir, fotoğrafları yükler. Ödeme ve “Yayınla” adımında durur, son karar sizin.', 'en' => 'Our browser extension transfers your listing to other well-known Cyprus portals: it fills in the form, moves through the pages and uploads the photos. It stops at payment and “publish”; the final click is yours.']],
            [['tr' => 'Beş dil: TR · EN · RU · DE · AR', 'en' => 'Five languages: TR · EN · RU · DE · AR'],
             ['tr' => 'İlanınız Türkçe, İngilizce, Rusça, Almanca ve Arapça, her dilin kendi adresinde yayınlanır; Google’da her dilde ayrı görünür.', 'en' => 'Your listing is published in Turkish, English, Russian, German and Arabic, each on its own address, and appears separately on Google in every language.']],
            [['tr' => 'Emlak talepleri size gelir', 'en' => 'Property requests come to you'],
             ['tr' => 'Sitede aradığını bulamayan alıcı emlak talebi bırakır; adı, telefonu ve ne aradığı tüm kayıtlı ofislere aynı anda gider. Hızlı dönen kazanır.', 'en' => 'Buyers who can’t find what they need leave a request; their name, phone and wishes go to every registered agency at once. The fastest reply wins.']],
            [['tr' => 'Hiçbir müşteriyi kaçırmayın', 'en' => 'Never miss a client'],
             ['tr' => 'Her talep anında telefonunuza, Telegram’ınıza ve e-postanıza gelir. Panelde müşteri notu, durumu ve 1 gün / 1 saat / 5 dakika önce hatırlatma.', 'en' => 'Every enquiry reaches your phone, Telegram and email instantly. In your panel: client notes, status and reminders 1 day, 1 hour and 5 minutes before.']],
            [['tr' => 'Güven veren, güncel ilan', 'en' => 'Trusted, up-to-date listings'],
             ['tr' => 'Tapu ya da yetki belgesiyle “✔ Doğrulanmış ilan” rozeti. Ayda bir “hâlâ satışta mı?” teyidiyle ilanlarınız hep güncel görünür.', 'en' => 'A “✔ Verified listing” badge with a title deed or mandate. A monthly “still available?” check keeps your listings current.']],
        ],
        'how_h' => ['tr' => 'Nasıl çalışır?', 'en' => 'How it works'],
        'how' => [
            [['tr' => 'Üye olun', 'en' => 'Register'], ['tr' => 'Emlak ofisi, inşaat firması, bireysel danışman ya da mülk sahibi olarak kayıt olun; Google ya da Facebook ile de olur.', 'en' => 'Sign up as an agency, developer, consultant or owner; Google or Facebook sign-in also works.']],
            [['tr' => 'Vitrin sayfanızı hazırlayın', 'en' => 'Set up your showcase page'], ['tr' => 'Logonuz, adresiniz, ruhsat numaranız ve sosyal medya hesaplarınız; kartvizitinizde kullanabileceğiniz kendi vitrin adresiniz.', 'en' => 'Your logo, address, licence number and social accounts, plus your own showcase address for your business card.']],
            [['tr' => 'Telegram’ı bağlayın', 'en' => 'Connect Telegram'], ['tr' => 'Panelim → Telegram’ı bağla. Fotoğrafları gönderin, bilgileri yazın ya da söyleyin, “İlanı hazırla”ya basın. Eksik bilgi varsa bot sorar; /bilgi ile gerekli ve önerilen bilgileri görürsünüz.', 'en' => 'Panel → Connect Telegram. Send photos, type or say the details and tap “Prepare listing”. The bot asks for anything missing; /bilgi lists required and recommended details.']],
            [['tr' => 'Tek cümleyle güncelleyin', 'en' => 'Update with one sentence'], ['tr' => '“Fiyat 175.000 sterlin”, “eşyalı, otopark da var”, “satıldı”: beş dildeki metin birlikte güncellenir.', 'en' => '“Price 175,000 pounds”, “furnished, with parking”, “sold”: all five languages update together.']],
            [['tr' => 'Diğer sitelere aktarın', 'en' => 'Transfer to other portals'], ['tr' => 'Eklentiden ilanı seçin → Aktar. Form ve fotoğraflar dolar; kontrol edip yayınlarsınız. SMS kodu gerekirse Telegram botu sorar.', 'en' => 'Pick the listing in the extension → Transfer. The form and photos are filled in; you check and publish. If an SMS code is needed, the Telegram bot asks for it.']],
            [['tr' => 'Ekibinizi kurun', 'en' => 'Build your team'], ['tr' => 'Danışmanlarınızı davet edin; ilanlar ofisin portföyünde kalır, paketinizi ekiple paylaşırsınız.', 'en' => 'Invite your consultants; listings stay in the agency’s portfolio and your package is shared with the team.']],
        ],
        'buyer_h' => ['tr' => 'Alıcının gördüğü', 'en' => 'What buyers see'],
        'buyer' => [
            [['tr' => 'Kendi dilinde, kendi para biriminde', 'en' => 'Their language, their currency'], ['tr' => 'Sterlin, euro, dolar ya da güncel kurla TL.', 'en' => 'Pounds, euros, dollars or Turkish lira at the current rate.']],
            [['tr' => 'Toplam maliyet', 'en' => 'Total cost'], ['tr' => 'Satılıkta tapu harcı, KDV, damga, avukat, trafo; kiralıkta taşınma maliyeti (peşin kira, depozito, komisyon, aidat).', 'en' => 'For sale: transfer fee, VAT, stamp duty, lawyer, transformer; for rent: move-in cost (advance rent, deposit, commission, fees).']],
            [['tr' => 'Fiyat düştü ve kayıtlı arama bildirimi', 'en' => 'Price-drop and saved-search alerts'], ['tr' => 'Fiyatı indirdiğiniz ya da aranan kriterde ilan eklediğiniz an ilgilenen alıcıya bildirim gider.', 'en' => 'Interested buyers are notified the moment you cut a price or add a matching listing.']],
            [['tr' => 'Akıllı arama', 'en' => 'Smart search'], ['tr' => '“Girne’de denize yakın bahçeli 2+1” gibi cümleyle arama, beş dilde.', 'en' => 'Search in plain sentences such as “2-bed with garden near the sea in Kyrenia”, in five languages.']],
            [['tr' => 'Görüntülü gezi, 360° ve sanal eşya', 'en' => 'Video tours, 360° and virtual staging'], ['tr' => 'Yurt dışındaki alıcı görüntülü gezi ister; boş odalar için etiketli eşyalı görünüm.', 'en' => 'Buyers abroad can request a video viewing; empty rooms can be shown furnished, clearly labelled.']],
            [['tr' => 'Kolay iletişim', 'en' => 'Easy contact'], ['tr' => 'Telefon, ilan numaralı hazır WhatsApp mesajı, mesaj formu; ofis kartınızda logonuz ve diğer ilanlarınız.', 'en' => 'Phone, a ready WhatsApp message with the listing number and a contact form; your logo and other listings on your agency card.']],
        ],
        'cmp_h' => ['tr' => 'Elle mi, AdaCasa ile mi?', 'en' => 'By hand or with AdaCasa?'],
        'cmp_cols' => [['tr' => 'İş', 'en' => 'Task'], ['tr' => 'Elle', 'en' => 'By hand'], ['tr' => 'AdaCasa ile', 'en' => 'With AdaCasa']],
        'cmp' => [
            [['tr' => 'İlan metni ve çeviri', 'en' => 'Text and translation'], ['tr' => 'Her dil, her site için tekrar yazılır', 'en' => 'Rewritten for every language and portal'], ['tr' => 'Bir kez; beş dile otomatik', 'en' => 'Once; five languages automatically']],
            [['tr' => 'İlan girmek', 'en' => 'Entering a listing'], ['tr' => 'Bilgisayar başında form form', 'en' => 'Form after form at a computer'], ['tr' => 'Telegram’dan yazı ya da sesli mesaj', 'en' => 'Text or voice message on Telegram']],
            [['tr' => 'Diğer ilan siteleri', 'en' => 'Other portals'], ['tr' => 'Alan alan doldurulur', 'en' => 'Filled in field by field'], ['tr' => 'Tek tıkla aktarım, siz onaylarsınız', 'en' => 'One-click transfer, you approve']],
            [['tr' => 'Facebook / Instagram', 'en' => 'Facebook / Instagram'], ['tr' => 'Ayrı ayrı hazırlanıp paylaşılır', 'en' => 'Prepared and posted separately'], ['tr' => 'Yayına girince otomatik', 'en' => 'Automatic on publishing']],
            [['tr' => 'Gelen müşteri', 'en' => 'Incoming clients'], ['tr' => 'WhatsApp, telefon, not defteri', 'en' => 'WhatsApp, phone, notebook'], ['tr' => 'Tek liste, not, durum, hatırlatma', 'en' => 'One list, notes, status, reminders']],
            [['tr' => 'Aradığını bulamayan alıcı', 'en' => 'Buyer who finds nothing'], ['tr' => 'Siteden çıkar, kaybolur', 'en' => 'Leaves and is lost'], ['tr' => 'Emlak talebi tüm ofislere gelir', 'en' => 'Their request reaches every agency']],
        ],
        'pk_h' => ['tr' => 'Ne ücretsiz, ne paketli?', 'en' => 'What is free, what is in packages?'],
        'free_h' => ['tr' => 'Her zaman ücretsiz', 'en' => 'Always free'],
        'free' => [
            'tr' => 'Sınırsız ilan · beş dilde otomatik çeviri · Telegram’dan yazılı ve sesli ilan · emlak talepleri · müşteri takibi ve hatırlatmalar · doğrulanmış ilan rozeti · sanal eşya · görüntülü gezi talepleri · 360° tur · ofis ekibi.',
            'en' => 'Unlimited listings · automatic translation into five languages · text and voice listings via Telegram · property requests · client tracking and reminders · verified listing badge · virtual staging · video viewing requests · 360° tours · agency team.',
        ],
        'paid_h' => ['tr' => 'Paketli (ilk 100 kurucu üyeye 12 ay ücretsiz; vitrin hariç)', 'en' => 'In packages (free for 12 months for the first 100 founding members; featured placement excluded)'],
        'paid' => [
            'tr' => 'Diğer ilan sitelerine aktarım · Facebook ve Instagram’da otomatik paylaşım · vitrin seçenekleri (ana sayfa, kategori, acil, öne çıkar).',
            'en' => 'Transfer to other listing portals · automatic Facebook and Instagram posting · featured placement (home page, category, urgent, highlight).',
        ],
        'pk_link' => ['tr' => 'Paketleri ve fiyatları görün', 'en' => 'See packages and prices'],
        'start_h' => ['tr' => 'Bugün başlayın', 'en' => 'Start today'],
        'start' => [
            ['tr' => 'Kayıt olun ve hesap türünüzü seçin.', 'en' => 'Register and choose your account type.'],
            ['tr' => 'Panelim → Telegram’ı bağla.', 'en' => 'Panel → Connect Telegram.'],
            ['tr' => 'İlk ilanınızın fotoğraflarını gönderin; bilgileri yazın ya da söyleyin.', 'en' => 'Send the photos of your first listing; type or say the details.'],
        ],
        'start_p' => [
            'tr' => 'Önerileriniz ve sorularınız için bize WhatsApp’tan yazın; uygun bir zamanınızda ofisinize ziyarete de gelebiliriz.',
            'en' => 'Send us your suggestions and questions on WhatsApp; we are also happy to visit your office at a convenient time.',
        ],
        'nav' => ['tr' => 'Emlakçılar İçin', 'en' => 'For Agents'],
    ];
}
