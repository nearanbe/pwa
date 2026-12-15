<?php
/**
 * Günlük kiralık rezervasyon (1.49): misafir tarafı — 5 dil metinleri, e-postalar, misafir sayfası (/?ec_stay=ID&t=jeton)
 * ve ev sahibinin e-postadaki onay/ret sayfası (/?ec_stay_do=ID&a=ap|rj&k=imza; işlem düğmeyle, POST ile yapılır).
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Misafir metinleri. Sıra: tr, en, ru, de, ar */
function ec_stay_strings(): array
{
    static $s = null;
    if ($s !== null) {
        return $s;
    }
    $s = [
        // Hatalar / teklif
        'q_dates' => ['Giriş ve çıkış tarihini seçin.', 'Please choose check-in and check-out dates.', 'Выберите даты заезда и выезда.', 'Bitte wählen Sie An- und Abreisedatum.', 'يرجى اختيار تاريخ الوصول والمغادرة.'],
        'q_past' => ['Geçmiş bir tarih seçilemez.', 'Past dates cannot be booked.', 'Нельзя выбрать прошедшую дату.', 'Vergangene Daten sind nicht buchbar.', 'لا يمكن حجز تواريخ ماضية.'],
        'q_too_far' => ['Bu kadar ileri bir tarih için henüz talep alınmıyor.', 'Requests are not yet accepted that far ahead.', 'На такие далёкие даты заявки пока не принимаются.', 'So weit im Voraus werden noch keine Anfragen angenommen.', 'لا تُقبل الطلبات لهذا التاريخ البعيد بعد.'],
        'q_too_long' => ['En fazla %d gece seçilebilir.', 'You can book at most %d nights.', 'Максимум %d ночей.', 'Höchstens %d Nächte möglich.', 'الحد الأقصى %d ليلة.'],
        'q_min_nights' => ['Bu tarihlerde en az %d gece konaklama gerekiyor.', 'A minimum stay of %d nights applies for these dates.', 'Минимальный срок проживания на эти даты — %d ночей.', 'Für diese Daten gilt ein Mindestaufenthalt von %d Nächten.', 'الحد الأدنى للإقامة في هذه التواريخ %d ليالٍ.'],
        'q_guests' => ['Bu ev en fazla %d kişi için uygun.', 'This home sleeps at most %d guests.', 'Объект рассчитан максимум на %d гостей.', 'Diese Unterkunft ist für höchstens %d Gäste.', 'يتسع هذا المنزل لـ %d ضيوف كحد أقصى.'],
        'q_busy' => ['Seçtiğiniz tarihlerin bir kısmı dolu. Lütfen başka tarih deneyin.', 'Some of your dates are already booked. Please try other dates.', 'Часть выбранных дат занята. Попробуйте другие даты.', 'Ein Teil Ihrer Daten ist bereits belegt. Bitte andere Daten wählen.', 'بعض التواريخ التي اخترتها محجوزة. يرجى تجربة تواريخ أخرى.'],
        'err_fields' => ['Lütfen adınızı, e-posta adresinizi ve telefonunuzu yazın, onay kutusunu işaretleyin.', 'Please enter your name, email and phone, and tick the consent box.', 'Укажите имя, e-mail и телефон и отметьте согласие.', 'Bitte Name, E-Mail und Telefon angeben und die Einwilligung ankreuzen.', 'يرجى إدخال الاسم والبريد الإلكتروني والهاتف ووضع علامة الموافقة.'],
        'err_captcha' => ['Doğrulama başarısız, lütfen tekrar deneyin.', 'Verification failed, please try again.', 'Проверка не пройдена, попробуйте ещё раз.', 'Überprüfung fehlgeschlagen, bitte erneut versuchen.', 'فشل التحقق، يرجى المحاولة مرة أخرى.'],
        'err_many' => ['Çok fazla istek gönderildi, lütfen biraz sonra deneyin.', 'Too many requests, please try again later.', 'Слишком много запросов, попробуйте позже.', 'Zu viele Anfragen, bitte später erneut versuchen.', 'طلبات كثيرة جداً، يرجى المحاولة لاحقاً.'],
        'err_dup' => ['Bu tarihler için talebiniz zaten alındı. E-postanızı kontrol edin.', 'We already have your request for these dates. Please check your email.', 'Ваша заявка на эти даты уже получена. Проверьте почту.', 'Ihre Anfrage für diese Daten liegt bereits vor. Bitte E-Mail prüfen.', 'لقد استلمنا طلبك لهذه التواريخ بالفعل. يرجى مراجعة بريدك.'],
        'sent_ok' => ['Talebiniz gönderildi (kod %s). Ev sahibi onaylayınca e-postanıza bilgi gelecek; şimdi ödeme yapmanız gerekmez.', 'Your request has been sent (code %s). You will get an email when the host confirms; no payment is needed now.', 'Заявка отправлена (код %s). Когда хозяин подтвердит, придёт письмо; платить сейчас не нужно.', 'Ihre Anfrage wurde gesendet (Code %s). Sie erhalten eine E-Mail, sobald der Gastgeber bestätigt; jetzt ist keine Zahlung nötig.', 'تم إرسال طلبك (الرمز %s). ستصلك رسالة عند موافقة المضيف؛ لا حاجة للدفع الآن.'],
        // Durumlar
        'st_pending' => ['Ev sahibinin onayı bekleniyor', 'Waiting for the host to confirm', 'Ожидает подтверждения хозяина', 'Wartet auf Bestätigung des Gastgebers', 'بانتظار موافقة المضيف'],
        'st_approved' => ['Onaylandı — kapora bekleniyor', 'Approved — deposit due', 'Одобрено — ожидается предоплата', 'Bestätigt — Anzahlung fällig', 'تمت الموافقة — بانتظار العربون'],
        'st_confirmed' => ['Rezervasyonunuz kesinleşti', 'Your booking is confirmed', 'Бронирование подтверждено', 'Ihre Buchung ist bestätigt', 'تم تأكيد حجزك'],
        'st_completed' => ['Konaklama tamamlandı', 'Stay completed', 'Проживание завершено', 'Aufenthalt abgeschlossen', 'اكتملت الإقامة'],
        'st_rejected' => ['Ev sahibi bu tarihleri kabul edemedi', 'The host could not accept these dates', 'Хозяин не смог принять эти даты', 'Der Gastgeber konnte diese Daten nicht annehmen', 'لم يتمكن المضيف من قبول هذه التواريخ'],
        'st_expired' => ['Talep zaman aşımına uğradı', 'The request expired', 'Срок заявки истёк', 'Die Anfrage ist abgelaufen', 'انتهت صلاحية الطلب'],
        'st_cancelled' => ['İptal edildi', 'Cancelled', 'Отменено', 'Storniert', 'أُلغي'],
        // Etiketler
        'l_code' => ['Rezervasyon kodu', 'Booking code', 'Код бронирования', 'Buchungscode', 'رمز الحجز'],
        'l_dates' => ['Tarihler', 'Dates', 'Даты', 'Daten', 'التواريخ'],
        'l_nights' => ['%d gece', '%d nights', '%d ночей', '%d Nächte', '%d ليالٍ'],
        'l_guests' => ['%d kişi', '%d guests', '%d гостей', '%d Gäste', '%d ضيوف'],
        'l_nightly' => ['Konaklama', 'Accommodation', 'Проживание', 'Unterkunft', 'الإقامة'],
        'l_discount' => ['İndirim', 'Discount', 'Скидка', 'Rabatt', 'خصم'],
        'l_cleaning' => ['Temizlik ücreti', 'Cleaning fee', 'Уборка', 'Reinigungsgebühr', 'رسوم التنظيف'],
        'l_total' => ['Toplam', 'Total', 'Итого', 'Gesamt', 'المجموع'],
        'l_deposit' => ['Kapora', 'Deposit', 'Предоплата', 'Anzahlung', 'العربون'],
        'l_rest' => ['Kalan (girişte ev sahibine)', 'Balance (paid to the host on arrival)', 'Остаток (хозяину при заезде)', 'Restbetrag (bei Ankunft an den Gastgeber)', 'المتبقي (يُدفع للمضيف عند الوصول)'],
        'l_paid' => ['Ödenen', 'Paid', 'Оплачено', 'Bezahlt', 'المدفوع'],
        'l_refund' => ['İade', 'Refund', 'Возврат', 'Erstattung', 'المبلغ المسترد'],
        'l_deadline' => ['Son ödeme zamanı', 'Pay by', 'Оплатить до', 'Zahlbar bis', 'الدفع قبل'],
        'l_payinfo' => ['Ödeme bilgisi (ev sahibinin hesabı)', 'Payment details (host’s account)', 'Реквизиты (счёт хозяина)', 'Zahlungsdaten (Konto des Gastgebers)', 'بيانات الدفع (حساب المضيف)'],
        'l_payref' => ['Açıklamaya yazın: %s', 'Use this reference: %s', 'Укажите в назначении: %s', 'Verwendungszweck: %s', 'اكتب هذا المرجع: %s'],
        'l_checkin' => ['Giriş saati', 'Check-in', 'Заезд', 'Check-in', 'تسجيل الوصول'],
        'l_checkout' => ['Çıkış saati', 'Check-out', 'Выезд', 'Check-out', 'تسجيل المغادرة'],
        'l_rules' => ['Ev kuralları', 'House rules', 'Правила дома', 'Hausregeln', 'قواعد المنزل'],
        'l_host' => ['Ev sahibi', 'Host', 'Хозяин', 'Gastgeber', 'المضيف'],
        'l_policy' => ['İptal kuralı', 'Cancellation policy', 'Условия отмены', 'Stornobedingungen', 'سياسة الإلغاء'],
        'l_address' => ['Konum', 'Location', 'Местоположение', 'Lage', 'الموقع'],
        'l_map' => ['Haritada aç', 'Open in maps', 'Открыть на карте', 'In Karten öffnen', 'افتح في الخرائط'],
        'l_listing' => ['İlanı görüntüle', 'View the listing', 'Открыть объявление', 'Inserat ansehen', 'عرض الإعلان'],
        'l_more' => ['Diğer günlük kiralıklar', 'Other holiday rentals', 'Другие посуточные объекты', 'Weitere Ferienunterkünfte', 'إيجارات يومية أخرى'],
        'l_note' => ['Ev sahibinin notu', 'Note from the host', 'Комментарий хозяина', 'Notiz des Gastgebers', 'ملاحظة المضيف'],
        'pol_flexible' => ['Esnek: girişten 1 gün öncesine kadar ödediğinizin tamamı iade edilir.', 'Flexible: full refund of what you paid up to 1 day before check-in.', 'Гибкие: полный возврат оплаченного до 1 дня до заезда.', 'Flexibel: volle Erstattung des Gezahlten bis 1 Tag vor Anreise.', 'مرنة: استرداد كامل المدفوع حتى يوم واحد قبل الوصول.'],
        'pol_moderate' => ['Orta: girişten 5 gün öncesine kadar tam iade; 1–4 gün kala %50 iade; giriş günü iade yok.', 'Moderate: full refund up to 5 days before check-in; 50% refund 1–4 days before; no refund on the day.', 'Умеренные: полный возврат за 5+ дней до заезда; 50% за 1–4 дня; в день заезда без возврата.', 'Moderat: volle Erstattung bis 5 Tage vor Anreise; 50 % bei 1–4 Tagen; am Anreisetag keine Erstattung.', 'متوسطة: استرداد كامل حتى 5 أيام قبل الوصول؛ 50% قبل 1–4 أيام؛ لا استرداد في يوم الوصول.'],
        'pol_strict' => ['Katı: girişten 14 gün öncesine kadar %50 iade; sonrasında iade yok.', 'Strict: 50% refund up to 14 days before check-in; no refund after that.', 'Строгие: 50% возврата за 14+ дней до заезда; позже без возврата.', 'Streng: 50 % Erstattung bis 14 Tage vor Anreise; danach keine Erstattung.', 'صارمة: استرداد 50% حتى 14 يوماً قبل الوصول؛ بعد ذلك لا استرداد.'],
        // Sayfa düğmeleri
        'b_paid' => ['Kaporayı gönderdim', 'I have sent the deposit', 'Я отправил(а) предоплату', 'Anzahlung überwiesen', 'لقد أرسلت العربون'],
        'b_cancel' => ['Rezervasyonu iptal et', 'Cancel booking', 'Отменить бронирование', 'Buchung stornieren', 'إلغاء الحجز'],
        'b_cancel_req' => ['Talebi geri çek', 'Withdraw request', 'Отозвать заявку', 'Anfrage zurückziehen', 'سحب الطلب'],
        'cancel_q' => ['Emin misiniz? İptal kuralına göre iade: %s', 'Are you sure? Refund under the cancellation policy: %s', 'Вы уверены? Возврат по условиям отмены: %s', 'Sind Sie sicher? Erstattung laut Stornobedingungen: %s', 'هل أنت متأكد؟ المبلغ المسترد وفق سياسة الإلغاء: %s'],
        'g_cancelled' => ['Rezervasyon iptal edildi. Ev sahibine haber verildi.', 'The booking has been cancelled. The host has been informed.', 'Бронирование отменено. Хозяин уведомлён.', 'Die Buchung wurde storniert. Der Gastgeber wurde informiert.', 'تم إلغاء الحجز وإبلاغ المضيف.'],
        'g_paid_sent' => ['Teşekkürler, ev sahibine haber verdik. Para hesabına geçince rezervasyonunuz kesinleşecek.', 'Thank you, we told the host. Your booking is confirmed once the money arrives.', 'Спасибо, мы сообщили хозяину. Бронь подтвердится, когда деньги поступят.', 'Danke, wir haben den Gastgeber informiert. Die Buchung wird bestätigt, sobald das Geld eingeht.', 'شكراً، أبلغنا المضيف. سيتم تأكيد الحجز عند وصول المبلغ.'],
        'rv_title' => ['Konaklamanız nasıldı?', 'How was your stay?', 'Как прошло ваше проживание?', 'Wie war Ihr Aufenthalt?', 'كيف كانت إقامتك؟'],
        'rv_text' => ['Kısaca anlatın (isteğe bağlı)', 'Tell others in a few words (optional)', 'Пара слов для других гостей (необязательно)', 'Ein paar Worte für andere Gäste (optional)', 'اكتب بضع كلمات للآخرين (اختياري)'],
        'rv_send' => ['Yorumu gönder', 'Send review', 'Отправить отзыв', 'Bewertung senden', 'إرسال التقييم'],
        'rv_note' => ['Yorumunuz kontrol edildikten sonra ilan sayfasında yalnız adınız ve soyadınızın baş harfiyle “Doğrulanmış konaklama” olarak yayınlanır.', 'After a quick check your review appears on the listing as a “Verified stay”, showing only your first name and last initial.', 'После проверки отзыв появится как «Подтверждённое проживание» — только имя и первая буква фамилии.', 'Nach einer kurzen Prüfung erscheint Ihre Bewertung als „Verifizierter Aufenthalt“ – nur mit Vornamen und Initiale.', 'بعد مراجعة سريعة يظهر تقييمك كـ«إقامة موثقة» باسمك الأول والحرف الأول من اسم العائلة فقط.'],
        'rv_thanks' => ['Teşekkürler! Yorumunuz kontrol edildikten sonra yayınlanacak.', 'Thank you! Your review will be published after a quick check.', 'Спасибо! Отзыв будет опубликован после проверки.', 'Danke! Ihre Bewertung wird nach kurzer Prüfung veröffentlicht.', 'شكراً! سيُنشر تقييمك بعد المراجعة.'],
        'rv_not_yet' => ['Yorum, konaklama bittikten sonra yazılabilir.', 'You can review after your stay.', 'Отзыв можно оставить после проживания.', 'Bewertungen sind nach dem Aufenthalt möglich.', 'يمكنك التقييم بعد انتهاء الإقامة.'],
        'rv_closed' => ['Bu konaklama için yorum süresi doldu.', 'The review period for this stay has ended.', 'Срок для отзыва истёк.', 'Die Bewertungsfrist ist abgelaufen.', 'انتهت مدة التقييم لهذه الإقامة.'],
        'rv_pick' => ['Lütfen 1–5 arası bir puan seçin.', 'Please choose a rating from 1 to 5.', 'Выберите оценку от 1 до 5.', 'Bitte 1–5 Sterne wählen.', 'يرجى اختيار تقييم من 1 إلى 5.'],
        'rv_done' => ['Bu konaklama için yorumunuz zaten alındı. Teşekkürler!', 'We already have your review for this stay. Thank you!', 'Ваш отзыв уже получен. Спасибо!', 'Ihre Bewertung liegt bereits vor. Danke!', 'استلمنا تقييمك لهذه الإقامة بالفعل. شكراً!'],
        'pg_title' => ['Rezervasyonunuz', 'Your booking', 'Ваше бронирование', 'Ihre Buchung', 'حجزك'],
        'pg_private' => ['Bu sayfa size özeldir; bağlantıyı başkasıyla paylaşmayın.', 'This page is private to you; do not share the link.', 'Эта страница только для вас; не делитесь ссылкой.', 'Diese Seite ist nur für Sie; Link nicht teilen.', 'هذه الصفحة خاصة بك؛ لا تشارك الرابط.'],
        'pg_nopay' => ['AdaCasa ödeme almaz; kapora doğrudan ev sahibinin hesabına gönderilir. Para istenen başka bir hesap ya da bağlantı gelirse dikkate almayın ve bize bildirin.', 'AdaCasa does not take payments; the deposit goes straight to the host’s account. Ignore any other account or payment link and let us know.', 'AdaCasa не принимает платежи; предоплата переводится прямо хозяину. Игнорируйте любые другие счета или ссылки и сообщите нам.', 'AdaCasa nimmt keine Zahlungen an; die Anzahlung geht direkt an den Gastgeber. Ignorieren Sie andere Konten oder Zahlungslinks und informieren Sie uns.', 'لا تستلم AdaCasa أي مدفوعات؛ يُرسل العربون مباشرة إلى حساب المضيف. تجاهل أي حساب أو رابط دفع آخر وأبلغنا.'],
        // E-posta konuları
        'm_received_s' => ['Rezervasyon talebiniz alındı (%s)', 'We received your booking request (%s)', 'Заявка на бронирование получена (%s)', 'Ihre Buchungsanfrage ist eingegangen (%s)', 'استلمنا طلب الحجز (%s)'],
        'm_approved_s' => ['Ev sahibi onayladı — kapora bilgisi (%s)', 'The host approved — deposit details (%s)', 'Хозяин подтвердил — реквизиты для предоплаты (%s)', 'Der Gastgeber hat zugestimmt — Anzahlung (%s)', 'وافق المضيف — بيانات العربون (%s)'],
        'm_confirmed_s' => ['Rezervasyonunuz kesinleşti (%s)', 'Your booking is confirmed (%s)', 'Бронирование подтверждено (%s)', 'Ihre Buchung ist bestätigt (%s)', 'تم تأكيد حجزك (%s)'],
        'm_rejected_s' => ['Rezervasyon talebiniz hakkında (%s)', 'About your booking request (%s)', 'О вашей заявке (%s)', 'Zu Ihrer Buchungsanfrage (%s)', 'بخصوص طلب الحجز (%s)'],
        'm_expired_s' => ['Rezervasyon talebiniz yanıtlanmadı (%s)', 'Your booking request was not answered (%s)', 'Ваша заявка осталась без ответа (%s)', 'Ihre Anfrage wurde nicht beantwortet (%s)', 'لم يتم الرد على طلب الحجز (%s)'],
        'm_cancel_guest_s' => ['Rezervasyon iptal edildi (%s)', 'Booking cancelled (%s)', 'Бронирование отменено (%s)', 'Buchung storniert (%s)', 'تم إلغاء الحجز (%s)'],
        'm_cancel_owner_s' => ['Ev sahibi rezervasyonu iptal etti (%s)', 'The host cancelled your booking (%s)', 'Хозяин отменил бронирование (%s)', 'Der Gastgeber hat storniert (%s)', 'ألغى المضيف الحجز (%s)'],
        'm_pay_reminder_s' => ['Kapora hatırlatması (%s)', 'Deposit reminder (%s)', 'Напоминание о предоплате (%s)', 'Erinnerung: Anzahlung (%s)', 'تذكير بالعربون (%s)'],
        'm_pre_arrival_s' => ['Yarın görüşmek üzere — giriş bilgileri (%s)', 'See you tomorrow — check-in details (%s)', 'До встречи завтра — информация о заезде (%s)', 'Bis morgen — Check-in-Infos (%s)', 'نراك غداً — تفاصيل الوصول (%s)'],
        'm_review_s' => ['Konaklamanız nasıldı? (%s)', 'How was your stay? (%s)', 'Как прошло проживание? (%s)', 'Wie war Ihr Aufenthalt? (%s)', 'كيف كانت إقامتك؟ (%s)'],
        // E-posta gövdeleri
        'm_hello' => ['Merhaba %s,', 'Hello %s,', 'Здравствуйте, %s!', 'Hallo %s,', 'مرحباً %s،'],
        'm_received' => ['Talebinizi ev sahibine ilettik. Ev sahibi genellikle birkaç saat içinde yanıtlar; en geç %d saat içinde size haber vereceğiz. Şu an ödeme yapmanız gerekmez.', 'We have passed your request to the host. Hosts usually reply within a few hours; we will update you within %d hours at the latest. No payment is needed now.', 'Мы передали заявку хозяину. Обычно ответ приходит в течение нескольких часов; не позднее чем через %d часов мы сообщим вам. Платить сейчас не нужно.', 'Wir haben Ihre Anfrage an den Gastgeber weitergeleitet. Meist kommt die Antwort in wenigen Stunden; spätestens in %d Stunden melden wir uns. Jetzt ist keine Zahlung nötig.', 'أرسلنا طلبك إلى المضيف. عادةً يرد خلال ساعات قليلة؛ وسنبلغك خلال %d ساعة كحد أقصى. لا حاجة للدفع الآن.'],
        'm_approved' => ['Güzel haber: ev sahibi talebinizi onayladı ve tarihler sizin için ayrıldı. Rezervasyonun kesinleşmesi için %1$s kaporayı %2$s tarihine kadar aşağıdaki hesaba gönderin. Kalan tutar girişte ev sahibine ödenir.', 'Good news: the host approved your request and the dates are held for you. To confirm, please send the %1$s deposit to the account below by %2$s. The balance is paid to the host on arrival.', 'Хорошие новости: хозяин подтвердил заявку, даты закреплены за вами. Чтобы подтвердить бронь, переведите предоплату %1$s на счёт ниже до %2$s. Остаток оплачивается хозяину при заезде.', 'Gute Nachricht: Der Gastgeber hat zugestimmt, die Daten sind für Sie reserviert. Bitte überweisen Sie die Anzahlung von %1$s bis %2$s auf das unten stehende Konto. Der Rest wird bei Ankunft bezahlt.', 'خبر جيد: وافق المضيف على طلبك وتم حجز التواريخ لك. لتأكيد الحجز أرسل العربون %1$s إلى الحساب أدناه قبل %2$s. يُدفع المتبقي للمضيف عند الوصول.'],
        'm_approved_btn' => ['Ödemeyi yaptıktan sonra sayfanızdaki “Kaporayı gönderdim” düğmesine basın:', 'After paying, press “I have sent the deposit” on your page:', 'После оплаты нажмите «Я отправил(а) предоплату» на вашей странице:', 'Nach der Zahlung klicken Sie auf Ihrer Seite auf „Anzahlung überwiesen“:', 'بعد الدفع اضغط «لقد أرسلت العربون» في صفحتك:'],
        'm_confirmed' => ['Rezervasyonunuz kesinleşti. Girişten bir gün önce adres ve giriş bilgilerini göndereceğiz. İyi tatiller!', 'Your booking is confirmed. We will send the address and check-in details one day before arrival. Enjoy your holiday!', 'Бронирование подтверждено. За день до заезда пришлём адрес и информацию о заселении. Хорошего отдыха!', 'Ihre Buchung ist bestätigt. Einen Tag vor Anreise senden wir Adresse und Check-in-Infos. Schönen Urlaub!', 'تم تأكيد حجزك. سنرسل العنوان وتفاصيل الوصول قبل يوم من وصولك. عطلة سعيدة!'],
        'm_rejected' => ['Ne yazık ki ev sahibi bu tarihler için talebinizi kabul edemedi. Sizden hiçbir ödeme alınmadı. Aynı bölgede başka günlük kiralıklara göz atabilirsiniz:', 'Unfortunately the host could not accept your request for these dates. Nothing has been charged. You can browse other holiday rentals in the area:', 'К сожалению, хозяин не смог принять заявку на эти даты. Никаких оплат не было. Посмотрите другие варианты рядом:', 'Leider konnte der Gastgeber Ihre Anfrage für diese Daten nicht annehmen. Es wurde nichts berechnet. Weitere Ferienunterkünfte in der Gegend:', 'للأسف لم يتمكن المضيف من قبول طلبك لهذه التواريخ. لم يُخصم أي مبلغ. يمكنك تصفح إيجارات يومية أخرى في المنطقة:'],
        'm_expired' => ['Ev sahibi talebinize zamanında yanıt vermedi, bu yüzden talep kapandı. Sizden hiçbir ödeme alınmadı. Başka günlük kiralıklara göz atabilirsiniz:', 'The host did not reply in time, so the request has closed. Nothing has been charged. You can browse other holiday rentals:', 'Хозяин не ответил вовремя, заявка закрыта. Никаких оплат не было. Посмотрите другие варианты:', 'Der Gastgeber hat nicht rechtzeitig geantwortet, die Anfrage ist geschlossen. Es wurde nichts berechnet. Weitere Ferienunterkünfte:', 'لم يرد المضيف في الوقت المناسب فأُغلق الطلب. لم يُخصم أي مبلغ. تصفح إيجارات يومية أخرى:'],
        'm_cancel_guest' => ['Rezervasyonunuzu iptal ettiniz; ev sahibine haber verdik ve tarihler yeniden açıldı.', 'You cancelled your booking; we informed the host and the dates are open again.', 'Вы отменили бронирование; мы сообщили хозяину, даты снова свободны.', 'Sie haben storniert; der Gastgeber ist informiert und die Daten sind wieder frei.', 'لقد ألغيت الحجز؛ أبلغنا المضيف وأصبحت التواريخ متاحة مجدداً.'],
        'm_refund' => ['İptal kuralına göre size %s iade edilmesi gerekiyor. İadeyi ev sahibi yapar; sorun olursa bu e-postayı yanıtlayın.', 'Under the cancellation policy you are owed a refund of %s. The host makes the refund; reply to this email if there is a problem.', 'По условиям отмены вам положен возврат %s. Возврат делает хозяин; если возникнут проблемы, ответьте на это письмо.', 'Laut Stornobedingungen erhalten Sie %s zurück. Die Erstattung erfolgt durch den Gastgeber; antworten Sie bei Problemen auf diese E-Mail.', 'وفق سياسة الإلغاء يحق لك استرداد %s. يقوم المضيف بالاسترداد؛ رد على هذه الرسالة إن واجهت مشكلة.'],
        'm_cancel_owner' => ['Üzgünüz, ev sahibi rezervasyonunuzu iptal etmek zorunda kaldı.', 'We are sorry, the host had to cancel your booking.', 'К сожалению, хозяину пришлось отменить бронирование.', 'Es tut uns leid, der Gastgeber musste Ihre Buchung stornieren.', 'نأسف، اضطر المضيف إلى إلغاء حجزك.'],
        'm_cancel_owner_refund' => ['Ödediğiniz %s tutarın tamamı size iade edilmelidir. İade ev sahibi tarafından yapılır; birkaç gün içinde ulaşmazsa bu e-postayı yanıtlayın, takip edelim.', 'The full %s you paid must be refunded to you. The host makes the refund; if it has not arrived within a few days, reply to this email and we will follow up.', 'Вся оплаченная сумма %s должна быть возвращена. Возврат делает хозяин; если он не придёт в течение нескольких дней, ответьте на это письмо.', 'Die gezahlten %s müssen vollständig erstattet werden. Die Erstattung erfolgt durch den Gastgeber; falls sie in einigen Tagen nicht eingeht, antworten Sie auf diese E-Mail.', 'يجب رد كامل المبلغ المدفوع %s إليك. يقوم المضيف بالرد؛ إن لم يصل خلال أيام قليلة رد على هذه الرسالة لنتابع.'],
        'm_pay_reminder' => ['Kısa bir hatırlatma: rezervasyonunuzun kesinleşmesi için %1$s kapora %2$s tarihine kadar ev sahibinin hesabına gönderilmeli. Ödemeyi yaptıysanız sayfanızdan bildirin.', 'A quick reminder: to confirm your booking the %1$s deposit should reach the host by %2$s. If you have already paid, let us know on your page.', 'Напоминаем: для подтверждения брони предоплату %1$s нужно перевести хозяину до %2$s. Если уже оплатили — отметьте это на странице.', 'Kurze Erinnerung: Für die Bestätigung sollte die Anzahlung von %1$s bis %2$s beim Gastgeber eingehen. Falls bereits bezahlt, bitte auf Ihrer Seite melden.', 'تذكير: لتأكيد الحجز يجب أن يصل العربون %1$s إلى المضيف قبل %2$s. إن كنت قد دفعت فأبلغنا من صفحتك.'],
        'm_pre_arrival' => ['Yarın girişiniz var. Aşağıda giriş saati, konum ve ev sahibinin iletişim bilgisi bulunuyor. Yolda bir değişiklik olursa ev sahibine WhatsApp’tan haber verin.', 'Your check-in is tomorrow. Below are the check-in time, location and the host’s contact. If your plans change on the way, message the host on WhatsApp.', 'Завтра заезд. Ниже время заселения, местоположение и контакты хозяина. Если планы изменятся, напишите хозяину в WhatsApp.', 'Morgen ist Ihre Anreise. Unten finden Sie Check-in-Zeit, Lage und Kontakt des Gastgebers. Bei Änderungen schreiben Sie ihm per WhatsApp.', 'موعد وصولك غداً. أدناه وقت تسجيل الوصول والموقع وبيانات المضيف. إن تغيرت خططك راسل المضيف عبر واتساب.'],
        'm_review' => ['Konaklamanız bitti, umarız keyifliydi. 1 dakikanızı ayırıp puan verirseniz sonraki misafirlere çok yardımcı olur:', 'Your stay has ended — we hope you enjoyed it. A one-minute rating helps future guests a lot:', 'Проживание завершилось — надеемся, вам понравилось. Оценка за минуту очень поможет будущим гостям:', 'Ihr Aufenthalt ist vorbei — wir hoffen, er hat Ihnen gefallen. Eine kurze Bewertung hilft künftigen Gästen sehr:', 'انتهت إقامتك ونأمل أنها كانت ممتعة. تقييم لمدة دقيقة يساعد الضيوف القادمين كثيراً:'],
        'm_page' => ['Rezervasyon sayfanız:', 'Your booking page:', 'Страница бронирования:', 'Ihre Buchungsseite:', 'صفحة حجزك:'],
        'm_sign' => ['AdaCasa · Kuzey Kıbrıs emlak ve günlük kiralık', 'AdaCasa · North Cyprus property and holiday rentals', 'AdaCasa · Недвижимость и посуточная аренда на Северном Кипре', 'AdaCasa · Immobilien und Ferienunterkünfte in Nordzypern', 'AdaCasa · عقارات وإيجارات يومية في شمال قبرص'],
    ];
    return $s;
}

