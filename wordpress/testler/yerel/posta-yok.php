<?php
// Yerel: e-posta gönderilmez, mail.log'a yazılır. Telegram / bildirim / yapay zekâ dışarı çıkmaz.
add_filter('pre_wp_mail', function ($n, $a) {
    file_put_contents(WP_CONTENT_DIR . '/mail.log', '=== ' . gmdate('c') . "\nTO: " . (is_array($a['to']) ? implode(',', $a['to']) : $a['to']) . "\nSUBJ: {$a['subject']}\n\n{$a['message']}\n", FILE_APPEND);
    return true;
}, 1, 2);
add_filter('show_admin_bar', '__return_false');
add_filter('pre_http_request', function ($p, $a, $u) {
    if ($p !== false) { return $p; }
    if (str_contains($u, 'api.telegram.org')) {
        file_put_contents(WP_CONTENT_DIR . '/tg.log', $u . ' ' . (is_string($a['body'] ?? '') ? $a['body'] : wp_json_encode($a['body'])) . "\n", FILE_APPEND);
        return ['headers' => [], 'body' => '{"ok":true,"result":{"message_id":1}}', 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
    }
    if (preg_match('~fcm\.googleapis|push\.(services\.mozilla|apple)|notify\.windows~', $u)) {
        file_put_contents(WP_CONTENT_DIR . '/push.log', $u . ' ' . strlen((string) $a['body']) . "\n", FILE_APPEND);
        return ['headers' => [], 'body' => '', 'response' => ['code' => 201, 'message' => 'Created'], 'cookies' => []];
    }
    return $p;
}, 5, 3);
