<?php
/**
 * Çok dilli blog: her yazının bir dili vardır (yazı metası ec_post_lang; yoksa tr).
 *   Türkçe yazılar:  /{slug}/                (eski adresler değişmez)
 *   Diğer diller:    /{en|ru|de|ar}/blog/{slug}/
 *   Blog listesi:    /blog/ (tr) ve /{dil}/blog/ — yalnız o dildeki yazılar
 * REST: meta.ec_post_lang yazılabilir; /wp/v2/posts?ec_post_lang=en ile süzülür.
 * Yazılar genelde birbirinin çevirisi değildir (her dilde ayrı anahtar kelimeyle ayrı yazı), bu yüzden hreflang yalnız
 * aynı konuyu farklı dillerde anlatan yazılar 'ec_post_group' metasıyla (ör. "adabook") bağlandığında basılır;
 * dil düğmeleri de o gruptaki kardeş yazıya gider (1.49.4).
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_blog_langs(): array
{
    return array_values(array_diff(EC_LANGS, [EC_DEFAULT_LANG]));
}

function ec_post_lang($post = null): string
{
    $id = $post ? (is_object($post) ? (int) $post->ID : (int) $post) : (int) get_the_ID();
    $l = $id ? (string) get_post_meta($id, 'ec_post_lang', true) : '';
    return in_array($l, EC_LANGS, true) ? $l : EC_DEFAULT_LANG;
}

/** get_posts / WP_Query için dil süzgeci (meta_query) */
function ec_blog_lang_mq(string $lang): array
{
    if ($lang === EC_DEFAULT_LANG) {
        return ['relation' => 'OR', ['key' => 'ec_post_lang', 'compare' => 'NOT EXISTS'], ['key' => 'ec_post_lang', 'value' => EC_DEFAULT_LANG]];
    }
    return [['key' => 'ec_post_lang', 'value' => $lang]];
}

/** Dile göre blog listesi adresi */
function ec_blog_url(?string $lang = null): string
{
    $lang = $lang ?? ec_lang();
    if ($lang === EC_DEFAULT_LANG || !in_array($lang, EC_LANGS, true)) {
        $id = (int) get_option('page_for_posts');
        return $id ? get_permalink($id) : home_url('/blog/');
    }
    return home_url('/' . $lang . '/blog/');
}

add_action('init', function () {
    register_post_meta('post', 'ec_post_lang', [
        'type' => 'string',
        'single' => true,
        'default' => '',
        'show_in_rest' => ['schema' => ['enum' => array_merge([''], EC_LANGS)]],
        'auth_callback' => fn() => current_user_can('edit_posts'),
        'sanitize_callback' => fn($v) => in_array($v, EC_LANGS, true) ? $v : '',
    ]);
    register_post_meta('post', 'ec_post_group', [
        'type' => 'string',
        'single' => true,
        'default' => '',
        'show_in_rest' => true,
        'auth_callback' => fn() => current_user_can('edit_posts'),
        'sanitize_callback' => fn($v) => sanitize_title((string) $v),
    ]);
    $ls = implode('|', ec_blog_langs());
    $pfp = (int) get_option('page_for_posts');
    $list = $pfp ? 'page_id=' . $pfp : 'ec_blog=1';
    add_rewrite_rule("^($ls)/blog/?$", 'index.php?' . $list . '&ec_lang=$matches[1]', 'top');
    add_rewrite_rule("^($ls)/blog/page/([0-9]+)/?$", 'index.php?' . $list . '&ec_lang=$matches[1]&paged=$matches[2]', 'top');
    add_rewrite_rule("^($ls)/blog/([a-z0-9-]+)/?$", 'index.php?name=$matches[2]&ec_lang=$matches[1]', 'top');
}, 9);

add_filter('query_vars', fn($v) => array_merge($v, ['ec_blog']));

/** Yazı adresi: Türkçe değilse /{dil}/blog/{slug}/ */
add_filter('post_link', function ($url, $post, $leavename = false) {
    if ($post->post_type !== 'post' || !get_option('permalink_structure')) {
        return $url;
    }
    $l = ec_post_lang($post);
    if ($l === EC_DEFAULT_LANG) {
        return $url;
    }
    $slug = $leavename ? '%postname%' : $post->post_name;
    if ($slug === '') {
        return $url; // taslak, henüz kısa adı yok: ?p= adresi kalsın
    }
    return home_url('/' . $l . '/blog/' . $slug . '/');
}, 10, 3);

