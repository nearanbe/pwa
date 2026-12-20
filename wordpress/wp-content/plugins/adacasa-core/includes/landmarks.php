<?php
/**
 * Proje "yakınında neler var" listesi (1.59): adı ve mesafesiyle önemli yerler.
 * - Sabit noktalar (havalimanı, şehir merkezleri, limanlar) hesapla bulunur, ağ isteği yok.
 * - Hastane, üniversite, AVM/süpermarket, plaj, marina, okul: OpenStreetMap Overpass, 12 km çevre.
 * Sonuç projenin `places` sütununa yazılır (sayfa ve PDF bekletmeden okur). Konum değişince yeniden hesaplanır.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Kuş uçuşu ölçülen sabit noktalar */
function ec_landmark_fixed(): array
{
    return [
        ['k' => 'airport', 'name' => 'Ercan Havalimanı', 'name_en' => 'Ercan Airport', 'name_ru' => 'Аэропорт Эркан', 'lat' => 35.1547, 'lng' => 33.4961],
        ['k' => 'port', 'name' => 'Girne Turizm Limanı', 'name_en' => 'Kyrenia Port', 'name_ru' => 'Порт Кирении', 'lat' => 35.3405, 'lng' => 33.3292],
        ['k' => 'center', 'name' => 'Girne merkez', 'name_en' => 'Kyrenia centre', 'name_ru' => 'Центр Кирении', 'lat' => 35.3364, 'lng' => 33.3190],
        ['k' => 'center', 'name' => 'Lefkoşa merkez', 'name_en' => 'Nicosia centre', 'name_ru' => 'Центр Никосии', 'lat' => 35.1856, 'lng' => 33.3823],
        ['k' => 'center', 'name' => 'Gazimağusa merkez', 'name_en' => 'Famagusta centre', 'name_ru' => 'Центр Фамагусты', 'lat' => 35.1250, 'lng' => 33.9410],
        ['k' => 'center', 'name' => 'İskele merkez', 'name_en' => 'Iskele centre', 'name_ru' => 'Центр Искеле', 'lat' => 35.2870, 'lng' => 33.8890],
        ['k' => 'center', 'name' => 'Güzelyurt merkez', 'name_en' => 'Guzelyurt centre', 'name_ru' => 'Центр Гюзельюрта', 'lat' => 35.1990, 'lng' => 32.9930],
    ];
}

/** Tür adları ve simgeler (5 dil) */
function ec_landmark_kinds(): array
{
    return [
        'airport' => ['✈', 'Havalimanı', 'Airport', 'Аэропорт', 'Flughafen', 'مطار'],
        'port' => ['⚓', 'Liman', 'Port', 'Порт', 'Hafen', 'ميناء'],
        'center' => ['🏙', 'Şehir merkezi', 'Town centre', 'Центр города', 'Stadtzentrum', 'مركز المدينة'],
        'hospital' => ['✚', 'Hastane', 'Hospital', 'Больница', 'Krankenhaus', 'مستشفى'],
        'university' => ['🎓', 'Üniversite', 'University', 'Университет', 'Universität', 'جامعة'],
        'school' => ['🏫', 'Okul', 'School', 'Школа', 'Schule', 'مدرسة'],
        'mall' => ['🛍', 'Alışveriş merkezi', 'Shopping mall', 'Торговый центр', 'Einkaufszentrum', 'مركز تسوق'],
        'supermarket' => ['🛒', 'Süpermarket', 'Supermarket', 'Супермаркет', 'Supermarkt', 'سوبر ماركت'],
        'beach' => ['⛱', 'Plaj', 'Beach', 'Пляж', 'Strand', 'شاطئ'],
        'marina' => ['⛵', 'Marina', 'Marina', 'Марина', 'Jachthafen', 'مرسى'],
    ];
}

function ec_landmark_kind_name(string $k, string $lang): string
{
    $r = ec_landmark_kinds()[$k] ?? null;
    if (!$r) {
        return $k;
    }
    return $r[(['tr' => 1, 'en' => 2, 'ru' => 3, 'de' => 4, 'ar' => 5][$lang] ?? 2)];
}

