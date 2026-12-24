<?php
/**
 * 1.68: üyenin kendi ilanını kalıcı silmesi (Panelim → İlanlarım, İlan Asistanı, DELETE /listings/{id}?kalici=1).
 * Asıl silme ec_listing_hard_delete (tg-admin.php). Buradaki kurallar: ofis aktarımı bekleyen ya da rezervasyon
 * kaydı bulunan ilan silinmez; yayındaki ilan önce yayından kaldırılır (önbellek ve paylaşımlar temizlensin).
 * Müşteri talepleri, paket kullanımı ve puan kayıtları hesap geçmişidir, silinmez.
 */
if (!defined('ABSPATH')) {
    exit;
}

function ec_listing_del_t(string $k, string $lang): string
{
    $m = [
        'hold' => ['Bu ilan ofis aktarımı bekliyor; aktarım bitmeden silinemez.', 'This listing is awaiting an office transfer and cannot be deleted yet.', 'Объявление ожидает передачи агентству, пока его нельзя удалить.', 'Dieses Inserat wartet auf eine Büro-Übertragung und kann noch nicht gelöscht werden.', 'هذا الإعلان بانتظار نقله إلى المكتب ولا يمكن حذفه الآن.'],
        'stays' => ['Bu ilanda rezervasyon kaydı var, bu yüzden tamamen silinemez. Yayından kaldırırsanız sitede görünmez.', 'This listing has booking records, so it cannot be deleted. If you take it offline, it will not appear on the site.', 'У объявления есть записи о бронированиях, поэтому удалить его нельзя. Снимите его с публикации — на сайте его не будет.', 'Zu diesem Inserat gibt es Buchungen, daher kann es nicht gelöscht werden. Nehmen Sie es offline, dann erscheint es nicht mehr.', 'توجد حجوزات مسجلة لهذا الإعلان لذا لا يمكن حذفه نهائيًا. أوقف نشره ولن يظهر في الموقع.'],
        'fail' => ['İlan silinemedi, tekrar deneyin.', 'The listing could not be deleted, please try again.', 'Не удалось удалить объявление, попробуйте ещё раз.', 'Das Inserat konnte nicht gelöscht werden, bitte erneut versuchen.', 'تعذر حذف الإعلان، حاول مرة أخرى.'],
    ];
    $i = array_search($lang, ['tr', 'en', 'ru', 'de', 'ar'], true);
    return $m[$k][$i === false ? 0 : $i];
}

/** @return true|WP_Error */
function ec_listing_member_delete(int $id, string $lang = 'tr')
{
    global $wpdb;
    $row = ec_listing_row($id);
    if (!$row) {
        return new WP_Error('ec_not_found', ec_listing_del_t('fail', $lang), ['status' => 404]);
    }
    if (!empty($row['hold_office_id'])) {
        return new WP_Error('ec_locked', ec_listing_del_t('hold', $lang), ['status' => 423]);
    }
    if ((int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('stays') . " WHERE listing_id = %d AND (status IN ('pending','approved','confirmed','completed') OR paid > 0)", $id))) {
        return new WP_Error('ec_del_stays', ec_listing_del_t('stays', $lang), ['status' => 409]);
    }
    if (in_array($row['status'], ['published', 'pending', 'mls'], true)) {
        $u = ec_listing_update($id, ['status' => 'passive']);
        if (is_wp_error($u)) {
            return $u;
        }
    }
    if (function_exists('ec_cf_purge_add')) {
        ec_cf_purge_add(ec_cf_listing_urls($id)); // "satıldı" sayfası önbellekte olabilir; satır silinmeden adresler alınır
    }
    return ec_listing_hard_delete($id) ? true : new WP_Error('ec_del', ec_listing_del_t('fail', $lang), ['status' => 500]);
}

/** Silinen ilana bağlı yan kayıtlar (yönetici silmesinde de çalışır) */
add_action('ec_listing_deleted', function ($id) {
    global $wpdb;
    $id = (int) $id;
    foreach (['mls_shares', 'mls_matches', 'mls_views', 'crm_matches', 'stay_cfg'] as $t) {
        $wpdb->delete(ec_table($t), ['listing_id' => $id]);
    }
    foreach (['units', 'pm_props'] as $t) {
        $wpdb->query($wpdb->prepare('UPDATE ' . ec_table($t) . ' SET listing_id = NULL WHERE listing_id = %d', $id));
    }
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('listings') . ' SET dup_of = NULL WHERE dup_of = %d', $id));
});
