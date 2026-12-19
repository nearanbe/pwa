<?php
// Ekip daveti testi (1.57.0): iki yönlü davet, bağlantı, kurallar, kurucu. Yerel; Telegram/e-posta taklit. wp eval-file
global $wpdb;
$ok = 0; $bad = 0;
$t = function ($ad, $c, $x = '') use (&$ok, &$bad) { if ($c) { $ok++; echo "✓ $ad\n"; } else { $bad++; echo "✗ $ad $x\n"; } };
$GLOBALS['ek_tg'] = [];
add_filter('pre_http_request', function ($pre, $args, $url) {
    if (!str_contains($url, 'api.telegram.org')) return $pre;
    $GLOBALS['ek_tg'][] = is_array($args['body']) ? $args['body'] : json_decode($args['body'], true);
    return ['headers' => [], 'body' => '{"ok":true,"result":{"message_id":1}}', 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
}, 99, 3);
add_filter('pre_wp_mail', '__return_true');
$T = ec_table('agents');
$mk = function (string $kind, string $name) use ($wpdb, $T) {
    $wpdb->insert($T, ['kind' => $kind, 'company_type' => $kind, 'name' => $name, 'email' => uniqid('ek') . '@test.local', 'phone' => '+905330000000', 'slug' => sanitize_title($name . '-' . uniqid()), 'status' => 'active', 'email_verified' => 1, 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return (int) $wpdb->insert_id;
};
$O1 = $mk('ofis', 'Ekip Test Ofis 1'); $O2 = $mk('ofis', 'Ekip Test Ofis 2');
$D1 = $mk('danisman', 'Ekip Test Danışman 1'); $D2 = $mk('danisman', 'Ekip Test Danışman 2'); $S = $mk('sahibi', 'Ekip Test Sahibi');
$wpdb->update($T, ['telegram_chat_id' => 'ek-o1'], ['id' => $O1]);
$ag = fn($id) => ec_agent($id);

// türler
$k = ec_member_kinds();
$t('tür sırası', array_keys($k) === ['sahibi', 'danisman', 'ofis', 'insaat'], implode(',', array_keys($k)));
$t('tür adları', $k['sahibi']['name']['tr'] === 'Bireysel (Sahibinden)' && $k['danisman']['name']['tr'] === 'Emlak Danışmanı' && $k['ofis']['name']['tr'] === 'Kurumsal Emlak Ofisi' && $k['danisman']['name']['de'] === 'Immobilienmakler');

// bağlantı kodu
$code = ec_team_link_code($O1);
$t('kod ofisi bulur', ($x = ec_team_office_by_code($code)) && (int) $x['id'] === $O1);
$t('sahte kod reddedilir', ec_team_office_by_code(substr($code, 0, -1) . (substr($code, -1) === 'a' ? 'b' : 'a')) === null);
$t('bağlantı adresi', str_contains(ec_team_link_url($O1), 'ekip=' . $code));

// danışman → ofis isteği (Telegram düğmeli)
$r = ec_team_request($ag($D1), $O1);
$t('istek gönderildi', !is_wp_error($r) && (int) $ag($D1)['team_request'] === $O1);
$last = end($GLOBALS['ek_tg']);
$t('ofise Telegram düğmesi', $last && str_contains(json_encode($last), 'tm:ok:' . $D1));
$t('istek listede', in_array($D1, array_map('intval', array_column(ec_team_requests($O1), 'id')), true));
// Telegram'dan onay
ec_team_tg_callback('ek-o1', 'ok:' . $D1, fn($x = '') => null);
$t('Telegram onayıyla ekipte', (int) $ag($D1)['parent_id'] === $O1 && !$ag($D1)['team_request']);
// başka kullanıcının Telegram'ı onaylayamaz
$t('yetkisiz sohbet', (function () { $m = ''; ec_team_tg_callback('yabanci', 'ok:1', function ($x = '') use (&$m) { $m = $x; }); return $m === 'Yetkisiz'; })());

// Kural 2: bağlı danışmana başka ofis davet gönderemez, bağlı danışman başka ofise istek gönderemez
$e = ec_team_invite_member($ag($O2), $ag($D1));
$t('bağlı danışmana başka ofis davet edemez', is_wp_error($e) && $e->get_error_code() === 'ec_taken');
$e = ec_team_invite($ag($O2), (string) $D1);
$t('üye no ile de edemez', is_wp_error($e) && $e->get_error_code() === 'ec_taken');
$e = ec_team_request($ag($D1), $O2);
$t('bağlı danışman başka ofise istek gönderemez', is_wp_error($e) && $e->get_error_code() === 'ec_taken');
// eski davet de kabul edilemez
$wpdb->update($T, ['team_invite' => $O2], ['id' => $D1]);
$e = ec_team_accept($ag($D1));
$t('bağlıyken başka ofis daveti kabul edilemez', is_wp_error($e) && (int) $ag($D1)['parent_id'] === $O1 && !$ag($D1)['team_invite']);

// Kural 1: danışman ayrılır / ofis çıkarır
$t('danışman ayrılabilir', ec_team_remove($D1) && !$ag($D1)['parent_id']);
$t('ayrılınca başka ofise istek gidebilir', !is_wp_error(ec_team_request($ag($D1), $O2)));
$t('ofis 2 onaylar', !is_wp_error(ec_team_request_accept($ag($O2), $D1)) && (int) $ag($D1)['parent_id'] === $O2);
$t('başka ofis çıkaramaz', ec_team_remove($D1, $O1) === false && (int) $ag($D1)['parent_id'] === $O2);
$t('kendi ofisi çıkarabilir', ec_team_remove($D1, $O2) && !$ag($D1)['parent_id']);

// ofis → danışman (üye no ile) ve istek varken davet = onay
$r = ec_team_invite($ag($O1), '#' . $D2);
$t('üye no ile davet', !is_wp_error($r) && (int) $ag($D2)['team_invite'] === $O1);
$t('davet varken istek = kabul', !is_wp_error(ec_team_request($ag($D2), $O1)) && (int) $ag($D2)['parent_id'] === $O1);
ec_team_remove($D2, $O1);
ec_team_request($ag($D2), $O1);
$t('istek varken davet = onay', !is_wp_error(ec_team_invite_member($ag($O1), $ag($D2))) && (int) $ag($D2)['parent_id'] === $O1);
ec_team_remove($D2);

// ret
ec_team_request($ag($D2), $O1);
$t('ofis reddeder', ec_team_request_decline($ag($O1), $D2) && !$ag($D2)['team_request']);

// tür kuralları
$t('sahibi davet edilemez', is_wp_error(ec_team_invite_member($ag($O1), $ag($S))));
$t('ofis davet edilemez', is_wp_error(ec_team_invite_member($ag($O1), $ag($O2))));
$t('sahibi istek gönderemez', is_wp_error(ec_team_request($ag($S), $O1)));
$t('danışman ekip kuramaz', is_wp_error(ec_team_invite_member($ag($D2), $ag($D1))));

// bağlantıyla kayıt: istek + kurucu sayılmaz
$D3 = $mk('danisman', 'Ekip Test Danışman 3');
do_action('ec_member_registered', $D3, ['ekip' => $code]);
$t('bağlantıyla kayıt isteği', (int) $ag($D3)['team_request'] === $O1 && (int) $ag($D3)['team_via'] === $O1);
$fsql = $wpdb->get_col("SELECT id FROM $T WHERE status='active' AND kind IN ('ofis','insaat','danisman') AND (parent_id IS NULL OR parent_id = 0) AND team_via IS NULL AND id IN ($D2,$D3)");
$t('bağlantıyla gelen kurucu sırasına girmez', !in_array((string) $D3, $fsql, true) && in_array((string) $D2, $fsql, true));
ec_team_request_decline($ag($O1), $D3);
$t('ret sonrası bağımsız (kurucu sırasına girer)', !$ag($D3)['team_via'] && !$ag($D3)['team_request']);

// REST
wp_set_current_user((int) 0);
$req = new WP_REST_Request('POST', '/' . EC_NS . '/me/team/request');
$t('REST giriş ister', rest_do_request($req)->get_status() === 401);

// ipucu çerezi alan adı
$t('çerez alan adı', is_string(ec_team_hint_cookie_domain()));

// temizlik
$wpdb->query("DELETE FROM $T WHERE id IN ($O1,$O2,$D1,$D2,$D3,$S)");
echo "\nEKİP: $ok geçti, $bad hata\n";
