<?php
/**
 * Tema 1.29: Ofisler Arası Paylaşım (MLS) metinleri. Sıra: tr, en, ru, de, ar.
 * ae_mls_strings() mls.js'e JSON olarak verilir; sekme adı ae_t('mls_tab').
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'mls_tab' => ['Ofisler Arası', 'Agent Network', 'Сеть агентств', 'Maklerverbund', 'شبكة المكاتب'],
        'st_mls' => ['Yalnız havuzda', 'Network only', 'Только в сети', 'Nur im Verbund', 'في الشبكة فقط'],
        'f_mls_only' => ['🤝 Yalnız ofisler arası havuzda göster (sitede herkese yayınlanmaz)', '🤝 Show only in the agent network (not published to the public)', '🤝 Показывать только в сети агентств (не публикуется для всех)', '🤝 Nur im Maklerverbund zeigen (nicht öffentlich veröffentlicht)', '🤝 إظهار في شبكة المكاتب فقط (لا يُنشر للعامة)'],
        'f_mls_only_h' => ['İlan aramada, sitede, sosyal medyada ve diğer sitelerde görünmez; yalnızca ofisler arası paylaşıma katılmış emlakçılar görür ve size teklif gönderir. Kutuyu kaldırdığınızda ilan herkese açılır.', 'The listing does not appear in search, on the site, on social media or on other portals; only agents in the network can see it and send you offers. Untick to publish it to everyone.', 'Объявление не появляется в поиске, на сайте, в соцсетях и на других порталах; его видят только агенты сети и могут прислать вам предложение. Снимите отметку, чтобы опубликовать для всех.', 'Das Inserat erscheint nicht in der Suche, auf der Website, in sozialen Medien oder auf anderen Portalen; nur Makler im Verbund sehen es und können Ihnen Angebote senden. Häkchen entfernen, um es öffentlich zu machen.', 'لا يظهر الإعلان في البحث أو على الموقع أو وسائل التواصل أو المواقع الأخرى؛ يراه فقط وكلاء الشبكة ويمكنهم إرسال عروض لك. ألغِ التحديد لنشره للجميع.'],
        'f_mls_owner' => ['Mal sahibi, ilanın sitede yayınlanmadan yalnız ofisler arasında paylaşılmasına yazılı (mesaj/e-posta dahil) izin verdi.', 'The owner has agreed in writing (message/email counts) to the listing being shared only between agencies, not published on the site.', 'Собственник письменно (в т. ч. сообщением/e-mail) согласился, чтобы объявление не публиковалось на сайте, а показывалось только агентствам.', 'Der Eigentümer hat schriftlich (auch per Nachricht/E-Mail) zugestimmt, dass das Inserat nicht öffentlich, sondern nur zwischen Büros geteilt wird.', 'وافق المالك كتابيًا (رسالة أو بريد إلكتروني) على مشاركة الإعلان بين المكاتب فقط دون نشره في الموقع.'],
        'f_mls_join' => ['Bu seçenek için önce Ofisler Arası Paylaşım’a katılın', 'Join the Agent Network first to use this option', 'Чтобы использовать этот вариант, сначала вступите в сеть агентств', 'Treten Sie zuerst dem Maklerverbund bei, um diese Option zu nutzen', 'انضم أولاً إلى شبكة المكاتب لاستخدام هذا الخيار'],
        'f_status_mls_after' => ['İlanınız yalnız ofisler arası havuzda yayında.', 'Your listing is live in the agent network only.', 'Объявление опубликовано только в сети агентств.', 'Ihr Inserat ist nur im Maklerverbund online.', 'إعلانك منشور في شبكة المكاتب فقط.'],
        'mls_preview' => ['🤝 Bu ilan yalnız ofisler arası havuzda; ziyaretçiler göremez.', '🤝 This listing is in the agent network only; the public cannot see it.', '🤝 Это объявление только в сети агентств; посетители его не видят.', '🤝 Dieses Inserat ist nur im Maklerverbund; Besucher sehen es nicht.', '🤝 هذا الإعلان في شبكة المكاتب فقط؛ لا يراه الزوار.'],
    ]);
});

function ae_mls_strings(): array
{
    $s = [
        'loading' => ['Yükleniyor…', 'Loading…', 'Загрузка…', 'Wird geladen…', 'جارٍ التحميل…'],
        'err' => ['Bir hata oluştu, tekrar deneyin.', 'Something went wrong, please try again.', 'Ошибка, попробуйте ещё раз.', 'Ein Fehler ist aufgetreten.', 'حدث خطأ، حاول مجدداً.'],
        'saved' => ['Kaydedildi', 'Saved', 'Сохранено', 'Gespeichert', 'تم الحفظ'],
        'save' => ['Kaydet', 'Save', 'Сохранить', 'Speichern', 'حفظ'],
        'send' => ['Gönder', 'Send', 'Отправить', 'Senden', 'إرسال'],
        'close' => ['Kapat', 'Close', 'Закрыть', 'Schließen', 'إغلاق'],
        'all' => ['Tümü', 'All', 'Все', 'Alle', 'الكل'],
        'filter' => ['Süz', 'Filter', 'Фильтр', 'Filtern', 'تصفية'],
        'v_pool' => ['Havuzdaki ilanlar', 'Shared listings', 'Объекты в сети', 'Geteilte Objekte', 'الإعلانات المشتركة'],
        'v_reqs' => ['Müşteri talepleri', 'Client requests', 'Запросы клиентов', 'Kundengesuche', 'طلبات العملاء'],
        'v_matches' => ['Eşleşmeler', 'Matches', 'Совпадения', 'Treffer', 'التطابقات'],
        'v_offers' => ['Teklifler', 'Offers', 'Предложения', 'Angebote', 'العروض'],
        'v_mine' => ['Portföyüm', 'My listings', 'Мои объекты', 'Meine Objekte', 'إعلاناتي'],
        'v_myreqs' => ['Taleplerim', 'My requests', 'Мои запросы', 'Meine Gesuche', 'طلباتي'],
        'stats' => ['%1 üye · %2 ilan · %3 açık talep', '%1 members · %2 listings · %3 open requests', '%1 участников · %2 объектов · %3 запросов', '%1 Mitglieder · %2 Objekte · %3 offene Gesuche', '%1 عضو · %2 إعلان · %3 طلب مفتوح'],
        'j_title' => ['Ofisler arası paylaşım (MLS)', 'Agent-to-agent sharing (MLS)', 'Обмен между агентствами (MLS)', 'Objektteilung unter Maklern (MLS)', 'المشاركة بين المكاتب (MLS)'],
        'j_lead' => [
            'Portföyünüzü ve müşterilerinizin aradığını yalnız AdaCasa üyesi emlakçılarla paylaşın. Sizin ilanınıza başka ofisin alıcısı, sizin müşterinize başka ofisin ilanı bulunsun; komisyonu paylaşın.',
            'Share your listings and your clients’ wishes with AdaCasa member agents only. Another agency may have the buyer for your listing, or the home for your client — share the commission.',
            'Делитесь объектами и запросами клиентов только с агентами AdaCasa. У другого агентства может быть покупатель для вашего объекта или объект для вашего клиента — делите комиссию.',
            'Teilen Sie Objekte und Kundenwünsche nur mit AdaCasa-Maklern. Ein anderes Büro hat vielleicht den Käufer für Ihr Objekt oder das Objekt für Ihren Kunden — die Provision wird geteilt.',
            'شارك إعلاناتك وطلبات عملائك مع وكلاء AdaCasa فقط. قد يكون لدى مكتب آخر المشتري لعقارك أو العقار لعميلك — وتتقاسمان العمولة.',
        ],
        'j_how1' => ['🏠 İlanınızı havuza açın ve karşı emlakçıya vereceğiniz komisyon payını yazın.', '🏠 Share a listing and set the commission share for the co-agent.', '🏠 Откройте объект для сети и укажите долю комиссии для коллеги.', '🏠 Objekt freigeben und den Provisionsanteil für den Kollegen festlegen.', '🏠 شارك إعلانك وحدد حصة العمولة للوكيل الآخر.'],
        'j_how2' => ['🔎 Müşterinizin aradığını talep olarak ekleyin (ad ve telefon istenmez).', '🔎 Add what your client is looking for (no name or phone needed).', '🔎 Добавьте запрос клиента (имя и телефон не нужны).', '🔎 Kundenwunsch als Gesuch eintragen (ohne Name und Telefon).', '🔎 أضف ما يبحث عنه عميلك (دون الاسم أو الهاتف).'],
        'j_how3' => ['🤖 Uygun ilan ve talep otomatik eşleşir; iki tarafa Telegram ve bildirim gider.', '🤖 Listings and requests match automatically; both sides get Telegram and push alerts.', '🤖 Объекты и запросы сопоставляются автоматически; обе стороны получают уведомления.', '🤖 Objekte und Gesuche werden automatisch abgeglichen; beide Seiten werden benachrichtigt.', '🤖 تتم المطابقة تلقائياً ويصل إشعار للطرفين عبر تيليجرام.'],
        'j_how4' => ['🤝 Ortak çalışma teklifini karşı taraf kabul edince iletişim bilgileriniz birbirinize açılır.', '🤝 When the other side accepts your offer, your contact details are shared with each other.', '🤝 Когда коллега принимает предложение, вы видите контакты друг друга.', '🤝 Nimmt die Gegenseite an, werden die Kontaktdaten ausgetauscht.', '🤝 عند قبول العرض تُكشف بيانات التواصل بينكما.'],
        'rules' => ['Paylaşım kuralları', 'Sharing rules', 'Правила обмена', 'Regeln', 'قواعد المشاركة'],
        'rule1' => ['Komisyon payı havuzda yazan orandır; işlemden önce karşı emlakçıyla yazılı (WhatsApp/e-posta) teyit edin.', 'The commission share is the rate shown in the pool; confirm it in writing (WhatsApp/email) with the co-agent before the deal.', 'Доля комиссии — указанная в сети; подтвердите её письменно (WhatsApp/e-mail) до сделки.', 'Es gilt der angegebene Anteil; vor dem Abschluss schriftlich (WhatsApp/E-Mail) bestätigen.', 'حصة العمولة هي المذكورة في الشبكة؛ أكّدها كتابياً (واتساب/بريد) مع الوكيل قبل الصفقة.'],
        'rule2' => ['Karşı ofisin müşterisine ya da mülk sahibine onun bilgisi olmadan doğrudan ulaşmayın.', 'Do not contact the other agency’s client or property owner directly without their consent.', 'Не связывайтесь напрямую с клиентом или владельцем коллеги без его согласия.', 'Kunden oder Eigentümer des anderen Büros nicht ohne dessen Zustimmung direkt kontaktieren.', 'لا تتواصل مباشرة مع عميل المكتب الآخر أو المالك دون موافقته.'],
        'rule3' => ['Yalnız gerçek ve yetkili olduğunuz portföyü paylaşın; satılan/kiralanan ilanı hemen kaldırın.', 'Share only real listings you are authorised for; remove sold/let ones immediately.', 'Делитесь только реальными объектами, на которые у вас есть право; проданные сразу убирайте.', 'Nur echte, beauftragte Objekte teilen; verkaufte/vermietete sofort entfernen.', 'شارك فقط عقارات حقيقية مفوّض بها؛ واحذف المباع/المؤجَّر فوراً.'],
        'rule4' => ['Taleplere müşterinin adını, telefonunu ya da e-postasını yazmayın.', 'Do not write your client’s name, phone or email in requests.', 'Не указывайте в запросах имя, телефон или e-mail клиента.', 'Keine Namen, Telefonnummern oder E-Mails von Kunden in Gesuche schreiben.', 'لا تكتب اسم العميل أو هاتفه أو بريده في الطلبات.'],
        'rule5' => ['AdaCasa aracılık yapmaz ve komisyondan pay almaz; anlaşma ve sorumluluk emlakçılar arasındadır.', 'AdaCasa is not a party and takes no commission; the agreement and responsibility are between the agents.', 'AdaCasa не участвует в сделке и не берёт комиссию; договорённость — между агентами.', 'AdaCasa ist keine Partei und erhält keine Provision; Vereinbarung und Haftung liegen bei den Maklern.', 'AdaCasa ليست طرفاً ولا تأخذ عمولة؛ الاتفاق والمسؤولية بين الوكلاء.'],
        'j_pct' => ['Varsayılan pay: karşı emlakçıya komisyonun yüzde kaçı?', 'Default share: what % of the commission goes to the co-agent?', 'Доля по умолчанию: какой % комиссии получает коллега?', 'Standardanteil: wie viel % der Provision erhält der Kollege?', 'الحصة الافتراضية: كم ٪ من العمولة للوكيل الآخر؟'],
        'j_ok' => ['Kuralları okudum, kabul ediyorum', 'I have read and accept the rules', 'Я прочитал(а) и принимаю правила', 'Ich habe die Regeln gelesen und akzeptiere sie', 'قرأت القواعد وأوافق عليها'],
        'j_btn' => ['Paylaşıma katıl', 'Join the network', 'Присоединиться', 'Beitreten', 'انضم إلى الشبكة'],
        'j_free' => ['Şu an tüm profesyonel üyelere ücretsiz.', 'Currently free for all professional members.', 'Сейчас бесплатно для всех профессионалов.', 'Derzeit für alle Profi-Mitglieder kostenlos.', 'مجاني حالياً لجميع الأعضاء المحترفين.'],
        'j_need_rules' => ['Önce kuralları kabul edin.', 'Please accept the rules first.', 'Сначала примите правила.', 'Bitte zuerst die Regeln akzeptieren.', 'يرجى قبول القواعد أولاً.'],
        'm_sale' => ['Satılık', 'For sale', 'Продажа', 'Kauf', 'للبيع'],
        'm_rent' => ['Kiralık', 'For rent', 'Аренда', 'Miete', 'للإيجار'],
        'm_daily' => ['Günlük kiralık', 'Holiday rental', 'Посуточно', 'Ferienmiete', 'إيجار يومي'],
        'f_mode' => ['İlan türü', 'Type', 'Тип', 'Art', 'النوع'],
        'f_city' => ['Şehir', 'City', 'Город', 'Stadt', 'المدينة'],
        'f_ptype' => ['Emlak tipi', 'Property type', 'Тип недвижимости', 'Objektart', 'نوع العقار'],
        'f_rooms' => ['Oda', 'Rooms', 'Комнаты', 'Zimmer', 'الغرف'],
        'f_min' => ['En az fiyat', 'Min price', 'Цена от', 'Preis ab', 'السعر من'],
        'f_max' => ['En çok fiyat', 'Max price', 'Цена до', 'Preis bis', 'السعر إلى'],
        'f_cur' => ['Para birimi', 'Currency', 'Валюта', 'Währung', 'العملة'],
        'f_note' => ['Not (müşteri adı/telefonu yazmayın)', 'Note (no client name/phone)', 'Заметка (без имени/телефона клиента)', 'Notiz (ohne Kundenname/Telefon)', 'ملاحظة (دون اسم/هاتف العميل)'],
        'pool_none' => ['Havuzda şu an uygun ilan yok.', 'No shared listings match right now.', 'Сейчас подходящих объектов нет.', 'Derzeit keine passenden Objekte.', 'لا توجد إعلانات مطابقة حالياً.'],
        'share' => ['Karşı emlakçıya %1% pay', '%1% to co-agent', 'Коллеге %1%', '%1 % für Kollegen', '%1٪ للوكيل الآخر'],
        'offer_btn' => ['🤝 Alıcım var', '🤝 I have a buyer', '🤝 Есть покупатель', '🤝 Ich habe einen Käufer', '🤝 لدي مشترٍ'],
        'offer_title' => ['Ortak çalışma teklifi', 'Co-operation offer', 'Предложение о сотрудничестве', 'Kooperationsangebot', 'عرض تعاون'],
        'offer_req' => ['Hangi talebiniz için? (isteğe bağlı)', 'For which of your requests? (optional)', 'Для какого запроса? (необязательно)', 'Für welches Gesuch? (optional)', 'لأي طلب؟ (اختياري)'],
        'offer_msg' => ['Mesaj (isteğe bağlı)', 'Message (optional)', 'Сообщение (необязательно)', 'Nachricht (optional)', 'رسالة (اختياري)'],
        'offer_hint' => ['Karşı taraf kabul edince iletişim bilgileriniz birbirinize açılır.', 'Once accepted, your contact details are shared with each other.', 'После принятия вы увидите контакты друг друга.', 'Nach Annahme werden die Kontaktdaten ausgetauscht.', 'بعد القبول تُكشف بيانات التواصل بينكما.'],
        'offer_sent' => ['Teklif gönderildi', 'Offer sent', 'Предложение отправлено', 'Angebot gesendet', 'تم إرسال العرض'],
        'reqs_none' => ['Şu an başka ofislerden açık talep yok.', 'No open requests from other agencies right now.', 'Открытых запросов от коллег нет.', 'Keine offenen Gesuche anderer Büros.', 'لا توجد طلبات مفتوحة من مكاتب أخرى.'],
        'suggest_btn' => ['🏠 Portföyümden öner', '🏠 Suggest my listing', '🏠 Предложить объект', '🏠 Objekt vorschlagen', '🏠 اقترح إعلاني'],
        'suggest_title' => ['Talebe ilan öner', 'Suggest a listing', 'Предложить объект', 'Objekt vorschlagen', 'اقترح إعلاناً'],
        'suggest_pick' => ['İlanınız', 'Your listing', 'Ваш объект', 'Ihr Objekt', 'إعلانك'],
        'no_listings' => ['Yayında ilanınız yok.', 'You have no published listings.', 'У вас нет опубликованных объектов.', 'Keine veröffentlichten Objekte.', 'ليس لديك إعلانات منشورة.'],
        'mine_hint' => ['Havuza açtığınız ilanları yalnız üye emlakçılar ortak çalışma için görür; ilanınız sitede zaten yayında kalır.', 'Only member agents see your shared listings for co-operation; the listing stays public on the site as usual.', 'Открытые объекты видят только агенты-участники; на сайте объявление остаётся как обычно.', 'Nur Mitglieder sehen geteilte Objekte zur Kooperation; das Inserat bleibt normal öffentlich.', 'لا يرى إعلاناتك المشتركة سوى الوكلاء الأعضاء؛ ويبقى الإعلان منشوراً على الموقع كالمعتاد.'],
        'private_tag' => ['Yalnız havuzda — sitede görünmez', 'Network only — hidden from the public', 'Только в сети — скрыто от посетителей', 'Nur im Verbund — öffentlich unsichtbar', 'في الشبكة فقط — مخفي عن العامة'],
        'in_pool' => ['Havuzda', 'Shared', 'В сети', 'Geteilt', 'مشترك'],
        'share_on' => ['Havuza aç', 'Share', 'Открыть', 'Teilen', 'شارك'],
        'share_off' => ['Havuzdan çıkar', 'Unshare', 'Убрать', 'Nicht mehr teilen', 'إلغاء المشاركة'],
        'pct' => ['Pay %', 'Share %', 'Доля %', 'Anteil %', 'الحصة ٪'],
        'note_in' => ['Emlakçılara not (isteğe bağlı)', 'Note for agents (optional)', 'Заметка для агентов', 'Notiz für Makler (optional)', 'ملاحظة للوكلاء (اختياري)'],
        'myreq_new' => ['＋ Yeni talep', '＋ New request', '＋ Новый запрос', '＋ Neues Gesuch', '＋ طلب جديد'],
        'myreq_none' => ['Henüz talep eklemediniz.', 'You have not added any requests yet.', 'Вы ещё не добавили запросы.', 'Noch keine Gesuche.', 'لم تضف أي طلب بعد.'],
        'myreq_hint' => ['Müşterinizin aradığını yazın; havuzda uygun ilan çıkınca size ve ilan sahibine haber verilir. Talep 90 gün açık kalır.', 'Describe what your client wants; when a matching listing appears you and the listing agent are notified. Requests stay open 90 days.', 'Опишите запрос клиента; при совпадении уведомим вас и владельца объекта. Запрос действует 90 дней.', 'Beschreiben Sie den Kundenwunsch; bei Treffern werden Sie und der Anbieter benachrichtigt. Gesuche gelten 90 Tage.', 'صف ما يريده عميلك؛ عند ظهور إعلان مطابق نُعلمك ونُعلم صاحب الإعلان. يبقى الطلب مفتوحاً 90 يوماً.'],
        'matches_n' => ['%1 eşleşme', '%1 matches', 'Совпадений: %1', '%1 Treffer', '%1 تطابق'],
        'expires' => ['Bitiş: %1', 'Expires: %1', 'До: %1', 'Bis: %1', 'ينتهي: %1'],
        'req_close' => ['Kapat', 'Close', 'Закрыть', 'Schließen', 'إغلاق'],
        'req_open' => ['Yeniden aç', 'Reopen', 'Открыть снова', 'Wieder öffnen', 'إعادة فتح'],
        'closed' => ['Kapalı', 'Closed', 'Закрыт', 'Geschlossen', 'مغلق'],
        'edit' => ['Düzenle', 'Edit', 'Изменить', 'Bearbeiten', 'تعديل'],
        'offers_none' => ['Henüz teklif yok.', 'No offers yet.', 'Предложений пока нет.', 'Noch keine Angebote.', 'لا توجد عروض بعد.'],
        'dir_in' => ['Gelen', 'Received', 'Входящее', 'Eingang', 'وارد'],
        'dir_out' => ['Giden', 'Sent', 'Исходящее', 'Gesendet', 'صادر'],
        'k_buyer' => ['Alıcısı var', 'Has a buyer', 'Есть покупатель', 'Hat Käufer', 'لديه مشترٍ'],
        'k_listing' => ['İlan önerisi', 'Listing suggestion', 'Предложение объекта', 'Objektvorschlag', 'اقتراح إعلان'],
        'st_pending' => ['Bekliyor', 'Pending', 'Ожидает', 'Offen', 'قيد الانتظار'],
        'st_accepted' => ['Kabul edildi', 'Accepted', 'Принято', 'Angenommen', 'مقبول'],
        'st_rejected' => ['Reddedildi', 'Declined', 'Отклонено', 'Abgelehnt', 'مرفوض'],
        'st_cancelled' => ['İptal', 'Cancelled', 'Отменено', 'Storniert', 'ملغى'],
        'st_done' => ['Tamamlandı', 'Completed', 'Завершено', 'Abgeschlossen', 'مكتمل'],
        'accept' => ['✅ Kabul et', '✅ Accept', '✅ Принять', '✅ Annehmen', '✅ قبول'],
        'reject' => ['Reddet', 'Decline', 'Отклонить', 'Ablehnen', 'رفض'],
        'cancel' => ['İptal et', 'Cancel', 'Отменить', 'Stornieren', 'إلغاء'],
        'mark_done' => ['🏁 Tamamlandı', '🏁 Mark completed', '🏁 Завершено', '🏁 Abgeschlossen', '🏁 تم'],
        'cancel_c' => ['Bu ortak çalışma iptal edilsin mi?', 'Cancel this co-operation?', 'Отменить сотрудничество?', 'Diese Kooperation stornieren?', 'إلغاء هذا التعاون؟'],
        'contact' => ['İletişim', 'Contact', 'Контакты', 'Kontakt', 'التواصل'],
        'for_req' => ['Talep: %1', 'Request: %1', 'Запрос: %1', 'Gesuch: %1', 'الطلب: %1'],
        'matches_none' => ['Henüz eşleşme yok. Talep ekleyin; havuza uygun ilan girince burada görünür.', 'No matches yet. Add a request; matching shared listings will appear here.', 'Совпадений пока нет. Добавьте запрос — подходящие объекты появятся здесь.', 'Noch keine Treffer. Gesuch anlegen — passende Objekte erscheinen hier.', 'لا تطابقات بعد. أضف طلباً وستظهر الإعلانات المطابقة هنا.'],
        'leave' => ['Paylaşımdan ayrıl', 'Leave the network', 'Выйти из сети', 'Verbund verlassen', 'مغادرة الشبكة'],
        'leave_c' => ['Ayrılırsanız havuzdaki ilanlarınız ve açık talepleriniz kaldırılır. Emin misiniz?', 'If you leave, your shared listings and open requests are removed. Are you sure?', 'При выходе ваши объекты и запросы будут удалены из сети. Уверены?', 'Beim Verlassen werden Ihre geteilten Objekte und Gesuche entfernt. Sicher?', 'عند المغادرة تُزال إعلاناتك المشتركة وطلباتك المفتوحة. هل أنت متأكد؟'],
        'by' => ['Emlakçı', 'Agent', 'Агент', 'Makler', 'الوكيل'],
        'more' => ['Daha fazla', 'More', 'Ещё', 'Mehr', 'المزيد'],
    ];
    $lang = function_exists('ec_lang') ? ec_lang() : 'tr';
    $out = [];
    foreach ($s as $k => $v) {
        $out[$k] = function_exists('ec_i18n_pick') ? ec_i18n_pick($v, $lang) : $v[0];
    }
    return $out;
}
