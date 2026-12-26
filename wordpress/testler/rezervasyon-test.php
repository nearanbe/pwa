<?php
/**
 * Günlük kiralık doğrudan rezervasyon testi (eklenti 1.49). YALNIZCA YEREL test sitesinde:
 *   bash /home/user/adatest/w eval-file /home/user/pwa/wordpress/testler/rezervasyon-test.php
 * Geçici üye, ilan ve talepler oluşturur; sonunda siler. E-posta ve Telegram gönderilmez (yakalanır).
 */
global $wpdb;
$ok = 0;
$bad = 0;
$t = function (string $name, bool $cond, $info = '') use (&$ok, &$bad) {
    $cond ? $ok++ : $bad++;
    echo ($cond ? '✔ ' : '✘ ') . $name . ($cond || $info === '' ? '' : '  → ' . (is_string($info) ? $info : wp_json_encode($info, JSON_UNESCAPED_UNICODE))) . "\n";
};
$mails = [];
add_filter('pre_wp_mail', function ($null, $a) use (&$mails) {
    $mails[] = $a;
    return true;
}, 10, 2);
$tg = [];
add_filter('pre_http_request', function ($pre, $args, $url) use (&$tg) {
    if (str_contains($url, 'api.telegram.org')) {
        $tg[] = $args['body'] ?? '';
        return ['response' => ['code' => 200], 'body' => '{"ok":true,"result":{}}', 'headers' => [], 'cookies' => []];
    }
    return $pre;
}, 10, 3);
add_filter('pre_transient_ec_rl_stay_' . substr(ec_ip_hash(), 0, 16), fn() => 0); // testte hız sınırı yok
add_filter('ec_turnstile_keys', fn() => ['site' => '', 'secret' => '']);
$tgOpt = get_option('ec_telegram');
$made = [];
$lids = [];
$wpdb->insert(ec_table('agents'), ['kind' => 'ofis', 'name' => 'Rez Test Ofis', 'slug' => 'rez-test-' . wp_rand(1000, 9999), 'email' => 'rez' . wp_rand() . '@ornek-test.net', 'status' => 'active', 'email_verified' => 1, 'telegram_chat_id' => '990011', 'phone' => '+90 533 111 22 33', 'created_at' => ec_now(), 'updated_at' => ec_now()]);
$aid = (int) $wpdb->insert_id;
$made[] = $aid;
$agent = ec_agent($aid);
$mk = function (array $x = []) use ($aid, &$lids) {
    $id = ec_listing_create(array_merge(['mode' => 'daily', 'ptype' => 'konut', 'subtype' => 'villa', 'city' => 'girne', 'price' => 100, 'currency' => 'GBP', 'rooms' => '3+1', 'min_nights' => 3, 'status' => 'published',
        'i18n' => ['tr' => ['title' => 'Rez test villa ' . wp_rand(), 'description' => 'Rezervasyon testi']]], $x), $aid, 'panel');
    if (is_int($id)) {
        $lids[] = $id;
        global $wpdb;
        $wpdb->update(ec_table('listings'), ['status' => 'published', 'published_at' => ec_now()], ['id' => $id]);
    }
    return is_int($id) ? $id : 0;
};
$d = fn(int $days) => wp_date("Y-m-d", time() + $days * DAY_IN_SECONDS);

