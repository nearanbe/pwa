<?php
/**
 * Tema 1.33 metinleri: tavsiye puanı (kayıt formu, Panelim → Paketim). Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'reg_ref' => ['Tavsiye kodu (isteğe bağlı)', 'Referral code (optional)', 'Код рекомендации (необязательно)', 'Empfehlungscode (optional)', 'رمز الإحالة (اختياري)'],
        'reg_ref_ok' => ['%s tavsiyesiyle katılıyorsunuz: şart dolunca ikinize de puan verilir.', 'You are joining on %s\'s recommendation: you both get points once the conditions are met.', 'Вы присоединяетесь по рекомендации %s: при выполнении условий баллы получат оба.', 'Sie treten auf Empfehlung von %s bei: Sind die Bedingungen erfüllt, erhalten Sie beide Punkte.', 'أنت تنضم بتوصية من %s: ستحصلان كلاكما على نقاط عند استيفاء الشروط.'],
        'ref_h' => ['🤝 Meslektaşınızı davet edin', '🤝 Invite a colleague', '🤝 Пригласите коллегу', '🤝 Kollegen einladen', '🤝 ادعُ زميلاً'],
        'ref_how' => [
            'Davet ettiğiniz ofis, inşaat firması ya da danışman %1$s gerçek ilanını yayına alınca (üyeliğinin %2$s. gününden sonra) ikinize de %3$s puan (≈ %4$s) verilir. Tavsiye puanı vitrin (öne çıkarma) için kullanılır.',
            'When the agency, developer or agent you invite has %1$s genuine listings live (after day %2$s of membership), you both get %3$s points (≈ %4$s). Referral points are used for showcase (promotion).',
            'Когда приглашённое вами агентство, застройщик или агент опубликует %1$s реальных объявлений (после %2$s-го дня участия), вы оба получите %3$s баллов (≈ %4$s). Баллы за рекомендацию используются для продвижения.',
            'Sobald das eingeladene Büro, der Bauträger oder Makler %1$s echte Inserate online hat (ab dem %2$s. Mitgliedstag), erhalten Sie beide %3$s Punkte (≈ %4$s). Empfehlungspunkte gelten für Hervorhebungen.',
            'عندما ينشر المكتب أو شركة الإنشاء أو الوكيل الذي دعوته %1$s إعلانات حقيقية (بعد اليوم %2$s من العضوية) تحصلان كلاكما على %3$s نقطة (≈ %4$s). تُستخدم نقاط الإحالة لخدمات الإبراز.',
        ],
        'ref_code' => ['Tavsiye kodunuz', 'Your referral code', 'Ваш код рекомендации', 'Ihr Empfehlungscode', 'رمز الإحالة الخاص بك'],
        'ref_link' => ['Davet bağlantınız (dokunun, kopyalanır)', 'Your invite link (tap to copy)', 'Ваша ссылка-приглашение (нажмите, чтобы скопировать)', 'Ihr Einladungslink (antippen zum Kopieren)', 'رابط دعوتك (اضغط للنسخ)'],
        'ref_wa' => ['WhatsApp ile gönder', 'Send via WhatsApp', 'Отправить в WhatsApp', 'Per WhatsApp senden', 'أرسل عبر واتساب'],
        'ref_wa_text' => ['Merhaba, AdaCasa\'yı kullanıyorum: ilanı Telegram\'dan tek mesajla 5 dilde yayınlıyor, müşteri ve kira takibi de var. Bu bağlantıyla katılırsan ikimize de puan veriliyor: %s', 'Hi, I use AdaCasa: it publishes a listing in 5 languages from one Telegram message, with client and rent tracking too. Join with this link and we both get points: %s', 'Привет! Я пользуюсь AdaCasa: объявление на 5 языках одним сообщением в Telegram, плюс учёт клиентов и аренды. Зарегистрируйся по ссылке, и мы оба получим баллы: %s', 'Hallo, ich nutze AdaCasa: ein Inserat in 5 Sprachen mit einer Telegram-Nachricht, dazu Kunden- und Mietverwaltung. Mit diesem Link erhalten wir beide Punkte: %s', 'مرحباً، أستخدم AdaCasa: ينشر الإعلان بخمس لغات برسالة واحدة على تيليغرام، مع متابعة العملاء والإيجارات. انضم بهذا الرابط ونحصل كلانا على نقاط: %s'],
        'ref_list' => ['Davet ettikleriniz', 'People you invited', 'Приглашённые вами', 'Von Ihnen eingeladen', 'من دعوتهم'],
        'ref_st_pending' => ['bekliyor', 'pending', 'ожидание', 'ausstehend', 'قيد الانتظار'],
        'ref_st_paid' => ['puan verildi', 'points granted', 'баллы начислены', 'Punkte gutgeschrieben', 'مُنحت النقاط'],
        'ref_st_void' => ['süresi doldu', 'expired', 'истекло', 'abgelaufen', 'انتهت'],
        'ov_h' => ['Doğrulanmış ofis rozeti', 'Verified agency badge', 'Значок «Проверенное агентство»', 'Abzeichen „Verifiziertes Büro“', 'شارة المكتب الموثَّق'],
        'ov_how' => ['Ruhsatınızın ya da şirket belgenizin fotoğrafını gönderin. İnceledikten sonra profilinizde, ilan kartlarınızda ve ilan sayfalarınızda “✔ Doğrulanmış ofis” rozeti görünür; alıcılar ruhsatsız aracılardan sizi ayırt eder.', 'Send a photo of your licence or company document. Once reviewed, a “✔ Verified agency” badge appears on your profile, listing cards and listing pages, so buyers can tell you apart from unlicensed intermediaries.', 'Отправьте фото лицензии или документа компании. После проверки на профиле, карточках и страницах объявлений появится значок «✔ Проверенное агентство» — покупатели отличат вас от нелицензированных посредников.', 'Senden Sie ein Foto Ihrer Lizenz oder Ihres Firmendokuments. Nach der Prüfung erscheint auf Profil, Inseratkarten und Inseratseiten das Abzeichen „✔ Verifiziertes Büro“, damit Käufer Sie von nicht lizenzierten Vermittlern unterscheiden.', 'أرسل صورة ترخيصك أو مستند شركتك. بعد المراجعة تظهر شارة «✔ مكتب موثَّق» في ملفك وبطاقات إعلاناتك وصفحاتها، ليميّزك المشترون عن الوسطاء غير المرخّصين.'],
        'ov_kind' => ['Belge türü', 'Document type', 'Тип документа', 'Dokumentart', 'نوع المستند'],
        'ov_k_ruhsat' => ['Emlakçılık / işyeri ruhsatı', 'Estate agency / business licence', 'Лицензия агентства / на деятельность', 'Makler- / Gewerbelizenz', 'ترخيص الوساطة العقارية / المحل'],
        'ov_k_birlik' => ['Emlakçılar Birliği üyelik belgesi', 'Estate Agents Association membership', 'Членство в Ассоциации риелторов', 'Mitgliedschaft im Maklerverband', 'عضوية جمعية الوسطاء العقاريين'],
        'ov_k_sirket' => ['Şirket / ticaret sicili belgesi', 'Company / trade registry document', 'Документ о регистрации компании', 'Firmen- / Handelsregisterdokument', 'مستند تسجيل الشركة / السجل التجاري'],
        'ov_upload' => ['📄 Belge seç ve gönder', '📄 Choose and send document', '📄 Выбрать и отправить', '📄 Dokument wählen und senden', '📄 اختر المستند وأرسله'],
        'ov_privacy' => ['JPG, PNG ya da PDF, en çok 12 MB. Belge yalnız yönetici tarafından görülür ve karar verilince silinir.', 'JPG, PNG or PDF, up to 12 MB. Only the administrator sees it, and it is deleted once a decision is made.', 'JPG, PNG или PDF, до 12 МБ. Документ видит только администратор; после решения он удаляется.', 'JPG, PNG oder PDF, bis 12 MB. Nur der Administrator sieht es; nach der Entscheidung wird es gelöscht.', 'JPG أو PNG أو PDF حتى 12 ميغابايت. لا يراه إلا المسؤول، ويُحذف بعد اتخاذ القرار.'],
        'ov_pending' => ['Belgeniz inceleniyor; sonucu Telegram ve e-postayla bildireceğiz.', 'Your document is being reviewed; we will notify you by Telegram and email.', 'Документ на проверке; сообщим результат в Telegram и по почте.', 'Ihr Dokument wird geprüft; wir benachrichtigen Sie per Telegram und E-Mail.', 'مستندك قيد المراجعة، وسنبلغك بالنتيجة عبر تيليغرام والبريد.'],
        'ov_done' => ['✔ Ofisiniz doğrulandı. Rozet profilinizde ve ilanlarınızda görünüyor.', '✔ Your agency is verified. The badge shows on your profile and listings.', '✔ Агентство проверено. Значок виден в профиле и объявлениях.', '✔ Ihr Büro ist verifiziert. Das Abzeichen erscheint auf Profil und Inseraten.', '✔ تم توثيق مكتبك. تظهر الشارة في ملفك وإعلاناتك.'],
        'of_verified_t' => ['Ruhsat ya da şirket belgesi AdaCasa tarafından incelendi', 'Licence or company document reviewed by AdaCasa', 'Лицензия или документ компании проверены AdaCasa', 'Lizenz oder Firmendokument von AdaCasa geprüft', 'راجعت AdaCasa الترخيص أو مستند الشركة'],
        'pt_k_referral' => ['Tavsiye', 'Referral', 'Рекомендация', 'Empfehlung', 'إحالة'],
        'pt_ref_locked' => ['Bunun %s puanı tavsiye puanıdır; yalnız vitrinde kullanılır.', '%s of these are referral points, usable only for showcase.', 'Из них %s — баллы за рекомендацию, только для продвижения.', 'Davon sind %s Empfehlungspunkte, nur für Hervorhebungen.', 'منها %s نقطة إحالة تُستخدم للإبراز فقط.'],
        // 1.34: gizli tapu konumu (ilan formu)
        'pc_h' => ['Tapu konumu (isteğe bağlı, gizli)', 'Title deed location (optional, private)', 'Данные кочана (необязательно, скрыто)', 'Grundbuchlage (optional, vertraulich)', 'موقع سند الملكية (اختياري، سري)'],
        'pc_hint' => ['Sitede hiçbir yerde görünmez; yalnız “✔ Doğrulanmış ilan” incelemesinde tapuyla ve resmî parsel kaydıyla karşılaştırmak için kullanılır.', 'Never shown anywhere on the site; used only to compare with the deed and the official parcel record when reviewing a “✔ Verified listing”.', 'Нигде на сайте не отображается; используется только при проверке «✔ Проверенное объявление» для сверки с документом и официальной записью участка.', 'Wird nirgends auf der Website angezeigt; dient nur beim Prüfen von „✔ Verifiziertes Inserat“ zum Abgleich mit Urkunde und amtlichem Flurstückeintrag.', 'لا يظهر في أي مكان على الموقع؛ يُستخدم فقط عند مراجعة «✔ إعلان موثّق» للمطابقة مع السند وسجل القطعة الرسمي.'],
        'pc_village' => ['Köy / mahalle', 'Village / quarter', 'Деревня / квартал', 'Dorf / Viertel', 'القرية / الحي'],
        'pc_sheet' => ['Pafta / plan', 'Sheet / plan', 'Лист / план', 'Blatt / Plan', 'اللوحة / المخطط'],
        'pc_block' => ['Ada', 'Block', 'Блок (ада)', 'Block (Ada)', 'البلوك'],
        'pc_parcel' => ['Parsel', 'Parcel', 'Участок (парсель)', 'Parzelle', 'القطعة'],
    ]);
});
