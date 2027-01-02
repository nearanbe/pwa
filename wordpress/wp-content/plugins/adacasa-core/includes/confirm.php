<?php
/**
 * İlan teyidi (1.4, 1.26: 2 ayda bir / 3 gün): yayındaki ilan 60 günde bir "Hâlâ satışta/kirada mı?" diye ilan sahibine sorulur.
 *
 * - Soru Telegram'dan düğmelerle ([✅ Evet] [🏷 Satıldı/Kiralandı] [⏸ Yayından kaldır]) gider; Telegram bağlı değilse
 *   e-postayla imzalı bağlantılar da gider (/?ec_cf=İLAN&a=yes|sold|off&t=İMZA); ikisi birlikte.
 * - 3 gün cevap gelmezse ilan pasife alınır, ilan sahibine Telegram ve e-postayla haber verilir (tek dokunuşla yeniden yayın).
 * - Sahibinin ilanı panelden düzenlemesi / "Hâlâ güncel" demesi de teyit sayılır (confirmed_at).
 * - İlan sayfasında "İlan sahibi X gün önce teyit etti" yazar.
 * - Demo ilanlar ve demo ofisler sorulmaz.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_CONFIRM_DAYS = 60;
const EC_CONFIRM_GRACE = 3;

function ec_confirm_sig(int $id, string $a): string
{
    return substr(hash_hmac('sha256', 'cf|' . $id . '|' . $a, wp_salt('nonce')), 0, 24);
}

function ec_confirm_link(int $id, string $a): string
{
    return add_query_arg(['ec_cf' => $id, 'a' => $a, 't' => ec_confirm_sig($id, $a)], home_url('/'));
}

/** Teyit cevabını uygular. $a = yes | sold | off. @return string kullanıcıya gösterilecek metin */
function ec_confirm_apply(int $id, string $a): string
{
    global $wpdb;
    $row = ec_listing_row($id);
    if (!$row) {
        return 'İlan bulunamadı.';
    }
    if ($a === 'yes') {
        if ($row['status'] === 'passive' && $row['confirm_asked_at'] && !$row['hold_office_id']) {
            // Cevap gecikti ve ilan pasife alınmıştı: yeniden yayına al
            ec_listing_update($id, ['status' => 'published']);
        }
        $wpdb->update(ec_table('listings'), ['confirmed_at' => ec_now(), 'confirm_asked_at' => null], ['id' => $id]);
        return "✅ Teşekkürler! #$id güncel olarak işaretlendi ve yayında. 2 ay sonra tekrar soracağız.";
    }
    if ($a === 'sold') {
        ec_listing_update($id, ['status' => 'sold']);
        $wpdb->update(ec_table('listings'), ['confirm_asked_at' => null], ['id' => $id]);
        return "🏷 #$id " . ($row['mode'] === 'sale' ? 'satıldı' : 'kiralandı') . ' olarak işaretlendi.';
    }
    if ($a === 'off') {
        ec_listing_update($id, ['status' => 'passive']);
        $wpdb->update(ec_table('listings'), ['confirm_asked_at' => null], ['id' => $id]);
        return "⏸ #$id yayından kaldırıldı. Panelden ya da Telegram'dan (/duzenle $id) yeniden yayınlayabilirsiniz.";
    }
    return 'Geçersiz işlem.';
}

function ec_confirm_is_demo(array $row, ?array $agent): bool
{
    return $row['source'] === 'demo' || !$agent || preg_match('/@example\.(com|org|net)$/i', (string) ($agent['email'] ?? ''));
}

