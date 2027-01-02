<?php
/**
 * Mülk Yönetimi testi (eklenti 1.36.0). YALNIZCA YEREL test sitesinde:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/pm-test.php
 * Kendi geçici üyesini ve mülklerini oluşturur, sonunda siler. Telegram ve e-posta gönderilmez.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info, JSON_UNESCAPED_UNICODE))) . "\n";
};
add_filter('pre_wp_mail', '__return_true');
add_filter('pre_http_request', function ($pre, $args, $url) {
    return str_contains($url, 'api.telegram.org') ? ['response' => ['code' => 200], 'body' => '{"ok":true,"result":{}}', 'headers' => [], 'cookies' => []] : $pre;
}, 10, 3);
$codes = array_flip((array) get_option('ec_pkg_codes', []));
$uid = wp_insert_user(['user_login' => 'pmtest' . wp_rand(), 'user_pass' => wp_generate_password(), 'user_email' => 'pm' . wp_rand() . '@example.org']);
$wpdb->insert(ec_table('agents'), ['kind' => 'owner', 'name' => 'PM Test Sahibi', 'slug' => 'pm-test-' . wp_rand(1000, 9999), 'email' => 'pm' . wp_rand() . '@example.com', 'status' => 'active', 'email_verified' => 1, 'wp_user_id' => $uid, 'created_at' => ec_now(), 'updated_at' => ec_now()]);
$A = (int) $wpdb->insert_id;
$rest = function (string $method, string $path, array $body = [], array $query = []) {
    $r = new WP_REST_Request($method, '/emlak/v1/me/pm' . $path);
    if ($body) {
        $r->set_header('content-type', 'application/json');
        $r->set_body(wp_json_encode($body));
    }
    foreach ($query as $k => $v) {
        $r->set_param($k, $v);
    }
    $res = rest_do_request($r);
    return [$res->get_status(), $res->get_data()];
};
$tmpFiles = [];
try {
    $t('paket kodları var (mulk, mulk_pro, yıllık)', isset($codes['mulk'], $codes['mulk_pro'], $codes['mulk_yil'], $codes['mulk_pro_yil']), array_keys($codes));
    [$s] = $rest('GET', '');
    $t('girişsiz 401', $s === 401, $s);
    wp_set_current_user($uid);
    [$s, $d] = $rest('GET', '');
    $t('boş veri seti', $s === 200 && $d['count'] === 0 && $d['limit'] === 5 && !$d['readonly'], $d);

    // ---- Ücretsiz sınır ----
    $ids = [];
    for ($i = 1; $i <= 5; $i++) {
        [$s, $d] = $rest('POST', '/props', ['name' => 'Daire ' . $i, 'code' => 'A' . $i, 'group' => 'Blok A', 'kind' => 'long', 'city' => 'girne']);
        $ids[] = (int) ($d['id'] ?? 0);
    }
    $t('5 mülk eklendi', count(array_filter($ids)) === 5);
    [$s, $d] = $rest('POST', '/props', ['name' => 'Daire 6']);
    $t('6. mülk 402 (ücretsiz sınır)', $s === 402 && ($d['code'] ?? '') === 'ec_pm_limit', [$s, $d]);
    [$s, $d] = $rest('POST', '/import', ['rows' => [['name' => 'İçe 1']]]);
    $t('toplu yükleme de sınırda durur', $s === 200 && $d['added'] === 0 && count($d['errors']) === 1, $d);

    ec_subscription_grant($A, ['package_id' => $codes['mulk']]);
    [$s, $d] = $rest('GET', '');
    $t('Mülk Yönetimi 25 paketi → sınır 25', $d['limit'] === 25 && !empty($d['sub']), $d['limit'] ?? null);

    // ---- Toplu yükleme ----
    [$s, $d] = $rest('POST', '/import', ['rows' => [
        ['name' => 'İçe 1', 'code' => 'B1', 'tenant' => 'Ali Veli', 'phone' => '+90 533 000 00 01', 'rent' => '500', 'cur' => 'GBP', 'due_day' => 5, 'owner' => 'Ayşe Sahip', 'city' => 'Girne'],
        ['name' => 'İçe 2', 'code' => 'B2', 'owner' => 'ayşe sahip', 'aidat' => '40'],
        ['code' => 'adsız'],
    ]]);
    $t('toplu yükleme: 2 eklendi', $s === 200 && $d['added'] === 2 && !$d['errors'], $d);
    $owners = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_people') . " WHERE account_id = %d AND role = 'owner'", $A), ARRAY_A);
    $t('aynı ev sahibi tek kişi (büyük/küçük harf)', count($owners) === 1, count($owners));
    $imp1 = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_props') . " WHERE account_id = %d AND code = 'B1'", $A), ARRAY_A);
    $t('içe aktarılan mülk şehir + sahip', $imp1 && $imp1['city'] === 'girne' && (int) $imp1['owner_id'] === (int) $owners[0]['id'], $imp1);
    $t('içe aktarılan kiracı sözleşmesi', (bool) ec_pm_active_lease((int) $imp1['id']));

    // ---- Kira ve gecikme ----
    $p1 = $ids[0];
    $track = wp_date('Y-m', strtotime('-2 months'));
    [$s, $l] = $rest('POST', '/leases', ['prop_id' => $p1, 'name' => 'Mehmet Kiracı', 'phone' => '05330000002', 'rent' => 600, 'cur' => 'GBP', 'due_day' => 1,
        'start' => wp_date('Y-m-d', strtotime('-3 months')), 'track_from' => $track, 'deposit' => 1200, 'lang' => 'en']);
    $t('sözleşme eklendi', $s === 200 && !empty($l['id']), [$s, $l]);
    [$s, $d] = $rest('GET', '');
    $ch = array_values(array_filter($d['charges'], fn($c) => $c['prop_id'] === $p1 && $c['kind'] === 'rent'));
    $t('takip başlangıcından itibaren kira satırları', count($ch) >= 3 && min(array_column($ch, 'period')) === $track, array_column($ch, 'period'));
    $late = array_values(array_filter($ch, fn($c) => $c['state'] === 'late'));
    $t('geçmiş aylar "gecikti"', count($late) >= 2 && $late[0]['late_days'] > 0, array_column($ch, 'state'));
    $t('özet: gecikme var', $d['summary']['late'] >= 1 && $d['summary']['arrears'] > 0, $d['summary']);
    $pr = array_values(array_filter($d['props'], fn($p) => $p['id'] === $p1))[0] ?? [];
    $t('mülkte kiracı + WhatsApp', !empty($pr) && wp_json_encode($pr) !== '' && str_contains(wp_json_encode($pr, JSON_UNESCAPED_UNICODE), 'Mehmet'), $pr);
    [$s] = $rest('PUT', '/charges/' . $late[0]['id'], ['paid' => 600, 'method' => 'cash']);
    [$s, $d] = $rest('GET', '');
    $c0 = array_values(array_filter($d['charges'], fn($c) => $c['id'] === $late[0]['id']))[0];
    $t('ödendi işaretlendi', $c0['state'] === 'paid' && $c0['method'] === 'cash' && $c0['paid_on'] === wp_date('Y-m-d'), $c0);
    [$s] = $rest('PUT', '/charges/' . $late[1]['id'], ['paid' => 200]);
    [$s, $d] = $rest('GET', '');
    $c1 = array_values(array_filter($d['charges'], fn($c) => $c['id'] === $late[1]['id']))[0];
    $t('kısmi ödeme hâlâ gecikmiş (vadesi geçti)', $c1['state'] === 'late' && $c1['paid'] == 200, $c1);
    $n1 = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('pm_charges') . ' WHERE prop_id = %d', $p1));
    ec_pm_sync($A);
    $t('eşitleme tekrar satır üretmez', $n1 === (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('pm_charges') . ' WHERE prop_id = %d', $p1)));
    [$s] = $rest('PUT', '/leases/' . $l['id'], ['rent' => 650]);
    $fut = $wpdb->get_var($wpdb->prepare('SELECT amount FROM ' . ec_table('pm_charges') . " WHERE lease_id = %d AND paid = 0 AND due_date >= %s ORDER BY due_date LIMIT 1", $l['id'], wp_date('Y-m-d')));
    $t('kira artışı yalnız gelecek ödenmemiş satırlara', $fut === null || (float) $fut === 650.0, $fut);
    $t('geçmiş ödenmiş satır değişmedi', (float) $wpdb->get_var($wpdb->prepare('SELECT amount FROM ' . ec_table('pm_charges') . ' WHERE id = %d', $late[0]['id'])) === 600.0);

    // ---- Aidat ----
    [$s] = $rest('PUT', '/props/' . $ids[1], ['aidat' => 35, 'aidat_cur' => 'GBP', 'aidat_payer' => 'owner', 'aidat_day' => 10]);
    ec_pm_sync($A);
    $t('aidat satırı oluştu', (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('pm_charges') . " WHERE prop_id = %d AND kind = 'aidat'", $ids[1])) >= 1);

    // ---- Günlük kiralık + rezervasyon çakışması ----
    $p3 = $ids[2];
    [$s] = $rest('PUT', '/props/' . $p3, ['kind' => 'daily', 'checkin_time' => '14:00']);
    $p3r = ec_pm_row('pm_props', $p3, $A);
    $t('günlük kiralık → takvim birimi', $p3r['kind'] === 'daily' && (int) $p3r['unit_id'] > 0, $p3r);
    $in = wp_date('Y-m-d', strtotime('+3 days'));
    $out = wp_date('Y-m-d', strtotime('+6 days'));
    [$s, $b] = $rest('POST', '/bookings', ['prop_id' => $p3, 'in' => $in, 'out' => $out, 'guest_name' => 'John Guest', 'guest_phone' => '+44 7700 900000', 'price' => 300, 'currency' => 'GBP', 'lang' => 'en', 'guests' => 2]);
    $t('rezervasyon eklendi', $s === 200 && !empty($b['id']), [$s, $b]);
    [$s, $d] = $rest('POST', '/bookings', ['prop_id' => $p3, 'in' => wp_date('Y-m-d', strtotime('+4 days')), 'out' => wp_date('Y-m-d', strtotime('+8 days')), 'guest_name' => 'Çakışan']);
    $t('çakışan rezervasyon 409', $s === 409, [$s, $d]);
    [$s, $b2] = $rest('POST', '/bookings', ['prop_id' => $p3, 'in' => wp_date('Y-m-d', strtotime('+4 days')), 'out' => wp_date('Y-m-d', strtotime('+8 days')), 'guest_name' => 'Çakışan', 'force' => 1]);
    $t('"yine de kaydet" çalışır', $s === 200 && !empty($b2['id']), [$s, $b2]);
    [$s] = $rest('DELETE', '/bookings/' . $b2['id']);
    [$s, $d] = $rest('GET', '');
    $bk = array_values(array_filter($d['bookings'], fn($x) => $x['id'] === (int) $b['id']))[0] ?? null;
    $t('rezervasyon veri setinde (misafir dili, kişi sayısı, WhatsApp)', $bk && $bk['lang'] === 'en' && $bk['guests'] === 2 && str_contains((string) $bk['guest_wa'], 'wa.me'), $bk);
    $t('silinen rezervasyon yok', !array_filter($d['bookings'], fn($x) => $x['id'] === (int) $b2['id']));

    // Çıkış temizliği (saatlik görev) — çıkışı bugün olan rezervasyon
    $wpdb->insert(ec_table('bookings'), ['unit_id' => $p3r['unit_id'], 'check_in' => wp_date('Y-m-d', strtotime('-2 days')), 'check_out' => wp_date('Y-m-d'), 'guest_name' => 'Bugün çıkan', 'source' => 'direct', 'created_at' => ec_now()]);
    $bOut = (int) $wpdb->insert_id;
    ec_pm_hourly_run();
    $ct = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_tasks') . " WHERE booking_id = %d AND kind = 'clean'", $bOut), ARRAY_A);
    $t('çıkışa otomatik temizlik işi', (bool) $ct, $ct);
    $t('ev "temizlenecek" oldu', ec_pm_row('pm_props', $p3, $A)['clean_status'] === 'dirty', ec_pm_row('pm_props', $p3, $A)['clean_status']);
    ec_pm_hourly_run();
    $t('saatlik görev ikinci kez iş üretmez', (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('pm_tasks') . ' WHERE booking_id = %d', $bOut)) === 1);

    // ---- Kişiler + işler ----
    [$s, $cl] = $rest('POST', '/people', ['role' => 'cleaner', 'name' => 'Temizlik Fatma', 'phone' => '05330000003', 'lang' => 'tr']);
    $t('temizlikçi eklendi', $s === 200 && !empty($cl['id']), [$s, $cl]);
    $clRow = ec_pm_row('pm_people', (int) $cl['id'], $A);
    [$s] = $rest('PUT', '/tasks/' . $ct['id'], ['person_id' => $cl['id'], 'cost' => 25, 'cur' => 'GBP']);
    $t('iş temizlikçiye atandı', (int) ec_pm_row('pm_tasks', (int) $ct['id'], $A)['person_id'] === (int) $cl['id']);
    echo 'TEMIZLIKCI_JETON=' . $clRow['token'] . "\n";
    [$s] = $rest('PUT', '/tasks/' . $ct['id'], ['status' => 'done', 'done_note' => 'Tamam']);
    $t('temizlik bitti → ev hazır', ec_pm_row('pm_props', $p3, $A)['clean_status'] === 'ready');
    $exp = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('pm_expenses') . ' WHERE task_id = %d', $ct['id']), ARRAY_A);
    $t('iş masrafı gidere yazıldı', $exp && (float) $exp['amount'] === 25.0 && $exp['category'] === 'clean', $exp);
    [$s] = $rest('PUT', '/tasks/' . $ct['id'], ['done_note' => 'Tekrar']);
    $t('masraf ikinci kez yazılmaz', (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('pm_expenses') . ' WHERE task_id = %d', $ct['id'])) === 1);
    [$s, $rt] = $rest('POST', '/tasks', ['prop_id' => $p3, 'kind' => 'repair', 'title' => 'Klima akıtıyor']);
    $t('arıza → ev "sorun var"', $s === 200 && ec_pm_row('pm_props', $p3, $A)['clean_status'] === 'issue', [$s, $rt]);
    [$s] = $rest('PUT', '/tasks/' . $rt['id'], ['status' => 'done']);
    $t('son arıza bitti → ev hazır', ec_pm_row('pm_props', $p3, $A)['clean_status'] === 'ready');

    // ---- Kiracı bağlantısı ----
    $lr = ec_pm_row('pm_leases', (int) $l['id'], $A);
    $t('kiracı bağlantı jetonu', strlen((string) $lr['token']) === 24, $lr['token']);

    // ---- Dosya + imza ----
    $tmp = wp_tempnam('pm.png');
    $im = imagecreatetruecolor(50, 40);
    imagepng($im, $tmp);
    $tmpFiles[] = $tmp;
    $GLOBALS['ec_pm_test_upload'] = 1;
    $f = ec_pm_file_store($A, ['tmp_name' => $tmp, 'name' => 'tapu.png', 'size' => filesize($tmp)], $p1);
    $t('fotoğraf saklandı (JPEG + küçük)', is_array($f) && $f['mime'] === 'image/jpeg' && file_exists(ec_pm_dir() . '/' . $f['path']) && file_exists(ec_pm_dir() . '/' . str_replace('.jpg', '-k.jpg', $f['path'])), $f);
    $t('dosyalar web kökü dışında ya da korumalı', !str_starts_with(ec_pm_dir(), ABSPATH) || file_exists(ec_pm_dir() . '/.htaccess'), ec_pm_dir());
    $url = ec_pm_file_url((int) $f['id']);
    parse_str((string) wp_parse_url($url, PHP_URL_QUERY), $q);
    $t('imza doğru', hash_equals(ec_pm_file_sig((int) $f['id'], (int) $q['e']), $q['s']));
    $t('yanlış imza reddedilir', !hash_equals(ec_pm_file_sig((int) $f['id'] + 1, (int) $q['e']), $q['s']));
    $tmp2 = wp_tempnam('pm.txt');
    file_put_contents($tmp2, '<?php echo 1;');
    $tmpFiles[] = $tmp2;
    $bad2 = ec_pm_file_store($A, ['tmp_name' => $tmp2, 'name' => 'x.php', 'size' => 13], $p1);
    $t('PHP dosyası reddedilir', is_wp_error($bad2), $bad2);
    [$s, $fl] = $rest('GET', '/files', [], ['prop_id' => $p1]);
    $t('dosya listesi', $s === 200 && count($fl) === 1);

    // ---- Rapor ----
    [$s, $rp] = $rest('GET', '/report', [], ['month' => wp_date('Y-m')]);
    $t('aylık rapor: gelir ve gider', $s === 200 && $rp['total']['income'] >= 600 && $rp['total']['expense'] >= 25, $rp['total'] ?? $rp);
    $r1 = array_values(array_filter($rp['rows'], fn($x) => $x['id'] === $p1))[0] ?? null;
    $t('rapor satırı mülk 1', $r1 && $r1['income'] == 800, $r1);

    // ---- Sınırın üstünde salt okunur ----
    $wpdb->update(ec_table('subscriptions'), ['ends_at' => gmdate('Y-m-d H:i:s', time() - 60)], ['agent_id' => $A]);
    wp_cache_flush();
    [$s, $d] = $rest('GET', '');
    $t('paket bitti, 7 mülk > 5 → salt okunur', $d['readonly'] === true && $d['limit'] === 5, [$d['readonly'], $d['limit']]);
    [$s] = $rest('PUT', '/props/' . $p1, ['notes' => 'deneme']);
    $t('salt okunurda düzenleme 402', $s === 402, $s);
    [$s] = $rest('PUT', '/props/' . $ids[4], ['archived' => 1]);
    $t('salt okunurda arşivleme serbest', $s === 200, $s);
    [$s] = $rest('PUT', '/props/' . $ids[3], ['archived' => 1]);
    [$s] = $rest('PUT', '/props/' . $p1, ['notes' => 'deneme']);
    $t('5 mülke inince yeniden yazılabilir', $s === 200, $s);
    [$s] = $rest('PUT', '/props/' . $ids[4], ['archived' => 0]);
    $t('arşivden çıkarma sınırda 402', $s === 402, $s);

    // ---- Silme ----
    [$s] = $rest('DELETE', '/props/' . $p1);
    $left = 0;
    foreach (['pm_leases', 'pm_charges', 'pm_expenses', 'pm_tasks', 'pm_files'] as $tb) {
        $left += (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table($tb) . ' WHERE prop_id = %d', $p1));
    }
    $t('mülk silinince bağlı kayıtlar ve dosya silinir', $s === 200 && $left === 0 && !file_exists(ec_pm_dir() . '/' . $f['path']), $left);
    [$s] = $rest('DELETE', '/props/' . $p3);
    $t('günlük kiralık silinince takvim birimi silinir', !$wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('units') . ' WHERE id = %d', $p3r['unit_id'])));

    // Başka hesabın kaydı
    $other = (int) $wpdb->get_var('SELECT MAX(id) FROM ' . ec_table('pm_props') . ' WHERE account_id <> ' . $A);
    if ($other) {
        [$s] = $rest('DELETE', '/props/' . $other);
        $t('başka hesabın mülkü silinemez', $s === 404, $s);
    }
} catch (Throwable $e) {
    $t('istisna', false, $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
} finally {
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_props') . ' WHERE account_id = %d', $A), ARRAY_A) as $p) {
        ec_pm_prop_delete($p);
    }
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('pm_files') . ' WHERE account_id = %d', $A), ARRAY_A) as $f) {
        ec_pm_file_delete($f);
    }
    foreach (['pm_people', 'pm_files', 'pm_leases', 'pm_charges', 'pm_expenses', 'pm_tasks', 'pm_checks'] as $tb) {
        $wpdb->delete(ec_table($tb), ['account_id' => $A]);
    }
    $wpdb->delete(ec_table('subscriptions'), ['agent_id' => $A]);
    $wpdb->delete(ec_table('agents'), ['id' => $A]);
    require_once ABSPATH . 'wp-admin/includes/user.php';
    wp_delete_user($uid);
    foreach ($tmpFiles as $x) {
        @unlink($x);
    }
    @rmdir(ec_pm_dir() . '/' . $A);
    echo "\nSonuç: $ok başarılı, $bad başarısız\n";
}
