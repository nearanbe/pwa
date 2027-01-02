<?php
/**
 * İlan Asistanı (Panelim → İlan Asistanı): Telegram'daki ilan botunun sitedeki sohbet hâli.
 *
 * Üye ilanı yazarak ya da konuşarak anlatır, fotoğrafları ekler; yapay zekâ (ec_ai_extract) alanları çıkarır,
 * 5 dile çevirir, taslak ilanı oluşturur. Üye sohbetten düzeltir ("fiyat 280 bin olsun") ve Yayınla'ya basar.
 * Var olan ilan da aynı ekrandan değişir: önerilen değişiklikler tek tek işaretlenip onaylanmadan kaydedilmez.
 *
 * Oturum tg_drafts tablosunda tutulur (chat_id = "web:{üye}"), Telegram taslaklarıyla karışmaz.
 * Yapay zekâ işi yanıt gönderildikten sonra yapılır (ec_tg_defer); tarayıcı durumu GET ile izler.
 * Fotoğraflar ilan oluşmadan önce uploads/ec-asistan/{üye}/ altında geçici durur, ilan oluşunca taşınıp silinir.
 * Sesli mesaj Cloudflare Whisper ile yazıya çevrilir; ses saklanmaz. Metin kutusuna düşer, üye kontrol edip gönderir.
 */
defined('ABSPATH') || exit;

const EC_LA_AI_DAY = 60;        // üye başına günlük yapay zekâ işlemi (hazırlama + düzeltme)
const EC_LA_VOICE_DAY = 40;     // üye başına günlük sesli mesaj
const EC_LA_VOICE_BYTES = 8 * 1024 * 1024;
const EC_LA_PHOTO_BYTES = 30 * 1024 * 1024;
const EC_LA_LOG_MAX = 60;
const EC_LA_TEXT_MAX = 4000;
const EC_LA_JOB_TIMEOUT = 240;  // saniye: bu süreyi aşan "hazırlanıyor" durumu takılmış sayılır

/* ---------------- Metinler (5 dil) ---------------- */

