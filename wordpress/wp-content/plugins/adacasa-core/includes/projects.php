<?php
/**
 * Yeni projeler (inşaat firmalarının ve ofislerin satıştaki projeleri).
 * Kapak ve galeri uploads/ilan-foto/proje-{no}/ altında durur; broşür PDF aynı klasörde.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_PROJECT_STATUSES = ['draft', 'pending', 'published', 'rejected', 'passive'];

function ec_project_present(array $p, string $lang, bool $full = false): array
{
    $desc = $p['desc_' . $lang] ?? '';
    if (!$desc) {
        $desc = in_array($lang, ['de', 'ar', 'ru'], true) && !empty($p['desc_en']) ? $p['desc_en'] : ($p['desc_tr'] ?: ($p['desc_en'] ?: ($p['desc_ru'] ?? '')));
    }
    $out = [
        'id' => (int) $p['id'],
        'status' => $p['status'],
        'name' => $p['name'],
        'developer' => $p['developer'],
        'city' => $p['city'],
        'city_name' => ec_city_name($p['city'], $lang),
        'district' => $p['district'],
        'units' => $p['units'] ? (int) $p['units'] : null,
        'delivery_date' => $p['delivery_date'],
        'price_min_gbp' => $p['price_min_gbp'] !== null ? (float) $p['price_min_gbp'] : null,
        'price_max_gbp' => $p['price_max_gbp'] !== null ? (float) $p['price_max_gbp'] : null,
        'payment_plan' => $p['payment_plan'],
        'progress' => $p['progress'] !== null ? (int) $p['progress'] : null,
        'project_type' => $p['project_type'] ?? null,
        'project_type_name' => !empty($p['project_type']) ? (ec_project_types()[$p['project_type']][$lang] ?? $p['project_type']) : null,
        'build_status' => ec_project_build_status($p),
        'build_status_name' => ec_build_statuses()[ec_project_build_status($p)][$lang] ?? '',
        'land_m2' => !empty($p['land_m2']) ? (int) $p['land_m2'] : null,
        'created_at' => $p['created_at'],
        'featured' => ec_project_featured($p),
        'sold_out' => ec_project_sold_out($p),
        'lat' => $p['lat'] !== null ? (float) $p['lat'] : null,
        'lng' => $p['lng'] !== null ? (float) $p['lng'] : null,
        'description' => (string) $desc,
        'cover' => $p['cover_path'] ? ec_image_urls($p['cover_path']) : null,
        'cover_ai' => !empty($p['cover_ai']),
        'agent_id' => $p['agent_id'] ? (int) $p['agent_id'] : null,
        'url' => ec_url_project((int) $p['id'], $p['slug'] ?: ec_slugify($p['name']), $lang),
    ];
    if ($full) {
        $am = $p['amenities'] ? (array) json_decode($p['amenities'], true) : [];
        $out['amenities'] = $am;
        $out['amenity_names'] = array_values(array_filter(array_map(fn($k) => ec_amenities()[$k][$lang] ?? null, $am)));
        $out['unit_types'] = $p['unit_types'] ? (array) json_decode($p['unit_types'], true) : [];
        $out['down_payment_pct'] = $p['down_payment_pct'] !== null ? (int) $p['down_payment_pct'] : null;
        $out['installments'] = $p['installments'] !== null ? (int) $p['installments'] : null;
        $out['key_pct'] = isset($p['key_pct']) && $p['key_pct'] !== null ? (int) $p['key_pct'] : null;
        $out['post_months'] = isset($p['post_months']) && $p['post_months'] !== null ? (int) $p['post_months'] : null;
        $out['interest_free'] = isset($p['interest_free']) && $p['interest_free'] !== null ? (bool) $p['interest_free'] : null;
        $out['stock'] = !empty($p['stock']) ? (array) json_decode($p['stock'], true) : [];
        $ups = !empty($p['updates']) ? (array) json_decode($p['updates'], true) : [];
        usort($ups, fn($a, $b) => strcmp((string) ($b['d'] ?? ''), (string) ($a['d'] ?? '')));
        $out['updates'] = $ups;
        $out['nearby'] = !empty($p['nearby']) ? (array) json_decode($p['nearby'], true) : [];
        $out['places'] = function_exists('ec_project_places') ? ec_project_places($p, $lang) : [];
        $out['permit_no'] = $p['permit_no'] ?? null;
        $out['dev_since'] = !empty($p['dev_since']) ? (int) $p['dev_since'] : null;
        $out['dev_delivered'] = isset($p['dev_delivered']) && $p['dev_delivered'] !== null ? (int) $p['dev_delivered'] : null;
        $out['plan_tier'] = $p['plan_tier'] ?? null;
        $out['plan_until'] = $p['plan_until'] ?? null;
        $out['video_url'] = $p['video_url'];
        $out['lat'] = $p['lat'] !== null ? (float) $p['lat'] : null;
        $out['lng'] = $p['lng'] !== null ? (float) $p['lng'] : null;
        $out['reject_reason'] = $p['reject_reason'];
        $out['desc'] = ['tr' => (string) $p['desc_tr'], 'en' => (string) $p['desc_en'], 'ru' => (string) $p['desc_ru'], 'de' => (string) ($p['desc_de'] ?? ''), 'ar' => (string) ($p['desc_ar'] ?? '')];
        $out['media'] = ec_project_media((int) $p['id']);
    }
    return $out;
}

function ec_projects(string $lang, int $limit = 24, ?int $agent_id = null): array
{
    global $wpdb;
    $sql = 'SELECT * FROM ' . ec_table('projects') . " WHERE status = 'published'";
    if ($agent_id) {
        $sql .= $wpdb->prepare(' AND agent_id = %d', $agent_id);
    }
    $rows = $wpdb->get_results($sql . $wpdb->prepare(" ORDER BY (plan_tier = 'premium' AND plan_until > %s) DESC, delivery_date ASC, id DESC LIMIT ", ec_now()) . (int) $limit, ARRAY_A);
    return array_map(fn($p) => ec_project_present($p, $lang), $rows);
}

/**
 * Proje listesi süzgeci (2.0): city, district, type, build (planned|ongoing|completed),
 * delivery (ready | YYYY = o yıl ya da önce), dev (firma no), max (en çok £), sort (default|new|delivery|price_asc|price_desc).
 * Tümü satılmış projeler her sıralamada sona gider.
 */
