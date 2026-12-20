<?php
/**
 * Proje paketleri ve yeni proje alanları testi (eklenti 1.24.0). YALNIZCA YEREL test sitesinde:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/proje-paket-test.php
 * Kendi geçici üyelerini oluşturur, sonunda siler.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info))) . "\n";
};
add_filter('pre_wp_mail', '__return_true');
$kurucuBackup = get_option('ec_kurucu', []);
$firmaBackup = get_option('ec_lansman_firma', []);
$giftBackup = get_option('ec_kurucu_proje', []);
$pausedBackup = get_option('ec_pkg_paused_p', []);
$mk = function (string $kind, string $name) use ($wpdb) {
    $wpdb->insert(ec_table('agents'), ['kind' => $kind, 'name' => $name, 'slug' => sanitize_title($name . '-' . wp_rand(1000, 9999)), 'email' => 'test' . wp_rand() . '@example.com', 'status' => 'active', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return (int) $wpdb->insert_id;
};
$proj = fn(int $aid, string $st = 'published', array $x = []) => ec_project_create(array_merge(['name' => 'Test Proje ' . wp_rand(), 'city' => 'girne', 'status' => $st, 'agent_id' => $aid], $x), 'panel');
$codes = array_flip((array) get_option('ec_pkg_codes', []));
$made = [];
try {
    $p = ec_plans();
    $t('proje paketleri kuruldu', isset($codes['proje'], $codes['proje_premium'], $codes['proje_yil'], $codes['proje_premium_yil']), $codes);
    $t('proje fiyatları 119/199/1190/1990', [$p['proje']['amount'], $p['proje_premium']['amount'], $p['proje_yil']['amount'], $p['proje_premium_yil']['amount']] == [119, 199, 1190, 1990], [$p['proje']['amount'], $p['proje_premium']['amount']]);
    $dop = $wpdb->get_col('SELECT amount FROM ' . ec_table('packages') . " WHERE promos <> '' AND active = 1 ORDER BY sort");
    $t('doping fiyatları 3/9/5/2/2/29 (tekrarsız)', array_values(array_unique(array_map('floatval', $dop))) == [3.0, 9.0, 5.0, 2.0, 29.0], $dop);
    $t('proje paket gerektirir', ec_feature_requires_package('project'));

    update_option('ec_kurucu', array_fill_keys(range(900001, 900100), ec_now()), false); // kontenjan dolu
    update_option('ec_lansman_firma', array_fill_keys(range(800001, 800100), ec_now()), false); // 1.58: firma kontenjanı da dolu
    // Lansman: ilk 10 projeye 3 ay (kurucu olmasa da)
    update_option('ec_kurucu_proje', array_fill_keys(range(900001, 900009), ec_now()), false); // 9 hediye verilmiş
    $t('lansman: 1 hak kaldı', ec_lansman_proje_left() === 1);
    $L = $mk('insaat', 'Test Lansman İnşaat');
    $made[] = $L;
    $idL = $proj($L);
    $t('lansman: kurucu olmayanın ilk projesi hediye ile yayında', ec_project_row($idL)['status'] === 'published');
    $t('lansman: hak bitti', ec_lansman_proje_left() === 0);
    $idL2 = $proj($L);
    $t('lansman: ikinci proje paket ister', ec_project_row($idL2)['status'] === 'draft');
    $A = $mk('insaat', 'Test İnşaat Paketsiz');
    $made[] = $A;
    $id = $proj($A);
    $t('paketsiz: proje taslak', is_int($id) && ec_project_row($id)['status'] === 'draft', ec_project_row($id)['status'] ?? $id);
    $t('paketsiz: kapı hatası', !empty($GLOBALS['ec_project_gate_error']) && str_contains($GLOBALS['ec_project_gate_error']->get_error_message(), '£119'));
    $r = ec_project_update($id, ['status' => 'published', 'units' => 40]);
    $t('paketsiz: yayına alma engellendi', is_wp_error($r) && $r->get_error_code() === 'ec_no_package');
    $t('paketsiz: diğer alan kaydedildi', (int) ec_project_row($id)['units'] === 40 && ec_project_row($id)['status'] === 'draft');

    $s1 = ec_subscription_grant($A, ['package_id' => $codes['proje']]);
    $r = ec_project_update($id, ['status' => 'published']);
    $row = ec_project_row($id);
    $t('Proje Standart ile yayında', $r === true && $row['status'] === 'published', $r);
    $t('plan standart + bitiş tarihi', $row['plan_tier'] === 'standart' && $row['plan_until'] > ec_now());
    $t('öne çıkmıyor', !ec_project_featured($row));
    $id2 = $proj($A);
    $t('kota 1: ikinci proje taslak', ec_project_row($id2)['status'] === 'draft');
    ec_project_update($id, ['status' => 'passive']);
    $t('aynı proje yeniden yayına alınabilir', ec_project_update($id, ['status' => 'published']) === true);

    ec_subscription_grant($A, ['package_id' => $codes['proje_premium']]);
    $r = ec_project_update($id2, ['status' => 'published']);
    $row2 = ec_project_row($id2);
    $t('Proje Premium ile ikinci proje yayında', $r === true && $row2['status'] === 'published');
    $t('Premium proje öne çıkıyor', ec_project_featured($row2));
    $first = ec_projects('tr', 1)[0] ?? [];
    $t('öne çıkan proje listenin başında', ($first['id'] ?? 0) === $id2 && !empty($first['featured']));

    // Süre bitimi ve geri dönüş
    $wpdb->update(ec_table('subscriptions'), ['ends_at' => gmdate('Y-m-d H:i:s', time() - 60)], ['id' => $s1]);
    ec_project_pricing_expire();
    $t('paket bitince proje pasif', ec_project_row($id)['status'] === 'passive');
    $t('premium projesi etkilenmedi', ec_project_row($id2)['status'] === 'published');
    $t('pasif listesinde', isset(get_option('ec_pkg_paused_p', [])[$id]));
    ec_subscription_grant($A, ['package_id' => $codes['proje_yil']]);
    $t('yıllık paket alınca proje geri yayında', ec_project_row($id)['status'] === 'published');
    $t('yeni bitiş ~365 gün', strtotime(ec_project_row($id)['plan_until']) > time() + 360 * DAY_IN_SECONDS);

    // Kurucu hediyesi: ilk proje 3 ay
    update_option('ec_kurucu', array_fill_keys(range(900001, 900050), ec_now()), false);
    update_option('ec_lansman_firma', array_fill_keys(range(800001, 800050), ec_now()), false);
    global $wpdb;
    $haricEski = get_option('ec_kurucu_haric', []);
    update_option('ec_kurucu_haric', array_merge((array) $haricEski, array_map('intval', $wpdb->get_col('SELECT id FROM ' . ec_table('agents') . " WHERE status = 'active' AND kind IN ('ofis','insaat','danisman')"))), false); // yerel eski deneme ofisleri sırayı almasın
    delete_transient('ec_kurucu_kilit');
    $B = $mk('insaat', 'Test Kurucu İnşaat');
    $made[] = $B;
    ec_kurucu_sweep();
    $t('1.58: inşaat firması lansman aldı (kurucu değil)', ec_launch_member($B) && !ec_is_kurucu($B));
    $ks = ec_subscriptions_summary($B)[0] ?? [];
    $t('kurucu paketinde proje yok', !in_array('project', $ks['features'] ?? [], true) && in_array('listing', $ks['features'] ?? [], true), $ks['features'] ?? []);
    $idB = $proj($B);
    $t('kurucu: ilk proje hediye ile yayında', ec_project_row($idB)['status'] === 'published');
    $gift = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('subscriptions') . " WHERE agent_id = %d AND FIND_IN_SET('project', features)", $B), ARRAY_A);
    $t('hediye 90 gün, 1 proje', $gift && (int) $gift['quota'] === 1 && abs(strtotime($gift['ends_at']) - time() - 90 * DAY_IN_SECONDS) < 600);
    $idB2 = $proj($B);
    $t('kurucu: ikinci proje paket ister', ec_project_row($idB2)['status'] === 'draft');

    // Demo projeleri kapıdan geçer
    $idD = ec_project_create(['name' => 'Demo', 'city' => 'girne', 'status' => 'published', 'agent_id' => $A], 'demo');
    $t('demo proje serbest', ec_project_row($idD)['status'] === 'published');

    // Yeni alanlar
    $r = ec_project_update($id, [
        'stock' => [['b' => 'A', 'f' => '2', 'no' => 'A-5', 'type' => '2+1', 'm2' => '95', 'price' => '135000', 'st' => 'xx'], ['no' => '', 'type' => ''], ['no' => 'B-1', 'st' => 'sold']],
        'updates' => [['d' => '2026-09', 'pct' => 30, 'tr' => 'Temel'], ['d' => '2026-11', 'pct' => 55, 'tr' => '3. kat'], ['d' => 'kötü', 'tr' => 'x']],
        'nearby' => [['k' => 'sea', 'km' => '0.8'], ['k' => 'yok', 'km' => 2], ['k' => 'airport', 'km' => 'abc']],
        'down_payment_pct' => 35, 'installments' => 24, 'key_pct' => 15, 'post_months' => 12, 'interest_free' => 1, 'dev_since' => 1850, 'dev_delivered' => 7, 'permit_no' => 'GRN-2026/14',
    ]);
    $pp = ec_project_get($id, 'tr');
    $t('stok: 2 satır, geçersiz durum → satışta', count($pp['stock']) === 2 && $pp['stock'][0]['st'] === 'avail' && $pp['stock'][1]['st'] === 'sold', $pp['stock']);
    $t('günlük: 2 kayıt, yeniden eskiye', count($pp['updates']) === 2 && $pp['updates'][0]['d'] === '2026-11');
    $t('günlük ilerlemeyi güncelledi', $pp['progress'] === 55);
    $t('yakın yerler: yalnız geçerli', count($pp['nearby']) === 1 && $pp['nearby'][0]['k'] === 'sea' && $pp['nearby'][0]['km'] == 0.8);
    $t('ödeme ve geliştirici alanları', $pp['key_pct'] === 15 && $pp['post_months'] === 12 && $pp['interest_free'] === true && $pp['dev_since'] === null && $pp['dev_delivered'] === 7 && $pp['permit_no'] === 'GRN-2026/14');

    // Sayfa çıktısı
    $html = wp_remote_retrieve_body(wp_remote_get($pp['url'], ['timeout' => 20]));
    $t('proje sayfası: satış durumu tablosu', str_contains($html, 'id="stocktable"') && str_contains($html, 'A-5'));
    $t('proje sayfası: ödeme adımları', str_contains($html, 'class="paysteps"'));
    $t('proje sayfası: inşaat günlüğü', str_contains($html, 'id="gunluk"'));
    $t('proje sayfası: geliştirici kutusu', str_contains($html, 'GRN-2026/14'));
    $t('proje sayfası: AggregateOffer yok (fiyat yok) ya da geçerli JSON', !str_contains($html, '"offers":null'));
} catch (Throwable $e) {
    $t('istisna yok', false, $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
} finally {
    foreach ($made as $aid) {
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('projects') . ' WHERE agent_id = %d', $aid)) as $pid) {
            $wpdb->delete(ec_table('usage'), ['listing_id' => EC_PROJECT_USAGE + (int) $pid]);
            $wpdb->delete(ec_table('projects'), ['id' => $pid]);
        }
        $wpdb->delete(ec_table('subscriptions'), ['agent_id' => $aid]);
        $wpdb->delete(ec_table('agents'), ['id' => $aid]);
    }
    update_option('ec_kurucu', $kurucuBackup, false);
    update_option('ec_lansman_firma', $firmaBackup, false);
    if (isset($haricEski)) {
        update_option('ec_kurucu_haric', $haricEski, false);
    }
    update_option('ec_kurucu_proje', $giftBackup, false);
    update_option('ec_pkg_paused_p', $pausedBackup, false);
}
echo "\nSONUÇ: $ok geçti, $bad kaldı\n";
