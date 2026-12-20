<?php
// 1.58.0: kurucu yalnız danışman; ofis/inşaat → firma lansmanı (12 ay, rozetsiz). wp eval-file (yerel)
global $wpdb;
$ok = 0; $bad = 0;
$t = function ($ad, $c, $x = '') use (&$ok, &$bad) { if ($c) { $ok++; echo "✓ $ad\n"; } else { $bad++; echo "✗ $ad $x\n"; } };
add_filter('pre_http_request', fn($p, $a, $u) => str_contains($u, 'api.telegram.org') ? ['headers' => [], 'body' => '{"ok":true,"result":{}}', 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []] : $p, 99, 3);
add_filter('pre_wp_mail', '__return_true');
$T = ec_table('agents');
$yK = get_option('ec_kurucu', []); $yF = get_option('ec_lansman_firma', []);
// testte yalnız yeni hesaplar sıraya girsin: eski aktif üyeleri geçici dışla
$eskiHaric = get_option('ec_kurucu_haric', []);
$hepsi = $wpdb->get_col("SELECT id FROM $T");
update_option('ec_kurucu_haric', array_map('intval', $hepsi), false);
update_option('ec_kurucu', [], false); update_option('ec_lansman_firma', [], false);
delete_transient('ec_kurucu_kilit');
$mk = function (string $kind, string $name, $parent = null, $via = null) use ($wpdb, $T) {
    $wpdb->insert($T, ['kind' => $kind, 'company_type' => $kind, 'name' => $name, 'email' => uniqid('kk') . '@test.local', 'phone' => '+905330000000', 'slug' => sanitize_title($name . '-' . uniqid()), 'status' => 'active', 'email_verified' => 1, 'parent_id' => $parent, 'team_via' => $via, 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return (int) $wpdb->insert_id;
};
$O = $mk('ofis', 'KK Ofis'); $I = $mk('insaat', 'KK Insaat'); $D = $mk('danisman', 'KK Danisman'); $S = $mk('sahibi', 'KK Sahibi');
$E = $mk('danisman', 'KK Ekip', $O); $V = $mk('danisman', 'KK Baglanti', null, $O);
$new = ec_kurucu_sweep();
$t('danışman kurucu', ec_is_kurucu($D));
$t('ofis kurucu değil', !ec_is_kurucu($O) && !ec_is_kurucu($I));
$t('ofis ve inşaat lansman listesinde', isset(ec_firma_lansman_list()[$O]) && isset(ec_firma_lansman_list()[$I]));
$t('üçü de 12 ay ücretsiz aldı', ec_launch_member($D) && ec_launch_member($O) && ec_launch_member($I));
$t('ofisin paketi listing içeriyor', (bool) ec_subscription_for($O, 'listing'));
$t('sahibi almaz', !ec_launch_member($S));
$t('1.58.1: ekip danışmanı da kurucu', ec_is_kurucu($E));
$t('1.58.1: bağlantıyla gelen de kurucu', ec_is_kurucu($V));
$t('kontenjanlar ayrı', ec_kurucu_left() === 97 && ec_firma_lansman_left() === 98, ec_kurucu_left() . '/' . ec_firma_lansman_left());
$t('tür başına kalan', ec_launch_left_for(ec_agent($D)) === 97 && ec_launch_left_for(ec_agent($O)) === 98 && ec_launch_left_for(ec_agent($S)) === 0);
delete_transient('ec_firmhome_new_12'); delete_transient('ec_kurucuhome_12');
// ana sayfa listeleri (eski seçenekler geri yüklenmeden: haric listesi demo filtresi olarak da kullanılıyor → geçici kaldır)
update_option('ec_kurucu_haric', [], false);
$fh = ec_firms_home(12); $ids = array_map('intval', array_column($fh['items'], 'id'));
$t('firma şeridi: ofis + inşaat, danışman yok', $fh['mode'] === 'new' && in_array($O, $ids, true) && in_array($I, $ids, true) && !in_array($D, $ids, true));
$kh = array_map('intval', array_column(ec_kurucu_home(12), 'id'));
$t('kurucu bölümü: yalnız danışman', in_array($D, $kh, true) && !in_array($O, $kh, true));
$t('kurucu kartında rozet', (bool) (ec_kurucu_home(12)[0]['kurucu'] ?? false));
// temizlik
foreach ([$O, $I, $D, $S, $E, $V] as $id) { $wpdb->delete(ec_table('subscriptions'), ['agent_id' => $id]); }
$wpdb->query("DELETE FROM $T WHERE id IN ($O,$I,$D,$S,$E,$V)");
update_option('ec_kurucu', $yK, false); update_option('ec_lansman_firma', $yF, false); update_option('ec_kurucu_haric', $eskiHaric, false);
delete_transient('ec_firmhome_new_12'); delete_transient('ec_kurucuhome_12'); delete_transient('ec_kurucu_kilit');
echo "\nKURUCU: $ok geçti, $bad hata\n";