/** Overpass'tan önemli yerler (12 km). @return array|WP_Error */
function ec_landmarks_fetch(float $lat, float $lng)
{
    $r = 12000;
    $q = '[out:json][timeout:25];('
        . sprintf('nwr(around:%d,%F,%F)["amenity"~"^(hospital|university|college)$"]["name"];', $r, $lat, $lng)
        . sprintf('nwr(around:%d,%F,%F)["shop"~"^(mall|supermarket)$"]["name"];', $r, $lat, $lng)
        . sprintf('nwr(around:%d,%F,%F)["natural"="beach"]["name"];', $r, $lat, $lng)
        . sprintf('nwr(around:%d,%F,%F)["leisure"="marina"]["name"];', $r, $lat, $lng)
        . sprintf('nwr(around:%d,%F,%F)["amenity"="school"]["name"];', 3000, $lat, $lng)
        . ');out center tags 300;';
    $endpoints = apply_filters('ec_overpass_endpoints', ['https://overpass-api.de/api/interpreter', 'https://overpass.kumi.systems/api/interpreter', 'https://maps.mail.ru/osm/tools/overpass/api/interpreter']);
    $err = '';
    foreach ($endpoints as $ep) {
        $res = wp_remote_post($ep, ['timeout' => 30, 'body' => ['data' => $q], 'user-agent' => 'EmlakCore/' . EC_VERSION . ' (+' . home_url('/') . ')']);
        if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
            $err = is_wp_error($res) ? $res->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code($res);
            continue;
        }
        $json = json_decode((string) wp_remote_retrieve_body($res), true);
        if (is_array($json)) {
            return ec_landmarks_parse($json, $lat, $lng);
        }
        $err = 'JSON';
    }
    return new WP_Error('ec_landmarks_fail', 'Önemli yerler alınamadı: ' . $err);
}

/** Overpass cevabı + sabit noktalar → mesafeye göre sıralı liste (tür başına en çok 2, toplam en çok 12) */
function ec_landmarks_parse(array $json, float $lat, float $lng): array
{
    $all = [];
    foreach (($json['elements'] ?? []) as $e) {
        $t = $e['tags'] ?? [];
        $elat = $e['lat'] ?? ($e['center']['lat'] ?? null);
        $elng = $e['lon'] ?? ($e['center']['lon'] ?? null);
        if ($elat === null || empty($t['name'])) {
            continue;
        }
        $k = match (true) {
            in_array($t['amenity'] ?? '', ['university', 'college'], true) => 'university',
            ($t['amenity'] ?? '') === 'hospital' => 'hospital',
            ($t['amenity'] ?? '') === 'school' => 'school',
            ($t['shop'] ?? '') === 'mall' => 'mall',
            ($t['shop'] ?? '') === 'supermarket' => 'supermarket',
            ($t['natural'] ?? '') === 'beach' => 'beach',
            ($t['leisure'] ?? '') === 'marina' => 'marina',
            default => '',
        };
        if (!$k) {
            continue;
        }
        $all[] = ['k' => $k, 'name' => $t['name'], 'name_en' => $t['name:en'] ?? null, 'name_ru' => $t['name:ru'] ?? null, 'm' => ec_haversine($lat, $lng, (float) $elat, (float) $elng)];
    }
    return ec_landmarks_pick($all, $lat, $lng);
}

function ec_landmarks_pick(array $all, float $lat, float $lng): array
{
    foreach (ec_landmark_fixed() as $f) {
        $m = ec_haversine($lat, $lng, $f['lat'], $f['lng']);
        if ($f['k'] === 'center' && $m < 800) {
            continue; // zaten merkezde
        }
        if ($m <= ($f['k'] === 'airport' ? 80000 : 30000)) {
            $all[] = ['k' => $f['k'], 'name' => $f['name'], 'name_en' => $f['name_en'], 'name_ru' => $f['name_ru'], 'm' => $m];
        }
    }
    usort($all, fn($a, $b) => $a['m'] <=> $b['m']);
    $seen = [];
    $per = [];
    $out = [];
    foreach ($all as $x) {
        $key = mb_strtolower($x['name']);
        $max = in_array($x['k'], ['center', 'supermarket', 'beach'], true) ? 2 : ($x['k'] === 'school' ? 1 : 2);
        if (isset($seen[$key]) || ($per[$x['k']] ?? 0) >= $max) {
            continue;
        }
        $seen[$key] = 1;
        $per[$x['k']] = ($per[$x['k']] ?? 0) + 1;
        $out[] = $x;
    }
    // En yakın 11 + havalimanı her zaman (alıcının ilk sorusu)
    $air = array_values(array_filter($out, fn($x) => $x['k'] === 'airport'));
    $out = array_slice(array_values(array_filter($out, fn($x) => $x['k'] !== 'airport')), 0, 11);
    if ($air) {
        $out[] = $air[0];
    }
    return $out;
}

