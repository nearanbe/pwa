<?php
/**
 * CRM Pro (1.28): kira takibi ve günlük kiralık takvimi (Premium).
 *
 * Kira takibi (rentals + rent_payments): sözleşme (kiracı, ev sahibi, kira, ödeme günü, başlangıç/bitiş, depozito,
 * yönetim komisyonu), aylık tahsilat defteri, gecikme uyarıları (ödeme günü ve 3 gün gecikmede emlakçıya bildirim +
 * kiracıya kendi dilinde hazır WhatsApp hatırlatması), sözleşme bitişine 60 ve 30 gün kala uyarı,
 * ev sahibine yıllık/aylık özet (tahsilat, komisyon, net) WhatsApp metni.
 *
 * Günlük kiralık takvimi (units + bookings): ev/oda başına rezervasyonlar, çakışma kontrolü, Airbnb / Booking.com
 * iCal içe aktarma (saatlik) ve dışa aktarma bağlantısı (/?ec_ical=…), giriş-çıkış hatırlatması (sabah özeti),
 * günlük ilanın sayfasında dolu günler (yalnız tarih; misafir bilgisi gösterilmez).
 */

if (!defined('ABSPATH')) {
    exit;
}

function ec_rent_today(): string
{
    return wp_date('Y-m-d');
}

function ec_rent_due_date(string $period, int $day): string
{
    $dim = (int) wp_date('t', strtotime($period . '-01 12:00:00'));
    return $period . '-' . str_pad((string) min(max(1, $day), $dim), 2, '0', STR_PAD_LEFT);
}

function ec_rent_periods(array $r, int $max = 24): array
{
    $start = $r['start_date'] ?: get_date_from_gmt($r['created_at'], 'Y-m-d');
    $cur = substr(ec_rent_today(), 0, 7);
    $last = $r['end_date'] && substr($r['end_date'], 0, 7) < $cur ? substr($r['end_date'], 0, 7) : $cur;
    if ($r['status'] === 'ended' && $r['end_date']) {
        $last = min($last, substr($r['end_date'], 0, 7));
    }
    $out = [];
    $p = substr($start, 0, 7);
    while ($p <= $last && count($out) < 240) {
        $out[] = $p;
        $p = wp_date('Y-m', strtotime($p . '-01 12:00:00 +1 month'));
    }
    return array_slice($out, -$max);
}

function ec_rent_lang_text(string $key, string $lang, ...$a): string
{
    $t = [
        'remind' => [
            'tr' => 'Merhaba %1$s, %2$s için %3$s dönemi kirası (%4$s) %5$s tarihinde ödenecekti. Ödemeyi yaptıysanız bilgi verebilir misiniz? Teşekkürler.',
            'en' => 'Hello %1$s, the rent for %2$s for %3$s (%4$s) was due on %5$s. If you have already paid, could you please let me know? Thank you.',
            'ru' => 'Здравствуйте, %1$s! Арендная плата за %2$s за период %3$s (%4$s) была к оплате %5$s. Если вы уже оплатили, сообщите, пожалуйста. Спасибо.',
            'de' => 'Hallo %1$s, die Miete für %2$s für %3$s (%4$s) war am %5$s fällig. Falls Sie bereits bezahlt haben, geben Sie mir bitte kurz Bescheid. Danke.',
            'ar' => 'مرحباً %1$s، كان إيجار %2$s عن فترة %3$s (%4$s) مستحقاً بتاريخ %5$s. إذا كنت قد دفعت، يرجى إعلامي. شكراً.',
        ],
        'soon' => [
            'tr' => 'Merhaba %1$s, %2$s için %3$s dönemi kirası (%4$s) %5$s tarihinde ödenecek. Hatırlatma amaçlıdır, iyi günler.',
            'en' => 'Hello %1$s, a friendly reminder: the rent for %2$s for %3$s (%4$s) is due on %5$s. Have a nice day.',
            'ru' => 'Здравствуйте, %1$s! Напоминаем: арендная плата за %2$s за %3$s (%4$s) — до %5$s. Хорошего дня.',
            'de' => 'Hallo %1$s, kurze Erinnerung: Die Miete für %2$s für %3$s (%4$s) ist am %5$s fällig. Schönen Tag.',
            'ar' => 'مرحباً %1$s، للتذكير: إيجار %2$s عن %3$s (%4$s) مستحق بتاريخ %5$s. يوماً سعيداً.',
        ],
    ];
    return vsprintf($t[$key][$lang] ?? $t[$key]['en'], $a);
}

function ec_rent_period_name(string $period, string $lang = 'tr'): string
{
    $months = [
        'tr' => ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'ru' => ['январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь'],
        'de' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
        'ar' => ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
    ];
    [$y, $m] = explode('-', $period);
    return ($months[$lang] ?? $months['en'])[(int) $m - 1] . ' ' . $y;
}

