<?php
/**
 * Gizli tapu konumu (1.43): ilan sahibi isterse köy/mahalle, pafta, ada ve parsel yazar.
 *
 * Bu bilgi sitede, ilan çıktısında, aktarımda, havuzda ya da sosyal paylaşımda HİÇ gösterilmez.
 * Ayrı tabloda (ec_parcels) durur; yalnız ilan sahibinin düzenleme ekranı ve yöneticinin
 * "Doğrulanmış ilan" incelemesi (belgeyle karşılaştırma, resmî Parsel Sorgu ile kontrol) okur.
 */

defined('ABSPATH') || exit;

const EC_PARCEL_FIELDS = ['village' => 80, 'sheet' => 30, 'block' => 30, 'parcel' => 30];

/** Ham girdiyi temizler: düz metin, sınırlı uzunluk; tümü boşsa boş dizi. */
function ec_parcel_clean($in): array
{
    if (!is_array($in)) {
        return [];
    }
    $out = [];
    foreach (EC_PARCEL_FIELDS as $k => $max) {
        $v = isset($in[$k]) && is_scalar($in[$k]) ? (string) $in[$k] : '';
        $v = preg_replace('/[^\p{L}\p{N} .,\/\-()]/u', '', wp_strip_all_tags($v));
        $v = trim(preg_replace('/\s+/u', ' ', $v));
        $out[$k] = mb_substr($v, 0, $max);
    }
    return array_filter($out, 'strlen') ? $out : [];
}

/** İlanın gizli tapu konumu; yoksa null. */
function ec_parcel_get(int $listing_id): ?array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT village, sheet, block, parcel FROM ' . ec_table('parcels') . ' WHERE listing_id = %d', $listing_id), ARRAY_A);
    return $r ? array_map(fn($v) => (string) $v, $r) : null;
}

/** Kaydeder; tüm alanlar boşsa siler. */
function ec_parcel_set(int $listing_id, $in): void
{
    global $wpdb;
    $d = ec_parcel_clean($in);
    $t = ec_table('parcels');
    if (!$d) {
        $wpdb->delete($t, ['listing_id' => $listing_id]);
        return;
    }
    $wpdb->replace($t, ['listing_id' => $listing_id] + $d + ['updated_at' => ec_now()]);
}

/** Yönetici için tek satır özet ("Alsancak · Pafta XII/7 · Ada 12 · Parsel 345"). */
function ec_parcel_line(int $listing_id): string
{
    $p = ec_parcel_get($listing_id);
    if (!$p) {
        return '';
    }
    $parts = array_filter([
        $p['village'],
        $p['sheet'] !== '' ? 'Pafta ' . $p['sheet'] : '',
        $p['block'] !== '' ? 'Ada ' . $p['block'] : '',
        $p['parcel'] !== '' ? 'Parsel ' . $p['parcel'] : '',
    ], 'strlen');
    return implode(' · ', $parts);
}

/*
 * Panel ilan formu `parcel` nesnesini POST /listings ve PATCH /listings/{id} gövdesinde gönderir.
 * İlan kaydı başarılı olduktan sonra burada ayrı tabloya yazılır (ilan çıktısına girmez).
 */
add_filter('rest_post_dispatch', function ($res, $server, $req) {
    if (!($req instanceof WP_REST_Request) || !($res instanceof WP_REST_Response) || $res->is_error()) {
        return $res;
    }
    $route = $req->get_route();
    $m = $req->get_method();
    if (!preg_match('#^/' . preg_quote(EC_NS, '#') . '/listings(?:/(\d+))?$#', $route, $mm)) {
        return $res;
    }
    $body = $req->get_json_params() ?: $req->get_body_params();
    if (!is_array($body) || !array_key_exists('parcel', $body)) {
        return $res;
    }
    $id = 0;
    if ($m === 'POST' && empty($mm[1])) {
        $data = $res->get_data();
        $id = (int) ($data['id'] ?? 0);
    } elseif ($m === 'PATCH' && !empty($mm[1])) {
        $id = (int) $req->get_url_params()['id']; // gövdedeki "id" ezmesin
    }
    if ($id) {
        ec_parcel_set($id, $body['parcel']);
    }
    return $res;
}, 10, 3);

add_action('ec_listing_deleted', function ($id) {
    global $wpdb;
    $wpdb->delete(ec_table('parcels'), ['listing_id' => (int) $id]);
});
