<?php
/**
 * Tema 1.54 metinleri: üyenin ilanını kalıcı silmesi. Sıra: tr, en, ru, de, ar.
 */
if (!defined('ABSPATH')) {
    exit;
}

add_filter('emlak_tema_strings_extra', function (array $s): array {
    return array_merge($s, [
        'act_purge' => ['Tamamen sil', 'Delete for good', 'Удалить навсегда', 'Endgültig löschen', 'حذف نهائي'],
        'act_purge_q' => ['#%s numaralı ilan TAMAMEN silinsin mi? Bilgiler, fotoğraflar ve varsa kalan vitrin süresi kalıcı olarak silinir; geri alınamaz. Yalnız siteden gizlemek için "Yayından kaldır" yeterlidir.', 'Delete listing #%s COMPLETELY? Its details, photos and any remaining showcase time are removed for good; this cannot be undone. To just hide it from the site, use "Unpublish".', 'Удалить объявление #%s ПОЛНОСТЬЮ? Данные, фото и оставшееся время продвижения удалятся навсегда, отменить нельзя. Чтобы просто скрыть его с сайта, снимите его с публикации.', 'Inserat #%s ENDGÜLTIG löschen? Angaben, Fotos und eine eventuell verbleibende Schaufensterzeit werden dauerhaft entfernt; das lässt sich nicht rückgängig machen. Zum Ausblenden genügt es, das Inserat offline zu nehmen.', 'هل تريد حذف الإعلان #%s نهائيًا؟ ستُحذف البيانات والصور وأي مدة عرض متبقية للأبد ولا يمكن التراجع. لإخفائه من الموقع فقط يكفي إيقاف النشر.'],
    ]);
});