function ec_stay_gt(string $key, string $lang, ...$a): string
{
    $row = ec_stay_strings()[$key] ?? null;
    if (!$row) {
        return $key;
    }
    $i = array_search($lang, ['tr', 'en', 'ru', 'de', 'ar'], true);
    $txt = $row[$i === false ? 1 : $i] ?? $row[1];
    return $a ? vsprintf($txt, $a) : $txt;
}

function ec_stay_quote_error(array $q, string $lang): string
{
    return match ($q['error'] ?? '') {
        'past' => ec_stay_gt('q_past', $lang),
        'too_far' => ec_stay_gt('q_too_far', $lang),
        'too_long' => ec_stay_gt('q_too_long', $lang, (int) ($q['max'] ?? 90)),
        'min_nights' => ec_stay_gt('q_min_nights', $lang, (int) ($q['min_nights'] ?? 1)),
        'guests' => ec_stay_gt('q_guests', $lang, (int) ($q['max_guests'] ?? 1)),
        'busy' => ec_stay_gt('q_busy', $lang),
        default => ec_stay_gt('q_dates', $lang),
    };
}

function ec_stay_fmt_d(string $d, string $lang): string
{
    return wp_date('d.m.Y', strtotime($d . ' 12:00:00'));
}

/** Özet satırları (e-posta ve sayfa ortak) */
function ec_stay_summary_lines(array $s, bool $money = true): array
{
    $L = $s['lang'];
    $m = fn($v) => ec_stay_money((float) $v, $s['currency']);
    $out = [
        ec_stay_gt('l_code', $L) . ': ' . $s['ref'],
        '🏠 ' . ec_stay_listing_title($s, $L),
        '📅 ' . ec_stay_fmt_d($s['check_in'], $L) . ' → ' . ec_stay_fmt_d($s['check_out'], $L) . ' · ' . ec_stay_gt('l_nights', $L, (int) $s['nights']) . ' · ' . ec_stay_gt('l_guests', $L, (int) $s['guests']),
    ];
    if ($money) {
        $out[] = ec_stay_gt('l_nightly', $L) . ': ' . $m($s['nightly_total']);
        if ((float) $s['discount'] > 0) {
            $out[] = ec_stay_gt('l_discount', $L) . ': −' . $m($s['discount']);
        }
        if ((float) $s['cleaning'] > 0) {
            $out[] = ec_stay_gt('l_cleaning', $L) . ': ' . $m($s['cleaning']);
        }
        $out[] = ec_stay_gt('l_total', $L) . ': ' . $m($s['total']);
        if ((float) $s['deposit'] > 0) {
            $out[] = ec_stay_gt('l_deposit', $L) . ': ' . $m($s['deposit']) . ' · ' . ec_stay_gt('l_rest', $L) . ': ' . $m((float) $s['total'] - (float) $s['deposit']);
        }
    }
    return $out;
}

