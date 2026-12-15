<?php
/**
 * Tema 1.37: günlük kiralık online rezervasyon — ilan sayfası kutusu, misafir yorumları, arama alanları, panel sekmesi metinleri.
 * Mantık eklentide (adacasa-core includes/stays.php). Metin sırası: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'sy_tab' => ['Rezervasyonlar', 'Bookings', 'Бронирования', 'Buchungen', 'الحجوزات'],
        'sy_title' => ['Online rezervasyon', 'Book online', 'Онлайн-бронирование', 'Online buchen', 'احجز أونلاين'],
        'sy_badge' => ['Online rezervasyon', 'Book online', 'Онлайн-бронь', 'Online buchbar', 'حجز أونلاين'],
        'sy_checkin' => ['Giriş', 'Check-in', 'Заезд', 'Anreise', 'الوصول'],
        'sy_checkout' => ['Çıkış', 'Check-out', 'Выезд', 'Abreise', 'المغادرة'],
        'sy_guests' => ['Kişi', 'Guests', 'Гости', 'Gäste', 'الضيوف'],
        'sy_pick' => ['Tarihleri seçin, toplam fiyat hemen görünsün.', 'Pick your dates to see the total price.', 'Выберите даты, чтобы увидеть итоговую цену.', 'Wählen Sie Ihre Daten, um den Gesamtpreis zu sehen.', 'اختر التواريخ لرؤية السعر الإجمالي.'],
        'sy_cal_hint' => ['Müsaitlik takviminden giriş ve çıkış gününe dokunarak da seçebilirsiniz.', 'You can also tap the check-in and check-out days in the availability calendar.', 'Можно также нажать дни заезда и выезда в календаре.', 'Sie können An- und Abreisetag auch im Kalender antippen.', 'يمكنك أيضاً اختيار يومي الوصول والمغادرة من التقويم.'],
        'sy_calc' => ['Hesaplanıyor…', 'Calculating…', 'Считаем…', 'Wird berechnet…', 'جارٍ الحساب…'],
        'sy_nights' => ['%s gece', '%s nights', '%s ночей', '%s Nächte', '%s ليالٍ'],
        'sy_avg' => ['gecelik ort. %s', 'avg. %s / night', 'в среднем %s / ночь', 'Ø %s / Nacht', 'متوسط %s / ليلة'],
        'sy_nightly' => ['Konaklama', 'Accommodation', 'Проживание', 'Unterkunft', 'الإقامة'],
        'sy_discount' => ['Uzun konaklama indirimi', 'Long-stay discount', 'Скидка за длительное проживание', 'Rabatt für längere Aufenthalte', 'خصم الإقامة الطويلة'],
        'sy_cleaning' => ['Temizlik ücreti', 'Cleaning fee', 'Уборка', 'Reinigungsgebühr', 'رسوم التنظيف'],
        'sy_total' => ['Toplam', 'Total', 'Итого', 'Gesamt', 'المجموع'],
        'sy_deposit' => ['Onaydan sonra kapora', 'Deposit after approval', 'Предоплата после подтверждения', 'Anzahlung nach Bestätigung', 'العربون بعد الموافقة'],
        'sy_request' => ['Rezervasyon talebi gönder', 'Send booking request', 'Отправить заявку', 'Buchungsanfrage senden', 'إرسال طلب الحجز'],
        'sy_continue' => ['Devam et', 'Continue', 'Продолжить', 'Weiter', 'متابعة'],
        'sy_nopay' => ['Şimdi ödeme yok. Ev sahibi onaylarsa kapora bilgisi e-postanıza gelir; kalan tutar girişte ödenir.', 'No payment now. If the host approves, the deposit details come by email; the balance is paid on arrival.', 'Сейчас платить не нужно. Если хозяин подтвердит, реквизиты для предоплаты придут на почту; остаток — при заезде.', 'Jetzt keine Zahlung. Bestätigt der Gastgeber, kommen die Anzahlungsdaten per E-Mail; der Rest wird bei Ankunft bezahlt.', 'لا دفع الآن. إذا وافق المضيف تصلك بيانات العربون بالبريد؛ ويُدفع المتبقي عند الوصول.'],
        'sy_name' => ['Ad soyad', 'Full name', 'Имя и фамилия', 'Vor- und Nachname', 'الاسم الكامل'],
        'sy_email' => ['E-posta', 'Email', 'E-mail', 'E-Mail', 'البريد الإلكتروني'],
        'sy_phone' => ['Telefon (WhatsApp)', 'Phone (WhatsApp)', 'Телефон (WhatsApp)', 'Telefon (WhatsApp)', 'الهاتف (واتساب)'],
        'sy_msg' => ['Ev sahibine not (isteğe bağlı)', 'Note to the host (optional)', 'Комментарий хозяину (необязательно)', 'Nachricht an den Gastgeber (optional)', 'ملاحظة للمضيف (اختياري)'],
        'sy_consent' => ['Bilgilerimin rezervasyon için ev sahibiyle paylaşılmasını kabul ediyorum.', 'I agree that my details are shared with the host for this booking.', 'Я согласен(на) на передачу моих данных хозяину для бронирования.', 'Ich bin einverstanden, dass meine Daten für die Buchung an den Gastgeber gehen.', 'أوافق على مشاركة بياناتي مع المضيف لأجل الحجز.'],
        'sy_times' => ['Giriş %1$s · Çıkış %2$s', 'Check-in %1$s · Check-out %2$s', 'Заезд %1$s · Выезд %2$s', 'Check-in %1$s · Check-out %2$s', 'الوصول %1$s · المغادرة %2$s'],
        'sy_max' => ['En fazla %d kişi', 'Up to %d guests', 'До %d гостей', 'Bis %d Gäste', 'حتى %d ضيوف'],
        'sy_min' => ['En az %d gece', 'Minimum %d nights', 'Минимум %d ночей', 'Mindestens %d Nächte', 'الحد الأدنى %d ليالٍ'],
        'sy_policy' => ['İptal kuralı', 'Cancellation policy', 'Условия отмены', 'Stornobedingungen', 'سياسة الإلغاء'],
        'sy_rules' => ['Ev kuralları', 'House rules', 'Правила дома', 'Hausregeln', 'قواعد المنزل'],
        'sy_privacy' => ['Gizlilik metni', 'Privacy notice', 'Политика конфиденциальности', 'Datenschutzhinweis', 'إشعار الخصوصية'],
        'sy_track' => ['Talebimi takip et', 'Track my request', 'Отслеживать заявку', 'Anfrage verfolgen', 'تتبّع طلبي'],
        'sy_jump' => ['📅 Tarih seç, fiyatı gör', '📅 Pick dates, see price', '📅 Выбрать даты и цену', '📅 Daten wählen, Preis sehen', '📅 اختر التواريخ واعرف السعر'],
        'sy_seasons' => ['Sezon fiyatları', 'Seasonal prices', 'Сезонные цены', 'Saisonpreise', 'أسعار المواسم'],
        'sy_weekly' => ['7+ gece %%%d indirim', '%d%% off 7+ nights', 'Скидка %d%% от 7 ночей', '%d %% Rabatt ab 7 Nächten', 'خصم %d%% لـ 7 ليالٍ فأكثر'],
        'sy_monthly' => ['28+ gece %%%d indirim', '%d%% off 28+ nights', 'Скидка %d%% от 28 ночей', '%d %% Rabatt ab 28 Nächten', 'خصم %d%% لـ 28 ليلة فأكثر'],
        'sy_rv_title' => ['Misafir yorumları', 'Guest reviews', 'Отзывы гостей', 'Gästebewertungen', 'تقييمات الضيوف'],
        'sy_rv_verified' => ['Doğrulanmış konaklama', 'Verified stay', 'Подтверждённое проживание', 'Verifizierter Aufenthalt', 'إقامة موثقة'],
        'sy_rv_reply' => ['Ev sahibinin yanıtı', 'Host’s reply', 'Ответ хозяина', 'Antwort des Gastgebers', 'رد المضيف'],
        'sy_rv_count' => ['%d yorum', '%d reviews', '%d отзывов', '%d Bewertungen', '%d تقييمات'],
        'sy_rv_note' => ['Yalnız bu ilanda AdaCasa üzerinden rezervasyon yapıp konaklamış misafirler yorum yazabilir.', 'Only guests who booked and stayed via AdaCasa can review.', 'Отзыв могут оставить только гости, забронировавшие и проживавшие через AdaCasa.', 'Nur Gäste, die über AdaCasa gebucht und übernachtet haben, können bewerten.', 'يمكن فقط للضيوف الذين حجزوا وأقاموا عبر AdaCasa كتابة تقييم.'],
        'sy_s_dates' => ['Tarih ve kişi', 'Dates and guests', 'Даты и гости', 'Daten und Gäste', 'التواريخ والضيوف'],
        'sy_s_book' => ['Yalnız online rezervasyon', 'Bookable online only', 'Только с онлайн-бронью', 'Nur online buchbar', 'الحجز أونلاين فقط'],
        'sy_s_note' => ['Takvimi olan evlerde dolu olanlar gizlenir.', 'Homes with a calendar are hidden if booked.', 'Занятые объекты с календарём скрываются.', 'Belegte Unterkünfte mit Kalender werden ausgeblendet.', 'تُخفى المنازل المحجوزة التي لديها تقويم.'],
        'sy_up_title' => ['Günlük kiralığınıza doğrudan rezervasyon', 'Direct bookings for your holiday rental', 'Прямые бронирования для посуточного жилья', 'Direktbuchungen für Ihre Ferienunterkunft', 'حجوزات مباشرة لإيجارك اليومي'],
    ]);
});

/** Panel ekranı (stays.js) metinleri */
function ae_stay_panel_strings(): array
{
    $k = [
        'loading' => ['Yükleniyor…', 'Loading…', 'Загрузка…', 'Wird geladen…', 'جارٍ التحميل…'],
        'how' => ['Nasıl çalışır? Misafir tarih seçer, toplam fiyatı görür ve talep gönderir. Telegram’a ve e-postanıza kart gelir: ✅ Onayla dediğinizde tarihler takviminizde (ve iCal ile Airbnb/Booking’de) kapanır, misafire kapora ve ödeme bilginiz gider. Para size ulaşınca “Kapora ödendi” deyin. AdaCasa ödeme almaz ve şu an komisyon almaz.', 'How it works: the guest picks dates, sees the total and sends a request. You get a card on Telegram and by email: tap ✅ Approve and the dates close in your calendar (and on Airbnb/Booking via iCal); the guest receives your deposit and payment details. When the money arrives, tap “Deposit paid”. AdaCasa takes no payments and currently charges no commission.', 'Как это работает: гость выбирает даты, видит итог и отправляет заявку. Вам приходит карточка в Telegram и на почту: нажмите ✅ Подтвердить — даты закроются в календаре (и на Airbnb/Booking через iCal), гость получит реквизиты для предоплаты. Когда деньги придут, нажмите «Предоплата получена». AdaCasa не принимает платежи и сейчас не берёт комиссию.', 'So funktioniert es: Der Gast wählt Daten, sieht den Gesamtpreis und sendet eine Anfrage. Sie erhalten eine Karte per Telegram und E-Mail: Mit ✅ Bestätigen werden die Daten im Kalender (und per iCal bei Airbnb/Booking) geschlossen, der Gast erhält Ihre Anzahlungsdaten. Ist das Geld da, tippen Sie „Anzahlung erhalten“. AdaCasa nimmt keine Zahlungen an und berechnet derzeit keine Provision.', 'كيف يعمل: يختار الضيف التواريخ ويرى السعر ويرسل طلباً. تصلك بطاقة عبر تيليجرام والبريد: اضغط ✅ موافقة فتُغلق التواريخ في تقويمك (وفي Airbnb/Booking عبر iCal)، ويتلقى الضيف بيانات العربون. عند وصول المبلغ اضغط «تم استلام العربون». لا تستلم AdaCasa أي مدفوعات ولا تأخذ عمولة حالياً.'],
        'pending' => ['Yanıt bekleyen', 'Awaiting reply', 'Ждут ответа', 'Offen', 'بانتظار الرد'],
        'upcoming' => ['Yaklaşan', 'Upcoming', 'Предстоящие', 'Anstehend', 'القادمة'],
        'revenue' => ['Bu yıl (kesin)', 'This year (confirmed)', 'В этом году (подтв.)', 'Dieses Jahr (bestätigt)', 'هذا العام (مؤكد)'],
        'nights' => ['gece', 'nights', 'ночей', 'Nächte', 'ليالٍ'],
        'requests' => ['Talepler ve rezervasyonlar', 'Requests and bookings', 'Заявки и бронирования', 'Anfragen und Buchungen', 'الطلبات والحجوزات'],
        'listings' => ['Günlük kiralık ilanlarım', 'My holiday rentals', 'Мои посуточные объекты', 'Meine Ferienunterkünfte', 'إيجاراتي اليومية'],
        'reviews' => ['Misafir yorumları', 'Guest reviews', 'Отзывы гостей', 'Gästebewertungen', 'تقييمات الضيوف'],
        'none' => ['Henüz talep yok. İlanınızda online rezervasyonu açınca talepler burada görünür.', 'No requests yet. Once you switch on online booking for a listing, requests appear here.', 'Пока заявок нет. Включите онлайн-бронь в объявлении — заявки появятся здесь.', 'Noch keine Anfragen. Sobald Sie Online-Buchung aktivieren, erscheinen sie hier.', 'لا طلبات بعد. عند تفعيل الحجز أونلاين في إعلانك ستظهر الطلبات هنا.'],
        'no_listings' => ['Günlük kiralık ilanınız yok. Yeni ilan eklerken türü “Günlük kiralık” seçin.', 'You have no holiday rental listings. Choose “Holiday rental” when adding a listing.', 'Нет посуточных объявлений. При добавлении выберите «Посуточно».', 'Keine Ferienunterkünfte. Wählen Sie beim Inserieren „Ferienwohnung“.', 'ليس لديك إعلانات إيجار يومي. اختر «إيجار يومي» عند إضافة إعلان.'],
        'add_listing' => ['Günlük kiralık ilan ekle', 'Add a holiday rental', 'Добавить посуточный объект', 'Ferienunterkunft inserieren', 'أضف إيجاراً يومياً'],
        'st_pending' => ['Onay bekliyor', 'Awaiting approval', 'Ждёт подтверждения', 'Wartet', 'بانتظار الموافقة'],
        'st_approved' => ['Kapora bekleniyor', 'Deposit due', 'Ждём предоплату', 'Anzahlung offen', 'بانتظار العربون'],
        'st_confirmed' => ['Kesin', 'Confirmed', 'Подтверждено', 'Bestätigt', 'مؤكد'],
        'st_completed' => ['Tamamlandı', 'Completed', 'Завершено', 'Abgeschlossen', 'مكتمل'],
        'st_rejected' => ['Reddedildi', 'Declined', 'Отклонено', 'Abgelehnt', 'مرفوض'],
        'st_expired' => ['Süresi doldu', 'Expired', 'Истекло', 'Abgelaufen', 'منتهي'],
        'st_cancelled' => ['İptal', 'Cancelled', 'Отменено', 'Storniert', 'ملغى'],
        'approve' => ['✅ Onayla', '✅ Approve', '✅ Подтвердить', '✅ Bestätigen', '✅ موافقة'],
        'reject' => ['❌ Reddet', '❌ Decline', '❌ Отклонить', '❌ Ablehnen', '❌ رفض'],
        'paid' => ['💷 Kapora ödendi', '💷 Deposit paid', '💷 Предоплата получена', '💷 Anzahlung erhalten', '💷 تم استلام العربون'],
        'cancel' => ['✖ İptal et', '✖ Cancel', '✖ Отменить', '✖ Stornieren', '✖ إلغاء'],
        'guest_page' => ['Misafir sayfası', 'Guest page', 'Страница гостя', 'Gastseite', 'صفحة الضيف'],
        'reject_q' => ['Misafire kısa bir not yazmak ister misiniz? (boş bırakabilirsiniz)', 'Add a short note for the guest? (optional)', 'Короткий комментарий гостю? (необязательно)', 'Kurze Notiz an den Gast? (optional)', 'ملاحظة قصيرة للضيف؟ (اختياري)'],
        'cancel_q' => ['Rezervasyon iptal edilsin mi? Misafire haber verilir, tarihler açılır. Ödenen tutarın tamamını iade etmeniz gerekir.', 'Cancel this booking? The guest is informed and the dates reopen. You must refund everything paid.', 'Отменить бронирование? Гость будет уведомлён, даты освободятся. Нужно вернуть всю оплату.', 'Buchung stornieren? Der Gast wird informiert, die Daten werden frei. Sie müssen alles Gezahlte erstatten.', 'إلغاء الحجز؟ سيُبلغ الضيف وتُفتح التواريخ. يجب رد كل المبلغ المدفوع.'],
        'force_q' => ['Takvimde bu tarihlerde başka kayıt var. Takvim eskiyse yine de onaylayabilirsiniz. Onaylansın mı?', 'Your calendar already has an entry on these dates. If it is outdated you can approve anyway. Approve?', 'На эти даты в календаре уже есть запись. Если она устарела, можно подтвердить. Подтвердить?', 'Im Kalender gibt es an diesen Tagen schon einen Eintrag. Ist er veraltet, können Sie trotzdem bestätigen. Bestätigen?', 'يوجد حجز آخر في هذه التواريخ. إن كان قديماً يمكنك الموافقة. هل توافق؟'],
        'total' => ['Toplam', 'Total', 'Итого', 'Gesamt', 'المجموع'],
        'deposit' => ['Kapora', 'Deposit', 'Предоплата', 'Anzahlung', 'العربون'],
        'paid_l' => ['Ödenen', 'Paid', 'Оплачено', 'Bezahlt', 'المدفوع'],
        'refund' => ['İade', 'Refund', 'Возврат', 'Erstattung', 'الاسترداد'],
        'deadline' => ['Son ödeme', 'Pay by', 'Оплатить до', 'Zahlbar bis', 'الدفع قبل'],
        'overdue' => ['süresi geçti', 'overdue', 'просрочено', 'überfällig', 'متأخر'],
        'commission' => ['AdaCasa hizmet bedeli', 'AdaCasa service fee', 'Сбор AdaCasa', 'AdaCasa-Servicegebühr', 'رسوم خدمة AdaCasa'],
        'by_guest' => ['misafir iptal etti', 'cancelled by guest', 'отменил гость', 'vom Gast storniert', 'ألغاه الضيف'],
        'on' => ['Online rezervasyon açık', 'Online booking on', 'Онлайн-бронь включена', 'Online-Buchung an', 'الحجز أونلاين مفعّل'],
        'off' => ['Online rezervasyon kapalı', 'Online booking off', 'Онлайн-бронь выключена', 'Online-Buchung aus', 'الحجز أونلاين متوقف'],
        'enable' => ['Bu ilanda online rezervasyonu aç', 'Turn on online booking for this listing', 'Включить онлайн-бронь для объявления', 'Online-Buchung für dieses Inserat aktivieren', 'فعّل الحجز أونلاين لهذا الإعلان'],
        'price' => ['Gecelik fiyat (ilandan)', 'Nightly price (from listing)', 'Цена за ночь (из объявления)', 'Preis pro Nacht (aus dem Inserat)', 'السعر لليلة (من الإعلان)'],
        'min' => ['En az gece (ilandan)', 'Minimum nights (from listing)', 'Минимум ночей (из объявления)', 'Mindestnächte (aus dem Inserat)', 'الحد الأدنى من الليالي (من الإعلان)'],
        'edit_listing' => ['ilanda değiştir', 'edit in listing', 'изменить в объявлении', 'im Inserat ändern', 'عدّل في الإعلان'],
        'max_guests' => ['En fazla kişi', 'Max guests', 'Макс. гостей', 'Max. Gäste', 'أقصى عدد للضيوف'],
        'cleaning' => ['Temizlik ücreti (bir kez)', 'Cleaning fee (once)', 'Уборка (разово)', 'Reinigung (einmalig)', 'رسوم التنظيف (مرة واحدة)'],
        'weekly' => ['7+ gece indirimi %', '7+ nights discount %', 'Скидка от 7 ночей %', 'Rabatt ab 7 Nächten %', 'خصم 7+ ليالٍ %'],
        'monthly' => ['28+ gece indirimi %', '28+ nights discount %', 'Скидка от 28 ночей %', 'Rabatt ab 28 Nächten %', 'خصم 28+ ليلة %'],
        'seasons' => ['Sezon fiyatları (her yıl tekrarlanır)', 'Seasonal prices (repeat every year)', 'Сезонные цены (каждый год)', 'Saisonpreise (jedes Jahr)', 'أسعار المواسم (تتكرر سنوياً)'],
        's_from' => ['Başlangıç', 'From', 'С', 'Von', 'من'],
        's_to' => ['Bitiş', 'To', 'По', 'Bis', 'إلى'],
        's_price' => ['Gecelik', 'Per night', 'За ночь', 'Pro Nacht', 'لليلة'],
        's_min' => ['En az gece', 'Min. nights', 'Мин. ночей', 'Min. Nächte', 'أدنى ليالٍ'],
        's_add' => ['+ Sezon ekle', '+ Add season', '+ Добавить сезон', '+ Saison hinzufügen', '+ أضف موسماً'],
        'deposit_pct' => ['Kapora oranı % (0 = kapora yok)', 'Deposit % (0 = no deposit)', 'Предоплата % (0 = без неё)', 'Anzahlung % (0 = keine)', 'نسبة العربون % (0 = بدون)'],
        'pay_hours' => ['Kapora için süre (saat)', 'Time to pay deposit (hours)', 'Срок предоплаты (часы)', 'Frist für Anzahlung (Std.)', 'مهلة دفع العربون (ساعات)'],
        'pay_info' => ['Ödeme bilgisi (yalnız onaylanan misafire gösterilir): hesap sahibi, banka, IBAN', 'Payment details (shown only to approved guests): account holder, bank, IBAN', 'Реквизиты (видны только подтверждённым гостям): владелец, банк, IBAN', 'Zahlungsdaten (nur für bestätigte Gäste): Kontoinhaber, Bank, IBAN', 'بيانات الدفع (تظهر للضيف المقبول فقط): صاحب الحساب، البنك، IBAN'],
        'policy' => ['İptal kuralı', 'Cancellation policy', 'Условия отмены', 'Stornobedingungen', 'سياسة الإلغاء'],
        'pol_flexible' => ['Esnek', 'Flexible', 'Гибкие', 'Flexibel', 'مرنة'],
        'pol_moderate' => ['Orta', 'Moderate', 'Умеренные', 'Moderat', 'متوسطة'],
        'pol_strict' => ['Katı', 'Strict', 'Строгие', 'Streng', 'صارمة'],
        'checkin' => ['Giriş saati', 'Check-in time', 'Время заезда', 'Check-in-Zeit', 'وقت الوصول'],
        'checkout' => ['Çıkış saati', 'Check-out time', 'Время выезда', 'Check-out-Zeit', 'وقت المغادرة'],
        'rules' => ['Ev kuralları (misafire gösterilir)', 'House rules (shown to guests)', 'Правила дома (видны гостям)', 'Hausregeln (für Gäste sichtbar)', 'قواعد المنزل (تظهر للضيوف)'],
        'ical_in' => ['Airbnb / Booking.com takvim bağlantısı (iCal, her satıra bir)', 'Airbnb / Booking.com calendar link (iCal, one per line)', 'Ссылка календаря Airbnb / Booking.com (iCal, по одной в строке)', 'Airbnb-/Booking.com-Kalenderlink (iCal, einer pro Zeile)', 'رابط تقويم Airbnb / Booking.com (iCal، رابط في كل سطر)'],
        'ical_in_h' => ['Airbnb: Takvim → Kullanılabilirlik → Takvimleri bağla → Takvimi dışa aktar. Booking.com: Fiyatlar ve Müsaitlik → Takvimi senkronize et. Dolu günler saatte bir buraya gelir.', 'Airbnb: Calendar → Availability → Connect calendars → Export calendar. Booking.com: Rates & Availability → Sync calendars. Booked days are pulled every hour.', 'Airbnb: Календарь → Доступность → Подключить календари → Экспорт. Booking.com: Цены и наличие → Синхронизация календаря. Занятые дни подтягиваются раз в час.', 'Airbnb: Kalender → Verfügbarkeit → Kalender verbinden → Exportieren. Booking.com: Preise & Verfügbarkeit → Kalender synchronisieren. Belegte Tage kommen stündlich.', 'Airbnb: التقويم ← التوفر ← ربط التقويمات ← تصدير. Booking.com: الأسعار والتوفر ← مزامنة التقويم. تُسحب الأيام المحجوزة كل ساعة.'],
        'ical_out' => ['AdaCasa takvim bağlantınız (Airbnb ve Booking.com’a “takvim içe aktar” olarak yapıştırın)', 'Your AdaCasa calendar link (paste into Airbnb and Booking.com as “import calendar”)', 'Ваша ссылка календаря AdaCasa (вставьте в Airbnb и Booking.com как «импорт календаря»)', 'Ihr AdaCasa-Kalenderlink (in Airbnb und Booking.com als „Kalender importieren“ einfügen)', 'رابط تقويم AdaCasa (الصقه في Airbnb وBooking.com كـ«استيراد تقويم»)'],
        'ical_at' => ['Son eşitleme', 'Last sync', 'Последняя синхронизация', 'Letzter Abgleich', 'آخر مزامنة'],
        'copy' => ['Kopyala', 'Copy', 'Копировать', 'Kopieren', 'نسخ'],
        'copied' => ['Kopyalandı', 'Copied', 'Скопировано', 'Kopiert', 'تم النسخ'],
        'save' => ['Kaydet', 'Save', 'Сохранить', 'Speichern', 'حفظ'],
        'saved' => ['Kaydedildi', 'Saved', 'Сохранено', 'Gespeichert', 'تم الحفظ'],
        'settings' => ['Rezervasyon ayarları', 'Booking settings', 'Настройки бронирования', 'Buchungseinstellungen', 'إعدادات الحجز'],
        'view' => ['İlanı gör', 'View listing', 'Открыть объявление', 'Inserat ansehen', 'عرض الإعلان'],
        'reply' => ['Yanıtınız (ilanda yorumun altında görünür)', 'Your reply (shown under the review)', 'Ваш ответ (под отзывом)', 'Ihre Antwort (unter der Bewertung)', 'ردك (يظهر تحت التقييم)'],
        'rv_pending' => ['yönetici onayı bekliyor', 'awaiting moderation', 'на модерации', 'wird geprüft', 'قيد المراجعة'],
        'rv_rejected' => ['yayınlanmadı', 'not published', 'не опубликован', 'nicht veröffentlicht', 'لم يُنشر'],
        'no_reviews' => ['Henüz yorum yok. Konaklama bitince misafire yorum bağlantısı kendiliğinden gider.', 'No reviews yet. Guests get a review link automatically after checkout.', 'Отзывов пока нет. После выезда гость автоматически получит ссылку.', 'Noch keine Bewertungen. Gäste erhalten nach dem Check-out automatisch einen Link.', 'لا تقييمات بعد. يتلقى الضيف رابط التقييم تلقائياً بعد المغادرة.'],
        'err' => ['Bir hata oluştu', 'Something went wrong', 'Произошла ошибка', 'Etwas ist schiefgelaufen', 'حدث خطأ'],
        'stay_n' => ['%s gece · %s kişi', '%s nights · %s guests', '%s ночей · %s гостей', '%s Nächte · %s Gäste', '%s ليالٍ · %s ضيوف'],
        'pm_hint' => ['Bu evler Mülk Yönetimi’nde de görünür: misafir çıkınca temizlik işi kendiliğinden açılır.', 'These homes also appear in Property Management: a cleaning job opens automatically after check-out.', 'Эти объекты видны и в «Управлении»: после выезда автоматически создаётся задача уборки.', 'Diese Unterkünfte erscheinen auch in der Verwaltung: Nach dem Check-out entsteht automatisch ein Reinigungsauftrag.', 'تظهر هذه المنازل أيضاً في إدارة العقارات: تُفتح مهمة تنظيف تلقائياً بعد المغادرة.'],
    ];
    $lang = function_exists('ec_lang') ? ec_lang() : 'tr';
    $i = array_search($lang, ['tr', 'en', 'ru', 'de', 'ar'], true);
    return array_map(fn($r) => $r[$i === false ? 1 : $i] ?? $r[1], $k);
}