/** Ana sorgu: blog listesi, kategori/etiket/tarih arşivleri ve RSS yalnız geçerli dildeki yazıları gösterir */
add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() || !$q->is_main_query() || $q->is_singular()) {
        return;
    }
    if (!($q->is_home() || $q->is_archive() || $q->is_feed() || $q->is_search())) {
        return;
    }
    if ($q->is_post_type_archive() && $q->get('post_type') !== 'post') {
        return;
    }
    $lang = ec_lang(); // beslemelerde /{dil}/blog/feed/ kuralı ec_lang verir, yoksa Türkçe
    $mq = (array) $q->get('meta_query');
    $mq[] = ec_blog_lang_mq($lang);
    $q->set('meta_query', $mq);
});

/** /{dil}/blog/ listesinde WordPress'in /blog/'a yönlendirmesini kapat; yazı yanlış dil adresinden açılırsa doğrusuna 301 */
add_filter('redirect_canonical', function ($url) {
    if (get_query_var('ec_lang') && (is_home() || is_singular('post'))) {
        return false;
    }
    return $url;
}, 20);

add_action('template_redirect', function () {
    if (!is_singular('post') || is_preview() || is_feed() || (int) get_query_var('page') > 1 || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return;
    }
    $want = (string) parse_url(get_permalink(), PHP_URL_PATH);
    $have = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($want && get_option('permalink_structure') && untrailingslashit($want) !== untrailingslashit($have)) {
        $qs = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
        wp_safe_redirect(get_permalink() . ($qs ? '?' . $qs : ''), 301);
        exit;
    }
    // Türkçe olmayan yazıda arayüz dili yazının dili olsun
    if (!get_query_var('ec_lang') && ec_post_lang() !== EC_DEFAULT_LANG) {
        set_query_var('ec_lang', ec_post_lang());
    }
}, 1);

/** REST: /wp/v2/posts?ec_post_lang=en */
add_filter('rest_post_query', function ($args, WP_REST_Request $r) {
    $l = (string) $r->get_param('ec_post_lang');
    if (in_array($l, EC_LANGS, true)) {
        $args['meta_query'] = array_merge((array) ($args['meta_query'] ?? []), [ec_blog_lang_mq($l)]);
    }
    return $args;
}, 10, 2);

add_filter('rest_post_collection_params', function ($p) {
    $p['ec_post_lang'] = ['description' => 'Yazı dili (tr, en, ru, de, ar)', 'type' => 'string', 'enum' => EC_LANGS];
    return $p;
});

/* ------------------------------------------------------------------ *
 * Yönetim: dil sütunu, dil süzgeci, yazı düzenleyicide dil kutusu
 * ------------------------------------------------------------------ */

function ec_blog_lang_names(): array
{
    return ['tr' => '🇹🇷 Türkçe', 'en' => '🇬🇧 İngilizce', 'ru' => '🇷🇺 Rusça', 'de' => '🇩🇪 Almanca', 'ar' => '🇸🇦 Arapça'];
}

add_filter('manage_post_posts_columns', function ($c) {
    $out = [];
    foreach ($c as $k => $v) {
        $out[$k] = $v;
        if ($k === 'title') {
            $out['ec_lang'] = 'Dil';
        }
    }
    return $out;
});

add_action('manage_post_posts_custom_column', function ($col, $id) {
    if ($col === 'ec_lang') {
        echo esc_html(ec_blog_lang_names()[ec_post_lang($id)] ?? '');
    }
}, 10, 2);

add_action('restrict_manage_posts', function ($type) {
    if ($type !== 'post') {
        return;
    }
    $cur = sanitize_key($_GET['ec_post_lang'] ?? '');
    echo '<select name="ec_post_lang"><option value="">Tüm diller</option>';
    foreach (ec_blog_lang_names() as $l => $n) {
        echo '<option value="' . esc_attr($l) . '"' . selected($cur, $l, false) . '>' . esc_html($n) . '</option>';
    }
    echo '</select>';
});

add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() && $q->is_main_query() && ($q->get('post_type') ?: 'post') === 'post') {
        $l = sanitize_key($_GET['ec_post_lang'] ?? '');
        if (in_array($l, EC_LANGS, true)) {
            $q->set('meta_query', array_merge((array) $q->get('meta_query'), [ec_blog_lang_mq($l)]));
        }
    }
});