/** Teyit sorusunu gönderir */
function ec_confirm_ask(array $row, bool $push = true): bool
{
    global $wpdb;
    $agent = $row['agent_id'] ? ec_agent((int) $row['agent_id']) : null;
    if (ec_confirm_is_demo($row, $agent)) {
        $wpdb->update(ec_table('listings'), ['confirmed_at' => ec_now()], ['id' => $row['id']]); // demo: sormadan ertele
        return false;
    }
    $lang = ec_member_lang((int) $agent['wp_user_id']);
    $it = ec_listings_present([$row], $lang)[0];
    $soldWord = $row['mode'] === 'sale' ? 'Satıldı' : 'Kiralandı';
    $still = $row['mode'] === 'sale' ? 'hâlâ satışta' : 'hâlâ kiralık';
    $sent = false;
    if (!empty($agent['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        $r = ec_tg_send($agent['telegram_chat_id'], "🔎 <b>#{$row['id']} nolu ilanınız aktif mi?</b> ({$still} mı?)\n" . ec_tg_esc($it['title']) . "\n" . $it['url'] . "\n\nAlıcılara yalnızca güncel ilanları gösteriyoruz. " . EC_CONFIRM_GRACE . ' gün içinde cevap gelmezse ilan pasife alınır.', [
            [['text' => '✅ Evet, güncel', 'callback_data' => 'cfy:' . $row['id']], ['text' => '🏷 ' . $soldWord, 'callback_data' => 'cfs:' . $row['id']]],
            [['text' => '⏸ Yayından kaldır', 'callback_data' => 'cfo:' . $row['id']]],
        ]);
        $sent = !is_wp_error($r);
    }
    $tgSent = $sent;
    if ($push) {
        ec_confirm_push($agent, [(int) $row['id'] => $it['title']]);
    }
    if (!empty($agent['email'])) {
        $sent = (bool) wp_mail($agent['email'], get_bloginfo('name') . ": #{$row['id']} nolu ilanınız aktif mi?",
            "Merhaba {$agent['name']},\n\n#{$row['id']} {$it['title']}\n{$it['url']}\n\nAlıcılara yalnızca güncel ilanları gösteriyoruz. Lütfen tek tıkla cevap verin:\n\n"
            . "✅ Evet, güncel: " . ec_confirm_link((int) $row['id'], 'yes') . "\n"
            . "🏷 $soldWord: " . ec_confirm_link((int) $row['id'], 'sold') . "\n"
            . "⏸ Yayından kaldır: " . ec_confirm_link((int) $row['id'], 'off') . "\n\n"
            . EC_CONFIRM_GRACE . " gün içinde cevap gelmezse ilan pasife alınır; tek tıkla yeniden yayınlayabilirsiniz.\n\nİpucu: Telegram'ı bağlarsanız bu soru tek dokunuşla cevaplanır: " . add_query_arg('bolum', 'telegram', ec_url_section('panel', $lang)));
    }
    $wpdb->update(ec_table('listings'), ['confirm_asked_at' => ec_now()], ['id' => $row['id']]);
    return $sent || $tgSent;
}

/** Telefon bildirimi: üyeye tek bildirim; dokununca İlanlarım açılır ("Hâlâ güncel" düğmesi orada) */
function ec_confirm_push(array $agent, array $items): void
{
    $one = count($items) === 1;
    ec_notify_push($agent, $one ? '🔎 #' . array_key_first($items) . ' nolu ilanınız aktif mi?' : '🔎 ' . count($items) . ' ilanınız hâlâ aktif mi?',
        ($one ? reset($items) . '. ' : '') . 'Dokunup “Hâlâ güncel” deyin. ' . EC_CONFIRM_GRACE . ' gün içinde cevap gelmezse pasife alınır.', ec_notify_panel_url($agent, 'ilanlar'), 'ec-teyit');
}

