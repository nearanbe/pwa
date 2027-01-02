<?php
/**
 * Projelerin Facebook / Instagram paylaşımı (1.59.0).
 *
 * - Proje ilk kez yayına girince: "Yeni proje" gönderisi
 * - İnşaat günlüğüne yeni not eklenince: "İnşaattan haber" gönderisi (proje başına 7 günde en çok bir)
 * Paylaşım sitenin hesaplarına (site_auto açıksa) ve firmanın kendi hesaplarına (paketi sosyal paylaşım içeriyorsa
 * ve otomatik paylaşım açıksa) yapılır. Demo ve "(Deneme)/(Test)" projeler paylaşılmaz.
 * Durum `ec_pj_social_seen` [proje => [pub, upd]] seçeneğinde; ilk kurulumda mevcut projeler "görülmüş" sayılır
 * (eski projeler toplu paylaşılmasın).
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', function () {
    if (get_option('ec_pj_social_v1')) {
        return;
    }
    global $wpdb;
    $seen = [];
    foreach ($wpdb->get_results('SELECT * FROM ' . ec_table('projects'), ARRAY_A) as $r) {
        $seen[(int) $r['id']] = ec_pj_social_state($r);
    }
    update_option('ec_pj_social_seen', $seen, false);
    update_option('ec_pj_social_v1', 1, false);
});

/** [yayında mı, son günlük notunun imzası, not sayısı] */
function ec_pj_social_state(array $r): array
{
    $ups = !empty($r['updates']) ? (array) json_decode((string) $r['updates'], true) : [];
    $top = $ups[0] ?? null;
    return [
        'pub' => $r['status'] === 'published' ? 1 : 0,
        'upd' => $top ? md5(($top['d'] ?? '') . '|' . ($top['tr'] ?? '') . '|' . ($top['en'] ?? '') . '|' . ($top['ru'] ?? '')) : '',
        'n' => count($ups),
    ];
}

function ec_pj_social_eligible(array $r): bool
{
    return $r['status'] === 'published' && ($r['source'] ?? '') !== 'demo'
        && !preg_match('/\((deneme|test|тест)\)/iu', (string) $r['name'])
        && (empty($r['agent_id']) || !in_array((int) $r['agent_id'], array_map('intval', (array) get_option('ec_demo_agents', [])), true));
}

add_action('ec_project_changed', function (int $id) {
    if (!get_option('ec_pj_social_v1')) {
        return;
    }
    $r = ec_project_row($id);
    if (!$r) {
        return;
    }
    $seen = (array) get_option('ec_pj_social_seen', []);
    $old = $seen[$id] ?? ['pub' => 0, 'upd' => '', 'n' => 0];
    $now = ec_pj_social_state($r);
    $kind = null;
    if ($now['pub'] && !$old['pub']) {
        $kind = 'new';
    } elseif ($now['pub'] && $now['upd'] !== '' && $now['upd'] !== $old['upd'] && $now['n'] >= (int) $old['n']) {
        $kind = 'log';
    }
    $seen[$id] = $now;
    update_option('ec_pj_social_seen', $seen, false);
    if ($kind && ec_pj_social_eligible($r) && !wp_next_scheduled('ec_pj_social_post', [$id, $kind])) {
        // Firma fotoğrafları ve notu düzeltebilsin diye 10 dk sonra paylaşılır
        wp_schedule_single_event(time() + 10 * MINUTE_IN_SECONDS, 'ec_pj_social_post', [$id, $kind]);
    }
}, 40);

add_action('ec_pj_social_post', function (int $id, string $kind) {
    ec_pj_social_post($id, $kind);
}, 10, 2);

/** Gönderi metni */
function ec_pj_social_caption(array $p, string $kind, string $network, ?array $owner): string
{
    $site = preg_replace('~^https?://(www\.)?~', '', untrailingslashit(home_url()));
    $loc = trim(($p['district'] ? $p['district'] . ', ' : '') . $p['city_name']);
    $out = [];
    foreach (['tr', 'en'] as $l) {
        $pl = $l === 'tr' ? $p : (ec_project_get((int) $p['id'], $l) ?: $p);
        $lines = [];
        if ($kind === 'log') {
            $u = $pl['updates'][0] ?? [];
            $note = (string) (($u[$l] ?? '') ?: ($u['en'] ?? '') ?: ($u['tr'] ?? ''));
            $lines[] = ($l === 'tr' ? '🏗 İnşaattan haber: ' : '🏗 Construction update: ') . $pl['name'];
            $lines[] = '📍 ' . $loc;
            if (isset($u['pct']) && $u['pct'] !== null) {
                $lines[] = ($l === 'tr' ? '📊 İlerleme: %' : '📊 Progress: ') . (int) $u['pct'] . ($l === 'tr' ? '' : '%');
            }
            if ($note !== '') {
                $lines[] = '📝 ' . $note;
            }
        } else {
            $lines[] = ($l === 'tr' ? '🆕 Yeni proje: ' : '🆕 New project: ') . $pl['name'];
            $lines[] = '📍 ' . $loc . ($pl['developer'] ? ' · ' . $pl['developer'] : '');
            if ($pl['price_min_gbp']) {
                $lines[] = ($l === 'tr' ? '💰 £' . number_format((float) $pl['price_min_gbp'], 0, ',', '.') . '’den başlayan fiyatlarla' : '💰 From £' . number_format((float) $pl['price_min_gbp'], 0, '.', ','));
            }
            if ($pl['delivery_date']) {
                $lines[] = ($l === 'tr' ? '🔑 Teslim: ' : '🔑 Delivery: ') . substr((string) $pl['delivery_date'], 0, 7);
            }
            $types = array_filter(array_column((array) $pl['unit_types'], 'type'));
            if ($types) {
                $lines[] = '🏠 ' . implode(' · ', array_slice(array_unique($types), 0, 5));
            }
        }
        $out[] = implode("\n", $lines);
    }
    $sign = (string) ($owner['social_sign'] ?? '') ?: ($owner ? $owner['name'] . (!empty($owner['phone']) ? ' · 📞 ' . $owner['phone'] : '') : get_bloginfo('name'));
    $link = $network === 'instagram' ? $site . ' (link in bio)' : $p['url'];
    $tags = array_unique(array_filter([ec_social_tag('kktcemlak'), ec_social_tag('northcyprusproperty'), ec_social_tag('yeniproje'), ec_social_tag($p['city_name'])]));
    $txt = implode("\n\n— — —\n\n", $out) . "\n\n" . $sign . "\n👉 " . $link . "\n\n" . implode(' ', $tags);
    return $network === 'instagram' ? mb_substr($txt, 0, 2150) : $txt;
}

