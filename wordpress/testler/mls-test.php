<?php
// Ofisler Arası Paylaşım (MLS) testi — yerel; Telegram taklit. wp eval-file
global $wpdb;
$ok = 0; $bad = 0;
$t = function ($ad, $c, $x = '') use (&$ok, &$bad) { if ($c) { $ok++; echo "✓ $ad\n"; } else { $bad++; echo "✗ $ad $x\n"; } };
$GLOBALS['mls_tg'] = [];
add_filter('pre_http_request', function ($pre, $args, $url) {
    if (!str_contains($url, 'api.telegram.org')) return $pre;
    $b = is_array($args['body']) ? $args['body'] : json_decode($args['body'], true);
    $GLOBALS['mls_tg'][] = $b;
    return ['headers' => [], 'body' => '{"ok":true,"result":{"message_id":1}}', 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
}, 99, 3);
$A = 49; $B = 52; $S = 222;
$keep = $wpdb->get_results("SELECT id, mls_at, mls_pct, telegram_chat_id FROM " . ec_table('agents') . " WHERE id IN ($A,$B,$S)", OBJECT_K);
$wpdb->query("UPDATE " . ec_table('agents') . " SET mls_at = NULL, mls_pct = NULL WHERE id IN ($A,$B,$S)");
$wpdb->update(ec_table('agents'), ['telegram_chat_id' => 'mls-a'], ['id' => $A]);
$wpdb->update(ec_table('agents'), ['telegram_chat_id' => 'mls-b'], ['id' => $B]);
$ag = fn($id) => ec_agent($id);

// katılım
$t('sahibinden katılamaz', is_wp_error(ec_mls_can_join($ag($S))));
$t('ofis katılabilir', ec_mls_can_join($ag($B)) === true);
$t('üye değilken havuz verisi yok', !isset(ec_mls_dataset($ag($A), 'tr')['pool']));
$t('pay sınırı', is_wp_error(ec_mls_join($ag($A), 5)));
$t('A katıldı', ec_mls_join($ag($A), 50) === true && ec_mls_member($ag($A)));
$t('B katıldı', ec_mls_join($ag($B), 40) === true);

// A ilanını paylaşır
$lid = (int) $wpdb->get_var("SELECT id FROM " . ec_table('listings') . " WHERE agent_id=$A AND status='published' AND mode='sale' AND city IS NOT NULL ORDER BY id LIMIT 1");
$L = ec_listing_row($lid);
$t('başkasının ilanı paylaşılamaz', is_wp_error(ec_mls_share($ag($B), $lid, 50)));
$t('ilan paylaşıldı', ec_mls_share($ag($A), $lid, 50, 'Sahibi acil satıyor, tel 0533 111 22 33') === true);
$note = $wpdb->get_var("SELECT note FROM " . ec_table('mls_shares') . " WHERE listing_id=$lid");
$t('nottaki telefon silindi', !str_contains($note, '0533'), $note);
$t('A kendi havuzunda kendi ilanını görmez', !in_array($lid, array_column(ec_mls_dataset($ag($A), 'tr')['pool'], 'id'), true));
$dB = ec_mls_dataset($ag($B), 'tr', ['mode' => 'sale']);
$t('B havuzda ilanı görür', in_array($lid, array_column($dB['pool'], 'id'), true));
$t('havuzda pay görünür', ($c = array_values(array_filter($dB['pool'], fn($x) => $x['id'] === $lid))[0] ?? null) && $c['pct'] == 50 && $c['agent']['id'] === $A);

// B talep girer → eşleşme
$GLOBALS['mls_tg'] = [];
$bad1 = ec_mls_req_save($ag($B), ['criteria' => ['mode' => 'sale']]);
$t('kriter eksikse ret', is_wp_error($bad1));
$r = ec_mls_req_save($ag($B), ['criteria' => ['mode' => 'sale', 'city' => $L['city'], 'ptype' => $L['ptype'], 'max' => (float) $L['price_gbp'] * 1.2, 'currency' => 'GBP'], 'note' => 'Müşteri nakit alıcı, ahmet@ornek.com']);
$t('talep kaydedildi', is_array($r) && $r['id'] > 0, is_wp_error($r) ? $r->get_error_message() : '');
$rid = (int) $r['id'];
$t('talep notunda e-posta silindi', !str_contains((string) ec_mls_req_row($rid)['note'], '@'));
$m = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . ec_table('mls_matches') . " WHERE req_id=$rid AND listing_id=$lid");
$t('eşleşme oluştu', $m === 1);
$chats = array_column($GLOBALS['mls_tg'], 'chat_id');
$t('iki tarafa Telegram gitti', in_array('mls-a', $chats, true) && in_array('mls-b', $chats, true), json_encode($chats));
$t('eşleşme tekrar bildirilmez', ec_mls_match_req(ec_mls_req_row($rid)) === 0);
$dA = ec_mls_dataset($ag($A), 'tr');
$t('A havuz taleplerinde B talebini görür', in_array($rid, array_column($dA['reqs'], 'id'), true));
$t('B eşleşmelerde ilanı görür', in_array($lid, array_map(fn($x) => $x['listing']['id'], ec_mls_dataset($ag($B), 'tr')['matches']), true));

