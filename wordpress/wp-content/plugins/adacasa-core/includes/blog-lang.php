<?php
/**
 * Çok dilli blog: her yazının bir dili vardır (yazı metası ec_post_lang; yoksa tr).
 *   Türkçe yazılar:  /{slug}/                (eski adresler değişmez)
 *   Diğer diller:    /{en|ru|de|ar}/blog/{slug}/
 *   Blog listesi:    /blog/ (tr) ve /{dil}/blog/ — yalnız o dildeki yazılar
 * REST: meta.ec_post_lang yazılabilir; /wp/v2/posts?ec_post_lang=en ile süzülür.
 * Yazılar birbirinin çevirisi değildir (her dilde ayrı anahtar kelimeyle ayrı yazı), bu yüzden yazılarda hreflang yok.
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
    $lang = $q->is_feed() ? EC_DEFAULT_LANG : ec_lang();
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