/** Sözleşme + tahsilat durumu */
function ec_rental_present(array $r): array
{
    global $wpdb;
    $pays = [];
    foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('rent_payments') . ' WHERE rental_id = %d ORDER BY period', $r['id']), ARRAY_A) as $p) {
        $pays[$p['period']] = $p;
    }
    $amt = (float) $r['amount'];
    $today = ec_rent_today();
    $rows = [];
    $owed = 0.0;
    foreach (ec_rent_periods($r) as $per) {
        $due = ec_rent_due_date($per, (int) $r['due_day']);
        $paid = isset($pays[$per]) ? (float) $pays[$per]['amount'] : 0.0;
        $st = $paid >= $amt - 0.009 ? 'paid' : ($paid > 0 ? 'partial' : ($due < $today ? 'overdue' : ($due === $today ? 'today' : 'upcoming')));
        if ($st !== 'paid' && $due <= $today) {
            $owed += $amt - $paid;
        }
        $rows[] = ['period' => $per, 'name' => ec_rent_period_name($per), 'due' => wp_date('d.m.Y', strtotime($due . ' 12:00:00')), 'due_raw' => $due, 'paid' => $paid,
            'paid_on' => isset($pays[$per]) && $pays[$per]['paid_on'] ? wp_date('d.m.Y', strtotime($pays[$per]['paid_on'] . ' 12:00:00')) : '', 'method' => $pays[$per]['method'] ?? '',
            'note' => $pays[$per]['note'] ?? '', 'status' => $st,
            'late_days' => $st !== 'paid' && $due < $today ? (int) floor((strtotime($today) - strtotime($due)) / DAY_IN_SECONDS) : 0];
    }
    $curPer = substr($today, 0, 7);
    $oldestLate = null;
    foreach ($rows as $x) {
        if (in_array($x['status'], ['overdue', 'partial', 'today'], true) && $x['due_raw'] <= $today) {
            $oldestLate = $x;
            break;
        }
    }
    // Sonraki ödeme günü
    $next = ec_rent_due_date($curPer, (int) $r['due_day']);
    $curRow = array_values(array_filter($rows, fn($x) => $x['period'] === $curPer))[0] ?? null;
    if ($curRow && $curRow['status'] === 'paid') {
        $next = ec_rent_due_date(wp_date('Y-m', strtotime($curPer . '-01 12:00:00 +1 month')), (int) $r['due_day']);
    }
    $endsIn = $r['end_date'] ? (int) floor((strtotime($r['end_date'] . ' 12:00:00') - strtotime($today . ' 12:00:00')) / DAY_IN_SECONDS) : null;
    $state = $r['status'] === 'ended' ? 'ended' : ($oldestLate ? ($oldestLate['status'] === 'today' ? 'today' : 'overdue') : ((strtotime($next) - strtotime($today)) / DAY_IN_SECONDS <= 3 ? 'soon' : 'ok'));
    $lang = in_array($r['tenant_lang'], EC_LANGS, true) ? $r['tenant_lang'] : 'tr';
    $money = ec_crm_money($amt, $r['currency']);
    $wa = preg_replace('/\D/', '', (string) $r['tenant_phone']);
    $remind = '';
    if ($wa && $r['status'] !== 'ended') {
        $p = $oldestLate ?: ['period' => substr($next, 0, 7), 'due_raw' => $next];
        $txt = ec_rent_lang_text($oldestLate ? 'remind' : 'soon', $lang, trim(explode(' ', (string) $r['tenant_name'])[0] ?? ''), $r['title'], ec_rent_period_name($p['period'], $lang), $money, wp_date('d.m.Y', strtotime($p['due_raw'] . ' 12:00:00')));
        $remind = 'https://wa.me/' . $wa . '?text=' . rawurlencode($txt);
    }
    return [
        'id' => (int) $r['id'], 'agent_id' => (int) $r['agent_id'], 'listing_id' => $r['listing_id'] ? (int) $r['listing_id'] : null, 'title' => $r['title'],
        'tenant_name' => (string) $r['tenant_name'], 'tenant_phone' => (string) $r['tenant_phone'], 'tenant_lang' => $lang,
        'owner_name' => (string) $r['owner_name'], 'owner_phone' => (string) $r['owner_phone'],
        'amount' => $amt, 'currency' => $r['currency'], 'money' => $money, 'due_day' => (int) $r['due_day'],
        'start_date' => (string) $r['start_date'], 'end_date' => (string) $r['end_date'],
        'deposit' => $r['deposit'] !== null ? (float) $r['deposit'] : null, 'deposit_money' => $r['deposit'] !== null ? ec_crm_money((float) $r['deposit'], $r['currency']) : '',
        'deposit_status' => $r['deposit_status'], 'fee_pct' => $r['fee_pct'] !== null ? (float) $r['fee_pct'] : null,
        'status' => $r['status'], 'notes' => (string) $r['notes'],
        'state' => $state, 'owed' => round($owed, 2), 'owed_money' => $owed > 0 ? ec_crm_money($owed, $r['currency']) : '',
        'late_days' => $oldestLate['late_days'] ?? 0, 'next_due' => wp_date('d.m.Y', strtotime($next . ' 12:00:00')),
        'ends_in' => $endsIn, 'end' => $r['end_date'] ? wp_date('d.m.Y', strtotime($r['end_date'] . ' 12:00:00')) : '',
        'periods' => array_reverse($rows), 'remind_wa' => $remind,
        'owner_wa' => ($o = preg_replace('/\D/', '', (string) $r['owner_phone'])) ? 'https://wa.me/' . $o : '',
    ];
}

function ec_rental_row(int $id, array $agent): ?array
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('rentals') . " WHERE id = %d AND agent_id IN ($in)", $id), ARRAY_A) ?: null;
}

function ec_rentals_list(array $agent): array
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    $rows = $wpdb->get_results('SELECT * FROM ' . ec_table('rentals') . " WHERE agent_id IN ($in) ORDER BY status = 'ended', title LIMIT 500", ARRAY_A);
    $out = array_map('ec_rental_present', $rows);
    $rank = ['overdue' => 0, 'today' => 1, 'soon' => 2, 'ok' => 3, 'ended' => 4];
    usort($out, fn($a, $b) => ($rank[$a['state']] <=> $rank[$b['state']]) ?: strcmp($a['title'], $b['title']));
    $sum = ['active' => 0, 'monthly_gbp' => 0.0, 'owed_gbp' => 0.0, 'overdue' => 0, 'fee_gbp' => 0.0, 'deposits_gbp' => 0.0];
    foreach ($out as $r) {
        if ($r['status'] === 'ended') {
            continue;
        }
        $sum['active']++;
        $sum['monthly_gbp'] += ec_to_gbp($r['amount'], $r['currency']);
        $sum['owed_gbp'] += ec_to_gbp($r['owed'], $r['currency']);
        $sum['fee_gbp'] += $r['fee_pct'] ? ec_to_gbp($r['amount'] * $r['fee_pct'] / 100, $r['currency']) : 0;
        $sum['deposits_gbp'] += $r['deposit'] && $r['deposit_status'] === 'held' ? ec_to_gbp($r['deposit'], $r['currency']) : 0;
        $sum['overdue'] += $r['state'] === 'overdue' ? 1 : 0;
    }
    foreach (['monthly_gbp', 'owed_gbp', 'fee_gbp', 'deposits_gbp'] as $k) {
        $sum[$k] = round($sum[$k]);
    }
    return ['rentals' => $out, 'summary' => $sum];
}

