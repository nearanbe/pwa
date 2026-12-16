<?php
/**
 * Günlük kiralık doğrudan rezervasyon (1.49).
 *
 * Akış: misafir ilan sayfasında tarih + kişi seçer → toplam fiyatı görür → "rezervasyon talebi" gönderir (ödeme alınmaz)
 * → ev sahibine Telegram kartı (✅ Onayla / ❌ Reddet) + e-posta (imzalı onay bağlantısı) + anlık bildirim
 * → onaylanınca tarihler takvimde kapanır (bookings, kaynak 'adacasa'; iCal dışa aktarma ile Airbnb/Booking'e de gider)
 * → kapora oranı > 0 ise misafire ev sahibinin ödeme bilgisi (havale) ve son ödeme zamanı gider; ev sahibi "Ödendi" deyince kesinleşir
 * → girişten 1 gün önce misafire giriş bilgisi, çıkıştan sonra doğrulanmış yorum bağlantısı (yorumlar yönetici onayıyla yayında).
 *
 * Tablolar: stay_cfg (ilan başına ayar), stays (talepler), stay_reviews (doğrulanmış konaklama yorumları).
 * Para AdaCasa'dan geçmez: kapora doğrudan ev sahibine ödenir. Komisyon bugün %0 (ayar ec_stay[commission_pct] ve
 * 'ec_stay_commission_pct' filtresi ileride açmak için hazır; tutar her talepte saklanır). Online ödeme için pay_method alanı ayrıldı.
 * Misafir sayfası, e-postalar ve 5 dil metinleri: stays-guest.php.
 */

if (!defined('ABSPATH')) {
    exit;
}

const EC_STAY_POLICIES = ['flexible', 'moderate', 'strict'];
const EC_STAY_OPEN = ['pending', 'approved', 'confirmed'];

/** Genel ayarlar (Emlak → Ayarlar'dan değil, seçenekten; ileride komisyon burada açılır) */
function ec_stay_settings(): array
{
    return array_merge([
        'enabled' => 1,          // tüm sistem açık/kapalı
        'commission_pct' => 0,   // şimdilik komisyonsuz
        'remind_hours' => 12,    // yanıtlanmayan talep için ev sahibine hatırlatma
        'expire_hours' => 48,    // yanıtlanmayan talep bu süre sonra düşer (tarih hiç kapanmamıştı)
        'max_nights' => 90,
        'max_ahead_days' => 540,
    ], (array) get_option('ec_stay', []));
}

function ec_stay_today(): string
{
    return wp_date('Y-m-d');
}

function ec_stay_date_ok($d): bool
{
    return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
}

function ec_stay_nights(string $in, string $out): int
{
    return (int) round((strtotime($out . ' 12:00:00 UTC') - strtotime($in . ' 12:00:00 UTC')) / DAY_IN_SECONDS);
}

function ec_stay_fmt_date(string $d, string $lang = 'tr'): string
{
    return wp_date($lang === 'en' ? 'j M Y' : 'd.m.Y', strtotime($d . ' 12:00:00'));
}

function ec_stay_money(float $v, string $cur): string
{
    $sym = ['GBP' => '£', 'EUR' => '€', 'USD' => '$', 'TRY' => '₺'][$cur] ?? ($cur . ' ');
    return $sym . number_format($v, abs($v - round($v)) < 0.005 ? 0 : 2, ',', '.');
}

/* ================= İlan ayarı ================= */

function ec_stay_cfg_defaults(): array
{
    return ['enabled' => 0, 'unit_id' => null, 'max_guests' => null, 'cleaning_fee' => null, 'weekly_pct' => null, 'monthly_pct' => null, 'seasons' => [],
        'deposit_pct' => 30, 'pay_hours' => 48, 'pay_info' => '', 'policy' => 'moderate', 'checkin_time' => '15:00', 'checkout_time' => '11:00', 'rules' => ''];
}

function ec_stay_cfg(int $listing_id): array
{
    global $wpdb;
    $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('stay_cfg') . ' WHERE listing_id = %d', $listing_id), ARRAY_A);
    $d = ec_stay_cfg_defaults();
    if (!$r) {
        return $d + ['listing_id' => $listing_id, 'saved' => false];
    }
    $seasons = json_decode((string) $r['seasons'], true);
    return [
        'listing_id' => $listing_id, 'saved' => true,
        'enabled' => (int) $r['enabled'], 'unit_id' => $r['unit_id'] ? (int) $r['unit_id'] : null,
        'max_guests' => $r['max_guests'] ? (int) $r['max_guests'] : null,
        'cleaning_fee' => $r['cleaning_fee'] !== null ? (float) $r['cleaning_fee'] : null,
        'weekly_pct' => $r['weekly_pct'] ? (int) $r['weekly_pct'] : null, 'monthly_pct' => $r['monthly_pct'] ? (int) $r['monthly_pct'] : null,
        'seasons' => is_array($seasons) ? $seasons : [],
        'deposit_pct' => (int) $r['deposit_pct'], 'pay_hours' => (int) $r['pay_hours'], 'pay_info' => (string) $r['pay_info'],
        'policy' => in_array($r['policy'], EC_STAY_POLICIES, true) ? $r['policy'] : 'moderate',
        'checkin_time' => (string) ($r['checkin_time'] ?: '15:00'), 'checkout_time' => (string) ($r['checkout_time'] ?: '11:00'), 'rules' => (string) $r['rules'],
    ];
}

/** Sezon satırlarını temizle: [{from:'MM-DD', to:'MM-DD', price, min}] (her yıl tekrarlanır) */
function ec_stay_seasons_clean($in): array
{
    $out = [];
    foreach (array_slice(is_array($in) ? $in : [], 0, 12) as $s) {
        $md = function ($v) {
            $v = (string) $v;
            if (preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $v, $m) || preg_match('/^(\d{2})-(\d{2})$/', $v, $m)) {
                return checkdate((int) $m[1], (int) $m[2], 2024) ? $m[1] . '-' . $m[2] : null;
            }
            if (preg_match('/^(\d{1,2})[.\/](\d{1,2})$/', $v, $m)) { // 15.06
                return checkdate((int) $m[2], (int) $m[1], 2024) ? sprintf('%02d-%02d', $m[2], $m[1]) : null;
            }
            return null;
        };
        $f = $md($s['from'] ?? '');
        $t = $md($s['to'] ?? '');
        $p = round((float) str_replace(',', '.', (string) ($s['price'] ?? 0)), 2);
        if (!$f || !$t || $p <= 0) {
            continue;
        }
        $min = (int) ($s['min'] ?? 0);
        $out[] = ['from' => $f, 'to' => $t, 'price' => $p, 'min' => $min > 0 && $min <= 60 ? $min : null];
    }
    return $out;
}

/** Bu ilanın takvim birimi (units); yoksa ve $create ise oluşturur */
function ec_stay_unit(array $row, bool $create = false): ?array
{
    global $wpdb;
    $U = ec_table('units');
    $cfg = ec_stay_cfg((int) $row['id']);
    // 1.49.2: ilan Mülk Yönetimi'ndeki bir mülke bağlıysa o mülkün takvimi kullanılır (tek takvim)
    $pmu = (int) $wpdb->get_var($wpdb->prepare('SELECT unit_id FROM ' . ec_table('pm_props') . ' WHERE listing_id = %d AND unit_id IS NOT NULL AND unit_id > 0 ORDER BY id LIMIT 1', $row['id']));
    $u = $pmu ? $wpdb->get_row($wpdb->prepare("SELECT * FROM $U WHERE id = %d", $pmu), ARRAY_A) : null;
    if (!$u && $cfg['unit_id']) {
        $u = $wpdb->get_row($wpdb->prepare("SELECT * FROM $U WHERE id = %d", $cfg['unit_id']), ARRAY_A);
    }
    if (!$u) {
        $u = $wpdb->get_row($wpdb->prepare("SELECT * FROM $U WHERE listing_id = %d ORDER BY id LIMIT 1", $row['id']), ARRAY_A);
    }
    if (!$u && $create) {
        $title = ec_listings_present([$row], 'tr')[0]['title'] ?? ('#' . $row['id']);
        $wpdb->insert($U, ['agent_id' => (int) $row['agent_id'], 'listing_id' => (int) $row['id'], 'name' => mb_substr('#' . $row['id'] . ' ' . $title, 0, 120), 'token' => wp_generate_password(24, false), 'created_at' => ec_now()]);
        $u = $wpdb->get_row($wpdb->prepare("SELECT * FROM $U WHERE id = %d", $wpdb->insert_id), ARRAY_A);
    }
    return $u ?: null;
}

/**
 * 1.49.2: Mülk Yönetimi mülkü bir günlük kiralık ilana bağlanınca AdaBook ile aynı takvimi kullansın.
 * AdaBook daha önce kendi birimini açtıysa o birimdeki rezervasyonlar mülkün birimine taşınır, boş kalan birim silinir.
 */
function ec_stay_relink(int $listing_id, int $unit_id): void
{
    global $wpdb;
    if ($listing_id <= 0 || $unit_id <= 0) {
        return;
    }
    $U = ec_table('units');
    $wpdb->update($U, ['listing_id' => $listing_id], ['id' => $unit_id]);
    $cfg = ec_stay_cfg($listing_id);
    $old = (int) ($cfg['unit_id'] ?? 0);
    if ($cfg['saved'] && $old !== $unit_id) {
        if ($old) {
            $ou = $wpdb->get_row($wpdb->prepare("SELECT * FROM $U WHERE id = %d", $old), ARRAY_A);
            $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('bookings') . ' SET unit_id = %d WHERE unit_id = %d', $unit_id, $old));
            $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('stays') . ' SET unit_id = %d WHERE unit_id = %d', $unit_id, $old));
            $nu = $wpdb->get_row($wpdb->prepare("SELECT * FROM $U WHERE id = %d", $unit_id), ARRAY_A);
            if ($ou && $nu && trim((string) $nu['ical_in']) === '' && trim((string) $ou['ical_in']) !== '') {
                $wpdb->update($U, ['ical_in' => $ou['ical_in'], 'ical_at' => null], ['id' => $unit_id]);
            }
            $inPm = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . ec_table('pm_props') . ' WHERE unit_id = %d', $old));
            if (!$inPm) {
                $wpdb->delete($U, ['id' => $old]);
            }
        }
        $wpdb->update(ec_table('stay_cfg'), ['unit_id' => $unit_id], ['listing_id' => $listing_id]);
        ec_stay_purge($listing_id);
    }
}

/** 1.49.2: panellerdeki AdaBook durumu: on (ayırtılabilir), set (açık ama ilan yayında değil), off */
function ec_stay_state(int $listing_id): string
{
    $row = ec_listing_row($listing_id);
    if (!$row || $row['mode'] !== 'daily') {
        return '';
    }
    if (ec_stay_bookable($row)) {
        return 'on';
    }
    return ec_stay_cfg($listing_id)['enabled'] ? 'set' : 'off';
}

