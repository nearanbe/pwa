<?php
/**
 * İlan Asistanı testi (eklenti 1.41.0). YALNIZCA YEREL test sitesinde çalıştırın:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/ilan-asistani-test.php
 * Yapay zekâ (Claude) ve ses tanıma (Cloudflare) taklit edilir. Kendi geçici üyelerini oluşturur, sonunda siler.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info, JSON_UNESCAPED_UNICODE))) . "\n";
};
add_filter('pre_wp_mail', '__return_true');
$GLOBALS['ec_la_sync_jobs'] = 1;     // yapay zekâ işini hemen çalıştır
$GLOBALS['ec_la_test_upload'] = 1;   // is_uploaded_file yerine kopyala

/* ---- Taklit: Claude ilan çıkarma ---- */
$GLOBALS['la_ai_calls'] = 0;
$GLOBALS['la_mock'] = 'ok';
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
        $b = json_decode($args['body'], true);
        if (($b['output_config']['format']['type'] ?? '') !== 'json_schema') {
            return $pre;
        }
        $GLOBALS['la_ai_calls']++;
        if ($GLOBALS['la_mock'] === 'fail') {
            return ['headers' => [], 'body' => '{"error":{"message":"overloaded"}}', 'response' => ['code' => 529, 'message' => 'x'], 'cookies' => []];
        }
        $u = (string) $b['messages'][0]['content'];
        if (preg_match('/^ORIGINAL MESSAGE:\n(.*)\n\nCURRENT LISTING JSON:\n(.*)\n\nCORRECTION FROM THE AGENT:\n(.*)$/su', $u, $m)) {
            $out = $fake($m[1], json_decode($m[2], true), $m[3]);
        } else {
            $out = $fake(preg_replace('/^AGENT MESSAGE:\n/', '', $u), null, '');
        }
        return ['headers' => [], 'body' => wp_json_encode(['content' => [['type' => 'text', 'text' => wp_json_encode($out)]], 'stop_reason' => 'end_turn']), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
    }
    if (str_contains($url, 'api.cloudflare.com') && str_contains($url, 'whisper')) {
        $b = json_decode($args['body'], true);
        $GLOBALS['la_whisper_lang'] = $b['language'] ?? null;
        return ['headers' => [], 'body' => wp_json_encode(['success' => true, 'result' => ['text' => 'Girne satılık daire 150.000 sterlin', 'transcription_info' => ['duration_after_vad' => 3]]]), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => []];
    }
    return $pre;
}, 20, 3); // claude-taklit.php (10) sonrasında: ilan çıkarma isteklerini biz yanıtlarız
$cfBackup = get_option('ec_cloudflare', null);
update_option('ec_cloudflare', ['account' => 'test', 'token' => 'test'], false);

