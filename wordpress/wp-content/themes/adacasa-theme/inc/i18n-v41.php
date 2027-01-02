<?php
/**
 * Tema 1.41 metinleri: ana sayfa "Son ilan ekleyen danışmanlar" şeridi. Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'agr_h' => ['Son ilan ekleyen danışmanlar', 'Agents with the latest listings', 'Агенты с новыми объявлениями', 'Makler mit den neuesten Inseraten', 'وسطاء أضافوا أحدث الإعلانات'],
        'agr_sub' => ['En son ilan ekleyen danışman en başta görünür.', 'The agent who added the newest listing appears first.', 'Первым показывается агент, добавивший самое новое объявление.', 'Wer das neueste Inserat eingestellt hat, steht ganz vorne.', 'يظهر أولًا الوسيط الذي أضاف أحدث إعلان.'],
        'agr_today' => ['Son ilan: bugün', 'Latest listing: today', 'Последнее объявление: сегодня', 'Neuestes Inserat: heute', 'آخر إعلان: اليوم'],
        'agr_yday' => ['Son ilan: dün', 'Latest listing: yesterday', 'Последнее объявление: вчера', 'Neuestes Inserat: gestern', 'آخر إعلان: أمس'],
        'agr_days' => ['Son ilan: %s gün önce', 'Latest listing: %s days ago', 'Последнее объявление: %s дн. назад', 'Neuestes Inserat: vor %s Tagen', 'آخر إعلان: قبل %s يوم'],
        'agr_date' => ['Son ilan: %s', 'Latest listing: %s', 'Последнее объявление: %s', 'Neuestes Inserat: %s', 'آخر إعلان: %s'],
        'agr_kurucu' => ['Kurucu üye', 'Founding member', 'Член-основатель', 'Gründungsmitglied', 'عضو مؤسس'],
        'agr_cta_h' => ['Siz de burada görünün', 'Get featured here', 'Появитесь здесь', 'Hier erscheinen', 'اظهر هنا'],
        'agr_cta_p' => ['Yeni ilan ekleyin, en başa çıkın.', 'Add a new listing and move to the front.', 'Добавьте объявление — и вы первые.', 'Neues Inserat einstellen und nach vorne rücken.', 'أضف إعلانًا جديدًا وتصدّر القائمة.'],
        'agr_first_h' => ['İlk sırada siz olun', 'Be the first one here', 'Станьте здесь первым', 'Seien Sie hier die Ersten', 'كن أول من يظهر هنا'],
        'agr_first_p' => ['İlk ilanınızı ekleyin, ana sayfada en başta görünün.', 'Add your first listing and appear at the front of the home page.', 'Добавьте первое объявление — и окажетесь первым на главной.', 'Stellen Sie Ihr erstes Inserat ein und erscheinen Sie ganz vorne auf der Startseite.', 'أضف إعلانك الأول لتظهر في صدارة الصفحة الرئيسية.'],
        'fh_new_h' => ['Aramıza yeni katılan firmalar', 'Firms that recently joined us', 'Новые компании на платформе', 'Neu bei uns: Unternehmen', 'شركات انضمت إلينا حديثًا'],
        'fh_new_sub' => ['Kurucu üye firmalar: %s / %s', 'Founding member firms: %s / %s', 'Компании-основатели: %s / %s', 'Gründungsmitglieder: %s / %s', 'الشركات المؤسسة: %s / %s'],
        'fh_top_h' => ['En çok ilanı olan firmalar', 'Firms with the most listings', 'Компании с наибольшим числом объявлений', 'Unternehmen mit den meisten Inseraten', 'الشركات صاحبة أكبر عدد من الإعلانات'],
        'fh_top_sub' => ['Yayındaki ilan sayısına göre.', 'Ranked by live listings.', 'По числу опубликованных объявлений.', 'Nach Anzahl der veröffentlichten Inserate.', 'حسب عدد الإعلانات المنشورة.'],
        'fh_sale' => ['satılık', 'for sale', 'продажа', 'zum Kauf', 'للبيع'],
        'fh_rent' => ['kiralık', 'for rent', 'аренда', 'zur Miete', 'للإيجار'],
        'fh_daily' => ['günlük', 'holiday rental', 'посуточно', 'Ferienmiete', 'إيجار يومي'],
        'fh_joined' => ['Katıldı: %s', 'Joined: %s', 'На платформе с: %s', 'Dabei seit: %s', 'انضم: %s'],
        'agr_rank' => ['Ana sayfadaki "Son ilan ekleyen danışmanlar" şeridinde %s. sıradasınız. Yeni bir ilan eklediğinizde en başa çıkarsınız.', 'You are #%s in the "Agents with the latest listings" strip on the home page. Add a new listing to move to the front.', 'Вы на %s-м месте в блоке «Агенты с новыми объявлениями» на главной. Добавьте новое объявление, чтобы стать первым.', 'Sie stehen auf Platz %s im Bereich „Makler mit den neuesten Inseraten“ auf der Startseite. Mit einem neuen Inserat rücken Sie ganz nach vorne.', 'أنت في المرتبة %s في شريط "وسطاء أضافوا أحدث الإعلانات" على الصفحة الرئيسية. أضف إعلانًا جديدًا لتتصدّر.'],
        'agr_rank1' => ['Ana sayfadaki "Son ilan ekleyen danışmanlar" şeridinde en baştasınız. 🎉', 'You are first in the "Agents with the latest listings" strip on the home page. 🎉', 'Вы первые в блоке «Агенты с новыми объявлениями» на главной. 🎉', 'Sie stehen ganz vorne im Bereich „Makler mit den neuesten Inseraten“ auf der Startseite. 🎉', 'أنت في الصدارة في شريط "وسطاء أضافوا أحدث الإعلانات" على الصفحة الرئيسية. 🎉'],
        'agr_rank0' => ['İlk ilanınız yayına girince ana sayfadaki "Son ilan ekleyen danışmanlar" şeridinde en başta görünürsünüz.', 'Once your first listing is published you will appear first in the "Agents with the latest listings" strip on the home page.', 'Как только ваше первое объявление будет опубликовано, вы появитесь первым в блоке «Агенты с новыми объявлениями» на главной.', 'Sobald Ihr erstes Inserat veröffentlicht ist, erscheinen Sie ganz vorne im Bereich „Makler mit den neuesten Inseraten“ auf der Startseite.', 'بمجرد نشر إعلانك الأول ستظهر في صدارة شريط "وسطاء أضافوا أحدث الإعلانات" على الصفحة الرئيسية.'],
    ]);
});

/** "Son ilan: bugün / dün / N gün önce / tarih" (KKTC günü) */
function ae_agr_when(string $gmt): string
{
    if ($gmt === '') {
        return '';
    }
    $ts = strtotime($gmt . ' UTC');
    $tz = new DateTimeZone('Asia/Famagusta');
    $d1 = (new DateTime('@' . $ts))->setTimezone($tz)->setTime(0, 0);
    $d0 = (new DateTime('now', $tz))->setTime(0, 0);
    $n = (int) $d1->diff($d0)->format('%r%a');
    if ($n <= 0) {
        return ae_t('agr_today');
    }
    if ($n === 1) {
        return ae_t('agr_yday');
    }
    return $n <= 30 ? ae_t('agr_days', $n) : ae_t('agr_date', ae_date($ts));
}
