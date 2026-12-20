<?php
/**
 * Tema 1.46 metinleri: ilan tarihi / son güncelleme, takasa açık, ofisin diğer ilanları şeridi. Sıra: tr, en, ru, de, ar.
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'city_daily_n' => ['%s günlük', '%s holiday', '%s посуточно', '%s Ferien', '%s يومي'],
        'city_proj_1' => ['%s proje', '%s project', '%s проект', '%s Projekt', 'مشروع واحد'],
        'city_proj_n' => ['%s proje', '%s projects', 'проектов: %s', '%s Projekte', '%s مشاريع'],
        'ld_posted' => ['İlan tarihi', 'Listed on', 'Дата публикации', 'Inseriert am', 'تاريخ النشر'],
        'ld_posted_short' => ['%s tarihinde eklendi', 'Listed %s', 'Добавлено %s', 'Inseriert am %s', 'أضيف في %s'],
        'ld_updated' => ['Son güncelleme', 'Last updated', 'Обновлено', 'Zuletzt aktualisiert', 'آخر تحديث'],
        'ld_swap' => ['Takas', 'Part-exchange', 'Обмен', 'Tausch', 'المقايضة'],
        'ld_swap_yes' => ['Takasa açık', 'Open to part-exchange', 'Возможен обмен', 'Tausch möglich', 'قابل للمقايضة'],
        'of_other_h' => ['%s: diğer ilanlar', 'More from %s', 'Другие объявления: %s', 'Weitere Inserate von %s', 'المزيد من %s'],
        'of_other_all' => ['Tümünü gör (%s)', 'See all (%s)', 'Смотреть все (%s)', 'Alle ansehen (%s)', 'عرض الكل (%s)'],
    ]);
});