/** @return array|WP_Error kayıtlı ayar */
function ec_stay_cfg_save(array $row, array $in)
{
    global $wpdb;
    if ($row['mode'] !== 'daily') {
        return new WP_Error('ec_invalid', 'Online rezervasyon yalnız günlük kiralık ilanlarda açılabilir', ['status' => 400]);
    }
    $old = ec_stay_cfg((int) $row['id']);
    $v = fn(string $k) => array_key_exists($k, $in) ? $in[$k] : $old[$k];
    $num = function ($x, float $max) {
        $x = is_string($x) ? str_replace(',', '.', $x) : $x;
        return $x === null || $x === '' || !is_numeric($x) || (float) $x <= 0 ? null : min($max, round((float) $x, 2));
    };
    $time = fn($x, string $def) => is_string($x) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $x) ? $x : $def;
    $d = [
        'enabled' => empty($v('enabled')) ? 0 : 1,
        'max_guests' => ($g = (int) $v('max_guests')) > 0 ? min(50, $g) : null,
        'cleaning_fee' => $num($v('cleaning_fee'), 100000),
        'weekly_pct' => ($w = (int) $v('weekly_pct')) > 0 ? min(60, $w) : null,
        'monthly_pct' => ($m = (int) $v('monthly_pct')) > 0 ? min(70, $m) : null,
        'seasons' => wp_json_encode(ec_stay_seasons_clean($v('seasons'))),
        'deposit_pct' => max(0, min(100, (int) $v('deposit_pct'))),
        'pay_hours' => max(6, min(168, (int) $v('pay_hours') ?: 48)),
        'pay_info' => mb_substr(ec_clean_textarea((string) $v('pay_info')), 0, 1000),
        'policy' => in_array($v('policy'), EC_STAY_POLICIES, true) ? $v('policy') : 'moderate',
        'checkin_time' => $time($v('checkin_time'), '15:00'),
        'checkout_time' => $time($v('checkout_time'), '11:00'),
        'rules' => mb_substr(ec_clean_textarea((string) $v('rules')), 0, 2000),
        'updated_at' => ec_now(),
    ];
    if ($d['enabled'] && $d['deposit_pct'] > 0 && trim($d['pay_info']) === '') {
        return new WP_Error('ec_invalid', 'Kapora istiyorsanız ödeme bilgisini (IBAN / hesap sahibi) yazın; ya da kapora oranını 0 yapın', ['status' => 400, 'fields' => ['pay_info' => 'zorunlu']]);
    }
    if ($d['enabled'] && (float) $row['price'] <= 0) {
        return new WP_Error('ec_invalid', 'Önce ilana gecelik fiyat girin', ['status' => 400, 'fields' => ['price' => 'zorunlu']]);
    }
    $unit = ec_stay_unit($row, (bool) $d['enabled']);
    $d['unit_id'] = $unit ? (int) $unit['id'] : null;
    if ($unit && array_key_exists('ical_in', $in)) {
        $ical = implode("\n", array_slice(array_filter(array_map(fn($x) => esc_url_raw(trim($x), ['https', 'http', 'webcal']), preg_split('/[\s,]+/', (string) $in['ical_in']))), 0, 4));
        if ($ical !== (string) $unit['ical_in']) {
            $wpdb->update(ec_table('units'), ['ical_in' => $ical ?: null, 'ical_at' => null, 'ical_err' => null], ['id' => $unit['id']]);
            if ($ical) {
                ec_unit_ical_import($wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('units') . ' WHERE id = %d', $unit['id']), ARRAY_A));
            }
        }
    }
    if ($old['saved']) {
        $wpdb->update(ec_table('stay_cfg'), $d, ['listing_id' => (int) $row['id']]);
    } else {
        $wpdb->insert(ec_table('stay_cfg'), $d + ['listing_id' => (int) $row['id']]);
    }
    ec_stay_purge((int) $row['id']);
    return ec_stay_cfg((int) $row['id']);
}

/** İlan online rezervasyona açık mı? Açıksa ayarı döndürür */
function ec_stay_bookable(?array $row): ?array
{
    if (!$row || $row['mode'] !== 'daily' || $row['status'] !== 'published' || (float) $row['price'] <= 0 || empty(ec_stay_settings()['enabled'])) {
        return null;
    }
    $cfg = ec_stay_cfg((int) $row['id']);
    return $cfg['enabled'] && $cfg['unit_id'] ? $cfg : null;
}

/* ================= Fiyat ================= */

function ec_stay_season_for(array $cfg, string $date): ?array
{
    $md = substr($date, 5);
    foreach ($cfg['seasons'] as $s) {
        $in = $s['from'] <= $s['to'] ? ($md >= $s['from'] && $md <= $s['to']) : ($md >= $s['from'] || $md <= $s['to']); // yıl dönümünü aşan sezon (20.12–05.01)
        if ($in) {
            return $s;
        }
    }
    return null;
}

/**
 * Fiyat teklifi. Dönen: ok, error (kod), nights, guests, currency, nightly (gece gece), nightly_total, cleaning, discount, discount_pct,
 * total, deposit, deposit_pct, min_nights, avg
 */
function ec_stay_quote(array $row, string $in, string $out, int $guests = 1, bool $check = true): array
{
    $cfg = ec_stay_cfg((int) $row['id']);
    $set = ec_stay_settings();
    $cur = $row['currency'] ?: 'GBP';
    $res = ['ok' => false, 'error' => null, 'currency' => $cur, 'in' => $in, 'out' => $out, 'guests' => max(1, $guests)];
    if (!ec_stay_date_ok($in) || !ec_stay_date_ok($out) || $out <= $in) {
        return ['error' => 'dates'] + $res;
    }
    $today = ec_stay_today();
    if ($in < $today) {
        return ['error' => 'past'] + $res;
    }
    if ($in > wp_date('Y-m-d', strtotime('+' . (int) $set['max_ahead_days'] . ' days'))) {
        return ['error' => 'too_far'] + $res;
    }
    $n = ec_stay_nights($in, $out);
    if ($n > (int) $set['max_nights']) {
        return ['error' => 'too_long', 'max' => (int) $set['max_nights']] + $res;
    }
    $min = max(1, (int) ($row['min_nights'] ?? 1));
    $season = ec_stay_season_for($cfg, $in);
    if ($season && !empty($season['min'])) {
        $min = max($min, (int) $season['min']);
    }
    if ($n < $min) {
        return ['error' => 'min_nights', 'min_nights' => $min, 'nights' => $n] + $res;
    }
    if ($cfg['max_guests'] && $guests > $cfg['max_guests']) {
        return ['error' => 'guests', 'max_guests' => $cfg['max_guests']] + $res;
    }
    $base = (float) $row['price'];
    $nightly = [];
    $sum = 0.0;
    for ($i = 0; $i < $n; $i++) {
        $d = gmdate('Y-m-d', strtotime($in . ' 12:00:00 UTC') + $i * DAY_IN_SECONDS);
        $s = ec_stay_season_for($cfg, $d);
        $p = $s ? (float) $s['price'] : $base;
        $nightly[] = ['date' => $d, 'price' => $p];
        $sum += $p;
    }
    $pct = $n >= 28 && $cfg['monthly_pct'] ? $cfg['monthly_pct'] : ($n >= 7 && $cfg['weekly_pct'] ? $cfg['weekly_pct'] : 0);
    $disc = round($sum * $pct / 100, 2);
    $clean = (float) ($cfg['cleaning_fee'] ?? 0);
    $total = round($sum - $disc + $clean, 2);
    $dep = $cfg['deposit_pct'] >= 100 ? $total : ceil($total * $cfg['deposit_pct'] / 100);
    $res = ['nights' => $n, 'nightly' => $nightly, 'nightly_total' => round($sum, 2), 'avg' => round($sum / $n, 2), 'cleaning' => $clean, 'discount' => $disc, 'discount_pct' => $pct,
        'total' => $total, 'deposit' => (float) $dep, 'deposit_pct' => $cfg['deposit_pct'], 'min_nights' => $min, 'policy' => $cfg['policy']] + $res;
    if ($check) {
        $unit = ec_stay_unit($row);
        if ($unit && ec_booking_conflicts((int) $unit['id'], $in, $out)) {
            return ['error' => 'busy'] + $res;
        }
    }
    return ['ok' => true] + $res;
}

/* ================= Talepler ================= */

function ec_stay_row(int $id): ?array
{
    global $wpdb;
    return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('stays') . ' WHERE id = %d', $id), ARRAY_A) ?: null;
}

function ec_stay_update(int $id, array $d): ?array
{
    global $wpdb;
    $wpdb->update(ec_table('stays'), $d + ['updated_at' => ec_now()], ['id' => $id]);
    return ec_stay_row($id);
}

function ec_stay_has_flag(array $s, string $f): bool
{
    return in_array($f, explode(',', (string) $s['flags']), true);
}

function ec_stay_flag(array $s, string $f): array
{
    $fl = array_filter(explode(',', (string) $s['flags']));
    if (!in_array($f, $fl, true)) {
        $fl[] = $f;
    }
    return ec_stay_update((int) $s['id'], ['flags' => implode(',', array_slice($fl, -20))]) ?? $s;
}

function ec_stay_new_ref(): string
{
    global $wpdb;
    do {
        $ref = 'AC' . strtoupper(substr(str_replace(['0', 'o', 'i', 'l', '1'], '', wp_generate_password(20, false)), 0, 6));
    } while ($wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('stays') . ' WHERE ref = %s', $ref)));
    return $ref;
}