/* ---- Yardımcılar ---- */
$mkUser = function (string $kind) use ($wpdb) {
    $uid = wp_insert_user(['user_login' => 'latest' . wp_rand(), 'user_pass' => wp_generate_password(), 'user_email' => 'la' . wp_rand() . '@example.com', 'role' => 'subscriber']);
    $wpdb->insert(ec_table('agents'), ['wp_user_id' => $uid, 'kind' => $kind, 'name' => 'LA Test ' . $kind, 'slug' => 'la-test-' . wp_rand(), 'email' => 'la' . wp_rand() . '@example.com', 'email_verified' => 1, 'status' => 'active', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    return ['uid' => (int) $uid, 'id' => (int) $wpdb->insert_id];
};
$call = function (string $m, string $p, array $body = [], array $files = [], string $raw = '') {
    $r = new WP_REST_Request($m, '/emlak/v1/me/assistant' . $p);
    $r->set_query_params(['lang' => $GLOBALS['la_lang'] ?? 'tr']);
    if ($body) {
        $r->set_header('content-type', 'application/json');
        $r->set_body(wp_json_encode($body));
    }
    if ($files) {
        $r->set_file_params($files);
    }
    if ($raw !== '') {
        $r->set_body($raw);
    }
    $res = rest_do_request($r);
    return ['code' => $res->get_status(), 'd' => $res->get_data()];
};
$img = function (int $w, int $h): string {
    $f = wp_tempnam('la') . '.jpg';
    $im = imagecreatetruecolor($w, $h);
    imagefill($im, 0, 0, imagecolorallocate($im, wp_rand(0, 255), 120, 200));
    imagejpeg($im, $f, 80);
    return $f;
};
$upload = fn(string $f, string $name = 'a.jpg') => ['photo' => ['name' => $name, 'type' => 'image/jpeg', 'tmp_name' => $f, 'error' => UPLOAD_ERR_OK, 'size' => filesize($f)]];
$lastLog = fn(array $s) => (string) (end($s['log'])['t'] ?? '');
$logHas = fn(array $s, string $needle) => (bool) array_filter($s['log'], fn($l) => str_contains((string) $l['t'], $needle));
$tmpDir = fn(int $aid) => wp_upload_dir()['basedir'] . '/ec-asistan/' . $aid;

$made = [];
$codes = array_flip((array) get_option('ec_pkg_codes', []));
try {
    /* 1) Giriş yapmadan */
    wp_set_current_user(0);
    $r = $call('GET', '');
    $t('giriş yoksa 401', $r['code'] === 401, $r['code']);

    $A = $mkUser('ofis');
    $made[] = $A;
    wp_set_current_user($A['uid']);

    /* 2) Boş oturum */
    $r = $call('GET', '');
    $t('ilk durum: oturum yok + karşılama', $r['code'] === 200 && $r['d']['state'] === 'none' && str_contains($r['d']['hello'], 'İlan Asistanı'), $r);
    $r = $call('POST', '/message', ['text' => '   ']);
    $t('boş mesaj 400', $r['code'] === 400);
    $r = $call('POST', '/message', ['text' => str_repeat('a', EC_LA_TEXT_MAX + 1)]);
    $t('çok uzun mesaj 400', $r['code'] === 400);

    /* 3) Fotoğraf (ilan yokken geçici) */
    $r = $call('POST', '/photo', [], $upload($img(1200, 800)));
    $t('fotoğraf geçici klasöre alındı', $r['code'] === 200 && count($r['d']['tmp']) === 1 && $r['d']['state'] === 'collecting', $r);
    $tmpUrl = $r['d']['tmp'][0]['url'] ?? '';
    $t('geçici fotoğraf adresi rastgele adlı', (bool) preg_match('~/ec-asistan/' . $A['id'] . '/[a-z0-9]{20}\.jpg$~', $tmpUrl), $tmpUrl);
    $r = $call('POST', '/photo', [], $upload($img(2000, 1000), 'pano.jpg'));
    $t('360° (2:1) fotoğraf tanındı', $r['code'] === 200 && !empty($r['d']['tmp'][1]['pano']), $r['d']['tmp'] ?? $r);
    $txt = wp_tempnam('la');
    file_put_contents($txt, 'bu bir resim değil');
    $r = $call('POST', '/photo', [], ['photo' => ['name' => 'x.jpg', 'type' => 'image/jpeg', 'tmp_name' => $txt, 'error' => 0, 'size' => 20]]);
    $t('resim olmayan dosya reddedildi (415)', $r['code'] === 415, $r);
    $r = $call('POST', '/photo', [], $upload($img(800, 600)));
    $r = $call('POST', '/photo-action', ['act' => 'deltmp', 'i' => 2]);
    $t('geçici fotoğraf silindi', count($r['d']['tmp']) === 2, $r['d']['tmp']);
    $t('geçici klasörde 2 dosya kaldı', count(glob($tmpDir($A['id']) . '/*.jpg')) === 2);

    /* 4) İlk hazırlama — paket yok, tapu eksik */
    $calls0 = $GLOBALS['la_ai_calls'];
    $r = $call('POST', '/message', ['text' => 'Girne Alsancak satılık 3+1 villa 285.000 sterlin, havuzlu, 180 m2']);
    $s = $r['d'];
    $t('hazırlandı: önizleme durumu', $r['code'] === 200 && $s['state'] === 'preview', $s['state'] ?? $r);
    $t('yapay zekâ 1 kez çağrıldı', $GLOBALS['la_ai_calls'] === $calls0 + 1);
    $card = $s['card'];
    $lid = (int) ($card['id'] ?? 0);
    $row = ec_listing_row($lid);
    $t('taslak ilan oluştu (kaynak asistan)', $row && $row['status'] === 'draft' && $row['source'] === 'asistan' && (int) $row['agent_id'] === $A['id'], $row);
    $t('fiyat, oda, m², bölge doğru', $row && (float) $row['price'] === 285000.0 && $row['rooms'] === '3+1' && (int) $row['area_m2'] === 180 && $row['district'] === 'Alsancak', $row);
    $t('5 dil yazıldı', (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('listing_i18n') . ' WHERE listing_id = %d', $lid)) === 5);
    $t('geçici fotoğraflar ilana taşındı (1 foto + 1 360°)', count($card['photos']) === 1 && $card['panos'] === 1, $card);
    $t('geçici dosyalar silindi', !glob($tmpDir($A['id']) . '/*.jpg') && $s['tmp'] === []);
    $t('kartta tapu eksik görünüyor', in_array('tapu türü', $card['missing'], true), $card['missing']);
    $t('aidat sorusu açık', $s['fee_ask'] === true);
    $t('sohbet: anladığım ilan + onay sorusu', $logHas($s, 'Anladığım ilan') && $logHas($s, 'Onaylıyor musunuz'));
    $t('bekleme satırı (⏳) temizlendi', !array_filter($s['log'], fn($l) => ($l['k'] ?? '') === 'wait'));

    $r = $call('POST', '/publish');
    $t('tapu yokken yayın: zorunlu bilgi istendi', $r['code'] === 200 && str_contains($lastLog($r['d']), 'tapu türü') && ec_listing_row($lid)['status'] === 'draft', $lastLog($r['d']));
    $t('durum düzenleme', $r['d']['state'] === 'editing');

    /* 5) Düzeltme */
    $r = $call('POST', '/message', ['text' => 'tapu Türk koçanı']);
    $t('düzeltme: tapu kaydedildi', $r['code'] === 200 && ec_listing_row($lid)['deed_type'] === 'turk-kocani' && $r['d']['state'] === 'preview', $r['d']['state'] ?? $r);
    $t('düzeltmede fiyat korunuyor', (float) ec_listing_row($lid)['price'] === 285000.0);
    $t('düzeltme sonrası aidat sorusu kapandı (yazarak geçti)', $r['d']['fee_ask'] === false);
    $r = $call('POST', '/fee', ['v' => 'none']);
    $t('aidat yok kaydedildi', ec_listing_row($lid)['fee_type'] === 'none' && $logHas($r['d'], 'Aidat yok'));
    $r = $call('POST', '/fee', ['v' => 'included']);
    $t('satılıkta "kiraya dahil" reddedildi', $r['code'] === 400);

    /* 6) Fotoğraf: ilan varken doğrudan ilana */
    $r = $call('POST', '/photo', [], $upload($img(1000, 700)));
    $t('ilan varken fotoğraf doğrudan eklendi', count($r['d']['card']['photos']) === 2 && $r['d']['tmp'] === []);
    $p2 = $r['d']['card']['photos'][1]['id'];
    $r = $call('POST', '/photo-action', ['act' => 'cover', 'pid' => $p2]);
    $t('kapak değişti', $r['d']['card']['photos'][0]['id'] === $p2);
    $r = $call('POST', '/photo-action', ['act' => 'del', 'pid' => $p2]);
    $t('fotoğraf silindi', count($r['d']['card']['photos']) === 1);
    $r = $call('POST', '/photo-action', ['act' => 'del', 'pid' => 999999]);
    $t('başka fotoğraf silinemez (404)', $r['code'] === 404);

    /* 7) Paketsiz yayın */
    $kurBackup = get_option('ec_kurucu', []);
    update_option('ec_kurucu', array_fill_keys(range(900001, 900100), ec_now()), false); // kurucu kontenjanı dolu
    $lanBackup = get_option('ec_lansman_firma', []);
    update_option('ec_lansman_firma', array_fill_keys(range(900101, 900200), ec_now()), false); // firma lansmanı dolu
    $r = $call('POST', '/publish');
    $t('paketsiz: ödeme mesajı, ilan taslak', str_contains($lastLog($r['d']), '💳') && ec_listing_row($lid)['status'] === 'draft', $lastLog($r['d']));
    $t('paketsiz: oturum açık kaldı', in_array($r['d']['state'], ['preview', 'editing'], true));

    /* 8) Paketle yayın — "yayınla" yazarak */
    ec_subscription_grant($A['id'], ['package_id' => $codes['standart']]);
    $calls0 = $GLOBALS['la_ai_calls'];
    $r = $call('POST', '/message', ['text' => 'Yayınla!']);
    $st = ec_listing_row($lid)['status'];
    $t('"yayınla" yazınca yayına gitti', in_array($st, ['published', 'pending'], true), $st);
    $t('"yayınla" yapay zekâ harcamadı', $GLOBALS['la_ai_calls'] === $calls0);
    $t('yayın sonrası oturum kapandı', $r['d']['state'] === 'none' && ($logHas($r['d'], 'yayında') || $logHas($r['d'], 'onaya')), $r['d']);
    update_option('ec_kurucu', $kurBackup, false);
    update_option('ec_lansman_firma', $lanBackup, false);

    /* 9) Vazgeç: taslak ve fotoğraflar silinir */
    $call('POST', '/photo', [], $upload($img(900, 600)));
    $r = $call('POST', '/message', ['text' => 'Girne satılık daire 120.000 sterlin 2+1']);
    $lid2 = (int) $r['d']['card']['id'];
    $t('ikinci taslak hazır', $lid2 > 0 && $lid2 !== $lid);
    $photoPaths = $wpdb->get_col($wpdb->prepare('SELECT path FROM ' . ec_table('photos') . ' WHERE listing_id = %d', $lid2));
    $r = $call('POST', '/cancel');
    $t('vazgeç: taslak ilan silindi', !ec_listing_row($lid2) && $r['d']['state'] === 'none');
    $t('vazgeç: fotoğraf dosyaları silindi', $photoPaths && !file_exists(ec_photo_base()['dir'] . '/' . $photoPaths[0] . '-l.webp'));
    $t('vazgeç: yayındaki ilana dokunulmadı', (bool) ec_listing_row($lid));

    /* 10) Eksik bilgi → sonra tamamlanır */
    $r = $call('POST', '/message', ['text' => 'merhaba']);
    $t('eksik bilgi: ilan oluşmadı, sorular soruldu', $r['d']['state'] === 'editing' && !$r['d']['card'] && str_contains($lastLog($r['d']), 'bulamadım'), $lastLog($r['d']));
    $r = $call('POST', '/message', ['text' => 'Girne satılık villa 300 bin sterlin koçan']);
    $t('eksikler yazılınca ilan oluştu', $r['d']['state'] === 'preview' && !empty($r['d']['card']['id']) && (float) ec_listing_row($r['d']['card']['id'])['price'] === 300000.0, $r['d']['state']);
    $lid3 = (int) $r['d']['card']['id'];

    /* 11) Açık taslak varken var olan ilana geçilemez */
    $r = $call('POST', '/edit', ['id' => $lid]);
    $t('yarım taslak varken düzenleme 409', $r['code'] === 409);
    $call('POST', '/cancel');

    /* 12) Yapay zekâ hatası */
    $GLOBALS['la_mock'] = 'fail';
    $r = $call('POST', '/message', ['text' => 'Girne satılık daire 99.000 sterlin']);
    $t('yapay zekâ hatası: mesaj kayıtlı, toplama durumu', $r['d']['state'] === 'collecting' && str_contains($lastLog($r['d']), 'hazırlayamadım'), [$r['d']['state'], $lastLog($r['d'])]);
    $t('hata yöneticiye kaydedildi', (bool) get_option('ec_la_last_error'));
    $GLOBALS['la_mock'] = 'ok';
    $r = $call('POST', '/message', ['text' => '2+1']);
    $t('tekrar deneyince önceki mesajla birlikte hazırlandı', $r['d']['state'] === 'preview' && (float) ec_listing_row($r['d']['card']['id'])['price'] === 99000.0 && ec_listing_row($r['d']['card']['id'])['rooms'] === '2+1');
    $call('POST', '/cancel');

    /* 13) Var olan ilan: öneri, seçerek kaydetme */
    $r = $call('POST', '/edit', ['id' => $lid]);
    $t('düzenleme açıldı', $r['code'] === 200 && $r['d']['existing'] === true && $r['d']['card']['id'] === $lid && str_contains($lastLog($r['d']), '#' . $lid));
    $r = $call('POST', '/message', ['text' => 'fiyat 270.000 sterlin, aidat 40']);
    $keys = array_column($r['d']['pending'], 'k');
    $t('öneri listesi: fiyat + aidat', in_array('price', $keys, true) && in_array('fee_type', $keys, true) && in_array('fee_amount', $keys, true), $r['d']['pending']);
    $t('öneride başlık/açıklama yok (değişmedi)', !in_array('i18n', $keys, true));
    $t('öneri kaydedilmeden ilan değişmedi', (float) ec_listing_row($lid)['price'] === 285000.0);
    $pr = array_values(array_filter($r['d']['pending'], fn($c) => $c['k'] === 'price'))[0] ?? [];
    $t('öneride eski → yeni değer okunur', ($pr['old'] ?? '') === '£285.000' && ($pr['new'] ?? '') === '£270.000', $pr);
    $r = $call('POST', '/apply', ['keys' => ['price']]);
    $t('yalnız seçilen alan kaydedildi', (float) ec_listing_row($lid)['price'] === 270000.0 && ec_listing_row($lid)['fee_type'] === 'none' && $r['d']['pending'] === []);
    $r = $call('POST', '/message', ['text' => 'başlık değiştir']);
    $t('başlık önerisi', in_array('i18n', array_column($r['d']['pending'], 'k'), true));
    $r = $call('POST', '/apply', ['keys' => []]);
    $t('hiçbiri seçilmezse öneri atıldı', $r['d']['pending'] === [] && str_contains($lastLog($r['d']), 'değişmedi'));
    $r = $call('POST', '/message', ['text' => 'bir şey yok']);
    $t('değişiklik yoksa söylüyor', $r['d']['pending'] === [] && str_contains($lastLog($r['d']), 'bulamadım'));
    $r = $call('POST', '/apply', ['keys' => ['price']]);
    $t('öneri yokken kaydet 409', $r['code'] === 409);

    /* 14) Durum işlemleri */
    $before = ec_listing_row($lid)['status'];
    $r = $call('POST', '/status', ['act' => 'sold']);
    $t('satıldı işaretlendi', $before === 'published' ? ec_listing_row($lid)['status'] === 'sold' : $r['code'] === 400, [$before, ec_listing_row($lid)['status']]);
    $r = $call('POST', '/status', ['act' => 'repub']);
    $t('yeniden yayına alındı', in_array(ec_listing_row($lid)['status'], ['published', 'pending'], true), ec_listing_row($lid)['status']);
    $r = $call('POST', '/status', ['act' => 'passive']);
    $t('yayından kaldırıldı', ec_listing_row($lid)['status'] === 'passive');
    $r = $call('POST', '/status', ['act' => 'sil']);
    $t('bilinmeyen işlem 400', $r['code'] === 400);
    $r = $call('POST', '/done');
    $t('düzenleme bitti', $r['d']['state'] === 'none');

    /* 15) Başkasının ilanı */
    $B = $mkUser('ofis');
    $made[] = $B;
    $foreign = ec_listing_create(['mode' => 'sale', 'ptype' => 'konut', 'subtype' => 'daire', 'city' => 'girne', 'price' => 1, 'currency' => 'GBP', 'status' => 'draft', 'i18n' => ['tr' => ['title' => 'Başkası', 'description' => 'x']]], $B['id'], 'panel');
    $r = $call('POST', '/edit', ['id' => $foreign]);
    $t('başkasının ilanı düzenlenemez (404)', $r['code'] === 404);
    $r = $call('GET', '/listings');
    $ids = array_column($r['d'], 'id');
    $t('ilan seçici yalnız kendi ilanları', in_array($lid, $ids, true) && !in_array($foreign, $ids, true), $ids);
    $r = $call('GET', '/listings?q=%23' . $lid);
    $r2 = (new WP_REST_Request('GET', '/emlak/v1/me/assistant/listings'));
    $r2->set_query_params(['q' => '#' . $lid, 'lang' => 'tr']);
    $ids = array_column(rest_do_request($r2)->get_data(), 'id');
    $t('ilan no ile arama', $ids === [$lid], $ids);
    wp_set_current_user($B['uid']);
    $r = $call('GET', '');
    $t('B üyesi A\'nın sohbetini görmez', $r['d']['state'] === 'none' && !$logHas($r['d'], 'İlanınız'));
    wp_set_current_user($A['uid']);

    /* 15b) Mesajda ilan numarası: o ilanı düzenlemeye açar, yeni taslak açmaz */
    $refs = ['#11017' => 11017, '11017 nolu ilan' => 11017, "11017'nolu" => 11017, '11017 numaralı ilanın' => 11017, 'ilan no 11017' => 11017, 'İlan no: 11017' => 11017,
        'Listing #11017' => 11017, 'listing no 11017' => 11017, 'Inserat Nr. 11017' => 11017, 'объявление № 11017' => 11017, 'إعلان رقم 11017' => 11017,
        'Girne satılık daire 270.000 sterlin' => 0, 'ilan 270000 sterlin' => 0, '3+1 180 m2 havuzlu' => 0, 'fiyat 270000 oldu' => 0, 'aidat 40' => 0];
    $wrong = [];
    foreach ($refs as $txt => $want) {
        if (ec_la_ref_id($txt) !== $want) {
            $wrong[$txt] = ec_la_ref_id($txt);
        }
    }
    $t('ilan numarası tanıma (16 örnek)', !$wrong, $wrong);
    $cnt = fn() => (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('listings') . ' WHERE agent_id = %d', $A['id']));
    $n0 = $cnt();
    $p0 = (float) ec_listing_row($lid)['price'];
    $r = $call('POST', '/message', ['text' => '#' . $lid . ' nolu ilanın fiyatı 265.000 stg oldu, düzenle']);
    $t('numaralı mesaj: o ilan düzenlemeye açıldı', $r['code'] === 200 && $r['d']['existing'] === true && ($r['d']['card']['id'] ?? 0) === $lid, [$r['code'], $r['d']['state'] ?? '', $r['d']['card']['id'] ?? null]);
    $pr = array_values(array_filter((array) ($r['d']['pending'] ?? []), fn($c) => $c['k'] === 'price'))[0] ?? [];
    $t('numaralı mesaj: fiyat önerisi geldi', ($pr['new'] ?? '') === '£265.000', $r['d']['pending'] ?? null);
    $t('numaralı mesaj: onaysız fiyat değişmedi', (float) ec_listing_row($lid)['price'] === $p0);
    $t('numaralı mesaj: yeni taslak açılmadı', $cnt() === $n0, [$n0, $cnt()]);
    $t('numaralı mesaj: kullanıcı mesajı sohbette', $logHas($r['d'], '265.000 stg'));
    $r = $call('POST', '/apply', ['keys' => ['price']]);
    $t('numaralı mesaj: onaylayınca fiyat 265.000', (float) ec_listing_row($lid)['price'] === 265000.0);
    $r = $call('POST', '/message', ['text' => '#' . $foreign . ' fiyatı 5 sterlin']);
    $t('başkasının ilan numarası: reddedildi', $r['code'] === 404 && str_contains((string) ($r['d']['message'] ?? ''), '#' . $foreign), $r);
    $t('başkasının ilanına dokunulmadı', (float) ec_listing_row($foreign)['price'] === 1.0);
    $r = $call('GET', '');
    $t('reddedince açık düzenleme yerinde kaldı', ($r['d']['card']['id'] ?? 0) === $lid);
    $r = $call('POST', '/message', ['text' => 'ilan no 987654321 fiyat 1 sterlin']);
    $t('olmayan ilan numarası: 404', $r['code'] === 404);
    $call('POST', '/done');
    $call('POST', '/message', ['text' => 'Lefkoşa satılık daire']);
    $r = $call('POST', '/message', ['text' => '#' . $lid . ' fiyatı 260.000 sterlin']);
    $t('yarım yeni taslak varken numaralı mesaj: 409, taslak korunur', $r['code'] === 409 && (float) ec_listing_row($lid)['price'] === 265000.0, $r['code']);
    $call('POST', '/cancel');

    /* 16) Takılmış iş ve meşgul */
    $call('POST', '/message', ['text' => 'Girne satılık daire 111.000 sterlin']);
    $d = ec_la_session(ec_agent($A['id']));
    $dd = ec_tg_j($d['data']);
    $dd['job_prev'] = 'preview';
    $dd['job_at'] = time();
    ec_tg_draft_save((int) $d['id'], ['state' => 'processing', 'data' => $dd]);
    $r = $call('POST', '/message', ['text' => 'fiyat 112.000 sterlin']);
    $t('iş sürerken mesaj 409', $r['code'] === 409);
    $r = $call('POST', '/cancel');
    $t('iş sürerken vazgeç 409', $r['code'] === 409);
    // iş sürerken yüklenen fotoğraf korunur
    $dd['job_at'] = time() - EC_LA_JOB_TIMEOUT - 5;
    ec_tg_draft_save((int) $d['id'], ['data' => $dd]);
    $r = $call('GET', '');
    $t('takılan iş zaman aşımında önceki duruma döndü', $r['d']['state'] === 'preview' && str_contains($lastLog($r['d']), 'uzun sürdü'), [$r['d']['state'], $lastLog($r['d'])]);
    $call('POST', '/cancel');

    /* 17) Hazırlama sürerken gelen fotoğraf kaybolmaz */
    $d = ec_la_session_open(ec_agent($A['id']), 'tr');
    ec_tg_draft_save((int) $d['id'], ['texts' => ['Girne satılık villa 400.000 sterlin koçan']]);
    $GLOBALS['ec_la_sync_jobs'] = 0;
    ec_la_start_job(ec_tg_draft_get((int) $d['id']), ['type' => 'prepare'], 'tr', 'bekle');
    $GLOBALS['ec_tg_jobs'] = []; // ertelenen işi biz çalıştıracağız
    $r = $call('POST', '/photo', [], $upload($img(800, 600)));
    $t('iş sürerken fotoğraf geçiciye alındı', $r['code'] === 200 && count($r['d']['tmp']) === 1 && $r['d']['state'] === 'processing', $r['d']['state'] ?? $r);
    ec_la_run_job((int) $d['id'], ['type' => 'prepare']);
    $GLOBALS['ec_la_sync_jobs'] = 1;
    $r = $call('GET', '');
    $t('iş bitince fotoğraf ilana taşındı', $r['d']['state'] === 'preview' && count($r['d']['card']['photos']) === 1 && $r['d']['tmp'] === [], [$r['d']['state'], $r['d']['card']['photos'] ?? null, $r['d']['tmp']]);
    $call('POST', '/cancel');

    /* 18) Günlük sınır */
    set_transient('ec_la_ai_' . $A['id'] . '_' . wp_date('Ymd'), EC_LA_AI_DAY, DAY_IN_SECONDS);
    $r = $call('POST', '/message', ['text' => 'Girne satılık daire 1 sterlin']);
    $t('günlük yapay zekâ sınırı 429', $r['code'] === 429);
    $t('sınır dolunca boş oturum açılmadı', !ec_la_session(ec_agent($A['id'])));
    delete_transient('ec_la_ai_' . $A['id'] . '_' . wp_date('Ymd'));

    /* 19) Ses */
    $audio = str_repeat("\x1a\x45\xdf\xa3", 400);
    $af = wp_tempnam('la');
    file_put_contents($af, $audio);
    $r = $call('POST', '/voice', [], ['audio' => ['name' => 'k.webm', 'type' => 'audio/webm', 'tmp_name' => $af, 'error' => 0, 'size' => strlen($audio)]]);
    $t('ses yazıya çevrildi', $r['code'] === 200 && $r['d']['text'] === 'Girne satılık daire 150.000 sterlin', $r);
    $t('ses dili kendiliğinden algılanır (dil zorlanmaz)', array_key_exists('la_whisper_lang', $GLOBALS) && $GLOBALS['la_whisper_lang'] === null);
    $t('sesli arama dili hâlâ zorlanıyor', ec_voice_transcribe($audio, 'ru') && $GLOBALS['la_whisper_lang'] === 'ru');
    $r = $call('POST', '/voice', [], [], 'kısa');
    $t('çok kısa ses 400', $r['code'] === 400);
    $r = $call('GET', '');
    $t('ses oturum açmaz', $r['d']['state'] === 'none');

    /* 20) Diller */
    $GLOBALS['la_lang'] = 'ru';
    $r = $call('GET', '');
    $t('Rusça karşılama', str_contains($r['d']['hello'], 'помощник'));
    $r = $call('POST', '/message', ['text' => 'merhaba']);
    $t('Rusça eksik bilgi mesajı', str_contains($lastLog($r['d']), 'Не нашёл') && str_contains($lastLog($r['d']), 'город'), $lastLog($r['d']));
    $call('POST', '/cancel');
    $GLOBALS['la_lang'] = 'ar';
    $r = $call('POST', '/edit', ['id' => $lid]);
    $r = $call('POST', '/message', ['text' => 'fiyat 260.000 sterlin']);
    $t('Arapça öneri etiketi', ($r['d']['pending'][0]['label'] ?? '') === 'السعر', $r['d']['pending'] ?? $r);
    $call('POST', '/done');
    $GLOBALS['la_lang'] = 'tr';

    /* 21) Telegram taslaklarıyla karışmaz */
    $t('oturumlar web: önekli', !$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('tg_drafts') . " WHERE agent_id = %d AND chat_id NOT LIKE 'web:%%'", $A['id'])));

    /* 22) Askıya alınmış üye */
    $C = $mkUser('ofis');
    $made[] = $C;
    $wpdb->update(ec_table('agents'), ['status' => 'suspended'], ['id' => $C['id']]);
    wp_set_current_user($C['uid']);
    $r = $call('GET', '');
    $t('askıdaki üye 401', $r['code'] === 401);
} catch (Throwable $e) {
    $t('istisna: ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine(), false);
} finally {
    foreach ($made as $m) {
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('listings') . ' WHERE agent_id = %d', $m['id'])) as $l) {
            foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('photos') . ' WHERE listing_id = %d', $l)) as $pid) {
                ec_photo_delete((int) $l, (int) $pid);
            }
            foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('panos') . ' WHERE listing_id = %d', $l)) as $pid) {
                ec_pano_delete((int) $l, (int) $pid);
            }
            $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => $l]);
            $wpdb->delete(ec_table('listings'), ['id' => $l]);
        }
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('subscriptions') . ' WHERE agent_id = %d', $m['id'])) as $sid) {
            $wpdb->delete(ec_table('usage'), ['subscription_id' => $sid]);
        }
        $wpdb->delete(ec_table('subscriptions'), ['agent_id' => $m['id']]);
        $wpdb->delete(ec_table('tg_drafts'), ['agent_id' => $m['id']]);
        $wpdb->delete(ec_table('agents'), ['id' => $m['id']]);
        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user($m['uid']);
        @array_map('unlink', (array) glob(wp_upload_dir()['basedir'] . '/ec-asistan/' . $m['id'] . '/*'));
        @rmdir(wp_upload_dir()['basedir'] . '/ec-asistan/' . $m['id']);
    }
    $cfBackup === null ? delete_option('ec_cloudflare') : update_option('ec_cloudflare', $cfBackup, false);
    echo "SON HATA: ", get_option("ec_la_last_error"), "\n"; delete_option("ec_la_last_error");
    delete_transient('ec_la_err_note');
}
echo "\n$ok başarılı, $bad başarısız\n";
