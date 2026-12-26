<?php
/**
 * Ücretli ilan modeli (1.23.0, kullanıcı kararı 05.12.2026).
 *
 * Planlar (fiyatlar Emlak → Paketler'den değiştirilebilir; kod ↔ paket eşleşmesi ec_pkg_codes seçeneğinde):
 *   tek          Tek İlan       £10   180 gün, 1 ilan               listing, telegram   (1.39: yalnız ev sahiplerine satılır)
 *   basic        Basic Paket    £19  aylık, aynı anda 10 ilan    listing, telegram, live_cap (07.12 kullanıcı kararı; yıllık £190)
 *   standart     Standart Paket £39  aylık, sınırsız ilan         listing, telegram
 *   premium      Premium Paket  £59  aylık, sınırsız ilan         listing, telegram, syndication, social
 *   standart_yil Standart yıllık £390 (2 ay bedava)
 *   premium_yil  Premium yıllık  £590 (2 ay bedava)
 * Kurucu üye (ilk 100 emlak ofisi / inşaat firması / danışman): 12 ay Premium ücretsiz (founding.php).
 *
 * Proje paketleri (1.24.0): her paket 1 proje içindir (quota 1; usage.listing_id = EC_PROJECT_USAGE + proje no).
 *   proje             Proje Standart  £119/ay   project
 *   proje_premium     Proje Premium   £199/ay   project, project_plus (ana sayfada ve listenin başında öne çıkar)
 *   proje_yil         £1.190/yıl      proje_premium_yil £1.990/yıl
 *   İlk proje hediyesi: Proje Standart 3 ay ücretsiz (üye başına bir kez, ec_kurucu_proje): kurucu üyeler + lansman (toplam ilk 10).
 *
 * Yayın kapısı: bir ilan yayına (ya da onaya) çıkarken üyenin "listing" özellikli geçerli bir paketi olmalı.
 *   Taslak kaydetmek serbest. Zaten yayında olan ilanı düzenlemek serbest. Yönetici ve muaf hesaplar
 *   (ec_paket_muaf: site sahibinin kendi hesapları) ile demo hesapları kapıdan geçmez.
 *   Kapı ec_listing_create / ec_listing_update içinde çalışır; panel, Telegram, XML, eklenti hepsi aynı kuralı izler.
 * Süre bitimi (05.12 kullanıcı kararı "B"): Standart / Premium / kurucu (sınırsız, quota 0) paketle yayına çıkmış
 *   ilanlar paket bitince YAYINDA KALIR; yalnızca yeni ilan ekleme ve paket özellikleri (aktarım, sosyal) durur.
 *   Bu ilanlar teyitte pasife düşse bile paketsiz yeniden yayına alınabilir (ec_listing_kept).
 *   Yalnızca Tek İlan (sınırlı kota) süresi bitince ilan günlük görevde "passive" olur (silinmez), ec_pkg_paused'a
 *   yazılır ve yeni paketle kendiliğinden yayına döner.
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_paid_listing_on(): bool
{
    return (bool) get_option('ec_ucretli_ilan', 1);
}

/** Plan tanımları (görünen adlar ve içerik 5 dilde) */
function ec_plans(): array
{
    static $plans = null;
    if ($plans !== null) {
        return $plans;
    }
    $std = [
        'tr' => ['Sınırsız ilan', 'Beş dilde otomatik çeviri (TR, EN, RU, DE, AR)', 'Telegram’dan yazılı ve sesli ilan', 'Vitrin sayfanız + kendi sitenize ilan vitrini', 'XML ile toplu ilan aktarma', 'Emlak talepleri ve müşteri takibi', 'Ofisler arası paylaşım (MLS)', 'İlan istatistiği ve aylık rapor', 'Doğrulanmış ilan rozeti, sanal eşya, 360° tur', 'Ofis ekibi (danışmanlarınız paketinizi kullanır)'],
        'en' => ['Unlimited listings', 'Automatic translation into five languages (TR, EN, RU, DE, AR)', 'Text and voice listings via Telegram', 'Your showcase page + listing widget for your own website', 'Bulk import via XML feed', 'Property requests and client tracking', 'Agent network (MLS)', 'Listing statistics and monthly report', 'Verified badge, virtual staging, 360° tours', 'Agency team (your consultants use your package)'],
        'ru' => ['Неограниченное число объявлений', 'Автоперевод на пять языков (TR, EN, RU, DE, AR)', 'Объявления через Telegram текстом и голосом', 'Ваша витрина + виджет объявлений для вашего сайта', 'Массовый импорт через XML', 'Запросы покупателей и учёт клиентов', 'Сеть агентств (MLS)', 'Статистика объявлений и ежемесячный отчёт', 'Значок «Проверено», виртуальная меблировка, 360°', 'Команда агентства (агенты пользуются вашим пакетом)'],
        'de' => ['Unbegrenzte Inserate', 'Automatische Übersetzung in fünf Sprachen (TR, EN, RU, DE, AR)', 'Inserate per Telegram, als Text oder Sprachnachricht', 'Ihre Vitrinen-Seite + Inserats-Widget für Ihre Website', 'Massenimport per XML-Feed', 'Suchanfragen von Käufern und Kundenverwaltung', 'Maklerverbund (MLS)', 'Inseratsstatistik und Monatsbericht', 'Verifiziert-Abzeichen, virtuelle Möblierung, 360°-Touren', 'Büroteam (Ihre Makler nutzen Ihr Paket)'],
        'ar' => ['إعلانات غير محدودة', 'ترجمة تلقائية إلى خمس لغات (TR, EN, RU, DE, AR)', 'إعلانات عبر تيليجرام نصاً أو صوتاً', 'صفحة واجهتك + أداة إعلانات لموقعك', 'استيراد جماعي عبر XML', 'طلبات المشترين ومتابعة العملاء', 'شبكة المكاتب (MLS)', 'إحصاءات الإعلانات وتقرير شهري', 'شارة «موثّق»، تأثيث افتراضي، جولات 360°', 'فريق المكتب (يستخدم وكلاؤك باقتك)'],
    ];
    $prem = [
        'tr' => ['Standart paketteki her şey', 'CRM Pro müşteri takibi: satış panosu, görev hatırlatmaları, uygun ilan eşleştirme, raporlar', 'Kira takibi ve günlük kiralık rezervasyon takvimi (diğer rezervasyon siteleriyle iCal eşitleme)', 'Diğer ilan sitelerine tek tıkla aktarım (tarayıcı eklentisi)', 'Facebook ve Instagram’da otomatik paylaşım', 'Hizmetlerde (çekim, drone, video) %10 indirim'],
        'en' => ['Everything in Standard', 'CRM Pro client tracking: sales board, task reminders, automatic listing matching, reports', 'Rent tracking and holiday-let booking calendar (iCal sync with other booking sites)', 'One-click transfer to other listing portals (browser extension)', 'Automatic Facebook and Instagram posting', '10% off our services (photo, drone, video)'],
        'ru' => ['Всё из пакета «Стандарт»', 'CRM Pro: воронка продаж, напоминания о задачах, подбор объявлений для клиентов, отчёты', 'Учёт арендной платы и календарь посуточной аренды (синхронизация iCal с другими сайтами бронирования)', 'Перенос на другие порталы в один клик (расширение браузера)', 'Автопубликация в Facebook и Instagram', 'Скидка 10% на услуги (фото, дрон, видео)'],
        'de' => ['Alles aus Standard', 'CRM Pro Kundenverwaltung: Verkaufsboard, Aufgaben-Erinnerungen, automatischer Objektabgleich, Berichte', 'Mietverwaltung und Buchungskalender für Ferienvermietung (iCal-Sync mit anderen Buchungsportalen)', 'Übertragung auf andere Portale mit einem Klick (Browser-Erweiterung)', 'Automatische Veröffentlichung auf Facebook und Instagram', '10 % Rabatt auf unsere Leistungen (Foto, Drohne, Video)'],
        'ar' => ['كل ما في الباقة القياسية', 'متابعة العملاء CRM Pro: لوحة المبيعات، تذكير بالمهام، مطابقة تلقائية للإعلانات، تقارير', 'متابعة الإيجارات وتقويم حجوزات الإيجار اليومي (مزامنة iCal مع مواقع الحجز الأخرى)', 'نقل بنقرة واحدة إلى مواقع الإعلانات الأخرى (إضافة المتصفح)', 'نشر تلقائي على فيسبوك وإنستغرام', 'خصم 10% على خدماتنا (تصوير، درون، فيديو)'],
    ];
    $basic = [
        'tr' => ['Aynı anda 10 ilan yayında (satılan/kaldırılan ilan yer açar)', 'Beş dilde otomatik çeviri (TR, EN, RU, DE, AR)', 'Telegram’dan yazılı ve sesli ilan', 'Vitrin sayfanız', 'Ofisler arası paylaşım (MLS): havuz, talepler, eşleşme', 'Alıcı mesajları ve talepleri size gelir', 'İlan istatistiği ve aylık rapor'],
        'en' => ['Up to 10 listings live at a time (sold/removed listings free a slot)', 'Automatic translation into five languages (TR, EN, RU, DE, AR)', 'Text and voice listings via Telegram', 'Your showcase page', 'Agent network (MLS): pool, requests, matching', 'Buyer messages and enquiries come to you', 'Listing statistics and monthly report'],
        'ru' => ['До 10 объявлений одновременно (проданные/снятые освобождают место)', 'Автоперевод на пять языков (TR, EN, RU, DE, AR)', 'Объявления через Telegram текстом и голосом', 'Ваша витрина', 'Сеть агентств (MLS): пул, запросы, подбор', 'Сообщения и запросы покупателей приходят вам', 'Статистика объявлений и ежемесячный отчёт'],
        'de' => ['Bis zu 10 Inserate gleichzeitig online (verkaufte/entfernte Inserate machen Platz frei)', 'Automatische Übersetzung in fünf Sprachen (TR, EN, RU, DE, AR)', 'Inserate per Telegram, als Text oder Sprachnachricht', 'Ihre Vitrinen-Seite', 'Maklerverbund (MLS): Pool, Suchaufträge, Abgleich', 'Nachrichten und Anfragen von Käufern gehen an Sie', 'Inseratsstatistik und Monatsbericht'],
        'ar' => ['حتى 10 إعلانات منشورة في الوقت نفسه (الإعلان المباع أو المحذوف يفسح مكاناً)', 'ترجمة تلقائية إلى خمس لغات (TR, EN, RU, DE, AR)', 'إعلانات عبر تيليجرام نصاً أو صوتاً', 'صفحة واجهتك', 'شبكة المكاتب (MLS): المجمع، الطلبات، المطابقة', 'تصلك رسائل المشترين وطلباتهم', 'إحصاءات الإعلانات وتقرير شهري'],
    ];
    $one = [
        'tr' => ['1 ilan, 180 gün (6 ay) yayında', 'Beş dilde otomatik çeviri', 'Telegram’dan yazılı ve sesli ilan', 'Alıcı mesajları ve talepleri size gelir'],
        'en' => ['1 listing, live for 180 days (6 months)', 'Automatic translation into five languages', 'Text and voice listing via Telegram', 'Buyer messages and enquiries come to you'],
        'ru' => ['1 объявление на 180 дней (6 месяцев)', 'Автоперевод на пять языков', 'Объявление через Telegram текстом и голосом', 'Сообщения и запросы покупателей приходят вам'],
        'de' => ['1 Inserat, 180 Tage (6 Monate) online', 'Automatische Übersetzung in fünf Sprachen', 'Inserat per Telegram, als Text oder Sprachnachricht', 'Nachrichten und Anfragen von Käufern gehen an Sie'],
        'ar' => ['إعلان واحد لمدة 180 يوماً (6 أشهر)', 'ترجمة تلقائية إلى خمس لغات', 'إعلان عبر تيليجرام نصاً أو صوتاً', 'تصلك رسائل وطلبات المشترين'],
    ];
    $pStd = [
        'tr' => ['1 proje, beş dilde proje sayfası (TR, EN, RU, DE, AR)', 'Daire stok tablosu: blok, kat, m², fiyat, satışta / opsiyonlu / satıldı', 'Ödeme planı adımları ve taksit hesaplayıcı', 'Tarihli inşaat günlüğü ve ilerleme çubuğu', 'Kat planları, broşür, video, harita ve yakın yerler', 'Talepler doğrudan size: WhatsApp, telefon, form — komisyon yok', 'Görüntülenme ve talep istatistiği'],
        'en' => ['1 project, project page in five languages (TR, EN, RU, DE, AR)', 'Unit stock table: block, floor, m², price, available / reserved / sold', 'Payment plan steps and instalment calculator', 'Dated construction log and progress bar', 'Floor plans, brochure, video, map and nearby places', 'Enquiries come straight to you: WhatsApp, phone, form — no commission', 'View and enquiry statistics'],
        'ru' => ['1 проект, страница на пяти языках (TR, EN, RU, DE, AR)', 'Таблица квартир: блок, этаж, м², цена, в продаже / бронь / продано', 'Этапы оплаты и калькулятор рассрочки', 'Журнал строительства с датами и шкала готовности', 'Планировки, брошюра, видео, карта и инфраструктура рядом', 'Заявки приходят напрямую вам: WhatsApp, телефон, форма — без комиссии', 'Статистика просмотров и заявок'],
        'de' => ['1 Projekt, Projektseite in fünf Sprachen (TR, EN, RU, DE, AR)', 'Einheitentabelle: Block, Etage, m², Preis, verfügbar / reserviert / verkauft', 'Zahlungsplan-Schritte und Ratenrechner', 'Datiertes Baufortschritts-Tagebuch mit Fortschrittsbalken', 'Grundrisse, Broschüre, Video, Karte und Umgebung', 'Anfragen direkt an Sie: WhatsApp, Telefon, Formular – ohne Provision', 'Aufruf- und Anfragestatistik'],
        'ar' => ['مشروع واحد، صفحة بخمس لغات (TR, EN, RU, DE, AR)', 'جدول الوحدات: المبنى، الطابق، م²، السعر، متاح / محجوز / مباع', 'مراحل خطة الدفع وحاسبة الأقساط', 'سجل بناء مؤرخ وشريط تقدم', 'مخططات الطوابق، كتيّب، فيديو، خريطة والأماكن القريبة', 'تصلك الطلبات مباشرة: واتساب، هاتف، نموذج — بلا عمولة', 'إحصاءات المشاهدات والطلبات'],
    ];
    $pm25 = [
        'tr' => ['25 mülke kadar, tek ekranda', 'Kira, aidat ve faturalar: ödendi / gecikti / eksik', 'Kiracı kartı, sözleşme, depozito, belgeler', 'Günlük kiralık takvimi + diğer rezervasyon siteleriyle eşitleme', 'Temizlik ve tamir işleri, temizlikçi bağlantısı', 'Telegram uyarıları ve her sabah özet', 'Ev sahibine aylık rapor (5 dilde)'],
        'en' => ['Up to 25 properties on one screen', 'Rent, service charges and bills: paid / late / short', 'Tenant card, contract, deposit, documents', 'Holiday-rental calendar + sync with other booking sites', 'Cleaning and repair jobs, cleaner link', 'Telegram alerts and a morning summary', 'Monthly owner report (in 5 languages)'],
        'ru' => ['До 25 объектов на одном экране', 'Аренда, обслуживание и счета: оплачено / просрочено / недоплата', 'Карточка арендатора, договор, депозит, документы', 'Календарь посуточной аренды + синхронизация с другими сайтами бронирования', 'Уборка и ремонт, ссылка для уборщика', 'Уведомления в Telegram и утренняя сводка', 'Ежемесячный отчёт владельцу (на 5 языках)'],
        'de' => ['Bis zu 25 Immobilien auf einem Bildschirm', 'Miete, Hausgeld und Rechnungen: bezahlt / überfällig / offen', 'Mieterkarte, Vertrag, Kaution, Dokumente', 'Ferienvermietungs-Kalender + Abgleich mit anderen Buchungsportalen', 'Reinigungs- und Reparaturaufträge, Link für Reinigungskräfte', 'Telegram-Hinweise und Morgenübersicht', 'Monatlicher Eigentümerbericht (in 5 Sprachen)'],
        'ar' => ['حتى 25 عقاراً في شاشة واحدة', 'الإيجار ورسوم الخدمة والفواتير: مدفوع / متأخر / ناقص', 'بطاقة المستأجر، العقد، التأمين، المستندات', 'تقويم الإيجار اليومي + مزامنة مع مواقع الحجز الأخرى', 'مهام التنظيف والإصلاح، رابط لعامل النظافة', 'تنبيهات تيليجرام وملخص صباحي', 'تقرير شهري للمالك (بـ5 لغات)'],
    ];
    $pm100 = [
        'tr' => ['100 mülke kadar', 'Mülk Yönetimi 25’teki her şey', 'Birden çok ev sahibi: her sahibe kendi raporu ve bağlantısı', 'Sınırsız temizlikçi ve tamirci', 'Excel’den toplu yükleme ve dışa aktarma', '100’den fazla mülk için bize yazın'],
        'en' => ['Up to 100 properties', 'Everything in Property Management 25', 'Several owners: each gets their own report and link', 'Unlimited cleaners and repairers', 'Bulk import from Excel and export', 'More than 100 properties? Contact us'],
        'ru' => ['До 100 объектов', 'Всё из «Управление недвижимостью 25»', 'Несколько владельцев: у каждого свой отчёт и ссылка', 'Без ограничений по уборщикам и мастерам', 'Массовая загрузка из Excel и выгрузка', 'Больше 100 объектов? Напишите нам'],
        'de' => ['Bis zu 100 Immobilien', 'Alles aus Immobilienverwaltung 25', 'Mehrere Eigentümer: jeder mit eigenem Bericht und Link', 'Unbegrenzt Reinigungskräfte und Handwerker', 'Massenimport aus Excel und Export', 'Mehr als 100 Immobilien? Schreiben Sie uns'],
        'ar' => ['حتى 100 عقار', 'كل ما في إدارة العقارات 25', 'عدة ملاك: لكل مالك تقريره ورابطه', 'عدد غير محدود من عمال النظافة والفنيين', 'استيراد جماعي من Excel وتصدير', 'أكثر من 100 عقار؟ تواصل معنا'],
    ];
    $pPrem = [
        'tr' => ['Proje Standart’taki her şey', 'Ana sayfada ve Projeler listesinin en üstünde “Öne çıkan proje”', 'Facebook ve Instagram’da lansman paylaşımı + her ay ilerleme paylaşımı (ekibimiz hazırlar)', 'Aylık görüntülenme ve talep raporu', 'Drone ve tanıtım çekiminde %10 indirim'],
        'en' => ['Everything in Project Standard', '“Featured project” on the home page and at the top of the Projects list', 'Launch post on Facebook and Instagram + a monthly progress post (prepared by our team)', 'Monthly views and enquiries report', '10% off drone and promo filming'],
        'ru' => ['Всё из «Стандарт»', '«Рекомендуемый проект» на главной и вверху списка проектов', 'Пост о запуске в Facebook и Instagram + ежемесячный пост о ходе строительства (готовит наша команда)', 'Ежемесячный отчёт о просмотрах и заявках', 'Скидка 10% на съёмку с дрона и промо-видео'],
        'de' => ['Alles aus Projekt Standard', '„Empfohlenes Projekt“ auf der Startseite und oben in der Projektliste', 'Launch-Beitrag auf Facebook und Instagram + monatlicher Fortschrittsbeitrag (von unserem Team erstellt)', 'Monatlicher Bericht über Aufrufe und Anfragen', '10 % Rabatt auf Drohnen- und Werbeaufnahmen'],
        'ar' => ['كل ما في المشروع القياسي', '«مشروع مميز» في الصفحة الرئيسية وأعلى قائمة المشاريع', 'منشور إطلاق على فيسبوك وإنستغرام + منشور شهري عن التقدم (يعدّه فريقنا)', 'تقرير شهري بالمشاهدات والطلبات', 'خصم 10% على تصوير الدرون والفيديو الترويجي'],
    ];
    $plans = [
        'tek' => ['amount' => 10, 'days' => 180, 'quota' => 1, 'features' => 'listing,telegram', 'sort' => 1,
            'name' => ['tr' => 'Tek İlan', 'en' => 'Single Listing', 'ru' => 'Одно объявление', 'de' => 'Einzelinserat', 'ar' => 'إعلان واحد'],
            'for' => ['tr' => 'Satılık ilan veren mülk sahipleri (kiralıkta 2 ilan ücretsiz)', 'en' => 'For owners selling a property (2 rental listings are free)', 'ru' => 'Для собственников, продающих объект (2 объявления об аренде бесплатно)', 'de' => 'Für Eigentümer, die verkaufen (2 Mietinserate sind kostenlos)', 'ar' => 'للمالكين الذين يبيعون عقاراً (إعلانا إيجار مجانيان)'],
            'items' => $one],
        'basic' => ['amount' => 19, 'days' => 30, 'quota' => 10, 'features' => 'listing,telegram,live_cap', 'sort' => 2,
            'name' => ['tr' => 'Basic Paket', 'en' => 'Basic', 'ru' => 'Базовый', 'de' => 'Basic', 'ar' => 'الباقة الأساسية'],
            'for' => ['tr' => 'Az ilanla çalışan danışman ve küçük ofisler', 'en' => 'For independent agents and small offices with few listings', 'ru' => 'Для частных агентов и небольших агентств с немногими объектами', 'de' => 'Für selbstständige Makler und kleine Büros mit wenigen Inseraten', 'ar' => 'للوكلاء المستقلين والمكاتب الصغيرة ذات الإعلانات القليلة'],
            'items' => $basic],
        'standart' => ['amount' => 39, 'days' => 30, 'quota' => 0, 'features' => 'listing,telegram', 'sort' => 2,
            'name' => ['tr' => 'Standart Paket', 'en' => 'Standard', 'ru' => 'Стандарт', 'de' => 'Standard', 'ar' => 'الباقة القياسية'],
            'for' => ['tr' => 'Emlak ofisleri ve danışmanlar', 'en' => 'For agencies and consultants', 'ru' => 'Для агентств и агентов', 'de' => 'Für Maklerbüros und Makler', 'ar' => 'للمكاتب العقارية والوكلاء'],
            'items' => $std],
        'premium' => ['amount' => 59, 'days' => 30, 'quota' => 0, 'features' => 'listing,telegram,syndication,social', 'sort' => 3,
            'name' => ['tr' => 'Premium Paket', 'en' => 'Premium', 'ru' => 'Премиум', 'de' => 'Premium', 'ar' => 'الباقة المميزة'],
            'for' => ['tr' => 'Her yerde görünmek isteyen ofisler', 'en' => 'For agencies that want to be everywhere', 'ru' => 'Для агентств, которым нужен максимальный охват', 'de' => 'Für Büros, die überall sichtbar sein wollen', 'ar' => 'للمكاتب التي تريد الظهور في كل مكان'],
            'items' => $prem],
        'basic_yil' => ['amount' => 190, 'days' => 365, 'quota' => 10, 'features' => 'listing,telegram,live_cap', 'sort' => 2, 'year_of' => 'basic',
            'name' => ['tr' => 'Basic Paket (yıllık)', 'en' => 'Basic (yearly)', 'ru' => 'Базовый (год)', 'de' => 'Basic (jährlich)', 'ar' => 'الباقة الأساسية (سنوية)'], 'items' => $basic],
        'standart_yil' => ['amount' => 390, 'days' => 365, 'quota' => 0, 'features' => 'listing,telegram', 'sort' => 4, 'year_of' => 'standart',
            'name' => ['tr' => 'Standart Paket (yıllık)', 'en' => 'Standard (yearly)', 'ru' => 'Стандарт (год)', 'de' => 'Standard (jährlich)', 'ar' => 'الباقة القياسية (سنوية)'], 'items' => $std],
        'premium_yil' => ['amount' => 590, 'days' => 365, 'quota' => 0, 'features' => 'listing,telegram,syndication,social', 'sort' => 5, 'year_of' => 'premium',
            'name' => ['tr' => 'Premium Paket (yıllık)', 'en' => 'Premium (yearly)', 'ru' => 'Премиум (год)', 'de' => 'Premium (jährlich)', 'ar' => 'الباقة المميزة (سنوية)'], 'items' => $prem],
        'proje' => ['amount' => 119, 'days' => 30, 'quota' => 1, 'features' => 'project', 'sort' => 6, 'set' => 'project',
            'name' => ['tr' => 'Proje Standart', 'en' => 'Project Standard', 'ru' => 'Проект «Стандарт»', 'de' => 'Projekt Standard', 'ar' => 'المشروع القياسي'],
            'for' => ['tr' => 'Satıştaki bir proje için eksiksiz proje sayfası', 'en' => 'A complete page for one project on sale', 'ru' => 'Полная страница для одного проекта', 'de' => 'Eine vollständige Seite für ein Projekt im Verkauf', 'ar' => 'صفحة كاملة لمشروع واحد معروض للبيع'],
            'items' => $pStd],
        'proje_premium' => ['amount' => 199, 'days' => 30, 'quota' => 1, 'features' => 'project,project_plus', 'sort' => 7, 'set' => 'project',
            'name' => ['tr' => 'Proje Premium', 'en' => 'Project Premium', 'ru' => 'Проект «Премиум»', 'de' => 'Projekt Premium', 'ar' => 'المشروع المميز'],
            'for' => ['tr' => 'Lansman ve hızlı satış dönemi için', 'en' => 'For launches and fast sales periods', 'ru' => 'Для старта продаж и активных продаж', 'de' => 'Für Markteinführung und schnelle Verkaufsphasen', 'ar' => 'لفترات الإطلاق والبيع السريع'],
            'items' => $pPrem],
        'proje_yil' => ['amount' => 1190, 'days' => 365, 'quota' => 1, 'features' => 'project', 'sort' => 8, 'set' => 'project', 'year_of' => 'proje',
            'name' => ['tr' => 'Proje Standart (yıllık)', 'en' => 'Project Standard (yearly)', 'ru' => 'Проект «Стандарт» (год)', 'de' => 'Projekt Standard (jährlich)', 'ar' => 'المشروع القياسي (سنوية)'], 'items' => $pStd],
        'proje_premium_yil' => ['amount' => 1990, 'days' => 365, 'quota' => 1, 'features' => 'project,project_plus', 'sort' => 9, 'set' => 'project', 'year_of' => 'proje_premium',
            'name' => ['tr' => 'Proje Premium (yıllık)', 'en' => 'Project Premium (yearly)', 'ru' => 'Проект «Премиум» (год)', 'de' => 'Projekt Premium (jährlich)', 'ar' => 'المشروع المميز (سنوية)'], 'items' => $pPrem],
        // Mülk Yönetimi (1.36): ayrı hizmet; kota = mülk sayısı. 5 mülke kadar ücretsiz (ec_pm_free).
        'mulk' => ['amount' => 50, 'days' => 30, 'quota' => 25, 'features' => 'pm', 'sort' => 20, 'set' => 'pm',
            'name' => ['tr' => 'Mülk Yönetimi 25', 'en' => 'Property Management 25', 'ru' => 'Управление недвижимостью 25', 'de' => 'Immobilienverwaltung 25', 'ar' => 'إدارة العقارات 25'],
            'for' => ['tr' => '25 mülke kadar: birkaç binası ya da dairesi olan ev sahibi', 'en' => 'Up to 25 properties: owners with several flats or buildings', 'ru' => 'До 25 объектов: владельцы нескольких квартир или домов', 'de' => 'Bis zu 25 Immobilien: Eigentümer mehrerer Wohnungen oder Häuser', 'ar' => 'حتى 25 عقاراً: لمالكي عدة شقق أو مبانٍ'],
            'items' => $pm25],
        'mulk_pro' => ['amount' => 100, 'days' => 30, 'quota' => 100, 'features' => 'pm', 'sort' => 21, 'set' => 'pm',
            'name' => ['tr' => 'Mülk Yönetimi 100', 'en' => 'Property Management 100', 'ru' => 'Управление недвижимостью 100', 'de' => 'Immobilienverwaltung 100', 'ar' => 'إدارة العقارات 100'],
            'for' => ['tr' => '100 mülke kadar: yatırımcılar ve mülk yöneten emlak ofisleri', 'en' => 'Up to 100 properties: investors and agencies managing properties', 'ru' => 'До 100 объектов: инвесторы и агентства, управляющие недвижимостью', 'de' => 'Bis zu 100 Immobilien: Investoren und verwaltende Maklerbüros', 'ar' => 'حتى 100 عقار: للمستثمرين والمكاتب التي تدير العقارات'],
            'items' => $pm100],
        'mulk_yil' => ['amount' => 500, 'days' => 365, 'quota' => 25, 'features' => 'pm', 'sort' => 22, 'set' => 'pm', 'year_of' => 'mulk',
            'name' => ['tr' => 'Mülk Yönetimi 25 (yıllık)', 'en' => 'Property Management 25 (yearly)', 'ru' => 'Управление недвижимостью 25 (год)', 'de' => 'Immobilienverwaltung 25 (jährlich)', 'ar' => 'إدارة العقارات 25 (سنوية)'], 'items' => $pm25],
        'mulk_pro_yil' => ['amount' => 1000, 'days' => 365, 'quota' => 100, 'features' => 'pm', 'sort' => 23, 'set' => 'pm', 'year_of' => 'mulk_pro',
            'name' => ['tr' => 'Mülk Yönetimi 100 (yıllık)', 'en' => 'Property Management 100 (yearly)', 'ru' => 'Управление недвижимостью 100 (год)', 'de' => 'Immobilienverwaltung 100 (jährlich)', 'ar' => 'إدارة العقارات 100 (سنوية)'], 'items' => $pm100],
    ];
    // Güncel fiyatlar paket tablosundan (yönetici değiştirdiyse)
    $codes = (array) get_option('ec_pkg_codes', []);
    if ($codes) {
        global $wpdb;
        $rows = $wpdb->get_results('SELECT id, amount, active FROM ' . ec_table('packages') . ' WHERE id IN (' . implode(',', array_map('intval', array_keys($codes))) . ')', ARRAY_A) ?: [];
        foreach ($rows as $r) {
            $c = $codes[$r['id']] ?? '';
            if (isset($plans[$c])) {
                $plans[$c]['package_id'] = (int) $r['id'];
                $plans[$c]['active'] = (int) $r['active'];
                if ((float) $r['amount'] > 0) {
                    $plans[$c]['amount'] = (float) $r['amount'];
                }
            }
        }
    }
    return $plans;
}