// teklif
$GLOBALS['mls_tg'] = [];
$o = ec_mls_offer_create($ag($B), ['kind' => 'buyer', 'listing_id' => $lid, 'req_id' => $rid, 'message' => 'Müşterim bu hafta görmek istiyor']);
$t('teklif oluştu', is_array($o) && $o['id'] > 0, is_wp_error($o) ? $o->get_error_message() : '');
$oid = (int) $o['id'];
$t('aynı teklif ikinci kez yok', is_wp_error(ec_mls_offer_create($ag($B), ['kind' => 'buyer', 'listing_id' => $lid, 'req_id' => $rid])));
$tg = end($GLOBALS['mls_tg']);
$kb = is_string($tg['reply_markup'] ?? null) ? json_decode($tg['reply_markup'], true) : ($tg['reply_markup'] ?? []);
$t('A ya kabul/ret düğmeli mesaj', ($tg['chat_id'] ?? '') === 'mls-a' && ($kb['inline_keyboard'][0][0]['callback_data'] ?? '') === 'mls:oa:' . $oid);
$t('kabulden önce iletişim kapalı', ec_mls_dataset($ag($B), 'tr')['offers'][0]['contact'] === null);
$t('gönderen kabul edemez', is_wp_error(ec_mls_offer_set($ag($B), $oid, 'accepted')));
// Telegram düğmesiyle kabul
$GLOBALS['mls_tg'] = [];
$acks = [];
ec_mls_tg_callback('mls-a', 'oa:' . $oid, function ($m = '') use (&$acks) { $acks[] = $m; }, ['message' => ['message_id' => 5]]);
$t('Telegram ile kabul edildi', ec_mls_offer_row($oid)['status'] === 'accepted', json_encode($acks));
$txt = implode("\n", array_map(fn($x) => $x['text'] ?? '', $GLOBALS['mls_tg']));
$aRow = $ag($A);
$t('B ye A nın iletişimi gitti', $aRow['phone'] ? str_contains($txt, $aRow['phone']) : str_contains($txt, $aRow['email']));
$dB2 = ec_mls_dataset($ag($B), 'tr');
$t('kabulden sonra panelde iletişim açık', !empty($dB2['offers'][0]['contact']['email']));
$t('tamamlandı', ec_mls_offer_set($ag($B), $oid, 'done') === true && ec_mls_offer_row($oid)['status'] === 'done');
$t('tamamlanan iptal edilemez', is_wp_error(ec_mls_offer_set($ag($A), $oid, 'cancelled')));
// ters yön: A portföyünden talebe öneri
$lid2 = (int) $wpdb->get_var("SELECT id FROM " . ec_table('listings') . " WHERE agent_id=$A AND status='published' AND id<>$lid ORDER BY id LIMIT 1");
$o2 = ec_mls_offer_create($ag($A), ['kind' => 'listing', 'listing_id' => $lid2, 'req_id' => $rid]);
$t('portföyden talebe öneri', is_array($o2), is_wp_error($o2) ? $o2->get_error_message() : '');
$t('önerilen ilan otomatik havuza açıldı', (bool) $wpdb->get_var("SELECT pct FROM " . ec_table('mls_shares') . " WHERE listing_id=$lid2"));
$t('B reddetti', ec_mls_offer_set($ag($B), (int) $o2['id'], 'rejected') === true);
// kendi ofisine teklif
$t('kendi ilanına teklif olmaz', is_wp_error(ec_mls_offer_create($ag($A), ['kind' => 'buyer', 'listing_id' => $lid])));
// yalnız havuzda (özel) ilan
$lid3 = (int) $wpdb->get_var("SELECT id FROM " . ec_table('listings') . " WHERE agent_id=$A AND status='published' AND id NOT IN ($lid," . (int) $lid2 . ") ORDER BY id LIMIT 1");
$t('üye olmayan özel yapamaz', is_wp_error(ec_mls_set_private($ag($S), $lid3, true)));
$t('mal sahibi izni olmadan özel olmaz', is_wp_error(ec_mls_set_private($ag($A), $lid3, true)) && !ec_mls_private($lid3));
$t('özel açıldı (izinle)', ec_mls_set_private($ag($A), $lid3, true, true) === true && ec_mls_private($lid3));
$t('izin zamanı kaydedildi', (bool) $wpdb->get_var("SELECT owner_ok_at FROM " . ec_table('mls_shares') . " WHERE listing_id=$lid3"));
$t('izinli ilan yeniden kaydedilince izin tekrar sorulmaz', ec_mls_set_private($ag($A), $lid3, true) === true);
$t('durum mls oldu', ec_listing_row($lid3)['status'] === 'mls');
$t('genel aramada yok', !in_array($lid3, array_map(fn($x) => (int) $x['id'], ec_listing_search(['mode' => ec_listing_row($lid3)['mode']], 'tr', 1, 2000)['items'] ?? []), true));
$t('genel ilan sayfası vermez', ec_listing_get($lid3, 'tr') === null);
$t('B havuzda özel ilanı görür', ($c3 = array_values(array_filter(ec_mls_dataset($ag($B), 'tr')['pool'], fn($x) => $x['id'] === $lid3))[0] ?? null) !== null);
$mine = array_values(array_filter(ec_mls_dataset($ag($A), 'tr')['mine'], fn($x) => (int) $x['id'] === $lid3))[0] ?? null;
$t('kendi listesinde özel işareti', $mine && !empty($mine['private']));
$t('özel ilan paylaşımdan çıkarılamaz', is_wp_error(ec_mls_share($ag($A), $lid3, null)));
$r = ec_listing_update($lid3, ['status' => 'published']);
$t('yeniden yayında mls kalır', ec_listing_row($lid3)['status'] === 'mls', is_wp_error($r) ? $r->get_error_message() : ec_listing_row($lid3)['status']);
$t('özel kapatıldı → herkese açık', ec_mls_set_private($ag($A), $lid3, false) === true && !ec_mls_private($lid3) && in_array(ec_listing_row($lid3)['status'], ['published', 'pending'], true), ec_listing_row($lid3)['status']);
ec_mls_set_private($ag($A), $lid3, true, true);
// aylık rapor: havuz ilgisi
ec_mls_view_record($ag($B), ec_listing_row($lid3));
ec_mls_view_record($ag($B), ec_listing_row($lid3));
ec_mls_view_record($ag($A), ec_listing_row($lid3));
$ms = ec_mls_month_stats($ag($A), wp_date('Y-m-01'), wp_date('Y-m-d', strtotime('+1 day')));
$t('raporda 1 ofis inceledi (tekrar ve sahibi sayılmaz)', $ms && $ms['offices'] === 1, json_encode($ms));
$t('raporda gelen/kabul edilen teklif', $ms && $ms['in'] >= 1 && $ms['acc'] >= 1, json_encode($ms));
$rep = ec_stats_report_text($ag($A), wp_date('Y-m'));
$t('aylık rapor metninde havuz satırı', $rep && str_contains($rep['plain'], 'Ofisler arası havuz'), $rep ? '' : 'rapor yok');
// ayrılma
ec_mls_leave($ag($A));
$t('ayrılınca paylaşımlar kalkar', !$wpdb->get_var("SELECT COUNT(*) FROM " . ec_table('mls_shares') . " WHERE agent_id=$A"));
$t('ayrılan havuzda görünmez', !in_array($lid, array_column(ec_mls_dataset($ag($B), 'tr')['pool'], 'id'), true));
$t('ayrılınca özel ilan pasif', ec_listing_row($lid3)['status'] === 'passive');
$wpdb->update(ec_table('listings'), ['status' => 'published'], ['id' => $lid3]);

// temizlik
foreach (['mls_offers' => "from_id IN ($A,$B) OR to_id IN ($A,$B)", 'mls_shares' => "agent_id IN ($A,$B)"] as $tb => $w) $wpdb->query("DELETE FROM " . ec_table($tb) . " WHERE $w");
$wpdb->query("DELETE FROM " . ec_table('mls_matches') . " WHERE req_id IN (SELECT id FROM " . ec_table('mls_reqs') . " WHERE agent_id IN ($A,$B))");
$wpdb->query("DELETE FROM " . ec_table('mls_reqs') . " WHERE agent_id IN ($A,$B)");
$wpdb->query("DELETE FROM " . ec_table('mls_views') . " WHERE viewer_id IN ($A,$B)");
foreach ($keep as $id => $k) $wpdb->update(ec_table('agents'), ['mls_at' => $k->mls_at, 'mls_pct' => $k->mls_pct, 'telegram_chat_id' => $k->telegram_chat_id], ['id' => $id]);
echo "\nSONUÇ: $ok geçti, $bad kaldı\n";