add_action('add_meta_boxes_post', function () {
    add_meta_box('ec_post_lang_box', 'Yazının dili', function ($post) {
        wp_nonce_field('ec_post_lang', 'ec_post_lang_nonce');
        $cur = ec_post_lang($post);
        echo '<select name="ec_post_lang_sel" style="width:100%">';
        foreach (ec_blog_lang_names() as $l => $n) {
            echo '<option value="' . esc_attr($l) . '"' . selected($cur, $l, false) . '>' . esc_html($n) . '</option>';
        }
        echo '</select><p class="description">Türkçe yazılar /yazi-adi/, diğerleri /en/blog/yazi-adi/ gibi kendi dil adresinde yayınlanır.</p>';
        echo '<p style="margin-top:10px"><label><strong>Dil grubu</strong><br><input type="text" name="ec_post_group_val" value="' . esc_attr((string) get_post_meta($post->ID, 'ec_post_group', true)) . '" style="width:100%" placeholder="ör. adabook"></label></p>'
            . '<p class="description">Aynı konuyu başka dillerde anlatan yazılara aynı grup adını yazın; dil düğmeleri birbirine gider.</p>';
    }, 'post', 'side', 'high');
});

add_action('save_post_post', function ($id) {
    if (!isset($_POST['ec_post_lang_nonce']) || !wp_verify_nonce($_POST['ec_post_lang_nonce'], 'ec_post_lang') || !current_user_can('edit_post', $id)) {
        return;
    }
    $l = sanitize_key($_POST['ec_post_lang_sel'] ?? '');
    if (in_array($l, EC_LANGS, true)) {
        update_post_meta($id, 'ec_post_lang', $l);
    }
    if (isset($_POST['ec_post_group_val'])) {
        $g = sanitize_title(wp_unslash($_POST['ec_post_group_val']));
        $g === '' ? delete_post_meta($id, 'ec_post_group') : update_post_meta($id, 'ec_post_group', $g);
    }
});

/**
 * Aynı dil grubundaki yayınlanmış yazılar: [dil => adres]. Grup yoksa ya da tek yazıysa boş dizi.
 * Her dilden bir yazı (en eski) alınır.
 */
function ec_blog_siblings($post = null): array
{
    $post = get_post($post);
    if (!$post || $post->post_type !== 'post') {
        return [];
    }
    $g = (string) get_post_meta($post->ID, 'ec_post_group', true);
    if ($g === '') {
        return [];
    }
    $ids = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 20, 'fields' => 'ids',
        'orderby' => 'date', 'order' => 'ASC', 'meta_key' => 'ec_post_group', 'meta_value' => $g, 'suppress_filters' => true]);
    $out = [];
    foreach ($ids as $id) {
        $l = ec_post_lang($id);
        if (!isset($out[$l])) {
            $out[$l] = get_permalink($id);
        }
    }
    $out[ec_post_lang($post)] = get_permalink($post);
    return count($out) > 1 ? $out : [];
}

/* ------------------------------------------------------------------ *
 * Arama motoru kalite kapısı: yayına çıkmadan önce denetim.
 * Google'ın "ölçekli içerik / ince içerik / yanlış dil" sinyali verebilecek yazılar yayınlanmaz.
 * ------------------------------------------------------------------ */

/** Metnin dilini kabaca tahmin eder: tr | en | de | ru | ar | '' */
function ec_blog_detect_lang(string $html): string
{
    $t = mb_strtolower(wp_strip_all_tags($html));
    $cyr = preg_match_all('/\p{Cyrillic}/u', $t);
    $ara = preg_match_all('/\p{Arabic}/u', $t);
    $lat = preg_match_all('/\p{Latin}/u', $t);
    $all = max(1, $cyr + $ara + $lat);
    if ($cyr / $all > 0.6) {
        return 'ru';
    }
    if ($ara / $all > 0.6) {
        return 'ar';
    }
    if ($lat / $all < 0.6) {
        return '';
    }
    $w = ' ' . preg_replace('/[^\p{L}]+/u', ' ', $t) . ' ';
    $score = [
        'tr' => substr_count($w, ' ve ') + substr_count($w, ' bir ') + substr_count($w, ' için ') + preg_match_all('/[ğış]/u', $t) / 5,
        'en' => substr_count($w, ' the ') + substr_count($w, ' and ') + substr_count($w, ' you '),
        'de' => substr_count($w, ' und ') + substr_count($w, ' die ') + substr_count($w, ' der ') + substr_count($w, ' sie '),
    ];
    arsort($score);
    return (string) array_key_first($score);
}

function ec_blog_word_count(string $html): int
{
    $t = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($html)));
    return $t === '' ? 0 : count(explode(' ', $t));
}

