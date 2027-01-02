<?php
/** Mülk Yönetimi: temizlik / tamir kişisi (eklenti 1.65). YALNIZCA YEREL: bash /home/user/adatest/w eval-file …/pm-svc-test.php */
global $wpdb;
$ok = $bad = 0;
$t = function (string $n, bool $c, $i = '') use (&$ok, &$bad) { $c ? $ok++ : $bad++; echo ($c ? '✔ ' : '✘ ') . $n . ($c ? '' : ' → ' . wp_json_encode($i, JSON_UNESCAPED_UNICODE)) . "\n"; };
$mk = function () use ($wpdb) {
    $u = wp_insert_user(['user_login' => 'svc' . wp_rand(), 'user_pass' => wp_generate_password(), 'user_email' => 'svc' . wp_rand() . '@example.org']);
    $wpdb->insert(ec_table('agents'), ['kind' => 'owner', 'name' => 'SVC Test', 'slug' => 'svc-' . wp_rand(), 'email' => 'svc' . wp_rand() . '@example.com', 'status' => 'active', 'email_verified' => 1, 'wp_user_id' => $u, 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return [$u, (int) $wpdb->insert_id];
};
$rest = function (string $m, string $p, array $b = []) { $r = new WP_REST_Request($m, '/emlak/v1/me/pm' . $p); if ($b) { $r->set_header('content-type', 'application/json'); $r->set_body(wp_json_encode($b)); } $x = rest_do_request($r); return [$x->get_status(), $x->get_data()]; };
$bul = function (int $id) use ($rest) { foreach ($rest('GET', '')[1]['props'] as $p) { if ($p['id'] === $id) { return $p; } } return null; };
[$u1, $a1] = $mk(); [$u2, $a2] = $mk();
wp_set_current_user($u2);
$x = $rest('POST', '/props', ['name' => 'Başka hesap', 'kind' => 'long'])[1]['id'];
wp_set_current_user($u1);
$p1 = $rest('POST', '/props', ['name' => 'Bir', 'kind' => 'long', 'clean_name' => 'Ayşe', 'clean_phone' => '0533 111 22 33'])[1]['id'];
$p2 = $rest('POST', '/props', ['name' => 'İki', 'kind' => 'long', 'repair_name' => 'Mehmet Usta', 'repair_phone' => '0542 1112233'])[1]['id'];
$t('kaydedildi', $bul($p1)['clean_phone'] === '0533 111 22 33' && $bul($p1)['clean_name'] === 'Ayşe', $bul($p1));
$t('dil varsayılan tr', $bul($p1)['svc_lang'] === 'tr');
$t('başka mülke bulaşmadı', $bul($p2)['clean_phone'] === null);
$rest('PUT', "/props/$p1", ['clean_name' => 'Ayşe', 'clean_phone' => '0533 111 22 33', 'repair_name' => '', 'repair_phone' => '', 'svc_lang' => 'ru', 'svc_all' => 1]);
$t('tümüne uygula: temizlik geçti', $bul($p2)['clean_phone'] === '0533 111 22 33' && $bul($p2)['svc_lang'] === 'ru', $bul($p2));
$t('tümüne uygula: boş tamirci diğerini silmedi', $bul($p2)['repair_phone'] === '0542 1112233');
wp_set_current_user($u2);
$t('başka hesabın mülküne uygulanmadı', $bul($x)['clean_phone'] === null);
$t('başka hesabın mülkü değiştirilemez', $rest('PUT', "/props/$p1", ['clean_phone' => '05330000000'])[0] === 404);
wp_set_current_user($u1);
$rest('PUT', "/props/$p1", ['clean_name' => '<b>x</b>', 'svc_lang' => 'zz']);
$t('HTML temizlenir, geçersiz dil tr', $bul($p1)['clean_name'] === 'x' && $bul($p1)['svc_lang'] === 'tr', $bul($p1));
$rest('PUT', "/props/$p1", ['clean_status' => 'dirty']);
$t('başka alan kaydında kişi korunur', $bul($p1)['clean_phone'] === '0533 111 22 33');
foreach ([$a1, $a2] as $a) { foreach (['pm_props', 'pm_tasks'] as $tb) { $wpdb->delete(ec_table($tb), ['account_id' => $a]); } $wpdb->delete(ec_table('agents'), ['id' => $a]); }
require_once ABSPATH . 'wp-admin/includes/user.php'; wp_delete_user($u1); wp_delete_user($u2);
echo "\nSonuç: $ok başarılı, $bad başarısız\n";