function ec_plan_pick(array $x, string $lang)
{
    return $x[$lang] ?? $x['en'] ?? reset($x);
}

/** "£390" biçimi */
function ec_plan_money(float $v): string
{
    return '£' . number_format($v, abs($v - round($v)) > 0.001 ? 2 : 0, ',', '.'); // £19 · £19,50
}

/** Paket satırının plan kodu (yoksa '') */
function ec_package_code(int $package_id): string
{
    return (string) (((array) get_option('ec_pkg_codes', []))[$package_id] ?? '');
}

/** Bir kez: eski otomasyon paketlerini satıştan kaldır (silmez), yeni planları ekle. */
function ec_pricing_migrate(): void
{
    global $wpdb;
    $ver = (int) get_option('ec_pkg_v2');
    if ($ver >= 6 || !function_exists('ec_table')) {
        return;
    }
    $t = ec_table('packages');
    if (!$wpdb->get_var("SHOW TABLES LIKE '$t'")) {
        return;
    }
    update_option('ec_pkg_v2', 6); // 5: Mülk Yönetimi paketleri, 6: Basic (07.12) eklendi (eksik plan kodları aşağıda eklenir)
    if ($ver < 1) {
        // Vitrin (promos) paketleri kalır; ilan/otomasyon paketleri satıştan kalkar (aboneliği olanlar etkilenmez)
        $wpdb->query("UPDATE $t SET active = 0 WHERE (promos IS NULL OR promos = '') AND features NOT LIKE '%listing%'");
    }
    $codes = (array) get_option('ec_pkg_codes', []);
    foreach (ec_plans() as $code => $p) {
        if (in_array($code, $codes, true)) {
            continue;
        }
        $wpdb->insert($t, ['name' => $p['name']['tr'], 'days' => $p['days'], 'quota' => $p['quota'], 'features' => $p['features'],
            'price' => ec_plan_money($p['amount']), 'amount' => $p['amount'], 'currency' => 'GBP', 'promos' => '', 'active' => 1, 'sort' => $p['sort'], 'created_at' => ec_now()]);
        $codes[(int) $wpdb->insert_id] = $code;
    }
    update_option('ec_pkg_codes', $codes, false);
    if ($ver < 3) {
        // 3: Tek İlan 30 → 180 gün (05.12 kullanıcı kararı); satıştaki paket satırı da güncellenir
        $tekId = (int) array_search('tek', $codes, true);
        if ($tekId) {
            $wpdb->update($t, ['days' => (int) ec_plans()['tek']['days']], ['id' => $tekId]);
        }
    }
    if ($ver < 4) {
        // 4: yeni fiyatlar (05.12 kullanıcı kararı): Standart £39, Premium £59, Proje £119 / £199; yıllık = 10 ay.
        // Yalnız eski fiyatı duran satırlar güncellenir (yönetici elle değiştirdiyse dokunulmaz).
        $yeni = ['standart' => [100, 39], 'premium' => [150, 59], 'standart_yil' => [1000, 390], 'premium_yil' => [1500, 590],
            'proje' => [250, 119], 'proje_premium' => [450, 199], 'proje_yil' => [2500, 1190], 'proje_premium_yil' => [4500, 1990]];
        foreach ($codes as $id => $code) {
            if (isset($yeni[$code])) {
                $wpdb->query($wpdb->prepare("UPDATE $t SET amount = %f, price = %s WHERE id = %d AND amount = %f", $yeni[$code][1], ec_plan_money($yeni[$code][1]), (int) $id, $yeni[$code][0]));
            }
        }
        // Doping (vitrin) fiyatları, paket fiyatlarıyla orantılı
        foreach ([['featured:1', 5, 3], ['home:1', 15, 9], ['cat:1', 8, 5], ['urgent:1', 3, 2], ['bump:5', 4, 2], ['featured:10,home:3,cat:10,urgent:10,bump:30', 60, 29]] as [$pr, $o, $n]) {
            $wpdb->query($wpdb->prepare("UPDATE $t SET amount = %f, price = %s WHERE promos = %s AND amount = %f", $n, ec_plan_money($n), $pr, $o));
        }
    }
    // Muaf hesaplar: site sahibinin kendi hesapları (test, kurucu, AdaCasa)
    if (get_option('ec_paket_muaf') === false) {
        update_option('ec_paket_muaf', [7, 8, 9], false);
    }
    // Daha önce verilmiş kurucu paketlerine ilan yayınlama ekle
    $wpdb->query('UPDATE ' . ec_table('subscriptions') . " SET features = CONCAT('listing,', features) WHERE name LIKE 'Kurucu%' AND features NOT LIKE '%listing%'");
}
add_action('admin_init', 'ec_pricing_migrate', 5);
add_action('ec_daily', 'ec_pricing_migrate', 1);