function ec_stay_host_lines(array $s): array
{
    $L = $s['lang'];
    $a = ec_agent((int) $s['agent_id']);
    $out = [];
    if ($a) {
        $tel = $a['whatsapp'] ?: $a['phone'];
        $out[] = ec_stay_gt('l_host', $L) . ': ' . $a['name'] . ($tel ? ' · ' . $tel : '') . (($w = preg_replace('/\D/', '', (string) $tel)) ? ' · https://wa.me/' . $w : '');
    }
    return $out;
}

/** Misafire e-posta */
function ec_stay_mail_guest(array $s, string $kind): void
{
    if (empty($s['guest_email']) || preg_match('/@example\.(com|org|net)$/i', (string) $s['guest_email'])) {
        return;
    }
    $L = $s['lang'];
    $cfg = ec_stay_cfg((int) $s['listing_id']);
    $m = fn($v) => ec_stay_money((float) $v, $s['currency']);
    $lines = [ec_stay_gt('m_hello', $L, trim(explode(' ', $s['guest_name'])[0] ?? '')), ''];
    $deadline = fn() => wp_date('d.m.Y H:i', ec_stay_pay_deadline($s));
    $searchUrl = ec_url_section('daily', $L, (ec_listing_row((int) $s['listing_id'])['city'] ?? null) ?: null);
    switch ($kind) {
        case 'received':
            $lines[] = ec_stay_gt('m_received', $L, (int) ec_stay_settings()['expire_hours']);
            break;
        case 'approved':
            $lines[] = ec_stay_gt('m_approved', $L, $m($s['deposit']), $deadline());
            $lines[] = '';
            $lines[] = ec_stay_gt('l_payinfo', $L) . ':';
            $lines[] = trim($cfg['pay_info']);
            $lines[] = ec_stay_gt('l_payref', $L, $s['ref']);
            $lines[] = '';
            $lines[] = ec_stay_gt('pg_nopay', $L);
            $lines[] = '';
            $lines[] = ec_stay_gt('m_approved_btn', $L);
            break;
        case 'confirmed':
            $lines[] = ec_stay_gt('m_confirmed', $L);
            break;
        case 'rejected':
            $lines[] = ec_stay_gt('m_rejected', $L);
            $lines[] = $searchUrl;
            if ($s['note']) {
                $lines[] = '';
                $lines[] = ec_stay_gt('l_note', $L) . ': ' . $s['note'];
            }
            break;
        case 'expired':
            $lines[] = ec_stay_gt('m_expired', $L);
            $lines[] = $searchUrl;
            break;
        case 'cancel_guest':
            $lines[] = ec_stay_gt('m_cancel_guest', $L);
            if ((float) $s['refund'] > 0) {
                $lines[] = ec_stay_gt('m_refund', $L, $m($s['refund']));
            }
            break;
        case 'cancel_owner':
            $lines[] = ec_stay_gt('m_cancel_owner', $L);
            if ((float) $s['paid'] > 0) {
                $lines[] = ec_stay_gt('m_cancel_owner_refund', $L, $m($s['paid']));
            }
            $lines[] = '';
            $lines[] = ec_stay_gt('l_more', $L) . ': ' . $searchUrl;
            break;
        case 'pay_reminder':
            $lines[] = ec_stay_gt('m_pay_reminder', $L, $m($s['deposit']), $deadline());
            $lines[] = '';
            $lines[] = ec_stay_gt('l_payinfo', $L) . ':';
            $lines[] = trim($cfg['pay_info']);
            $lines[] = ec_stay_gt('l_payref', $L, $s['ref']);
            break;
        case 'pre_arrival':
            $lines[] = ec_stay_gt('m_pre_arrival', $L);
            $lines[] = '';
            $lines[] = ec_stay_gt('l_checkin', $L) . ': ' . $cfg['checkin_time'] . ' · ' . ec_stay_gt('l_checkout', $L) . ': ' . $cfg['checkout_time'];
            $row = ec_listing_row((int) $s['listing_id']);
            if ($row) {
                $lines[] = ec_stay_gt('l_address', $L) . ': ' . trim(($row['district'] ? $row['district'] . ', ' : '') . ec_city_name($row['city'], $L));
                if ($row['lat'] !== null && $row['lng'] !== null) {
                    $lines[] = ec_stay_gt('l_map', $L) . ': https://www.google.com/maps?q=' . rawurlencode($row['lat'] . ',' . $row['lng']);
                }
            }
            array_push($lines, ...ec_stay_host_lines($s));
            if (trim($cfg['rules']) !== '') {
                $lines[] = '';
                $lines[] = ec_stay_gt('l_rules', $L) . ':';
                $lines[] = trim($cfg['rules']);
            }
            break;
        case 'review':
            $lines[] = ec_stay_gt('m_review', $L);
            $lines[] = ec_stay_guest_url($s) . '#yorum';
            break;
    }
    if (!in_array($kind, ['review'], true)) {
        $lines[] = '';
        array_push($lines, ...ec_stay_summary_lines($s, !in_array($kind, ['rejected', 'expired'], true)));
        if (in_array($kind, ['approved', 'confirmed'], true)) {
            $lines[] = ec_stay_gt('l_policy', $L) . ': ' . ec_stay_gt('pol_' . $s['policy'], $L);
            array_push($lines, ...ec_stay_host_lines($s));
        }
        if (!in_array($kind, ['rejected', 'expired'], true)) {
            $lines[] = '';
            $lines[] = ec_stay_gt('m_page', $L) . ' ' . ec_stay_guest_url($s);
        }
    }
    $lines[] = '';
    $lines[] = '—';
    $lines[] = ec_stay_gt('m_sign', $L) . ' · ' . home_url('/');
    $headers = [];
    $a = ec_agent((int) $s['agent_id']);
    if ($a && !empty($a['email']) && in_array($kind, ['approved', 'confirmed', 'pre_arrival', 'pay_reminder', 'cancel_owner', 'cancel_guest'], true) && !preg_match('/@example\./i', (string) $a['email'])) {
        $headers[] = 'Reply-To: ' . str_replace(['<', '>', "\n", "\r", ','], '', $a['name']) . ' <' . $a['email'] . '>';
    }
    wp_mail($s['guest_email'], 'AdaCasa: ' . ec_stay_gt('m_' . $kind . '_s', $L, $s['ref']), implode("\n", $lines), $headers);
}

