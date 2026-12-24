<?php
// YALNIZ YEREL: e2e/12-asistan.js için yapay zekâ (Claude) ve ses tanıma taklidi. yerel-hazirla.php bunu mu-plugins/zz-la-taklit.php olarak bağlar.
$fake = function (string $msg, ?array $cur, string $corr): array {
    $d = $cur ?: ['mode' => null, 'ptype' => null, 'subtype' => null, 'city' => null, 'district' => null, 'price' => null, 'currency' => 'GBP', 'area_m2' => null, 'rooms' => null, 'baths' => null, 'deed_type' => null,
        'furnished' => null, 'vat_paid' => null, 'transformer_paid' => null, 'floor' => null, 'total_floors' => null, 'year_built' => null, 'sea_distance_m' => null, 'payment_plan' => null, 'rent_term' => 0, 'deposit_months' => -1,
        'commission' => '', 'commission_amount' => 0, 'min_nights' => 0, 'zoning_ratio' => 0, 'floor_permit' => 0, 'fee_type' => '', 'fee_amount' => 0, 'features' => [], 'i18n' => [], 'missing' => []];
    $src = $cur ? $corr : $msg;
    $l = mb_strtolower($src);
    if (str_contains($l, 'satılık')) { $d['mode'] = 'sale'; }
    if (str_contains($l, 'kiralık')) { $d['mode'] = 'rent'; }
    if (str_contains($l, 'villa')) { $d['ptype'] = 'konut'; $d['subtype'] = 'villa'; }
    if (str_contains($l, 'daire')) { $d['ptype'] = 'konut'; $d['subtype'] = 'daire'; }
    if (str_contains($l, 'girne')) { $d['city'] = 'girne'; }
    if (str_contains($l, 'alsancak')) { $d['district'] = 'Alsancak'; }
    if (preg_match('/(\d{1,3}(?:\.\d{3})+|\d+)\s*(?:bin)?\s*(?:sterlin|£|stg)/u', $l, $m)) {
        $v = (float) str_replace('.', '', $m[1]);
        $d['price'] = str_contains($m[0], 'bin') ? $v * 1000 : $v;
    }
    if (preg_match('/(\d)\+(\d)/', $l, $m)) { $d['rooms'] = $m[0]; }
    if (preg_match('/(\d+)\s*m2/', $l, $m)) { $d['area_m2'] = (int) $m[1]; }
    if (str_contains($l, 'havuz')) { $d['features'] = array_values(array_unique(array_merge((array) $d['features'], ['ozel_havuz']))); }
    if (str_contains($l, 'otopark')) { $d['features'] = array_values(array_unique(array_merge((array) $d['features'], ['otopark']))); }
    if (str_contains($l, 'lefkoşa') || str_contains($l, 'gönyeli')) { $d['city'] = 'lefkosa'; $d['district'] = 'Gönyeli'; }
    if (str_contains($l, 'koçan')) { $d['deed_type'] = 'turk-kocani'; }
    if (str_contains($l, 'aylık ödeme')) { $d['rent_term'] = 1; }
    if (preg_match('/aidat (\d+)/u', $l, $m)) { $d['fee_type'] = 'amount'; $d['fee_amount'] = (float) $m[1]; }
    if (str_contains($l, 'başlık değiş')) { foreach (EC_LANGS as $x) { $d['i18n'][$x] = ['title' => 'Yeni başlık ' . $x, 'description' => 'Yeni açıklama ' . $x]; } }
    if (!$d['i18n']) {
        foreach (EC_LANGS as $x) {
            $d['i18n'][$x] = ['title' => strtoupper($x) . ' ' . trim(($d['district'] ?? '') . ' ' . ($d['subtype'] ?? 'ilan')), 'description' => strtoupper($x) . ' açıklama: ' . mb_substr($msg, 0, 120)];
        }
    }
    return $d;
};
add_filter('pre_http_request', function ($pre, $args, $url) use ($fake) {
    if (str_contains($url, 'api.anthropic.com')) {
        if ($d = (int) get_option('la_mock_delay')) { sleep(min(5, $d)); }
        $b = json_decode($args['body'], true);
        if (($b['output_config']['format']['type'] ?? '') !== 'json_schema') { return $pre; }
        $u = is_string($b['messages'][0]['content']) ? $b['messages'][0]['content'] : (string) ($b['messages'][0]['content'][0]['text'] ?? '');
        $out = preg_match('/^ORIGINAL MESSAGE:\n(.*)\n\nCURRENT LISTING JSON:\n(.*)\n\nCORRECTION FROM THE AGENT:\n(.*)$/su', $u, $m) ? $fake($m[1], json_decode($m[2], true), $m[3]) : $fake(preg_replace('/^AGENT MESSAGE:\n/', '', $u), null, '');
        return ['headers' => [], 'body' => wp_json_encode(['content' => [['type' => 'text', 'text' => wp_json_encode($out)]], 'stop_reason' => 'end_turn']), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
    }
    if (str_contains($url, 'api.cloudflare.com') && str_contains($url, 'whisper')) {
        $b = json_decode($args['body'], true);
        file_put_contents(WP_CONTENT_DIR . '/whisper.log', strlen((string) base64_decode((string) ($b['audio'] ?? ''))) . ' ' . ($b['language'] ?? '-') . "\n", FILE_APPEND);
        return ['headers' => [], 'body' => wp_json_encode(['success' => true, 'result' => ['text' => get_option('la_mock_voice') ?: 'Lefkoşa Gönyeli kiralık daire 2+1 650 sterlin aylık ödeme', 'transcription_info' => ['duration_after_vad' => 3]]]), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
    }
    if (str_contains($url, 'api.cloudflare.com')) { return new WP_Error('yerel', 'Yerelde Cloudflare çağrısı kapalı'); } // gerçek hesaba asla gitmesin
    return $pre;
}, 20, 3);