/** Misafirin talebi. @return array|WP_Error (stay satırı) */
function ec_stay_create(int $listing_id, array $in)
{
    global $wpdb;
    if (!empty($in['website'])) {
        return new WP_Error('ec_spam', 'Gönderilemedi', ['status' => 400]);
    }
    $row = ec_listing_row($listing_id);
    $cfg = ec_stay_bookable($row);
    if (!$cfg) {
        return new WP_Error('ec_not_found', 'Bu ilan online rezervasyona kapalı', ['status' => 404]);
    }
    $lang = in_array($in['lang'] ?? '', EC_LANGS, true) ? $in['lang'] : 'en';
    $name = mb_substr(sanitize_text_field((string) ($in['name'] ?? '')), 0, 120);
    $email = sanitize_email((string) ($in['email'] ?? ''));
    $phone = mb_substr(preg_replace('/[^0-9+ ()-]/', '', (string) ($in['phone'] ?? '')), 0, 40);
    $err = [];
    if (mb_strlen($name) < 2) {
        $err['name'] = 'zorunlu';
    }
    if (!$email || !is_email($email)) {
        $err['email'] = 'zorunlu';
    }
    if (strlen(preg_replace('/\D/', '', $phone)) < 7) {
        $err['phone'] = 'zorunlu';
    }
    if (empty($in['consent'])) {
        $err['consent'] = 'zorunlu';
    }
    if ($err) {
        return new WP_Error('ec_invalid', ec_stay_gt('err_fields', $lang), ['status' => 400, 'fields' => $err]);
    }
    $q = ec_stay_quote($row, (string) ($in['in'] ?? ''), (string) ($in['out'] ?? ''), (int) ($in['guests'] ?? 1));
    if (!$q['ok']) {
        return new WP_Error('ec_quote', ec_stay_quote_error($q, $lang), ['status' => $q['error'] === 'busy' ? 409 : 400, 'quote' => $q]);
    }
    if (function_exists('ec_turnstile_keys') && ec_turnstile_keys()['site'] && !ec_turnstile_verify($in['cf-turnstile-response'] ?? null)) {
        return new WP_Error('ec_captcha', ec_stay_gt('err_captcha', $lang), ['status' => 400, 'fields' => ['captcha' => 'captcha']]);
    }
    if (ec_rate_limited('stay', 5, HOUR_IN_SECONDS)) {
        return new WP_Error('ec_too_many', ec_stay_gt('err_many', $lang), ['status' => 429]);
    }
    // Aynı kişi aynı ilana aynı tarihler için ikinci kez göndermesin
    $dup = $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('stays') . " WHERE listing_id = %d AND guest_email = %s AND check_in = %s AND check_out = %s AND status IN ('pending','approved','confirmed')", $listing_id, $email, $q['in'], $q['out']));
    if ($dup) {
        return new WP_Error('ec_dup', ec_stay_gt('err_dup', $lang), ['status' => 409]);
    }
    $agent = ec_agent((int) $row['agent_id']);
    $cpct = (float) apply_filters('ec_stay_commission_pct', (float) ec_stay_settings()['commission_pct'], $row, $agent);
    $wpdb->insert(ec_table('stays'), [
        'ref' => ec_stay_new_ref(), 'listing_id' => $listing_id, 'unit_id' => $cfg['unit_id'], 'agent_id' => (int) $row['agent_id'],
        'check_in' => $q['in'], 'check_out' => $q['out'], 'nights' => $q['nights'], 'guests' => $q['guests'],
        'guest_name' => $name, 'guest_phone' => $phone, 'guest_email' => $email, 'lang' => $lang,
        'message' => mb_substr(ec_clean_textarea((string) ($in['message'] ?? '')), 0, 1500) ?: null,
        'currency' => $q['currency'], 'nightly_total' => $q['nightly_total'], 'cleaning' => $q['cleaning'], 'discount' => $q['discount'], 'total' => $q['total'],
        'deposit' => $q['deposit'], 'commission_pct' => $cpct, 'commission' => round($q['total'] * $cpct / 100, 2), 'policy' => $cfg['policy'],
        'status' => 'pending', 'token' => wp_generate_password(32, false), 'ip_hash' => ec_ip_hash(), 'created_at' => ec_now(), 'updated_at' => ec_now(),
    ]);
    $s = ec_stay_row((int) $wpdb->insert_id);
    if (!$s) {
        return new WP_Error('ec_db', 'Kaydedilemedi', ['status' => 500]);
    }
    ec_stay_mail_guest($s, 'received');
    [$text, $btn] = ec_stay_owner_card($s, '🏖 Yeni rezervasyon talebi');
    ec_stay_notify_owner($s, $text, $btn, 'Yeni rezervasyon talebi ' . $s['ref'], true);
    do_action('ec_stay_created', $s);
    return $s;
}

function ec_stay_listing_title(array $s, string $lang = 'tr'): string
{
    $row = ec_listing_row((int) $s['listing_id']);
    return $row ? (ec_listings_present([$row], $lang)[0]['title'] ?? '#' . $s['listing_id']) : '#' . $s['listing_id'];
}

function ec_stay_listing_url(array $s, string $lang = 'tr'): string
{
    $row = ec_listing_row((int) $s['listing_id']);
    return $row ? (ec_listings_present([$row], $lang)[0]['url'] ?? home_url('/')) : home_url('/');
}

/** Ev sahibi kartı (Telegram + e-posta metni) */
function ec_stay_owner_card(array $s, string $head): array
{
    $m = fn($v) => ec_stay_money((float) $v, $s['currency']);
    $lines = [
        '<b>' . ec_tg_esc($head) . '</b> · ' . $s['ref'],
        '🏠 ' . ec_tg_esc('#' . $s['listing_id'] . ' ' . ec_stay_listing_title($s)),
        '📅 ' . wp_date('d.m.Y', strtotime($s['check_in'] . ' 12:00')) . ' → ' . wp_date('d.m.Y', strtotime($s['check_out'] . ' 12:00')) . ' (' . (int) $s['nights'] . ' gece) · 👥 ' . (int) $s['guests'] . ' kişi',
        '💷 Toplam ' . $m($s['total']) . ' (geceler ' . $m($s['nightly_total']) . ((float) $s['discount'] > 0 ? ' − indirim ' . $m($s['discount']) : '') . ((float) $s['cleaning'] > 0 ? ' + temizlik ' . $m($s['cleaning']) : '') . ')'
            . ((float) $s['deposit'] > 0 ? ' · kapora ' . $m($s['deposit']) : ''),
        '👤 ' . ec_tg_esc($s['guest_name']) . ' · 📞 ' . ec_tg_esc((string) $s['guest_phone']) . ' · ✉ ' . ec_tg_esc((string) $s['guest_email']) . ' · 🌐 ' . strtoupper($s['lang']),
    ];
    if ((float) $s['commission'] > 0) {
        $lines[] = 'AdaCasa hizmet bedeli: ' . $m($s['commission']) . ' (%' . rtrim(rtrim(number_format((float) $s['commission_pct'], 2, '.', ''), '0'), '.') . ')';
    }
    if ($s['message']) {
        $lines[] = '💬 ' . ec_tg_esc(mb_substr($s['message'], 0, 600));
    }
    if ($s['status'] === 'pending' && $s['unit_id'] && ($c = ec_booking_conflicts((int) $s['unit_id'], $s['check_in'], $s['check_out']))) {
        $lines[] = '⚠️ Takvimde çakışma var: ' . ucfirst($c[0]['source']) . ' ' . wp_date('d.m', strtotime($c[0]['check_in'] . ' 12:00')) . '–' . wp_date('d.m', strtotime($c[0]['check_out'] . ' 12:00'));
    }
    $btn = [];
    if ($s['status'] === 'pending') {
        $btn[] = [['text' => '✅ Onayla', 'callback_data' => 'sy:ap:' . $s['id']], ['text' => '❌ Reddet', 'callback_data' => 'sy:rj:' . $s['id']]];
    } elseif ($s['status'] === 'approved') {
        $btn[] = [['text' => '💷 Kapora ödendi', 'callback_data' => 'sy:pd:' . $s['id']], ['text' => '✖ İptal et', 'callback_data' => 'sy:cx:' . $s['id']]];
    }
    $row2 = [];
    if ($wa = preg_replace('/\D/', '', (string) $s['guest_phone'])) {
        $row2[] = ['text' => '💬 WhatsApp', 'url' => 'https://wa.me/' . $wa];
    }
    $row2[] = ['text' => '📋 Panelde aç', 'url' => ec_stay_panel_url((int) $s['id'])];
    $btn[] = $row2;
    return [implode("\n", $lines), $btn];
}

function ec_stay_panel_url(int $id = 0): string
{
    return add_query_arg('bolum', 'rezervasyon', ec_url_section('panel', 'tr')) . ($id ? '#r' . $id : '');
}

/** Ev sahibine bildirim: Telegram (düğmeli) + anlık bildirim + isteğe bağlı e-posta (imzalı onay bağlantılarıyla) */
function ec_stay_notify_owner(array $s, string $html, array $buttons, string $subject, bool $email = false): void
{
    $a = ec_agent((int) $s['agent_id']);
    if (!$a) {
        return;
    }
    if (!empty($a['telegram_chat_id']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        ec_tg_send($a['telegram_chat_id'], $html, $buttons);
    }
    if (function_exists('ec_push_agent')) {
        ec_push_agent((int) $a['id'], ['title' => $subject, 'body' => wp_strip_all_tags(strtok($html, "\n") ?: $subject), 'url' => ec_stay_panel_url((int) $s['id']), 'tag' => 'ec-stay-' . $s['id']]);
    }
    if ($email && !empty($a['email']) && !preg_match('/@example\.(com|org|net)$/i', (string) $a['email'])) {
        $txt = wp_strip_all_tags(str_replace(['<b>', '</b>'], '', $html));
        if ($s['status'] === 'pending') {
            $txt .= "\n\n✅ Onaylamak için: " . ec_stay_owner_link($s, 'ap') . "\n❌ Reddetmek için: " . ec_stay_owner_link($s, 'rj');
            $txt .= "\n\nTalep " . (int) ec_stay_settings()['expire_hours'] . ' saat içinde yanıtlanmazsa düşer. Onaylarsanız tarihler takviminizde kapanır.';
        }
        $txt .= "\n\nTüm rezervasyonlar: " . ec_stay_panel_url((int) $s['id']);
        wp_mail($a['email'], get_bloginfo('name') . ': ' . $subject, $txt, $s['guest_email'] ? ['Reply-To: ' . $s['guest_name'] . ' <' . $s['guest_email'] . '>'] : []);
    }
}

/** E-postadaki imzalı onay/ret bağlantısı (bağlantı yalnız onay sayfasını açar; işlem düğmeyle yapılır) */
function ec_stay_owner_sig(array $s, string $act): string
{
    return substr(hash_hmac('sha256', $s['id'] . '|' . $act . '|' . $s['token'], wp_salt('auth')), 0, 32);
}

function ec_stay_owner_link(array $s, string $act): string
{
    return add_query_arg(['ec_stay_do' => (int) $s['id'], 'a' => $act, 'k' => ec_stay_owner_sig($s, $act)], home_url('/'));
}

/** Onay: tarih takvimde kapanır. @return array|WP_Error */
function ec_stay_approve(array $s, bool $force = false)
{
    global $wpdb;
    if ($s['status'] !== 'pending') {
        return new WP_Error('ec_state', 'Bu talep artık onay beklemiyor', ['status' => 409]);
    }
    if ($s['check_out'] <= ec_stay_today()) {
        return new WP_Error('ec_state', 'Tarihi geçmiş talep onaylanamaz', ['status' => 409]);
    }
    $unit = $s['unit_id'] ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('units') . ' WHERE id = %d', $s['unit_id']), ARRAY_A) : null;
    if (!$unit && ($row = ec_listing_row((int) $s['listing_id']))) {
        $unit = ec_stay_unit($row, true);
    }
    if (!$unit) {
        return new WP_Error('ec_state', 'Takvim bulunamadı', ['status' => 409]);
    }
    if (!$force && ($c = ec_booking_conflicts((int) $unit['id'], $s['check_in'], $s['check_out']))) {
        $c = $c[0];
        return new WP_Error('ec_conflict', 'Bu tarihlerde takvimde başka kayıt var: ' . ($c['guest_name'] ?: ucfirst($c['source'])) . ' (' . wp_date('d.m', strtotime($c['check_in'] . ' 12:00')) . ' – ' . wp_date('d.m', strtotime($c['check_out'] . ' 12:00')) . ')', ['status' => 409, 'conflict' => true]);
    }
    $wpdb->insert(ec_table('bookings'), [
        'unit_id' => (int) $unit['id'], 'guest_name' => $s['guest_name'], 'guest_phone' => $s['guest_phone'], 'check_in' => $s['check_in'], 'check_out' => $s['check_out'],
        'price' => $s['total'], 'currency' => $s['currency'], 'source' => 'adacasa', 'note' => mb_substr('AdaCasa ' . $s['ref'] . ($s['message'] ? ' · ' . $s['message'] : ''), 0, 500),
        'guest_lang' => $s['lang'], 'guests' => (int) $s['guests'], 'created_at' => ec_now(),
    ]);
    $bid = (int) $wpdb->insert_id;
    $status = (float) $s['deposit'] > 0 ? 'approved' : 'confirmed';
    $s = ec_stay_update((int) $s['id'], ['status' => $status, 'booking_id' => $bid, 'unit_id' => (int) $unit['id'], 'decided_at' => ec_now()]);
    ec_stay_mail_guest($s, $status === 'approved' ? 'approved' : 'confirmed');
    ec_stay_purge((int) $s['listing_id']);
    do_action('ec_stay_approved', $s);
    return $s;
}