function ec_package_exempt(?array $agent): bool
{
    if (!$agent) {
        return true;
    }
    $ex = array_map('intval', array_merge((array) get_option('ec_paket_muaf', []), (array) get_option('ec_demo_agents', [])));
    return in_array((int) $agent['id'], $ex, true);
}

/** Paketi olmayan üyeye gösterilecek açıklama (ev sahibine Tek İlan, emlakçıya Basic / Standart / Premium) */
function ec_no_package_msg(string $lang = 'tr', bool $owner = false): string
{
    $p = ec_plans();
    if ($owner) {
        $m = [
            'tr' => 'İlanı yayınlamak için bir paket gerekiyor: Tek İlan %1$s (180 gün) ya da birden çok ilan için Basic %2$s/ay. Panelim → Paketim bölümünden alabilirsiniz. İlanınız taslak olarak kaydedildi.',
            'en' => 'Publishing needs a package: Single Listing %1$s (180 days) or, for several listings, Basic %2$s/month. Get one under My panel → Package. Your listing has been saved as a draft.',
            'ru' => 'Для публикации нужен пакет: одно объявление %1$s (180 дней) или «Базовый» %2$s/мес. для нескольких объявлений. Оформить: Кабинет → Пакет. Объявление сохранено как черновик.',
            'de' => 'Zum Veröffentlichen ist ein Paket nötig: Einzelinserat %1$s (180 Tage) oder für mehrere Inserate Basic %2$s/Monat. Erhältlich unter Mein Bereich → Paket. Ihr Inserat wurde als Entwurf gespeichert.',
            'ar' => 'يتطلب النشر باقة: إعلان واحد %1$s (180 يوماً) أو الباقة الأساسية %2$s شهرياً لعدة إعلانات. احصل عليها من لوحتي ← الباقة. تم حفظ إعلانك كمسودة.',
        ];
        return sprintf($m[$lang] ?? $m['tr'], ec_plan_money($p['tek']['amount']), ec_plan_money($p['basic']['amount']));
    }
    $m = [
        'tr' => 'İlanı yayınlamak için bir paket gerekiyor: Basic %1$s/ay (aynı anda 10 ilan), Standart %2$s/ay ya da Premium %3$s/ay (sınırsız). Basic pakette 10 ilan yayındaysa yenisi için birini yayından kaldırın ya da paketi yükseltin. Panelim → Paketim bölümünden alabilirsiniz. İlanınız taslak olarak kaydedildi.',
        'en' => 'Publishing needs a package: Basic %1$s/month (10 listings at a time), Standard %2$s/month or Premium %3$s/month (unlimited). If 10 listings are already live on Basic, take one offline or upgrade. Get one under My panel → Package. Your listing has been saved as a draft.',
        'ru' => 'Для публикации нужен пакет: «Базовый» %1$s/мес. (до 10 объявлений одновременно), «Стандарт» %2$s/мес. или «Премиум» %3$s/мес. (без ограничений). Если на «Базовом» уже 10 объявлений, снимите одно или повысьте пакет. Оформить: Кабинет → Пакет. Объявление сохранено как черновик.',
        'de' => 'Zum Veröffentlichen ist ein Paket nötig: Basic %1$s/Monat (10 Inserate gleichzeitig), Standard %2$s/Monat oder Premium %3$s/Monat (unbegrenzt). Sind bei Basic schon 10 Inserate online, nehmen Sie eines offline oder wechseln Sie das Paket. Erhältlich unter Mein Bereich → Paket. Ihr Inserat wurde als Entwurf gespeichert.',
        'ar' => 'يتطلب النشر باقة: الأساسية %1$s شهرياً (10 إعلانات في الوقت نفسه)، القياسية %2$s شهرياً أو المميزة %3$s شهرياً (غير محدودة). إذا كانت 10 إعلانات منشورة في الباقة الأساسية فأوقف أحدها أو رقِّ باقتك. احصل عليها من لوحتي ← الباقة. تم حفظ إعلانك كمسودة.',
    ];
    return sprintf($m[$lang] ?? $m['tr'], ec_plan_money($p['basic']['amount']), ec_plan_money($p['standart']['amount']), ec_plan_money($p['premium']['amount']));
}

