<?php
/**
 * Sade dosya adresleri: /dosya/AdaCasa-Emlakci-Rehberi-v21.pdf
 * (kullanıcı kararı 21.12: indirilen PDF'lerin adresinde "wp-content/uploads" görünmesin).
 * Dosya ortam kütüphanesinde (uploads/YYYY/MM/) durur; bu uç yalnız .pdf ve yalnız uploads içinden okur.
 * Eski /wp-content/uploads/... adresleri (gönderilmiş e-postalar) uploads/.htaccess ile /dosya/ adresine yönlenir.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** uploads içindeki PDF'in sade adresi; bulunamazsa verilen adres aynen döner */
function ec_dosya_url(string $url_or_name): string
{
    $name = basename(wp_parse_url($url_or_name, PHP_URL_PATH) ?: $url_or_name);
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.pdf$/', $name)) {
        return $url_or_name;
    }
    return home_url('/dosya/' . $name);
}

/** Adı verilen PDF'in uploads içindeki yolu (en yeni klasör önce); yoksa '' */
function ec_dosya_bul(string $name): string
{
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.pdf$/', $name)) {
        return '';
    }
    $base = wp_get_upload_dir()['basedir'];
    $c = wp_cache_get('ec_dosya_' . $name, 'adacasa');
    if (is_string($c) && $c !== '' && is_file($c)) {
        return $c;
    }
    $hits = glob($base . '/[0-9][0-9][0-9][0-9]/[0-9][0-9]/' . $name) ?: [];
    rsort($hits); // 2026/12 > 2026/11
    $real = '';
    foreach ($hits as $h) {
        $r = realpath($h);
        if ($r && str_starts_with($r, realpath($base) . DIRECTORY_SEPARATOR) && is_file($r)) {
            $real = $r;
            break;
        }
    }
    wp_cache_set('ec_dosya_' . $name, $real, 'adacasa', HOUR_IN_SECONDS);
    return $real;
}

/**
 * Tanıtım belgelerinin eski sürümü istenirse en yeni sürümün adı; zaten en yenisiyse ya da belge bu ailelerden değilse ''.
 * (kullanıcı kararı 24.12: eski e-postalardaki bağlantılar güncel dosyayı açsın; eski sürümlerde IBAN yazıyor.)
 */
function ec_dosya_guncel(string $name): string
{
    if (!preg_match('/^(AdaCasa-(?:Emlakci-Rehberi|Agents-Guide-[A-Z]{2}|Z-Brosur|Z-Brochure-[A-Z]{2}|CRM-Pro(?:-[A-Z]{2})?|Insaat-Firmalari-Rehberi|Developers-Guide-[A-Z]{2}))(?:-v(\d+))?\.pdf$/', $name, $m)) {
        return '';
    }
    $max = 0;
    foreach (glob(wp_get_upload_dir()['basedir'] . '/[0-9][0-9][0-9][0-9]/[0-9][0-9]/' . $m[1] . '-v*.pdf') ?: [] as $f) {
        if (preg_match('/-v(\d+)\.pdf$/', $f, $v)) {
            $max = max($max, (int) $v[1]);
        }
    }
    return $max > (int) ($m[2] ?? 0) ? $m[1] . '-v' . $max . '.pdf' : '';
}

add_action('plugins_loaded', function () {
    $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (!preg_match('#^/dosya/([^/]+)$#', $path, $m)) {
        return;
    }
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $yeni = ec_dosya_guncel(rawurldecode($m[1]));
    if ($yeni !== '') {
        nocache_headers();
        header('Location: ' . home_url('/dosya/' . $yeni), true, 302);
        exit;
    }
    $file = ($method === 'GET' || $method === 'HEAD') ? ec_dosya_bul(rawurldecode($m[1])) : '';
    if ($file === '') {
        status_header(404);
        nocache_headers();
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Dosya bulunamadı.';
        exit;
    }
    $mtime = (int) filemtime($file);
    $etag = '"' . md5($file . $mtime . filesize($file)) . '"';
    header('Content-Type: application/pdf');
    header('Content-Length: ' . filesize($file));
    header('Content-Disposition: inline; filename="' . basename($file) . '"');
    header('Cache-Control: public, max-age=86400, s-maxage=604800');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
    header('ETag: ' . $etag);
    header('X-Content-Type-Options: nosniff');
    if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
        status_header(304);
        exit;
    }
    status_header(200);
    if ($method !== 'HEAD') {
        readfile($file);
    }
    exit;
}, 0);