function ec_stay_pay_deadline(array $s): int
{
    $cfg = ec_stay_cfg((int) $s['listing_id']);
    $dec = strtotime(($s['decided_at'] ?: $s['created_at']) . ' UTC');
    $ci = (new DateTime($s['check_in'] . ' 00:00', wp_timezone()))->getTimestamp(); // geç kalınmasın: en geç giriş günü başlangıcı
    return max($dec + 3 * HOUR_IN_SECONDS, min($dec + max(6, $cfg['pay_hours']) * HOUR_IN_SECONDS, $ci));
}

/** @return array|WP_Error */
function ec_stay_reject(array $s, string $note = '')
{
    if ($s['status'] !== 'pending') {
        return new WP_Error('ec_state', 'Bu talep artık onay beklemiyor', ['status' => 409]);
    }
    $s = ec_stay_update((int) $s['id'], ['status' => 'rejected', 'decided_at' => ec_now(), 'note' => mb_substr(sanitize_text_field($note), 0, 500) ?: null]);
    ec_stay_mail_guest($s, 'rejected');
    do_action('ec_stay_rejected', $s);
    return $s;
}

/** Kapora (ya da tutar) ev sahibine ulaştı. @return array|WP_Error */
function ec_stay_mark_paid(array $s, ?float $amount = null)
{
    if (!in_array($s['status'], ['approved', 'confirmed'], true)) {
        return new WP_Error('ec_state', 'Bu rezervasyon ödeme beklemiyor', ['status' => 409]);
    }
    $amount = $amount !== null && $amount > 0 ? round($amount, 2) : max((float) $s['deposit'], (float) $s['paid']);
    $was = $s['status'];
    $s = ec_stay_update((int) $s['id'], ['status' => 'confirmed', 'paid' => $amount, 'paid_at' => ec_now()]);
    if ($was === 'approved') {
        ec_stay_mail_guest($s, 'confirmed');
    }
    do_action('ec_stay_paid', $s);
    return $s;
}

/** İade hesabı (bilgi amaçlı; parayı ev sahibi kendisi iade eder). Ev sahibi iptalinde ödenen tamamı. */
function ec_stay_refund_amount(array $s, string $by, ?string $today = null): float
{
    $paid = (float) $s['paid'];
    if ($paid <= 0) {
        return 0.0;
    }
    if ($by !== 'guest') {
        return $paid;
    }
    $days = ec_stay_nights($today ?: ec_stay_today(), $s['check_in']);
    $pct = match ($s['policy']) {
        'flexible' => $days >= 1 ? 100 : 0,
        'strict' => $days >= 14 ? 50 : 0,
        default => $days >= 5 ? 100 : ($days >= 1 ? 50 : 0),
    };
    return round($paid * $pct / 100, 2);
}

/** @return array|WP_Error */
function ec_stay_cancel(array $s, string $by, string $note = '')
{
    global $wpdb;
    if (!in_array($s['status'], EC_STAY_OPEN, true)) {
        return new WP_Error('ec_state', 'Bu rezervasyon zaten kapalı', ['status' => 409]);
    }
    if ($s['status'] !== 'pending' && $s['check_out'] <= ec_stay_today()) {
        return new WP_Error('ec_state', 'Konaklaması bitmiş rezervasyon iptal edilemez', ['status' => 409]);
    }
    if ($s['booking_id']) {
        $wpdb->delete(ec_table('bookings'), ['id' => (int) $s['booking_id'], 'source' => 'adacasa']);
    }
    $refund = ec_stay_refund_amount($s, $by);
    $s = ec_stay_update((int) $s['id'], ['status' => 'cancelled', 'cancelled_at' => ec_now(), 'cancelled_by' => $by === 'guest' ? 'guest' : 'owner', 'refund' => $refund, 'booking_id' => null,
        'note' => $note !== '' ? mb_substr(sanitize_text_field($note), 0, 500) : $s['note']]);
    if ($by === 'guest') {
        ec_stay_mail_guest($s, 'cancel_guest');
        [$text] = ec_stay_owner_card($s, '✖ Misafir rezervasyonu iptal etti');
        if ($refund > 0) {
            $text .= "\n↩️ İptal kuralına göre iade: " . ec_stay_money($refund, $s['currency']) . ' (ödenen ' . ec_stay_money((float) $s['paid'], $s['currency']) . '). İadeyi siz yapın.';
        }
        ec_stay_notify_owner($s, $text . "\nTarihler takviminizde yeniden açıldı.", [[['text' => '📋 Panelde aç', 'url' => ec_stay_panel_url((int) $s['id'])]]], 'Rezervasyon iptal edildi ' . $s['ref'], true);
    } else {
        ec_stay_mail_guest($s, 'cancel_owner');
    }
    ec_stay_purge((int) $s['listing_id']);
    do_action('ec_stay_cancelled', $s, $by);
    return $s;
}

function ec_stay_present(array $s, string $lang = 'tr'): array
{
    $m = fn($v) => ec_stay_money((float) $v, $s['currency']);
    $deadline = $s['status'] === 'approved' ? ec_stay_pay_deadline($s) : null;
    return [
        'id' => (int) $s['id'], 'ref' => $s['ref'], 'listing_id' => (int) $s['listing_id'], 'listing' => ec_stay_listing_title($s, $lang), 'listing_url' => ec_stay_listing_url($s, $lang),
        'in' => $s['check_in'], 'out' => $s['check_out'], 'in_f' => wp_date('d.m.Y', strtotime($s['check_in'] . ' 12:00')), 'out_f' => wp_date('d.m.Y', strtotime($s['check_out'] . ' 12:00')),
        'nights' => (int) $s['nights'], 'guests' => (int) $s['guests'], 'name' => $s['guest_name'], 'phone' => (string) $s['guest_phone'], 'email' => (string) $s['guest_email'], 'lang' => $s['lang'],
        'message' => (string) $s['message'], 'currency' => $s['currency'], 'total' => (float) $s['total'], 'total_m' => $m($s['total']), 'nightly_m' => $m($s['nightly_total']),
        'cleaning_m' => (float) $s['cleaning'] > 0 ? $m($s['cleaning']) : '', 'discount_m' => (float) $s['discount'] > 0 ? $m($s['discount']) : '',
        'deposit' => (float) $s['deposit'], 'deposit_m' => (float) $s['deposit'] > 0 ? $m($s['deposit']) : '', 'paid_m' => (float) $s['paid'] > 0 ? $m($s['paid']) : '',
        'refund_m' => $s['refund'] !== null && (float) $s['refund'] > 0 ? $m($s['refund']) : '', 'commission_m' => (float) $s['commission'] > 0 ? $m($s['commission']) : '',
        'status' => $s['status'], 'policy' => $s['policy'], 'note' => (string) $s['note'], 'cancelled_by' => (string) $s['cancelled_by'],
        'created' => wp_date('d.m.Y H:i', strtotime($s['created_at'] . ' UTC')), 'deadline' => $deadline ? wp_date('d.m.Y H:i', $deadline) : '', 'overdue' => $deadline && $deadline < time(),
        'wa' => ($w = preg_replace('/\D/', '', (string) $s['guest_phone'])) ? 'https://wa.me/' . $w : '',
        'guest_url' => ec_stay_guest_url($s),
    ];
}

function ec_stay_guest_url(array $s): string
{
    return add_query_arg(['ec_stay' => (int) $s['id'], 't' => $s['token']], home_url('/'));
}

/** İlan sayfası Cloudflare'de önbellekte: takvim/yorum değişince 5 dildeki adresi temizle */
function ec_stay_purge(int $listing_id): void
{
    $row = function_exists('ec_cf_purge_add') ? ec_listing_row($listing_id) : null;
    if (!$row) {
        return;
    }
    $urls = [];
    foreach (EC_LANGS as $l) {
        $urls[] = ec_listings_present([$row], $l)[0]['url'] ?? null;
    }
    ec_cf_purge_add(array_filter($urls));
}

/* ================= Yorumlar ================= */

/** @return array|WP_Error */
function ec_stay_review_create(array $s, int $rating, string $text)
{
    global $wpdb;
    if (!in_array($s['status'], ['completed', 'confirmed'], true) || $s['check_out'] > ec_stay_today()) {
        return new WP_Error('ec_state', ec_stay_gt('rv_not_yet', $s['lang']), ['status' => 409]);
    }
    if (ec_stay_nights($s['check_out'], ec_stay_today()) > 60) {
        return new WP_Error('ec_state', ec_stay_gt('rv_closed', $s['lang']), ['status' => 409]);
    }
    if ($rating < 1 || $rating > 5) {
        return new WP_Error('ec_invalid', ec_stay_gt('rv_pick', $s['lang']), ['status' => 400]);
    }
    if ($wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('stay_reviews') . ' WHERE stay_id = %d', $s['id']))) {
        return new WP_Error('ec_dup', ec_stay_gt('rv_done', $s['lang']), ['status' => 409]);
    }
    $parts = preg_split('/\s+/u', trim($s['guest_name']));
    $name = mb_substr($parts[0] ?? '', 0, 40) . (count($parts) > 1 ? ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.' : '');
    $wpdb->insert(ec_table('stay_reviews'), ['stay_id' => (int) $s['id'], 'listing_id' => (int) $s['listing_id'], 'agent_id' => (int) $s['agent_id'], 'rating' => $rating,
        'text' => mb_substr(ec_clean_textarea($text), 0, 2000) ?: null, 'lang' => $s['lang'], 'name' => $name ?: 'Guest', 'status' => 'pending', 'created_at' => ec_now()]);
    $rid = (int) $wpdb->insert_id;
    $msg = '⭐ Yeni konaklama yorumu (' . $rating . '/5) · ' . $s['ref'] . "\n#" . $s['listing_id'] . ' ' . ec_stay_listing_title($s) . "\n" . $name . ': ' . mb_substr($text, 0, 500);
    $tg = (array) get_option('ec_telegram', []);
    if (!empty($tg['admin_chat']) && function_exists('ec_tg_send') && ec_tg_ready()) {
        ec_tg_send($tg['admin_chat'], ec_tg_esc($msg), [[['text' => '✅ Yayınla', 'callback_data' => 'sy:ra:' . $rid], ['text' => '🚫 Yayınlama', 'callback_data' => 'sy:rr:' . $rid]]]);
    }
    wp_mail(get_option('admin_email'), get_bloginfo('name') . ': yeni konaklama yorumu', $msg . "\n\n" . admin_url('admin.php?page=ec-stay-reviews'));
    return ['id' => $rid];
}

