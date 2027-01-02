<?php
/**
 * Telegram: "11017 nolu ilanın fiyatı 270.000 stg oldu, düzenle" — yazılı ve sesli.
 * YALNIZCA YEREL test sitesinde:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/tg-ilan-no-test.php
 * Telegram, Claude ve Cloudflare taklit edilir; kendi üyelerini oluşturur, sonunda siler.
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info, JSON_UNESCAPED_UNICODE))) . "\n";
};
add_filter('pre_wp_mail', '__return_true');

$tgBackup = get_option('ec_telegram', null);
$cfBackup = get_option('ec_cloudflare', null);
update_option('ec_telegram', ['bot' => 'testbot', 'token' => 'TEST:TOKEN', 'admin_chat' => '999000111', 'secret' => 'x'], false);
update_option('ec_cloudflare', ['account' => 'test', 'token' => 'test'], false);

$GLOBALS['tg_out'] = [];          // botun gönderdiği mesajlar
$GLOBALS['tg_voice_text'] = '';   // Whisper'ın döndüreceği yazı
$GLOBALS['tg_ai_calls'] = 0;

/* ---- Taklit yapay zekâ (yalnızca fiyat/temel alanlar) ---- */
$fake = function (?array $cur, string $src): array {
    $d = $cur ?: ['mode' => null, 'ptype' => null, 'subtype' => null, 'city' => null, 'district' => null, 'price' => null, 'currency' => 'GBP', 'area_m2' => null, 'rooms' => null, 'baths' => null, 'deed_type' => null,
        'furnished' => null, 'vat_paid' => null, 'transformer_paid' => null, 'floor' => null, 'total_floors' => null, 'year_built' => null, 'sea_distance_m' => null, 'payment_plan' => null, 'rent_term' => 0, 'deposit_months' => -1,
        'commission' => '', 'commission_amount' => 0, 'min_nights' => 0, 'zoning_ratio' => 0, 'floor_permit' => 0, 'fee_type' => '', 'fee_amount' => 0, 'features' => [], 'i18n' => [], 'missing' => []];
    $l = mb_strtolower($src);
    if (preg_match('/(\d{1,3}(?:\.\d{3})+|\d+)\s*(bin)?\s*(?:sterlin|£|stg)/u', $l, $m)) {
        $v = (float) str_replace('.', '', $m[1]);
        $d['price'] = !empty($m[2]) ? $v * 1000 : $v;
    }
    if (str_contains($l, 'eşyalı')) {
        $d['furnished'] = true;
    }
    if (!$d['i18n']) {
        foreach (EC_LANGS as $x) {
            $d['i18n'][$x] = ['title' => strtoupper($x) . ' ilan', 'description' => strtoupper($x) . ' açıklama'];
        }
    }
    return $d;
};
add_filter('pre_http_request', function ($pre, $args, $url) use ($fake) {
    $ok = fn($body) => ['headers' => [], 'body' => is_string($body) ? $body : wp_json_encode($body), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => [], 'filename' => null];
    if (str_contains($url, 'api.telegram.org/file/')) {
        if (!empty($args['filename'])) {
            file_put_contents($args['filename'], 'OggS-sahte-ses');
        }
        return $ok('OggS-sahte-ses');
    }
    if (str_contains($url, 'api.telegram.org')) {
        $method = substr($url, strrpos($url, '/') + 1);
        $p = json_decode((string) $args['body'], true) ?: [];
        if ($method === 'getFile') {
            return $ok(['ok' => true, 'result' => ['file_id' => $p['file_id'], 'file_path' => 'voice/test.oga']]);
        }
        if (in_array($method, ['sendMessage', 'sendPhoto', 'editMessageText', 'editMessageCaption', 'editMessageReplyMarkup', 'sendMediaGroup'], true)) {
            $GLOBALS['tg_out'][] = ['m' => $method, 'text' => (string) ($p['text'] ?? $p['caption'] ?? ''), 'kb' => $p['reply_markup'] ?? null];
        }
        return $ok(['ok' => true, 'result' => ['message_id' => wp_rand(10, 99999)]]);
    }
    if (str_contains($url, 'api.anthropic.com')) {
        $b = json_decode($args['body'], true);
        if (($b['output_config']['format']['type'] ?? '') !== 'json_schema') {
            return $pre;
        }
        $GLOBALS['tg_ai_calls']++;
        $u = (string) $b['messages'][0]['content'];
        if (preg_match('/^ORIGINAL MESSAGE:\n(.*)\n\nCURRENT LISTING JSON:\n(.*)\n\nCORRECTION FROM THE AGENT:\n(.*)$/su', $u, $m)) {
            $out = $fake(json_decode($m[2], true), $m[3]);
        } else {
            $out = $fake(null, preg_replace('/^AGENT MESSAGE:\n/', '', $u));
        }
        return $ok(['content' => [['type' => 'text', 'text' => wp_json_encode($out)]], 'stop_reason' => 'end_turn']);
    }
    if (str_contains($url, 'api.cloudflare.com') && str_contains($url, 'whisper')) {
        return $ok(['success' => true, 'result' => ['text' => $GLOBALS['tg_voice_text'], 'transcription_info' => ['duration_after_vad' => 3]]]);
    }
    return $pre;
}, 20, 3);

