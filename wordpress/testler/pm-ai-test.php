<?php
// Mülk Yönetimi Telegram YZ ödeme/gider kaydı testi (yerel; Anthropic ve Telegram taklit). wp eval-file
global $wpdb;
$ok = 0; $bad = 0;
$t = function ($ad, $c) use (&$ok, &$bad) { if ($c) { $ok++; echo "✓ $ad\n"; } else { $bad++; echo "✗ $ad\n"; } };
$aid = 222; $agent = $wpdb->get_row("SELECT * FROM " . ec_table('agents') . " WHERE id=$aid", ARRAY_A);
$prop = $wpdb->get_row("SELECT * FROM " . ec_table('pm_props') . " WHERE account_id=$aid AND archived=0 AND kind='long' ORDER BY id LIMIT 1", ARRAY_A);
$t('test mülkü var', (bool) $prop);
$pid = (int) $prop['id'];
// açık tahakkuk oluştur
$wpdb->insert(ec_table('pm_charges'), ['account_id' => $aid, 'prop_id' => $pid, 'kind' => 'rent', 'period' => '2026-11', 'due_date' => '2026-11-05', 'amount' => 650, 'paid' => 0, 'currency' => 'GBP']);
$cid = (int) $wpdb->insert_id;

// 1) ec_pm_ai_looks
$t('looks: kira geldi', ec_pm_ai_looks("A-5'in kasım kirası geldi 650 sterlin"));
$t('looks: tesisatçı', ec_pm_ai_looks("A-6 tesisatçıya 120 sterlin masraf"));
$t('looks: EN', ec_pm_ai_looks("A5 rent received 650"));
$t('looks: RU', ec_pm_ai_looks("A5 оплатил аренду 650"));
$t('looks: /odeme', ec_pm_ai_looks("/odeme"));
$t('looks değil: müşteri notu', !ec_pm_ai_looks("Müşteri: Ahmet 200 bin sterlin kira istiyor"));
$t('looks değil: rakamsız', !ec_pm_ai_looks("kira ne zaman geliyor"));
$t('looks değil: yeni müşteri', !ec_pm_ai_looks("yeni müşteri, 3+1 kiralık 800"));