/** @return int|WP_Error */
function ec_rental_save(array $agent, array $in, ?array $row = null)
{
    global $wpdb;
    $title = mb_substr(sanitize_text_field((string) ($in['title'] ?? ($row['title'] ?? ''))), 0, 190);
    $lid = (int) ($in['listing_id'] ?? ($row['listing_id'] ?? 0));
    if ($lid && (!($l = ec_listing_row($lid)) || !in_array((int) $l['agent_id'], ec_crm_scope($agent), true))) {
        $lid = 0;
    }
    if ($title === '' && $lid && ($l = ec_listing_row($lid))) {
        $title = '#' . $lid . ' ' . (ec_listings_present([$l], 'tr')[0]['title'] ?? '');
    }
    $amount = (float) ec_crm_num($in['amount'] ?? ($row['amount'] ?? 0));
    if ($title === '' || $amount <= 0) {
        return new WP_Error('ec_invalid', 'Mülk adı ve kira tutarı zorunlu', ['status' => 400, 'fields' => array_filter(['title' => $title === '' ? 'zorunlu' : null, 'amount' => $amount <= 0 ? 'zorunlu' : null])]);
    }
    $date = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : null;
    $num = fn($v) => ec_crm_num($v);
    $d = [
        'title' => $title, 'listing_id' => $lid ?: null,
        'tenant_name' => mb_substr(sanitize_text_field((string) ($in['tenant_name'] ?? '')), 0, 120) ?: null,
        'tenant_phone' => mb_substr(preg_replace('/[^0-9+ ()-]/', '', (string) ($in['tenant_phone'] ?? '')), 0, 40) ?: null,
        'tenant_lang' => in_array($in['tenant_lang'] ?? '', EC_LANGS, true) ? $in['tenant_lang'] : 'tr',
        'owner_name' => mb_substr(sanitize_text_field((string) ($in['owner_name'] ?? '')), 0, 120) ?: null,
        'owner_phone' => mb_substr(preg_replace('/[^0-9+ ()-]/', '', (string) ($in['owner_phone'] ?? '')), 0, 40) ?: null,
        'amount' => $amount, 'currency' => in_array($in['currency'] ?? '', EC_CURRENCIES, true) ? $in['currency'] : 'GBP',
        'due_day' => max(1, min(31, (int) ($in['due_day'] ?? 1))),
        'start_date' => $date($in['start_date'] ?? '') ?: ($row['start_date'] ?? ec_rent_today()), 'end_date' => $date($in['end_date'] ?? ''),
        'deposit' => $num($in['deposit'] ?? null), 'deposit_status' => in_array($in['deposit_status'] ?? '', ['held', 'returned', 'none', 'owner'], true) ? $in['deposit_status'] : 'held',
        'fee_pct' => ($f = $num($in['fee_pct'] ?? null)) ? min($f, 100) : null,
        'notes' => mb_substr(ec_clean_textarea((string) ($in['notes'] ?? '')), 0, 2000),
        'status' => ($in['status'] ?? '') === 'ended' ? 'ended' : 'active',
        'updated_at' => ec_now(),
    ];
    if ($row) {
        $wpdb->update(ec_table('rentals'), $d, ['id' => $row['id']]);
        return (int) $row['id'];
    }
    $wpdb->insert(ec_table('rentals'), $d + ['agent_id' => (int) $agent['id'], 'created_at' => ec_now()]);
    return (int) $wpdb->insert_id;
}

function ec_rental_pay(array $r, array $in)
{
    global $wpdb;
    $per = preg_match('/^\d{4}-\d{2}$/', (string) ($in['period'] ?? '')) ? $in['period'] : substr(ec_rent_today(), 0, 7);
    $t = ec_table('rent_payments');
    if (!empty($in['delete'])) {
        $wpdb->delete($t, ['rental_id' => $r['id'], 'period' => $per]);
        return true;
    }
    $amt = isset($in['amount']) && $in['amount'] !== '' ? (float) ec_crm_num($in['amount']) : (float) $r['amount'];
    $on = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['paid_on'] ?? '')) ? $in['paid_on'] : ec_rent_today();
    $wpdb->query($wpdb->prepare(
        'INSERT INTO ' . $t . ' (rental_id, period, amount, paid_on, method, note, created_at) VALUES (%d, %s, %f, %s, %s, %s, %s)
         ON DUPLICATE KEY UPDATE amount = VALUES(amount), paid_on = VALUES(paid_on), method = VALUES(method), note = VALUES(note)',
        $r['id'], $per, $amt, $on, in_array($in['method'] ?? '', ['cash', 'bank', 'card', 'other'], true) ? $in['method'] : 'bank',
        mb_substr(sanitize_text_field((string) ($in['note'] ?? '')), 0, 255), ec_now()
    ));
    return true;
}