/** İlan sayfası: rezervasyon kutusu (yalnız online rezervasyona açık günlük ilanda) */
function ae_stay_box(array $a): string
{
    if (empty($a['bookable']) || !function_exists('ec_stay_cfg')) {
        return '';
    }
    $lang = ec_lang();
    $cfg = ec_stay_cfg((int) $a['id']);
    $today = wp_date('Y-m-d');
    $g = fn(string $k) => isset($_GET[$k]) && is_string($_GET[$k]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET[$k]) && $_GET[$k] >= $today ? $_GET[$k] : '';
    $in = $g('giris');
    $out = $g('cikis');
    $guests = max(1, min((int) ($_GET['kisi'] ?? 2), $cfg['max_guests'] ?: 16));
    $min = max(1, (int) ($a['min_nights'] ?? 1));
    $opts = '';
    for ($i = 1; $i <= ($cfg['max_guests'] ?: 12); $i++) {
        $opts .= '<option' . ($i === $guests ? ' selected' : '') . '>' . $i . '</option>';
    }
    $facts = [ae_t('sy_min', $min), ae_t('sy_times', $cfg['checkin_time'], $cfg['checkout_time'])];
    if ($cfg['max_guests']) {
        $facts[] = ae_t('sy_max', $cfg['max_guests']);
    }
    if ($cfg['weekly_pct']) {
        $facts[] = ae_t('sy_weekly', $cfg['weekly_pct']);
    }
    if ($cfg['monthly_pct']) {
        $facts[] = ae_t('sy_monthly', $cfg['monthly_pct']);
    }
    $data = ['id' => (int) $a['id'], 'lang' => $lang, 'min' => $min, 'today' => $today, 'api' => home_url('/api/v1/'),
        't' => ['calc' => ae_t('sy_calc'), 'nights' => ae_t('sy_nights', '%s'), 'avg' => ae_t('sy_avg', '%s'), 'nightly' => ae_t('sy_nightly'), 'discount' => ae_t('sy_discount'), 'cleaning' => ae_t('sy_cleaning'), 'total' => ae_t('sy_total'), 'deposit' => ae_t('sy_deposit'), 'pick' => ae_t('sy_pick'), 'err' => ae_t('lead_err'), 'consent' => ae_t('sy_consent'), 'track' => ae_t('sy_track')]];
    wp_enqueue_style('ae-stay', get_theme_file_uri('assets/css/stay.css'), ['ae-main'], AE_VER);
    wp_enqueue_script('ae-stay', get_theme_file_uri('assets/js/stay.js'), [], AE_VER, ['in_footer' => true, 'strategy' => 'defer']);
    ob_start(); ?>
    <section class="stbox" id="rezervasyon" aria-labelledby="st-h">
      <script type="application/json" id="st-data"><?php echo wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
      <h2 id="st-h">📅 <?php ae_e('sy_title'); ?></h2>
      <form class="stform" novalidate>
        <div class="stdates">
          <label><?php ae_e('sy_checkin'); ?><input type="date" name="in" min="<?php echo esc_attr($today); ?>" value="<?php echo esc_attr($in); ?>" required></label>
          <label><?php ae_e('sy_checkout'); ?><input type="date" name="out" min="<?php echo esc_attr($today); ?>" value="<?php echo esc_attr($out); ?>" required></label>
          <label><?php ae_e('sy_guests'); ?><select name="guests"><?php echo $opts; // phpcs:ignore ?></select></label>
        </div>
        <div class="stquote" aria-live="polite"><p class="sub"><?php ae_e('sy_pick'); ?></p></div>
        <div class="stmore" hidden>
          <label><?php ae_e('sy_name'); ?> *<input name="name" autocomplete="name" required></label>
          <label><?php ae_e('sy_email'); ?> *<input name="email" type="email" autocomplete="email" required></label>
          <label><?php ae_e('sy_phone'); ?> *<input name="phone" type="tel" autocomplete="tel" required></label>
          <label><?php ae_e('sy_msg'); ?><textarea name="message" rows="2"></textarea></label>
          <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
          <label class="chk sub"><input type="checkbox" name="consent" value="1" required> <?php ae_e('sy_consent'); ?> <a href="<?php echo esc_url(ec_url_legal('privacy')); ?>" target="_blank"><?php ae_e('sy_privacy'); ?></a></label>
          <?php echo ae_turnstile(); ?>
        </div>
        <p class="formmsg" role="status"></p>
        <button class="btn wide" type="submit" data-step="1" data-send="<?php echo esc_attr(ae_t('sy_request')); ?>" disabled><?php ae_e('sy_continue'); ?></button>
        <p class="sub stnopay">🔒 <?php ae_e('sy_nopay'); ?></p>
      </form>
      <ul class="stfacts sub"><?php foreach ($facts as $f) : ?><li><?php echo esc_html($f); ?></li><?php endforeach; ?></ul>
      <details class="stpol sub"><summary><?php ae_e('sy_policy'); ?>: <?php echo esc_html(ae_stay_policy_name($cfg['policy'])); ?></summary><p><?php echo esc_html(ec_stay_gt('pol_' . $cfg['policy'], $lang)); ?></p>
        <?php if (trim($cfg['rules']) !== '') : ?><p><b><?php ae_e('sy_rules'); ?>:</b><br><?php echo nl2br(esc_html(trim($cfg['rules']))); ?></p><?php endif; ?>
      </details>
    </section>
    <?php
    return (string) ob_get_clean();
}