/** Yayın öncesi denetim; sorun listesi döner (boşsa yayınlanabilir) */
function ec_blog_quality_issues(int $id, string $title, string $content, string $lang, int $thumb): array
{
    $err = [];
    $det = ec_blog_detect_lang($title . ' ' . $content);
    if ($det && $det !== $lang) {
        $err[] = sprintf('Yazının dili "%s" işaretli ama metin "%s" görünüyor (ec_post_lang meta değerini düzeltin).', $lang, $det);
    }
    $min = $lang === 'ar' ? 600 : 700;
    $wc = ec_blog_word_count($content);
    if ($wc < $min) {
        $err[] = sprintf('Metin çok kısa (%d kelime; en az %d). İnce içerik arama motorlarında olumsuz puan alır.', $wc, $min);
    }
    if (!$thumb) {
        $err[] = 'Öne çıkan görsel (featured_media) yok.';
    }
    if (preg_match('/\b(casino|kumar|bahis|kasino|казино|букмекер\w*|ставк[аи] на спорт|كازينو|قمار)\b/iu', wp_strip_all_tags($title . ' ' . $content))) {
        $err[] = 'Yasaklı konu (kumar/casino) geçiyor.';
    }
    global $wpdb;
    $dup = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','future') AND post_title = %s AND ID <> %d LIMIT 1", $title, $id));
    if ($dup) {
        $err[] = sprintf('Aynı başlıkla yayında bir yazı var (#%d). Yinelenen içerik yayınlanmaz.', $dup);
    }
    // Başka dildeki blog yazısına bağlantı (çeviri değil, karıştırma sinyali)
    if (preg_match_all('#https?://(?:www\.)?adacasa\.com/(en|ru|de|ar)/blog/[a-z0-9-]+/?#i', $content, $m)) {
        foreach ($m[1] as $l2) {
            if (strtolower($l2) !== $lang) {
                $err[] = 'Başka dildeki blog yazısına bağlantı var; iç bağlantılar yazının kendi dilinde olmalı.';
                break;
            }
        }
    }
    return $err;
}

/**
 * REST ile kısa adı verilmiş yeni taslak: WordPress çekirdeği tanımsız id/post_parent alanlarını okuyup PHP uyarısı yazıyor.
 * Yeni yazıda ikisi de 0'dır; değer değişmez, yalnız uyarı kalkar.
 */
add_filter('rest_pre_insert_post', function ($prepared) {
    if (is_object($prepared) && !is_wp_error($prepared) && empty($prepared->ID)) {
        $prepared->id ??= 0;
        $prepared->post_parent ??= 0;
    }
    return $prepared;
}, 20);

add_filter('rest_pre_insert_post', function ($prepared, WP_REST_Request $r) {
    $new = $prepared->post_status ?? '';
    if (!in_array($new, ['publish', 'future'], true)) {
        return $prepared;
    }
    $id = (int) ($prepared->ID ?? 0);
    $old = $id ? get_post($id) : null;
    if ($old && in_array($old->post_status, ['publish', 'future'], true)) {
        return $prepared; // zaten yayında olan yazının düzenlemesi engellenmez
    }
    $meta = (array) $r->get_param('meta');
    $lang = in_array($meta['ec_post_lang'] ?? '', EC_LANGS, true) ? $meta['ec_post_lang'] : ($id ? ec_post_lang($id) : EC_DEFAULT_LANG);
    $title = (string) ($prepared->post_title ?? ($old->post_title ?? ''));
    $content = (string) ($prepared->post_content ?? ($old->post_content ?? ''));
    $thumb = (int) ($r->get_param('featured_media') ?: ($id ? get_post_thumbnail_id($id) : 0));
    $issues = ec_blog_quality_issues($id, $title, $content, $lang, $thumb);
    if ($issues) {
        return new WP_Error('ec_quality', 'Yayın durduruldu (arama motoru kalite denetimi): ' . implode(' | ', $issues), ['status' => 400, 'issues' => $issues]);
    }
    return $prepared;
}, 10, 2);

/* ------------------------------------------------------------------ *
 * Yayın sonrası: Telegram bildirimi + IndexNow (Bing, Yandex vb.)
 * ------------------------------------------------------------------ */

add_action('transition_post_status', function ($new, $old, $post) {
    if ($post->post_type === 'post' && $new === 'publish' && $old !== 'publish') {
        wp_schedule_single_event(time() + 60, 'ec_blog_published', [(int) $post->ID]);
    }
}, 10, 3);

