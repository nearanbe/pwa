<?php
/**
 * Pinterest (1.44.0)
 * - Dil başına blog RSS: /{en|ru|de|ar}/blog/feed/
 * - Pinterest beslemesi: /feed/pinterest/ (TR) ve /{dil}/blog/feed/pinterest/
 *   Normal /feed/ ile aynı yazılar; görsel 1000x1500 dikey pin (fotoğraf + başlık + logo), metin yalnız özet.
 *   Normal /feed/ (n8n Facebook/Instagram akışı) değişmez.
 * Görsel: uploads/pinterest/{yazı}-{görsel}-{imza}.jpg (başlık ya da görsel değişince yeniden üretilir).
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_PIN_W = 1000;
const EC_PIN_H = 1500;

add_action('init', function () {
    add_feed('pinterest', 'ec_pin_feed');
    $ls = implode('|', ec_blog_langs());
    // blog-lang.php'deki /{dil}/blog/{slug}/ kuralından önce gelmeli (öncelik 8 < 9)
    add_rewrite_rule("^($ls)/blog/feed/pinterest/?$", 'index.php?feed=pinterest&ec_lang=$matches[1]', 'top');
    add_rewrite_rule("^($ls)/blog/feed/?$", 'index.php?feed=rss2&ec_lang=$matches[1]', 'top');
}, 8);

function ec_pin_feed_active(): bool
{
    return !empty($GLOBALS['ec_pin_feed']);
}

function ec_pin_feed(): void
{
    $GLOBALS['ec_pin_feed'] = true;
    add_filter('pre_option_rss_use_excerpt', fn() => '1'); // Pinterest'e yalnız özet; gövdedeki iç görseller karışmasın
    load_template(ABSPATH . WPINC . '/feed-rss2.php');
}

/** Pinterest beslemesinde daha çok yazı (ilk okumada eski yazılar da pin olsun) */
add_action('pre_get_posts', function (WP_Query $q) {
    if (!is_admin() && $q->is_main_query() && $q->get('feed') === 'pinterest') {
        add_filter('pre_option_posts_per_rss', fn() => '30');
    }
}, 5);

/** Dil beslemelerinde kanal dili ve adresi */
add_filter('bloginfo_rss', function ($v, $show) {
    $l = get_query_var('ec_lang');
    if (!is_feed() || !in_array($l, EC_LANGS, true) || $l === EC_DEFAULT_LANG) {
        return $v;
    }
    if ($show === 'language') {
        return $l;
    }
    if ($show === 'url') {
        return untrailingslashit(ec_blog_url($l));
    }
    return $v;
}, 10, 2);

/** Etiket metni (görselin üst satırı) */
function ec_pin_label(string $lang): string
{
    return [
        'tr' => 'ADACASA REHBER',
        'en' => 'ADACASA GUIDE',
        'ru' => 'ГИД ADACASA',
        'de' => 'ADACASA RATGEBER',
        'ar' => '',
    ][$lang] ?? 'ADACASA';
}

/** Kaynak görseli GD resmine çevirir (WebP vb. GD'de açılmazsa WP düzenleyicisiyle JPEG'e çevirip açar) */
function ec_pin_load(string $src)
{
    $im = @imagecreatefromstring((string) file_get_contents($src));
    if ($im) {
        return $im;
    }
    $ed = wp_get_image_editor($src);
    if (is_wp_error($ed)) {
        return null;
    }
    $tmp = wp_tempnam('ec-pin') . '.jpg';
    $r = $ed->save($tmp, 'image/jpeg');
    if (is_wp_error($r)) {
        return null;
    }
    $im = @imagecreatefromjpeg($r['path']);
    @unlink($r['path']);
    @unlink(preg_replace('/\.jpg$/', '', $tmp));
    return $im ?: null;
}

/** Metni verilen genişliğe göre satırlara böler */
function ec_pin_wrap(string $text, string $font, int $size, int $maxw): array
{
    $lines = [];
    $cur = '';
    foreach (preg_split('/\s+/u', trim($text)) as $w) {
        $try = $cur === '' ? $w : $cur . ' ' . $w;
        $bb = imagettfbbox($size, 0, $font, $try);
        if ($cur !== '' && ($bb[2] - $bb[0]) > $maxw) {
            $lines[] = $cur;
            $cur = $w;
        } else {
            $cur = $try;
        }
    }
    if ($cur !== '') {
        $lines[] = $cur;
    }
    return $lines;
}

