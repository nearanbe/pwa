<?php
// 1.58.2: yöneticinin ekip danışmanına gönderdiği hediye puan danışmanın kendi cüzdanına; danışman kendisi harcar. wp eval-file (yerel)
global $wpdb;
$ok = 0; $bad = 0;
$t = function ($ad, $c, $x = '') use (&$ok, &$bad) { if ($c) { $ok++; echo "✓ $ad\n"; } else { $bad++; echo "✗ $ad $x\n"; } };
add_filter('pre_http_request', fn($p, $a, $u) => str_contains($u, 'api.telegram.org') ? ['headers' => [], 'body' => '{"ok":true,"result":{}}', 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []] : $p, 99, 3);
$GLOBALS['ph_mail'] = []; add_filter('pre_wp_mail', function ($r, $a) { $GLOBALS['ph_mail'][] = $a; return true; }, 10, 2);
$T = ec_table('agents');
$mk = function (string $kind, string $name, $parent = null) use ($wpdb, $T) {
    $wpdb->insert($T, ['kind' => $kind, 'company_type' => $kind, 'name' => $name, 'email' => uniqid('ph') . '@test.local', 'phone' => '+905330000000', 'slug' => sanitize_title($name . '-' . uniqid()), 'status' => 'active', 'email_verified' => 1, 'parent_id' => $parent, 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return (int) $wpdb->insert_id;
};
$O = $mk('ofis', 'PH Ofis'); $D = $mk('danisman', 'PH Ekip Danisman', $O); $B = $mk('danisman', 'PH Bagimsiz');
$t('ekip danışmanının kazanç cüzdanı ofis', ec_points_wallet(ec_agent($D)) === $O);
$t('hediye yokken harcayamaz', !ec_points_can_spend(ec_agent($D)));
$t('hediye gönderildi', ec_points_admin_adjust($D, 50, 'teşekkür hediyesi', 1));
$t('hediye danışmanın kendi hesabında', ec_points_balance($D) === 50 && ec_points_balance($O) === 0);
$t('hediye bakiyesi görünür', ec_points_gift_balance(ec_agent($D)) === 50);
$t('artık harcayabilir', ec_points_can_spend(ec_agent($D)));
$last = end($GLOBALS['ph_mail']);
$t('bildirimde "size özel" yazıyor', $last && str_contains((string) $last['message'], 'size özel'));
$promo = null; foreach (ec_packages(true) as $pk) { if (!empty($pk['promos']) && trim((string) $pk['features']) === '' && (float) $pk['amount'] > 0) { $promo = $pk; break; } }
if ($promo) {
    [$need, , $full] = ec_points_quote(ec_agent($D), $promo);
    $enough = ec_points_balance($D) >= (int) ceil(((float) $promo['amount']) / max(0.01, (float) ec_points_settings()['value']));
    $t('vitrin teklifi kendi bakiyesinden', $enough ? ($full && $need > 0) : (!$full && $need === 0));
}
$t('bağımsız danışmanda hediye kavramı yok', ec_points_gift_balance(ec_agent($B)) === 0);
$t('bağımsız danışman her zaman harcayabilir', ec_points_can_spend(ec_agent($B)));
$wpdb->query('DELETE FROM ' . ec_table('points') . " WHERE wallet_id IN ($O,$D,$B)");
$wpdb->query("DELETE FROM $T WHERE id IN ($O,$D,$B)");
echo "\nHEDİYE: $ok geçti, $bad hata\n";
