<?php
/**
 * Tema 1.32: İlan Asistanı (Panelim → İlan Asistanı) metinleri. Sıra: tr, en, ru, de, ar.
 * ae_la_strings() asistan.js'e JSON olarak verilir; sekme adı ae_t('la_tab').
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'la_tab' => ['🤖 İlan Asistanı', '🤖 Listing Assistant', '🤖 Помощник', '🤖 Inserat-Assistent', '🤖 مساعد الإعلانات'],
        'la_edit' => ['🤖 Asistanla düzenle', '🤖 Edit with assistant', '🤖 Изменить с помощником', '🤖 Mit Assistent bearbeiten', '🤖 تعديل مع المساعد'],
        'la_try' => ['İsterseniz ilanı formu doldurmadan, yazarak ya da konuşarak hazırlayın:', 'Prefer not to fill in the form? Prepare the listing by typing or talking:', 'Не хотите заполнять форму? Подготовьте объявление текстом или голосом:', 'Kein Formular ausfüllen? Inserat per Text oder Sprache erstellen:', 'لا تريد ملء النموذج؟ جهّز الإعلان كتابةً أو بالصوت:'],
    ]);
});

function ae_la_strings(): array
{
    $s = [
        'loading' => ['Yükleniyor…', 'Loading…', 'Загрузка…', 'Wird geladen…', 'جارٍ التحميل…'],
        'err' => ['Bir hata oluştu, tekrar deneyin.', 'Something went wrong, please try again.', 'Ошибка, попробуйте ещё раз.', 'Ein Fehler ist aufgetreten, bitte erneut versuchen.', 'حدث خطأ، حاول مجددًا.'],
        'net' => ['Bağlantı kurulamadı. İnternetinizi kontrol edip tekrar deneyin.', 'Could not connect. Check your internet and try again.', 'Нет соединения. Проверьте интернет и повторите.', 'Keine Verbindung. Bitte Internet prüfen und erneut versuchen.', 'تعذّر الاتصال. تحقق من الإنترنت وحاول مجددًا.'],
        'ph' => ['İlanı yazın ya da değişikliği söyleyin…', 'Describe the listing or say what to change…', 'Опишите объект или что изменить…', 'Inserat beschreiben oder Änderung nennen…', 'صف الإعلان أو اذكر التغيير…'],
        'send' => ['Gönder', 'Send', 'Отправить', 'Senden', 'إرسال'],
        'photo' => ['Fotoğraf ekle', 'Add photos', 'Добавить фото', 'Fotos hinzufügen', 'إضافة صور'],
        'cam' => ['Fotoğraf çek', 'Take a photo', 'Снять фото', 'Foto aufnehmen', 'التقاط صورة'],
        'mic' => ['Sesle anlat', 'Speak', 'Сказать голосом', 'Sprechen', 'تحدّث'],
        'mic_stop' => ['Kaydı bitir', 'Stop recording', 'Остановить запись', 'Aufnahme beenden', 'إيقاف التسجيل'],
        'mic_cancel' => ['Kaydı iptal et', 'Cancel recording', 'Отменить запись', 'Aufnahme abbrechen', 'إلغاء التسجيل'],
        'rec' => ['Kaydediliyor… konuşun, bitince ■ basın', 'Recording… speak, press ■ when done', 'Идёт запись… говорите, затем нажмите ■', 'Aufnahme läuft… sprechen, dann ■ tippen', 'جارٍ التسجيل… تحدّث ثم اضغط ■'],
        'transcribing' => ['Sesiniz yazıya çevriliyor…', 'Transcribing your voice…', 'Распознаём речь…', 'Sprache wird umgewandelt…', 'جارٍ تحويل صوتك إلى نص…'],
        'voice_check' => ['Anladığımı kutuya yazdım; kontrol edip Gönder\'e basın.', 'I put what I understood in the box; check it and press Send.', 'Распознанный текст в поле; проверьте и нажмите «Отправить».', 'Erkannter Text steht im Feld; prüfen und Senden tippen.', 'وضعت ما فهمته في الخانة؛ راجعه واضغط إرسال.'],
        'mic_denied' => ['Mikrofon izni verilmedi. Tarayıcı ayarlarından bu siteye mikrofon izni verin ya da yazın.', 'Microphone permission was denied. Allow it for this site in your browser settings, or type instead.', 'Нет доступа к микрофону. Разрешите его в настройках браузера или напишите текстом.', 'Mikrofonzugriff verweigert. In den Browsereinstellungen erlauben oder tippen.', 'لم يُسمح بالميكروفون. اسمح به من إعدادات المتصفح أو اكتب.'],
        'mic_none' => ['Bu tarayıcı ses kaydını desteklemiyor; lütfen yazın.', 'This browser cannot record audio; please type.', 'Браузер не поддерживает запись звука; напишите текстом.', 'Dieser Browser kann nicht aufnehmen; bitte tippen.', 'هذا المتصفح لا يدعم التسجيل؛ اكتب من فضلك.'],
        'uploading' => ['Fotoğraf yükleniyor %1/%2…', 'Uploading photo %1/%2…', 'Загрузка фото %1/%2…', 'Foto wird hochgeladen %1/%2…', 'جارٍ رفع الصورة %1/%2…'],
        'up_done' => ['%1 fotoğraf eklendi', '%1 photo(s) added', 'Добавлено фото: %1', '%1 Foto(s) hinzugefügt', 'أُضيفت %1 صورة'],
        'up_wait' => ['Fotoğraflar alındı. Şimdi ilanı yazın ya da 🎤 ile anlatın.', 'Photos received. Now describe the listing or use 🎤.', 'Фото получены. Теперь опишите объект или используйте 🎤.', 'Fotos erhalten. Jetzt Inserat beschreiben oder 🎤 nutzen.', 'استلمت الصور. صف الإعلان الآن أو استخدم 🎤.'],
        'pending_photos' => ['İlan hazırlanınca eklenecek fotoğraflar', 'Photos to be added when the listing is ready', 'Фото, которые добавятся к объявлению', 'Fotos, die dem Inserat hinzugefügt werden', 'صور ستُضاف عند تجهيز الإعلان'],
        'pano' => ['360°', '360°', '360°', '360°', '360°'],
        'remove' => ['Kaldır', 'Remove', 'Убрать', 'Entfernen', 'إزالة'],
        'cover' => ['Kapak yap', 'Make cover', 'Сделать обложкой', 'Als Titelbild', 'اجعلها الغلاف'],
        'is_cover' => ['Kapak', 'Cover', 'Обложка', 'Titelbild', 'الغلاف'],
        'del_photo_q' => ['Bu fotoğraf ilandan silinsin mi?', 'Delete this photo from the listing?', 'Удалить это фото из объявления?', 'Dieses Foto aus dem Inserat löschen?', 'حذف هذه الصورة من الإعلان؟'],
        'publish' => ['✅ Yayınla', '✅ Publish', '✅ Опубликовать', '✅ Veröffentlichen', '✅ نشر'],
        'cancel' => ['🗑 Taslağı sil', '🗑 Delete draft', '🗑 Удалить черновик', '🗑 Entwurf löschen', '🗑 حذف المسودة'],
        'cancel_q' => ['Taslak ilan ve fotoğrafları silinsin mi? Bu geri alınamaz.', 'Delete the draft listing and its photos? This cannot be undone.', 'Удалить черновик и фото? Это необратимо.', 'Entwurf und Fotos löschen? Das kann nicht rückgängig gemacht werden.', 'حذف المسودة وصورها؟ لا يمكن التراجع.'],
        'open_form' => ['🖥 Formda aç', '🖥 Open in form', '🖥 Открыть в форме', '🖥 Im Formular öffnen', '🖥 فتح في النموذج'],
        'view' => ['Sitede gör ↗', 'View on site ↗', 'Смотреть на сайте ↗', 'Auf der Website ↗', 'عرض في الموقع ↗'],
        'missing' => ['Yayın için eksik', 'Needed to publish', 'Нужно для публикации', 'Für Veröffentlichung nötig', 'مطلوب للنشر'],
        'langs' => ['Diller', 'Languages', 'Языки', 'Sprachen', 'اللغات'],
        'show_more' => ['Devamını göster', 'Show more', 'Показать больше', 'Mehr anzeigen', 'عرض المزيد'],
        'show_less' => ['Kısalt', 'Show less', 'Свернуть', 'Weniger', 'عرض أقل'],
        'fee_none' => ['🚫 Aidat yok', '🚫 No service charge', '🚫 Без платы', '🚫 Keine Nebenkosten', '🚫 بدون رسوم'],
        'fee_incl' => ['🏠 Kiraya dahil', '🏠 Included in rent', '🏠 Включено в аренду', '🏠 In der Miete enthalten', '🏠 مشمولة في الإيجار'],
        'fee_amount' => ['💷 Var, tutarı yazacağım', '💷 Yes, I will type the amount', '💷 Есть, напишу сумму', '💷 Ja, ich schreibe den Betrag', '💷 نعم، سأكتب المبلغ'],
        'fee_skip' => ['Geç', 'Skip', 'Пропустить', 'Überspringen', 'تخطٍّ'],
        'apply' => ['💾 Seçilenleri kaydet', '💾 Save selected', '💾 Сохранить выбранное', '💾 Auswahl speichern', '💾 حفظ المحدد'],
        'discard' => ['↩️ Hiçbirini uygulama', '↩️ Apply none', '↩️ Ничего не применять', '↩️ Nichts übernehmen', '↩️ لا تطبّق شيئًا'],
        'old_new' => ['Şu an → Yeni', 'Now → New', 'Сейчас → Новое', 'Jetzt → Neu', 'الآن → الجديد'],
        'edit_head' => ['Düzenlenen ilan', 'Listing being edited', 'Редактируемое объявление', 'Bearbeitetes Inserat', 'الإعلان قيد التعديل'],
        'draft_head' => ['Taslak ilan', 'Draft listing', 'Черновик', 'Entwurf', 'مسودة الإعلان'],
        'done' => ['✅ Bitti', '✅ Done', '✅ Готово', '✅ Fertig', '✅ تم'],
        'sold' => ['🏷 Satıldı / kiralandı', '🏷 Sold / rented', '🏷 Продано / сдано', '🏷 Verkauft / vermietet', '🏷 مباع / مؤجر'],
        'passive' => ['⏸ Yayından kaldır', '⏸ Take offline', '⏸ Снять с публикации', '⏸ Offline nehmen', '⏸ إيقاف النشر'],
        'passive_q' => ['İlan yayından kaldırılsın mı? Bilgiler ve fotoğraflar saklanır, istediğinizde yeniden yayınlayabilirsiniz.', 'Take the listing offline? Details and photos are kept; you can republish any time.', 'Снять объявление? Данные и фото сохраняются, можно опубликовать снова.', 'Inserat offline nehmen? Angaben und Fotos bleiben, jederzeit wieder veröffentlichen.', 'إيقاف نشر الإعلان؟ تبقى التفاصيل والصور ويمكنك إعادة النشر.'],
        'sold_q' => ['İlan "satıldı / kiralandı" olarak işaretlensin mi?', 'Mark the listing as sold / rented?', 'Отметить объявление как проданное / сданное?', 'Inserat als verkauft / vermietet markieren?', 'وسم الإعلان كمباع / مؤجر؟'],
        'older' => ['Önceki mesajları göster (%1)', 'Show earlier messages (%1)', 'Показать прежние сообщения (%1)', 'Frühere Nachrichten anzeigen (%1)', 'عرض الرسائل السابقة (%1)'],
        'purge' => ['🗑 Tamamen sil', '🗑 Delete for good', '🗑 Удалить навсегда', '🗑 Endgültig löschen', '🗑 حذف نهائي'],
        'repub' => ['▶️ Yeniden yayınla', '▶️ Republish', '▶️ Опубликовать снова', '▶️ Wieder veröffentlichen', '▶️ إعادة النشر'],
        'pick' => ['✏️ Var olan ilanı düzenle', '✏️ Edit an existing listing', '✏️ Изменить объявление', '✏️ Bestehendes Inserat bearbeiten', '✏️ تعديل إعلان موجود'],
        'pick_title' => ['Hangi ilanı düzenleyelim?', 'Which listing shall we edit?', 'Какое объявление изменить?', 'Welches Inserat bearbeiten?', 'أي إعلان نعدّل؟'],
        'pick_search' => ['İlan no ya da başlık ara', 'Search by number or title', 'Поиск по номеру или названию', 'Nach Nummer oder Titel suchen', 'ابحث بالرقم أو العنوان'],
        'pick_none' => ['İlan bulunamadı.', 'No listing found.', 'Объявления не найдены.', 'Kein Inserat gefunden.', 'لم يُعثر على إعلان.'],
        'close' => ['Kapat', 'Close', 'Закрыть', 'Schließen', 'إغلاق'],
        'new' => ['🆕 Yeni ilan', '🆕 New listing', '🆕 Новое объявление', '🆕 Neues Inserat', '🆕 إعلان جديد'],
        'tips_title' => ['Neler yazabilirim?', 'What can I write?', 'Что написать?', 'Was kann ich schreiben?', 'ماذا أكتب؟'],
        'tip1' => ['"Girne Alsancak\'ta satılık 3+1 villa, 180 m², özel havuzlu, 285.000 sterlin, Türk koçanı, KDV ödendi."', '"3-bedroom villa for sale in Alsancak, Kyrenia, 180 m², private pool, £285,000, Turkish title deed, VAT paid."', '«Продаётся вилла 3+1 в Алсанджаке, Кирения, 180 м², частный бассейн, 285 000 фунтов, турецкий кочан, НДС оплачен.»', '„Villa 3+1 in Alsancak, Kyrenia, 180 m², privater Pool, 285.000 £, türkische Tapu, MwSt. bezahlt."', '"فيلا 3+1 للبيع في ألسنجاك، كيرينيا، 180 م²، مسبح خاص، 285,000 جنيه، سند تركي، الضريبة مدفوعة."'],
        'tip2' => ['"Lefkoşa Gönyeli kiralık 2+1 eşyalı daire, aylık 650 sterlin, 1 depozito, aylık ödeme."', '"Furnished 2-bedroom flat for rent in Gönyeli, Nicosia, £650 a month, 1 month deposit, paid monthly."', '«Сдаётся меблированная квартира 2+1 в Гёньели, Никосия, 650 фунтов в месяц, депозит 1 месяц, помесячно.»', '„Möblierte 2+1-Wohnung zur Miete in Gönyeli, Nikosia, 650 £ monatlich, 1 Monat Kaution, monatliche Zahlung."', '"شقة 2+1 مفروشة للإيجار في غونيلي، نيقوسيا، 650 جنيهًا شهريًا، تأمين شهر، دفع شهري."'],
        'tip3' => ['Sonra düzeltmek için: "fiyat 275 bin olsun", "otopark da var", "açıklamadan asansörü çıkar".', 'To correct later: "make the price 275k", "it also has parking", "remove the lift from the description".', 'Для правки: «цена 275 тысяч», «есть парковка», «убери лифт из описания».', 'Zum Korrigieren: „Preis 275.000", „auch Parkplatz", „Aufzug aus der Beschreibung entfernen".', 'للتعديل لاحقًا: "اجعل السعر 275 ألفًا"، "يوجد موقف أيضًا"، "احذف المصعد من الوصف".'],
        'ai_left' => ['Bugün kalan: %1', 'Left today: %1', 'Осталось сегодня: %1', 'Heute übrig: %1', 'المتبقي اليوم: %1'],
        'you' => ['Siz', 'You', 'Вы', 'Sie', 'أنت'],
        'bot' => ['Asistan', 'Assistant', 'Помощник', 'Assistent', 'المساعد'],
        'privacy' => ['Yazdıklarınız ve sesiniz yalnızca ilanı hazırlamak için yapay zekâya gönderilir; ses kaydı saklanmaz.', 'Your text and voice are sent to AI only to prepare the listing; recordings are not stored.', 'Текст и голос передаются ИИ только для подготовки объявления; записи не сохраняются.', 'Text und Sprache werden nur zur Inseratserstellung an die KI gesendet; Aufnahmen werden nicht gespeichert.', 'يُرسل نصك وصوتك إلى الذكاء الاصطناعي لتجهيز الإعلان فقط؛ لا تُحفظ التسجيلات.'],
        'stalled' => ['Hâlâ hazırlanıyor… uzun ilanlarda 1 dakikayı bulabilir.', 'Still preparing… long listings can take up to a minute.', 'Всё ещё готовим… длинные объявления — до минуты.', 'Wird noch erstellt… lange Inserate dauern bis zu einer Minute.', 'ما زال قيد التجهيز… قد تستغرق الإعلانات الطويلة دقيقة.'],
        'fee_q' => ['🏢 Bu ilanda aidat (site/bina gideri) var mı? İsterseniz geçebilirsiniz.', '🏢 Is there a service charge (site/building fee)? You can also skip this.', '🏢 Есть ли плата за обслуживание? Можно пропустить.', '🏢 Gibt es eine Nebenkostenpauschale? Sie können das auch überspringen.', '🏢 هل توجد رسوم خدمات؟ يمكنك التخطي.'],
        'per_month' => ['ay', 'month', 'мес.', 'Monat', 'شهر'],
        'per_night' => ['gece', 'night', 'ночь', 'Nacht', 'ليلة'],
        'st_draft' => ['Taslak', 'Draft', 'Черновик', 'Entwurf', 'مسودة'],
        'st_pending' => ['Onay bekliyor', 'Awaiting review', 'На проверке', 'In Prüfung', 'بانتظار المراجعة'],
        'st_published' => ['Yayında', 'Live', 'Опубликовано', 'Online', 'منشور'],
        'st_mls' => ['Yalnız havuzda', 'Network only', 'Только в сети', 'Nur im Verbund', 'في الشبكة فقط'],
        'st_rejected' => ['Reddedildi', 'Rejected', 'Отклонено', 'Abgelehnt', 'مرفوض'],
        'st_sold' => ['Satıldı / kiralandı', 'Sold / rented', 'Продано / сдано', 'Verkauft / vermietet', 'مباع / مؤجر'],
        'st_passive' => ['Yayında değil', 'Offline', 'Не опубликовано', 'Offline', 'غير منشور'],
        'photo_types' => ['Yalnız JPG, PNG ve WebP fotoğraflar yüklenebilir. Telefonunuz HEIC çekiyorsa kamera ayarından JPEG seçin.', 'Only JPG, PNG and WebP photos can be uploaded. If your phone saves HEIC, choose JPEG in the camera settings.', 'Можно загрузить только JPG, PNG и WebP. Если телефон снимает в HEIC, выберите JPEG в настройках камеры.', 'Nur JPG, PNG und WebP sind möglich. Falls Ihr Handy HEIC speichert, wählen Sie in den Kameraeinstellungen JPEG.', 'يمكن رفع صور JPG وPNG وWebP فقط. إذا كان هاتفك يحفظ بصيغة HEIC فاختر JPEG من إعدادات الكاميرا.'],
    ];
    $lang = function_exists('ec_lang') ? ec_lang() : 'tr';
    $out = [];
    foreach ($s as $k => $v) {
        $out[$k] = function_exists('ec_i18n_pick') ? ec_i18n_pick($v, $lang) : $v[0];
    }
    return $out;
}