function ec_stay_review_decide(int $id, string $decision): bool
{
    global $wpdb;
    $T = ec_table('stay_reviews');
    $r = $wpdb->get_row($wpdb->prepare("SELECT * FROM $T WHERE id = %d", $id), ARRAY_A);
    if (!$r || !in_array($decision, ['approved', 'rejected'], true)) {
        return false;
    }
    $wpdb->update($T, ['status' => $decision, 'decided_at' => ec_now()], ['id' => $id]);
    if ($decision === 'approved' && $r['status'] !== 'approved' && ($st = ec_stay_row((int) $r['stay_id']))) {
        ec_stay_notify_owner($st, '⭐ İlanınıza yeni doğrulanmış yorum yayınlandı (' . (int) $r['rating'] . "/5)\n" . ec_tg_esc(mb_substr((string) $r['text'], 0, 400)) . "\nPanelden yanıt yazabilirsiniz.", [], 'Yeni konaklama yorumu');
        ec_stay_purge((int) $r['listing_id']);
    }
    return true;
}

/** İlan sayfası için yayındaki yorumlar */
function ec_stay_reviews_listing(int $listing_id, int $limit = 20): array
{
    global $wpdb;
    $T = ec_table('stay_reviews');
    $agg = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) n, AVG(rating) a FROM $T WHERE listing_id = %d AND status = 'approved'", $listing_id), ARRAY_A);
    $rows = (int) $agg['n'] ? $wpdb->get_results($wpdb->prepare("SELECT r.*, s.check_out FROM $T r LEFT JOIN " . ec_table('stays') . " s ON s.id = r.stay_id WHERE r.listing_id = %d AND r.status = 'approved' ORDER BY r.created_at DESC LIMIT %d", $listing_id, $limit), ARRAY_A) : [];
    return ['count' => (int) $agg['n'], 'avg' => (int) $agg['n'] ? round((float) $agg['a'], 1) : null, 'items' => array_map(fn($r) => [
        'rating' => (int) $r['rating'], 'name' => $r['name'], 'text' => (string) $r['text'], 'lang' => $r['lang'], 'reply' => (string) $r['reply'],
        'month' => $r['check_out'] ? substr($r['check_out'], 0, 7) : substr($r['created_at'], 0, 7),
    ], $rows)];
}

/* ================= Arama ================= */

/** ec_listing_search içinden: günlük kiralıkta tarih (giris/cikis) ve kişi (kisi) süzgeci */
function ec_stay_search_sql(array $f, array &$where, array &$args): void
{
    if (($f['mode'] ?? '') !== 'daily') {
        return;
    }
    global $wpdb;
    $in = (string) ($f['din'] ?? '');
    $out = (string) ($f['dout'] ?? '');
    if (ec_stay_date_ok($in) && ec_stay_date_ok($out) && $out > $in && $in >= ec_stay_today()) {
        $n = ec_stay_nights($in, $out);
        $where[] = '(min_nights IS NULL OR min_nights <= %d)';
        $args[] = $n;
        $where[] = 'id NOT IN (SELECT u.listing_id FROM ' . ec_table('units') . ' u JOIN ' . ec_table('bookings') . ' b ON b.unit_id = u.id WHERE u.listing_id IS NOT NULL AND b.check_in < %s AND b.check_out > %s)';
        array_push($args, $out, $in);
    }
    if (!empty($f['guests']) && (int) $f['guests'] > 1) {
        $where[] = 'id NOT IN (SELECT listing_id FROM ' . ec_table('stay_cfg') . ' WHERE max_guests IS NOT NULL AND max_guests > 0 AND max_guests < %d)';
        $args[] = min(50, (int) $f['guests']);
    }
    if (!empty($f['book'])) {
        $where[] = 'id IN (SELECT listing_id FROM ' . ec_table('stay_cfg') . ' WHERE enabled = 1 AND unit_id IS NOT NULL)';
    }
    unset($wpdb);
}

/** Kartlarda "Online rezervasyon" rozeti için: açık ilan kimlikleri */
function ec_stay_bookable_ids(array $ids): array
{
    global $wpdb;
    $ids = array_filter(array_map('intval', $ids));
    if (!$ids || empty(ec_stay_settings()['enabled'])) {
        return [];
    }
    return array_map('intval', $wpdb->get_col('SELECT listing_id FROM ' . ec_table('stay_cfg') . ' WHERE enabled = 1 AND unit_id IS NOT NULL AND listing_id IN (' . implode(',', $ids) . ')'));
}

/* ================= Zamanlanmış işler (saatlik) ================= */

add_action('ec_crm_hourly', 'ec_stays_tick');

function ec_stays_tick(): array
{
    global $wpdb;
    $T = ec_table('stays');
    $set = ec_stay_settings();
    $n = ['remind' => 0, 'expired' => 0, 'overdue' => 0, 'pre' => 0, 'completed' => 0, 'review' => 0, 'ical' => 0];
    $today = ec_stay_today();
    // 1) Yanıtlanmayan talepler: hatırlatma, sonra düşme (takvimde hiç kapanmamıştı)
    foreach ($wpdb->get_results("SELECT * FROM $T WHERE status = 'pending' LIMIT 300", ARRAY_A) as $s) {
        $age = (time() - strtotime($s['created_at'] . ' UTC')) / HOUR_IN_SECONDS;
        if ($age >= (int) $set['expire_hours'] || $s['check_in'] < $today) {
            $s = ec_stay_update((int) $s['id'], ['status' => 'expired', 'decided_at' => ec_now()]);
            ec_stay_mail_guest($s, 'expired');
            ec_stay_notify_owner($s, '⌛ Yanıtlanmayan rezervasyon talebi düştü · ' . $s['ref'] . "\n#" . $s['listing_id'] . ' · ' . ec_tg_esc($s['guest_name']) . ' · ' . wp_date('d.m', strtotime($s['check_in'] . ' 12:00')) . '–' . wp_date('d.m', strtotime($s['check_out'] . ' 12:00')) . "\nMisafire haber verildi. Talepleri hızlı yanıtlamak daha çok rezervasyon getirir.", [], 'Rezervasyon talebi düştü');
            $n['expired']++;
        } elseif ($age >= (int) $set['remind_hours'] && !ec_stay_has_flag($s, 'r1')) {
            $s = ec_stay_flag($s, 'r1');
            [$text, $btn] = ec_stay_owner_card($s, '⏰ Yanıt bekleyen rezervasyon talebi');
            ec_stay_notify_owner($s, $text . "\n" . max(1, (int) round((int) $set['expire_hours'] - $age)) . ' saat içinde yanıtlanmazsa düşecek.', $btn, 'Yanıt bekleyen talep ' . $s['ref']);
            $n['remind']++;
        }
    }
    // 2) Kapora: misafire hatırlatma, süre dolunca ev sahibine karar (otomatik iptal YOK)
    foreach ($wpdb->get_results("SELECT * FROM $T WHERE status = 'approved' LIMIT 300", ARRAY_A) as $s) {
        $dl = ec_stay_pay_deadline($s);
        if ($dl - time() <= 12 * HOUR_IN_SECONDS && $dl > time() && !ec_stay_has_flag($s, 'gr') && (time() - strtotime(($s['decided_at'] ?: $s['created_at']) . ' UTC')) > 6 * HOUR_IN_SECONDS) {
            $s = ec_stay_flag($s, 'gr');
            ec_stay_mail_guest($s, 'pay_reminder');
        }
        if ($dl <= time() && !ec_stay_has_flag($s, 'od')) {
            $s = ec_stay_flag($s, 'od');
            [$text, $btn] = ec_stay_owner_card($s, '💷 Kapora süresi doldu');
            ec_stay_notify_owner($s, $text . "\nKapora size ulaştıysa “Kapora ödendi”ye basın. Ulaşmadıysa misafirle konuşun; isterseniz iptal edip tarihleri açın.", $btn, 'Kapora süresi doldu ' . $s['ref'], true);
            $n['overdue']++;
        }
    }
    // 3) Girişten bir gün önce misafire giriş bilgisi
    $tomorrow = wp_date('Y-m-d', strtotime('+1 day'));
    foreach ($wpdb->get_results($wpdb->prepare("SELECT * FROM $T WHERE status = 'confirmed' AND check_in <= %s AND check_in >= %s LIMIT 200", $tomorrow, $today), ARRAY_A) as $s) {
        if (!ec_stay_has_flag($s, 'pre') && (int) wp_date('G') >= 9) {
            $s = ec_stay_flag($s, 'pre');
            ec_stay_mail_guest($s, 'pre_arrival');
            $n['pre']++;
        }
    }
    // 4) Biten konaklama → tamamlandı; ertesi gün yorum daveti
    foreach ($wpdb->get_results($wpdb->prepare("SELECT * FROM $T WHERE status = 'confirmed' AND check_out <= %s LIMIT 300", $today), ARRAY_A) as $s) {
        ec_stay_update((int) $s['id'], ['status' => 'completed']);
        $n['completed']++;
    }
    foreach ($wpdb->get_results($wpdb->prepare("SELECT * FROM $T WHERE status = 'completed' AND check_out < %s AND check_out >= %s AND flags NOT LIKE %s LIMIT 200", $today, wp_date('Y-m-d', strtotime('-20 days')), '%rv%'), ARRAY_A) as $s) {
        if ((int) wp_date('G') >= 10) {
            $s = ec_stay_flag($s, 'rv');
            ec_stay_mail_guest($s, 'review');
            $n['review']++;
        }
    }
    // 5) Rezervasyona açık ilanların Airbnb / Booking takvimleri (CRM Pro şartı olmadan)
    foreach ($wpdb->get_results('SELECT u.* FROM ' . ec_table('units') . ' u JOIN ' . ec_table('stay_cfg') . " c ON c.unit_id = u.id AND c.enabled = 1 WHERE u.ical_in IS NOT NULL AND u.ical_in <> '' AND (u.ical_at IS NULL OR u.ical_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 50 MINUTE)) ORDER BY u.ical_at LIMIT 40", ARRAY_A) as $u) {
        ec_unit_ical_import($u);
        $n['ical']++;
    }
    return $n;
}

/** iCal'den gelen yeni kayıt, onaylanmış bir AdaCasa rezervasyonuyla çakışırsa ev sahibini uyar (çift rezervasyon) */
add_action('ec_crm_hourly', function () {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare('SELECT s.*, b2.source AS c_src, b2.check_in AS c_in, b2.check_out AS c_out FROM ' . ec_table('stays') . ' s JOIN ' . ec_table('bookings') . " b2 ON b2.unit_id = s.unit_id AND b2.source IN ('airbnb','booking','other') AND b2.check_in < s.check_out AND b2.check_out > s.check_in WHERE s.status IN ('approved','confirmed') AND s.check_out >= %s AND s.flags NOT LIKE %s LIMIT 50", ec_stay_today(), '%dbl%'), ARRAY_A);
    foreach ($rows as $s) {
        $src = $s['c_src'];
        unset($s['c_src'], $s['c_in'], $s['c_out']);
        $s = ec_stay_flag($s, 'dbl');
        [$text, $btn] = ec_stay_owner_card($s, '⚠️ Olası çift rezervasyon');
        ec_stay_notify_owner($s, $text . "\n" . ucfirst($src) . ' takviminde de aynı günlere kayıt geldi. Diğer sitede tarihleri kapattığınızdan emin olun.', $btn, 'Olası çift rezervasyon ' . $s['ref'], true);
    }
}, 20);

