<?php
/**
 * Reels kuyruğu (1.17.0): Emlak → Reels. Video yüklenir, açıklama ve tarih-saat (KKTC saati) girilir;
 * zamanı gelince sitenin kendi sayfasına (★ Site olarak atanmış hesap) Instagram Reels ve Facebook Reels olarak paylaşılır.
 * Kayıtlar `ec_reels` seçeneğinde (dizi). 5 dakikada bir `ec_reels_tick`.
 * Instagram: /{ig}/media (REELS, video_url) → hazır olunca /{ig}/media_publish.
 * Facebook: /{page}/video_reels start → rupload.facebook.com (file_url) → finish (PUBLISHED).
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_reels_tz(): DateTimeZone
{
    return new DateTimeZone('Asia/Famagusta'); // KKTC saati (kışın UTC+2)
}

function ec_reels_all(): array
{
    $r = get_option('ec_reels', []);
    return is_array($r) ? $r : [];
}

function ec_reels_save_all(array $r): void
{
    update_option('ec_reels', array_values($r), false);
}

/** Sitenin kendi sayfası (agent_id = 0) */
function ec_reels_account(): ?array
{
    global $wpdb;
    $a = $wpdb->get_row('SELECT * FROM ' . ec_table('social_accounts') . " WHERE agent_id = 0 AND status = 'ok' ORDER BY id LIMIT 1", ARRAY_A);
    return $a ?: null;
}

function ec_reels_notify(string $text): void
{
    if (function_exists('ec_tg_send') && function_exists('ec_tg_settings')) {
        $chat = ec_tg_settings()['admin_chat'] ?? '';
        if ($chat) {
            ec_tg_send($chat, $text);
        }
    }
}

/* ---------- Zamanlayıcı ---------- */
add_action('init', function () {
    if (!wp_next_scheduled('ec_reels_tick')) {
        wp_schedule_event(time() + 90, 'ec_five', 'ec_reels_tick');
    }
});
add_action('ec_reels_tick', 'ec_reels_tick');

function ec_reels_tick(): void
{
    $all = ec_reels_all();
    if (!$all) {
        return;
    }
    $acc = ec_reels_account();
    $changed = false;
    foreach ($all as &$r) {
        if (($r['durum'] ?? '') !== 'bekliyor' || (int) $r['zaman'] > time()) {
            continue;
        }
        if (!$acc) {
            $r['hata'] = 'Sitenin Facebook sayfası bağlı değil (Emlak → Sosyal medya).';
            $changed = true;
            continue;
        }
        $tok = ec_decrypt($acc['token_enc']);
        if (!empty($r['ig']) && empty($r['ig_tamam']) && $acc['ig_user_id']) {
            ec_reels_step_ig($r, $acc, $tok);
        }
        if (!empty($r['fb']) && empty($r['fb_tamam'])) {
            ec_reels_step_fb($r, $acc, $tok);
        }
        $ig_ok = empty($r['ig']) || !empty($r['ig_tamam']);
        $fb_ok = empty($r['fb']) || !empty($r['fb_tamam']);
        if ($ig_ok && $fb_ok) {
            $r['durum'] = 'paylasildi';
            ec_reels_notify("🎬 Reels paylaşıldı: " . mb_substr($r['baslik'] ?: $r['aciklama'], 0, 60) . "\n" . trim(($r['ig_link'] ?? '') . "\n" . ($r['fb_link'] ?? '')));
        } elseif (($r['deneme'] ?? 0) >= 12) {
            $r['durum'] = 'hata';
            ec_reels_notify("⚠️ Reels paylaşılamadı: " . mb_substr($r['baslik'] ?: $r['aciklama'], 0, 60) . "\n" . ($r['hata'] ?? ''));
        }
        $changed = true;
    }
    unset($r);
    if ($changed) {
        ec_reels_save_all($all);
    }
}