/** Ev sahibine özet (WhatsApp metni): seçilen yılın tahsilatları, komisyon ve net */
function ec_rental_owner_summary(array $r, string $year): array
{
    $p = ec_rental_present($r);
    $lines = [];
    $tot = 0.0;
    foreach (array_reverse($p['periods']) as $x) {
        if (substr($x['period'], 0, 4) !== $year) {
            continue;
        }
        $tot += $x['paid'];
        $lines[] = ($x['status'] === 'paid' ? '✅ ' : ($x['paid'] > 0 ? '🟡 ' : '⏳ ')) . $x['name'] . ': ' . ($x['paid'] > 0 ? ec_crm_money($x['paid'], $r['currency']) . ($x['paid_on'] ? ' (' . $x['paid_on'] . ')' : '') : 'bekleniyor');
    }
    $fee = $p['fee_pct'] ? round($tot * $p['fee_pct'] / 100, 2) : 0.0;
    $txt = 'Sayın ' . ($p['owner_name'] ?: 'mülk sahibimiz') . ",\n" . $p['title'] . ' — ' . $year . " kira özeti:\n\n" . implode("\n", $lines)
        . "\n\nToplam tahsilat: " . ec_crm_money($tot, $r['currency'])
        . ($fee ? "\nYönetim ücreti (%" . rtrim(rtrim(number_format($p['fee_pct'], 2, ',', ''), '0'), ',') . '): ' . ec_crm_money($fee, $r['currency']) . "\nSize net: " . ec_crm_money($tot - $fee, $r['currency']) : '')
        . ($p['deposit'] ? "\nDepozito: " . $p['deposit_money'] . ' (' . ['held' => 'bizde', 'owner' => 'sizde', 'returned' => 'iade edildi', 'none' => 'yok'][$p['deposit_status']] . ')' : '')
        . ($p['end'] ? "\nSözleşme bitişi: " . $p['end'] : '');
    return ['text' => $txt, 'wa' => $p['owner_wa'] ? $p['owner_wa'] . '?text=' . rawurlencode($txt) : '', 'total' => $tot, 'fee' => $fee];
}

/* ================= Günlük kiralık takvimi ================= */

function ec_unit_row(int $id, array $agent): ?array
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('units') . " WHERE id = %d AND agent_id IN ($in)", $id), ARRAY_A) ?: null;
}

function ec_unit_ical_urls(string $s): array
{
    $out = [];
    foreach (preg_split('/[\s,]+/', $s) as $u) {
        $u = trim(str_replace('webcal://', 'https://', $u));
        if ($u !== '' && wp_http_validate_url($u) && str_starts_with($u, 'https://')) {
            $out[] = esc_url_raw($u);
        }
    }
    return array_slice(array_values(array_unique($out)), 0, 5);
}

function ec_unit_save(array $agent, array $in, ?array $row = null)
{
    global $wpdb;
    $lid = (int) ($in['listing_id'] ?? 0);
    if ($lid && (!($l = ec_listing_row($lid)) || !in_array((int) $l['agent_id'], ec_crm_scope($agent), true))) {
        $lid = 0;
    }
    $name = mb_substr(sanitize_text_field((string) ($in['name'] ?? '')), 0, 120);
    if ($name === '' && $lid && ($l = ec_listing_row($lid))) {
        $name = '#' . $lid . ' ' . (ec_listings_present([$l], 'tr')[0]['title'] ?? '');
    }
    if ($name === '') {
        return new WP_Error('ec_invalid', 'Ev / oda adı zorunlu', ['status' => 400, 'fields' => ['name' => 'zorunlu']]);
    }
    $d = ['name' => $name, 'listing_id' => $lid ?: null, 'ical_in' => implode("\n", ec_unit_ical_urls((string) ($in['ical_in'] ?? '')))];
    if ($row) {
        if ($d['ical_in'] !== (string) $row['ical_in']) {
            $d['ical_at'] = null;
        }
        $wpdb->update(ec_table('units'), $d, ['id' => $row['id']]);
        $id = (int) $row['id'];
    } else {
        $wpdb->insert(ec_table('units'), $d + ['agent_id' => (int) $agent['id'], 'token' => wp_generate_password(24, false), 'created_at' => ec_now()]);
        $id = (int) $wpdb->insert_id;
    }
    if ($d['ical_in']) {
        ec_unit_ical_import(ec_unit_row($id, $agent));
    }
    return $id;
}

function ec_unit_ical_url(array $u): string
{
    return add_query_arg('ec_ical', $u['token'], home_url('/'));
}

function ec_booking_present(array $b): array
{
    return [
        'id' => (int) $b['id'], 'unit_id' => (int) $b['unit_id'], 'guest_name' => (string) $b['guest_name'], 'guest_phone' => (string) $b['guest_phone'],
        'in' => $b['check_in'], 'out' => $b['check_out'], 'nights' => (int) round((strtotime($b['check_out']) - strtotime($b['check_in'])) / DAY_IN_SECONDS),
        'price' => $b['price'] !== null ? (float) $b['price'] : null, 'currency' => $b['currency'] ?: 'GBP', 'money' => $b['price'] !== null ? ec_crm_money((float) $b['price'], $b['currency'] ?: 'GBP') : '',
        'source' => $b['source'], 'note' => (string) $b['note'], 'external' => !empty($b['ext_uid']),
        'wa' => ($w = preg_replace('/\D/', '', (string) $b['guest_phone'])) ? 'https://wa.me/' . $w : '',
    ];
}