/**
 * Üye bu ilanı yayına (ya da onaya) çıkarabilir mi?
 * @return true|WP_Error
 */
function ec_listing_gate(?array $agent, int $listing_id = 0, string $mode = '')
{
    if (!ec_paid_listing_on() || ec_package_exempt($agent) || !empty($GLOBALS['ec_gate_bypass'])) {
        return true;
    }
    if (current_user_can('manage_options') && !wp_doing_cron()) {
        $me = function_exists('ec_current_agent') ? ec_current_agent() : null;
        if (!$me || (int) $me['id'] !== (int) $agent['id']) {
            return true; // yönetici başka üyenin ilanını yönetiyor
        }
    }
    // 1.45: bireysel ev sahibine aynı anda 2 kiralık / günlük kiralık ilan 180 gün ücretsiz (free-rent.php)
    if ($mode === '' && $listing_id) {
        $mode = (string) (ec_listing_row($listing_id)['mode'] ?? '');
    }
    if (function_exists('ec_free_rent_ok') && ec_free_rent_ok($agent, $mode, $listing_id)) {
        return true;
    }
    if (ec_subscription_for((int) $agent['id'], 'listing', $listing_id ?: null)) {
        return true;
    }
    if ($listing_id && ec_listing_kept($listing_id)) {
        return true; // sınırsız paketle yayına çıkmış ilan: paket bitse de yeniden yayına alınabilir
    }
    // Kurucu üye kontenjanı varsa yeni onaylanan üyeyi saatlik taramayı beklemeden kurucu yap
    if (function_exists('ec_kurucu_sweep') && ec_launch_left_for($agent) > 0 && !ec_launch_member((int) $agent['id']) && ($agent['status'] ?? '') === 'active') {
        ec_kurucu_sweep();
        if (ec_subscription_for((int) $agent['id'], 'listing', $listing_id ?: null)) {
            return true;
        }
    }
    $lang = function_exists('ec_member_lang') && !empty($agent['wp_user_id']) ? ec_member_lang((int) $agent['wp_user_id']) : 'tr';
    $upLine = '';
    if ($agent && function_exists('ec_upgrade_cap_state') && ec_upgrade_cap_state($agent)) {
        ec_upgrade_nudge($agent); // Basic sınırı dolu: 7 günde bir Telegram + e-posta
        $upLine = ec_upgrade_eligible($agent) ? ' ' . ec_upgrade_line($lang) : '';
    }
    if (($agent['kind'] ?? '') === 'sahibi' && function_exists('ec_free_rent_mode_ok') && ec_free_rent_mode_ok($mode) && ec_free_rent_on()) {
        $upLine = ' ' . sprintf(ec_free_rent_t('full', $lang), EC_FREE_RENT_MAX) . $upLine; // ücretsiz kiralık hakkı dolu
    } elseif (($agent['kind'] ?? '') === 'sahibi' && function_exists('ec_free_rent_t') && ec_free_rent_on()) {
        $upLine = ' ' . sprintf(ec_free_rent_t('note', $lang), EC_FREE_RENT_MAX, EC_FREE_RENT_DAYS) . $upLine;
    }
    return new WP_Error('ec_no_package', ec_no_package_msg($lang, ($agent['kind'] ?? '') === 'sahibi') . $upLine, ['status' => 402, 'package' => true, 'panel' => add_query_arg('bolum', 'paket', ec_url_section('panel', $lang))]);
}