// 2) parse — Anthropic taklidi
$opt = get_option('ec_ai', []);
update_option('ec_ai', array_merge((array) $opt, ['key' => 'sk-test']));
$GLOBALS['pmai_sent'] = null;
$mock = function ($pre, $args, $url) use ($pid, $cid) {
    if (!str_contains($url, 'api.anthropic.com')) return $pre;
    $b = json_decode($args['body'], true);
    $GLOBALS['pmai_sent'] = $b;
    $out = ['items' => [
        ['action' => 'pay', 'prop_id' => $pid, 'charge_id' => $cid, 'kind' => 'rent', 'period' => '2026-11', 'amount' => 400, 'currency' => 'GBP', 'date' => '2026-12-06', 'method' => 'cash', 'category' => null, 'note' => null],
        ['action' => 'expense', 'prop_id' => $pid, 'charge_id' => null, 'kind' => null, 'period' => null, 'amount' => 120, 'currency' => 'GBP', 'date' => '2099-01-01', 'method' => null, 'category' => 'repair', 'note' => 'tesisatçı'],
        ['action' => 'pay', 'prop_id' => 999999, 'charge_id' => null, 'kind' => 'rent', 'period' => null, 'amount' => 10, 'currency' => 'GBP', 'date' => null, 'method' => null, 'category' => null, 'note' => null],
        ['action' => 'pay', 'prop_id' => 1, 'charge_id' => 1, 'kind' => 'rent', 'period' => null, 'amount' => 10, 'currency' => 'GBP', 'date' => null, 'method' => null, 'category' => null, 'note' => null],
    ], 'question' => null];
    return ['headers' => [], 'body' => json_encode(['content' => [['type' => 'text', 'text' => json_encode($out)]], 'stop_reason' => 'end_turn']), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
};
add_filter('pre_http_request', $mock, 99, 3);
$r = ec_pm_ai_parse($agent, "A-5 kasım kirasının 400'ü nakit geldi, tesisatçıya 120 verdim, tel 0533 123 45 67");
$t('parse hata yok', !is_wp_error($r));
$t('parse: başka hesabın/var olmayan mülkü elendi (2 öğe)', is_array($r) && count($r['items']) === 2);
$t('parse: tahakkuk bağlandı', ($r['items'][0]['charge_id'] ?? 0) === $cid);
$t('parse: gelecek tarih bugüne çekildi', ($r['items'][1]['date'] ?? '') === wp_date('Y-m-d'));
$sentUser = $GLOBALS['pmai_sent']['messages'][0]['content'] ?? '';
$t('parse: telefon YZ\'ye gitmedi', !str_contains($sentUser, '0533') && !str_contains($sentUser, '123 45'));
$sys = $GLOBALS['pmai_sent']['system'][0]['text'] ?? '';
$t('parse: bağlamda mülk ve açık tahakkuk', str_contains($sys, (string) $pid . ' | ') && str_contains($sys, $cid . ' | ' . $pid . ' | rent'));
$t('parse: bağlamda başka hesabın mülkü yok', !str_contains($sys, 'Daire 1'));
$t('parse: şema JSON', ($GLOBALS['pmai_sent']['output_config']['format']['type'] ?? '') === 'json_schema');

// 3) özet
$s = ec_pm_ai_summary($agent, $r['items']);
$t('özet: kalan 250', str_contains($s, 'kalan') && str_contains($s, '250'));
$t('özet: gider tamir', str_contains($s, 'tamir'));

// 4) Telegram akışı (taklit)
$GLOBALS['pmai_tg'] = [];
add_filter('pre_http_request', function ($pre, $args, $url) {
    if (!str_contains($url, 'api.telegram.org')) return $pre;
    $GLOBALS['pmai_tg'][] = ['url' => $url, 'body' => is_array($args['body']) ? $args['body'] : json_decode($args['body'], true)];
    return ['headers' => [], 'body' => '{"ok":true,"result":{"message_id":1}}', 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
}, 99, 3);
$chat = 'pmai-test-chat';
$oldchat = $agent['telegram_chat_id'] ?? null;
$wpdb->update(ec_table('agents'), ['telegram_chat_id' => $chat], ['id' => $aid]);
$agent['telegram_chat_id'] = $chat;
$h = ec_pm_ai_tg($chat, $agent, "A-5 kasım kirasının 400'ü nakit geldi");
$t('tg: işlendi', $h === true);
foreach ((array) ($GLOBALS['ec_tg_jobs'] ?? []) as $j) { $j(); }
$GLOBALS['ec_tg_jobs'] = [];
$last = end($GLOBALS['pmai_tg']);
$txt = (string) ($last['body']['text'] ?? '');
$t('tg: öneri gönderildi', str_contains($txt, 'Kaydedilecekler'));
$kb = $last['body']['reply_markup'] ?? [];
if (is_string($kb)) $kb = json_decode($kb, true);
$cb = $kb['inline_keyboard'][0][0]['callback_data'] ?? '';
$t('tg: ✅ düğmesi', str_starts_with($cb, 'pm:ak:'));
$key = substr($cb, 6);
$t('tg: CRM notu yakalanmadı', ec_pm_ai_tg($chat, $agent, 'Müşteri: Ayşe 3+1 kiralık 900') === false);

// 5) callback → kayıt
$expBefore = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . ec_table('pm_expenses') . " WHERE account_id=$aid");
$acks = [];
ec_pm_tg_callback($chat, 'ak:' . $key, function ($m = '') use (&$acks) { $acks[] = $m; }, ['message' => ['message_id' => 1, 'chat' => ['id' => $chat]]]);
$c = $wpdb->get_row("SELECT * FROM " . ec_table('pm_charges') . " WHERE id=$cid", ARRAY_A);
$t('kayıt: tahakkuk ödendi 400', abs((float) $c['paid'] - 400) < 0.01);
$t('kayıt: yöntem nakit', $c['method'] === 'cash');
$expAfter = (int) $wpdb->get_var("SELECT COUNT(*) FROM " . ec_table('pm_expenses') . " WHERE account_id=$aid");
$t('kayıt: gider eklendi', $expAfter === $expBefore + 1);
$t('kayıt: öneri silindi', get_transient('ec_pm_aip_' . $key) === false);
// aynı düğmeye ikinci kez basılınca çift kayıt yok
ec_pm_tg_callback($chat, 'ak:' . $key, function ($m = '') use (&$acks) { $acks[] = $m; }, ['message' => ['message_id' => 1, 'chat' => ['id' => $chat]]]);
$c2 = $wpdb->get_row("SELECT paid FROM " . ec_table('pm_charges') . " WHERE id=$cid", ARRAY_A);
$t('kayıt: ikinci basışta çift kayıt yok', abs((float) $c2['paid'] - 400) < 0.01);
// başka sohbet öneriyi kullanamaz
set_transient('ec_pm_aip_x1', ['agent' => $aid, 'items' => $r['items']], 600);
ec_pm_ai_callback('baska-chat', 'ak', 'x1', function ($m = '') {}, function () {});
$t('güvenlik: başka sohbet kaydedemez', get_transient('ec_pm_aip_x1') !== false);
delete_transient('ec_pm_aip_x1');
// yeni tahakkuk (charge yok) yolu
$n = ec_pm_ai_apply($agent, [['action' => 'pay', 'prop_id' => $pid, 'charge_id' => null, 'kind' => 'aidat', 'period' => '2026-12', 'amount' => 40, 'currency' => 'GBP', 'date' => wp_date('Y-m-d'), 'method' => 'bank', 'category' => 'other', 'note' => '']]);
$nc = $wpdb->get_row("SELECT * FROM " . ec_table('pm_charges') . " WHERE prop_id=$pid AND kind='aidat' AND period='2026-12' ORDER BY id DESC LIMIT 1", ARRAY_A);
$t('yeni tahakkuk: ödendi olarak oluştu', $n === 1 && $nc && abs((float) $nc['paid'] - 40) < 0.01 && $nc['method'] === 'bank');

// temizlik
$wpdb->delete(ec_table('pm_charges'), ['id' => $cid]);
if ($nc) $wpdb->delete(ec_table('pm_charges'), ['id' => $nc['id']]);
$wpdb->query("DELETE FROM " . ec_table('pm_expenses') . " WHERE account_id=$aid AND note LIKE 'Telegram:%'");
$wpdb->update(ec_table('agents'), ['telegram_chat_id' => $oldchat], ['id' => $aid]);
update_option('ec_ai', $opt);
echo "\nSONUÇ: $ok geçti, $bad kaldı\n";