/** Dikey pin görseli. @return array{url:string,size:int}|null */
function ec_pin_gorsel(int $post_id): ?array
{
    if (!function_exists('imagettftext')) {
        return null;
    }
    $mid = (int) get_post_thumbnail_id($post_id);
    $src = $mid ? get_attached_file($mid) : '';
    if (!$src || !file_exists($src)) {
        return null;
    }
    $lang = ec_post_lang($post_id);
    $title = trim(html_entity_decode(wp_strip_all_tags(get_the_title($post_id)), ENT_QUOTES, 'UTF-8'));
    $sig = substr(md5($src . filemtime($src) . $title . $lang . 'p2'), 0, 6);
    $up = wp_upload_dir();
    $dir = trailingslashit($up['basedir']) . 'pinterest';
    $ad = $post_id . '-' . $mid . '-' . $sig . '.jpg';
    $dst = $dir . '/' . $ad;
    if (!file_exists($dst)) {
        wp_mkdir_p($dir);
        foreach ((array) glob($dir . '/' . $post_id . '-*.jpg') as $old) {
            @unlink($old); // eski sürüm
        }
        $photo = ec_pin_load($src);
        if (!$photo) {
            return null;
        }
        $W = EC_PIN_W;
        $H = EC_PIN_H;
        $ph = 860; // fotoğraf alanı yüksekliği
        $im = imagecreatetruecolor($W, $H);
        $navy = imagecolorallocate($im, 12, 26, 49);
        $gold = imagecolorallocate($im, 217, 189, 131);
        $white = imagecolorallocate($im, 255, 255, 255);
        $muted = imagecolorallocate($im, 176, 190, 212);
        imagefill($im, 0, 0, $navy);

        // Fotoğraf: alanı kaplayacak biçimde ortadan kırp
        $sw = imagesx($photo);
        $sh = imagesy($photo);
        $k = max($W / $sw, $ph / $sh);
        $cw = (int) round($W / $k);
        $ch = (int) round($ph / $k);
        imagecopyresampled($im, $photo, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), $W, $ph, $cw, $ch);
        imagedestroy($photo);
        imagefilledrectangle($im, 0, $ph, $W, $ph + 7, $gold);

        $bold = EC_DIR . '/assets/font/Inter-Bold.otf';
        $med = EC_DIR . '/assets/font/Inter-Medium.otf';
        $mx = 70;
        $maxw = $W - 2 * $mx;
        $logoY = $H - 150;

        if ($lang !== 'ar') {
            // Arapça: GD harfleri birleştiremiyor, başlık yazılmaz (yalnız logo)
            imagettftext($im, 26, 0, $mx, $ph + 85, $gold, $med, ec_pin_label($lang));
            $top = $ph + 125;
            $avail = $logoY - 40 - $top;
            foreach ([66, 60, 54, 48, 44, 40, 36] as $size) {
                $lines = ec_pin_wrap($title, $bold, $size, $maxw);
                $lh = (int) round($size * 1.4);
                if (count($lines) * $lh <= $avail) {
                    break;
                }
            }
            $maxLines = max(1, (int) floor($avail / $lh));
            if (count($lines) > $maxLines) {
                $lines = array_slice($lines, 0, $maxLines);
                $lines[$maxLines - 1] = rtrim($lines[$maxLines - 1], ' ,.:;') . '…';
            }
            $y = $top + $size;
            foreach ($lines as $ln) {
                imagettftext($im, $size, 0, $mx, $y, $white, $bold, $ln);
                $y += $lh;
            }
        }

        // Logo + alan adı
        $logo = @imagecreatefrompng(EC_DIR . '/assets/pin-logo.png');
        if ($logo) {
            $lw = 300;
            $lhh = (int) round(imagesy($logo) * $lw / imagesx($logo));
            $lx = $lang === 'ar' ? (int) (($W - 420) / 2) : $mx;
            $ly = $lang === 'ar' ? (int) ($ph + ($H - $ph - 110) / 2) : $logoY;
            $lw2 = $lang === 'ar' ? 420 : $lw;
            $lh2 = $lang === 'ar' ? (int) round(imagesy($logo) * 420 / imagesx($logo)) : $lhh;
            imagealphablending($im, true);
            imagecopyresampled($im, $logo, $lx, $ly, 0, 0, $lw2, $lh2, imagesx($logo), imagesy($logo));
            imagedestroy($logo);
        }
        if ($lang !== 'ar') {
            $t = 'adacasa.com';
            $bb = imagettfbbox(28, 0, $med, $t);
            imagettftext($im, 28, 0, $W - $mx - ($bb[2] - $bb[0]), $logoY + 52, $muted, $med, $t);
        } else {
            $t = 'adacasa.com';
            $bb = imagettfbbox(30, 0, $med, $t);
            imagettftext($im, 30, 0, (int) (($W - ($bb[2] - $bb[0])) / 2), $H - 70, $muted, $med, $t);
        }

        $ok = imagejpeg($im, $dst, 86);
        imagedestroy($im);
        if (!$ok) {
            return null;
        }
    }
    return ['url' => trailingslashit($up['baseurl']) . 'pinterest/' . $ad, 'size' => (int) filesize($dst)];
}