/* ---- Üyeler ---- */
$made = [];
$mk = function (string $chat) use ($wpdb, &$made) {
    $uid = wp_insert_user(['user_login' => 'tgno' . wp_rand(), 'user_pass' => wp_generate_password(), 'user_email' => 'tgno' . wp_rand() . '@example.com', 'role' => 'subscriber']);
    $wpdb->insert(ec_table('agents'), ['wp_user_id' => $uid, 'kind' => 'ofis', 'name' => 'TG No Test', 'slug' => 'tg-no-' . wp_rand(), 'email' => 'tgno' . wp_rand() . '@example.com', 'email_verified' => 1, 'status' => 'active',
        'telegram_chat_id' => $chat, 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    $a = ['uid' => (int) $uid, 'id' => (int) $wpdb->insert_id, 'chat' => $chat];
    $made[] = $a;
    return $a;
};
$chatA = (string) wp_rand(700000000, 799999999);
$A = $mk($chatA);
$B = $mk((string) wp_rand(800000000, 899999999));
$mkListing = fn(int $agent, float $price) => (int) ec_listing_create(['mode' => 'sale', 'ptype' => 'konut', 'subtype' => 'villa', 'city' => 'girne', 'district' => 'Alsancak', 'price' => $price, 'currency' => 'GBP',
    'deed_type' => 'turk-kocani', 'status' => 'draft', 'i18n' => ['tr' => ['title' => 'Alsancak villa', 'description' => 'Test ilanı']]], $agent, 'panel');
$lid = $mkListing($A['id'], 266000);
$foreign = $mkListing($B['id'], 500000);
$wpdb->update(ec_table('listings'), ['status' => 'published'], ['id' => $lid]);

$mid = 100;
$runJobs = function () {
    $GLOBALS["ec_tg_jobs"] = $GLOBALS["ec_tg_jobs"] ?? [];
    while ($job = array_shift($GLOBALS["ec_tg_jobs"])) {
        $job();
    }
};
$say = function (string $text) use (&$mid, $chatA, $runJobs) {
    $GLOBALS['tg_out'] = [];
    ec_tg_handle_update(['message' => ['message_id' => ++$mid, 'chat' => ['id' => (int) $chatA, 'type' => 'private'], 'from' => ['id' => (int) $chatA], 'text' => $text]]);
    $runJobs();
    return $GLOBALS['tg_out'];
};
$voice = function (string $spoken) use (&$mid, $chatA, $runJobs) {
    $GLOBALS['tg_out'] = [];
    $GLOBALS['tg_voice_text'] = $spoken;
    ec_tg_handle_update(['message' => ['message_id' => ++$mid, 'chat' => ['id' => (int) $chatA, 'type' => 'private'], 'from' => ['id' => (int) $chatA], 'voice' => ['file_id' => 'VOICE' . $mid, 'duration' => 4, 'file_size' => 20000]]]);
    $runJobs();
    return $GLOBALS['tg_out'];
};
$tap = function (string $data, int $msgId = 555) use ($chatA, $runJobs) {
    $GLOBALS['tg_out'] = [];
    ec_tg_handle_update(['callback_query' => ['id' => 'cb' . wp_rand(), 'from' => ['id' => (int) $chatA], 'message' => ['message_id' => $msgId, 'chat' => ['id' => (int) $chatA]], 'data' => $data]]);
    $runJobs();
    return $GLOBALS['tg_out'];
};
// Gönderilen mesajlardan düğme bul (metne göre)
$btn = function (array $out, string $label) {
    foreach (array_reverse($out) as $o) {
        foreach ((array) ($o['kb']['inline_keyboard'] ?? []) as $row) {
            foreach ($row as $b) {
                if (str_contains((string) $b['text'], $label)) {
                    return (string) $b['callback_data'];
                }
            }
        }
    }
    return '';
};
$all = fn(array $out) => implode("\n---\n", array_column($out, 'text'));
$count = fn() => (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('listings') . ' WHERE agent_id = %d', $A['id']));
$session = fn() => $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('tg_drafts') . " WHERE chat_id = %s AND state IN ('collecting','processing','preview','editing') ORDER BY id DESC LIMIT 1", $chatA), ARRAY_A);
$price = fn(int $id) => (float) ec_listing_row($id)['price'];
$clear = function () use ($wpdb, $chatA) {
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('tg_drafts') . " SET state = 'cancelled' WHERE chat_id = %s AND state IN ('collecting','processing','preview','editing')", $chatA));
};

