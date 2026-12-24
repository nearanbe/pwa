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
 * - 1.58.0: kurucu yalnız danışman; ofis/inşaat → ec_lansman_firma (aynı 12 ay, rozetsiz).
 * - 1.58.1: ekip danışmanları (ofis bağlantısıyla gelenler dahil) de kurucu olur; 1.57.0'daki team_via
 *   ve 'ekip danışmanları sayılmaz' kuralları kurucu için geçersiz.
 * - Sıra hesaplanır, geri alınmaz: hesabı sonradan askıya alınan üye kontenjandan düşmez.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_KURUCU_LIMIT = 100;
const EC_KURUCU_DAYS = 365;
const EC_FIRMA_LANSMAN_LIMIT = 100;

/*
 * 1.58.0 (kullanıcı kararı 20.12): kurucu üyelik (🏅 rozet) YALNIZ emlak danışmanlarına (ilk 100).
 * Ofis ve inşaat firmaları kurucu olmaz; ilk 100 firma yine 12 ay ücretsiz Premium alır (rozetsiz,
 * "lansman"; liste ec_lansman_firma). Firmalar ✔ Doğrulanmış rozetini belge onayıyla kazanır.
 */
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

function ec_firma_lansman_list(): array
{
    return array_map('strval', (array) get_option('ec_lansman_firma', []));
}

function ec_firma_lansman_left(): int
{
    return max(0, EC_FIRMA_LANSMAN_LIMIT - count(ec_firma_lansman_list()));
}

/** Üye 12 ay ücretsiz başlangıç paketini (kurucu ya da firma lansmanı) aldı mı? */
function ec_launch_member(int $agent_id): bool
{
    return ec_is_kurucu($agent_id) || isset(ec_firma_lansman_list()[$agent_id]);
}

/** Bu üyenin türü için ücretsiz 12 ay kontenjanı kaldı mı? */
function ec_launch_left_for(array $agent): int
{
    $k = $agent['kind'] ?? '';
    if ($k === 'danisman') {
        return ec_kurucu_left();
    }
    return in_array($k, ['ofis', 'insaat'], true) ? ec_firma_lansman_left() : 0;
}

function ec_kurucu_excluded(): array
{
    return array_map('intval', array_merge((array) get_option('ec_demo_agents', []), (array) get_option('ec_kurucu_haric', [])));
}

/** Aktif olmuş üyelere sırayla 12 ay ücretsiz Premium verir: danışman → kurucu, ofis/inşaat → firma lansmanı. */
function ec_kurucu_sweep(): array
{
    global $wpdb;
    if (get_transient('ec_kurucu_kilit')) {
        return [];
    }
    set_transient('ec_kurucu_kilit', 1, 60);
    $new = [];
    foreach ([
        // 1.58.1 (kullanıcı 20.12): ofis/inşaat ekibindeki danışmanlar da (bağlantıyla gelenler dahil) kurucu sırasına girer
        ['opt' => 'ec_kurucu', 'kinds' => "'danisman'", 'limit' => EC_KURUCU_LIMIT, 'kurucu' => true, 'team' => ''],
        ['opt' => 'ec_lansman_firma', 'kinds' => "'ofis','insaat'", 'limit' => EC_FIRMA_LANSMAN_LIMIT, 'kurucu' => false, 'team' => ' AND (parent_id IS NULL OR parent_id = 0) AND team_via IS NULL'],
    ] as $g) {
        $list = array_map('strval', (array) get_option($g['opt'], []));
        if (count($list) >= $g['limit']) {
            continue;
        }
        $ex = array_merge(ec_kurucu_excluded(), array_map('intval', array_keys(ec_kurucu_list())), array_map('intval', array_keys(ec_firma_lansman_list())), [0]);
        $rows = $wpdb->get_col('SELECT id FROM ' . ec_table('agents') . " WHERE status = 'active' AND kind IN ({$g['kinds']}){$g['team']} AND id NOT IN (" . implode(',', $ex) . ') ORDER BY created_at, id LIMIT ' . ($g['limit'] - count($list)));
        foreach ($rows as $id) {
            $id = (int) $id;
            $no = count($list) + 1;
            $r = ec_subscription_grant($id, [
                'name' => $g['kurucu'] ? 'Kurucu Üye: Premium (12 ay ücretsiz)' : 'Lansman: Premium (12 ay ücretsiz)',
                'features' => ['listing', 'syndication', 'social', 'telegram'], // projeler hariç (ilk proje ayrıca 3 ay hediye: pricing.php)
                'quota' => 0,
                'days' => EC_KURUCU_DAYS,
                'note' => ($g['kurucu'] ? 'Kurucu üye #' : 'Firma lansmanı #') . $no,
            ]);
            if (is_wp_error($r)) {
                continue;
            }
            $list[$id] = gmdate('Y-m-d H:i:s');
            update_option($g['opt'], $list, false);
            $new[] = $id;
            $a = ec_agent($id);
            if ($a) {
                $kTxt = ($g['kurucu'] ? "🏅 <b>AdaCasa Kurucu Üyesi oldunuz</b> (#$no)\n\n" : "🎉 <b>AdaCasa'ya hoş geldiniz</b>\n\nİlk 100 firmadansınız: ") . "12 ay boyunca Premium paket ücretsiz: sınırsız ilan, diğer ilan sitelerine aktarım, Facebook/Instagram otomatik paylaşım ve Telegram'dan ilan. Taahhüt yok, kart istenmez. Süre bitmeden 30 gün önce haber veririz; devam etmek isterseniz o gün geçerli paket fiyatları uygulanır." . ($g['kurucu'] ? '' : "\n\nFirmanızın ✔ Doğrulanmış rozeti için Panelim → Profil bölümünden belgenizi yükleyebilirsiniz.");
                // e-posta yedeği yok: "Paketiniz tanımlandı" e-postası zaten gidiyor
                ec_notify_push($a, $g['kurucu'] ? "🏅 AdaCasa Kurucu Üyesi oldunuz (#$no)" : "🎉 AdaCasa'ya hoş geldiniz", (string) preg_replace('/^.*?\n+/', '', $kTxt), ec_notify_panel_url($a, 'paket'), 'ec-kurucu');
                ec_notify_tg($a, $kTxt);
            }
            ec_notify_admin(($g['kurucu'] ? '🏅 Yeni kurucu danışman #' : '🎉 Yeni lansman firması #') . $no . ': ' . ($a['name'] ?? $id) . ' (kalan ' . ($g['limit'] - count($list)) . ')', '', false);
        }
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