function ae_stay_policy_name(string $p): string
{
    $t = ae_stay_panel_strings();
    return $t['pol_' . $p] ?? $p;
}

/** İlan sayfası: doğrulanmış misafir yorumları */
function ae_stay_reviews_html(int $listing_id): string
{
    if (!function_exists('ec_stay_reviews_listing')) {
        return '';
    }
    $r = ec_stay_reviews_listing($listing_id);
    if (!$r['count']) {
        return '';
    }
    $lang = ec_lang();
    $stars = fn(int $n) => '<span class="ststars" aria-label="' . $n . '/5">' . str_repeat('★', $n) . '<span class="off">' . str_repeat('★', 5 - $n) . '</span></span>';
    $h = '<section class="panel strv" id="yorumlar"><h2>⭐ ' . esc_html(ae_t('sy_rv_title')) . ' <span class="sub">' . esc_html(number_format((float) $r['avg'], 1, $lang === 'en' ? '.' : ',', '') . ' / 5 · ' . ae_t('sy_rv_count', $r['count'])) . '</span></h2><ul>';
    foreach ($r['items'] as $it) {
        $h .= '<li><div class="strvh">' . $stars($it['rating']) . ' <b>' . esc_html($it['name']) . '</b> <span class="sub">· ' . esc_html(ec_rent_period_name($it['month'], $lang)) . ' · ✔ ' . esc_html(ae_t('sy_rv_verified')) . '</span></div>'
            . ($it['text'] !== '' ? '<p' . ($it['lang'] !== $lang ? ' lang="' . esc_attr($it['lang']) . '"' : '') . '>' . esc_html($it['text']) . '</p>' : '')
            . ($it['reply'] !== '' ? '<p class="strvr"><b>' . esc_html(ae_t('sy_rv_reply')) . ':</b> ' . esc_html($it['reply']) . '</p>' : '') . '</li>';
    }
    return $h . '</ul><p class="sub">' . esc_html(ae_t('sy_rv_note')) . '</p></section>';
}

// Rezervasyonlu ilan sayfasında stil başta yüklensin (kutu sayfanın ortasında basıldığı için aksi hâlde altta yüklenirdi).
add_action('wp_enqueue_scripts', function (): void {
    $a = $GLOBALS['ec_current_listing'] ?? null;
    if (is_array($a) && !empty($a['bookable']) && function_exists('ec_page') && ec_page() === 'listing') {
        wp_enqueue_style('ae-stay', get_theme_file_uri('assets/css/stay.css'), ['ae-main'], AE_VER);
    }
}, 20);
