<?php
// Yerel test: api.anthropic.com taklidi (asistan araç döngüsü)
add_filter('pre_http_request', function ($pre, $args, $url) {
    if (!str_contains($url, 'api.anthropic.com')) return $pre;
    $b = json_decode($args['body'], true);
    file_put_contents(WP_CONTENT_DIR . '/claude.log', json_encode(['tools' => array_column($b['tools'] ?? [], 'name'), 'n' => count($b['messages']), 'sys' => strlen($b['system'][0]['text'] ?? '')]) . "\n", FILE_APPEND);
    $last = end($b['messages']);
    $c = $last['content'];
    $resp = fn($content, $stop) => ['headers' => [], 'body' => json_encode(['content' => $content, 'stop_reason' => $stop]), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
    if (is_array($c) && ($c[0]['type'] ?? '') === 'tool_result') {
        return $resp([['type' => 'text', 'text' => 'Sonuçlar: ' . mb_substr($c[0]['content'], 0, 120) . ' Tüm sonuçlar: ' . home_url('/tr/satilik/')]], 'end_turn');
    }
    $t = is_string($c) ? $c : '';
    if (stripos($t, 'girne') !== false) {
        return $resp([['type' => 'text', 'text' => 'Bakıyorum.'], ['type' => 'tool_use', 'id' => 'tu1', 'name' => 'search_listings', 'input' => ['mode' => 'sale', 'city' => 'girne', 'rooms' => ['2+1'], 'currency' => 'GBP']]], 'tool_use');
    }
    if (stripos($t, 'görmek') !== false || stripos($t, 'view') !== false) {
        return $resp([['type' => 'tool_use', 'id' => 'tu2', 'name' => 'offer_contact_form', 'input' => ['topic' => 'search', 'listing_id' => null, 'summary' => 'Girne 2+1 satılık, 200 bin £ bütçe']]], 'tool_use');
    }
    if (stripos($t, 'masraf') !== false) {
        return $resp([['type' => 'tool_use', 'id' => 'tu3', 'name' => 'buying_costs', 'input' => new stdClass()]], 'tool_use');
    }
    return $resp([['type' => 'text', 'text' => 'Merhaba! Size nasıl yardımcı olabilirim? Tapu Koçanı hakkında bilgi verebilirim.']], 'end_turn');
}, 10, 3);