function ec_units_calendar(array $agent, string $month): array
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        $month = substr(ec_rent_today(), 0, 7);
    }
    $from = $month . '-01';
    $to = wp_date('Y-m-d', strtotime($from . ' 12:00:00 +1 month'));
    $units = $wpdb->get_results('SELECT * FROM ' . ec_table('units') . " WHERE agent_id IN ($in) ORDER BY name", ARRAY_A);
    $out = [];
    $sum = ['nights' => 0, 'revenue_gbp' => 0.0, 'bookings' => 0];
    $days = (int) wp_date('t', strtotime($from . ' 12:00:00'));
    foreach ($units as $u) {
        $bs = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('bookings') . ' WHERE unit_id = %d AND check_in < %s AND check_out > %s ORDER BY check_in', $u['id'], $to, $from), ARRAY_A);
        $nights = 0;
        foreach ($bs as $b) {
            $s = max(strtotime($b['check_in']), strtotime($from));
            $e = min(strtotime($b['check_out']), strtotime($to));
            $nights += max(0, (int) round(($e - $s) / DAY_IN_SECONDS));
            if ($b['price'] !== null && $b['check_in'] >= $from && $b['check_in'] < $to) {
                $sum['revenue_gbp'] += ec_to_gbp((float) $b['price'], $b['currency'] ?: 'GBP');
            }
        }
        $sum['nights'] += $nights;
        $sum['bookings'] += count($bs);
        $out[] = [
            'id' => (int) $u['id'], 'name' => $u['name'], 'listing_id' => $u['listing_id'] ? (int) $u['listing_id'] : null,
            'ical_in' => (string) $u['ical_in'], 'ical_out' => ec_unit_ical_url($u), 'ical_at' => ec_crm_local($u['ical_at']), 'ical_err' => (string) $u['ical_err'],
            'occupancy' => $days ? (int) round(100 * min($nights, $days) / $days) : 0, 'nights' => $nights,
            'bookings' => array_map('ec_booking_present', $bs),
        ];
    }
    $sum['revenue_gbp'] = round($sum['revenue_gbp']);
    $sum['occupancy'] = $units ? (int) round(100 * $sum['nights'] / max(1, $days * count($units))) : 0;
    return ['month' => $month, 'days' => $days, 'first_dow' => (int) wp_date('N', strtotime($from . ' 12:00:00')), 'units' => $out, 'summary' => $sum, 'today' => ec_rent_today()];
}

/** Çakışan rezervasyonlar */
function ec_booking_conflicts(int $unit_id, string $in, string $out, int $except = 0): array
{
    global $wpdb;
    return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('bookings') . ' WHERE unit_id = %d AND id <> %d AND check_in < %s AND check_out > %s', $unit_id, $except, $out, $in), ARRAY_A);
}

function ec_booking_save(array $unit, array $in, ?array $row = null)
{
    global $wpdb;
    $ci = (string) ($in['in'] ?? '');
    $co = (string) ($in['out'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ci) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $co) || $co <= $ci) {
        return new WP_Error('ec_invalid', 'Giriş ve çıkış tarihini kontrol edin (çıkış girişten sonra olmalı)', ['status' => 400]);
    }
    if (empty($in['force']) && ($c = ec_booking_conflicts((int) $unit['id'], $ci, $co, (int) ($row['id'] ?? 0)))) {
        $c = $c[0];
        return new WP_Error('ec_conflict', 'Bu tarihlerde başka rezervasyon var: ' . ($c['guest_name'] ?: ucfirst($c['source'])) . ' (' . wp_date('d.m', strtotime($c['check_in'])) . ' – ' . wp_date('d.m', strtotime($c['check_out'])) . ')', ['status' => 409, 'conflict' => true]);
    }
    $price = ec_crm_num($in['price'] ?? null);
    $d = [
        'guest_name' => mb_substr(sanitize_text_field((string) ($in['guest_name'] ?? '')), 0, 120) ?: null,
        'guest_phone' => mb_substr(preg_replace('/[^0-9+ ()-]/', '', (string) ($in['guest_phone'] ?? '')), 0, 40) ?: null,
        'check_in' => $ci, 'check_out' => $co, 'price' => $price ?: null,
        'currency' => in_array($in['currency'] ?? '', EC_CURRENCIES, true) ? $in['currency'] : 'GBP',
        'source' => in_array($in['source'] ?? '', ['direct', 'adacasa', 'airbnb', 'booking', 'agent', 'other'], true) ? $in['source'] : 'direct',
        'note' => mb_substr(sanitize_text_field((string) ($in['note'] ?? '')), 0, 500) ?: null,
    ];
    if ($row) {
        if ($row['ext_uid']) {
            unset($d['check_in'], $d['check_out'], $d['source']); // içe aktarılan tarih değişmez (kaynağında değişir)
        }
        $wpdb->update(ec_table('bookings'), $d, ['id' => $row['id']]);
        return (int) $row['id'];
    }
    $wpdb->insert(ec_table('bookings'), $d + ['unit_id' => (int) $unit['id'], 'created_at' => ec_now()]);
    return (int) $wpdb->insert_id;
}

/* ---- iCal ---- */

function ec_ical_parse(string $ics): array
{
    $ics = preg_replace("/\r?\n[ \t]/", '', str_replace("\r\n", "\n", $ics)); // satır katlama
    $out = [];
    if (!preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $ics, $m)) {
        return [];
    }
    foreach ($m[1] as $ev) {
        $get = function (string $k) use ($ev) {
            return preg_match('/^' . $k . '(?:;[^:\n]*)?:(.*)$/m', $ev, $x) ? trim($x[1]) : '';
        };
        $ds = $get('DTSTART');
        $de = $get('DTEND');
        if (!preg_match('/^(\d{4})(\d{2})(\d{2})/', $ds, $a)) {
            continue;
        }
        $in = "$a[1]-$a[2]-$a[3]";
        $outD = preg_match('/^(\d{4})(\d{2})(\d{2})/', $de, $b) ? "$b[1]-$b[2]-$b[3]" : wp_date('Y-m-d', strtotime($in . ' 12:00:00 +1 day'));
        if ($outD <= $in) {
            $outD = wp_date('Y-m-d', strtotime($in . ' 12:00:00 +1 day'));
        }
        $out[] = ['uid' => mb_substr($get('UID') ?: md5($ds . $de), 0, 160), 'in' => $in, 'out' => $outD, 'summary' => mb_substr(str_replace(['\\,', '\\n', '\\;'], [',', ' ', ';'], $get('SUMMARY')), 0, 120)];
    }
    return $out;
}

