<?php
/**
 * Üye bildirimleri tek kural (1.66).
 * - Telefon bildirimi (AdaCasa uygulaması / tarayıcı): açık olan her cihaza, her zaman.
 * - Telegram: bağlıysa eskisi gibi.
 * - E-posta yedeği: ikisi de ulaşmadıysa gider (önemli bildirimler zaten her zaman e-postayla da gider).
 * Panel: Panelim → Bildirimler (aç / kapat / deneme gönder).
 * REST: GET me/notify · POST me/notify/test · POST push/off
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Gerçek adres mi? (demo üyelerin @example adreslerine e-posta gönderilmez) */
function ec_notify_mail_ok(?array $agent): bool
{
    return $agent && !empty($agent['email']) && is_email($agent['email']) && !preg_match('/@example\.(com|org|net)$/i', (string) $agent['email']);
}

function ec_notify_panel_url(array $agent, string $tab = 'bildirim'): string
{
    return add_query_arg('bolum', $tab, ec_url_section('panel', ec_member_lang((int) ($agent['wp_user_id'] ?? 0))));
}

/** Telefon bildirimi. @return int ulaşılan cihaz sayısı */
function ec_notify_push(array $agent, string $title, string $body, string $url, string $tag = ''): int
{
    if (!function_exists('ec_push_agent') || empty($agent['id'])) {
        return 0;
    }
    $body = trim(wp_strip_all_tags(html_entity_decode($body, ENT_QUOTES, 'UTF-8')));
    return ec_push_agent((int) $agent['id'], ['title' => mb_substr($title, 0, 100), 'body' => mb_substr($body, 0, 180), 'url' => $url, 'tag' => $tag ?: 'ec-n-' . md5($title)]);
}

/** Telegram mesajı gerçekten gitti mi? */
function ec_notify_tg(array $agent, string $html, array $buttons = []): bool
{
    if (empty($agent['telegram_chat_id']) || !function_exists('ec_tg_send') || !ec_tg_ready()) {
        return false;
    }
    return !is_wp_error(ec_tg_send($agent['telegram_chat_id'], $html, $buttons));
}

/**
 * E-posta yedeği: telefon bildirimi de Telegram da ulaşmadıysa gönderir.
 * ec_notify_hold() açıkken biriktirir; ec_notify_flush() üyeye tek e-posta yollar.
 */
function ec_notify_backup(array $agent, bool $reached, string $title, string $body, string $url): bool
{
    if ($reached || !ec_notify_mail_ok($agent)) {
        return false;
    }
    $body = trim(wp_strip_all_tags(html_entity_decode($body, ENT_QUOTES, 'UTF-8')));
    if (isset($GLOBALS['ec_notify_hold'])) {
        $GLOBALS['ec_notify_hold'][(int) $agent['id']][] = compact('agent', 'title', 'body', 'url');
        return true;
    }
    return ec_notify_backup_mail($agent, $title, $body . "\n\n" . $url);
}

function ec_notify_backup_mail(array $agent, string $subject, string $text): bool
{
    return (bool) wp_mail($agent['email'], get_bloginfo('name') . ': ' . strtok($subject, "\n"), $text
        . "\n\n--\nTelefonunuza bildirim ulaşmadığı için bu bilgi e-postayla gönderildi. Telefon bildirimlerini açmak için: " . ec_notify_panel_url($agent));
}

function ec_notify_hold(): void
{
    $GLOBALS['ec_notify_hold'] = [];
}

/** Biriken yedekleri üye başına tek e-postada gönderir */
function ec_notify_flush(string $subject): int
{
    $all = $GLOBALS['ec_notify_hold'] ?? [];
    unset($GLOBALS['ec_notify_hold']);
    $n = 0;
    foreach ($all as $items) {
        if (count($items) === 1) {
            $n += ec_notify_backup_mail($items[0]['agent'], $items[0]['title'], $items[0]['body'] . "\n\n" . $items[0]['url']) ? 1 : 0;
            continue;
        }
        $txt = implode("\n\n", array_map(fn($i) => $i['title'] . "\n" . $i['body'], $items));
        $n += ec_notify_backup_mail($items[0]['agent'], $subject, $txt . "\n\n" . $items[0]['url']) ? 1 : 0;
    }
    return $n;
}