function ec_projects_search(array $f, string $lang, int $limit = 60): array
{
    global $wpdb;
    $w = ["status = 'published'"];
    if (!empty($f['city']) && isset(ec_cities()[$f['city']])) {
        $w[] = $wpdb->prepare('city = %s', $f['city']);
    }
    if (!empty($f['district'])) {
        $w[] = $wpdb->prepare('district = %s', (string) $f['district']);
    }
    if (!empty($f['type']) && isset(ec_project_types()[$f['type']])) {
        $w[] = $wpdb->prepare('project_type = %s', $f['type']);
    }
    if (!empty($f['dev'])) {
        $w[] = $wpdb->prepare('agent_id = %d', (int) $f['dev']);
    }
    if (!empty($f['max']) && is_numeric($f['max'])) {
        $w[] = $wpdb->prepare('(price_min_gbp IS NULL OR price_min_gbp <= %f)', (float) $f['max']);
    }
    $d = (string) ($f['delivery'] ?? '');
    if (preg_match('/^\d{4}$/', $d)) {
        $w[] = $wpdb->prepare('delivery_date IS NOT NULL AND delivery_date <= %s', $d . '-12-31');
    }
    $order = [
        'new' => 'id DESC',
        'delivery' => 'delivery_date IS NULL, delivery_date ASC, id DESC',
        'price_asc' => 'price_min_gbp IS NULL, price_min_gbp ASC, id DESC',
        'price_desc' => 'price_max_gbp IS NULL AND price_min_gbp IS NULL, COALESCE(price_max_gbp, price_min_gbp) DESC, id DESC',
    ][$f['sort'] ?? ''] ?? $wpdb->prepare("(plan_tier = 'premium' AND plan_until > %s) DESC, delivery_date ASC, id DESC", ec_now());
    $rows = $wpdb->get_results('SELECT * FROM ' . ec_table('projects') . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY ' . $order . ' LIMIT 300', ARRAY_A);
    $out = array_map(fn($p) => ec_project_present($p, $lang), $rows);
    // İnşaat durumu hesaplanan bir değer (girilmediyse ilerlemeden tahmin) → PHP'de süzülür
    if (!empty($f['build']) && isset(ec_build_statuses()[$f['build']])) {
        $out = array_values(array_filter($out, fn($p) => $p['build_status'] === $f['build']));
    }
    if ($d === 'ready') {
        $out = array_values(array_filter($out, fn($p) => $p['build_status'] === 'completed'));
    }
    usort($out, fn($a, $b) => (int) $a['sold_out'] <=> (int) $b['sold_out']); // PHP 8 usort kararlı: diğer sıra korunur
    return array_slice($out, 0, $limit);
}

/** Yayında projesi olan firmalar [no => ad] (süzgeç için) */
function ec_project_developers(): array
{
    global $wpdb;
    $ids = array_map('intval', $wpdb->get_col('SELECT DISTINCT agent_id FROM ' . ec_table('projects') . " WHERE status = 'published' AND agent_id IS NOT NULL"));
    $out = [];
    foreach ($ids ? ec_agents_by_ids($ids) : [] as $id => $a) {
        $out[(int) $id] = (string) ($a['name'] ?? '');
    }
    asort($out, SORT_NATURAL | SORT_FLAG_CASE);
    return array_filter($out);
}

/** Tümü satıldı mı? Stok tablosunda her daire satılmışsa ya da tüm daire tiplerinde boş daire 0 ise. */
function ec_project_sold_out(array $p): bool
{
    $stock = !empty($p['stock']) ? (array) json_decode((string) $p['stock'], true) : [];
    if ($stock) {
        foreach ($stock as $u) {
            if (($u['st'] ?? 'avail') !== 'sold') {
                return false;
            }
        }
        return true;
    }
    $types = !empty($p['unit_types']) ? (array) json_decode((string) $p['unit_types'], true) : [];
    if (!$types) {
        return false;
    }
    foreach ($types as $u) {
        if (!isset($u['available']) || $u['available'] === null || (int) $u['available'] > 0) {
            return false;
        }
    }
    return true;
}

function ec_project_row(int $id): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('projects') . ' WHERE id = %d', $id), ARRAY_A);
    return $r ?: null;
}

