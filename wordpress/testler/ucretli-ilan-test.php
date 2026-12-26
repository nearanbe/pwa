<?php
/**
 * Ücretli ilan modeli testi (eklenti 1.23.0). YALNIZCA YEREL test sitesinde çalıştırın:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/ucretli-ilan-test.php
 * Kendi geçici üyelerini oluşturur, sonunda siler; kurucu listesini eski hâline döndürür.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info))) . "\n";
};
add_filter('pre_wp_mail', '__return_true'); // e-posta gönderme
$kurucuBackup = get_option('ec_kurucu', []);
$firmaBackup = get_option('ec_lansman_firma', []);
$firmaDolu = fn() => update_option('ec_lansman_firma', array_fill_keys(range(800001, 800100), ec_now()), false); // 1.58: firma lansmanı ayrı kontenjan
$pausedBackup = get_option('ec_pkg_paused', []);
$mk = function (string $kind, string $name) use ($wpdb) {
    $wpdb->insert(ec_table('agents'), ['kind' => $kind, 'name' => $name, 'slug' => sanitize_title($name . '-' . wp_rand(1000, 9999)), 'email' => 'test' . wp_rand() . '@example.com', 'status' => 'active', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return (int) $wpdb->insert_id;
};
$listing = fn(int $aid, string $st = 'published') => ec_listing_create(['mode' => 'sale', 'ptype' => 'konut', 'subtype' => 'daire', 'city' => 'girne', 'price' => 150000, 'currency' => 'GBP', 'deed_type' => 'turk-kocani', 'rooms' => '2+1', 'status' => $st,
    'i18n' => ['tr' => ['title' => 'Test daire ' . wp_rand(), 'description' => 'Ücretli model testi']]], $aid, 'panel');
$codes = array_flip((array) get_option('ec_pkg_codes', []));
$made = [];
try {
    $t('paketler kuruldu (7 ilan + 4 proje planı)', count(array_filter(array_keys($codes), fn($k) => !str_starts_with($k, 'mulk'))) === 11, $codes);
    $t('ilan yayınlama paket gerektiriyor', ec_feature_requires_package('listing'));
    $p = ec_plans();
    $t('fiyatlar 10/39/59/390/590', [$p['tek']['amount'], $p['standart']['amount'], $p['premium']['amount'], $p['standart_yil']['amount'], $p['premium_yil']['amount']] == [10, 39, 59, 390, 590]);

    // Kurucu kontenjanı dolu gibi davran (100 sahte kayıt)
    update_option('ec_kurucu', array_fill_keys(range(900001, 900100), ec_now()), false); $firmaDolu();
    $A = $mk('ofis', 'Test Ofis Paketsiz');
    $made[] = $A;
    $id = $listing($A);
    $t('paketsiz: ilan taslak kaydedildi', is_int($id) && ec_listing_row($id)['status'] === 'draft', ec_listing_row($id)['status'] ?? $id);
    $t('paketsiz: kapı hatası bildirildi', !empty($GLOBALS['ec_listing_gate_error']) && $GLOBALS['ec_listing_gate_error']->get_error_code() === 'ec_no_package');
    $r = ec_listing_update($id, ['status' => 'published', 'price' => 140000]);
    $t('paketsiz: yayına alma engellendi', is_wp_error($r) && $r->get_error_code() === 'ec_no_package', $r);
    $t('paketsiz: diğer değişiklik kaydedildi', (float) ec_listing_row($id)['price'] === 140000.0);
    $t('paketsiz: durum taslak kaldı', ec_listing_row($id)['status'] === 'draft');
    $t('mesajda emlakçı fiyatları var (Basic/Standart/Premium)', is_wp_error($r) && str_contains($r->get_error_message(), '£19') && str_contains($r->get_error_message(), '£39') && str_contains($r->get_error_message(), '£59'));

    // Tek İlan
    $s1 = ec_subscription_grant($A, ['package_id' => $codes['tek']]);
    $t('Tek İlan tanımlandı', is_int($s1));
    $r = ec_listing_update($id, ['status' => 'published']);
    $t('Tek İlan ile yayında', $r === true && ec_listing_row($id)['status'] === 'published', $r);
    $t('kota 1/1', ec_subscription_used($s1) === 1);
    $id2 = $listing($A);
    $t('Tek İlan: ikinci ilan taslak kaldı', ec_listing_row($id2)['status'] === 'draft');
    $r = ec_listing_update($id, ['price' => 135000]);
    $t('yayındaki ilan düzenlenebilir', $r === true);
    ec_listing_update($id, ['status' => 'passive']);
    $r = ec_listing_update($id, ['status' => 'published']);
    $t('aynı ilan yeniden yayına alınabilir (kota yeniden düşmez)', $r === true && ec_subscription_used($s1) === 1, $r);

    // Süre bitimi
    $wpdb->update(ec_table('subscriptions'), ['ends_at' => gmdate('Y-m-d H:i:s', time() - 60)], ['id' => $s1]);
    ec_pricing_expire();
    $t('süre bitince ilan pasif', ec_listing_row($id)['status'] === 'passive');
    $t('pasife alınan listede', isset(get_option('ec_pkg_paused', [])[$id]));
    $t('ilan silinmedi', (bool) ec_listing_row($id));

    // Standart alınca geri gelir
    $s2 = ec_subscription_grant($A, ['package_id' => $codes['standart']]);
    $t('Standart alınca ilan geri yayında', ec_listing_row($id)['status'] === 'published');
    $t('pasif listesinden çıktı', !isset(get_option('ec_pkg_paused', [])[$id]));
    $r = ec_listing_update($id2, ['status' => 'published']);
    $t('Standart: ikinci ilan da yayında (sınırsız)', $r === true);
    $t('Standart: sosyal ve aktarım yok', !ec_member_can(ec_agent($A), 'social') && !ec_member_can(ec_agent($A), 'syndication'));

    // Yenileme zinciri
    $end2 = $wpdb->get_var($wpdb->prepare('SELECT ends_at FROM ' . ec_table('subscriptions') . ' WHERE id = %d', $s2));
    $s3 = ec_subscription_grant($A, ['package_id' => $codes['standart']]);
    $st3 = $wpdb->get_var($wpdb->prepare('SELECT starts_at FROM ' . ec_table('subscriptions') . ' WHERE id = %d', $s3));
    $t('yenileme eski bitişten başlar', $st3 === $end2, "$st3 / $end2");

    // Premium: sosyal ve aktarım
    $B = $mk('ofis', 'Test Ofis Premium');
    $made[] = $B;
    ec_subscription_grant($B, ['package_id' => $codes['premium']]);
    $t('Premium: sosyal ve aktarım var', ec_member_can(ec_agent($B), 'social') && ec_member_can(ec_agent($B), 'syndication'));
    $idB = $listing($B);
    $t('Premium: doğrudan yayında', ec_listing_row($idB)['status'] === 'published');

    // Karar B (05.12): Standart/Premium bitince ilanlar yayında kalır
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('subscriptions') . ' SET ends_at = %s WHERE agent_id = %d', gmdate('Y-m-d H:i:s', time() - 60), $B));
    ec_pricing_expire();
    $t('B: Premium bitince ilan yayında kaldı', ec_listing_row($idB)['status'] === 'published');
    $t('B: pasif listesine girmedi', !isset(get_option('ec_pkg_paused', [])[$idB]));
    $t('B: sosyal ve aktarım durdu', !ec_member_can(ec_agent($B), 'social') && !ec_member_can(ec_agent($B), 'syndication'));
    $idB2 = $listing($B);
    $t('B: yeni ilan paket ister (taslak)', ec_listing_row($idB2)['status'] === 'draft');
    ec_listing_update($idB, ['status' => 'passive']);
    $r = ec_listing_update($idB, ['status' => 'published']);
    $t('B: teyitte pasife düşen eski ilan paketsiz yeniden yayına alınır', $r === true && ec_listing_row($idB)['status'] === 'published', $r);
    $r = ec_listing_update($idB2, ['status' => 'published']);
    $t('B: hiç yayına çıkmamış ilan paketsiz yayınlanamaz', is_wp_error($r));

    // Muaf hesap
    $mu = (array) get_option('ec_paket_muaf', []);
    $C = $mk('ofis', 'Test Muaf');
    $made[] = $C;
    update_option('ec_paket_muaf', array_merge($mu, [$C]), false);
    $idC = $listing($C);
    $t('muaf hesap paketsiz yayınlar', ec_listing_row($idC)['status'] === 'published');
    update_option('ec_paket_muaf', $mu, false);

    // Kurucu: kontenjan açıkken yeni ofis yayın deneyince kurucu olur
    update_option('ec_kurucu', array_fill_keys(range(900001, 900050), ec_now()), false);
    update_option('ec_lansman_firma', array_fill_keys(range(800001, 800050), ec_now()), false);
    $haric_eski = get_option('ec_kurucu_haric', []);
    $aday = array_map('intval', $wpdb->get_col('SELECT id FROM ' . ec_table('agents') . " WHERE status = 'active' AND kind IN ('ofis','insaat','danisman')"));
    update_option('ec_kurucu_haric', array_merge((array) $haric_eski, $aday), false); // yerel veritabanındaki eski deneme ofisleri sırayı almasın
    delete_transient('ec_kurucu_kilit');
    $D = $mk('ofis', 'Test Kurucu Ofis');
    $made[] = $D;
    $E = $mk('sahibi', 'Test Mülk Sahibi');
    $made[] = $E;
    $idD = $listing($D);
    $t('kurucu: yeni ofis hemen yayınladı', ec_listing_row($idD)['status'] === 'published');
    $t('1.58: ofis kurucu olmaz, firma lansmanı alır', !ec_is_kurucu($D) && isset(ec_firma_lansman_list()[$D]));
    $subD = ec_subscriptions_summary($D)[0] ?? [];
    $t('kurucu paketi Premium + 365 gün', in_array('social', $subD['features'] ?? [], true) && in_array('listing', $subD['features'] ?? [], true) && ($subD['days_left'] ?? 0) >= 364, $subD['features'] ?? []);
    $idE = $listing($E);
    $t('mülk sahibi kurucu olmaz, paket ister', !ec_launch_member($E) && ec_listing_row($idE)['status'] === 'draft');

    // Bildirim: 30 gün kala kurucu uyarısı
    $sid = (int) $subD['id'];
    $wpdb->update(ec_table('subscriptions'), ['ends_at' => gmdate('Y-m-d H:i:s', time() + 20 * DAY_IN_SECONDS)], ['id' => $sid]);
    do_action('ec_daily');
    $t('kurucu 30 gün uyarısı işaretlendi', isset(get_option('ec_kurucu_uyari', [])[$sid]));

    update_option('ec_kurucu_haric', $haric_eski, false);
    // Ücretli model kapatılırsa her şey eski gibi
    update_option('ec_ucretli_ilan', 0);
    $idE2 = $listing($E);
    $t('model kapalıyken paketsiz yayın serbest', in_array(ec_listing_row($idE2)['status'], ['published', 'pending'], true), ec_listing_row($idE2)['status']);
    update_option('ec_ucretli_ilan', 1);

    // 1.39 Basic: aynı anda 10 ilan; Tek İlan yalnız ev sahibine
    update_option('ec_kurucu', array_fill_keys(range(900001, 900100), ec_now()), false); $firmaDolu(); // kontenjan dolu
    $B = $mk('danisman', 'Test Basic Danışman');
    $made[] = $B;
    $p = ec_plans();
    $t('Basic £19 / yıllık £190', $p['basic']['amount'] == 19 && $p['basic_yil']['amount'] == 190);
    $sb = ec_subscription_grant($B, ['package_id' => $codes['basic']]);
    $t('Basic tanımlandı', is_int($sb));
    $ids = [];
    for ($i = 0; $i < 10; $i++) {
        $ids[] = $listing($B);
    }
    $t('Basic: 10 ilan yayında', count(array_filter($ids, fn($x) => ec_listing_row($x)['status'] === 'published')) === 10);
    $x11 = $listing($B);
    $t('Basic: 11. ilan taslak kaldı', ec_listing_row($x11)['status'] === 'draft');
    delete_transient('ec_upg_nudge_' . $B);
    $g = ec_listing_gate(ec_agent($B), 0);
    $t('Basic sınırda: geçiş teklifi mesajda (%50)', is_wp_error($g) && str_contains($g->get_error_message(), '%50'), is_wp_error($g) ? $g->get_error_message() : '');
    $t('Basic sınırda: Telegram/e-posta haberi (7 günde bir)', (bool) get_transient('ec_upg_nudge_' . $B) && ec_upgrade_nudge(ec_agent($B)) === false);
    ec_listing_update($ids[0], ['status' => 'passive']);
    $r = ec_listing_update($x11, ['status' => 'published']);
    $t('Basic: biri kalkınca yenisi yayına girer', $r === true && ec_listing_row($x11)['status'] === 'published', $r);
    $r = ec_listing_update($ids[0], ['status' => 'published']);
    $t('Basic: sınır doluyken eski ilan yeniden yayına alınamaz', is_wp_error($r), $r);
    $t('Basic: kalkan ilan "kalıcı" sayılmaz (paket geçerliyken)', !ec_listing_kept($ids[0]));
    ec_listing_update($ids[1], ['status' => 'sold']);
    $r = ec_listing_update($ids[0], ['status' => 'published']);
    $t('Basic: satılan ilan yer açar', $r === true, $r);
    $r = ec_listing_update($ids[2], ['price' => 160000]);
    $t('Basic: yayındaki ilan düzenlenebilir', $r === true, $r);
    $wpdb->update(ec_table('subscriptions'), ['ends_at' => gmdate('Y-m-d H:i:s', time() - 60)], ['id' => $sb]);
    ec_pricing_expire();
    $t('Basic bitince ilanlar yayında kalır', ec_listing_row($ids[2])['status'] === 'published');
    $t('Basic bitince yeni ilan taslak', ec_listing_row($listing($B))['status'] === 'draft');
    // 1.40: geçiş indirimi (aylık Standart/Premium ilk ay %50, yıllıkta yok)
    $t('Basic kullanmış üye geçiş indirimine uygun', ec_upgrade_eligible(ec_agent($B)));
    $o1 = ec_order_create(ec_agent($B), (int) $codes['standart'], 'bank');
    $t('Standart ilk ay %50 (£19,50)', !is_wp_error($o1) && abs((float) $o1['amount'] - 19.5) < 0.01 && str_contains((string) $o1['note'], '%50'), is_wp_error($o1) ? $o1->get_error_message() : $o1['amount']);
    $o2 = ec_order_create(ec_agent($B), (int) $codes['standart_yil'], 'bank');
    $t('yıllık pakette indirim yok', !is_wp_error($o2) && abs((float) $o2['amount'] - 390) < 0.01);
    foreach ([$o1, $o2] as $oo) { if (!is_wp_error($oo)) $wpdb->delete(ec_table('orders'), ['id' => $oo['id']]); }
    $sbU = ec_subscription_grant($B, ['package_id' => (int) $codes['standart'], 'note' => 'test']);
    $t('sınırsız paket alan artık uygun değil', !ec_upgrade_eligible(ec_agent($B)));
    $wpdb->delete(ec_table('subscriptions'), ['id' => $sbU]);
    $wpdb->query($wpdb->prepare('DELETE FROM ' . ec_table('usage') . ' WHERE subscription_id = %d', $sbU));
    // 1.40: Basic bitince 180 gün daha yayında, sonra pasif
    $wpdb->update(ec_table('subscriptions'), ['ends_at' => gmdate('Y-m-d H:i:s', time() - 179 * DAY_IN_SECONDS)], ['id' => $sb]);
    ec_pricing_expire();
    $t('Basic bitişinden 179 gün sonra hâlâ yayında', ec_listing_row($ids[2])['status'] === 'published');
    $wpdb->update(ec_table('subscriptions'), ['ends_at' => gmdate('Y-m-d H:i:s', time() - 181 * DAY_IN_SECONDS)], ['id' => $sb]);
    ec_pricing_expire();
    $t('Basic bitişinden 181 gün sonra pasif (silinmez)', ec_listing_row($ids[2])['status'] === 'passive');
    $O = ec_agent($B);
    $r = ec_order_create($O, (int) $codes['tek'], 'bank');
    $t('emlakçı Tek İlan alamaz', is_wp_error($r), $r);
    $S = $mk('sahibi', 'Test Ev Sahibi');
    $made[] = $S;
    $e = ec_listing_gate(ec_agent($S), 0);
    $t('ev sahibine Tek İlan mesajı', is_wp_error($e) && str_contains($e->get_error_message(), '£10') && str_contains($e->get_error_message(), '£19'), is_wp_error($e) ? $e->get_error_message() : $e);
    $r = ec_order_create(ec_agent($S), (int) $codes['tek'], ec_payment_methods()[0] ?? 'bank');
    $t('ev sahibi Tek İlan sipariş verebilir', !is_wp_error($r) || $r->get_error_code() !== 'ec_invalid' || !str_contains($r->get_error_message(), 'Tek İlan'), $r);
    if (!is_wp_error($r)) {
        $wpdb->delete(ec_table('orders'), ['agent_id' => $S]);
    }
} catch (Throwable $e) {
    $t('istisna yok', false, $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());

} finally {
    // Temizlik
    foreach ($made as $aid) {
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('listings') . ' WHERE agent_id = %d', $aid)) as $lid) {
            $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => $lid]);
            $wpdb->delete(ec_table('usage'), ['listing_id' => $lid]);
            $wpdb->delete(ec_table('listings'), ['id' => $lid]);
        }
        $wpdb->delete(ec_table('subscriptions'), ['agent_id' => $aid]);
        $wpdb->delete(ec_table('orders'), ['agent_id' => $aid]);
        $wpdb->delete(ec_table('agents'), ['id' => $aid]);
    }
    update_option('ec_kurucu', $kurucuBackup, false);
    update_option('ec_lansman_firma', $firmaBackup, false);
    update_option('ec_pkg_paused', $pausedBackup, false);
    $u = (array) get_option('ec_kurucu_uyari', []);
    update_option('ec_kurucu_uyari', $u, false);
}
echo "\nSONUÇ: $ok geçti, $bad kaldı\n";
