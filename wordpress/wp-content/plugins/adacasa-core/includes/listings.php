<?php
/**
 * İlan kayıtları: doğrulama, oluşturma, güncelleme, arama ve sunum.
 * Tema ve REST API bu fonksiyonlardan başka bir yoldan veritabanına dokunmaz.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_LISTING_STATUSES = ['draft', 'pending', 'published', 'rejected', 'sold', 'passive', 'mls']; // mls (1.39): yalnız ofisler arası havuzda, sitede herkese kapalı

function ec_now(): string
{
    return current_time('mysql', true);
}

/**
 * Gelen veriyi doğrular ve temizler.
 * @return array{0: array, 1: array} [temiz alanlar, hatalar]
 */
function ec_listing_clean(array $in, bool $partial = false): array
{
    $out = [];
    $err = [];
    $types = ec_property_types();
    $cities = ec_cities();

    $req = function (string $k) use ($in, $partial, &$err): bool {
        if (!array_key_exists($k, $in) || $in[$k] === '' || $in[$k] === null) {
            if (!$partial) {
                $err[$k] = 'zorunlu';
            }
            return false;
        }
        return true;
    };

    if ($req('mode')) {
        in_array($in['mode'], ec_modes(), true) ? $out['mode'] = $in['mode'] : $err['mode'] = 'geçersiz';
    }
    if ($req('ptype')) {
        isset($types[$in['ptype']]) ? $out['ptype'] = $in['ptype'] : $err['ptype'] = 'geçersiz';
    }
    if (array_key_exists('subtype', $in) && $in['subtype'] !== '' && $in['subtype'] !== null) {
        $pt = $out['ptype'] ?? ($in['ptype'] ?? '');
        isset($types[$pt]['sub'][$in['subtype']]) ? $out['subtype'] = $in['subtype'] : $err['subtype'] = 'geçersiz';
    }
    if (($out['mode'] ?? '') === 'daily' && ($out['ptype'] ?? '') === 'arsa') {
        $err['mode'] = 'arsa günlük kiralık olamaz';
    }
    if ($req('city')) {
        isset($cities[$in['city']]) ? $out['city'] = $in['city'] : $err['city'] = 'geçersiz';
    }
    if (array_key_exists('district', $in)) {
        $out['district'] = sanitize_text_field((string) $in['district']) ?: null;
    }
    if ($req('price')) {
        is_numeric($in['price']) && $in['price'] >= 0 ? $out['price'] = round((float) $in['price'], 2) : $err['price'] = 'geçersiz';
    }
    if (array_key_exists('currency', $in)) {
        in_array($in['currency'], EC_CURRENCIES, true) ? $out['currency'] = $in['currency'] : $err['currency'] = 'geçersiz';
    }
    foreach (['area_m2', 'baths'] as $k) {
        if (array_key_exists($k, $in)) {
            $out[$k] = ($in[$k] === '' || $in[$k] === null) ? null : max(0, (int) $in[$k]);
        }
    }
    if (array_key_exists('rooms', $in)) {
        $out['rooms'] = $in['rooms'] ? substr(sanitize_text_field((string) $in['rooms']), 0, 10) : null;
    }
    if (array_key_exists('deed_type', $in)) {
        $d = $in['deed_type'];
        ($d === null || $d === '' || isset(ec_deed_types()[$d])) ? $out['deed_type'] = $d ?: null : $err['deed_type'] = 'geçersiz';
    }
    if (array_key_exists('rent_term', $in)) {
        $v = $in['rent_term'];
        ($v === null || $v === '' || (int) $v === 0) ? $out['rent_term'] = null : (isset(ec_rent_terms()[(int) $v]) ? $out['rent_term'] = (int) $v : $err['rent_term'] = 'geçersiz');
    }
    if (array_key_exists('deposit_months', $in)) {
        $v = $in['deposit_months'];
        ($v === null || $v === '' || (is_numeric($v) && (float) $v < 0)) ? $out['deposit_months'] = null : (is_numeric($v) && (float) $v <= 12 ? $out['deposit_months'] = round((float) $v, 1) : $err['deposit_months'] = 'geçersiz');
    }
    if (array_key_exists('commission', $in)) {
        $v = (string) $in['commission'];
        $v === '' ? $out['commission'] = null : (isset(ec_commission_options()[$v]) ? $out['commission'] = $v : $err['commission'] = 'geçersiz');
    }
    if (array_key_exists('zoning_ratio', $in)) {
        $v = $in['zoning_ratio'];
        $out['zoning_ratio'] = is_numeric($v) && (float) $v > 0 && (float) $v <= 1000 ? round((float) $v, 1) : null;
    }
    if (array_key_exists('floor_permit', $in)) {
        $v = $in['floor_permit'];
        $out['floor_permit'] = is_numeric($v) && (int) $v > 0 && (int) $v <= 60 ? (int) $v : null;
    }
    if (array_key_exists('min_nights', $in)) {
        $v = $in['min_nights'];
        ($v === null || $v === '' || (int) $v === 0) ? $out['min_nights'] = null : (isset(ec_min_stay_options()[(int) $v]) ? $out['min_nights'] = (int) $v : $err['min_nights'] = 'geçersiz');
    }
    if (array_key_exists('fee_type', $in)) {
        $v = (string) $in['fee_type'];
        $v === '' ? $out['fee_type'] = null : (isset(ec_fee_options()[$v]) ? $out['fee_type'] = $v : $err['fee_type'] = 'geçersiz');
    }
    if (array_key_exists('fee_amount', $in)) {
        $v = $in['fee_amount'];
        $out['fee_amount'] = is_numeric($v) && (float) $v > 0 ? round((float) $v, 2) : null;
    }
    if (array_key_exists('commission_amount', $in)) {
        $v = $in['commission_amount'];
        $out['commission_amount'] = is_numeric($v) && (float) $v > 0 ? round((float) $v, 2) : null;
    }
    if (array_key_exists('furnished', $in)) {
        $out['furnished'] = $in['furnished'] === null || $in['furnished'] === '' ? null : (int) (bool) $in['furnished'];
    }
    foreach (['lat', 'lng'] as $k) {
        if (array_key_exists($k, $in)) {
            $out[$k] = is_numeric($in[$k]) ? (float) $in[$k] : null;
        }
    }
    if (array_key_exists('status', $in)) {
        in_array($in['status'], EC_LISTING_STATUSES, true) ? $out['status'] = $in['status'] : $err['status'] = 'geçersiz';
    }
    if (array_key_exists('features', $in)) {
        $f = array_values(array_intersect(array_map('strval', (array) $in['features']), array_keys(ec_features())));
        $out['features'] = $f ? wp_json_encode($f) : null;
    }
    foreach (['vat_paid', 'transformer_paid'] as $k) {
        if (array_key_exists($k, $in)) {
            $out[$k] = ($in[$k] === '' || $in[$k] === null) ? null : (int) (bool) $in[$k];
        }
    }
    foreach (['sea_distance_m' => 100000, 'total_floors' => 200, 'year_built' => 2100] as $k => $max) {
        if (array_key_exists($k, $in)) {
            $v = ($in[$k] === '' || $in[$k] === null) ? null : (int) $in[$k];
            $out[$k] = ($v !== null && ($v < 0 || $v > $max)) ? null : $v;
        }
    }
    if (array_key_exists('floor', $in)) {
        $out['floor'] = $in['floor'] === '' || $in['floor'] === null ? null : mb_substr(sanitize_text_field((string) $in['floor']), 0, 10);
    }
    if (array_key_exists('payment_plan', $in)) {
        $out['payment_plan'] = mb_substr(ec_clean_text((string) $in['payment_plan']), 0, 190) ?: null;
    }
    foreach (['video_url', 'tour_url'] as $k) {
        if (array_key_exists($k, $in)) {
            $u = trim((string) $in[$k]);
            $out[$k] = $u === '' ? null : (esc_url_raw($u, ['https', 'http']) ?: null);
        }
    }
    if (array_key_exists('project_id', $in)) {
        $out['project_id'] = $in['project_id'] ? (int) $in['project_id'] : null;
    }

    // Çeviriler: ['tr' => ['title' => .., 'description' => ..], 'en' => ..]
    if (array_key_exists('i18n', $in)) {
        $out['i18n'] = [];
        foreach ((array) $in['i18n'] as $lang => $t) {
            if (!in_array($lang, EC_LANGS, true) || !is_array($t)) {
                continue;
            }
            $title = ec_clean_text((string) ($t['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $out['i18n'][$lang] = [
                'title' => mb_substr($title, 0, 200),
                'description' => ec_clean_textarea((string) ($t['description'] ?? '')),
            ];
        }
        if (!$partial && empty($out['i18n'])) {
            $err['i18n'] = 'en az bir dilde başlık zorunlu';
        }
    } elseif (!$partial) {
        $err['i18n'] = 'en az bir dilde başlık zorunlu';
    }

    return [$out, $err];
}

/** @return int|WP_Error yeni ilan numarası */
function ec_listing_create(array $in, ?int $agent_id = null, string $source = 'panel')
{
    global $wpdb;
    [$d, $err] = ec_listing_clean($in);
    if (!$err && $d['mode'] === 'sale' && ($d['status'] ?? 'draft') !== 'draft' && empty($d['deed_type'])) {
        $err['deed_type'] = 'satılık ilanda tapu türü zorunlu';
    }
    if (!$err && $d['mode'] === 'rent' && ($d['status'] ?? 'draft') !== 'draft' && empty($d['rent_term'])) {
        $err['rent_term'] = 'kiralık ilanda ödeme dönemi zorunlu';
    }
    if (!$err && $d['mode'] === 'daily' && ($d['status'] ?? 'draft') !== 'draft' && empty($d['min_nights'])) {
        $err['min_nights'] = 'günlük kiralıkta minimum konaklama zorunlu';
    }
    if ($err) {
        return new WP_Error('ec_invalid', 'Geçersiz ilan verisi', ['status' => 400, 'fields' => $err]);
    }
    $i18n = $d['i18n'];
    unset($d['i18n']);
    if ($d['mode'] !== 'sale') {
        $d['deed_type'] = null; // tapu türü sadece satılıkta
    }
    if ($d['mode'] !== 'daily') {
        $d['min_nights'] = null; // minimum konaklama sadece günlükte
    }
    if ($d['ptype'] !== 'arsa') {
        $d['zoning_ratio'] = $d['floor_permit'] = null; // imar ve kat izni sadece arsada
    }
    if ($d['mode'] !== 'sale') {
        $d = ec_listing_strip_swap($d); // takas yalnız satılıkta
    }
    if ($d['mode'] !== 'rent') {
        $d['rent_term'] = $d['deposit_months'] = $d['commission'] = $d['commission_amount'] = null; // kira koşulları sadece kiralıkta
    } elseif (($d['commission'] ?? '') !== 'fixed') {
        $d['commission_amount'] = null;
    }
    // Aidat: satılık ve kiralıkta; günlükte yok, satılıkta "kiraya dahil" olmaz
    if ($d['mode'] === 'daily') {
        $d['fee_type'] = $d['fee_amount'] = null;
    } else {
        if ($d['mode'] === 'sale' && ($d['fee_type'] ?? '') === 'included') {
            $d['fee_type'] = null;
        }
        if (($d['fee_type'] ?? '') !== 'amount') {
            $d['fee_amount'] = null;
        }
    }
    $d['currency'] = $d['currency'] ?? 'GBP';
    $d['price_gbp'] = round(ec_to_gbp($d['price'], $d['currency']), 2);
    $d['status'] = $d['status'] ?? 'draft';
    $d['agent_id'] = $agent_id;
    // Ofis portföyü: ekipteki danışmanın açtığı ilan o ofise aittir (danışman ayrılırsa kilitlenir, bkz. team.php)
    $owner = $agent_id ? ec_agent($agent_id) : null;
    $d['office_id'] = $owner && !empty($owner['parent_id']) ? (int) $owner['parent_id'] : null;
    $d['source'] = substr($source, 0, 20);
    // 1.23: yayına (ya da onaya) çıkmak için paket gerekir; yoksa taslak kaydedilir (ec_listing_gate_error okunur)
    $GLOBALS['ec_listing_gate_error'] = null;
    if (in_array($d['status'], ['published', 'pending', 'mls'], true) && function_exists('ec_listing_gate')) {
        $g = ec_listing_gate($owner, 0, (string) ($d['mode'] ?? ''));
        if (is_wp_error($g)) {
            $d['status'] = 'draft';
            $GLOBALS['ec_listing_gate_error'] = $g;
        }
    }
    $d['created_at'] = $d['updated_at'] = ec_now();
    if ($d['status'] === 'published') {
        $d['published_at'] = ec_now();
    }

    if (!$wpdb->insert(ec_table('listings'), $d)) {
        return new WP_Error('ec_db', 'İlan kaydedilemedi', ['status' => 500]);
    }
    $id = (int) $wpdb->insert_id;
    ec_listing_save_i18n($id, $i18n);
    if (function_exists('ec_price_history_add')) {
        ec_price_history_add($id, (float) $d['price'], $d['currency'], (float) $d['price_gbp']);
    }
    if (in_array($d['status'], ['published', 'pending', 'mls'], true) && function_exists('ec_listing_gate_record')) {
        ec_listing_gate_record($owner, $id);
    }
    if ($d['status'] === 'published') {
        do_action('ec_listing_published', $id);
    }
    return $id;
}

/** @return true|WP_Error */
function ec_listing_update(int $id, array $in)
{
    global $wpdb;
    $row = ec_listing_row($id);
    if (!$row) {
        return new WP_Error('ec_not_found', 'İlan bulunamadı', ['status' => 404]);
    }
    if (isset($in['subtype']) && !isset($in['ptype'])) {
        $in['ptype'] = $row['ptype'];
    }
    [$d, $err] = ec_listing_clean($in, true);
    // KKTC: yayına giden satılık ilanda tapu türü zorunlu (taslak serbest)
    $final = array_merge($row, $d);
    if (!$err && $final['mode'] === 'sale' && in_array($final['status'], ['published', 'pending', 'mls'], true) && empty($final['deed_type'])) {
        $err['deed_type'] = 'satılık ilanda tapu türü zorunlu';
    }
    // Kiralıkta ödeme dönemi: formdan kaydederken ve taslaktan ilk yayına çıkarken zorunlu
    // (eski ilanların teyit / yeniden yayın akışını bozmamak için yalnızca bu durumlarda)
    $rentCheck = array_key_exists('rent_term', $in) || array_key_exists('mode', $in) || (isset($d['status']) && in_array($row['status'], ['draft', 'rejected'], true));
    if (!$err && $final['mode'] === 'rent' && in_array($final['status'], ['published', 'pending', 'mls'], true) && empty($final['rent_term']) && $rentCheck) {
        $err['rent_term'] = 'kiralık ilanda ödeme dönemi zorunlu';
    }
    $dailyCheck = array_key_exists('min_nights', $in) || array_key_exists('mode', $in) || (isset($d['status']) && in_array($row['status'], ['draft', 'rejected'], true));
    if (!$err && $final['mode'] === 'daily' && in_array($final['status'], ['published', 'pending', 'mls'], true) && empty($final['min_nights']) && $dailyCheck) {
        $err['min_nights'] = 'günlük kiralıkta minimum konaklama zorunlu';
    }
    if ($err) {
        return new WP_Error('ec_invalid', 'Geçersiz ilan verisi', ['status' => 400, 'fields' => $err]);
    }
    // 1.23: yayında olmayan ilanı yayına/onaya çıkarmak paket ister. Paket yoksa diğer değişiklikler kaydedilir,
    // durum değişmez ve ec_no_package hatası döner.
    // 1.39: yalnız havuza açık (MLS) ilan yeniden yayına alınırken herkese açılmaz, havuzda kalır
    if (in_array($d['status'] ?? null, ['published', 'pending'], true) && function_exists('ec_mls_private') && ec_mls_private($id)) {
        $d['status'] = 'mls';
    }
    $goingLive = isset($d['status']) && in_array($d['status'], ['published', 'pending', 'mls'], true) && !in_array($row['status'], ['published', 'pending', 'mls'], true);
    if ($goingLive && function_exists('ec_listing_gate')) {
        $owner = $row['agent_id'] ? ec_agent((int) $row['agent_id']) : null;
        $g = ec_listing_gate($owner, $id, (string) $final['mode']);
        if (is_wp_error($g)) {
            unset($in['status']);
            if (array_diff(array_keys($in), ['status'])) {
                $r = ec_listing_update($id, $in);
                if (is_wp_error($r)) {
                    return $r;
                }
            }
            return $g;
        }
    }
    $i18n = $d['i18n'] ?? null;
    unset($d['i18n']);
    if ($final['mode'] !== 'sale') {
        $d['deed_type'] = null; // tapu türü sadece satılıkta
    }
    if ($final['mode'] !== 'daily') {
        $d['min_nights'] = null;
    }
    if ($final['ptype'] !== 'arsa') {
        $d['zoning_ratio'] = $d['floor_permit'] = null;
    }
    if ($final['mode'] !== 'sale') {
        $d = ec_listing_strip_swap($d + ['features' => $row['features'] ?? null]);
    }
    if ($final['mode'] !== 'rent') {
        $d['rent_term'] = $d['deposit_months'] = $d['commission'] = $d['commission_amount'] = null;
    } elseif (array_key_exists('commission', $d) && $d['commission'] !== 'fixed') {
        $d['commission_amount'] = null;
    }
    if ($final['mode'] === 'daily') {
        $d['fee_type'] = $d['fee_amount'] = null;
    } else {
        if ($final['mode'] === 'sale' && ($final['fee_type'] ?? '') === 'included') {
            $d['fee_type'] = null;
        }
        if (array_key_exists('fee_type', $d) && $d['fee_type'] !== 'amount') {
            $d['fee_amount'] = null;
        }
    }
    if (isset($d['price']) || isset($d['currency'])) {
        $d['price_gbp'] = round(ec_to_gbp($d['price'] ?? (float) $row['price'], $d['currency'] ?? $row['currency']), 2);
    }
    if (($d['status'] ?? null) === 'published' && !$row['published_at']) {
        $d['published_at'] = ec_now();
    }
    $d['updated_at'] = ec_now();
    if (in_array($d['status'] ?? null, ['published', 'mls'], true) && !in_array($row['status'], ['published', 'mls'], true)) {
        $d['confirmed_at'] = ec_now(); // yeniden yayına alınan ilan: teyit sayacı baştan
    }
    $wpdb->update(ec_table('listings'), $d, ['id' => $id]);
    if ($i18n) {
        ec_listing_save_i18n($id, $i18n);
    }
    if (isset($d['price_gbp']) && (abs((float) $d['price_gbp'] - (float) $row['price_gbp']) >= 0.5 || ($d['currency'] ?? $row['currency']) !== $row['currency']) && function_exists('ec_price_history_add')) {
        ec_price_history_add($id, (float) ($d['price'] ?? $row['price']), $d['currency'] ?? $row['currency'], (float) $d['price_gbp']);
        do_action('ec_listing_price_changed', $id, (float) $row['price_gbp'], (float) $d['price_gbp']);
    }
    if ($goingLive && function_exists('ec_listing_gate_record')) {
        ec_listing_gate_record($row['agent_id'] ? ec_agent((int) $row['agent_id']) : null, $id);
    }
    if (($d['status'] ?? null) === 'published' && $row['status'] !== 'published') {
        do_action('ec_listing_published', $id);
    } elseif ($row['status'] === 'published' || in_array($d['status'] ?? '', ['sold', 'passive'], true)) {
        do_action('ec_listing_changed', $id);
    }
    return true;
}

function ec_listing_save_i18n(int $id, array $i18n): void
{
    global $wpdb;
    foreach ($i18n as $lang => $t) {
        $wpdb->replace(ec_table('listing_i18n'), [
            'listing_id' => $id,
            'lang' => $lang,
            'title' => $t['title'],
            'slug' => ec_slugify($t['title']),
            'description' => $t['description'],
        ]);
    }
    do_action('ec_listing_texts_saved', $id);
}

function ec_listing_row(int $id): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('listings') . ' WHERE id = %d', $id), ARRAY_A);
    return $r ?: null;
}