/** Yayına çıkan ilanı paketten düş (Tek İlan kotası). Muaf/ücretsiz modda bir şey yapmaz. */
function ec_listing_gate_record(?array $agent, int $listing_id): void
{
    if (!$agent || !ec_paid_listing_on() || ec_package_exempt($agent)) {
        return;
    }
    if (function_exists('ec_free_rent_record') && ec_free_rent_record($agent, $listing_id)) {
        return; // ücretsiz kiralık hakkından yayında; paket kotası düşmez
    }
    if (ec_subscription_for((int) $agent['id'], 'listing', $listing_id)) {
        ec_quota_use($agent, $listing_id, 'listing');
        if (function_exists('ec_upgrade_nudge')) {
            ec_upgrade_nudge($agent); // Basic'te 10. ilan yayına çıktıysa haber ver
        }
    }
}

if (!defined('EC_BASIC_GRACE_DAYS')) {
    define('EC_BASIC_GRACE_DAYS', 180); // Basic bitince ilanların yayında kalacağı gün
}

/** İlan bir sınırsız paketle (Standart/Premium/kurucu, quota 0) yayına çıktı mı? Öyleyse paket bitince yayında kalır (Basic: 180 gün). */
function ec_listing_kept(int $listing_id): bool
{
    global $wpdb;
    $U = ec_table('usage');
    $S = ec_table('subscriptions');
    if ($wpdb->get_var($wpdb->prepare("SELECT u.id FROM $U u JOIN $S s ON s.id = u.subscription_id AND FIND_IN_SET('listing', s.features) AND s.quota = 0 WHERE u.listing_id = %d LIMIT 1", $listing_id))) {
        return true;
    }
    // 1.39 Basic (aynı anda 10 ilan): paket bitince ilan EC_BASIC_GRACE_DAYS (180) gün daha yayında kalır; ama üyenin
    // geçerli bir Basic paketi varken sınır aşılmasın diye bu ayrıcalık kullanılmaz (yeniden yayın sınır içinde olmalı).
    $b = $wpdb->get_row($wpdb->prepare("SELECT u.agent_id, MAX(s.ends_at) AS ends FROM $U u JOIN $S s ON s.id = u.subscription_id AND FIND_IN_SET('listing', s.features) AND FIND_IN_SET('live_cap', s.features) WHERE u.listing_id = %d GROUP BY u.agent_id ORDER BY ends DESC LIMIT 1", $listing_id), ARRAY_A);
    $aid = (int) ($b['agent_id'] ?? 0);
    if (!$aid || strtotime($b['ends'] . ' UTC') + EC_BASIC_GRACE_DAYS * DAY_IN_SECONDS < time()) {
        return false;
    }
    foreach (ec_subscriptions_active($aid) as $a) {
        if (ec_subscription_live_cap($a)) {
            return false;
        }
    }
    return true;
}