function ec_project_get(int $id, string $lang, bool $only_public = true): ?array
{
    $p = ec_project_row($id);
    if (!$p || ($only_public && $p['status'] !== 'published')) {
        return null;
    }
    return ec_project_present($p, $lang, true);
}

/** Gelen proje verisini temizler. @return array{0: array, 1: array} */
function ec_project_clean(array $in, bool $partial = false): array
{
    $out = [];
    $err = [];
    if (!$partial || array_key_exists('name', $in)) {
        $name = sanitize_text_field((string) ($in['name'] ?? ''));
        $name ? ($out['name'] = mb_substr($name, 0, 190)) && ($out['slug'] = ec_slugify($name)) : $err['name'] = 'zorunlu';
    }
    if (!$partial || array_key_exists('city', $in)) {
        $city = sanitize_key((string) ($in['city'] ?? ''));
        isset(ec_cities()[$city]) ? $out['city'] = $city : $err['city'] = 'zorunlu';
    }
    foreach (['developer' => 190, 'district' => 80, 'payment_plan' => 190] as $k => $max) {
        if (array_key_exists($k, $in)) {
            $out[$k] = mb_substr(ec_clean_text((string) $in[$k]), 0, $max) ?: null;
        }
    }
    if (array_key_exists('project_type', $in)) {
        $v = (string) $in['project_type'];
        $out['project_type'] = isset(ec_project_types()[$v]) ? $v : null;
    }
    if (array_key_exists('build_status', $in)) {
        $v = (string) $in['build_status'];
        $out['build_status'] = isset(ec_build_statuses()[$v]) ? $v : null;
    }
    foreach (['units' => 100000, 'land_m2' => 10000000, 'progress' => 100, 'down_payment_pct' => 100, 'installments' => 360, 'key_pct' => 100, 'post_months' => 360, 'dev_since' => (int) gmdate('Y'), 'dev_delivered' => 1000] as $k => $max) {
        if (array_key_exists($k, $in)) {
            $v = ($in[$k] === '' || $in[$k] === null) ? null : (int) $in[$k];
            $out[$k] = ($v !== null && ($v < 0 || $v > $max)) ? null : $v;
        }
    }
    foreach (['price_min_gbp', 'price_max_gbp', 'lat', 'lng'] as $k) {
        if (array_key_exists($k, $in)) {
            $out[$k] = is_numeric($in[$k]) ? (float) $in[$k] : null;
        }
    }
    if (array_key_exists('delivery_date', $in)) {
        $d = sanitize_text_field((string) $in['delivery_date']);
        if (preg_match('/^\d{4}-\d{2}$/', $d)) {
            $d .= '-01';
        }
        $out['delivery_date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null;
    }
    foreach (['tr', 'en', 'ru', 'de', 'ar'] as $l) {
        if (array_key_exists('desc_' . $l, $in)) {
            $out['desc_' . $l] = ec_clean_textarea((string) $in['desc_' . $l]);
        }
    }
    if (array_key_exists('amenities', $in)) {
        $a = array_values(array_intersect(array_map('strval', (array) $in['amenities']), array_keys(ec_amenities())));
        $out['amenities'] = $a ? wp_json_encode($a) : null;
    }
    if (array_key_exists('unit_types', $in)) {
        $units = [];
        foreach ((array) $in['unit_types'] as $u) {
            if (!is_array($u) || empty($u['type'])) {
                continue;
            }
            $units[] = [
                'type' => mb_substr(sanitize_text_field((string) $u['type']), 0, 30),
                'm2_min' => is_numeric($u['m2_min'] ?? null) ? (int) $u['m2_min'] : null,
                'm2_max' => is_numeric($u['m2_max'] ?? null) ? (int) $u['m2_max'] : null,
                'price_from_gbp' => is_numeric($u['price_from_gbp'] ?? null) ? (float) $u['price_from_gbp'] : null,
                'available' => is_numeric($u['available'] ?? null) ? (int) $u['available'] : null,
            ];
        }
        $out['unit_types'] = $units ? wp_json_encode(array_slice($units, 0, 20)) : null;
        // Fiyat aralığı girilmediyse daire tiplerinden hesapla
        $prices = array_filter(array_column($units, 'price_from_gbp'));
        if ($prices && empty($out['price_min_gbp'])) {
            $out['price_min_gbp'] = min($prices);
        }
    }
    if (array_key_exists('interest_free', $in)) {
        $out['interest_free'] = ($in['interest_free'] === '' || $in['interest_free'] === null) ? null : (int) (bool) $in['interest_free'];
    }
    if (array_key_exists('permit_no', $in)) {
        $out['permit_no'] = mb_substr(sanitize_text_field((string) $in['permit_no']), 0, 80) ?: null;
    }
    if (isset($out['dev_since']) && $out['dev_since'] !== null && $out['dev_since'] < 1900) {
        $out['dev_since'] = null;
    }
    // Daire stok tablosu: blok, kat, no, tip, m², fiyat, durum
    if (array_key_exists('stock', $in)) {
        $rows = [];
        foreach ((array) $in['stock'] as $u) {
            if (!is_array($u) || (empty($u['no']) && empty($u['type']))) {
                continue;
            }
            $rows[] = [
                'b' => mb_substr(sanitize_text_field((string) ($u['b'] ?? '')), 0, 12),
                'f' => mb_substr(sanitize_text_field((string) ($u['f'] ?? '')), 0, 8),
                'no' => mb_substr(sanitize_text_field((string) ($u['no'] ?? '')), 0, 12),
                'type' => mb_substr(sanitize_text_field((string) ($u['type'] ?? '')), 0, 30),
                'm2' => is_numeric($u['m2'] ?? null) ? (int) $u['m2'] : null,
                'price' => is_numeric($u['price'] ?? null) ? (float) $u['price'] : null,
                'st' => isset(ec_unit_statuses()[$u['st'] ?? '']) ? $u['st'] : 'avail',
            ];
        }
        $out['stock'] = $rows ? wp_json_encode(array_slice($rows, 0, 500)) : null;
    }
    // İnşaat günlüğü: tarih (YYYY-MM), ilerleme, kısa not (tr/en/ru)
    if (array_key_exists('updates', $in)) {
        $ups = [];
        foreach ((array) $in['updates'] as $u) {
            if (!is_array($u) || !preg_match('/^\d{4}-\d{2}$/', (string) ($u['d'] ?? ''))) {
                continue;
            }
            $row = ['d' => $u['d'], 'pct' => is_numeric($u['pct'] ?? null) ? max(0, min(100, (int) $u['pct'])) : null];
            foreach (['tr', 'en', 'ru'] as $l) {
                $row[$l] = mb_substr(ec_clean_text((string) ($u[$l] ?? '')), 0, 400);
            }
            if ($row['tr'] === '' && $row['en'] === '' && $row['ru'] === '' && $row['pct'] === null) {
                continue;
            }
            $ups[] = $row;
        }
        usort($ups, fn($a, $b) => strcmp($b['d'], $a['d']));
        $out['updates'] = $ups ? wp_json_encode(array_slice($ups, 0, 36)) : null;
        // En yeni güncellemenin ilerlemesi genel ilerlemeyi de günceller
        if ($ups && $ups[0]['pct'] !== null && !array_key_exists('progress', $in)) {
            $out['progress'] = $ups[0]['pct'];
        }
    }
    if (array_key_exists('nearby', $in)) {
        $nb = [];
        foreach ((array) $in['nearby'] as $u) {
            $k = (string) ($u['k'] ?? '');
            $km = is_numeric($u['km'] ?? null) ? round((float) $u['km'], 1) : null;
            if (isset(ec_nearby_kinds()[$k]) && $km !== null && $km >= 0 && $km < 500) {
                $nb[$k] = ['k' => $k, 'km' => $km];
            }
        }
        $out['nearby'] = $nb ? wp_json_encode(array_values($nb)) : null;
    }
    if (array_key_exists('video_url', $in)) {
        $u = trim((string) $in['video_url']);
        $out['video_url'] = $u === '' ? null : (esc_url_raw($u, ['https', 'http']) ?: null);
    }
    if (array_key_exists('status', $in)) {
        in_array($in['status'], EC_PROJECT_STATUSES, true) ? $out['status'] = $in['status'] : $err['status'] = 'geçersiz';
    }
    return [$out, $err];
}

/** @return int|WP_Error */
function ec_project_create(array $in, string $source = 'panel')
{
    global $wpdb;
    [$d, $err] = ec_project_clean($in);
    if ($err) {
        return new WP_Error('ec_invalid', 'Proje adı ve şehir zorunlu', ['status' => 400, 'fields' => $err]);
    }
    $d['agent_id'] = !empty($in['agent_id']) ? (int) $in['agent_id'] : null;
    $d['status'] = $d['status'] ?? 'published';
    $d['source'] = substr($source, 0, 20);
    $d['created_at'] = $d['updated_at'] = ec_now();
    // Proje paketi kapısı (pricing.php): paketsizse taslak kaydedilir
    unset($GLOBALS['ec_project_gate_error']);
    $agent = $d['agent_id'] ? ec_agent($d['agent_id']) : null;
    $live = in_array($d['status'], ['published', 'pending'], true) && $agent && $source !== 'demo' && function_exists('ec_project_gate');
    if ($live && is_wp_error($g = ec_project_gate($agent, 0))) {
        $d['status'] = 'draft';
        $GLOBALS['ec_project_gate_error'] = $g;
        $live = false;
    }
    $wpdb->insert(ec_table('projects'), $d);
    $id = (int) $wpdb->insert_id;
    if (!$id) {
        return new WP_Error('ec_db', 'Proje kaydedilemedi', ['status' => 500]);
    }
    if ($live) {
        ec_project_gate_record($agent, $id);
    }
    do_action('ec_project_changed', $id);
    return $id;
}

/** @return true|WP_Error */
function ec_project_update(int $id, array $in)
{
    global $wpdb;
    if (!ec_project_row($id)) {
        return new WP_Error('ec_not_found', 'Proje bulunamadı', ['status' => 404]);
    }
    [$d, $err] = ec_project_clean($in, true);
    if ($err) {
        return new WP_Error('ec_invalid', 'Geçersiz proje verisi', ['status' => 400, 'fields' => $err]);
    }
    // Yayına çıkıyorsa proje paketi kapısı: paketsizse diğer değişiklikler kaydedilir, durum değişmez
    $row = ec_project_row($id);
    $goingLive = isset($d['status']) && in_array($d['status'], ['published', 'pending'], true) && !in_array($row['status'], ['published', 'pending'], true);
    $agent = $row['agent_id'] ? ec_agent((int) $row['agent_id']) : null;
    $gateErr = null;
    if ($goingLive && $agent && function_exists('ec_project_gate') && is_wp_error($g = ec_project_gate($agent, $id))) {
        unset($d['status']);
        $gateErr = $g;
    }
    $d['updated_at'] = ec_now();
    $wpdb->update(ec_table('projects'), $d, ['id' => $id]);
    if ($goingLive && $agent && !$gateErr && function_exists('ec_project_gate_record')) {
        ec_project_gate_record($agent, $id);
    }
    do_action('ec_project_changed', $id);
    return $gateErr ?: true;
}

/** @return true|WP_Error */
function ec_project_set_cover(int $id, string $file, bool $ai = false)
{
    global $wpdb;
    $old = $wpdb->get_var($wpdb->prepare('SELECT cover_path FROM ' . ec_table('projects') . ' WHERE id = %d', $id));
    $rel = 'proje-' . $id . '/' . strtolower(wp_generate_password(10, false, false));
    $r = ec_image_variants($file, $rel);
    if (is_wp_error($r)) {
        return $r;
    }
    if ($old) {
        ec_image_delete($old);
    }
    $wpdb->update(ec_table('projects'), ['cover_path' => $rel, 'cover_ai' => $ai ? 1 : 0, 'updated_at' => ec_now()], ['id' => $id]);
    return true;
}

/** Galeri fotoğrafı, kat planı (photo|plan) ya da broşür (brochure, PDF) ekler. @return array|WP_Error */
function ec_project_media_add(int $id, string $file, string $kind, string $title = '')
{
    global $wpdb;
    $t = ec_table('project_media');
    $kind = in_array($kind, ['photo', 'plan', 'brochure'], true) ? $kind : 'photo';
    $count = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE project_id = %d AND kind = %s", $id, $kind));
    $limit = ['photo' => 40, 'plan' => 20, 'brochure' => 3][$kind];
    if ($count >= $limit) {
        return new WP_Error('ec_media_limit', 'Bu türde en çok ' . $limit . ' dosya eklenebilir', ['status' => 400]);
    }
    $base = 'proje-' . $id . '/' . $kind . '-' . strtolower(wp_generate_password(8, false, false));
    $w = $h = null;
    if ($kind === 'brochure') {
        $head = (string) @file_get_contents($file, false, null, 0, 5);
        if ($head !== '%PDF-' || filesize($file) > 15 * MB_IN_BYTES) {
            return new WP_Error('ec_media_type', 'Broşür PDF olmalı ve 15 MB’ı geçmemeli', ['status' => 400]);
        }
        $dir = ec_photo_base()['dir'] . '/proje-' . $id;
        wp_mkdir_p($dir);
        if (!@copy($file, ec_photo_base()['dir'] . '/' . $base . '.pdf')) {
            return new WP_Error('ec_media_save', 'Dosya kaydedilemedi', ['status' => 500]);
        }
    } else {
        $r = ec_image_variants($file, $base);
        if (is_wp_error($r)) {
            return $r;
        }
        [$w, $h] = [$r['width'], $r['height']];
    }
    $wpdb->insert($t, [
        'project_id' => $id, 'kind' => $kind, 'path' => $base, 'title' => mb_substr(sanitize_text_field($title), 0, 190) ?: null,
        'width' => $w, 'height' => $h, 'sort' => $count, 'created_at' => ec_now(),
    ]);
    return ec_project_media_present($wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id = %d", $wpdb->insert_id), ARRAY_A));
}

function ec_project_media_present(array $m): array
{
    $base = ec_photo_base()['url'] . '/' . $m['path'];
    $o = ['id' => (int) $m['id'], 'kind' => $m['kind'], 'title' => $m['title']];
    if ($m['kind'] === 'brochure') {
        $o['url'] = $base . '.pdf';
    } else {
        $o += ec_image_urls($m['path']) + ['width' => $m['width'] ? (int) $m['width'] : null, 'height' => $m['height'] ? (int) $m['height'] : null];
    }
    return $o;
}

function ec_project_media(int $id): array
{
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('project_media') . ' WHERE project_id = %d ORDER BY kind, sort, id', $id), ARRAY_A);
    $out = ['photo' => [], 'plan' => [], 'brochure' => []];
    foreach ($rows as $r) {
        $out[$r['kind']][] = ec_project_media_present($r);
    }
    return $out;
}