function ec_reels_step_ig(array &$r, array $acc, string $tok): void
{
    $ig = $acc['ig_user_id'];
    if (empty($r['ig_kap'])) {
        $c = ec_graph('POST', "$ig/media", ['media_type' => 'REELS', 'video_url' => $r['video'], 'caption' => $r['aciklama'], 'share_to_feed' => 'true', 'access_token' => $tok], 60);
        if (is_wp_error($c)) {
            $r['hata'] = 'Instagram: ' . $c->get_error_message();
            $r['deneme'] = ($r['deneme'] ?? 0) + 1;
            return;
        }
        $r['ig_kap'] = $c['id'];
        return; // video işlenirken bir sonraki turda yayınlanır
    }
    $s = ec_graph('GET', $r['ig_kap'], ['fields' => 'status_code,status', 'access_token' => $tok]);
    if (is_wp_error($s)) {
        $r['hata'] = 'Instagram: ' . $s->get_error_message();
        $r['deneme'] = ($r['deneme'] ?? 0) + 1;
        return;
    }
    $st = $s['status_code'] ?? '';
    if ('ERROR' === $st || 'EXPIRED' === $st) {
        $r['hata'] = 'Instagram videoyu işleyemedi (' . ($s['status'] ?? $st) . '). Video MP4 (H.264), 9:16, 3–90 sn olmalı.';
        unset($r['ig_kap']);
        $r['deneme'] = ($r['deneme'] ?? 0) + 3;
        return;
    }
    if ('FINISHED' !== $st) {
        return; // hâlâ işleniyor
    }
    $p = ec_graph('POST', "$ig/media_publish", ['creation_id' => $r['ig_kap'], 'access_token' => $tok], 60);
    if (is_wp_error($p)) {
        $r['hata'] = 'Instagram yayın: ' . $p->get_error_message();
        $r['deneme'] = ($r['deneme'] ?? 0) + 1;
        return;
    }
    $r['ig_tamam'] = $p['id'];
    $l = ec_graph('GET', $p['id'], ['fields' => 'permalink', 'access_token' => $tok]);
    $r['ig_link'] = is_wp_error($l) ? '' : (string) ($l['permalink'] ?? '');
}

function ec_reels_step_fb(array &$r, array $acc, string $tok): void
{
    $page = $acc['page_id'];
    $s = ec_graph('POST', "$page/video_reels", ['upload_phase' => 'start', 'access_token' => $tok], 60);
    if (is_wp_error($s) || empty($s['video_id'])) {
        $r['hata'] = 'Facebook: ' . (is_wp_error($s) ? $s->get_error_message() : 'yükleme başlatılamadı');
        $r['deneme'] = ($r['deneme'] ?? 0) + 1;
        return;
    }
    $vid = $s['video_id'];
    $ver = ec_social_settings()['graph_ver'];
    $u = wp_remote_post('https://rupload.facebook.com/video-upload/' . $ver . '/' . $vid, [
        'timeout' => 120,
        'headers' => ['Authorization' => 'OAuth ' . $tok, 'file_url' => $r['video']],
    ]);
    $uj = is_wp_error($u) ? null : json_decode((string) wp_remote_retrieve_body($u), true);
    if (empty($uj['success'])) {
        $r['hata'] = 'Facebook video yükleme: ' . (is_wp_error($u) ? $u->get_error_message() : substr((string) wp_remote_retrieve_body($u), 0, 200));
        $r['deneme'] = ($r['deneme'] ?? 0) + 1;
        return;
    }
    $f = ec_graph('POST', "$page/video_reels", ['upload_phase' => 'finish', 'video_id' => $vid, 'video_state' => 'PUBLISHED', 'description' => $r['aciklama'], 'access_token' => $tok], 60);
    if (is_wp_error($f) || empty($f['success'])) {
        $r['hata'] = 'Facebook yayın: ' . (is_wp_error($f) ? $f->get_error_message() : 'onaylanmadı');
        $r['deneme'] = ($r['deneme'] ?? 0) + 1;
        return;
    }
    $r['fb_tamam'] = $vid;
    $r['fb_link'] = 'https://www.facebook.com/reel/' . $vid;
}

/* ---------- Yönetim sayfası: Emlak → Reels ---------- */
add_action('admin_menu', function () {
    add_submenu_page('ec-listings', 'Reels kuyruğu', 'Reels', 'manage_options', 'ec-reels', 'ec_admin_reels');
}, 16);