function ec_la_t(string $k, string $lang, ...$args): string
{
    static $m = null;
    $m ??= [
        'hello' => ['Merhaba! Ben AdaCasa İlan Asistanı. İlanınızı yazın ya da 🎤 ile anlatın, fotoğrafları 📷 ile ekleyin; ilanı 5 dilde hazırlayıp onayınıza sunarım.', 'Hello! I am the AdaCasa Listing Assistant. Describe your property by typing or with 🎤, add photos with 📷; I will prepare the listing in 5 languages for your approval.', 'Здравствуйте! Я помощник объявлений AdaCasa. Опишите объект текстом или голосом 🎤, добавьте фото 📷 — я подготовлю объявление на 5 языках и покажу вам.', 'Hallo! Ich bin der AdaCasa Inserat-Assistent. Beschreiben Sie die Immobilie per Text oder 🎤, fügen Sie Fotos mit 📷 hinzu; ich erstelle das Inserat in 5 Sprachen zur Freigabe.', 'مرحبًا! أنا مساعد إعلانات AdaCasa. صف العقار كتابةً أو بالصوت 🎤 وأضف الصور 📷، وسأجهّز الإعلان بخمس لغات لموافقتك.'],
        'preparing' => ['⏳ İlanınızı hazırlıyorum: bilgileri çıkarıp 5 dile çeviriyorum…', '⏳ Preparing your listing: extracting the details and translating into 5 languages…', '⏳ Готовлю объявление: извлекаю данные и перевожу на 5 языков…', '⏳ Ich erstelle Ihr Inserat: Angaben auslesen und in 5 Sprachen übersetzen…', '⏳ أجهّز إعلانك: أستخرج التفاصيل وأترجمها إلى 5 لغات…'],
        'applying' => ['⏳ Düzeltmeyi uyguluyorum…', '⏳ Applying your change…', '⏳ Вношу изменение…', '⏳ Änderung wird übernommen…', '⏳ أطبّق التعديل…'],
        'ready' => ['✅ İlan taslağınız hazır. Aşağıdan kontrol edin. Değiştirmek istediğinizi yazmanız yeterli (ör. "fiyat 280.000 sterlin", "havuz da var"). Her şey doğruysa Yayınla\'ya basın.', '✅ Your draft is ready. Please check it below. To change anything just write it (e.g. "price 280,000 pounds", "it also has a pool"). If everything is right, press Publish.', '✅ Черновик готов. Проверьте ниже. Чтобы изменить, просто напишите (например, «цена 280 000 фунтов», «есть бассейн»). Если всё верно, нажмите «Опубликовать».', '✅ Ihr Entwurf ist fertig. Bitte unten prüfen. Für Änderungen einfach schreiben (z. B. „Preis 280.000 Pfund", „Pool vorhanden"). Wenn alles stimmt, auf Veröffentlichen tippen.', '✅ مسودتك جاهزة. راجعها أدناه. لتغيير أي شيء اكتبه فقط (مثل "السعر 280,000 جنيه"، "يوجد مسبح"). إذا كان كل شيء صحيحًا اضغط نشر.'],
        'understood' => ['📋 Anladığım ilan:\n%1\n\nOnaylıyor musunuz? Eksik ya da yanlış bilgi varsa düzeltmeyi yazmanız ya da söylemeniz yeterli (ör. "fiyat 750 sterlin"). Her şey doğruysa "Onaylıyorum" deyin, ilanı yayınlayayım.', '📋 Here is what I understood:\n%1\n\nDo you confirm? If anything is missing or wrong, just write or say the correction (e.g. "price 750 pounds"). If everything is right, say "I confirm" and I will publish it.', '📋 Вот что я понял:\n%1\n\nПодтверждаете? Если чего-то не хватает или есть ошибка, просто напишите или скажите исправление (например, «цена 750 фунтов»). Если всё верно, скажите «Подтверждаю», и я опубликую объявление.', '📋 So habe ich es verstanden:\n%1\n\nBestätigen Sie? Falls etwas fehlt oder falsch ist, schreiben oder sagen Sie einfach die Korrektur (z. B. „Preis 750 Pfund"). Wenn alles stimmt, sagen Sie „Ich bestätige", dann veröffentliche ich das Inserat.', '📋 هذا ما فهمته:\n%1\n\nهل توافق؟ إذا كانت هناك معلومة ناقصة أو خاطئة فاكتب التصحيح أو قله فقط (مثل "السعر 750 جنيه"). إذا كان كل شيء صحيحًا فقل "أوافق" وسأنشر الإعلان.'],
        'understood2' => ['📋 Güncel hâli:\n%1\n\nOnaylıyor musunuz? Başka düzeltme varsa yazmanız yeterli; doğruysa "Onaylıyorum" deyin.', '📋 Updated version:\n%1\n\nDo you confirm? If there is another correction just write it; if it is right, say "I confirm".', '📋 Обновлённый вариант:\n%1\n\nПодтверждаете? Если есть ещё исправление, напишите; если всё верно, скажите «Подтверждаю».', '📋 Aktuelle Fassung:\n%1\n\nBestätigen Sie? Bei weiteren Korrekturen einfach schreiben; wenn alles stimmt, sagen Sie „Ich bestätige".', '📋 النسخة المحدثة:\n%1\n\nهل توافق؟ إن كان هناك تصحيح آخر فاكتبه؛ وإن كان صحيحًا فقل "أوافق".'],
        'updated' => ['✅ Güncelledim. Kontrol edin; başka değişiklik yoksa Yayınla\'ya basın.', '✅ Updated. Please check; if nothing else changes, press Publish.', '✅ Обновлено. Проверьте; если больше изменений нет, нажмите «Опубликовать».', '✅ Aktualisiert. Bitte prüfen; wenn sonst nichts zu ändern ist, auf Veröffentlichen tippen.', '✅ تم التحديث. راجعه؛ إن لم يكن هناك تغيير آخر اضغط نشر.'],
        'missing' => ['🤔 Şu bilgileri bulamadım: %1. Lütfen yazın, ilanı tamamlayayım.', '🤔 I could not find: %1. Please write them and I will complete the listing.', '🤔 Не нашёл: %1. Напишите, пожалуйста, и я завершу объявление.', '🤔 Diese Angaben fehlen: %1. Bitte schreiben Sie sie, dann vervollständige ich das Inserat.', '🤔 لم أجد: %1. اكتبها من فضلك لأكمل الإعلان.'],
        'still_missing' => ['🤔 Hâlâ eksik: %1.', '🤔 Still missing: %1.', '🤔 Всё ещё не хватает: %1.', '🤔 Es fehlt noch: %1.', '🤔 ما زال ناقصًا: %1.'],
        'need_pub' => ['⛔ Yayınlamadan önce gerekli: %1. Lütfen yazın (ör. "tapu Türk koçanı").', '⛔ Needed before publishing: %1. Please write it (e.g. "Turkish title deed").', '⛔ Для публикации нужно: %1. Напишите, пожалуйста (например, «турецкий кочан»).', '⛔ Vor der Veröffentlichung nötig: %1. Bitte schreiben (z. B. „türkische Tapu").', '⛔ مطلوب قبل النشر: %1. اكتبه من فضلك (مثل "سند تركي").'],
        'ai_fail' => ['⚠️ Şu an ilanı hazırlayamadım. Biraz sonra tekrar deneyin; mesajınız kayıtlı, yeniden yazmanıza gerek yok.', '⚠️ I could not prepare the listing right now. Please try again shortly; your message is saved.', '⚠️ Сейчас не удалось подготовить объявление. Попробуйте чуть позже; ваше сообщение сохранено.', '⚠️ Das Inserat konnte gerade nicht erstellt werden. Bitte gleich erneut versuchen; Ihre Nachricht ist gespeichert.', '⚠️ تعذّر تجهيز الإعلان الآن. حاول بعد قليل؛ رسالتك محفوظة.'],
        'stuck' => ['⚠️ İşlem çok uzun sürdü ve durduruldu. Lütfen tekrar deneyin.', '⚠️ The task took too long and was stopped. Please try again.', '⚠️ Операция заняла слишком много времени и была остановлена. Попробуйте снова.', '⚠️ Der Vorgang dauerte zu lange und wurde abgebrochen. Bitte erneut versuchen.', '⚠️ استغرقت العملية وقتًا طويلًا وتوقفت. حاول مجددًا.'],
        'limit' => ['Bugünkü yapay zekâ işlem sınırına ulaştınız (%1). Yarın devam edebilir ya da ilanı Yeni İlan formundan girebilirsiniz.', 'You have reached today\'s AI limit (%1). You can continue tomorrow or use the New Listing form.', 'Достигнут дневной лимит ИИ (%1). Продолжите завтра или используйте форму «Новое объявление».', 'Das heutige KI-Limit ist erreicht (%1). Morgen weitermachen oder das Formular „Neues Inserat" nutzen.', 'بلغت حد الذكاء الاصطناعي اليومي (%1). تابع غدًا أو استخدم نموذج الإعلان الجديد.'],
        'busy' => ['⏳ Bir önceki isteğiniz hâlâ hazırlanıyor, birkaç saniye bekleyin.', '⏳ Your previous request is still being prepared, please wait a few seconds.', '⏳ Предыдущий запрос ещё обрабатывается, подождите несколько секунд.', '⏳ Ihre vorige Anfrage wird noch bearbeitet, bitte einige Sekunden warten.', '⏳ ما زال طلبك السابق قيد التجهيز، انتظر بضع ثوانٍ.'],
        'empty' => ['Lütfen bir mesaj yazın.', 'Please write a message.', 'Напишите сообщение.', 'Bitte eine Nachricht schreiben.', 'اكتب رسالة من فضلك.'],
        'too_long' => ['Mesaj çok uzun (en fazla %1 karakter).', 'Message is too long (max %1 characters).', 'Сообщение слишком длинное (макс. %1 символов).', 'Nachricht zu lang (max. %1 Zeichen).', 'الرسالة طويلة جدًا (الحد %1 حرفًا).'],
        'published' => ['🎉 İlanınız yayında: %1', '🎉 Your listing is live: %1', '🎉 Объявление опубликовано: %1', '🎉 Ihr Inserat ist online: %1', '🎉 إعلانك منشور: %1'],
        'pending' => ['🕓 İlanınız onaya gönderildi (#%1). Onaylanınca haber vereceğiz.', '🕓 Your listing was sent for review (#%1). We will let you know when it is approved.', '🕓 Объявление отправлено на проверку (#%1). Сообщим, когда его одобрят.', '🕓 Ihr Inserat wurde zur Prüfung gesendet (#%1). Wir melden uns nach der Freigabe.', '🕓 أُرسل إعلانك للمراجعة (#%1). سنبلغك عند الموافقة.'],
        'mls_live' => ['🤝 İlanınız yalnız ofisler arası havuzda yayında (#%1).', '🤝 Your listing is live in the inter-office pool only (#%1).', '🤝 Объявление опубликовано только в межофисном пуле (#%1).', '🤝 Ihr Inserat ist nur im Büro-Pool online (#%1).', '🤝 إعلانك منشور في مجمع المكاتب فقط (#%1).'],
        'no_package' => ['💳 %1', '💳 %1', '💳 %1', '💳 %1', '💳 %1'],
        'new_hint' => ['Yeni bir ilan için yazmaya başlayabilirsiniz.', 'You can start writing a new listing.', 'Можно начинать новое объявление.', 'Sie können ein neues Inserat beginnen.', 'يمكنك البدء بإعلان جديد.'],
        'cancelled' => ['🗑 Taslak silindi. Yeni bir ilan için yazmaya başlayabilirsiniz.', '🗑 Draft deleted. You can start a new listing.', '🗑 Черновик удалён. Можно начинать новое объявление.', '🗑 Entwurf gelöscht. Sie können ein neues Inserat beginnen.', '🗑 حُذفت المسودة. يمكنك البدء بإعلان جديد.'],
        'edit_start' => ['✏️ #%1 düzenleniyor. Değiştirmek istediğinizi yazın (ör. "fiyat 175.000 sterlin", "eşyalı, otopark var"). Önerdiğim değişiklikler siz onaylamadan kaydedilmez.', '✏️ Editing #%1. Write what you want to change (e.g. "price 175,000 pounds", "furnished, has parking"). My suggested changes are not saved until you confirm.', '✏️ Редактируем #%1. Напишите, что изменить (например, «цена 175 000 фунтов», «с мебелью, есть парковка»). Изменения не сохраняются без вашего подтверждения.', '✏️ #%1 wird bearbeitet. Schreiben Sie die Änderung (z. B. „Preis 175.000 Pfund", „möbliert, Parkplatz"). Vorschläge werden erst nach Ihrer Bestätigung gespeichert.', '✏️ تعديل #%1. اكتب ما تريد تغييره (مثل "السعر 175,000 جنيه"، "مفروش، يوجد موقف"). لا تُحفظ التعديلات المقترحة قبل تأكيدك.'],
        'proposal' => ['Şu değişiklikleri öneriyorum. Uygun olanları işaretli bırakıp Kaydet\'e basın.', 'I suggest these changes. Keep the ones you want ticked and press Save.', 'Предлагаю такие изменения. Оставьте нужные отмеченными и нажмите «Сохранить».', 'Ich schlage diese Änderungen vor. Gewünschte angehakt lassen und Speichern tippen.', 'أقترح هذه التغييرات. أبقِ المطلوب منها محددًا واضغط حفظ.'],
        'no_change' => ['Bu mesajda ilanda değişecek bir şey bulamadım. Ne değişsin, biraz daha açık yazar mısınız?', 'I could not find anything to change in this message. Could you say a bit more clearly what should change?', 'Не нашёл, что изменить. Напишите, пожалуйста, точнее, что поменять.', 'Ich habe nichts zu ändern gefunden. Bitte genauer schreiben, was sich ändern soll.', 'لم أجد ما يجب تغييره. هل يمكنك توضيح التغيير أكثر؟'],
        'saved' => ['💾 Kaydedildi: %1', '💾 Saved: %1', '💾 Сохранено: %1', '💾 Gespeichert: %1', '💾 تم الحفظ: %1'],
        'discarded' => ['↩️ Öneri uygulanmadı; ilan değişmedi.', '↩️ Suggestion discarded; the listing did not change.', '↩️ Предложение отклонено; объявление не изменилось.', '↩️ Vorschlag verworfen; das Inserat bleibt unverändert.', '↩️ تم تجاهل الاقتراح؛ لم يتغير الإعلان.'],
        'edit_done' => ['👌 Düzenleme kapatıldı. %1', '👌 Editing closed. %1', '👌 Редактирование завершено. %1', '👌 Bearbeitung beendet. %1', '👌 انتهى التعديل. %1'],
        'sold' => ['🏷 #%1 satıldı / kiralandı olarak işaretlendi.', '🏷 #%1 marked as sold / rented.', '🏷 #%1 отмечено как продано / сдано.', '🏷 #%1 als verkauft / vermietet markiert.', '🏷 تم وسم #%1 كمباع / مؤجر.'],
        'passive' => ['⏸ #%1 yayından kaldırıldı. Bilgiler ve fotoğraflar saklanır; istediğinizde yeniden yayınlayabilirsiniz.', '⏸ #%1 was taken offline. Details and photos are kept; you can republish any time.', '⏸ #%1 снято с публикации. Данные и фото сохранены; можно опубликовать снова.', '⏸ #%1 wurde offline genommen. Angaben und Fotos bleiben; jederzeit wieder veröffentlichen.', '⏸ أُوقف نشر #%1. تبقى التفاصيل والصور ويمكنك إعادة النشر في أي وقت.'],
        'fee_q' => ['🏢 Bu ilanda aidat (site/bina gideri) var mı? Metinde belirtilmemiş. İsterseniz boş bırakıp yayınlayabilirsiniz.', '🏢 Is there a service charge (site/building fee)? It was not mentioned. You can also leave it empty and publish.', '🏢 Есть ли плата за обслуживание? В тексте не указано. Можно оставить пустым и опубликовать.', '🏢 Gibt es eine Nebenkostenpauschale? Nicht erwähnt. Sie können es auch leer lassen und veröffentlichen.', '🏢 هل توجد رسوم خدمات؟ لم تُذكر. يمكنك تركها فارغة والنشر.'],
        'fee_amount' => ['💷 Aylık aidat tutarını yazın, ör. "aidat aylık 40 sterlin".', '💷 Write the monthly fee, e.g. "service charge 40 pounds a month".', '💷 Напишите ежемесячную плату, например «обслуживание 40 фунтов в месяц».', '💷 Schreiben Sie die monatliche Pauschale, z. B. „Nebenkosten 40 Pfund im Monat".', '💷 اكتب الرسوم الشهرية، مثل "رسوم الخدمات 40 جنيهًا شهريًا".'],
        'fee_saved' => ['🏢 Aidat: %1 olarak kaydedildi.', '🏢 Service charge saved: %1.', '🏢 Плата за обслуживание: %1.', '🏢 Nebenkosten gespeichert: %1.', '🏢 تم حفظ رسوم الخدمات: %1.'],
        'ask_passive' => ['⏸ #%1 “%2” yayından kaldırılsın mı? Bilgiler ve fotoğraflar saklanır.', '⏸ Take #%1 “%2” offline? Details and photos are kept.', '⏸ Снять #%1 «%2» с публикации? Данные и фото сохранятся.', '⏸ #%1 „%2“ offline nehmen? Angaben und Fotos bleiben gespeichert.', '⏸ هل تريد إيقاف نشر #%1 «%2»؟ ستبقى البيانات والصور محفوظة.'],
        'ask_delete' => ['🗑 #%1 “%2” tamamen silinsin mi? Bilgiler ve fotoğraflar kalıcı olarak silinir, geri alınamaz.', '🗑 Delete #%1 “%2” completely? Details and photos are removed for good; this cannot be undone.', '🗑 Удалить #%1 «%2» полностью? Данные и фото удалятся навсегда, отменить нельзя.', '🗑 #%1 „%2“ endgültig löschen? Angaben und Fotos werden dauerhaft entfernt, das lässt sich nicht rückgängig machen.', '🗑 هل تريد حذف #%1 «%2» نهائيًا؟ ستُحذف البيانات والصور للأبد ولا يمكن التراجع.'],
        'yes_passive' => ['⏸ Yayından kaldır', '⏸ Take offline', '⏸ Снять', '⏸ Offline nehmen', '⏸ إيقاف النشر'],
        'yes_delete' => ['🗑 Tamamen sil', '🗑 Delete for good', '🗑 Удалить навсегда', '🗑 Endgültig löschen', '🗑 حذف نهائي'],
        'no_ask' => ['Vazgeç', 'Cancel', 'Отмена', 'Abbrechen', 'إلغاء'],
        'ask_kept' => ['👌 Vazgeçildi; ilan olduğu gibi duruyor.', '👌 Cancelled; the listing is unchanged.', '👌 Отменено, объявление без изменений.', '👌 Abgebrochen; das Inserat bleibt unverändert.', '👌 أُلغي الأمر؛ بقي الإعلان كما هو.'],
        'deleted' => ['🗑 #%1 tamamen silindi.', '🗑 #%1 was deleted for good.', '🗑 #%1 удалено навсегда.', '🗑 #%1 wurde endgültig gelöscht.', '🗑 حُذف #%1 نهائيًا.'],
        'photo_added' => ['📷 %1 fotoğraf eklendi.', '📷 %1 photo(s) added.', '📷 Добавлено фото: %1.', '📷 %1 Foto(s) hinzugefügt.', '📷 أُضيفت %1 صورة.'],
        'photo_wait' => ['📷 %1 fotoğraf alındı. Şimdi ilanı yazın ya da 🎤 ile anlatın (tür, şehir, fiyat, m², oda, tapu…).', '📷 %1 photo(s) received. Now describe the property by typing or with 🎤 (type, town, price, m², rooms, title deed…).', '📷 Получено фото: %1. Теперь опишите объект текстом или голосом 🎤 (тип, город, цена, м², комнаты, документ…).', '📷 %1 Foto(s) erhalten. Beschreiben Sie jetzt die Immobilie per Text oder 🎤 (Art, Ort, Preis, m², Zimmer, Tapu…).', '📷 استلمت %1 صورة. صف العقار الآن كتابةً أو بالصوت 🎤 (النوع، المدينة، السعر، م²، الغرف، السند…).'],
        'photo_bad' => ['Bu dosya bir fotoğraf değil ya da okunamadı.', 'This file is not a photo or could not be read.', 'Файл не является фото или не читается.', 'Die Datei ist kein Foto oder nicht lesbar.', 'الملف ليس صورة أو تعذرت قراءته.'],
        'photo_big' => ['Fotoğraf çok büyük (en fazla %1 MB).', 'Photo is too large (max %1 MB).', 'Фото слишком большое (макс. %1 МБ).', 'Foto zu groß (max. %1 MB).', 'الصورة كبيرة جدًا (الحد %1 م.ب).'],
        'photo_max' => ['Bir ilana en fazla %1 fotoğraf eklenebilir.', 'A listing can have at most %1 photos.', 'Максимум %1 фото в объявлении.', 'Höchstens %1 Fotos pro Inserat.', 'الحد الأقصى %1 صورة للإعلان.'],
        'ref_not_yours' => ['#%1 numaralı ilan hesabınızdaki ilanlar arasında yok. Numarayı kontrol edin ya da "✏️ Var olan ilanı düzenle" ile listeden seçin.', 'Listing #%1 is not among the listings in your account. Check the number or pick it with "✏️ Edit an existing listing".', 'Объявления №%1 нет среди объявлений вашего аккаунта. Проверьте номер или выберите его через «✏️ Изменить объявление».', 'Inserat Nr. %1 gehört nicht zu den Inseraten Ihres Kontos. Prüfen Sie die Nummer oder wählen Sie es über „✏️ Bestehendes Inserat bearbeiten“.', 'الإعلان رقم %1 غير موجود ضمن إعلانات حسابك. تحقق من الرقم أو اختره عبر «✏️ تعديل إعلان موجود».'],
        'not_yours' => ['Bu ilan bulunamadı ya da size ait değil.', 'This listing was not found or is not yours.', 'Объявление не найдено или не ваше.', 'Inserat nicht gefunden oder nicht Ihres.', 'الإعلان غير موجود أو ليس لك.'],
        'locked' => ['🔒 Bu ilan ayrıldığınız ofisin portföyünde; ofis aktarımı tamamlanana kadar değiştirilemez.', '🔒 This listing is in your former office\'s portfolio and cannot be changed until the transfer is complete.', '🔒 Объявление в портфеле прежнего офиса; изменить нельзя до завершения передачи.', '🔒 Dieses Inserat gehört zum Portfolio Ihres früheren Büros und kann bis zur Übergabe nicht geändert werden.', '🔒 هذا الإعلان في محفظة مكتبك السابق ولا يمكن تغييره حتى اكتمال النقل.'],
        'open_draft' => ['📝 Yarım kalmış bir ilan taslağınız var. Önce onu yayınlayın ya da silin, sonra başka ilana geçin.', '📝 You have an unfinished draft. Publish or delete it first, then switch to another listing.', '📝 У вас есть незавершённый черновик. Сначала опубликуйте или удалите его.', '📝 Sie haben einen offenen Entwurf. Bitte zuerst veröffentlichen oder löschen.', '📝 لديك مسودة غير مكتملة. انشرها أو احذفها أولًا.'],
        'dup' => ['⚠️ %1', '⚠️ %1', '⚠️ %1', '⚠️ %1', '⚠️ %1'],
        'voice_fail' => ['Ses yazıya çevrilemedi. Lütfen tekrar deneyin ya da yazın.', 'The recording could not be transcribed. Please try again or type.', 'Не удалось распознать запись. Попробуйте ещё раз или напишите.', 'Die Aufnahme konnte nicht erkannt werden. Bitte erneut versuchen oder tippen.', 'تعذّر تحويل التسجيل إلى نص. حاول مجددًا أو اكتب.'],
        'voice_big' => ['Kayıt çok uzun (en fazla 3 dakika).', 'Recording is too long (max 3 minutes).', 'Запись слишком длинная (макс. 3 минуты).', 'Aufnahme zu lang (max. 3 Minuten).', 'التسجيل طويل جدًا (الحد 3 دقائق).'],
        'nothing' => ['Önce ilanı yazın ya da bir ilan seçin.', 'First describe a listing or choose one.', 'Сначала опишите объявление или выберите его.', 'Zuerst ein Inserat beschreiben oder auswählen.', 'صف إعلانًا أولًا أو اختر واحدًا.'],
    ];
    $i = array_search($lang, EC_LANGS, true);
    $row = $m[$k] ?? [$k];
    $s = $row[$i === false ? 0 : $i] ?? $row[0];
    foreach ($args as $n => $a) {
        $s = str_replace('%' . ($n + 1), (string) $a, $s);
    }
    return $s;
}

