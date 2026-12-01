<?php
/* wp eval-file tests/selam-test.php — Telegram karşılama: uzun tanışma bir kez, günlük kısa selam, /hitap */
$log = [];
add_filter('pre_http_request', function ($pre, $args, $url) use (&$log) {
    if (strpos($url, 'api.telegram.org') === false) return $pre;
    $log[] = [basename(parse_url($url, PHP_URL_PATH)), json_decode($args['body'], true) ?: []];
    return ['response' => ['code' => 200], 'body' => json_encode(['ok' => true, 'result' => ['message_id' => 1]]), 'headers' => [], 'cookies' => []];
}, 10, 3);
global $wpdb;
$ok = 0; $hata = 0;
$k = function ($ad, $c) use (&$ok, &$hata) { $c ? $ok++ : $hata++; echo ($c ? 'TAMAM ' : 'HATA  ') . $ad . "\n"; };
$texts = function () use (&$log) { return array_map(fn($l) => $l[1]['text'] ?? '', array_filter($log, fn($l) => $l[0] === 'sendMessage')); };
$chat = '9990002';
$agent = $wpdb->get_row('SELECT * FROM ' . ec_table('agents') . ' ORDER BY id LIMIT 1', ARRAY_A);
$eski = $agent['telegram_chat_id'];
$id = (int) $agent['id'];
delete_option("ec_tg_selam_$id"); delete_option("ec_tg_hitap_$id");
$wpdb->update(ec_table('agents'), ['telegram_chat_id' => $chat], ['id' => $id]);
$msg = fn($t) => ec_tg_handle_update(['message' => ['chat' => ['id' => $chat, 'type' => 'private'], 'from' => ['id' => $chat], 'text' => $t]]);

$log = []; $msg('/bilgi');
$t = $texts();
$k('günün ilk mesajında kısa selam', count($t) === 2 && preg_match('/(Günaydın|Merhaba|İyi akşamlar|İyi geceler)/u', $t[0]) && strpos($t[0], 'asistanınızım') === false);
$log = []; $msg('/bilgi');
$k('aynı gün ikinci mesajda selam yok', count($texts()) === 1);
$log = []; $msg('/yardim');
$k('/yardim uzun tanışma mesajını tekrar etmiyor', strpos(implode(' ', $texts()), 'asistanınızım') === false);
$log = []; $msg('/hitap Aylin Hanım');
$k('/hitap kaydedildi', get_option("ec_tg_hitap_$id") === 'Aylin Hanım');
delete_option("ec_tg_selam_$id");
$log = []; $msg('/bilgi');
$k('ertesi gün selam hitapla', strpos($texts()[0] ?? '', 'Aylin Hanım') !== false);
// Bağlanma: uzun tanışma bir kez, aynı gün kısa selam yok
$code = 'SLM' . wp_rand(100000, 999999);
$wpdb->update(ec_table('agents'), ['telegram_chat_id' => null, 'telegram_link_code' => $code, 'telegram_link_expires' => gmdate('Y-m-d H:i:s', time() + 600)], ['id' => $id]);
delete_option("ec_tg_selam_$id");
$log = []; $msg('/start ' . $code);
$all = implode("\n", $texts());
$k('bağlanınca uzun tanışma mesajı', strpos($all, 'asistanınızım') !== false && strpos($all, 'Aylin Hanım') !== false);
$log = []; $msg('/bilgi');
$k('bağlandığı gün ayrıca kısa selam yok', count($texts()) === 1);
delete_option("ec_tg_selam_$id"); delete_option("ec_tg_hitap_$id");
$wpdb->update(ec_table('agents'), ['telegram_chat_id' => $eski], ['id' => $id]);
echo "\n$ok tamam, $hata hata\n";