/** İlanları verilen dilde (yoksa TR, yoksa ilk bulunan dilde) metinleriyle hazırlar */
function ec_listings_present(array $rows, string $lang, bool $full = false): array
{
    global $wpdb;
    if (!$rows) {
        return [];
    }
    $ids = array_map(fn($r) => (int) $r['id'], $rows);
    $in = implode(',', $ids);

    $texts = [];
    foreach ($wpdb->get_results('SELECT * FROM ' . ec_table('listing_i18n') . " WHERE listing_id IN ($in)", ARRAY_A) as $t) {
        $texts[$t['listing_id']][$t['lang']] = $t;
    }
    $photos = [];
    $photoSql = 'SELECT * FROM ' . ec_table('photos') . " WHERE listing_id IN ($in) ORDER BY listing_id, sort, id";
    foreach ($wpdb->get_results($photoSql, ARRAY_A) as $p) {
        $photos[$p['listing_id']][] = $p;
    }
    $panoN = function_exists('ec_pano_counts') ? ec_pano_counts($ids) : [];
    // Son 30 günde fiyatı düşen ilanlar (kartta "Fiyat düştü" etiketi)
    $drops = [];
    if (function_exists('ec_price_history_add')) {
        $hist = [];
        foreach ($wpdb->get_results('SELECT listing_id, price_gbp, created_at FROM ' . ec_table('price_history') . " WHERE listing_id IN ($in) ORDER BY listing_id, id", ARRAY_A) as $h) {
            $hist[$h['listing_id']][] = $h;
        }
        foreach ($hist as $lid => $hs) {
            $n = count($hs);
            if ($n >= 2 && (float) $hs[$n - 1]['price_gbp'] < (float) $hs[$n - 2]['price_gbp'] - 0.5 && strtotime($hs[$n - 1]['created_at'] . ' UTC') > time() - 30 * DAY_IN_SECONDS) {
                $drops[(int) $lid] = ['from' => (float) $hs[$n - 2]['price_gbp'], 'pct' => (int) round(100 * (1 - (float) $hs[$n - 1]['price_gbp'] / max(1, (float) $hs[$n - 2]['price_gbp'])))];
            }
        }
    }
    $agentIds = array_filter(array_unique(array_map(fn($r) => (int) $r['agent_id'], $rows)));
    $agents = $agentIds ? ec_agents_by_ids($agentIds) : [];

    $out = [];
    foreach ($rows as $r) {
        $id = (int) $r['id'];
        $all = $texts[$id] ?? [];
        $t = $all[$lang] ?? (in_array($lang, ['de', 'ar'], true) ? ($all['en'] ?? null) : null) ?? $all[EC_DEFAULT_LANG] ?? (reset($all) ?: ['title' => '#' . $id, 'slug' => 'ilan', 'description' => '']);
        $ph = array_map('ec_photo_present', $photos[$id] ?? []);
        $item = [
            'id' => $id,
            'status' => $r['status'],
            'mode' => $r['mode'],
            'ptype' => $r['ptype'],
            'ptype_name' => ec_type_name($r['ptype'], $lang),
            'subtype' => $r['subtype'],
            'subtype_name' => $r['subtype'] ? ec_subtype_name($r['ptype'], $r['subtype'], $lang) : ec_type_name($r['ptype'], $lang),
            'city' => $r['city'],
            'city_name' => ec_city_name($r['city'], $lang),
            'district' => $r['district'],
            'price' => (float) $r['price'],
            'currency' => $r['currency'],
            'price_gbp' => (float) $r['price_gbp'],
            'area_m2' => $r['area_m2'] !== null ? (int) $r['area_m2'] : null,
            'rooms' => $r['rooms'],
            'baths' => $r['baths'] !== null ? (int) $r['baths'] : null,
            'deed_type' => $r['mode'] === 'sale' ? $r['deed_type'] : null,
            'deed_name' => $r['mode'] === 'sale' && $r['deed_type'] ? (ec_deed_types()[$r['deed_type']][$lang] ?? $r['deed_type']) : null,
            'rent_term' => $r['mode'] === 'rent' && !empty($r['rent_term']) ? (int) $r['rent_term'] : null,
            'deposit_months' => $r['mode'] === 'rent' && isset($r['deposit_months']) && $r['deposit_months'] !== null ? (float) $r['deposit_months'] : null,
            'commission' => $r['mode'] === 'rent' ? ($r['commission'] ?? null) : null,
            'commission_amount' => $r['mode'] === 'rent' && !empty($r['commission_amount']) ? (float) $r['commission_amount'] : null,
            'zoning_ratio' => $r['ptype'] === 'arsa' && !empty($r['zoning_ratio']) ? (float) $r['zoning_ratio'] : null,
            'floor_permit' => $r['ptype'] === 'arsa' && !empty($r['floor_permit']) ? (int) $r['floor_permit'] : null,
            'min_nights' => $r['mode'] === 'daily' && !empty($r['min_nights']) ? (int) $r['min_nights'] : null,
            'fee_type' => $r['mode'] !== 'daily' ? ($r['fee_type'] ?? null) : null,
            'fee_amount' => $r['mode'] !== 'daily' && !empty($r['fee_amount']) ? (float) $r['fee_amount'] : null,
            'pano_count' => $panoN[$id] ?? 0,
            'photo_count' => count($photos[$id] ?? []),
            'lat' => $r['lat'] !== null ? (float) $r['lat'] : null,
            'lng' => $r['lng'] !== null ? (float) $r['lng'] : null,
            'agent_id' => $r['agent_id'] ? (int) $r['agent_id'] : null,
            'views' => (int) $r['views'],
            'furnished' => $r['furnished'] === null ? null : (bool) $r['furnished'],
            'featured' => $r['featured_until'] && strtotime($r['featured_until'] . ' UTC') > time(),
            'urgent' => !empty($r['urgent_until']) && strtotime($r['urgent_until'] . ' UTC') > time(),
            'showcase_home' => !empty($r['home_until']) && strtotime($r['home_until'] . ' UTC') > time(),
            'showcase_cat' => !empty($r['cat_until']) && strtotime($r['cat_until'] . ' UTC') > time(),
            'title' => $t['title'],
            'url' => ec_url_listing($id, $t['slug'], $lang),
            'cover' => $ph[0] ?? null,
            'agent' => isset($agents[(int) $r['agent_id']]) ? ec_agent_public($agents[(int) $r['agent_id']]) : null,
            'published_at' => $r['published_at'],
            'price_drop' => $drops[$id] ?? null,
            'confirmed_at' => $r['confirmed_at'] ?? null,
            'verified' => !empty($r['verified_at']),
            'demo' => ($r['source'] ?? '') === 'demo',
        ];
        if ($full) {
            $feat = $r['features'] ? (array) json_decode($r['features'], true) : [];
            $item['features'] = $feat;
            $item['feature_names'] = array_values(array_filter(array_map(fn($k) => ec_features()[$k][$lang] ?? null, $feat)));
            $item['deed_desc'] = $r['mode'] === 'sale' && $r['deed_type'] ? ec_deed_desc($r['deed_type'], $lang) : '';
            $item['panos'] = function_exists('ec_panos') ? ec_panos($id) : [];
            foreach (['vat_paid', 'transformer_paid'] as $k) {
                $item[$k] = $r[$k] === null ? null : (bool) $r[$k];
            }
            foreach (['sea_distance_m', 'total_floors', 'year_built', 'project_id'] as $k) {
                $item[$k] = $r[$k] !== null ? (int) $r[$k] : null;
            }
            foreach (['floor', 'payment_plan', 'video_url', 'tour_url', 'reject_reason', 'district', 'created_at', 'updated_at'] as $k) {
                $item[$k] = $r[$k];
            }
            $item['description'] = $t['description'];
            $item['photos'] = $ph;
            $item['lat'] = $r['lat'] !== null ? (float) $r['lat'] : null;
            $item['lng'] = $r['lng'] !== null ? (float) $r['lng'] : null;
            $item['translations'] = [];
            foreach ($all as $l => $tt) {
                $item['translations'][$l] = ['title' => $tt['title'], 'url' => ec_url_listing($id, $tt['slug'], $l)];
            }
        }
        $out[] = $item;
    }
    // Günlük kiralık: online rezervasyona açık olanlar (kartta rozet, ilan sayfasında rezervasyon kutusu)
    $daily = array_column(array_filter($out, fn($x) => $x['mode'] === 'daily' && $x['status'] === 'published'), 'id');
    $book = $daily && function_exists('ec_stay_bookable_ids') ? array_flip(ec_stay_bookable_ids($daily)) : [];
    foreach ($out as &$o) {
        $o['bookable'] = isset($book[$o['id']]);
    }
    unset($o);
    return $out;
}