add_action('ec_blog_published', function ($id) {
    $p = get_post($id);
    if (!$p || $p->post_status !== 'publish') {
        return;
    }
    $lang = ec_post_lang($p);
    $url = get_permalink($p);
    if (function_exists('ec_tg_settings') && function_exists('ec_tg_send') && ($chat = ec_tg_settings()['admin_chat'])) {
        $ozet = wp_html_excerpt(wp_strip_all_tags(get_the_excerpt($p)), 220, '…');
        $txt = "📝 <b>Yeni blog yazısı yayınlandı</b>\n" . (ec_blog_lang_names()[$lang] ?? $lang) . "\n\n<b>" . ec_tg_esc(html_entity_decode(get_the_title($p), ENT_QUOTES, 'UTF-8')) . "</b>\n" . ec_tg_esc(html_entity_decode($ozet, ENT_QUOTES, 'UTF-8')) . "\n\n" . $url;
        ec_tg_send($chat, $txt, [[['text' => '📖 Yazıyı aç', 'url' => $url]]]);
    }
    ec_indexnow_ping([$url, ec_blog_url($lang)]);
});

function ec_indexnow_key(): string
{
    $k = (string) get_option('ec_indexnow_key', '');
    if (!preg_match('/^[a-f0-9]{32}$/', $k)) {
        $k = bin2hex(random_bytes(16));
        update_option('ec_indexnow_key', $k, false);
    }
    return $k;
}

/** Anahtar dosyası: /{anahtar}.txt */
add_action('init', function () {
    $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (preg_match('/^([a-f0-9]{32})\.txt$/', $path, $m) && hash_equals((string) get_option('ec_indexnow_key', ''), $m[1])) {
        header('Content-Type: text/plain; charset=utf-8');
        echo $m[1];
        exit;
    }
}, 1);

function ec_indexnow_ping(array $urls): void
{
    $urls = array_values(array_unique(array_filter($urls)));
    if (!$urls || wp_get_environment_type() === 'local' || str_contains(home_url(), '127.0.0.1') || str_contains(home_url(), 'localhost')) {
        return;
    }
    $key = ec_indexnow_key();
    $host = wp_parse_url(home_url('/'), PHP_URL_HOST);
    $r = wp_remote_post('https://api.indexnow.org/indexnow', [
        'timeout' => 10,
        'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
        'body' => wp_json_encode(['host' => $host, 'key' => $key, 'keyLocation' => home_url('/' . $key . '.txt'), 'urlList' => $urls]),
    ]);
    update_option('ec_indexnow_last', ['t' => gmdate('c'), 'urls' => $urls, 'code' => is_wp_error($r) ? $r->get_error_message() : wp_remote_retrieve_response_code($r)], false);
}

/** Yeni yayınlanan ilan: 3 dk sonra (otomatik çeviri bittikten sonra) 5 dildeki adresi IndexNow'a (Bing, Yandex…) */
add_action('ec_listing_published', function (int $id) {
    if (!wp_next_scheduled('ec_indexnow_listing', [$id])) {
        wp_schedule_single_event(time() + 180, 'ec_indexnow_listing', [$id]);
    }
});
add_action('ec_indexnow_listing', function (int $id) {
    $r = function_exists('ec_listing_row') ? ec_listing_row($id) : null;
    if (!$r || ($r['source'] ?? '') === 'demo' || $r['status'] !== 'published') {
        return;
    }
    $urls = [];
    foreach (EC_LANGS as $l) {
        if ($x = ec_listing_get($id, $l)) {
            $urls[] = $x['url'];
        }
    }
    ec_indexnow_ping($urls);
});

/* ------------------------------------------------------------------ *
 * Boş dil blog listesi indekslenmesin (ince sayfa); dolunca kendiliğinden açılır
 * ------------------------------------------------------------------ */
add_filter('wp_robots', function ($r) {
    // Yalnız gerçek blog listesi (/{dil}/blog/): sitenin diğer dil sayfaları da WordPress'te "home" sayıldığı için ayrıca denetlenir
    $pfp = (int) get_option('page_for_posts');
    $isBlog = get_query_var('ec_blog') || ($pfp && (int) get_query_var('page_id') === $pfp);
    if ($isBlog && is_home() && get_query_var('ec_lang') && !have_posts()) {
        $r['noindex'] = true;
        $r['follow'] = true;
    }
    return $r;
});

/** Dil başına yayındaki yazı var mı (site haritası için) */
function ec_blog_lang_has_posts(string $lang): bool
{
    return (bool) get_posts(['numberposts' => 1, 'fields' => 'ids', 'meta_query' => ec_blog_lang_mq($lang)]);
}