function ec_admin_reels(): void
{
    $acc = ec_reels_account();
    $tz = ec_reels_tz();
    echo '<div class="wrap"><h1>Reels kuyruğu</h1>';
    if (function_exists('ec_admin_notice')) {
        ec_admin_notice();
    } elseif ($m = get_transient('ec_admin_msg_' . get_current_user_id())) {
        delete_transient('ec_admin_msg_' . get_current_user_id());
        echo '<div class="notice notice-success"><p>' . wp_kses_post($m) . '</p></div>';
    }
    echo '<p>Videoyu yükleyin, açıklamayı yazın ve zamanı seçin. Zamanı gelince sitenin kendi sayfasına <b>Instagram Reels</b> ve <b>Facebook Reels</b> olarak paylaşılır (5 dakika içinde). Sonuç Telegram\'a bildirilir.</p>';
    echo $acc ? '<p>Hesap: <b>' . esc_html($acc['page_name']) . '</b>' . ($acc['ig_username'] ? ' · Instagram <b>@' . esc_html($acc['ig_username']) . '</b>' : ' · <b>Instagram bağlı değil</b>') . '</p>'
        : '<div class="notice notice-error"><p>Sitenin Facebook sayfası bağlı değil: <b>Emlak → Sosyal medya</b>’da sayfayı “★ Site” olarak atayın.</p></div>';

    $simdi = new DateTime('now', $tz);
    $simdi->modify('+1 hour')->setTime((int) $simdi->format('H'), 0);
    echo '<h2>Yeni Reels</h2><form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">' . wp_nonce_field('ec_reels_add', '_wpnonce', true, false)
        . '<input type="hidden" name="action" value="ec_reels_add"><table class="form-table">'
        . '<tr><th>Video</th><td><input type="file" name="video" accept="video/mp4,video/quicktime" required><p class="description">MP4 (telefonun kaydettiği video olur), dikey 9:16, 3–90 saniye, en çok ' . esc_html(size_format(wp_max_upload_size())) . '.</p></td></tr>'
        . '<tr><th>Kısa ad (sadece bu listede)</th><td><input name="baslik" class="regular-text" placeholder="ör. 60 saniyede ilan"></td></tr>'
        . '<tr><th>Açıklama</th><td><textarea name="aciklama" rows="9" class="large-text" required placeholder="Türkçe metin, altında kısa İngilizce, hashtag\'ler"></textarea><p class="description">Instagram en çok 2.200 karakter ve 30 hashtag kabul eder.</p></td></tr>'
        . '<tr><th>Paylaşım zamanı (KKTC saati)</th><td><input type="datetime-local" name="zaman" value="' . esc_attr($simdi->format('Y-m-d\TH:i')) . '" required></td></tr>'
        . '<tr><th>Nerede</th><td><label><input type="checkbox" name="ig" value="1" checked> Instagram</label> &nbsp; <label><input type="checkbox" name="fb" value="1" checked> Facebook</label></td></tr>'
        . '</table><p><button class="button button-primary">Kuyruğa ekle</button></p></form>';

    $all = ec_reels_all();
    usort($all, fn($a, $b) => (int) $a['zaman'] <=> (int) $b['zaman']);
    echo '<h2>Kuyruk</h2>';
    if (!$all) {
        echo '<p>Henüz Reels yok.</p></div>';
        return;
    }
    echo '<table class="widefat striped"><thead><tr><th>Zaman (KKTC)</th><th>Ad</th><th>Nerede</th><th>Durum</th><th></th></tr></thead><tbody>';
    $et = ['bekliyor' => '🕓 bekliyor', 'paylasildi' => '✅ paylaşıldı', 'hata' => '⚠️ hata', 'durduruldu' => '⏸ durduruldu'];
    foreach ($all as $r) {
        $z = (new DateTime('@' . (int) $r['zaman']))->setTimezone($tz)->format('d.m.Y H:i');
        $durum = $et[$r['durum']] ?? $r['durum'];
        if ('bekliyor' === $r['durum'] && (int) $r['zaman'] <= time()) {
            $durum = '⏳ paylaşılıyor';
        }
        $link = '';
        if (!empty($r['ig_link'])) {
            $link .= ' <a href="' . esc_url($r['ig_link']) . '" target="_blank">Instagram ↗</a>';
        }
        if (!empty($r['fb_link'])) {
            $link .= ' <a href="' . esc_url($r['fb_link']) . '" target="_blank">Facebook ↗</a>';
        }
        $btn = '';
        if (in_array($r['durum'], ['bekliyor', 'hata', 'durduruldu'], true)) {
            $btn .= ec_admin_form('ec_reels_now', '<input type="hidden" name="id" value="' . esc_attr($r['id']) . '">', 'Şimdi paylaş', 'button');
        }
        if ('bekliyor' === $r['durum'] && (int) $r['zaman'] > time()) {
            $btn .= ' ' . ec_admin_form('ec_reels_stop', '<input type="hidden" name="id" value="' . esc_attr($r['id']) . '">', 'Durdur', 'button');
        }
        echo '<tr><td>' . esc_html($z) . '</td><td><b>' . esc_html($r['baslik'] ?: mb_substr($r['aciklama'], 0, 40)) . '</b><br><a href="' . esc_url($r['video']) . '" target="_blank">video</a></td><td>'
            . (!empty($r['ig']) ? 'Instagram ' : '') . (!empty($r['fb']) ? 'Facebook' : '') . '</td><td>' . esc_html($durum) . $link
            . (!empty($r['hata']) && 'paylasildi' !== $r['durum'] ? '<br><small style="color:#b32d2e">' . esc_html($r['hata']) . '</small>' : '') . '</td><td>' . $btn . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

add_action('admin_post_ec_reels_add', function () {
    $p = ec_admin_check('ec_reels_add');
    if (empty($_FILES['video']['name'])) {
        ec_admin_back('ec-reels', 'Video seçilmedi.');
    }
    $ext = strtolower(pathinfo((string) $_FILES['video']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['mp4', 'mov', 'm4v'], true)) {
        ec_admin_back('ec-reels', 'Video MP4 ya da MOV olmalı.');
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $up = wp_handle_upload($_FILES['video'], ['test_form' => false, 'mimes' => ['mp4|m4v' => 'video/mp4', 'mov' => 'video/quicktime']]);
    if (!empty($up['error'])) {
        ec_admin_back('ec-reels', 'Video yüklenemedi: ' . esc_html($up['error']));
    }
    $z = DateTime::createFromFormat('Y-m-d\TH:i', (string) ($p['zaman'] ?? ''), ec_reels_tz());
    $all = ec_reels_all();
    $all[] = [
        'id' => wp_generate_password(10, false, false),
        'baslik' => sanitize_text_field($p['baslik'] ?? ''),
        'aciklama' => mb_substr(sanitize_textarea_field($p['aciklama'] ?? ''), 0, 2200),
        'video' => $up['url'],
        'dosya' => $up['file'],
        'zaman' => $z ? $z->getTimestamp() : time(),
        'ig' => !empty($p['ig']) ? 1 : 0,
        'fb' => !empty($p['fb']) ? 1 : 0,
        'durum' => 'bekliyor',
        'eklendi' => time(),
    ];
    ec_reels_save_all($all);
    ec_admin_back('ec-reels', 'Reels kuyruğa eklendi.');
});

add_action('admin_post_ec_reels_now', function () {
    $p = ec_admin_check('ec_reels_now');
    $all = ec_reels_all();
    foreach ($all as &$r) {
        if ($r['id'] === ($p['id'] ?? '')) {
            $r['zaman'] = time();
            $r['durum'] = 'bekliyor';
            $r['deneme'] = 0;
            unset($r['hata']);
        }
    }
    unset($r);
    ec_reels_save_all($all);
    wp_schedule_single_event(time() + 5, 'ec_reels_tick');
    ec_admin_back('ec-reels', 'Birkaç dakika içinde paylaşılacak. Sayfayı yenileyerek durumu görebilirsiniz.');
});

add_action('admin_post_ec_reels_stop', function () {
    $p = ec_admin_check('ec_reels_stop');
    $all = ec_reels_all();
    foreach ($all as &$r) {
        if ($r['id'] === ($p['id'] ?? '') && 'bekliyor' === $r['durum']) {
            $r['durum'] = 'durduruldu';
        }
    }
    unset($r);
    ec_reels_save_all($all);
    ec_admin_back('ec-reels', 'Durduruldu. İsterseniz "Şimdi paylaş" ile yeniden başlatabilirsiniz.');
});