/** Alan adları (eksik bilgi ve değişiklik listesi için) */
function ec_la_field_name(string $f, string $lang): string
{
    $n = [
        'mode' => ['ilan türü (satılık/kiralık)', 'listing type (sale/rent)', 'тип объявления (продажа/аренда)', 'Angebotsart (Kauf/Miete)', 'نوع الإعلان (بيع/إيجار)'],
        'ptype' => ['emlak tipi', 'property type', 'тип недвижимости', 'Immobilienart', 'نوع العقار'],
        'subtype' => ['emlak türü', 'property kind', 'вид недвижимости', 'Objektart', 'فئة العقار'],
        'city' => ['şehir', 'town', 'город', 'Ort', 'المدينة'],
        'district' => ['bölge', 'area', 'район', 'Ortsteil', 'المنطقة'],
        'price' => ['fiyat', 'price', 'цена', 'Preis', 'السعر'],
        'currency' => ['para birimi', 'currency', 'валюта', 'Währung', 'العملة'],
        'area_m2' => ['m²', 'm²', 'м²', 'm²', 'م²'],
        'rooms' => ['oda sayısı', 'rooms', 'комнаты', 'Zimmer', 'الغرف'],
        'baths' => ['banyo', 'bathrooms', 'санузлы', 'Bäder', 'الحمامات'],
        'deed_type' => ['tapu türü', 'title deed', 'тип документа (тапу)', 'Tapu-Art', 'نوع السند'],
        'furnished' => ['eşya', 'furnished', 'мебель', 'möbliert', 'الأثاث'],
        'vat_paid' => ['KDV ödendi', 'VAT paid', 'НДС оплачен', 'MwSt. bezahlt', 'ضريبة القيمة المضافة مدفوعة'],
        'transformer_paid' => ['trafo ödendi', 'transformer fee paid', 'трансформатор оплачен', 'Trafo bezahlt', 'رسوم المحول مدفوعة'],
        'floor' => ['kat', 'floor', 'этаж', 'Etage', 'الطابق'],
        'total_floors' => ['bina kat sayısı', 'total floors', 'этажность', 'Etagen gesamt', 'عدد الطوابق'],
        'year_built' => ['yapım yılı', 'year built', 'год постройки', 'Baujahr', 'سنة البناء'],
        'sea_distance_m' => ['denize uzaklık', 'distance to sea', 'до моря', 'Entfernung zum Meer', 'المسافة إلى البحر'],
        'payment_plan' => ['ödeme planı', 'payment plan', 'план оплаты', 'Zahlungsplan', 'خطة الدفع'],
        'rent_term' => ['kira ödeme dönemi (aylık / 6 aylık / yıllık)', 'rent payment term (monthly / 6 months / yearly)', 'период оплаты аренды (месяц / 6 мес. / год)', 'Mietzahlung (monatlich / 6 Monate / jährlich)', 'فترة دفع الإيجار (شهري / 6 أشهر / سنوي)'],
        'deposit_months' => ['depozito', 'deposit', 'депозит', 'Kaution', 'التأمين'],
        'commission' => ['komisyon', 'commission', 'комиссия', 'Provision', 'العمولة'],
        'commission_amount' => ['komisyon tutarı', 'commission amount', 'сумма комиссии', 'Provisionsbetrag', 'مبلغ العمولة'],
        'min_nights' => ['minimum konaklama', 'minimum stay', 'минимальный срок', 'Mindestaufenthalt', 'الحد الأدنى للإقامة'],
        'zoning_ratio' => ['imar oranı', 'zoning ratio', 'коэффициент застройки', 'Bebauungsquote', 'نسبة البناء'],
        'floor_permit' => ['kat izni', 'floor permit', 'разрешённая этажность', 'Etagengenehmigung', 'تصريح الطوابق'],
        'fee_type' => ['aidat', 'service charge', 'плата за обслуживание', 'Nebenkosten', 'رسوم الخدمات'],
        'fee_amount' => ['aidat tutarı', 'service charge amount', 'сумма обслуживания', 'Nebenkostenbetrag', 'مبلغ رسوم الخدمات'],
        'features' => ['özellikler', 'features', 'особенности', 'Ausstattung', 'المزايا'],
        'i18n' => ['başlık ve açıklama (5 dil)', 'title and description (5 languages)', 'заголовок и описание (5 языков)', 'Titel und Beschreibung (5 Sprachen)', 'العنوان والوصف (5 لغات)'],
    ];
    $i = array_search($lang, EC_LANGS, true);
    return $n[$f][$i === false ? 0 : $i] ?? $f;
}

/* ---------------- Oturum ---------------- */

function ec_la_chat(array $agent): string
{
    return 'web:' . (int) $agent['id'];
}

/** Açık oturum (yoksa null) */
function ec_la_session(array $agent): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('tg_drafts') . " WHERE chat_id = %s AND state IN ('collecting','processing','preview','editing') ORDER BY id DESC LIMIT 1", ec_la_chat($agent)), ARRAY_A);
    return $r ?: null;
}

function ec_la_session_open(array $agent, string $lang): array
{
    global $wpdb;
    $d = ec_la_session($agent);
    if ($d) {
        return $d;
    }
    // Önceki (bitmiş) oturumun sohbet geçmişi yeni oturumda kısa süre görünsün
    $prev = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . ec_table('tg_drafts') . ' WHERE chat_id = %s ORDER BY id DESC LIMIT 1', ec_la_chat($agent)));
    $log = array_slice((array) (ec_tg_j($prev)['log'] ?? []), -10);
    $wpdb->insert(ec_table('tg_drafts'), ['chat_id' => ec_la_chat($agent), 'agent_id' => (int) $agent['id'], 'state' => 'collecting', 'texts' => '[]', 'photos' => '[]',
        'data' => wp_json_encode(['lang' => $lang, 'log' => $log, 'tmp' => []], JSON_UNESCAPED_UNICODE), 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return ec_tg_draft_get((int) $wpdb->insert_id);
}

/** Sohbet geçmişine satır ekler (en fazla EC_LA_LOG_MAX) */
function ec_la_log(array &$data, string $role, string $text, string $kind = ''): void
{
    $data['log'] = array_slice(array_merge((array) ($data['log'] ?? []), [array_filter(['r' => $role, 't' => $text, 'k' => $kind, 'at' => gmdate('c')])]), -EC_LA_LOG_MAX);
}

/** Tek satırla güncelleme (oturum verisini okuyup yazar) */
function ec_la_say(int $id, string $text, string $kind = '', array $fields = []): void
{
    $d = ec_tg_draft_get($id);
    if (!$d) {
        return;
    }
    $data = ec_tg_j($d['data']);
    ec_la_log($data, 'a', $text, $kind);
    ec_tg_draft_save($id, ['data' => $data] + $fields);
}

/** Günlük sınır: true = izin var (ve sayaç bir artar) */
function ec_la_quota(array $agent, string $kind, int $max, bool $consume = true): bool
{
    $k = 'ec_la_' . $kind . '_' . (int) $agent['id'] . '_' . wp_date('Ymd');
    $n = (int) get_transient($k);
    if ($n >= $max) {
        return false;
    }
    if ($consume) {
        set_transient($k, $n + 1, DAY_IN_SECONDS + HOUR_IN_SECONDS);
    }
    return true;
}

function ec_la_quota_left(array $agent, string $kind, int $max): int
{
    return max(0, $max - (int) get_transient('ec_la_' . $kind . '_' . (int) $agent['id'] . '_' . wp_date('Ymd')));
}

/* ---------------- Geçici fotoğraflar (ilan oluşmadan önce) ---------------- */

function ec_la_tmp_base(int $agent_id): array
{
    $u = wp_upload_dir();
    $dir = $u['basedir'] . '/ec-asistan/' . $agent_id;
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
        @file_put_contents($u['basedir'] . '/ec-asistan/index.php', "<?php\n// Sessizlik altındır.\n");
        @file_put_contents($dir . '/index.php', "<?php\n// Sessizlik altındır.\n");
    }
    return ['dir' => $dir, 'url' => $u['baseurl'] . '/ec-asistan/' . $agent_id];
}

