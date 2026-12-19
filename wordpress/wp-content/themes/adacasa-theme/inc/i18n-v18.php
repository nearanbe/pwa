<?php
/**
 * Tema 1.18 metinleri: ilan karşılaştırma, kredi ve kira getirisi hesaplayıcı, alan çevirici.
 * Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        // Karşılaştırma
        'cmp_add' => ['Karşılaştır', 'Compare', 'Сравнить', 'Vergleichen', 'قارن'],
        'cmp_go' => ['Karşılaştır', 'Compare', 'Сравнить', 'Vergleichen', 'قارن'],
        'cmp_max' => ['En çok 4 ilan karşılaştırabilirsiniz.', 'You can compare up to 4 properties.', 'Можно сравнить не более 4 объектов.', 'Sie können bis zu 4 Immobilien vergleichen.', 'يمكنك مقارنة 4 عقارات كحد أقصى.'],
        'cmp_title' => ['İlan karşılaştırma', 'Compare properties', 'Сравнение объектов', 'Immobilien vergleichen', 'مقارنة العقارات'],
        'cmp_empty' => ['Karşılaştırmak için ilan kartlarındaki ⇄ işaretine dokunun (en çok 4 ilan).', 'Tap ⇄ on property cards to compare them (up to 4).', 'Нажмите ⇄ на карточках объектов, чтобы сравнить их (до 4).', 'Tippen Sie auf ⇄ auf den Immobilienkarten, um sie zu vergleichen (bis zu 4).', 'اضغط على ⇄ في بطاقات العقارات لمقارنتها (حتى 4).'],
        'cmp_remove' => ['Çıkar', 'Remove', 'Убрать', 'Entfernen', 'إزالة'],
        'cmp_clear' => ['Listeyi temizle', 'Clear list', 'Очистить список', 'Liste leeren', 'مسح القائمة'],
        'cmp_price' => ['Fiyat', 'Price', 'Цена', 'Preis', 'السعر'],
        'cmp_per_m2' => ['m² fiyatı', 'Price per m²', 'Цена за м²', 'Preis pro m²', 'السعر لكل م²'],
        'cmp_type' => ['Tür', 'Type', 'Тип', 'Art', 'النوع'],
        'cmp_location' => ['Konum', 'Location', 'Расположение', 'Lage', 'الموقع'],
        'cmp_floor' => ['Kat', 'Floor', 'Этаж', 'Etage', 'الطابق'],
        'cmp_year' => ['Yapım yılı', 'Year built', 'Год постройки', 'Baujahr', 'سنة البناء'],
        'cmp_sea' => ['Denize uzaklık', 'Distance to sea', 'До моря', 'Entfernung zum Meer', 'المسافة إلى البحر'],
        'cmp_furnished' => ['Eşyalı', 'Furnished', 'С мебелью', 'Möbliert', 'مفروش'],
        'cmp_fee' => ['Aidat', 'Service charge', 'Обслуживание', 'Hausgeld', 'رسوم الخدمة'],
        'cmp_features' => ['Özellikler', 'Features', 'Особенности', 'Ausstattung', 'المميزات'],
        'cmp_agent' => ['İlan sahibi', 'Listed by', 'Продавец', 'Anbieter', 'المعلن'],
        'cmp_yes' => ['Evet', 'Yes', 'Да', 'Ja', 'نعم'],
        'cmp_no' => ['Hayır', 'No', 'Нет', 'Nein', 'لا'],
        'cmp_lowest' => ['en uygun', 'lowest', 'ниже всех', 'am günstigsten', 'الأقل'],

        // Kredi hesaplayıcı
        'mg_title' => ['Kredi hesaplayıcı', 'Mortgage calculator', 'Ипотечный калькулятор', 'Kreditrechner', 'حاسبة القرض'],
        'mg_down' => ['Peşinat (%)', 'Down payment (%)', 'Первый взнос (%)', 'Anzahlung (%)', 'الدفعة الأولى (%)'],
        'mg_years' => ['Vade (yıl)', 'Term (years)', 'Срок (лет)', 'Laufzeit (Jahre)', 'المدة (سنوات)'],
        'mg_rate' => ['Yıllık faiz (%)', 'Annual interest (%)', 'Годовая ставка (%)', 'Jahreszins (%)', 'الفائدة السنوية (%)'],
        'mg_loan' => ['Kredi tutarı', 'Loan amount', 'Сумма кредита', 'Kreditbetrag', 'مبلغ القرض'],
        'mg_monthly' => ['Aylık taksit', 'Monthly payment', 'Ежемесячный платёж', 'Monatliche Rate', 'القسط الشهري'],
        'mg_total' => ['Toplam geri ödeme', 'Total repayment', 'Общая сумма выплат', 'Gesamtrückzahlung', 'إجمالي السداد'],
        'mg_interest' => ['Toplam faiz', 'Total interest', 'Всего процентов', 'Zinsen gesamt', 'إجمالي الفائدة'],
        'mg_note' => ['Yaklaşık hesaptır. Gerçek faiz ve koşullar bankaya ve alıcının durumuna göre değişir; yabancı alıcılar için KKTC’de kredi seçenekleri sınırlı olabilir.', 'Approximate calculation. Actual rates and terms depend on the bank and the buyer; mortgage options in North Cyprus can be limited for foreign buyers.', 'Приблизительный расчёт. Реальные ставки и условия зависят от банка и покупателя; для иностранцев ипотечные варианты на Северном Кипре могут быть ограничены.', 'Ungefähre Berechnung. Tatsächliche Zinsen und Bedingungen hängen von der Bank und dem Käufer ab; für ausländische Käufer sind Finanzierungen in Nordzypern oft eingeschränkt.', 'حساب تقريبي. تعتمد الفائدة والشروط الفعلية على البنك والمشتري؛ وقد تكون خيارات التمويل في شمال قبرص محدودة للمشترين الأجانب.'],

        // Kira getirisi
        'yl_title' => ['Kira getirisi', 'Rental yield', 'Доходность аренды', 'Mietrendite', 'العائد الإيجاري'],
        'yl_rent' => ['Beklenen aylık kira', 'Expected monthly rent', 'Ожидаемая аренда в месяц', 'Erwartete Monatsmiete', 'الإيجار الشهري المتوقع'],
        'yl_cost' => ['Yıllık masraf (aidat, bakım, sigorta)', 'Annual costs (service charge, upkeep, insurance)', 'Годовые расходы (обслуживание, ремонт, страховка)', 'Jährliche Kosten (Hausgeld, Instandhaltung, Versicherung)', 'التكاليف السنوية (رسوم الخدمة، الصيانة، التأمين)'],
        'yl_occ' => ['Doluluk (ay / yıl)', 'Occupancy (months / year)', 'Заполняемость (мес. / год)', 'Belegung (Monate / Jahr)', 'الإشغال (أشهر / سنة)'],
        'yl_gross' => ['Brüt getiri', 'Gross yield', 'Валовая доходность', 'Bruttorendite', 'العائد الإجمالي'],
        'yl_net' => ['Net getiri', 'Net yield', 'Чистая доходность', 'Nettorendite', 'العائد الصافي'],
        'yl_payback' => ['Kendini ödeme süresi', 'Payback period', 'Срок окупаемости', 'Amortisationszeit', 'فترة الاسترداد'],
        'yl_years' => ['%s yıl', '%s years', '%s лет', '%s Jahre', '%s سنة'],
        'yl_note' => ['Kira tahmini sizin girdiğiniz rakamdır; bölgedeki benzer kiralık ilanlara bakarak kontrol edin. Vergi dahil değildir.', 'The rent is your own estimate; check it against similar rentals in the area. Taxes are not included.', 'Арендная плата — ваша оценка; сравните с похожими объявлениями в районе. Налоги не учтены.', 'Die Miete ist Ihre eigene Schätzung; vergleichen Sie sie mit ähnlichen Mietangeboten in der Gegend. Steuern sind nicht enthalten.', 'الإيجار هو تقديرك الخاص؛ قارنه بعقارات مماثلة للإيجار في المنطقة. الضرائب غير مشمولة.'],
        'yl_hint' => ['Bölgedeki kiralık ilanlar', 'Rentals in this area', 'Аренда в этом районе', 'Mietangebote in der Gegend', 'عقارات للإيجار في المنطقة'],


        // Sitem ve XML (Panelim)
        'p_site' => ['Sitem ve XML', 'My website & XML', 'Мой сайт и XML', 'Website & XML', 'موقعي وXML'],
        'st_title' => ['Sitenize ilan vitrini', 'Listing showcase for your website', 'Витрина объявлений для вашего сайта', 'Angebotsvitrine für Ihre Website', 'واجهة إعلانات لموقعك'],
        'st_intro' => ['Aşağıdaki kodu kendi web sitenize bir kez yapıştırın; AdaCasa’daki yayındaki ilanlarınız orada kart olarak görünür ve siz ilan ekledikçe kendiliğinden güncellenir.', 'Paste the code below into your own website once; your published AdaCasa listings appear there as cards and update automatically as you add listings.', 'Вставьте код ниже на свой сайт один раз: ваши опубликованные объявления AdaCasa появятся там карточками и будут обновляться автоматически.', 'Fügen Sie den Code unten einmal in Ihre Website ein; Ihre veröffentlichten AdaCasa-Angebote erscheinen dort als Karten und aktualisieren sich automatisch.', 'الصق الرمز أدناه في موقعك مرة واحدة؛ ستظهر إعلاناتك المنشورة على AdaCasa كبطاقات وتتحدث تلقائياً.'],
        'st_noslug' => ['Önce profilinizde vitrin adresi (kısa ad) belirleyin; kod onunla daha düzgün görünür.', 'Set a showcase address (short name) in your profile first.', 'Сначала задайте адрес витрины (короткое имя) в профиле.', 'Legen Sie zuerst im Profil eine Vitrinen-Adresse (Kurzname) fest.', 'حدد أولاً عنوان الواجهة (اسماً قصيراً) في ملفك.'],
        'st_code' => ['Yerleştirme kodu', 'Embed code', 'Код для вставки', 'Einbettungscode', 'رمز التضمين'],
        'st_copy' => ['Kodu kopyala', 'Copy code', 'Скопировать код', 'Code kopieren', 'انسخ الرمز'],
        'st_copied' => ['Kopyalandı ✓', 'Copied ✓', 'Скопировано ✓', 'Kopiert ✓', 'تم النسخ ✓'],
        'st_opt_lang' => ['dil: tr, en, ru, de, ar', 'language: tr, en, ru, de, ar', 'язык: tr, en, ru, de, ar', 'Sprache: tr, en, ru, de, ar', 'اللغة: tr, en, ru, de, ar'],
        'st_opt_mode' => ['yalnız satılık / kiralık / günlük', 'only sale / rent / daily', 'только продажа / аренда / посуточно', 'nur Kauf / Miete / täglich', 'للبيع / للإيجار / يومي فقط'],
        'st_opt_cur' => ['para birimi: GBP, EUR, USD, TRY', 'currency: GBP, EUR, USD, TRY', 'валюта: GBP, EUR, USD, TRY', 'Währung: GBP, EUR, USD, TRY', 'العملة: GBP, EUR, USD, TRY'],
        'st_opt_n' => ['kaç ilan gösterilsin (3–48, varsayılan 12)', 'how many listings (3–48, default 12)', 'сколько объявлений (3–48, по умолчанию 12)', 'Anzahl Angebote (3–48, Standard 12)', 'عدد الإعلانات (3–48، الافتراضي 12)'],
        'st_how' => ['WordPress’te: sayfaya “Özel HTML” bloğu ekleyip kodu yapıştırın. Wix/diğerlerinde: “HTML gömme” öğesi. İlana tıklayan ziyaretçi AdaCasa’daki ilanınızı yeni sekmede açar; talepler size gelir.', 'WordPress: add a “Custom HTML” block and paste the code. Wix/others: an “Embed HTML” element. Visitors who click open your listing on AdaCasa in a new tab; enquiries come to you.', 'WordPress: добавьте блок «Произвольный HTML» и вставьте код. Wix и др.: элемент «Встроить HTML». Клик открывает ваше объявление на AdaCasa в новой вкладке; заявки приходят вам.', 'WordPress: „Individuelles HTML“-Block einfügen und Code einfügen. Wix/andere: „HTML einbetten“. Ein Klick öffnet Ihr Angebot auf AdaCasa in einem neuen Tab; Anfragen kommen zu Ihnen.', 'ووردبريس: أضف كتلة «HTML مخصص» والصق الرمز. Wix وغيرها: عنصر «تضمين HTML». النقر يفتح إعلانك على AdaCasa في تبويب جديد؛ وتصلك الطلبات.'],
        'st_preview' => ['Önizleme', 'Preview', 'Предпросмотр', 'Vorschau', 'معاينة'],
        'xm_title' => ['XML ile ilan aktarma', 'Import listings via XML', 'Импорт объявлений через XML', 'Angebote per XML importieren', 'استيراد الإعلانات عبر XML'],
        'xm_intro' => ['İlanlarınız kendi sitenizde ya da ilan yazılımınızda duruyorsa, XML akış adresini yazın: ilanlar AdaCasa’ya kendiliğinden aktarılır, 5 dile çevrilir ve her gün güncellenir.', 'If your listings live on your own website or listing software, enter its XML feed address: listings are imported to AdaCasa automatically, translated into 5 languages and updated daily.', 'Если ваши объявления есть на вашем сайте или в CRM, укажите адрес XML-фида: объявления автоматически перенесутся на AdaCasa, переведутся на 5 языков и будут обновляться ежедневно.', 'Wenn Ihre Angebote auf Ihrer Website oder in Ihrer Software liegen, geben Sie die XML-Feed-Adresse ein: Angebote werden automatisch übernommen, in 5 Sprachen übersetzt und täglich aktualisiert.', 'إذا كانت إعلاناتك على موقعك أو برنامجك، أدخل عنوان موجز XML: تُستورد الإعلانات تلقائياً وتُترجم إلى 5 لغات وتُحدَّث يومياً.'],
        'xm_url' => ['XML akış adresi', 'XML feed address', 'Адрес XML-фида', 'XML-Feed-Adresse', 'عنوان موجز XML'],
        'xm_consent' => ['Bu akıştaki ilanlar bana/ofisime aittir ve AdaCasa’da yayınlanmasına izin veriyorum.', 'The listings in this feed belong to me/my office and I allow them to be published on AdaCasa.', 'Объявления в этом фиде принадлежат мне/моему офису, и я разрешаю публиковать их на AdaCasa.', 'Die Angebote in diesem Feed gehören mir/meinem Büro und ich erlaube ihre Veröffentlichung auf AdaCasa.', 'الإعلانات في هذا الموجز ملك لي/لمكتبي وأوافق على نشرها على AdaCasa.'],
        'xm_check' => ['Şimdi kontrol et', 'Check now', 'Проверить сейчас', 'Jetzt prüfen', 'تحقق الآن'],
        'xm_last' => ['Son okuma', 'Last read', 'Последнее чтение', 'Zuletzt gelesen', 'آخر قراءة'],
        'xm_found' => ['Akıştaki ilan', 'In feed', 'В фиде', 'Im Feed', 'في الموجز'],
        'xm_imported' => ['Aktarılan', 'Imported', 'Импортировано', 'Importiert', 'تم استيراده'],
        'xm_queue' => ['Sırada', 'Queued', 'В очереди', 'In Warteschlange', 'في الانتظار'],
        'xm_rules' => ['Yeni ilanlar birkaç dakika içinde sırayla eklenir (fotoğraflar akıştan alınır, en çok 15). Akıştan kalkan ilan AdaCasa’da pasife alınır, silinmez. Bilgisi eksik ilan taslakta kalır; İlanlarım’dan tamamlayabilirsiniz. Adresi silip kaydederseniz aktarım durur.', 'New listings are added one by one within minutes (photos come from the feed, max 15). A listing removed from the feed is set to passive on AdaCasa, not deleted. Listings with missing details stay as drafts; complete them under My listings. Clear the address and save to stop importing.', 'Новые объявления добавляются по очереди в течение нескольких минут (фото из фида, до 15). Объявление, удалённое из фида, становится неактивным, а не удаляется. Объявления с недостающими данными остаются черновиками. Чтобы остановить импорт, очистите адрес и сохраните.', 'Neue Angebote werden innerhalb von Minuten nacheinander hinzugefügt (Fotos aus dem Feed, max. 15). Aus dem Feed entfernte Angebote werden passiv gesetzt, nicht gelöscht. Unvollständige Angebote bleiben Entwürfe. Adresse leeren und speichern, um den Import zu stoppen.', 'تُضاف الإعلانات الجديدة تباعاً خلال دقائق (الصور من الموجز، 15 كحد أقصى). الإعلان المحذوف من الموجز يصبح غير نشط ولا يُحذف. الإعلانات الناقصة تبقى مسودات. لإيقاف الاستيراد امسح العنوان واحفظ.'],

        // Alan çevirici
        'ac_title' => ['Alan çevirici', 'Area converter', 'Конвертер площади', 'Flächenrechner', 'محوّل المساحة'],
        'ac_note' => ['KKTC’de 1 dönüm = 1.338 m² (eski Osmanlı dönümü); 1 m² ≈ 10,764 ayakkare.', 'In North Cyprus 1 dönüm = 1,338 m² (old Ottoman dönüm); 1 m² ≈ 10.764 sq ft.', 'На Северном Кипре 1 дёнюм = 1 338 м² (старый османский дёнюм); 1 м² ≈ 10,764 кв. фута.', 'In Nordzypern ist 1 Dönüm = 1.338 m² (alter osmanischer Dönüm); 1 m² ≈ 10,764 sq ft.', 'في شمال قبرص الدونم = 1338 م² (الدونم العثماني القديم)؛ 1 م² ≈ 10.764 قدم مربع.'],
        'ac_sqft' => ['ayakkare', 'sq ft', 'кв. фут', 'sq ft', 'قدم²'],
        'ac_donum' => ['dönüm', 'dönüm', 'дёнюм', 'Dönüm', 'دونم'],
        'ac_acre' => ['akre', 'acre', 'акр', 'Acre', 'فدان'],
    ]);
});
