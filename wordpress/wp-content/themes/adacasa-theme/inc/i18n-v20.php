<?php
/**
 * Tema 1.20 metinleri: proje sayfası (stok tablosu, ödeme adımları, inşaat günlüğü, yakın yerler, geliştirici) ve proje paketleri.
 * Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        // Havale / EFT (1.21)
        'pay_tl_eq' => ['≈ %s (bugünkü kur)', '≈ %s (today’s rate)', '≈ %s (по курсу сегодня)', '≈ %s (heutiger Kurs)', '≈ %s (سعر اليوم)'],
        'pay_send' => ['Gönderilecek tutar', 'Amount to send', 'Сумма к переводу', 'Zu überweisender Betrag', 'المبلغ المطلوب تحويله'],
        'pay_rate' => ['%1$s · kur %2$s (sipariş anında sabitlendi)', '%1$s · rate %2$s (fixed when ordered)', '%1$s · курс %2$s (зафиксирован при заказе)', '%1$s · Kurs %2$s (bei Bestellung fixiert)', '%1$s · السعر %2$s (ثُبّت عند الطلب)'],
        'pay_ref_code' => ['Referans kodu', 'Reference code', 'Код платежа', 'Referenzcode', 'رمز المرجع'],
        'pay_ref_hint' => ['EFT / havale açıklamasına yalnızca bu kodu yazın. Ödemenizi bu kodla eşleştiririz.', 'Write only this code in the transfer description. We match your payment with it.', 'Укажите в назначении платежа только этот код — по нему мы найдём ваш платёж.', 'Geben Sie im Verwendungszweck nur diesen Code an. Damit ordnen wir Ihre Zahlung zu.', 'اكتب هذا الرمز فقط في وصف التحويل؛ نطابق دفعتك به.'],
        'pay_bank_info' => ['Havale bilgileri', 'Transfer details', 'Реквизиты', 'Überweisungsdaten', 'بيانات التحويل'],
        'pay_bank_hint2' => ['Ödeme hesabımıza geçince paketiniz tanımlanır. İsterseniz dekontu aşağıdaki Siparişlerim listesinden yükleyin; bu bilgiler e-postanıza da gönderildi.', 'Your package is activated once the payment reaches our account. You can upload the receipt in My orders below; these details were also emailed to you.', 'Пакет активируется после поступления оплаты. Квитанцию можно загрузить в «Мои заказы» ниже; реквизиты также отправлены вам на почту.', 'Ihr Paket wird aktiviert, sobald die Zahlung eingeht. Den Beleg können Sie unten unter Meine Bestellungen hochladen; die Daten wurden Ihnen auch per E-Mail gesendet.', 'تُفعَّل باقتك عند وصول الدفعة إلى حسابنا. يمكنك رفع الإيصال من طلباتي أدناه؛ وأُرسلت هذه البيانات إلى بريدك أيضاً.'],
        'pay_copied' => ['Kopyalandı', 'Copied', 'Скопировано', 'Kopiert', 'تم النسخ'],
        // Panel formu
        'pf_key_pct' => ['Teslimde ödeme (%)', 'Paid on handover (%)', 'Оплата при сдаче (%)', 'Bei Übergabe (%)', 'الدفع عند التسليم (%)'],
        'pf_post_months' => ['Bunların kaçı teslimden sonra (ay)', 'Of which after handover (months)', 'Из них после сдачи (мес.)', 'Davon nach Übergabe (Monate)', 'منها بعد التسليم (أشهر)'],
        'pf_interest_free' => ['Taksitler faizsiz', 'Interest-free instalments', 'Рассрочка без процентов', 'Zinsfreie Raten', 'أقساط بلا فوائد'],
        'pf_stock' => ['Daire stok tablosu (satış durumu)', 'Unit stock table (sales status)', 'Таблица квартир (статус продаж)', 'Einheitentabelle (Verkaufsstatus)', 'جدول الوحدات (حالة البيع)'],
        'pf_stock_hint' => [
            'Her daireyi bir satıra yazın. Excel’deki listenizi (Blok, Kat, Daire no, Tip, m², Fiyat, Durum sütunları) kopyalayıp aşağıdaki kutuya yapıştırabilirsiniz. Durum: satışta / opsiyonlu / satıldı.',
            'One unit per row. You can copy your Excel list (Block, Floor, Unit no, Type, m², Price, Status columns) and paste it into the box below. Status: available / reserved / sold.',
            'Одна квартира — одна строка. Можно скопировать список из Excel (Блок, Этаж, №, Тип, м², Цена, Статус) и вставить в поле ниже. Статус: в продаже / бронь / продано.',
            'Eine Einheit pro Zeile. Sie können Ihre Excel-Liste (Block, Etage, Nr., Typ, m², Preis, Status) kopieren und unten einfügen. Status: verfügbar / reserviert / verkauft.',
            'وحدة واحدة في كل سطر. يمكنك نسخ قائمتك من Excel (المبنى، الطابق، رقم الوحدة، النوع، م²، السعر، الحالة) ولصقها في المربع أدناه. الحالة: متاح / محجوز / مباع.',
        ],
        'pf_stock_paste' => ['Excel’den yapıştır', 'Paste from Excel', 'Вставить из Excel', 'Aus Excel einfügen', 'لصق من Excel'],
        'pf_stock_added' => ['%s satır eklendi', '%s rows added', 'Добавлено строк: %s', '%s Zeilen hinzugefügt', 'تمت إضافة %s صفوف'],
        'pf_block' => ['Blok', 'Block', 'Блок', 'Block', 'المبنى'],
        'pf_floor' => ['Kat', 'Floor', 'Этаж', 'Etage', 'الطابق'],
        'pf_unit_no' => ['Daire no', 'Unit no', '№ кв.', 'Nr.', 'رقم الوحدة'],
        'pf_status' => ['Durum', 'Status', 'Статус', 'Status', 'الحالة'],
        'pf_updates' => ['İnşaat günlüğü', 'Construction log', 'Журнал строительства', 'Baufortschritt', 'سجل البناء'],
        'pf_updates_hint' => [
            'Her ay kısa bir not ve ilerleme yüzdesi ekleyin. Alıcılar projenin gerçekten ilerlediğini görür; en yeni kayıt genel ilerlemeyi de günceller.',
            'Add a short note and progress percentage every month. Buyers see that the project really moves forward; the newest entry also updates overall progress.',
            'Каждый месяц добавляйте короткую заметку и процент готовности. Покупатели видят реальный ход стройки; последняя запись обновляет общий прогресс.',
            'Fügen Sie jeden Monat eine kurze Notiz und den Fortschritt in Prozent hinzu. Käufer sehen, dass das Projekt wirklich vorankommt; der neueste Eintrag aktualisiert den Gesamtfortschritt.',
            'أضف ملاحظة قصيرة ونسبة التقدم كل شهر. يرى المشترون أن المشروع يتقدم فعلاً؛ وأحدث إدخال يحدّث التقدم العام.',
        ],
        'pf_upd_month' => ['Ay', 'Month', 'Месяц', 'Monat', 'الشهر'],
        'pf_upd_note' => ['Not (ör. 3. kat betonu döküldü)', 'Note (e.g. 3rd floor slab poured)', 'Заметка (напр. залит 3-й этаж)', 'Notiz (z. B. 3. Etage betoniert)', 'ملاحظة (مثلاً: صُبّ سقف الطابق الثالث)'],
        'pf_add_update' => ['Güncelleme ekle', 'Add update', 'Добавить запись', 'Eintrag hinzufügen', 'إضافة تحديث'],
        'pf_nearby' => ['Yakın yerler (km)', 'Nearby places (km)', 'Рядом (км)', 'In der Nähe (km)', 'الأماكن القريبة (كم)'],
        'pf_dev' => ['Geliştirici bilgileri', 'Developer details', 'О застройщике', 'Angaben zum Bauträger', 'بيانات المطوّر'],
        'pf_dev_since' => ['Kuruluş yılı', 'Founded in', 'Год основания', 'Gegründet', 'سنة التأسيس'],
        'pf_dev_delivered' => ['Teslim edilen proje sayısı', 'Projects delivered', 'Сданных проектов', 'Fertiggestellte Projekte', 'مشاريع مسلّمة'],
        'pf_permit' => ['İnşaat izni / ruhsat no', 'Building permit no', '№ разрешения на строительство', 'Baugenehmigungs-Nr.', 'رقم رخصة البناء'],
        // Proje sayfası
        'pj_stock' => ['Satış durumu', 'Availability', 'Наличие квартир', 'Verfügbarkeit', 'التوفر'],
        'pj_stock_sum' => ['%1$s satışta · %2$s opsiyonlu · %3$s satıldı', '%1$s available · %2$s reserved · %3$s sold', 'В продаже: %1$s · бронь: %2$s · продано: %3$s', '%1$s verfügbar · %2$s reserviert · %3$s verkauft', '%1$s متاح · %2$s محجوز · %3$s مباع'],
        'pj_price' => ['Fiyat', 'Price', 'Цена', 'Preis', 'السعر'],
        'pj_all' => ['Tümü', 'All', 'Все', 'Alle', 'الكل'],
        'pj_only_avail' => ['Yalnız satıştakiler', 'Available only', 'Только в продаже', 'Nur verfügbare', 'المتاح فقط'],
        'pj_ask_unit' => ['Sor', 'Ask', 'Спросить', 'Anfragen', 'استفسر'],
        'pj_lead_unit' => ['Merhaba, %1$s projesindeki %2$s dairesi hakkında bilgi almak istiyorum.', 'Hello, I would like information about unit %2$s in %1$s.', 'Здравствуйте, интересует квартира %2$s в проекте %1$s.', 'Hallo, ich interessiere mich für die Einheit %2$s im Projekt %1$s.', 'مرحباً، أرغب في معلومات عن الوحدة %2$s في مشروع %1$s.'],
        'pj_pay_steps' => ['Ödeme adımları', 'Payment steps', 'Этапы оплаты', 'Zahlungsschritte', 'مراحل الدفع'],
        'pj_step_down' => ['Peşinat', 'Down payment', 'Первый взнос', 'Anzahlung', 'الدفعة الأولى'],
        'pj_step_inst' => ['%s ay taksit', '%s monthly instalments', 'Рассрочка на %s мес.', '%s Monatsraten', '%s قسطاً شهرياً'],
        'pj_step_post' => ['%s ayı teslimden sonra', '%s of them after handover', 'из них %s после сдачи', 'davon %s nach Übergabe', 'منها %s بعد التسليم'],
        'pj_step_key' => ['Teslimde', 'On handover', 'При сдаче', 'Bei Übergabe', 'عند التسليم'],
        'pj_interest_free' => ['Faizsiz', 'Interest-free', 'Без процентов', 'Zinsfrei', 'بلا فوائد'],
        'pj_calc_key' => ['Teslimde ödenecek', 'Due on handover', 'К оплате при сдаче', 'Fällig bei Übergabe', 'المستحق عند التسليم'],
        'pj_log' => ['İnşaat günlüğü', 'Construction log', 'Ход строительства', 'Baufortschritt', 'سجل البناء'],
        'pj_log_last' => ['Son güncelleme: %s', 'Last update: %s', 'Последнее обновление: %s', 'Letzte Aktualisierung: %s', 'آخر تحديث: %s'],
        'pj_log_old' => ['Bu projenin ilerleme bilgisi %s aydır güncellenmedi; güncel durumu satıcıya sorun.', 'Progress has not been updated for %s months; ask the seller for the current status.', 'Информация о ходе стройки не обновлялась %s мес.; уточните у продавца.', 'Der Fortschritt wurde seit %s Monaten nicht aktualisiert; fragen Sie den Verkäufer nach dem aktuellen Stand.', 'لم يُحدَّث التقدم منذ %s أشهر؛ اسأل البائع عن الوضع الحالي.'],
        'pj_nearby' => ['Yakın yerler', 'Nearby', 'Рядом', 'In der Nähe', 'بالقرب'],
        'pj_dev' => ['Geliştirici', 'Developer', 'Застройщик', 'Bauträger', 'المطوّر'],
        'pj_dev_since' => ['Kuruluş', 'Founded', 'Основан', 'Gegründet', 'التأسيس'],
        'pj_dev_delivered' => ['Teslim edilen proje', 'Projects delivered', 'Сдано проектов', 'Fertiggestellte Projekte', 'مشاريع مسلّمة'],
        'pj_permit' => ['İnşaat izni', 'Building permit', 'Разрешение на строительство', 'Baugenehmigung', 'رخصة البناء'],
        'pj_featured' => ['Öne çıkan proje', 'Featured project', 'Рекомендуемый проект', 'Empfohlenes Projekt', 'مشروع مميز'],
        'pj_trust_note' => ['Bilgiler geliştirici tarafından verilmiştir. Satın almadan önce izin ve tapu durumunu avukatınıza doğrulatın.', 'Details are provided by the developer. Have your lawyer verify permits and title before buying.', 'Данные предоставлены застройщиком. Перед покупкой проверьте разрешения и право собственности у юриста.', 'Angaben stammen vom Bauträger. Lassen Sie Genehmigungen und Eigentum vor dem Kauf von Ihrem Anwalt prüfen.', 'المعلومات مقدَّمة من المطوّر. اطلب من محاميك التحقق من التراخيص والملكية قبل الشراء.'],
        // Proje paketleri
        'pp_h' => ['İnşaat firmaları için proje paketleri', 'Project packages for developers', 'Пакеты для застройщиков', 'Projektpakete für Bauträger', 'باقات المشاريع للمطوّرين'],
        'pp_p' => [
            'Her paket bir proje içindir. Talepler komisyonsuz doğrudan size gelir; sözleşme ve otomatik yenileme yok. Lansman: sitedeki ilk 10 proje ile ilk 100 firmanın ve kurucu danışmanların ilk projesi 3 ay ücretsiz.',
            'Each package covers one project. Enquiries come straight to you with no commission; no contract and no automatic renewal. Launch offer: the first 10 projects on the site, and the first project of each of the first 100 firms and of every founding agent, are free for 3 months.',
            'Каждый пакет — на один проект. Заявки приходят напрямую, без комиссии; без договора и автопродления. Запуск: первые 10 проектов на сайте и первый проект каждой из первых 100 компаний и каждого риелтора-основателя — 3 месяца бесплатно.',
            'Jedes Paket gilt für ein Projekt. Anfragen gehen provisionsfrei direkt an Sie; kein Vertrag, keine automatische Verlängerung. Startangebot: Die ersten 10 Projekte auf der Website sowie das erste Projekt der ersten 100 Firmen und jedes Gründungsmaklers sind 3 Monate gratis.',
            'كل باقة لمشروع واحد. تصلك الطلبات مباشرة بلا عمولة؛ بلا عقد وبلا تجديد تلقائي. عرض الإطلاق: أول 10 مشاريع على الموقع وأول مشروع لكل شركة من أول 100 شركة ولكل وسيط مؤسس مجاناً لمدة 3 أشهر.',
        ],
    ]);
});