/** Geçici fotoğrafları ilana taşır; taşınanlar diskten silinir */
function ec_la_sync_tmp(int $id): int
{
    $d = ec_tg_draft_get($id);
    if (!$d || !$d['listing_id']) {
        return 0;
    }
    $data = ec_tg_j($d['data']);
    $base = ec_la_tmp_base((int) $d['agent_id']);
    $n = 0;
    foreach ((array) ($data['tmp'] ?? []) as $p) {
        $f = $base['dir'] . '/' . basename((string) $p['f']);
        if (!is_file($f)) {
            continue;
        }
        $r = !empty($p['pano']) ? ec_pano_add((int) $d['listing_id'], $f) : ec_photo_add((int) $d['listing_id'], $f);
        @unlink($f);
        if (!is_wp_error($r)) {
            $n++;
        }
    }
    $data['tmp'] = [];
    ec_tg_draft_save($id, ['data' => $data]);
    if ($n) {
        do_action('ec_listing_changed', (int) $d['listing_id']);
    }
    return $n;
}

function ec_la_tmp_delete(array $d): void
{
    $data = ec_tg_j($d['data']);
    $base = ec_la_tmp_base((int) $d['agent_id']);
    foreach ((array) ($data['tmp'] ?? []) as $p) {
        @unlink($base['dir'] . '/' . basename((string) $p['f']));
    }
}

/** Günlük temizlik: 3 günden eski geçici fotoğraflar */
add_action('ec_daily', function () {
    $root = wp_upload_dir()['basedir'] . '/ec-asistan';
    foreach ((array) glob($root . '/*/*') as $f) {
        if (is_file($f) && basename($f) !== 'index.php' && filemtime($f) < time() - 3 * DAY_IN_SECONDS) {
            @unlink($f);
        }
    }
});

/* ---------------- İlan kartı, eksikler, değişiklikler ---------------- */

/** Yayın için eksik zorunlu alanlar (ilan satırından) */
function ec_la_pub_missing(array $row): array
{
    $m = [];
    if ($row['mode'] === 'sale' && empty($row['deed_type'])) {
        $m[] = 'deed_type';
    }
    if ($row['mode'] === 'rent' && empty($row['rent_term'])) {
        $m[] = 'rent_term';
    }
    if ($row['mode'] === 'daily' && empty($row['min_nights'])) {
        $m[] = 'min_nights';
    }
    return $m;
}

function ec_la_money(float $v, string $cur): string
{
    return (['GBP' => '£', 'EUR' => '€', 'USD' => '$', 'TRY' => '₺'][$cur] ?? '') . number_format($v, $v - floor($v) > 0.001 ? 2 : 0, ',', '.');
}

/** Alan değerini okunur yazar (değişiklik listesi) */
function ec_la_fmt(string $k, $v, array $ctx, string $lang): string
{
    if ($v === null || $v === '' || $v === []) {
        return '—';
    }
    $pick = fn($a) => is_array($a) ? ec_i18n_pick($a, $lang) : (string) $a;
    $yes = ['Evet', 'Yes', 'Да', 'Ja', 'نعم'][array_search($lang, EC_LANGS, true) ?: 0];
    $no = ['Hayır', 'No', 'Нет', 'Nein', 'لا'][array_search($lang, EC_LANGS, true) ?: 0];
    $cur = (string) ($ctx['currency'] ?? 'GBP');
    switch ($k) {
        case 'mode':
            return $pick(ec_mode_names()[$v] ?? $v);
        case 'ptype':
            return ec_type_name((string) $v, $lang);
        case 'subtype':
            return ec_subtype_name((string) ($ctx['ptype'] ?? ''), (string) $v, $lang);
        case 'city':
            return ec_city_name((string) $v, $lang);
        case 'price':
        case 'fee_amount':
        case 'commission_amount':
            return ec_la_money((float) $v, $cur);
        case 'deed_type':
            return $pick(ec_deed_types()[$v] ?? $v);
        case 'rent_term':
            return $pick(ec_rent_terms()[(int) $v] ?? $v);
        case 'min_nights':
            return $pick(ec_min_stay_options()[(int) $v] ?? $v);
        case 'deposit_months':
            return $pick(ec_deposit_options()[(string) (int) $v] ?? $v);
        case 'commission':
            return $pick(ec_commission_options()[$v] ?? $v);
        case 'fee_type':
            return $pick(ec_fee_options()[$v] ?? $v);
        case 'features':
            $f = ec_features();
            return implode(', ', array_map(fn($x) => $pick($f[$x] ?? $x), (array) $v));
        case 'furnished':
        case 'vat_paid':
        case 'transformer_paid':
            return $v ? $yes : $no;
        case 'area_m2':
            return $v . ' m²';
        case 'sea_distance_m':
            return $v . ' m';
        case 'zoning_ratio':
            return '%' . rtrim(rtrim(number_format((float) $v, 1, ',', ''), '0'), ',');
        case 'i18n':
            return (string) (($v[$lang] ?? $v['tr'] ?? reset($v) ?: [])['title'] ?? '');
    }
    return is_scalar($v) ? (string) $v : wp_json_encode($v, JSON_UNESCAPED_UNICODE);
}

/** Uygulanacak alanlar ($in) ile ilanın güncel hâli ($cur, ec_tg_listing_ai biçimi) arasındaki farklar */
function ec_la_changes(array $cur, array $in, string $lang): array
{
    $out = [];
    $ctx = array_merge($cur, $in);
    foreach ($in as $k => $v) {
        $old = $cur[$k] ?? null;
        $same = false;
        if ($k === 'features') {
            $a = (array) $old;
            $b = (array) $v;
            sort($a);
            sort($b);
            $same = $a === $b;
        } elseif ($k === 'i18n') {
            $same = true;
            foreach (EC_LANGS as $l) {
                if (trim((string) ($old[$l]['title'] ?? '')) !== trim((string) ($v[$l]['title'] ?? '')) || trim((string) ($old[$l]['description'] ?? '')) !== trim((string) ($v[$l]['description'] ?? ''))) {
                    $same = false;
                }
            }
        } elseif (is_numeric($old) && is_numeric($v)) {
            $same = abs((float) $old - (float) $v) < 0.001;
        } elseif (is_bool($v) || is_bool($old)) {
            $same = $old !== null && (bool) $old === (bool) $v;
        } else {
            $same = (string) $old === (string) $v;
        }
        // Yapay zekânın "belirtilmemiş" değerleri (0, -1, '') boş sayılır
        if (!$same && in_array($k, ['rent_term', 'min_nights', 'zoning_ratio', 'floor_permit', 'fee_amount', 'commission_amount'], true) && (float) $v <= 0 && (float) ($old ?? 0) <= 0) {
            $same = true;
        }
        if (!$same && $k === 'deposit_months' && (float) $v < 0 && (float) ($old ?? -1) < 0) {
            $same = true;
        }
        if ($same) {
            continue;
        }
        $row = ['k' => $k, 'label' => ec_la_field_name($k, $lang), 'old' => ec_la_fmt($k, $old, $cur, $lang), 'new' => ec_la_fmt($k, $v, $ctx, $lang)];
        if ($k === 'i18n') {
            $t = $v[$lang] ?? $v['tr'] ?? [];
            $row['new_desc'] = mb_substr((string) ($t['description'] ?? ''), 0, 600);
        }
        $out[] = $row;
    }
    return $out;
}

/** Sohbette gösterilecek ilan kartı */
function ec_la_card(int $lid, string $lang): ?array
{
    $row = ec_listing_row($lid);
    if (!$row) {
        return null;
    }
    $it = ec_listings_present([$row], $lang, true)[0];
    $facts = array_values(array_filter([
        $it['area_m2'] ? $it['area_m2'] . ' m²' : null,
        $it['rooms'] ?: null,
        $it['baths'] ? $it['baths'] . ' 🛁' : null,
        $it['deed_name'] ? '📜 ' . $it['deed_name'] : null,
        $it['rent_term'] ? '🗓 ' . ec_i18n_pick(ec_rent_terms()[$it['rent_term']], $lang) : null,
        $it['min_nights'] ? '🛏 ' . ec_i18n_pick(ec_min_stay_options()[$it['min_nights']] ?? ['tr' => (string) $it['min_nights']], $lang) : null,
        $it['fee_type'] ? '🏢 ' . ($it['fee_type'] === 'amount' && $it['fee_amount'] ? ec_la_money((float) $it['fee_amount'], $it['currency']) : ec_i18n_pick(ec_fee_options()[$it['fee_type']], $lang)) : null,
        $it['furnished'] === true ? '🛋' : null,
    ]));
    $dups = function_exists('ec_dup_check_listing') ? ec_dup_check_listing($lid) : [];
    return [
        'id' => (int) $it['id'],
        'status' => $it['status'],
        'title' => $it['title'],
        'line' => implode(' · ', array_filter([ec_i18n_pick(ec_mode_names()[$it['mode']] ?? ['tr' => $it['mode']], $lang), $it['subtype_name'], trim(($it['district'] ? $it['district'] . ', ' : '') . $it['city_name'])])),
        'price' => ec_la_money((float) $it['price'], $it['currency']),
        'mode' => $it['mode'],
        'facts' => $facts,
        'features' => array_slice((array) ($it['feature_names'] ?? []), 0, 14),
        'description' => (string) ($it['description'] ?? ''),
        'langs' => array_map('strtoupper', array_keys((array) ($it['translations'] ?? []))),
        'photos' => array_map(fn($p) => ['id' => (int) $p['id'], 'small' => $p['small']], (array) ($it['photos'] ?? [])),
        'panos' => (int) $it['pano_count'],
        'url' => $it['url'],
        'panel' => add_query_arg(['bolum' => 'ilan', 'id' => $it['id']], ec_url_section('panel', $lang)),
        'missing' => array_map(fn($f) => ec_la_field_name($f, $lang), ec_la_pub_missing($row)),
        'dup' => $dups ? ec_dup_message($dups, $lang) : '',
        'verified' => !empty($it['verified']),
    ];
}

function ec_mode_names(): array
{
    return [
        'sale' => ['tr' => 'Satılık', 'en' => 'For sale', 'ru' => 'Продажа', 'de' => 'Zu verkaufen', 'ar' => 'للبيع'],
        'rent' => ['tr' => 'Kiralık', 'en' => 'For rent', 'ru' => 'Аренда', 'de' => 'Zu vermieten', 'ar' => 'للإيجار'],
        'daily' => ['tr' => 'Günlük kiralık', 'en' => 'Holiday rental', 'ru' => 'Посуточно', 'de' => 'Ferienmiete', 'ar' => 'إيجار يومي'],
    ];
}

