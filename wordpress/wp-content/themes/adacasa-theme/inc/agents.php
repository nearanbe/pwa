<?php
/**
 * "Emlakçılar İçin" sayfası içeriği (/tr/emlakcilar-icin/, /en/for-agents/).
 * Kaynak: docs/emlakci-rehberi.html (basılı rehber 3.2). Şimdilik Türkçe ve İngilizce; diğer diller İngilizce metni gösterir
 * ve kanonik adres İngilizce sayfadır.
 */
if (!defined('ABSPATH')) {
    exit;
}

const AE_AGENTS_PDF = 'https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-Emlakci-Rehberi-v21.pdf';
const AE_AGENTS_PDF_EN = 'https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-Agents-Guide-EN-v11.pdf';
const AE_CRM_PDF = 'https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-CRM-Pro-v2.pdf';

/** Emlakçı rehberi PDF'i: her dilin kendi dosyası ve düğme yazısı. */
function ae_guide_pdf(string $lang): array
{
    $u = 'https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-Agents-Guide';
    $x = [
        'tr' => [AE_AGENTS_PDF, 'Rehberi indirin (PDF)'],
        'en' => [AE_AGENTS_PDF_EN, 'Download the guide (PDF)'],
        'ru' => [$u . '-RU-v11.pdf', 'Скачать руководство (PDF)'],
        'de' => [$u . '-DE-v11.pdf', 'Leitfaden herunterladen (PDF)'],
        'ar' => [$u . '-AR-v11.pdf', 'تنزيل الدليل (PDF)'],
    ];
    return $x[$lang] ?? $x['en'];
}

/** Z broşür (basılı tanıtım) PDF'i: her dilin kendi dosyası ve düğme yazısı. */
function ae_brochure_pdf(string $lang): array
{
    $u = 'https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-Z-Brochure';
    $x = [
        'tr' => ['https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-Z-Brosur-v18.pdf', 'Broşür (PDF)'],
        'en' => [$u . '-EN-v11.pdf', 'Brochure (PDF)'],
        'ru' => [$u . '-RU-v11.pdf', 'Брошюра (PDF)'],
        'de' => [$u . '-DE-v11.pdf', 'Broschüre (PDF)'],
        'ar' => [$u . '-AR-v11.pdf', 'الكتيّب (PDF)'],
    ];
    return $x[$lang] ?? $x['en'];
}

/** İnşaat firmaları (proje) rehberi PDF'i: her dilin kendi dosyası ve düğme yazısı. */
function ae_dev_pdf(string $lang): array
{
    $u = 'https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-Developers-Guide';
    $x = [
        'tr' => ['https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-Insaat-Firmalari-Rehberi.pdf', 'İnşaat firmaları rehberi (PDF)'],
        'en' => [$u . '-EN.pdf', 'Guide for developers (PDF)'],
        'ru' => [$u . '-RU.pdf', 'Для застройщиков (PDF)'],
        'de' => [$u . '-DE.pdf', 'Für Bauträger (PDF)'],
        'ar' => [$u . '-AR.pdf', 'لشركات التطوير (PDF)'],
    ];
    return $x[$lang] ?? $x['en'];
}

/** CRM Pro tanıtım PDF'i: her dilin kendi dosyası ve düğme yazısı. */
function ae_crm_pdf(string $lang): array
{
    $u = 'https://adacasa.com/wp-content/uploads/2026/12/AdaCasa-CRM-Pro';
    $x = [
        'tr' => [AE_CRM_PDF, 'CRM Pro tanıtımı (PDF)'],
        'en' => [$u . '-EN-v2.pdf', 'CRM Pro overview (PDF)'],
        'ru' => [$u . '-RU-v2.pdf', 'Обзор CRM Pro (PDF)'],
        'de' => [$u . '-DE-v2.pdf', 'CRM Pro im Überblick (PDF)'],
        'ar' => [$u . '-AR-v2.pdf', 'نظرة على CRM Pro (PDF)'],
    ];
    return $x[$lang] ?? $x['en'];
}

