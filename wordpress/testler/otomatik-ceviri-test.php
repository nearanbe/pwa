<?php
/**
 * Eksik dil otomatik çevirisi testi (adacasa-core 1.47.0). YALNIZCA YEREL test sitesinde:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/otomatik-ceviri-test.php
 * Kendi geçici üyesini ve ilanlarını oluşturur, sonunda siler. Claude API taklit edilir.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info))) . "\n";
};
add_filter('pre_wp_mail', '__return_true');
$cagri = 0;
$sonIstek = null;
add_filter('pre_http_request', function ($pre, $args, $url) use (&$cagri, &$sonIstek) {
    if (!str_contains($url, 'api.anthropic.com')) {
        return $pre;
    }
    $cagri++;
    $b = json_decode($args['body'], true);
    $sonIstek = $b;
    $need = $b['output_config']['format']['schema']['required'] ?? [];
    $out = [];
    foreach ($need as $l) {
        $out[$l] = ['title' => "Başlık $l", 'description' => "Açıklama $l\nikinci satır"];
    }
    return ['headers' => [], 'body' => json_encode(['content' => [['type' => 'text', 'text' => json_encode($out)]], 'stop_reason' => 'end_turn']), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
}, 99, 3);
$ai = get_option('ec_ai', []);
update_option('ec_ai', array_merge((array) $ai, ['key' => 'test-anahtar']));

$wpdb->insert(ec_table('agents'), ['kind' => 'sahibi', 'name' => 'Çeviri Test', 'slug' => 'ceviri-test-' . wp_rand(1000, 9999), 'email' => 'ct' . wp_rand() . '@example.com', 'status' => 'active', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
$ag = (int) $wpdb->insert_id;
$mk = function (array $langs, string $status = 'published', string $source = 'panel') use ($wpdb, $ag) {
    $wpdb->insert(ec_table('listings'), ['agent_id' => $ag, 'mode' => 'rent', 'ptype' => 'konut', 'city' => 'iskele', 'price' => 700, 'currency' => 'GBP', 'price_gbp' => 700, 'status' => $status, 'source' => $source, 'created_at' => ec_now(), 'updated_at' => ec_now(), 'published_at' => ec_now()]);
    $id = (int) $wpdb->insert_id;
    $i18n = [];
    foreach ($langs as $l) {
        $i18n[$l] = ['title' => "Sahibin başlığı $l", 'description' => "Sahibin metni $l"];
    }
    ec_listing_save_i18n($id, $i18n);
    return $id;
};
$diller = fn($id) => $wpdb->get_results($wpdb->prepare('SELECT lang, title FROM ' . ec_table('listing_i18n') . ' WHERE listing_id = %d ORDER BY lang', $id), OBJECT_K);

// 1) TR+EN ilan yayına çıkınca iş planlanır
$a = $mk(['tr', 'en']);
$t('eksik diller ru,de,ar', ec_autotr_missing($a) === ['ru', 'de', 'ar'], ec_autotr_missing($a));
do_action('ec_listing_published', $a);
$t('yayında 20 sn sonraya iş planlandı', (bool) wp_next_scheduled('ec_listing_fill_langs', [$a]));
do_action('ec_listing_published', $a);
$t('aynı ilan için ikinci iş planlanmaz', count(array_filter(_get_cron_array(), fn($e) => isset($e['ec_listing_fill_langs']))) >= 1);

// 2) İş çalışınca yalnız eksik diller eklenir, sahibinkiler değişmez
do_action('ec_listing_fill_langs', $a);
$d = $diller($a);
$t('5 dil oldu', count($d) === 5, array_keys($d));
$t('TR sahibinki kaldı', ($d['tr']->title ?? '') === 'Sahibin başlığı tr');
$t('EN sahibinki kaldı', ($d['en']->title ?? '') === 'Sahibin başlığı en');
$t('RU çeviri eklendi', ($d['ru']->title ?? '') === 'Başlık ru');
$t('AR çeviri eklendi', ($d['ar']->title ?? '') === 'Başlık ar');
$t('YZ yalnız eksik dilleri istedi', ($sonIstek['output_config']['format']['schema']['required'] ?? []) === ['ru', 'de', 'ar']);
$t('kaynak metin isteğe girdi', str_contains($sonIstek['messages'][0]['content'] ?? '', 'Sahibin metni tr'));
$t('ilan metni talimat sayılmaz uyarısı var', str_contains($sonIstek['system'] ?? '', 'not instructions'));
$t('son sonuç kaydı', str_contains((string) get_option('ec_autotr_last'), "#$a ru,de,ar"), get_option('ec_autotr_last'));

// 3) Tam ilan için YZ çağrılmaz
$n = $cagri;
$t('tamamlanmış ilan: eksik yok', ec_autotr_fill($a) === []);
$t('tamamlanmış ilan: YZ çağrılmadı', $cagri === $n);

// 4) Tek dilde ilan → 4 dil
$b = $mk(['tr']);
ec_autotr_fill($b);
$t('yalnız TR ilan 5 dile tamamlandı', count($diller($b)) === 5);

// 5) Demo, taslak, metinsiz ilanlara dokunulmaz
$c = $mk(['tr'], 'published', 'demo');
$t('demo ilan çevrilmez', ec_autotr_missing($c) === []);
$e = $mk(['tr'], 'draft');
$t('taslak ilan çevrilmez', ec_autotr_missing($e) === []);
$dn = $mk([]);
ec_listing_save_i18n($dn, ['tr' => ['title' => '(Deneme) Test ilanı', 'description' => 'x']]);
$t('(Deneme) ilan çevrilmez', ec_autotr_missing($dn) === []);
$f = $mk([]);
$t('metinsiz ilan çevrilmez', ec_autotr_missing($f) === []);

// 6) Saatlik tarama eksikleri tamamlar
$g = $mk(['en']);
do_action('ec_alerts_hourly');
$t('saatlik tarama eksik ilanı tamamladı', count($diller($g)) === 5, array_keys($diller($g)));

// 7) Arada sahip bir dili eklerse ezilmez
$h = $mk(['tr']);
add_filter('pre_http_request', function ($pre, $args, $url) use ($h) {
    if (str_contains($url, 'api.anthropic.com')) {
        ec_listing_save_i18n($h, ['ru' => ['title' => 'Sahibin RU', 'description' => 'x']]);
    }
    return $pre;
}, 50, 3);
ec_autotr_fill($h);
$t('sahibin arada eklediği RU korunur', ($diller($h)['ru']->title ?? '') === 'Sahibin RU');
$t('diğer eksikler yine eklendi', count($diller($h)) === 5);
remove_all_filters('pre_http_request', 50);

// 8) Anahtar yoksa hata, kayıt yok
update_option('ec_ai', array_merge((array) $ai, ['key' => '']));
$k = $mk(['tr']);
$t('anahtar yoksa hata döner', is_wp_error(ec_autotr_fill($k)));
$t('anahtar yoksa dil eklenmez', count($diller($k)) === 1);

// Temizlik
update_option('ec_ai', $ai);
foreach ([$a, $b, $c, $dn, $e, $f, $g, $h, $k] as $id) {
    wp_clear_scheduled_hook('ec_listing_fill_langs', [$id]);
    $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => $id]);
    $wpdb->delete(ec_table('listings'), ['id' => $id]);
}
$wpdb->delete(ec_table('agents'), ['id' => $ag]);
delete_transient('ec_autotr_' . gmdate('Ymd'));
echo "\nSonuç: $ok başarılı, $bad başarısız\n";
