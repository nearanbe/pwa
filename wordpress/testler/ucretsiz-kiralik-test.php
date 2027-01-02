<?php
/**
 * Ev sahibine ücretsiz kiralık ilan testi (eklenti 1.45.0). YALNIZCA YEREL test sitesinde:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/ucretsiz-kiralik-test.php
 * Geçici üyeler oluşturur, sonunda siler; ec_free_rent seçeneğini eski hâline döndürür.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info))) . "\n";
};
add_filter('pre_wp_mail', '__return_true');
$mapBackup = get_option('ec_free_rent', []);
$onBackup = get_option('ec_free_rent_on', 1);
$paidBackup = get_option('ec_ucretli_ilan', null);
update_option('ec_ucretli_ilan', 1);
update_option('ec_free_rent_on', 1);
$mk = function (string $kind, string $name) use ($wpdb) {
    $wpdb->insert(ec_table('agents'), ['kind' => $kind, 'name' => $name, 'slug' => sanitize_title($name . '-' . wp_rand(1000, 9999)), 'email' => 'test' . wp_rand() . '@example.com', 'status' => 'active', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return (int) $wpdb->insert_id;
};
$listing = function (int $aid, string $mode, string $st = 'published') {
    $d = ['mode' => $mode, 'ptype' => 'konut', 'subtype' => 'daire', 'city' => 'girne', 'price' => $mode === 'sale' ? 150000 : 700, 'currency' => 'GBP', 'rooms' => '2+1', 'status' => $st,
        'i18n' => ['tr' => ['title' => 'Test ' . $mode . ' ' . wp_rand(), 'description' => 'Ücretsiz kiralık testi']]];
    if ($mode === 'sale') {
        $d['deed_type'] = 'turk-kocani';
    } elseif ($mode === 'rent') {
        $d['rent_term'] = 1;
    } else {
        $d['min_nights'] = 1;
    }
    return ec_listing_create($d, $aid, 'panel');
};
$st = fn($id) => (string) (ec_listing_row((int) $id)['status'] ?? '');
$live = fn($id) => in_array($st($id), ['published', 'pending', 'mls'], true);
$made = [];
try {
    $O = $mk('sahibi', 'Test Ev Sahibi');
    $made[] = $O;
    $A = $mk('danisman', 'Test Danisman');
    $made[] = $A;
    $own = ec_agent($O);

    $r1 = $listing($O, 'rent');
    $t('1. kiralık ilan ücretsiz yayında (onay bekliyor)', !is_wp_error($r1) && $live($r1), [$r1, $st($r1)]);
    $t('1. ilan ücretsiz hakka yazıldı', isset(ec_free_rent_map()[$r1]));
    $t('paket kotası düşmedi (usage yok)', !$wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('usage') . ' WHERE listing_id = %d', $r1)));
    $r2 = $listing($O, 'daily');
    $t('2. ilan (günlük kiralık) ücretsiz yayında', !is_wp_error($r2) && $live($r2), $st($r2));
    $r3 = $listing($O, 'rent');
    $t('3. kiralık ilan taslakta kaldı', !is_wp_error($r3) && $st($r3) === 'draft', $st($r3));
    $g = $GLOBALS['ec_listing_gate_error'] ?? null;
    $t('3. ilanda "hakkınız dolu" açıklaması', is_wp_error($g) && str_contains($g->get_error_message(), 'aynı anda 2 tanesi ücretsiz'), is_wp_error($g) ? $g->get_error_message() : $g);
    $s1 = $listing($O, 'sale');
    $t('satılık ilan ücretsiz değil (taslak)', $st($s1) === 'draft', $st($s1));
    $g = $GLOBALS['ec_listing_gate_error'] ?? null;
    $t('satılıkta Tek İlan + ücretsiz kiralık notu', is_wp_error($g) && str_contains($g->get_error_message(), 'Tek İlan') && str_contains($g->get_error_message(), 'satılık ilan için paket gerekir'), is_wp_error($g) ? $g->get_error_message() : '');
    $st_state = ec_free_rent_state($own);
    $t('durum özeti: 2 kullanıldı, 0 kaldı', $st_state['used'] === 2 && $st_state['left'] === 0, $st_state);

    // Bir ilanı yayından kaldır → yer açılır
    ec_listing_update($r1, ['status' => 'passive']);
    $res = ec_listing_update($r3, ['status' => 'published']);
    $t('biri kalkınca 3. ilan ücretsiz yayına çıkar', !is_wp_error($res) && $live($r3), is_wp_error($res) ? $res->get_error_message() : $st($r3));
    $res = ec_listing_update($r1, ['status' => 'published']);
    $t('kaldırılan ilan geri dönerken yer yoksa çıkamaz', is_wp_error($res) && !$live($r1), is_wp_error($res) ? 'ok' : $st($r1));

    // Süre dolumu
    $m = ec_free_rent_map();
    $m[$r2]['t'] = time() - (EC_FREE_RENT_DAYS + 1) * DAY_IN_SECONDS;
    ec_free_rent_save($m);
    $t('süresi dolan ilan artık kapsanmıyor', !ec_free_rent_covers($r2));
    ec_free_rent_expire();
    $t('süresi dolan ilan pasife alındı', $st($r2) === 'passive', $st($r2));
    $t('süresi dolan ilan kayıttan çıktı', !isset(ec_free_rent_map()[$r2]));
    $res = ec_listing_update($r2, ['status' => 'published']);
    $t('süresi dolan ilan yeniden ücretsiz yayına alınabilir', !is_wp_error($res) && $live($r2), is_wp_error($res) ? $res->get_error_message() : $st($r2));
    $t('yeni 180 gün başladı', (int) (ec_free_rent_map()[$r2]['t'] ?? 0) > time() - 60);

    // Yayındaki ücretsiz ilan satılığa çevrilirse
    ec_listing_update($r3, ['mode' => 'sale', 'deed_type' => 'turk-kocani']);
    ec_free_rent_expire();
    $t('satılığa çevrilen ücretsiz ilan pasife alındı', $st($r3) === 'passive', $st($r3));

    // Emlakçı (danışman) ücretsiz hak almaz
    $d1 = $listing($A, 'rent');
    $t('danışmanın kiralık ilanı ücretsiz hakka yazılmaz', !ec_free_rent_ok(ec_agent($A), 'rent') && !isset(ec_free_rent_map()[$d1]));

    // Kampanya kapalı: yeni ücretsiz yok, yayındaki kapsanır
    update_option('ec_free_rent_on', 0);
    $r4 = $listing($O, 'rent');
    $t('kampanya kapalıyken yeni kiralık taslakta', $st($r4) === 'draft', $st($r4));
    $t('kampanya kapalıyken yayındaki ilan kapsanmaya devam ediyor', ec_free_rent_covers($r2));
    update_option('ec_free_rent_on', 1);

    // Tek İlan paketi olan ev sahibi: kiralık önce ücretsiz hakkı kullanır, paket satılığa kalır
    $codes = array_flip((array) get_option('ec_pkg_codes', []));
    $sid = ec_subscription_grant($O, ['package_id' => (int) ($codes['tek'] ?? 0)]);
    $res = ec_listing_update($s1, ['status' => 'published']);
    $t('Tek İlan ile satılık ilan yayına çıkar', !is_wp_error($res) && $live($s1), is_wp_error($res) ? $res->get_error_message() : $st($s1));
    $t('Tek İlan kotası satılığa düştü', (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('usage') . ' WHERE listing_id = %d', $s1)));
} catch (Throwable $e) {
    $t('istisna yok', false, $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
} finally {
    foreach ($made as $aid) {
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('listings') . ' WHERE agent_id = %d', $aid)) as $lid) {
            $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => $lid]);
            $wpdb->delete(ec_table('usage'), ['listing_id' => $lid]);
            $wpdb->delete(ec_table('listings'), ['id' => $lid]);
        }
        $wpdb->delete(ec_table('subscriptions'), ['agent_id' => $aid]);
        $wpdb->delete(ec_table('agents'), ['id' => $aid]);
    }
    update_option('ec_free_rent', $mapBackup, false);
    update_option('ec_free_rent_on', $onBackup);
    $paidBackup === null ? delete_option('ec_ucretli_ilan') : update_option('ec_ucretli_ilan', $paidBackup);
}
echo "\nSONUÇ: $ok geçti, $bad kaldı\n";