/** @return array sonuçlar [hesap/ağ => 'ok'|hata] */
function ec_pj_social_post(int $id, string $kind): array
{
    global $wpdb;
    $r = ec_project_row($id);
    if (!$r || !ec_pj_social_eligible($r) || !function_exists('ec_social_accounts')) {
        return [];
    }
    if ($kind === 'log') {
        $last = (array) get_option('ec_pj_social_last', []);
        if (!empty($last[$id]) && $last[$id] > time() - 7 * DAY_IN_SECONDS) {
            return ['skip' => '7 gün dolmadı'];
        }
    }
    $p = ec_project_get($id, 'tr');
    $s = ec_social_settings();
    $accs = $s['site_auto'] ? ec_social_accounts(0) : [];
    $agent = $r['agent_id'] ? ec_agent((int) $r['agent_id']) : null;
    if ($agent && !empty($agent['social_auto']) && ec_member_can($agent, 'social')) {
        $accs = array_merge($accs, ec_social_accounts((int) $agent['id']));
    }
    // Fotoğraflar: günlük notunda en yeni fotoğraflar (şantiye), yeni projede kapak + ilk fotoğraflar
    $paths = [];
    if ($kind === 'new' && $r['cover_path']) {
        $paths[] = $r['cover_path'];
    }
    $order = $kind === 'log' ? 'id DESC' : 'sort, id';
    foreach ($wpdb->get_col($wpdb->prepare('SELECT path FROM ' . ec_table('project_media') . " WHERE project_id = %d AND kind = 'photo' ORDER BY $order LIMIT 6", $id)) as $m) {
        $paths[] = $m;
    }
    if (!$paths && $r['cover_path']) {
        $paths[] = $r['cover_path'];
    }
    $urls = array_slice(array_values(array_filter(array_map('ec_social_jpeg', $paths))), 0, $kind === 'log' ? 4 : 6);
    $res = [];
    foreach ($accs as $a) {
        if ($a['status'] !== 'ok') {
            continue;
        }
        $owner = (int) $a['agent_id'] > 0 ? ec_agent((int) $a['agent_id']) : null;
        foreach (['facebook' => $a['fb_on'], 'instagram' => $a['ig_on'] && $a['ig_user_id']] as $net => $on) {
            if (!$on) {
                continue;
            }
            $cap = ec_pj_social_caption($p, $kind, $net, $owner);
            if ($net === 'instagram') {
                $x = ec_social_post_instagram($a, $cap, $urls);
            } else {
                $x = ec_pj_social_facebook($a, $cap, $urls, $p['url']);
            }
            $res[$a['page_name'] . '/' . $net] = is_wp_error($x) ? $x->get_error_message() : 'ok';
            if (!is_wp_error($x) && $owner && !empty($owner['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
                ec_tg_send($owner['telegram_chat_id'], '📣 ' . $p['name'] . ' ' . ($net === 'instagram' ? 'Instagram' : 'Facebook') . '’da paylaşıldı.' . (!empty($x['permalink']) ? "\n" . $x['permalink'] : ''));
            }
        }
    }
    $last = (array) get_option('ec_pj_social_last', []);
    $last[$id] = time();
    update_option('ec_pj_social_last', $last, false);
    $log = (array) get_option('ec_pj_social_log', []);
    array_unshift($log, ['t' => ec_now(), 'id' => $id, 'kind' => $kind, 'res' => $res]);
    update_option('ec_pj_social_log', array_slice($log, 0, 30), false);
    return $res;
}

/** Facebook sayfasına çok fotoğraflı (ya da bağlantılı) gönderi. @return array|WP_Error */
function ec_pj_social_facebook(array $acc, string $caption, array $photoUrls, string $link)
{
    $tok = ec_decrypt($acc['token_enc']);
    $params = ['message' => $caption, 'access_token' => $tok];
    if ($photoUrls) {
        foreach ($photoUrls as $i => $u) {
            $r = ec_graph('POST', $acc['page_id'] . '/photos', ['url' => $u, 'published' => 'false', 'access_token' => $tok], 60);
            if (is_wp_error($r)) {
                return $r;
            }
            $params["attached_media[$i]"] = wp_json_encode(['media_fbid' => $r['id']]);
        }
    } else {
        $params['link'] = $link;
    }
    $r = ec_graph('POST', $acc['page_id'] . '/feed', $params);
    if (is_wp_error($r)) {
        return $r;
    }
    $pl = ec_graph('GET', $r['id'], ['fields' => 'permalink_url', 'access_token' => $tok]);
    return ['id' => (string) $r['id'], 'permalink' => is_wp_error($pl) ? null : ($pl['permalink_url'] ?? null)];
}