/** Dile göre sunum: [ad, tür adı, simge, "900 m" / "2,1 km"] */
function ec_landmarks_present(array $items, string $lang): array
{
    return array_map(function ($x) use ($lang) {
        $name = $lang === 'tr' ? $x['name'] : (($lang === 'ru' ? ($x['name_ru'] ?? null) : null) ?: ($x['name_en'] ?? null) ?: $x['name']);
        $dec = in_array($lang, ['tr', 'de', 'ru'], true) ? ',' : '.';
        return [
            'name' => $name,
            'kind' => ec_landmark_kind_name($x['k'], $lang),
            'icon' => ec_landmark_kinds()[$x['k']][0] ?? '•',
            'dist' => $x['m'] < 1000 ? (round($x['m'] / 50) * 50 ?: 50) . ' m' : number_format($x['m'] / 1000, 1, $dec, '') . ' km',
            'm' => (int) $x['m'],
        ];
    }, $items);
}

/** Projenin listesini (yeniden) hesaplar ve kaydeder. Ağ hatasında yalnız sabit noktalar yazılır, 6 saat sonra tekrar denenir. */
function ec_project_landmarks_refresh(int $id): bool
{
    global $wpdb;
    $p = ec_project_row($id);
    if (!$p || $p['lat'] === null || $p['lng'] === null) {
        return false;
    }
    $lat = (float) $p['lat'];
    $lng = (float) $p['lng'];
    $res = ec_landmarks_fetch($lat, $lng);
    $items = is_wp_error($res) ? ec_landmarks_pick([], $lat, $lng) : $res;
    $wpdb->update(ec_table('projects'), ['places' => wp_json_encode(['at' => round($lat, 4) . ',' . round($lng, 4), 'ok' => !is_wp_error($res), 'items' => $items], JSON_UNESCAPED_UNICODE)], ['id' => $id]);
    if (function_exists('ec_cf_purge_add') && $p['status'] === 'published') {
        foreach (EC_LANGS as $l) {
            ec_cf_purge_add([ec_url_project($id, $p['slug'] ?: ec_slugify($p['name']), $l)]);
        }
    }
    if (is_wp_error($res) && !wp_next_scheduled('ec_project_landmarks', [$id])) {
        wp_schedule_single_event(time() + 6 * HOUR_IN_SECONDS, 'ec_project_landmarks', [$id]);
    }
    return !is_wp_error($res);
}
add_action('ec_project_landmarks', 'ec_project_landmarks_refresh');

/** Konum girilmiş/ değişmiş projede listeyi arka planda hazırla */
add_action('ec_project_changed', function ($id) {
    $p = ec_project_row((int) $id);
    if (!$p || $p['lat'] === null) {
        return;
    }
    $pl = !empty($p['places']) ? (array) json_decode((string) $p['places'], true) : [];
    if (($pl['at'] ?? '') !== round((float) $p['lat'], 4) . ',' . round((float) $p['lng'], 4) && !wp_next_scheduled('ec_project_landmarks', [(int) $id])) {
        wp_schedule_single_event(time() + 15, 'ec_project_landmarks', [(int) $id]);
    }
}, 20);

/** Sayfa için kayıtlı liste (ağ isteği yapmaz) */
function ec_project_places(array $p, string $lang): array
{
    $pl = !empty($p['places']) ? (array) json_decode((string) $p['places'], true) : [];
    return ec_landmarks_present((array) ($pl['items'] ?? []), $lang);
}
