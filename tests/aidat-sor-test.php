<?php
/* wp eval-file tests/aidat-sor-test.php — Telegram'da aidat sorusu (Telegram taklit edilir). */
$log = [];
add_filter('pre_http_request', function ($pre, $args, $url) use (&$log) {
    if (strpos($url, 'api.telegram.org') === false) {
        return $pre;
    }
    $b = json_decode($args['body'], true) ?: [];
    $log[] = [basename(parse_url($url, PHP_URL_PATH)), $b];
    return ['response' => ['code' => 200], 'body' => json_encode(['ok' => true, 'result' => ['message_id' => 1]]), 'headers' => [], 'cookies' => []];
}, 10, 3);
global $wpdb;
$ok = 0; $hata = 0;
$k = function ($ad, $c) use (&$ok, &$hata) { $c ? $ok++ : $hata++; echo ($c ? 'TAMAM ' : 'HATA  ') . $ad . "\n"; };
$chat = '9990001';
$agent = $wpdb->get_row('SELECT * FROM ' . ec_table('agents') . ' ORDER BY id LIMIT 1', ARRAY_A);
$eski = $agent['telegram_chat_id'];
$wpdb->update(ec_table('agents'), ['telegram_chat_id' => $chat], ['id' => $agent['id']]);
$yap = function (array $in) use ($agent, $chat) {
    global $wpdb;
    $lid = ec_listing_create($in + ['status' => 'draft', 'currency' => 'GBP', 'city' => 'girne', 'i18n' => ['tr' => ['title' => 'Aidat deneme', 'description' => 'Deneme']]], (int) $agent['id'], 'telegram');
    $wpdb->insert(ec_table('tg_drafts'), ['chat_id' => $chat, 'agent_id' => (int) $agent['id'], 'listing_id' => $lid, 'state' => 'preview', 'texts' => '[]', 'photos' => '[]', 'data' => '{}']);
    return [(int) $wpdb->insert_id, (int) $lid];
};
$cb = function ($data) use ($chat) {
    ec_tg_handle_callback(['id' => 'q', 'data' => $data, 'from' => ['id' => $chat], 'message' => ['chat' => ['id' => $chat], 'message_id' => 5]]);
};
$son = function () use (&$log) { foreach (array_reverse($log) as $l) { if ($l[0] === 'sendMessage') return $l[1]; } return []; };

// Kiralık, aidat belirtilmemiş → soru 3 seçenekli
[$did, $lid] = $yap(['mode' => 'rent', 'ptype' => 'konut', 'subtype' => 'daire', 'price' => 700, 'rent_term' => 1]);
$log = [];
ec_tg_fee_ask($did);
$m = $son();
$kb = array_merge(...array_map(fn($r) => array_column($r, 'callback_data'), $m['reply_markup']['inline_keyboard'] ?? []));
$k('kiralıkta aidat soruldu (yok / kiraya dahil / tutar)', $kb === ["fee:$did:none", "fee:$did:included", "fee:$did:amount"]);
$cb("fee:$did:included");
$k('"Kiraya dahil" kaydedildi', ec_listing_row($lid)['fee_type'] === 'included');
$k('onay mesajı gitti', strpos($son()['text'] ?? '', 'Kiraya dahil') !== false);
$log = [];
ec_tg_fee_ask($did);
$k('aidat belirtilince tekrar sorulmaz', !$log);

// Satılık → "kiraya dahil" seçeneği yok; tutar seçilince düzeltme moduna geçer
[$did2, $lid2] = $yap(['mode' => 'sale', 'ptype' => 'konut', 'subtype' => 'villa', 'price' => 200000, 'deed_type' => 'turk-kocani']);
$log = [];
ec_tg_fee_ask($did2);
$kb = array_merge(...array_map(fn($r) => array_column($r, 'callback_data'), $son()['reply_markup']['inline_keyboard'] ?? []));
$k('satılıkta "kiraya dahil" yok', $kb === ["fee:$did2:none", "fee:$did2:amount"]);
$cb("fee:$did2:amount");
$k('tutar seçilince yazması istendi ve düzenleme moduna geçti', strpos($son()['text'] ?? '', 'tutarını yazın') !== false && ec_tg_draft_get($did2)['state'] === 'editing');
$cb("fee:$did2:none");
$k('"Aidat yok" kaydedildi', ec_listing_row($lid2)['fee_type'] === 'none');

// Arsa ve günlükte sorulmaz
[$did3] = $yap(['mode' => 'sale', 'ptype' => 'arsa', 'subtype' => 'konut-imarli', 'price' => 90000, 'deed_type' => 'turk-kocani']);
[$did4] = $yap(['mode' => 'daily', 'ptype' => 'konut', 'subtype' => 'villa', 'price' => 120, 'min_nights' => 3]);
$log = [];
ec_tg_fee_ask($did3);
ec_tg_fee_ask($did4);
$k('arsada ve günlükte sorulmaz', !$log);

// Düzeltme yoluyla (ör. fiyat sonradan yazıldı) oluşan ilanda da bir kez sorulur
[$did6, $lid6] = $yap(['mode' => 'sale', 'ptype' => 'konut', 'subtype' => 'villa', 'price' => 215000, 'deed_type' => 'turk-kocani']);
$log = [];
ec_tg_fee_ask($did6);
$ilk = count($log);
ec_tg_fee_ask($did6);
$k('aynı taslakta yalnız bir kez sorulur', $ilk === 1 && count($log) === 1);
$wpdb->update(ec_table('tg_drafts'), ['data' => wp_json_encode(['existing' => 1])], ['id' => $did6]);
$wpdb->update(ec_table('listings'), ['fee_type' => null], ['id' => $lid6]);
$log = [];
ec_tg_fee_ask($did6);
$k('mevcut ilan düzenlenirken sorulmaz', !$log);

// Aidat seçilmeden yayınlanabilir (zorunlu değil)
[$did5, $lid5] = $yap(['mode' => 'rent', 'ptype' => 'konut', 'subtype' => 'daire', 'price' => 650, 'rent_term' => 6]);
$r = ec_listing_update($lid5, ['status' => 'published']);
$k('aidatsız kiralık yayınlanabilir', !is_wp_error($r) && ec_listing_row($lid5)['status'] === 'published');

foreach ($wpdb->get_col($wpdb->prepare('SELECT listing_id FROM ' . ec_table('tg_drafts') . ' WHERE chat_id = %s', $chat)) as $x) { $wpdb->delete(ec_table('listings'), ['id' => (int) $x]); $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => (int) $x]); }
$wpdb->query($wpdb->prepare('DELETE FROM ' . ec_table('tg_drafts') . ' WHERE chat_id = %s', $chat));
$wpdb->update(ec_table('agents'), ['telegram_chat_id' => $eski], ['id' => $agent['id']]);
echo "\n$ok tamam, $hata hata\n";