/** Rusça, Almanca, Arapça metinleri (inc/agents-{dil}.php, aynı yapıda düz metin) {tr,en} yapraklarına ekler. */
function ae_agents_merge(array &$node, $tr, string $lang): void
{
    if (isset($node['tr']) && is_string($node['tr'])) {
        if (is_string($tr) && $tr !== '') {
            $node[$lang] = $tr;
        }
        return;
    }
    if (!is_array($tr)) {
        return;
    }
    foreach ($node as $k => &$v) {
        if (is_array($v) && array_key_exists($k, $tr)) {
            ae_agents_merge($v, $tr[$k], $lang);
        }
    }
}

function ae_agents(): array
{
    static $a = null;
    if ($a !== null) {
        return $a;
    }
    $a = ae_agents_base();
    foreach (['ru', 'de', 'ar'] as $l) {
        $file = __DIR__ . '/agents-' . $l . '.php';
        if (is_file($file)) {
            $x = include $file;
            if (is_array($x)) {
                ae_agents_merge($a, $x, $l);
            }
        }
    }
    return $a;
}

function ae_agents_base(): array
{
    return [
        'title' => ['tr' => 'Emlakçılar İçin AdaCasa', 'en' => 'AdaCasa for Estate Agents'],
        'h1' => ['tr' => 'İlanı bir kez girin. Her yerde, beş dilde yayında olsun.', 'en' => 'Enter a listing once. Have it live everywhere, in five languages.'],
        'sub' => [
            'tr' => 'Emlak ofisleri, inşaat firmaları ve danışmanlar için: ilanınızı Telegram’dan yazarak ya da sesli mesajla verin; çeviri, diğer ilan sitelerine aktarım ve sosyal medya paylaşımını sistem yapsın. Uygun fiyatlı paketler; ilk 100 emlak danışmanı 🏅 kurucu üye olur, ilk 100 ofis ve inşaat firması da Premium paketi 12 ay ücretsiz kullanır.',
            'en' => 'For estate agencies, developers and consultants: list by typing or sending a voice message on Telegram; the system handles translation, transfer to other listing portals and social media posting. Affordable packages; the first 100 real estate agents become 🏅 founding members, and the first 100 agencies and developers also get Premium free for 12 months.',
        ],
        'promo_h' => ['tr' => '🏅 İlk 100 emlak danışmanı kurucu üye, ilk 100 firmaya Premium 12 ay ücretsiz', 'en' => '🏅 First 100 agents become founding members; Premium free for 12 months for the first 100 firms'],
        'promo' => [
            'tr' => 'Emlak danışmanı olarak kaydolan ilk 100 üye 🏅 kurucu üye olur; onlar ve ilk 100 emlak ofisi ile inşaat firması, Premium paketi (aylık 59 sterlin değerinde) 12 ay boyunca ücretsiz kullanır: sınırsız ilan, beş dilde çeviri, Telegram’dan ilan, diğer ilan sitelerine aktarım, Facebook ve Instagram’da otomatik paylaşım. Taahhüt yok, kart bilgisi istenmez. Süre bitmeden 30 gün önce haber veririz; devam edip etmemek size kalır, devam etmezseniz ilanlarınız yayında kalır, yalnızca yeni ilan ekleme ve paket özellikleri durur. Vitrin (öne çıkarma) seçenekleri teklife dahil değildir. Kurucu danışmanlar profillerinde “Kurucu Üye” rozeti taşır; firmalar belgelerini yükleyip onaylatarak ✔ Doğrulanmış firma rozeti alır.',
            'en' => 'The first 100 members registering as real estate agents become 🏅 founding members; they and the first 100 agencies and developers use the Premium package (worth £59 a month) free for 12 months: unlimited listings, translation into five languages, listing via Telegram, transfer to other listing portals, automatic Facebook and Instagram posting. No contract, no card required. We will tell you 30 days before it ends; staying is your choice, and if you leave your listings stay live; only adding new listings and package features stop. Featured placement options are not included. Founding agents carry a “Founding Member” badge on their profile; firms earn the ✔ Verified firm badge by uploading their documents for approval.',
        ],
        'demo' => [
            'tr' => 'Sitemiz yeni yayına girdi; şu an gördüğünüz ilanlar sistemi tanıtmak için hazırlanmış demo ilanlardır. İlk gerçek ilanları almadan önce sahadaki emlakçıların görüşleri bizim için çok değerli.',
            'en' => 'The site has just launched; the listings you currently see are demo listings prepared to showcase the system. Before taking on the first real listings, the views of agents in the field are very valuable to us.',
        ],
        'cta_register' => ['tr' => 'Kayıt olun', 'en' => 'Register'],
        'cta_wa' => ['tr' => 'WhatsApp’tan yazın', 'en' => 'Message us on WhatsApp'],
        'cta_pdf' => ['tr' => 'Rehberi indirin (PDF)', 'en' => 'Download the guide (PDF)'],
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
            [['tr' => 'Ofisler arası paylaşım (MLS)', 'en' => 'Agent network (MLS)'],
             ['tr' => 'Portföyünüzü diğer AdaCasa ofisleriyle paylaşın, komisyonu baştan belirleyin (ör. %50). Müşterinizin aradığı ev başka bir ofisteyse sistem eşleştirir ve size haber verir; iki ofis kabul edince iletişim bilgileri açılır. İsterseniz ilanı herkese değil yalnız havuzdaki ofislere gösterin: sessiz satış, fiyatı açıklanmayan özel portföy. Ek ücret yok.', 'en' => 'Share your portfolio with other AdaCasa agencies and set the commission split up front (e.g. 50%). When the home your client wants sits with another agency, the system matches it and tells you; once both agencies accept, contact details are shared. You can also show a listing only to agencies in the pool, not the public: quiet sales and off-market portfolio. No extra charge.']],
            [['tr' => 'CRM Pro: hiçbir müşteriyi kaçırmayın', 'en' => 'CRM Pro: never lose a client'],
             ['tr' => 'Her talep anında telefonunuza ve Telegram’ınıza gelir, otomatik olarak satış panonuza düşer. Kimi ne zaman arayacağınızı sistem hatırlatır; yeni bir ilan müşterinin aradığına uyduğunda size haber verir ve müşterinin dilinde WhatsApp mesajını hazırlar. Telegram’a sesli mesajla müşteri ekleyin. (Premium)', 'en' => 'Every enquiry reaches your phone and Telegram instantly and lands on your sales board. The system reminds you who to call and when; when a new listing matches what a client wants, it tells you and prepares the WhatsApp message in the client’s language. Add clients by voice message on Telegram. (Premium)']],
            [['tr' => 'Kira ve günlük kiralık takibi', 'en' => 'Rent and holiday-let tracking'],
             ['tr' => 'Yönettiğiniz kiralıkların ödeme gününü sistem takip eder, geciken kirayı bildirir, kiracıya kendi dilinde hatırlatma hazırlar, ev sahibine yıllık özet çıkarır. Günlük kiralıklarda diğer rezervasyon sitelerinin takvimleri tek ekranda; çifte rezervasyon uyarısı. (Premium)', 'en' => 'The system tracks payment days for the rentals you manage, flags late rent, prepares a reminder in the tenant’s language and a yearly summary for the owner. Holiday lets: calendars from other booking sites on one screen, with double-booking warnings. (Premium)']],
            [['tr' => 'Güven veren, güncel ilan', 'en' => 'Trusted, up-to-date listings'],
             ['tr' => 'Tapu ya da yetki belgesiyle “✔ Doğrulanmış ilan” rozeti. Ayda bir “hâlâ satışta mı?” teyidiyle ilanlarınız hep güncel görünür.', 'en' => 'A “✔ Verified listing” badge with a title deed or mandate. A monthly “still available?” check keeps your listings current.']],
            [['tr' => 'İlan girdikçe puan kazanın', 'en' => 'Earn points as you list'],
             ['tr' => '14 gün yayında kalan her ilana 10 puan, en az 8 fotoğraf ve video/360° ya da ayrıntılı açıklaması olan ilana +5 puan. 1 puan = £0,10: vitrin hizmetlerinin tamamını, paketlerin yarısına kadarını puanla ödersiniz. Ofis ekibinizin ilanlarından gelen puan ofis hesabında toplanır.', 'en' => 'Every listing that stays live for 14 days earns 10 points; listings with at least 8 photos plus video/360° or a detailed description earn +5. 1 point = £0.10: pay for promotions in full and up to half of a package with points. Points from your team’s listings collect in the office account.']],
        ],
        'how_h' => ['tr' => 'Nasıl çalışır?', 'en' => 'How it works'],
        'how' => [
            [['tr' => 'Üye olun', 'en' => 'Register'], ['tr' => 'Emlak ofisi, inşaat firması, bireysel danışman ya da mülk sahibi olarak kayıt olun; Google ya da Facebook ile de olur.', 'en' => 'Sign up as an agency, developer, consultant or owner; Google or Facebook sign-in also works.']],
            [['tr' => 'Vitrin sayfanızı hazırlayın', 'en' => 'Set up your showcase page'], ['tr' => 'Logonuz, adresiniz, ruhsat numaranız ve sosyal medya hesaplarınız; kartvizitinizde kullanabileceğiniz kendi vitrin adresiniz.', 'en' => 'Your logo, address, licence number and social accounts, plus your own showcase address for your business card.']],
            [['tr' => 'Telegram’ı bağlayın', 'en' => 'Connect Telegram'], ['tr' => 'Panelim → Telegram’ı bağla. Fotoğrafları gönderin, bilgileri yazın ya da söyleyin, “İlanı hazırla”ya basın. Eksik bilgi varsa bot sorar; /bilgi ile gerekli ve önerilen bilgileri görürsünüz.', 'en' => 'Panel → Connect Telegram. Send photos, type or say the details and tap “Prepare listing”. The bot asks for anything missing; /info lists required and recommended details.']],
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
            [['tr' => 'Gelen müşteri', 'en' => 'Incoming clients'], ['tr' => 'WhatsApp, telefon, not defteri', 'en' => 'WhatsApp, phone, notebook'], ['tr' => 'Satış panosu, görev hatırlatma, uyan ilan önerisi', 'en' => 'Sales board, task reminders, matching listings suggested']],
            [['tr' => 'Aradığını bulamayan alıcı', 'en' => 'Buyer who finds nothing'], ['tr' => 'Siteden çıkar, kaybolur', 'en' => 'Leaves and is lost'], ['tr' => 'Emlak talebi tüm ofislere gelir', 'en' => 'Their request reaches every agency']],
        ],
        'pk_h' => ['tr' => 'Paketler ve fiyatlar', 'en' => 'Packages and prices'],
        'pk_p' => [
            'tr' => 'Fiyatlarımız açık: gizli ücret, taahhüt ve otomatik yenileme yok. Standart ya da Premium bitince ilanlarınız yayında kalır (Basic’te 180 gün daha); yalnızca yeni ilan ekleme ve paket özellikleri durur.',
            'en' => 'Our prices are public: no hidden fees, no contract and no automatic renewal. When Standard or Premium ends your listings stay live (180 more days after Basic); only adding new listings and package features stop.',
        ],
        'svc_p' => [
            'tr' => 'Çekim hizmetlerimiz: profesyonel fotoğraf, drone, tanıtım videosu, 360° sanal tur ve kat planı; çekimler doğrudan ilanınıza eklenir. Premium üyelere %10 indirim.',
            'en' => 'Our photography services: professional photos, drone, promo video, 360° virtual tour and floor plan, added straight to your listing. 10% off for Premium members.',
        ],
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