/* ================= Misafir sayfası ve ev sahibi onay sayfası ================= */

add_action('template_redirect', function () {
    if (isset($_GET['ec_stay'], $_GET['t'])) {
        $s = ec_stay_row((int) $_GET['ec_stay']);
        if (!$s || !is_string($_GET['t']) || !hash_equals($s['token'], (string) $_GET['t'])) {
            status_header(404);
            ec_stay_page_shell('AdaCasa', '<p>404</p>', 'en');
            exit;
        }
        ec_stay_guest_page($s);
        exit;
    }
    if (isset($_GET['ec_stay_do'], $_GET['a'], $_GET['k'])) {
        ec_stay_owner_action_page();
        exit;
    }
}, 0);

function ec_stay_page_shell(string $title, string $body, string $lang): void
{
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
    $logo = function_exists('get_theme_file_uri') ? get_theme_file_uri('assets/img/logo.svg') : '';
    echo '<!doctype html><html lang="' . esc_attr($lang) . '" dir="' . ($lang === 'ar' ? 'rtl' : 'ltr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . esc_html($title) . '</title><style>'
        . ':root{--ink:#0f2a3a;--mut:#5b6b75;--bg:#f5f7f8;--card:#fff;--line:#e3e8eb;--acc:#0e7c86;--ok:#16794a;--warn:#a15c00;--bad:#b42318}'
        . '@media(prefers-color-scheme:dark){:root{--ink:#e8eef1;--mut:#9fb0ba;--bg:#0e171d;--card:#16232b;--line:#26363f;--acc:#3fb6c0;--ok:#4cc38a;--warn:#f0a64a;--bad:#f2786a}}'
        . '*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.55 system-ui,-apple-system,Segoe UI,Roboto,sans-serif}main{max-width:640px;margin:0 auto;padding:16px}'
        . 'header{display:flex;align-items:center;gap:10px;padding:14px 16px;max-width:640px;margin:0 auto}header a{color:var(--ink);text-decoration:none;font-weight:700;font-size:20px}'
        . '.card{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:18px;margin:0 0 14px}h1{font-size:22px;margin:0 0 6px}h2{font-size:17px;margin:0 0 10px}'
        . '.st{display:inline-block;padding:4px 10px;border-radius:99px;font-size:14px;font-weight:600;background:#e6f4f5;color:var(--acc)}.st.ok{background:#e3f4ea;color:var(--ok)}.st.warn{background:#fdf0dd;color:var(--warn)}.st.bad{background:#fde8e6;color:var(--bad)}'
        . 'table{width:100%;border-collapse:collapse}td{padding:6px 0;border-bottom:1px solid var(--line);vertical-align:top}td:last-child{text-align:end;font-variant-numeric:tabular-nums}tr.tot td{font-weight:700;border-bottom:0}'
        . '.mut{color:var(--mut);font-size:14px}pre{white-space:pre-wrap;font:inherit;background:var(--bg);border:1px solid var(--line);border-radius:10px;padding:12px;margin:8px 0}'
        . 'button,.btn{display:inline-block;border:0;border-radius:10px;padding:12px 16px;font:inherit;font-weight:600;cursor:pointer;background:var(--acc);color:#fff;text-decoration:none;min-height:44px}button.sec{background:transparent;color:var(--bad);border:1px solid var(--line)}'
        . 'textarea{width:100%;min-height:90px;border:1px solid var(--line);border-radius:10px;padding:10px;font:inherit;background:var(--card);color:var(--ink)}'
        . '.stars{display:flex;gap:6px;flex-direction:row-reverse;justify-content:flex-end}.stars input{position:absolute;opacity:0}.stars label{font-size:34px;line-height:1;color:#c9d2d7;cursor:pointer}.stars input:checked~label,.stars label:hover,.stars label:hover~label{color:#f5a524}'
        . '.msg{margin-top:10px;font-weight:600}.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}a{color:var(--acc)}'
        . '</style></head><body><header><a href="' . esc_url(home_url('/' . $lang . '/')) . '">AdaCasa</a></header><main>' . $body . '</main></body></html>';
}

function ec_stay_guest_page(array $s): void
{
    $L = $s['lang'];
    if (isset($_GET['dil']) && in_array($_GET['dil'], EC_LANGS, true)) {
        $L = $s['lang'] = (string) $_GET['dil'];
    }
    $cfg = ec_stay_cfg((int) $s['listing_id']);
    $m = fn($v) => esc_html(ec_stay_money((float) $v, $s['currency']));
    $stCls = ['pending' => '', 'approved' => 'warn', 'confirmed' => 'ok', 'completed' => 'ok', 'rejected' => 'bad', 'expired' => 'bad', 'cancelled' => 'bad'][$s['status']] ?? '';
    $h = '<div class="card"><p class="mut">' . esc_html(ec_stay_gt('l_code', $L) . ': ' . $s['ref']) . '</p><h1>' . esc_html(ec_stay_listing_title($s, $L)) . '</h1>'
        . '<p><span class="st ' . $stCls . '">' . esc_html(ec_stay_gt('st_' . $s['status'], $L)) . '</span></p>'
        . '<p>📅 ' . esc_html(ec_stay_fmt_d($s['check_in'], $L) . ' → ' . ec_stay_fmt_d($s['check_out'], $L)) . ' · ' . esc_html(ec_stay_gt('l_nights', $L, (int) $s['nights']) . ' · ' . ec_stay_gt('l_guests', $L, (int) $s['guests'])) . '</p>'
        . '<p><a href="' . esc_url(ec_stay_listing_url($s, $L)) . '">' . esc_html(ec_stay_gt('l_listing', $L)) . ' →</a></p></div>';
    // Fiyat
    $h .= '<div class="card"><table><tr><td>' . esc_html(ec_stay_gt('l_nightly', $L)) . '</td><td>' . $m($s['nightly_total']) . '</td></tr>'
        . ((float) $s['discount'] > 0 ? '<tr><td>' . esc_html(ec_stay_gt('l_discount', $L)) . '</td><td>−' . $m($s['discount']) . '</td></tr>' : '')
        . ((float) $s['cleaning'] > 0 ? '<tr><td>' . esc_html(ec_stay_gt('l_cleaning', $L)) . '</td><td>' . $m($s['cleaning']) . '</td></tr>' : '')
        . '<tr class="tot"><td>' . esc_html(ec_stay_gt('l_total', $L)) . '</td><td>' . $m($s['total']) . '</td></tr>'
        . ((float) $s['deposit'] > 0 ? '<tr><td>' . esc_html(ec_stay_gt('l_deposit', $L)) . '</td><td>' . $m($s['deposit']) . '</td></tr><tr><td>' . esc_html(ec_stay_gt('l_rest', $L)) . '</td><td>' . $m((float) $s['total'] - (float) $s['deposit']) . '</td></tr>' : '')
        . ((float) $s['paid'] > 0 ? '<tr><td>' . esc_html(ec_stay_gt('l_paid', $L)) . '</td><td>' . $m($s['paid']) . '</td></tr>' : '')
        . ($s['refund'] !== null && (float) $s['refund'] > 0 ? '<tr><td>' . esc_html(ec_stay_gt('l_refund', $L)) . '</td><td>' . $m($s['refund']) . '</td></tr>' : '')
        . '</table><p class="mut">' . esc_html(ec_stay_gt('l_policy', $L) . ': ' . ec_stay_gt('pol_' . $s['policy'], $L)) . '</p></div>';
    // Kapora
    if ($s['status'] === 'approved') {
        $h .= '<div class="card"><h2>💷 ' . esc_html(ec_stay_gt('l_deposit', $L)) . ': ' . $m($s['deposit']) . '</h2><p>' . esc_html(ec_stay_gt('l_deadline', $L) . ': ' . wp_date('d.m.Y H:i', ec_stay_pay_deadline($s))) . '</p>'
            . '<p class="mut">' . esc_html(ec_stay_gt('l_payinfo', $L)) . '</p><pre>' . esc_html(trim($cfg['pay_info'])) . '</pre><p><b>' . esc_html(ec_stay_gt('l_payref', $L, $s['ref'])) . '</b></p>'
            . '<p class="mut">' . esc_html(ec_stay_gt('pg_nopay', $L)) . '</p>'
            . (ec_stay_has_flag($s, 'gp') ? '<p class="msg">✔ ' . esc_html(ec_stay_gt('g_paid_sent', $L)) . '</p>' : '<button data-act="paid">' . esc_html(ec_stay_gt('b_paid', $L)) . '</button>') . '</div>';
    }
    // Giriş bilgisi ve ev sahibi
    if (in_array($s['status'], ['approved', 'confirmed', 'completed'], true)) {
        $host = implode('<br>', array_map('esc_html', ec_stay_host_lines($s)));
        $h .= '<div class="card"><p>' . esc_html(ec_stay_gt('l_checkin', $L) . ': ' . $cfg['checkin_time'] . ' · ' . ec_stay_gt('l_checkout', $L) . ': ' . $cfg['checkout_time']) . '</p>'
            . ($host ? '<p>' . make_clickable($host) . '</p>' : '')
            . (trim($cfg['rules']) !== '' ? '<h2>' . esc_html(ec_stay_gt('l_rules', $L)) . '</h2><pre>' . esc_html(trim($cfg['rules'])) . '</pre>' : '') . '</div>';
    }
    if ($s['status'] === 'rejected' && $s['note']) {
        $h .= '<div class="card"><p class="mut">' . esc_html(ec_stay_gt('l_note', $L)) . '</p><p>' . esc_html($s['note']) . '</p></div>';
    }
    // İptal
    if (in_array($s['status'], EC_STAY_OPEN, true) && $s['check_in'] >= ec_stay_today()) {
        $ref = ec_stay_money(ec_stay_refund_amount($s, 'guest'), $s['currency']);
        $h .= '<div class="card"><button class="sec" data-act="cancel" data-q="' . esc_attr(ec_stay_gt('cancel_q', $L, $ref)) . '">' . esc_html(ec_stay_gt($s['status'] === 'pending' ? 'b_cancel_req' : 'b_cancel', $L)) . '</button></div>';
    }
    // Yorum
    if (in_array($s['status'], ['completed', 'confirmed'], true) && $s['check_out'] <= ec_stay_today()) {
        global $wpdb;
        $done = $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('stay_reviews') . ' WHERE stay_id = %d', $s['id']));
        $h .= '<div class="card" id="yorum"><h2>' . esc_html(ec_stay_gt('rv_title', $L)) . '</h2>';
        if ($done) {
            $h .= '<p>' . esc_html(ec_stay_gt('rv_done', $L)) . '</p>';
        } else {
            $stars = '';
            for ($i = 5; $i >= 1; $i--) {
                $stars .= '<input type="radio" name="rating" id="r' . $i . '" value="' . $i . '"><label for="r' . $i . '" aria-label="' . $i . '">★</label>';
            }
            $h .= '<form id="rvf"><div class="stars" role="radiogroup">' . $stars . '</div><p><textarea name="text" maxlength="2000" placeholder="' . esc_attr(ec_stay_gt('rv_text', $L)) . '"></textarea></p><button>' . esc_html(ec_stay_gt('rv_send', $L)) . '</button><p class="mut">' . esc_html(ec_stay_gt('rv_note', $L)) . '</p></form>';
        }
        $h .= '</div>';
    }
    $h .= '<div class="msg" id="msg" role="status"></div><p class="mut">' . esc_html(ec_stay_gt('pg_private', $L)) . '</p>';
    $api = esc_url_raw(rest_url(EC_NS . '/stays/' . (int) $s['id'] . '/guest'));
    $h .= '<script>(function(){var api=' . wp_json_encode($api) . ',t=' . wp_json_encode($s['token']) . ',msg=document.getElementById("msg");'
        . 'function go(d,b){if(b)b.disabled=true;d.t=t;fetch(api,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(d)}).then(function(r){return r.json().then(function(j){if(!r.ok)throw j;return j;});}).then(function(j){msg.textContent="✔ "+j.message;setTimeout(function(){location.reload();},1800);}).catch(function(j){msg.textContent=(j&&j.message)||"Error";if(b)b.disabled=false;});}'
        . 'document.querySelectorAll("[data-act]").forEach(function(b){b.addEventListener("click",function(){if(b.dataset.q&&!confirm(b.dataset.q))return;go({action:b.dataset.act},b);});});'
        . 'var f=document.getElementById("rvf");if(f)f.addEventListener("submit",function(e){e.preventDefault();var r=f.querySelector("[name=rating]:checked");go({action:"review",rating:r?+r.value:0,text:f.text.value},f.querySelector("button"));});})();</script>';
    ec_stay_page_shell(ec_stay_gt('pg_title', $L) . ' · ' . $s['ref'], $h, $L);
}