try {
    $lid = $mk();
    $t('günlük ilan oluştu', $lid > 0);
    $row = ec_listing_row($lid);
    $t('ayar yokken rezervasyona kapalı', ec_stay_bookable($row) === null);
    $e = ec_stay_cfg_save($row, ['enabled' => 1, 'deposit_pct' => 30, 'pay_info' => '']);
    $t('kapora var, ödeme bilgisi yok → hata', is_wp_error($e) && isset($e->get_error_data()['fields']['pay_info']));
    $cfg = ec_stay_cfg_save($row, ['enabled' => 1, 'deposit_pct' => 30, 'pay_info' => "Hesap sahibi: Test\nIBAN: TR00 TEST", 'cleaning_fee' => 40, 'weekly_pct' => 10, 'max_guests' => 4, 'policy' => 'moderate',
        'seasons' => [['from' => '2026-07-01', 'to' => '2026-08-31', 'price' => 150, 'min' => 5], ['from' => '20.12', 'to' => '05.01', 'price' => 130]], 'checkin_time' => '16:00', 'rules' => 'Sigara içilmez']);
    $t('ayar kaydedildi', !is_wp_error($cfg) && $cfg['enabled'] === 1, is_wp_error($cfg) ? $cfg->get_error_message() : '');
    $t('takvim birimi kendiliğinden açıldı', !empty($cfg['unit_id']));
    $t('sezonlar temizlendi (2)', count($cfg['seasons']) === 2 && $cfg['seasons'][1]['from'] === '12-20', $cfg['seasons']);
    $row = ec_listing_row($lid);
    $t('artık rezervasyona açık', ec_stay_bookable($row) !== null);

    // Fiyat
    $q = ec_stay_quote($row, $d(10), $d(12), 2);
    $t('min gece altı → min_nights', $q['error'] === 'min_nights' && $q['min_nights'] === 3, $q);
    $q = ec_stay_quote($row, $d(10), $d(13), 6);
    $t('kişi sınırı → guests', $q['error'] === 'guests');
    $q = ec_stay_quote($row, $d(-2), $d(2), 2);
    $t('geçmiş tarih → past', $q['error'] === 'past');
    $q = ec_stay_quote($row, '2027-03-10', '2027-03-13', 2);
    $t('3 gece: 300 + 40 temizlik = 340, kapora 102', $q['ok'] && $q['total'] == 340 && $q['deposit'] == 102, $q);
    $q = ec_stay_quote($row, '2027-03-10', '2027-03-17', 2);
    $t('7 gece haftalık %10: 700−70+40 = 670', $q['ok'] && $q['discount'] == 70 && $q['total'] == 670, $q);
    $q = ec_stay_quote($row, '2027-07-10', '2027-07-13', 2);
    $t('yaz sezonunda min 5 gece', $q['error'] === 'min_nights' && $q['min_nights'] === 5);
    $q = ec_stay_quote($row, '2027-06-29', '2027-07-04', 2);
    $t('sezon geçişi: 2×100 + 3×150 + 40 = 690', $q['ok'] && $q['total'] == 690, $q);
    $q = ec_stay_quote($row, '2027-12-30', '2028-01-02', 2);
    $t('yılbaşı sezonu (yıl aşan): 3×130+40 = 430', $q['ok'] && $q['total'] == 430, $q);

    // Talep
    $in = $d(20);
    $out = $d(24);
    $e = ec_stay_create($lid, ['in' => $in, 'out' => $out, 'guests' => 2, 'name' => 'A', 'email' => 'x', 'phone' => '1', 'lang' => 'ru']);
    $t('eksik bilgi → alan hataları', is_wp_error($e) && count($e->get_error_data()['fields']) >= 3);
    $mails = [];
    $tg = [];
    $s = ec_stay_create($lid, ['in' => $in, 'out' => $out, 'guests' => 2, 'name' => 'Ivan Petrov', 'email' => 'ivan@misafir-test.net', 'phone' => '+7 900 123 45 67', 'consent' => 1, 'lang' => 'ru', 'message' => 'Приедем поздно']);
    $t('talep oluştu (pending)', is_array($s) && $s['status'] === 'pending' && str_starts_with($s['ref'], 'AC'), is_wp_error($s) ? $s->get_error_message() : '');
    $t('misafire Rusça "alındı" e-postası', (bool) array_filter($mails, fn($m) => $m['to'] === 'ivan@misafir-test.net' && str_contains($m['subject'], 'Заявка')));
    $t('ev sahibine e-posta (onay bağlantılı)', (bool) array_filter($mails, fn($m) => str_contains((string) $m['to'], '@ornek-test.net') && str_contains($m['message'], 'ec_stay_do=')));
    $t('ev sahibine Telegram kartı (Onayla/Reddet)', (bool) array_filter($tg, fn($b) => str_contains(wp_json_encode($b), 'sy:ap:' . $s['id'])));
    $t('komisyon %0', (float) $s['commission'] === 0.0);
    $dup = ec_stay_create($lid, ['in' => $in, 'out' => $out, 'guests' => 2, 'name' => 'Ivan Petrov', 'email' => 'ivan@misafir-test.net', 'phone' => '+7 900 123 45 67', 'consent' => 1, 'lang' => 'ru']);
    $t('aynı talep ikinci kez → çift engeli', is_wp_error($dup) && $dup->get_error_code() === 'ec_dup');
    $t('bekleyen talep takvimi kapatmaz', ec_stay_quote(ec_listing_row($lid), $in, $out, 2)['ok']);

    // E-posta bağlantısı imzası
    $t('yanlış imza reddedilir', !hash_equals(ec_stay_owner_sig($s, 'ap'), 'yanlis'));

    // Telegram'dan onay
    $tg = [];
    $mails = [];
    ec_stay_tg_callback('990011', 'ap:' . $s['id'], fn($x = '') => null, []);
    $s = ec_stay_row((int) $s['id']);
    $t('Telegram ✅ → approved (kapora bekleniyor)', $s['status'] === 'approved' && $s['booking_id'], $s['status']);
    $bk = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('bookings') . ' WHERE id = %d', $s['booking_id']), ARRAY_A);
    $t('takvime kayıt düştü (kaynak adacasa, misafir dili)', $bk && $bk['source'] === 'adacasa' && $bk['guest_lang'] === 'ru' && $bk['check_in'] === $in);
    $t('misafire kapora + IBAN e-postası', (bool) array_filter($mails, fn($m) => $m['to'] === 'ivan@misafir-test.net' && str_contains($m['message'], 'TR00 TEST') && str_contains($m['message'], $s['ref'])));
    $t('artık bu tarihler dolu', ec_stay_quote(ec_listing_row($lid), $d(22), $d(26), 2)['error'] === 'busy');
    $unit = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('units') . ' WHERE id = %d', $s['unit_id']), ARRAY_A);
    $t('iCal dışa aktarmaya girecek kayıt var', (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('bookings') . ' WHERE unit_id = %d AND check_out >= %s', $unit['id'], ec_stay_today())) >= 1);
    $t('ilan sayfası dolu günleri görür', (bool) array_filter(ec_listing_busy($lid), fn($b) => $b[0] === $in));

    // Arama süzgeci
    $res = ec_listing_search(['mode' => 'daily', 'din' => $d(21), 'dout' => $d(25), 'ids' => [$lid]], 'tr');
    $t('dolu tarihte aramada çıkmaz', $res['total'] === 0);
    $res = ec_listing_search(['mode' => 'daily', 'din' => $d(40), 'dout' => $d(44), 'ids' => [$lid]], 'tr');
    $t('boş tarihte aramada çıkar', $res['total'] === 1);
    $res = ec_listing_search(['mode' => 'daily', 'din' => $d(40), 'dout' => $d(42), 'ids' => [$lid]], 'tr');
    $t('min geceden kısa aramada çıkmaz', $res['total'] === 0);
    $res = ec_listing_search(['mode' => 'daily', 'guests' => 6, 'ids' => [$lid]], 'tr');
    $t('6 kişi aramasında (max 4) çıkmaz', $res['total'] === 0);
    $res = ec_listing_search(['mode' => 'daily', 'book' => 1, 'ids' => [$lid]], 'tr');
    $t('"online rezervasyon" süzgecinde çıkar', $res['total'] === 1);

    // Misafir "ödedim" → ev sahibi bilgilendirilir; ev sahibi "ödendi" → confirmed
    $tg = [];
    $req = new WP_REST_Request('POST', '/' . EC_NS . '/stays/' . $s['id'] . '/guest');
    $req->set_header('content-type', 'application/json');
    $req->set_body(wp_json_encode(['t' => 'yanlis', 'action' => 'paid']));
    $t('yanlış jetonla misafir işlemi 404', rest_do_request($req)->get_status() === 404);
    $req->set_body(wp_json_encode(['t' => $s['token'], 'action' => 'paid']));
    $resp = rest_do_request($req);
    $t('misafir "kaporayı gönderdim" → 200', $resp->get_status() === 200, $resp->get_data());
    $t('ev sahibine "kapora gönderildi" Telegram', (bool) array_filter($tg, fn($b) => str_contains(wp_json_encode($b), 'sy:pd:' . $s['id'])));
    $mails = [];
    ec_stay_tg_callback('990011', 'pd:' . $s['id'], fn($x = '') => null, []);
    $s = ec_stay_row((int) $s['id']);
    $t('Telegram 💷 → confirmed, ödenen = kapora', $s['status'] === 'confirmed' && (float) $s['paid'] === (float) $s['deposit']);
    $t('misafire "kesinleşti" e-postası', (bool) array_filter($mails, fn($m) => $m['to'] === 'ivan@misafir-test.net' && str_contains($m['subject'], 'подтверждено')));

    // İade kuralları
    $tmp = $s;
    $tmp['check_in'] = $d(10);
    $t('orta kural, 10 gün kala: tam iade', ec_stay_refund_amount($tmp, 'guest') === (float) $s['paid']);
    $tmp['check_in'] = $d(3);
    $t('orta kural, 3 gün kala: %50', ec_stay_refund_amount($tmp, 'guest') === round((float) $s['paid'] / 2, 2));
    $tmp['policy'] = 'strict';
    $tmp['check_in'] = $d(20);
    $t('katı kural, 20 gün kala: %50', ec_stay_refund_amount($tmp, 'guest') === round((float) $s['paid'] / 2, 2));
    $t('ev sahibi iptalinde tamamı', ec_stay_refund_amount($tmp, 'owner') === (float) $s['paid']);

    // Misafir iptali → tarih açılır
    $mails = [];
    $req->set_body(wp_json_encode(['t' => $s['token'], 'action' => 'cancel']));
    $resp = rest_do_request($req);
    $s = ec_stay_row((int) $s['id']);
    $t('misafir iptali → cancelled, iade tam (20 gün kala)', $s['status'] === 'cancelled' && (float) $s['refund'] === (float) $s['paid'], [$resp->get_data(), $s['refund']]);
    $t('takvim kaydı silindi', !$wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('bookings') . ' WHERE id = %d', (int) $bk['id'])));
    $t('tarihler yeniden açık', ec_stay_quote(ec_listing_row($lid), $in, $out, 2)['ok']);

    // Çakışma: iCal'den gelen kayıt varken onay
    $s2 = ec_stay_create($lid, ['in' => $d(50), 'out' => $d(54), 'guests' => 2, 'name' => 'Anna Schmidt', 'email' => 'anna@misafir-test.net', 'phone' => '+49 151 000000', 'consent' => 1, 'lang' => 'de']);
    $wpdb->insert(ec_table('bookings'), ['unit_id' => $cfg['unit_id'], 'check_in' => $d(52), 'check_out' => $d(56), 'source' => 'airbnb', 'ext_uid' => 'test:1', 'created_at' => ec_now()]);
    $e = ec_stay_approve($s2);
    $t('Airbnb ile çakışan talep onaylanmaz (409)', is_wp_error($e) && $e->get_error_code() === 'ec_conflict');
    $e = ec_stay_approve($s2, true);
    $t('"yine de onayla" çalışır', is_array($e) && $e['status'] === 'approved');
    // Ret
    $s3 = ec_stay_create($lid, ['in' => $d(70), 'out' => $d(74), 'guests' => 1, 'name' => 'Ali Veli', 'email' => 'ali@misafir-test.net', 'phone' => '0533 000 00 00', 'consent' => 1, 'lang' => 'tr']);
    $mails = [];
    $r3 = ec_stay_reject($s3, 'O hafta tadilat var');
    $t('ret → rejected + misafire not', $r3['status'] === 'rejected' && (bool) array_filter($mails, fn($m) => str_contains($m['message'], 'tadilat')));

    // Saatlik işler: süre dolan talep düşer, biten konaklama tamamlanır, yorum daveti
    $s4 = ec_stay_create($lid, ['in' => $d(80), 'out' => $d(84), 'guests' => 1, 'name' => 'Eski Talep', 'email' => 'eski@misafir-test.net', 'phone' => '0533 111 11 11', 'consent' => 1, 'lang' => 'en']);
    $wpdb->update(ec_table('stays'), ['created_at' => gmdate('Y-m-d H:i:s', time() - 50 * HOUR_IN_SECONDS)], ['id' => $s4['id']]);
    $wpdb->insert(ec_table('stays'), ['ref' => 'ACTST' . wp_rand(10, 99), 'listing_id' => $lid, 'unit_id' => $cfg['unit_id'], 'agent_id' => $aid, 'check_in' => $d(-5), 'check_out' => $d(-2), 'nights' => 3, 'guests' => 2,
        'guest_name' => 'Maria Muster', 'guest_email' => 'maria@misafir-test.net', 'lang' => 'de', 'currency' => 'GBP', 'total' => 340, 'deposit' => 102, 'paid' => 102, 'status' => 'confirmed', 'token' => wp_generate_password(32, false), 'created_at' => ec_now(), 'updated_at' => ec_now()]);
    $past = (int) $wpdb->insert_id;
    $mails = [];
    $n = ec_stays_tick();
    $t('48 saati geçen talep düştü', ec_stay_row((int) $s4['id'])['status'] === 'expired', $n);
    $t('biten konaklama tamamlandı', ec_stay_row($past)['status'] === 'completed');
    if ((int) wp_date('G') >= 10) {
        $t('yorum daveti gönderildi (Almanca)', (bool) array_filter($mails, fn($m) => $m['to'] === 'maria@misafir-test.net' && str_contains($m['subject'], 'Aufenthalt')));
    }
    // Yorum
    $ps = ec_stay_row($past);
    $e = ec_stay_review_create($ps, 0, 'x');
    $t('puansız yorum reddedilir', is_wp_error($e));
    $rv = ec_stay_review_create($ps, 5, 'Wunderbar, sehr sauber!');
    $t('yorum alındı (bekliyor)', is_array($rv) && $rv['id'] > 0);
    $t('ikinci yorum engellenir', is_wp_error(ec_stay_review_create($ps, 4, 'tekrar')));
    $t('onaysız yorum ilanda görünmez', ec_stay_reviews_listing($lid)['count'] === 0);
    ec_stay_review_decide((int) $rv['id'], 'approved');
    $rl = ec_stay_reviews_listing($lid);
    $t('onaylı yorum ilanda (Maria M.)', $rl['count'] === 1 && $rl['avg'] == 5.0 && $rl['items'][0]['name'] === 'Maria M.', $rl);
    $e = ec_stay_review_create(ec_stay_row((int) $s2['id']), 5, 'erken');
    $t('konaklama bitmeden yorum yazılamaz', is_wp_error($e));

    // Yetki: başka üyenin Telegram'ı onaylayamaz
    $s5 = ec_stay_create($lid, ['in' => $d(90), 'out' => $d(94), 'guests' => 1, 'name' => 'Yetki Test', 'email' => 'yetki@misafir-test.net', 'phone' => '0533 222 22 22', 'consent' => 1, 'lang' => 'en']);
    ec_stay_tg_callback('123456789', 'ap:' . $s5['id'], fn($x = '') => null, []);
    $t('yabancı Telegram onaylayamaz', ec_stay_row((int) $s5['id'])['status'] === 'pending');
    // Panel verisi
    $ds = ec_stay_dataset($agent);
    $t('panel verisi: ilan + talepler', count($ds['listings']) >= 1 && count($ds['stays']) >= 5 && $ds['listings'][0]['bookable']);
    $t('panelde iCal dışa aktarma adresi', str_contains($ds['listings'][0]['ical_out'], 'ec_ical='));
    // Kapalı sistem
    update_option('ec_stay', ['enabled' => 0] + (array) get_option('ec_stay', []));
    $t('sistem kapalıyken rezervasyon kapalı', ec_stay_bookable(ec_listing_row($lid)) === null);
    delete_option('ec_stay');
} catch (Throwable $e) {
    $t('istisna yok', false, $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
}

// Temizlik
foreach ($lids as $l) {
    $u = $wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('units') . ' WHERE listing_id = %d', $l));
    foreach ($u as $uid) {
        $wpdb->delete(ec_table('bookings'), ['unit_id' => $uid]);
        $wpdb->delete(ec_table('units'), ['id' => $uid]);
    }
    $sids = $wpdb->get_col($wpdb->prepare('SELECT id FROM ' . ec_table('stays') . ' WHERE listing_id = %d', $l));
    $wpdb->delete(ec_table('stay_reviews'), ['listing_id' => $l]);
    $wpdb->delete(ec_table('stays'), ['listing_id' => $l]);
    $wpdb->delete(ec_table('stay_cfg'), ['listing_id' => $l]);
    if (function_exists('ec_listing_delete')) {
        ec_listing_delete($l);
    }
    $wpdb->delete(ec_table('listings'), ['id' => $l]);
    $wpdb->delete(ec_table('listing_i18n'), ['listing_id' => $l]);
}
foreach ($made as $a) {
    $wpdb->delete(ec_table('agents'), ['id' => $a]);
}
echo "\n$ok başarılı, $bad hatalı\n";