/* ================= Telegram ================= */

function ec_stay_tg_callback(string $chat, string $arg, callable $ack, array $q): void
{
    [$op, $id] = array_pad(explode(':', $arg, 2), 2, '0');
    $id = (int) $id;
    $clear = function () use ($chat, $q) {
        if (!empty($q['message']['message_id'])) {
            ec_tg_api('editMessageReplyMarkup', ['chat_id' => $chat, 'message_id' => $q['message']['message_id'], 'reply_markup' => ['inline_keyboard' => []]], false);
        }
    };
    if (in_array($op, ['ra', 'rr'], true)) {
        if (!ec_tg_is_admin($chat)) {
            $ack('Yetkiniz yok');
            return;
        }
        $ack(ec_stay_review_decide($id, $op === 'ra' ? 'approved' : 'rejected') ? ($op === 'ra' ? 'Yayınlandı' : 'Yayınlanmadı') : 'Bulunamadı');
        $clear();
        return;
    }
    $s = ec_stay_row($id);
    $agent = ec_tg_agent_by_chat($chat);
    $scope = $agent ? (function_exists('ec_crm_scope') ? ec_crm_scope($agent) : [(int) $agent['id']]) : [];
    if (!$s || (!in_array((int) $s['agent_id'], $scope, true) && !ec_tg_is_admin($chat))) {
        $ack('Bulunamadı');
        return;
    }
    $res = match ($op) {
        'ap' => ec_stay_approve($s),
        'rj' => ec_stay_reject($s),
        'pd' => ec_stay_mark_paid($s),
        'cy' => ec_stay_cancel($s, 'owner'),
        default => null,
    };
    if ($op === 'cx') {
        $ack();
        ec_tg_send($chat, 'Rezervasyon ' . $s['ref'] . ' (' . ec_tg_esc($s['guest_name']) . ') iptal edilsin mi? Misafire haber verilir, tarihler yeniden açılır.' . ((float) $s['paid'] > 0 ? ' Ödenen ' . ec_stay_money((float) $s['paid'], $s['currency']) . ' tutarın tamamını iade etmeniz gerekir.' : ''), [[['text' => '✖ Evet, iptal et', 'callback_data' => 'sy:cy:' . $s['id']]]]);
        return;
    }
    if ($res === null) {
        $ack();
        return;
    }
    if (is_wp_error($res)) {
        $ack(mb_substr($res->get_error_message(), 0, 180));
        if ($res->get_error_code() === 'ec_conflict') {
            ec_tg_send($chat, '⚠️ ' . ec_tg_esc($res->get_error_message()) . "\nTakvim eskiyse panelden “Yine de onayla” diyebilirsiniz.", [[['text' => '📋 Panelde aç', 'url' => ec_stay_panel_url($id)]]]);
        }
        return;
    }
    $clear();
    $msg = match ($op) {
        'ap' => '✅ ' . $s['ref'] . ' onaylandı. Tarihler takviminizde kapandı' . ((float) $res['deposit'] > 0 ? '; misafire kapora (' . ec_stay_money((float) $res['deposit'], $res['currency']) . ') ve ödeme bilgisi gönderildi. Para size ulaşınca “Kapora ödendi”ye basın.' : ' ve misafire kesin onay gönderildi.'),
        'rj' => '❌ ' . $s['ref'] . ' reddedildi; misafire nazikçe haber verildi.',
        'pd' => '💷 ' . $s['ref'] . ' kesinleşti; misafire onay e-postası gitti.',
        'cy' => '✖ ' . $s['ref'] . ' iptal edildi; tarihler yeniden açıldı.',
    };
    $ack('Tamam');
    $btn = $op === 'ap' && (float) $res['deposit'] > 0 ? [[['text' => '💷 Kapora ödendi', 'callback_data' => 'sy:pd:' . $s['id']], ['text' => '✖ İptal et', 'callback_data' => 'sy:cx:' . $s['id']]]] : [];
    ec_tg_send($chat, $msg, $btn);
}

/* ================= REST ================= */

function ec_stay_owner_row(WP_REST_Request $r, array $agent): ?array
{
    $s = ec_stay_row((int) $r->get_url_params()['id']);
    if (!$s) {
        return null;
    }
    $scope = function_exists('ec_crm_scope') ? ec_crm_scope($agent) : [(int) $agent['id']];
    return in_array((int) $s['agent_id'], $scope, true) || current_user_can('manage_options') ? $s : null;
}

function ec_stay_owner_listing(int $id, array $agent): ?array
{
    $row = ec_listing_row($id);
    if (!$row) {
        return null;
    }
    $scope = function_exists('ec_crm_scope') ? ec_crm_scope($agent) : [(int) $agent['id']];
    return in_array((int) $row['agent_id'], $scope, true) || current_user_can('manage_options') ? $row : null;
}

/** Panel verisi: günlük ilanlar + ayarları, talepler, yorumlar */
function ec_stay_dataset(array $agent, string $lang = 'tr'): array
{
    global $wpdb;
    $scope = implode(',', array_map('intval', function_exists('ec_crm_scope') ? ec_crm_scope($agent) : [(int) $agent['id']]));
    $rows = $wpdb->get_results('SELECT * FROM ' . ec_table('listings') . " WHERE agent_id IN ($scope) AND mode = 'daily' AND status NOT IN ('deleted') ORDER BY status = 'published' DESC, id DESC LIMIT 200", ARRAY_A);
    $listings = [];
    foreach ($rows as $row) {
        $p = ec_listings_present([$row], $lang)[0];
        $cfg = ec_stay_cfg((int) $row['id']);
        $unit = ec_stay_unit($row);
        $listings[] = ['id' => (int) $row['id'], 'title' => $p['title'], 'url' => $p['url'], 'status' => $row['status'], 'price' => (float) $row['price'], 'currency' => $row['currency'],
            'price_m' => ec_stay_money((float) $row['price'], $row['currency']), 'min_nights' => (int) ($row['min_nights'] ?: 1), 'cover' => $p['cover']['small'] ?? ($p['cover'] ?? null),
            'cfg' => $cfg, 'bookable' => (bool) ec_stay_bookable($row),
            'ical_in' => $unit ? (string) $unit['ical_in'] : '', 'ical_out' => $unit ? ec_unit_ical_url($unit) : '', 'ical_at' => $unit && $unit['ical_at'] ? wp_date('d.m H:i', strtotime($unit['ical_at'] . ' UTC')) : '', 'ical_err' => $unit ? (string) $unit['ical_err'] : '',
            'reviews' => ec_stay_reviews_listing((int) $row['id'], 0)];
    }
    $stays = $wpdb->get_results('SELECT * FROM ' . ec_table('stays') . " WHERE agent_id IN ($scope) ORDER BY FIELD(status,'pending','approved','confirmed','completed','cancelled','rejected','expired'), check_in, id DESC LIMIT 400", ARRAY_A);
    $revs = $wpdb->get_results('SELECT * FROM ' . ec_table('stay_reviews') . " WHERE agent_id IN ($scope) ORDER BY created_at DESC LIMIT 200", ARRAY_A);
    $sum = ['pending' => 0, 'upcoming' => 0, 'revenue_m' => '', 'nights' => 0];
    $rev = 0.0;
    foreach ($stays as $s) {
        $sum['pending'] += $s['status'] === 'pending' ? 1 : 0;
        if (in_array($s['status'], ['approved', 'confirmed'], true) && $s['check_out'] >= ec_stay_today()) {
            $sum['upcoming']++;
        }
        if (in_array($s['status'], ['confirmed', 'completed'], true) && substr($s['check_in'], 0, 4) === wp_date('Y')) {
            $rev += ec_to_gbp((float) $s['total'], $s['currency']);
            $sum['nights'] += (int) $s['nights'];
        }
    }
    $sum['revenue_m'] = ec_stay_money(round($rev), 'GBP');
    return [
        'listings' => $listings,
        'stays' => array_map(fn($s) => ec_stay_present($s, $lang), $stays),
        'reviews' => array_map(fn($r) => ['id' => (int) $r['id'], 'listing_id' => (int) $r['listing_id'], 'rating' => (int) $r['rating'], 'name' => $r['name'], 'text' => (string) $r['text'], 'reply' => (string) $r['reply'], 'status' => $r['status'], 'date' => wp_date('d.m.Y', strtotime($r['created_at'] . ' UTC'))], $revs),
        'summary' => $sum,
        'settings' => ['commission_pct' => (float) ec_stay_settings()['commission_pct'], 'expire_hours' => (int) ec_stay_settings()['expire_hours']],
    ];
}

