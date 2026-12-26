<?php
/**
 * İlan sayfası ekleri (eklenti 1.61, tema 1.46): ilan tarihi/son güncelleme, takasa açık (yalnız satılık),
 * ofisin diğer ilanları şeridi (danışmanın ilanında bağlı ofisin ilanları), Chrome eklentisi #swap eşlemesi.
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/ilan-sayfa-ekleri-test.php
 * Kendi geçici üyelerini/ilanlarını oluşturur, sonunda siler.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info))) . "\n";
};
add_filter('pre_wp_mail', '__return_true');
add_filter('pre_http_request', fn($pre, $args, $url) => str_contains($url, '127.0.0.1') ? $pre : new WP_Error('kapali', 'test'), 1, 3);
$muafBk = get_option('ec_paket_muaf', []);
$agents = [];
$ids = [];
$mk = function (string $kind, string $name, ?int $parent = null) use ($wpdb, &$agents) {
    $wpdb->insert(ec_table('agents'), ['kind' => $kind, 'name' => $name, 'slug' => sanitize_title($name . '-' . wp_rand(1000, 9999)), 'email' => 'test' . wp_rand() . '@example.com', 'status' => 'active', 'parent_id' => $parent, 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return $agents[] = (int) $wpdb->insert_id;
};
$L = function (int $aid, array $extra = []) use (&$ids) {
    $r = ec_listing_create(array_merge(['mode' => 'sale', 'ptype' => 'konut', 'subtype' => 'daire', 'city' => 'girne', 'price' => 150000, 'currency' => 'GBP', 'deed_type' => 'turk-kocani', 'rooms' => '2+1', 'status' => 'published',
        'i18n' => ['tr' => ['title' => 'Sayfa testi daire ' . wp_rand(), 'description' => 'Test ilanı açıklaması']]], $extra), $aid, 'panel');
    if (!is_wp_error($r)) {
        $ids[] = (int) $r;
    }
    return $r;
};
try {
    $O = $mk('ofis', 'Test Sahil Emlak');
    $D = $mk('danisman', 'Test Danışman', $O);
    update_option('ec_paket_muaf', array_merge((array) $muafBk, [$O, $D]), false);

    // Takas
    $t('takas özelliği tanımlı (5 dil)', isset(ec_features()['takas']) && count(array_filter(ec_features()['takas'])) === 5);
    $s = $L($D, ['features' => ['takas', 'balkon']]);
    $t('satılık ilan oluştu', !is_wp_error($s), is_wp_error($s) ? $s->get_error_message() : '');
    $row = ec_listing_get((int) $s, 'tr', false);
    $t('satılıkta takas kaydedildi', in_array('takas', (array) $row['features'], true), $row['features'] ?? null);
    $r = $L($O, ['mode' => 'rent', 'price' => 900, 'status' => 'draft', 'features' => ['takas', 'klima']]);
    $rr = ec_listing_get((int) $r, 'tr', false);
    $t('kiralıkta takas atıldı, diğer özellik kaldı', !in_array('takas', (array) $rr['features'], true) && in_array('klima', (array) $rr['features'], true), $rr['features'] ?? null);
    $u = $L($O, ['features' => ['takas'], 'status' => 'draft']);
    $up = ec_listing_update((int) $u, ['mode' => 'rent', 'price' => 800]);
    $t('güncelleme kabul edildi', !is_wp_error($up), is_wp_error($up) ? $up->get_error_message() : '');
    $ur = ec_listing_get((int) $u, 'tr', false);
    $t('satılık → kiralık güncellemede takas atıldı', !in_array('takas', (array) $ur['features'], true), $ur['features'] ?? null);
    foreach (range(1, 3) as $i) {
        $L($O);
    }

    // Eklenti eşlemesi
    $cfg = ec_ext_config()['sites']['101evler'] ?? null;
    $hasSwap = false;
    array_walk_recursive($cfg, function ($v, $k) use (&$hasSwap) { if ($v === '#swap') { $hasSwap = true; } });
    $t('101evler eşlemesinde #swap var', $hasSwap);

    // Sayfa
    $a = ec_listing_get((int) $s, 'tr');
    $res = wp_remote_get(str_replace(home_url(), 'http://127.0.0.1:8080', $a['url']), ['timeout' => 30]);
    $h = (string) wp_remote_retrieve_body($res);
    $t('ilan sayfası 200', wp_remote_retrieve_response_code($res) === 200, is_wp_error($res) ? $res->get_error_message() : wp_remote_retrieve_response_code($res));
    $today = wp_date('d.m.Y');
    $t('ilan tarihi satırı', str_contains($h, 'İlan tarihi') && str_contains($h, $today));
    $t('başlıkta eklenme tarihi', str_contains($h, $today . ' tarihinde eklendi'));
    $t('takasa açık görünüyor', substr_count($h, 'Takasa açık') >= 2);
    $t('takas özellik grubunda tekrar etmiyor', !preg_match('~<ul class="featlist">[^<]*(<li>[^<]*</li>)*<li>Takasa açık</li>~', $h));
    $t('ofisin diğer ilanları şeridi (danışman ilanında ofis adı)', str_contains($h, 'Test Sahil Emlak: diğer ilanlar') && str_contains($h, 'class="feat offrow"'));
    preg_match('~class="feat offrow">(.*?)</section>~s', $h, $m);
    $t('şeritte mevcut ilan yok, ofis ilanları var', isset($m[1]) && !str_contains($m[1], '-' . (int) $s . '/') && substr_count($m[1], 'class="card') >= 4, isset($m[1]) ? substr_count($m[1], 'class="card') : 'şerit yok');
    $t('JSON-LD dateModified', str_contains($h, '"dateModified"'));
    $t('özellik gizli değilse "Son güncelleme" yalnız farklı günde', !str_contains($h, 'Son güncelleme'));

} finally {
    foreach ($ids as $id) {
        if (function_exists('ec_listing_delete')) {
            ec_listing_delete($id);
        } else {
            $wpdb->delete(ec_table('listings'), ['id' => $id]);
        }
    }
    foreach ($agents as $aid) {
        $wpdb->delete(ec_table('agents'), ['id' => $aid]);
    }
    update_option('ec_paket_muaf', $muafBk, false);
}
echo "\n$ok başarılı, $bad hatalı\n";