/** Ev sahibinin e-postadaki bağlantısı: önce özet + düğme (bağlantı tarayıcıları kendiliğinden onaylamasın), POST'ta işlem */
function ec_stay_owner_action_page(): void
{
    $s = ec_stay_row((int) $_GET['ec_stay_do']);
    $act = in_array($_GET['a'], ['ap', 'rj'], true) ? (string) $_GET['a'] : '';
    if (!$s || !$act || !is_string($_GET['k']) || !hash_equals(ec_stay_owner_sig($s, $act), (string) $_GET['k'])) {
        status_header(404);
        ec_stay_page_shell('AdaCasa', '<div class="card"><p>Bağlantı geçersiz.</p></div>', 'tr');
        return;
    }
    $out = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $res = $act === 'ap' ? ec_stay_approve($s, !empty($_POST['force'])) : ec_stay_reject($s, (string) wp_unslash($_POST['note'] ?? ''));
        if (is_wp_error($res)) {
            $out = '<p class="msg" style="color:var(--bad)">' . esc_html($res->get_error_message()) . '</p>';
            if ($res->get_error_code() === 'ec_conflict') {
                $out .= '<form method="post"><input type="hidden" name="force" value="1"><button>Yine de onayla (takvim eski)</button></form>';
            }
        } else {
            $s = $res;
            $out = '<p class="msg" style="color:var(--ok)">' . ($act === 'ap' ? '✅ Onaylandı. Tarihler takviminizde kapandı' . ((float) $s['deposit'] > 0 ? '; misafire kapora ve ödeme bilgisi gönderildi. Para size ulaşınca panelden ya da Telegram\'dan “Kapora ödendi” deyin.' : ' ve misafire kesin onay gitti.') : '❌ Reddedildi; misafire nazikçe haber verildi.') . '</p>';
        }
    }
    [$card] = ec_stay_owner_card($s, $act === 'ap' ? 'Rezervasyon talebini onayla' : 'Rezervasyon talebini reddet');
    $body = '<div class="card"><p>' . nl2br(wp_kses(str_replace(["\n"], ["\n"], $card), ['b' => []])) . '</p><p><span class="st">' . esc_html(ec_stay_gt('st_' . $s['status'], 'tr')) . '</span></p>' . $out;
    if ($s['status'] === 'pending' && !$out) {
        $body .= '<form method="post">' . ($act === 'rj' ? '<p><textarea name="note" placeholder="Misafire kısa not (isteğe bağlı)"></textarea></p><button class="sec" style="color:var(--bad)">❌ Reddet</button>' : '<button>✅ Onayla ve tarihleri kapat</button>') . '</form>';
    }
    $body .= '<p><a href="' . esc_url(ec_stay_panel_url((int) $s['id'])) . '">Panelde aç →</a></p></div>';
    ec_stay_page_shell('Rezervasyon ' . $s['ref'], $body, 'tr');
}