add_action('rest_api_init', function () {
    $auth = 'ec_rest_require_agent';
    $agentOf = fn(WP_REST_Request $r) => ec_rest_agent($r) ?: (current_user_can('manage_options') ? ec_current_agent() : null);
    $json = fn(WP_REST_Request $r) => (array) ($r->get_json_params() ?: $r->get_body_params() ?: []);

    // Herkese açık: fiyat teklifi
    register_rest_route(EC_NS, '/listings/(?P<id>\d+)/quote', ['methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function (WP_REST_Request $r) {
        $row = ec_listing_row((int) $r->get_url_params()['id']);
        if (!ec_stay_bookable($row)) {
            return new WP_Error('ec_not_found', 'Online rezervasyona kapalı', ['status' => 404]);
        }
        $lang = in_array($r['lang'], EC_LANGS, true) ? $r['lang'] : 'en';
        $q = ec_stay_quote($row, (string) $r['in'], (string) $r['out'], (int) ($r['guests'] ?: 1));
        unset($q['nightly']);
        $m = fn($v) => ec_stay_money((float) $v, $q['currency']);
        if ($q['ok']) {
            $q += ['total_m' => $m($q['total']), 'nightly_total_m' => $m($q['nightly_total']), 'avg_m' => $m($q['avg']), 'cleaning_m' => $q['cleaning'] > 0 ? $m($q['cleaning']) : '', 'discount_m' => $q['discount'] > 0 ? $m($q['discount']) : '', 'deposit_m' => $q['deposit'] > 0 ? $m($q['deposit']) : ''];
        } else {
            $q['message'] = ec_stay_quote_error($q, $lang);
        }
        return $q;
    }]);
    // Herkese açık: rezervasyon talebi
    register_rest_route(EC_NS, '/listings/(?P<id>\d+)/stay', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function (WP_REST_Request $r) use ($json) {
        $in = $json($r);
        $in['lang'] = $in['lang'] ?? $r['lang'];
        $s = ec_stay_create((int) $r->get_url_params()['id'], $in);
        return is_wp_error($s) ? $s : ['ok' => true, 'ref' => $s['ref'], 'url' => ec_stay_guest_url($s), 'message' => ec_stay_gt('sent_ok', $s['lang'], $s['ref'])];
    }]);
    // Misafir işlemleri (jetonla): iptal, ödeme bildirimi, yorum
    register_rest_route(EC_NS, '/stays/(?P<id>\d+)/guest', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function (WP_REST_Request $r) use ($json) {
        $in = $json($r);
        $s = ec_stay_row((int) $r->get_url_params()['id']);
        if (!$s || !hash_equals($s['token'], (string) ($in['t'] ?? ''))) {
            return new WP_Error('ec_not_found', 'Bulunamadı', ['status' => 404]);
        }
        if (ec_rate_limited('stayg', 20, HOUR_IN_SECONDS)) {
            return new WP_Error('ec_too_many', ec_stay_gt('err_many', $s['lang']), ['status' => 429]);
        }
        switch ((string) ($in['action'] ?? '')) {
            case 'cancel':
                $res = ec_stay_cancel($s, 'guest');
                return is_wp_error($res) ? $res : ['ok' => true, 'message' => ec_stay_gt('g_cancelled', $s['lang'])];
            case 'paid':
                if ($s['status'] !== 'approved') {
                    return new WP_Error('ec_state', 'Bu rezervasyon ödeme beklemiyor', ['status' => 409]);
                }
                if (!ec_stay_has_flag($s, 'gp')) {
                    $s = ec_stay_flag($s, 'gp');
                    [$text, $btn] = ec_stay_owner_card($s, '💷 Misafir kaporayı gönderdiğini bildirdi');
                    ec_stay_notify_owner($s, $text . "\nHesabınızı kontrol edin; para geldiyse “Kapora ödendi”ye basın.", $btn, 'Kapora gönderildi ' . $s['ref'], true);
                }
                return ['ok' => true, 'message' => ec_stay_gt('g_paid_sent', $s['lang'])];
            case 'review':
                $res = ec_stay_review_create($s, (int) ($in['rating'] ?? 0), (string) ($in['text'] ?? ''));
                return is_wp_error($res) ? $res : ['ok' => true, 'message' => ec_stay_gt('rv_thanks', $s['lang'])];
        }
        return new WP_Error('ec_invalid', 'Geçersiz işlem', ['status' => 400]);
    }]);

    // Ev sahibi / emlakçı
    register_rest_route(EC_NS, '/me/stays', ['methods' => 'GET', 'permission_callback' => $auth, 'callback' => function (WP_REST_Request $r) use ($agentOf) {
        $a = $agentOf($r);
        return $a ? ec_stay_dataset($a, in_array($r['lang'], EC_LANGS, true) ? $r['lang'] : 'tr') : new WP_Error('ec_forbidden', 'Yetkisiz', ['status' => 403]);
    }]);
    register_rest_route(EC_NS, '/me/stays/cfg/(?P<id>\d+)', ['methods' => 'POST', 'permission_callback' => $auth, 'callback' => function (WP_REST_Request $r) use ($agentOf, $json) {
        $a = $agentOf($r);
        $row = $a ? ec_stay_owner_listing((int) $r->get_url_params()['id'], $a) : null;
        if (!$row) {
            return new WP_Error('ec_not_found', 'İlan bulunamadı', ['status' => 404]);
        }
        $cfg = ec_stay_cfg_save($row, $json($r));
        return is_wp_error($cfg) ? $cfg : ['ok' => true, 'cfg' => $cfg, 'bookable' => (bool) ec_stay_bookable(ec_listing_row((int) $row['id']))];
    }]);
    register_rest_route(EC_NS, '/me/stays/(?P<id>\d+)', ['methods' => 'POST', 'permission_callback' => $auth, 'callback' => function (WP_REST_Request $r) use ($agentOf, $json) {
        $a = $agentOf($r);
        $s = $a ? ec_stay_owner_row($r, $a) : null;
        if (!$s) {
            return new WP_Error('ec_not_found', 'Rezervasyon bulunamadı', ['status' => 404]);
        }
        $in = $json($r);
        $res = match ((string) ($in['action'] ?? '')) {
            'approve' => ec_stay_approve($s, !empty($in['force'])),
            'reject' => ec_stay_reject($s, (string) ($in['note'] ?? '')),
            'paid' => ec_stay_mark_paid($s, isset($in['amount']) && is_numeric($in['amount']) ? (float) $in['amount'] : null),
            'cancel' => ec_stay_cancel($s, 'owner', (string) ($in['note'] ?? '')),
            default => new WP_Error('ec_invalid', 'Geçersiz işlem', ['status' => 400]),
        };
        return is_wp_error($res) ? $res : ['ok' => true, 'stay' => ec_stay_present($res)];
    }]);
    register_rest_route(EC_NS, '/me/stays/reviews/(?P<id>\d+)', ['methods' => 'POST', 'permission_callback' => $auth, 'callback' => function (WP_REST_Request $r) use ($agentOf, $json) {
        global $wpdb;
        $a = $agentOf($r);
        $T = ec_table('stay_reviews');
        $rv = $a ? $wpdb->get_row($wpdb->prepare("SELECT * FROM $T WHERE id = %d", (int) $r->get_url_params()['id']), ARRAY_A) : null;
        $scope = $a ? (function_exists('ec_crm_scope') ? ec_crm_scope($a) : [(int) $a['id']]) : [];
        if (!$rv || !in_array((int) $rv['agent_id'], $scope, true)) {
            return new WP_Error('ec_not_found', 'Yorum bulunamadı', ['status' => 404]);
        }
        $wpdb->update($T, ['reply' => mb_substr(ec_clean_textarea((string) ($json($r)['reply'] ?? '')), 0, 1000) ?: null], ['id' => $rv['id']]);
        return ['ok' => true];
    }]);
});

/* ================= Yönetici: yorum onayı ================= */

add_action('admin_menu', function () {
    add_submenu_page('ec-listings', 'Konaklama yorumları', 'Konaklama yorumları', 'manage_options', 'ec-stay-reviews', 'ec_admin_stay_reviews');
}, 30);

function ec_admin_stay_reviews(): void
{
    global $wpdb;
    if (!current_user_can('manage_options')) {
        return;
    }
    if (!empty($_POST['ec_rv']) && check_admin_referer('ec_stay_rv')) {
        ec_stay_review_decide((int) $_POST['ec_rv'], ($_POST['d'] ?? '') === 'approved' ? 'approved' : 'rejected');
        echo '<div class="notice notice-success"><p>Kaydedildi.</p></div>';
    }
    if (isset($_POST['ec_stay_commission']) && check_admin_referer('ec_stay_rv')) {
        $o = (array) get_option('ec_stay', []);
        $o['commission_pct'] = max(0, min(30, (float) $_POST['ec_stay_commission']));
        $o['enabled'] = empty($_POST['ec_stay_enabled']) ? 0 : 1;
        update_option('ec_stay', $o, false);
        echo '<div class="notice notice-success"><p>Ayar kaydedildi.</p></div>';
    }
    $set = ec_stay_settings();
    $T = ec_table('stay_reviews');
    $rows = $wpdb->get_results("SELECT * FROM $T ORDER BY status = 'pending' DESC, created_at DESC LIMIT 200", ARRAY_A);
    $cnt = $wpdb->get_results('SELECT status, COUNT(*) n FROM ' . ec_table('stays') . ' GROUP BY status', OBJECT_K);
    echo '<div class="wrap"><h1>Online rezervasyon ve konaklama yorumları</h1>';
    echo '<p>Talepler: ' . esc_html(implode(' · ', array_map(fn($k, $v) => $k . ' ' . $v->n, array_keys($cnt), $cnt)) ?: 'henüz yok') . '</p>';
    echo '<form method="post" style="margin:12px 0;padding:12px;background:#fff;border:1px solid #ddd">';
    wp_nonce_field('ec_stay_rv');
    echo '<label><input type="checkbox" name="ec_stay_enabled" value="1" ' . checked(!empty($set['enabled']), true, false) . '> Online rezervasyon sistemi açık</label> &nbsp; ';
    echo '<label>AdaCasa hizmet bedeli (komisyon) % <input type="number" step="0.5" min="0" max="30" name="ec_stay_commission" value="' . esc_attr((string) $set['commission_pct']) . '" style="width:70px"></label> ';
    echo '<span class="description">Şimdilik 0 (komisyonsuz). Değiştirmek yalnız yeni taleplere uygulanır; kullanım şartlarını da güncellemek gerekir.</span> ';
    submit_button('Kaydet', 'secondary', 'kaydet', false);
    echo '</form><table class="widefat striped"><thead><tr><th>Tarih</th><th>İlan</th><th>Puan</th><th>Ad</th><th>Yorum</th><th>Durum</th><th></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr><td>' . esc_html(wp_date('d.m.Y', strtotime($r['created_at'] . ' UTC'))) . '</td><td>#' . (int) $r['listing_id'] . '</td><td>' . str_repeat('★', (int) $r['rating']) . '</td><td>' . esc_html($r['name']) . '</td><td>' . esc_html((string) $r['text']) . ($r['reply'] ? '<br><em>Yanıt: ' . esc_html($r['reply']) . '</em>' : '') . '</td><td>' . esc_html($r['status']) . '</td><td>';
        foreach (['approved' => 'Yayınla', 'rejected' => 'Yayınlama'] as $d => $lbl) {
            if ($r['status'] !== $d) {
                echo '<form method="post" style="display:inline">';
                wp_nonce_field('ec_stay_rv');
                echo '<input type="hidden" name="ec_rv" value="' . (int) $r['id'] . '"><input type="hidden" name="d" value="' . esc_attr($d) . '"><button class="button button-small">' . esc_html($lbl) . '</button></form> ';
            }
        }
        echo '</td></tr>';
    }
    echo $rows ? '' : '<tr><td colspan="7">Henüz yorum yok.</td></tr>';
    echo '</tbody></table></div>';
}

/* ================= Yasal metinler: kullanım şartı 6c + gizlilik maddesi (5 dil) ================= */

