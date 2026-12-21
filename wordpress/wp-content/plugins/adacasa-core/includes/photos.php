<?php
/**
 * İlan fotoğrafları. Dosyalar WordPress medya kütüphanesine DEĞİL,
 * uploads/ilan-foto/{ilan_no}/ klasörüne yazılır (geçişte klasör olduğu gibi kopyalanır).
 * Her fotoğrafın iki boyutu üretilir: -l (büyük, en çok 1600px) ve -s (küçük, 640px), WebP.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_PHOTO_MAX = 30;

function ec_photo_base(): array
{
    $u = wp_upload_dir(null, false);
    return ['dir' => $u['basedir'] . '/ilan-foto', 'url' => $u['baseurl'] . '/ilan-foto'];
}

function ec_photo_present(array $p): array
{
    $b = ec_photo_base()['url'] . '/' . $p['path'];
    return [
        'id' => (int) $p['id'],
        'large' => $b . '-l.webp',
        'small' => $b . '-s.webp',
        'medium' => ec_photo_variant_url($p['path'], 'm'),
        'thumb' => ec_photo_variant_url($p['path'], 't'),
        'width' => $p['width'] ? (int) $p['width'] : null,
        'height' => $p['height'] ? (int) $p['height'] : null,
        'staged' => !empty($p['staged']),
    ];
}

/**
 * Bir görsel dosyasını ilana ekler.
 * @return array|WP_Error eklenen fotoğraf
 */
function ec_photo_add(int $listing_id, string $file)
{
    global $wpdb;
    $t = ec_table('photos');
    $count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE listing_id = %d", $listing_id));
    if ($count >= EC_PHOTO_MAX) {
        return new WP_Error('ec_photo_limit', 'Bir ilana en çok ' . EC_PHOTO_MAX . ' fotoğraf eklenebilir', ['status' => 400]);
    }
    $rel = $listing_id . '/' . strtolower(wp_generate_password(10, false, false));
    $size = ec_image_variants($file, $rel);
    if (is_wp_error($size)) {
        return $size;
    }

    $wpdb->insert($t, [
        'listing_id' => $listing_id,
        'sort' => $count,
        'path' => $rel,
        'width' => $size['width'],
        'height' => $size['height'],
        'created_at' => ec_now(),
    ]);
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id = %d", $wpdb->insert_id), ARRAY_A);
    do_action('ec_photo_added', $row);
    return ec_photo_present($row);
}

function ec_photo_delete(int $listing_id, int $photo_id): bool
{
    global $wpdb;
    $t = ec_table('photos');
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id = %d AND listing_id = %d", $photo_id, $listing_id), ARRAY_A);
    if (!$row) {
        return false;
    }
    $dir = ec_photo_base()['dir'];
    foreach (['l', 's', 'm', 't'] as $s) {
        @unlink($dir . '/' . $row['path'] . '-' . $s . '.webp');
    }
    if (function_exists('ec_wm_clean_rel')) {
        @unlink($dir . '/' . ec_wm_clean_rel($row['path']));
    }
    $wpdb->delete($t, ['id' => $photo_id]);
    return true;
}

/** Fotoğraf sırasını değiştirir: $order = [foto_id, foto_id, ...] */
function ec_photo_reorder(int $listing_id, array $order): void
{
    global $wpdb;
    foreach (array_values($order) as $i => $pid) {
        $wpdb->update(ec_table('photos'), ['sort' => $i], ['id' => (int) $pid, 'listing_id' => $listing_id]);
    }
}

/**
 * Görselden iki WebP boyutu üretir: {rel}-l.webp (en çok 1600px) ve {rel}-s.webp (640px).
 * @return array{width:int,height:int}|WP_Error büyük boyutun ölçüleri
 */
function ec_image_variants(string $file, string $rel)
{
    $info = @getimagesize($file);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        return new WP_Error('ec_photo_type', 'Sadece JPG, PNG veya WebP yüklenebilir', ['status' => 400]);
    }
    $base = ec_photo_base()['dir'];
    if (!wp_mkdir_p(dirname($base . '/' . $rel))) {
        return new WP_Error('ec_photo_dir', 'Klasör oluşturulamadı', ['status' => 500]);
    }
    $size = null;
    foreach (['l' => 1600, 's' => 640] as $suffix => $max) {
        $ed = wp_get_image_editor($file);
        if (is_wp_error($ed)) {
            return $ed;
        }
        $ed->set_quality($suffix === 'l' ? 82 : 75);
        $s = $ed->get_size();
        if ($s['width'] > $max || $s['height'] > $max) {
            $ed->resize($max, $max, false);
        }
        $saved = $ed->save($base . '/' . $rel . '-' . $suffix . '.webp', 'image/webp');
        if (is_wp_error($saved)) {
            return $saved;
        }
        if ($suffix === 'l') {
            $size = ['width' => (int) $saved['width'], 'height' => (int) $saved['height']];
        }
    }
    ec_photo_extras($rel, true); // filigran sonradan basılırsa ec_wm_apply orta boyu yeniler
    return $size;
}

function ec_image_urls(string $rel): array
{
    $b = ec_photo_base()['url'] . '/' . $rel;
    return ['large' => $b . '-l.webp', 'small' => $b . '-s.webp', 'medium' => ec_photo_variant_url($rel, 'm'), 'thumb' => ec_photo_variant_url($rel, 't')];
}

/**
 * Hız için ek boyutlar (21.12): -m (en çok 960px, büyük görselden; filigran dahil) telefonda galeri,
 * -t (en çok 320px, küçükten) küçük resim şeridi. Dosya yoksa ilgili ana boyutun adresi döner.
 */
const EC_PHOTO_EXTRA = ['m' => ['l', 960, 74], 't' => ['s', 320, 70]];

function ec_photo_variant_url(string $rel, string $v): string
{
    $b = ec_photo_base();
    if (file_exists($b['dir'] . '/' . $rel . '-' . $v . '.webp')) {
        return $b['url'] . '/' . $rel . '-' . $v . '.webp';
    }
    return $b['url'] . '/' . $rel . '-' . EC_PHOTO_EXTRA[$v][0] . '.webp';
}

/** -m ve -t dosyalarını (yeniden) üretir. $force: varsa da yeniden. Sonuç: üretilen sayısı */
function ec_photo_extras(string $rel, bool $force = false): int
{
    $d = ec_photo_base()['dir'] . '/' . $rel;
    $n = 0;
    foreach (EC_PHOTO_EXTRA as $v => [$src, $max, $q]) {
        $out = $d . '-' . $v . '.webp';
        if ((!$force && file_exists($out)) || !file_exists($d . '-' . $src . '.webp')) {
            continue;
        }
        $ed = wp_get_image_editor($d . '-' . $src . '.webp');
        if (is_wp_error($ed)) {
            continue;
        }
        $s = $ed->get_size();
        if ($s['width'] <= $max && $s['height'] <= $max) {
            @unlink($out); // kaynak zaten küçük: ayrı dosyaya gerek yok, ana boyut kullanılır
            continue;
        }
        $ed->resize($max, $max, false);
        $ed->set_quality($q);
        if (!is_wp_error($ed->save($out, 'image/webp'))) {
            $n++;
        }
    }
    return $n;
}

function ec_image_delete(string $rel): void
{
    $dir = ec_photo_base()['dir'];
    foreach (['l', 's', 'm', 't'] as $s) {
        @unlink($dir . '/' . $rel . '-' . $s . '.webp');
    }
}
