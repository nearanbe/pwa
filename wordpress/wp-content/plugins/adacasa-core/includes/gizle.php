<?php
/**
 * Altyapı izlerini gizleme (kullanıcı kararı 21.12: ziyaretçi sayfanın kaynağında "WordPress" izleri görmesin).
 *
 * Sade adresler (kök klasörde göreli sembolik bağlar; nginx/Apache dosyayı doğrudan sunar, PHP çalışmaz):
 *   /medya/  = wp-content/uploads/
 *   /tema/   = wp-content/themes/<etkin tema>/
 *   /ek/     = wp-content/plugins/adacasa-core/
 *   /api/v1/ = wp-json/emlak/v1/ (routing.php'deki kural)
 *   /sitemap.xml, /sitemap-*.xml, /sitemap*.xsl = WordPress site haritası
 * Ön yüz HTML'i, akış, site haritası ve emlak REST yanıtları çıkışta bu adlarla yazılır.
 * Eski adresler çalışmaya devam eder (gönderilmiş e-postalar, dış sitelerdeki vitrin kodları, Telegram/n8n).
 * Geri almak: seçenek ec_gizle = 0.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_GIZLE_SURUM = '1';

function ec_gizle_acik(): bool
{
    return (string) get_option('ec_gizle', '1') !== '0';
}

/** Gizlenecek yol => sade yol (göreli; mutlak adresler de aynı parçayı içerir) */
function ec_gizle_harita(): array
{
    static $m = null;
    if ($m !== null) {
        return $m;
    }
    $content = '/' . trim(str_replace(ABSPATH, '', WP_CONTENT_DIR), '/');
    $tema = basename(get_stylesheet_directory());
    $ek = basename(EC_DIR);
    $m = [
        $content . '/uploads/' => '/medya/',
        $content . '/themes/' . $tema . '/' => '/tema/',
        $content . '/plugins/' . $ek . '/' => '/ek/',
        '/wp-json/emlak/v1/' => '/api/v1/',
        '/wp-sitemap' => '/sitemap',
    ];
    return $m;
}

/** Kök klasördeki sembolik bağlar: ad => hedef (ABSPATH'e göreli) */
function ec_gizle_baglar(): array
{
    $rel = static fn(string $p) => trim(str_replace(wp_normalize_path(ABSPATH), '', wp_normalize_path($p)), '/');
    return [
        'medya' => $rel(WP_CONTENT_DIR . '/uploads'),
        'tema' => $rel(get_stylesheet_directory()),
        'ek' => $rel(WP_PLUGIN_DIR . '/' . basename(EC_DIR)),
    ];
}

/** Bağları kurar; var olan gerçek dosya/klasöre dokunmaz. Sonuç: ad => durum */
function ec_gizle_bag_kur(): array
{
    $out = [];
    foreach (ec_gizle_baglar() as $ad => $hedef) {
        $yol = ABSPATH . $ad;
        if (is_link($yol)) {
            if (readlink($yol) === $hedef) {
                $out[$ad] = 'var';
                continue;
            }
            @unlink($yol);
        } elseif (file_exists($yol)) {
            $out[$ad] = 'çakışma (gerçek dosya/klasör var)';
            continue;
        }
        $out[$ad] = @symlink($hedef, $yol) ? 'kuruldu' : 'kurulamadı';
    }
    return $out;
}

/** Metindeki gizli yolları sade yollara çevirir (düz ve JSON kaçışlı biçimler) */
function ec_gizle_metin(string $s): string
{
    if ($s === '') {
        return $s;
    }
    $ara = $yaz = [];
    foreach (ec_gizle_harita() as $a => $b) {
        $ara[] = $a;
        $yaz[] = $b;
        $ara[] = str_replace('/', '\/', $a);
        $yaz[] = str_replace('/', '\/', $b);
    }
    $s = str_replace($ara, $yaz, $s);
    // betik etiketlerindeki çekirdek özniteliği
    return preg_replace('/\sdata-wp-strategy="[a-z]+"/', '', $s);
}

add_action('init', function () {
    if (!ec_gizle_acik()) {
        return;
    }
    // Site haritası: /sitemap.xml ve alt haritalar (çekirdeğin wp-sitemap kuralları da durur)
    add_rewrite_rule('^sitemap\.xml$', 'index.php?sitemap=index', 'top');
    add_rewrite_rule('^sitemap\.xsl$', 'index.php?sitemap-stylesheet=sitemap', 'top');
    add_rewrite_rule('^sitemap-index\.xsl$', 'index.php?sitemap-stylesheet=index', 'top');
    add_rewrite_rule('^sitemap-([a-z]+?)-([a-z\d_-]+?)-(\d+?)\.xml$', 'index.php?sitemap=$matches[1]&sitemap-subtype=$matches[2]&paged=$matches[3]', 'top');
    add_rewrite_rule('^sitemap-([a-z]+?)-(\d+?)\.xml$', 'index.php?sitemap=$matches[1]&paged=$matches[2]', 'top');
    if (get_option('ec_gizle_surum') !== EC_GIZLE_SURUM) {
        update_option('ec_gizle_surum', EC_GIZLE_SURUM, false);
        ec_gizle_bag_kur();
        update_option('ec_flush_rewrites', 1);
    }
}, 5);

/** Ön yüz çıktısı (sayfa, akış, site haritası) */
add_action('template_redirect', function () {
    if (!ec_gizle_acik() || is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }
    // /sitemap.xml artık doğrudan harita; çekirdeğin wp-sitemap.xml'e yönlendirmesi kapalı
    global $wp_sitemaps;
    if ($wp_sitemaps) {
        remove_filter('redirect_canonical', [$wp_sitemaps, 'redirect_sitemapxml'], 10);
    }
    $xsl = (string) get_query_var('sitemap-stylesheet') !== '';
    ob_start(static function ($html) use ($xsl) {
        $html = ec_gizle_metin((string) $html);
        return $xsl ? str_replace('WordPress', 'AdaCasa', $html) : $html;
    });
}, 0);

/** Tarayıcının önceden yükleme kuralları wp-admin/wp-content yollarını listeliyordu */
add_filter('wp_speculation_rules_configuration', fn($c) => ec_gizle_acik() ? null : $c);

/** Emlak REST yanıtlarındaki görsel/dosya adresleri */
add_filter('rest_pre_echo_response', function ($data, $server, $request) {
    if (!ec_gizle_acik() || !($request instanceof WP_REST_Request) || strpos($request->get_route(), '/emlak/') !== 0) {
        return $data;
    }
    $j = wp_json_encode($data);
    if (!is_string($j)) {
        return $data;
    }
    $yeni = json_decode(ec_gizle_metin($j));
    return $yeni === null ? $data : $yeni;
}, 10, 3);

/** Çekirdek, site haritası isteklerini kendi wp-sitemap adına yönlendiriyordu; sade adlar yerinde kalsın */
add_filter('redirect_canonical', function ($url) {
    if (!ec_gizle_acik() || (get_query_var('sitemap') === '' && get_query_var('sitemap-stylesheet') === '')) {
        return $url;
    }
    $yol = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    return preg_match('#^/sitemap[^/]*\.(xml|xsl)$#', $yol) ? false : $url;
}, 99);

add_filter('robots_txt', function ($txt) {
    if (!ec_gizle_acik()) {
        return $txt;
    }
    $txt = preg_replace('#^(Disallow: /wp-admin/|Allow: /wp-admin/admin-ajax\.php)\R?#m', '', (string) $txt);
    return str_replace(home_url('/wp-sitemap.xml'), home_url('/sitemap.xml'), $txt);
}, PHP_INT_MAX);
