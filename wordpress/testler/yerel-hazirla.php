<?php
/**
 * Yeni kurulan YEREL test sitesini testlere hazırlar (tekrar çalıştırılabilir):
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/yerel-hazirla.php
 * Sahte bot/banka/yapay zekâ ayarı, testlerin beklediği sabit üyeler (49, 52, 221, 222, 224), ilanlar ve bir mülk.
 */
global $wpdb;
if (!str_contains(home_url(), 'localhost')) { echo "Yalnız yerelde\n"; return; }
update_option('ec_telegram', ['token' => '1:YEREL-TEST', 'bot' => 'yerel_test_bot', 'admin_chat' => '900']);
update_option('ec_payment', ['bank_name' => 'Test Bank', 'holder' => 'Test', 'iban' => 'TR00 0000 0000 0000 0000 0000 00']);
update_option('ec_ai', ['key' => 'yerel-test'] + (array) get_option('ec_ai', []));
update_option('ec_cloudflare', ['account' => 'yerel', 'token' => 'yerel'] + (array) get_option('ec_cloudflare', []));
$A = ec_table('agents'); $L = ec_table('listings');
foreach ([49 => ['ofis', 'Yerel Ofis A'], 52 => ['ofis', 'Yerel Ofis B'], 221 => ['ofis', 'Yerel Ofis C'], 222 => ['sahibi', 'Yerel Sahip'], 224 => ['danisman', 'Yerel Danışman']] as $id => [$k, $n]) {
    $wpdb->replace($A, ['id' => $id, 'kind' => $k, 'name' => $n, 'slug' => 'yerel-' . $id, 'email' => "yerel$id@yerel.test", 'phone' => '+905330000' . $id, 'status' => 'active', 'email_verified' => 1, 'telegram_chat_id' => $id === 222 ? 'yerel-222' : null, 'created_at' => '2026-01-01 10:00:00', 'updated_at' => ec_now()]);
}
foreach ([49, 52] as $a) {
    for ($i = (int) $wpdb->get_var("SELECT COUNT(*) FROM $L WHERE agent_id = $a AND status = 'published'"); $i < 4; $i++) {
        $r = ec_listing_create(['mode' => 'sale', 'ptype' => 'konut', 'subtype' => 'daire', 'city' => 'girne', 'price' => 120000 + $a * 100 + $i * 7000, 'currency' => 'GBP', 'rooms' => '2+1', 'area_m2' => 80 + $i, 'i18n' => ['tr' => ['title' => "Yerel daire $a-$i", 'description' => 'Test ilanı açıklaması.'], 'en' => ['title' => "Local flat $a-$i", 'description' => 'Test listing.']]], $a);
        if (is_wp_error($r)) { echo $r->get_error_message() . "\n"; continue; }
        $id = is_array($r) ? (int) $r['id'] : (int) $r;
        $wpdb->update($L, ['status' => 'published', 'published_at' => ec_now(), 'agent_id' => $a, 'dup_of' => null], ['id' => $id]);
    }
}
if (!$wpdb->get_var('SELECT COUNT(*) FROM ' . ec_table('pm_props') . ' WHERE account_id = 222')) {
    $p = ec_pm_prop_save(ec_agent(222), ['name' => 'Yerel Mülk', 'kind' => 'long', 'city' => 'girne', 'address' => 'Test Sokak 1']);
    if (!is_wp_error($p)) { ec_pm_lease_save(ec_agent(222), ['prop_id' => $p['id'], 'name' => 'Ahmet Yılmaz', 'phone' => '05330001122', 'rent' => '650', 'cur' => 'GBP', 'due_day' => 5]); }
}
// Testler sitedeki bir fotoğrafı örnek olarak kullanır
// Örnek ilanlar eski görünsün: ana sayfanın "yeni ilanlar" bölümünü testlerin kendi ilanları doldursun
$wpdb->query("UPDATE $L SET created_at = DATE_SUB(UTC_TIMESTAMP(), INTERVAL 20 DAY), published_at = DATE_SUB(UTC_TIMESTAMP(), INTERVAL 20 DAY) WHERE agent_id IN (49, 52)");
// Yarım kalmış örnek ilan varsa (fiyat 0) formu geçecek kadar doldur
foreach ($wpdb->get_col("SELECT id FROM $L WHERE agent_id IN (49, 52) AND (price = 0 OR district IS NULL OR deed_type IS NULL)") as $x) {
    $wpdb->update($L, ['ptype' => 'konut', 'subtype' => 'daire', 'price' => 100000 + (int) $x, 'currency' => 'GBP', 'area_m2' => 85, 'rooms' => '2+1', 'district' => 'Alsancak', 'deed_type' => 'turk-kocani', 'fee_type' => 'none'], ['id' => $x]);
}
foreach ($wpdb->get_col("SELECT id FROM $L WHERE agent_id IN (49, 52)") as $x) {
    foreach (EC_LANGS as $lg) {
        if (!$wpdb->get_var($wpdb->prepare('SELECT title FROM ' . ec_table('listing_i18n') . " WHERE listing_id = %d AND lang = %s AND title <> ''", $x, $lg))) {
            $wpdb->replace(ec_table('listing_i18n'), ['listing_id' => $x, 'lang' => $lg, 'title' => ($lg === 'tr' ? 'Yerel daire ' : 'Local flat ') . $x, 'slug' => 'yerel-daire-' . $x, 'description' => $lg === 'tr' ? 'Yerel test ilanı. Deniz manzaralı, markete yakın, asansörlü daire.' : 'Local test listing. Sea view flat close to shops.']);
        }
    }
}
$pb = ec_photo_base()['dir'] . '/0';
if (!glob(ec_photo_base()['dir'] . '/*/*-l.webp')) {
    wp_mkdir_p($pb); $im = imagecreatetruecolor(1600, 1067);
    for ($y = 0; $y < 1067; $y++) { imageline($im, 0, $y, 1600, $y, imagecolorallocate($im, 90 + (int) ($y / 9), 150, 220 - (int) ($y / 12))); }
    imagefilledrectangle($im, 400, 400, 1200, 950, imagecolorallocate($im, 240, 230, 210)); imagewebp($im, $pb . '/yerel-ornek-l.webp', 82);
}
foreach (['la-taklit' => 'zz-la-taklit', 'posta-yok' => 'posta-yok'] as $src => $dst) { copy('/home/user/pwa/wordpress/testler/yerel/' . $src . '.php', WPMU_PLUGIN_DIR . '/' . $dst . '.php'); }
echo 'Hazır: ' . $wpdb->get_var("SELECT COUNT(*) FROM $L WHERE agent_id IN (49,52) AND status='published'") . " ilan\n";