/** Saatlik: soruları gönder, süresi geçenleri pasife al. @return array [sorulan, pasife alınan] */
function ec_confirm_run(): array
{
    global $wpdb;
    $t = ec_table('listings');
    $asked = 0;
    $off = 0;
    $due = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $t WHERE status IN ('published','mls') AND confirm_asked_at IS NULL AND COALESCE(confirmed_at, published_at, created_at) < DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY) ORDER BY id LIMIT 100",
        EC_CONFIRM_DAYS
    ), ARRAY_A);
    $push = [];
    foreach ($due as $row) {
        if (ec_confirm_ask($row, false)) {
            $asked++;
            $push[(int) $row['agent_id']][(int) $row['id']] = (string) (ec_listings_present([$row], 'tr')[0]['title'] ?? '');
        }
    }
    foreach ($push as $aid => $items) {
        if ($a = ec_agent($aid)) {
            ec_confirm_push($a, $items);
        }
    }
    $late = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $t WHERE status IN ('published','mls') AND confirm_asked_at IS NOT NULL AND confirm_asked_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY) ORDER BY id LIMIT 100",
        EC_CONFIRM_GRACE
    ), ARRAY_A);
    foreach ($late as $row) {
        ec_listing_update((int) $row['id'], ['status' => 'passive']);
        $off++;
        $agent = $row['agent_id'] ? ec_agent((int) $row['agent_id']) : null;
        if ($agent) {
            $it = ec_listings_present([$row], 'tr')[0];
            $tgMsg = "⏸ <b>#{$row['id']} nolu ilanınız pasif duruma alınmıştır.</b>\n" . ec_tg_esc($it['title']) . "\n\n" . EC_CONFIRM_GRACE . " gün içinde “aktif mi?” sorusuna cevap gelmedi. İlan hâlâ aktifse lütfen aşağıdaki düğmeyle bildirin; hemen yeniden yayına girer.";
            $msg = "⏸ #{$row['id']} nolu ilanınız pasif duruma alınmıştır.\n{$it['title']}\n\n" . EC_CONFIRM_GRACE . " gün içinde teyit gelmedi. İlan hâlâ aktifse lütfen bildirin; tek tıkla yeniden yayına alın: " . ec_confirm_link((int) $row['id'], 'yes');
            if (!empty($agent['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
                ec_tg_send($agent['telegram_chat_id'], $tgMsg, [[['text' => '✅ İlan aktif, yeniden yayınla', 'callback_data' => 'cfy:' . $row['id']]], [['text' => '🏷 Satıldı / Kiralandı', 'callback_data' => 'cfs:' . $row['id']]]]);
            }
            ec_notify_member($agent, "#{$row['id']} nolu ilanınız pasif duruma alınmıştır", $msg, false);
            ec_notify_push($agent, "⏸ #{$row['id']} nolu ilanınız pasife alındı", $it['title'] . '. İlan hâlâ aktifse dokunup “Yayına gönder” düğmesine basın.', ec_notify_panel_url($agent, 'ilanlar'), 'ec-pasif-' . $row['id']);
        }
    }
    return [$asked, $off];
}
add_action('ec_alerts_hourly', 'ec_confirm_run');

/* E-postadaki bağlantılar */
add_action('template_redirect', function () {
    if (!isset($_GET['ec_cf'], $_GET['a'], $_GET['t'])) {
        return;
    }
    $id = absint($_GET['ec_cf']);
    $a = sanitize_key(wp_unslash($_GET['a']));
    $ok = in_array($a, ['yes', 'sold', 'off'], true) && hash_equals(ec_confirm_sig($id, $a), sanitize_text_field(wp_unslash($_GET['t'])));
    nocache_headers();
    header('X-Robots-Tag: noindex');
    $msg = $ok ? ec_confirm_apply($id, $a) : 'Bağlantı geçersiz.';
    wp_die('<p style="font-size:18px">' . esc_html($msg) . '</p><p><a href="' . esc_url(ec_url_section('panel', 'tr')) . '">Panelim →</a></p>', esc_html(get_bloginfo('name')), ['response' => 200]);
});

/* Panel: "Hâlâ güncel" düğmesi ve ilan sahibinin düzenlemesi teyit sayılır */
add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/listings/(?P<id>\d+)/confirm', [
        'methods' => 'POST',
        'permission_callback' => 'ec_rest_own_listing',
        'callback' => function (WP_REST_Request $r) {
            return ['ok' => true, 'message' => ec_confirm_apply((int) $r['id'], 'yes')];
        },
    ]);
});
add_filter('rest_request_after_callbacks', function ($res, $handler, $req) {
    if ($req instanceof WP_REST_Request && $req->get_method() === 'PATCH' && preg_match('~^/' . preg_quote(EC_NS, '~') . '/listings/(\d+)$~', $req->get_route(), $m) && !is_wp_error($res)) {
        global $wpdb;
        $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('listings') . " SET confirmed_at = %s, confirm_asked_at = NULL WHERE id = %d AND status IN ('published','mls')", ec_now(), (int) $m[1])); // yayındaki ya da yalnız havuzdaki ilan
    }
    return $res;
}, 10, 3);