/** Tarayıcıya giden oturum durumu */
function ec_la_state(array $agent, string $lang): array
{
    $d = ec_la_session($agent);
    // Takılmış iş: süre aşıldıysa önceki duruma dön
    if ($d && $d['state'] === 'processing') {
        $data = ec_tg_j($d['data']);
        if (time() - (int) ($data['job_at'] ?? 0) > EC_LA_JOB_TIMEOUT) {
            ec_la_log($data, 'a', ec_la_t('stuck', $lang), 'err');
            ec_tg_draft_save((int) $d['id'], ['state' => (string) ($data['job_prev'] ?? 'collecting'), 'data' => $data]);
            $d = ec_tg_draft_get((int) $d['id']);
        }
    }
    if (!$d) {
        global $wpdb;
        $prev = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . ec_table('tg_drafts') . ' WHERE chat_id = %s ORDER BY id DESC LIMIT 1', ec_la_chat($agent)));
        $log = array_slice((array) (ec_tg_j($prev)['log'] ?? []), -10);
        return ['state' => 'none', 'existing' => false, 'log' => $log, 'card' => null, 'tmp' => [], 'pending' => [], 'fee_ask' => false,
            'ai_left' => ec_la_quota_left($agent, 'ai', EC_LA_AI_DAY), 'hello' => ec_la_t('hello', $lang)];
    }
    $data = ec_tg_j($d['data']);
    $base = ec_la_tmp_base((int) $agent['id']);
    $card = $d['listing_id'] ? ec_la_card((int) $d['listing_id'], $lang) : null;
    if ($d['listing_id'] && !$card) { // ilan başka yerden silinmiş
        ec_tg_draft_save((int) $d['id'], ['state' => 'cancelled']);
        return ec_la_state($agent, $lang);
    }
    return [
        'id' => (int) $d['id'],
        'state' => $d['state'],
        'existing' => !empty($data['existing']),
        'log' => array_values((array) ($data['log'] ?? [])),
        'card' => $card,
        'tmp' => array_map(fn($p, $i) => ['i' => $i, 'url' => $base['url'] . '/' . rawurlencode(basename((string) $p['f'])), 'pano' => !empty($p['pano'])], (array) ($data['tmp'] ?? []), array_keys((array) ($data['tmp'] ?? []))),
        'pending' => array_values((array) ($data['pending_list'] ?? [])),
        'fee_ask' => !empty($data['fee_ask']) && $card && $d['state'] !== 'processing' && ($frow = ec_listing_row((int) $d['listing_id'])) && empty($frow['fee_type']),
        'ask' => !empty($data['ask']) && $card && $d['state'] !== 'processing' ? ['act' => $data['ask'], 'yes' => ec_la_t('yes_' . $data['ask'], $lang), 'no' => ec_la_t('no_ask', $lang)] : null,
        'ai_left' => ec_la_quota_left($agent, 'ai', EC_LA_AI_DAY),
        'hello' => ec_la_t('hello', $lang),
    ];
}

/* ---------------- Yapay zekâ işleri (yanıttan sonra çalışır) ---------------- */

function ec_la_start_job(array $d, array $job, string $lang, string $notice): void
{
    $data = ec_tg_j($d['data']);
    $data['job_prev'] = $d['state'];
    $data['job_at'] = time();
    $data['lang'] = $lang;
    ec_la_log($data, 'a', $notice, 'wait');
    ec_tg_draft_save((int) $d['id'], ['state' => 'processing', 'data' => $data]);
    $id = (int) $d['id'];
    $run = function () use ($id, $job) {
        ec_la_run_job($id, $job);
    };
    if (!empty($GLOBALS['ec_la_sync_jobs'])) { // testler: hemen çalıştır
        $run();
    } else {
        ec_tg_defer($run);
    }
}

/** Bekleme satırını (⏳) geçmişten çıkarır */
function ec_la_drop_wait(array &$data): void
{
    $data['log'] = array_values(array_filter((array) ($data['log'] ?? []), fn($l) => ($l['k'] ?? '') !== 'wait'));
}

function ec_la_run_job(int $id, array $job): void
{
    $d = ec_tg_draft_get($id);
    if (!$d || $d['state'] !== 'processing') {
        return;
    }
    $data = ec_tg_j($d['data']);
    $lang = (string) ($data['lang'] ?? 'tr');
    $prev = (string) ($data['job_prev'] ?? 'collecting');
    ec_la_drop_wait($data);
    $fail = function (string $msg, string $state, array $extra = []) use ($id, &$data) {
        ec_la_log($data, 'a', $msg, 'err');
        unset($data['job_prev'], $data['job_at']);
        ec_la_job_save($id, ['state' => $state, 'data' => $data] + $extra);
    };
    $texts = ec_tg_j($d['texts']);

    if (!empty($data['existing'])) {
        // Var olan ilan: öneri hazırla, kaydetme
        $row = ec_listing_row((int) $d['listing_id']);
        if (!$row) {
            $fail(ec_la_t('not_yours', $lang), 'cancelled');
            return;
        }
        $cur = ec_tg_listing_ai($row);
        $orig = implode("\n\n", array_filter($texts, fn($t) => !str_starts_with($t, '>> '))) ?: ($cur['i18n']['tr']['description'] ?? '');
        $ai = ec_ai_extract($orig, $cur, (string) $job['text']);
        if (is_wp_error($ai)) {
            ec_la_ai_error($ai);
            $fail(ec_la_t('ai_fail', $lang), 'editing');
            return;
        }
        $in = ec_tg_ai_to_listing($ai);
        $list = ec_la_changes($cur, $in, $lang);
        unset($data['job_prev'], $data['job_at']);
        if (!$list) {
            unset($data['pending'], $data['pending_list']);
            ec_la_log($data, 'a', ec_la_t('no_change', $lang));
        } else {
            $data['pending'] = array_intersect_key($in, array_flip(array_column($list, 'k')));
            $data['pending_list'] = $list;
            ec_la_log($data, 'a', ec_la_t('proposal', $lang), 'proposal');
        }
        $texts[] = '>> ' . $job['text'];
        ec_la_job_save($id, ['state' => 'editing', 'data' => $data, 'texts' => array_slice($texts, -20)]);
        return;
    }

    // Yeni ilan: ilk hazırlama ya da düzeltme
    if ($job['type'] === 'prepare' || (!$d['listing_id'] && empty($data['ai']))) {
        $ai = ec_ai_extract(implode("\n\n", $texts));
    } else {
        $orig = implode("\n\n", array_filter($texts, fn($t) => !str_starts_with($t, '>> ')));
        if ($d['listing_id'] && ($row = ec_listing_row((int) $d['listing_id']))) {
            $data['ai'] = ec_tg_listing_ai($row); // panelde değişmiş olabilir: güncel hâlden başla
        }
        $ai = ec_ai_extract($orig, $data['ai'] ?? null, (string) $job['text']);
        $texts[] = '>> ' . $job['text'];
    }
    if (is_wp_error($ai)) {
        ec_la_ai_error($ai);
        $fail(ec_la_t('ai_fail', $lang), $d['listing_id'] ? $prev : (empty($data['ai']) ? 'collecting' : 'editing'), ['texts' => $texts]);
        return;
    }
    $data['ai'] = $ai;
    $in = ec_tg_ai_to_listing($ai);
    if ($d['listing_id']) {
        $r = ec_listing_update((int) $d['listing_id'], $in);
        $lid = (int) $d['listing_id'];
    } else {
        $in['status'] = 'draft';
        $r = $lid = ec_listing_create($in, (int) $d['agent_id'], 'asistan');
    }
    unset($data['job_prev'], $data['job_at']);
    if (is_wp_error($r)) {
        $f = array_keys((array) ($r->get_error_data()['fields'] ?? []));
        $names = implode(', ', array_map(fn($x) => ec_la_field_name($x, $lang), $f ?: ['mode', 'ptype', 'city', 'price']));
        ec_la_log($data, 'a', ec_la_t($d['listing_id'] ? 'still_missing' : 'missing', $lang, $names), 'ask');
        ec_la_job_save($id, ['state' => 'editing', 'data' => $data, 'texts' => $texts]);
        return;
    }
    $first = !$d['listing_id'];
    $row = ec_listing_row((int) $lid);
    if ($first && $row && in_array($row['mode'], ['sale', 'rent'], true) && $row['ptype'] !== 'arsa' && empty($row['fee_type'])) {
        $data['fee_ask'] = 1;
    }
    ec_la_log($data, 'a', str_replace('\\n', "\n", ec_la_t($first ? 'understood' : 'understood2', $lang, ec_la_anladigim((int) $lid, $lang))), 'card');
    ec_la_job_save($id, ['state' => 'preview', 'listing_id' => (int) $lid, 'data' => $data, 'texts' => $texts, 'error' => null]);
    ec_la_sync_tmp($id);
}

/** İş sonucunu kaydeder; iş sürerken yüklenen geçici fotoğraflar korunur */
function ec_la_job_save(int $id, array $fields): void
{
    $now = ec_tg_draft_get($id);
    if ($now && isset($fields['data'])) {
        $fields['data']['tmp'] = (array) (ec_tg_j($now['data'])['tmp'] ?? []);
    }
    ec_tg_draft_save($id, $fields);
}

/** Yapay zekâ hatası: yöneticiye haber (30 dk'da bir) */
function ec_la_ai_error(WP_Error $e): void
{
    update_option('ec_la_last_error', gmdate('Y-m-d H:i') . ' ' . $e->get_error_code() . ' ' . mb_substr($e->get_error_message(), 0, 200), false);
    if (!get_transient('ec_la_err_note') && function_exists('ec_notify_admin')) {
        set_transient('ec_la_err_note', 1, 30 * MINUTE_IN_SECONDS);
        ec_notify_admin('⚠️ İlan Asistanı: yapay zekâ hatası — ' . mb_substr($e->get_error_message(), 0, 200), '', false);
    }
}

/* ---------------- İşlemler ---------------- */

/** Yeni ilan taslağını siler (asistanla oluşmuş, hiç yayınlanmamış taslak) */
function ec_la_cancel(array $d): void
{
    global $wpdb;
    $data = ec_tg_j($d['data']);
    if (empty($data['existing']) && $d['listing_id'] && ($row = ec_listing_row((int) $d['listing_id'])) && $row['status'] === 'draft' && $row['source'] === 'asistan' && empty($row['published_at'])) {
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('photos') . ' WHERE listing_id = %d', $row['id'])) as $pid) {
            ec_photo_delete((int) $row['id'], (int) $pid);
        }
        if (function_exists('ec_pano_delete')) {
            foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('panos') . ' WHERE listing_id = %d', $row['id'])) as $pid) {
                ec_pano_delete((int) $row['id'], (int) $pid);
            }
        }
        $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => $row['id']]);
        $wpdb->delete(ec_table('listings'), ['id' => $row['id']]);
    }
    ec_la_tmp_delete($d);
    $data['tmp'] = [];
    ec_tg_draft_save((int) $d['id'], ['state' => 'cancelled', 'data' => $data]);
}

/** "Anladığım ilan" özeti: Telegram'daki gibi ilanın anlaşılan bilgileri, onaydan önce sohbette tekrar edilir */
function ec_la_anladigim(int $lid, string $lang): string
{
    $c = ec_la_card($lid, $lang);
    if (!$c) {
        return '';
    }
    $l = ['• ' . $c['title'], '• ' . $c['line'], '• ' . $c['price']];
    if ($c['facts']) {
        $esyali = ['tr' => '🛋 Eşyalı', 'en' => '🛋 Furnished', 'ru' => '🛋 С мебелью', 'de' => '🛋 Möbliert', 'ar' => '🛋 مفروش'][$lang] ?? '🛋 Eşyalı';
        $l[] = '• ' . implode(' · ', array_map(fn($f) => $f === '🛋' ? $esyali : $f, $c['facts']));
    }
    if ($c['features']) {
        $l[] = '• ' . implode(', ', array_slice($c['features'], 0, 8));
    }
    return implode("\n", $l);
}

