<?php
/**
 * İlan fotoğrafı filigranı (1.21.0).
 *
 * - Yalnız ilanın BÜYÜK fotoğrafına ({rel}-l.webp) ana sayfa logosu (beyaz sembol + "AdaCasa", yarı saydam)
 *   ortaya basılır. Küçük kart görseli ({rel}-s.webp) filigransız kalır.
 * - Basmadan önce filigransız temiz kopya saklanır: {rel}-o-{imza}.webp (imza AUTH anahtarından türetilir,
 *   adres tahmin edilemez). Temiz kopya: diğer ilan sitelerine aktarım (Chrome eklentisi) ve sanal eşya
 *   yerleştirme için kullanılır; filigran geri alınabilir (wp emlak filigran --geri).
 * - Açma/kapama: ec_filigran seçeneği (varsayılan açık). Logo: assets/filigran.png (opaklık dosyada).
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_wm_enabled(): bool
{
    return (bool) get_option('ec_filigran', 1);
}

function ec_wm_clean_rel(string $rel): string
{
    return $rel . '-o-' . substr(hash_hmac('sha256', $rel, wp_salt('auth')), 0, 12) . '.webp';
}

/** Filigransız büyük görselin dosya yolu (temiz kopya yoksa büyük görsel). */
function ec_photo_clean_file(string $rel): string
{
    $d = ec_photo_base()['dir'];
    $c = $d . '/' . ec_wm_clean_rel($rel);
    return file_exists($c) ? $c : $d . '/' . $rel . '-l.webp';
}

function ec_photo_clean_url(string $rel): string
{
    $b = ec_photo_base();
    return file_exists($b['dir'] . '/' . ec_wm_clean_rel($rel)) ? $b['url'] . '/' . ec_wm_clean_rel($rel) : $b['url'] . '/' . $rel . '-l.webp';
}

/**
 * Büyük görsele filigran basar; önce temiz kopyayı saklar. Zaten basılmışsa (temiz kopya varsa) temiz
 * kopyadan yeniden basar, böylece filigran üst üste binmez.
 * @return bool|string true: basıldı · 'atla': küçük görsel / GD yok · false: hata
 */
function ec_wm_apply(string $rel)
{
    if (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp')) {
        return 'atla';
    }
    $d = ec_photo_base()['dir'];
    $large = $d . '/' . $rel . '-l.webp';
    $clean = $d . '/' . ec_wm_clean_rel($rel);
    if (!file_exists($large)) {
        return false;
    }
    if (!file_exists($clean) && !@copy($large, $clean)) {
        return false;
    }
    $im = @imagecreatefromwebp($clean);
    $logo = @imagecreatefrompng(EC_DIR . '/assets/filigran.png');
    if (!$im || !$logo) {
        return false;
    }
    $w = imagesx($im);
    $h = imagesy($im);
    if ($w < 480 || $h < 320) {
        return 'atla';
    }
    $lw = (int) round($w * 0.36);
    $lh = (int) round($lw * imagesy($logo) / imagesx($logo));
    imagealphablending($im, true);
    imagecopyresampled($im, $logo, (int) (($w - $lw) / 2), (int) (($h - $lh) / 2), 0, 0, $lw, $lh, imagesx($logo), imagesy($logo));
    $tmp = $large . '.tmp';
    $ok = imagewebp($im, $tmp, 82);
    imagedestroy($im);
    imagedestroy($logo);
    $ok = $ok && @rename($tmp, $large);
    if ($ok && function_exists('ec_photo_extras')) {
        ec_photo_extras($rel, true); // orta boy da filigranlı olsun
    }
    return $ok;
}

/** Filigranı kaldırır: temiz kopyayı büyük görselin yerine koyar. */
function ec_wm_remove(string $rel): bool
{
    $d = ec_photo_base()['dir'];
    $clean = $d . '/' . ec_wm_clean_rel($rel);
    $ok = file_exists($clean) && @rename($clean, $d . '/' . $rel . '-l.webp');
    if ($ok && function_exists('ec_photo_extras')) {
        ec_photo_extras($rel, true);
    }
    return $ok;
}

/* Yeni eklenen her ilan fotoğrafına (panel, Telegram, REST, yönetim, sanal eşya) filigran */
add_action('ec_photo_added', function (array $photo) {
    if (ec_wm_enabled() && !empty($photo['path'])) {
        ec_wm_apply($photo['path']);
    }
}, 5);
