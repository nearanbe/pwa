<?php
/**
 * Tema 1.45 metinleri: projeler listesi süzgeci, satıldı, proje favorisi/takibi, önemli yerler, proje PDF'i. Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'pj_list_sub' => ['KKTC’deki yeni konut projeleri: daire stoku, ödeme planı, inşaat durumu ve teslim tarihi tek sayfada.', 'New developments in North Cyprus: unit availability, payment plans, construction progress and delivery dates on one page.', 'Новые проекты Северного Кипра: наличие квартир, планы оплаты, ход строительства и сроки сдачи на одной странице.', 'Neubauprojekte in Nordzypern: verfügbare Einheiten, Zahlungspläne, Baufortschritt und Übergabetermine auf einer Seite.', 'مشاريع جديدة في شمال قبرص: الوحدات المتاحة وخطط الدفع وسير البناء ومواعيد التسليم في صفحة واحدة.'],
        'pj_f_title' => ['Proje ara', 'Search projects', 'Поиск проектов', 'Projekte suchen', 'ابحث عن مشروع'],
        'pj_f_city' => ['Tüm şehirler', 'All towns', 'Все города', 'Alle Orte', 'كل المدن'],
        'pj_f_type' => ['Tüm proje türleri', 'All project types', 'Все типы', 'Alle Projektarten', 'كل أنواع المشاريع'],
        'pj_f_build' => ['İnşaat durumu', 'Construction status', 'Стадия строительства', 'Baustatus', 'حالة البناء'],
        'pj_f_delivery' => ['Teslim tarihi', 'Delivery', 'Сдача', 'Übergabe', 'التسليم'],
        'pj_f_ready' => ['Teslime hazır', 'Ready to move in', 'Готово к заселению', 'Bezugsfertig', 'جاهز للسكن'],
        'pj_f_until' => ['%s sonuna kadar', 'By end of %s', 'До конца %s', 'Bis Ende %s', 'بحلول نهاية %s'],
        'pj_f_dev' => ['Tüm firmalar', 'All developers', 'Все застройщики', 'Alle Bauträger', 'كل المطورين'],
        'pj_f_max' => ['En çok fiyat (£)', 'Max price (£)', 'Цена до (£)', 'Max. Preis (£)', 'أقصى سعر (£)'],
        'pj_f_clear' => ['Süzgeci temizle', 'Clear filters', 'Сбросить', 'Filter zurücksetzen', 'مسح الفلاتر'],
        'pj_count' => ['%d proje', '%d projects', 'Проектов: %d', '%d Projekte', '%d مشاريع'],
        'pj_sort_default' => ['Önerilen sıra', 'Recommended', 'Рекомендуемые', 'Empfohlen', 'المقترح'],
        'pj_sort_delivery' => ['Teslim tarihi (en yakın)', 'Delivery (soonest)', 'Сдача (ближайшая)', 'Übergabe (früheste)', 'التسليم (الأقرب)'],
        'pj_map_note' => ['Haritada %s / %s proje gösteriliyor (konumu girilmiş olanlar).', 'Showing %s of %s projects that have a location.', 'На карте %s из %s проектов.', '%s von %s Projekten mit Standort auf der Karte.', 'عرض %s من %s مشاريع لها موقع على الخريطة.'],
        'pj_sold_out' => ['Satıldı', 'Sold out', 'Продано', 'Ausverkauft', 'بيعت بالكامل'],
        'pj_sold_out_note' => ['Bu projedeki tüm daireler satıldı. Firmanın diğer projelerine aşağıdan bakabilir ya da daire boşalırsa haber almak için projeyi takip edebilirsiniz.', 'All units in this project are sold. See the developer’s other projects below, or follow the project to hear if a unit becomes available.', 'Все квартиры в этом проекте проданы. Посмотрите другие проекты застройщика ниже или подпишитесь, чтобы узнать, если квартира освободится.', 'Alle Einheiten dieses Projekts sind verkauft. Weitere Projekte des Bauträgers finden Sie unten, oder folgen Sie dem Projekt, falls eine Einheit frei wird.', 'بيعت جميع الوحدات في هذا المشروع. اطلع على مشاريع المطور الأخرى أدناه أو تابع المشروع لنعلمك إذا توفرت وحدة.'],
        'al_pj_btn' => ['Projeyi takip et', 'Follow project', 'Следить за проектом', 'Projekt folgen', 'تابع المشروع'],
        'al_pj_on' => ['Takip ediliyor', 'Following', 'Вы следите', 'Sie folgen', 'تتابعه'],
        'al_pj_h' => ['Projeyi takip et', 'Follow this project', 'Следить за проектом', 'Diesem Projekt folgen', 'تابع هذا المشروع'],
        'al_pj_p' => ['Daire boşalırsa, başlangıç fiyatı düşerse ya da inşaat günlüğüne yeni bilgi eklenirse haber verelim.', 'We will let you know if a unit becomes available, the starting price drops or there is a new construction update.', 'Сообщим, если освободится квартира, снизится стартовая цена или появится новость о стройке.', 'Wir informieren Sie, wenn eine Einheit frei wird, der Einstiegspreis sinkt oder es einen neuen Baufortschritt gibt.', 'سنُعلمك إذا توفرت وحدة أو انخفض سعر البداية أو نُشر تحديث جديد عن البناء.'],
        'pj_pdf' => ['PDF indir', 'Download PDF', 'Скачать PDF', 'PDF herunterladen', 'تنزيل PDF'],
        'pj_pdf_long' => ['Proje bilgilerini PDF olarak indir', 'Download project details as PDF', 'Скачать информацию о проекте (PDF)', 'Projektinfos als PDF herunterladen', 'تنزيل تفاصيل المشروع بصيغة PDF'],
        'pj_views' => ['görüntülenme', 'views', 'просмотров', 'Aufrufe', 'مشاهدة'],
        'pj_favs' => ['favori', 'saves', 'в избранном', 'gemerkt', 'حفظ'],
        'pj_places_h' => ['Bu projenin yakınında neler var?', 'What’s near this project?', 'Что рядом с проектом?', 'Was ist in der Nähe?', 'ماذا يوجد بالقرب من المشروع؟'],
        'pj_places_note' => ['Kuş uçuşu mesafe · © OpenStreetMap katkıcıları', 'Straight-line distance · © OpenStreetMap contributors', 'Расстояние по прямой · © участники OpenStreetMap', 'Luftlinie · © OpenStreetMap-Mitwirkende', 'المسافة بخط مستقيم · © مساهمو OpenStreetMap'],
        'pf_autotr' => ['En az bir dilde yazmanız yeterli: proje yayına alınınca boş bırakılan diller otomatik çevrilir. Kendi yazdığınız metne dokunulmaz.', 'Writing in one language is enough: once the project is published, empty languages are translated automatically. Your own text is never changed.', 'Достаточно одного языка: после публикации пустые языки переводятся автоматически. Ваш текст не меняется.', 'Eine Sprache genügt: Nach der Veröffentlichung werden leere Sprachen automatisch übersetzt. Ihr eigener Text bleibt unverändert.', 'يكفي أن تكتب بلغة واحدة: بعد نشر المشروع تُترجم اللغات الفارغة تلقائيًا، ولا يتغير نصك.'],
        'pa_h' => ['Asistanla proje ekle', 'Add a project with the assistant', 'Добавить проект с помощником', 'Projekt mit dem Assistenten anlegen', 'أضف مشروعًا بمساعدة المساعد'],
        'pa_sub' => ['Broşür (PDF), fiyat/stok listesi (Excel, CSV ya da fotoğrafı) ve proje görsellerini yükleyin. Asistan bilgileri okuyup 5 dilde açıklamayla bir özet hazırlar; onaylarsanız proje taslak olarak kaydedilir, yayına almak sizin kararınız. Aynısını Telegram’dan /proje yazarak da yapabilirsiniz.', 'Upload the brochure (PDF), price/stock list (Excel, CSV or a photo of it) and project images. The assistant reads them and prepares a summary with descriptions in 5 languages; once you approve, the project is saved as a draft and you decide when to publish. You can do the same on Telegram with /proje.', 'Загрузите буклет (PDF), прайс/список квартир (Excel, CSV или фото) и изображения проекта. Помощник подготовит сводку и описания на 5 языках; после вашего подтверждения проект сохранится как черновик, публикуете вы сами. То же самое можно сделать в Telegram командой /proje.', 'Laden Sie Broschüre (PDF), Preis-/Bestandsliste (Excel, CSV oder Foto) und Projektbilder hoch. Der Assistent erstellt eine Zusammenfassung mit Beschreibungen in 5 Sprachen; nach Ihrer Bestätigung wird das Projekt als Entwurf gespeichert, veröffentlichen tun Sie selbst. Dasselbe geht in Telegram mit /proje.', 'حمّل الكتيّب (PDF) وقائمة الأسعار والوحدات (Excel أو CSV أو صورة) وصور المشروع. يقرأها المساعد ويعدّ ملخصًا مع وصف بخمس لغات؛ بعد موافقتك يُحفظ المشروع كمسودة وتقرر أنت موعد النشر. يمكنك فعل ذلك أيضًا في تيليجرام بالأمر /proje.'],
        'pa_files' => ['Dosyalar (en çok 12, her biri 25 MB)', 'Files (up to 12, 25 MB each)', 'Файлы (до 12, по 25 МБ)', 'Dateien (bis zu 12, je 25 MB)', 'الملفات (حتى 12، كل منها 25 ميغابايت)'],
        'pa_text' => ['Kısa bilgi (isteğe bağlı)', 'Short note (optional)', 'Короткая заметка (необязательно)', 'Kurze Notiz (optional)', 'ملاحظة قصيرة (اختياري)'],
        'pa_text_ph' => ['Örn. Teslim Haziran 2027, %35 peşin 36 ay faizsiz, 2+1’ler £145.000’den', 'e.g. Delivery June 2027, 35% down + 36 months interest-free, 2+1 from £145,000', 'напр. Сдача июнь 2027, 35% взнос + 36 мес. без процентов, 2+1 от £145 000', 'z. B. Übergabe Juni 2027, 35 % Anzahlung + 36 Monate zinsfrei, 2+1 ab £145.000', 'مثال: التسليم يونيو 2027، دفعة أولى 35% و36 شهرًا بدون فوائد، 2+1 من £145,000'],
        'pa_go' => ['Asistana gönder', 'Send to assistant', 'Отправить помощнику', 'An den Assistenten senden', 'أرسل إلى المساعد'],
        'pa_understood' => ['Anladıklarım', 'What I understood', 'Что я понял', 'Was ich verstanden habe', 'ما فهمته'],
        'pa_confirm' => ['Onaylıyor musunuz? Eksik ya da yanlış varsa aşağıya yazıp “Düzelt” demeniz yeterli.', 'Do you approve? If something is missing or wrong, just write it below and press “Correct”.', 'Подтверждаете? Если что-то не так, напишите ниже и нажмите «Исправить».', 'Stimmt das? Wenn etwas fehlt oder falsch ist, schreiben Sie es unten und klicken Sie auf „Korrigieren“.', 'هل توافق؟ إذا كان هناك نقص أو خطأ فاكتبه بالأسفل واضغط «تصحيح».'],
        'pa_fix' => ['Düzeltme (örn. teslim 2027 Haziran, 3+1 fiyatı 220 bin)', 'Correction (e.g. delivery June 2027, 3+1 price 220k)', 'Исправление (напр. сдача июнь 2027, 3+1 — 220 тыс.)', 'Korrektur (z. B. Übergabe Juni 2027, 3+1 Preis 220 Tsd.)', 'تصحيح (مثال: التسليم يونيو 2027، سعر 3+1 هو 220 ألفًا)'],
        'pa_fix_btn' => ['Düzelt', 'Correct', 'Исправить', 'Korrigieren', 'تصحيح'],
        'pa_save' => ['Onaylıyorum, taslak olarak kaydet', 'Approve and save as draft', 'Подтвердить и сохранить черновик', 'Bestätigen, als Entwurf speichern', 'موافق، احفظه كمسودة'],
        'pa_wait' => ['Asistan belgeleri okuyor, 1–2 dakika sürebilir…', 'The assistant is reading the files, this can take 1–2 minutes…', 'Помощник читает файлы, это может занять 1–2 минуты…', 'Der Assistent liest die Dateien, das kann 1–2 Minuten dauern…', 'يقرأ المساعد الملفات، قد يستغرق ذلك دقيقة أو دقيقتين…'],
        'pa_upd_h' => ['Mesajla güncelle', 'Update by message', 'Обновить сообщением', 'Per Nachricht aktualisieren', 'حدّث برسالة'],
        'pa_upd_sub' => ['Ne değiştiğini yazın; asistan daire listesini, fiyatları ve inşaat günlüğünü günceller. Kaydetmeden önce size gösterir.', 'Write what changed; the assistant updates the unit list, prices and construction log, and shows you before saving.', 'Напишите, что изменилось; помощник обновит список квартир, цены и ход строительства и покажет вам перед сохранением.', 'Schreiben Sie, was sich geändert hat; der Assistent aktualisiert Einheitenliste, Preise und Baufortschritt und zeigt es vor dem Speichern.', 'اكتب ما الذي تغيّر؛ يحدّث المساعد قائمة الوحدات والأسعار وسجل البناء ويعرضها عليك قبل الحفظ.'],
        'pa_upd_ph' => ['Örn. B blok 3 nolu daire satıldı, A-5 opsiyonlu, kaba inşaat bitti %60', 'e.g. Unit B-3 sold, A-5 reserved, shell completed 60%', 'напр. Квартира B-3 продана, A-5 забронирована, коробка готова 60%', 'z. B. Einheit B-3 verkauft, A-5 reserviert, Rohbau fertig 60 %', 'مثال: الوحدة B-3 بيعت، A-5 محجوزة، انتهى الهيكل 60%'],
        'pa_apply' => ['Onaylıyorum, kaydet', 'Approve and save', 'Подтвердить и сохранить', 'Bestätigen und speichern', 'موافق، احفظ'],
        'pa_none' => ['Değişecek bir şey bulamadım, daha açık yazabilir misiniz?', 'I could not find anything to change. Could you be more specific?', 'Не нашёл, что изменить. Уточните, пожалуйста.', 'Ich habe nichts zu ändern gefunden. Können Sie es genauer schreiben?', 'لم أجد ما يجب تغييره. هل يمكنك التوضيح أكثر؟'],
        'pa_done' => ['Kaydedildi', 'Saved', 'Сохранено', 'Gespeichert', 'تم الحفظ'],
    ]);
});