function ec_listing_get(int $id, string $lang, bool $only_public = true): ?array
{
    $r = ec_listing_row($id);
    if (!$r || ($only_public && !in_array($r['status'], ['published', 'sold'], true))) {
        return null;
    }
    if ($only_public && $r['status'] === 'sold' && function_exists('ec_mls_private') && ec_mls_private($id)) {
        return null; // yalnız havuzdaki ilan satılınca da sitede görünmez
    }
    return ec_listings_present([$r], $lang, true)[0];
}

/**
 * Arama. Filtreler: mode, ptype, subtype, city, district, rooms, min, max (seçili para biriminde),
 * currency, ids (favoriler), sort (new|latest|price_asc|price_desc), agent_id, kesim (gercek|ornek|kopya).
 */
function ec_listing_search(array $f, string $lang, int $page = 1, int $per = 24, bool $with_mls = false): array
{
    global $wpdb;
    $t = ec_table('listings');
    $where = [$with_mls ? "status IN ('published','mls')" : "status = 'published'"]; // with_mls yalnız ofisler arası havuz için (REST'ten gelemez)
    $args = [];
    if (($f['mode'] ?? 'sale') !== 'sale') {
        unset($f['deed_type']); // kiralıkta tapu filtresi yok
    }
    if (!empty($f['pano'])) {
        $where[] = 'id IN (SELECT listing_id FROM ' . ec_table('panos') . ')';
    }
    // Oda: tek değer ya da birden çok (rooms[]=2+1&rooms[]=3+1)
    if (!empty($f['rooms']) && is_array($f['rooms'])) {
        $rooms = array_values(array_intersect($f['rooms'], ec_room_options()));
        if ($rooms) {
            $where[] = 'rooms IN (' . implode(',', array_fill(0, count($rooms), '%s')) . ')';
            array_push($args, ...$rooms);
        }
        unset($f['rooms']);
    }
    foreach (['amin' => 'area_m2 >= %d', 'amax' => 'area_m2 <= %d', 'baths' => 'baths >= %d'] as $k => $sql) {
        if (isset($f[$k]) && is_numeric($f[$k]) && (int) $f[$k] > 0) {
            $where[] = $sql;
            $args[] = (int) $f[$k];
        }
    }
    if (isset($f['furnished']) && in_array((string) $f['furnished'], ['0', '1'], true)) {
        $where[] = 'furnished = %d';
        $args[] = (int) $f['furnished'];
    }
    // Özellikler: hepsi olmalı
    foreach (array_slice(array_intersect((array) ($f['feat'] ?? []), ec_search_feature_keys()), 0, 12) as $fk) {
        if ($any = ec_feature_any()[$fk]['keys'] ?? null) { // 1.64.3: "havuzlu" = özel ya da ortak havuz
            $where[] = '(' . implode(' OR ', array_fill(0, count($any), 'features LIKE %s')) . ')';
            foreach ($any as $ak) {
                $args[] = '%"' . $ak . '"%';
            }
            continue;
        }
        $where[] = 'features LIKE %s';
        $args[] = '%"' . $fk . '"%';
    }
    // Kimden: emlak ofisi, inşaat firması, danışman, sahibinden
    $kinds = array_values(array_intersect((array) ($f['kind'] ?? []), array_keys(ec_member_kinds())));
    if ($kinds) {
        $where[] = 'agent_id IN (SELECT id FROM ' . ec_table('agents') . ' WHERE kind IN (' . implode(',', array_fill(0, count($kinds), '%s')) . '))';
        array_push($args, ...$kinds);
    }
    if (!empty($f['since']) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string) $f['since'])) {
        $where[] = 'published_at > %s'; // kayıtlı arama: son kontrolden sonra yayına girenler
        $args[] = (string) $f['since'];
    }
    if (!empty($f['days']) && in_array((int) $f['days'], [1, 3, 7, 30], true)) {
        $where[] = 'published_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)';
        $args[] = (int) $f['days'];
    }
    if (!empty($f['q'])) {
        $q = '%' . $wpdb->esc_like(mb_substr(sanitize_text_field((string) $f['q']), 0, 60)) . '%';
        $where[] = '(id IN (SELECT listing_id FROM ' . ec_table('listing_i18n') . ' WHERE title LIKE %s OR description LIKE %s) OR district LIKE %s OR CAST(id AS CHAR) = %s)';
        array_push($args, $q, $q, $q, trim((string) $f['q'], '# '));
    }
    foreach (['mode', 'ptype', 'subtype', 'city', 'district', 'rooms', 'deed_type'] as $k) {
        if (!empty($f[$k])) {
            $where[] = "$k = %s";
            $args[] = (string) $f[$k];
        }
    }
    // AC-002: gercek (doğrulanmış stok) · ornek (demo/deneme) · kopya (aynı mülkün başka ilanı). Verilmezse hepsi.
    if (!empty($f['kesim']) && is_string($f['kesim']) && ($ks = ec_seo_kesim_sql($f['kesim'])) !== '') {
        $where[] = str_replace('%', '%%', $ks); // sorgu prepare'den geçer; LIKE işaretleri kaçışlanır
    }
    if (function_exists('ec_stay_search_sql')) {
        ec_stay_search_sql($f, $where, $args); // günlük kiralık: tarih, kişi, online rezervasyon
    }
    if (!empty($f['agent_id'])) {
        $where[] = 'agent_id = %d';
        $args[] = (int) $f['agent_id'];
    }
    if (!empty($f['owner_id'])) { // profil sayfası: üyenin kendi ilanları + (ofisse) ekibinin ofise ait ilanları
        $where[] = '(agent_id = %d OR office_id = %d)';
        array_push($args, (int) $f['owner_id'], (int) $f['owner_id']);
    }
    $cur = in_array($f['currency'] ?? '', EC_CURRENCIES, true) ? $f['currency'] : 'GBP';
    if (isset($f['min']) && is_numeric($f['min'])) {
        $where[] = 'price_gbp >= %f';
        $args[] = ec_to_gbp((float) $f['min'], $cur);
    }
    if (isset($f['max']) && is_numeric($f['max']) && (float) $f['max'] > 0) {
        $where[] = 'price_gbp <= %f';
        $args[] = ec_to_gbp((float) $f['max'], $cur);
    }
    if (isset($f['ids'])) {
        $ids = array_filter(array_map('intval', (array) $f['ids']));
        if (!$ids) {
            return ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 0];
        }
        $where[] = 'id IN (' . implode(',', $ids) . ')';
    }
    $order = match ($f['sort'] ?? 'new') {
        'price_asc' => 'price_gbp ASC',
        'price_desc' => 'price_gbp DESC',
        'm2_asc' => '(area_m2 IS NULL OR area_m2 = 0), price_gbp / NULLIF(area_m2, 0) ASC',
        'area_desc' => 'area_m2 IS NULL, area_m2 DESC',
        'latest' => 'published_at DESC, id DESC', // yalnız yayın tarihi (ana sayfa "Son eklenen ilanlar")
        default => '(featured_until IS NOT NULL AND featured_until > UTC_TIMESTAMP()) DESC, COALESCE(GREATEST(bumped_at, published_at), published_at) DESC, id DESC',
    };
    $w = implode(' AND ', $where);
    $page = max(1, $page);
    $per = min(60, max(1, $per));
    $off = ($page - 1) * $per;

    $countSql = "SELECT COUNT(*) FROM $t WHERE $w";
    $listSql = "SELECT * FROM $t WHERE $w ORDER BY $order LIMIT $per OFFSET $off";
    $total = (int) ($args ? $wpdb->get_var($wpdb->prepare($countSql, $args)) : $wpdb->get_var($countSql));
    $rows = $args ? $wpdb->get_results($wpdb->prepare($listSql, $args), ARRAY_A) : $wpdb->get_results($listSql, ARRAY_A);

    return [
        'items' => ec_listings_present($rows, $lang),
        'total' => $total,
        'page' => $page,
        'pages' => (int) ceil($total / $per),
    ];
}