/** Günlük: süresi biten Tek İlan'ın ilanını pasife al (silinmez). Sınırsız paketle çıkan ilanlar yayında kalır. */
function ec_pricing_expire(): void
{
    global $wpdb;
    if (!ec_paid_listing_on()) {
        return;
    }
    $L = ec_table('listings');
    $U = ec_table('usage');
    $S = ec_table('subscriptions');
    $rows = $wpdb->get_results("SELECT DISTINCT l.id, l.agent_id FROM $L l JOIN $U u ON u.listing_id = l.id JOIN $S s ON s.id = u.subscription_id AND FIND_IN_SET('listing', s.features) WHERE l.status IN ('published','pending','mls')", ARRAY_A) ?: [];
    $paused = (array) get_option('ec_pkg_paused', []);
    $by = [];
    foreach ($rows as $r) {
        $a = ec_agent((int) $r['agent_id']);
        if (!$a || ec_package_exempt($a) || ec_listing_kept((int) $r['id']) || ec_subscription_for((int) $a['id'], 'listing', (int) $r['id'])) {
            continue;
        }
        if (!is_wp_error(ec_listing_update((int) $r['id'], ['status' => 'passive']))) {
            $paused[(int) $r['id']] = (int) $a['id'];
            $by[(int) $a['id']][] = (int) $r['id'];
        }
    }
    update_option('ec_pkg_paused', $paused, false);
    foreach ($by as $aid => $ids) {
        $a = ec_agent($aid);
        $msg = 'Paketinizin süresi doldu; ' . count($ids) . ' ilanınız (#' . implode(', #', $ids) . ') yayından kaldırıldı. İlanlar silinmedi: yeni paket aldığınızda kendiliğinden yeniden yayına girer. ' . add_query_arg('bolum', 'paket', ec_url_section('panel', 'tr'));
        ec_notify_member($a, 'İlanlarınız yayından kaldırıldı', $msg);
        if (!empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
            ec_tg_send($a['telegram_chat_id'], '⏸ ' . $msg);
        }
        ec_notify_admin('⏸ Paket bitti, ' . count($ids) . ' ilan pasife alındı: ' . $a['name'], '', false);
    }
}
add_action('ec_daily', 'ec_pricing_expire', 30);