function ec_project_media_delete(int $id, int $media_id): bool
{
    global $wpdb;
    $t = ec_table('project_media');
    $m = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id = %d AND project_id = %d", $media_id, $id), ARRAY_A);
    if (!$m) {
        return false;
    }
    if ($m['kind'] === 'brochure') {
        @unlink(ec_photo_base()['dir'] . '/' . $m['path'] . '.pdf');
    } else {
        ec_image_delete($m['path']);
    }
    $wpdb->delete($t, ['id' => $media_id]);
    return true;
}

function ec_project_delete(int $id): void
{
    global $wpdb;
    $old = $wpdb->get_var($wpdb->prepare('SELECT cover_path FROM ' . ec_table('projects') . ' WHERE id = %d', $id));
    if ($old) {
        ec_image_delete($old);
    }
    foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('project_media') . ' WHERE project_id = %d', $id)) as $mid) {
        ec_project_media_delete($id, (int) $mid);
    }
    foreach ((array) glob(ec_photo_base()['dir'] . '/proje-' . $id . '/video-*') as $vf) {
        @unlink($vf);
    }
    @rmdir(ec_photo_base()['dir'] . '/proje-' . $id);
    $wpdb->delete(ec_table('projects'), ['id' => $id]);
}

/** Proje Premium paketiyle öne çıkarılmış mı? */
function ec_project_featured(array $p): bool
{
    return ($p['plan_tier'] ?? '') === 'premium' && !empty($p['plan_until']) && $p['plan_until'] > ec_now();
}

/** İnşaat durumu: girilmediyse ilerleme ve teslim tarihinden tahmin edilir */
function ec_project_build_status(array $p): string
{
    if (!empty($p['build_status']) && isset(ec_build_statuses()[$p['build_status']])) {
        return $p['build_status'];
    }
    if ((int) ($p['progress'] ?? 0) >= 100 || (!empty($p['delivery_date']) && strtotime($p['delivery_date']) < time() - 90 * DAY_IN_SECONDS && (int) ($p['progress'] ?? 0) >= 90)) {
        return 'completed';
    }
    return (int) ($p['progress'] ?? 0) > 0 ? 'ongoing' : 'planned';
}

/** Aynı firmanın diğer projeleri */
function ec_projects_by_agent(int $agent_id, int $exclude, string $lang, int $limit = 4): array
{
    return array_values(array_filter(ec_projects($lang, $limit + 1, $agent_id), fn($x) => $x['id'] !== $exclude));
}

/** Aylık taksit: (fiyat − peşinat) / taksit sayısı */
function ec_installment(float $price, int $downPct, int $months): ?float
{
    return $months > 0 ? ($price * (100 - $downPct) / 100) / $months : null;
}