add_filter('ec_legal_docs', function (array $docs): array {
    if (empty($docs['terms']['html'])) {
        return $docs;
    }
    $t = [
        'tr' => '<h3>6c. Günlük kiralık online rezervasyon</h3><p>Günlük kiralık ilan sahibi, ilanında online rezervasyonu isteğe bağlı olarak açabilir. Misafirin gönderdiği talep bir rezervasyon isteğidir; ev sahibi onaylayınca rezervasyon kurulur. Konaklama sözleşmesi misafir ile ev sahibi arasında yapılır; {brand} konaklamanın tarafı, aracısı ya da garantörü değildir. {brand} ödeme almaz ve aracılık etmez: kapora ve kalan tutar doğrudan ev sahibine ödenir; ödeme bilgisi yalnızca onaylanan misafire gösterilir. {brand} şu an rezervasyonlardan komisyon ya da hizmet bedeli almaz; ileride bir bedel getirilirse ev sahiplerine en az 30 gün önce bildirilir ve yalnızca bundan sonraki rezervasyonlara uygulanır. Ev sahibi; ilandaki bilgi, fiyat, takvim ve ev kurallarının doğruluğundan, yasal izin ve vergi yükümlülüklerinden, seçtiği iptal kuralına uymaktan ve kendisinin iptal ettiği rezervasyonda alınan tutarın tamamını iade etmekten sorumludur. Takvimi Airbnb, Booking.com gibi başka kanallarla iCal ile eşitlemek ev sahibinin işidir; eşitleme gecikmesinden doğan çift rezervasyonda {brand} sorumlu değildir. Konaklamayı tamamlayan misafir değerlendirme yazabilir; değerlendirmeler yayından önce denetlenir. Kurallara aykırı davranan ev sahibinin online rezervasyon özelliği kapatılabilir.</p>',
        'en' => '<h3>6c. Online booking for holiday rentals</h3><p>The owner of a holiday rental listing may optionally switch on online booking. A guest’s request is a booking request; the booking is made when the host approves it. The accommodation contract is between the guest and the host; {brand} is not a party, intermediary or guarantor of the stay. {brand} does not take or handle payments: the deposit and the balance are paid directly to the host, and payment details are shown only to approved guests. {brand} currently charges no commission or service fee on bookings; if a fee is introduced, hosts will be told at least 30 days in advance and it will apply only to later bookings. The host is responsible for the accuracy of the listing details, prices, calendar and house rules, for any licences and taxes, for following the cancellation policy they chose, and for refunding everything received when they cancel a booking themselves. Syncing the calendar with other channels such as Airbnb or Booking.com via iCal is the host’s task; {brand} is not liable for double bookings caused by sync delays. Guests who complete a stay may write a review; reviews are moderated before publication. A host who breaks these rules may have online booking switched off.</p>',
        'ru' => '<h3>6в. Онлайн-бронирование посуточной аренды</h3><p>Владелец посуточного объявления может по желанию включить онлайн-бронирование. Заявка гостя — это запрос на бронирование; бронь создаётся после подтверждения хозяином. Договор о проживании заключается между гостем и хозяином; {brand} не является стороной, посредником или гарантом проживания. {brand} не принимает платежи и не участвует в расчётах: предоплата и остаток оплачиваются напрямую хозяину, платёжные данные показываются только подтверждённому гостю. Сейчас {brand} не берёт комиссию или сервисный сбор за бронирования; если сбор будет введён, хозяева будут уведомлены не менее чем за 30 дней, и он будет применяться только к последующим бронированиям. Хозяин отвечает за достоверность данных объявления, цен, календаря и правил дома, за разрешения и налоги, за соблюдение выбранных условий отмены и за полный возврат полученных сумм, если бронь отменяет он сам. Синхронизация календаря с другими каналами (Airbnb, Booking.com) через iCal — задача хозяина; {brand} не отвечает за двойные брони из-за задержки синхронизации. Гость после проживания может оставить отзыв; отзывы проверяются перед публикацией. Хозяину, нарушающему правила, онлайн-бронирование может быть отключено.</p>',
        'de' => '<h3>6c. Online-Buchung für Ferienunterkünfte</h3><p>Der Anbieter einer Ferienunterkunft kann die Online-Buchung freiwillig aktivieren. Die Anfrage eines Gastes ist eine Buchungsanfrage; die Buchung kommt zustande, wenn der Gastgeber sie bestätigt. Der Beherbergungsvertrag wird zwischen Gast und Gastgeber geschlossen; {brand} ist weder Partei noch Vermittler oder Garant des Aufenthalts. {brand} nimmt keine Zahlungen entgegen und wickelt keine ab: Anzahlung und Restbetrag werden direkt an den Gastgeber gezahlt; Zahlungsdaten werden nur bestätigten Gästen angezeigt. {brand} erhebt derzeit keine Provision oder Servicegebühr auf Buchungen; wird eine Gebühr eingeführt, werden Gastgeber mindestens 30 Tage vorher informiert, und sie gilt nur für spätere Buchungen. Der Gastgeber ist verantwortlich für die Richtigkeit von Inseratsangaben, Preisen, Kalender und Hausregeln, für Genehmigungen und Steuern, für die Einhaltung der gewählten Stornobedingungen und für die vollständige Rückzahlung, wenn er selbst storniert. Die Kalendersynchronisation mit anderen Kanälen wie Airbnb oder Booking.com per iCal ist Aufgabe des Gastgebers; {brand} haftet nicht für Doppelbuchungen durch Synchronisationsverzögerungen. Gäste können nach dem Aufenthalt eine Bewertung schreiben; Bewertungen werden vor der Veröffentlichung geprüft. Bei Regelverstößen kann die Online-Buchung des Gastgebers deaktiviert werden.</p>',
        'ar' => '<h3>6ج. الحجز أونلاين للإيجار اليومي</h3><p>يمكن لصاحب إعلان الإيجار اليومي تفعيل الحجز أونلاين اختيارياً. طلب الضيف هو طلب حجز، ويتم الحجز عندما يوافق عليه المضيف. عقد الإقامة يكون بين الضيف والمضيف، و{brand} ليس طرفاً ولا وسيطاً ولا ضامناً للإقامة. لا يستلم {brand} أي مدفوعات ولا يتوسط فيها: يُدفع العربون والمبلغ المتبقي مباشرة إلى المضيف، ولا تُعرض بيانات الدفع إلا للضيف الذي تمت الموافقة عليه. لا يتقاضى {brand} حالياً أي عمولة أو رسوم خدمة على الحجوزات؛ وإذا فُرضت رسوم فسيُبلَّغ المضيفون قبل 30 يوماً على الأقل وتُطبّق على الحجوزات اللاحقة فقط. المضيف مسؤول عن صحة بيانات الإعلان والأسعار والتقويم وقواعد المنزل، وعن التراخيص والضرائب، وعن الالتزام بسياسة الإلغاء التي اختارها، وعن رد كامل المبلغ المستلم إذا ألغى الحجز بنفسه. مزامنة التقويم مع قنوات أخرى مثل Airbnb وBooking.com عبر iCal مسؤولية المضيف، ولا يتحمل {brand} مسؤولية الحجز المزدوج الناتج عن تأخر المزامنة. يمكن للضيف كتابة تقييم بعد انتهاء الإقامة، وتُراجع التقييمات قبل نشرها. يجوز إيقاف الحجز أونلاين للمضيف المخالف لهذه القواعد.</p>',
    ];
    foreach ($t as $l => $html) {
        if (!empty($docs['terms']['html'][$l]) && !str_contains($docs['terms']['html'][$l], 'ec-stay')) {
            $docs['terms']['html'][$l] = preg_replace('/<h2>7\./u', str_replace('<h3>', '<h3 id="ec-stay">', $html) . "\n\n<h2>7.", $docs['terms']['html'][$l], 1);
        }
    }
    return $docs;
}, 21);

add_filter('ec_legal_docs', function (array $docs): array {
    if (empty($docs['privacy']['html'])) {
        return $docs;
    }
    $t = [
        'tr' => '<li id="ec-stay-p"><b>Günlük kiralık rezervasyon talepleri:</b> misafirin adı, telefonu, e-postası, tarihler, kişi sayısı ve mesajı ilan sahibine (Telegram, e-posta ve panel üzerinden) iletilir ve rezervasyonun yürütülmesi için saklanır. Onaylanan misafire ev sahibinin adı, telefonu ve ödeme bilgisi gösterilir. {brand} kart bilgisi toplamaz ve ödeme almaz. Konaklama sonrası yazılan değerlendirmede yalnızca adın baş kısmı ve soyadın ilk harfi gösterilir. Kayıtlar, konaklama bittikten sonra en fazla 2 yıl saklanır.</li>',
        'en' => '<li id="ec-stay-p"><b>Holiday rental booking requests:</b> the guest’s name, phone, email, dates, number of guests and message are passed to the listing owner (via Telegram, email and the dashboard) and stored to handle the booking. Approved guests are shown the host’s name, phone and payment details. {brand} does not collect payment card data and does not take payments. Reviews written after a stay show only the first name and the initial of the surname. Records are kept for up to 2 years after the stay.</li>',
        'ru' => '<li id="ec-stay-p"><b>Заявки на посуточное бронирование:</b> имя, телефон, e-mail гостя, даты, число гостей и сообщение передаются владельцу объявления (через Telegram, e-mail и личный кабинет) и хранятся для исполнения брони. Подтверждённому гостю показываются имя, телефон и платёжные данные хозяина. {brand} не собирает данные платёжных карт и не принимает платежи. В отзыве после проживания показываются только имя и первая буква фамилии. Записи хранятся не более 2 лет после проживания.</li>',
        'de' => '<li id="ec-stay-p"><b>Buchungsanfragen für Ferienunterkünfte:</b> Name, Telefon, E-Mail des Gastes, Reisedaten, Personenzahl und Nachricht werden an den Anbieter (per Telegram, E-Mail und Konto) übermittelt und zur Abwicklung der Buchung gespeichert. Bestätigte Gäste sehen Name, Telefon und Zahlungsdaten des Gastgebers. {brand} erhebt keine Kartendaten und nimmt keine Zahlungen entgegen. In Bewertungen nach dem Aufenthalt werden nur Vorname und Anfangsbuchstabe des Nachnamens angezeigt. Die Daten werden höchstens 2 Jahre nach dem Aufenthalt gespeichert.</li>',
        'ar' => '<li id="ec-stay-p"><b>طلبات حجز الإيجار اليومي:</b> يُرسل اسم الضيف وهاتفه وبريده الإلكتروني والتواريخ وعدد الضيوف ورسالته إلى صاحب الإعلان (عبر تيليغرام والبريد الإلكتروني ولوحة التحكم) وتُحفظ لتنفيذ الحجز. يرى الضيف الذي تمت الموافقة عليه اسم المضيف وهاتفه وبيانات الدفع. لا يجمع {brand} بيانات بطاقات الدفع ولا يستلم مدفوعات. في التقييم بعد الإقامة يُعرض الاسم الأول والحرف الأول من اسم العائلة فقط. تُحفظ السجلات لمدة أقصاها سنتان بعد الإقامة.</li>',
    ];
    foreach ($t as $l => $li) {
        $h = $docs['privacy']['html'][$l] ?? '';
        if (!$h || str_contains($h, 'ec-stay-p')) {
            continue;
        }
        $pos = strpos($h, '<li id="ec-mls-p">');
        $end = $pos !== false ? strpos($h, '</li>', $pos) : false;
        if ($end !== false) {
            $docs['privacy']['html'][$l] = substr_replace($h, "\n" . $li, $end + 5, 0);
        }
    }
    return $docs;
}, 21);

/* Saklama: konaklamadan 2 yıl sonra misafir kişisel verileri silinir (tutar/kod/tarih istatistik için kalır). Günde bir kez. */
add_action('ec_crm_hourly', function (): void {
    if (get_transient('ec_stay_retention')) {
        return;
    }
    set_transient('ec_stay_retention', 1, DAY_IN_SECONDS);
    global $wpdb;
    $cut = wp_date('Y-m-d', time() - 730 * DAY_IN_SECONDS);
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('stays') . " SET guest_name = '—', guest_phone = NULL, guest_email = NULL, message = NULL, note = NULL, ip_hash = NULL WHERE check_out < %s AND guest_name <> '—'", $cut));
    $wpdb->query($wpdb->prepare('UPDATE ' . ec_table('stay_reviews') . " r JOIN " . ec_table('stays') . " s ON s.id = r.stay_id SET r.status = IF(r.status = 'approved', r.status, 'rejected') WHERE s.check_out < %s AND r.status = 'pending'", $cut));
}, 30);