function ec_unit_ical_import(?array $u): array
{
    global $wpdb;
    if (!$u || !$u['ical_in']) {
        return ['added' => 0, 'removed' => 0];
    }
    $added = 0;
    $removed = 0;
    $errs = [];
    $t = ec_table('bookings');
    foreach (ec_unit_ical_urls((string) $u['ical_in']) as $url) {
        $res = wp_safe_remote_get($url, ['timeout' => 20, 'redirection' => 3, 'limit_response_size' => 2 * MB_IN_BYTES, 'user-agent' => 'AdaCasa-Takvim/1.0']);
        $host = (string) wp_parse_url($url, PHP_URL_HOST);
        if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200 || !str_contains((string) wp_remote_retrieve_body($res), 'BEGIN:VCALENDAR')) {
            $errs[] = $host . ': okunamadı';
            continue;
        }
        $src = str_contains($host, 'airbnb') ? 'airbnb' : (str_contains($host, 'booking.com') ? 'booking' : 'other');
        $pre = substr(md5($url), 0, 6) . ':';
        $seen = [];
        foreach (ec_ical_parse((string) wp_remote_retrieve_body($res)) as $ev) {
            if ($ev['out'] < wp_date('Y-m-d', strtotime('-60 days'))) {
                continue;
            }
            $uid = $pre . $ev['uid'];
            $seen[] = $uid;
            $ex = $wpdb->get_row($wpdb->prepare("SELECT id, check_in, check_out FROM $t WHERE unit_id = %d AND ext_uid = %s", $u['id'], $uid), ARRAY_A);
            $note = $ev['summary'] && !preg_match('/^(reserved|not available|closed|blocked|airbnb \(not available\))$/i', $ev['summary']) ? $ev['summary'] : null;
            if ($ex) {
                if ($ex['check_in'] !== $ev['in'] || $ex['check_out'] !== $ev['out']) {
                    $wpdb->update($t, ['check_in' => $ev['in'], 'check_out' => $ev['out']], ['id' => $ex['id']]);
                }
                continue;
            }
            $wpdb->insert($t, ['unit_id' => $u['id'], 'check_in' => $ev['in'], 'check_out' => $ev['out'], 'source' => $src, 'ext_uid' => $uid, 'note' => $note, 'created_at' => ec_now()]);
            $added++;
        }
        // Kaynağında iptal edilenler (gelecekteki) silinir
        $old = $wpdb->get_results($wpdb->prepare("SELECT id, ext_uid FROM $t WHERE unit_id = %d AND ext_uid LIKE %s AND check_out >= %s", $u['id'], $wpdb->esc_like($pre) . '%', ec_rent_today()), ARRAY_A);
        foreach ($old as $o) {
            if (!in_array($o['ext_uid'], $seen, true)) {
                $wpdb->delete($t, ['id' => $o['id']]);
                $removed++;
            }
        }
    }
    $wpdb->update(ec_table('units'), ['ical_at' => ec_now(), 'ical_err' => $errs ? mb_substr(implode('; ', $errs), 0, 250) : null], ['id' => $u['id']]);
    return ['added' => $added, 'removed' => $removed, 'errors' => $errs];
}

/** Dışa aktarma: /?ec_ical=TOKEN (Airbnb / Booking.com'a "takvimi içe aktar" olarak verilir) */
add_action('init', function () {
    if (empty($_GET['ec_ical']) || !is_string($_GET['ec_ical'])) {
        return;
    }
    global $wpdb;
    $tok = preg_replace('/[^A-Za-z0-9]/', '', (string) $_GET['ec_ical']);
    $u = strlen($tok) === 24 ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('units') . ' WHERE token = %s', $tok), ARRAY_A) : null;
    if (!$u) {
        status_header(404);
        exit;
    }
    $bs = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . ec_table('bookings') . ' WHERE unit_id = %d AND check_out >= %s ORDER BY check_in', $u['id'], wp_date('Y-m-d', strtotime('-30 days'))), ARRAY_A);
    nocache_headers();
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: inline; filename="adacasa-' . (int) $u['id'] . '.ics"');
    $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    $L = ["BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//AdaCasa//Takvim//TR", "CALSCALE:GREGORIAN", "METHOD:PUBLISH", "X-WR-CALNAME:" . str_replace([',', ';', "\n"], ['\\,', '\\;', ' '], $u['name'])];
    foreach ($bs as $b) {
        $L[] = 'BEGIN:VEVENT';
        $L[] = 'UID:ec-' . (int) $b['id'] . '@' . $host;
        $L[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z', strtotime($b['created_at'] . ' UTC'));
        $L[] = 'DTSTART;VALUE=DATE:' . str_replace('-', '', $b['check_in']);
        $L[] = 'DTEND;VALUE=DATE:' . str_replace('-', '', $b['check_out']);
        $L[] = 'SUMMARY:Dolu (AdaCasa)'; // misafir bilgisi dışarı verilmez
        $L[] = 'END:VEVENT';
    }
    $L[] = 'END:VCALENDAR';
    echo implode("\r\n", $L) . "\r\n";
    exit;
}, 1);

/** Günlük ilanın sayfası için dolu günler (yalnız tarih aralıkları, önümüzdeki 12 ay) */
function ec_listing_busy(int $listing_id): array
{
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare('SELECT b.check_in, b.check_out FROM ' . ec_table('bookings') . ' b JOIN ' . ec_table('units') . ' u ON u.id = b.unit_id WHERE u.listing_id = %d AND b.check_out > %s AND b.check_in < %s ORDER BY b.check_in', $listing_id, ec_rent_today(), wp_date('Y-m-d', strtotime('+12 months'))), ARRAY_A);
    return array_map(fn($r) => [$r['check_in'], $r['check_out']], $rows);
}

