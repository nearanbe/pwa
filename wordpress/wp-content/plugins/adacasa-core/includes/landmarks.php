<?php
/**
 * Proje "yakınında neler var" listesi (1.59): adı ve mesafesiyle önemli yerler.
 * - Sabit noktalar (havalimanı, şehir merkezleri, limanlar) hesapla bulunur, ağ isteği yok.
 * - Hastane, üniversite, AVM/süpermarket, plaj, marina, okul: eklentideki KKTC OpenStreetMap verisi
 *   (data/osm-kktc.json, nearby.php ec_osm_around), 12 km çevre. Canlı Overpass sorgusu yok (1.60).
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

/** Önemli yerler (12 km, okul 3 km), gömülü veriden. Ağ isteği yok; hep dizi döner. */
function ec_landmarks_fetch(float $lat, float $lng): array
{
    $json = ec_osm_around($lat, $lng, 12000);
    $json['elements'] = array_values(array_filter($json['elements'], fn($e) => ($e['tags']['amenity'] ?? '') !== 'school' || ec_haversine($lat, $lng, $e['lat'], $e['lon']) <= 3000));
    return ec_landmarks_parse($json, $lat, $lng);
}

/** Ham veride genel ya da yanlış etiketli adları ele (ör. "Beach", kampüs içi "Library", kapanmış AVM) */
function ec_landmark_name_ok(string $k, string $name): bool
{
    $n = mb_strtolower(trim($name));
    if (mb_strlen($n) < 3 || in_array($n, ['beach', 'plaj', 'beach club', 'library', 'medical center', 'sağlık merkezi', 'school', 'okul', 'market', 'supermarket', 'süpermarket', 'hospital', 'hastane', 'university', 'marina', 'mall', 'avm'], true)) {
        return false;
    }
    return match ($k) {
        'university' => (bool) preg_match('/(üniversite|universit|university|kampüs|kampus|campus|akademi)/iu', $n) && !preg_match('/(fakülte|faculty|yüksekokul|dispanser|building|watch|office|center|merkez)/iu', $n),
        'hospital' => (bool) preg_match('/(hastane|hospital|klinik|clinic|tüp bebek|ivf)/iu', $n) && !preg_match('/(diş|dental|dent|laboratuvar|fakülte)/iu', $n),
        'mall' => !preg_match('/(iflas|kapalı|yıkım|pazarı)/iu', $n),
        'school' => (bool) preg_match('/(okul|kolej|lise|school|college|academy|akademi|kreş|anaokul)/iu', $n),
        default => true,
    };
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
        if (!$k || !ec_landmark_name_ok($k, (string) $t['name'])) {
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

/** Projenin listesini (yeniden) hesaplar ve kaydeder (yerel veri; ağ isteği yok). */
function ec_project_landmarks_refresh(int $id): bool
{
    global $wpdb;
    $p = ec_project_row($id);
    if (!$p || $p['lat'] === null || $p['lng'] === null) {
        return false;
    }
    $lat = (float) $p['lat'];
    $lng = (float) $p['lng'];
    $items = ec_landmarks_fetch($lat, $lng);
    $wpdb->update(ec_table('projects'), ['places' => wp_json_encode(['at' => round($lat, 4) . ',' . round($lng, 4), 'v' => ec_osm_version(), 'ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE)], ['id' => $id]);
    if (function_exists('ec_cf_purge_add') && $p['status'] === 'published') {
        foreach (EC_LANGS as $l) {
            ec_cf_purge_add([ec_url_project($id, $p['slug'] ?: ec_slugify($p['name']), $l)]);
        }
    }
    return true;
}
add_action('ec_project_landmarks', 'ec_project_landmarks_refresh');

/** Konum girilmiş/ değişmiş projede listeyi arka planda hazırla */
add_action('ec_project_changed', function ($id) {
    $p = ec_project_row((int) $id);
    if (!$p || $p['lat'] === null) {
        return;
    }
    $pl = !empty($p['places']) ? (array) json_decode((string) $p['places'], true) : [];
    if (($pl['at'] ?? '') !== round((float) $p['lat'], 4) . ',' . round((float) $p['lng'], 4) || ($pl['v'] ?? '') !== ec_osm_version()) {
        ec_project_landmarks_refresh((int) $id); // yerel hesap, anında
    }
}, 20);

/** Yer verisi dosyası yenilenince (ya da eski Overpass sonucu duruyorsa) tüm projeleri bir kez yeniden hesapla */
function ec_landmarks_upgrade(): int
{
    global $wpdb;
    if (get_option('ec_osm_v') === ec_osm_version()) {
        return 0;
    }
    update_option('ec_osm_v', ec_osm_version(), false);
    $ids = $wpdb->get_col('SELECT id FROM ' . ec_table('projects') . ' WHERE lat IS NOT NULL AND lng IS NOT NULL');
    foreach ($ids as $pid) {
        ec_project_landmarks_refresh((int) $pid);
    }
    return count($ids);
}
add_action('admin_init', 'ec_landmarks_upgrade');
add_action('ec_daily', 'ec_landmarks_upgrade');

/** Sayfa için kayıtlı liste (ağ isteği yapmaz) */
function ec_project_places(array $p, string $lang): array
{
    $pl = !empty($p['places']) ? (array) json_decode((string) $p['places'], true) : [];
    return ec_landmarks_present((array) ($pl['items'] ?? []), $lang);
}
