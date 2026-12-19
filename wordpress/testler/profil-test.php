<?php
/* Profil sayfası (adacasa-core 1.54, tema 1.40) — çalıştır: bash /home/user/adatest/w eval-file profil-test.php */
global $wpdb, $T_OK, $T_BAD; $T_OK = 0; $T_BAD = 0;
function pt($c, $m) { global $T_OK, $T_BAD; if ($c) { $T_OK++; } else { $T_BAD++; echo "FAIL: $m\n"; } }
$A = ec_table('agents'); $L = ec_table('listings'); $S = ec_table('stats'); $LD = ec_table('leads');
$now = ec_now();
$mk = function ($f) use ($wpdb, $A, $now) { $n = wp_rand(); $wpdb->insert($A, $f + ['email' => "pf$n@x.test", 'phone' => '+90533' . substr((string) $n, 0, 7), 'slug' => 'pf-' . $n, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]); return (int) $wpdb->insert_id; };
$ls = function ($aid, $f = []) use ($wpdb, $L, $now) { $wpdb->insert($L, $f + ['agent_id' => $aid, 'status' => 'published', 'mode' => 'sale', 'ptype' => 'konut', 'city' => 'girne', 'created_at' => $now, 'updated_at' => $now, 'published_at' => $now, 'source' => 'panel']); return (int) $wpdb->insert_id; };

pt($wpdb->get_var("SHOW COLUMNS FROM $A LIKE 'title'") === 'title', 'agents.title sütunu');

$ofis = $mk(['name' => 'Profil Test Ofis', 'kind' => 'ofis']);
$dan = $mk(['name' => 'Profil Danışman', 'kind' => 'danisman', 'parent_id' => $ofis]);
$a1 = $ls($ofis); $a2 = $ls($ofis, ['mode' => 'rent']); $a3 = $ls($dan, ['office_id' => $ofis, 'mode' => 'daily']);
$ls($dan); // ofise bağlı olmayan kişisel ilan
$ls($ofis, ['status' => 'passive']);

// Unvan kaydı
$r = ec_member_update_profile($dan, ['title' => '  Broker <b>x</b> ']);
pt(ec_agent($dan)['title'] === 'Broker x', 'unvan temizlenip kaydedildi: ' . var_export(ec_agent($dan)['title'], true));
$pub = ec_agent_public(ec_agent($dan));
pt($pub['title'] === 'Broker x' && !isset($pub['email']), 'herkese açık: unvan var, e-posta yok');
pt(($pub['team_of']['name'] ?? '') === 'Profil Test Ofis', 'danışmanın ofisi');

// İstatistik
delete_transient('ec_pstat_' . $ofis);
$st = ec_profile_stats($ofis);
pt($st['active'] === 3 && $st['by'] === ['sale' => 1, 'rent' => 1, 'daily' => 1], 'ofis: kendi 2 + ekipten 1 = 3 aktif (' . wp_json_encode($st) . ')');
$wpdb->insert($S, ['listing_id' => $a1, 'day' => gmdate('Y-m-d'), 'views' => 30]);
$wpdb->insert($S, ['listing_id' => $a3, 'day' => gmdate('Y-m-d'), 'views' => 25]);
pt(ec_profile_stats($ofis)['views'] === 0, '10 dk önbellek');
delete_transient('ec_pstat_' . $ofis);
pt(ec_profile_stats($ofis)['views'] === 55, 'görüntülenme toplamı ekip dahil');
delete_transient('ec_pstat_' . $dan);
pt(ec_profile_stats($dan)['active'] === 2, 'danışman: kendi 2 ilanı');

// Arama: owner_id
$res = ec_listing_search(['owner_id' => $ofis], 'tr', 1, 24);
pt((int) $res['total'] === 3, 'owner_id ofis 3 ilan');
$res = ec_listing_search(['owner_id' => $ofis, 'mode' => 'daily'], 'tr', 1, 24);
pt((int) $res['total'] === 1 && (int) $res['items'][0]['id'] === $a3, 'sekme: günlük');
$res = ec_listing_search(['owner_id' => $dan], 'tr', 1, 24);
pt((int) $res['total'] === 2, 'owner_id danışman 2 ilan');

// Profilden mesaj
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient%ec\\_rl\\_%'");
$id = ec_lead_create(['name' => 'Ali Veli', 'phone' => '05331234567', 'message' => 'Merhaba', 'consent' => 1], ['agent_id' => $dan]);
pt(is_int($id) && $id > 0, 'profil mesajı kaydedildi');
$row = $wpdb->get_row("SELECT * FROM $LD WHERE id = " . (int) $id, ARRAY_A);
pt((int) $row['agent_id'] === $dan && $row['listing_id'] === null, 'mesaj üyeye, ilansız');
pt(is_wp_error(ec_lead_create(['name' => 'X', 'phone' => '05331234567', 'consent' => 1], ['agent_id' => 99999999])), 'olmayan üye reddedilir');
$wpdb->update($A, ['status' => 'pending'], ['id' => $dan]);
pt(is_wp_error(ec_lead_create(['name' => 'X', 'phone' => '05331234567', 'consent' => 1], ['agent_id' => $dan])), 'onaysız üyeye mesaj gitmez');
pt(is_wp_error(ec_lead_create(['name' => 'X', 'phone' => '05331234567'], ['agent_id' => $ofis])), 'onay kutusu zorunlu');
$p = ec_lead_present($row);
pt($p['about'] === null && $p['name'] === 'Ali Veli', 'panel listesinde ilansız mesaj');

// Temizlik
$wpdb->query("DELETE FROM $S WHERE listing_id IN ($a1,$a3)");
$wpdb->query("DELETE FROM $LD WHERE agent_id IN ($ofis,$dan)");
$wpdb->query("DELETE FROM $L WHERE agent_id IN ($ofis,$dan)");
$wpdb->query("DELETE FROM $A WHERE id IN ($ofis,$dan)");
echo "PROFİL: $T_OK geçti, $T_BAD hata\n";