/** Paket alınca: süresi bittiği için pasife alınan ilanları geri yayına al. */
function ec_pricing_resume(int $agent_id): void
{
    $paused = (array) get_option('ec_pkg_paused', []);
    $mine = array_keys(array_filter($paused, fn($a) => (int) $a === $agent_id));
    if (!$mine) {
        return;
    }
    $agent = ec_agent($agent_id);
    foreach ($mine as $lid) {
        $row = ec_listing_row((int) $lid);
        if (!$row || $row['status'] !== 'passive') {
            unset($paused[$lid]);
            continue;
        }
        if (is_wp_error(ec_listing_gate($agent, (int) $lid))) {
            break; // kota doldu (ör. Tek İlan): kalanlar bekler
        }
        if (!is_wp_error(ec_listing_update((int) $lid, ['status' => ec_listing_target_status($agent, 'published')]))) {
            unset($paused[$lid]);
        }
    }
    update_option('ec_pkg_paused', $paused, false);
}
add_action('ec_subscription_granted', 'ec_pricing_resume');

/** Kurucu paketi bitmeden 30 gün önce bir kez hatırlat (teklifte söz verildi). */
add_action('ec_daily', function () {
    global $wpdb;
    $done = (array) get_option('ec_kurucu_uyari', []);
    $t = ec_table('subscriptions');
    foreach ($wpdb->get_results("SELECT * FROM $t WHERE status = 'active' AND (name LIKE 'Kurucu%' OR name LIKE 'Lansman: Premium%') AND ends_at < DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 DAY) AND ends_at > UTC_TIMESTAMP()", ARRAY_A) ?: [] as $s) {
        if (isset($done[$s['id']])) {
            continue;
        }
        $done[$s['id']] = 1;
        $a = ec_agent((int) $s['agent_id']);
        if (!$a) {
            continue;
        }
        $p = ec_plans();
        $kur = str_starts_with((string) $s['name'], 'Kurucu');
        $msg = ($kur ? 'Kurucu üye paketiniz ' : '12 ay ücretsiz Premium paketiniz ') . wp_date('d.m.Y', strtotime($s['ends_at'] . ' UTC')) . ' tarihinde bitiyor. Devam etmek isterseniz Basic ' . ec_plan_money($p['basic']['amount']) . '/ay (aynı anda 10 ilan), Standart ' . ec_plan_money($p['standart']['amount']) . '/ay ya da Premium ' . ec_plan_money($p['premium']['amount']) . '/ay; yıllık alırsanız 2 ay ücretsiz. Devam etmezseniz mevcut ilanlarınız yayında kalır; yalnızca yeni ilan ekleme, başka sitelere aktarım ve sosyal medya paylaşımı durur. ' . add_query_arg('bolum', 'paket', ec_url_section('panel', 'tr'));
        ec_notify_member($a, ($kur ? 'Kurucu üye paketiniz' : '12 ay ücretsiz Premium paketiniz') . ' 30 gün sonra bitiyor', $msg);
        if (!empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
            ec_tg_send($a['telegram_chat_id'], ($kur ? '🏅 ' : '⏳ ') . $msg);
        }
    }
    update_option('ec_kurucu_uyari', $done, false);
}, 40);

/* =====================================================================
   PROJE PAKETLERİ (1.24.0)
   ===================================================================== */

const EC_PROJECT_USAGE = 3000000000; // usage.listing_id = bu sayı + proje no (ilan numaralarıyla çakışmaz)

function ec_no_project_package_msg(string $lang = 'tr'): string
{
    $p = ec_plans();
    $m = [
        'tr' => 'Projeyi yayınlamak için bir proje paketi gerekiyor: Proje Standart %1$s/ay ya da Proje Premium %2$s/ay (yıllık alımda 2 ay ücretsiz). Panelim → Paketim bölümünden alabilirsiniz. Projeniz taslak olarak kaydedildi.',
        'en' => 'Publishing a project needs a project package: Project Standard %1$s/month or Project Premium %2$s/month (2 months free when paid yearly). Get one under My panel → Package. Your project has been saved as a draft.',
        'ru' => 'Для публикации проекта нужен пакет: «Стандарт» %1$s/мес. или «Премиум» %2$s/мес. (при оплате за год 2 месяца бесплатно). Оформить: Кабинет → Пакет. Проект сохранён как черновик.',
        'de' => 'Zum Veröffentlichen eines Projekts ist ein Projektpaket nötig: Projekt Standard %1$s/Monat oder Projekt Premium %2$s/Monat (bei Jahreszahlung 2 Monate gratis). Erhältlich unter Mein Bereich → Paket. Ihr Projekt wurde als Entwurf gespeichert.',
        'ar' => 'يتطلب نشر المشروع باقة مشاريع: المشروع القياسي %1$s شهرياً أو المشروع المميز %2$s شهرياً (شهران مجاناً عند الدفع السنوي). احصل عليها من لوحتي ← الباقة. تم حفظ مشروعك كمسودة.',
    ];
    return sprintf($m[$lang] ?? $m['tr'], ec_plan_money($p['proje']['amount']), ec_plan_money($p['proje_premium']['amount']));
}

