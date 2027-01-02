<?php
/**
 * Tema 1.40 metinleri: yeni profil (firma/danışman) sayfası. Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'pf_call' => ['Telefonla ara', 'Call', 'Позвонить', 'Anrufen', 'اتصال'],
        'pf_msg' => ['Mesaj gönder', 'Send a message', 'Написать', 'Nachricht senden', 'إرسال رسالة'],
        'pf_msg_note' => ['Mesajınız doğrudan %s kişisine iletilir. E-posta adresi sitede gösterilmez.', 'Your message goes directly to %s. Their e-mail address is never shown on the site.', 'Сообщение будет отправлено напрямую: %s. Адрес электронной почты на сайте не показывается.', 'Ihre Nachricht geht direkt an %s. Die E-Mail-Adresse wird auf der Website nicht angezeigt.', 'تصل رسالتك مباشرة إلى %s. لا يُعرض عنوان البريد الإلكتروني على الموقع.'],
        'lead_default_agent' => ['Merhaba %s, AdaCasa profilinizi gördüm. Bir mülk hakkında bilgi almak istiyorum.', 'Hello %s, I saw your AdaCasa profile and would like some information about a property.', 'Здравствуйте, %s! Я увидел(а) ваш профиль на AdaCasa и хотел(а) бы узнать подробнее об объекте.', 'Hallo %s, ich habe Ihr AdaCasa-Profil gesehen und hätte gern Informationen zu einer Immobilie.', 'مرحبًا %s، اطلعت على ملفك في AdaCasa وأود الحصول على معلومات حول عقار.'],
        'pf_title' => ['Unvan', 'Job title', 'Должность', 'Berufsbezeichnung', 'المسمى الوظيفي'],
        'pf_title_ph' => ['Ör. Broker, Emlak Danışmanı', 'e.g. Broker, Property Consultant', 'напр. Брокер, риелтор', 'z. B. Makler, Immobilienberater', 'مثال: وسيط، مستشار عقاري'],
        'pf_active' => ['Aktif ilan', 'Active listings', 'Активные объявления', 'Aktive Inserate', 'إعلانات نشطة'],
        'pf_views' => ['Toplam ilan görüntülenmesi', 'Total listing views', 'Всего просмотров объявлений', 'Inseratsaufrufe insgesamt', 'إجمالي مشاهدات الإعلانات'],
        'pf_mix' => ['İlan dağılımı', 'Listing mix', 'Структура объявлений', 'Inseratsverteilung', 'توزيع الإعلانات'],
        'pf_member' => ['AdaCasa üyesi', 'AdaCasa member', 'Участник AdaCasa', 'AdaCasa-Mitglied', 'عضو في AdaCasa'],
        'pf_since' => ['%s yılından beri', 'Since %s', 'С %s года', 'Seit %s', 'منذ %s'],
        'pf_team' => ['Ekibimiz', 'Our team', 'Наша команда', 'Unser Team', 'فريقنا'],
        'pf_team_of' => ['Çalıştığı ofis', 'Works with', 'Агентство', 'Büro', 'يعمل لدى'],
        'pf_listings_n' => ['%s ilan', '%s listings', 'Объявлений: %s', '%s Inserate', '%s إعلان'],
        'pf_all' => ['Hepsi', 'All', 'Все', 'Alle', 'الكل'],
        'pf_filter' => ['Filtrele', 'Filter', 'Фильтр', 'Filtern', 'تصفية'],
        'pf_apply' => ['Uygula', 'Apply', 'Применить', 'Anwenden', 'تطبيق'],
        'pf_clear' => ['Temizle', 'Clear', 'Сбросить', 'Zurücksetzen', 'مسح'],
        'pf_active_h' => ['Aktif ilanlar', 'Active listings', 'Активные объявления', 'Aktive Inserate', 'الإعلانات النشطة'],
        'pf_none' => ['Bu seçimde ilan yok.', 'No listings match this selection.', 'По этому выбору объявлений нет.', 'Für diese Auswahl gibt es keine Inserate.', 'لا توجد إعلانات لهذا الاختيار.'],
    ]);
});