/** "Onaylıyorum / evet / yayınla" gibi kısa onay cevabı mı? */
function ec_la_onay_mi(string $text): bool
{
    return (bool) preg_match('/^\s*(evet|onayl[ıi]yorum|onayla|onay|tamam|do[gğ]ru|yay[ıi]nla|evet yay[ıi]nla|yes|ok|okay|i confirm|confirm|publish|да|подтверждаю|подтвердить|опубликовать|опубликуй|ja|ich bestätige|bestätigen|veröffentlichen|نعم|أوافق|موافق|انشر)\s*[.!]*\s*$/iu', $text);
}

/** Taslağı yayına gönderir */
function ec_la_publish(array $agent, array $d, string $lang)
{
    $lid = (int) $d['listing_id'];
    $row = ec_listing_row($lid);
    if (!$row || (int) $row['agent_id'] !== (int) $agent['id']) {
        return new WP_Error('ec_la', ec_la_t('not_yours', $lang), ['status' => 403]);
    }
    $miss = ec_la_pub_missing($row);
    if ($miss) {
        $msg = ec_la_t('need_pub', $lang, implode(', ', array_map(fn($f) => ec_la_field_name($f, $lang), $miss)));
        ec_la_say((int) $d['id'], $msg, 'ask', ['state' => 'editing']);
        return true;
    }
    $target = ec_listing_target_status($agent, 'published');
    if ($target === 'pending' && function_exists('ec_mls_private') && ec_mls_private($lid)) {
        $target = 'published';
    }
    $r = ec_listing_update($lid, ['status' => $target]);
    if (is_wp_error($r) && $r->get_error_code() === 'ec_no_package') {
        $panel = (string) ($r->get_error_data()['panel'] ?? '');
        ec_la_say((int) $d['id'], ec_la_t('no_package', $lang, $r->get_error_message()) . ($panel ? "\n" . $panel : ''), 'pay');
        return true;
    }
    if (is_wp_error($r)) {
        $f = array_keys((array) ($r->get_error_data()['fields'] ?? []));
        ec_la_say((int) $d['id'], $f ? ec_la_t('need_pub', $lang, implode(', ', array_map(fn($x) => ec_la_field_name($x, $lang), $f))) : '⚠️ ' . $r->get_error_message(), 'err', ['state' => 'editing']);
        return true;
    }
    $row = ec_listing_row($lid);
    $it = ec_listings_present([$row], $lang)[0];
    if ($row['status'] === 'pending') {
        ec_notify_pending_listing($lid);
        $msg = ec_la_t('pending', $lang, $lid);
    } elseif ($row['status'] === 'mls') {
        $msg = ec_la_t('mls_live', $lang, $lid);
    } else {
        $msg = ec_la_t('published', $lang, $it['url']);
    }
    $data = ec_tg_j($d['data']);
    ec_la_log($data, 'a', $msg, 'done');
    ec_la_log($data, 'a', ec_la_t('new_hint', $lang));
    unset($data['fee_ask']);
    ec_tg_draft_save((int) $d['id'], ['state' => 'done', 'data' => $data]);
    do_action('ec_listing_published_via_assistant', $lid, $agent);
    return true;
}

/** Var olan ilanı düzenlemeye açar */
function ec_la_edit_start(array $agent, int $lid, string $lang)
{
    global $wpdb;
    $row = ec_listing_row($lid);
    if ($row && (int) $row['agent_id'] === (int) $agent['id'] && !empty($row['hold_office_id'])) {
        return new WP_Error('ec_la', ec_la_t('locked', $lang), ['status' => 423]);
    }
    if (!$row || (int) $row['agent_id'] !== (int) $agent['id']) {
        return new WP_Error('ec_la', ec_la_t('not_yours', $lang), ['status' => 404]);
    }
    $open = ec_la_session($agent);
    if ($open) {
        $od = ec_tg_j($open['data']);
        if ($open['state'] === 'processing') {
            return new WP_Error('ec_la_busy', ec_la_t('busy', $lang), ['status' => 409]);
        }
        if (empty($od['existing']) && ($open['listing_id'] || ec_tg_j($open['texts']) || !empty($od['tmp']))) {
            return new WP_Error('ec_la_open', ec_la_t('open_draft', $lang), ['status' => 409]);
        }
        ec_tg_draft_save((int) $open['id'], ['state' => 'done']);
    }
    $prevLog = $open ? (array) (ec_tg_j($open['data'])['log'] ?? []) : [];
    $data = ['existing' => 1, 'lang' => $lang, 'log' => array_slice($prevLog, -10), 'tmp' => []];
    ec_la_log($data, 'a', ec_la_t('edit_start', $lang, $lid), 'card');
    $wpdb->insert(ec_table('tg_drafts'), ['chat_id' => ec_la_chat($agent), 'agent_id' => (int) $agent['id'], 'listing_id' => $lid, 'state' => 'editing', 'texts' => '[]', 'photos' => '[]',
        'data' => wp_json_encode($data, JSON_UNESCAPED_UNICODE), 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return true;
}

/** "İlanı yayından kaldır" / "ilanı tamamen sil" gibi kısa komut mu? passive | delete | '' (fotoğraf, açıklama vb. silme istekleri yapay zekâya gider) */
function ec_la_komut(string $text): string
{
    $t = mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], trim($text)));
    if (mb_strlen($t) > 90 || preg_match('/foto|resim|resmi|görsel|video|kapak|açıklama|başlık|özelli|fiyat|numara(yı|sını)|photo|picture|image|description|title|price|фото|описани|цен|bild|beschreib|preis|صور|وصف|سعر/u', $t)) {
        return '';
    }
    $duz = mb_strtolower(trim($text)); // "Inserat", "LISTING": Türkçe I kuralı uygulanmadan
    $ilan = '(?:ilan(?:ı|i|ımı|imi|ını|ini)?|taslağı|taslagi)';
    $sil = [
        '/\b' . $ilan . '\s+(?:\S+\s+){0,3}sil(?:in|iniz|er misin|ebilir misin|elim|sene)?[\s.!?]*$/u', '/^(?:tamamen|kalıcı(?: olarak)?|komple)\s+sil(?:in)?[\s.!]*$/u',
        '/\bdelete\b.{0,30}\b(?:listing|ad)\b/u', '/удали\p{L}*.{0,25}объявлени/u', '/(?:inserat|anzeige).{0,25}löschen|lösche.{0,25}(?:inserat|anzeige)/u', '/احذف.{0,12}(?:ال)?إعلان/u',
    ];
    $kal = [
        '/\byayından\s+(?:kaldır|çek|al)(?:ın|ınız|ır mısın|alım)?[\s.!?]*$/u', '/\b' . $ilan . '\s+(?:pasif\p{L}*\s+\p{L}+|kaldır(?:ın|ır mısın)?)[\s.!?]*$/u',
        '/\bunpublish\b|\btake\b.{0,30}\boffline\b/u', '/сн(?:ять|ими).{0,30}(?:публикац|объявлени)/u', '/(?:inserat|anzeige).{0,25}(?:offline|deaktivier)/u', '/(?:أوقف|إيقاف).{0,12}(?:نشر|الإعلان)/u',
    ];
    foreach (['delete' => $sil, 'passive' => $kal] as $k => $list) {
        foreach ($list as $re) {
            if (preg_match($re, $t) || preg_match($re, $duz)) {
                return $k;
            }
        }
    }
    return '';
}

/** Mesajdaki ilan numarası ("#11017", "11017 nolu", "ilan no 11017", "Nr. 11017", "№ 11017", "رقم 11017"); yoksa 0 */
function ec_la_ref_id(string $text): int
{
    $p = [
        '/#\s*(\d{3,9})\b/u',
        '/\b(\d{3,9})\s*(?:[\'’]?\s*no[\'’]?lu|nolu|numaral[ıi])/iu',
        '/(?:[iİ]lan|listing|inserat|anzeige|объявлени\p{L}*)\s*(?:no|nr|numaras[ıi]|number|id|№)\s*[:.]?\s*(\d{3,9})\b/iu',
        '/(?:№|رقم)\s*(\d{3,9})\b/u',
    ];
    foreach ($p as $re) {
        if (preg_match($re, $text, $m)) {
            return (int) $m[1];
        }
    }
    // "listing 11017, price…", "Inserat 11017", "объявление 11017", "الإعلان 11017": "no" yazılmamış. Fiyat ya da m² ile karışmasın:
    // en az 5 hane, ardından para/ölçü birimi ya da binlik gelmez ve bu numarada bir ilan gerçekten vardır.
    $re = '/(?<![\p{L}\d])(?:[iİ]lan\p{L}{0,4}|listing|inserat|anzeige|объявлени\p{L}*|(?:ال)?[إا]علان)\s+(\d{5,9})(?![\d%])(?![.,]\d)'
        . '(?!\s*(?:\d{3}\b|£|\$|€|₺|₽|m²|m2|м²|م²|(?:gbp|stg|sterlin|pound|pfund|euro?|usd|dolar|dollar|tl|try|lira|bin|milyon|sqm|sq|metre|meter|dönüm|evlek|фунт|евро|доллар|лир|кв|جنيه|يورو|دولار|ليرة|متر)))/iu';
    if (preg_match($re, $text, $m) && ec_listing_row((int) $m[1])) {
        return (int) $m[1];
    }
    return 0;
}

/** Yüklenen tek görseli oturuma ekler. @return int|WP_Error eklenen sayı */
function ec_la_add_photo(array $agent, array $file, string $lang)
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) && empty($GLOBALS['ec_la_test_upload'])) {
        return new WP_Error('ec_la_photo', ec_la_t('photo_bad', $lang), ['status' => 400]);
    }
    if ((int) $file['size'] > EC_LA_PHOTO_BYTES) {
        return new WP_Error('ec_la_photo', ec_la_t('photo_big', $lang, EC_LA_PHOTO_BYTES / MB_IN_BYTES), ['status' => 413]);
    }
    $sz = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (defined('IMAGETYPE_AVIF')) {
        $types[IMAGETYPE_AVIF] = 'avif';
    }
    if (!$sz || !isset($types[$sz[2]])) {
        return new WP_Error('ec_la_photo', ec_la_t('photo_bad', $lang), ['status' => 415]);
    }
    $pano = ec_is_pano_size((int) $sz[0], (int) $sz[1]);
    $d = ec_la_session($agent); // ilk hazırlama sürerken gelen fotoğraf geçici klasöre gider, iş bitince taşınır
    if ($d && $d['listing_id']) {
        $lid = (int) $d['listing_id'];
        $row = ec_listing_row($lid);
        if (!$row || (int) $row['agent_id'] !== (int) $agent['id'] || !empty($row['hold_office_id'])) {
            return new WP_Error('ec_la', ec_la_t('not_yours', $lang), ['status' => 403]);
        }
        $r = $pano ? ec_pano_add($lid, $file['tmp_name']) : ec_photo_add($lid, $file['tmp_name']);
        if (is_wp_error($r)) {
            return new WP_Error('ec_la_photo', $r->get_error_code() === 'ec_photo_limit' ? ec_la_t('photo_max', $lang, EC_PHOTO_MAX) : $r->get_error_message(), ['status' => 400]);
        }
        do_action('ec_listing_changed', $lid);
        return 1;
    }
    $d = $d ?: ec_la_session_open($agent, $lang);
    $data = ec_tg_j($d['data']);
    $tmp = (array) ($data['tmp'] ?? []);
    if (count($tmp) >= EC_PHOTO_MAX + EC_PANO_MAX) {
        return new WP_Error('ec_la_photo', ec_la_t('photo_max', $lang, EC_PHOTO_MAX), ['status' => 400]);
    }
    $base = ec_la_tmp_base((int) $agent['id']);
    $name = strtolower(wp_generate_password(20, false, false)) . '.' . $types[$sz[2]];
    $ok = !empty($GLOBALS['ec_la_test_upload']) ? @copy($file['tmp_name'], $base['dir'] . '/' . $name) : @move_uploaded_file($file['tmp_name'], $base['dir'] . '/' . $name);
    if (!$ok) {
        return new WP_Error('ec_la_photo', ec_la_t('photo_bad', $lang), ['status' => 500]);
    }
    $tmp[] = ['f' => $name, 'pano' => $pano];
    $data['tmp'] = $tmp;
    ec_tg_draft_save((int) $d['id'], ['data' => $data]);
    return 1;
}