function ec_listing_has_calendar(int $listing_id): bool
{
    global $wpdb;
    return (bool) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . ec_table('units') . ' WHERE listing_id = %d LIMIT 1', $listing_id));
}

/* ================= Hatırlatmalar ================= */

add_action('init', function () {
    if (!wp_next_scheduled('ec_rentals_daily')) {
        $t = new DateTime('tomorrow 09:05', wp_timezone());
        wp_schedule_event($t->getTimestamp(), 'daily', 'ec_rentals_daily');
    }
});
add_action('ec_rentals_daily', 'ec_rentals_reminders');
add_action('ec_crm_hourly', function () {
    global $wpdb;
    foreach ($wpdb->get_results('SELECT * FROM ' . ec_table('units') . " WHERE ical_in IS NOT NULL AND ical_in <> '' AND (ical_at IS NULL OR ical_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 50 MINUTE)) ORDER BY ical_at LIMIT 40", ARRAY_A) as $u) {
        $a = ec_agent((int) $u['agent_id']);
        if ($a && ec_crm_pro($a)) {
            ec_unit_ical_import($u);
        }
    }
});

/** Kira günü, 3 gün gecikme, sözleşme bitişi (60/30 gün) — emlakçıya bildirim (her biri bir kez) */
function ec_rentals_reminders(): int
{
    global $wpdb;
    $n = 0;
    foreach ($wpdb->get_results('SELECT * FROM ' . ec_table('rentals') . " WHERE status = 'active' LIMIT 2000", ARRAY_A) as $r) {
        $a = ec_agent((int) $r['agent_id']);
        if (!$a || !ec_crm_pro($a)) {
            continue;
        }
        $p = ec_rental_present($r);
        $sent = array_filter(explode(',', (string) $r['rem_sent']));
        $mark = [];
        $send = function (string $flag, string $title, string $body, array $btn = []) use (&$sent, &$mark, $r, &$n) {
            if (in_array($flag, $sent, true)) {
                return;
            }
            ec_crm_notify((int) $r['agent_id'], $title, $body, ec_crm_panel_url(0, 'kiralar'), $btn, true, 'ec-rent-' . $r['id'] . '-' . $flag);
            $mark[] = $flag;
            $n++;
        };
        $cur = substr(ec_rent_today(), 0, 7);
        foreach ($p['periods'] as $x) {
            if ($x['status'] === 'paid') {
                continue;
            }
            $btn = $p['remind_wa'] ? [[['text' => '💬 Kiracıya hatırlat', 'url' => $p['remind_wa']]]] : [];
            if ($x['status'] === 'today' || ($x['status'] === 'partial' && $x['late_days'] === 0 && $x['due_raw'] === ec_rent_today())) {
                $send($x['period'] . ':d', '🏠 Bugün kira günü: ' . $r['title'], ($p['tenant_name'] ?: 'Kiracı') . ' · ' . $p['money'] . ' · ' . $x['name'], $btn);
            } elseif ($x['late_days'] >= 3) {
                $send($x['period'] . ':o', '🔴 Kira ' . $x['late_days'] . ' gün gecikti: ' . $r['title'], ($p['tenant_name'] ?: 'Kiracı') . ' · ' . $x['name'] . ' · ' . ec_crm_money((float) $r['amount'] - $x['paid'], $r['currency']) . ($p['tenant_phone'] ? ' · 📞 ' . $p['tenant_phone'] : ''), $btn);
            }
        }
        if ($p['ends_in'] !== null) {
            foreach ([7, 30, 60] as $d) {
                if ($p['ends_in'] <= $d && $p['ends_in'] >= 0) {
                    $send('end' . $d, '📅 Sözleşme ' . $p['ends_in'] . ' gün sonra bitiyor: ' . $r['title'], ($p['tenant_name'] ?: 'Kiracı') . ' · bitiş ' . $p['end'] . ($p['deposit'] && $p['deposit_status'] === 'held' ? ' · depozito ' . $p['deposit_money'] . ' bizde' : '') . "\nUzatma mı, yeni kiracı mı? Şimdiden konuşun.");
                    break;
                }
            }
        }
        if ($mark) {
            $all = array_slice(array_merge($sent, $mark), -24);
            $wpdb->update(ec_table('rentals'), ['rem_sent' => implode(',', $all)], ['id' => $r['id']]);
        }
    }
    return $n;
}

/** Sabah özetine eklenen satırlar */
function ec_rentals_digest_lines(array $agent): array
{
    global $wpdb;
    $in = implode(',', ec_crm_scope($agent));
    $out = [];
    $late = [];
    $today = [];
    foreach ($wpdb->get_results('SELECT * FROM ' . ec_table('rentals') . " WHERE agent_id IN ($in) AND status = 'active' LIMIT 500", ARRAY_A) as $r) {
        $p = ec_rental_present($r);
        if ($p['state'] === 'overdue') {
            $late[] = '• ' . ec_tg_esc($r['title']) . ' — ' . $p['owed_money'] . ' (' . $p['late_days'] . ' gün)';
        } elseif ($p['state'] === 'today') {
            $today[] = '• ' . ec_tg_esc($r['title']) . ' — ' . $p['money'];
        }
    }
    if ($late) {
        $out[] = '🔴 <b>Geciken kiralar (' . count($late) . ')</b>' . "\n" . implode("\n", array_slice($late, 0, 6));
    }
    if ($today) {
        $out[] = '🏠 <b>Bugün kira günü (' . count($today) . ')</b>' . "\n" . implode("\n", array_slice($today, 0, 6));
    }
    $d0 = ec_rent_today();
    $d1 = wp_date('Y-m-d', strtotime('+1 day'));
    $bk = $wpdb->get_results($wpdb->prepare('SELECT b.*, u.name AS unit FROM ' . ec_table('bookings') . ' b JOIN ' . ec_table('units') . " u ON u.id = b.unit_id WHERE u.agent_id IN ($in) AND (b.check_in IN (%s, %s) OR b.check_out = %s) ORDER BY b.check_in", $d0, $d1, $d0), ARRAY_A);
    $ins = [];
    foreach ($bk as $b) {
        $who = ec_tg_esc($b['guest_name'] ?: ucfirst($b['source'])) . ($b['guest_phone'] ? ' 📞 ' . $b['guest_phone'] : '');
        if ($b['check_in'] === $d0) {
            $ins[] = '🛬 Bugün giriş: ' . ec_tg_esc($b['unit']) . ' — ' . $who;
        } elseif ($b['check_in'] === $d1) {
            $ins[] = '🗓 Yarın giriş: ' . ec_tg_esc($b['unit']) . ' — ' . $who;
        }
        if ($b['check_out'] === $d0) {
            $ins[] = '🧹 Bugün çıkış (temizlik): ' . ec_tg_esc($b['unit']) . ' — ' . $who;
        }
    }
    if ($ins) {
        $out[] = '🔑 <b>Günlük kiralık</b>' . "\n" . implode("\n", array_slice($ins, 0, 10));
    }
    return $out;
}

