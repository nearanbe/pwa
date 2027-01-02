<?php
/**
 * Proje özellikleri testi (eklenti 1.59.0): süzgeç/sıralama, SATILDI, takip bildirimi, istatistik, yakın yerler, PDF.
 * YALNIZCA YEREL test sitesinde:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/proje-ozellik-test.php
 * Kendi geçici üyesini ve projelerini oluşturur, sonunda siler.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info))) . "\n";
};
$mails = [];
add_filter('pre_wp_mail', function ($r, $a) use (&$mails) {
    $mails[] = $a;
    return true;
}, 10, 2);
add_filter('ec_project_gate', '__return_true'); // paket kapısı bu testin konusu değil
$wpdb->insert(ec_table('agents'), ['kind' => 'insaat', 'name' => 'Test Özellik İnşaat', 'slug' => 'test-ozellik-' . wp_rand(1000, 9999), 'email' => 'oz' . wp_rand() . '@example.com', 'status' => 'active', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
$aid = (int) $wpdb->insert_id;
$muaf = (array) get_option('ec_paket_muaf', []);
update_option('ec_paket_muaf', array_merge($muaf, [$aid]), false);
$ids = [];
$mk = function (array $x) use ($aid, &$ids) {
    $r = ec_project_create(array_merge(['name' => 'TÖzellik ' . wp_rand(), 'city' => 'iskele', 'status' => 'published', 'agent_id' => $aid], $x), 'panel');
    $id = is_array($r) ? (int) ($r['id'] ?? 0) : (int) $r;
    $ids[] = $id;
    return $id;
};
try {
    $y = (int) gmdate('Y');
    $a = $mk(['price_min_gbp' => 90000, 'delivery_date' => ($y + 1) . '-06-01', 'build_status' => 'construction', 'lat' => 35.33, 'lng' => 33.31,
        'unit_types' => [['type' => '1+1', 'price_from_gbp' => 90000, 'available' => 2]],
        'stock' => [['b' => 'A', 'f' => '1', 'no' => 'A-1', 'type' => '1+1', 'price' => 90000, 'st' => 'avail'], ['b' => 'A', 'f' => '1', 'no' => 'A-2', 'type' => '1+1', 'price' => 95000, 'st' => 'sold']]]);
    $b = $mk(['price_min_gbp' => 150000, 'delivery_date' => ($y + 3) . '-06-01', 'build_status' => 'completed',
        'stock' => [['b' => 'B', 'no' => 'B-1', 'type' => '2+1', 'st' => 'sold'], ['b' => 'B', 'no' => 'B-2', 'type' => '2+1', 'st' => 'sold']]]);
    $t('projeler oluştu', $a > 0 && $b > 0, [$a, $b]);
    $ra = ec_project_row($a);
    $rb = ec_project_row($b);
    $t('A satılmadı', !ec_project_sold_out($ra));
    $t('B tümü satıldı → SATILDI', ec_project_sold_out($rb));
    $t('daire tipi available=0 → SATILDI', ec_project_sold_out(['stock' => null, 'unit_types' => wp_json_encode([['type' => '1+1', 'available' => 0]])]));
    $t('available alanı yoksa SATILDI sayılmaz', !ec_project_sold_out(['stock' => null, 'unit_types' => wp_json_encode([['type' => '1+1']])]));

    $only = fn(array $list) => array_values(array_filter(array_map(fn($p) => (int) $p['id'], $list), fn($i) => in_array($i, [$a, $b], true)));
    $t('şehir süzgeci', $only(ec_projects_search(['city' => 'iskele'], 'tr', 300)) && !$only(ec_projects_search(['city' => 'girne'], 'tr', 300)));
    $t('en çok fiyat 100.000', $only(ec_projects_search(['city' => 'iskele', 'max' => 100000], 'tr', 300)) === [$a]);
    $t('hazır teslim = tamamlanan', $only(ec_projects_search(['city' => 'iskele', 'delivery' => 'ready'], 'tr', 300)) === [$b]);
    $t('teslim yılı süzgeci', $only(ec_projects_search(['city' => 'iskele', 'delivery' => (string) ($y + 1)], 'tr', 300)) === [$a]);
    $t('firma süzgeci', count($only(ec_projects_search(['dev' => $aid], 'tr', 300))) === 2);
    $t('firma listesinde', isset(ec_project_developers()[$aid]));
    $s = $only(ec_projects_search(['dev' => $aid, 'sort' => 'price_desc'], 'tr', 300));
    $t('satılan proje her sıralamada sonda', end($s) === $b, $s);

    // İstatistik
    ec_stats_add(EC_PROJECT_STAT_BASE + $a, 'view');
    ec_stats_add(EC_PROJECT_STAT_BASE + $a, 'fav');
    $st = ec_project_stat_totals($a);
    $t('proje istatistiği (görüntülenme + favori)', ($st['views'] ?? 0) >= 1 && ($st['fav'] ?? 0) >= 1, $st);

    // Takip bildirimi (e-posta, onaylı)
    delete_transient('ec_rl_alert_' . substr(ec_ip_hash(), 0, 16)); // art arda çalıştırmada hız sınırı
    $al = ec_alert_create(['kind' => 'project', 'project_id' => $a, 'email' => 'izleyen@example.com', 'lang' => 'tr']);
    $t('takip kaydı oluştu', !is_wp_error($al), is_wp_error($al) ? $al->get_error_message() : '');
    $aRow = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('alerts') . " WHERE kind = 'project' AND listing_id = %d", $a), ARRAY_A);
    $wpdb->update(ec_table('alerts'), ['confirmed' => 1], ['id' => $aRow['id']]);
    $t('başlangıç satıştaki sayısı 1', (int) $aRow['last_value'] === 1, $aRow['last_value']);
    $t('değişiklik yokken bildirim yok', ec_alerts_project_run($a) === 0);
    ec_project_update($a, ['stock' => [['b' => 'A', 'f' => '1', 'no' => 'A-1', 'type' => '1+1', 'price' => 90000, 'st' => 'avail'], ['b' => 'A', 'f' => '1', 'no' => 'A-2', 'type' => '1+1', 'price' => 95000, 'st' => 'avail']]]);
    $mails = [];
    $t('daire boşalınca bildirim', ec_alerts_project_run($a) === 1);
    $t('e-posta proje adını içeriyor', $mails && str_contains($mails[0]['message'], $ra['name']), $mails[0]['message'] ?? '');
    ec_project_update($a, ['updates' => [['d' => gmdate('Y-m'), 'pct' => 50, 'tr' => 'Çatı bitti']]]);
    $t('12 saat içinde ikinci bildirim yok', ec_alerts_project_run($a) === 0);
    $wpdb->update(ec_table('alerts'), ['last_sent' => gmdate('Y-m-d H:i:s', time() - 13 * HOUR_IN_SECONDS)], ['id' => $aRow['id']]);
    ec_project_update($a, ['updates' => [['d' => gmdate('Y-m'), 'pct' => 55, 'tr' => 'Sıva başladı'], ['d' => gmdate('Y-m', strtotime('-1 month')), 'pct' => 50, 'tr' => 'Çatı bitti']]]);
    $t('yeni inşaat notunda bildirim', ec_alerts_project_run($a) === 1);
    $t('yayında olmayan projeye takip yok', is_wp_error(ec_alert_create(['kind' => 'project', 'project_id' => 999999999, 'email' => 'x@example.com'])));

    // Yakın yerler (Overpass taklidi)
    $fake = ['elements' => [
        ['type' => 'node', 'lat' => 35.335, 'lon' => 33.315, 'tags' => ['amenity' => 'hospital', 'name' => 'Test Hastanesi']],
        ['type' => 'node', 'lat' => 35.34, 'lon' => 33.32, 'tags' => ['shop' => 'supermarket', 'name' => 'Test Market']],
    ]];
    $items = ec_landmarks_pick(ec_landmarks_parse($fake, 35.33, 33.31), 35.33, 33.31);
    $names = array_column($items, 'name');
    $t('yakın yerler: hastane ve market', in_array('Test Hastanesi', $names, true) && in_array('Test Market', $names, true), $names);
    $t('havalimanı her zaman listede', (bool) array_filter($items, fn($i) => ($i['k'] ?? '') === 'airport'), $items);
    $pres = ec_landmarks_present($items, 'en');
    $t('mesafe biçimi', (bool) preg_match('/^\d+ m$|^\d+[.,]\d km$|^\d+ km$/', $pres[0]['dist'] ?? ''), $pres[0] ?? []);

    // Gömülü KKTC verisi (1.60): ağ kapalıyken de çalışır
    $netCalls = 0;
    $block = function ($pre, $args, $url) use (&$netCalls) {
        $netCalls++;
        return new WP_Error('kapali', 'ağ kapalı');
    };
    add_filter('pre_http_request', $block, 1, 3);
    $t('veri dosyası yüklü (1000+ yer)', count(ec_osm_data()) > 1000, count(ec_osm_data()));
    $lm = ec_landmarks_fetch(35.3364, 33.3190); // Girne merkez
    $kinds = array_column($lm, 'k');
    $t('Girne: hastane + plaj + üniversite bulundu', in_array('hospital', $kinds, true) && in_array('beach', $kinds, true) && in_array('university', $kinds, true), $kinds);
    $t('Girne: genel adlar elendi', !array_filter($lm, fn($x) => in_array(mb_strtolower($x['name']), ['beach', 'library', 'sağlık merkezi'], true)), array_column($lm, 'name'));
    $t('ad süzgeci', !ec_landmark_name_ok('university', 'Library') && !ec_landmark_name_ok('university', 'Girne Üniversitesi Tıp Fakültesi') && ec_landmark_name_ok('university', 'Girne Amerikan Üniversitesi') && !ec_landmark_name_ok('mall', 'yıkım aşamasında kapalı iflas') && !ec_landmark_name_ok('beach', 'Beach') && !ec_landmark_name_ok('school', 'Çağdaş Müzık Derneği - Sanat Merkezi') && ec_landmark_name_ok('school', 'Girne Maarif Anaokulu'));
    $t('okul en çok 3 km', !array_filter($lm, fn($x) => $x['k'] === 'school' && $x['m'] > 3000));
    $t('Güney Kıbrıs yeri yok (Limasol çevresi boş)', ec_osm_around(34.68, 33.04, 12000)['elements'] === []);
    $nb = ec_nearby(35.3364, 33.3190);
    $t('ilan yakın yerleri ağsız çalışıyor', !is_wp_error($nb) && count(array_filter($nb['items'])) >= 4, is_wp_error($nb) ? $nb->get_error_message() : array_map('count', $nb['items']));
    $t('ilan yakın yerleri 2 km içinde', !is_wp_error($nb) && !array_filter(array_merge(...array_values($nb['items'])), fn($x) => $x['m'] > EC_NEARBY_RADIUS));
    $t('hiç ağ isteği yapılmadı', $netCalls === 0, $netCalls);
    $wpdb->update(ec_table('projects'), ['lat' => 35.3364, 'lng' => 33.3190, 'places' => null], ['id' => $a]);
    do_action('ec_project_changed', $a);
    $pl = json_decode((string) $wpdb->get_var($wpdb->prepare('SELECT places FROM ' . ec_table('projects') . ' WHERE id=%d', $a)), true);
    $t('konum girilince liste anında hazır', !empty($pl['ok']) && count($pl['items'] ?? []) >= 5 && ($pl['v'] ?? '') === ec_osm_version(), $pl);
    remove_filter('pre_http_request', $block, 1);

    // Otomatik çeviri: yalnız eksik diller, firmanın yazdığına dokunulmaz
    $wpdb->update(ec_table('projects'), ['desc_tr' => 'Denize yakın site.', 'desc_en' => 'Near the sea.', 'desc_ru' => null, 'desc_de' => null, 'desc_ar' => null], ['id' => $a]);
    $t('eksik diller ru/de/ar', ec_autotr_project_missing($a) === ['ru', 'de', 'ar'], ec_autotr_project_missing($a));
    $sent = null;
    $fake = function ($pre, $args, $url) use (&$sent) {
        if (!str_contains($url, 'api.anthropic.com')) {
            return $pre;
        }
        $sent = json_decode($args['body'], true);
        $txt = wp_json_encode(['ru' => 'Рядом с морем.', 'de' => 'Nahe am Meer.', 'ar' => 'بالقرب من البحر.']);
        return ['headers' => [], 'body' => wp_json_encode(['content' => [['type' => 'text', 'text' => $txt]]]), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
    };
    add_filter('pre_http_request', $fake, 50, 3);
    $keyBk = get_option('ec_ai');
    if (empty(ec_ai_settings()['key'])) {
        update_option('ec_ai', array_merge((array) $keyBk, ['key' => 'test-anahtar']), false);
    }
    $r = ec_autotr_project_fill($a);
    remove_filter('pre_http_request', $fake, 50);
    update_option('ec_ai', $keyBk, false);
    $pa = ec_project_row($a);
    $t('çeviri kaydedildi', $r === ['desc_ru', 'desc_de', 'desc_ar'] && $pa['desc_de'] === 'Nahe am Meer.', [$r, $pa['desc_de']]);
    $t('firmanın TR/EN metni korunuyor', $pa['desc_tr'] === 'Denize yakın site.' && $pa['desc_en'] === 'Near the sea.');
    $t('istekte yalnız eksik diller istendi', ($sent['output_config']['format']['schema']['required'] ?? []) === ['ru', 'de', 'ar']);
    $t('sonra eksik dil yok', ec_autotr_project_missing($a) === []);

    // Sosyal medya: yeni proje ve inşaat notu
    $t('yeni proje paylaşımı zamanlandı', (bool) wp_next_scheduled('ec_pj_social_post', [$a, 'new']));
    $t('günlük notu paylaşımı zamanlandı', (bool) wp_next_scheduled('ec_pj_social_post', [$a, 'log']));
    $wpdb->insert(ec_table('social_accounts'), ['agent_id' => 0, 'page_id' => 'TESTPAGE', 'page_name' => 'Test Sayfa', 'ig_user_id' => 'TESTIG', 'token_enc' => ec_encrypt('tok'), 'fb_on' => 1, 'ig_on' => 1, 'status' => 'ok', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    $accId = (int) $wpdb->insert_id;
    $img = glob(ec_photo_base()['dir'] . '/*/*-l.webp')[0] ?? '';
    if ($img) {
        $tmp = wp_tempnam('pj') . '.webp';
        copy($img, $tmp);
        ec_project_set_cover($a, $tmp);
        @unlink($tmp);
    }
    $calls = [];
    $g = function ($pre, $args, $url) use (&$calls) {
        if (!str_contains($url, 'graph.facebook.com')) {
            return $pre;
        }
        $calls[] = [$args['method'] ?? 'GET', preg_replace('~^https://graph\.facebook\.com/v[\d.]+/~', '', strtok($url, '?')), $args['body'] ?? []];
        $path = end($calls)[1];
        $body = str_contains($path, 'TESTIG/media') && !str_contains($path, 'publish') ? ['id' => 'C1'] : (str_ends_with($path, 'C1') ? ['status_code' => 'FINISHED'] : ['id' => 'P' . count($calls), 'permalink' => 'https://x/p', 'permalink_url' => 'https://x/p']);
        return ['headers' => [], 'body' => wp_json_encode($body), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
    };
    add_filter('pre_http_request', $g, 50, 3);
    $siteAuto = ec_social_settings()['site_auto'];
    $res = ec_pj_social_post($a, 'new');
    $mine = array_filter($res, fn($k) => str_starts_with($k, 'Test Sayfa/'), ARRAY_FILTER_USE_KEY);
    $t('Facebook ve Instagram’a gönderildi', $siteAuto ? $mine === ['Test Sayfa/facebook' => 'ok', 'Test Sayfa/instagram' => 'ok'] : true, $res);
    $feed = array_values(array_filter($calls, fn($c) => $c[1] === 'TESTPAGE/feed'));
    $t('Facebook metni proje adını ve bağlantısını içeriyor', !$siteAuto || ($feed && str_contains((string) ($feed[0][2]['message'] ?? ''), $ra['name']) && str_contains((string) $feed[0][2]['message'], '/proje/')), $feed[0][2]['message'] ?? '');
    $t('7 gün içinde ikinci inşaat paylaşımı yok', ec_pj_social_post($a, 'log') === ['skip' => '7 gün dolmadı']);
    remove_filter('pre_http_request', $g, 50);
    $wpdb->delete(ec_table('social_accounts'), ['id' => $accId]);
    $deneme = $mk(['name' => 'Kontrol (Deneme)']);
    $t('(Deneme) proje paylaşılmaz', !wp_next_scheduled('ec_pj_social_post', [$deneme, 'new']));

    // PDF
    foreach (['tr', 'ar'] as $l) {
        $f = ec_project_pdf_file($a, $l);
        $t("PDF $l üretildi", !is_wp_error($f) && is_file($f) && file_get_contents($f, false, null, 0, 5) === '%PDF-', is_wp_error($f) ? $f->get_error_message() : '');
    }
    $f1 = ec_project_pdf_file($a, 'tr');
    $t('PDF önbellekten (aynı dosya)', $f1 === ec_project_pdf_file($a, 'tr'));
    $t('taslak projeye PDF yok', is_wp_error(ec_project_pdf_file($mk(['status' => 'draft']), 'tr')));
} finally {
    foreach (array_filter($ids) as $id) {
        wp_clear_scheduled_hook('ec_pj_social_post', [$id, 'new']);
        wp_clear_scheduled_hook('ec_pj_social_post', [$id, 'log']);
        wp_clear_scheduled_hook('ec_project_fill_langs', [$id]);
        $wpdb->delete(ec_table('alerts'), ['kind' => 'project', 'listing_id' => $id]);
        $wpdb->delete(ec_table('stats'), ['listing_id' => EC_PROJECT_STAT_BASE + $id]);
        foreach ((array) glob(ec_photo_base()['dir'] . '/proje-' . $id . '/*') as $x) {
            @unlink($x);
        }
        @rmdir(ec_photo_base()['dir'] . '/proje-' . $id);
        $wpdb->delete(ec_table('projects'), ['id' => $id]);
    }
    $wpdb->delete(ec_table('agents'), ['id' => $aid]);
    update_option('ec_paket_muaf', $muaf, false);
}
echo "\n$ok başarılı, $bad hatalı\n";