/** Üç kanal birden: telefon + Telegram, ulaşmazsa e-posta. $html Telegram metni (boşsa başlık + gövde) */
function ec_notify_all(array $agent, string $title, string $body, string $url, array $buttons = [], string $tag = '', string $html = ''): void
{
    $p = ec_notify_push($agent, $title, $body, $url, $tag);
    $t = ec_notify_tg($agent, $html !== '' ? $html : '<b>' . ec_tg_esc($title) . "</b>\n" . ec_tg_esc($body), $buttons);
    ec_notify_backup($agent, $p > 0 || $t, $title, $body, $url);
}

/**
 * E-posta metninden telefon bildirimi: selamlama atlanır, ilk paragraf alınır, bağlantılar metinden çıkar.
 * Dokununca açılacak adres yalnız panel/site sayfası olabilir; işlem yapan imzalı bağlantılar asla kullanılmaz.
 */
function ec_notify_from_mail(array $agent, string $text, string $subject = ''): array
{
    $url = '';
    if (preg_match_all('~https?://[^\s<>"]+~', $text, $m)) {
        foreach ($m[0] as $u) {
            $u = rtrim($u, '.,;)');
            $p = wp_parse_url($u);
            parse_str((string) ($p['query'] ?? ''), $q);
            if (($p['host'] ?? '') === wp_parse_url(home_url(), PHP_URL_HOST) && !array_diff(array_keys($q), ['bolum', 'id', 'talep'])) {
                $url = $u;
                break;
            }
        }
    }
    $body = '';
    foreach (preg_split('/\n+/', $text) as $line) {
        $line = trim(preg_replace('~\s*https?://\S+~', '', $line));
        if ($line === '' || preg_match('/^Merhaba\b.{0,80},$/u', $line) || ($subject !== '' && str_contains($line, $subject) && mb_strlen($line) < mb_strlen($subject) + 6)) {
            continue;
        }
        $body = $line;
        break;
    }
    return ['body' => $body, 'url' => $url ?: ec_notify_panel_url($agent, 'ozet')];
}

function ec_notify_devices(int $agent_id): int
{
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('push_subs') . ' WHERE agent_id = %d', $agent_id));
}

add_action('rest_api_init', function () {
    register_rest_route(EC_NS, '/me/notify', [
        'methods' => 'GET',
        'permission_callback' => 'ec_rest_require_agent',
        'callback' => function () {
            $a = ec_current_agent();
            return ['devices' => ec_notify_devices((int) $a['id']), 'telegram' => !empty($a['telegram_chat_id']), 'email' => ec_notify_mail_ok($a)];
        },
    ]);

    // Deneme bildirimi: üyenin kendi cihazlarına
    register_rest_route(EC_NS, '/me/notify/test', [
        'methods' => 'POST',
        'permission_callback' => 'ec_rest_require_agent',
        'callback' => function () {
            $a = ec_current_agent();
            if (ec_rate_limited('pushtest', 10, HOUR_IN_SECONDS)) {
                return new WP_Error('ec_too_many', 'Çok fazla istek', ['status' => 429]);
            }
            $lang = ec_member_lang((int) $a['wp_user_id']);
            $n = ec_notify_push($a, ec_alert_t('test_title', $lang), ec_alert_t('test_body', $lang), ec_notify_panel_url($a), 'ec-test');
            return ['sent' => $n, 'devices' => ec_notify_devices((int) $a['id'])];
        },
    ]);

    // Bu cihazda üye bildirimlerini kapat (cihaz kendi anahtarıyla kanıtlar; fiyat/arama uyarıları etkilenmez)
    register_rest_route(EC_NS, '/push/off', [
        'methods' => 'POST',
        'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $r) {
            global $wpdb;
            $in = $r->get_json_params() ?: [];
            $row = ec_push_sub_auth($in['id'] ?? 0, $in['k'] ?? '');
            if (!$row) {
                return new WP_Error('ec_not_found', 'Cihaz bulunamadı', ['status' => 404]);
            }
            $wpdb->update(ec_table('push_subs'), ['agent_id' => null], ['id' => (int) $row['id']]);
            return ['ok' => true];
        },
    ]);
});