try {
    ec_tg_daily_hello($chatA, ec_agent($A['id'])); // günlük selamı önceden tüket

    /* 1) YAZILI */
    echo "\n— Yazılı: \"#$lid nolu ilanın fiyatı 270.000 stg oldu, düzenle\"\n";
    $n0 = $count();
    $out = $say("$lid nolu ilanın fiyatı 270.000 stg oldu, düzenle");
    $s = $session();
    echo "  Botun cevabı:\n    " . str_replace("\n", "\n    ", mb_substr(wp_strip_all_tags($all($out)), 0, 700)) . "\n";
    $t('yazılı: o ilan düzenlemeye açıldı', $s && (int) $s['listing_id'] === $lid && !empty(ec_tg_j($s['data'])['existing']), $s ? [$s['state'], $s['listing_id']] : 'oturum yok');
    $t('yazılı: öneri gösterildi (eski → yeni)', str_contains($all($out), 'önerilen değişiklik') && str_contains($all($out), '£266.000') && str_contains($all($out), '£270.000'));
    $t('yazılı: onaysız fiyat DEĞİŞMEDİ', $price($lid) === 266000.0, $price($lid));
    $t('yazılı: yeni ilan/taslak açılmadı', $count() === $n0, [$n0, $count()]);
    $ok1 = $btn($out, 'Onayla');
    $t('yazılı: ✅ Onayla ve ❌ Vazgeç düğmeleri var', $ok1 !== '' && $btn($out, 'Vazgeç') !== '');
    $out = $tap($ok1);
    echo "  ✅ Onayla'ya basınca:\n    " . str_replace("\n", "\n    ", mb_substr(wp_strip_all_tags($all($out)), 0, 300)) . "\n";
    $t('yazılı: Onayla → fiyat 270.000', $price($lid) === 270000.0, $price($lid));
    $t('yazılı: "kaydedildi" mesajı + güncel kart', str_contains($all($out), 'kaydedildi') && str_contains($all($out), '£270.000'));
    $out = $tap($ok1);
    $t('aynı Onayla ikinci kez: geçersiz, değişiklik yok', $price($lid) === 270000.0);
    $clear();

    /* 2) SESLİ */
    $wpdb->update(ec_table('listings'), ['price' => 266000], ['id' => $lid]);
    echo "\n— Sesli: \"$lid nolu ilanın fiyatı 275 bin sterlin oldu\"\n";
    $n0 = $count();
    $out = $voice("$lid nolu ilanın fiyatı 275 bin sterlin oldu");
    $s = $session();
    echo "  Botun cevabı:\n    " . str_replace("\n", "\n    ", mb_substr(wp_strip_all_tags($all($out)), 0, 700)) . "\n";
    $t('sesli: "Anladığım" ile yazıya çevrildi', str_contains($all($out), 'Anladığım'));
    $t('sesli: o ilan düzenlemeye açıldı', $s && (int) $s['listing_id'] === $lid && !empty(ec_tg_j($s['data'])['existing']), $s ? [$s['state'], $s['listing_id']] : 'oturum yok');
    $t('sesli: öneri £275.000, fiyat henüz aynı', str_contains($all($out), '£275.000') && $price($lid) === 266000.0, $price($lid));
    $t('sesli: yeni ilan/taslak açılmadı', $count() === $n0);
    $out = $tap($btn($out, 'Vazgeç'));
    $t('sesli: ❌ Vazgeç → fiyat aynı kaldı', $price($lid) === 266000.0 && str_contains($all($out), 'uygulanmadı'));
    $clear();

    /* 2b) İki değişiklik: birinin işaretini kaldır, yalnız diğeri kaydedilsin */
    $out = $say("$lid nolu ilan fiyatı 268.000 sterlin, eşyalı");
    $t('iki değişiklik: iki işaret düğmesi', $btn($out, 'Fiyat') !== '' && $btn($out, 'Eşya') !== '', array_map(fn($o) => $o['kb'], $out));
    $tap($btn($out, 'Eşya'));
    $s2 = ec_tg_j($session()['data']);
    $t('iki değişiklik: işaret kaldırıldı', ($s2['pending_sel'] ?? null) === ['price'], $s2['pending_sel'] ?? null);
    $out = $tap($btn($out, 'Onayla'));
    $r = ec_listing_row($lid);
    $t('iki değişiklik: yalnız fiyat kaydedildi', (float) $r['price'] === 268000.0 && empty($r['furnished']), [$r['price'], $r['furnished']]);
    $clear();

    /* 3) Başkasının ilanı */
    echo "\n— Başkasının ilanı: \"#$foreign nolu ilanın fiyatı 1 sterlin\"\n";
    $out = $say("#$foreign nolu ilanın fiyatı 1 sterlin");
    echo "  Botun cevabı: " . wp_strip_all_tags($all($out)) . "\n";
    $t('başkasının ilanı: reddedildi', str_contains($all($out), 'size ait değil'));
    $t('başkasının ilanı: fiyat aynı', $price($foreign) === 500000.0);
    $t('başkasının ilanı: yeni taslak açılmadı', !$session());
    $clear();

    /* 4) Sesli + olmayan numara */
    $out = $voice('ilan no 987654321 fiyatı 5 sterlin');
    $t('sesli olmayan numara: reddedildi, taslak yok', str_contains($all($out), 'size ait değil') && !$session());
    $clear();

    /* 5) Zaten o ilan açıkken numarayla yazmak */
    ec_tg_edit_start($chatA, ec_agent($A['id']), $lid);
    $runJobs();
    $out = $say("#$lid fiyatı 280.000 sterlin");
    $t('açık düzenlemede aynı numara: öneri geldi, fiyat aynı', str_contains($all($out), '£280.000') && $price($lid) === 268000.0 && (int) $session()['listing_id'] === $lid, $price($lid));
    $out2 = $say('fiyat 281.000 sterlin');
    $out = $tap($btn($out, 'Onayla'));
    $t('eski öneri düğmesi (yeni öneri gelince) geçersiz', $price($lid) === 268000.0, $price($lid));
    $tap($btn($out2, 'Onayla'));
    $t('yeni öneri onaylanınca 281.000', $price($lid) === 281000.0, $price($lid));
    $clear();

    /* 6) Numarasız yeni ilan metni: eskisi gibi yeni taslak */
    $out = $say('Girne Alsancak satılık villa 300.000 sterlin');
    $s = $session();
    $t('numarasız yeni ilan metni: yeni taslak toplanıyor (eski davranış)', $s && $s['state'] === 'collecting' && !$s['listing_id']);
    $clear();

    /* 7) Yarım yeni taslak varken numaralı mesaj */
    $say('Lefkoşa satılık daire');
    $out = $say("#$lid fiyatı 1 sterlin");
    $t('yarım taslak varken: uyarı, ilan değişmedi', str_contains($all($out), 'Yarım kalmış') && $price($lid) === 281000.0, wp_strip_all_tags($all($out)));
    $clear();

    /* 7b) "no" yazılmadan numara, 5 dil (1.69.1) */
    $say('/iptal');
    foreach (["listing $lid, price is now 270,000 pounds", "delete listing $lid", "Inserat $lid, Preis jetzt 270.000 Pfund", "объявление $lid, цена теперь 270 000 фунтов", "الإعلان $lid سعره الآن 270,000 جنيه", "ilan $lid fiyatı 270.000 sterlin", "listing no. $lid", "#$lid"] as $x) {
        $t("numara tanınır: $x", ec_la_ref_id($x) === $lid, ec_la_ref_id($x));
    }
    foreach (["new listing $lid pounds flat in Girne", "listing £$lid", "satılık arsa ilanı $lid m² Girne", "ilan $lid sterlin", "Inserat $lid Euro Wohnung", "объявление $lid фунтов", "listing $lid.500", "listing 999999999 price", "yeni ilan 2+1 daire 85000 stg", "ilanda $lid"] as $x) {
        $t("fiyat/ölçü numara sanılmaz: $x", ec_la_ref_id($x) === ($x === "ilanda $lid" ? $lid : 0), ec_la_ref_id($x));
    }
    $once = $price($lid);
    $out = $say("listing $lid, price is now 272.000 sterlin");
    $t('no\'suz İngilizce mesaj: öneri gelir, onaysız değişmez', str_contains($all($out), '272.000') && $price($lid) === $once, $all($out));

    /* 8) Yayından kaldır / tamamen sil (1.69) */
    $say('/iptal');
    $d1 = $mkListing($A['id'], 90000);
    $wpdb->update(ec_table('listings'), ['status' => 'published'], ['id' => $d1]);
    $st = fn(int $l) => ec_listing_row($l)['status'] ?? 'YOK';
    $out = $say("/duzenle $d1");
    $sil = $btn($out, 'Tamamen sil');
    $t('düzenleme kartında Tamamen sil düğmesi', (bool) $sil && (bool) $btn($out, 'İlanı kaldır'));
    $out = $tap($sil);
    $t('önce onay ister, silmez', str_contains($all($out), 'Geri alınamaz') && $st($d1) === 'published', $all($out));
    $tap($btn($out, 'Vazgeç'));
    $t('Vazgeç: ilan durur', $st($d1) === 'published');
    $calls = $GLOBALS['tg_ai_calls'];
    $out = $say('ilanı yayından kaldır');
    $t('numarasız komut: kaldırma onayı', str_contains($all($out), 'yayından kaldırılsın mı') && $st($d1) === 'published', $all($out));
    $tap($btn($out, 'Evet, kaldır'));
    $t('onayla yayından kalkar', $st($d1) === 'passive', $st($d1));
    $out = $voice("$d1 nolu ilanı tamamen sil");
    $t('sesli komut: silme onayı', str_contains($all($out), 'tamamen silinsin mi') && $st($d1) === 'passive', $all($out));
    $ev = $btn($out, 'Evet, tamamen sil');
    $wpdb->insert(ec_table('stays'), ['ref' => 'TT' . $d1, 'listing_id' => $d1, 'agent_id' => $A['id'], 'status' => 'confirmed', 'check_in' => '2027-01-01', 'check_out' => '2027-01-03', 'token' => md5((string) $d1)]);
    $out = $tap($ev);
    $t('rezervasyonlu ilan silinmez, nedeni yazar', str_contains($all($out), 'rezervasyon') && $st($d1) === 'passive', $all($out));
    $wpdb->delete(ec_table('stays'), ['listing_id' => $d1]);
    $out = $tap($ev);
    $t('onayla tamamen silinir', str_contains($all($out), 'tamamen silindi') && $st($d1) === 'YOK', $all($out));
    $tap($ev);
    $t('eski düğmeye ikinci basış sorun çıkarmaz', $st($lid) !== 'YOK' && $st($foreign) !== 'YOK');
    $say("$foreign nolu ilanı tamamen sil");
    $t('başkasının ilanı için onay çıkmaz', !$btn($GLOBALS['tg_out'], 'Evet') && $st($foreign) !== 'YOK');
    $t('komutlar yapay zekâ harcamaz', $GLOBALS['tg_ai_calls'] === $calls);
} finally {
    foreach ([$lid, $foreign] as $l) {
        $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => $l]);
        $wpdb->delete(ec_table('listings'), ['id' => $l]);
    }
    foreach ($made as $a) {
        foreach ($wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('listings') . ' WHERE agent_id = %d', $a['id'])) as $l) {
            $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => $l]);
            $wpdb->delete(ec_table('listings'), ['id' => $l]);
        }
        $wpdb->delete(ec_table('tg_drafts'), ['chat_id' => $a['chat']]);
        $wpdb->delete(ec_table('agents'), ['id' => $a['id']]);
        require_once ABSPATH . 'wp-admin/includes/user.php';
        wp_delete_user($a['uid']);
        delete_option('ec_tg_selam_' . $a['id']);
    }
    $tgBackup === null ? delete_option('ec_telegram') : update_option('ec_telegram', $tgBackup, false);
    $cfBackup === null ? delete_option('ec_cloudflare') : update_option('ec_cloudflare', $cfBackup, false);
    echo "\n$ok başarılı, $bad başarısız\n";
}
