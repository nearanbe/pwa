<?php
/**
 * Bildirim kuralı testi (eklenti 1.66.0): telefon her zaman, Telegram bağlıysa, ikisi de yoksa e-posta. YALNIZCA YEREL:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/bildirim-test.php
 */
global $wpdb;
$ok = $bad = 0;
$t = function (string $n, bool $c, $i = '') use (&$ok, &$bad) { $c ? $ok++ : $bad++; echo ($c ? '✔ ' : '✘ ') . $n . ($c || $i === '' ? '' : '  → ' . (is_string($i) ? $i : wp_json_encode($i, JSON_UNESCAPED_UNICODE))) . "\n"; };
$mail = []; $push = []; $tg = []; $code = 201;
add_filter('pre_wp_mail', function ($n, $a) use (&$mail) { $mail[] = $a; return true; }, 0, 2);
remove_all_filters('ec_push_dry_run');
add_filter('ec_push_dry_run', function ($d, $s, $m) use (&$push, &$code) { if ($code === 201) { $push[] = $m + ['to' => (int) $s['agent_id']]; return true; } return false; }, 10, 3);
add_filter('pre_http_request', function ($p, $a, $u) use (&$tg, &$code) {
    if (str_contains($u, 'api.telegram.org')) { $tg[] = json_decode($a['body'], true) ?: $a['body']; return ['headers' => [], 'body' => '{"ok":true,"result":{"message_id":1}}', 'response' => ['code' => 200, 'message' => ''], 'cookies' => []]; }
    if (str_contains($u, 'fcm.googleapis')) { return ['headers' => [], 'body' => '', 'response' => ['code' => $code, 'message' => ''], 'cookies' => []]; }
    return $p;
}, 1, 3);
$sil = function () use (&$mail, &$push, &$tg) { $mail = $push = $tg = []; };
$tgOpt = get_option('ec_telegram'); update_option('ec_telegram', ['token' => '1:TEST', 'bot' => 'test_bot', 'admin_chat' => '']);
$opts = []; foreach (['ec_pm_daily_last', 'ec_pm_digest_off', 'ec_points_last'] as $o) $opts[$o] = get_option($o);
$mk = function (array $f = []) use ($wpdb) { $wpdb->insert(ec_table('agents'), $f + ['kind' => 'ofis', 'name' => 'Bildirim Ofisi', 'slug' => 'bt-' . wp_rand(), 'email' => 'bt' . wp_rand() . '@x.test', 'status' => 'active', 'email_verified' => 1, 'created_at' => ec_now(), 'updated_at' => ec_now()]); return (int) $wpdb->insert_id; };
$sub = function (int $aid) use ($wpdb) {
    $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]); $d = openssl_pkey_get_details($k)['ec'];
    $ep = 'https://fcm.googleapis.com/fcm/send/' . wp_generate_password(30, false);
    $wpdb->insert(ec_table('push_subs'), ['ep_hash' => sha1($ep), 'endpoint' => $ep, 'p256dh' => ec_b64u("\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT)), 'auth' => ec_b64u(random_bytes(16)), 'lang' => 'tr', 'agent_id' => $aid, 'created_at' => ec_now()]);
    return (int) $wpdb->insert_id;
};
$ids = []; $say = function () use (&$push, &$tg, &$mail) { return count($push) . '/' . count($tg) . '/' . count($mail); };
try {
    $N = $mk(); $P = $mk(); $T = $mk(['telegram_chat_id' => 'bt-t']); $D = $mk(['email' => 'demo' . wp_rand() . '@example.com']); $ids = [$N, $P, $T, $D];
    $sP = $sub($P);

    echo "— Temel kural (telefon/telegram/e-posta) —\n";
    foreach ([[$N, '0/0/1', 'hiçbiri yok → e-posta'], [$P, '1/0/0', 'telefon açık → yalnız telefon'], [$T, '0/1/0', 'Telegram bağlı → yalnız Telegram'], [$D, '0/0/0', 'demo üye → e-posta yok']] as [$a, $b, $n]) {
        $sil(); ec_mls_notify(ec_agent($a), 'Başlık & deneme', 'Gövde <metin>', 'teklifler'); $t("MLS: $n", $say() === $b, $say());
        $sil(); ec_pm_notify(ec_agent($a), '🔴 Kira gecikti', 'Ali · 500'); $t("Mülk: $n", $say() === $b, $say());
        $sil(); ec_crm_notify($a, '⏰ Ali', 'Ara', 'http://localhost:8080/tr/panelim/'); $t("CRM: $n", $say() === $b, $say());
    }
    $sil(); ec_mls_notify(ec_agent($N), "🤝 Teklif", "Satır 1\nSatır 2", 'teklifler');
    $t('e-postada içerik, bağlantı ve nasıl açılır notu', str_contains($mail[0]['message'], "Satır 1\nSatır 2") && str_contains($mail[0]['message'], 'bolum=mls') && str_contains($mail[0]['message'], 'bolum=bildirim'), $mail[0]['message']);
    $code = 410; $sil(); ec_pm_notify(ec_agent($P), 'x', 'y'); $t('cihaz aboneliği ölmüşse e-posta devreye girer', count($mail) === 1);
    $t('ölü abonelik silindi', ec_notify_devices($P) === 0); $code = 201; $sP = $sub($P);

    echo "— Her zaman e-postayla giden bildirimler —\n";
    $sil(); ec_notify_member(ec_agent($P), 'Paketiniz bitmek üzere', "Merhaba Ofis,\n\nStandart paketiniz bitiyor. " . add_query_arg('bolum', 'paket', ec_url_section('panel', 'tr')));
    $t('e-posta + telefon birlikte', $say() === '1/0/1', $say());
    $t('telefonda selamlama ve bağlantı yok', $push[0]['body'] === 'Standart paketiniz bitiyor.' && str_ends_with($push[0]['url'], 'bolum=paket'), $push[0]);
    $n = ec_notify_from_mail(ec_agent($P), "Yanıtlayın: " . ec_confirm_link(5, 'yes')); $t('imzalı işlem bağlantısı bildirime konmaz', !str_contains(wp_json_encode($n), 'ec_cf'), $n);
    $n = ec_notify_from_mail(ec_agent($P), "Bak https://kotu.example/x"); $t('dış adres açılmaz', !str_contains($n['url'], 'kotu'), $n);
    $sil(); ec_notify_member(ec_agent($P), 'Havale bilgileri', "IBAN: TR00", false); $t('banka bilgisi telefona düşmez', $say() === '0/0/1', $say());

    echo "— İlan aktif mi? —\n";
    $lid = []; foreach ([1, 2] as $_) { $wpdb->insert(ec_table('listings'), ['agent_id' => $P, 'status' => 'published', 'mode' => 'sale', 'ptype' => 'apartment', 'city' => 'girne', 'source' => 'panel', 'price' => 100000, 'currency' => 'GBP', 'created_at' => gmdate('Y-m-d H:i:s', time() - 200 * 86400), 'updated_at' => ec_now(), 'published_at' => gmdate('Y-m-d H:i:s', time() - 200 * 86400)]); $lid[] = (int) $wpdb->insert_id; }
    $sil(); ec_confirm_run(); $mp = array_values(array_filter($push, fn($x) => $x['to'] === $P));
    $t('iki ilan için telefona tek bildirim', count($mp) === 1 && str_contains($mp[0]['title'], '2 ilan') && str_contains($mp[0]['url'], 'bolum=ilanlar'), $mp);
    $wpdb->query('UPDATE ' . ec_table('listings') . " SET confirm_asked_at = '2020-01-01 00:00:00' WHERE id = {$lid[0]}");
    $sil(); ec_confirm_run(); $mp = array_values(array_filter($push, fn($x) => $x['to'] === $P));
    $t('pasife alınınca telefona haber', count($mp) === 1 && str_contains($mp[0]['title'], 'pasif') && !str_contains($mp[0]['url'], 'ec_cf'), $mp);

    echo "— CRM hatırlatma —\n";
    $lead = function ($a, $dk, $sent = '') use ($wpdb) { $wpdb->insert(ec_table('leads'), ['agent_id' => $a, 'name' => 'Ali', 'phone' => '0533', 'message' => 'x', 'lang' => 'tr', 'status' => 'new', 'stage' => 'new', 'follow_at' => gmdate('Y-m-d H:i:s', time() + $dk * 60), 'rem_sent' => $sent, 'created_at' => ec_now()]); };
    $lead($N, 50, 'd'); $sil(); ec_crm_reminders(); $t('1 saat kala e-posta', count($mail) === 1 && $mail[0]['to'] === ec_agent($N)['email'], $say());
    $wpdb->query('UPDATE ' . ec_table('leads') . " SET follow_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 4 MINUTE) WHERE agent_id = $N"); $sil(); ec_crm_reminders(); $t('5 dakika kala ikinci e-posta yok', count($mail) === 0, $say());
    $wpdb->delete(ec_table('leads'), ['agent_id' => $N]); $lead($P, 50); $sil(); ec_crm_reminders(); $t('telefon açıksa bildirim, e-posta yok', $say() === '1/0/0', $say());

    echo "— Mülk Yönetimi sabah özeti —\n";
    foreach ([$N, $P, $T] as $a) {
        $p = ec_pm_prop_save(ec_agent($a), ['name' => 'Test Daire', 'kind' => 'long', 'city' => 'girne', 'address' => 'x']);
        ec_pm_lease_save(ec_agent($a), ['prop_id' => $p['id'], 'name' => 'Ali & Veli', 'phone' => '05331234567', 'rent' => '500', 'cur' => 'GBP', 'due_day' => 1, 'start' => wp_date('Y-m-d', strtotime('-60 days'))]);
    }
    $sil(); ec_pm_daily_run();
    $mN = array_values(array_filter($mail, fn($m) => $m['to'] === ec_agent($N)['email']));
    $t('hiçbir kanal yok: özet ve gecikme TEK e-postada', count($mN) === 1 && str_contains($mN[0]['subject'], 'özet') && str_contains($mN[0]['message'], 'gecikti') && str_contains($mN[0]['message'], 'Mülk Yönetimi —'), $mN);
    $t('e-postada HTML kalıntısı yok', $mN && !preg_match('/<b>|&amp;/', $mN[0]['message']));
    $t('telefona özet gitti, e-posta gitmedi', count(array_filter($push, fn($x) => $x['to'] === $P && $x['tag'] === 'ec-pm-ozet')) === 1 && !array_filter($mail, fn($m) => $m['to'] === ec_agent($P)['email']));
    $t('Telegram özeti aynen', (bool) array_filter($tg, fn($x) => ($x['chat_id'] ?? '') === 'bt-t' && str_contains($x['text'], '<b>Mülk Yönetimi')));
    update_option('ec_pm_digest_off', [$N => 1, $P => 1]); $wpdb->query('UPDATE ' . ec_table('pm_charges') . " SET notified = 'l3' WHERE account_id IN ($N,$P)"); $sil(); ec_pm_daily_run();
    $t('özeti kapatan üyeye gitmez', !array_filter($push, fn($x) => $x['to'] === $P) && !array_filter($mail, fn($m) => $m['to'] === ec_agent($N)['email']), $say());

    echo "— Panel uçları —\n";
    $u = wp_insert_user(['user_login' => 'bt' . wp_rand(), 'user_pass' => wp_generate_password(), 'user_email' => 'btu' . wp_rand() . '@x.test']); $wpdb->update(ec_table('agents'), ['wp_user_id' => $u], ['id' => $P]);
    $rest = function ($m, $r, $b = null) { $q = new WP_REST_Request($m, '/' . EC_NS . $r); if ($b !== null) { $q->set_header('content-type', 'application/json'); $q->set_body(wp_json_encode($b)); } $x = rest_do_request($q); return [$x->get_status(), $x->get_data()]; };
    wp_set_current_user(0); $t('girişsiz deneme gönderilemez', $rest('POST', '/me/notify/test', [])[0] === 401); $t('girişsiz durum görülemez', $rest('GET', '/me/notify')[0] === 401);
    wp_set_current_user($u); $sil(); [$c, $r] = $rest('POST', '/me/notify/test', []); $t('deneme yalnız kendi cihazına', $c === 200 && $r['sent'] === 1 && $push[0]['to'] === $P, $r);
    $row = ec_push_sub_row($sP); $t('yanlış anahtarla kapatılamaz', $rest('POST', '/push/off', ['id' => $sP, 'k' => 'x'])[0] === 404 && ec_notify_devices($P) === 1);
    $t('kapatma', $rest('POST', '/push/off', ['id' => $sP, 'k' => ec_push_sub_key($sP, $row['ep_hash'])])[0] === 200 && ec_notify_devices($P) === 0 && ec_push_sub_row($sP));
    require_once ABSPATH . 'wp-admin/includes/user.php'; wp_set_current_user(0); wp_delete_user($u);
} catch (Throwable $e) { $t('istisna: ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine(), false); }
foreach (['pm_props', 'pm_leases', 'pm_tasks', 'pm_charges'] as $x) foreach ($ids as $i) $wpdb->delete(ec_table($x), ['account_id' => $i]);
foreach ($ids as $i) { foreach (['push_subs', 'leads', 'listings'] as $x) $wpdb->delete(ec_table($x), ['agent_id' => $i]); $wpdb->delete(ec_table('agents'), ['id' => $i]); }
$tgOpt === false ? delete_option('ec_telegram') : update_option('ec_telegram', $tgOpt);
foreach ($opts as $o => $v) $v === false ? delete_option($o) : update_option($o, $v);
echo "\nSonuç: $ok başarılı, $bad başarısız\n";