/* ================= REST ================= */

add_action('rest_api_init', function () {
    $route = function (string $path, string $methods, callable $cb) {
        register_rest_route(EC_NS, $path, [
            'methods' => $methods,
            'permission_callback' => 'ec_rest_require_agent',
            'callback' => function (WP_REST_Request $r) use ($cb) {
                $a = ec_crm_rest_agent($r);
                return is_wp_error($a) ? $a : $cb($r, $a, (array) ($r->get_json_params() ?: []));
            },
        ]);
    };
    $route('/me/rentals', 'GET', fn($r, $a) => ec_rentals_list($a));
    $route('/me/rentals', 'POST', function ($r, $a, $in) {
        $id = ec_rental_save($a, $in);
        return is_wp_error($id) ? $id : ['ok' => true, 'id' => $id];
    });
    $route('/me/rentals/(?P<id>\d+)', 'POST', function ($r, $a, $in) {
        global $wpdb;
        $row = ec_rental_row((int) $r->get_url_params()['id'], $a);
        if (!$row) {
            return new WP_Error('ec_not_found', 'Sözleşme bulunamadı', ['status' => 404]);
        }
        if (!empty($in['delete'])) {
            $wpdb->delete(ec_table('rent_payments'), ['rental_id' => $row['id']]);
            $wpdb->delete(ec_table('rentals'), ['id' => $row['id']]);
            return ['ok' => true];
        }
        $id = ec_rental_save($a, $in, $row);
        return is_wp_error($id) ? $id : ['ok' => true, 'id' => $id];
    });
    $route('/me/rentals/(?P<id>\d+)/pay', 'POST', function ($r, $a, $in) {
        $row = ec_rental_row((int) $r->get_url_params()['id'], $a);
        if (!$row) {
            return new WP_Error('ec_not_found', 'Sözleşme bulunamadı', ['status' => 404]);
        }
        ec_rental_pay($row, $in);
        return ['ok' => true, 'rental' => ec_rental_present(ec_rental_row((int) $row['id'], $a))];
    });
    $route('/me/rentals/(?P<id>\d+)/owner', 'GET', function ($r, $a) {
        $row = ec_rental_row((int) $r->get_url_params()['id'], $a);
        return $row ? ec_rental_owner_summary($row, preg_match('/^\d{4}$/', (string) $r['year']) ? (string) $r['year'] : wp_date('Y')) : new WP_Error('ec_not_found', 'Sözleşme bulunamadı', ['status' => 404]);
    });
    $route('/me/units', 'GET', fn($r, $a) => ec_units_calendar($a, (string) $r['month']));
    $route('/me/units', 'POST', function ($r, $a, $in) {
        $id = ec_unit_save($a, $in);
        return is_wp_error($id) ? $id : ['ok' => true, 'id' => $id];
    });
    $route('/me/units/(?P<id>\d+)', 'POST', function ($r, $a, $in) {
        global $wpdb;
        $u = ec_unit_row((int) $r->get_url_params()['id'], $a);
        if (!$u) {
            return new WP_Error('ec_not_found', 'Bulunamadı', ['status' => 404]);
        }
        if (!empty($in['delete'])) {
            $wpdb->delete(ec_table('bookings'), ['unit_id' => $u['id']]);
            $wpdb->delete(ec_table('units'), ['id' => $u['id']]);
            return ['ok' => true];
        }
        if (!empty($in['sync'])) {
            return ['ok' => true] + ec_unit_ical_import($u);
        }
        $id = ec_unit_save($a, $in, $u);
        return is_wp_error($id) ? $id : ['ok' => true, 'id' => $id];
    });
    $route('/me/units/(?P<id>\d+)/bookings', 'POST', function ($r, $a, $in) {
        global $wpdb;
        $u = ec_unit_row((int) $r->get_url_params()['id'], $a);
        if (!$u) {
            return new WP_Error('ec_not_found', 'Bulunamadı', ['status' => 404]);
        }
        $row = !empty($in['id']) ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . ec_table('bookings') . ' WHERE id = %d AND unit_id = %d', (int) $in['id'], $u['id']), ARRAY_A) : null;
        if (!empty($in['delete']) && $row) {
            $wpdb->delete(ec_table('bookings'), ['id' => $row['id']]);
            return ['ok' => true];
        }
        $id = ec_booking_save($u, $in, $row ?: null);
        return is_wp_error($id) ? $id : ['ok' => true, 'id' => $id];
    });
    // Herkese açık: günlük ilanın dolu günleri (misafir bilgisi yok)
    register_rest_route(EC_NS, '/listings/(?P<id>\d+)/busy', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'callback' => fn(WP_REST_Request $r) => ['busy' => ec_listing_busy((int) $r->get_url_params()['id'])],
    ]);
});