/** Öne çıkan (ücretli) ilanlar: slider ve "Öne çıkan ilanlar" bölümü için */
function ec_listing_featured(string $lang, ?string $mode = null, int $limit = 8): array
{
    global $wpdb;
    $t = ec_table('listings');
    $sql = "SELECT * FROM $t WHERE status = 'published' AND featured_until > UTC_TIMESTAMP()";
    if ($mode) {
        $sql .= $wpdb->prepare(' AND mode = %s', $mode);
    }
    $sql .= ' ORDER BY featured_until DESC LIMIT ' . (int) $limit;
    return ec_listings_present($wpdb->get_results($sql, ARRAY_A), $lang);
}

function ec_listing_count(?string $mode = null): int
{
    global $wpdb;
    $t = ec_table('listings');
    $sql = "SELECT COUNT(*) FROM $t WHERE status = 'published'";
    if ($mode) {
        $sql .= $wpdb->prepare(' AND mode = %s', $mode);
    }
    return (int) $wpdb->get_var($sql);
}

function ec_listing_add_view(int $id): void
{
    global $wpdb;
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('listings') . ' SET views = views + 1 WHERE id = %d', $id));
}

/**
 * Yeni / yeniden yayına gönderilen ilanın gerçek durumu.
 * Yönetici: istenen durum. Ofis ve inşaat firması (onaylı hesap): yayında.
 * Bireysel danışman ve mülk sahibi ya da onaysız hesap: yönetici onayı bekler.
 */
function ec_listing_target_status(?array $agent, string $requested): string
{
    if ($requested !== 'published') {
        return $requested;
    }
    if (!$agent) {
        return 'published';
    }
    $kind = ec_member_kinds()[$agent['kind']] ?? ['needs_review' => true];
    // Onaylı bir ofisin ekibindeki danışman onay beklemez
    $inTeam = function_exists('ec_team_parent') && ec_team_parent($agent);
    if ($agent['status'] !== 'active' || (!empty($kind['needs_review']) && !$inTeam)) {
        return 'pending';
    }
    return 'published';
}

function ec_listing_count_pending(): int
{
    global $wpdb;
    return (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . ec_table('listings') . " WHERE status = 'pending'");
}

/** "Takasa açık" yalnız satılık ilanda anlamlı: başka türde özellik listesinden çıkarılır */
function ec_listing_strip_swap(array $d): array
{
    if (empty($d['features'])) {
        return $d;
    }
    $f = json_decode((string) $d['features'], true);
    if (is_array($f) && in_array('takas', $f, true)) {
        $f = array_values(array_diff($f, ['takas']));
        $d['features'] = $f ? wp_json_encode($f) : null;
    }
    return $d;
}