/* ---------------- REST: /api/v1/me/assistant ---------------- */

add_action('rest_api_init', function () {
    $me = function (WP_REST_Request $r) {
        $a = ec_rest_agent($r);
        return $a && in_array($a['status'], ['active', 'pending'], true) ? $a : null;
    };
    $auth = fn(WP_REST_Request $r) => $me($r) ? true : new WP_Error('ec_unauthorized', 'Giriş yapın', ['status' => 401]);
    $lang = fn(WP_REST_Request $r) => in_array($r->get_param('lang'), EC_LANGS, true) ? (string) $r->get_param('lang') : 'tr';
    $in = fn(WP_REST_Request $r) => (array) ($r->get_json_params() ?: $r->get_body_params());
    $route = fn(string $p, string $m, callable $cb) => register_rest_route(EC_NS, '/me/assistant' . $p, ['methods' => $m, 'permission_callback' => $auth, 'callback' => $cb]);
    $state = fn(array $a, string $l) => rest_ensure_response(ec_la_state($a, $l));

    $route('', 'GET', fn(WP_REST_Request $r) => $state($me($r), $lang($r)));

    // Mesaj: yeni ilanda hazırlama/düzeltme, var olan ilanda değişiklik önerisi
    $route('/message', 'POST', function (WP_REST_Request $r) use ($me, $lang, $in, $state) {
        $a = $me($r);
        $l = $lang($r);
        $text = trim(wp_strip_all_tags((string) ($in($r)['text'] ?? '')));
        if ($text === '') {
            return new WP_Error('ec_la', ec_la_t('empty', $l), ['status' => 400]);
        }
        if (mb_strlen($text) > EC_LA_TEXT_MAX) {
            return new WP_Error('ec_la', ec_la_t('too_long', $l, EC_LA_TEXT_MAX), ['status' => 400]);
        }
        $d = ec_la_session($a);
        if ($d && $d['state'] === 'processing') {
            return new WP_Error('ec_la_busy', ec_la_t('busy', $l), ['status' => 409]);
        }
        // "Yayınla" yazıldıysa düğme gibi davran (yeni ilan önizlemesinde; yapay zekâ harcanmaz)
        if ($d && empty(ec_tg_j($d['data'])['existing']) && $d['listing_id'] && ec_la_onay_mi($text)) {
            $data = ec_tg_j($d['data']);
            ec_la_log($data, 'u', $text);
            ec_tg_draft_save((int) $d['id'], ['data' => $data]);
            $p = ec_la_publish($a, ec_tg_draft_get((int) $d['id']), $l);
            return is_wp_error($p) ? $p : $state($a, $l);
        }
        // "İlanı yayından kaldır / tamamen sil": yapay zekâ harcanmaz; düğmeyle onay istenir, kendiliğinden yapılmaz
        $kmt = ec_la_komut($text);
        if ($kmt) {
            $taslak = $d && empty(ec_tg_j($d['data'])['existing']);
            $kid = ec_la_ref_id($text) ?: (int) ($d['listing_id'] ?? 0);
            if (!$kid && !$d) { // numara yok, açık ilan yok: sohbette en son uğraşılan ilan
                global $wpdb;
                $kid = (int) $wpdb->get_var($wpdb->prepare('SELECT listing_id FROM ' . ec_table('tg_drafts') . ' WHERE chat_id = %s ORDER BY id DESC LIMIT 1', ec_la_chat($a)));
            }
            $krow = $kid ? ec_listing_row($kid) : null;
            $benim = $krow && (int) $krow['agent_id'] === (int) $a['id'];
            if ($benim && !($kmt === 'passive' && !in_array($krow['status'], ['published', 'pending', 'mls'], true))) {
                if (!($d && (int) $d['listing_id'] === $kid)) {
                    $res = ec_la_edit_start($a, $kid, $l);
                    if (is_wp_error($res)) {
                        return $res;
                    }
                    $d = ec_la_session($a);
                }
                $data = ec_tg_j($d['data']);
                ec_la_log($data, 'u', $text);
                $kart = ec_la_card($kid, $l);
                ec_la_log($data, 'a', ec_la_t('ask_' . $kmt, $l, $kid, mb_substr((string) ($kart['title'] ?? ''), 0, 60)), 'ask');
                $data['ask'] = $kmt;
                ec_tg_draft_save((int) $d['id'], ['data' => $data]);
                return $state($a, $l);
            }
        }
        if (!ec_la_quota($a, 'ai', EC_LA_AI_DAY)) {
            return new WP_Error('ec_la_limit', ec_la_t('limit', $l, EC_LA_AI_DAY), ['status' => 429]);
        }
        // Mesajda ilan numarası varsa ("#11017", "11017 nolu ilan", "ilan no 11017"): o ilanı düzenlemeye aç
        $ref = ec_la_ref_id($text);
        if ($ref && !($d && !empty(ec_tg_j($d['data'])['existing']) && (int) $d['listing_id'] === $ref)) {
            $res = ec_la_edit_start($a, $ref, $l);
            if (is_wp_error($res)) {
                if ($res->get_error_code() === 'ec_la' && $res->get_error_data()['status'] === 404) {
                    return new WP_Error('ec_la', ec_la_t('ref_not_yours', $l, $ref), ['status' => 404]);
                }
                return $res;
            }
            $d = ec_la_session($a);
        }
        $d = $d ?: ec_la_session_open($a, $l);
        $data = ec_tg_j($d['data']);
        ec_la_log($data, 'u', $text);
        $fields = ['data' => $data];
        if ($d['state'] === 'collecting') {
            $texts = ec_tg_j($d['texts']);
            $texts[] = $text;
            $fields['texts'] = $texts;
        }
        unset($fields['data']['ask']);
        if (!empty($data['fee_ask'])) {
            unset($fields['data']['fee_ask']); // aidatı yazarak cevapladı ya da geçti
        }
        ec_tg_draft_save((int) $d['id'], $fields);
        $d = ec_tg_draft_get((int) $d['id']);
        if ($d['state'] === 'collecting') {
            ec_la_start_job($d, ['type' => 'prepare'], $l, ec_la_t('preparing', $l));
        } else {
            ec_la_start_job($d, ['type' => 'correct', 'text' => $text], $l, ec_la_t('applying', $l));
        }
        return $state($a, $l);
    });

    $route('/photo', 'POST', function (WP_REST_Request $r) use ($me, $lang, $state) {
        $a = $me($r);
        $l = $lang($r);
        $files = $r->get_file_params();
        $f = $files['photo'] ?? reset($files);
        if (!$f) {
            return new WP_Error('ec_la_photo', ec_la_t('photo_bad', $l), ['status' => 400]);
        }
        $res = ec_la_add_photo($a, $f, $l);
        if (is_wp_error($res)) {
            return $res;
        }
        return $state($a, $l);
    });

    // Fotoğraf: sil / kapak yap (ilandaki) ya da geçiciyi sil
    $route('/photo-action', 'POST', function (WP_REST_Request $r) use ($me, $lang, $in, $state) {
        $a = $me($r);
        $l = $lang($r);
        $b = $in($r);
        $d = ec_la_session($a);
        if (!$d) {
            return new WP_Error('ec_la', ec_la_t('nothing', $l), ['status' => 404]);
        }
        $act = (string) ($b['act'] ?? '');
        if ($act === 'deltmp') {
            $data = ec_tg_j($d['data']);
            $i = (int) ($b['i'] ?? -1);
            if (isset($data['tmp'][$i])) {
                @unlink(ec_la_tmp_base((int) $a['id'])['dir'] . '/' . basename((string) $data['tmp'][$i]['f']));
                array_splice($data['tmp'], $i, 1);
                ec_tg_draft_save((int) $d['id'], ['data' => $data]);
            }
            return $state($a, $l);
        }
        $lid = (int) $d['listing_id'];
        $row = $lid ? ec_listing_row($lid) : null;
        if (!$row || (int) $row['agent_id'] !== (int) $a['id'] || !empty($row['hold_office_id'])) {
            return new WP_Error('ec_la', ec_la_t('not_yours', $l), ['status' => 403]);
        }
        $pid = (int) ($b['pid'] ?? 0);
        $ids = array_column(ec_listings_present([$row], $l, true)[0]['photos'], 'id');
        if (!in_array($pid, $ids, true)) {
            return new WP_Error('ec_la', ec_la_t('photo_bad', $l), ['status' => 404]);
        }
        if ($act === 'del') {
            ec_photo_delete($lid, $pid);
        } elseif ($act === 'cover') {
            ec_photo_reorder($lid, array_merge([$pid], array_values(array_diff($ids, [$pid]))));
        } else {
            return new WP_Error('ec_la', 'act', ['status' => 400]);
        }
        do_action('ec_listing_changed', $lid);
        return $state($a, $l);
    });

    // Ses → yazı (metin kutusuna döner; üye kontrol edip gönderir)
    $route('/voice', 'POST', function (WP_REST_Request $r) use ($me, $lang) {
        $a = $me($r);
        $l = $lang($r);
        $files = $r->get_file_params();
        $f = $files['audio'] ?? null;
        $audio = $f && ($f['error'] ?? 1) === UPLOAD_ERR_OK ? (string) file_get_contents($f['tmp_name']) : (string) $r->get_body();
        if (strlen($audio) < 500) {
            return new WP_Error('ec_la_voice', ec_la_t('voice_fail', $l), ['status' => 400]);
        }
        if (strlen($audio) > EC_LA_VOICE_BYTES) {
            return new WP_Error('ec_la_voice', ec_la_t('voice_big', $l), ['status' => 413]);
        }
        if (!ec_la_quota($a, 'voice', EC_LA_VOICE_DAY)) {
            return new WP_Error('ec_la_limit', ec_la_t('limit', $l, EC_LA_VOICE_DAY), ['status' => 429]);
        }
        $t = ec_voice_transcribe($audio, $l, EC_LA_TEXT_MAX, false);
        if (is_wp_error($t)) {
            return new WP_Error('ec_la_voice', $t->get_error_message(), ['status' => $t->get_error_data()['status'] ?? 422]);
        }
        return ['text' => $t];
    });

    $route('/publish', 'POST', function (WP_REST_Request $r) use ($me, $lang, $state) {
        $a = $me($r);
        $l = $lang($r);
        $d = ec_la_session($a);
        if (!$d || !$d['listing_id'] || !empty(ec_tg_j($d['data'])['existing']) || $d['state'] === 'processing') {
            return new WP_Error('ec_la', ec_la_t($d && $d['state'] === 'processing' ? 'busy' : 'nothing', $l), ['status' => 409]);
        }
        $p = ec_la_publish($a, $d, $l);
        return is_wp_error($p) ? $p : $state($a, $l);
    });

    $route('/cancel', 'POST', function (WP_REST_Request $r) use ($me, $lang, $state) {
        $a = $me($r);
        $l = $lang($r);
        $d = ec_la_session($a);
        if ($d && $d['state'] === 'processing') {
            return new WP_Error('ec_la_busy', ec_la_t('busy', $l), ['status' => 409]);
        }
        if ($d) {
            $existing = !empty(ec_tg_j($d['data'])['existing']);
            ec_la_cancel($d);
            $data = ec_tg_j(ec_tg_draft_get((int) $d['id'])['data']);
            ec_la_log($data, 'a', $existing ? ec_la_t('edit_done', $l, '') : ec_la_t('cancelled', $l));
            ec_tg_draft_save((int) $d['id'], ['data' => $data]);
        }
        return $state($a, $l);
    });

    $route('/fee', 'POST', function (WP_REST_Request $r) use ($me, $lang, $in, $state) {
        $a = $me($r);
        $l = $lang($r);
        $v = (string) ($in($r)['v'] ?? '');
        $d = ec_la_session($a);
        if (!$d || !$d['listing_id'] || !in_array($v, ['none', 'included', 'amount', 'skip'], true)) {
            return new WP_Error('ec_la', ec_la_t('nothing', $l), ['status' => 400]);
        }
        $data = ec_tg_j($d['data']);
        unset($data['fee_ask']);
        if ($v === 'skip') {
            ec_tg_draft_save((int) $d['id'], ['data' => $data]);
            return $state($a, $l);
        }
        if ($v === 'amount') {
            ec_la_log($data, 'a', ec_la_t('fee_amount', $l));
            ec_tg_draft_save((int) $d['id'], ['data' => $data]);
            return $state($a, $l);
        }
        $row = ec_listing_row((int) $d['listing_id']);
        if (!$row || (int) $row['agent_id'] !== (int) $a['id'] || ($v === 'included' && $row['mode'] !== 'rent')) {
            return new WP_Error('ec_la', ec_la_t('not_yours', $l), ['status' => 400]);
        }
        $u = ec_listing_update((int) $d['listing_id'], ['fee_type' => $v, 'fee_amount' => null]);
        if (is_wp_error($u)) {
            return $u;
        }
        ec_la_log($data, 'a', ec_la_t('fee_saved', $l, ec_i18n_pick(ec_fee_options()[$v], $l)));
        ec_tg_draft_save((int) $d['id'], ['data' => $data]);
        return $state($a, $l);
    });

    // Var olan ilan
    $route('/edit', 'POST', function (WP_REST_Request $r) use ($me, $lang, $in, $state) {
        $a = $me($r);
        $l = $lang($r);
        $res = ec_la_edit_start($a, (int) ($in($r)['id'] ?? 0), $l);
        return is_wp_error($res) ? $res : $state($a, $l);
    });

    $route('/apply', 'POST', function (WP_REST_Request $r) use ($me, $lang, $in, $state) {
        $a = $me($r);
        $l = $lang($r);
        $d = ec_la_session($a);
        $data = $d ? ec_tg_j($d['data']) : [];
        if (!$d || empty($data['existing']) || empty($data['pending']) || $d['state'] === 'processing') {
            return new WP_Error('ec_la', ec_la_t('nothing', $l), ['status' => 409]);
        }
        $row = ec_listing_row((int) $d['listing_id']);
        if (!$row || (int) $row['agent_id'] !== (int) $a['id'] || !empty($row['hold_office_id'])) {
            return new WP_Error('ec_la', ec_la_t('not_yours', $l), ['status' => 403]);
        }
        $keys = array_values(array_intersect(array_map('strval', (array) ($in($r)['keys'] ?? [])), array_keys($data['pending'])));
        $labels = [];
        foreach ((array) $data['pending_list'] as $c) {
            if (in_array($c['k'], $keys, true)) {
                $labels[] = $c['label'];
            }
        }
        unset($data['pending'], $data['pending_list']);
        if (!$keys) {
            ec_la_log($data, 'a', ec_la_t('discarded', $l));
            ec_tg_draft_save((int) $d['id'], ['data' => $data]);
            return $state($a, $l);
        }
        $upd = array_intersect_key(ec_tg_j($d['data'])['pending'], array_flip($keys));
        $u = ec_listing_update((int) $d['listing_id'], $upd);
        if (is_wp_error($u)) {
            $f = array_keys((array) ($u->get_error_data()['fields'] ?? []));
            ec_la_log($data, 'a', $f ? ec_la_t('need_pub', $l, implode(', ', array_map(fn($x) => ec_la_field_name($x, $l), $f))) : '⚠️ ' . $u->get_error_message(), 'err');
            ec_tg_draft_save((int) $d['id'], ['data' => $data]);
            return $state($a, $l);
        }
        ec_la_log($data, 'a', ec_la_t('saved', $l, implode(', ', $labels)), 'card');
        ec_tg_draft_save((int) $d['id'], ['data' => $data]);
        return $state($a, $l);
    });

    $route('/status', 'POST', function (WP_REST_Request $r) use ($me, $lang, $in, $state) {
        $a = $me($r);
        $l = $lang($r);
        $act = (string) ($in($r)['act'] ?? '');
        $d = ec_la_session($a);
        $data = $d ? ec_tg_j($d['data']) : [];
        if (!$d || !$d['listing_id'] || (empty($data['existing']) && !in_array($act, ['delete', 'keep'], true)) || $d['state'] === 'processing') {
            return new WP_Error('ec_la', ec_la_t('nothing', $l), ['status' => 409]);
        }
        unset($data['ask']);
        $lid = (int) $d['listing_id'];
        $row = ec_listing_row($lid);
        if (!$row || (int) $row['agent_id'] !== (int) $a['id'] || !empty($row['hold_office_id'])) {
            return new WP_Error('ec_la', ec_la_t('not_yours', $l), ['status' => 403]);
        }
        if ($act === 'keep') { // onay sorusundan vazgeçti
            ec_la_log($data, 'a', ec_la_t('ask_kept', $l));
            ec_tg_draft_save((int) $d['id'], ['data' => $data]);
            return $state($a, $l);
        }
        if ($act === 'delete') {
            $u = ec_listing_member_delete($lid, $l);
            ec_la_log($data, 'a', is_wp_error($u) ? '⚠️ ' . $u->get_error_message() : ec_la_t('deleted', $l, $lid), is_wp_error($u) ? 'err' : '');
            unset($data['pending'], $data['pending_list'], $data['fee_ask']);
            ec_tg_draft_save((int) $d['id'], ['data' => $data] + (is_wp_error($u) ? [] : ['state' => 'done']));
            return $state($a, $l);
        }
        if ($act === 'sold' && in_array($row['status'], ['published', 'mls'], true)) {
            $u = ec_listing_update($lid, ['status' => 'sold']);
            $msg = ec_la_t('sold', $l, $lid);
        } elseif ($act === 'passive' && $row['status'] !== 'passive') {
            $u = ec_listing_update($lid, ['status' => 'passive']);
            $msg = ec_la_t('passive', $l, $lid);
        } elseif ($act === 'repub' && in_array($row['status'], ['passive', 'sold', 'draft', 'rejected'], true)) {
            $miss = ec_la_pub_missing($row);
            if ($miss) {
                ec_la_log($data, 'a', ec_la_t('need_pub', $l, implode(', ', array_map(fn($f) => ec_la_field_name($f, $l), $miss))), 'ask');
                ec_tg_draft_save((int) $d['id'], ['data' => $data]);
                return $state($a, $l);
            }
            $target = ec_listing_target_status($a, 'published');
            if ($target === 'pending' && function_exists('ec_mls_private') && ec_mls_private($lid)) {
                $target = 'published';
            }
            $u = ec_listing_update($lid, ['status' => $target]);
            if (is_wp_error($u) && $u->get_error_code() === 'ec_no_package') {
                $panel = (string) ($u->get_error_data()['panel'] ?? '');
                ec_la_log($data, 'a', ec_la_t('no_package', $l, $u->get_error_message()) . ($panel ? "\n" . $panel : ''), 'pay');
                ec_tg_draft_save((int) $d['id'], ['data' => $data]);
                return $state($a, $l);
            }
            $row2 = ec_listing_row($lid);
            if (!is_wp_error($u) && $row2['status'] === 'pending') {
                ec_notify_pending_listing($lid);
            }
            $msg = $row2['status'] === 'pending' ? ec_la_t('pending', $l, $lid) : ($row2['status'] === 'mls' ? ec_la_t('mls_live', $l, $lid) : ec_la_t('published', $l, ec_listings_present([$row2], $l)[0]['url']));
        } else {
            return new WP_Error('ec_la', 'act', ['status' => 400]);
        }
        if (is_wp_error($u)) {
            $msg = '⚠️ ' . $u->get_error_message();
        }
        ec_la_log($data, 'a', $msg, 'card');
        ec_tg_draft_save((int) $d['id'], ['data' => $data]);
        return $state($a, $l);
    });

    // Düzenlemeyi bitir
    $route('/done', 'POST', function (WP_REST_Request $r) use ($me, $lang, $state) {
        $a = $me($r);
        $l = $lang($r);
        $d = ec_la_session($a);
        if ($d && !empty(ec_tg_j($d['data'])['existing']) && $d['state'] !== 'processing') {
            $data = ec_tg_j($d['data']);
            $row = ec_listing_row((int) $d['listing_id']);
            unset($data['pending'], $data['pending_list']);
            ec_la_log($data, 'a', ec_la_t('edit_done', $l, $row ? ec_listings_present([$row], $l)[0]['url'] : ''));
            ec_tg_draft_save((int) $d['id'], ['state' => 'done', 'data' => $data]);
        }
        return $state($a, $l);
    });

    // İlan seçici: son 30 ilan
    $route('/listings', 'GET', function (WP_REST_Request $r) use ($me, $lang) {
        global $wpdb;
        $a = $me($r);
        $l = $lang($r);
        $q = trim((string) $r->get_param('q'));
        $sql = 'SELECT * FROM ' . ec_table('listings') . ' WHERE agent_id = %d AND hold_office_id IS NULL';
        $args = [(int) $a['id']];
        if ($q !== '' && ctype_digit(ltrim($q, '#'))) {
            $sql .= ' AND id = %d';
            $args[] = (int) ltrim($q, '#');
        }
        $rows = $wpdb->get_results($wpdb->prepare($sql . ' ORDER BY id DESC LIMIT 30', $args), ARRAY_A);
        $out = [];
        foreach (ec_listings_present($rows, $l) as $it) {
            if ($q !== '' && !ctype_digit(ltrim($q, '#')) && mb_stripos($it['title'] . ' ' . $it['city_name'] . ' ' . $it['district'], $q) === false) {
                continue;
            }
            $out[] = ['id' => (int) $it['id'], 'title' => $it['title'], 'status' => $it['status'], 'price' => ec_la_money((float) $it['price'], $it['currency']), 'place' => trim(($it['district'] ? $it['district'] . ', ' : '') . $it['city_name']), 'cover' => $it['cover']['small'] ?? null];
        }
        return $out;
    });
});