const EC_LANSMAN_PROJE = 10; // lansman: sitedeki ilk 10 projeye 3 ay ücretsiz (kurucu olsun olmasın)

/**
 * İlk proje hediyesi: Proje Standart 3 ay ücretsiz, üye başına bir kez.
 * Hak kazananlar: kurucu üyeler (her zaman) ve lansman döneminde (toplam ilk 10 hediye) herkes.
 * @return bool verildi mi
 */
function ec_kurucu_project_gift(array $agent): bool
{
    $given = (array) get_option('ec_kurucu_proje', []);
    $aid = (int) $agent['id'];
    if (isset($given[$aid])) {
        return false;
    }
    $kurucu = function_exists('ec_launch_member') && ec_launch_member($aid);
    $lansman = count($given) < EC_LANSMAN_PROJE;
    if (!$kurucu && !$lansman) {
        return false;
    }
    $given[$aid] = 'verildi';
    update_option('ec_kurucu_proje', $given, false); // önce işaretle (grant kancası yeniden çağırırsa ikinci kez verilmesin)
    $ad = (function_exists('ec_is_kurucu') && ec_is_kurucu($aid)) ? 'kurucu üye hediyesi' : 'lansman hediyesi';
    $sid = ec_subscription_grant($aid, ['name' => 'Proje Standart: ' . $ad . ' (3 ay)', 'days' => 90, 'quota' => 1, 'features' => ['project'], 'note' => ucfirst($ad) . ': ilk proje 3 ay ücretsiz']);
    if (is_wp_error($sid)) {
        unset($given[$aid]);
        update_option('ec_kurucu_proje', $given, false);
        return false;
    }
    $given[$aid] = ec_now();
    update_option('ec_kurucu_proje', $given, false);
    return true;
}

/** Lansman hediyesinden kalan proje sayısı */
function ec_lansman_proje_left(): int
{
    return max(0, EC_LANSMAN_PROJE - count((array) get_option('ec_kurucu_proje', [])));
}

/**
 * Proje yayına (ya da onaya) çıkabilir mi?
 * @return true|WP_Error
 */
function ec_project_gate(?array $agent, int $project_id = 0)
{
    if (!ec_paid_listing_on() || ec_package_exempt($agent) || !empty($GLOBALS['ec_gate_bypass'])) {
        return true;
    }
    if ($project_id && ($row = ec_project_row($project_id)) && $row['source'] === 'demo') {
        return true;
    }
    if (current_user_can('manage_options') && !wp_doing_cron()) {
        $me = function_exists('ec_current_agent') ? ec_current_agent() : null;
        if (!$me || (int) $me['id'] !== (int) $agent['id']) {
            return true; // yönetici başka üyenin projesini yönetiyor
        }
    }
    $key = $project_id ? EC_PROJECT_USAGE + $project_id : null;
    if (ec_subscription_for((int) $agent['id'], 'project', $key)) {
        return true;
    }
    if (ec_kurucu_project_gift($agent) && ec_subscription_for((int) $agent['id'], 'project', $key)) {
        return true;
    }
    $lang = function_exists('ec_member_lang') && !empty($agent['wp_user_id']) ? ec_member_lang((int) $agent['wp_user_id']) : 'tr';
    return new WP_Error('ec_no_package', ec_no_project_package_msg($lang), ['status' => 402, 'package' => true, 'panel' => add_query_arg('bolum', 'paket', ec_url_section('panel', $lang))]);
}

/** Yayına çıkan projeyi paketten düş, Premium ise öne çıkar. */
function ec_project_gate_record(?array $agent, int $project_id): void
{
    global $wpdb;
    if (!$agent || !ec_paid_listing_on() || ec_package_exempt($agent)) {
        return;
    }
    $s = ec_subscription_for((int) $agent['id'], 'project', EC_PROJECT_USAGE + $project_id);
    if (!$s) {
        return;
    }
    ec_quota_use($agent, EC_PROJECT_USAGE + $project_id, 'project');
    $plus = in_array('project_plus', explode(',', $s['features']), true);
    $wpdb->update(ec_table('projects'), ['plan_tier' => $plus ? 'premium' : 'standart', 'plan_until' => $s['ends_at']], ['id' => $project_id]);
}

/** Günlük: paketi biten projeleri pasife al (silinmez), yenilenen paketin bitişini güncelle. */
function ec_project_pricing_expire(): void
{
    global $wpdb;
    if (!ec_paid_listing_on()) {
        return;
    }
    $P = ec_table('projects');
    $U = ec_table('usage');
    $rows = $wpdb->get_results($wpdb->prepare("SELECT DISTINCT p.id, p.agent_id FROM $P p JOIN $U u ON u.listing_id = p.id + %d AND u.feature = 'project' WHERE p.status IN ('published','pending')", EC_PROJECT_USAGE), ARRAY_A) ?: [];
    $paused = (array) get_option('ec_pkg_paused_p', []);
    foreach ($rows as $r) {
        $a = ec_agent((int) $r['agent_id']);
        if (!$a || ec_package_exempt($a)) {
            continue;
        }
        if (ec_subscription_for((int) $a['id'], 'project', EC_PROJECT_USAGE + (int) $r['id'])) {
            ec_project_gate_record($a, (int) $r['id']); // yenilendiyse bitiş tarihi güncellenir
            continue;
        }
        if (!is_wp_error(ec_project_update((int) $r['id'], ['status' => 'passive']))) {
            $paused[(int) $r['id']] = (int) $a['id'];
            $name = (string) (ec_project_row((int) $r['id'])['name'] ?? '');
            $msg = 'Proje paketinizin süresi doldu; "' . $name . '" projesi yayından kaldırıldı. Proje silinmedi: yeni proje paketi aldığınızda kendiliğinden yeniden yayına girer. ' . add_query_arg('bolum', 'paket', ec_url_section('panel', 'tr'));
            ec_notify_member($a, 'Projeniz yayından kaldırıldı', $msg);
            if (!empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
                ec_tg_send($a['telegram_chat_id'], '⏸ ' . $msg);
            }
            ec_notify_admin('⏸ Proje paketi bitti, proje pasife alındı: ' . $name . ' (' . $a['name'] . ')', '', false);
        }
    }
    update_option('ec_pkg_paused_p', $paused, false);
}
add_action('ec_daily', 'ec_project_pricing_expire', 31);

/** Proje paketi alınınca pasife alınmış projeleri geri yayına al. */
function ec_project_pricing_resume(int $agent_id): void
{
    $paused = (array) get_option('ec_pkg_paused_p', []);
    $agent = ec_agent($agent_id);
    foreach (array_keys(array_filter($paused, fn($a) => (int) $a === $agent_id)) as $pid) {
        $row = ec_project_row((int) $pid);
        if (!$row || $row['status'] !== 'passive') {
            unset($paused[$pid]);
            continue;
        }
        if (is_wp_error(ec_project_gate($agent, (int) $pid))) {
            break;
        }
        if (!is_wp_error(ec_project_update((int) $pid, ['status' => ($agent['status'] ?? '') === 'active' ? 'published' : 'pending']))) {
            unset($paused[$pid]);
        }
    }
    update_option('ec_pkg_paused_p', $paused, false);
}
add_action('ec_subscription_granted', 'ec_project_pricing_resume');
