<?php
/**
 * Kurucu üye teklifi (1.20.0): ilk 100 üye 12 ay boyunca paketli özellikleri ücretsiz kullanır.
 * 1.23.0: ilan vermek ücretli oldu (pricing.php); kurucu paketi = Premium (ilan yayınlama dahil) 12 ay.
 *   Kurucu üyelik yalnızca emlak ofisi, inşaat firması ve bireysel danışmana verilir; mülk sahibi
 *   (sahibinden) Tek İlan alır. Yeni onaylanan üye yayın denediğinde tarama hemen çalışır (saat beklemez).
 *
 * - Teklif (kullanıcı kararı 05.12.2026): ilk 100 üye · 12 ay ücretsiz · taahhüt yok, kart istenmez ·
 *   ücretli plana geçilirse 30 gün önceden haber verilir. Vitrin (doping) seçenekleri dahil DEĞİL.
 * - Üye hesabı "active" olunca (yönetici onayı, Telegram onayı, sosyal giriş vb. hangi yoldan olursa)
 *   saatlik görev ve yönetim sayfası açılışında tarama yapılır; sıradaki üyeye "Kurucu Üye" paketi verilir
 *   (özellikler: diğer sitelere aktarım, sosyal medya, Telegram; kota sınırsız; 365 gün).
 * - Sayılmayanlar: demo hesaplar (ec_demo_agents), ekip danışmanları (ofisin paketini kullanır),
 *   iç/test hesapları (ec_kurucu_haric seçeneği). Kurucu listesi ec_kurucu seçeneğinde: [üye no => tarih].
 * - 1.57.0: ofisin ekip bağlantısıyla gelen danışman (team_via) sayılmaz; ofis isteği reddederse ya da
 *   danışman ekipten ayrılırsa team_via silinir ve sıraya girer.
 * - Sıra hesaplanır, geri alınmaz: hesabı sonradan askıya alınan üye kontenjandan düşmez.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_KURUCU_LIMIT = 100;
const EC_KURUCU_DAYS = 365;

function ec_kurucu_list(): array
{
    return array_map('strval', (array) get_option('ec_kurucu', []));
}

function ec_kurucu_left(): int
{
    return max(0, EC_KURUCU_LIMIT - count(ec_kurucu_list()));
}

function ec_is_kurucu(int $agent_id): bool
{
    return isset(ec_kurucu_list()[$agent_id]);
}

function ec_kurucu_excluded(): array
{
    return array_map('intval', array_merge((array) get_option('ec_demo_agents', []), (array) get_option('ec_kurucu_haric', [])));
}

/** Aktif olmuş, henüz kurucu olmayan üyeleri sırayla kurucu yapar. Döner: yeni kurucu üye numaraları. */
function ec_kurucu_sweep(): array
{
    global $wpdb;
    $list = ec_kurucu_list();
    if (count($list) >= EC_KURUCU_LIMIT || get_transient('ec_kurucu_kilit')) {
        return [];
    }
    set_transient('ec_kurucu_kilit', 1, 60);
    $ex = array_merge(ec_kurucu_excluded(), array_map('intval', array_keys($list)), [0]);
    $rows = $wpdb->get_col('SELECT id FROM ' . ec_table('agents') . " WHERE status = 'active' AND kind IN ('ofis','insaat','danisman') AND (parent_id IS NULL OR parent_id = 0) AND team_via IS NULL AND id NOT IN (" . implode(',', $ex) . ') ORDER BY created_at, id LIMIT ' . (EC_KURUCU_LIMIT - count($list)));
    $new = [];
    foreach ($rows as $id) {
        $id = (int) $id;
        $r = ec_subscription_grant($id, [
            'name' => 'Kurucu Üye: Premium (12 ay ücretsiz)',
            'features' => ['listing', 'syndication', 'social', 'telegram'], // projeler hariç (ilk proje ayrıca 3 ay hediye: pricing.php)
            'quota' => 0,
            'days' => EC_KURUCU_DAYS,
            'note' => 'Kurucu üye #' . (count($list) + 1),
        ]);
        if (is_wp_error($r)) {
            continue;
        }
        $list[$id] = gmdate('Y-m-d H:i:s');
        update_option('ec_kurucu', $list, false);
        $new[] = $id;
        $a = ec_agent($id);
        if ($a && !empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
            ec_tg_send($a['telegram_chat_id'], "🏅 <b>AdaCasa Kurucu Üyesi oldunuz</b> (#" . count($list) . ")\n\n12 ay boyunca Premium paket ücretsiz: sınırsız ilan, diğer ilan sitelerine aktarım, Facebook/Instagram otomatik paylaşım ve Telegram'dan ilan. Taahhüt yok, kart istenmez. Süre bitmeden 30 gün önce haber veririz; devam etmek isterseniz o gün geçerli paket fiyatları uygulanır.");
        }
        ec_notify_admin('🏅 Yeni kurucu üye #' . count($list) . ': ' . ($a['name'] ?? $id) . ' (kalan kontenjan ' . ec_kurucu_left() . ')', '', false);
    }
    delete_transient('ec_kurucu_kilit');
    return $new;
}

add_action('ec_alerts_hourly', 'ec_kurucu_sweep');
add_action('admin_init', function () {
    if (current_user_can('manage_options') && !get_transient('ec_kurucu_tarandi')) {
        set_transient('ec_kurucu_tarandi', 1, 5 * MINUTE_IN_SECONDS);
        ec_kurucu_sweep();
    }
});
